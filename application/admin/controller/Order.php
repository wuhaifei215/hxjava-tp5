<?php
// +----------------------------------------------------------------------
// | 订单管理
// +----------------------------------------------------------------------

namespace app\admin\controller;

use think\Db;
use think\Page;
use app\common\model\OrderModel;

class Order extends Base
{
    protected $orderModel;
    
    public function __construct()
    {
        parent::__construct();
        $this->orderModel = new OrderModel();
    }
    
    /**
     * 订单列表
     */
    public function index()
    {
        $where = [];
        
        $currency = input('currency', 'PHP', 'trim');
        $where['currency'] = $currency;
        
        $memberid = input('memberid', 0, 'intval');
        if ($memberid) {
            $where['pay_memberid'] = $memberid;
        }
        
        $out_trade_id = input('out_trade_id', '', 'trim');
        if ($out_trade_id) {
            $where['out_trade_id'] = $out_trade_id;
        }
        
        $orderid = input('orderid', '', 'trim');
        if ($orderid) {
            $where['pay_orderid'] = ['like', "%{$orderid}%"];
        }
        
        $status = input('status', '');
        if ($status !== '') {
            if ($status == '1or2') {
                $where['pay_status'] = ['between', [1, 2]];
            } else {
                $where['pay_status'] = $status;
            }
        }
        
        $createtime = input('createtime', '');
        if ($createtime) {
            list($cstime, $cetime) = explode('|', $createtime);
            $where['pay_applydate'] = ['between', [strtotime($cstime), strtotime($cetime ?: date('Y-m-d H:i:s'))]];
            $where['lock_status'] = ['neq', 1];
        } else {
            // 默认显示今日订单
            $todayBegin = strtotime(date('Y-m-d') . ' 00:00:00');
            $todayEnd = strtotime(date('Y-m-d') . ' 23:59:59');
            $where['pay_applydate'] = ['between', [$todayBegin, $todayEnd]];
        }
        
        $count = $this->orderModel->where($where)->count();
        $page = new Page($count, 50);
        
        $list = $this->orderModel
            ->where($where)
            ->limit($page->firstRow . ',' . $page->listRows)
            ->order('pay_applydate desc')
            ->select();
        
        // 获取统计
        $todayBegin = strtotime(date('Y-m-d') . ' 00:00:00');
        $todayEnd = strtotime(date('Y-m-d') . ' 23:59:59');
        
        $statistics = $this->getStatistics($todayBegin, $todayEnd, $memberid, $currency);
        
        $this->assign('list', $list);
        $this->assign('page', $page->show());
        $this->assign('statistics', $statistics);
        $this->assign('title', '订单管理');
        
        return $this->fetch();
    }
    
    /**
     * 获取统计
     */
    protected function getStatistics($begin, $end, $memberid = 0, $currency = 'PHP')
    {
        $where = [
            'pay_applydate' => ['between', [$begin, $end]],
            'pay_status' => ['in', [1, 2]],
            'lock_status' => ['neq', 1],
            'currency' => $currency,
        ];
        
        if ($memberid) {
            $where['pay_memberid'] = $memberid;
        }
        
        $data = $this->orderModel
            ->where($where)
            ->field('SUM(pay_amount) as total_amount, COUNT(id) as total_count, SUM(pay_poundage) as total_poundage')
            ->find();
        
        return [
            'amount' => $data['total_amount'] ?? 0,
            'count' => $data['total_count'] ?? 0,
            'poundage' => $data['total_poundage'] ?? 0,
        ];
    }
    
    /**
     * 订单详情
     */
    public function show()
    {
        $id = input('id', 0, 'intval');
        
        $info = $this->orderModel->find($id);
        
        if (!$info) {
            $this->error('订单不存在');
        }
        
        $this->assign('info', $info);
        return $this->fetch();
    }
    
    /**
     * 导出订单
     */
    public function export()
    {
        $where = [];
        
        $currency = input('currency', 'PHP', 'trim');
        $where['currency'] = $currency;
        
        $memberid = input('memberid', 0, 'intval');
        if ($memberid) {
            $where['pay_memberid'] = $memberid;
        }
        
        $status = input('status', '');
        if ($status !== '') {
            $where['pay_status'] = $status;
        }
        
        $createtime = input('createtime', '');
        if ($createtime) {
            list($cstime, $cetime) = explode('|', $createtime);
            $where['pay_applydate'] = ['between', [strtotime($cstime), strtotime($cetime ?: date('Y-m-d H:i:s'))]];
        }
        
        $list = $this->orderModel
            ->where($where)
            ->limit(10000)
            ->order('pay_applydate desc')
            ->select();
        
        $title = ['订单号', '商户ID', '金额', '手续费', '状态', '时间'];
        $data = [];
        
        foreach ($list as $item) {
            $data[] = [
                $item['pay_orderid'],
                $item['pay_memberid'],
                $item['pay_amount'],
                $item['pay_poundage'],
                status($item['pay_status']),
                date('Y-m-d H:i:s', $item['pay_applydate']),
            ];
        }
        
        exportCsv($data, $title);
    }
}
