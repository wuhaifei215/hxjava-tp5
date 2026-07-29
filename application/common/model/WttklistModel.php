<?php
// +----------------------------------------------------------------------
// | 代付订单模型
// | 保留分表逻辑
// +----------------------------------------------------------------------

namespace app\common\model;

use think\Db;

class WttklistModel extends BaseModel
{
    protected $tableName = 'wttklist';
    
    /**
     * 构造函数
     */
    public function __construct()
    {
        parent::__construct();
        
        $orderTableArr = Db::query("SHOW TABLES LIKE '" . $this->tablePrefix . $this->tableName . "%'");
        $orderTableArray = [];
        
        foreach ($orderTableArr as $v) {
            foreach ($v as $vv) {
                $orderTableArray[] = $vv;
            }
        }
        
        krsort($orderTableArray);
        $this->orderTables = $orderTableArray;
        $this->createTable();
    }
    
    /**
     * 创建分表
     */
    protected function createTable()
    {
        $tableName = $this->getRealTableName(date('Ymd', time()));
        $isTable = Db::query("SHOW TABLES LIKE '" . $tableName . "'");
        
        if (!$isTable) {
            $lastIdArray = $this->getLastIds();
            array_push($this->orderTables, $tableName);
            
            $newId = !empty($lastIdArray) ? max($lastIdArray) + 1 : 1;
            
            $creatSql = "CREATE TABLE `" . $tableName . "` (
                `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
                `userid` int(11) NOT NULL,
                `orderid` varchar(100) NOT NULL DEFAULT '' COMMENT '订单id',
                `out_trade_no` varchar(30) NOT NULL DEFAULT '' COMMENT '下游订单号',
                `bankname` varchar(300) NOT NULL,
                `bankzhiname` varchar(300) DEFAULT NULL,
                `banknumber` varchar(300) NOT NULL,
                `bankfullname` varchar(300) NOT NULL,
                `tkmoney` decimal(15,4) NOT NULL DEFAULT '0.0000',
                `sxfmoney` decimal(15,4) unsigned NOT NULL DEFAULT '0.0000' COMMENT '手续费',
                `money` decimal(15,4) unsigned NOT NULL DEFAULT '0.0000' COMMENT '实际到账',
                `sqdatetime` datetime NOT NULL,
                `cldatetime` datetime DEFAULT NULL,
                `status` tinyint(1) NOT NULL DEFAULT '0' COMMENT '状态',
                `paytype` tinyint(1) unsigned NOT NULL DEFAULT '0' COMMENT '渠道类型',
                `memo` text COMMENT '备注',
                `additional` varchar(1000) NOT NULL DEFAULT '' COMMENT '额外参数',
                `code` varchar(64) NOT NULL DEFAULT '' COMMENT '控制器名称',
                `df_charge_type` tinyint(1) NOT NULL DEFAULT '0' COMMENT '手续费扣除方式',
                `bankcode` varchar(100) NOT NULL COMMENT '银行编码',
                `df_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '代付通道id',
                `df_name` varchar(64) NOT NULL DEFAULT '' COMMENT '代付名称',
                `channel_mch_id` varchar(50) NOT NULL DEFAULT '' COMMENT '通道商户号',
                `cost` decimal(10,2) unsigned NOT NULL DEFAULT '0.00' COMMENT '成本',
                `cost_rate` decimal(10,4) unsigned NOT NULL DEFAULT '0.0000' COMMENT '成本费率',
                `rate_type` tinyint(3) unsigned NOT NULL DEFAULT '0' COMMENT '费率类型',
                `extends` text COMMENT '扩展数据',
                `auto_submit_try` int(10) NOT NULL DEFAULT '0' COMMENT '自动提交次数',
                `last_submit_time` int(11) NOT NULL DEFAULT '0' COMMENT '最后提交时间',
                `df_lock` tinyint(1) NOT NULL DEFAULT '0' COMMENT '代付锁',
                `lock_time` int(11) NOT NULL DEFAULT '0' COMMENT '锁定时间',
                `auto_query_num` int(10) NOT NULL DEFAULT '0' COMMENT '自动查询次数',
                `billno` varchar(50) NOT NULL DEFAULT '' COMMENT '上游流水号',
                `notifyurl` varchar(255) DEFAULT '' COMMENT '回调地址',
                `notifycount` int(1) unsigned zerofill NOT NULL DEFAULT '0' COMMENT '回调次数',
                `last_notify_time` int(11) unsigned NOT NULL DEFAULT '0' COMMENT '上次回调时间',
                `last_reissue_time` int(11) DEFAULT '0',
                `num` tinyint(2) DEFAULT '0',
                `is_auto` tinyint(1) NOT NULL DEFAULT '0' COMMENT '是否自动提交',
                `type` varchar(20) DEFAULT NULL COMMENT '代付类型',
                `df_type` tinyint(1) DEFAULT '1' COMMENT '下发类型',
                `three_orderid` varchar(100) DEFAULT NULL COMMENT '三方订单号',
                `currency` varchar(10) NOT NULL COMMENT '货币',
                PRIMARY KEY (`id`),
                KEY `code` (`code`) USING BTREE,
                KEY `df_id` (`df_id`) USING BTREE,
                KEY `orderid` (`orderid`) USING BTREE,
                KEY `sqdatetime` (`sqdatetime`) USING BTREE,
                KEY `out_trade_no` (`out_trade_no`,`userid`) USING BTREE,
                KEY `status` (`status`) USING BTREE
            ) ENGINE=InnoDB AUTO_INCREMENT=" . $newId . " DEFAULT CHARSET=utf8 ROW_FORMAT=DYNAMIC";
            
            Db::execute($creatSql);
        }
    }
    
    /**
     * 获取所有分表
     */
    public function getTables($data = [])
    {
        if (!empty($data) && isset($data['sqdatetime'])) {
            list($startdate, $enddate) = $this->new_parseDate($data);
            $data_arr = $this->getDateRange($startdate, $enddate);
            
            $tables = [];
            foreach ($data_arr as $date) {
                $realTableName = $this->getRealTableName($date);
                if (in_array($realTableName, $this->orderTables)) {
                    $tables[] = $realTableName;
                }
            }
            return $tables;
        } else {
            return $this->orderTables;
        }
    }
    
    /**
     * 解析日期范围（覆盖父类方法）
     */
    public function new_parseDate($options)
    {
        $startdate = $enddate = '';
        
        if (!isset($options['sqdatetime']) && !isset($options['cldatetime'])) {
            $date = date('Y-m-d', time());
            return [$date, $date];
        }
        
        if (isset($options['sqdatetime'])) {
            if (is_array($options['sqdatetime'])) {
                $startdate = $options['sqdatetime'][1][0];
                $enddate = $options['sqdatetime'][1][1];
            } else {
                $date = $options['sqdatetime'] ?: date('Y-m-d', time());
                $parts = explode('|', $date);
                $startdate = $parts[0];
                $enddate = $parts[1] ?? $parts[0];
            }
        } elseif (isset($options['cldatetime'])) {
            if (is_array($options['cldatetime'])) {
                $startdate = $options['cldatetime'][1][0];
                $enddate = $options['cldatetime'][1][1];
            } else {
                $date = $options['cldatetime'] ?: date('Y-m-d', time());
                $parts = explode('|', $date);
                $startdate = $parts[0];
                $enddate = $parts[1] ?? $parts[0];
            }
        }
        
        return [$startdate, $enddate];
    }
}
