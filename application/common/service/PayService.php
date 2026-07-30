<?php
// +----------------------------------------------------------------------
// | 支付服务层
// | 核心支付业务逻辑
// +----------------------------------------------------------------------

namespace app\common\service;

use app\common\model\Order;
use app\common\model\Moneychange;
use app\common\model\Member;
use think\Db;
use think\facade\Log;
use think\facade\Cache;

/**
 * 支付服务
 */
class PayService
{
    // 订单模型
    protected $orderModel;
    
    // Redis服务
    protected $redis;
    
    /**
     * 构造函数
     */
    public function __construct()
    {
        $this->orderModel = new Order();
        $this->redis = RedisService::getInstance();
    }

    /**
     * 创建支付订单
     * @param array $params 订单参数
     * @return array
     */
    public function createOrder(array $params): array
    {
        // 生成系统订单号
        $orderId = $this->generateOrderId();
        $applyDate = time();
        
        // 计算手续费
        $feeData = $this->calculateFee($params['pay_memberid'], $params['pay_amount'], $params['pay_bankcode']);
        
        // 构建订单数据
        $orderData = [
            'pay_memberid' => $params['pay_memberid'],
            'pay_orderid' => $orderId,
            'pay_amount' => $params['pay_amount'],
            'pay_poundage' => $feeData['fee'],
            'pay_actualamount' => $feeData['actual_amount'],
            'pay_applydate' => $applyDate,
            'pay_bankcode' => $params['pay_bankcode'],
            'pay_bankname' => $params['pay_bankname'] ?? '',
            'pay_notifyurl' => $params['pay_notifyurl'],
            'pay_callbackurl' => $params['pay_callbackurl'] ?? '',
            'pay_status' => 0,
            'pay_tongdao' => $params['pay_tongdao'] ?? '',
            'pay_zh_tongdao' => $params['pay_zh_tongdao'] ?? '',
            'pay_productname' => $params['pay_productname'] ?? '',
            'out_trade_id' => $params['out_trade_id'],
            'paytype' => $params['paytype'] ?? 0,
            'memberid' => $params['memberid'] ?? '',
            'pay_channel_account' => $params['pay_channel_account'] ?? '',
            'account_id' => $params['account_id'] ?? 0,
            'channel_id' => $params['channel_id'] ?? 0,
            't' => $feeData['t'],  // 结算周期
            'currency' => $params['currency'] ?? 'PHP',
            'attach' => $params['attach'] ?? '',
        ];
        
        try {
            // 插入订单
            $orderModel = new Order();
            $result = $orderModel->createOrder($orderData);
            
            if ($result) {
                // 设置幂等锁
                $this->redis->lockOrder($params['out_trade_id'], $params['pay_memberid']);
                
                return [
                    'status' => 'success',
                    'msg' => '订单创建成功',
                    'data' => [
                        'orderid' => $result,
                        'pay_orderid' => $orderId,
                        'amount' => $params['pay_amount'],
                        'datetime' => date('Y-m-d H:i:s', $applyDate),
                    ],
                ];
            }
        } catch (\Exception $e) {
            Log::error('订单创建失败: ' . $e->getMessage());
        }
        
        return [
            'status' => 'error',
            'msg' => '订单创建失败',
        ];
    }

    /**
     * 处理支付回调
     * @param string $orderId 订单号
     * @param string $payName 通道名称
     * @param array $extraData 额外数据
     * @return bool
     */
    public function handleNotify(string $orderId, string $payName = '', array $extraData = []): bool
    {
        // 幂等检查
        if ($this->redis->notifyLocked($orderId)) {
            Log::info("订单 {$orderId} 已处理过");
            return true;
        }
        
        // 获取订单
        $orderModel = new Order();
        $order = $orderModel->findByOrderId($orderId);
        
        if (!$order) {
            Log::error("订单不存在: {$orderId}");
            return false;
        }
        
        // 检查订单状态
        if ($order['pay_status'] != 0) {
            Log::info("订单 {$orderId} 状态已变更: {$order['pay_status']}");
            return true;
        }
        
        // 设置处理锁
        $this->redis->lockNotify($orderId, 120);
        
        Db::startTrans();
        
        try {
            // 1. 更新订单状态
            $tableName = $orderModel->getRealTableName(date('Y-m-d', $order['pay_applydate']));
            
            $updateOrder = Db::table($tableName)
                ->where('pay_orderid', $orderId)
                ->where('pay_status', 0)
                ->update([
                    'pay_status' => 1,
                    'pay_successdate' => time(),
                ]);
            
            if (!$updateOrder) {
                throw new \Exception('订单状态更新失败');
            }
            
            // 2. 更新商户余额
            $userId = $order['pay_memberid'] - 10000;
            $actualAmount = $order['pay_actualamount'];
            $memberModel = new Member();
            
            if ($order['t'] == 1) {
                // T+1结算 - 冻结金额
                $memberModel->incFrozen($userId, $actualAmount);
            } else {
                // T+0结算 - 直接到余额
                $memberModel->incBalance($userId, $actualAmount);
            }
            
            // 3. 记录资金变动
            $this->recordMoneyChange($userId, $order);
            
            // 4. 记录代理佣金
            $this->processCommission($userId, $order);
            
            Db::commit();
            
            // 5. 缓存订单结果
            $order['pay_status'] = 1;
            $this->redis->cacheOrderResult($orderId, $order);
            
            // 6. 加入通知队列
            $this->redis->pushNotifyQueue($orderId);
            
            Log::info("订单 {$orderId} 处理成功");
            
            return true;
            
        } catch (\Exception $e) {
            Db::rollback();
            Log::error("订单 {$orderId} 处理失败: " . $e->getMessage());
            return false;
        }
    }

    /**
     * 记录资金变动
     * @param int $userId 用户ID
     * @param array $order 订单数据
     */
    protected function recordMoneyChange(int $userId, array $order): void
    {
        $member = Db::name('member')->where('id', $userId)->find();
        
        $moneyChangeData = [
            'userid' => $userId,
            'ymoney' => $order['t'] == 1 ? $member['blockedbalance'] : $member['balance'],
            'money' => $order['pay_actualamount'],
            'gmoney' => $order['t'] == 1 
                ? $member['blockedbalance'] + $order['pay_actualamount']
                : $member['balance'] + $order['pay_actualamount'],
            'datetime' => date('Y-m-d H:i:s'),
            'transid' => $order['pay_orderid'],
            'orderid' => $order['out_trade_id'],
            'contentstr' => $order['out_trade_id'] . '订单充值,结算方式：t+' . $order['t'],
            'tongdao' => $order['pay_bankcode'],
            'paytype' => $order['paytype'],
            'currency' => $order['currency'] ?? 'PHP',
            'lx' => 1,  // 充值
            't' => $order['t'],
        ];
        
        $moneyChangeModel = new Moneychange();
        $tableName = $moneyChangeModel->getRealTableName($moneyChangeData['datetime']);
        
        Db::table($tableName)->insert($moneyChangeData);
    }

    /**
     * 处理代理佣金
     * @param int $userId 用户ID
     * @param array $order 订单数据
     */
    protected function processCommission(int $userId, array $order): void
    {
        // 获取上级代理
        $member = Db::name('member')->where('id', $userId)->find();
        $parentId = $member['parentid'] ?? 0;
        
        if ($parentId <= 1) {
            return; // 没有上级或上级是系统
        }
        
        // 向上三级代理计算佣金
        $currentId = $parentId;
        $level = 1;
        
        while ($currentId > 1 && $level <= 3) {
            // 获取费率差
            $feeDiff = $this->getCommissionRate($userId, $currentId, $order['pay_bankcode']);
            
            if ($feeDiff > 0) {
                $commission = bcmul($order['pay_amount'], $feeDiff, 4);
                
                if ($commission > 0) {
                    // 更新代理余额
                    Db::name('member')
                        ->where('id', $currentId)
                        ->inc('balance', $commission)
                        ->update();
                    
                    // 记录资金变动
                    $parent = Db::name('member')->where('id', $currentId)->find();
                    
                    $changeData = [
                        'userid' => $currentId,
                        'ymoney' => $parent['balance'] - $commission,
                        'money' => $commission,
                        'gmoney' => $parent['balance'],
                        'datetime' => date('Y-m-d H:i:s'),
                        'transid' => $order['pay_orderid'],
                        'orderid' => 'tx' . date('YmdHis'),
                        'tcuserid' => $userId,
                        'tcdengji' => $level,
                        'contentstr' => "代理佣金(下级充值)",
                        'tongdao' => $order['pay_bankcode'],
                        'paytype' => $order['paytype'],
                        'currency' => $order['currency'] ?? 'PHP',
                        'lx' => 9,
                    ];
                    
                    $moneyChangeModel = new Moneychange();
                    $tableName = $moneyChangeModel->getRealTableName($changeData['datetime']);
                    Db::table($tableName)->insert($changeData);
                }
            }
            
            // 获取上级的上级
            $parent = Db::name('member')->where('id', $currentId)->find();
            $currentId = $parent['parentid'] ?? 0;
            $level++;
        }
    }

    /**
     * 获取佣金费率差
     * @param int $userId 用户ID
     * @param int $agentId 代理ID
     * @param int $channelId 通道ID
     * @return float
     */
    protected function getCommissionRate(int $userId, int $agentId, int $channelId): float
    {
        // 用户费率
        $userRate = Db::name('userrate')
            ->where('userid', $userId)
            ->where('payapiid', $channelId)
            ->value('feilv');
        
        // 代理费率
        $agentRate = Db::name('userrate')
            ->where('userid', $agentId)
            ->where('payapiid', $channelId)
            ->value('feilv');
        
        if ($userRate === null || $agentRate === null) {
            return 0;
        }
        
        $diff = $userRate - $agentRate;
        
        return $diff > 0 ? $diff : 0;
    }

    /**
     * 计算手续费
     * @param int $memberId 商户ID
     * @param float $amount 金额
     * @param int $channelId 通道ID
     * @return array
     */
    public function calculateFee(int $memberId, float $amount, int $channelId): array
    {
        // 获取用户费率
        $userRate = Db::name('userrate')
            ->where('userid', $memberId)
            ->where('payapiid', $channelId)
            ->find();
        
        // 获取提款配置
        $tkConfig = Db::name('tikuanconfig')
            ->where('userid', $memberId)
            ->where('tkzt', 1)
            ->where('systemxz', 1)
            ->find();
        
        if (!$tkConfig) {
            // 使用系统默认配置
            $tkConfig = Db::name('tikuanconfig')
                ->where('issystem', 1)
                ->find();
        }
        
        // 计算手续费
        $fee = 0;
        $rateType = $userRate['rate_type'] ?? 2;
        $feilv = $userRate['feilv'] ?? 0;
        $sxffixed = $userRate['sxffixed'] ?? 0;
        
        switch ($rateType) {
            case 1: // 按单笔
                $fee = $sxffixed;
                break;
            case 2: // 按单笔+比例
                $fee = bcadd($sxffixed, bcmul($amount, $feilv, 4), 4);
                break;
            case 3: // 按比例
            default:
                $fee = bcmul($amount, $feilv, 4);
                break;
        }
        
        $actualAmount = bcsub($amount, $fee, 4);
        $t = $tkConfig['t1zt'] ?? 0;
        
        return [
            'fee' => $fee,
            'actual_amount' => $actualAmount,
            't' => $t,
        ];
    }

    /**
     * 生成订单号
     * @return string
     */
    public function generateOrderId(): string
    {
        return date('YmdHis') . mt_rand(100000, 999999);
    }

    /**
     * 验证商户
     * @param int $memberId 商户ID
     * @return array|null
     */
    public function verifyMerchant(int $memberId): ?array
    {
        // 先从缓存获取
        $cached = $this->redis->getUserInfo($memberId);
        if ($cached) {
            return $cached;
        }
        
        // 从数据库获取
        $member = Db::name('member')
            ->where('id', $memberId - 10000)
            ->find();
        
        if ($member) {
            $this->redis->cacheUserInfo($memberId, $member, 3600);
        }
        
        return $member ?: null;
    }

    /**
     * 验证商户IP
     * @param int $memberId 商户ID
     * @param string $ip IP地址
     * @return bool
     */
    public function verifyMerchantIp(int $memberId, string $ip): bool
    {
        $member = $this->verifyMerchant($memberId);
        
        if (!$member) {
            return false;
        }
        
        // 没有配置IP白名单，不做限制
        $merchantIp = $member['df_ip'] ?? '';
        
        if (empty($merchantIp)) {
            return true;
        }
        
        return checkDfIp($ip, $merchantIp);
    }

    /**
     * 获取通道信息
     * @param int $channelId 通道ID
     * @param string $currency 币种
     * @return array|null
     */
    public function getChannel(int $channelId, string $currency = ''): ?array
    {
        $cacheKey = "channel:{$channelId}";
        
        // 尝试从缓存获取
        $cached = $this->redis->get($cacheKey);
        if ($cached) {
            return $cached;
        }
        
        // 从数据库获取
        $where = ['id' => $channelId, 'status' => 1];
        if ($currency) {
            $where['currency'] = $currency;
        }
        
        $channel = Db::name('channel')->where($where)->find();
        
        if ($channel) {
            $this->redis->set($cacheKey, $channel, 60);
        }
        
        return $channel ?: null;
    }

    /**
     * 获取产品信息
     * @param int $productId 产品ID
     * @param string $currency 币种
     * @return array|null
     */
    public function getProduct(int $productId, string $currency = ''): ?array
    {
        $cacheKey = "product:{$productId}:{$currency}";
        
        // 尝试从缓存获取
        $cached = $this->redis->get($cacheKey);
        if ($cached) {
            return $cached;
        }
        
        // 从数据库获取
        $where = ['id' => $productId, 'status' => 1];
        if ($currency) {
            $where['currency'] = $currency;
        }
        
        $product = Db::name('product')->where($where)->find();
        
        if ($product) {
            $this->redis->set($cacheKey, $product, 60);
        }
        
        return $product ?: null;
    }
}
