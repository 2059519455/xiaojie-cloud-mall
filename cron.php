<?php
// 支付接口订单监控文件

if(preg_match('/Baiduspider/', $_SERVER['HTTP_USER_AGENT']))exit;
if(!isset($_SERVER['HTTP_USER_AGENT']))$_SERVER['HTTP_USER_AGENT']='Mozilla/5.0 (Windows NT 10.0) Safari/537.36';
include("./includes/common.php");

if (function_exists("set_time_limit"))
{
	@set_time_limit(0);
}
if (function_exists("ignore_user_abort"))
{
	@ignore_user_abort(true);
}

@header('Content-Type: text/html; charset=UTF-8');

if(empty($conf['cronkey']))exit("请先设置好监控密钥");
if($conf['cronkey']!=$_GET['key'])exit("监控密钥不正确");

if($_GET['do']=='mailqueue'){
    // 邮件队列消费
    require_once ROOT . 'includes/lib/MailSystem.php';
    $limit = isset($_GET['limit']) ? max(1, min(200, intval($_GET['limit']))) : 50;
    try {
        $r = \lib\MailSystem::processQueue($limit);
        exit('邮件队列处理完成：成功 ' . intval($r['success']) . ' 封，失败 ' . intval($r['fail']) . ' 封');
    } catch (\Throwable $e) {
        exit('邮件队列处理异常：' . $e->getMessage());
    }
}

if($_GET['do']=='chatclean'){
    // 客服会话自动清理（独立任务）：超时自动关闭 + 清理已关闭会话及其消息
    // 与 daily 里的同段逻辑一致，单独监控这条可以按需提高频率 / 指定天数。
    require_once("./includes/chat_session_helper.php");
    $chat_closed = chat_autoclose_idle($DB, isset($conf['chat_autoclose']) ? intval($conf['chat_autoclose']) : 0);
    $auto_del = (isset($conf['chat_auto_delete']) && intval($conf['chat_auto_delete']) === 1) ? 1 : 0;
    $explicit  = (isset($_GET['days']) || isset($_GET['all'])) ? 1 : 0;
    $days = isset($_GET['days']) ? intval($_GET['days']) : (isset($conf['chat_delete_days']) ? intval($conf['chat_delete_days']) : 30);
    $all  = (isset($_GET['all']) && $_GET['all'] === '1') ? 1 : 0;
    if ($days < 0) $days = 0;
    if ($days > 3650) $days = 3650;
    // 配置里没填天数时按 30 天兜底，绝不小心把全部已关闭会话清空；
    // 想一次清干净必须显式带 &all=1
    if ($days <= 0 && !$all) $days = 30;
    if (!$auto_del && !$explicit) {
        exit('超时自动关闭完成 ' . $chat_closed . ' 个；后台未开启「自动删除过期聊天记录」，跳过清理。'
            . '如需强制执行请追加 &days=7 或 &all=1');
    }
    try {
        if ($all || $days === 0) {
            $m = $DB->exec("DELETE FROM shua_chat_message WHERE `session_id` IN (SELECT `id` FROM shua_chat_session WHERE `status`=0)");
            $s = $DB->exec("DELETE FROM shua_chat_session WHERE `status`=0");
        } else {
            $cut = date('Y-m-d H:i:s', strtotime('-' . $days . ' days'));
            $m = $DB->exec("DELETE FROM shua_chat_message WHERE `session_id` IN (SELECT `id` FROM shua_chat_session WHERE `status`=0 AND `last_msg_time` < ?)", [$cut]);
            $s = $DB->exec("DELETE FROM shua_chat_session WHERE `status`=0 AND `last_msg_time` < ?", [$cut]);
        }
    } catch (Exception $e) {
        exit('清理失败：' . $e->getMessage());
    }
    exit('客服会话自动清理完成：超时自动关闭 ' . $chat_closed . ' 个，删除已关闭会话 '
        . intval($s) . ' 个、消息 ' . intval($m) . ' 条（天数 ' . ($all ? '全部' : $days) . '）');
}

if($_GET['do']=='payhealth'){
	// 支付通道健康巡检 + 邮件告警 
	require_once ROOT . 'includes/lib/OptimizeHelper.php';
	\lib\OptimizeHelper::initTables($DB);
	// 短信告警（独立于邮件，失败不影响巡检主流程）
	$smsAlertCount = 0;
	$smsReady = false;
	try {
		require_once ROOT . 'includes/lib/SmsSender.php';
		$smsReady = true;
	} catch (\Throwable $e) {}

	$okCount = 0; $badCount = 0; $alertCount = 0; $details = [];
	$receiver = trim($conf['mail_recv'] ?? '');
	if ($receiver === '') $receiver = trim($conf['mail_name'] ?? ''); // 留空回退到发信邮箱账号

	$channels = \lib\OptimizeHelper::getCheckChannels($DB);
	if (empty($channels)) exit('未发现启用的支付通道（需配置 appurl 且 appswitch=1）');

	foreach ($channels as $ch) {
		$r = \lib\OptimizeHelper::checkChannel($ch);
		// 记录本次检查结果
		try {
			$DB->exec("INSERT INTO shua_pay_health (channel_id, plugin, channel_name, type, check_url, status, http_code, latency, error_msg, addtime)
			           VALUES (:cid,:plugin,:name,:type,:url,:status,:code,:latency,:err,NOW())", [
				':cid'=>$ch['id'], ':plugin'=>$ch['plugin'], ':name'=>$ch['name'], ':type'=>$ch['type'],
				':url'=>$r['check_url'], ':status'=>$r['status'], ':code'=>$r['http_code'],
				':latency'=>$r['latency'], ':err'=>$r['error_msg'],
			]);
		} catch (\Exception $e) {}

		// 判断是否状态翻转（上次与本次不同）→ 需要发送告警
		$prev = $DB->getColumn("SELECT status FROM shua_pay_health WHERE channel_id=:cid AND id<(SELECT MAX(id) FROM shua_pay_health WHERE channel_id=:cid2) ORDER BY id DESC LIMIT 1", [':cid'=>$ch['id'],':cid2'=>$ch['id']]);
		$prev = ($prev === false || $prev === null) ? null : intval($prev);

		if ($r['status'] == 0) {
			$badCount++;
			$needAlert = ($prev === null || $prev == 1) // 由正常转故障，或首次故障
				? true
				: \lib\OptimizeHelper::shouldAlert($DB, $ch['id'], 'down', 30);
			if ($needAlert && $receiver && filter_var($receiver, FILTER_VALIDATE_EMAIL)) {
				$subject = '【支付告警】' . ($conf['sitename'] ?? '商城') . ' - 支付通道异常：' . $ch['name'];
				$content = '<div style="font-family:Microsoft YaHei,sans-serif;font-size:14px;line-height:1.8;max-width:600px">'
					. '<h3 style="color:#dc2626">支付通道健康巡检告警</h3>'
					. '<p>系统检测到以下支付通道<strong style="color:#dc2626">异常</strong>：</p>'
					. '<table border="1" cellpadding="8" cellspacing="0" style="border-collapse:collapse;width:100%">'
					. '<tr><td>通道名称</td><td>' . htmlspecialchars($ch['name']) . '（' . htmlspecialchars($ch['plugin']) . '）</td></tr>'
					. '<tr><td>支付类型</td><td>' . htmlspecialchars($ch['type']) . '</td></tr>'
					. '<tr><td>探测地址</td><td>' . htmlspecialchars($r['check_url']) . '</td></tr>'
					. '<tr><td>HTTP状态</td><td>' . $r['http_code'] . '</td></tr>'
					. '<tr><td>响应时间</td><td>' . $r['latency'] . ' ms</td></tr>'
					. '<tr><td>错误信息</td><td style="color:#dc2626">' . htmlspecialchars($r['error_msg']) . '</td></tr>'
					. '<tr><td>检测时间</td><td>' . date('Y-m-d H:i:s') . '</td></tr>'
					. '</table><p style="color:#64748b;font-size:12px">本邮件由系统支付健康巡检自动发送，请勿直接回复。</p></div>';
				$sendRes = \lib\MailSystem::send($receiver, 'system', [], 0, $subject, $content);
				$sentOk = (isset($sendRes['code']) && intval($sendRes['code']) === 0) ? 1 : 0;
				\lib\OptimizeHelper::logAlert($DB, $ch['id'], 'down', $receiver, $sentOk, $sendRes['msg'] ?? '');
				if ($sentOk) { $alertCount++; }
				$details[] = $ch['name'] . '：异常（HTTP ' . $r['http_code'] . '，' . $r['error_msg'] . '）已告警';
			} else {
				$details[] = $ch['name'] . '：异常（HTTP ' . $r['http_code'] . '，' . $r['error_msg'] . '）';
			}
			// 短信告警（独立于邮件配置，只要 needAlert 就尝试）
			if ($needAlert && $smsReady) {
				try {
					$smsRes = \lib\SmsSender::sendToAdmin('payalert', array(
						'channel' => $ch['name'],
						'reason'  => 'HTTP ' . $r['http_code'] . ' ' . $r['error_msg'],
					));
					if (isset($smsRes['code']) && intval($smsRes['code']) === 0) $smsAlertCount++;
					if (!class_exists('\\lib\\NotifyCenter', false)) require_once ROOT . 'includes/lib/NotifyCenter.php';
					\lib\NotifyCenter::send('payalert', array('title'=>'支付通道异常：'.$ch['name'],'content'=>'通道 '.$ch['name'].' 异常，HTTP '.$r['http_code'].'，错误：'.$r['error_msg'],'channel'=>$ch['name']), array('channels'=>array('msg')));
				} catch (\Throwable $e) {}
			}
		} else {
			$okCount++;
			// 由故障恢复正常，发送恢复通知
			if ($prev === 0) {
				if ($receiver && filter_var($receiver, FILTER_VALIDATE_EMAIL)) {
					$subject = '【支付恢复】' . ($conf['sitename'] ?? '商城') . ' - 支付通道已恢复：' . $ch['name'];
					$content = '<div style="font-family:Microsoft YaHei,sans-serif;font-size:14px;line-height:1.8">'
						. '<h3 style="color:#059669">支付通道恢复通知</h3>'
						. '<p>支付通道 <strong>' . htmlspecialchars($ch['name']) . '</strong> 已恢复正常（HTTP ' . $r['http_code'] . '，响应 ' . $r['latency'] . 'ms）。</p>'
						. '<p style="color:#64748b;font-size:12px">恢复时间：' . date('Y-m-d H:i:s') . '</p></div>';
					$sendRes = \lib\MailSystem::send($receiver, 'system', [], 0, $subject, $content);
					$sentOk = (isset($sendRes['code']) && intval($sendRes['code']) === 0) ? 1 : 0;
					\lib\OptimizeHelper::logAlert($DB, $ch['id'], 'recover', $receiver, $sentOk, $sendRes['msg'] ?? '');
					if ($sentOk) { $alertCount++; }
				}
				// 支付恢复短信通知
				if ($smsReady) {
					try {
						$smsRes = \lib\SmsSender::sendToAdmin('payrecover', array('channel' => $ch['name']));
						if (isset($smsRes['code']) && intval($smsRes['code']) === 0) $smsAlertCount++;
					} catch (\Throwable $e) {}
				}
				$details[] = $ch['name'] . '：已恢复正常';
			} else {
				$details[] = $ch['name'] . '：正常';
			}
		}
	}

	@header('Content-Type: text/html; charset=UTF-8');
	exit('巡检完成：正常 ' . $okCount . ' 个 / 异常 ' . $badCount . ' 个 / 邮件告警 ' . $alertCount . ' 封 / 短信告警 ' . $smsAlertCount . ' 条<br>' . implode('<br>', $details));
}

if($_GET['do']=='aiclean'){
	// AI助手数据清理：会话/审计记录保留N天（默认7），过期挂起计划24小时作废
	require_once './admin/ai/bootstrap.php';
	ai_ensure_tables();
	$days = max(1, intval($_GET['days'] ?: 7));
	$r = ai_cleanup($days);
	exit("AI数据清理完成：清理会话 {$r['sessions']} 个、审计 {$r['audits']} 条、过期计划 {$r['expired_plans']} 个");
}

if($_GET['do']=='pricejk'){
		// 获取上次更新时间
		$cron_lasttime = $DB->getColumn("SELECT v FROM pre_config WHERE k='pricejk_lasttime' LIMIT 1");
		// 获取设置的时间间隔
		$pricejk_time = $conf['pricejk_time'] ? $conf['pricejk_time'] : 50;
		// 确保时间间隔不会小于1秒
		$pricejk_time = max(1, $pricejk_time);
		
		// 检查是否需要更新
		if(!isset($_GET['test'])) {
			// 如果上次更新时间不存在或时间差大于设置的时间间隔，则执行更新
			if(empty($cron_lasttime) || time() - strtotime($cron_lasttime) >= $pricejk_time) {
				// 保存当前时间作为上次更新时间
				saveSetting('pricejk_lasttime', $date);
			} else {
				// 时间间隔未到，退出
				exit('上次更新时间: ' . $cron_lasttime);
			}
		} else {
			// 测试模式下直接保存当前时间
			saveSetting('pricejk_lasttime', $date);
		}
	$success = 0;
	$is_need = 0;
	// 强制允许 yile 类型的对接站点，确保亿乐社区能被监控
	$allowType = array_merge(explode(',',$CACHE->read('pricejk_type1')), explode(',',$CACHE->read('pricejk_type2')));
	$allowType[] = 'yile';
	$allowType[] = 'third_yile';
	// 去重
	$allowType = array_unique($allowType);
	
	if(count($allowType) == 0)exit('没有支持价格监控的对接网站类型');
	$rs=$DB->query("SELECT * FROM pre_shequ ORDER BY id ASC");
	while($res = $rs->fetch())
	{
		// 调试信息：输出对接站点类型
		if(isset($_GET['test'])) echo '对接站点 '.$res['name'].' 类型: '.$res['type'].'，允许的类型: '.implode(',', $allowType).'<br/>';
		
		if(!in_array($res['type'], $allowType)) continue;
		// 调试信息：输出查询条件
		if(isset($_GET['test'])) echo '查询商品数量：SELECT count(*) FROM pre_tools WHERE is_curl=2 AND shequ='.$res['id'].' AND cid IN ('.$conf['pricejk_cid'].') AND active=1<br/>';
		
		$tcount = $DB->getColumn("SELECT count(*) FROM pre_tools WHERE is_curl=2 AND shequ=:shequ AND cid IN (:cid) AND active=1", [':shequ' => $res['id'], ':cid' => $conf['pricejk_cid']]);
		if($tcount>0 && $res['username'] && $res['password'] && $res['type']){
			$is_need++;
			// 调试信息：输出调用 third_call 前的信息
			if(isset($_GET['test'])) echo '调用 third_call 方法，对接站点ID: '.$res['id'].'，类型: '.$res['type'].'<br/>';
			
			$results = third_call($res['type'], $res, 'pricejk', [$res['id'], &$success]);
			if($results === false) continue;
			if($results===true){
				saveSetting('pricejk_status','ok');
				if(isset($_GET['test'])) echo '对接站点ID'.$res['id'].'：更新成功<br/>';
			}else{
				saveSetting('pricejk_status',$results);
				echo '对接站点ID'.$res['id'].'：'.$results.'<br/>';
			}
		}
	}
	if($is_need==0){
		exit('没有需要监控价格的商品');
	}else{
		exit('成功更新'.$success.'个商品的价格');
	}
}
elseif($_GET['do']=='daily'){ //每天执行一次
	// 邮件队列消费
	try {
		require_once ROOT . 'includes/lib/MailSystem.php';
		$qr = \lib\MailSystem::processQueue(100);
		echo '邮件队列：成功'.intval($qr['success']).'封，失败'.intval($qr['fail']).'封<br/>';
	} catch (\Throwable $e) { echo '邮件队列异常：'.htmlspecialchars($e->getMessage()).'<br/>'; }
	// 每日运营报表（统一通知中心，默认关闭按需开启）
	$report_key = 'daily_report_' . date('Ymd');
	if (function_exists('getSetting') && function_exists('saveSetting') && getSetting($report_key, true) != date('Ymd')) {
		saveSetting($report_key, date('Ymd'));
		if (function_exists('notify_push')) {
			$yest = date('Y-m-d', strtotime('-1 day'));
			$order_count = $DB->getColumn("SELECT count(*) FROM pre_orders WHERE DATE(addtime)=:d AND status!=4", array(':d'=>$yest));
			$sales = $DB->getColumn("SELECT COALESCE(SUM(money),0) FROM pre_orders WHERE DATE(addtime)=:d AND status!=4", array(':d'=>$yest));
			$user_count = $DB->getColumn("SELECT count(*) FROM pre_site WHERE DATE(addtime)=:d", array(':d'=>$yest));
			notify_push('daily_report', array(
				'date'=>$yest, 'order_count'=>$order_count, 'money'=>$sales, 'user_count'=>$user_count,
			));
			echo '运营日报已推送<br/>';
		}
	}
	// 订单超时未付款提醒（统一通知中心，默认关闭；超时时长取 conf[order_overdue_hours]，默认24h）
	$od_hours = max(1, intval($conf['order_overdue_hours'] ?? 24));
	$od_key = 'order_overdue_scan_' . date('YmdH');
	if (function_exists('getSetting') && function_exists('saveSetting') && function_exists('notify_push')
		&& getSetting($od_key, true) != date('YmdH')) {
		saveSetting($od_key, date('YmdH'));
		$cut = date('Y-m-d H:i:s', strtotime('-' . $od_hours . ' hours'));
		$rows = $DB->getAll("SELECT trade_no,zid,userid,name,money,addtime FROM pre_pay WHERE status=0 AND addtime<:cut ORDER BY addtime ASC LIMIT 100", array(':cut'=>$cut));
		$od_n = 0;
		foreach ($rows as $od) {
			$ouid = intval($od['zid'] > 0 ? $od['zid'] : $od['userid']);
			if ($ouid <= 0) continue;
			$_ou = $DB->getRow("SELECT user,email,phone FROM pre_site WHERE zid=:z LIMIT 1", array(':z'=>$ouid));
			if (!$_ou) continue;
			notify_push('order_overdue', array(
				'uid'=>$ouid, 'zid'=>$ouid, 'username'=>$_ou['user'],
				'orderid'=>$od['trade_no'], 'order_amount'=>$od['money'], 'money'=>$od['money'],
				'goodsname'=>$od['name'], 'email'=>$_ou['email'] ?? '', 'phone'=>$_ou['phone'] ?? '',
			));
			$od_n++;
		}
		if ($od_n) echo '订单超时提醒 '.$od_n.' 笔<br/>';
	}
	// 库存告警（统一通知中心，默认关闭；库存<=conf[stock_alert_threshold] 默认0 的商品汇总告警管理员）
	$st_key = 'stock_alert_scan_' . date('Ymd');
	if (function_exists('getSetting') && function_exists('saveSetting') && function_exists('notify_push')
		&& getSetting($st_key, true) != date('Ymd')) {
		saveSetting($st_key, date('Ymd'));
		$threshold = max(0, intval($conf['stock_alert_threshold'] ?? 0));
		$low = $DB->getAll("SELECT name,stock FROM pre_tools WHERE stock<=:t ORDER BY stock ASC LIMIT 50", array(':t'=>$threshold));
		if ($low) {
			$names = array();
			foreach ($low as $g) $names[] = $g['name'].'('.$g['stock'].')';
			notify_push('stock_alert', array(
				'title'=>'库存告警', 'content'=>'以下商品库存不足：'.implode('、', $names),
				'goodsname'=>implode('、', $names),
			));
			echo '库存告警已推送（'.count($low).' 个商品）<br/>';
		}
	}
	// 供货商库存预警：按各供货商自设阈值(stock_warn)扫描，遵循其通知偏好，每日一次
	$sw_key = 'sup_stock_warn_scan_' . date('Ymd');
	if (function_exists('getSetting') && function_exists('saveSetting') && function_exists('notify_push')
		&& getSetting($sw_key, true) != date('Ymd')) {
		saveSetting($sw_key, date('Ymd'));
		$sups = $DB->getAll('SELECT sid,user,email,phone,stock_warn,notify_pref FROM pre_supplier WHERE stock_warn>0');
		$sent = 0;
		foreach ($sups as $sp) {
			$warn = intval($sp['stock_warn']);
			if ($warn <= 0) continue;
			$low = $DB->getAll(
				'SELECT a.name, (SELECT count(*) FROM pre_faka b WHERE b.tid=a.tid AND b.sid=:sid AND b.orderid=0) AS leftcount
				 FROM pre_tools a WHERE a.goods_sid=:sid AND a.is_curl=4 AND a.audit_status=1
				 HAVING leftcount<=:warn ORDER BY leftcount ASC LIMIT 20',
				array(':sid'=>$sp['sid'], ':warn'=>$warn));
			if (!$low) continue;
			// 读取供货商通知偏好（未设置则用 sup_stock_warn 默认：邮件）
			$pref = json_decode($sp['notify_pref'], true);
			$pref = is_array($pref) ? $pref : array();
			$def = array('sms'=>0,'mail'=>1,'msg'=>0);
			$cfg = isset($pref['sup_stock_warn']) ? $pref['sup_stock_warn'] : $def;
			$channels = array();
			foreach (array('sms','mail','msg') as $ch) { if (!empty($cfg[$ch])) $channels[] = $ch; }
			if (!$channels) continue;
			$names = array();
			foreach ($low as $g) $names[] = $g['name'] . '(剩' . intval($g['leftcount']) . ')';
			$wmTitle = '库存预警';
			$wmContent = '以下商品库存不足，请及时补货：'.implode('、', $names);
			try {
				// 站内信：供货商为广播型站内信（touid=0，type=0 全组可见），单独写入
				if (in_array('msg', $channels, true)) {
					$DB->exec('INSERT INTO `pre_message` (`type`,`title`,`content`,`addtime`,`active`) VALUES (0,:t,:c,:d,1)',
						array(':t'=>$wmTitle, ':c'=>$wmContent, ':d'=>date('Y-m-d H:i:s')));
				}
				// 短信/邮件走主站通知中心
				$remote = array_values(array_diff($channels, array('msg')));
				if ($remote) {
					notify_push('sup_stock_warn', array(
						'title'=>$wmTitle, 'supplier'=>$sp['user'],
						'content'=>$wmContent, 'goodsname'=>implode('、', $names),
						'email'=>$sp['email'], 'phone'=>$sp['phone'],
					), array('channels'=>$remote, 'email'=>$sp['email'], 'phone'=>$sp['phone']));
				}
				$sent++;
			} catch (\Throwable $e) {}
		}
		if ($sent) echo '供货商库存预警已推送（'.$sent.' 位供货商）<br/>';
	}
	//每日数据库维护
	$maintain = getSetting('maintain', true);
	if($maintain != date("Ymd")){
		saveSetting('maintain',date("Ymd"));
		$sq1 = $DB->exec("DELETE FROM `pre_pay` WHERE addtime<'".date("Y-m-d H:i:s",strtotime("-12 hours"))."' AND (status=0 OR money='0')");
		$sq2 = $DB->exec("DELETE FROM `pre_cart` WHERE addtime<'".date("Y-m-d H:i:s",strtotime("-30 days"))."'");
		$sq3 = $DB->exec("DELETE FROM `pre_cart` WHERE addtime<'".date("Y-m-d H:i:s",strtotime("-24 hours"))."' and status<2");
		$sq4 = $DB->exec("DELETE FROM `pre_giftlog` WHERE addtime<'".date("Y-m-d H:i:s",strtotime("-7 days"))."'");
		$sq5 = $DB->exec("DELETE FROM `pre_invitelog` WHERE date<'".date("Y-m-d H:i:s",strtotime("-7 days"))."'");
		$sq6 = $DB->exec("DELETE FROM `pre_cutlog` WHERE date<'".date("Y-m-d H:i:s",strtotime("-7 days"))."'");
		$sq7 = $DB->exec("DELETE FROM `pre_grouplog` WHERE date<'".date("Y-m-d H:i:s",strtotime("-7 days"))."' and status=1");
		$DB->exec("OPTIMIZE TABLE `pre_pay`");
		$DB->exec("OPTIMIZE TABLE `pre_cart`");
		$DB->exec("OPTIMIZE TABLE `pre_giftlog`");
		$DB->exec("OPTIMIZE TABLE `pre_invitelog`");
		$DB->exec("OPTIMIZE TABLE `pre_cutlog`");
		$DB->exec("OPTIMIZE TABLE `pre_grouplog`");
		$count = $sq1+$sq2+$sq3+$sq4+$sq5+$sq6+$sq7;
		exit('日常维护任务已成功执行，本次共清理'.$count.'条数据<br/>');
	}else{
		echo '日常维护任务今天已执行过<br/>';
	}
	//分站排行榜奖励发放
	if($conf['rank_reward']){
		$limit = intval($conf['rank_reward']);
		$cron_lasttime = getSetting('cron_rank_time', true);
		if($cron_lasttime != date("Ymd")){
			$re = $DB->query("SELECT a.zid,SUM(money) AS money FROM pre_orders AS a WHERE (TO_DAYS(NOW()) - TO_DAYS(addtime) = 1) AND zid>1 AND status!=4 GROUP BY zid HAVING money>0 ORDER BY money DESC LIMIT {$limit}");
			$allmoney = 0;
			$count = 0;
			while ($site = $re->fetch()) {
				$reward = round($site['money'] * $conf['rank_percentage'] / 100, 2);
				if($reward>0){
					$allmoney += $reward;
					$count++;
					changeUserMoney($site['zid'], $reward, true, '奖励', '网站昨日销量排行前'.$limit.'名奖励'.$reward.'元');
				}
			}
			saveSetting('cron_rank_time' , date("Ymd"));
			saveSetting('cron_rank_money' , $allmoney);
			echo '分站排行榜奖励发放完成，发放站点数量：'.$count.'&nbsp;总金额：'.$allmoney.'元<br/>';
		}else{
			echo '今日分站排行榜奖励发放任务已完成<br/>';
		}
	}
	//提成延迟到账
	if($conf['tixian_limit']==1 && $conf['tixian_days']>0){
		$cron_lasttime = getSetting('cron_rmb_time', true);
		if($cron_lasttime != date("Ymd")){
			$days = intval($conf['tixian_days']);
			$maxdays = $days+5;
			$rs=$DB->query("SELECT A.id,A.zid,A.point,A.status,B.rmb,B.rmbtc FROM pre_points A LEFT JOIN pre_site B ON A.zid=B.zid WHERE A.action='提成' AND A.status=0 AND TO_DAYS(NOW())-TO_DAYS(A.addtime)>=:__cs0 AND TO_DAYS(NOW())-TO_DAYS(A.addtime)<=:__cs1",array(':__cs0' => $days,':__cs1' => $maxdays));
			$c=0;
			while($row = $rs->fetch()){
				if($row['rmb']-$row['rmbtc']>$row['point']){
					$DB->exec("UPDATE pre_site SET rmbtc=rmbtc+:point WHERE zid=:zid", [':point' => $row['point'], ':zid' => $row['zid']]);
				}else{
					$DB->exec("UPDATE pre_site SET rmbtc=:rmb WHERE zid=:zid", [':rmb' => $row['rmb'], ':zid' => $row['zid']]);
				}
				$DB->exec("UPDATE pre_points SET status=1 WHERE id=:id", [':id' => $row['id']]);
				$c++;
			}
			saveSetting('cron_rmb_time' , date("Ymd"));
			echo '今日提成处理成功('.$c.')<br/>';
		}else{
			echo '今日提成处理已完成<br/>';
		}
	}
	// 超时自动关闭 + 自动删除过期聊天记录
	// 工作台轮询也会惰性触发自动关闭，这里作为计划任务兜底
	require_once("./includes/chat_session_helper.php");
	$chat_closed = chat_autoclose_idle($DB, isset($conf['chat_autoclose']) ? $conf['chat_autoclose'] : 0);
	if($chat_closed > 0) echo "自动关闭超时会话 {$chat_closed} 个<br/>";
	if(isset($conf['chat_auto_delete']) && $conf['chat_auto_delete']==1 && $conf['chat_delete_days']>0){
		$delete_days = intval($conf['chat_delete_days']);
		$delete_time = date('Y-m-d H:i:s', strtotime("-{$delete_days} days"));
		// 只清理「已关闭且过期」会话的消息，避免误删进行中会话的聊天记录
		$DB->exec("DELETE FROM shua_chat_message WHERE create_time < ? AND session_id IN (SELECT id FROM shua_chat_session WHERE status=0 AND last_msg_time < ?)", [$delete_time, $delete_time]);
		$DB->exec("DELETE FROM shua_chat_session WHERE last_msg_time < ? AND status = 0", [$delete_time]);
	}
}
elseif($_GET['do']=='updatestatus'){ //订单状态监控
	if($conf['updatestatus']==0)exit('当前站点未开启订单状态监控');
	$updatestatus_interval = $conf['updatestatus_interval']?$conf['updatestatus_interval']:6;
	$times = intval($updatestatus_interval) * 3600; //检测间隔时间
	$limit = 10; //每次更新订单数量
	$current_time = time();
	$rs=$DB->query("SELECT * FROM pre_orders WHERE status=2 AND djzt=1 AND (uptime IS NULL OR uptime<:uptime) AND addtime<:addtime ORDER BY id DESC LIMIT :limit", [':uptime' => $current_time - $times, ':addtime' => date("Y-m-d H:i:s", $current_time - $times), ':limit' => $limit]);
	$checkcount=0;
	$successcount=0;
	while($row = $rs->fetch()){
		$tool=$DB->getRow("SELECT * FROM pre_tools WHERE tid=:tid LIMIT 1", [':tid' => $row['tid']]);
		if($tool['is_curl']==2){
			$shequ=$DB->getRow("SELECT * FROM pre_shequ WHERE id=:id LIMIT 1", [':id' => $tool['shequ']]);
			if($shequ['result']!=2 || empty($shequ['username']) || empty($shequ['password'])){
				$DB->exec("UPDATE `pre_orders` SET `uptime`=:uptime WHERE id=:id", [':uptime' => time(), ':id' => $row['id']]);
				continue;
			}
			$list = third_call($shequ['type'], $shequ, 'query_order', [$row['djorder'], $tool['goods_id'], [$row['input'], $row['input2'], $row['input3'], $row['input4'], $row['input5']]]);
			$checkcount++;
			if($list && is_array($list) && ($list['order_state']=='已完成'||$list['order_state']=='订单已完成'||$list['订单状态']=='已完成'||$list['订单状态']=='已发货'||$list['订单状态']=='交易成功'||$list['订单状态']=='已支付')){
				$DB->exec("UPDATE `pre_orders` SET `status`=1,`uptime`=:uptime WHERE id=:id", [':uptime' => time(), ':id' => $row['id']]);
				$successcount++;
			}elseif($list && is_array($list) && (strpos($list['order_state'],'异常')!==false||strpos($list['order_state'],'退单')!==false||$list['订单状态']=='异常'||$list['订单状态']=='已退单')){
				$DB->exec("UPDATE `pre_orders` SET `status`=3,`uptime`=:uptime WHERE id=:id", [':uptime' => time(), ':id' => $row['id']]);
			}else{
				$DB->exec("UPDATE `pre_orders` SET `uptime`=:uptime WHERE id=:id", [':uptime' => time(), ':id' => $row['id']]);
			}
		}
	}
	echo '成功检测'.$checkcount.'个订单，更新'.$successcount.'个订单状态';
	saveSetting('updatestatus_lasttime',$date);
}elseif($conf['epay_pid'] && $conf['epay_key']){
	$id = isset($_GET['id'])?intval($_GET['id']):1;
	$cron_lasttime = getSetting('cron_lasttime', true);
	if(time()-strtotime($cron_lasttime)<30)exit('ok');
	$trade_no = date("YmdHis",strtotime($cron_lasttime)).'000';
	$cron_lasttime_val = $trade_no;
	$limit = $DB->getColumn("SELECT count(*) FROM pre_pay WHERE trade_no>:trade_no", [':trade_no' => $cron_lasttime_val]);
	if($limit<1)exit('ok');
	if($limit>50)$limit=50;
	saveSetting('cron_lasttime',$date);
	$payapi=pay_api(true, $id);
	if(empty($payapi))exit('未配置易支付信息');
	$data = get_curl($payapi.'api.php?act=orders&limit='.$limit.'&pid='.$conf['epay_pid'].'&key='.$conf['epay_key']);
	$arr = json_decode($data, true);
	if($arr['code']==1){
		foreach($arr['data'] as $row){
			if($row['status']==1){
				$api_trade_no = $row['trade_no'];
				$out_trade_no = $row['out_trade_no'];
				$srow=$DB->getRow("SELECT * FROM pre_pay WHERE trade_no=:trade_no LIMIT 1", [':trade_no' => $out_trade_no]);
				if($srow && $srow['status']==0){
					// 乐观锁：仅当status=0才更新，execRows 返回真实影响行数，抢到 1 行才发货
					$updated = $DB->execRows("UPDATE `pre_pay` SET `status`='1',`endtime`=:date,`api_trade_no`=:api_trade_no WHERE `trade_no`=:trade_no AND `status`='0'", [':date' => $date, ':api_trade_no' => $api_trade_no, ':trade_no' => $out_trade_no]);
					if($updated === 1){
						// 重读订单获取最新状态
						$srow = $DB->getRow("SELECT * FROM pre_pay WHERE trade_no=:trade_no LIMIT 1", [':trade_no' => $out_trade_no]);
						if($srow) processOrder($srow);
						echo '已成功补单:'.$out_trade_no.'<br/>';
					}
				}
			}
		}
		exit('ok');
	}else{
		exit($arr['msg']);
	}
}else{ //易支付插件引擎：链上支付（USDT等）主动补单
	require_once ROOT.'includes/paycompat.php';
	require_once ROOT.'includes/lib/PayPlugin.php';
	if(!defined('PAYPLUGIN_ROOT')) define('PAYPLUGIN_ROOT', ROOT.'plugins/');
	$done = \lib\PayPlugin::cronCheck();
	echo '插件补单完成';
}
