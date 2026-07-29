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
     * 服务条款
     */
    public function terms()
    {
        return $this->fetch();
    }
    
    /**
     * 隐私政策
     */
    public function privacy()
    {
        return $this->fetch();
    }
}
