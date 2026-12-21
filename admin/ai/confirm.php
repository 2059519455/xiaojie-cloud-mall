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
        echo json_encode(array('code' => -1, 'msg' => '服务器内部错误，请重试'), JSON_UNESCAPED_UNICODE);
    }
});

require_once '../../includes/common.php';
require_once __DIR__ . '/bootstrap.php';
ai_ensure_tables();
require_once __DIR__ . '/AiEngine.php';
require_once __DIR__ . '/tools/DbTool.php';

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

try {

if(!ai_check_login()) ai_fail('未登录');


if(PHP_SESSION_ACTIVE === session_status()) { @session_write_close(); }
if(!checkRefererHost()) ai_fail('请求来源非法', 403);

$token = isset($_POST['plan_token']) ? preg_replace('/[^a-zA-Z0-9]/', '', $_POST['plan_token']) : '';
$selected = isset($_POST['selected']) ? json_decode($_POST['selected'], true) : array();
$edited = isset($_POST['edited']) ? json_decode($_POST['edited'], true) : array();
if(!is_array($edited)) $edited = array();
if($token === '' || !is_array($selected) || empty($selected)) ai_fail('参数错误');


$sessionIdPost = isset($_POST['session_id']) ? preg_replace('/[^a-zA-Z0-9]/', '', $_POST['session_id']) : '';
$row = null;
if($sessionIdPost !== '') {
    $row = $DB->getRow("SELECT * FROM shua_ai_session WHERE session_id=:s", array(':s' => $sessionIdPost));
}
if(!$row) {
    $row = $DB->getRow("SELECT * FROM shua_ai_session WHERE pending_plan LIKE :tk LIMIT 1", array(':tk' => '%"token":"' . $token . '"%'));
}
if(!$row) ai_fail('计划不存在或已过期');
$planData = json_decode($row['pending_plan'], true);
if(!$planData || ($planData['token'] ?? '') !== $token) ai_fail('计划令牌无效，请刷新对话后重试');
if(($planData['status'] ?? '') !== 'pending') ai_fail('该计划已被处理，请勿重复提交');

$sessionId = $row['session_id'];
$adminUser = isset($adminuserrow['user']) ? $adminuserrow['user'] : 'admin';

$groups = $planData['groups'];
if(!is_array($groups)) $groups = array();


// 已移除单次执行条目数上限与限流检查，按用户要求不再限制
$execLog = array();


foreach($groups as &$g) {
    $hasItems = !empty($g['items']) && is_array($g['items']);
    if(isset($edited[$g['group_id']]) && is_string($edited[$g['group_id']]) && trim($edited[$g['group_id']]) !== '') {
        $g['sql'] = trim($edited[$g['group_id']]);
        if(strlen($g['sql']) > 3000) ai_fail('编辑后的SQL过长');
        
        
        if($hasItems && strpos($g['sql'], '{{id}}') === false) {
            ai_fail('计划[' . ($g['title'] ?? $g['group_id']) . ']是批量计划，编辑后的SQL必须保留 {{id}} 占位符，否则 N 个条目会重复执行同一条语句');
        }
    }
    if(!AiGuard::isWriteSql($g['sql'])) {
        ai_fail('计划[' . ($g['title'] ?? $g['group_id']) . ']的SQL未通过安全校验，已阻止执行');
    }
    if($hasItems && strpos($g['sql'], '{{id}}') === false) {
        ai_fail('计划[' . ($g['title'] ?? $g['group_id']) . ']缺少 {{id}} 占位符，已阻止执行');
    }
}
unset($g);


$jobs = array();   
$jobMeta = array(); 
foreach($selected as $sel) {
    $gid = $sel['group_id'] ?? '';
    $itemIds = isset($sel['item_ids']) && is_array($sel['item_ids']) ? array_map('intval', $sel['item_ids']) : array();
    $group = null;
    foreach($groups as $g) { if($g['group_id'] === $gid) { $group = $g; break; } }
    if(!$group) { $execLog[] = "计划[$gid]不存在，已跳过"; continue; }

    $title = $group['title'];
    if(!empty($group['items'])) {
        foreach($group['items'] as $it) {
            if(!empty($itemIds) && !in_array($it['id'], $itemIds)) continue;
            $sql = $group['sql'];
            if(strpos($sql, '{{id}}') !== false) {
                $sql = str_replace('{{id}}', intval($it['id']), $sql);
            }
            $jobs[] = array('sql' => $sql, 'tag' => $title . ' [' . ($it['label'] ?? $it['id']) . ']');
            $jobMeta[] = array('gid' => $gid, 'id' => $it['id'], 'title' => $title, 'label' => $it['label'] ?? '');
        }
    } else {
        $jobs[] = array('sql' => $group['sql'], 'tag' => $title);
        $jobMeta[] = array('gid' => $gid, 'id' => null, 'title' => $title, 'label' => '');
    }
}
if(empty($jobs)) ai_fail('没有可执行的计划条目');


$tx = DbTool::executeAll($jobs);
$okCnt = 0; $failCnt = 0;


$execHeadWritten = false;
foreach($tx['results'] as $i => $res) {
    $meta = $jobMeta[$i];
    $said = '';
    if(!$execHeadWritten) { $said = $planData['user_msg']; $execHeadWritten = true; }
    if($res['ok']) {
        $okCnt++;
        AiGuard::audit($sessionId, $adminUser, $said, 'execute', $jobs[$i]['sql'], 'success', $meta['label']);
    } else {
        $failCnt++;
        AiGuard::audit($sessionId, $adminUser, $said, 'execute', $jobs[$i]['sql'], 'fail', mb_substr($res['msg'], 0, 500));
    }
}
if($tx['ok']) {
    $execLog[] = "已执行 {$okCnt} 条" . ($failCnt ? "，{$failCnt} 条失败" : "") . "（同事务提交）";
} else {
    $execLog[] = "执行被终止，已整体回滚（{$okCnt} 条成功的也已撤销）：" . $tx['msg'];
}


$touchedConfig = false;
foreach($jobs as $job) { if(stripos($job['sql'], 'pre_config') !== false) { $touchedConfig = true; break; } }
if($touchedConfig && $tx['ok']) {
    try {
        $CACHE->clear('config');
        $CACHE->update();
    } catch(Throwable $e) {
        error_log('ai confirm cache refresh failed: ' . $e->getMessage());
    }
}


$planData['status'] = 'done';
$DB->exec("UPDATE shua_ai_session SET pending_plan=:p, updated_at=NOW() WHERE session_id=:s",
    array(':p' => json_encode($planData, JSON_UNESCAPED_UNICODE), ':s' => $sessionId));


$localSummary = "计划执行完毕：" . ($tx['ok'] ? "成功 {$okCnt} 条" : "已整体回滚") . "。\n" . implode("\n", $execLog);


$aiSummary = '';
try {
    $engine = new AiEngine($sessionId, $adminUser);
    $txt = $engine->summarize("管理员已确认执行计划，执行结果如下：\n- " . implode("\n- ", $execLog) . "\n请简要汇报执行结果。");
    if($txt !== '' && stripos($txt, '未返回内容') === false) $aiSummary = $txt;
} catch(Exception $e) {
    $aiSummary = '';
}

ai_ok(array('code' => 0, 'results' => $execLog, 'summary' => $localSummary, 'ai_summary' => $aiSummary, 'rolled_back' => $tx['ok'] ? 0 : 1));

} catch (\Throwable $e) {
    ai_fail('执行接口内部错误：' . $e->getMessage());
}
