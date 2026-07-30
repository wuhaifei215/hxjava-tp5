<?php
// +----------------------------------------------------------------------
// | 后台通道管理控制器
// +----------------------------------------------------------------------

namespace app\admin\controller;

use think\facade\Db;
use think\facade\Log;
use app\common\service\RedisService;

/**
 * 后台通道管理
 */
class Channel extends Base
{
    protected $noAuthActions = ['lists', 'detail'];
    
    protected $redis;

    public function __construct()
    {
        parent::__construct();
        $this->redis = RedisService::getInstance();
    }

    /**
     * 通道列表页
     */
    public function index()
    {
        // 获取支付类型
        $products = Db::name('product')->where('status', 1)->select();
        $this->assign('products', $products);
        
        // 获取币种
        $currencys = Db::name('product')
            ->where('status', 1)
            ->group('currency')
            ->column('currency');
        $this->assign('currencys', $currencys);
        
        return $this->fetch();
    }

    /**
     * 通道列表数据
     */
    public function lists()
    {
        $page = input('page/d', 1);
        $limit = input('limit/d', 20);
        $offset = ($page - 1) * $limit;
        
        $where = [];
        
        // 通道名称/编码
        $keyword = input('keyword/s', '');
        if ($keyword) {
            $where[] = ['id|title|code', 'like', "%{$keyword}%"];
        }
        
        // 支付类型
        $paytype = input('paytype/d', 0);
        if ($paytype) {
            $where['paytype'] = $paytype;
        }
        
        // 币种
        $currency = input('currency/s', '');
        if ($currency) {
            $where['currency'] = $currency;
        }
        
        // 状态
        $status = input('status/d', -1);
        if ($status >= 0) {
            $where['status'] = $status;
        }
        
        // 风控状态
        $controlStatus = input('control_status/d', -1);
        if ($controlStatus >= 0) {
            $where['control_status'] = $controlStatus;
        }
        
        // 查询
        $list = Db::name('channel')
            ->where($where)
            ->order('id DESC')
            ->limit($offset, $limit)
            ->select();
        
        // 格式化
        foreach ($list as &$item) {
            $item['status_text'] = $item['status'] == 1 ? '启用' : '禁用';
            $item['control_status_text'] = $item['control_status'] == 1 ? '上线' : '下线';
            $item['offline_status_text'] = $item['offline_status'] == 1 ? '风控' : '正常';
            
            // 获取产品名称
            $product = Db::name('product')->where('id', $item['paytype'])->find();
            $item['product_name'] = $product['name'] ?? '';
            
            // 今日成功率
            $todayStart = strtotime(date('Y-m-d'));
            $todayEnd = $todayStart + 86400;
            
            $total = Db::name('order')
                ->where('channel_id', $item['id'])
                ->where('pay_applydate', 'between', [$todayStart, $todayEnd])
                ->count();
            
            $success = Db::name('order')
                ->where('channel_id', $item['id'])
                ->where('pay_status', 'in', [1, 2])
                ->where('pay_applydate', 'between', [$todayStart, $todayEnd])
                ->count();
            
            $item['today_total'] = $total;
            $item['today_success'] = $success;
            $item['today_rate'] = $total > 0 ? round(($success / $total) * 100, 2) . '%' : '0%';
            
            // 创建时间
            $item['createtime'] = $item['createtime'] ? date('Y-m-d H:i:s', $item['createtime']) : '';
        }
        
        $total = Db::name('channel')->where($where)->count();
        
        return json([
            'code' => 0,
            'msg' => '',
            'count' => $total,
            'data' => $list,
        ]);
    }

    /**
     * 通道详情
     */
    public function detail()
    {
        $id = input('id/d', 0);
        
        if (!$id) {
            return $this->error('参数错误');
        }
        
        $channel = Db::name('channel')->where('id', $id)->find();
        
        if (!$channel) {
            return $this->error('通道不存在');
        }
        
        // 获取产品
        $product = Db::name('product')->where('id', $channel['paytype'])->find();
        $channel['product_name'] = $product['name'] ?? '';
        
        // 今日统计
        $todayStart = strtotime(date('Y-m-d'));
        $todayEnd = $todayStart + 86400;
        
        $channel['today_total'] = Db::name('order')
            ->where('channel_id', $id)
            ->where('pay_applydate', 'between', [$todayStart, $todayEnd])
            ->count();
        
        $channel['today_success'] = Db::name('order')
            ->where('channel_id', $id)
            ->where('pay_status', 'in', [1, 2])
            ->where('pay_applydate', 'between', [$todayStart, $todayEnd])
            ->count();
        
        $channel['today_amount'] = Db::name('order')
            ->where('channel_id', $id)
            ->where('pay_status', 'in', [1, 2])
            ->where('pay_applydate', 'between', [$todayStart, $todayEnd])
            ->sum('pay_amount');
        
        $this->assign('channel', $channel);
        
        return $this->fetch();
    }

    /**
     * 添加通道
     */
    public function add()
    {
        if ($this->request->isPost()) {
            $data = [
                'title' => input('post.title/s', ''),
                'code' => input('post.code/s', ''),
                'paytype' => input('post.paytype/d', 0),
                'currency' => input('post.currency/s', ''),
                'mch_id' => input('post.mch_id/s', ''),
                'signkey' => input('post.signkey/s', ''),
                'appid' => input('post.appid/s', ''),
                'appsecret' => input('post.appsecret/s', ''),
                'url' => input('post.url/s', ''),
                'notifyurl' => input('post.notifyurl/s', ''),
                'status' => input('post.status/d', 1),
                'control_status' => input('post.control_status/d', 0),
                'createtime' => time(),
            ];
            
            // 验证
            if (empty($data['title'])) {
                return $this->error('通道名称不能为空');
            }
            
            if (empty($data['code'])) {
                return $this->error('通道编码不能为空');
            }
            
            if (empty($data['paytype'])) {
                return $this->error('请选择支付类型');
            }
            
            if (empty($data['currency'])) {
                return $this->error('请选择币种');
            }
            
            // 检查编码是否重复
            if (Db::name('channel')->where('code', $data['code'])->find()) {
                return $this->error('通道编码已存在');
            }
            
            $result = Db::name('channel')->insert($data);
            
            if ($result) {
                return $this->success('添加成功');
            } else {
                return $this->error('添加失败');
            }
        }
        
        // 获取支付类型
        $products = Db::name('product')->where('status', 1)->select();
        $this->assign('products', $products);
        
        return $this->fetch();
    }

    /**
     * 编辑通道
     */
    public function edit()
    {
        $id = input('id/d', 0);
        
        if (!$id) {
            return $this->error('参数错误');
        }
        
        if ($this->request->isPost()) {
            $data = [
                'title' => input('post.title/s', ''),
                'paytype' => input('post.paytype/d', 0),
                'currency' => input('post.currency/s', ''),
                'mch_id' => input('post.mch_id/s', ''),
                'signkey' => input('post.signkey/s', ''),
                'appid' => input('post.appid/s', ''),
                'appsecret' => input('post.appsecret/s', ''),
                'url' => input('post.url/s', ''),
                'notifyurl' => input('post.notifyurl/s', ''),
                'status' => input('post.status/d', 1),
                'control_status' => input('post.control_status/d', 0),
                'offline_status' => input('post.offline_status/d', 0),
                'fix_money' => input('post.fix_money/s', ''),
                'minmoney' => input('post.minmoney/f', 0),
                'maxmoney' => input('post.maxmoney/f', 0),
            ];
            
            if (empty($data['title'])) {
                return $this->error('通道名称不能为空');
            }
            
            $result = Db::name('channel')
                ->where('id', $id)
                ->update($data);
            
            if ($result !== false) {
                // 清除缓存
                $this->redis->del("channel:{$id}");
                
                return $this->success('编辑成功');
            } else {
                return $this->error('编辑失败');
            }
        }
        
        $channel = Db::name('channel')->where('id', $id)->find();
        
        if (!$channel) {
            return $this->error('通道不存在');
        }
        
        // 获取支付类型
        $products = Db::name('product')->where('status', 1)->select();
        
        $this->assign('channel', $channel);
        $this->assign('products', $products);
        
        return $this->fetch();
    }

    /**
     * 启用/禁用通道
     */
    public function status()
    {
        if ($this->request->isPost()) {
            $id = input('post.id/d', 0);
            $status = input('post.status/d', 0);
            
            if (!$id) {
                return $this->error('参数错误');
            }
            
            $result = Db::name('channel')
                ->where('id', $id)
                ->update(['status' => $status]);
            
            if ($result !== false) {
                $this->redis->del("channel:{$id}");
                return $this->success('状态更新成功');
            } else {
                return $this->error('状态更新失败');
            }
        }
        
        return $this->error('请求方式错误');
    }

    /**
     * 切换风控状态
     */
    public function toggleControl()
    {
        if ($this->request->isPost()) {
            $id = input('post.id/d', 0);
            $offlineStatus = input('post.offline_status/d', 0);
            
            if (!$id) {
                return $this->error('参数错误');
            }
            
            $result = Db::name('channel')
                ->where('id', $id)
                ->update([
                    'offline_status' => $offlineStatus,
                    'control_status' => 1, // 开启风控
                ]);
            
            if ($result !== false) {
                $this->redis->del("channel:{$id}");
                return $this->success('风控状态更新成功');
            } else {
                return $this->error('风控状态更新失败');
            }
        }
        
        return $this->error('请求方式错误');
    }

    /**
     * 通道统计
     */
    public function statistics()
    {
        $id = input('id/d', 0);
        $startDate = input('start_date/s', date('Y-m-d'));
        $endDate = input('end_date/s', date('Y-m-d'));
        
        if (!$id) {
            return json(['code' => 0, 'msg' => '参数错误']);
        }
        
        $startTs = strtotime($startDate);
        $endTs = strtotime($endDate) + 86400;
        
        // 总订单数
        $total = Db::name('order')
            ->where('channel_id', $id)
            ->where('pay_applydate', 'between', [$startTs, $endTs])
            ->count();
        
        // 成功订单数
        $success = Db::name('order')
            ->where('channel_id', $id)
            ->where('pay_status', 'in', [1, 2])
            ->where('pay_applydate', 'between', [$startTs, $endTs])
            ->count();
        
        // 成功金额
        $amount = Db::name('order')
            ->where('channel_id', $id)
            ->where('pay_status', 'in', [1, 2])
            ->where('pay_applydate', 'between', [$startTs, $endTs])
            ->sum('pay_amount');
        
        // 手续费
        $fee = Db::name('order')
            ->where('channel_id', $id)
            ->where('pay_status', 'in', [1, 2])
            ->where('pay_applydate', 'between', [$startTs, $endTs])
            ->sum('pay_poundage');
        
        // 成功率
        $rate = $total > 0 ? round(($success / $total) * 100, 2) : 0;
        
        return json([
            'code' => 0,
            'data' => [
                'total' => $total,
                'success' => $success,
                'amount' => $amount ?? 0,
                'fee' => $fee ?? 0,
                'rate' => $rate . '%',
            ],
        ]);
    }

    /**
     * 删除通道
     */
    public function delete()
    {
        if ($this->request->isPost()) {
            $id = input('post.id/d', 0);
            
            if (!$id) {
                return $this->error('参数错误');
            }
            
            // 检查是否有订单使用此通道
            $orderCount = Db::name('order')
                ->where('channel_id', $id)
                ->count();
            
            if ($orderCount > 0) {
                return $this->error('该通道已有订单使用，无法删除');
            }
            
            $result = Db::name('channel')->where('id', $id)->delete();
            
            if ($result) {
                $this->redis->del("channel:{$id}");
                return $this->success('删除成功');
            } else {
                return $this->error('删除失败');
            }
        }
        
        return $this->error('请求方式错误');
    }
}
