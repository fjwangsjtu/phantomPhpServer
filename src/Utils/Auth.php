<?php

namespace Phantom\Utils;

use Phantom\Core\Database;
use Phantom\Core\JWT;

/**
 * 认证工具类
 */
class Auth
{
    private static $user = null;

    /**
     * 获取当前用户
     */
    public static function getUser()
    {
        if (self::$user !== null) {
            return self::$user;
        }

        $headers = getallheaders();
        $token = $headers['Authorization'] ?? '';
        $token = str_replace('Bearer ', '', $token);

        if (empty($token)) {
            return null;
        }

        try {
            $jwt = new JWT();
            $payload = $jwt->decode($token);
            
            if (!isset($payload['user_id'])) {
                return null;
            }

            $db = Database::getInstance();
            $user = $db->fetch(
                "SELECT id, phone, nickname, avatar, gender, birthday, status FROM users WHERE id = ? AND status = 1",
                [$payload['user_id']]
            );

            if (!$user) {
                return null;
            }

            self::$user = $user;
            return $user;

        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * 检查用户是否已登录
     */
    public static function check()
    {
        return self::getUser() !== null;
    }

    /**
     * 获取当前用户ID
     */
    public static function id()
    {
        $user = self::getUser();
        return $user ? $user['id'] : null;
    }

    /**
     * 清除用户缓存
     */
    public static function clear()
    {
        self::$user = null;
    }
}
