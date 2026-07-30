<?php
// +----------------------------------------------------------------------
// | 分表模型基类
// | 兼容TP3的分表逻辑，按日期自动分表
// +----------------------------------------------------------------------

namespace app\common\model;

use think\Model;
use think\Db;
use think\facade\Cache;
use think\facade\Env;

/**
 * 分表模型基类
 * 支持按日期分表查询，保持与TP3一致的API风格
 */
class ShardingModel extends Model
{
    // 表前缀
    protected $tablePrefix = 'pay_';
    
    // 表名（不含前缀）
    protected $tableName = '';
    
    // 分表过期日期（此日期之前使用不带后缀的表）
    protected $expireDate = 20251016;
    
    // 缓存key前缀
    protected $tableCacheKey = 'sharding_tables_';
    
    // 缓存有效期（秒）
    protected $tableCacheExpire = 86400;
    
    // 是否自动维护时间戳
    public $autoWriteTimestamp = false;
    
    // 是否自动添加创建时间
    public $createTime = false;
    
    // 是否自动添加更新时间
    public $updateTime = false;

    /**
     * 构造函数
     */
    public function __construct($data = [])
    {
        parent::__construct($data);
        
        // 从环境变量读取分表过期日期
        $this->expireDate = Env::get('EXPIRE_DATE', 20251016);
    }
    
    /**
     * 获取分表列表（带缓存）
     * @return array
     */
    public function getShardTables(): array
    {
        $cacheKey = $this->tableCacheKey . $this->tableName;
        
        try {
            $tables = Cache::get($cacheKey);
        } catch (\Exception $e) {
            $tables = null;
        }
        
        if (empty($tables)) {
            $tables = $this->queryShowTables();
            
            try {
                Cache::set($cacheKey, $tables, $this->tableCacheExpire);
            } catch (\Exception $e) {
                // 缓存失败不影响业务
            }
        }
        
        return $tables ?: [];
    }
    
    /**
     * 查询所有分表
     * @return array
     */
    protected function queryShowTables(): array
    {
        $sql = "SHOW TABLES LIKE '{$this->tablePrefix}{$this->tableName}%'";
        
        try {
            $result = Db::query($sql);
            
            $tables = [];
            if ($result) {
                foreach ($result as $item) {
                    $tables[] = array_values($item)[0];
                }
            }
            
            // 按表名倒序排列（最新的表在前）
            krsort($tables);
            
            return $tables;
        } catch (\Exception $e) {
            return [];
        }
    }
    
    /**
     * 根据日期获取实际表名
     * @param string|int $date 日期（YYYY-MM-DD 或 YYYYMMDD 或时间戳）
     * @return string
     */
    public function getRealTableName($date): string
    {
        // 解析日期
        if (is_numeric($date)) {
            $dateTs = $date;
        } else {
            $dateTs = is_numeric($date) ? $date : strtotime($date);
        }
        
        $dateStr = date('Ymd', $dateTs);
        
        // 判断是否在过期日期之前
        if ($dateStr < $this->expireDate) {
            $dateMd = '';
        } else {
            $dateMd = date('md', $dateTs);
        }
        
        return $this->tablePrefix . $this->tableName . $dateMd;
    }
    
    /**
     * 获取当前日期的表名
     * @return string
     */
    public function getCurrentTableName(): string
    {
        return $this->getRealTableName(time());
    }
    
    /**
     * 按时间范围查询（UNION ALL）
     * @param array $where 查询条件
     * @param string $field 查询字段
     * @param int $limit 限制条数
     * @param string $order 排序
     * @param string $group 分组
     * @return array
     */
    public function getOrderByDateRange(array $where = [], string $field = '*', 
        int $limit = 0, string $order = '', string $group = ''): array
    {
        $startDate = $where['start_date'] ?? $where['pay_applydate'] ?? date('Y-m-d');
        $endDate = $where['end_date'] ?? $startDate;
        
        // 解析日期范围
        list($startDate, $endDate) = $this->parseDateRange($startDate, $endDate);
        
        // 获取日期范围内的每一天
        $dates = $this->getDateRange($startDate, $endDate);
        
        // 构建查询
        $unionSqls = [];
        $breakExecuted = false;
        
        foreach ($dates as $date) {
            $tableName = $this->getRealTableName($date);
            $tables = $this->getShardTables();
            
            // 检查表是否存在
            if (in_array($tableName, $tables)) {
                $whereStr = $this->buildWhereStr($where);
                $unionSqls[] = "SELECT {$field} FROM `{$tableName}`{$whereStr}";
            } elseif ($breakExecuted === false) {
                // 过期日期之前的表，使用不带后缀的表
                $oldTableName = $this->tablePrefix . $this->tableName;
                if (in_array($oldTableName, $tables)) {
                    $whereStr = $this->buildWhereStr($where);
                    $unionSqls[] = "SELECT {$field} FROM `{$oldTableName}`{$whereStr}";
                }
                $breakExecuted = true;
            }
        }
        
        if (empty($unionSqls)) {
            return [];
        }
        
        // 构建最终SQL
        $sql = implode(' UNION ALL ', $unionSqls);
        
        // 如果有分组，包装一层
        if ($group) {
            $sql = "SELECT * FROM ({$sql}) AS t";
            if ($order) {
                $sql .= " GROUP BY {$group} ORDER BY {$order}";
            }
        } elseif ($order) {
            $sql = "SELECT * FROM ({$sql}) AS t ORDER BY {$order}";
        } else {
            $sql = "SELECT * FROM ({$sql}) AS t";
        }
        
        if ($limit > 0) {
            $sql .= " LIMIT {$limit}";
        }
        
        try {
            return Db::query($sql) ?: [];
        } catch (\Exception $e) {
            // 记录错误但不抛出
            trace('分表查询失败: ' . $e->getMessage(), 'error');
            return [];
        }
    }
    
    /**
     * 解析日期范围
     */
    protected function parseDateRange($start, $end): array
    {
        // 处理数组格式 ['', ['2024-01-01', '2024-01-31']]
        if (is_array($start)) {
            $start = $start[1][0] ?? date('Y-m-d');
            $end = $start;
        }
        
        // 处理管道分隔的字符串 '2024-01-01|2024-01-31'
        if (is_string($start) && strpos($start, '|') !== false) {
            $parts = explode('|', $start);
            $start = $parts[0] ?: date('Y-m-d');
            $end = $parts[1] ?: $start;
        }
        
        $start = $start ?: date('Y-m-d');
        $end = $end ?: $start;
        
        return [$start, $end];
    }
    
    /**
     * 获取日期范围内的每一天
     * @param string $start 开始日期
     * @param string $end 结束日期
     * @return array
     */
    public function getDateRange(string $start, string $end): array
    {
        $startTs = is_numeric($start) ? $start : strtotime($start);
        $endTs = is_numeric($end) ? $end : strtotime($end);
        
        // 确保开始日期早于结束日期
        if ($startTs > $endTs) {
            list($startTs, $endTs) = [$endTs, $startTs];
        }
        
        $days = floor(($endTs - $startTs) / 86400);
        
        $dates = [];
        for ($i = $days; $i >= 0; $i--) {
            $dates[] = date('Ymd', $startTs + (86400 * $i));
        }
        
        return $dates;
    }
    
    /**
     * 构建WHERE条件字符串
     * @param array $where
     * @return string
     */
    protected function buildWhereStr(array $where): string
    {
        // 移除日期范围条件（已在表分区中处理）
        unset($where['start_date'], $where['end_date'], $where['pay_applydate']);
        
        if (empty($where)) {
            return '';
        }
        
        $conditions = [];
        
        foreach ($where as $key => $val) {
            if (is_array($val)) {
                // 处理操作符
                $op = strtolower($val[0] ?? '=');
                
                switch ($op) {
                    case 'in':
                    case 'notin':
                        $valStr = is_array($val[1] ?? null) 
                            ? implode(',', array_map([$this, 'escape'], $val[1]))
                            : $val[1];
                        $conditions[] = "`{$key}` " . strtoupper($op) . " ({$valStr})";
                        break;
                    case 'between':
                        $valStr = ($val[1] ?? '0') . ' AND ' . ($val[2] ?? '0');
                        $conditions[] = "`{$key}` BETWEEN " . $this->escape($val[1]) . ' AND ' . $this->escape($val[2]);
                        break;
                    case 'like':
                        $conditions[] = "`{$key}` LIKE " . $this->escape('%' . ($val[1] ?? '') . '%');
                        break;
                    case 'exp':
                        $conditions[] = "`{$key}` " . ($val[1] ?? '');
                        break;
                    default:
                        $conditions[] = "`{$key}` {$op} " . $this->escape($val[1] ?? '');
                }
            } else {
                $conditions[] = "`{$key}` = " . $this->escape($val);
            }
        }
        
        return $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
    }
    
    /**
     * 转义值
     */
    protected function escape($value): string
    {
        if (is_null($value)) {
            return 'NULL';
        }
        if (is_numeric($value)) {
            return $value;
        }
        return "'" . addslashes((string)$value) . "'";
    }
    
    /**
     * 获取总数
     * @param array $options 查询条件
     * @return int
     */
    public function getCount(array $options = []): int
    {
        $result = $this->getOrderByDateRange($options, 'COUNT(*) as tp_count');
        
        $count = 0;
        foreach ($result as $row) {
            $count += ($row['tp_count'] ?? 0);
        }
        
        return $count;
    }
    
    /**
     * 获取总和
     * @param string $field 字段名（逗号分隔多字段）
     * @param array $options 查询条件
     * @return array
     */
    public function getSum(string $field, array $options = []): array
    {
        $sum = [];
        $fields = explode(',', $field);
        
        foreach ($fields as $f) {
            $f = trim($f);
            if ($f) {
                $sum[$f] = 0;
            }
        }
        
        $result = $this->getOrderByDateRange($options, $field);
        
        foreach ($result as $row) {
            foreach ($sum as $k => $v) {
                $sum[$k] += ($row[$k] ?? 0);
            }
        }
        
        return $sum;
    }
    
    /**
     * 插入数据（按日期分表）
     * @param array $data 数据
     * @return int|string
     */
    public function addByDate(array $data)
    {
        $date = $data['pay_applydate'] ?? $data['pay_successdate'] ?? time();
        $tableName = $this->getRealTableName($date);
        
        return Db::table($tableName)->insertGetId($data);
    }
    
    /**
     * 批量插入数据
     * @param array $dataList 数据列表
     * @param array $options 条件
     * @return int
     */
    public function addAllByDate(array $dataList, array $options = [])
    {
        if (empty($dataList)) {
            return 0;
        }
        
        $data = $dataList[0];
        $date = $data['pay_applydate'] ?? $data['pay_successdate'] ?? time();
        $tableName = $this->getRealTableName($date);
        
        return Db::table($tableName)->insertAll($dataList);
    }
    
    /**
     * 更新数据
     * @param array $data 数据
     * @param array $options 条件
     * @return int
     */
    public function saveByDate(array $data, array $options = [])
    {
        $date = $options['pay_applydate'] ?? time();
        $tableName = $this->getRealTableName($date);
        
        return Db::table($tableName)->where($options)->update($data);
    }
    
    /**
     * 刷新分表缓存
     */
    public function refreshTableCache(): bool
    {
        $cacheKey = $this->tableCacheKey . $this->tableName;
        
        try {
            Cache::rm($cacheKey);
            $tables = $this->queryShowTables();
            Cache::set($cacheKey, $tables, $this->tableCacheExpire);
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }
    
    /**
     * 设置实际表名
     * @param string|array $date 日期
     * @return $this
     */
    public function setRealTableName($date = null)
    {
        $date = $date ?? time();
        $tableName = $this->getRealTableName($date);
        $this->name($tableName);
        
        return $this;
    }
}
