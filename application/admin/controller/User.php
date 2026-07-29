<?php
// +----------------------------------------------------------------------
// | 商户管理
// +----------------------------------------------------------------------

namespace app\admin\controller;

use think\Db;
use app\common\model\OrderModel;

class User extends Base
{
    /**
     * 商户列表
     */
    public function index()
    {
        $where = [];
        
        $keyword = input('keyword', '');
        if ($keyword) {
            $where['id|username|email'] = ['like', "%{$keyword}%"];
        }
        
        $status = input('status', '');
        if ($status !== '') {
            $where['status'] = $status;
        }
        
        $list = Db::name('Member')
            ->where($where)
            ->order('id', 'desc')
            ->paginate(15, false, ['query' => request()->param()]);
        
        $this->assign('list', $list);
        return $this->fetch();
    }
    
    /**
     * 商户详情
     */
    public function detail()
    {
        $id = input('id', 0, 'intval');
        
        $info = Db::name('Member')->find($id);
        if (!$info) {
            $this->error('商户不存在');
        }
        
        $this->assign('info', $info);
        return $this->fetch();
    }
    
    /**
     * 编辑商户
     */
    public function edit()
    {
        $id = input('id', 0, 'intval');
        
        if ($this->request->isPost()) {
            $data = [
                'realname' => input('realname', '', 'trim'),
                'mobile' => input('mobile', '', ''),
                'email' => input('email', '', ''),
                'status' => input('status', 1, 'intval'),
            ];
            
            $result = Db::name('Member')->where(['id' => $id])->update($data);
            
            if ($result !== false) {
                $this->success('修改成功');
            } else {
                $this->error('修改失败');
            }
        }
        
        $info = Db::name('Member')->find($id);
        $this->assign('info', $info);
        return $this->fetch();
    }
    
    /**
     * 禁用/启用商户
     */
    public function changeStatus()
    {
        $id = input('id', 0, 'intval');
        $status = input('status', 0, 'intval');
        
        $result = Db::name('Member')->where(['id' => $id])->update(['status' => $status]);
        
        if ($result !== false) {
            $this->success('操作成功');
        } else {
            $this->error('操作失败');
        }
    }
    
    /**
     * 删除商户
     */
    public function del()
    {
        $id = input('id', 0, 'intval');
        
        $result = Db::name('Member')->where(['id' => $id])->delete();
        
        if ($result) {
            $this->success('删除成功');
        } else {
            $this->error('删除失败');
        }
    }
    
    /**
     * 商户账变记录
     */
    public function moneyChange()
    {
        $userid = input('userid', 0, 'intval');
        
        $where = ['userid' => $userid];
        
        $list = Db::name('Moneychange')
            ->where($where)
            ->order('id', 'desc')
            ->paginate(15);
        
        $this->assign('list', $list);
        $this->assign('userid', $userid);
        return $this->fetch();
    }
}
