<?php
namespace lib;

// 统一验证码适配层
class CaptchaVerify {

        // 场景 => 后台开关配置键
    public static $sceneKeys = array(
        'free'     => 'captcha_open_free',
        'reg'      => 'captcha_open_reg',
        'login'    => 'captcha_open_login',
        'sms'      => 'captcha_open_sms',
        'email'    => 'captcha_open_email',
        'recharge' => 'captcha_open_recharge',
        'adminlogin' => 'captcha_open_adminlogin',
        'suplogin'   => 'captcha_open_suplogin',
        'supreg'     => 'captcha_open_supreg',
        'report'     => 'captcha_open_report',
        'workorder'  => 'captcha_open_workorder',
    );

        // 判断某场景是否需要验证
    public static function needed($scene, $conf) {
        $type = isset($conf['captcha_open']) ? intval($conf['captcha_open']) : 0;
        if ($type <= 0) return false;
        $key = isset(self::$sceneKeys[$scene]) ? self::$sceneKeys[$scene] : null;
        if ($key === null) return false;
        return isset($conf[$key]) && intval($conf[$key]) === 1;
    }

        // 执行验证码校验：失败直接输出 JSON 并 exit
    public static function check($scene, $conf, $uid = '', $ip = '') {
        if (!self::needed($scene, $conf)) return true;

        $type = intval($conf['captcha_open']);
        $id   = isset($conf['captcha_id']) ? $conf['captcha_id'] : '';
        $key  = isset($conf['captcha_key']) ? $conf['captcha_key'] : '';

        if ($type === 1) {
            self::checkGeetest3($id, $key, $uid, $ip);
        } elseif ($type === 4) {
            self::checkGeetest4($id, $key);
        } elseif ($type === 2) {
            self::checkDingxiang($id, $key);
        } elseif ($type === 3) {
            self::checkVaptcha($id, $key, $ip);
        }
        return true;
    }

        // 极验 3.0 校验（沿用原 gtserver failback 逻辑）
    private static function checkGeetest3($id, $key, $uid, $ip) {
        if (!isset($_POST['geetest_challenge']) || !isset($_POST['geetest_validate']) || !isset($_POST['geetest_seccode'])) {
            self::fail('请先完成验证', 1, $id);
        }
        if (!isset($_SESSION['gtserver'])) {
            self::fail('验证加载失败', -1);
        }
        $sdk = new \lib\GeetestLib($id, $key);
        $data = array('user_id' => $uid, 'client_type' => 'web', 'ip_address' => $ip);
        if ($_SESSION['gtserver'] == 1) {
            $ok = $sdk->success_validate($_POST['geetest_challenge'], $_POST['geetest_validate'], $_POST['geetest_seccode'], $data);
        } else {
            $ok = $sdk->fail_validate($_POST['geetest_challenge'], $_POST['geetest_validate'], $_POST['geetest_seccode']);
        }
        if (!$ok) self::fail('验证失败，请重新验证', -1);
    }

        // 极验 4.0 校验
    private static function checkGeetest4($id, $key) {
        // 兼容两种字段命名：标准4.0字段，或桥接层打包进 geetest_* 的字段
        $lot   = isset($_POST['lot_number']) ? $_POST['lot_number'] : (isset($_POST['geetest_challenge']) ? $_POST['geetest_challenge'] : '');
        $out   = isset($_POST['captcha_output']) ? $_POST['captcha_output'] : (isset($_POST['geetest_seccode']) ? $_POST['geetest_seccode'] : '');
        $token = isset($_POST['pass_token']) ? $_POST['pass_token'] : (isset($_POST['geetest_validate']) ? $_POST['geetest_validate'] : '');
        $gen   = isset($_POST['gen_time']) ? $_POST['gen_time'] : (isset($_POST['geetest_gen_time']) ? $_POST['geetest_gen_time'] : '');
        $cid   = isset($_POST['captcha_id']) ? $_POST['captcha_id'] : (isset($_POST['geetest_captcha_id']) ? $_POST['geetest_captcha_id'] : '');

        // 兼容老页面只提交三个 geetest_* 字段：从 seccode 里解出 gen_time/captcha_id
        if (strpos($out, '||v4||') !== false) {
            $parts = explode('||v4||', $out);
            $out = $parts[0];
            if ($gen === '' && isset($parts[1])) $gen = $parts[1];
            if ($cid === '' && isset($parts[2])) $cid = $parts[2];
        }

        if ($lot === '' || $out === '' || $token === '') {
            self::fail('请先完成验证', 4, $id);
        }
        $sdk = new \lib\GeetestLibV4($id, $key);
        $res = $sdk->validate(array(
            'lot_number'     => $lot,
            'captcha_output' => $out,
            'pass_token'     => $token,
            'gen_time'       => $gen,
            'captcha_id'     => $cid,
        ));
        if (!$res['success']) self::fail('验证失败，请重新验证', -1);
    }

        // 顶象校验
    private static function checkDingxiang($id, $key) {
        $token = isset($_POST['token']) ? $_POST['token'] : (isset($_POST['dx_captcha_token']) ? $_POST['dx_captcha_token'] : '');
        if ($token === '') self::fail('请先完成验证', 2, $id);
        if (class_exists('\\lib\\CaptchaClient')) {
            $client = new \lib\CaptchaClient($id, $key);
            $client->setTimeOut(2);
            $response = $client->verifyToken($token);
            if (!$response || !$response->result) self::fail('验证失败，请重新验证', -1);
            return;
        }
        // 兜底：直接请求顶象接口
        $post = "app_id={$id}&app_secret={$key}&token={$token}";
        $raw = function_exists('postRequest') ? postRequest('https://captcha.dingxiang-inc.com/api/tokenVerify', $post) : '';
        $arr = json_decode($raw, true);
        if (!is_array($arr) || empty($arr['success'])) self::fail('验证失败，请重新验证', -1);
    }

        // vaptcha 校验
    private static function checkVaptcha($id, $key, $ip) {
        $token = isset($_POST['token']) ? $_POST['token'] : (isset($_POST['vaptcha_token']) ? $_POST['vaptcha_token'] : '');
        if ($token === '') self::fail('请先完成验证', 3, $id);
        if (function_exists('vaptcha_verify')) {
            if (!vaptcha_verify($id, $key, $token, $ip)) self::fail('验证失败，请重新验证', -1);
            return;
        }
        $post = "id={$id}&secretkey={$key}&token={$token}&ip={$ip}";
        $raw = function_exists('postRequest') ? postRequest('http://0.vaptcha.com/verify', $post) : '';
        $arr = json_decode($raw, true);
        if (!is_array($arr) || intval(isset($arr['success']) ? $arr['success'] : 0) !== 1) self::fail('验证失败，请重新验证', -1);
    }

        // 输出失败 JSON 并中断
    private static function fail($msg, $type, $appid = '') {
        if (intval($type) > 0) {
            $r = array('code' => 2, 'type' => intval($type), 'msg' => $msg);
            if ($appid !== '') $r['appid'] = $appid;
        } else {
            $r = array('code' => -1, 'msg' => $msg);
        }
        exit(json_encode($r, JSON_UNESCAPED_UNICODE));
    }
}
