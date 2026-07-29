<?php
// +----------------------------------------------------------------------
// | 支付通道基类
// +----------------------------------------------------------------------

namespace app\payment\controller;

use think\Controller;
use think\Db;

class Base extends Controller
{
    protected $code;
    protected $channel;
    protected $member;
    
    public function __construct()
    {
        parent::__construct();
        
        // 获取通道信息
        $this->code = input('code', '');
        if ($this->code) {
            $this->initChannel();
        }
    }
    
    /**
     * 初始化通道
     */
    protected function initChannel()
    {
        $channel = Db::name('PayForAnother')
            ->where(['code' => $this->code, 'status' => 1])
            ->find();
        
        if (!$channel) {
            $this->error('支付通道不存在');
        }
        
        $this->channel = $channel;
    }
    
    /**
     * 初始化商户
     */
    protected function initMember($memberid)
    {
        $member = Db::name('Member')
            ->where(['id' => $memberid])
            ->find();
        
        if (!$member) {
            $this->error('商户不存在');
        }
        
        if ($member['status'] != 1) {
            $this->error('商户已被禁用');
        }
        
        $this->member = $member;
    }
    
    /**
     * 创建订单
     */
    protected function createOrder($data)
    {
        $orderid = 'P' . date('YmdHis') . rand(1000, 9999);
        
        $orderData = [
            'pay_orderid' => $orderid,
            'pay_memberid' => $this->member['id'],
            'pay_amount' => $data['amount'],
            'pay_poundage' => $data['amount'] * $this->channel['rate'] / 100,
            'pay_actualamount' => $data['amount'] - ($data['amount'] * $this->channel['rate'] / 100),
            'pay_applydate' => time(),
            'pay_successdate' => '',
            'pay_status' => 0,
            'pay_channel' => $this->channel['id'],
            'pay_tongdao' => $this->code,
            'ddlx' => isset($data['ddlx']) ? $data['ddlx'] : 0,
            'notifyurl' => $data['notifyurl'],
            'returnurl' => isset($data['returnurl']) ? $data['returnurl'] : '',
            'client_ip' => getRealIp(),
            'subject' => isset($data['subject']) ? $data['subject'] : '',
        ];
        
        Db::name('Order')->insert($orderData);
        
        return $orderid;
    }
    
    /**
     * 异步通知回调
     */
    protected function notify($callback)
    {
        $data = input('post.');
        
        if (empty($data)) {
            $data = file_get_contents('php://input');
            parse_str($data, $data);
        }
        
        if (empty($data)) {
            $this->error('参数错误');
        }
        
        // 验证签名
        if (isset($this->member['apikey'])) {
            $sign = createSign($this->member['apikey'], $data);
            if (!isset($data['sign']) || $sign !== $data['sign']) {
                $this->error('签名验证失败');
            }
        }
        
        // 执行回调处理
        $result = call_user_func($callback, $data);
        
        if ($result) {
            echo 'SUCCESS';
        } else {
            echo 'FAIL';
        }
        exit;
    }
    
    /**
     * 输出成功
     */
    protected function success($msg = 'success')
    {
        echo strtoupper($msg);
        exit;
    }
    
    /**
     * 输出失败
     */
    protected function fail($msg = 'fail')
    {
        echo strtoupper($msg);
        exit;
    }
}
