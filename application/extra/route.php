<?php
// +----------------------------------------------------------------------
// | 路由配置文件
// +----------------------------------------------------------------------

return [
    // 支付相关路由
    'pay/create' => 'pay/create/index',
    'pay/callback/:code' => 'pay/callback/index',
    
    // API路由
    'api/pay' => 'pay/pay/index',
    'api/notify/:code' => 'pay/notify/index',
    
    // 管理后台
    'admin' => 'admin/index/index',
    'admin/user' => 'admin/user/index',
    'admin/order' => 'admin/order/index',
    'admin/channel' => 'admin/channel/index',
    
    // 商户后台
    'home' => 'home/index/index',
    'home/order' => 'home/order/index',
    'home/withdraw' => 'home/withdraw/index',
    
    // 用户路由
    'user' => 'user/index/index',
    'user/login' => 'user/login/index',
    'user/register' => 'user/register/index',
];
