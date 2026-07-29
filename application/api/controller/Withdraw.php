<?php
// +----------------------------------------------------------------------
// | 代付API
// +----------------------------------------------------------------------

namespace app\api\controller;

use think\Db;

class Withdraw extends Base
{
    /**
     * 提交代付
     */
    public function submit()
    {
        $amount = input('amount', 0, 'floatval');
        $orderid = input('orderid', '');
        $notifyurl = input('notifyurl', '');
        $bankname = input('bankname', '');
        $bankcode = input('bankcode', '');
        $accountname = input('accountname', '');
        $cardnumber = input('cardnumber', '');
        
        if ($amount <= 0) {
            $this->apiError('金额必须大于0');
        }
        
        if (empty($orderid) || empty($notifyurl)) {
            $this->apiError('参数不完整');
        }
        
        if (empty($cardnumber) || empty($accountname)) {
            $this->apiError('银行信息不能为空');
        }
        
        // 获取代付通道
        $channel = Db::name('PayForAnother')
            ->where(['status' => 1, 'is_df' => 1])
            ->find();
        
        if (!$channel) {
            $this->apiError('代付通道不存在');
        }
        
        // 计算手续费
        $fee = $amount * ($channel['rate'] ?? 0.5) / 100;
        $totalAmount = $amount + $fee;
        
        // 检查余额
        if ($this->member['balance'] < $totalAmount) {
            $this->apiError('余额不足');
        }
        
        // 创建代付订单
        $dfOrderid = 'D' . date('YmdHis') . rand(1000, 9999);
        
        $data = [
            'orderid' => $dfOrderid,
            'userid' => $this->member['id'],
            'username' => $this->member['username'],
            'bankname' => $bankname,
            'bankcode' => $bankcode,
            'accountname' => $accountname,
            'cardnumber' => $cardnumber,
            'money' => $amount,
            'sxfmoney' => $fee,
            'tkmoney' => $totalAmount,
            'sqdatetime' => date('Y-m-d H:i:s'),
            'status' => 0,
            'code' => $channel['code'],
            'notifyurl' => $notifyurl,
            'out_trade_no' => $orderid,
        ];
        
        Db::startTrans();
        try {
            // 扣除余额
            Db::name('Member')
                ->where(['id' => $this->member['id']])
                ->setDec('balance', $totalAmount);
            
            // 记录账变
            $moneychange = [
                'userid' => $this->member['id'],
                'ymoney' => $this->member['balance'],
                'money' => -$totalAmount,
                'gmoney' => $this->member['balance'] - $totalAmount,
                'datetime' => date('Y-m-d H:i:s'),
                'transid' => $dfOrderid,
                'orderid' => $orderid,
                'lx' => 8,
                'contentstr' => '申请代付:' . $dfOrderid,
            ];
            Db::name('Moneychange')->insert($moneychange);
            
            // 创建订单
            Db::name('Wttklist')->insert($data);
            
            Db::commit();
            
            $this->apiSuccess([
                'orderid' => $dfOrderid,
                'amount' => $amount,
                'fee' => $fee,
            ]);
        } catch (\Exception $e) {
            Db::rollback();
            $this->apiError('提交失败');
        }
    }
    
    /**
     * 代付查询
     */
    public function query()
    {
        $orderid = input('orderid', '');
        
        if (empty($orderid)) {
            $this->apiError('订单号不能为空');
        }
        
        $order = Db::name('Wttklist')
            ->where([
                'orderid' => $orderid,
                'userid' => $this->member['id']
            ])
            ->find();
        
        if (!$order) {
            $this->apiError('订单不存在');
        }
        
        $statusMap = [
            0 => '处理中',
            1 => '已提交',
            2 => '成功',
            3 => '失败',
            4 => '已驳回',
            5 => '已取消',
        ];
        
        $this->apiSuccess([
            'orderid' => $order['orderid'],
            'out_trade_no' => $order['out_trade_no'],
            'amount' => $order['money'],
            'fee' => $order['sxfmoney'],
            'status' => $order['status'],
            'status_text' => $statusMap[$order['status']] ?? '未知',
            'createtime' => $order['sqdatetime'],
            'updatetime' => $order['cldatetime'],
            'memo' => $order['memo'],
        ]);
    }
}
