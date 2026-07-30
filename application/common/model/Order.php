<?php
// +----------------------------------------------------------------------
// | 订单模型
// | 继承分表模型，支持按日期分表
// +----------------------------------------------------------------------

namespace app\common\model;

use think\Db;
use think\facade\Cache;

/**
 * 订单模型
 */
class Order extends ShardingModel
{
    // 表名（不含前缀）
    protected $tableName = 'order';
    
    // 自动时间戳
    public $autoWriteTimestamp = false;
    
    // 创建时间字段
    public $createTime = false;
    
    // 更新时间字段
    public $updateTime = false;

    /**
     * 创建订单
     * @param array $data 订单数据
     * @return int|string
     */
    public function createOrder(array $data)
    {
        // 生成系统订单号
        if (!isset($data['pay_orderid']) || empty($data['pay_orderid'])) {
            $data['pay_orderid'] = $this->generateOrderId();
        }
        
        // 设置申请时间
        if (!isset($data['pay_applydate']) || empty($data['pay_applydate'])) {
            $data['pay_applydate'] = time();
        }
        
        // 状态默认未支付
        if (!isset($data['pay_status'])) {
            $data['pay_status'] = 0;
        }
        
        return $this->addByDate($data);
    }
    
    /**
     * 生成订单号
     * @return string
     */
    public function generateOrderId(): string
    {
        return date('YmdHis') . mt_rand(100000, 999999);
    }
    
    /**
     * 根据订单号查询
     * @param string $orderId 订单号
     * @return array|null
     */
    public function findByOrderId(string $orderId): ?array
    {
        // 从订单号提取日期
        $date = substr($orderId, 0, 8);
        $tableName = $this->getRealTableName($date);
        
        try {
            $result = Db::table($tableName)
                ->where('pay_orderid', $orderId)
                ->find();
            
            return $result ?: null;
        } catch (\Exception $e) {
            trace('订单查询失败: ' . $e->getMessage(), 'error');
            return null;
        }
    }
    
    /**
     * 根据外部订单号查询
     * @param string $outTradeId 外部订单号
     * @param int $memberId 商户ID
     * @return array|null
     */
    public function findByOutTradeId(string $outTradeId, int $memberId = 0): ?array
    {
        $memberId = $memberId ?: input('pay_memberid/d', 0);
        $memberId = $memberId - 10000; // 转换回实际ID
        
        $where = ['out_trade_id' => $outTradeId];
        if ($memberId > 0) {
            $where['pay_memberid'] = $memberId;
        }
        
        return $this->getOrderByDateRange($where, '*', 1);
    }
    
    /**
     * 更新订单状态
     * @param string $orderId 订单号
     * @param int $status 新状态
     * @param array $extraData 额外更新字段
     * @return bool
     */
    public function updateStatus(string $orderId, int $status, array $extraData = []): bool
    {
        $order = $this->findByOrderId($orderId);
        
        if (!$order) {
            return false;
        }
        
        $date = date('Ymd', $order['pay_applydate']);
        $tableName = $this->getRealTableName($date);
        
        $updateData = array_merge([
            'pay_status' => $status,
        ], $extraData);
        
        if ($status == 1 || $status == 2) {
            $updateData['pay_successdate'] = time();
        }
        
        try {
            $result = Db::table($tableName)
                ->where('pay_orderid', $orderId)
                ->update($updateData);
            
            return $result !== false;
        } catch (\Exception $e) {
            trace('订单状态更新失败: ' . $e->getMessage(), 'error');
            return false;
        }
    }
    
    /**
     * 获取订单列表（分页）
     * @param array $where 查询条件
     * @param int $page 页码
     * @param int $limit 每页条数
     * @param string $order 排序
     * @return array
     */
    public function getList(array $where = [], int $page = 1, int $limit = 20, string $order = 'id DESC'): array
    {
        $offset = ($page - 1) * $limit;
        
        $result = $this->getOrderByDateRange(
            $where, 
            '*', 
            "{$offset},{$limit}", 
            $order
        );
        
        $total = $this->getCount($where);
        
        return [
            'list' => $result,
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'total_pages' => ceil($total / $limit),
        ];
    }
    
    /**
     * 获取订单统计
     * @param array $where 查询条件
     * @return array
     */
    public function getStatistics(array $where = []): array
    {
        $result = $this->getOrderByDateRange(
            $where, 
            "COUNT(*) as total, SUM(pay_amount) as amount, SUM(pay_poundage) as poundage",
            0, '', ''
        );
        
        if (empty($result)) {
            return [
                'total' => 0,
                'amount' => 0,
                'poundage' => 0,
            ];
        }
        
        $stats = [
            'total' => 0,
            'amount' => 0,
            'poundage' => 0,
        ];
        
        foreach ($result as $row) {
            $stats['total'] += ($row['total'] ?? 0);
            $stats['amount'] += ($row['amount'] ?? 0);
            $stats['poundage'] += ($row['poundage'] ?? 0);
        }
        
        return $stats;
    }
    
    /**
     * 检查订单是否可支付
     * @param string $orderId 订单号
     * @return bool
     */
    public function canPay(string $orderId): bool
    {
        $order = $this->findByOrderId($orderId);
        
        if (!$order) {
            return false;
        }
        
        return $order['pay_status'] == 0;
    }
    
    /**
     * 检查订单是否已支付
     * @param string $orderId 订单号
     * @return bool
     */
    public function isPaid(string $orderId): bool
    {
        $order = $this->findByOrderId($orderId);
        
        if (!$order) {
            return false;
        }
        
        return in_array($order['pay_status'], [1, 2]);
    }
    
    /**
     * 缓存订单信息
     * @param string $orderId 订单号
     * @param array $data 订单数据
     * @param int $ttl 缓存时间（秒）
     * @return bool
     */
    public function cacheOrder(string $orderId, array $data, int $ttl = 7200): bool
    {
        try {
            return Cache::set('order:' . $orderId, $data, $ttl);
        } catch (\Exception $e) {
            return false;
        }
    }
    
    /**
     * 获取缓存订单
     * @param string $orderId 订单号
     * @return array|null
     */
    public function getCachedOrder(string $orderId): ?array
    {
        try {
            $data = Cache::get('order:' . $orderId);
            return $data ?: null;
        } catch (\Exception $e) {
            return null;
        }
    }
}
