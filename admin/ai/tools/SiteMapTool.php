<?php
// AI 站点地图 / 实时数据字典工具
if(!defined('AI_GUARD')) exit('Access Denied');
require_once __DIR__ . '/SqlKeywords.php';

class SiteMapTool {

        // 单次请求内缓存，避免 systemPrompt 被多次调用时重复查库
    private static $runtimeCache = null;
        // 结构缓存有效期（秒）
    const CACHE_TTL = 120;
        // 最多扫描的表数，防止超大库拖慢每轮对话
    const MAX_TABLES = 120;
        // 字典正文最大字符数，防止把上下文撑爆
    const MAX_DICT_CHARS = 22000;

        // 升级或改表后主动刷新结构缓存，避免最长 CACHE_TTL 秒内仍用旧字典
    public static function clearCache() {
        self::$runtimeCache = null;
        $f = dirname(dirname(dirname(__DIR__))) . '/temp/ai_schema_cache.json';
        if(is_file($f)) @unlink($f);
    }

    public static function getMap() {
        global $conf, $dbconfig;

        if(self::$runtimeCache !== null) return self::$runtimeCache;

        $root = dirname(dirname(dirname(__DIR__))); // 站点根目录
        $siteName = isset($conf['sitename']) ? $conf['sitename'] : '';

        $schema = self::readSchema($root);
        $tables = array_keys($schema);
        $prefix = self::detectPrefix($tables, $dbconfig);

        $tConfig = self::findTable($tables, 'config');
        $configKeys = self::readConfigKeys($tConfig);

        $pages = array(
            array('name' => '前台首页', 'file' => 'index.php'),
            array('name' => '前台模板(多套主题)', 'file' => 'template/ 下各目录'),
            array('name' => '用户端', 'file' => 'user/ 目录'),
            array('name' => '供货商端', 'file' => 'sup/ 目录'),
            array('name' => '后台管理', 'file' => 'admin/ 目录（set.php设置、list.php订单、shoplist.php商品等）'),
            array('name' => '公共代码/配置', 'file' => 'includes/ 目录、config.php'),
            array('name' => 'API接口', 'file' => 'api/ 目录、newApi.php、api.php'),
            array('name' => '支付回调', 'file' => 'other/ 目录、pay.php'),
            array('name' => 'AI助手', 'file' => 'admin/ai/ 目录（本模块）'),
        );

        // 动态扫描当前模板目录
        $templates = glob($root . '/template/*', GLOB_ONLYDIR);
        $tmplInfo = array();
        if(is_array($templates)) {
            foreach($templates as $t) {
                $files = glob($t . '/*.php');
                $fileNames = array();
                if(is_array($files)) {
                    foreach($files as $f) { $fileNames[] = basename($f); if(count($fileNames) >= 20) break; }
                }
                $tmplInfo[] = '模板[' . basename($t) . ']: ' . implode(', ', $fileNames);
            }
        }

        $dictResult = self::buildDictionary($schema, $tables, $prefix, $configKeys, $siteName);

        $configHints = array();
        $configHints[] = ($tConfig ?: 'pre_config') . ' 表结构：k=配置键, v=配置值（本表只有这两列，不要臆造其它字段）';
        if(!empty($configKeys)) {
            $configHints[] = '本库实际存在的配置键（共' . count($configKeys) . '个，节选）：' . implode(', ', array_slice($configKeys, 0, 80));
        }
        $configHints = array_merge($configHints, self::configKeyMeanings($configKeys));
        $configHints[] = '改写文案前先 db_select 读原文：这些值常含 HTML 标签，保留标签结构只改文字；键不存在就先查实际键列表，不要凭印象写键名。';

        // 表速查：只陈述真实存在的表，字段一律来自实时结构
        $tableHints = array();
        foreach($dictResult['groups'] as $gname => $suffixes) {
            $parts = array();
            foreach($suffixes as $sfx) {
                $t = self::findTable($tables, $sfx);
                if($t) $parts[] = $t;
            }
            if($parts) $tableHints[] = '【' . $gname . '】' . implode('、', $parts);
        }
        if(!$tableHints) $tableHints[] = '（未能读取实时表结构，请先用 db_list_tables / db_describe 确认）';
        $tableHints[] = '铁律：不要臆测表名或字段名；本清单只是摘要，写 SQL 前以 dictionary 中的完整字段为准，仍不确定就 db_describe。';

        $result = array(
            'ok' => true,
            'data' => array(
                'pages' => $pages,
                'templates' => $tmplInfo,
                'config_hints' => $configHints,
                'table_hints' => $tableHints,
                'dictionary' => $dictResult['dictionary'],
                'lookup_examples' => $dictResult['lookup_examples'],
                'schema' => $dictResult['schema_text'],
                'dict_check' => $dictResult['check'],
                'db_prefix' => $prefix,
                'site_name' => $siteName,
            ),
            'msg' => '站点地图加载完成（实时表结构 ' . count($tables) . ' 张表）'
        );
        self::$runtimeCache = $result;
        return $result;
    }

    // ===== 字典按需分段：常驻只放工作规则，字段详情/避坑经验改为工具按需取 =====
    // 把完整 dictionary 按 ===== 标题切成段（沿用 getMap 的运行时缓存，不重复查库）
    private static function splitDictionary() {
        $map = self::getMap();
        $segs = array();
        $curTitle = '_head';
        $cur = array();
        $dict = (isset($map['data']) && isset($map['data']['dictionary']) && is_array($map['data']['dictionary']))
            ? $map['data']['dictionary'] : array();
        foreach($dict as $line) {
            if(strpos($line, '=====') !== false && preg_match('/={3,}/', $line)) {
                if($cur) { $segs[$curTitle] = $cur; $cur = array(); }
                $curTitle = trim($line, " =\t\n\r");
            } else {
                $cur[] = $line;
            }
        }
        if($cur) $segs[$curTitle] = $cur;
        return $segs;
    }

    private static function pickSegs($segs, $keys) {
        $out = array();
        foreach($keys as $kw) {
            foreach($segs as $title => $lines) {
                if(mb_strpos($title, $kw) !== false) {
                    $out[] = '===== ' . $title . ' =====';
                    $out = array_merge($out, $lines);
                }
            }
        }
        return $out;
    }

    // section -> 文本。light=常驻精简（规则/示例/模板/配置键，去掉大字段清单与语义避坑）
    public static function sectionText($section) {
        $segs = self::splitDictionary();
        if(!$segs) return '';
        $map = array(
            'all'       => null,
            'light'     => array('全局铁律', '模糊需求定位', '保留字', '写操作正确模板', '配置表实际存在的键'),
            'rules'     => array('全局铁律', '保留字', '写操作正确模板'),
            'examples'  => array('模糊需求定位'),
            'schema'    => array('真实表结构'),
            'semantics' => array('业务语义与避坑'),
            'config'    => array('配置表实际存在的键'),
        );
        $section = is_string($section) ? strtolower(trim($section)) : 'all';
        if(!array_key_exists($section, $map)) $section = 'all';
        if($section === 'all') {
            $lines = array();
            foreach($segs as $title => $sl) {
                $lines[] = '===== ' . $title . ' =====';
                $lines = array_merge($lines, $sl);
            }
        } else {
            $lines = self::pickSegs($segs, $map[$section]);
        }
        return implode("\n", $lines);
    }

    // 工具入口：返回标准结构，供 AI 按需取字典详情
    public static function getSection($section) {
        $text = self::sectionText($section);
        $section = is_string($section) ? strtolower(trim($section)) : 'all';
        return array(
            'ok' => ($text !== ''),
            'data' => array('section' => $section, 'text' => $text),
            'msg' => ($text !== '' ? '站点知识加载完成（section=' . $section . '）' : '未取到站点知识')
        );
    }

        // 读取真实表结构：SHOW TABLES + SHOW FULL COLUMNS，全部兜底，绝不让 AI 入口崩掉
    private static function readSchema($root) {
        global $DB;
        $cacheFile = $root . '/temp/ai_schema_cache.json';
        $tableList = array();

        try {
            if(!isset($DB) || !is_object($DB)) return array();
            $rows = $DB->getAll("SHOW TABLES");
            if(!is_array($rows)) return array();
            foreach($rows as $row) {
                if(!is_array($row)) continue;
                $name = array_values($row)[0];
                if(preg_match('/^[a-zA-Z0-9_]+$/', $name)) $tableList[] = $name;
                if(count($tableList) >= self::MAX_TABLES) break;
            }
        } catch(Exception $e) { return array(); }
        if(!$tableList) return array();

        // 大库超过上限时，优先保留核心业务表，而不是按字母序粗暴截断
        // （否则 config / ai_session 等排在后面的表会整段消失，AI 反而查不到）
        $core = array('config', 'tools', 'class', 'orders', 'pay', 'site', 'faka',
            'coupons', 'coupon_rules', 'user_coupons', 'coupon_logs', 'qiandao',
            'ai_session', 'ai_audit', 'ai_chat', 'ai_conversations', 'ai_hist_msgs',
            'shequ', 'workorder', 'price', 'site_price', 'cart', 'logs', 'kms', 'account');
        $rank = function($t) use ($core) {
            foreach($core as $c) {
                if($t === $c || preg_match('/_' . preg_quote($c, '/') . '$/', $t)) return 0;
            }
            return 1;
        };
        usort($tableList, function($a, $b) use ($rank) {
            $ra = $rank($a); $rb = $rank($b);
            if($ra !== $rb) return $ra - $rb;
            return strcmp($a, $b);
        });
        if(count($tableList) > self::MAX_TABLES) $tableList = array_slice($tableList, 0, self::MAX_TABLES);
        $sig = md5(implode('|', $tableList));
        if(is_file($cacheFile)) {
            $raw = @file_get_contents($cacheFile);
            $cached = $raw ? @json_decode($raw, true) : null;
            if(is_array($cached) && isset($cached['sig'], $cached['time'], $cached['schema'])
                && $cached['sig'] === $sig && (time() - intval($cached['time'])) < self::CACHE_TTL
                && is_array($cached['schema'])) {
                return $cached['schema'];
            }
        }

        $schema = array();
        foreach($tableList as $t) {
            $cols = array();
            try {
                $rs = $DB->getAll("SHOW FULL COLUMNS FROM `" . $t . "`");
                if(is_array($rs)) {
                    foreach($rs as $r) {
                        if(!is_array($r) || !isset($r['Field'])) continue;
                        $cols[$r['Field']] = array(
                            'type' => isset($r['Type']) ? $r['Type'] : '',
                            'key' => isset($r['Key']) ? $r['Key'] : '',
                            'default' => isset($r['Default']) ? $r['Default'] : null,
                            'comment' => isset($r['Comment']) ? $r['Comment'] : '',
                            'extra' => isset($r['Extra']) ? $r['Extra'] : '',
                        );
                    }
                }
            } catch(Exception $e) {  }
            $schema[$t] = array('cols' => $cols);
        }

        @file_put_contents($cacheFile, json_encode(array('sig' => $sig, 'time' => time(), 'schema' => $schema), JSON_UNESCAPED_UNICODE), LOCK_EX);
        return $schema;
    }

        // 推断真实表前缀，供字典说明使用
    private static function detectPrefix($tables, $dbconfig) {
        if(is_array($dbconfig) && !empty($dbconfig['dbqz'])) return rtrim($dbconfig['dbqz'], '_');
        foreach($tables as $t) {
            $pos = strpos($t, '_');
            if($pos !== false) return substr($t, 0, $pos);
        }
        return 'shua';
    }

        // 按业务后缀找真实表名
    private static function findTable($tables, $suffix) {
        $exact = null;
        foreach($tables as $t) {
            if($t === $suffix) return $t;
            if(preg_match('/_' . preg_quote($suffix, '/') . '$/', $t)) {
                if($exact === null || strlen($t) < strlen($exact)) $exact = $t;
            }
        }
        return $exact;
    }

    private static function readConfigKeys($tConfig) {
        global $DB;
        if(!$tConfig) return array();
        try {
            $rs = $DB->getAll("SELECT `k` FROM `" . $tConfig . "` ORDER BY `k` LIMIT 200");
            $keys = array();
            if(is_array($rs)) foreach($rs as $r) { if(is_array($r) && isset($r['k'])) $keys[] = $r['k']; }
            return $keys;
        } catch(Exception $e) { return array(); }
    }

    private static function configKeyMeanings($realKeys) {
        $known = array(
            'sitename' => '站点名称', 'keywords' => '站点关键词', 'description' => '站点描述',
            'kfqq' => '客服QQ', 'kfwx' => '客服微信', 'notice' => '站点公告',
            'anounce' => '首页公告（大块正文，常含HTML）', 'modal' => '首页弹窗公告',
            'bottom' => '站点工具/友情链接', 'alert' => '在线下单提示',
            'gg_search' => '订单查询页公告', 'gg_panel' => '分站后台公告',
            'gg_announce' => '所有分站首页公告', 'footer' => '首页底部排版',
            'paymsg' => '支付页提示', 'appalert' => 'APP启动弹窗',
            'qiandao_reward' => '签到奖励', 'qiandao_mult' => '签到倍数',
            'qiandao_day' => '签到周期上限（为0时不要拿它截断连续天数，否则连续签到规则永不触发）',
            'template' => '当前前台模板目录名', 'version' => '系统版本号',
            'admin_user' => '后台管理员账号', 'admin_pwd' => '后台管理员密码（禁止读取）',
        );
        $out = array();
        foreach($known as $k => $v) {
            // 键不存在时不写进提示，避免 AI 直接 UPDATE 一个不存在的键
            if(!empty($realKeys) && !in_array($k, $realKeys, true)) continue;
            $out[] = $k . '=' . $v;
        }
        return $out;
    }

        // 业务语义知识：只写 DDL 表达不了的含义，need 里的字段必须真实存在才会输出
    private static function semantics() {
        return array(
            'tools' => array(
                array('need' => array('is_curl'), 'text' => 'is_curl 发货方式枚举（最易搞错）：0=手动发货; 1=自定义访问URL/POST; 2=自动提交到社区/卡盟; 3=自动发送提醒邮件/微信; 4=自动发卡密; 5=直接显示指定内容。prid 是加价模板ID，不是发货方式，别混淆。'),
                array('need' => array('active'), 'text' => 'active=上架状态(1上架/显示, 0下架)。上下架只改这个字段。'),
                array('need' => array('price', 'cost', 'cost2', 'prid'), 'text' => '价格校验(admin/shopedit.php)：prid=0 时取 price/cost/cost2，必须 cost2 <= cost <= price；prid>0 时取 price1。name 与 price 不能为空。'),
                array('need' => array('is_curl', 'shequ'), 'text' => 'is_curl=2 必须选择 shequ(对接社区)，否则后台报错「请选择对接社区！」。'),
                array('need' => array('cid', 'name', 'price'), 'text' => '新增商品必须写全字符串字段：input 给「下单账号」，inputs/desc/alert/shopimg/prices 无内容给空字符串 \'\' 而不是留 NULL，否则前台 gettool 返回后 JS 会拼出名为「null」的输入框、库存显示异常。stock 给 0，is_curl=0，active=1，sort 取当前最大值+1。'),
                array('need' => array('desc', 'repeat'), 'text' => '【真实踩坑】`desc`(DESCRIBE 简写) 与 `repeat`(REPEAT 函数/循环语句) 都是 MySQL 5.7 保留字，作为列名不加反引号会让整条 INSERT/UPDATE 直接报 1064 语法错，数据根本写不进去。写商品 SQL 时给所有列名统一加反引号，或至少保证这两个字段带反引号；生成计划后先用 db_count_affected 预演一次确认能影响 1 行再让管理员确认。'),
                array('need' => array('validate', 'valiserv'), 'text' => 'validate=验证操作(0不验证,1验证QQ空间权限,2验证已开通服务-符合则禁止下单,3验证已开通服务-符合则不对接社区)；valiserv 为要验证的服务(vip/svip/red/green/sgreen/yellow/syellow/hollywood/qqmsey/qqmstw/weiyun/sweiyun)。'),
                array('need' => array('min', 'max', 'multi', 'repeat'), 'text' => 'min/max=最小最大下单数; multi=显示数量选择框(0否1是); repeat=允许重复下单(0否1是); value=下单数量基数。'),
            ),
            'class' => array(
                array('need' => array('cid', 'name', 'sort', 'active'), 'text' => 'cid=分类ID(自增); name=分类名; sort=排序; active=显示状态(1显示0隐藏)。新增: INSERT INTO pre_class (name,active,sort) VALUES (\'名称\',1,0)。'),
                array('absent' => array('pid'), 'text' => '重要纠错：本表没有 pid / parent_id / 父分类字段，分类不是树形结构。禁止写 SELECT cid,name,pid 或按父分类递归查询；商品 cid=0 时前台显示「未分类」，重新指定分类即可。'),
            ),
            'orders' => array(
                array('need' => array('tradeno', 'status', 'djzt'), 'text' => 'tradeno=关联支付流水号(pay.trade_no); status=订单状态; djzt=对接状态; djorder=对接订单号。订单表主键是 id，没有 oid 字段；订单表与支付表通过 orders.tradeno = pay.trade_no 关联。'),
                array('absent' => array('oid'), 'text' => '重要纠错：本表不存在 oid 字段，查订单不要用 oid，用 id / tradeno / tid / userid 定位。'),
                array('need' => array('input', 'value', 'money', 'cost'), 'text' => 'input~input5=买家下单填写内容; value=数量; money=订单金额; cost=成本; addtime=下单时间; endtime=完成时间。'),
            ),
            'pay' => array(
                array('need' => array('trade_no', 'status'), 'text' => 'trade_no=本站订单号(主键，必须纯数字：other/submit.php 有 is_numeric 校验，含字母会提示「订单号不符合要求」；生成用 date(\'YmdHis\')+随机数字，不要用 uniqid()); status=支付状态(0未支付,1已支付)。'),
                array('need' => array('type', 'money', 'origin_money'), 'text' => 'type=支付方式(alipay/wxpay/qqpay/rmb/free); money=应付金额(已扣券); origin_money=优惠前金额; coupon_id/coupon_money=所用用户券与抵扣额; seckill_id=秒杀ID(0普通)。'),
                array('need' => array('tid', 'num'), 'text' => 'tid=商品ID; num=数量; userid=用户ID; addtime=下单时间; endtime=支付完成时间。'),
            ),
            'site' => array(
                array('need' => array('zid', 'user', 'power'), 'text' => 'zid=站点ID(主键); user=账号; power=权限等级(0普通用户,1分站,2超级); rmb=余额; sitename=分站名称。'),
                array('need' => array('pwd'), 'text' => 'pwd=密码：永远不读取、不展示（查询会自动脱敏为 ******），仅在管理员明确要求时可帮重置：UPDATE pre_site SET pwd=\'新密码\' WHERE zid=N。'),
                array('need' => array('domain', 'upzid'), 'text' => 'domain/domain2=绑定域名; upzid=上级分站; status=账号状态; endtime=到期时间。分站也有自己的 anounce/bottom/modal/alert/kfqq 等文案字段，改分站文案要按 zid 过滤，别只改全站 config 表。'),
            ),
            'config' => array(
                array('need' => array('k', 'v'), 'text' => 'k=配置键(主键), v=配置值。改配置: UPDATE pre_config SET v=\'新值\' WHERE k=\'键名\'。键不存在时不会报错但也不会生效，先查实际键列表。'),
            ),
            'coupons' => array(
                array('need' => array('cid', 'type', 'value'), 'text' => 'cid=券ID; type=类型(0满减,1折扣,2无门槛现金); value=面值(折扣券如8.5表示85折); min_amount=门槛; total/used=发放总量/已发数; active=启用。这张表描述「券是什么」，不描述「怎么得到」。'),
            ),
            'coupon_rules' => array(
                array('need' => array('rid', 'scene', 'cid'), 'text' => 'scene=发放场景(0每日签到,1推广链接,2抽奖商品,3用户注册,4下单完成,5首次充值); cid=关联券ID; params=场景参数JSON。同一张券可配多条规则(任一完成即得)；配了规则的券不会出现在领券中心手动领取列表。'),
            ),
            'user_coupons' => array(
                array('need' => array('ucid', 'status'), 'text' => 'ucid=主键; status=状态(0未使用,1已使用,2已过期,3已退回); get_time/use_time/expire_time; trade_no=使用的订单号。'),
            ),
            'coupon_logs' => array(
                array('need' => array('type'), 'text' => 'type=类型(0发放,1使用,2过期,3退回); reason=原因。签到去重靠它：连续天数达到N后第N+1天依然满足>=N，必须按「途径+档位」去重，否则天天重复发券。抽奖(scene=2)抽中即归用户，不受 limit_per_user 限制。'),
            ),
            'qiandao' => array(
                array('need' => array('continue_days'), 'text' => 'continue_days=连续签到天数。老库可能仍叫 continue（MySQL 保留字，必须反引号包裹），读写都要兼容；date=签到日期, reward=奖励金额, qq=签到账号。'),
            ),
            'faka' => array(
                array('need' => array('kid', 'km'), 'text' => 'kid=卡密ID; km=卡密内容; pw=卡密密码; orderid=已售订单; usetime=使用时间。红线：km/pw 属于敏感数据，不要整表导出或回显卡密内容，只统计数量/按 orderid 核对归属。'),
            ),
            'workorder' => array(
                array('need' => array('id'), 'text' => '工单表：按 status/type 筛选，回复内容注意保留原有 HTML。'),
            ),
            'shequ' => array(
                array('need' => array('id'), 'text' => '对接社区配置表：商品 is_curl=2 时通过 shequ 字段关联本表，改对接参数前先看清 type/url/key 字段含义。'),
            ),
            'ai_session' => array(
                array('need' => array('session_id'), 'text' => 'AI 会话表：messages 存对话JSON, pending_plan 存待确认计划, ai_state 存分步执行状态。'),
            ),
            'ai_audit' => array(
                array('need' => array('tool'), 'text' => 'AI 审计表：tool=调用的工具, target=SQL/路径, result=success/fail, detail=错误详情。排查 AI 为什么失败先查这张表。'),
            ),
        );
    }

        // 业务域分组，用于把表按人类可理解的方式组织
    private static function domainGroups() {
        return array(
            '商品与分类' => array('tools', 'class', 'price', 'site_price', 'toollogs', 'kms', 'faka', 'goods'),
            '订单与支付' => array('orders', 'pay', 'cart', 'refund_requests', 'workorder', 'logs'),
            '用户与分站' => array('site', 'account', 'points', 'tixian', 'supplier', 'suppoints', 'suptixian', 'invite', 'invitelog', 'inviteshop'),
            '营销活动' => array('coupons', 'coupon_rules', 'user_coupons', 'coupon_logs', 'qiandao', 'gift', 'giftlog', 'seckill'),
            '内容与配置' => array('config', 'cache', 'article', 'message', 'apps', 'sendcode', 'ip_blacklist'),
            '对接与接口' => array('shequ', 'api_keys', 'api_logs', 'api_rsa', 'api_nonce', 'api_rate_limit', 'sync_config'),
            '客服与邮件' => array('chat_session', 'chat_message', 'mail_queue', 'mail_log', 'mail_template', 'mail_stats', 'email_theme'),
            'AI助手自身' => array('ai_session', 'ai_audit', 'ai_chat', 'ai_conversations', 'ai_hist_msgs'),
        );
    }

    private static function buildDictionary($schema, $tables, $prefix, $configKeys, $siteName) {
        $d = array();
        $check = array('tables' => count($tables), 'dropped' => array(), 'generated_at' => date('Y-m-d H:i:s'));
        $groups = self::domainGroups();
        $sem = self::semantics();
        $schemaText = array();

        $d[] = '===== 全局铁律（改任何代码/数据前必读）=====';
        $d[] = '0) 本字典由运行时真实表结构自动生成，下面列出的字段名全部经过校验；系统提示或历史对话里若出现与本字典冲突的字段名（例如 pid、oid），一律以本字典为准，那些字段不存在，禁止使用。';
        $d[] = '1) 表前缀：真实前缀为 ' . $prefix . '_。你写的 SQL 里一律写 pre_xxx（如 pre_tools、pre_class、pre_config），'
            . 'PDO 层会自动替换成真实前缀；替换只作用于 SQL 字符串本身——用参数绑定传表名会失效。'
            . '错误写法 SHOW TABLES LIKE :n（:n=\'pre_pay\' 会去查名为 pre_pay 的表）；'
            . '正确做法：先 SHOW TABLES 取全部表名在 PHP 侧换算比对，或把表名直接拼进 SQL 字符串。';
        $d[] = '2) 后台下拉框回显靠JS：原程序在 <select default="值"> 上写值，由 admin/assets/js/shopedit.js 末尾循环 $("select[default]") 统一赋值。'
            . 'JS被缓存或未执行时所有下拉框会停在第一个option（表现为商品变成「手动发货」、分类变「未分类」）。改动下拉框必须用PHP输出 selected，不能只依赖JS。';
        $d[] = '3) 隐藏必填字段会静默拦截提交：表单里被 display:none 隐藏的输入框若带 required/min，浏览器照样校验但无法聚焦提示，结果就是「点保存没反应」。隐藏区域必须加 disabled。';
        $d[] = '4) PHP单引号字符串(echo \'<script>...\')内禁止出现裸单引号——注释里也不行，会提前闭合字符串导致 Parse error。';
        $d[] = '5) 后台JS/CSS版本号用 filemtime，不要写死 VERSION 常量（写死会导致改了JS不生效）。';
        $d[] = '6) 订单号(trade_no)必须纯数字：other/submit.php 有 is_numeric 校验，含字母会提示「订单号不符合要求」。生成方式：date(\'YmdHis\') + 随机数字，不要用 uniqid()（会产生A-F字母）。';
        $d[] = '7) 写操作绝不直接执行，必须 db_plan 走管理员弹窗确认；pwd / 卡密 / 密钥类字段永远不读取、不回显。';
        $d[] = '8) 查询结果为空或报错就直说，不许编；既有查询又有修改时，最终回复必须先把查询结果完整回答，再提示计划待确认。';
        $d[] = '9) 【SQL 语法红线】MySQL 5.7 保留字作列名必须加反引号，否则整条语句报 1064 语法错、数据根本插不进去。'
            . '最省事的做法：写 INSERT/UPDATE 时给所有列名统一加反引号（项目自带 sup/shopedit.php 就是这么写的）。'
            . '本库已自动扫描出的保留字字段见下方清单，凡是清单里的字段，不加反引号一定失败；'
            . '遇到「SQL 看着没问题却报语法错」，第一反应查保留字和 SHOW CREATE TABLE，不要去猜子查询或默认值。';

        if(empty($tables)) {
            $d[] = '【警告】本次未能读取实时表结构（数据库未就绪或无权限）。以下只提供最小可用知识，'
                . '动手前必须先用 db_list_tables 与 db_describe 复核真实表名和字段，严禁凭印象写 SQL。';
            return array(
                'dictionary' => $d, 'lookup_examples' => array(), 'schema_text' => array(),
                'check' => $check, 'groups' => $groups
            );
        }

        // ---- 意图 → 查询示例（全部用真实字段动态拼装，杜绝幻觉字段）----
        $ex = array();
        $ex = array_merge($ex, self::lookupExamples($schema, $tables, $prefix));
        $d[] = '';
        $d[] = '===== 模糊需求定位：照抄这些示例，不要自己编字段 =====';
        foreach($ex as $line) $d[] = $line;

        // ---- 全表结构清单 ----
        // ---- 本库保留字字段清单：真实扫描，不靠记忆 ----
        $reservedByTable = array();
        foreach($schema as $t => $info) {
            $r = SqlKeywords::reservedIn(array_keys($info['cols']));
            if($r) $reservedByTable[$t] = $r;
        }
        $d[] = '';
        $d[] = '===== 本库必须加反引号的保留字字段（MySQL 5.7 / 实时扫描）=====';
        if($reservedByTable) {
            foreach($reservedByTable as $t => $cols) {
                $quoted = array();
                foreach($cols as $c) $quoted[] = SqlKeywords::quote($c);
                $d[] = '  ' . $t . '：' . implode(', ', $quoted);
            }
            $d[] = '  - 以上字段在任何 SQL 中出现都必须写成反引号形式；最稳妥的是 INSERT/UPDATE 里给所有列名统一加反引号。';
            $d[] = '  - 语法报错(1064)排查顺序：先看字段名是否保留字 → 再 SHOW CREATE TABLE 看真实定义 → 最后才怀疑子查询/默认值。';
        } else {
            $d[] = '  （本次未扫描到保留字字段）';
        }

        // ---- 写操作正确模板：直接堵住「新增商品」这类真实踩坑场景 ----
        $d[] = '';
        $d[] = '===== 写操作正确模板（列名全部反引号，照抄后替换值）=====';
        $d[] = '新增商品：INSERT INTO pre_tools (`cid`,`name`,`price`,`cost`,`cost2`,`prid`,`input`,`inputs`,`prices`,`desc`,`alert`,`shopimg`,`is_curl`,`active`,`sort`,`value`,`min`,`max`,`multi`,`repeat`,`validate`,`ts`,`stock`,`sales`,`addtime`) '
            . "VALUES (分类ID,'商品名',售价,0,0,0,'下单账号','','','简介','提示','',发货方式,1,排序值,1,1,100,0,0,0,0,库存,0,NOW());";
        $d[] = '  - `desc` 和 `repeat` 是 5.7 保留字，漏了反引号整条语句直接 1064，商品根本插不进去（已真实发生过）。';
        $d[] = '  - zid 有 DEFAULT 1，主站商品可不写；update_time 是 ON UPDATE CURRENT_TIMESTAMP，不要手写。';
        $d[] = '  - 字符串字段无内容给空字符串 \'\'，不要留 NULL，否则前台会多出名为「null」的输入框、库存显示异常。';
        $d[] = '新增卡密：INSERT INTO pre_faka (`tid`,`km`,`pw`) VALUES (商品tid,\'TEST-0001\',\'\'); —— kid 自增、orderid 默认 0、sid 默认 0、addtime 可留空，都不用手写。';
        $d[] = '  - 库存真相：is_curl=4(自动发卡) 时，前台库存只认 SELECT count(*) FROM pre_faka WHERE tid=N AND orderid=0，'
            . 'pre_tools.stock 会被忽略（后台设置库存也刻意跳过 is_curl=4 的商品）。想让商品有库存，必须真的插卡密，改 stock 没用。';
        $d[] = '  - 卡密 km/pw 是敏感数据：不要用 db_select 整表读取或把内容贴进回复，只按 tid/orderid 统计数量与核对归属。';

        $d[] = '';
        $d[] = '===== 真实表结构（字段名 / 注释；需要类型时 db_describe）=====';
        $usedSuffix = array();
        foreach($groups as $gname => $suffixes) {
            $lines = array();
            foreach($suffixes as $sfx) {
                $t = self::findTable($tables, $sfx);
                if(!$t || isset($usedSuffix[$t])) continue;
                $usedSuffix[$t] = true;
                $cols = $schema[$t]['cols'];
                if(!$cols) {
                    $lines[] = '  ' . $t . '（字段读取失败，用 db_describe 复核）';
                    continue;
                }
                $parts = array();
                $isCore = isset($sem[$sfx]);
                if($isCore) {
                    foreach($cols as $fn => $meta) {
                        // [R] = MySQL 5.7 保留字，SQL 里必须写成反引号形式
                        $s = SqlKeywords::isReserved($fn) ? ('`' . $fn . '`[R]') : $fn;
                        if($meta['key'] === 'PRI') $s .= '[PK]';
                        if($meta['comment'] !== '') $s .= '{' . self::cut($meta['comment'], 16) . '}';
                        $parts[] = $s;
                    }
                    $lines[] = '  ' . $t . '：' . implode(', ', $parts);
                } else {
                    // 非核心表只报存在与列数，但保留字字段必须点名，避免 AI 自己拼 SQL 时踩坑
                    $r = SqlKeywords::reservedIn(array_keys($cols));
                    $rq = array();
                    foreach($r as $c) $rq[] = SqlKeywords::quote($c);
                    $lines[] = '  ' . $t . '：共 ' . count($cols) . ' 列（完整字段用 db_describe 查看）'
                        . ($rq ? '；保留字字段 ' . implode(', ', $rq) . ' 必须反引号' : '');
                }
                $schemaText[$t] = array_keys($cols);
            }
            if(!$lines) continue;
            $d[] = '【' . $gname . '】';
            $d = array_merge($d, $lines);
        }
        // 未归入任何业务域的表，给一行摘要，避免 AI 以为它们不存在
        $left = array();
        foreach($tables as $t) { if(!isset($usedSuffix[$t])) $left[] = $t; }
        if($left) {
            $d[] = '【其它已存在表（需要时先 db_describe）】' . implode(', ', $left);
            foreach($left as $t) {
                $schemaText[$t] = array_keys($schema[$t]['cols']);
            }
        }

        // ---- 业务语义注解（逐条校验字段存在性）----
        $d[] = '';
        $d[] = '===== 业务语义与避坑（每条都已校验字段真实存在）=====';
        foreach($sem as $sfx => $items) {
            $t = self::findTable($tables, $sfx);
            if(!$t) continue;
            $cols = array_keys($schema[$t]['cols']);
            $block = array();
            foreach($items as $it) {
                if(isset($it['need'])) {
                    $missing = array_diff($it['need'], $cols);
                    if($missing) {
                        $check['dropped'][] = $t . ' 缺少字段 ' . implode(',', $missing) . '，已丢弃一条过期知识';
                        continue;
                    }
                    $block[] = '  - ' . $it['text'];
                } elseif(isset($it['absent'])) {
                    $still = array_intersect($it['absent'], $cols);
                    if($still) {
                        $check['dropped'][] = $t . ' 实际存在字段 ' . implode(',', $still) . '，已丢弃一条「不存在」纠错';
                        continue;
                    }
                    $block[] = '  - ' . $it['text'];
                }
            }
            if($block) {
                $d[] = '【' . $t . '】';
                $d = array_merge($d, $block);
            }
        }

        // 配置键实时清单
        if(!empty($configKeys)) {
            $d[] = '';
            $d[] = '===== 配置表实际存在的键（共 ' . count($configKeys) . ' 个）=====';
            $d[] = implode(', ', $configKeys);
            $d[] = '  - 文案/公告类键可直接润色改写；值常含 HTML(<br> <a> <span> <div>)，改写时保留标签结构只改文字，先 db_select 读原文。';
        }

        if($check['dropped']) {
            $d[] = '';
            $d[] = '===== 字典自检（自动剔除了与真实库不符的旧知识）=====';
            foreach($check['dropped'] as $x) $d[] = '  - ' . $x;
        }

        // 预算裁剪：优先保留开头铁律与表结构，超长时截断尾部语义并明确告知
        $d = self::fitBudget($d, self::MAX_DICT_CHARS);

        return array(
            'dictionary' => $d, 'lookup_examples' => $ex, 'schema_text' => $schemaText,
            'check' => $check, 'groups' => $groups
        );
    }

        // 动态拼装定位示例：只使用真实存在的字段
    private static function lookupExamples($schema, $tables, $prefix) {
        $out = array();
        $make = function($sfx, $label, $wantCols, $whereCols, $extra = '') use ($schema, $tables, &$out) {
            $t = self::findTable($tables, $sfx);
            if(!$t) return;
            $cols = array_keys($schema[$t]['cols']);
            if(!$cols) return;
            $sel = array_values(array_intersect($wantCols, $cols));
            if(!$sel) $sel = array_slice($cols, 0, 6);
            $wh = array_values(array_intersect($whereCols, $cols));
            if(!$wh) return;
            $conds = array();
            foreach($wh as $c) $conds[] = SqlKeywords::quote($c) . " LIKE '%关键词%'";
            // 列名统一转义：保留字字段（如 tools.desc）自动带反引号，AI 照抄即不会触发 1064
            $sql = 'SELECT ' . SqlKeywords::quoteList($sel) . ' FROM pre_' . $sfx . ' WHERE ' . implode(' OR ', $conds) . ' LIMIT 20';
            $out[] = '  - ' . $label . '：' . $sql;
            if($extra !== '') $out[] = '    ' . $extra;
        };

        $make('config', '找配置', array('k', 'v'), array('k', 'v'), '改配置：UPDATE pre_config SET v=\'新值\' WHERE k=\'键名\'');
        $make('tools', '找商品', array('tid', 'name', 'price', 'cid', 'active', 'is_curl'), array('name', 'desc'));
        $make('class', '找分类', array('cid', 'name', 'sort', 'active'), array('name'), '注意：分类表没有 pid/父分类字段，不要按树形查。');
        $make('orders', '找订单', array('id', 'tid', 'tradeno', 'status', 'money', 'addtime'), array('tradeno', 'input', 'djorder'));
        $make('pay', '找支付流水', array('trade_no', 'type', 'money', 'status', 'addtime'), array('trade_no', 'api_trade_no'));
        $make('site', '找分站/用户', array('zid', 'user', 'sitename', 'power', 'rmb'), array('user', 'sitename', 'domain'), '禁止查询 pwd；按 zid 过滤后再改分站文案。');
        $make('faka', '查卡密归属', array('kid', 'tid', 'orderid', 'usetime'), array('orderid', 'tid'), '只查归属与数量，不要回显 km/pw 卡密内容。');
        $make('coupons', '找优惠券', array('cid', 'name', 'type', 'value', 'active'), array('name'));
        $make('coupon_rules', '找发放规则', array('rid', 'scene', 'cid', 'active'), array('params'));
        $make('ai_audit', '排查 AI 失败', array('id', 'tool', 'target', 'result', 'detail', 'created_at'), array('tool', 'detail'));

        $out[] = '  - 查到多个候选：把「名称+ID」列出来反问确认；只查到一个直接继续；查不到如实说没找到并建议换关键词，不要编造。';
        $out[] = '  - 写 SQL 前若对字段有半点不确定，先 db_describe 一次（同一张表不要重复 describe）；表结构以上方真实清单为准。';
        return $out;
    }

        // 超长时从尾部裁剪，并留下明确提示，而不是静默丢掉关键信息
    private static function fitBudget($lines, $max) {
        $total = 0;
        foreach($lines as $l) $total += strlen($l) + 1;
        if($total <= $max) return $lines;
        $keep = array();
        $used = 0;
        foreach($lines as $l) {
            $n = strlen($l) + 1;
            if($used + $n > $max - 120) break;
            $keep[] = $l; $used += $n;
        }
        $keep[] = '（字典已达长度上限，其余表的完整字段请用 db_describe 实时查看；上方内容均为真实结构。）';
        return $keep;
    }

    private static function cut($s, $n) {
        if(function_exists('mb_substr')) return mb_substr($s, 0, $n, 'UTF-8');
        return substr($s, 0, $n);
    }
}
