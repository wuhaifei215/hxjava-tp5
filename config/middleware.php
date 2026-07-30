<?php
// +----------------------------------------------------------------------
// | 中间件配置
// +----------------------------------------------------------------------

return [
    // 别名配置
    'alias' => [
        'Auth' => app\common\middleware\Auth::class,
        'CORS' => app\common\middleware\CORS::class,
        'Log' => app\common\middleware\RequestLog::class,
    ],
    
    // 全局中间件
    'middleware' => [
        // 请求日志
        \app\common\middleware\RequestLog::class,
        
        // CORS跨域
        \app\common\middleware\CORS::class,
    ],
    
    // 应用中间件分组
    'groups' => [
        // API接口组
        'api' => [
            \app\common\middleware\CORS::class,
        ],
        
        // 后台管理组
        'admin' => [
            \app\common\middleware\Auth::class,
        ],
    ],
];
