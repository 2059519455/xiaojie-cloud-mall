<?php
// 小杰云商城 · 易支付插件统一支付路由

$is_defend = false; // 关闭WAF，避免支付回调被拦截

require __DIR__ . '/inc.php';

// 兼容函数与引擎
require_once ROOT . 'includes/paycompat.php';
require_once ROOT . 'includes/lib/PayPlugin.php';
require_once ROOT . 'includes/lib/PayChannel.php';
require_once ROOT . 'includes/lib/PayType.php';
require_once ROOT . 'includes/lib/Payment.php';

if (!defined('PAYPLUGIN_ROOT')) define('PAYPLUGIN_ROOT', ROOT . 'plugins/');
if (!defined('PAYPAGE_ROOT')) define('PAYPAGE_ROOT', __DIR__ . '/paypage/');

@header('Content-Type: text/html; charset=UTF-8');



// 从 REQUEST_URI 路径提取 act / 订单号
function pay_parse_route()
{
    $uriPath = isset($_SERVER['REQUEST_URI'])
        ? (string)parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) : '';
    if ($uriPath !== '' && preg_match('#/pay(?:\.php)?/([a-zA-Z0-9_]+)/([a-zA-Z0-9_]+)#', $uriPath, $m)) {
        return array($m[1], $m[2]);
    }
    // PATH_INFO 形式：/pay.php/return/xxx/
    $pi = '';
    if (isset($_SERVER['PATH_INFO'])) $pi = $_SERVER['PATH_INFO'];
    elseif (isset($_SERVER['ORIG_PATH_INFO'])) $pi = $_SERVER['ORIG_PATH_INFO'];
    if ($pi !== '' && preg_match('#/([a-zA-Z0-9_]+)/([a-zA-Z0-9_]+)#', ltrim($pi, '/'), $m)) {
        return array($m[1], $m[2]);
    }
    return array('', '');
}

list($pathAct, $pathNo) = pay_parse_route();

// act：路径优先 → 伪静态注入的 act
$act = $pathAct;
if ($act === '' && isset($_GET['act'])) $act = $_GET['act'];

// 订单号：路径优先 → pn（推荐的新参数名）→ 兜底 $_GET['trade_no']
if ($pathNo !== '') {
    $trade_no = $pathNo;
} elseif (isset($_GET['pn']) && $_GET['pn'] !== '') {
    $trade_no = $_GET['pn'];
} else {
    $trade_no = isset($_GET['trade_no']) ? $_GET['trade_no'] : '';
}

// 从原始 URI 重建 $_GET：URL 中裸 '+' 会被 PHP 解析成空格
$rawQuery = '';
if (isset($_SERVER['REQUEST_URI'])) {
    $ru = (string)$_SERVER['REQUEST_URI'];
    $p  = strpos($ru, '?');
    if ($p !== false) $rawQuery = substr($ru, $p + 1);
}
if ($rawQuery === '' && isset($_SERVER['QUERY_STRING'])) $rawQuery = (string)$_SERVER['QUERY_STRING'];

if ($rawQuery !== '') {
    parse_str(str_replace('+', '%2B', $rawQuery), $parsed);
    if (is_array($parsed) && $parsed) {
        if (isset($parsed['sign']) || isset($parsed['trade_no']) || isset($parsed['pid'])) {
            $_GET = $parsed;
        }
    }
}

// 摘掉自加的路由参数：插件验签用 $_GET 全量计算，多了会算出不同的 sign
unset($_GET['act'], $_GET['pn'], $_GET['debug']);

// 兜底：服务器不给 REQUEST_URI 时，单独修一次 sign
if (isset($_GET['sign']) && is_string($_GET['sign']) && strpos($_GET['sign'], ' ') !== false) {
    $_GET['sign'] = str_replace(' ', '+', $_GET['sign']);
}

$act      = $act ? preg_replace('/[^a-zA-Z0-9_]/', '', $act) : 'submit';
$trade_no = daddslashes($trade_no);


// 订单号容错解析：路径单号 → out_trade_no → 上游交易号反查
function pay_resolve_trade_no($trade_no)
{
    global $DB;

    $candidates = array();
    if ($trade_no !== '' && $trade_no !== null) $candidates[] = $trade_no;
    if (!empty($_GET['out_trade_no'])) $candidates[] = $_GET['out_trade_no'];
    // 路径里可能还藏着一段，兜底再取一次
    $uri = isset($_SERVER['REQUEST_URI']) ? (string)parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) : '';
    if ($uri && preg_match('#/pay/[a-zA-Z0-9_]+/([a-zA-Z0-9_]+)#', $uri, $m)) $candidates[] = $m[1];

    $tried = array();
    foreach ($candidates as $t) {
        $t = daddslashes(trim($t));
        if ($t === '' || in_array($t, $tried, true)) continue;
        $tried[] = $t;
        $row = $DB->getRow("SELECT trade_no FROM pre_pay WHERE trade_no=:t LIMIT 1", array(':t' => $t));
        if ($row) return array($row['trade_no'], $tried);
    }

    // 最后用上游交易号反查（订单已回调过时会存 api_trade_no）
    $up = isset($_GET['trade_no']) ? daddslashes(trim($_GET['trade_no'])) : '';
    if ($up !== '' && !in_array($up, $tried, true)) {
        $tried[] = $up . '(按api_trade_no反查)';
        $row = $DB->getRow("SELECT trade_no FROM pre_pay WHERE api_trade_no=:t LIMIT 1", array(':t' => $up));
        if ($row) return array($row['trade_no'], $tried);
    }

    return array(false, $tried);
}

if (!$trade_no) exit('缺少订单号');

// 主动补单：本地未支付时去平台查一次，确认收款即补单发货
function pay_active_query($trade_no, $order, $channel)
{
    global $DB;
    if (empty($channel['plugin'])) return false;

    $root = defined('PAYPLUGIN_ROOT') ? PAYPLUGIN_ROOT : (defined('ROOT') ? ROOT . 'plugins/' : '');
    $cfgf = $root . $channel['plugin'] . '/inc/epay.config.php';
    if (!file_exists($cfgf)) return false;

    try {
        // 注意：这里绝不能 require 插件的 EpayCore.class.php
        require $cfgf;
        if (!isset($epay_config) || !is_array($epay_config)) return false;

        $apiurl  = isset($epay_config['apiurl']) ? $epay_config['apiurl'] : '';
        $pid     = isset($epay_config['pid']) ? $epay_config['pid'] : '';
        $privKey = isset($epay_config['merchant_private_key']) ? $epay_config['merchant_private_key'] : '';
        $pubKey  = isset($epay_config['platform_public_key']) ? $epay_config['platform_public_key'] : '';
        $md5Key  = isset($epay_config['key']) ? $epay_config['key'] : '';
        if (!$apiurl || !$pid) return false;
        $isV2 = ($privKey !== '');

        $apiTradeNo = isset($order['api_trade_no']) ? $order['api_trade_no'] : '';

        // 官方 SDK：api/pay/query 只认 trade_no
        $paidApiNo = '';

        $tryQuery = function ($params, &$err = null) use ($apiurl, $pid, $privKey, $pubKey, $md5Key, $isV2, $trade_no, $apiTradeNo, $order) {
            $params['pid']       = $pid;
            $params['timestamp'] = time() . '';
            $body = pay_epay_post($apiurl . 'api/pay/query', $params, $privKey, $md5Key, $isV2);
            if ($body === null || $body === '') { $err = '网络请求失败'; return ''; }
            $arr = json_decode($body, true);
            if (!is_array($arr)) { $err = '返回非JSON: ' . substr($body, 0, 80); return ''; }

            // 订单归属校验：必须核对平台返回的到底是不是"这一单"
            $retOut = isset($arr['out_trade_no']) ? (string)$arr['out_trade_no'] : '';
            $retNo  = isset($arr['trade_no']) ? (string)$arr['trade_no'] : '';
            $retMoney = isset($arr['money']) ? floatval($arr['money']) : null;

            $belongs = true;
            if ($retOut !== '') {
                $belongs = ($retOut === $trade_no);
            } elseif ($retNo !== '') {
                $belongs = ($retNo === $trade_no) || ($apiTradeNo !== '' && $retNo === $apiTradeNo);
            }

            // 详细记录，便于核对平台到底返回了哪一单
            if (!isset($arr['code']) || $arr['code'] != 0) {
                $err = isset($arr['msg']) ? $arr['msg'] : ('code=' . (isset($arr['code']) ? $arr['code'] : '?'));
                return '';
            }

            if (!$belongs) {
                $err = '平台返回的订单与本单不符(平台out_trade_no=' . ($retOut ? $retOut : '-')
                     . ' trade_no=' . ($retNo ? $retNo : '-') . ')，已拒绝补单';
                payplugin_log('【拒绝补单】trade_no=' . $trade_no . ' 原因: ' . $err);
                return '';
            }

            if ($retMoney !== null && abs($retMoney - floatval($order['money'])) > 0.01) {
                $err = '平台返回金额(' . $retMoney . ')与本单金额(' . $order['money'] . ')不符，已拒绝补单';
                payplugin_log('【拒绝补单】trade_no=' . $trade_no . ' 原因: ' . $err);
                return '';
            }

            if ($pubKey && $isV2 && isset($arr['sign']) && !pay_rsa_verify($arr, $pubKey)) { $err = '返回数据验签失败'; return ''; }
            $st = isset($arr['status']) ? intval($arr['status']) : 0;
            if ($st != 1) { $err = '平台订单状态=' . $st . '(未支付)'; return ''; }
            return ($retNo !== '') ? $retNo : $trade_no;
        };

        // A 平台交易号（回调到达后才有值）
        $lastErr = '';
        if ($apiTradeNo !== '' && $apiTradeNo !== $trade_no) {
            $paidApiNo = $tryQuery(array('trade_no' => $apiTradeNo), $lastErr);
        }
        // B 只传 out_trade_no
        if ($paidApiNo === '') {
            $paidApiNo = $tryQuery(array('out_trade_no' => $trade_no), $lastErr);
        }
        // C 双号同传
        if ($paidApiNo === '') {
            $paidApiNo = $tryQuery(array('trade_no' => $trade_no, 'out_trade_no' => $trade_no), $lastErr);
        }
        // D 本站单号当平台单号兜底
        if ($paidApiNo === '') {
            $paidApiNo = $tryQuery(array('trade_no' => $trade_no), $lastErr);
        }

        if ($paidApiNo === '') {
            payplugin_log('补单未查到已支付 trade_no=' . $trade_no
                . ' 平台返回=' . ($lastErr ? $lastErr : '(无)'));
            return false;
        }

        // 平台确认已收款 → 走标准补单流程（事务+锁，不会重复发货）
        if (function_exists('processNotify')) {
            processNotify($order, $paidApiNo);
        }
        return true;
    } catch (Exception $e) {
        payplugin_log('主动补单失败 ' . $trade_no . ': ' . $e->getMessage());
        return false;
    } catch (Throwable $e) {
        payplugin_log('主动补单失败 ' . $trade_no . ': ' . $e->getMessage());
        return false;
    }
}

function pay_md5_sign($params, $key)
{
    $p = array();
    foreach ($params as $k => $v) {
        if ($k === 'sign' || $k === 'sign_type') continue;
        if (is_array($v) || $v === null || trim((string)$v) === '') continue;
        $p[$k] = $v;
    }
    ksort($p);
    $s = '';
    foreach ($p as $k => $v) $s .= $k . '=' . $v . '&';
    $s = substr($s, 0, -1);
    return md5($s . $key);
}

// 待签名串（V1/V2 通用：ksort 后 k=v 用 & 连接，排除 sign/sign_type/空值）
function pay_sign_content($params)
{
    ksort($params);
    $s = '';
    foreach ($params as $k => $v) {
        if (is_array($v) || $v === null) continue;
        if (trim((string)$v) === '') continue;
        if ($k === 'sign' || $k === 'sign_type') continue;
        $s .= '&' . $k . '=' . $v;
    }
    return substr($s, 1);
}

// RSA-SHA256 私钥签名（结果 base64）
function pay_rsa_sign($params, $privKeyB64)
{
    $pem = "-----BEGIN PRIVATE KEY-----\n" . wordwrap($privKeyB64, 64, "\n", true) . "\n-----END PRIVATE KEY-----";
    $key = openssl_get_privatekey($pem);
    if (!$key) return false;
    $data = pay_sign_content($params);
    $ok = openssl_sign($data, $sign, $key, OPENSSL_ALGO_SHA256);
    return $ok ? base64_encode($sign) : false;
}

// RSA-SHA256 公钥验签
function pay_rsa_verify($params, $pubKeyB64)
{
    if (empty($params['sign'])) return false;
    $pem = "-----BEGIN PUBLIC KEY-----\n" . wordwrap($pubKeyB64, 64, "\n", true) . "\n-----END PUBLIC KEY-----";
    $key = openssl_get_publickey($pem);
    if (!$key) return false;
    $sign = base64_decode($params['sign']);
    return openssl_verify(pay_sign_content($params), $sign, $key, OPENSSL_ALGO_SHA256) === 1;
}

// 纯 PHP 复刻官方 SDK 的 execute：POST 请求 + 自动签名
function pay_epay_post($url, $params, $privKeyB64, $md5Key, $isV2)
{
    if ($isV2 && $privKeyB64) {
        $sign = pay_rsa_sign($params, $privKeyB64);
        if ($sign === false) return null;
        $params['sign']      = $sign;
        $params['sign_type'] = 'RSA';
    } elseif ($md5Key) {
        $params['sign']      = pay_md5_sign($params, $md5Key);
        $params['sign_type'] = 'MD5';
    } else {
        return null;
    }

    $ch = curl_init($url);
    curl_setopt_array($ch, array(
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => http_build_query($params),
        CURLOPT_RETURNTRANSFER => 1,
        CURLOPT_TIMEOUT        => 12,
        CURLOPT_CONNECTTIMEOUT => 6,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_HTTPHEADER     => array('Accept: */*', 'Connection: close'),
    ));
    $res = curl_exec($ch);
    curl_close($ch);
    return $res === false ? null : $res;
}

//支付状态查询（收银台 AJAX 轮询）
if ($act == 'status') {
    list($realNo, $tried) = pay_resolve_trade_no($trade_no);
    $look  = $realNo ? $realNo : $trade_no;
    $row   = $DB->getRow("SELECT trade_no,status,tid FROM pre_pay WHERE trade_no=:t LIMIT 1", array(':t' => $look));
    $query = '';

    if ($row && intval($row['status']) == 0) {
        $ck = 'payq_' . md5($look);
        $last = 0;
        // force=1：用户点了「检测支付状态」，立即查一次，不受 8 秒节流限制
        $force = isset($_GET['force']) && intval($_GET['force']) == 1;
        if (isset($_SESSION)) $last = isset($_SESSION[$ck]) ? intval($_SESSION[$ck]) : 0;
        if ($force || time() - $last >= 8) {
            if (isset($_SESSION)) $_SESSION[$ck] = time();
            $srow = \lib\PayPlugin::buildOrder($look);
            $ch   = \lib\PayPlugin::buildChannel(isset($srow['channel']) ? intval($srow['channel']) : 0);
            if ($srow && $ch) {
                $query = pay_active_query($look, $srow, $ch) ? 'paid_by_query' : 'query_unpaid';

                // 通用插件补单：pay_active_query 只认易支付的 api/pay/query
                if ($query !== 'paid_by_query' && !empty($ch['plugin'])) {
                    // 优先用插件自带的 queryOrder()，没有再退回通用 notify 路径
                    $cls = '\\' . $ch['plugin'] . '_plugin';
                    $file = (defined('PAYPLUGIN_ROOT') ? PAYPLUGIN_ROOT : ROOT . 'plugins/') . $ch['plugin'] . '/' . $ch['plugin'] . '_plugin.php';
                    if (file_exists($file) && !class_exists($cls, false)) @include_once $file;

                    if (class_exists($cls, false) && method_exists($cls, 'queryOrder')) {
                        try {
                            if (call_user_func(array($cls, 'queryOrder'), $look)) $query = 'paid_by_query';
                        } catch (Exception $e) {
                            if (function_exists('payplugin_log')) payplugin_log('queryOrder 异常 ' . $ch['plugin'] . ' ' . $look . ': ' . $e->getMessage());
                        } catch (Throwable $e) {
                            if (function_exists('payplugin_log')) payplugin_log('queryOrder 异常 ' . $ch['plugin'] . ' ' . $look . ': ' . $e->getMessage());
                        }
                    }

                    if ($query !== 'paid_by_query') {
                        try {
                            \lib\PayPlugin::run($ch['plugin'], 'notify', $look);
                        } catch (Exception $e) {
                        } catch (Throwable $e) {
                        }
                    }

                    $row2 = $DB->getRow("SELECT status FROM pre_pay WHERE trade_no=:t LIMIT 1", array(':t' => $look));
                    if ($row2 && intval($row2['status']) >= 1) $query = 'paid_by_plugin';
                }

                $row = $DB->getRow("SELECT trade_no,status,tid FROM pre_pay WHERE trade_no=:t LIMIT 1", array(':t' => $look));
            }
        } else {
            $query = 'throttled';
        }
    }

    @header('Content-Type: application/json; charset=utf-8');
    @header('Cache-Control: no-store, no-cache, must-revalidate');
    echo json_encode(array(
        'code'     => $row ? intval($row['status']) : -1,
        'paid'     => $row ? (intval($row['status']) >= 1 ? 1 : 0) : 0,
        'trade_no' => $look,
        'tid'      => $row ? intval($row['tid']) : 0,
        'q'        => $query,
    ), JSON_UNESCAPED_UNICODE);
    exit;
}

$order = \lib\PayPlugin::buildOrder($trade_no);
if (!$order) {
    list($realNo, $tried) = pay_resolve_trade_no($trade_no);
    if ($realNo) {
        $trade_no = $realNo;
        $order    = \lib\PayPlugin::buildOrder($trade_no);
    }
    if (!$order) {
        payplugin_log('订单不存在 act=' . $act . ' 原始单号=' . $trade_no
            . ' 已尝试=[' . implode(', ', $tried) . ']'
            . ' GET=' . json_encode($_GET, JSON_UNESCAPED_UNICODE));
        exit('该订单号不存在，请返回来源地重新发起请求！');
    }
}

$channelId = intval($order['channel']);
$channel   = \lib\PayPlugin::buildChannel($channelId);

if (!$channel || empty($channel['plugin'])) {
    $pick = \lib\PayPlugin::pickChannel($order['type'], $order['money']);
    if ($pick) {
        $DB->exec("UPDATE pre_pay SET channel=:c WHERE trade_no=:t", array(':c' => $pick, ':t' => $trade_no));
        $channel = \lib\PayPlugin::buildChannel($pick);
    }
}
if (!$channel || empty($channel['plugin'])) {
    exit('该支付方式未配置支付插件通道，请联系站长');
}

$plugin = $channel['plugin'];

// 回调/同步返回：订单归属一致性校验
if (in_array($act, array('notify', 'return'), true)) {
    $upOut = isset($_GET['out_trade_no']) ? trim((string)$_GET['out_trade_no']) : '';
    if ($upOut !== '' && $upOut !== $trade_no) {
        payplugin_log('【拒绝回调】订单归属不符：URL订单=' . $trade_no
            . ' 平台out_trade_no=' . $upOut . ' act=' . $act
            . ' GET=' . json_encode($_GET, JSON_UNESCAPED_UNICODE));
        // 用平台带的单号重新定位；定位不到就拒绝
        $reOrder = \lib\PayPlugin::buildOrder($upOut);
        if (!$reOrder) {
            echo ($act == 'notify') ? 'fail' : '该订单号不存在，请返回来源地重新发起请求！';
            exit;
        }
        $trade_no = $upOut;
        $order    = $reOrder;
        $channelId = intval($order['channel']);
        $channel   = \lib\PayPlugin::buildChannel($channelId);
        if (!$channel || empty($channel['plugin'])) {
            echo ($act == 'notify') ? 'fail' : '该支付方式未配置支付插件通道，请联系站长';
            exit;
        }
        $plugin = $channel['plugin'];
    }
}

if (function_exists('set_time_limit')) @set_time_limit(0);
if (function_exists('ignore_user_abort')) @ignore_user_abort(true);

$result = null;
try {
    $result = \lib\PayPlugin::run($plugin, $act, $trade_no);
} catch (Exception $e) {
    payplugin_log($plugin . '/' . $act . '/' . $trade_no . ' error: ' . $e->getMessage());
    if ($act == 'notify') { echo 'fail'; exit; }
    if (function_exists('sysmsg')) sysmsg($e->getMessage());
    exit('<meta charset="utf-8"/><div style="padding:40px;text-align:center">' . htmlspecialchars($e->getMessage()) . '</div>');
} catch (Throwable $e) {
    $detail = $e->getMessage();
    $loc    = (isset($e->file) ? basename($e->file) : '?') . ':' . (isset($e->line) ? $e->line : '?');
    payplugin_log($plugin . '/' . $act . '/' . $trade_no . ' error: ' . $detail . ' @ ' . $loc);
    if ($act == 'notify') { echo 'fail'; exit; }
    $tip = '支付异常：' . htmlspecialchars($detail, ENT_QUOTES, 'UTF-8')
         . '<br><span style="color:#888;font-size:13px">位置 ' . htmlspecialchars($loc, ENT_QUOTES, 'UTF-8')
         . '　｜　完整日志：includes/log/payplugin.log</span>'
         . '<br><span style="color:#888;font-size:13px">请把上面这行错误发给站长排查，不要只说「支付不了」</span>';
    exit('<meta charset="utf-8"/><div style="padding:40px;text-align:center;font-size:16px;line-height:2">' . $tip . '</div>');
}

//兜底：插件没返回值时的处理
$isEmpty = !is_array($result) || empty($result['type']);

if ($act == 'notify') {
    // 回调日志：便于确认平台到底有没有通知过来、通知的是哪个订单
    payplugin_log('NOTIFY 收到 trade_no=' . $trade_no
        . ' plugin=' . $plugin
        . ' 平台参数=' . json_encode($_GET, JSON_UNESCAPED_UNICODE)
        . ' IP=' . (isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : ''));

    $row = $DB->getRow("SELECT status FROM pre_pay WHERE trade_no=:t LIMIT 1", array(':t' => $trade_no));
    $ok  = ($row && $row['status'] >= 1);

    payplugin_log('NOTIFY 结果 trade_no=' . $trade_no . ' => ' . ($ok ? '已支付' : '未支付(插件未更新状态)'));

    // 插件已正确处理 → 返回 success
    if ($ok) { echo 'success'; exit; }

    // 插件没更新状态，但平台说付了 → 主动补单兜底
    $srow = \lib\PayPlugin::buildOrder($trade_no);
    if ($srow) {
        $ch = \lib\PayPlugin::buildChannel(intval($srow['channel']));
        if ($ch && pay_active_query($trade_no, $srow, $ch)) {
            payplugin_log('NOTIFY 兜底补单成功 trade_no=' . $trade_no);
            echo 'success';
            exit;
        }
    }

    echo (is_array($result) && !empty($result['data'])) ? $result['data'] : 'success';
    exit;
}

// 同步返回兜底：有些平台给 return_url 拼的是 MD5 签名且不带 timestamp
if ($act == 'return') {
    $isErrResult = is_array($result)
        && isset($result['type'])
        && $result['type'] === 'error';
    if ($isEmpty || $isErrResult) {
        if ($isErrResult && !empty($result['msg'])) {
            payplugin_log('RETURN 插件验签未通过，改按实际支付状态处理 trade_no=' . $trade_no
                . ' 插件提示=' . $result['msg']);
        }

        // ① 本地订单状态
        $row = $DB->getRow("SELECT status,tid FROM pre_pay WHERE trade_no=:t LIMIT 1", array(':t' => $trade_no));
        if ($row && intval($row['status']) >= 1) {
            if (function_exists('payplugin_redirect')) payplugin_redirect($order, intval($row['tid']));
            exit;
        }

        // ② 主动向平台确认（RSA 签名，可靠），确认已付则补单后跳转
        $srow = \lib\PayPlugin::buildOrder($trade_no);
        if ($srow) {
            $ch = \lib\PayPlugin::buildChannel(intval($srow['channel']));
            if ($ch && pay_active_query($trade_no, $srow, $ch)) {
                payplugin_log('RETURN 主动查单确认已支付 trade_no=' . $trade_no);
                $row2 = $DB->getRow("SELECT status,tid FROM pre_pay WHERE trade_no=:t LIMIT 1", array(':t' => $trade_no));
                if ($row2 && intval($row2['status']) >= 1) {
                    if (function_exists('payplugin_redirect')) payplugin_redirect($order, intval($row2['tid']));
                    exit;
                }
            }
        }

        // ③ 确实未支付：给明确提示（不再显示"验证失败"）
        $tip = '订单尚未支付成功，如您已完成付款请稍候刷新，或联系客服处理。';
        payplugin_log('RETURN 未支付 trade_no=' . $trade_no);
        if (function_exists('sysmsg')) sysmsg($tip);
        exit('<meta charset="utf-8"/><div style="padding:40px;text-align:center">' . htmlspecialchars($tip) . '</div>');
    }
}

if ($act == 'ok' && $isEmpty) {
    if (function_exists('payplugin_redirect')) payplugin_redirect($order);
}

if ($isEmpty && in_array($act, array('submit', 'mapi'))) {
    $tip = '支付插件未返回有效支付信息，请检查插件配置（插件：' . htmlspecialchars($plugin) . '）';
    payplugin_log($tip . ' trade_no=' . $trade_no);
    if (function_exists('sysmsg')) sysmsg($tip);
    exit('<meta charset="utf-8"/><div style="padding:40px;text-align:center">' . htmlspecialchars($tip) . '</div>');
}

\lib\Payment::echoDefault($result);
