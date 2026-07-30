<?php
// +----------------------------------------------------------------------
// | 缓存配置
// +----------------------------------------------------------------------

use think\facade\Env;

return [
    // 默认缓存驱动
    'default' => Env::get('CACHE_DRIVER', 'redis'),
    
    // 缓存连接配置
    'stores' => [
        // Redis缓存
        'redis' => [
            'type' => 'redis',
            'host' => Env::get('REDIS_HOST', '127.0.0.1'),
            'port' => Env::get('REDIS_PORT', 6379),
            'password' => Env::get('REDIS_PWD', ''),
            'select' => Env::get('REDIS_SELECT', 0),
            'timeout' => 0,
            'expire' => 0,
            'persistent' => false,
            'prefix' => 'hxjava:',
            'serialize' => ['serialize', 'unserialize'],
        ],
        
        // 文件缓存
        'file' => [
            'type' => 'file',
            'path' => '',
            'expire' => 0,
            'prefix' => 'hxjava:',
            'serialize' => ['serialize', 'unserialize'],
        ],
        
        // 内存缓存
        'wincache' => [
            'type' => 'wincache',
            'prefix' => 'hxjava:',
            'expire' => 0,
        ],
    ],
];
