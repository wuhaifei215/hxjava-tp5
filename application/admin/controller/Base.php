<?php
// +----------------------------------------------------------------------
// | 后台基础控制器
// +----------------------------------------------------------------------

namespace app\admin\controller;

use think\Controller;
use think\Db;
use think\Session;
use think\Config;

class Base extends Controller
{
    // 用户信息
    protected $adminInfo;
    protected $siteconfig;
    
    // 验证码长度和过期时间
    const LENGTH = 6;
    const EXPIRE = 300;
    
    /**
     * 构造函数
     */
    public function __construct()
    {
        parent::__construct();
        
        // 检查登录状态
        $this->checkAuth();
        
        // 获取配置
        $this->getSiteConfig();
        
        // 更新Session有效期
        $this->updateSession();
        
        // 检查谷歌验证
        $this->checkGoogleAuth();
        
        // 检查单点登录
        $this->checkAloneLogin();
        
        // 权限验证
        $this->checkPermission();
        
        // 获取导航菜单
        $this->getNavMenus();
        
        // 公共模板变量
        $this->assignCommonVars();
    }
    
    /**
     * 检查登录状态
     */
    protected function checkAuth()
    {
        $adminAuth = Session::get('admin_auth');
        
        if (empty($adminAuth) || !is_array($adminAuth)) {
            if ($this->request->isAjax()) {
                $this->error('请先登录', url('admin/login/index'));
            }
            $this->redirect('admin/login/index');
        }
        
        // 验证签名
        ksort($adminAuth);
        $sign = sha1(http_build_query($adminAuth));
        if ($sign !== Session::get('admin_auth_sign')) {
            $this->doLogout();
            if ($this->request->isAjax()) {
                $this->error('登录验证失败', url('admin/login/index'));
            }
            $this->redirect('admin/login/index');
        }
        
        $this->adminInfo = $adminAuth;
    }
    
    /**
     * 获取网站配置
     */
    protected function getSiteConfig()
    {
        $this->siteconfig = Db::name('Websiteconfig')->where(['websiteid' => 0])->find();
        $this->assign('siteconfig', $this->siteconfig);
    }
    
    /**
     * 更新Session有效期
     */
    protected function updateSession()
    {
        $expireTime = Session::get('admin_auth.expire_time');
        
        if ($expireTime && $expireTime <= time()) {
            $this->doLogout();
            $this->error('会话超时，请重新登录', url('admin/login/index'));
        }
        
        // 更新过期时间
        $newExpireTime = time() + 7200; // 2小时
        $adminAuth = Session::get('admin_auth');
        $adminAuth['expire_time'] = $newExpireTime;
        Session::set('admin_auth', $adminAuth);
        
        ksort($adminAuth);
        Session::set('admin_auth_sign', sha1(http_build_query($adminAuth)));
    }
    
    /**
     * 检查谷歌验证
     */
    protected function checkGoogleAuth()
    {
        $googleAuth = $this->siteconfig['google_auth'] ?? 0;
        
        if ($googleAuth && !Session::get('google_auth')) {
            $controller = strtolower($this->request->controller());
            $action = strtolower($this->request->action());
            
            $noCheckActions = [
                'auth/google', 'login/index', 'login/loginout', 'login/verifycode',
                'auth/unbindgoogle', 'auth/unbindgooglesend'
            ];
            
            $current = $controller . '/' . $action;
            
            if (!in_array($current, $noCheckActions)) {
                if ($this->request->isAjax()) {
                    $this->error('请进行谷歌身份验证', url('admin/auth/google'));
                }
                $this->redirect('admin/auth/google');
            }
        }
    }
    
    /**
     * 检查单点登录
     */
    protected function checkAloneLogin()
    {
        $aloneLogin = $this->siteconfig['admin_alone_login'] ?? 0;
        
        if ($aloneLogin) {
            $sessionRandom = Db::name('admin')->where(['id' => $this->adminInfo['uid']])->value('session_random');
            
            if ($sessionRandom && $sessionRandom !== ($this->adminInfo['session_random'] ?? '')) {
                $this->doLogout();
                $this->error('您的账号在别处登录，如非本人操作，请立即修改登录密码', url('admin/login/index'));
            }
        }
    }
    
    /**
     * 检查权限
     */
    protected function checkPermission()
    {
        // 超级管理员跳过权限检查
        if ($this->adminInfo['groupid'] == 1) {
            return true;
        }
        
        $controller = strtolower($this->request->controller());
        $action = strtolower($this->request->action());
        $name = $controller . '/' . $action;
        
        // 不需要权限验证的控制器
        $noCheckActions = [
            'index/index', 'system/editpassword', 'auth/google',
            'index/main', 'index/mp3file'
        ];
        
        if (in_array($name, $noCheckActions)) {
            return true;
        }
        
        // 检查权限
        $auth = new \think\Auth();
        $result = $auth->check($name, $this->adminInfo['uid']);
        
        if (!$result) {
            if ($this->request->isAjax()) {
                $this->error('没有权限');
            }
            $this->error('没有权限');
        }
        
        return true;
    }
    
    /**
     * 获取导航菜单
     */
    protected function getNavMenus()
    {
        $groupAccessModel = model('AdminAuthGroupAccess');
        $navMenus = $groupAccessModel->getUserRules($this->adminInfo['uid']);
        $this->assign('navmenus', $navMenus);
    }
    
    /**
     * 分配公共变量
     */
    protected function assignCommonVars()
    {
        $this->assign('member', $this->adminInfo);
        $this->assign('siteurl', $this->request->domain());
        $this->assign('model', strtolower($this->request->module()));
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
     * 检查Session时间
     */
    protected function checkSessionTime($callIndex, $randNum)
    {
        $timeSession = 'send.' . $callIndex . '|' . $randNum;
        $time = Session::get($timeSession);
        return time() - $time < self::EXPIRE;
    }
    
    /**
     * 发送短信验证码
     */
    protected function sendSms($callIndex, $mobile, $product)
    {
        $length = self::LENGTH;
        
        // 生成随机验证码
        $num = range(0, 9);
        shuffle($num);
        $randNum = substr(implode('', $num), 0, $length);
        
        $templeData = getSmsTemplateCode($callIndex);
        $templateCode = $templeData['template_code'] ?? '';
        
        Session::delete('send');
        $timeSession = 'send.' . $callIndex . '|' . $randNum;
        Session::set($timeSession, time());
        Session::set('send.' . $callIndex, $randNum);
        
        if ($callIndex == 'loginWarning') {
            $templeContent = ['time' => time()];
        } else {
            $count = substr_count($templeData['template_content'] ?? '', '$');
            $templeContent = $count >= 2 ? ['code' => $randNum, 'opration' => $product] : ['code' => $randNum];
        }
        
        $res = sendSMS($mobile, $templateCode, $templeContent);
        
        if ($res === true) {
            return ['code' => 1, 'message' => '发送成功'];
        } else {
            return ['code' => 0, 'message' => $res];
        }
    }
    
    /**
     * 连接Redis
     */
    protected function redis_connect()
    {
        $redis = new \Redis();
        $redis->connect(Config::get('redis.host'), Config::get('redis.port'));
        if (Config::get('redis.password')) {
            $redis->auth(Config::get('redis.password'));
        }
        return $redis;
    }
    
    /**
     * Ajax错误返回
     */
    protected function ajaxError($msg)
    {
        return json(['status' => 0, 'msg' => $msg]);
    }
    
    /**
     * Ajax成功返回
     */
    protected function ajaxSuccess($msg = '', $data = [])
    {
        return json(['status' => 1, 'msg' => $msg, 'data' => $data]);
    }
}
