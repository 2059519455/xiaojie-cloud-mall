<?php

error_reporting(0);
ini_set('display_errors', 0);


register_shutdown_function(function() {
    $e = error_get_last();
    if($e && in_array($e['type'], array(E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR), true)) {
        while(ob_get_level() > 0) { @ob_end_clean(); }
        http_response_code(200);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array(
            'code' => -1,
            'msg'  => '服务端致命错误：' . $e['message'] . '（' . basename($e['file']) . ':' . $e['line'] . '）'
        ), JSON_UNESCAPED_UNICODE);
    }
});

ob_start();
$__t0 = microtime(true);

define('AI_GUARD', true);
require_once '../../includes/common.php';
require_once __DIR__ . '/bootstrap.php';
ai_ensure_tables();


function hj($data){
    while(ob_get_level() > 0){ @ob_end_clean(); }
    header('Content-Type: application/json; charset=utf-8');
    exit(json_encode($data, JSON_UNESCAPED_UNICODE));
}
function hfail($m){ hj(array('code' => -1, 'msg' => $m)); }

if(!ai_check_login()) hfail('未登录');


if(PHP_SESSION_ACTIVE === session_status()) { @session_write_close(); }


function ai_hist_owner(){
    global $adminuserrow, $conf;
    
    $ck = isset($_COOKIE['ai_hist_owner']) ? trim($_COOKIE['ai_hist_owner']) : '';
    if($ck !== '' && preg_match('/^[A-Za-z0-9_.\-@]{1,64}$/', $ck)) return $ck;

    $u = '';
    if(is_array($adminuserrow)){
        if(isset($adminuserrow['username']) && $adminuserrow['username'] !== '')      $u = $adminuserrow['username'];
        elseif(isset($adminuserrow['user']) && $adminuserrow['user'] !== '')           $u = $adminuserrow['user'];
    }
    if($u === '' && isset($_SESSION['admin_user']) && $_SESSION['admin_user'] !== '') $u = $_SESSION['admin_user'];
    if($u === '' && isset($conf['admin_user'])    && $conf['admin_user']    !== '')   $u = $conf['admin_user'];
    if($u === '') $u = 'admin';
    
    if($u !== '' && !headers_sent()) {
        @setcookie('ai_hist_owner', $u, time() + 31536000, '/', '', false, true);
    }
    return $u;
}
function ai_hist_zid(){
    global $siterow;
    return isset($siterow['zid']) ? intval($siterow['zid']) : 0;
}

$zid   = ai_hist_zid();
$owner = ai_hist_owner();
$act   = isset($_REQUEST['act']) ? $_REQUEST['act'] : 'list';
$kw    = isset($_REQUEST['kw']) ? trim($_REQUEST['kw']) : '';
$sid   = isset($_REQUEST['session_id']) ? preg_replace('/[^a-zA-Z0-9]/', '', $_REQUEST['session_id']) : '';

$providers = array('kimi' => 'Kimi', 'deepseek' => 'DeepSeek', 'doubao' => '豆包');

function ai_hist_resolve_model($raw, $providers, $conf){
    $raw = strtolower(trim((string)$raw));
    if(isset($providers[$raw])) return $raw;           // 已经是厂商键
    if($raw !== ''){
        if(strpos($raw, 'deepseek') === 0) return 'deepseek';
        if(strpos($raw, 'kimi') === 0 || strpos($raw, 'k2') === 0 || strpos($raw, 'moonshot') !== false) return 'kimi';
        if(strpos($raw, 'ep-') === 0 || strpos($raw, 'doubao') !== false || strpos($raw, 'ark') !== false) return 'doubao';
    }
    $cur = isset($conf['ai_provider']) ? strtolower(trim($conf['ai_provider'])) : '';
    if(isset($providers[$cur])) return $cur;            // 兜底用当前真实配置
    return 'deepseek';                                  // 与 AiRegistry / 安装默认值一致
}



switch($act){


case 'list':
    
    $sql  = "SELECT session_id,title,model,msg_count,is_top,updated_at FROM shua_ai_conversations WHERE zid=:z AND admin_user=:a";
    $bind = array(':z' => $zid, ':a' => $owner);
    if($kw !== ''){
        $sql .= " AND title LIKE :kw";
        $bind[':kw'] = '%' . $kw . '%';
    }
    $sql .= " ORDER BY is_top DESC, updated_at DESC LIMIT 100";
    $rows = $DB->getAll($sql, $bind);
    $fallback = false;
    if(empty($rows) && $kw === ''){
        $sql2  = "SELECT session_id,title,model,msg_count,is_top,updated_at FROM shua_ai_conversations WHERE admin_user=:a";
        $bind2 = array(':a' => $owner);
        $sql2 .= " ORDER BY is_top DESC, updated_at DESC LIMIT 100";
        $rows2 = $DB->getAll($sql2, $bind2);
        if(!empty($rows2)){ $rows = $rows2; $fallback = true; }
    }
    $list = array();
    if($rows){
        foreach($rows as $r){
            $m = ai_hist_resolve_model(isset($r['model']) ? $r['model'] : '', $providers, $conf);
            $list[] = array(
                'session_id' => $r['session_id'],
                'title'      => $r['title'] !== '' ? $r['title'] : '新对话',
                'model'      => $m,
                'model_name' => $providers[$m],
                'msg_count'  => intval($r['msg_count']),
                'is_top'     => intval(isset($r['is_top']) ? $r['is_top'] : 0),
                'time'       => substr($r['updated_at'], 5, 11),
            );
        }
    }

    
    $diag = array(
        'owner'    => $owner,
        'zid'      => $zid,
        'total'    => 0,
        'ms'       => intval((microtime(true) - $__t0) * 1000),
        'fallback' => $fallback ? 1 : 0,
    );
    if(empty($list)){
        try{
            $diag['total'] = intval($DB->getColumn("SELECT COUNT(*) FROM shua_ai_conversations"));
            $others = $DB->getAll("SELECT admin_user, COUNT(*) AS c FROM shua_ai_conversations GROUP BY admin_user ORDER BY c DESC LIMIT 5");
            $diag['other_owners'] = array();
            if($others){
                foreach($others as $o){
                    $diag['other_owners'][] = array('owner' => $o['admin_user'], 'count' => intval($o['c']));
                }
            }
        }catch(Exception $e){}
    }
    hj(array('code' => 0, 'list' => $list, 'diag' => $diag));


case 'append':
    $role    = isset($_REQUEST['role']) ? trim($_REQUEST['role']) : '';
    $content = isset($_REQUEST['content']) ? trim($_REQUEST['content']) : '';
    if($sid === '' || $role === '') hfail('参数错误');
    if($role !== 'user' && $role !== 'assistant') hfail('角色非法');

    
    $DB->exec("INSERT INTO shua_ai_hist_msgs (session_id,zid,admin_user,role,content,created_at) VALUES (:s,:z,:a,:r,:c,NOW())",
        array(':s' => $sid, ':z' => $zid, ':a' => $owner, ':r' => $role, ':c' => $content));

    
    $title = isset($_REQUEST['title']) ? mb_substr(trim($_REQUEST['title']), 0, 60, 'utf-8') : '';
    // 兼容两种前端：新前端传厂商键(deepseek)、老前端/悬浮窗可能传具体模型名
    // (deepseek-chat)。统一归一化，传空或非法时以当前配置兜底，绝不写死 kimi。
    $model = ai_hist_resolve_model(isset($_REQUEST['model']) ? $_REQUEST['model'] : '', $providers, $conf);

    $row = $DB->getRow("SELECT title FROM shua_ai_conversations WHERE session_id=:s LIMIT 1", array(':s' => $sid));
    if($row){
        $set = array();
        $b   = array(':s' => $sid);
        if($row['title'] === '' && $title !== ''){ $set[] = "title=:t"; $b[':t'] = $title; }
        // 归一化后 model 恒为合法厂商键：旧会话里错写成 kimi / 具体模型名的记录，
        // 下次在该会话发言时会自动纠正，不用手工刷库
        $set[] = "model=:m"; $b[':m'] = $model;
        $set[] = "msg_count=msg_count+1";
        $set[] = "updated_at=NOW()";
        $DB->exec("UPDATE shua_ai_conversations SET " . implode(',', $set) . " WHERE session_id=:s", $b);
    }else{
        if($title === '') $title = '新对话';
        $DB->exec("INSERT INTO shua_ai_conversations (session_id,zid,admin_user,title,model,msg_count,is_top,created_at,updated_at) VALUES (:s,:z,:a,:t,:m,1,0,NOW(),NOW())",
            array(':s' => $sid, ':z' => $zid, ':a' => $owner, ':t' => $title, ':m' => $model));
    }
    hj(array('code' => 0));


case 'load':
    if($sid === '') hfail('参数错误');
    $msgs = array();
    $emptyReason = null;

    $srow = $DB->getRow("SELECT messages,zid,admin_user FROM shua_ai_session WHERE session_id=:s LIMIT 1", array(':s' => $sid));
    $full          = null;
    $thinkMap      = array();   // md5(最终回复内容)#序号 => 该轮的思考步骤
    $thinkContents = array();   // 思考内容 md5 => 次数（用于把历史里的思考行排除出气泡）
    if($srow && isset($srow['messages']) && $srow['messages'] !== ''){
        $decoded = json_decode($srow['messages'], true);
        if(is_array($decoded)){
            $full = $decoded;
            $pending  = array();
            $finalSeq = array();
            foreach($full as $m){
                if(!is_array($m) || !isset($m['role'])) continue;
                if($m['role'] === 'assistant' && !empty($m['tool_calls'])){
                    $content = (isset($m['content']) && is_string($m['content'])) ? $m['content'] : '';
                    if($content === '') continue;
                    $toolName = '';
                    $tc = $m['tool_calls'];
                    if(is_array($tc) && isset($tc[0]) && is_array($tc[0]) && isset($tc[0]['function']['name'])){
                        $toolName = $tc[0]['function']['name'];
                    }
                    // 复用了前端 attachThink 的 step 结构：name/ok/target/detail
                    $pending[] = array('name' => ($toolName !== '' ? $toolName : '推理'),
                                       'ok' => true, 'target' => '', 'detail' => $content);
                    $k = md5($content);
                    $thinkContents[$k] = isset($thinkContents[$k]) ? $thinkContents[$k] + 1 : 1;
                    continue;
                }
                if($m['role'] === 'assistant' && isset($m['content']) && is_string($m['content']) && $m['content'] !== ''){
                    $k = md5($m['content']);
                    $n = isset($finalSeq[$k]) ? $finalSeq[$k] : 0;
                    $finalSeq[$k] = $n + 1;
                    $thinkMap[$k . '#' . $n] = $pending;   // 挂到紧随其后的最终回复上
                    $pending = array();
                }
            }
        }
    }
    $realZid   = isset($srow['zid']) ? intval($srow['zid']) : $zid;
    $realOwner = (isset($srow['admin_user']) && $srow['admin_user'] !== '') ? $srow['admin_user'] : $owner;

    $rows = $DB->getAll("SELECT id,role,content FROM shua_ai_hist_msgs WHERE session_id=:s ORDER BY id ASC LIMIT 500", array(':s' => $sid));
    $have = array();   // 已展示的 assistant 内容 md5 => 次数
    if($rows){
        foreach($rows as $r){
            $role = $r['role']; $content = $r['content'];
            $k = md5((string)$content);
            if($role === 'assistant' && isset($thinkContents[$k]) && $thinkContents[$k] > 0){
                // 判定为推理文字：不显示为正式气泡。
                // 不再 DELETE —— 保留数据，改由 think 字段在折叠面板里呈现。
                $thinkContents[$k]--;
                continue;
            }
            $msgs[] = array('role' => $role, 'content' => $content);
            if($role === 'assistant') $have[$k] = isset($have[$k]) ? $have[$k] + 1 : 1;
        }
    }else{
        // 全量回灌：只保留 user / 不带 tool_calls 的 assistant，排除 system、tool、推理
        if($full){
            foreach($full as $m){
                if(!is_array($m) || !isset($m['role'], $m['content'])) continue;
                if($m['role'] !== 'user' && $m['role'] !== 'assistant') continue;
                if($m['role'] === 'assistant' && !empty($m['tool_calls'])) continue;
                if(!is_string($m['content']) || $m['content'] === '') continue;
                $k = md5($m['content']);
                $msgs[] = array('role' => $m['role'], 'content' => $m['content']);
                $DB->exec("INSERT INTO shua_ai_hist_msgs (session_id,zid,admin_user,role,content,created_at) VALUES (:s,:z,:a,:r,:c,NOW())",
                    array(':s' => $sid, ':z' => $realZid, ':a' => $realOwner, ':r' => $m['role'], ':c' => $m['content']));
                if($m['role'] === 'assistant') $have[$k] = isset($have[$k]) ? $have[$k] + 1 : 1;
            }
        }
        if(!$msgs) $emptyReason = $srow ? 'expired' : 'missing';
    }

    // 补齐前端漏写的 AI 最终回复（只补不带 tool_calls 的，绝不补推理）
    if($full){
        foreach($full as $m){
            if(!is_array($m) || ($m['role'] ?? '') !== 'assistant' || !empty($m['tool_calls'])) continue;
            if(!isset($m['content']) || !is_string($m['content']) || $m['content'] === '') continue;
            $k = md5($m['content']);
            if(isset($have[$k]) && $have[$k] > 0){ $have[$k]--; continue; }
            $msgs[] = array('role' => 'assistant', 'content' => $m['content']);
            $DB->exec("INSERT INTO shua_ai_hist_msgs (session_id,zid,admin_user,role,content,created_at) VALUES (:s,:z,:a,:r,:c,NOW())",
                array(':s' => $sid, ':z' => $realZid, ':a' => $realOwner, ':r' => 'assistant', ':c' => $m['content']));
        }
    }

    // 给每条最终回复挂上该轮的思考步骤，前端 renderMsgs
    $seq = array();
    foreach($msgs as &$m){
        if(!is_array($m) || ($m['role'] ?? '') !== 'assistant') continue;
        $k = md5((string)$m['content']);
        $n = isset($seq[$k]) ? $seq[$k] : 0;
        $seq[$k] = $n + 1;
        $key = $k . '#' . $n;
        if(isset($thinkMap[$key]) && $thinkMap[$key]) $m['think'] = $thinkMap[$key];
    }
    unset($m);

    hj(array('code' => 0, 'session_id' => $sid, 'messages' => $msgs, 'empty_reason' => $emptyReason));


case 'top':
    $val = isset($_REQUEST['val']) ? intval($_REQUEST['val']) : 1;
    if($sid === '') hfail('参数错误');
    $DB->exec("UPDATE shua_ai_conversations SET is_top=:v WHERE session_id=:s AND zid=:z AND admin_user=:a",
        array(':v' => $val ? 1 : 0, ':s' => $sid, ':z' => $zid, ':a' => $owner));
    hj(array('code' => 0));


case 'relink':
    $conv = 0; $msg = 0;
    try {
        $DB->exec("UPDATE shua_ai_conversations SET admin_user=:a WHERE admin_user<>:a2",
            array(':a' => $owner, ':a2' => $owner));
        $conv = intval($DB->getColumn("SELECT COUNT(*) FROM shua_ai_conversations WHERE admin_user=:a", array(':a' => $owner)));
    } catch(Exception $e) { error_log('ai relink conv: ' . $e->getMessage()); }
    try {
        $DB->exec("UPDATE shua_ai_hist_msgs SET admin_user=:a WHERE admin_user<>:a2",
            array(':a' => $owner, ':a2' => $owner));
        $msg = intval($DB->getColumn("SELECT COUNT(*) FROM shua_ai_hist_msgs WHERE admin_user=:a", array(':a' => $owner)));
    } catch(Exception $e) { error_log('ai relink msg: ' . $e->getMessage()); }
    hj(array('code' => 0, 'conversations' => $conv, 'messages' => $msg));


case 'delete':
    if($sid === '') hfail('参数错误');
    $DB->exec("DELETE FROM shua_ai_conversations WHERE session_id=:s AND zid=:z AND admin_user=:a",
        array(':s' => $sid, ':z' => $zid, ':a' => $owner));
    $DB->exec("DELETE FROM shua_ai_hist_msgs WHERE session_id=:s", array(':s' => $sid));
    hj(array('code' => 0));


case 'clear':
    $rows = $DB->getAll("SELECT session_id FROM shua_ai_conversations WHERE zid=:z AND admin_user=:a",
        array(':z' => $zid, ':a' => $owner));
    if($rows){
        foreach($rows as $r){
            $DB->exec("DELETE FROM shua_ai_hist_msgs WHERE session_id=:s", array(':s' => $r['session_id']));
        }
    }
    $DB->exec("DELETE FROM shua_ai_conversations WHERE zid=:z AND admin_user=:a", array(':z' => $zid, ':a' => $owner));
    hj(array('code' => 0));

default:
    hfail('未知操作');
}
