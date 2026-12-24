<?php
include("../includes/common.php");
// 易支付插件引擎：支付方式开关改由插件通道决定
require_once ROOT.'includes/paycompat.php';
require_once ROOT.'includes/lib/PayPlugin.php';
require_once ROOT.'includes/lib/PayChannel.php';
require_once ROOT.'includes/lib/PayType.php';
if(!defined('PAYPLUGIN_ROOT')) define('PAYPLUGIN_ROOT', ROOT.'plugins/');

$act=isset($_GET['act'])?daddslashes($_GET['act']):null;

@header('Content-Type: application/json; charset=UTF-8');

if(!checkRefererHost())exit('{"code":403}');

// ===== CSRF token 校验（渐进：携带即校验，未携带回落 Referer）=====
if (!empty($_POST) && class_exists('\\lib\\CsrfGuard')) {
    if (!\lib\CsrfGuard::check()) {
        exit(json_encode(array('code'=>-403,'msg'=>'验证失败，请刷新页面重试')));
    }
}
// ===== /CSRF =====

// 找回密码：校验标识符是否已绑定账号且开启对应验证方式（定义在 switch 外，避免条件定义导致未定义）
function findpwd_resolve_account($DB, $type, $value){
    if($type==='phone'){
        if(!preg_match('/^1[3-9]\d{9}$/', $value)) return array('code'=>-1,'msg'=>'手机号格式不正确');
        $row = $DB->getRow("SELECT zid,user,pwd,phone,email,qq,findpwd_phone,status FROM pre_site WHERE phone=:v LIMIT 1", array(':v'=>$value));
        if(!$row || empty($row['phone'])) return array('code'=>-1,'msg'=>'该手机号未绑定账号或已关闭手机号验证');
        if(intval($row['findpwd_phone'])!==1) return array('code'=>-1,'msg'=>'该手机号未绑定账号或已关闭手机号验证');
        return array('code'=>0,'row'=>$row,'field'=>'phone');
    }elseif($type==='email'){
        if(!filter_var($value, FILTER_VALIDATE_EMAIL)) return array('code'=>-1,'msg'=>'邮箱格式不正确');
        $row = $DB->getRow("SELECT zid,user,pwd,phone,email,qq,findpwd_email,status FROM pre_site WHERE email=:v LIMIT 1", array(':v'=>$value));
        if(!$row || empty($row['email'])) return array('code'=>-1,'msg'=>'该邮箱未绑定账号或已关闭邮箱验证');
        if(intval($row['findpwd_email'])!==1) return array('code'=>-1,'msg'=>'该邮箱未绑定账号或已关闭邮箱验证');
        return array('code'=>0,'row'=>$row,'field'=>'email');
    }
    return array('code'=>-1,'msg'=>'未知的验证方式');
}

// 登录成功提醒：短信/邮件按每个账号配置的节流时长分别判断是否发送
// 定义在 switch 外，避免条件定义导致未定义；验证码链路与此完全独立
function send_login_notify($DB, $zid, $method, $clientip){
    $zid = intval($zid);
    if($zid <= 0) return;
    $u = $DB->getRow("SELECT zid,user,phone,email,login_sms_notify_interval,login_mail_notify_interval,login_sms_notify_at,login_mail_notify_at FROM pre_site WHERE zid=:zid LIMIT 1", array(':zid'=>$zid));
    if(!$u) return;
    if(!class_exists('\\lib\\NotifyCenter', false)) require_once ROOT . 'includes/lib/NotifyCenter.php';

    $now = time();
    $channels = array();
    // 短信：0=不节流每次发；否则距上次发送未超过窗口则跳过
    $smsInt = intval($u['login_sms_notify_interval']);
    $smsAt  = !empty($u['login_sms_notify_at']) ? strtotime($u['login_sms_notify_at']) : 0;
    if($smsInt <= 0 || $smsAt <= 0 || ($now - $smsAt) >= $smsInt * 60) $channels[] = 'sms';
    // 邮件：同理
    $mailInt = intval($u['login_mail_notify_interval']);
    $mailAt  = !empty($u['login_mail_notify_at']) ? strtotime($u['login_mail_notify_at']) : 0;
    if($mailInt <= 0 || $mailAt <= 0 || ($now - $mailAt) >= $mailInt * 60) $channels[] = 'mail';
    if(empty($channels)) return;

    $time = date('Y-m-d H:i:s');
    $content = '您的账号于 ' . $time . ' 通过' . $method . '登录。';
    $title  = '账号登录提醒';
    $res = array();

    // 短信：复用 login 场景的 login_sms_remind 模板（会话提醒文案），仍走统一通知中心
    if(in_array('sms', $channels)){
        $smsRes = \lib\NotifyCenter::send('login', array(
            'title' => $title, 'content' => $content, 'time' => $time,
            'username' => $u['user'], 'uid' => $u['zid'],
            'phone' => $u['phone'], 'email' => $u['email'], 'ip' => $clientip,
        ), array('channels' => array('sms'), 'phone' => $u['phone']));
        $res['sms'] = isset($smsRes['sms']) ? $smsRes['sms'] : array('code' => -1);
    }

    // 邮件：登录成功提醒走独立的 login_alert
    if(in_array('mail', $channels) && !empty($u['email']) && filter_var($u['email'], FILTER_VALIDATE_EMAIL)){
        if(!class_exists('\\lib\\MailSystem', false)) require_once ROOT . 'includes/lib/MailSystem.php';
        try {
            $res['mail'] = \lib\MailSystem::send($u['email'], 'login_alert', array(
                'username' => $u['user'], 'uid' => $u['zid'], 'time' => $time,
                'method' => $method, 'ip' => $clientip,
            ), $u['zid'], '', '', false, array('skip_notify_check' => 1));
        } catch (\Throwable $e) {
            $res['mail'] = array('code' => -1, 'msg' => $e->getMessage());
        }
    }

    // 仅在真正发送成功时更新对应通道的时间戳
    $updates = array();
    if(in_array('sms', $channels) && isset($res['sms']) && intval($res['sms']['code']) === 0) $updates[] = 'login_sms_notify_at=NOW()';
    if(in_array('mail', $channels) && isset($res['mail']) && intval($res['mail']['code']) === 0) $updates[] = 'login_mail_notify_at=NOW()';
    if(!empty($updates)) $DB->exec("UPDATE pre_site SET " . implode(',', $updates) . " WHERE zid=:zid", array(':zid'=>$zid));
}

switch($act){
case 'login':
	$user=daddslashes($_POST['user']);
	$pass=daddslashes($_POST['pass']);
	if(!$user || !$pass){
		exit('{"code":-1,"msg":"用户名或密码不能为空"}');
	}
	
	// 登录失败限制检查
	$login_limit_enable = isset($conf['login_limit_enable']) ? intval($conf['login_limit_enable']) : 0;
	if($login_limit_enable == 1){
		$login_limit_max = intval($conf['login_limit_max']) > 0 ? intval($conf['login_limit_max']) : 5;
		$login_limit_time = intval($conf['login_limit_time']) > 0 ? intval($conf['login_limit_time']) : 30;
		$cache_file = ROOT.'cache/login_fail_'.md5($clientip).'.json';
		$now_time = time();
		
		if(file_exists($cache_file)){
			$cache_data = json_decode(file_get_contents($cache_file), true);
			if($cache_data && isset($cache_data['fail_count']) && $cache_data['fail_count'] >= $login_limit_max){
				$fail_time = $cache_data['last_fail_time'];
				$expire_time = $fail_time + ($login_limit_time * 60);
				if($now_time < $expire_time){
					$remain_minutes = ceil(($expire_time - $now_time) / 60);
					exit('{"code":-1,"msg":"登录失败次数过多，请'.$remain_minutes.'分钟后再试"}');
				}else{
					@unlink($cache_file);
				}
			}
		}
	}
	
	\lib\CaptchaVerify::check('login', $conf, $cookiesid, $clientip);
	$row=$DB->getRow("SELECT zid,user,pwd,status FROM pre_site WHERE user=:user LIMIT 1", [':user'=>$user]);
	if($row && $user===$row['user'] && $pass===$row['pwd']) {
		if($row['status']==0){
			exit('{"code":-1,"msg":"当前账号已被封禁！"}');
		}
		$session=md5($user.$pass.$password_hash);
		$token=authcode("{$row['zid']}\t{$session}", 'ENCODE', SYS_KEY);
		ob_clean();
		setcookie("user_token", $token, time() + 604800, "/", '', false, true);
		log_result('分站登录', 'User:'.$user.' IP:'.$clientip, null, 1);
		
		// 登录成功，清除登录失败记录
		if(isset($login_limit_enable) && $login_limit_enable == 1){
			$cache_file = ROOT.'cache/login_fail_'.md5($clientip).'.json';
			@unlink($cache_file);
		}
		
		if($_SESSION['Oauth_qq_openid'] && $_SESSION['Oauth_qq_token']){
			$DB->exec("UPDATE pre_site SET qq_openid=:qq_openid,lasttime=NOW() WHERE zid=:zid", [':qq_openid'=>$_SESSION['Oauth_qq_openid'], ':zid'=>$row['zid']]);
			unset($_SESSION['Oauth_qq_openid']);
			unset($_SESSION['Oauth_qq_token']);
			unset($_SESSION['Oauth_qq_nickname']);
			unset($_SESSION['Oauth_qq_faceimg']);
			send_login_notify($DB, $row['zid'], '账号密码', $clientip);
			exit('{"code":0,"msg":"绑定QQ快捷登录成功！"}');
		}else{
			$DB->exec("UPDATE pre_site SET lasttime=NOW() WHERE zid=:zid", [':zid'=>$row['zid']]);
			send_login_notify($DB, $row['zid'], '账号密码', $clientip);
			exit('{"code":0,"msg":"登陆用户中心成功！"}');
		}
	}else {
		// 登录失败，记录失败次数
		if(isset($login_limit_enable) && $login_limit_enable == 1){
			$cache_file = ROOT.'cache/login_fail_'.md5($clientip).'.json';
			$now_time = time();
			
			if(file_exists($cache_file)){
				$cache_data = json_decode(file_get_contents($cache_file), true);
				if($cache_data && isset($cache_data['last_fail_time'])){
					// 检查上次失败时间是否在限制时间内（30分钟内）
					if(($now_time - $cache_data['last_fail_time']) < 1800){
						$cache_data['fail_count'] = isset($cache_data['fail_count']) ? $cache_data['fail_count'] + 1 : 1;
					}else{
						// 超过30分钟，重新计数
						$cache_data['fail_count'] = 1;
					}
					$cache_data['last_fail_time'] = $now_time;
				}else{
					$cache_data = ['fail_count' => 1, 'last_fail_time' => $now_time];
				}
			}else{
				$cache_data = ['fail_count' => 1, 'last_fail_time' => $now_time];
			}
			@file_put_contents($cache_file, json_encode($cache_data));
		}
		exit('{"code":-1,"msg":"用户名或密码不正确！"}');
	}
break;
case 'connect':
	if(!$conf['login_qq'])exit('{"code":-1,"msg":"当前站点未开启QQ快捷登录"}');
	$type = isset($_POST['type'])?$_POST['type']:exit('{"code":-1,"msg":"no type"}');
	$back = isset($_POST['back'])?$_POST['back']:null;
	$Oauth = new \lib\Oauth($conf['login_apiurl'], $conf['login_appid'], $conf['login_appkey']);
	$res = $Oauth->login($type);
	if(isset($res['code']) && $res['code']==0){
		$result = ['code'=>0, 'url'=>$res['url']];
		if($back){
			$_SESSION['Oauth_back'] = $back;
		}elseif(isset($_SESSION['Oauth_back'])){
			unset($_SESSION['Oauth_back']);
		}
	}elseif(isset($res['code'])){
		$result = ['code'=>-1, 'msg'=>$res['msg']];
	}else{
		$result = ['code'=>-1, 'msg'=>'快捷登录接口请求失败'];
	}
	exit(json_encode($result));
break;
case 'quickreg':
	if(!$conf['login_qq'])exit('{"code":-1,"msg":"当前站点未开启QQ快捷登录"}');
	if(!$_SESSION['Oauth_qq_openid'] || !$_SESSION['Oauth_qq_token'])exit('{"code":-1,"msg":"请返回重新登录"}');
	if(!$_POST['submit'])exit('{"code":-1,"msg":"access"}');
	$user = 'qq_'.random(8);
	$pwd = $_SESSION['Oauth_qq_token'];
	$openid = $_SESSION['Oauth_qq_openid'];
	$nickname = $_SESSION['Oauth_qq_nickname'];
	if(strlen($nickname)>32) $nickname = mb_strcut($nickname, 0, 32);
	$faceimg = $_SESSION['Oauth_qq_faceimg'];

	$sql="insert into `pre_site` (`upzid`,`power`,`domain`,`domain2`,`user`,`pwd`,`qq_openid`,`nickname`,`faceimg`,`rmb`,`qq`,`reg_ip`,`sitename`,`keywords`,`description`,`addtime`,`lasttime`,`status`) values (:upzid,0,NULL,NULL,:user,:pwd,:qq_openid,:nickname,:faceimg,'0',NULL,:reg_ip,NULL,NULL,NULL,NOW(),NOW(),'1')";
	$data = [':upzid'=>$siterow['zid']?$siterow['zid']:0, ':user'=>$user, ':pwd'=>$pwd, ':qq_openid'=>$openid, ':nickname'=>$nickname, ':faceimg'=>$faceimg, ':reg_ip'=>$clientip];
	if($DB->exec($sql, $data)){
		$zid = $DB->lastInsertId();
		unset($_SESSION['Oauth_qq_openid']);
		unset($_SESSION['Oauth_qq_token']);
		unset($_SESSION['Oauth_qq_nickname']);
		unset($_SESSION['Oauth_qq_faceimg']);
		$DB->exec("UPDATE `pre_orders` SET `userid`='". $zid."' WHERE `userid`='". $cookiesid."'");
		$session=md5($user.$pwd.$password_hash);
		$token=authcode("{$zid}\t{$session}", 'ENCODE', SYS_KEY);
		ob_clean();
		setcookie("user_token", $token, time() + 604800, "/", '', false, true);
		log_result('分站登录', 'User:'.$user.' IP:'.$clientip, null, 1);
		exit('{"code":0,"msg":"注册用户成功","zid":"'.$zid.'"}');
	}else{
		exit('{"code":-1,"msg":"注册用户失败！'.$DB->error().'"}');
	}
break;
case 'unbind':
	if(!$islogin2)exit('{"code":-1,"msg":"未登录"}');
	if(!$conf['login_qq'])exit('{"code":-1,"msg":"当前站点未开启QQ快捷登录"}');
	$type = isset($_POST['type'])?$_POST['type']:exit('{"code":-1,"msg":"no type"}');
	if($DB->exec("update `pre_site` set `qq_openid` =NULL where `zid`=:zid", [':zid'=>$userrow['zid']])){
		exit('{"code":0,"msg":"您已成功解绑QQ！"}');
	}else{
		exit('{"code":-1,"msg":"解绑QQ失败！'.$DB->error().'"}');
	}
break;
case 'setpwd':
	if(!$islogin2)exit('{"code":-1,"msg":"未登录"}');
	if(substr($userrow['user'],0,3)!='qq_')exit('{"code":-1,"msg":"请勿重复提交"}');
	$user = trim(htmlspecialchars(strip_tags(daddslashes($_POST['user']))));
	$pwd = trim(htmlspecialchars(strip_tags(daddslashes($_POST['pwd']))));
	if (!preg_match('/^[a-zA-Z0-9\x7f-\xff]+$/',$user)) {
		exit('{"code":-1,"msg":"用户名只能为英文、数字与汉字！"}');
	} elseif ($DB->getRow("SELECT zid FROM pre_site WHERE user=:user LIMIT 1", [':user'=>$user])) {
		exit('{"code":-1,"msg":"用户名已存在！"}');
	} elseif (strlen($pwd) < 6) {
		exit('{"code":-1,"msg":"密码不能低于6位"}');
	} elseif ($pwd == $user) {
		exit('{"code":-1,"msg":"用户名和密码不能相同！"}');
	}
	if($DB->exec("UPDATE pre_site SET user=:user,pwd=:pwd WHERE zid=:zid", [':user'=>$user, ':pwd'=>$pwd, ':zid'=>$userrow['zid']])){
		$session=md5($user.$pwd.$password_hash);
		$token=authcode("{$userrow['zid']}\t{$session}", 'ENCODE', SYS_KEY);
		ob_clean();
		setcookie("user_token", $token, time() + 604800, "/", '', false, true);
		// 密码修改成功安全提醒（统一通知中心）
		notify_push('password_change', array(
			'uid' => $userrow['zid'], 'zid' => $userrow['zid'],
			'username' => $user, 'time' => $date,
			'ip' => $clientip, 'email' => $userrow['email'] ?? '', 'phone' => $userrow['phone'] ?? '',
		));
		exit('{"code":0,"msg":"保存成功"}');
	}else{
		exit('{"code":-1,"msg":"保存失败！'.$DB->error().'"}');
	}
break;
case 'checkdomain':
	$qz = daddslashes($_GET['qz']);
	$domain = $qz . '.' . daddslashes($_GET['domain']);
	$srow=$DB->getRow("SELECT zid FROM pre_site WHERE domain=:domain OR domain2=:domain OR domain3=:domain OR domain4=:domain OR domain5=:domain OR domain6=:domain LIMIT 1", [':domain'=>$domain]);
	if($srow)exit('1');
	else exit('0');
break;
case 'checkuser':
	$user = trim($_GET['user']);
	$srow=$DB->getRow("SELECT zid FROM pre_site WHERE user=:user LIMIT 1", [':user'=>$user]);
	if($srow)exit('1');
	else exit('0');
break;
case 'reguser':
	if($islogin2==1)exit('{"code":-1,"msg":"您已登陆！"}');
	elseif($conf['user_open']==0)exit('{"code":-1,"msg":"当前站点未开启用户注册功能！"}');
	$user = trim(htmlspecialchars(strip_tags(daddslashes($_POST['user']))));
	$pwd = trim(htmlspecialchars(strip_tags(daddslashes($_POST['pwd']))));
	$qq = trim(daddslashes($_POST['qq']));
	$email = isset($_POST['email']) ? trim(daddslashes($_POST['email'])) : '';
	$email_code = isset($_POST['email_code']) ? trim(daddslashes($_POST['email_code'])) : '';
	$phone = isset($_POST['phone']) ? trim(daddslashes($_POST['phone'])) : '';
	$sms_code = isset($_POST['sms_code']) ? trim(daddslashes($_POST['sms_code'])) : '';
	$useSmsReg = !empty($conf['sms_reg_open']) && $phone !== '';
	$reg_phone = $phone;
	$hashsalt = isset($_POST['hashsalt'])?$_POST['hashsalt']:null;
	$code = isset($_POST['code'])?$_POST['code']:null;
	if($conf['verify_open']==1 && (empty($_SESSION['addsalt']) || $hashsalt!=$_SESSION['addsalt'])){
		exit('{"code":-1,"msg":"验证失败，请刷新页面重试"}');
	}
	if (!preg_match('/^[a-zA-Z0-9\x7f-\xff]+$/',$user)) {
		exit('{"code":-1,"msg":"用户名只能为英文、数字与汉字！"}');
	} elseif ($DB->getRow("SELECT zid FROM pre_site WHERE user=:user LIMIT 1", [':user'=>$user])) {
		exit('{"code":-1,"msg":"用户名已存在！"}');
	} elseif (strlen($pwd) < 6) {
		exit('{"code":-1,"msg":"密码不能低于6位"}');
	} elseif (strlen($qq) < 5 || !preg_match('/^[0-9]+$/',$qq)) {
		exit('{"code":-1,"msg":"QQ格式不正确！"}');
	} elseif (!empty($conf['email_reg_open'])) {
		if(empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)){
			exit('{"code":-1,"msg":"请输入正确的邮箱地址！"}');
		}
		if(empty($email_code)){
			exit('{"code":-1,"msg":"请输入邮箱验证码！"}');
		}
		$verify = \lib\MailSystem::verifyCode($email, 'register', $email_code);
		if(!is_array($verify) || intval(isset($verify['code'])?$verify['code']:-1) !== 0){
			exit('{"code":-1,"msg":"邮箱验证码错误或已过期！"}');
		}
	} elseif ($useSmsReg) {
		if(!preg_match('/^1[3-9]\d{9}$/', $phone)){
			exit('{"code":-1,"msg":"请输入正确的手机号！"}');
		}
		if(empty($sms_code)){
			exit('{"code":-1,"msg":"请输入短信验证码！"}');
		}
		require_once ROOT . 'includes/lib/SmsCode.php';
		$smsVerify = \lib\SmsCode::verify($phone, 'register', $sms_code);
		if(!is_array($smsVerify) || intval(isset($smsVerify['code'])?$smsVerify['code']:-1) !== 0){
			exit('{"code":-1,"msg":'.json_encode(isset($smsVerify['msg'])?$smsVerify['msg']:'短信验证码错误或已过期', JSON_UNESCAPED_UNICODE).'}');
		}
	} elseif ($pwd == $user) {
		exit('{"code":-1,"msg":"用户名和密码不能相同！"}');
	}
	\lib\CaptchaVerify::check('reg', $conf, $cookiesid, $clientip);
	if (!\lib\CaptchaVerify::needed('reg', $conf) && !$useSmsReg && (!$code || !isset($_SESSION['vc_code']) || strtolower($code) != $_SESSION['vc_code'])) {
		unset($_SESSION['vc_code']);
		exit('{"code":2,"msg":"验证码错误！"}');
	}
	$sql="insert into `pre_site` (`upzid`,`power`,`domain`,`domain2`,`user`,`pwd`,`rmb`,`qq`,`email`,`phone`,`email_verify`,`reg_ip`,`sitename`,`keywords`,`description`,`anounce`,`bottom`,`modal`,`addtime`,`lasttime`,`status`) values (:upzid,0,NULL,NULL,:user,:pwd,'0',:qq,:email,:phone,1,:reg_ip,NULL,NULL,NULL,NULL,NULL,NULL,NOW(),NOW(),'1')";
	$data = [':upzid'=>$siterow['zid']?$siterow['zid']:0, ':user'=>$user, ':pwd'=>$pwd, ':qq'=>$qq, ':email'=>$email, ':phone'=>($useSmsReg?$reg_phone:''), ':reg_ip'=>$clientip];
	if($DB->exec($sql, $data)){
		$zid = $DB->lastInsertId();
		// 新用户注册自动发券（scene=3）：按后台配置的注册场景规则发券，失败不影响注册主流程
		$reg_coupon_num = 0;
		try {
			if (file_exists(ROOT . 'includes/lib/Coupon.php')) {
				require_once ROOT . 'includes/lib/Coupon.php';
				$couponSrv = new \lib\Coupon();
				$reg_coupon_num = intval($couponSrv->trigger(\lib\Coupon::SCENE_REGISTER, $zid, $zid, array()));
			}
		} catch (\Exception $e) {
			$reg_coupon_num = 0;
		} catch (\Throwable $e) {
			$reg_coupon_num = 0;
		}
		// 统一通知中心：注册成功（按场景开关分发短信/邮件/站内信）
		if (file_exists(ROOT . 'includes/lib/NotifyCenter.php')) {
			require_once ROOT . 'includes/lib/NotifyCenter.php';
			// 注册成功欢迎通知：使用专用 register_success 场景，不再复用“注册验证码”模板
			\lib\NotifyCenter::send('register_success', array(
				'title' => '注册成功', 'content' => '欢迎注册' . ($conf['sitename'] ?? '本站') . '，您的账号 ' . $user . ' 已注册成功，注册时间 ' . date('Y-m-d H:i:s') . '。',
				'username' => $user, 'uid' => $zid, 'zid' => $zid, 'email' => $email,
				'phone' => ($useSmsReg ? $reg_phone : ''),
			), array('email' => $email, 'phone' => ($useSmsReg ? $reg_phone : '')));
		}
		unset($_SESSION['addsalt']);
		$DB->exec("UPDATE `pre_orders` SET `userid`='". $zid."' WHERE `userid`='". $cookiesid."'");
		$session=md5($user.$pwd.$password_hash);
		$token=authcode("{$zid}\t{$session}", 'ENCODE', SYS_KEY);
		ob_clean();
		setcookie("user_token", $token, time() + 604800, "/", '', false, true);
		log_result('分站登录', 'User:'.$user.' IP:'.$clientip, null, 1);
		exit('{"code":1,"msg":"注册用户成功","zid":"'.$zid.'"}');
	}else{
		exit('{"code":-1,"msg":"注册用户失败！'.$DB->error().'"}');
	}
break;
case 'paysite':
	if($islogin2==1 && $userrow['power']>0)exit('{"code":-1,"msg":"您已开通过分站！"}');
	elseif($conf['fenzhan_buy']==0)exit('{"code":-1,"msg":"当前站点未开启自助开通分站功能！"}');
	if($is_fenzhan == true && $siterow['power']==2){
		if($siterow['ktfz_price']>0)$conf['fenzhan_price']=$siterow['ktfz_price'];
		if($conf['fenzhan_cost2']<=0)$conf['fenzhan_cost2']=$conf['fenzhan_price2'];
		if($siterow['ktfz_price2']>0 && $siterow['ktfz_price2']>=$conf['fenzhan_cost2'])$conf['fenzhan_price2']=$siterow['ktfz_price2'];
	}
	$kind = intval($_POST['kind']);
	$qz = trim(strtolower(daddslashes($_POST['qz'])));
	$domain = trim(strtolower(htmlspecialchars(strip_tags(daddslashes($_POST['domain'])))));
	$user = trim(htmlspecialchars(strip_tags(daddslashes($_POST['user']))));
	$pwd = trim(htmlspecialchars(strip_tags(daddslashes($_POST['pwd']))));
	$name = trim(htmlspecialchars(strip_tags(daddslashes($_POST['name']))));
	$qq = trim(daddslashes($_POST['qq']));
	$email = isset($_POST['email']) ? trim(daddslashes($_POST['email'])) : '';
	$email_code = isset($_POST['email_code']) ? trim(daddslashes($_POST['email_code'])) : '';
	$hashsalt = isset($_POST['hashsalt'])?$_POST['hashsalt']:null;
	$domain = $qz . '.' . $domain;
	if($conf['verify_open']==1 && (empty($_SESSION['addsalt']) || $hashsalt!=$_SESSION['addsalt'])){
		exit('{"code":-1,"msg":"验证失败，请刷新页面重试"}');
	}
	if ($kind!=0 && $kind!=1 && $kind!=2) {
		exit('{"code":-1,"msg":"分站类型错误！"}');
	} elseif (empty($_POST['domain'])) {
		exit('{"code":-1,"msg":"域名后缀不能为空，请主站站长在后台设置:分站可用域名"}');
	} elseif (strlen($qz) < 2 || strlen($qz) > 10 || !preg_match('/^[a-z0-9\-]+$/',$qz)) {
		exit('{"code":-1,"msg":"域名前缀不合格！"}');
	} elseif (!preg_match('/^[a-zA-Z0-9\_\-\.]+$/',$domain)) {
		exit('{"code":-1,"msg":"域名格式不正确！"}');
	} elseif ($DB->getRow("SELECT zid FROM pre_site WHERE domain=:domain OR domain2=:domain OR domain3=:domain OR domain4=:domain OR domain5=:domain OR domain6=:domain LIMIT 1", [':domain'=>$domain]) || $qz=='www' || $domain==$_SERVER['HTTP_HOST'] || in_array($domain,explode(',',$conf['fenzhan_remain']))) {
		exit('{"code":-1,"msg":"此前缀已被使用！"}');
	}
	if(!$islogin2){
		if (!preg_match('/^[a-zA-Z0-9\x7f-\xff]+$/',$user)) {
			exit('{"code":-1,"msg":"用户名只能为英文、数字与汉字！"}');
		} elseif ($DB->getRow("SELECT zid FROM pre_site WHERE user=:user LIMIT 1", [':user'=>$user])) {
			exit('{"code":-1,"msg":"用户名已存在！"}');
		} elseif (strlen($pwd) < 6) {
			exit('{"code":-1,"msg":"密码不能低于6位"}');
		} elseif (strlen($name) < 2) {
			exit('{"code":-1,"msg":"网站名称太短！"}');
		} elseif (strlen($qq) < 5 || !preg_match('/^[0-9]+$/',$qq)) {
			exit('{"code":-1,"msg":"QQ格式不正确！"}');
		} elseif ($pwd == $user) {
			exit('{"code":-1,"msg":"用户名和密码不能相同！"}');
		}
	}
	$fenzhan_expiry = $conf['fenzhan_expiry']>0?$conf['fenzhan_expiry']:12;
	$endtime = date("Y-m-d H:i:s", strtotime("+ {$fenzhan_expiry} months", time()));
	$trade_no=date("YmdHis").rand(111,999);
	if($kind==2){
		$need=addslashes($conf['fenzhan_price2']);
	}else{
		$need=addslashes($conf['fenzhan_price']);
	}
	if($need==0){
		\lib\CaptchaVerify::check('free', $conf, $cookiesid, $clientip);
		$keywords=$conf['keywords'];
		$description=$conf['description'];
		if($islogin2==1){
			$sql="UPDATE `pre_site` SET `power`=:power,`domain`=:domain,`sitename`=:sitename,`title`=:title,`keywords`=:keywords,`description`=:description,`endtime`=:endtime WHERE `zid`=:zid";
			$data = [':power'=>$kind, ':domain'=>$domain, ':sitename'=>$name, ':title'=>$conf['title'], ':keywords'=>$keywords, ':description'=>$description, ':endtime'=>$endtime, ':zid'=>$userrow['zid']];
			$DB->exec($sql, $data);
			$zid=$userrow['zid'];
		}else{
			$sql="INSERT INTO `pre_site` (`upzid`,`power`,`domain`,`domain2`,`user`,`pwd`,`rmb`,`qq`,`reg_ip`,`sitename`,`title`,`keywords`,`description`,`addtime`,`endtime`,`status`) VALUES (:upzid, :power, :domain, NULL, :user, :pwd, :rmb, :qq, :reg_ip, :sitename, :title, :keywords, :description, NOW(), :endtime, 1)";
			$data = [':upzid'=>$siterow['zid']?$siterow['zid']:0, ':power'=>$kind, ':domain'=>$domain, ':user'=>$user, ':pwd'=>$pwd, ':rmb'=>'0.00', ':qq'=>$qq, ':reg_ip'=>$clientip, ':sitename'=>$name, ':title'=>$conf['title'], ':keywords'=>$keywords, ':description'=>$description, ':endtime'=>$endtime];
			$DB->exec($sql, $data);
			$zid = $DB->lastInsertId();
		}
		if($zid){
			$_SESSION['newzid']=$zid;
			unset($_SESSION['addsalt']);
			if(!$islogin2)$DB->exec("UPDATE `pre_orders` SET `userid`='". $zid."' WHERE `userid`='". $cookiesid."'");
			$DB->exec("UPDATE `pre_orders` SET `zid`='". $zid."' WHERE `userid`='". $zid."'");
			exit('{"code":1,"msg":"开通分站成功","zid":"'.$zid.'"}');
		}else{
			exit('{"code":-1,"msg":"开通分站失败！'.$DB->error().'"}');
		}
	}else{
		if($islogin2==1){
			$input='update|'.$userrow['zid'].'|'. $kind.'|'. $domain.'|'. $name.'|'. $endtime;
		}else{
			$input='add|'.$kind.'|'.$domain.'|'.$user.'|'.$pwd.'|'.$name.'|'.$qq.'|'.$endtime;
		}
		$sql="INSERT INTO `pre_pay` (`trade_no`,`tid`,`zid`,`input`,`num`,`name`,`money`,`ip`,`userid`,`addtime`,`status`) VALUES (:trade_no, :tid, :zid, :input, :num, :name, :money, :ip, :userid, NOW(), 0)";
		$data = [':trade_no'=>$trade_no, ':tid'=>-2, ':zid'=>$siterow['zid']?$siterow['zid']:1, ':input'=>$input, ':num'=>1, ':name'=>'自助开通分站', ':money'=>$need, ':ip'=>$clientip, ':userid'=>$cookiesid];
		if($DB->exec($sql, $data)){
			unset($_SESSION['addsalt']);
			exit('{"code":0,"msg":"提交订单成功！","trade_no":"'.$trade_no.'","need":"'.$need.'","pay_alipay":"'.$conf['alipay_api'].'","pay_wxpay":"'.$conf['wxpay_api'].'","pay_qqpay":"'.$conf['qqpay_api'].'","pay_types":'.json_encode(payplugin_types($conf), JSON_UNESCAPED_UNICODE).',"pay_rmb":"'.$islogin2.'","user_rmb":"'.$userrow['rmb'].'"}');
		}else{
			exit('{"code":-1,"msg":"提交订单失败！'.$DB->error().'"}');
		}
	}
break;
case 'up_price':
	if(!$islogin2)exit('{"code":-1,"msg":"未登录"}');
	unset($islogin2);
	$price_obj = new \lib\Price($userrow['zid'],$userrow);
	$up=intval($_POST['up']);
	if($up<=0)exit('{"code":-1,"msg":"输入值不正确"}');
	$sql=$DB->query("select * from pre_tools where active=1");
	$data=array();
	while($row=$sql->fetch()){
		if($row['price']==0){
			continue;
		}
		if(strpos($row['name'],'免费')!==false){
			continue;
		}
		$price_obj->setToolInfo($row['tid'],$row);
		$price = $price_obj->getToolPrice($tid);
		$a=(float)$up/100;
		$data[$row['tid']]['price']=round($price*($a+1),2);
	}
	$array_data=serialize($data);
	$DB->exec("update `pre_site` set `price`=:price where zid=:zid", [':price'=>$array_data, ':zid'=>$userrow['zid']]);
	exit('{"code":0}');
break;
case 'create_url':
	if(!$islogin2)exit('{"code":-1,"msg":"未登录"}');
	$force = trim(daddslashes($_GET['force']));
	if(!$userrow['domain'])exit('{"code":-1,"msg":"当前分站还未绑定域名"}');
	$url = 'http://'.$userrow['domain'].'/';
	if($conf['fanghong_api']){
    	if($force==1){
    		$turl = fanghongdwz($url,true);
    	}else{
    		$turl = fanghongdwz($url);
    	}
    	if(!empty($userrow['domain2'])){
    		$url2 = 'http://'.$userrow['domain2'].'/';
    		if($force==1){
    			$turl2 = fanghongdwz($url2,true);
    		}else{
    			$turl2 = fanghongdwz($url2);
    		}
    	}
    	if($turl == $url){
    		$result = array('code'=>-1, 'msg'=>'生成失败，请联系站长更换接口');
    	}elseif(strpos($turl,'/') || strpos($turl2,'/')){
    		$result = array('code'=>0, 'msg'=>'succ', 'url'=>$turl, 'url2'=>$turl2);
    	}else{
    		$result = array('code'=>-1, 'msg'=>'生成失败：'.$turl);
    	}
	}else{
	   	$result = array('code'=>-1, 'msg'=>'站长未开启'); 
	}
	exit(json_encode($result));
break;
case 'qiandao':
	if(!$islogin2)exit('{"code":-1,"msg":"未登录"}');
	if(!$conf['qiandao_reward'])exit('{"code":-1,"msg":"当前站点未开启签到功能"}');
	if(!isset($_SESSION['isqiandao']) || $_SESSION['isqiandao']!=$userrow['zid'])exit('{"code":-1,"msg":"校验失败，请刷新页面重试"}');
	$day = date("Y-m-d");
	$lastday = date("Y-m-d",strtotime("-1 day"));
	
	if ($DB->getRow("SELECT * FROM pre_qiandao WHERE zid=:zid AND date=:date ORDER BY id DESC LIMIT 1", [':zid'=>$userrow['zid'], ':date'=>$day])) {
		exit('{"code":-1,"msg":"今天已经签到过了, 明天在来吧！"}');
	}
	if ($conf['qiandao_limitip']==1 && $DB->getRow("SELECT * FROM pre_qiandao WHERE ip=:ip AND date=:date ORDER BY id DESC LIMIT 1", [':ip'=>$clientip, ':date'=>$day])) {
		exit('{"code":-1,"msg":"您的IP今天已经签到过了，明天在来吧！"}');
	}
	if ($row = $DB->getRow("SELECT * FROM pre_qiandao WHERE zid=:zid AND date=:date ORDER BY id DESC LIMIT 1", [':zid'=>$userrow['zid'], ':date'=>$lastday])) {
		$continue = qiandao_continue_of($row)+1;
	}else{
		$continue = 1;
	}
	if($continue > $conf['qiandao_day']) $continue = $conf['qiandao_day'];
	$reward = $conf['qiandao_reward'];
	if(strpos($reward,'|')){
		$reward = explode('|',$reward);
		$reward = $reward[$userrow['power']];
		if(!$reward)exit('{"code":-1,"msg":"未配置好签到奖励余额初始值"}');
	}
	if($conf['qiandao_mult']>0){
		for($i=1;$i<$continue;$i++){
			$reward *= $conf['qiandao_mult'];
		}
	}
	$reward = round($reward,2);
	$qiandao_col = qiandao_continue_col();
	$sql="INSERT INTO `pre_qiandao` (`zid`,`qq`,`reward`,`date`,`time`,{$qiandao_col},`ip`) VALUES (:zid, :qq, :reward, :date, :time, :continue_days, :ip)";
	$params = [
		':zid' => $userrow['zid'],
		':qq' => $userrow['qq'],
		':reward' => $reward,
		':date' => $day,
		':time' => $date,
		':continue_days' => $continue,
		':ip' => $clientip
	];
	// 原子签到：依赖 (zid,date) 唯一索引，重复/并发签到时 INSERT 必然失败，不会重复发钱
	$inserted = $DB->exec($sql, $params);
	if($inserted){
		unset($_SESSION['isqiandao']);
		changeUserMoney($userrow['zid'], $reward, true, '赠送', '您今天签到获得了'.$reward.'元奖励');
		// 签到场景自动发券（连续签到天数作为规则条件；失败不影响签到结果）
		$coupon_num = 0;
		try {
			$couponSrv = new \lib\Coupon();
			$coupon_num = intval($couponSrv->trigger(\lib\Coupon::SCENE_SIGNIN, intval($userrow['zid']), intval($userrow['zid']), array('continue_days' => intval($continue))));
		} catch (Exception $e) {
			$coupon_num = 0;
		}
		$coupon_tip = $coupon_num > 0 ? ('，并获得了'.$coupon_num.'张优惠券') : '';
		$result = array('code'=>0, 'msg'=>'签到成功，获得'.$reward.'元现金奖励！'.$coupon_tip, 'continue_days'=>$continue, 'coupon_num'=>$coupon_num);
	}else{
		// 唯一键冲突说明今天已签到（并发场景），给出与前置检查一致的提示
		$err = $DB->error();
		if (stripos(strval($err), 'duplicate') !== false) {
			$result = array('code'=>-1, 'msg'=>'今天已经签到过了, 明天在来吧！');
		} else {
			$result = array('code'=>-1, 'msg'=>'签到失败'.$err);
		}
	}
	exit(json_encode($result));
break;
case 'qdcount':
	if(!$islogin2)exit('{"code":-1,"msg":"未登录"}');
	$day=date("Y-m-d");
	$lastday = date("Y-m-d",strtotime("-1 day"));
	$count1=$DB->getColumn("SELECT count(*) FROM pre_qiandao WHERE date=:date", [':date'=>$day]);
	$count2=$DB->getColumn("SELECT count(*) FROM pre_qiandao WHERE date=:date", [':date'=>$lastday]);
	$count3=$DB->getColumn("SELECT count(*) FROM pre_qiandao");
	$rewardcount=$DB->getColumn("SELECT sum(reward) FROM pre_qiandao WHERE zid=:zid", [':zid'=>$userrow['zid']]);
	$result=array("count1"=>$count1,"count2"=>$count2,"count3"=>$count3,"rewardcount"=>round($rewardcount,2));
	exit(json_encode($result));
break;
case 'msg':
	if(!$islogin2)exit('{"code":-1,"msg":"未登录"}');
	if($userrow['power']==2){
		$type = '0,2,4';
	}elseif($userrow['power']==1){
		$type = '0,2,3';
	}else{
		$type = '0,1';
	}
	$msgread = trim($userrow['msgread'],',');
	$myzid = intval($userrow['zid']);
	// 可见范围：广播公告(type匹配) + 定向给我的私信(touid=我)
	$scope = "type IN ($type) AND active=1";
	// 将逗号分隔的ID转为数组，用于IN子句的参数绑定
	$id_arr = array_filter(explode(',', $msgread));
	$unread = empty($id_arr) ? '' : 'id NOT IN ('.rtrim(str_repeat('?,', count($id_arr)), ',').') AND ';
	$params = $id_arr;
	$params[] = $myzid;
	$sql = "SELECT count(*) FROM pre_message WHERE $unread ($scope) AND (touid=0 OR touid=?)";
	$count = $DB->getColumn($sql, $params);
	$count2=$DB->getColumn("SELECT count(*) FROM pre_workorder WHERE zid=:zid AND status=1", [':zid'=>$userrow['zid']]);
	$thtime=date("Y-m-d").' 00:00:00';
	$income_today=$DB->getColumn("SELECT sum(point) FROM pre_points WHERE zid=:zid AND action='提成' AND addtime>:thtime", [':zid'=>$userrow['zid'], ':thtime'=>$thtime]);
	exit('{"code":0,"count":'.$count.',"count2":'.$count2.',"income_today":"'.round($income_today,2).'"}');
break;
case 'msginfo':
	if(!$islogin2)exit('{"code":-1,"msg":"未登录"}');
	if($userrow['power']==2){
		$type = array(0,2,4);
	}elseif($userrow['power']==1){
		$type = array(0,2,3);
	}else{
		$type = array(0,1);
	}
	$id=intval($_GET['id']);
	$row=$DB->getRow("SELECT * FROM pre_message WHERE id=:id AND active=1 AND revoked=0 LIMIT 1", [':id'=>$id]);
	if(!$row)
		exit('{"code":-1,"msg":"当前消息不存在或已被撤回！"}');
	$myzid=intval($userrow['zid']);
	$touid=intval($row['touid']);
	// 定向私信：仅目标用户可见；广播公告：按 type 权限
	if($touid>0){
		if($touid!==$myzid) exit('{"code":-1,"msg":"你没有权限查看此消息内容"}');
	}elseif(!in_array($row['type'],$type))
		exit('{"code":-1,"msg":"你没有权限查看此消息内容"}');
	if(!in_array($id,explode(',',$userrow['msgread']))){
		$msgread_n = $userrow['msgread'].$id.',';
		$DB->exec("UPDATE pre_message SET count=count+1 WHERE id=:id", [':id'=>$id]);
		$DB->exec("UPDATE pre_site SET msgread=:msgread WHERE zid=:zid", [':msgread'=>$msgread_n, ':zid'=>$userrow['zid']]);
	}
	$result=array("code"=>0,"msg"=>"succ","title"=>$row['title'],"type"=>$row['type'],"content"=>$row['content'],"date"=>$row['addtime']);
	exit(json_encode($result));
break;
case 'recharge':
	if(!$islogin2)exit('{"code":-1,"msg":"未登录"}');
	$value=daddslashes($_GET['value']);
	$trade_no=date("YmdHis").rand(111,999);
	if(!is_numeric($value) || !preg_match('/^[0-9.]+$/', $value))exit('{"code":-1,"msg":"提交参数错误！"}');
	if($conf['recharge_min']>0 && $value<$conf['recharge_min'])exit('{"code":-1,"msg":"最低充值'.$conf['recharge_min'].'元！"}');
	\lib\CaptchaVerify::check('recharge', $conf, $userrow ? $userrow['zid'] : '', $clientip);
	$sql="INSERT INTO `pre_pay` (`trade_no`,`tid`,`input`,`name`,`money`,`ip`,`addtime`,`status`) VALUES (:trade_no, :tid, :input, :name, :money, :ip, NOW(), 0)";
	$data=[':trade_no'=>$trade_no, ':tid'=>-1, ':input'=>(string)$userrow['zid'], ':name'=>'在线充值余额', ':money'=>$value, ':ip'=>$clientip];
	if($DB->exec($sql, $data)){
		exit('{"code":0,"msg":"提交订单成功！","trade_no":"'.$trade_no.'","money":"'.$value.'","name":"在线充值余额"}');
	}else{
		exit('{"code":-1,"msg":"提交订单失败！'.$DB->error().'"}');
	}
break;
case 'setClass':
	if(!$islogin2)exit('{"code":-1,"msg":"未登录"}');
	$cid=intval($_GET['cid']);
	$active=intval($_GET['active']);
	$classhide = explode(',',$userrow['class']);
	if($active == 1 && in_array($cid, $classhide)){
		$classhide = array_diff($classhide, array($cid));
	}elseif($active == 0 && !in_array($cid, $classhide)){
		$classhide[] = $cid;
	}
	$class = implode(',',$classhide);
	$DB->exec("UPDATE `pre_site` SET `class`=:class WHERE zid=:zid", [':class'=>$class, ':zid'=>$userrow['zid']]);
	exit('{"code":0}');
break;
case 'uploadimg':
	if(!$islogin2)exit('{"code":-1,"msg":"未登录"}');
	if(!$conf['workorder_pic'])exit('{"code":-1,"msg":"未开启上传图片功能"}');
	if($_POST['do']=='upload'){
		// 检查上传错误
		if($_FILES['file']['error'] !== UPLOAD_ERR_OK) {
			exit('{"code":-1,"msg":"上传失败，错误码：'.$_FILES['file']['error'].'"}');
		}
		$tmp_name = $_FILES['file']['tmp_name'];
		
		// 大小限制2MB
		$max_size = 2 * 1024 * 1024;
		if($_FILES['file']['size'] > $max_size) {
			exit('{"code":-1,"msg":"文件大小不能超过2MB！"}');
		}
		
		// 严格检测真实图片类型（防止伪造）
		// 服务器未启用 exif 扩展，不能直接调用 exif_imagetype()，统一走 detect_image_type()
		$image_type = detect_image_type($tmp_name);
		$allowed_types = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP, IMAGETYPE_BMP];
		if(!in_array($image_type, $allowed_types, true)) {
			exit('{"code":-1,"msg":"只允许上传 JPG、PNG、GIF、WEBP、BMP 格式的真实图片"}');
		}
		
		// 保持原逻辑：使用MD5重命名，扩展名固定为.png
		$filename = md5_file($tmp_name) . '.png';
		$fileurl = 'assets/img/workorder/' . $filename;
		$dest = ROOT . $fileurl;
		
		if(move_uploaded_file($tmp_name, $dest)) {
			exit('{"code":0,"msg":"succ","url":"'.$fileurl.'"}');
		}else{
			exit('{"code":-1,"msg":"移动文件失败，请检查目录权限"}');
		}
	}
	exit('{"code":-1,"msg":"null"}');
	break;
case 'usekm':
	if(!$islogin2)exit('{"code":-1,"msg":"未登录"}');
	if(!$conf['fenzhan_jiakuanka'])exit('{"code":-1,"msg":"未开启使用加款卡功能"}');
	$km=trim(daddslashes($_POST['km']));
	$myrow=$DB->getRow("SELECT * FROM pre_kms WHERE km=:km LIMIT 1", [':km'=>$km]);
	if(!$myrow)
	{
		exit('{"code":-1,"msg":"此卡密不存在！"}');
	}
	elseif($myrow['status']==1){
		exit('{"code":-1,"msg":"此卡密已被使用！"}');
	}
	$money = $myrow['money'];
	// 并发修复：原子抢占 + 加款纳入同一事务；execRows()===1 才算真正抢到卡密
	// （exec() 传参数组时恒返回 bool，影响 0 行也为 true，会导致并发重复加款）
	$DB->beginTransaction();
	try {
		$affected = $DB->execRows("UPDATE `pre_kms` SET `status`=1, `zid`=:zid, `usetime`=:usetime WHERE `kid`=:kid AND `status`=0", [':zid'=>$userrow['zid'], ':usetime'=>$date, ':kid'=>$myrow['kid']]);
		if ($affected !== 1) {
			$DB->rollBack();
			exit('{"code":-1,"msg":"此卡密已被使用！"}');
		}
		$rs = changeUserMoney($userrow['zid'], $money, true, '充值', '你使用加款卡充值了'.$money.'元余额');
		if (!$rs) { $DB->rollBack(); exit('{"code":-1,"msg":"充值失败"}'); }
		$DB->commit();
	} catch (\Throwable $e) {
		try { $DB->rollBack(); } catch (\Throwable $e2) {}
		exit('{"code":-1,"msg":"充值失败"}');
	}
	// 事务提交后再发通知，避免回滚后产生幽灵消息
	notify_push('recharge', array(
		'uid' => $userrow['zid'], 'zid' => $userrow['zid'],
		'username' => $userrow['user'], 'money' => $money,
		'email' => $userrow['email'] ?? '', 'phone' => $userrow['phone'] ?? '',
	));
	exit('{"code":0,"msg":"成功充值'.$money.'元余额！"}');
break;

// 统一通知中心 · 短信验证码接口
case 'sendSmsCode':
    $phone = daddslashes(trim($_POST['phone'] ?? ''));
    $scene = daddslashes(trim($_POST['scene'] ?? ''));
    $allowed = array('register','login','findpass','changebind','reset','query','verifycode');
    if (!in_array($scene, $allowed)) exit('{"code":-1,"msg":"未知验证码场景"}');
    \lib\CaptchaVerify::check('sms', $conf, $userrow ? $userrow['zid'] : '', $clientip);
    if (!class_exists('\\lib\\SmsCode', false)) require_once ROOT . 'includes/lib/SmsCode.php';
    $result = \lib\SmsCode::send($phone, $scene, $userrow ? $userrow['zid'] : 0);
    exit(json_encode($result, JSON_UNESCAPED_UNICODE));
break;

// 短信验证码登录（手机号 + 短信验证码）
case 'smsLogin':
    if (empty($conf['sms_login_open'])) {
        exit('{"code":-1,"msg":"短信登录未开放"}');
    }
    $phone = daddslashes(trim($_POST['phone'] ?? ''));
    $code  = daddslashes(trim($_POST['code'] ?? ''));
    if (empty($phone) || empty($code)) exit('{"code":-1,"msg":"请填写完整信息"}');
    if (!preg_match('/^1[3-9]\d{9}$/', $phone)) exit('{"code":-1,"msg":"手机号格式不正确"}');
    if (!class_exists('\\lib\\SmsCode', false)) require_once ROOT . 'includes/lib/SmsCode.php';
    $verify = \lib\SmsCode::verify($phone, 'login', $code);
    if ($verify['code'] != 0) exit(json_encode($verify, JSON_UNESCAPED_UNICODE));

    $user = $DB->getRow("SELECT * FROM pre_site WHERE phone=:phone LIMIT 1", [':phone' => $phone]);
    if (!$user) exit('{"code":-1,"msg":"该手机号未绑定账号"}');
    if ($user['status'] == 0) exit('{"code":-1,"msg":"您的账号已被封禁"}');

    $session = md5($user['user'] . $user['pwd'] . $password_hash);
    $token = authcode($user['zid'] . "\t" . $session, 'ENCODE', SYS_KEY);
    $expiretime = time() + 604800;
    $DB->exec("UPDATE pre_site SET lasttime=NOW() WHERE zid=:zid", [':zid' => $user['zid']]);
    if (!empty($_POST['isCheck'])) {
        setcookie('user_token', $token, $expiretime, '/', '', false, true);
    } else {
        setcookie('user_token', $token, 0, '/', '', false, true);
    }
    // 登录提醒：统一通知中心（短信/邮件按账号配置的节流时长分别判断）
    send_login_notify($DB, $user['zid'], '短信验证码', $clientip);
    // 异常登录提醒（异地IP，统一通知中心，默认关闭按需开启）
    $_curip = $GLOBALS['clientip'] ?? ($_SERVER['REMOTE_ADDR'] ?? '');
    if (function_exists('notify_push') && !empty($user['reg_ip']) && $user['reg_ip'] != $_curip) {
        notify_push('login_alert', array(
            'uid' => $user['zid'], 'zid' => $user['zid'], 'username' => $user['user'],
            'time' => date('Y-m-d H:i:s'), 'ip' => $_curip,
            'email' => $user['email'] ?? '', 'phone' => $phone,
        ));
    }
    exit('{"code":0,"msg":"登录成功"}');
break;

case 'verifySmsCode':
    $phone = daddslashes(trim($_POST['phone'] ?? ''));
    $scene = daddslashes(trim($_POST['scene'] ?? ''));
    $code  = daddslashes(trim($_POST['code'] ?? ''));
    if (!class_exists('\\lib\\SmsCode', false)) require_once ROOT . 'includes/lib/SmsCode.php';
    $result = \lib\SmsCode::verify($phone, $scene, $code, false);
    exit(json_encode($result, JSON_UNESCAPED_UNICODE));
break;

// 邮箱系统用户接口

case 'sendEmailCode':
    $email = daddslashes(trim($_POST['email']));
    $scene = daddslashes(trim($_POST['scene']));
    
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        exit('{"code":-1,"msg":"邮箱格式不正确"}');
    }
    
    if ($scene == 'register' && empty($conf['email_reg_open'])) {
        exit('{"code":-1,"msg":"邮箱注册未开放"}');
    }
    if ($scene == 'login' && empty($conf['email_login_open'])) {
        exit('{"code":-1,"msg":"邮箱登录未开放"}');
    }
    
    \lib\CaptchaVerify::check('email', $conf, $userrow ? $userrow['zid'] : '', $clientip);
    
    $result = \lib\MailSystem::sendCode($email, $scene, $userrow ? $userrow['zid'] : 0);
    exit(json_encode($result));
break;

case 'emailReg':
    if (empty($conf['email_reg_open'])) {
        exit('{"code":-1,"msg":"邮箱注册未开放"}');
    }
    
    $email = daddslashes(trim($_POST['email']));
    $code = daddslashes(trim($_POST['code']));
    $user = daddslashes(trim($_POST['user']));
    $pass = daddslashes(trim($_POST['pass']));
    $pass2 = daddslashes(trim($_POST['pass2']));
    $qq = daddslashes(trim($_POST['qq']));
    
    if (empty($email) || empty($code) || empty($user) || empty($pass) || empty($pass2) || empty($qq)) {
        exit('{"code":-1,"msg":"请填写完整信息"}');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        exit('{"code":-1,"msg":"邮箱格式不正确"}');
    }
    if (strlen($user) < 3 || strlen($user) > 20) {
        exit('{"code":-1,"msg":"用户名长度3-20位"}');
    }
    if (strlen($pass) < 6) {
        exit('{"code":-1,"msg":"密码至少6位"}');
    }
    if ($pass !== $pass2) {
        exit('{"code":-1,"msg":"两次密码不一致"}');
    }
    if (!preg_match('/^[0-9]{5,11}$/', $qq)) {
        exit('{"code":-1,"msg":"QQ格式不正确"}');
    }
    
    $verify = \lib\MailSystem::verifyCode($email, 'register', $code);
    if ($verify['code'] != 0) {
        exit(json_encode($verify));
    }
    
    $exists = $DB->getRow("SELECT zid FROM pre_site WHERE user=:user LIMIT 1", [':user' => $user]);
    if ($exists) {
        exit('{"code":-1,"msg":"该用户名已被注册"}');
    }
    
    $exists = $DB->getRow("SELECT zid FROM pre_site WHERE email=:email LIMIT 1", [':email' => $email]);
    if ($exists) {
        exit('{"code":-1,"msg":"该邮箱已被注册"}');
    }
    
    $sds = $DB->exec("INSERT INTO pre_site (upzid, user, pwd, email, email_verify, qq, power, domain, rmb, pay, sitename, title, description, keywords, fk_open, addtime) VALUES (0, :user, :pwd, :email, 1, :qq, 0, NULL, 0, 0, NULL, NULL, NULL, NULL, 1, NOW())", [
        ':user' => $user,
        ':pwd' => getMd5Pwd($pass, $user),
        ':email' => $email,
        ':qq' => $qq
    ]);
    
    if ($sds) {
		\lib\MailSystem::clearCode('register');
        exit('{"code":0,"msg":"注册成功，请登录"}');
    } else {
        exit('{"code":-1,"msg":"注册失败，请重试"}');
    }
break;

case 'emailLogin':
    if (empty($conf['email_login_open'])) {
        exit('{"code":-1,"msg":"邮箱登录未开放"}');
    }
    
    $email = daddslashes(trim($_POST['email']));
    $code = daddslashes(trim($_POST['code']));
    
    if (empty($email) || empty($code)) {
        exit('{"code":-1,"msg":"请填写完整信息"}');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        exit('{"code":-1,"msg":"邮箱格式不正确"}');
    }
    
    $verify = \lib\MailSystem::verifyCode($email, 'login', $code);
    if ($verify['code'] != 0) {
        exit(json_encode($verify));
    }
    
    $user = $DB->getRow("SELECT * FROM pre_site WHERE email=:email LIMIT 1", [':email' => $email]);
    if (!$user) {
        exit('{"code":-1,"msg":"该邮箱未注册"}');
    }
    if ($user['status'] == 0) {
        exit('{"code":-1,"msg":"您的账号已被封禁"}');
    }
    
    $session = md5($user['user'] . $user['pwd'] . $password_hash);
    $token = authcode($user['zid'] . "\t" . $session, 'ENCODE', SYS_KEY);
    $expiretime = time() + 604800;
    $DB->exec("UPDATE pre_site SET lasttime=NOW() WHERE zid=:zid", [':zid' => $user['zid']]);
    
    if (!empty($_POST['isCheck'])) {
        setcookie('user_token', $token, $expiretime, '/', '', false, true);
    } else {
        setcookie('user_token', $token, 0, '/', '', false, true);
    }
    
    \lib\MailSystem::clearCode('login');
    // 登录提醒：统一通知中心（短信/邮件按账号配置的节流时长分别判断）
    send_login_notify($DB, $user['zid'], '邮箱验证码', $clientip);
    // 异常登录提醒（异地IP，统一通知中心，默认关闭按需开启）
    $_curip = $GLOBALS['clientip'] ?? ($_SERVER['REMOTE_ADDR'] ?? '');
    if (function_exists('notify_push') && !empty($user['reg_ip']) && $user['reg_ip'] != $_curip) {
        notify_push('login_alert', array(
            'uid' => $user['zid'], 'zid' => $user['zid'], 'username' => $user['user'],
            'time' => date('Y-m-d H:i:s'), 'ip' => $_curip,
            'email' => $email, 'phone' => $user['phone'] ?? '',
        ));
    }
    exit('{"code":0,"msg":"登录成功"}');
break;

case 'changeEmail':
    if ($islogin2 != 1) {
        exit('{"code":-1,"msg":"请先登录"}');
    }
    
    $new_email = daddslashes(trim($_POST['new_email']));
    $new_code = daddslashes(trim($_POST['new_code']));
    $csrf_token = $_POST['csrf_token'];
    
    if (!checkRefererHost() || $_SERVER['HTTP_X_REQUESTED_WITH'] != 'XMLHttpRequest') {
        exit('{"code":-1,"msg":"CSRF ERROR"}');
    }
    if ($csrf_token != $_SESSION['csrf_token']) {
        exit('{"code":-1,"msg":"CSRF Token Error!"}');
    }
    
    if (empty($new_email) || empty($new_code)) {
        exit('{"code":-1,"msg":"请填写完整信息"}');
    }
    if (!filter_var($new_email, FILTER_VALIDATE_EMAIL)) {
        exit('{"code":-1,"msg":"新邮箱格式不正确"}');
    }
    
    $verify_new = \lib\MailSystem::verifyCode($new_email, 'changebind', $new_code);
    if ($verify_new['code'] != 0) {
        exit(json_encode($verify_new));
    }
    
    $exists = $DB->getRow("SELECT zid FROM pre_site WHERE email=:email AND zid!=:zid LIMIT 1", [':email' => $new_email, ':zid' => $userrow['zid']]);
    if ($exists) {
        exit('{"code":-1,"msg":"该邮箱已被其他账号绑定"}');
    }
    
    $DB->exec("UPDATE pre_site SET email=:email, email_verify=1, email_verify_time=NOW() WHERE zid=:zid", [
        ':email' => $new_email,
        ':zid' => $userrow['zid']
    ]);
    
    exit('{"code":0,"msg":"邮箱修改成功"}');
break;
case 'unbindEmail':
    if ($islogin2 != 1) {
        exit('{"code":-1,"msg":"请先登录"}');
    }

    $password = $_POST['password'] ?? '';
    if (!checkRefererHost() || $_SERVER['HTTP_X_REQUESTED_WITH'] != 'XMLHttpRequest') {
        exit('{"code":-1,"msg":"CSRF ERROR"}');
    }

    if (empty($userrow['email'])) {
        exit('{"code":-1,"msg":"您当前未绑定邮箱"}');
    }

    // 验证登录密码
    if (empty($password)) {
        exit('{"code":-1,"msg":"请输入登录密码验证身份"}');
    }
    if ($userrow['pwd'] !== $password) {
        exit('{"code":-1,"msg":"密码验证失败"}');
    }

    $DB->exec("UPDATE pre_site SET email=NULL, email_verify=0, email_verify_time=NULL WHERE zid=:zid", [
        ':zid' => $userrow['zid']
    ]);

    exit('{"code":0,"msg":"邮箱解绑成功"}');
break;
case 'changePhone':
    if ($islogin2 != 1) {
        exit('{"code":-1,"msg":"请先登录"}');
    }

    $new_phone = daddslashes(trim($_POST['new_phone'] ?? ''));
    $sms_code = daddslashes(trim($_POST['sms_code'] ?? ''));
    $csrf_token = $_POST['csrf_token'] ?? '';

    if (!checkRefererHost() || ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') != 'XMLHttpRequest') {
        exit('{"code":-1,"msg":"CSRF ERROR"}');
    }
    if ($csrf_token != ($_SESSION['csrf_token'] ?? '')) {
        exit('{"code":-1,"msg":"CSRF Token Error!"}');
    }

    if (empty($new_phone) || empty($sms_code)) {
        exit('{"code":-1,"msg":"请填写完整信息"}');
    }
    if (!preg_match('/^1[3-9]\d{9}$/', $new_phone)) {
        exit('{"code":-1,"msg":"手机号格式不正确"}');
    }

    // 校验 changebind 场景短信验证码（MC 现有模板 binding_remind/send_code，不新增模板）
    if (!class_exists('\\lib\\SmsCode', false)) require_once ROOT . 'includes/lib/SmsCode.php';
    $verify = \lib\SmsCode::verify($new_phone, 'changebind', $sms_code);
    if (!is_array($verify) || intval(isset($verify['code']) ? $verify['code'] : -1) !== 0) {
        exit(json_encode(isset($verify) && is_array($verify) ? $verify : array('code' => -1, 'msg' => '短信验证码错误或已过期'), JSON_UNESCAPED_UNICODE));
    }

    // 手机号唯一性校验
    $exists = $DB->getRow("SELECT zid FROM pre_site WHERE phone=:phone AND zid!=:zid LIMIT 1", array(':phone' => $new_phone, ':zid' => $userrow['zid']));
    if ($exists) {
        exit('{"code":-1,"msg":"该手机号已被其他账号绑定"}');
    }

    $DB->exec("UPDATE pre_site SET phone=:phone WHERE zid=:zid", array(':phone' => $new_phone, ':zid' => $userrow['zid']));

    exit('{"code":0,"msg":"手机号绑定成功"}');
break;
case 'unbindPhone':
    if ($islogin2 != 1) {
        exit('{"code":-1,"msg":"请先登录"}');
    }

    $password = $_POST['password'] ?? '';
    if (!checkRefererHost() || ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') != 'XMLHttpRequest') {
        exit('{"code":-1,"msg":"CSRF ERROR"}');
    }

    if (empty($userrow['phone'])) {
        exit('{"code":-1,"msg":"您当前未绑定手机号"}');
    }
    if (empty($password)) {
        exit('{"code":-1,"msg":"请输入登录密码验证身份"}');
    }
    if ($userrow['pwd'] !== $password) {
        exit('{"code":-1,"msg":"密码验证失败"}');
    }

    $DB->exec("UPDATE pre_site SET phone=NULL WHERE zid=:zid", array(':zid' => $userrow['zid']));

    exit('{"code":0,"msg":"手机号解绑成功"}');
break;

// 找回密码：手机号/邮箱验证（QQ走扫码，见 findpwd.php）
case 'findpwdSend':
    $type = isset($_POST['type']) ? daddslashes(trim($_POST['type'])) : '';
    $value = isset($_POST['value']) ? daddslashes(trim($_POST['value'])) : '';
    $acc = findpwd_resolve_account($DB, $type, $value);
    if($acc['code']!=0) exit(json_encode($acc, JSON_UNESCAPED_UNICODE));
    if(intval($acc['row']['status'])===0) exit('{"code":-1,"msg":"当前账号已被封禁"}');
    // 极验人机验证（找回场景按短信/邮件场景开关）
    if($type==='phone'){
        \lib\CaptchaVerify::check('sms', $conf, $acc['row']['zid'], $clientip);
        if(!class_exists('\\lib\\SmsCode', false)) require_once ROOT . 'includes/lib/SmsCode.php';
        $result = \lib\SmsCode::send($value, 'findpass', $acc['row']['zid']);
    }else{
        \lib\CaptchaVerify::check('email', $conf, $acc['row']['zid'], $clientip);
        $result = \lib\MailSystem::sendCode($value, 'findpass', $acc['row']['zid']);
    }
    exit(json_encode($result, JSON_UNESCAPED_UNICODE));
break;

case 'findpwdReset':
    $type = isset($_POST['type']) ? daddslashes(trim($_POST['type'])) : '';
    $value = isset($_POST['value']) ? daddslashes(trim($_POST['value'])) : '';
    $code = isset($_POST['code']) ? daddslashes(trim($_POST['code'])) : '';
    $newpwd = isset($_POST['newpwd']) ? trim($_POST['newpwd']) : '';
    $acc = findpwd_resolve_account($DB, $type, $value);
    if($acc['code']!=0) exit(json_encode($acc, JSON_UNESCAPED_UNICODE));
    $row = $acc['row'];
    if(intval($row['status'])===0) exit('{"code":-1,"msg":"当前账号已被封禁"}');
    if(empty($code) || empty($newpwd)) exit('{"code":-1,"msg":"请填写完整信息"}');
    if(strlen($newpwd)<6) exit('{"code":-1,"msg":"密码不能低于6位"}');
    // 校验验证码
    if($type==='phone'){
        if(!class_exists('\\lib\\SmsCode', false)) require_once ROOT . 'includes/lib/SmsCode.php';
        $verify = \lib\SmsCode::verify($value, 'findpass', $code);
    }else{
        $verify = \lib\MailSystem::verifyCode($value, 'findpass', $code);
    }
    if($verify['code']!=0) exit(json_encode($verify, JSON_UNESCAPED_UNICODE));
    // 重置密码（分站用户密码为明文存储）
    $DB->exec("UPDATE pre_site SET pwd=:pwd,lasttime=NOW() WHERE zid=:zid", array(':pwd'=>$newpwd, ':zid'=>$row['zid']));
    $session=md5($row['user'].$newpwd.$password_hash);
    $token=authcode("{$row['zid']}\t{$session}", 'ENCODE', SYS_KEY);
    setcookie('user_token', $token, time()+604800, '/', '', false, true);
    if(function_exists('notify_push')){
        notify_push('password_change', array(
            'uid'=>$row['zid'],'zid'=>$row['zid'],'username'=>$row['user'],
            'time'=>$date,'ip'=>$clientip,'email'=>$row['email']?:'','phone'=>$row['phone']?:'',
        ));
    }
    exit('{"code":0,"msg":"密码重置成功"}');
break;

// 保存找回密码验证方式开关（需登录 + CSRF）
case 'saveFindpwdSwitch':
    if(!$islogin2) exit('{"code":-1,"msg":"未登录"}');
    $csrf = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
    if(empty($_SESSION['csrf_token']) || $csrf !== $_SESSION['csrf_token']) exit('{"code":-1,"msg":"请求校验失败，请刷新重试"}');
    $fp = intval(isset($_POST['phone']) ? $_POST['phone'] : 0) ? 1 : 0;
    $fe = intval(isset($_POST['email']) ? $_POST['email'] : 0) ? 1 : 0;
    $fq = intval(isset($_POST['qq']) ? $_POST['qq'] : 0) ? 1 : 0;
    // 开关只能在已绑定的前提下开启
    if($fp && empty($userrow['phone'])) $fp = 0;
    if($fe && empty($userrow['email'])) $fe = 0;
    if($fq && empty($userrow['qq'])) $fq = 0;
    $DB->exec("UPDATE pre_site SET findpwd_phone=:fp, findpwd_email=:fe, findpwd_qq=:fq WHERE zid=:zid", array(':fp'=>$fp,':fe'=>$fe,':fq'=>$fq,':zid'=>$userrow['zid']));
    exit('{"code":0,"msg":"保存成功"}');
break;

// 保存登录提醒节流时长（需登录 + CSRF），0=不节流；限制 0~10080 分钟（7天）
case 'saveLoginNotifySwitch':
    if(!$islogin2) exit('{"code":-1,"msg":"未登录"}');
    $csrf = isset($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
    if(empty($_SESSION['csrf_token']) || $csrf !== $_SESSION['csrf_token']) exit('{"code":-1,"msg":"请求校验失败，请刷新重试"}');
    $smsInt = intval(isset($_POST['sms_interval']) ? $_POST['sms_interval'] : 60);
    $mailInt = intval(isset($_POST['mail_interval']) ? $_POST['mail_interval'] : 10);
    $smsInt = max(0, min(10080, $smsInt));
    $mailInt = max(0, min(10080, $mailInt));
    $DB->exec("UPDATE pre_site SET login_sms_notify_interval=:si, login_mail_notify_interval=:mi WHERE zid=:zid", array(':si'=>$smsInt, ':mi'=>$mailInt, ':zid'=>$userrow['zid']));
    exit('{"code":0,"msg":"保存成功"}');
break;

case 'gettool':
case 'getsubclass':
// 转发到主目录的ajax.php处理
$_GET['act'] = $act;
include('../ajax.php');
exit();
break;
default:
exit('{"code":-4,"msg":"No Act"}');
break;
}