<?php
// +----------------------------------------------------------------------
// | 后台基础控制器
// +----------------------------------------------------------------------

namespace app\admin\controller;

use think\Controller;
use think\facade\Session;
use think\facade\Db;
use think\facade\Cache;

/**
 * 后台基础控制器
 */
class Base extends Controller
{
    // 当前登录管理员信息
    protected $adminInfo = [];
    
    // 无需登录的方法
    protected $noLoginActions = [];
    
    // 无需权限的方法
    protected $noAuthActions = [];

    /**
     * 构造函数
     */
    public function __construct()
    {
        parent::__construct();
        
        // 检查登录状态
        $this->checkLogin();
        
        // 检查权限
        $this->checkAuth();
        
        // 获取管理员信息
        $this->adminInfo = Session::get('admin_auth');
        
        // 记录操作日志
        $this->logOperation();
    }
    
    /**
     * 检查登录状态
     */
    protected function checkLogin()
    {
        $action = $this->request->action();
        
        // 不需要登录的方法
        if (in_array($action, $this->noLoginActions)) {
            return true;
        }
        
        $adminAuth = Session::get('admin_auth');
        
        if (!$adminAuth || !is_array($adminAuth)) {
            if ($this->request->isAjax()) {
                echo json_encode(['code' => 401, 'msg' => '请登录'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $this->redirect('/admin/login/index');
            return false;
        }
        
        // 检查会话过期
        if (isset($adminAuth['expire_time']) && $adminAuth['expire_time'] <= time()) {
            Session::delete('admin_auth');
            Session::delete('admin_auth_sign');
            
            if ($this->request->isAjax()) {
                echo json_encode(['code' => 401, 'msg' => '登录已过期，请重新登录'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $this->redirect('/admin/login/index');
            return false;
        }
        
        // 验证签名
        ksort($adminAuth);
        $sign = Session::get('admin_auth_sign');
        $expectedSign = sha1(http_build_query($adminAuth));
        
        if ($sign !== $expectedSign) {
            Session::delete('admin_auth');
            Session::delete('admin_auth_sign');
            
            if ($this->request->isAjax()) {
                echo json_encode(['code' => 401, 'msg' => '会话验证失败'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $this->redirect('/admin/login/index');
            return false;
        }
        
        // 刷新过期时间
        $adminAuth['expire_time'] = time() + 7200;
        Session::set('admin_auth', $adminAuth);
        
        return true;
    }
    
    /**
     * 检查权限
     */
    protected function checkAuth()
    {
        $action = $this->request->action();
        
        // 不需要权限的方法
        if (in_array($action, $this->noAuthActions)) {
            return true;
        }
        
        // 超级管理员不过滤
        $adminAuth = Session::get('admin_auth');
        if (isset($adminAuth['groupid']) && $adminAuth['groupid'] == 1) {
            return true;
        }
        
        // 获取当前控制器/方法
        $rule = strtolower($this->request->module() . '/' . $this->request->controller() . '/' . $action);
        
        // 获取用户权限
        $authRules = $this->getAuthRules();
        
        if (!in_array($rule, $authRules)) {
            if ($this->request->isAjax()) {
                echo json_encode(['code' => 403, 'msg' => '没有权限访问'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $this->error('没有权限访问');
            return false;
        }
        
        return true;
    }
    
    /**
     * 获取用户权限规则
     */
    protected function getAuthRules(): array
    {
        $adminAuth = Session::get('admin_auth');
        $groupId = $adminAuth['groupid'] ?? 0;
        
        $cacheKey = 'admin_auth_rules_' . $groupId;
        $rules = Cache::get($cacheKey);
        
        if ($rules) {
            return $rules;
        }
        
        // 获取用户组权限
        $group = Db::name('auth_group')->where('id', $groupId)->find();
        
        if (!$group || empty($group['rules'])) {
            return [];
        }
        
        // 获取规则详情
        $ruleIds = explode(',', $group['rules']);
        $rulesList = Db::name('auth_rule')
            ->whereIn('id', $ruleIds)
            ->where('status', 1)
            ->select();
        
        $rules = [];
        foreach ($rulesList as $item) {
            $rules[] = strtolower($item['name']);
        }
        
        Cache::set($cacheKey, $rules, 3600);
        
        return $rules;
    }
    
    /**
     * 记录操作日志
     */
    protected function logOperation()
    {
        $action = $this->request->action();
        
        // 不记录登录相关
        if (in_array($action, ['login', 'logout', 'captcha'])) {
            return;
        }
        
        $adminAuth = Session::get('admin_auth');
        
        $data = [
            'admin_id' => $adminAuth['uid'] ?? 0,
            'username' => $adminAuth['username'] ?? '',
            'module' => $this->request->module(),
            'controller' => $this->request->controller(),
            'action' => $action,
            'url' => $this->request->url(),
            'param' => json_encode($this->request->param(), JSON_UNESCAPED_UNICODE),
            'ip' => $this->request->ip(),
            'user_agent' => $this->request->header('user-agent', ''),
            'create_time' => time(),
        ];
        
        // 异步记录日志
        Db::name('admin_operation_log')->insert($data);
    }
    
    /**
     * 获取分页参数
     */
    protected function getPageParams(): array
    {
        $page = input('page/d', 1);
        $limit = input('limit/d', 20);
        $page = max(1, $page);
        $limit = min(100, max(1, $limit));
        
        return [
            'page' => $page,
            'limit' => $limit,
            'offset' => ($page - 1) * $limit,
        ];
    }
    
    /**
     * 获取日期范围
     */
    protected function getDateRange(): array
    {
        $startDate = input('start_date/s', '');
        $endDate = input('end_date/s', '');
        
        if (empty($startDate)) {
            $startDate = date('Y-m-d');
        }
        if (empty($endDate)) {
            $endDate = date('Y-m-d');
        }
        
        return [$startDate, $endDate];
    }
    
    /**
     * 返回成功JSON
     */
    protected function success($msg = '操作成功', $data = [], $code = 1)
    {
        return json([
            'code' => $code,
            'msg' => $msg,
            'data' => $data,
        ]);
    }
    
    /**
     * 返回错误JSON
     */
    protected function error($msg = '操作失败', $data = [], $code = 0)
    {
        return json([
            'code' => $code,
            'msg' => $msg,
            'data' => $data,
        ]);
    }
    
    /**
     * 返回Layui表格数据
     */
    protected function layuiTable($list, $count = 0, $total = 0)
    {
        return json([
            'code' => 0,
            'msg' => '',
            'count' => $count ?: count($list),
            'data' => $list,
        ]);
    }
    
    /**
     * 页面提示成功
     */
    protected function showSuccess($msg = '操作成功', $url = '')
    {
        $this->success($msg, ['url' => $url]);
        return;
    }
    
    /**
     * 页面提示错误
     */
    protected function showError($msg = '操作失败', $url = '')
    {
        $this->error($msg, ['url' => $url]);
        return;
    }
}
