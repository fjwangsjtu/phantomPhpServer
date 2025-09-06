<?php
/**
 * Phantom App Server - 入口文件
 */

require_once __DIR__ . '/../vendor/autoload.php';

use Phantom\Core\Application;
use Phantom\Core\Router;
use Phantom\Core\Database;
use Phantom\Core\Config;

// 加载环境变量
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->load();

// 初始化应用
$app = new Application();

// 设置错误报告
if (Config::get('APP_DEBUG', false)) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// 设置时区
date_default_timezone_set('Asia/Shanghai');

// 初始化数据库
Database::init();

// 路由处理
$router = new Router();

// 用户相关路由
$router->post('/api/auth/register', 'AuthController@register');
$router->post('/api/auth/login', 'AuthController@login');
$router->post('/api/auth/send-sms', 'AuthController@sendSms');
$router->post('/api/auth/verify-sms', 'AuthController@verifySms');
$router->post('/api/auth/refresh', 'AuthController@refresh');
$router->post('/api/auth/logout', 'AuthController@logout');

// AI角色相关路由
$router->get('/api/ai/characters', 'AICharacterController@index');
$router->get('/api/ai/characters/{id}', 'AICharacterController@show');
$router->post('/api/ai/characters', 'AICharacterController@create');
$router->put('/api/ai/characters/{id}', 'AICharacterController@update');
$router->delete('/api/ai/characters/{id}', 'AICharacterController@delete');

// AI聊天相关路由
$router->post('/api/chat/send', 'ChatController@send');
$router->get('/api/chat/history', 'ChatController@history');
$router->get('/api/chat/history/{id}', 'ChatController@show');

// 用户信息相关路由
$router->get('/api/user/profile', 'UserController@profile');
$router->put('/api/user/profile', 'UserController@updateProfile');
$router->post('/api/user/avatar', 'UserController@uploadAvatar');

// 健康检查
$router->get('/api/health', function() {
    return json_encode(['status' => 'ok', 'timestamp' => time()]);
});

// 处理请求
$router->dispatch();
