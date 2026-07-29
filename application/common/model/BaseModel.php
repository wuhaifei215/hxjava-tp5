<?php
// +----------------------------------------------------------------------
// | 基础模型
// +----------------------------------------------------------------------

namespace app\common\model;

use think\Model;

class BaseModel extends Model
{
    protected $expire_date;
    protected $orderTables = []; // 订单分表表名
    
    /**
     * 构造函数
     */
    public function __construct()
    {
        parent::__construct();
        $this->expire_date = $this->loadEnv();
    }
    
    /**
     * 加载环境配置
     */
    protected function loadEnv()
    {
        $envFile = ROOT_PATH . '.env';
        if (file_exists($envFile)) {
            $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                if (strpos(trim($line), '#') === 0) {
                    continue;
                }
                if (strpos($line, '=') !== false) {
                    list($key, $value) = explode('=', $line, 2);
                    $env[trim($key)] = trim($value);
                }
            }
            return isset($env['EXPIRE_DATE']) ? $env['EXPIRE_DATE'] : 20251016;
        }
        return 20251016;
    }
    
    /**
     * 获取最后ID列表
     */
    public function getLastIds($returnAllArray = false)
    {
        $lastId_array = [];
        $lastAllArray = [];
        
        foreach ($this->orderTables as $k => $v) {
            $lastIds = $this->query("SELECT id FROM " . $v . " ORDER BY id DESC LIMIT 1");
            $lastId_array[] = $lastIds[0]['id'] + 0;
            $lastAllArray[$k]['table'] = $v;
            $lastAllArray[$k]['id'] = $lastIds[0]['id'] + 0;
        }
        
        if (!$returnAllArray) {
            return $lastId_array;
        }
        return $lastAllArray;
    }
    
    /**
     * 获取实际表名
     */
    public function getRealTableName($date = null)
    {
        if ($date === null) {
            $date = date('Y-m-d');
        }
        
        $timestamp = strtotime($date);
        $expireTimestamp = strtotime($this->expire_date);
        
        if ($timestamp > $expireTimestamp) {
            $month = date('Ym', $expireTimestamp);
        } else {
            $month = date('Ym');
        }
        
        $tableName = $this->tablePrefix . $this->name . '_' . $month;
        
        return $tableName;
    }
    
    /**
     * 获取所有分表
     */
    public function getTables()
    {
        return $this->orderTables;
    }
    
    /**
     * 根据日期范围查询
     */
    public function queryByDateRange($startDate, $endDate, $where = [], $fields = '*', $order = 'id desc', $page = 1, $pageSize = 20)
    {
        $result = [];
        $total = 0;
        
        $startMonth = date('Ym', strtotime($startDate));
        $endMonth = date('Ym', strtotime($endDate));
        
        foreach ($this->orderTables as $table) {
            $tableMonth = substr($table, -6);
            
            if ($tableMonth >= $startMonth && $tableMonth <= $endMonth) {
                $count = $this->table($table)->where($where)->count();
                $list = $this->table($table)->where($where)->field($fields)->order($order)->page($page, $pageSize)->select();
                
                $total += $count;
                $result = array_merge($result, $list);
            }
        }
        
        return ['total' => $total, 'list' => $result];
    }
    
    /**
     * 事务处理
     */
    public function transaction($callback)
    {
        $this->startTrans();
        try {
            $result = call_user_func($callback);
            $this->commit();
            return $result;
        } catch (\Exception $e) {
            $this->rollback();
            throw $e;
        }
    }
}
