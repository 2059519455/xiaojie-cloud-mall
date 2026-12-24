<?php
// 小杰云商城后台 · 短信发送日志
include "../includes/common.php";
$title = "短信发送日志";
include "./head.php";
if ($islogin == 1) {
} else {
    exit("<script language='javascript'>window.location.href='./login.php';</script>");
}
adminpermission('set', 1);

$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = 20;
$start = ($page - 1) * $limit;

$where = array();
$params = array();
if (!empty($_GET['scene'])) { $where[] = "scene=:scene"; $params[':scene'] = $_GET['scene']; }
if (isset($_GET['result']) && $_GET['result'] !== '') { $where[] = 'result=:result'; $params[':result'] = intval($_GET['result']); }
if (!empty($_GET['keyword'])) {
    $where[] = "(phone LIKE :kw OR content LIKE :kw)";
    $params[':kw'] = '%' . $_GET['keyword'] . '%';
}
$wsql = $where ? (' WHERE ' . implode(' AND ', $where)) : '';
$total = $DB->getColumn("SELECT COUNT(*) FROM pre_sms_log" . $wsql, $params);
$pages = max(1, ceil($total / $limit));
$logs = $DB->getAll("SELECT * FROM pre_sms_log" . $wsql . " ORDER BY id DESC LIMIT {$start},{$limit}", $params);

$today = date('Y-m-d');
$todayOk = $DB->getColumn("SELECT COUNT(*) FROM pre_sms_log WHERE DATE(addtime)=:d AND result=1", array(':d' => $today));
$todayFail = $DB->getColumn("SELECT COUNT(*) FROM pre_sms_log WHERE DATE(addtime)=:d AND result=0", array(':d' => $today));

function sms_scene_name($s)
{
    $m = array('workorder'=>'新工单','workorder_reply'=>'工单回复','order'=>'新订单','order_fail'=>'对接失败','faka'=>'发卡通知','payalert'=>'支付告警','payrecover'=>'支付恢复','verifycode'=>'验证码','test'=>'测试');
    return isset($m[$s]) ? $m[$s] : $s;
}
?>
<div class="col-xs-12 col-sm-10 col-lg-10 center-block" style="float: none;">
  <div class="block">
    <div class="block-title clearfix">
      <h2 class="pull-left"><i class="fa fa-list" style="color:#059669"></i> 短信发送日志</h2>
      <form class="form-inline pull-right" method="get" action="">
        <select name="scene" class="form-control input-sm">
          <option value="">全部场景</option>
          <?php foreach (array('order'=>'新订单','order_fail'=>'对接失败','workorder'=>'新工单','payalert'=>'支付告警','verifycode'=>'验证码','test'=>'测试') as $k=>$v): ?>
            <option value="<?php echo $k; ?>" <?php echo (($_GET['scene']??'')===$k)?'selected':''; ?>><?php echo $v; ?></option>
          <?php endforeach; ?>
        </select>
        <select name="result" class="form-control input-sm">
          <option value="">全部结果</option>
          <option value="1" <?php echo (isset($_GET['result'])&&$_GET['result']==='1')?'selected':''; ?>>成功</option>
          <option value="0" <?php echo (isset($_GET['result'])&&$_GET['result']==='0')?'selected':''; ?>>失败</option>
        </select>
        <input type="text" name="keyword" class="form-control input-sm" value="<?php echo htmlspecialchars($_GET['keyword']??''); ?>" placeholder="手机号/内容">
        <button type="submit" class="btn btn-sm btn-primary"><i class="fa fa-search"></i></button>
      </form>
    </div>
    <div style="padding:10px 0 0;color:#666;font-size:13px">
      今日成功 <b style="color:#059669"><?php echo $todayOk; ?></b> 条 · 失败 <b style="color:#dc2626"><?php echo $todayFail; ?></b> 条 · 累计 <b><?php echo $total; ?></b> 条
    </div>
    <div class="table-responsive">
      <table class="table table-striped table-bordered table-hover" style="font-size:12.5px">
        <thead><tr><th>ID</th><th>时间</th><th>场景</th><th>手机号</th><th>插件</th><th>内容</th><th>结果</th></tr></thead>
        <tbody>
        <?php if (empty($logs)): ?>
          <tr><td colspan="7" style="text-align:center;color:#999;padding:24px">暂无短信发送记录</td></tr>
        <?php else: foreach ($logs as $l): ?>
          <tr>
            <td><?php echo $l['id']; ?></td>
            <td><?php echo htmlspecialchars($l['addtime']); ?></td>
            <td><?php echo htmlspecialchars(sms_scene_name($l['scene'])); ?></td>
            <td><?php echo htmlspecialchars($l['phone']); ?></td>
            <td><code><?php echo htmlspecialchars($l['plugin']); ?></code></td>
            <td style="max-width:280px"><?php echo nl2br(htmlspecialchars(mb_substr($l['content']??'', 0, 80, 'utf-8'))); ?><?php if (!empty($l['err'])): ?><br><span style="color:#dc2626"><?php echo htmlspecialchars(mb_substr($l['err'],0,80,'utf-8')); ?></span><?php endif; ?></td>
            <td><?php echo $l['result'] ? '<span class="label label-success">成功</span>' : '<span class="label label-danger">失败</span>'; ?></td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
    <?php if ($pages > 1): ?>
    <div class="text-center">
      <ul class="pagination">
        <?php for ($i=1;$i<=$pages;$i++): ?>
          <li class="<?php echo $i==$page?'active':''; ?>"><a href="?page=<?php echo $i; ?>&scene=<?php echo urlencode($_GET['scene']??''); ?>&result=<?php echo urlencode($_GET['result']??''); ?>&keyword=<?php echo urlencode($_GET['keyword']??''); ?>"><?php echo $i; ?></a></li>
        <?php endfor; ?>
      </ul>
    </div>
    <?php endif; ?>
  </div>
</div>
