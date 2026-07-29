<?php
// +----------------------------------------------------------------------
// | 框架测试脚本
// +----------------------------------------------------------------------

// 定义常量
define('APP_PATH', __DIR__ . '/../application/');
define('RUNTIME_PATH', __DIR__ . '/../runtime/');
define('ROOT_PATH', __DIR__ . '/../');
define('THINK_PATH', __DIR__ . '/../vendor/topthink/framework/');
define('EXTEND_PATH', __DIR__ . '/../extend/');
define('PUBLIC_PATH', __DIR__);

// 加载框架
require __DIR__ . '/../vendor/topthink/framework/base.php';

// 测试数据库连接
echo "=== ThinkPHP 5.1 框架测试 ===\n\n";

echo "1. 检查数据库配置...\n";
try {
    $db = \think\Db::connect();
    echo "   [OK] 数据库连接成功\n";
    
    // 测试查询
    $result = $db->query("SELECT 1 as test");
    if ($result) {
        echo "   [OK] 数据库查询正常\n";
    }
} catch (\Exception $e) {
    echo "   [ERROR] 数据库连接失败: " . $e->getMessage() . "\n";
}

echo "\n2. 检查配置文件...\n";
try {
    $appConfig = \think\Config::get();
    echo "   [OK] 应用配置加载成功\n";
    
    if (isset($appConfig['database'])) {
        echo "   [OK] 数据库配置存在\n";
    }
} catch (\Exception $e) {
    echo "   [ERROR] 配置加载失败: " . $e->getMessage() . "\n";
}

echo "\n3. 检查模型...\n";
try {
    // 测试基础模型
    require APP_PATH . 'common/model/BaseModel.php';
    echo "   [OK] BaseModel 加载成功\n";
} catch (\Exception $e) {
    echo "   [ERROR] 模型加载失败: " . $e->getMessage() . "\n";
}

echo "\n4. 检查控制器...\n";
try {
    require APP_PATH . 'admin/controller/Base.php';
    echo "   [OK] Admin Base 控制器加载成功\n";
} catch (\Exception $e) {
    echo "   [ERROR] 控制器加载失败: " . $e->getMessage() . "\n";
}

echo "\n=== 测试完成 ===\n";
