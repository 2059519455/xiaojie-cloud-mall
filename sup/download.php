<?php
// 卡密导出（内容域薄控制器）
// 全部走 sup\Goods，带 sid 归属校验；num/limit 强制整型，杜绝注入。
require __DIR__ . '/bootstrap.php';

use sup\Auth;
use sup\Goods;

if (!Auth::isLogin()) exit("<script language='javascript'>window.location.href='./login.php';</script>");
if (!Auth::bondOk()) exit('<script>alert("您当前未缴纳保证金，正在为您跳转...");window.location.href="./bond.php";</script>');
$sid = Auth::sid();

$params = array();
if (isset($_GET['tid'])) $params['tid'] = intval($_GET['tid']);
elseif (isset($_GET['orderid'])) $params['orderid'] = intval($_GET['orderid']);
elseif (isset($_GET['kid'])) $params['kid'] = intval($_GET['kid']);
if (isset($_GET['use']) && $_GET['use'] == 1) $params['use'] = '1';
elseif (isset($_GET['use']) && $_GET['use'] == 0) $params['use'] = '0';

$num = isset($_GET['num']) ? max(1, intval($_GET['num'])) : 0;
$rows = Goods::exportKms($sid, $params, $num);

$data = '';
$kids = array();
foreach ($rows as $res) {
    $data .= ($res['pw'] ? $res['km'] . ' ' . $res['pw'] : $res['km']) . "\r\n";
    $kids[] = $res['kid'];
}
if (!empty($_GET['isuse']) && $_GET['isuse'] == 1 && (isset($_GET['use']) && $_GET['use'] == 0)) {
    Goods::markKmsUsed($sid, $kids);
}

$tid = isset($_GET['tid']) ? intval($_GET['tid']) : 0;
$file_name = 'output_' . $tid . '_' . $date . '__' . time() . '.txt';
$file_size = strlen($data);
header("Content-Description: File Transfer");
header("Content-Type:application/force-download");
header("Content-Length: {$file_size}");
header("Content-Disposition:attachment; filename={$file_name}");
echo $data;
