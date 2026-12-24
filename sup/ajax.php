<?php
// 供货商认证接口（全新重写）
require __DIR__ . '/bootstrap.php';

use sup\Auth;
use sup\Security;
use sup\Validate;
use sup\Render;
use sup\Audit;

$act = isset($_GET['act']) ? daddslashes($_GET['act']) : null;
@header('Content-Type: application/json; charset=UTF-8');
if (!checkRefererHost()) exit('{"code":403}');

$bruteOn = Security::enabled();

// 供货商是否已登录，未登录统一 JSON 报错（定义在 switch 外，避免跳转 case 时未定义）
function _supNeedLogin()
{
    if (!Auth::isLogin()) Render::json(-1, '请先登录');
    return Auth::sid();
}

// 校验 AJAX 请求来源 + CSRF
function _supCsrfOk($token)
{
    $xhr = isset($_SERVER['HTTP_X_REQUESTED_WITH']) ? $_SERVER['HTTP_X_REQUESTED_WITH'] : '';
    return checkRefererHost() && $xhr === 'XMLHttpRequest'
        && !empty($_SESSION['csrf_token']) && hash_equals((string)$_SESSION['csrf_token'], (string)$token);
}

switch ($act) {
case 'login':
    $user = daddslashes($_POST['user']);
    $pass = daddslashes($_POST['pass']);
    if (!$user || !$pass) Render::json(-1, '用户名或密码不能为空');

    if ($bruteOn) {
        $lock = Security::allow('sup_login', $clientip);
        if (!$lock['allow']) Render::json(-1, $lock['msg']);
    }
    \lib\CaptchaVerify::check('suplogin', $conf, $cookiesid, $clientip);
    // 供货商登录场景关闭（走图形验证码）时校验 code
    $loginCode = isset($_POST['code']) ? $_POST['code'] : '';
    if (!\lib\CaptchaVerify::needed('suplogin', $conf) && (!$loginCode || !isset($_SESSION['vc_code']) || strtolower($loginCode) != $_SESSION['vc_code'])) {
        unset($_SESSION['vc_code']);
        Render::json(-1, '验证码错误！');
    }

    $row = $DB->getRow('SELECT sid,user,pwd,status FROM pre_supplier WHERE user=:user LIMIT 1', array(':user' => $user));
    if ($row && Auth::verifyPassword($pass, $row['pwd'])) {
        if ($row['status'] == 0) { if ($bruteOn) Security::clear('sup_login', $clientip); Render::json(-1, '当前账号已被封禁！'); }
        if ($bruteOn) Security::clear('sup_login', $clientip);
        Auth::setLoginCookie($row, $password_hash);
        $DB->exec('UPDATE pre_supplier SET lasttime=NOW() WHERE sid=:sid', array(':sid' => $row['sid']));
        Audit::log($row['sid'], 'login', '账号密码登录', $clientip);
        log_result('供货商登录', 'User:' . $user . ' IP:' . $clientip, null, 1);
        // 供货商登录安全提醒（静默）
        \sup\Notify::toSupplier($row['sid'], 'sup_login', array('supplier' => $row['user'], 'time' => date('Y-m-d H:i:s'), 'ip' => $clientip));

        if (!empty($_SESSION['Oauth_qq_openid']) && !empty($_SESSION['Oauth_qq_token'])) {
            $type = (isset($_SESSION['Oauth_qq_type']) && $_SESSION['Oauth_qq_type'] == 'wx') ? 'wx' : 'qq';
            $col = $type == 'wx' ? 'wx_openid' : 'qq_openid';
            $DB->exec("UPDATE pre_supplier SET {$col}=:oid WHERE sid=:sid", array(':oid' => $_SESSION['Oauth_qq_openid'], ':sid' => $row['sid']));
            Auth::clearOauthSession();
            Render::json(0, '绑定快捷登录成功！');
        }
        Render::json(0, '登录成功！');
    }
    if ($bruteOn) Security::fail('sup_login', $clientip);
    Render::json(-1, '用户名或密码不正确！');
break;

case 'connect':
    if (!$conf['login_qq'] && !$conf['login_wx']) Render::json(-1, '当前站点未开启QQ或微信快捷登录');
    $type = isset($_POST['type']) ? $_POST['type'] : Render::json(-1, 'no type');
    $back = isset($_POST['back']) ? $_POST['back'] : null;
    if ($type == 'qq' && $conf['login_qq'] == 2) {
        $result = array('code' => 0, 'url' => 'connect.php?type=qq');
    } else {
        $Oauth = new \lib\Oauth($conf['login_apiurl'], $conf['login_appid'], $conf['login_appkey']);
        $res = $Oauth->login($type);
        if (isset($res['code']) && $res['code'] == 0) $result = array('code' => 0, 'url' => $res['url']);
        elseif (isset($res['code'])) $result = array('code' => -1, 'msg' => $res['msg']);
        else $result = array('code' => -1, 'msg' => '快捷登录接口请求失败');
    }
    if ($back) $_SESSION['Oauth_back'] = $back;
    elseif (isset($_SESSION['Oauth_back'])) unset($_SESSION['Oauth_back']);
    echo json_encode($result); exit;
break;

case 'unbind':
    if (!Auth::isLogin()) Render::json(-1, '未登录');
    if (!$conf['login_qq'] && !$conf['login_wx']) Render::json(-1, '当前站点未开启QQ或微信快捷登录');
    $type = isset($_POST['type']) ? $_POST['type'] : Render::json(-1, 'no type');
    $col = $type == 'wx' ? 'wx_openid' : 'qq_openid';
    $typename = $type == 'wx' ? '微信' : 'QQ';
    if ($DB->exec("UPDATE pre_supplier SET {$col}=NULL WHERE sid=:sid", array(':sid' => Auth::sid()))) Render::json(0, '已成功解绑' . $typename . '！');
    Render::json(-1, '解绑失败！' . $DB->error());
break;

case 'quickreg':
    if (!$conf['login_qq'] && !$conf['login_wx']) Render::json(-1, '当前站点未开启QQ或微信快捷登录');
    if (empty($_SESSION['Oauth_qq_openid']) || empty($_SESSION['Oauth_qq_token'])) Render::json(-1, '请返回重新登录');
    if (!$_POST['submit']) Render::json(-1, 'access');
    $type = isset($_POST['type']) ? $_POST['type'] : Render::json(-1, 'no type');
    $col = $type == 'wx' ? 'wx_openid' : 'qq_openid';
    $user = $type . '_' . random(8);
    $pwdHash = Auth::hashPassword(random(16));
    $openid = $_SESSION['Oauth_qq_openid'];
    $nickname = isset($_SESSION['Oauth_qq_nickname']) ? $_SESSION['Oauth_qq_nickname'] : '';
    if (strlen($nickname) > 32) $nickname = mb_strcut($nickname, 0, 32);
    $faceimg = isset($_SESSION['Oauth_qq_faceimg']) ? $_SESSION['Oauth_qq_faceimg'] : '';
    $sql = 'INSERT INTO pre_supplier (`user`,`pwd`,`' . $col . '`,`nickname`,`faceimg`,`rmb`,`addtime`,`lasttime`,`status`) VALUES (:user,:pwd,:openid,:nickname,:faceimg,0,NOW(),NOW(),1)';
    if ($DB->exec($sql, array(':user' => $user, ':pwd' => $pwdHash, ':openid' => $openid, ':nickname' => $nickname, ':faceimg' => $faceimg))) {
        $sid = $DB->lastInsertId();
        Auth::clearOauthSession();
        Auth::setLoginCookie(array('sid' => $sid, 'user' => $user, 'pwd' => $pwdHash), $password_hash);
        Audit::log($sid, 'quickreg', '快捷注册供货商', $clientip);
        log_result('供货商快捷注册', 'User:' . $user . ' IP:' . $clientip, null, 1);
        Render::json(0, '注册成功', array('sid' => $sid));
    }
    Render::json(-1, '注册失败！' . $DB->error());
break;

case 'reguser':
    if (Auth::isLogin()) Render::json(-1, '您已登陆！');
    if ($conf['sup_reg'] != 1) Render::json(-1, '当前站点未开启供货商注册功能！');
    $user = trim(htmlspecialchars(strip_tags(daddslashes($_POST['user']))));
    $pwd = trim(htmlspecialchars(strip_tags(daddslashes($_POST['pwd']))));
    $qq = trim(daddslashes($_POST['qq']));
    $email = isset($_POST['email']) ? trim(htmlspecialchars(strip_tags(daddslashes($_POST['email'])))) : '';
    $phone = isset($_POST['phone']) ? trim(daddslashes($_POST['phone'])) : '';
    $hashsalt = isset($_POST['hashsalt']) ? $_POST['hashsalt'] : null;
    $code = isset($_POST['code']) ? $_POST['code'] : null;
    if ($conf['verify_open'] == 1 && (empty($_SESSION['addsalt']) || $hashsalt != $_SESSION['addsalt'])) Render::json(-1, '验证失败，请刷新页面重试');
    if (!preg_match('/^[a-zA-Z0-9\x7f-\xff]+$/', $user)) Render::json(-1, '用户名只能为英文、数字与汉字！');
    elseif ($DB->getRow('SELECT sid FROM pre_supplier WHERE user=:user LIMIT 1', array(':user' => $user))) Render::json(-1, '用户名已存在！');
    elseif (strlen($pwd) < 6) Render::json(-1, '密码不能低于6位');
    elseif (strlen($qq) < 5 || !preg_match('/^[0-9]+$/', $qq)) Render::json(-1, 'QQ格式不正确！');
    elseif ($pwd == $user) Render::json(-1, '用户名和密码不能相同！');
    // 邮箱：后台开启供货商邮箱注册则必填，否则选填
    elseif (!empty($conf['sup_email_reg_open']) && $email === '') Render::json(-1, '请填写邮箱！');
    elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) Render::json(-1, '邮箱格式不正确！');
    // 手机号：后台开启供货商短信注册则必填，否则选填
    elseif (!empty($conf['sup_sms_reg_open']) && $phone === '') Render::json(-1, '请填写手机号！');
    elseif ($phone !== '' && !preg_match('/^1[3-9]\d{9}$/', $phone)) Render::json(-1, '手机号格式不正确！');

    // 验证码校验（独立语句）：开启的通道必须验对应验证码
    if (!empty($conf['sup_email_reg_open'])) {
        $ec = isset($_POST['email_code']) ? daddslashes(trim($_POST['email_code'])) : '';
        if (!class_exists('\\lib\\MailSystem', false)) require_once ROOT . 'includes/lib/MailSystem.php';
        $v = \lib\MailSystem::verifyCode($email, 'register', $ec);
        if (intval(isset($v['code']) ? $v['code'] : -1) !== 0) Render::json(-1, isset($v['msg']) ? $v['msg'] : '邮箱验证码错误');
    }
    if (!empty($conf['sup_sms_reg_open'])) {
        $sc = isset($_POST['sms_code']) ? daddslashes(trim($_POST['sms_code'])) : '';
        if (!class_exists('\\lib\\SmsCode', false)) require_once ROOT . 'includes/lib/SmsCode.php';
        $v = \lib\SmsCode::verify($phone, 'register', $sc);
        if (intval(isset($v['code']) ? $v['code'] : -1) !== 0) Render::json(-1, isset($v['msg']) ? $v['msg'] : '短信验证码错误');
    }
    \lib\CaptchaVerify::check('supreg', $conf, $cookiesid, $clientip);
    // 短信注册已验证短信码时，可跳过图形验证码（与用户中心一致）
    $_supSmsVerified = !empty($conf['sup_sms_reg_open']);
    if (!\lib\CaptchaVerify::needed('supreg', $conf) && !$_supSmsVerified && (!$code || !isset($_SESSION['vc_code']) || strtolower($code) != $_SESSION['vc_code'])) {
        unset($_SESSION['vc_code']); Render::json(2, '验证码错误！');
    }
    $pwdHash = Auth::hashPassword($pwd);
    $sql = 'INSERT INTO pre_supplier (`user`,`pwd`,`rmb`,`qq`,`email`,`phone`,`addtime`,`lasttime`,`status`) VALUES (:user,:pwd,0,:qq,:email,:phone,NOW(),NOW(),1)';
    if ($DB->exec($sql, array(':user' => $user, ':pwd' => $pwdHash, ':qq' => $qq, ':email' => $email, ':phone' => $phone))) {
        $sid = $DB->lastInsertId();
        unset($_SESSION['addsalt']);
        Auth::setLoginCookie(array('sid' => $sid, 'user' => $user, 'pwd' => $pwdHash), $password_hash);
        Audit::log($sid, 'register', '注册供货商', $clientip);
        log_result('供货商注册', 'User:' . $user . ' IP:' . $clientip, null, 1);
        // 供货商注册成功通知（静默）：按后台「统一通知中心」场景开关 + 注册时填写的联系方式发送，
        // 注册时尚无个人偏好，故第4参传 false 不读偏好。填了邮箱/手机才发对应通道，没填则 naturally 跳过。
        \sup\Notify::toSupplier($sid, 'sup_register', array('supplier' => $user, 'time' => date('Y-m-d H:i:s'), 'email' => $email, 'phone' => $phone), false);
        // 供货商注册成功欢迎站内信：sup_register 场景站内信已解锁，受后台 notify_sup_register_msg 开关控制。
        // 定向发给本供货商本人：type=5 为供货商定向私信专用类别（用户中心 type 仅 0-4，天然隔离不会串给普通用户），
        // touid=供货商 sid。供货商消息中心列表/未读/查看/一键已读已同步支持 type=5 AND touid=sid。参数化防注入。
        try {
            if (!class_exists('\\lib\\NotifyCenter', false) && file_exists(ROOT . 'includes/lib/NotifyCenter.php')) require_once ROOT . 'includes/lib/NotifyCenter.php';
            if (class_exists('\\lib\\NotifyCenter', false) && \lib\NotifyCenter::channelEnabled('sup_register', 'msg')) {
                $_regSitename = isset($conf['sitename']) ? $conf['sitename'] : '本站';
                $DB->exec(
                    'INSERT INTO `pre_message` (`type`,`touid`,`title`,`content`,`addtime`,`active`) VALUES (5,:touid,:title,:content,NOW(),1)',
                    array(
                        ':touid'   => intval($sid),
                        ':title'   => '注册成功',
                        ':content' => '欢迎注册' . $_regSitename . '，供货商 ' . $user . ' 注册成功，入驻申请已提交，请等待审核。',
                    )
                );
            }
        } catch (\Throwable $e) {
        }
        Render::json(1, '注册成功', array('sid' => $sid));
    }
    Render::json(-1, '注册失败！' . $DB->error());
break;

case 'checkuser':
    $user = trim($_GET['user']);
    $srow = $DB->getRow('SELECT sid FROM pre_supplier WHERE user=:user LIMIT 1', array(':user' => $user));
    echo $srow ? '1' : '0'; exit;
break;

// 供货商验证码 / 手机邮箱绑定 / 短信邮箱登录

case 'sendSmsCode':
    $phone = daddslashes(trim($_POST['phone'] ?? ''));
    $scene = daddslashes(trim($_POST['scene'] ?? ''));
    $allowed = array('register','login','findpass','changebind','reset','query','verifycode');
    if (!in_array($scene, $allowed, true)) Render::json(-1, '未知验证码场景');
    if (!preg_match('/^1[3-9]\d{9}$/', $phone)) Render::json(-1, '手机号格式不正确');
    \lib\CaptchaVerify::check('sms', $conf, Auth::sid(), $clientip);
    if (!class_exists('\\lib\\SmsCode', false)) require_once ROOT . 'includes/lib/SmsCode.php';
    $result = \lib\SmsCode::send($phone, $scene, Auth::sid());
    Render::json(isset($result['code']) ? $result['code'] : -1, isset($result['msg']) ? $result['msg'] : '发送失败', isset($result['data']) ? $result['data'] : null);
break;

case 'sendEmailCode':
    $email = daddslashes(trim($_POST['email'] ?? ''));
    $scene = daddslashes(trim($_POST['scene'] ?? ''));
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) Render::json(-1, '邮箱格式不正确');
    if (!in_array($scene, array('register','login','changebind','findpass','reset','query'), true)) Render::json(-1, '未知验证码场景');
    \lib\CaptchaVerify::check('email', $conf, Auth::sid(), $clientip);
    if (!class_exists('\\lib\\MailSystem', false)) require_once ROOT . 'includes/lib/MailSystem.php';
    $result = \lib\MailSystem::sendCode($email, $scene, Auth::sid());
    Render::json(isset($result['code']) ? $result['code'] : -1, isset($result['msg']) ? $result['msg'] : '发送失败', isset($result['data']) ? $result['data'] : null);
break;

// 短信验证码登录：手机号 + 验证码 → 供货商登录态
case 'smsLogin':
    if (empty($conf['sup_sms_login_open'])) Render::json(-1, '短信登录未开放');
    $phone = daddslashes(trim($_POST['phone'] ?? ''));
    $code  = daddslashes(trim($_POST['code'] ?? ''));
    if (empty($phone) || empty($code)) Render::json(-1, '请填写完整信息');
    if (!preg_match('/^1[3-9]\d{9}$/', $phone)) Render::json(-1, '手机号格式不正确');
    if (!class_exists('\\lib\\SmsCode', false)) require_once ROOT . 'includes/lib/SmsCode.php';
    $verify = \lib\SmsCode::verify($phone, 'login', $code);
    if (intval(isset($verify['code']) ? $verify['code'] : -1) !== 0) Render::json(-1, isset($verify['msg']) ? $verify['msg'] : '验证码错误');
    $row = $DB->getRow('SELECT sid,user,pwd,status FROM pre_supplier WHERE phone=:phone LIMIT 1', array(':phone' => $phone));
    if (!$row) Render::json(-1, '该手机号未绑定供货商账号');
    if ($row['status'] == 0) Render::json(-1, '当前账号已被封禁');
    Auth::setLoginCookie($row, $password_hash, !empty($_POST['isCheck']) ? 604800 : 0);
    $DB->exec('UPDATE pre_supplier SET lasttime=NOW() WHERE sid=:sid', array(':sid' => $row['sid']));
    Audit::log($row['sid'], 'login', '短信验证码登录', $clientip);
    \sup\Notify::toSupplier($row['sid'], 'sup_login', array('supplier' => $row['user'], 'time' => date('Y-m-d H:i:s'), 'ip' => $clientip));
    Render::json(0, '登录成功');
break;

// 邮箱验证码登录：邮箱 + 验证码 → 供货商登录态
case 'emailLogin':
    if (empty($conf['sup_email_login_open'])) Render::json(-1, '邮箱登录未开放');
    $email = daddslashes(trim($_POST['email'] ?? ''));
    $code  = daddslashes(trim($_POST['code'] ?? ''));
    if (empty($email) || empty($code)) Render::json(-1, '请填写完整信息');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) Render::json(-1, '邮箱格式不正确');
    if (!class_exists('\\lib\\MailSystem', false)) require_once ROOT . 'includes/lib/MailSystem.php';
    $verify = \lib\MailSystem::verifyCode($email, 'login', $code);
    if (intval(isset($verify['code']) ? $verify['code'] : -1) !== 0) Render::json(-1, isset($verify['msg']) ? $verify['msg'] : '验证码错误');
    $row = $DB->getRow('SELECT sid,user,pwd,status FROM pre_supplier WHERE email=:email LIMIT 1', array(':email' => $email));
    if (!$row) Render::json(-1, '该邮箱未绑定供货商账号');
    if ($row['status'] == 0) Render::json(-1, '当前账号已被封禁');
    Auth::setLoginCookie($row, $password_hash, !empty($_POST['isCheck']) ? 604800 : 0);
    $DB->exec('UPDATE pre_supplier SET lasttime=NOW() WHERE sid=:sid', array(':sid' => $row['sid']));
    Audit::log($row['sid'], 'login', '邮箱验证码登录', $clientip);
    \sup\Notify::toSupplier($row['sid'], 'sup_login', array('supplier' => $row['user'], 'time' => date('Y-m-d H:i:s'), 'ip' => $clientip));
    Render::json(0, '登录成功');
break;

// 修改/绑定邮箱（验证码 + 唯一性）
case 'changeEmail':
    $sid = _supNeedLogin();
    $newEmail = daddslashes(trim($_POST['new_email'] ?? ''));
    $newCode  = daddslashes(trim($_POST['new_code'] ?? ''));
    $token    = $_POST['csrf_token'] ?? '';
    if (!_supCsrfOk($token)) Render::json(-1, '请求校验失败，请刷新重试');
    if (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) Render::json(-1, '新邮箱格式不正确');
    if (!class_exists('\\lib\\MailSystem', false)) require_once ROOT . 'includes/lib/MailSystem.php';
    $verify = \lib\MailSystem::verifyCode($newEmail, 'changebind', $newCode);
    if (intval(isset($verify['code']) ? $verify['code'] : -1) !== 0) Render::json(-1, isset($verify['msg']) ? $verify['msg'] : '验证码错误');
    $exists = $DB->getRow('SELECT sid FROM pre_supplier WHERE email=:e AND sid!=:sid LIMIT 1', array(':e' => $newEmail, ':sid' => $sid));
    if ($exists) Render::json(-1, '该邮箱已被其他账号绑定');
    if ($DB->exec('UPDATE pre_supplier SET email=:e WHERE sid=:sid', array(':e' => $newEmail, ':sid' => $sid)) !== false) Render::json(0, '邮箱修改成功');
    Render::json(-1, '修改失败：' . $DB->error());
break;

// 解绑邮箱（明文密码验证身份）
case 'unbindEmail':
    $sid = _supNeedLogin();
    $token = $_POST['csrf_token'] ?? '';
    if (!_supCsrfOk($token)) Render::json(-1, '请求校验失败，请刷新重试');
    $row = Auth::row();
    if (empty($row['email'])) Render::json(-1, '您当前未绑定邮箱');
    if (!Auth::verifyPassword($_POST['password'] ?? '', $row['pwd'])) Render::json(-1, '密码验证失败');
    $DB->exec('UPDATE pre_supplier SET email=NULL WHERE sid=:sid', array(':sid' => $sid));
    Render::json(0, '邮箱解绑成功');
break;

// 绑定/修改手机号（短信验证码 + 唯一性）
case 'changePhone':
    $sid = _supNeedLogin();
    $newPhone = daddslashes(trim($_POST['new_phone'] ?? ''));
    $smsCode  = daddslashes(trim($_POST['sms_code'] ?? ''));
    $token    = $_POST['csrf_token'] ?? '';
    if (!_supCsrfOk($token)) Render::json(-1, '请求校验失败，请刷新重试');
    if (!preg_match('/^1[3-9]\d{9}$/', $newPhone)) Render::json(-1, '手机号格式不正确');
    if (!class_exists('\\lib\\SmsCode', false)) require_once ROOT . 'includes/lib/SmsCode.php';
    $verify = \lib\SmsCode::verify($newPhone, 'changebind', $smsCode);
    if (intval(isset($verify['code']) ? $verify['code'] : -1) !== 0) Render::json(-1, isset($verify['msg']) ? $verify['msg'] : '验证码错误');
    $exists = $DB->getRow('SELECT sid FROM pre_supplier WHERE phone=:p AND sid!=:sid LIMIT 1', array(':p' => $newPhone, ':sid' => $sid));
    if ($exists) Render::json(-1, '该手机号已被其他账号绑定');
    if ($DB->exec('UPDATE pre_supplier SET phone=:p WHERE sid=:sid', array(':p' => $newPhone, ':sid' => $sid)) !== false) Render::json(0, '手机号绑定成功');
    Render::json(-1, '绑定失败：' . $DB->error());
break;

// 解绑手机号（明文密码验证身份）
case 'unbindPhone':
    $sid = _supNeedLogin();
    $token = $_POST['csrf_token'] ?? '';
    if (!_supCsrfOk($token)) Render::json(-1, '请求校验失败，请刷新重试');
    $row = Auth::row();
    if (empty($row['phone'])) Render::json(-1, '您当前未绑定手机号');
    if (!Auth::verifyPassword($_POST['password'] ?? '', $row['pwd'])) Render::json(-1, '密码验证失败');
    $DB->exec('UPDATE pre_supplier SET phone=NULL WHERE sid=:sid', array(':sid' => $sid));
    Render::json(0, '手机号解绑成功');
break;

default:
    Render::json(-4, 'No Act');
}
