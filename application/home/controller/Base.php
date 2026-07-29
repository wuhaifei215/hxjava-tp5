<?php
// +----------------------------------------------------------------------
// | 前台基础控制器
// +----------------------------------------------------------------------

namespace app\home\controller;

use think\Controller;
use think\Db;

class Base extends Controller
{
    protected $siteconfig;
    protected $style;
    
    public function __construct()
    {
        parent::__construct();
        
        // 获取网站配置
        $this->siteconfig = Db::name('websiteconfig')->where(['websiteid' => 0])->find();
        
        // 获取模板
        $theme = Db::name('template')->where(['is_default' => 1])->value('theme') ?: 'default';
        $this->style = '/static/theme/' . $theme . '/';
        
        // 公共变量
        $this->assign([
            'style' => $this->style,
            'siteconfig' => $this->siteconfig,
            'sitename' => $this->siteconfig['websitename'] ?? '',
            'logo' => $this->siteconfig['logo'] ?? '',
        ]);
    }
}
