<?php
// +----------------------------------------------------------------------
// | 后台商户管理控制器
// +----------------------------------------------------------------------

namespace app\admin\controller;

use think\facade\Db;
use think\facade\Log;
use app\common\service\RedisService;

/**
 * 后台商户管理
 */
class Member extends Base
{
    protected $noAuthActions = ['lists', 'detail', 'getrate'];
    
    protected $redis;

    public function __construct()
    {
        parent::__construct();
        $this->redis = RedisService::getInstance();
    }

    /**
     * 商户列表页
     */
    public function index()
    {
        // 获取用户组
        $groups = Db::name('auth_group')->select();
        $this->assign('groups', $groups);
        
        return $this->fetch();
    }

    /**
     * 商户列表数据
     */
    public function lists()
    {
        $page = input('page/d', 1);
        $limit = input('limit/d', 20);
        $offset = ($page - 1) * $limit;
        
        $where = [];
        
        // 商户号/用户名
        $keyword = input('keyword/s', '');
        if ($keyword) {
            $where[] = ['id|username|email|mobile', 'like', "%{$keyword}%"];
        }
        
        // 用户组
        $groupid = input('groupid/d', 0);
        if ($groupid) {
            $where['groupid'] = $groupid;
        }
        
        // 状态
        $status = input('status/d', -1);
        if ($status >= 0) {
            $where['status'] = $status;
        }
        
        // 认证状态
        $authorized = input('authorized/d', -1);
        if ($authorized >= 0) {
            $where['authorized'] = $authorized;
        }
        
        // 总后台获取所有商户
        $auth = Session::get('admin_auth');
        if ($auth['groupid'] != 1) {
            // 分站管理员只能看自己的商户
            $where['parentid'] = $auth['uid'];
        }
        
        // 查询
        $list = Db::name('member')
            ->where($where)
            ->order('id DESC')
            ->limit($offset, $limit)
            ->select();
        
        // 格式化
        foreach ($list as &$item) {
            // 获取用户组名称
            $group = Db::name('auth_group')->where('id', $item['groupid'])->find();
            $item['groupname'] = $group['title'] ?? '未知';
            
            // 格式化时间
            $item['regdatetime'] = $item['regdatetime'] ? date('Y-m-d H:i:s', $item['regdatetime']) : '';
            $item['lastlogintime'] = $item['lastlogintime'] ? date('Y-m-d H:i:s', $item['lastlogintime']) : '';
            
            // 计算商户号
            $item['memberid'] = $item['id'] + 10000;
            
            // 余额格式化
            $item['balance'] = number_format($item['balance'] ?? 0, 2, '.', ',');
            $item['blockedbalance'] = number_format($item['blockedbalance'] ?? 0, 2, '.', ',');
        }
        
        // 统计
        $total = Db::name('member')->where($where)->count();
        
        return json([
            'code' => 0,
            'msg' => '',
            'count' => $total,
            'data' => $list,
        ]);
    }

    /**
     * 商户详情
     */
    public function detail()
    {
        $id = input('id/d', 0);
        
        if (!$id) {
            return $this->error('参数错误');
        }
        
        $member = Db::name('member')->where('id', $id)->find();
        
        if (!$member) {
            return $this->error('商户不存在');
        }
        
        // 用户组
        $group = Db::name('auth_group')->where('id', $member['groupid'])->find();
        $member['groupname'] = $group['title'] ?? '未知';
        
        // 上级代理
        if ($member['parentid'] > 1) {
            $parent = Db::name('member')->where('id', $member['parentid'])->find();
            $member['parentname'] = $parent['username'] ?? '';
        } else {
            $member['parentname'] = '总后台';
        }
        
        // 今日交易
        $todayStart = strtotime(date('Y-m-d'));
        $todayEnd = $todayStart + 86400;
        
        $todayOrder = Db::name('order')
            ->where('pay_memberid', $member['id'] + 10000)
            ->where('pay_status', 'in', [1, 2])
            ->where('pay_applydate', 'between', [$todayStart, $todayEnd])
            ->count();
        
        $todayAmount = Db::name('order')
            ->where('pay_memberid', $member['id'] + 10000)
            ->where('pay_status', 'in', [1, 2])
            ->where('pay_applydate', 'between', [$todayStart, $todayEnd])
            ->sum('pay_amount');
        
        $member['today_order'] = $todayOrder;
        $member['today_amount'] = $todayAmount ?? 0;
        
        $this->assign('member', $member);
        
        return $this->fetch();
    }

    /**
     * 添加商户
     */
    public function add()
    {
        if ($this->request->isPost()) {
            $data = [
                'username' => input('post.username/s', ''),
                'password' => input('post.password/s', ''),
                'email' => input('post.email/s', ''),
                'mobile' => input('post.mobile/s', ''),
                'groupid' => input('post.groupid/d', 4),
                'authorized' => input('post.authorized/d', 1),
                'regdatetime' => time(),
                'status' => 1,
            ];
            
            // 验证
            if (empty($data['username'])) {
                return $this->error('用户名不能为空');
            }
            
            if (empty($data['password']) || strlen($data['password']) < 6) {
                return $this->error('密码长度不能少于6位');
            }
            
            if (empty($data['email'])) {
                return $this->error('邮箱不能为空');
            }
            
            // 检查用户名是否存在
            if (Db::name('member')->where('username', $data['username'])->find()) {
                return $this->error('用户名已存在');
            }
            
            // 检查邮箱是否存在
            if (Db::name('member')->where('email', $data['email'])->find()) {
                return $this->error('邮箱已被使用');
            }
            
            // 生成密码
            $salt = mt_rand(1000, 9999);
            $data['password'] = md5($data['password'] . $salt);
            $data['salt'] = $salt;
            $data['apikey'] = md5(uniqid(mt_rand(), true));
            $data['paypassword'] = md5('123456' . $salt);
            
            // 上级
            $auth = Session::get('admin_auth');
            $data['parentid'] = $auth['groupid'] == 1 ? 1 : $auth['uid'];
            
            $result = Db::name('member')->insert($data);
            
            if ($result) {
                return $this->success('添加成功');
            } else {
                return $this->error('添加失败');
            }
        }
        
        // 获取用户组
        $groups = Db::name('auth_group')->select();
        $this->assign('groups', $groups);
        
        return $this->fetch();
    }

    /**
     * 编辑商户
     */
    public function edit()
    {
        $id = input('id/d', 0);
        
        if (!$id) {
            return $this->error('参数错误');
        }
        
        if ($this->request->isPost()) {
            $data = [
                'email' => input('post.email/s', ''),
                'mobile' => input('post.mobile/s', ''),
                'groupid' => input('post.groupid/d', 4),
                'authorized' => input('post.authorized/d', 1),
                'status' => input('post.status/d', 1),
            ];
            
            if (empty($data['email'])) {
                return $this->error('邮箱不能为空');
            }
            
            // 检查邮箱是否被占用
            $exists = Db::name('member')
                ->where('id', '<>', $id)
                ->where('email', $data['email'])
                ->find();
            
            if ($exists) {
                return $this->error('邮箱已被其他商户使用');
            }
            
            $result = Db::name('member')->where('id', $id)->update($data);
            
            if ($result !== false) {
                // 清除缓存
                $this->redis->clearUserCache($id);
                
                return $this->success('编辑成功');
            } else {
                return $this->error('编辑失败');
            }
        }
        
        $member = Db::name('member')->where('id', $id)->find();
        
        if (!$member) {
            return $this->error('商户不存在');
        }
        
        // 获取用户组
        $groups = Db::name('auth_group')->select();
        
        $this->assign('member', $member);
        $this->assign('groups', $groups);
        
        return $this->fetch();
    }

    /**
     * 重置密码
     */
    public function resetPassword()
    {
        if ($this->request->isPost()) {
            $id = input('post.id/d', 0);
            $newPassword = input('post.password/s', '');
            
            if (!$id) {
                return $this->error('参数错误');
            }
            
            if (empty($newPassword) || strlen($newPassword) < 6) {
                return $this->error('密码长度不能少于6位');
            }
            
            $member = Db::name('member')->where('id', $id)->find();
            
            if (!$member) {
                return $this->error('商户不存在');
            }
            
            $newSalt = mt_rand(1000, 9999);
            $newPasswordHash = md5($newPassword . $newSalt);
            
            Db::name('member')
                ->where('id', $id)
                ->update([
                    'password' => $newPasswordHash,
                    'salt' => $newSalt,
                ]);
            
            return $this->success('密码重置成功');
        }
        
        return $this->error('请求方式错误');
    }

    /**
     * 获取商户费率
     */
    public function getrate()
    {
        $id = input('id/d', 0);
        
        if (!$id) {
            return json(['code' => 0, 'msg' => '参数错误']);
        }
        
        $rates = Db::name('userrate')
            ->where('userid', $id)
            ->select();
        
        return json(['code' => 0, 'msg' => '', 'data' => $rates]);
    }

    /**
     * 设置商户费率
     */
    public function setrate()
    {
        if ($this->request->isPost()) {
            $id = input('post.id/d', 0);
            $payapiid = input('post.payapiid/d', 0);
            $feilv = input('post.feilv/f', 0);
            $feil类型 = input('post.rate_type/d', 2);
            $sxffixed = input('post.sxffixed/f', 0);
            
            if (!$id || !$payapiid) {
                return $this->error('参数错误');
            }
            
            // 检查是否存在
            $exists = Db::name('userrate')
                ->where('userid', $id)
                ->where('payapiid', $payapiid)
                ->find();
            
            $data = [
                'userid' => $id,
                'payapiid' => $payapiid,
                'feilv' => $feilv,
                'rate_type' => $rate类型,
                'sxffixed' => $sxffixed,
            ];
            
            if ($exists) {
                Db::name('userrate')
                    ->where('userid', $id)
                    ->where('payapiid', $payapiid)
                    ->update($data);
            } else {
                Db::name('userrate')->insert($data);
            }
            
            return $this->success('费率设置成功');
        }
        
        return $this->error('请求方式错误');
    }

    /**
     * 资金操作
     */
    public function money()
    {
        if ($this->request->isPost()) {
            $id = input('post.id/d', 0);
            $money = input('post.money/f', 0);
            $type = input('post.type/s', '');
            $memo = input('post.memo/s', '');
            
            if (!$id || $money <= 0) {
                return $this->error('参数错误');
            }
            
            $member = Db::name('member')->where('id', $id)->find();
            
            if (!$member) {
                return $this->error('商户不存在');
            }
            
            Db::startTrans();
            
            try {
                if ($type == 'add') {
                    // 增加余额
                    Db::name('member')
                        ->where('id', $id)
                        ->inc('balance', $money)
                        ->update();
                    
                    $changeType = 8; // 后台充值
                    $content = "后台充值: +{$money}";
                } else {
                    // 减少余额
                    if ($member['balance'] < $money) {
                        Db::rollback();
                        return $this->error('余额不足');
                    }
                    
                    Db::name('member')
                        ->where('id', $id)
                        ->dec('balance', $money)
                        ->update();
                    
                    $changeType = 13; // 后台扣款
                    $content = "后台扣款: -{$money}";
                }
                
                // 记录资金变动
                $changeData = [
                    'userid' => $id,
                    'ymoney' => $member['balance'],
                    'money' => $money,
                    'gmoney' => $type == 'add' 
                        ? $member['balance'] + $money 
                        : $member['balance'] - $money,
                    'datetime' => date('Y-m-d H:i:s'),
                    'contentstr' => $memo ?: $content,
                    'lx' => $changeType,
                ];
                
                $moneyChangeModel = new \app\common\model\Moneychange();
                $tableName = $moneyChangeModel->getRealTableName($changeData['datetime']);
                
                Db::table($tableName)->insert($changeData);
                
                Db::commit();
                
                return $this->success('操作成功');
                
            } catch (\Exception $e) {
                Db::rollback();
                Log::error('资金操作失败: ' . $e->getMessage());
                return $this->error('操作失败');
            }
        }
        
        return $this->error('请求方式错误');
    }

    /**
     * 启用/禁用商户
     */
    public function status()
    {
        if ($this->request->isPost()) {
            $id = input('post.id/d', 0);
            $status = input('post.status/d', 0);
            
            if (!$id) {
                return $this->error('参数错误');
            }
            
            $result = Db::name('member')
                ->where('id', $id)
                ->update(['status' => $status]);
            
            if ($result !== false) {
                // 清除缓存
                $this->redis->clearUserCache($id);
                
                return $this->success('状态更新成功');
            } else {
                return $this->error('状态更新失败');
            }
        }
        
        return $this->error('请求方式错误');
    }
}
