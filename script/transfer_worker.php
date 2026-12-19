<?php
/**
 * 批量导入 / 转存 后台常驻 worker（独立 CLI，脱离 php-fpm 100 秒限制）
 * 用法：php transfer_worker.php import|transfer [--once]
 * 由 crontab 每分钟保活（内部 flock 单实例），常驻轮询 qf_source_log 中 status=0 的任务。
 * 任务状态：0 进行中/排队  1 完成  2 中断  3 暂停  4 已取消
 */

$mode = isset($argv[1]) ? strtolower(trim($argv[1])) : '';
if (!in_array($mode, ['import', 'transfer'], true)) {
    fwrite(STDERR, "usage: php transfer_worker.php import|transfer\n");
    exit(1);
}

$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';

$app = new \think\App($root . '/');
$app->initialize();

// extend 目录命名空间（HTTP 下由框架注册，CLI 手动映射，兼容目录大小写）
$extMap = [];
foreach (glob($root . '/extend/*', GLOB_ONLYDIR) as $dir) {
    $extMap[strtolower(basename($dir))] = $dir;
}
spl_autoload_register(function ($class) use ($extMap) {
    $parts = explode('\\', ltrim($class, '\\'));
    $ns = strtolower(array_shift($parts));
    if (isset($extMap[$ns]) && !empty($parts)) {
        $file = $extMap[$ns] . '/' . implode('/', $parts) . '.php';
        if (is_file($file)) {
            require_once $file;
        }
    }
});

$once = in_array('--once', $argv, true);

error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED & ~E_WARNING);
@set_time_limit(0);
@ini_set('memory_limit', '1024M');

$logFile = $root . '/runtime/transfer_worker.log';
function xy_log($file, $msg)
{
    @file_put_contents($file, date('Y-m-d H:i:s') . ' [' . getmypid() . '] ' . $msg . "\n", FILE_APPEND);
}

$self = __FILE__;

// 单实例：同一 mode 只允许一个 worker（手动启动 / cron 拉起都走这里）
$lockFp = @fopen('/tmp/xy_w_' . $mode . '.lock', 'c');
if (!$lockFp || !flock($lockFp, LOCK_EX | LOCK_NB)) {
    xy_log($logFile, "worker[$mode] another instance is running, exit");
    exit(0);
}

xy_log($logFile, "worker[$mode] started");

while (true) {
    // 代码更新后自动退出，交给 cron 拉起
    if (@filemtime($self) > $_SERVER['REQUEST_TIME_FLOAT'] + 1) {
        xy_log($logFile, "worker[$mode] code changed, exit");
        break;
    }

    $job = \think\facade\Db::name('source_log')
        ->where('status', 0)
        ->where(function ($q) use ($mode) {
            $q->where('payload', 'like', '%"type":"' . $mode . '"%');
            if ($mode === 'transfer') {
                $q->whereOr('payload', 'like', '%"type":"transferall"%');
            }
        })
        ->order('source_log_id', 'asc')
        ->find();

    if (empty($job)) {
        if ($once) {
            xy_log($logFile, "worker[$mode] no job, exit(--once)");
            break;
        }
        sleep(3);
        continue;
    }

    $id = (int)$job['source_log_id'];
    $payload = json_decode((string)$job['payload'], true);
    $jobType = isset($payload['type']) ? $payload['type'] : 'import';
    if ($jobType !== $mode && !($mode === 'transfer' && $jobType === 'transferall')) {
        sleep(3);
        continue;
    }

    // 按分类全量转存：数据由插件自己从库里查，payload 里只有参数
    if ($jobType === 'transferall') {
        $cat = isset($payload['cat']) ? (int)$payload['cat'] : 0;
        if ($cat <= 0) {
            \think\facade\Db::name('source_log')->where('source_log_id', $id)->update([
                'status' => 2, 'end_time' => time(), 'fail_dec' => '缺少分类参数', 'update_time' => time(),
            ]);
            continue;
        }
        xy_log($logFile, "#$id start transferall cat=$cat");
        try {
            $p = new \QuarkPlugin\QuarkPlugin();
            $p->source_category_id = $cat;
            $p->transferAll($cat, 0, $id);
            \think\facade\Db::name('source_log')->where('source_log_id', $id)->update([
                'status' => 1, 'end_time' => time(), 'update_time' => time(),
            ]);
            xy_log($logFile, "#$id transferall done");
        } catch (\Throwable $e) {
            \think\facade\Db::name('source_log')->where('source_log_id', $id)->update([
                'status' => 2, 'end_time' => time(), 'fail_dec' => mb_substr($e->getMessage(), 0, 120), 'update_time' => time(),
            ]);
            xy_log($logFile, "#$id transferall error: " . $e->getMessage());
        }
        if ($once) { break; }
        continue;
    }

    $rows = isset($payload['rows']) && is_array($payload['rows']) ? $payload['rows'] : [];
    if (empty($rows)) {
        \think\facade\Db::name('source_log')->where('source_log_id', $id)->update([
            'status' => 2,
            'end_time' => time(),
            'fail_dec' => '任务原始数据缺失，无法续跑',
            'update_time' => time(),
        ]);
        xy_log($logFile, "#$id payload empty -> interrupted");
        continue;
    }

    $plugin = new \QuarkPlugin\QuarkPlugin();
    $plugin->source_category_id = isset($payload['cat']) ? (int)$payload['cat'] : 0;
    $isType = ($mode === 'import') ? 1 : 0;

    $total = (int)$job['total_num'];
    if ($total <= 0) {
        $total = count($rows);
    }

    // 续跑偏移：已完成 = 新增 + 跳过 + 失败
    $done = (int)$job['new_num'] + (int)$job['skip_num'] + (int)$job['fail_num'];
    if ($done < 0) {
        $done = 0;
    }
    if ($done > count($rows)) {
        $done = count($rows);
    }

    xy_log($logFile, "#$id start mode=$mode total=$total resume_from=$done");

    $logModel = new \app\model\SourceLog();
    $i = $done;
    $n = count($rows);
    $stopped = '';
    for (; $i < $n; $i++) {
        if ($i % 3 === 0) {
            $st = (int)\think\facade\Db::name('source_log')->where('source_log_id', $id)->value('status');
            if ($st === 3) { $stopped = 'paused'; break; }
            if ($st === 4) { $stopped = 'cancelled'; break; }
            if ($st === 2) { $stopped = 'interrupted'; break; }
        }
        try {
            $plugin->processSingleData($rows[$i], $id, $total, $isType, $i);
        } catch (\Throwable $e) {
            // 单条异常不拖垮整个任务
            $logModel->editLog($id, $total, 'fail_num', '异常：' . mb_substr($e->getMessage(), 0, 120));
            xy_log($logFile, "#$id row $i exception: " . $e->getMessage());
        }
        if ($i % 20 === 0) {
            @gc_collect_cycles();
        }
    }

    if ($stopped === '') {
        \think\facade\Db::name('source_log')->where('source_log_id', $id)->update([
            'status' => 1,
            'end_time' => time(),
            'update_time' => time(),
        ]);
        xy_log($logFile, "#$id done");
    } elseif ($stopped === 'cancelled') {
        \think\facade\Db::name('source_log')->where('source_log_id', $id)->update([
            'status' => 4,
            'end_time' => time(),
            'fail_dec' => '任务已被手动取消',
            'update_time' => time(),
        ]);
        xy_log($logFile, "#$id cancelled");
    } elseif ($stopped === 'paused') {
        xy_log($logFile, "#$id paused at $i/$n");
    } else {
        \think\facade\Db::name('source_log')->where('source_log_id', $id)->update([
            'end_time' => time(),
            'update_time' => time(),
        ]);
        xy_log($logFile, "#$id stopped: $stopped");
    }

    if ($once) {
        xy_log($logFile, "worker[$mode] exit(--once)");
        break;
    }
}
// schema refresh 20261217: restart worker to reload table fields

// schema refresh 20261217b: restart worker to reload QuarkPlugin
