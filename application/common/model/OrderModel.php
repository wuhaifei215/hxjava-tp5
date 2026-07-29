<?php
// +----------------------------------------------------------------------
// | 订单模型
// | 保留分表逻辑
// +----------------------------------------------------------------------

namespace app\common\model;

use think\Db;

class OrderModel extends BaseModel
{
    protected $tableName = 'order';
    
    /**
     * 构造函数，初始化分表
     */
    public function __construct()
    {
        parent::__construct();
        
        // 获取所有订单分表表名
        $orderTableArr = Db::query("SHOW TABLES LIKE '" . $this->tablePrefix . $this->tableName . "%'");
        $orderTableArray = [];
        
        foreach ($orderTableArr as $v) {
            foreach ($v as $vv) {
                $orderTableArray[] = $vv;
            }
        }
        
        krsort($orderTableArray);
        $this->orderTables = $orderTableArray;
        
        // 创建当天的分表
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
            
            if ($lastIdArray) {
                $maxValue = max($lastIdArray);
                $newId = $maxValue + 1;
            } else {
                $newId = 1;
            }
            
            $creatSql = "CREATE TABLE `" . $tableName . "` (
                `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
                `pay_memberid` int(10) NOT NULL COMMENT '商户编号',
                `pay_orderid` varchar(40) NOT NULL COMMENT '系统订单号',
                `pay_amount` decimal(15,4) unsigned NOT NULL DEFAULT '0.0000',
                `pay_poundage` decimal(15,4) unsigned NOT NULL DEFAULT '0.0000',
                `pay_actualamount` decimal(15,4) unsigned NOT NULL DEFAULT '0.0000',
                `pay_applydate` int(11) unsigned NOT NULL DEFAULT '0' COMMENT '订单创建日期',
                `pay_successdate` int(11) unsigned NOT NULL DEFAULT '0' COMMENT '订单支付成功时间',
                `pay_bankcode` varchar(100) DEFAULT NULL COMMENT '银行编码',
                `pay_bankname` varchar(300) DEFAULT NULL,
                `pay_notifyurl` varchar(500) NOT NULL COMMENT '商家异步通知地址',
                `pay_callbackurl` varchar(500) NOT NULL COMMENT '商家页面通知地址',
                `pay_status` tinyint(1) unsigned NOT NULL DEFAULT '0' COMMENT '订单状态: 0 未支付 1 已支付未返回 2 已支付已返回',
                `pay_productname` varchar(300) DEFAULT NULL COMMENT '商品名称',
                `pay_tongdao` varchar(50) DEFAULT NULL,
                `pay_zh_tongdao` varchar(50) DEFAULT NULL,
                `pay_tjurl` varchar(1000) DEFAULT NULL,
                `pay_sxf_type` tinyint(3) unsigned NOT NULL DEFAULT '0' COMMENT '手续费类型',
                `out_trade_id` varchar(50) NOT NULL COMMENT '商户订单号',
                `billno` varchar(50) DEFAULT NULL COMMENT '上游交易流水号',
                `paytype` tinyint(1) unsigned NOT NULL DEFAULT '0' COMMENT '渠道类型',
                `num` tinyint(1) unsigned NOT NULL DEFAULT '0' COMMENT '已补发次数',
                `memberid` varchar(100) DEFAULT NULL COMMENT '支付渠道商家号',
                `key` varchar(500) DEFAULT NULL COMMENT '支付渠道密钥',
                `account` varchar(100) DEFAULT NULL COMMENT '渠道账号',
                `isdel` tinyint(1) unsigned NOT NULL DEFAULT '0' COMMENT '伪删除',
                `ddlx` int(11) DEFAULT '0',
                `attach` text CHARACTER SET utf8mb4 COMMENT '商家附加字段',
                `pay_channel_account` varchar(255) DEFAULT NULL COMMENT '通道账户',
                `qrurl` varchar(200) DEFAULT NULL COMMENT '二维码',
                `cost_type` tinyint(3) unsigned NOT NULL DEFAULT '0' COMMENT '成本类型',
                `cost` decimal(15,4) unsigned NOT NULL DEFAULT '0.0000' COMMENT '成本',
                `cost_rate` decimal(10,4) unsigned NOT NULL DEFAULT '0.0000' COMMENT '成本费率',
                `account_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '子账号id',
                `channel_id` int(10) unsigned NOT NULL DEFAULT '0' COMMENT '渠道id',
                `t` tinyint(2) NOT NULL DEFAULT '1' COMMENT '结算周期',
                `last_reissue_time` int(11) NOT NULL DEFAULT '11' COMMENT '最后补发时间',
                `lock_status` tinyint(1) DEFAULT '0' COMMENT '冻结状态',
                `three_orderid` varchar(40) DEFAULT NULL COMMENT '三方订单号',
                `currency` varchar(30) NOT NULL COMMENT '货币',
                PRIMARY KEY (`id`),
                UNIQUE KEY `IND_ORD` (`pay_orderid`) USING BTREE,
                KEY `account_id` (`account_id`) USING BTREE,
                KEY `channel_id` (`channel_id`) USING BTREE,
                KEY `pay_memberid` (`pay_memberid`,`out_trade_id`) USING BTREE,
                KEY `pay_status` (`pay_status`) USING BTREE
            ) ENGINE=InnoDB AUTO_INCREMENT=" . $newId . " DEFAULT CHARSET=utf8 ROW_FORMAT=DYNAMIC";
            
            Db::execute($creatSql);
        }
    }
    
    /**
     * 获取所有分表
     */
    public function getTables($data = [])
    {
        if (!empty($data) && isset($data['pay_applydate'])) {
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
}
