<?php
namespace sup;

// 供货商通知助手
class Notify {

        // 取供货商联系信息
    public static function contact($sid)
    {
        global $DB;
        $row = $DB->getRow('SELECT sid,user,email,phone,qq FROM pre_supplier WHERE sid=:sid LIMIT 1', array(':sid' => intval($sid)));
        return $row ? $row : array();
    }

        // 发给供货商本人（收件人自动取供货商 email/phone）
    public static function toSupplier($sid, $scene, $vars = array(), $usePref = true)
    {
        $c = self::contact($sid);
        if (!$c) return array();
        $vars = is_array($vars) ? $vars : array();
        // 补齐供货商通用变量
        $vars['supplier'] = isset($vars['supplier']) ? $vars['supplier'] : $c['user'];
        if (empty($vars['email'])) $vars['email'] = $c['email'];
        if (empty($vars['phone'])) $vars['phone'] = $c['phone'];

        $channels = array();
        if ($usePref && class_exists('\\sup\\Enhanced')) {
            // 登录提醒等：只发供货商在偏好里开启的通道
            foreach (array('sms', 'mail', 'msg') as $ch) {
                if (\sup\Enhanced::channelOn($sid, $scene, $ch)) $channels[] = $ch;
            }
        } else {
            // 注册成功等：不读个人偏好，交给统一通知中心按后台场景开关判定
            $channels = array('sms', 'mail');
        }
        if (empty($channels)) return array();

        $opt = array(
            'email' => $vars['email'],
            'phone' => $vars['phone'],
            'channels' => $channels,
        );
        return self::push($scene, $vars, $opt);
    }

        // 发给管理员（供货商相关事件需通知站长，如提现申请）
    public static function toAdmin($scene, $vars = array())
    {
        return self::push($scene, $vars, array('channels' => array('sms', 'mail', 'msg')));
    }

        // 底层推送：统一走主站 notify_push，异常静默
    private static function push($scene, $vars, $opt)
    {
        try {
            if (function_exists('notify_push')) {
                return notify_push($scene, $vars, $opt);
            }
            // 兜底直接调通知中心
            $file = defined('ROOT') ? ROOT . 'includes/lib/NotifyCenter.php' : dirname(__DIR__) . '/../includes/lib/NotifyCenter.php';
            if (!class_exists('\\lib\\NotifyCenter', false) && file_exists($file)) require_once $file;
            if (class_exists('\\lib\\NotifyCenter', false)) return \lib\NotifyCenter::send($scene, $vars, $opt);
        } catch (\Throwable $e) {
        }
        return array();
    }
}
