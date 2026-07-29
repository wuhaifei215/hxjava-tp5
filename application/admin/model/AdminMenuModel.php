<?php
// +----------------------------------------------------------------------
// | 管理员菜单模型
// +----------------------------------------------------------------------

namespace app\admin\model;

use think\Model;

class AdminMenuModel extends Model
{
    protected $name = 'admin_menu';
    
    /**
     * 获取所有菜单
     */
    public function selectAllMenu()
    {
        return $this->order('sort', 'asc')->select();
    }
    
    /**
     * 根据ID获取菜单
     */
    public function selectMenuById($id)
    {
        return $this->find($id);
    }
    
    /**
     * 添加菜单
     */
    public function addAdminMenu($data)
    {
        $menuName = $data['controller'] . '/' . $data['action'];
        $data['menu_name'] = $menuName;
        unset($data['controller'], $data['action']);
        
        $result = $this->insert($data);
        
        if ($result) {
            // 同时添加到auth_rule
            Db::name('auth_rule')->insert([
                'name' => $menuName,
                'title' => $data['title'],
                'type' => 1,
                'status' => 1,
            ]);
        }
        
        return $result;
    }
    
    /**
     * 编辑菜单
     */
    public function editAdminMenu($data)
    {
        $id = $data['id'];
        unset($data['id']);
        
        $menuName = $data['controller'] . '/' . $data['action'];
        $data['menu_name'] = $menuName;
        unset($data['controller'], $data['action']);
        
        $result = $this->where(['id' => $id])->update($data);
        
        // 更新auth_rule
        Db::name('auth_rule')->where(['name' => $menuName])->update([
            'title' => $data['title'],
        ]);
        
        return $result;
    }
    
    /**
     * 检查菜单是否存在
     */
    public function isExistOpt($controller, $action, $excludeId = 0)
    {
        $menuName = $controller . '/' . $action;
        
        $where = ['menu_name' => $menuName];
        if ($excludeId) {
            $where['id'] = ['neq', $excludeId];
        }
        
        return $this->where($where)->find();
    }
    
    /**
     * 是否二级菜单
     */
    public function isSecondaryMenu($pid)
    {
        $parent = $this->find($pid);
        return $parent && $parent['pid'] > 0;
    }
    
    /**
     * 是否存在子菜单
     */
    public function isExistSonMenu($id)
    {
        return $this->where(['pid' => $id])->find();
    }
    
    /**
     * 获取菜单树
     */
    public function getMenuTree($pid = 0)
    {
        $menus = $this->where(['pid' => $pid])->order('sort', 'asc')->select();
        
        foreach ($menus as &$menu) {
            $children = $this->getMenuTree($menu['id']);
            if ($children) {
                $menu['children'] = $children;
            }
        }
        
        return $menus;
    }
    
    /**
     * 获取三级操作
     */
    public function selectOpt($id)
    {
        $menu = $this->find($id);
        if (!$menu) {
            return [];
        }
        
        return $this->where(['pid' => $id])->select();
    }
}
