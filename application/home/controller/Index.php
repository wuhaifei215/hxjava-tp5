<?php
// +----------------------------------------------------------------------
// | 前台首页
// +----------------------------------------------------------------------

namespace app\home\controller;

class Index extends Base
{
    /**
     * 首页
     */
    public function index()
    {
        $this->assign('title', '首页');
        return $this->fetch();
    }
    
    /**
     * 费率说明
     */
    public function rate()
    {
        $this->assign('title', '费率说明');
        return $this->fetch();
    }
    
    /**
     * 下载中心
     */
    public function download()
    {
        $this->assign('title', '下载中心');
        return $this->fetch();
    }
    
    /**
     * 联系我们
     */
    public function contact()
    {
        $this->assign('title', '联系我们');
        return $this->fetch();
    }
    
    /**
     * 常见问题
     */
    public function faq()
    {
        $this->assign('title', '常见问题');
        return $this->fetch();
    }
    
    /**
     * 产品介绍
     */
    public function introduce()
    {
        $this->assign('title', '产品介绍');
        return $this->fetch();
    }
    
    /**
     * 安全说明
     */
    public function safe()
    {
        $this->assign('title', '安全保障');
        return $this->fetch();
    }
    
    /**
     * 演示页面
     */
    public function demo()
    {
        return $this->fetch();
    }
    
    /**
     * 注册协议
     */
    public function agreement()
    {
        $this->assign('title', '注册协议');
        return $this->fetch();
    }
    
    /**
     * 隐私政策
     */
    public function privacy()
    {
        $this->assign('title', '隐私政策');
        return $this->fetch();
    }
    
    /**
     * 服务条款
     */
    public function terms()
    {
        $this->assign('title', '服务条款');
        return $this->fetch();
    }
}
