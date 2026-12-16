<?php

namespace app\admin\controller;

use think\App;
use think\facade\Filesystem;
use app\admin\QfShop;
use app\model\SourceLog as SourceLogModel;

class SourceLog extends QfShop
{
    public function __construct(App $app)
    {
        parent::__construct($app);
        //查询列表时允许的字段
        $this->selectList = "source_log_id,name,total_num,new_num,update_num,skip_num,fail_num,fail_dec,create_time,update_time,end_time,status, IF(payload IS NULL OR payload = '', 0, 1) AS has_payload";
        //查询详情时允许的字段
        $this->selectDetail = "*";
        $this->model = new SourceLogModel();
    }


    /**
     * 获取列表接口基类 子类自动继承 如有特殊需求 可重写到子类 请勿修改父类方法
     *
     * @return void
     */
    public function getList()
    {
        //校验Access与RBAC
        $error = $this->access();
        if ($error) {
            return $error;
        }
        // 兜底保活后台任务 worker（容器内无 cron）
        try {
            \util\WorkerKeeper::ensureAll();
        } catch (\Throwable $e) {
        }
        //从请求中获取筛选数据的数组
        $map = $this->getDataFilterFromRequest();
        //默认按资源日志主键倒序
        $order = 'source_log_id desc';
        //设置Model中的 per_page
        $this->setGetListPerPage();
        //查询数据
        $dataList = $this->model->getListByPage($map, $order, $this->selectList);
        return jok('数据获取成功', $dataList);
    }

    /**
     * 单条任务进度（前端进度条轮询）
     */
    public function progress()
    {
        $error = $this->access();
        if ($error) {
            return $error;
        }
        $id = (int) input('source_log_id');
        if (empty($id)) {
            return jerr('参数异常');
        }
        $row = $this->model->field('source_log_id,total_num,new_num,skip_num,fail_num,end_time,status,fail_dec')
            ->where('source_log_id', $id)->find();
        if (empty($row)) {
            return jerr('任务不存在');
        }
        $total = (int) $row['total_num'];
        $new   = (int) $row['new_num'];
        $skip  = (int) $row['skip_num'];
        $fail  = (int) $row['fail_num'];
        $done  = $new + $skip + $fail;
        $pct   = $total > 0 ? (int) round($done * 100 / $total) : 0;
        if ($pct > 100) {
            $pct = 100;
        }
        return jok('ok', [
            'source_log_id' => $id,
            'total'    => $total,
            'done'     => $done,
            'pct'      => $pct,
            'new_num'  => $new,
            'skip_num' => $skip,
            'fail_num' => $fail,
            'end_time' => (string) $row['end_time'],
            'status'   => (int) $row['status'],
            'fail_dec' => (string) $row['fail_dec'],
        ]);
    }

    /**
     * 暂停任务：worker 在后续几条内停下，保留进度，可继续
     */
    public function pause()
    {
        $error = $this->access();
        if ($error) {
            return $error;
        }
        $id = (int) input('source_log_id');
        if (empty($id)) {
            return jerr('参数异常');
        }
        $st = (int) $this->model->where('source_log_id', $id)->value('status');
        if ($st !== 0) {
            return jerr('只有进行中的任务可以暂停');
        }
        $this->model->where('source_log_id', $id)->update([
            'status' => 3,
            'update_time' => time(),
            'fail_dec' => '已暂停',
        ]);
        return jok('已暂停', ['source_log_id' => $id]);
    }

    /**
     * 继续已暂停的任务
     */
    public function resume()
    {
        $error = $this->access();
        if ($error) {
            return $error;
        }
        $id = (int) input('source_log_id');
        if (empty($id)) {
            return jerr('参数异常');
        }
        $st = (int) $this->model->where('source_log_id', $id)->value('status');
        if ($st !== 3) {
            return jerr('只有已暂停的任务可以继续');
        }
        $this->model->where('source_log_id', $id)->update([
            'status' => 0,
            'update_time' => time(),
            'fail_dec' => '',
        ]);
        return jok('已继续', ['source_log_id' => $id]);
    }

    /**
     * 取消 / 删除任务：worker 丢弃剩余数据
     */
    public function cancel()
    {
        $error = $this->access();
        if ($error) {
            return $error;
        }
        $id = (int) input('source_log_id');
        if (empty($id)) {
            return jerr('参数异常');
        }
        $st = (int) $this->model->where('source_log_id', $id)->value('status');
        if (!in_array($st, [0, 3], true)) {
            return jerr('任务已结束，无需取消');
        }
        $this->model->where('source_log_id', $id)->update([
            'status' => 4,
            'end_time' => time(),
            'update_time' => time(),
            'fail_dec' => '任务已被手动取消',
        ]);
        return jok('任务已取消', ['source_log_id' => $id]);
    }

    /**
     * 只重试失败条目
     */
    public function retry()
    {
        $error = $this->access();
        if ($error) {
            return $error;
        }
        $id = (int) input('source_log_id');
        if (empty($id)) {
            return jerr('参数异常');
        }
        $row = $this->model->where('source_log_id', $id)->find();
        if (empty($row)) {
            return jerr('任务不存在');
        }
        $st = (int) $row['status'];
        if ($st === 0 || $st === 3) {
            return jerr('任务还在队列里，先暂停或等它结束再重试');
        }

        // 只取失败明细
        $fails = \think\facade\Db::name('source_fail')
            ->where('source_log_id', $id)
            ->order('idx', 'asc')
            ->select()
            ->toArray();

        if (empty($fails)) {
            return jerr('这条任务没有可重试的失败条目（失败明细从这次更新后才开始记录，旧任务只能整批重跑）');
        }

        $rows = [];
        foreach ($fails as $f) {
            $raw = json_decode((string) $f['raw'], true);
            if (is_array($raw) && !empty($raw['url'])) {
                $rows[] = $raw;
            } else {
                $rows[] = ['url' => $f['url'], 'title' => $f['title'], 'code' => $f['code']];
            }
        }

        $old = json_decode((string) $row['payload'], true);
        $type = isset($old['type']) ? $old['type'] : 'import';
        $cat  = isset($old['cat']) ? (int) $old['cat'] : 0;
        if ($type === 'transferall' || $type === 'transferAll') {
            return jerr('全量转存任务暂不支持只重试失败');
        }

        $total = count($rows);
        $payload = json_encode([
            'type'  => $type,
            'cat'   => $cat,
            'total' => $total,
            'rows'  => $rows,
            'retry_failed' => 1,
        ], JSON_UNESCAPED_UNICODE);

        $this->model->where('source_log_id', $id)->update([
            'payload'     => $payload,
            'total_num'   => $total,
            'new_num'     => 0,
            'update_num'  => 0,
            'skip_num'    => 0,
            'fail_num'    => 0,
            'fail_dec'    => '重试中：仅重跑失败的 ' . $total . ' 条',
            'end_time'    => 0,
            'status'      => 0,
            'update_time' => time(),
        ]);

        // 清掉旧明细，重跑时会重新记录
        \think\facade\Db::name('source_fail')->where('source_log_id', $id)->delete();

        return jok('已重新排队，只重试 ' . $total . ' 条失败的', [
            'source_log_id' => $id,
            'total' => $total,
        ]);
    }
}