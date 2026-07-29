<?php
// +----------------------------------------------------------------------
// | 通用支付接口
// +----------------------------------------------------------------------

namespace app\payment\controller;

use think\Db;

class Pay extends Base
{
    /**
     * 支付入口
     */
    public function index()
    {
        $code = input('code', '');
        $amount = input('amount', 0, 'floatval');
        $orderid = input('orderid', '');
        $notifyurl = input('notifyurl', '');
        $returnurl = input('returnurl', '');
        $subject = input('subject', '');
        $memberid = input('memberid', 0, 'intval');
        
        if (empty($code) || empty($amount) || empty($notifyurl) || empty($memberid)) {
            $this->error('参数错误');
        }
        
        // 初始化通道和商户
        $this->initChannel();
        $this->initMember($memberid);
        
        // 创建订单
        $data = [
            'amount' => $amount,
            'notifyurl' => $notifyurl,
            'returnurl' => $returnurl,
            'subject' => $subject,
            'ddlx' => 1, // 收款订单
        ];
        
        $payOrderid = $this->createOrder($data);
        
        // 获取支付页面
        $payController = $this->getPayController($this->code);
        if ($payController) {
            $this->redirect($payController, ['orderid' => $payOrderid]);
        }
        
        $this->error('支付通道不存在');
    }
    
    /**
     * 获取支付控制器
     */
    protected function getPayController($code)
    {
        $map = [
            'winpaydf' => 'WinPay',
            'winpaybrl' => 'WinPayBrl',
            'winpayind' => 'WinPayInd',
            'winpaymxn' => 'WinPayMxn',
            'winpayphp' => 'WinPayPhp',
            'winpaypak' => 'WinPayPak',
            'yunpay' => 'YunPay',
            'yunpaydf' => 'YunPayDf',
            'yunpaybrl' => 'YunPayBrl',
            'hipay' => 'HiPay',
            'hipaygcash' => 'HiPayGcash',
            'h88pay' => 'H88Pay',
            'g196pay' => 'G196Pay',
            'globalpay' => 'GlobalPay',
        ];
        
        return $map[$code] ?? '';
    }
    
    /**
     * 扫码支付
     */
    public function qrpay()
    {
        $orderid = input('orderid', '');
        
        if (empty($orderid)) {
            $this->error('订单号不能为空');
        }
        
        // 查询订单
        $order = Db::name('Order')->where(['pay_orderid' => $orderid])->find();
        if (!$order) {
            $this->error('订单不存在');
        }
        
        // 获取通道信息
        $channel = Db::name('PayForAnother')->find($order['pay_channel']);
        
        $this->assign('order', $order);
        $this->assign('channel', $channel);
        
        return $this->fetch();
    }
}
