<?php
// 小杰云商城 · 易支付插件兼容层
// 把易支付插件依赖的全局函数适配到商城，全部用 function_exists 保护。

if (!function_exists('ordername_replace')) {
    function ordername_replace($template, $name, $uid = 0, $trade_no = '', $out_trade_no = '')
    {
        if (empty($template)) return $name;
        $replace = array(
            '[name]'    => $name,
            '[uid]'     => $uid,
            '[trade_no]' => $trade_no,
            '[out_trade_no]' => $out_trade_no,
            '[date]'    => date('Ymd'),
            '[time]'    => date('His'),
        );
        return str_replace(array_keys($replace), array_values($replace), $template);
    }
}

if (!function_exists('checkwechat')) {
    function checkwechat()
    {
        $ua = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '';
        return strpos($ua, 'MicroMessenger') !== false;
    }
}

if (!function_exists('checkalipay')) {
    function checkalipay()
    {
        $ua = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '';
        return strpos($ua, 'Alipay') !== false;
    }
}

if (!function_exists('checkmobbileqq')) {
    function checkmobbileqq()
    {
        $ua = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '';
        return (strpos($ua, ' QQ/') !== false || strpos($ua, 'QQ/') !== false) && strpos($ua, 'MQQBrowser') === false ? true : (strpos($ua, ' QQ/') !== false);
    }
}

if (!function_exists('checkdouyin')) {
    function checkdouyin()
    {
        $ua = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '';
        return strpos($ua, 'douyin') !== false || strpos($ua, 'Douyin') !== false || strpos($ua, 'aweme') !== false;
    }
}

if (!function_exists('is_url')) {
    function is_url($url)
    {
        return preg_match('/^https?:\/\//i', $url) ? true : false;
    }
}

// 支付宝内置浏览器 OAuth 取用户标识
if (!function_exists('alipay_oauth')) {
    function alipay_oauth($config)
    {
        return array('', '');   // [$user_type, $user_id]
    }
}

if (!function_exists('checkBlockUser')) {
    function checkBlockUser($userId, $tradeNo = '')
    {
        // 未拿到登录态用户标识时不拦截；需要黑名单风控请安装官方 SDK。
        // 这里刻意不猜任何表名，避免为了「可选功能」再引出一条 SQL 错误。
        return false;
    }
}

if (!function_exists('is_self_url')) {
    function is_self_url($url)
    {
        if (empty($url)) return false;
        $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '';
        return strpos($url, 'http://' . $host) === 0 || strpos($url, 'https://' . $host) === 0;
    }
}

// 跳转中间页（自动提交表单/跳转）
if (!function_exists('submitTemplate')) {
    function submitTemplate($html_text)
    {
        global $conf, $order, $sitename;
        echo '<!DOCTYPE html><html><head><meta charset="utf-8"/>';
        echo '<meta name="viewport" content="width=device-width,initial-scale=1"/>';
        echo '<title>正在为您跳转到支付页面，请稍候...</title></head><body>';
        echo '<p style="position:absolute;left:50%;top:50%;height:35px;margin:-35px 0 0 -160px;padding:20px;font:bold 16px/30px 宋体,Arial;background:#f9fafc;text-indent:10px;border:1px solid #c5d0dc">正在为您跳转到支付页面，请稍候...</p>';
        echo $html_text;
        echo '</body></html>';
        exit;
    }
}

// 异步通知：验签通过后完成订单处理并发货
if (!function_exists('processNotify')) {
        // 发货幂等保护：进程级文件锁，防止并发下同一订单重复发货
    function processNotify_lock($trade_no_out)
    {
        // 锁目录固定落在站点根 cache/，避免多入口 SYSTEM_ROOT/ROOT 定义不一致导致锁文件不同、互斥失效
        $dir = defined('ROOT') ? ROOT . 'cache/'
             : (defined('SYSTEM_ROOT') ? SYSTEM_ROOT . 'cache/' : dirname(dirname(__FILE__)) . '/cache/');
        if (!is_dir($dir)) @mkdir($dir, 0755, true);
        $file = $dir . 'paynotify_' . md5((string)$trade_no_out) . '.lock';
        $fp = @fopen($file, 'c');
        if (!$fp) return null;
        if (!@flock($fp, LOCK_EX)) { @fclose($fp); return null; }
        return $fp;
    }

    function processNotify_unlock($fp)
    {
        if ($fp) { @flock($fp, LOCK_UN); @fclose($fp); }
    }

    function processNotify($order, $trade_no, $buyer = null)
    {
        $trade_no_out = $order['trade_no'];
        $fp = processNotify_lock($trade_no_out);
        // 拿不到锁时明确拒绝，不再静默放行进入 processNotify_do
        if (!$fp) {
            payplugin_log('【拒绝回调】无法获取发货锁 trade_no=' . $trade_no_out);
            return false;
        }
        try {
            $res = processNotify_do($order, $trade_no, $buyer);
        } catch (Exception $e) {
            processNotify_unlock($fp);
            payplugin_log('notify_outer_exception: ' . $e->getMessage());
            return false;
        } catch (Throwable $e) {
            processNotify_unlock($fp);
            payplugin_log('notify_outer_exception: ' . $e->getMessage());
            return false;
        }
        processNotify_unlock($fp);
        return $res;
    }

    function processNotify_do($order, $trade_no, $buyer = null)
    {
        global $DB, $date, $conf;

        $trade_no_out = $order['trade_no'];
        $srow = $DB->getRow("SELECT * FROM pre_pay WHERE trade_no=:trade_no LIMIT 1", array(':trade_no' => $trade_no_out));
        if (!$srow) return false;

        // 已支付直接返回成功，避免重复发货
        // （拿锁后再查一次：等待锁期间可能已被别的进程发货）
        if ($srow['status'] != 0) {
            payplugin_log('【跳过重复发货】订单已处理 trade_no=' . $trade_no_out . ' status=' . $srow['status']);
            return true;
        }

        // 金额二次校验（防篡改）
        if (round(floatval($order['realmoney']), 2) != round(floatval($srow['money']), 2)) return false;
        if (floatval($srow['money']) <= 0) return false;

        // 平台交易号唯一性：一个平台交易号只能对应本站一笔订单
        if ($trade_no !== '' && $trade_no !== null) {
            $dup = $DB->getRow(
                "SELECT trade_no FROM pre_pay WHERE api_trade_no=:a AND trade_no<>:t LIMIT 1",
                array(':a' => $trade_no, ':t' => $trade_no_out)
            );
            if ($dup) {
                payplugin_log('【拒绝发货】平台交易号已被其它订单占用 api_trade_no=' . $trade_no
                    . ' 占用订单=' . $dup['trade_no'] . ' 本单=' . $trade_no_out);
                return false;
            }
        }

        // 金额与平台通知一致，防止串号误发货
        $upMoney = isset($_GET['money']) ? trim((string)$_GET['money']) : '';
        if ($upMoney !== '' && is_numeric($upMoney)) {
            if (abs(floatval($upMoney) - floatval($srow['money'])) > 0.01) {
                payplugin_log('【拒绝发货】金额不符 平台money=' . $upMoney
                    . ' 本单money=' . $srow['money'] . ' 订单=' . $trade_no_out);
                return false;
            }
        }

        try {
            $DB->beginTransaction();
            // 原子占位：execRows 返回真实影响行数，只有恰好抢到 1 行（status 由 0→1）才允许发货
            $updated = $DB->execRows(
                "UPDATE `pre_pay` SET `status`='1', `endtime`=:date, `api_trade_no`=:api_trade_no WHERE `trade_no`=:trade_no AND `status`='0'",
                array(':date' => $date, ':api_trade_no' => $trade_no, ':trade_no' => $trade_no_out)
            );
            if ($updated === 1) {
                $srow = $DB->getRow("SELECT * FROM pre_pay WHERE trade_no=:trade_no LIMIT 1", array(':trade_no' => $trade_no_out));

                // 发货前留痕：事后可直接核对这个订单号到底发过几次货
                payplugin_log('【发货】trade_no=' . $trade_no_out
                    . ' 平台交易号=' . $trade_no
                    . ' 金额=' . $srow['money']
                    . ' tid=' . $srow['tid']
                    . ' 时间=' . date('Y-m-d H:i:s'));

                if (function_exists('processOrder')) processOrder($srow);
                $DB->commit();
                return true;
            }
            $DB->rollBack();
        } catch (Exception $e) {
            if (method_exists($DB, 'rollBack')) @$DB->rollBack();
            payplugin_log('notify_exception: ' . $e->getMessage());
        } catch (Throwable $e) {
            if (method_exists($DB, 'rollBack')) @$DB->rollBack();
            payplugin_log('notify_exception: ' . $e->getMessage());
        }
        return false;
    }
}

// 同步返回：插件验签通过后调用
if (!function_exists('processReturn')) {
    function processReturn($order, $trade_no, $buyer = null)
    {
        global $DB, $date;
        $srow = $DB->getRow("SELECT * FROM pre_pay WHERE trade_no=:trade_no LIMIT 1", array(':trade_no' => $order['trade_no']));
        if (!$srow) return false;
        if ($srow['status'] == 0) {
            // 同步返回时异步通知可能还没到，这里做一次补单
            return processNotify($order, $trade_no, $buyer);
        }
        return true;
    }
}

// 支付成功后跳转：不能直接用 showalert，它用相对路径 '../?buyok=1'
if (!function_exists('payplugin_redirect')) {
    function payplugin_redirect($order, $tid = 0)
    {
        global $DB;
        $trade_no = is_array($order) ? $order['trade_no'] : $order;
        if ($tid === 0) {
            $srow = $DB->getRow("SELECT tid FROM pre_pay WHERE trade_no=:t LIMIT 1", array(':t' => $trade_no));
            $tid = $srow ? intval($srow['tid']) : 0;
        }

        // 站点绝对根地址，如 https://xjysc.yunshop.asia/
        $base = class_exists('\lib\PayPlugin') ? \lib\PayPlugin::baseUrl() : '/';
        $base = rtrim($base, '/') . '/';

        // tid=-1 充值余额 → 用户中心；tid=-2 开通站点 → 开通成功页
        if ($tid == -1) {
            $link = $base . 'user/';
        } elseif ($tid == -2) {
            $link = $base . 'user/regok.php?orderid=' . urlencode($trade_no);
        } else {
            $link = $base . '?buyok=1&orderid=' . urlencode($trade_no);
            // 商城支持 session 里指定跳转目标（相对路径），转成绝对地址
            if (session_status() === PHP_SESSION_NONE) @session_start();
            if (!empty($_SESSION['pay_redirect_url'])) {
                $redirect = $_SESSION['pay_redirect_url'];
                // 安全过滤：只允许站内相对路径
                if (preg_match('/^(?:\/|\.\.\/)?[a-zA-Z0-9_\-\/\.\?=&]*$/', $redirect) && !preg_match('#^https?://#i', $redirect)) {
                    $link = $base . ltrim($redirect, '/');
                }
                unset($_SESSION['pay_redirect_url']);
            }
        }

        echo '<meta charset="utf-8"/>';
        echo '<meta http-equiv="refresh" content="0;url=' . htmlspecialchars($link) . '">';
        echo '<div style="padding:40px;text-align:center;font-size:16px;color:#09bb07">支付成功，正在跳转...</div>';
        echo '<script>window.location.replace(' . json_encode($link) . ');</script>';
        exit;
    }
}

// 判断支付方式是否可用（替代 $conf['alipay_api'] 等开关）
if (!function_exists('payplugin_enabled')) {
    function payplugin_enabled($type, &$conf, $blockpay = '')
    {
        if (!class_exists('\lib\PayType')) {
            $r = defined('ROOT') ? ROOT : dirname(dirname(__FILE__)) . '/';
            if (file_exists($r . 'includes/lib/PayType.php')) require_once $r . 'includes/lib/PayType.php';
        }
        // 有支付方式表就按「支付方式开关 + 通道 + 设备」判断
        if (class_exists('\lib\PayType')) {
            try {
                return \lib\PayType::available($type, $conf, $blockpay);
            } catch (Exception $e) {
            } catch (Throwable $e) {
            }
        }
        // 老库没有 pay_type 表时，退化为「有无启用通道」
        if (!class_exists('\lib\PayPlugin')) {
            $r = defined('ROOT') ? ROOT : dirname(dirname(__FILE__)) . '/';
            if (file_exists($r . 'includes/lib/PayPlugin.php')) require_once $r . 'includes/lib/PayPlugin.php';
        }
        if (is_array($conf) && !empty($conf['forcermb'])) return 0;
        if (!empty($blockpay)) {
            $arr = is_array($blockpay) ? $blockpay : explode(',', $blockpay);
            if (in_array($type, $arr)) return 0;
        }
        return class_exists('\lib\PayPlugin') && \lib\PayPlugin::hasChannel($type) ? 1 : 0;
    }
}

// 前台可用的支付方式列表（供模板动态渲染，模板不认时也不影响旧字段）
if (!function_exists('payplugin_types')) {
    function payplugin_types(&$conf, $blockpay = '')
    {
        if (!class_exists('\lib\PayType')) {
            $r = defined('ROOT') ? ROOT : dirname(dirname(__FILE__)) . '/';
            if (file_exists($r . 'includes/lib/PayType.php')) require_once $r . 'includes/lib/PayType.php';
        }
        if (!class_exists('\lib\PayType')) return array();
        try {
            return \lib\PayType::frontList($conf, $blockpay);
        } catch (Exception $e) {
            return array();
        } catch (Throwable $e) {
            return array();
        }
    }
}

// 简易日志
if (!function_exists('payplugin_log')) {
    function payplugin_log($msg)
    {
        $dir = defined('SYSTEM_ROOT') ? SYSTEM_ROOT . 'log/' : dirname(__FILE__) . '/log/';
        if (!is_dir($dir)) @mkdir($dir, 0755, true);
        @file_put_contents($dir . 'payplugin.log', date('Y-m-d H:i:s') . ' | ' . $msg . "\n", FILE_APPEND);
    }
}

// 支付方式小图标路径
if (!function_exists('payplugin_icon')) {
    function payplugin_icon($name, $imgbase = './assets/img/')
    {
        $root = defined('ROOT') ? ROOT : dirname(dirname(__FILE__)) . '/';
        // 1) 插件自带图标（前台相对路径 ./plugins/{name}/icon.svg|png）
        foreach (array('svg', 'png') as $ext) {
            if (is_file($root . 'plugins/' . $name . '/icon.' . $ext)) {
                return './plugins/' . $name . '/icon.' . $ext;
            }
        }
        // 2) 站点内置图标
        $map = array(
            'alipay'   => 'alipay.png',
            'wxpay'    => 'wxpay.png',
            'qqpay'    => 'qqpay.png',
            'rmb'      => 'rmb.png',
            'bank'     => 'unionpay.png',
            'usdt'     => 'usdt.png',
            'usdt_pay' => 'usdt.png',
        );
        if (isset($map[$name])) {
            $rel = rtrim($imgbase, '/') . '/' . $map[$name];
            $abs = $root . ltrim(str_replace('./', '', $rel), '/');
            if (is_file($abs)) return $rel;
        }
        return '';
    }
}

// 渲染「支付方式选择」layui radio 列表
if (!function_exists('payplugin_pay_options')) {
    function payplugin_pay_options(&$conf, $blockpay = '', $imgbase = './assets/img/')
    {
        // 引擎没加载时，退化为原来的三个开关（保证不白屏）
        if (!function_exists('payplugin_types')) return '';

        $list = payplugin_types($conf, $blockpay);

        // 老库没有 pay_type 表：回退按 $conf 老开关
        if (empty($list) && is_array($conf)) {
            $legacy = array('alipay' => '支付宝', 'wxpay' => '微信', 'qqpay' => 'QQ钱包');
            foreach ($legacy as $k => $v) {
                if (!empty($conf[$k . '_api']) && $conf[$k . '_api'] != 0) {
                    $list[] = array('name' => $k, 'showname' => $v, 'icon' => '');
                }
            }
        }

        $html = '';
        foreach ($list as $t) {
            $name  = $t['name'];
            $title = isset($t['showname']) && $t['showname'] !== '' ? $t['showname'] : $name;
            $ic    = payplugin_icon($name, $imgbase);
            // 图标是受控路径，原样输出；名称来自数据库，需转义
            $img   = $ic ? '<img src=\'' . $ic . '\' width=\'13px\' /> ' : '';
            $label = $img . htmlspecialchars($title, ENT_QUOTES, 'UTF-8');

            $html .= '<div style="padding: 0.3em;border-radius: 0.3em;line-height: 2em;height: 2.5em;">' . "\n";
            $html .= '    <input type="radio" name="pay" value="' . htmlspecialchars($name, ENT_QUOTES) . '"' . "\n";
            $html .= '           title="<p style=\'width:100%\'>' . $label . '</p>">' . "\n";
            $html .= '</div>' . "\n";
        }
        return $html;
    }
}
