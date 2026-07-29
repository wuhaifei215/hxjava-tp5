<?php
// +----------------------------------------------------------------------
// | 数据库配置文件
// +----------------------------------------------------------------------

// 从 .env 文件加载环境变量
$envFile = dirname(__DIR__) . '/.env';
$env = [];

if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) continue;
        if (strpos($line, '=') !== false) {
            list($key, $value) = explode('=', $line, 2);
            $env[trim($key)] = trim($value);
        }
    }
}

return [
    // 数据库类型
    'type' => $env['DB_TYPE'] ?? 'mysql',
    
    // 服务器地址
    'hostname' => $env['DB_HOST'] ?? '127.0.0.1',
    
    // 数据库名
    'database' => $env['DB_NAME'] ?? '',
    
    // 用户名
    'username' => $env['DB_USER'] ?? '',
    
    // 密码
    'password' => $env['DB_PWD'] ?? '',
    
    // 端口
    'hostport' => $env['DB_PORT'] ?? '3306',
    
    // 表前缀
    'prefix' => $env['DB_PREFIX'] ?? 'pay_',
    
    // 数据库连接参数
    'params' => [],
    
    // 数据库编码
    'charset' => 'utf8',
    
    // 主从配置
    'deploy' => $env['DB_DEPLOY_TYPE'] ?? 0,
    
    // 主从分离
    'rw_separate' => $env['DB_RW_SEPARATE'] ?? false,
    
    // 主服务器数量
    'master_num' => $env['DB_MASTER_NUM'] ?? 1,
    
    // 指定从服务器序号
    'slave_no' => $env['DB_SLAVE_NO'] ?? 0,
    
    // 自动写入时间戳
    'auto_timestamp' => false,
    
    // 时间戳格式
    'datetime_format' => 'Y-m-d H:i:s',
    
    // 是否SQL过滤
    'sql_filter' => true,
    
    // 断线重连
    'break_reconnect' => true,
    
    // Redis配置
    'redis' => [
        'host' => $env['REDIS_HOST'] ?? '127.0.0.1',
        'port' => $env['REDIS_PORT'] ?? 6379,
        'password' => $env['REDIS_PWD'] ?? '',
        'select' => $env['REDIS_SELECT'] ?? 0,
        'timeout' => 0,
        'expire' => 0,
        'persistent' => false,
        'prefix' => '',
    ],
];
