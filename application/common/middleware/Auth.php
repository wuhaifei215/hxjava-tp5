<?php
// +----------------------------------------------------------------------
// | 认证中间件
// +----------------------------------------------------------------------

namespace app\common\middleware;

use think\facade\Session;

/**
 * 认证中间件
 */
class Auth
{
    /**
     * 中间件处理
     * @param \think\Request $request
     * @param \Closure $next
     * @return mixed
     */
    public function handle($request, \Closure $next)
    {
        // 检查登录状态
        $adminAuth = Session::get('admin_auth');
        
        if (!$adminAuth || !is_array($adminAuth)) {
            // AJAX请求返回JSON
            if ($request->isAjax()) {
                return json(['code' => 401, 'msg' => '请登录'])->code(401);
            }
            
            // 页面跳转
            return redirect('/admin/login/index');
        }
        
        // 检查会话过期 (2小时)
        if (isset($adminAuth['expire_time']) && $adminAuth['expire_time'] <= time()) {
            Session::delete('admin_auth');
            Session::delete('admin_auth_sign');
            
            if ($request->isAjax()) {
                return json(['code' => 401, 'msg' => '登录已过期'])->code(401);
            }
            
            return redirect('/admin/login/index');
        }
        
        // 验证签名
        ksort($adminAuth);
        $sign = Session::get('admin_auth_sign');
        $expectedSign = sha1(http_build_query($adminAuth));
        
        if ($sign !== $expectedSign) {
            Session::delete('admin_auth');
            Session::delete('admin_auth_sign');
            
            if ($request->isAjax()) {
                return json(['code' => 401, 'msg' => '会话验证失败'])->code(401);
            }
            
            return redirect('/admin/login/index');
        }
        
        // 刷新过期时间
        $adminAuth['expire_time'] = time() + 7200;
        Session::set('admin_auth', $adminAuth);
        
        return $next($request);
    }
}
