# ThinkPHP 5.1 项目

## 环境要求

- PHP >= 5.6
- PDO PHP Extension
- MBstring PHP Extension
- Redis Extension (可选)

## 安装步骤

1. 安装 ThinkPHP 5.1 框架：
```bash
composer install
```

2. 复制环境配置文件：
```bash
cp application/env.example .env
```

3. 修改 `.env` 文件中的数据库配置

4. 配置 Web 服务器（参考 public/.htaccess 或 public/web.config）

## 目录结构

```
hxjava-tp5/
├── application/           # 应用目录
│   ├── common/            # 公共模块
│   │   ├── common/       # 公共函数
│   │   ├── conf/         # 配置文件
│   │   ├── controller/    # 公共控制器
│   │   └── model/        # 公共模型
│   ├── admin/            # 后台管理模块
│   ├── pay/              # 支付核心模块
│   ├── payment/          # 支付通道模块
│   ├── user/             # 用户模块
│   └── cli/              # 命令行模块
├── public/               # WEB 入口目录
├── runtime/              # 运行时目录
├── extend/               # 扩展类库
└── thinkphp/            # 核心框架
```

## 主要改动

### 1. 兼容函数
- `M()` - 模型实例化
- `D()` - 模型实例化（带业务逻辑）
- `C()` - 配置获取
- `session()` - Session操作
- `cookie()` - Cookie操作
- `U()` - URL生成
- `I()` - 获取输入变量
- `get_client_ip()` - 获取客户端IP

### 2. 分表逻辑
保留了 TP 3.2 的分表策略，按日期自动分表。

### 3. 数据库配置
使用 `.env` 文件管理数据库配置。
