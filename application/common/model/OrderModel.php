<?php
// +----------------------------------------------------------------------
// | 订单模型
// +----------------------------------------------------------------------

namespace app\common\model;

class OrderModel extends BaseModel
{
    protected $name = 'Order';
    protected $orderTables = [
        'pay_order_202501',
        'pay_order_202502',
        'pay_order_202503',
        'pay_order_202504',
        'pay_order_202505',
        'pay_order_202506',
        'pay_order_202507',
        'pay_order_202508',
        'pay_order_202509',
        'pay_order_202510',
        'pay_order_202511',
        'pay_order_202512',
    ];
    
    /**
     * 状态常量
     */
    const STATUS_PENDING = 0;    // 未处理
    const STATUS_SUCCESS_NORET = 1; // 成功,未返回
    const STATUS_SUCCESS_RET = 2;  // 成功,已返回
    const STATUS_FAILED = 3;    // 失败
    
    /**
     * 获取订单信息
     */
    public function getOrderInfo($where, $field = '*')
    {
        return $this->where($where)->field($field)->find();
    }
    
    /**
     * 根据订单号查询
     */
    public function getOrderByOrderId($orderid)
    {
        foreach ($this->orderTables as $table) {
            $order = $this->table($table)->where(['pay_orderid' => $orderid])->find();
            if ($order) {
                return $order;
            }
        }
        return null;
    }
    
    /**
     * 获取订单统计
     */
    public function getStatistics($where = [])
    {
        $todayBegin = strtotime(date('Y-m-d') . ' 00:00:00');
        $todayEnd = strtotime(date('Y-m-d') . ' 23:59:59');
        
        $beginThismonth = mktime(0, 0, 0, date('m'), 1, date('Y'));
        $endThismonth = mktime(23, 59, 59, date('m'), date('t'), date('Y'));
        
        $where = array_merge($where, [
            'pay_applydate' => ['between', [$todayBegin, $todayEnd]],
            'pay_status' => ['between', [1, 2]],
            'lock_status' => ['neq', 1],
        ]);
        
        $todaySum = 0;
        $todayCount = 0;
        
        foreach ($this->orderTables as $table) {
            $result = $this->table($table)->field([
                'sum(`pay_amount`) today_allordersum',
                'count(`id`) today_allordercount'
            ])->where($where)->find();
            
            $todaySum += $result['today_allordersum'] ?? 0;
            $todayCount += $result['today_allordercount'] ?? 0;
        }
        
        return [
            'today_sum' => $todaySum,
            'today_count' => $todayCount,
        ];
    }
}
