<?php

namespace Phantom\Controllers;

use Phantom\Core\Database;
use Phantom\Utils\Response;
use Phantom\Utils\Auth;
use Phantom\Services\AIService;

/**
 * 聊天控制器
 */
class ChatController
{
    private $db;
    private $aiService;

    public function __construct()
    {
        $this->db = Database::getInstance();
        $this->aiService = new AIService();
    }

    /**
     * 发送消息
     */
    public function send()
    {
        $user = Auth::getUser();
        if (!$user) {
            return Response::error('请先登录', 401);
        }

        $input = json_decode(file_get_contents('php://input'), true);
        $characterId = $input['character_id'] ?? 0;
        $message = $input['message'] ?? '';
        $sessionId = $input['session_id'] ?? 0;

        if (!$characterId || empty($message)) {
            return Response::error('角色ID和消息内容不能为空');
        }

        // 验证角色是否存在
        $character = $this->db->fetch(
            "SELECT * FROM ai_characters WHERE id = ? AND status = 1",
            [$characterId]
        );

        if (!$character) {
            return Response::error('AI角色不存在');
        }

        try {
            $this->db->beginTransaction();

            // 如果没有session_id，创建新会话
            if (!$sessionId) {
                $sessionId = $this->db->insert('chat_sessions', [
                    'user_id' => $user['id'],
                    'character_id' => $characterId,
                    'title' => mb_substr($message, 0, 50) . '...',
                    'created_at' => date('Y-m-d H:i:s')
                ]);
            } else {
                // 验证会话是否属于当前用户
                $session = $this->db->fetch(
                    "SELECT * FROM chat_sessions WHERE id = ? AND user_id = ?",
                    [$sessionId, $user['id']]
                );
                if (!$session) {
                    $this->db->rollback();
                    return Response::error('会话不存在');
                }
            }

            // 保存用户消息
            $this->db->insert('chat_messages', [
                'session_id' => $sessionId,
                'role' => 'user',
                'content' => $message,
                'created_at' => date('Y-m-d H:i:s')
            ]);

            // 获取会话历史消息
            $history = $this->db->fetchAll(
                "SELECT role, content FROM chat_messages WHERE session_id = ? ORDER BY created_at ASC LIMIT 10",
                [$sessionId]
            );

            // 构建AI请求
            $messages = [];
            $messages[] = ['role' => 'system', 'content' => $character['system_prompt']];
            
            foreach ($history as $msg) {
                $messages[] = [
                    'role' => $msg['role'],
                    'content' => $msg['content']
                ];
            }

            // 调用AI服务
            $aiResponse = $this->aiService->chat($messages, $character);

            if (!$aiResponse['success']) {
                $this->db->rollback();
                return Response::error('AI服务调用失败: ' . $aiResponse['message']);
            }

            // 保存AI回复
            $this->db->insert('chat_messages', [
                'session_id' => $sessionId,
                'role' => 'assistant',
                'content' => $aiResponse['content'],
                'tokens' => $aiResponse['tokens'] ?? 0,
                'created_at' => date('Y-m-d H:i:s')
            ]);

            $this->db->commit();

            return Response::success('发送成功', [
                'session_id' => $sessionId,
                'message' => $aiResponse['content'],
                'tokens' => $aiResponse['tokens'] ?? 0
            ]);

        } catch (\Exception $e) {
            $this->db->rollback();
            return Response::error('发送失败: ' . $e->getMessage());
        }
    }

    /**
     * 获取聊天历史
     */
    public function history()
    {
        $user = Auth::getUser();
        if (!$user) {
            return Response::error('请先登录', 401);
        }

        $page = $_GET['page'] ?? 1;
        $limit = $_GET['limit'] ?? 20;
        $characterId = $_GET['character_id'] ?? 0;

        $offset = ($page - 1) * $limit;

        $where = "cs.user_id = ?";
        $params = [$user['id']];

        if ($characterId) {
            $where .= " AND cs.character_id = ?";
            $params[] = $characterId;
        }

        $sessions = $this->db->fetchAll(
            "SELECT cs.*, ac.name as character_name, ac.avatar as character_avatar,
                    (SELECT content FROM chat_messages WHERE session_id = cs.id ORDER BY created_at DESC LIMIT 1) as last_message
             FROM chat_sessions cs
             LEFT JOIN ai_characters ac ON cs.character_id = ac.id
             WHERE {$where}
             ORDER BY cs.updated_at DESC
             LIMIT {$limit} OFFSET {$offset}",
            $params
        );

        return Response::success('获取成功', $sessions);
    }

    /**
     * 获取单个会话的详细消息
     */
    public function show()
    {
        $user = Auth::getUser();
        if (!$user) {
            return Response::error('请先登录', 401);
        }

        $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        preg_match('/\/api\/chat\/history\/(\d+)/', $path, $matches);
        $sessionId = $matches[1] ?? 0;

        if (!$sessionId) {
            return Response::error('会话ID不能为空');
        }

        // 验证会话是否属于当前用户
        $session = $this->db->fetch(
            "SELECT cs.*, ac.name as character_name, ac.avatar as character_avatar
             FROM chat_sessions cs
             LEFT JOIN ai_characters ac ON cs.character_id = ac.id
             WHERE cs.id = ? AND cs.user_id = ?",
            [$sessionId, $user['id']]
        );

        if (!$session) {
            return Response::error('会话不存在');
        }

        // 获取消息列表
        $messages = $this->db->fetchAll(
            "SELECT * FROM chat_messages WHERE session_id = ? ORDER BY created_at ASC",
            [$sessionId]
        );

        return Response::success('获取成功', [
            'session' => $session,
            'messages' => $messages
        ]);
    }
}
