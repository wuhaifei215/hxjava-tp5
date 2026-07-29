<?php
// +----------------------------------------------------------------------
// | 支付核心基础控制器
// +----------------------------------------------------------------------

namespace app\pay\controller;

use app\common\controller\BaseController;
use think\Db;

class Base extends BaseController
{
    /**
     * 获取商户信息
     */
    protected function getMember($memberid)
    {
        $member = Db::name('Member')->where(['id' => $memberid])->find();
        return $member;
    }
    
    /**
     * 获取通道信息
     */
    protected function getChannel($channelId)
    {
        $channel = Db::name('Channel')->where(['id' => $channelId])->find();
        return $channel;
    }
    
    /**
     * 获取通道账号信息
     */
    protected function getChannelAccount($accountId)
    {
        $account = Db::name('ChannelAccount')->where(['id' => $accountId])->find();
        return $account;
    }
}
