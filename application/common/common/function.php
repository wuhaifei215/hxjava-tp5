<?php
// +----------------------------------------------------------------------
// | 公共函数文件
// | 从 TP 3.2 迁移到 TP 5.1
// +----------------------------------------------------------------------

use think\Db;
use think\Session;
use think\Config;
use think\Request;

/**
 * 兼容 TP 3.2 的 M() 函数
 */
function M($name = '', $tablePrefix = '', $connection = '')
{
    static $_model = [];
    $class = '\\think\\db\\Query';
    
    if ($name !== '') {
        $class = '\\app\\common\\model\\' . $name;
        if (!class_exists($class)) {
            $class = '\\think\\db\\Query';
        }
    }
    
    $guid = (is_object($class) ? get_class($class) : $class) . $name . $tablePrefix . $connection;
    
    if (!isset($_model[$guid])) {
        $model = new $class();
        
        if (!empty($tablePrefix)) {
            $model->setTable($tablePrefix);
        }
        
        if (!empty($connection)) {
            $model->connection($connection);
        }
        
        $_model[$guid] = $model;
    }
    
    return $_model[$guid];
}

/**
 * 兼容 TP 3.2 的 D() 函数
 */
function D($name = '')
{
    static $_model = [];
    
    if (empty($name)) {
        return new \app\common\model\Base();
    }
    
    $class = '\\app\\common\\model\\' . $name;
    
    if (!class_exists($class)) {
        $class = '\\app\\common\\model\\' . ucfirst($name);
    }
    
    if (!class_exists($class)) {
        throw new \Exception('Model class not exists: ' . $name);
    }
    
    if (!isset($_model[$class])) {
        $_model[$class] = new $class();
    }
    
    return $_model[$class];
}

/**
 * 兼容 TP 3.2 的 C() 函数
 */
function C($name = '', $value = null)
{
    static $_config = [];
    
    if (empty($_config)) {
        $_config = Config::get() ?: [];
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
 * 兼容 TP 3.2 的 session() 函数
 */
function session($name = '', $value = null)
{
    if ($value === null && $name === '') {
        return Session::get();
    }
    
    if ($value === null) {
        if (strpos($name, '.')) {
            return Session::get($name);
        }
        return Session::has($name) ? Session::get($name) : null;
    }
    
    return Session::set($name, $value);
}

/**
 * 兼容 TP 3.2 的 cookie() 函数
 */
function cookie($name = '', $value = '', $option = null)
{
    if ($value === '') {
        if (strpos($name, '.')) {
            $keys = explode('.', $name);
            $result = cookie($keys[0]);
            return isset($result[$keys[1]]) ? $result[$keys[1]] : null;
        }
        return request()->cookie($name);
    }
    
    $expire = isset($option['expire']) ? $option['expire'] : 0;
    $path = isset($option['path']) ? $option['path'] : '/';
    $domain = isset($option['domain']) ? $option['domain'] : '';
    $secure = isset($option['secure']) ? $option['secure'] : false;
    $httponly = isset($option['httponly']) ? $option['httponly'] : true;
    
    if ($value === null) {
        return cookie($name, '', ['expire' => -1]);
    }
    
    return cookie($name, $value, $expire, $path, $domain, $secure, $httponly);
}

/**
 * 兼容 TP 3.2 的 get_client_ip() 函数
 */
function get_client_ip($type = 0, $adv = true)
{
    $type = $type ? 1 : 0;
    static $ip = null;
    
    if ($ip !== null) {
        return $ip[$type];
    }
    
    if ($adv) {
        if (isset($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $arr = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
            $pos = array_search('unknown', $arr);
            if (false !== $pos) {
                unset($arr[$pos]);
            }
            $ip_str = trim(current($arr));
        } elseif (isset($_SERVER['HTTP_CLIENT_IP'])) {
            $ip_str = $_SERVER['HTTP_CLIENT_IP'];
        } elseif (isset($_SERVER['REMOTE_ADDR'])) {
            $ip_str = $_SERVER['REMOTE_ADDR'];
        }
    } elseif (isset($_SERVER['REMOTE_ADDR'])) {
        $ip_str = $_SERVER['REMOTE_ADDR'];
    }
    
    if (!isset($ip_str) || empty($ip_str)) {
        $ip_str = '0.0.0.0';
    }
    
    $long = sprintf("%u", ip2long($ip_str));
    $ip = $long ? [$ip_str, $long] : ['0.0.0.0', 0];
    
    return $ip[$type];
}

/**
 * 兼容 TP 3.2 的 U() 函数
 */
function U($url = '', $vars = '', $suffix = true, $domain = false)
{
    if (strpos($url, '/') === false) {
        $url = parse_url(request()->url());
        $module = request()->module();
        $controller = request()->controller();
        $action = $url;
        $url = $module . '/' . $controller . '/' . $action;
    }
    
    $info = parse_url($url);
    $url = $info['path'];
    
    if (isset($info['fragment'])) {
        $suffix = false;
    }
    
    if (isset($info['query'])) {
        parse_str($info['query'], $params);
        $vars = array_merge($params, (array)$vars);
    }
    
    $vars = (array)$vars;
    
    if ($suffix) {
        $url .= config('url_html_suffix');
    }
    
    if (!empty($vars)) {
        $url .= '?' . http_build_query($vars);
    }
    
    return $domain ? request()->domain() . '/' . ltrim($url, '/') : '/' . ltrim($url, '/');
}

/**
 * 兼容 TP 3.2 的 I() 函数
 */
function I($name = '', $default = '', $filter = '')
{
    static $_input = [];
    $key = $name . '_' . $default . '_' . $filter;
    
    if (!isset($_input[$key])) {
        if (strpos($name, '/')) {
            list($type, $name) = explode('/', $name, 2);
        } else {
            $type = 'request';
        }
        
        switch (strtolower($type)) {
            case 'get':
                $input = $_GET;
                break;
            case 'post':
                $input = $_POST;
                break;
            case 'request':
                $input = $_REQUEST;
                break;
            case 'put':
                parse_str(file_get_contents('php://input'), $input);
                break;
            case 'param':
                $input = array_merge($_GET, $_POST);
                break;
            default:
                $input = [];
        }
        
        if (empty($name)) {
            $data = $input;
        } elseif (isset($input[$name])) {
            $data = $input[$name];
        } elseif (strpos($name, '.')) {
            $names = explode('.', $name);
            $data = $input;
            foreach ($names as $n) {
                if (isset($data[$n])) {
                    $data = $data[$n];
                } else {
                    $data = $default;
                    break;
                }
            }
        } else {
            $data = $default;
        }
        
        if ($filter) {
            $filters = explode(',', $filter);
            foreach ($filters as $filter_func) {
                if (function_exists($filter_func)) {
                    $data = is_array($data) ? array_map($filter_func, $data) : $filter_func($data);
                }
            }
        }
        
        $_input[$key] = $data;
    }
    
    return $_input[$key];
}

/**
 * 兼容 TP 3.2 的 E() 函数（抛出异常）
 */
function E($msg = '', $code = 0)
{
    throw new \think\Exception($msg, $code);
}

/**
 * 兼容 TP 3.2 的 show() 函数（输出并退出）
 */
function show($data, $type = 'json')
{
    switch (strtolower($type)) {
        case 'json':
            header('Content-Type:application/json; charset=utf-8');
            echo json_encode($data, JSON_UNESCAPED_UNICODE);
            break;
        case 'xml':
            header('Content-Type:text/xml; charset=utf-8');
            echo arrayToXml($data);
            break;
        default:
            echo $data;
    }
    exit;
}

// ==================== 原有公共函数迁移 ====================

/**
 * 发送邮件
 */
function sendEmail($sendAddress, $subject = "支付平台", $msgHTML = "支付平台")
{
    $emailModel = Db::name('Email');
    $config = $emailModel->find();
    
    if (empty($config)) {
        return 'Email config not found';
    }
    
    // 使用 PHPMailer
    vendor('phpmailer.PHPMailer.PHPMailerAutoload');
    $mail = new \PHPMailer();
    $mail->SMTPDebug = 0;
    $mail->isSMTP();
    $mail->Host = $config['smtp_host'];
    $mail->SMTPAuth = true;
    $mail->CharSet = 'UTF-8';
    $mail->Username = $config['smtp_user'];
    $mail->Password = $config['smtp_pass'];
    
    if ($config['smtp_host'] == 'smtp.qq.com' || $config['smtp_port'] == 465) {
        $mail->SMTPSecure = 'ssl';
    }
    
    $mail->Port = $config['smtp_port'];
    $mail->setFrom($config['smtp_email'], $config['smtp_name']);
    $mail->addAddress($sendAddress);
    $mail->AddReplyTo($config['smtp_email'], $config['smtp_name']);
    $mail->isHTML(true);
    $mail->Subject = $subject;
    $mail->Body = $msgHTML;
    $mail->AltBody = 'This is the body in plain text for non-HTML mail clients';
    
    return $mail->Send() ? true : $mail->ErrorInfo;
}

/**
 * 金额格式化
 */
function doFormatMoney($money)
{
    $tmp_money = strrev($money);
    $format_money = "";
    for ($i = 3; $i < strlen($money); $i += 3) {
        $format_money .= substr($tmp_money, 0, 3) . ",";
        $tmp_money = substr($tmp_money, 3);
    }
    $format_money .= $tmp_money;
    $format_money = strrev($format_money);
    return $format_money;
}

/**
 * 生成随机字符串
 */
function random_str($length = 32)
{
    $chars = "abcdefghijklmnopqrstuvwxyz0123456789";
    $str = "";
    for ($i = 0; $i < $length; $i++) {
        $str .= substr($chars, mt_rand(0, strlen($chars) - 1), 1);
    }
    return $str;
}

/**
 * 发送注册邮件
 */
function sendPasswordEmail($username, $email, $password, $siteconfig)
{
    $sitename = $siteconfig["websitename"];
    $domain = $siteconfig["domain"];
    
    $contentstr = "亲爱的会员：<span style='color:#F30;'>" . $username . "</span> 您好！ <br />";
    $contentstr .= "您已成功开通【" . $sitename . "】会员。  <br />";
    $contentstr .= "以下是您的登录密码：" . $password . "。为保证账户安全，请在首次登录后修改登录密码。<br>";
    $contentstr .= "此为系统邮件，请勿回复";
    
    return sendEmail($email, $sitename . "【开通成功】邮件", $contentstr);
}

/**
 * 发送激活邮件
 */
function sendRegemail($username, $email, $activate, $siteconfig)
{
    $sitename = $siteconfig["websitename"];
    $domain = $siteconfig["domain"];
    
    $contentstr = "亲爱的会员：<span style='color:#F30;'>" . $username . "</span> 您好！ <br />";
    $contentstr .= "感谢您注册【" . $sitename . "】！ <br />";
    $contentstr .= "您现在可以激活您的账户，激活成功后，您可以使用【" . $sitename . "】提供的各种支付服务。  <br />";
    $contentstr .= "<a href='http://" . $domain . "/Activate_" . $activate . ".html' target='_blank'>点此激活支付平台账户 </a> <br />";
    $contentstr .= "如果上述文字点击无效，请把下面网页地址复制到浏览器地址栏中打开 <br />";
    $contentstr .= "http://" . $domain . "/Activate_" . $activate . ".html <br />";
    $contentstr .= "此为系统邮件，请勿回复";
    
    return sendEmail($email, $sitename . "【账号激活】邮件", $contentstr);
}

/**
 * 发送找回密码邮件
 */
function sendFindpwdemail($username, $email, $activate, $siteconfig)
{
    $sitename = $siteconfig["websitename"];
    
    $contentstr = "找回密码验证码：<span style='color:#F30;'>" . $activate . "</span> ,十分钟内有效 <br />";
    $contentstr .= "此为系统邮件，请勿回复";
    
    return sendEmail($email, $sitename . "【找回密码】邮件", $contentstr);
}

/**
 * 获取用户类型名称
 */
function sjusertype($id)
{
    $userModel = Db::name('User');
    $usertype = $userModel->where(['id' => $id])->value('usertype');
    
    switch ($usertype) {
        case 0:
            return "系统总管理员";
        case 1:
            return "系统子管理员";
        case 2:
            return "分站管理员";
        case 3:
            return "分站子管理员";
        case 4:
            return "普通商户";
        case 5:
            return "普通代理商";
        case 6:
            return "独立代理商";
        default:
            return "未知";
    }
}

/**
 * 获取代理用户名
 */
function getParentName($uid, $s = 0)
{
    if (!$uid) {
        return "-";
    }
    
    $memberModel = Db::name('Member');
    $find = $memberModel->where(['id' => $uid])->field('id,username,groupid')->find();
    
    if (!$find) {
        return "-";
    }
    
    if ($find["groupid"] == 1) {
        return "总管理员";
    } else {
        if ($s == 0) {
            return '<a href="' . U('Admin/User/index', ['username' => $find['username']]) . '">' . $find["username"] . '</a>';
        } else {
            return $find["username"];
        }
    }
}

/**
 * 状态显示
 */
function status($pay_status)
{
    switch ($pay_status) {
        case 0:
            return "<span style='color:#f00'>未处理</span>";
        case 1:
            return "<span style='color:#F60'>成功,未返回</span>";
        case 2:
            return "<span style='color:#030'>成功,已返回</span>";
        case 3:
            return "<span style='color:#f00'>失败</span>";
        default:
            return "<span style='color:#999'>未知</span>";
    }
}

/**
 * 订单状态显示
 */
function check_status($pay_status)
{
    switch ($pay_status) {
        case 0:
            return "<span style='color:#f00'>不存在</span>";
        case 1:
            return "<span style='color:#F60'>支付中</span>";
        case 2:
            return "<span style='color:#030'>成功</span>";
        case 3:
            return "<span style='color:#f00'>失败</span>";
        case 4:
            return "<span style='color:#f00'>超时</span>";
        case 5:
            return "<span style='color:#030'>未查询</span>";
        default:
            return "<span style='color:#999'>未知</span>";
    }
}

/**
 * 数组转XML
 */
function arrayToXml($arr)
{
    $xml = '<?xml version="1.0" encoding="UTF-8"?><xml>';
    foreach ($arr as $key => $val) {
        if (is_numeric($val)) {
            $xml .= "<" . $key . ">" . $val . "</" . $key . ">";
        } else {
            $xml .= "<" . $key . "><![CDATA[" . $val . "]]></" . $key . ">";
        }
    }
    $xml .= "</xml>";
    return $xml;
}

/**
 * XML转数组
 */
function xmlToArray($xml)
{
    libxml_disable_entity_loader(true);
    $values = json_decode(json_encode(simplexml_load_string($xml, 'SimpleXMLElement', LIBXML_NOCDATA)), true);
    return $values;
}

/**
 * 获取订单号
 */
function get_requestord()
{
    return date('YmdHis') . substr(implode(NULL, array_map('ord', str_split(substr(uniqid('', true), 7, 17))), 0, 6) . randpw(5, 'NUMBER');
}

/**
 * 判断是否是手机端
 */
function isMobile()
{
    if (isset($_SERVER['HTTP_USER_AGENT'])) {
        $mobile_browser = 0;
        if (preg_match('/(up.browser|up.link|mmp|symbian|smartphone|midp|wap|phone|iphone|ipad|ipod|android|xoom)/i', strtolower($_SERVER['HTTP_USER_AGENT']))) {
            $mobile_browser++;
        }
        if (isset($_SERVER['HTTP_ACCEPT']) and (strpos(strtolower($_SERVER['HTTP_ACCEPT']), 'application/vnd.wap.xhtml+xml') !== false)) {
            $mobile_browser++;
        }
        if (isset($_SERVER['HTTP_X_WAP_PROFILE'])) {
            $mobile_browser++;
        }
        if (isset($_SERVER['HTTP_PROFILE'])) {
            $mobile_browser++;
        }
        $mobile_ua = strtolower(substr($_SERVER['HTTP_USER_AGENT'], 0, 4));
        $mobile_agents = array(
            'w3c', 'acs-', 'alav', 'alca', 'amoi', 'audi', 'avan', 'benq', 'bird', 'blac',
            'blaz', 'brew', 'cell', 'cldc', 'cmd-', 'dang', 'doco', 'eric', 'hipt', 'inno',
            'ipaq', 'java', 'jigs', 'kddi', 'keji', 'leno', 'lg-c', 'lg-d', 'lg-g', 'lge-',
            'maui', 'maxo', 'midp', 'mits', 'mmef', 'mobi', 'mot-', 'moto', 'mwbp', 'nec-',
            'newt', 'noki', 'oper', 'palm', 'pana', 'pant', 'phil', 'play', 'port', 'prox',
            'qwap', 'sage', 'sams', 'sany', 'sch-', 'sec-', 'send', 'seri', 'sgh-', 'shar',
            'sie-', 'siem', 'smal', 'smar', 'sony', 'sph-', 'symb', 't-mo', 'teli', 'tim-',
            'tosh', 'tsm-', 'upg1', 'upsi', 'vk-v', 'voda', 'wap-', 'wapa', 'wapi', 'wapp',
            'wapr', 'webc', 'winw', 'winw', 'xda', 'xda-'
        );
        if (in_array($mobile_ua, $mobile_agents)) {
            $mobile_browser++;
        }
        if (strpos(strtolower($_SERVER['ALL_HTTP']), 'operamini') !== false) {
            $mobile_browser++;
        }
        if (strpos(strtolower($_SERVER['HTTP_USER_AGENT']), 'windows') !== false) {
            $mobile_browser = 0;
        }
        if (strpos(strtolower($_SERVER['HTTP_USER_AGENT']), 'windows phone') !== false) {
            $mobile_browser++;
        }
        if ($mobile_browser > 0) {
            return true;
        }
    }
    return false;
}

/**
 * 判断是否是微信浏览器
 */
function is_weixin()
{
    if (strpos($_SERVER['HTTP_USER_AGENT'], 'MicroMessenger') !== false) {
        return true;
    }
    return false;
}

/**
 * 判断是否HTTPS
 */
function is_https()
{
    if (!empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') {
        return true;
    }
    if (!empty($_SERVER['HTTP_FRONT_END_HTTPS']) && strtolower($_SERVER['HTTP_FRONT_END_HTTPS']) !== 'off') {
        return true;
    }
    return false;
}

/**
 * 获取真实IP
 */
function getRealIp()
{
    $ip = $_SERVER['REMOTE_ADDR'];
    
    if (isset($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ips = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        $ip = trim($ips[0]);
    } elseif (isset($_SERVER['HTTP_CLIENT_IP'])) {
        $ip = $_SERVER['HTTP_CLIENT_IP'];
    } elseif (isset($_SERVER['HTTP_X_REAL_IP'])) {
        $ip = $_SERVER['HTTP_X_REAL_IP'];
    }
    
    if (!filter_var($ip, FILTER_VALIDATE_IP)) {
        $ip = $_SERVER['REMOTE_ADDR'];
    }
    
    return $ip;
}

/**
 * 获取根域名
 */
function getBaseDomain($url = '')
{
    if (!$url) {
        return null;
    }
    
    $state_domain = [
        'al', 'dz', 'af', 'ar', 'ae', 'aw', 'om', 'az', 'eg', 'et', 'ie', 'ee', 'ad', 'ao', 'ai', 'ag', 'at', 'au', 'mo', 'bb', 'pg', 'bs', 'pk', 'py', 'ps', 'bh', 'pa', 'br', 'by', 'bm', 'bg', 'mp', 'bj', 'be', 'is', 'pr', 'ba', 'pl', 'bo', 'bz', 'bw', 'bt', 'bf', 'bi', 'bv', 'kp', 'gq', 'dk', 'de', 'tl', 'tp', 'tg', 'dm', 'do', 'ru', 'ec', 'er', 'fr', 'fo', 'pf', 'gf', 'tf', 'va', 'ph', 'fj', 'fi', 'cv', 'fk', 'gm', 'cg', 'cd', 'co', 'cr', 'gg', 'gd', 'gl', 'ge', 'cu', 'gp', 'gu', 'gy', 'kz', 'ht', 'kr', 'nl', 'an', 'hm', 'hn', 'ki', 'dj', 'kg', 'gn', 'gw', 'ca', 'gh', 'ga', 'kh', 'cz', 'zw', 'cm', 'qa', 'ky', 'km', 'ci', 'kw', 'cc', 'hr', 'ke', 'ck', 'lv', 'ls', 'la', 'lb', 'lt', 'lr', 'ly', 'li', 're', 'lu', 'rw', 'ro', 'mg', 'im', 'mv', 'mt', 'mw', 'my', 'ml', 'mk', 'mh', 'mq', 'yt', 'mu', 'mr', 'us', 'um', 'as', 'vi', 'mn', 'ms', 'bd', 'pe', 'fm', 'mm', 'md', 'ma', 'mc', 'mz', 'mx', 'nr', 'np', 'ni', 'ne', 'ng', 'nu', 'no', 'nf', 'na', 'za', 'aq', 'gs', 'eu', 'pw', 'pn', 'pt', 'jp', 'se', 'ch', 'sv', 'ws', 'yu', 'sl', 'sn', 'cy', 'sc', 'sa', 'cx', 'st', 'sh', 'kn', 'lc', 'sm', 'pm', 'vc', 'lk', 'sk', 'si', 'sj', 'sz', 'sd', 'sr', 'sb', 'so', 'tj', 'tw', 'th', 'tz', 'to', 'tc', 'tt', 'tn', 'tv', 'tr', 'tm', 'tk', 'wf', 'vu', 'gt', 've', 'bn', 'ug', 'ua', 'uy', 'uz', 'es', 'eh', 'gr', 'hk', 'sg', 'nc', 'nz', 'hu', 'sy', 'jm', 'am', 'ac', 'ye', 'iq', 'ir', 'il', 'it', 'in', 'id', 'uk', 'vg', 'io', 'jo', 'vn', 'zm', 'je', 'td', 'gi', 'cl', 'cf', 'cn', 'yr',
        'com', 'arpa', 'edu', 'gov', 'int', 'mil', 'net', 'org', 'biz', 'info', 'pro', 'name', 'museum', 'coop', 'aero', 'xxx', 'idv', 'me', 'mobi', 'asia', 'ax', 'bl', 'bq', 'cat', 'cw', 'gb', 'jobs', 'mf', 'rs', 'su', 'sx', 'tel', 'travel'
    ];
    
    if (!preg_match("/^http/is", $url)) {
        $url = "http://" . $url;
    }
    
    $res = new \stdClass();
    $res->domain = null;
    $res->host = null;
    
    $url_parse = parse_url(strtolower($url));
    $urlarr = explode(".", $url_parse['host']);
    $count = count($urlarr);
    
    if ($count <= 2) {
        $res->domain = $url_parse['host'];
    } elseif ($count > 2) {
        $last = array_pop($urlarr);
        $last_1 = array_pop($urlarr);
        $last_2 = array_pop($urlarr);
        
        $res->domain = $last_1 . '.' . $last;
        $res->host = $last_2;
        
        if (in_array($last, $state_domain)) {
            $res->domain = $last_1 . '.' . $last;
            $res->host = implode('.', $urlarr);
        }
        
        if (in_array($last_1, $state_domain)) {
            $res->domain = $last_2 . '.' . $last_1 . '.' . $last;
            $res->host = implode('.', $urlarr);
        }
    }
    
    return $res;
}

/**
 * 生成商户号
 */
function generateMchNo()
{
    $mchno = date('ym') . mt_rand(10000, 99999);
    $count = Db::name('Member')->where(['id' => $mchno])->count();
    
    if ($count == 0) {
        return $mchno;
    } else {
        return generateMchNo();
    }
}

/**
 * 验证传输的数据
 */
function verifyData($datas)
{
    if (is_array($datas)) {
        $return = [];
        foreach ($datas as $k => $v) {
            $return[$k] = isset($_REQUEST[$k]) ? trim($_REQUEST[$k]) : '';
            if ($return[$k] === '') {
                showError($v);
            }
        }
        return $return;
    }
}

/**
 * 返回错误信息
 */
function showError($msg = '操作失败', $fields = [])
{
    header('Content-Type:application/json; charset=utf-8');
    $data = ['status' => 'error', 'msg' => $msg, 'data' => $fields];
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * 返回成功信息
 */
function showSuccess($msg = '操作成功', $fields = [])
{
    header('Content-Type:application/json; charset=utf-8');
    $data = ['status' => 'success', 'msg' => $msg, 'data' => $fields];
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * MD5签名
 */
function md5Sign($data, $key, $connect = '', $is_md5 = true)
{
    ksort($data);
    $string = '';
    foreach ($data as $k => $vo) {
        if ($vo !== '') {
            $string .= $k . '=' . $vo . '&';
        }
    }
    $string = rtrim($string, '&');
    $result = $string . $connect . $key;
    
    return $is_md5 ? md5($result) : $result;
}

/**
 * 创建签名
 */
function createSign($md5key, $list)
{
    ksort($list);
    $md5str = "";
    foreach ($list as $key => $val) {
        if (!empty($val)) {
            $md5str = $md5str . $key . "=" . $val . "&";
        }
    }
    $sign = strtoupper(md5($md5str . "key=" . $md5key));
    return $sign;
}

/**
 * CURL POST请求
 */
function curlPost($url, $data = '', $headers = [], $agent = '')
{
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_TIMEOUT, 299);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 30);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_HEADER, false);
    curl_setopt($ch, CURLOPT_USERAGENT, $agent);
    
    $file_contents = curl_exec($ch);
    $curlErrno = curl_errno($ch);
    if ($curlErrno) {
        throw new \Exception('CURL错误：' . curl_error($ch) . '(' . $curlErrno . ')');
    }
    curl_close($ch);
    
    return $file_contents;
}

/**
 * 发送POST请求JSON
 */
function http_post_json($url, $jsonStr)
{
    if (is_array($jsonStr)) {
        $jsonStr = http_build_query($jsonStr);
    }
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonStr);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    
    $data = curl_exec($ch);
    curl_close($ch);
    
    return $data;
}

/**
 * 金额格式化（去除多余零）
 */
function del0($s)
{
    $s = trim(strval($s));
    if (preg_match('#^-?\d+?\.0+$#', $s)) {
        return preg_replace('#^(-?\d+?)\.0+$#', '$1', $s);
    }
    if (preg_match('#^-?\d+?\.[0-9]+?0+$#', $s)) {
        return preg_replace('#^(-?\d+\.[0-9]+?)0+$#', '$1', $s);
    }
    return $s;
}

/**
 * 获取随机密码
 */
function randpw($len = 8, $format = 'ALL')
{
    $is_abc = $is_numer = 0;
    $password = $tmp = '';
    
    switch ($format) {
        case 'ALL':
            $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
            break;
        case 'CHAR':
            $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz';
            break;
        case 'NUMBER':
            $chars = '0123456789';
            break;
        default:
            $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
            break;
    }
    
    mt_srand((double)microtime() * 1000000 * getmypid());
    
    while (strlen($password) < $len) {
        $tmp = substr($chars, (mt_rand() % strlen($chars)), 1);
        if (($is_numer <> 1 && is_numeric($tmp) && $tmp > 0) || $format == 'CHAR') {
            $is_numer = 1;
        }
        if (($is_abc <> 1 && preg_match('/[a-zA-Z]/', $tmp)) || $format == 'NUMBER') {
            $is_abc = 1;
        }
        $password .= $tmp;
    }
    
    if ($is_numer <> 1 || $is_abc <> 1 || empty($password)) {
        $password = randpw($len, $format);
    }
    
    return $password;
}

/**
 * 权重算法
 */
function getWeight($proArr)
{
    $result = [];
    foreach ($proArr as $key => $val) {
        $arr[$key] = $val['weight'];
    }
    
    $proSum = array_sum($arr);
    asort($arr);
    
    foreach ($arr as $k => $v) {
        $randNum = mt_rand(1, $proSum);
        if ($randNum <= $v) {
            $result = $proArr[$k];
            break;
        } else {
            $proSum -= $v;
        }
    }
    
    return $result;
}

/**
 * 时间戳格式化
 */
function time_format($time = null, $format = 'Y-m-d H:i')
{
    $time = $time === null ? time() : intval($time);
    return date($format, $time);
}

/**
 * 秒转时间格式
 */
function sec2Time($time)
{
    if (is_numeric($time)) {
        $value = [
            "years" => 0, "days" => 0, "hours" => 0,
            "minutes" => 0, "seconds" => 0,
        ];
        if ($time >= 31556926) {
            $value["years"] = floor($time / 31556926);
            $time = ($time % 31556926);
        }
        if ($time >= 86400) {
            $value["days"] = floor($time / 86400);
            $time = ($time % 86400);
        }
        if ($time >= 3600) {
            $value["hours"] = floor($time / 3600);
            $time = ($time % 3600);
        }
        if ($time >= 60) {
            $value["minutes"] = floor($time / 60);
            $time = ($time % 60);
        }
        $value["seconds"] = floor($time);
        $t = '';
        if ($value["years"] > 0) {
            $t .= $value["years"] . "年";
        }
        if ($value["days"] > 0) {
            $t .= $value["days"] . "天";
        }
        if ($value["hours"] > 0) {
            $t .= $value["hours"] . "小时";
        }
        if ($value["minutes"] > 0) {
            $t .= $value["minutes"] . "分";
        }
        if ($value["seconds"] > 0) {
            $t .= $value["seconds"] . "秒";
        }
        return $t;
    } else {
        return false;
    }
}

/**
 * 递归创建多级目录
 */
function mkdirs($dir, $mode = 0777)
{
    if (is_dir($dir) || @mkdir($dir, $mode)) {
        return true;
    }
    if (!mkdirs(dirname($dir), $mode)) {
        return false;
    }
    
    return @mkdir($dir, $mode);
}

/**
 * 写日志
 */
function logResult($word = '')
{
    $fp = fopen(ROOT_PATH . "log.txt", "a");
    flock($fp, LOCK_EX);
    fwrite($fp, "执行日期：" . strftime("%Y%m%d%H%M%S", time()) . "\n" . $word . "\n");
    flock($fp, LOCK_UN);
    fclose($fp);
}

/**
 * 支付日志
 */
function PaymentLogs($file, $text)
{
    $filePath = ROOT_PATH . 'Data/' . date('Ymd') . '/';
    if (@mkdirs($filePath)) {
        @chmod($filePath, 0777);
        $destination = $filePath . $file . '.log';
        if (!file_exists($destination)) {
            @fopen($destination, 'wb');
            @chmod($destination, 0777);
        }
        @file_put_contents($destination, "【" . date('Y-m-d H:i:s') . "】\r\n" . $text . "\r\n\r\n", FILE_APPEND);
        return true;
    }
    return false;
}

/**
 * 获取毫秒级时间戳
 */
function getMillisecond()
{
    $time = microtime(true);
    $milliseconds = round($time * 1000);
    return $milliseconds;
}

/**
 * 导出CSV
 */
function exportCsv($list, $title)
{
    $file_name = "CSV" . date("mdHis", time()) . ".csv";
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename=' . $file_name);
    header('Cache-Control:must-revalidate,post-check=0,pre-check=0');
    header('Expires:0');
    header('Pragma:public');
    
    $file = fopen('php://output', "a");
    
    foreach ($title as $v) {
        $tit[] = iconv('UTF-8', 'GB2312//IGNORE', $v);
    }
    fputcsv($file, $tit);
    
    foreach ($list as $v) {
        foreach ($v as $t) {
            $tarr[] = iconv('UTF-8', 'GB2312//IGNORE', $t . "\t");
        }
        fputcsv($file, $tarr);
        unset($tarr);
    }
    
    unset($list);
    fclose($file);
    exit();
}

/**
 * Redis连接
 */
function redis_connect()
{
    $config = Config::get('database.redis');
    $redis = new \think\cache\driver\Redis($config);
    return $redis;
}

/**
 * RSA签名
 */
function getSign($content, $privateKey)
{
    $privateKey = "-----BEGIN RSA PRIVATE KEY-----\n" .
        wordwrap($privateKey, 64, "\n", true) .
        "\n-----END RSA PRIVATE KEY-----";
    
    $key = openssl_get_privatekey($privateKey);
    openssl_sign($content, $signature, $key, "SHA256");
    openssl_free_key($key);
    $sign = base64_encode($signature);
    return $sign;
}

/**
 * RSA验签
 */
function verify($content, $sign, $publicKey)
{
    $publicKey = "-----BEGIN PUBLIC KEY-----\n" .
        wordwrap($publicKey, 64, "\n", true) .
        "\n-----END PUBLIC KEY-----";
    
    $key = openssl_get_publickey($publicKey);
    $ok = openssl_verify($content, base64_decode($sign), $key, 'SHA256');
    openssl_free_key($key);
    return $ok;
}

/**
 * 二维数组排序
 */
function arraySort($array, $keys, $sort = SORT_DESC)
{
    $keysValue = [];
    foreach ($array as $k => $v) {
        $keysValue[$k] = $v[$keys];
    }
    array_multisort($keysValue, $sort, $array);
    return $array;
}

/**
 * nonce字符串
 */
function nonceStr($length = 32)
{
    $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $randomString = '';
    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[rand(0, strlen($characters) - 1)];
    }
    return $randomString;
}

/**
 * 获取支付类型名称
 */
function getPaytype($id)
{
    $paytypes = C('PAYTYPES');
    foreach ($paytypes as $item) {
        $return[$item['id']] = $item;
    }
    return isset($return[$id]['name']) ? $return[$id]['name'] : '----';
}

/**
 * 获取支付币种
 */
function getPaytypeCurrency($id)
{
    $paytypes = C('PAYTYPES');
    foreach ($paytypes as $item) {
        $return[$item['id']] = $item;
    }
    return isset($return[$id]['currency']) ? $return[$id]['currency'] : '----';
}

/**
 * 资金变动记录
 */
function moneychangeadd($arrayField)
{
    $moneychangeModel = D('Moneychange');
    $tablename = $moneychangeModel->getRealTableName($arrayField['datetime']);
    $res = Db::table($tablename)->insert($arrayField);
    return $res;
}

/**
 * 代付驳回/失败金额返回
 */
function Reject($reject, $return = [], $tableName = '')
{
    $id = $reject['id'];
    $message = $reject['message'];
    $status = $reject['status'];
    
    $contentstr = $status == '6' ? '代付驳回' : '支付失败';
    
    if (!intval($id)) {
        return false;
    }
    
    $wttklistModel = D('Wttklist');
    
    if ($tableName == '') {
        $tables = $wttklistModel->getTables();
        foreach ($tables as $v) {
            $withdraw = Db::table($v)->where('id=' . $id)->find();
            if (!empty($withdraw)) {
                $tableName = $v;
                break;
            }
        }
    } else {
        $withdraw = Db::table($tableName)->where(['id' => $id])->find();
    }
    
    if (empty($withdraw)) {
        return false;
    }
    
    $memberModel = Db::name('Member');
    $memberInfo = $memberModel->where(['id' => $withdraw['userid']])->lock(true)->find();
    
    $res = $memberModel->where(['id' => $withdraw['userid']])->update([
        'balance' => Db::raw("balance+{$withdraw['tkmoney']}")
    ]);
    
    if (!$res) {
        return false;
    }
    
    $ymoney = $memberInfo['balance'];
    
    // 记录流水
    $arrayField = [
        "userid" => $withdraw['userid'],
        "ymoney" => $ymoney,
        "money" => $withdraw['tkmoney'],
        "gmoney" => $ymoney + $withdraw['tkmoney'],
        "datetime" => date("Y-m-d H:i:s"),
        "tongdao" => 0,
        "transid" => $withdraw['orderid'],
        "orderid" => $withdraw['out_trade_no'],
        "lx" => 18,
        'contentstr' => $contentstr . ': ' . $withdraw['orderid'],
        "currency" => $withdraw['currency'],
    ];
    
    $moneychangeModel = D('Moneychange');
    $tablename = $moneychangeModel->getRealTableName($arrayField['datetime']);
    $res = Db::table($tablename)->insert($arrayField);
    
    if (!$res) {
        return false;
    }
    
    // 代付驳回退回手续费
    if ($withdraw['df_charge_type'] && $withdraw['sxfmoney'] > 0) {
        $res1 = $memberModel->where(['id' => $withdraw['userid']])->update([
            'balance' => Db::raw("balance+{$withdraw['sxfmoney']}")
        ]);
        
        if (!$res1) {
            return false;
        }
        
        $chargeField = [
            "userid" => $withdraw['userid'],
            "ymoney" => $ymoney + $withdraw['tkmoney'],
            "money" => $withdraw['sxfmoney'],
            "gmoney" => $ymoney + $withdraw['tkmoney'] + $withdraw['sxfmoney'],
            "datetime" => date("Y-m-d H:i:s"),
            "tongdao" => 0,
            "transid" => $withdraw['orderid'],
            "orderid" => $withdraw['out_trade_no'],
            "lx" => 19,
            'contentstr' => $contentstr . ' 结算退回手续费',
            "currency" => $withdraw['currency'],
        ];
        
        $moneychangeModel = D('Moneychange');
        $tablename = $moneychangeModel->getRealTableName($chargeField['datetime']);
        $res = Db::table($tablename)->insert($chargeField);
        
        if (!$res) {
            return false;
        }
    }
    
    $data = [
        'status' => $status,
        "cldatetime" => date("Y-m-d H:i:s"),
        'memo' => $message
    ];
    $data = array_merge($data, $return);
    
    $res = Db::table($tableName)->where(['id' => $id])->update($data);
    
    return $res !== false;
}

/**
 * 生成用户数据
 */
function generateUser($user, $siteconfig = null)
{
    if (empty($siteconfig)) {
        $siteconfig = Db::name('Websiteconfig')->find();
    }
    
    $password = $user['password'] ?: random_str(6);
    $activatecode = md5(md5($user['username']) . md5($password) . md5($user['email']) . C('DATA_AUTH_KEY'));
    $authorized = $siteconfig['authorized'] ? 0 : 1;
    $register_need_activate = $siteconfig['register_need_activate'] ? 0 : 1;
    $salt = rand(1000, 9999);
    
    if (!empty($user['verifycode']['fmusernameid']) && !$user['verifycode']['is_admin']) {
        $parentid = $user['verifycode']['fmusernameid'];
    } else {
        $parentid = 1;
    }
    
    $userdata = [
        'origin_password' => $password,
        'username' => $user['username'],
        'password' => md5($password . $salt),
        'paypassword' => md5('123456'),
        'parentid' => $parentid,
        'email' => $user['email'],
        'groupid' => !empty($user['verifycode']['regtype']) ? $user['verifycode']['regtype'] : 4,
        'regdatetime' => time(),
        'activate' => $activatecode,
        'authorized' => $authorized,
        'apikey' => random_str(),
        'salt' => $salt,
        'status' => $register_need_activate,
        'df_domain' => '',
        'df_ip' => ''
    ];
    
    if (!empty($siteconfig['random_mchno'])) {
        $mchno = generateMchNo();
        $userdata['id'] = $mchno;
    }
    
    return array_merge($user, $userdata);
}

/**
 * 获取用户名称
 */
function getusername($id)
{
    if ($id == 0) {
        return "-";
    }
    $username = Db::name('Member')->where(["id" => $id])->value("username");
    return $username ?: "-";
}

/**
 * 获取产品名称
 */
function getProduct($id)
{
    return Db::name('Product')->where(['id' => $id])->value("name");
}
