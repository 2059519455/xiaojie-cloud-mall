<?php
// 邮件打开追踪像素（F7）
@header('Content-Type: image/gif');
@header('Cache-Control: no-store, no-cache, must-revalidate');
// 1x1 透明 GIF
echo base64_decode('R0lGODlhAQABAAD/ACwAAAAAAQABAAACADs=');
if (function_exists('fastcgi_finish_request')) @fastcgi_finish_request();

try {
    $root = dirname(__FILE__);
    require_once $root . '/includes/common.php';
    $today = date('Y-m-d');
    // UPSERT 当日统计行的 open_count
    $DB->exec("INSERT INTO pre_mail_stats (stat_date, sent_count, fail_count, open_count) VALUES (:d,0,0,1)
               ON DUPLICATE KEY UPDATE open_count=open_count+1", array(':d' => $today));
} catch (\Throwable $e) {
} catch (\Exception $e) {
}
