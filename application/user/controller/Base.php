<?php
// +----------------------------------------------------------------------
// | 商户模块基类
// +----------------------------------------------------------------------

namespace app\user\controller;

use think\Controller;
use think\Session;
use think\Db;

class Base extends Controller
{
    protected $memberInfo;
    
    public function __construct()
    {
        parent::__construct();
        $this->checkLogin();
    }
    
    /**
     * 检查登录
     */
    protected function checkLogin()
    {
        $userAuth = Session::get('user_auth');
        
        if (empty($userAuth) || !is_array($userAuth)) {
            if (request()->isAjax()) {
                $this->error('请先登录', url('user/login/index'));
            }
            $this->redirect('user/login/index');
        }
        
        // 获取用户信息
        $this->memberInfo = Db::name('Member')
            ->where(['id' => $userAuth['id']])
            ->find();
        
        if (!$this->memberInfo) {
            Session::delete('user_auth');
            $this->redirect('user/login/index');
        }
        
        if ($this->memberInfo['status'] != 1) {
            if (request()->isAjax()) {
                $this->error('账号已被禁用', url('user/login/index'));
            }
            $this->error('账号已被禁用');
        }
    }
    
    /**
     * 输出成功
     */
    protected function success($msg = '操作成功', $data = [])
    {
        $result = ['status' => 'success', 'msg' => $msg, 'data' => $data];
        return json($result);
    }
    
    /**
     * 输出错误
     */
    protected function error($msg = '操作失败', $data = [])
    {
        $result = ['status' => 'error', 'msg' => $msg, 'data' => $data];
        return json($result);
    }
}
