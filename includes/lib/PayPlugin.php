<?php
// 小杰云商城 · 易支付插件引擎（PayPlugin）

namespace lib;

use Exception;

class PayPlugin
{
        // 插件根目录
    public static function root()
    {
        if (defined('PAYPLUGIN_ROOT')) return PAYPLUGIN_ROOT;
        $root = defined('ROOT') ? ROOT : dirname(dirname(__DIR__)) . '/';
        return $root . 'plugins/';
    }

        // 扫描插件目录，返回所有插件名
    public static function getList()
    {
        $dir = self::root();
        $list = array();
        if (!is_dir($dir)) return $list;

        $items = @scandir($dir);
        if (!$items) {
            $handle = @opendir($dir);
            if (!$handle) return $list;
            $items = array();
            while (false !== ($f = readdir($handle))) $items[] = $f;
            closedir($handle);
        }

        foreach ($items as $file) {
            if ($file == '.' || $file == '..') continue;
            if (strpos($file, '.') !== false) continue;
            $sub = rtrim($dir, '/') . '/' . $file . '/';
            if (!is_dir($sub)) continue;
            // 严格匹配：{name}/{name}_plugin.php
            if (file_exists($sub . $file . '_plugin.php')) {
                $list[] = $file;
                continue;
            }
            // 宽松匹配：目录内任意 *_plugin.php（兼容目录名与文件名不一致的情况）
            $found = @glob($sub . '*_plugin.php');
            if (!empty($found)) $list[] = $file;
        }
        $list = array_unique($list);
        sort($list);
        return $list;
    }

        // 读取插件声明 $info
    public static function getConfig($name)
    {
        $filename = self::root() . $name . '/' . $name . '_plugin.php';
        $classname = '\\' . $name . '_plugin';
        if (!file_exists($filename)) return false;
        if (!class_exists($classname, false)) {
            include_once $filename;
        }
        if (class_exists($classname, false) && property_exists($classname, 'info')) {
            $info = $classname::$info;
            if (!isset($info['name'])) $info['name'] = $name;
            if (!isset($info['showname'])) $info['showname'] = $name;
            if (!isset($info['inputs'])) $info['inputs'] = array();
            if (!isset($info['types'])) $info['types'] = array();
            return $info;
        }
        return false;
    }

    public static function exists($name)
    {
        return file_exists(self::root() . $name . '/' . $name . '_plugin.php');
    }

        // 插件是否支持某支付方式
    public static function supportType($name, $type)
    {
        $info = self::getConfig($name);
        if (!$info) return false;
        if (empty($info['types'])) return true; // 未声明则不过滤
        return in_array($type, $info['types']);
    }

        // 数据库插件表（可选，用于后台展示）

    public static function getAll()
    {
        global $DB;
        try {
            return $DB->getAll("SELECT * FROM pre_pay_plugin ORDER BY name ASC");
        } catch (Exception $e) {
            return array();
        }
    }

    public static function get($name)
    {
        global $DB;
        try {
            return $DB->getRow("SELECT * FROM pre_pay_plugin WHERE name=:name LIMIT 1", array(':name' => $name));
        } catch (Exception $e) {
            return false;
        }
    }

        // 扫描目录并同步进数据库
    public static function updateAll()
    {
        global $DB;
        $DB->exec("TRUNCATE TABLE pre_pay_plugin");
        foreach (self::getList() as $name) {
            $info = self::getConfig($name);
            if (!$info) continue;
            if ($info['name'] != $name) continue;
            $DB->insert('pay_plugin', array(
                'name'      => $info['name'],
                'showname'  => isset($info['showname']) ? $info['showname'] : $name,
                'author'    => isset($info['author']) ? $info['author'] : '',
                'link'      => isset($info['link']) ? $info['link'] : '',
                'types'     => is_array($info['types']) ? implode(',', $info['types']) : '',
                'addtime'   => date('Y-m-d H:i:s'),
            ));
        }
        return true;
    }


    // 构造插件需要的 $order
    public static function buildOrder($trade_no)
    {
        global $DB, $conf, $clientip;
        $srow = $DB->getRow("SELECT * FROM pre_pay WHERE trade_no=:trade_no LIMIT 1", array(':trade_no' => $trade_no));
        if (!$srow) return false;

        $order = array(
            'trade_no'      => $srow['trade_no'],
            'out_trade_no'  => $srow['trade_no'],
            'name'          => $srow['name'],
            'money'         => $srow['money'],
            'realmoney'     => $srow['money'],
            'type'          => $srow['type'],
            'typename'      => $srow['type'],
            'uid'           => $srow['userid'],
            'zid'           => $srow['zid'],
            'tid'           => $srow['tid'],
            'num'           => $srow['num'],
            'input'         => $srow['input'],
            'ip'            => $srow['ip'],
            'status'        => $srow['status'],
            'addtime'       => $srow['addtime'],
            'endtime'       => $srow['endtime'],
            'api_trade_no'  => $srow['api_trade_no'],
            'channel'       => intval($srow['channel']),
            'subchannel'    => 0,
            'plugin'        => '',
            'combine'       => 0,
            'srow'          => $srow,   // 商城原始订单行，便于二开
        );
        return $order;
    }

    // 构造插件需要的 $channel
    public static function buildChannel($channelId)
    {
        global $DB;
        if (!$channelId) return false;
        $row = $DB->getRow("SELECT * FROM pre_pay_channel WHERE id=:id LIMIT 1", array(':id' => intval($channelId)));
        if (!$row) return false;

        $channel = array(
            'id'       => $row['id'],
            'plugin'   => $row['plugin'],
            'name'     => $row['name'],
            'type'     => $row['type'],
            'apptype'  => isset($row['apptype']) && $row['apptype'] !== ''
                ? explode(',', $row['apptype']) : array(),
            'status'   => $row['status'],
            'weight'   => $row['weight'],
            'minmoney' => $row['minmoney'],
            'maxmoney' => $row['maxmoney'],
            'appurl'   => $row['appurl'],
            'appid'    => $row['appid'],
            'appkey'   => $row['appkey'],
            'appsecret' => $row['appsecret'],
            'appmchid' => $row['appmchid'],
            'appswitch' => $row['appswitch'],
        );
        // 动态扩展参数（未来新插件新增任何字段都能自动带上）
        if (!empty($row['config'])) {
            $extra = json_decode($row['config'], true);
            if (is_array($extra)) {
                foreach ($extra as $k => $v) {
                    if ($k === 'apptype') {
                        // 保存时是逗号分隔字符串（或旧数据里的数组），
                        // 插件统一按 in_array($channel['apptype']) 使用，必须是数组。
                        if (is_array($v)) {
                            $channel['apptype'] = array_values(array_filter($v, 'strlen'));
                        } else {
                            $s = trim((string)$v);
                            $channel['apptype'] = ($s === '') ? array() : explode(',', $s);
                        }
                        continue;
                    }
                    if (!isset($channel[$k]) || $channel[$k] === '' || $channel[$k] === null) {
                        $channel[$k] = $v;
                    }
                }
            }
        }

        // 运行时再清洗一次（老数据没经过保存清洗的也能救回来）
        foreach ($channel as $k => $v) {
            if (is_string($v)) $channel[$k] = \lib\PayChannel::clean($v, $k);
        }
        // 接口地址必须以 / 结尾
        if (!empty($channel['appurl']) && substr($channel['appurl'], -1) !== '/') {
            $channel['appurl'] = $channel['appurl'] . '/';
        }
        return $channel;
    }

    // 按支付方式挑选可用渠道
        // 挑选通道
    public static function pickChannel($type, $money = 0, $scene = 0)
    {
        global $DB, $conf;
        $rows = $DB->getAll("SELECT * FROM pre_pay_channel WHERE type=:type AND status=1 ORDER BY weight DESC, id ASC", array(':type' => $type));
        if (!$rows) return false;
        $ok = array();
        foreach ($rows as $row) {
            if (!self::exists($row['plugin'])) continue;
            if ($row['minmoney'] > 0 && $money > 0 && $money < $row['minmoney']) continue;
            if ($row['maxmoney'] > 0 && $money > 0 && $money > $row['maxmoney']) continue;
            $ok[] = $row;
        }
        if (!$ok) return false;

        // 按场景优先：命中专属场景就只用专属的，否则只用通用的
        $scene = intval($scene);
        if ($scene > 0) {
            $hit = array();
            foreach ($ok as $r) {
                if (intval(isset($r['scene']) ? $r['scene'] : 0) === $scene) $hit[] = $r;
            }
            if ($hit) $ok = $hit;
            else {
                $common = array();
                foreach ($ok as $r) {
                    if (intval(isset($r['scene']) ? $r['scene'] : 0) === 0) $common[] = $r;
                }
                if ($common) $ok = $common;
            }
        }
        // 权重随机
        $total = 0;
        foreach ($ok as $r) $total += max(1, intval($r['weight']));
        $rand = mt_rand(1, $total);
        $cur = 0;
        foreach ($ok as $r) {
            $cur += max(1, intval($r['weight']));
            if ($rand <= $cur) return intval($r['id']);
        }
        return intval($ok[0]['id']);
    }

    // 定时任务入口：调用各插件的 cron 做主动补单
    public static function cronCheck()
    {
        $done = array();
        foreach (self::getList() as $name) {
            $file = self::root() . $name . '/' . $name . '_plugin.php';
            if (!file_exists($file)) continue;
            $class = '\\' . $name . '_plugin';
            try {
                if (!class_exists($class, false)) include_once $file;
                if (!class_exists($class, false)) continue;
                if (!method_exists($class, 'cron')) continue;
                $n = call_user_func(array($class, 'cron'));
                if ($n) $done[$name] = intval($n);
            } catch (Exception $e) {
                if (function_exists('payplugin_log')) payplugin_log('cron 异常 ' . $name . ': ' . $e->getMessage());
            } catch (Throwable $e) {
                if (function_exists('payplugin_log')) payplugin_log('cron 异常 ' . $name . ': ' . $e->getMessage());
            }
        }
        return $done;
    }

        // 某支付方式是否存在启用的插件通道
    public static function hasChannel($type)
    {
        global $DB;
        try {
            $c = $DB->getColumn("SELECT COUNT(*) FROM pre_pay_channel WHERE type=:type AND status=1", array(':type' => $type));
            return intval($c) > 0;
        } catch (Exception $e) {
            return false;
        }
    }


        // 执行插件方法
    public static function run($plugin, $func, $trade_no)
    {
        global $DB, $conf, $siteurl, $channel, $order, $ordername, $sitename, $clientip, $device, $mdevice, $date;

        if (!preg_match('/^[a-zA-Z0-9_]+$/', $plugin)) throw new Exception('插件名不合法');
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $func)) throw new Exception('方法名不合法');

        $filename  = self::root() . $plugin . '/' . $plugin . '_plugin.php';
        $classname = '\\' . $plugin . '_plugin';
        if (!file_exists($filename)) throw new Exception('支付插件不存在：' . $plugin);

        //订单
        $order = self::buildOrder($trade_no);
        if (!$order) throw new Exception('该订单号不存在，请返回来源地重新发起请求！');

        //渠道（以订单绑定的渠道为准）
        $channel = self::buildChannel($order['channel']);
        if (!$channel) throw new Exception('当前支付通道信息不存在');
        if (!empty($channel['plugin']) && $channel['plugin'] != $plugin) {
            // 订单实际绑定了别的插件，以订单为准重新定位
            $plugin    = $channel['plugin'];
            $filename  = self::root() . $plugin . '/' . $plugin . '_plugin.php';
            $classname = '\\' . $plugin . '_plugin';
            if (!file_exists($filename)) throw new Exception('支付插件不存在：' . $plugin);
        }
        $order['plugin'] = $plugin;

        //站点地址（插件里的 $siteurl 必须是站点根，而不是 /other/）
        $baseurl = self::baseUrl();
        $siteurl = $baseurl;
        $sitename = $conf['sitename'];
        // localurl 是插件拼接 notify_url 的前缀；后台可自定义（伪静态没配好时的兜底方案）
        if (!empty($conf['pay_localurl'])) {
            $conf['localurl'] = rtrim($conf['pay_localurl'], '/') . '/';
        } elseif (empty($conf['localurl'])) {
            $conf['localurl'] = $baseurl;
        }
        if (empty($conf['ordername'])) $conf['ordername'] = '';
        $ordername = !empty($conf['ordername']) ? ordername_replace($conf['ordername'], $order['name'], $order['trade_no']) : $order['name'];
        if (!isset($clientip) || !$clientip) $clientip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';

        //插件运行环境常量
        if (!defined('IN_PLUGIN')) define('IN_PLUGIN', true);
        if (!defined('PAY_ROOT'))  define('PAY_ROOT', self::root() . $plugin . '/');
        if (!defined('TRADE_NO'))  define('TRADE_NO', $trade_no);

        if (!class_exists($classname, false)) include_once $filename;
        if (!class_exists($classname, false)) throw new Exception('插件类不存在：' . $classname);

        // mapi 未实现时自动降级到 submit
        if (!method_exists($classname, $func)) {
            if ($func == 'mapi' && method_exists($classname, 'submit')) {
                $func = 'submit';
            } else {
                throw new Exception('插件方法不存在：' . $func);
            }
        }

        $result = call_user_func(array($classname, $func));
        if ($func == 'submit' || $func == 'mapi') {
            if (is_array($result)) $result['submit'] = true;
        }
        return $result;
    }

    // 后台/其它场景调用插件
    public static function call($func, $channel, $bizParam = null)
    {
        global $DB, $conf, $siteurl, $order, $ordername, $clientip;
        $plugin = $channel['plugin'];
        $filename  = self::root() . $plugin . '/' . $plugin . '_plugin.php';
        $classname = '\\' . $plugin . '_plugin';
        if (!file_exists($filename)) return array('code' => -1, 'msg' => '支付插件不存在');

        $oldchannel = isset($channel) ? $channel : null;
        $GLOBALS['channel'] = $channel;
        if (!defined('IN_PLUGIN')) define('IN_PLUGIN', true);
        if (!defined('PAY_ROOT'))  define('PAY_ROOT', self::root() . $plugin . '/');
        include_once $filename;
        if (!class_exists($classname, false) || !method_exists($classname, $func)) {
            return array('code' => -1, 'msg' => '插件方法不存在：' . $func);
        }
        try {
            $res = $bizParam ? call_user_func(array($classname, $func), $channel, $bizParam) : call_user_func(array($classname, $func), $channel);
        } catch (Exception $e) {
            return array('code' => -1, 'msg' => $e->getMessage());
        }
        if (is_array($res) && isset($res['code'])) return $res;
        return array('code' => 0, 'data' => $res);
    }

        // 站点根 URL（含域名，以 / 结尾）
    public static function baseUrl()
    {
        global $conf;
        if (!empty($conf['localurl'])) return rtrim($conf['localurl'], '/') . '/';
        $https = false;
        if (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443) $https = true;
        elseif (isset($_SERVER['HTTPS']) && (strtolower($_SERVER['HTTPS']) == 'on' || $_SERVER['HTTPS'] == '1')) $https = true;
        elseif (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] == 'https') $https = true;
        elseif (isset($_SERVER['REQUEST_SCHEME']) && $_SERVER['REQUEST_SCHEME'] == 'https') $https = true;
        $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
        return ($https ? 'https://' : 'http://') . $host . '/';
    }

        // 支付路由 URL
    public static function url($act, $trade_no)
    {
        return self::baseUrl() . 'pay.php?act=' . $act . '&trade_no=' . $trade_no;
    }

        // 插件是否支持退款
    public static function isrefund($name)
    {
        $filename  = self::root() . $name . '/' . $name . '_plugin.php';
        $classname = '\\' . $name . '_plugin';
        if (!file_exists($filename)) return false;
        include_once $filename;
        return class_exists($classname, false) && method_exists($classname, 'refund');
    }

        // 卸载（删除目录）
    public static function uninstall($name)
    {
        global $DB;
        $dir = self::root() . $name . '/';
        if (!is_dir($dir)) return false;
        try {
            $DB->exec("DELETE FROM pre_pay_channel WHERE plugin=:p", array(':p' => $name));
            $DB->exec("DELETE FROM pre_pay_plugin WHERE name=:p", array(':p' => $name));
        } catch (Exception $e) {
        }
        self::deldir($dir);
        return !is_dir($dir);
    }

    public static function deldir($dir)
    {
        if (!is_dir($dir)) return;
        $handle = opendir($dir);
        while (false !== ($f = readdir($handle))) {
            if ($f == '.' || $f == '..') continue;
            $p = $dir . $f;
            is_dir($p) ? self::deldir($p . '/') : @unlink($p);
        }
        closedir($handle);
        @rmdir($dir);
    }
}
