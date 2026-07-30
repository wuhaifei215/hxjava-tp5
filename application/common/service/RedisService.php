<?php
// +----------------------------------------------------------------------
// | Redis缓存服务
// | 单例模式封装
// +----------------------------------------------------------------------

namespace app\common\service;

use think\facade\Cache;
use think\facade\Env;

/**
 * Redis缓存服务
 */
class RedisService
{
    // 单例实例
    private static $instance = null;
    
    // 连接配置
    protected $config = [];
    
    // 连接对象
    protected $redis = null;

    /**
     * 获取单例实例
     * @return self
     */
    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * 构造函数
     */
    private function __construct()
    {
        $this->config = [
            'host' => Env::get('REDIS_HOST', '127.0.0.1'),
            'port' => Env::get('REDIS_PORT', 6379),
            'password' => Env::get('REDIS_PWD', ''),
            'select' => Env::get('REDIS_SELECT', 0),
            'timeout' => 0,
            'expire' => 0,
            'persistent' => false,
            'prefix' => 'hxjava:',
        ];
    }

    /**
     * 获取Redis连接
     * @return \Redis
     */
    public function getRedis(): \Redis
    {
        if ($this->redis === null) {
            $this->redis = new \Redis();
            $this->redis->connect(
                $this->config['host'],
                $this->config['port']
            );
            
            if (!empty($this->config['password'])) {
                $this->redis->auth($this->config['password']);
            }
            
            if ($this->config['select'] > 0) {
                $this->redis->select($this->config['select']);
            }
        }
        
        return $this->redis;
    }

    // ============================================================================
    // 基础操作
    // ============================================================================

    /**
     * 设置值
     */
    public function set(string $key, $value, int $ttl = 0): bool
    {
        try {
            return Cache::set($key, $value, $ttl);
        } catch (\Exception $e) {
            return $this->getRedis()->set($key, is_array($value) ? json_encode($value) : $value, $ttl);
        }
    }

    /**
     * 获取值
     */
    public function get(string $key)
    {
        try {
            return Cache::get($key);
        } catch (\Exception $e) {
            $result = $this->getRedis()->get($key);
            if ($result !== false) {
                $decoded = json_decode($result, true);
                return $decoded ?? $result;
            }
            return null;
        }
    }

    /**
     * 删除键
     */
    public function del(string $key): int
    {
        try {
            return Cache::rm($key) ? 1 : 0;
        } catch (\Exception $e) {
            return $this->getRedis()->del($key);
        }
    }

    /**
     * 检查键是否存在
     */
    public function exists(string $key): bool
    {
        try {
            return Cache::has($key);
        } catch (\Exception $e) {
            return $this->getRedis()->exists($key) > 0;
        }
    }

    /**
     * 设置过期时间
     */
    public function expire(string $key, int $ttl): bool
    {
        return $this->getRedis()->expire($key, $ttl);
    }

    /**
     * 自增
     */
    public function inc(string $key, int $step = 1): int
    {
        return $this->getRedis()->incrby($key, $step);
    }

    /**
     * 自减
     */
    public function dec(string $key, int $step = 1): int
    {
        return $this->getRedis()->decrby($key, $step);
    }

    // ============================================================================
    // 订单相关
    // ============================================================================

    /**
     * 订单幂等锁
     * @param string $outTradeId 外部订单号
     * @param int $userId 用户ID
     * @param int $ttl 过期时间（秒）
     * @return bool
     */
    public function lockOrder(string $outTradeId, int $userId, int $ttl = 7200): bool
    {
        $key = "order_lock:{$outTradeId}";
        return $this->set($key, $userId, $ttl);
    }

    /**
     * 检查订单是否存在
     * @param string $outTradeId 外部订单号
     * @return bool
     */
    public function orderExists(string $outTradeId): bool
    {
        $key = "order_lock:{$outTradeId}";
        return $this->exists($key);
    }

    /**
     * 订单结果缓存
     * @param string $orderId 订单号
     * @param array $data 订单数据
     * @param int $ttl 过期时间（秒）
     * @return bool
     */
    public function cacheOrderResult(string $orderId, array $data, int $ttl = 7200): bool
    {
        $key = "order_result:{$orderId}";
        return $this->set($key, json_encode($data), $ttl);
    }

    /**
     * 获取订单缓存
     * @param string $orderId 订单号
     * @return array|null
     */
    public function getOrderResult(string $orderId): ?array
    {
        $key = "order_result:{$orderId}";
        $data = $this->get($key);
        return $data ? json_decode($data, true) : null;
    }

    /**
     * 清除订单缓存
     * @param string $orderId 订单号
     */
    public function clearOrderCache(string $orderId): int
    {
        $keys = [
            "order_result:{$orderId}",
        ];
        
        $count = 0;
        foreach ($keys as $key) {
            if ($this->del($key)) {
                $count++;
            }
        }
        
        return $count;
    }

    // ============================================================================
    // 队列操作
    // ============================================================================

    /**
     * 通知队列 - Push
     * @param string $orderId 订单号
     * @return int
     */
    public function pushNotifyQueue(string $orderId): int
    {
        $redis = $this->getRedis();
        return $redis->rPush('notify_queue', $orderId);
    }

    /**
     * 通知队列 - Pop
     * @return string|null
     */
    public function popNotifyQueue(): ?string
    {
        $redis = $this->getRedis();
        $result = $redis->lPop('notify_queue');
        return $result ?: null;
    }

    /**
     * 通知队列 - 阻塞Pop
     * @param int $timeout 超时时间（秒）
     * @return array|null
     */
    public function blpopNotifyQueue(int $timeout = 0): ?array
    {
        $redis = $this->getRedis();
        $result = $redis->blPop(['notify_queue'], $timeout);
        
        if ($result) {
            return ['key' => $result[0], 'value' => $result[1]];
        }
        
        return null;
    }

    /**
     * 代付通知队列 - Push
     * @param string $orderId 订单号
     * @return int
     */
    public function pushDFNotifyQueue(string $orderId): int
    {
        $redis = $this->getRedis();
        return $redis->rPush('notify_queue_df', $orderId);
    }

    /**
     * 代付通知队列 - Pop
     * @return string|null
     */
    public function popDFNotifyQueue(): ?string
    {
        $redis = $this->getRedis();
        $result = $redis->lPop('notify_queue_df');
        return $result ?: null;
    }

    // ============================================================================
    // 分布式锁
    // ============================================================================

    /**
     * 获取锁
     * @param string $key 锁名称
     * @param int $ttl 过期时间（秒）
     * @return bool
     */
    public function lock(string $key, int $ttl = 10): bool
    {
        $redis = $this->getRedis();
        $lockKey = "lock:{$key}";
        $token = uniqid(mt_rand(), true);
        
        // 尝试获取锁
        if ($redis->set($lockKey, $token, ['NX', 'EX' => $ttl])) {
            return true;
        }
        
        return false;
    }

    /**
     * 释放锁
     * @param string $key 锁名称
     * @return bool
     */
    public function unlock(string $key): bool
    {
        $redis = $this->getRedis();
        $lockKey = "lock:{$key}";
        return $redis->del($lockKey) > 0;
    }

    /**
     * 回调处理锁（防止重复处理）
     * @param string $orderId 订单号
     * @param int $ttl 过期时间（秒）
     * @return bool
     */
    public function lockNotify(string $orderId, int $ttl = 120): bool
    {
        $key = "notify_lock:{$orderId}";
        return $this->set($key, 1, $ttl);
    }

    /**
     * 检查回调处理锁
     * @param string $orderId 订单号
     * @return bool
     */
    public function notifyLocked(string $orderId): bool
    {
        $key = "notify_lock:{$orderId}";
        return $this->exists($key);
    }

    // ============================================================================
    // 用户/商户相关
    // ============================================================================

    /**
     * 缓存用户信息
     * @param int $userId 用户ID
     * @param array $userInfo 用户信息
     * @param int $ttl 过期时间（秒）
     * @return bool
     */
    public function cacheUserInfo(int $userId, array $userInfo, int $ttl = 3600): bool
    {
        $key = "userinfo:{$userId}";
        return $this->set($key, json_encode($userInfo), $ttl);
    }

    /**
     * 获取缓存用户信息
     * @param int $userId 用户ID
     * @return array|null
     */
    public function getUserInfo(int $userId): ?array
    {
        $key = "userinfo:{$userId}";
        $data = $this->get($key);
        return $data ? json_decode($data, true) : null;
    }

    /**
     * 清除用户缓存
     * @param int $userId 用户ID
     */
    public function clearUserCache(int $userId): int
    {
        $key = "userinfo:{$userId}";
        return $this->del($key);
    }

    /**
     * 用户操作计数
     * @param int $userId 用户ID
     * @param string $action 操作类型
     * @param int $ttl 计数过期时间
     * @return int
     */
    public function countUserAction(int $userId, string $action, int $ttl = 86400): int
    {
        $key = "user_action:{$userId}:{$action}:" . date('Ymd');
        
        if (!$this->exists($key)) {
            $this->set($key, 0, $ttl);
        }
        
        return $this->inc($key);
    }

    // ============================================================================
    // 通道相关
    // ============================================================================

    /**
     * 缓存通道信息
     * @param int $channelId 通道ID
     * @param array $channelInfo 通道信息
     * @param int $ttl 过期时间（秒）
     * @return bool
     */
    public function cacheChannel(int $channelId, array $channelInfo, int $ttl = 60): bool
    {
        $key = "channel:{$channelId}";
        return $this->set($key, json_encode($channelInfo), $ttl);
    }

    /**
     * 获取缓存通道信息
     * @param int $channelId 通道ID
     * @return array|null
     */
    public function getChannel(int $channelId): ?array
    {
        $key = "channel:{$channelId}";
        $data = $this->get($key);
        return $data ? json_decode($data, true) : null;
    }

    /**
     * 缓存产品信息
     * @param int $productId 产品ID
     * @param array $productInfo 产品信息
     * @param string $currency 币种
     * @param int $ttl 过期时间（秒）
     * @return bool
     */
    public function cacheProduct(int $productId, array $productInfo, string $currency, int $ttl = 60): bool
    {
        $key = "product:{$productId}:{$currency}";
        return $this->set($key, json_encode($productInfo), $ttl);
    }

    /**
     * 获取缓存产品信息
     * @param int $productId 产品ID
     * @param string $currency 币种
     * @return array|null
     */
    public function getProduct(int $productId, string $currency): ?array
    {
        $key = "product:{$productId}:{$currency}";
        $data = $this->get($key);
        return $data ? json_decode($data, true) : null;
    }
}
