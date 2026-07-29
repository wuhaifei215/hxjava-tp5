<?php
// +----------------------------------------------------------------------
// | 商户管理
// +----------------------------------------------------------------------

namespace app\admin\controller;

use think\Db;
use think\Page;

class User extends Base
{
    /**
     * 商户列表
     */
    public function index()
    {
        $where = [];
        
        $groupid = input('groupid', '');
        $username = input('username', '', 'trim');
        $status = input('status', '');
        $authorized = input('authorized', '');
        $parentid = input('parentid', '', 'trim');
        $regdatetime = input('regdatetime', '');
        $currency = input('currency', 'PHP', 'trim');
        $agency_id = input('agency_id', '');
        
        if ($groupid !== '') {
            $where['groupid'] = ($groupid == 1) ? ['neq', 4] : $groupid;
        }
        
        if (!empty($username)) {
            if (is_numeric($username) && (intval($username) - 10000 > 0)) {
                $where['id'] = intval($username) - 10000;
            } else {
                $where['username'] = ['like', "%{$username}%"];
            }
        }
        
        if ($currency != '0' && $currency != '') {
            $where['currency'] = $currency;
        }
        
        if ($agency_id !== '') {
            $where['agency_id'] = $agency_id;
        }
        
        if ($status !== '') {
            $where['status'] = $status;
        }
        
        if ($authorized !== '') {
            $where['authorized'] = $authorized;
        }
        
        if (!empty($parentid)) {
            if (is_numeric($parentid)) {
                $where['parentid'] = $parentid;
            } else {
                $pid = Db::name('member')->where(['username' => $parentid])->value('id');
                $where['parentid'] = $pid;
            }
        }
        
        if ($regdatetime) {
            list($starttime, $endtime) = explode('|', $regdatetime);
            $where['regdatetime'] = ['between', [strtotime($starttime), strtotime($endtime)]];
        }
        
        $count = Db::name('member')->where($where)->count();
        $page = new Page($count, 50);
        
        $list = Db::name('member')
            ->where($where)
            ->limit($page->firstRow . ',' . $page->listRows)
            ->order('regdatetime desc')
            ->select();
        
        foreach ($list as $k => $v) {
            // 获取代理等级
            $groupIds = Db::name('member_agent_cate')->column('cate_name', 'id');
            $list[$k]['groupname'] = $groupIds[$v['groupid']] ?? '';
            
            // 获取投诉保证金
            $deposit = Db::name('member')
                ->alias('m')
                ->join('pay_complaints_deposit cd', 'm.id=cd.userid', 'LEFT')
                ->where(['m.id' => $v['id']])
                ->find();
            $list[$k]['complaintsDeposit'] = number_format((double)($deposit['complaints_deposit'] ?? 0), 2, '.', '');
            $list[$k]['complaintsDepositPaused'] = number_format((double)($deposit['complaints_deposit_paused'] ?? 0), 2, '.', '');
        }
        
        // 获取通道列表
        $channels = Db::name('channel')->where(['status' => 1])->select();
        $country = Db::name('country')->select();
        $agency = Db::name('agency')->select();
        
        $this->assign('list', $list);
        $this->assign('page', $page->show());
        $this->assign('channels', json_encode($channels));
        $this->assign('channellist', $channels);
        $this->assign('country', $country);
        $this->assign('agency', $agency);
        $this->assign('title', '商户管理');
        
        return $this->fetch();
    }
    
    /**
     * 编辑商户
     */
    public function editUser()
    {
        $id = input('id', 0, 'intval');
        
        if ($this->request->isPost()) {
            $data = [
                'username' => input('post.username', '', 'trim'),
                'email' => input('post.email', ''),
                'mobile' => input('post.mobile', ''),
                'tel' => input('post.tel', ''),
                'realname' => input('post.realname', ''),
                'status' => input('post.status', 1, 'intval'),
            ];
            
            $result = Db::name('member')->where(['id' => $id])->update($data);
            
            if ($result !== false) {
                return $this->ajaxSuccess('修改成功');
            } else {
                return $this->ajaxError('修改失败');
            }
        }
        
        $info = Db::name('member')->find($id);
        $this->assign('info', $info);
        
        $channels = Db::name('channel')->where(['status' => 1])->select();
        $this->assign('channels', $channels);
        
        return $this->fetch();
    }
    
    /**
     * 删除商户
     */
    public function delUser()
    {
        $id = input('post.id', 0, 'intval');
        
        $result = Db::name('member')->where(['id' => $id])->delete();
        
        if ($result) {
            return $this->ajaxSuccess('删除成功');
        } else {
            return $this->ajaxError('删除失败');
        }
    }
    
    /**
     * 代理商等级列表
     */
    public function agentCateList()
    {
        $list = Db::name('member_agent_cate')->order('id', 'asc')->select();
        $this->assign('list', $list);
        return $this->fetch();
    }
    
    /**
     * 添加代理商等级
     */
    public function addAgentCate()
    {
        if ($this->request->isPost()) {
            $data = [
                'cate_name' => input('post.cate_name', '', 'trim'),
                'rate' => input('post.rate', 0, 'floatval'),
                'df_rate' => input('post.df_rate', 0, 'floatval'),
            ];
            
            $result = Db::name('member_agent_cate')->insert($data);
            
            if ($result) {
                return $this->ajaxSuccess('添加成功');
            } else {
                return $this->ajaxError('添加失败');
            }
        }
        
        return $this->fetch();
    }
    
    /**
     * 编辑代理商等级
     */
    public function editAgentCate()
    {
        $id = input('id', 0, 'intval');
        
        if ($this->request->isPost()) {
            $data = [
                'cate_name' => input('post.cate_name', '', 'trim'),
                'rate' => input('post.rate', 0, 'floatval'),
                'df_rate' => input('post.df_rate', 0, 'floatval'),
            ];
            
            $result = Db::name('member_agent_cate')->where(['id' => $id])->update($data);
            
            if ($result !== false) {
                return $this->ajaxSuccess('修改成功');
            } else {
                return $this->ajaxError('修改失败');
            }
        }
        
        $info = Db::name('member_agent_cate')->find($id);
        $this->assign('info', $info);
        
        return $this->fetch();
    }
}
