<?php

namespace Phantom\Controllers;

use Phantom\Core\Database;
use Phantom\Core\Config;
use Phantom\Utils\Response;
use Phantom\Utils\Auth;

/**
 * 用户控制器
 */
class UserController
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * 获取用户资料
     */
    public function profile()
    {
        $user = Auth::getUser();
        if (!$user) {
            return Response::error('请先登录', 401);
        }

        // 获取用户详细信息
        $userInfo = $this->db->fetch(
            "SELECT id, phone, nickname, avatar, gender, birthday, created_at, updated_at 
             FROM users WHERE id = ?",
            [$user['id']]
        );

        if (!$userInfo) {
            return Response::error('用户不存在');
        }

        return Response::success('获取成功', $userInfo);
    }

    /**
     * 更新用户资料
     */
    public function updateProfile()
    {
        $user = Auth::getUser();
        if (!$user) {
            return Response::error('请先登录', 401);
        }

        $input = json_decode(file_get_contents('php://input'), true);
        
        $data = [];
        $allowedFields = ['nickname', 'gender', 'birthday'];
        
        foreach ($allowedFields as $field) {
            if (isset($input[$field])) {
                $data[$field] = $input[$field];
            }
        }

        if (empty($data)) {
            return Response::error('没有要更新的数据');
        }

        // 验证数据
        if (isset($data['gender']) && !in_array($data['gender'], [0, 1, 2])) {
            return Response::error('性别值无效');
        }

        if (isset($data['birthday']) && !empty($data['birthday'])) {
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $data['birthday'])) {
                return Response::error('生日格式不正确');
            }
        }

        try {
            $affected = $this->db->update('users', $data, 'id = ?', [$user['id']]);
            
            if ($affected > 0) {
                $userInfo = $this->db->fetch(
                    "SELECT id, phone, nickname, avatar, gender, birthday, created_at, updated_at 
                     FROM users WHERE id = ?",
                    [$user['id']]
                );
                return Response::success('更新成功', $userInfo);
            } else {
                return Response::error('更新失败');
            }
        } catch (\Exception $e) {
            return Response::error('更新失败: ' . $e->getMessage());
        }
    }

    /**
     * 上传头像
     */
    public function uploadAvatar()
    {
        $user = Auth::getUser();
        if (!$user) {
            return Response::error('请先登录', 401);
        }

        if (!isset($_FILES['avatar']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
            return Response::error('请选择要上传的头像文件');
        }

        $file = $_FILES['avatar'];
        
        // 验证文件类型
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
        if (!in_array($file['type'], $allowedTypes)) {
            return Response::error('只支持 JPG、PNG、GIF 格式的图片');
        }

        // 验证文件大小
        $maxSize = Config::get('max_file_size', 10485760); // 10MB
        if ($file['size'] > $maxSize) {
            return Response::error('文件大小不能超过 ' . round($maxSize / 1024 / 1024, 2) . 'MB');
        }

        try {
            $uploadPath = Config::get('upload_path', 'uploads/');
            $uploadDir = __DIR__ . '/../../../public/' . $uploadPath;
            
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = 'avatar_' . $user['id'] . '_' . time() . '.' . $extension;
            $filepath = $uploadDir . $filename;

            if (move_uploaded_file($file['tmp_name'], $filepath)) {
                // 更新用户头像
                $avatarUrl = Config::get('app_url') . '/' . $uploadPath . $filename;
                $this->db->update('users', ['avatar' => $avatarUrl], 'id = ?', [$user['id']]);

                return Response::success('头像上传成功', ['avatar' => $avatarUrl]);
            } else {
                return Response::error('头像上传失败');
            }
        } catch (\Exception $e) {
            return Response::error('头像上传失败: ' . $e->getMessage());
        }
    }
}
