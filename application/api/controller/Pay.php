<?php
// +----------------------------------------------------------------------
// | 支付API
// +----------------------------------------------------------------------

namespace app\api\controller;

class Pay extends Base
{
    /**
     * 提交支付
     */
    public function submit()
    {
        $amount = input('amount', 0, 'floatval');
        $orderid = input('orderid', '');
        $notifyurl = input('notifyurl', '');
        $returnurl = input('returnurl', '');
        $subject = input('subject', '');
        $paytype = input('paytype', '');
        
        if ($amount <= 0) {
            $this->apiError('金额必须大于0');
        }
        
        if (empty($orderid)) {
            $this->apiError('订单号不能为空');
        }
        
        if (empty($notifyurl)) {
            $this->apiError('回调地址不能为空');
        }
        
        // 获取支付通道
        $channel = Db::name('PayForAnother')
            ->where(['code' => $paytype, 'status' => 1])
            ->find();
        
        if (!$channel) {
            $this->apiError('支付通道不存在');
        }
        
        // 创建订单
        $payOrderid = 'P' . date('YmdHis') . rand(1000, 9999);
        
        $orderData = [
            'pay_orderid' => $payOrderid,
            'pay_memberid' => $this->member['id'],
            'pay_amount' => $amount,
            'pay_poundage' => $amount * $channel['rate'] / 100,
            'pay_actualamount' => $amount - ($amount * $channel['rate'] / 100),
            'pay_applydate' => time(),
            'pay_status' => 0,
            'pay_channel' => $channel['id'],
            'pay_tongdao' => $paytype,
            'ddlx' => 1, // 收款
            'notifyurl' => $notifyurl,
            'returnurl' => $returnurl,
            'client_ip' => getRealIp(),
            'subject' => $subject,
            'out_trade_no' => $orderid,
        ];
        
        Db::name('Order')->insert($orderData);
        
        $this->apiSuccess([
            'orderid' => $payOrderid,
            'amount' => $amount,
            'payurl' => url('payment/pay/qrpay', ['orderid' => $payOrderid], true, true),
        ]);
    }
    
    /**
     * 支付查询
     */
    public function query()
    {
        $orderid = input('orderid', '');
        
        if (empty($orderid)) {
            $this->apiError('订单号不能为空');
        }
        
        $order = Db::name('Order')
            ->where([
                'pay_orderid' => $orderid,
                'pay_memberid' => $this->member['id']
            ])
            ->find();
        
        if (!$order) {
            $this->apiError('订单不存在');
        }
        
        $statusMap = [
            0 => '未支付',
            1 => '支付中',
            2 => '支付成功',
            3 => '支付失败',
            4 => '已过期',
        ];
        
        $this->apiSuccess([
            'orderid' => $order['pay_orderid'],
            'out_trade_no' => $order['out_trade_no'],
            'amount' => $order['pay_amount'],
            'status' => $order['pay_status'],
            'status_text' => $statusMap[$order['pay_status']] ?? '未知',
            'pay_time' => $order['pay_successdate'],
        ]);
    }
    
    /**
     * 获取支付通道
     */
    public function getPaytypes()
    {
        $list = Db::name('Paytype')
            ->where(['status' => 1])
            ->order('id', 'asc')
            ->select();
        
        $this->apiSuccess($list);
    }
}
