<?php
// +----------------------------------------------------------------------
// | 后台基础控制器
// +----------------------------------------------------------------------

namespace app\admin\controller;

use think\Controller;
use think\Db;
use think\Session;

class Base extends Controller
{
    // 用户信息
    protected $adminInfo;
    protected $siteconfig;
    
    // 不需要验证的控制器
    protected $noAuthActions = ['login', 'verifycode'];
    
    /**
     * 构造函数
     */
    public function __construct()
    {
        parent::__construct();
        
        // 获取控制器名
        $controller = strtolower(request()->controller());
        $action = strtolower(request()->action());
        
        // 不需要验证的页面直接返回
        if (in_array($controller, $this->noAuthActions)) {
            return;
        }
        
        // 检查登录状态
        $this->checkAuth();
    }
    
    /**
     * 检查登录状态
     */
    protected function checkAuth()
    {
        $adminAuth = Session::get('admin_auth');
        
        if (empty($adminAuth) || !is_array($adminAuth)) {
            if (request()->isAjax()) {
                return json(['code' => 0, 'msg' => '请先登录', 'url' => url('admin/login/index')]);
            }
            $this->redirect('admin/login/index');
            return;
        }
        
        $this->adminInfo = $adminAuth;
        
        // 验证签名
        ksort($adminAuth);
        $sign = sha1(http_build_query($adminAuth));
        if ($sign !== Session::get('admin_auth_sign')) {
            $this->doLogout();
            $this->redirect('admin/login/index');
            return;
        }
        
        // 更新Session有效期
        $this->updateSession();
        
        // 获取网站配置
        $this->getSiteConfig();
        
        // 检查谷歌验证
        $this->checkGoogleAuth();
        
        // 公共模板变量
        $this->assignCommonVars();
    }
    
    /**
     * 获取网站配置
     */
    protected function getSiteConfig()
    {
        try {
            $this->siteconfig = Db::name('Websiteconfig')->where(['websiteid' => 0])->find();
            $this->assign('siteconfig', $this->siteconfig ?: []);
        } catch (\Exception $e) {
            $this->siteconfig = [];
            $this->assign('siteconfig', []);
        }
    }
    
    /**
     * 更新Session有效期
     */
    protected function updateSession()
    {
        $expireTime = Session::get('admin_auth.expire_time');
        
        if ($expireTime && $expireTime <= time()) {
            $this->doLogout();
            $this->redirect('admin/login/index');
            return;
        }
        
        // 更新过期时间
        $newExpireTime = time() + 7200;
        $adminAuth = Session::get('admin_auth');
        $adminAuth['expire_time'] = $newExpireTime;
        Session::set('admin_auth', $adminAuth);
    }
    
    /**
     * 检查谷歌验证
     */
    protected function checkGoogleAuth()
    {
        $googleAuth = $this->siteconfig['google_auth'] ?? 0;
        
        if ($googleAuth && !Session::get('google_auth')) {
            $controller = strtolower(request()->controller());
            $action = strtolower(request()->action());
            
            // 不需要谷歌验证的页面
            $noCheckActions = ['auth/google', 'auth/unbindgoogle', 'auth/unbindgooglesend'];
            $current = $controller . '/' . $action;
            
            if (!in_array($current, $noCheckActions)) {
                if (request()->isAjax()) {
                    return json(['code' => 0, 'msg' => '请进行谷歌身份验证', 'url' => url('admin/auth/google')]);
                }
                $this->redirect('admin/auth/google');
            }
        }
    }
    
    /**
     * 退出登录
     */
    protected function doLogout()
    {
        Session::delete('admin_auth');
        Session::delete('google_auth');
        Session::delete('admin_auth_sign');
    }
    
    /**
     * 分配公共变量
     */
    protected function assignCommonVars()
    {
        $this->assign('member', $this->adminInfo ?: []);
        $this->assign('siteurl', request()->domain());
        $this->assign('model', strtolower(request()->module()));
    }
    
    /**
     * Ajax错误返回
     */
    protected function ajaxError($msg, $url = '')
    {
        return json(['code' => 0, 'msg' => $msg, 'url' => $url]);
    }
    
    /**
     * Ajax成功返回
     */
    protected function ajaxSuccess($msg, $url = '', $data = [])
    {
        return json(['code' => 1, 'msg' => $msg, 'url' => $url, 'data' => $data]);
    }
    
    /**
     * 发送短信验证码
     */
    protected function sendSms($callIndex, $mobile, $product)
    {
        $length = 6;
        $num = range(0, 9);
        shuffle($num);
        $randNum = substr(implode('', $num), 0, $length);
        
        Session::set('send.' . $callIndex, $randNum);
        Session::set('send.' . $callIndex . '|' . $randNum, time());
        
        // 实际发送短信逻辑需要根据第三方接口实现
        return ['code' => 1, 'message' => '发送成功'];
    }
}
