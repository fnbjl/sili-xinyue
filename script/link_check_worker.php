<?php
/**
 * 后台验链 worker（独立 CLI，不依赖框架）
 * 用法：php link_check_worker.php <md5(关键词)>
 * 读 runtime/linkcheck/queue_<key>.json -> 并发调盘搜 /openapi/link_check -> 写 result_<key>.json
 * 注意：盘搜单次最多收 10 条，超过直接 400，所以按 10 条分批 + curl_multi 并发。
 */

$key = isset($argv[1]) ? preg_replace('/[^a-f0-9]/', '', $argv[1]) : '';
if ($key === '') { exit(1); }

$root = dirname(__DIR__);
$dir  = $root . '/runtime/linkcheck/';
$queueFile = $dir . 'queue_' . $key . '.json';
if (!is_file($queueFile)) { exit(0); }

$raw   = json_decode((string)@file_get_contents($queueFile), true);
$items = (is_array($raw) && !empty($raw['items'])) ? array_values($raw['items']) : [];
if (empty($items)) { @unlink($queueFile); exit(0); }

$base = 'http://127.0.0.1:8080';
$apiKey = '';
$cfgFile = $dir . 'config.json';
if (is_file($cfgFile)) {
    $cfg = json_decode((string)@file_get_contents($cfgFile), true);
    if (is_array($cfg)) {
        if (!empty($cfg['base'])) { $base = rtrim((string)$cfg['base'], '/'); }
        if (!empty($cfg['key']))  { $apiKey = (string)$cfg['key']; }
    }
}
$headers = ['Content-Type: application/json'];
if ($apiKey !== '') { $headers[] = 'X-API-Key: ' . $apiKey; }

$chunks  = array_chunk($items, 10);
$pending = $chunks;
$result  = [];
$mh      = curl_multi_init();
$map     = [];
$running = 0;
$MAX     = 8;

$addOne = function () use (&$pending, $mh, &$map, &$running, $base, $headers) {
    if (empty($pending)) { return false; }
    $chunk = array_shift($pending);
    $payload = [];
    foreach ($chunk as $x) {
        $payload[] = [
            'key'  => (string)$x['key'],
            'type' => isset($x['type']) ? $x['type'] : '',
            'url'  => (string)$x['url'],
            'pwd'  => '',
        ];
    }
    $ch = curl_init($base . '/openapi/link_check');
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode(['items' => $payload], JSON_UNESCAPED_UNICODE),
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 25,
        CURLOPT_CONNECTTIMEOUT => 5,
    ]);
    curl_multi_add_handle($mh, $ch);
    $map[(int)$ch] = ['ch' => $ch, 'chunk' => $chunk];
    $running++;
    return true;
};

for ($i = 0; $i < $MAX; $i++) { if (!$addOne()) { break; } }

do {
    curl_multi_exec($mh, $mrc);
    while ($info = curl_multi_info_read($mh)) {
        $ch  = $info['handle'];
        $id  = (int)$ch;
        $resp = curl_multi_getcontent($ch);
        $j   = json_decode((string)$resp, true);
        $rs  = (is_array($j) && isset($j['data']['results'])) ? $j['data']['results'] : [];
        $chunk = isset($map[$id]['chunk']) ? $map[$id]['chunk'] : [];
        foreach ($chunk as $x) {
            $k  = (string)$x['key'];
            $st = isset($rs[$k]['status']) ? (string)$rs[$k]['status'] : '';
            $result[$k] = ($st !== '') ? $st : 'unknown';
        }
        curl_multi_remove_handle($mh, $ch);
        curl_close($ch);
        unset($map[$id]);
        $running--;
        $addOne();
    }
    if ($running > 0) { curl_multi_select($mh, 0.5); }
} while ($running > 0);

curl_multi_close($mh);

@file_put_contents($dir . 'result_' . $key . '.json', json_encode($result, JSON_UNESCAPED_UNICODE), LOCK_EX);
@unlink($queueFile);
@file_put_contents($dir . 'done_' . $key . '.json', (string)time());
@unlink($dir . 'running_' . $key . '.lock');
exit(0);