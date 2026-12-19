<?php

namespace netdisk;

class Transfer
{
    public function __construct()
    {
        // 原 Open 类的构造函数内容
        $this->url = ""; // 资源地址
        $this->expired_type = 1; //有效期 1分享永久 2临时
        $this->ad_fid = ""; //夸克专用 - 分享时带上这个文件的fid
        $this->code = ""; //分享码
        $this->isType = 0; //0 转存并分享后的资源信息  1直接获取资源信息 
    }

    public function getFiles($type = 0, $pdir_fid = 0)
    {
        if ($type == 1) {
            //阿里
            $pan = new \netdisk\pan\AlipanPan();
            return $pan->getFiles($pdir_fid);
        } else if ($type == 2) {
            //百度网盘
            $pan = new \netdisk\pan\BaiduPan();
            return $pan->getFiles($pdir_fid);
        } else if ($type == 3) {
            //UC
            $pan = new \netdisk\pan\UcPan();
            return $pan->getFiles($pdir_fid);
        } else if ($type == 4) {
            //迅雷
            $pan = new \netdisk\pan\XunleiPan();
            return $pan->getFiles($pdir_fid);
        } else {
            //夸克
            $pan = new \netdisk\pan\QuarkPan();
            return $pan->getFiles($pdir_fid);
        }
    }

    public function transfer($urlData = [])
    {
        $url = $urlData['url'] ?? '';
        $config = [
            'isType' => $urlData['isType'] ?? input('isType') ?? 0,
            'url' => $url,
            'code' => $urlData['code'] ?? input('code') ?? '',
            'expired_type' => $urlData['expired_type'] ?? input('expired_type') ?? 1,
            'expire_days' => $urlData['expire_days'] ?? input('expire_days') ?? 0,
            'ad_fid' => $urlData['ad_fid'] ?? input('ad_fid') ?? "",
            'stoken' => $urlData['stoken'] ?? '',
        ];

        if (strpos($url, '?entry=') !== false) {
            $entry = preg_match('/\?entry=([^&]+)/', $url, $matches) ? $matches[1] : '';
            $url = preg_match('/.*(?=\?entry=)/', $url, $matches) ? $matches[0] : '';
        }

        $substring = strstr($url, 's/');
        if ($substring !== false) {
            $pwd_id = substr($substring, 2); // 去除 's/' 部分
        } elseif (strpos($url, '139.com') !== false) {
            // 移动云盘：/w/i/<id> 或 /m/i?<id>
            if (preg_match('#/i/([A-Za-z0-9]+)#', $url, $m)) {
                $pwd_id = $m[1];
            } elseif (preg_match('#/i\?([A-Za-z0-9]+)#', $url, $m2)) {
                $pwd_id = $m2[1];
            } else {
                $pwd_id = md5($url);
            }
        } else {
            return jerr2("资源地址格式有误");
        }

        $patterns = [
            'pan.quark.cn' => 0,
            'www.alipan.com' => 1,
            'www.aliyundrive.com' => 1,
            'pan.baidu.com' => 2,
            'drive.uc.cn' => 3,
            'fast.uc.cn' => 3,
            'pan.xunlei.com' => 4,
            'yun.139.com' => 5,
            'caiyun.139.com' => 5,
        ];

        $url_type = -1;  // 默认值为 -1
        foreach ($patterns as $pattern => $type) {
            if (strpos($url, $pattern) !== false) {
                $url_type = $type;
                break;  // 一旦匹配成功，退出循环
            }
        }

        $this->url = $url;

        if ($url_type == 0) {
            //夸克
            $pan = new \netdisk\pan\QuarkPan($config);
            return $pan->transfer(strtok($pwd_id, '#'));
        } else if ($url_type == 1) {
            //阿里
            $pan = new \netdisk\pan\AlipanPan($config);
            return $pan->transfer(strtok($pwd_id, '#'));
        } else if ($url_type == 2) {
            //百度网盘
            $pan = new \netdisk\pan\BaiduPan($config);
            return $pan->transfer(strtok($pwd_id, '#'));
        } else if ($url_type == 3) {
            //UC
            $pan = new \netdisk\pan\UcPan($config);
            return $pan->transfer(strtok($pwd_id, '#'));
        } else if ($url_type == 4) {
            //迅雷
            $pan = new \netdisk\pan\XunleiPan($config);
            return $pan->transfer(strtok($pwd_id, '#'));
        } else if ($url_type == 5) {
            // 移动云盘：直接导入仅做有效性校验（走盘搜测活），暂不做转存
            if ((int)$config['isType'] === 1) {
                $status = self::checkByPanport($url);
                if ($status !== 'ok') {
                    return jerr2($status === 'bad' ? '资源已失效' : '资源校验失败，请稍后重试');
                }
                $title = '移动云盘 ' . $pwd_id;
                return jok2('检验成功', [
                    'title' => $title,
                    'share_url' => $url,
                    'code' => $this->code,
                    'stoken' => ''
                ]);
            }
            return jerr2('移动云盘暂不支持转存，请改用「直接导入」');
        } else {
            return jerr2("资源地址格式有误");
        }
    }

    /**
     * 用盘搜 link_check 校验移动云盘链接
     */
    public static function checkByPanport($url)
    {
        try {
            $line = \think\facade\Db::name('api_list')
                ->where('status', 1)
                ->where('pantype', 0)
                ->where('url', 'like', '%/openapi/%')
                ->order('weight desc')
                ->find();
            if (empty($line)) {
                return 'unknown';
            }
            $baseUrl = preg_replace('#/openapi/.*$#', '', $line['url']);
            $headers = json_decode($line['headers'], true);
            $hdrs = ['Content-Type: application/json'];
            foreach ((array)$headers as $k => $v) {
                $hdrs[] = $k . ': ' . $v;
            }
            $payload = json_encode([
                'items' => [['key' => 'k1', 'type' => 'mobile', 'url' => $url, 'pwd' => '']]
            ], JSON_UNESCAPED_UNICODE);
            $ch = curl_init($baseUrl . '/openapi/link_check');
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $payload,
                CURLOPT_HTTPHEADER => $hdrs,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 20
            ]);
            $res = curl_exec($ch);
            curl_close($ch);
            $rd = json_decode($res, true);
            return isset($rd['data']['results']['k1']['status']) ? $rd['data']['results']['k1']['status'] : 'unknown';
        } catch (\Throwable $e) {
            return 'unknown';
        }
    }


    public function deletepdirFid($type = 0, $filelist)
    {
        if ($type == 1) {
            //阿里
            $pan = new \netdisk\pan\AlipanPan();
            return $pan->deletepdirFid($filelist);
        } else if ($type == 2) {
            //百度网盘
            $pan = new \netdisk\pan\BaiduPan();
            return $pan->deletepdirFid($filelist);
        } else if ($type == 3) {
            //UC
            $pan = new \netdisk\pan\UcPan();
            return $pan->deletepdirFid($filelist);
        } else if ($type == 4) {
            //迅雷
            $pan = new \netdisk\pan\XunleiPan();
            return $pan->deletepdirFid($filelist);
        } else {
            //夸克
            $pan = new \netdisk\pan\QuarkPan();
            return $pan->deletepdirFid($filelist);
        }
    }
}
