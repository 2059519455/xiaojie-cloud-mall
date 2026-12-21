<?php
// 阿里云短信服务插件（dysmsapi，RPC / 2017-05-25，HMAC-SHA1 签名）
class sms_aliyun_plugin
{
    static public $info = array(
        'name'     => 'sms_aliyun',
        'showname' => '阿里云短信',
        'author'   => 'xjysc',
        'version'  => '1.0',
        'desc'     => '阿里云短信服务，需要 AccessKey、已审核签名与模板，模板变量按场景配置。',
        'inputs'   => array(
            'accesskey_id'  => array('name' => 'AccessKey ID', 'type' => 'input', 'note' => '阿里云 RAM 访问密钥 ID'),
            'accesskey_sec' => array('name' => 'AccessKey Secret', 'type' => 'input', 'note' => '阿里云 RAM 访问密钥 Secret'),
            'sign_name'     => array('name' => '短信签名', 'type' => 'input', 'note' => '已审核通过的签名，如 小杰云商城'),
            'region'        => array('name' => '地域', 'type' => 'input', 'note' => '默认 cn-hangzhou'),
            'endpoint'      => array('name' => '接口地址', 'type' => 'input', 'note' => '默认 dysmsapi.aliyuncs.com'),
        ),
        'templates' => array(
            'order'      => array('name' => '新订单模板ID', 'note' => 'SMS_xxx'),
            'order_fail' => array('name' => '对接失败模板ID', 'note' => 'SMS_xxx'),
            'workorder'  => array('name' => '工单提醒模板ID', 'note' => 'SMS_xxx'),
            'payalert'   => array('name' => '支付告警模板ID', 'note' => 'SMS_xxx'),
            'verifycode' => array('name' => '验证码模板ID', 'note' => 'SMS_xxx'),
        ),
    );

    static function percentEncode($str)
    {
        $res = urlencode($str);
        $res = str_replace('+', '%20', $res);
        $res = str_replace('*', '%2A', $res);
        $res = str_replace('%7E', '~', $res);
        return $res;
    }

    static public function send($config, $phone, $content, $ctx = array())
    {
        $ak = isset($config['accesskey_id']) ? trim($config['accesskey_id']) : '';
        $sk = isset($config['accesskey_sec']) ? trim($config['accesskey_sec']) : '';
        $sign = isset($config['sign_name']) ? trim($config['sign_name']) : '';
        if ($ak === '' || $sk === '' || $sign === '') return array('code' => -1, 'msg' => '阿里云 AccessKey 或签名未配置');

        $templateCode = !empty($ctx['template_id']) ? $ctx['template_id'] : '';
        if ($templateCode === '') return array('code' => -1, 'msg' => '场景【' . (isset($ctx['scene']) ? $ctx['scene'] : '') . '】未配置阿里云模板ID');

        $region = !empty($config['region']) ? trim($config['region']) : 'cn-hangzhou';
        $endpoint = !empty($config['endpoint']) ? trim($config['endpoint']) : 'dysmsapi.aliyuncs.com';

        // 模板变量：阿里云要求 JSON 字符串，为空用 {}
        $vars = isset($ctx['vars']) && is_array($ctx['vars']) ? $ctx['vars'] : array();
        // 变量名规整：去掉 sitename/time 这类通用变量，保留业务变量
        $tplVars = array();
        foreach ($vars as $k => $v) {
            if (in_array($k, array('sitename', 'time'))) continue;
            if (is_array($v)) $v = implode(',', $v);
            $tplVars[$k] = $v;
        }
        $templateParam = empty($tplVars) ? '{}' : json_encode($tplVars, JSON_UNESCAPED_UNICODE);

        $params = array(
            'Action'           => 'SendSms',
            'Version'          => '2017-05-25',
            'Format'           => 'JSON',
            'RegionId'         => $region,
            'AccessKeyId'      => $ak,
            'SignatureNonce'   => uniqid('', true),
            'Timestamp'        => gmdate('Y-m-d\TH:i:s\Z'),
            'SignatureMethod'  => 'HMAC-SHA1',
            'SignatureVersion' => '1.0',
            'PhoneNumbers'     => $phone,
            'SignName'         => $sign,
            'TemplateCode'     => $templateCode,
            'TemplateParam'    => $templateParam,
        );
        ksort($params);
        $cqs = '';
        foreach ($params as $k => $v) {
            $cqs .= '&' . self::percentEncode($k) . '=' . self::percentEncode($v);
        }
        $cqs = substr($cqs, 1);
        $stringToSign = 'GET&' . self::percentEncode('/') . '&' . self::percentEncode($cqs);
        $signature = base64_encode(hash_hmac('sha1', $stringToSign, $sk . '&', true));
        $url = 'https://' . $endpoint . '/?Signature=' . self::percentEncode($signature) . '&' . $cqs;

        if (!class_exists('\\lib\\SmsPlugin', false)) {
            require_once dirname(dirname(__DIR__)) . '/includes/lib/SmsPlugin.php';
        }
        $res = \lib\SmsPlugin::http($url, null, array(), 15);
        if (!empty($res['code'])) return array('code' => -1, 'msg' => $res['msg']);

        $json = json_decode($res['body'], true);
        if (!is_array($json)) return array('code' => -1, 'msg' => '阿里云返回解析失败：' . mb_substr($res['body'], 0, 120, 'utf-8'));
        if (isset($json['Code']) && $json['Code'] === 'OK') {
            return array('code' => 0, 'msg' => '发送成功', 'data' => $json);
        }
        $msg = isset($json['Message']) ? $json['Message'] : (isset($json['Code']) ? $json['Code'] : '发送失败');
        return array('code' => -1, 'msg' => $msg, 'data' => $json);
    }

        // 通用 RPC 调用（复用发送接口的 HMAC-SHA1 签名逻辑）
    static public function rpc($config, $action, $extra = array())
    {
        $ak = isset($config['accesskey_id']) ? trim($config['accesskey_id']) : '';
        $sk = isset($config['accesskey_sec']) ? trim($config['accesskey_sec']) : '';
        if ($ak === '' || $sk === '') return array('code' => -1, 'msg' => '阿里云 AccessKey 未配置');
        $region = !empty($config['region']) ? trim($config['region']) : 'cn-hangzhou';
        $endpoint = !empty($config['endpoint']) ? trim($config['endpoint']) : 'dysmsapi.aliyuncs.com';

        $params = array(
            'Action'           => $action,
            'Version'          => '2017-05-25',
            'Format'           => 'JSON',
            'RegionId'         => $region,
            'AccessKeyId'      => $ak,
            'SignatureNonce'   => uniqid('', true),
            'Timestamp'        => gmdate('Y-m-d\TH:i:s\Z'),
            'SignatureMethod'  => 'HMAC-SHA1',
            'SignatureVersion' => '1.0',
        );
        foreach ($extra as $k => $v) {
            if ($v === null || $v === '') continue;
            $params[$k] = $v;
        }
        ksort($params);
        $cqs = '';
        foreach ($params as $k => $v) {
            $cqs .= '&' . self::percentEncode($k) . '=' . self::percentEncode($v);
        }
        $cqs = substr($cqs, 1);
        $stringToSign = 'GET&' . self::percentEncode('/') . '&' . self::percentEncode($cqs);
        $signature = base64_encode(hash_hmac('sha1', $stringToSign, $sk . '&', true));
        // 管理类接口阿里云只接受 POST：签名串仍按 GET 规范计算，参数放 body
        $post = $cqs . '&Signature=' . self::percentEncode($signature);
        $url = 'https://' . $endpoint . '/';

        if (!class_exists('\\lib\\SmsPlugin', false)) {
            require_once dirname(dirname(__DIR__)) . '/includes/lib/SmsPlugin.php';
        }
        $res = \lib\SmsPlugin::http($url, $post, array('Content-Type: application/x-www-form-urlencoded'), 15);
        if (!empty($res['code'])) return array('code' => -1, 'msg' => $res['msg']);
        $json = json_decode($res['body'], true);
        if (!is_array($json)) return array('code' => -1, 'msg' => '阿里云返回解析失败：' . mb_substr($res['body'], 0, 120, 'utf-8'));
        if (isset($json['Code']) && $json['Code'] === 'OK') return array('code' => 0, 'msg' => 'ok', 'data' => $json);
        return array('code' => -1, 'msg' => isset($json['Message']) ? $json['Message'] : (isset($json['Code']) ? $json['Code'] : '请求失败'), 'data' => $json);
    }

        // 查询签名列表
    static public function signatures($config)
    {
        $res = self::rpc($config, 'QuerySmsSignList', array('PageIndex' => 1, 'PageSize' => 50));
        if ($res['code'] !== 0) return $res;
        $list = array();
        $src = isset($res['data']['SmsSignList']['SmsSign']) ? $res['data']['SmsSignList']['SmsSign'] : array();
        if (isset($src['SignName'])) $src = array($src); // 单条时不是数组
        foreach ($src as $s) {
            $list[] = array(
                'id' => isset($s['SignName']) ? $s['SignName'] : '',
                'name' => isset($s['SignName']) ? $s['SignName'] : '',
                'status' => isset($s['SignStatus']) ? intval($s['SignStatus']) : 0,
                'status_text' => self::signStatus(isset($s['SignStatus']) ? $s['SignStatus'] : 0),
                'sign_type' => isset($s['SignType']) ? $s['SignType'] : '',
                'reason' => isset($s['Reason']) ? $s['Reason'] : '',
            );
        }
        return array('code' => 0, 'msg' => 'ok', 'data' => array('list' => $list));
    }

        // 查询模板列表
    static public function templates($config)
    {
        $res = self::rpc($config, 'QuerySmsTemplateList', array('PageIndex' => 1, 'PageSize' => 50));
        if ($res['code'] !== 0) return $res;
        $list = array();
        $src = isset($res['data']['SmsTemplateList']['SmsTemplate']) ? $res['data']['SmsTemplateList']['SmsTemplate'] : array();
        if (isset($src['TemplateCode'])) $src = array($src);
        foreach ($src as $t) {
            $list[] = array(
                'id' => isset($t['TemplateCode']) ? $t['TemplateCode'] : '',
                'name' => isset($t['TemplateName']) ? $t['TemplateName'] : '',
                'scene' => isset($t['TemplateType']) ? $t['TemplateType'] : '',
                'status' => isset($t['TemplateStatus']) ? intval($t['TemplateStatus']) : 0,
                'status_text' => self::tplStatus(isset($t['TemplateStatus']) ? $t['TemplateStatus'] : 0),
                'content' => isset($t['TemplateContent']) ? $t['TemplateContent'] : '',
                'reason' => isset($t['Reason']) ? $t['Reason'] : '',
            );
        }
        return array('code' => 0, 'msg' => 'ok', 'data' => array('list' => $list));
    }

        // 提交签名：SignType 0验证码/1通知/2营销，TemplateType 同
    static public function submitSignature($config, $data)
    {
        $name = isset($data['name']) ? trim($data['name']) : '';
        if ($name === '') return array('code' => -1, 'msg' => '请填写签名名称');
        $signType = isset($data['sign_type']) ? $data['sign_type'] : '1';
        if (!in_array((string)$signType, array('0', '1', '2'))) $signType = '1';
        $params = array(
            'SignName' => $name,
            'SignType' => $signType,
            'TemplateType' => $signType,
            'Remark' => isset($data['remark']) ? mb_substr(trim($data['remark']), 0, 200, 'utf-8') : '小杰云商城短信签名',
        );
        return self::rpc($config, 'AddSmsSign', $params);
    }

        // 提交模板：变量用 ${xxx}，阿里云模板变量实际用 ${name}
    static public function submitTemplate($config, $data)
    {
        $name = isset($data['name']) ? trim($data['name']) : '';
        $content = isset($data['content']) ? trim($data['content']) : '';
        if ($name === '' || $content === '') return array('code' => -1, 'msg' => '请填写模板名称和内容');
        $scene = isset($data['scene']) ? $data['scene'] : 'notify';
        $map = array('verify' => '0', 'notify' => '1', 'marketing' => '2', '0' => '0', '1' => '1', '2' => '2');
        $templateType = isset($map[$scene]) ? $map[$scene] : '1';
        $params = array(
            'TemplateName' => $name,
            'TemplateContent' => $content,
            'TemplateType' => $templateType,
            'Remark' => isset($data['remark']) ? mb_substr(trim($data['remark']), 0, 200, 'utf-8') : '小杰云商城短信模板',
        );
        $res = self::rpc($config, 'AddSmsTemplate', $params);
        if ($res['code'] === 0 && isset($res['data']['TemplateCode'])) {
            $res['data']['id'] = $res['data']['TemplateCode']; // 统一模板ID字段
        }
        return $res;
    }

        // 查询余额：阿里云短信无公开余额API，返回提示
    static public function balance($config)
    {
        return array('code' => 0, 'msg' => 'ok', 'data' => array('remaining_text' => '请到阿里云控制台查看', 'unsupported' => true));
    }

    static private function signStatus($s)
    {
        $map = array(0 => '待审核', 1 => '审核通过', 2 => '审核失败');
        return isset($map[intval($s)]) ? $map[intval($s)] : (string)$s;
    }

    static private function tplStatus($s)
    {
        $map = array(0 => '待审核', 1 => '审核通过', 2 => '审核失败');
        return isset($map[intval($s)]) ? $map[intval($s)] : (string)$s;
    }

}
