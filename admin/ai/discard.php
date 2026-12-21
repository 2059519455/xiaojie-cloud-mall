<?php
// 销毁（作废）当前会话挂起的执行计划
define('AI_GUARD', true);
@set_time_limit(60);
ob_start();

register_shutdown_function(function() {
    $e = error_get_last();
    if($e && in_array($e['type'], array(E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR), true)) {
        while(ob_get_level() > 0) { @ob_end_clean(); }
        http_response_code(200);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array(
            'code' => -1,
            'msg' => '服务器内部错误：' . $e['message'] . '（' . basename($e['file']) . ':' . $e['line'] . '）'
        ), JSON_UNESCAPED_UNICODE);
    }
});

require_once '../../includes/common.php';
require_once __DIR__ . '/bootstrap.php';
ai_ensure_tables();

require_once __DIR__ . '/Guard.php';

function d_fail($msg) {
    while(ob_get_level() > 0) { @ob_end_clean(); }
    header('Content-Type: application/json; charset=utf-8');
    exit(json_encode(array('code' => -1, 'msg' => $msg), JSON_UNESCAPED_UNICODE));
}
function d_ok($msg) {
    while(ob_get_level() > 0) { @ob_end_clean(); }
    header('Content-Type: application/json; charset=utf-8');
    exit(json_encode(array('code' => 0, 'msg' => $msg), JSON_UNESCAPED_UNICODE));
}

if(!ai_check_login()) d_fail('未登录');

if(PHP_SESSION_ACTIVE === session_status()) { @session_write_close(); }
if(!checkRefererHost()) d_fail('请求来源非法');

$sessionId = isset($_POST['session_id']) ? preg_replace('/[^a-zA-Z0-9]/', '', $_POST['session_id']) : '';
if($sessionId === '') d_fail('无会话');

$row = $DB->getRow("SELECT pending_plan FROM shua_ai_session WHERE session_id=:s", array(':s' => $sessionId));
if(!$row) d_fail('会话不存在');

// 幂等：本来就没有待执行计划也算成功，避免前端重复点击时报错
if(empty($row['pending_plan'])) d_ok('当前没有待执行的计划');

try {
    $DB->exec("UPDATE shua_ai_session SET pending_plan=NULL, updated_at=NOW() WHERE session_id=:s", array(':s' => $sessionId));
} catch(Exception $e) {
    error_log('ai discard error: ' . $e->getMessage());
    d_fail('销毁失败：' . $e->getMessage());
}

// 记一条审计，便于追溯"谁销毁了计划"（失败不影响主流程）
try {
    if(class_exists('AiGuard')) {
        AiGuard::audit($sessionId,
            isset($adminuserrow['username']) ? $adminuserrow['username'] : 'admin',
            '（管理员手动销毁）', 'discard_plan', $sessionId, 'success', '计划任务已销毁');
    }
} catch(Exception $e) {
    error_log('ai discard audit error: ' . $e->getMessage());
}

d_ok('计划任务已销毁');
