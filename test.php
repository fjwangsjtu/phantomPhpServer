<?php
/**
 * 简单的项目测试文件
 */

// 检查PHP版本
echo "PHP版本: " . PHP_VERSION . "\n";

// 检查必要的扩展
$required_extensions = ['pdo', 'pdo_mysql', 'json', 'curl', 'mbstring'];
$missing_extensions = [];

foreach ($required_extensions as $ext) {
    if (!extension_loaded($ext)) {
        $missing_extensions[] = $ext;
    }
}

if (empty($missing_extensions)) {
    echo "✓ 所有必要的PHP扩展都已安装\n";
} else {
    echo "✗ 缺少以下PHP扩展: " . implode(', ', $missing_extensions) . "\n";
}

// 检查Composer
if (file_exists('vendor/autoload.php')) {
    echo "✓ Composer依赖已安装\n";
} else {
    echo "✗ 请运行 'composer install' 安装依赖\n";
}

// 检查环境配置文件
if (file_exists('.env')) {
    echo "✓ 环境配置文件存在\n";
} else {
    echo "! 请复制 env.example 为 .env 并配置相关参数\n";
}

// 检查上传目录
$uploadDir = 'public/uploads';
if (is_dir($uploadDir)) {
    echo "✓ 上传目录存在\n";
} else {
    echo "! 创建上传目录...\n";
    mkdir($uploadDir, 0755, true);
    echo "✓ 上传目录已创建\n";
}

echo "\n项目结构检查完成！\n";
echo "请参考 README.md 进行下一步配置。\n";
