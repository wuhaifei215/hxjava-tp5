<?php
// +----------------------------------------------------------------------
// | ThinkPHP 5.0 入口文件
// +----------------------------------------------------------------------

// 定义应用目录
define('APP_PATH', __DIR__ . '/application/');

// 定义运行时目录
define('RUNTIME_PATH', __DIR__ . '/runtime/');

// 定义入口文件
define('ENTRANCE', 'index');

// 定义绑定的模块
// define('BIND_MODULE', 'admin');

// 加载框架引导文件
require __DIR__ . '/thinkphp/start.php';
