<?php
// +----------------------------------------------------------------------
// | 后台登录控制器
// +----------------------------------------------------------------------

namespace app\admin\controller;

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
        if (Session::get('admin_auth')) {
            $this->redirect('admin/index/index');
        }
        return $this->fetch();
    }
    
    /**
     * 登录验证
     */
    public function doLogin()
    {
        if (!$this->request->isPost()) {
            $this->error('请求方式错误');
        }
        
        $username = input('post.username', '', 'trim');
        $password = input('post.password', '', 'trim');
        
        if (empty($username) || empty($password)) {
            $this->error('用户名或密码不能为空');
        }
        
        // 查找管理员
        $admin = Db::name('Admin')
            ->where(['username' => $username])
            ->find();
        
        if (!$admin) {
            $this->error('用户名或密码错误');
        }
        
        // 验证密码
        $passwordHash = md5($password . $admin['salt']);
        if ($passwordHash !== $admin['password']) {
            $this->error('用户名或密码错误');
        }
        
        // 检查状态
        if ($admin['status'] != 1) {
            $this->error('账号已被禁用');
        }
        
        // 更新登录信息
        Db::name('Admin')
            ->where(['id' => $admin['id']])
            ->update([
                'lastlogintime' => time(),
                'lastloginip' => getRealIp(),
            ]);
        
        // 设置Session
        $auth = [
            'uid' => $admin['id'],
            'username' => $admin['username'],
            'realname' => $admin['realname'],
            'groupid' => $admin['groupid'],
        ];
        
        Session::set('admin_auth', $auth);
        Session::set('admin_auth_sign', sha1(http_build_query($auth)));
        
        $this->success('登录成功', url('admin/index/index'));
    }
    
    /**
     * 退出登录
     */
    public function logout()
    {
        Session::delete('admin_auth');
        Session::delete('admin_auth_sign');
        $this->success('退出成功', url('admin/login/index'));
    }
}
