<?php
// +----------------------------------------------------------------------
// | 首页控制器
// +----------------------------------------------------------------------

namespace app\index\controller;

use think\Controller;

class Index extends Controller
{
    /**
     * 首页
     */
    public function index()
    {
        return 'ThinkPHP 5.1 Payment Platform - Index';
    }
}
