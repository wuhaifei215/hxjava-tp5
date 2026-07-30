<?php
// +----------------------------------------------------------------------
// | 路由配置
// +----------------------------------------------------------------------

use think\facade\Route;

return [
    // 路由配置
    'url_route_on' => true,
    'url_route_must' => false,
    
    // 完整路由匹配
    'route_complete_match' => false,
    
    // 路由配置文件
    'route_config_file' => ['route'],
    
    // 是否强制使用路由
    'url_route_on' => true,
    
    // URL伪静态后缀
    'url_html_suffix' => 'html',
    
    // 路由变量规则
    'default_route_pattern' => '[a-zA-Z0-9_]+',
    
    // 不自动解析控制器和方法
    'url_controller_layer' => 'controller',
    
    // 操作方法后缀
    'action_suffix' => '',
    
    // 是否使用控制器搜索
    'controller_auto_search' => true,
];
