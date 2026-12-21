<?php
// 站点根支付入口（转发到 other/pay.php）
// 需配置 rewrite：/pay/{act}/{订单号}/ → /pay.php?act=...&trade_no=...

// 兼容 PATH_INFO：/pay.php/notify/20240101000000/
if (empty($_GET['act'])) {
    $path = '';
    if (isset($_SERVER['PATH_INFO'])) $path = $_SERVER['PATH_INFO'];
    elseif (isset($_SERVER['ORIG_PATH_INFO'])) $path = $_SERVER['ORIG_PATH_INFO'];
    if (!$path && isset($_SERVER['REQUEST_URI'])) {
        $p = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        $pos = strpos($p, 'pay.php');
        if ($pos !== false) $path = substr($p, $pos + strlen('pay.php'));
    }
    $arr = array_values(array_filter(explode('/', $path), 'strlen'));
    if (isset($arr[0])) $_GET['act'] = $arr[0];
    if (isset($arr[1])) $_GET['trade_no'] = $arr[1];
}

require __DIR__ . '/other/pay.php';
