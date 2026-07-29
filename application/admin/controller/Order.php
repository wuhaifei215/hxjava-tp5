<?php
// +----------------------------------------------------------------------
// | 订单管理控制器
// +----------------------------------------------------------------------

namespace app\admin\controller;

use think\Db;
use think\Page;

class Order extends Base
{
    /**
     * 订单列表
     */
    public function index()
    {
        // 获取查询参数
        $pay_orderid = input('pay_orderid', '', 'trim');
        $out_trade_id = input('out_trade_id', '', 'trim');
        $memberid = input('memberid', '', 'trim');
        $pay_status = input('pay_status', '', 'trim');
        $channel_id = input('channel_id', '', 'trim');
        $tongdao = input('tongdao', '', 'trim');
        $pay_applydate = input('pay_applydate', '', 'trim');
        $notify_status = input('notify_status', '', 'trim');
        
        // 构建查询条件
        $where = [];
        
        if (!empty($pay_orderid)) {
            $where['pay_orderid'] = ['like', '%' . $pay_orderid . '%'];
        }
        
        if (!empty($out_trade_id)) {
            $where['out_trade_id'] = ['like', '%' . $out_trade_id . '%'];
        }
        
        if (!empty($memberid)) {
            if (is_numeric($memberid)) {
                $where['pay_memberid'] = intval($memberid);
            } else {
                $where['pay_memberid'] = ['like', '%' . $memberid . '%'];
            }
        }
        
        if ($pay_status !== '') {
            $where['pay_status'] = $pay_status;
        }
        
        if (!empty($channel_id)) {
            $where['channel_id'] = $channel_id;
        }
        
        if (!empty($tongdao)) {
            $where['pay_tongdao'] = $tongdao;
        }
        
        if (!empty($pay_applydate)) {
            list($starttime, $endtime) = explode('|', $pay_applydate);
            $where['pay_applydate'] = ['between', [strtotime($starttime), strtotime($endtime ?: $starttime)]];
        }
        
        // 分页
        $page = input('page/d', 1);
        $limit = input('limit/d', 20);
        $limit = max(10, min(100, $limit));
        
        // 获取通道列表
        $channels = Db::name('channel')->where(['status' => 1])->field('id,code,title')->select();
        $this->assign('channels', $channels);
        
        // 查询数据
        $orderModel = new \app\common\model\OrderModel();
        $tables = $orderModel->getTables();
        
        $count = 0;
        $list = [];
        
        if (!empty($where['pay_applydate'])) {
            // 按时间范围查询
            $options = ['pay_applydate' => $where['pay_applydate']];
            unset($where['pay_applydate']);
            
            if (!empty($where)) {
                $options = array_merge($options, $where);
            }
            
            $count = $orderModel->getCount($options);
            $list = $orderModel->getOrderByDateRange('*', $options, ($page - 1) * $limit . ',' . $limit, 'id desc');
        } else {
            // 直接查询主表
            $count = Db::name('order')->where($where)->count();
            $list = Db::name('order')
                ->where($where)
                ->page($page, $limit)
                ->order('id desc')
                ->select();
        }
        
        // 格式化数据
        foreach ($list as $k => $v) {
            $list[$k]['pay_memberid'] = $v['pay_memberid'] + 10000;
            $list[$k]['pay_applydate'] = date('Y-m-d H:i:s', $v['pay_applydate']);
            $list[$k]['pay_successdate'] = $v['pay_successdate'] ? date('Y-m-d H:i:s', $v['pay_successdate']) : '-';
            $list[$k]['pay_amount'] = number_format($v['pay_amount'], 2, '.', '');
            $list[$k]['pay_poundage'] = number_format($v['pay_poundage'], 2, '.', '');
            $list[$k]['pay_actualamount'] = number_format($v['pay_actualamount'], 2, '.', '');
            
            // 通道名称
            if (!empty($v['pay_tongdao'])) {
                $channel = Db::name('channel')->where(['code' => $v['pay_tongdao']])->find();
                $list[$k]['channel_name'] = $channel['title'] ?? $v['pay_tongdao'];
            } else {
                $list[$k]['channel_name'] = '-';
            }
        }
        
        // 统计
        $stat = $this->getOrderStat($where);
        
        // 模板赋值
        $this->assign('list', $list);
        $this->assign('page', new Page($count, $limit)->render());
        $this->assign('count', $count);
        $this->assign('stat', $stat);
        
        // 查询条件回显
        $this->assign('pay_orderid', $pay_orderid);
        $this->assign('out_trade_id', $out_trade_id);
        $this->assign('memberid', $memberid);
        $this->assign('pay_status', $pay_status);
        $this->assign('channel_id', $channel_id);
        $this->assign('tongdao', $tongdao);
        $this->assign('pay_applydate', $pay_applydate);
        $this->assign('notify_status', $notify_status);
        
        return $this->fetch();
    }
    
    /**
     * 获取订单统计
     */
    protected function getOrderStat($where = [])
    {
        $today = strtotime(date('Y-m-d'));
        $todayEnd = $today + 86400;
        
        $todayWhere = array_merge($where, [
            'pay_applydate' => ['between', [$today, $todayEnd]],
            'pay_status' => ['in', [1, 2]],
            'lock_status' => ['neq', 1],
        ]);
        
        $stat = Db::name('order')
            ->where($todayWhere)
            ->field([
                'sum(`pay_amount`) as amount',
                'count(`id`) as count',
                'sum(`pay_poundage`) as poundage'
            ])
            ->find();
        
        return [
            'today_amount' => $stat['amount'] ?? 0,
            'today_count' => $stat['count'] ?? 0,
            'today_poundage' => $stat['poundage'] ?? 0,
        ];
    }
    
    /**
     * 订单详情
     */
    public function detail()
    {
        $id = input('id/d', 0);
        
        if (!$id) {
            $this->error('参数错误');
        }
        
        $order = Db::name('order')->where(['id' => $id])->find();
        
        if (!$order) {
            $this->error('订单不存在');
        }
        
        // 获取商户信息
        $member = Db::name('member')
            ->where(['id' => $order['pay_memberid']])
            ->find();
        
        // 获取通道信息
        $channel = Db::name('channel')
            ->where(['code' => $order['pay_tongdao']])
            ->find();
        
        // 获取回调记录
        $notifyLogs = Db::name('order_notify_log')
            ->where(['order_id' => $id])
            ->order('id desc')
            ->select();
        
        $this->assign('order', $order);
        $this->assign('member', $member);
        $this->assign('channel', $channel);
        $this->assign('notifyLogs', $notifyLogs);
        
        return $this->fetch();
    }
    
    /**
     * 修改订单状态
     */
    public function changeStatus()
    {
        $id = input('id/d', 0);
        $status = input('status/d', 0);
        $memo = input('memo', '', 'trim');
        
        if (!$id) {
            return json(['status' => 0, 'msg' => '参数错误']);
        }
        
        $order = Db::name('order')->where(['id' => $id])->find();
        
        if (!$order) {
            return json(['status' => 0, 'msg' => '订单不存在']);
        }
        
        $update = ['pay_status' => $status];
        
        if ($status == 2) {
            $update['pay_successdate'] = time();
        }
        
        if ($memo) {
            $update['pay_errortext'] = $memo;
        }
        
        $result = Db::name('order')->where(['id' => $id])->update($update);
        
        if ($result !== false) {
            return json(['status' => 1, 'msg' => '操作成功']);
        }
        
        return json(['status' => 0, 'msg' => '操作失败']);
    }
    
    /**
     * 补发回调
     */
    public function resendNotify()
    {
        $id = input('id/d', 0);
        
        if (!$id) {
            return json(['status' => 0, 'msg' => '参数错误']);
        }
        
        $order = Db::name('order')->where(['id' => $id])->find();
        
        if (!$order) {
            return json(['status' => 0, 'msg' => '订单不存在']);
        }
        
        if ($order['pay_status'] != 2) {
            return json(['status' => 0, 'msg' => '只有成功订单才能补发']);
        }
        
        if (empty($order['pay_notifyurl'])) {
            return json(['status' => 0, 'msg' => '没有回调地址']);
        }
        
        // 构建回调数据
        $return = [
            'memberid' => $order['pay_memberid'],
            'orderid' => $order['pay_orderid'],
            'amount' => $order['pay_amount'],
            'datetime' => date('Y-m-d H:i:s', $order['pay_successdate']),
            'returncode' => '00',
        ];
        
        // 获取商户密钥并签名
        $member = Db::name('member')->where(['id' => $order['pay_memberid']])->find();
        $return['sign'] = createSign($member['apikey'], $return);
        
        // 发送回调
        $result = http_post_json($order['pay_notifyurl'], $return);
        
        // 记录日志
        Db::name('order_notify_log')->insert([
            'order_id' => $id,
            'notify_url' => $order['pay_notifyurl'],
            'notify_data' => json_encode($return),
            'notify_result' => $result,
            'notify_time' => date('Y-m-d H:i:s'),
            'notify_status' => $result == 'OK' ? 1 : 0,
        ]);
        
        // 更新补发次数
        Db::name('order')->where(['id' => $id])->update([
            'num' => $order['num'] + 1,
            'last_reissue_time' => time(),
        ]);
        
        return json(['status' => 1, 'msg' => '补发成功']);
    }
    
    /**
     * 导出订单
     */
    public function export()
    {
        $where = [];
        
        $pay_orderid = input('pay_orderid', '');
        $out_trade_id = input('out_trade_id', '');
        $memberid = input('memberid', '');
        $pay_status = input('pay_status', '');
        $pay_applydate = input('pay_applydate', '');
        
        if (!empty($pay_orderid)) {
            $where['pay_orderid'] = ['like', '%' . $pay_orderid . '%'];
        }
        
        if (!empty($out_trade_id)) {
            $where['out_trade_id'] = ['like', '%' . $out_trade_id . '%'];
        }
        
        if (!empty($memberid) && is_numeric($memberid)) {
            $where['pay_memberid'] = intval($memberid);
        }
        
        if ($pay_status !== '') {
            $where['pay_status'] = $pay_status;
        }
        
        if (!empty($pay_applydate)) {
            list($starttime, $endtime) = explode('|', $pay_applydate);
            $where['pay_applydate'] = ['between', [strtotime($starttime), strtotime($endtime ?: $starttime)]];
        }
        
        $list = Db::name('order')
            ->where($where)
            ->order('id desc')
            ->limit(10000)
            ->select();
        
        // 格式化
        foreach ($list as $k => $v) {
            $list[$k]['pay_memberid'] = $v['pay_memberid'] + 10000;
            $list[$k]['pay_applydate'] = date('Y-m-d H:i:s', $v['pay_applydate']);
            $list[$k]['pay_successdate'] = $v['pay_successdate'] ? date('Y-m-d H:i:s', $v['pay_successdate']) : '';
            $list[$k]['status_text'] = $this->getStatusText($v['pay_status']);
        }
        
        $title = ['订单号', '商户号', '商户订单号', '金额', '手续费', '实际金额', '状态', '申请时间', '成功时间'];
        $field = ['pay_orderid', 'pay_memberid', 'out_trade_id', 'pay_amount', 'pay_poundage', 'pay_actualamount', 'status_text', 'pay_applydate', 'pay_successdate'];
        
        exportCsv($list, $title);
    }
    
    /**
     * 获取状态文本
     */
    protected function getStatusText($status)
    {
        $statusMap = [
            0 => '未处理',
            1 => '成功(未返回)',
            2 => '成功(已返回)',
            3 => '失败',
        ];
        
        return $statusMap[$status] ?? '未知';
    }
    
    /**
     * 批量操作
     */
    public function batch()
    {
        $ids = input('ids', '');
        $action = input('action', '');
        
        if (empty($ids)) {
            return json(['status' => 0, 'msg' => '请选择要操作的订单']);
        }
        
        $ids = explode(',', $ids);
        
        switch ($action) {
            case 'export':
                $this->export();
                break;
            default:
                return json(["status" => 0, "msg" => "未知操作"]);
        }
    }
}
