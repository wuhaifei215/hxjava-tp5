<?php
// +----------------------------------------------------------------------
// | 请求日志中间件
// +----------------------------------------------------------------------

namespace app\common\middleware;

use think\facade\Log;

/**
 * 请求日志中间件
 */
class RequestLog
{
    /**
     * 中间件处理
     * @param \think\Request $request
     * @param \Closure $next
     * @return mixed
     */
    public function handle($request, \Closure $next)
    {
        $startTime = microtime(true);
        $startMemory = memory_get_usage();
        
        // 请求前记录
        $logData = [
            'url' => $request->url(true),
            'method' => $request->method(),
            'ip' => $request->ip(),
            'param' => $request->param(),
        ];
        
        Log::info('Request Start: ' . json_encode($logData, JSON_UNESCAPED_UNICODE));
        
        $response = $next($request);
        
        // 请求后记录
        $endTime = microtime(true);
        $endMemory = memory_get_usage();
        $costTime = round(($endTime - $startTime) * 1000, 2);
        $costMemory = round(($endMemory - $startMemory) / 1024, 2);
        
        Log::info('Request End', [
            'cost_time' => $costTime . 'ms',
            'cost_memory' => $costMemory . 'KB',
            'status' => $response->getCode(),
        ]);
        
        return $response;
    }
}
