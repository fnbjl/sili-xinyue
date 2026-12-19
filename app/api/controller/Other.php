<?php

namespace app\api\controller;

use think\App;
use think\facade\Cache;
use think\facade\Request;
use app\api\QfShop;
use app\model\Source as SourceModel;
use app\model\Days as DaysModel;
use app\model\ApiList as ApiListModel;

class Other extends QfShop
{
    // 线路请求超时秒数（后台「测试」时会临时调短）
    protected $apiTimeout = 12;

    /** 非夸克网盘测活的出口配置 */
    private $panProxy = '';
    private $panTimeout = 5;

    public function __construct(App $app)
    {
        parent::__construct($app);
        $this->model = new SourceModel();
        $this->ApiListModel = new ApiListModel();
    }

    /**
     * 全网搜索 该接口用户网页端使用
     * 
     * @return void
     */
    /**
     * 搜索结果缓存 TTL（秒）：后台 qf_conf.search_res_cache_min，默认 5 分钟，0 = 关闭
     */
    private function sseResTtl()
    {
        static $ttl = null;
        if ($ttl !== null) { return $ttl; }
        try {
            $v = \think\facade\Db::table('qf_conf')->where('conf_key', 'search_res_cache_min')->value('conf_value');
        } catch (\Throwable $e) {
            $v = null;
        }
        $v = ($v === null || $v === '') ? 5 : (int)$v;
        $ttl = $v > 0 ? $v * 60 : 0;
        return $ttl;
    }

    private function sseResGet($title, $is_type, $is_show)
    {
        if ($this->sseResTtl() <= 0) { return null; }
        $k = 'sseres:' . md5($title . '|' . $is_type . '|' . $is_show . '|v2');
        try {
            $v = \think\facade\Cache::get($k);
        } catch (\Throwable $e) {
            return null;
        }
        return is_array($v) ? $v : null;
    }

    private function sseResPut($title, $is_type, $is_show, $lines)
    {
        if ($this->sseResTtl() <= 0 || empty($lines)) { return; }
        $k = 'sseres:' . md5($title . '|' . $is_type . '|' . $is_show . '|v2');
        try {
            \think\facade\Cache::set($k, $lines, $this->sseResTtl());
        } catch (\Throwable $e) { }
    }

    /**
     * SSE 单行输出：同时记入 $GLOBALS['__sseBuf']，供结束时写缓存
     */
    private $__lineTop = 0;

    private function markLineTop($line)
    {
        $this->__lineTop = ((int)(isset($line['weight']) ? $line['weight'] : 0) >= 1000000) ? 1 : 0;
    }

    private function sseOut($line)
    {
        echo $line;
        if (!isset($GLOBALS['__sseBuf'])) { $GLOBALS['__sseBuf'] = []; }
        $GLOBALS['__sseBuf'][] = $line;
        if (ob_get_level() > 0) { @ob_flush(); }
        @flush();
    }

    /**
     * 后台「搜索与风控 / 搜索结果开关 / 获取资源缓存」配置（读 qf_conf，带安全默认值）
     */
    private function __sconf()
    {
        static $c = null;
        if ($c !== null) { return $c; }
        $get = function ($k, $d = '') {
            try {
                $v = \think\facade\Db::table('qf_conf')->where('conf_key', $k)->value('conf_value');
            } catch (\Throwable $e) {
                $v = null;
            }
            return ($v === null || $v === '') ? $d : (string)$v;
        };
        $c = [
            'types' => trim($get('search_types', '')),
            'cap' => max(0, (int)$get('search_max_per_type', 0)),
            'purify' => $get('purify_output', '1') !== '0',
            'block' => $get('block_input', '1') !== '0',
            'words' => trim($get('sensitive_words', '')),
            'minlen' => max(1, (int)$get('search_min_len', 1)),
            'rate' => max(0, (int)$get('api_rate_limit', 0)),
            'conc' => max(0, (int)$get('api_ip_concurrency', 0)),
            'cacheMin' => max(0, (int)$get('res_cache_minutes', 10)),
            'mode' => ($get('title_match_mode', 'smart') === 'strict') ? 'strict' : 'smart',
        ];
        return $c;
    }

    /**
     * 结果出流前的统一过滤：网盘类型开关、输出净化、单类型条数上限
     */
    private function ssePass(&$item)
    {
        if (!isset($item['srcTop'])) { $item['srcTop'] = $this->__lineTop ? 1 : 0; }
        $c = $this->__sconf();
        // 标题匹配：严格 = 标题必须完整包含搜索词（忽略大小写），不包含直接丢弃；智能 = 宽松不过滤
        if ($c['mode'] === 'strict') {
            $kw = isset($GLOBALS['__sse_kw']) ? trim((string)$GLOBALS['__sse_kw']) : '';
            if ($kw !== '') {
                $mt = (string)(isset($item['title']) ? $item['title'] : '');
                if (mb_stripos($mt, $kw) === false) { return false; }
            }
        }
        $t = (string)(isset($item['is_type']) ? $item['is_type'] : '');
        if ($c['types'] !== '') {
            $allow = array_values(array_filter(explode(',', $c['types']), function ($x) {
                return trim($x) !== '';
            }));
            if (!in_array($t, $allow, true)) { return false; }
        }
        if ($c['purify'] && $c['words'] !== '') {
            $title = (string)(isset($item['title']) ? $item['title'] : '');
            foreach (explode(',', $c['words']) as $w) {
                $w = trim($w);
                if ($w !== '' && mb_strpos($title, $w) !== false) { return false; }
            }
        }
        if ($c['cap'] > 0) {
            if (!isset($GLOBALS['__pass_count'])) { $GLOBALS['__pass_count'] = []; }
            $n = isset($GLOBALS['__pass_count'][$t]) ? $GLOBALS['__pass_count'][$t] : 0;
            if ($n >= $c['cap']) { return false; }
            $GLOBALS['__pass_count'][$t] = $n + 1;
        }
        return true;
    }

    public function web_search()
    {
        // 设置 SSE 响应头
        header('Content-Type: text/event-stream');
        header('Cache-Control: no-cache');
        header('Connection: keep-alive');
        header('X-Accel-Buffering: no'); // 防止 Nginx 缓冲

        // 立刻回一个 SSE 注释行：否则要等第一条线路抓回来才有输出，首字节要等 3 秒以上
        echo ": xy-sse-open\n\n";
        if (ob_get_level() > 0) { @ob_flush(); }
        @flush();

        $title = input('title', '');
        $GLOBALS['__sse_kw'] = $title; // 供 ssePass 做「标题严格匹配」用

        // ===== 后台「搜索与风控」：最小长度 / 敏感词拦截 / 频率与并发限制 =====
        $__sc = $this->__sconf();
        if (mb_strlen(trim($title)) < $__sc['minlen']) {
            echo "data: [DONE] 搜索词太短\n\n";
            ob_flush();
            flush();
            exit;
        }
        // 站点在 Cloudflare 后面，REMOTE_ADDR 是 CF 节点 IP（每次请求还不一样），
        // 必须取真实访客 IP，否则按 IP 的限频/并发统计全部失效
        $__ip = '';
        foreach (['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'] as $__h) {
            if (!empty($_SERVER[$__h])) {
                $__tmp = explode(',', (string)$_SERVER[$__h]);
                $__ip = trim($__tmp[0]);
                break;
            }
        }
        if ($__ip === '') { $__ip = '0'; }
        if ($__sc['rate'] > 0) {
            $__rk = 'srate:' . md5($__ip . ':' . date('YmdHi'));
            $__rn = (int)\think\facade\Cache::get($__rk);
            if ($__rn >= $__sc['rate']) {
                echo "data: " . json_encode(['__notice' => 'freq', 'retry' => 30], JSON_UNESCAPED_UNICODE) . "\n\n";
                ob_flush();
                flush();
                exit;
            }
            \think\facade\Cache::set($__rk, $__rn + 1, 70);
        }
        if ($__sc['conc'] > 0) {
            $__ck = 'sconc:' . md5($__ip);
            $__cn = (int)\think\facade\Cache::get($__ck);
            if ($__cn >= $__sc['conc']) {
                echo "data: " . json_encode(['__notice' => 'freq', 'retry' => 5], JSON_UNESCAPED_UNICODE) . "\n\n";
                ob_flush();
                flush();
                exit;
            }
            \think\facade\Cache::set($__ck, $__cn + 1, 300);
            register_shutdown_function(function () use ($__ck) {
                try {
                    $n = (int)\think\facade\Cache::get($__ck);
                    \think\facade\Cache::set($__ck, max(0, $n - 1), 300);
                } catch (\Throwable $e) { }
            });
        }

        // 被屏蔽的关键词，用逗号分隔（配置文件 + 后台敏感词库）
        $banKeywords = explode(',', Config('qfshop.ban_keywords') . ($__sc['block'] ? ',' . $__sc['words'] : ''));
        // 检查$name是否包含屏蔽关键词
        $blocked = false;
        foreach ($banKeywords as $keyword) {
            $keyword = trim($keyword);
            if ($keyword !== '' && mb_strpos($title, $keyword) !== false) {
                $blocked = true;
                break;
            }
        }

        if (empty($title) || $blocked) {
            echo "data: [DONE] 无搜索词\n\n";
            ob_flush();
            flush();
            exit;
        }
        // 来源开关：盘搜搜索关闭时直接返回空
        $__usePanport = (string)\think\facade\Db::table('qf_conf')->where('conf_key', 'search_use_panport')->value('conf_value');
        if ($__usePanport === '0') {
            echo "data: [DONE]\n\n";
            ob_flush();
            flush();
            exit;
        }
        $is_type = input('is_type', 0); //0夸克  2百度 3Uc 4迅雷
        $is_show = input('is_show', 0); //0加密网址  1显示网址

        // ===== 搜索结果短缓存：同一关键词 + 类型在 TTL 内直接回放，不再全量重搜 =====
        $__sseHit = $this->sseResGet($title, $is_type, $is_show);
        if (is_array($__sseHit) && $__sseHit) {
            foreach ($__sseHit as $__hl) { echo $__hl; }
            echo "data: [DONE]\n\n";
            if (ob_get_level() > 0) { @ob_flush(); }
            @flush();
            exit;
        }

        $GLOBALS['__freq'] = 0;
        $GLOBALS['__all_seen'] = [];
        $GLOBALS['__all_total'] = 0;
        $GLOBALS['__type_count'] = [];
        $allMode = ($is_type == -1);
        $GLOBALS['__allMode'] = $allMode;
        // 全部模式：上游一次调用即返回所有网盘类型，只需一条线路
        $lines = $this->ApiListModel->where('status', 1)->whereRaw('FIND_IN_SET(?, pantype)', [$allMode ? '0' : (string)$is_type])->order('weight desc')->select()->toArray();

        // 获取自定义线路并合并到线路列表前面
        $lines = array_merge($this->getCustomLines(), $lines);
        // 后台置顶的线路（weight 带 1000000 偏移）必须排在最前先搜，且不被下面的 TG 前置打乱
        $__topLines = [];
        $__normalLines = [];
        foreach ($lines as $__l) {
            if ((int)($__l['weight'] ?? 0) >= 1000000) { $__topLines[] = $__l; } else { $__normalLines[] = $__l; }
        }
        // 分类顺序：读取后台「接口配置」拖拽保存的顺序（xy_source_tab_order，默认 tg,api,html）
        $__tabOrder = ['tg', 'api', 'html'];
        try {
            $__to = trim((string)\think\facade\Db::table('qf_conf')->where('conf_key', 'xy_source_tab_order')->value('conf_value'));
            if ($__to !== '') {
                $__tmpOrder = [];
                foreach (explode(',', $__to) as $__tk) {
                    $__tk = trim($__tk);
                    if (in_array($__tk, ['tg', 'api', 'html'], true) && !in_array($__tk, $__tmpOrder, true)) { $__tmpOrder[] = $__tk; }
                }
                if (!empty($__tmpOrder)) { $__tabOrder = $__tmpOrder; }
            }
        } catch (\Throwable $e) { }
        // 按分类把线路分桶（tg=Telegram 频道，html=插件扩展/网页，api=其它 API）
        $__buckets = ['tg' => [], 'html' => [], 'api' => []];
        foreach ($__normalLines as $__l) {
            $__lt = (string)($__l['type'] ?? 'api');
            if ($__lt === 'tg') { $__buckets['tg'][] = $__l; }
            else { $__buckets['api'][] = $__l; }
        }
        $__ordered = [];
        foreach ($__tabOrder as $__bt) {
            if (!empty($__buckets[$__bt])) { $__ordered = array_merge($__ordered, $__buckets[$__bt]); }
        }
        // 置顶线路永远在整条队列的最前面
        $lines = $__topLines ? array_merge($__topLines, $__ordered) : $__ordered;
        // 插件扩展：PanSou 风格插件直接编入搜索流程，不依赖后台线路
        $__psLines = $this->pluginLines($lines);
        if (!empty($__psLines)) { $lines = array_merge($__psLines, $lines); }

        // 线路总开关：关闭时本次搜索不使用任何线路，但不动各线路自身的启用状态

        try {

            $__lineMaster = (string)\think\facade\Db::table('qf_conf')->where('conf_key', 'search_master_on')->value('conf_value');

            if ($__lineMaster === '0') { $lines = []; }

        } catch (\Throwable $e) { }
        $tgDone = false;

        if (!$lines || count($lines) == 0) {
            echo "data: [DONE] 暂无可用线路\n\n";
            ob_flush();
            flush();
            exit;
        }

        foreach ($lines as $line) {
            $this->markLineTop($line);
            $result = [];
            echo "线路：" . $line['name'] . "\n\n";
            $type = $line['type'] ?? 'api';
            if ($type === 'tg') {
                // TG 线路多：一次性并发抓取，逐条完成逐条输出，后面的 TG 循环直接跳过
                if (!$tgDone) {
                    $tgDone = true;
                    if (ob_get_level() > 0) { @ob_flush(); }
                    @flush();
                    $__tgRaw = trim((string)\think\facade\Db::table('qf_conf')->where('conf_key', 'tg_concurrency')->value('conf_value'));
                    $__tgConc = [12, 24, 48];
                    if ($__tgRaw !== '') {
                        $__tgParts = array_values(array_filter(array_map('trim', explode(',', $__tgRaw)), function ($x) { return $x !== ''; }));
                        if (count($__tgParts) === 3) {
                            $__tgConc = array_map(function ($x) { return max(1, min(48, (int)$x)); }, $__tgParts);
                        }
                    }
                    $this->streamTgLines($lines, $title, $is_type, $is_show, $__tgConc, 2.5);
                }
                continue;
            } else if ($type === 'api') {
                if (strpos($line['url'], '/openapi/search') !== false) {
                    $__t0 = microtime(true);
                    if ($allMode && (int)$line['count'] < 60) { $line['count'] = 60; }
                    $__n = $this->handleApiStream($line, $title, $is_show, $allMode, 4);
                    if (!empty($GLOBALS['__freq'])) {
                        echo "data: " . json_encode(['__notice' => 'freq', 'retry' => 5], JSON_UNESCAPED_UNICODE) . "\n\n";
                        ob_flush();
                        flush();
                        break;
                    }
                    if ($__n === 0 && (microtime(true) - $__t0) < 4) {
                        $__try = $allMode ? 1 : 2;
                        for ($__i = 0; $__i < $__try; $__i++) {
                            usleep($allMode ? 1200000 : 1800000);
                            $__n = $this->handleApiStream($line, $title, $is_show, $allMode, 4);
                            if ($__n > 0) {
                                break;
                            }
                        }
                        if (!empty($GLOBALS['__freq'])) {
                            echo "data: " . json_encode(['__notice' => 'freq', 'retry' => 5], JSON_UNESCAPED_UNICODE) . "\n\n";
                            ob_flush();
                            flush();
                            break;
                        }
                    }
                    continue;
                }
                $result = $this->handleApi($line, $title, $allMode ? -1 : (int)$is_type);
                if (!empty($GLOBALS['__freq'])) {
                    echo "data: " . json_encode(['__notice' => 'freq', 'retry' => 5], JSON_UNESCAPED_UNICODE) . "\n\n";
                    ob_flush();
                    flush();
                    break;
                }
            } else if ($type === 'ps') {
                $result = $this->handlePlugin($line, $title);
            } else if ($type === 'kk') {
                $result = $this->handleKk($line, $title, $line['num']);
            }

            foreach ($result as $item) {
                // 来源标签兜底：插件 / API / 网页 / kk 线路原先不带 src，前台就不显示来源
                if (empty($item['src'])) {
                    $__type = (string)($line['type'] ?? 'api');
                    $__name = trim((string)($line['name'] ?? ''));
                    if ($__type === 'ps') {
                        $__name = trim(preg_replace('/^插件\s*[·:\s]\s*/u', '', $__name));
                        // 在线文档（doc）插件：前台来源标签显示 yx:（粉色框），其它插件仍是「插件」
                        $__rawUrl = trim((string)($line['url'] ?? ''));
                        $__tag = (stripos($__rawUrl, 'doc|') === 0) ? 'yx' : '插件';
                    } elseif ($__type === 'kk') {
                        $__tag = 'kk';
                    } else {
                        $__tag = 'api';
                    }
                    $item['src'] = $__name !== '' ? ($__tag . ':' . $__name) : $__tag;
                }
                $item['is_type'] = determineIsType($item['url']);
                $item['code'] = (preg_match('/[?&]pwd=([^&\s]+)/', (string)$item['url'], $__tcm) ? $__tcm[1] : '');
                if (Config('qfshop.is_quan_zc') == 1) {
                    //检测是否有效
                    $infoData = $this->verificationUrl($item['url']);
                    if (!empty($infoData['stoken'])) {
                        $item['stoken'] = $infoData['stoken'];
                    }
                    if ($infoData === 0) {
                        continue;
                    }
                }
                if (!$this->ssePass($item)) { continue; }
                if (config('qfshop.is_quan_type') != 1 && $is_show != 1) {
                    $item['url'] = encryptObject($item['url']);
                }
                $this->sseOut("data: " . str_replace(["\n", "\r"], '', json_encode($item, JSON_UNESCAPED_UNICODE)) . "\n\n");
            }
        }
        if (empty($GLOBALS['__freq'])) {
            $this->sseResPut($title, $is_type, $is_show, isset($GLOBALS['__sseBuf']) ? $GLOBALS['__sseBuf'] : []);
        }
        echo "data: [DONE]\n\n";
        ob_flush();
        flush();
        $this->prefetchFirst();
        exit;
    }

    /**
     * 全网搜索 该接口仅用于机器人和微信对话时使用
     * 
     * @return void
     */
    /**
     * 本地库是否有该关键词的结果（供前台换词时提示「查看本地搜」）
     */
    public function local_has()
    {
        $title = trim((string)input('title', ''));
        if ($title === '') { return jok('ok', ['total' => 0]); }
        try {
            $n = $this->model->where([['status', '=', 1], ['is_delete', '=', 0], ['is_time', '=', 1]])
                ->where('title|description', 'like', '%' . $title . '%')
                ->count();
        } catch (\Throwable $e) {
            $n = 0;
        }
        return jok('ok', ['total' => (int)$n]);
    }

    public function all_search($param = '')
    {
        $title = $param ?: input('title', '');
        if (empty($title)) {
            return jerr("请输入要看的内容");
        }
        $is_type = 0; //0夸克  2百度

        $map[] = ['status', '=', 1];
        $map[] = ['is_delete', '=', 0];
        $map[] = ['is_time', '=', 1];
        $map[] = ['title|description', 'like', '%' . trim($title) . '%'];

        $urls = $this->model->where($map)->field('source_id as id, title, url,is_time')->order('update_time', 'desc')->limit(5)->select()->toArray();
        if (!empty($urls)) {
            $ids = array_column($urls, 'id');
            $this->model->whereIn('source_id', $ids)->update(['update_time' => time()]);
            return !empty($param) ? $urls : jok('临时资源获取成功', $urls);
        }

        //同一个搜索内容锁机
        if (Cache::has($title)) {
            // 检查缓存中是否已有结果
            return !empty($param) ? Cache::get($title) : jok('临时资源获取成功', Cache::get($title));
        }

        // 检查是否有正在处理的请求
        if (Cache::has($title . '_processing')) {
            // 如果当前正在处理相同关键词的请求，等待结果
            $startTime = time(); // 记录开始时间
            while (Cache::has($title . '_processing')) {
                usleep(1000000); // 暂停1秒

                // 检查是否超过60秒
                if (time() - $startTime > 60) {
                    return !empty($param) ? [] : jok('临时资源获取成功', []);
                }
            }
            return !empty($param) ? Cache::get($title) : jok('临时资源获取成功', Cache::get($title));
        }

        // 设置处理状态为正在处理
        Cache::set($title . '_processing', true, 60); // 锁定60秒


        $typeV = input('type', 0);

        $searchList = []; //查询的结果集
        $datas = []; //最终转存后的数据
        $num_total = 2; //最多想要几条转存后的结果
        $num_success = 0;

        $datas_zc = []; //最终未转存的数据
        $num_total_zc = $typeV == 1 ? 3 : 0; //最多想要几条未转存的结果
        $num_success_zc = 0;

        // 后台 07「搜索结果开关」的类型白名单：只算一次，解析时被关掉的类型直接跳过
        $__allowTypes = [];
        $__ctRaw = $this->__sconf()['types'];
        if ($__ctRaw !== '') {
            foreach (explode(',', $__ctRaw) as $__ctOne) {
                $__ctOne = trim($__ctOne);
                if ($__ctOne !== '') { $__allowTypes[] = $__ctOne; }
            }
        }

        // 查找一条可用线路
        $lines = $this->ApiListModel->where('status', 1)->whereRaw('FIND_IN_SET(?, pantype)', [(string)$is_type])->order('weight desc')->select()->toArray();;

        // 获取自定义线路并合并到线路列表前面
        $lines = array_merge($this->getCustomLines(), $lines);
        // 插件扩展：同上，直接编入
        $__psLines = $this->pluginLines($lines);
        if (!empty($__psLines)) { $lines = array_merge($__psLines, $lines); }
        $tgPre = null;

        if (!$lines || count($lines) == 0) {
            Cache::set($title, $datas, 60); // 缓存结果60秒
            Cache::delete($title . '_processing'); // 解锁
            return !empty($param) ? $datas : jok('临时资源获取成功', $datas);
        }

        foreach ($lines as $line) {
            if ($num_success >= $num_total && $num_success_zc >= $num_total_zc) {
                break;
            }
            $result = [];
            $type = $line['type'] ?? 'api';
            if ($type === 'tg') {
            if ($tgPre === null) {
                if (ob_get_level() > 0) { @ob_flush(); }
                @flush();
                $tgPre = $this->prefetchTgLines($lines, $title, 12, 6);
            }
            $result = isset($tgPre[$line['id']]) ? $this->handleTgHtml($line, $title, $tgPre[$line['id']]) : $this->handleTg($line, $title);
            } else if ($type === 'api') {
                $result = $this->handleApi($line, $title);
            } else if ($type === 'ps') {
                $result = $this->handlePlugin($line, $title);
            } else if ($type === 'kk') {
                $result = $this->handleKk($line, $title, $line['num']);
            }

            foreach ($result as $item) {
                // 关掉的网盘类型：不做测活(verificationUrl)、不做转存(processUrl)，直接丢掉
                if (!empty($__allowTypes) && !in_array((string)determineIsType((string)$item['url']), $__allowTypes, true)) {
                    continue;
                }
                if ($num_success < $num_total) {
                    //检测是否有效
                    $infoData = $this->verificationUrl($item['url']);
                    if (!empty($infoData['stoken'])) {
                        $item['stoken'] = $infoData['stoken'];
                    }
                    if ($infoData !== 0) {
                        if (!$this->urlExists($searchList, $item['url'])) {
                            $searchList[] = $item;
                            $this->processUrl($item, $num_success, $datas);
                        }
                    }
                } else if ($num_success_zc < $num_total_zc) {
                    //检测是否有效
                    $infoData = $this->verificationUrl($item['url']);
                    if (!empty($infoData['stoken'])) {
                        $item['stoken'] = $infoData['stoken'];
                    }
                    if ($infoData !== 0) {
                        if (!$this->urlExists($searchList, $item['url'])) {
                            $titles = array_column($searchList, 'title');
                            if (!in_array($item['title'], $titles)) {
                                $searchList[] = $item;
                                $datas_zc[] = $item;
                                $num_success_zc++;
                            }
                        }
                    }
                }
            }
        }
        Cache::set($title, $datas, 60); // 缓存结果60秒
        Cache::delete($title . '_processing'); // 解锁

        if ($typeV == 1) {
            $datas = array_merge($datas, $datas_zc);
        }

        return !empty($param) ? $datas : jok('临时资源获取成功', $datas);
    }

/**
     * 盘搜「转存分享」模式：用资源 id 换取分享链接
     * POST /openapi/transfer {id} -> task_id -> 轮询 GET /openapi/transfer/{task_id}
     */
protected function resolveTransferShares($items, $baseUrl, $headerArr)
    {
        $limit = 5;
        $jsonHeaders = $headerArr;
        $jsonHeaders[] = 'Content-Type: application/json';

        // 1) 收集需要转存的条目
        $pending = [];
        foreach ($items as $i => $row) {
            if (!empty($row['url'])) { continue; }
            if (empty($row['id'])) { continue; }
            if (count($pending) >= $limit) { continue; }
            $pending[$i] = $row['id'];
        }
        if (empty($pending)) {
            return $items;
        }

        $shares = [];

        // 2) 并发提交转存任务
        $mh = curl_multi_init();
        $handles = [];
        foreach ($pending as $i => $id) {
            $ch = curl_init($baseUrl . '/openapi/transfer');
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => json_encode(['id' => $id]),
                CURLOPT_HTTPHEADER     => $jsonHeaders,
                CURLOPT_TIMEOUT        => 8,
                CURLOPT_CONNECTTIMEOUT => 5,
            ]);
            curl_multi_add_handle($mh, $ch);
            $handles[$i] = $ch;
        }
        $running = null;
        do {
            curl_multi_exec($mh, $running);
            curl_multi_select($mh, 0.2);
        } while ($running > 0);

        $tasks = [];
        foreach ($handles as $i => $ch) {
            $d = json_decode(curl_multi_getcontent($ch), true);
            curl_multi_remove_handle($mh, $ch);
            curl_close($ch);
            // 直返模式下盘搜不会真转存，只回原始链接（fallback），视为失败
            if (!empty($d['data']['fallback'])) {
                continue;
            }
            if (!empty($d['data']['share_url'])) {
                $shares[$i] = $d['data']['share_url'];
            } elseif (!empty($d['data']['task_id'])) {
                $tasks[$i] = $d['data']['task_id'];
            }
        }
        curl_multi_close($mh);

        // 3) 并发轮询任务状态
        $deadline = microtime(true) + 8.0;
        while (!empty($tasks) && microtime(true) < $deadline) {
            usleep(400000);
            $mh = curl_multi_init();
            $hs = [];
            foreach ($tasks as $i => $tid) {
                $ch = curl_init($baseUrl . '/openapi/transfer/' . $tid);
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_HTTPHEADER     => $headerArr,
                    CURLOPT_TIMEOUT        => 6,
                    CURLOPT_CONNECTTIMEOUT => 4,
                ]);
                curl_multi_add_handle($mh, $ch);
                $hs[$i] = $ch;
            }
            $running = null;
            do {
                curl_multi_exec($mh, $running);
                curl_multi_select($mh, 0.2);
            } while ($running > 0);

            foreach ($hs as $i => $ch) {
                $d = json_decode(curl_multi_getcontent($ch), true);
                curl_multi_remove_handle($mh, $ch);
                curl_close($ch);
                $st = isset($d['data']['status']) ? $d['data']['status'] : '';
                if ($st === 'done') {
                    if (!empty($d['data']['share_url'])) {
                        $shares[$i] = $d['data']['share_url'];
                    }
                    unset($tasks[$i]);
                } elseif ($st === 'failed') {
                    unset($tasks[$i]);
                }
            }
            curl_multi_close($mh);
        }

        // 4) 组装结果
        $out = [];
        foreach ($items as $i => $row) {
            if (!empty($row['url'])) {
                $out[] = $row;
                continue;
            }
            if (isset($shares[$i])) {
                $row['url'] = $shares[$i];
                $out[] = $row;
            }
        }

        return $out;
    }
/**
     * 流式搜索：列表秒出，测活状态后台批量校验后推送
     */
    protected function handleApiStream($line, $title, $is_show, $allTypes = false, $timeoutSec = 4)
    {
        $this->markLineTop($line);
        $type     = (int)explode(',', (string)$line['pantype'])[0];
        $maxCount = (int)$line['count'];
        if ($maxCount <= 0) {
            return 0;
        }
        $panTypeName = [0 => 'quark', 2 => 'baidu', 3 => 'uc', 4 => 'xunlei'];
        $wantType    = $panTypeName[$type] ?? '';
        if ($allTypes) {
            $wantType = '';
            $type = -1;
        }

        $headers = json_decode($line['headers'], true) ?: [];
        $params  = json_decode($line['fixed_params'], true) ?: [];
        foreach ($params as &$val) {
            $val = str_replace('{keyword}', $title, $val);
        }
        unset($val);

        $headerArr = [];
        foreach ($headers as $k => $v) {
            $headerArr[] = "$k: $v";
        }
        $jsonHeaders = $headerArr;
        $jsonHeaders[] = 'Content-Type: application/json';
        $baseUrl = preg_replace('#/openapi/.*$#', '', $line['url']);

        $url = preg_replace('#/openapi/search$#', '/openapi/search_stream', $line['url']);
        $url .= (strpos($url, '?') === false ? '?' : '&') . http_build_query($params);
        // 网盘类型下推：前台关掉的类型不必让上游搜（PanSou 支持 cloud_types，逗号分隔）
        $__typeMap = [0 => 'quark', 1 => 'aliyun', 2 => 'baidu', 3 => 'uc', 4 => 'xunlei', 5 => 'mobile', 8 => 'magnet'];
        $__wantCloud = [];
        if ($wantType !== '') {
            $__wantCloud[] = $wantType;
        } else {
            $__ct = $this->__sconf()['types'];
            if ($__ct !== '') {
                foreach (explode(',', $__ct) as $__t) {
                    $__t = trim($__t);
                    if ($__t !== '' && isset($__typeMap[(int)$__t])) {
                        $__wantCloud[] = $__typeMap[(int)$__t];
                    }
                }
            }
        }
        $__wantCloud = array_values(array_unique($__wantCloud));
        if (!empty($__wantCloud) && !isset($params['cloud_types'])) {
            $url .= '&cloud_types=' . rawurlencode(implode(',', $__wantCloud));
        }

        $count   = 0;
        $buf     = '';
        $rawAll  = '';
        $httpCode = 0;
        $emitted = [];
        $status  = [];
        $rows    = [];

        $emitRow = function ($row) use (&$count, $maxCount) {
            if (!empty($GLOBALS['__bufMode'])) {
                return true;
            }
            if ($count >= $maxCount) {
                return false;
            }
            $__rid = isset($row['id']) ? $row['id'] : '';
            if ($__rid !== '' && isset($GLOBALS['__all_seen'][$__rid])) {
                return true;
            }
            if (!empty($GLOBALS['__allMode'])) {
                $__t = (int)(isset($row['is_type']) ? $row['is_type'] : 9);
                if (!in_array($__t, [0, 2, 3, 4, 5], true)) {
                    return true;
                }
                $__c = isset($GLOBALS['__type_count'][$__t]) ? $GLOBALS['__type_count'][$__t] : 0;
                if ($__c >= 10) {
                    return true;
                }
                $GLOBALS['__type_count'][$__t] = $__c + 1;
            }
            if (isset($GLOBALS['__all_total']) && $GLOBALS['__all_total'] >= 80) {
                return false;
            }
            if ($__rid !== '') {
                $GLOBALS['__all_seen'][$__rid] = 1;
                $GLOBALS['__all_total'] = isset($GLOBALS['__all_total']) ? $GLOBALS['__all_total'] + 1 : 1;
            }
            $row['srcTop'] = $this->__lineTop ? 1 : 0;
            $this->sseOut("data: " . json_encode($row, JSON_UNESCAPED_UNICODE) . "\n\n");
            $count++;
            return true;
        };

        $emitCheck = function ($rid, $st) {
            echo "data: " . json_encode(['id' => $rid, 'check' => $st, 'is_check' => 1], JSON_UNESCAPED_UNICODE) . "\n\n";
            ob_flush();
            flush();
        };

        $GLOBALS['__bufMode'] = 0;
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_HTTPHEADER     => $headerArr,
            CURLOPT_TIMEOUT        => $timeoutSec,
            CURLOPT_CONNECTTIMEOUT => 5,
        ]);
        curl_setopt($ch, CURLOPT_WRITEFUNCTION, function ($ch, $chunk) use (&$buf, $type, $wantType, $is_show, &$emitted, &$status, &$rows, $emitRow, $emitCheck, &$rawAll) {
            if (strlen($rawAll) < 3000) { $rawAll .= $chunk; }
            $buf .= $chunk;
            while (($pos = strpos($buf, "\n\n")) !== false) {
                $raw = substr($buf, 0, $pos);
                $buf = substr($buf, $pos + 2);

                $evt  = '';
                $data = '';
                foreach (explode("\n", $raw) as $ln) {
                    if (strpos($ln, 'event:') === 0) {
                        $evt = trim(substr($ln, 6));
                    } elseif (strpos($ln, 'data:') === 0) {
                        $data .= trim(substr($ln, 5));
                    }
                }
                if ($data === '') {
                    continue;
                }
                $j = json_decode($data, true);
                $items = isset($j['items']) ? $j['items'] : [];

                if ($evt === 'update') {
                    foreach ($items as $it) {
                        if (!empty($wantType) && isset($it['type']) && $it['type'] !== $wantType) {
                            continue;
                        }
                        $rid = isset($it['id']) ? $it['id'] : '';
                        if ($rid === '' || isset($emitted[$rid])) {
                            continue;
                        }
                        $u = isset($it['url']) ? trim($it['url']) : '';
                        $pw = isset($it['pwd']) ? trim($it['pwd']) : '';
                        if ($u !== '') {
                            $u = rtrim($u, '?&');
                            if ($pw !== '' && strpos($u, 'pwd=') === false) {
                                $u .= (strpos($u, '?') === false ? '?' : '&') . 'pwd=' . $pw;
                            }
                        }
                        $itType = $type;
                        if ($type < 0 && isset($it['type'])) {
                            $m2 = ['quark' => 0, 'aliyun' => 1, 'baidu' => 2, 'uc' => 3, 'xunlei' => 4, 'mobile' => 5];
                            $itType = isset($m2[$it['type']]) ? $m2[$it['type']] : 9;
                        }
                        $rows[$rid] = [
                            'ttype'   => isset($it['type']) ? $it['type'] : $wantType,
                            'title'   => isset($it['note']) ? $it['note'] : '',
                            'url'     => $u,
                            'id'      => $rid,
                            'is_type' => $itType,
                            'check'   => '',
                            'src'     => 'api:' . ($line['name'] ?? ''),
                            'code'    => (preg_match('/[?&]pwd=([^&\s]+)/', $u, $__cm) ? $__cm[1] : ''),
                        ];
                        $emitted[$rid] = 1;
                        if (empty($GLOBALS['__prefetch_id'])) { $GLOBALS['__prefetch_id'] = $rid; }
                        $out = $rows[$rid];
                        if (!empty($out['url']) && Config('qfshop.is_quan_type') != 1 && $is_show != 1) {
                            $out['url'] = encryptObject($out['url']);
                        }
                        $emitRow($out);
                    }
                } elseif ($evt === 'check') {
                    foreach ($items as $it) {
                        $rid = isset($it['id']) ? $it['id'] : '';
                        if ($rid === '') {
                            continue;
                        }
                        $st = isset($it['status']) ? $it['status'] : '';
                        if ($st === '') {
                            continue;
                        }
                        $status[$rid] = $st;
                        if (isset($emitted[$rid])) {
                            $emitCheck($rid, $st);
                        }
                    }
                }
            }
            return strlen($chunk);
        });

        curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if (count($rows) === 0) {
            $limited = ($httpCode === 429 || $httpCode === 503);
            if (!$limited && $rawAll !== '') {
                $limited = (bool)preg_match('/rate[ _-]?limit|too many requests|limit exceeded|429|频繁|频率/i', $rawAll);
            }
            if ($limited) {
                $GLOBALS['__freq'] = 1;
            }
        }

        $todo = [];
        foreach ($rows as $rid => $row) {
            if (isset($status[$rid])) {
                continue;
            }
            if (empty($row['url'])) {
                $emitCheck($rid, 'unknown');
                continue;
            }
            $todo[$rid] = $row;
        }

        foreach (array_chunk($todo, 12, true) as $chunk) {
            $payload = [];
            foreach ($chunk as $rid => $row) {
                $payload[] = ['key' => $rid, 'type' => (isset($row['ttype']) ? $row['ttype'] : $wantType), 'url' => $row['url'], 'pwd' => ''];
            }
            $res = curlHelper($baseUrl . '/openapi/link_check', 'POST', json_encode(['items' => $payload]), $jsonHeaders, []);
            $rd  = json_decode($res['body'], true);
            $results = isset($rd['data']['results']) ? $rd['data']['results'] : [];
            foreach ($chunk as $rid => $row) {
                $st = isset($results[$rid]['status']) ? $results[$rid]['status'] : 'unknown';
                $emitCheck($rid, $st);
            }
        }

        return $count;
    }

/**
    * 按盘搜资源 id 转存并返回分享链接（流式模式使用）
    */
    public function transferById($id)
    {
        $id = trim((string)$id);
        if ($id === '') {
            return null;
        }
        // 盘搜转存开关：关闭时直接返回 null，让调用方回落本地转存
        $__usePp = \think\facade\Db::table('qf_conf')->where('conf_key', 'transfer_use_panport')->value('conf_value');
        if ((string)$__usePp === '0') {
            return null;
        }
        $cacheKey = 'ppshare_' . md5($id);
        if (Cache::has($cacheKey)) {
            return Cache::get($cacheKey)['url'] ?? null;
        }

        $line = \think\facade\Db::table('qf_api_list')
            ->where('status', 1)
            ->where('type', 'api')
            ->whereRaw('FIND_IN_SET(?, pantype)', ['0'])
            ->order('weight desc')
            ->find();
        if (empty($line)) {
            return null;
        }

        $headers = json_decode($line['headers'], true) ?: [];
        $headerArr = [];
        foreach ($headers as $k => $v) {
            $headerArr[] = "$k: $v";
        }
        $jsonHeaders = $headerArr;
        $jsonHeaders[] = 'Content-Type: application/json';
        $baseUrl = preg_replace('#/openapi/.*$#', '', $line['url']);

        // 1) 提交转存
        $tk = Config('qfshop.panport_transfer_key');
        if (empty($tk)) {
            $tk = \think\facade\Db::table('qf_conf')->where('conf_key', 'panport_transfer_key')->value('conf_value');
        }
        if (!empty($tk)) {
            $jsonHeaders = array_values(array_filter($jsonHeaders, function ($h) { return stripos($h, 'X-API-Key:') !== 0; }));
            $jsonHeaders[] = 'X-API-Key: ' . $tk;
            $headerArr = array_values(array_filter($headerArr, function ($h) { return stripos($h, 'X-API-Key:') !== 0; }));
            $headerArr[] = 'X-API-Key: ' . $tk;
        }
        $submit = curlHelper($baseUrl . '/openapi/transfer', 'POST', json_encode(['id' => $id]), $jsonHeaders, []);
        $d = json_decode($submit['body'], true);
        if (empty($d['data'])) {
            return null;
        }
        // 直返模式下盘搜不会真转存，只回原始链接
        if (!empty($d['data']['fallback'])) {
            return null;
        }
        $shareUrl = isset($d['data']['share_url']) ? $d['data']['share_url'] : '';
        $sharePwd = isset($d['data']['share_pwd']) ? trim($d['data']['share_pwd']) : '';
        if ($shareUrl && $sharePwd && strpos($shareUrl, 'pwd=') === false) {
            $shareUrl .= (strpos($shareUrl, '?') === false ? '?' : '&') . 'pwd=' . $sharePwd;
        }

        // 2) 没直接给链接就轮询任务
        if (!$shareUrl && !empty($d['data']['task_id'])) {
            $taskId = $d['data']['task_id'];
            $deadline = microtime(true) + 8.0;
            while (microtime(true) < $deadline) {
                usleep(200000);
                $q = curlHelper($baseUrl . '/openapi/transfer/' . $taskId, 'GET', null, $headerArr, []);
                $qd = json_decode($q['body'], true);
                $st = isset($qd['data']['status']) ? $qd['data']['status'] : '';
                if ($st === 'done' || $st === 'success') {
                    if (!empty($qd['data']['share_url'])) {
                        $shareUrl = $qd['data']['share_url'];
                    }
                    if (!empty($qd['data']['share_pwd'])) {
                        $sharePwd = $qd['data']['share_pwd'];
                    }
                    break;
                }
                if ($st === 'failed') {
                    break;
                }
            }
        }

        if (empty($shareUrl)) {
            return null;
        }

        if (!empty($sharePwd) && stripos($shareUrl, 'pwd=') === false) {
            $shareUrl .= (strpos($shareUrl, '?') === false ? '?' : '&') . 'pwd=' . $sharePwd;
        }

        Cache::set($cacheKey, ['url' => $shareUrl], 21600);
        return $shareUrl;
    }

/**
     * 全量补全：流式先出之后，再用同步接口取完整结果
     */
    public function search_full()
    {
        @set_time_limit(60);
        $title   = input('title', '');
        $is_type = (int)input('is_type', 0);
        $is_show = (int)input('is_show', 0);
        if (empty($title)) {
            return jerr('请输入搜索词');
        }
        // 来源开关：盘搜搜索关闭时不返回在线结果
        $__usePanport = (string)\think\facade\Db::table('qf_conf')->where('conf_key', 'search_use_panport')->value('conf_value');
        if ($__usePanport === '0') {
            return jok('', []);
        }

        $lines = $this->ApiListModel->where('status', 1)->whereRaw('FIND_IN_SET(?, pantype)', [(string)$is_type])->order('weight desc')->select()->toArray();
        if (empty($lines)) {
            return jok('', []);
        }

        $items = [];
        foreach ($lines as $line) {
            $items = array_merge($items, $this->handleApi($line, $title));
        }

        $out = [];
        foreach ($items as $it) {
            if (empty($it['url']) && empty($it['id'])) {
                continue;
            }
            if (!empty($it['url'])) {
                $it['is_type'] = determineIsType($it['url']);
                if (Config('qfshop.is_quan_type') != 1 && $is_show != 1) {
                    $it['url'] = encryptObject($it['url']);
                }
            } else {
                $it['is_type'] = $is_type;
            }
            $out[] = $it;
        }

        $limit = 0;
        foreach ($lines as $line) {
            $limit = max($limit, (int)$line['count']);
        }
        if ($limit > 0) {
            $out = array_slice($out, 0, $limit);
        }

        return jok('', $out);
    }

/**
     * 判断网盘分享链接是否还有效
     */
    private function shareAlive($url)
    {
        if (empty($url)) {
            return false;
        }
        $headers = [
            'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
        ];
        $res  = curlHelper($url, 'GET', null, $headers, []);
        $code = isset($res['detail']['http_code']) ? (int)$res['detail']['http_code'] : 0;
        $body = isset($res['body']) ? (string)$res['body'] : '';
        if ($code >= 400) {
            return false;
        }
        if ($code === 0) {
            return true;
        }
        $bad = ['分享不存在', '来晚了', '已被取消', '文件已失效', '资源已删除', '分享已失效', '链接已失效'];
        foreach ($bad as $w) {
            if (mb_strpos($body, $w) !== false) {
                return false;
            }
        }
        return true;
    }

    /**
     * 把网盘返回的错误翻译成用户能看懂的话
     */
    private function friendlyError($msg)
    {
        $s = (string)$msg;
        if (mb_strpos($s, '提取码') !== false) {
            return '该资源需要提取码，请换一条试试';
        }
        if (mb_strpos($s, '无痕') !== false || stripos($s, 'cookie') !== false || mb_strpos($s, '登录') !== false) {
            return '资源获取通道暂时不可用，请稍后再试或换一条';
        }
        $bad = ['分享不存在', '已失效', '已被取消', '来晚了', '文件已失效', '资源已删除', '分享已失效', '链接不存在'];
        foreach ($bad as $w) {
            if (mb_strpos($s, $w) !== false) {
                return '该资源链接已失效，已被自动过滤，请换一条试试';
            }
        }
        return $s;
    }


    /**
     * prefetch first item so click is instant
     */
    protected function prefetchFirst()
    {
        $rid = isset($GLOBALS['__prefetch_id']) ? $GLOBALS['__prefetch_id'] : '';
        if (empty($rid)) {
            return;
        }
        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        }
        try {
            $this->transferById($rid);
        } catch (\Exception $e) {
        }
    }
    /**
     * 获取自定义线路配置
     * @return array 自定义线路数组
     */
    private function getCustomLines()
    {
        // 自定义线路 - 线路一
        // $customLines = array_map(function ($i) {
        //     return [
        //         'name' => '自定义线路一',
        //         'pantype' => 0,
        //         'type' => 'kk',
        //         'count' => 5,
        //         'num' => $i,
        //     ];
        // }, range(1, 6));

        // 可以在这里添加更多自定义线路
        // 例如：
        /*
        $customLines[] = [
            'name' => '自定义线路二',
            'pantype' => 0,
            'type' => 'GG',
            'count' => 5,
        ];
        */
        return $customLines ?? [];
    }

    /**
     * 接口类型处理
     */
    /**
     * 后台「调度参数」是否配置了 API 网络代理
     */
    private function hasApiProxy()
    {
        try {
            return trim((string)\think\facade\Db::table('qf_conf')->where('conf_key', 'api_proxy')->value('conf_value')) !== '';
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * 判断上游响应是否属于限流（HTTP 429/503 或返回体含限流关键词）
     */
    private function isRateLimitedResult($result)
    {
        if (!is_array($result)) { return false; }
        $code = isset($result['detail']['http_code']) ? (int)$result['detail']['http_code'] : 0;
        if ($code === 429 || $code === 503) { return true; }
        $body = isset($result['body']) ? (string)$result['body'] : '';
        if ($body !== '' && preg_match('/rate[ _-]?limit|too many requests|limit exceeded|429|频繁|频率|请稍后/i', $body)) {
            return true;
        }
        return false;
    }

    private function handleApi($line, $title, $wantType = null)
    {
        // 后台「调度参数」配置的单线路请求超时（仅在未显式指定超时时生效，默认 12 秒）
        if ($this->apiTimeout === 12) {
            $cfgTmo = (int)\think\facade\Db::table('qf_conf')->where('conf_key', 'api_timeout')->value('conf_value');
            if ($cfgTmo >= 2 && $cfgTmo <= 120) { $this->apiTimeout = $cfgTmo; }
        }
        // 网盘类型支持多选：pantype 存逗号分隔（如 "0,2,3,4"）；wantType 可显式指定，-1 表示不限网盘类型（提取任意网盘链接）
        $ptRaw = $wantType === null ? (string)$line['pantype'] : (string)$wantType;
        $ptList = array_values(array_filter(array_map('trim', explode(',', $ptRaw)), function ($v) { return $v !== ''; }));
        $type = count($ptList) === 1 ? (int)$ptList[0] : -1;
        $maxCount = $line['count'];

        // 根据类型选择搜索参数
        $panType = [
            0 => 'quark',   // 夸克
            2 => 'baidu',    // 百度
            3 => 'uc',    // UC
            4 => 'xunlei',    // 迅雷
        ];

        if (empty($ptList) || ($type !== -1 && !isset($panType[$type])) || $maxCount <= 0) {
            return [];
        }

        $url     = $line['url'];
        $method  = strtoupper($line['method']);
        $headers = json_decode((string)$line['headers'], true);
        if (!is_array($headers)) { $headers = []; }
        $params  = json_decode((string)$line['fixed_params'], true);
        if (!is_array($params)) { $params = []; }

        // 替换关键词：{keyword} 或 [[keyword]]（兼容盘转云的接口写法）
        foreach ($params as &$val) {
            if (is_string($val)) {
                $val = str_replace(['{keyword}', '[[keyword]]'], $title, $val);
            }
        }
        unset($val);
        // 地址里直接写的关键词占位符也替换
        $url = str_replace(['[[keyword]]', '{keyword}'], urlencode($title), $url);

        // headers 转为 curl 格式
        $headerArr = [];
        $isJsonBody = false;
        foreach ($headers as $k => $v) {
            $headerArr[] = "$k: $v";
            if (strtolower(trim($k)) === 'content-type' && stripos((string)$v, 'application/json') !== false) {
                $isJsonBody = true;
            }
        }

        // 确保POST请求有正确的Content-Type
        if ($method === 'POST' && !isset($headers['Content-Type']) && !isset($headers['content-type'])) {
            $headerArr[] = "Content-Type: application/x-www-form-urlencoded";
        }

        // 简化参数处理
        $queryParams = $method === 'GET' ? $params : [];

        // 处理POST数据（JSON 接口按 JSON 体发送，其余按表单发送）
        if ($method === 'POST' && !empty($params)) {
            $postData = $isJsonBody ? json_encode($params, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : http_build_query($params);
        } else {
            $postData = $method === 'GET' ? null : $params;
        }

        $fieldMap = json_decode($line['field_map'], true);
        // 先直连请求
        $result = curlHelper($url, $method, $postData, $headerArr, $queryParams, '', $this->apiTimeout, false);
        $results = [];
        if (!empty($result['body'])) {
            $response = json_decode($result['body'], true);
            $results = $this->extractList($response, $fieldMap, $type);
        }
        if (empty($results) && $this->isRateLimitedResult($result)) {
            $GLOBALS['__freq'] = 1;
        }
        // 直连没搜到（超时/失败/空结果）时，才改走后台配置的 API 网络代理重试一次
        if (empty($results) && $this->hasApiProxy()) {
            $result = curlHelper($url, $method, $postData, $headerArr, $queryParams, '', $this->apiTimeout, true);
            if (!empty($result['body'])) {
                $response = json_decode($result['body'], true);
                $results = $this->extractList($response, $fieldMap, $type);
            }
            if (empty($results) && $this->isRateLimitedResult($result)) {
                $GLOBALS['__freq'] = 1;
            }
        }

        // TRANSFER_MODE_START
        $needTransfer = false;
        foreach ($results as $rowTmp) {
            if (!empty($rowTmp['id']) && empty($rowTmp['url'])) { $needTransfer = true; break; }
        }
        if ($needTransfer) {
            $baseUrl = preg_replace('#/openapi/.*$#', '', $url);
            $results = $this->resolveTransferShares($results, $baseUrl, $headerArr);
            if (empty($results)) {
                // 转存全部失败时，自动回落直返，避免出现空结果
                $results = $this->fallbackDirectSearch($line, $title, $baseUrl, $headers, $headerArr, $url, $method, $params, $fieldMap, $type, $maxCount);
            }
        }
        // TRANSFER_MODE_END

        return array_slice($results, 0, $maxCount);
    }

    /**
     * 提取字段
     */
    protected function extractList($response, $fieldMap, $type)
    {
        $listPath = explode('.', $fieldMap['list_path'] ?? '');
        $listData = $response;
        foreach ($listPath as $key) {
            if (isset($listData[$key])) {
                $listData = $listData[$key];
            } else {
                return [];
            }
        }

        $fields = $fieldMap['fields'] ?? [];
        $result = [];
        foreach ($listData as $item) {
            $row = [];
            foreach ($fields as $targetKey => $sourcePath) {
                $value = $item;
                foreach (explode('.', $sourcePath) as $p) {
                    $value = $value[$p] ?? null;
                }
                $row[$targetKey] = $value;

                if ($targetKey == 'url') {
                    // 将任何类型的值转换为字符串
                    $stringValue = '';

                    if (is_array($value)) {
                        // 原始数组转字符串
                        $stringValue = json_encode($value, JSON_UNESCAPED_UNICODE);
                        // JSON 中链接中的 / 会变成 \/，替换回来
                        $stringValue = str_replace('\/', '/', $stringValue);
                    } else {
                        $stringValue = (string)$value;
                    }

                    // 从字符串中提取夸克网盘链接
                    if (($type === 0 || $type === -1) && preg_match('/https:\/\/pan\.quark\.cn\/s\/[a-zA-Z0-9]+/', $stringValue, $urlMatch)) {
                        $row['url'] = trim($urlMatch[0]);
                    }
                    else if(($type === 3 || $type === -1) && preg_match('/https:\/\/drive\.uc\.cn\/s\/[a-zA-Z0-9]+/', $stringValue, $urlMatch)) {
                        $row['url'] = trim($urlMatch[0]);
                    } 
                    // 从字符串中提取迅雷云盘链接
                    else if (($type === 4 || $type === -1) && preg_match('/https:\/\/pan\.xunlei\.com\/s\/[a-zA-Z0-9_-]+(\?pwd=[a-zA-Z0-9]+)?/', $stringValue, $urlMatch)) {
                        $row['url'] = trim($urlMatch[0]);

                        // 检查URL中是否已有pwd参数，如果没有但字符串中有pwd字段，则添加
                        if (!strpos($row['url'], '?pwd=') && preg_match('/["\'](pwd|code)["\']\s*:\s*["\']([^"\']+)["\']/', $stringValue, $pwdMatches)) {
                            $row['url'] .= '?pwd=' . $pwdMatches[2];
                        }
                    }
                    // 从字符串中提取百度网盘链接
                    else if (($type === 2 || $type === -1) && preg_match('/https:\/\/pan\.baidu\.com\/s\/[a-zA-Z0-9_-]+(\?pwd=[a-zA-Z0-9]+)?/', $stringValue, $urlMatch)) {
                        $row['url'] = trim($urlMatch[0]);

                        // 检查URL中是否已有pwd参数，如果没有但字符串中有pwd字段，则添加
                        if (!strpos($row['url'], '?pwd=') && preg_match('/["\'](pwd|code)["\']\s*:\s*["\']([^"\']+)["\']/', $stringValue, $pwdMatches)) {
                            $row['url'] .= '?pwd=' . $pwdMatches[2];
                        }
                    } else {
                        $row['url'] = '';
                    }
                }
            }
            // 提取码是单独字段时（如盘搜返回的 password），拼到链接后面
            if (!empty($row['url']) && !empty($row['pwd']) && stripos($row['url'], 'pwd=') === false) {
                $row['url'] .= (strpos($row['url'], '?') === false ? '?' : '&') . 'pwd=' . urlencode((string)$row['pwd']);
            }
            if (empty($row['id']) && isset($item['id'])) {
                $row['id'] = $item['id'];
            }
            if (!empty($row['url']) || !empty($row['id'])) {
                $result[] = $row;
            }
        }

        return $result;
    }

    /**
     * TG频道类型处理
     */
    private function handleTg($line, $title)
    {
        $url = 'https://t.me/s/' . $line['url'] . '?q=' . urlencode($title);
        $dom = getDom($url);
        if (!$dom) {
            return [];
        }
        $html = $dom->saveHTML();
        return $this->handleTgHtml($line, $title, $html);
    }

    /**
     * 从 Telegram 频道预览页 HTML 中解析资源
     * pantype 含多个网盘类型时，自动提取任意支持的网盘链接
     */
    private function handleTgHtml($line, $title, $html)
    {
        $pantypes = array_values(array_filter(array_map('trim', explode(',', (string)$line['pantype'])), function ($v) {
            return $v !== '';
        }));
        if (count($pantypes) === 1) {
            $type = (int)$pantypes[0];
        } else {
            $type = -1;
        }
        $allowed = [0, 2, 3, 4];
        if ($type !== -1 && !in_array($type, $allowed, true)) {
            return [];
        }
        $maxCount = (int)$line['count'];
        if ($maxCount <= 0 || !$html) {
            return [];
        }
        $patterns = [
            0 => '/https:\/\/pan\.quark\.cn\/s\/[a-zA-Z0-9]+/',
            3 => '/https:\/\/drive\.uc\.cn\/s\/[a-zA-Z0-9]+/',
            4 => '/https:\/\/pan\.xunlei\.com\/s\/[a-zA-Z0-9_-]+(\?pwd=[a-zA-Z0-9]+)?/',
            2 => '/https:\/\/pan\.baidu\.com\/s\/[a-zA-Z0-9_-]+(\?pwd=[a-zA-Z0-9]+)?/',
        ];
        $tryTypes = $type === -1 ? [0, 3, 4, 2] : [$type];

        $dom = new \DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html);
        libxml_clear_errors();
        $finder = new \DomXPath($dom);
        $nodes = $finder->query('//div[contains(@class, "tgme_widget_message_text")]');

        $results = [];
        foreach ($nodes as $node) {
            $htmlContent = $dom->saveHTML($node);
            $parsedItem = [];
            $titleMatched = true;
            if (preg_match('/名称：(.+?)<br/i', $htmlContent, $titleMatch)) {
                $parsedItem['title'] = trim(html_entity_decode(strip_tags($titleMatch[1]), ENT_QUOTES, 'UTF-8'));
            } else {
                // 无「名称：」字段：取消息正文第一行文字当标题，且该行必须真的包含搜索词，否则整条丢弃（避免搜索词直接当标题造成张冠李戴）
                $plain = html_entity_decode(strip_tags(preg_replace('#<br\s*/?>|</p>|</div>#i', "\n", $htmlContent)), ENT_QUOTES, 'UTF-8');
                $firstLine = '';
                foreach (preg_split('/\r?\n/u', $plain) as $ln) {
                    $ln = trim(preg_replace('/[\s\x{3000}]+/u', ' ', $ln));
                    if ($ln !== '' && !preg_match('#^https?://#i', $ln)) { $firstLine = $ln; break; }
                }
                // 去掉行尾链接与「名称：」前缀、首尾符号
                $firstLine = preg_replace('#\s*https?://\S+.*$#u', '', $firstLine);
                $firstLine = preg_replace('/^名称[:：]\s*/u', '', $firstLine);
                $firstLine = trim($firstLine, " \t|｜-—:：");
                if ($firstLine === '' || mb_stripos($firstLine, $title) === false) {
                    $titleMatched = false;
                } else {
                    $parsedItem['title'] = mb_substr($firstLine, 0, 80);
                }
            }
            $parsedItem['url'] = '';
            if ($titleMatched === false) { continue; }
            foreach ($tryTypes as $t) {
                if (preg_match($patterns[$t], $htmlContent, $urlMatch)) {
                    $parsedItem['url'] = trim($urlMatch[0]);
                    // 百度/迅雷链接若正文含提取码且链接未带 pwd，则补上
                    if (in_array($t, [2, 4], true) && strpos($parsedItem['url'], 'pwd=') === false
                        && preg_match('/(?:提取码|密码)[：:\s]*([a-zA-Z0-9]{4})/u', strip_tags($htmlContent), $pwdMatch)) {
                        $parsedItem['url'] .= (strpos($parsedItem['url'], '?') === false ? '?pwd=' : '&pwd=') . $pwdMatch[1];
                    }
                    break;
                }
            }
            if ($parsedItem['title'] && $parsedItem['url']) {
                $parsedItem['src'] = 'tg:' . ($line['url'] ?? '');
                // 发布时间：向上找所在的 tgme_widget_message 块，取其中的 <time datetime="...">
                $pn = $node->parentNode;
                while ($pn && $pn->nodeType === XML_ELEMENT_NODE) {
                    $cn = ' ' . $pn->getAttribute('class') . ' ';
                    if (strpos($cn, ' tgme_widget_message ') !== false && strpos($cn, ' tgme_widget_message_text ') === false) {
                        $tq = $finder->query('.//time', $pn);
                        if ($tq && $tq->length) {
                            $parsedItem['date'] = $tq->item(0)->getAttribute('datetime');
                        }
                        break;
                    }
                    $pn = $pn->parentNode;
                }
                $results[] = $parsedItem;
            }
            if (count($results) >= $maxCount) {
                return $results;
            }
        }
        return $results;
    }

    /**
     * 并行预取所有启用的 Telegram 线路页面，避免逐条串行请求过慢
     */
    /**
     * TG 线路流式抓取：每个频道一返回就解析并立即输出，避免等全部频道抓完才出结果
     */
        private function streamTgLines($lines, $title, $is_type, $is_show, $concurrency = 32, $timeout = 2.5)
    {
        // 支持 [起始, 中间, 之后] 三档并发：先按起始并发发第一批，槽位空出后升到中间并发，再之后升到最大并发
        if (is_array($concurrency) && count($concurrency) >= 3) {
            $__c1 = max(1, (int)$concurrency[0]);
            $__c2 = max(1, (int)$concurrency[1]);
            $__c3 = max(1, (int)$concurrency[2]);
        } else {
            $__c1 = $__c2 = $__c3 = max(1, (int)$concurrency);
        }
        $__done = 0;
        $pending = [];
        $meta = [];
        foreach ($lines as $line) {
            if (($line['type'] ?? 'api') === 'tg' && !empty($line['url']) && isset($line['id'])) {
                $pending[$line['id']] = 'https://t.me/s/' . $line['url'] . '?q=' . urlencode($title);
                $meta[$line['id']] = $line;
            }
        }
        if (!$pending) {
            return;
        }
        $mh = curl_multi_init();
        $handles = [];
        $running = 0;
        $deadline = microtime(true) + $timeout + 2;
        $emit = function ($result, $line = null) use ($is_type, $is_show) {
            $__top = ((int)(isset($line['weight']) ? $line['weight'] : 0) >= 1000000) ? 1 : 0;
            foreach ($result as $item) {
                $item['srcTop'] = $__top;
                $item['is_type'] = determineIsType($item['url']);
                if (Config('qfshop.is_quan_zc') == 1) {
                    $infoData = $this->verificationUrl($item['url']);
                    if (!empty($infoData['stoken'])) {
                        $item['stoken'] = $infoData['stoken'];
                    }
                    if ($infoData === 0) {
                        continue;
                    }
                }
                if (!$this->ssePass($item)) { continue; }
                if (config('qfshop.is_quan_type') != 1 && $is_show != 1) {
                    $item['url'] = encryptObject($item['url']);
                }
                $this->sseOut("data: " . str_replace(["\n", "\r"], '', json_encode($item, JSON_UNESCAPED_UNICODE)) . "\n\n");
            }
        };
        while (($pending || $running) && microtime(true) < $deadline) {
            while ($pending) {
                // 分阶段并发：按已完成数量决定当前并发上限（前 12 个完成后升到中间档，再 24 个完成后升到最大档）
                if ($__done < $__c1) { $__curLim = $__c1; }
                elseif ($__done < $__c1 + $__c2) { $__curLim = max($__c1, $__c2); }
                else { $__curLim = max($__c1, $__c2, $__c3); }
                if ($running >= $__curLim) { break; }
                $id = array_key_first($pending);
                $url = $pending[$id];
                unset($pending[$id]);
                $ch = curl_init($url);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
                curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 2);
                curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                curl_setopt($ch, CURLOPT_ENCODING, '');
                curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/120 Safari/537.36');
                curl_multi_add_handle($mh, $ch);
                $handles[$id] = $ch;
                $running++;
            }
            curl_multi_exec($mh, $still);
            if ($still) {
                curl_multi_select($mh, 0.1);
            }
            while ($info = curl_multi_info_read($mh)) {
                $ch = $info['handle'];
                $id = array_search($ch, $handles, true);
                if ($id !== false) {
                    $body = curl_multi_getcontent($ch);
                    curl_multi_remove_handle($mh, $ch);
                    curl_close($ch);
                    unset($handles[$id]);
                    $running--;
                    $__done++;
                    if (isset($meta[$id]) && is_string($body) && $body !== '') {
                        echo "线路：" . $meta[$id]['name'] . "\n\n";
                        $emit($this->handleTgHtml($meta[$id], $title, $body), $meta[$id]);
                    }
                }
            }
            if ($running === 0 && !$pending) {
                break;
            }
        }
        foreach ($handles as $ch) {
            curl_multi_remove_handle($mh, $ch);
            curl_close($ch);
        }
        curl_multi_close($mh);
    }

    private function prefetchTgLines($lines, $title, $concurrency = 8, $timeout = 8)
    {
        $pending = [];
        foreach ($lines as $line) {
            if (($line['type'] ?? 'api') === 'tg' && !empty($line['url']) && isset($line['id'])) {
                $pending[$line['id']] = 'https://t.me/s/' . $line['url'] . '?q=' . urlencode($title);
            }
        }
        $out = [];
        if (!$pending) {
            return $out;
        }
        $mh = curl_multi_init();
        $handles = [];
        $running = 0;
        $deadline = microtime(true) + $timeout + 5;
        while (($pending || $running) && microtime(true) < $deadline) {
            while ($running < $concurrency && $pending) {
                $id = array_key_first($pending);
                $url = $pending[$id];
                unset($pending[$id]);
                $ch = curl_init($url);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
                curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 4);
                curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                curl_setopt($ch, CURLOPT_ENCODING, '');
                curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/120 Safari/537.36');
                curl_multi_add_handle($mh, $ch);
                $handles[$id] = $ch;
                $running++;
            }
            curl_multi_exec($mh, $still);
            if ($still) {
                curl_multi_select($mh, 0.2);
            }
            while ($info = curl_multi_info_read($mh)) {
                $ch = $info['handle'];
                $id = array_search($ch, $handles, true);
                if ($id !== false) {
                    $body = curl_multi_getcontent($ch);
                    $out[$id] = is_string($body) ? $body : '';
                    curl_multi_remove_handle($mh, $ch);
                    curl_close($ch);
                    unset($handles[$id]);
                    $running--;
                }
            }
            if ($running === 0 && !$pending) {
                break;
            }
        }
        foreach ($handles as $ch) {
            curl_multi_remove_handle($mh, $ch);
            curl_close($ch);
        }
        curl_multi_close($mh);
        return $out;
    }

    /**
     * 把 app/api/plugin 下已安装的插件变成虚拟线路，直接参与每次搜索
     * 后台已经建过同键 ps 线路时不重复跑
     */
    private function pluginLines(array $lines = [])
    {
        // 插件已改成后台「插件扩展」列表里的普通 ps 线路（ApiList::syncAutoPlugins 自动落库），
        // 前台只跑线路表里启用的 ps 线路，后台禁用/删除后不再自动补回。
        return [];
    }

    /**
     * 插件扩展（PanSou 风格站点插件）
     * 线路 url 存插件键，如 duoduo；需要额外参数时写成 key|参数
     */
    private function handlePlugin($line, $title)
    {
        $results = [];
        $raw = trim((string)($line['url'] ?? ''));
        if ($raw === '') { return $results; }
        $key = strtolower(trim(explode('|', $raw)[0]));
        $limit = (int)($line['count'] ?? 10);
        if ($limit <= 0) { $limit = 10; }
        try {
            $items = \app\api\plugin\Manager::search($key, $title, $limit, ['raw' => $raw]);
        } catch (\Throwable $e) {
            return $results;
        }
        foreach ((array)$items as $it) {
            $url = trim((string)($it['url'] ?? ''));
            $name = trim((string)($it['title'] ?? ''));
            if ($url === '' || $name === '') { continue; }
            $row = [
                'title'    => $name,
                'url'      => $url,
                'datetime' => (string)($it['datetime'] ?? ''),
            ];
            // 合集（一条结果多个网盘链接）：插件返回的 links 数组原样带给前台
            if (!empty($it['links']) && is_array($it['links'])) { $row['links'] = array_values($it['links']); }
            $results[] = $row;
        }
        return $results;
    }


    /**
     * 自定义接口
     */
    private function handleKk($line, $title, $apiType = 0)
    {
        $type = (int)explode(',', (string)$line['pantype'])[0];
        $maxCount = $line['count'];

        $url2 = [];
        $urlDefault = "https://m.kkkba.com";

        // 网盘链接匹配正则
        $pattern = [
            0 => '/https:\/\/pan\.quark\.cn\/[^\s]+/',   // 夸克
            2 => '/https:\/\/pan\.baidu\.com\/[^\s]+/',  // 百度
        ];

        if (!isset($pattern[$type])) {
            return [];
        }

        try {
            $res = curlHelper($urlDefault . "/v/api/getToken", "GET", null, [], "", "", 5)['body'] ?? null;
            if (!$res) return $url2;
        } catch (Exception $err) {
            return $url2;
        }

        $res = json_decode($res, true);
        $token = $res['token'] ?? '';
        if (empty($token)) {
            return $url2;
        }

        // 所有接口列表
        $allApiList = [
            1 => "/v/api/getJuzi",
            2 => "/v/api/search",
            // 3 => "/v/api/getXiaoyu",
            // 4 => "/v/api/getDJ",
            // 5 => "/v/api/getKK"
        ];

        // 根据 apiType 确定要调用的接口列表
        if ($apiType == 0) {
            // 全部接口
            $apiList = array_values($allApiList);
        } elseif (isset($allApiList[$apiType])) {
            // 指定某个接口
            $apiList = [$allApiList[$apiType]];
        } else {
            // 错误类型，直接返回空
            return [];
        }

        // 请求头
        $urlData = array(
            'name' => $title,
            'token' => $token
        );
        $headers = ['Content-Type: application/json'];

        foreach ($apiList as $apiUrl) {
            try {
                $response = curlHelper($urlDefault . $apiUrl, "POST", json_encode($urlData), $headers, "", "", 5);
                $res = isset($response['body']) ? json_decode($response['body'], true) : null;
            } catch (Exception $err) {
                continue;
            }

            if (empty($res['list']) || !is_array($res['list'])) {
                continue;
            }
            foreach ($res['list'] as $value) {
                if (preg_match($pattern[$type], $value['answer'], $matches)) {
                    $link = $matches[0];
                    if (preg_match('/提取码[:：]?\s*([a-zA-Z0-9]{4})/', $value['answer'], $codeMatch)) {
                        $link .= '?pwd=' . $codeMatch[1];
                    }
                    $titleText = preg_replace('/\s*[\(（]?(夸克|百度)?[\)）]?\s*/u', '', $value['answer'] ?? '');
                    $url2[] = [
                        'title' => $titleText,
                        'url' => $link
                    ];
                    if (count($url2) >= $maxCount) {
                        return $url2;
                    }
                }
            }
        }

        return $url2;
    }

    /**
     * 验证夸克地址是否有效
     * @return array
     */
    /**
     * 后台线路测试：用关键词真实请求一次线路，返回耗时、条数、示例
     * 不直接输出任何内容，避免破坏后台 JSON 响应
     */
    public function testLine($line, $title = '仙逆', $timeout = 12)
    {
        $title = trim((string)$title) ?: '仙逆';
        $this->apiTimeout = max(2, (int)$timeout);
        $type = $line['type'] ?? 'api';
        $t0 = microtime(true);
        $items = [];
        $msg = '';
        try {
            if ($type === 'tg') {
                $items = $this->handleTg($line, $title);
            } elseif ($type === 'ps') {
                $items = $this->handlePlugin($line, $title);
            } elseif (strpos((string)$line['url'], '/openapi/search') !== false) {
                $items = $this->testPanportLine($line, $title);
            } else {
                $items = $this->handleApi($line, $title);
            }
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
        }
        $ms = (int)round((microtime(true) - $t0) * 1000);
        $items = is_array($items) ? $items : [];
        $n = count($items);
        $sample = [];
        foreach (array_slice($items, 0, 3) as $it) {
            $sample[] = [
                'title' => (string)($it['title'] ?? ''),
                'url'   => (string)($it['url'] ?? ''),
            ];
        }
        if ($n > 0) {
            $state = 'ok';
            $message = '测试通过，取到 ' . $n . ' 条（' . $ms . ' ms）';
        } else {
            // 区分「请求就失败」和「请求成功但这个关键词没结果」
            $probe = $this->probeLine($line, $title);
            $state = $probe['reachable'] ? 'nodata' : 'error';
            if ($msg !== '') {
                $message = '测试异常：' . $msg;
                if ($probe['detail'] !== '') { $message .= '；' . $probe['detail']; }
            } elseif ($probe['reachable']) {
                $message = '接口可访问，但该关键词没有结果（' . $ms . ' ms）';
            } else {
                $message = '请求失败：' . $probe['detail'] . '（' . $ms . ' ms）';
            }
        }
        return [
            'ok'         => $n > 0,
            'state'      => $state,
            'count'      => $n,
            'latency_ms' => $ms,
            'message'    => $message,
            'sample'     => $sample,
        ];
    }

    /**
     * 多关键词检测：关键词支持逗号/顿号/分号/空格分隔，最多 4 个，命中任一即算正常
     */
    public function testLineMulti($line, $keywords, $timeout = 12)
    {
        $raw = (string)$keywords;
        $raw = str_replace(['，', '、', ';', '；', '|', '/', '\n', '\r'], ',', $raw);
        $raw = preg_replace('/\s+/u', ',', $raw);
        $parts = array_values(array_unique(array_filter(array_map('trim', explode(',', $raw)), function ($v) {
            return $v !== '';
        })));
        if (!$parts) { $parts = ['仙逆']; }
        if (count($parts) > 4) { $parts = array_slice($parts, 0, 4); }
        if (count($parts) === 1) { return $this->testLine($line, $parts[0], $timeout); }

        $ms = 0;
        $tries = [];
        $noData = null;
        $err = null;
        foreach ($parts as $kw) {
            $r = $this->testLine($line, $kw, $timeout);
            $ms += (int)$r['latency_ms'];
            $tries[] = $kw . '=' . $r['state'];
            if ($r['state'] === 'ok') {
                $r['latency_ms'] = $ms;
                $r['message'] = '测试通过（' . $kw . '）取到 ' . $r['count'] . ' 条（' . $ms . ' ms）';
                $r['tried'] = $tries;
                return $r;
            }
            if ($r['state'] === 'nodata' && $noData === null) { $noData = $r; }
            if ($r['state'] === 'error') { $err = $r; }
        }
        if ($noData !== null) {
            $noData['latency_ms'] = $ms;
            $noData['message'] = '这 ' . count($parts) . ' 个关键词都没结果，但线路本身可访问（' . $ms . ' ms）';
            $noData['tried'] = $tries;
            return $noData;
        }
        $err['latency_ms'] = $ms;
        $err['message'] = '多关键词均失败：' . implode('，', $tries) . '（' . $ms . ' ms）';
        $err['tried'] = $tries;
        return $err;
    }

    /**
     * 探测线路本身是否可访问：用来区分「网络/接口失败」和「请求成功但没有结果」
     */
    protected function probeLine($line, $title = '仙逆')
    {
        $type = (string)($line['type'] ?? 'api');
        $headers = json_decode((string)($line['headers'] ?? ''), true);
        if (!is_array($headers)) { $headers = []; }
        $headerArr = [];
        foreach ($headers as $k => $v) { $headerArr[] = "$k: $v"; }

        if ($type === 'tg') {
            $url = 'https://t.me/s/' . ltrim((string)($line['url'] ?? ''), '@');
        } elseif ($type === 'ps') {
            $raw = trim((string)($line['url'] ?? ''));
            $key = strtolower(trim(explode('|', $raw)[0]));
            $url = (string)\app\api\plugin\Manager::probeUrl($key);
            if ($url === '' && strpos($raw, '|') !== false) {
                $url = rtrim(trim(explode('|', $raw, 2)[1]), '/') . '/api/health';
            }
        } else {
            $url = (string)($line['url'] ?? '');
            $params = json_decode((string)($line['fixed_params'] ?? ''), true);
            if (!is_array($params)) { $params = []; }
            foreach ($params as $k => $v) {
                if (is_string($v)) { $params[$k] = str_replace(['{keyword}', '[[keyword]]'], $title, $v); }
            }
            if ($params) { $url .= (strpos($url, '?') === false ? '?' : '&') . http_build_query($params); }
        }
        if ($url === '') { return ['reachable' => false, 'detail' => '线路地址为空']; }

        $r = curlHelper($url, 'GET', null, $headerArr, '', '', 6, false);
        $http = (int)($r['detail']['http_code'] ?? 0);
        $body = (string)($r['body'] ?? '');
        $err  = (string)($r['error'] ?? '');
        if (($body === '' || $http === 0) && $this->hasApiProxy()) {
            $r = curlHelper($url, 'GET', null, $headerArr, '', '', 8, true);
            $http = (int)($r['detail']['http_code'] ?? 0);
            $body = (string)($r['body'] ?? '');
            $err  = (string)($r['error'] ?? '');
        }
        if ($err !== '') { return ['reachable' => false, 'detail' => '网络请求失败：' . $err]; }
        if ($http >= 200 && $http < 400 && $body !== '') {
            return ['reachable' => true, 'detail' => '接口可访问（HTTP ' . $http . '），但该关键词没有结果'];
        }
        return ['reachable' => false, 'detail' => '接口返回 HTTP ' . ($http ?: '0') . '，请求失败'];
    }

    /**
     * 惰性复检：只复检「异常/无数据」且 6 小时没检测过的线路，每次最多 3 条
     * 60 分钟内只真正执行一次，可被前台页面或外部定时器触发
     */
    public function recheck()
    {
        $now = time();
        try {
            $last = (int)\think\facade\Db::table('qf_conf')->where('conf_key', 'xy_hc_recheck_at')->value('conf_value');
            if ($last > 0 && $now - $last < 3600) {
                return jok('skip', ['last' => date('Y-m-d H:i:s', $last)]);
            }
            $has = \think\facade\Db::table('qf_conf')->where('conf_key', 'xy_hc_recheck_at')->find();
            if ($has) {
                \think\facade\Db::table('qf_conf')->where('conf_key', 'xy_hc_recheck_at')->update(['conf_value' => (string)$now]);
            } else {
                \think\facade\Db::table('qf_conf')->insert(['conf_key' => 'xy_hc_recheck_at', 'conf_value' => (string)$now, 'conf_status' => 0, 'conf_sort' => 0]);
            }
            $rows = \think\facade\Db::table('qf_api_list')
                ->where('status', 1)
                ->whereIn('health_status', ['error', 'nodata'])
                ->where('checked_at', '<', $now - 21600)
                ->order('checked_at', 'asc')
                ->limit(3)
                ->select()->toArray();
        } catch (\Throwable $e) {
            return jerr('复检失败：' . $e->getMessage(), 500);
        }
        $kw = '仙逆';
        try {
            $v = trim((string)\think\facade\Db::table('qf_conf')->where('conf_key', 'xy_hc_keyword')->value('conf_value'));
            if ($v !== '') { $kw = $v; }
        } catch (\Throwable $e) { }
        $done = [];
        foreach ($rows as $row) {
            $res = $this->testLineMulti($row, $kw, 3);
            $st = $res['state'] === 'ok' ? 'healthy' : ($res['state'] === 'nodata' ? 'nodata' : 'error');
            try {
                \think\facade\Db::table('qf_api_list')->where('id', $row['id'])->update([
                    'health_status' => $st,
                    'latency_ms'    => (int)$res['latency_ms'],
                    'checked_at'    => time(),
                    'health_msg'    => mb_substr((string)$res['message'], 0, 200),
                ]);
            } catch (\Throwable $e) { }
            $done[] = ['id' => $row['id'], 'name' => (string)$row['name'], 'state' => $st, 'ms' => (int)$res['latency_ms']];
        }
        return jok('复检完成：' . count($done) . ' 条', $done);
    }

    /**
     * 盘搜（PANPORT）线路测试：请求 /openapi/search 非流式接口
     */
    protected function testPanportLine($line, $title)
    {
        $baseUrl = preg_replace('#/openapi/.*$#', '', (string)$line['url']);
        $params  = json_decode((string)$line['fixed_params'], true);
        if (!is_array($params)) { $params = []; }
        foreach ($params as &$v) {
            if (is_string($v)) { $v = str_replace(['{keyword}', '[[keyword]]'], $title, $v); }
        }
        unset($v);
        if (!isset($params['kw']) && !isset($params['keyword']) && !isset($params['q'])) {
            $params['kw'] = $title;
        }
        $headers = json_decode((string)$line['headers'], true);
        if (!is_array($headers)) { $headers = []; }
        $headerArr = [];
        foreach ($headers as $k => $v) { $headerArr[] = "$k: $v"; }
        $url = $baseUrl . '/openapi/search?' . http_build_query($params);
        $res = curlHelper($url, 'GET', null, $headerArr, '', '', $this->apiTimeout, false);
        $body = $res['body'] ?? '';
        if ($body === '' && $this->hasApiProxy()) {
            $res = curlHelper($url, 'GET', null, $headerArr, '', '', $this->apiTimeout, true);
            $body = $res['body'] ?? '';
        }
        if ($body === '') { return []; }
        $j = json_decode($body, true);
        if (!is_array($j)) { return []; }
        $data = $j['data'] ?? $j;
        $list = [];
        if (isset($data['list']) && is_array($data['list'])) { $list = $data['list']; }
        elseif (isset($data['items']) && is_array($data['items'])) { $list = $data['items']; }
        elseif (isset($j['items']) && is_array($j['items'])) { $list = $j['items']; }
        $typeMap = [0 => 'quark', 2 => 'baidu', 3 => 'uc', 4 => 'xunlei'];
        $want = $typeMap[(int)explode(',', (string)$line['pantype'])[0]] ?? '';
        $out = [];
        foreach ($list as $it) {
            if ($want !== '' && isset($it['type']) && $it['type'] !== $want) { continue; }
            $out[] = ['title' => (string)($it['title'] ?? $it['note'] ?? ''), 'url' => (string)($it['url'] ?? '')];
        }
        return $out;
    }

    private function verificationUrl($url)
    {
        $code = '';
        if (preg_match('/\?pwd=([^,\s&]+)/', $url, $pwdMatch)) {
            $code = trim($pwdMatch[1]);
        }
        $urlData = [
            'url' => $url,
            'code' => $code,
            'isType' => 1
        ];

        $transfer = new \netdisk\Transfer();
        $res = $transfer->transfer($urlData);

        if ($res['code'] !== 200) {
            return 0;
        }

        return $res['data'];
    }

    /**
     * 解密url并转存
     * @return void
     */
    /**
     * 记录一次转存耗时（滑动平均），用于前台「获取中」倒计时预估
     */
    private function recordTransferCost($cost)
    {
        $cost = round((float)$cost, 1);
        if ($cost <= 0.2 || $cost > 120) {
            $cost = 0;
        }
        $k = 'transfer_avg_sec';
        $old = (float)\think\facade\Db::table('qf_conf')->where('conf_key', $k)->value('conf_value');
        if ($cost > 0) {
            $avg = $old > 0 ? round($old * 0.7 + $cost * 0.3, 1) : $cost;
            $row = \think\facade\Db::table('qf_conf')->where('conf_key', $k)->find();
            if ($row) {
                \think\facade\Db::table('qf_conf')->where('conf_key', $k)->update(['conf_value' => (string)$avg, 'conf_updatetime' => time()]);
            } else {
                \think\facade\Db::table('qf_conf')->insert([
                    'conf_key' => $k, 'conf_value' => (string)$avg, 'conf_status' => 0, 'conf_sort' => 0,
                    'conf_content' => '', 'conf_type' => 1, 'conf_createtime' => time(), 'conf_updatetime' => time(),
                ]);
            }
            return $avg;
        }
        return $old > 0 ? round($old, 1) : 3;
    }

    public function save_url()
    {
        @set_time_limit(110); // 防止轮询网盘接口时被 PHP 默认执行时间截断
        ignore_user_abort(true);
        $__t0 = microtime(true); // 统计本次转存耗时，供前台倒计时预估
        // 后台「获取资源缓存」配置：0 = 不缓存，每次点击都真的重新转存
        $__cacheMin = $this->__sconf()['cacheMin'];
        $__ttlCache = $__cacheMin * 60;
        $value = [
            'title'  => input('title', ''),
            'url'    => urldecode(input('url', '')),
            'stoken' => input('stoken', ''),
            'kw'     => trim((string)input('kw', '')), // 搜索关键词，用于核对转存到的资源是否真的对得上标题
        ];
        $rid = trim((string)input('id', ''));
        // 转存顺序：xinyue=心悦优先，panport=盘搜优先（后台「资源接口配置」可切换）
        $__order = (string)\think\facade\Db::table('qf_conf')->where('conf_key', 'transfer_order')->value('conf_value');
        if ($__order !== 'panport') {
            $__order = 'xinyue';
        }
        $ppPending = false; // 本地转存失败后是否还要交给盘搜兜底

        if ($rid !== '' && empty($value['url'])) {
            // 没有原始链接，只能靠盘搜转存
            $ppLink = $this->transferById($rid);
            if (!empty($ppLink)) {
                return jok('临时资源获取成功', ['title' => $value['title'], 'url' => $ppLink]);
            }
            return jerr('该资源链接已失效，已被自动过滤，请换一条试试');
        }

        if ($rid !== '' && $__order === 'panport') {
            // 盘搜优先：先让盘搜转，失败再走本地
            $ppLink = $this->transferById($rid);
            if (!empty($ppLink)) {
                return jok('临时资源获取成功', ['title' => $value['title'], 'url' => $ppLink]);
            }
        } elseif ($rid !== '') {
            // 心悦优先：先本地转存，失败后再用盘搜兜底
            $ppPending = true;
        }
        // 全网搜推来的链接是明文 http，只有本地库/盘搜的加密串才需要解密
        if (strpos($value['url'], 'http://') !== 0 && strpos($value['url'], 'https://') !== 0) {
            $value['url'] = decryptObject($value['url']);
        }

        if (empty($value['title']) || empty($value['url'])) {
            return jerr("参数不对");
        }

        // 缓存开关为 0 时不做「临时资源表」复用，保证每次点击都是真的重新转存
        if ($__ttlCache > 0) {
            $map[] = ['status', '=', 1];
            $map[] = ['is_delete', '=', 0];
            $map[] = ['is_time', '=', 1];
            $map[] = ['content', '=', $value['url']];

            $url = $this->model->where($map)->field('source_id as id, title, url')->find();
            if (!empty($url)) {
                $this->model->where('source_id', $url['id'])->update(['update_time' => time()]);
                unset($url['id']);
                return jok('临时资源获取成功', $url);
            }
        }

        //同一个搜索内容锁机
        $keys = $value['url'] . 'ACAA';
        if ($__ttlCache > 0 && Cache::has($keys)) {
            // 检查缓存中是否已有结果
            return jok('临时资源获取成功', Cache::get($keys));
        }

        // 检查是否有正在处理的请求
        if (Cache::has($keys . '_processing')) {
            // 如果当前正在处理相同关键词的请求，等待结果
            $startTime = time(); // 记录开始时间
            while (Cache::has($keys . '_processing')) {
                usleep(1000000); // 暂停1秒

                // 检查是否超过60秒
                if (time() - $startTime > 60) {
                    return jok('临时资源获取成功', []);
                }
            }
            return jok('临时资源获取成功', Cache::get($keys));
        }

        // 心悦（本地）转存开关：关闭后不再用本站网盘账号兜底（先检查，避免无谓加锁）
        $__useXy = \think\facade\Db::table('qf_conf')->where('conf_key', 'transfer_use_xinyue')->value('conf_value');
        if ((string)$__useXy === '0') {
            return jerr('该资源暂不支持直接获取，请打开原始链接');
        }

        // 设置处理状态为正在处理
        Cache::set($keys . '_processing', true, 60); // 锁定60秒

        $datas = [];
        $num_total = 1;
        $num_success = 0;
        try {
            $res = $this->processUrl($value, $num_success, $datas, true);
        } catch (\Throwable $e) {
            $res = ['code' => 500, 'message' => '获取超时，请稍后重试'];
        }

        Cache::delete($keys . '_processing'); // 解锁

        if ($res['code'] !== 200) {
            // 心悦优先模式下，本地失败再交给盘搜兜底
            if ($ppPending) {
                $ppLink = $this->transferById($rid);
                if (!empty($ppLink)) {
                    $result = ['title' => $value['title'], 'url' => $ppLink];
                    $result['cost'] = round(microtime(true) - $__t0, 1);
                    $result['avg'] = $this->recordTransferCost($result['cost']);
                    if ($__ttlCache > 0) { Cache::set($keys, $result, $__ttlCache); }
                    return jok('临时资源获取成功', $result);
                }
            }
            return jerr($this->friendlyError($res['message']));
        } else {
            $result['title'] = $res['data']['title'];
            $result['url'] = $res['data']['url'];
            $result['cost'] = round(microtime(true) - $__t0, 1);
        $result['avg'] = $this->recordTransferCost($result['cost']);
        if ($__ttlCache > 0) { Cache::set($keys, $result, $__ttlCache); } // 缓存结果（后台可配）
            return jok('临时资源获取成功', $result);
        }
    }

    // 检查 URL 是否已存在（忽略查询参数）
    public function urlExists($searchList, $urlToCheck)
    {
        // 解析待检查的 URL
        $parsedUrlToCheck = parse_url($urlToCheck);

        foreach ($searchList as $item) {
            $parsedUrl = parse_url($item['url']);

            // 比较 scheme, host 和 path
            if (
                $parsedUrlToCheck['scheme'] === $parsedUrl['scheme'] &&
                $parsedUrlToCheck['host'] === $parsedUrl['host'] &&
                $parsedUrlToCheck['path'] === $parsedUrl['path']
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * 临时资源转存
     * 
     * @return void
     */
    /**
     * 天数 → 网盘 expired_type（夸克/UC 实测：1 永久 / 2 一天 / 3 七天 / 4 三十天 / 5 六十天）
     */
    private function shareExpireType($days)
    {
        $days = (int)$days;
        if ($days <= 0) return 1;
        if ($days <= 1) return 2;
        if ($days <= 7) return 3;
        if ($days <= 30) return 4;
        return 5;
    }

    public function processUrl($value, &$num_success, &$datas, $type = false)
    {
        $substring = strstr($value['url'], 's/');
        if ($substring === false) {
            if ($type) {
                return jerr2("资源地址格式有误");
            } else {
                return; // 模拟 continue 行为
            }
        }

        $code = '';
        if (preg_match('/\?pwd=([^,\s&]+)/', $value['url'], $pwdMatch)) {
            $code = trim($pwdMatch[1]);
        }

        // 分享有效期：后台「网盘管理 → 分享设置」按天数配置，0 = 永久
        $__expireDays = \think\facade\Db::table('qf_conf')->where('conf_key', 'share_expire_days')->value('conf_value');
        if ($__expireDays === null || $__expireDays === '') {
            $__expireDays = 1;
        }
        $__expireDays = max(0, min(365, (int)$__expireDays));
        $__expireType = $this->shareExpireType($__expireDays);

        $urlData = array(
            'url' => $value['url'],
            'code' => $code,
            'expired_type' => $__expireType,
            'expire_days' => $__expireDays,
            'ad_fid' => '', //分享时带上这个文件
        );

        // 搜索关键词交给网盘类核对「实际分享名」是否与搜索词对得上（夸克转存里用）
        $GLOBALS['__check_kw'] = isset($value['kw']) ? trim((string)$value['kw']) : '';
        $transfer = new \netdisk\Transfer();
        $res = $transfer->transfer($urlData);

        if ($res['code'] !== 200) {
            if ($type) {
                return jerr2($res['message']);
            } else {
                return; // 模拟 continue 行为
            }
        }

        $patterns = '/^\d+\./';
        $title = preg_replace($patterns, '', $value['title']);
        // 添加资源到系统中
        $data["title"] = $title;
        $data["url"] = $res['data']['share_url'];
        $data["is_type"] = determineIsType($data["url"]);
        $data["content"] = $value['url'];
        $dataFid = $res['data']['fid'] ?? '';
        $data["fid"] = is_array($dataFid) ? json_encode($dataFid) : $dataFid;
        $data["is_time"] = 1;
        $data["update_time"] = time();
        $data["create_time"] = time();
        $data["id"] = $this->model->insertGetId($data);
        $datas[] = $data;
        $num_success++;

        if ($type) {
            return jok2('转存成功', $data);
        }
    }


    /**
     * 30分钟后清除临时资源
     * 
     * @return void
     */
    public function delete_search()
    {
        // 搜索条件
        $map[] = ['is_time', '=', 1];
        $map[] = ['update_time', '<=', time() - (30 * 60)];
        $abc = $this->model->where($map)->select();


        $this->model->where($map)->chunk(100, function ($order) {
            foreach ($order as $value) {
                $deles = $value->toArray();

                $fid = $deles['fid'];

                // 尝试解码，如果是有效的 JSON 数组则使用，否则转为单元素数组
                $filelist = (is_string($fid) && ($decodedFid = json_decode($fid, true)) && is_array($decodedFid)) ? $decodedFid : (array)$fid;

                $this->model->where('fid', $deles['fid'])->delete();
                $transfer = new \netdisk\Transfer();
                $transfer->deletepdirFid($deles['is_type'], $filelist);
            }
        });

        return jok('临时资源删除成功', $abc);
    }
    /**
     * 前端搜索结果「链接测活」：批量检测分享链接是否有效
     * POST items: [{k: 行键, url: 加密链接}]  ->  data: {k: 'ok'|'bad'|'unknown'}
     * 目前支持夸克分享链接（用已配置的夸克账号 + api_proxy Worker 中转请求夸克 token 接口）
     */
    /**
     * 链接测活（带服务端结果缓存）：先查缓存，未命中的交给 linkCheckCore 批量检测
     * 缓存策略：bad 24 小时 / ok 15 分钟 / locked 1 小时 / unsupported 24 小时 / unknown 10 分钟
     */
    public function link_check()
    {
        @set_time_limit(90);
        $items = input('items', []);
        if (!is_array($items)) {
            $raw = json_decode((string)file_get_contents('php://input'), true);
            $items = (is_array($raw) && isset($raw['items']) && is_array($raw['items'])) ? $raw['items'] : [];
        }
        $items = array_slice($items, 0, 40);
        $out = [];
        $miss = [];
        $urlOf = [];
        foreach ($items as $it) {
            $k = isset($it['k']) ? (string)$it['k'] : '';
            if ($k === '') { continue; }
            $u = isset($it['url']) ? trim((string)$it['url']) : '';
            if ($u === '') { $out[$k] = 'unknown'; continue; }
            if (strpos($u, 'http://') !== 0 && strpos($u, 'https://') !== 0) {
                try { $u = decryptObject($u); } catch (\Throwable $e) { $u = ''; }
            }
            if ($u === '') { $out[$k] = 'unknown'; continue; }
            $hit = $this->panCacheGet($u);
            if ($hit !== null) { $out[$k] = $hit; continue; }
            $miss[] = ['k' => $k, 'url' => $u];
            $urlOf[$k] = $u;
        }
        if (!empty($miss)) {
            try {
                $res = $this->linkCheckCore($miss);
            } catch (\Throwable $e) {
                $res = [];
                foreach ($miss as $mi) { $res[$mi['k']] = 'unknown'; }
            }
            foreach ($res as $k => $st) {
                $out[$k] = $st;
                if (isset($urlOf[$k])) { $this->panCachePut($urlOf[$k], $st); }
            }
        }
        return jok('检测完成', $out);
    }

    private function linkCheckCore($items)
    {
        $out = [];
        $todo = [];
        foreach ($items as $it) {
            $k = isset($it['k']) ? (string)$it['k'] : '';
            if ($k === '') { continue; }
            $u = isset($it['url']) ? trim((string)$it['url']) : '';
            if ($u === '') { $out[$k] = 'unknown'; continue; }
            if (strpos($u, 'http://') !== 0 && strpos($u, 'https://') !== 0) {
                try { $u = decryptObject($u); } catch (\Throwable $e) { $u = ''; }
            }
            $host = strtolower((string)parse_url($u, PHP_URL_HOST));
            if ($host === 'pan.quark.cn' && preg_match('#/s/([A-Za-z0-9]+)#', $u, $m)) {
                $pwd = '';
                if (preg_match('/[?&]pwd=([^&\s#]+)/', $u, $pm)) { $pwd = urldecode($pm[1]); }
                $todo[$k] = ['pwd_id' => $m[1], 'pwd' => $pwd];
            } else {
                $out[$k] = 'unknown';
            }
        }
        if (!empty($todo)) {
            $res = $this->quarkCheckBatch($todo);
            foreach ($todo as $k => $_) {
                $out[$k] = isset($res[$k]) ? $res[$k] : 'unknown';
            }
        }
        // 非 quark 链接：百度 / UC / 迅雷 / 阿里（判定规则同 pansou 链接检测）
        $others = [];
        foreach ($items as $it) {
            $k = isset($it['k']) ? (string)$it['k'] : '';
            $u = isset($it['url']) ? trim((string)$it['url']) : '';
            if ($k === '' || $u === '') { continue; }
            if (strpos($u, 'http://') !== 0 && strpos($u, 'https://') !== 0) {
                try { $u = decryptObject($u); } catch (\Throwable $e) { $u = ''; }
            }
            if ($u === '') { continue; }
            $host = strtolower((string)parse_url($u, PHP_URL_HOST));
            if ($host === 'pan.quark.cn') { continue; }
            $pwd = '';
            if (preg_match('/[?&#](?:pwd|password|passcode)=([^&\s#]+)/', $u, $pm)) { $pwd = urldecode($pm[1]); }
            $others[$k] = ['url' => $u, 'password' => $pwd];
        }
        if (!empty($others)) {
            try {
                $pr = $this->panCheckBatch($others);
                foreach ($pr as $k => $st) { $out[$k] = $st; }
            } catch (\Throwable $e) {
                foreach ($others as $k => $_) { $out[$k] = 'unknown'; }
            }
        }
        return $out;
    }

    /** 测活缓存文件路径 */
    private function panCachePath($url)
    {
        $mk = md5(strtolower((string)$url));
        return runtime_path() . 'cache' . DIRECTORY_SEPARATOR . 'panchk'
            . DIRECTORY_SEPARATOR . substr($mk, 0, 2) . DIRECTORY_SEPARATOR . $mk . '.json';
    }

    /** 读缓存，未命中或过期返回 null */
    private function panCacheGet($url)
    {
        $f = $this->panCachePath($url);
        if (!is_file($f)) { return null; }
        $raw = @file_get_contents($f);
        if ($raw === false || $raw === '') { return null; }
        $j = json_decode($raw, true);
        if (!is_array($j) || !isset($j['s'], $j['e'])) { return null; }
        if (time() > (int)$j['e']) { @unlink($f); return null; }
        return (string)$j['s'];
    }

    /** 写缓存（只缓存确定结论，uncertain/unknown 不落盘） */
    private function panCachePut($url, $state)
    {
        $state = (string)$state;
        $ttl = 0;
        if ($state === 'ok') { $ttl = 900; }
        elseif ($state === 'bad') { $ttl = 86400; }
        elseif ($state === 'locked') { $ttl = 3600; }
        elseif ($state === 'unsupported') { $ttl = 86400; }
        elseif ($state === 'unknown' || $state === 'uncertain') { $ttl = 600; }
        if ($ttl <= 0) { return; }
        $f = $this->panCachePath($url);
        $dir = dirname($f);
        if (!is_dir($dir)) { @mkdir($dir, 0775, true); }
        @file_put_contents($f, json_encode(['s' => $state, 'e' => time() + $ttl]), LOCK_EX);
    }


    /* ================== 非夸克网盘测活（百度 / UC / 迅雷 / 阿里） ==================
     * 判定规则同 pansou 链接检测接口（baidu / uc / xunlei / aliyun）：
     *   baidu  : share/verify 验提取码拿 BDCLND → share/list 看 errno 与目录
     *   uc     : pc-api.uc.cn 分享 token 接口（分享页是 JS 空壳，不看页面）
     *   xunlei : xluser captcha → api-pan.xunlei.com/drive/v1/share
     *   aliyun : api.aliyundrive.com/adrive/v3/share_link/get_share_by_anonymous
     * 海外机器到 UC / 迅雷 / 阿里直连超时，自动走后台配置的 api_proxy 国内中转。
     * 返回：ok / bad / locked / unsupported / uncertain
     */

    /** 域名是否属于必须走中转的网盘 */
    private function panIsProxyHost($host)
    {
        foreach (['uc.cn', 'ucweb.com', 'xunlei.com', 'aliyundrive.com', 'alipan.com', 'baidu.com'] as $sfx) {
            if ($host === $sfx || substr($host, -strlen($sfx) - 1) === '.' . $sfx) {
                return true;
            }
        }
        return false;
    }

    private function panHostIs($host, $suffix)
    {
        return $host === $suffix || substr($host, -strlen($suffix) - 1) === '.' . $suffix;
    }

    private function panHas($haystack, $needles)
    {
        foreach ($needles as $n) {
            if ($n !== '' && strpos($haystack, $n) !== false) { return true; }
        }
        return false;
    }

    private function panJson($resp)
    {
        if ($resp === null || !empty($resp['error'])) { return null; }
        $d = json_decode((string)($resp['body'] ?? ''), true);
        return is_array($d) ? $d : null;
    }

    /** 百度 share/list 的 shorturl 要去掉短链前缀那个 1 */
    private function panBaiduSurl($id)
    {
        if (strlen($id) === 23 && $id[0] === '1') { return substr($id, 1); }
        return $id;
    }

    /** 解析分享地址，返回 ['type','share_id','url','password']，不认识的返回 null */
    private function panParseUrl($url, $password)
    {
        $host = strtolower((string)parse_url($url, PHP_URL_HOST));
        $path = (string)parse_url($url, PHP_URL_PATH);
        if ($password === '' && preg_match('/[?&#](?:pwd|password|passcode)=([^&\s#]+)/', $url, $m)) {
            $password = urldecode($m[1]);
        }
        $base = ['url' => $url, 'password' => $password];
        if (in_array($host, ['pan.baidu.com', 'yun.baidu.com'], true)) {
            if (preg_match('#/s/([A-Za-z0-9_\-]+)#', $path, $m)) { return $base + ['type' => 'baidu', 'share_id' => $m[1]]; }
            return null;
        }
        if ($this->panHostIs($host, 'uc.cn')) {
            if (preg_match('#/s/([A-Za-z0-9_\-]+)#', $path, $m)) { return $base + ['type' => 'uc', 'share_id' => $m[1]]; }
            return null;
        }
        if ($this->panHostIs($host, 'xunlei.com')) {
            if (preg_match('#/s/([A-Za-z0-9_\-]+)#', $path, $m)) { return $base + ['type' => 'xunlei', 'share_id' => $m[1]]; }
            return null;
        }
        if ($this->panHostIs($host, 'alipan.com') || $this->panHostIs($host, 'aliyundrive.com')) {
            if (preg_match('#/s/([A-Za-z0-9]+)#', $path, $m)) { return $base + ['type' => 'aliyun', 'share_id' => $m[1]]; }
            return null;
        }
        return null;
    }

    /** 各网盘第一轮请求 */
    private function panBuildTask($p, $capToken = '')
    {
        switch ($p['type']) {
            case 'baidu':
                if ($p['password'] === '') { return $this->panBuildBaiduList($p, ''); }
                $surl = $this->panBaiduSurl($p['share_id']);
                return [
                    'url'    => 'https://pan.baidu.com/share/verify?surl=' . urlencode($surl) . '&pwd=' . urlencode($p['password']),
                    'method' => 'POST',
                    'body'   => http_build_query(['pwd' => $p['password'], 'vcode' => '', 'vcode_str' => '']),
                    'headers' => [
                        'Referer'      => 'https://pan.baidu.com/s/' . $p['share_id'],
                        'Content-Type' => 'application/x-www-form-urlencoded',
                        'User-Agent'   => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0 Safari/537.36',
                    ],
                ];
            case 'uc':
                return [
                    'url'    => 'https://pc-api.uc.cn/1/clouddrive/share/sharepage/token?pr=UCBrowser&fr=pc',
                    'method' => 'POST',
                    'body'   => json_encode(['passcode' => $p['password'], 'pwd_id' => $p['share_id']], JSON_UNESCAPED_UNICODE),
                    'headers' => [
                        'Accept'       => 'application/json, text/plain, */*',
                        'content-type' => 'application/json;charset=UTF-8',
                        'Referer'      => 'https://drive.uc.cn/',
                        'user-agent'   => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                    ],
                ];
            case 'xunlei':
                $h = [
                    'Accept'       => '*/*',
                    'Content-Type' => 'application/json',
                    'Origin'       => 'https://pan.xunlei.com',
                    'Referer'      => 'https://pan.xunlei.com/',
                    'User-Agent'   => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/140.0.0.0 Safari/537.36',
                    'x-client-id'  => 'ZUBzD9J_XPXfn7f7',
                    'x-device-id'  => '5505bd0cab8c9469b98e5891d9fb3e0d',
                ];
                if ($capToken !== '') { $h['x-captcha-token'] = $capToken; }
                return [
                    'url' => 'https://api-pan.xunlei.com/drive/v1/share?share_id=' . urlencode($p['share_id'])
                        . '&pass_code=' . urlencode($p['password'])
                        . '&limit=100&pass_code_token=&page_token=&thumbnail_size=SIZE_SMALL',
                    'method'  => 'GET',
                    'body'    => '',
                    'headers' => $h,
                ];
            case 'aliyun':
                return [
                    'url'    => 'https://api.aliyundrive.com/adrive/v3/share_link/get_share_by_anonymous?share_id=' . urlencode($p['share_id']),
                    'method' => 'POST',
                    'body'   => json_encode(['share_id' => $p['share_id']]),
                    'headers' => [
                        'Content-Type' => 'application/json',
                        'Origin'       => 'https://www.alipan.com',
                        'Referer'      => 'https://www.alipan.com/',
                        'x-canary'     => 'client=web,app=share,version=v2.3.1',
                    ],
                ];
        }
        return null;
    }

    private function panBuildBaiduList($p, $bdclnd)
    {
        $surl = $this->panBaiduSurl($p['share_id']);
        $h = [
            'Accept'     => 'application/json, text/plain, */*',
            'Referer'    => 'https://pan.baidu.com/s/' . $p['share_id'],
            'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0 Safari/537.36',
        ];
        if ($bdclnd !== '') { $h['Cookie'] = 'BDCLND=' . $bdclnd; }
        return [
            'url' => 'https://pan.baidu.com/share/list?web=1&page=1&num=20&order=time&desc=1&showempty=0&shorturl='
                . urlencode($surl) . '&root=1&clienttype=0',
            'method'  => 'GET',
            'body'    => '',
            'headers' => $h,
        ];
    }

    /** 迅雷分享接口要求 captcha_token（签名算法同 pansou），缓存 10 分钟 */
    private function panXunleiCaptcha()
    {
        $deviceID = '5505bd0cab8c9469b98e5891d9fb3e0d';
        $clientID = 'ZUBzD9J_XPXfn7f7';
        $ver = '1.10.0.2633';
        $pkg = 'com.xunlei.browser';
        $ts = (string)round(microtime(true) * 1000);
        $content = $clientID . $ver . $pkg . $deviceID . $ts;
        foreach ([
            'uWRwO7gPfdPB/0NfPtfQO+71',
            'F93x+qPluYy6jdgNpq+lwdH1ap6WOM+nfz8/V',
            '0HbpxvpXFsBK5CoTKam',
            'dQhzbhzFRcawnsZqRETT9AuPAJ+wTQso82mRv',
            'SAH98AmLZLRa6DB2u68sGhyiDh15guJpXhBzI',
            'unqfo7Z64Rie9RNHMOB',
            '7yxUdFADp3DOBvXdz0DPuKNVT35wqa5z0DEyEvf',
            'RBG',
            'ThTWPG5eC0UBqlbQ+04nZAptqGCdpv9o55A',
        ] as $part) {
            $content = md5($content . $part);
        }
        $body = json_encode([
            'action'        => 'get:/drive/v1/share',
            'captcha_token' => '',
            'client_id'     => $clientID,
            'device_id'     => $deviceID,
            'meta'          => [
                'timestamp'      => $ts,
                'captcha_sign'   => '1.' . $content,
                'client_version' => $ver,
                'package_name'   => $pkg,
            ],
            'redirect_uri' => 'xlaccsdk01://xunlei.com/callback?state=harbor',
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $r = $this->panExecAll(['cap' => [
            'url'    => 'https://xluser-ssl.xunlei.com/v1/shield/captcha/init',
            'method' => 'POST',
            'body'   => $body,
            'headers' => [
                'accept'           => 'application/json;charset=UTF-8',
                'content-type'     => 'application/json',
                'x-device-id'      => $deviceID,
                'x-client-id'      => $clientID,
                'x-client-version' => $ver,
            ],
        ]]);
        $d = json_decode((string)($r['cap']['body'] ?? ''), true);
        if (is_array($d) && !empty($d['captcha_token']) && empty($d['url'])) {
            return (string)$d['captcha_token'];
        }
        return '';
    }

    /** 并发执行一批请求（自动判断是否走 api_proxy 中转） */
    private function panExecAll($tasks)
    {
        $out = [];
        if (empty($tasks)) { return $out; }
        $px = $this->panProxy;
        $to = $this->panTimeout;
        $mh = curl_multi_init();
        $hs = [];
        foreach ($tasks as $k => $t) {
            $ch = curl_init();
            $host = strtolower((string)parse_url($t['url'], PHP_URL_HOST));
            $needProxy = $px !== '' && $this->panIsProxyHost($host);
            if ($needProxy) {
                $pl = json_encode([
                    'url'      => $t['url'],
                    'method'   => strtoupper($t['method']),
                    'headers'  => empty($t['headers']) ? new \stdClass() : $t['headers'],
                    'body_b64' => base64_encode((string)$t['body']),
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                curl_setopt_array($ch, [
                    CURLOPT_URL            => $px,
                    CURLOPT_POST           => true,
                    CURLOPT_POSTFIELDS     => $pl,
                    CURLOPT_HTTPHEADER     => ['Content-Type: application/json', 'X-Proxy-Key: xy9f3Kd7Qm2Wp5Tz8Lr4Nv6Bc1Hj0Ys'],
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_TIMEOUT        => max(6, $to),
                    CURLOPT_CONNECTTIMEOUT => 15,
                    CURLOPT_SSL_VERIFYPEER => false,
                    CURLOPT_SSL_VERIFYHOST => false,
                    CURLOPT_TCP_KEEPALIVE  => 1,
                ]);
            } else {
                $hdrs = [];
                foreach ((array)$t['headers'] as $hk => $hv) { $hdrs[] = $hk . ': ' . $hv; }
                curl_setopt_array($ch, [
                    CURLOPT_URL            => $t['url'],
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_TIMEOUT        => $to,
                    CURLOPT_CONNECTTIMEOUT => 8,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_MAXREDIRS      => 5,
                    CURLOPT_SSL_VERIFYPEER => false,
                    CURLOPT_SSL_VERIFYHOST => false,
                ]);
                if ($hdrs) { curl_setopt($ch, CURLOPT_HTTPHEADER, $hdrs); }
                if (strtoupper($t['method']) === 'POST') {
                    curl_setopt($ch, CURLOPT_POST, true);
                    curl_setopt($ch, CURLOPT_POSTFIELDS, (string)$t['body']);
                } else {
                    curl_setopt($ch, CURLOPT_HTTPGET, true);
                }
            }
            curl_multi_add_handle($mh, $ch);
            $hs[$k] = ['ch' => $ch, 'proxy' => $needProxy];
        }
        $running = null;
        do {
            curl_multi_exec($mh, $running);
            if ($running) { curl_multi_select($mh, 1.0); }
        } while ($running > 0);
        foreach ($hs as $k => $h) {
            $ch = $h['ch'];
            $raw = curl_multi_getcontent($ch);
            $err = curl_error($ch);
            $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_multi_remove_handle($mh, $ch);
            curl_close($ch);
            if ($h['proxy']) {
                $j = json_decode((string)$raw, true);
                if (!is_array($j) || !isset($j['status'])) {
                    $out[$k] = ['status' => -1, 'body' => '', 'error' => 'proxy bad response'];
                } elseif ((int)$j['status'] < 0) {
                    $out[$k] = ['status' => -1, 'body' => '', 'error' => (string)($j['error'] ?? 'proxy failed')];
                } else {
                    $out[$k] = ['status' => (int)$j['status'], 'body' => base64_decode((string)($j['body_b64'] ?? '')), 'error' => ''];
                }
            } else {
                $out[$k] = ['status' => $code, 'body' => (string)$raw, 'error' => $err];
            }
        }
        curl_multi_close($mh);
        return $out;
    }

    private function panJudgeBaiduVerify($p, $resp)
    {
        if ($p['password'] === '') { return ['state' => '', 'randsk' => '']; }
        $d = $this->panJson($resp);
        if ($d === null) { return ['state' => 'uncertain', 'randsk' => '']; }
        $errno = isset($d['errno']) ? (int)$d['errno'] : -999;
        if ($errno === 0) { return ['state' => '', 'randsk' => (string)($d['randsk'] ?? '')]; }
        if ($errno === -9 || $errno === -12) { return ['state' => 'locked', 'randsk' => '']; }
        $msg = (string)($d['err_msg'] ?? '') . (string)($d['show_msg'] ?? '');
        if (in_array($errno, [-7, 105, 115, 117, 140, 145, -21], true)
            || $this->panHas($msg, ['取消', '不存在', '失效', '删除', '违规', '过期', '来晚'])) {
            return ['state' => 'bad', 'randsk' => ''];
        }
        return ['state' => 'uncertain', 'randsk' => ''];
    }

    private function panJudgeBaiduList($resp)
    {
        $d = $this->panJson($resp);
        if ($d === null) { return 'uncertain'; }
        $errno = isset($d['errno']) ? (int)$d['errno'] : -999;
        if ($errno === 0) {
            $list = isset($d['list']) && is_array($d['list']) ? $d['list'] : [];
            return (count($list) > 0 || !empty($d['title'])) ? 'ok' : 'bad';
        }
        if ($errno === -9 || $errno === -12 || $errno === 9019) { return 'locked'; }
        $msg = (string)($d['show_msg'] ?? '') . (string)($d['errmsg'] ?? '');
        if (in_array($errno, [-7, 105, 115, 117, 140, 145, -21], true)
            || $this->panHas($msg, ['取消', '不存在', '失效', '删除', '违规', '过期', '来晚'])) {
            return 'bad';
        }
        return 'uncertain';
    }

    private function panJudge($type, $resp)
    {
        if ($resp === null || !empty($resp['error'])) { return 'uncertain'; }
        $status = (int)($resp['status'] ?? 0);
        if ($type === 'uc') {
            $d = $this->panJson($resp);
            if ($d === null) { return 'uncertain'; }
            $code = isset($d['code']) ? (int)$d['code'] : -1;
            $st = isset($d['status']) ? (int)$d['status'] : 0;
            if ($code === 0 || $st === 200) { return 'ok'; }
            $msg = (string)($d['message'] ?? '');
            if (in_array($code, [41006, 41008, 41011, 41004, 41005, 41007, 41009, 41010], true)
                || $this->panHas($msg, ['不存在', '失效', '取消', '删除', '违规', '已过期'])) {
                return 'bad';
            }
            if ($this->panHas($msg, ['提取码', '密码', 'passcode'])) { return 'locked'; }
            return 'uncertain';
        }
        if ($type === 'xunlei') {
            if ($status === 404 || $status === 403) { return 'bad'; }
            $d = $this->panJson($resp);
            if ($d === null) { return 'uncertain'; }
            $ss = (string)($d['share_status'] ?? '');
            if ($ss === 'OK') { return 'ok'; }
            if (!empty($d['share_id']) || !empty($d['share_name']) || (int)($d['file_count'] ?? 0) > 0) { return 'ok'; }
            $err = mb_strtolower((string)($d['error'] ?? ''), 'UTF-8');
            $errMsg = mb_strtolower((string)($d['error_description'] ?? ''), 'UTF-8');
            $ssText = mb_strtolower((string)($d['share_status_text'] ?? ''), 'UTF-8');
            if (strpos($err, 'pass_code') !== false
                || $this->panHas($errMsg, ['pass_code', '提取码', '密码'])
                || strpos(mb_strtolower($ss, 'UTF-8'), 'pass_code') !== false
                || $this->panHas($ssText, ['pass_code', '提取码', '密码'])) {
                return 'locked';
            }
            if ($ss !== '') { return 'bad'; }
            if ($this->panHas($errMsg . $err, ['参数错误', 'share_status', '不存在', '失效', '过期', 'not found'])) {
                return 'bad';
            }
            return 'uncertain';
        }
        if ($type === 'aliyun') {
            $d = $this->panJson($resp);
            if ($d === null) { return 'uncertain'; }
            $code = strtolower(trim((string)($d['code'] ?? '')));
            if ($code !== '') {
                if (strpos($code, 'sharelink') !== false
                    || $this->panHas($code, ['notfound', 'cancelled', 'canceled', 'forbidden', 'expired'])) {
                    return 'bad';
                }
                return 'uncertain';
            }
            $fc = isset($d['file_count']) ? (int)$d['file_count'] : -1;
            if ($fc === 0 && empty($d['share_name'])) { return 'bad'; }
            $ss = strtolower(trim((string)($d['share_status'] ?? '')));
            if ($ss !== '' && $ss !== 'enabled' && $ss !== 'normal'
                && $this->panHas($ss, ['forbidden', 'cancel', 'expired', 'illegal', 'invalid', 'disabled'])) {
                return 'bad';
            }
            if ($fc > 0 || !empty($d['share_name'])) { return 'ok'; }
            return 'uncertain';
        }
        return 'uncertain';
    }

    /**
     * 批量检测非夸克网盘链接
     * @param array $items [k => ['url'=>分享链接, 'password'=>提取码]]
     * @return array [k => ok|bad|locked|unsupported|uncertain]
     */
    private function panCheckBatch($items)
    {
        $this->panProxy = trim((string)\think\facade\Db::table('qf_conf')->where('conf_key', 'api_proxy')->value('conf_value'));
        if (stripos($this->panProxy, 'http://') !== 0 && stripos($this->panProxy, 'https://') !== 0) {
            $this->panProxy = '';
        }
        $out = [];
        $todo = [];
        foreach ($items as $k => $it) {
            $url = trim((string)($it['url'] ?? ''));
            if ($url === '') { $out[$k] = 'uncertain'; continue; }
            $p = $this->panParseUrl($url, (string)($it['password'] ?? ''));
            if ($p === null) { $out[$k] = 'unsupported'; continue; }
            $todo[$k] = $p;
        }
        if (empty($todo)) { return $out; }

        $capToken = '';
        foreach ($todo as $p) {
            if ($p['type'] === 'xunlei') { $capToken = $this->panXunleiCaptcha(); break; }
        }

        $tasks = [];
        foreach ($todo as $k => $p) {
            $t = $this->panBuildTask($p, $capToken);
            if ($t !== null) { $tasks[$k] = $t; }
        }
        $resps = $this->panExecAll($tasks);

        $second = [];
        foreach ($todo as $k => $p) {
            if ($p['type'] !== 'baidu') { continue; }
            $v = $this->panJudgeBaiduVerify($p, $resps[$k] ?? null);
            if ($v['state'] !== '') { $out[$k] = $v['state']; continue; }
            $second[$k] = $this->panBuildBaiduList($p, $v['randsk']);
        }
        if (!empty($second)) {
            $r2 = $this->panExecAll($second);
            foreach ($second as $k => $_) { $out[$k] = $this->panJudgeBaiduList($r2[$k] ?? null); }
        }

        foreach ($todo as $k => $p) {
            if (isset($out[$k])) { continue; }
            $out[$k] = $this->panJudge($p['type'], $resps[$k] ?? null);
        }
        return $out;
    }

    /**
     * 并发检测夸克分享链接（经 api_proxy Worker 打包中转）
     * @return array [k => 'ok'|'bad'|'unknown']
     */
    private function quarkCheckBatch($todo)
    {
        $out = array_fill_keys(array_keys($todo), 'unknown');
        $conf = \think\facade\Db::table('qf_conf')->where('conf_key', 'api_proxy')->value('conf_value');
        $proxy = trim((string)$conf);
        $cookie = (string)Config('qfshop.quark_cookie');
        $qh = [
            'Accept' => 'application/json, text/plain, */*',
            'Accept-Language' => 'zh-CN,zh;q=0.9',
            'content-type' => 'application/json;charset=UTF-8',
            'Referer' => 'https://pan.quark.cn/',
            'user-agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
            'cookie' => $cookie,
        ];
        $judge = function ($body) {
            $j = json_decode((string)$body, true);
            if (!is_array($j)) { return 'unknown'; }
            $code = isset($j['code']) ? (int)$j['code'] : -1;
            $st = isset($j['status']) ? (int)$j['status'] : 0;
            if ($code === 0 || $st === 200) { return 'ok'; }
            $msg = isset($j['message']) ? (string)$j['message'] : '';
            if (in_array($code, [41006, 41008, 41011, 41004, 41005, 41007, 41009, 41010], true)
                || preg_match('/不存在|失效|取消|删除|违规|已过期/u', $msg)) {
                return 'bad';
            }
            return 'unknown';
        };
        if (stripos($proxy, 'http://') !== 0 && stripos($proxy, 'https://') !== 0) {
            // 没有 Worker 时退回逐条直连（慢但能用）
            foreach ($todo as $k => $it) {
                $body = json_encode(['passcode' => $it['pwd'], 'pwd_id' => $it['pwd_id']], JSON_UNESCAPED_UNICODE);
                $r = curlHelper('https://drive-pc.quark.cn/1/clouddrive/share/sharepage/token', 'POST', $body,
                    ['Accept: application/json', 'content-type: application/json;charset=UTF-8', 'Referer: https://pan.quark.cn/', 'cookie: ' . $cookie],
                    ['pr' => 'ucpro', 'fr' => 'pc', 'uc_param_str' => ''], '', 5, true);
                $out[$k] = $judge(isset($r['body']) ? $r['body'] : '');
            }
            return $out;
        }
        $target = 'https://drive-pc.quark.cn/1/clouddrive/share/sharepage/token?pr=ucpro&fr=pc&uc_param_str=';
        $mh = curl_multi_init();
        $hs = [];
        $queue = $todo;
        $concurrency = 12;
        $deadline = microtime(true) + 15.0;
        $addOne = function ($k, $it) use ($mh, &$hs, $proxy, $target, $qh) {
            $body = json_encode(['passcode' => $it['pwd'], 'pwd_id' => $it['pwd_id']], JSON_UNESCAPED_UNICODE);
            $pl = json_encode([
                'url' => $target,
                'method' => 'POST',
                'headers' => $qh,
                'body_b64' => base64_encode($body),
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $ch = curl_init($proxy);
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $pl,
                CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'X-Proxy-Key: xy9f3Kd7Qm2Wp5Tz8Lr4Nv6Bc1Hj0Ys'],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 6,
                CURLOPT_CONNECTTIMEOUT => 4,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => false,
            ]);
            curl_multi_add_handle($mh, $ch);
            $hs[$k] = $ch;
        };
        while ((!empty($queue) || !empty($hs)) && microtime(true) < $deadline) {
            while (!empty($queue) && count($hs) < $concurrency) {
                $k = array_key_first($queue);
                $it = $queue[$k];
                unset($queue[$k]);
                $addOne($k, $it);
            }
            curl_multi_exec($mh, $running);
            if ($running) { curl_multi_select($mh, 0.2); }
            while ($info = curl_multi_info_read($mh)) {
                $ch = $info['handle'];
                $k = array_search($ch, $hs, true);
                $raw = curl_multi_getcontent($ch);
                curl_multi_remove_handle($mh, $ch);
                curl_close($ch);
                if ($k === false) { continue; }
                unset($hs[$k]);
                $j = json_decode((string)$raw, true);
                if (!is_array($j) || !isset($j['status']) || (int)$j['status'] < 0) { continue; }
                $body = base64_decode((string)($j['body_b64'] ?? ''));
                $out[$k] = $judge($body);
            }
        }
        foreach ($hs as $ch) {
            curl_multi_remove_handle($mh, $ch);
            curl_close($ch);
        }
        curl_multi_close($mh);
        return $out;
    }

}
