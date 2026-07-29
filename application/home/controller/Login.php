<?php
// +----------------------------------------------------------------------
// | 商户登录控制器
// +----------------------------------------------------------------------

namespace app\home\controller;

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
        // 如果已经登录，跳转到商户后台首页
        if (session('user_auth')) {
            $this->redirect(url('home/user/index'));
            exit;
        }
        
        $domain = config('domain') ?: 'localhost';
        $protocol = is_https() ? 'https' : 'http';
        
        $this->assign('siteurl', $protocol . '://' . $domain . '/');
        $this->assign('sitename', config('web_title', '商户后台'));
        
        return $this->fetch();
    }
    
    /**
     * 登录验证
     */
    public function checkLogin()
    {
        if (!request()->isPost()) {
            return json(['errorno' => 1, 'msg' => '请求方式错误']);
        }
        
        // 获取参数
        $username = input('post.username', '', 'trim');
        $password = input('post.password', '', 'trim');
        $verify = input('post.verify', '', 'trim');
        
        // 基础验证
        if (empty($username) || empty($password)) {
            return json(['errorno' => 1, 'msg' => '用户名和密码不能为空']);
        }
        
        // 验证码验证（可选）
        $siteconfig = Db::name('websiteconfig')->find();
        if (!empty($siteconfig['login_verify'])) {
            $captcha = new Captcha();
            if (!$captcha->check($verify)) {
                return json(['errorno' => 1, 'msg' => '验证码错误']);
            }
        }
        
        // 查询用户
        $member = Db::name('member')
            ->where(['username' => $username])
            ->find();
        
        if (!$member) {
            return json(['errorno' => 1, 'msg' => '用户名或密码错误']);
        }
        
        // 密码验证
        $passwordHash = md5($password . $member['salt']);
        if ($passwordHash != $member['password']) {
            return json(['errorno' => 1, 'msg' => '用户名或密码错误']);
        }
        
        // 账号状态检查
        if ($member['status'] != 1) {
            if ($member['status'] == 0) {
                return json(['errorno' => 1, 'msg' => '账号未激活，请先激活']);
            }
            return json(['errorno' => 1, 'msg' => '账号已被禁用，请联系管理员']);
        }
        
        // 登录错误次数检查
        $authError = check_auth_error($member['id'], 0);
        if (!$authError['status']) {
            return json(['errorno' => 1, 'msg' => $authError['msg']]);
        }
        
        // 清除错误记录
        clear_auth_error($member['id'], 0);
        
        // 创建会话数据
        $authData = [
            'id' => $member['id'],
            'username' => $member['username'],
            'groupid' => $member['groupid'],
            'apikey' => $member['apikey'],
            'expire_time' => time() + 7200,
        ];
        
        // 写入session
        session_regenerate_id(true);
        session('user_auth', $authData);
        
        // 生成签名
        ksort($authData);
        $sign = sha1(http_build_query($authData));
        session('user_auth_sign', $sign);
        
        // 更新最后登录信息
        Db::name('member')->where(['id' => $member['id']])->update([
            'lastlogintime' => time(),
            'lastloginip' => get_client_ip(),
        ]);
        
        return json([
            'errorno' => 0,
            'msg' => '登录成功',
            'url' => url('home/user/index')
        ]);
    }
    
    /**
     * 注册页面
     */
    public function register()
    {
        // 获取用户组
        $groups = Db::name('member_agent_cate')
            ->where(['status' => 1])
            ->select();
        
        $this->assign('groups', $groups);
        
        return $this->fetch();
    }
    
    /**
     * 执行注册
     */
    public function doRegister()
    {
        if (!request()->isPost()) {
            return json(['errorno' => 1, 'msg' => '请求方式错误']);
        }
        
        $data = [
            'username' => input('post.username', '', 'trim'),
            'password' => input('post.password', '', 'trim'),
            'email' => input('post.email', '', 'trim'),
            'mobile' => input('post.mobile', '', 'trim'),
            'groupid' => input('post.groupid/d', 4),
            'parentid' => input('post.parentid/d', 1),
        ];
        
        // 验证数据
        if (empty($data['username']) || empty($data['password']) || empty($data['email'])) {
            return json(['errorno' => 1, 'msg' => '请填写完整信息']);
        }
        
        // 检查用户名是否存在
        $exists = Db::name('member')->where(['username' => $data['username']])->count();
        if ($exists) {
            return json(['errorno' => 1, 'msg' => '用户名已存在']);
        }
        
        // 检查邮箱是否存在
        $exists = Db::name('member')->where(['email' => $data['email']])->count();
        if ($exists) {
            return json(['errorno' => 1, 'msg' => '邮箱已被注册']);
        }
        
        // 获取配置
        $siteconfig = Db::name('websiteconfig')->find();
        
        // 生成用户数据
        $userData = generateUser([
            'username' => $data['username'],
            'password' => $data['password'],
            'email' => $data['email'],
            'verifycode' => [
                'regtype' => $data['groupid'],
                'fmusernameid' => $data['parentid'],
            ]
        ], $siteconfig);
        
        // 插入数据库
        $memberId = Db::name('member')->insertGetId($userData);
        
        if ($memberId) {
            // 初始化用户余额表
            Db::name('money')->insert([
                'userid' => $memberId,
                'balance' => 0,
                'frozen' => 0,
                'wallet' => 0,
            ]);
            
            // 发送注册邮件
            sendRegemail($data['username'], $data['email'], $userData['activate'], $siteconfig);
            
            return json([
                'errorno' => 0,
                'msg' => '注册成功，请查收激活邮件',
                'url' => url('home/login/index')
            ]);
        }
        
        return json(['errorno' => 1, 'msg' => '注册失败']);
    }
    
    /**
     * 退出登录
     */
    public function loginout()
    {
        session('user_auth', null);
        session('user_auth_sign', null);
        session('google_auth', null);
        
        $this->success('正在退出...', url('home/login/index'));
    }
    
    /**
     * 找回密码
     */
    public function findPassword()
    {
        if (request()->isPost()) {
            return $this->doFindPassword();
        }
        
        return $this->fetch();
    }
    
    /**
     * 执行找回密码
     */
    protected function doFindPassword()
    {
        $email = input('post.email', '', 'trim');
        $verify = input('post.verify', '', 'trim');
        
        if (empty($email)) {
            return json(['errorno' => 1, 'msg' => '请输入邮箱']);
        }
        
        // 查找用户
        $member = Db::name('member')->where(['email' => $email])->find();
        
        if (!$member) {
            return json(['errorno' => 1, 'msg' => '该邮箱未注册']);
        }
        
        // 生成验证码
        $code = random_str(6);
        
        // 存储验证码
        session('findpwd_code', $code);
        session('findpwd_email', $email);
        session('findpwd_time', time());
        
        // 发送邮件
        $siteconfig = Db::name('websiteconfig')->find();
        $result = sendFindpwdemail($member['username'], $email, $code, $siteconfig);
        
        if ($result === true) {
            return json(['errorno' => 0, 'msg' => '验证码已发送到邮箱']);
        }
        
        return json(['errorno' => 1, 'msg' => '发送失败，请稍后重试']);
    }
    
    /**
     * 重置密码
     */
    public function resetPassword()
    {
        if (request()->isPost()) {
            $code = input('post.code', '', 'trim');
            $password = input('post.password', '', 'trim');
            $password2 = input('post.password2', '', 'trim');
            
            // 验证验证码
            if ($code != session('findpwd_code')) {
                return json(['errorno' => 1, 'msg' => '验证码错误']);
            }
            
            // 验证时间（10分钟有效）
            if (time() - session('findpwd_time') > 600) {
                return json(['errorno' => 1, 'msg' => '验证码已过期']);
            }
            
            // 验证密码
            if ($password != $password2) {
                return json(['errorno' => 1, 'msg' => '两次密码不一致']);
            }
            
            if (strlen($password) < 6) {
                return json(['errorno' => 1, 'msg' => '密码长度不能少于6位']);
            }
            
            // 更新密码
            $email = session('findpwd_email');
            $member = Db::name('member')->where(['email' => $email])->find();
            
            $salt = rand(1000, 9999);
            $newPassword = md5($password . $salt);
            
            Db::name('member')->where(['email' => $email])->update([
                'password' => $newPassword,
                'salt' => $salt,
            ]);
            
            // 清除session
            session('findpwd_code', null);
            session('findpwd_email', null);
            session('findpwd_time', null);
            
            return json(['errorno' => 0, 'msg' => '密码重置成功']);
        }
        
        return $this->fetch();
    }
    
    /**
     * 验证码
     */
    public function verify()
    {
        $captcha = new Captcha([
            'length' => 4,
            'useNoise' => true,
            'useCurve' => false,
        ]);
        
        ob_clean();
        return $captcha->entry();
    }
}
