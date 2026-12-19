<?php

namespace qfmail;

use think\facade\Db;

/**
 * 资源需求每日汇总邮件
 * 每天 SEND_HOUR 点之后，把此前未发送过的需求汇总成一封邮件发出
 */
class Digest
{
    // 每天几点之后发送（24 小时制）
    const SEND_HOUR = 8;

    /**
     * 读取邮件配置：邮箱授权码优先取后台「用户需求」页面填写的值，未填写再回退 .env
     */
    public static function config()
    {
        $pass = (string) env('MAIL_PASS', '');
        try {
            $dbPass = Db::name('conf')->where('conf_key', 'mail_auth_code')->value('conf_value');
            if ($dbPass !== null && trim((string) $dbPass) !== '') {
                $pass = trim((string) $dbPass);
            }
        } catch (\Throwable $e) {
        }
        return [
            'host'      => (string) env('MAIL_HOST', ''),
            'port'      => (int) env('MAIL_PORT', 465),
            'user'      => (string) env('MAIL_USER', ''),
            'pass'      => $pass,
            'secure'    => (string) env('MAIL_SECURE', 'ssl'),
            'from_name' => (string) env('MAIL_FROM_NAME', '心悦搜索'),
            'to'        => (string) env('MAIL_TO', ''),
        ];
    }

    public static function enabled()
    {
        $cfg = self::config();
        return !empty($cfg['host']) && !empty($cfg['user']) && !empty($cfg['pass']) && !empty($cfg['to']);
    }

    protected static function stateFile()
    {
        $dir = runtime_path() . 'mail';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        return $dir . DIRECTORY_SEPARATOR . 'digest_state.json';
    }

    /**
     * 触发一次检查，命中发送时间点则发汇总邮件
     *
     * @param bool $force 忽略时间点限制，强制发送（调试用）
     * @return bool|null true=已发送 false=无需发送/失败 null=未配置
     */
    public static function run($force = false)
    {
        if (!self::enabled()) {
            return null;
        }
        $cfg        = self::config();
        $todayPoint = strtotime(date('Y-m-d') . ' 00:00:00') + self::SEND_HOUR * 3600;
        if (!$force && time() < $todayPoint) {
            return false;
        }

        $file = self::stateFile();
        $fp   = @fopen($file, 'c+');
        if (!$fp) {
            return false;
        }
        if (!flock($fp, LOCK_EX)) {
            fclose($fp);
            return false;
        }

        $raw   = stream_get_contents($fp);
        $state = json_decode((string) $raw, true);
        if (!is_array($state)) {
            $state = ['last_id' => 0, 'last_sent' => 0];
        }
        if (!$force && intval($state['last_sent']) >= $todayPoint) {
            flock($fp, LOCK_UN);
            fclose($fp);
            return false;
        }

        $result = false;
        try {
            $rows = Db::name('feedback')
                ->where('id', '>', intval($state['last_id']))
                ->order('id', 'asc')
                ->select()
                ->toArray();
        } catch (\Throwable $e) {
            $rows = [];
        }

        if (!empty($rows)) {
            $result = self::send($cfg, $rows);
            if ($result) {
                $last          = end($rows);
                $state['last_id'] = intval($last['id']);
            }
        }

        $state['last_sent'] = time();
        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, json_encode($state));
        fflush($fp);
        flock($fp, LOCK_UN);
        fclose($fp);

        return $result;
    }

    /**
     * 组装并发送汇总邮件
     */
    protected static function send(array $cfg, array $rows)
    {
        $title = date('Y-m-d') . ' 共收到 ' . count($rows) . ' 条资源需求';
        $html  = '<div style="max-width:600px;font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,\'Helvetica Neue\',Arial,\'PingFang SC\',\'Microsoft YaHei\',sans-serif;font-size:15px;color:#222;line-height:1.75">';
        $html .= '<p style="font-size:17px;font-weight:600;margin:0 0 4px">资源需求汇总</p>';
        $html .= '<p style="font-size:13px;color:#999;margin:0 0 16px">' . date('Y-m-d') . ' · 共 ' . count($rows) . ' 条</p>';
        $i = 0;
        foreach ($rows as $row) {
            $i++;
            $time    = !empty($row['create_time']) ? date('Y-m-d H:i:s', intval($row['create_time'])) : '-';
            $ip      = !empty($row['ip']) ? (string) $row['ip'] : '-';
            $content = nl2br(htmlspecialchars((string) $row['content'], ENT_QUOTES, 'UTF-8'));
            $html .= '<div style="border:1px solid #ebeef5;border-left:3px solid #ff5b8d;border-radius:6px;padding:12px 14px;margin-bottom:12px">';
            $html .= '<div style="font-size:12px;color:#999;line-height:1.6;margin-bottom:6px">'
                . '<span style="color:#ff5b8d;font-weight:600">#' . $i . '</span>'
                . '&nbsp;·&nbsp;' . $time
                . '<br>IP&nbsp;' . htmlspecialchars($ip, ENT_QUOTES, 'UTF-8')
                . '</div>';
            $html .= '<div style="font-size:15px;color:#222;word-break:break-word;overflow-wrap:break-word">' . $content . '</div>';
            $html .= '</div>';
        }
        $html .= '<p style="color:#bbb;font-size:12px;margin:18px 0 0">此邮件由站点“提交需求”功能自动汇总发出，每天一封。</p>';
        $html .= '</div>';

        $mailer = new QfMail($cfg);
        return $mailer->send($cfg['to'], $title, $html);
    }
}
