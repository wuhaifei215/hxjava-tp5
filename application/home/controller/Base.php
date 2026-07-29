<?php
// +----------------------------------------------------------------------
// | 前台模块基类
// +----------------------------------------------------------------------

namespace app\home\controller;

use think\Controller;

class Base extends Controller
{
    public function __construct()
    {
        parent::__construct();
        
        // 获取网站配置
        $config = \think\Db::name('Websiteconfig')->where(['websiteid' => 0])->find();
        $this->assign('config', $config);
    }
}
