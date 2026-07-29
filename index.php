<?php
// +----------------------------------------------------------------------
// | ThinkPHP 5.1 入口文件
// +----------------------------------------------------------------------

// 定义应用目录
define('APP_PATH', __DIR__ . '/application/');

// 定义运行时目录
define('RUNTIME_PATH', __DIR__ . '/runtime/');

// 定义入口文件
define('ENTRANCE', 'index');

// 加载框架引导文件
require __DIR__ . '/vendor/autoload.php';
