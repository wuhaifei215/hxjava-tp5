<?php
// +----------------------------------------------------------------------
// | 日志配置
// +----------------------------------------------------------------------

use think\facade\Env;

return [
    // 日志记录方式
    'type' => Env::get('LOG_TYPE', 'File'),
    
    // 日志保存目录
    'path' => Env::get('LOG_PATH', ROOT_PATH . 'runtime/log/'),
    
    // 日志级别
    'level' => Env::get('LOG_LEVEL', 'error,notice,debug'),
    
    // 时间格式
    'time_format' => 'Y-m-d H:i:s',
    
    // 单文件日志写入
    'single' => false,
    
    // 独立日志级别
    'apart_level' => ['error', 'notice', 'debug'],
    
    // 最大日志文件数
    'max_files' => 30,
    
    // JSON格式
    'json' => false,
    
    // 日志开关
    'close' => false,
];
