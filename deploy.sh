#!/bin/bash

# Phantom PHP Server 部署脚本
# 适用于阿里云ECS服务器

set -e

echo "开始部署 Phantom PHP Server..."

# 检查是否为root用户
if [ "$EUID" -ne 0 ]; then
    echo "请使用root用户运行此脚本"
    exit 1
fi

# 更新系统包
echo "更新系统包..."
apt update && apt upgrade -y

# 安装必要的软件包
echo "安装必要软件包..."
apt install -y nginx mysql-server php7.4-fpm php7.4-mysql php7.4-curl php7.4-json php7.4-mbstring php7.4-xml php7.4-zip composer git

# 启动服务
echo "启动服务..."
systemctl start nginx
systemctl start mysql
systemctl start php7.4-fpm
systemctl enable nginx
systemctl enable mysql
systemctl enable php7.4-fpm

# 配置MySQL
echo "配置MySQL..."
mysql -e "CREATE DATABASE IF NOT EXISTS phantom_app CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -e "CREATE USER IF NOT EXISTS 'phantom_user'@'localhost' IDENTIFIED BY 'phantom_password_2024';"
mysql -e "GRANT ALL PRIVILEGES ON phantom_app.* TO 'phantom_user'@'localhost';"
mysql -e "FLUSH PRIVILEGES;"

# 创建项目目录
echo "创建项目目录..."
mkdir -p /var/www/phantom-php-server
cd /var/www/phantom-php-server

# 如果项目已存在，备份并更新
if [ -d ".git" ]; then
    echo "更新项目代码..."
    git pull origin main
else
    echo "克隆项目代码..."
    # 这里需要替换为你的Git仓库地址
    # git clone https://github.com/your-username/phantom-php-server.git .
fi

# 安装Composer依赖
echo "安装Composer依赖..."
composer install --no-dev --optimize-autoloader

# 设置文件权限
echo "设置文件权限..."
chown -R www-data:www-data /var/www/phantom-php-server
chmod -R 755 /var/www/phantom-php-server
chmod -R 777 /var/www/phantom-php-server/public/uploads

# 复制环境配置文件
echo "配置环境变量..."
if [ ! -f ".env" ]; then
    cp env.example .env
    echo "请编辑 /var/www/phantom-php-server/.env 文件，配置数据库和其他参数"
fi

# 导入数据库结构
echo "导入数据库结构..."
mysql -u phantom_user -pphantom_password_2024 phantom_app < database/schema.sql

# 配置Nginx
echo "配置Nginx..."
cp nginx.conf /etc/nginx/sites-available/phantom-php-server
ln -sf /etc/nginx/sites-available/phantom-php-server /etc/nginx/sites-enabled/
rm -f /etc/nginx/sites-enabled/default

# 测试Nginx配置
echo "测试Nginx配置..."
nginx -t

# 重启服务
echo "重启服务..."
systemctl reload nginx
systemctl restart php7.4-fpm

# 配置防火墙
echo "配置防火墙..."
ufw allow 22/tcp
ufw allow 80/tcp
ufw allow 443/tcp
ufw --force enable

# 设置定时任务（可选）
echo "设置定时任务..."
# 清理过期的短信验证码
(crontab -l 2>/dev/null; echo "0 */6 * * * cd /var/www/phantom-php-server && php -r \"require 'vendor/autoload.php'; \\Phantom\\Core\\Database::init(); \\Phantom\\Core\\Database::getInstance()->query('DELETE FROM sms_codes WHERE expires_at < NOW()');\"") | crontab -

echo "部署完成！"
echo "请访问 http://your-server-ip 查看应用"
echo "记得编辑 /var/www/phantom-php-server/.env 文件配置相关参数"
