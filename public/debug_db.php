<?php
/**
 * 数据库配置调试脚本
 */

header('Content-Type: text/html; charset=utf-8');

echo "<!DOCTYPE html>
<html>
<head>
    <title>数据库配置调试</title>
    <style>
        body { font-family: Consolas; max-width: 900px; margin: 50px auto; padding: 20px; background: #1e1e1e; color: #d4d4d4; }
        pre { background: #2d2d2d; padding: 15px; border-radius: 5px; }
        .ok { color: #4ec9b0; }
        .fail { color: #f44747; }
        .info { color: #569cd6; }
        h1 { color: #4ec9b0; }
    </style>
</head>
<body>
    <h1>数据库配置调试</h1>
    <pre>";

echo "<span class='info'>[1] 当前工作目录:</span> " . getcwd() . "\n";
echo "<span class='info'>[2] __DIR__:</span> " . __DIR__ . "\n";

$baseDir = dirname(__DIR__);
echo "<span class='info'>[3] 项目根目录:</span> " . $baseDir . "\n";

$envFile = $baseDir . DIRECTORY_SEPARATOR . '.env';
echo "<span class='info'>[4] .env 文件路径:</span> " . $envFile . "\n";
echo "<span class='info'>[5] .env 文件存在:</span> " . (file_exists($envFile) ? '是' : '否') . "\n";

if (file_exists($envFile)) {
    echo "<span class='ok'>[OK] .env 文件存在</span>\n";
    
    // 读取 .env 内容
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    echo "<span class='info'>[6] .env 文件行数:</span> " . count($lines) . "\n";
    
    $env = [];
    echo "\n<span class='info'>[7] 解析 DB 配置:</span>\n";
    foreach ($lines as $i => $line) {
        $line = trim($line);
        if (empty($line) || $line[0] === '#') continue;
        
        if (strpos($line, '=') !== false) {
            $parts = explode('=', $line, 2);
            if (count($parts) === 2) {
                $key = trim($parts[0]);
                $value = trim($parts[1]);
                $env[$key] = $value;
                
                // 只显示 DB 相关配置
                if (stripos($key, 'DB_') !== false || stripos($key, 'REDIS') !== false) {
                    echo "  {$key} = " . (strlen($value) > 0 ? str_repeat('*', min(8, strlen($value))) : '<span class=\'fail\'>(空)</span>') . "\n";
                }
            }
        }
    }
    
    echo "\n<span class='info'>[8] 解析后的配置:</span>\n";
    echo "  DB_HOST = " . (isset($env['DB_HOST']) ? $env['DB_HOST'] : '<span class=\'fail\'>未设置</span>') . "\n";
    echo "  DB_NAME = " . (isset($env['DB_NAME']) ? $env['DB_NAME'] : '<span class=\'fail\'>未设置</span>') . "\n";
    echo "  DB_USER = " . (isset($env['DB_USER']) ? $env['DB_USER'] : '<span class=\'fail\'>未设置</span>') . "\n";
    echo "  DB_PWD  = " . (isset($env['DB_PWD']) ? str_repeat('*', 8) : '<span class=\'fail\'>未设置</span>') . "\n";
    echo "  DB_PORT = " . (isset($env['DB_PORT']) ? $env['DB_PORT'] : '3306') . "\n";
    echo "  DB_PREFIX = " . (isset($env['DB_PREFIX']) ? $env['DB_PREFIX'] : 'pay_') . "\n";
    
    // 检查配置是否完整
    $configComplete = !empty($env['DB_HOST']) && !empty($env['DB_NAME']) && !empty($env['DB_USER']);
    echo "\n<span class='info'>[9] 配置完整性:</span> " . ($configComplete ? '<span class="ok">完整</span>' : '<span class="fail">不完整</span>') . "\n";
    
    // 加载数据库配置文件
    echo "\n<span class='info'>[10] 加载数据库配置...</span>\n";
    $dbConfigFile = $baseDir . '/application/extra/database.php';
    echo "  配置文件路径: " . $dbConfigFile . "\n";
    echo "  配置文件存在: " . (file_exists($dbConfigFile) ? '<span class="ok">是</span>' : '<span class="fail">否</span>') . "\n";
    
    if (file_exists($dbConfigFile)) {
        try {
            $dbConfig = include $dbConfigFile;
            echo "\n<span class='info'>[11] 配置文件返回结果:</span>\n";
            echo "  hostname = " . (isset($dbConfig['hostname']) ? $dbConfig['hostname'] : '<span class="fail">未设置</span>') . "\n";
            echo "  database = " . (isset($dbConfig['database']) ? $dbConfig['database'] : '<span class="fail">未设置</span>') . "\n";
            echo "  username = " . (isset($dbConfig['username']) ? $dbConfig['username'] : '<span class="fail">未设置</span>') . "\n";
            echo "  hostport = " . (isset($dbConfig['hostport']) ? $dbConfig['hostport'] : '<span class="fail">未设置</span>') . "\n";
            echo "  prefix = " . (isset($dbConfig['prefix']) ? $dbConfig['prefix'] : '<span class="fail">未设置</span>') . "\n";
            
            if (empty($dbConfig['hostname']) || empty($dbConfig['database'])) {
                echo "\n<span class='fail'>[ERROR] 数据库配置不完整!</span>\n";
                echo "  可能原因:\n";
                echo "  1. .env 文件未正确解析\n";
                echo "  2. 配置文件路径问题\n";
            } else {
                echo "\n<span class='ok'>[OK] 数据库配置完整</span>\n";
            }
        } catch (Exception $e) {
            echo "<span class='fail'>[ERROR] 加载配置文件失败: " . $e->getMessage() . "</span>\n";
        }
    }
} else {
    echo "<span class='fail'>[ERROR] .env 文件不存在!</span>\n";
}

echo "\n</pre>";
echo "<p><a href='check.php' style='color:#569cd6;'>返回系统检测</a></p>";
echo "</body></html>";
