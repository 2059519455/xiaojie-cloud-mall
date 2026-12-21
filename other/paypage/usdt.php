<?php
// USDT-TRC20 收银台
// 展示收款地址与金额，轮询 pay.php?act=status 确认到账后自动跳转

if (!defined('IN_CRONLITE')) exit;

$result   = isset($GLOBALS['result']) ? $GLOBALS['result'] : (isset($result) ? $result : array());
$order    = isset($GLOBALS['order']) ? $GLOBALS['order'] : (isset($order) ? $order : array());

$data = (isset($result['data']) && is_array($result['data'])) ? $result['data']
      : (isset($GLOBALS['pay_data']) ? $GLOBALS['pay_data'] : array());

$usdt       = isset($data['usdt']) ? $data['usdt'] : '';
$address    = isset($data['address']) ? $data['address'] : '';
$valid      = isset($data['valid']) ? $data['valid'] : 0;
$validTime  = isset($data['valid_time']) ? $data['valid_time'] : 30;
$rate       = isset($data['rate']) ? $data['rate'] : 0;

$money     = isset($order['realmoney']) ? $order['realmoney'] : (isset($order['money']) ? $order['money'] : 0);
$trade_no  = isset($order['trade_no']) ? $order['trade_no'] : (defined('TRADE_NO') ? TRADE_NO : '');
$goods     = isset($order['name']) ? $order['name'] : '';

$baseurl   = class_exists('\lib\PayPlugin') ? \lib\PayPlugin::baseUrl() : '/';
$baseurl   = rtrim($baseurl, '/') . '/';
$statusUrl = $baseurl . 'pay.php?act=status&trade_no=' . rawurlencode($trade_no);
$okUrl     = $baseurl . '?buyok=1&orderid=' . rawurlencode($trade_no);

$layCss = '/assets/layui/css/layui.css';
$layJs  = '/assets/layui/layui.js';
$jq     = '/assets/Agod/jquery.min.js';
$qrJs   = '/assets/cdn/jquery.qrcode/1.0/jquery.qrcode.min.js';

function usdt_js($v)
{
    return json_encode((string)$v, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
}
?>
<!DOCTYPE html>
<html lang="zh-cn">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="initial-scale=1, maximum-scale=1, user-scalable=no, width=device-width">
<meta name="renderer" content="webkit" />
<title>USDT-TRC20 在线收银台</title>
<link href="<?php echo htmlspecialchars($layCss); ?>" rel="stylesheet" />
<style>
body{margin:0;padding:0;background:#f2f3f5;font:14px/1.6 -apple-system,BlinkMacSystemFont,"PingFang SC","Microsoft YaHei",Arial,sans-serif;color:#333}
.wrap{max-width:460px;margin:0 auto;padding:16px}
.card{background:#fff;border-radius:10px;box-shadow:0 2px 10px rgba(0,0,0,.06);overflow:hidden}
.hd{background:linear-gradient(135deg,#26a17b,#0f8a63);color:#fff;padding:18px;text-align:center}
.hd h1{margin:0;font-size:18px;font-weight:600}
.hd .sub{margin-top:6px;font-size:12px;opacity:.85}
.bd{padding:20px 18px}
.amount{text-align:center;font-size:34px;font-weight:700;color:#26a17b;line-height:1.2}
.amount small{display:block;font-size:13px;color:#999;font-weight:400;margin-top:6px}
.tips{background:#fff8e6;border:1px solid #ffe4a8;color:#8a6d00;font-size:12px;line-height:1.8;padding:10px 12px;border-radius:6px;margin:16px 0}
.tips b{color:#c00}
.qrbox{text-align:center;margin:18px 0}
.qrbox #qrcode{display:inline-block;padding:10px;background:#fff;border:1px solid #eee;border-radius:8px}
.addr{background:#f7f8fa;border:1px dashed #d9dde3;border-radius:6px;padding:12px;word-break:break-all;text-align:center;font-size:13px;line-height:1.7}
.addr .lb{color:#999;font-size:12px}
.row{margin-top:12px}
.btn{display:block;width:100%;height:42px;line-height:42px;border:0;border-radius:6px;font-size:15px;cursor:pointer;text-align:center;text-decoration:none}
.btn-main{background:#26a17b;color:#fff}
.btn-def{background:#f2f3f5;color:#555;margin-top:10px}
.timer{margin-top:16px;text-align:center;font-size:13px;color:#666}
.timer b{color:#e33;font-size:16px;font-variant-numeric:tabular-nums}
.info{margin-top:14px;font-size:12px;color:#999;line-height:1.8}
</style>
</head>
<body>
<div class="wrap">
  <div class="card">
    <div class="hd">
      <h1>USDT 在线收银台</h1>
      <div class="sub">TRC20 链上转账 · 请在倒计时内完成</div>
    </div>
    <div class="bd">
      <div class="amount" id="usdt" data-clipboard-text="<?php echo htmlspecialchars($usdt); ?>">
        <?php echo htmlspecialchars($usdt); ?> USDT
        <small>应付人民币 ￥<?php echo htmlspecialchars($money); ?><?php echo $rate ? '（汇率 1 USDT ≈ ' . htmlspecialchars($rate) . ' 元）' : ''; ?></small>
      </div>

      <div class="tips">
        请扫描下方二维码或复制地址，在钱包中转账 <b><?php echo htmlspecialchars($usdt); ?> USDT（TRC20）</b>。<br>
        <b>转账金额必须完全一致，且需在倒计时内完成，否则系统无法自动确认！</b>
      </div>

      <div class="qrbox"><div id="qrcode"></div></div>

      <div class="addr">
        <div class="lb">收款地址（点击复制）</div>
        <div id="address" data-clipboard-text="<?php echo htmlspecialchars($address); ?>"><?php echo htmlspecialchars($address); ?></div>
      </div>

      <div class="row">
        <button class="btn btn-main" id="btnCopy">复制金额与地址</button>
        <button class="btn btn-def" id="btnCheck">我已完成转账，检测支付状态</button>
      </div>

      <div class="timer">剩余支付时间：<b id="clock">--:--</b></div>

      <div class="info">
        订单号：<?php echo htmlspecialchars($trade_no); ?><br>
        请勿向上方地址转入其它资产，非 TRC20-USDT 将无法到账。
      </div>
    </div>
  </div>
</div>

<script src="<?php echo htmlspecialchars($jq); ?>"></script>
<script src="<?php echo htmlspecialchars($qrJs); ?>"></script>
<script src="<?php echo htmlspecialchars($layJs); ?>"></script>
<script>
(function(){
  if (typeof layui !== 'undefined' && layui && typeof layui.use === 'function') {
    layui.use(['layer'], function(){ window.layer = layui.layer; });
  }
})();
function tip(msg, icon){
  if (window.layer && typeof layer.msg === 'function') { layer.msg(msg, {icon: icon||0, shade:0, time:1800}); }
  else { alert(msg); }
}

/* loading 常驻，结果出来后手动关闭再提示，避免盖住结果提示 */
var loadIdx = null;
function showLoadingMsg(msg){
  if (window.layer && typeof layer.msg === 'function') loadIdx = layer.msg(msg, {icon:16, shade:0, time:0});
}
function closeLoading(){
  if (loadIdx !== null && window.layer && typeof layer.close === 'function') { try{ layer.close(loadIdx); }catch(e){} }
  loadIdx = null;
}

var statusUrl = <?php echo usdt_js($statusUrl); ?>;
var okUrl     = <?php echo usdt_js($okUrl); ?>;
var done = false, busy = false, timer = null;

function goOk(){
  if (done) return;
  done = true;
  if (timer) clearInterval(timer);
  closeLoading();
  tip('支付成功，正在跳转中...', 1);
  setTimeout(function(){ window.location.replace(okUrl); }, 1200);
}

$(function(){
  try {
    $('#qrcode').qrcode({width:200, height:200, text: <?php echo usdt_js($address); ?>});
  } catch(e) {
    $('#qrcode').html('<div style="color:#999;font-size:12px">二维码生成失败，请手动复制地址</div>');
  }

  function copy(text){
    var ta = document.createElement('textarea');
    ta.value = text; ta.style.position='fixed'; ta.style.left='-9999px';
    document.body.appendChild(ta); ta.select();
    try { document.execCommand('copy'); } catch(e){}
    document.body.removeChild(ta);
  }
  $('#btnCopy').on('click', function(){
    copy(<?php echo usdt_js($address); ?>);
    tip('收款地址已复制', 1);
  });
  $('#address').on('click', function(){ copy($(this).data('clipboard-text')); tip('收款地址已复制', 1); });
  $('#usdt').on('click', function(){ copy($(this).data('clipboard-text')); tip('金额已复制', 1); });
  $('#btnCheck').on('click', function(){ busy = false; showLoadingMsg('正在检测支付状态...'); query(true); });

  // 倒计时
  var deadline = <?php echo intval($valid); ?>;
  function clock(){
    var ms = deadline - Date.now();
    if (ms <= 0) { $('#clock').text('00:00'); return; }
    var s = Math.floor(ms/1000), m = Math.floor(s/60), h = Math.floor(m/60);
    $('#clock').text((h<10?'0':'')+h + ':' + (m%60<10?'0':'')+(m%60) + ':' + (s%60<10?'0':'')+(s%60));
  }
  clock(); setInterval(clock, 1000);

  function query(manual){
    if (done) { if (manual) { closeLoading(); goOk(); } return; }
    if (busy) return;
    busy = true;
    $.ajax({
      type:'GET', dataType:'json', url: statusUrl,
      data:{_: Date.now(), force: manual ? 1 : 0}, timeout:15000, cache:false,
      success:function(d){
        busy = false;
        if (d && (d.code >= 1 || d.paid == 1)) { goOk(); return; }
        // 未支付也要给提示，否则点击后转圈完没有任何反馈
        if (manual) {
          closeLoading();
          tip('暂未检测到到账记录，请确认已转账 ' + <?php echo usdt_js($usdt); ?> + ' USDT（TRC20）', 0);
        }
      },
      error:function(xhr, status){
        busy = false;
        if (manual) {
          closeLoading();
          tip('查询失败(' + (status || 'error') + ')，请检查网络后重试', 2);
        }
      }
    });
  }
  timer = setInterval(function(){ query(false); }, 3000);
  setTimeout(function(){ query(false); }, 1200);
});
</script>
</body>
</html>
