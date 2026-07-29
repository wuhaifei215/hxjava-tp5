<?php
// +----------------------------------------------------------------------
// | 前台登录
// +----------------------------------------------------------------------

namespace app\home\controller;

use think\Db;
use think\Session;
use think\Controller;

class Login extends Controller
{
    /**
     * 商户登录页面
     */
    public function userLogin()
    {
        if (Session::get('user_auth')) {
            $this->redirect('user/index/index');
        }
        return $this->fetch();
    }
    
    /**
     * 商户登录验证
     */
    public function userChecklogin()
    {
        if (!$this->request->isPost()) {
            return json(['status' => 0, 'msg' => '请求方式错误']);
        }
        
        $username = input('post.username', '', 'trim');
        $password = input('post.password', '', 'trim');
        
        if (empty($username) || empty($password)) {
            return json(['status' => 0, 'msg' => '用户名或密码不能为空']);
        }
        
        $member = Db::name('member')->where(['username' => $username])->find();
        
        if (!$member) {
            return json(['status' => 0, 'msg' => '用户名或密码错误']);
        }
        
        // 验证密码
        $passwordHash = md5($password . $member['salt']);
        if ($passwordHash !== $member['password']) {
            return json(['status' => 0, 'msg' => '用户名或密码错误']);
        }
        
        if ($member['status'] != 1) {
            return json(['status' => 0, 'msg' => '账号已被禁用']);
        }
        
        // 更新登录信息
        Db::name('member')
            ->where(['id' => $member['id']])
            ->update([
                'lastlogintime' => time(),
                'lastloginip' => getRealIp(),
            ]);
        
        // 设置Session
        $auth = [
            'id' => $member['id'],
            'username' => $member['username'],
        ];
        Session::set('user_auth', $auth);
        
        return json(['status' => 1, 'msg' => '登录成功', 'url' => url('user/index/index')]);
    }
    
    /**
     * 代理登录页面
     */
    public function agentLogin()
    {
        if (Session::get('agent_auth')) {
            $this->redirect('agent/index/index');
        }
        return $this->fetch();
    }
    
    /**
     * 代理登录验证
     */
    public function agentChecklogin()
    {
        if (!$this->request->isPost()) {
            return json(['status' => 0, 'msg' => '请求方式错误']);
        }
        
        $username = input('post.username', '', 'trim');
        $password = input('post.password', '', 'trim');
        
        if (empty($username) || empty($password)) {
            return json(['status' => 0, 'msg' => '用户名或密码不能为空']);
        }
        
        $member = Db::name('member')->where(['username' => $username])->find();
        
        if (!$member) {
            return json(['status' => 0, 'msg' => '用户名或密码错误']);
        }
        
        // 验证密码
        $passwordHash = md5($password . $member['salt']);
        if ($passwordHash !== $member['password']) {
            return json(['status' => 0, 'msg' => '用户名或密码错误']);
        }
        
        if ($member['status'] != 1) {
            return json(['status' => 0, 'msg' => '账号已被禁用']);
        }
        
        // 检查是否是代理
        if ($member['groupid'] < 4) {
            return json(['status' => 0, 'msg' => '您不是代理商']);
        }
        
        // 设置Session
        $auth = [
            'id' => $member['id'],
            'username' => $member['username'],
        ];
        Session::set('agent_auth', $auth);
        
        return json(['status' => 1, 'msg' => '登录成功', 'url' => url('agent/index/index')]);
    }
    
    /**
     * 注册页面
     */
    public function register()
    {
        return $this->fetch();
    }
    
    /**
     * 注册验证
     */
    public function checkRegister()
    {
        if (!$this->request->isPost()) {
            return json(['status' => 0, 'msg' => '请求方式错误']);
        }
        
        $username = input('post.username', '', 'trim');
        $password = input('post.password', '', 'trim');
        $email = input('post.email', '', 'trim');
        $mobile = input('post.mobile', '', 'trim');
        $invitecode = input('post.invitecode', '', 'trim');
        $regtype = input('post.regtype', 4, 'intval');
        
        if (empty($username) || empty($password) || empty($email)) {
            return json(['status' => 0, 'msg' => '必填项不能为空']);
        }
        
        // 检查用户名
        if (Db::name('member')->where(['username' => $username])->find()) {
            return json(['status' => 0, 'msg' => '用户名已存在']);
        }
        
        // 检查邮箱
        if (Db::name('member')->where(['email' => $email])->find()) {
            return json(['status' => 0, 'msg' => '邮箱已被注册']);
        }
        
        // 检查邀请码
        $parentid = 1;
        if ($invitecode) {
            $parent = Db::name('member')->where(['invitecode' => $invitecode])->find();
            if ($parent) {
                $parentid = $parent['id'];
            }
        }
        
        // 生成数据
        $salt = rand(1000, 9999);
        $memberData = [
            'username' => $username,
            'password' => md5($password . $salt),
            'salt' => $salt,
            'email' => $email,
            'mobile' => $mobile,
            'groupid' => $regtype,
            'parentid' => $parentid,
            'regdatetime' => time(),
            'regip' => getRealIp(),
            'status' => 1,
            'apikey' => random_str(32),
            'authorized' => 1,
            'invitecode' => random_str(8),
        ];
        
        $result = Db::name('member')->insert($memberData);
        
        if ($result) {
            return json(['status' => 1, 'msg' => '注册成功', 'url' => url('home/login/userLogin')]);
        } else {
            return json(['status' => 0, 'msg' => '注册失败']);
        }
    }
    
    /**
     * 检查用户名是否存在
     */
    public function checkuser()
    {
        $username = input('post.username', '', 'trim');
        
        if (Db::name('member')->where(['username' => $username])->find()) {
            return json(['status' => 0, 'msg' => '用户名已存在']);
        }
        return json(['status' => 1, 'msg' => '用户名可用']);
    }
    
    /**
     * 检查邮箱是否存在
     */
    public function checkemail()
    {
        $email = input('post.email', '', 'trim');
        
        if (Db::name('member')->where(['email' => $email])->find()) {
            return json(['status' => 0, 'msg' => '邮箱已被注册']);
        }
        return json(['status' => 1, 'msg' => '邮箱可用']);
    }
    
    /**
     * 退出登录
     */
    public function logout()
    {
        Session::delete('user_auth');
        Session::delete('agent_auth');
        $this->redirect('home/index/index');
    }
}
