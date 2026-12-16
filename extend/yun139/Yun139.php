<?php
/**
 * 移动云盘（139）接口封装：签名 + 个人云接口调用 + cookie 校验
 */
class Yun139
{
    public static function sign($body, $dt, $rand)
    {
        $enc = urlencode($body);
        $chars = str_split($enc);
        sort($chars, SORT_STRING);
        return strtoupper(md5(md5(base64_encode(implode('', $chars))) . md5($dt . ':' . $rand)));
    }

    /**
     * 解析 cookie 字符串为数组
     */
    public static function parseCookie($cookie)
    {
        $pairs = [];
        foreach (explode(';', (string)$cookie) as $seg) {
            $seg = trim($seg);
            if ($seg === '') continue;
            $i = strpos($seg, '=');
            if ($i === false) continue;
            $pairs[trim(substr($seg, 0, $i))] = trim(substr($seg, $i + 1));
        }
        return $pairs;
    }

    /**
     * 调用个人云接口（明文 JSON + 签名）
     */
    public static function api($path, $bodyArr, $token, $skey, $account = '')
    {
        $body = json_encode($bodyArr, JSON_UNESCAPED_UNICODE);
        $dt = date('Y-m-d H:i:s');
        $rand = substr(str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789'), 0, 16);
        $headers = [
            'Authorization: Basic ' . $token,
            'Content-Type: application/json;charset=UTF-8',
            'Accept: application/json, text/plain, */*',
            'caller: web', 'CMS-DEVICE: default', 'INNER-HCY-ROUTER-HTTPS: 1',
            'mcloud-channel: 1000101', 'mcloud-client: 10701', 'mcloud-route: 001',
            'mcloud-sign: ' . $dt . ',' . $rand . ',' . self::sign($body, $dt, $rand),
            'mcloud-skey: ' . $skey,
            'mcloud-version: 7.18.3',
            'x-m4c-caller: PC', 'x-m4c-src: 10002', 'x-inner-ntwk: 2', 'x-svctype: 1',
            'x-yun-api-version: v1', 'x-yun-app-channel: 10000034', 'x-yun-channel-source: 10000034',
            'x-yun-svc-type: 1', 'x-yun-module-type: 100', 'x-huawei-channelsrc: 10000034',
            'x-deviceinfo: ||9|7.18.3|edge||||windows 10||zh-CN|||',
            'x-yun-client-info: ||9|7.18.3|edge||||windows 10||zh-CN|||ZWRnZQ==||',
            'Origin: https://yun.139.com', 'Referer: https://yun.139.com/',
            'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/139.0.0.0 Safari/537.36'
        ];
        $ch = curl_init('https://yun.139.com' . $path);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_SSL_VERIFYPEER => false
        ]);
        $res = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return ['http' => $code, 'body' => $res, 'json' => json_decode($res, true)];
    }

    /**
     * 校验 cookie 是否可用（调用 getOutLinkList）
     */
    public static function checkCookie($cookie)
    {
        $p = self::parseCookie($cookie);
        $token = isset($p['authorization']) ? preg_replace('/^Basic\s+/i', '', $p['authorization']) : '';
        $skey  = isset($p['skey']) ? $p['skey'] : '';
        $account = isset($p['ORCHES-I-ACCOUNT-ENCRYPT']) ? base64_decode($p['ORCHES-I-ACCOUNT-ENCRYPT']) : '';
        if ($token === '') {
            return [false, 'cookie 中缺少 authorization，请重新复制完整 cookie'];
        }
        $res = self::api('/orchestration/personalCloud-rebuild/outlink/v1.0/getOutLinkList', [
            'getOutLinkLstReq' => [
                'needSetAccount' => true, 'srt' => 1, 'srtDr' => 0, 'bNum' => 1, 'eNum' => 1, 'qryType' => 1,
                'commonAccountInfo' => ['account' => $account, 'accountType' => 1]
            ]
        ], $token, $skey, $account);
        $j = $res['json'];
        if (is_array($j) && isset($j['success']) && $j['success'] === true) {
            $cnt = isset($j['data']['getOutLinkLstRes']['count']) ? $j['data']['getOutLinkLstRes']['count'] : 0;
            return [true, '已登录，cookie 可用（分享数 ' . $cnt . '）'];
        }
        $msg = is_array($j) ? (isset($j['message']) ? $j['message'] : json_encode($j, JSON_UNESCAPED_UNICODE)) : substr((string)$res['body'], 0, 80);
        return [false, 'cookie 无效或已过期：' . $msg];
    }
}
