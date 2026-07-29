<?php
// +----------------------------------------------------------------------
// | 登录控制器
// +----------------------------------------------------------------------

namespace app\admin\controller;

use think\Controller;
use think\Db;
use think\Session;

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
        
        return $this->fetch();
    }
    
    /**
     * 登录验证
     */
    public function checkLogin()
    {
        if (!$this->request->isPost()) {
            return json(['errorno' => 1, 'msg' => '请求方式错误']);
        }
        
        $username = input('post.username', '', 'trim');
        $password = input('post.password', '', 'trim');
        
        if (empty($username) || empty($password)) {
            return json(['errorno' => 1, 'msg' => '账号和密码不能为空']);
        }
        
        // 查询管理员
        $admin = Db::name('admin')->where(['username' => $username])->find();
        
        if ($admin) {
            // 验证密码 (假设密码是 md5(password . salt))
            $dataAuthKey = env('DATA_AUTH_KEY', 'hxjava');
            if ($admin['password'] != md5($password . $dataAuthKey) && $admin['password'] != md5($password)) {
                return json(['errorno' => 1, 'msg' => '账号或密码不正确']);
            }
            
            // 设置Session
            $adminInfo = [
                'uid' => $admin['id'],
                'username' => $admin['username'],
                'groupid' => $admin['groupid'],
                'password' => $admin['password'],
                'expire_time' => time() + 7200,
            ];
            
            Session::set('admin_auth', $adminInfo);
            Session::set('admin_auth_sign', sha1(http_build_query($adminInfo)));
            
            return json(['errorno' => 0, 'msg' => '登录成功', 'url' => url('admin/index/index')]);
        } else {
            return json(['errorno' => 1, 'msg' => '账号或密码不正确']);
        }
    }
    
    /**
     * 退出登录
     */
    public function loginout()
    {
        Session::delete('admin_auth');
        Session::delete('admin_auth_sign');
        $this->redirect('admin/login/index');
    }
    
    /**
     * 验证码
     */
    public function verifycode()
    {
        $config = [
            'length' => 4,
            'useNoise' => true,
            'useCurve' => false,
        ];
        
        ob_clean();
        $verify = new \think\Verify($config);
        $verify->entry();
    }
}
