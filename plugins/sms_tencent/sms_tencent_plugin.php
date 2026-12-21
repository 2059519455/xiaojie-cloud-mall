<?php
// 腾讯云短信插件（sms，TC3-HMAC-SHA256 签名 / Version 2020-10-02）
class sms_tencent_plugin
{
    static public $info = array(
        'name'     => 'sms_tencent',
        'showname' => '腾讯云短信',
        'author'   => 'xjysc',
        'version'  => '1.0',
        'desc'     => '腾讯云短信服务，需要 SecretId/SecretKey、SdkAppId、已审核签名与模板。',
        'inputs'   => array(
            'secret_id'  => array('name' => 'SecretId', 'type' => 'input', 'note' => '腾讯云 API 密钥 SecretId'),
            'secret_key' => array('name' => 'SecretKey', 'type' => 'input', 'note' => '腾讯云 API 密钥 SecretKey'),
            'sdk_app_id' => array('name' => 'SmsSdkAppId', 'type' => 'input', 'note' => '短信应用 SDKAppID，如 1400xxxxxx'),
            'sign_name'  => array('name' => '短信签名', 'type' => 'input', 'note' => '已审核通过的签名'),
            'region'     => array('name' => '地域', 'type' => 'input', 'note' => '默认 ap-guangzhou'),
        ),
        'templates' => array(
            'order'      => array('name' => '新订单模板ID', 'note' => '如 123456'),
            'order_fail' => array('name' => '对接失败模板ID', 'note' => '如 123456'),
            'workorder'  => array('name' => '工单提醒模板ID', 'note' => '如 123456'),
            'payalert'   => array('name' => '支付告警模板ID', 'note' => '如 123456'),
            'verifycode' => array('name' => '验证码模板ID', 'note' => '如 123456'),
        ),
    );

    static public function send($config, $phone, $content, $ctx = array())
    {
        $sid = isset($config['secret_id']) ? trim($config['secret_id']) : '';
        $skey = isset($config['secret_key']) ? trim($config['secret_key']) : '';
        $appid = isset($config['sdk_app_id']) ? trim($config['sdk_app_id']) : '';
        $sign = isset($config['sign_name']) ? trim($config['sign_name']) : '';
        if ($sid === '' || $skey === '' || $appid === '' || $sign === '') {
            return array('code' => -1, 'msg' => '腾讯云 SecretId/SecretKey/SdkAppId/签名未配置完整');
        }
        $templateId = !empty($ctx['template_id']) ? $ctx['template_id'] : '';
        if ($templateId === '') return array('code' => -1, 'msg' => '场景【' . (isset($ctx['scene']) ? $ctx['scene'] : '') . '】未配置腾讯云模板ID');

        $service = 'sms';
        $host = 'sms.tencentcloudapi.com';
        $endpoint = 'https://' . $host;
        $version = '2020-10-02';
        $region = !empty($config['region']) ? trim($config['region']) : 'ap-guangzhou';
        $action = 'SendSms';
        $timestamp = time();
        $date = gmdate('Y-m-d', $timestamp);

        // 模板参数：腾讯云按位置传值数组
        $vars = isset($ctx['vars']) && is_array($ctx['vars']) ? $ctx['vars'] : array();
        $tplParams = array();
        foreach ($vars as $k => $v) {
            if (in_array($k, array('sitename', 'time'))) continue;
            if (is_array($v)) $v = implode(',', $v);
            $tplParams[] = (string)$v;
        }

        $payload = array(
            'PhoneNumberSet' => array($phone),
            'SmsSdkAppId'    => $appid,
            'SignName'       => $sign,
            'TemplateID'     => $templateId,
            'TemplateParamSet' => $tplParams,
        );
        $payloadStr = json_encode($payload, JSON_UNESCAPED_UNICODE);

        // ---- TC3 签名 ----
        $canonicalHeaders = "content-type:application/json; charset=utf-8\n" . "host:" . $host . "\n";
        $signedHeaders = "content-type;host";
        $hashedPayload = hash('sha256', $payloadStr);
        $canonicalRequest = "POST\n/\n\n" . $canonicalHeaders . "\n" . $signedHeaders . "\n" . $hashedPayload;
        $stringToSign = "TC3-HMAC-SHA256\n" . $timestamp . "\n" . $date . "/" . $service . "/tc3_request\n" . hash('sha256', $canonicalRequest);

        $secretDate = hash_hmac('sha256', $date, 'TC3' . $skey, true);
        $secretService = hash_hmac('sha256', $service, $secretDate, true);
        $secretSigning = hash_hmac('sha256', 'tc3_request', $secretService, true);
        $signature = hash_hmac('sha256', $stringToSign, $secretSigning);

        $authorization = "TC3-HMAC-SHA256 Credential=" . $sid . "/" . $date . "/" . $service . "/tc3_request"
            . ", SignedHeaders=" . $signedHeaders . ", Signature=" . $signature;

        $headers = array(
            "Authorization: " . $authorization,
            "Content-Type: application/json; charset=utf-8",
            "Host: " . $host,
            "X-TC-Action: " . $action,
            "X-TC-Timestamp: " . $timestamp,
            "X-TC-Version: " . $version,
            "X-TC-Region: " . $region,
        );

        if (!class_exists('\\lib\\SmsPlugin', false)) {
            require_once dirname(dirname(__DIR__)) . '/includes/lib/SmsPlugin.php';
        }
        $res = \lib\SmsPlugin::http($endpoint, $payloadStr, $headers, 15);
        if (!empty($res['code'])) return array('code' => -1, 'msg' => $res['msg']);

        $json = json_decode($res['body'], true);
        if (!is_array($json) || !isset($json['Response'])) {
            return array('code' => -1, 'msg' => '腾讯云返回解析失败：' . mb_substr($res['body'], 0, 150, 'utf-8'));
        }
        $resp = $json['Response'];
        if (isset($resp['Error'])) {
            $e = $resp['Error'];
            return array('code' => -1, 'msg' => (isset($e['Message']) ? $e['Message'] : '发送失败') . '(' . (isset($e['Code']) ? $e['Code'] : '') . ')', 'data' => $resp);
        }
        $statusSet = isset($resp['SendStatusSet']) ? $resp['SendStatusSet'] : array();
        $first = isset($statusSet[0]) ? $statusSet[0] : array();
        if (isset($first['Code']) && $first['Code'] === 'Ok') {
            return array('code' => 0, 'msg' => '发送成功', 'data' => $resp);
        }
        $msg = isset($first['Message']) ? $first['Message'] : (isset($first['Code']) ? $first['Code'] : '发送失败');
        return array('code' => -1, 'msg' => $msg . (isset($first['Code']) ? '(' . $first['Code'] . ')' : ''), 'data' => $resp);
    }

        // 腾讯云通用 API 调用（TC3-HMAC-SHA256），管理类接口版本 2019-07-11
    static public function apiCall($config, $action, $params = array(), $version = '2019-07-11')
    {
        $sid = isset($config['secret_id']) ? trim($config['secret_id']) : '';
        $skey = isset($config['secret_key']) ? trim($config['secret_key']) : '';
        if ($sid === '' || $skey === '') return array('code' => -1, 'msg' => '腾讯云 SecretId/SecretKey 未配置');
        $service = 'sms';
        $host = 'sms.tencentcloudapi.com';
        $endpoint = 'https://' . $host;
        $region = !empty($config['region']) ? trim($config['region']) : 'ap-guangzhou';
        $ts = time();
        $date = gmdate('Y-m-d', $ts);
        $payloadStr = json_encode($params, JSON_UNESCAPED_UNICODE);
        $ct = 'application/json; charset=utf-8';
        $canonicalHeaders = "content-type:" . $ct . "\n" . "host:" . $host . "\n";
        $signedHeaders = "content-type;host";
        $hashedPayload = hash('sha256', $payloadStr);
        $canonicalRequest = "POST\n/\n\n" . $canonicalHeaders . "\n" . $signedHeaders . "\n" . $hashedPayload;
        $stringToSign = "TC3-HMAC-SHA256\n" . $ts . "\n" . $date . "/" . $service . "/tc3_request\n" . hash('sha256', $canonicalRequest);
        $secretDate = hash_hmac('sha256', $date, 'TC3' . $skey, true);
        $secretService = hash_hmac('sha256', $service, $secretDate, true);
        $secretSigning = hash_hmac('sha256', 'tc3_request', $secretService, true);
        $signature = hash_hmac('sha256', $stringToSign, $secretSigning);
        $authorization = "TC3-HMAC-SHA256 Credential=" . $sid . "/" . $date . "/" . $service . "/tc3_request"
            . ", SignedHeaders=" . $signedHeaders . ", Signature=" . $signature;
        $headers = array(
            "Authorization: " . $authorization,
            "Content-Type: " . $ct,
            "Host: " . $host,
            "X-TC-Action: " . $action,
            "X-TC-Timestamp: " . $ts,
            "X-TC-Version: " . $version,
            "X-TC-Region: " . $region,
        );
        if (!class_exists('\\lib\\SmsPlugin', false)) {
            require_once dirname(dirname(__DIR__)) . '/includes/lib/SmsPlugin.php';
        }
        $res = \lib\SmsPlugin::http($endpoint, $payloadStr, $headers, 15);
        if (!empty($res['code'])) return array('code' => -1, 'msg' => $res['msg']);
        $json = json_decode($res['body'], true);
        if (!is_array($json) || !isset($json['Response'])) {
            return array('code' => -1, 'msg' => '腾讯云返回解析失败：' . mb_substr($res['body'], 0, 150, 'utf-8'));
        }
        $resp = $json['Response'];
        if (isset($resp['Error'])) {
            $e = $resp['Error'];
            return array('code' => -1, 'msg' => (isset($e['Message']) ? $e['Message'] : '调用失败') . '(' . (isset($e['Code']) ? $e['Code'] : '') . ')', 'data' => $resp);
        }
        return array('code' => 0, 'msg' => 'ok', 'data' => $resp);
    }

        // 签名列表
    static public function signatures($config)
    {
        $res = self::apiCall($config, 'DescribeSmsSignList', array('Offset' => 0, 'Limit' => 100, 'International' => 0));
        if ($res['code'] !== 0) return $res;
        $src = isset($res['data']['DescribeSignListStatusSet']) ? $res['data']['DescribeSignListStatusSet'] : array();
        $list = array();
        foreach ($src as $s) {
            $status = isset($s['StatusCode']) ? intval($s['StatusCode']) : (isset($s['SignStatus']) ? intval($s['SignStatus']) : 0);
            $list[] = array(
                'id' => isset($s['SignId']) ? $s['SignId'] : '',
                'name' => isset($s['SignName']) ? $s['SignName'] : '',
                'status' => $status,
                'status_text' => self::tcStatus($status),
                'reason' => isset($s['ReviewReply']) ? $s['ReviewReply'] : '',
            );
        }
        return array('code' => 0, 'msg' => 'ok', 'data' => array('list' => $list));
    }

        // 模板列表
    static public function templates($config)
    {
        $res = self::apiCall($config, 'DescribeSmsTemplateList', array('Offset' => 0, 'Limit' => 100, 'International' => 0));
        if ($res['code'] !== 0) return $res;
        $src = isset($res['data']['DescribeTemplateStatusSet']) ? $res['data']['DescribeTemplateStatusSet'] : array();
        $list = array();
        foreach ($src as $t) {
            $status = isset($t['StatusCode']) ? intval($t['StatusCode']) : 0;
            $list[] = array(
                'id' => isset($t['TemplateId']) ? $t['TemplateId'] : '',
                'name' => isset($t['TemplateName']) ? $t['TemplateName'] : '',
                'scene' => isset($t['TemplateContent']) ? $t['TemplateContent'] : '',
                'content' => isset($t['TemplateContent']) ? $t['TemplateContent'] : '',
                'status' => $status,
                'status_text' => self::tcStatus($status),
                'reason' => isset($t['ReviewReply']) ? $t['ReviewReply'] : '',
            );
        }
        return array('code' => 0, 'msg' => 'ok', 'data' => array('list' => $list));
    }

        // 提交签名
    static public function submitSignature($config, $data)
    {
        $name = isset($data['name']) ? trim($data['name']) : '';
        if ($name === '') return array('code' => -1, 'msg' => '请填写签名名称');
        $signType = isset($data['sign_type']) ? intval($data['sign_type']) : 0;
        if (!in_array($signType, array(0, 1, 2))) $signType = 0;
        $params = array(
            'SignName' => $name,
            'SignType' => $signType,
            'DocumentType' => 0,
            'DocumentName' => '营业执照',
            'Remark' => isset($data['remark']) && $data['remark'] !== '' ? mb_substr($data['remark'], 0, 200, 'utf-8') : '小杰云商城短信签名',
        );
        if (!empty($data['license_image'])) $params['DocumentImage'] = $data['license_image'];
        return self::apiCall($config, 'AddSmsSign', $params);
    }

        // 提交模板：腾讯云变量是 {1}{2} 数字占位符，按出现顺序编号
    static public function submitTemplate($config, $data)
    {
        $name = isset($data['name']) ? trim($data['name']) : '';
        $content = isset($data['content']) ? trim($data['content']) : '';
        if ($name === '' || $content === '') return array('code' => -1, 'msg' => '请填写模板名称和内容');
        $map = array(); $n = 0;
        $content = preg_replace_callback('/\$\{([a-zA-Z0-9_]+)\}|\{([a-zA-Z0-9_]+)\}/', function($m) use (&$map, &$n) {
            $var = $m[1] !== '' ? $m[1] : $m[2];
            if (!isset($map[$var])) $map[$var] = ++$n;
            return '{' . $map[$var] . '}';
        }, $content);
        $scene = isset($data['scene']) ? $data['scene'] : 'notify';
        $mapType = array('verify' => 3, 'notify' => 2, 'marketing' => 1, '0' => 0, '1' => 1, '2' => 2, '3' => 3);
        $smsType = isset($mapType[$scene]) ? $mapType[$scene] : 2;
        $params = array(
            'TemplateName' => $name,
            'TemplateContent' => $content,
            'SmsType' => $smsType,
            'International' => 0,
            'Remark' => isset($data['remark']) && $data['remark'] !== '' ? mb_substr($data['remark'], 0, 200, 'utf-8') : '小杰云商城短信模板',
        );
        $res = self::apiCall($config, 'AddSmsTemplate', $params);
        if ($res['code'] === 0 && isset($res['data']['AddTemplateStatus']['TemplateId'])) {
            $res['data']['id'] = $res['data']['AddTemplateStatus']['TemplateId'];
        }
        return $res;
    }

        // 腾讯云短信无公开余额 API
    static public function balance($config)
    {
        return array('code' => 0, 'msg' => 'ok', 'data' => array('remaining_text' => '请到腾讯云控制台查看', 'unsupported' => true));
    }

    static private function tcStatus($s)
    {
        $map = array(0 => '审核通过', 1 => '审核中', 2 => '审核通过待生效', -1 => '审核未通过');
        $s = intval($s);
        return isset($map[$s]) ? $map[$s] : (string)$s;
    }

}
