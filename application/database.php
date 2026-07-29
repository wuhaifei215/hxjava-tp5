<?php
// +----------------------------------------------------------------------
// | 数据库配置
// +----------------------------------------------------------------------

return [
    // 数据库类型
    'type' => env('DB_TYPE', 'mysql'),
    
    // 服务器地址
    'hostname' => env('DB_HOST', '127.0.0.1'),
    
    // 数据库名
    'database' => env('DB_NAME', 'hxjava'),
    
    // 用户名
    'username' => env('DB_USER', 'root'),
    
    // 密码
    'password' => env('DB_PWD', ''),
    
    // 端口
    'hostport' => env('DB_PORT', '3306'),
    
    // 连接参数
    'params' => [],
    
    // 数据库编码
    'charset' => 'utf8mb4',
    
    // 数据库表前缀
    'prefix' => env('DB_PREFIX', 'pay_'),
    
    // 数据库调试
    'debug' => true,
    
    // 数据库部署方式
    'deploy' => env('DB_DEPLOY_TYPE', 0),
    
    // 数据库读写是否分离
    'rw_separate' => env('DB_RW_SEPARATE', false),
    
    // 主服务器数量
    'master_num' => env('DB_MASTER_NUM', 1),
    
    // 从服务器序号
    'slave_no' => env('DB_SLAVE_NO', ''),
    
    // 是否自动转换字段
    'fields_strict' => true,
    
    // 是否需要断开重连
    'break_reconnect' => false,
    
    // 字段缓存路径
    'schema_cache_path' => '',
    
    // 数据集返回类型
    'resultset_type' => 'array',
    
    // 自动时间戳
    'auto_timestamp' => false,
    
    // 时间戳字段
    'create_time' => 'create_time',
    'update_time' => 'update_time',
    
    // 软删除
    'delete_time' => 'delete_time',
    
    // 断线重连
    'break_reconnect' => true,
    
    // 字段类型强制转换
    'typecast' => [],
];
