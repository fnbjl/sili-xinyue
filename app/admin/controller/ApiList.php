<?php

namespace app\admin\controller;

use think\App;
use app\admin\QfShop;
use app\model\ApiList as ApiListModel;

class ApiList extends QfShop
{
    public function __construct(App $app)
    {
        parent::__construct($app);
        //查询列表时允许的字段
        $this->selectList = "*";
        //查询详情时允许的字段
        $this->selectDetail = "*";
        //筛选字段
        $this->searchFilter = [
        ];
        $this->insertFields = [
            //允许添加的字段列表
            "name","type","url","method","fixed_params","headers","field_map","status","weight","pantype","count","html_item","html_title","html_url","html_type","html_url2"
        ];
        $this->updateFields = [
            //允许更新的字段列表
            "name","type","url","method","fixed_params","headers","field_map","status","weight","pantype","count","html_item","html_title","html_url","html_type","html_url2"
        ];
        $this->insertRequire = [
            //添加时必须填写的字段
            // "字段名称"=>"该字段不能为空"
            "name"=>"分类名称必须填写",
        ];
        $this->updateRequire = [
            //修改时必须填写的字段
            // "字段名称"=>"该字段不能为空"
            "name"=>"分类名称必须填写",
        ];
        $this->model = new ApiListModel();
    }


    /**
     * 自动接入的站点插件：首次同步成 ps 线路落库（默认启用），之后和普通线路一样可在后台启用/禁用/删除。
     * 已同步过的插件键记在 qf_conf.xy_plugin_autosync，用户删除线路后不会再被自动补回。
     */
    private function syncAutoPlugins()
    {
        try {
            $meta = \app\api\plugin\Manager::meta();
        } catch (\Throwable $e) {
            return;
        }
        $syncedRaw = '';
        $row = null;
        try {
            $row = \think\facade\Db::table('qf_conf')->where('conf_key', 'xy_plugin_autosync')->find();
            $syncedRaw = $row ? (string)($row['conf_value'] ?? '') : '';
        } catch (\Throwable $e) {
            return;
        }
        $synced = [];
        foreach (explode(',', $syncedRaw) as $s) {
            $s = strtolower(trim($s));
            if ($s !== '') { $synced[$s] = 1; }
        }
        $existing = [];
        $existingRow = [];
        foreach ($this->model->where('type', 'ps')->select()->toArray() as $r) {
            $k = strtolower(trim(explode('|', (string)($r['url'] ?? ''))[0]));
            if ($k !== '') { $existing[$k] = 1; $existingRow[$k] = $r; }
        }
        $changed = false;
        foreach ($meta as $m) {
            $k = strtolower(trim((string)($m['key'] ?? '')));
            if ($k === '') { continue; }
            $avail = !empty($m['available']);
            $hasProbe = (string)($m['probe'] ?? '') !== '';
            $enabled = ($avail && $hasProbe) ? 1 : 0;
            if (isset($existing[$k])) {
                if (!isset($synced[$k])) { $synced[$k] = 1; $changed = true; }
                // 自动落库时因「插件未实现 / 未填地址」被停用的线路，插件补齐实现后自动启用
                $rowNow = $existingRow[$k] ?? null;
                if ($rowNow && $enabled === 1) {
                    $msg = (string)($rowNow['health_msg'] ?? '');
                    $autoPending = (strpos($msg, '插件未实现') === 0) || (strpos($msg, '未填写服务地址') === 0);
                    if ($autoPending && (int)($rowNow['status'] ?? 0) === 0) {
                        $this->model->where('id', $rowNow['id'])->update([
                            'status'        => 1,
                            'health_status' => 'unknown',
                            'health_msg'    => '',
                            'update_time'   => time(),
                        ]);
                    }
                }
                continue;
            }
            if (isset($synced[$k])) { continue; }
            $this->model->insert([
                'name'          => mb_substr('插件 · ' . (string)($m['title'] ?? $k), 0, 100),
                'type'          => 'ps',
                'url'           => $k,
                'method'        => 'GET',
                'fixed_params'  => '',
                'headers'       => '',
                'field_map'     => '',
                'status'        => $enabled,
                'weight'        => 0,
                'pantype'       => '0,2,3,4',
                'count'         => 8,
                'html_item'     => '',
                'html_title'    => '',
                'html_url'      => '',
                'html_type'     => 0,
                'html_url2'     => '',
                'health_status' => $avail ? 'unknown' : 'error',
                'latency_ms'    => 0,
                'checked_at'    => 0,
                'health_msg'    => !$avail ? '插件未实现（仅登记，搜索时跳过）' : (!$hasProbe ? ($k === 'doc' ? '未保存文档正文（请在「修改线路 → 文档镜像」粘贴正文并保存，再启用）' : '未填写服务地址（插件字段写成 key|http://ip:port 后启用）') : ''),
                'create_time'   => time(),
                'update_time'   => time(),
            ]);
            $synced[$k] = 1;
            $changed = true;
        }
        if ($changed) {
            $this->saveConf('xy_plugin_autosync', implode(',', array_keys($synced)));
        }
    }

    /**
     * 获取列表接口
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
        $this->syncAutoPlugins();
        //查询数据
        $dataList = $this->model->order('weight', 'desc')->select();
        return jok('数据获取成功', $dataList);
    }

    /**
     * 获取详情基类 子类自动继承 如有特殊需求 可重写到子类 请勿修改父类方法
     *
     * @return void
     */
    public function detail()
    {
        //校验Access与RBAC
        $error = $this->access();
        if ($error) {
            return $error;
        }
        $id = input("id");
        if (!$id) {
            return jerr("ID参数必须填写", 400);
        }
        //根据主键获取一行数据
        $item = $this->model->where("id", $id)->field($this->selectDetail)->find();
        if (empty($item)) {
            return jerr("没有查询到数据", 404);
        }
        return jok('数据加载成功', $item);
    }

    /**
     * 添加接口基类 子类自动继承 如有特殊需求 可重写到子类 请勿修改父类方法
     *
     * @return void
     */
    public function add()
    {
        //校验Access与RBAC
        $error = $this->access();
        if ($error) {
            return $error;
        }
        //校验Insert字段是否填写
        $error = $this->validateInsertFields();
        if ($error) {
            return $error;
        }
        //从请求中获取Insert数据
        $data = $this->getInsertDataFromRequest();
        if (isset($data['pantype'])) { $data['pantype'] = $this->normalizePantype($data['pantype']); }
        // TG 频道不允许重复添加（按频道 ID / url 判重）
        if (($data['type'] ?? '') === 'tg') {
            $tgUrl = strtolower(trim((string)($data['url'] ?? '')));
            if ($tgUrl !== '' && $this->model->where('type', 'tg')->whereRaw('LOWER(url)=?', [$tgUrl])->count() > 0) {
                return jerr('该 TG 频道已存在，不能重复添加', 400);
            }
        }
        //添加这行数据
        $data['create_time'] = time();
        $data['update_time'] = time();
        $this->model->insertGetId($data);
        return jok('添加成功');
    }

    /**
     * 修改接口基类 子类自动继承 如有特殊需求 可重写到子类 请勿修改父类方法
     *
     * @return void
     */
    public function update()
    {
        //校验Access与RBAC
        $error = $this->access();
        if ($error) {
            return $error;
        }
        $id = input("id");
        if (!$id) {
            return jerr("ID参数必须填写", 400);
        }
        
        //根据主键获取一行数据
        $item = $this->model->where("id", $id)->field($this->selectDetail)->find();
        if (empty($item)) {
            return jerr("数据查询失败", 404);
        }
        
        //校验Update字段是否填写
        $error  = $this->validateUpdateFields();
        if ($error) {
            return $error;
        }
        //从请求中获取Update数据
        $data = $this->getUpdateDataFromRequest();
        if (isset($data['pantype'])) { $data['pantype'] = $this->normalizePantype($data['pantype']); }
        //根据主键更新这条数据
        $data['update_time'] = time();
        $this->model->where("id", $id)->update($data);
        return jok('修改成功');
    }

    /**
     * 删除接口基类 子类自动继承 如有特殊需求 可重写到子类 请勿修改父类方法
     *
     * @return void
     */
    public function delete()
    {
        //校验Access与RBAC
        $error = $this->access();
        if ($error) {
            return $error;
        }
        $id = input("id");
        if (!$id) {
            return jerr("ID参数必须填写", 400);
        }
        
        //根据主键获取一行数据
        $item = $this->model->where("id", $id)->field($this->selectDetail)->find();
        
        if (empty($item)) {
            return jerr("数据查询失败", 404);
        }
        
        //单个操作
        $map = ["id" => $id];
        $this->model->where($map)->delete();
       
        return jok('删除成功');
    }

    /**
     * 批量删除线路
     * POST: ids[] = 线路ID数组
     */
    public function batchDelete()
    {
        $error = $this->access();
        if ($error) {
            return $error;
        }
        $ids = input('ids/a', []);
        if (!is_array($ids) || empty($ids)) {
            return jerr('请先勾选要删除的线路', 400);
        }
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), function ($v) { return $v > 0; })));
        if (empty($ids)) {
            return jerr('没有有效的线路ID', 400);
        }
        // 最多一次删 200 条，防止误操作一次清空
        if (count($ids) > 200) {
            return jerr('一次最多删除 200 条', 400);
        }
        $n = 0;
        try {
            $n = (int)$this->model->whereIn('id', $ids)->delete();
        } catch (\Throwable $e) {
            return jerr('删除失败：' . $e->getMessage(), 500);
        }
        return jok('已删除 ' . $n . ' 条线路', ['deleted' => $n, 'ids' => $ids]);
    }


    /**
     * TG 频道批量导入（跳过已存在的频道与本次输入中的重复项）
     * POST: channels = 频道数组或原始文本（支持 export CHANNELS=a,b,c / 逗号 / 空白分隔，可带 @ / t.me 前缀）
     * 新增行默认：type=tg, status=1, pantype=0,2,3,4, count=5, weight=0, name=频道ID
     */
    public function tgImport()
    {
        //校验Access与RBAC
        $error = $this->access();
        if ($error) {
            return $error;
        }
        $raw = input('channels', '');
        if (!is_array($raw)) {
            $raw = (string)$raw;
            $raw = str_ireplace('export CHANNELS', ',', $raw);
            $raw = preg_replace('/[=\r\n\t]+/', ',', $raw);
            $raw = str_replace(['https://t.me/s/', 'https://t.me/', 't.me/s/', 't.me/', '@'], ',', $raw);
            $raw = preg_split('/[,,]+/u', $raw);
        }
        // 规范化频道 ID
        $list = [];
        $seen = [];
        foreach ($raw as $ch) {
            $ch = strtolower(trim((string)$ch));
            if ($ch === '') { continue; }
            if (!preg_match('/^[a-z0-9_]{3,64}$/', $ch)) { continue; }
            if (isset($seen[$ch])) { continue; }
            $seen[$ch] = 1;
            $list[] = $ch;
        }
        if (empty($list)) {
            return jerr('没有解析到有效频道 ID', 400);
        }
        // 已存在的直接跳过
        $existing = [];
        foreach ($this->model->where('type', 'tg')->column('LOWER(url)', 'id') as $u) {
            $existing[$u] = 1;
        }
        $now = time();
        $inserted = 0;
        $skipped = 0;
        foreach ($list as $ch) {
            if (isset($existing[$ch])) { $skipped++; continue; }
            $this->model->insertGetId([
                'name'        => $ch,
                'type'        => 'tg',
                'url'         => $ch,
                'status'      => 1,
                'pantype'     => '0,2,3,4',
                'count'       => 5,
                'weight'      => 0,
                'create_time' => $now,
                'update_time' => $now,
            ]);
            $existing[$ch] = 1;
            $inserted++;
        }
        return jok('导入完成', [
            'total'   => count($list),
            'inserted' => $inserted,
            'skipped'  => $skipped,
        ]);
    }

    /**
     * 置顶 / 取消置顶线路
     * 不改表结构：置顶 = weight + 1000000，取消 = weight - 1000000
     * 列表与前台线路都按 weight desc 排序，置顶项因此排在最前、被优先使用，
     * 同时同一组内其它线路的相对顺序保持不变，取消置顶可精确还原。
     */
    public function top()
    {
        //校验Access与RBAC
        $error = $this->access();
        if ($error) {
            return $error;
        }
        $id = input("id");
        if (!$id) {
            return jerr("ID参数必须填写", 400);
        }
        $item = $this->model->where("id", $id)->find();
        if (empty($item)) {
            return jerr("数据查询失败", 404);
        }
        $base = 1000000;
        $cur = (int)$item["weight"];
        if ($cur >= $base) {
            $newWeight = $cur - $base;
            $isTop = 0;
        } else {
            $newWeight = $cur + $base;
            $isTop = 1;
        }
        $this->model->where("id", $id)->update([
            "weight" => $newWeight,
            "update_time" => time(),
        ]);
        return jok($isTop ? "已置顶" : "已取消置顶", [
            "id" => (int)$id,
            "weight" => $newWeight,
            "is_top" => $isTop,
        ]);
    }

    /**
     * 禁用接口基类 子类自动继承 如有特殊需求 可重写到子类 请勿修改父类方法
     *
     * @return void
     */
    public function disable()
    {
        //校验Access与RBAC
        $error = $this->access();
        if ($error) {
            return $error;
        }
        $id = input("id");
        if (!$id) {
            return jerr("ID参数必须填写", 400);
        }

        
        $d = [
            "status" => 0,
            "update_time" => time(),
        ];

        if (isInteger($id)) {
            //根据主键获取一行数据
            $item = $this->model->where("id", $id)->field($this->selectDetail)->find();
            if (empty($item)) {
                return jerr("数据查询失败", 404);
            }
            //单个操作
            $map = ["id" => $id];
            $this->model->where($map)->update($d);
        } else {
            //批量操作
            $list = explode(',', $id);
            $this->model->where("id", 'in', $list)->update($d);
        }
        return jok("禁用成功");
    }


    /**
     * 启用接口基类 子类自动继承 如有特殊需求 可重写到子类 请勿修改父类方法
     *
     * @return void
     */
    public function enable()
    {
        //校验Access与RBAC
        $error = $this->access();
        if ($error) {
            return $error;
        }
        $id = input("id");
        if (!$id) {
            return jerr("ID参数必须填写", 400);
        }

        $d = [
            "status" => 1,
            "update_time" => time(),
        ];

        if (isInteger($id)) {
            //根据主键获取一行数据
            $item = $this->model->where("id", $id)->field($this->selectDetail)->find();
            if (empty($item)) {
                return jerr("数据查询失败", 404);
            }
            //单个操作
            $map = ["id" => $id];
            $this->model->where($map)->update($d);
        } else {
            //批量操作
            $list = explode(',', $id);
            $this->model->where("id", 'in', $list)->update($d);
        }
        return jok("启用成功");
    }


    /**
     * 测试单条线路：真实请求一次接口，并把状态/耗时/检测时间写回线路
     */
    public function test()
    {
        $error = $this->access();
        if ($error) { return $error; }
        $id = (int)input('id', 0);
        if ($id <= 0) { return jerr('ID参数必须填写', 400); }
        $row = $this->model->where('id', $id)->find();
        if (empty($row)) { return jerr('线路不存在', 404); }
        $kw = trim((string)input('keyword', ''));
        if ($kw !== '') { $this->saveConf('xy_hc_keyword', $kw); }
        $res = app(\app\api\controller\Other::class)->testLineMulti($row->toArray(), $kw !== '' ? $kw : '仙逆', 12);
        $this->model->where('id', $id)->update([
            'health_status' => ($res['state'] ?? '') === 'ok' ? 'healthy' : ((($res['state'] ?? '') === 'nodata') ? 'nodata' : 'error'),
            'latency_ms'    => (int)$res['latency_ms'],
            'checked_at'    => time(),
            'health_msg'    => mb_substr((string)$res['message'], 0, 200),
        ]);
        $res['id'] = $id;
        $res['name'] = (string)($row['name'] ?? '');
        return jok($res['message'], $res);
    }

    /**
     * 测试全部线路（逐条测，单条超时 5 秒，避免后台请求超时）
     */
    public function testAll()
    {
        $error = $this->access();
        if ($error) { return $error; }
        $kw = trim((string)input('keyword', ''));
        if ($kw === '') {
            try {
                $kw = trim((string)\think\facade\Db::table('qf_conf')->where('conf_key', 'xy_hc_keyword')->value('conf_value'));
            } catch (\Throwable $e) { $kw = ''; }
        }
        if ($kw === '') { $kw = '仙逆'; }
        $this->saveConf('xy_hc_keyword', $kw);
        $q = $this->model->order('weight desc,id asc');
        $ftype = trim((string)input('type', ''));
        if ($ftype !== '' && $ftype !== 'all') { $q = $q->where('type', $ftype); }
        $list = $q->select()->toArray();
        $other = app(\app\api\controller\Other::class);
        $out = [];
        $okN = 0;
        foreach ($list as $row) {
            $res = $other->testLineMulti($row, $kw, 5);
            $this->model->where('id', $row['id'])->update([
                'health_status' => ($res['state'] ?? '') === 'ok' ? 'healthy' : ((($res['state'] ?? '') === 'nodata') ? 'nodata' : 'error'),
                'latency_ms'    => (int)$res['latency_ms'],
                'checked_at'    => time(),
                'health_msg'    => mb_substr((string)$res['message'], 0, 200),
            ]);
            if ($res['ok']) { $okN++; }
            $res['id'] = $row['id'];
            $res['name'] = (string)$row['name'];
            $out[] = $res;
        }
        return jok('测试完成：' . $okN . '/' . count($list) . ' 条线路有数据', $out);
    }

    /**
     * 复制一条线路（副本默认停用）
     */
    public function copy()
    {
        $error = $this->access();
        if ($error) { return $error; }
        $id = (int)input('id', 0);
        if ($id <= 0) { return jerr('ID参数必须填写', 400); }
        $row = $this->model->where('id', $id)->find();
        if (empty($row)) { return jerr('线路不存在', 404); }
        $data = $row->toArray();
        unset($data['id']);
        $data['name'] = mb_substr((string)$data['name'] . '（副本）', 0, 100);
        $data['status'] = 0;
        $data['health_status'] = 'unknown';
        $data['latency_ms'] = 0;
        $data['checked_at'] = 0;
        $data['health_msg'] = '';
        $data['create_time'] = time();
        $data['update_time'] = time();
        $this->model->insert($data);
        return jok('复制成功，副本已停用');
    }

    /**
     * 已安装的站点插件列表（扫描 app/api/plugin）
     */
    public function plugins()
    {
        $error = $this->access();
        if ($error) { return $error; }
        try {
            $meta = \app\api\plugin\Manager::meta();
        } catch (\Throwable $e) {
            return jerr('插件目录读取失败：' . $e->getMessage(), 500);
        }
        $used = [];
        foreach ($this->model->where('type', 'ps')->select()->toArray() as $r) {
            $k = strtolower(trim(explode('|', (string)$r['url'])[0]));
            if ($k !== '') { $used[$k] = 1; }
        }
        foreach ($meta as $i => $m) {
            $meta[$i]['installed'] = isset($used[$m['key']]);
        }
        return jok('获取成功', $meta);
    }

    /**
     * 一键导入插件：给未导入的插件各建一条 ps 线路（默认停用）
     */
    public function pluginImport()
    {
        $error = $this->access();
        if ($error) { return $error; }
        // 名单解析：支持 "export ENABLED_PLUGINS=a,b,c"、逗号 / 空格 / 换行 / 分号分隔
        $raw = (string)input('keys', '');
        $raw = preg_replace('/^.*?ENABLED_PLUGINS\s*=/i', '', $raw);
        $want = array_values(array_unique(array_filter(array_map(function ($v) {
            return strtolower(trim($v, " \t\r\n\"'`"));
        }, preg_split('/[\s,;]+/', $raw)))));
        $status = (int)input('status', 0);
        try {
            $meta = \app\api\plugin\Manager::meta();
        } catch (\Throwable $e) {
            return jerr('插件目录读取失败：' . $e->getMessage(), 500);
        }
        $used = [];
        foreach ($this->model->where('type', 'ps')->select()->toArray() as $r) {
            $k = strtolower(trim(explode('|', (string)$r['url'])[0]));
            if ($k !== '') { $used[$k] = 1; }
        }
        $n = 0; $ok = 0; $stub = 0; $skip = 0;
        foreach ($meta as $m) {
            $k = strtolower((string)$m['key']);
            if (!empty($want) && !in_array($k, $want, true)) { continue; }
            if (isset($used[$k])) { $skip++; continue; }
            $avail = !empty($m['available']);
            $data = [
                'name'         => mb_substr('插件 · ' . $m['title'], 0, 100),
                'type'         => 'ps',
                'url'          => $k,
                'method'       => 'GET',
                'fixed_params' => '',
                'headers'      => '',
                'field_map'    => '',
                'status'       => $status,
                'weight'       => 0,
                'pantype'      => '0,2,3,4',
                'count'        => 10,
                'html_item'    => '',
                'html_title'   => '',
                'html_url'     => '',
                'html_type'    => 0,
                'html_url2'    => '',
                'health_status' => $avail ? 'unknown' : 'error',
                'latency_ms'   => 0,
                'checked_at'   => 0,
                'health_msg'   => $avail ? '' : '插件未实现（仅登记，搜索时跳过）',
                'create_time'  => time(),
                'update_time'  => time(),
            ];
            $this->model->insert($data);
            $n++;
            if ($avail) { $ok++; } else { $stub++; }
        }
        $miss = [];
        if (!empty($want)) {
            $known = [];
            foreach ($meta as $m) { $known[strtolower((string)$m['key'])] = 1; }
            foreach ($want as $w) {
                if ($w !== '' && !isset($known[$w])) { $miss[] = $w; }
            }
        }
        $msg = '新增 ' . $n . ' 条（已实现 ' . $ok . '，仅登记 ' . $stub . '），跳过已存在 ' . $skip . ' 条';
        if (!empty($miss)) {
            $msg .= '；清单里没有：' . implode(',', array_slice($miss, 0, 20));
        }
        return jok($msg);
    }

    // ------------------------------------------------------------- 文档镜像（在线文档插件）

    /** 文档镜像目录（DocPlugin 读取的本地正文缓存） */
    private function docMirrorDir()
    {
        $dir = dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'runtime' . DIRECTORY_SEPARATOR . 'docmirror';
        if (!is_dir($dir)) { @mkdir($dir, 0755, true); }
        return $dir;
    }

    /** 校验镜像键：只允许字母数字下划线短横线（防路径穿越） */
    private function docMirrorKey($key)
    {
        $key = trim((string)$key);
        return preg_match('/^[A-Za-z0-9_-]{1,40}$/', $key) ? $key : '';
    }

    /**
     * 保存在线文档镜像正文
     * POST: text=正文内容, key=已有镜像键（留空则新建）
     * 返回 data.key / data.chars / data.url（线路地址写成 doc|mirror:key）
     */
    public function docMirrorSave()
    {
        $error = $this->access();
        if ($error) { return $error; }
        $text = (string)input('text', '');
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $text = trim($text);
        if ($text === '') { return jerr('文档正文不能为空', 400); }
        $chars = mb_strlen($text, 'UTF-8');
        $key = $this->docMirrorKey(input('key', ''));
        if ($key === '') { $key = 'm' . date('ymd') . bin2hex(random_bytes(4)); }
        $file = $this->docMirrorDir() . DIRECTORY_SEPARATOR . $key . '.txt';
        if (@file_put_contents($file, $text, LOCK_EX) === false) {
            return jerr('写入失败，请检查 runtime 目录权限', 500);
        }
        return jok('文档镜像已保存', ['key' => $key, 'chars' => $chars, 'size' => (int)@filesize($file), 'file' => $key . '.txt', 'url' => 'doc|mirror:' . $key]);
    }

    /**
     * 读取在线文档镜像正文
     * POST: key=镜像键
     */
    public function docMirrorGet()
    {
        $error = $this->access();
        if ($error) { return $error; }
        $key = $this->docMirrorKey(input('key', ''));
        if ($key === '') { return jerr('镜像键无效', 400); }
        $file = $this->docMirrorDir() . DIRECTORY_SEPARATOR . $key . '.txt';
        if (!is_file($file)) { return jerr('镜像不存在', 404); }
        $text = (string)@file_get_contents($file);
        return jok('ok', ['key' => $key, 'text' => $text, 'chars' => mb_strlen($text, 'UTF-8'), 'size' => (int)@filesize($file), 'file' => $key . '.txt']);
    }

    /**
     * 清理没被任何线路引用的文档镜像文件（弹窗关闭且没点保存时，把刚上传的文件删掉）
     */
    public function docMirrorCleanup()
    {
        $error = $this->access();
        if ($error) { return $error; }
        $dir = $this->docMirrorDir();
        $used = [];
        try {
            $urls = \think\facade\Db::table('qf_api_list')->where('url', 'like', '%mirror:%')->column('url');
            foreach ((array)$urls as $u) {
                if (preg_match_all('/mirror:([A-Za-z0-9_-]+)/', (string)$u, $m)) {
                    foreach ($m[1] as $k) { $used[strtolower($k)] = 1; }
                }
            }
        } catch (\Throwable $e) {
            return jerr('查询线路引用失败：' . $e->getMessage(), 500);
        }
        $deleted = [];
        foreach ((array)glob($dir . DIRECTORY_SEPARATOR . '*.txt') as $f) {
            $k = strtolower(basename($f, '.txt'));
            if ($k === '' || isset($used[$k])) { continue; }
            if (@unlink($f)) { $deleted[] = $k; }
        }
        return jok('ok', ['deleted' => $deleted]);
    }

    /** 上传文件内容 → 纯文本：编码自适应（UTF-8 / UTF-16 / GB18030）+ HTML 去标签（保留 <a href> 链接） */
    private function docMirrorToText($raw)
    {
        $raw = (string)$raw;
        if ($raw === '') { return ''; }
        if (substr($raw, 0, 2) === "\xFF\xFE") {
            $raw = (string)@mb_convert_encoding(substr($raw, 2), 'UTF-8', 'UTF-16LE');
        } elseif (substr($raw, 0, 2) === "\xFE\xFF") {
            $raw = (string)@mb_convert_encoding(substr($raw, 2), 'UTF-8', 'UTF-16BE');
        } elseif (substr($raw, 0, 3) === "\xEF\xBB\xBF") {
            $raw = substr($raw, 3);
        }
        if (!mb_check_encoding($raw, 'UTF-8')) {
            $cs = 'GB18030';
            if (preg_match('/charset\s*=\s*["\']?([\w-]+)/i', substr($raw, 0, 3000), $m)) {
                $cs = strtoupper($m[1]);
                if (in_array($cs, ['GBK', 'GB2312'], true)) { $cs = 'GB18030'; }
            }
            $conv = @mb_convert_encoding($raw, 'UTF-8', $cs);
            if (is_string($conv) && $conv !== '') { $raw = $conv; }
        }
        if (preg_match('#<html|<body|<div|<p[ >]|<br\s*/?>#i', $raw)) {
            $raw = preg_replace('#<script[^>]*>.*?</script>#is', ' ', $raw);
            $raw = preg_replace('#<style[^>]*>.*?</style>#is', ' ', $raw);
            // <a href="网盘链接">文字</a> → 「文字 链接」，否则链接会丢
            $raw = preg_replace('#<a\b[^>]*href\s*=\s*["\']([^"\']+)["\'][^>]*>(.*?)</a>#is', '$2 $1 ', $raw);
            $raw = preg_replace('#</t[dh]\s*>#i', ' ', $raw);
            $raw = preg_replace('#<(br|/p|/div|/li|/tr|/h[1-6])\s*/?>#i', "\n", $raw);
            $raw = preg_replace('#<(p|li|tr|div|h[1-6])\b[^>]*>#i', "\n", $raw);
            $raw = preg_replace('#<[^>]+>#', ' ', $raw);
            $raw = html_entity_decode($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }
        $raw = $this->docMirrorCleanFieldCodes($raw);
        $raw = str_replace(["\r\n", "\r"], "\n", $raw);
        $raw = str_replace("\xC2\xA0", ' ', $raw);
        $raw = preg_replace('/[ \t\x{3000}]+/u', ' ', $raw);
        $raw = preg_replace('/\n{3,}/u', "\n\n", $raw);
        return trim($raw);
    }

    /** 清理 Word/WPS 域代码残留：HYPERLINK "url" 显示文字 → 显示文字；PAGEREF/REF 等域指令直接删掉 */
    private function docMirrorCleanFieldCodes($text)
    {
        $text = (string)$text;
        if ($text === '') { return $text; }
        if (stripos($text, 'HYPERLINK') !== false) {
            $text = preg_replace('/\bHYPERLINK\s+"[^"]*"(?:\s+\\\\[a-z]\s+(?:"[^"]*"|\S+))*\s*/i', ' ', $text);
        }
        $text = preg_replace('/\b(?:PAGEREF|MERGEFIELD|STYLEREF|NOTEREF|AUTOTEXT|INCLUDEPICTURE|TOC|REF|SEQ)\s+(?:"[^"]*"|\S+)(?:\s+\S+)?/i', ' ', $text);
        $text = preg_replace('/[\x13\x14\x15]/', ' ', $text);
        $text = preg_replace('/[ \t]+([\r\n])/', '$1', $text);
        $text = preg_replace('/[ \t]{2,}/', ' ', $text);
        return $text;
    }

    /**
     * 在线文档插件「名称 + 链接」预览：复用 DocPlugin 的解析规则，取最前面 N 条
     */
    private function docMirrorPreviewRows($text, $limit = 3)
    {
        try {
            if (!class_exists('\\app\\api\\plugin\\DocPlugin')) {
                $base = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'api' . DIRECTORY_SEPARATOR . 'plugin' . DIRECTORY_SEPARATOR;
                if (!class_exists('\\app\\api\\plugin\\BasePlugin') && is_file($base . 'BasePlugin.php')) {
                    require_once $base . 'BasePlugin.php';
                }
                if (is_file($base . 'DocPlugin.php')) {
                    require_once $base . 'DocPlugin.php';
                }
            }
            if (!class_exists('\\app\\api\\plugin\\DocPlugin')) {
                return [];
            }
            $plugin = new \app\api\plugin\DocPlugin();
            $rows = $plugin->previewRows((string)$text, $limit);
            $out = [];
            foreach ((array)$rows as $r) {
                if (!empty($r['title']) && !empty($r['url'])) {
                    $out[] = ['title' => (string)$r['title'], 'url' => (string)$r['url'], 'count' => isset($r['count']) ? (int)$r['count'] : 1];
                }
            }
            return $out;
        } catch (\Throwable $e) {
            return [];
        }
    }

    /** word/document.xml → 纯文本（段落换行；超链接把目标地址补在文字后面） */
    private function docMirrorDocxText($raw)
    {
        if (!class_exists('ZipArchive')) { return ''; }
        $tmp = tempnam(sys_get_temp_dir(), 'xydocx_');
        if ($tmp === false) { return ''; }
        @file_put_contents($tmp, $raw);
        $xml = '';
        $rels = '';
        $zip = new \ZipArchive();
        if ($zip->open($tmp) === true) {
            $a = $zip->getFromName('word/document.xml');
            $b = $zip->getFromName('word/_rels/document.xml.rels');
            if (is_string($a)) { $xml = $a; }
            if (is_string($b)) { $rels = $b; }
            $zip->close();
        }
        @unlink($tmp);
        if ($xml === '') { return ''; }

        // 超链接关系 rId → 目标地址
        $map = [];
        if ($rels !== '' && preg_match_all('#<Relationship\b[^>]*>#i', $rels, $rm)) {
            foreach ($rm[0] as $tag) {
                if (preg_match('#\bType="[^"]*hyperlink"#i', $tag)
                    && preg_match('#\bId="([^"]+)"#i', $tag, $ia)
                    && preg_match('#\bTarget="([^"]+)"#i', $tag, $ib)) {
                    $map[$ia[1]] = html_entity_decode($ib[1], ENT_QUOTES | ENT_XML1, 'UTF-8');
                }
            }
        }
        if (!empty($map)) {
            $xml = preg_replace_callback('#<w:hyperlink\b[^>]*\br:id="([^"]+)"[^>]*>(.*?)</w:hyperlink>#is', function ($m) use ($map) {
                $inner = html_entity_decode(preg_replace('#<[^>]+>#', '', $m[2]), ENT_QUOTES | ENT_XML1, 'UTF-8');
                $t = isset($map[$m[1]]) ? $map[$m[1]] : '';
                if ($t !== '' && mb_strpos($inner, $t) === false) {
                    return $inner . ' ' . $t . ' ';
                }
                return $inner . ' ';
            }, $xml);
        }
        // 域指令（HYPERLINK 超链接在 docx 里是 <w:instrText>HYPERLINK "url"</w:instrText>），整段丢掉，只留显示文字
        $xml = preg_replace('#<w:instrText\b[^>]*>.*?</w:instrText>#is', '', $xml);
        $xml = preg_replace('#<w:delText\b[^>]*>.*?</w:delText>#is', '', $xml);
        $xml = preg_replace('#<w:tab\b[^>]*/>#i', ' ', $xml);
        $xml = preg_replace('#<w:br\b[^>]*/>#i', "\n", $xml);
        $xml = preg_replace('#</w:p>#i', "\n", $xml);
        $xml = preg_replace('#</w:tc>#i', ' ', $xml);
        $xml = preg_replace('#</w:tr>#i', "\n", $xml);
        $xml = preg_replace('#<[^>]+>#', '', $xml);
        $text = html_entity_decode((string)$xml, ENT_QUOTES | ENT_XML1, 'UTF-8');
        $text = $this->docMirrorCleanFieldCodes($text);
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $text = preg_replace('/[ \t\x{3000}]+/u', ' ', $text);
        $text = preg_replace('/ *\n */u', "\n", $text);
        $text = preg_replace('/\n+/u', "\n", $text);
        return trim((string)$text);
    }

    /** 判断一段疑似文本不像二进制乱码：含 http，或常见汉字占比够高（≥30%） */
    private function docMirrorLooksText($seg, $common)
    {
        $seg = (string)$seg;
        if (stripos($seg, 'http') !== false || strpos($seg, '://') !== false) { return true; }
        $len = mb_strlen($seg, 'UTF-8');
        if ($len <= 0) { return false; }
        $hit = 0;
        $cjk = 0;
        foreach (preg_split('//u', $seg, -1, PREG_SPLIT_NO_EMPTY) as $ch) {
            if (preg_match('/[\x{4e00}-\x{9fff}]/u', $ch)) {
                $cjk++;
                if (mb_strpos($common, $ch) !== false) { $hit++; }
            }
        }
        if ($cjk === 0) { return true; } // 纯英文/数字片段
        return ($hit / $cjk) >= 0.3;
    }

    /** 老版 Word .doc（二进制 OLE）纯文本抽取：启发式扫描 UTF-16LE / GBK 文本片段（尽力而为） */
    private function docMirrorDocText($raw)
    {
        $found = [];
        $common = '的一是不了人我在有这中大为上个国到说们你地出道也时年得就那要下以生会自着去之过家学对可她里后小么心多天而能好都然没日于起还发成事只作当想看文无开手十用主行方又如前所本见经头面公同三已老从动两长知民样现分将外但身些与高意进把法此实回二理美点月明其种声全工己话儿者向情部正名定女问力机给等几很业最间新什打便位因重被走电四第门相次东海口使教西再平真听世气信北少关并内加化由却代军产入先山五太水万市眼体别处总才场师书比住员九笑性通目华报立马命张活难神数件安表原车白应路期叫死常提感金何更反合放做系计或司利受光王果亲界及今京务制解各任至清物象记边共风战干接它许八特觉望直服毛林题建南度统色字请交爱让认算论百吃义科怎元社术结六功指思非流每青管夫连远资队跟带花快条院变联言权往展该领传近留红治决周保达办运武半候七必城父强步完革深区即求品士转量空甚众技轻程告江语英基派满式李息写呢识极令黄德收脸钱倒未持取设始版双历越史商千片容研像找友孩站广改议形委早房音火际则首单据导影失拿网香似斯专石若兵弟谁校读飞观争究包组造落视济喜离虽坏兴切团狂飙悍嬛甄庆余雪刀楼莲思娇媚宠妃宫锁玉梨泰院剧集更新完季全高清蓝光中字版链接地址提取码密码夸克百度迅雷阿里云盘资源下载在线观看免费拍案惊奇';
        // 1) UTF-16LE 文本片段（Word 97-2003 的中文正文多数是 UTF-16LE）
        $u = @mb_convert_encoding($raw, 'UTF-8', 'UTF-16LE');
        if (is_string($u) && $u !== '' && preg_match_all('/[\x{4E00}-\x{9FFF}\x{3000}-\x{303F}\x{FF00}-\x{FFEF}A-Za-z0-9\x{0020}-\x{007E}\r\n\t]{4,}/u', $u, $m, PREG_OFFSET_CAPTURE)) {
            foreach ($m[0] as $hit) {
                $seg = trim((string)preg_replace('/[ \t]+/u', ' ', $hit[0]));
                if ($seg === '' || mb_strlen($seg) < 3) { continue; }
                $hasUrl = stripos($seg, 'http') !== false;
                if (!$hasUrl && !preg_match('/[\x{4e00}-\x{9fff}]/u', $seg)) { continue; }
                if (!$hasUrl && !$this->docMirrorLooksText($seg, $common)) { continue; }
                $pos = mb_strlen(substr($u, 0, $hit[1]), 'UTF-8') * 2;
                $found[$pos][] = $seg;
            }
        }
        // 2) 单字节 / GBK 文本片段（只保留含 http 或网盘/链接关键词的，过滤二进制噪声）
        if (preg_match_all('/[\x20-\x7E\x80-\xFE]{6,}/', $raw, $m2, PREG_OFFSET_CAPTURE)) {
            foreach ($m2[0] as $hit) {
                $conv = @mb_convert_encoding($hit[0], 'UTF-8', 'GB18030');
                if (!is_string($conv) || $conv === '') { continue; }
                $conv = trim((string)preg_replace('/[ \t\x{3000}]+/u', ' ', $conv));
                if (mb_strlen($conv) < 3) { continue; }
                $hasUrl = (bool)preg_match('#https?://#i', $conv);
                if (!$hasUrl && !preg_match('/链接|地址|提取码|密码|夸克|百度|迅雷|阿里|网盘|剧|集|更新/u', $conv)) { continue; }
                if (!$hasUrl && !preg_match('/[\x{4e00}-\x{9fff}]/u', $conv)) { continue; }
                if (!$hasUrl && !$this->docMirrorLooksText($conv, $common)) { continue; }
                $found[$hit[1]][] = $conv;
            }
        }
        if (empty($found)) { return ''; }
        ksort($found);
        $lines = [];
        foreach ($found as $segs) {
            foreach ($segs as $seg) {
                foreach (preg_split('/[\r\n]+/', $seg) as $l) {
                    $l = trim($l);
                    if ($l !== '' && !in_array($l, $lines, true)) { $lines[] = $l; }
                }
            }
        }
        return $this->docMirrorCleanFieldCodes(trim(implode("\n", $lines)));
    }

    /**
     * 直接上传本地文件，保存为在线文档镜像（不用把正文贴进文本框）
     * POST multipart: file=文件（.txt/.md/.html）, key=已有镜像键（留空则新建，传了则覆盖）
     * 返回 data.key / data.chars / data.url / data.name / data.truncated
     */
    /**
     * 直接上传本地文件，保存为在线文档镜像（不用把正文贴进文本框）
     * POST multipart: file=文件（.txt/.md/.html/.htm/.doc/.docx）, key=已有镜像键（留空则新建，传了则覆盖）
     * 返回 data.key / data.chars / data.url / data.name / data.truncated / data.preview（前 3 条「名称 + 链接」）
     */
    public function docMirrorUpload()
    {
        $error = $this->access();
        if ($error) { return $error; }
        if (empty($_FILES['file']) || !isset($_FILES['file']['tmp_name']) || !is_uploaded_file($_FILES['file']['tmp_name'])) {
            return jerr('没有收到文件（文件可能超过服务器上传限制）', 400);
        }
        $f = $_FILES['file'];
        if ((int)($f['error'] ?? 0) !== 0) {
            return jerr('上传失败（错误码 ' . (int)$f['error'] . '）', 400);
        }
        $name = (string)($f['name'] ?? '');
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $isOffice = in_array($ext, ['doc', 'docx'], true);
        $limitMb = 20;
        $size = (int)@filesize($f['tmp_name']);
        if ($size <= 0) { return jerr('文件是空的', 400); }
        if ($size > $limitMb * 1024 * 1024) { return jerr('文件超过 ' . $limitMb . 'MB，请只保留需要的部分再上传', 400); }
        $raw = (string)@file_get_contents($f['tmp_name']);
        // 按文件头判断真实类型：docx=zip(PK)，老版 doc=OLE 二进制
        $magic = substr($raw, 0, 4);
        if ($magic === "PK\x03\x04") {
            $text = $this->docMirrorDocxText($raw);
        } elseif ($magic === "\xD0\xCF\x11\xE0") {
            $text = $this->docMirrorDocText($raw);
        } else {
            $text = $this->docMirrorToText($raw);
        }
        if ($text === '') {
            $isWord = $isOffice || $magic === "PK\x03\x04" || $magic === "\xD0\xCF\x11\xE0";
            return jerr($isWord ? '没从 Word 文件里读到文字（可能是扫描件/加密文档，建议另存为 .docx 或 .txt 再上传）' : '没从文件里读到文字内容', 400);
        }
        $truncated = false; // 不再截断：全文保存
        $key = $this->docMirrorKey(input('key', ''));
        if ($key === '') { $key = 'm' . date('ymd') . bin2hex(random_bytes(4)); }
        $file = $this->docMirrorDir() . DIRECTORY_SEPARATOR . $key . '.txt';
        if (@file_put_contents($file, $text, LOCK_EX) === false) {
            return jerr('写入失败，请检查 runtime 目录权限', 500);
        }
        return jok('已上传并保存为文档镜像', [
            'key'       => $key,
            'chars'     => mb_strlen($text, 'UTF-8'),
            'size'      => strlen($text),
            'file'      => $key . '.txt',
            'src_size'  => $size,
            'url'       => 'doc|mirror:' . $key,
            'name'      => $name,
            'truncated' => $truncated,
            'preview'   => $this->docMirrorPreviewRows($text, 3),
        ]);
    }

    /**
     * 往文档镜像末尾追加手动输入的内容（后台「新增到文档」）
     * POST: text=要追加的文字, key=已有镜像键（留空则新建镜像）
     * 返回 data.key / data.chars(总字数) / data.added(本次新增字数) / data.url / data.truncated / data.preview
     */
    public function docMirrorAppend()
    {
        $error = $this->access();
        if ($error) { return $error; }
        $text = (string)input('text', '');
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $text = trim($text);
        if ($text === '') { return jerr('请输入要新增的内容', 400); }
        $added = mb_strlen($text, 'UTF-8');
        $key = $this->docMirrorKey(input('key', ''));
        if ($key === '') { $key = 'm' . date('ymd') . bin2hex(random_bytes(4)); }
        $file = $this->docMirrorDir() . DIRECTORY_SEPARATOR . $key . '.txt';
        $old = is_file($file) ? (string)@file_get_contents($file) : '';
        $old = rtrim($old, "\n");
        $new = ($old === '' ? '' : $old . "\n") . $text . "\n";
        $truncated = false; // 不再截断：全文保存
        if (@file_put_contents($file, $new, LOCK_EX) === false) {
            return jerr('写入失败，请检查 runtime 目录权限', 500);
        }
        return jok($old === '' ? '新镜像已创建' : '已新增到文档末尾', [
            'key'       => $key,
            'chars'     => mb_strlen($new, 'UTF-8'),
            'size'      => strlen($new),
            'file'      => $key . '.txt',
            'added'     => $added,
            'url'       => 'doc|mirror:' . $key,
            'truncated' => $truncated,
            'preview'   => $this->docMirrorPreviewRows($new, 3),
        ]);
    }

    /**
     * 读取文档镜像概况：字数 + 预览前 3 条「名称 + 链接」
     * POST: key=镜像键
     */
    public function docMirrorPreview()
    {
        $error = $this->access();
        if ($error) { return $error; }
        $key = $this->docMirrorKey(input('key', ''));
        if ($key === '') { return jerr('镜像键无效', 400); }
        $file = $this->docMirrorDir() . DIRECTORY_SEPARATOR . $key . '.txt';
        if (!is_file($file)) { return jerr('镜像不存在', 404); }
        $text = (string)@file_get_contents($file);
        return jok('ok', [
            'key'     => $key,
            'file'    => $key . '.txt',
            'chars'   => mb_strlen($text, 'UTF-8'),
            'size'    => (int)@filesize($file),
            'preview' => $this->docMirrorPreviewRows($text, 3),
        ]);
    }

    // 网盘类型多选：统一为逗号分隔的数字串（去重、排序）
    private function normalizePantype($val)
    {
        $arr = array_filter(array_map('trim', explode(',', (string)$val)), function ($v) { return $v !== '' && ctype_digit($v) && in_array((int)$v, [0, 2, 3, 4], true); });
        $arr = array_values(array_unique(array_map('intval', $arr)));
        sort($arr);
        return empty($arr) ? '0' : implode(',', $arr);
    }

    /**
     * 调度参数：读取（API / 插件扩展 / Telegram 三组）
     */
    public function scheduleGet()
    {
        $error = $this->access();
        if ($error) { return $error; }
        $defs = [
            'api_proxy' => '', 'api_timeout' => '12', 'api_threads' => '8',
            'plugin_proxy' => '', 'plugin_timeout' => '10', 'plugin_threads' => '6',
            'tg_enable' => '1', 'tg_proxy' => '', 'tg_timeout' => '10', 'tg_threads' => '4',
            'search_master_on' => '1',
        ];
        $rows = [];
        try {
            $rows = \think\facade\Db::table('qf_conf')->whereIn('conf_key', array_keys($defs))->column('conf_value', 'conf_key');
        } catch (\Throwable $e) { $rows = []; }
        $out = [];
        foreach ($defs as $k => $d) {
            $v = isset($rows[$k]) ? trim((string)$rows[$k]) : '';
            if ($v === '' && $d !== '') { $v = $d; }
            $out[$k] = $v === '' ? '' : (in_array($k, ['api_proxy', 'plugin_proxy', 'tg_proxy'], true) ? $v : (int)$v);
        }
        return jok('获取成功', $out);
    }

    /**
     * 调度参数：保存（三组一起保存）
     */
    public function scheduleSave()
    {
        $error = $this->access();
        if ($error) { return $error; }
        $ranges = [
            'api_timeout' => [2, 120], 'api_threads' => [1, 64],
            'plugin_timeout' => [2, 120], 'plugin_threads' => [1, 64],
            'tg_enable' => [0, 1], 'tg_timeout' => [2, 120], 'tg_threads' => [1, 64],
            'search_master_on' => [0, 1],
        ];
        $proxies = ['api_proxy', 'plugin_proxy', 'tg_proxy'];
        foreach ($ranges as $k => $rg) {
            $v = (int)input($k, $rg[0]);
            if ($v < $rg[0]) { $v = $rg[0]; }
            if ($v > $rg[1]) { $v = $rg[1]; }
            $this->saveConf($k, (string)$v);
        }
        foreach ($proxies as $k) {
            $this->saveConf($k, trim((string)input($k, '')));
        }
        return jok('调度参数已保存');
    }

    /**
     * 读取检测关键词（保存在 qf_conf，供后台检测与自动复检共用）
     */
    public function getKw()
    {
        $error = $this->access();
        if ($error) { return $error; }
        $kw = '';
        try {
            $kw = trim((string)\think\facade\Db::table('qf_conf')->where('conf_key', 'xy_hc_keyword')->value('conf_value'));
        } catch (\Throwable $e) { $kw = ''; }
        return jok('ok', ['keyword' => $kw !== '' ? $kw : '仙逆']);
    }

    /** 读取接口配置分类顺序（api / html / tg） */
    public function getTabOrder()
    {
        $error = $this->access();
        if ($error) { return $error; }
        $v = '';
        try {
            $v = trim((string)\think\facade\Db::table('qf_conf')->where('conf_key', 'xy_source_tab_order')->value('conf_value'));
        } catch (\Throwable $e) { $v = ''; }
        $out = [];
        foreach (explode(',', $v) as $tk) {
            $tk = trim($tk);
            if (in_array($tk, ['api', 'html', 'tg'], true) && !in_array($tk, $out, true)) { $out[] = $tk; }
        }
        foreach (['tg', 'api', 'html'] as $tk) {
            if (!in_array($tk, $out, true)) { $out[] = $tk; }
        }
        return jok('ok', ['order' => $out]);
    }

    /** 保存接口配置分类顺序（前台搜索也按这个顺序执行） */
    public function saveTabOrder()
    {
        $error = $this->access();
        if ($error) { return $error; }
        $raw = input('order', '');
        $arr = is_array($raw) ? $raw : explode(',', (string)$raw);
        $out = [];
        foreach ($arr as $tk) {
            $tk = trim((string)$tk);
            if (in_array($tk, ['api', 'html', 'tg'], true) && !in_array($tk, $out, true)) { $out[] = $tk; }
        }
        if (empty($out)) { return jerr('顺序不能为空', 400); }
        foreach (['tg', 'api', 'html'] as $tk) {
            if (!in_array($tk, $out, true)) { $out[] = $tk; }
        }
        $this->saveConf('xy_source_tab_order', implode(',', $out));
        return jok('分类顺序已保存', ['order' => $out]);
    }

    /**
     * 保存检测关键词
     */
    public function saveKw()
    {
        $error = $this->access();
        if ($error) { return $error; }
        $kw = trim((string)input('keyword', ''));
        if ($kw === '') { return jerr('关键词不能为空', 400); }
        if (mb_strlen($kw, 'UTF-8') > 100) { $kw = mb_substr($kw, 0, 100, 'UTF-8'); }
        $this->saveConf('xy_hc_keyword', $kw);
        return jok('已保存：' . $kw, ['keyword' => $kw]);
    }

    private function saveConf($k, $v)
    {
        $row = \think\facade\Db::table('qf_conf')->where('conf_key', $k)->find();
        if ($row) {
            \think\facade\Db::table('qf_conf')->where('conf_key', $k)->update(['conf_value' => (string)$v, 'conf_updatetime' => time()]);
        } else {
            \think\facade\Db::table('qf_conf')->insert([
                'conf_key' => $k, 'conf_value' => (string)$v, 'conf_status' => 0, 'conf_sort' => 0,
                'conf_content' => '', 'conf_type' => 1, 'conf_createtime' => time(), 'conf_updatetime' => time(),
            ]);
        }
    }

    /**
     * 批量修改线路的调度字段：启用状态 / 取数 / 排序 / 网盘类型
     */
    public function batchUpdate()
    {
        $error = $this->access();
        if ($error) { return $error; }
        $items = input('items/a', []);
        if (!is_array($items) || empty($items)) {
            return jerr('没有需要保存的线路', 400);
        }
        $n = 0;
        foreach ($items as $it) {
            $id = (int)($it['id'] ?? 0);
            if ($id <= 0) { continue; }
            $data = [];
            if (isset($it['status'])) { $data['status'] = ((int)$it['status']) ? 1 : 0; }
            if (isset($it['weight'])) { $data['weight'] = max(0, (int)$it['weight']); }
            if (isset($it['count'])) { $data['count'] = max(0, (int)$it['count']); }
            if (isset($it['pantype'])) { $data['pantype'] = $this->normalizePantype($it['pantype']); }
            if (empty($data)) { continue; }
            $data['update_time'] = time();
            $this->model->where('id', $id)->update($data);
            $n++;
        }
        return jok('已保存 ' . $n . ' 条线路');
    }
}


