<?php
// +----------------------------------------------------------------------
// | ThinkPHP 5 公共函数库
// | 从TP3迁移，保持API兼容
// +----------------------------------------------------------------------

use think\Db;
use think\facade\Cache;
use think\facade\Config;
use think\facade\Session;
use think\facade\Url;

// ============================================================================
// 签名/加密函数
// ============================================================================

/**
 * 创建MD5签名
 * @param string $Md5key 密钥
 * @param array $list 参数列表
 * @return string
 */
function createSign(string $Md5key, array $list): string
{
    ksort($list);
    $md5str = '';
    foreach ($list as $key => $val) {
        if (!empty($val) && $val !== '' && $val !== null) {
            $md5str .= $key . '=' . $val . '&';
        }
    }
    return strtoupper(md5($md5str . 'key=' . $Md5key));
}

/**
 * MD5签名（可配置盐值）
 * @param array $data 参数
 * @param string $key 密钥
 * @param string $connect 连接符
 * @param bool $is_md5 是否MD5
 * @return string
 */
function md5Sign(array $data, string $key, string $connect = '', bool $is_md5 = true): string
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
 * RSA签名
 * @param string $string 签名字符串
 * @param string|resource $filePath 证书路径或内容
 * @param string $sign 签名（为空则加密）
 * @return string|bool
 */
function rsaEncryptVerify(string $string, $filePath, string $sign = '')
{
    $content = is_file($filePath) ? file_get_contents($filePath) : $filePath;
    
    if ($sign === '') {
        $key = openssl_get_privatekey($content);
        openssl_sign($string, $result, $key);
        return base64_encode($result);
    } else {
        $key = openssl_get_publickey($content);
        return openssl_verify($string, $sign, $key) === 1;
    }
}

/**
 * SHA256+RSA签名
 * @param string $content 内容
 * @param string $privateKey 私钥
 * @return string
 */
function getSign(string $content, string $privateKey): string
{
    $privateKey = "-----BEGIN RSA PRIVATE KEY-----\n" .
        wordwrap($privateKey, 64, "\n", true) .
        "\n-----END RSA PRIVATE KEY-----";
    
    $key = openssl_get_privatekey($privateKey);
    openssl_sign($content, $signature, $key, 'SHA256');
    openssl_free_key($key);
    
    return base64_encode($signature);
}

/**
 * SHA256+RSA验签
 * @param string $content 内容
 * @param string $sign 签名
 * @param string $publicKey 公钥
 * @return int
 */
function verify(string $content, string $sign, string $publicKey): int
{
    $publicKey = "-----BEGIN PUBLIC KEY-----\n" .
        wordwrap($publicKey, 64, "\n", true) .
        "\n-----END PUBLIC KEY-----";
    
    $key = openssl_get_publickey($publicKey);
    $ok = openssl_verify($content, base64_decode($sign), $key, 'SHA256');
    openssl_free_key($key);
    
    return $ok;
}

// ============================================================================
// HTTP请求函数
// ============================================================================

/**
 * POST请求
 * @param string $url URL
 * @param string $data 数据
 * @param array $headers 请求头
 * @param string $agent User-Agent
 * @return string
 */
function curlPost(string $url, string $data = '', array $headers = [], string $agent = ''): string
{
    $ch = curl_init();
    
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $data,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 299,
        CURLOPT_CONNECTTIMEOUT => 30,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_HEADER => false,
        CURLOPT_USERAGENT => $agent ?: 'Mozilla/5.0',
    ]);
    
    $result = curl_exec($ch);
    $errno = curl_errno($ch);
    
    if ($errno) {
        trace('CURL错误: ' . curl_error($ch) . '(' . $errno . ')', 'error');
    }
    
    curl_close($ch);
    
    return $result ?: '';
}

/**
 * JSON POST请求
 * @param string $url URL
 * @param array|string $jsonStr 数据
 * @return string
 */
function http_post_json(string $url, $jsonStr): string
{
    if (is_array($jsonStr)) {
        $jsonStr = http_build_query($jsonStr);
    }
    
    $ch = curl_init();
    
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $jsonStr,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
    ]);
    
    $result = curl_exec($ch);
    curl_close($ch);
    
    return $result ?: '';
}

/**
 * 发送表单POST
 * @param string $url URL
 * @param array $data 数据
 * @param string $referer 来源
 * @return string
 */
function sendForm(string $url, array $data, string $referer): string
{
    $headers['Content-Type'] = 'application/x-www-form-urlencoded; charset=utf-8';
    $headerArr = [];
    foreach ($headers as $n => $v) {
        $headerArr[] = $n . ':' . $v;
    }
    
    $ch = curl_init();
    
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query($data),
        CURLOPT_HTTPHEADER => $headerArr,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_REFERER => 'http://' . $referer . '/',
        CURLOPT_TIMEOUT => 30,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
    ]);
    
    $result = curl_exec($ch);
    curl_close($ch);
    
    return $result ?: '';
}

// ============================================================================
// 订单相关函数
// ============================================================================

/**
 * 生成订单号
 * @return string
 */
function get_requestord(): string
{
    return date('YmdHis') . mt_rand(100000, 999999);
}

/**
 * 获取毫秒时间戳
 * @return int
 */
function getMillisecond(): int
{
    return (int)(microtime(true) * 1000);
}

/**
 * 生成随机字符串
 * @param int $length 长度
 * @return string
 */
function random_str(int $length = 32): string
{
    $chars = 'abcdefghijklmnopqrstuvwxyz0123456789';
    $str = '';
    for ($i = 0; $i < $length; $i++) {
        $str .= $chars[mt_rand(0, strlen($chars) - 1)];
    }
    return $str;
}

/**
 * 生成Nonce字符串
 * @param int $length 长度
 * @return string
 */
function nonceStr(int $length = 32): string
{
    $chars = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $str = '';
    for ($i = 0; $i < $length; $i++) {
        $str .= $chars[rand(0, strlen($chars) - 1)];
    }
    return $str;
}

// ============================================================================
// 金额处理函数
// ============================================================================

/**
 * 金额格式化（千分位）
 * @param mixed $money 金额
 * @return string
 */
function doFormatMoney($money): string
{
    return number_format(floatval($money), 2, '.', ',');
}

/**
 * 去除金额后缀0
 * @param mixed $s 金额
 * @return string
 */
function del0($s): string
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

// ============================================================================
// XML处理函数
// ============================================================================

/**
 * 数组转XML
 * @param array $arr 数据
 * @return string
 */
function arrayToXml(array $arr): string
{
    $xml = '<?xml version="1.0" encoding="UTF-8"?><xml>';
    foreach ($arr as $key => $val) {
        if (is_numeric($val)) {
            $xml .= "<{$key}>{$val}</{$key}>";
        } else {
            $xml .= "<{$key}><![CDATA[{$val}]]></{$key}>";
        }
    }
    $xml .= '</xml>';
    return $xml;
}

/**
 * XML转数组
 * @param string $xml XML字符串
 * @return array
 */
function xmlToArray(string $xml): array
{
    libxml_disable_entity_loader(true);
    return json_decode(json_encode(simplexml_load_string($xml, 'SimpleXMLElement', 
        LIBXML_NOCDATA)), true) ?: [];
}

// ============================================================================
// IP相关函数
// ============================================================================

/**
 * 获取真实IP
 * @return string
 */
function getRealIp(): string
{
    $ip = '0.0.0.0';
    
    if (isset($_SERVER['HTTP_X_FORWARDED_FOR']) && $_SERVER['HTTP_X_FORWARDED_FOR']) {
        $ips = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        $ip = trim($ips[0]);
    } elseif (isset($_SERVER['HTTP_CLIENT_IP'])) {
        $ip = $_SERVER['HTTP_CLIENT_IP'];
    } elseif (isset($_SERVER['HTTP_X_REAL_IP'])) {
        $ip = $_SERVER['HTTP_X_REAL_IP'];
    } elseif (isset($_SERVER['REMOTE_ADDR'])) {
        $ip = $_SERVER['REMOTE_ADDR'];
    }
    
    if (!filter_var($ip, FILTER_VALIDATE_IP)) {
        $ip = '0.0.0.0';
    }
    
    return $ip;
}

/**
 * 获取客户端IP（旧版兼容）
 * @return string
 */
function get_client_ip(): string
{
    return getRealIp();
}

/**
 * HTTPS检测
 * @return bool
 */
function is_https(): bool
{
    if (isset($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') {
        return true;
    }
    if (isset($_SERVER['HTTP_FRONT_END_HTTPS']) && strtolower($_SERVER['HTTP_FRONT_END_HTTPS']) !== 'off') {
        return true;
    }
    return false;
}

// ============================================================================
// 域名相关函数
// ============================================================================

/**
 * 获取来路域名
 * @return string
 */
function getHttpReferer(): string
{
    return $_SERVER['HTTP_REFERER'] ?? '';
}

/**
 * 取得根域名
 * @param string $url URL
 * @return object|null
 */
function getBaseDomain(string $url = '')
{
    if (!$url) {
        return null;
    }
    
    $stateDomain = [
        'com', 'arpa', 'edu', 'gov', 'int', 'mil', 'net', 'org', 'biz', 
        'info', 'pro', 'name', 'museum', 'coop', 'aero', 'xxx', 'idv',
        'me', 'mobi', 'asia', 'cn', 'hk', 'sg', 'tw', 'jp', 'kr', 'vn',
        'ph', 'id', 'my', 'th', 'br', 'mx', 'in', 'pk', 'bd', 'ru',
        // ... 更多顶级域名
    ];
    
    if (!preg_match('/^http/is', $url)) {
        $url = 'http://' . $url;
    }
    
    $urlParse = parse_url(strtolower($url));
    $urlArr = explode('.', $urlParse['host'] ?? '');
    $count = count($urlArr);
    
    if ($count <= 2) {
        return (object)['domain' => $urlParse['host'] ?? '', 'host' => ''];
    }
    
    $last = array_pop($urlArr);
    $last1 = array_pop($urlArr);
    $last2 = array_pop($urlArr);
    
    $result = (object)[
        'domain' => $last1 . '.' . $last,
        'host' => $last2,
    ];
    
    if (in_array($last, $stateDomain)) {
        $result->domain = $last1 . '.' . $last;
        $result->host = implode('.', $urlArr);
    }
    
    if (in_array($last1, $stateDomain)) {
        $result->domain = $last2 . '.' . $last1 . '.' . $last;
        $result->host = implode('.', $urlArr);
    }
    
    return $result;
}

/**
 * Url中取主机域名
 * @param string $url URL
 * @return string
 */
function getHost(string $url): string
{
    $temp = parse_url($url);
    return $temp['host'] ?? '';
}

// ============================================================================
// 设备检测函数
// ============================================================================

/**
 * 判断是否是手机端
 * @return bool
 */
function isMobile(): bool
{
    $ua = strtolower($_SERVER['HTTP_USER_AGENT'] ?? '');
    
    $mobileKeywords = [
        'up.browser', 'up.link', 'mmp', 'symbian', 'smartphone', 'midp', 
        'wap', 'phone', 'iphone', 'ipad', 'ipod', 'android', 'xoom',
    ];
    
    foreach ($mobileKeywords as $keyword) {
        if (strpos($ua, $keyword) !== false) {
            return true;
        }
    }
    
    return false;
}

/**
 * 判断是否微信浏览器
 * @return bool
 */
function is_weixin(): bool
{
    return strpos(($_SERVER['HTTP_USER_AGENT'] ?? ''), 'MicroMessenger') !== false;
}

// ============================================================================
// 日志函数
// ============================================================================

/**
 * 获取运行时目录
 * @return string
 */
function runtime_path(): string
{
    return ROOT_PATH . 'runtime' . DIRECTORY_SEPARATOR;
}

/**
 * 记录日志
 * @param string $word 日志内容
 */
function logResult(string $word = ''): void
{
    $file = runtime_path() . 'log.txt';
    $content = "执行日期：" . date('Y-m-d H:i:s') . "\n" . $word . "\n";
    file_put_contents($file, $content, FILE_APPEND);
}

/**
 * 订单日志
 * @param string $file 文件名
 * @param string $notify 标题
 * @param string $notifystr 内容
 * @return bool
 */
function log_place_order(string $file, string $notify, string $notifystr): bool
{
    $dir = runtime_path() . date('Ymd') . DIRECTORY_SEPARATOR;
    
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    
    $dest = $dir . $file . '.log';
    $content = "【" . date('Y-m-d H:i:s') . "】\n{$notify}：{$notifystr}\n\n";
    
    $result = file_put_contents($dest, $content, FILE_APPEND);
    
    return $result !== false;
}

/**
 * 服务通知日志
 * @param string $orderid 订单号
 * @param string $url 通知地址
 * @param string $notifystr 通知报文
 * @param int $httpCode HTTP状态码
 * @param string $return 返回内容
 * @return bool
 */
function log_server_notify(string $orderid, string $url, string $notifystr, 
    int $httpCode, string $return): bool
{
    $dir = runtime_path() . 'server_notify' . DIRECTORY_SEPARATOR;
    
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    
    $file = $dir . date('y_m_d') . '.log';
    $content = "【" . date('Y-m-d H:i:s') . "】\n" .
               "订单号：{$orderid}\n" .
               "通知地址：{$url}\n" .
               "通知报文：{$notifystr}\n" .
               "HTTP状态：{$httpCode}\n" .
               "返回：{$return}\n\n";
    
    $result = file_put_contents($file, $content, FILE_APPEND);
    
    return $result !== false;
}

/**
 * 支付日志
 * @param string $file 文件名
 * @param string $text 内容
 * @return bool
 */
function PaymentLogs(string $file, string $text): bool
{
    return log_place_order($file, '', $text);
}

// ============================================================================
// 返回值函数
// ============================================================================

/**
 * 返回错误
 * @param string $msg 错误消息
 * @param array $fields 额外数据
 */
function showError(string $msg = '操作失败', array $fields = []): void
{
    header('Content-Type:application/json; charset=utf-8');
    echo json_encode([
        'status' => 'error',
        'msg' => $msg,
        'data' => $fields,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * 返回成功
 * @param string $msg 成功消息
 * @param array $fields 额外数据
 */
function showSuccess(string $msg = '操作成功', array $fields = []): void
{
    header('Content-Type:application/json; charset=utf-8');
    echo json_encode([
        'status' => 'success',
        'msg' => $msg,
        'data' => $fields,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// ============================================================================
// 邮件/短信函数
// ============================================================================

/**
 * 发送邮件
 * @param string $SendAddress 收件地址
 * @param string $subject 主题
 * @param string $msgHTML 内容
 * @param int $Websiteid 网站ID
 * @return bool|string
 */
function sendEmail(string $SendAddress, string $subject = '支付平台', string $msgHTML = '支付平台')
{
    try {
        $config = Db::name('email')->find();
        
        if (!$config) {
            return false;
        }
        
        // 使用PHPMailer发送
        $mail = new \PHPMailer\PHPMailer\PHPMailer();
        $mail->isSMTP();
        $mail->CharSet = 'UTF-8';
        $mail->Host = $config['smtp_host'];
        $mail->SMTPAuth = true;
        $mail->Username = $config['smtp_user'];
        $mail->Password = $config['smtp_pass'];
        $mail->SMTPSecure = ($config['smtp_host'] == 'smtp.qq.com' || $config['smtp_port'] == 465) ? 'ssl' : '';
        $mail->Port = $config['smtp_port'];
        $mail->setFrom($config['smtp_email'], $config['smtp_name']);
        $mail->addAddress($SendAddress);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $msgHTML;
        
        return $mail->send() ? true : $mail->ErrorInfo;
    } catch (\Exception $e) {
        trace('邮件发送失败: ' . $e->getMessage(), 'error');
        return false;
    }
}

/**
 * 发送短信
 * @param string $mobile 手机号
 * @param string $templateCode 模板代码
 * @param array $templeContent 模板内容
 * @return bool|string
 */
function sendSMS(string $mobile, string $templateCode, array $templeContent)
{
    try {
        $config = Db::name('sms')->find();
        
        if (!$config || !$config['is_open']) {
            return false;
        }
        
        $channel = $config['sms_channel'] ?? 'aliyun';
        
        switch ($channel) {
            case 'aliyun':
                // 阿里云短信
                vendor('Aliyun.DySDKLite.Sms.SmsApi');
                $sms = new \Aliyun\DySDKLite\Sms\SmsApi(
                    $config['app_key'], 
                    $config['app_secret']
                );
                $response = $sms->sendSms(
                    $config['sign_name'],
                    $templateCode,
                    $mobile,
                    $templeContent
                );
                return $response->Code == 'OK' ? true : ($response->Message ?? '发送失败');
                
            case 'smsbao':
                // 短信宝
                vendor('Org.Util.SmsBao');
                $sms = new \Org\Util\SmsBao($config['smsbao_user'], $config['smsbao_pass']);
                $content = "【{$config['sign_name']}】您的验证码为：{$templeContent['code']}，该验证码5分钟内有效。";
                return $sms->sendSms($mobile, $content) ? true : '发送失败';
                
            default:
                return false;
        }
    } catch (\Exception $e) {
        trace('短信发送失败: ' . $e->getMessage(), 'error');
        return false;
    }
}

// ============================================================================
// 目录/文件函数
// ============================================================================

/**
 * 递归创建目录
 * @param string $dir 目录路径
 * @param int $mode 权限
 * @return bool
 */
function mkdirs(string $dir, int $mode = 0755): bool
{
    if (is_dir($dir) || @mkdir($dir, $mode)) {
        return true;
    }
    if (!mkdirs(dirname($dir), $mode)) {
        return false;
    }
    return @mkdir($dir, $mode);
}

// ============================================================================
// 业务函数
// ============================================================================

/**
 * 获取商户号（ID+10000）
 * @param int $id 用户ID
 * @return int
 */
function shanghubianhao(int $id): int
{
    return $id + 10000;
}

/**
 * 获取产品名称
 * @param int $id 产品ID
 * @return string
 */
function getProduct(int $id): string
{
    return Db::name('product')->where('id', $id)->value('name') ?: '未知';
}

/**
 * 获取支付类型名称
 * @param int $id 支付类型ID
 * @return string
 */
function getPaytype(int $id): string
{
    $paytypes = Config::get('paytype.PAYTYPES', []);
    foreach ($paytypes as $item) {
        if (($item['id'] ?? 0) == $id) {
            return $item['name'] ?? '未知';
        }
    }
    return '----';
}

/**
 * 获取支付币种
 * @param int $id 支付类型ID
 * @return string
 */
function getPaytypeCurrency(int $id): string
{
    $paytypes = Config::get('paytype.PAYTYPES', []);
    foreach ($paytypes as $item) {
        if (($item['id'] ?? 0) == $id) {
            return $item['currency'] ?? '----';
        }
    }
    return '----';
}

/**
 * 获取用户名
 * @param int $id 用户ID
 * @return string
 */
function getusername(int $id): string
{
    if ($id <= 0) {
        return '-';
    }
    return Db::name('member')->where('id', $id)->value('username') ?: '-';
}

/**
 * 获取上级代理名
 * @param int $uid 用户ID
 * @param int $s 显示模式
 * @return string
 */
function getParentName(int $uid, int $s = 0): string
{
    if (!$uid) {
        return '-';
    }
    
    $find = Db::name('member')->where('id', $uid)->field('id,username,groupid')->find();
    
    if (!$find) {
        return '-';
    }
    
    if ($find['groupid'] == 1) {
        return '总管理员';
    }
    
    return $s == 0 
        ? '<a href="' . Url::build('Admin/User/index', ['username' => $find['username']]) . '">' . $find['username'] . '</a>'
        : $find['username'];
}

// ============================================================================
// 权重算法
// ============================================================================

/**
 * 权重随机
 * @param array $proArr 配置数组
 * @return array
 */
function getWeight(array $proArr): array
{
    $result = [];
    $arr = [];
    
    foreach ($proArr as $key => $val) {
        $arr[$key] = $val['weight'] ?? 0;
    }
    
    $proSum = array_sum($arr);
    
    if ($proSum <= 0) {
        return $proArr[0] ?? [];
    }
    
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

// ============================================================================
// 时间函数
// ============================================================================

/**
 * 时间戳格式化
 * @param int|null $time 时间戳
 * @param string $format 格式
 * @return string
 */
function time_format(?int $time = null, string $format = 'Y-m-d H:i'): string
{
    $time = $time ?? time();
    return date($format, $time);
}

/**
 * 秒数转时间
 * @param int $time 秒数
 * @return string
 */
function sec2Time(int $time): string
{
    $value = [
        'years' => 0, 'days' => 0, 'hours' => 0,
        'minutes' => 0, 'seconds' => 0,
    ];
    
    if ($time >= 31556926) {
        $value['years'] = floor($time / 31556926);
        $time = $time % 31556926;
    }
    if ($time >= 86400) {
        $value['days'] = floor($time / 86400);
        $time = $time % 86400;
    }
    if ($time >= 3600) {
        $value['hours'] = floor($time / 3600);
        $time = $time % 3600;
    }
    if ($time >= 60) {
        $value['minutes'] = floor($time / 60);
        $time = $time % 60;
    }
    $value['seconds'] = floor($time);
    
    $t = '';
    if ($value['years'] > 0) $t .= $value['years'] . '年';
    if ($value['days'] > 0) $t .= $value['days'] . '天';
    if ($value['hours'] > 0) $t .= $value['hours'] . '小时';
    if ($value['minutes'] > 0) $t .= $value['minutes'] . '分';
    if ($value['seconds'] > 0) $t .= $value['seconds'] . '秒';
    
    return $t ?: '0秒';
}

/**
 * 两日期间隔天数
 * @param string $day1 日期1
 * @param string $day2 日期2
 * @return float
 */
function diffBetweenTwoDays(string $day1, string $day2): float
{
    $second1 = strtotime($day1);
    $second2 = strtotime($day2);
    
    if ($second1 < $second2) {
        list($second1, $second2) = [$second2, $second1];
    }
    
    return ($second1 - $second2) / 86400;
}

// ============================================================================
// 数组处理函数
// ============================================================================

/**
 * 二维数组根据某个字段排序
 * @param array $array 数组
 * @param string $keys 排序字段
 * @param string $sort 排序类型 SORT_ASC/SORT_DESC
 * @return array
 */
function arraySort(array $array, string $keys, string $sort = SORT_DESC): array
{
    $keysValue = [];
    foreach ($array as $k => $v) {
        $keysValue[$k] = $v[$keys] ?? '';
    }
    array_multisort($keysValue, $sort, $array);
    return $array;
}

// ============================================================================
// 状态显示函数
// ============================================================================

/**
 * 订单状态显示
 * @param int $pay_status 状态码
 * @return string
 */
function status(int $pay_status): string
{
    $statusMap = [
        0 => "<span style='color:#f00'>未处理</span>",
        1 => "<span style='color:#F60'>成功,未返回</span>",
        2 => "<span style='color:#030'>成功,已返回</span>",
        3 => "<span style='color:#f00'>失败</span>",
    ];
    
    return $statusMap[$pay_status] ?? '未知';
}

/**
 * 订单状态检查显示
 * @param int $pay_status 状态码
 * @return string
 */
function check_status(int $pay_status): string
{
    $statusMap = [
        0 => "<span style='color:#f00'>不存在</span>",
        1 => "<span style='color:#F60'>支付中</span>",
        2 => "<span style='color:#030'>成功</span>",
        3 => "<span style='color:#f00'>失败</span>",
        4 => "<span style='color:#f00'>超时</span>",
        5 => "<span style='color:#030'>未查询</span>",
    ];
    
    return $statusMap[$pay_status] ?? '未知';
}

/**
 * 用户状态显示
 * @param int $id 状态码
 * @return string
 */
function zhuangtai(int $id): string
{
    $statusMap = [
        0 => '<span class="label label-default">未激活</span>',
        1 => '<span class="label label-success">正常</span>',
        2 => '<span class="label label-danger">已禁用</span>',
    ];
    
    return $statusMap[$id] ?? '未知';
}

/**
 * 认证状态显示
 * @param int $id 用户ID
 * @return string
 */
function renzheng(int $id): string
{
    $status = Db::name('userverifyinfo')->where('userid', $id)->value('status') ?: 0;
    
    $statusMap = [
        0 => '<span class="label label-default">未认证</span>',
        1 => '<span class="label label-success">已认证</span>',
        2 => '<span class="label label-warning">等待审核</span>',
    ];
    
    return $statusMap[$status] ?? '未知';
}

/**
 * 金额变动显示
 * @param float $money 金额
 * @return string
 */
function bdje(float $money): string
{
    if ($money < 0) {
        return "<span style='color:#f6a000'>{$money}</span>";
    } else {
        return "<span style='color:#53a057'>+{$money}</span>";
    }
}

// ============================================================================
// 导出函数
// ============================================================================

/**
 * 导出CSV
 * @param array $list 数据列表
 * @param array $title 标题行
 */
function exportCsv(array $list, array $title): void
{
    $fileName = 'CSV' . date('mdHis') . '.csv';
    
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename=' . $fileName);
    header('Cache-Control:must-revalidate,post-check=0,pre-check=0');
    header('Expires:0');
    header('Pragma:public');
    
    $file = fopen('php://output', 'a');
    
    // 标题行
    $tit = [];
    foreach ($title as $v) {
        $tit[] = iconv('UTF-8', 'GB2312//IGNORE', $v);
    }
    fputcsv($file, $tit);
    
    // 数据行
    foreach ($list as $v) {
        $tarr = [];
        foreach ($v as $t) {
            $tarr[] = iconv('UTF-8', 'GB2312//IGNORE', $t . "\t");
        }
        fputcsv($file, $tarr);
        unset($tarr);
    }
    
    fclose($file);
    exit;
}

// ============================================================================
// IP校验函数
// ============================================================================

/**
 * 检查代付提交IP是否已报备
 * @param string $ip IP地址
 * @param string $ip_recorded 已报备IP列表
 * @return bool
 */
function checkDfIp(string $ip, string $ip_recorded): bool
{
    if (!$ip) {
        $ip = getRealIp();
    }
    
    $ipArr = explode("\r\n", $ip_recorded);
    
    if (empty($ipArr)) {
        return false;
    }
    
    foreach ($ipArr as $k => $v) {
        if ($v) {
            $ipArr[$k] = trim($v);
        }
    }
    
    return in_array(trim($ip), $ipArr);
}

/**
 * 检查代付回调IP是否已报备
 * @param string $ip IP地址
 * @param string $ip_recorded 已报备IP列表
 * @return bool
 */
function checkNotifyurlIp(string $ip, string $ip_recorded): bool
{
    if (!$ip) {
        $ip = getRealIp();
    }
    
    $ipArr = array_map('trim', explode(',', $ip_recorded));
    
    if (empty($ipArr)) {
        return false;
    }
    
    return in_array(trim($ip), $ipArr);
}

/**
 * 检查代付提交域名是否已报备
 * @param string $referer 来源地址
 * @param string $domain_recorded 已报备域名
 * @return bool
 */
function checkDfDomain(string $referer, string $domain_recorded): bool
{
    if (!$referer) {
        return false;
    }
    
    $domainRes = getBaseDomain($referer);
    $domain = $domainRes->domain ?? '';
    
    $domainArr = explode("\r\n", $domain_recorded);
    
    if (empty($domainArr)) {
        return false;
    }
    
    foreach ($domainArr as $k => $v) {
        if ($v) {
            $res = getBaseDomain($v);
            $domainArr[$k] = trim($res->domain ?? '');
        }
    }
    
    return in_array($domain, $domainArr);
}

// ============================================================================
// 认证相关函数
// ============================================================================

/**
 * 检查用户是否登录
 */
function isLogin(): void
{
    $user = Session::get('admin_auth');
    
    if (!is_array($user)) {
        showError('访问错误！');
    }
    
    ksort($user);
    
    $sign = Session::get('admin_auth_sign');
    
    if ($sign != sha1(http_build_query($user))) {
        showError('访问错误！');
    }
}

/**
 * 生成token
 * @return string
 */
function gen_token(): string
{
    return md5(uniqid(mt_rand(true), true));
}
