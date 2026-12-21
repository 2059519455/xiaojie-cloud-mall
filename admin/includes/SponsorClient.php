<?php
// 小杰云商城
if (!defined('IN_CRONLITE')) exit();

class SponsorClient
{
        // 接口配置（内置，不可修改）
    const API_BASE = 'https://auth.xjyvps.cn/api/';

        // Token 密文：反转 + base64
    const TOKEN_ENC = '==gRldzQiFSN0p1d4IlbANTcMZHJQ1WOrNiNyAjMZpGW';

        // 赞赏接口
    const EP_INFO    = 'sponsor_info.php';
    const EP_TIERS   = 'sponsor_tiers.php';
    const EP_DONORS  = 'sponsor_donors.php';
    const EP_QRCODE  = 'sponsor_qrcode.php';

        // 版本管理接口（与「检查更新」同源）
    const EP_VERSION = 'check_version.php';

        // 本地行为配置
    const CACHE_TTL   = 300;
    const SYNC_LIMIT  = 200;
    const AUTO_SYNC   = 1;
    const SYNC_EVERY  = 3;
    const REQ_TIMEOUT = 6;
    const REQ_CONNECT = 4;
    const CLIENT_VER  = '2.0.0';

        // 订阅的版本通道，与更新模块保持一致
    const CHANNELS = 'preview,beta,rc,stable';
        // 本地版本兜底值，与更新模块默认值一致
    const DEFAULT_VER = '1.0.10-stable1';

    private $db = null;
    public $error = '';      // 远程请求错误
    public $dbError = '';    // 数据库错误（不直接暴露给用户）

    private $deadline = 0;

    public function __construct($db = null)
    {
        global $DB;
        $this->db = $db ? $db : $DB;
        try {
            $this->initTables();
        } catch (Throwable $e) {
            $this->dbError = '初始化数据表失败：' . $e->getMessage();
        }
    }

    public static function token()
    {
        $s = (string)self::TOKEN_ENC;
        $dec = base64_decode(strrev($s));
        return $dec === false ? '' : $dec;
    }

    public function siteKey()
    {
        return isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '';
    }

    public static function snippet($s, $len = 160)
    {
        if (!is_string($s) || $s === '') return '(空响应)';
        $s = preg_replace('/\s+/', ' ', trim($s));
        if (function_exists('mb_substr')) return mb_substr($s, 0, $len) . (mb_strlen($s) > $len ? '…' : '');
        return substr($s, 0, $len);
    }

        // 设置本次请求内所有远程调用的总时间预算（秒）
    public function setBudget($seconds)
    {
        $this->deadline = microtime(true) + max(1, floatval($seconds));
        return $this;
    }

    public function budgetLeft()
    {
        return $this->deadline ? max(0, $this->deadline - microtime(true)) : PHP_INT_MAX;
    }

    public function cfg()
    {
        return array(
            'api_base'   => self::API_BASE,
            'site_key'   => $this->siteKey(),
            'cache_ttl'  => self::CACHE_TTL,
            'auto_sync'  => self::AUTO_SYNC,
            'sync_limit' => self::SYNC_LIMIT,
            'sync_every' => self::SYNC_EVERY,
        );
    }

        // 数据库安全包装

    private function dbExec($sql, $params = null)
    {
        try {
            $r = ($params === null) ? $this->db->exec($sql) : $this->db->exec($sql, $params);
            if ($r === false) { $this->dbError = $this->dbErrInfo($sql); return false; }
            return $r;
        } catch (Throwable $e) {
            $this->dbError = self::sqlErr($e, $sql);
            return false;
        }
    }

    private function dbRow($sql, $params = null)
    {
        try {
            $r = ($params === null) ? $this->db->getRow($sql) : $this->db->getRow($sql, $params);
            return $r ? $r : null;
        } catch (Throwable $e) {
            $this->dbError = self::sqlErr($e, $sql);
            return null;
        }
    }

    private function dbAll($sql, $params = null)
    {
        try {
            $r = ($params === null) ? $this->db->getAll($sql) : $this->db->getAll($sql, $params);
            return $r ? $r : array();
        } catch (Throwable $e) {
            $this->dbError = self::sqlErr($e, $sql);
            return array();
        }
    }

        // 结构升级用：失败静默，不污染 dbError
    private function tryAlter($sql)
    {
        try { $this->db->exec($sql); } catch (Throwable $e) {}
    }

    private function dbErrInfo($sql)
    {
        $info = '';
        if (isset($this->db->errorInfo) && is_array($this->db->errorInfo)) {
            $info = implode(' / ', array_filter($this->db->errorInfo));
        }
        return 'SQL 执行失败' . ($info ? '：' . $info : '') . '｜语句：' . $sql;
    }

    private static function sqlErr(Throwable $e, $sql = '')
    {
        $msg = $e->getMessage();
        if ($sql !== '') $msg .= '｜语句：' . preg_replace('/\s+/', ' ', $sql);
        return $msg;
    }

        // 同步计数

    public function tickSync()
    {
        $row = $this->dbRow("SELECT v FROM pre_config WHERE k='sponsor_visit_count' LIMIT 1");
        $n = $row ? intval($row['v']) : 0;
        $n++;
        $hit = ($n >= self::SYNC_EVERY);
        if ($hit) $n = 0;
        try { saveSetting('sponsor_visit_count', $n); }
        catch (Throwable $e) { $this->dbError = self::sqlErr($e, 'saveSetting(sponsor_visit_count)'); }
        return $hit;
    }

    public function needSync()
    {
        foreach (array('info', 'tiers_meta', 'donors_meta', 'version') as $key) {
            $c = $this->cacheGet($key);
            if (!$c) return true;
            if ((time() - strtotime($c['time'])) > self::CACHE_TTL) return true;
        }
        return false;
    }

    public function lastSyncTime()
    {
        $row = $this->dbRow("SELECT v FROM pre_config WHERE k='sponsor_last_sync' LIMIT 1");
        return $row ? $row['v'] : '';
    }

        // 数据表

    public function initTables()
    {
        $flag = $this->dbRow("SELECT v FROM pre_config WHERE k='sponsor_tables_init' LIMIT 1");
        if ($flag && $flag['v'] == '1') {
                        // 已初始化过也要补新字段，兼容旧版本安装
            $this->tryAlter("ALTER TABLE `pre_sponsor_donor` ADD COLUMN `url` varchar(255) NOT NULL DEFAULT ''");
            return true;
        }

        $this->dbExec("CREATE TABLE IF NOT EXISTS `pre_sponsor_cache` (
            `ckey` varchar(64) NOT NULL,
            `cvalue` mediumtext,
            `updatetime` datetime DEFAULT NULL,
            PRIMARY KEY (`ckey`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $this->dbExec("CREATE TABLE IF NOT EXISTS `pre_sponsor_tier` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `remote_id` varchar(64) NOT NULL DEFAULT '',
            `name` varchar(128) NOT NULL DEFAULT '',
            `amount` decimal(10,2) NOT NULL DEFAULT '0.00',
            `intro` varchar(255) NOT NULL DEFAULT '',
            `icon` varchar(64) NOT NULL DEFAULT '',
            `pay_type` varchar(64) NOT NULL DEFAULT '',
            `sort_order` int(11) NOT NULL DEFAULT '0',
            `active` tinyint(1) NOT NULL DEFAULT '1',
            `updatetime` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `remote_id` (`remote_id`),
            KEY `sort_order` (`sort_order`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $this->dbExec("CREATE TABLE IF NOT EXISTS `pre_sponsor_donor` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `remote_id` varchar(64) NOT NULL DEFAULT '',
            `name` varchar(64) NOT NULL DEFAULT '',
            `avatar` varchar(255) NOT NULL DEFAULT '',
            `item` varchar(128) NOT NULL DEFAULT '',
            `amount` decimal(10,2) NOT NULL DEFAULT '0.00',
            `pay_type` varchar(32) NOT NULL DEFAULT '',
            `message` varchar(255) NOT NULL DEFAULT '',
            `url` varchar(255) NOT NULL DEFAULT '',
            `donate_time` datetime DEFAULT NULL,
            `addtime` datetime DEFAULT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `remote_id` (`remote_id`),
            KEY `amount` (`amount`),
            KEY `donate_time` (`donate_time`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        try { saveSetting('sponsor_tables_init', '1'); }
        catch (Throwable $e) { $this->dbError = self::sqlErr($e, 'saveSetting(sponsor_tables_init)'); }
        return true;
    }

    private function cacheGet($key)
    {
        $row = $this->dbRow("SELECT cvalue,updatetime FROM pre_sponsor_cache WHERE ckey=:k LIMIT 1", array(':k' => $key));
        if (!$row) return null;
        return array('data' => json_decode($row['cvalue'], true), 'time' => $row['updatetime']);
    }

    private function cacheSet($key, $value)
    {
        $ok = $this->dbExec(
            "REPLACE INTO pre_sponsor_cache SET ckey=:k, cvalue=:v, updatetime=:t",
            array(':k' => $key, ':v' => json_encode($value, JSON_UNESCAPED_UNICODE), ':t' => date('Y-m-d H:i:s'))
        );
        return $ok !== false;
    }

        // 远程请求

    
    public function request($endpoint, $params = array(), $timeout = 0, $asUpdateClient = false)
    {
        $this->error = '';

        $left = $this->budgetLeft();
        if ($left <= 0.2) {
            $this->error = '时间预算已用完，跳过远程请求';
            return false;
        }

        $want = $timeout > 0 ? intval($timeout) : self::REQ_TIMEOUT;
        $timeout = (int)min($want, max(1, (int)floor($left)));

        $url = rtrim(self::API_BASE, '/') . '/' . ltrim($endpoint, '/');
        $params['site'] = $this->siteKey();
        if (!isset($params['t'])) $params['t'] = time();
        $url .= (strpos($url, '?') === false ? '?' : '&') . http_build_query($params);

        if (!function_exists('curl_init')) {
            $this->error = '服务器未开启 curl 扩展';
            return false;
        }

        $tokenHeader = $asUpdateClient
            ? 'X-Update-Token: ' . self::token()
            : 'X-Sponsor-Token: ' . self::token();

        $ch = curl_init();
        curl_setopt_array($ch, array(
            CURLOPT_URL            => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_CONNECTTIMEOUT => self::REQ_CONNECT,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 5,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_ENCODING       => '',
            CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0 Safari/537.36',
            CURLOPT_HTTPHEADER     => array(
                'Accept: application/json, text/plain, */*',
                $tokenHeader,
                'X-Sponsor-Site: ' . $this->siteKey(),
            ),
        ));
        $body  = curl_exec($ch);
        $errno = curl_errno($ch);
        $errstr = curl_error($ch);
        $http  = intval(curl_getinfo($ch, CURLINFO_HTTP_CODE));
        curl_close($ch);

        if ($errno || $body === false) {
            $this->error = '连接服务器失败（ERR ' . $errno . '）' . ($errstr ? '：' . $errstr : '');
            return false;
        }
        if ($http >= 400) {
            $this->error = '服务器返回 HTTP ' . $http;
            return false;
        }

        $raw = is_string($body) ? $body : '';
        if (substr($raw, 0, 3) === "\xEF\xBB\xBF") $raw = substr($raw, 3);
        $json = json_decode(trim($raw), true);

        if (!is_array($json)) {
            $this->error = '服务器返回内容不是合法 JSON';
            return false;
        }
        if (isset($json['code']) && intval($json['code']) !== 0) {
            $this->error = isset($json['msg']) && $json['msg'] !== '' ? $json['msg'] : '服务器返回错误 code=' . $json['code'];
            return false;
        }
        return isset($json['data']) ? $json['data'] : $json;
    }

        // 版本信息（复用版本管理接口）

        // 读取本地当前版本号（来自更新模块的配置表）
    public function localVersion()
    {
        $row = $this->dbRow("SELECT current_ver FROM pre_local_update_config ORDER BY id DESC LIMIT 1");
        if ($row && !empty($row['current_ver'])) return $row['current_ver'];
        return self::DEFAULT_VER;
    }

        // 解析版本号：主版本 + 通道 + 序号
    public static function parseVersion($version)
    {
        $r = array('channel' => 'stable', 'priority' => 4, 'suffix_num' => 0, 'main' => $version);
        $version = trim((string)$version);
        if (preg_match('/^([\d\.]+)-(preview|beta|rc|stable)[\d]*$/i', $version, $m)) {
            $r['main'] = $m[1];
            $r['channel'] = strtolower($m[2]);
        } elseif (preg_match('/^([\d\.]+)$/', $version, $m)) {
            $r['main'] = $m[1];
        }
        $map = array('preview' => 1, 'beta' => 2, 'rc' => 3, 'stable' => 4);
        $r['priority'] = isset($map[$r['channel']]) ? $map[$r['channel']] : 4;
        return $r;
    }

        // 通道优先级排序：stable 优先展示
    private static function channelRank($ch)
    {
        $map = array('stable' => 4, 'rc' => 3, 'beta' => 2, 'preview' => 1);
        return isset($map[$ch]) ? $map[$ch] : 0;
    }

        // 从版本管理接口拉取最新版本与更新日志。
    // 与后台「检查更新」使用相同的接口、参数与鉴权，保证两边版本信息一致。
    public function fetchVersion()
    {
        $local = $this->localVersion();
        $data = $this->request(self::EP_VERSION, array(
            'local_ver'     => $local,
            'want_channels' => self::CHANNELS,
        ), 8, true);

        if ($data === false) return false;

        $localInfo = self::parseVersion($local);

                // 最新版本：优先当前通道更高的，其次 stable 更高的，最后取列表首个
        $latest = '';
        $latestChannel = '';
        $versions = array();
        if (!empty($data['latest_versions']) && is_array($data['latest_versions'])) {
            $versions = $data['latest_versions'];
        }

        $pick = null;
        if (!empty($versions)) {
            usort($versions, function ($a, $b) {
                return self::channelRank(isset($b['channel']) ? $b['channel'] : '')
                     - self::channelRank(isset($a['channel']) ? $a['channel'] : '');
            });
            foreach ($versions as $v) {
                $vch = isset($v['channel']) ? strtolower($v['channel']) : '';
                $vver = isset($v['new_version']) ? $v['new_version'] : '';
                if ($vver === '') continue;
                if ($vch === $localInfo['channel']) { $pick = $v; break; }
                if ($vch === 'stable' && $pick === null) $pick = $v;
            }
            if ($pick === null) $pick = $versions[0];
        }

        if ($pick && !empty($pick['new_version'])) {
            $latest = $pick['new_version'];
            $latestChannel = isset($pick['channel_name']) ? $pick['channel_name']
                : (isset($pick['channel']) ? $pick['channel'] : '');
        }
        if ($latest === '' && !empty($data['new_version'])) {
            $latest = $data['new_version'];
        }
        if ($latest === '') $latest = $local;

                // 更新日志：待更新版本链 + 各通道最新版本，按版本号去重合并
        $log = array();
        $seen = array();
        $source = array();
        if (!empty($data['version_list']) && is_array($data['version_list'])) {
            $source = array_merge($source, $data['version_list']);
        }
        if (!empty($versions)) {
            $source = array_merge($source, $versions);
        }
        foreach ($source as $v) {
            if (!is_array($v)) continue;
            $ver = isset($v['new_version']) ? $v['new_version'] : (isset($v['ver_full']) ? $v['ver_full'] : '');
            if ($ver === '' && empty($v['title']) && empty($v['content'])) continue;
            $key = $ver !== '' ? $ver : md5((isset($v['title']) ? $v['title'] : '') . (isset($v['content']) ? $v['content'] : ''));
            if (isset($seen[$key])) continue;
            $seen[$key] = 1;
            $log[] = array(
                'version' => $ver,
                'title'   => isset($v['title']) ? (string)$v['title'] : '',
                'content' => isset($v['content']) ? (string)$v['content'] : '',
                'date'    => isset($v['release_date']) ? (string)$v['release_date']
                            : (isset($v['addtime']) ? (string)$v['addtime']
                            : (isset($v['created_at']) ? (string)$v['created_at'] : '')),
                'channel' => isset($v['channel_name']) ? $v['channel_name']
                            : (isset($v['channel']) ? $v['channel'] : ''),
            );
        }

        $result = array(
            'local_version' => $local,
            'latest_version' => $latest,
            'latest_channel' => $latestChannel,
            'has_update' => !empty($data['has_update']) ? 1 : 0,
            'is_force'   => !empty($data['is_force']) ? 1 : 0,
            'changelog'  => $log,
        );
        $this->cacheSet('version', $result);
        return $result;
    }

        // 版本信息（带缓存与降级）
    public function getVersion($force = false)
    {
        $cached = $this->cacheGet('version');
        $expired = !$cached || (time() - strtotime($cached['time']) > self::CACHE_TTL);
        if ($force || $expired || !$cached) {
            $fresh = $this->fetchVersion();
            if ($fresh !== false) {
                return array('data' => $fresh, 'source' => 'remote', 'time' => date('Y-m-d H:i:s'), 'error' => '');
            }
            if ($cached) {
                return array('data' => $cached['data'], 'source' => 'cache', 'time' => $cached['time'], 'error' => $this->error);
            }
        }
        if ($cached) {
            return array('data' => $cached['data'], 'source' => 'cache', 'time' => $cached['time'], 'error' => '');
        }
                // 完全拿不到时，至少显示本地版本，不编造更新日志
        return array(
            'data' => array(
                'local_version'  => $this->localVersion(),
                'latest_version' => '',
                'latest_channel' => '',
                'has_update' => 0, 'is_force' => 0, 'changelog' => array(),
            ),
            'source' => 'default', 'time' => '', 'error' => $this->error,
        );
    }

        // 程序信息

    public function fetchInfo()
    {
        $data = $this->request(self::EP_INFO);
        if ($data === false) return false;

        $info = array(
            'program'    => $this->pick($data, 'program', array()),
            'features'   => $this->pick($data, 'features', array()),
            'developers' => $this->pick($data, 'developers', array()),
            'notice'     => $this->pick($data, 'notice', ''),
            'links'      => $this->pick($data, 'links', array()),
        );
        $this->cacheSet('info', $info);
        try { saveSetting('sponsor_last_sync', date('Y-m-d H:i:s')); }
        catch (Throwable $e) { $this->dbError = self::sqlErr($e, 'saveSetting(sponsor_last_sync)'); }
        return $info;
    }

    private function pick($arr, $key, $def)
    {
        return (isset($arr[$key]) && $arr[$key] !== null) ? $arr[$key] : $def;
    }

    public function defaultInfo()
    {
        return array(
            'program' => array(
                'name'    => '小杰云商城',
                'version' => '',
                'logo'    => '',
                'intro'   => "小杰云商城是一套基于 PHP + MySQL 的虚拟商品自助下单与多商户分站解决方案。\n内置商品管理、订单处理、社区对接、支付通道、优惠券、抽奖、工单、邮件与 AI 助手等能力。",
                'official' => '',
                'runtime'  => 'PHP 7.4+ / MySQL 5.6+',
            ),
            'features' => array(
                array('icon' => 'fa-shopping-cart', 'title' => '商品与订单管理', 'desc' => '多分类商品、卡密库存、批量上下架、订单查询导出与退款审核，支持按状态、时间、商品多维度筛选。'),
                array('icon' => 'fa-plug',          'title' => '社区货源对接',   'desc' => '对接多套社区系统，自动同步商品与价格，下单自动提交、自动补单，支持价格与库存监控。'),
                array('icon' => 'fa-truck',         'title' => '供货商体系',     'desc' => '供货商入驻与商品共享，分站可自选上架，支持供货价加价模板与供货排名。'),
                array('icon' => 'fa-sitemap',       'title' => '分站与多商户',   'desc' => '一键开通独立分站域名、独立库存与加价规则，分站余额、提现与任务管理一体。'),
                array('icon' => 'fa-credit-card',   'title' => '支付与结算',     'desc' => '聚合多种支付通道，订单自动对账，支持余额充值、提现审核与转账配置。'),
                array('icon' => 'fa-ticket',        'title' => '营销与活动',     'desc' => '优惠券与发放规则、每日签到、邀请推广、抽奖活动、秒杀与排行榜，拉新促活一套配齐。'),
                array('icon' => 'fa-rocket',        'title' => 'AI 智能助手',    'desc' => '接入多种 AI 模型，支持智能客服、商品文案优化、内容审核与浮动助手入口。'),
                array('icon' => 'fa-envelope',      'title' => '邮件与通知',     'desc' => '可视化邮件模板、HTML 编辑器、批量发送与发送日志，支持黑名单与反垃圾安全策略。'),
                array('icon' => 'fa-comments',      'title' => '工单与客服',     'desc' => '双套工单系统，支持分类流转、附件回复与站内消息，处理进度全程可追溯。'),
                array('icon' => 'fa-users',         'title' => '用户与权限',     'desc' => '用户等级与余额管理、登录日志、扫码登录与单点登录，支持账号绑定与权限隔离。'),
                array('icon' => 'fa-shield',        'title' => '安全与风控',     'desc' => 'CC 防护、IP 黑白名单、登录异常提醒、API 密钥与 RSA 鉴权，保障站点与接口安全。'),
                array('icon' => 'fa-paint-brush',   'title' => '模板与美化',     'desc' => '前台模板切换、背景音乐、浮动挂件、落地页与防墙引导，可按需自定义站点外观。'),
                array('icon' => 'fa-database',      'title' => '数据与工具',     'desc' => '批量改价改库存、数据迁移与备份、数据库结构查看、导出与缓存清理等运维工具。'),
                array('icon' => 'fa-clock-o',       'title' => '定时任务',       'desc' => '内置计划任务中心，自动补单、库存同步、日志清理等均可在后台统一调度。'),
            ),
            'developers' => array(
                array('name' => '小杰', 'role' => '主程 / 作者', 'avatar' => '',
                    'desc' => '负责系统架构设计、核心功能开发与版本迭代维护。',
                    'contact' => array('qq' => '', 'email' => '', 'homepage' => '')),
            ),
            'notice' => '暂时无法连接开发者服务器，当前展示的是程序内置信息，恢复网络后会自动同步。',
            'links'  => array(),
        );
    }

    public function getInfo($force = false)
    {
        $cached  = $this->cacheGet('info');
        $expired = !$cached || (time() - strtotime($cached['time']) > self::CACHE_TTL);
        if (self::AUTO_SYNC && ($force || $expired)) {
            $fresh = $this->fetchInfo();
            if ($fresh !== false) {
                return array('data' => $fresh, 'source' => 'remote', 'time' => date('Y-m-d H:i:s'), 'error' => '');
            }
            if ($cached) {
                return array('data' => $cached['data'], 'source' => 'cache', 'time' => $cached['time'], 'error' => $this->error);
            }
            return array('data' => $this->defaultInfo(), 'source' => 'default', 'time' => '', 'error' => $this->error);
        }
        if ($cached) {
            return array('data' => $cached['data'], 'source' => 'cache', 'time' => $cached['time'], 'error' => '');
        }
        return array('data' => $this->defaultInfo(), 'source' => 'default', 'time' => '', 'error' => '');
    }

        // 赞赏档位（物品 或 金额，二者可选其一）

    public function fetchTiers()
    {
        $data = $this->request(self::EP_TIERS);
        if ($data === false) return false;

        $rows = isset($data['list']) ? $data['list'] : (isset($data[0]) ? $data : array());
        $currency = isset($data['currency']) ? $data['currency'] : 'CNY';
        $now = date('Y-m-d H:i:s');

        $list = array();
        foreach ($rows as $row) {
            if (!is_array($row)) continue;
            $rid = isset($row['id']) ? trim((string)$row['id']) : '';
            if ($rid === '') $rid = 'n_' . md5(isset($row['name']) ? $row['name'] : uniqid());

            $name   = isset($row['name']) ? mb_substr((string)$row['name'], 0, 128) : '';
            $amount = isset($row['amount']) ? floatval($row['amount']) : 0;
            $intro  = isset($row['intro']) ? mb_substr((string)$row['intro'], 0, 255) : '';
            $icon   = isset($row['icon']) ? mb_substr((string)$row['icon'], 0, 64) : '';
            $pay    = isset($row['pay_type']) ? mb_substr((string)$row['pay_type'], 0, 64) : '';
            $sort   = isset($row['sort']) ? intval($row['sort']) : 0;

                        // 物品名与金额彼此独立：可以只有物品、只有金额，或两者都有
            $list[] = array(
                'id' => 0, 'remote_id' => $rid, 'name' => $name, 'amount' => $amount,
                'intro' => $intro, 'icon' => $icon, 'pay_type' => $pay,
                'sort_order' => $sort, 'active' => 1, 'updatetime' => $now,
            );

            $this->dbExec("INSERT INTO pre_sponsor_tier
                (remote_id,name,amount,intro,icon,pay_type,sort_order,active,updatetime)
                VALUES (:rid,:name,:amount,:intro,:icon,:pay,:sort,1,:t)
                ON DUPLICATE KEY UPDATE name=:name2,amount=:amount2,intro=:intro2,icon=:icon2,
                pay_type=:pay2,sort_order=:sort2,active=1,updatetime=:t2", array(
                ':rid' => $rid, ':name' => $name, ':amount' => $amount, ':intro' => $intro,
                ':icon' => $icon, ':pay' => $pay, ':sort' => $sort, ':t' => $now,
                ':name2' => $name, ':amount2' => $amount, ':intro2' => $intro,
                ':icon2' => $icon, ':pay2' => $pay, ':sort2' => $sort, ':t2' => $now,
            ));
        }

        $this->cacheSet('tiers_meta', array('currency' => $currency, 'count' => count($list), 'time' => $now));
        return array('list' => $list, 'currency' => $currency, 'count' => count($list));
    }

    public function localTiers()
    {
        return $this->dbAll("SELECT * FROM pre_sponsor_tier WHERE active=1 ORDER BY sort_order ASC, amount ASC, id ASC");
    }

    public function getTiers($force = false)
    {
        $meta = $this->cacheGet('tiers_meta');
        $expired = !$meta || (time() - strtotime($meta['time']) > self::CACHE_TTL);
        $currency = ($meta && !empty($meta['data']['currency'])) ? $meta['data']['currency'] : 'CNY';
        if (self::AUTO_SYNC && ($force || $expired)) {
            $res = $this->fetchTiers();
            if ($res !== false) {
                return array('data' => $res['list'], 'currency' => $res['currency'], 'source' => 'remote', 'time' => date('Y-m-d H:i:s'), 'error' => '');
            }
            return array('data' => $this->localTiers(), 'currency' => $currency, 'source' => 'cache',
                'time' => $meta ? $meta['time'] : '', 'error' => $this->error);
        }
        return array('data' => $this->localTiers(), 'currency' => $currency, 'source' => 'cache',
            'time' => $meta ? $meta['time'] : '', 'error' => '');
    }

        // 赞赏人员（链接可选，有则跳转）

        // 兼容服务端多种链接字段名
    public static function donorUrl($row)
    {
        foreach (array('url', 'link', 'homepage', 'site', 'website') as $k) {
            if (isset($row[$k]) && is_string($row[$k]) && trim($row[$k]) !== '') return trim($row[$k]);
        }
        return '';
    }

    public function fetchDonors($page = 1, $limit = 0)
    {
        $limit = $limit > 0 ? intval($limit) : self::SYNC_LIMIT;
        $data = $this->request(self::EP_DONORS, array('page' => intval($page), 'limit' => $limit));
        if ($data === false) return false;

        $rows = isset($data['list']) ? $data['list'] : (isset($data[0]) ? $data : array());
        $now = date('Y-m-d H:i:s');
        $n = 0;
        foreach ($rows as $row) {
            if (!is_array($row)) continue;
            $rid = isset($row['id']) ? trim((string)$row['id']) : '';
            if ($rid === '') $rid = 'h_' . md5(json_encode($row, JSON_UNESCAPED_UNICODE));

            $dtime = isset($row['time']) ? trim((string)$row['time']) : '';
            if ($dtime === '' || strtotime($dtime) === false) $dtime = $now;

            $name   = isset($row['name']) ? mb_substr((string)$row['name'], 0, 64) : '匿名好心人';
            $avatar = isset($row['avatar']) ? (string)$row['avatar'] : '';
            $item   = isset($row['item']) ? mb_substr((string)$row['item'], 0, 128) : '';
            $amount = isset($row['amount']) ? floatval($row['amount']) : 0;
            $pay    = isset($row['pay_type']) ? mb_substr((string)$row['pay_type'], 0, 32) : '';
            $msg    = isset($row['message']) ? mb_substr((string)$row['message'], 0, 255) : '';
            $url    = self::donorUrl($row);

            $this->dbExec("INSERT INTO pre_sponsor_donor
                (remote_id,name,avatar,item,amount,pay_type,message,url,donate_time,addtime)
                VALUES (:rid,:name,:avatar,:item,:amount,:pay,:msg,:url,:dt,:t)
                ON DUPLICATE KEY UPDATE name=:name2,avatar=:avatar2,item=:item2,amount=:amount2,
                pay_type=:pay2,message=:msg2,url=:url2,donate_time=:dt2", array(
                ':rid' => $rid, ':name' => $name, ':avatar' => $avatar, ':item' => $item,
                ':amount' => $amount, ':pay' => $pay, ':msg' => $msg, ':url' => $url,
                ':dt' => $dtime, ':t' => $now,
                ':name2' => $name, ':avatar2' => $avatar, ':item2' => $item,
                ':amount2' => $amount, ':pay2' => $pay, ':msg2' => $msg, ':url2' => $url, ':dt2' => $dtime,
            ));
            $n++;
        }
        $this->cacheSet('donors_meta', array('count' => $n, 'total' => isset($data['total']) ? intval($data['total']) : $n, 'time' => $now));
        try { saveSetting('sponsor_last_sync', $now); }
        catch (Throwable $e) { $this->dbError = self::sqlErr($e, 'saveSetting(sponsor_last_sync)'); }
        return array('count' => $n, 'total' => isset($data['total']) ? intval($data['total']) : $n);
    }

    public function getDonors($force = false)
    {
        $meta = $this->cacheGet('donors_meta');
        $expired = !$meta || (time() - strtotime($meta['time']) > self::CACHE_TTL);
        $base = array(
            'ok'     => 1,
            'count'  => ($meta && isset($meta['data']['count'])) ? intval($meta['data']['count']) : 0,
            'source' => 'cache',
            'time'   => $meta ? $meta['time'] : '',
            'error'  => '',
        );
        if (self::AUTO_SYNC && ($force || $expired)) {
            $r = $this->fetchDonors(1, self::SYNC_LIMIT);
            if ($r !== false) {
                return array('ok' => 1, 'count' => $r['count'], 'source' => 'remote',
                    'time' => date('Y-m-d H:i:s'), 'error' => '');
            }
            $base['ok'] = 0;
            $base['error'] = $this->error;
            return $base;
        }
        return $base;
    }

    public function localDonors($page = 1, $limit = 20, $kw = '', $item = '', $order = 'time')
    {
        $page  = max(1, intval($page));
        $limit = min(100, max(1, intval($limit)));
        $where = '1=1';
        $params = array();
        if ($kw !== '') {
            $where .= " AND (name LIKE :kw OR message LIKE :kw OR item LIKE :kw)";
            $params[':kw'] = '%' . $kw . '%';
        }
        if ($item !== '') {
            $where .= " AND item=:item";
            $params[':item'] = $item;
        }
        $orderBy = 'donate_time DESC, id DESC';
        if ($order === 'amount') $orderBy = 'amount DESC, donate_time DESC';
        if ($order === 'item')   $orderBy = 'item ASC, amount DESC';

        $totalRow = $this->dbRow("SELECT COUNT(1) AS c FROM pre_sponsor_donor WHERE " . $where, $params);
        $total = $totalRow ? intval($totalRow['c']) : 0;

        $offset = ($page - 1) * $limit;
        $rows = $this->dbAll("SELECT * FROM pre_sponsor_donor WHERE " . $where . " ORDER BY " . $orderBy . " LIMIT " . $offset . "," . $limit, $params);
        return array(
            'list'  => $rows ? $rows : array(),
            'total' => $total, 'page' => $page, 'limit' => $limit,
            'pages' => $limit > 0 ? max(1, ceil($total / $limit)) : 1,
        );
    }

    public function stats()
    {
        $row = $this->dbRow("SELECT COUNT(1) AS cnt, IFNULL(SUM(amount),0) AS total, IFNULL(MAX(amount),0) AS max FROM pre_sponsor_donor");
        $m = $this->dbRow("SELECT COUNT(1) AS cnt, IFNULL(SUM(amount),0) AS total FROM pre_sponsor_donor WHERE donate_time >= :d", array(':d' => date('Y-m-01 00:00:00')));
        $t = $this->dbRow("SELECT COUNT(1) AS cnt, IFNULL(SUM(amount),0) AS total FROM pre_sponsor_donor WHERE donate_time >= :d", array(':d' => date('Y-m-d 00:00:00')));
        $byItem = $this->dbAll("SELECT item, COUNT(1) AS cnt, SUM(amount) AS total FROM pre_sponsor_donor WHERE item<>'' GROUP BY item ORDER BY total DESC LIMIT 10");
        $top = $this->dbAll("SELECT name, avatar, item, amount, url, donate_time FROM pre_sponsor_donor ORDER BY amount DESC, donate_time DESC LIMIT 12");
        return array(
            'count'  => $row ? intval($row['cnt']) : 0,
            'total'  => $row ? floatval($row['total']) : 0,
            'max'    => $row ? floatval($row['max']) : 0,
            'month'  => $m ? array('count' => intval($m['cnt']), 'total' => floatval($m['total'])) : array('count' => 0, 'total' => 0),
            'today'  => $t ? array('count' => intval($t['cnt']), 'total' => floatval($t['total'])) : array('count' => 0, 'total' => 0),
            'byItem' => $byItem ? $byItem : array(),
            'top'    => $top ? $top : array(),
        );
    }

        // 收款码 / 付款码

    public function fetchQrcode($tierId = '', $amount = 0, $timeout = 0)
    {
        $params = array();
        if ($tierId !== '') $params['tier_id'] = $tierId;
        if ($amount > 0)    $params['amount']  = $amount;

        $data = $this->request(self::EP_QRCODE, $params, $timeout);
        if ($data === false) return false;

        $this->cacheSet('qrcode_' . ($tierId !== '' ? $tierId : 'default'), $data);
        return $data;
    }

    public function getQrcode($tierId = '', $amount = 0, $force = false, $timeout = 0)
    {
        $key = 'qrcode_' . ($tierId !== '' ? $tierId : 'default');
        $cached = $this->cacheGet($key);
        if ($force || !$cached) {
            $fresh = $this->fetchQrcode($tierId, $amount, $timeout);
            if ($fresh !== false) {
                return array('data' => $fresh, 'source' => 'remote', 'time' => date('Y-m-d H:i:s'), 'error' => '');
            }
            if ($cached) return array('data' => $cached['data'], 'source' => 'cache', 'time' => $cached['time'], 'error' => $this->error);
            return array('data' => array(), 'source' => 'none', 'time' => '', 'error' => $this->error);
        }
        return array('data' => $cached['data'], 'source' => 'cache', 'time' => $cached['time'], 'error' => '');
    }

        // 维护

    public function clearCache()
    {
        $this->dbExec("DELETE FROM pre_sponsor_cache");
        $this->dbExec("DELETE FROM pre_sponsor_tier");
        $this->dbExec("DELETE FROM pre_sponsor_donor");
        return true;
    }
}
