<?php
// +----------------------------------------------------------------------
// | 支付主控制器
// | 核心支付接口 - 创建订单、处理回调
// +----------------------------------------------------------------------

namespace app\pay\controller;

use think\Db;
use think\facade\Log;

/**
 * 支付主控制器
 */
class Pay extends Base
{
    /**
     * 创建订单
     */
    public function create()
    {
        try {
            // 1. 获取参数
            $memberId = input('post.pay_memberid/d', 0);
            $amount = input('post.pay_amount/s', '0');
            $outTradeNo = input('post.pay_orderid/s', '');
            $notifyUrl = input('post.pay_notifyurl/s', '');
            $callbackUrl = input('post.pay_callbackurl/s', '');
            $productName = input('post.pay_productname/s', '');
            $bankcode = input('post.pay_bankcode/d', 0);
            $currency = input('post.pay_currency/s', 'PHP');
            $attach = input('post.pay_attach/s', '');
            $applyDate = input('post.pay_applydate/s', '');
            
            // 2. 基本验证
            if (!$memberId || $memberId <= 0) {
                return $this->error('不存在的商户编号!');
            }
            
            if (!$outTradeNo) {
                return $this->error('订单号不合法!');
            }
            
            if (!$amount || floatval($amount) <= 0) {
                return $this->error('金额不能为空');
            }
            
            if (!$notifyUrl) {
                return $this->error('服务端通知地址不能为空!');
            }
            
            if (!$currency) {
                return $this->error('国家货币不能为空!');
            }
            
            // 3. 验证商户
            if (!$this->loadMerchant($memberId)) {
                return $this->error('商户不存在!');
            }
            
            // 4. 验证签名
            if (!$this->verifySign()) {
                return $this->error('签名验证失败');
            }
            
            // 5. 验证IP白名单
            if (!$this->verifyIpWhitelist()) {
                return $this->error('The submitted IP address has not been reported!');
            }
            
            // 6. 检查产品是否开启
            if (!$this->checkProductOpen($bankcode, $currency)) {
                return $this->error('暂时无法连接支付服务器!');
            }
            
            // 7. 检查用户通道配置
            $userChannel = $this->getUserChannel($memberId - 10000, $bankcode);
            if (!$userChannel) {
                return $this->error('该通道已关闭!');
            }
            
            // 8. 幂等检查
            if ($this->redis->orderExists($outTradeNo)) {
                return $this->error('重复订单!');
            }
            
            // 9. 获取通道信息
            $channelId = $userChannel['channel'] ?? 0;
            if (!$channelId) {
                return $this->error('通道未配置!');
            }
            
            $channel = $this->getChannelInfo($channelId, $currency);
            if (!$channel) {
                return $this->error('通道信息不存在!');
            }
            
            // 10. 风控检查
            $riskResult = $this->checkRisk($memberId - 10000, $amount, $currency);
            if ($riskResult !== true) {
                return $this->error('商户: ' . $riskResult);
            }
            
            // 11. 通道风控
            $channelRiskResult = $this->checkChannelRisk($channel, $amount);
            if ($channelRiskResult !== true) {
                return $this->error('通道: ' . $channelRiskResult);
            }
            
            // 12. 计算手续费
            $feeData = $this->payService->calculateFee($memberId - 10000, floatval($amount), $bankcode);
            
            // 13. 获取产品信息
            $product = $this->getProductInfo($bankcode, $currency);
            
            // 14. 构建订单数据
            $orderId = $this->payService->generateOrderId();
            $applyTime = time();
            
            $orderData = [
                'pay_memberid' => $memberId,
                'pay_orderid' => $orderId,
                'pay_amount' => floatval($amount),
                'pay_poundage' => $feeData['fee'],
                'pay_actualamount' => $feeData['actual_amount'],
                'pay_applydate' => $applyTime,
                'pay_bankcode' => $bankcode,
                'pay_bankname' => $product['name'] ?? '',
                'pay_notifyurl' => $notifyUrl,
                'pay_callbackurl' => $callbackUrl,
                'pay_status' => 0,
                'pay_tongdao' => $channel['code'] ?? '',
                'pay_zh_tongdao' => $channel['title'] ?? '',
                'pay_productname' => $productName,
                'out_trade_id' => $outTradeNo,
                'paytype' => $channel['paytype'] ?? 0,
                'memberid' => $channel['mch_id'] ?? '',
                'key' => $channel['signkey'] ?? '',
                'account' => $channel['appid'] ?? '',
                'pay_channel_account' => $channel['title'] ?? '',
                'pay_ytongdao' => $userChannel['payname'] ?? '',
                'pay_yzh_tongdao' => $userChannel['title'] ?? '',
                'account_id' => $userChannel['account_id'] ?? 0,
                'channel_id' => $channelId,
                't' => $feeData['t'],
                'currency' => $currency,
                'attach' => $attach,
            ];
            
            // 15. 保存订单
            $result = $this->saveOrder($orderData);
            
            if ($result) {
                // 设置幂等锁
                $this->redis->lockOrder($outTradeNo, $memberId);
                
                return $this->success('订单创建成功', [
                    'orderid' => $orderId,
                    'out_trade_id' => $outTradeNo,
                    'amount' => $amount,
                    'datetime' => date('Y-m-d H:i:s', $applyTime),
                ]);
            }
            
            return $this->error('订单创建失败');
            
        } catch (\Exception $e) {
            Log::error('Pay create error: ' . $e->getMessage() . "\n" . $e->getTraceAsString());
            return $this->error('系统错误');
        }
    }
    
    /**
     * 保存订单
     * @param array $data 订单数据
     * @return int|string
     */
    protected function saveOrder(array $data)
    {
        $orderModel = new \app\common\model\Order();
        return $orderModel->createOrder($data);
    }
    
    /**
     * 用户风控检查
     * @param int $userId 用户ID
     * @param float $amount 金额
     * @param string $currency 币种
     * @return bool|string
     */
    protected function checkRisk(int $userId, float $amount, string $currency)
    {
        // TODO: 实现用户风控逻辑
        // 可以参考TP3版本的 UserRiskcontrolLogic
        
        return true;
    }
    
    /**
     * 通道风控检查
     * @param array $channel 通道信息
     * @param float $amount 金额
     * @return bool|string
     */
    protected function checkChannelRisk(array $channel, float $amount)
    {
        // 检查通道状态
        if (($channel['offline_status'] ?? 0) == 0 && ($channel['control_status'] ?? 0) == 1) {
            // 通道风控下线
            return '通道已下线';
        }
        
        // TODO: 更多风控检查...
        
        return true;
    }
    
    /**
     * 支付回调
     */
    public function notify()
    {
        $orderId = input('post.pay_orderid/s', '');
        
        if (!$orderId) {
            echo 'fail';
            return;
        }
        
        // 幂等检查
        if ($this->redis->notifyLocked($orderId)) {
            echo 'success';
            return;
        }
        
        try {
            $result = $this->payService->handleNotify($orderId);
            
            if ($result) {
                echo 'success';
            } else {
                echo 'fail';
            }
        } catch (\Exception $e) {
            Log::error('Notify error: ' . $e->getMessage());
            echo 'fail';
        }
    }
    
    /**
     * 支付成功回调页面
     */
    public function callback()
    {
        $orderId = input('get.orderid/s', '');
        
        if (!$orderId) {
            $this->error('订单号不能为空');
        }
        
        $orderModel = new \app\common\model\Order();
        $order = $orderModel->findByOrderId($orderId);
        
        if (!$order) {
            $this->error('订单不存在');
        }
        
        $this->assign('order', $order);
        $this->assign('title', '支付成功');
        
        return $this->fetch();
    }
    
    /**
     * 订单查询
     */
    public function query()
    {
        $orderId = input('post.pay_orderid/s', '');
        
        if (!$orderId) {
            return $this->error('订单号不能为空');
        }
        
        $orderModel = new \app\common\model\Order();
        $order = $orderModel->findByOrderId($orderId);
        
        if (!$order) {
            return $this->error('订单不存在');
        }
        
        return $this->success('查询成功', [
            'pay_orderid' => $order['pay_orderid'],
            'out_trade_id' => $order['out_trade_id'],
            'pay_status' => $order['pay_status'],
            'pay_amount' => $order['pay_amount'],
            'pay_successdate' => $order['pay_successdate'] ? date('Y-m-d H:i:s', $order['pay_successdate']) : '',
        ]);
    }
    
    /**
     * 订单状态检查（轮询用）
     */
    public function checkstatus()
    {
        $orderId = input('post.orderid/s', '');
        
        if (!$orderId) {
            return $this->error('订单号不能为空');
        }
        
        $orderModel = new \app\common\model\Order();
        $order = $orderModel->findByOrderId($orderId);
        
        if (!$order) {
            return json(['status' => 'error', 'msg' => '订单不存在']);
        }
        
        if ($order['pay_status'] != 0) {
            return json([
                'status' => 'ok',
                'callback' => url('pay.pay/callback', [
                    'orderid' => $orderId,
                    'pay_memberid' => $order['pay_memberid'],
                ]),
            ]);
        }
        
        return json(['status' => 'no', 'orderid' => $orderId]);
    }
}
