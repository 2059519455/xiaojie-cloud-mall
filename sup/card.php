<?php
// 供货商只读卡片（服务端渲染）
require __DIR__ . '/bootstrap.php';

use sup\Auth;

$sid = intval(isset($_GET['sid']) ? $_GET['sid'] : 0);
$tid = intval(isset($_GET['tid']) ? $_GET['tid'] : 0);

if ($sid <= 0) {
    exit('');
}

$row = $DB->getRow('SELECT sid,user,nickname,faceimg,bond,addtime,status FROM pre_supplier WHERE sid=:sid LIMIT 1', array(':sid' => $sid));
if (!$row || intval($row['status']) !== 1) {
    exit('');
}

// 在售且已审核通过的商品数
$onsale = intval($DB->getColumn("SELECT COUNT(*) FROM pre_tools WHERE goods_sid=:sid AND active=1 AND audit_status=1", array(':sid' => $sid)));

// 昵称优先，缺省用账号
$nickname = htmlspecialchars((!empty($row['nickname']) ? $row['nickname'] : $row['user']), ENT_QUOTES, 'UTF-8');
$face = trim($row['faceimg']);
if ($face !== '' && !preg_match('#^https?://#i', $face)) {
    $face = '/' . ltrim($face, '/');
}
$faceHtml = $face !== ''
    ? '<img src="' . htmlspecialchars($face, ENT_QUOTES, 'UTF-8') . '" alt="" class="sup-card-avatar">'
    : '<span class="sup-card-avatar sup-card-avatar-ph"><i class="fa fa-user"></i></span>';
$bondOk = floatval($row['bond']) > 0;
$addtime = htmlspecialchars($row['addtime'], ENT_QUOTES, 'UTF-8');
$reportUrl = './sup/report.php?sid=' . $sid . ($tid > 0 ? '&tid=' . $tid : '');
$infoUrl = './sup/sup.php?sid=' . $sid;
?>
<style>
.sup-card{margin:10px 0 4px;border:1px solid #e3e8f0;border-radius:10px;overflow:hidden;background:#fff;color:#334155;box-shadow:0 2px 8px rgba(15,23,42,.05);font-weight:normal}
.sup-card-hd{padding:8px 14px;background:linear-gradient(90deg,#eef6ff,#f6fbff);border-bottom:1px solid #e3e8f0;color:#2563eb;font-size:13px}
.sup-card-body{padding:12px 14px}
.sup-card-user{display:flex;align-items:center;gap:11px}
.sup-card-avatar{width:46px;height:46px;border-radius:50%;object-fit:cover;border:2px solid #e0e7ff;flex:none}
.sup-card-avatar-ph{display:flex;align-items:center;justify-content:center;background:#eef2ff;color:#6366f1;font-size:20px}
.sup-card-name{font-size:15px;font-weight:600;color:#0f172a;line-height:1.3}
.sup-card-sub{font-size:12px;color:#94a3b8;margin-top:2px}
.sup-card-stats{display:flex;flex-wrap:wrap;gap:8px 22px;margin-top:12px;padding:10px 0;border-top:1px dashed #e2e8f0;border-bottom:1px dashed #e2e8f0}
.sup-card-stat{display:flex;flex-direction:column;gap:2px}
.sup-card-stat-num{font-size:17px;font-weight:700;color:#0f172a;line-height:1.2}
.sup-card-stat-date{font-size:13px;color:#475569;line-height:1.2}
.sup-card-stat-label{font-size:11px;color:#94a3b8}
.sup-card-stat-badge{display:inline-flex;align-items:center;gap:5px;font-size:12px;padding:3px 9px;border-radius:20px;line-height:1.4}
.sup-card-stat-badge.ok{background:#ecfdf5;color:#059669}
.sup-card-stat-badge.no{background:#fff7ed;color:#ea580c}
.sup-card-actions{display:flex;gap:10px;margin-top:12px}
.sup-card-btn{flex:1;text-align:center;padding:8px 0;border-radius:6px;font-size:13px;text-decoration:none;transition:.15s}
.sup-card-btn-info{background:#2563eb;color:#fff}
.sup-card-btn-info:hover{background:#1d4ed8;color:#fff}
.sup-card-btn-report{background:#fff;color:#dc2626;border:1px solid #fecaca}
.sup-card-btn-report:hover{background:#fef2f2;color:#b91c1c}
.sup-card-tip{margin-top:10px;font-size:11px;color:#94a3b8}
@media(max-width:420px){.sup-card-stats{gap:8px 14px}.sup-card-btn{font-size:12px}}
</style>
<div class="sup-card">
  <div class="sup-card-hd"><i class="fa fa-store"></i> 本商品由供货商提供</div>
  <div class="sup-card-body">
    <div class="sup-card-user">
      <?php echo $faceHtml; ?>
      <div class="sup-card-meta">
        <div class="sup-card-name"><?php echo $nickname; ?></div>
        <div class="sup-card-sub">供货商 ID：<?php echo intval($row['sid']); ?></div>
      </div>
    </div>
    <div class="sup-card-stats">
      <div class="sup-card-stat">
        <span class="sup-card-stat-num"><?php echo $onsale; ?></span>
        <span class="sup-card-stat-label">在售商品</span>
      </div>
      <div class="sup-card-stat">
        <span class="sup-card-stat-badge <?php echo $bondOk ? 'ok' : 'no'; ?>">
          <i class="fa <?php echo $bondOk ? 'fa-shield-alt' : 'fa-exclamation-circle'; ?>"></i>
          <?php echo $bondOk ? '已缴保证金' : '未缴保证金'; ?>
        </span>
      </div>
      <div class="sup-card-stat">
        <span class="sup-card-stat-date"><?php echo $addtime; ?></span>
        <span class="sup-card-stat-label">入驻时间</span>
      </div>
    </div>
    <div class="sup-card-actions">
      <a href="<?php echo $infoUrl; ?>" target="_blank" class="sup-card-btn sup-card-btn-info"><i class="fa fa-id-card"></i> 查看信息</a>
      <a href="<?php echo $reportUrl; ?>" target="_blank" class="sup-card-btn sup-card-btn-report"><i class="fa fa-flag"></i> 举报供货商</a>
    </div>
    <div class="sup-card-tip"><i class="fa fa-info-circle"></i> 平台担保交易，请勿线下转账，谨防诈骗</div>
  </div>
</div>
