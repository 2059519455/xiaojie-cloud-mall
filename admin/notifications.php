<?php
// 消息通知中心
// 聚合：站内通知(shua_message) + 支付告警(shua_pay_alert_log) + 审计异常(shua_audit_log result=0)
include("../includes/common.php");
if ($islogin <> 1) exit("<script language='javascript'>window.location.href='./login.php';</script>");
$title = "消息通知中心";
include './head.php';

\lib\OptimizeHelper::initTables($DB);

// 三类消息
$notices = [];
// 1. 站内通知
try {
    $rs = $DB->query("SELECT id,title,content,color,addtime FROM shua_message ORDER BY addtime DESC LIMIT 30");
    while ($r = $rs->fetch()) {
        $notices[] = [
            'type' => '站内通知', 'icon' => 'fa-bell', 'color' => 'info',
            'title' => $r['title'], 'detail' => mb_substr(strip_tags($r['content']), 0, 120),
            'time' => $r['addtime'], 'link' => 'message.php',
        ];
    }
} catch (\Exception $e) {}

// 2. 支付告警
try {
    $rs = $DB->query("SELECT a.*, c.name AS channel_name FROM shua_pay_alert_log a LEFT JOIN shua_pay_channel c ON c.id=a.channel_id ORDER BY a.addtime DESC LIMIT 30");
    while ($r = $rs->fetch()) {
        $notices[] = [
            'type' => '支付告警', 'icon' => 'fa-heartbeat', 'color' => $r['status']==1 ? 'success' : 'danger',
            'title' => ($r['alert_type']=='recover' ? '通道恢复' : '通道故障') . '：' . ($r['channel_name'] ?: ('通道#'.$r['channel_id'])),
            'detail' => ($r['status']==1 ? '已发送告警邮件至 ' : '邮件发送失败：') . $r['receiver'] . ' · ' . mb_substr($r['error_msg'] ?: '无说明', 0, 80),
            'time' => $r['addtime'], 'link' => 'payhealth.php',
        ];
    }
} catch (\Exception $e) {}

// 3. 审计异常（失败记录）
try {
    $rs = $DB->query("SELECT id,action_name,operator,detail,ip,addtime FROM shua_audit_log WHERE result=0 ORDER BY addtime DESC LIMIT 30");
    while ($r = $rs->fetch()) {
        $notices[] = [
            'type' => '异常操作', 'icon' => 'fa-exclamation-triangle', 'color' => 'warning',
            'title' => '操作失败：' . ($r['action_name'] ?: $r['action']),
            'detail' => '操作者 ' . ($r['operator'] ?: '-') . ' · IP ' . ($r['ip'] ?: '-') . ' · ' . mb_substr($r['detail'] ?: '', 0, 80),
            'time' => $r['addtime'], 'link' => 'audit.php',
        ];
    }
} catch (\Exception $e) {}

usort($notices, function ($a, $b) { return strcmp($b['time'], $a['time']); });
$total = count($notices);
$filter = isset($_GET['type']) ? trim($_GET['type']) : '';
if ($filter !== '') $notices = array_values(array_filter($notices, function ($n) use ($filter) { return $n['type'] === $filter; }));
$types = ['站内通知', '支付告警', '异常操作'];
?>
<div class="col-sm-12 col-md-10 center-block" style="float:none;">
    <div class="block">
        <div class="block-title">
            <h2><i class="fa fa-envelope-o"></i> 消息通知中心 <small class="text-muted">共 <?php echo $total ?> 条</small></h2>
            <div class="block-options pull-right">
                <a href="javascript:location.reload()" class="btn btn-default btn-sm"><i class="fa fa-refresh"></i> 刷新</a>
            </div>
        </div>
        <form method="get" class="form-inline" style="margin-bottom:14px;">
            <div class="btn-group">
                <a href="?" class="btn btn-default btn-sm <?php echo $filter===''?'active':'' ?>">全部</a>
                <?php foreach ($types as $t): ?>
                <a href="?type=<?php echo urlencode($t) ?>" class="btn btn-default btn-sm <?php echo $filter===$t?'active':'' ?>"><?php echo $t ?></a>
                <?php endforeach; ?>
            </div>
        </form>
        <?php if (empty($notices)): ?>
            <div class="text-center text-muted" style="padding:40px"><i class="fa fa-inbox fa-3x" style="opacity:.3;display:block;margin-bottom:12px"></i>暂无消息</div>
        <?php else: ?>
        <div class="list-group" style="margin:0">
            <?php foreach ($notices as $n): ?>
            <a href="<?php echo $n['link'] ?>" class="list-group-item" style="border-left:3px solid <?php echo $n['color']==='danger'?'#ef4444':($n['color']==='warning'?'#f59e0b':($n['color']==='success'?'#10b981':'#0ea5e9')) ?>">
                <div class="pull-right text-muted" style="font-size:11.5px"><?php echo htmlspecialchars($n['time']) ?></div>
                <h4 class="list-group-item-heading" style="font-size:14px;font-weight:600;margin:0 0 4px">
                    <i class="fa <?php echo $n['icon'] ?> text-<?php echo $n['color'] ?>"></i>
                    <span class="label label-<?php echo $n['color'] ?>" style="margin-right:6px"><?php echo $n['type'] ?></span>
                    <?php echo htmlspecialchars($n['title']) ?>
                </h4>
                <p class="list-group-item-text text-muted" style="font-size:12.5px;margin:0"><?php echo htmlspecialchars($n['detail'] ?: '无详情') ?></p>
            </a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>
