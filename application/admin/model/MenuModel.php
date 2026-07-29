<?php
// +----------------------------------------------------------------------
// | 菜单模型
// +----------------------------------------------------------------------

namespace app\admin\model;

use think\Model;

class MenuModel extends Model
{
    protected $name = 'AdminMenu';
    
    /**
     * 获取所有菜单
     */
    public function getAllMenus()
    {
        return $this->order('sort', 'asc')->select();
    }
    
    /**
     * 获取菜单树
     */
    public function getMenuTree($pid = 0)
    {
        $menus = $this->where(['pid' => $pid, 'status' => 1])
            ->order('sort', 'asc')
            ->select();
        
        foreach ($menus as &$menu) {
            $children = $this->getMenuTree($menu['id']);
            if ($children) {
                $menu['children'] = $children;
            }
        }
        
        return $menus;
    }
    
    /**
     * 根据角色获取菜单
     */
    public function getMenusByRole($roleId)
    {
        $role = Db::name('AuthGroup')->find($roleId);
        if (!$role || empty($role['rules'])) {
            return [];
        }
        
        $rules = explode(',', $role['rules']);
        return $this->where([
            'id' => ['in', $rules],
            'status' => 1,
        ])
            ->where('pid', '>', 0)
            ->order('sort', 'asc')
            ->select();
    }
}
