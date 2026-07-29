<?php
// +----------------------------------------------------------------------
// | 应用配置文件
// +----------------------------------------------------------------------

// 加载环境变量
$envFile = dirname(__DIR__) . '/.env';
$env = [];

if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) continue;
        if (strpos($line, '=') !== false) {
            list($key, $value) = explode('=', $line, 2);
            $env[trim($key)] = trim($value);
        }
    }
}

return [
    // 应用调试模式
    'app_debug' => false,
    
    // 开启应用Trace
    'app_trace' => false,
    
    // 应用命名空间
    'app_namespace' => 'app',
    
    // 禁止访问模块
    'deny_module_list' => ['common', 'runtime'],
    
    // 默认模块
    'default_module' => 'index',
    
    // 默认控制器
    'default_controller' => 'Index',
    
    // 默认操作
    'default_action' => 'index',
    
    // 默认返回类型
    'default_return_type' => 'html',
    
    // 默认AJAX返回类型
    'default_ajax_return' => 'json',
    
    // 默认JSONP返回类型
    'default_jsonp_handler' => 'jsonpReturn',
    
    // JSONP处理方法
    'var_jsonp_handler' => 'callback',
    
    // 默认语言
    'default_lang' => 'zh-cn',
    
    // 是否强制使用路由
    'url_route_on' => true,
    'url_route_must' => false,
    
    // 使用路由完整匹配
    'route_complete_match' => false,
    
    // 使用路由配置文件
    'route_config_file' => ['route'],
    
    // URL路由使用完整匹配
    'url_route_complete_match' => false,
    
    // 路由是否区分大小写
    'url_case_insensitive' => false,
    
    // URL伪静态后缀
    'url_html_suffix' => 'html',
    
    // 隐藏入口文件
    'url_common_param' => false,
    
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
        'tpl_cache_on' => true,
        'cache_id' => '',
    ],
    
    // 视图输出替换
    'view_replace_str' => [
        '__PUBLIC__' => '/static',
        '__ROOT__' => '/',
        '__CDN__' => '',
    ],
    
    // 默认验证器
    'default_validate' => [],
    
    // 默认过滤器
    'default_filter' => 'strip_tags,htmlspecialchars',
    
    // 异常处理
    'exception_handle' => '',
    
    // 错误显示
    'show_error_msg' => false,
    
    // 异常捕获
    'exception_tmpl' => APP_PATH . 'tpl' . DIRECTORY_SEPARATOR . 'think_exception.tpl',
    
    // 错误显示
    'error_tmpl' => APP_PATH . 'tpl' . DIRECTORY_SEPARATOR . 'dispatch_jump.tpl',
    
    // 成功显示
    'success_tmpl' => APP_PATH . 'tpl' . DIRECTORY_SEPARATOR . 'dispatch_jump.tpl',
    
    // 页面Trace
    'page_trace' => [
        'show' => false,
        'record' => false,
    ],
    
    // 会话配置
    'session' => [
        'prefix' => 'think',
        'type' => '',
        'auto_start' => true,
        'httponly' => true,
        'secure' => false,
        'var_session_id' => '',
        'id' => '',
        'name' => 'PHPSESSID',
        'path' => '',
        'domain' => '',
        'expire' => isset($env["SESSION_EXPIRE"]) ? intval($env["SESSION_EXPIRE"]) : 7200,
    ],
    
    // Cookie配置
    'cookie' => [
        'prefix' => '',
        'expire' => isset($env["COOKIE_EXPIRE"]) ? intval($env["COOKIE_EXPIRE"]) : 7200,
        'path' => '/',
        'domain' => '',
        'secure' => false,
        'httponly' => true,
    ],
    
    // 负载均衡Token
    'var_session_id' => '',
    
    // 管理员IP白名单
    'admin_allow_ip' => '',
    
    // 日志配置
    'log' => [
        'type' => 'File',
        'level' => [],
        'file_size' => 2097152,
        'time_format' => 'c',
        'single' => false,
        'apart_level' => [],
        'max_files' => 0,
    ],
    
    // 缓存配置
    'cache' => [
        'type' => 'File',
        'path' => CACHE_PATH,
        'prefix' => '',
        'expire' => 0,
    ],
    
    // 验证码配置
    'captcha' => [
        'codeSet' => '2345678abcdefhijkmnpqrstuvwxyzABCDEFGHJKLMNPQRTUVWXY',
        'expire' => 1800,
        'useZh' => false,
        'useImgBg' => false,
        'fontSize' => 25,
        'useCurve' => true,
        'useNoise' => true,
        'imageH' => 0,
        'imageW' => 0,
        'length' => 4,
        'fontttf' => '',
        'bg' => [243, 251, 254],
        'seKey' => 'ThinkPHP.CN',
    ],
    
    // 分表过期日期
    'expire_date' => isset($env["EXPIRE_DATE"]) ? intval($env["EXPIRE_DATE"]) : 20251016,
];
