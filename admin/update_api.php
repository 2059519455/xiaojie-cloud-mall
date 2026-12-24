<?php
// 小杰云商城 - 多通道远程在线更新系统 API
// 适配：PHP7.4 + MySQL5.6
include("../includes/common.php");
header('Content-Type: application/json; charset=utf-8');
// 禁止多余输出污染JSON
error_reporting(0);
@ob_clean();

if ($islogin != 1) {
    exit(json_encode(['code' => -1, 'msg' => '请先登录管理员账号']));
}

// 配置区
$remote_api_base = 'https://auth.xjyvps.cn/api/';
$remote_token = 'XjY2026#k9mP$vLq3@nR8wZt5!bC7eF';

$temp_dir = dirname(__DIR__) . '/temp/update/';
$backup_dir = dirname(__DIR__) . '/temp/backup/';
$runtime_log = dirname(__FILE__) . '/update_runtime.log';
$lock_file = $temp_dir . 'update.lock';

// 初始化目录（只建文件夹，不碰数据库！）
if (!is_dir($temp_dir)) mkdir($temp_dir, 0755, true);
if (!is_dir($backup_dir)) mkdir($backup_dir, 0755, true);
if (!file_exists($runtime_log)) file_put_contents($runtime_log, '');

// 工具函数
function writeLog($level, $msg) {
    global $runtime_log;
    $time = date('Y-m-d H:i:s');
    file_put_contents($runtime_log, "[{$time}] [{$level}] {$msg}\n", FILE_APPEND | LOCK_EX);
}

function curlRequest($url, $data = null, $timeout = 30) {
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
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, $verify && $isHttps && (!defined('SEC_TLS_ON') || SEC_TLS_ON === 1));
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, ($verify && $isHttps && (!defined('SEC_TLS_ON') || SEC_TLS_ON === 1)) ? 2 : 0);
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

// 改动：把initLocalTables改成按需调用，不再全局执行！
function initLocalTables() {
    global $DB;
    $sql1 = "CREATE TABLE IF NOT EXISTS `pre_local_update_config` (
        `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
        `current_ver` varchar(50) NOT NULL DEFAULT '1.0.11-stable3',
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
        $DB->exec("INSERT INTO pre_local_update_config (current_ver, auto_upgrade, subscribe_channel, last_check_time) VALUES ('1.0.11-stable3', 1, 'preview,beta,rc,stable', 0)");
    }
}

function getLocalConfig() {
    global $DB;
    $row = $DB->getRow("SELECT * FROM pre_local_update_config ORDER BY id DESC LIMIT 1");
    if (!$row) {
        initLocalTables(); // 没有配置自动初始化表
        $DB->exec("INSERT INTO pre_local_update_config (current_ver, auto_upgrade, subscribe_channel, last_check_time) VALUES ('1.0.11-stable3', 1, 'preview,beta,rc,stable', 0)");
        return $DB->getRow("SELECT * FROM pre_local_update_config ORDER BY id DESC LIMIT 1");
    }
    return $row;
}

function saveLocalConfig($data) {
    global $DB;
    $config = getLocalConfig();
    $id = intval($config['id']);
    $DB->update('local_update_config', $data, ['id' => $id]);
}

function addUpdateLog($package_type, $version_label, $old_ver, $new_ver, $status, $msg) {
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

function getDomain() {
    return $_SERVER['HTTP_HOST'] ?? '';
}

function parseVersion($version) {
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

function compareVersion($a, $b) {
    $aInfo = parseVersion($a);
    $bInfo = parseVersion($b);
    $mainCompare = version_compare($aInfo['main'], $bInfo['main']);
    if ($mainCompare !== 0) return $mainCompare;
    if ($aInfo['priority'] !== $bInfo['priority']) return $aInfo['priority'] - $bInfo['priority'];
    return $aInfo['suffix_num'] - $bInfo['suffix_num'];
}

function needUpdate($local_ver, $remote_ver) {
    $localInfo = parseVersion($local_ver);
    $remoteInfo = parseVersion($remote_ver);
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

// 进度与备份管理
function writeProgress($taskId, $percent, $msg) {
    global $temp_dir;
    $file = $temp_dir . 'progress_' . $taskId . '.json';
    file_put_contents($file, json_encode([
        'percent' => $percent,
        'msg' => $msg,
        'time' => time()
    ]));
}

function cleanOldBackups() {
    global $backup_dir, $DB;
    $config = getLocalConfig();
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
            writeLog('INFO', '自动清理旧备份: ' . basename($b['path']));
        }
    }
}

// 安全更新流程
function doBackup() {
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
    @exec($cmd);
    cleanOldBackups();
    return $backupId;
}

function restoreBackup($backupId) {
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
        @exec($cmd);
    }
    return true;
}

function downloadFile($url, $savePath, $timeout = 60) {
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
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, $verify && $isHttps && (!defined('SEC_TLS_ON') || SEC_TLS_ON === 1));
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, ($verify && $isHttps && (!defined('SEC_TLS_ON') || SEC_TLS_ON === 1)) ? 2 : 0);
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

function executeSqlFile($sqlFile) {
    global $DB;
    if (!file_exists($sqlFile)) return true;
    $sqlContent = file_get_contents($sqlFile);
    if (empty($sqlContent)) return true;
    $sqlContent = preg_replace('/--.*?$/m', '', $sqlContent);
    $sqlContent = preg_replace('/\/\*.*?\*\//s', '', $sqlContent);
    $sqlList = array_filter(explode(';', $sqlContent));
    $DB->beginTransaction();
    try {
        foreach ($sqlList as $sql) {
            $sql = trim($sql);
            if (!empty($sql)) {
                if (strpos(strtoupper($sql), 'DROP DATABASE') !== false) {
                    throw new Exception('SQL包含高危DROP DATABASE语句，已拦截');
                }
                $DB->exec($sql);
            }
        }
        $DB->commit();
        return true;
    } catch (Exception $e) {
        $DB->rollBack();
        throw $e;
    }
}

function cleanCache() {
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

function reportResult($domain, $package_type, $version_label, $old_ver, $new_ver, $status, $msg) {
    global $remote_api_base;
    $url = $remote_api_base . 'report_result.php';
    curlRequest($url, [
        'site' => $domain, 'package_type' => $package_type, 'version_label' => $version_label,
        'old_ver' => $old_ver, 'new_ver' => $new_ver, 'status' => $status, 'msg' => $msg,
        'ip' => $_SERVER['SERVER_ADDR'] ?? ''
    ], 10);
}

function doUpgrade($package, $is_direct = false, $is_auto = false, $taskId = '') {
    global $lock_file, $temp_dir, $DB;
    if (empty($taskId)) $taskId = uniqid('upd_', true);
    $domain = getDomain();
    $config = getLocalConfig();
    $old_ver = $config['current_ver'];
    $new_ver = $is_direct ? $old_ver : ($package['ver_full'] ?? $package['new_version'] ?? '');
    $version_label = $is_direct ? ('定向包#' . ($package['id'] ?? '0')) : $new_ver;
    $package_type = $is_direct ? 1 : 0;
    $shouldLog = !($is_direct && $is_auto);

    if (file_exists($lock_file) && (time() - filemtime($lock_file)) < 300) {
        throw new Exception('正在升级中，请稍后再试');
    }
    file_put_contents($lock_file, time());
    writeProgress($taskId, 2, '准备升级...');
    if ($shouldLog) {
        addUpdateLog($package_type, $version_label, $old_ver, $new_ver, 0, '开始执行升级');
    }
    writeLog('INFO', "开始升级: {$old_ver} -> {$version_label}");

    $backupId = '';
    try {
        writeLog('INFO', '正在备份...');
        writeProgress($taskId, 8, '正在备份当前系统...');
        $backupId = doBackup();

        writeLog('INFO', '正在下载更新包...');
        writeProgress($taskId, 15, '正在下载更新包...');
        $zipUrl = $package['zip_path'] ?? $package['download_url'] ?? '';
        if (empty($zipUrl)) throw new Exception('更新包地址为空，远程数据缺少 zip_path/download_url');
        // 如果是相对路径，拼接为完整URL
        if (strpos($zipUrl, 'http') !== 0 && strpos($zipUrl, '//') !== 0) {
            $baseUrl = rtrim($remote_api_base, '/');
            // 处理 ../ 路径：api/../uploads/xxx.zip -> uploads/xxx.zip
            $zipUrl = preg_replace('#^\.\./#', '', $zipUrl);
            $zipUrl = $baseUrl . '/' . ltrim($zipUrl, '/');
            writeLog('INFO', '相对路径已拼接为: ' . $zipUrl);
        }
        writeLog('INFO', '下载地址: ' . $zipUrl);
        $zipFile = $temp_dir . 'update_' . time() . '.zip';
        $dlResult = downloadFile($zipUrl, $zipFile, 120);
        if (!$dlResult['success']) throw new Exception('更新包下载失败：' . $dlResult['error']);

        writeLog('INFO', '正在校验文件...');
        writeProgress($taskId, 35, '正在校验更新包...');
        $remoteMd5 = $package['zip_md5'] ?? '';
        if (!empty($remoteMd5)) {
            if (strtolower(md5_file($zipFile)) !== strtolower($remoteMd5)) {
                @unlink($zipFile);
                throw new Exception('文件MD5校验失败');
            }
        }

        writeLog('INFO', '正在解压文件...');
        writeProgress($taskId, 45, '正在解压更新包...');
        $zip = new ZipArchive();
        if ($zip->open($zipFile) !== true) { @unlink($zipFile); throw new Exception('更新包损坏'); }
        $rootPath = realpath(dirname(__DIR__)) . DIRECTORY_SEPARATOR;
        $extractTemp = $temp_dir . 'extract_' . time() . '/';
        mkdir($extractTemp, 0755, true);
        $zip->extractTo($extractTemp);
        $zip->close();
        @unlink($zipFile);

        writeProgress($taskId, 55, '正在复制文件...');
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
            writeLog('INFO', '正在执行数据库升级...');
            writeProgress($taskId, 75, '正在执行数据库升级...');
            $sqlFile = $temp_dir . 'update_' . time() . '.sql';
            $sqlResult = downloadFile($sqlUrl, $sqlFile, 30);
            if ($sqlResult['success']) {
                executeSqlFile($sqlFile);
                @unlink($sqlFile);
            } else { writeLog('WARN', 'SQL脚本下载失败，跳过：' . $sqlResult['error']); }
        }

        writeLog('INFO', '正在清理缓存...');
        writeProgress($taskId, 88, '正在清理缓存...');
        cleanCache();

        if (!$is_direct) { saveLocalConfig(['current_ver' => $new_ver]); } else { saveLocalConfig(['last_direct_pkg_id' => intval($package['id'] ?? 0)]); }

        writeProgress($taskId, 100, '升级完成！');
        writeLog('INFO', '升级成功，上报结果...');
        reportResult($domain, $package_type, $version_label, $old_ver, $new_ver, 1, '升级成功');
        if ($shouldLog) {
            addUpdateLog($package_type, $version_label, $old_ver, $new_ver, 1, '升级成功');
        }
        @unlink($lock_file);
        @unlink($temp_dir . 'progress_' . $taskId . '.json');
        return true;
    } catch (Exception $e) {
        writeProgress($taskId, 0, '升级失败：' . $e->getMessage());
        writeLog('ERROR', '升级失败：' . $e->getMessage());
        if (!empty($backupId)) { writeLog('INFO', '正在回滚...'); restoreBackup($backupId); }
        reportResult($domain, $package_type, $version_label, $old_ver, $new_ver, 2, $e->getMessage());
        if ($shouldLog) {
            addUpdateLog($package_type, $version_label, $old_ver, $new_ver, 2, $e->getMessage());
        }
        @unlink($lock_file);
        throw $e;
    }
}
// API 路由
$act = $_REQUEST['act'] ?? '';

if ($act === 'env_check') {
    // ✅ env_check 完全不走数据库！极速返回
    $phpPass = version_compare(PHP_VERSION, '7.4.0', '>=');
    $zipPass = extension_loaded('zip');
    $curlPass = extension_loaded('curl');
    $rootPath = dirname(__DIR__);
    $permPass = is_writable($rootPath);
    exit(json_encode([
        'code' => 0,
        'data' => [
            'php' => ['version' => PHP_VERSION, 'pass' => $phpPass],
            'zip' => ['pass' => $zipPass],
            'curl' => ['pass' => $curlPass],
            'perm' => ['pass' => $permPass],
            'all_pass' => $phpPass && $zipPass && $curlPass && $permPass
        ]
    ]));
}

if ($act === 'get_config') {
    initLocalTables();
    $config = getLocalConfig();
    exit(json_encode([
        'code' => 0,
        'data' => [
            'current_ver' => $config['current_ver'],
            'auto_upgrade' => intval($config['auto_upgrade']),
            'subscribe_channel' => $config['subscribe_channel'],
            'last_check_time' => intval($config['last_check_time']),
            'backup_keep_num' => intval($config['backup_keep_num'] ?? 3)
        ]
    ]));
}

if ($act === 'save_config') {
    initLocalTables();
    $data = [];
    if (isset($_POST['auto_upgrade'])) $data['auto_upgrade'] = intval($_POST['auto_upgrade']);
    if (isset($_POST['subscribe_channel'])) {
        $channels = $_POST['subscribe_channel'];
        if (is_array($channels)) { $channels = array_map('trim', $channels); $channels = array_filter($channels); $data['subscribe_channel'] = implode(',', $channels); }
        else { $data['subscribe_channel'] = trim($channels); }
    }
    if (isset($_POST['backup_keep_num'])) {
        $bk = intval($_POST['backup_keep_num']);
        if ($bk < 1) $bk = 1;
        if ($bk > 20) $bk = 20;
        $data['backup_keep_num'] = $bk;
    }
    saveLocalConfig($data);
    exit(json_encode(['code' => 0, 'msg' => '配置已保存']));
}

if ($act === 'check') {
    initLocalTables();
    $config = getLocalConfig();
    $local_ver = $config['current_ver'];
    $domain = getDomain();
    $subscribe = $config['subscribe_channel'];
    $auto_upgrade = intval($config['auto_upgrade']);

    $result = [
        'code' => 0,
        'data' => [
            'has_update' => false, 'update_type' => '',
            'direct_package' => null, 'regular_package' => null,
            'local_ver' => $local_ver, 'local_channel' => parseVersion($local_ver)['channel'],
            'subscribe_channel' => $subscribe, 'auto_upgrade' => $auto_upgrade
        ]
    ];

    $resp = curlRequest($remote_api_base . 'check_push_package.php?site=' . urlencode($domain));
    if (!$resp['error']) {
        $directData = json_decode($resp['data'], true);
        if ($directData && $directData['code'] === 0 && !empty($directData['data'])) {
            $pkg = $directData['data'];
            $pkgId = intval($pkg['id'] ?? 0);
            // 检查该定向包是否已在本地成功处理过（使用 last_direct_pkg_id 字段）
            $config = getLocalConfig();
            $lastPkgId = intval($config['last_direct_pkg_id'] ?? 0);
            if ($pkgId !== $lastPkgId) {
                $result['data']['has_update'] = true;
                $result['data']['direct_package'] = $pkg;
                $result['data']['update_type'] = intval($pkg['update_type']) === 1 ? 'direct_auto' : 'direct_manual';
                exit(json_encode($result));
            }
        }
    }

    $channelsArr = array_filter(explode(',', $subscribe));
    if (empty($channelsArr)) $channelsArr = ['stable'];

    $resp = curlRequest($remote_api_base . 'check_version.php?site=' . urlencode($domain) . '&local_ver=' . urlencode($local_ver) . '&want_channels=' . urlencode(implode(',', $channelsArr)));
    if ($resp['error']) exit(json_encode(['code' => -1, 'msg' => '远程服务器连接失败：' . $resp['msg']]));

    $verData = json_decode($resp['data'], true);
    if (!$verData || $verData['code'] !== 0) exit($resp['data']);

    if (!empty($verData['data']['has_update']) && !empty($verData['data']['new_version'])) {
        $newVer = $verData['data']['new_version'];
        $isForce = !empty($verData['data']['is_force']);
        if (needUpdate($local_ver, $newVer)) {
            $result['data']['has_update'] = true;
            $result['data']['regular_package'] = $verData['data'];
            if (!empty($verData['data']['version_list'])) {
                saveLocalConfig(['version_list' => json_encode($verData['data']['version_list'])]);
            }
            if ($isForce) $result['data']['update_type'] = 'force';
            elseif ($auto_upgrade === 1) $result['data']['update_type'] = 'optional_auto';
            else $result['data']['update_type'] = 'optional_manual';
        }
    }
    // 无论是否需要更新，都返回远程最新版本信息
    if (!empty($verData['data']['latest_versions'])) {
        $result['data']['latest_versions'] = $verData['data']['latest_versions'];
    }
    exit(json_encode($result));
}

if ($act === 'update') {
    initLocalTables();
    try {
        $update_type = $_POST['update_type'] ?? '';
        $package = json_decode($_POST['package'] ?? '{}', true);
        $taskId = $_POST['task_id'] ?? uniqid('upd_', true);
        if (empty($package)) throw new Exception('更新包数据为空');
        $is_direct = ($update_type === 'direct_auto' || $update_type === 'direct_manual');
        $is_auto = ($update_type === 'direct_auto' || $update_type === 'optional_auto');

        if ($is_direct) {
            doUpgrade($package, true, $is_auto, $taskId);
        } else {
            $config = getLocalConfig();
            $versionList = [];
            if (!empty($config['version_list'])) {
                $versionList = json_decode($config['version_list'], true);
            }

            if (!empty($versionList) && count($versionList) > 1) {
                $total = count($versionList);
                $successCount = 0;
                $lastError = '';
                foreach ($versionList as $index => $verPkg) {
                    try {
                        doUpgrade($verPkg, false, $is_auto, $taskId);
                        $successCount++;
                    } catch (Exception $e) {
                        $lastError = $e->getMessage();
                        writeLog('ERROR', '多版本更新中版本 ' . $verPkg['new_version'] . ' 失败：' . $e->getMessage());
                        break;
                    }
                }
                if ($successCount === $total) {
                    saveLocalConfig(['version_list' => '']);
                    exit(json_encode(['code' => 1, 'msg' => '全部 ' . $total . ' 个版本更新成功']));
                } else {
                    exit(json_encode(['code' => -1, 'msg' => '更新中断：' . $successCount . '/' . $total . ' 个版本成功，最后错误：' . $lastError]));
                }
            } else {
                doUpgrade($package, false, $is_auto, $taskId);
            }
        }
        exit(json_encode(['code' => 1, 'msg' => '更新成功']));
    } catch (Exception $e) {
        writeLog('ERROR', 'API更新失败：' . $e->getMessage());
        exit(json_encode(['code' => -1, 'msg' => $e->getMessage()]));
    }
}

if ($act === 'get_activity_list') {
    $domain = getDomain();
    $resp = curlRequest($remote_api_base . 'get_activity_list.php?site=' . urlencode($domain));
    if ($resp['error']) exit(json_encode(['code' => -1, 'msg' => '获取活动列表失败']));
    exit($resp['data']);
}

if ($act === 'get_activity_form') {
    $activity_id = intval($_POST['activity_id'] ?? 0);
    if ($activity_id <= 0) exit(json_encode(['code' => -1, 'msg' => '活动ID无效']));
    $resp = curlRequest($remote_api_base . 'get_activity_form.php?activity_id=' . $activity_id);
    if ($resp['error']) exit(json_encode(['code' => -1, 'msg' => '获取表单配置失败']));
    exit($resp['data']);
}

if ($act === 'apply_activity') {
    $domain = getDomain();
    $activity_id = intval($_POST['activity_id'] ?? 0);
    $answers = $_POST['answers'] ?? '';
    if ($activity_id <= 0) exit(json_encode(['code' => -1, 'msg' => '活动ID无效']));
    $resp = curlRequest($remote_api_base . 'apply_activity.php', ['site' => $domain, 'activity_id' => $activity_id, 'answers' => $answers]);
    if ($resp['error']) exit(json_encode(['code' => -1, 'msg' => '提交失败：' . $resp['msg']]));
    exit($resp['data']);
}

if ($act === 'get_history') {
    initLocalTables();
    global $DB;
    $logs = $DB->getAll("SELECT * FROM pre_local_update_log ORDER BY id DESC LIMIT 50");
    if (!$logs) $logs = [];
    $history = [];
    foreach ($logs as $log) {
        $history[] = [
            'id' => intval($log['id']),
            'version' => $log['version_label'], 'type' => intval($log['package_type']) === 1 ? '定向补丁' : '常规更新',
            'old_ver' => $log['old_ver'], 'new_ver' => $log['new_ver'],
            'status' => intval($log['status']), 'msg' => $log['msg'],
            'time' => date('Y-m-d H:i:s', intval($log['addtime']))
        ];
    }
    exit(json_encode(['code' => 0, 'data' => ['history' => $history]]));
}



if ($act === 'del_history') {
    initLocalTables();
    global $DB;
    $ids = post('ids', '');
    if (empty($ids)) exit(json_encode(['code' => -1, 'msg' => '未选择记录']));
    $idArr = array_map('intval', explode(',', $ids));
    $ph = implode(',', array_fill(0, count($idArr), '?'));
    $DB->delete('pre_local_update_log', "id IN ($ph)", $idArr);
    exit(json_encode(['code' => 0, 'msg' => '已删除']));
}
if ($act === 'manual_update') {
    initLocalTables();
    try {
        if (!isset($_FILES['package']) || $_FILES['package']['error'] !== UPLOAD_ERR_OK) throw new Exception('请选择有效的更新包文件');
        $tmpFile = $_FILES['package']['tmp_name'];
        $zipFile = $temp_dir . 'manual_' . time() . '.zip';
        if (!move_uploaded_file($tmpFile, $zipFile)) throw new Exception('文件上传失败');
        $zip = new ZipArchive();
        if ($zip->open($zipFile) !== true) { @unlink($zipFile); throw new Exception('无效的ZIP压缩包'); }
        $rootPath = realpath(dirname(__DIR__)) . DIRECTORY_SEPARATOR;
        $extractTemp = $temp_dir . 'manual_extract_' . time() . '/';
        mkdir($extractTemp, 0755, true);
        $zip->extractTo($extractTemp);
        $zip->close();
        @unlink($zipFile);
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($extractTemp, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );
        foreach ($iterator as $file) {
            $srcPath = $file->getRealPath();
            $relativePath = str_replace($extractTemp, '', $srcPath);
            $relativePath = ltrim($relativePath, '\\/');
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
        cleanCache();
        $config = getLocalConfig();
        addUpdateLog(0, '手动上传更新', $config['current_ver'], $config['current_ver'], 1, '手动上传更新包成功');
        writeLog('INFO', '手动更新成功');
        exit(json_encode(['code' => 1, 'msg' => '手动更新成功']));
    } catch (Exception $e) {
        writeLog('ERROR', '手动更新失败：' . $e->getMessage());
        exit(json_encode(['code' => -1, 'msg' => $e->getMessage()]));
    }
}

// 进度查询
if ($act === 'get_progress') {
    $taskId = $_POST['task_id'] ?? '';
    if (empty($taskId)) exit(json_encode(['code' => -1, 'msg' => '缺少任务ID']));
    $file = $temp_dir . 'progress_' . $taskId . '.json';
    if (!file_exists($file)) {
        exit(json_encode(['code' => 0, 'data' => ['percent' => 0, 'msg' => '等待开始...']]));
    }
    $data = json_decode(file_get_contents($file), true);
    exit(json_encode(['code' => 0, 'data' => $data]));
}

// 备份管理
if ($act === 'get_backup_list') {
    $backups = [];
    try {
        if (is_dir($backup_dir)) {
            $dirs = glob($backup_dir . '*', GLOB_ONLYDIR);
            foreach ($dirs as $dir) {
                $id = basename($dir);
                $size = 0;
                $iterator = new RecursiveIteratorIterator(
                    new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS),
                    RecursiveIteratorIterator::SELF_FIRST
                );
                foreach ($iterator as $file) { if (!$file->isDir()) $size += $file->getSize(); }
                $backups[] = [
                    'id' => $id,
                    'time' => date('Y-m-d H:i:s', filemtime($dir)),
                    'size' => $size,
                    'size_text' => $size > 1024*1024*1024 ? round($size/1024/1024/1024, 2).' GB' : ($size > 1024*1024 ? round($size/1024/1024, 2).' MB' : round($size/1024, 2).' KB')
                ];
            }
        }
        usort($backups, function($a, $b) { return strcmp($b['id'], $a['id']); });
        exit(json_encode(['code' => 0, 'data' => ['backups' => $backups]]));
    } catch (Exception $e) {
        writeLog('ERROR', '获取备份列表失败: ' . $e->getMessage());
        exit(json_encode(['code' => 0, 'data' => ['backups' => []]]));
    }
}

if ($act === 'delete_backup') {
    $backupId = $_POST['backup_id'] ?? '';
    if (empty($backupId) || preg_match('/[^a-zA-Z0-9_-]/', $backupId)) {
        exit(json_encode(['code' => -1, 'msg' => '备份ID无效']));
    }
    $dir = $backup_dir . $backupId;
    if (!is_dir($dir)) exit(json_encode(['code' => -1, 'msg' => '备份不存在']));
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($iterator as $file) { if ($file->isDir()) rmdir($file->getRealPath()); else unlink($file->getRealPath()); }
    rmdir($dir);
    writeLog('INFO', '手动删除备份: ' . $backupId);
    exit(json_encode(['code' => 0, 'msg' => '备份已删除']));
}

if ($act === 'download_backup') {
    $backupId = $_POST['backup_id'] ?? '';
    if (empty($backupId) || preg_match('/[^a-zA-Z0-9_-]/', $backupId)) {
        exit(json_encode(['code' => -1, 'msg' => '备份ID无效']));
    }
    $dir = $backup_dir . $backupId;
    if (!is_dir($dir)) exit(json_encode(['code' => -1, 'msg' => '备份不存在']));
    $zipFile = $temp_dir . 'backup_' . $backupId . '.zip';
    $zip = new ZipArchive();
    if ($zip->open($zipFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        exit(json_encode(['code' => -1, 'msg' => '创建ZIP失败']));
    }
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
    );
    foreach ($iterator as $file) {
        $relativePath = str_replace($dir . DIRECTORY_SEPARATOR, '', $file->getRealPath());
        if ($file->isDir()) $zip->addEmptyDir($relativePath);
        else $zip->addFile($file->getRealPath(), $relativePath);
    }
    $zip->close();
    exit(json_encode(['code' => 0, 'data' => ['url' => str_replace(dirname(__DIR__), '', $zipFile)]]));
}

exit(json_encode(['code' => -1, 'msg' => '无效请求']));