<?php
// +----------------------------------------------------------------------
// | 首页控制器
// +----------------------------------------------------------------------

namespace app\index\controller;

use think\Controller;

/**
 * 首页控制器
 */
class Index extends Controller
{
    /**
     * 首页
     */
    public function index()
    {
        return $this->fetch();
    }
}
