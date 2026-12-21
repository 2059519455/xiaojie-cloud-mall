<?php
include('../includes/common.php');
$title = '数据库结构升级';
include './head.php';
if ($islogin == 1) {
} else {
    exit("<script language='javascript'>window.location.href='./login.php';</script>");
}

$log      = array();
$do       = isset($_GET['do']) ? trim($_GET['do']) : '';
$charset  = isset($_GET['charset']) && $_GET['charset'] == '1';

// 全量表名单缓存
$GLOBALS['__all_tables'] = null;
function allTables() {
    global $DB;
    if ($GLOBALS['__all_tables'] !== null) {
        return $GLOBALS['__all_tables'];
    }
    $list = array();
    try {
        $rs = $DB->query("SHOW TABLES");
        if ($rs) {
            while ($r = $rs->fetch()) {
                $v = array_values($r);
                $list[] = $v[0];
            }
        }
    } catch (Exception $e) {
        $list = array();
    } catch (Throwable $e) {
        $list = array();
    }
    $GLOBALS['__all_tables'] = $list;
    return $list;
}

// 规范名(pre_pay) → 真实表名(shua_pay)
function realTable($name) {
    $qz = defined('DBQZ') ? DBQZ : 'shua';
    return str_replace('pre_', $qz . '_', $name);
}

function hasTable($name) {
    return in_array(realTable($name), allTables());
}

function hasColumn($table, $column) {
    global $DB;
    $real = realTable($table);
    if (!in_array($real, allTables())) {
        return false;
    }
    try {
        $row = $DB->getRow("SHOW COLUMNS FROM `{$real}` LIKE :c", [':c' => $column]);
        return $row ? true : false;
    } catch (Exception $e) {
        return false;
    } catch (Throwable $e) {
        return false;
    }
}

function hasIndex($table, $index) {
    global $DB;
    try {
        $rows = $DB->getAll("SHOW INDEX FROM `" . realTable($table) . "`");
        if (!$rows) return false;
        foreach ($rows as $r) {
            if ($r['Key_name'] == $index) return true;
        }
    } catch (Exception $e) {
        return true; // 查不到就当作已有，避免重复建索引报错
    }
    return false;
}

function run($sql, $desc) {
    global $DB, $log;
    try {
        $ok = $DB->exec($sql);
        $log[] = array($ok !== false ? 'ok' : 'fail', $desc, $ok === false ? $DB->error() : '');
    } catch (Exception $e) {
        $log[] = array('fail', $desc, $e->getMessage());
    }
}

function addColumnIfMissing($table, $column, $defSql, $desc) {
    if (!hasTable($table)) {
        $GLOBALS['log'][] = array('skip', $desc, '表 ' . $table . ' 不存在，跳过');
        return;
    }
    if (hasColumn($table, $column)) {
        $GLOBALS['log'][] = array('skip', $desc, '字段已存在');
        return;
    }
    run("ALTER TABLE `" . realTable($table) . "` ADD COLUMN {$defSql}", $desc);
}

function addIndexIfMissing($table, $index, $cols, $desc) {
    if (!hasTable($table)) return;
    if (hasIndex($table, $index)) {
        $GLOBALS['log'][] = array('skip', $desc, '索引已存在');
        return;
    }
    run("ALTER TABLE `" . realTable($table) . "` ADD INDEX `{$index}` ({$cols})", $desc);
}

if ($do == 'run') {
    // 1. 关键字字段改名
    if (hasTable('pre_qiandao')) {
        if (hasColumn('pre_qiandao', 'continue') && !hasColumn('pre_qiandao', 'continue_days')) {
            run("ALTER TABLE `pre_qiandao` CHANGE COLUMN `continue` `continue_days` int(11) unsigned NOT NULL DEFAULT '1' COMMENT '连续签到天数'",
                'qiandao: continue → continue_days（规避MySQL保留字）');
        } elseif (hasColumn('pre_qiandao', 'continue_days')) {
            $log[] = array('skip', 'qiandao: continue → continue_days', '已改过');
        }
    }

    // 2. 金额字段类型修正
    if (hasTable('pre_pay') && hasColumn('pre_pay', 'money')) {
        $col = $DB->getRow("SHOW COLUMNS FROM `" . realTable('pre_pay') . "` LIKE 'money'");
        if ($col && strpos(strtolower($col['Type']), 'varchar') !== false) {
            run("ALTER TABLE `pre_pay` MODIFY COLUMN `money` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '应付金额'",
                'pay: money varchar → decimal(10,2)');
        }
    }
    if (hasTable('pre_cart') && hasColumn('pre_cart', 'money')) {
        $col = $DB->getRow("SHOW COLUMNS FROM `" . realTable('pre_cart') . "` LIKE 'money'");
        if ($col && strpos(strtolower($col['Type']), 'varchar') !== false) {
            run("ALTER TABLE `pre_cart` MODIFY COLUMN `money` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '购物车金额'",
                'cart: money varchar → decimal(10,2)');
        }
    }

    // 3. 支付表新增字段
    addColumnIfMissing('pre_pay', 'origin_money', "`origin_money` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '优惠前原始金额' AFTER `money`", 'pay: 新增 origin_money');
    addColumnIfMissing('pre_pay', 'coupon_id',    "`coupon_id` int(11) unsigned NOT NULL DEFAULT '0' COMMENT '使用的优惠券ID' AFTER `origin_money`", 'pay: 新增 coupon_id');
    addColumnIfMissing('pre_pay', 'coupon_money', "`coupon_money` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '优惠券抵扣金额' AFTER `coupon_id`", 'pay: 新增 coupon_money');
    addColumnIfMissing('pre_pay', 'seckill_id',   "`seckill_id` int(11) unsigned NOT NULL DEFAULT '0' COMMENT '秒杀活动ID' AFTER `coupon_money`", 'pay: 新增 seckill_id');
    addColumnIfMissing('pre_pay', 'update_time',  "`update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间'", 'pay: 新增 update_time');

    // 4. 优惠券表新增字段
    addColumnIfMissing('pre_coupons', 'code',           "`code` varchar(32) DEFAULT NULL COMMENT '兑换券码' AFTER `valid_days`", 'coupons: 新增 code');
    addColumnIfMissing('pre_coupons', 'limit_per_user', "`limit_per_user` int(11) NOT NULL DEFAULT '0' COMMENT '每人限领数量' AFTER `code`", 'coupons: 新增 limit_per_user');
    addColumnIfMissing('pre_coupons', 'scope',          "`scope` tinyint(1) NOT NULL DEFAULT '0' COMMENT '适用范围 0全部 1分类 2商品' AFTER `limit_per_user`", 'coupons: 新增 scope');
    addColumnIfMissing('pre_coupons', 'scope_ids',      "`scope_ids` varchar(255) DEFAULT NULL COMMENT '适用范围ID集合' AFTER `scope`", 'coupons: 新增 scope_ids');
    addColumnIfMissing('pre_coupons', 'update_time',    "`update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间'", 'coupons: 新增 update_time');
    addColumnIfMissing('pre_user_coupons', 'code',        "`code` varchar(32) DEFAULT NULL COMMENT '领取券码' AFTER `userid`", 'user_coupons: 新增 code');
    addColumnIfMissing('pre_user_coupons', 'trade_no',    "`trade_no` varchar(64) DEFAULT NULL COMMENT '使用的支付订单号' AFTER `orderid`", 'user_coupons: 新增 trade_no');
    addColumnIfMissing('pre_user_coupons', 'update_time', "`update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间'", 'user_coupons: 新增 update_time');
    addColumnIfMissing('pre_coupon_rules', 'update_time', "`update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间'", 'coupon_rules: 新增 update_time');

    // 5. 地区加价表补建与迁移
    $legacyRules = false;
    try {
        $legacyRules = hasTable('pre_region_price_rules');
    } catch (Exception $e) {
        $legacyRules = false;
    }
    // 历史版本把表名写成了字面量 pre_region_price_rules（未跟随系统前缀）
    try {
        $dbqz      = defined('DBQZ') ? DBQZ : 'shua';
        $tables    = allTables();
        $legacyNm  = 'pre_region_price_rules';
        $legacyLog = 'pre_region_price_logs';
        $realNm    = $dbqz . '_region_price_rules';
        $realLog   = $dbqz . '_region_price_logs';
        $hasLegacy = in_array($legacyNm, $tables);
        $hasReal   = in_array($realNm, $tables);

        if ($hasLegacy && !$hasReal) {
            // 只有错名字的表 → 直接改名为正确表名，数据完整保留
            run("RENAME TABLE `{$legacyNm}` TO `{$realNm}`", '地区加价规则表：修正表前缀');
            if (in_array($legacyLog, $tables)) {
                run("RENAME TABLE `{$legacyLog}` TO `{$realLog}`", '地区加价日志表：修正表前缀');
            }
            $GLOBALS['__all_tables'] = null; // 刷新表名单缓存
        } elseif ($hasLegacy && $hasReal) {
            // 两张都在：把错名表里的历史数据并入正式表（按 region_name 去重）
            try {
                $rows = $DB->getAll("SELECT * FROM `{$legacyNm}`");
                $n = 0;
                $skip = 0;
                if ($rows) {
                    foreach ($rows as $r) {
                        $exists = $DB->getColumn(
                            "SELECT COUNT(*) FROM `{$realNm}` WHERE region_name=:nm",
                            [':nm' => $r['region_name']]
                        );
                        if (intval($exists) > 0) { $skip++; continue; }
                        unset($r['id']);
                        $DB->insert('region_price_rules', $r);
                        $n++;
                    }
                }
                $log[] = array('ok', '地区加价规则表：合并历史数据', "新增 {$n} 条，重名跳过 {$skip} 条");
            } catch (Exception $e) {
                $log[] = array('fail', '地区加价规则表：合并历史数据', $e->getMessage());
            } catch (Throwable $e) {
                $log[] = array('fail', '地区加价规则表：合并历史数据', $e->getMessage());
            }
        } elseif (!$hasLegacy && !$hasReal) {
            $log[] = array('skip', '地区加价规则表', '两张表都不存在，稍后自动创建');
        } else {
            $log[] = array('skip', '地区加价规则表', '表名已正确，无需迁移');
        }
    } catch (Exception $e) {
        $log[] = array('fail', '地区加价表前缀检查', $e->getMessage());
    }

    if (!hasTable('pre_region_price_rules')) {
        run("CREATE TABLE IF NOT EXISTS `pre_region_price_rules` (
                `id` int(11) NOT NULL AUTO_INCREMENT COMMENT '主键ID',
                `region_name` varchar(100) NOT NULL COMMENT '地区名称',
                `region_keywords` text NOT NULL COMMENT '地区关键词，逗号分隔',
                `add_price_type` tinyint(1) NOT NULL DEFAULT '1' COMMENT '1固定金额 2百分比',
                `add_price_value` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '加价数值',
                `min_price` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '最低价格限制',
                `max_price` decimal(10,2) NOT NULL DEFAULT '999999.99' COMMENT '最高价格限制',
                `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '1启用 0禁用',
                `sort_order` int(11) NOT NULL DEFAULT '0' COMMENT '排序',
                `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
                `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
                PRIMARY KEY (`id`),
                KEY `idx_status_sort` (`status`,`sort_order`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='地区加价规则表'", '地区加价规则表：创建');
    }
    if (!hasTable('pre_region_price_logs')) {
        run("CREATE TABLE IF NOT EXISTS `pre_region_price_logs` (
                `id` int(11) NOT NULL AUTO_INCREMENT COMMENT '主键ID',
                `order_id` varchar(50) NOT NULL COMMENT '订单号',
                `tid` int(11) NOT NULL COMMENT '商品ID',
                `tool_name` varchar(255) NOT NULL COMMENT '商品名称',
                `original_price` decimal(10,2) NOT NULL COMMENT '原价',
                `final_price` decimal(10,2) NOT NULL COMMENT '最终价格',
                `add_price_amount` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '加价金额',
                `region_id` int(11) DEFAULT NULL COMMENT '匹配的规则ID',
                `region_name` varchar(100) DEFAULT NULL COMMENT '地区名称',
                `add_price_type` tinyint(1) DEFAULT NULL COMMENT '加价类型',
                `add_price_value` decimal(10,2) DEFAULT NULL COMMENT '加价数值',
                `address` text COMMENT '收货地址',
                `user_ip` varchar(50) DEFAULT NULL COMMENT '用户IP',
                `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
                PRIMARY KEY (`id`),
                KEY `idx_order_id` (`order_id`),
                KEY `idx_create_time` (`create_time`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='地区加价计算日志表'", '地区加价日志表：创建');
    }

    // 6. 索引补齐
    addIndexIfMissing('pre_orders', 'idx_tradeno', '`tradeno`', 'orders: 订单号索引');
    addIndexIfMissing('pre_orders', 'idx_userid_addtime', '`userid`,`addtime`', 'orders: 用户+时间索引');
    addIndexIfMissing('pre_orders', 'idx_zid_status_addtime', '`zid`,`status`,`addtime`', 'orders: 站点+状态+时间索引');
    addIndexIfMissing('pre_pay', 'idx_status_addtime', '`status`,`addtime`', 'pay: 状态+时间索引');
    addIndexIfMissing('pre_pay', 'idx_userid_addtime', '`userid`,`addtime`', 'pay: 用户+时间索引');
    addIndexIfMissing('pre_cart', 'idx_userid_status', '`userid`,`status`', 'cart: 用户+状态索引');
    addIndexIfMissing('pre_tools', 'idx_cid_active', '`cid`,`active`', 'tools: 分类+状态索引');
    addIndexIfMissing('pre_logs', 'idx_addtime', '`addtime`', 'logs: 时间索引');
    if (hasTable('pre_tools')) {
        $rt = realTable('pre_tools');
        $fixDefs = array(
            'prices' => "MODIFY COLUMN `prices` varchar(100) DEFAULT '' COMMENT '批发优惠'",
            'input'  => "MODIFY COLUMN `input` varchar(250) NOT NULL DEFAULT '' COMMENT '下单输入框标题'",
            'inputs' => "MODIFY COLUMN `inputs` varchar(255) DEFAULT '' COMMENT '多输入框配置'",
            'stock'  => "MODIFY COLUMN `stock` int(11) DEFAULT '0' COMMENT '库存 0=不限'",
        );
        foreach ($fixDefs as $col => $defSql) {
            if (hasColumn('pre_tools', $col)) {
                run("ALTER TABLE `{$rt}` {$defSql}", "tools: {$col} 默认值改为非NULL");
            }
        }
        // 清理已有脏数据
        run("UPDATE `{$rt}` SET `inputs`='' WHERE `inputs` IS NULL", 'tools: 清理 inputs 为 NULL 的记录');
        run("UPDATE `{$rt}` SET `input`=''  WHERE `input`  IS NULL", 'tools: 清理 input 为 NULL 的记录');
        run("UPDATE `{$rt}` SET `prices`='' WHERE `prices` IS NULL", 'tools: 清理 prices 为 NULL 的记录');
        run("UPDATE `{$rt}` SET `stock`=0   WHERE `stock`  IS NULL", 'tools: 清理 stock 为 NULL 的记录');
        run("UPDATE `{$rt}` SET `desc`=''   WHERE `desc`   IS NULL", 'tools: 清理 desc 为 NULL 的记录');
        run("UPDATE `{$rt}` SET `alert`=''  WHERE `alert`  IS NULL", 'tools: 清理 alert 为 NULL 的记录');
        run("UPDATE `{$rt}` SET `curl`=''   WHERE `curl`   IS NULL", 'tools: 清理 curl 为 NULL 的记录');
        run("UPDATE `{$rt}` SET `shopimg`='' WHERE `shopimg` IS NULL", 'tools: 清理 shopimg 为 NULL 的记录');
    }

    // N+1. 优惠券日志补订单号字段
    // 用于在订单详情反查「这笔订单触发了哪条发券规则」，
    // 没发券就没有记录，详情页自然不显示该提示。
    if (hasTable('pre_coupon_logs')) {
        addColumnIfMissing('pre_coupon_logs', 'trade_no', "`trade_no` varchar(32) DEFAULT '' COMMENT '关联订单号'", 'coupon_logs: 新增 trade_no');
    }

    addColumnIfMissing('pre_orders', 'update_time', "`update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间'", 'orders: 新增 update_time');
    addColumnIfMissing('pre_cart', 'update_time',   "`update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间'", 'cart: 新增 update_time');
    addColumnIfMissing('pre_tools', 'update_time',  "`update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间'", 'tools: 新增 update_time');

    // 7. 字符集统一（可选）
    if ($charset) {
        $tables = array();
        try {
            $rows = $DB->getAll("SHOW TABLE STATUS");
            if ($rows) {
                foreach ($rows as $r) {
                    if (isset($r['Collation']) && strpos($r['Collation'], 'utf8mb4') === false) {
                        $tables[] = $r['Name'];
                    }
                }
            }
        } catch (Exception $e) {
        } catch (Throwable $e) {
        }
        foreach ($tables as $t) {
            run("ALTER TABLE `{$t}` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci", '字符集转换：' . $t);
        }
        if (empty($tables)) {
            $log[] = array('skip', '字符集统一', '所有表已是 utf8mb4');
        }
    }
}
?>
<div class="col-md-12 center-block" style="float: none;">
    <div class="block">
        <div class="block-title clearfix">
            <h2>数据库结构升级</h2>
        </div>
        <div class="alert alert-info" style="margin:15px;">
            本工具用于修复老版本遗留的表结构问题并补齐新功能字段，<b>可重复执行</b>，已处理过的项目会自动跳过。<br>
            建议执行前先备份数据库。执行完成后请回到「指定地区加价」「优惠券管理」核实功能是否正常。<br>
            下方「关键表检测结果」显示 <code>缺失</code> 时，说明该表在数据库中确实不存在，可先确认站点是否安装完整。
        </div>
        <div class="table-responsive" style="margin:15px;">
            <table class="table table-bordered" style="margin-bottom:0;">
                <tr>
                    <th style="width:150px;">系统表前缀</th>
                    <td><code><?php echo defined('DBQZ') ? DBQZ : 'shua'?>_</code></td>
                </tr>
                <tr>
                    <th>关键表检测结果</th>
                    <td>
                        <?php
                        $chk = array('pre_pay', 'pre_orders', 'pre_cart', 'pre_tools', 'pre_coupons',
                                     'pre_user_coupons', 'pre_coupon_rules', 'pre_region_price_rules',
                                     'pre_qiandao', 'pre_ip_blacklist');
                        foreach ($chk as $t) {
                            $ok = hasTable($t);
                            echo '<span class="label label-' . ($ok ? 'success">已存在' : 'danger">缺失') . '</span> ';
                            echo '<code>' . htmlspecialchars(realTable($t)) . '</code><br>';
                        }
                        ?>
                    </td>
                </tr>
            </table>
        </div>
        <div style="margin:15px;">
            <a href="?do=run" class="btn btn-primary">执行结构升级（不含字符集转换）</a>
            <a href="?do=run&charset=1" class="btn btn-warning" onclick="return confirm('字符集转换会重建全表索引，数据量大时可能较慢，确定继续？');">执行升级 + 字符集统一 utf8mb4</a>
            <a href="./" class="btn btn-default">返回后台首页</a>
        </div>
        <?php if (!empty($log)) { ?>
        <div class="table-responsive" style="margin:15px;">
            <table class="table table-striped">
                <thead>
                <tr><th style="width:80px;">结果</th><th>项目</th><th>说明</th></tr>
                </thead>
                <tbody>
                <?php foreach ($log as $item) {
                    $cls = $item[0] == 'ok' ? 'success' : ($item[0] == 'skip' ? 'default' : 'danger');
                    $txt = $item[0] == 'ok' ? '成功' : ($item[0] == 'skip' ? '跳过' : '失败');
                    ?>
                    <tr>
                        <td><span class="label label-<?php echo $cls?>"><?php echo $txt?></span></td>
                        <td><?php echo htmlspecialchars($item[1])?></td>
                        <td><?php echo htmlspecialchars($item[2])?></td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
        <?php } ?>
    </div>
</div>
