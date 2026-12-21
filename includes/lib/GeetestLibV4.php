<?php
namespace lib;

// 极验行为验证 4.0 服务端 SDK（自包含
class GeetestLibV4 {
    const GT_SDK_VERSION = 'php_4.0.0';
    const VALIDATE_URL   = 'http://gcaptcha4.geetest.com/validate';

    public static $connectTimeout = 2;
    public static $socketTimeout  = 2;

    private $captcha_id;
    private $private_key;
    private $api_server;

    public function __construct($captcha_id, $private_key, $api_server = '') {
        $this->captcha_id  = $captcha_id;
        $this->private_key = $private_key;
        // 允许自定义校验节点（节点变更/私有化部署时通过第三个参数传入）
        $this->api_server  = $api_server !== '' ? rtrim($api_server, '/') : self::VALIDATE_URL;
        // 传入完整 URL 时直接用，否则视为域名拼 /validate
        if ($this->api_server !== '' && !preg_match('#^https?://#i', $this->api_server)) {
            $this->api_server = 'http://' . $this->api_server;
        }
        if ($this->api_server === self::VALIDATE_URL || preg_match('#/validate$#i', $this->api_server)) {
            $this->validate_url = $this->api_server;
        } else {
            $this->validate_url = $this->api_server . '/validate';
        }
    }
    private $validate_url;

        // 生成前端初始化参数（极验4无需服务端注册，直接回传 captcha_id）
    // 兼容老出水口：返回结构含 success/captcha_id，供前端 initGeetest4 使用
    public function pre_process() {
        return array(
            'success'    => 1,
            'captcha_id' => $this->captcha_id,
            'gt'         => $this->captcha_id,
            'new_captcha'=> 1,
        );
    }

        // 二次校验
    public function validate($params) {
        $lot_number     = isset($params['lot_number']) ? strval($params['lot_number']) : '';
        $captcha_output = isset($params['captcha_output']) ? strval($params['captcha_output']) : '';
        $pass_token     = isset($params['pass_token']) ? strval($params['pass_token']) : '';
        $gen_time       = isset($params['gen_time']) ? strval($params['gen_time']) : '';
        $captcha_id     = isset($params['captcha_id']) && $params['captcha_id'] !== ''
                            ? strval($params['captcha_id']) : $this->captcha_id;

        if ($lot_number === '' || $captcha_output === '' || $pass_token === '') {
            return array('success' => false, 'reason' => '缺少验证参数', 'fallback' => false);
        }

        // sign_token = HMAC-SHA256(lot_number, captcha_key)
        $sign_token = hash_hmac('sha256', $lot_number, $this->private_key);

        // 官方文档：captcha_id 放 URL 查询串（便于日志定位），POST body 只含 5 个参数
        $post = array(
            'lot_number'     => $lot_number,
            'captcha_output' => $captcha_output,
            'pass_token'     => $pass_token,
            'gen_time'       => $gen_time,
            'sign_token'     => $sign_token,
        );
        $url = $this->validate_url . '?captcha_id=' . rawurlencode($captcha_id);

        $response = $this->post_request($url, $post);
        if ($response === false || $response === '') {
            // 容灾：网络异常/超时按官方建议放行，避免阻塞业务
            return array('success' => true, 'reason' => 'validate接口异常，容灾放行', 'fallback' => true);
        }
        $obj = json_decode($response, true);
        if (!is_array($obj)) {
            // HTTP 非200(如 410/500) 返回非JSON，按官方建议放行
            return array('success' => true, 'reason' => 'validate响应非JSON(接口异常)，容灾放行', 'fallback' => true);
        }
        if (isset($obj['result']) && $obj['result'] === 'success') {
            return array('success' => true, 'reason' => '', 'fallback' => false);
        }
        // 返回了合法 JSON 且 result 非 success：明确拒绝（含 sign 错误、伪造参数）
        return array('success' => false, 'reason' => isset($obj['reason']) ? $obj['reason'] : '校验失败', 'fallback' => false);
    }

        // 生成签名（供外部单独调用）
    public function sign_token($lot_number) {
        return hash_hmac('sha256', strval($lot_number), $this->private_key);
    }

    private function post_request($url, $postdata) {
        $data = http_build_query($postdata);
        if (function_exists('curl_exec')) {
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, self::$connectTimeout);
            curl_setopt($ch, CURLOPT_TIMEOUT, self::$socketTimeout);
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
            curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/x-www-form-urlencoded'));
            $result = curl_exec($ch);
            curl_close($ch);
            return $result === false ? false : $result;
        }
        $opts = array('http' => array(
            'method'  => 'POST',
            'header'  => "Content-type: application/x-www-form-urlencoded\r\n" . "Content-Length: " . strlen($data) . "\r\n",
            'content' => $data,
            'timeout' => self::$connectTimeout + self::$socketTimeout,
        ));
        $context = stream_context_create($opts);
        return @file_get_contents($url, false, $context);
    }
}
