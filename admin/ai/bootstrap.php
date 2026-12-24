<?php

if(!defined('AI_TABLES_VER')) define('AI_TABLES_VER', 2);

function ai_ensure_tables() {
    global $DB;
    
    static $done = false;
    if($done) return true;

    
    $flagDir  = dirname(dirname(__DIR__)) . '/includes/cache';      
    $flagFile = $flagDir . '/ai_tables_' . AI_TABLES_VER . '.flag';
    if(is_dir($flagDir) && file_exists($flagFile) && (time() - @filemtime($flagFile)) < 600) {
        $done = true;
        return true;
    }

    $tables = $DB->getAll("SHOW TABLES LIKE 'shua_ai_%'");
    $existing = array();
    foreach($tables as $t) { $existing[] = array_values($t)[0]; }

    
    $need = array('shua_ai_session', 'shua_ai_conversations', 'shua_ai_hist_msgs', 'shua_ai_audit');
    $missing = array();
    foreach($need as $n) { if(!in_array($n, $existing)) $missing[] = $n; }
    if(empty($missing)) {
        @touch($flagFile);
        $done = true;
        return true;
    }

    $__ai_check_done = function() use (&$done, $flagFile) {
        $done = true;
        @touch($flagFile);
    };

    if(!in_array('shua_ai_chat', $existing)) {
        $DB->query("CREATE TABLE `shua_ai_chat` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `zid` int(11) NOT NULL DEFAULT 0,
            `admin_user` varchar(50) NOT NULL,
            `role` varchar(10) NOT NULL,
            `content` text,
            `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`), KEY `zid` (`zid`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }
    if(!in_array('shua_ai_session', $existing)) {
        $DB->query("CREATE TABLE `shua_ai_session` (
            `session_id` varchar(64) NOT NULL,
            `zid` int(11) NOT NULL DEFAULT 0,
            `admin_user` varchar(50) NOT NULL,
            `messages` mediumtext,
            `pending_plan` text,
            `ai_state` text,
            `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`session_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }
    if(!in_array('shua_ai_conversations', $existing)) {
        $DB->query("CREATE TABLE `shua_ai_conversations` (
            `session_id` varchar(64) NOT NULL,
            `zid` int(11) NOT NULL DEFAULT 0,
            `admin_user` varchar(50) NOT NULL,
            `title` varchar(255) NOT NULL DEFAULT '',
            `model` varchar(32) NOT NULL DEFAULT 'kimi',
            `msg_count` int(11) NOT NULL DEFAULT 0,
            `is_top` tinyint(1) NOT NULL DEFAULT 0,
            `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`session_id`), KEY `zid` (`zid`),
            KEY `idx_owner` (`zid`, `admin_user`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }
    
    if(in_array('shua_ai_conversations', $existing)) {
        $cols = $DB->getAll("SHOW COLUMNS FROM shua_ai_conversations LIKE 'is_top'");
        if(!$cols) { $DB->query("ALTER TABLE shua_ai_conversations ADD COLUMN `is_top` tinyint(1) NOT NULL DEFAULT 0 AFTER `msg_count`"); }
        $idx = $DB->getAll("SHOW INDEX FROM shua_ai_conversations WHERE Key_name='idx_owner'");
        if(!$idx) { $DB->query("ALTER TABLE shua_ai_conversations ADD INDEX idx_owner (`zid`, `admin_user`)"); }
    }
    
    
    if(!in_array('shua_ai_hist_msgs', $existing)) {
        $DB->query("CREATE TABLE `shua_ai_hist_msgs` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `session_id` varchar(64) NOT NULL DEFAULT '',
            `zid` int(11) NOT NULL DEFAULT 0,
            `admin_user` varchar(64) NOT NULL DEFAULT '',
            `role` varchar(16) NOT NULL DEFAULT '',
            `content` mediumtext NULL,
            `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_sid` (`session_id`),
            KEY `idx_owner` (`zid`, `admin_user`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    if(!in_array('shua_ai_audit', $existing)) {
        $DB->query("CREATE TABLE `shua_ai_audit` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `session_id` varchar(64) NOT NULL DEFAULT '',
            `zid` int(11) NOT NULL DEFAULT 0,
            `admin_user` varchar(50) NOT NULL,
            `user_said` text,
            `tool` varchar(30) NOT NULL,
            `target` text,
            `result` varchar(20) NOT NULL,
            `detail` text,
            `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`), KEY `zid` (`zid`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    } else {
        
        try {
            $cols = $DB->getAll("SHOW COLUMNS FROM shua_ai_audit");
            $colNames = array();
            foreach($cols as $col) { $colNames[] = $col['Field']; }
            if(!in_array('session_id', $colNames)) {
                $DB->query("ALTER TABLE shua_ai_audit ADD COLUMN `session_id` varchar(64) NOT NULL DEFAULT '' AFTER `id`");
            }
        } catch(Exception $e) { error_log('ai_ensure_tables alter failed: ' . $e->getMessage()); }
    }

    
    $checkCols = array(
        'shua_ai_session' => array(
            'messages' => "ALTER TABLE shua_ai_session ADD COLUMN `messages` mediumtext NULL",
            'ai_state' => "ALTER TABLE shua_ai_session ADD COLUMN `ai_state` text NULL",
        ),
        'shua_ai_chat' => array(),
    );
    foreach($checkCols as $t => $defs) {
        if(!in_array($t, $existing)) continue;
        try {
            $cols = $DB->getAll("SHOW COLUMNS FROM $t");
            $colNames = array();
            foreach($cols as $col) { $colNames[] = $col['Field']; }
            foreach($defs as $col => $ddl) {
                if(!in_array($col, $colNames)) { $DB->query($ddl); }
            }
        } catch(Exception $e) { error_log('ai_ensure_tables cols failed: ' . $e->getMessage()); }
    }

    
    if(in_array('shua_ai_audit', $existing)) {
        try {
            $idx = $DB->getAll("SHOW INDEX FROM shua_ai_audit WHERE Key_name='idx_created'");
            if(empty($idx)) { $DB->query("ALTER TABLE shua_ai_audit ADD INDEX `idx_created` (`created_at`)"); }
        } catch(Exception $e) {}
    }

    
    if(isset($__ai_check_done)) $__ai_check_done();
}


function ai_cleanup($days = 7) {
    global $DB;
    $days = max(1, intval($days));
    $r = array('sessions' => 0, 'audits' => 0, 'expired_plans' => 0);
    
    
    
    try {
        $n = $DB->getColumn("SELECT COUNT(*) FROM shua_ai_session WHERE updated_at < DATE_SUB(NOW(), INTERVAL :__cs0 DAY)",array(':__cs0' => $days));
        $r['sessions'] = intval($n);
        if($r['sessions'] > 0) {
            $DB->exec("DELETE FROM shua_ai_session WHERE updated_at < DATE_SUB(NOW(), INTERVAL :__cs0 DAY)",array(':__cs0' => $days));
        }
    } catch(Exception $e) { error_log('ai_cleanup sessions: ' . $e->getMessage()); }
    try {
        $n = $DB->getColumn("SELECT COUNT(*) FROM shua_ai_audit WHERE created_at < DATE_SUB(NOW(), INTERVAL :__cs0 DAY)",array(':__cs0' => $days));
        $r['audits'] = intval($n);
        if($r['audits'] > 0) {
            $DB->exec("DELETE FROM shua_ai_audit WHERE created_at < DATE_SUB(NOW(), INTERVAL :__cs0 DAY)",array(':__cs0' => $days));
        }
    } catch(Exception $e) { error_log('ai_cleanup audits: ' . $e->getMessage()); }
    try {
        $rows = $DB->getAll("SELECT session_id, pending_plan FROM shua_ai_session WHERE pending_plan IS NOT NULL AND pending_plan <> '' AND updated_at < DATE_SUB(NOW(), INTERVAL 24 HOUR)");
        foreach($rows as $row) {
            $pd = json_decode($row['pending_plan'], true);
            if(is_array($pd) && ($pd['status'] ?? '') === 'pending') {
                $DB->exec("UPDATE shua_ai_session SET pending_plan=NULL WHERE session_id=:s", array(':s' => $row['session_id']));
                $r['expired_plans']++;
            }
        }
    } catch(Exception $e) { error_log('ai_cleanup plans: ' . $e->getMessage()); }
    return $r;
}


function ai_check_login() {
    global $islogin, $conf, $DB, $password_hash, $adminuserrow;
    if (isset($islogin) && $islogin == 1) return true;

    $admin_token = isset($_SESSION['admin_token']) ? $_SESSION['admin_token'] : (isset($_COOKIE['admin_token_backup']) ? $_COOKIE['admin_token_backup'] : null);
    if (!$admin_token) return false;
    $token = authcode(daddslashes($admin_token), 'DECODE', SYS_KEY);
    if (empty($token)) return false;
    list($admintypeid, $user, $sid, $time) = explode("\t", $token);
    if ($time <= time()) return false;
    if ($admintypeid == '1') {
        $row = $DB->getRow("SELECT * FROM pre_account WHERE id='" . intval($user) . "' LIMIT 1");
        if (!$row) return false;
        $adminuserrow = $row;
        return (md5($row['username'] . $row['password'] . $password_hash) === $sid && $row['active'] == 1);
    } else {
        return (md5($conf['admin_user'] . $conf['admin_pwd'] . $password_hash) === $sid);
    }
}
