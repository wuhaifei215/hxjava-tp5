<?php
/**
 * ThinkPHP 5.1 自动安装脚本
 * 
 * 功能：自动下载并安装 ThinkPHP 5.1 框架
 * 
 * 使用方法：
 * 1. 将此文件上传到服务器 hxjava-tp5 目录
 * 2. 访问: http://yourdomain.com/install_framework.php
 * 3. 等待自动安装完成
 */

// 设置超时和内存
set_time_limit(300);
ini_set('memory_limit', '256M');

$baseDir = dirname(__DIR__);
$thinkphpDir = $baseDir . '/thinkphp';

echo "<!DOCTYPE html>
<html>
<head>
    <meta charset='UTF-8'>
    <title>ThinkPHP 5.1 自动安装</title>
    <style>
        body { font-family: Consolas, monospace; max-width: 900px; margin: 50px auto; padding: 20px; background: #1e1e1e; color: #d4d4d4; }
        pre { background: #2d2d2d; padding: 20px; border-radius: 5px; overflow-x: auto; line-height: 1.6; }
        .success { color: #4ec9b0; }
        .error { color: #f44747; }
        .info { color: #569cd6; }
        .warning { color: #dcdcaa; }
        h1 { color: #569cd6; }
        .btn { display: inline-block; padding: 10px 20px; background: #0e639c; color: #fff; text-decoration: none; border-radius: 3px; margin: 5px; }
        .btn:hover { background: #1177bb; }
    </style>
</head>
<body>
    <h1>ThinkPHP 5.1 自动安装</h1>
    <pre>";

$errors = [];

// 1. 检查目录权限
echo "<span class='info'>[1/5] 检查目录...</span>\n";
$dirs = [
    $baseDir => '项目根目录',
    $baseDir . '/runtime' => '运行时目录',
    $baseDir . '/thinkphp' => '框架目录',
    $baseDir . '/vendor' => '扩展目录',
];

foreach ($dirs as $dir => $name) {
    if (!is_dir($dir)) {
        if (mkdir($dir, 0755, true)) {
            echo "<span class='success'>[OK] 创建目录: {$name}</span>\n";
        } else {
            echo "<span class='error'>[FAIL] 无法创建目录: {$name}</span>\n";
            $errors[] = "无法创建目录: {$name}";
        }
    } else {
        echo "<span class='success'>[OK] 目录已存在: {$name}</span>\n";
    }
}

// 2. 下载 ThinkPHP 5.1
echo "\n<span class='info'>[2/5] 下载 ThinkPHP 5.1 框架...</span>\n";
$thinkphpZip = $baseDir . '/thinkphp_v5.1.41.tar.gz';

if (!file_exists($thinkphpZip)) {
    echo "<span class='info'>正在从 GitHub 下载...</span>\n";
    
    $context = stream_context_create([
        'http' => [
            'timeout' => 300,
            'user_agent' => 'Mozilla/5.0'
        ]
    ]);
    
    $zipContent = @file_get_contents('https://github.com/top-think/framework/archive/refs/tags/v5.1.41.tar.gz', false, $context);
    
    if ($zipContent === false) {
        echo "<span class='warning'>[WARN] GitHub 下载失败，尝试其他源...</span>\n";
        // 尝试 Gitee
        $zipContent = @file_get_contents('https://gitee.com/top-think/framework/repository/archive/v5.1.41.tar.gz', false, $context);
    }
    
    if ($zipContent !== false) {
        file_put_contents($thinkphpZip, $zipContent);
        echo "<span class='success'>[OK] 下载完成</span>\n";
    } else {
        echo "<span class='error'>[FAIL] 下载失败，请手动安装</span>\n";
        $errors[] = "ThinkPHP 下载失败";
    }
} else {
    echo "<span class='success'>[OK] 压缩包已存在</span>\n";
}

// 3. 解压 ThinkPHP
echo "\n<span class='info'>[3/5] 解压框架...</span>\n";
if (file_exists($thinkphpZip) && !is_dir($thinkphpDir . '/base.php')) {
    echo "<span class='info'>正在解压...</span>\n";
    
    $phar = new PharData($thinkphpZip);
    $phar->extractTo($baseDir, ['framework-5.1.41'], true);
    
    // 移动文件
    if (is_dir($baseDir . '/framework-5.1.41')) {
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($baseDir . '/framework-5.1.41', RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );
        
        foreach ($files as $file) {
            $dest = str_replace($baseDir . '/framework-5.1.41', $baseDir, $file->getPathname());
            if ($file->isDir()) {
                if (!is_dir($dest)) {
                    mkdir($dest, 0755, true);
                }
            } else {
                copy($file->getPathname(), $dest);
            }
        }
        
        // 删除解压后的临时目录
        recursiveDelete($baseDir . '/framework-5.1.41');
        echo "<span class='success'>[OK] 解压完成</span>\n";
    }
} elseif (is_dir($thinkphpDir . '/base.php')) {
    echo "<span class='success'>[OK] 框架已解压</span>\n";
}

// 4. 下载 think-captcha
echo "\n<span class='info'>[4/5] 下载验证码扩展...</span>\n";
$captchaZip = $baseDir . '/think-captcha_v2.0.2.tar.gz';

if (!is_dir($baseDir . '/thinkphp/library/think/Captcha.php')) {
    echo "<span class='info'>正在下载验证码扩展...</span>\n";
    
    $context = stream_context_create([
        'http' => ['timeout' => 60, 'user_agent' => 'Mozilla/5.0']
    ]);
    
    $captchaContent = @file_get_contents('https://github.com/top-think/think-captcha/archive/refs/tags/v2.0.2.tar.gz', false, $context);
    
    if ($captchaContent !== false) {
        file_put_contents($captchaZip, $captchaContent);
        
        // 解压到 thinkphp/library/think/captcha
        $phar = new PharData($captchaZip);
        $phar->extractTo($baseDir . '/thinkphp/library/think', null, true);
        
        // 重命名目录
        if (is_dir($baseDir . '/thinkphp/library/think/think-captcha-2.0.2')) {
            rename($baseDir . '/thinkphp/library/think/think-captcha-2.0.2', $baseDir . '/thinkphp/library/think/captcha');
            echo "<span class='success'>[OK] 验证码扩展安装完成</span>\n";
        }
    } else {
        echo "<span class='warning'>[WARN] 验证码扩展下载失败</span>\n";
    }
} else {
    echo "<span class='success'>[OK] 验证码扩展已存在</span>\n";
}

// 5. 验证安装
echo "\n<span class='info'>[5/5] 验证安装...</span>\n";
$requiredFiles = [
    $thinkphpDir . '/base.php' => 'ThinkPHP 核心',
    $thinkphpDir . '/library/think/App.php' => '应用类',
    $thinkphpDir . '/library/think/Controller.php' => '控制器基类',
    $thinkphpDir . '/library/think/Db.php' => '数据库类',
];

foreach ($requiredFiles as $file => $name) {
    if (file_exists($file)) {
        echo "<span class='success'>[OK] {$name}</span>\n";
    } else {
        echo "<span class='error'>[FAIL] {$name} 缺失</span>\n";
        $errors[] = "{$name} 缺失";
    }
}

// 清理临时文件
if (file_exists($thinkphpZip)) {
    @unlink($thinkphpZip);
}
if (file_exists($captchaZip)) {
    @unlink($captchaZip);
}

echo "\n</pre>";

if (empty($errors) && file_exists($thinkphpDir . '/base.php')) {
    echo "<h2 class='success'>安装成功！</h2>";
    echo "<p><a href='check.php' class='btn'>继续系统检测</a> <a href='index.php' class='btn'>访问网站</a></p>";
} else {
    echo "<h2 class='error'>安装过程中出现问题</h2>";
    echo "<p>错误数量: " . count($errors) . "</p>";
    echo "<p><a href='install_framework.php' class='btn'>重新安装</a></p>";
}

function recursiveDelete($dir) {
    if (!is_dir($dir)) {
        return;
    }
    $files = array_diff(scandir($dir), array('.', '..'));
    foreach ($files as $file) {
        $path = $dir . '/' . $file;
        is_dir($path) ? recursiveDelete($path) : unlink($path);
    }
    rmdir($dir);
}

echo "</body></html>";
