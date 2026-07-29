<?php
// +----------------------------------------------------------------------
// | 商户登录
// +----------------------------------------------------------------------

namespace app\user\controller;

use think\Controller;
use think\Session;
use think\Db;

class Login extends Controller
{
    /**
     * 登录页面
     */
    public function index()
    {
        if (Session::get('user_auth')) {
            $this->redirect('user/index/index');
        }
        return $this->fetch();
    }
    
    /**
     * 登录验证
     */
    public function doLogin()
    {
        if (!$this->request->isPost()) {
            return json(['status' => 'error', 'msg' => '请求方式错误']);
        }
        
        $username = input('post.username', '', 'trim');
        $password = input('post.password', '', 'trim');
        
        if (empty($username) || empty($password)) {
            return json(['status' => 'error', 'msg' => '用户名或密码不能为空']);
        }
        
        $member = Db::name('Member')
            ->where(['username' => $username])
            ->find();
        
        if (!$member) {
            return json(['status' => 'error', 'msg' => '用户名或密码错误']);
        }
        
        // 验证密码
        $passwordHash = md5($password . $member['salt']);
        if ($passwordHash !== $member['password']) {
            return json(['status' => 'error', 'msg' => '用户名或密码错误']);
        }
        
        if ($member['status'] != 1) {
            return json(['status' => 'error', 'msg' => '账号已被禁用']);
        }
        
        // 更新登录信息
        Db::name('Member')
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
        
        return json(['status' => 'success', 'msg' => '登录成功', 'url' => url('user/index/index')]);
    }
    
    /**
     * 注册
     */
    public function register()
    {
        if ($this->request->isPost()) {
            $data = [
                'username' => input('post.username', '', 'trim'),
                'password' => input('post.password', '', ''),
                'email' => input('post.email', '', ''),
                'mobile' => input('post.mobile', '', ''),
                'realname' => input('post.realname', '', ''),
            ];
            
            if (empty($data['username']) || empty($data['password']) || empty($data['email'])) {
                return json(['status' => 'error', 'msg' => '必填项不能为空']);
            }
            
            // 检查用户名
            $exists = Db::name('Member')->where(['username' => $data['username']])->find();
            if ($exists) {
                return json(['status' => 'error', 'msg' => '用户名已存在']);
            }
            
            // 检查邮箱
            $existsEmail = Db::name('Member')->where(['email' => $data['email']])->find();
            if ($existsEmail) {
                return json(['status' => 'error', 'msg' => '邮箱已被注册']);
            }
            
            // 生成数据
            $salt = rand(1000, 9999);
            $memberData = [
                'username' => $data['username'],
                'password' => md5($data['password'] . $salt),
                'salt' => $salt,
                'email' => $data['email'],
                'mobile' => $data['mobile'],
                'realname' => $data['realname'],
                'groupid' => 4, // 普通商户
                'regdatetime' => time(),
                'regip' => getRealIp(),
                'status' => 1,
                'apikey' => random_str(32),
                'authorized' => 1,
            ];
            
            $result = Db::name('Member')->insert($memberData);
            
            if ($result) {
                return json(['status' => 'success', 'msg' => '注册成功', 'url' => url('user/login/index')]);
            } else {
                return json(['status' => 'error', 'msg' => '注册失败']);
            }
        }
        
        return $this->fetch();
    }
    
    /**
     * 退出
     */
    public function logout()
    {
        Session::delete('user_auth');
        $this->redirect('user/login/index');
    }
}
