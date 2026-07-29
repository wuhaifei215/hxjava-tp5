<?php
// +----------------------------------------------------------------------
// | 后台首页控制器
// +----------------------------------------------------------------------

namespace app\admin\controller;

class Index extends Base
{
    /**
     * 后台首页
     */
    public function index()
    {
        return $this->fetch();
    }
}
