<?php
// +----------------------------------------------------------------------
// | CORS跨域中间件
// +----------------------------------------------------------------------

namespace app\common\middleware;

use think\Response;

/**
 * CORS跨域中间件
 */
class CORS
{
    /**
     * 中间件处理
     * @param \think\Request $request
     * @param \Closure $next
     * @return mixed
     */
    public function handle($request, \Closure $next)
    {
        if ($request->method(true) == 'OPTIONS') {
            return Response::create()->code(204)->header([
                'Access-Control-Allow-Origin' => '*',
                'Access-Control-Allow-Methods' => 'GET, POST, PUT, DELETE, OPTIONS',
                'Access-Control-Allow-Headers' => 'Content-Type, Authorization, X-Requested-With, X-Token, X-Sign',
                'Access-Control-Max-Age' => 86400,
            ]);
        }
        
        $response = $next($request);
        
        return $response->header([
            'Access-Control-Allow-Origin' => '*',
            'Access-Control-Allow-Methods' => 'GET, POST, PUT, DELETE, OPTIONS',
            'Access-Control-Allow-Headers' => 'Content-Type, Authorization, X-Requested-With, X-Token, X-Sign',
        ]);
    }
}
