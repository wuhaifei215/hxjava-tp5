<?php
// +----------------------------------------------------------------------
// | 路由配置
// +----------------------------------------------------------------------

use think\Route;

Route::get('/', 'admin/index/index');
Route::get('admin', 'admin/index/index');
Route::get('admin/:controller', 'admin/:controller/index');
Route::get('admin/:controller/:action', 'admin/:controller/:action');

Route::get('user', 'user/index/index');
Route::get('user/:controller', 'user/:controller/index');
Route::get('user/:controller/:action', 'user/:controller/:action');

Route::get('home', 'home/index/index');
Route::get('home/:controller', 'home/:controller/index');
Route::get('home/:controller/:action', 'home/:controller/:action');

return [];
