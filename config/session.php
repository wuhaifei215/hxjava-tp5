<?php
// +----------------------------------------------------------------------
// | 会话配置
// +----------------------------------------------------------------------

use think\facade\Env;

return [
    // 使用Redis存储Session
    'type' => Env::get('SESSION_TYPE', 'redis'),
    
    // Session前缀
    'prefix' => 'hxjava:session:',
    
    // Session过期时间 (秒)
    'expire' => Env::get('SESSION_EXPIRE', 7200),
    
    // 自动启动Session
    'auto_start' => true,
    
    // Cookie配置
    'cookie' => [
        'expire' => Env::get('SESSION_EXPIRE', 7200),
        'path' => '/',
        'domain' => '',
        'secure' => false,
        'httponly' => true,
        'samesite' => '',
    ],
    
    // Redis配置
    'redis' => [
        'host' => Env::get('REDIS_HOST', '127.0.0.1'),
        'port' => Env::get('REDIS_PORT', 6379),
        'password' => Env::get('REDIS_PWD', ''),
        'select' => Env::get('REDIS_SELECT', 1),
        'timeout' => 0,
        'expire' => 0,
        'persistent' => false,
        'prefix' => 'hxjava:session:',
    ],
    
    // Session变量前缀
    'var_session_id' => '',
    
    // 跨域请求
    'use_trans_sid' => false,
];
