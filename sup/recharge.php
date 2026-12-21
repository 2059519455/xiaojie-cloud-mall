<?php
// 充值余额（交易域薄控制器）
// 充值下单走 sup\Money，支付成功后由主站回调统一入账。
require __DIR__ . '/bootstrap.php';

use sup\Auth;
use sup\Money;

$title = "充值余额";
include "./head.php";

if (!Auth::isLogin()) {
	exit("<script language='javascript'>window.location.href='./login.php?back=recharge';</script>");
}
$sid = Auth::sid();
?><style>
img.logo{width: 20px;margin: -2px 5px 0 5px;}
</style>
<div class="wrapper">
<div class="col-md-6">
<div class="panel panel-default">
    <div class="panel-heading font-bold" style="background-color: #9999CC;color: white;">
		充值余额
	</div>
	<div class="panel-body text-center">
			<b>我当前的账户余额：<span style="font-size:16px; color:#FF6133;"><?php echo $suprow["rmb"];?></span> 元</b>
			<hr>
			<input type="text" class="form-control" name="value" autocomplete="off" placeholder="输入要充值的余额"><br>
<?php
// 支付插件引擎：按后台配置的支付方式动态渲染（与用户中心一致）
require_once ROOT . 'includes/paycompat.php';
require_once ROOT . 'includes/lib/PayPlugin.php';
require_once ROOT . 'includes/lib/PayChannel.php';
require_once ROOT . 'includes/lib/PayType.php';
if (!defined('PAYPLUGIN_ROOT')) define('PAYPLUGIN_ROOT', ROOT . 'plugins/');
$payIcons = array(
    'alipay' => '../assets/img/alipay.png', 'wxpay' => '../assets/img/wxpay.png',
    'qqpay' => '../assets/img/qqpay.png', 'usdt_pay' => '../plugins/usdt/icon.svg',
    'usdt' => '../plugins/usdt/icon.svg',
);
$payTypes = payplugin_types($conf);
if (empty($payTypes)) {
    echo '<div class="alert alert-warning text-left">后台尚未配置任何支付方式，请联系管理员。</div>';
}
foreach ($payTypes as $pt) {
    $ico = isset($payIcons[$pt['name']]) ? $payIcons[$pt['name']] : '../plugins/' . $pt['name'] . '/icon.svg';
    echo '<button type="button" class="btn btn-default pay-btn" data-type="' . htmlspecialchars($pt['name']) . '"><img src="' . htmlspecialchars($ico) . '" class="logo" onerror="this.style.display=\'none\'">' . htmlspecialchars($pt['showname']) . '</button>&nbsp;';
}
?><button type="button" class="btn btn-primary" data-toggle="modal" data-target="#myModa4" id="alink" style="visibility: hidden;"></button>
<hr>

	</div>
</div>
</div>
<div class="col-md-6">
	<div class="panel panel-default">
    <div class="panel-heading font-bold" style="background-color: #9999CC;color: white;">充值记录</div>
		  <div class="panel-body">

      <div class="table-responsive">
        <table class="table table-striped">
          <thead><tr><th>充值金额</th><th>充值时间</th><th>状态</th></tr></thead>
          <tbody>
<?php 
$flag = false;
foreach (Money::logs($sid, 10, '充值') as $res) {
	$flag = true;
	echo "<tr><td><b>" . $res["point"] . "</b></td><td>" . $res["addtime"] . "</td><td><font color=\"green\">已完成</font></td></tr>";
}
if (!$flag) {
	echo "<tr class=\"no-records-found\"><td colspan=\"99\">暂无充值记录</td></tr>";
}
?>          </tbody>
        </table>
      </div>
    </div>
  </div>
 </div>
</div>
<?php 
include "./foot.php";
?><script>
function dopay(type){
	var value=$("input[name='value']").val();
	if(value=='' || value==0){layer.alert('充值金额不能为空');return false;}
	$.get("ajax_user.php?act=recharge&type="+type+"&value="+value, function(data) {
		if(data.code == 0){
			var tradeNo = data.trade_no || (data.data && data.data.trade_no);
			if(!tradeNo){layer.alert('订单号获取失败，请重试');return false;}
			window.location.href='../other/submit.php?type='+type+'&orderid='+tradeNo;
		}else{
			layer.alert(data.msg);
		}
	}, 'json');
}
$(document).ready(function(){
$(".pay-btn").click(function(){
	dopay($(this).attr('data-type'))
});
})
</script>