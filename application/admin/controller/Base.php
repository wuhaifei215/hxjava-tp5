<?php
// +----------------------------------------------------------------------
// | 后台管理基础控制器
// +----------------------------------------------------------------------

namespace app\admin\controller;

use think\Controller;
use think\Request;
use think\Db;
use think\Session;
use think\Config;

class Base extends Controller
{
    // 验证码长度
    const LENGTH = 6;
    
    // 验证码过期时间（秒）
    const EXPIRE = 300;
    
    // 当前登录用户信息
    protected $adminInfo = [];
    
    /**
     * 初始化
     */
    public function _initialize()
    {
        parent::_initialize();
        
        // 定义常量
        if (!defined('UID')) {
            define('UID', is_login());
        }
        
        if (!UID) {
            if (request()->isAjax()) {
                return json(['status' => 0, 'msg' => '请先登录']);
            }
            $this->redirect(url('admin/login/index'));
            exit;
        }
        
        // 是否是超级管理员
        define('IS_ROOT', is_rootAdministrator());
        
        // IP访问控制
        $allowIp = Config::get('admin_allow_ip');
        if (!IS_ROOT && !empty($allowIp)) {
            if (!in_array(get_client_ip(), explode(',', $allowIp))) {
                $this->error('403:禁止访问');
            }
        }
        
        // 会话超时检查
        $adminAuth = session('admin_auth');
        if (!empty($adminAuth['expire_time']) && $adminAuth['expire_time'] <= time()) {
            session('admin_auth', null);
            session('google_auth', null);
            session('admin_auth_sign', null);
            $this->error('会话超时，请重新登录！', url('admin/login/index'));
        }
        
        // 刷新会话过期时间
        if (!empty($adminAuth)) {
            $adminAuth['expire_time'] = time() + 7200;
            session('admin_auth', $adminAuth);
            ksort($adminAuth);
            $sign = sha1(http_build_query($adminAuth));
            session('admin_auth_sign', $sign);
        }
        
        // 谷歌身份验证检查
        $siteconfig = Db::name('websiteconfig')->find();
        if (!empty($adminAuth) && !session('google_auth') && !empty($siteconfig['google_auth'])) {
            $controller = strtolower(request()->controller());
            $action = strtolower(request()->action());
            
            $noVerifyControllers = ['auth', 'login'];
            $noVerifyActions = ['google', 'index', 'loginout', 'verifycode', 'unbindgoogle', 'unbindgooglesend'];
            
            if (!in_array($controller, $noVerifyControllers) || !in_array($action, $noVerifyActions)) {
                if (request()->isAjax()) {
                    return json(['status' => 0, 'msg' => '请进行谷歌身份验证', 'url' => url('admin/auth/google')]);
                }
                $this->redirect(url('admin/auth/google'));
            }
        }
        
        // 单点登录检查
        if (!empty($adminAuth) && !empty($siteconfig['admin_alone_login'])) {
            $sessionRandom = Db::name('admin')->where(['id' => $adminAuth['uid']])->value('session_random');
            if ($sessionRandom && $sessionRandom != $adminAuth['session_random']) {
                session('admin_auth', null);
                session('google_auth', null);
                session('admin_auth_sign', null);
                $this->error('您的账号在别处登录，如非本人操作，请立即修改登录密码！', '/');
            }
        }
        
        // 权限检查
        $rule = strtolower(request()->controller() . '/' . request()->action());
        $noCheckRules = [
            'login/index', 'login/loginout', 'login/verifycode',
            'system/editpassword', 'auth/google', 'index/index', 'index/mp3file', 'index/clearcache'
        ];
        
        if ($controller != 'Login' && !IS_ROOT && !in_array($rule, $noCheckRules)) {
            $auth = new \app\common\Auth();
            if (!$auth->check($rule, $adminAuth['uid'])) {
                if (request()->isAjax()) {
                    return json(['status' => 0, 'msg' => '没有权限访问']);
                }
                $this->error('没有权限访问');
            }
        }
        
        // 获取代理等级信息
        $groupIds = Db::name('member_agent_cate')->select();
        $tempGroupId = [];
        foreach ($groupIds as $k => $v) {
            $tempGroupId[$v['id']] = $v['cate_name'];
        }
        
        // 获取用户菜单
        $authGroupAccessModel = new \app\admin\model\AdminAuthGroupAccessModel();
        $navmenus = $authGroupAccessModel->getUserRules($adminAuth['uid']);
        
        // 模板变量赋值
        $this->assign('groupId', $tempGroupId);
        $this->assign('navmenus', $navmenus);
        $this->assign('siteurl', is_https() ? 'https://' : 'http://' . Config::get('domain') . '/');
        $this->assign('sitename', Config::get('web_title', '支付平台'));
        $this->assign('member', $adminAuth);
        $this->assign('installpwd', md5('adminadmin' . Config::get('data_auth_key')));
        $this->assign('model', Config::get('houtainame', 'Admin'));
        
        $this->adminInfo = $adminAuth;
    }
    
    /**
     * 获取当前用户ID
     */
    protected function getAdminId()
    {
        return $this->adminInfo['uid'] ?? 0;
    }
    
    /**
     * 获取当前用户名
     */
    protected function getAdminName()
    {
        return $this->adminInfo['username'] ?? '';
    }
    
    /**
     * 检查会话时间
     */
    protected function checkSessionTime($callIndex, $randNum)
    {
        $timeSession = 'send.' . $callIndex . '|' . $randNum;
        $time = session($timeSession);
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
        if (empty($templeData)) {
            return ['code' => 0, 'message' => '短信模板不存在'];
        }
        
        $templateCode = $templeData['template_code'];
        session('send', null);
        
        $sessionCode = 'send.' . $callIndex;
        $timeSession = 'send.' . $callIndex . '|' . $randNum;
        session($timeSession, time());
        session($sessionCode, $randNum);
        
        if ($callIndex == 'loginWarning') {
            $templeContent = ['time' => time()];
        } else {
            $count = substr_count($templeData['template_content'], '$');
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
     * Ajax错误返回
     */
    protected function ajaxError($msg)
    {
        return json(['status' => 0, 'msg' => $msg]);
    }
    
    /**
     * Ajax成功返回
     */
    protected function ajaxSuccess($msg = '操作成功', $data = [])
    {
        return json(['status' => 1, 'msg' => $msg, 'data' => $data]);
    }
    
    /**
     * 获取分页参数
     */
    protected function getPageParams()
    {
        $page = input('page/d', 1);
        $limit = input('limit/d', 15);
        
        return [
            'page' => max(1, $page),
            'limit' => max(1, min(100, $limit)),
        ];
    }
}
