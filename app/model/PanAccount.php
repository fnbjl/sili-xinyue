<?php

namespace app\model;

/**
 * 网盘账号（多账号 + 优先级）
 */
class PanAccount extends QfShop
{
    protected $pk = 'account_id';

    /** 网盘类型 -> 配置键 */
    public static $panKeys = [
        0 => 'quark_cookie',
        1 => 'Authorization',
        2 => 'baidu_cookie',
        3 => 'uc_cookie',
        4 => 'xunlei_cookie',
        5 => 'mobile_cookie',
    ];

    /** 网盘类型名称 */
    public static $panNames = [
        0 => '夸克网盘',
        1 => '阿里云盘',
        2 => '百度网盘',
        3 => 'UC网盘',
        4 => '迅雷网盘',
        5 => '移动云盘',
    ];

    /**
     * 取某网盘优先级最高的可用账号（sort 越小越优先）
     */
    public static function pick($panType)
    {
        try {
            return self::where('pan_type', (int)$panType)
                ->where('status', 0)
                ->order('sort asc, account_id asc')
                ->find();
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * 把各网盘优先级最高的账号凭据覆盖到 qfshop 配置，供转存/盘类使用
     */
    public static function applyToConfig()
    {
        try {
            $qf = config('qfshop');
            if (!is_array($qf)) {
                $qf = [];
            }
            $changed = false;
            foreach (self::$panKeys as $type => $key) {
                $acc = self::pick($type);
                if ($acc && trim((string)$acc['credential']) !== '') {
                    $qf[$key] = $acc['credential'];
                    $changed = true;
                }
            }
            if ($changed) {
                config(['qfshop' => $qf]); // 注意：本环境 config('a.b', $v) 不生效，必须用数组形式
            }
        } catch (\Throwable $e) {
        }
    }
}
