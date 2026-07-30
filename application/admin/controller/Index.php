<?php
// +----------------------------------------------------------------------
// | 后台首页控制器
// +----------------------------------------------------------------------

namespace app\admin\controller;

use think\facade\Db;
use app\common\model\Order;
use app\common\model\Wttklist;

/**
 * 后台首页控制器
 */
class Index extends Base
{
    // 无需权限的方法
    protected $noAuthActions = ['index', 'dashboard', 'welcome'];
    
    /**
     * 后台首页
     */
    public function index()
    {
        return $this->fetch();
    }
    
    /**
     * 控制台
     */
    public function dashboard()
    {
        $today = date('Y-m-d');
        $yesterday = date('Y-m-d', strtotime('-1 day'));
        
        // 今日订单统计
        $orderModel = new Order();
        
        // 今日充值订单
        $todayRecharge = $orderModel->getOrderByDateRange([
            'start_date' => $today,
            'end_date' => $today,
            'pay_status' => ['in', [1, 2]],
            't' => 0, // T+0
        ], 'COUNT(*) as total, SUM(pay_amount) as amount');
        
        // 今日充值金额
        $todayRechargeAmount = 0;
        $todayRechargeCount = 0;
        foreach ($todayRecharge as $item) {
            $todayRechargeCount += $item['total'] ?? 0;
            $todayRechargeAmount += $item['amount'] ?? 0;
        }
        
        // 今日代付
        $wttkModel = new Wttklist();
        $todayPayment = $wttkModel->getOrderByDateRange([
            'start_date' => $today,
            'end_date' => $today,
            'status' => 2,
        ], 'COUNT(*) as total, SUM(tkmoney) as amount');
        
        $todayPaymentAmount = 0;
        $todayPaymentCount = 0;
        foreach ($todayPayment as $item) {
            $todayPaymentCount += $item['total'] ?? 0;
            $todayPaymentAmount += $item['amount'] ?? 0;
        }
        
        // 商户统计
        $memberCount = Db::name('member')->count();
        $activeMemberToday = Db::name('member')
            ->whereTime('regdatetime', 'today')
            ->count();
        
        // 通道统计
        $channelCount = Db::name('channel')->where('status', 1)->count();
        
        // 待处理代付
        $pendingPayment = $wttkModel->getOrderByDateRange([
            'status' => 0,
        ], 'COUNT(*) as total');
        
        $pendingPaymentCount = 0;
        foreach ($pendingPayment as $item) {
            $pendingPaymentCount += $item['total'] ?? 0;
        }
        
        // 近7天订单趋势
        $weekTrend = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-{$i} day"));
            $dateShort = date('m-d', strtotime("-{$i} day"));
            
            $result = $orderModel->getOrderByDateRange([
                'start_date' => $date,
                'end_date' => $date,
            ], "DATE(FROM_UNIXTIME(pay_applydate)) as date, COUNT(*) as count, SUM(pay_amount) as amount");
            
            $weekTrend['date'][] = $dateShort;
            $weekTrend['count'][] = $result[0]['count'] ?? 0;
            $weekTrend['amount'][] = $result[0]['amount'] ?? 0;
        }
        
        // 最近订单
        $recentOrders = $orderModel->getOrderByDateRange([
            'start_date' => $today,
            'end_date' => $today,
        ], '*', 10, 'id DESC');
        
        // 代付成功率
        $paymentSuccessRate = 0;
        $paymentTotal = $wttkModel->getOrderByDateRange([
            'start_date' => $today,
            'end_date' => $today,
        ], 'COUNT(*) as total');
        
        $paymentTotalCount = 0;
        foreach ($paymentTotal as $item) {
            $paymentTotalCount = $item['total'] ?? 0;
        }
        
        if ($paymentTotalCount > 0) {
            $paymentSuccessRate = round(($todayPaymentCount / $paymentTotalCount) * 100, 2);
        }
        
        $this->assign('todayRechargeAmount', $todayRechargeAmount);
        $this->assign('todayRechargeCount', $todayRechargeCount);
        $this->assign('todayPaymentAmount', $todayPaymentAmount);
        $this->assign('todayPaymentCount', $todayPaymentCount);
        $this->assign('memberCount', $memberCount);
        $this->assign('activeMemberToday', $activeMemberToday);
        $this->assign('channelCount', $channelCount);
        $this->assign('pendingPaymentCount', $pendingPaymentCount);
        $this->assign('weekTrend', json_encode($weekTrend));
        $this->assign('recentOrders', $recentOrders);
        $this->assign('paymentSuccessRate', $paymentSuccessRate);
        
        return $this->fetch();
    }
    
    /**
     * 欢迎页
     */
    public function welcome()
    {
        // 系统信息
        $info = [
            'php_version' => PHP_VERSION,
            'mysql_version' => Db::query('SELECT VERSION() as v')[0]['v'] ?? 'unknown',
            'think_version' => '5.1',
            'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'unknown',
            'upload_max_filesize' => ini_get('upload_max_filesize'),
            'max_execution_time' => ini_get('max_execution_time') . 's',
        ];
        
        $this->assign('info', $info);
        
        return $this->fetch();
    }
    
    /**
     * 修改密码
     */
    public function changePassword()
    {
        if ($this->request->isPost()) {
            $oldPassword = input('post.old_password/s', '');
            $newPassword = input('post.new_password/s', '');
            $confirmPassword = input('post.confirm_password/s', '');
            
            if (empty($oldPassword) || empty($newPassword)) {
                return $this->error('密码不能为空');
            }
            
            if ($newPassword !== $confirmPassword) {
                return $this->error('两次密码输入不一致');
            }
            
            if (strlen($newPassword) < 6) {
                return $this->error('密码长度不能少于6位');
            }
            
            // 验证旧密码
            $admin = Db::name('admin')
                ->where('id', $this->adminInfo['uid'])
                ->find();
            
            $passwordHash = md5($oldPassword . $admin['salt']);
            if ($passwordHash !== $admin['password']) {
                return $this->error('原密码错误');
            }
            
            // 更新密码
            $newSalt = mt_rand(1000, 9999);
            $newPasswordHash = md5($newPassword . $newSalt);
            
            Db::name('admin')
                ->where('id', $this->adminInfo['uid'])
                ->update([
                    'password' => $newPasswordHash,
                    'salt' => $newSalt,
                    'update_time' => time(),
                ]);
            
            // 退出登录
            Session::delete('admin_auth');
            Session::delete('admin_auth_sign');
            
            return $this->success('密码修改成功，请重新登录');
        }
        
        return $this->fetch();
    }
    
    /**
     * 清理缓存
     */
    public function clearCache()
    {
        if ($this->request->isPost()) {
            // 清理运行时缓存
            $runtimePath = ROOT_PATH . 'runtime' . DIRECTORY_SEPARATOR;
            
            $cleared = 0;
            if (is_dir($runtimePath)) {
                $files = glob($runtimePath . '*');
                foreach ($files as $file) {
                    if (is_dir($file)) {
                        array_map('unlink', glob($file . DIRECTORY_SEPARATOR . '*'));
                        @rmdir($file);
                    } else {
                        @unlink($file);
                    }
                    $cleared++;
                }
            }
            
            // 清理缓存
            cache(null);
            
            return $this->success("清理成功，共清理 {$cleared} 个文件");
        }
        
        return $this->error('请求方式错误');
    }
}
