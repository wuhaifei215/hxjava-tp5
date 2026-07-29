<?php
/**
 * ThinkPHP 5.1 Web安装器
 * 
 * 功能：通过 Web 界面执行安装命令
 */

$step = isset($_GET['step']) ? intval($_GET['step']) : 0;
$errors = [];
$success = [];

?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ThinkPHP 5.1 Web 安装</title>
    <style>
        body { font-family: 'Microsoft YaHei', Arial, sans-serif; max-width: 800px; margin: 50px auto; padding: 20px; background: #f5f5f5; }
        .container { background: #fff; border-radius: 10px; padding: 30px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #333; margin-bottom: 30px; }
        .step { padding: 20px; margin: 15px 0; border-radius: 8px; }
        .step-info { background: #e3f2fd; border-left: 4px solid #2196f3; }
        .step-success { background: #e8f5e9; border-left: 4px solid #4caf50; }
        .step-error { background: #ffebee; border-left: 4px solid #f44336; }
        pre { background: #263238; color: #aed581; padding: 15px; border-radius: 5px; overflow-x: auto; margin: 15px 0; }
        .btn { display: inline-block; padding: 12px 30px; background: #1976d2; color: #fff; text-decoration: none; border-radius: 5px; border: none; cursor: pointer; font-size: 16px; }
        .btn:hover { background: #1565c0; }
        .btn-success { background: #4caf50; }
        .btn-success:hover { background: #45a049; }
        .info { color: #666; margin-top: 20px; }
        .warning { color: #ff9800; font-weight: bold; }
    </style>
</head>
<body>
    <div class="container">
        <h1>ThinkPHP 5.1 Web 安装器</h1>
        
        <?php if ($step == 0): ?>
        <!-- 步骤 0: 检查环境 -->
        <div class="step step-info">
            <h3>环境检查</h3>
            <?php
            $checks = [
                'PHP_VERSION' => ['检查PHP版本', version_compare(PHP_VERSION, '7.0', '>=')],
                'PDO' => ['检查PDO扩展', extension_loaded('pdo')],
                'PDO_MYSQL' => ['检查MySQL扩展', extension_loaded('pdo_mysql')],
                'ZIP' => ['检查ZIP扩展', extension_loaded('zip')],
                'CURL' => ['检查CURL扩展', extension_loaded('curl')],
            ];
            
            $allPassed = true;
            foreach ($checks as $key => $check):
                if ($check[1]):
                    echo "<p class='step-success'>[OK] {$check[0]}: " . (is_bool(constant($key)) ? constant($key) ? '已启用' : '未启用' : constant($key)) . "</p>";
                else:
                    echo "<p class='step-error'>[FAIL] {$check[0]}: 未启用</p>";
                    $allPassed = false;
                endif;
            endforeach;
            
            // 检查目录权限
            $baseDir = dirname(__DIR__);
            $writableDirs = ['runtime', 'vendor', 'thinkphp'];
            foreach ($writableDirs as $dir):
                $path = $baseDir . '/' . $dir;
                if (!is_dir($path)) {
                    if (mkdir($path, 0755, true)) {
                        echo "<p class='step-success'>[OK] 创建目录: {$dir}/</p>";
                    }
                } else {
                    echo "<p class='step-success'>[OK] 目录存在: {$dir}/</p>";
                }
            endforeach;
            ?>
        </div>
        
        <?php if ($allPassed): ?>
        <p class="warning">即将开始安装 ThinkPHP 5.1，这可能需要几分钟时间...</p>
        <a href="?step=1" class="btn btn-success">开始安装</a>
        <?php else: ?>
        <p class="step-error">环境检查未通过，请先安装必要的 PHP 扩展。</p>
        <?php endif; ?>
        
        <?php elseif ($step == 1): ?>
        <!-- 步骤 1: 执行安装 -->
        <div class="step step-info">
            <h3>正在安装...</h3>
            <pre>
<?php
$baseDir = dirname(__DIR__);
$output = [];
$returnVar = 0;

// 切换到项目目录
$cmd = "cd {$baseDir} && ";

// 检查 composer 是否可用
if (function_exists('exec')) {
    // 尝试使用 composer 安装
    $installCmd = "composer require topthink/framework:5.1.* --no-dev --prefer-dist --ignore-platform-reqs 2>&1";
    echo "执行: composer require topthink/framework:5.1.*\n";
    echo "-------------------------------------------\n";
    
    chdir($baseDir);
    $output = [];
    exec($installCmd, $output, $returnVar);
    
    foreach ($output as $line) {
        echo htmlspecialchars($line) . "\n";
    }
    
    if ($returnVar === 0) {
        echo "\n[SUCCESS] ThinkPHP 核心安装完成!\n";
    } else {
        echo "\n[ERROR] 安装失败，退出码: {$returnVar}\n";
    }
} else {
    echo "[ERROR] exec 函数被禁用，无法执行安装命令\n";
    echo "\n请手动执行以下命令：\n";
    echo "-------------------------------------------\n";
    echo "cd {$baseDir}\n";
    echo "composer require topthink/framework:5.1.*\n";
    echo "composer require topthink/think-captcha:^2.0\n";
    echo "-------------------------------------------\n";
}
?>
            </pre>
        </div>
        
        <?php if ($returnVar === 0): ?>
        <a href="?step=2" class="btn btn-success">安装验证码扩展</a>
        <?php else: ?>
        <a href="?step=1" class="btn">重试</a>
        <p class="info">如果自动安装失败，请使用 SSH 手动执行安装命令。</p>
        <?php endif; ?>
        
        <?php elseif ($step == 2): ?>
        <!-- 步骤 2: 安装验证码扩展 -->
        <div class="step step-info">
            <h3>安装验证码扩展...</h3>
            <pre>
<?php
$baseDir = dirname(__DIR__);
chdir($baseDir);

$output = [];
$returnVar = 0;

$installCmd = "composer require topthink/think-captcha:^2.0 --no-dev --prefer-dist --ignore-platform-reqs 2>&1";
echo "执行: composer require topthink/think-captcha:^2.0\n";
echo "-------------------------------------------\n";

exec($installCmd, $output, $returnVar);

foreach ($output as $line) {
    echo htmlspecialchars($line) . "\n";
}

if ($returnVar === 0) {
    echo "\n[SUCCESS] 验证码扩展安装完成!\n";
}
?>
            </pre>
        </div>
        
        <a href="?step=3" class="btn btn-success">完成安装</a>
        
        <?php elseif ($step == 3): ?>
        <!-- 步骤 3: 安装完成 -->
        <div class="step step-success">
            <h3>安装完成!</h3>
            <?php
            $baseDir = dirname(__DIR__);
            $thinkphpDir = $baseDir . '/thinkphp';
            
            $files = [
                $thinkphpDir . '/base.php' => 'ThinkPHP 核心',
                $thinkphpDir . '/library/think/App.php' => '应用类',
                $thinkphpDir . '/library/think/Controller.php' => '控制器基类',
            ];
            
            foreach ($files as $file => $name):
                if (file_exists($file)):
                    echo "<p>[OK] {$name}</p>";
                else:
                    echo "<p class='step-error'>[FAIL] {$name}</p>";
                endif;
            endforeach;
            ?>
        </div>
        
        <p><a href="check.php" class="btn btn-success">系统检测</a></p>
        <p class="info">如果检测通过，即可访问后台管理。</p>
        
        <?php endif; ?>
        
        <div class="info">
            <p><strong>手动安装命令：</strong></p>
            <pre>cd /www/wwwroot/hxjava-tp5
composer require topthink/framework:5.1.*
composer require topthink/think-captcha:^2.0</pre>
        </div>
    </div>
</body>
</html>
