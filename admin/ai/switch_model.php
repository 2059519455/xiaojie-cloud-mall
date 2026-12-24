<?php

define('AI_GUARD', true);
ob_start();
require_once '../../includes/common.php';
require_once __DIR__ . '/bootstrap.php';

function m_fail($msg) {
    if(ob_get_length()) ob_clean();
    header('Content-Type: application/json; charset=utf-8');
    exit(json_encode(array('code' => -1, 'msg' => $msg), JSON_UNESCAPED_UNICODE));
}
if(!ai_check_login()) m_fail('未登录');


if(PHP_SESSION_ACTIVE === session_status()) { @session_write_close(); }
if(!checkRefererHost()) m_fail('请求来源非法');


$providers = array('deepseek', 'kimi', 'doubao');
$provider = trim($_POST['provider'] ?? '');
$msg = '已切换';
if($provider !== '') {
    if(!in_array($provider, $providers, true)) m_fail('厂商非法');
    $row = $DB->getRow("SELECT k FROM pre_config WHERE k='ai_provider' LIMIT 1");
    if($row) $DB->exec("UPDATE pre_config SET v=:v WHERE k='ai_provider'", array(':v' => $provider));
    else $DB->exec("INSERT INTO pre_config (k, v) VALUES ('ai_provider', :v)", array(':v' => $provider));
    $msg = '已切换厂商：' . $provider;
}




$model = trim($_POST['model'] ?? '');
if(strlen($model) > 100) m_fail('模型名非法');
if($model !== '') {
    require_once __DIR__ . '/providers/registry.php';
    
    $checkProvider = ($provider !== '') ? $provider
        : (isset($conf['ai_provider']) && isset(AiRegistry::$map[$conf['ai_provider']]) ? $conf['ai_provider'] : 'deepseek');
    $cls = isset(AiRegistry::$map[$checkProvider]) ? AiRegistry::$map[$checkProvider] : AiRegistry::$map['deepseek'];
    $probe = new $cls('', '');
    $allow = $probe->modelList();
    $ok = false;
    foreach($allow as $m) { if($m !== '' && $m === $model) { $ok = true; break; } }
    
    if(!$ok && $checkProvider === 'doubao' && preg_match('/^ep-[a-zA-Z0-9\-]+$/', $model)) $ok = true;
    if(!$ok) {
        $tip = ($checkProvider === 'doubao') ? '豆包需填写 ep- 开头的接入点ID' : ('可选：' . implode('、', array_values(array_filter($allow))));
        m_fail('模型名不在当前厂商支持列表内。' . $tip);
    }
}
if($model !== '') {
    $row = $DB->getRow("SELECT k FROM pre_config WHERE k='ai_model' LIMIT 1");
    if($row) $DB->exec("UPDATE pre_config SET v=:v WHERE k='ai_model'", array(':v' => $model));
    else $DB->exec("INSERT INTO pre_config (k, v) VALUES ('ai_model', :v)", array(':v' => $model));
    $msg .= '，模型：' . $model;
}
try { $CACHE->clear('config'); $CACHE->update(); } catch (Throwable $e) {}

if(ob_get_length()) ob_clean();
header('Content-Type: application/json; charset=utf-8');
exit(json_encode(array('code' => 0, 'msg' => $msg), JSON_UNESCAPED_UNICODE));
