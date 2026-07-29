<?php
// +----------------------------------------------------------------------
// | 管理员登录控制器
// +----------------------------------------------------------------------

namespace app\admin\controller;

use think\Controller;
use think\Db;
use think\Session;
use think\Config;
use think\captcha\Captcha;

class Login extends Controller
{
    /**
     * 登录页面
     */
    public function index()
    {
        // 如果已经登录，跳转到后台首页
        if (session('admin_auth')) {
            $this->redirect(url('admin/index/index'));
            exit;
        }
        
        // 生成CSRF令牌
        $csrfToken = gen_token();
        session('admin_csrf_token', $csrfToken);
        session('admin_csrf_token_times', 0);
        
        $this->assign('csrf_token', $csrfToken);
        $this->assign('siteurl', $this->getSiteUrl());
        $this->assign('sitename', Config::get('web_title', '支付平台'));
        
        return $this->fetch();
    }
    
    /**
     * 登录验证
     */
    public function checkLogin()
    {
        if (!request()->isPost()) {
            return json(['errorno' => 1, 'msg' => '请求方式错误', 'url' => '']);
        }
        
        // CSRF令牌验证
        $csrfToken = input('post.csrf_token', '');
        if (!$csrfToken || $csrfToken != session('admin_csrf_token')) {
            return json(['errorno' => 1, 'msg' => '令牌验证失败', 'url' => '']);
        }
        
        // 检查令牌使用次数
        $tokenTimes = session('admin_csrf_token_times') ?: 0;
        if ($tokenTimes > 20) {
            return json(['errorno' => 1, 'msg' => '令牌已过期，请刷新页面', 'url' => '']);
        }
        session('admin_csrf_token_times', $tokenTimes + 1);
        
        // 获取登录参数
        $username = input('post.username', '', 'trim');
        $loginpassword = input('post.password', '', 'trim');
        $verification = input('post.verify', '', 'trim');
        $tezheng = input('post.tezheng', '', 'trim');
        
        // 基础验证
        if (empty($username) || empty($loginpassword)) {
            return json(['errorno' => 1, 'msg' => '账号和密码不能为空！', 'url' => '']);
        }
        
        // 验证码校验
        $captcha = new Captcha();
        if (!$captcha->check($verification)) {
            return json(['errorno' => 1, 'msg' => '验证码输入错误！', 'url' => '']);
        }
        
        // 时区设置
        date_default_timezone_set('America/Sao_Paulo');
        
        // 特征码验证
        $codecode1 = 'i8pay.!' . substr(date("YmdHi"), 0, 11) . 'zhxcfgg';
        $codecode = substr(md5($codecode1), -6);
        if ($tezheng != $codecode) {
            return json(['errorno' => 1, 'msg' => '特征码输入错误！', 'url' => '']);
        }
        
        // 查询管理员
        $adminModel = new \app\admin\model\AdminModel();
        $admin = Db::name('admin')->where(['username' => $username])->find();
        
        if (!$admin) {
            return json(['errorno' => 1, 'msg' => '账号不存在！', 'url' => '']);
        }
        
        // 登录错误次数检查
        $authError = check_auth_error($admin['id'], 1);
        if (!$authError['status']) {
            return json(['errorno' => 1, 'msg' => $authError['msg'], 'url' => '']);
        }
        
        // 密码验证
        $dataAuthKey = Config::get('data_auth_key');
        if ($admin['password'] != md5($loginpassword . $dataAuthKey)) {
            log_auth_error($admin['id'], 1);
            return json(['errorno' => 1, 'msg' => '账号或密码不正确！', 'url' => '']);
        }
        
        // 清除错误记录
        clear_auth_error($admin['id'], 1);
        
        // 账号状态检查
        if ($admin['status'] != 1) {
            return json(['errorno' => 1, 'msg' => '账号已被禁用！', 'url' => '']);
        }
        
        // 记录登录
        $this->recordLogin($admin);
        
        // 创建会话数据
        $sessionRandom = random_str(32);
        $authData = [
            'uid' => $admin['id'],
            'username' => $admin['username'],
            'groupid' => $admin['groupid'],
            'password' => $admin['password'],
            'session_random' => $sessionRandom,
            'expire_time' => time() + 7200,
        ];
        
        // 更新session_random
        Db::name('admin')->where(['id' => $admin['id']])->setField('session_random', $sessionRandom);
        
        // 写入session
        session_regenerate_id(true);
        session('admin_auth', $authData);
        
        // 生成签名
        ksort($authData);
        $sign = sha1(http_build_query($authData));
        session('admin_auth_sign', $sign);
        
        // 检查是否需要谷歌验证
        $siteconfig = Db::name('websiteconfig')->where(['id' => 1])->find();
        if (!empty($siteconfig['google_auth']) && !session('google_auth')) {
            // 检查用户是否绑定了谷歌验证码
            $googleSecret = Db::name('admin')->where(['id' => $admin['id']])->value('google_secret_key');
            if (!empty($googleSecret)) {
                return json(['errorno' => 0, 'msg' => '登录成功，进行二次身份验证', 'url' => url('admin/auth/google')]);
            }
        }
        
        return json(['errorno' => 0, 'msg' => '登录成功！', 'url' => url('admin/index/index')]);
    }
    
    /**
     * 退出登录
     */
    public function loginout()
    {
        session('admin_auth', null);
        session('google_auth', null);
        session('admin_auth_sign', null);
        
        $loginName = Config::get('loginname', 'admin');
        $this->success('正在退出...', '/' . $loginName);
    }
    
    /**
     * 验证码
     */
    public function verifycode()
    {
        $csrfToken = input('get.csrf_token', '');
        
        if (!$csrfToken || $csrfToken != session('admin_csrf_token')) {
            exit('error1');
        }
        
        $tokenTimes = session('admin_csrf_token_times');
        if (is_null($tokenTimes) || $tokenTimes > 20) {
            exit('error2');
        }
        
        // 生成验证码
        $captcha = new Captcha([
            'length' => 4,
            'useNoise' => true,
            'useImgBg' => false,
            'useZh' => false,
            'useCurve' => false,
        ]);
        
        ob_clean();
        return $captcha->entry();
    }
    
    /**
     * 记录登录信息
     */
    protected function recordLogin($admin)
    {
        // 获取IP信息
        $ip = get_client_ip();
        
        // 记录登录日志
        $loginData = [
            'userid' => $admin['id'],
            'logindatetime' => date('Y-m-d H:i:s'),
            'loginip' => $ip,
            'type' => 1,
        ];
        
        Db::name('loginrecord')->insert($loginData);
        
        // IP白名单检查
        $siteconfig = Db::name('websiteconfig')->where(['id' => 1])->find();
        
        if (!empty($siteconfig['login_ip'])) {
            $loginIp = trim($siteconfig['login_ip']);
            if (!empty($loginIp)) {
                $arrayip = explode("\r\n", $loginIp);
                $ipregexp = implode('|', str_replace(['*', '.'], ['\d+', '\.'], $arrayip));
                if (!preg_match("/^(" . $ipregexp . ")$/", $ip)) {
                    return false;
                }
            }
        }
        
        return true;
    }
    
    /**
     * 获取网站URL
     */
    protected function getSiteUrl()
    {
        return is_https() ? 'https://' : 'http://' . (Config::get('domain') ?: 'localhost') . '/';
    }
}
