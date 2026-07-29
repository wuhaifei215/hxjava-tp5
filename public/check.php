<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ThinkPHP 5.1 系统检测</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 900px; margin: 50px auto; padding: 20px; }
        .card { background: #f5f5f5; border-radius: 8px; padding: 20px; margin: 10px 0; }
        .success { color: #4caf50; }
        .error { color: #f44336; }
        h1 { color: #333; }
        .info { background: #e3f2fd; border-left: 4px solid #2196f3; padding: 10px; margin: 10px 0; }
        pre { background: #263238; color: #aed581; padding: 15px; border-radius: 5px; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 10px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #f9f9f9; }
    </style>
</head>
<body>
    <h1>ThinkPHP 5.1 系统检测</h1>
    
<?php
// 定义常量
define("APP_PATH", __DIR__ . "/../application/");
define("RUNTIME_PATH", __DIR__ . "/../runtime/");
define("ROOT_PATH", __DIR__ . "/../");
define("THINK_PATH", __DIR__ . "/../thinkphp/");
define("EXTEND_PATH", __DIR__ . "/../extend/");

$errors = array();
$success = array();

// 1. 检查 PHP 版本
echo "<div class='card'>";
echo "<h3>1. PHP 版本检查</h3>";
echo "<p>当前版本: <strong>" . PHP_VERSION . "</strong></p>";
if (version_compare(PHP_VERSION, '7.0.0', '>=')) {
    echo "<p class='success'>[OK] PHP 版本符合要求</p>";
    $success[] = "PHP 版本检查通过";
} else {
    echo "<p class='error'>[ERROR] PHP 版本需要 7.0.0 以上</p>";
    $errors[] = "PHP 版本过低";
}
echo "</div>";

// 2. 加载框架
echo "<div class='card'>";
echo "<h3>2. ThinkPHP 框架检查</h3>";
$frameworkFile = THINK_PATH . "base.php";
if (file_exists($frameworkFile)) {
    echo "<p class='success'>[OK] ThinkPHP 框架文件存在</p>";
    try {
        require $frameworkFile;
        echo "<p class='success'>[OK] ThinkPHP 框架加载成功</p>";
        $success[] = "ThinkPHP 框架加载成功";
    } catch (Exception $e) {
        echo "<p class='error'>[ERROR] ThinkPHP 框架加载失败: " . $e->getMessage() . "</p>";
        $errors[] = "ThinkPHP 框架加载失败";
    }
} else {
    echo "<p class='error'>[ERROR] ThinkPHP 框架文件不存在</p>";
    $errors[] = "ThinkPHP 框架文件不存在";
}
echo "</div>";

// 3. 检查数据库配置
echo "<div class='card'>";
echo "<h3>3. 数据库配置检查</h3>";

$dbConfigFile = APP_PATH . "extra/database.php";
if (file_exists($dbConfigFile)) {
    echo "<p class='success'>[OK] 数据库配置文件存在</p>";
    
    try {
        $dbConfig = include $dbConfigFile;
        
        // 显示配置
        echo "<table>";
        echo "<tr><th>配置项</th><th>值</th></tr>";
        echo "<tr><td>主机</td><td>" . (isset($dbConfig['hostname']) ? $dbConfig['hostname'] : '<span class="error">未设置</span>') . "</td></tr>";
        echo "<tr><td>数据库</td><td>" . (isset($dbConfig['database']) ? $dbConfig['database'] : '<span class="error">未设置</span>') . "</td></tr>";
        echo "<tr><td>用户名</td><td>" . (isset($dbConfig['username']) ? $dbConfig['username'] : '<span class="error">未设置</span>') . "</td></tr>";
        echo "<tr><td>端口</td><td>" . (isset($dbConfig['hostport']) ? $dbConfig['hostport'] : '3306') . "</td></tr>";
        echo "<tr><td>表前缀</td><td>" . (isset($dbConfig['prefix']) ? $dbConfig['prefix'] : 'pay_') . "</td></tr>";
        echo "</table>";
        
        if (empty($dbConfig['hostname']) || empty($dbConfig['database']) || empty($dbConfig['username'])) {
            echo "<p class='error'>[ERROR] 数据库配置不完整</p>";
            $errors[] = "数据库配置不完整";
            
            // 检查 .env 文件
            $envFile = ROOT_PATH . ".env";
            if (file_exists($envFile)) {
                echo "<p>[DEBUG] .env 文件存在，内容预览:</p>";
                echo "<pre>";
                $envContent = file_get_contents($envFile);
                // 只显示数据库相关配置
                $lines = explode("\n", $envContent);
                foreach ($lines as $line) {
                    if (stripos($line, 'DB_') !== false || stripos($line, 'REDIS') !== false) {
                        echo htmlspecialchars($line) . "\n";
                    }
                }
                echo "</pre>";
            } else {
                echo "<p class='error'>[ERROR] .env 文件不存在</p>";
                $errors[] = ".env 文件不存在";
            }
        } else {
            echo "<p class='success'>[OK] 数据库配置完整</p>";
            $success[] = "数据库配置完整";
            
            // 测试数据库连接
            echo "<h4>测试数据库连接...</h4>";
            try {
                $db = \think\Db::connect($dbConfig);
                $result = $db->query("SELECT 1 as test");
                if ($result) {
                    echo "<p class='success'>[OK] 数据库连接成功</p>";
                    $success[] = "数据库连接成功";
                    
                    // 检查必要的表
                    echo "<h4>检查数据表...</h4>";
                    $tables = array("admin", "member", "websiteconfig");
                    foreach ($tables as $table) {
                        $tableName = $dbConfig["prefix"] . $table;
                        try {
                            $count = $db->query("SELECT COUNT(*) as c FROM {$tableName}");
                            echo "<p class='success'>[OK] 表 {$tableName} 存在</p>";
                        } catch (Exception $e) {
                            echo "<p class='error'>[ERROR] 表 {$tableName} 不存在</p>";
                        }
                    }
                }
            } catch (Exception $e) {
                echo "<p class='error'>[ERROR] 数据库连接失败: " . $e->getMessage() . "</p>";
                $errors[] = "数据库连接失败: " . $e->getMessage();
            }
        }
    } catch (Exception $e) {
        echo "<p class='error'>[ERROR] 加载数据库配置失败: " . $e->getMessage() . "</p>";
        $errors[] = "加载数据库配置失败";
    }
} else {
    echo "<p class='error'>[ERROR] 数据库配置文件不存在</p>";
    $errors[] = "数据库配置文件不存在";
}
echo "</div>";

// 4. 检查必要文件
echo "<div class='card'>";
echo "<h3>4. 必要文件检查</h3>";
$files = array(
    "application/route.php" => "路由配置",
    "application/common.php" => "公共函数",
    ".env" => "环境配置",
    "public/index.php" => "入口文件",
);
foreach ($files as $file => $name) {
    $path = ROOT_PATH . $file;
    if (file_exists($path)) {
        echo "<p class='success'>[OK] {$name}</p>";
    } else {
        echo "<p class='error'>[ERROR] {$name} 不存在</p>";
        $errors[] = "{$name} 不存在";
    }
}
echo "</div>";

// 总结
echo "<div class='card'>";
echo "<h3>检测总结</h3>";
echo "<p>成功项: <strong>" . count($success) . "</strong></p>";
echo "<p>失败项: <strong>" . count($errors) . "</strong></p>";

if (empty($errors)) {
    echo "<p class='success'>所有检测通过！</p>";
    echo "<p><a href='admin/login.html'>访问后台登录</a></p>";
} else {
    echo "<p class='error'>存在 " . count($errors) . " 个问题</p>";
    echo "<h4>错误列表:</h4>";
    echo "<ul>";
    foreach ($errors as $err) {
        echo "<li>" . htmlspecialchars($err) . "</li>";
    }
    echo "</ul>";
}
echo "</div>";
?>
    
    <div class="info">
        <strong>提示:</strong> 如果数据库配置为空，请检查 .env 文件是否存在且格式正确。
    </div>
</body>
</html>
