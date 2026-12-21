<?php
// 举报供货商（全新）：真实举报表单 + 入库
require __DIR__ . '/bootstrap.php';

use sup\Report;
use sup\Render;
use sup\Auth;

@header('Content-Type:text/html;charset=UTF-8');
$sid = intval(isset($_GET['sid']) ? $_GET['sid'] : 0);
$tid = intval(isset($_GET['tid']) ? $_GET['tid'] : 0);
$title = '举报供货商';

$sup = $DB->getRow('SELECT sid,nickname,user FROM pre_supplier WHERE sid=:sid LIMIT 1', array(':sid' => $sid));
if (!$sup) { exit("<script>alert('供货商不存在！');history.go(-1);</script>"); }

// 提交举报
if (isset($_POST['submit'])) {
    $uid = Auth::isLogin() ? Auth::sid() : 0;
    $reason = trim(strip_tags(daddslashes($_POST['reason'])));
    $content = trim(strip_tags(daddslashes($_POST['content'])));
    $evidence = trim(strip_tags(daddslashes(isset($_POST['evidence']) ? $_POST['evidence'] : '')));
    $res = Report::submit($sid, $tid, $uid, $reason, $content, $evidence);
    if ($res['ok']) exit("<script>alert('" . $res['msg'] . "');location.href='./sup.php?sid=$sid';</script>");
    exit("<script>alert('" . $res['msg'] . "');history.go(-1);</script>");
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no">
<title><?php echo htmlspecialchars($title); ?> - <?php echo htmlspecialchars($conf['sitename']); ?></title>
<link rel="stylesheet" href="//lib.baomitu.com/twitter-bootstrap/3.4.1/css/bootstrap.min.css">
<link rel="stylesheet" href="//lib.baomitu.com/font-awesome/4.7.0/css/font-awesome.min.css">
<style>
body{background:#f2f4f7;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Arial,sans-serif;margin:0}
.wrap{max-width:520px;margin:24px auto;padding:0 12px}
.card{background:#fff;border-radius:14px;box-shadow:0 8px 30px rgba(0,0,0,.06);padding:24px}
.card h2{font-size:18px;color:#303133;margin:0 0 6px}
.card .sub{font-size:13px;color:#909399;margin-bottom:20px}
.f-label{font-size:14px;color:#606266;margin:14px 0 8px;font-weight:600}
.f-input,.f-select,.f-textarea{width:100%;border:1px solid #dcdfe6;border-radius:8px;padding:10px 12px;font-size:14px;box-sizing:border-box;outline:none}
.f-input:focus,.f-select:focus,.f-textarea:focus{border-color:#409eff}
.f-textarea{min-height:100px;resize:vertical}
.btn-submit{width:100%;height:44px;background:linear-gradient(135deg,#f56c6c,#e64242);color:#fff;border:none;border-radius:8px;font-size:15px;font-weight:600;cursor:pointer;margin-top:20px}
.tip{font-size:12px;color:#c0c4cc;margin-top:12px;text-align:center}
</style>
</head>
<body>
<div class="wrap">
  <div class="card">
    <h2><i class="fa fa-flag"></i> 举报供货商</h2>
    <p class="sub">被举报供货商：<?php echo htmlspecialchars($sup['nickname'] ?: $sup['user']); ?>（ID: <?php echo $sid; ?><?php if ($tid) echo ' · 商品ID: ' . $tid; ?>）</p>
    <form method="post" action="" data-ajax>
      <div class="f-label">举报理由</div>
      <select name="reason" class="f-select" required>
        <option value="">请选择举报理由</option>
        <?php foreach (Report::reasons() as $r) { ?><option value="<?php echo htmlspecialchars($r); ?>"><?php echo htmlspecialchars($r); ?></option><?php } ?>
      </select>
      <div class="f-label">详细描述</div>
      <textarea name="content" class="f-textarea" required placeholder="请描述具体情况（至少5个字），便于我们核实处理"></textarea>
      <div class="f-label">证据图片地址（选填）</div>
      <input type="text" name="evidence" class="f-input" placeholder="多个地址用英文逗号分隔">
      <button type="submit" name="submit" value="1" class="btn-submit">提交举报</button>
    </form>
    <p class="tip">请勿恶意举报，虚假举报将被记录。我们会在 1-3 个工作日内处理。</p>
  </div>
</div>
</body>
</html>
