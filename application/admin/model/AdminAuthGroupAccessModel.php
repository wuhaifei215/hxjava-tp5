<?php
// +----------------------------------------------------------------------
// | 管理员权限组模型
// +----------------------------------------------------------------------

namespace app\admin\model;

use think\Model;
use think\Db;

class AdminAuthGroupAccessModel extends Model
{
    protected $name = 'admin_auth_group_access';
    
    /**
     * 获取用户权限规则
     */
    public function getUserRules($uid)
    {
        $admin = Db::name('admin')->find($uid);
        if (!$admin) {
            return [];
        }
        
        // 超级管理员
        if ($admin['groupid'] == 1) {
            $menuModel = model('AdminMenu');
            return $menuModel->getMenuTree();
        }
        
        // 获取用户角色
        $group = Db::name('auth_group')->find($admin['groupid']);
        if (!$group || empty($group['rules'])) {
            return [];
        }
        
        $rules = explode(',', $group['rules']);
        
        // 获取菜单
        $menuModel = model('AdminMenu');
        $allMenus = $menuModel->selectAllMenu();
        
        $userMenus = [];
        foreach ($allMenus as $menu) {
            if (in_array($menu['id'], $rules) && $menu['is_menu'] == 1) {
                $userMenus[] = $menu;
            }
        }
        
        return $this->buildTree($userMenus);
    }
    
    /**
     * 构建菜单树
     */
    protected function buildTree($menus, $pid = 0)
    {
        $tree = [];
        foreach ($menus as $menu) {
            if ($menu['pid'] == $pid) {
                $children = $this->buildTree($menus, $menu['id']);
                if ($children) {
                    $menu['children'] = $children;
                }
                $tree[] = $menu;
            }
        }
        return $tree;
    }
}
