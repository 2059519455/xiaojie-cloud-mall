<?php
// OptimizeHelper - 功能增强公共库
namespace lib;

class OptimizeHelper
{
        // 表初始化（幂等，页面加载时自动建表）

        // 初始化全部增强功能所需的数据表
    public static function initTables($DB)
    {
        // 统一操作与登录审计日志表
        $DB->exec("CREATE TABLE IF NOT EXISTS shua_audit_log (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            category VARCHAR(20) NOT NULL DEFAULT 'operation' COMMENT '分类: login=登录, operation=操作, system=系统',
            action VARCHAR(60) NOT NULL COMMENT '动作标识',
            action_name VARCHAR(120) NOT NULL DEFAULT '' COMMENT '动作中文名',
            operator VARCHAR(120) NOT NULL DEFAULT '' COMMENT '操作者账号',
            operator_type TINYINT NOT NULL DEFAULT 0 COMMENT '0=主管理员 1=分站 2=供货商 3=系统',
            detail TEXT COMMENT '详情JSON',
            ip VARCHAR(50) NOT NULL DEFAULT '',
            result TINYINT NOT NULL DEFAULT 1 COMMENT '1=成功 0=失败',
            addtime DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_cat (category),
            KEY idx_action (action),
            KEY idx_time (addtime),
            KEY idx_op (operator_type, operator)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        // 支付通道健康检查记录表
        $DB->exec("CREATE TABLE IF NOT EXISTS shua_pay_health (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            channel_id INT NOT NULL DEFAULT 0 COMMENT '支付通道ID(shua_pay_channel.id)',
            plugin VARCHAR(30) NOT NULL DEFAULT '',
            channel_name VARCHAR(120) NOT NULL DEFAULT '',
            type VARCHAR(30) NOT NULL DEFAULT '',
            check_url VARCHAR(255) NOT NULL DEFAULT '',
            status TINYINT NOT NULL DEFAULT 1 COMMENT '1=正常 0=异常',
            http_code INT NOT NULL DEFAULT 0,
            latency INT NOT NULL DEFAULT 0 COMMENT '响应耗时ms',
            error_msg VARCHAR(255) NOT NULL DEFAULT '',
            addtime DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_channel (channel_id),
            KEY idx_time (addtime),
            KEY idx_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        // 支付健康告警发送记录（防止重复轰炸）
        $DB->exec("CREATE TABLE IF NOT EXISTS shua_pay_alert_log (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            channel_id INT NOT NULL DEFAULT 0,
            alert_type VARCHAR(20) NOT NULL DEFAULT 'down' COMMENT 'down=故障恢复=recover',
            receiver VARCHAR(120) NOT NULL DEFAULT '',
            status TINYINT NOT NULL DEFAULT 1 COMMENT '1=发送成功 0=失败',
            error_msg VARCHAR(255) NOT NULL DEFAULT '',
            addtime DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_channel (channel_id),
            KEY idx_time (addtime)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        // 本地图片资源表
        $DB->exec("CREATE TABLE IF NOT EXISTS shua_local_images (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            filename VARCHAR(191) NOT NULL COMMENT '文件名(相对路径)',
            original_name VARCHAR(191) NOT NULL DEFAULT '' COMMENT '原始文件名',
            category VARCHAR(40) NOT NULL DEFAULT 'general' COMMENT '分类',
            filesize INT NOT NULL DEFAULT 0,
            mime VARCHAR(60) NOT NULL DEFAULT '',
            admin_user VARCHAR(120) NOT NULL DEFAULT '',
            addtime DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_cat (category),
            KEY idx_name (filename)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

        // 审计日志

        // 写入审计日志
    public static function audit($DB, $data = [])
    {
        try {
            $category = isset($data['category']) ? $data['category'] : 'operation';
            $action = isset($data['action']) ? substr($data['action'], 0, 60) : '';
            $actionName = isset($data['action_name']) ? $data['action_name'] : $action;
            $operator = isset($data['operator']) ? $data['operator'] : '';
            $operatorType = isset($data['operator_type']) ? intval($data['operator_type']) : 0;
            $detail = isset($data['detail']) ? $data['detail'] : '';
            if (is_array($detail)) $detail = json_encode($detail, JSON_UNESCAPED_UNICODE);
            $ip = isset($data['ip']) ? $data['ip'] : (isset($GLOBALS['clientip']) ? $GLOBALS['clientip'] : '');
            $result = isset($data['result']) ? intval($data['result']) : 1;

            $DB->exec("INSERT INTO shua_audit_log
                (category, action, action_name, operator, operator_type, detail, ip, result, addtime)
                VALUES (:category, :action, :action_name, :operator, :operator_type, :detail, :ip, :result, NOW())", [
                ':category' => $category,
                ':action' => $action,
                ':action_name' => $actionName,
                ':operator' => $operator,
                ':operator_type' => $operatorType,
                ':detail' => $detail,
                ':ip' => $ip,
                ':result' => $result,
            ]);
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * 通用自动审计埋点：各后台 ajax 端点在入口处调用一次即可。
     * @param mixed  $DB        数据库对象
     * @param string $act       当前动作标识（$_GET['act']）
     * @param array  $auditMap  动作=>中文名 映射；未在映射内的动作不记录
     * @param string $operator  操作者账号
     * @param int    $operatorType 操作者类型 0=主管理员 1=分站 2=供货商
     * 说明：自动采集 GET/POST 中的 id/tid/zid/sid/status/money 等字段作为详情。
     */
    public static function auditAuto($DB, $act, array $auditMap, $operator = 'admin', $operatorType = 0)
    {
        if ($act === null || $act === '' || !isset($auditMap[$act])) return false;
        try {
            self::initTables($DB);
            $detail = array();
            foreach (array('id','tid','zid','sid','uid','orderid','trade_no','status','mod','op') as $k) {
                if (isset($_GET[$k])) $detail[$k] = is_scalar($_GET[$k]) ? daddslashes($_GET[$k]) : '';
            }
            foreach (array('id','tid','zid','sid','uid','status','money','rmb','user') as $k) {
                if (isset($_POST[$k])) $detail['post_'.$k] = is_scalar($_POST[$k]) ? daddslashes($_POST[$k]) : '';
            }
            return self::audit($DB, array(
                'category' => 'operation',
                'action' => $act,
                'action_name' => $auditMap[$act],
                'operator' => $operator,
                'operator_type' => intval($operatorType),
                'detail' => $detail,
                'ip' => isset($GLOBALS['clientip']) ? $GLOBALS['clientip'] : '',
                'result' => 1,
            ));
        } catch (\Exception $e) {
            return false;
        }
    }

        // 把历史登录日志（shua_admin_login_history）迁移合并进审计日志（仅迁移一次）
    public static function migrateLoginHistory($DB)
    {
        $migrated = getSetting('audit_login_migrated', true);
        if ($migrated) return 0;
        $count = 0;
        try {
            $rs = $DB->query("SELECT * FROM shua_admin_login_history ORDER BY id ASC");
            while ($row = $rs->fetch()) {
                $DB->exec("INSERT INTO shua_audit_log
                    (category, action, action_name, operator, operator_type, detail, ip, result, addtime)
                    VALUES ('login', 'admin_login', '管理员登录', :operator, 0, :detail, :ip, 1, :addtime)", [
                    ':operator' => $row['admin_user'],
                    ':detail' => json_encode(['admin_type' => $row['admin_type'], 'source' => 'history'], JSON_UNESCAPED_UNICODE),
                    ':ip' => $row['login_ip'],
                    ':addtime' => $row['login_time'],
                ]);
                $count++;
            }
            saveSetting('audit_login_migrated', 1);
        } catch (\Exception $e) {
            return 0;
        }
        return $count;
    }

        // 支付通道健康巡检

        // 获取需要巡检的支付通道列表
    // 只巡检启用的、且带可探测 URL 的通道
    public static function getCheckChannels($DB)
    {
        $channels = [];
        try {
            // appswitch=1 表示启用；appurl 非空才具备探测条件
            $rs = $DB->query("SELECT id, plugin, name, type, appurl, appid, status FROM shua_pay_channel
                              WHERE appswitch = 1 AND appurl <> '' AND appurl IS NOT NULL");
            while ($row = $rs->fetch()) {
                $channels[] = $row;
            }
        } catch (\Exception $e) {
            // 兼容旧表结构（无 appswitch 字段）
            try {
                $rs = $DB->query("SELECT id, plugin, name, type, appurl, appid, status FROM shua_pay_channel
                                  WHERE appurl <> '' AND appurl IS NOT NULL");
                while ($row = $rs->fetch()) {
                    $channels[] = $row;
                }
            } catch (\Exception $e2) {}
        }
        return $channels;
    }

        // 对单个通道执行健康探测
    public static function checkChannel($channel, $timeout = 8)
    {
        $result = ['status' => 1, 'http_code' => 0, 'latency' => 0, 'error_msg' => '', 'check_url' => ''];
        $appurl = rtrim($channel['appurl'], '/');
        $plugin = $channel['plugin'];

        // 构造探测地址
        $checkUrl = $appurl;
        if (in_array($plugin, ['epay', 'epayn', 'epay2', 'epaysl'])) {
            // 易支付系：探测 api.php 的接口连通性（带错误 key，期望返回 JSON 而非 200 页面）
            $checkUrl = $appurl . '/api.php?act=orders&pid=0&key=healthcheck';
        }
        $result['check_url'] = $checkUrl;

        $start = microtime(true);
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $checkUrl,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_CONNECTTIMEOUT => min(5, $timeout),
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; PayHealthCheck/1.0)',
            CURLOPT_HEADER => false,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 2,
        ]);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        $latency = intval((microtime(true) - $start) * 1000);

        $result['http_code'] = intval($httpCode);
        $result['latency'] = $latency;

        if ($response === false || !empty($err)) {
            $result['status'] = 0;
            $result['error_msg'] = mb_substr($err, 0, 200);
        } elseif ($httpCode == 0) {
            $result['status'] = 0;
            $result['error_msg'] = '无法连接（HTTP 0）';
        } elseif ($httpCode >= 500) {
            $result['status'] = 0;
            $result['error_msg'] = '服务端错误 HTTP ' . $httpCode;
        } elseif ($httpCode == 404 && in_array($plugin, ['epay', 'epayn', 'epay2', 'epaysl'])) {
            // 易支付 api.php 返回 404 说明接口路径异常
            $result['status'] = 0;
            $result['error_msg'] = '接口返回 404，请检查支付接口地址';
        } elseif ($httpCode >= 400 && $httpCode < 500) {
            // 401/403 等：接口存活但拒绝访问，视为通道在线
            $result['error_msg'] = 'HTTP ' . $httpCode . '（接口在线但拒绝探测）';
        }
        return $result;
    }

        // 判断是否应该发送告警（避免重复轰炸）
    // 同一通道同一故障类型，30 分钟内只发一次；恢复通知每次都发
    public static function shouldAlert($DB, $channelId, $alertType, $intervalMin = 30)
    {
        $last = $DB->getRow("SELECT addtime FROM shua_pay_alert_log
                             WHERE channel_id=:cid AND alert_type=:atype AND status=1
                             ORDER BY id DESC LIMIT 1", [
            ':cid' => $channelId, ':atype' => $alertType,
        ]);
        if (!$last || $alertType === 'recover') return true;
        return (time() - strtotime($last['addtime'])) >= $intervalMin * 60;
    }

        // 记录告警发送结果
    public static function logAlert($DB, $channelId, $alertType, $receiver, $status, $errorMsg = '')
    {
        try {
            $DB->exec("INSERT INTO shua_pay_alert_log
                (channel_id, alert_type, receiver, status, error_msg, addtime)
                VALUES (:cid, :atype, :receiver, :status, :error, NOW())", [
                ':cid' => $channelId,
                ':atype' => $alertType,
                ':receiver' => $receiver,
                ':status' => $status,
                ':error' => mb_substr($errorMsg, 0, 200),
            ]);
        } catch (\Exception $e) {}
    }
}
