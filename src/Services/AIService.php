<?php

namespace Phantom\Services;

use Phantom\Core\Config;

/**
 * AI服务类
 */
class AIService
{
    private $apiKey;
    private $apiUrl;

    public function __construct()
    {
        $this->apiKey = Config::get('ai_api_key');
        $this->apiUrl = Config::get('ai_api_url');
    }

    /**
     * 发送聊天请求
     */
    public function chat($messages, $character)
    {
        if (empty($this->apiKey)) {
            return [
                'success' => false,
                'message' => 'AI服务未配置'
            ];
        }

        $data = [
            'model' => $character['model'] ?? 'gpt-3.5-turbo',
            'messages' => $messages,
            'temperature' => (float)($character['temperature'] ?? 0.7),
            'max_tokens' => (int)($character['max_tokens'] ?? 1000)
        ];

        try {
            $response = $this->makeRequest('/chat/completions', $data);
            
            if (isset($response['choices'][0]['message']['content'])) {
                return [
                    'success' => true,
                    'content' => $response['choices'][0]['message']['content'],
                    'tokens' => $response['usage']['total_tokens'] ?? 0
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'AI响应格式错误'
                ];
            }
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'AI服务调用失败: ' . $e->getMessage()
            ];
        }
    }

    /**
     * 发送API请求
     */
    private function makeRequest($endpoint, $data)
    {
        $url = rtrim($this->apiUrl, '/') . $endpoint;
        
        $headers = [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $this->apiKey
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($error) {
            throw new \Exception('CURL错误: ' . $error);
        }

        if ($httpCode !== 200) {
            throw new \Exception('HTTP请求失败: ' . $httpCode . ' - ' . $response);
        }

        $result = json_decode($response, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \Exception('响应解析失败');
        }

        return $result;
    }
}
