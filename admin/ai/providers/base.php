<?php

if(!defined('AI_GUARD')) exit('Access Denied');

abstract class AiBaseProvider {
    protected $apiKey = '';
    protected $baseUrl = '';
    protected $model = '';

    public function __construct($apiKey, $model, $baseUrl = '') {
        $this->apiKey = $apiKey;
        $this->model = $model ? $model : $this->defaultModel();
        if($baseUrl) $this->baseUrl = rtrim($baseUrl, '/');
    }

    abstract public function name();
    abstract public function defaultModel();
    abstract public function modelList();

        // 对话请求（内部使用），返回解析后的数组
    public function chatOnce($messages, $tools = array(), $timeout = 120) {
        $body = array(
            'model' => $this->model,
            'messages' => $messages,
            'stream' => false,
        );
        if(!empty($tools)) $body['tools'] = $tools;
        // 注意：不传 temperature

        $ch = curl_init($this->baseUrl . '/chat/completions');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_UNESCAPED_UNICODE));
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            'Content-Type: application/json',
            'Authorization: Bearer ' . $this->apiKey
        ));
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 30);
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeout > 0 ? $timeout : 120);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, (!defined('SEC_TLS_ON') || SEC_TLS_ON === 1));
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, (!defined('SEC_TLS_ON') || SEC_TLS_ON === 1) ? 2 : 0);
        curl_setopt($ch, CURLOPT_ENCODING, '');
        curl_setopt($ch, CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_1_1);

        $resp = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        // 429限流自动重试（免费档账号常见限流；控制次数与总时长，防脚本超时）
        $retry = 0;
        while($httpCode === 429 && $retry < 2) {
            $retry++;
            sleep($retry * 2); // 2/4秒退避
            $ch = curl_init($this->baseUrl . '/chat/completions');
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_UNESCAPED_UNICODE));
            curl_setopt($ch, CURLOPT_HTTPHEADER, array(
                'Content-Type: application/json',
                'Authorization: Bearer ' . $this->apiKey
            ));
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 30);
            curl_setopt($ch, CURLOPT_TIMEOUT, $timeout > 0 ? $timeout : 120);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, (!defined('SEC_TLS_ON') || SEC_TLS_ON === 1));
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, (!defined('SEC_TLS_ON') || SEC_TLS_ON === 1) ? 2 : 0);
            curl_setopt($ch, CURLOPT_ENCODING, '');
            curl_setopt($ch, CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_1_1);
            $resp = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
        }
        if($retry > 0 && $httpCode === 200) {
            // 重试成功，继续正常解析
        }

        if($resp === false) throw new Exception('AI接口网络错误：' . $curlErr);
        $data = json_decode($resp, true);
        if($httpCode !== 200) {
            // 提取厂商返回的错误信息
            $detail = '';
            if(isset($data['error']['message'])) $detail = $data['error']['message'];
            elseif(isset($data['error'])) $detail = is_string($data['error']) ? $data['error'] : json_encode($data['error'], JSON_UNESCAPED_UNICODE);
            elseif($resp) $detail = substr(strip_tags($resp), 0, 300);
            if($httpCode === 429) {
                throw new Exception('AI接口被限流（HTTP 429，免费档账号常见，每分钟仅3次）。请稍等10秒再发送，或为账号充值提升限额。');
            }
            throw new Exception('AI接口错误（HTTP ' . $httpCode . '）：' . ($detail ? $detail : '无详细错误'));
        }
        if(!$data) throw new Exception('AI接口返回无法解析：' . substr($resp, 0, 200));
        if(isset($data['error'])) {
            $err = is_array($data['error']) ? ($data['error']['message'] ?? json_encode($data['error'], JSON_UNESCAPED_UNICODE)) : $data['error'];
            throw new Exception('AI接口错误：' . $err);
        }
        return $data;
    }
}
