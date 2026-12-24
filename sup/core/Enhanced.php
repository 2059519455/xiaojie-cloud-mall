<?php
namespace sup;

// 供货商增强底层（结构重写新增）
class Enhanced
{
        // 供货商可自主设置的通知场景（to=supplier）
    public static function prefScenes()
    {
        $out = array();
        if (class_exists('\\lib\\NotifyCenter')) {
            foreach (\lib\NotifyCenter::scenes() as $k => $def) {
                if (isset($def['to']) && $def['to'] === 'supplier') {
                    $out[$k] = $def;
                }
            }
        }
        return $out;
    }

        // 供货商「通知偏好设置页」可自主开关的场景
    public static function prefScenesForSetting()
    {
        $scenes = self::prefScenes();
        unset($scenes['sup_register']);
        return $scenes;
    }

        // 读取供货商通知偏好：scene => array('sms'=>0/1,'mail'=>0/1,'msg'=>0/1)
    public static function pref($sid)
    {
        global $DB;
        $raw = $DB->getColumn('SELECT notify_pref FROM pre_supplier WHERE sid=:sid LIMIT 1', array(':sid' => intval($sid)));
        $pref = $raw ? json_decode($raw, true) : array();
        return is_array($pref) ? $pref : array();
    }

        // 保存供货商通知偏好（只保留已定义场景的合法通道）
    public static function savePref($sid, $post)
    {
        global $DB;
        $scenes = self::prefScenesForSetting();
        $out = array();
        foreach ($scenes as $scene => $def) {
            $row = array();
            foreach (array('sms', 'mail', 'msg') as $ch) {
                // 后台关闭的通道强制写0，防止构造请求绕过前端置灰
                $on = !empty($post[$scene . '_' . $ch]) ? 1 : 0;
                if (class_exists('\\lib\\NotifyCenter', false) && !\lib\NotifyCenter::channelEnabled($scene, $ch)) $on = 0;
                $row[$ch] = $on;
            }
            $out[$scene] = $row;
        }
        $json = json_encode($out, JSON_UNESCAPED_UNICODE);
        return $DB->exec('UPDATE pre_supplier SET notify_pref=:p WHERE sid=:sid',
            array(':p' => $json, ':sid' => intval($sid))) !== false;
    }

        // 供货商是否开启某场景某通道：偏好优先，未设置则用场景默认。
    // 返回 1/0；偏好里该场景存在即完全以偏好为准。
    public static function channelOn($sid, $scene, $channel)
    {
        $pref = self::pref($sid);
        if (isset($pref[$scene]) && is_array($pref[$scene])) {
            return !empty($pref[$scene][$channel]) ? 1 : 0;
        }
        $defs = self::prefScenes();
        return isset($defs[$scene][$channel]) ? intval($defs[$scene][$channel]) : 0;
    }

        // 库存预警阈值（0=关闭）
    public static function warnThreshold($sid)
    {
        global $DB;
        return max(0, intval($DB->getColumn('SELECT stock_warn FROM pre_supplier WHERE sid=:sid LIMIT 1', array(':sid' => intval($sid)))));
    }

    public static function setWarnThreshold($sid, $n)
    {
        global $DB;
        $n = max(0, min(99999, intval($n)));
        return $DB->exec('UPDATE pre_supplier SET stock_warn=:n WHERE sid=:sid',
            array(':n' => $n, ':sid' => intval($sid))) !== false;
    }

    // 库存预警通知间隔（分钟）：0=仅一次直到库存恢复；>0=间隔分钟
    public static function warnInterval($sid)
    {
        global $DB;
        return max(0, intval($DB->getColumn('SELECT stock_warn_interval FROM pre_supplier WHERE sid=:sid LIMIT 1', array(':sid' => intval($sid)))));
    }

    public static function setWarnInterval($sid, $n)
    {
        global $DB;
        $n = intval($n);
        // 允许：0(仅一次) / 60 / 180 / 360 / 720 / 1440 / 10080；其它归入1440
        $allow = array(0, 30, 60, 180, 360, 720, 1440, 10080);
        if (!in_array($n, $allow, true)) $n = 1440;
        return $DB->exec('UPDATE pre_supplier SET stock_warn_interval=:n WHERE sid=:sid',
            array(':n' => $n, ':sid' => intval($sid))) !== false;
    }

        // 库存预警商品列表（全部发卡商品，按未售出卡密数）
    public static function stockAlerts($sid, $limit = 50)
    {
        global $DB;
        $sid = intval($sid);
        $warn = self::warnThreshold($sid);
        if ($warn <= 0) return array();
        $sql = 'SELECT a.tid,a.name,a.sort,
                (SELECT count(*) FROM pre_faka b WHERE b.tid=a.tid AND b.sid=' . $sid . ' AND b.orderid=0) AS leftcount
                FROM pre_tools a
                WHERE a.goods_sid=:sid AND a.is_curl=4 AND a.audit_status=1
                HAVING leftcount <= :warn
                ORDER BY leftcount ASC, a.sort ASC LIMIT ' . max(1, min(100, intval($limit)));
        return $DB->getAll($sql, array(':sid' => $sid, ':warn' => $warn));
    }

        // 在售商品数 / 卡密库存总数（看板用）
    public static function goodsSummary($sid)
    {
        global $DB;
        $sid = intval($sid);
        $onsale = intval($DB->getColumn('SELECT count(*) FROM pre_tools WHERE goods_sid=:sid AND close=0 AND audit_status=1', array(':sid' => $sid)));
        $stock = intval($DB->getColumn('SELECT count(*) FROM pre_faka WHERE sid=:sid AND orderid=0', array(':sid' => $sid)));
        $sold = intval($DB->getColumn('SELECT count(*) FROM pre_faka WHERE sid=:sid AND orderid<>0', array(':sid' => $sid)));
        $pending = intval($DB->getColumn('SELECT count(*) FROM pre_tools WHERE goods_sid=:sid AND audit_status=0', array(':sid' => $sid)));
        return array('onsale' => $onsale, 'stock' => $stock, 'sold' => $sold, 'pending' => $pending);
    }

        // 首页数据工作台聚合
    public static function dashboard($sid)
    {
        global $DB;
        $sid = intval($sid);
        $row = $DB->getRow('SELECT rmb,bond,stock_warn FROM pre_supplier WHERE sid=:sid LIMIT 1', array(':sid' => $sid));
        $stats = Money::stats($sid);
        $gs = self::goodsSummary($sid);
        $alerts = self::stockAlerts($sid, 8);
        // 最近资金流水
        $logs = Money::logs($sid, 6);
        // 最近提现状态
        $withdraw = Money::withdrawLogs($sid, 5);
        // 未读消息
        $prefUnread = 0;
        $p = \sup\Auth::row();
        if ($p) {
            if ($p['power'] == 2) $mt = '0,2,4';
            elseif ($p['power'] == 1) $mt = '0,2,3';
            else $mt = '0,1';
            $read = array_filter(explode(',', (string)$p['msgread']));
            $rs = $DB->query("SELECT id FROM pre_message WHERE type IN ($mt) AND active=1 AND touid=0 ORDER BY id DESC LIMIT 50");
            while ($r = $rs->fetch()) { if (!in_array($r['id'], $read)) $prefUnread++; }
        }
        return array(
            'rmb' => round(floatval(isset($row['rmb']) ? $row['rmb'] : 0), 2),
            'bond' => round(floatval(isset($row['bond']) ? $row['bond'] : 0), 2),
            'income_today' => $stats['income_today'],
            'outcome_today' => $stats['outcome_today'],
            'income_lastday' => $stats['income_lastday'],
            'outcome_lastday' => $stats['outcome_lastday'],
            'onsale' => $gs['onsale'],
            'stock' => $gs['stock'],
            'sold' => $gs['sold'],
            'pending' => $gs['pending'],
            'stock_warn' => intval(isset($row['stock_warn']) ? $row['stock_warn'] : 0),
            'stock_alerts' => $alerts,
            'alert_count' => count($alerts),
            'logs' => $logs,
            'withdraw' => $withdraw,
            'unread' => $prefUnread,
        );
    }

        // 发给供货商：只发送其偏好开启的通道
    public static function notifySupplier($sid, $scene, $vars = array())
    {
        global $DB;
        $channels = array();
        foreach (array('sms', 'mail', 'msg') as $ch) {
            if (self::channelOn($sid, $scene, $ch)) $channels[] = $ch;
        }
        if (!$channels) return array();
        $vars = is_array($vars) ? $vars : array();
        $result = array();
        // 站内信：广播写入（type=0，所有供货商 power 分组均含 0），不依赖联系方式
        if (in_array('msg', $channels, true)) {
            $result['msg'] = self::pushBroadcastMsg($scene, $vars);
        }
        // 短信 / 邮件：交给主站通知中心，按 channels 过滤
        $remote = array_values(array_diff($channels, array('msg')));
        if ($remote) {
            $c = Notify::contact($sid);
            if (!$c) return $result;
            // 补齐供货商通用变量 supplier（与 Notify::toSupplier 一致），
            // 否则模板中的 {supplier} 占位符不会被替换（如库存预警邮件）。
            if (!isset($vars['supplier']) || $vars['supplier'] === '') $vars['supplier'] = isset($c['user']) ? $c['user'] : '';
            if (empty($vars['email'])) $vars['email'] = isset($c['email']) ? $c['email'] : '';
            if (empty($vars['phone'])) $vars['phone'] = isset($c['phone']) ? $c['phone'] : '';
            $opt = array('channels' => $remote, 'email' => $vars['email'], 'phone' => $vars['phone']);
            $result['remote'] = self::push($scene, $vars, $opt);
        }
        return $result;
    }

        // 供货商广播站内信：写入 pre_message（touid=0）
    private static function pushBroadcastMsg($scene, $vars)
    {
        global $DB;
        $defs = self::prefScenes();
        $def = isset($defs[$scene]) ? $defs[$scene] : array('name' => $scene);
        $title = isset($vars['title']) ? $vars['title'] : (isset($def['name']) ? $def['name'] : $scene);
        $content = isset($vars['content']) ? $vars['content'] : '';
        $addtime = isset($GLOBALS['date']) ? $GLOBALS['date'] : date('Y-m-d H:i:s');
        return $DB->exec(
            'INSERT INTO `pre_message` (`type`,`title`,`content`,`addtime`,`active`) VALUES (:type,:title,:content,:addtime,1)',
            array(':type' => 0, ':title' => $title, ':content' => $content, ':addtime' => $addtime)
        );
    }

        // 商品审核结果通知（后台审核通过/驳回时调用）
    public static function notifyGoodsAudit($sid, $goodsname, $passed)
    {
        return self::notifySupplier($sid, 'sup_goods_audit', array(
            'goodsname' => $goodsname,
            'status' => $passed ? '通过' : '驳回',
            'title' => '商品审核' . ($passed ? '通过' : '驳回'),
            'content' => '您的商品「' . $goodsname . '」审核' . ($passed ? '通过' : '驳回') . '，请登录供货商中心查看。',
        ));
    }

        // 库存预警通知（供货商本人，按偏好）
    public static function notifyStockWarn($sid)
    {
        $alerts = self::stockAlerts($sid, 20);
        if (!$alerts) return array();
        $names = array();
        foreach ($alerts as $a) $names[] = $a['name'] . '(剩' . $a['leftcount'] . ')';
        return self::notifySupplier($sid, 'sup_stock_warn', array(
            'title' => '库存预警',
            'content' => '以下商品库存不足，请及时补货：' . implode('、', $names),
            'goodsname' => implode('、', $names),
        ));
    }

        // 惰性库存预警：供货商访问看板时按天扫描一次，不依赖服务器 cron。
    // 与 cron.php 共用同一去重键 sup_stock_warn_scan_日期，二者每天只发一次。
    public static function maybeStockWarn($sid)
    {
        global $DB;
        $sid = intval($sid);
        if ($sid <= 0) return false;
        $warn = self::warnThreshold($sid);
        if ($warn <= 0) return false; // 供货商未开启预警
        $key = 'sup_stock_warn_scan_' . date('Ymd');
        if (function_exists('getSetting') && getSetting($key, true) == date('Ymd')) return false;
        $alerts = self::stockAlerts($sid, 20);
        if (!$alerts) return false; // 当前没有低于阈值的商品，不占位，等库存下降后再提醒
        try {
            self::notifyStockWarn($sid);
            if (function_exists('saveSetting')) saveSetting($key, date('Ymd'));
            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }

        // 底层推送：走主站 notify_push，异常静默
    private static function push($scene, $vars, $opt)
    {
        try {
            if (function_exists('notify_push')) return notify_push($scene, $vars, $opt);
            if (!class_exists('\\lib\\NotifyCenter', false)) {
                $file = defined('ROOT') ? ROOT . 'includes/lib/NotifyCenter.php' : dirname(__DIR__) . '/../includes/lib/NotifyCenter.php';
                if (file_exists($file)) require_once $file;
            }
            if (class_exists('\\lib\\NotifyCenter', false)) return \lib\NotifyCenter::send($scene, $vars, $opt);
        } catch (\Throwable $e) {
        }
        return array();
    }
}
