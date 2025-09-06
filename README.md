# Phantom App Server

一个基于PHP的App服务端，提供用户注册登录、AI角色管理、聊天功能等服务。

## 功能特性

- 🔐 **用户认证**: 手机号注册登录，短信验证码验证
- 🤖 **AI角色管理**: 多种AI角色，支持自定义角色属性
- 💬 **智能聊天**: 与AI角色进行对话，支持会话管理
- 👤 **用户管理**: 用户资料管理，头像上传
- 📱 **移动端友好**: 专为移动App设计的API接口
- 🔒 **安全可靠**: JWT认证，数据加密传输

## 技术栈

- **PHP 7.4+**
- **MySQL 5.7+**
- **Nginx**
- **Composer**
- **JWT (Firebase)**
- **阿里云短信服务**

## 快速开始

### 环境要求

- PHP 7.4 或更高版本
- MySQL 5.7 或更高版本
- Nginx 或 Apache
- Composer
- 阿里云短信服务账号

### 本地开发

1. **克隆项目**
```bash
git clone <repository-url>
cd phantom-php-server
```

2. **安装依赖**
```bash
composer install
```

3. **配置环境**
```bash
cp env.example .env
# 编辑 .env 文件，配置数据库和其他参数
```

4. **创建数据库**
```bash
mysql -u root -p < database/schema.sql
```

5. **启动开发服务器**
```bash
composer serve
# 或
php -S localhost:8000 -t public
```

6. **访问应用**
打开浏览器访问 `http://localhost:8000`

### 生产环境部署

#### 阿里云ECS部署

1. **准备服务器**
   - 购买阿里云ECS实例（推荐Ubuntu 20.04）
   - 配置安全组，开放80、443端口
   - 获取公网IP

2. **运行部署脚本**
```bash
# 将项目上传到服务器
scp -r . root@your-server-ip:/var/www/phantom-php-server/

# 登录服务器
ssh root@your-server-ip

# 运行部署脚本
cd /var/www/phantom-php-server
chmod +x deploy.sh
./deploy.sh
```

3. **配置域名**
   - 在阿里云域名控制台添加A记录
   - 配置SSL证书（推荐使用Let's Encrypt）

4. **配置环境变量**
```bash
# 编辑配置文件
nano /var/www/phantom-php-server/.env

# 配置以下参数：
DB_HOST=localhost
DB_NAME=phantom_app
DB_USER=phantom_user
DB_PASS=phantom_password_2024
JWT_SECRET=your_jwt_secret_key_here
SMS_ACCESS_KEY_ID=your_access_key_id
SMS_ACCESS_KEY_SECRET=your_access_key_secret
SMS_SIGN_NAME=your_sign_name
SMS_TEMPLATE_CODE=your_template_code
AI_API_KEY=your_ai_api_key
```

#### 手动部署

1. **安装环境**
```bash
# Ubuntu/Debian
apt update
apt install nginx mysql-server php7.4-fpm php7.4-mysql composer

# CentOS/RHEL
yum install nginx mysql-server php-fpm php-mysql composer
```

2. **配置数据库**
```bash
mysql -u root -p
CREATE DATABASE phantom_app CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'phantom_user'@'localhost' IDENTIFIED BY 'your_password';
GRANT ALL PRIVILEGES ON phantom_app.* TO 'phantom_user'@'localhost';
FLUSH PRIVILEGES;
```

3. **配置Nginx**
```bash
# 复制配置文件
cp nginx.conf /etc/nginx/sites-available/phantom-php-server
ln -s /etc/nginx/sites-available/phantom-php-server /etc/nginx/sites-enabled/
rm /etc/nginx/sites-enabled/default

# 测试配置
nginx -t

# 重启服务
systemctl restart nginx
systemctl restart php7.4-fpm
```

4. **部署代码**
```bash
# 上传代码到 /var/www/phantom-php-server
# 安装依赖
composer install --no-dev --optimize-autoloader

# 设置权限
chown -R www-data:www-data /var/www/phantom-php-server
chmod -R 755 /var/www/phantom-php-server
chmod -R 777 /var/www/phantom-php-server/public/uploads
```

## 配置说明

### 环境变量配置

| 变量名 | 说明 | 示例 |
|--------|------|------|
| `DB_HOST` | 数据库主机 | localhost |
| `DB_NAME` | 数据库名 | phantom_app |
| `DB_USER` | 数据库用户名 | phantom_user |
| `DB_PASS` | 数据库密码 | your_password |
| `JWT_SECRET` | JWT密钥 | your_jwt_secret_key |
| `SMS_ACCESS_KEY_ID` | 阿里云AccessKey ID | LTAI4xxx |
| `SMS_ACCESS_KEY_SECRET` | 阿里云AccessKey Secret | xxx |
| `SMS_SIGN_NAME` | 短信签名 | 你的应用 |
| `SMS_TEMPLATE_CODE` | 短信模板代码 | SMS_123456 |
| `AI_API_KEY` | AI服务API密钥 | sk-xxx |

### 阿里云短信服务配置

1. 登录阿里云控制台
2. 开通短信服务
3. 创建短信签名和模板
4. 获取AccessKey ID和Secret
5. 在.env文件中配置相关参数

## API文档

详细的API文档请参考 [API.md](./API.md)

## 目录结构

```
phantom-php-server/
├── public/                 # 公共目录
│   ├── index.php          # 入口文件
│   └── uploads/           # 上传文件目录
├── src/                   # 源代码目录
│   ├── Core/              # 核心类
│   ├── Controllers/        # 控制器
│   ├── Services/          # 服务类
│   └── Utils/             # 工具类
├── database/              # 数据库相关
│   └── schema.sql         # 数据库结构
├── vendor/                # Composer依赖
├── .env.example           # 环境变量示例
├── composer.json          # Composer配置
├── nginx.conf             # Nginx配置
├── deploy.sh              # 部署脚本
└── README.md              # 说明文档
```

## 开发指南

### 添加新的API接口

1. 在 `src/Controllers/` 中创建控制器
2. 在 `public/index.php` 中添加路由
3. 实现相应的业务逻辑

### 数据库操作

使用 `Database` 类进行数据库操作：

```php
use Phantom\Core\Database;

$db = Database::getInstance();

// 查询
$user = $db->fetch("SELECT * FROM users WHERE id = ?", [$id]);

// 插入
$id = $db->insert('users', ['name' => 'John', 'email' => 'john@example.com']);

// 更新
$db->update('users', ['name' => 'Jane'], 'id = ?', [$id]);

// 删除
$db->delete('users', 'id = ?', [$id]);
```

## 常见问题

### 1. 短信发送失败
- 检查阿里云短信服务配置
- 确认AccessKey权限
- 验证短信签名和模板

### 2. AI服务调用失败
- 检查AI API密钥配置
- 确认网络连接
- 查看错误日志

### 3. 文件上传失败
- 检查uploads目录权限
- 确认文件大小限制
- 验证文件类型

## 许可证

MIT License

## 贡献

欢迎提交Issue和Pull Request！

## 联系方式

如有问题，请联系开发团队。
