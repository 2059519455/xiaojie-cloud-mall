<?php
// 站长联动：每日营业额自动上报（供宝塔/系统计划任务调用，建议每天 23:55 执行一次）
// 命令示例：php /www/wwwroot/你的站点/cron_hub.php
require __DIR__ . '/includes/common.php';
require __DIR__ . '/admin/includes/HubClient.php';

if (!function_exists('curl_init')) exit("HubCron: cURL 未启用\n");
$lock = ROOT . 'cache/hub_cron.lock';
$fp = @fopen($lock, 'c');
if (!$fp) exit("HubCron: 无法写入锁文件\n");
if (!@flock($fp, LOCK_EX | LOCK_NB)) { fclose($fp); exit("HubCron: 已有任务在执行\n"); }

$hub = new HubClient($DB);
if (!$hub->bound()) { @flock($fp, LOCK_UN); fclose($fp); exit("HubCron: 站点尚未完成归属权验证\n"); }
$res = $hub->collectAndReport(date('Y-m-d'));
echo "HubCron: " . (isset($res['msg']) ? $res['msg'] : json_encode($res, JSON_UNESCAPED_UNICODE)) . "\n";
@flock($fp, LOCK_UN);
fclose($fp);
