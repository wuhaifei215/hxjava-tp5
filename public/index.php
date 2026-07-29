<?php
// +----------------------------------------------------------------------
// | ThinkPHP 5.1 入口文件
// +----------------------------------------------------------------------

// 定义应用目录
define('APP_PATH', __DIR__ . '/../application/');

// 定义运行时目录
define('RUNTIME_PATH', __DIR__ . '/../runtime/');

// 定义根目录
define('ROOT_PATH', __DIR__ . '/../');

// 定义核心框架目录
define('THINK_PATH', __DIR__ . '/../vendor/topthink/framework/');

// 定义扩展目录
define('EXTEND_PATH', __DIR__ . '/../extend/');

// 定义公共目录
define('PUBLIC_PATH', __DIR__ . '/');

// 加载框架引导文件
require __DIR__ . '/../vendor/topthink/framework/start.php';
