<?php
// +----------------------------------------------------------------------
// | 管理员用户组权限模型
// +----------------------------------------------------------------------

namespace app\admin\model;

use think\Model;
use think\Db;

class AdminAuthGroupAccessModel extends Model
{
    protected $table = 'pay_admin_auth_group_access';
    
    /**
     * 获取用户所属规则列表
     * @param int $uid 用户ID
     * @return array
     */
    public function getUserRules($uid)
    {
        // 获取用户所属的用户组
        $groups = Db::name('admin_auth_group')
            ->alias('ag')
            ->join('pay_admin_auth_group_access aga', 'ag.id = aga.group_id', 'LEFT')
            ->where(['aga.uid' => $uid, 'ag.status' => 1])
            ->column('ag.rules');
        
        if (empty($groups)) {
            return [];
        }
        
        // 合并所有规则
        $ruleIds = [];
        foreach ($groups as $g) {
            if (!empty($g)) {
                $ruleIds = array_merge($ruleIds, explode(',', $g));
            }
        }
        
        $ruleIds = array_unique(array_filter($ruleIds));
        
        if (empty($ruleIds)) {
            return [];
        }
        
        // 获取规则详情
        $rules = Db::name('admin_menu')
            ->where(['id' => ['in', $ruleIds], 'status' => 1])
            ->order('sort asc, id asc')
            ->select();
        
        // 构建菜单树
        return $this->buildMenuTree($rules);
    }
    
    /**
     * 构建菜单树
     * @param array $list 菜单列表
     * @param int $pid 父级ID
     * @return array
     */
    protected function buildMenuTree($list, $pid = 0)
    {
        $tree = [];
        foreach ($list as $key => $value) {
            if ($value['pid'] == $pid) {
                $children = $this->buildMenuTree($list, $value['id']);
                if (!empty($children)) {
                    $value['children'] = $children;
                }
                $tree[] = $value;
            }
        }
        return $tree;
    }
    
    /**
     * 获取用户所属的用户组ID列表
     * @param int $uid 用户ID
     * @return array
     */
    public function getUserGroups($uid)
    {
        return Db::name('admin_auth_group_access')
            ->where(['uid' => $uid])
            ->column('group_id');
    }
    
    /**
     * 将用户添加到用户组
     * @param int $uid 用户ID
     * @param int|array $groupId 用户组ID
     * @return bool
     */
    public function addToGroup($uid, $groupId)
    {
        if (is_array($groupId)) {
            $data = [];
            foreach ($groupId as $gid) {
                $data[] = ['uid' => $uid, 'group_id' => $gid];
            }
            return $this->saveAll($data) !== false;
        } else {
            return $this->save(['uid' => $uid, 'group_id' => $groupId]) !== false;
        }
    }
    
    /**
     * 将用户从用户组移除
     * @param int $uid 用户ID
     * @param int|array $groupId 用户组ID
     * @return int
     */
    public function removeFromGroup($uid, $groupId)
    {
        $where = ['uid' => $uid];
        if (is_array($groupId)) {
            $where['group_id'] = ['in', $groupId];
        } else {
            $where['group_id'] = $groupId;
        }
        return Db::name('admin_auth_group_access')->where($where)->delete();
    }
}
