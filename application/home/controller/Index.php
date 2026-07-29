<?php
// +----------------------------------------------------------------------
// | 商户前台首页控制器
// +----------------------------------------------------------------------

namespace app\home\controller;

class Index extends Base
{
    /**
     * 首页（跳转到登录）
     */
    public function index()
    {
        $domain = config('domain') ?: 'localhost';
        $protocol = is_https() ? 'https' : 'http';
        $url = $protocol . '://' . $domain . '/user/login.html';
        header('Location: ' . $url);
        exit;
    }
    
    /**
     * 费率说明
     */
    public function rate()
    {
        return $this->fetch();
    }
    
    /**
     * 下载中心
     */
    public function download()
    {
        return $this->fetch();
    }
    
    /**
     * 联系我们
     */
    public function contact()
    {
        return $this->fetch();
    }
    
    /**
     * 生成二维码
     */
    public function generateQrcode()
    {
        $str = input('str', '', 'urldecode,htmlspecialchars_decode');
        
        if (empty($str)) {
            exit('请输入要生成二维码的字符串！');
        }
        
        vendor('phpqrcode.phpqrcode');
        
        header('Content-type: image/png');
        \QRcode::png($str, false, "L", 10, 1);
        exit;
    }
}
