<?php

namespace Phantom\Services;

use Phantom\Core\Config;

/**
 * 短信服务类（阿里云）
 */
class SMSService
{
    private $accessKeyId;
    private $accessKeySecret;
    private $signName;
    private $templateCode;

    public function __construct()
    {
        $this->accessKeyId = Config::get('sms_access_key_id');
        $this->accessKeySecret = Config::get('sms_access_key_secret');
        $this->signName = Config::get('sms_sign_name');
        $this->templateCode = Config::get('sms_template_code');
    }

    /**
     * 发送短信验证码
     */
    public function send($phone, $code)
    {
        if (empty($this->accessKeyId) || empty($this->accessKeySecret)) {
            return [
                'success' => false,
                'message' => '短信服务未配置'
            ];
        }

        $params = [
            'PhoneNumbers' => $phone,
            'SignName' => $this->signName,
            'TemplateCode' => $this->templateCode,
            'TemplateParam' => json_encode(['code' => $code])
        ];

        try {
            $result = $this->request('SendSms', $params);
            
            if (isset($result['Code']) && $result['Code'] === 'OK') {
                return [
                    'success' => true,
                    'message' => '发送成功'
                ];
            } else {
                return [
                    'success' => false,
                    'message' => $result['Message'] ?? '发送失败'
                ];
            }
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => '发送失败: ' . $e->getMessage()
            ];
        }
    }

    /**
     * 发送阿里云API请求
     */
    private function request($action, $params)
    {
        $commonParams = [
            'Format' => 'JSON',
            'Version' => '2017-05-25',
            'AccessKeyId' => $this->accessKeyId,
            'SignatureMethod' => 'HMAC-SHA1',
            'Timestamp' => gmdate('Y-m-d\TH:i:s\Z'),
            'SignatureVersion' => '1.0',
            'SignatureNonce' => uniqid(),
            'Action' => $action
        ];

        $params = array_merge($commonParams, $params);
        $params['Signature'] = $this->signature($params);

        $url = 'https://dysmsapi.aliyuncs.com/?' . http_build_query($params);
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200) {
            throw new \Exception('HTTP请求失败: ' . $httpCode);
        }

        $result = json_decode($response, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \Exception('响应解析失败');
        }

        return $result;
    }

    /**
     * 生成签名
     */
    private function signature($params)
    {
        ksort($params);
        $queryString = '';
        foreach ($params as $key => $value) {
            if ($key !== 'Signature') {
                $queryString .= '&' . $this->percentEncode($key) . '=' . $this->percentEncode($value);
            }
        }
        $queryString = substr($queryString, 1);

        $stringToSign = 'GET&' . $this->percentEncode('/') . '&' . $this->percentEncode($queryString);
        $signature = base64_encode(hash_hmac('sha1', $stringToSign, $this->accessKeySecret . '&', true));

        return $signature;
    }

    /**
     * URL编码
     */
    private function percentEncode($str)
    {
        $res = urlencode($str);
        $res = preg_replace('/\+/', '%20', $res);
        $res = preg_replace('/\*/', '%2A', $res);
        $res = preg_replace('/%7E/', '~', $res);
        return $res;
    }
}
