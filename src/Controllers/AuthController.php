<?php

namespace Phantom\Controllers;

use Phantom\Core\Database;
use Phantom\Core\JWT;
use Phantom\Services\SMSService;
use Phantom\Utils\Response;

/**
 * 认证控制器
 */
class AuthController
{
    private $db;
    private $jwt;
    private $smsService;

    public function __construct()
    {
        $this->db = Database::getInstance();
        $this->jwt = new JWT();
        $this->smsService = new SMSService();
    }

    /**
     * 发送短信验证码
     */
    public function sendSms()
    {
        $input = json_decode(file_get_contents('php://input'), true);
        $phone = $input['phone'] ?? '';
        $type = $input['type'] ?? 1; // 1-注册 2-登录

        if (empty($phone) || !preg_match('/^1[3-9]\d{9}$/', $phone)) {
            return Response::error('手机号格式不正确');
        }

        // 检查手机号是否已注册
        if ($type == 1) { // 注册
            $user = $this->db->fetch("SELECT id FROM users WHERE phone = ?", [$phone]);
            if ($user) {
                return Response::error('手机号已注册');
            }
        } else { // 登录
            $user = $this->db->fetch("SELECT id FROM users WHERE phone = ?", [$phone]);
            if (!$user) {
                return Response::error('手机号未注册');
            }
        }

        // 生成验证码
        $code = sprintf('%06d', mt_rand(100000, 999999));
        
        // 保存验证码到数据库
        $this->db->query(
            "INSERT INTO sms_codes (phone, code, type, expires_at) VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 5 MINUTE))",
            [$phone, $code, $type]
        );

        // 发送短信
        $result = $this->smsService->send($phone, $code);
        
        if ($result['success']) {
            return Response::success('验证码发送成功');
        } else {
            return Response::error('验证码发送失败: ' . $result['message']);
        }
    }

    /**
     * 验证短信验证码
     */
    public function verifySms()
    {
        $input = json_decode(file_get_contents('php://input'), true);
        $phone = $input['phone'] ?? '';
        $code = $input['code'] ?? '';
        $type = $input['type'] ?? 1;

        if (empty($phone) || empty($code)) {
            return Response::error('手机号和验证码不能为空');
        }

        // 验证验证码
        $smsRecord = $this->db->fetch(
            "SELECT * FROM sms_codes WHERE phone = ? AND code = ? AND type = ? AND used = 0 AND expires_at > NOW() ORDER BY created_at DESC LIMIT 1",
            [$phone, $code, $type]
        );

        if (!$smsRecord) {
            return Response::error('验证码无效或已过期');
        }

        // 标记验证码为已使用
        $this->db->query("UPDATE sms_codes SET used = 1 WHERE id = ?", [$smsRecord['id']]);

        return Response::success('验证码验证成功');
    }

    /**
     * 用户注册
     */
    public function register()
    {
        $input = json_decode(file_get_contents('php://input'), true);
        $phone = $input['phone'] ?? '';
        $code = $input['code'] ?? '';
        $nickname = $input['nickname'] ?? '';

        if (empty($phone) || empty($code)) {
            return Response::error('手机号和验证码不能为空');
        }

        // 验证验证码
        $smsRecord = $this->db->fetch(
            "SELECT * FROM sms_codes WHERE phone = ? AND code = ? AND type = 1 AND used = 0 AND expires_at > NOW() ORDER BY created_at DESC LIMIT 1",
            [$phone, $code]
        );

        if (!$smsRecord) {
            return Response::error('验证码无效或已过期');
        }

        // 检查手机号是否已注册
        $existingUser = $this->db->fetch("SELECT id FROM users WHERE phone = ?", [$phone]);
        if ($existingUser) {
            return Response::error('手机号已注册');
        }

        try {
            $this->db->beginTransaction();

            // 创建用户
            $userId = $this->db->insert('users', [
                'phone' => $phone,
                'nickname' => $nickname ?: '用户' . substr($phone, -4),
                'created_at' => date('Y-m-d H:i:s')
            ]);

            // 标记验证码为已使用
            $this->db->query("UPDATE sms_codes SET used = 1 WHERE id = ?", [$smsRecord['id']]);

            $this->db->commit();

            // 生成JWT token
            $token = $this->jwt->encode(['user_id' => $userId, 'phone' => $phone]);

            return Response::success('注册成功', [
                'token' => $token,
                'user' => [
                    'id' => $userId,
                    'phone' => $phone,
                    'nickname' => $nickname ?: '用户' . substr($phone, -4)
                ]
            ]);

        } catch (\Exception $e) {
            $this->db->rollback();
            return Response::error('注册失败: ' . $e->getMessage());
        }
    }

    /**
     * 用户登录
     */
    public function login()
    {
        $input = json_decode(file_get_contents('php://input'), true);
        $phone = $input['phone'] ?? '';
        $code = $input['code'] ?? '';

        if (empty($phone) || empty($code)) {
            return Response::error('手机号和验证码不能为空');
        }

        // 验证验证码
        $smsRecord = $this->db->fetch(
            "SELECT * FROM sms_codes WHERE phone = ? AND code = ? AND type = 2 AND used = 0 AND expires_at > NOW() ORDER BY created_at DESC LIMIT 1",
            [$phone, $code]
        );

        if (!$smsRecord) {
            return Response::error('验证码无效或已过期');
        }

        // 获取用户信息
        $user = $this->db->fetch("SELECT * FROM users WHERE phone = ?", [$phone]);
        if (!$user) {
            return Response::error('用户不存在');
        }

        if ($user['status'] != 1) {
            return Response::error('账户已被禁用');
        }

        try {
            $this->db->beginTransaction();

            // 标记验证码为已使用
            $this->db->query("UPDATE sms_codes SET used = 1 WHERE id = ?", [$smsRecord['id']]);

            $this->db->commit();

            // 生成JWT token
            $token = $this->jwt->encode(['user_id' => $user['id'], 'phone' => $phone]);

            return Response::success('登录成功', [
                'token' => $token,
                'user' => [
                    'id' => $user['id'],
                    'phone' => $user['phone'],
                    'nickname' => $user['nickname'],
                    'avatar' => $user['avatar'],
                    'gender' => $user['gender'],
                    'birthday' => $user['birthday']
                ]
            ]);

        } catch (\Exception $e) {
            $this->db->rollback();
            return Response::error('登录失败: ' . $e->getMessage());
        }
    }

    /**
     * 刷新token
     */
    public function refresh()
    {
        $headers = getallheaders();
        $token = $headers['Authorization'] ?? '';
        $token = str_replace('Bearer ', '', $token);

        if (empty($token)) {
            return Response::error('Token不能为空');
        }

        try {
            $payload = $this->jwt->decode($token);
            $newToken = $this->jwt->encode($payload);
            
            return Response::success('Token刷新成功', ['token' => $newToken]);
        } catch (\Exception $e) {
            return Response::error('Token无效');
        }
    }

    /**
     * 用户登出
     */
    public function logout()
    {
        // 这里可以实现token黑名单机制
        return Response::success('登出成功');
    }
}
