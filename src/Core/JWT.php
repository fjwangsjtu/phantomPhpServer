<?php

namespace Phantom\Core;

use Firebase\JWT\JWT as FirebaseJWT;
use Firebase\JWT\Key;

/**
 * JWT工具类
 */
class JWT
{
    private $secret;
    private $algorithm = 'HS256';

    public function __construct()
    {
        $this->secret = Config::get('jwt_secret');
        if (empty($this->secret)) {
            throw new \Exception('JWT密钥未配置');
        }
    }

    /**
     * 编码JWT
     */
    public function encode($payload)
    {
        $payload['iat'] = time();
        $payload['exp'] = time() + (7 * 24 * 60 * 60); // 7天过期
        
        return FirebaseJWT::encode($payload, $this->secret, $this->algorithm);
    }

    /**
     * 解码JWT
     */
    public function decode($token)
    {
        try {
            $decoded = FirebaseJWT::decode($token, new Key($this->secret, $this->algorithm));
            return (array) $decoded;
        } catch (\Exception $e) {
            throw new \Exception('Token无效: ' . $e->getMessage());
        }
    }

    /**
     * 验证JWT
     */
    public function verify($token)
    {
        try {
            $this->decode($token);
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }
}
