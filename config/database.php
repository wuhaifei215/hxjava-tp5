<?php
// +----------------------------------------------------------------------
// | 数据库配置
// +----------------------------------------------------------------------

use think\facade\Env;

return [
    // 数据库类型
    'type' => Env::get('DB_TYPE', 'mysql'),
    
    // 服务器地址
    'hostname' => Env::get('DB_HOST', '127.0.0.1'),
    
    // 数据库名
    'database' => Env::get('DB_NAME', 'hxjava'),
    
    // 用户名
    'username' => Env::get('DB_USER', 'root'),
    
    // 密码
    'password' => Env::get('DB_PWD', ''),
    
    // 端口
    'port' => Env::get('DB_PORT', '3306'),
    
    // 连接参数
    'params' => [
        \PDO::ATTR_TIMEOUT => 30,
        \PDO::ATTR_EMULATE_PREPARES => true,
    ],
    
    // 数据库编码
    'charset' => 'utf8',
    
    // 表前缀
    'prefix' => Env::get('DB_PREFIX', 'pay_'),
    
    // 断线重连
    'break_reconnect' => true,
    
    // 开启自动时间戳
    'auto_timestamp' => false,
    
    // 时间戳格式
    'datetime_format' => false,
    
    // 查询结果集类型
    'resultset_type' => 'array',
    
    // 是否开启自动换行
    'auto_cache' => false,
    
    // 缓存时间
    'cache_time' => 60,
    
    // 主从分离
    'rw_separate' => Env::get('DB_RW_SEPARATE', false),
    
    // 分布式数据库
    'deploy' => Env::get('DB_DEPLOY_TYPE', 0),
];
