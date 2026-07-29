<?php
// +----------------------------------------------------------------------
// | 用户管理控制器
// +----------------------------------------------------------------------

namespace app\admin\controller;

use think\Db;
use think\Page;

class User extends Base
{
    /**
     * 用户列表
     */
    public function index()
    {
        // 获取查询参数
        $groupid = input('groupid', '', 'trim');
        $username = input('username', '', 'trim');
        $status = input('status', '', 'trim');
        $authorized = input('authorized', '', 'trim');
        $parentid = input('parentid', '', 'trim');
        $regdatetime = input('regdatetime', '', 'trim');
        $currency = input('currency', config('default_country'), 'trim');
        $agency_id = input('agency_id', '', 'trim');
        
        // 构建查询条件
        $where = [];
        
        if ($groupid !== '') {
            $where['groupid'] = $groupid != 1 ? $groupid : ['neq', 4];
        }
        
        if (!empty($username)) {
            if (!is_numeric($username)) {
                $where['username'] = ['like', '%' . $username . '%'];
            } elseif (intval($username) - 10000 > 0) {
                $where['id'] = intval($username) - 10000;
            }
        }
        
        if ($currency !== '0') {
            $where['currency'] = $currency;
        }
        
        if ($agency_id !== '') {
            $where['agency_id'] = $agency_id;
        }
        
        if ($status !== '') {
            $where['status'] = $status;
        }
        
        if ($authorized !== '') {
            $where['authorized'] = $authorized;
        }
        
        if (!empty($parentid)) {
            if (!is_numeric($parentid)) {
                $pid = Db::name('member')->where(['username' => $parentid])->value('id');
                $where['parentid'] = $pid;
            } else {
                $where['parentid'] = $parentid;
            }
        }
        
        if ($regdatetime) {
            list($starttime, $endtime) = explode('|', $regdatetime);
            $where['regdatetime'] = ['between', [strtotime($starttime), strtotime($endtime ?: $starttime)]];
        }
        
        // 分页参数
        $page = input('page/d', 1);
        $limit = input('limit/d', 50);
        $limit = max(10, min(100, $limit));
        
        // 查询数据
        $count = Db::name('member')->where($where)->count();
        $list = Db::name('member')
            ->where($where)
            ->page($page, $limit)
            ->order('regdatetime desc')
            ->select();
        
        // 处理数据
        foreach ($list as $k => $v) {
            // 用户组名称
            $list[$k]['groupname'] = $this->groupId[$v['groupid']] ?? '未知';
            
            // 投诉冻结金额
            $deposit = \app\pay\model\ComplaintsDepositModel::getComplaintsDeposit($v['id']);
            $list[$k]['complaintsDeposit'] = number_format($deposit['complaintsDeposit'] ?? 0, 2, '.', '');
            $list[$k]['complaintsDepositPaused'] = number_format($deposit['complaintsDepositPaused'] ?? 0, 2, '.', '');
            
            // 通道信息
            $payChannels = Db::name('channel')
                ->alias('a')
                ->join('pay_product_user pu', 'a.id = pu.channel')
                ->where(['pu.userid' => $v['id'], 'pu.status' => 1, 'a.currency' => $v['currency']])
                ->column('a.title');
            $list[$k]['tongdao'] = implode(', ', $payChannels);
            
            // 代付通道
            $dfChannels = Db::name('pay_for_another')
                ->alias('a')
                ->join('pay_user_pay_for_another upa', 'a.id = upa.channel')
                ->where(['upa.userid' => $v['id'], 'a.status' => 1, 'a.currency' => $v['currency']])
                ->column('a.title');
            $list[$k]['dftongdao'] = implode(', ', $dfChannels);
            
            // 代理信息
            if ($v['agency_id']) {
                $agency = Db::name('agency')->where(['id' => $v['agency_id'], 'currency' => $v['currency']])->find();
                $list[$k]['agency'] = $agency['username'] ?? '';
            } else {
                $list[$k]['agency'] = '';
            }
            
            // 商户号
            $list[$k]['mchid'] = $v['id'] + 10000;
        }
        
        // 获取通道列表
        $channels = Db::name('channel')->where(['status' => 1])->field('id,code,title,paytype,status,currency')->select();
        
        // 获取国家列表
        $country = Db::name('country')->select();
        
        // 获取代理列表
        $agency = Db::name('agency')->select();
        
        // 模板赋值
        $this->assign('channels', json_encode($channels));
        $this->assign('channellist', $channels);
        $this->assign('country', $country);
        $this->assign('agency', $agency);
        $this->assign('list', $list);
        $this->assign('page', new Page($count, $limit)->render());
        $this->assign('limit', $limit);
        
        // 查询条件回显
        $this->assign('groupid', $groupid);
        $this->assign('username', $username);
        $this->assign('status', $status);
        $this->assign('authorized', $authorized);
        $this->assign('parentid', $parentid);
        $this->assign('regdatetime', $regdatetime);
        $this->assign('currency', $currency);
        $this->assign('agency_id', $agency_id);
        
        return $this->fetch();
    }
    
    /**
     * 用户详情
     */
    public function detail()
    {
        $id = input('id/d', 0);
        
        if (!$id) {
            $this->error('参数错误');
        }
        
        // 获取用户信息
        $user = Db::name('member')->where(['id' => $id])->find();
        
        if (!$user) {
            $this->error('用户不存在');
        }
        
        // 获取用户组名称
        $user['groupname'] = $this->groupId[$user['groupid']] ?? '未知';
        
        // 获取余额信息
        $money = Db::name('money')->where(['userid' => $id])->find();
        $user = array_merge($user, $money ?? []);
        
        // 获取商户通道
        $channels = Db::name('channel')
            ->alias('a')
            ->join('pay_product_user pu', 'a.id = pu.channel')
            ->field('a.*, pu.status as user_status')
            ->where(['pu.userid' => $id])
            ->select();
        
        // 获取最近订单
        $recentOrders = Db::name('order')
            ->where(['pay_memberid' => $id + 10000])
            ->order('id desc')
            ->limit(10)
            ->select();
        
        // 获取登录记录
        $loginRecords = Db::name('loginrecord')
            ->where(['userid' => $id, 'type' => 2])
            ->order('id desc')
            ->limit(10)
            ->select();
        
        $this->assign('user', $user);
        $this->assign('channels', $channels);
        $this->assign('recentOrders', $recentOrders);
        $this->assign('loginRecords', $loginRecords);
        
        return $this->fetch();
    }
    
    /**
     * 添加用户
     */
    public function add()
    {
        if (request()->isPost()) {
            return $this->saveUser();
        }
        
        // 获取用户组
        $groups = Db::name('member_agent_cate')->where(['status' => 1])->select();
        $this->assign('groups', $groups);
        
        return $this->fetch();
    }
    
    /**
     * 编辑用户
     */
    public function edit()
    {
        $id = input('id/d', 0);
        
        if (request()->isPost()) {
            return $this->saveUser($id);
        }
        
        if (!$id) {
            $this->error('参数错误');
        }
        
        $user = Db::name('member')->where(['id' => $id])->find();
        
        if (!$user) {
            $this->error('用户不存在');
        }
        
        // 获取用户组
        $groups = Db::name('member_agent_cate')->where(['status' => 1])->select();
        
        $this->assign('user', $user);
        $this->assign('groups', $groups);
        
        return $this->fetch();
    }
    
    /**
     * 保存用户
     */
    protected function saveUser($id = 0)
    {
        $data = [
            'username' => input('post.username', '', 'trim'),
            'email' => input('post.email', '', 'trim'),
            'mobile' => input('post.mobile', '', 'trim'),
            'groupid' => input('post.groupid/d', 4),
            'status' => input('post.status/d', 1),
            'authorized' => input('post.authorized/d', 0),
        ];
        
        // 验证数据
        if (empty($data['username'])) {
            return json(['status' => 0, 'msg' => '用户名不能为空']);
        }
        
        if (!$id && empty(input('post.password'))) {
            return json(['status' => 0, 'msg' => '密码不能为空']);
        }
        
        // 检查用户名唯一性
        $exists = Db::name('member')->where(['username' => $data['username']])->where($id ? ['id' => ['neq', $id]] : [])->count();
        if ($exists) {
            return json(['status' => 0, 'msg' => '用户名已存在']);
        }
        
        // 设置密码
        $password = input('post.password', '');
        if (!empty($password)) {
            $salt = rand(1000, 9999);
            $data['password'] = md5($password . $salt);
            $data['salt'] = $salt;
        }
        
        if ($id) {
            // 更新
            $data['update_datetime'] = date('Y-m-d H:i:s');
            $result = Db::name('member')->where(['id' => $id])->update($data);
        } else {
            // 新增
            $data['regdatetime'] = time();
            $data['apikey'] = random_str();
            $data['activate'] = md5(md5($data['username']) . md5($password) . $data['email'] . config('data_auth_key'));
            $result = Db::name('member')->insert($data);
        }
        
        if ($result !== false) {
            return json(['status' => 1, 'msg' => '操作成功', 'url' => url('admin/user/index')]);
        }
        
        return json(['status' => 0, 'msg' => '操作失败']);
    }
    
    /**
     * 删除用户
     */
    public function delete()
    {
        $id = input('id/d', 0);
        
        if (!$id) {
            return json(['status' => 0, 'msg' => '参数错误']);
        }
        
        // 不允许删除自己
        $adminAuth = session('admin_auth');
        if ($id == $adminAuth['uid']) {
            return json(['status' => 0, 'msg' => '不能删除自己']);
        }
        
        $result = Db::name('member')->where(['id' => $id])->delete();
        
        if ($result) {
            return json(['status' => 1, 'msg' => '删除成功']);
        }
        
        return json(['status' => 0, 'msg' => '删除失败']);
    }
    
    /**
     * 修改用户状态
     */
    public function status()
    {
        $id = input('id/d', 0);
        $status = input('status/d', 0);
        
        if (!$id) {
            return json(['status' => 0, 'msg' => '参数错误']);
        }
        
        $result = Db::name('member')->where(['id' => $id])->update(['status' => $status]);
        
        if ($result !== false) {
            return json(['status' => 1, 'msg' => '操作成功']);
        }
        
        return json(['status' => 0, 'msg' => '操作失败']);
    }
    
    /**
     * 重置用户密码
     */
    public function resetPassword()
    {
        $id = input('id/d', 0);
        
        if (!$id) {
            return json(['status' => 0, 'msg' => '参数错误']);
        }
        
        $user = Db::name('member')->where(['id' => $id])->find();
        $newPassword = random_str(8);
        $salt = $user['salt'] ?? rand(1000, 9999);
        $password = md5($newPassword . $salt);
        
        $result = Db::name('member')->where(['id' => $id])->update([
            'password' => $password,
            'salt' => $salt,
        ]);
        
        if ($result !== false) {
            return json(['status' => 1, 'msg' => '密码重置成功，新密码：' . $newPassword]);
        }
        
        return json(['status' => 0, 'msg' => '操作失败']);
    }
    
    /**
     * 用户余额调整
     */
    public function adjustBalance()
    {
        if (request()->isPost()) {
            $id = input('post.id/d', 0);
            $money = input('post.money/f', 0);
            $type = input('post.type/d', 0);
            $memo = input('post.memo', '', 'trim');
            
            if (!$id || $money <= 0) {
                return json(['status' => 0, 'msg' => '参数错误']);
            }
            
            $member = Db::name('member')->where(['id' => $id])->find();
            if (!$member) {
                return json(['status' => 0, 'msg' => '用户不存在']);
            }
            
            // 获取当前余额
            $moneyInfo = Db::name('money')->where(['userid' => $id])->find();
            $balance = $moneyInfo['balance'] ?? 0;
            $frozen = $moneyInfo['frozen'] ?? 0;
            
            if ($type == 1) {
                // 增加余额
                $newBalance = $balance + $money;
                Db::name('money')->where(['userid' => $id])->update(['balance' => $newBalance]);
                
                // 记录资金变动
                $this->addMoneyChange($id, $balance, $money, $newBalance, 20, '管理员增加余额：' . $memo);
            } else {
                // 减少余额
                if ($balance < $money) {
                    return json(['status' => 0, 'msg' => '余额不足']);
                }
                $newBalance = $balance - $money;
                Db::name('money')->where(['userid' => $id])->update(['balance' => $newBalance]);
                
                // 记录资金变动
                $this->addMoneyChange($id, $balance, -$money, $newBalance, 21, '管理员减少余额：' . $memo);
            }
            
            return json(['status' => 1, 'msg' => '操作成功']);
        }
        
        $id = input('id/d', 0);
        $user = Db::name('member')->where(['id' => $id])->find();
        $money = Db::name('money')->where(['userid' => $id])->find();
        
        $this->assign('user', $user);
        $this->assign('money', $money);
        
        return $this->fetch();
    }
    
    /**
     * 添加资金变动记录
     */
    protected function addMoneyChange($userid, $ymoney, $money, $gmoney, $lx, $contentstr, $currency = 'PHP')
    {
        $data = [
            'userid' => $userid,
            'ymoney' => $ymoney,
            'money' => $money,
            'gmoney' => $gmoney,
            'datetime' => date('Y-m-d H:i:s'),
            'tongdao' => 0,
            'transid' => '',
            'orderid' => '',
            'lx' => $lx,
            'contentstr' => $contentstr,
            'currency' => $currency,
        ];
        
        $moneychangeModel = new \app\common\model\MoneychangeModel();
        $tablename = $moneychangeModel->getRealTableName($data['datetime']);
        
        return Db::table($tablename)->insert($data);
    }
    
    /**
     * 导出用户
     */
    public function export()
    {
        $where = [];
        
        // 构建查询条件（与index相同）
        $groupid = input('groupid', '');
        $username = input('username', '', 'trim');
        $status = input('status', '');
        $currency = input('currency', '');
        
        if ($groupid !== '') {
            $where['groupid'] = $groupid;
        }
        
        if (!empty($username)) {
            if (is_numeric($username)) {
                $where['id'] = intval($username) - 10000;
            } else {
                $where['username'] = ['like', '%' . $username . '%'];
            }
        }
        
        if ($status !== '') {
            $where['status'] = $status;
        }
        
        if ($currency) {
            $where['currency'] = $currency;
        }
        
        $list = Db::name('member')->where($where)->order('regdatetime desc')->select();
        
        // 处理数据
        foreach ($list as $k => $v) {
            $list[$k]['groupname'] = $this->groupId[$v['groupid']] ?? '';
            $list[$k]['mchid'] = $v['id'] + 10000;
            $list[$k]['regdatetime'] = date('Y-m-d H:i:s', $v['regdatetime']);
            $list[$k]['status_text'] = $v['status'] == 1 ? '正常' : ($v['status'] == 2 ? '禁用' : '未激活');
        }
        
        // 导出
        $title = ['商户号', '用户名', '用户组', '邮箱', '手机', '状态', '注册时间', 'API密钥'];
        $field = ['mchid', 'username', 'groupname', 'email', 'mobile', 'status_text', 'regdatetime', 'apikey'];
        
        exportCsv($list, $title);
    }
    
    /**
     * 批量操作
     */
    public function batch()
    {
        $ids = input('post.ids', '');
        $action = input('post.action', '');
        
        if (empty($ids)) {
            return json(['status' => 0, 'msg' => '请选择要操作的用户']);
        }
        
        $ids = explode(',', $ids);
        
        switch ($action) {
            case 'enable':
                Db::name('member')->where(['id' => ['in', $ids]])->update(['status' => 1]);
                $msg = '启用成功';
                break;
            case 'disable':
                Db::name('member')->where(['id' => ['in', $ids]])->update(['status' => 2]);
                $msg = '禁用成功';
                break;
            case 'delete':
                Db::name('member')->where(['id' => ['in', $ids]])->delete();
                $msg = '删除成功';
                break;
            default:
                return json(['status' => 0, 'msg' => '未知操作']);
        }
        
        return json(['status' => 1, 'msg' => $msg]);
    }
}
