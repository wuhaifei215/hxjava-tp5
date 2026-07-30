<?php
// +----------------------------------------------------------------------
// | 后台代付管理控制器
// +----------------------------------------------------------------------

namespace app\admin\controller;

use think\facade\Db;
use think\facade\Log;
use app\common\model\Wttklist;
use app\common\service\RedisService;

/**
 * 后台代付管理
 */
class Payment extends Base
{
    protected $noAuthActions = ['lists', 'detail', 'export'];
    
    protected $wttkModel;
    protected $redis;

    public function __construct()
    {
        parent::__construct();
        $this->wttkModel = new Wttklist();
        $this->redis = RedisService::getInstance();
    }

    /**
     * 代付列表页
     */
    public function index()
    {
        return $this->fetch();
    }

    /**
     * 代付列表数据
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
            $where['orderid|out_trade_no'] = ['like', "%{$orderId}%"];
        }
        
        // 商户ID
        $memberId = input('memberid/d', 0);
        if ($memberId) {
            $where['userid'] = $memberId;
        }
        
        // 代付状态
        $status = input('status/d', -1);
        if ($status >= 0) {
            $where['status'] = $status;
        }
        
        // 币种
        $currency = input('currency/s', '');
        if ($currency) {
            $where['currency'] = $currency;
        }
        
        // 查询
        $list = $this->wttkModel->getOrderByDateRange(
            array_merge($where, ['start_date' => $startDate, 'end_date' => $endDate]),
            '*',
            "{$offset},{$limit}",
            'id DESC'
        );
        
        // 格式化数据
        foreach ($list as &$item) {
            $item['status_text'] = $this->getStatusText($item['status']);
            $item['datetime'] = $item['datetime'] ? date('Y-m-d H:i:s', $item['datetime']) : '';
            $item['cldatetime'] = $item['cldatetime'] ? date('Y-m-d H:i:s', strtotime($item['cldatetime'])) : '';
            $item['amount'] = $item['money'];
            $item['fee'] = $item['sxfmoney'] ?? 0;
            $item['memberid'] = $item['userid'] + 10000;
            
            // 获取商户名称
            $member = Db::name('member')->where('id', $item['userid'])->find();
            $item['username'] = $member['username'] ?? '';
        }
        
        // 统计
        $stats = $this->wttkModel->getOrderByDateRange(
            array_merge($where, ['start_date' => $startDate, 'end_date' => $endDate]),
            'COUNT(*) as total, SUM(tkmoney) as amount, SUM(sxfmoney) as fee',
            0, '', ''
        );
        
        $total = 0;
        $totalAmount = 0;
        $totalFee = 0;
        
        foreach ($stats as $stat) {
            $total += $stat['total'] ?? 0;
            $totalAmount += $stat['amount'] ?? 0;
            $totalFee += $stat['fee'] ?? 0;
        }
        
        return json([
            'code' => 0,
            'msg' => '',
            'count' => $total,
            'data' => $list,
            'statistics' => [
                'total' => $total,
                'amount' => $totalAmount,
                'fee' => $totalFee,
            ],
        ]);
    }

    /**
     * 代付详情
     */
    public function detail()
    {
        $orderId = input('orderid/s', '');
        
        if (!$orderId) {
            return $this->error('订单号不能为空');
        }
        
        $order = $this->wttkModel->findByOrderId($orderId);
        
        if (!$order) {
            return $this->error('订单不存在');
        }
        
        // 获取商户信息
        $member = Db::name('member')->where('id', $order['userid'])->find();
        
        $this->assign('order', $order);
        $this->assign('member', $member);
        
        return $this->fetch();
    }

    /**
     * 导出代付
     */
    public function export()
    {
        $startDate = input('start_date/s', date('Y-m-d'));
        $endDate = input('end_date/s', date('Y-m-d'));
        
        $where = [];
        
        $orderId = input('orderid/s', '');
        if ($orderId) {
            $where['orderid|out_trade_no'] = ['like', "%{$orderId}%"];
        }
        
        $memberId = input('memberid/d', 0);
        if ($memberId) {
            $where['userid'] = $memberId;
        }
        
        $status = input('status/d', -1);
        if ($status >= 0) {
            $where['status'] = $status;
        }
        
        // 查询数据
        $list = $this->wttkModel->getOrderByDateRange(
            array_merge($where, ['start_date' => $startDate, 'end_date' => $endDate]),
            '*',
            50000,
            'id DESC'
        );
        
        // 构建CSV数据
        $title = [
            '订单号', '商户号', '金额', '手续费', '银行', '账号', '持卡人',
            '状态', '申请时间', '处理时间', '备注'
        ];
        
        $data = [];
        foreach ($list as $item) {
            $data[] = [
                $item['orderid'],
                $item['userid'] + 10000,
                $item['tkmoney'],
                $item['sxfmoney'] ?? 0,
                $item['bankname'] ?? '',
                $item['bankcard'] ?? '',
                $item['realname'] ?? '',
                $this->getStatusText($item['status']),
                $item['datetime'] ? date('Y-m-d H:i:s', $item['datetime']) : '',
                $item['cldatetime'] ?? '',
                $item['memo'] ?? '',
            ];
        }
        
        $fileName = '代付_' . date('YmdHis') . '.csv';
        
        header('Content-Type: application/vnd.ms-excel;charset=utf-8');
        header('Content-Disposition: attachment;filename="' . $fileName . '"');
        header('Cache-Control: max-age=0');
        
        $fp = fopen('php://output', 'a');
        fwrite($fp, "\xEF\xBB\xBF");
        fputcsv($fp, $title);
        
        foreach ($data as $row) {
            fputcsv($fp, $row);
        }
        
        fclose($fp);
    }

    /**
     * 手动处理代付
     */
    public function manual()
    {
        if ($this->request->isPost()) {
            $orderId = input('post.orderid/s', '');
            $action = input('post.action/s', '');
            
            if (!$orderId) {
                return $this->error('订单号不能为空');
            }
            
            $order = $this->wttkModel->findByOrderId($orderId);
            
            if (!$order) {
                return $this->error('订单不存在');
            }
            
            // 检查状态
            if ($order['status'] != 0) {
                return $this->error('订单状态不是待处理，无法操作');
            }
            
            switch ($action) {
                case 'success':
                    return $this->doSuccess($order);
                case 'fail':
                    return $this->doFail($order);
                case 'reject':
                    return $this->doReject($order);
                default:
                    return $this->error('未知操作');
            }
        }
        
        return $this->error('请求方式错误');
    }

    /**
     * 标记成功
     */
    protected function doSuccess($order)
    {
        $memo = input('post.memo/s', '');
        
        Db::startTrans();
        
        try {
            // 更新状态
            $this->wttkModel->updateStatus($order['orderid'], 2, $memo);
            
            // 减少冻结金额
            Db::name('member')
                ->where('id', $order['userid'])
                ->dec('blockedbalance', $order['tkmoney'])
                ->update();
            
            // 记录资金变动
            $this->recordPaymentChange($order, 3);
            
            Db::commit();
            
            return $this->success('操作成功');
            
        } catch (\Exception $e) {
            Db::rollback();
            Log::error('代付成功处理失败: ' . $e->getMessage());
            return $this->error('操作失败: ' . $e->getMessage());
        }
    }

    /**
     * 标记失败
     */
    protected function doFail($order)
    {
        $memo = input('post.memo/s', '代付失败');
        
        return $this->wttkModel->reject($order['orderid'], $memo, 4);
        
        return $this->success('操作成功');
    }

    /**
     * 驳回
     */
    protected function doReject($order)
    {
        $memo = input('post.memo/s', '代付驳回');
        
        return $this->wttkModel->reject($order['orderid'], $memo, 6);
        
        return $this->success('操作成功');
    }

    /**
     * 记录资金变动
     */
    protected function recordPaymentChange($order, $lx)
    {
        $member = Db::name('member')->where('id', $order['userid'])->find();
        
        $changeData = [
            'userid' => $order['userid'],
            'ymoney' => $member['balance'],
            'money' => $order['tkmoney'],
            'gmoney' => $member['balance'],
            'datetime' => date('Y-m-d H:i:s'),
            'transid' => $order['orderid'],
            'orderid' => $order['out_trade_no'],
            'contentstr' => '代付成功: ' . $order['orderid'],
            'currency' => $order['currency'] ?? 'PHP',
            'lx' => $lx,
        ];
        
        $moneyChangeModel = new \app\common\model\Moneychange();
        $tableName = $moneyChangeModel->getRealTableName($changeData['datetime']);
        
        Db::table($tableName)->insert($changeData);
    }

    /**
     * 获取代付状态文本
     */
    protected function getStatusText($status): string
    {
        $statusMap = [
            0 => '待处理',
            1 => '提交成功',
            2 => '已打款',
            3 => '已回调',
            4 => '失败',
            5 => '已取消',
            6 => '已驳回',
        ];
        
        return $statusMap[$status] ?? '未知';
    }
}
