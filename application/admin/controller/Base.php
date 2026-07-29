<?php
// +----------------------------------------------------------------------
// | 基础控制器
// +----------------------------------------------------------------------

namespace app\admin\controller;

use think\Controller;
use think\Session;

class Base extends Controller
{
    protected $adminInfo;
    
    /**
     * 构造函数
     */
    public function __construct()
    {
        parent::__construct();
        
        // 检查登录状态
        $this->checkLogin();
        
        // 获取管理员信息
        $this->adminInfo = Session::get('admin_auth');
    }
    
    /**
     * 检查登录状态
     */
    protected function checkLogin()
    {
        $adminAuth = Session::get('admin_auth');
        
        if (empty($adminAuth) || !is_array($adminAuth)) {
            if (request()->isAjax()) {
                $this->error('请先登录', url('login/index'));
            }
            $this->redirect('login/index');
        }
        
        // 验证签名
        ksort($adminAuth);
        $sign = sha1(http_build_query($adminAuth));
        if ($sign !== Session::get('admin_auth_sign')) {
            if (request()->isAjax()) {
                $this->error('登录验证失败', url('login/index'));
            }
            $this->redirect('login/index');
        }
    }
    
    /**
     * 输出成功JSON
     */
    protected function success($msg = '操作成功', $data = [], $url = null)
    {
        $result = [
            'status' => 'success',
            'msg' => $msg,
            'data' => $data,
        ];
        
        if ($url) {
            $result['url'] = $url;
        }
        
        if (request()->isAjax()) {
            return json($result);
        }
        
        $this->success($msg, $url, $data);
    }
    
    /**
     * 输出错误JSON
     */
    protected function error($msg = '操作失败', $data = [], $url = null)
    {
        $result = [
            'status' => 'error',
            'msg' => $msg,
            'data' => $data,
        ];
        
        if ($url) {
            $result['url'] = $url;
        }
        
        if (request()->isAjax()) {
            return json($result);
        }
        
        $this->error($msg, $url, $data);
    }
}
