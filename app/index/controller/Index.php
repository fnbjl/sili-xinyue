<?php



namespace app\index\controller;



use think\App;

use think\facade\View;

use think\facade\Request;

use think\facade\Cache;

use app\index\QfShop;

use app\model\Source as SourceModel;

use app\model\SourceCategory as SourceCategoryModel;

use app\model\ApiList as ApiListModel;



use Lizhichao\Word\VicWord;





class Index extends QfShop

{



    public function __construct(App $app)

    {

        // 首页整页缓存：在控制器初始化前直接命中，省去数据库配置读取等开销

        $xyPath = parse_url(isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '/', PHP_URL_PATH);

        if ($xyPath === '/' || $xyPath === '/index.php' || $xyPath === '/index' || $xyPath === '/index/index' || $xyPath === '/index/index.html') {

            $xyUa = isset($_SERVER['HTTP_USER_AGENT']) ? (string) $_SERVER['HTTP_USER_AGENT'] : '';

            $xyIsMobile = stripos($xyUa, 'Mobile') !== false;

            $xyDir = root_path('runtime/cache');

            $xyFile = $xyDir . '/index_home_' . ($xyIsMobile ? 'm' : 'pc') . '.html';

            $xyCacheTime = is_file($xyFile) ? (int) @filemtime($xyFile) : 0;

            if ($xyCacheTime > 0 && $xyCacheTime >= strtotime('today 00:00') && (time() - $xyCacheTime) < 86400) {

                $xyHtml = @file_get_contents($xyFile);

                if ($xyHtml !== false && $xyHtml !== '') {

                    try {

                        \util\WorkerKeeper::ensureAll();

                    } catch (\Throwable $e) {

                    }

                    header('Content-Type: text/html; charset=utf-8');

                    echo $xyHtml;

                    exit;

                }

            }

        }



        parent::__construct($app);

        $this->SourceModel = new SourceModel();

        $this->SourceCategoryModel = new SourceCategoryModel();

        $this->ApiListModel = new ApiListModel();

    }



    /**

     * @description: 首页

     * @param {*}

     * @return {*}

     */

    public function index()

    {

        // 首页整页缓存 60 秒（按手机/电脑分开缓存，模板会按 UA 输出不同条数）

        $ua = isset($_SERVER['HTTP_USER_AGENT']) ? (string) $_SERVER['HTTP_USER_AGENT'] : '';

        $isMobile = stripos($ua, 'Mobile') !== false;

        $xyHomeCacheDir = root_path('runtime/cache');

        if (!is_dir($xyHomeCacheDir)) {

            @mkdir($xyHomeCacheDir, 0775, true);

        }

        $xyHomeCacheFile = $xyHomeCacheDir . '/index_home_' . ($isMobile ? 'm' : 'pc') . '.html';

        $xyHomeCacheTtl = 86400;

        $xyHomeCacheTime = is_file($xyHomeCacheFile) ? (int) @filemtime($xyHomeCacheFile) : 0;

        if ($xyHomeCacheTime > 0 && $xyHomeCacheTime >= strtotime('today 00:00') && (time() - $xyHomeCacheTime) < $xyHomeCacheTtl) {

            $cachedHtml = @file_get_contents($xyHomeCacheFile);

            if ($cachedHtml !== false && $cachedHtml !== '') {

                try {

                    \util\WorkerKeeper::ensureAll();

                } catch (\Throwable $e) {

                }

                return $cachedHtml;

            }

        }



        $rankList = $this->SourceCategoryModel->field('source_category_id,name,image,is_sys,is_type')->where([['status', '=', 0]])->order('sort desc')->select();

        $newList = [];



        $map[] = ['status', '=', 1];

        $map[] = ['is_time', '=', 0];

        $map[] = ['is_delete', '=', 0];

        if (config("qfshop.home_new") == 0) {

            //最新榜

            $newList = $this->SourceModel->order(['create_time' => 'desc'])

                ->field('title,create_time as time,source_id as id')

                ->where($map)

                ->limit(Config('qfshop.ranking_num') ?? 1)

                ->select()->each(function ($item, $key) {

                    $item['times'] = substr($item['time'], 5, 5);

                    unset($item['time']);

                    return $item;

                });

        }



        //热门排行榜数据

        $hotList = [];

        $cacheDir = root_path('runtime/api/cache'); // runtime/cache 目录

        foreach ($rankList as $value) {

            if ($value['is_sys'] == 1 && $value['is_type'] == 0) {

                $cacheFile = $cacheDir . "ranking_data_{$value['name']}.cache";

            if (!file_exists($cacheFile)) {

                $altFile = root_path('runtime/cache') . "ranking_data_{$value['name']}.cache";

                if (file_exists($altFile)) {

                    $cacheFile = $altFile;

                }

            }

                if (file_exists($cacheFile)) {

                    $hotList[] = array(

                        'name' => $value['name'],

                        'image' => $value['image'],

                        'list' => json_decode(file_get_contents($cacheFile), true),

                    );

                }

            } else {

                $list = $this->SourceModel->order(['create_time' => 'desc'])

                    ->field('title,create_time as time,source_id as id')

                    ->where($map)

                    ->where(['source_category_id' => $value['source_category_id']])

                    ->limit(Config('qfshop.ranking_num') ?? 1)

                    ->select()->each(function ($item, $key) {

                        $item['times'] = substr($item['time'], 5, 5);

                        unset($item['time']);

                        return $item;

                    })->toArray();

                $hotList[] = array(

                    'name' => $value['name'],

                    'image' => $value['image'],

                    'list' => $list,

                );

            }

        }



        $config = config("qfshop");



        // 首页有访问时顺带检查一次需求汇总邮件（每天只发一封，无新需求不发送）

        try {

            \qfmail\Digest::run();

        } catch (\Throwable $e) {

        }



        // 兜底保活后台导入/转存 worker（容器内无 cron，worker 有单实例锁）

        try {

            \util\WorkerKeeper::ensureAll();

        } catch (\Throwable $e) {

        }



        View::assign('newList', $newList);

        View::assign('hotList', $hotList);

        View::assign('config', $config);

        View::assign('rankList', $rankList);

        View::assign('fixed', 1);

        View::assign('category_id', 0);

        View::assign('seo_title', $config['app_name'] . ' - ' . $config['app_title']);

        View::assign('seo_keywords', $config['app_keywords']);

        View::assign('seo_description', $config['app_description']);

        $html = View::fetch('/news/index');

        if (is_string($html) && $html !== '') {

            $xyHomeTmpFile = $xyHomeCacheFile . '.tmp.' . getmypid();

            if (@file_put_contents($xyHomeTmpFile, $html, LOCK_EX) !== false) {

                @rename($xyHomeTmpFile, $xyHomeCacheFile);

            }

        }

        return $html;

    }





    /**

     * @description: 搜索列表

     * @param {*}

     * @return {*}

     */

    public function list($name, $page = 1, $cate = '')

    {
        // xySearchCache: 搜索页整页文件缓存（GET，忽略查询参数，TTL 300 秒；仅缓存未被屏蔽的关键词）
        $xyIsGet = isset($_SERVER['REQUEST_METHOD']) && strtoupper((string) $_SERVER['REQUEST_METHOD']) === 'GET';
        $xyCacheDir = root_path('runtime/cache/search_page');
        $xyCacheFile = '';
        // 翻页 AJAX 不走整页 HTML 缓存，直接返回本页数据 JSON
        if ($xyIsGet && (string) input('xy_page_ajax') !== '1') {
            if (!is_dir($xyCacheDir)) {
                @mkdir($xyCacheDir, 0775, true);
            }
            $xyCacheKey = md5((string) $name . '|' . (string) $page . '|' . (string) $cate);
            $xyCacheFile = $xyCacheDir . '/' . $xyCacheKey . '.html';
            $xyTtl = 300;
            $xyMtime = is_file($xyCacheFile) ? (int) @filemtime($xyCacheFile) : 0;
            if ($xyMtime > 0 && (time() - $xyMtime) < $xyTtl) {
                $xyHtml = @file_get_contents($xyCacheFile);
                if ($xyHtml !== false && $xyHtml !== '') {
                    try {
                        \util\WorkerKeeper::ensureAll();
                    } catch (\Throwable $e) {
                    }
                    header('Content-Type: text/html; charset=utf-8');
                    header('Cache-Control: public, max-age=60');
                    echo $xyHtml;
                    exit;
                }
            }
        }


        $config = config("qfshop");



        // 被屏蔽的关键词，用逗号分隔

        $banKeywords = explode(',', $config['ban_keywords']);



        // 默认$list为空

        $list = [

            'total_result' => 0,

            'items' => []

        ];



        // 检查$name是否包含屏蔽关键词

        $blocked = false;

        foreach ($banKeywords as $keyword) {

            $keyword = trim($keyword);

            if ($keyword !== '' && mb_strpos($name, $keyword) !== false) {

                $blocked = true;

                break;

            }

        }



        $data['page_no'] = $page;

        $data['page_size'] = 10;

        $data['title'] = $name;

        $data['category_id'] = $cate;

        $data['search_type'] = 1;

        $data['is_time'] = 1;
        // 来源开关：站内搜索关闭后，本地库不返回结果
        $__searchUseXinyue = (string)\think\facade\Db::name('conf')->where('conf_key', 'search_use_xinyue')->value('conf_value');
        $__searchUsePanport = (string)\think\facade\Db::name('conf')->where('conf_key', 'search_use_panport')->value('conf_value');
        $__searchOrder = (string)\think\facade\Db::name('conf')->where('conf_key', 'search_order')->value('conf_value');
        // 转存开关：心悦转存 / 盘搜转存都关着时，前台「获取资源」直接显示原始链接，不再调转存
        $__transferUseXy = (string)\think\facade\Db::name('conf')->where('conf_key', 'transfer_use_xinyue')->value('conf_value');
        $__transferUsePp = (string)\think\facade\Db::name('conf')->where('conf_key', 'transfer_use_panport')->value('conf_value');
        $__transferOn = ($__transferUseXy === '0' && $__transferUsePp === '0') ? 0 : 1;
        // 前台「校验」批量：第一批条数 / 之后每批条数（后台 → 线路管理 可改数字）
        $__chkBatchFirst = (int)\think\facade\Db::name('conf')->where('conf_key', 'chk_batch_first')->value('conf_value');
        $__chkBatch = (int)\think\facade\Db::name('conf')->where('conf_key', 'chk_batch')->value('conf_value');
        if ($__chkBatchFirst < 1 || $__chkBatchFirst > 40) { $__chkBatchFirst = 10; }
        if ($__chkBatch < 1 || $__chkBatch > 40) { $__chkBatch = 20; }
        if (!$blocked && $__searchUseXinyue !== '0') {
            // 没有屏蔽关键词才去查询
            $list = $this->SourceModel->getList($data);
        }
        // 本地搜「无刷新翻页」：直接返回本页条目 JSON（不渲染整页）
        if ((string) input('xy_page_ajax') === '1') {
            $__items = (!$blocked && is_array($list) && !empty($list['items'])) ? array_values($list['items']) : [];
            foreach ($__items as $__k => $__it) {
                if (isset($__it['times']) && $__it['times'] instanceof \think\Collection) { $__items[$__k]['times'] = $__it['times']->toArray(); }
            }
            return json([
                'code' => 200,
                'data' => [
                    'items' => $__items,
                    'total' => isset($list['total_result']) ? (int) $list['total_result'] : 0,
                    'page' => (int) $page,
                    'page_size' => (int) $data['page_size'],
                    'blocked' => $blocked ? 1 : 0,
                ],
            ]);
        }





        $rankList = $this->SourceCategoryModel->field('name,image')->where([['status', '=', 0], ['is_sys', '=', 1]])->order('sort desc')->select();



        $category = $this->SourceCategoryModel->field('name,source_category_id as id')->where([['status', '=', 0]])->order('sort desc')->select();





        //热门排行榜数据

        $hotList = [];

        $cacheDir = root_path('runtime/api/cache'); // runtime/cache 目录

        foreach ($rankList as $value) {

            $cacheFile = $cacheDir . "ranking_data_{$value['name']}.cache";

            if (file_exists($cacheFile)) {

                $hotList[] = array(

                    'name' => $value['name'],

                    'image' => $value['image'],

                    'list' => json_decode(file_get_contents($cacheFile), true),

                );

            }

        }



        // 查询数据库，按 weight 排序

        $lines = $this->ApiListModel

            ->field('pantype, COUNT(*) as total, MAX(weight) as max_weight')

            ->where('status', 1)

            ->group('pantype')

            ->order('max_weight desc')

            ->select();



        // 统计数量

        $linesTotal = [];

        foreach ($lines as $item) {

            $linesTotal[$item['pantype']] = $item['total'];

        }



        // 定义名称映射

        $names = [

            0 => '夸克网盘',

            2 => '百度网盘',

            3 => 'UC网盘',

            4 => '迅雷云盘'

        ];



        // 根据查询结果生成显示列表（顺序和数据库一致）

        $displayList = [];

        foreach ($lines as $item) {

            if (!empty($item['total'])) {

                $displayList[] = [

                    'type' => $item['pantype'],

                    'name' => $names[$item['pantype']] ?? '未知网盘',

                    'total' => $item['total']

                ];

            }

        }



        // 记录第一个 key（如果需要前端默认选中）

        $firstKey = !empty($displayList) ? $displayList[0]['type'] : null;



        // 如果没有任何数据

        if (empty($displayList)) {

            $config['is_quan'] = 0;

        }



        // 传给模板

        View::assign('blocked', $blocked);

        View::assign('displayList', $displayList);

        View::assign('firstKey', $firstKey);

        View::assign('hotList', $hotList);

        View::assign('rankList', $rankList);

        View::assign('category', $category);

        View::assign('list', $list);

        View::assign('config', $config);
        // 前台展示的网盘类型：直接用后台「搜索结果开关」的 search_types（空 = 不限制）
        $__ftRaw = trim((string)\think\facade\Db::name('conf')->where('conf_key', 'search_types')->value('conf_value'));
        $__ftArr = array_values(array_filter(array_map('trim', explode(',', $__ftRaw)), 'strlen'));
        View::assign('front_types', $__ftArr);
        View::assign('ft_is_all', empty($__ftArr));
        View::assign('front_types_json', empty($__ftArr) ? 'null' : json_encode($__ftArr));

        $__transferAvg = (float)\think\facade\Db::name('conf')->where('conf_key', 'transfer_avg_sec')->value('conf_value');
        View::assign('transferAvg', $__transferAvg > 0 ? round($__transferAvg, 1) : 3);
        View::assign('keyword', $data['title']);
        View::assign('search_use_xinyue', $__searchUseXinyue === '0' ? 0 : 1);
        View::assign('search_use_panport', $__searchUsePanport === '0' ? 0 : 1);
        View::assign('search_order', $__searchOrder === 'panport' ? 'panport' : 'xinyue');
        View::assign('chk_batch_first', $__chkBatchFirst);
        View::assign('chk_batch', $__chkBatch);
        View::assign('transfer_on', $__transferOn);

        View::assign('page_size', $data['page_size']);

        View::assign('page_no', $data['page_no']);

        View::assign('category_id', $data['category_id']);

        View::assign('seo_title', $data['title'] . ' - ' . $config['app_name']);

        View::assign('seo_keywords', $data['title'] . ',' . $config['app_keywords']);

        View::assign('seo_description', $data['title'] . ' - ' . $config['app_description']);

        $xyListHtml = View::fetch('/news/list');
        if ($xyIsGet && !$blocked && is_string($xyListHtml) && $xyListHtml !== '' && $xyCacheFile !== '') {
            $xyTmp = $xyCacheFile . '.tmp.' . getmypid();
            if (@file_put_contents($xyTmp, $xyListHtml, LOCK_EX) !== false) {
                @rename($xyTmp, $xyCacheFile);
            }
        }
        return $xyListHtml;

    }





    /**

     * @description: 详情

     * @param {*}

     * @return {*}

     */

    public function detail($id)

    {

        if (empty($id)) {

            return redirect('/');

        }





        $data['id'] = $id;

        $detail = $this->SourceModel->getDetail($data);



        if (empty($detail)) {

            return redirect('/');

        }



        $rankList = $this->SourceCategoryModel->field('name,image')->where([['status', '=', 0], ['is_sys', '=', 1]])->order('sort desc')->select();



        //热门排行榜数据

        $hotList = [];

        $cacheDir = root_path('runtime/api/cache'); // runtime/cache 目录

        foreach ($rankList as $value) {

            $cacheFile = $cacheDir . "ranking_data_{$value['name']}.cache";

            if (file_exists($cacheFile)) {

                $hotList[] = array(

                    'name' => $value['name'],

                    'image' => $value['image'],

                    'list' => json_decode(file_get_contents($cacheFile), true),

                );

            }

        }





        //相关资源

        $map[] = ['status', '=', 1];

        $map[] = ['is_delete', '=', 0];

        $fc = new VicWord();

        $keywords = $fc->getAutoWord(preg_replace('/[\（\（][^\）]*[\）\）]/u', '', $detail['title']));

        $keywords = filterAndExtractWords($keywords);

        $keywords[] = ''; //这个是为了在没有相关资源时不至于获取不到资源

        $weightExpr = [];

        foreach ($keywords as $keyword) {

            $weightExpr[] = "IF(title LIKE '%{$keyword}%' OR description LIKE '%{$keyword}%', 1, 0)";

            $searchTitle[] = $keyword;

        }

        $weightExpr = implode(' + ', $weightExpr);

        // 在查询中添加权重计算和排序

        $query = $this->SourceModel->alias('a')

            ->field('a.*, (' . $weightExpr . ') as weight')->where($map)

            ->where(function ($query) use ($keywords) {

                foreach ($keywords as $keyword) {

                    $query->whereOr('title', 'like', '%' . trim($keyword) . '%')

                        ->whereOr('description', 'like', '%' . trim($keyword) . '%');

                }

            });

        $order = ['weight' => 'desc', 'source_id' => 'desc'];

        $sameList = $query->where('source_id', '<>', $detail['id'])->order($order)->limit(10)->select();







        $config = config("qfshop");



        View::assign('sameList', $sameList);

        View::assign('hotList', $hotList);

        View::assign('rankList', $rankList);

        View::assign('detail', $detail);

        View::assign('config', $config);

        View::assign('category_id', 0);



        if ($detail['category'] && $detail['category']['name']) {

            View::assign('seo_title', $detail['title'] . '_' . $detail['category']['name'] . ' - ' . $config['app_name']);

            View::assign('seo_keywords', $detail['title'] . '_' . $detail['category']['name'] . ',' . $config['app_keywords']);

            View::assign('seo_description', $detail['title'] . '_' . $detail['category']['name'] . ' - ' . $config['app_description']);

        } else {

            View::assign('seo_title', $detail['title'] . ' - ' . $config['app_name']);

            View::assign('seo_keywords', $detail['title'] . ',' . $config['app_keywords']);

            View::assign('seo_description', $detail['title'] . ' - ' . $config['app_description']);

        }

        return View::fetch('/news/detail');

    }





    public function show()

    {

        $data = input('');

        $this->SourceModel = new SourceModel();



        // 搜索条件

        $map = [];



        $map[] = ['status', '=', 1];

        $map[] = ['is_time', '=', 0];



        if (!empty($data['type'])) {

            // 将 $data['type'] 转换为时间戳

            $dayStart = strtotime($data['type']);

            $dayEnd = $dayStart + 86400; // 86400 秒 = 24 小时



            // 添加日期范围条件，只统计所选日期的记录

            $map[] = ['create_time', 'between', [$dayStart, $dayEnd]];

            View::assign('day', date('n月j日', $dayStart));

        } else {

            // 获取今天的时间戳范围

            $todayStart = strtotime(date('Y-m-d'));

            $todayEnd = $todayStart + 86400; // 86400 秒 = 24 小时



            // 添加日期范围条件，只统计今天的记录

            $map[] = ['create_time', 'between', [$todayStart, $todayEnd]];

            View::assign('day', date('n月j日'));

        }





        $result = $this->SourceModel->field('source_id as id,source_category_id,title,url,create_time as time,is_time')->where($map)->select()->each(function ($item, $key) {

            $item['times'] = substr($item['time'], 0, 10);

            unset($item['time']);

            return $item;

        })->toArray();





        View::assign('list', $result);

        return View::fetch();

    }

}

