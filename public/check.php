<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ThinkPHP 5.1 测试</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 50px auto; padding: 20px; }
        .card { background: #f5f5f5; border-radius: 8px; padding: 20px; margin: 10px 0; }
        .success { color: #4caf50; }
        .error { color: #f44336; }
        h1 { color: #333; }
        .info { background: #e3f2fd; border-left: 4px solid #2196f3; padding: 10px; margin: 10px 0; }
        pre { background: #333; color: #0f0; padding: 10px; overflow-x: auto; }
    </style>
</head>
<body>
    <h1>ThinkPHP 5.1 框架测试</h1>
    
    <div class="info">
        <strong>项目路径:</strong> <?php echo str_replace("\\", "/", dirname(__DIR__)); ?>
    </div>
    
<?php
// 定义常量
define("APP_PATH", __DIR__ . "/../application/");
define("RUNTIME_PATH", __DIR__ . "/../runtime/");
define("ROOT_PATH", __DIR__ . "/../");
define("THINK_PATH", __DIR__ . "/../vendor/topthink/framework/");
define("EXTEND_PATH", __DIR__ . "/../extend/");

$errors = array();
$success = array();

echo "<div class='card'>";
echo "<h3>1. PHP 版本检查</h3>";
if (version_compare(PHP_VERSION, "7.0.0", ">=")) {
    echo "<p class='success'>[OK] PHP 版本: " . PHP_VERSION . "</p>";
    $success[] = "PHP 版本检查通过";
} else {
    echo "<p class='error'>[ERROR] PHP 版本需要 7.0.0 以上，当前版本: " . PHP_VERSION . "</p>";
    $errors[] = "PHP 版本过低";
}
echo "</div>";

echo "<div class='card'>";
echo "<h3>2. 目录结构检查</h3>";
$dirs = array("application", "runtime", "vendor", "public", "extend");
foreach ($dirs as $dir) {
    $path = ROOT_PATH . $dir;
    if (is_dir($path)) {
        echo "<p class='success'>[OK] {$dir}/ 目录存在</p>";
    } else {
        echo "<p class='error'>[ERROR] {$dir}/ 目录不存在</p>";
        $errors[] = "{$dir}/ 目录缺失";
    }
}
echo "</div>";

echo "<div class='card'>";
echo "<h3>3. ThinkPHP 框架检查</h3>";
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

echo "<div class='card'>";
echo "<h3>4. 数据库连接检查</h3>";

if (class_exists("think\\Db")) {
    try {
        $dbConfig = include APP_PATH . "extra/database.php";
        if (empty($dbConfig["hostname"]) || empty($dbConfig["database"])) {
            echo "<p class='error'>[ERROR] 数据库配置不完整</p>";
            $errors[] = "数据库配置不完整";
        } else {
            echo "<p class='success'>[OK] 数据库配置存在</p>";
            echo "<p>主机: " . $dbConfig["hostname"] . "</p>";
            echo "<p>数据库: " . $dbConfig["database"] . "</p>";
            
            try {
                $db = \think\Db::connect($dbConfig);
                $result = $db->query("SELECT 1 as test");
                if ($result) {
                    echo "<p class='success'>[OK] 数据库连接成功</p>";
                    $success[] = "数据库连接成功";
                    
                    // 检查必要的表
                    echo "<h4>检查必要的表:</h4>";
                    $tables = array("admin", "member", "websiteconfig", "channel", "order");
                    foreach ($tables as $table) {
                        $tableName = $dbConfig["prefix"] . $table;
                        try {
                            $count = $db->query("SELECT COUNT(*) as c FROM {$tableName}");
                            echo "<p class='success'>[OK] 表 {$tableName} 存在</p>";
                        } catch (Exception $e) {
                            echo "<p class='error'>[ERROR] 表 {$tableName} 不存在或无法访问</p>";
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
    echo "<p class='error'>[ERROR] think\\Db 类不存在</p>";
    $errors[] = "think\\Db 类不存在";
}
echo "</div>";

echo "<div class='card'>";
echo "<h3>5. 入口文件检查</h3>";
$files = array(
    "public/index.php" => "入口文件",
    "application/route.php" => "路由配置",
    "application/common.php" => "公共函数",
    ".env" => "环境配置"
);
foreach ($files as $file => $name) {
    $path = ROOT_PATH . $file;
    if (file_exists($path)) {
        echo "<p class='success'>[OK] {$name} 存在</p>";
    } else {
        echo "<p class='error'>[ERROR] {$name} 不存在</p>";
        $errors[] = "{$name} 不存在";
    }
}
echo "</div>";

echo "<div class='card'>";
echo "<h3>测试总结</h3>";
echo "<p>成功项: " . count($success) . "</p>";
echo "<p>失败项: " . count($errors) . "</p>";

if (empty($errors)) {
    echo "<p class='success'>所有检查通过！框架可以正常运行。</p>";
    echo "<p><a href='index.php'>访问首页</a> | <a href='check.php'>重新检查</a></p>";
} else {
    echo "<p class='error'>存在 " . count($errors) . " 个问题，请修复后再试。</p>";
    echo "<pre>错误详情:\n";
    foreach ($errors as $err) {
        echo "- " . $err . "\n";
    }
    echo "</pre>";
}
echo "</div>";
?>
    
    <div class="info">
        <strong>提示:</strong> 如果数据库连接失败，请检查 .env 文件中的数据库配置是否正确。
    </div>
</body>
</html>
