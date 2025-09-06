<?php

namespace Phantom\Controllers;

use Phantom\Core\Database;
use Phantom\Utils\Response;
use Phantom\Utils\Auth;

/**
 * AI角色控制器
 */
class AICharacterController
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * 获取AI角色列表
     */
    public function index()
    {
        $characters = $this->db->fetchAll(
            "SELECT id, name, description, avatar, personality, background, model, temperature, max_tokens, sort_order 
             FROM ai_characters 
             WHERE status = 1 
             ORDER BY sort_order ASC, id ASC"
        );

        return Response::success('获取成功', $characters);
    }

    /**
     * 获取单个AI角色详情
     */
    public function show()
    {
        $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        preg_match('/\/api\/ai\/characters\/(\d+)/', $path, $matches);
        $id = $matches[1] ?? 0;

        if (!$id) {
            return Response::error('角色ID不能为空');
        }

        $character = $this->db->fetch(
            "SELECT * FROM ai_characters WHERE id = ? AND status = 1",
            [$id]
        );

        if (!$character) {
            return Response::error('角色不存在');
        }

        return Response::success('获取成功', $character);
    }

    /**
     * 创建AI角色（管理员功能）
     */
    public function create()
    {
        // 这里应该添加管理员权限验证
        $input = json_decode(file_get_contents('php://input'), true);
        
        $requiredFields = ['name', 'description', 'personality', 'background', 'system_prompt'];
        foreach ($requiredFields as $field) {
            if (empty($input[$field])) {
                return Response::error("字段 {$field} 不能为空");
            }
        }

        $data = [
            'name' => $input['name'],
            'description' => $input['description'],
            'avatar' => $input['avatar'] ?? null,
            'personality' => $input['personality'],
            'background' => $input['background'],
            'system_prompt' => $input['system_prompt'],
            'model' => $input['model'] ?? 'gpt-3.5-turbo',
            'temperature' => $input['temperature'] ?? 0.7,
            'max_tokens' => $input['max_tokens'] ?? 1000,
            'sort_order' => $input['sort_order'] ?? 0,
            'status' => $input['status'] ?? 1
        ];

        try {
            $id = $this->db->insert('ai_characters', $data);
            $character = $this->db->fetch("SELECT * FROM ai_characters WHERE id = ?", [$id]);
            
            return Response::success('创建成功', $character);
        } catch (\Exception $e) {
            return Response::error('创建失败: ' . $e->getMessage());
        }
    }

    /**
     * 更新AI角色（管理员功能）
     */
    public function update()
    {
        // 这里应该添加管理员权限验证
        $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        preg_match('/\/api\/ai\/characters\/(\d+)/', $path, $matches);
        $id = $matches[1] ?? 0;

        if (!$id) {
            return Response::error('角色ID不能为空');
        }

        $input = json_decode(file_get_contents('php://input'), true);
        
        $data = [];
        $allowedFields = ['name', 'description', 'avatar', 'personality', 'background', 'system_prompt', 'model', 'temperature', 'max_tokens', 'sort_order', 'status'];
        
        foreach ($allowedFields as $field) {
            if (isset($input[$field])) {
                $data[$field] = $input[$field];
            }
        }

        if (empty($data)) {
            return Response::error('没有要更新的数据');
        }

        try {
            $affected = $this->db->update('ai_characters', $data, 'id = ?', [$id]);
            
            if ($affected > 0) {
                $character = $this->db->fetch("SELECT * FROM ai_characters WHERE id = ?", [$id]);
                return Response::success('更新成功', $character);
            } else {
                return Response::error('角色不存在或没有更新');
            }
        } catch (\Exception $e) {
            return Response::error('更新失败: ' . $e->getMessage());
        }
    }

    /**
     * 删除AI角色（管理员功能）
     */
    public function delete()
    {
        // 这里应该添加管理员权限验证
        $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        preg_match('/\/api\/ai\/characters\/(\d+)/', $path, $matches);
        $id = $matches[1] ?? 0;

        if (!$id) {
            return Response::error('角色ID不能为空');
        }

        try {
            // 软删除，将状态设为0
            $affected = $this->db->update('ai_characters', ['status' => 0], 'id = ?', [$id]);
            
            if ($affected > 0) {
                return Response::success('删除成功');
            } else {
                return Response::error('角色不存在');
            }
        } catch (\Exception $e) {
            return Response::error('删除失败: ' . $e->getMessage());
        }
    }
}
