<?php
/**
 * 小杰云商城原生联动 · 商城在线更新签名桥
 */
require __DIR__ . '/includes/common.php';
header('Content-Type: application/json; charset=utf-8');
@ini_set('display_errors', '0');
ignore_user_abort(true);

function hubUpOut($code, $msg, $data = null) {
    $res = array('code' => intval($code), 'msg' => (string)$msg);
    if ($data !== null) $res['data'] = $data;
    exit(json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

function hubUpNonceOk($db, $stationId, $nonce, $ts) {
    try {
        $db->exec("CREATE TABLE IF NOT EXISTS `pre_hub_sql_nonce` (
            `nonce` VARCHAR(64) NOT NULL,
            `station_id` VARCHAR(32) NOT NULL DEFAULT '',
            `ts` INT NOT NULL DEFAULT 0,
            PRIMARY KEY (`nonce`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $st = $db->query("INSERT INTO `pre_hub_sql_nonce` (`nonce`,`station_id`,`ts`) VALUES (:n,:sid,:ts)",
            array(':n' => md5('up|' . $stationId . '|' . $nonce), ':sid' => $stationId, ':ts' => intval($ts)));
        return (bool)$st;
    } catch (Throwable $e) {
        return false;
    }
}

function hubUpCliBinary() {
    $cands = array(
        PHP_BINDIR . '/php',
        dirname(PHP_BINARY) . '/php',
        '/www/server/php/' . PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION . '/bin/php',
        '/usr/local/bin/php',
        '/usr/bin/php',
    );
    foreach ($cands as $c) {
        if (is_file($c) && is_executable($c)) return $c;
    }
    return 'php';
}

function hubUpCanSpawn() {
    $dis = array_map('trim', explode(',', (string)ini_get('disable_functions')));
    foreach (array('exec', 'popen', 'proc_open', 'shell_exec') as $fn) {
        if (function_exists($fn) && !in_array($fn, $dis, true)) return $fn;
    }
    return false;
}

function hubUpProgressInfo($taskId) {
    $root = __DIR__;
    $upDir = $root . '/temp/update/';
    $taskId = preg_replace('/[^a-zA-Z0-9_\-]/', '', (string)$taskId);
    $file = $upDir . 'progress_' . $taskId . '.json';
    $p = file_exists($file) ? json_decode(file_get_contents($file), true) : null;
    $lockFile = $upDir . 'update.lock';
    $running = file_exists($lockFile) && (time() - filemtime($lockFile)) < 300;
    if ($p && isset($p['sub']) && empty($p['done'])) {
        $subFile = $upDir . 'progress_' . preg_replace('/[^a-zA-Z0-9_\-]/', '', (string)$p['sub']) . '.json';
        if (file_exists($subFile)) {
            $sp = json_decode(file_get_contents($subFile), true);
            if ($sp) {
                $base = intval(isset($p['base']) ? $p['base'] : 0);
                $span = intval(isset($p['span']) ? $p['span'] : 100);
                $p['percent'] = $base + intval(floor(intval($sp['percent']) * $span / 100));
                $p['msg'] = (isset($p['running_step']) ? $p['running_step'] . '：' : '') . (isset($sp['msg']) ? $sp['msg'] : '');
            }
        }
    }
    $cfg = null;
    try { $cfg = $GLOBALS['DB']->getRow("SELECT `current_ver`,`last_direct_pkg_id` FROM `pre_local_update_config` ORDER BY `id` DESC LIMIT 1"); } catch (Throwable $e) {}
    $latestLog = null;
    try { $latestLog = $GLOBALS['DB']->getRow("SELECT `status`,`msg`,`new_ver`,`addtime` FROM `pre_local_update_log` ORDER BY `id` DESC LIMIT 1"); } catch (Throwable $e) {}
    return array(
        'found' => is_array($p),
        'percent' => $p ? intval($p['percent']) : 0,
        'msg' => $p && isset($p['msg']) ? (string)$p['msg'] : '等待开始...',
        'done' => $p && !empty($p['done']) ? 1 : 0,
        'ok' => $p && isset($p['ok']) ? intval($p['ok']) : 0,
        'running' => $running ? 1 : 0,
        'current_ver' => $cfg && isset($cfg['current_ver']) ? (string)$cfg['current_ver'] : '',
        'last_direct_pkg_id' => $cfg && isset($cfg['last_direct_pkg_id']) ? intval($cfg['last_direct_pkg_id']) : 0,
        'latest_log' => $latestLog,
    );
}

try {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') hubUpOut(-1, '仅接受 POST 请求');
    $rawBody = file_get_contents('php://input');
    $payloadHex = isset($_POST['payload']) ? trim((string)$_POST['payload']) : '';
    $sign = isset($_SERVER['HTTP_X_STATION_SIGN']) ? trim($_SERVER['HTTP_X_STATION_SIGN']) : '';
    if ($sign === '' || !preg_match('/^[a-f0-9]+$/i', $payloadHex) || strlen($payloadHex) % 2 !== 0 || strlen($payloadHex) > 400000)
        hubUpOut(-9, '缺少鉴权参数或载荷格式不合法');
    $decoded = @hex2bin($payloadHex);
    $p = $decoded !== false ? json_decode($decoded, true) : null;
    if (!is_array($p)) hubUpOut(-9, '请求载荷解析失败');

    $op = isset($p['op']) ? trim((string)$p['op']) : '';
    $stationId = isset($p['station_id']) ? trim((string)$p['station_id']) : '';
    $ts = isset($p['ts']) ? trim((string)$p['ts']) : '';
    $nonce = isset($p['nonce']) ? trim((string)$p['nonce']) : '';
    if ($stationId === '' || $ts === '' || $nonce === '') hubUpOut(-9, '缺少鉴权参数');
    if (!ctype_digit($ts) || abs(time() - intval($ts)) > 300) hubUpOut(-9, '请求已过期');
    if (!preg_match('/^[a-f0-9]{16,64}$/', $nonce)) hubUpOut(-9, 'nonce 格式不合法');

    $cfgRow = $DB->getRow("SELECT `v` FROM `pre_config` WHERE `k`=:k LIMIT 1", array(':k' => 'hub_config'));
    $cfg = $cfgRow && !empty($cfgRow['v']) ? json_decode($cfgRow['v'], true) : array();
    if (!is_array($cfg) || empty($cfg['station_id']) || empty($cfg['station_secret'])) hubUpOut(-9, '本站尚未完成站点归属权验证');
    if (!hash_equals((string)$cfg['station_id'], $stationId)) hubUpOut(-9, '站点 ID 不匹配');
    $expect = hash_hmac('sha256', "POST\n/hub_update.php\n" . $ts . "\n" . $nonce . "\n" . md5((string)$rawBody), (string)$cfg['station_secret']);
    if (!hash_equals($expect, strtolower($sign))) hubUpOut(-9, '签名校验失败');
    if (!hubUpNonceOk($DB, $stationId, $nonce, intval($ts))) hubUpOut(-9, '重复请求已被拒绝');

    require_once __DIR__ . '/includes/hub_update_engine.php';

    if ($op === 'ping') {
        $cfgInfo = array();
        try { hubUp_initLocalTables(); $cfgInfo = hubUp_getLocalConfig(); } catch (Throwable $e) {}
        hubUpOut(0, 'ok', array(
            'bridge' => 1, 'bridge_version' => '1.0',
            'current_ver' => isset($cfgInfo['current_ver']) ? $cfgInfo['current_ver'] : '',
            'subscribe_channel' => isset($cfgInfo['subscribe_channel']) ? $cfgInfo['subscribe_channel'] : '',
            'auto_upgrade' => isset($cfgInfo['auto_upgrade']) ? intval($cfgInfo['auto_upgrade']) : 0,
            'backup_keep_num' => isset($cfgInfo['backup_keep_num']) ? intval($cfgInfo['backup_keep_num']) : 3,
            'last_direct_pkg_id' => isset($cfgInfo['last_direct_pkg_id']) ? intval($cfgInfo['last_direct_pkg_id']) : 0,
            'php_version' => PHP_VERSION, 'time' => date('Y-m-d H:i:s'),
        ));
    }

    if ($op === 'save_config') {
        $in = isset($p['fields']) && is_array($p['fields']) ? $p['fields'] : array();
        $clean = array();
        if (isset($in['subscribe_channel'])) {
            $chs = array_filter(array_map('trim', explode(',', (string)$in['subscribe_channel'])));
            $chs = array_values(array_intersect(array('preview', 'beta', 'rc', 'stable'), $chs));
            if (!$chs) $chs = array('stable');
            $clean['subscribe_channel'] = implode(',', $chs);
        }
        if (isset($in['auto_upgrade'])) $clean['auto_upgrade'] = !empty($in['auto_upgrade']) ? 1 : 0;
        if (isset($in['backup_keep_num'])) $clean['backup_keep_num'] = max(1, min(20, intval($in['backup_keep_num'])));
        if (!$clean) hubUpOut(-1, '没有需要保存的配置项');
        hubUp_initLocalTables();
        hubUp_saveLocalConfig($clean);
        $after = hubUp_getLocalConfig();
        hubUpOut(0, '站点更新配置已保存', array(
            'subscribe_channel' => (string)$after['subscribe_channel'],
            'auto_upgrade' => intval($after['auto_upgrade']),
            'backup_keep_num' => intval(isset($after['backup_keep_num']) ? $after['backup_keep_num'] : 3),
        ));
    }

    if ($op === 'progress') {
        $taskId = isset($p['task_id']) ? (string)$p['task_id'] : '';
        hubUpOut(0, 'ok', hubUpProgressInfo($taskId));
    }

    if ($op === 'start') {
        @set_time_limit(0);
        @ini_set('max_execution_time', '0');
        $job = isset($p['job']) && is_array($p['job']) ? $p['job'] : array();
        $taskId = isset($job['task_id']) ? (string)$job['task_id'] : '';
        if (!preg_match('/^[a-zA-Z0-9_\-]{6,64}$/', $taskId)) hubUpOut(-1, '任务 ID 不合法');
        $packages = isset($job['packages']) && is_array($job['packages']) ? $job['packages'] : array();
        if (!$packages || count($packages) > 20) hubUpOut(-1, '更新包列表为空或超出单次上限');

        // 安全校验：包下载地址必须指向官方中心域名且带 MD5 校验值，杜绝任意地址包注入
        $allowHosts = array('auth.xjyvps.cn', 'auth.baiseyun.top');
        foreach ($packages as &$pkg) {
            if (!is_array($pkg)) hubUpOut(-1, '更新包数据格式错误');
            $zipUrl = isset($pkg['zip_path']) ? (string)$pkg['zip_path'] : '';
            $pu = parse_url($zipUrl);
            $host = strtolower(isset($pu['host']) ? $pu['host'] : '');
            if (!in_array($host, $allowHosts, true)) hubUpOut(-1, '更新包下载域名非官方中心地址，已拒绝执行');
            $md5 = isset($pkg['zip_md5']) ? strtolower(trim((string)$pkg['zip_md5'])) : '';
            if (!preg_match('/^[a-f0-9]{32}$/', $md5)) hubUpOut(-1, '更新包缺少有效的 MD5 校验值');
            $pkg['zip_md5'] = $md5;
            if (strpos($zipUrl, 'http') !== 0 && strpos($zipUrl, '//') !== 0) {
                $zipUrl = 'https://auth.xjyvps.cn/' . ltrim(preg_replace('#^(\.\./)+#', '', $zipUrl), '/');
                $pkg['zip_path'] = $zipUrl;
            }
            if (!empty($pkg['sql_path'])) {
                $sqlRaw = (string)$pkg['sql_path'];
                if (strpos($sqlRaw, 'http') !== 0 && strpos($sqlRaw, '//') !== 0) {
                    $sqlRaw = 'https://auth.xjyvps.cn/' . ltrim(preg_replace('#^(\.\./)+#', '', $sqlRaw), '/');
                    $pkg['sql_path'] = $sqlRaw;
                }
                $sp = parse_url($sqlRaw);
                $sh = strtolower(isset($sp['host']) ? $sp['host'] : '');
                if (!in_array($sh, $allowHosts, true)) hubUpOut(-1, 'SQL 升级脚本域名非官方中心地址，已拒绝执行');
            }
        }
        unset($pkg);

        $upDir = __DIR__ . '/temp/update/';
        if (!is_dir($upDir)) @mkdir($upDir, 0755, true);
        if (!is_writable($upDir)) hubUpOut(-1, '站点 temp/update 目录不可写');
        $lockFile = $upDir . 'update.lock';
        if (file_exists($lockFile) && (time() - filemtime($lockFile)) < 300) hubUpOut(-1, '站点正在执行其他升级任务，请稍后再试');

        // 清理超过 1 天的历史任务 job 文件
        foreach (glob($upDir . 'job_*.json') ?: array() as $oldF) {
            if (time() - filemtime($oldF) > 86400) @unlink($oldF);
        }

        $jobFile = $upDir . 'job_' . $taskId . '.json';
        $jobClean = array(
            'task_id' => $taskId,
            'packages' => array_values($packages),
            'is_direct' => !empty($job['is_direct']) ? 1 : 0,
            'domain' => isset($_SERVER['HTTP_HOST']) ? preg_replace('/[^a-zA-Z0-9\.\-:]/', '', (string)$_SERVER['HTTP_HOST']) : '',
        );
        file_put_contents($jobFile, json_encode($jobClean, JSON_UNESCAPED_UNICODE), LOCK_EX);
        @chmod($jobFile, 0600);

        $cliScript = __DIR__ . '/includes/hub_update_cli.php';
        $phpBin = hubUpCliBinary();
        $spawnFn = hubUpCanSpawn();
        $logFile = $upDir . 'cli_' . $taskId . '.log';
        if ($spawnFn) {
            $cmd = 'nohup ' . escapeshellarg($phpBin) . ' ' . escapeshellarg($cliScript) . ' ' . escapeshellarg($jobFile)
                 . ' > ' . escapeshellarg($logFile) . ' 2>&1 & echo $!';
            $pid = '';
            if ($spawnFn === 'exec') { $outArr = array(); @exec($cmd, $outArr, $rc); $pid = trim(implode(' ', $outArr)); }
            elseif ($spawnFn === 'shell_exec') { $pid = trim((string)@shell_exec($cmd)); }
            elseif ($spawnFn === 'popen') { $h = @popen($cmd, 'r'); if ($h) { $pid = trim((string)fread($h, 64)); @pclose($h); } }
            else { $desc = array(1 => array('pipe', 'w')); $proc = @proc_open($cmd, $desc, $pipes); if (is_resource($proc)) { $pid = trim((string)stream_get_contents($pipes[1])); fclose($pipes[1]); @proc_close($proc); } }
            usleep(500000);
            $info = hubUpProgressInfo($taskId);
            if ($info['found'] || $info['running'] || ($info['latest_log'] && $info['latest_log']['status'] == 0)) {
                hubUpOut(0, '升级任务已启动', array_merge($info, array('started' => 1, 'mode' => 'cli', 'pid' => $pid)));
            }
            // CLI 若因扩展限制未启动，下方降级为同步守护执行
        }

        // 无可用进程创建函数时：在本请求内同步执行，中心端采用短超时发起 + 轮询进度，断开不中止
        ignore_user_abort(true);
        $res = hubEngineRunJob($jobClean);
        hubUpOut($res['ok'] ? 0 : -1, $res['msg'], array_merge(hubUpProgressInfo($taskId), array('started' => 1, 'mode' => 'sync')));
    }

    if ($op === 'backups') {
        $backupDir = __DIR__ . '/temp/backup/';
        $backups = array();
        if (is_dir($backupDir)) {
            foreach (glob($backupDir . '*', GLOB_ONLYDIR) ?: array() as $dir) {
                $size = 0;
                $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST);
                foreach ($it as $file) { if (!$file->isDir()) $size += $file->getSize(); }
                $backups[] = array('id' => basename($dir), 'time' => date('Y-m-d H:i:s', filemtime($dir)), 'size_text' => round($size / 1048576, 1) . ' MB');
            }
        }
        usort($backups, function($a, $b){ return strcmp($b['id'], $a['id']); });
        hubUpOut(0, 'ok', array('backups' => array_slice($backups, 0, 10)));
    }

    if ($op === 'rollback') {
        @set_time_limit(0);
        @ini_set('max_execution_time', '0');
        $backupId = isset($p['backup_id']) ? (string)$p['backup_id'] : '';
        if (!preg_match('/^[a-zA-Z0-9_\-]+$/', $backupId)) hubUpOut(-1, '备份编号不合法');
        if (!is_dir(__DIR__ . '/temp/backup/' . $backupId)) hubUpOut(-1, '备份不存在或已被清理');
        $lockFile = __DIR__ . '/temp/update/update.lock';
        if (file_exists($lockFile) && (time() - filemtime($lockFile)) < 300) hubUpOut(-1, '正在升级中，请完成后再执行回滚');
        $ok = hubUp_restoreBackup($backupId);
        hubUp_cleanCache();
        $cfg = hubUp_getLocalConfig();
        hubUpOut($ok ? 0 : -1, $ok ? '已回滚到备份点 ' . $backupId : '回滚执行失败', array('current_ver' => $cfg['current_ver'], 'backup_id' => $backupId));
    }

    hubUpOut(-1, '未知的桥接操作');
} catch (Throwable $e) {
    hubUpOut(-1, '桥接执行异常：' . $e->getMessage());
}
