<?php
if (!defined('IN_CRONLITE')) exit();
$couponSrv = new \lib\Coupon();
$userid    = $islogin2 ? intval($userrow['zid']) : 0;
$zid       = $siterow['zid'] ? intval($siterow['zid']) : 1;
$list      = $couponSrv->getAvailableList($zid, $userid);

// 按获取途径分组：累计消费达标手动领取 / 完成任务自动发放
// 注意：没有配置任何规则的券，getAvailableList() 已直接过滤，不会进这里
$manual = array();   // 配了「累计消费达标」规则 → 满足条件后手动领取
$auto   = array();   // 配了自动发放规则 → 按途径获得
foreach ($list as $c) {
    if (!empty($c['is_manual_claim'])) {
        $manual[] = $c;
    } else {
        $auto[] = $c;
    }
}
?>
<!DOCTYPE html>
<html lang="zh-cn">
<head>
<meta charset="utf-8"/>
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no"/>
<title>领券中心 - <?php echo $conf['sitename']?></title>
<link href="//lib.baomitu.com/twitter-bootstrap/3.3.7/css/bootstrap.min.css" rel="stylesheet"/>
<link href="//lib.baomitu.com/font-awesome/4.7.0/css/font-awesome.min.css" rel="stylesheet"/>
<style>
body{background:#f5f6f8;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,"Helvetica Neue",Arial,sans-serif;margin:0;padding:0;}
.wrapper{max-width:800px;margin:0 auto;padding:14px;}
.page-title{font-size:17px;font-weight:600;margin:12px 0 16px;color:#222;text-align:center;}
.sec-title{font-size:13px;color:#888;margin:18px 0 10px;display:flex;align-items:center;gap:6px;}
.sec-title:before{content:"";width:3px;height:13px;background:#3482FF;border-radius:2px;}
.coupon-item{background:#fff;border-radius:10px;margin-bottom:12px;overflow:hidden;box-shadow:0 1px 4px rgba(0,0,0,.06);}
.coupon-top{display:flex;position:relative;padding:0;}
.coupon-left{width:112px;flex-shrink:0;background:linear-gradient(135deg,#FF7A55,#FF4E6A);color:#fff;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:14px 6px;}
.coupon-left .val{font-size:23px;font-weight:700;line-height:1.1;}
.coupon-left .cond{font-size:11px;opacity:.92;margin-top:5px;}
.coupon-right{flex:1;padding:12px 14px;min-width:0;}
.coupon-right .name{font-size:14px;font-weight:600;color:#222;margin-bottom:5px;word-break:break-all;}
.coupon-right .sub{font-size:12px;color:#999;line-height:1.6;}
.coupon-item.disabled .coupon-left{background:linear-gradient(135deg,#C7CCD4,#A8AFBA);}
.got-badge{position:absolute;right:10px;top:10px;font-size:11px;padding:2px 8px;border-radius:9px;z-index:2;}
.got-unused{background:#e8f2ff;color:#3482FF;}
.got-used,.got-expired{background:#f0f0f0;color:#999;}
.got-mixed{background:#fff4e6;color:#d46b08;}
/* 获取途径区块 */
.way-box{border-top:1px dashed #e6e9f0;padding:10px 14px;background:#fafbfc;}
.way-head{font-size:12px;color:#888;margin-bottom:7px;}
.way-row{display:flex;align-items:center;gap:8px;font-size:12px;color:#555;line-height:1.9;}
.way-row i.way-icon{color:#7c5cff;width:14px;text-align:center;}
.way-tag{display:inline-block;font-size:11px;color:#7c5cff;background:#f3efff;border-radius:4px;padding:1px 7px;}
.way-go{margin-left:auto;font-size:11px;color:#3482FF;text-decoration:none;white-space:nowrap;}
.way-done{color:#52c41a;}
.way-margin{margin-left:8px;}
.way-multi{margin-left:8px;font-size:11px;color:#7c5cff;background:#f3efff;border-radius:4px;padding:1px 7px;}
.way-status{font-size:11px;margin-left:auto;white-space:nowrap;}
.way-status.done{color:#52c41a;}
.way-status.full{color:#bbb;}
.way-status.pending{color:#fa8c16;}
.way-status.lottery{color:#7c5cff;}
.way-row.way-finished{opacity:.62;}
.cond-box{border-top:1px dashed #e6e9f0;padding:10px 14px;background:#fff;}
.cond-title{font-size:12px;color:#888;margin-bottom:6px;}
.cond-list{margin:0;padding:0;list-style:none;}
.cond-list li{font-size:12px;color:#555;line-height:1.9;display:flex;align-items:flex-start;gap:6px;}
.cond-list li i{font-size:12px;margin-top:4px;}
.cond-list li.ok i{color:#52c41a;}
.cond-list li.no i{color:#ff4d4f;}
.cond-list li.no{color:#ff4d4f;}
.coupon-foot{padding:10px 14px;border-top:1px solid #f0f1f3;display:flex;align-items:center;justify-content:space-between;gap:10px;}
.block-reason{font-size:12px;color:#ff4d4f;flex:1;}
.block-reason.ok{color:#52c41a;}
.btn-get{border:none;border-radius:14px;padding:6px 18px;font-size:13px;background:#3482FF;color:#fff;flex-shrink:0;}
.btn-get.done{background:#f0f0f0;color:#aaa;}
.btn-get:disabled{opacity:1;}
.empty{text-align:center;padding:40px 10px;color:#999;background:#fff;border-radius:10px;}
.tip-login{background:#fff8e6;border:1px solid #ffe2a8;border-radius:8px;padding:10px 12px;font-size:13px;color:#8a6100;margin-bottom:14px;}
.tip-login a{color:#3482FF;}
.back-home{display:block;text-align:center;margin:20px 0;font-size:13px;color:#666;}
</style>
</head>
<body>
<div class="wrapper">
  <div class="page-title"><i class="fa fa-ticket"></i> 领券中心</div>

  <?php if (!$islogin2) { ?>
  <div class="tip-login">
    登录后才能领取并使用优惠券。<a href="./user/login.php">立即登录</a> 或 <a href="./user/reg.php">注册账号</a>
  </div>
  <?php } ?>

  <?php if (empty($list)) { ?>
  <div class="empty">
    <div style="font-size:42px;color:#dcdfe6;"><i class="fa fa-ticket"></i></div>
    <p>暂无可获取的优惠券</p>
    <p style="font-size:12px;color:#aaa;">未配置领取规则的优惠券不会显示在这里</p>
  </div>
  <?php } else { ?>

    <?php if (!empty($manual)) { ?>
    <div class="sec-title">累计消费达标可领 · 手动领取</div>
    <?php foreach ($manual as $c) {
      $cond = floatval($c['min_amount']) > 0 ? ('满¥' . number_format($c['min_amount'], 2, '.', '') . '可用') : '无门槛';
      $ok   = $c['can_receive'];
      if (!$islogin2) { $btnText = '登录后领取'; }
      elseif ($ok)    { $btnText = '立即领取'; }
      elseif ($userid > 0 && $c['received'] > 0) { $btnText = '已领取'; }
      elseif (!empty($c['claim_text']) && !$c['claim_ok']) { $btnText = '未达标'; }
      else            { $btnText = '不可领取'; }
    ?>
    <div class="coupon-item <?php echo $ok ? '' : 'disabled'?>">
      <div class="coupon-top">
        <div class="coupon-left">
          <div class="val"><?php echo htmlspecialchars($c['discount_text'])?></div>
          <div class="cond"><?php echo $cond?></div>
        </div>
        <?php if ($userid > 0 && $c['received'] > 0) { ?>
        <span class="got-badge got-<?php echo htmlspecialchars($c['got_state'])?>"><?php echo htmlspecialchars($c['got_state_text'])?></span>
        <?php } ?>
        <div class="coupon-right">
          <div class="name"><?php echo htmlspecialchars($c['name'])?></div>
          <div class="sub">
            <?php echo htmlspecialchars($c['type_text'])?> ｜ <?php echo htmlspecialchars($c['remain_text'])?>
            <?php if (!empty($c['claim_text'])) { ?><br><span style="color:#fa8c16;"><?php echo htmlspecialchars($c['claim_text'])?> · 当前累计消费 ¥<?php echo number_format($c['claim_current'], 2, '.', '')?></span><?php } ?>
            <?php if (intval($c['valid_days']) > 0) { ?><br>领取后 <?php echo intval($c['valid_days'])?> 天内有效<?php } ?>
            <?php if (!empty($c['description'])) { ?><br><?php echo htmlspecialchars($c['description'])?><?php } ?>
          </div>
        </div>
      </div>
      <div class="cond-box">
        <div class="cond-title">使用条件</div>
        <ul class="cond-list">
          <?php foreach ($c['conditions'] as $item) { ?>
          <li class="<?php echo $item['ok'] ? 'ok' : 'no'?>">
            <i class="fa <?php echo $item['ok'] ? 'fa-check-circle' : 'fa-times-circle'?>"></i>
            <span><?php echo htmlspecialchars($item['label'])?></span>
          </li>
          <?php } ?>
        </ul>
      </div>
      <div class="coupon-foot">
        <?php if ($ok) { ?>
          <span class="block-reason ok"><i class="fa fa-check-circle"></i> 可领取</span>
        <?php } else { ?>
          <span class="block-reason"><i class="fa fa-exclamation-circle"></i> <?php echo htmlspecialchars($c['block_reason'])?></span>
        <?php } ?>
        <button type="button" class="btn-get <?php echo $ok ? '' : 'done'?>" <?php echo $ok ? '' : 'disabled'?>
          onclick="receiveCoupon(<?php echo intval($c['cid'])?>, this)"><?php echo htmlspecialchars($btnText)?></button>
      </div>
    </div>
    <?php } ?>
    <?php } ?>

    <?php if (!empty($auto)) { ?>
    <div class="sec-title">完成任务自动发放</div>
    <?php foreach ($auto as $c) {
      $cond = floatval($c['min_amount']) > 0 ? ('满¥' . number_format($c['min_amount'], 2, '.', '') . '可用') : '无门槛';
    ?>
    <div class="coupon-item">
      <div class="coupon-top">
        <div class="coupon-left">
          <div class="val"><?php echo htmlspecialchars($c['discount_text'])?></div>
          <div class="cond"><?php echo $cond?></div>
        </div>
        <?php if ($userid > 0 && $c['received'] > 0) { ?>
        <span class="got-badge got-<?php echo htmlspecialchars($c['got_state'])?>"><?php echo htmlspecialchars($c['got_state_text'])?></span>
        <?php } ?>
        <div class="coupon-right">
          <div class="name"><?php echo htmlspecialchars($c['name'])?></div>
          <div class="sub">
            <?php echo htmlspecialchars($c['type_text'])?> ｜ <?php echo htmlspecialchars($c['remain_text'])?>
            <?php if (intval($c['valid_days']) > 0) { ?><br>获得后 <?php echo intval($c['valid_days'])?> 天内有效<?php } ?>
            <?php if (!empty($c['description'])) { ?><br><?php echo htmlspecialchars($c['description'])?><?php } ?>
          </div>
        </div>
      </div>

      <div class="way-box">
        <div class="way-head">
          获取途径
          <?php if (!empty($c['multi_way'])) { ?>
          <span class="way-multi">完成任一途径即可获得 · 共 <?php echo count($c['ways'])?> 个途径共享额度</span>
          <?php } ?>
        </div>
        <?php foreach ($c['ways'] as $w) {
          $wGot  = intval($w['got']);
          $wCan  = !empty($w['available']);
          $wNoLimit = !empty($w['no_limit']);
          // 抽奖类途径不参与「已完成」淡化：抽中即归用户，可反复参与
          $wDone = (!$wNoLimit && ($wGot > 0 || !$wCan));
        ?>
        <div class="way-row <?php echo $wDone ? 'way-finished' : ''?>">
          <i class="fa <?php echo htmlspecialchars($w['icon'])?> way-icon"></i>
          <span class="way-tag"><?php echo htmlspecialchars($w['scene_text'])?></span>
          <span><?php echo htmlspecialchars($w['guide'])?></span>
          <?php if ($wNoLimit) { ?>
            <span class="way-status lottery">抽中即得</span>
            <?php if (!empty($w['url'])) { ?>
            <a class="way-go" href="<?php echo htmlspecialchars($w['url'])?>">去参与 &gt;</a>
            <?php } ?>
          <?php } elseif ($wGot > 0) { ?>
            <span class="way-status done">已发放 <?php echo $wGot?> 张</span>
          <?php } elseif (!$wCan) { ?>
            <span class="way-status full">额度已满</span>
          <?php } else { ?>
            <span class="way-status pending">待完成</span>
            <?php if (!empty($w['url'])) { ?>
            <a class="way-go" href="<?php echo htmlspecialchars($w['url'])?>">去完成 &gt;</a>
            <?php } ?>
          <?php } ?>
        </div>
        <?php } ?>
      </div>

      <div class="cond-box">
        <div class="cond-title">使用条件</div>
        <ul class="cond-list">
          <?php foreach ($c['conditions'] as $item) { ?>
          <li class="<?php echo $item['ok'] ? 'ok' : 'no'?>">
            <i class="fa <?php echo $item['ok'] ? 'fa-check-circle' : 'fa-times-circle'?>"></i>
            <span><?php echo htmlspecialchars($item['label'])?></span>
          </li>
          <?php } ?>
        </ul>
      </div>

      <div class="coupon-foot">
        <?php if ($userid > 0 && $c['received'] > 0) { ?>
          <span class="block-reason ok"><i class="fa fa-check-circle"></i> 你已获得 <?php echo $c['received']?> 张<?php if ($c['way_quota'] >= 0) { ?>／上限 <?php echo $c['way_quota'] + $c['received']?> 张<?php } ?>，可在下单时使用</span>
        <?php } elseif (!empty($c['multi_way'])) { ?>
          <span class="block-reason"><i class="fa fa-info-circle"></i> 完成上方任一途径即自动发放<?php echo $c['way_quota'] >= 0 ? ('，' . count($c['ways']) . ' 个途径共享 ' . ($c['way_quota'] + $c['received']) . ' 张额度') : '，不限领取数量'?></span>
        <?php } else { ?>
          <span class="block-reason"><i class="fa fa-info-circle"></i> 完成上方任务后自动发放，无需手动领取</span>
        <?php } ?>
        <button type="button" class="btn-get done" disabled><?php echo ($userid > 0 && $c['received'] > 0) ? '已发放' : '任务发放'?></button>
      </div>
    </div>
    <?php } ?>
    <?php } ?>

  <?php } ?>

  <?php if ($islogin2) { ?>
  <div style="text-align:center;margin:16px 0;">
    <a href="./user/coupon.php" class="btn btn-primary btn-sm">查看我的优惠券</a>
  </div>
  <?php } ?>
  <a class="back-home" href="./">← 返回首页下单</a>
</div>
<script src="//lib.baomitu.com/jquery/1.12.4/jquery.min.js"></script>
<script src="//lib.baomitu.com/layer/3.1.1/layer.js"></script>
<script>
function receiveCoupon(cid, obj) {
  if (obj.disabled) { return; }
  var ii = layer.load(2, {shade: [0.1, '#fff']});
  $.ajax({
    type: 'POST',
    url: 'ajax.php?act=coupon_receive',
    data: {cid: cid},
    dataType: 'json',
    success: function (res) {
      layer.close(ii);
      layer.msg(res.msg);
      if (res.code === 0) {
        obj.className = 'btn-get done';
        obj.disabled = true;
        obj.innerHTML = '已领取';
        setTimeout(function () { location.reload(); }, 900);
      } else if (res.msg.indexOf('登录') >= 0) {
        setTimeout(function () { location.href = './user/login.php'; }, 900);
      } else {
        setTimeout(function () { location.reload(); }, 1200);
      }
    },
    error: function () { layer.close(ii); layer.msg('请求失败，请重试'); }
  });
}
</script>
</body>
</html>
