<?php
// 小杰云商城 · 收银台（沿用原版 mapi_page.php

if (!defined('IN_CRONLITE')) exit;

$code_url = isset($GLOBALS['code_url']) ? $GLOBALS['code_url'] : (isset($code_url) ? $code_url : '');
$result   = isset($GLOBALS['result']) ? $GLOBALS['result'] : (isset($result) ? $result : array());
$order    = isset($GLOBALS['order']) ? $GLOBALS['order'] : (isset($order) ? $order : array());
$conf     = isset($GLOBALS['conf']) ? $GLOBALS['conf'] : (isset($conf) ? $conf : array());

$page = isset($result['page']) ? $result['page']
      : (isset($GLOBALS['pay_type']) ? $GLOBALS['pay_type'] : 'qrcode');

$typename = isset($order['typename']) ? $order['typename'] : '';
if (!$typename && isset($order['type'])) $typename = $order['type'];
if (!$typename && preg_match('/^([a-z]+?)[_-]/', $page, $m)) $typename = $m[1];

$money    = isset($order['realmoney']) ? $order['realmoney'] : (isset($order['money']) ? $order['money'] : 0);
$goods    = isset($order['name']) ? $order['name'] : '';
$trade_no = isset($order['trade_no']) ? $order['trade_no'] : (defined('TRADE_NO') ? TRADE_NO : '');
$addtime  = isset($order['addtime']) ? $order['addtime'] : date('Y-m-d H:i:s');
$paid     = isset($order['status']) && intval($order['status']) >= 1;

// 支付方式 → 名称 / 背景类 / logo / 唤起 scheme
$map = array(
    'wxpay'     => array('微信支付', 'bg-weixin', 'wxpay-white.svg',  'weixin://',                      'weixin://',                      '微信APP', '打开微信APP'),
    'alipay'    => array('支付宝',   'bg-ali',    'alipay-white.svg', 'alipays://platformapi/startapp', 'alipays://platformapi/startapp', '支付宝',  '跳转到支付宝支付'),
    'qqpay'     => array('QQ钱包',   'bg-qq',     'qqpay.svg',        'mqqapi://',                      'mqqapi://',                      'QQ',      '跳转到QQ支付'),
    'douyinpay' => array('抖音支付', 'bg-douyin', '',                 '',                               '',                               '抖音',    '跳转到抖音支付'),
    'bank'      => array('云闪付',   'bg-ali',    '',                 '',                               '',                               '云闪付',  '跳转到云闪付支付'),
    'jdpay'     => array('京东支付', 'bg-qq',     '',                 '',                               '',                               '京东',    '跳转到京东支付'),
);
if (isset($map[$typename])) {
    list($title, $bgClass, $icon, $scheme, $openUrl, $appName, $jumpText) = $map[$typename];
} else {
    $title = '扫码支付'; $bgClass = 'bg-weixin'; $icon = 'wxpay-white.svg';
    $scheme = 'weixin://'; $openUrl = 'weixin://'; $appName = '微信APP'; $jumpText = '跳转到微信支付';
}
$iconUrl = $icon ? '/assets/pay/icon/' . $icon : '';

// 是否生成二维码：只看协议，http(s) 才能扫码；weixin:// 这类 scheme 扫不了
$isScheme = ($code_url !== '' && !preg_match('#^https?://#i', $code_url));

// 设备判断：电脑端走原版 else 分支（wechat_pay.css），手机端走各支付方式分支
$isMobile = function_exists('checkmobile') ? checkmobile() : true;

// 站点绝对根
$baseurl = class_exists('\lib\PayPlugin') ? \lib\PayPlugin::baseUrl() : '/';
$baseurl = rtrim($baseurl, '/') . '/';

// 状态查询必须用站点根绝对路径（本页 URL 是 /pay/xxx/{单号}/，相对地址会 404）
$statusUrl = $baseurl . 'pay.php?act=status&trade_no=' . rawurlencode($trade_no);
$okUrl     = $baseurl . '?buyok=1&orderid=' . rawurlencode($trade_no);

// 静态资源：全部本地
$bsCss   = '/assets/cdn/twitter-bootstrap/3.4.1/css/bootstrap.min.css';
$payCss  = '/assets/pay/css/mobile-style.css?v=7';
$pcCss   = '/assets/css/wechat_pay.css?v=2';
$layCss  = '/assets/layui/css/layui.css';
$layJs   = '/assets/layui/layui.js';
$jq      = '/assets/Agod/jquery.min.js';
$qrJs    = '/assets/cdn/jquery.qrcode/1.0/jquery.qrcode.min.js';

function mapi_js($v)
{
    return json_encode((string)$v, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
}

//模板选择：与原版 mapi_page.php 的分支一一对应
if ($typename === 'alipay') {
    $tpl = 'alipay';
} elseif ($typename === 'qqpay') {
    $tpl = 'qqpay';
} elseif (!$isMobile) {
    $tpl = 'pc';            // 电脑端：原版 else 分支（wechat_pay.css）
} else {
    $tpl = 'wxpay';         // 手机端微信 / 其它：原版 wxpay 分支（扫码模板）
}
?>
<!DOCTYPE html>
<html lang="zh-cn">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="initial-scale=1, maximum-scale=1, user-scalable=no, width=device-width">
<meta name="renderer" content="webkit" />
<meta http-equiv="X-UA-Compatible" content="IE=edge,chrome=1">
<title><?php echo htmlspecialchars($title); ?><?php echo $tpl === 'pc' ? '扫码支付' : '手机版'; ?></title>
<?php if ($tpl === 'pc'): ?>
<link href="<?php echo htmlspecialchars($pcCss); ?>" rel="stylesheet" media="screen"/>
<?php else: ?>
<link href="<?php echo htmlspecialchars($bsCss); ?>" rel="stylesheet" />
<link href="<?php echo htmlspecialchars($payCss); ?>" rel="stylesheet" />
<?php endif; ?>
<?php  ?>
<link href="<?php echo htmlspecialchars($layCss); ?>" rel="stylesheet" />
<style>
/* 兜底：仅在外部 css 加载失败时生效的最小布局 */
body{max-width:546px;margin:0 auto;width:100%;font:14px/1.6 -apple-system,BlinkMacSystemFont,"PingFang SC","Microsoft YaHei",Arial,sans-serif;color:#333;background:#f2f3f5;-webkit-font-smoothing:antialiased}
<?php if ($tpl === 'pc'): ?>
/* 电脑版模板自适应 */
body{max-width:100%;background:#f7f7f7}
.body{width:100%;max-width:100%}
.mod-title{width:100%;box-sizing:border-box}
.mod-ct{
    width:100%;
    max-width:880px;
    padding:0 15px;
    margin:15px auto 0;
    box-sizing:border-box;
    background:#fff url("/assets/img/wave.png") top center repeat-x;
}
.mod-ct .order{font-size:20px;padding-top:20px}
.mod-ct .amount{font-size:48px;margin-top:16px}
.mod-ct .qr-image{margin-top:24px}
.mod-ct .qr-image img,.mod-ct .qr-image canvas{max-width:230px;width:230px;height:auto}
.mod-ct .detail{margin-top:30px;padding-top:20px}
.mod-ct .detail .detail-ct{padding:0 15px;margin-bottom:15px;font-size:14px;text-align:right;line-height:26px;word-break:break-all}
.mod-ct .detail .detail-ct dd{word-break:break-all}
.mod-ct .tip{margin-top:30px;padding:24px 0}
.mod-ct .tip .tip-text{margin-left:12px;font-size:15px;line-height:26px}
/* 两侧小装饰：原设计靠 135px padding */
.mod-ct .tip .dec-left{left:0}
.mod-ct .tip .dec-right{right:0}
.foot{width:100%;max-width:880px;margin:24px auto;box-sizing:border-box;padding:0 15px}
@media (max-width:480px){
    .mod-ct .amount{font-size:36px}
    .mod-ct .tip .dec{display:none}
    .mod-ct .tip .tip-text{margin-left:0;display:block;text-align:center;margin-top:10px}
}
<?php endif; ?>
.main{position:relative;min-height:100vh;padding-bottom:24px;overflow:hidden}
.bg-weixin::before,.bg-ali::before,.bg-qq::before,.bg-douyin::before{content:'';display:block;width:100%;height:180px}
.bg-weixin::before{background:linear-gradient(90deg,#00AA72 0%,#24B77F 49.92%,#6cd990 100.88%)}
.bg-ali::before{background:linear-gradient(90deg,#1677ff 0%,#3d88f1 49.92%,#84b3f4 100.88%)}
.bg-qq::before{background:linear-gradient(90deg,#f2c43f 0%,#f0cc60 49.92%,#f2d580 100.88%)}
.bg-douyin::before{background:linear-gradient(90deg,#1e252f 0%,#475971 49.92%,#687482 100.88%)}
.payment-logo{position:relative;display:flex;align-items:center;height:80px;padding:7px 18px;margin-bottom:15px}
.payment-logo img{width:80px}
.payment-logo .logo-tile{color:#fff;font-size:26px;font-weight:500;letter-spacing:4px;margin-left:14px}
.payment-content{position:relative;background:#fff;border-top-left-radius:20px;border-top-right-radius:20px;padding:25px 20px;min-height:300px}
.content-info h1{font-size:30px;font-weight:700;margin:8px 0 16px}
.nk-activity{list-style:none;padding:0;margin:0}
.nk-activity-item{padding-top:15px;padding-bottom:5px;border-bottom:1px solid #e5e9f2;font-size:13px;color:#666}
.content-footer{margin-top:18px}
.scan-the-code{margin-top:16px}
.list-group{margin-bottom:0}
</style>
</head>
<body>

<?php if ($tpl === 'pc'): ?>
<!-- 电脑端 / 通用扫码 -->
<div class="body">
<h1 class="mod-title">
<span class="ico-<?php echo ($typename === 'alipay') ? 'wechat' : 'wechat'; ?>"></span><span class="text"><?php echo htmlspecialchars($title); ?></span>
</h1>
<div class="mod-ct">
<div class="order">
</div>
<div class="amount">¥<?php echo number_format(floatval($money), 2); ?></div>
<div class="qr-image" id="qrcode">
</div>
<div class="detail" id="orderDetail">
<dl class="detail-ct" style="display: none;">
<dt>购买物品</dt>
<dd id="productName"><?php echo htmlspecialchars($goods); ?></dd>
<dt>商户订单号</dt>
<dd id="billId"><?php echo htmlspecialchars($trade_no); ?></dd>
<dt>创建时间</dt>
<dd id="createTime"><?php echo htmlspecialchars($addtime); ?></dd>
</dl>
<a href="javascript:void(0)" class="arrow"><i class="ico-arrow"></i></a>
</div>
<div class="tip">
<span class="dec dec-left"></span>
<span class="dec dec-right"></span>
<div class="ico-scan"></div>
<div class="tip-text">
<p>请使用<?php echo htmlspecialchars($appName); ?>扫一扫</p>
<p>扫描二维码完成支付</p>
</div>
</div>
<div class="tip-text">
</div>
</div>
<div class="foot">
<div class="inner">
<p>手机用户可保存上方二维码到手机中</p>
<p>在扫一扫中选择"相册"即可</p>
</div>
</div>
</div>

<?php elseif ($tpl === 'alipay' || $tpl === 'qqpay'): ?>
<!-- 支付宝 / QQ钱包 -->
<div class="main">
    <div class="<?php echo htmlspecialchars($bgClass); ?>"></div>
    <div class="payment-logo">
        <?php if ($iconUrl): ?>
        <img src="<?php echo htmlspecialchars($iconUrl); ?>" alt="logo">
        <?php endif; ?>
        <span class="logo-tile"><?php echo htmlspecialchars($title); ?></span>
    </div>
    <div class="payment-content">
        <div class="content-info">
            <h1>¥<?php echo number_format(floatval($money), 2); ?></h1>
            <ul class="nk-activity">
                <li class="nk-activity-item">
                    <span>商品名称：<?php echo htmlspecialchars($goods); ?></span>
                </li>
                <li class="nk-activity-item">
                    <span>商户订单号：<?php echo htmlspecialchars($trade_no); ?></span>
                </li>
                <li class="nk-activity-item">
                    <span>创建时间：<?php echo htmlspecialchars($addtime); ?></span>
                </li>
            </ul>
        </div>
        <div class="content-footer">
            <a href="javascript:;" id="openUrl" class="btn <?php echo ($tpl === 'alipay') ? 'btn-primary' : 'btn-warning'; ?> btn-block btn-lg"><?php echo htmlspecialchars($jumpText); ?></a>
            <a href="javascript:checkresult()" class="btn btn-info btn-block btn-lg">检测支付状态</a>
        </div>
    </div>
</div>

<?php else: ?>
<!-- 手机端微信 / 其它 -->
<div class="main">
    <div class="<?php echo htmlspecialchars($bgClass); ?>"></div>
    <div class="payment-logo payment-logo-wxwap">
        <?php if ($iconUrl): ?>
        <img src="<?php echo htmlspecialchars($iconUrl); ?>" alt="logo">
        <?php endif; ?>
        <span class="logo-tile"><?php echo htmlspecialchars($title); ?></span>
    </div>
    <div class="payment-content">
        <h1 style="margin-top: 8px;margin-bottom: 16px;">¥<?php echo number_format(floatval($money), 2); ?></h1>

        <?php if ($code_url === ''): ?>
        <div class="list-group">
            <div class="list-group-item" style="color:#999">
                未能获取到付款信息，请返回重新发起，或保留订单号联系客服。
            </div>
        </div>
        <?php else: ?>
        <div class="scan-the-code">
            <ul class="nav nav-group" role="tablist">
                <li class="active">
                    <a href="JavaScript:;"><i class="icon-qrcode"></i>扫码支付</a>
                </li>
                <li>
                    <a href="JavaScript:downloadCanvas();"><i class="icon-download"></i>保存二维码</a>
                </li>
            </ul>
            <div class="list-group">
                <div class="list-group-item text-center">
                    <h5 class="qr-title">请使用<?php echo htmlspecialchars($appName); ?>扫描二维码支付</h5>
                    <?php if (!$isScheme): ?>
                    <div class="qr-image" id="qrcode"></div>
                    <?php else: ?>
                    <div class="qr-image" style="padding:24px 0;color:#999;font-size:13px">
                        当前为<?php echo htmlspecialchars($title); ?>唤起链接，请点击下方按钮打开
                    </div>
                    <?php endif; ?>
                    <div class="operate">
                        <a href="<?php echo htmlspecialchars($isScheme ? $code_url : $openUrl, ENT_QUOTES, 'UTF-8'); ?>" class="btn btn-default">
                            <span class="glyphicon glyphicon-new-window" aria-hidden="true"></span>
                            <span>打开<?php echo htmlspecialchars($appName); ?></span>
                        </a>
                        <a href="javascript:checkresult()" class="btn btn-default">
                            <span class="glyphicon glyphicon-repeat" aria-hidden="true"></span>
                            <span>检测支付状态</span>
                        </a>
                    </div>
                </div>
                <div class="list-group-item">
                    <span>二维码链接：<a href="<?php echo htmlspecialchars($code_url, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($code_url, ENT_QUOTES, 'UTF-8'); ?></a></span>
                    <span><button id="copy-btn" data-clipboard-text="<?php echo htmlspecialchars($code_url, ENT_QUOTES, 'UTF-8'); ?>" class="btn btn-info btn-sm">复制</button></span>
                </div>
                <div class="list-group-item">
                    <small>提示：你可将以上二维码链接发到自己<?php echo htmlspecialchars($appName); ?>的聊天框（在<?php echo htmlspecialchars($appName); ?>顶部搜索框可以搜到自己的<?php echo htmlspecialchars($appName); ?>），点击即可进入支付！</small>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<script src="<?php echo htmlspecialchars($jq); ?>"></script>
<script src="<?php echo htmlspecialchars($layJs); ?>"></script>
<?php if ($tpl !== 'alipay' && $tpl !== 'qqpay'): ?>
<script src="<?php echo htmlspecialchars($qrJs); ?>"></script>
<?php endif; ?>
<script>
var code_url  = <?php echo mapi_js($code_url); ?>;
var openUrl   = <?php echo mapi_js($isScheme ? $code_url : $openUrl); ?>;
var statusUrl = <?php echo mapi_js($statusUrl); ?>;
var okUrl     = <?php echo mapi_js($okUrl); ?>;
var typeName  = <?php echo mapi_js($title); ?>;
var appName   = <?php echo mapi_js($appName); ?>;
var tpl       = <?php echo mapi_js($tpl); ?>;
var isScheme  = <?php echo $isScheme ? 'true' : 'false'; ?>;
var paid      = <?php echo $paid ? 'true' : 'false'; ?>;
var busy = false, done = false, timer = null, failTimes = 0;

// layer 走 layui 全套（后台同款，图标才正常）
var layerReady = false, waiters = [];
function flushWaiters(){ while(waiters.length){ waiters.shift()(); } }
function withLayer(cb){
    if(typeof layer !== 'undefined' && layer && typeof layer.msg === 'function'){ cb(layer); return; }
    waiters.push(function(){ cb((typeof layer !== 'undefined') ? layer : null); });
    if(layerReady) return;
    layerReady = true;
    if(typeof layui !== 'undefined' && layui && typeof layui.use === 'function'){
        try{
            layui.use(['layer'], function(){
                if(window.layui && layui.layer) window.layer = layui.layer;
                flushWaiters();
            });
        }catch(e){ flushWaiters(); }
    }else{ flushWaiters(); }
}

var loadingIdx = null;
function pop(msg, icon, opt){
    opt = opt || {};
    withLayer(function(L){
        if(L && typeof L.msg === 'function'){
            L.msg(msg, {icon: icon || 0, shade: 0, time: opt.time || 1800});
        }
    });
}
/** 打开 loading（time:0 = 不自动关闭，需手动 closeLoading） */
function showLoading(msg){
    withLayer(function(L){
        if(L && typeof L.msg === 'function'){
            loadingIdx = L.msg(msg || '正在检测支付状态...', {icon: 16, shade: 0, time: 0});
        }
    });
}
function closeLoading(){
    withLayer(function(L){
        if(L && typeof L.close === 'function' && loadingIdx !== null){
            try{ L.close(loadingIdx); }catch(e){}
        }
        if(L && typeof L.closeAll === 'function'){ try{ L.closeAll('msg'); }catch(e){} }
        loadingIdx = null;
    });
}

// 支付成功：manual 为手动点击时立即跳转
function paySuccess(manual){
    if(done){
        // 已成功过：手动点击时直接跳转，避免"点了没反应只能干等"
        if(manual) window.location.replace(okUrl);
        return;
    }
    done = true;
    if(timer) clearInterval(timer);
    closeLoading();
    pop('支付成功，正在跳转中...', 1);
    setTimeout(function(){ window.location.replace(okUrl); }, manual ? 300 : 1200);
}

function query(silent, force){
    if(busy && !force) return;
    if(done) return;
    busy = true;
    $.ajax({
        type: 'GET',
        dataType: 'json',
        url: statusUrl,
        data: {_: Date.now()},
        timeout: 8000,
        cache: false,
        success: function(data){
            busy = false; failTimes = 0;
            if(data && (data.code >= 1 || data.paid == 1)){
                // 先关掉 loading，再弹成功提示，否则会被 loading 盖住
                if(!silent) closeLoading();
                paySuccess(!silent);
                return;
            }
            if(!silent){ closeLoading(); pop('您还未完成付款，请继续付款', 0); }
        },
        error: function(xhr, st){
            busy = false; failTimes++;
            if(!silent){
                closeLoading();
                pop('查询失败(' + st + (xhr && xhr.status ? ' HTTP'+xhr.status : '') + ')，请重试', 2);
            }
            if(failTimes >= 5){ failTimes = 0; pop('查询连续失败，请点击「检测支付状态」重试或刷新本页', 2); }
        }
    });
}

// 手动检测：已成功直接跳转，否则显示 loading 再查询
function checkresult(){
    if(done){ paySuccess(true); return; }
    showLoading('正在检测支付状态...');
    busy = false;
    query(false, true);
}

function downloadCanvas(){
    var canvas = document.getElementsByTagName('canvas')[0];
    if(!canvas){ pop('二维码尚未生成', 0); return; }
    var a = document.createElement('a');
    a.download = typeName + '二维码.png';
    a.href = canvas.toDataURL('image/png');
    a.dispatchEvent(new MouseEvent('click'));
}

$(function(){
    // 复制：不依赖 clipboard.js，少一个外域脚本
    $('#copy-btn').on('click', function(){
        var text = $(this).attr('data-clipboard-text') || '';
        var ok = false;
        var ta = document.createElement('textarea');
        ta.value = text; ta.style.position = 'absolute'; ta.style.left = '-9999px';
        document.body.appendChild(ta); ta.select();
        try{ ok = document.execCommand('copy'); }catch(e){ ok = false; }
        document.body.removeChild(ta);
        pop(ok ? ('复制成功，请到' + appName + '里面粘贴') : '复制失败，请长按链接后手动复制', ok ? 1 : 2);
    });

    // 支付宝 / QQ：绑定唤起链接（原版是自动跳转，这里改为点击触发，避免被判强制跳转广告）
    var ob = document.getElementById('openUrl');
    if(ob){ ob.href = openUrl || code_url; }
});

$(function(){
    withLayer(function(){});   // 预热 layer，首次点击就有图标

    // 生成二维码（仅 http(s) 链接）
    if(code_url && /^https?:\/\//i.test(code_url)){
        try{
            $('#qrcode').qrcode({
                text: code_url,
                width: 230,
                height: 230,
                foreground: "#000000",
                background: "#ffffff",
                typeNumber: -1
            });
        }catch(e){
            $('#qrcode').html('<div style="color:#999;font-size:12px">二维码生成失败，请使用下方链接</div>');
        }
    }

    // 电脑端：订单详情折叠（原版交互）
    $('#orderDetail .arrow').on('click', function(){
        if($('#orderDetail').hasClass('detail-open')){
            $('#orderDetail .detail-ct').slideUp(500, function(){ $('#orderDetail').removeClass('detail-open'); });
        }else{
            $('#orderDetail .detail-ct').slideDown(500, function(){ $('#orderDetail').addClass('detail-open'); });
        }
    });

    if(paid){ paySuccess(); return; }
    timer = setInterval(function(){ query(true); }, 3000);
    setTimeout(function(){ query(true); }, 1200);
    setTimeout(function(){ if(!done) pop('等待超时，若您已付款请点击「检测支付状态」或刷新本页', 0); }, 300000);
});
</script>
</body>
</html>
