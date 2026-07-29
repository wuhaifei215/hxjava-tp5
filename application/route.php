<?php
// +----------------------------------------------------------------------
// | 路由配置
// +----------------------------------------------------------------------

use think\Route;

return [
    // 后台路由
    'admin' => 'admin/index/index',
    'admin/:controller' => 'admin/:controller/index',
    'admin/:controller/:action' => 'admin/:controller/:action',
    
    // 商户路由
    'user' => 'user/index/index',
    'user/:controller' => 'user/:controller/index',
    'user/:controller/:action' => 'user/:controller/:action',
    
    // 支付路由
    'payment/:controller' => 'payment/:controller/index',
    'payment/:controller/:action' => 'payment/:controller/:action',
    
    // API路由
    'api/:controller' => 'api/:controller/index',
    'api/:controller/:action' => 'api/:controller/:action',
    
    // 首页路由
    '/' => 'admin/index/index',
];
