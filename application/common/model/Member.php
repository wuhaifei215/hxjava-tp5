<?php
// +----------------------------------------------------------------------
// | 商户/用户模型
// +----------------------------------------------------------------------

namespace app\common\model;

use think\Db;

/**
 * 商户/用户模型
 */
class Member
{
    /**
     * 根据ID获取用户信息
     * @param int $id 用户ID
     * @return array|null
     */
    public static function getUserinfo(int $id): ?array
    {
        return Db::name('member')->where('id', $id)->find();
    }
    
    /**
     * 根据商户号获取用户信息
     * @param int $memberId 商户号（ID+10000）
     * @return array|null
     */
    public static function getByMemberId(int $memberId): ?array
    {
        $id = $memberId - 10000;
        return self::getUserinfo($id);
    }
    
    /**
     * 增加余额
     * @param int $userId 用户ID
     * @param float $amount 金额
     * @return int
     */
    public static function incBalance(int $userId, float $amount): int
    {
        return Db::name('member')
            ->where('id', $userId)
            ->inc('balance', $amount)
            ->update();
    }
    
    /**
     * 减少余额
     * @param int $userId 用户ID
     * @param float $amount 金额
     * @return int
     */
    public static function decBalance(int $userId, float $amount): int
    {
        return Db::name('member')
            ->where('id', $userId)
            ->dec('balance', $amount)
            ->update();
    }
    
    /**
     * 增加冻结金额
     * @param int $userId 用户ID
     * @param float $amount 金额
     * @return int
     */
    public static function incFrozen(int $userId, float $amount): int
    {
        return Db::name('member')
            ->where('id', $userId)
            ->inc('blockedbalance', $amount)
            ->update();
    }
    
    /**
     * 减少冻结金额
     * @param int $userId 用户ID
     * @param float $amount 金额
     * @return int
     */
    public static function decFrozen(int $userId, float $amount): int
    {
        return Db::name('member')
            ->where('id', $userId)
            ->dec('blockedbalance', $amount)
            ->update();
    }
    
    /**
     * 余额解冻
     * @param int $userId 用户ID
     * @param float $amount 金额
     * @return bool
     */
    public static function unfreeze(int $userId, float $amount): bool
    {
        Db::startTrans();
        
        try {
            // 减少冻结金额
            self::decFrozen($userId, $amount);
            
            // 增加可用余额
            self::incBalance($userId, $amount);
            
            Db::commit();
            return true;
        } catch (\Exception $e) {
            Db::rollback();
            return false;
        }
    }
    
    /**
     * 获取用户API Key
     * @param int $userId 用户ID
     * @return string
     */
    public static function getApiKey(int $userId): string
    {
        return Db::name('member')
            ->where('id', $userId)
            ->value('apikey') ?: '';
    }
    
    /**
     * 验证API Key
     * @param int $userId 用户ID
     * @param string $apiKey API Key
     * @return bool
     */
    public static function verifyApiKey(int $userId, string $apiKey): bool
    {
        $storedKey = self::getApiKey($userId);
        return $storedKey === $apiKey;
    }
    
    /**
     * 获取用户费率
     * @param int $userId 用户ID
     * @param int $payapiId 支付API ID
     * @return array|null
     */
    public static function getUserRate(int $userId, int $payapiId): ?array
    {
        return Db::name('userrate')
            ->where('userid', $userId)
            ->where('payapiid', $payapiId)
            ->find();
    }
    
    /**
     * 获取提款配置
     * @param int $userId 用户ID
     * @return array|null
     */
    public static function getTikuanConfig(int $userId): ?array
    {
        return Db::name('tikuanconfig')
            ->where('userid', $userId)
            ->where('tkzt', 1)
            ->find();
    }
}
