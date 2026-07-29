<?php
// +----------------------------------------------------------------------
// | Auth 权限认证类
// +----------------------------------------------------------------------

namespace app\common;

use think\Db;
use think\Session;

class Auth
{
    /**
     * 默认配置
     */
    protected $config = [
        'auth_on' => 1,                      // 权限认证开关
        'auth_type' => 1,                     // 认证方式（1=实时认证，2=登录认证）
        'auth_group' => 'admin_auth_group',        // 用户组数据表名
        'auth_group_access' => 'admin_auth_group_access', // 用户-组关系表
        'auth_rule' => 'admin_menu',        // 权限规则表
        'auth_user' => 'admin',             // 用户表
    ];

    /**
     * 检查权限
     * @param string $name 规则名称
     * @param int $uid 用户ID
     * @param int $type 认证类型
     * @param string $mode 执行模式
     * @param int $uid 认证类型
     * @return bool
     */
    public function check($name, $uid, $type = 1, $mode = 'url', $uid = 0)
    {
        // 如果关闭了权限认证，直接返回true
        if (!isset($this->config['auth_on']) || !$this->config['auth_on']) {
            return true;
        }
        
        // 获取用户所属的规则ID列表
        $authList = $this->getAuthList($uid, $type);
        
        if (empty($authList)) {
            return false;
        }
        
        // 检查规则名称是否在列表中
        if (in_array(strtolower($name), array_map('strtolower', $authList))) {
            return true;
        }
        
        return false;
    }

    /**
     * 获取用户权限列表
     * @param int $uid 用户ID
     * @param int $type 认证类型
     * @return array
     */
    public function getAuthList($uid, $type = 1)
    {
        static $_authList = [];
        
        // 缓存键名
        $cacheKey = 'auth_list_' . $uid . '_' . $type;
        
        if (isset($_authList[$cacheKey])) {
            return $_authList[$cacheKey];
        }
        
        // 查询用户所属的用户组
        $groups = Db::name($this->config['auth_group_access'])
            ->alias('aga')
            ->join($this->config['auth_group'] . ' ag', 'aga.group_id = ag.id', 'LEFT')
            ->where(['aga.uid' => $uid, 'ag.status' => 1])
            ->column('ag.rules');
        
        if (empty($groups)) {
            $_authList[$cacheKey] = [];
            return [];
        }
        
        // 合并所有用户组的规则
        $rules = [];
        foreach ($groups as $g) {
            if (!empty($g)) {
                $rules = array_merge($rules, explode(',', $g));
            }
        }
        
        $rules = array_unique(array_filter($rules));
        
        // 查询规则详情
        if (!empty($rules)) {
            $where = [
                'id' => ['in', $rules],
                'status' => 1,
            ];
            
            $rules = Db::name($this->config['auth_rule'])
                ->where($where)
                ->column('name');
        }
        
        $_authList[$cacheKey] = $rules ?: [];
        
        return $_authList[$cacheKey];
    }

    /**
     * 获取用户所属的用户组信息
     * @param int $uid 用户ID
     * @return array
     */
    public function getGroups($uid)
    {
        static $groups = [];
        
        if (isset($groups[$uid])) {
            return $groups[$uid];
        }
        
        $groups[$uid] = Db::name($this->config['auth_group_access'])
            ->alias('aga')
            ->join($this->config['auth_group'] . ' ag', 'aga.group_id = ag.id', 'LEFT')
            ->where(['aga.uid' => $uid, 'ag.status' => 1])
            ->select();
        
        return $groups[$uid];
    }

    /**
     * 获取用户菜单
     * @param int $uid 用户ID
     * @return array
     */
    public function getMenus($uid)
    {
        // 获取用户权限列表
        $authList = $this->getAuthList($uid);
        
        if (empty($authList)) {
            return [];
        }
        
        // 查询菜单
        $menus = Db::name($this->config['auth_rule'])
            ->where(['id' => ['in', $authList], 'type' => 1, 'status' => 1])
            ->order('sort asc')
            ->select();
        
        return $menus;
    }
}

/**
 * 判断是否登录
 */
function is_login()
{
    $user = session('admin_auth');
    return isset($user['uid']) ? $user['uid'] : 0;
}

/**
 * 判断是否是超级管理员
 */
function is_rootAdministrator()
{
    $user = session('admin_auth');
    if (empty($user)) {
        return false;
    }
    
    // 假设 groupid = 1 为超级管理员
    return isset($user['groupid']) && $user['groupid'] == 1;
}
