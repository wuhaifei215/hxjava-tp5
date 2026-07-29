<?php
// +----------------------------------------------------------------------
// | 数据库配置文件
// +----------------------------------------------------------------------

// 从 .env 文件加载环境变量
$envFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env';
$env = [];

if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if (empty($line) || $line[0] === '#') continue;
        if (strpos($line, '=') !== false) {
            $parts = explode('=', $line, 2);
            if (count($parts) === 2) {
                $key = trim($parts[0]);
                $value = trim($parts[1]);
                $env[$key] = $value;
            }
        }
    }
}

return [
    // 数据库类型
    'type' => isset($env['DB_TYPE']) ? $env['DB_TYPE'] : 'mysql',
    
    // 服务器地址
    'hostname' => isset($env['DB_HOST']) ? $env['DB_HOST'] : '127.0.0.1',
    
    // 数据库名
    'database' => isset($env['DB_NAME']) ? $env['DB_NAME'] : '',
    
    // 用户名
    'username' => isset($env['DB_USER']) ? $env['DB_USER'] : '',
    
    // 密码
    'password' => isset($env['DB_PWD']) ? $env['DB_PWD'] : '',
    
    // 端口
    'hostport' => isset($env['DB_PORT']) ? $env['DB_PORT'] : '3306',
    
    // 表前缀
    'prefix' => isset($env['DB_PREFIX']) ? $env['DB_PREFIX'] : 'pay_',
    
    // 数据库连接参数
    'params' => [],
    
    // 数据库编码
    'charset' => 'utf8',
    
    // 主从配置
    'deploy' => isset($env['DB_DEPLOY_TYPE']) ? intval($env['DB_DEPLOY_TYPE']) : 0,
    
    // 主从分离
    'rw_separate' => isset($env['DB_RW_SEPARATE']) && $env['DB_RW_SEPARATE'] === 'true',
    
    // 主服务器数量
    'master_num' => isset($env['DB_MASTER_NUM']) ? intval($env['DB_MASTER_NUM']) : 1,
    
    // 指定从服务器序号
    'slave_no' => isset($env['DB_SLAVE_NO']) ? intval($env['DB_SLAVE_NO']) : 0,
    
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
        'host' => isset($env['REDIS_HOST']) ? $env['REDIS_HOST'] : '127.0.0.1',
        'port' => isset($env['REDIS_PORT']) ? intval($env['REDIS_PORT']) : 6379,
        'password' => isset($env['REDIS_PWD']) ? $env['REDIS_PWD'] : '',
        'select' => isset($env['REDIS_SELECT']) ? intval($env['REDIS_SELECT']) : 0,
        'timeout' => 0,
        'expire' => 0,
        'persistent' => false,
        'prefix' => '',
    ],
];
