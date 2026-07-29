#!/bin/bash
# ThinkPHP 5.1 安装脚本
# 
# 使用方法：
# SSH 登录服务器后执行：
# cd /www/wwwroot/hxjava-tp5
# bash install.sh

echo "========================================"
echo "ThinkPHP 5.1 安装脚本"
echo "========================================"

cd /www/wwwroot/hxjava-tp5

echo ""
echo "[1/5] 创建必要的目录..."
mkdir -p runtime
mkdir -p thinkphp
mkdir -p vendor
echo "[OK] 目录创建完成"

echo ""
echo "[2/5] 检查 composer..."
if ! command -v composer &> /dev/null; then
    echo "[INFO] composer 未安装，正在安装..."
    curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer
    echo "[OK] composer 安装完成"
else
    echo "[OK] composer 已安装: $(composer --version)"
fi

echo ""
echo "[3/5] 切换到稳定版本..."
composer self-update --2

echo ""
echo "[4/5] 安装 ThinkPHP 5.1 及扩展..."
composer require topthink/framework:5.1.* --no-dev --prefer-dist --ignore-platform-reqs

echo ""
echo "[5/5] 安装验证码扩展..."
composer require topthink/think-captcha:^2.0 --no-dev --prefer-dist --ignore-platform-reqs

echo ""
echo "========================================"
echo "安装完成！"
echo "========================================"
echo ""
echo "访问以下地址测试："
echo "  - 安装检测: http://yourdomain.com/check.php"
echo "  - 后台登录: http://yourdomain.com/admin/login.html"
echo ""
