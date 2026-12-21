<?php

define('AI_GUARD', true);
ob_start();
require_once '../../includes/common.php';
require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/AiEngine.php';

function t_fail($msg) {
    if(ob_get_length()) ob_clean();
    header('Content-Type: application/json; charset=utf-8');
    exit(json_encode(array('code' => -1, 'msg' => $msg), JSON_UNESCAPED_UNICODE));
}
if(!ai_check_login()) t_fail('未登录');


if(PHP_SESSION_ACTIVE === session_status()) { @session_write_close(); }
if(!checkRefererHost()) t_fail('请求来源非法', 403);

try {
    $provider = AiRegistry::get($conf);
    $t0 = microtime(true);
    $resp = $provider->chatOnce(array(
        array('role' => 'user', 'content' => 'ping')
    ), array(), 20);
    $ms = round((microtime(true) - $t0) * 1000);
    $txt = isset($resp['choices'][0]['message']['content']) ? substr(trim($resp['choices'][0]['message']['content']), 0, 50) : '(无文本)';
    if(ob_get_length()) ob_clean();
    header('Content-Type: application/json; charset=utf-8');
    exit(json_encode(array(
        'code' => 0,
        'msg' => "连接成功（{$ms}ms），厂商回复：{$txt}\n当前模型：" . ($conf['ai_model'] ?: '默认') . "。可以正常使用了！"
    ), JSON_UNESCAPED_UNICODE));
} catch (Throwable $e) {
    t_fail('连接失败：' . $e->getMessage());
}
