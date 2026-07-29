<?php
/**
 * ThinkPHP 5.1 一键安装脚本
 * 直接下载并解压完整框架
 */

// 设置超时
set_time_limit(600);
ini_set('memory_limit', '512M');

header('Content-Type: text/html; charset=utf-8');

$baseDir = realpath(__DIR__ . '/..');
$thinkphpDir = $baseDir . '/thinkphp';

echo "<!DOCTYPE html>
<html>
<head>
    <meta charset='UTF-8'>
    <title>ThinkPHP 5.1 一键安装</title>
    <style>
        body { font-family: Consolas, 'Microsoft YaHei'; max-width: 900px; margin: 50px auto; padding: 20px; background: #1e1e1e; color: #d4d4d4; font-size: 14px; }
        pre { background: #2d2d2d; padding: 20px; border-radius: 8px; overflow-x: auto; }
        .ok { color: #4ec9b0; }
        .fail { color: #f44747; }
        .info { color: #569cd6; }
        h1 { color: #4ec9b0; }
        .success { padding: 20px; background: #1e3d1e; border-radius: 8px; margin-top: 20px; }
        a { color: #569cd6; }
    </style>
</head>
<body>
    <h1>ThinkPHP 5.1 一键安装</h1>
    <pre>";

$errors = [];

// 创建目录
echo "<span class='info'>[1/6] 创建目录...</span>\n";
@mkdir($thinkphpDir, 0755, true);
@mkdir($thinkphpDir . '/library/think', 0755, true);
@mkdir($thinkphpDir . '/library/traits', 0755, true);
@mkdir($thinkphpDir . '/tpl', 0755, true);
@mkdir($baseDir . '/runtime', 0755, true);
echo "<span class='ok'>[OK] 目录创建完成</span>\n";

// 下载框架
echo "\n<span class='info'>[2/6] 下载 ThinkPHP 5.1...</span>\n";
$zipFile = $baseDir . '/thinkphp51.tar.gz';
$downloadUrl = 'https://github.com/top-think/framework/archive/refs/tags/v5.1.41.tar.gz';

if (!file_exists($thinkphpDir . '/base.php')) {
    echo "<span class='info'>正在下载 (约 1MB)...</span>\n";
    
    $context = stream_context_create([
        'http' => [
            'timeout' => 300,
            'method' => 'GET',
            'header' => "User-Agent: Mozilla/5.0\r\n"
        ]
    ]);
    
    $data = @file_get_contents($downloadUrl, false, $context);
    
    if ($data === false) {
        echo "<span class='fail'>[FAIL] GitHub 下载失败，尝试镜像源...</span>\n";
        $mirrors = [
            'https://gitee.com/top-think/framework/repository/archive/v5.1.41',
        ];
        
        foreach ($mirrors as $url) {
            echo "<span class='info'>尝试: {$url}</span>\n";
            $data = @file_get_contents($url, false, $context);
            if ($data !== false) break;
        }
    }
    
    if ($data !== false) {
        file_put_contents($zipFile, $data);
        echo "<span class='ok'>[OK] 下载完成</span>\n";
        
        // 解压
        echo "\n<span class='info'>[3/6] 解压框架...</span>\n";
        
        // 使用 PharData 解压
        try {
            $phar = new PharData($zipFile);
            $phar->extractTo($baseDir, null, true);
            
            // 移动文件
            $srcDir = $baseDir . '/framework-5.1.41';
            if (is_dir($srcDir)) {
                recursiveCopy($srcDir, $baseDir);
                removeDirectory($srcDir);
                echo "<span class='ok'>[OK] 解压完成</span>\n";
            }
        } catch (Exception $e) {
            echo "<span class='fail'>[FAIL] Phar 解压失败: " . $e->getMessage() . "</span>\n";
            $errors[] = "解压失败: " . $e->getMessage();
        }
        
        @unlink($zipFile);
    } else {
        echo "<span class='fail'>[FAIL] 所有下载源均失败</span>\n";
        $errors[] = "下载失败";
    }
} else {
    echo "<span class='ok'>[OK] 框架已存在，跳过下载</span>\n";
}

// 下载验证码扩展
echo "\n<span class='info'>[4/6] 下载验证码扩展...</span>\n";
if (!is_dir($thinkphpDir . '/library/think/captcha') && !is_dir($baseDir . '/thinkphp/library/think/captcha')) {
    $captchaZip = $baseDir . '/captcha.tar.gz';
    $captchaUrl = 'https://github.com/top-think/think-captcha/archive/refs/tags/v2.0.2.tar.gz';
    
    $data = @file_get_contents($captchaUrl, false, $context);
    if ($data !== false) {
        file_put_contents($captchaZip, $data);
        
        try {
            $phar = new PharData($captchaZip);
            $phar->extractTo($baseDir, null, true);
            
            $srcCaptcha = $baseDir . '/think-captcha-2.0.2';
            $destCaptcha = $thinkphpDir . '/library/think/captcha';
            
            if (is_dir($srcCaptcha)) {
                recursiveCopy($srcCaptcha, $destCaptcha);
                removeDirectory($srcCaptcha);
                echo "<span class='ok'>[OK] 验证码扩展安装完成</span>\n";
            }
        } catch (Exception $e) {
            echo "<span class='fail'>[FAIL] 验证码扩展安装失败</span>\n";
        }
        
        @unlink($captchaZip);
    } else {
        echo "<span class='fail'>[FAIL] 验证码扩展下载失败</span>\n";
    }
} else {
    echo "<span class='ok'>[OK] 验证码扩展已存在</span>\n";
}

// 创建 runtime 目录
echo "\n<span class='info'>[5/6] 创建运行时目录...</span>\n";
@mkdir($baseDir . '/runtime', 0755, true);
@mkdir($baseDir . '/runtime/cache', 0755, true);
@mkdir($baseDir . '/runtime/log', 0755, true);
@mkdir($baseDir . '/runtime/temp', 0755, true);
echo "<span class='ok'>[OK] 运行时目录创建完成</span>\n";

// 验证
echo "\n<span class='info'>[6/6] 验证安装...</span>\n";
$requiredFiles = [
    'thinkphp/base.php',
    'thinkphp/library/think/App.php',
    'thinkphp/library/think/Config.php',
    'thinkphp/library/think/Loader.php',
    'thinkphp/library/think/Controller.php',
    'thinkphp/library/think/Db.php',
    'thinkphp/library/think/Route.php',
    'thinkphp/library/think/Request.php',
];

$allOk = true;
foreach ($requiredFiles as $file) {
    $path = $baseDir . '/' . $file;
    if (file_exists($path)) {
        echo "<span class='ok'>[OK] {$file}</span>\n";
    } else {
        echo "<span class='fail'>[FAIL] {$file}</span>\n";
        $allOk = false;
        $errors[] = "缺失文件: {$file}";
    }
}

echo "\n</pre>";

if ($allOk && empty($errors)) {
    echo "<div class='success'>";
    echo "<h2 class='ok'>安装成功！</h2>";
    echo "<p><a href='check.php'>点击此处进行系统检测</a></p>";
    echo "<p><a href='index.php'>访问网站首页</a></p>";
    echo "<p><a href='admin/login.html'>访问后台登录</a></p>";
    echo "</div>";
} else {
    echo "<div class='success'>";
    echo "<h2 class='fail'>安装过程中出现问题</h2>";
    echo "<p>请通过 SSH 执行以下命令手动安装：</p>";
    echo "<pre>cd /www/wwwroot/hxjava-tp5\n";
    echo "composer require topthink/framework:5.1.*\n";
    echo "composer require topthink/think-captcha:^2.0\n";
    echo "composer install</pre>";
    echo "</div>";
}

function recursiveCopy($src, $dst) {
    $dir = opendir($src);
    @mkdir($dst, 0755, true);
    while (($file = readdir($dir)) !== false) {
        if ($file !== '.' && $file !== '..') {
            $srcFile = $src . '/' . $file;
            $dstFile = $dst . '/' . $file;
            if (is_dir($srcFile)) {
                recursiveCopy($srcFile, $dstFile);
            } else {
                copy($srcFile, $dstFile);
            }
        }
    }
    closedir($dir);
}

function removeDirectory($dir) {
    if (!is_dir($dir)) return;
    $files = array_diff(scandir($dir), ['.', '..']);
    foreach ($files as $file) {
        $path = $dir . '/' . $file;
        is_dir($path) ? removeDirectory($path) : unlink($path);
    }
    rmdir($dir);
}

echo "</body></html>";
