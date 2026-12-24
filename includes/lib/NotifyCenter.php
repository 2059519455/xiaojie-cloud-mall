<?php
namespace lib;

// 小杰云商城 · 统一通知中心（NotifyCenter）
class NotifyCenter
{
        // 全系统通知场景定义：scene => [名称, 说明, 默认三通道, 收件人类型]
    public static function scenes()
    {
        return array(
            'register'    => array('name' => '用户注册',   'desc' => '注册成功/注册验证码', 'sms' => 1, 'mail' => 1, 'msg' => 0, 'to' => 'user'),
            'register_success' => array('name' => '注册成功通知', 'desc' => '用户注册成功欢迎通知（不复用注册验证码模板）', 'sms' => 0, 'mail' => 1, 'msg' => 0, 'to' => 'user'),
            'login'       => array('name' => '用户登录',   'desc' => '登录验证码/异常登录提醒', 'sms' => 1, 'mail' => 1, 'msg' => 0, 'to' => 'user'),
            'findpass'    => array('name' => '找回密码',   'desc' => '找回密码验证码', 'sms' => 1, 'mail' => 1, 'msg' => 0, 'to' => 'user'),
            'changebind'  => array('name' => '换绑验证',   'desc' => '邮箱/手机换绑验证码', 'sms' => 1, 'mail' => 1, 'msg' => 0, 'to' => 'user'),
            'reset'       => array('name' => '重置密码',   'desc' => '密码重置成功通知', 'sms' => 1, 'mail' => 1, 'msg' => 0, 'to' => 'user'),
            'verifycode'  => array('name' => '通用验证码', 'desc' => '各场景共用的短信/邮件验证码', 'sms' => 1, 'mail' => 1, 'msg' => 0, 'to' => 'user'),
            'workorder'   => array('name' => '新工单',     'desc' => '用户提交工单提醒管理员', 'sms' => 1, 'mail' => 1, 'msg' => 1, 'to' => 'admin'),
            'workorder_reply' => array('name' => '工单回复', 'desc' => '用户回复工单提醒管理员', 'sms' => 1, 'mail' => 1, 'msg' => 1, 'to' => 'admin'),
            'order'       => array('name' => '新订单',     'desc' => '用户下单提醒管理员', 'sms' => 1, 'mail' => 1, 'msg' => 1, 'to' => 'admin'),
            'order_fail'  => array('name' => '对接失败',   'desc' => '订单对接失败告警管理员', 'sms' => 1, 'mail' => 1, 'msg' => 1, 'to' => 'admin'),
            'faka'        => array('name' => '发卡通知',   'desc' => '发卡成功通知用户', 'sms' => 1, 'mail' => 1, 'msg' => 0, 'to' => 'user'),
            'payalert'    => array('name' => '支付告警',   'desc' => '支付通道异常告警管理员', 'sms' => 1, 'mail' => 1, 'msg' => 1, 'to' => 'admin'),
            'payrecover'  => array('name' => '支付恢复',   'desc' => '支付通道恢复通知管理员', 'sms' => 1, 'mail' => 1, 'msg' => 1, 'to' => 'admin'),
            'query'       => array('name' => '订单查询',   'desc' => '用户查询订单验证码/结果通知', 'sms' => 1, 'mail' => 1, 'msg' => 0, 'to' => 'user'),
            'system'      => array('name' => '系统通知',   'desc' => '系统级通知（cron/支付健康等）', 'sms' => 0, 'mail' => 1, 'msg' => 1, 'to' => 'admin'),
            'recharge'       => array('name' => '充值成功',   'desc' => '用户充值到账通知用户', 'sms' => 0, 'mail' => 0, 'msg' => 0, 'to' => 'user'),
            'refund'         => array('name' => '退款成功',   'desc' => '订单/余额退款到账通知用户', 'sms' => 0, 'mail' => 0, 'msg' => 0, 'to' => 'user'),
            'realname'       => array('name' => '实名通过',   'desc' => '实名认证审核通过通知用户', 'sms' => 0, 'mail' => 0, 'msg' => 0, 'to' => 'user'),
            'order_overdue'  => array('name' => '订单超时',   'desc' => '订单超时未付款提醒用户', 'sms' => 0, 'mail' => 0, 'msg' => 0, 'to' => 'user'),
            'invite_reward'  => array('name' => '邀请奖励',   'desc' => '邀请好友注册奖励到账通知', 'sms' => 0, 'mail' => 0, 'msg' => 0, 'to' => 'user'),
            'balance_change' => array('name' => '余额变动',   'desc' => '账户余额增减变动提醒用户', 'sms' => 0, 'mail' => 0, 'msg' => 0, 'to' => 'user'),
            'password_change'=> array('name' => '密码修改',   'desc' => '登录密码修改成功安全提醒', 'sms' => 0, 'mail' => 0, 'msg' => 0, 'to' => 'user'),
            'login_alert'    => array('name' => '异常登录',   'desc' => '异地/新设备登录安全提醒', 'sms' => 0, 'mail' => 0, 'msg' => 0, 'to' => 'user'),
            'workorder_close'=> array('name' => '工单关闭',   'desc' => '工单处理完成关闭通知用户', 'sms' => 0, 'mail' => 0, 'msg' => 0, 'to' => 'user'),
            'workorder_feedback'=> array('name' => '工单反馈提醒', 'desc' => '管理员回复工单后提醒用户查看/补充（发给用户本人，走邮件模板）', 'sms' => 0, 'mail' => 1, 'msg' => 0, 'to' => 'user'),
            'stock_alert'    => array('name' => '库存告警',   'desc' => '商品库存不足告警管理员', 'sms' => 0, 'mail' => 0, 'msg' => 0, 'to' => 'admin'),
            'daily_report'   => array('name' => '运营日报',   'desc' => '每日经营数据报表发送管理员', 'sms' => 0, 'mail' => 0, 'msg' => 0, 'to' => 'admin'),
            // 供货商场景（to=supplier，收件人取供货商自身 email/phone）
            'sup_register'    => array('name' => '供货商注册成功', 'desc' => '供货商注册成功通知供货商', 'sms' => 1, 'mail' => 1, 'msg' => 0, 'to' => 'supplier', 'group' => 'supplier'),
            'sup_login'       => array('name' => '供货商登录提醒', 'desc' => '供货商登录安全提醒', 'sms' => 1, 'mail' => 1, 'msg' => 0, 'to' => 'supplier', 'group' => 'supplier'),
            'sup_bond'        => array('name' => '保证金变动',   'desc' => '供货商保证金缴纳/解冻通知', 'sms' => 0, 'mail' => 1, 'msg' => 0, 'to' => 'supplier', 'group' => 'supplier'),
            'sup_tixian'      => array('name' => '提现审核结果', 'desc' => '供货商提现申请/审核结果通知', 'sms' => 1, 'mail' => 1, 'msg' => 0, 'to' => 'supplier', 'group' => 'supplier'),
            'sup_goods_audit' => array('name' => '商品审核结果', 'desc' => '供货商商品审核通过/驳回通知', 'sms' => 0, 'mail' => 1, 'msg' => 0, 'to' => 'supplier', 'group' => 'supplier'),
            'sup_order'       => array('name' => '供货商新订单', 'desc' => '供货商商品产生新订单通知', 'sms' => 1, 'mail' => 1, 'msg' => 0, 'to' => 'supplier', 'group' => 'supplier'),
            'sup_recharge'    => array('name' => '供货商充值到账', 'desc' => '供货商余额充值到账通知', 'sms' => 0, 'mail' => 1, 'msg' => 0, 'to' => 'supplier', 'group' => 'supplier'),
            'sup_withdraw_apply' => array('name' => '提现申请提交', 'desc' => '供货商提交提现申请通知管理员', 'sms' => 0, 'mail' => 1, 'msg' => 1, 'to' => 'admin', 'group' => 'supplier'),
            'sup_stock_warn' => array('name' => '库存预警', 'desc' => '供货商商品库存低于阈值时提醒本人', 'sms' => 0, 'mail' => 1, 'msg' => 0, 'to' => 'supplier', 'group' => 'supplier'),
        );
    }

        // 场景分组：admin=管理后台 / user=用户中心 / supplier=供货商
    // 供货商场景即使 to=admin（通知管理员）也归入 supplier 组，便于模板管理归类。
    public static function sceneGroup($scene)
    {
        $defs = self::scenes();
        if (!isset($defs[$scene])) return 'user';
        $def = $defs[$scene];
        if (isset($def['group'])) return $def['group'];
        return (isset($def['to']) && $def['to'] === 'admin') ? 'admin' : 'user';
    }

        // 按分组取场景列表：返回 scene => def
    public static function scenesByGroup($group)
    {
        $out = array();
        foreach (self::scenes() as $k => $def) {
            if (self::sceneGroup($k) === $group) $out[$k] = $def;
        }
        return $out;
    }

        // 站内信强制锁定场景：这些场景永不发站内信（注册验证码/登录/找回等验证类 + 所有发给管理员的）。
    // 交易结果类（发卡/充值/退款等发给用户本人的凭据）以及「注册成功欢迎通知」(register_success/sup_register) 不在锁定范围内。
    public static function msgChannelLocked($scene)
    {
        // 注册验证码 / 登录 / 找回密码 / 换绑 / 重置 / 通用验证码 / 订单查询验证码
        // 注意：register_success（用户注册成功欢迎）与 sup_register（供货商注册成功欢迎）已按业务解锁，允许发站内信。
        $verifyScenes = array('register', 'login', 'findpass', 'changebind',
            'reset', 'verifycode', 'query');
        if (in_array($scene, $verifyScenes, true)) return true;
        // 所有发给管理员的场景（工单/订单/支付告警/系统通知/日报/库存 等）
        $defs = self::scenes();
        if (isset($defs[$scene]) && isset($defs[$scene]['to']) && $defs[$scene]['to'] === 'admin') return true;
        // 未在场景中定义但历史按管理员处理的，保守锁定
        if (!isset($defs[$scene])) return true;
        return false;
    }

    // 取某场景某通道是否开启，未配置则用默认值，并兼容旧短信开关
    public static function channelEnabled($scene, $channel)
    {
        global $conf;
        if (empty($conf['notify_enable']) && $conf['notify_enable'] !== null && array_key_exists('notify_enable', $conf)) {
            return false; // 显式关闭总开关
        }
        $defs = self::scenes();
        $def = isset($defs[$scene]) ? $defs[$scene] : array($channel => 1);
        $key = 'notify_' . $scene . '_' . $channel;
        if (array_key_exists($key, $conf)) return !empty($conf[$key]);
        // 短信兼容旧开关
        if ($channel === 'sms') {
            if (empty($conf['sms_enable'])) return false;
            $old = 'sms_scene_' . $scene;
            if (array_key_exists($old, $conf)) return !empty($conf[$old]);
        }
        return !empty($def[$channel]);
    }

        // 统一发送入口
    public static function send($scene, $vars = array(), $opt = array())
    {
        $result = array();
        $vars = is_array($vars) ? $vars : array();
        $defs = self::scenes();
        $def = isset($defs[$scene]) ? $defs[$scene] : array('to' => 'admin');

        // 目标收件人
        $phone = isset($opt['phone']) ? $opt['phone'] : (isset($vars['phone']) ? $vars['phone'] : '');
        $email = isset($opt['email']) ? $opt['email'] : (isset($vars['email']) ? $vars['email'] : '');
        global $conf;
        if (empty($phone) && $def['to'] === 'admin') $phone = isset($conf['sms_receiver']) ? $conf['sms_receiver'] : '';
        if (empty($email) && $def['to'] === 'admin') $email = isset($conf['mail_recv']) && $conf['mail_recv'] ? $conf['mail_recv'] : (isset($conf['mail_name']) ? $conf['mail_name'] : '');

        $channels = isset($opt['channels']) && is_array($opt['channels']) ? $opt['channels'] : array('sms', 'mail', 'msg');
        $force = !empty($opt['force']);

        // 用户通知偏好（F8）：用户可在前台关闭某些场景的通道接收。
        // 仅在用户侧场景且有明确 uid 时生效；管理员场景与 force 测试不受影响。
        if (!$force && isset($def['to']) && $def['to'] === 'user') {
            $preUid = 0;
            foreach (array('uid', 'zid') as $pk) {
                if (isset($vars[$pk]) && intval($vars[$pk]) > 0) { $preUid = intval($vars[$pk]); break; }
            }
            if ($preUid > 0 && isset($GLOBALS['DB'])) {
                try {
                    $prefRaw = $GLOBALS['DB']->getColumn("SELECT notify_prefs FROM pre_site WHERE zid=:z LIMIT 1", array(':z' => $preUid));
                    if ($prefRaw) {
                        $prefs = json_decode($prefRaw, true);
                        if (is_array($prefs) && isset($prefs[$scene]) && is_array($prefs[$scene])) {
                            $channels = array_values(array_filter($channels, function ($c) use ($prefs, $scene) {
                                return !empty($prefs[$scene][$c]);
                            }));
                        }
                    }
                } catch (\Throwable $e) {}
            }
        }

        foreach ($channels as $ch) {
            $result[$ch] = array('code' => -9, 'msg' => '未执行');
            if (!$force && !self::channelEnabled($scene, $ch)) {
                $result[$ch] = array('code' => -2, 'msg' => '通道未开启');
                continue;
            }
            try {
                if ($ch === 'sms') {
                    $result[$ch] = self::sendSms($scene, $phone, $vars);
                } elseif ($ch === 'mail') {
                    $result[$ch] = self::sendMail($scene, $email, $vars);
                } elseif ($ch === 'msg') {
                    $result[$ch] = self::sendMsg($scene, $vars, $opt);
                }
            } catch (\Throwable $e) {
                $result[$ch] = array('code' => -1, 'msg' => '通道异常：' . mb_substr($e->getMessage(), 0, 120, 'utf-8'));
            } catch (\Exception $e) {
                $result[$ch] = array('code' => -1, 'msg' => '通道异常：' . mb_substr($e->getMessage(), 0, 120, 'utf-8'));
            }
        }
        return $result;
    }

        // 短信通道
    private static function sendSms($scene, $phone, $vars)
    {
        if (empty(trim((string)$phone))) return array('code' => -1, 'msg' => '无手机号');
        $file = defined('ROOT') ? ROOT . 'includes/lib/SmsSender.php' : dirname(__DIR__) . '/lib/SmsSender.php';
        if (!class_exists('\\lib\\SmsSender', false) && file_exists($file)) require_once $file;
        if (!class_exists('\\lib\\SmsSender', false)) return array('code' => -1, 'msg' => '短信组件缺失');
        // 不要再 force=1 绕过场景开关：后台关闭的场景（含验证码）必须真的不发。
        // 外层 send() 已按通道开关过滤，这里由 SmsSender 再做一次场景开关校验，双保险。
        return \lib\SmsSender::send($scene, $phone, $vars);
    }

        // 邮件通道
    private static function sendMail($scene, $email, $vars)
    {
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) return array('code' => -1, 'msg' => '无有效邮箱');
        $file = defined('ROOT') ? ROOT . 'includes/lib/MailSystem.php' : dirname(__DIR__) . '/lib/MailSystem.php';
        if (!class_exists('\\lib\\MailSystem', false) && file_exists($file)) require_once $file;
        if (!class_exists('\\lib\\MailSystem', false)) return array('code' => -1, 'msg' => '邮件组件缺失');
        // 站点ID从 vars 透传（日志归属），未传则默认 0
        $zid = intval(isset($vars['zid']) ? $vars['zid'] : (isset($vars['uid']) ? $vars['uid'] : 0));
        // 外层 send() 已按通道开关判定，这里透传 skip 避免重复判定（测试邮件除外）
        return \lib\MailSystem::send($email, $scene, $vars, $zid, '', '', false, array('skip_notify_check' => 1));
    }

        // 站内信通道（写入 pre_message）
    private static function sendMsg($scene, $vars, $opt = array())
    {
        global $DB, $date, $conf;
        // 站内信锁定兜底：被锁场景一律不写站内信；后台手动定向群发(force_touid)不受影响
        if (empty($opt['force_touid']) && self::msgChannelLocked($scene)) {
            return array('code' => -5, 'msg' => '该场景站内信已锁定');
        }
        $defs = self::scenes();
        $def = isset($defs[$scene]) ? $defs[$scene] : array('name' => $scene, 'to' => 'admin');
        $toAdmin = !isset($def['to']) || $def['to'] === 'admin';
        // 强制定向（后台批量发送用）：即使场景是 admin 类型也定向发指定用户
        if (!empty($opt['force_touid'])) $toAdmin = false;

        $type  = 0;  // 消息类别：管理员通知/定向私信均归 0（靠 touid 精准控制可见性）
        $touid = 0;  // 0=全体广播；>0=仅该 zid 用户可见

        // order 场景特殊：站内信发给下单用户本人（不是管理员）
        if ($scene === 'order' && empty($opt['force_touid'])) {
            $orderUid = 0;
            foreach (array('zid', 'uid', 'touid') as $k) {
                if (isset($vars[$k]) && intval($vars[$k]) > 1) { $orderUid = intval($vars[$k]); break; }
            }
            if ($orderUid <= 1) return array('code' => -4, 'msg' => '游客订单无站内账户，跳过站内信');
            $touid = $orderUid;
        } elseif ($toAdmin) {
            // 管理员场景：定向发给主站管理员本人，杜绝新订单/工单/告警等敏感信息广播给全体用户
            // 管理员 zid 由 admin_user 动态查 pre_site，查不到回退 zid=1
            $adminZid = 0;
            $adminUser = isset($conf['admin_user']) ? $conf['admin_user'] : '';
            if ($adminUser !== '' && isset($DB)) {
                $adminZid = intval($DB->getColumn("SELECT zid FROM pre_site WHERE user=:u LIMIT 1", array(':u' => $adminUser)));
            }
            $touid = $adminZid > 0 ? $adminZid : 1;
        } else {
            // 用户侧场景必须能定位到具体用户，uid 即 pre_site.zid
            $uid = !empty($opt['force_touid']) ? intval($opt['force_touid']) : 0;
            if ($uid <= 0) {
                foreach (array('zid', 'uid', 'touid') as $k) {
                    if (isset($vars[$k]) && intval($vars[$k]) > 0) { $uid = intval($vars[$k]); break; }
                }
            }
            if ($uid <= 0) return array('code' => -3, 'msg' => '缺少目标用户ID，用户侧站内信已跳过');
            $touid = $uid;
        }

        $title = isset($vars['title']) ? $vars['title'] : $def['name'];
        $content = isset($vars['content']) ? $vars['content'] : '';

        // 优先使用站内信模板表（pre_msg_template）的场景模板，渲染后再写入
        $tpl = null;
        try {
            if (isset($DB)) {
                $tpl = $DB->getRow("SELECT title,content FROM pre_msg_template WHERE scene=:s AND status=1 LIMIT 1", array(':s' => $scene));
            }
        } catch (\Throwable $e) { $tpl = null; }
        if ($tpl) {
            $render = function ($str) use ($vars) {
                $str = str_replace('{sitename}', isset($GLOBALS['conf']['sitename']) ? $GLOBALS['conf']['sitename'] : '系统', $str);
                foreach ($vars as $k => $v) {
                    if (is_array($v)) $v = implode(',', $v);
                    $str = str_replace('{' . $k . '}', (string)$v, $str);
                }
                return $str;
            };
            if (empty($vars['title'])) $title = $render($tpl['title']);
            if (empty($vars['content'])) $content = $render($tpl['content']);
        }

        if ($content === '' && !empty($vars)) {
            $parts = array();
            // 敏感字段永不写进内容（定向消息也避免明文留卡密/验证码）
            $skip = array('title', 'content', 'phone', 'email', 'code', 'card', 'cardno', '卡密', 'pwd', 'password');
            foreach ($vars as $k => $v) {
                if (in_array($k, $skip, true)) continue;
                if (is_array($v)) $v = implode(',', $v);
                $parts[] = $k . '：' . (string)$v;
            }
            $content = implode('<br/>', $parts);
        }
        if ($content === '') $content = $def['name'];
        $content = mb_substr($content, 0, 2000, 'utf-8');
        try {
            $row = array(
                'type'    => $type,
                'touid'   => $touid,
                'title'   => mb_substr($title, 0, 100, 'utf-8'),
                'content' => $content,
                'color'   => '',
                'addtime' => isset($date) ? $date : date('Y-m-d H:i:s'),
                'count'   => 0,
                'active'  => 1,
            );
            // 兼容尚无 touid 字段的旧库：降级写入（忽略该列）
            try {
                $DB->insert('message', $row);
            } catch (\Throwable $e2) {
                unset($row['touid']);
                $DB->insert('message', $row);
            }
            return array('code' => 0, 'msg' => $touid > 0 ? '站内信已发送给用户' : '站内信已发布');
        } catch (\Throwable $e) {
            return array('code' => -1, 'msg' => '站内信写入失败：' . mb_substr($e->getMessage(), 0, 100, 'utf-8'));
        }
    }

        // 供测试页用：某场景当前各通道状态
    public static function sceneStatus($scene)
    {
        return array(
            'sms'  => self::channelEnabled($scene, 'sms') ? 1 : 0,
            'mail' => self::channelEnabled($scene, 'mail') ? 1 : 0,
            'msg'  => self::channelEnabled($scene, 'msg') ? 1 : 0,
        );
    }
}
