<?php
// MC云短信发送插件（MCloud / freescdn.com）
class sms_mcloud_plugin
{
    static public $info = array(
        'name'     => 'sms_mcloud',
        'showname' => 'MC云短信发送',
        'author'   => 'xjysc',
        'version'  => '1.0',
        'desc'     => 'MC云短信（MCloud），API Key 鉴权，文案直接发送无需平台审核；签名、通道与模板调用次数在插件内处理。模板变量统一用 {xxx}，由系统本地渲染后发送。',
        'inputs'   => array(
            'apikey'      => array('name' => 'API Key', 'type' => 'input', 'note' => 'MC云控制台获取的 API Key，作为请求头 X-Api-Key 发送'),
            'uid'         => array('name' => '用户名/UID', 'type' => 'input', 'note' => 'MC云控制台右上角显示的 UID（数字或用户名），鉴权必填；留空则只用 API Key，发送可能失败'),
            'signature'   => array('name' => '短信签名', 'type' => 'input', 'note' => '可选；填写后自动去掉文案自带的【签名】以免重复，留空则文案需自带【签名】'),
            'apiurl'      => array('name' => '接口地址', 'type' => 'input', 'note' => '默认 https://freescdn.com/api/v1/sms/send'),
            'channel_id'  => array('name' => '通道ID', 'type' => 'input', 'note' => '可选；指定发送通道ID，留空则使用账户下第一个可用通道'),
            'template_id' => array('name' => '默认模板ID', 'type' => 'input', 'note' => '可选；用于记录模板调用次数的数字ID，场景未单独配置时使用'),
        ),
        'templates' => array(
            'workorder'       => array('name' => '工单提醒模板ID', 'note' => '可选，数字ID'),
            'workorder_reply' => array('name' => '工单回复模板ID', 'note' => '可选，数字ID'),
            'order'           => array('name' => '新订单模板ID', 'note' => '可选，数字ID'),
            'order_fail'      => array('name' => '对接失败模板ID', 'note' => '可选，数字ID'),
            'faka'            => array('name' => '发卡通知模板ID', 'note' => '可选，数字ID'),
            'payalert'        => array('name' => '支付告警模板ID', 'note' => '可选，数字ID'),
            'payrecover'      => array('name' => '支付恢复模板ID', 'note' => '可选，数字ID'),
            'verifycode'      => array('name' => '验证码模板ID', 'note' => '可选，数字ID'),
            'test'            => array('name' => '测试短信模板ID', 'note' => '可选，数字ID'),
        ),
    );

        // 平台返回 <nil> 这类无效错误时补充排查提示
    static private function tip($err)
    {
        if (is_string($err) && strpos($err, '<nil>') !== false) {
            $err .= '（请检查MC云控制台的账户余额、签名与通道状态）';
        }
        return $err;
    }

        // 发送短信
    static public function send($config, $phone, $content, $ctx = array())
    {
        $apikey = isset($config['apikey']) ? trim($config['apikey']) : '';
        if ($apikey === '') return array('code' => -1, 'msg' => 'MC云短信 API Key 未配置');
        $api = !empty($config['apiurl']) ? trim($config['apiurl']) : 'https://freescdn.com/api/v1/sms/send';

        // 签名处理：配置签名时移除文案自带的【签名】前缀，避免平台重复加签
        $signature = isset($config['signature']) ? trim($config['signature']) : '';
        $body = (string)$content;
        if ($signature !== '') {
            $signature = trim($signature, "【】 \t\r\n");
            $body = preg_replace('/^【[^】]*】\s*/u', '', $body);
        }

        $payload = array(
            'phones'  => $phone,
            'content' => $body,
        );
        if ($signature !== '') $payload['signature'] = $signature;

        // 指定通道（可选）
        if (!empty($config['channel_id']) && intval($config['channel_id']) > 0) {
            $payload['channel_id'] = intval($config['channel_id']);
        }

        // 模板ID：场景模板优先，其次通道默认模板；MC云模板ID为整数，非数字（如阿里云 SMS_xxx）则忽略
        $templateId = !empty($ctx['template_id']) ? $ctx['template_id'] : '';
        if ($templateId === '' && !empty($config['template_id'])) $templateId = $config['template_id'];
        if ($templateId !== '' && is_numeric($templateId) && intval($templateId) > 0) {
            $payload['template_id']  = intval($templateId);
            $payload['template_name'] = !empty($ctx['title']) ? $ctx['title'] : '';
        }

        if (!class_exists('\\lib\\SmsPlugin', false)) {
            require_once dirname(dirname(__DIR__)) . '/includes/lib/SmsPlugin.php';
        }
        $headers = array('Content-Type: application/json', 'X-Api-Key: ' . $apikey);
        if (!empty($config['uid'])) $headers[] = 'X-Uid: ' . trim($config['uid']);
        $res = \lib\SmsPlugin::http($api, json_encode($payload, JSON_UNESCAPED_UNICODE), $headers, 15);
        if (!empty($res['code'])) return array('code' => -1, 'msg' => $res['msg']);

        $json = json_decode($res['body'], true);
        if (!is_array($json)) {
            return array('code' => -1, 'msg' => 'MC云短信返回解析失败：' . mb_substr($res['body'], 0, 120, 'utf-8'));
        }
        $code = isset($json['code']) ? intval($json['code']) : -1;
        $msg  = isset($json['message']) ? $json['message'] : '';
        $data = isset($json['data']) && is_array($json['data']) ? $json['data'] : array();

        if ($code !== 0) {
            $err = !empty($data['error']) ? $data['error'] : $msg;
            if ($err === '') $err = '发送失败（code=' . $code . '）';
            return array('code' => -1, 'msg' => self::tip($err), 'data' => $json);
        }

        $failed  = isset($data['failed']) ? intval($data['failed']) : 0;
        $success = isset($data['success']) ? intval($data['success']) : 0;
        if ($failed > 0 && $success == 0) {
            $err = !empty($data['error']) ? $data['error'] : ($msg !== '' ? $msg : '发送失败');
            return array('code' => -1, 'msg' => self::tip($err), 'data' => $json);
        }

        $okmsg = $success > 0 ? '发送成功' : ($msg !== '' ? $msg : '发送完成');
        if ($failed > 0) $okmsg .= '（部分失败 ' . $failed . ' 条）';
        return array('code' => 0, 'msg' => $okmsg, 'data' => $json);
    }

        // 由发送接口地址推导 API 根地址，如 https://freescdn.com/api/v1/sms/send -> https://freescdn.com/api/v1
    static public function apiBase($config)
    {
        $api = !empty($config['apiurl']) ? trim($config['apiurl']) : 'https://freescdn.com/api/v1/sms/send';
        $api = preg_replace('#/sms/send/?$#', '', $api);
        $api = rtrim($api, '/');
        // 兜底：若配置里没写 v1，补上
        if (!preg_match('#/api/v\d+$#', $api)) $api .= '/api/v1';
        return $api;
    }

        // 调用 MC 云管理类接口（余额/签名/模板等）
    static public function api($config, $path, $method = 'GET', $params = array())
    {
        $apikey = isset($config['apikey']) ? trim($config['apikey']) : '';
        if ($apikey === '') return array('code' => -1, 'msg' => 'MC云短信 API Key 未配置');
        if (!class_exists('\\lib\\SmsPlugin', false)) {
            require_once dirname(dirname(__DIR__)) . '/includes/lib/SmsPlugin.php';
        }
        $base = self::apiBase($config);
        $url  = $base . '/' . ltrim($path, '/');
        $method = strtoupper($method);
        $headers = array('X-Api-Key: ' . $apikey);
        if (!empty($config['uid'])) $headers[] = 'X-Uid: ' . trim($config['uid']);
        $post = null;
        if ($method === 'POST') {
            $headers[] = 'Content-Type: application/json';
            $post = json_encode($params, JSON_UNESCAPED_UNICODE);
        } elseif (!empty($params)) {
            $url .= (strpos($url, '?') === false ? '?' : '&') . http_build_query($params);
        }
        $res = \lib\SmsPlugin::http($url, $post, $headers, 15);
        if (!empty($res['code'])) return array('code' => -1, 'msg' => $res['msg']);
        $json = json_decode($res['body'], true);
        if (!is_array($json)) return array('code' => -1, 'msg' => '接口返回解析失败：' . mb_substr($res['body'], 0, 120, 'utf-8'));
        $code = isset($json['code']) ? intval($json['code']) : -1;
        if ($code !== 0) return array('code' => $code, 'msg' => isset($json['message']) ? $json['message'] : '请求失败', 'data' => $json);
        return array('code' => 0, 'msg' => 'ok', 'data' => isset($json['data']) ? $json['data'] : $json);
    }

        // 查询余额
    static public function balance($config)
    {
        return self::api($config, '/sms/balance', 'GET');
    }

        // 查询签名列表
    static public function signatures($config)
    {
        return self::api($config, '/sms/signatures', 'GET');
    }

        // 查询模板列表
    static public function templates($config)
    {
        return self::api($config, '/sms/templates', 'GET');
    }

        // 提交/修改签名：id>0 为修改
    static public function submitSignature($config, $data)
    {
        $payload = array(
            'name'     => isset($data['name']) ? trim($data['name']) : '',
            'sign_type'=> isset($data['sign_type']) ? trim($data['sign_type']) : 'enterprise',
            'remark'   => isset($data['remark']) ? trim($data['remark']) : '',
        );
        if (!empty($data['id'])) $payload['id'] = intval($data['id']);
        if (!empty($data['license_image'])) $payload['license_image'] = trim($data['license_image']);
        if (!empty($data['channel_id'])) $payload['channel_id'] = intval($data['channel_id']);
        return self::api($config, '/sms/signatures', 'POST', $payload);
    }

        // 提交/修改模板：id>0 为修改；content 内变量用 ${xxx}
    static public function submitTemplate($config, $data)
    {
        $payload = array(
            'name'    => isset($data['name']) ? trim($data['name']) : '',
            'scene'   => isset($data['scene']) ? trim($data['scene']) : 'notify',
            'content' => isset($data['content']) ? trim($data['content']) : '',
        );
        if (!empty($data['id'])) $payload['id'] = intval($data['id']);
        if (!empty($data['remark'])) $payload['remark'] = trim($data['remark']);
        if (!empty($data['sample_image'])) $payload['sample_image'] = trim($data['sample_image']);
        return self::api($config, '/sms/templates', 'POST', $payload);
    }
}
