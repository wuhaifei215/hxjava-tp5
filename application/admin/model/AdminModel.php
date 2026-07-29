<?php
// +----------------------------------------------------------------------
// | 管理员模型
// +----------------------------------------------------------------------

namespace app\admin\model;

use think\Model;
use think\Db;

class AdminModel extends Model
{
    protected $name = 'admin';
    protected $autoWriteTimestamp = false;
    
    /**
     * 用户登录
     * @param string $username 用户名
     * @param string $password 密码
     * @return array|false
     */
    public function login($username, $password)
    {
        $admin = $this->where(['username' => $username])->find();
        
        if (!$admin) {
            return ['code' => 0, 'msg' => '用户名不存在'];
        }
        
        if ($admin['password'] != md5($password . config('data_auth_key'))) {
            return ['code' => 0, 'msg' => '密码错误'];
        }
        
        if ($admin['status'] != 1) {
            return ['code' => 0, 'msg' => '账号已被禁用'];
        }
        
        // 生成会话随机标识
        $sessionRandom = random_str(32);
        $this->where(['id' => $admin['id']])->setField('session_random', $sessionRandom);
        
        // 更新最后登录时间
        $this->where(['id' => $admin['id']])->update(['lastlogintime' => time(), 'lastloginip' => get_client_ip()]);
        
        return [
            'code' => 1,
            'msg' => '登录成功',
            'data' => [
                'uid' => $admin['id'],
                'username' => $admin['username'],
                'groupid' => $admin['groupid'],
                'password' => $admin['password'],
                'session_random' => $sessionRandom,
            ]
        ];
    }
    
    /**
     * 创建会话数据
     * @param array $admin 管理员信息
     * @return array
     */
    public function createAuthSession($admin)
    {
        $sessionRandom = random_str(32);
        
        $authData = [
            'uid' => $admin['id'],
            'username' => $admin['username'],
            'groupid' => $admin['groupid'],
            'password' => $admin['password'],
            'session_random' => $sessionRandom,
            'expire_time' => time() + 7200,
        ];
        
        // 更新session_random
        $this->where(['id' => $admin['id']])->setField('session_random', $sessionRandom);
        
        return $authData;
    }
    
    /**
     * 修改密码
     * @param int $uid 用户ID
     * @param string $oldPassword 旧密码
     * @param string $newPassword 新密码
     * @return array
     */
    public function changePassword($uid, $oldPassword, $newPassword)
    {
        $admin = $this->find($uid);
        
        if (!$admin) {
            return ['code' => 0, 'msg' => '用户不存在'];
        }
        
        if ($admin['password'] != md5($oldPassword . config('data_auth_key'))) {
            return ['code' => 0, 'msg' => '旧密码错误'];
        }
        
        $data['password'] = md5($newPassword . config('data_auth_key'));
        
        if ($this->where(['id' => $uid])->update($data)) {
            return ['code' => 1, 'msg' => '密码修改成功'];
        }
        
        return ['code' => 0, 'msg' => '密码修改失败'];
    }
    
    /**
     * 重置密码
     * @param int $uid 用户ID
     * @param string $newPassword 新密码
     * @return array
     */
    public function resetPassword($uid, $newPassword)
    {
        $data['password'] = md5($newPassword . config('data_auth_key'));
        
        if ($this->where(['id' => $uid])->update($data)) {
            return ['code' => 1, 'msg' => '密码重置成功'];
        }
        
        return ['code' => 0, 'msg' => '密码重置失败'];
    }
}
