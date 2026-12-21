<?php

define('AI_GUARD', true);
ob_start();
require_once '../../includes/common.php';
require_once __DIR__ . '/bootstrap.php';
ai_ensure_tables();

function p_fail($msg) {
    if(ob_get_length()) ob_clean();
    header('Content-Type: application/json; charset=utf-8');
    exit(json_encode(array('has' => false, 'msg' => $msg), JSON_UNESCAPED_UNICODE));
}
if(!ai_check_login()) p_fail('未登录');


if(PHP_SESSION_ACTIVE === session_status()) { @session_write_close(); }
if(!checkRefererHost()) p_fail('请求来源非法');

$sessionId = isset($_POST['session_id']) ? preg_replace('/[^a-zA-Z0-9]/', '', $_POST['session_id']) : '';
if($sessionId === '') p_fail('无会话');

$row = $DB->getRow("SELECT pending_plan FROM shua_ai_session WHERE session_id=:s", array(':s' => $sessionId));
if(!$row || empty($row['pending_plan'])) p_fail('无待执行计划');
$planData = json_decode($row['pending_plan'], true);
if(!$planData || ($planData['status'] ?? '') !== 'pending') p_fail('计划已处理');

if(ob_get_length()) ob_clean();
header('Content-Type: application/json; charset=utf-8');
exit(json_encode(array(
    'has' => true,
    'plan' => array('groups' => $planData['groups']),
    'plan_token' => $planData['token']
), JSON_UNESCAPED_UNICODE));
