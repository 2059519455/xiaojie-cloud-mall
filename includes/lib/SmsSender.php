<?php
// 小杰云商城 · 短信统一发送门面（SmsSender）

namespace lib;

use Exception;

class SmsSender
{
        // 内置兜底文案：24 个通用模板 + 5 个系统告警类（告警类不入库，仅代码兜底）
    public static function defaultTemplates()
    {
        return array(
            'code'                                 => array('title' => '验证码', 'content' => '您的验证码为{code}。尊敬的客户，以上验证码5分钟内有效，请注意保密，切勿告知他人。'),
            'client_change_password'               => array('title' => '客户更改密码', 'content' => '您的密码被改为：{client_password}，请注意账户安全！'),
            'order_create'                         => array('title' => '订单创建(客户)', 'content' => '您已下单，订单：{order_id}（订单号），请及时支付！'),
            'admin_new_order'                      => array('title' => '新订单提醒(管理员)', 'content' => '【{sitename}】新订单提醒：订单号{order_id}，商品{product_name}，数量{num}，金额{money}元，下单账号{account}，支付方式{paytype}，状态{status}。请登录后台及时处理。'),
            'order_overdue'                        => array('title' => '订单未付款通知', 'content' => '您的订单：{order_id}（订单号）尚未支付，金额{order_amount}，请及时支付！'),
            'order_recharge'                       => array('title' => '充值成功通知', 'content' => '充值成功，本次充值金额为：{order_amount}元！'),
            'submit_ticket'                        => array('title' => '提交工单', 'content' => '您好，我们已经收到您提交的工单：{subject}。团队将火速处理您的问题，请耐心等待！'),
            'ticket_reply'                         => array('title' => '工单回复', 'content' => '您提交的工单{subject}有新的回复，请注意查收！'),
            'send_code'                            => array('title' => '发送验证码', 'content' => '您的验证码{code}，该验证码5分钟内有效,请勿泄漏于他人。'),
            'login_sms_remind'                     => array('title' => '登录短信提醒', 'content' => '您好，您的账号在{time}时间登录。如您未曾尝试登录，请立即更改登录密码，以防账号被盗。'),
            'order_refund'                         => array('title' => '订单退款', 'content' => '您好，您的订单{order_id}，金额{order_total_fee}已退款，请及时关注！'),
            'registration_success'                 => array('title' => '注册成功', 'content' => '您已成功注册账号，感谢您的使用。请完善账号个人信息并妥善保管，切勿向他人透漏登录密码！'),
            'realname_pass_remind'                 => array('title' => '实名认证通过提醒（用户）', 'content' => '{username}，您提交的实名认证审核已通过！您可以登录平台查看审核结果。'),
            'binding_remind'                       => array('title' => '账号绑定提示（用户）', 'content' => '尊敬的{username}，您好，您的账号已成功绑定，如非您本人操作，请立即更改登录密码，以防账号被盗。'),
            // 系统告警类：无对应通用模板，保留内置兜底，避免变量错乱
            'order_fail'  => array('title' => '对接失败提醒', 'content' => '【{sitename}】商品{goodsname}对接失败，金额{money}元，请登录后台查看。'),
            'payalert'    => array('title' => '支付告警', 'content' => '【{sitename}】支付告警：通道{channel}异常（{reason}），请及时处理。'),
            'payrecover'  => array('title' => '支付恢复', 'content' => '【{sitename}】支付通道{channel}已恢复正常。'),
            'system'      => array('title' => '系统通知', 'content' => '【{sitename}】系统通知：{content}'),
            'test'        => array('title' => '测试短信', 'content' => '【{sitename}】这是一条测试短信，收到即表示短信通道配置成功。时间：{time}'),
            // 新增模板
            'invite_reward'   => array('title' => '邀请奖励', 'content' => '【{sitename}】恭喜！您邀请的好友已完成注册，奖励已发放到您的账户，请注意查收。'),
            'login_alert'     => array('title' => '异常登录提醒', 'content' => '【{sitename}】安全提醒：您的账号于{time}在异地或新设备登录（IP：{ip}）。如非本人操作，请立即修改密码。'),
            'daily_report'    => array('title' => '运营日报', 'content' => '【{sitename}】运营日报（{date}）：今日新增订单{order_count}笔，销售额{money}元，新增用户{user_count}人。'),
            // 供货商场景
            'sup_register'       => array('title' => '供货商注册成功', 'content' => '【{sitename}】供货商{supplier}注册成功，您的入驻申请已提交，请等待审核。'),
            'sup_login'          => array('title' => '供货商登录提醒', 'content' => '【{sitename}】安全提醒：供货商账号{supplier}于{time}登录（IP：{ip}）。如非本人操作请立即修改密码。'),
            'sup_bond'           => array('title' => '供货商保证金变动', 'content' => '【{sitename}】供货商{supplier}保证金变动：{content}，当前保证金{bond}元。'),
            'sup_tixian'         => array('title' => '供货商提现审核结果', 'content' => '【{sitename}】供货商{supplier}提现申请{money}元处理结果：{status}。'),
            'sup_goods_audit'    => array('title' => '供货商商品审核结果', 'content' => '【{sitename}】您的商品「{goodsname}」审核{status}，请登录供货商中心查看。'),
            'sup_order'          => array('title' => '供货商新订单', 'content' => '【{sitename}】供货商{supplier}有新订单：{order_id}，商品{product_name}，金额{money}元。'),
            'sup_recharge'       => array('title' => '供货商充值到账', 'content' => '【{sitename}】供货商{supplier}充值{money}元已到账，当前余额{balance}元。'),
            'sup_withdraw_apply' => array('title' => '供货商提现申请', 'content' => '【{sitename}】供货商{supplier}提交提现申请{money}元，请登录后台及时处理。'),
            'sup_stock_warn'     => array('title' => '供货商库存预警', 'content' => '【{sitename}】供货商{supplier}库存预警：{goodsname}，请及时登录供货商中心补货。'),
        );
    }

        // 模板标识分组：admin=管理后台 / user=用户中心 / supplier=供货商
    // 用于后台短信模板管理的三分类筛选。
    public static function templateGroup($key)
    {
        $adminKeys = array('admin_new_order','order_fail','payalert','payrecover','system','daily_report','stock_alert','sup_withdraw_apply','test');
        if (in_array($key, $adminKeys, true)) return 'admin';
        if (strpos($key, 'sup_') === 0) return 'supplier';
        return 'user';
    }

        // 按分组取内置模板（标识 => 定义）
    public static function templatesByGroup($group)
    {
        $out = array();
        foreach (self::defaultTemplates() as $k => $d) {
            if (self::templateGroup($k) === $group) $out[$k] = $d;
        }
        return $out;
    }

        // 业务场景 -> 通用模板标识（仅列语义可自然对应者，其余走同名兜底）
    public static function sceneTemplateMap()
    {
        return array(
            'register'        => 'registration_success',
            'login'           => 'login_sms_remind',
            'findpass'        => 'code',
            'changebind'      => 'binding_remind',
            'reset'           => 'client_change_password',
            'verifycode'      => 'code',
            'query'           => 'send_code',
            'workorder'       => 'submit_ticket',
            'workorder_reply' => 'ticket_reply',
            'order'           => 'order_create',
            'order_admin'     => 'admin_new_order',
            'faka'            => 'order_create',
            // 已有通用模板
            'recharge'        => 'order_recharge',
            'refund'          => 'order_refund',
            'realname'        => 'realname_pass_remind',
            'order_overdue'   => 'order_overdue',
            'workorder_close' => 'ticket_reply',
            'balance_change'  => 'system',
            'register_success' => 'system',
            'password_change' => 'client_change_password',
            'stock_alert'     => 'system',
            // 以下三个用上面新增的专属模板（同名兜底，无需映射）
            // invite_reward / login_alert / daily_report
        );
    }

        // 验证码类场景：vars 含 code 时一律用统一验证码模板，避免误用通知模板
    private static function codeScenes()
    {
        return array('register', 'login', 'findpass', 'changebind', 'reset', 'verifycode', 'query');
    }

        // 新模板变量名 -> 业务层已有变量名（兼容旧调用方）
    private static function varAlias()
    {
        return array(
            'system_website_name'          => 'sitename',
            'order_id'                     => 'orderid',
            'order_amount'                 => 'money',
            'order_total_fee'              => 'money',
            'total'                        => 'money',
            'product_name'                 => 'goodsname',
            'product_price'                => 'money',
            'order_create_time'            => 'time',
            'subject'                      => 'title',
            'client_password'              => 'password',
            'invoiceid'                    => 'orderid',
            'product_binlly_cycle'         => 'paytype',
            'order_count'                  => 'ordercount',
            'user_count'                   => 'usercount',
        );
    }

        // 场景是否开启短信
    public static function sceneEnabled($scene)
    {
        global $conf;
        // 未显式配置 sms_enable 时视为开启，避免全新安装/配置缺失导致短信全部失效
        if (array_key_exists('sms_enable', $conf) && empty($conf['sms_enable'])) return false;
        // 统一通知中心的新开关优先，兼容旧版 sms_scene_* 开关
        $newKey = 'notify_' . $scene . '_sms';
        if (array_key_exists($newKey, $conf)) return !empty($conf[$newKey]);
        $key = 'sms_scene_' . $scene;
        // 未显式配置的场景，默认开启（告警/验证码类）
        if (!array_key_exists($key, $conf)) return true;
        return !empty($conf[$key]);
    }

        // 取模板（数据库优先，兜底内置）
    public static function getTemplate($scene, $vars = array())
    {
        global $DB;
        $map = self::sceneTemplateMap();
        $target = isset($map[$scene]) ? $map[$scene] : $scene;

        // 验证码场景传了 code：统一改用验证码模板，保证验证码文案正确
        if (isset($vars['code']) && $vars['code'] !== '' && in_array($scene, self::codeScenes(), true)) {
            $target = 'code';
        }

        $tpl = array();
        try {
            $row = $DB->getRow("SELECT * FROM pre_sms_template WHERE scene=:s AND status=1 LIMIT 1", array(':s' => $target));
            if ($row) $tpl = $row;
        } catch (\Throwable $e) {
        }
        $def = self::defaultTemplates();
        $fallback = isset($def[$target]) ? $def[$target] : (isset($def[$scene]) ? $def[$scene] : array());
        return array(
            'title'       => !empty($tpl['title']) ? $tpl['title'] : (isset($fallback['title']) ? $fallback['title'] : '通知'),
            'content'     => !empty($tpl['content']) ? $tpl['content'] : (isset($fallback['content']) ? $fallback['content'] : '{content}'),
            'template_id' => isset($tpl['template_id']) ? $tpl['template_id'] : '',
            'scene'       => isset($tpl['scene']) ? $tpl['scene'] : $target,
        );
    }

        // 渲染模板变量（含别名兼容；未提供的占位符清空，避免原文案带花括号）
    public static function render($content, $vars)
    {
        global $conf;
        $vars = is_array($vars) ? $vars : array();
        if (!isset($vars['sitename'])) $vars['sitename'] = isset($conf['sitename']) ? $conf['sitename'] : '商城';
        if (!isset($vars['time'])) $vars['time'] = date('Y-m-d H:i:s');
        foreach (self::varAlias() as $to => $from) {
            if (!isset($vars[$to]) && isset($vars[$from])) $vars[$to] = $vars[$from];
        }
        foreach ($vars as $k => $v) {
            if (is_array($v)) $v = implode(',', $v);
            $content = str_replace('{' . $k . '}', (string)$v, $content);
        }
        // 仍未替换的变量（如 {product_binlly_cycle} 等业务未提供）清空，避免发送原始占位符
        $content = preg_replace('/\{[a-zA-Z0-9_]+\}/', '', $content);
        return $content;
    }

        // 选择启用的通道（按权重）
    public static function pickChannel()
    {
        global $DB;
        try {
            $rows = $DB->getAll("SELECT * FROM pre_sms_channel WHERE enabled=1 ORDER BY weight DESC, id ASC");
        } catch (\Throwable $e) {
            return false;
        }
        if (empty($rows)) return false;
        if (!class_exists('\\lib\\SmsPlugin', false)) require_once __DIR__ . '/SmsPlugin.php';
        $rows = array_values(array_filter($rows, function ($r) {
            return \lib\SmsPlugin::exists($r['plugin']);
        }));
        if (empty($rows)) return false;
        $total = 0;
        foreach ($rows as $r) $total += max(1, intval($r['weight']));
        $rand = mt_rand(1, $total);
        $cur = 0;
        foreach ($rows as $r) {
            $cur += max(1, intval($r['weight']));
            if ($rand <= $cur) return $r;
        }
        return $rows[0];
    }

        // 发送短信（核心入口）
    public static function send($scene, $phone, $vars = array(), $opt = array())
    {
        global $DB, $conf;
        if (empty(trim((string)$phone))) return array('code' => -1, 'msg' => '手机号为空');
        // 统一通知中心总开关：关闭后所有短信场景都不发（force=1 测试除外）
        if (empty($opt['force']) && array_key_exists('notify_enable', $conf) && empty($conf['notify_enable'])) {
            return array('code' => -2, 'msg' => '统一通知中心已关闭');
        }
        if (empty($opt['force']) && !self::sceneEnabled($scene)) {
            return array('code' => -2, 'msg' => '场景未开启短信');
        }

        $channel = !empty($opt['channel']) ? $opt['channel'] : self::pickChannel();
        if (!$channel) return array('code' => -1, 'msg' => '没有启用的短信通道');

        if (!class_exists('\\lib\\SmsPlugin', false)) require_once __DIR__ . '/SmsPlugin.php';

        $tpl = self::getTemplate($scene, $vars);
        // 自定义内容（管理员批量/手动群发）：直接用自定义文本，不走模板
        $content = !empty($opt['custom_content']) ? (string)$opt['custom_content'] : self::render($tpl['content'], $vars);

        $config = array();
        if (!empty($channel['config'])) {
            $decoded = json_decode($channel['config'], true);
            if (is_array($decoded)) $config = $decoded;
        }

        // 模板ID优先用本地模板表；未配置时回退读通道配置里按场景的模板ID
        $templateId = !empty($tpl['template_id']) ? $tpl['template_id'] : '';
        if ($templateId === '' && !empty($config['templates']) && is_array($config['templates'])) {
            $sceneTpl = isset($config['templates'][$scene]) ? $config['templates'][$scene] : '';
            if ($sceneTpl !== '') $templateId = $sceneTpl;
        }
        $ctx = array(
            'scene'       => $scene,
            'template_id' => $templateId,
            'title'       => $tpl['title'],
            'vars'        => $vars,
            'content'     => $content,
        );

        $res = \lib\SmsPlugin::send($channel['plugin'], $config, $phone, $content, $ctx);
        // code=0 才是成功；不能用 empty(0)（会把成功误判为失败）
        $ok = (isset($res['code']) && intval($res['code']) === 0) ? 1 : 0;

        // 写日志
        try {
            $DB->insert('sms_log', array(
                'phone'      => $phone,
                'scene'      => $scene,
                'plugin'     => $channel['plugin'],
                'channel_id' => intval($channel['id']),
                'template'   => $tpl['template_id'] ?: $tpl['title'],
                'params'     => json_encode($vars, JSON_UNESCAPED_UNICODE),
                'content'    => $content,
                'result'     => $ok,
                'err'        => mb_substr(isset($res['msg']) ? $res['msg'] : '', 0, 480, 'utf-8'),
                'ip'         => isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '',
                'addtime'    => date('Y-m-d H:i:s'),
            ));
        } catch (\Throwable $e) {
        }

        return $res;
    }

        // 给管理员发送短信（取 sms_receiver 配置）
    public static function sendToAdmin($scene, $vars = array(), $opt = array())
    {
        global $conf;
        $receiver = trim(isset($conf['sms_receiver']) ? $conf['sms_receiver'] : '');
        if ($receiver === '') return array('code' => -3, 'msg' => '未配置管理员短信接收号码');
        return self::send($scene, $receiver, $vars, $opt);
    }

        // 发送验证码（预留，供注册/登录/找回密码接入）
    public static function sendCode($phone, $code, $minutes = 5)
    {
        return self::send('verifycode', $phone, array('code' => $code, 'minutes' => $minutes));
    }

        // 测试短信（忽略场景开关）
    public static function test($phone)
    {
        return self::send('test', $phone, array(), array('force' => 1));
    }
}
