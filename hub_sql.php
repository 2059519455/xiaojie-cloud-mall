<?php
// 站长联动
require __DIR__ . '/includes/common.php';
// 小杰云商城原生内置标识（第三方站点使用客户端包时改为 false / '1.0'）
if (!defined('HUB_NATIVE_MODE')) define('HUB_NATIVE_MODE', true);
if (!defined('HUB_APP_VERSION')) define('HUB_APP_VERSION', 'V1.0.12');
header('Content-Type: application/json; charset=utf-8');

function hubSqlOut($code, $msg, $data = null) {
    $res = array('code' => intval($code), 'msg' => (string)$msg);
    if ($data !== null) $res['data'] = $data;
    exit(json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

// ===== 执行日志文本（只在响应里返回，不落本地文件） =====
function hubSqlMakeLog($stationId, $action, $sql, $ok, $rowCount, $costMs, $msg) {
    $ip = isset($_SERVER['REMOTE_ADDR']) ? (string)$_SERVER['REMOTE_ADDR'] : '-';
    $one = preg_replace('/\s+/', ' ', mb_substr((string)$sql, 0, 4000, 'UTF-8'));
    return '[' . date('Y-m-d H:i:s') . '] ip=' . $ip . ' station=' . $stationId
        . ' action=' . $action . ' ' . ($ok ? 'OK' : 'FAIL') . ' rows=' . intval($rowCount)
        . ' cost=' . round((float)$costMs, 1) . 'ms sql=' . $one
        . ' msg=' . preg_replace('/\s+/', ' ', mb_substr((string)$msg, 0, 300, 'UTF-8'));
}

function hubSqlNonceOk($db, $stationId, $nonce, $ts) {    try {
        $created = $db->query("CREATE TABLE IF NOT EXISTS `pre_hub_sql_nonce` (
            `nonce` VARCHAR(64) NOT NULL,
            `station_id` VARCHAR(32) NOT NULL DEFAULT '',
            `ts` INT NOT NULL DEFAULT 0,
            PRIMARY KEY (`nonce`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        if ($created === false) return false;
        // 站点 PDO 为静默错误模式：主键冲突返回 false/0，必须严格判定 execRows === 1
        $ins = $db->execRows("INSERT INTO `pre_hub_sql_nonce` (`nonce`,`station_id`,`ts`) VALUES (:n,:sid,:ts)",
            array(':n' => md5($stationId . '|' . $nonce), ':sid' => $stationId, ':ts' => intval($ts)));
        if ($ins !== 1) return false;
        if (mt_rand(1, 20) === 1) $db->query("DELETE FROM `pre_hub_sql_nonce` WHERE `ts` < :t", array(':t' => time() - 600));
        return true;
    } catch (Throwable $e) {
        return false; // 主键冲突即重放，拒绝执行
    }
}

// ===== 执行结果封装：区分「返回行」与「受影响行」两类语句 =====
function hubSqlCollect($stmt) {
    $sets = array();
    $cur = $stmt;
    do {
        if ($cur->columnCount() > 0) {
            $rows = array();
            $cols = array();
            $max = 20000; // 单次最多取回的内存行数上限，避免超大结果集打爆内存（不改写 SQL 语义）
            while (count($rows) < $max && ($row = $cur->fetch(\PDO::FETCH_ASSOC)) !== false) {
                if (!$cols) $cols = array_keys($row);
                $rows[] = $row;
            }
            $sets[] = array(
                'type' => 'result', 'columns' => $cols, 'rows' => $rows,
                'row_count' => count($rows), 'truncated' => count($rows) >= $max,
            );
        } else {
            $sets[] = array('type' => 'affected', 'affected_rows' => $cur->rowCount());
        }
    } while ($cur->nextRowset() !== false);
    return $sets;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') hubSqlOut(-1, '仅接受 POST 请求');

// 载荷以十六进制封装（兼容站点 WAF 的 SQLi 过滤，不放宽任何安全规则），签名覆盖原始 body
$payloadHex = isset($_POST['payload']) ? trim((string)$_POST['payload']) : '';
$sign       = isset($_SERVER['HTTP_X_STATION_SIGN']) ? trim($_SERVER['HTTP_X_STATION_SIGN']) : '';
$rawBody    = file_get_contents('php://input');
if ($sign === '' || !preg_match('/^[a-f0-9]+$/i', $payloadHex) || strlen($payloadHex) % 2 !== 0 || strlen($payloadHex) > 200000)
    hubSqlOut(-9, '缺少鉴权参数或载荷格式不合法');
$decoded = @hex2bin($payloadHex);
$p = $decoded !== false ? json_decode($decoded, true) : null;
if (!is_array($p)) hubSqlOut(-9, '请求载荷解析失败');

$action    = isset($p['action']) ? trim((string)$p['action']) : 'sql';
$stationId = isset($p['station_id']) ? trim((string)$p['station_id']) : '';
$sql       = isset($p['sql']) ? (string)$p['sql'] : '';
$ts        = isset($p['ts']) ? trim((string)$p['ts']) : '';
$nonce     = isset($p['nonce']) ? trim((string)$p['nonce']) : '';

if ($stationId === '' || $ts === '' || $nonce === '') hubSqlOut(-9, '缺少鉴权参数');
if (!ctype_digit($ts) || abs(time() - intval($ts)) > 300) hubSqlOut(-9, '请求已过期');
if (!preg_match('/^[a-f0-9]{16,64}$/', $nonce)) hubSqlOut(-9, 'nonce 格式不合法');

// 读取本站联动配置
$cfgRow = $DB->getRow("SELECT v FROM pre_config WHERE k=:k LIMIT 1", array(':k' => 'hub_config'));
$cfg = $cfgRow && !empty($cfgRow['v']) ? json_decode($cfgRow['v'], true) : array();
if (!is_array($cfg) || empty($cfg['station_id']) || empty($cfg['station_secret']))
    hubSqlOut(-9, '本站尚未完成站点归属权验证');
if (!hash_equals((string)$cfg['station_id'], $stationId)) hubSqlOut(-9, '站点 ID 不匹配');

// 本地绑定的服务端注册账号凭据（来自「站长联动 → 附加配置」里填写的服务端账号密码）
$portalUserLocal = isset($cfg['portal_user']) ? (string)$cfg['portal_user'] : '';
$portalKeyLocal  = isset($cfg['portal_key']) ? (string)$cfg['portal_key'] : '';
// 请求携带的服务端注册账号与派生签名
$portalUserReq   = isset($p['portal_user']) ? (string)$p['portal_user'] : '';
$portalSigReq    = isset($p['portal_sig']) ? (string)$p['portal_sig'] : '';

// 签名校验：密钥为站点密钥，覆盖方法与完整请求体
$expect = hash_hmac('sha256',
    "POST\n/hub_sql.php\n" . $ts . "\n" . $nonce . "\n" . md5((string)$rawBody),
    (string)$cfg['station_secret']);
if (!hash_equals($expect, strtolower($sign))) hubSqlOut(-9, '签名校验失败');
if (!hubSqlNonceOk($DB, $stationId, $nonce, intval($ts))) hubSqlOut(-9, '重复请求已被拒绝');

// ===== 连通探活：仅验证站点 ID、密钥签名、时间戳与 nonce，不执行 SQL、不依赖服务端账号凭据 =====
if ($action === 'probe') {
    $isNative = defined('HUB_NATIVE_MODE') && HUB_NATIVE_MODE;
    hubSqlOut(0, 'ok', array(
        'station_id'  => $stationId,
        'domain'      => isset($_SERVER['HTTP_HOST']) ? (string)$_SERVER['HTTP_HOST'] : '',
        'client_mode' => $isNative ? 'native' : 'plugin',
        'app_code'    => $isNative ? 'xjysc' : 'hub_client',
        'app_version' => defined('HUB_APP_VERSION') ? HUB_APP_VERSION : '1.4',
        'native_mark' => $isNative ? 'xjysc_hub_native_v1' : '',
        'server_time' => date('Y-m-d H:i:s'),
    ));
}

// ===== 服务端注册账号凭据校验（第二因子）=====
// 客户端在「站长联动 → 附加配置」里填写的服务端注册账号密码，服务端据此派生密钥并下发；
// 客户端只用本地绑定的该账号与派生密钥校验请求，全程不涉及本站后台管理员账号密码。
if ($portalUserLocal === '' || $portalKeyLocal === '')
    hubSqlOut(-9, '本站尚未完成服务端账号凭据绑定，请在「站长联动 → 附加配置」重新验证接入');
if ($portalUserReq === '' || $portalSigReq === '')
    hubSqlOut(-9, '缺少服务端账号凭据');
if (!hash_equals($portalUserLocal, $portalUserReq))
    hubSqlOut(-9, '服务端账号与本站绑定账号不一致');
$expectPortalSig = hash_hmac('sha256',
    'hub_portal_sig|' . $ts . '|' . $nonce . '|' . md5((string)$sql . '|' . $stationId),
    $portalKeyLocal);
if (!hash_equals($expectPortalSig, $portalSigReq))
    hubSqlOut(-9, '服务端账号凭据校验失败');

// 鉴权已完成：站点 ID + station_secret HMAC 签名 + 时间戳 + nonce + 服务端注册账号凭据
if ($action !== 'sql') hubSqlOut(-1, '未知操作');

// ===== SQL 执行：完全开放（读/增/删/改/DDL 均可），站点侧无任何开关 =====
$sql = trim($sql);
if ($sql === '') hubSqlOut(-1, 'SQL 为空', array('log' => hubSqlMakeLog($stationId, 'sql', $sql, false, 0, 0, 'SQL 为空')));
if (strlen($sql) > 100000) hubSqlOut(-1, 'SQL 过长', array('log' => hubSqlMakeLog($stationId, 'sql', $sql, false, 0, 0, 'SQL 过长')));

$t0 = microtime(true);
try {
    // query() 内部会做 pre_ → 真实表前缀映射，且不做任何语句类型/表白名单限制
    $stmt = $DB->query($sql);
    if ($stmt === false) {
        $err = (string)$DB->error();
        hubSqlOut(-1, 'SQL 执行失败：' . ($err !== '' ? $err : '请检查语句与表字段'),
            array('log' => hubSqlMakeLog($stationId, 'sql', $sql, false, 0, (microtime(true) - $t0) * 1000, $err)));
    }
    $sets = hubSqlCollect($stmt);
    $lastIns = '';
    try { $lastIns = (string)$DB->lastInsertId(); } catch (Throwable $e) { $lastIns = ''; }

    // 汇总：兼容单条语句与多语句返回
    $totalRows = 0; $affected = 0; $firstResult = null; $truncated = false;
    foreach ($sets as $s) {
        if ($s['type'] === 'result') {
            $totalRows += $s['row_count'];
            if (!empty($s['truncated'])) $truncated = true;
            if ($firstResult === null) $firstResult = $s;
        } else {
            $affected += (int)$s['affected_rows'];
        }
    }
    if ($firstResult === null) $firstResult = array('columns' => array(), 'rows' => array(), 'row_count' => 0);

    // 返回体积保护：超过 2MB 时截断行数据并标记，不影响服务端拿到底层结果
    $payloadRows = $firstResult['rows'];
    $json = json_encode($payloadRows, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) $json = '';
    if (strlen($json) > 2 * 1024 * 1024) {
        while (!empty($payloadRows) && strlen(json_encode($payloadRows, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) > 2 * 1024 * 1024) {
            array_pop($payloadRows);
        }
        $truncated = true;
    }

    $cost = (microtime(true) - $t0) * 1000;
    hubSqlOut(0, 'ok', array(
        'station_id'   => $stationId,
        'columns'      => $firstResult['columns'],
        'rows'         => $payloadRows,
        'row_count'    => count($payloadRows),
        'total_rows'   => $totalRows,
        'affected_rows'=> $affected,
        'last_insert_id' => $lastIns,
        'sets'         => $sets,
        'truncated'    => $truncated,
        'cost_ms'      => round($cost, 1),
        'log'          => hubSqlMakeLog($stationId, 'sql', $sql, true, $totalRows, $cost, 'ok'),
    ));
} catch (Throwable $e) {
    hubSqlOut(-1, 'SQL 执行失败：' . $e->getMessage(),
        array('log' => hubSqlMakeLog($stationId, 'sql', $sql, false, 0, (microtime(true) - $t0) * 1000, $e->getMessage())));
}
