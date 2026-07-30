<?php
// +----------------------------------------------------------------------
// | 路由定义
// +----------------------------------------------------------------------

use think\facade\Route;

// 支付模块路由
Route::group('pay', function () {
    // 支付接口
    Route::post('create', 'pay.Pay/create');
    Route::post('notify', 'pay.Pay/notify');
    Route::post('callback', 'pay.Pay/callback');
    Route::post('query', 'pay.Pay/query');
    Route::post('checkstatus', 'pay.Pay/checkstatus');
});

// 管理后台路由
Route::group('admin', function () {
    // 登录
    Route::get('/', 'admin.Index/dashboard');
    Route::get('login/index', 'admin.Login/index');
    Route::post('login/login', 'admin.Login/login');
    Route::get('login/logout', 'admin.Login/logout');
    
    // 首页
    Route::get('index/index', 'admin.Index/index');
    Route::get('index/dashboard', 'admin.Index/dashboard');
    Route::get('index/welcome', 'admin.Index/welcome');
    Route::get('index/changePassword', 'admin.Index/changePassword');
    Route::post('index/clearCache', 'admin.Index/clearCache');
    
    // 订单管理
    Route::get('order/index', 'admin.Order/index');
    Route::get('order/lists', 'admin.Order/lists');
    Route::get('order/detail', 'admin.Order/detail');
    Route::get('order/export', 'admin.Order/export');
    
    // 代付管理
    Route::get('payment/index', 'admin.Payment/index');
    Route::get('payment/lists', 'admin.Payment/lists');
    Route::get('payment/detail', 'admin.Payment/detail');
    Route::get('payment/export', 'admin.Payment/export');
    Route::post('payment/manual', 'admin.Payment/manual');
    
    // 商户管理
    Route::get('member/index', 'admin.Member/index');
    Route::get('member/lists', 'admin.Member/lists');
    Route::get('member/detail', 'admin.Member/detail');
    Route::get('member/add', 'admin.Member/add');
    Route::get('member/edit', 'admin.Member/edit');
    Route::post('member/add', 'admin.Member/add');
    Route::post('member/edit', 'admin.Member/edit');
    Route::post('member/resetPassword', 'admin.Member/resetPassword');
    Route::post('member/setrate', 'admin.Member/setrate');
    Route::post('member/money', 'admin.Member/money');
    Route::post('member/status', 'admin.Member/status');
    
    // 通道管理
    Route::get('channel/index', 'admin.Channel/index');
    Route::get('channel/lists', 'admin.Channel/lists');
    Route::get('channel/detail', 'admin.Channel/detail');
    Route::get('channel/add', 'admin.Channel/add');
    Route::get('channel/edit', 'admin.Channel/edit');
    Route::post('channel/add', 'admin.Channel/add');
    Route::post('channel/edit', 'admin.Channel/edit');
    Route::post('channel/status', 'admin.Channel/status');
    Route::post('channel/toggleControl', 'admin.Channel/toggleControl');
    Route::post('channel/delete', 'admin.Channel/delete');
})->middleware(\app\common\middleware\Auth::class);

// 首页
Route::get('/', 'index.Index/index');
Route::get('index/index', 'index.Index/index');
