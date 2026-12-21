<?php
// 短信宝短信插件
class sms_smsbao_plugin
{
    static public $info = array(
        'name'     => 'sms_smsbao',
        'showname' => '短信宝',
        'author'   => 'xjysc',
        'version'  => '1.0',
        'desc'     => '短信宝 HTTP 接口，个人/企业均可用，直接发送内容，无需平台模板ID。',
        'inputs'   => array(
            'user'     => array('name' => '账号', 'type' => 'input', 'note' => '短信宝登录账号/手机号'),
            'password' => array('name' => '密码', 'type' => 'input', 'note' => '登录密码（插件内自动 MD5）'),
            'apiurl'   => array('name' => '接口地址', 'type' => 'input', 'note' => '默认 http://api.smsbao.com/sms/'),
        ),
    );

    static function codeMsg($code)
    {
        $map = array(
            '0'  => '发送成功',
            '30' => '用户名不正确',
            '40' => '密码不正确',
            '41' => '手机号格式不正确',
            '42' => '短信内容为空',
            '43' => '短信内容超过70字',
            '50' => '余额不足',
            '51' => '发送失败/无发送权限',
            '60' => '禁止发送（同一号码发送过于频繁）',
            '70' => '内容中含敏感词或被屏蔽',
            '88' => '参数错误',
        );
        return isset($map[$code]) ? $map[$code] : '发送失败（错误码：' . $code . '）';
    }

    static public function send($config, $phone, $content, $ctx = array())
    {
        $user = isset($config['user']) ? trim($config['user']) : '';
        $pwd  = isset($config['password']) ? trim($config['password']) : '';
        if ($user === '' || $pwd === '') return array('code' => -1, 'msg' => '短信宝账号或密码未配置');
        $api = !empty($config['apiurl']) ? trim($config['apiurl']) : 'http://api.smsbao.com/sms/';

        // 短信宝内容建议带签名【】，模板里已内置；这里确保 URL 编码正确
        $url = rtrim($api, '/') . '/?u=' . urlencode($user)
            . '&p=' . md5($pwd)
            . '&m=' . urlencode($phone)
            . '&c=' . urlencode($content);

        if (!class_exists('\\lib\\SmsPlugin', false)) {
            require_once dirname(dirname(__DIR__)) . '/includes/lib/SmsPlugin.php';
        }
        $res = \lib\SmsPlugin::http($url, null, array(), 15);
        if (!empty($res['code'])) return array('code' => -1, 'msg' => $res['msg']);

        $body = trim($res['body']);
        // 返回可能是 "0" 或 "0\n" 等
        $code = trim(preg_replace('/\s+/', '', $body));
        if ($code === '0') return array('code' => 0, 'msg' => '发送成功', 'data' => $body);
        return array('code' => -1, 'msg' => self::codeMsg($code), 'data' => $body);
    }

        // 查询短信宝余额（用 f=json 拿结构化返回）
    // 短信宝开放API没有签名/模板管理接口，签名报备须在其网页后台人工完成
    static public function balance($config)
    {
        $user = isset($config['user']) ? trim($config['user']) : '';
        $pwd  = isset($config['password']) ? trim($config['password']) : '';
        if ($user === '' || $pwd === '') return array('code' => -1, 'msg' => '短信宝账号或密码未配置');
        $api = !empty($config['apiurl']) ? trim($config['apiurl']) : 'http://api.smsbao.com/sms/';
        // apiurl 是发送地址 /sms/，余额查询把 /sms/ 换成 /query/
        $query = preg_replace('#/sms/?$#', '/query/', $api);
        $url = $query . '?u=' . urlencode($user) . '&p=' . md5($pwd) . '&f=json';

        if (!class_exists('\\lib\\SmsPlugin', false)) {
            require_once dirname(dirname(__DIR__)) . '/includes/lib/SmsPlugin.php';
        }
        $res = \lib\SmsPlugin::http($url, null, array(), 15);
        if (!empty($res['code'])) return array('code' => -1, 'msg' => $res['msg']);
        $body = trim($res['body']);
        $json = json_decode($body, true);
        if (is_array($json) && isset($json['code'])) {
            if (intval($json['code']) === 0) {
                $balance = isset($json['data']['balance']) ? $json['data']['balance'] : (isset($json['data']) && is_numeric($json['data']) ? $json['data'] : 0);
                return array('code' => 0, 'msg' => 'ok', 'data' => array('remaining_text' => (string)$balance));
            }
            return array('code' => -1, 'msg' => self::codeMsg((string)$json['code']));
        }
        // txt 兜底：成功第一行 0，第二行 "发送条数,剩余条数"
        $lines = preg_split('/\s+/', $body);
        if (isset($lines[0]) && trim($lines[0]) === '0') {
            $parts = isset($lines[1]) ? explode(',', $lines[1]) : array();
            $left = isset($parts[1]) ? trim($parts[1]) : (isset($parts[0]) ? trim($parts[0]) : '0');
            return array('code' => 0, 'msg' => 'ok', 'data' => array('remaining_text' => $left));
        }
        $code = isset($lines[0]) ? trim($lines[0]) : '';
        return array('code' => -1, 'msg' => self::codeMsg($code));
    }

        // 短信宝无公开签名/模板API，返回空列表 + 说明
    static public function signatures($config)
    {
        return array('code' => 0, 'msg' => 'ok', 'data' => array('list' => array(), 'unsupported' => true));
    }

    static public function templates($config)
    {
        return array('code' => 0, 'msg' => 'ok', 'data' => array('list' => array(), 'unsupported' => true));
    }

}
