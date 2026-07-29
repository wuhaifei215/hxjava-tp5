<?php
// +----------------------------------------------------------------------
// | 应用配置文件
// +----------------------------------------------------------------------

return [
    // 应用调试模式
    'app_debug' => true,
    
    // 应用Trace调试
    'app_trace' => false,
    
    // 默认时区
    'default_timezone' => 'Asia/Shanghai',
    
    // 应用命名空间
    'app_namespace' => 'app',
    
    // 启用路由
    'url_route_on' => true,
    
    // 路由配置文件
    'route_config_file' => ['route'],
    
    // URL路由完整匹配
    'url_route_complete_match' => false,
    
    // 路由是否区分大小写
    'url_route_case_insensitive' => false,
    
    // URL伪静态后缀
    'url_html_suffix' => 'html',
    
    // 默认过滤方法
    'default_filter' => 'htmlspecialchars',
    
    // 模板配置
    'template' => [
        'type' => 'Think',
        'view_path' => '',
        'view_suffix' => 'html',
        'view_depr' => DIRECTORY_SEPARATOR,
        'tpl_begin' => '<{',
        'tpl_end' => '}>',
    ],
    
    // 视图输出替换
    'view_replace_str' => [
        '__PUBLIC__' => '/static',
        '__ROOT__' => '/',
    ],
    
    // 会话配置
    'session' => [
        'prefix' => 'think',
        'type' => '',
        'auto_start' => true,
        'httponly' => true,
        'secure' => false,
        'expire' => 7200,
    ],
    
    // Cookie配置
    'cookie' => [
        'prefix' => '',
        'expire' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => false,
        'httponly' => true,
    ],
    
    // 默认模块
    'default_module' => 'admin',
    
    // 禁止访问模块
    'deny_module_list' => ['common', 'runtime'],
    
    // 默认控制器
    'default_controller' => 'Index',
    
    // 默认操作
    'default_action' => 'index',
    
    // 空控制器
    'empty_controller' => 'Error',
    
    // 控制器名是否转换
    'url_controller_convert' => true,
    
    // 自动搜索控制器
    'controller_auto_search' => false,
    
    // 默认返回类型
    'default_return_type' => 'html',
    'default_ajax_return' => 'json',
    
    // 令牌验证
    'token_on' => true,
    'token_name' => '__token__',
    'token_type' => 'md5',
    'token_reset' => true,
    
    // 异常处理
    'exception_handle' => '',
    
    // 错误显示
    'show_error_msg' => false,
];
