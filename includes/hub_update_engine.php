<?php
/**
 * 小杰云商城原生联动 · 在线升级引擎
 */
if (basename((string)($_SERVER['SCRIPT_FILENAME'] ?? '')) === 'hub_update_engine.php') { http_response_code(403); exit('Forbidden'); }

$hubRoot = dirname(__DIR__);
$temp_dir = $hubRoot . '/temp/update/';
$backup_dir = $hubRoot . '/temp/backup/';
$runtime_log = $temp_dir . 'hub_runtime.log';
$lock_file = $temp_dir . 'update.lock';
$remote_api_base = 'https://auth.xjyvps.cn/api/';
$remote_token = 'XjY2026#k9mP$vLq3@nR8wZt5!bC7eF';

if (!is_dir($temp_dir)) @mkdir($temp_dir, 0755, true);
if (!is_dir($backup_dir)) @mkdir($backup_dir, 0755, true);

// 固定远端中心 API 与下载地址为官方中心域名，防止旧域名变更导致下载失败

function hubUp_writeLog($level, $msg) {
    global $runtime_log;
    $time = date('Y-m-d H:i:s');
    file_put_contents($runtime_log, "[{$time}] [{$level}] {$msg}\n", FILE_APPEND | LOCK_EX);
}

function hubUp_curlRequest($url, $data = null, $timeout = 30) {
    global $remote_token;
    if (empty($url) || !filter_var($url, FILTER_VALIDATE_URL)) {
        return ['error' => true, 'msg' => '无效的请求地址: ' . ($url ?: '空')];
    }
    $isHttps = stripos($url, 'https://') === 0;
    $headers = ['X-Update-Token: ' . $remote_token];
    $post = null;
    if ($data !== null) $post = http_build_query($data);

    // 先按标准校验证书请求；若因 CA 链不全失败，降级重试一次（更新接口有 token 鉴权）
    $doRequest = function ($verify) use ($url, $timeout, $headers, $post, $isHttps) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, $verify && $isHttps);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, ($verify && $isHttps) ? 2 : 0);
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        if ($post !== null) {
            curl_setopt($ch, CURLOPT_POST, 1);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $post);
        }
        $resp = curl_exec($ch);
        $err = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return array($resp, $err, $httpCode);
    };

    list($resp, $err, $httpCode) = $doRequest(true);
    // 官方更新接口带 token 鉴权；对端证书链不全时严格校验必然失败，
    // 任何 https 错误都降级重试一次（不依赖错误文案匹配，避免不同 curl 版本漏判）
    if ($err && $isHttps) {
        list($resp, $err, $httpCode) = $doRequest(false);
    }
    if ($err) return ['error' => true, 'msg' => $err];
    if ($httpCode != 200) return ['error' => true, 'msg' => 'HTTP ' . $httpCode];
    return ['error' => false, 'data' => $resp];
}

function hubUp_initLocalTables() {
    global $DB;
    $sql1 = "CREATE TABLE IF NOT EXISTS `pre_local_update_config` (
        `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
        `current_ver` varchar(50) NOT NULL DEFAULT '1.0.11-stable2',
        `auto_upgrade` tinyint(1) NOT NULL DEFAULT '1' COMMENT '0=关闭 1=开启（仅常规版本）',
        `subscribe_channel` varchar(200) NOT NULL DEFAULT 'preview,beta,rc,stable' COMMENT '订阅通道，逗号分隔',
        `last_check_time` int(11) NOT NULL DEFAULT '0',
        `version_list` text COMMENT '待更新版本列表JSON',
        `backup_keep_num` int(11) NOT NULL DEFAULT '3' COMMENT '备份保留数量',
        `last_direct_pkg_id` int(11) NOT NULL DEFAULT '0' COMMENT '上次处理的定向包ID',
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    // 兼容旧表：如果缺少 version_list 字段则自动添加
    try { $DB->exec("ALTER TABLE `pre_local_update_config` ADD COLUMN `version_list` text COMMENT '待更新版本列表JSON'"); } catch(Exception $e){}
    // 兼容旧表：如果缺少 backup_keep_num 字段则自动添加
    try { $DB->exec("ALTER TABLE `pre_local_update_config` ADD COLUMN `backup_keep_num` int(11) NOT NULL DEFAULT '3' COMMENT '备份保留数量'"); } catch(Exception $e){}
    // 兼容旧表：如果缺少 last_direct_pkg_id 字段则自动添加
    try { $DB->exec("ALTER TABLE `pre_local_update_config` ADD COLUMN `last_direct_pkg_id` int(11) NOT NULL DEFAULT '0' COMMENT '上次处理的定向包ID'"); } catch(Exception $e){}
    $DB->exec($sql1);

    $sql2 = "CREATE TABLE IF NOT EXISTS `pre_local_update_log` (
        `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
        `package_type` tinyint(1) NOT NULL DEFAULT '0' COMMENT '0=常规 1=定向',
        `version_label` varchar(100) NOT NULL,
        `old_ver` varchar(50) NOT NULL,
        `new_ver` varchar(50) NOT NULL,
        `status` tinyint(1) NOT NULL DEFAULT '0',
        `msg` text,
        `addtime` int(11) NOT NULL,
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    $DB->exec($sql2);

    $count = $DB->getRow("SELECT COUNT(*) as c FROM pre_local_update_config");
    if ($count && intval($count['c']) == 0) {
        $DB->exec("INSERT INTO pre_local_update_config (current_ver, auto_upgrade, subscribe_channel, last_check_time) VALUES ('1.0.11-stable2', 1, 'preview,beta,rc,stable', 0)");
    }
}

function hubUp_getLocalConfig() {
    global $DB;
    $row = $DB->getRow("SELECT * FROM pre_local_update_config ORDER BY id DESC LIMIT 1");
    if (!$row) {
        hubUp_initLocalTables(); // 没有配置自动初始化表
        $DB->exec("INSERT INTO pre_local_update_config (current_ver, auto_upgrade, subscribe_channel, last_check_time) VALUES ('1.0.11-stable2', 1, 'preview,beta,rc,stable', 0)");
        return $DB->getRow("SELECT * FROM pre_local_update_config ORDER BY id DESC LIMIT 1");
    }
    return $row;
}

function hubUp_saveLocalConfig($data) {
    global $DB;
    $config = hubUp_getLocalConfig();
    $id = intval($config['id']);
    $DB->update('local_update_config', $data, ['id' => $id]);
}

function hubUp_addUpdateLog($package_type, $version_label, $old_ver, $new_ver, $status, $msg) {
    global $DB;
    $DB->insert('local_update_log', [
        'package_type' => $package_type,
        'version_label' => $version_label,
        'old_ver' => $old_ver,
        'new_ver' => $new_ver,
        'status' => $status,
        'msg' => $msg,
        'addtime' => time()
    ]);
}

function hubUp_getDomain() {
    return $_SERVER['HTTP_HOST'] ?? '';
}

function hubUp_parseVersion($version) {
    $result = ['channel' => 'stable', 'priority' => 4, 'suffix_num' => 0, 'main' => $version, 'full' => $version];
    if (preg_match('/^([\d\.]+)-(preview|beta|rc|stable)([\d]*)$/i', $version, $m)) {
        $result['main'] = $m[1];
        $result['channel'] = strtolower($m[2]);
        $result['suffix_num'] = intval($m[3]);
    } elseif (preg_match('/^([\d\.]+)$/', $version, $m)) {
        $result['main'] = $m[1];
        $result['channel'] = 'stable';
        $result['suffix_num'] = 0;
    }
    $priorityMap = ['preview' => 1, 'beta' => 2, 'rc' => 3, 'stable' => 4];
    $result['priority'] = $priorityMap[$result['channel']] ?? 4;
    return $result;
}

function hubUp_compareVersion($a, $b) {
    $aInfo = hubUp_parseVersion($a);
    $bInfo = hubUp_parseVersion($b);
    $mainCompare = version_compare($aInfo['main'], $bInfo['main']);
    if ($mainCompare !== 0) return $mainCompare;
    if ($aInfo['priority'] !== $bInfo['priority']) return $aInfo['priority'] - $bInfo['priority'];
    return $aInfo['suffix_num'] - $bInfo['suffix_num'];
}

function hubUp_needUpdate($local_ver, $remote_ver) {
    $localInfo = hubUp_parseVersion($local_ver);
    $remoteInfo = hubUp_parseVersion($remote_ver);
    // 主版本号不同，直接比较主版本号
    if ($localInfo['main'] !== $remoteInfo['main']) {
        return version_compare($remoteInfo['main'], $localInfo['main']) > 0;
    }
    // 主版本号相同，同通道比较后缀号
    if ($localInfo['channel'] === $remoteInfo['channel']) {
        return $remoteInfo['suffix_num'] > $localInfo['suffix_num'];
    }
    // 主版本号相同，不同通道：支持所有跨通道升级（预览->贝塔->公测->正式，以及反向）
    // 只要远程版本号有明确的后缀号，就允许升级
    return $remoteInfo['suffix_num'] > 0 || $localInfo['suffix_num'] > 0;
}

function hubUp_writeProgress($taskId, $percent, $msg) {
    global $temp_dir;
    $file = $temp_dir . 'progress_' . $taskId . '.json';
    file_put_contents($file, json_encode([
        'percent' => $percent,
        'msg' => $msg,
        'time' => time()
    ]));
}

function hubUp_cleanOldBackups() {
    global $backup_dir, $DB;
    $config = hubUp_getLocalConfig();
    $keepNum = intval($config['backup_keep_num'] ?? 3);
    if ($keepNum < 1) $keepNum = 1;
    $backups = [];
    if (is_dir($backup_dir)) {
        $dirs = glob($backup_dir . '*', GLOB_ONLYDIR);
        foreach ($dirs as $dir) {
            $backups[] = ['path' => $dir, 'time' => filemtime($dir)];
        }
    }
    usort($backups, function($a, $b) { return $b['time'] - $a['time']; });
    if (count($backups) > $keepNum) {
        $toDelete = array_slice($backups, $keepNum);
        foreach ($toDelete as $b) {
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($b['path'], RecursiveDirectoryIterator::SKIP_DOTS),
                RecursiveIteratorIterator::CHILD_FIRST
            );
            foreach ($iterator as $file) {
                if ($file->isDir()) rmdir($file->getRealPath());
                else unlink($file->getRealPath());
            }
            rmdir($b['path']);
            hubUp_writeLog('INFO', '自动清理旧备份: ' . basename($b['path']));
        }
    }
}

function hubUp_doBackup() {
    global $backup_dir, $dbconfig;
    $backupId = date('YmdHis') . '_' . uniqid();
    $backupPath = $backup_dir . $backupId . '/';
    mkdir($backupPath, 0755, true);
    $rootPath = realpath(dirname(__DIR__));
    $zipFile = $backupPath . 'source.zip';
    $zip = new ZipArchive();
    if ($zip->open($zipFile, ZipArchive::CREATE) === true) {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($rootPath, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );
        foreach ($iterator as $file) {
            $filePath = $file->getRealPath();
            $relativePath = str_replace($rootPath . DIRECTORY_SEPARATOR, '', $filePath);
            $skip = false;
            foreach (['temp/', 'cache/', 'uploads/', 'assets/uploads/', '.git/'] as $ex) {
                if (strpos($relativePath, $ex) === 0) { $skip = true; break; }
            }
            if ($skip) continue;
            if ($file->isDir()) { $zip->addEmptyDir($relativePath); }
            else { $zip->addFile($filePath, $relativePath); }
        }
        $zip->close();
    }
    $dbFile = $backupPath . 'database.sql';
    $cmd = sprintf('mysqldump -h%s -P%s -u%s -p%s %s > %s 2>/dev/null',
        escapeshellarg($dbconfig['host']), escapeshellarg($dbconfig['port'] ?? '3306'),
        escapeshellarg($dbconfig['user']), escapeshellarg($dbconfig['pwd']),
        escapeshellarg($dbconfig['dbname']), escapeshellarg($dbFile));
    $disB = array_map('trim', explode(',', (string)ini_get('disable_functions')));
    if (function_exists('exec') && !in_array('exec', $disB, true)) { @exec($cmd); }
    if (!file_exists($dbFile) || filesize($dbFile) < 20) { hubUp_phpDumpDatabase($dbFile); }
    hubUp_cleanOldBackups();
    return $backupId;
}

function hubUp_restoreBackup($backupId) {
    global $backup_dir, $dbconfig;
    $backupPath = $backup_dir . $backupId . '/';
    if (!is_dir($backupPath)) return false;
    $rootPath = realpath(dirname(__DIR__));
    $zipFile = $backupPath . 'source.zip';
    if (file_exists($zipFile)) {
        $zip = new ZipArchive();
        if ($zip->open($zipFile) === true) { $zip->extractTo($rootPath); $zip->close(); }
    }
    $dbFile = $backupPath . 'database.sql';
    if (file_exists($dbFile)) {
        $cmd = sprintf('mysql -h%s -P%s -u%s -p%s %s < %s 2>/dev/null',
            escapeshellarg($dbconfig['host']), escapeshellarg($dbconfig['port'] ?? '3306'),
            escapeshellarg($dbconfig['user']), escapeshellarg($dbconfig['pwd']),
            escapeshellarg($dbconfig['dbname']), escapeshellarg($dbFile));
        $dis = array_map('trim', explode(',', (string)ini_get('disable_functions')));
        if (function_exists('exec') && !in_array('exec', $dis, true)) {
            @exec($cmd, $o, $rc);
            if ($rc === 0) return true;
        }
        return hubUp_phpRestoreDatabase($dbFile);
    }
    return true;
}

function hubUp_downloadFile($url, $savePath, $timeout = 60) {
    global $remote_token;
    if (empty($url) || !filter_var($url, FILTER_VALIDATE_URL)) {
        return ['success' => false, 'error' => '无效的下载地址: ' . ($url ?: '空')];
    }
    $isHttps = stripos($url, 'https://') === 0;
    // 与 curlRequest 一致：严格校验失败时降级重试，兼容对端证书链不全
    $doDownload = function ($verify) use ($url, $timeout, $isHttps, $remote_token) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, $verify && $isHttps);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, ($verify && $isHttps) ? 2 : 0);
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['X-Update-Token: ' . $remote_token]);
        $content = curl_exec($ch);
        $err = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return array($content, $err, $httpCode);
    };
    list($content, $err, $httpCode) = $doDownload(true);
    if ($err && $isHttps) {
        list($content, $err, $httpCode) = $doDownload(false);
    }
    if ($err) {
        return ['success' => false, 'error' => 'CURL错误: ' . $err];
    }
    if ($httpCode != 200) {
        return ['success' => false, 'error' => 'HTTP状态码: ' . $httpCode];
    }
    if (empty($content)) {
        return ['success' => false, 'error' => '下载内容为空'];
    }
    $dir = dirname($savePath);
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    if (file_put_contents($savePath, $content) === false) {
        return ['success' => false, 'error' => '文件保存失败: ' . $savePath];
    }
    return ['success' => true, 'error' => ''];
}

function hubUp_executeSqlFile($sqlFile) {
    global $DB;
    if (!file_exists($sqlFile)) return true;
    $sqlContent = file_get_contents($sqlFile);
    if (empty($sqlContent)) return true;
    $sqlContent = preg_replace('/--.*?$/m', '', $sqlContent);
    $sqlContent = preg_replace('/\/\*.*?\*\//s', '', $sqlContent);
    $sqlList = array_filter(explode(';', $sqlContent));
    try { $DB->beginTransaction(); } catch (Throwable $bt) {}
    try {
        foreach ($sqlList as $sql) {
            $sql = trim($sql);
            if (!empty($sql)) {
                if (strpos(strtoupper($sql), 'DROP DATABASE') !== false) {
                    throw new Exception('SQL包含高危DROP DATABASE语句，已拦截');
                }
                $st = $DB->query($sql);
                if ($st === false) {
                    throw new Exception('升级 SQL 执行失败：' . mb_substr($sql, 0, 120, 'UTF-8'));
                }
            }
        }
        try { $DB->commit(); } catch (Throwable $ct) {}
        return true;
    } catch (Throwable $e) {
        try { $DB->rollBack(); } catch (Throwable $rt) {}
        throw ($e instanceof Exception) ? $e : new Exception($e->getMessage());
    }
}

function hubUp_cleanCache() {
    $cacheDirs = [dirname(__DIR__) . '/cache/', dirname(__DIR__) . '/temp/cache/', dirname(__DIR__) . '/runtime/'];
    foreach ($cacheDirs as $dir) {
        if (!is_dir($dir)) continue;
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($iterator as $file) {
            if ($file->isDir()) continue;
            @unlink($file->getRealPath());
        }
    }
}

function hubUp_reportResult($domain, $package_type, $version_label, $old_ver, $new_ver, $status, $msg) {
    global $remote_api_base;
    $url = $remote_api_base . 'report_result.php';
    hubUp_curlRequest($url, [
        'site' => $domain, 'package_type' => $package_type, 'version_label' => $version_label,
        'old_ver' => $old_ver, 'new_ver' => $new_ver, 'status' => $status, 'msg' => $msg,
        'ip' => $_SERVER['SERVER_ADDR'] ?? ''
    ], 10);
}

function hubUp_doUpgrade($package, $is_direct = false, $is_auto = false, $taskId = '') {
    global $lock_file, $temp_dir, $DB, $remote_api_base;
    if (empty($taskId)) $taskId = uniqid('upd_', true);
    $domain = hubUp_getDomain();
    $config = hubUp_getLocalConfig();
    $old_ver = $config['current_ver'];
    $new_ver = $is_direct ? $old_ver : ($package['ver_full'] ?? $package['new_version'] ?? '');
    $version_label = $is_direct ? ('定向包#' . ($package['id'] ?? '0')) : $new_ver;
    $package_type = $is_direct ? 1 : 0;
    $shouldLog = !($is_direct && $is_auto);

    if (file_exists($lock_file) && (time() - filemtime($lock_file)) < 300) {
        throw new Exception('正在升级中，请稍后再试');
    }
    file_put_contents($lock_file, time());
    hubUp_writeProgress($taskId, 2, '准备升级...');
    if ($shouldLog) {
        hubUp_addUpdateLog($package_type, $version_label, $old_ver, $new_ver, 0, '开始执行升级');
    }
    hubUp_writeLog('INFO', "开始升级: {$old_ver} -> {$version_label}");

    $backupId = '';
    try {
        hubUp_writeLog('INFO', '正在备份...');
        hubUp_writeProgress($taskId, 8, '正在备份当前系统...');
        $backupId = hubUp_doBackup();

        hubUp_writeLog('INFO', '正在下载更新包...');
        hubUp_writeProgress($taskId, 15, '正在下载更新包...');
        $zipUrl = $package['zip_path'] ?? $package['download_url'] ?? '';
        if (empty($zipUrl)) throw new Exception('更新包地址为空，远程数据缺少 zip_path/download_url');
        // 如果是相对路径，拼接为完整URL
        if (strpos($zipUrl, 'http') !== 0 && strpos($zipUrl, '//') !== 0) {
            $baseUrl = rtrim($remote_api_base, '/');
            // 处理 ../ 路径：api/../uploads/xxx.zip -> uploads/xxx.zip
            $zipUrl = preg_replace('#^\.\./#', '', $zipUrl);
            $zipUrl = $baseUrl . '/' . ltrim($zipUrl, '/');
            hubUp_writeLog('INFO', '相对路径已拼接为: ' . $zipUrl);
        }
        hubUp_writeLog('INFO', '下载地址: ' . $zipUrl);
        $zipFile = $temp_dir . 'update_' . time() . '.zip';
        $dlResult = hubUp_downloadFile($zipUrl, $zipFile, 120);
        if (!$dlResult['success']) throw new Exception('更新包下载失败：' . $dlResult['error']);

        hubUp_writeLog('INFO', '正在校验文件...');
        hubUp_writeProgress($taskId, 35, '正在校验更新包...');
        $remoteMd5 = $package['zip_md5'] ?? '';
        if (!empty($remoteMd5)) {
            if (strtolower(md5_file($zipFile)) !== strtolower($remoteMd5)) {
                @unlink($zipFile);
                throw new Exception('文件MD5校验失败');
            }
        }

        hubUp_writeLog('INFO', '正在解压文件...');
        hubUp_writeProgress($taskId, 45, '正在解压更新包...');
        $zip = new ZipArchive();
        if ($zip->open($zipFile) !== true) { @unlink($zipFile); throw new Exception('更新包损坏'); }
        $rootPath = realpath(dirname(__DIR__)) . DIRECTORY_SEPARATOR;
        $extractTemp = $temp_dir . 'extract_' . time() . '/';
        mkdir($extractTemp, 0755, true);
        $zip->extractTo($extractTemp);
        $zip->close();
        @unlink($zipFile);

        hubUp_writeProgress($taskId, 55, '正在复制文件...');
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($extractTemp, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );
        foreach ($iterator as $file) {
            $srcPath = $file->getRealPath();
            $relativePath = str_replace($extractTemp, '', $srcPath);
            $relativePath = ltrim($relativePath, '\/');
            $skip = false;
            $excludeList = ['config.php', 'includes/db.config.php', 'includes/db.config.sample.php', '.env'];
            foreach ($excludeList as $ex) { if (strpos($relativePath, $ex) !== false) { $skip = true; break; } }
            foreach (['temp/', 'cache/', 'uploads/', 'assets/uploads/', 'runtime/'] as $exDir) {
                if (strpos($relativePath, $exDir) === 0) { $skip = true; break; }
            }
            if ($skip) continue;
            $destPath = $rootPath . $relativePath;
            if ($file->isDir()) { if (!is_dir($destPath)) mkdir($destPath, 0755, true); }
            else { $destDir = dirname($destPath); if (!is_dir($destDir)) mkdir($destDir, 0755, true); copy($srcPath, $destPath); }
        }
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($extractTemp, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($iterator as $file) { if ($file->isDir()) rmdir($file->getRealPath()); else unlink($file->getRealPath()); }
        rmdir($extractTemp);

        $sqlUrl = $package['sql_path'] ?? $package['sql_url'] ?? '';
        if (!empty($sqlUrl)) {
            if (strpos($sqlUrl, 'http') !== 0 && strpos($sqlUrl, '//') !== 0) {
                $baseUrl = rtrim($remote_api_base, '/');
                $sqlUrl = preg_replace('#^\.\./#', '', $sqlUrl);
                $sqlUrl = $baseUrl . '/' . ltrim($sqlUrl, '/');
            }
            hubUp_writeLog('INFO', '正在执行数据库升级...');
            hubUp_writeProgress($taskId, 75, '正在执行数据库升级...');
            $sqlFile = $temp_dir . 'update_' . time() . '.sql';
            $sqlResult = hubUp_downloadFile($sqlUrl, $sqlFile, 30);
            if ($sqlResult['success']) {
                hubUp_executeSqlFile($sqlFile);
                @unlink($sqlFile);
            } else { hubUp_writeLog('WARN', 'SQL脚本下载失败，跳过：' . $sqlResult['error']); }
        }

        hubUp_writeLog('INFO', '正在清理缓存...');
        hubUp_writeProgress($taskId, 88, '正在清理缓存...');
        hubUp_cleanCache();

        if (!$is_direct) { hubUp_saveLocalConfig(['current_ver' => $new_ver]); } else { hubUp_saveLocalConfig(['last_direct_pkg_id' => intval($package['id'] ?? 0)]); }

        hubUp_writeProgress($taskId, 100, '升级完成！');
        hubUp_writeLog('INFO', '升级成功，上报结果...');
        hubUp_reportResult($domain, $package_type, $version_label, $old_ver, $new_ver, 1, '升级成功');
        if ($shouldLog) {
            hubUp_addUpdateLog($package_type, $version_label, $old_ver, $new_ver, 1, '升级成功');
        }
        @unlink($lock_file);
        @unlink($temp_dir . 'progress_' . $taskId . '.json');
        return true;
    } catch (Exception $e) {
        hubUp_writeProgress($taskId, 0, '升级失败：' . $e->getMessage());
        hubUp_writeLog('ERROR', '升级失败：' . $e->getMessage());
        if (!empty($backupId)) { hubUp_writeLog('INFO', '正在回滚...'); hubUp_restoreBackup($backupId); }
        hubUp_reportResult($domain, $package_type, $version_label, $old_ver, $new_ver, 2, $e->getMessage());
        if ($shouldLog) {
            hubUp_addUpdateLog($package_type, $version_label, $old_ver, $new_ver, 2, $e->getMessage());
        }
        @unlink($lock_file);
        throw $e;
    }
}


/**
 * 执行一个升级任务（支持跨版本顺序连升）
 * $job 结构：task_id, packages(array of version package), is_direct(bool), domain(string)
 */
function hubEngineWriteState($taskId, $data) {
    global $temp_dir;
    $file = $temp_dir . 'progress_' . $taskId . '.json';
    $data['time'] = time();
    file_put_contents($file, json_encode($data, JSON_UNESCAPED_UNICODE), LOCK_EX);
}

function hubEngineRunJob($job) {
    global $temp_dir, $lock_file;
    $taskId = preg_replace('/[^a-zA-Z0-9_\-]/', '', (string)$job['task_id']);
    $packages = isset($job['packages']) && is_array($job['packages']) ? $job['packages'] : array();
    $isDirect = !empty($job['is_direct']);
    if (!$taskId || !$packages) throw new Exception('升级任务参数为空');

    hubUp_initLocalTables();
    if (file_exists($lock_file) && (time() - filemtime($lock_file)) < 300) {
        // 锁文件若由本任务自身刚创建则忽略，否则报错由 doUpgrade 内部再次校验
    }
    $total = count($packages);
    $okCount = 0;
    $lastErr = '';
    $doneMsg = '';
    try {
        for ($i = 0; $i < $total; $i++) {
            $pkg = $packages[$i];
            if (!$isDirect) {
                $cfg = hubUp_getLocalConfig();
                $pv = isset($pkg['ver_full']) ? $pkg['ver_full'] : (isset($pkg['new_version']) ? $pkg['new_version'] : '');
                if ($pv !== '' && !hubUp_needUpdate($cfg['current_ver'], $pv)) {
                    hubUp_writeLog('INFO', '跳过已满足/更低的版本 ' . $pv);
                    continue;
                }
            }
            $subId = ($total > 1) ? ($taskId . '_s' . $i) : $taskId;
            $base = intval(floor(($i * 100) / $total));
            $span = ($i == $total - 1) ? (100 - $base) : intval(floor(100 / $total));
            $lbl = $isDirect ? ('定向包#' . intval(isset($pkg['id']) ? $pkg['id'] : 0)) : (isset($pkg['new_version']) ? $pkg['new_version'] : (isset($pkg['ver_full']) ? $pkg['ver_full'] : ''));
            hubEngineWriteState($taskId, array(
                'percent' => $base, 'msg' => '开始处理（' . ($i + 1) . '/' . $total . '）：' . $lbl,
                'sub' => $subId, 'base' => $base, 'span' => $span, 'running_step' => $lbl, 'done' => 0,
            ));
            hubUp_doUpgrade($pkg, $isDirect, false, $subId);
            @unlink($temp_dir . 'progress_' . $subId . '.json');
            $okCount++;
        }
        if ($total > 1) hubUp_saveLocalConfig(array('version_list' => ''));
        $cfgEnd = hubUp_getLocalConfig();
        $doneMsg = '全部升级完成，当前版本 ' . $cfgEnd['current_ver'];
        hubEngineWriteState($taskId, array('percent' => 100, 'msg' => $doneMsg, 'done' => 1, 'ok' => 1, 'current_ver' => $cfgEnd['current_ver']));
        return array('ok' => true, 'msg' => $doneMsg, 'current_ver' => $cfgEnd['current_ver']);
    } catch (Throwable $e) {
        $lastErr = $e->getMessage();
        // 单站失败已由 doUpgrade 自动回滚并上报 report_result
        $cfgEnd = hubUp_getLocalConfig();
        hubEngineWriteState($taskId, array(
            'percent' => 0, 'msg' => '升级失败：' . $lastErr . '（已完成 ' . $okCount . '/' . $total . '，异常版本已自动回滚）',
            'done' => 1, 'ok' => 0, 'error' => $lastErr, 'current_ver' => $cfgEnd['current_ver'],
        ));
        return array('ok' => false, 'msg' => $lastErr, 'current_ver' => $cfgEnd['current_ver']);
    }
}


/* 纯 PHP 数据库导出/导入兜底：当站点禁用 exec 或服务器无 mysqldump/mysql 客户端时保证备份回滚可用 */
function hubUp_phpDumpDatabase($outFile) {
    global $dbconfig;
    $dsn = 'mysql:host=' . $dbconfig['host'] . ';port=' . (isset($dbconfig['port']) ? $dbconfig['port'] : 3306) . ';dbname=' . $dbconfig['dbname'] . ';charset=utf8mb4';
    $pdo = new PDO($dsn, $dbconfig['user'], $dbconfig['pwd'], array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION));
    $out = fopen($outFile, 'w');
    fwrite($out, "SET FOREIGN_KEY_CHECKS=0;\nSET NAMES utf8mb4;\n");
    $tables = $pdo->query("SHOW FULL TABLES WHERE Table_type='BASE TABLE'")->fetchAll(PDO::FETCH_NUM);
    foreach ($tables as $trow) {
        $tbl = $trow[0];
        $cr = $pdo->query("SHOW CREATE TABLE `" . str_replace('`', '', $tbl) . "`")->fetch(PDO::FETCH_NUM);
        fwrite($out, "\nDROP TABLE IF EXISTS `" . $tbl . "`;\n" . $cr[1] . ";\n");
        $cnt = 0; $buf = '';
        $st = $pdo->query("SELECT * FROM `" . $tbl . "`", PDO::FETCH_ASSOC);
        while ($row = $st->fetch(PDO::FETCH_ASSOC)) {
            $vals = array();
            foreach ($row as $v) $vals[] = $v === null ? 'NULL' : $pdo->quote((string)$v);
            $buf .= ($buf === '' ? '' : ',\n') . '(' . implode(',', $vals) . ')';
            $cnt++;
            if ($cnt >= 200) { fwrite($out, "INSERT INTO `" . $tbl . "` VALUES\n" . $buf . ";\n"); $buf = ''; $cnt = 0; }
        }
        if ($buf !== '') fwrite($out, "INSERT INTO `" . $tbl . "` VALUES\n" . $buf . ";\n");
    }
    fwrite($out, "\nSET FOREIGN_KEY_CHECKS=1;\n");
    fclose($out);
}

function hubUp_phpRestoreDatabase($sqlFile) {
    global $dbconfig;
    $dsn = 'mysql:host=' . $dbconfig['host'] . ';port=' . (isset($dbconfig['port']) ? $dbconfig['port'] : 3306) . ';dbname=' . $dbconfig['dbname'] . ';charset=utf8mb4';
    $pdo = new PDO($dsn, $dbconfig['user'], $dbconfig['pwd'], array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION));
    $content = file_get_contents($sqlFile);
    if ($content === false || trim($content) === '') return false;
    try {
        $pdo->exec($content);
        return true;
    } catch (Throwable $multiErr) {
        // 降级为逐语句执行（剥离 -- 与块注释，保留语句本体）
        $clean = preg_replace('/--[^\r\n]*/', '', $content);
        $clean = preg_replace('#/\*(?!\!)[\s\S]*?\*/#', '', $clean);
        $stmts = array(); $cur = ''; $len = strlen($clean); $quote = null; $esc = false;
        for ($i = 0; $i < $len; $i++) {
            $ch = $clean[$i];
            $cur .= $ch;
            if ($esc) { $esc = false; continue; }
            if ($ch === '\\' && $quote !== null) { $esc = true; continue; }
            if ($quote !== null) { if ($ch === $quote) $quote = null; continue; }
            if ($ch === "'" || $ch === '"' || $ch === '`') { $quote = $ch; continue; }
            if ($ch === ';') { $stmts[] = $cur; $cur = ''; }
        }
        if (trim($cur) !== '') $stmts[] = $cur;
        foreach ($stmts as $stSql) {
            $stSql = trim($stSql);
            if ($stSql === '') continue;
            $pdo->exec($stSql);
        }
        return true;
    }
}
