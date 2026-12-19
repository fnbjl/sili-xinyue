<?php

namespace app\admin\controller;

use think\App;
use think\facade\Filesystem;
use app\admin\QfShop;
use app\model\Feedback as FeedbackModel;

class Feedback extends QfShop
{
    public function __construct(App $app)
    {
        parent::__construct($app);
        //查询列表时允许的字段
        $this->selectList = "*";
        //查询详情时允许的字段
        $this->selectDetail = "*";
        $this->model = new FeedbackModel();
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
        //从请求中获取排序方式
        $order = $this->getorderfromRequest();
        //设置Model中的 per_page
        $this->setGetListPerPage();
        //查询数据
        $dataList = $this->model->getListByPage($map, $order, $this->selectList);
        return jok('数据获取成功', $dataList);
    }

    /**
     * 读取需求汇总邮件授权码（后台「用户需求」页面使用）
     */
    public function getMailConfig()
    {
        $error = $this->access();
        if ($error) {
            return $error;
        }
        $code = '';
        try {
            $code = (string) \think\facade\Db::name('conf')->where('conf_key', 'mail_auth_code')->value('conf_value');
        } catch (\Throwable $e) {
        }
        return jok('', ['mail_auth_code' => $code]);
    }

    /**
     * 保存需求汇总邮件授权码（存 qf_conf，不写死在配置文件）
     */
    public function saveMailConfig()
    {
        $error = $this->access();
        if ($error) {
            return $error;
        }
        $code = trim((string) input('post.mail_auth_code', ''));
        try {
            $row = \think\facade\Db::name('conf')->where('conf_key', 'mail_auth_code')->find();
            if ($row) {
                \think\facade\Db::name('conf')->where('conf_key', 'mail_auth_code')->update([
                    'conf_value' => $code,
                    'conf_updatetime' => time(),
                ]);
            } else {
                \think\facade\Db::name('conf')->insert([
                    'conf_key' => 'mail_auth_code',
                    'conf_value' => $code,
                    'conf_title' => '邮件授权码',
                    'conf_desc' => '用户需求汇总邮件发信邮箱的 SMTP 授权码',
                    'conf_status' => 0,
                    'conf_type' => 4,
                    'conf_sort' => 0,
                    'conf_system' => 0,
                    'conf_createtime' => time(),
                    'conf_updatetime' => time(),
                ]);
            }
        } catch (\Throwable $e) {
            return jerr('保存失败：' . $e->getMessage());
        }
        return jok('授权码已保存');
    }
}
