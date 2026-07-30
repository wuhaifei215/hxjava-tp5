<?php
// +----------------------------------------------------------------------
// | HXJAVA Payment System
// +----------------------------------------------------------------------
// | Copyright (c) 2026 HXJAVA. All rights reserved.
// +----------------------------------------------------------------------

// 定义项目路径
define('APP_PATH', __DIR__ . '/../application/');

// 定义运行时路径
define('RUNTIME_PATH', __DIR__ . '/../runtime/');

// 定义应用调试模式
define('APP_DEBUG', true);

// 加载框架引导文件
require __DIR__ . '/../thinkphp/base.php';

// 执行应用
\think\App::run()->send();
