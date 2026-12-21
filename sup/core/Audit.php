<?php
namespace sup;

// 供货商操作审计（全新）
class Audit
{
    public static function log($sid, $action, $content = '', $ip = '')
    {
        global $DB;
        if (!$ip) $ip = isset($GLOBALS['clientip']) ? $GLOBALS['clientip'] : '';
        return $DB->exec('INSERT INTO pre_supplier_log (sid,action,content,ip,addtime) VALUES (:sid,:action,:content,:ip,NOW())',
            array(':sid' => intval($sid), ':action' => $action, ':content' => $content, ':ip' => $ip));
    }
}
