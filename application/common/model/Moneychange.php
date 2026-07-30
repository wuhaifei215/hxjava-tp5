<?php
// +----------------------------------------------------------------------
// | 资金变动模型
// | 继承分表模型，记录账户资金流水
// +----------------------------------------------------------------------

namespace app\common\model;

use think\Db;

/**
 * 资金变动模型
 */
class Moneychange extends ShardingModel
{
    // 表名（不含前缀）
    protected $tableName = 'moneychange';
    
    // 自动时间戳
    public $autoWriteTimestamp = false;

    /**
     * 记录资金变动
     * @param array $data 变动数据
     * @return int|string
     */
    public function recordChange(array $data)
    {
        // 设置时间
        if (!isset($data['datetime'])) {
            $data['datetime'] = date('Y-m-d H:i:s');
        }
        
        return $this->addByDate($data);
    }
    
    /**
     * 根据订单号查询
     * @param string $transId 交易ID
     * @return array|null
     */
    public function findByTransId(string $transId): ?array
    {
        $result = $this->getOrderByDateRange(
            ['transid' => $transId],
            '*',
            1
        );
        
        return $result ? $result[0] : null;
    }
    
    /**
     * 获取用户资金变动记录
     * @param int $userId 用户ID
     * @param int $page 页码
     * @param int $limit 每页条数
     * @return array
     */
    public function getUserChanges(int $userId, int $page = 1, int $limit = 20): array
    {
        $where = ['userid' => $userId];
        $offset = ($page - 1) * $limit;
        
        $result = $this->getOrderByDateRange(
            $where,
            '*',
            "{$offset},{$limit}",
            'id DESC'
        );
        
        $total = $this->getCount($where);
        
        return [
            'list' => $result,
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
        ];
    }
    
    /**
     * 统计用户收入支出
     * @param int $userId 用户ID
     * @param string $startDate 开始日期
     * @param string $endDate 结束日期
     * @return array
     */
    public function getUserSummary(int $userId, string $startDate = '', string $endDate = ''): array
    {
        $where = ['userid' => $userId];
        
        if ($startDate) {
            $where['start_date'] = $startDate;
        }
        if ($endDate) {
            $where['end_date'] = $endDate;
        }
        
        $result = $this->getOrderByDateRange(
            $where,
            'lx, SUM(money) as total',
            0,
            '',
            'lx'
        );
        
        $summary = [
            'income' => 0,   // 收入
            'expense' => 0,  // 支出
        ];
        
        foreach ($result as $row) {
            if (in_array($row['lx'], [1, 2, 3])) {
                // 充值、佣金等收入
                $summary['income'] += ($row['total'] ?? 0);
            } elseif (in_array($row['lx'], [10, 11, 12])) {
                // 代付、提现等支出
                $summary['expense'] += ($row['total'] ?? 0);
            }
        }
        
        return $summary;
    }
}
