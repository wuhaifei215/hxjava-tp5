<?php
// +----------------------------------------------------------------------
// | 队列配置
// +----------------------------------------------------------------------

use think\facade\Env;

return [
    // 驱动类型
    'connector' => 'redis',
    
    // Redis配置
    'redis' => [
        'host' => Env::get('REDIS_HOST', '127.0.0.1'),
        'port' => Env::get('REDIS_PORT', 6379),
        'password' => Env::get('REDIS_PWD', ''),
        'select' => Env::get('REDIS_SELECT', 2),
        'timeout' => 0,
        'expire' => 0,
        'persistent' => false,
        'queue' => 'hxjava_queue',
        'prefix' => 'hxjava:queue:',
    ],
    
    // 任务失败后重试次数
    'failed' => [
        'max_retries' => 3,
        'retry_delay' => 60,
    ],
    
    // 消费数量
    'consumer' => [
        'num' => 3,
    ],
];
