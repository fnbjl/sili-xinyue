<?php

namespace QuarkPlugin;

use think\facade\Db;
use think\facade\Request;
use think\Exception;
use app\model\Source as SourceModel;
use app\model\SourceLog as SourceLogModel;

class QuarkPlugin
{
    protected $url;
    protected $model;
    protected $SourceLogModel;

    public function __construct()
    {
        // 第三方转存接口地址
        $this->url = "";
        $this->model = new SourceModel();
        $this->SourceLogModel = new SourceLogModel();
        $this->source_category_id = 0;
    }

    public function getFiles($type=0,$pdir_fid=0)
    {
        $transfer = new \netdisk\Transfer();
        return $transfer->getFiles($type,$pdir_fid);
    }
    
    public function import($allData, $source_category_id, $logId = 0)
    {
        $this->source_category_id = $source_category_id;

        $length = count($allData);
        if (empty($logId)) {
            $logId = $this->SourceLogModel->addLog('批量转入链接', $length, json_encode([
                'type' => 'import', 'cat' => $source_category_id, 'total' => $length, 'rows' => $allData
            ], JSON_UNESCAPED_UNICODE));
        }

        foreach ($allData as $i => $data) {
            $this->processSingleData($data, $logId, $length, 1, $i);
        }

        $this->SourceLogModel->editLog($logId, $length, '', '', 3);
    }

    public function transfer($allData, $source_category_id, $logId = 0)
    {
        $this->source_category_id = $source_category_id;

        $length = count($allData);
        if (empty($logId)) {
            $logId = $this->SourceLogModel->addLog('批量转存他人链接', $length, json_encode([
                'type' => 'transfer', 'cat' => $source_category_id, 'total' => $length, 'rows' => $allData
            ], JSON_UNESCAPED_UNICODE));
        }

        foreach ($allData as $i => $data) {
            $this->processSingleData($data, $logId, $length, 0, $i);
        }

        $this->SourceLogModel->editLog($logId, $length, '', '', 3);
    }

    public function transferAll($source_category_id, $day = 0, $logId = 0)
    {
        if(empty($this->url)){
            return jerr('未配置转存接口地址');
        }

        @set_time_limit(999999);
        
        $this->source_category_id = $source_category_id;

        // 分页转存
        $page_no = 1;
        $allData = [];
        $logId = '';

        while (true) {
            $searchData = [
                'page_no' => $page_no,
                'page_size' => 10000,
                'type' => 2, //从旧到新排序  也就是先采集旧数据
                'day' => $day,  //等2时 用于每日更新  默认0是全部数据
                'category_id' => $this->source_category_id
            ];
            $res = curlHelper($this->url . "/api/search", "POST", $searchData)['body'];
            $res = json_decode($res, true);

            if ($res['code'] !== 200 || empty($res['data']['items'])) {
                break;
            }

            $dataList = $res['data'];
            $allData = array_merge($allData, $dataList['items']);
            $page_no++;

            if (empty($logId)) {
                $name = $day == 2 ? '每日更新' : '全部转存';
                $logId = $this->SourceLogModel->addLog($name, $dataList['total_result'], json_encode([
                    'type' => 'transferall', 'cat' => $source_category_id, 'day' => $day
                ], JSON_UNESCAPED_UNICODE));
            }

            if ($page_no > 1000) {
                break;
            }
        }

        foreach ($allData as $i => $data) {
            $this->processSingleData($data, $logId, count($allData), 0, $i);
        }

        $this->SourceLogModel->editLog($logId, count($allData), '', '', 3);
    }

    function processSingleData($value, $logId = 0, $total_result = 0, $isType = 0, $idx = -1)
    {
        $__hasOverride = isset($value['is_type_override']) && $value['is_type_override'] !== '' && $value['is_type_override'] !== null;
        $__override = $__hasOverride ? (int)$value['is_type_override'] : null;
        $__dtype = $__hasOverride ? $__override : ((!empty($value['links']) && is_array($value['links']) && count($value['links']) > 1) ? 6 : determineIsType($value['url']));
        $detail = $this->model->where('title', $value['title'])->where('is_type', $__dtype)->find();
        if (!empty($detail)) {
            if (!empty($logId)) {
                $this->SourceLogModel->editLog($logId, $total_result, 'skip_num', '重复跳过转存');
                $this->clearFail($logId, $idx);
            }
            return;
        }

// 合集（一格里多个链接）：不做转存校验，直接入库
        if (!empty($value['links']) && is_array($value['links']) && count($value['links']) > 1) {
            $title = trim((string)($value['title'] ?? ''));
            if ($title === '') { $title = '未命名合集'; }
            $firstUrl = (string)$value['url'];
            $multiUrl = !empty($value['raw_link']) ? (string)$value['raw_link'] : '';
            if ($multiUrl === '' && !empty($value['links']) && is_array($value['links'])) {
                $__parts = [];
                foreach ($value['links'] as $__lk) {
                    if (is_array($__lk)) { $__parts[] = (string)($__lk['url'] ?? ''); }
                    elseif (is_string($__lk)) { $__parts[] = $__lk; }
                }
                $multiUrl = implode("\n", array_filter($__parts));
            }
            if ($multiUrl === '') { $multiUrl = $firstUrl; }
            $source_category_id = $value['source_category_id'] ?? $this->source_category_id;
            $this->model->insertGetId([
                'title' => $title,
                'url' => $multiUrl,
                'is_type' => $__hasOverride ? $__override : 6,
                'code' => '',
                'is_pure' => 0,
                'links' => json_encode($value['links'], JSON_UNESCAPED_UNICODE),
                'source_category_id' => $source_category_id,
                'remark' => (string)($value['remark'] ?? ''),
                'description' => (string)($value['description'] ?? ''),
                'vod_content' => (string)($value['vod_content'] ?? ''),
                'create_time' => time(),
                'update_time' => time(),
            ]);
            if (!empty($logId)) {
                $this->SourceLogModel->editLog($logId, $total_result, 'new_num', '');
                $this->clearFail($logId, $idx);
            }
            return;
        }
        $url = $value['url'];
        $substring = (strpos($url, '139.com') !== false) ? 's/' : strstr($url, 's/');
        if ($substring === false) {
            if (!empty($logId)) {
                $this->SourceLogModel->editLog($logId, $total_result, 'fail_num', '资源地址格式有误');
                $this->recordFail($logId, $idx, $value, '资源地址格式有误');
            }
            return;
        }

        $urlData = [
            'expired_type' => 1,  // 1正式资源 2临时资源
            'url' => $url,
            'code' => $value['code'] ?? '',
            'isType' => $isType
        ];

        $transfer = new \netdisk\Transfer();
        $res = $transfer->transfer($urlData);

        if ($res['code'] !== 200) {
            if (!empty($logId)) {
                $this->SourceLogModel->editLog($logId, $total_result, 'fail_num', $res['message']);
                $this->recordFail($logId, $idx, $value, $res['message']);
            }
            return;
        }

        $title = empty($value['title']) ? preg_replace('/^\d+\./', '', $res['data']['title']) : $value['title'];
        $source_category_id = $value['source_category_id'] ?? $this->source_category_id;

        $saveUrl = $res['data']['share_url'];
        if (isset($value['pure']) && (int)$value['pure'] == 0 && !empty($value['raw_link'])) {
            // 多串：保存完整原始内容（文字+链接全部保留），便于后台查看与编辑
            $saveUrl = $value['raw_link'];
        }
        $data = [
            "title" => $title,
            "url" => $saveUrl,
            "is_type" => $__hasOverride ? $__override : ((isset($value['pure']) && (int)$value['pure'] == 0) ? 6 : determineIsType($res['data']['share_url'])),
            "code" => $res['data']['code'] ?? $value['code'] ?? '',
            "source_category_id" => $source_category_id,
            "remark" => (string)($value['remark'] ?? ''),
            "description" => (string)($value['description'] ?? ''),
            "vod_content" => (string)($value['vod_content'] ?? ''),
            "is_pure" => isset($value['pure']) ? (int)$value['pure'] : 1,
            "update_time" => time(),
            "create_time" => time(),
            "fid" => is_array($res['data']['fid'] ?? '') ? json_encode($res['data']['fid']) : ($res['data']['fid'] ?? '')
        ];

        $this->model->insertGetId($data);
        if (!empty($logId)) {
            $this->SourceLogModel->editLog($logId, $total_result, 'new_num', '');
            $this->clearFail($logId, $idx);
        }
    }

    /**
     * 记录失败明细，供「只重试失败」使用
     */
    private function recordFail($logId, $idx, $value, $reason)
    {
        if (empty($logId) || $idx < 0) {
            return;
        }
        try {
            \think\facade\Db::name('source_fail')->insert([
                'source_log_id' => (int) $logId,
                'idx'           => (int) $idx,
                'url'           => mb_substr((string) ($value['url'] ?? ''), 0, 480),
                'title'         => mb_substr((string) ($value['title'] ?? ''), 0, 480),
                'code'          => mb_substr((string) ($value['code'] ?? ''), 0, 90),
                'reason'        => mb_substr((string) $reason, 0, 240),
                'raw'           => json_encode($value, JSON_UNESCAPED_UNICODE),
                'create_time'   => time(),
            ]);
        } catch (\Throwable $e) {
        }
    }

    /**
     * 该条已成功或无需再处理，移除失败标记
     */
    private function clearFail($logId, $idx)
    {
        if (empty($logId) || $idx < 0) {
            return;
        }
        try {
            \think\facade\Db::name('source_fail')
                ->where('source_log_id', (int) $logId)
                ->where('idx', (int) $idx)
                ->delete();
        } catch (\Throwable $e) {
        }
    }
}
