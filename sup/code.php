<?php
// 会话存储与全站 common.php 保持一致：独立目录 other/session_data，
// 避免图形验证码 vc_code 写到默认 /tmp 而业务页(经 common.php)读不到，导致验证码一直错误。
$__sh = strtolower((string)@ini_get('session.save_handler'));
if(in_array($__sh, array('redis', 'rediscluster', 'memcache', 'memcached'), true)) {
    $__sp = (string)@ini_get('session.save_path'); $__host = '127.0.0.1'; $__port = 6379;
    if(preg_match('/(\d{1,3}(?:\.\d{1,3}){3})[^\d]*(\d{2,5})/', $__sp, $__m)) { $__host = $__m[1]; $__port = (int)$__m[2]; }
    elseif(preg_match('/^\s*(\d{2,5})\s*$/', $__sp, $__m)) { $__port = (int)$__m[1]; }
    $__fp = @fsockopen($__host, $__port, $__e1, $__e2, 0.2);
    if($__fp) { fclose($__fp); } else { @ini_set('session.save_handler', 'files'); }
}
if(strtolower((string)@ini_get('session.save_handler')) === 'files') {
    $__sessdir = dirname(__DIR__) . '/other/session_data';
    if(!is_dir($__sessdir)) @mkdir($__sessdir, 0700, true);
    if(is_dir($__sessdir) && is_writable($__sessdir)) @session_save_path($__sessdir);
}
session_start();
define('ROOT_PATH', dirname(__FILE__));
require '../includes/ValidateCode.class.php';
$_vc = new ValidateCode();
$_vc->doimg();
$_SESSION['vc_code'] = $_vc->getCode();
