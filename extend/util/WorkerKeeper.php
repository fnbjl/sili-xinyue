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

    public static function ensureAll()
    {
        self::ensure('import');
        self::ensure('transfer');
    }
}