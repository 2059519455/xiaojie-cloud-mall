<?php

define('AI_GUARD', true);
ob_start();
require_once '../../includes/common.php';
require_once __DIR__ . '/bootstrap.php';
ai_ensure_tables();

function r_fail($msg) {
    if(ob_get_length()) ob_clean();
    header('Content-Type: application/json; charset=utf-8');
    exit(json_encode(array('code' => -1, 'msg' => $msg), JSON_UNESCAPED_UNICODE));
}
if(!ai_check_login()) r_fail('未登录');


if(PHP_SESSION_ACTIVE === session_status()) { @session_write_close(); }
if(!checkRefererHost()) r_fail('请求来源非法');

$sessionId = isset($_POST['session_id']) ? preg_replace('/[^a-zA-Z0-9]/', '', $_POST['session_id']) : '';
if(ob_get_length()) ob_clean();
header('Content-Type: application/json; charset=utf-8');
exit(json_encode(array('code' => 0, 'msg' => 'ok'), JSON_UNESCAPED_UNICODE));
