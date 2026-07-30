<?php
// +----------------------------------------------------------------------
// | 配置文件
// +----------------------------------------------------------------------

use think\facade\Env;

return [
    // 应用调试模式
    'app_debug' => Env::get('APP_DEBUG', true),
    
    // 应用Trace
    'app_trace' => Env::get('APP_TRACE', false),
    
    // 默认时区
    'default_timezone' => Env::get('DEFAULT_TIMEZONE', 'Asia/Shanghai'),
    
    // 应用命名空间
    'app_namespace' => 'app',
    
    // 是否启用路由
    'url_route_on' => true,
    
    // 路由使用完整匹配
    'route_complete_match' => false,
    
    // 路由配置文件
    'route_config_file' => ['route'],
    
    // 禁止访问模块
    'deny_module_list' => ['common'],
    
    // 默认应用
    'default_return_type' => 'json',
    
    // 默认AJAX返回类型
    'default_ajax_return' => 'json',
    
    // 默认JSONP返回格式
    'default_jsonp_handler' => 'jsonpReturn',
    
    // JSONP参数
    'var_jsonp_handler' => 'callback',
    
    // 默认语言
    'default_lang' => 'zh-cn',
    
    // 异常处理
    'exception_handle' => '\\app\\common\\exception\\ExceptionHandler',
    
    // 错误显示
    'show_error_msg' => true,
    
    // 控制器后缀
    'url_controller_layer' => 'controller',
    
    // 操作方法后缀
    'action_suffix' => '',
    
    // 自动搜索控制器
    'controller_auto_search' => true,
    
    // 模板配置
    'template' => [
        'type' => 'Think',
        'view_path' => '',
        'view_suffix' => 'html',
        'view_depr' => DIRECTORY_SEPARATOR,
        'tpl_begin' => '<{',
        'tpl_end' => '}>',
        'taglib_begin' => '<',
        'taglib_end' => '>',
    ],
    
    // 视图输出替换
    'view_replace_str' => [
        '__PUBLIC__' => '/public',
        '__ROOT__' => '/',
        '__CDN__' => Env::get('CDN_URL', ''),
    ],
    
    // 关闭多语言
    'lang_switch_on' => false,
];
