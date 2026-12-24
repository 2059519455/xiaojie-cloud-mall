<?php

namespace lib;

// 优惠券服务类
class Coupon
{
        // 优惠券类型
    const TYPE_FULL_MINUS = 0;  // 满减券：满 min_amount 减 value
    const TYPE_DISCOUNT   = 1;  // 折扣券：value 为折扣数，如 8.5 表示 8.5 折
    const TYPE_CASH       = 2;  // 无门槛现金券：直接抵扣 value

        // 自动发放场景
    const SCENE_SIGNIN   = 0;   // 每日签到
    const SCENE_PROMOTE  = 1;   // 推广链接
    const SCENE_LOTTERY  = 2;   // 抽奖商品
    const SCENE_REGISTER = 3;   // 用户注册
    const SCENE_ORDER    = 4;   // 下单完成
    const SCENE_RECHARGE = 5;   // 首次充值
    const SCENE_TOTAL_SPEND = 6; // 累计消费达标：领券中心手动领取（非自动发放）

        // 自动发放日志前缀，用于按途径统计已发次数
    const LOG_PREFIX_AUTO = '场景自动发放：';

        // 用户券状态
    const STATUS_UNUSED  = 0;
    const STATUS_USED    = 1;
    const STATUS_EXPIRED = 2;
    const STATUS_REFUND  = 3;

    
    private $DB;

    public function __construct()
    {
        global $DB;
        $this->DB = $DB;
    }

        // 判断优惠券相关表是否存在（老站未升级时避免直接报错）
    // 表存在时顺带做一次字段自愈：老库缺少新增列（如 code）会导致发券 INSERT 失败。
    public function tablesReady()
    {
        static $ready = null;
        if ($ready !== null) {
            return $ready;
        }
        try {
            $this->DB->getColumn("SELECT COUNT(*) FROM pre_coupons LIMIT 1");
            $ready = true;
            $this->ensureColumns();
            $this->codeTableReady();   // 券码池（卡密式）：缺表时自动建，免手工升级
        } catch (\Exception $e) {
            $ready = false;
        } catch (\Throwable $e) {
            $ready = false;
        }
        return $ready;
    }

        // 真实表名（pre_ → 实际前缀）
    private function tbl($name)
    {
        $qz = defined('DBQZ') ? DBQZ : 'shua';
        return str_replace('pre_', $qz . '_', $name);
    }

        // 字段自愈：补齐老库缺失的新增列。
    // 只做一次（静态标记），失败静默不阻断业务。
    private function ensureColumns()
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;

        $need = array(
            'pre_coupons' => array(
                "ALTER TABLE `%s` ADD COLUMN `code` varchar(32) DEFAULT NULL COMMENT '兑换券码'",
                "ALTER TABLE `%s` ADD COLUMN `limit_per_user` int(11) NOT NULL DEFAULT '0' COMMENT '每人限领'",
                "ALTER TABLE `%s` ADD COLUMN `scope` tinyint(1) NOT NULL DEFAULT '0' COMMENT '适用范围'",
                "ALTER TABLE `%s` ADD COLUMN `scope_ids` varchar(255) DEFAULT NULL COMMENT '适用范围ID'",
            ),
            'pre_user_coupons' => array(
                "ALTER TABLE `%s` ADD COLUMN `code` varchar(32) DEFAULT NULL COMMENT '领取券码'",
                "ALTER TABLE `%s` ADD COLUMN `trade_no` varchar(64) DEFAULT NULL COMMENT '支付订单号'",
            ),
        );

        foreach ($need as $table => $sqls) {
            $real = $this->tbl($table);
            $exist = array();
            try {
                $rows = $this->DB->getAll("SHOW COLUMNS FROM `{$real}`");
                if ($rows) {
                    foreach ($rows as $r) {
                        $exist[] = isset($r['Field']) ? $r['Field'] : '';
                    }
                }
            } catch (\Exception $e) {
                continue;
            } catch (\Throwable $e) {
                continue;
            }
            foreach ($sqls as $sql) {
                // 从语句里取列名
                if (preg_match('/ADD COLUMN `(\w+)`/', $sql, $m)) {
                    if (in_array($m[1], $exist, true)) {
                        continue;
                    }
                }
                try {
                    $this->DB->exec(sprintf($sql, $real));
                } catch (\Exception $e) {
                } catch (\Throwable $e) {
                }
            }
        }
    }

        // 计算一张券在指定金额下可抵扣的金额
    public static function calcDiscount($coupon, $amount)
    {
        $amount = round(floatval($amount), 2);
        if ($amount <= 0) {
            return 0;
        }
        $type  = isset($coupon['type']) ? intval($coupon['type']) : 0;
        $value = floatval(isset($coupon['value']) ? $coupon['value'] : 0);
        if ($value <= 0) {
            return 0;
        }
        // 门槛判断
        $minAmount = floatval(isset($coupon['min_amount']) ? $coupon['min_amount'] : 0);
        if ($minAmount > 0 && $amount < $minAmount) {
            return 0;
        }
        $discount = 0;
        if ($type == self::TYPE_DISCOUNT) {
            // 折扣券：value=8.5 表示 8.5 折，即应付 85%
            $rate = $value / 10;
            if ($rate <= 0 || $rate >= 10) {
                return 0;
            }
            $discount = $amount * (1 - $rate);
            $maxDiscount = floatval(isset($coupon['max_discount']) ? $coupon['max_discount'] : 0);
            if ($maxDiscount > 0 && $discount > $maxDiscount) {
                $discount = $maxDiscount;
            }
        } elseif ($type == self::TYPE_CASH) {
            // 无门槛现金券
            $discount = $value;
        } else {
            // 满减券
            $discount = $value;
        }
        if ($discount > $amount) {
            $discount = $amount;
        }
        if ($discount < 0) {
            $discount = 0;
        }
        return round($discount, 2);
    }

        // 券面值的人性化描述
    public static function valueText($coupon)
    {
        $type  = isset($coupon['type']) ? intval($coupon['type']) : 0;
        $value = floatval(isset($coupon['value']) ? $coupon['value'] : 0);
        if ($type == self::TYPE_DISCOUNT) {
            return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.') . '折';
        }
        return '¥' . number_format($value, 2, '.', '');
    }

        // 券类型名称
    public static function typeText($type)
    {
        $map = array(
            self::TYPE_FULL_MINUS => '满减券',
            self::TYPE_DISCOUNT   => '折扣券',
            self::TYPE_CASH       => '现金券',
        );
        return isset($map[$type]) ? $map[$type] : '未知';
    }

        // 券是否在有效期内
    public function inTime($coupon, $time = null)
    {
        $time = $time ? $time : time();
        if (!empty($coupon['start_time']) && $coupon['start_time'] != '0000-00-00 00:00:00') {
            if (strtotime($coupon['start_time']) > $time) {
                return false;
            }
        }
        if (!empty($coupon['end_time']) && $coupon['end_time'] != '0000-00-00 00:00:00') {
            if (strtotime($coupon['end_time']) < $time) {
                return false;
            }
        }
        return true;
    }

        // 券是否适用于指定商品
    public function matchScope($coupon, $tid = 0, $cid = 0)
    {
        $scope = isset($coupon['scope']) ? intval($coupon['scope']) : 0;
        if ($scope == 0 || empty($coupon['scope_ids'])) {
            return true;
        }
        $ids = array_filter(array_map('intval', explode(',', $coupon['scope_ids'])));
        if (empty($ids)) {
            return true;
        }
        if ($scope == 1) {
            return in_array(intval($cid), $ids, true);
        }
        if ($scope == 2) {
            return in_array(intval($tid), $ids, true);
        }
        return true;
    }

        // 场景统一定义 —— 后台规则管理与前台领券中心共用同一份配置
    public static function sceneList()
    {
        return array(
            self::SCENE_SIGNIN => array(
                'id'    => self::SCENE_SIGNIN,
                'name'  => '每日签到',
                'icon'  => 'fa-calendar-check-o',
                'params'=> array('continue_days' => '连续签到天数'),
                'guide' => '连续签到 %s 天自动发放',
                'url'   => 'user/qiandao.php',
            ),
            self::SCENE_REGISTER => array(
                'id'    => self::SCENE_REGISTER,
                'name'  => '用户注册',
                'icon'  => 'fa-user-plus',
                'params'=> array(),
                'guide' => '新用户注册成功自动发放',
                'url'   => 'user/reg.php',
            ),
            self::SCENE_ORDER => array(
                'id'    => self::SCENE_ORDER,
                'name'  => '下单完成',
                'icon'  => 'fa-shopping-cart',
                'params'=> array('min_amount' => '单笔最低金额'),
                'guide' => '下单满 %s 元自动发放',
                'url'   => 'user/shop.php',
            ),
            self::SCENE_RECHARGE => array(
                'id'    => self::SCENE_RECHARGE,
                'name'  => '首次充值',
                'icon'  => 'fa-credit-card',
                'params'=> array('min_amount' => '最低充值金额'),
                'guide' => '充值满 %s 元自动发放',
                'url'   => 'user/recharge.php',
            ),
            self::SCENE_PROMOTE => array(
                'id'    => self::SCENE_PROMOTE,
                'name'  => '推广链接',
                'icon'  => 'fa-share-alt',
                'params'=> array('invite_num' => '邀请人数'),
                'guide' => '成功邀请 %s 人后自动发放',
                'url'   => 'user/tuiguang.php',
            ),
            self::SCENE_LOTTERY => array(
                'id'    => self::SCENE_LOTTERY,
                'name'  => '抽奖商品',
                'icon'  => 'fa-gift',
                'params'=> array('tid' => '抽奖商品ID'),
                'guide' => '参与指定商品抽奖获得',
                'url'   => '',
            ),
            self::SCENE_TOTAL_SPEND => array(
                'id'     => self::SCENE_TOTAL_SPEND,
                'name'   => '累计消费达标',
                'icon'   => 'fa-line-chart',
                'params' => array('min_amount' => '累计消费满（元）'),
                'guide'  => '累计消费满 %s 元，可在领券中心手动领取',
                'url'    => './?mod=coupon',
                'manual' => true,   // 关键：这是手动领取的资格条件，不参与自动发放
            ),
        );
    }

        // 取单个场景定义
    public static function sceneInfo($scene)
    {
        $list = self::sceneList();
        $scene = intval($scene);
        return isset($list[$scene]) ? $list[$scene] : null;
    }

        // 把一条规则翻译成前台可读的「获取途径」
    public function ruleToWay($rule)
    {
        $scene = intval(isset($rule['scene']) ? $rule['scene'] : 0);
        $info  = self::sceneInfo($scene);
        if (!$info) {
            return null;
        }
        $params = array();
        if (!empty($rule['params'])) {
            $p = json_decode($rule['params'], true);
            if (is_array($p)) {
                $params = $p;
            }
        }
        $guide = $info['guide'];
        if (strpos($guide, '%s') !== false) {
            $val = '';
            foreach ($info['params'] as $key => $label) {
                if (isset($params[$key])) {
                    $val = $params[$key];
                    break;
                }
            }
            $guide = sprintf($guide, $val !== '' ? $val : '-');
        }
        return array(
            'rid'        => intval(isset($rule['rid']) ? $rule['rid'] : 0),
            'scene'      => $scene,
            'scene_text' => $info['name'],
            'icon'       => $info['icon'],
            'guide'      => $guide,
            'url'        => $info['url'],
            'params'     => $params,
            'key'        => $this->wayKey($rule),
            'no_limit'   => ($scene == self::SCENE_LOTTERY),  // 抽中即归用户，不占限领额度
            'manual'     => !empty($info['manual']),          // 手动领取条件（累计消费达标）
        );
    }

        // 生成途径唯一键（含档位参数）
    public function wayKey($rule)
    {
        $scene = intval(isset($rule['scene']) ? $rule['scene'] : 0);
        $info  = self::sceneInfo($scene);
        $name  = $info ? $info['name'] : self::sceneText($scene);
        $params = array();
        if (!empty($rule['params'])) {
            $p = json_decode($rule['params'], true);
            if (is_array($p)) {
                $params = $p;
            }
        }
        $extra = '';
        if ($scene == self::SCENE_SIGNIN && isset($params['continue_days'])) {
            $extra = '连续' . intval($params['continue_days']) . '天';
        } elseif (in_array($scene, array(self::SCENE_ORDER, self::SCENE_RECHARGE), true) && isset($params['min_amount'])) {
            $extra = '满' . floatval($params['min_amount']) . '元';
        } elseif ($scene == self::SCENE_LOTTERY && isset($params['tid'])) {
            $extra = '商品' . intval($params['tid']);
        } elseif ($scene == self::SCENE_TOTAL_SPEND && isset($params['min_amount'])) {
            $extra = '累计消费满' . floatval($params['min_amount']) . '元';
        }
        return $name . ($extra ? '(' . $extra . ')' : '');
    }

        // 某张券绑定的自动发放规则（含场景文字与参数说明）
    public function getRulesOfCoupon($cid)
    {
        if (!$this->tablesReady()) {
            return array();
        }
        try {
            $rows = $this->DB->getAll(
                "SELECT * FROM pre_coupon_rules WHERE cid=:cid AND active=1 ORDER BY rid ASC",
                array(':cid' => intval($cid))
            );
        } catch (\Exception $e) {
            return array();
        } catch (\Throwable $e) {
            return array();
        }
        if (!$rows) {
            return array();
        }
        $out = array();
        foreach ($rows as $r) {
            $scene = intval($r['scene']);
            $extra = '';
            $params = json_decode(isset($r['params']) ? $r['params'] : '', true);
            if (is_array($params)) {
                if ($scene == self::SCENE_SIGNIN && isset($params['continue_days'])) {
                    $extra = '连续签到 ' . intval($params['continue_days']) . ' 天';
                } elseif ($scene == self::SCENE_ORDER && isset($params['min_amount'])) {
                    $extra = '单笔满 ' . number_format($params['min_amount'], 2, '.', '') . ' 元';
                } elseif ($scene == self::SCENE_TOTAL_SPEND && isset($params['min_amount'])) {
                    $extra = '累计消费满 ' . number_format($params['min_amount'], 2, '.', '') . ' 元可手动领取';
                }
            }
            $out[] = array(
                'rid'        => intval($r['rid']),
                'scene'      => $scene,
                'scene_text' => self::sceneText($scene),
                'extra'      => $extra,
            );
        }
        return $out;
    }

        // 适用范围的文字描述
    public function scopeText($coupon)
    {
        $scope = isset($coupon['scope']) ? intval($coupon['scope']) : 0;
        if ($scope == 0 || empty($coupon['scope_ids'])) {
            return '全部商品';
        }
        $ids = array_filter(array_map('intval', explode(',', $coupon['scope_ids'])));
        if (empty($ids)) {
            return '全部商品';
        }
        if ($scope == 1) {
            return '指定分类（' . count($ids) . ' 个）';
        }
        if ($scope == 2) {
            return '指定商品（' . count($ids) . ' 个）';
        }
        return '全部商品';
    }

        // 用户累计消费金额
    public function getUserConsumption($userid)
    {
        $userid = intval($userid);
        if ($userid <= 0) {
            return 0;
        }
        try {
            $v = $this->DB->getColumn(
                "SELECT SUM(point) FROM pre_points WHERE zid=:zid AND action='消费'",
                array(':zid' => $userid)
            );
        } catch (\Exception $e) {
            return 0;
        } catch (\Throwable $e) {
            return 0;
        }
        $v = round(floatval($v), 2);
        return $v > 0 ? $v : 0;
    }

        // 取某张券的「累计消费达标可手动领取」规则（active=1）
    public function getClaimRules($cid)
    {
        if (!$this->tablesReady()) {
            return array();
        }
        try {
            $rows = $this->DB->getAll(
                "SELECT * FROM pre_coupon_rules WHERE cid=:cid AND active=1 AND scene=:scene ORDER BY rid ASC",
                array(':cid' => intval($cid), ':scene' => self::SCENE_TOTAL_SPEND)
            );
        } catch (\Exception $e) {
            return array();
        } catch (\Throwable $e) {
            return array();
        }
        $out = array();
        if ($rows) {
            foreach ($rows as $r) {
                $p = json_decode(isset($r['params']) ? $r['params'] : '', true);
                $min = is_array($p) && isset($p['min_amount']) ? round(floatval($p['min_amount']), 2) : 0;
                $out[] = array('rid' => intval($r['rid']), 'min_amount' => $min);
            }
        }
        return $out;
    }

        // 校验用户是否具备「领券中心手动领取」资格
    public function checkClaimEligibility($cid, $userid)
    {
        $rules = $this->getClaimRules($cid);
        if (empty($rules)) {
            return array(
                'ok' => false, 'msg' => '该优惠券未配置「累计消费达标」领取规则，不支持手动领取',
                'need' => 0, 'current' => 0, 'rules' => array(),
            );
        }
        $needs = array();
        foreach ($rules as $r) {
            $needs[] = $r['min_amount'];
        }
        $need    = min($needs);
        $current = $this->getUserConsumption($userid);
        if ($userid <= 0 || $current + 0.001 < $need) {
            return array(
                'ok'      => false,
                'msg'     => '累计消费未达标：需满 ¥' . number_format($need, 2, '.', '')
                    . '，你当前累计消费 ¥' . number_format($current, 2, '.', '')
                    . '，还差 ¥' . number_format(max(0, $need - $current), 2, '.', ''),
                'need'    => $need,
                'current' => $current,
                'rules'   => $rules,
            );
        }
        return array(
            'ok' => true, 'msg' => '', 'need' => $need,
            'current' => $current, 'rules' => $rules,
        );
    }

        // 领券中心：可领取的券列表
    public function getAvailableList($zid, $userid = 0)
    {
        if (!$this->tablesReady()) {
            return array();
        }
        $now = date('Y-m-d H:i:s');
        $rows = $this->DB->getAll(
            "SELECT * FROM pre_coupons
             WHERE active=1 AND (zid=0 OR zid=:zid)
               AND (start_time IS NULL OR start_time='0000-00-00 00:00:00' OR start_time<=:now1)
               AND (end_time IS NULL OR end_time='0000-00-00 00:00:00' OR end_time>=:now2)
             ORDER BY cid DESC",
            array(':zid' => intval($zid), ':now1' => $now, ':now2' => $now)
        );
        if (!$rows) {
            return array();
        }
        // 一次性取出启用中的自动发放规则，按券ID归组
        $rulesMap = array();
        try {
            $ruleRows = $this->DB->getAll("SELECT * FROM pre_coupon_rules WHERE active=1 ORDER BY rid ASC");
            if ($ruleRows) {
                foreach ($ruleRows as $r) {
                    $rulesMap[intval($r['cid'])][] = $r;
                }
            }
        } catch (\Exception $e) {
            $rulesMap = array();
        } catch (\Throwable $e) {
            $rulesMap = array();
        }
        $list = array();
        foreach ($rows as $row) {
            $row['discount_text'] = self::valueText($row);
            $row['type_text']     = self::typeText(intval($row['type']));
            $row['remain']        = intval($row['total']) > 0 ? max(0, intval($row['total']) - intval($row['used'])) : -1; // -1 表示不限量
            $row['received']      = 0;
            $row['can_receive']   = true;
            $row['receive_msg']   = '';
            // 已领取数量 / 按状态拆分（签到、下单、券码兑换等渠道发的券都会计入）
            $row['received']        = 0;
            $row['received_unused'] = 0;
            $row['received_used']   = 0;
            $row['received_expired']= 0;
            $row['got_state']       = 'none';   // none=未领取 unused=已领未用 used=已用过 mixed=多张混合
            $row['got_state_text']  = '未领取';
            if ($userid > 0) {
                $row['received'] = intval($this->DB->getColumn(
                    "SELECT COUNT(*) FROM pre_user_coupons WHERE cid=:cid AND userid=:userid",
                    array(':cid' => $row['cid'], ':userid' => $userid)
                ));
                $row['received_unused'] = intval($this->DB->getColumn(
                    "SELECT COUNT(*) FROM pre_user_coupons WHERE cid=:cid AND userid=:userid AND status=0",
                    array(':cid' => $row['cid'], ':userid' => $userid)
                ));
                $row['received_used'] = intval($this->DB->getColumn(
                    "SELECT COUNT(*) FROM pre_user_coupons WHERE cid=:cid AND userid=:userid AND status=1",
                    array(':cid' => $row['cid'], ':userid' => $userid)
                ));
                $row['received_expired'] = intval($this->DB->getColumn(
                    "SELECT COUNT(*) FROM pre_user_coupons WHERE cid=:cid AND userid=:userid AND status=2",
                    array(':cid' => $row['cid'], ':userid' => $userid)
                ));

                if ($row['received'] <= 0) {
                    $row['got_state']      = 'none';
                    $row['got_state_text'] = '未领取';
                } elseif ($row['received_unused'] > 0 && $row['received'] == $row['received_unused']) {
                    $row['got_state']      = 'unused';
                    $row['got_state_text'] = '已领取 · 未使用'
                        . ($row['received_unused'] > 1 ? '（' . $row['received_unused'] . '张）' : '');
                } elseif ($row['received_used'] > 0 && $row['received'] == $row['received_used']) {
                    $row['got_state']      = 'used';
                    $row['got_state_text'] = '已领取 · 已使用'
                        . ($row['received_used'] > 1 ? '（' . $row['received_used'] . '张）' : '');
                } elseif ($row['received_expired'] > 0 && $row['received'] == $row['received_expired']) {
                    $row['got_state']      = 'expired';
                    $row['got_state_text'] = '已领取 · 已失效'
                        . ($row['received_expired'] > 1 ? '（' . $row['received_expired'] . '张）' : '');
                } else {
                    $row['got_state']      = 'mixed';
                    $row['got_state_text'] = '已领取 ' . $row['received'] . ' 张（未用'
                        . $row['received_unused'] . '／已用' . $row['received_used']
                        . '／失效' . $row['received_expired'] . '）';
                }
            }

            // 每人限领：0 或留空 = 不限量（发放次数交给发放规则控制）
            $limit = intval(isset($row['limit_per_user']) ? $row['limit_per_user'] : 0);

            // ---- 逐条列出领取条件 ----
            $conds = array();

            // 登录状态
            $conds[] = array(
                'label' => $userid > 0 ? '已登录' : '需要先登录',
                'ok'    => $userid > 0,
            );

            // 活动时间
            if (!empty($row['start_time']) && $row['start_time'] != '0000-00-00 00:00:00'
                && !empty($row['end_time']) && $row['end_time'] != '0000-00-00 00:00:00') {
                $conds[] = array(
                    'label' => '活动时间：' . substr($row['start_time'], 0, 16) . ' 至 ' . substr($row['end_time'], 0, 16),
                    'ok'    => true,
                );
            } else {
                $conds[] = array('label' => '活动时间：长期有效', 'ok' => true);
            }

            // 使用门槛
            $conds[] = array(
                'label' => floatval($row['min_amount']) > 0
                    ? '订单满 ¥' . number_format($row['min_amount'], 2, '.', '') . ' 可用'
                    : '无使用门槛',
                'ok'    => true,
            );

            // 适用范围
            $scopeTxt = $this->scopeText($row);
            $conds[] = array('label' => '适用范围：' . $scopeTxt, 'ok' => true);

            // 有效期（领取后）
            if (intval($row['valid_days']) > 0) {
                $conds[] = array('label' => '领取后 ' . intval($row['valid_days']) . ' 天内有效', 'ok' => true);
            }

            // 券码模式（卡密式）
            if ($row['need_code']) {
                $conds[] = array('label' => '获取方式：需使用券码兑换（一码一用）', 'ok' => false);
            }

            // 库存
            if ($row['remain'] < 0) {
                $conds[] = array('label' => '库存：不限量', 'ok' => true);
            } else {
                $conds[] = array(
                    'label' => '剩余库存：' . $row['remain'] . ' / ' . intval($row['total']) . ' 张',
                    'ok'    => $row['remain'] > 0,
                );
            }

            // ---- 获取途径：完全由 pre_coupon_rules 决定 ----
            // scene=6「累计消费达标」是「领券中心手动领取的资格条件」，不是自动发放途径，
            // 单独拆出来；其余场景仍是自动发放途径。
            $ways = array();
            $claimRules = array();
            if (isset($rulesMap[intval($row['cid'])])) {
                foreach ($rulesMap[intval($row['cid'])] as $r) {
                    if (intval($r['scene']) == self::SCENE_TOTAL_SPEND) {
                        $p = json_decode(isset($r['params']) ? $r['params'] : '', true);
                        $claimRules[] = array(
                            'rid' => intval($r['rid']),
                            'min_amount' => is_array($p) && isset($p['min_amount'])
                                ? round(floatval($p['min_amount']), 2) : 0,
                        );
                        continue;
                    }
                    $w = $this->ruleToWay($r);
                    if ($w) {
                        $ways[] = $w;
                    }
                }
            }
            // 【重点】没有配备任何启用规则的券，不出现在领券中心。
            // 以前「未配规则 = 人人可白拿」，现在必须由规则明确领取方式。
            if (empty($ways) && empty($claimRules)) {
                continue;
            }
            $row['ways']         = $ways;              // 自动发放途径（可能多条）
            $row['claim_rules']  = $claimRules;       // 累计消费达标规则（手动领取条件）
            $row['is_manual_claim'] = !empty($claimRules);
            $row['is_auto_only'] = empty($claimRules) && !empty($ways); // 只有自动规则 → 不可手动领
            $row['need_code']    = $this->needCode($row);  // 券码模式：需凭码兑换（不影响自动发放）
            $row['multi_way']    = count($ways) > 1;   // 同一张券配了多条规则
            $row['rule_texts']   = array();
            foreach ($ways as $w) {
                $row['rule_texts'][] = $w['scene_text'] . '（' . $w['guide'] . '）';
            }

            // 累计消费达标：计算当前用户累计消费与最低门槛
            $row['claim_need']    = 0;
            $row['claim_current'] = 0;
            $row['claim_ok']      = false;
            if (!empty($claimRules)) {
                $needs = array();
                foreach ($claimRules as $cr) { $needs[] = $cr['min_amount']; }
                $row['claim_need']    = min($needs);
                $row['claim_current'] = $this->getUserConsumption($userid);
                $row['claim_ok']      = ($userid > 0 && $row['claim_current'] + 0.001 >= $row['claim_need']);
            }

            // 多规则：逐条标注该途径是否已发放过，并判定是否还能再得
            if ($row['is_auto_only']) {
                // limit=0 视为不限量（-1 表示无限）
                $remainQuota = ($limit > 0) ? max(0, $limit - $row['received']) : -1;
                foreach ($ways as $k => $w) {
                    $got = $userid > 0 ? $this->wayGotCount($row['cid'], $userid, $w['scene_text']) : 0;
                    $ways[$k]['got'] = $got;
                    // 该途径还可获得：全局还有额度，且该途径没发过
                    $ways[$k]['available'] = ($remainQuota != 0) && ($got <= 0 || !empty($w['no_limit']));
                }
                $row['ways']       = $ways;
                $row['way_quota']  = $remainQuota;     // 还剩几张额度（多途径共享）
                $row['way_any_ok'] = false;
                foreach ($ways as $w) {
                    if (!empty($w['available'])) {
                        $row['way_any_ok'] = true;
                        break;
                    }
                }
            } else {
                $row['way_quota']  = ($limit > 0) ? max(0, $limit - $row['received']) : -1;
                $row['way_any_ok'] = true;
            }

            // 累计消费达标（手动领取的资格条件）——必须放在门槛计算之后
            if (!empty($row['is_manual_claim'])) {
                $conds[] = array(
                    'label' => '领取条件：累计消费满 ¥' . number_format($row['claim_need'], 2, '.', '')
                        . '（你当前累计消费 ¥' . number_format($row['claim_current'], 2, '.', '') . '）'
                        . ($row['claim_ok'] ? '' : '，还差 ¥'
                            . number_format(max(0, $row['claim_need'] - $row['claim_current']), 2, '.', '')),
                    'ok'    => $row['claim_ok'],
                );
            }

            // 获取途径（作为条件列出）
            if ($row['is_auto_only']) {
                $label = '获取途径：' . implode('；', $row['rule_texts']);
                if ($row['multi_way']) {
                    $label .= '（完成任一途径即可获得'
                        . ($limit > 0 ? '，' . count($ways) . ' 个途径共享每人 ' . $limit . ' 张额度' : '，不限领取数量') . '）';
                }
                $label .= '，不支持手动领取';
                $conds[] = array(
                    'label' => $label,
                    'ok'    => false,
                );
            } elseif (!empty($row['is_manual_claim'])) {
                $conds[] = array(
                    'label' => '获取途径：领券中心手动领取（累计消费达标后可领）',
                    'ok'    => true,
                );
            } else {
                $conds[] = array('label' => '获取途径：按上方途径自动发放', 'ok' => true);
            }

            // 是否已领取过（签到/下单/券码兑换等任何渠道获得的都算）
            $conds[] = array(
                'label' => '领取状态：' . $row['got_state_text'],
                'ok'    => $row['received'] <= 0,
            );

            // 每人限领（0 = 不限量）
            if ($limit > 0) {
                $conds[] = array(
                    'label' => '每人限领 ' . $limit . ' 张（你已领 ' . $row['received'] . ' 张）',
                    'ok'    => $row['received'] < $limit,
                );
            } else {
                $conds[] = array(
                    'label' => '每人限领：不限量（发放次数由发放规则控制，你已领 ' . $row['received'] . ' 张）',
                    'ok'    => true,
                );
            }

            // ---- 判定是否可领 ----
            if ($userid <= 0) {
                $row['can_receive'] = false;
                $row['block_reason'] = '请先登录后再领取';
            } elseif ($row['remain'] === 0) {
                $row['can_receive'] = false;
                $row['block_reason'] = '已被领完';
            } elseif ($row['is_auto_only']) {
                // 已配置自动发放规则（如签到送券）的券，不在领券中心手动领取
                $row['can_receive'] = false;
                $row['block_reason'] = '该券需通过「' . implode('、', $row['rule_texts']) . '」获得'
                    . ($row['received'] > 0 ? '（你已获得 ' . $row['received'] . ' 张）' : '');
            } elseif (!empty($row['is_manual_claim']) && !$row['claim_ok']) {
                // 累计消费未达标：按钮禁用，且服务端 receive() 会再硬拦一次
                $row['can_receive'] = false;
                $row['block_reason'] = '累计消费未达标：需满 ¥'
                    . number_format($row['claim_need'], 2, '.', '')
                    . '，当前 ¥' . number_format($row['claim_current'], 2, '.', '')
                    . '，还差 ¥' . number_format(max(0, $row['claim_need'] - $row['claim_current']), 2, '.', '');
            } elseif ($limit > 0 && $row['received'] >= $limit) {
                $row['can_receive'] = false;
                $row['block_reason'] = '每人限领 ' . $limit . ' 张，你已领取 ' . $row['received'] . ' 张';
            } elseif ($row['need_code']) {
                // 券码模式（卡密式）：不能直接白拿，必须凭券码兑换。
                // 注意：这只挡「领券中心手动领取」，自动发放（签到/下单/注册）不受影响。
                $row['can_receive'] = false;
                $row['block_reason'] = '该券需使用券码兑换';
            } else {
                $row['can_receive'] = true;
                $row['block_reason'] = '';
            }

            $row['conditions']   = $conds;
            $row['limit_text']   = $limit > 0 ? ('每人限领 ' . $limit . ' 张') : '每人不限量（由发放规则控制）';
            $row['claim_text']   = !empty($row['is_manual_claim'])
                ? ('累计消费满 ¥' . number_format($row['claim_need'], 2, '.', '') . ' 可领')
                : '';
            $row['remain_text']  = $row['remain'] < 0 ? '不限量' : ('剩余 ' . $row['remain'] . ' 张');
            $row['scope_text']   = $scopeTxt;
            $row['receive_msg']  = $row['block_reason'];

            $list[] = $row;
        }
        return $list;
    }

        // 我的优惠券
    public function getUserCoupons($userid, $status = null, $amount = 0, $tid = 0, $cid = 0)
    {
        if (!$this->tablesReady() || intval($userid) <= 0) {
            return array();
        }
        $where = "uc.userid=:userid";
        $bind  = array(':userid' => $userid);
        if ($status !== null && $status !== '') {
            $where .= " AND uc.status=:status";
            $bind[':status'] = intval($status);
        }
        $rows = $this->DB->getAll(
            "SELECT uc.*, c.name, c.type, c.value, c.min_amount, c.max_discount, c.description,
                    c.start_time AS c_start_time, c.end_time AS c_end_time, c.scope, c.scope_ids
             FROM pre_user_coupons uc LEFT JOIN pre_coupons c ON uc.cid=c.cid
             WHERE {$where} ORDER BY uc.status ASC, uc.ucid DESC",
            $bind
        );
        if (!$rows) {
            return array();
        }
        $now  = time();
        $list = array();
        foreach ($rows as $row) {
            // 自动标记过期
            if (intval($row['status']) == self::STATUS_UNUSED
                && !empty($row['expire_time']) && $row['expire_time'] != '0000-00-00 00:00:00'
                && strtotime($row['expire_time']) < $now) {
                $this->DB->exec("UPDATE pre_user_coupons SET status=:s WHERE ucid=:ucid", array(':s' => self::STATUS_EXPIRED, ':ucid' => $row['ucid']));
                $row['status'] = self::STATUS_EXPIRED;
            }
            $coupon = array(
                'cid'          => $row['cid'],
                'type'         => $row['type'],
                'value'        => $row['value'],
                'min_amount'   => $row['min_amount'],
                'max_discount' => $row['max_discount'],
                'scope'        => isset($row['scope']) ? $row['scope'] : 0,
                'scope_ids'    => isset($row['scope_ids']) ? $row['scope_ids'] : '',
            );
            $row['type_text']     = self::typeText(intval($row['type']));
            $row['discount_text'] = self::valueText($coupon);
            $row['usable']        = false;
            $row['discount']      = 0;
            $row['unusable_msg']  = '';
            if (intval($row['status']) == self::STATUS_UNUSED) {
                if ($amount > 0) {
                    if (floatval($row['min_amount']) > 0 && $amount < floatval($row['min_amount'])) {
                        $row['unusable_msg'] = '订单满¥' . number_format($row['min_amount'], 2, '.', '') . '可用';
                    } elseif (!$this->matchScope($coupon, $tid, $cid)) {
                        $row['unusable_msg'] = '该商品不在适用范围';
                    } else {
                        $d = self::calcDiscount($coupon, $amount);
                        if ($d <= 0) {
                            $row['unusable_msg'] = '当前订单不可用';
                        } else {
                            $row['usable']   = true;
                            $row['discount'] = $d;
                        }
                    }
                } else {
                    $row['usable'] = true;
                }
            } elseif (intval($row['status']) == self::STATUS_USED) {
                $row['unusable_msg'] = '已使用';
            } elseif (intval($row['status']) == self::STATUS_EXPIRED) {
                $row['unusable_msg'] = '已过期';
            } elseif (intval($row['status']) == self::STATUS_REFUND) {
                $row['unusable_msg'] = '已退回';
            }
            $list[] = $row;
        }
        return $list;
    }

        // 领取优惠券
        // 领取优惠券
    public function receive($cid, $userid, $zid, $code = '', $ignoreLimit = false, $strictCode = false)
    {
        if (!$this->tablesReady()) {
            return array('code' => -1, 'msg' => '优惠券功能未启用');
        }
        $cid    = intval($cid);
        $userid = intval($userid);
        if ($cid <= 0) {
            return array('code' => -1, 'msg' => '优惠券不存在');
        }
        if ($userid <= 0) {
            return array('code' => -1, 'msg' => '请先登录后再领取');
        }
        $coupon = $this->DB->getRow("SELECT * FROM pre_coupons WHERE cid=:cid LIMIT 1", array(':cid' => $cid));
        if (!$coupon) {
            return array('code' => -1, 'msg' => '优惠券不存在');
        }
        if (intval($coupon['active']) != 1) {
            return array('code' => -1, 'msg' => '该优惠券已下架');
        }
        if (intval($coupon['zid']) != 0 && intval($coupon['zid']) != intval($zid)) {
            return array('code' => -1, 'msg' => '该优惠券不属于当前站点');
        }
        if (!$this->inTime($coupon)) {
            return array('code' => -1, 'msg' => '该优惠券不在活动时间内');
        }
        // 【券码逻辑改造】原来这里做的是「券模板上写死一个共享券码
        if ($strictCode && $this->needCode($coupon) && trim($code) === '') {
            return array('code' => -1, 'msg' => '该优惠券需使用券码兑换');
        }
        // 领券中心手动领取：服务端硬校验「必须配了累计消费达标规则
        $codeExchange = ($this->needCode($coupon) && trim($code) !== '');
        if ($strictCode && !$codeExchange) {
            $elig = $this->checkClaimEligibility($cid, $userid);
            if (!$elig['ok']) {
                return array('code' => -1, 'msg' => $elig['msg']);
            }
        }
        // 库存
        if (intval($coupon['total']) > 0 && intval($coupon['used']) >= intval($coupon['total'])) {
            return array('code' => -1, 'msg' => '该优惠券已被领完');
        }
        // 每人限领
        $got = intval($this->DB->getColumn(
            "SELECT COUNT(*) FROM pre_user_coupons WHERE cid=:cid AND userid=:userid",
            array(':cid' => $cid, ':userid' => $userid)
        ));
        // 每人限领：0 或留空 = 不限量。
        // 发放次数交给「发放规则」控制（如连续签到 N 天才发一次），
        // 券本身不再限制数量；抽奖场景另有 ignoreLimit 开关。
        $limit = intval(isset($coupon['limit_per_user']) ? $coupon['limit_per_user'] : 0);
        if ($limit > 0 && !$ignoreLimit && $got >= $limit) {
            return array('code' => -1, 'msg' => '每人限领' . $limit . '张，你已领取' . $got . '张');
        }
        // 计算有效期
        $now        = date('Y-m-d H:i:s');
        $validDays  = intval($coupon['valid_days']);
        if ($validDays > 0) {
            $expireTime = date('Y-m-d H:i:s', strtotime('+' . $validDays . ' day'));
        } elseif (!empty($coupon['end_time']) && $coupon['end_time'] != '0000-00-00 00:00:00') {
            $expireTime = $coupon['end_time'];
        } else {
            $expireTime = date('Y-m-d H:i:s', strtotime('+30 day'));
        }
        $ok = $this->DB->exec(
            "INSERT INTO pre_user_coupons (zid, cid, userid, code, status, get_time, expire_time)
             VALUES (:zid, :cid, :userid, :code, 0, :get_time, :expire_time)",
            array(
                ':zid'         => intval($zid),
                ':cid'         => $cid,
                ':userid'      => $userid,
                // pre_user_coupons.code 是 varchar(32)，券码最长 64，超了要截断避免写入失败
                ':code'        => substr(trim($code), 0, 32),
                ':get_time'    => $now,
                ':expire_time' => $expireTime,
            )
        );
        if (!$ok) {
            return array('code' => -1, 'msg' => '领取失败，请稍后再试');
        }
        $ucid = intval($this->DB->lastInsertId());
        $this->DB->exec("UPDATE pre_coupons SET used=used+1 WHERE cid=:cid", array(':cid' => $cid));
        $this->addLog($cid, $userid, $zid, 0, '用户领取');

        // 兜底校验一：拿不到自增ID时反查刚插入的记录
        if ($ucid <= 0) {
            $ucid = intval($this->DB->getColumn(
                "SELECT ucid FROM pre_user_coupons WHERE cid=:cid AND userid=:userid AND get_time=:t ORDER BY ucid DESC LIMIT 1",
                array(':cid' => $cid, ':userid' => $userid, ':t' => $now)
            ));
        }

        // 兜底校验二：真实性复核
        $check = $this->DB->getRow(
            "SELECT ucid FROM pre_user_coupons WHERE ucid=:ucid AND cid=:cid AND userid=:userid LIMIT 1",
            array(':ucid' => $ucid, ':cid' => $cid, ':userid' => $userid)
        );
        if (!$check) {
            $ucid = intval($this->DB->getColumn(
                "SELECT ucid FROM pre_user_coupons WHERE cid=:cid AND userid=:userid AND get_time=:t ORDER BY ucid DESC LIMIT 1",
                array(':cid' => $cid, ':userid' => $userid, ':t' => $now)
            ));
        }

        return array(
            'code' => 0,
            'msg'  => '领取成功',
            'data' => array('ucid' => $ucid, 'cid' => $cid, 'expire_time' => $expireTime),
        );
    }

        // 券码兑换（卡密模式）
    public function receiveByCode($code, $userid, $zid)
    {
        $code = trim($code);
        if ($code === '') {
            return array('code' => -1, 'msg' => '请输入优惠券券码');
        }
        if (!$this->tablesReady()) {
            return array('code' => -1, 'msg' => '优惠券功能未启用');
        }
        if (!$this->codeTableReady()) {
            return array('code' => -1, 'msg' => '券码功能未启用');
        }
        $userid = intval($userid);
        if ($userid <= 0) {
            return array('code' => -1, 'msg' => '请先登录后再兑换');
        }

        // 1. 找券码（大小写不敏感：用户输入小写也能兑）
        $row = $this->DB->getRow(
            "SELECT * FROM pre_coupon_codes WHERE code=:code LIMIT 1",
            array(':code' => $code)
        );
        if (!$row) {
            // 兼容大小写：全表比对一次（券码量不大，可接受）
            $row = $this->DB->getRow(
                "SELECT * FROM pre_coupon_codes WHERE UPPER(code)=UPPER(:code) LIMIT 1",
                array(':code' => $code)
            );
        }
        if (!$row) {
            return array('code' => -1, 'msg' => '券码不存在');
        }
        if (intval($row['status']) == 1) {
            return array('code' => -1, 'msg' => '该券码已被使用');
        }
        if (intval($row['status']) == 2) {
            return array('code' => -1, 'msg' => '该券码已停用');
        }
        $kid = intval($row['kid']);
        $cid = intval($row['cid']);
        if ($cid <= 0) {
            return array('code' => -1, 'msg' => '该券码未绑定优惠券');
        }
        // 站点校验：券码属于哪个站就只能在哪个站用（0=全站通用）
        if (intval($row['zid']) != 0 && intval($row['zid']) != intval($zid)) {
            return array('code' => -1, 'msg' => '该券码不属于当前站点');
        }

        // 2. 占位：带条件更新，并发下只有一个请求能抢到
        $now = date('Y-m-d H:i:s');
        $lock = $this->DB->exec(
            "UPDATE pre_coupon_codes SET status=1, userid=:userid, used_time=:t WHERE kid=:kid AND status=0",
            array(':userid' => $userid, ':t' => $now, ':kid' => $kid)
        );
        if (!$lock) {
            return array('code' => -1, 'msg' => '该券码已被使用');
        }

        // 3. 真正发券（券码模式不要求再传码，避免二次校验）
        $res = $this->receive($cid, $userid, $zid, $row['code'], false, false);
        if ($res['code'] != 0) {
            // 发券失败：把券码还原，不能白消耗
            try {
                $this->DB->exec(
                    "UPDATE pre_coupon_codes SET status=0, userid=NULL, used_time=NULL WHERE kid=:kid",
                    array(':kid' => $kid)
                );
            } catch (\Exception $e) {
            } catch (\Throwable $e) {
            }
            return $res;
        }

        // 4. 回写：记录这张券是由哪个码兑换出来的
        $ucid = isset($res['data']['ucid']) ? intval($res['data']['ucid']) : 0;
        try {
            $this->DB->exec(
                "UPDATE pre_coupon_codes SET ucid=:ucid WHERE kid=:kid",
                array(':ucid' => $ucid, ':kid' => $kid)
            );
            $this->addLog($cid, $userid, $zid, 0, '券码兑换：' . $row['code']);
        } catch (\Exception $e) {
        } catch (\Throwable $e) {
        }

        $res['data']['kid'] = $kid;
        return $res;
    }

        // 该券是否处于「凭券码兑换」模式
    // 判定：pre_coupons.code 非空（后台把它当作券码前缀/开关来填）
    public function needCode($coupon)
    {
        if (!$coupon || !is_array($coupon)) {
            return false;
        }
        $c = isset($coupon['code']) ? trim($coupon['code']) : '';
        return $c !== '';
    }

        // 券码池（卡密式）：批量生成 / 统计 / 列表 / 停用 / 删除 / 导出
    // 表：pre_coupon_codes

        // 券码表可用性 + 自动建表（老站升级无需手工执行 SQL）
    public function codeTableReady()
    {
        static $ready = null;
        if ($ready !== null) {
            return $ready;
        }
        try {
            $this->DB->getColumn("SELECT COUNT(*) FROM pre_coupon_codes LIMIT 1");
            $ready = true;
        } catch (\Exception $e) {
            $ready = false;
        } catch (\Throwable $e) {
            $ready = false;
        }
        if (!$ready) {
            try {
                $real = $this->tbl('pre_coupon_codes');
                $this->DB->exec("CREATE TABLE IF NOT EXISTS `{$real}` (
                    `kid` int(11) unsigned NOT NULL AUTO_INCREMENT COMMENT '券码ID',
                    `zid` int(11) unsigned NOT NULL DEFAULT '1' COMMENT '所属站点 0=全站通用',
                    `cid` int(11) unsigned NOT NULL DEFAULT '0' COMMENT '绑定的优惠券ID',
                    `code` varchar(64) NOT NULL COMMENT '券码',
                    `batch` varchar(32) DEFAULT NULL COMMENT '批次号',
                    `status` tinyint(1) NOT NULL DEFAULT '0' COMMENT '0未使用 1已使用 2已停用',
                    `userid` varchar(32) DEFAULT NULL COMMENT '使用者ID',
                    `ucid` int(11) unsigned NOT NULL DEFAULT '0' COMMENT '兑换出的用户券ID',
                    `used_time` datetime DEFAULT NULL COMMENT '使用时间',
                    `add_time` datetime DEFAULT NULL COMMENT '生成时间',
                    PRIMARY KEY (`kid`),
                    UNIQUE KEY `uk_code` (`code`),
                    KEY `idx_cid_status` (`cid`,`status`),
                    KEY `idx_zid_cid` (`zid`,`cid`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='优惠券券码表（卡密式，一码一用）'");
                $this->DB->getColumn("SELECT COUNT(*) FROM pre_coupon_codes LIMIT 1");
                $ready = true;
            } catch (\Exception $e) {
                $ready = false;
            } catch (\Throwable $e) {
                $ready = false;
            }
        }
        return $ready;
    }

        // 随机生成一个券码（去掉 0/O/1/I 等易混淆字符）
    private function makeOneCode($len = 16, $prefix = '')
    {
        $pool = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $len  = intval($len);
        if ($len < 6) {
            $len = 6;
        }
        if ($len > 32) {
            $len = 32;
        }
        $s = '';
        for ($i = 0; $i < $len; $i++) {
            $s .= $pool[mt_rand(0, strlen($pool) - 1)];
        }
        $prefix = strtoupper(substr(trim($prefix), 0, 30));   // 总长控制在 64 内（表字段上限）
        return $prefix . $s;
    }

        // 批量生成券码
    public function genCodes($cid, $zid, $num = 10, $len = 16, $prefix = '', $batch = '')
    {
        $out = array('ok' => 0, 'fail' => 0, 'codes' => array(), 'batch' => '');
        if (!$this->codeTableReady()) {
            return $out;
        }
        $cid = intval($cid);
        $zid = intval($zid);
        $num = intval($num);
        if ($cid <= 0 || $num <= 0) {
            return $out;
        }
        if ($num > 5000) {
            $num = 5000;
        }
        $coupon = $this->DB->getRow("SELECT * FROM pre_coupons WHERE cid=:cid LIMIT 1", array(':cid' => $cid));
        if (!$coupon) {
            return $out;
        }
        // 前缀默认取券上配置的 code（后台把它当券码前缀用）
        if ($prefix === '' && !empty($coupon['code'])) {
            $prefix = $coupon['code'];
        }
        if ($batch === '') {
            $batch = date('YmdHis');
        }
        $out['batch'] = $batch;
        $now = date('Y-m-d H:i:s');
        $try = 0;
        while ($out['ok'] < $num && $try < $num * 5) {
            $try++;
            $code = $this->makeOneCode($len, $prefix);
            try {
                $ok = $this->DB->exec(
                    "INSERT INTO pre_coupon_codes (zid, cid, code, batch, status, add_time)
                     VALUES (:zid, :cid, :code, :batch, 0, :t)",
                    array(':zid' => $zid, ':cid' => $cid, ':code' => $code, ':batch' => $batch, ':t' => $now)
                );
            } catch (\Exception $e) {
                continue;   // 撞唯一键，换一个再试
            } catch (\Throwable $e) {
                continue;
            }
            if ($ok) {
                $out['ok']++;
                $out['codes'][] = $code;
            } else {
                $out['fail']++;
            }
        }
        return $out;
    }

        // 某张券的券码统计
    public function codeStats($cid)
    {
        $st = array('total' => 0, 'unused' => 0, 'used' => 0, 'disabled' => 0);
        if (!$this->codeTableReady()) {
            return $st;
        }
        try {
            $rows = $this->DB->getAll(
                "SELECT status, COUNT(*) AS cnt FROM pre_coupon_codes WHERE cid=:cid GROUP BY status",
                array(':cid' => intval($cid))
            );
            if ($rows) {
                foreach ($rows as $r) {
                    $n = intval($r['cnt']);
                    $st['total'] += $n;
                    if (intval($r['status']) == 0) {
                        $st['unused'] = $n;
                    } elseif (intval($r['status']) == 1) {
                        $st['used'] = $n;
                    } else {
                        $st['disabled'] = $n;
                    }
                }
            }
        } catch (\Exception $e) {
        } catch (\Throwable $e) {
        }
        return $st;
    }

        // 券码列表
    public function listCodes($cid = 0, $status = -1, $start = 0, $limit = 50, $keyword = '', $batch = '')
    {
        if (!$this->codeTableReady()) {
            return array();
        }
        $where = array('1=1');
        $bind  = array();
        if ($cid > 0) {
            $where[] = 'cid=:cid';
            $bind[':cid'] = intval($cid);
        }
        if ($status >= 0) {
            $where[] = 'status=:st';
            $bind[':st'] = intval($status);
        }
        if ($keyword !== '') {
            $where[] = 'code LIKE :kw';
            $bind[':kw'] = '%' . $keyword . '%';
        }
        if ($batch !== '') {
            $where[] = 'batch=:bt';
            $bind[':bt'] = $batch;
        }
        $sql = "SELECT * FROM pre_coupon_codes WHERE " . implode(' AND ', $where)
             . " ORDER BY kid DESC LIMIT " . intval($start) . "," . intval($limit);
        try {
            $rows = $this->DB->getAll($sql, $bind);
            return $rows ? $rows : array();
        } catch (\Exception $e) {
            return array();
        } catch (\Throwable $e) {
            return array();
        }
    }

        // 券码总数（配合 listCodes 分页）
    public function countCodes($cid = 0, $status = -1, $keyword = '', $batch = '')
    {
        if (!$this->codeTableReady()) {
            return 0;
        }
        $where = array('1=1');
        $bind  = array();
        if ($cid > 0) {
            $where[] = 'cid=:cid';
            $bind[':cid'] = intval($cid);
        }
        if ($status >= 0) {
            $where[] = 'status=:st';
            $bind[':st'] = intval($status);
        }
        if ($keyword !== '') {
            $where[] = 'code LIKE :kw';
            $bind[':kw'] = '%' . $keyword . '%';
        }
        if ($batch !== '') {
            $where[] = 'batch=:bt';
            $bind[':bt'] = $batch;
        }
        try {
            return intval($this->DB->getColumn(
                "SELECT COUNT(*) FROM pre_coupon_codes WHERE " . implode(' AND ', $where), $bind
            ));
        } catch (\Exception $e) {
            return 0;
        } catch (\Throwable $e) {
            return 0;
        }
    }

        // 修改券码状态：1=标记已使用 2=停用 0=恢复未使用
    public function setCodeStatus($kid, $status)
    {
        if (!$this->codeTableReady()) {
            return false;
        }
        $kid    = intval($kid);
        $status = intval($status);
        if ($kid <= 0 || !in_array($status, array(0, 1, 2), true)) {
            return false;
        }
        $bind = array(':kid' => $kid, ':st' => $status);
        $sql  = "UPDATE pre_coupon_codes SET status=:st";
        if ($status == 0) {
            $sql .= ", userid=NULL, used_time=NULL, ucid=0";
        } elseif ($status == 1) {
            $sql .= ", used_time=IFNULL(used_time, NOW())";
        }
        $sql .= " WHERE kid=:kid";
        try {
            return $this->DB->exec($sql, $bind) ? true : false;
        } catch (\Exception $e) {
            return false;
        } catch (\Throwable $e) {
            return false;
        }
    }

        // 删除券码
    public function deleteCode($kid)
    {
        if (!$this->codeTableReady()) {
            return false;
        }
        try {
            return $this->DB->exec(
                "DELETE FROM pre_coupon_codes WHERE kid=:kid", array(':kid' => intval($kid))
            ) ? true : false;
        } catch (\Exception $e) {
            return false;
        } catch (\Throwable $e) {
            return false;
        }
    }

        // 清空某张券的券码（$onlyUnused=true 只清未使用的）
    public function clearCodes($cid, $onlyUnused = true)
    {
        if (!$this->codeTableReady()) {
            return false;
        }
        $sql  = "DELETE FROM pre_coupon_codes WHERE cid=:cid";
        $bind = array(':cid' => intval($cid));
        if ($onlyUnused) {
            $sql .= " AND status=0";
        }
        try {
            return $this->DB->exec($sql, $bind) ? true : false;
        } catch (\Exception $e) {
            return false;
        } catch (\Throwable $e) {
            return false;
        }
    }

        // 导出券码（默认只导未使用的）
    public function exportCodes($cid, $status = 0)
    {
        if (!$this->codeTableReady()) {
            return array();
        }
        $bind = array(':cid' => intval($cid));
        $sql  = "SELECT code FROM pre_coupon_codes WHERE cid=:cid";
        if ($status >= 0) {
            $sql .= " AND status=:st";
            $bind[':st'] = intval($status);
        }
        $sql .= " ORDER BY kid ASC";
        try {
            $rows = $this->DB->getAll($sql, $bind);
            $out  = array();
            if ($rows) {
                foreach ($rows as $r) {
                    $out[] = $r['code'];
                }
            }
            return $out;
        } catch (\Exception $e) {
            return array();
        } catch (\Throwable $e) {
            return array();
        }
    }

        // 校验用户的一张券能否在当前订单使用
    public function checkUserCoupon($ucid, $userid, $amount, $tid = 0, $cid = 0)
    {
        if (!$this->tablesReady()) {
            return array('code' => -1, 'msg' => '优惠券功能未启用');
        }
        $ucid   = intval($ucid);
        $userid = intval($userid);
        $amount = round(floatval($amount), 2);
        if ($ucid <= 0) {
            return array('code' => -1, 'msg' => '请选择优惠券');
        }
        if ($userid <= 0) {
            return array('code' => -1, 'msg' => '登录后才能使用优惠券');
        }
        $row = $this->DB->getRow(
            "SELECT uc.*, c.name, c.type, c.value, c.min_amount, c.max_discount, c.active AS c_active,
                    c.start_time AS c_start_time, c.end_time AS c_end_time, c.scope, c.scope_ids
             FROM pre_user_coupons uc LEFT JOIN pre_coupons c ON uc.cid=c.cid
             WHERE uc.ucid=:ucid LIMIT 1",
            array(':ucid' => $ucid)
        );
        if (!$row) {
            return array('code' => -1, 'msg' => '优惠券不存在');
        }
        if (intval($row['userid']) != $userid) {
            return array('code' => -1, 'msg' => '该优惠券不属于当前账号');
        }
        if (intval($row['status']) == self::STATUS_USED) {
            return array('code' => -1, 'msg' => '该优惠券已被使用');
        }
        if (intval($row['status']) == self::STATUS_EXPIRED) {
            return array('code' => -1, 'msg' => '该优惠券已过期');
        }
        if (intval($row['status']) == self::STATUS_REFUND) {
            return array('code' => -1, 'msg' => '该优惠券已退回');
        }
        if (!empty($row['expire_time']) && $row['expire_time'] != '0000-00-00 00:00:00' && strtotime($row['expire_time']) < time()) {
            $this->DB->exec("UPDATE pre_user_coupons SET status=:s WHERE ucid=:ucid", array(':s' => self::STATUS_EXPIRED, ':ucid' => $ucid));
            return array('code' => -1, 'msg' => '该优惠券已过期');
        }
        if (intval($row['c_active']) != 1) {
            return array('code' => -1, 'msg' => '该优惠券已停用');
        }
        $coupon = array(
            'type'         => $row['type'],
            'value'        => $row['value'],
            'min_amount'   => $row['min_amount'],
            'max_discount' => $row['max_discount'],
            'scope'        => isset($row['scope']) ? $row['scope'] : 0,
            'scope_ids'    => isset($row['scope_ids']) ? $row['scope_ids'] : '',
        );
        // 未传入订单金额时只做券本身的有效性校验（用于下单前预览）
        if ($amount <= 0) {
            return array(
                'code' => 0,
                'msg'  => '可用',
                'data' => array(
                    'ucid'      => $ucid,
                    'cid'       => intval($row['cid']),
                    'name'      => $row['name'],
                    'type'      => intval($row['type']),
                    'value'     => floatval($row['value']),
                    'min_amount'=> floatval($row['min_amount']),
                    'discount'  => 0,
                    'pay_money' => 0,
                ),
            );
        }
        if (floatval($row['min_amount']) > 0 && $amount < floatval($row['min_amount'])) {
            return array('code' => -1, 'msg' => '订单需满¥' . number_format($row['min_amount'], 2, '.', '') . '才能使用该券');
        }
        if (!$this->matchScope($coupon, $tid, $cid)) {
            return array('code' => -1, 'msg' => '该商品不在优惠券适用范围内');
        }
        $discount = self::calcDiscount($coupon, $amount);
        if ($discount <= 0) {
            return array('code' => -1, 'msg' => '当前订单不满足该优惠券使用条件');
        }
        return array(
            'code' => 0,
            'msg'  => '可用',
            'data' => array(
                'ucid'      => $ucid,
                'cid'       => intval($row['cid']),
                'name'      => $row['name'],
                'type'      => intval($row['type']),
                'value'     => floatval($row['value']),
                'min_amount'=> floatval($row['min_amount']),
                'discount'  => $discount,
                'pay_money' => round($amount - $discount, 2),
            ),
        );
    }

        // 核销优惠券（订单支付成功后调用）
    public function useCoupon($ucid, $tradeNo = '', $orderid = 0)
    {
        if (!$this->tablesReady()) {
            return false;
        }
        $ucid = intval($ucid);
        if ($ucid <= 0) {
            return false;
        }
        $row = $this->DB->getRow("SELECT * FROM pre_user_coupons WHERE ucid=:ucid LIMIT 1", array(':ucid' => $ucid));
        if (!$row || intval($row['status']) != self::STATUS_UNUSED) {
            return false;
        }
        // 并发修复：仅当状态仍为 UNUSED 时才能核销，防止并发下同一张券被多单重复使用
        // exec() 带参数返回布尔值，必须用 execRows() 取受影响行数，否则 ===1 恒为 false
        $ok = $this->DB->execRows(
            "UPDATE pre_user_coupons SET status=:status, use_time=:use_time, trade_no=:trade_no, orderid=:orderid WHERE ucid=:ucid AND status=:expect",
            array(
                ':status'   => self::STATUS_USED,
                ':use_time' => date('Y-m-d H:i:s'),
                ':trade_no' => $tradeNo,
                ':orderid'  => intval($orderid),
                ':ucid'     => $ucid,
                ':expect'   => self::STATUS_UNUSED,
            )
        );
        if ($ok === 1) {
            $this->addLog($row['cid'], $row['userid'], $row['zid'], 1, '订单使用：' . $tradeNo);
            return true;
        }
        return false;
    }

        // 退回优惠券（订单退款/取消时调用）
    public function refundCoupon($ucid, $reason = '订单退款')
    {
        if (!$this->tablesReady()) {
            return false;
        }
        $ucid = intval($ucid);
        if ($ucid <= 0) {
            return false;
        }
        $row = $this->DB->getRow("SELECT * FROM pre_user_coupons WHERE ucid=:ucid LIMIT 1", array(':ucid' => $ucid));
        if (!$row || intval($row['status']) != self::STATUS_USED) {
            return false;
        }
        // 带 status=USED 条件 + execRows，保证并发/重复退款幂等
        $ok = $this->DB->execRows(
            "UPDATE pre_user_coupons SET status=:status, orderid=0, trade_no=NULL WHERE ucid=:ucid AND status=:expect",
            array(':status' => self::STATUS_REFUND, ':ucid' => $ucid, ':expect' => self::STATUS_USED)
        );
        if ($ok === 1) {
            $this->addLog($row['cid'], $row['userid'], $row['zid'], 3, $reason);
        }
        return $ok === 1;
    }

        // 场景触发自动发券
    
    public $lastTriggerReport = array();

        // 场景触发自动发券
    public function trigger($scene, $userid, $zid, $context = array())
    {
        $this->lastTriggerReport = array();
        if (!$this->tablesReady()) {
            return 0;
        }
        $userid = intval($userid);
        if ($userid <= 0) {
            return 0;
        }
        try {
            $rules = $this->DB->getAll(
                "SELECT * FROM pre_coupon_rules WHERE active=1 AND scene=:scene AND (zid=0 OR zid=:zid) ORDER BY rid ASC",
                array(':scene' => intval($scene), ':zid' => intval($zid))
            );
        } catch (\Exception $e) {
            return 0;
        } catch (\Throwable $e) {
            return 0;
        }
        if (!$rules) {
            return 0;
        }
        return $this->grantByRules($rules, $userid, $zid, $context);
    }

    private function grantByRules($rules, $userid, $zid, $context)
    {
        $userid = intval($userid);
        $num    = 0;
        $given  = array();   // cid => true，本轮已成功发放
        $report = array();

        // ---- 1. 逐条判定，收集命中的规则（不满足的只影响自己） ----
        $matched = array();
        foreach ($rules as $rule) {
            // 「累计消费达标」是领券中心手动领取条件，绝不参与自动发放
            if (intval($rule['scene']) == self::SCENE_TOTAL_SPEND) {
                $report[] = array(
                    'rid' => intval($rule['rid']), 'cid' => intval($rule['cid']),
                    'way' => $this->wayKey($rule), 'match' => false, 'note' => '',
                    'result' => '手动领取规则，不参与自动发放',
                );
                continue;
            }
            $ok  = $this->matchRule($rule, $context);
            $item = array(
                'rid'    => intval($rule['rid']),
                'cid'    => intval($rule['cid']),
                'way'    => $this->wayKey($rule),
                'match'  => $ok,
                'note'   => $this->ruleMatchNote($rule, $context),
                'result' => '',
            );
            if (!$ok) {
                $item['result'] = '条件不满足：跳过本条规则（继续判定其它规则）';
            } else {
                $matched[] = $rule;
            }
            $report[] = $item;
        }
        if (!$matched) {
            $this->lastTriggerReport = $report;
            return 0;
        }

        // ---- 2. 门槛高的排前面：同一张券先判最高档位 ----
        usort($matched, function ($a, $b) {
            $ta = $this->ruleThreshold($a);
            $tb = $this->ruleThreshold($b);
            if ($ta == $tb) {
                return intval($a['rid']) - intval($b['rid']);
            }
            return ($ta > $tb) ? -1 : 1;
        });

        // ---- 3. 逐条发放 ----
        $idxOf = array();   // rid => report 下标
        foreach ($report as $k => $r) {
            $idxOf[$r['rid']] = $k;
        }
        foreach ($matched as $rule) {
            $rid = intval($rule['rid']);
            $cid = intval($rule['cid']);
            $way = $this->wayKey($rule);
            $idx = isset($idxOf[$rid]) ? $idxOf[$rid] : null;

            // 同一张券在同一次触发里只发一张（不同券互不影响）
            if (isset($given[$cid])) {
                if ($idx !== null) {
                    $report[$idx]['result'] = '同一次触发中该券已通过其它档位发放，本档位跳过';
                }
                continue;
            }
            // 签到：按档位去重，避免连续天数达标后天天重复发
            if (intval($rule['scene']) == self::SCENE_SIGNIN
                && $this->wayGotCount($cid, $userid, $way) > 0) {
                if ($idx !== null) {
                    $report[$idx]['result'] = '该签到档位此前已发过，跳过';
                }
                continue;
            }
            $ignoreLimit = (intval($rule['scene']) == self::SCENE_LOTTERY);
            $res = $this->receive($cid, $userid, $zid, '', $ignoreLimit);
            if ($res['code'] == 0) {
                $given[$cid] = true;
                $num++;
                $this->addLog($cid, $userid, $zid, 0, self::LOG_PREFIX_AUTO . $way,
                    isset($context['trade_no']) ? $context['trade_no'] : '');
                if ($idx !== null) {
                    $report[$idx]['result'] = '发放成功';
                }
            } else {
                // 失败不占位：同券其它档位仍有机会
                if ($idx !== null) {
                    $report[$idx]['result'] = '发放失败：'
                        . (isset($res['msg']) ? $res['msg'] : '未知原因') . '（该券其它档位仍会继续判定）';
                }
            }
        }
        $this->lastTriggerReport = $report;
        return $num;
    }

        // 规则门槛值：下单/充值取 min_amount，签到取 continue_days，推广取 invite_num
    // 用于多条同场景规则并存时按「档位高低」排序。
    private function ruleThreshold($rule)
    {
        $params = array();
        if (!empty($rule['params'])) {
            $p = json_decode($rule['params'], true);
            if (is_array($p)) {
                $params = $p;
            }
        }
        $scene = intval(isset($rule['scene']) ? $rule['scene'] : 0);
        if ($scene == self::SCENE_SIGNIN) {
            return floatval(isset($params['continue_days']) ? $params['continue_days'] : 0);
        }
        if ($scene == self::SCENE_PROMOTE) {
            return floatval(isset($params['invite_num']) ? $params['invite_num'] : 0);
        }
        return floatval(isset($params['min_amount']) ? $params['min_amount'] : 0);
    }

        // 规则判定说明（人读），写进 lastTriggerReport / 日志
    private function ruleMatchNote($rule, $context)
    {
        $params = array();
        if (!empty($rule['params'])) {
            $p = json_decode($rule['params'], true);
            if (is_array($p)) {
                $params = $p;
            }
        }
        $note = '';
        $scene = intval(isset($rule['scene']) ? $rule['scene'] : 0);
        if ($scene == self::SCENE_SIGNIN && isset($params['continue_days'])) {
            $note .= '签到需' . intval($params['continue_days']) . '天/实到'
                . intval(isset($context['continue_days']) ? $context['continue_days'] : 0) . '天; ';
        }
        if (in_array($scene, array(self::SCENE_ORDER, self::SCENE_RECHARGE), true)
            && isset($params['min_amount'])) {
            $note .= '需满' . floatval($params['min_amount']) . '元/实际'
                . floatval(isset($context['amount']) ? $context['amount'] : 0) . '元; ';
        }
        if (isset($params['tid']) && intval($params['tid']) > 0) {
            $note .= '指定商品' . intval($params['tid']) . '/本单商品'
                . intval(isset($context['tid']) ? $context['tid'] : 0) . '; ';
        }
        return $note;
    }

        // 干跑诊断：不真正发券，只报告「为什么发 / 为什么没发」
    public function dryRunTrigger($scene, $userid, $zid, $context = array())
    {
        $out = array(
            'tables_ready' => false,
            'scene'        => intval($scene),
            'scene_text'   => self::sceneText($scene),
            'userid_raw'   => $userid,
            'userid_int'   => intval($userid),
            'zid'          => intval($zid),
            'context'      => $context,
            'rules'        => array(),
            'reason'       => '',
        );
        if (!$this->tablesReady()) {
            $out['reason'] = '优惠券表不可用（未升级或表缺失）';
            return $out;
        }
        $out['tables_ready'] = true;
        if (intval($userid) <= 0) {
            $out['reason'] = 'userid 不是数字（游客下单时 userid 是32位cookie串），无法发券';
            return $out;
        }
        try {
            $rules = $this->DB->getAll(
                "SELECT * FROM pre_coupon_rules WHERE active=1 AND scene=:scene AND (zid=0 OR zid=:zid)",
                array(':scene' => intval($scene), ':zid' => intval($zid))
            );
        } catch (\Exception $e) {
            $out['reason'] = '查询规则失败：' . $e->getMessage();
            return $out;
        } catch (\Throwable $e) {
            $out['reason'] = '查询规则失败：' . $e->getMessage();
            return $out;
        }
        if (!$rules) {
            $out['reason'] = '没有找到启用中的规则（scene=' . intval($scene) . '）';
            return $out;
        }
        foreach ($rules as $rule) {
            $item = array(
                'rid'         => intval($rule['rid']),
                'cid'         => intval($rule['cid']),
                'rule_zid'    => intval(isset($rule['zid']) ? $rule['zid'] : 0),
                'params_raw'  => isset($rule['params']) ? $rule['params'] : '',
                'params'      => array(),
                'match'       => false,
                'match_note'  => '',
                'receive'     => null,
            );
            $params = json_decode(isset($rule['params']) ? $rule['params'] : '', true);
            if (is_array($params)) {
                $item['params'] = $params;
            } else {
                $item['match_note'] .= 'params 解析失败; ';
            }
            // 逐条展开 matchRule 的判断依据
            if (intval($rule['scene']) == self::SCENE_SIGNIN && isset($params['continue_days'])) {
                $need = intval($params['continue_days']);
                $has  = isset($context['continue_days']) ? intval($context['continue_days']) : 0;
                $item['match_note'] .= "签到需{$need}天/实到{$has}天; ";
            }
            if (intval($rule['scene']) == self::SCENE_ORDER && isset($params['min_amount'])) {
                $need = floatval($params['min_amount']);
                $has  = isset($context['amount']) ? floatval($context['amount']) : 0;
                $item['match_note'] .= "下单需满{$need}元/实付{$has}元; ";
            }
            if (intval($rule['scene']) == self::SCENE_RECHARGE && isset($params['min_amount'])) {
                $need = floatval($params['min_amount']);
                $has  = isset($context['amount']) ? floatval($context['amount']) : 0;
                $item['match_note'] .= "充值需满{$need}元/实充{$has}元; ";
            }
            // 「累计消费达标」是手动领取条件，不参与自动发放
            if (intval($rule['scene']) == self::SCENE_TOTAL_SPEND) {
                $item['match'] = false;
                $item['match_note'] .= '手动领取规则，不参与自动发放; ';
            } else {
                $item['match'] = $this->matchRule($rule, $context);
            }

            // 即使不匹配也把券本身的可用性查一遍，便于定位
            $coupon = $this->DB->getRow("SELECT * FROM pre_coupons WHERE cid=:cid LIMIT 1", array(':cid' => intval($rule['cid'])));
            if (!$coupon) {
                $item['receive'] = '券不存在';
            } else {
                $chk = array();
                $chk['name']   = $coupon['name'];
                $chk['active'] = intval($coupon['active']);
                $chk['zid']    = intval($coupon['zid']);
                $chk['inTime'] = $this->inTime($coupon);
                $chk['code']   = isset($coupon['code']) ? $coupon['code'] : '';
                $chk['total']  = intval($coupon['total']);
                $chk['used']   = intval($coupon['used']);
                $chk['limit']  = intval($coupon['limit_per_user']);
                $chk['got']    = intval($this->DB->getColumn(
                    "SELECT COUNT(*) FROM pre_user_coupons WHERE cid=:cid AND userid=:userid",
                    array(':cid' => intval($rule['cid']), ':userid' => intval($userid))
                ));
                $item['receive'] = $chk;
            }
            $out['rules'][] = $item;
        }
        if (empty($out['reason'])) {
            $out['reason'] = '见 rules 逐条结果（match=true 且券各项正常才会发放）';
        }
        return $out;
    }

        // 多规则发放（一次性按多个场景触发，内部自动去重）
    public function triggerMulti($scenes, $userid, $zid, $context = array())
    {
        $this->lastTriggerReport = array();
        if (!$this->tablesReady()) {
            return 0;
        }
        $userid = intval($userid);
        if ($userid <= 0 || empty($scenes) || !is_array($scenes)) {
            return 0;
        }
        // 一次取出所有命中场景的规则，再统一去重发放
        $ph = array();
        $bind = array(':zid' => intval($zid));
        foreach ($scenes as $k => $sc) {
            $key = ':sc' . $k;
            $ph[] = $key;
            $bind[$key] = intval($sc);
        }
        try {
            $rules = $this->DB->getAll(
                "SELECT * FROM pre_coupon_rules WHERE active=1 AND scene IN (" . implode(',', $ph) . ") AND (zid=0 OR zid=:zid) ORDER BY rid ASC",
                $bind
            );
        } catch (\Exception $e) {
            return 0;
        } catch (\Throwable $e) {
            return 0;
        }
        if (!$rules) {
            return 0;
        }
        return $this->grantByRules($rules, $userid, $zid, $context);
    }

        // 统计某张券在某个途径下已自动发放给该用户的次数
    // 用于多规则场景：区分「哪条途径已经拿到过」
    public function wayGotCount($cid, $userid, $wayKey)
    {
        if (!$this->tablesReady()) {
            return 0;
        }
        $wayKey = str_replace(array('%', '_'), array('', ''), $wayKey);
        try {
            $n = $this->DB->getColumn(
                "SELECT COUNT(*) FROM pre_coupon_logs WHERE cid=:cid AND userid=:userid AND type=0 AND reason LIKE :r",
                array(':cid' => intval($cid), ':userid' => intval($userid), ':r' => '%' . $wayKey . '%')
            );
            return intval($n);
        } catch (\Exception $e) {
            return 0;
        } catch (\Throwable $e) {
            return 0;
        }
    }

        // 规则附加条件判断
    private function matchRule($rule, $context)
    {
        $params = array();
        if (!empty($rule['params'])) {
            $params = json_decode($rule['params'], true);
            if (!is_array($params)) {
                $params = array();
            }
        }
        // 签到：要求连续签到天数
        if (intval($rule['scene']) == self::SCENE_SIGNIN && isset($params['continue_days'])) {
            $need = intval($params['continue_days']);
            $has  = isset($context['continue_days']) ? intval($context['continue_days']) : 0;
            if ($need > 0 && $has < $need) {
                return false;
            }
        }
        // 下单完成 / 首次充值：要求最低金额
        if (in_array(intval($rule['scene']), array(self::SCENE_ORDER, self::SCENE_RECHARGE), true) && isset($params['min_amount'])) {
            $need = floatval($params['min_amount']);
            $has  = isset($context['amount']) ? floatval($context['amount']) : 0;
            if ($need > 0 && $has < $need) {
                return false;
            }
        }
        // 推广链接：要求成功邀请人数
        if (intval($rule['scene']) == self::SCENE_PROMOTE && isset($params['invite_num'])) {
            $need = intval($params['invite_num']);
            $has  = isset($context['invite_num']) ? intval($context['invite_num']) : 0;
            if ($need > 0 && $has < $need) {
                return false;
            }
        }
        // 指定商品/分类
        if (isset($params['tid']) && intval($params['tid']) > 0) {
            $tid = isset($context['tid']) ? intval($context['tid']) : 0;
            if ($tid != intval($params['tid'])) {
                return false;
            }
        }
        return true;
    }

        // 场景名称
    public static function sceneText($scene)
    {
        $map = array(
            self::SCENE_SIGNIN   => '每日签到',
            self::SCENE_PROMOTE  => '推广链接',
            self::SCENE_LOTTERY  => '抽奖商品',
            self::SCENE_REGISTER => '用户注册',
            self::SCENE_ORDER    => '下单完成',
            self::SCENE_RECHARGE => '首次充值',
            self::SCENE_TOTAL_SPEND => '累计消费达标',
        );
        return isset($map[$scene]) ? $map[$scene] : '未知场景';
    }

        // 写优惠券日志
        // 写发放/使用流转日志
    public function addLog($cid, $userid, $zid, $type, $reason = '', $trade_no = '')
    {
        // 字段可能还没升级出来，先探测一次，避免整段报错
        static $hasTradeNo = null;
        if ($hasTradeNo === null) {
            $hasTradeNo = false;
            try {
                $cols = $this->DB->getAll("SHOW COLUMNS FROM pre_coupon_logs");
                if ($cols) {
                    foreach ($cols as $c) {
                        $fn = isset($c['Field']) ? $c['Field'] : '';
                        if ($fn === 'trade_no') {
                            $hasTradeNo = true;
                            break;
                        }
                    }
                }
            } catch (\Exception $e) {
                $hasTradeNo = false;
            } catch (\Throwable $e) {
                $hasTradeNo = false;
            }
        }
        try {
            if ($hasTradeNo) {
                $this->DB->exec(
                    "INSERT INTO pre_coupon_logs (zid, cid, userid, type, reason, trade_no, add_time) VALUES (:zid, :cid, :userid, :type, :reason, :trade_no, NOW())",
                    array(
                        ':zid'      => intval($zid),
                        ':cid'      => intval($cid),
                        ':userid'   => $userid,
                        ':type'     => intval($type),
                        ':reason'   => $reason,
                        ':trade_no' => trim($trade_no),
                    )
                );
            } else {
                $this->DB->exec(
                    "INSERT INTO pre_coupon_logs (zid, cid, userid, type, reason, add_time) VALUES (:zid, :cid, :userid, :type, :reason, NOW())",
                    array(
                        ':zid'    => intval($zid),
                        ':cid'    => intval($cid),
                        ':userid' => $userid,
                        ':type'   => intval($type),
                        ':reason' => $reason,
                    )
                );
            }
        } catch (\Exception $e) {
            return false;
        } catch (\Throwable $e) {
            return false;
        }
        return true;
    }

        // 查某笔订单自动发放了哪些券（订单详情展示用）
    public function getAutoSentByOrder($tradeNo)
    {
        $tradeNo = trim($tradeNo);
        if ($tradeNo === '' || !$this->tablesReady()) {
            return array();
        }
        $out = array();
        try {
            // 字段可能未升级，先探测
            $hasTradeNo = false;
            $cols = $this->DB->getAll("SHOW COLUMNS FROM pre_coupon_logs");
            if ($cols) {
                foreach ($cols as $c) {
                    if (isset($c['Field']) && $c['Field'] === 'trade_no') {
                        $hasTradeNo = true;
                        break;
                    }
                }
            }
            if (!$hasTradeNo) {
                return array();
            }
            $rows = $this->DB->getAll(
                "SELECT l.cid, l.reason, l.add_time, c.name, c.type AS ctype, c.value, c.min_amount
                 FROM pre_coupon_logs l LEFT JOIN pre_coupons c ON l.cid=c.cid
                 WHERE l.trade_no=:t AND l.type=0 ORDER BY l.id ASC",
                array(':t' => $tradeNo)
            );
            if ($rows) {
                foreach ($rows as $r) {
                    // 只保留自动发放产生的记录（手动领取/兑换的 reason 不带该前缀）
                    if (strpos($r['reason'], self::LOG_PREFIX_AUTO) !== 0) {
                        continue;
                    }
                    $out[] = array(
                        'cid'       => intval($r['cid']),
                        'name'      => isset($r['name']) ? $r['name'] : '',
                        'reason'    => $r['reason'],
                        'rule_text' => str_replace(self::LOG_PREFIX_AUTO, '', $r['reason']),
                        'add_time'  => $r['add_time'],
                    );
                }
            }
        } catch (\Exception $e) {
            return array();
        } catch (\Throwable $e) {
            return array();
        }
        return $out;
    }
}
