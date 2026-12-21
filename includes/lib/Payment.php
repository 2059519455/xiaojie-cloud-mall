<?php
// 支付结果输出器（兼容易支付 \lib\Payment 调用约定）

namespace lib;

class Payment
{
        // 统一输出插件返回结果
    public static function echoDefault($result)
    {
        global $conf, $order, $ordername, $sitename, $siteurl, $channel;

        if (!is_array($result)) return false;
        $type = isset($result['type']) ? $result['type'] : '';
        if (!$type) return false;

        $isSubmit = !empty($result['submit']);
        $paypageRoot = defined('PAYPAGE_ROOT') ? PAYPAGE_ROOT : dirname(dirname(__DIR__)) . '/other/paypage/';

        switch ($type) {
            case 'jump': // 跳转支付
                $url = $result['url'];

                // 跳转模式改 POST 提交：平台伪静态 rewrite ^/api/$ /api.php?s=$1
                $postForm = self::buildPostForm($url);
                if ($postForm) {
                    $html = $postForm;
                } else {
                    $html = '<script>window.location.replace(\'' . $url . '\');</script>';
                }
                if ($isSubmit) {
                    self::submitPage($html);
                } else {
                    echo $html;
                }
                break;

            case 'html': // 输出HTML（多是自动提交表单）
                $html = isset($result['data']) ? $result['data'] : '';
                if ($isSubmit && substr(ltrim($html), 0, 5) == '<form') {
                    self::submitPage($html);
                } else {
                    echo $html;
                }
                break;

            case 'json': // 输出JSON
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(isset($result['data']) ? $result['data'] : $result, JSON_UNESCAPED_UNICODE);
                break;

            case 'page': // 渲染收银台
                if (isset($result['data']) && is_array($result['data'])) {
                    extract($result['data']);
                    $GLOBALS['pay_data'] = $result['data'];
                }
                self::shareVars($result);

                // 插件自带模板优先（如 USDT 链上收银台需要展示地址+金额+二维码）
                $tplPage = isset($result['page']) ? preg_replace('/[^a-zA-Z0-9_\-]/', '', $result['page']) : '';
                if ($tplPage !== '') {
                    $tplFile = $paypageRoot . $tplPage . '.php';
                    if (file_exists($tplFile)) { include $tplFile; break; }
                }

                // 插件指定的 page 是易支付自己的模板名，商城没有对应文件，
                // 统一走商城风格收银台（详见 PAYPAGE_FORCE_UNIFIED 说明）
                if (!self::forceUnified()) {
                    $page = $paypageRoot . preg_replace('/[^a-zA-Z0-9_\-]/', '', $result['page']) . '.php';
                    if (file_exists($page)) { include $page; break; }
                }
                include $paypageRoot . 'qrcode.php';
                break;

            case 'qrcode': // 扫码支付页
                self::shareVars($result);
                // 同上：默认强制统一收银台，保证视觉一致且不加载第三方库
                if (!self::forceUnified()) {
                    $page = isset($result['page']) ? $result['page'] : '';
                    $pageFile = $paypageRoot . preg_replace('/[^a-zA-Z0-9_\-]/', '', $page) . '.php';
                    if ($page && file_exists($pageFile)) { include $pageFile; break; }
                }
                include $paypageRoot . 'qrcode.php';
                break;

            case 'scheme': // 微信/支付宝小程序 urlscheme
                $url = isset($result['url']) ? $result['url'] : '';
                self::shareVars($result);
                if (!self::forceUnified()) {
                    $page = isset($result['page']) ? $result['page'] : '';
                    $pageFile = $paypageRoot . preg_replace('/[^a-zA-Z0-9_\-]/', '', $page) . '.php';
                    if ($page && file_exists($pageFile)) { include $pageFile; break; }
                }
                // 统一收银台：把 scheme 当普通链接展示，由用户点击触发，不自动跳转
                include $paypageRoot . 'qrcode.php';
                break;

            case 'return': // 同步跳转回来源
                if (function_exists('payplugin_redirect')) payplugin_redirect($order);
                echo '<meta charset="utf-8"/><script>window.location.href="/";</script>';
                break;

            case 'ok': // 支付成功页
                if (function_exists('payplugin_redirect')) payplugin_redirect($order);
                break;

            case 'error': // 错误提示
                $msg = isset($result['msg']) ? $result['msg'] : '支付失败';
                if (function_exists('sysmsg')) {
                    sysmsg($msg);
                } else {
                    echo '<meta charset="utf-8"/><div style="padding:40px;text-align:center;font-size:16px">' . htmlspecialchars($msg) . '</div>';
                }
                break;

            default:
                if (isset($result['data'])) echo $result['data'];
                break;
        }
        return true;
    }

    // 跳转支付是否改用 POST 表单提交
    public static function jumpUsePost()
    {
        return defined('PAY_JUMP_USE_POST') ? (bool)PAY_JUMP_USE_POST : true;
    }

        // 把带 sign 的跳转 URL 转成自动提交的 POST 表单（无 sign 则保持 GET）
    public static function buildPostForm($url)
    {
        if (!self::jumpUsePost()) return '';
        if (!$url || strpos($url, '?') === false) return '';

        $pos   = strpos($url, '?');
        $base  = substr($url, 0, $pos);
        $query = substr($url, $pos + 1);
        // 去掉可能存在的 #fragment
        if (($h = strpos($query, '#')) !== false) $query = substr($query, 0, $h);
        if ($query === '') return '';

        $params = array();
        parse_str($query, $params);
        if (empty($params['sign'])) return '';   // 无签名 → 保持原 GET 跳转

        $html = '<form id="payjump" name="payjump" action="' . htmlspecialchars($base, ENT_QUOTES, 'UTF-8') . '" method="post">';
        foreach ($params as $k => $v) {
            if (is_array($v)) continue;
            $html .= '<input type="hidden" name="' . htmlspecialchars($k, ENT_QUOTES, 'UTF-8')
                   . '" value="' . htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8') . '"/>';
        }
        $html .= '</form><script>document.forms["payjump"].submit();</script>';
        return $html;
    }

    // 是否强制使用统一收银台
    public static function forceUnified()
    {
        return defined('PAYPAGE_FORCE_UNIFIED') ? (bool)PAYPAGE_FORCE_UNIFIED : true;
    }

    // 把订单/金额/二维码等变量同时写入全局
    public static function shareVars($result)
    {
        global $order, $channel, $conf, $siteurl;
        $GLOBALS['result']    = $result;
        $GLOBALS['code_url']  = isset($result['url']) ? $result['url'] : '';
        $GLOBALS['pay_type']  = isset($result['page']) ? $result['page'] : 'qrcode';
        $GLOBALS['order']     = $order;
        $GLOBALS['channel']   = isset($channel) ? $channel : null;
        $GLOBALS['conf']      = $conf;
        $GLOBALS['siteurl']   = $siteurl;
        $GLOBALS['money']     = isset($order['realmoney']) ? $order['realmoney'] : (isset($order['money']) ? $order['money'] : 0);
        $GLOBALS['trade_no']  = isset($order['trade_no']) ? $order['trade_no'] : (defined('TRADE_NO') ? TRADE_NO : '');
        $GLOBALS['ordername'] = isset($order['name']) ? $order['name'] : '';
        return true;
    }

        // 跳转中间页
    public static function submitPage($html_text)
    {
        echo '<!DOCTYPE html><html><head><meta charset="utf-8"/>';
        echo '<meta name="viewport" content="width=device-width,initial-scale=1"/>';
        echo '<title>正在为您跳转到支付页面，请稍候...</title>';
        echo '<style>body{margin:0;padding:0}p{position:absolute;left:50%;top:50%;height:35px;margin:-35px 0 0 -160px;padding:20px;font:bold 16px/30px "宋体",Arial;background:#f9fafc;text-indent:10px;border:1px solid #c5d0dc}</style>';
        echo '</head><body><p>正在为您跳转到支付页面，请稍候...</p>';
        echo $html_text;
        echo '</body></html>';
        exit;
    }

    // 加锁执行
    public static function lockPayData($trade_no, $callback)
    {
        global $DB;
        $lockFile = defined('SYSTEM_ROOT') ? SYSTEM_ROOT . 'cache/' : sys_get_temp_dir() . '/';
        if (!is_dir($lockFile)) @mkdir($lockFile, 0755, true);
        $fp = @fopen($lockFile . 'paylock_' . md5($trade_no) . '.lock', 'w');
        if ($fp) @flock($fp, LOCK_EX);
        try {
            $res = call_user_func($callback);
        } catch (Exception $e) {
            if ($fp) { @flock($fp, LOCK_UN); @fclose($fp); }
            throw $e;
        }
        if ($fp) { @flock($fp, LOCK_UN); @fclose($fp); }
        return $res;
    }

        // 记录支付链接（供订单复用，可空实现）
    public static function updateOrderPayUrl($trade_no, $url)
    {
        global $DB;
        try {
            $DB->exec("UPDATE pre_pay SET api_trade_no=api_trade_no WHERE trade_no=:t", array(':t' => $trade_no));
        } catch (Exception $e) {
        }
        return true;
    }

        // 供插件调用：查询订单是否已支付
    public static function isPaid($trade_no)
    {
        global $DB;
        $row = $DB->getRow("SELECT status FROM pre_pay WHERE trade_no=:t LIMIT 1", array(':t' => $trade_no));
        return $row && $row['status'] > 0;
    }
}
