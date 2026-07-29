# 支付平台 TP5 升级版

## 项目简介

本项目是从 ThinkPHP 3.2 升级到 ThinkPHP 5.0 的支付平台系统。

## 目录结构

```
hxjava-tp5/
├── application/          # 应用目录
│   ├── admin/          # 后台管理模块
│   ├── api/            # API接口模块
│   ├── common/          # 公共模块
│   ├── home/           # 前台模块
│   ├── payment/        # 支付通道模块
│   ├── user/           # 商户模块
│   ├── config.php      # 应用配置
│   ├── database.php    # 数据库配置
│   └── route.php       # 路由配置
├── public/             # Web根目录
│   └── static/         # 静态资源
├── thinkphp/           # TP5框架
├── composer.json       # 依赖配置
├── index.php           # 入口文件
└── .env               # 环境配置
```

## 主要模块

### 1. 后台管理 (admin)
- 管理员管理
- 商户管理
- 订单管理
- 渠道管理
- 提现管理
- 系统设置

### 2. 商户模块 (user)
- 登录/注册
- 订单查询
- 提现申请
- 账户管理

### 3. 支付模块 (payment)
- 扫码支付
- 代付功能
- 异步回调处理

### 4. API模块 (api)
- 支付接口
- 代付接口
- 订单查询

## 安装步骤

1. 安装依赖
```bash
composer install
```

2. 配置数据库
编辑 `.env` 文件：
```
DB_HOST=127.0.0.1
DB_NAME=hxjava
DB_USER=root
DB_PWD=your_password
```

3. 导入数据库
```bash
mysql -u root -p hxjava < marsdb.sql
```

4. 访问后台
```
http://localhost/admin
```

## 主要改动 (TP3.2 → TP5)

### 控制器改动
- 命名空间从 `namespace Module\Controller` 改为 `namespace app\module\controller`
- 继承从 `Think\Controller` 改为 `think\Controller`
- `D()` 改为 `model()` 或直接使用 `Db::name()`
- `M()` 改为 `Db::name()`
- `C()` 改为 `config()`
- `session()` 改为 `Session::get/set`

### 模型改动
- 继承从 `Think\Model` 改为 `think\Model`
- 自动验证改为验证器
- 自动完成改为模型类型转换

### 视图改动
- 标签从 `<volist>` 改为 `volist`
- `{:U('xxx')}` 改为 `{:url('xxx')}`
- `{:C('xxx')}` 改为 `{:config('xxx')}`

## 数据库表前缀

默认: `pay_`

主要表:
- `pay_admin` - 管理员表
- `pay_member` - 商户表
- `pay_order` - 订单表
- `pay_wttklist` - 提现表
- `pay_moneychange` - 账变表
- `pay_channel` - 通道表
- `pay_paytype` - 支付类型表
- `pay_pay_for_another` - 代付配置表

## 订单分表

订单表按月分表：
- `pay_order_202501`
- `pay_order_202502`
...

## 注意事项

1. 保持 `.env` 文件安全，不要提交到版本库
2. 生产环境请关闭 `APP_DEBUG`
3. 建议使用 Redis 缓存
4. 注意 SQL 注入防护
