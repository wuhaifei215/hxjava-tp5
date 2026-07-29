<?php
// +----------------------------------------------------------------------
// | 代付模型
// +----------------------------------------------------------------------

namespace app\common\model;

class WttklistModel extends BaseModel
{
    protected $name = 'Wttklist';
    protected $orderTables = [
        'pay_wttklist_202501',
        'pay_wttklist_202502',
        'pay_wttklist_202503',
        'pay_wttklist_202504',
        'pay_wttklist_202505',
        'pay_wttklist_202506',
        'pay_wttklist_202507',
        'pay_wttklist_202508',
        'pay_wttklist_202509',
        'pay_wttklist_202510',
        'pay_wttklist_202511',
        'pay_wttklist_202512',
    ];
    
    /**
     * 状态常量
     */
    const STATUS_PENDING = 0;    // 待处理
    const STATUS_SUBMIT = 1;     // 已提交
    const STATUS_SUCCESS = 2;    // 成功
    const STATUS_FAILED = 3;     // 失败
    const STATUS_REJECT = 4;    // 驳回
    const STATUS_CANCEL = 5;    // 已取消
    const STATUS_REJECT_FEE = 6; // 驳回退手续费
    
    /**
     * 根据ID查询
     */
    public function getById($id)
    {
        foreach ($this->orderTables as $table) {
            $result = $this->table($table)->where(['id' => $id])->find();
            if ($result) {
                return $result;
            }
        }
        return null;
    }
    
    /**
     * 获取提现统计
     */
    public function getStatistics($where = [])
    {
        $beginThismonth = mktime(0, 0, 0, date('m'), 1, date('Y'));
        $endThismonth = mktime(23, 59, 59, date('m'), date('t'), date('Y'));
        
        $where = array_merge($where, [
            'sqdatetime' => ['between', [date('Y-m-d 00:00:00', $beginThismonth), date('Y-m-d 23:59:59', $endThismonth)]],
            'status' => ['between', ['2', '3']],
        ]);
        
        $totalMoney = 0;
        $totalFee = 0;
        
        foreach ($this->orderTables as $table) {
            $result = $this->table($table)->field([
                'sum(`tkmoney`) tkmoney',
                'sum(`sxfmoney`) sxfmoney'
            ])->where($where)->find();
            
            $totalMoney += $result['tkmoney'] ?? 0;
            $totalFee += $result['sxfmoney'] ?? 0;
        }
        
        return [
            'total_money' => $totalMoney,
            'total_fee' => $totalFee,
        ];
    }
}
