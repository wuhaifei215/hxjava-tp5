<?php
// +----------------------------------------------------------------------
// | 商户首页
// +----------------------------------------------------------------------

namespace app\user\controller;

use think\Db;

class Index extends Base
{
    /**
     * 首页
     */
    public function index()
    {
        $member = $this->memberInfo;
        
        // 今日统计
        $todayBegin = strtotime(date('Y-m-d') . ' 00:00:00');
        $todayEnd = strtotime(date('Y-m-d') . ' 23:59:59');
        
        $todayOrder = Db::name('Order')
            ->where([
                'pay_memberid' => $member['id'],
                'pay_applydate' => ['between', [$todayBegin, $todayEnd]],
                'pay_status' => ['in', [1, 2]],
            ])
            ->field([
                'sum(pay_amount) as today_amount',
                'count(id) as today_count',
            ])
            ->find();
        
        // 昨日统计
        $yesterdayBegin = strtotime(date('Y-m-d', strtotime('-1 day')) . ' 00:00:00');
        $yesterdayEnd = strtotime(date('Y-m-d', strtotime('-1 day')) . ' 23:59:59');
        
        $yesterdayOrder = Db::name('Order')
            ->where([
                'pay_memberid' => $member['id'],
                'pay_applydate' => ['between', [$yesterdayBegin, $yesterdayEnd]],
                'pay_status' => ['in', [1, 2]],
            ])
            ->field([
                'sum(pay_amount) as yesterday_amount',
                'count(id) as yesterday_count',
            ])
            ->find();
        
        // 本月统计
        $monthBegin = mktime(0, 0, 0, date('m'), 1, date('Y'));
        $monthEnd = mktime(23, 59, 59, date('m'), date('t'), date('Y'));
        
        $monthOrder = Db::name('Order')
            ->where([
                'pay_memberid' => $member['id'],
                'pay_applydate' => ['between', [$monthBegin, $monthEnd]],
                'pay_status' => ['in', [1, 2]],
            ])
            ->field([
                'sum(pay_amount) as month_amount',
                'count(id) as month_count',
            ])
            ->find();
        
        $data = [
            'today_amount' => $todayOrder['today_amount'] ?? 0,
            'today_count' => $todayOrder['today_count'] ?? 0,
            'yesterday_amount' => $yesterdayOrder['yesterday_amount'] ?? 0,
            'yesterday_count' => $yesterdayOrder['yesterday_count'] ?? 0,
            'month_amount' => $monthOrder['month_amount'] ?? 0,
            'month_count' => $monthOrder['month_count'] ?? 0,
            'balance' => $member['balance'] ?? 0,
        ];
        
        $this->assign('data', $data);
        return $this->fetch();
    }
    
    /**
     * 账户信息
     */
    public function account()
    {
        $member = $this->memberInfo;
        $this->assign('member', $member);
        return $this->fetch();
    }
    
    /**
     * 修改密码
     */
    public function changePassword()
    {
        if ($this->request->isPost()) {
            $oldPassword = input('post.old_password', '');
            $newPassword = input('post.new_password', '');
            $confirmPassword = input('post.confirm_password', '');
            
            if (empty($oldPassword) || empty($newPassword)) {
                return $this->error('密码不能为空');
            }
            
            if ($newPassword !== $confirmPassword) {
                return $this->error('两次密码不一致');
            }
            
            $member = $this->memberInfo;
            
            // 验证旧密码
            $oldHash = md5($oldPassword . $member['salt']);
            if ($oldHash !== $member['password']) {
                return $this->error('原密码错误');
            }
            
            // 修改密码
            $salt = rand(1000, 9999);
            $newHash = md5($newPassword . $salt);
            
            Db::name('Member')
                ->where(['id' => $member['id']])
                ->update([
                    'password' => $newHash,
                    'salt' => $salt,
                ]);
            
            return $this->success('密码修改成功');
        }
        
        return $this->fetch();
    }
    
    /**
     * 修改支付密码
     */
    public function changePayPassword()
    {
        if ($this->request->isPost()) {
            $oldPassword = input('post.old_password', '');
            $newPassword = input('post.new_password', '');
            $confirmPassword = input('post.confirm_password', '');
            
            if (empty($newPassword)) {
                return $this->error('支付密码不能为空');
            }
            
            if ($newPassword !== $confirmPassword) {
                return $this->error('两次密码不一致');
            }
            
            $member = $this->memberInfo;
            
            // 如果原来有支付密码，验证旧密码
            if ($member['paypassword']) {
                $oldHash = md5($oldPassword . $member['salt']);
                if ($oldHash !== $member['paypassword']) {
                    return $this->error('原支付密码错误');
                }
            }
            
            // 修改支付密码
            $newHash = md5($newPassword . $member['salt']);
            
            Db::name('Member')
                ->where(['id' => $member['id']])
                ->update([
                    'paypassword' => $newHash,
                ]);
            
            return $this->success('支付密码修改成功');
        }
        
        return $this->fetch();
    }
}
