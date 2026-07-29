<?php
// +----------------------------------------------------------------------
// | 后台首页控制器
// +----------------------------------------------------------------------

namespace app\admin\controller;

class Index extends Base
{
    /**
     * 后台首页
     */
    public function index()
    {
        $withdraw = Db::name('websiteconfig')->where(['id' => 1])->value('withdraw');
        $this->assign('withdraw', $withdraw);
        
        return $this->fetch();
    }
    
    /**
     * 后台主页统计数据
     */
    public function main()
    {
        // 获取统计时间范围
        $todayBegin = date('Y-m-d') . ' 00:00:00';
        $todayEnd = date('Y-m-d') . ' 23:59:59';
        $beginThismonth = mktime(0, 0, 0, date('m'), 1, date('Y'));
        $endThismonth = mktime(23, 59, 59, date('m'), date('t'), date('Y'));
        
        // 使用订单模型进行统计
        $orderModel = new \app\common\model\OrderModel();
        
        // 今日统计数据
        $todayWhere = [
            'pay_applydate' => ['between', [strtotime($todayBegin), strtotime($todayEnd)]],
            'pay_status' => ['between', [1, 2]],
            'lock_status' => ['neq', 1],
        ];
        
        $todayStat = Db::name('order')
            ->where($todayWhere)
            ->field([
                'sum(`pay_amount`) as today_allordersum',
                'count(`id`) as today_allordercount',
                'sum(`pay_poundage`) as today_poundage'
            ])
            ->find();
        
        // 本月统计数据
        $monthWhere = [
            'pay_applydate' => ['between', [$beginThismonth, $endThismonth]],
            'pay_status' => ['between', [1, 2]],
            'lock_status' => ['neq', 1],
        ];
        
        $monthStat = Db::name('order')
            ->where($monthWhere)
            ->field([
                'sum(`pay_amount`) as month_allordersum',
                'count(`id`) as month_allordercount',
                'sum(`pay_poundage`) as month_poundage'
            ])
            ->find();
        
        // 今日提现统计
        $todayWithdrawWhere = [
            'sqdatetime' => ['between', [$todayBegin, $todayEnd]],
            'status' => ['between', [2, 3]],
        ];
        
        $todayWithdrawStat = Db::name('wttklist')
            ->where($todayWithdrawWhere)
            ->field([
                'sum(`tkmoney`) as today_withdraw_sum',
                'count(`id`) as today_withdraw_count',
                'sum(`sxfmoney`) as today_withdraw_fee'
            ])
            ->find();
        
        // 本月提现统计
        $monthWithdrawWhere = [
            'sqdatetime' => ['between', [date('Y-m-01 00:00:00'), date('Y-m-t 23:59:59')]],
            'status' => ['between', [2, 3]],
        ];
        
        $monthWithdrawStat = Db::name('wttklist')
            ->where($monthWithdrawWhere)
            ->field([
                'sum(`tkmoney`) as month_withdraw_sum',
                'count(`id`) as month_withdraw_count',
                'sum(`sxfmoney`) as month_withdraw_fee'
            ])
            ->find();
        
        // 用户统计
        $userStat = [
            'today_reg' => Db::name('member')->where(['regdatetime' => ['between', [strtotime($todayBegin), strtotime($todayEnd)]]])->count(),
            'month_reg' => Db::name('member')->where(['regdatetime' => ['between', [$beginThismonth, $endThismonth]]])->count(),
            'total' => Db::name('member')->count(),
            'active' => Db::name('member')->where(['status' => 1])->count(),
        ];
        
        // 通道统计
        $channelStat = [
            'total' => Db::name('channel')->where(['status' => 1])->count(),
            'active' => Db::name('channel_account')->where(['status' => 1])->count(),
        ];
        
        // 组合统计数据
        $stat = [
            // 订单统计
            'today_ordersum' => $todayStat['today_allordersum'] ?? 0,
            'today_ordercount' => $todayStat['today_allordercount'] ?? 0,
            'today_poundage' => $todayStat['today_poundage'] ?? 0,
            'month_ordersum' => $monthStat['month_allordersum'] ?? 0,
            'month_ordercount' => $monthStat['month_allordercount'] ?? 0,
            'month_poundage' => $monthStat['month_poundage'] ?? 0,
            
            // 提现统计
            'today_withdraw_sum' => $todayWithdrawStat['today_withdraw_sum'] ?? 0,
            'today_withdraw_count' => $todayWithdrawStat['today_withdraw_count'] ?? 0,
            'today_withdraw_fee' => $todayWithdrawStat['today_withdraw_fee'] ?? 0,
            'month_withdraw_sum' => $monthWithdrawStat['month_withdraw_sum'] ?? 0,
            'month_withdraw_count' => $monthWithdrawStat['month_withdraw_count'] ?? 0,
            'month_withdraw_fee' => $monthWithdrawStat['month_withdraw_fee'] ?? 0,
            
            // 用户统计
            'today_reg' => $userStat['today_reg'],
            'month_reg' => $userStat['month_reg'],
            'user_total' => $userStat['total'],
            'user_active' => $userStat['active'],
            
            // 通道统计
            'channel_total' => $channelStat['total'],
            'channel_active' => $channelStat['active'],
        ];
        
        // 近48小时订单统计
        $timeD = date("Y-m-d H", time() + 3599) . ":00:00";
        $listD = [
            'amount' => [],
            'total' => [],
            'rate' => [],
            'time' => [],
        ];
        
        for ($i = 48; $i > 0; $i--) {
            if ($i % 2 == 0) {
                $timeStart = strtotime($timeD) - $i * 3600;
                $timeEnd = strtotime($timeD) - ($i - 1) * 3600;
                
                $whereD = [
                    'pay_applydate' => ['between', [$timeStart, $timeEnd]],
                    'pay_status' => ['between', [1, 2]],
                    'lock_status' => ['eq', 0],
                ];
                
                $orderModel = new \app\common\model\OrderModel();
                $tableName = $orderModel->getRealTableName(date("Y-m-d H:i:s", $timeStart));
                
                $isTable = Db::query("SHOW TABLES LIKE '" . $tableName . "'");
                
                if ($isTable) {
                    $dataD = Db::table($tableName)
                        ->field([
                            'sum(`pay_amount`) amount',
                            'sum(`pay_poundage`) poundage',
                            'count(`id`) success_count'
                        ])
                        ->where($whereD)
                        ->find();
                    
                    $listD['amount'][$i] = $dataD['amount'] ?? 0;
                    $listD['total'][$i] = 0;
                    $listD['rate'][$i] = $dataD['poundage'] ?? 0;
                } else {
                    $listD['amount'][$i] = 0;
                    $listD['total'][$i] = 0;
                    $listD['rate'][$i] = 0;
                }
                
                $listD['time'][$i] = date('H', $timeStart);
            }
        }
        
        $listDStr = "'" . implode("','", $listD['time']) . "'";
        
        // 分配变量
        $this->assign('stat', $stat);
        $this->assign('list_d', $listD);
        $this->assign('list_d_str', $listDStr);
        
        if (request()->isAjax()) {
            return json([
                'status' => 1,
                'data' => [
                    'stat' => $stat,
                    'chart' => [
                        'amount' => array_values($listD['amount']),
                        'time' => array_values($listD['time']),
                    ]
                ]
            ]);
        }
        
        return $this->fetch();
    }
    
    /**
     * 清除缓存
     */
    public function clearCache()
    {
        $adminAuth = session('admin_auth');
        
        if ($adminAuth['groupid'] != 1) {
            return json(['status' => 0, 'msg' => '只有总管理员能操作！']);
        }
        
        // 清除运行时目录
        $runtimePath = ROOT_PATH . 'runtime/';
        $result = $this->delDir($runtimePath);
        
        if ($result) {
            return json(['status' => 1, 'msg' => '缓存清除成功！']);
        }
        
        return json(['status' => 0, 'msg' => '缓存清除失败！']);
    }
    
    /**
     * 递归删除目录
     */
    protected function delDir($dir)
    {
        if (!is_dir($dir)) {
            return false;
        }
        
        $handle = opendir($dir);
        while (($file = readdir($handle)) !== false) {
            if ($file != '.' && $file != '..') {
                $filePath = $dir . DIRECTORY_SEPARATOR . $file;
                if (is_dir($filePath)) {
                    $this->delDir($filePath);
                } else {
                    unlink($filePath);
                }
            }
        }
        closedir($handle);
        
        return rmdir($dir);
    }
    
    /**
     * MP3文件检查（用于语音提醒）
     */
    public function mp3file()
    {
        if (request()->isPost()) {
            $where = [
                'sqdatetime' => ['between', [date('Y-m-d H:i:s', time() - 600), date('Y-m-d H:i:s', time())]],
                'status' => ['eq', 0],
            ];
            
            $list = Db::name('wttklist')->field('id')->where($where)->order('id desc')->find();
            
            if ($list) {
                return json(['status' => 1]);
            }
        }
        
        return $this->fetch();
    }
}
