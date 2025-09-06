<?php

namespace Phantom\Core;

/**
 * 应用程序核心类
 */
class Application
{
    private static $instance;
    private $config = [];

    private function __construct()
    {
        $this->loadConfig();
    }

    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function loadConfig()
    {
        $this->config = [
            'app_name' => $_ENV['APP_NAME'] ?? 'Phantom App Server',
            'app_env' => $_ENV['APP_ENV'] ?? 'production',
            'app_debug' => filter_var($_ENV['APP_DEBUG'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'app_url' => $_ENV['APP_URL'] ?? 'http://localhost:8000',
            'db_host' => $_ENV['DB_HOST'] ?? 'localhost',
            'db_port' => $_ENV['DB_PORT'] ?? '3306',
            'db_name' => $_ENV['DB_NAME'] ?? 'phantom_app',
            'db_user' => $_ENV['DB_USER'] ?? 'root',
            'db_pass' => $_ENV['DB_PASS'] ?? '',
            'jwt_secret' => $_ENV['JWT_SECRET'] ?? '',
            'sms_access_key_id' => $_ENV['SMS_ACCESS_KEY_ID'] ?? '',
            'sms_access_key_secret' => $_ENV['SMS_ACCESS_KEY_SECRET'] ?? '',
            'sms_sign_name' => $_ENV['SMS_SIGN_NAME'] ?? '',
            'sms_template_code' => $_ENV['SMS_TEMPLATE_CODE'] ?? '',
            'ai_api_key' => $_ENV['AI_API_KEY'] ?? '',
            'ai_api_url' => $_ENV['AI_API_URL'] ?? 'https://api.openai.com/v1',
            'upload_path' => $_ENV['UPLOAD_PATH'] ?? 'uploads/',
            'max_file_size' => $_ENV['MAX_FILE_SIZE'] ?? 10485760,
        ];
    }

    public function get($key, $default = null)
    {
        return $this->config[$key] ?? $default;
    }

    public function isDebug()
    {
        return $this->config['app_debug'];
    }

    public function isProduction()
    {
        return $this->config['app_env'] === 'production';
    }
}
