<?php
// +----------------------------------------------------------------------
// | 公共函数库
// +----------------------------------------------------------------------

/**
 * 获取客户端IP地址
 */
function getRealIp()
{
    if (isset($_SERVER['HTTP_X_FORWARDED_FOR']) && $_SERVER['HTTP_X_FORWARDED_FOR']) {
        $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
    } elseif (isset($_SERVER['HTTP_X_REAL_IP']) && $_SERVER['HTTP_X_REAL_IP']) {
        $ip = $_SERVER['HTTP_X_REAL_IP'];
    } elseif (isset($_SERVER['REMOTE_ADDR']) && $_SERVER['REMOTE_ADDR']) {
        $ip = $_SERVER['REMOTE_ADDR'];
    } else {
        $ip = '0.0.0.0';
    }
    
    $arr = explode(',', $ip);
    return trim($arr[0]);
}

/**
 * 生成随机字符串
 */
function random_str($length = 16)
{
    $str = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $result = '';
    $l = strlen($str) - 1;
    for ($i = 0; $i < $length; $i++) {
        $result .= $str[mt_rand(0, $l)];
    }
    return $result;
}

/**
 * 生成随机密码
 */
function randpw($length = 16)
{
    $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()_+-=[]{}|;:,.<>?';
    $result = '';
    $l = strlen($chars) - 1;
    for ($i = 0; $i < $length; $i++) {
        $result .= $chars[mt_rand(0, $l)];
    }
    return $result;
}

/**
 * 生成Token
 */
function gen_token()
{
    return md5(uniqid(mt_rand(), true));
}

/**
 * 获取配置
 */
function get_site_config($name = '', $default = '')
{
    static $config = null;
    
    if ($config === null) {
        $config = \think\Db::name('Websiteconfig')->where(['websiteid' => 0])->find() ?: [];
    }
    
    if ($name === '') {
        return $config;
    }
    
    return $config[$name] ?? $default;
}

/**
 * 状态显示
 */
function status($status)
{
    $status_arr = [
        0 => '<span class="label label-default">未处理</span>',
        1 => '<span class="label label-success">成功</span>',
        2 => '<span class="label label-info">已返回</span>',
        3 => '<span class="label label-danger">失败</span>',
    ];
    
    return $status_arr[$status] ?? '<span class="label label-default">未知</span>';
}

/**
 * 导出CSV
 */
function exportCsv($data, $title)
{
    $csv_data = implode(",", $title) . "\n";
    
    foreach ($data as $row) {
        $csv_data .= implode(",", $row) . "\n";
    }
    
    $filename = date('YmdHis') . '.csv';
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename=' . $filename);
    echo $csv_data;
    exit;
}

/**
 * 安全过滤
 */
function removeXSS($str)
{
    $str = str_replace(['<', '>', '"', "'", '/', 'javascript', 'script'], 
                       ['&lt;', '&gt;', '&quot;', '&#x27;', '&#x2F;', '', ''], $str);
    return $str;
}

/**
 * 获取列
 */
function get_column($list, $key = 'id', $value = 'title')
{
    $result = [];
    foreach ($list as $item) {
        $result[$item[$key]] = $item[$value];
    }
    return $result;
}
