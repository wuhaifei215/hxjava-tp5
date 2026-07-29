<?php
// +----------------------------------------------------------------------
// | 后台首页控制器
// +----------------------------------------------------------------------

namespace app\admin\controller;

use think\Db;

class Index extends Base
{
    /**
     * 后台首页
     */
    public function index()
    {
        $this->assign('title', '控制台');
        return $this->fetch();
    }
    
    /**
     * 主页数据
     */
    public function main()
    {
        $todayBegin = strtotime(date('Y-m-d') . ' 00:00:00');
        $todayEnd = strtotime(date('Y-m-d') . ' 23:59:59');
        $yesterdayBegin = strtotime(date('Y-m-d', strtotime('-1 day')) . ' 00:00:00');
        $yesterdayEnd = strtotime(date('Y-m-d', strtotime('-1 day')) . ' 23:59:59');
        $beginThismonth = mktime(0, 0, 0, date('m'), 1, date('Y'));
        $endThismonth = mktime(23, 59, 59, date('m'), date('t'), date('Y'));
        
        // 今日订单统计
        $todayOrder = Db::name('order')
            ->where([
                'pay_applydate' => ['between', [$todayBegin, $todayEnd]],
                'pay_status' => ['in', [1, 2]],
                'lock_status' => ['neq', 1],
            ])
            ->field('SUM(pay_amount) as total_amount, COUNT(id) as total_count')
            ->find();
        
        // 昨日订单统计
        $yesterdayOrder = Db::name('order')
            ->where([
                'pay_applydate' => ['between', [$yesterdayBegin, $yesterdayEnd]],
                'pay_status' => ['in', [1, 2]],
                'lock_status' => ['neq', 1],
            ])
            ->field('SUM(pay_amount) as total_amount, COUNT(id) as total_count')
            ->find();
        
        // 本月订单统计
        $monthOrder = Db::name('order')
            ->where([
                'pay_applydate' => ['between', [$beginThismonth, $endThismonth]],
                'pay_status' => ['in', [1, 2]],
                'lock_status' => ['neq', 1],
            ])
            ->field('SUM(pay_amount) as total_amount, COUNT(id) as total_count')
            ->find();
        
        // 今日提现统计
        $todayWithdraw = Db::name('wttklist')
            ->where([
                'sqdatetime' => ['between', [date('Y-m-d 00:00:00'), date('Y-m-d 23:59:59')]],
                'status' => ['in', [2, 3]],
            ])
            ->field('SUM(tkmoney) as total_amount, COUNT(id) as total_count')
            ->find();
        
        // 商户数量
        $memberCount = Db::name('member')->count();
        $todayMember = Db::name('member')
            ->where('regdatetime', 'between', [$todayBegin, $todayEnd])
            ->count();
        
        // 平台收入
        $platformIncome = Db::name('order')
            ->where([
                'pay_applydate' => ['between', [$beginThismonth, $endThismonth]],
                'pay_status' => ['in', [1, 2]],
                'lock_status' => ['neq', 1],
            ])
            ->field('SUM(pay_poundage - cost) as profit')
            ->find();
        
        $data = [
            'today_amount' => $todayOrder['total_amount'] ?? 0,
            'today_count' => $todayOrder['total_count'] ?? 0,
            'yesterday_amount' => $yesterdayOrder['total_amount'] ?? 0,
            'yesterday_count' => $yesterdayOrder['total_count'] ?? 0,
            'month_amount' => $monthOrder['total_amount'] ?? 0,
            'month_count' => $monthOrder['total_count'] ?? 0,
            'today_withdraw' => $todayWithdraw['total_amount'] ?? 0,
            'member_count' => $memberCount,
            'today_member' => $todayMember,
            'platform_profit' => $platformIncome['profit'] ?? 0,
        ];
        
        $this->assign('data', $data);
        return $this->fetch();
    }
    
    /**
     * MP3文件播放
     */
    public function MP3File()
    {
        $file = ROOT_PATH . 'call.wav';
        if (file_exists($file)) {
            header('Content-Type: audio/wav');
            readfile($file);
        }
    }
}
