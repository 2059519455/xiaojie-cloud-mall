<?php
namespace sup;

// 防暴力破解（全新）：IP+场景维度，30分钟窗口，5次锁15分钟
class Security
{
    const WINDOW = 1800, MAX_FAIL = 5, LOCK_TIME = 900;

    private static function file($scene, $ip)
    {
        $dir = defined('ROOT') ? ROOT . 'cache/' : dirname(__DIR__, 2) . '/cache/';
        return $dir . 'sup_sec_' . md5($scene . '|' . $ip) . '.json';
    }
    private static function read($scene, $ip)
    {
        $f = self::file($scene, $ip);
        if (!file_exists($f)) return array('fail' => 0, 'last' => 0, 'lock_until' => 0);
        $d = json_decode(@file_get_contents($f), true);
        if (!is_array($d)) return array('fail' => 0, 'last' => 0, 'lock_until' => 0);
        return array('fail' => intval(isset($d['fail']) ? $d['fail'] : 0),
            'last' => intval(isset($d['last']) ? $d['last'] : 0),
            'lock_until' => intval(isset($d['lock_until']) ? $d['lock_until'] : 0));
    }
    private static function write($scene, $ip, $d) { @file_put_contents(self::file($scene, $ip), json_encode($d), LOCK_EX); }

    public static function enabled()
    {
        global $DB;
        $h = $DB->getColumn("SELECT v FROM pre_config WHERE k='security_hardening' LIMIT 1");
        $b = $DB->getColumn("SELECT v FROM pre_config WHERE k='sec_brute_enabled' LIMIT 1");
        return intval($h) === 1 && (($b === null) ? true : intval($b) === 1);
    }
    public static function allow($scene, $ip)
    {
        $d = self::read($scene, $ip);
        if ($d['lock_until'] > time()) {
            return array('allow' => false, 'msg' => '尝试次数过多，请 ' . ceil(($d['lock_until'] - time()) / 60) . ' 分钟后再试');
        }
        if ($d['lock_until'] > 0 && $d['lock_until'] <= time()) self::write($scene, $ip, array('fail' => 0, 'last' => 0, 'lock_until' => 0));
        return array('allow' => true, 'msg' => '');
    }
    public static function fail($scene, $ip)
    {
        $d = self::read($scene, $ip); $now = time();
        $fail = ($now - $d['last'] < self::WINDOW) ? $d['fail'] + 1 : 1;
        $lock = 0;
        if ($fail >= self::MAX_FAIL) { $lock = $now + self::LOCK_TIME; $fail = 0; }
        self::write($scene, $ip, array('fail' => $fail, 'last' => $now, 'lock_until' => $lock));
        return $lock > 0;
    }
    public static function clear($scene, $ip) { self::write($scene, $ip, array('fail' => 0, 'last' => 0, 'lock_until' => 0)); }
}
