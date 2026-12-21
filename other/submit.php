<?php
require 'inc.php';
@header('Content-Type: text/html; charset=UTF-8');
?>
<!DOCTYPE html>
<html>
<head>
	<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>正在为您跳转到支付页面，请稍候...</title>
    <style type="text/css">
body{margin:0;padding:0}
p{position:absolute;left:50%;top:50%;height:35px;margin:-35px 0 0 -160px;padding:20px;font:bold 16px/30px "宋体",Arial;background:#f9fafc url(./assets/img/loading.gif) no-repeat 20px 20px;text-indent:40px;border:1px solid #c5d0dc}
#waiting{font-family:Arial}
    </style>
</head>
<body>
<?php

$type=isset($_GET['type'])?$_GET['type']:exit('No type!');
$orderid=isset($_GET['orderid'])?$_GET['orderid']:exit('No orderid!');
if(!is_numeric($orderid))exit('订单号不符合要求!');
$row=$DB->getRow("SELECT * FROM pre_pay WHERE trade_no=:trade_no LIMIT 1", [':trade_no'=>$orderid]);
if(!$row['trade_no'])exit('该订单号不存在，请返回来源地重新发起请求！');
if($row['money']=='0' || !preg_match('/^[0-9.]+$/', $row['money']))exit('订单金额不合法');
if($row['status']>=1)exit('该订单已支付完成，请<a href="/">返回重新生成订单</a>');

// 所有支付方式统一走插件引擎
require_once ROOT.'includes/paycompat.php';
require_once ROOT.'includes/lib/PayPlugin.php';
require_once ROOT.'includes/lib/PayChannel.php';
require_once ROOT.'includes/lib/Payment.php';
if(!defined('PAYPLUGIN_ROOT')) define('PAYPLUGIN_ROOT', ROOT.'plugins/');

// 场景：tid=-1 为余额充值，-2 为开通分站，其余为普通下单
$tid   = intval($row['tid']);
$scene = ($tid == -1) ? 2 : 1;

$plugin_channel = \lib\PayPlugin::pickChannel($type, $row['money'], $scene);
if(!$plugin_channel){
	exit('该支付方式（'.$type.'）未配置支付插件通道，请到后台【支付通道配置】添加后重试');
}

// 把通道ID绑定到订单，回调时据此精确定位插件与参数
$DB->exec("UPDATE `pre_pay` SET `type`=:type,channel=:channel WHERE `trade_no`=:trade_no", [':type'=>$type, ':channel'=>$plugin_channel, ':trade_no'=>$orderid]);

echo "<script>window.location.href='./pay.php?act=submit&trade_no={$orderid}';</script>";
exit;
?>
</body>
</html>
