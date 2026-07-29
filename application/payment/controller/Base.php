<?php
// +----------------------------------------------------------------------
// | 支付通道基础控制器
// +----------------------------------------------------------------------

namespace app\payment\controller;

use app\common\controller\BaseController;
use think\Db;
use think\Log;

class Base extends BaseController
{
    /**
     * 通道代码
     */
    protected $code = '';
    
    /**
     * 日志开关
     */
    protected $logSwitch = true;
    
    /**
     * 初始化
     */
    public function _initialize()
    {
        parent::_initialize();
        
        $this->code = request()->param('code', '');
        
        // 加载通道配置
        $this->loadChannelConfig();
    }
    
    /**
     * 加载通道配置
     */
    protected function loadChannelConfig()
    {
        if (empty($this->code)) {
            return;
        }
        
        $channel = Db::name('Channel')
            ->where(['code' => $this->code])
            ->find();
        
        if (empty($channel)) {
            $this->error('通道不存在');
            exit;
        }
        
        $this->channel = $channel;
        $this->assign('channel', $channel);
    }
    
    /**
     * 记录日志
     */
    protected function log($title, $content = '')
    {
        if (!$this->logSwitch) {
            return;
        }
        
        Log::record('[' . $this->code . '] ' . $title . ': ' . $content);
    }
    
    /**
     * 返回成功
     */
    protected function returnSuccess($data = [], $msg = 'success')
    {
        return json([
            'status' => 'success',
            'msg' => $msg,
            'data' => $data
        ]);
    }
    
    /**
     * 返回失败
     */
    protected function returnError($msg = 'error', $code = 0)
    {
        return json([
            'status' => 'error',
            'msg' => $msg,
            'code' => $code
        ]);
    }
}
