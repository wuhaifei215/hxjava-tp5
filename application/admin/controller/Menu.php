<?php
// +----------------------------------------------------------------------
// | 菜单管理
// +----------------------------------------------------------------------

namespace app\admin\controller;

use think\Db;

class Menu extends Base
{
    /**
     * 菜单列表
     */
    public function index()
    {
        $menuModel = model('AdminMenu');
        $menu = $menuModel->selectAllMenu();
        $menu = get_column($menu);
        
        foreach ($menu as $key => $item) {
            list($controller, $action) = explode('/', $item['menu_name']);
            $menu[$key]['controller'] = $controller;
            $menu[$key]['action'] = $action;
        }
        
        $this->assign('menu', $menu);
        $this->assign('title', '菜单管理');
        return $this->fetch();
    }
    
    /**
     * 添加菜单
     */
    public function addMenu()
    {
        $menuModel = model('AdminMenu');
        $pid = input('pid', 0, 'intval');
        
        if ($this->request->isPost()) {
            $data = input('post.');
            
            if ($pid) {
                $data['is_menu'] = $menuModel->isSecondaryMenu($pid) ? 0 : 1;
                $data['pid'] = $pid;
            } else {
                $data['is_menu'] = 1;
            }
            
            if ($menuModel->isExistOpt($data['controller'], $data['action'])) {
                return $this->ajaxError('该菜单已存在');
            }
            
            $res = $menuModel->addAdminMenu($data);
            return $this->ajaxReturn(['status' => $res ? 1 : 0]);
        }
        
        $this->assign('id', $pid);
        return $this->fetch();
    }
    
    /**
     * 编辑菜单
     */
    public function editMenu()
    {
        $menuModel = model('AdminMenu');
        $id = input('id', 0, 'intval');
        
        if ($this->request->isPost()) {
            $data = input('post.');
            
            if ($menuModel->isExistOpt($data['controller'], $data['action'], $data['id'])) {
                return $this->ajaxError('该菜单已存在');
            }
            
            $result = $menuModel->editAdminMenu($data);
            
            if ($result !== false) {
                return $this->ajaxSuccess('更新成功');
            } else {
                return $this->ajaxError('更新失败');
            }
        }
        
        $menuInfo = $menuModel->selectMenuById($id);
        $this->assign('menu_info', $menuInfo);
        $this->assign('opt', explode('/', $menuInfo['menu_name']));
        
        return $this->fetch();
    }
    
    /**
     * 删除菜单
     */
    public function delMenu()
    {
        $id = input('post.id', 0, 'intval');
        $menuModel = model('AdminMenu');
        
        if ($menuModel->isExistSonMenu($id)) {
            return $this->ajaxError('存在子菜单未删除');
        }
        
        $res = Db::name('auth_rule')->where(['id' => $id])->delete();
        
        return $this->ajaxReturn(['status' => $res ? 1 : 0]);
    }
    
    /**
     * 查看三级操作
     */
    public function viewOpt()
    {
        $id = input('get.id', 0, 'intval');
        $menuModel = model('AdminMenu');
        
        $opts = $menuModel->selectOpt($id);
        
        if (!count($opts)) {
            return $this->ajaxError('该菜单还未添加任何操作');
        }
        
        $this->assign('opts', $opts);
        return $this->fetch();
    }
}
