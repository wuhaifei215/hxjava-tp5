<?php
// +----------------------------------------------------------------------
// | 代付接口
// +----------------------------------------------------------------------

namespace app\payment\controller;

use think\Db;

class Withdraw extends Base
{
    /**
     * 代付入口
     */
    public function index()
    {
        $code = input('code', '');
        $amount = input('amount', 0, 'floatval');
        $orderid = input('orderid', '');
        $notifyurl = input('notifyurl', '');
        $bankcode = input('bankcode', '');
        $bankname = input('bankname', '');
        $accountname = input('accountname', '');
        $cardnumber = input('cardnumber', '');
        $memberid = input('memberid', 0, 'intval');
        
        if (empty($code) || empty($amount) || empty($notifyurl) || empty($memberid)) {
            $this->error('参数错误');
        }
        
        if (empty($cardnumber) || empty($accountname)) {
            $this->error('银行信息不能为空');
        }
        
        // 初始化通道和商户
        $this->initChannel();
        $this->initMember($memberid);
        
        // 检查余额
        $member = $this->member;
        $fee = $amount * $this->channel['rate'] / 100;
        $totalAmount = $amount + $fee;
        
        if ($member['balance'] < $totalAmount) {
            $this->error('余额不足');
        }
        
        // 创建代付订单
        $dfOrderid = 'D' . date('YmdHis') . rand(1000, 9999);
        
        $orderData = [
            'orderid' => $dfOrderid,
            'userid' => $member['id'],
            'username' => $member['username'],
            'bankname' => $bankname,
            'bankcode' => $bankcode,
            'accountname' => $accountname,
            'cardnumber' => $cardnumber,
            'money' => $amount,
            'sxfmoney' => $fee,
            'tkmoney' => $totalAmount,
            'sqdatetime' => date('Y-m-d H:i:s'),
            'status' => 0,
            'code' => $this->code,
            'notifyurl' => $notifyurl,
            'out_trade_no' => $orderid,
        ];
        
        Db::name('Wttklist')->insert($orderData);
        
        // 扣除余额
        Db::name('Member')->where(['id' => $member['id']])->setDec('balance', $totalAmount);
        
        // 记录账变
        $moneychange = [
            'userid' => $member['id'],
            'ymoney' => $member['balance'],
            'money' => -$totalAmount,
            'gmoney' => $member['balance'] - $totalAmount,
            'datetime' => date('Y-m-d H:i:s'),
            'transid' => $dfOrderid,
            'orderid' => $orderid,
            'lx' => 8, // 代付
            'contentstr' => '申请代付:' . $dfOrderid,
        ];
        Db::name('Moneychange')->insert($moneychange);
        
        $this->success('提交成功', ['orderid' => $dfOrderid]);
    }
    
    /**
     * 代付查询
     */
    public function query()
    {
        $orderid = input('orderid', '');
        $memberid = input('memberid', 0, 'intval');
        
        if (empty($orderid)) {
            $this->error('订单号不能为空');
        }
        
        $order = Db::name('Wttklist')
            ->where(['orderid' => $orderid, 'userid' => $memberid])
            ->find();
        
        if (!$order) {
            $this->error('订单不存在');
        }
        
        $statusMap = [
            0 => '处理中',
            1 => '已提交',
            2 => '成功',
            3 => '失败',
            4 => '已驳回',
            5 => '已取消',
            6 => '驳回退手续费',
        ];
        
        $result = [
            'orderid' => $order['orderid'],
            'status' => $order['status'],
            'status_text' => $statusMap[$order['status']] ?? '未知',
            'amount' => $order['money'],
            'fee' => $order['sxfmoney'],
            'createtime' => $order['sqdatetime'],
            'updatetime' => $order['cldatetime'],
            'memo' => $order['memo'],
        ];
        
        $this->success('查询成功', $result);
    }
}
