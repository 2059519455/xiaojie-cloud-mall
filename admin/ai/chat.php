<?php

define('AI_GUARD', true);
@set_time_limit(120);
ob_start();
register_shutdown_function(function() {
    $e = error_get_last();
    if($e && in_array($e['type'], array(E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR), true)) {
        while(ob_get_level() > 0) { ob_end_clean(); }
        http_response_code(200);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array(
            'code' => -1,
            'msg' => '服务端致命错误：' . $e['message'] . '（' . basename($e['file']) . ':' . $e['line'] . '）'
        ), JSON_UNESCAPED_UNICODE);
    }
});

require_once '../../includes/common.php';
require_once __DIR__ . '/bootstrap.php';
ai_ensure_tables();
require_once __DIR__ . '/AiEngine.php';

function ai_fail($msg, $code = -1) {
    if(ob_get_length()) ob_clean();
    header('Content-Type: application/json; charset=utf-8');
    exit(json_encode(array('code' => $code, 'msg' => $msg), JSON_UNESCAPED_UNICODE));
}
function ai_ok($data) {
    if(ob_get_length()) ob_clean();
    header('Content-Type: application/json; charset=utf-8');
    exit(json_encode($data, JSON_UNESCAPED_UNICODE));
}

if(!ai_check_login()) ai_fail('未登录');
if(!checkRefererHost()) ai_fail('请求来源非法', 403);


if(PHP_SESSION_ACTIVE === session_status()) { @session_write_close(); }


$sessionId = isset($_POST['session_id']) ? preg_replace('/[^a-zA-Z0-9]/', '', $_POST['session_id']) : '';
$message = isset($_POST['message']) ? trim($_POST['message']) : '';
if($message === '') ai_fail('消息不能为空');
if(mb_strlen($message) > 2000) ai_fail('消息过长');


if($sessionId === '') {
    $sessionId = date('YmdHis') . AiGuard::makeToken();
    $DB->exec("INSERT INTO shua_ai_session (session_id, zid, admin_user, messages, updated_at) VALUES (:s, :z, :a, '', NOW())",
        array(':s' => $sessionId, ':z' => isset($siterow['zid']) ? $siterow['zid'] : 0, ':a' => isset($adminuserrow['user']) ? $adminuserrow['user'] : 'admin'));
}

try {
    $engine = new AiEngine($sessionId, isset($adminuserrow['user']) ? $adminuserrow['user'] : 'admin');
    $step = isset($_POST['step']) ? intval($_POST['step']) : -1;
    if($step >= 0) {
        
        $result = $engine->runStep($message, $step);
    } else {
        
        $result = $engine->run($message);
    }
    $result['session_id'] = $sessionId;
    ai_ok($result);
} catch (\Throwable $e) {
    ai_fail('对话接口异常：' . $e->getMessage() . '（' . basename($e->getFile()) . ':' . $e->getLine() . '）');
}
