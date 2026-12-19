<?php

namespace util;

/**
 * 保活后台 CLI worker。
 * Altare 沙盒内没有 cron，因此在提交任务/打开后台时检查锁并兜底拉起常驻 worker；
 * worker 自身用 flock(/tmp/xy_w_{mode}.lock) 保证单实例。
 */
class WorkerKeeper
{
    const PHP_BIN = '/usr/bin/php';

    public static function ensure($mode)
    {
        if (!in_array($mode, ['import', 'transfer'], true)) {
            return false;
        }
        $lockFile = '/tmp/xy_w_' . $mode . '.lock';
        $fp = @fopen($lockFile, 'c');
        if (!$fp) {
            return false;
        }
        $started = false;
        if (flock($fp, LOCK_EX | LOCK_NB)) {
            flock($fp, LOCK_UN);
            fclose($fp);
            $root = dirname(__DIR__, 2);
            $script = $root . '/script/transfer_worker.php';
            $log = $root . '/runtime/transfer_worker.log';
            if (is_file($script)) {
                $cmd = 'nohup ' . self::PHP_BIN . ' ' . escapeshellarg($script) . ' ' . escapeshellarg($mode)
                    . ' >> ' . escapeshellarg($log) . ' 2>&1 </dev/null &';
                @exec($cmd);
                $started = true;
            }
        } else {
            flock($fp, LOCK_UN);
            fclose($fp);
        }
        return $started;
    }

    /**
     * 账号保活兜底拉起：到点且 10 分钟内没拉过，就 nohup 跑一次 script/pan_keepalive.php
     */
    public static function ensureKeepalive()
    {
        $stamp = '/tmp/xy_keepalive_stamp';
        $last = @filemtime($stamp);
        if ($last && (time() - $last) < 600) {
            return false;
        }
        try {
            if (!\app\model\PanKeepalive::due()) {
                return false;
            }
        } catch (\Throwable $e) {
            return false;
        }
        $root = dirname(__DIR__, 2);
        $script = $root . '/script/pan_keepalive.php';
        if (!is_file($script)) {
            return false;
        }
        @touch($stamp);
        $log = $root . '/runtime/pan_keepalive.log';
        $cmd = 'nohup ' . self::PHP_BIN . ' ' . escapeshellarg($script)
            . ' >> ' . escapeshellarg($log) . ' 2>&1 </dev/null &';
        @exec($cmd);
        return true;
    }

    /**
     * 每日 00:01 自动转存：保活常驻调度进程（script/daily_transfer_worker.php）
     * 进程内部自己循环等 00:01，并用 flock 单实例；这里只在它没跑起来时拉起
     */
    public static function ensureDailyTransfer()
    {
        $stamp = '/tmp/xy_daily_stamp';
        $last = @filemtime($stamp);
        if ($last && (time() - $last) < 60) {
            return false;
        }
        try {
            $conf = \app\model\PanKeepalive::getDailyConfig();
            if (empty($conf['enable'])) {
                return false;
            }
            if (empty(\app\model\PanKeepalive::parseDailyLines($conf['links']))) {
                return false;
            }
        } catch (\Throwable $e) {
            return false;
        }
        $lockFile = '/tmp/xy_daily_worker.lock';
        $fp = @fopen($lockFile, 'c');
        if (!$fp) {
            return false;
        }
        if (flock($fp, LOCK_EX | LOCK_NB)) {
            flock($fp, LOCK_UN);
            fclose($fp);
            $root = dirname(__DIR__, 2);
            $script = $root . '/script/daily_transfer_worker.php';
            if (!is_file($script)) {
                return false;
            }
            @touch($stamp);
            $log = $root . '/runtime/daily_transfer.log';
            $cmd = 'nohup ' . self::PHP_BIN . ' ' . escapeshellarg($script)
                . ' >> ' . escapeshellarg($log) . ' 2>&1 </dev/null &';
            @exec($cmd);
            return true;
        }
        flock($fp, LOCK_UN);
        fclose($fp);
        return false;
    }

    public static function ensureAll()
    {
        self::ensure('import');
        self::ensure('transfer');
        self::ensureKeepalive();
        self::ensureDailyTransfer();
    }
}