<?php
// +----------------------------------------------------------------------
// | 权限管理
// +----------------------------------------------------------------------

namespace app\admin\controller;

use think\Db;

class Auth extends Base
{
    /**
     * 角色列表
     */
    public function index()
    {
        $list = Db::name('auth_group')->order('id', 'asc')->select();
        $this->assign('list', $list);
        $this->assign('title', '角色管理');
        return $this->fetch();
    }
    
    /**
     * 添加角色
     */
    public function addGroup()
    {
        if ($this->request->isPost()) {
            $data = [
                'title' => input('post.title', '', 'trim'),
                'description' => input('post.description', ''),
                'status' => input('post.status', 1, 'intval'),
                'rules' => input('post.rules', ''),
            ];
            
            if (empty($data['title'])) {
                return $this->ajaxError('角色名称不能为空');
            }
            
            $result = Db::name('auth_group')->insert($data);
            
            if ($result) {
                return $this->ajaxSuccess('添加成功');
            } else {
                return $this->ajaxError('添加失败');
            }
        }
        
        return $this->fetch();
    }
    
    /**
     * 编辑角色
     */
    public function editGroup()
    {
        $id = input('id', 0, 'intval');
        
        if ($this->request->isPost()) {
            $data = [
                'title' => input('post.title', '', 'trim'),
                'description' => input('post.description', ''),
                'status' => input('post.status', 1, 'intval'),
                'rules' => input('post.rules', ''),
            ];
            
            $result = Db::name('auth_group')->where(['id' => $id])->update($data);
            
            if ($result !== false) {
                return $this->ajaxSuccess('修改成功');
            } else {
                return $this->ajaxError('修改失败');
            }
        }
        
        $info = Db::name('auth_group')->find($id);
        $this->assign('info', $info);
        
        return $this->fetch();
    }
    
    /**
     * 删除角色
     */
    public function delGroup()
    {
        $id = input('post.id', 0, 'intval');
        
        if ($id == 1) {
            return $this->ajaxError('不能删除超级管理员角色');
        }
        
        $result = Db::name('auth_group')->where(['id' => $id])->delete();
        
        if ($result) {
            return $this->ajaxSuccess('删除成功');
        } else {
            return $this->ajaxError('删除失败');
        }
    }
    
    /**
     * 分配权限
     */
    public function giveRole()
    {
        $id = input('id', 0, 'intval');
        
        if ($this->request->isPost()) {
            $rules = input('post.rules', '');
            
            $result = Db::name('auth_group')->where(['id' => $id])->update(['rules' => $rules]);
            
            if ($result !== false) {
                return $this->ajaxSuccess('分配成功');
            } else {
                return $this->ajaxError('分配失败');
            }
        }
        
        $info = Db::name('auth_group')->find($id);
        $this->assign('info', $info);
        
        // 获取所有菜单
        $menuModel = model('AdminMenu');
        $menus = $menuModel->getMenuTree();
        $this->assign('menus', $menus);
        
        return $this->fetch();
    }
    
    /**
     * 谷歌验证绑定
     */
    public function google()
    {
        $admin = Db::name('admin')->find($this->adminInfo['uid']);
        
        if ($this->request->isPost()) {
            $googleCode = input('post.google_code', '');
            
            // 验证谷歌验证码
            $googleAuth = new \think\GoogleAuth();
            $secret = $admin['google_secret_key'];
            
            if (!$secret) {
                return $this->ajaxError('请先绑定谷歌验证器');
            }
            
            if (!$googleAuth->verifyCode($secret, $googleCode)) {
                return $this->ajaxError('验证码错误');
            }
            
            Session::set('google_auth', true);
            
            return $this->ajaxSuccess('验证成功', ['url' => url('admin/index/index')]);
        }
        
        $this->assign('google_secret', $admin['google_secret_key'] ?? '');
        return $this->fetch();
    }
    
    /**
     * 解绑谷歌验证
     */
    public function unbindGoogle()
    {
        if ($this->request->isPost()) {
            $googleCode = input('post.google_code', '');
            
            $admin = Db::name('admin')->find($this->adminInfo['uid']);
            
            $googleAuth = new \think\GoogleAuth();
            if (!$googleAuth->verifyCode($admin['google_secret_key'], $googleCode)) {
                return $this->ajaxError('验证码错误');
            }
            
            Db::name('admin')->where(['id' => $this->adminInfo['uid']])->update(['google_secret_key' => '']);
            Session::delete('google_auth');
            
            return $this->ajaxSuccess('解绑成功');
        }
        
        return $this->fetch();
    }
}
