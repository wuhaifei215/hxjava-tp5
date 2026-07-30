# HXJAVA Payment System - ThinkPHP 5.1

支付系统 ThinkPHP 5.1 升级版

## 环境要求

- PHP >= 7.2.0
- MySQL 5.6+
- Redis 3.0+
- Nginx / Apache

## 安装

```bash
# 1. 安装依赖
composer install

# 2. 配置环境变量
cp .env.example .env
# 编辑 .env 配置数据库和Redis

# 3. 创建运行时目录
mkdir -p runtime
chmod -R 777 runtime

# 4. 配置Web服务器 (Nginx)
```

## Nginx 配置示例

```nginx
server {
    listen 80;
    server_name api.hxjava.com;
    root /path/to/hxjava-tp5/public;
    
    location / {
        if (!-e $request_filename) {
            rewrite  ^(.*)$  /index.php?s=$1  last;
            break;
        }
    }
    
    location ~ \.php$ {
        fastcgi_pass   127.0.0.1:9000;
        fastcgi_index  index.php;
        fastcgi_param  SCRIPT_FILENAME  $document_root$fastcgi_script_name;
        include        fastcgi_params;
    }
}
```

## 目录结构

```
hxjava-tp5/
├── application/           # 应用目录
│   ├── common/          # 公共模块
│   │   ├── model/       # 模型层
│   │   ├── service/     # 服务层
│   │   ├── middleware/  # 中间件
│   │   └── function.php # 公共函数
│   ├── pay/             # 支付模块
│   ├── payment/        # 代付模块
│   ├── admin/          # 后台管理
│   └── user/           # 商户模块
├── config/             # 配置文件
├── public/             # Web入口
├── runtime/           # 运行时目录
├── think              # CLI入口
├── composer.json      # 依赖配置
└── .env               # 环境配置
```

## 主要功能

### 支付接口

```
POST /pay/create        # 创建订单
POST /pay/notify        # 支付回调
POST /pay/query         # 订单查询
```

### 代付接口

```
POST /payment/create     # 创建代付
POST /payment/query      # 代付查询
```

## 配置说明

### 数据库配置 (.env)

```
DB_HOST=127.0.0.1
DB_NAME=hxjava
DB_USER=root
DB_PWD=
DB_PORT=3306
DB_PREFIX=pay_
```

### Redis配置

```
REDIS_HOST=127.0.0.1
REDIS_PORT=6379
REDIS_PWD=
```

## 开发

### 运行测试

```bash
composer test
```

### 命令行

```bash
# 启动队列消费者
php think queue:work

# 清理缓存
php think cache:clear
```

## License

Proprietary - All rights reserved
