<?php
// +----------------------------------------------------------------------
// | 基础模型类
// | 保留 TP 3.2 的分表逻辑
// +----------------------------------------------------------------------

namespace app\common\model;

use think\Model;
use think\Db;
use think\Config;

class BaseModel extends Model
{
    // 分表过期日期
    protected $expire_date;
    
    // 订单分表表名
    protected $orderTables = [];
    
    // 表前缀
    protected $tablePrefix = 'pay_';
    
    // 数据库表达式
    protected $exp = [
        'eq' => '=', 'neq' => '<>', 'gt' => '>', 'egt' => '>=', 'lt' => '<', 'elt' => '<=',
        'notlike' => 'NOT LIKE', 'like' => 'LIKE', 'in' => 'IN', 'notin' => 'NOT IN',
        'not in' => 'NOT IN', 'between' => 'BETWEEN', 'not between' => 'NOT BETWEEN', 'notbetween' => 'NOT BETWEEN'
    ];

    /**
     * 构造函数，加载环境变量
     */
    public function __construct()
    {
        parent::__construct();
        $this->loadEnv();
    }

    /**
     * 加载环境变量
     */
    protected function loadEnv()
    {
        $envFile = ROOT_PATH . '.env';
        if (file_exists($envFile)) {
            $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                if (strpos(trim($line), '#') === 0) continue;
                if (strpos($line, '=') !== false) {
                    list($key, $value) = explode('=', $line, 2);
                    $env[trim($key)] = trim($value);
                }
            }
            $this->expire_date = isset($env['EXPIRE_DATE']) ? $env['EXPIRE_DATE'] : 20251016;
        } else {
            $this->expire_date = Config::get('app.EXPIRE_DATE', 20251016);
        }
    }

    /**
     * 获取最后ID列表
     */
    public function getLastIds($returnAllArray = false)
    {
        $lastId_array = [];
        $lastAllArray = [];
        
        foreach ($this->orderTables as $k => $v) {
            $lastIds = Db::query("SELECT id FROM " . $v . ' ORDER BY id DESC LIMIT 1');
            $lastId_array[] = $lastIds[0]['id'] + 0;
            $lastAllArray[$k]['table'] = $v;
            $lastAllArray[$k]['id'] = $lastIds[0]['id'] + 0;
        }
        
        if (!$returnAllArray) {
            return $lastId_array;
        } else {
            return $lastAllArray;
        }
    }

    /**
     * 获取实际表名
     */
    public function getRealTableName($date)
    {
        if (date('Ymd', strtotime($date)) < $this->expire_date) {
            $date_md = '';
        } else {
            $date_md = date('md', strtotime($date));
        }
        return $this->tablePrefix . $this->tableName . $date_md;
    }

    /**
     * 设置实际表名
     */
    public function setRealTableName($date = [])
    {
        $date = isset($date['pay_applydate']) ? $date['pay_applydate'] : date('Ymd', time());
        $realTableName = $this->getRealTableName($date);
        $this->table($realTableName);
        return $this;
    }

    /**
     * 获取总数
     */
    public function getCount($options = [])
    {
        $field = 'count(id) as tp_count';
        $count_arr = $this->getOrderByDateRange($field, $options);
        $count = 0;
        foreach ($count_arr as $ck => $cv) {
            $count += $cv['tp_count'];
        }
        return $count;
    }

    /**
     * 获取总和
     */
    public function getSum($field = '', $options = [])
    {
        $field_arr = explode(',', $field);
        $field_str = '';
        foreach ($field_arr as $v) {
            $field_str .= 'SUM(`' . trim($v) . '`) ' . trim($v) . ',';
        }
        $field_str = rtrim($field_str, ',');
        
        $sum_arr = $this->getOrderByDateRange($field_str, $options);
        $sum = [];
        foreach ($sum_arr as $sk => $sv) {
            if ($sv) {
                foreach ($sv as $skk => $svv) {
                    $sum[$skk] = ($sum[$skk] ?? 0) + $svv;
                }
            }
        }
        return $sum;
    }

    /**
     * 按时间范围查询数据表
     */
    public function getOrderByDateRange($field = [], $options = [], $limit = '', $orderby = '', $groupby = '')
    {
        if (!$field) {
            $field = '*';
        }
        
        if ($orderby) {
            $orderby = ' ORDER BY ' . $orderby;
        }
        if ($groupby) {
            $groupby = ' GROUP BY ' . $groupby;
        }
        if ($limit) {
            $limit = ' LIMIT ' . $limit;
        }
        
        $where = '';
        $optionstr = $this->new_parseOptions($options);
        if ($optionstr) {
            $where .= " WHERE {$optionstr}";
        }
        
        $result = [];
        list($startdate, $enddate) = $this->new_parseDate($options);
        
        if ($startdate && $enddate) {
            $data_arr = $this->getDateRange($startdate, $enddate);
            $break = 0;
            $unionSql = '';
            
            foreach ($data_arr as $date) {
                $realTableName = $this->getRealTableName($date);
                
                if (in_array($realTableName, $this->orderTables) && intval($date) >= $this->expire_date) {
                    $unionSql .= "SELECT {$field} FROM `{$realTableName}`";
                    if ($where) {
                        $unionSql .= $where;
                    }
                    if ($groupby) {
                        $unionSql .= $groupby;
                    }
                    $unionSql .= " UNION All ";
                } elseif ($break == 0 && intval($date) < $this->expire_date) {
                    $unionSql .= "SELECT {$field} FROM `{$this->tablePrefix}{$this->tableName}`";
                    if ($where) {
                        $unionSql .= $where;
                    }
                    if ($groupby) {
                        $unionSql .= $groupby;
                    }
                    $unionSql .= " UNION All ";
                    $break = 1;
                }
                
                if ($break === 1 && intval($date) < $this->expire_date) {
                    break;
                }
            }
            
            $unionSql = rtrim($unionSql, 'UNION  All ');
            
            if ($unionSql != '') {
                if ($orderby) {
                    $unionSql .= $orderby;
                }
                if ($limit) {
                    $unionSql .= $limit;
                }
                $do_unionSql = 'SELECT * FROM (' . $unionSql . ') AS subquery';
                $result = Db::query($do_unionSql);
            }
        } else {
            $realTableName = $this->getRealTableName($startdate);
            if (in_array($realTableName, $this->orderTables)) {
                $unionSql = "SELECT {$field} FROM `{$realTableName}`";
                if ($where) {
                    $unionSql .= $where;
                }
                if ($groupby) {
                    $unionSql .= $groupby;
                }
                if ($orderby) {
                    $unionSql .= $orderby;
                }
                if ($limit) {
                    $unionSql .= $limit;
                }
                $result = Db::query($unionSql);
            }
        }
        
        return $result;
    }

    /**
     * 批量新增数据（按日期分表）
     */
    public function addAllByDate($data, $options = [])
    {
        $date = isset($data['pay_applydate']) ? $data['pay_applydate'] : date('Ymd', time());
        $tableName = $this->getRealTableName($date);
        $this->table($tableName);
        return $this->insertAll($data);
    }

    /**
     * 按日期更新数据
     */
    public function saveByDate($data, $options = [])
    {
        $date = isset($options['pay_applydate']) ? $options['pay_applydate'] : date('Ymd', time());
        $tableName = $this->getRealTableName($date);
        $options['where'] = $options;
        $options['table'] = $tableName;
        return $this->db()->update($data, $options);
    }

    /**
     * 解析日期范围
     */
    public function new_parseDate($options)
    {
        $startdate = $enddate = '';
        
        if (!isset($options['pay_applydate']) && !isset($options['pay_successdate'])) {
            $date = date('Y-m-d', time());
            return [$date, $date];
        }
        
        if (isset($options['pay_applydate'])) {
            if (is_array($options['pay_applydate'])) {
                $startdate = $options['pay_applydate'][1][0];
                $enddate = $options['pay_applydate'][1][1];
            } else {
                $date = $options['pay_applydate'] ? $options['pay_applydate'] : date('Y-m-d', time());
                $parts = explode('|', $date);
                $startdate = $parts[0];
                $enddate = $parts[1] ?? $parts[0];
            }
        } elseif (isset($options['pay_successdate'])) {
            if (is_array($options['pay_successdate'])) {
                $startdate = $options['pay_successdate'][1][0];
                $enddate = $options['pay_successdate'][1][1];
            } else {
                $date = $options['pay_successdate'] ? $options['pay_successdate'] : date('Y-m-d', time());
                $parts = explode('|', $date);
                $startdate = $parts[0];
                $enddate = $parts[1] ?? $parts[0];
            }
        }
        
        return [$startdate, $enddate];
    }

    /**
     * 解析查询条件
     */
    public function new_parseOptions($options)
    {
        if (is_array($options) && count($options) > 0) {
            foreach ($options as $key => $value) {
                $where[] = $this->parseWhereItem($key, $value);
            }
            $options = implode(" AND ", $where);
        }
        return $options;
    }

    /**
     * 解析字段
     */
    public function new_parseField($field)
    {
        if (is_array($field) && count($field) > 0) {
            $field = implode(",", $field);
        }
        return $field;
    }

    /**
     * 获取日期范围内的每一天
     */
    public function getDateRange($startdate, $enddate)
    {
        $stimestamp = is_numeric($startdate) ? $startdate : strtotime($startdate);
        $etimestamp = is_numeric($enddate) ? $enddate : strtotime($enddate);
        $days = floor(($etimestamp - $stimestamp) / 86400);
        
        $date = [];
        for ($i = $days; $i >= 0; $i--) {
            $date[] = date('Ymd', $stimestamp + (86400 * $i));
        }
        return $date;
    }

    /**
     * 解析Where条件
     */
    public function parseWhereItem($key, $val)
    {
        $whereStr = '';
        
        if (is_array($val)) {
            if (is_string($val[0])) {
                $exp = strtolower($val[0]);
                
                if (preg_match('/^(eq|neq|gt|egt|lt|elt)$/', $exp)) {
                    $whereStr .= $key . ' ' . $this->exp[$exp] . ' ' . $this->parseValue($val[1]);
                } elseif (preg_match('/^(notlike|like)$/', $exp)) {
                    if (is_array($val[1])) {
                        $likeLogic = isset($val[2]) ? strtoupper($val[2]) : 'OR';
                        if (in_array($likeLogic, ['AND', 'OR', 'XOR'])) {
                            $like = [];
                            foreach ($val[1] as $item) {
                                $like[] = $key . ' ' . $this->exp[$exp] . ' ' . $this->parseValue($item);
                            }
                            $whereStr .= '(' . implode(' ' . $likeLogic . ' ', $like) . ')';
                        }
                    } else {
                        $whereStr .= $key . ' ' . $this->exp[$exp] . ' ' . $this->parseValue($val[1]);
                    }
                } elseif ('exp' == $exp) {
                    $whereStr .= $key . ' ' . $val[1];
                } elseif (preg_match('/^(notin|not in|in)$/', $exp)) {
                    if (isset($val[2]) && 'exp' == $val[2]) {
                        $whereStr .= $key . ' ' . $this->exp[$exp] . ' ' . $val[1];
                    } else {
                        if (is_string($val[1])) {
                            $val[1] = explode(',', $val[1]);
                        }
                        $zone = implode(',', $this->parseValue($val[1]));
                        $whereStr .= $key . ' ' . $this->exp[$exp] . ' (' . $zone . ')';
                    }
                } elseif (preg_match('/^(notbetween|not between|between)$/', $exp)) {
                    $data = is_string($val[1]) ? explode(',', $val[1]) : $val[1];
                    $whereStr .= $key . ' ' . $this->exp[$exp] . ' ' . $this->parseValue($data[0]) . ' AND ' . $this->parseValue($data[1]);
                }
            } else {
                $count = count($val);
                $rule = isset($val[$count - 1]) ? (is_array($val[$count - 1]) ? strtoupper($val[$count - 1][0]) : strtoupper($val[$count - 1])) : '';
                
                if (in_array($rule, ['AND', 'OR', 'XOR'])) {
                    $count = $count - 1;
                } else {
                    $rule = 'AND';
                }
                
                for ($i = 0; $i < $count; $i++) {
                    $data = is_array($val[$i]) ? $val[$i][1] : $val[$i];
                    if ('exp' == strtolower($val[$i][0])) {
                        $whereStr .= $key . ' ' . $data . ' ' . $rule . ' ';
                    } else {
                        $whereStr .= $this->parseWhereItem($key, $val[$i]) . ' ' . $rule . ' ';
                    }
                }
                $whereStr = '( ' . substr($whereStr, 0, -4) . ' )';
            }
        } else {
            $whereStr .= $key . ' = ' . $this->parseValue($val);
        }
        
        return $whereStr;
    }

    /**
     * 解析值
     */
    public function parseValue($value)
    {
        if (is_string($value)) {
            $value = '\'' . addslashes($value) . '\'';
        } elseif (is_array($value)) {
            $value = array_map([$this, 'parseValue'], $value);
        } elseif (is_bool($value)) {
            $value = $value ? '1' : '0';
        } elseif (is_null($value)) {
            $value = 'null';
        }
        return $value;
    }
}
