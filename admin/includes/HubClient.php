<?php
// 站长联动通用客户端（可发布到其它接入站点）
if (!defined('IN_CRONLITE')) exit();

class HubClient
{
    const API_BASE = 'https://auth.xjyvps.cn/api/';
    const PORTAL   = 'https://auth.xjyvps.cn/portal/';
    const CFG_KEY  = 'hub_config';
    const TIMEOUT  = 8;
    const CONNECT  = 5;
    // 接入方式标识：小杰云商城原生内置为 true；发布到第三方站点的客户端包改为 false
    const NATIVE_MODE = true;
    const APP_CODE    = 'xjysc';
    const APP_VERSION = 'V1.0.12';
    const NATIVE_MARK = 'xjysc_hub_native_v1';

    private $db;
    private $cfg = null;
    public $error = '';

    public function __construct($db = null) {
        global $DB;
        $this->db = $db ? $db : $DB;
    }

    public static function normalizeDomain($host) {
        $d = strtolower(trim((string)$host));
        $d = preg_replace('#:\d+$#', '', $d);
        $d = preg_replace('#^www\.#', '', $d);
        return $d;
    }

    public static function currentDomain() {
        return self::normalizeDomain(isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '');
    }

    public function cfg() {
        if ($this->cfg !== null) return $this->cfg;
        $row = $this->db->getRow("SELECT v FROM pre_config WHERE k=:k LIMIT 1", array(':k' => self::CFG_KEY));
        $cfg = $row && !empty($row['v']) ? json_decode($row['v'], true) : array();
        $this->cfg = is_array($cfg) ? $cfg : array();
        return $this->cfg;
    }

    public function saveCfg($cfg) {
        $this->cfg = $cfg;
        saveSetting(self::CFG_KEY, json_encode($cfg, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        return true;
    }

    public function bound() {
        $c = $this->cfg();
        return !empty($c['station_id']) && !empty($c['station_secret']);
    }

    // 附加配置：账号密码 + 归属验证码，完成站点归属权验证并保存密钥
    public function bind($username, $password, $vcode) {
        $params = array(
            'act' => 'bind',
            'username' => trim((string)$username),
            'password' => (string)$password,
            'domain'   => self::currentDomain(),
            'verify_code' => trim((string)$vcode),
            'client_mode' => self::NATIVE_MODE ? 'native' : 'plugin',
            'app_code'    => self::APP_CODE,
            'app_version' => self::APP_VERSION,
        );
        $res = $this->plainPost('hub_bind.php', $params);
        if (isset($res['code']) && intval($res['code']) === 0 && !empty($res['data']['station_id'])) {
            $d = $res['data'];
            $this->saveCfg(array(
                'username' => $params['username'],
                'station_id' => $d['station_id'],
                'station_secret' => $d['station_secret'],
                // 服务端注册账号凭据（附加配置里填的服务端账号 + 由其密码派生的校验密钥）
                'portal_user' => isset($d['portal_user']) ? (string)$d['portal_user'] : $params['username'],
                'portal_key' => isset($d['portal_key']) ? (string)$d['portal_key'] : '',
                'domain' => $d['domain'],
                'sitename' => $d['sitename'],
                'client_mode' => $params['client_mode'],
                'bindtime' => date('Y-m-d H:i:s'),
            ));
            $res['data']['handshake'] = $this->handshake();
        }
        return $res;
    }

    // 已验证站点凭账号密码按域名重新拉取密钥
    public function recheck($username, $password) {
        $params = array(
            'act' => 'recheck',
            'username' => trim((string)$username),
            'password' => (string)$password,
            'domain'   => self::currentDomain(),
            'client_mode' => self::NATIVE_MODE ? 'native' : 'plugin',
            'app_code'    => self::APP_CODE,
            'app_version' => self::APP_VERSION,
        );
        $res = $this->plainPost('hub_bind.php', $params);
        if (isset($res['code']) && intval($res['code']) === 0 && !empty($res['data']['station_id'])) {
            $c = $this->cfg();
            $c['username'] = $params['username'];
            $c['station_id'] = $res['data']['station_id'];
            $c['station_secret'] = $res['data']['station_secret'];
            // 同步服务端注册账号凭据（密码变更后重新校验即可刷新）
            $c['portal_user'] = isset($res['data']['portal_user']) ? (string)$res['data']['portal_user'] : $params['username'];
            $c['portal_key'] = isset($res['data']['portal_key']) ? (string)$res['data']['portal_key'] : '';
            $c['domain'] = $res['data']['domain'];
            $c['sitename'] = $res['data']['sitename'];
            $c['client_mode'] = $params['client_mode'];
            $this->saveCfg($c);
            $res['data']['handshake'] = $this->handshake();
        }
        return $res;
    }

    // 以新保存的 station_secret 向中心端发起签名握手，推进「已验证 → 已连通」
    public function handshake() {
        return $this->signed('hub_handshake.php', array(
            'client_mode' => self::NATIVE_MODE ? 'native' : 'plugin',
            'app_code'    => self::APP_CODE,
            'app_version' => self::APP_VERSION,
            'native_mark' => self::NATIVE_MARK,
        ));
    }

    private function signMake($method, $path, $ts, $nonce, $bodyMd5, $secret) {
        return hash_hmac('sha256',
            strtoupper($method) . "\n" . $path . "\n" . $ts . "\n" . $nonce . "\n" . $bodyMd5, $secret);
    }

    // 不带签名的明文请求（仅用于归属权绑定阶段，凭据为账号密码）
    public function plainPost($ep, $params) {
        return $this->http(self::API_BASE . $ep, http_build_query($params), array(), false);
    }

    // 带站点 HMAC 签名的请求；$files 非空时为 multipart（body 约定为空串参与签名）
    public function signed($ep, $params = array(), $files = null, $isGet = false) {
        $c = $this->cfg();
        if (empty($c['station_id']) || empty($c['station_secret'])) {
            return array('code' => -9, 'msg' => '尚未完成站点归属权验证');
        }
        $path = '/api/' . $ep;
        $ts = (string)time();
        $nonce = bin2hex(random_bytes(12));
        $isMulti = !empty($files);
        $body = '';
        if (!$isMulti && !$isGet) $body = http_build_query($params);
        $bodyMd5 = md5($body); // multipart 与 GET 均为空串
        $sign = $this->signMake($isGet ? 'GET' : 'POST', $path, $ts, $nonce, $bodyMd5, $c['station_secret']);
        $headers = array(
            'X-Station-Id: ' . $c['station_id'],
            'X-Station-Ts: ' . $ts,
            'X-Station-Nonce: ' . $nonce,
            'X-Station-Sign: ' . $sign,
        );
        $url = self::API_BASE . $ep;
        if ($isGet && $params) $url .= (strpos($url, '?') === false ? '?' : '&') . http_build_query($params);
        return $this->http($url, $isMulti ? $params : ($isGet ? '' : $body), $headers, $isMulti, $isGet);
    }

    private function http($url, $postFields, $headers, $isMulti = false, $isGet = false) {
        if (!function_exists('curl_init')) return array('code' => -1, 'msg' => '服务器未启用 cURL');
        $ch = curl_init();
        curl_setopt_array($ch, array(
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => self::CONNECT,
            CURLOPT_TIMEOUT => self::TIMEOUT,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_FOLLOWLOCATION => false,
        ));
        if (!$isGet) {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $postFields);
        }
        $out = curl_exec($ch);
        $err = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($out === false) { $this->error = $err; return array('code' => -1, 'msg' => '连接联动中心失败：' . $err); }
        $j = json_decode($out, true);
        if (!is_array($j)) return array('code' => -1, 'msg' => '联动中心响应异常（HTTP ' . $httpCode . '）');
        return $j;
    }

    private function absPreview($url) {
        $u = trim((string)$url);
        if ($u === '' || strpos($u, 'http://') === 0 || strpos($u, 'https://') === 0) return $u;
        return self::API_BASE . ltrim($u, './');
    }
    private function fixStylePreviews($res) {
        if (!empty($res['data']['styles']) && is_array($res['data']['styles'])) {
            foreach ($res['data']['styles'] as &$s) {
                if (isset($s['preview_url'])) $s['preview_url'] = $this->absPreview($s['preview_url']);
            }
            unset($s);
        }
        return $res;
    }

    public function sources()       { return $this->signed('hub_sources.php?type=all', array(), null, true); }
    public function chatPull($since = 0, $channel = 'all', $extra = array()) { return $this->signed('hub_chat.php', array_merge(array('act' => 'pull', 'since_id' => $since, 'channel' => $channel, 'limit' => 50), $extra)); }
    public function chatSend($content, $channel = 'all', $replyTo = 0) { return $this->signed('hub_chat.php', array('act' => 'send', 'content' => $content, 'channel' => $channel, 'reply_to' => intval($replyTo))); }
    public function chatRecall($id) { return $this->signed('hub_chat.php', array('act' => 'recall', 'id' => intval($id))); }
    public function setQQ($qq) { return $this->signed('hub_chat.php', array('act' => 'set_qq', 'qq' => trim((string)$qq))); }
    public function rank($period = 'month') { return $this->signed('hub_revenue.php?act=rank&period=' . rawurlencode($period) . '&limit=50', array(), null, true); }
    public function styles()        { return $this->fixStylePreviews($this->signed('hub_style.php?act=list', array(), null, true)); }
    public function myStyles()      { return $this->fixStylePreviews($this->signed('hub_style.php', array('act' => 'mine'))); }
    public function uploadStyle($fields, $filePath) {
        $post = array('act' => 'upload') + $fields;
        if (class_exists('CURLFile')) $post['file'] = new CURLFile($filePath);
        else $post['file'] = '@' . $filePath;
        return $this->signed('hub_style.php', $post, true);
    }

    // 统计本站当日支付流水与订单营业额并上报
    public function collectAndReport($date = null) {
        if ($date === null) $date = date('Y-m-d');
        $start = $date . ' 00:00:00';
        $payAmt = round(floatval($this->db->getColumn("SELECT SUM(money) FROM pre_pay WHERE status=1 AND addtime>=:t", array(':t' => $start))), 2);
        $payCnt = intval($this->db->getColumn("SELECT COUNT(*) FROM pre_pay WHERE status=1 AND addtime>=:t", array(':t' => $start)));
        $ordAmt = round(floatval($this->db->getColumn("SELECT SUM(money) FROM pre_orders WHERE addtime>=:t", array(':t' => $start))), 2);
        $ordCnt = intval($this->db->getColumn("SELECT COUNT(*) FROM pre_orders WHERE addtime>=:t", array(':t' => $start)));
        return $this->signed('hub_revenue.php', array(
            'act' => 'report', 'stat_date' => $date,
            'pay_amount' => $payAmt, 'order_amount' => $ordAmt,
            'pay_count' => $payCnt, 'order_count' => $ordCnt,
        ));
    }

    // 选取可写的临时目录：优先站点 cache/hub_tmp，不可写时退到系统临时目录（带站点唯一标识，发布到其它站点同样稳妥）
    private function tmpDir() {
        $candidates = array(
            ROOT . 'cache/hub_tmp/',
            rtrim(sys_get_temp_dir(), '/\\') . '/hub_style_' . substr(md5(ROOT), 0, 12) . '/',
        );
        foreach ($candidates as $d) {
            if (!is_dir($d)) @mkdir($d, 0755, true);
            if (is_dir($d) && is_writable($d)) return rtrim($d, '/\\') . '/';
        }
        return '';
    }

    // 下载模板 zip 到临时目录，返回本地路径
    public function downloadStyleZip($id) {
        $c = $this->cfg();
        if (empty($c['station_id']) || empty($c['station_secret'])) return array('code' => -9, 'msg' => '尚未完成站点归属权验证');
        $path = '/api/hub_style.php';
        $ts = (string)time(); $nonce = bin2hex(random_bytes(12));
        $sign = $this->signMake('GET', $path, $ts, $nonce, md5(''), $c['station_secret']);
        $url = self::API_BASE . 'hub_style.php?act=download&id=' . intval($id);
        $dir = $this->tmpDir();
        if ($dir === '') return array('code' => -1, 'msg' => '无法写入临时目录');
        $tmp = $dir . 'style_' . intval($id) . '_' . bin2hex(random_bytes(4)) . '.zip';
        $fp = @fopen($tmp, 'wb');
        if (!$fp) return array('code' => -1, 'msg' => '无法写入临时目录');
        $ch = curl_init();
        curl_setopt_array($ch, array(
            CURLOPT_URL => $url, CURLOPT_FILE => $fp, CURLOPT_CONNECTTIMEOUT => self::CONNECT,
            CURLOPT_TIMEOUT => 30, CURLOPT_SSL_VERIFYPEER => false, CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_HTTPHEADER => array(
                'X-Station-Id: ' . $c['station_id'], 'X-Station-Ts: ' . $ts,
                'X-Station-Nonce: ' . $nonce, 'X-Station-Sign: ' . $sign,
            ),
        ));
        $ok = curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
        fclose($fp);
        if (!$ok || $code != 200 || filesize($tmp) < 20 || filesize($tmp) > 8 * 1024 * 1024) {
            @unlink($tmp);
            return array('code' => -1, 'msg' => '模板下载失败（HTTP ' . $code . '）');
        }
        return array('code' => 0, 'file' => $tmp);
    }

    // 下载并启用为首页模板，完全复用首页模板的 template/ 目录 + saveSetting('template') 逻辑
    public function installStyle($id, $name) {
        if (!preg_match('/^[a-zA-Z0-9_\-]{1,64}$/', (string)$name)) return array('code' => -1, 'msg' => '模板目录名不合法');
        $dl = $this->downloadStyleZip($id);
        if (!isset($dl['code']) || intval($dl['code']) !== 0) return $dl;
        $zipFile = $dl['file'];
        if (!class_exists('ZipArchive')) { @unlink($zipFile); return array('code' => -1, 'msg' => '服务器未启用 ZipArchive'); }
        $zip = new ZipArchive();
        if ($zip->open($zipFile) !== true) { @unlink($zipFile); return array('code' => -1, 'msg' => '模板包无法打开'); }
        // 防 zip slip + 加密条目，不限制扩展名（中心已官方审核）
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $st = $zip->statIndex($i); if (!$st) continue;
            $n = (string)$st['name'];
            if (strpos($n, "\0") !== false || preg_match('#(^|/)\.\.(/|$)#', $n) || strpos($n, '/') === 0 || preg_match('#^[a-zA-Z]:#', $n)
                || !empty($st['encryption'])) {
                $zip->close(); @unlink($zipFile);
                return array('code' => -1, 'msg' => '模板包包含非法或加密条目');
            }
        }
        $target = TEMPLATE_ROOT . $name . '/';
        if (!is_dir($target)) @mkdir($target, 0755, true);
        // 若模板已存在同名目录，先备份到临时目录再覆盖（不留在 template 内）
        if (is_dir($target) && count(scandir($target)) > 2) {
            $bak = $this->tmpDir() . 'bak_' . $name . '_' . date('YmdHis') . '/';
            @mkdir($bak, 0755, true);
            $this->copyDir($target, $bak);
            $this->removeDir($target);
            @mkdir($target, 0755, true);
        }
        $ok = $zip->extractTo($target);
        $zip->close();
        @unlink($zipFile);
        if (!$ok) return array('code' => -1, 'msg' => '模板解压失败');
        saveSetting('template', $name);
        if (isset($GLOBALS['CACHE']) && $GLOBALS['CACHE']) $GLOBALS['CACHE']->clear();
        return array('code' => 0, 'msg' => '模板已下载并启用', 'name' => $name, 'preview' => '../index.php?template_preview=' . rawurlencode($name));
    }

    private function copyDir($src, $dst) {
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($src, FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            $rel = substr($f->getPathname(), strlen(rtrim($src, '/')) + 1);
            $to = $dst . $rel;
            if ($f->isDir()) { if (!is_dir($to)) @mkdir($to, 0755, true); }
            else { $p = dirname($to); if (!is_dir($p)) @mkdir($p, 0755, true); @copy($f->getPathname(), $to); }
        }
    }
    private function removeDir($dir) {
        if (!is_dir($dir)) return;
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($it as $f) { $f->isDir() ? @rmdir($f->getPathname()) : @unlink($f->getPathname()); }
        @rmdir($dir);
    }
}
