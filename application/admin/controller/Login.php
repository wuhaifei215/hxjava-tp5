<?php
// +----------------------------------------------------------------------
// | 后台登录控制器
// +----------------------------------------------------------------------

namespace app\admin\controller;

use think\Controller;
use think\Db;
use think\Session;
use think\Verify;
use think\Config;

class Login extends Controller
{
    /**
     * 登录页面
     */
    public function index()
    {
        // 如果已登录，跳转到首页
        if (Session::get('admin_auth')) {
            $this->redirect('admin/index/index');
        }
        
        $csrfToken = gen_token();
        Session::set('admin_csrf_token', $csrfToken);
        Session::set('admin_csrf_token_times', 0);
        
        $this->assign('csrf_token', $csrfToken);
        $this->assign('title', '管理员登录');
        
        return $this->fetch();
    }
    
    /**
     * 登录验证
     */
    public function checkLogin()
    {
        if (!$this->request->isPost()) {
            return json(['errorno' => 1, 'msg' => '请求方式错误', 'url' => '']);
        }
        
        $username = input('post.username', '', 'trim');
        $password = input('post.password', '', 'trim');
        $verify = input('post.verify', '', 'trim');
        $tezheng = input('post.tezheng', '', 'trim');
        
        if (empty($username) || empty($password)) {
            return json(['errorno' => 1, 'msg' => '账号和密码不能为空', 'url' => '']);
        }
        
        // 验证码校验
        $verifyObj = new Verify();
        if (!empty($verify) && !$verifyObj->check($verify)) {
            return json(['errorno' => 1, 'msg' => '验证码输入错误', 'url' => '']);
        }
        
        // 特征码校验
        date_default_timezone_set('America/Sao_Paulo');
        $codecode1 = 'i8pay.!' . substr(date("YmdHi"), 0, 11) . 'zhxcfgg';
        $codecode = substr(md5($codecode1), -6);
        if ($tezheng != $codecode) {
            return json(['errorno' => 1, 'msg' => '特征码输入错误', 'url' => '']);
        }
        
        // 查询管理员
        $admin = Db::name('admin')->where(['username' => $username])->find();
        
        if ($admin) {
            // 检查登录错误次数
            $res = check_auth_error($admin['id'], 1);
            if (!$res['status']) {
                return json(['errorno' => 1, 'msg' => $res['msg'], 'url' => '']);
            }
            
            // 验证密码
            $dataAuthKey = Config::get('data_auth_key') ?: env('DATA_AUTH_KEY', '');
            if ($admin['password'] != md5($password . $dataAuthKey)) {
                log_auth_error($admin['id'], 1);
                return json(['errorno' => 1, 'msg' => '账号或密码不正确', 'url' => '']);
            }
            
            clear_auth_error($admin['id'], 1);
            
            // 登录记录
            $this->recordLogin($admin['id']);
            
            // 生成session随机码
            $sessionRandom = randpw(32);
            Db::name('admin')->where(['id' => $admin['id']])->setField('session_random', $sessionRandom);
            
            // 设置Session
            $adminInfo = [
                'uid' => $admin['id'],
                'username' => $admin['username'],
                'groupid' => $admin['groupid'],
                'password' => $admin['password'],
                'session_random' => $sessionRandom,
                'expire_time' => time() + 7200,
            ];
            
            session_regenerate_id(true);
            Session::set('admin_auth', $adminInfo);
            
            ksort($adminInfo);
            Session::set('admin_auth_sign', sha1(http_build_query($adminInfo)));
            
            // 检查谷歌验证
            $siteconfig = Db::name('Websiteconfig')->where(['websiteid' => 0])->find();
            if ($siteconfig['google_auth'] && !Session::get('google_auth')) {
                return json(['errorno' => 0, 'msg' => '登录成功，进行二次身份验证', 'url' => url('admin/auth/google')]);
            }
            
            return json(['errorno' => 0, 'msg' => '登录成功', 'url' => url('admin/index/index')]);
        } else {
            return json(['errorno' => 1, 'msg' => '账号或密码不正确', 'url' => '']);
        }
    }
    
    /**
     * 记录登录
     */
    protected function recordLogin($adminId)
    {
        $rows = [
            'userid' => $adminId,
            'logindatetime' => date('Y-m-d H:i:s'),
            'loginip' => getRealIp(),
            'type' => 1,
        ];
        
        // 获取IP位置
        $IpLocation = new \org\net\IpLocation('UTFWry.dat');
        $location = $IpLocation->getlocation($rows['loginip']);
        $rows['loginaddress'] = $location['country'] ?? '';
        
        Db::name('loginrecord')->insert($rows);
    }
    
    /**
     * 退出登录
     */
    public function loginout()
    {
        Session::delete('admin_auth');
        Session::delete('google_auth');
        Session::delete('admin_auth_sign');
        
        return json(['status' => 1, 'msg' => '正在退出', 'url' => url('admin/login/index')]);
    }
    
    /**
     * 验证码
     */
    public function verifycode()
    {
        $csrfToken = input('get.csrf_token', '');
        
        if (!$csrfToken || !Session::get('admin_csrf_token')) {
            exit('error1');
        }
        if (Session::get('admin_csrf_token') != $csrfToken) {
            exit('error2');
        }
        
        $times = Session::get('admin_csrf_token_times');
        if (is_null($times) || $times > 20) {
            exit('error3');
        }
        Session::set('admin_csrf_token_times', $times + 1);
        
        $config = [
            'length' => 4,
            'useNoise' => true,
            'useImgBg' => false,
            'useZh' => false,
            'useCurve' => false,
        ];
        
        ob_clean();
        $verify = new Verify($config);
        $verify->entry();
    }
}
