<?php
// +----------------------------------------------------------------------
// | 提现管理
// +----------------------------------------------------------------------

namespace app\admin\controller;

use think\Db;

class Withdrawal extends Base
{
    /**
     * 代付列表
     */
    public function index()
    {
        $where = [];
        
        $keyword = input('keyword', '');
        if ($keyword) {
            $where['orderid|out_trade_no'] = ['like', "%{$keyword}%"];
        }
        
        $userid = input('userid', 0, 'intval');
        if ($userid) {
            $where['userid'] = $userid;
        }
        
        $status = input('status', '');
        if ($status !== '') {
            $where['status'] = $status;
        }
        
        $createtime = input('createtime', '');
        if ($createtime) {
            list($cstime, $cetime) = explode('|', $createtime);
            $where['sqdatetime'] = ['between', [$cstime, $cetime ?: date('Y-m-d H:i:s')]];
        }
        
        $count = Db::name('wttklist')->where($where)->count();
        $page = new \think\Page($count, 50);
        
        $list = Db::name('wttklist')
            ->where($where)
            ->limit($page->firstRow . ',' . $page->listRows)
            ->order('id desc')
            ->select();
        
        $this->assign('list', $list);
        $this->assign('page', $page->show());
        $this->assign('title', '代付管理');
        
        return $this->fetch();
    }
    
    /**
     * 代付申请
     */
    public function dfapply()
    {
        if ($this->request->isPost()) {
            $userid = input('post.userid', 0, 'intval');
            $amount = input('post.amount', 0, 'floatval');
            $bankname = input('post.bankname', '', 'trim');
            $cardnumber = input('post.cardnumber', '', 'trim');
            $accountname = input('post.accountname', '', 'trim');
            
            if (!$userid || !$amount || !$cardnumber) {
                return $this->ajaxError('参数不完整');
            }
            
            $member = Db::name('member')->find($userid);
            if (!$member) {
                return $this->ajaxError('商户不存在');
            }
            
            // 检查余额
            if ($member['balance'] < $amount) {
                return $this->ajaxError('余额不足');
            }
            
            // 创建代付订单
            $orderid = 'D' . date('YmdHis') . rand(1000, 9999);
            
            Db::startTrans();
            try {
                // 扣除余额
                Db::name('member')->where(['id' => $userid])->setDec('balance', $amount);
                
                // 记录账变
                $moneychange = [
                    'userid' => $userid,
                    'ymoney' => $member['balance'],
                    'money' => -$amount,
                    'gmoney' => $member['balance'] - $amount,
                    'datetime' => date('Y-m-d H:i:s'),
                    'transid' => $orderid,
                    'lx' => 8,
                    'contentstr' => '后台代付:' . $orderid,
                ];
                Db::name('moneychange')->insert($moneychange);
                
                // 创建代付订单
                $data = [
                    'orderid' => $orderid,
                    'userid' => $userid,
                    'username' => $member['username'],
                    'bankname' => $bankname,
                    'cardnumber' => $cardnumber,
                    'accountname' => $accountname,
                    'money' => $amount,
                    'tkmoney' => $amount,
                    'sqdatetime' => date('Y-m-d H:i:s'),
                    'status' => 0,
                ];
                Db::name('wttklist')->insert($data);
                
                Db::commit();
                return $this->ajaxSuccess('提交成功');
            } catch (\Exception $e) {
                Db::rollback();
                return $this->ajaxError('提交失败');
            }
        }
        
        return $this->fetch();
    }
    
    /**
     * 审核代付
     */
    public function editwtStatus()
    {
        $id = input('id', 0, 'intval');
        $action = input('action', '');
        
        if ($this->request->isPost()) {
            $wttklist = Db::name('wttklist')->find($id);
            
            if (!$wttklist) {
                return $this->ajaxError('订单不存在');
            }
            
            if ($wttklist['status'] != 0) {
                return $this->ajaxError('订单状态不允许操作');
            }
            
            if ($action == 'pass') {
                // 审核通过
                $data = [
                    'status' => 1,
                    'cldatetime' => date('Y-m-d H:i:s'),
                ];
                $result = Db::name('wttklist')->where(['id' => $id])->update($data);
                
                if ($result !== false) {
                    return $this->ajaxSuccess('操作成功');
                }
            } elseif ($action == 'reject') {
                // 审核驳回
                $memo = input('post.memo', '');
                
                Db::startTrans();
                try {
                    // 退回余额
                    Db::name('member')->where(['id' => $wttklist['userid']])->setInc('balance', $wttklist['tkmoney']);
                    
                    // 记录账变
                    $member = Db::name('member')->find($wttklist['userid']);
                    $moneychange = [
                        'userid' => $wttklist['userid'],
                        'ymoney' => $member['balance'] - $wttklist['tkmoney'],
                        'money' => $wttklist['tkmoney'],
                        'gmoney' => $member['balance'],
                        'datetime' => date('Y-m-d H:i:s'),
                        'transid' => $wttklist['orderid'],
                        'lx' => 18,
                        'contentstr' => '代付驳回:' . $memo,
                    ];
                    Db::name('moneychange')->insert($moneychange);
                    
                    // 更新状态
                    $data = [
                        'status' => 6,
                        'cldatetime' => date('Y-m-d H:i:s'),
                        'memo' => $memo,
                    ];
                    Db::name('wttklist')->where(['id' => $id])->update($data);
                    
                    Db::commit();
                    return $this->ajaxSuccess('驳回成功');
                } catch (\Exception $e) {
                    Db::rollback();
                    return $this->ajaxError('驳回失败');
                }
            }
            
            return $this->ajaxError('无效操作');
        }
        
        $info = Db::name('wttklist')->find($id);
        $this->assign('info', $info);
        
        return $this->fetch();
    }
}
