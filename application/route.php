<?php
// +----------------------------------------------------------------------
// | 路由配置文件
// +----------------------------------------------------------------------

use think\Route;

Route::group('admin', function () {
    // 登录
    Route::get('login', 'admin/login/index');
    Route::post('login/checkLogin', 'admin/login/checkLogin');
    Route::get('login/verifycode', 'admin/login/verifycode');
    Route::get('login/loginout', 'admin/login/loginout');
    
    // 首页
    Route::get('index', 'admin/index/index');
    Route::get('index/main', 'admin/index/main');
    Route::get('index/clearCache', 'admin/index/clearCache');
    
    // 用户管理
    Route::get('user', 'admin/user/index');
    Route::get('user/index', 'admin/user/index');
    Route::get('user/detail/:id', 'admin/user/detail');
    Route::get('user/add', 'admin/user/add');
    Route::get('user/edit/:id', 'admin/user/edit');
    Route::post('user/save', 'admin/user/save');
    Route::post('user/delete', 'admin/user/delete');
    Route::post('user/status', 'admin/user/status');
    Route::post('user/resetPassword', 'admin/user/resetPassword');
    Route::get('user/adjustBalance/:id', 'admin/user/adjustBalance');
    Route::post('user/adjustBalance', 'admin/user/adjustBalance');
    Route::post('user/export', 'admin/user/export');
    Route::post('user/batch', 'admin/user/batch');
    
    // 订单管理
    Route::get('order', 'admin/order/index');
    Route::get('order/index', 'admin/order/index');
    Route::get('order/detail/:id', 'admin/order/detail');
    Route::post('order/changeStatus', 'admin/order/changeStatus');
    Route::post('order/resendNotify', 'admin/order/resendNotify');
    Route::post('order/export', 'admin/order/export');
    
    // 其他路由...
}, []);

Route::group('home', function () {
    // 首页
    Route::get('index', 'home/index/index');
    Route::get('index/rate', 'home/index/rate');
    Route::get('index/download', 'home/index/download');
    Route::get('index/contact', 'home/index/contact');
    Route::get('index/generateQrcode', 'home/index/generateQrcode');
    
    // 登录
    Route::get('login', 'home/login/index');
    Route::get('login/index', 'home/login/index');
    Route::post('login/checkLogin', 'home/login/checkLogin');
    Route::get('login/register', 'home/login/register');
    Route::post('login/doRegister', 'home/login/doRegister');
    Route::get('login/loginout', 'home/login/loginout');
    Route::get('login/findPassword', 'home/login/findPassword');
    Route::post('login/doFindPassword', 'home/login/doFindPassword');
    Route::get('login/resetPassword', 'home/login/resetPassword');
    Route::post('login/resetPassword', 'home/login/resetPassword');
    Route::get('login/verify', 'home/login/verify');
    
    // 商户后台
    Route::get('user', 'home/user/index');
    Route::get('user/index', 'home/user/index');
    Route::get('user/profile', 'home/user/profile');
    Route::post('user/saveProfile', 'home/user/saveProfile');
    Route::get('user/changePassword', 'home/user/changePassword');
    Route::post('user/changePassword', 'home/user/changePassword');
    Route::get('user/changePayPassword', 'home/user/changePayPassword');
    Route::post('user/changePayPassword', 'home/user/changePayPassword');
    Route::get('user/apiKey', 'home/user/apiKey');
    Route::post('user/apiKey', 'home/user/apiKey');
    Route::get('user/channels', 'home/user/channels');
    Route::get('user/moneyLog', 'home/user/moneyLog');
    Route::get('user/balance', 'home/user/balance');
    
    // 其他路由...
}, []);

// 默认路由
Route::get('/', 'index/index/index');
Route::get('user', 'home/login/index');
Route::get('user/login', 'home/login/index');
Route::get('user/register', 'home/login/register');

return [];
