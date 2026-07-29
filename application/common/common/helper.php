<?php
// +----------------------------------------------------------------------
// | 公共函数文件
// +----------------------------------------------------------------------

/**
 * 获取配置
 */
function C($name = '', $value = null)
{
    static $_config = [];
    
    if (empty($_config)) {
        $_config = \think\Config::get() ?: [];
    }
    
    if (empty($name)) {
        return $_config;
    }
    
    if (strpos($name, '.')) {
        $name = strtolower($name);
        $keys = explode('.', $name);
        $result = $_config;
        
        foreach ($keys as $key) {
            if (isset($result[$key])) {
                $result = $result[$key];
            } else {
                return null;
            }
        }
        
        if ($value !== null) {
            $lastKey = array_pop($keys);
            $ref = &$_config;
            foreach ($keys as $key) {
                if (!isset($ref[$key])) {
                    $ref[$key] = [];
                }
                $ref = &$ref[$key];
            }
            $ref[$lastKey] = $value;
        }
        
        return $result;
    }
    
    if ($value === null) {
        return isset($_config[$name]) ? $_config[$name] : null;
    }
    
    $_config[$name] = $value;
    return null;
}

/**
 * 输出变量并终止
 */
function dd($var)
{
    var_dump($var);
    exit;
}

/**
 * 打印变量
 */
function dump($var)
{
    var_dump($var);
}
