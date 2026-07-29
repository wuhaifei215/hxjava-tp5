<?php
// +----------------------------------------------------------------------
// | 订单管理
// +----------------------------------------------------------------------

namespace app\admin\controller;

use think\Db;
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
        
        // 订单号
        $pay_orderid = input('pay_orderid', '');
        if ($pay_orderid) {
            $where['pay_orderid'] = ['like', "%{$pay_orderid}%"];
        }
        
        // 商户ID
        $userid = input('userid', 0, 'intval');
        if ($userid) {
            $where['pay_memberid'] = $userid;
        }
        
        // 订单状态
        $pay_status = input('pay_status', '');
        if ($pay_status !== '') {
            $where['pay_status'] = $pay_status;
        }
        
        // 时间范围
        $start_date = input('start_date', '');
        $end_date = input('end_date', '');
        if ($start_date && $end_date) {
            $where['pay_applydate'] = ['between', [strtotime($start_date), strtotime($end_date . ' 23:59:59')]];
        } elseif ($start_date) {
            $where['pay_applydate'] = ['egt', strtotime($start_date)];
        } elseif ($end_date) {
            $where['pay_applydate'] = ['elt', strtotime($end_date . ' 23:59:59')];
        }
        
        // 获取分表列表
        $tables = $this->orderModel->getTables();
        
        $list = [];
        $total = 0;
        
        foreach ($tables as $table) {
            $result = Db::name($table)
                ->where($where)
                ->order('id', 'desc')
                ->paginate(15, false, ['query' => request()->param()]);
            
            if ($result) {
                $list = array_merge($list, $result->items());
                $total += $result->total();
            }
        }
        
        $page = request()->param('page', 1);
        $pageSize = 15;
        
        // 手动分页
        $paginatedList = array_slice($list, ($page - 1) * $pageSize, $pageSize);
        
        $paginator = new \think\paginator\driver\Bootstrap([
            'total' => $total,
            'list_rows' => $pageSize,
            'current_page' => $page,
        ]);
        
        $this->assign('list', $paginatedList);
        $this->assign('page', $paginator->render());
        $this->assign('total', $total);
        
        return $this->fetch();
    }
    
    /**
     * 订单详情
     */
    public function detail()
    {
        $id = input('id', 0, 'intval');
        $table = input('table', '');
        
        if ($table) {
            $info = Db::name($table)->find($id);
        } else {
            $tables = $this->orderModel->getTables();
            foreach ($tables as $t) {
                $info = Db::name($t)->find($id);
                if ($info) {
                    break;
                }
            }
        }
        
        $this->assign('info', $info ?? []);
        return $this->fetch();
    }
    
    /**
     * 订单统计
     */
    public function statistics()
    {
        $start_date = input('start_date', date('Y-m-01'));
        $end_date = input('end_date', date('Y-m-d'));
        
        $where = [
            'pay_applydate' => ['between', [strtotime($start_date), strtotime($end_date . ' 23:59:59')]],
            'pay_status' => ['in', [1, 2]],
        ];
        
        $tables = $this->orderModel->getTables();
        
        $totalAmount = 0;
        $totalCount = 0;
        
        foreach ($tables as $table) {
            $result = Db::name($table)
                ->where($where)
                ->field([
                    'sum(pay_amount) as total_amount',
                    'count(id) as total_count',
                ])
                ->find();
            
            $totalAmount += $result['total_amount'] ?? 0;
            $totalCount += $result['total_count'] ?? 0;
        }
        
        $this->assign('total_amount', $totalAmount);
        $this->assign('total_count', $totalCount);
        $this->assign('start_date', $start_date);
        $this->assign('end_date', $end_date);
        
        return $this->fetch();
    }
    
    /**
     * 导出订单
     */
    public function export()
    {
        $where = [];
        
        $pay_orderid = input('pay_orderid', '');
        if ($pay_orderid) {
            $where['pay_orderid'] = ['like', "%{$pay_orderid}%"];
        }
        
        $userid = input('userid', 0, 'intval');
        if ($userid) {
            $where['pay_memberid'] = $userid;
        }
        
        $start_date = input('start_date', '');
        $end_date = input('end_date', '');
        if ($start_date && $end_date) {
            $where['pay_applydate'] = ['between', [strtotime($start_date), strtotime($end_date . ' 23:59:59')]];
        }
        
        $tables = $this->orderModel->getTables();
        
        $list = [];
        foreach ($tables as $table) {
            $result = Db::name($table)
                ->where($where)
                ->order('id', 'desc')
                ->limit(10000)
                ->select();
            
            if ($result) {
                $list = array_merge($list, $result);
            }
        }
        
        $title = ['订单号', '商户ID', '支付金额', '手续费', '订单状态', '创建时间'];
        
        $data = [];
        foreach ($list as $item) {
            $data[] = [
                $item['pay_orderid'] ?? '',
                $item['pay_memberid'] ?? '',
                $item['pay_amount'] ?? 0,
                $item['pay_poundage'] ?? 0,
                status($item['pay_status'] ?? 0),
                date('Y-m-d H:i:s', $item['pay_applydate'] ?? 0),
            ];
        }
        
        exportCsv($data, $title);
    }
}
