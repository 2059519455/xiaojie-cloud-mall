<?php

define('AI_GUARD', true);
ob_start();
require_once '../../includes/common.php';
require_once __DIR__ . '/bootstrap.php';

function ai_fail($msg, $code = -1) {
    if(ob_get_length()) ob_clean();
    header('Content-Type: application/json; charset=utf-8');
    exit(json_encode(array('code' => $code, 'msg' => $msg), JSON_UNESCAPED_UNICODE));
}

if(!ai_check_login()) ai_fail('未登录');


if(PHP_SESSION_ACTIVE === session_status()) { @session_write_close(); }
if(!checkRefererHost()) ai_fail('请求来源非法，请从后台页面操作', 403);

function ai_set_conf($k, $v) {
    global $DB;
    $row = $DB->getRow("SELECT k FROM pre_config WHERE k=:k LIMIT 1", array(':k' => $k));
    if($row) {
        $DB->exec("UPDATE pre_config SET v=:v WHERE k=:k", array(':v' => $v, ':k' => $k));
    } else {
        $DB->exec("INSERT INTO pre_config (k, v) VALUES (:k, :v)", array(':k' => $k, ':v' => $v));
    }
}

$providers = array('deepseek', 'kimi', 'doubao');
$provider = trim($_POST['ai_provider'] ?? 'deepseek');
if(!in_array($provider, $providers, true)) $provider = 'deepseek';

ai_set_conf('ai_provider', $provider);
ai_set_conf('ai_apikey_deepseek', trim($_POST['ai_apikey_deepseek'] ?? ''));
ai_set_conf('ai_apikey_kimi', trim($_POST['ai_apikey_kimi'] ?? ''));
ai_set_conf('ai_apikey_doubao', trim($_POST['ai_apikey_doubao'] ?? ''));
ai_set_conf('ai_model', trim($_POST['ai_model'] ?? ''));


$floatOn = isset($_POST['ai_float_enabled']) ? (intval($_POST['ai_float_enabled']) ? '1' : '0') : null;
if($floatOn !== null) ai_set_conf('ai_float_enabled', $floatOn);

$baseurl = trim($_POST['ai_baseurl'] ?? '');
if($baseurl !== '' && !preg_match('#^https?://#i', $baseurl)) $baseurl = 'https://' . $baseurl;
ai_set_conf('ai_baseurl_' . $provider, $baseurl);


try {
    $CACHE->clear('config');
    $CACHE->update();
} catch(Exception $e) {
    ai_fail('配置已写入但缓存刷新失败：' . $e->getMessage());
}

if(ob_get_length()) ob_clean();
header('Content-Type: application/json; charset=utf-8');
$showKey = trim($_POST['ai_apikey_' . $provider] ?? '');
exit(json_encode(array(
    'code' => 0,
    'msg' => '保存成功（厂商：' . $provider . '，Key尾号：' . ($showKey ? '...' . substr($showKey, -4) : '(空)') . '）'
), JSON_UNESCAPED_UNICODE));
