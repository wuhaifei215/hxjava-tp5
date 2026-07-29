<?php
// +----------------------------------------------------------------------
// | 资金变动模型
// +----------------------------------------------------------------------

namespace app\common\model;

class MoneychangeModel extends BaseModel
{
    protected $tableName = 'moneychange';
    
    public function __construct()
    {
        parent::__construct();
        
        $orderTableArr = \think\Db::query("SHOW TABLES LIKE '" . $this->tablePrefix . $this->tableName . "%'");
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
    
    protected function createTable()
    {
        $tableName = $this->getRealTableName(date('Ymd', time()));
        $isTable = \think\Db::query("SHOW TABLES LIKE '" . $tableName . "'");
        
        if (!$isTable) {
            $newId = 1;
            
            $creatSql = "CREATE TABLE `" . $tableName . "` (
                `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
                `userid` int(10) unsigned NOT NULL DEFAULT '0',
                `ymoney` decimal(15,4) unsigned NOT NULL DEFAULT '0.0000' COMMENT '原金额',
                `money` decimal(15,4) unsigned NOT NULL DEFAULT '0.0000' COMMENT '变动金额',
                `gmoney` decimal(15,4) unsigned NOT NULL DEFAULT '0.0000' COMMENT '变动后金额',
                `datetime` datetime NOT NULL,
                `tongdao` int(11) NOT NULL DEFAULT '0',
                `transid` varchar(100) NOT NULL DEFAULT '' COMMENT '交易流水号',
                `orderid` varchar(100) NOT NULL DEFAULT '' COMMENT '订单号',
                `lx` int(11) NOT NULL DEFAULT '0' COMMENT '类型',
                `contentstr` varchar(500) NOT NULL DEFAULT '' COMMENT '说明',
                `currency` varchar(10) NOT NULL DEFAULT 'PHP' COMMENT '货币',
                PRIMARY KEY (`id`),
                KEY `userid` (`userid`) USING BTREE,
                KEY `datetime` (`datetime`) USING BTREE,
                KEY `transid` (`transid`) USING BTREE
            ) ENGINE=InnoDB AUTO_INCREMENT=" . $newId . " DEFAULT CHARSET=utf8 ROW_FORMAT=DYNAMIC";
            
            \think\Db::execute($creatSql);
        }
    }
}
