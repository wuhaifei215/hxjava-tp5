<?php
// +----------------------------------------------------------------------
// | 渠道管理
// +----------------------------------------------------------------------

namespace app\admin\controller;

use think\Db;

class Channel extends Base
{
    /**
     * 渠道列表
     */
    public function index()
    {
        $where = [];
        
        $keyword = input('keyword', '');
        if ($keyword) {
            $where['id|title|code'] = ['like', "%{$keyword}%"];
        }
        
        $status = input('status', '');
        if ($status !== '') {
            $where['status'] = $status;
        }
        
        $list = Db::name('channel')
            ->where($where)
            ->order('id', 'desc')
            ->paginate(15, false, ['query' => request()->param()]);
        
        $this->assign('list', $list);
        $this->assign('title', '支付通道管理');
        return $this->fetch();
    }
    
    /**
     * 添加渠道
     */
    public function addSupplier()
    {
        if ($this->request->isPost()) {
            $data = [
                'title' => input('post.title', '', 'trim'),
                'code' => input('post.code', '', 'trim'),
                'rate' => input('post.rate', 0, 'floatval'),
                'status' => input('post.status', 1, 'intval'),
                'currency' => input('post.currency', 'PHP'),
            ];
            
            if (empty($data['title']) || empty($data['code'])) {
                return $this->ajaxError('渠道名称和编码不能为空');
            }
            
            $result = Db::name('channel')->insert($data);
            
            if ($result) {
                return $this->ajaxSuccess('添加成功');
            } else {
                return $this->ajaxError('添加失败');
            }
        }
        
        return $this->fetch();
    }
    
    /**
     * 编辑渠道
     */
    public function editRate()
    {
        $id = input('id', 0, 'intval');
        
        if ($this->request->isPost()) {
            $data = [
                'title' => input('post.title', '', 'trim'),
                'code' => input('post.code', '', 'trim'),
                'rate' => input('post.rate', 0, 'floatval'),
                'status' => input('post.status', 1, 'intval'),
            ];
            
            $result = Db::name('channel')->where(['id' => $id])->update($data);
            
            if ($result !== false) {
                return $this->ajaxSuccess('修改成功');
            } else {
                return $this->ajaxError('修改失败');
            }
        }
        
        $info = Db::name('channel')->find($id);
        $this->assign('info', $info);
        
        return $this->fetch();
    }
    
    /**
     * 删除渠道
     */
    public function delChannel()
    {
        $id = input('post.id', 0, 'intval');
        
        $result = Db::name('channel')->where(['id' => $id])->delete();
        
        if ($result) {
            return $this->ajaxSuccess('删除成功');
        } else {
            return $this->ajaxError('删除失败');
        }
    }
    
    /**
     * 渠道账户列表
     */
    public function account()
    {
        $channelId = input('channel_id', 0, 'intval');
        
        $where = [];
        if ($channelId) {
            $where['channel_id'] = $channelId;
        }
        
        $list = Db::name('channel_account')
            ->where($where)
            ->paginate(15);
        
        $this->assign('list', $list);
        $this->assign('channel_id', $channelId);
        
        return $this->fetch();
    }
    
    /**
     * 添加渠道账户
     */
    public function addAccount()
    {
        if ($this->request->isPost()) {
            $data = [
                'channel_id' => input('post.channel_id', 0, 'intval'),
                'account' => input('post.account', '', 'trim'),
                'merch_no' => input('post.merch_no', ''),
                'appid' => input('post.appid', ''),
                'secret' => input('post.secret', ''),
                'public_key' => input('post.public_key', ''),
                'private_key' => input('post.private_key', ''),
                'rate' => input('post.rate', 0, 'floatval'),
                'status' => input('post.status', 1, 'intval'),
            ];
            
            $result = Db::name('channel_account')->insert($data);
            
            if ($result) {
                return $this->ajaxSuccess('添加成功');
            } else {
                return $this->ajaxError('添加失败');
            }
        }
        
        $channels = Db::name('channel')->select();
        $this->assign('channels', $channels);
        
        return $this->fetch();
    }
    
    /**
     * 系统银行管理
     */
    public function systembank()
    {
        $list = Db::name('system_bank')->order('id', 'asc')->select();
        $this->assign('list', $list);
        return $this->fetch();
    }
}
