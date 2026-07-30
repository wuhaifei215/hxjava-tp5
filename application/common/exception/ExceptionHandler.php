<?php
// +----------------------------------------------------------------------
// | 异常处理
// +----------------------------------------------------------------------

namespace app\common\exception;

use think\exception\Handle;
use think\exception\HttpException;
use think\facade\Log;

/**
 * 异常处理类
 */
class ExceptionHandler extends Handle
{
    /**
     * 输出异常
     * @param \Throwable $e
     * @return mixed
     */
    public function render($e)
    {
        // 记录日志
        Log::error('Exception: ' . $e->getMessage(), [
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString(),
        ]);
        
        // API请求返回JSON
        if ($this->isApiRequest()) {
            return $this->renderJsonException($e);
        }
        
        // 页面请求
        return $this->renderHtmlException($e);
    }
    
    /**
     * 判断是否为API请求
     * @return bool
     */
    protected function isApiRequest(): bool
    {
        $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
        $isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && 
                  strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
        
        // JSON格式请求或AJAX请求
        if (strpos($accept, 'application/json') !== false || $isAjax) {
            return true;
        }
        
        // URL包含api或pay
        $url = $_SERVER['REQUEST_URI'] ?? '';
        if (strpos($url, '/api/') !== false || strpos($url, '/pay/') !== false) {
            return true;
        }
        
        return false;
    }
    
    /**
     * 渲染JSON异常
     * @param \Throwable $e
     * @return \think\Response
     */
    protected function renderJsonException($e): \think\Response
    {
        $code = 500;
        $msg = '系统错误';
        
        if ($e instanceof HttpException) {
            $code = $e->getStatusCode();
            $msg = $e->getMessage() ?: 'HTTP Error';
        } elseif ($e instanceof \think\Exception) {
            $msg = $e->getMessage();
        } elseif ($e instanceof \PDOException) {
            $msg = '数据库错误';
        }
        
        // 调试模式下显示详情
        if (config('app.app_debug')) {
            $msg = $e->getMessage();
        }
        
        return json([
            'status' => 'error',
            'code' => $code,
            'msg' => $msg,
        ], $code);
    }
    
    /**
     * 渲染HTML异常
     * @param \Throwable $e
     * @return \think\Response
     */
    protected function renderHtmlException($e): \think\Response
    {
        // 调试模式
        if (config('app.app_debug')) {
            return parent::render($e);
        }
        
        // 生产模式 - 显示简洁错误页
        return response(
            '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Error</title></head><body>' .
            '<h1>出错了</h1>' .
            '<p>请联系管理员处理</p>' .
            '</body></html>',
            500
        );
    }
}
