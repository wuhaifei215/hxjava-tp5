<?php
// +----------------------------------------------------------------------
// | 管理员模型
// +----------------------------------------------------------------------

namespace app\admin\model;

use think\Model;

class AdminModel extends Model
{
    protected $name = 'Admin';
    
    /**
     * 获取管理员信息
     */
    public function getInfo($id)
    {
        return $this->find($id);
    }
    
    /**
     * 根据用户名获取
     */
    public function getByUsername($username)
    {
        return $this->where(['username' => $username])->find();
    }
    
    /**
     * 验证密码
     */
    public function verifyPassword($id, $password)
    {
        $admin = $this->find($id);
        if (!$admin) {
            return false;
        }
        return md5($password . $admin['salt']) === $admin['password'];
    }
    
    /**
     * 修改密码
     */
    public function changePassword($id, $newPassword)
    {
        $salt = rand(1000, 9999);
        $password = md5($newPassword . $salt);
        return $this->where(['id' => $id])->update([
            'password' => $password,
            'salt' => $salt,
        ]);
    }
}
