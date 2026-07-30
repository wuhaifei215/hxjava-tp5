<?php
// +----------------------------------------------------------------------
// | 后台订单管理控制器
// +----------------------------------------------------------------------

namespace app\admin\controller;

use think\facade\Db;
use think\facade\Session;
use think\facade\Log;
use app\common\model\Order as orderModel;
use app\common\service\PayService;

/**
 * 后台订单管理
 */
class Order extends Base
{
    protected $noAuthActions = ['lists', 'detail', 'export'];
    
    protected $orderModel;
    protected $payService;

    public function __construct()
    {
        parent::__construct();
        $this->orderModel = new orderModel();
        $this->payService = new PayService();
    }

    /**
     * 订单列表页
     */
    public function index()
    {
        // 获取支付类型
        $paytypes = Db::name('product')->where('status', 1)->select();
        $this->assign('paytypes', $paytypes);
        
        // 获取通道
        $channels = Db::name('channel')->where('status', 1)->select();
        $this->assign('channels', $channels);
        
        return $this->fetch();
    }

    /**
     * 订单列表数据
     */
    public function lists()
    {
        $page = input('page/d', 1);
        $limit = input('limit/d', 20);
        $offset = ($page - 1) * $limit;
        
        // 查询条件
        $where = [];
        
        // 日期范围
        $startDate = input('start_date/s', '');
        $endDate = input('end_date/s', '');
        
        if (empty($startDate)) {
            $startDate = date('Y-m-d');
        }
        if (empty($endDate)) {
            $endDate = date('Y-m-d');
        }
        
        // 订单号
        $orderId = input('orderid/s', '');
        if ($orderId) {
            $where['pay_orderid|out_trade_id'] = ['like', "%{$orderId}%"];
        }
        
        // 商户ID
        $memberId = input('memberid/d', 0);
        if ($memberId) {
            $where['pay_memberid'] = $memberId + 10000;
        }
        
        // 订单状态
        $status = input('status/s', '');
        if ($status !== '' && $status !== null) {
            $where['pay_status'] = $status;
        }
        
        // 支付类型
        $payType = input('pay_type/d', 0);
        if ($payType) {
            $where['pay_bankcode'] = $payType;
        }
        
        // 通道
        $channelId = input('channel_id/d', 0);
        if ($channelId) {
            $where['channel_id'] = $channelId;
        }
        
        // 币种
        $currency = input('currency/s', '');
        if ($currency) {
            $where['currency'] = $currency;
        }
        
        // 查询
        $list = $this->orderModel->getOrderByDateRange(
            array_merge($where, ['start_date' => $startDate, 'end_date' => $endDate]),
            '*',
            "{$offset},{$limit}",
            'id DESC'
        );
        
        // 格式化数据
        foreach ($list as &$item) {
            $item['pay_status_text'] = $this->getStatusText($item['pay_status']);
            $item['pay_applydate'] = $item['pay_applydate'] ? date('Y-m-d H:i:s', $item['pay_applydate']) : '';
            $item['pay_successdate'] = $item['pay_successdate'] ? date('Y-m-d H:i:s', $item['pay_successdate']) : '';
            $item['memberid'] = $item['pay_memberid'] - 10000;
            $item['amount'] = $item['pay_amount'];
            $item['actual_amount'] = $item['pay_actualamount'];
            $item['fee'] = $item['pay_poundage'];
        }
        
        // 统计
        $stats = $this->orderModel->getOrderByDateRange(
            array_merge($where, ['start_date' => $startDate, 'end_date' => $endDate]),
            'COUNT(*) as total, SUM(pay_amount) as amount, SUM(pay_actualamount) as actual_amount',
            0, '', ''
        );
        
        $total = 0;
        $totalAmount = 0;
        $totalActual = 0;
        
        foreach ($stats as $stat) {
            $total += $stat['total'] ?? 0;
            $totalAmount += $stat['amount'] ?? 0;
            $totalActual += $stat['actual_amount'] ?? 0;
        }
        
        return json([
            'code' => 0,
            'msg' => '',
            'count' => $total,
            'data' => $list,
            'statistics' => [
                'total' => $total,
                'amount' => $totalAmount,
                'actual_amount' => $totalActual,
            ],
        ]);
    }

    /**
     * 订单详情
     */
    public function detail()
    {
        $orderId = input('orderid/s', '');
        
        if (!$orderId) {
            return $this->error('订单号不能为空');
        }
        
        $order = $this->orderModel->findByOrderId($orderId);
        
        if (!$order) {
            return $this->error('订单不存在');
        }
        
        // 获取商户信息
        $memberId = $order['pay_memberid'] - 10000;
        $member = Db::name('member')->where('id', $memberId)->find();
        
        // 获取通道信息
        $channel = Db::name('channel')->where('id', $order['channel_id'])->find();
        
        // 获取产品信息
        $product = Db::name('product')->where('id', $order['pay_bankcode'])->find();
        
        $this->assign('order', $order);
        $this->assign('member', $member);
        $this->assign('channel', $channel);
        $this->assign('product', $product);
        
        return $this->fetch();
    }

    /**
     * 导出订单
     */
    public function export()
    {
        $startDate = input('start_date/s', date('Y-m-d'));
        $endDate = input('end_date/s', date('Y-m-d'));
        
        // 查询条件
        $where = [];
        
        $orderId = input('orderid/s', '');
        if ($orderId) {
            $where['pay_orderid|out_trade_id'] = ['like', "%{$orderId}%"];
        }
        
        $memberId = input('memberid/d', 0);
        if ($memberId) {
            $where['pay_memberid'] = $memberId + 10000;
        }
        
        $status = input('status/s', '');
        if ($status !== '' && $status !== null) {
            $where['pay_status'] = $status;
        }
        
        $payType = input('pay_type/d', 0);
        if ($payType) {
            $where['pay_bankcode'] = $payType;
        }
        
        $currency = input('currency/s', '');
        if ($currency) {
            $where['currency'] = $currency;
        }
        
        // 查询数据
        $list = $this->orderModel->getOrderByDateRange(
            array_merge($where, ['start_date' => $startDate, 'end_date' => $endDate]),
            '*',
            50000, // 最多导出5万条
            'id DESC'
        );
        
        // 构建CSV数据
        $title = [
            '订单号', '商户号', '金额', '实际金额', '手续费',
            '通道', '支付类型', '状态', '申请时间', '成功时间', '币种'
        ];
        
        $data = [];
        foreach ($list as $item) {
            $data[] = [
                $item['pay_orderid'],
                $item['pay_memberid'] - 10000,
                $item['pay_amount'],
                $item['pay_actualamount'],
                $item['pay_poundage'],
                $item['pay_zh_tongdao'] ?? '',
                $item['pay_bankname'] ?? '',
                $this->getStatusText($item['pay_status']),
                $item['pay_applydate'] ? date('Y-m-d H:i:s', $item['pay_applydate']) : '',
                $item['pay_successdate'] ? date('Y-m-d H:i:s', $item['pay_successdate']) : '',
                $item['currency'] ?? 'PHP',
            ];
        }
        
        // 导出CSV
        $fileName = '订单_' . date('YmdHis') . '.csv';
        
        header('Content-Type: application/vnd.ms-excel;charset=utf-8');
        header('Content-Disposition: attachment;filename="' . $fileName . '"');
        header('Cache-Control: max-age=0');
        
        $fp = fopen('php://output', 'a');
        
        // BOM for Excel UTF-8
        fwrite($fp, "\xEF\xBB\xBF");
        
        // 标题行
        fputcsv($fp, $title);
        
        // 数据行
        foreach ($data as $row) {
            fputcsv($fp, $row);
        }
        
        fclose($fp);
    }

    /**
     * 获取订单状态文本
     */
    protected function getStatusText($status): string
    {
        $statusMap = [
            0 => '未处理',
            1 => '成功(未返回)',
            2 => '成功(已返回)',
            3 => '失败',
        ];
        
        return $statusMap[$status] ?? '未知';
    }
}
