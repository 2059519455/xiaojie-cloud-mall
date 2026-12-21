<?php
// 系统核心配置文件（安全加固版，保留二改功能）
// 生产环境：关闭错误显示，去除调试代码

// 定义常量
define('IN_CRONLITE', true);
define('IN_OTHER', true);
define('CACHE_FILE', 0);
define('SYSTEM_ROOT', dirname(__FILE__) . '/');
define('ROOT', dirname(SYSTEM_ROOT) . '/');
date_default_timezone_set('Asia/Shanghai');
$date = date("Y-m-d H:i:s");

// 安全设置：完全关闭错误显示（不影响日志记录）
error_reporting(0);
ini_set('display_errors', 0);

// 时间限制和后台运行保持
if (function_exists("set_time_limit")) {
    @set_time_limit(0);
}
if (function_exists("ignore_user_abort")) {
    @ignore_user_abort(true);
}

include_once(ROOT . "includes/autoloader.php");
Autoloader::register();

require ROOT . 'config.php';
$DB = new \lib\PdoHelper($dbconfig);

$CACHE = new \lib\Cache();
$conf = $CACHE->pre_fetch();
if (empty($conf['version'])) {
    $conf = $CACHE->update();
}
define('SYS_KEY', $conf['syskey']);

// authcode 变量（定义常量，原样保留）
$authcode = '';
define('authcode', $authcode);

// DIST_ID 处理（保留原二改逻辑，不额外赋值变量）
define('DIST_ID', hexdec(isset($distid) ? $distid : '0'));

include ROOT . 'includes/function.php';

// 构建站点路径
$scriptpath = str_replace('\\', '/', $_SERVER['SCRIPT_NAME']);
$sitepath = substr($scriptpath, 0, strrpos($scriptpath, '/'));
$siteurl = (is_https() ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] . $sitepath . '/';

// 防止空 User-Agent
if (!isset($_SERVER['HTTP_USER_AGENT']) || !strpos($_SERVER['HTTP_USER_AGENT'], chr(46))) {
    $_SERVER['HTTP_USER_AGENT'] = 'Mozilla/5.0 (Windows NT 10.0) Safari/537.36';
}

include ROOT . 'includes/core.func.php';
include ROOT . 'includes/member.php';

// 获取客户端IP（默认类型0）
$ip_type = isset($conf['ip_type']) ? $conf['ip_type'] : 0;
$clientip = real_ip($ip_type);
$micropayapi = micropay_api();

// 安全跳转函数（保留会话跳转功能）
// 增强：对跳转链接进行 JS 转义和外部重定向过滤
function showalert($msg, $status, $orderid = null, $tid = 0)
{
    // 确定跳转链接
    if ($tid == -1) {
        $link = '../user/';
    } elseif ($tid == -2) {
        $link = '../user/regok.php?orderid=' . urlencode($orderid);
    } else {
        // 优先使用 session 中保存的 redirect_url
        session_start();
        if (isset($_SESSION['pay_redirect_url']) && !empty($_SESSION['pay_redirect_url'])) {
            $redirect = $_SESSION['pay_redirect_url'];
            // 安全过滤：仅允许以 / 或 ../ 开头的相对路径，禁止外部 URL
            if (preg_match('/^(?:\/|\.\.\/)[a-zA-Z0-9_\-\/\.\?=&]*$/', $redirect)) {
                $link = '../' . $redirect;
            } else {
                $link = '../?buyok=1'; // 非法则回退
            }
            unset($_SESSION['pay_redirect_url']);
        } else {
            // 【修复】跳转时带上当前订单号，确保查询的是本订单而非其他订单
            if (!empty($orderid)) {
                $link = '../?buyok=1&orderid=' . urlencode($orderid);
            } else {
                $link = '../?buyok=1';
            }
        }
    }

    // 对链接进行 JS 字符串转义，防止 XSS
    $link = addslashes($link);

    echo '<meta charset="utf-8"/><script>window.location.href="' . $link . '";</script>';
    exit;
}