<?php
namespace lib;

// 小杰云商城 · 短信验证码服务
class SmsCode
{
        // 场景 -> 短信模板 scene / sendcode.mode
    const SCENE_MODE_MAP = array(
        'register'   => 1,
        'login'      => 2,
        'findpass'   => 3,
        'changebind' => 4,
        'reset'      => 5,
        'query'      => 6,
        'verifycode' => 0,
    );

        // 生成验证码（6位数字）
    private static function genCode()
    {
        return (string)mt_rand(100000, 999999);
    }

        // 客户端IP
    private static function clientIp()
    {
        return isset($GLOBALS['clientip']) ? $GLOBALS['clientip'] : (isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '');
    }

        // 发送短信验证码
    public static function send($phone, $scene, $uid = 0)
    {
        global $DB, $conf;
        $phone = trim((string)$phone);
        if (!preg_match('/^1[3-9]\d{9}$/', $phone)) return array('code' => -1, 'msg' => '手机号格式不正确');
        if (!array_key_exists($scene, self::SCENE_MODE_MAP)) return array('code' => -1, 'msg' => '未知验证码场景');

        $ip = self::clientIp();
        $interval = max(30, intval(isset($conf['sms_code_interval']) ? $conf['sms_code_interval'] : 60));
        $expire = max(60, intval(isset($conf['sms_code_expire']) ? $conf['sms_code_expire'] : 300));
        $dayLimit = max(1, intval(isset($conf['sms_code_day_limit']) ? $conf['sms_code_day_limit'] : 10));

        // 发送间隔（SESSION + DB 双控）
        $lastKey = 'sms_code_last_' . $scene;
        $last = isset($_SESSION[$lastKey]) ? intval($_SESSION[$lastKey]) : 0;
        if ($last && time() - $last < $interval) {
            return array('code' => -1, 'msg' => '发送过于频繁，请' . ($interval - (time() - $last)) . '秒后再试');
        }
        try {
            $dbLast = $DB->getColumn("SELECT MAX(time) FROM pre_sendcode WHERE `to`=:phone AND type=1 AND time>:limit", array(':phone' => $phone, ':limit' => time() - $interval));
            if ($dbLast && time() - intval($dbLast) < $interval) {
                return array('code' => -1, 'msg' => '发送过于频繁，请稍后再试');
            }
            // 当日发送上限
            $todayStart = strtotime(date('Y-m-d 00:00:00'));
            $dayCount = $DB->getColumn("SELECT COUNT(*) FROM pre_sendcode WHERE `to`=:phone AND type=1 AND time>:start", array(':phone' => $phone, ':start' => $todayStart));
            $dayKey = 'sms_code_day_' . $scene . '_' . date('Ymd');
            $dayCount = max(intval($dayCount), intval(isset($_SESSION[$dayKey]) ? $_SESSION[$dayKey] : 0));
            if ($dayCount >= $dayLimit) return array('code' => -1, 'msg' => '今日发送次数已达上限（' . $dayLimit . '次）');
        } catch (\Exception $e) {
            // 表不可用时仅用 SESSION 限流，不阻断
        }

        $code = self::genCode();
        $mode = self::SCENE_MODE_MAP[$scene];

        // 先记录本次发起时间：无论发送成功与否，间隔内都禁止重复请求，防止刷接口
        $_SESSION[$lastKey] = time();

        // 通过统一通知中心发短信（force 忽略场景开关由配置决定，这里尊重开关）
        $file = defined('ROOT') ? ROOT . 'includes/lib/NotifyCenter.php' : dirname(__DIR__) . '/lib/NotifyCenter.php';
        if (!class_exists('\\lib\\NotifyCenter', false) && file_exists($file)) require_once $file;
        if (!class_exists('\\lib\\NotifyCenter', false)) return array('code' => -1, 'msg' => '通知组件缺失');

        $res = \lib\NotifyCenter::send($scene, array('code' => $code, 'phone' => $phone, 'uid' => $uid), array(
            'channels' => array('sms'),
            'phone' => $phone,
        ));
        $smsRes = isset($res['sms']) ? $res['sms'] : array('code' => -1, 'msg' => '无结果');
        // code=0 表示成功，必须用严格 ===0 判断（empty(0) 会误判为失败）
        if (!isset($smsRes['code']) || intval($smsRes['code']) !== 0) {
            return array('code' => -1, 'msg' => isset($smsRes['msg']) ? $smsRes['msg'] : '短信发送失败');
        }

        // 发送成功才写入验证码与审计记录（审计表用于跨设备/跨会话的频率控制）
        $_SESSION['sms_code_' . $scene] = $code;
        $_SESSION['sms_code_time_' . $scene] = time();
        $_SESSION['sms_code_expire_' . $scene] = $expire;
        $_SESSION['sms_to_' . $scene] = $phone;
        $_SESSION['sms_code_ip_' . $scene] = $ip;
        $_SESSION[$dayKey] = $dayCount + 1;

        try {
            $DB->exec("INSERT INTO pre_sendcode (`uid`,`type`,`mode`,`to`,`code`,`time`,`ip`,`status`) VALUES (:uid,1,:mode,:phone,:code,:time,:ip,1)", array(
                ':uid' => intval($uid), ':mode' => $mode, ':phone' => $phone, ':code' => $code, ':time' => time(), ':ip' => $ip,
            ));
        } catch (\Throwable $e) {
        }
        return array('code' => 0, 'msg' => '验证码已发送');
    }

        // 校验短信验证码
    public static function verify($phone, $scene, $inputCode, $clearOnSuccess = true)
    {
        $phone = trim((string)$phone);
        $ip = self::clientIp();
        $code = isset($_SESSION['sms_code_' . $scene]) ? $_SESSION['sms_code_' . $scene] : null;
        $time = intval(isset($_SESSION['sms_code_time_' . $scene]) ? $_SESSION['sms_code_time_' . $scene] : 0);
        $expire = intval(isset($_SESSION['sms_code_expire_' . $scene]) ? $_SESSION['sms_code_expire_' . $scene] : 300);
        $to = isset($_SESSION['sms_to_' . $scene]) ? $_SESSION['sms_to_' . $scene] : '';
        $codeIp = isset($_SESSION['sms_code_ip_' . $scene]) ? $_SESSION['sms_code_ip_' . $scene] : '';

        if (empty($code)) return array('code' => -1, 'msg' => '请先获取验证码');
        if ($to !== $phone) return array('code' => -1, 'msg' => '验证码与手机号不匹配');
        if ($codeIp !== $ip) return array('code' => -1, 'msg' => '验证码与当前设备不匹配，请重新获取');
        if (time() - $time > $expire) { self::clear($scene); return array('code' => -1, 'msg' => '验证码已过期'); }
        if ((string)$code !== (string)$inputCode) return array('code' => -1, 'msg' => '验证码不正确');

        if ($clearOnSuccess) self::clear($scene);
        return array('code' => 0, 'msg' => '验证成功');
    }

        // 清除某场景验证码
    public static function clear($scene)
    {
        foreach (array('sms_code_', 'sms_code_time_', 'sms_code_expire_', 'sms_to_', 'sms_code_ip_') as $p) {
            unset($_SESSION[$p . $scene]);
        }
    }
}
