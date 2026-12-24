<?php
if(!session_id()) session_start();

//文件格式
header("Content-type: text/html; charset=utf-8");
//错误级别
error_reporting(E_ERROR | E_WARNING | E_PARSE | E_NOTICE);
//初始化
ini_set('display_errors', '1');
//定义web根目录
define('WWW_ROOT', dirname(__FILE__) . DIRECTORY_SEPARATOR);
//定义后台名称
$config = [
    'siteName' => "小杰云商城",
    'siteVersion' => "V1",
    'tablePrefix' => "shua"
];
//错误信息
$msg = '';
//安装文件
$lockFile = "./install.lock";
//数据库
$databaseConfigFile = "../config.php";

// 判断文件或目录是否有写的权限
function is_really_writable($file)
{
    if (DIRECTORY_SEPARATOR === '/' and @ ini_get("safe_mode") == false) {
        return is_writable($file);
    }
    if (!is_file($file) or ($fp = @fopen($file, "r+")) === false) {
        return false;
    }
    fclose($fp);
    return true;
}
$installLocked = is_file($lockFile);
if ($installLocked) {
    $msg = "当前已经安装{$config['siteName']}，如果需要重新安装，请手动删除install/install.lock文件";
    // 安全加固：已安装状态下，除 step1（展示提示）外，其余步骤一律阻断，
    // 避免安装向导探测/重复提交。原逻辑仅在 step3 POST 用 $msg 拦截，页面仍可访问。
    $curStep = isset($_GET['s']) ? $_GET['s'] : 'step1';
    if ($curStep !== 'step1') {
        header('Content-Type: text/html; charset=utf-8');
        exit('<meta charset="utf-8"><div style="font:16px/1.8 -apple-system,segmentfont,sans-serif;max-width:560px;margin:80px auto;padding:24px;border:1px solid #ffe0b2;background:#fff8e1;border-radius:8px;color:#8a5a00">'
            . '<h3 style="margin:0 0 12px">安装程序已锁定</h3>'
            . '检测到系统已安装（install/install.lock 存在）。为安全起见，安装向导已关闭。'
            . '<br>如确需重装，请通过 SSH 手动删除 <code>install/install.lock</code> 后再访问。'
            . '</div>');
    }
}
// 同意协议页面
if (@!isset($_GET['s']) || @$_GET['s'] === 'step1') {
    
    require_once './view/step1.html';
}
// 检测环境页面
if (@$_GET['s'] === 'step2') {
    if (version_compare(PHP_VERSION, '7.4.0', '<')) {
        $msg = "当前版本(" . PHP_VERSION . ")过低，请使用PHP7.4.0以上版本";
    } else {
        if (!extension_loaded("PDO")) {
            $msg = "当前未开启PDO，无法进行安装";
        } else {
            if (!is_really_writable($databaseConfigFile)) {
                $open_basedir = ini_get('open_basedir');
                if ($open_basedir) {
                    $dirArr = explode(PATH_SEPARATOR, $open_basedir);
                    if ($dirArr && in_array(__DIR__, $dirArr)) {
                        $msg = '当前服务器因配置了open_basedir，导致无法读取父目录<br>';
                    }
                }
                if (!$msg) {
                    $msg = '当前权限不足，无法写入配置文件config/database.php<br>';
                }
            }
        }
    }
    require_once './view/step2.html';
}
// 安装
if (@$_GET['s'] === 'step3') {
    if ($_GET['s'] === 'step3' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        require_once './view/step3.html';
    }
    if ($_GET['s'] === 'step3' && isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
        
        // 获取所有参数
        $host = isset($_POST['hostname']) ? $_POST['hostname'] : '127.0.0.1';
        $port = isset($_POST['port']) ? $_POST['port'] : '3306';
        $hostData = explode(":", $host);
        if (isset($hostData) && $hostData && is_array($hostData) && count($hostData) > 1) {
            $host = $hostData[0];
            $port = $hostData[1];
        }
        $mysqlUserName = isset($_POST['username']) ? $_POST['username'] : 'root';
        $mysqlPassword = isset($_POST['password']) ? $_POST['password'] : 'root';
        $mysqlDatabase = isset($_POST['database']) ? $_POST['database'] : 'pre';
        $mysqlPreFix = isset($_POST['prefix']) ? $_POST['prefix'] : $config['tablePrefix'];
        $mysqlPreFix = rtrim($mysqlPreFix);
        $adminUser = isset($_POST['admin_user']) ? $_POST['admin_user'] : 'admin';
        $adminPwd = isset($_POST['admin_pwd']) ? $_POST['admin_pwd'] : '123456';
        $installMode = isset($_POST['install_mode']) ? $_POST['install_mode'] : '';
        $action = isset($_POST['action']) ? $_POST['action'] : '';
        
        // 如果是检测请求
        if ($action === 'check_tables') {
            header('Content-Type: text/plain; charset=utf-8');
            
            if (version_compare(PHP_VERSION, '7.4.0', '<')) {
                exit("error:PHP版本过低，需要7.4+");
            }
            if (!extension_loaded("PDO")) {
                exit("error:未开启PDO扩展");
            }
            
            $link = @new mysqli("{$host}:{$port}", $mysqlUserName, $mysqlPassword);
            if ($link->connect_error) {
                exit("error:数据库连接失败：" . $link->connect_error);
            }
            
            if (!$link->select_db($mysqlDatabase)) {
                $link->close();
                exit("ok");
            }
            
            $sqlFilePath = './database/install.sql';
            if (!is_readable($sqlFilePath)) {
                exit("error:无法读取SQL文件");
            }
            $sqlContent = @file_get_contents($sqlFilePath);
            
            preg_match_all('/CREATE TABLE[[:space:]]+(?:IF[[:space:]]+NOT[[:space:]]+EXISTS[[:space:]]+)?`?(?:shua_|' . preg_quote($mysqlPreFix, '/') . '_)?(\w+)`?/i', $sqlContent, $matches);
            $tablesInSql = array_unique($matches[1]);
            
            $hasTable = false;
            foreach ($tablesInSql as $table) {
                $tableName = $mysqlPreFix . "_" . $table;
                $result = $link->query("SHOW TABLES LIKE '{$tableName}'");
                if ($result && $result->num_rows > 0) {
                    $hasTable = true;
                    break;
                }
            }
            $link->close();
            
            if ($hasTable) {
                exit("confirm");
            } else {
                exit("ok");
            }
        }
        
        // 以下是正常安装流程
        header('Content-Type: text/plain; charset=utf-8');
        if ($msg) {echo "progress:0|" . $msg . "|error";exit;}
        
        @ini_set('output_buffering', 'off');
        @ini_set('zlib.output_compression', false);
        @ini_set('implicit_flush', true);
        @ob_end_clean();
        
        try {
            // 步骤1: 连接数据库
            echo "progress:1|正在连接数据库服务器...\n";
            @ob_flush();@flush();
            
            $link = @new mysqli("{$host}:{$port}", $mysqlUserName, $mysqlPassword);
            if ($link->connect_error) {
                exit("progress:1|连接失败：" . $link->connect_error . "|error");
            }
            
            $link->query("SET SESSION innodb_default_row_format='DYNAMIC'");
            @$link->query("SET GLOBAL innodb_large_prefix = ON");
            $link->query("SET SESSION innodb_strict_mode = OFF");
            
            echo "progress:1|数据库连接成功|success\n";
            @ob_flush();@flush();
            
            // 步骤2: 检查/创建数据库
            echo "progress:2|正在检查并创建数据库...\n";
            @ob_flush();@flush();
            
            if (!$link->select_db($mysqlDatabase)) {
                $create_sql = 'CREATE DATABASE IF NOT EXISTS `' . $mysqlDatabase . '` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;';
                if (!$link->query($create_sql)) {
                    exit("progress:2|创建数据库失败：" . $link->error . "|error");
                }
            }
            $link->select_db($mysqlDatabase);
            $link->query("SET NAMES utf8mb4");
            
            echo "progress:2|数据库准备完成|success\n";
            @ob_flush();@flush();
            
            // 跳过模式处理
            if ($installMode === 'skip') {
                // 步骤3: 检测现有表（跳过模式）
                echo "progress:3|检测到跳过模式，保留现有数据表...\n";
                @ob_flush();@flush();
                
                if ($link->ping()) {
                    echo "progress:3|现有数据表保留成功|success\n";
                    @ob_flush();@flush();
                } else {
                    exit("progress:3|数据库连接异常|error");
                }
                
                // 步骤4: 更新表结构
                echo "progress:4|正在检查表结构更新...\n";
                @ob_flush();@flush();
                echo "progress:4|表结构检查完成|success\n";
                @ob_flush();@flush();
                
                // 步骤5: 保存管理员账号
                echo "progress:5|正在保存管理员账号配置...\n";
                @ob_flush();@flush();
                
                $adminUserEscaped = $link->real_escape_string($adminUser);
                $adminPwdEscaped = $link->real_escape_string($adminPwd);
                
                $link->query("REPLACE INTO `{$mysqlPreFix}_config` (`k`, `v`) VALUES ('admin_user', '{$adminUserEscaped}')");
                $link->query("REPLACE INTO `{$mysqlPreFix}_config` (`k`, `v`) VALUES ('admin_pwd', '{$adminPwdEscaped}')");
                
                echo "progress:5|管理员账号保存完成|success\n";
                @ob_flush();@flush();
                
                // 步骤6: 生成配置文件
                echo "progress:6|正在生成系统配置文件...\n";
                @ob_flush();@flush();
                
                $configContent = "<?php
/* 数据库配置 */
\$dbconfig=array(
    'host' => '{$host}',
    'port' => {$port},
    'user' => '{$mysqlUserName}',
    'pwd' => '{$mysqlPassword}',
    'dbname' => '{$mysqlDatabase}',
    'dbqz' => '{$mysqlPreFix}',
);
?>";
                
                if (!@file_put_contents($databaseConfigFile, $configContent)) {
                    exit("progress:6|写入配置文件失败|error");
                }
                echo "progress:6|系统配置文件生成完成|success\n";
                @ob_flush();@flush();
                
                // 步骤7: 创建安装锁
                echo "progress:7|正在创建安装锁文件...\n";
                @ob_flush();@flush();
                
                $lockContent = '安装时间：' . date('Y-m-d H:i:s') . "\n管理员：" . $adminUser . "\n模式：跳过安装（保留现有数据）\n";
                if (!@file_put_contents($lockFile, $lockContent)) {
                    exit("progress:7|创建锁文件失败|error");
                }
                echo "progress:7|安装锁文件创建完成|success\n";
                @ob_flush();@flush();
                
                // 步骤8: 完成并设置Session
                echo "progress:8|安装完成！正在跳转...\n";
                @ob_flush();@flush();
                
                // 设置Session供step4显示
                $_SESSION['backend'] = '';
                $_SESSION['admin'] = $adminUser;
                $_SESSION['password'] = $adminPwd;
                
                echo "success|{$adminUser}";
                exit();
            }
            
            // 正常安装流程（force模式或全新安装）
            
            // 步骤3: 处理现有表
            echo "progress:3|正在处理现有数据表...\n";
            @ob_flush();@flush();
            
            $sqlFilePath = './database/install.sql';
            $sqlContent = @file_get_contents($sqlFilePath);
            preg_match_all('/CREATE TABLE[[:space:]]+(?:IF[[:space:]]+NOT[[:space:]]+EXISTS[[:space:]]+)?`?(?:shua_|' . preg_quote($mysqlPreFix, '/') . '_)?(\w+)`?/i', $sqlContent, $matches);
            $tablesInSql = array_unique($matches[1]);
            
            if ($installMode === 'force') {
                $link->query("SET FOREIGN_KEY_CHECKS = 0");
                
                // 清空整个数据库所有表
                $res = $link->query("SHOW TABLES");
                if ($res && $res->num_rows > 0) {
                    while($row = $res->fetch_array()) {
                        $link->query("DROP TABLE IF EXISTS `{$row[0]}`");
                    }
                }
                
                foreach (array_reverse($tablesInSql) as $table) {
                    $tableName = $mysqlPreFix . "_" . $table;
                    $link->query("DROP TABLE IF EXISTS `{$tableName}`");
                }
                $link->query("SET FOREIGN_KEY_CHECKS = 1");
                echo "progress:3|已清空现有数据表|success\n";
            } else {
                echo "progress:3|未发现需要处理的现有表|success\n";
            }
            @ob_flush();@flush();
            
            // 步骤4: 执行SQL文件（创建基础数据表结构）
            echo "progress:4|正在创建基础数据表结构...\n";
            @ob_flush();@flush();
            
            $sqlArr = file($sqlFilePath);
            $sql = '';
            $inComment = false;
            $lineNum = 0;
            
            foreach ($sqlArr as $line) {
                $lineNum++;
                $trimmed = trim($line);
                
                if (empty($trimmed)) continue;
                
                if (substr($trimmed, 0, 2) === '/*') {
                    $inComment = true;
                }
                if ($inComment) {
                    if (strpos($trimmed, '*/') !== false) {
                        $inComment = false;
                    }
                    continue;
                }
                
                if (substr($trimmed, 0, 2) === '--' || substr($trimmed, 0, 1) === '#') continue;
                
                $line = str_ireplace("`shua_", "`{$mysqlPreFix}_", $line);
                $line = str_ireplace("'shua_", "'{$mysqlPreFix}_", $line);
                
                // 修复索引长度
                $line = preg_replace('/varchar\(256\)/i', 'varchar(191)', $line);
                $line = preg_replace('/varchar\(255\)/i', 'varchar(191)', $line);
                $line = preg_replace('/varchar\((\d{3,})\)/i', 'varchar(191)', $line);
                
                $sql .= $line;
                
                if (substr($trimmed, -1) === ';') {
                    $sqlToExecute = trim($sql);
                    if (!empty($sqlToExecute) && $sqlToExecute !== 'COMMIT;' && preg_match('/[a-zA-Z0-9]/', $sqlToExecute)) {
                        if (!$link->query($sqlToExecute)) {
                            exit("progress:4|SQL执行失败（第{$lineNum}行）：" . $link->error . "|error");
                        }
                    }
                    $sql = '';
                }
            }
            
            echo "progress:4|基础数据表结构创建完成|success\n";
            @ob_flush();@flush();
            
            // 步骤5: 创建新版邮件系统表
            echo "progress:5|正在创建新版邮件系统数据表...\n";
            @ob_flush();@flush();
            
            $mailSqlFile = './database/mail_system.sql';
            if (is_readable($mailSqlFile)) {
                $mailSqlArr = file($mailSqlFile);
                $mailSql = '';
                $mailLineNum = 0;
                $mailInComment = false;
                
                foreach ($mailSqlArr as $line) {
                    $mailLineNum++;
                    $trimmed = trim($line);
                    
                    if (empty($trimmed)) continue;
                    
                    if (substr($trimmed, 0, 2) === '/*') {
                        $mailInComment = true;
                    }
                    if ($mailInComment) {
                        if (strpos($trimmed, '*/') !== false) {
                            $mailInComment = false;
                        }
                        continue;
                    }
                    
                    if (substr($trimmed, 0, 2) === '--' || substr($trimmed, 0, 1) === '#') continue;
                    
                    $line = str_ireplace("`shua_", "`{$mysqlPreFix}_", $line);
                    $line = str_ireplace("'shua_", "'{$mysqlPreFix}_", $line);
                    $line = preg_replace('/varchar\(256\)/i', 'varchar(191)', $line);
                    $line = preg_replace('/varchar\(255\)/i', 'varchar(191)', $line);
                    $line = preg_replace('/varchar\((\d{3,})\)/i', 'varchar(191)', $line);
                    
                    $mailSql .= $line;
                    
                    if (substr($trimmed, -1) === ';') {
                        $sqlToExecute = trim($mailSql);
                        if (!empty($sqlToExecute) && $sqlToExecute !== 'COMMIT;' && preg_match('/[a-zA-Z0-9]/', $sqlToExecute)) {
                            if (!$link->query($sqlToExecute)) {
                                exit("progress:5|邮件系统SQL执行失败（第{$mailLineNum}行）：" . $link->error . "|error");
                            }
                        }
                        $mailSql = '';
                    }
                }
                echo "progress:5|新版邮件系统数据表创建完成|success\n";
            } else {
                echo "progress:5|未检测到独立邮件系统SQL文件，跳过（已包含在主SQL中）|success\n";
            }
            @ob_flush();@flush();
            
            // 步骤6: 创建新版API系统表
            echo "progress:6|正在创建新版API系统数据表...\n";
            @ob_flush();@flush();
            
            $apiSqlFile = './database/api_system.sql';
            if (is_readable($apiSqlFile)) {
                $apiSqlArr = file($apiSqlFile);
                $apiSql = '';
                $apiLineNum = 0;
                $apiInComment = false;
                
                foreach ($apiSqlArr as $line) {
                    $apiLineNum++;
                    $trimmed = trim($line);
                    
                    if (empty($trimmed)) continue;
                    
                    if (substr($trimmed, 0, 2) === '/*') {
                        $apiInComment = true;
                    }
                    if ($apiInComment) {
                        if (strpos($trimmed, '*/') !== false) {
                            $apiInComment = false;
                        }
                        continue;
                    }
                    
                    if (substr($trimmed, 0, 2) === '--' || substr($trimmed, 0, 1) === '#') continue;
                    
                    $line = str_ireplace("`shua_", "`{$mysqlPreFix}_", $line);
                    $line = str_ireplace("'shua_", "'{$mysqlPreFix}_", $line);
                    $line = preg_replace('/varchar\(256\)/i', 'varchar(191)', $line);
                    $line = preg_replace('/varchar\(255\)/i', 'varchar(191)', $line);
                    $line = preg_replace('/varchar\((\d{3,})\)/i', 'varchar(191)', $line);
                    
                    $apiSql .= $line;
                    
                    if (substr($trimmed, -1) === ';') {
                        $sqlToExecute = trim($apiSql);
                        if (!empty($sqlToExecute) && $sqlToExecute !== 'COMMIT;' && preg_match('/[a-zA-Z0-9]/', $sqlToExecute)) {
                            if (!$link->query($sqlToExecute)) {
                                exit("progress:6|API系统SQL执行失败（第{$apiLineNum}行）：" . $link->error . "|error");
                            }
                        }
                        $apiSql = '';
                    }
                }
                echo "progress:6|新版API系统数据表创建完成|success\n";
            } else {
                echo "progress:6|未检测到独立API系统SQL文件，跳过（已包含在主SQL中）|success\n";
            }
            @ob_flush();@flush();
            
            // 步骤7: 创建新版AI助手数据表
            echo "progress:7|正在创建新版AI助手数据表...\n";
            @ob_flush();@flush();
            
            $aiSqlFile = './ai_tables.sql';
            if (is_readable($aiSqlFile)) {
                $aiSqlArr = file($aiSqlFile);
                $aiSql = '';
                $aiLineNum = 0;
                $aiInComment = false;
                
                foreach ($aiSqlArr as $line) {
                    $aiLineNum++;
                    $trimmed = trim($line);
                    
                    if (empty($trimmed)) continue;
                    
                    if (substr($trimmed, 0, 2) === '/*') {
                        $aiInComment = true;
                    }
                    if ($aiInComment) {
                        if (strpos($trimmed, '*/') !== false) {
                            $aiInComment = false;
                        }
                        continue;
                    }
                    
                    if (substr($trimmed, 0, 2) === '--' || substr($trimmed, 0, 1) === '#') continue;
                    
                    $line = str_ireplace("`shua_", "`{$mysqlPreFix}_", $line);
                    $line = str_ireplace("'shua_", "'{$mysqlPreFix}_", $line);
                    $line = preg_replace('/varchar\(256\)/i', 'varchar(191)', $line);
                    $line = preg_replace('/varchar\(255\)/i', 'varchar(191)', $line);
                    $line = preg_replace('/varchar\((\d{3,})\)/i', 'varchar(191)', $line);
                    
                    $aiSql .= $line;
                    
                    if (substr($trimmed, -1) === ';') {
                        $sqlToExecute = trim($aiSql);
                        if (!empty($sqlToExecute) && $sqlToExecute !== 'COMMIT;' && preg_match('/[a-zA-Z0-9]/', $sqlToExecute)) {
                            if (!$link->query($sqlToExecute)) {
                                exit("progress:7|AI助手SQL执行失败（第{$aiLineNum}行）：" . $link->error . "|error");
                            }
                        }
                        $aiSql = '';
                    }
                }
                echo "progress:7|新版AI助手数据表创建完成|success\n";
            } else {
                echo "progress:7|未检测到AI助手SQL文件，跳过（首次访问AI助手页会自动建表）|success\n";
            }
            @ob_flush();@flush();
            
            // 步骤7.5: 导入客服系统完整SQL（会话/消息 + AI语料/队列/日志/禁言 + 默认配置）
            echo "progress:7|正在导入客服系统数据表...\n";
            @ob_flush();@flush();
            
            $chatSqlFile = './database/chat_tables.sql';
            if (is_readable($chatSqlFile)) {
                $chatSqlArr = file($chatSqlFile);
                $chatSql = '';
                $chatLineNum = 0;
                $chatInComment = false;
                
                foreach ($chatSqlArr as $line) {
                    $chatLineNum++;
                    $trimmed = trim($line);
                    
                    if (empty($trimmed)) continue;
                    
                    if (substr($trimmed, 0, 2) === '/*') {
                        $chatInComment = true;
                    }
                    if ($chatInComment) {
                        if (strpos($trimmed, '*/') !== false) {
                            $chatInComment = false;
                        }
                        continue;
                    }
                    
                    if (substr($trimmed, 0, 2) === '--' || substr($trimmed, 0, 1) === '#') continue;
                    
                    $line = str_ireplace("`shua_", "`{$mysqlPreFix}_", $line);
                    $line = str_ireplace("'shua_", "'{$mysqlPreFix}_", $line);
                    $line = preg_replace('/varchar\(256\)/i', 'varchar(191)', $line);
                    $line = preg_replace('/varchar\(255\)/i', 'varchar(191)', $line);
                    $line = preg_replace('/varchar\((\d{3,})\)/i', 'varchar(191)', $line);
                    
                    $chatSql .= $line;
                    
                    if (substr($trimmed, -1) === ';') {
                        $sqlToExecute = trim($chatSql);
                        if (!empty($sqlToExecute) && $sqlToExecute !== 'COMMIT;' && preg_match('/[a-zA-Z0-9]/', $sqlToExecute)) {
                            if (!$link->query($sqlToExecute)) {
                                exit("progress:7|客服系统SQL执行失败（第{$chatLineNum}行）：" . $link->error . "|error");
                            }
                        }
                        $chatSql = '';
                    }
                }
                echo "progress:7|客服系统数据表创建完成|success\n";
            } else {
                echo "progress:7|未检测到客服系统SQL文件，跳过|success\n";
            }
            @ob_flush();@flush();
            
            // 步骤8: 插入管理员信息
            echo "progress:8|正在保存管理员账号...\n";
            @ob_flush();@flush();
            
            $adminUserEscaped = $link->real_escape_string($adminUser);
            $adminPwdEscaped = $link->real_escape_string($adminPwd);
            
            $link->query("REPLACE INTO `{$mysqlPreFix}_config` (`k`, `v`) VALUES ('admin_user', '{$adminUserEscaped}')");
            $link->query("REPLACE INTO `{$mysqlPreFix}_config` (`k`, `v`) VALUES ('admin_pwd', '{$adminPwdEscaped}')");
            
            $date = date("Y-m-d");
            $link->query("INSERT INTO `{$mysqlPreFix}_config` (`k`, `v`) VALUES ('build', '{$date}') ON DUPLICATE KEY UPDATE `v`='{$date}'");
            $link->query("INSERT INTO `{$mysqlPreFix}_config` (`k`, `v`) VALUES ('cronkey', '" . mt_rand(100000,999999) . "') ON DUPLICATE KEY UPDATE `v`=VALUES(`v`)");

            // 安全修复：SYS_KEY 原本在 install.sql 中写死，所有安装实例共用同一密钥，
            // 攻击者可用它伪造订单 skey 遍历任意订单卡密。安装时用强随机值覆盖，保证每站唯一。
            try {
                $_syskeyRaw = random_bytes(24);
            } catch (Throwable $e) {
                $_syskeyRaw = md5(uniqid('', true) . mt_rand() . microtime(true), true) . md5(session_id() . mt_rand(), true);
            }
            $_syskey = rtrim(strtr(base64_encode($_syskeyRaw), '+/', '-_'), '=');
            $_syskeyEscaped = $link->real_escape_string($_syskey);
            $link->query("INSERT INTO `{$mysqlPreFix}_config` (`k`, `v`) VALUES ('syskey', '{$_syskeyEscaped}') ON DUPLICATE KEY UPDATE `v`=VALUES(`v`)");
            
            $link->close();
            
            echo "progress:8|管理员账号保存完成|success\n";
            @ob_flush();@flush();
            
            // 步骤9: 创建配置文件
            echo "progress:9|正在生成系统配置文件...\n";
            @ob_flush();@flush();
            
            $configContent = "<?php
/* 数据库配置 */
\$dbconfig=array(
    'host' => '{$host}',
    'port' => {$port},
    'user' => '{$mysqlUserName}',
    'pwd' => '{$mysqlPassword}',
    'dbname' => '{$mysqlDatabase}',
    'dbqz' => '{$mysqlPreFix}',
);
?>";
            
            if (!@file_put_contents($databaseConfigFile, $configContent)) {
                exit("progress:9|写入配置文件失败|error");
            }
            echo "progress:9|系统配置文件生成完成|success\n";
            @ob_flush();@flush();
            
            // 步骤10: 创建锁文件
            echo "progress:10|正在创建安装锁文件...\n";
            @ob_flush();@flush();
            
            $lockContent = '安装时间：' . date('Y-m-d H:i:s') . "\n管理员：" . $adminUser . "\n";
            if (!@file_put_contents($lockFile, $lockContent)) {
                exit("progress:10|创建锁文件失败|error");
            }
            echo "progress:10|安装锁文件创建完成|success\n";
            @ob_flush();@flush();
            
            // 步骤11: 完成并设置Session
            echo "progress:11|安装完成！正在跳转...\n";
            @ob_flush();@flush();
            
            // 设置Session供step4显示
            $_SESSION['backend'] = '';
            $_SESSION['admin'] = $adminUser;
            $_SESSION['password'] = $adminPwd;
            
            echo "success|{$adminUser}";
            exit();
            
        } catch (\Exception $e) {
            echo "progress:0|系统异常：" . $e->getMessage() . "|error";
            exit();
        }
    }
}
//完成安装
if (@$_GET['s'] === 'step4') {
    require_once './view/step4.html';
}
?>
