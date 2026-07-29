<?php
// +----------------------------------------------------------------------
// | 用户基础控制器
// +----------------------------------------------------------------------

namespace app\user\controller;

use app\common\controller\BaseController;

class Base extends BaseController
{
    /**
     * 初始化
     */
    protected function _initialize()
    {
        parent::_initialize();
        $this->checkLogin();
    }
    
    /**
     * 检查登录状态
     */
    protected function checkLogin()
    {
        $user = session('user_auth');
        
        if (empty($user)) {
            if (request()->isAjax()) {
                return json(['status' => 0, 'msg' => '请先登录']);
            }
            $this->redirect(url('user/login/index'));
            exit;
        }
        
        $this->userInfo = $user;
        $this->assign('userInfo', $user);
    }
    
    /**
     * 获取当前用户ID
     */
    protected function getUserId()
    {
        return isset($this->userInfo['id']) ? $this->userInfo['id'] : 0;
    }
}
