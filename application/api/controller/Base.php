<?php
// +----------------------------------------------------------------------
// | API模块基类
// +----------------------------------------------------------------------

namespace app\api\controller;

use think\Controller;
use think\Db;

class Base extends Controller
{
    protected $member;
    
    /**
     * 初始化
     */
    public function _initialize()
    {
        header('Content-Type:application/json; charset=utf-8');
        
        // 获取API密钥验证
        $this->checkAuth();
    }
    
    /**
     * 验证API身份
     */
    protected function checkAuth()
    {
        $memberid = input('memberid', 0, 'intval');
        $sign = input('sign', '');
        
        if (empty($memberid) || empty($sign)) {
            $this->apiReturn(0, '参数错误');
        }
        
        $member = Db::name('Member')->find($memberid);
        
        if (!$member) {
            $this->apiReturn(0, '商户不存在');
        }
        
        if ($member['status'] != 1) {
            $this->apiReturn(0, '商户已被禁用');
        }
        
        // 验证签名
        $params = input('post.');
        unset($params['sign']);
        unset($params['s']);
        
        $signData = [];
        foreach ($params as $k => $v) {
            $signData[$k] = $v;
        }
        
        $checkSign = createSign($member['apikey'], $signData);
        
        if ($sign !== $checkSign) {
            $this->apiReturn(0, '签名验证失败');
        }
        
        $this->member = $member;
    }
    
    /**
     * API返回
     */
    protected function apiReturn($code = 0, $msg = '', $data = [])
    {
        $result = [
            'code' => $code,
            'msg' => $msg,
            'data' => $data,
        ];
        
        echo json_encode($result, JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    /**
     * 成功返回
     */
    protected function apiSuccess($data = [], $msg = 'success')
    {
        $this->apiReturn(1, $msg, $data);
    }
    
    /**
     * 失败返回
     */
    protected function apiError($msg = 'error', $code = 0)
    {
        $this->apiReturn($code, $msg);
    }
}
