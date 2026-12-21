<?php
// 支付通道健康巡检管理页
// 展示检查历史、当前状态，支持手动巡检与告警邮件测试
include("../includes/common.php");
if ($islogin <> 1) exit("<script language='javascript'>window.location.href='./login.php';</script>");
$title = "支付通道健康巡检";
include './head.php';

require_once ROOT . 'includes/lib/OptimizeHelper.php';
\lib\OptimizeHelper::initTables($DB);

$receiver = trim($conf['mail_recv'] ?? '') ?: trim($conf['mail_name'] ?? '');
$smsReceiver = trim($conf['sms_receiver'] ?? '');
$smsReady = false;
try { require_once ROOT . 'includes/lib/SmsSender.php'; $smsReady = true; } catch (\Throwable $e) {}
$cronkey = $conf['cronkey'] ?? '';

// 手动巡检（通过内部调用，避免 HTTP 鉴权）
$runMsg = '';
if (isset($_GET['run']) && $_GET['run'] == 1) {
    $okCount=0;$badCount=0;$alertCount=0;$smsAlertCount=0;
    $channels = \lib\OptimizeHelper::getCheckChannels($DB);
    foreach ($channels as $ch) {
        $r = \lib\OptimizeHelper::checkChannel($ch);
        try {
            $DB->exec("INSERT INTO shua_pay_health (channel_id, plugin, channel_name, type, check_url, status, http_code, latency, error_msg, addtime)
                       VALUES (:cid,:plugin,:name,:type,:url,:status,:code,:latency,:err,NOW())", [
                ':cid'=>$ch['id'], ':plugin'=>$ch['plugin'], ':name'=>$ch['name'], ':type'=>$ch['type'],
                ':url'=>$r['check_url'], ':status'=>$r['status'], ':code'=>$r['http_code'],
                ':latency'=>$r['latency'], ':err'=>$r['error_msg'],
            ]);
        } catch (\Exception $e) {}
        if ($r['status']==0) {
            $badCount++;
            $needAlert = \lib\OptimizeHelper::shouldAlert($DB,$ch['id'],'down',30);
            if ($receiver && filter_var($receiver,FILTER_VALIDATE_EMAIL) && $needAlert) {
                $subject = '【支付告警】'.($conf['sitename']??'商城').' - 支付通道异常：'.$ch['name'];
                $content = '<div style="font-family:Microsoft YaHei;font-size:14px;line-height:1.8"><h3 style="color:#dc2626">支付通道异常</h3>'
                    .'<p>通道：<b>'.htmlspecialchars($ch['name']).'</b>（'.htmlspecialchars($ch['plugin']).'）</p>'
                    .'<p>探测地址：'.htmlspecialchars($r['check_url']).'</p>'
                    .'<p>HTTP：'.$r['http_code'].' · 响应：'.$r['latency'].'ms</p>'
                    .'<p style="color:#dc2626">错误：'.htmlspecialchars($r['error_msg']).'</p>'
                    .'<p>时间：'.date('Y-m-d H:i:s').'</p></div>';
                $res = \lib\MailSystem::send($receiver,'system',[],0,$subject,$content);
                \lib\OptimizeHelper::logAlert($DB,$ch['id'],'down',$receiver,(isset($res['code']) && intval($res['code']) === 0)?1:0,$res['msg']??'');
                if(isset($res['code']) && intval($res['code']) === 0)$alertCount++;
            }
            // 短信告警（独立于邮件，只要应告警就尝试）
            if ($needAlert && $smsReady) {
                try {
                    $smsRes = \lib\SmsSender::sendToAdmin('payalert', array('channel'=>$ch['name'],'reason'=>'HTTP '.$r['http_code'].' '.$r['error_msg']));
                    if(isset($smsRes['code']) && intval($smsRes['code']) === 0)$smsAlertCount++;
                    // 站内信通道
                    if (!class_exists('\\lib\\NotifyCenter', false)) require_once ROOT . 'includes/lib/NotifyCenter.php';
                    \lib\NotifyCenter::send('payalert', array('title'=>'支付通道异常：'.$ch['name'],'content'=>'通道 '.$ch['name'].' 异常，HTTP '.$r['http_code'].'，错误：'.$r['error_msg'],'channel'=>$ch['name']), array('channels'=>array('msg')));
                } catch (\Throwable $e) {}
            }
        } else $okCount++;
    }
    $runMsg = "巡检完成：正常 {$okCount} 个 / 异常 {$badCount} 个 / 告警邮件 {$alertCount} 封 / 短信 {$smsAlertCount} 条";
}

// 测试告警邮件
if (isset($_GET['testmail']) && $_GET['testmail']==1) {
    if (!$receiver || !filter_var($receiver,FILTER_VALIDATE_EMAIL)) {
        $runMsg = '未配置有效的管理员接收邮箱，请先在「邮件设置 → 管理员接收通知邮箱」中配置';
    } else {
        $subject = '【测试】'.($conf['sitename']??'商城').' 支付健康巡检邮件测试';
        $content = '<div style="font-family:Microsoft YaHei;font-size:14px;line-height:1.8"><h3 style="color:#059669">邮件发送成功</h3><p>这是一封支付通道健康巡检的测试邮件，收到即表示告警通道配置正确。</p><p>时间：'.date('Y-m-d H:i:s').'</p></div>';
        $res = \lib\MailSystem::send($receiver,'system',[],0,$subject,$content);
        $runMsg = (isset($res['code']) && intval($res['code']) === 0) ? '测试邮件已发送至：'.$receiver : ('发送失败：'.($res['msg']??'未知错误'));
    }
}

// 测试告警短信
if (isset($_GET['testsms']) && $_GET['testsms']==1) {
    if (!$smsReceiver || !preg_match('/^1[3-9]\d{9}$/', $smsReceiver)) {
        $runMsg = '未配置有效的管理员短信接收号码，请先在「短信系统 → 通知设置」中配置';
    } elseif (!$smsReady) {
        $runMsg = '短信模块加载失败，请检查 SmsSender.php';
    } else {
        try {
            $res = \lib\SmsSender::send('test', $smsReceiver, array(), array('force'=>1));
            $runMsg = (isset($res['code']) && intval($res['code']) === 0) ? '测试短信已发送至：'.$smsReceiver : ('短信发送失败：'.($res['msg']??'未知错误'));
        } catch (\Throwable $e) {
            $runMsg = '短信发送异常：'.$e->getMessage();
        }
    }
}

// 当前状态：每个通道最新一条检查记录
$channels = \lib\OptimizeHelper::getCheckChannels($DB);
$current = [];
foreach ($channels as $ch) {
    $last = $DB->getRow("SELECT * FROM shua_pay_health WHERE channel_id=:cid ORDER BY id DESC LIMIT 1", [':cid'=>$ch['id']]);
    $current[] = ['ch'=>$ch,'last'=>$last];
}
// 最近检查历史
$history = $DB->getAll("SELECT * FROM shua_pay_health ORDER BY id DESC LIMIT 30");
// 告警发送记录
$alerts = $DB->getAll("SELECT * FROM shua_pay_alert_log ORDER BY id DESC LIMIT 15");
$siteurl = $conf['siteurl'] ?? '';
$healthUrl = rtrim($siteurl,'/').'/cron.php?key='.urlencode($cronkey).'&do=payhealth';
?>
<div class="col-sm-12 col-md-10 center-block" style="float:none;">
    <div class="block">
        <div class="block-title">
            <h2><i class="fa fa-heartbeat"></i> 支付通道健康巡检</h2>
            <div class="block-options pull-right">
                <a href="?run=1" class="btn btn-primary btn-sm" onclick="return confirm('立即执行一次巡检？')"><i class="fa fa-refresh"></i> 立即巡检</a>
                <a href="?testmail=1" class="btn btn-success btn-sm" onclick="return confirm('发送测试邮件到管理员邮箱？')"><i class="fa fa-envelope"></i> 测试告警邮件</a>
                <a href="?testsms=1" class="btn btn-warning btn-sm" onclick="return confirm('发送测试短信到管理员手机号？')"><i class="fa fa-mobile"></i> 测试告警短信</a>
            </div>
        </div>

        <?php if ($runMsg): ?>
        <div class="alert <?php echo (strpos($runMsg,'失败')!==false||strpos($runMsg,'未配置')!==false)?'alert-warning':'alert-success' ?>" style="font-size:13px"><?php echo htmlspecialchars($runMsg) ?></div>
        <?php endif; ?>

        <div class="alert alert-info" style="font-size:12.5px;line-height:1.9">
            <p style="margin:0 0 6px"><i class="fa fa-cog"></i> <b>告警接收邮箱</b>：<code><?php echo htmlspecialchars($receiver ?: '未配置') ?></code><?php if(!$receiver): ?>（请先在邮件设置中配置管理员接收邮箱）<?php endif; ?></p>
            <p style="margin:0 0 6px"><i class="fa fa-mobile"></i> <b>告警接收手机号</b>：<code><?php echo htmlspecialchars($smsReceiver ?: '未配置') ?></code><?php if(!$smsReceiver): ?>（请先在「短信系统 → 通知设置」中配置）<?php endif; ?></p>
            <p style="margin:0 0 6px"><i class="fa fa-clock-o"></i> <b>巡检地址</b>（配置到服务器 crontab / 宝塔计划任务，建议每 5 分钟一次）：</p>
            <div style="background:#f8fafc;border:1px dashed #cbd5e1;padding:8px 12px;border-radius:6px;color:#475569;word-break:break-all;font-family:Consolas,monospace;font-size:12px"><?php echo htmlspecialchars($healthUrl) ?></div>
            <p style="margin:8px 0 0">巡检会对启用的支付通道（<code>appswitch=1</code> 且配置了接口地址）发起探测。通道异常或恢复时自动发邮件 + 短信（短信需在「短信系统」配置通道并开启 payalert 场景）；同一故障 30 分钟内不重复发送。</p>
        </div>
    </div>

    <div class="block">
        <div class="block-title"><h2><i class="fa fa-dashboard"></i> 各通道当前状态</h2></div>
        <?php if(empty($current)): ?>
            <div class="text-center text-muted" style="padding:24px">暂无启用的支付通道（需在支付通道配置中启用并填写接口地址）</div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-striped table-hover" style="font-size:12.5px;">
                <thead><tr><th>通道</th><th>类型</th><th>接口地址</th><th>状态</th><th>HTTP</th><th>响应</th><th>最后检查</th></tr></thead>
                <tbody>
                <?php foreach($current as $c): $l=$c['last']; ?>
                  <tr>
                    <td><b><?php echo htmlspecialchars($c['ch']['name']) ?></b><br><span class="text-muted" style="font-size:11px"><?php echo htmlspecialchars($c['ch']['plugin']) ?></span></td>
                    <td><?php echo htmlspecialchars($c['ch']['type']) ?></td>
                    <td style="max-width:240px;word-break:break-all;font-size:12px"><?php echo htmlspecialchars($c['ch']['appurl']) ?></td>
                    <td><?php if(!$l): ?><span class="label label-default">未检查</span><?php elseif($l['status']==1): ?><span class="label label-success">正常</span><?php else: ?><span class="label label-danger">异常</span><?php endif; ?></td>
                    <td><?php echo $l?intval($l['http_code']):'-' ?></td>
                    <td><?php echo $l?intval($l['latency']).'ms':'-' ?></td>
                    <td style="font-size:12px"><?php echo $l?htmlspecialchars($l['addtime']):'-' ?></td>
                  </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

    <div class="block">
        <div class="block-title"><h2><i class="fa fa-list"></i> 最近检查记录</h2></div>
        <?php if(empty($history)): ?>
            <div class="text-center text-muted" style="padding:24px">暂无检查记录，点击「立即巡检」开始</div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-striped table-condensed" style="font-size:12.5px;">
                <thead><tr><th>时间</th><th>通道</th><th>状态</th><th>HTTP</th><th>响应</th><th>信息</th></tr></thead>
                <tbody>
                <?php foreach($history as $h): ?>
                  <tr><td style="font-size:12px"><?php echo htmlspecialchars($h['addtime']) ?></td>
                    <td><?php echo htmlspecialchars($h['channel_name']) ?></td>
                    <td><?php echo $h['status']==1?'<span class="label label-success">正常</span>':'<span class="label label-danger">异常</span>' ?></td>
                    <td><?php echo intval($h['http_code']) ?></td><td><?php echo intval($h['latency']).'ms' ?></td>
                    <td style="font-size:12px;color:#7f8c8d"><?php echo htmlspecialchars(mb_substr($h['error_msg']?:'-',0,60)) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

    <div class="block">
        <div class="block-title"><h2><i class="fa fa-envelope-o"></i> 告警邮件发送记录</h2></div>
        <?php if(empty($alerts)): ?>
            <div class="text-center text-muted" style="padding:24px">暂无告警记录</div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-striped table-condensed" style="font-size:12.5px;">
                <thead><tr><th>时间</th><th>通道ID</th><th>类型</th><th>接收邮箱</th><th>结果</th><th>说明</th></tr></thead>
                <tbody>
                <?php foreach($alerts as $a): ?>
                  <tr><td style="font-size:12px"><?php echo htmlspecialchars($a['addtime']) ?></td>
                    <td><?php echo intval($a['channel_id']) ?></td>
                    <td><?php echo $a['alert_type']=='recover'?'恢复':'故障' ?></td>
                    <td><?php echo htmlspecialchars($a['receiver']) ?></td>
                    <td><?php echo $a['status']==1?'<span class="label label-success">成功</span>':'<span class="label label-danger">失败</span>' ?></td>
                    <td style="font-size:12px;color:#7f8c8d"><?php echo htmlspecialchars(mb_substr($a['error_msg']?:'-',0,60)) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>
