<?php
// +----------------------------------------------------------------------
// | 商户提现管理
// +----------------------------------------------------------------------

namespace app\user\controller;

use think\Db;

class Withdrawal extends Base
{
    /**
     * 提现记录
     */
    public function index()
    {
        $where = ['userid' => $this->memberInfo['id']];
        
        $status = input('status', '');
        if ($status !== '') {
            $where['status'] = $status;
        }
        
        $start_date = input('start_date', '');
        $end_date = input('end_date', '');
        if ($start_date && $end_date) {
            $where['sqdatetime'] = ['between', [$start_date, $end_date . ' 23:59:59']];
        }
        
        $list = Db::name('Wttklist')
            ->where($where)
            ->order('id', 'desc')
            ->paginate(15, false, ['query' => request()->param()]);
        
        $this->assign('list', $list);
        return $this->fetch();
    }
    
    /**
     * 申请提现
     */
    public function apply()
    {
        if ($this->request->isPost()) {
            $amount = input('post.amount', 0, 'floatval');
            $bankname = input('post.bankname', '', 'trim');
            $bankcode = input('post.bankcode', '', 'trim');
            $accountname = input('post.accountname', '', 'trim');
            $cardnumber = input('post.cardnumber', '', 'trim');
            $paypassword = input('post.paypassword', '', '');
            
            if ($amount <= 0) {
                return $this->error('提现金额必须大于0');
            }
            
            if (empty($bankname) || empty($cardnumber) || empty($accountname)) {
                return $this->error('银行信息不能为空');
            }
            
            $member = $this->memberInfo;
            
            // 验证支付密码
            $payHash = md5($paypassword . $member['salt']);
            if ($member['paypassword'] && $payHash !== $member['paypassword']) {
                return $this->error('支付密码错误');
            }
            
            // 获取通道费率
            $channel = Db::name('PayForAnother')
                ->where(['is_df' => 1, 'status' => 1])
                ->find();
            
            $fee = $amount * ($channel['rate'] ?? 0.5) / 100;
            $totalAmount = $amount + $fee;
            
            // 检查余额
            if ($member['balance'] < $totalAmount) {
                return $this->error('余额不足');
            }
            
            // 创建提现订单
            $orderid = 'D' . date('YmdHis') . rand(1000, 9999);
            
            $data = [
                'orderid' => $orderid,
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
            ];
            
            Db::startTrans();
            try {
                // 扣除余额
                Db::name('Member')
                    ->where(['id' => $member['id']])
                    ->setDec('balance', $totalAmount);
                
                // 记录账变
                $moneychange = [
                    'userid' => $member['id'],
                    'ymoney' => $member['balance'],
                    'money' => -$totalAmount,
                    'gmoney' => $member['balance'] - $totalAmount,
                    'datetime' => date('Y-m-d H:i:s'),
                    'transid' => $orderid,
                    'lx' => 8,
                    'contentstr' => '申请提现:' . $orderid,
                ];
                Db::name('Moneychange')->insert($moneychange);
                
                // 创建提现订单
                Db::name('Wttklist')->insert($data);
                
                Db::commit();
                return $this->success('申请成功');
            } catch (\Exception $e) {
                Db::rollback();
                return $this->error('申请失败: ' . $e->getMessage());
            }
        }
        
        $member = $this->memberInfo;
        $this->assign('member', $member);
        return $this->fetch();
    }
}
