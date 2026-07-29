<?php
// +----------------------------------------------------------------------
// | 模板配置
// +----------------------------------------------------------------------

return [
    // 模板引擎类型
    'type' => 'Think',
    
    // 默认模板渲染规则
    'auto_rule' => 1,
    
    // 模板路径
    'view_path' => '',
    
    // 模板后缀
    'view_suffix' => 'html',
    
    // 模板文件名分隔符
    'view_depr' => DIRECTORY_SEPARATOR,
    
    // 模板引擎普通标签开始标记
    'tpl_begin' => '{',
    
    // 模板引擎普通标签结束标记
    'tpl_end' => '}',
    
    // 标签库标签开始标记
    'taglib_begin' => '{',
    
    // 标签库标签结束标记
    'taglib_end' => '}',
    
    // 布局配置
    'layout_on' => false,
    'layout_name' => 'layout',
    'layout_item' => '{__CONTENT__}',
];
