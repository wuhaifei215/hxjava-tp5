<?php
// +----------------------------------------------------------------------
// | 管理员管理
// +----------------------------------------------------------------------

namespace app\admin\controller;

use think\Db;

class Admin extends Base
{
    /**
     * 管理员列表
     */
    public function index()
    {
        $where = [];
        
        $keyword = input('keyword', '');
        if ($keyword) {
            $where['username|realname'] = ['like', "%{$keyword}%"];
        }
        
        $list = Db::name('admin')
            ->where($where)
            ->order('id', 'desc')
            ->paginate(15, false, ['query' => request()->param()]);
        
        $this->assign('list', $list);
        $this->assign('title', '管理员管理');
        return $this->fetch();
    }
    
    /**
     * 添加管理员
     */
    public function addAdmin()
    {
        if ($this->request->isPost()) {
            $data = [
                'username' => input('post.username', '', 'trim'),
                'realname' => input('post.realname', '', 'trim'),
                'password' => input('post.password', '', ''),
                'mobile' => input('post.mobile', ''),
                'email' => input('post.email', ''),
                'groupid' => input('post.groupid', 0, 'intval'),
                'status' => input('post.status', 1, 'intval'),
                'createtime' => time(),
            ];
            
            if (empty($data['username']) || empty($data['password'])) {
                return $this->ajaxError('用户名和密码不能为空');
            }
            
            $exists = Db::name('admin')->where(['username' => $data['username']])->find();
            if ($exists) {
                return $this->ajaxError('用户名已存在');
            }
            
            $data['salt'] = rand(1000, 9999);
            $dataAuthKey = env('DATA_AUTH_KEY', '');
            $data['password'] = md5($data['password'] . $dataAuthKey);
            
            $result = Db::name('admin')->insert($data);
            
            if ($result) {
                return $this->ajaxSuccess('添加成功');
            } else {
                return $this->ajaxError('添加失败');
            }
        }
        
        // 获取角色列表
        $groups = Db::name('auth_group')->where(['status' => 1])->select();
        $this->assign('groups', $groups);
        return $this->fetch();
    }
    
    /**
     * 编辑管理员
     */
    public function editAdmin()
    {
        $id = input('id', 0, 'intval');
        
        if ($this->request->isPost()) {
            $data = [
                'realname' => input('post.realname', '', 'trim'),
                'mobile' => input('post.mobile', ''),
                'email' => input('post.email', ''),
                'groupid' => input('post.groupid', 0, 'intval'),
                'status' => input('post.status', 1, 'intval'),
            ];
            
            $password = input('post.password', '');
            if (!empty($password)) {
                $data['salt'] = rand(1000, 9999);
                $dataAuthKey = env('DATA_AUTH_KEY', '');
                $data['password'] = md5($password . $dataAuthKey);
            }
            
            $result = Db::name('admin')->where(['id' => $id])->update($data);
            
            if ($result !== false) {
                return $this->ajaxSuccess('修改成功');
            } else {
                return $this->ajaxError('修改失败');
            }
        }
        
        $info = Db::name('admin')->find($id);
        $this->assign('info', $info);
        
        $groups = Db::name('auth_group')->where(['status' => 1])->select();
        $this->assign('groups', $groups);
        
        return $this->fetch();
    }
    
    /**
     * 删除管理员
     */
    public function delAdmin()
    {
        $id = input('post.id', 0, 'intval');
        
        if ($id == 1) {
            return $this->ajaxError('不能删除超级管理员');
        }
        
        $result = Db::name('admin')->where(['id' => $id])->delete();
        
        if ($result) {
            return $this->ajaxSuccess('删除成功');
        } else {
            return $this->ajaxError('删除失败');
        }
    }
}
