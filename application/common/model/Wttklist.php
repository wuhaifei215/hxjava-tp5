<?php
// +----------------------------------------------------------------------
// | 代付/提现模型
// | 继承分表模型，支持按日期分表
// +----------------------------------------------------------------------

namespace app\common\model;

use think\Db;
use think\facade\Cache;

/**
 * 代付/提现模型
 */
class Wttklist extends ShardingModel
{
    // 表名（不含前缀）
    protected $tableName = 'wttklist';
    
    // 自动时间戳
    public $autoWriteTimestamp = false;

    /**
     * 创建代付申请
     * @param array $data 申请数据
     * @return int|string
     */
    public function createWithdrawal(array $data)
    {
        // 生成系统订单号
        if (!isset($data['orderid']) || empty($data['orderid'])) {
            $data['orderid'] = 'TK' . date('YmdHis') . mt_rand(1000, 9999);
        }
        
        // 设置申请时间
        if (!isset($data['datetime'])) {
            $data['datetime'] = time();
        }
        
        // 默认状态：待处理
        if (!isset($data['status'])) {
            $data['status'] = 0;
        }
        
        return $this->addByDate($data);
    }
    
    /**
     * 根据订单号查询
     * @param string $orderId 订单号
     * @return array|null
     */
    public function findByOrderId(string $orderId): ?array
    {
        $date = substr($orderId, 0, 8);
        $tableName = $this->getRealTableName($date);
        
        try {
            $result = Db::table($tableName)
                ->where('orderid', $orderId)
                ->find();
            
            return $result ?: null;
        } catch (\Exception $e) {
            trace('代付订单查询失败: ' . $e->getMessage(), 'error');
            return null;
        }
    }
    
    /**
     * 更新代付状态
     * @param string $orderId 订单号
     * @param int $status 新状态
     * @param string $message 消息
     * @return bool
     */
    public function updateStatus(string $orderId, int $status, string $message = ''): bool
    {
        $order = $this->findByOrderId($orderId);
        
        if (!$order) {
            return false;
        }
        
        $date = date('Ymd', $order['datetime']);
        $tableName = $this->getRealTableName($date);
        
        $updateData = ['status' => $status];
        
        if ($message) {
            $updateData['memo'] = $message;
        }
        
        // 状态变更时间
        if (in_array($status, [2, 3, 4, 5, 6])) {
            $updateData['cldatetime'] = date('Y-m-d H:i:s');
        }
        
        try {
            $result = Db::table($tableName)
                ->where('orderid', $orderId)
                ->update($updateData);
            
            return $result !== false;
        } catch (\Exception $e) {
            trace('代付状态更新失败: ' . $e->getMessage(), 'error');
            return false;
        }
    }
    
    /**
     * 获取待处理代付列表
     * @param int $limit 限制条数
     * @return array
     */
    public function getPendingList(int $limit = 100): array
    {
        $result = $this->getOrderByDateRange(
            ['status' => 0],
            '*',
            $limit,
            'id ASC'
        );
        
        return $result;
    }
    
    /**
     * 获取代付统计
     * @param array $where 查询条件
     * @return array
     */
    public function getStatistics(array $where = []): array
    {
        $result = $this->getOrderByDateRange(
            $where,
            "COUNT(*) as total, SUM(tkmoney) as amount",
            0, '', ''
        );
        
        if (empty($result)) {
            return ['total' => 0, 'amount' => 0];
        }
        
        $stats = ['total' => 0, 'amount' => 0];
        
        foreach ($result as $row) {
            $stats['total'] += ($row['total'] ?? 0);
            $stats['amount'] += ($row['amount'] ?? 0);
        }
        
        return $stats;
    }
    
    /**
     * 代付驳回/失败处理
     * @param string $orderId 订单号
     * @param string $message 驳回原因
     * @param int $status 状态码（4=失败, 6=驳回）
     * @return bool
     */
    public function reject(string $orderId, string $message, int $status = 6): bool
    {
        $order = $this->findByOrderId($orderId);
        
        if (!$order) {
            return false;
        }
        
        Db::startTrans();
        
        try {
            // 1. 退还金额给商户
            Db::name('member')
                ->where('id', $order['userid'])
                ->inc('balance', $order['tkmoney'])
                ->update();
            
            // 2. 记录资金变动
            $member = Db::name('member')->where('id', $order['userid'])->find();
            
            $moneyChangeData = [
                'userid' => $order['userid'],
                'ymoney' => $member['balance'] - $order['tkmoney'],
                'money' => $order['tkmoney'],
                'gmoney' => $member['balance'],
                'datetime' => date('Y-m-d H:i:s'),
                'transid' => $orderId,
                'orderid' => $order['out_trade_no'],
                'contentstr' => '代付驳回: ' . $orderId,
                'currency' => $order['currency'] ?? 'PHP',
                'lx' => 18,
            ];
            
            $this->recordMoneyChange($moneyChangeData);
            
            // 3. 更新代付状态
            $this->updateStatus($orderId, $status, $message);
            
            Db::commit();
            
            return true;
            
        } catch (\Exception $e) {
            Db::rollback();
            trace('代付驳回处理失败: ' . $e->getMessage(), 'error');
            return false;
        }
    }
    
    /**
     * 记录资金变动
     * @param array $data 资金变动数据
     */
    protected function recordMoneyChange(array $data): void
    {
        $moneyChangeModel = new Moneychange();
        $tableName = $moneyChangeModel->getRealTableName($data['datetime']);
        
        Db::table($tableName)->insert($data);
    }
}
