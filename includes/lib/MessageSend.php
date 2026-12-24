<?php
namespace lib;

class MessageSend {

        // 尝试发送短信通知
    static private function trySms($scene, $vars, $phone = '')
    {
        try {
            $file = defined('ROOT') ? ROOT . 'includes/lib/SmsSender.php' : dirname(__DIR__) . '/lib/SmsSender.php';
            if (!class_exists('\\lib\\SmsSender', false) && file_exists($file)) require_once $file;
            if (!class_exists('\\lib\\SmsSender', false)) return;
            if ($phone !== '' && preg_match('/^1[3-9]\d{9}$/', $phone)) {
                \lib\SmsSender::send($scene, $phone, $vars);
            } else {
                \lib\SmsSender::sendToAdmin($scene, $vars);
            }
        } catch (\Throwable $e) {
        } catch (\Exception $e) {
        }
    }

        // 尝试发送站内信通知（统一通知中心的 msg 通道）。
    // 与短信/邮件/微信相互独立，任何异常都被吞掉，绝不影响主流程。
    static private function tryMsg($scene, $vars)
    {
        try {
            $file = defined('ROOT') ? ROOT . 'includes/lib/NotifyCenter.php' : dirname(__DIR__) . '/lib/NotifyCenter.php';
            if (!class_exists('\\lib\\NotifyCenter', false) && file_exists($file)) require_once $file;
            if (!class_exists('\\lib\\NotifyCenter', false)) return;
            \lib\NotifyCenter::send($scene, $vars, array('channels' => array('msg')));
        } catch (\Throwable $e) {
        } catch (\Exception $e) {
        }
    }

        // 微信通道是否开启：与邮件解耦，不再互斥
    // 新开关 message_wechat 优先；未配置时兼容旧行为 message_type==1。
    static private function wechatEnabled()
    {
        global $conf;
        if (array_key_exists('message_wechat', $conf)) return !empty($conf['message_wechat']);
        return isset($conf['message_type']) && $conf['message_type'] == 1;
    }

        // 尝试发送微信通知，异常吞掉不影响主流程。
    static private function tryWechat($sub, $msg)
    {
        if (!self::wechatEnabled()) return;
        try {
            if (function_exists('send_wechat')) send_wechat($sub, $msg);
        } catch (\Throwable $e) {
        } catch (\Exception $e) {
        }
    }

        // 新工单提醒
    static public function workorder_new($id, $username, $uid, $type, $content) {
        global $date, $conf;
        if (($conf['message_workorder'] ?? 0) == 0) return;

        $title = mb_substr($content, 0, 16, 'utf-8');

        // 微信与邮件解耦：两者独立开关，可同时开启
        $sub = '工单提醒：用户' . $username . '提交' . $type . '类型工单';
        $msg = '**' . $username . '** （UID:' . $uid . '）于 ' . $date . ' 提交工单，请及时进入网站后台工单列表处理。' .
            "\n" . '**工单编号：** ' . $id . "\n" . '**问题类型：** ' . $type . "\n" .
            '**工单标题：** ' . $title . "\n" . '**工单内容：** ' . $content . "\n" .
            '**来源网站：** ' . (isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '') . "\n" . '**发送时间：** ' . $date;
        self::tryWechat($sub, $msg);
        // 邮件通知：使用模板系统（始终尝试，由 MailSystem 内部 notify_workorder_mail 开关控制）
        $mail_name = $conf['mail_recv'] ? $conf['mail_recv'] : $conf['mail_name'];
        \lib\MailSystem::send($mail_name, 'workorder', [
            'username'     => $username,
            'workorder_id' => $id,
            'workorder_type' => $type,
            'content'      => $content,
            'title'        => $title,
            'uid'          => $uid,
            'date'         => $date,
        ], 0);
        // 短信通知（独立渠道，与邮件/微信并行）
        self::trySms('workorder', array('username' => $username, 'id' => $id, 'type' => $type, 'uid' => $uid, 'title' => $title));
        self::tryMsg('workorder', array('title' => $title, 'content' => $content, 'username' => $username, 'uid' => $uid, 'type' => $type, 'id' => $id));
    }

        // 回复工单提醒
    static public function workorder_reply($id, $username, $uid, $type, $content) {
        global $date, $conf;
        if (($conf['message_workorder'] ?? 0) == 0) return;

        // 微信与邮件解耦
        $sub = '工单提醒：用户' . $username . '回复了编号为' . $id . '的工单';
        $msg = '**' . $username . '** （UID:' . $uid . '）于 ' . $date . ' 回复了编号为' . $id . '工单，请及时进入网站后台工单列表处理。' .
            "\n" . '**工单编号：** ' . $id . "\n" . '**问题类型：** ' . $type . "\n" .
            '**回复内容：** ' . $content . "\n" .
            '**来源网站：** ' . (isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '') . "\n" . '**发送时间：** ' . $date;
        self::tryWechat($sub, $msg);
        $mail_name = $conf['mail_recv'] ? $conf['mail_recv'] : $conf['mail_name'];
        \lib\MailSystem::send($mail_name, 'workorder_reply', [
            'username'     => $username,
            'workorder_id' => $id,
            'workorder_type' => $type,
            'content'      => $content,
            'uid'          => $uid,
            'date'         => $date,
        ], 0);
        // 短信通知（独立渠道，与邮件/微信并行）
        self::trySms('workorder_reply', array('username' => $username, 'id' => $id, 'type' => $type, 'uid' => $uid, 'content' => mb_substr($content,0,40,'utf-8')));
        self::tryMsg('workorder_reply', array('title' => '工单回复提醒', 'content' => $content, 'username' => $username, 'uid' => $uid, 'type' => $type, 'id' => $id));
    }

        // 商品下单提醒
    static public function orderbuy($name, $inputname, $inputnames, $array, $money, $num, $paytype, $status, $orderid = '', $kami = '', $goodsdesc = '', $user_email = '', $order_zid = 0) {
        global $date, $conf, $DB;
        if (($conf['message_buy'] ?? 0) == 0) return;
        if ($conf['message_buy'] == 2 && $money <= 0) return;

        $input = $inputname ? $inputname : '下单账号';
        $inputs = explode('|', $inputnames);
        $inputsdata = '  ' . $input . '：' . $array[0];
        $i = 1;
        foreach ($inputs as $input) {
            if (!$input) continue;
            if (strpos($input, '{') !== false && strpos($input, '}') !== false) {
                $input = substr($input, 0, strpos($input, '{'));
            }
            if (strpos($input, '[') !== false && strpos($input, ']') !== false) {
                $input = substr($input, 0, strpos($input, '['));
            }
            $inputsdata .= "\n  " . $input . '：' . $array[$i];
            $i++;
        }
        $namelite = $name;
        if (mb_strlen($namelite, 'utf-8') > 16) $namelite = mb_substr($namelite, 0, 16, 'utf-8') . '...';
        $status_arr = ['待处理', '已完成', '正在处理', '异常', '已退单'];
        $statusname = $status_arr[$status];

        // 推断用户邮箱
        if (empty($user_email)) {
            if (strpos($array[0], '@') !== false) {
                $user_email = $array[0];
            } elseif (is_numeric($array[0]) && strlen($array[0]) <= 10) {
                $user_email = $array[0] . '@qq.com';
            } else {
                $user_email = $array[0];
            }
        }

        // 微信与邮件解耦
        $sub = '新订单提醒：' . $num . '份' . $namelite;
        $msg = '**商品名称：** ' . $name . "\n" . '**下单信息↓** ' . "\n" . $inputsdata . "\n" .
            '**订单金额：** ' . $money . " 元\n" . '**支付方式：** ' . $paytype . "\n" .
            '**下单份数：** ' . $num . "\n" . '**订单状态：** ' . $statusname . "\n" .
            '**用户邮箱：** ' . $user_email . "\n" .
            '**来源网站：** ' . (isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '') . "\n" . '**发送时间：** ' . $date;
        self::tryWechat($sub, $msg);
        $mail_name = $conf['mail_recv'] ? $conf['mail_recv'] : $conf['mail_name'];
        \lib\MailSystem::send($mail_name, 'order', [
            'orderid'      => $orderid,
            'goodsname'    => $name,
            'goods_name'   => $name,
            'goods_name_short' => $namelite,
            'goodsdesc'    => $goodsdesc ?: '暂无简介',
            'input_data'   => $inputsdata,
            'money'        => $money,
            'pay_type'     => $paytype,
            'num'          => $num,
            'status'       => $statusname,
            'date'         => $date,
            'kami'         => $kami,
            'kami_section' => $kami,
            'email'        => $user_email,
            'admin_notice' => '【管理员通知】此订单由用户 ' . $user_email . ' 下单，请及时处理。',
        ], 0);

        // 邮件通知下单用户本人：复用 faka（卡密发货通知）模板，用户视角的订单/发货通知。
        // 收件邮箱优先取已登录用户的绑定邮箱（shua_site.email），游客/未绑定回退到下单输入邮箱。
        $orderZid = intval($order_zid);
        $userMail = '';
        if ($orderZid > 1 && isset($DB)) {
            try { $userMail = trim((string)$DB->getColumn("SELECT email FROM pre_site WHERE zid=:z LIMIT 1", array(':z' => $orderZid))); } catch (\Throwable $e) { $userMail = ''; }
        }
        if ($userMail === '' || !filter_var($userMail, FILTER_VALIDATE_EMAIL)) $userMail = $user_email;
        // 去重：若 processOrder/do_goods 主流程已直发过该订单的卡密邮件，跳过，避免同一订单发两封
        if ($userMail !== '' && filter_var($userMail, FILTER_VALIDATE_EMAIL) && empty($GLOBALS['faka_notified_'.$orderid])) {
            try {
                \lib\MailSystem::send($userMail, 'faka', [
                    'orderid'   => $orderid,
                    'goodsname' => $name,
                    'goods_name' => $name,
                    'goods_name_short' => $namelite,
                    'goodsdesc' => $goodsdesc ?: '暂无简介',
                    'alert'      => $goodsdesc ?: '暂无简介',
                    'input_data' => $inputsdata,
                    'username'  => $userMail,
                    'money'     => $money,
                    'pay_type'  => $paytype,
                    'num'       => $num,
                    'status'    => $statusname,
                    'date'      => $date,
                    'kami'      => $kami,
                    'email'     => $userMail,
                ], $orderZid);
            } catch (\Throwable $e) {}
        }
        // 短信通知（独立渠道，与邮件/微信并行）：管理员 + 下单用户各发一条，各用对应视角模板
        $smsVars = array('orderid' => $orderid, 'goodsname' => $name, 'num' => $num, 'money' => $money,
            'account' => $array[0], 'paytype' => $paytype, 'status' => $statusname, 'sitename' => isset($conf['sitename']) ? $conf['sitename'] : '');
        // 1) 管理员：管理员视角的新订单提醒（含商品/金额/账号/状态），发到 sms_receiver
        self::trySms('order_admin', $smsVars);
        // 2) 下单用户：客户视角的下单成功提醒（order_create 模板），按其绑定手机号发送；游客/无手机号跳过
        $userPhone = '';
        $orderZid = intval($order_zid);
        if ($orderZid > 1 && isset($DB)) {
            try { $userPhone = trim((string)$DB->getColumn("SELECT phone FROM pre_site WHERE zid=:z LIMIT 1", array(':z' => $orderZid))); } catch (\Throwable $e) { $userPhone = ''; }
        }
        if ($userPhone !== '') self::trySms('order', $smsVars, $userPhone);
        // 站内信定向给下单用户本人（zid），不是管理员；游客订单由 NotifyCenter 跳过站内信
        self::tryMsg('order', array('title' => '新订单：' . $namelite, 'content' => '商品：' . $name . '，数量：' . $num . '，金额：' . $money . '元，状态：' . $statusname, 'goodsname' => $name, 'num' => $num, 'money' => $money, 'zid' => $orderZid));
    }

        // 对接失败提醒
    static public function orderbuy_fail($name, $inputname, $inputnames, $array, $money, $num, $paytype, $status, $param, $result, $orderid = '') {
        global $date, $conf;
        if (($conf['message_duijie'] ?? 0) == 0) return;

        $input = $inputname ? $inputname : '下单账号';
        $inputs = explode('|', $inputnames);
        $inputsdata = '  ' . $input . '：' . $array[0];
        $i = 1;
        foreach ($inputs as $input) {
            if (!$input) continue;
            if (strpos($input, '{') !== false && strpos($input, '}') !== false) {
                $input = substr($input, 0, strpos($input, '{'));
            }
            if (strpos($input, '[') !== false && strpos($input, ']') !== false) {
                $input = substr($input, 0, strpos($input, '['));
            }
            $inputsdata .= "\n  " . $input . '：' . $array[$i];
            $i++;
        }
        $namelite = $name;
        if (mb_strlen($namelite, 'utf-8') > 10) $namelite = mb_substr($namelite, 0, 10, 'utf-8') . '...';
        $status_arr = ['待处理', '已完成', '正在处理', '异常', '已退单'];
        $statusname = $status_arr[$status];

        // 微信与邮件解耦
        $sub = $namelite . ' 对接失败提醒';
        $msg = '**商品名称：** ' . $name . "\n" . '**下单信息↓** ' . "\n" . $inputsdata . "\n" .
            '**订单金额：** ' . $money . " 元\n" . '**支付方式：** ' . $paytype . "\n" .
            '**订单状态：** ' . $statusname . "\n" . '**对接提交参数：** ' . $param . "\n" .
            '**对接返回结果：** ' . htmlspecialchars($result) . "\n" .
            '**来源网站：** ' . (isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '') . "\n" . '**发送时间：** ' . $date;
        self::tryWechat($sub, $msg);
        $mail_name = $conf['mail_recv'] ? $conf['mail_recv'] : $conf['mail_name'];
        \lib\MailSystem::send($mail_name, 'order_fail', [
            'goodsname'    => $name,
            'goods_name'   => $name,
            'goods_name_short' => $namelite,
            'orderid'      => $orderid,
            'input_data'   => $inputsdata,
            'money'        => $money,
            'pay_type'     => $paytype,
            'num'          => $num,
            'status'       => $statusname,
            'param'        => $param,
            'result'       => $result,
            'date'         => $date,
        ], 0);
        // 短信通知（独立渠道，与邮件/微信并行）
        self::trySms('order_fail', array('goodsname' => $name, 'money' => $money, 'num' => $num, 'pay_type' => $paytype, 'status' => $statusname));
        self::tryMsg('order_fail', array('title' => '对接失败：' . $namelite, 'content' => '商品：' . $name . '，金额：' . $money . '元，返回：' . mb_substr((string)$result, 0, 200, 'utf-8'), 'goodsname' => $name, 'money' => $money));
    }

        // 发卡商品订单通知（用户侧）
    static public function faka_notice($to, $orderid, $tools, $kms, $config = []) {
        global $conf;
        if (empty($to) || !filter_var($to, FILTER_VALIDATE_EMAIL)) return;

        $km_list = implode("\n", $kms);
        \lib\MailSystem::send($to, 'faka', [
            'email'      => $to,
            'orderid'    => $orderid,
            'goodsname'  => $tools['name'],
            'kami'       => $km_list,
            'km_list'    => $km_list,
            'alert'      => (!empty($tools['desc']) ? $tools['desc'] : (!empty($tools['alert']) ? $tools['alert'] : '暂无简介')),
            'money'      => (!empty($tools['money']) ? $tools['money'] : '0.00'),
            'date'       => date('Y-m-d H:i:s'),
            'sitename'   => $conf['sitename'],
        ], 0);
        // 短信通知（用户侧发卡提醒，独立渠道）
        self::trySms('faka', array('orderid' => $orderid, 'goodsname' => isset($tools['name']) ? $tools['name'] : '', 'email' => $to));
    }
}
