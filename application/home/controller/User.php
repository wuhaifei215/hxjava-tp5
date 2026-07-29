<?php
// +----------------------------------------------------------------------
// | 商户后台用户控制器
// +----------------------------------------------------------------------

namespace app\home\controller;

use think\Db;
use think\Page;

class User extends Base
{
    /**
     * 商户首页
     */
    public function index()
    {
        $memberId = $this->getMemberId();
        
        // 获取用户信息
        $member = $this->member;
        
        // 获取余额信息
        $money = $this->money;
        
        // 获取今日统计
        $today = strtotime(date("Y-m-d"));
        $todayEnd = $today + 86400;
        
        // 今日订单
        $todayOrder = Db::name("order")
            ->where([
                "pay_memberid" => $memberId + 10000,
                "pay_applydate" => ["between", [$today, $todayEnd]],
                "pay_status" => ["in", [1, 2]],
            ])
            ->field("sum(`pay_amount`) as amount, count(`id`) as count")
            ->find();
        
        // 本月订单
        $monthStart = mktime(0, 0, 0, date("m"), 1, date("Y"));
        $monthEnd = mktime(23, 59, 59, date("m"), date("t"), date("Y"));
        
        $monthOrder = Db::name("order")
            ->where([
                "pay_memberid" => $memberId + 10000,
                "pay_applydate" => ["between", [$monthStart, $monthEnd]],
                "pay_status" => ["in", [1, 2]],
            ])
            ->field("sum(`pay_amount`) as amount, count(`id`) as count")
            ->find();
        
        // 今日代付
        $todayWithdraw = Db::name("wttklist")
            ->where([
                "userid" => $memberId,
                "sqdatetime" => ["between", [date("Y-m-d 00:00:00"), date("Y-m-d 23:59:59")]],
                "status" => ["in", [2, 3]],
            ])
            ->field("sum(`tkmoney`) as amount, count(`id`) as count")
            ->find();
        
        // 最近订单
        $recentOrders = Db::name("order")
            ->where(["pay_memberid" => $memberId + 10000])
            ->order("id desc")
            ->limit(10)
            ->select();
        
        $this->assign("todayOrder", $todayOrder);
        $this->assign("monthOrder", $monthOrder);
        $this->assign("todayWithdraw", $todayWithdraw);
        $this->assign("recentOrders", $recentOrders);
        
        return $this->fetch();
    }
    
    /**
     * 商户资料
     */
    public function profile()
    {
        $memberId = $this->getMemberId();
        
        if (request()->isPost()) {
            return $this->saveProfile();
        }
        
        $member = Db::name("member")->where(["id" => $memberId])->find();
        $member["mchid"] = $member["id"] + 10000;
        
        $this->assign("member", $member);
        
        return $this->fetch();
    }
    
    /**
     * 保存资料
     */
    protected function saveProfile()
    {
        $memberId = $this->getMemberId();
        
        $data = [
            "email" => input("post.email", "", "trim"),
            "mobile" => input("post.mobile", "", "trim"),
        ];
        
        // 验证邮箱唯一性
        if (!empty($data["email"])) {
            $exists = Db::name("member")
                ->where(["email" => $data["email"]])
                ->where(["id" => ["neq", $memberId]])
                ->count();
            
            if ($exists) {
                return json(["status" => 0, "msg" => "邮箱已被使用"]);
            }
        }
        
        $result = Db::name("member")->where(["id" => $memberId])->update($data);
        
        if ($result !== false) {
            return json(["status" => 1, "msg" => "保存成功"]);
        }
        
        return json(["status" => 0, "msg" => "保存失败"]);
    }
    
    /**
     * 修改密码
     */
    public function changePassword()
    {
        if (request()->isPost()) {
            return $this->doChangePassword();
        }
        
        return $this->fetch();
    }
    
    /**
     * 执行修改密码
     */
    protected function doChangePassword()
    {
        $memberId = $this->getMemberId();
        
        $oldPassword = input("post.oldpassword", "", "trim");
        $newPassword = input("post.newpassword", "", "trim");
        $confirmPassword = input("post.confirmpassword", "", "trim");
        
        // 验证旧密码
        $member = Db::name("member")->where(["id" => $memberId])->find();
        
        $oldHash = md5($oldPassword . $member["salt"]);
        if ($oldHash != $member["password"]) {
            return json(["status" => 0, "msg" => "原密码错误"]);
        }
        
        // 验证新密码
        if ($newPassword != $confirmPassword) {
            return json(["status" => 0, "msg" => "两次密码不一致"]);
        }
        
        if (strlen($newPassword) < 6) {
            return json(["status" => 0, "msg" => "密码长度不能少于6位"]);
        }
        
        // 更新密码
        $newSalt = rand(1000, 9999);
        $newHash = md5($newPassword . $newSalt);
        
        Db::name("member")->where(["id" => $memberId])->update([
            "password" => $newHash,
            "salt" => $newSalt,
        ]);
        
        // 清除登录状态，强制重新登录
        session("user_auth", null);
        session("user_auth_sign", null);
        
        return json(["status" => 1, "msg" => "密码修改成功，请重新登录"]);
    }
    
    /**
     * 修改支付密码
     */
    public function changePayPassword()
    {
        if (request()->isPost()) {
            $memberId = $this->getMemberId();
            
            $oldPassword = input("post.oldpassword", "", "trim");
            $newPassword = input("post.newpassword", "", "trim");
            $confirmPassword = input("post.confirmpassword", "", "trim");
            
            $member = Db::name("member")->where(["id" => $memberId])->find();
            
            // 如果没有设置过支付密码，跳过旧密码验证
            if (!empty($member["paypassword"])) {
                $oldHash = md5($oldPassword . $member["salt"]);
                if ($oldHash != $member["paypassword"]) {
                    return json(["status" => 0, "msg" => "原支付密码错误"]);
                }
            }
            
            if ($newPassword != $confirmPassword) {
                return json(["status" => 0, "msg" => "两次密码不一致"]);
            }
            
            $newHash = md5($newPassword . $member["salt"]);
            
            Db::name("member")->where(["id" => $memberId])->update([
                "paypassword" => $newHash,
            ]);
            
            return json(["status" => 1, "msg" => "支付密码修改成功"]);
        }
        
        return $this->fetch();
    }
    
    /**
     * API密钥
     */
    public function apiKey()
    {
        $memberId = $this->getMemberId();
        
        if (request()->isPost()) {
            $action = input("post.action", "");
            
            if ($action == "reset") {
                // 重置API密钥
                $newKey = random_str(32);
                Db::name("member")->where(["id" => $memberId])->update(["apikey" => $newKey]);
                return json(["status" => 1, "msg" => "API密钥已重置", "data" => $newKey]);
            }
        }
        
        $member = Db::name("member")->where(["id" => $memberId])->find();
        
        $this->assign("member", $member);
        
        return $this->fetch();
    }
    
    /**
     * 收款通道
     */
    public function channels()
    {
        $memberId = $this->getMemberId();
        
        // 获取已开通的通道
        $channels = Db::name("channel")
            ->alias("a")
            ->join("pay_product_user pu", "a.id = pu.channel")
            ->field("a.*, pu.status as user_status, pu.id as user_channel_id")
            ->where(["pu.userid" => $memberId, "a.status" => 1])
            ->select();
        
        $this->assign("channels", $channels);
        
        return $this->fetch();
    }
    
    /**
     * 资金记录
     */
    public function moneyLog()
    {
        $memberId = $this->getMemberId();
        
        $lx = input("lx", "");
        $startDate = input("startdate", "");
        $endDate = input("enddate", "");
        
        $where = ["userid" => $memberId];
        
        if ($lx !== "") {
            $where["lx"] = $lx;
        }
        
        if (!empty($startDate) && !empty($endDate)) {
            $where["datetime"] = ["between", [$startDate . " 00:00:00", $endDate . " 23:59:59"]];
        } elseif (!empty($startDate)) {
            $where["datetime"] = ["egt", $startDate . " 00:00:00"];
        }
        
        // 分页
        $page = input("page/d", 1);
        $limit = input("limit/d", 20);
        
        $moneychangeModel = new \app\common\model\MoneychangeModel();
        
        $count = 0;
        $list = [];
        
        if (!empty($where["datetime"])) {
            $options = $where;
            
            $count = $moneychangeModel->getCount($options);
            $list = $moneychangeModel->getOrderByDateRange("*", $options, ($page - 1) * $limit . "," . $limit, "id desc");
        }
        
        // 格式化
        foreach ($list as $k => $v) {
            $list[$k]["money"] = number_format($v["money"], 2, ".", "");
            $list[$k]["ymoney"] = number_format($v["ymoney"], 2, ".", "");
            $list[$k]["gmoney"] = number_format($v["gmoney"], 2, ".", "");
        }
        
        $this->assign("list", $list);
        $this->assign("page", new Page($count, $limit)->render());
        $this->assign("lx", $lx);
        $this->assign("startdate", $startDate);
        $this->assign("enddate", $endDate);
        
        return $this->fetch();
    }
    
    /**
     * 账户余额
     */
    public function balance()
    {
        $memberId = $this->getMemberId();
        
        $money = Db::name("money")->where(["userid" => $memberId])->find();
        
        $this->assign("money", $money);
        
        return $this->fetch();
    }
}
