<?php
// +----------------------------------------------------------------------
// | 应用公共文件
// +----------------------------------------------------------------------

// 定义公共路径
define('APP_PATH', __DIR__ . '/');

// 加载公共函数
require APP_PATH . 'common/function.php';

// 定义根目录
define('ROOT_PATH', dirname(__DIR__) . '/');

// 定义运行时目录
define('RUNTIME_PATH', ROOT_PATH . 'runtime/');
