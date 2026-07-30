<?php
// +----------------------------------------------------------------------
// | 支付基础控制器
// +----------------------------------------------------------------------

namespace app\pay\controller;

use think\Controller;
use think\facade\Session;
use think\facade\Log;
use app\common\service\RedisService;
use app\common\service\PayService;

/**
 * 支付基础控制器
 */
class Base extends Controller
{
    // 商户信息
    protected $merchant = [];
    
    // 通道信息
    protected $channel = [];
    
    // Redis服务
    protected $redis;
    
    // 支付服务
    protected $payService;
    
    // 站点配置
    protected $siteConfig = [];

    /**
     * 构造函数
     */
    public function __construct()
    {
        parent::__construct();
        
        $this->redis = RedisService::getInstance();
        $this->payService = new PayService();
        
        // 加载站点配置
        $this->loadSiteConfig();
        
        // 安全过滤
        $this->securityFilter();
    }
    
    /**
     * 加载站点配置
     */
    protected function loadSiteConfig(): void
    {
        $cacheKey = 'site_config';
        $cached = $this->redis->get($cacheKey);
        
        if ($cached) {
            $this->siteConfig = $cached;
        } else {
            $this->siteConfig = db('websiteconfig')->where('websiteid', 0)->find() ?: [];
            $this->redis->set($cacheKey, $this->siteConfig, 3600);
        }
    }
    
    /**
     * 安全过滤
     */
    protected function securityFilter(): void
    {
        $denyParams = ['exp', 'delete', 'update', 'insert'];
        
        foreach ($_REQUEST as $k => $v) {
            if (in_array(strtolower($k), $denyParams)) {
                $this->error('非法参数');
                return;
            }
        }
    }
    
    /**
     * 验证签名
     * @param array $params 参数
     * @return bool
     */
    protected function verifySign(array $params = []): bool
    {
        $params = $params ?: input('post.');
        
        if (!isset($params['pay_md5sign'])) {
            return false;
        }
        
        $sign = $params['pay_md5sign'];
        unset($params['pay_md5sign']);
        
        if (!isset($this->merchant['apikey'])) {
            return false;
        }
        
        $expectedSign = createSign($this->merchant['apikey'], $params);
        
        return strtoupper($sign) === strtoupper($expectedSign);
    }
    
    /**
     * 获取商户信息
     * @param int $memberId 商户号
     * @return bool
     */
    protected function loadMerchant(int $memberId): bool
    {
        // 先从缓存获取
        $cacheKey = "merchant:{$memberId}";
        $cached = $this->redis->get($cacheKey);
        
        if ($cached) {
            $this->merchant = $cached;
            return true;
        }
        
        // 从数据库获取
        $memberId = $memberId - 10000;
        $merchant = db('member')->where('id', $memberId)->find();
        
        if (!$merchant) {
            return false;
        }
        
        $this->merchant = $merchant;
        $this->redis->set($cacheKey, $merchant, 3600);
        
        return true;
    }
    
    /**
     * 验证商户IP白名单
     * @param string $ip IP地址
     * @return bool
     */
    protected function verifyIpWhitelist(string $ip = ''): bool
    {
        $ip = $ip ?: getRealIp();
        $whitelist = $this->merchant['df_ip'] ?? '';
        
        if (empty($whitelist)) {
            return true;
        }
        
        return checkDfIp($ip, $whitelist);
    }
    
    /**
     * 获取通道信息
     * @param int $channelId 通道ID
     * @param string $currency 币种
     * @return array|null
     */
    protected function getChannelInfo(int $channelId, string $currency = ''): ?array
    {
        return $this->payService->getChannel($channelId, $currency);
    }
    
    /**
     * 获取产品信息
     * @param int $productId 产品ID
     * @param string $currency 币种
     * @return array|null
     */
    protected function getProductInfo(int $productId, string $currency = ''): ?array
    {
        return $this->payService->getProduct($productId, $currency);
    }
    
    /**
     * 检查产品是否开启
     * @param int $productId 产品ID
     * @param string $currency 币种
     * @return bool
     */
    protected function checkProductOpen(int $productId, string $currency = ''): bool
    {
        $product = $this->getProductInfo($productId, $currency);
        
        return !empty($product);
    }
    
    /**
     * 检查用户通道配置
     * @param int $userId 用户ID
     * @param int $productId 产品ID
     * @return array|null
     */
    protected function getUserChannel(int $userId, int $productId): ?array
    {
        $cacheKey = "user_channel:{$userId}:{$productId}";
        $cached = $this->redis->get($cacheKey);
        
        if ($cached) {
            return $cached;
        }
        
        $channel = db('product_user')
            ->where('userid', $userId)
            ->where('pid', $productId)
            ->where('status', 1)
            ->find();
        
        if ($channel) {
            $this->redis->set($cacheKey, $channel, 60);
        }
        
        return $channel;
    }
    
    /**
     * 计算权重获取通道
     * @param array $channels 通道列表
     * @return array|null
     */
    protected function selectChannelByWeight(array $channels): ?array
    {
        if (empty($channels)) {
            return null;
        }
        
        if (count($channels) === 1) {
            return $channels[0];
        }
        
        return getWeight($channels);
    }
    
    /**
     * 记录日志
     * @param string $title 标题
     * @param string $content 内容
     */
    protected function log(string $title, string $content): void
    {
        log_place_order($title, date('Y-m-d H:i:s'), $content);
    }
    
    /**
     * 返回成功
     * @param string $msg 消息
     * @param array $data 数据
     */
    protected function success(string $msg = 'success', array $data = []): void
    {
        $this->result(['status' => 'success', 'msg' => $msg, 'data' => $data]);
    }
    
    /**
     * 返回错误
     * @param string $msg 消息
     * @param array $data 数据
     */
    protected function error(string $msg = 'error', array $data = []): void
    {
        $this->result(['status' => 'error', 'msg' => $msg, 'data' => $data]);
    }
    
    /**
     * 返回结果
     * @param array $data 数据
     */
    protected function result(array $data): void
    {
        header('Content-Type:application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
