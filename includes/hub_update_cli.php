<?php
// 小杰云商城原生联动 · 后台 CLI 升级执行器
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('CLI only'); }
@ini_set('memory_limit', '512M');
@set_time_limit(0);
@ini_set('max_execution_time', '0');
ignore_user_abort(true);

$root = dirname(__DIR__);
$jobFile = isset($argv[1]) ? (string)$argv[1] : '';
if ($jobFile === '' || !preg_match('/^job_[a-zA-Z0-9_\-]+\.json$/', basename($jobFile))) exit("invalid job file\n");
$upDir = realpath($root . '/temp/update');
$real = realpath($jobFile);
if (!$upDir || !$real || strpos($real, $upDir . DIRECTORY_SEPARATOR) !== 0) exit("job path not allowed\n");

$job = json_decode(file_get_contents($real), true);
if (!is_array($job) || empty($job['task_id'])) exit("job decode failed\n");
$domain = isset($job['domain']) ? (string)$job['domain'] : 'localhost';
$_SERVER['HTTP_HOST'] = $domain;
$_SERVER['REQUEST_METHOD'] = 'CLI';
if (empty($_SERVER['SERVER_ADDR'])) $_SERVER['SERVER_ADDR'] = gethostbynamel('localhost')[0] ?? '127.0.0.1';

require $root . '/includes/common.php';
require_once $root . '/includes/hub_update_engine.php';

$res = hubEngineRunJob($job);
@file_put_contents($root . '/temp/update/job_' . preg_replace('/[^a-zA-Z0-9_\-]/', '', (string)$job['task_id']) . '.result.json', json_encode(array_merge($res, array('finish_time' => date('Y-m-d H:i:s')))), LOCK_EX);
echo json_encode($res, JSON_UNESCAPED_UNICODE) . "\n";
