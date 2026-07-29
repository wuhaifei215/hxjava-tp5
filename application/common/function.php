<?php
// +----------------------------------------------------------------------
// | 公共函数库
// +----------------------------------------------------------------------

use think\Db;
use think\Cache;
use think\Session;

/**
 * 发送邮件
 */
function sendEmail($sendAddress, $subject = "支付平台", $msgHTML = "支付平台")
{
    $config = Db::name('Email')->find();
    vendor('PHPMailer.PHPMailerAutoload');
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
 * 获取用户名
 */
function getusername($id)
{
    if ($id == 0) {
        return "-";
    }
    return Db::name('Member')->where(['id' => $id])->value('username') ?: "-";
}

/**
 * 获取用户类型名称
 */
function usertype($user_type)
{
    return Db::name('AuthGroup')->where(['id' => $user_type])->value('title') ?: '';
}

/**
 * 获取管理员类型名称
 */
function sjusertype($id)
{
    $usertype = Db::name('User')->where(['id' => $id])->value('usertype');
    
    $types = [
        0 => '系统总管理员',
        1 => '系统子管理员',
        2 => '分站管理员',
        3 => '分站子管理员',
        4 => '普通商户',
        5 => '普通代理商',
        6 => '独立代理商',
    ];
    
    return $types[$usertype] ?? '未知';
}

/**
 * 获取上级用户名
 */
function getParentName($uid, $s = 0)
{
    if (!$uid) {
        return "-";
    }
    $find = Db::name('Member')->where(['id' => $uid])->field('id,username,groupid')->find();
    if (!$find) {
        return "-";
    }
    if ($find["groupid"] == 1) {
        return "总管理员";
    }
    if ($s == 0) {
        return '<a href="' . url('admin/User/index', ['username' => $find['username']]) . '">' . $find["username"] . '</a>';
    }
    return $find["username"];
}

/**
 * 订单状态显示
 */
function status($pay_status)
{
    $statuses = [
        0 => "<span style='color:#f00'>未处理</span>",
        1 => "<span style='color:#F60'>成功,未返回</span>",
        2 => "<span style='color:#030'>成功,已返回</span>",
        3 => "<span style='color:#f00'>失败</span>",
    ];
    return $statuses[$pay_status] ?? '';
}

/**
 * 支付状态显示
 */
function check_status($pay_status)
{
    $statuses = [
        0 => "<span style='color:#f00'>不存在</span>",
        1 => "<span style='color:#F60'>支付中</span>",
        2 => "<span style='color:#030'>成功</span>",
        3 => "<span style='color:#f00'>失败</span>",
        4 => "<span style='color:#f00'>超时</span>",
        5 => "<span style='color:#030'>未查询</span>",
    ];
    return $statuses[$pay_status] ?? '';
}

/**
 * 获取支付类型名称
 */
function getPaytype($id)
{
    $paytypes = config('paytypes');
    if (isset($paytypes[$id])) {
        return $paytypes[$id]['name'] ?? '----';
    }
    return '----';
}

/**
 * 金额格式化 - 去除小数点后的0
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
 * 生成随机密码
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
    return date('YmdHis') . substr(implode(NULL, array_map('ord', str_split(substr(uniqid('', true), 7, 17), 1))), 0, 6) . randpw(5, 'NUMBER');
}

/**
 * 判断是否手机端
 */
function isMobile()
{
    $mobile_browser = '0';
    if (preg_match('/(up.browser|up.link|mmp|symbian|smartphone|midp|wap|phone|iphone|ipad|ipod|android|xoom)/i', strtolower($_SERVER['HTTP_USER_AGENT']))) {
        $mobile_browser++;
    }
    if ((isset($_SERVER['HTTP_ACCEPT'])) and (strpos(strtolower($_SERVER['HTTP_ACCEPT']), 'application/vnd.wap.xhtml+xml') !== false)) {
        $mobile_browser++;
    }
    if (isset($_SERVER['HTTP_X_WAP_PROFILE'])) {
        $mobile_browser++;
    }
    if (isset($_SERVER['HTTP_PROFILE'])) {
        $mobile_browser++;
    }
    $mobile_ua = strtolower(substr($_SERVER['HTTP_USER_AGENT'], 0, 4));
    $mobile_agents = [
        'w3c ', 'acs-', 'alav', 'alca', 'amoi', 'audi', 'avan', 'benq', 'bird', 'blac',
        'blaz', 'brew', 'cell', 'cldc', 'cmd-', 'dang', 'doco', 'eric', 'hipt', 'inno',
        'ipaq', 'java', 'jigs', 'kddi', 'keji', 'leno', 'lg-c', 'lg-d', 'lg-g', 'lge-',
        'maui', 'maxo', 'midp', 'mits', 'mmef', 'mobi', 'mot-', 'moto', 'mwbp', 'nec-',
        'newt', 'noki', 'oper', 'palm', 'pana', 'pant', 'phil', 'play', 'port', 'prox',
        'qwap', 'sage', 'sams', 'sany', 'sch-', 'sec-', 'send', 'seri', 'sgh-', 'shar',
        'sie-', 'siem', 'smal', 'smar', 'sony', 'sph-', 'symb', 't-mo', 'teli', 'tim-',
        'tosh', 'tsm-', 'upg1', 'upsi', 'vk-v', 'voda', 'wap-', 'wapa', 'wapi', 'wapp',
        'wapr', 'webc', 'winw', 'winw', 'xda', 'xda-'
    ];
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
    return $mobile_browser > 0;
}

/**
 * 判断是否微信浏览器
 */
function is_weixin()
{
    if (strpos($_SERVER['HTTP_USER_AGENT'], 'MicroMessenger') !== false) {
        return true;
    }
    return false;
}

/**
 * 获取客户端IP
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
        return $url;
    }
    
    $state_domain = [
        'com', 'arpa', 'edu', 'gov', 'int', 'mil', 'net', 'org', 'biz', 'info', 'pro',
        'name', 'museum', 'coop', 'aero', 'xxx', 'idv', 'me', 'mobi', 'asia', 'cn', 'hk',
        'jp', 'kr', 'tw', 'sg', 'my', 'th', 'vn', 'id', 'ph', 'br', 'mx', 'co', 'in'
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
        
        if (in_array($last, $state_domain)) {
            $last_2 = array_pop($urlarr);
            $res->domain = $last_1 . '.' . $last;
            $res->host = $last_2 ? implode('.', array_merge($urlarr, [$last_2])) : '';
        } else {
            $res->domain = $last_1 . '.' . $last;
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
    }
    return generateMchNo();
}

/**
 * 验证传输数据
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
 * 检查登录状态
 */
function isLogin()
{
    $user = Session::get('admin_auth');
    if (!is_array($user)) {
        showError('访问错误！');
    }
    ksort($user);
    if (Session::get('admin_auth_sign') != sha1(http_build_query($user))) {
        showError('访问错误！');
    }
}

/**
 * 显示错误
 */
function showError($msg = '操作失败', $fields = [])
{
    header('Content-Type:application/json; charset=utf-8');
    $data = ['status' => 'error', 'msg' => $msg, 'data' => $fields];
    echo json_encode($data, 320);
    exit;
}

/**
 * 显示成功
 */
function showSuccess($msg = '操作成功', $fields = [])
{
    header('Content-Type:application/json; charset=utf-8');
    $data = ['status' => 'success', 'msg' => $msg, 'data' => $fields];
    echo json_encode($data, 320);
    exit;
}

/**
 * 创建签名
 */
function createSign($Md5key, $list)
{
    ksort($list);
    $md5str = "";
    foreach ($list as $key => $val) {
        if (!empty($val)) {
            $md5str = $md5str . $key . "=" . $val . "&";
        }
    }
    $sign = strtoupper(md5($md5str . "key=" . $Md5key));
    return $sign;
}

/**
 * 发送POST请求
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
 * 记录日志
 */
function PaymentLogs($file, $text)
{
    $filePath = './runtime/log/' . date('Ymd') . '/';
    if (mkdirs($filePath)) {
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
 * 递归创建目录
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
 * 获取毫秒时间戳
 */
function getMillisecond()
{
    $time = microtime(true);
    return round($time * 1000);
}

/**
 * curl POST请求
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
 * 时间格式化
 */
function time_format($time = null, $format = 'Y-m-d H:i')
{
    $time = $time === null ? time() : intval($time);
    return date($format, $time);
}
