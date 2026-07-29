<?php
// +----------------------------------------------------------------------
// | 后台首页控制器
// +----------------------------------------------------------------------

namespace app\admin\controller;

class Index extends Base
{
    /**
     * 首页
     */
    public function index()
    {
        $websiteconfig = Db::name('Websiteconfig')->find();
        $this->assign('withdraw', $websiteconfig['withdraw'] ?? 0);
        return $this->fetch();
    }
    
    /**
     * 主页统计
     */
    public function main()
    {
        $todayBegin = strtotime(date('Y-m-d') . ' 00:00:00');
        $todayEnd = strtotime(date('Y-m-d') . ' 23:59:59');
        
        $beginThismonth = mktime(0, 0, 0, date('m'), 1, date('Y'));
        $endThismonth = mktime(23, 59, 59, date('m'), date('t'), date('Y'));
        
        // 今日订单统计
        $todayOrder = Db::name('Order')
            ->where([
                'pay_applydate' => ['between', [$todayBegin, $todayEnd]],
                'pay_status' => ['in', [1, 2]],
            ])
            ->field([
                'sum(pay_amount) as today_sum',
                'count(id) as today_count',
            ])
            ->find();
        
        // 本月订单统计
        $monthOrder = Db::name('Order')
            ->where([
                'pay_applydate' => ['between', [$beginThismonth, $endThismonth]],
                'pay_status' => ['in', [1, 2]],
            ])
            ->field([
                'sum(pay_amount) as month_sum',
                'count(id) as month_count',
            ])
            ->find();
        
        // 今日提现统计
        $todayWithdraw = Db::name('Wttklist')
            ->where([
                'sqdatetime' => ['between', [date('Y-m-d 00:00:00'), date('Y-m-d 23:59:59')]],
                'status' => 2,
            ])
            ->field([
                'sum(tkmoney) as today_withdraw_sum',
                'count(id) as today_withdraw_count',
            ])
            ->find();
        
        // 商户数量
        $memberCount = Db::name('Member')->count();
        
        // 今日新注册
        $todayReg = Db::name('Member')
            ->where('regdatetime', 'between', [$todayBegin, $todayEnd])
            ->count();
        
        $data = [
            'today_order_sum' => $todayOrder['today_sum'] ?? 0,
            'today_order_count' => $todayOrder['today_count'] ?? 0,
            'month_order_sum' => $monthOrder['month_sum'] ?? 0,
            'month_order_count' => $monthOrder['month_count'] ?? 0,
            'today_withdraw_sum' => $todayWithdraw['today_withdraw_sum'] ?? 0,
            'today_withdraw_count' => $todayWithdraw['today_withdraw_count'] ?? 0,
            'member_count' => $memberCount,
            'today_reg' => $todayReg,
        ];
        
        $this->assign('data', $data);
        return $this->fetch();
    }
}
