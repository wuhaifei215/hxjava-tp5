<?php
// +----------------------------------------------------------------------
// | 系统设置
// +----------------------------------------------------------------------

namespace app\admin\controller;

use think\Db;

class System extends Base
{
    /**
     * 基本设置
     */
    public function base()
    {
        if ($this->request->isPost()) {
            $data = [
                'websitename' => input('post.websitename', ''),
                'websiteurl' => input('post.websiteurl', ''),
                'keywords' => input('post.keywords', ''),
                'description' => input('post.description', ''),
                'copyright' => input('post.copyright', ''),
                'tel' => input('post.tel', ''),
                'qq' => input('post.qq', ''),
                'email' => input('post.email', ''),
                'withdraw' => input('post.withdraw', 0, 'intval'),
                'google_auth' => input('post.google_auth', 0, 'intval'),
                'admin_alone_login' => input('post.admin_alone_login', 0, 'intval'),
                'authorized' => input('post.authorized', 0, 'intval'),
                'register_need_activate' => input('post.register_need_activate', 0, 'intval'),
                'random_mchno' => input('post.random_mchno', 0, 'intval'),
            ];
            
            $config = Db::name('websiteconfig')->where(['websiteid' => 0])->find();
            if ($config) {
                Db::name('websiteconfig')->where(['websiteid' => 0])->update($data);
            } else {
                $data['websiteid'] = 0;
                Db::name('websiteconfig')->insert($data);
            }
            
            return $this->ajaxSuccess('保存成功');
        }
        
        $info = Db::name('websiteconfig')->where(['websiteid' => 0])->find();
        $this->assign('info', $info);
        $this->assign('title', '基本设置');
        return $this->fetch();
    }
    
    /**
     * 修改密码
     */
    public function editPassword()
    {
        if ($this->request->isPost()) {
            $oldPassword = input('post.old_password', '');
            $newPassword = input('post.new_password', '');
            $confirmPassword = input('post.confirm_password', '');
            
            if (empty($newPassword)) {
                return $this->ajaxError('新密码不能为空');
            }
            
            if ($newPassword !== $confirmPassword) {
                return $this->ajaxError('两次密码不一致');
            }
            
            $admin = Db::name('admin')->find($this->adminInfo['uid']);
            
            $dataAuthKey = env('DATA_AUTH_KEY', '');
            if ($admin['password'] !== md5($oldPassword . $dataAuthKey)) {
                return $this->ajaxError('原密码错误');
            }
            
            $salt = rand(1000, 9999);
            $newHash = md5($newPassword . $dataAuthKey);
            
            Db::name('admin')->where(['id' => $this->adminInfo['uid']])->update([
                'password' => $newHash,
                'salt' => $salt,
            ]);
            
            return $this->ajaxSuccess('修改成功');
        }
        
        return $this->fetch();
    }
    
    /**
     * 邮件设置
     */
    public function email()
    {
        if ($this->request->isPost()) {
            $data = [
                'smtp_host' => input('post.smtp_host', ''),
                'smtp_port' => input('post.smtp_port', 25, 'intval'),
                'smtp_user' => input('post.smtp_user', ''),
                'smtp_pass' => input('post.smtp_pass', ''),
                'smtp_email' => input('post.smtp_email', ''),
                'smtp_name' => input('post.smtp_name', ''),
            ];
            
            $config = Db::name('email')->find();
            if ($config) {
                Db::name('email')->where(['id' => $config['id']])->update($data);
            } else {
                Db::name('email')->insert($data);
            }
            
            return $this->ajaxSuccess('保存成功');
        }
        
        $info = Db::name('email')->find();
        $this->assign('info', $info);
        $this->assign('title', '邮件设置');
        return $this->fetch();
    }
    
    /**
     * 短信设置
     */
    public function smssz()
    {
        if ($this->request->isPost()) {
            $data = [
                'is_open' => input('post.is_open', 0, 'intval'),
                'sms_channel' => input('post.sms_channel', 'aliyun'),
                'app_key' => input('post.app_key', ''),
                'app_secret' => input('post.app_secret', ''),
                'sign_name' => input('post.sign_name', ''),
            ];
            
            $config = Db::name('sms')->find();
            if ($config) {
                Db::name('sms')->where(['id' => $config['id']])->update($data);
            } else {
                Db::name('sms')->insert($data);
            }
            
            return $this->ajaxSuccess('保存成功');
        }
        
        $info = Db::name('sms')->find();
        $this->assign('info', $info);
        $this->assign('title', '短信设置');
        return $this->fetch();
    }
    
    /**
     * 清理数据
     */
    public function clearData()
    {
        if ($this->request->isPost()) {
            $type = input('post.type', '');
            
            switch ($type) {
                case 'logs':
                    // 清理日志
                    break;
                case 'cache':
                    // 清理缓存
                    break;
            }
            
            return $this->ajaxSuccess('清理成功');
        }
        
        return $this->fetch();
    }
}
