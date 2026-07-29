<?php
// +----------------------------------------------------------------------
// | 商户订单管理
// +----------------------------------------------------------------------

namespace app\user\controller;

use think\Db;

class Order extends Base
{
    /**
     * 订单列表
     */
    public function index()
    {
        $where = ['pay_memberid' => $this->memberInfo['id']];
        
        $keyword = input('keyword', '');
        if ($keyword) {
            $where['pay_orderid'] = ['like', "%{$keyword}%"];
        }
        
        $status = input('status', '');
        if ($status !== '') {
            $where['pay_status'] = $status;
        }
        
        $start_date = input('start_date', '');
        $end_date = input('end_date', '');
        if ($start_date && $end_date) {
            $where['pay_applydate'] = ['between', [strtotime($start_date), strtotime($end_date . ' 23:59:59')]];
        }
        
        $list = Db::name('Order')
            ->where($where)
            ->order('id', 'desc')
            ->paginate(15, false, ['query' => request()->param()]);
        
        $this->assign('list', $list);
        return $this->fetch();
    }
    
    /**
     * 订单详情
     */
    public function detail()
    {
        $id = input('id', 0, 'intval');
        
        $order = Db::name('Order')
            ->where([
                'id' => $id,
                'pay_memberid' => $this->memberInfo['id']
            ])
            ->find();
        
        if (!$order) {
            $this->error('订单不存在');
        }
        
        $this->assign('order', $order);
        return $this->fetch();
    }
    
    /**
     * 订单统计
     */
    public function statistics()
    {
        $memberId = $this->memberInfo['id'];
        
        // 今日
        $todayBegin = strtotime(date('Y-m-d') . ' 00:00:00');
        $todayEnd = strtotime(date('Y-m-d') . ' 23:59:59');
        
        $todaySuccess = Db::name('Order')
            ->where([
                'pay_memberid' => $memberId,
                'pay_applydate' => ['between', [$todayBegin, $todayEnd]],
                'pay_status' => ['in', [1, 2]],
            ])
            ->field('sum(pay_amount) as amount, count(id) as count')
            ->find();
        
        // 本月
        $monthBegin = mktime(0, 0, 0, date('m'), 1, date('Y'));
        $monthEnd = mktime(23, 59, 59, date('m'), date('t'), date('Y'));
        
        $monthSuccess = Db::name('Order')
            ->where([
                'pay_memberid' => $memberId,
                'pay_applydate' => ['between', [$monthBegin, $monthEnd]],
                'pay_status' => ['in', [1, 2]],
            ])
            ->field('sum(pay_amount) as amount, count(id) as count')
            ->find();
        
        // 总计
        $totalSuccess = Db::name('Order')
            ->where([
                'pay_memberid' => $memberId,
                'pay_status' => ['in', [1, 2]],
            ])
            ->field('sum(pay_amount) as amount, count(id) as count')
            ->find();
        
        $data = [
            'today_amount' => $todaySuccess['amount'] ?? 0,
            'today_count' => $todaySuccess['count'] ?? 0,
            'month_amount' => $monthSuccess['amount'] ?? 0,
            'month_count' => $monthSuccess['count'] ?? 0,
            'total_amount' => $totalSuccess['amount'] ?? 0,
            'total_count' => $totalSuccess['count'] ?? 0,
        ];
        
        $this->assign('data', $data);
        return $this->fetch();
    }
}
