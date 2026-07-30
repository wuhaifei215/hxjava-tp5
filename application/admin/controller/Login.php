<?php
// +----------------------------------------------------------------------
// | 后台登录控制器
// +----------------------------------------------------------------------

namespace app\admin\controller;

use think\Controller;
use think\facade\Session;
use think\facade\Db;
use think\facade\Log;

/**
 * 后台登录控制器
 */
class Login extends Controller
{
    protected $noLoginActions = ['index', 'login', 'captcha'];

    /**
     * 登录页面
     */
    public function index()
    {
        // 如果已登录，跳转到首页
        if (Session::has('admin_auth')) {
            $this->redirect('/admin/index/index');
        }
        
        return $this->fetch();
    }

    /**
     * 执行登录
     */
    public function login()
    {
        if ($this->request->isPost()) {
            $username = input('post.username/s', '');
            $password = input('post.password/s', '');
            $captcha = input('post.captcha/s', '');
            
            // 验证参数
            if (empty($username) || empty($password)) {
                return json(['code' => 0, 'msg' => '用户名或密码不能为空']);
            }
            
            // 验证码验证
            if (!captcha_check($captcha)) {
                return json(['code' => 0, 'msg' => '验证码错误']);
            }
            
            // 查询用户
            $admin = Db::name('admin')
                ->where('username', $username)
                ->where('status', 1)
                ->find();
            
            if (!$admin) {
                return json(['code' => 0, 'msg' => '用户不存在或已被禁用']);
            }
            
            // 验证密码
            $passwordHash = md5($password . $admin['salt']);
            if ($passwordHash !== $admin['password']) {
                // 记录登录失败
                $this->logLogin($admin['id'], 0, '密码错误');
                return json(['code' => 0, 'msg' => '密码错误']);
            }
            
            // 登录成功
            $authData = [
                'uid' => $admin['id'],
                'username' => $admin['username'],
                'realname' => $admin['realname'] ?? $admin['username'],
                'groupid' => $admin['groupid'],
                'last_login_time' => $admin['last_login_time'],
                'last_login_ip' => $admin['last_login_ip'],
                'expire_time' => time() + 7200, // 2小时过期
            ];
            
            Session::set('admin_auth', $authData);
            Session::set('admin_auth_sign', sha1(http_build_query($authData)));
            
            // 更新登录信息
            Db::name('admin')
                ->where('id', $admin['id'])
                ->update([
                    'last_login_time' => time(),
                    'last_login_ip' => $this->request->ip(),
                    'login_count' => ['inc', 1],
                ]);
            
            // 记录登录成功
            $this->logLogin($admin['id'], 1, '登录成功');
            
            return json(['code' => 1, 'msg' => '登录成功', 'url' => '/admin/index/index']);
        }
        
        return json(['code' => 0, 'msg' => '请求方式错误']);
    }

    /**
     * 退出登录
     */
    public function logout()
    {
        Session::delete('admin_auth');
        Session::delete('admin_auth_sign');
        
        return json(['code' => 1, 'msg' => '退出成功', 'url' => '/admin/login/index']);
    }

    /**
     * 记录登录日志
     */
    protected function logLogin($adminId, $status, $remark = '')
    {
        Db::name('admin_log')->insert([
            'admin_id' => $adminId,
            'username' => input('post.username', ''),
            'ip' => $this->request->ip(),
            'user_agent' => $this->request->header('user-agent', ''),
            'status' => $status,
            'remark' => $remark,
            'create_time' => time(),
        ]);
    }

    /**
     * 验证码
     */
    public function captcha()
    {
        $captcha = new \think\captcha\Captcha();
        $captcha->codeSet = '2345678abcdefhijkmnpqrstuvwxyzABCDEFHJKLMNPQRTUVWXY';
        $captcha->length = 4;
        $captcha->entry();
    }
}
