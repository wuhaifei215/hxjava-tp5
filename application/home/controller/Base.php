<?php
// +----------------------------------------------------------------------
// | 商户后台基础控制器
// +----------------------------------------------------------------------

namespace app\home\controller;

use think\Controller;
use think\Db;
use think\Session;
use think\Config;

class Base extends Controller
{
    /**
     * 初始化
     */
    public function _initialize()
    {
        parent::_initialize();
        
        // 检查登录状态
        $user = session('user_auth');
        
        if (empty($user)) {
            // 未登录，跳转到登录页
            if (request()->isAjax()) {
                return json(["status" => 0, "msg" => "请先登录"]);
            }
            $this->redirect(url('home/index/login'));
            exit;
        }
        
        // 检查会话超时
        if (!empty($user['expire_time']) && $user['expire_time'] < time()) {
            session('user_auth', null);
            session('user_auth_sign', null);
            
            if (request()->isAjax()) {
                return json(["status" => 0, "msg" => "会话已过期，请重新登录"]);
            }
            $this->redirect(url('home/index/login'));
            exit;
        }
        
        // 刷新会话过期时间
        $user['expire_time'] = time() + 7200;
        session('user_auth', $user);
        
        // 生成签名
        ksort($user);
        $sign = sha1(http_build_query($user));
        session('user_auth_sign', $sign);
        
        // 获取商户信息
        $member = Db::name('member')->where(['id' => $user['id']])->find();
        
        // 检查账号状态
        if ($member && $member['status'] != 1) {
            session('user_auth', null);
            session('user_auth_sign', null);
            $this->error('账号已被禁用，请联系管理员');
        }
        
        // 获取余额信息
        $money = Db::name('money')->where(['userid' => $user['id']])->find();
        
        // 获取网站配置
        $siteconfig = Db::name('websiteconfig')->find();
        
        // 获取用户组名称
        $groupName = Db::name('member_agent_cate')->where(['id' => $member['groupid']])->value('cate_name');
        
        // 模板变量赋值
        $this->assign('member', $member);
        $this->assign('money', $money);
        $this->assign('siteconfig', $siteconfig);
        $this->assign('groupName', $groupName);
        
        $this->member = $member;
        $this->money = $money;
    }
    
    /**
     * 获取当前用户ID
     */
    protected function getMemberId()
    {
        return $this->member['id'] ?? 0;
    }
    
    /**
     * 检查API权限
     */
    protected function checkApiAuth($type = 'pay')
    {
        if (empty($this->member['apikey'])) {
            return false;
        }
        
        // 检查用户是否授权了相应通道
        $authModel = Db::name('member_auth');
        
        if ($type == 'pay') {
            $auth = $authModel->where(['userid' => $this->getMemberId(), 'type' => 1])->find();
        } else {
            $auth = $authModel->where(['userid' => $this->getMemberId(), 'type' => 2])->find();
        }
        
        return !empty($auth);
    }
}
