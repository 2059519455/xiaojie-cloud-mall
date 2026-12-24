<?php
// 供货商信息页（全新）：卡片「查看信息」的目标页
require __DIR__ . '/bootstrap.php';
$title = '供货商信息';

$sid = intval(isset($_GET['sid']) ? $_GET['sid'] : 0);
$rows = $DB->getRow('SELECT * FROM pre_supplier WHERE sid=:sid AND status=1 LIMIT 1', array(':sid' => $sid));
if (!$rows) exit("<script>alert('不存在此供货商！');location.href='/';</script>");
if (floatval($rows['bond']) < floatval(isset($conf['sup_bond']) ? $conf['sup_bond'] : 0)) exit("<script>alert('此供货商未缴纳保证金！');location.href='/';</script>");

$numrows = $DB->getColumn("SELECT count(*) FROM pre_tools WHERE active=1 AND goods_sid=:__cs0 AND audit_status='1'",array(':__cs0' => $sid));
$rs = $DB->query("SELECT tid,cid,name FROM pre_tools WHERE active=1 AND goods_sid=:__cs0 AND audit_status='1' ORDER BY sort ASC",array(':__cs0' => $sid));

$nickname = !empty($rows['nickname']) ? htmlspecialchars($rows['nickname']) : htmlspecialchars($rows['user']);
if (empty($rows['qq']) && !empty($rows['faceimg'])) $faceimg = htmlspecialchars($rows['faceimg']);
elseif (!empty($rows['qq'])) $faceimg = '//q4.qlogo.cn/headimg_dl?dst_uin=' . $rows['qq'] . '&spec=100';
else $faceimg = '../assets/img/user.png';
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
.card{background:#fff;border-radius:14px;box-shadow:0 8px 30px rgba(0,0,0,.06);overflow:hidden}
.card-head{background:linear-gradient(135deg,#409eff,#67c23a);padding:28px 20px;text-align:center;color:#fff}
.card-head img{width:64px;height:64px;border-radius:50%;border:3px solid rgba(255,255,255,.6)}
.card-head h2{font-size:18px;margin:12px 0 4px}
.card-head p{font-size:13px;margin:0;opacity:.9}
.card-body{padding:20px}
.stat{display:flex;text-align:center;padding:12px 0;background:#f8f9fb;border-radius:8px;margin-bottom:16px}
.stat div{flex:1}.stat .n{font-size:18px;font-weight:700;color:#303133}.stat .l{font-size:12px;color:#909399;margin-top:4px}
.notice{background:#fdf6ec;color:#e6a23c;font-size:12px;padding:10px 12px;border-radius:8px;margin-bottom:16px;line-height:1.6}
.goods-item{display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1px solid #ebeef5;font-size:14px}
.goods-item:last-child{border-bottom:none}
.goods-item a{color:#409eff;text-decoration:none}
.btn-report{display:block;width:100%;height:42px;line-height:42px;text-align:center;background:linear-gradient(135deg,#f56c6c,#e64242);color:#fff;border-radius:8px;font-size:14px;font-weight:600;text-decoration:none;margin-top:16px}
</style>
</head>
<body>
<div class="wrap">
  <div class="card">
    <div class="card-head">
      <img src="<?php echo htmlspecialchars($faceimg); ?>" alt="avatar">
      <h2><?php echo $nickname; ?></h2>
      <p>供货商 ID: <?php echo $sid; ?></p>
    </div>
    <div class="card-body">
      <div class="stat">
        <div><div class="n"><?php echo $numrows; ?></div><div class="l">在售商品</div></div>
        <div><div class="n"><?php echo htmlspecialchars($rows['bond']); ?>元</div><div class="l">已缴保证金</div></div>
        <div><div class="n"><?php echo htmlspecialchars(substr($rows['addtime'], 0, 10)); ?></div><div class="l">入驻时间</div></div>
      </div>
      <div class="notice"><i class="fa fa-shield"></i> 以下商品由该供货商提供，由平台担保购买。请勿脱离平台交易，谨防受骗（线下交易，平台不负任何责任）。</div>
      <?php while ($res = $rs->fetch()) { ?>
      <div class="goods-item">
        <span><?php echo htmlspecialchars($res['name']); ?></span>
        <a href="/?cid=<?php echo $res['cid']; ?>&tid=<?php echo $res['tid']; ?>" target="_blank" class="btn btn-primary btn-xs">查看</a>
      </div>
      <?php } ?>
      <?php if ($numrows == 0) { ?><p style="text-align:center;color:#909399;font-size:13px">暂无在售商品</p><?php } ?>
      <a href="./report.php?sid=<?php echo $sid; ?>" class="btn-report"><i class="fa fa-flag"></i> 举报该供货商</a>
    </div>
  </div>
</div>
</body>
</html>
