<?php
/**
 * ThinkPHP 5.1 框架安装脚本
 * 
 * 使用方法：
 * 1. 将此文件上传到服务器 hxjava-tp5 目录
 * 2. 访问: http://yourdomain.com/install.php
 * 3. 按照提示完成安装
 */

// 检查是否已安装
$installed = file_exists(__DIR__ . '/../thinkphp/base.php');
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <title>ThinkPHP 5.1 安装向导</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 50px auto; padding: 20px; }
        .card { background: #f5f5f5; border-radius: 8px; padding: 20px; margin: 10px 0; }
        .success { color: #4caf50; }
        .error { color: #f44336; }
        .warning { color: #ff9800; }
        h1 { color: #333; }
        .btn { display: inline-block; padding: 10px 20px; background: #4caf50; color: #fff; text-decoration: none; border-radius: 5px; }
        .btn:hover { background: #45a049; }
        pre { background: #333; color: #0f0; padding: 15px; border-radius: 5px; overflow-x: auto; }
        .step { margin: 20px 0; padding: 15px; border-left: 4px solid #4caf50; background: #f9f9f9; }
    </style>
</head>
<body>
    <h1>ThinkPHP 5.1 框架安装向导</h1>
    
    <div class="card">
        <h2>安装状态</h2>
        <?php if ($installed): ?>
            <p class="success">[OK] ThinkPHP 框架已安装</p>
            <p><a href="index.php" class="btn">访问网站</a></p>
        <?php else: ?>
            <p class="warning">[未安装] ThinkPHP 框架尚未安装</p>
        <?php endif; ?>
    </div>
    
    <?php if (!$installed): ?>
    <div class="card">
        <h2>安装方法</h2>
        
        <div class="step">
            <h3>方法一：使用 Composer（推荐）</h3>
            <p>SSH 登录服务器，执行以下命令：</p>
            <pre>cd /www/wwwroot/hxjava-tp5
composer install</pre>
            <p>如果没有 composer，先安装：</p>
            <pre>curl -sS https://getcomposer.org/installer | php
mv composer.phar /usr/local/bin/composer</pre>
        </div>
        
        <div class="step">
            <h3>方法二：手动下载安装</h3>
            <p>1. 下载 ThinkPHP 5.1：</p>
            <pre>cd /www/wwwroot/hxjava-tp5
wget https://github.com/top-think/framework/archive/refs/tags/v5.1.41.tar.gz
tar -zxf v5.1.41.tar.gz
mv framework-5.1.41 thinkphp</pre>
            
            <p>2. 下载必要的扩展：</p>
            <pre>cd thinkphp
wget https://github.com/top-think/think-captcha/archive/refs/tags/v2.0.2.tar.gz
tar -zxf v2.0.2.tar.gz
mv think-captcha-2.0.2 think-captcha</pre>
        </div>
        
        <div class="step">
            <h3>方法三：从原系统复制</h3>
            <p>如果原系统 glht 可以正常运行：</p>
            <pre># 从原系统的 vendor 目录复制
cd /www/wwwroot
cp -r glht/vendor/topthink hxjava-tp5/vendor/</pre>
        </div>
    </div>
    
    <div class="card">
        <h2>安装后检查</h2>
        <p>安装完成后，访问此页面刷新检查。</p>
        <p>确认无误后，访问：<a href="check.php">系统检测</a></p>
    </div>
    <?php endif; ?>
    
    <div class="card">
        <h2>常见问题</h2>
        <p><strong>Q: 提示目录没有写入权限？</strong></p>
        <pre>chmod -R 755 /www/wwwroot/hxjava-tp5/runtime
chmod -R 755 /www/wwwroot/hxjava-tp5/public</pre>
        
        <p><strong>Q: Composer 内存不足？</strong></p>
        <pre>php -d memory_limit=-1 /usr/local/bin/composer install</pre>
        
        <p><strong>Q: PHP 版本过低？</strong></p>
        <p>当前 PHP 版本：<?php echo PHP_VERSION; ?>，需要 PHP 7.0+</p>
    </div>
</body>
</html>
