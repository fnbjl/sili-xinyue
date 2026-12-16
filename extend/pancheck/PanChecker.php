<?php
/**
 * 网盘账号检测器：供后台按钮与定时任务共用
 */
class PanChecker
{
    /**
     * 检测单个账号（不落库），返回 [ok, msg]
     */
    public static function probe($acc)
    {
        $type = (int)$acc['pan_type'];
        $cred = (string)$acc['credential'];
        if (trim($cred) === '') {
            return [false, '凭据为空'];
        }
        if ($type === 5) {
            require_once app()->getRootPath() . 'extend/yun139/Yun139.php';
            return \Yun139::checkCookie($cred);
        }
        $map = [
            0 => '\\netdisk\\pan\\QuarkPan',
            1 => '\\netdisk\\pan\\AlipanPan',
            2 => '\\netdisk\\pan\\BaiduPan',
            3 => '\\netdisk\\pan\\UcPan',
            4 => '\\netdisk\\pan\\XunleiPan',
        ];
        if (!isset($map[$type])) {
            return [true, '凭据已填写'];
        }
        // 临时用该账号凭据覆盖配置（数组形式才生效）
        $key = \app\model\PanAccount::$panKeys[$type];
        $qf = config('qfshop');
        if (!is_array($qf)) {
            $qf = [];
        }
        $qf[$key] = $cred;
        config(['qfshop' => $qf]);
        try {
            $cls = $map[$type];
            $pan = new $cls();
            $res = $pan->getFiles($type === 4 ? '' : 0);
            if (isset($res['code']) && (int)$res['code'] === 200) {
                $cnt = (isset($res['data']) && is_array($res['data'])) ? count($res['data']) : 0;
                return [true, '在线校验通过，账号可用（目录 ' . $cnt . ' 项）'];
            }
            return [false, isset($res['message']) ? $res['message'] : '在线校验失败'];
        } catch (\Throwable $e) {
            return [false, '校验异常：' . $e->getMessage()];
        }
    }

    /**
     * 检测并落库
     */
    public static function checkOne($accountId)
    {
        $acc = \app\model\PanAccount::where('account_id', (int)$accountId)->find();
        if (!$acc) {
            return [false, '账号不存在', null];
        }
        list($ok, $msg) = self::probe($acc);
        \app\model\PanAccount::where('account_id', (int)$accountId)->update([
            'check_status' => $ok ? 1 : 2,
            'check_msg' => mb_substr((string)$msg, 0, 200),
            'check_time' => time(),
        ]);
        return [$ok, $msg, $acc];
    }

    /**
     * 检测全部启用的账号，返回汇总
     */
    public static function checkAll($includeDisabled = false)
    {
        $q = \app\model\PanAccount::order('pan_type asc, sort asc, account_id asc');
        if (!$includeDisabled) {
            $q = $q->where('status', 0);
        }
        $list = $q->select();
        $total = 0;
        $bad = [];
        foreach ($list as $acc) {
            $total++;
            list($ok, $msg) = self::probe($acc);
            \app\model\PanAccount::where('account_id', $acc['account_id'])->update([
                'check_status' => $ok ? 1 : 2,
                'check_msg' => mb_substr((string)$msg, 0, 200),
                'check_time' => time(),
            ]);
            if (!$ok) {
                $bad[] = [
                    'id' => $acc['account_id'],
                    'pan' => \app\model\PanAccount::$panNames[$acc['pan_type']] ?? ('类型' . $acc['pan_type']),
                    'name' => $acc['account_name'],
                    'msg' => $msg,
                ];
            }
        }
        return ['total' => $total, 'bad' => $bad];
    }

    /**
     * 群机器人通知（企业微信 / 钉钉 / 飞书，按 URL 自动识别）
     */
    public static function notify($webhook, $text)
    {
        $webhook = trim((string)$webhook);
        if ($webhook === '') {
            return [false, '未配置通知地址'];
        }
        $host = parse_url($webhook, PHP_URL_HOST) ?: '';
        if (stripos($host, 'dingtalk') !== false) {
            $payload = json_encode(['msgtype' => 'text', 'text' => ['content' => $text]], JSON_UNESCAPED_UNICODE);
        } elseif (stripos($host, 'feishu') !== false || stripos($host, 'larksuite') !== false) {
            $payload = json_encode(['msg_type' => 'text', 'content' => ['text' => $text]], JSON_UNESCAPED_UNICODE);
        } else {
            // 企业微信 / 其它默认按企微格式
            $payload = json_encode(['msgtype' => 'text', 'text' => ['content' => $text]], JSON_UNESCAPED_UNICODE);
        }
        $ch = curl_init($webhook);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_SSL_VERIFYPEER => false,
        ]);
        $res = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return [$code >= 200 && $code < 300, 'HTTP ' . $code . ' ' . substr((string)$res, 0, 120)];
    }
}
