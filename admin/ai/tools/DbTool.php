<?php

if(!defined('AI_GUARD')) exit('Access Denied');

class DbTool {

    
    public static function listTables() {
        global $DB;
        $rows = $DB->getAll("SHOW TABLES");
        $tables = array();
        foreach($rows as $row) {
            $tables[] = array_values($row)[0];
            if(count($tables) >= 200) break;
        }
        return array('ok' => true, 'data' => $tables, 'msg' => '共 ' . count($tables) . ' 张表');
    }

    
    public static function describe($table) {
        global $DB;
        if(!preg_match('/^[a-zA-Z0-9_]+$/', $table)) {
            return array('ok' => false, 'data' => null, 'msg' => '非法的表名');
        }
        $rows = $DB->getAll("SHOW FULL COLUMNS FROM `$table`");
        if(!$rows) return array('ok' => false, 'data' => null, 'msg' => '表不存在或无字段');
        $cols = array();
        foreach($rows as $r) {
            $cols[] = $r['Field'] . ' | ' . $r['Type'] . ($r['Comment'] ? ' | ' . $r['Comment'] : '');
        }
        return array('ok' => true, 'data' => $cols, 'msg' => '共 ' . count($cols) . ' 个字段');
    }

    
    public static function select($sql) {
        global $DB;
        $sql = trim($sql);
        if(!AiGuard::isReadonlySql($sql)) {
            return array('ok' => false, 'data' => null, 'msg' => '仅允许 SELECT/SHOW/DESC/EXPLAIN 单条语句');
        }
        
        if(preg_match('/^\s*select\s/i', $sql) && !preg_match('/\blimit\s+\d+/i', $sql)) {
            $sql = rtrim($sql, "; \t\n\r") . ' LIMIT 200';
        }
        try {
            $rows = $DB->getAll($sql);
        } catch(Exception $e) {
            return array('ok' => false, 'data' => null, 'msg' => '查询失败：' . $e->getMessage());
        }
        if(!is_array($rows)) $rows = array();
        
        $rows = AiGuard::maskSensitiveRows($rows);
        
        $truncated = false;
        if(count($rows) > 200) { $rows = array_slice($rows, 0, 200); $truncated = true; }
        return array('ok' => true, 'data' => $rows, 'msg' => '查询到 ' . count($rows) . ' 行' . ($truncated ? '（已截断，请用更精确的条件）' : ''));
    }

    
    public static function firstTable($sql) {
        $s = trim($sql);
        if(!preg_match('/^(insert|replace)\s+into\s+`?([a-zA-Z0-9_]+)`?/i', $s, $m)) {
            if(!preg_match('/^update\s+`?([a-zA-Z0-9_]+)`?/i', $s, $m)) {
                if(!preg_match('/^delete\s+from\s+`?([a-zA-Z0-9_]+)`?/i', $s, $m)) {
                    return '';
                }
            }
        }
        return isset($m[1]) ? $m[1] : '';
    }

    
    public static function tableEngine($table) {
        global $DB;
        if($table === '' || !preg_match('/^[a-zA-Z0-9_]+$/', $table)) return '';
        try {
            $eng = $DB->getColumn("SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=:t LIMIT 1", array(':t' => $table));
            return $eng ? strval($eng) : '';
        } catch(Exception $e) {
            return '';
        }
    }

    
    public static function countAffected($sqlTemplate, $itemId = null, $sessionId = '') {
        global $DB;
        $sql = trim($sqlTemplate);
        if(!AiGuard::isWriteSql($sql)) {
            return array('ok' => false, 'data' => null, 'msg' => '仅允许 INSERT/UPDATE/DELETE/REPLACE 单条语句');
        }
        
        if($sessionId !== '' && !AiGuard::rateLimitDryRun($sessionId)) {
            return array('ok' => false, 'data' => null, 'msg' => '预演过于频繁（每分钟上限60次），请稍后再试');
        }
        if($itemId !== null && strpos($sql, '{{id}}') !== false) {
            $sql = str_replace('{{id}}', intval($itemId), $sql);
        }
        
        $tbl = self::firstTable($sql);
        $engine = self::tableEngine($tbl);
        if($engine !== '' && strcasecmp($engine, 'InnoDB') !== 0) {
            return array('ok' => false, 'data' => null,
                'msg' => '无法安全预演：表 ' . $tbl . ' 的引擎为 ' . $engine . '，不支持事务回滚。请先将表转为 InnoDB（ALTER TABLE ' . $tbl . ' ENGINE=InnoDB），或直接生成计划由管理员确认执行。');
        }
        try {
            $DB->query("START TRANSACTION");
            $DB->query($sql);
            $cnt = $DB->getAll("SELECT ROW_COUNT() AS n");
            $DB->query("ROLLBACK");
            $n = isset($cnt[0]['n']) ? intval($cnt[0]['n']) : 0;
            return array('ok' => true, 'data' => $n, 'msg' => '将影响 ' . $n . ' 行');
        } catch(Exception $e) {
            try { $DB->query("ROLLBACK"); } catch(Exception $e2) {}
            return array('ok' => false, 'data' => null, 'msg' => '预演失败：' . $e->getMessage());
        }
    }

    
    public static function execute($sqlTemplate, $itemId = null) {
        global $DB;
        $sql = trim($sqlTemplate);
        if(!AiGuard::isWriteSql($sql)) {
            return array('ok' => false, 'data' => null, 'msg' => '仅允许 INSERT/UPDATE/DELETE/REPLACE 单条语句');
        }
        if($itemId !== null && strpos($sql, '{{id}}') !== false) {
            $sql = str_replace('{{id}}', intval($itemId), $sql);
        }
        try {
            $DB->exec($sql);
            $n = 0;
            try { $n = $DB->pdo->lastInsertId(); } catch (\Throwable $e) { $n = 0; }
            return array('ok' => true, 'data' => $n, 'msg' => '执行成功');
        } catch(Exception $e) {
            return array('ok' => false, 'data' => null, 'msg' => '执行失败：' . $e->getMessage());
        }
    }

    
    public static function executeAll($jobs) {
        global $DB;
        $results = array();
        $engine = '';
        try {
            $engines = $DB->getAll("SELECT DISTINCT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()");
            foreach($engines as $eg) { $engine .= ($eg['ENGINE'] ?: '') . ','; }
        } catch(Exception $e) {}
        $myisam = (stripos($engine, 'MyISAM') !== false);

        try {
            $DB->query("START TRANSACTION");
            foreach($jobs as $job) {
                $sql = trim($job['sql']);
                if(!AiGuard::isWriteSql($sql)) {
                    throw new Exception('计划SQL未通过安全校验（仅允许 INSERT/UPDATE/DELETE/REPLACE 单条）');
                }
                try {
                    $DB->exec($sql);
                    $results[] = array('tag' => $job['tag'], 'ok' => true, 'msg' => '执行成功');
                } catch(Exception $e) {
                    $results[] = array('tag' => $job['tag'], 'ok' => false, 'msg' => $e->getMessage());
                    throw new Exception($job['tag'] . ' 执行失败：' . $e->getMessage());
                }
            }
            $DB->query("COMMIT");
            return array('ok' => true, 'results' => $results, 'msg' => $myisam ? '已执行（注意：库中含 MyISAM 表，事务回滚对它们不生效）' : '已执行');
        } catch(Exception $e) {
            try { $DB->query("ROLLBACK"); } catch(Exception $e2) {}
            return array('ok' => false, 'results' => $results, 'msg' => ($myisam ? '执行失败（MyISAM 表无法回滚，部分语句可能已生效，请人工核对！）：' : '已整体回滚：') . $e->getMessage());
        }
    }
}
