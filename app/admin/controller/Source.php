<?php

namespace app\admin\controller;

use think\App;
use think\facade\Filesystem;
use app\admin\QfShop;
use app\model\Source as SourceModel;
use app\model\SourceLog as SourceLogModel;
use quarkPlugin\QuarkPlugin;

class Source extends QfShop
{
    public function __construct(App $app)
    {
        parent::__construct($app);
        //查询列表时允许的字段
        $this->selectList = "*";
        //查询详情时允许的字段
        $this->selectDetail = "*";
        //筛选字段
        $this->searchFilter = [];
        $this->insertFields = [
            //允许添加的字段列表
            "source_category_id",
            "title",
            "description",
            "url",
            "status",
            "is_delete",
            "sort",
            "is_top",
            "vod_content",
            "remark",
            "is_type"
        ];
        $this->updateFields = [
            //允许更新的字段列表
            "source_category_id",
            "title",
            "description",
            "url",
            "status",
            "is_delete",
            "sort",
            "is_top",
            "vod_content",
            "remark",
            "is_type"
        ];
        $this->insertRequire = [
            //添加时必须填写的字段
            // "字段名称"=>"该字段不能为空"
            "title" => "资源名称必须填写",
            "url" => "资源地址必须填写",
        ];
        $this->updateRequire = [
            //修改时必须填写的字段
            // "字段名称"=>"该字段不能为空"
            "source_id" => "资源ID必须填写",
            "title" => "资源名称必须填写",
            "url" => "资源地址必须填写",
        ];
        $this->model = new SourceModel();
        $this->SourceLogModel = new SourceLogModel();
    }


    /**
     * 获取列表接口基类 子类自动继承 如有特殊需求 可重写到子类 请勿修改父类方法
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
        //从请求中获取筛选数据的数组
        $map = $this->getDataFilterFromRequest();
        $map[] = ['is_delete', '=', 0];
        $__cat = input('source_category_id');
        if (!empty($__cat)) {
            // 「全部」= 不筛选；「未分类」= 只看没有分类的资源
            $__allId = \think\facade\Db::name('source_category')->where('name', '全部')->value('source_category_id');
            $__noneId = \think\facade\Db::name('source_category')->where('name', '未分类')->value('source_category_id');
            if (!empty($__allId) && (int)$__cat === (int)$__allId) {
                // 全部：不加条件
            } elseif (!empty($__noneId) && (int)$__cat === (int)$__noneId) {
                $map[] = ['source_category_id', '=', 0];
            } else {
                $map[] = ['source_category_id', '=', $__cat];
            }
        }
        empty(input('keyword')) ?: $map[] = ['title|description', 'like', '%' . input('keyword') . '%'];
        if (!empty(input('start_time'))) {
            $map[] = ['create_time', '>=', strtotime(input('start_time'))];
        }
        if (!empty(input('end_time'))) {
            $map[] = ['create_time', '<=', strtotime(input('end_time')) + 86399];
        }
        // 年份筛选（与日期区间按「且」叠加）
        if (!empty(input('year'))) {
            $y = (int) input('year');
            if ($y > 1970) {
                $map[] = ['create_time', 'between', [strtotime($y . '-01-01'), strtotime($y . '-12-31 23:59:59')]];
            }
        }
        //从请求中获取排序方式
        $order = $this->getorderfromRequest();
        //设置Model中的 per_page
        $this->setGetListPerPage();
        //查询数据
        $dataList = $this->model->getListByPage($map, $order, $this->selectList)->toArray();
        // 年份选项：从现有记录自动提取、倒序
        $__yrows = \think\facade\Db::query("SELECT DISTINCT FROM_UNIXTIME(create_time,'%Y') AS y FROM qf_source WHERE is_delete = 0 AND create_time > 0 ORDER BY y DESC");
        $dataList['year_options'] = array_values(array_filter(array_column($__yrows, 'y')));
        return jok('数据获取成功', $dataList);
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
        //添加这行数据
        $data["update_time"] = time();
        $data["create_time"] = time();
        $typeInput = input('post.is_type', '');
        if ($typeInput === null || $typeInput === '' || !is_numeric($typeInput)) {
            $data["is_type"] = determineIsType($data["url"]);
        } else {
            $data["is_type"] = (int)$typeInput;
        }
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
        if (!$this->pk_value) {
            return jerr($this->pk . "参数必须填写", 400);
        }
        //根据主键获取一行数据
        $item = $this->getRowByPk();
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
        //修改链接后清空旧的 links 缓存，让前台按新的 url 重新解析展示
        if (array_key_exists('url', $data) && (string)$data['url'] !== (string)($item['url'] ?? '')) {
            $data['links'] = '';
            $data['is_pure'] = (preg_match_all('#https?://#i', (string)$data['url']) > 1) ? 0 : 1;
        }
        //根据主键更新这条数据
        $data["update_time"] = time();
        $typeInput = input('post.is_type', '');
        if ($typeInput === null || $typeInput === '' || !is_numeric($typeInput)) {
            $data["is_type"] = determineIsType($data["url"]);
        } else {
            $data["is_type"] = (int)$typeInput;
        }
        $this->model->where($this->pk, $this->pk_value)->update($data);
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
        if (!$this->pk_value) {
            return jerr($this->pk . "必须填写", 400);
        }

        if (isInteger($this->pk_value)) {
            //根据主键获取一行数据
            $item = $this->getRowByPk();
            if (empty($item)) {
                return jerr("数据查询失败", 404);
            }
            $this->model->where($this->pk, $this->pk_value)->delete();
        } else {
            $list = explode(',', $this->pk_value);
            $this->model->where($this->pk, 'in', $list)->delete();
        }
        return jok('删除成功');
    }

    /**
     * 批量编辑：分类 + 规则改名
     */
    public function batchEdit()
    {
        $error = $this->access();
        if ($error) {
            return $error;
        }
        $ids = input('ids/a', []);
        if (empty($ids)) {
            return jerr('请选择资源');
        }

        $data = [];
        $cat = input('source_category_id');
        if ($cat !== '' && $cat !== null) {
            $data['source_category_id'] = (int)$cat;
        }
        $remarkInput = trim((string)input('remark', ''));
        if ($remarkInput !== '') {
            $data['remark'] = $remarkInput;
        }
        $descInput = trim((string)input('description', ''));
        if ($descInput !== '') {
            $data['description'] = $descInput;
        }
        $vodContentInput = trim((string)input('vod_content', ''));
        if ($vodContentInput !== '') {
            $data['vod_content'] = $vodContentInput;
        }
        $typeInput = input('is_type', '');
        $typeSet = ($typeInput !== '' && $typeInput !== null && is_numeric($typeInput));

        $prefix = (string)input('prefix', '');
        $suffix = (string)input('suffix', '');
        $find = (string)input('find', '');
        $replace = (string)input('replace', '');
        $keepName = input('keep_name', 1);
        $fixedName = (string)input('name', '');
        $useName = (int)input('use_name', 1);
        $useYear = (int)input('use_year', 0);
        $useType = (int)input('use_type', 0);
        $useSize = (int)input('use_size', 0);
        $style = (string)input('style', '');
        $changeTitle = ($prefix !== '' || $suffix !== '' || $find !== '' || !$keepName || $useYear || $useType || $useSize);

        if (empty($data) && !$typeSet && !$changeTitle) {
            return jerr('没有需要修改的内容');
        }

        $rows = $this->model->whereIn('source_id', $ids)->select();
        $n = 0;
        foreach ($rows as $row) {
            $update = $data;
            if ($typeSet) {
                $update['is_type'] = (int)$typeInput;
            } else {
                // 留空沿用现有规则：合集保持合集，其余按链接自动识别
                if ((int)($row['is_pure'] ?? 1) === 0 || (int)$row['is_type'] === 6) {
                    $update['is_type'] = 6;
                } else {
                    $update['is_type'] = determineIsType($row['url']);
                }
            }
            if ($changeTitle) {
                $title = $keepName ? $row['title'] : $fixedName;
                if ($find !== '') {
                    $title = str_replace($find, $replace, $title);
                }

                $year = '';
                $size = '';
                $type = '';
                $baseName = $title;

                if ($useYear && preg_match('/(19|20)[0-9]{2}/', $baseName, $m)) {
                    $year = $m[0];
                    $baseName = str_replace($year, '', $baseName);
                }
                if ($useSize && preg_match('/[0-9]+(\.[0-9]+)?\s*(TB|GB|MB|G|M)/i', $baseName, $m)) {
                    $size = trim($m[0]);
                    $baseName = str_replace($m[0], '', $baseName);
                }
                if ($useType) {
                    if (preg_match('/(4K|2160P|1080P|720P|HDR|杜比|BluRay|蓝光|WEB-?DL|原盘|REMUX)/i', $baseName, $m)) {
                        $type = strtoupper($m[0]);
                        $baseName = str_replace($m[0], '', $baseName);
                    } else {
                        $type = $style;
                    }
                }

                $baseName = trim(preg_replace('/[\s\-_\[\]（）()]+/u', ' ', $baseName));

                $newTitle = $prefix;
                if ($useName) {
                    $newTitle .= $baseName;
                }
                if ($year !== '') {
                    $newTitle .= ' ' . $year;
                }
                if ($type !== '') {
                    $newTitle .= ' ' . $type;
                }
                if ($size !== '') {
                    $newTitle .= ' ' . $size;
                }
                $newTitle .= $suffix;

                $update['title'] = trim($newTitle);
            }
            $update['update_time'] = time();
            $this->model->where('source_id', $row['source_id'])->update($update);
            $n++;
        }
        return jok('已更新' . $n . '项');
    }

    /**
     * 移动云盘 cookie 检测
     */
    public function checkMobile()
    {
        $error = $this->access();
        if ($error) {
            return $error;
        }
        $cookie = input('mobile_cookie', '');
        if ($cookie === '') {
            $cookie = \think\facade\Db::name('conf')->where('conf_key', 'mobile_cookie')->value('conf_value');
        }
        if (empty($cookie)) {
            return jerr('请先填写并保存移动云盘 cookie');
        }
        require_once app()->getRootPath() . 'extend/yun139/Yun139.php';
        $r = \Yun139::checkCookie($cookie);
        return $r[0] ? jok($r[1]) : jerr($r[1]);
    }

    /**
     * 网盘账号列表（多账号）
     */
    public function panAccountList()
    {
        $error = $this->access();
        if ($error) {
            return $error;
        }
        $rows = \app\model\PanAccount::field('account_id,pan_type,account_name,credential,default_dir,default_dir_name,temp_dir,temp_dir_name,sort,status,check_status,check_msg,check_time,create_time,update_time')->order('pan_type asc, sort asc, account_id asc')->select()->toArray();
        foreach ($rows as &$r) {
            $cred = (string)$r['credential'];
            $r['cred_head'] = mb_substr($cred, 0, 24);
            $r['cred_len'] = strlen($cred);
            unset($r['credential']);
        }
        return jok('', ['list' => $rows, 'pans' => \app\model\PanAccount::$panNames]);
    }

    /**
     * 网盘账号详情（用于编辑时回填凭据）
     */
    public function panAccountDetail()
    {
        $error = $this->access();
        if ($error) {
            return $error;
        }
        $id = (int)input('account_id', 0);
        $acc = \app\model\PanAccount::where('account_id', $id)->find();
        if (!$acc) {
            return jerr('账号不存在');
        }
        return jok('', $acc);
    }

    /**
     * 保存网盘账号（新增/编辑）
     */
    public function panAccountSave()
    {
        $error = $this->access();
        if ($error) {
            return $error;
        }
        $id = (int)input('account_id', 0);
        $data = [
            'pan_type' => (int)input('pan_type', 0),
            'account_name' => (string)input('account_name', ''),
            'status' => (int)input('status', 0),
            'update_time' => time(),
        ];
        $defaultDir = input('default_dir', null);
        if ($defaultDir !== null) {
            $data['default_dir'] = trim((string)$defaultDir);
            $data['default_dir_name'] = trim((string)input('default_dir_name', ''));
        }
        $cred = input('credential', null);
        if ($cred !== null && trim($cred) !== '') {
            $data['credential'] = $cred;
        }
        if ($id > 0) {
            \app\model\PanAccount::where('account_id', $id)->update($data);
        } else {
            if (empty($data['credential'])) {
                return jerr('请填写凭据（cookie / token）');
            }
            $data['create_time'] = time();
            $max = \app\model\PanAccount::where('pan_type', $data['pan_type'])->max('sort');
            $data['sort'] = $max === null ? 0 : ((int)$max + 1);
            $id = \app\model\PanAccount::insertGetId($data);
        }
        return jok('保存成功', ['account_id' => $id]);
    }

    /**
     * 删除网盘账号
     */
    public function panAccountDelete()
    {
        $error = $this->access();
        if ($error) {
            return $error;
        }
        $id = (int)input('account_id', 0);
        if ($id <= 0) {
            return jerr('参数错误');
        }
        \app\model\PanAccount::where('account_id', $id)->delete();
        return jok('已删除');
    }

    /**
     * 启用/停用网盘账号
     */
    public function panAccountToggle()
    {
        $error = $this->access();
        if ($error) {
            return $error;
        }
        $id = (int)input('account_id', 0);
        $acc = \app\model\PanAccount::where('account_id', $id)->find();
        if (!$acc) {
            return jerr('账号不存在');
        }
        $status = ((int)$acc['status'] === 0) ? 1 : 0;
        \app\model\PanAccount::where('account_id', $id)->update(['status' => $status, 'update_time' => time()]);
        return jok($status === 0 ? '已启用' : '已停用');
    }

    /**
     * 保存拖拽排序
     */
    public function panAccountSort()
    {
        $error = $this->access();
        if ($error) {
            return $error;
        }
        $ids = input('ids/a', []);
        if (empty($ids)) {
            return jerr('参数错误');
        }
        foreach ($ids as $i => $id) {
            \app\model\PanAccount::where('account_id', (int)$id)->update(['sort' => $i, 'update_time' => time()]);
        }
        return jok('排序已保存');
    }

    /**
     * 网盘账号能否用在转存上（探测）
     */
    public function panAccountCheck()
    {
        $error = $this->access();
        if ($error) {
            return $error;
        }
        $id = (int)input('account_id', 0);
        $acc = \app\model\PanAccount::where('account_id', $id)->find();
        if (!$acc) {
            return jerr('账号不存在');
        }
        $type = (int)$acc['pan_type'];
        $cred = (string)$acc['credential'];
        if ($type === 5) {
            require_once app()->getRootPath() . 'extend/yun139/Yun139.php';
            list($ok, $msg) = \Yun139::checkCookie($cred);
        } else {
            $map = [
                0 => '\\netdisk\\pan\\QuarkPan',
                1 => '\\netdisk\\pan\\AlipanPan',
                2 => '\\netdisk\\pan\\BaiduPan',
                3 => '\\netdisk\\pan\\UcPan',
                4 => '\\netdisk\\pan\\XunleiPan',
            ];
            if (isset($map[$type])) {
                // 临时用该账号凭据覆盖配置，直接调盘类真实接口探活（数组形式才生效）
                $__qf = config('qfshop');
                if (!is_array($__qf)) {
                    $__qf = [];
                }
                $__qf[\app\model\PanAccount::$panKeys[$type]] = $cred;
                config(['qfshop' => $__qf]);
                try {
                    $cls = $map[$type];
                    $pan = new $cls();
                    $res = $pan->getFiles($type === 4 ? '' : 0);
                    $ok = (isset($res['code']) && (int)$res['code'] === 200);
                    if ($ok) {
                        $cnt = (isset($res['data']) && is_array($res['data'])) ? count($res['data']) : 0;
                        $msg = '在线校验通过，账号可用（目录 ' . $cnt . ' 项）';
                    } else {
                        $msg = isset($res['message']) ? $res['message'] : '在线校验失败';
                    }
                } catch (\Throwable $e) {
                    $ok = false;
                    $msg = '校验异常：' . $e->getMessage();
                }
            } else {
                $ok = trim($cred) !== '';
                $msg = $ok ? '凭据已填写' : '凭据为空';
            }
        }
        \app\model\PanAccount::where('account_id', $id)->update([
            'check_status' => $ok ? 1 : 2,
            'check_msg' => mb_substr((string)$msg, 0, 200),
            'check_time' => time(),
        ]);
        return $ok ? jok($msg) : jerr($msg);
    }

    /**
     * 验证未保存的网盘凭据（添加挂载向导用，不写账号表）
     */
    public function panAccountVerify()
    {
        $error = $this->access();
        if ($error) {
            return $error;
        }
        $type = (int)input('pan_type', 0);
        $cred = trim((string)input('credential', ''));
        if ($cred === '') {
            return jerr('请先填写凭据（cookie / token）');
        }
        if ($type === 5) {
            require_once app()->getRootPath() . 'extend/yun139/Yun139.php';
            list($ok, $msg) = \Yun139::checkCookie($cred);
        } else {
            $map = [
                0 => '\\netdisk\\pan\\QuarkPan',
                1 => '\\netdisk\\pan\\AlipanPan',
                2 => '\\netdisk\\pan\\BaiduPan',
                3 => '\\netdisk\\pan\\UcPan',
                4 => '\\netdisk\\pan\\XunleiPan',
            ];
            if (!isset($map[$type])) {
                return jerr('不支持的网盘类型');
            }
            $__qf = config('qfshop');
            if (!is_array($__qf)) {
                $__qf = [];
            }
            $__qf[\app\model\PanAccount::$panKeys[$type]] = $cred;
            config(['qfshop' => $__qf]);
            try {
                $cls = $map[$type];
                $pan = new $cls();
                $res = $pan->getFiles($type === 4 ? '' : 0);
                $ok = (isset($res['code']) && (int)$res['code'] === 200);
                if ($ok) {
                    $cnt = (isset($res['data']) && is_array($res['data'])) ? count($res['data']) : 0;
                    $msg = '凭据验证通过，账号可用（目录 ' . $cnt . ' 项）';
                } else {
                    $msg = isset($res['message']) ? $res['message'] : '凭据验证失败';
                }
            } catch (\Throwable $e) {
                $ok = false;
                $msg = '验证异常：' . $e->getMessage();
            }
        }
        return $ok ? jok($msg) : jerr($msg);
    }

    /**
     * 读取该网盘账号根目录下的文件夹，供向导选择默认转存目录
     */
    public function panAccountDirs()
    {
        $error = $this->access();
        if ($error) {
            return $error;
        }
        $id = (int)input('account_id', 0);
        $type = (int)input('pan_type', 0);
        $cred = trim((string)input('credential', ''));
        if ($id > 0) {
            $acc = \app\model\PanAccount::where('account_id', $id)->find();
            if (!$acc) {
                return jerr('账号不存在');
            }
            $type = (int)$acc['pan_type'];
            if ($cred === '') {
                $cred = trim((string)$acc['credential']);
            }
        }
        if ($type === 5) {
            return jok('', ['dirs' => []]);
        }
        if ($cred === '') {
            return jerr('请先填写凭据');
        }
        $map = [
            0 => '\\netdisk\\pan\\QuarkPan',
            1 => '\\netdisk\\pan\\AlipanPan',
            2 => '\\netdisk\\pan\\BaiduPan',
            3 => '\\netdisk\\pan\\UcPan',
            4 => '\\netdisk\\pan\\XunleiPan',
        ];
        if (!isset($map[$type])) {
            return jok('', ['dirs' => []]);
        }
        $__qf = config('qfshop');
        if (!is_array($__qf)) {
            $__qf = [];
        }
        $__qf[\app\model\PanAccount::$panKeys[$type]] = $cred;
        config(['qfshop' => $__qf]);
        try {
            $cls = $map[$type];
            $pan = new $cls();
            $res = $pan->getFiles($type === 4 ? '' : 0);
            if (!(isset($res['code']) && (int)$res['code'] === 200)) {
                return jerr(isset($res['message']) ? $res['message'] : '目录读取失败');
            }
            $list = (isset($res['data']) && is_array($res['data'])) ? $res['data'] : [];
            $dirs = [];
            $seen = [];
            foreach ($list as $f) {
                if (!is_array($f)) {
                    continue;
                }
                $isDir = false;
                if (!empty($f['dir']) || !empty($f['is_dir'])) {
                    $isDir = true;
                }
                if (isset($f['isdir']) && (string)$f['isdir'] === '1') {
                    $isDir = true;
                }
                if (isset($f['type']) && $f['type'] === 'folder') {
                    $isDir = true;
                }
                if (isset($f['kind']) && (stripos((string)$f['kind'], 'folder') !== false || stripos((string)$f['kind'], 'dir') !== false)) {
                    $isDir = true;
                }
                if (!$isDir) {
                    continue;
                }
                $name = (string)($f['file_name'] ?? $f['name'] ?? $f['server_filename'] ?? '');
                if ($type === 2) {
                    $val = (string)($f['path'] ?? '');
                    if ($val === '' && $name !== '') {
                        $val = '/' . $name;
                    }
                } else {
                    $val = (string)($f['fid'] ?? $f['file_id'] ?? $f['id'] ?? '');
                }
                if ($val === '' || isset($seen[$val])) {
                    continue;
                }
                $seen[$val] = true;
                $dirs[] = ['name' => $name !== '' ? $name : $val, 'value' => $val];
            }
            return jok('', ['dirs' => $dirs]);
        } catch (\Throwable $e) {
            return jerr('目录读取失败：' . $e->getMessage());
        }
    }

    /**
     * 读取账号保活配置
     */
    public function accountKeepaliveGet()
    {
        $error = $this->access();
        if ($error) {
            return $error;
        }
        return jok('', \app\model\PanKeepalive::getConfig());
    }

    /**
     * 保存账号保活配置
     */
    public function accountKeepaliveSave()
    {
        $error = $this->access();
        if ($error) {
            return $error;
        }
        $enable = (int)input('enable', 1) ? 1 : 0;
        $hours = max(0, (int)input('hours', 24));
        \app\model\PanKeepalive::saveConfig($enable, $hours);
        return jok('保活配置已保存' . ($hours > 0 ? '（每 ' . $hours . ' 小时一次）' : '（间隔为 0，已停用）'));
    }

    /**
     * 立即执行一轮保活
     */
    public function accountKeepaliveRun()
    {
        $error = $this->access();
        if ($error) {
            return $error;
        }
        @set_time_limit(600);
        $sum = \app\model\PanKeepalive::run();
        $msg = '本轮保活完成：正常 ' . $sum['ok'] . ' 个 / 异常 ' . $sum['bad'] . ' 个';
        if (!empty($sum['renewed'])) {
            $msg .= '，已续期 ' . $sum['renewed'] . ' 个';
        }
        return jok($msg, $sum);
    }

    /**
     * 保存「每日 00:01 自动转存粘贴链接」配置
     */
    public function accountDailySave()
    {
        $error = $this->access();
        if ($error) {
            return $error;
        }
        $enable = (int)input('enable', 0) ? 1 : 0;
        $links = (string)input('links', '');
        \app\model\PanKeepalive::saveDaily($enable, $links);
        $cnt = count(\app\model\PanKeepalive::parseDailyLines($links));
        $msg = '每日转存配置已保存（识别到 ' . $cnt . ' 条链接' . ($enable ? '，每天 00:01 自动转存' : '，已关闭') . '）';
        return jok($msg);
    }

    /**
     * 立即执行一次「粘贴链接自动转存」
     */
    public function accountDailyRun()
    {
        $error = $this->access();
        if ($error) {
            return $error;
        }
        @set_time_limit(600);
        try {
            $sum = \app\model\PanKeepalive::runDaily();
        } catch (\Throwable $e) {
            return jerr($e->getMessage());
        }
        $msg = '本轮转存完成：成功 ' . $sum['ok'] . ' 条 / 失败 ' . $sum['bad'] . ' 条';
        return jok($msg, $sum);
    }

    /**
     * 测速：TG 频道抓取并发（只测不改配置）
     */
    public function tgTest()
    {
        $error = $this->access();
        if ($error) {
            return $error;
        }
        @set_time_limit(90);
        $kw = trim((string)input('title', ''));
        if ($kw === '') {
            $kw = '仙逆';
        }
        $__c1 = max(1, min(48, (int)input('c1', 12)));
        $__c2 = max(1, min(48, (int)input('c2', 24)));
        $__c3 = max(1, min(48, (int)input('c3', 48)));
        $rows = \think\facade\Db::table('qf_api_list')
            ->where('status', 1)
            ->where('type', 'tg')
            ->whereRaw("FIND_IN_SET('0', pantype)")
            ->order('weight desc,id asc')
            ->select()->toArray();
        $pending = [];
        foreach ($rows as $r) {
            $u = trim((string)(isset($r['url']) ? $r['url'] : ''));
            if ($u === '') {
                continue;
            }
            $pending[] = 'https://t.me/s/' . $u . '?q=' . urlencode($kw);
        }
        $nLines = count($pending);
        if ($nLines === 0) {
            return jok('没有启用的 TG 线路', ['first' => 0, 'total' => 0, 'lines' => 0, 'hits' => 0, 'kw' => $kw]);
        }
        $t0 = microtime(true);
        $deadline = $t0 + 4.5;
        $mh = curl_multi_init();
        $handles = [];
        $running = 0;
        $done = 0;
        $hits = 0;
        $firstMs = 0;
        while (($pending || $running) && microtime(true) < $deadline) {
            while ($pending) {
                if ($done < $__c1) {
                    $lim = $__c1;
                } elseif ($done < $__c1 + $__c2) {
                    $lim = max($__c1, $__c2);
                } else {
                    $lim = max($__c1, $__c2, $__c3);
                }
                if ($running >= $lim) {
                    break;
                }
                $url = array_shift($pending);
                $ch = curl_init($url);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
                curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 2);
                curl_setopt($ch, CURLOPT_TIMEOUT, 3);
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
                curl_setopt($ch, CURLOPT_ENCODING, '');
                curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/120 Safari/537.36');
                curl_multi_add_handle($mh, $ch);
                $handles[(int)$ch] = $ch;
                $running++;
            }
            curl_multi_exec($mh, $still);
            if ($still) {
                curl_multi_select($mh, 0.1);
            }
            while ($info = curl_multi_info_read($mh)) {
                $ch = $info['handle'];
                $body = curl_multi_getcontent($ch);
                curl_multi_remove_handle($mh, $ch);
                curl_close($ch);
                unset($handles[(int)$ch]);
                $running--;
                $done++;
                if (is_string($body) && $body !== '' && strpos($body, 'tgme_widget_message') !== false) {
                    $hits++;
                    if (!$firstMs) {
                        $firstMs = (int)round((microtime(true) - $t0) * 1000);
                    }
                }
            }
            if (!$pending && $running <= 0) {
                break;
            }
        }
        foreach ($handles as $ch) {
            curl_multi_remove_handle($mh, $ch);
            curl_close($ch);
        }
        curl_multi_close($mh);
        $totalMs = (int)round((microtime(true) - $t0) * 1000);
        return jok('', ['first' => $firstMs, 'total' => $totalMs, 'lines' => $nLines, 'hits' => $hits, 'kw' => $kw]);
    }

    /**
     * 读取盘搜服务配置（资源接口配置页使用）
     */
    public function panportConfig()
    {
        $error = $this->access();
        if ($error) {
            return $error;
        }
        $keys = ['panport_transfer_key', 'panport_fallback_key', 'notify_webhook', 'mobile_cookie', 'search_use_panport', 'search_use_xinyue', 'search_order', 'transfer_use_panport', 'transfer_use_xinyue', 'transfer_order',
            'res_cache_minutes', 'search_types', 'search_max_per_type',
            'title_match_mode', 'search_min_len', 'api_rate_limit', 'api_ip_concurrency', 'tg_concurrency', 'block_input', 'purify_output', 'sensitive_words',
            'clean_enabled', 'clean_keywords', 'clean_exts', 'clean_mode', 'chk_batch_first', 'chk_batch'];
        $conf = [];
        foreach ($keys as $k) {
            $conf[$k] = (string)\think\facade\Db::name('conf')->where('conf_key', $k)->value('conf_value');
        }
        $lines = \think\facade\Db::name('api_list')->where('type', 'api')->order('weight desc,id asc')->select()->toArray();
        $out = [];
        foreach ($lines as $l) {
            if (stripos((string)$l['url'], '/openapi/') === false) {
                continue;
            }
            $out[] = ['id' => (int)$l['id'], 'name' => (string)$l['name'], 'url' => (string)$l['url']];
        }
        return jok('', ['conf' => $conf, 'lines' => $out]);
    }

    /**
     * 保存盘搜服务配置（地址、密钥、开关、通知、移动云盘 cookie）
     */
    public function panportSave()
    {
        $error = $this->access();
        if ($error) {
            return $error;
        }
        $fallback = trim((string)input('panport_fallback_key', ''));
        $transfer = trim((string)input('panport_transfer_key', ''));
        $webhook = trim((string)input('notify_webhook', ''));
        $mobile = (string)input('mobile_cookie', '');
        $usePanport = (int)input('search_use_panport', 1);
        $useXinyue = (int)input('search_use_xinyue', 1);
        $tPanport = (int)input('transfer_use_panport', 1);
        $tXinyue = (int)input('transfer_use_xinyue', 1);
        $tOrder = (string)input('transfer_order', 'xinyue');
        if ($tOrder !== 'panport') {
            $tOrder = 'xinyue';
        }
        $sOrder = (string)input('search_order', 'xinyue');
        if ($sOrder !== 'panport') {
            $sOrder = 'xinyue';
        }

        // ===== 三组体验配置：获取资源缓存 / 搜索风控 / 全局清理规则 =====
        // 没带参数的（比如老的「保存盘搜配置」按钮）一律跳过，避免把已有值覆盖成空
        $pick = function ($name, $def) {
            $v = input($name, '__keep__');
            return ($v === '__keep__' || $v === null) ? null : $v;
        };
        $cacheMin = $pick('res_cache_minutes', null);
        $searchTypes = $pick('search_types', null);
        $maxPerType = $pick('search_max_per_type', null);
        $matchMode = $pick('title_match_mode', null);
        $minLen = $pick('search_min_len', null);
        $rateLimit = $pick('api_rate_limit', null);
        $ipConc = $pick('api_ip_concurrency', null);
        $tgConc = $pick('tg_concurrency', null);
        $blockInput = $pick('block_input', null);
        $purifyOutput = $pick('purify_output', null);
        $sensitive = $pick('sensitive_words', null);
        $cleanEnabled = $pick('clean_enabled', null);
        $cleanKeywords = $pick('clean_keywords', null);
        $cleanExts = $pick('clean_exts', null);
        $cleanMode = $pick('clean_mode', null);
        $chkFirst = $pick('chk_batch_first', null);
        $chkBatch = $pick('chk_batch', null);

        $conf = [
            'panport_fallback_key' => $fallback,
            'panport_transfer_key' => $transfer,
            'notify_webhook' => $webhook,
            'mobile_cookie' => $mobile,
            'search_use_panport' => $usePanport ? 1 : 0,
            'search_use_xinyue' => $useXinyue ? 1 : 0,
            'search_order' => $sOrder,
            'transfer_use_panport' => $tPanport ? 1 : 0,
            'transfer_use_xinyue' => $tXinyue ? 1 : 0,
            'transfer_order' => $tOrder,
        ];

        if ($cacheMin !== null) {
            $conf['res_cache_minutes'] = max(0, min(1440, (int)$cacheMin));
        }
        if ($searchTypes !== null) {
            $ts = array_filter(array_map(function ($x) {
                return preg_replace('/[^0-9]/', '', (string)$x);
            }, explode(',', (string)$searchTypes)), function ($x) {
                return $x !== '' && (int)$x >= 0 && (int)$x <= 9;
            });
            $conf['search_types'] = implode(',', array_values(array_unique($ts)));
        }
        if ($maxPerType !== null) {
            $conf['search_max_per_type'] = max(0, min(300, (int)$maxPerType));
        }
        if ($matchMode !== null) {
            $conf['title_match_mode'] = ($matchMode === 'strict') ? 'strict' : 'smart';
        }
        if ($minLen !== null) {
            $conf['search_min_len'] = max(1, min(20, (int)$minLen));
        }
        if ($rateLimit !== null) {
            $conf['api_rate_limit'] = max(0, min(600, (int)$rateLimit));
        }
        if ($ipConc !== null) {
            $conf['api_ip_concurrency'] = max(1, min(20, (int)$ipConc));
        }
        if ($tgConc !== null) {
            $__parts = array_values(array_filter(array_map('trim', explode(',', (string)$tgConc)), function ($x) { return $x !== ''; }));
            if (count($__parts) === 3) {
                $__vals = array_map(function ($x) { return max(1, min(48, (int)$x)); }, $__parts);
                $conf['tg_concurrency'] = implode(',', $__vals);
            } else {
                $conf['tg_concurrency'] = '12,24,48';
            }
        }
        if ($blockInput !== null) {
            $conf['block_input'] = ((int)$blockInput) ? 1 : 0;
        }
        if ($purifyOutput !== null) {
            $conf['purify_output'] = ((int)$purifyOutput) ? 1 : 0;
        }
        if ($sensitive !== null) {
            $conf['sensitive_words'] = trim((string)$sensitive);
        }
        if ($cleanEnabled !== null) {
            $conf['clean_enabled'] = ((int)$cleanEnabled) ? 1 : 0;
        }
        if ($cleanKeywords !== null) {
            $conf['clean_keywords'] = trim((string)$cleanKeywords);
        }
        if ($cleanExts !== null) {
            $conf['clean_exts'] = trim((string)$cleanExts);
        }
        if ($cleanMode !== null) {
            $conf['clean_mode'] = (strtoupper((string)$cleanMode) === 'OR') ? 'OR' : 'AND';
        }
        if ($chkFirst !== null) {
            $conf['chk_batch_first'] = max(1, min(40, (int)$chkFirst));
        }
        if ($chkBatch !== null) {
            $conf['chk_batch'] = max(1, min(40, (int)$chkBatch));
        }

        $syncN = 0;
        if ($fallback !== '') {
            // 把兜底密钥同步到所有盘搜线路的请求头
            $lines = \think\facade\Db::name('api_list')->where('type', 'api')->select()->toArray();
            foreach ($lines as $l) {
                if (strpos((string)$l['url'], '/openapi/search') === false) {
                    continue;
                }
                $headers = json_decode((string)$l['headers'], true);
                if (!is_array($headers)) {
                    $headers = [];
                }
                $headers['X-API-Key'] = $fallback;
                \think\facade\Db::name('api_list')->where('id', $l['id'])->update([
                    'headers' => json_encode($headers, JSON_UNESCAPED_UNICODE),
                    'update_time' => time(),
                ]);
                $syncN++;
            }
        }

        foreach ($conf as $k => $v) {
            $row = \think\facade\Db::name('conf')->where('conf_key', $k)->find();
            if ($row) {
                \think\facade\Db::name('conf')->where('conf_key', $k)->update(['conf_value' => $v, 'conf_status' => 1]);
            } else {
                \think\facade\Db::name('conf')->insert([
                    'conf_key' => $k, 'conf_value' => $v, 'conf_status' => 1, 'conf_sort' => 0, 'conf_content' => '', 'conf_type' => 1
                ]);
            }
        }
        // 搜索页整页缓存里存着「筛选按钮」，类型开关改完必须立刻失效
        try {
            foreach (glob(root_path('runtime/cache/search_page') . '/*.html') ?: [] as $__f) { @unlink($__f); }
        } catch (\Throwable $e) { }
        return jok('已保存盘搜配置' . ($syncN > 0 ? '，并同步 ' . $syncN . ' 条线路请求头' : ''));
    }


    /**
     * 批量导入解析预览（前 3 条）
     */
    public function importPreview()
    {
        $error = $this->access();
        if ($error) {
            return $error;
        }
        $rows = parseImportRows(input('urls', ''));
        $catMap = [];
        foreach (\think\facade\Db::name('source_category')->field('source_category_id,name')->select()->toArray() as $c) {
            $catMap[trim((string)$c['name'])] = (int)$c['source_category_id'];
        }
        $out = [];
        foreach (array_slice($rows, 0, 3) as $r) {
            $catId = 0;
            if (!empty($r['category_name']) && isset($catMap[$r['category_name']])) {
                $catId = $catMap[$r['category_name']];
            }
            $out[] = [
                'title' => $r['title'],
                'url' => $r['url'],
                'code' => $r['code'],
                'category_name' => $r['category_name'],
                'category_id' => $catId,
                'raw_link' => $r['raw_link'],
                'pure' => (int)$r['pure'],
                'links_count' => count($r['links']),
                'links' => $r['links'],
                'is_type' => determineIsType($r['url']),
            ];
        }
        return jok('', ['total' => count($rows), 'rows' => $out]);
    }

    // 判断文件编码
    function detectFileEncoding($filename)
    {
        $handle = fopen($filename, 'r');
        $firstLine = fread($handle, 1024); // 读取文件的开头一部分内容
        fclose($handle);
        // 尝试使用不同的编码进行解码，并检查是否成功
        if (mb_check_encoding($firstLine, 'UTF-8')) {
            return 'UTF-8';
        } elseif (mb_check_encoding($firstLine, 'GBK')) {
            return 'GBK';
        } else {
            // 如果无法确定编码，则返回默认编码
            return 'UTF-8'; // 或者根据需要返回其他默认编码
        }
    }


    /**
     * Excel导入
     *
     * @return void
     */
    public function imports()
    {
        $error = $this->access();
        if ($error) {
            return $error;
        }
        try {
            $file = request()->file('file');
            try {
                validate(['file' => 'filesize:' . config("qfshop.upload_max_file") . '|fileExt:' . config("qfshop.upload_file_type")])
                    ->check(['file' => $file]);
                $saveName = Filesystem::putFile('excel', $file, 'excel.csv');

                ini_set("memory_limit", -1);

                $file_name = app()->getRootPath() . "public/uploads/" . $saveName;

                $extension = pathinfo($file_name, PATHINFO_EXTENSION);
                if ($extension == 'csv') {
                    return jerr('转成xlsx格式吧');
                    $PHPReader = new \PHPExcel_Reader_CSV();
                    $encoding = $this->detectFileEncoding($file_name);
                    // if (!$encoding || strtoupper($encoding) == 'UTF-8') {
                    //     $encoding = 'GBK'; // 尝试将其强制转为GBK
                    // }
                    $PHPReader->setInputEncoding($encoding);
                    $PHPReader->setDelimiter(',');
                } elseif ($extension == 'xlsx') {
                    $PHPReader = new \PHPExcel_Reader_Excel2007();
                } elseif ($extension == 'xls') {
                    $PHPReader = new \PHPExcel_Reader_Excel5();
                } else {
                    return jerr('不支持的文件类型');
                }

                //载入文件
                $objExcel = $PHPReader->load($file_name);
                $excel_array = $objExcel->getSheet(0)->toArray();
                // 智能判断第一行是否为表头：含字段关键词则当表头删除，否则保留为数据
                $firstRow = isset($excel_array[0]) ? $excel_array[0] : [];
                $isHeader = false;
                $headerKeywords = ['资源名称','名称','名字','title','资源地址','链接','地址','url','资源分类','分类','category','备注','description','关键词','关键词搜索','资源介绍','资源描述','vod_content','日期','时间','date','挂载网盘','网盘','类型','is_type'];
                foreach ($firstRow as $cell) {
                    $cell = trim((string)$cell);
                    if ($cell !== '' && in_array($cell, $headerKeywords, true)) {
                        $isHeader = true;
                        break;
                    }
                }
                if ($isHeader) {
                    $headers = array_shift($excel_array);
                } else {
                    $headers = [];
                }
                $data = [];
                $i = 0;
                $preview = [];
                $existing_data = [];
                $dupCount = 0;

                // 分类名称 -> 分类ID
                $catMap = [];
                foreach (\think\facade\Db::name('source_category')->field('source_category_id,name')->select()->toArray() as $c) {
                    $catMap[trim((string)$c['name'])] = (int)$c['source_category_id'];
                }

                // 按列名建立字段映射
                $aliases = [
                    'title' => ['资源名称', '名称', '名字', 'title'],
                    'url' => ['资源地址', '链接', '地址', 'url'],
                    'category' => ['资源分类', '分类', 'category'],
                    'description' => ['关键词', '关键词搜索', 'description'],
                    'vod_content' => ['资源介绍', '资源描述', 'vod_content'],
                    'remark' => ['备注', 'remark'],
                    'date' => ['日期', '时间', 'date'],
                    'is_type' => ['挂载网盘', '网盘', '类型', 'is_type'],
                ];
                $colMap = [];
                foreach ($aliases as $field => $names) {
                    foreach ($headers as $idx => $h) {
                        $h = trim((string)$h);
                        if ($h !== '' && in_array($h, $names, true)) {
                            $colMap[$field] = (int)$idx;
                            break;
                        }
                    }
                }

                // 先查询数据库中所有已存在的 title 和 is_type 组合
                $existing_records = $this->model->field('title, is_type')->select()->toArray();
                // 将查询结果转换为关联数组用于快速查找
                foreach ($existing_records as $record) {
                    $existing_data[$record['title'] . '_' . $record['is_type']] = true;
                }

                //删除这个文件
                unlink("./uploads/" . $saveName);

                foreach ($excel_array as $k => $v) {
                    $patterns = '/^\d+\.|\d+\-/';
                    $title = '';
                    $url = '';
                    $urlCol = -1;

                    // 优先按列名取值
                    $getVal = function ($field) use ($v, $colMap) {
                        if (!isset($colMap[$field])) {
                            return '';
                        }
                        $idx = $colMap[$field];
                        return isset($v[$idx]) ? trim((string)$v[$idx]) : '';
                    };

                    $url = $getVal('url');
                    $title = $getVal('title');
                    $is_multi = ($url !== '' && strpos($url, "\n") !== false);

                    // 没按列名取到时，退化为按位置扫描 URL
                    if ($url === '') {
                        for ($index = 0; $index < count($v); $index++) {
                            if (isset($v[$index]) && preg_match('/https?:\/\/[^\s]+/', (string)$v[$index], $matches)) {
                                $url = trim((string)$v[$index]);
                                $urlCol = $index;
                                break;
                            }
                        }
                        if ($url !== '' && $title === '' && $urlCol > 0 && isset($v[$urlCol - 1]) && trim((string)$v[$urlCol - 1]) !== '') {
                            $title = preg_replace($patterns, '', trim((string)$v[$urlCol - 1]));
                        }
                    }
                    if ($url === '') {
                        continue;
                    }

                    $is_type = determineIsType($url);

                    // 网盘名称 -> 类型
                    $typeName = $getVal('is_type');
                    if ($typeName !== '') {
                        if (strpos($typeName, '夸克') !== false) {
                            $is_type = 0;
                        } elseif (strpos($typeName, '阿里') !== false) {
                            $is_type = 1;
                        } elseif (strpos($typeName, '百度') !== false) {
                            $is_type = 2;
                        } elseif (stripos($typeName, 'UC') !== false) {
                            $is_type = 3;
                        } elseif (strpos($typeName, '迅雷') !== false) {
                            $is_type = 4;
                        } elseif (strpos($typeName, '移动') !== false) {
                            $is_type = 5;
                        } elseif (strpos($typeName, '合集') !== false) {
                            $is_type = 6;
                        } elseif (strpos($typeName, '本地') !== false) {
                            $is_type = 7;
                        }
                    }

                    // 分类名称 -> 分类ID
                    $catName = $getVal('category');
                    $source_category_id = input('source_category_id') ?? 0;
                    if ($catName !== '') {
                        $source_category_id = isset($catMap[$catName]) ? $catMap[$catName] : (is_numeric($catName) ? (int)$catName : $source_category_id);
                    }

                    $description = $getVal('description');
                    $vod_content = $getVal('vod_content');
                    $remark = str_replace(array('_x000D_', '_x000d_', '_x000A_', '_x000a_'), ' ', $getVal('remark'));
                    $dateStr = $getVal('date');
                    $create_time = time();
                    if ($dateStr !== '' && $ts = strtotime($dateStr)) {
                        $create_time = $ts;
                    }

                    // 清理 Excel / CSV 导出的回车占位符（_x000D_ 等），并重算是否多行合集
                    $title = str_replace(array('_x000D_', '_x000d_'), '', $title);
                    $description = str_replace(array('_x000D_', '_x000d_', '_x000A_', '_x000a_'), "\n", $description);
                    $url = str_replace(array('_x000D_', '_x000d_'), '', $url);
                    $url = str_replace(array('_x000A_', '_x000a_'), "\n", $url);
                    $is_multi = ($url !== '' && strpos($url, "\n") !== false);

                    // 不再按 title_is_type 强制去重：同名但链接不同的合集也正常入库
                    $data[$k]['title'] = $title;
                    $data[$k]['url'] = $url;
                    $data[$k]["is_type"] = $is_multi ? 6 : $is_type;
                    $data[$k]['is_pure'] = $is_multi ? 0 : 1;
                    if (count($preview) < 500) {
                        $preview[] = ['title' => $title, 'url' => $url, 'is_type' => $is_multi ? 6 : (int)$is_type];
                    }
                    $data[$k]['source_category_id'] = $source_category_id;
                    $data[$k]['description'] = $description;
                    $data[$k]['vod_content'] = $vod_content;
                    $data[$k]['remark'] = trim($remark);
                    $data[$k]['update_time'] = time();
                    $data[$k]['create_time'] = $create_time;
                    $i++;
                }

                // 预检模式（dry=1）：只解析、不写库，先让用户确认
                if (input('dry')) {
                    return jok('解析完成：可导入 ' . $i . ' 条，重复 ' . $dupCount . ' 条', [
                        'dry' => 1,
                        'list' => $preview,
                        'total' => $i,
                        'dup' => $dupCount,
                    ]);
                }

                $this->model->insertAll($data);
                if ($i == 0) {
                    return jok('无可导入的资源，请检查表格格式');
                }
                return jok('导入成功' . $i . '个资源', ['list' => $preview, 'total' => $i]);
            } catch (ValidateException $e) {
                return jerr($e->getMessage());
            }
        } catch (\Exception $error) {
            return jerr('上传文件失败，请检查你的文件！');
        }
    }



    /**
     * 导出
     *
     * @return void
     */
    public function excel()
    {
        $error = $this->access();
        if ($error) {
            return $error;
        }

        //查询数据
        $map = [];
        $filter = input('');
        foreach ($filter as $k => $v) {
            if ($k == 'filter') {
                $k = input('filter');
                $v = input('keyword');
            }
            if ($v === '' || $v === null) {
                continue;
            }
            if (array_key_exists($k, $this->searchFilter)) {
                switch ($this->searchFilter[$k]) {
                    case "like":
                        array_push($map, [$k, 'like', "%" . $v . "%"]);
                        break;
                    case "=":
                        array_push($map, [$k, '=', $v]);
                        break;
                    default:
                }
            }
        }

        $field = 'title,url,description,is_type,create_time,source_category_id';
        $dataList = $this->model->field($field)->where($map)->select();

        $catMap = [];
        foreach (\think\facade\Db::name('source_category')->field('source_category_id,name')->select()->toArray() as $c) {
            $catMap[(int)$c['source_category_id']] = $c['name'];
        }
        $typeNames = [0 => '夸克网盘', 1 => '阿里云盘', 2 => '百度网盘', 3 => 'UC网盘', 4 => '迅雷网盘', 5 => '移动云盘', 6 => '合集网盘', 7 => '本地', 9 => '其他网盘'];
        $rows = [];
        foreach ($dataList as $row) {
            $row = $row->toArray();
            $row['category_name'] = $catMap[(int)$row['source_category_id']] ?? '';
            $row['is_type_name'] = $typeNames[(int)$row['is_type']] ?? '其他网盘';
            $__ct = $row['create_time'];
            if (!empty($__ct) && !is_numeric($__ct)) {
                $__ct = strtotime($__ct);
            }
            $row['date'] = !empty($__ct) ? date('Y-m-d H:i:s', intval($__ct)) : '';
            $rows[] = $row;
        }

        $this->excelField = [
            'title' => '资源名称',
            'url' => '资源地址',
            'category_name' => '资源分类',
            'description' => '备注',
            'date' => '日期',
            'is_type_name' => '挂载网盘',
        ];
        $this->exportExcelData($rows);
    }

    /**
     * 日历用：按日期统计资源数量（打点）
     */
    public function dateCount()
    {
        $error = $this->access();
        if ($error) {
            return $error;
        }
        $rows = \think\facade\Db::name('source')
            ->where('is_delete', 0)
            ->field("DATE_FORMAT(FROM_UNIXTIME(create_time), '%Y-%m-%d') AS d, COUNT(*) AS c")
            ->group('d')
            ->select()
            ->toArray();

        $dates = [];
        $years = [];
        foreach ($rows as $r) {
            $d = (string) ($r['d'] ?? '');
            if ($d === '' || $d === '0000-00-00') {
                continue;
            }
            $dates[$d] = (int) $r['c'];
            $years[substr($d, 0, 4)] = (int) substr($d, 0, 4);
        }
        ksort($dates);
        rsort($years);
        return jok('ok', ['dates' => $dates, 'years' => array_values($years)]);
    }

    /**
     * 一键转存并分享夸克资源
     *
     * @return void
     */
    public function transfer()
    {
        $error = $this->access();
        if ($error) {
            return $error;
        }
        if (empty(input("type")) || empty(input("urls"))) {
            return jerr('参数不能为空');
        }

        $batchCatInput = input('source_category_id', 0);
        $batchCats = [];
        if (is_array($batchCatInput)) {
            foreach ($batchCatInput as $cid) {
                if (is_numeric($cid)) { $batchCats[(int)$cid] = (int)$cid; }
            }
            $batchCats = array_values($batchCats);
        } elseif (is_numeric($batchCatInput)) {
            $batchCats = [(int)$batchCatInput];
        }
        if (empty($batchCats)) { $batchCats = [0]; }
        $source_category_id = $batchCats[0];
        $batchRemark = trim((string)input('remark', ''));
        $batchDescription = trim((string)input('description', ''));
        $batchVodContent = trim((string)input('vod_content', ''));
        $batchTypeRaw = input('is_type', '');
        $batchTypes = [];
        if (is_array($batchTypeRaw)) {
            foreach ($batchTypeRaw as $tv) {
                if (is_numeric($tv) && (int)$tv >= 0) { $batchTypes[(int)$tv] = (int)$tv; }
            }
            $batchTypes = array_values($batchTypes);
        } elseif (is_numeric($batchTypeRaw) && (int)$batchTypeRaw >= 0) {
            $batchTypes = [(int)$batchTypeRaw];
        }
        // 空 = 按链接规则自动识别；选 1 个 = 覆盖为该类型；选多个 = 合集(6)
        $batchTypeInput = count($batchTypes) === 1 ? $batchTypes[0] : (count($batchTypes) > 1 ? 6 : -1);
        $batchTypeSet = ($batchTypeInput >= 0);
        $allData = parseImportRows(input("urls"));
        // 按「资源分类」列匹配分类 ID
        $__catMap = [];
        foreach (\think\facade\Db::name('source_category')->field('source_category_id,name')->select()->toArray() as $__c) {
            $__catMap[trim((string)$__c['name'])] = (int)$__c['source_category_id'];
        }
        $__expanded = [];
        foreach ($allData as $__row) {
            if (!empty($__row['category_name']) && isset($__catMap[$__row['category_name']])) {
                $__row['source_category_id'] = $__catMap[$__row['category_name']];
            }
            if ($batchRemark !== '') {
                $__row['remark'] = $batchRemark;
            }
            if ($batchDescription !== '') {
                $__row['description'] = $batchDescription;
            }
            if ($batchVodContent !== '') {
                $__row['vod_content'] = $batchVodContent;
            }
            if ($batchTypeSet) {
                $__row['is_type_override'] = (int)$batchTypeInput;
            }
            // 分类多选：同一资源为每个所选分类各入库一条
            $catsForRow = $batchCats;
            if (count($batchCats) === 1 && $batchCats[0] === 0 && !empty($__row['source_category_id'])) {
                $catsForRow = [(int)$__row['source_category_id']];
            }
            foreach ($catsForRow as $cid) {
                $__copy = $__row;
                $__copy['source_category_id'] = $cid;
                $__expanded[] = $__copy;
            }
        }
        $allData = $__expanded;

        $__type = (int) input("type");
        $__count = count($allData);
        if ($__count <= 0) {
            return jerr('未解析到有效资源，请检查输入格式');
        }

        // 先建日志拿到 id：前端拿它轮询进度，payload 存原始数据供重试
        $__logModel = new SourceLogModel();
        $__logName  = ($__type == 2) ? '批量转存他人链接' : '批量转入链接';
        $__payload  = json_encode([
            'type'  => ($__type == 2) ? 'transfer' : 'import',
            'cat'   => (int) $source_category_id,
            'total' => $__count,
            'rows'  => $allData,
        ], JSON_UNESCAPED_UNICODE);
        $__logId = (int) $__logModel->addLog($__logName, $__count, $__payload);

        // 常驻 worker 保活（容器内无 cron，这里兜底拉起；worker 内部有单实例锁）
        try {
            \util\WorkerKeeper::ensure($__type == 2 ? 'transfer' : 'import');
        } catch (\Throwable $e) {
        }

        // 任务已入库，由常驻 CLI worker（script/transfer_worker.php，cron 保活）接手
        // 转存（type=2）单线程串行，直接导入（type=1）独立 worker 并行，都不受 php-fpm 100 秒限制
        $__ahead = 0;
        if ($__type == 2) {
            $__ahead = (int) \think\facade\Db::name('source_log')
                ->where('status', 0)
                ->where('source_log_id', '<', $__logId)
                ->where('payload', 'like', '%"type":"transfer"%')
                ->count();
            if ($__ahead > 0) {
                $__logModel->where('source_log_id', $__logId)->update([
                    'fail_dec' => '排队中：前面还有 ' . $__ahead . ' 个转存任务',
                ]);
            }
        }

        return jok('已提交任务，后台开始处理，共 ' . $__count . ' 条', [
            'total' => $__count,
            'source_log_id' => $__logId,
            'queued' => ($__type == 2 && $__ahead > 0),
            'queue_ahead' => $__ahead,
        ]);
    }

    /**
     * 全部转存 
     * @return void
     */
    public function transferAll()
    {
        $error = $this->access();
        if ($error) {
            return $error;
        }
        if (empty(input('source_category_id'))) {
            return jerr('参数异常');
        }
        $__cat = (int) input('source_category_id');

        // 建日志后交给常驻 worker（payload 只放参数，数据由 worker 自己查）
        $__logModel = new SourceLogModel();
        $__payload = json_encode([
            'type'  => 'transferall',
            'cat'   => $__cat,
            'total' => 0,
            'rows'  => [],
        ], JSON_UNESCAPED_UNICODE);
        $__logId = (int) $__logModel->addLog('按分类全量转存', 0, $__payload);

        try {
            \util\WorkerKeeper::ensure('transfer');
        } catch (\Throwable $e) {
        }

        return jok('已提交任务，后台开始处理', [
            'source_log_id' => $__logId,
            'total' => 0,
        ]);
    }

    /**
     * 获取夸克网盘文件夹
     *
     * @return void
     */
    public function getFiles()
    {
        $error = $this->access();
        if ($error) {
            return $error;
        }
        $quarkPlugin = new QuarkPlugin();
        $result = $quarkPlugin->getFiles(input('type') ?? 0, input('pdir_fid') ?? 0);

        if ($result['code'] != 200) {
            return jerr($result['message']);
        }
        return jok('获取成功', $result['data']);
    }
}
