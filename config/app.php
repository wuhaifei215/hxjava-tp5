<?php
// +----------------------------------------------------------------------
// | 应用设置
// +----------------------------------------------------------------------

return [
    // 应用调试模式（开发时设为true）
    'app_debug'              => true,
    // 应用Trace
    'app_trace'              => false,
    
    // 默认模块
    'default_module'         => 'admin',
    // 禁止访问模块
    'deny_module_list'       => ['common'],
    // 默认控制器
    'default_controller'     => 'Index',
    // 默认操作
    'default_action'         => 'index',
    // 默认返回类型
    'default_return_type'    => 'html',
    // 默认时区
    'default_timezone'       => 'Asia/Shanghai',
    
    // 模板配置
    'template' => [
        'type'         => 'Think',
        'view_path'    => '',
        'view_suffix'  => 'html',
        'view_depr'    => DIRECTORY_SEPARATOR,
        'tpl_begin'    => '{',
        'tpl_end'      => '}',
    ],
    
    // 视图输出替换
    'view_replace_str' => [
        '__PUBLIC__' => '/static',
        '__ROOT__'   => '/',
    ],
    
    // 默认跳转页面对应的模板文件
    'dispatch_success_tmpl'  => dirname(__DIR__) . '/thinkphp/tpl/dispatch_jump.tpl',
    'dispatch_error_tmpl'    => dirname(__DIR__) . '/thinkphp/tpl/dispatch_jump.tpl',
    
    // 异常页面的模板文件
    'exception_tmpl'         => dirname(__DIR__) . '/thinkphp/tpl/think_exception.tpl',
    
    // 错误显示信息
    'error_message'          => '页面错误！请稍后再试～',
    'show_error_msg'         => true,
];
