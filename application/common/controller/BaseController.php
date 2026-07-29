<?php
// +----------------------------------------------------------------------
// | 基础控制器
// +----------------------------------------------------------------------

namespace app\common\controller;

use think\Controller;
use think\Request;
use think\Session;

class BaseController extends Controller
{
    /**
     * 初始化
     */
    protected function _initialize()
    {
        parent::_initialize();
        
        // 检查登录状态
        // $this->checkLogin();
    }
    
    /**
     * 检查登录
     */
    protected function checkLogin()
    {
        $user = session('admin_auth');
        if (empty($user)) {
            if (request()->isAjax()) {
                $this->error('请先登录', url('admin/login/index'));
            }
            $this->redirect(url('admin/login/index'));
        }
    }
    
    /**
     * 返回成功JSON
     */
    protected function success($msg = '操作成功', $data = [], $url = null)
    {
        $result = [
            'status' => 1,
            'msg' => $msg,
            'data' => $data,
        ];
        
        if ($url) {
            $result['url'] = $url;
        }
        
        if (request()->isAjax()) {
            return json($result);
        }
        
        $this->success($msg, $url);
    }
    
    /**
     * 返回失败JSON
     */
    protected function error($msg = '操作失败', $data = [], $url = null)
    {
        $result = [
            'status' => 0,
            'msg' => $msg,
            'data' => $data,
        ];
        
        if ($url) {
            $result['url'] = $url;
        }
        
        if (request()->isAjax()) {
            return json($result);
        }
        
        $this->error($msg, $url);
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
