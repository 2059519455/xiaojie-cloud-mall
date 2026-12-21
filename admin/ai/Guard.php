<?php

if(!defined('AI_GUARD')) exit('Access Denied');

class AiGuard {

    
    public static function stripComments($sql) {
        $s = $sql;
        
        $s = preg_replace('#/\*[^*]*\*+(?:[^/*][^*]*\*+)*/#s', ' ', $s);
        
        $s = preg_replace('/(?:--[ \t\r\n]|--$|\#)[^\n]*/', ' ', $s);
        
        $s = preg_replace('/\s+/', ' ', $s);
        return $s;
    }

    
    public static function isReadonlySql($sql) {
        $sql = trim($sql);
        if(strlen($sql) > 2000) return false;
        
        $sql2 = rtrim($sql, "; \t\n\r");
        if(strpos($sql2, ';') !== false) return false;
        
        $banned = array('into outfile', 'into dumpfile', 'load_file', 'load data', 'grant ', 'revoke ', 'set password', 'alter user', 'create user', 'drop user', 'shutdown',
                        'information_schema', 'mysql.', 'benchmark', 'sleep(');
        $lower = strtolower(self::stripComments($sql2));
        foreach($banned as $b) {
            if(strpos($lower, $b) !== false) return false;
        }
        if(preg_match('/^(select|show|desc|describe|explain)\s/i', $sql2)) return true;
        return false;
    }

    
    public static function isWriteSql($sql) {
        $sql = trim($sql);
        if(strlen($sql) > 3000) return false;
        $sql2 = rtrim($sql, "; \t\n\r");
        if(strpos($sql2, ';') !== false) return false;
        $banned = array('into outfile', 'into dumpfile', 'load_file', 'union', 'information_schema', 'benchmark', 'sleep(');
        $lower = strtolower(self::stripComments($sql2));
        foreach($banned as $b) {
            if(strpos($lower, $b) !== false) return false;
        }
        if(preg_match('/^(insert|update|delete|replace)\s/i', $sql2)) return true;
        return false;
    }

    
    public static function isDeleteSql($sql) {
        return preg_match('/^\s*delete\s/i', trim($sql)) ? true : false;
    }

    
    public static function isSensitiveCol($col) {
        return preg_match('/(pwd|passwd|password|^pass$|secret|api_?key|token)/i', $col) ? true : false;
    }
    public static function maskSensitiveRows($rows) {
        if(!is_array($rows) || empty($rows)) return $rows;
        foreach($rows as &$row) {
            if(!is_array($row)) continue;
            foreach($row as $k => $v) {
                if(self::isSensitiveCol($k) && $v !== null && $v !== '') {
                    $row[$k] = '******';
                }
            }
        }
        unset($row);
        return $rows;
    }

    
    public static function writeUsed($sessionId) {
        global $DB;
        try {
            $n = $DB->getColumn("SELECT COUNT(*) FROM shua_ai_audit WHERE session_id=:s AND tool IN ('execute','db_count_affected') AND result='success' AND created_at > DATE_SUB(NOW(), INTERVAL 1 MINUTE)", array(':s' => $sessionId));
            return intval($n);
        } catch(Exception $e) {
            error_log('ai writeUsed error: ' . $e->getMessage());
            return 0;
        }
    }

    public static function rateLimit($sessionId, $pending = 1) {
        $limit = 20;
        $used = self::writeUsed($sessionId);
        
        if($pending > $limit) return false;
        return ($used + $pending) <= $limit;
    }

    
    public static function rateLimitDryRun($sessionId) {
        global $DB;
        try {
            $n = $DB->getColumn("SELECT COUNT(*) FROM shua_ai_audit WHERE session_id=:s AND tool='db_count_affected' AND created_at > DATE_SUB(NOW(), INTERVAL 1 MINUTE)", array(':s' => $sessionId));
            return intval($n) < 60;
        } catch(Exception $e) {
            error_log('ai rateLimitDryRun error: ' . $e->getMessage());
            return true;
        }
    }

    
    public static function audit($sessionId, $adminUser, $userSaid, $tool, $target, $result, $detail = '') {
        global $DB;
        try {
            $DB->exec("INSERT INTO shua_ai_audit (session_id, admin_user, user_said, tool, target, result, detail, created_at) VALUES (:s, :a, :u, :t, :tg, :r, :d, NOW())", array(
                ':s' => $sessionId, ':a' => $adminUser, ':u' => mb_substr($userSaid, 0, 500),
                ':t' => $tool, ':tg' => mb_substr($target, 0, 1000), ':r' => $result, ':d' => mb_substr($detail, 0, 1000)
            ));
        } catch(Exception $e) {
            error_log('AI audit error: ' . $e->getMessage());
        }
    }

    
    public static function makeToken() {
        return bin2hex(random_bytes(16));
    }
}
