<?php
include('../includes/common.php');
$title = '优惠券管理';
include_once('head.php');

if($islogin==1) {
    // 确保 zid 始终有值，管理员默认为 0
    $zid = 0; // 直接设置为0，避免任何可能的未定义问题
    $action = isset($_GET['action']) ? $_GET['action'] : 'list';
    
    // 自动创建优惠券表并插入测试数据
    if($action == 'list') {
        try {
            // 创建优惠券表（逐条执行SQL语句）
            $create_tables = array(
                                "CREATE TABLE IF NOT EXISTS `pre_coupons` (
                    `cid` int(11) unsigned NOT NULL AUTO_INCREMENT,
                    `zid` int(11) unsigned NOT NULL DEFAULT '1' COMMENT '所属站点ID 0=全站通用',
                    `name` varchar(255) NOT NULL COMMENT '优惠券名称',
                    `type` tinyint(1) NOT NULL DEFAULT '0' COMMENT '0满减券 1折扣券 2无门槛现金券',
                    `value` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '券面值',
                    `min_amount` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '最低使用门槛',
                    `max_discount` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '最大优惠金额(折扣券)',
                    `total` int(11) unsigned NOT NULL DEFAULT '0' COMMENT '发放总量 0=不限',
                    `used` int(11) unsigned NOT NULL DEFAULT '0' COMMENT '已使用数量',
                    `start_time` datetime DEFAULT NULL COMMENT '开始时间',
                    `end_time` datetime DEFAULT NULL COMMENT '结束时间',
                    `valid_days` int(11) NOT NULL DEFAULT '0' COMMENT '领取后有效天数',
                    `code` varchar(32) DEFAULT NULL COMMENT '兑换券码 为空表示可直接领取',
                    `limit_per_user` int(11) NOT NULL DEFAULT '0' COMMENT '每人限领 0=不限',
                    `scope` tinyint(1) NOT NULL DEFAULT '0' COMMENT '0全部商品 1指定分类 2指定商品',
                    `scope_ids` varchar(255) DEFAULT NULL COMMENT '适用范围ID集合',
                    `description` text COMMENT '优惠券描述',
                    `active` tinyint(1) NOT NULL DEFAULT '0' COMMENT '是否启用',
                    `add_time` datetime DEFAULT NULL COMMENT '添加时间',
                    `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
                    PRIMARY KEY (`cid`),
                    KEY `idx_code` (`code`),
                    KEY `idx_zid_active` (`zid`,`active`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='优惠券表';",
                
                "CREATE TABLE IF NOT EXISTS `pre_user_coupons` (
                    `ucid` int(11) unsigned NOT NULL AUTO_INCREMENT,
                    `zid` int(11) unsigned NOT NULL DEFAULT '1' COMMENT '所属站点ID',
                    `cid` int(11) unsigned NOT NULL COMMENT '优惠券ID',
                    `userid` varchar(32) NOT NULL COMMENT '用户ID(站点zid)',
                    `code` varchar(32) DEFAULT NULL COMMENT '领取时使用的券码',
                    `orderid` int(11) unsigned NOT NULL DEFAULT '0' COMMENT '使用的订单ID',
                    `trade_no` varchar(64) DEFAULT NULL COMMENT '使用的支付订单号',
                    `status` tinyint(1) NOT NULL DEFAULT '0' COMMENT '0未使用 1已使用 2已过期 3已退回',
                    `get_time` datetime DEFAULT NULL COMMENT '获取时间',
                    `use_time` datetime DEFAULT NULL COMMENT '使用时间',
                    `expire_time` datetime DEFAULT NULL COMMENT '过期时间',
                    `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
                    PRIMARY KEY (`ucid`),
                    KEY `idx_userid_status` (`userid`,`status`),
                    KEY `idx_userid_expire` (`userid`,`expire_time`),
                    KEY `idx_cid` (`cid`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='用户优惠券关联表';",
                
                "CREATE TABLE IF NOT EXISTS `pre_coupon_rules` (
                    `rid` int(11) unsigned NOT NULL AUTO_INCREMENT,
                    `zid` int(11) unsigned NOT NULL DEFAULT '1' COMMENT '所属站点ID',
                    `scene` tinyint(1) NOT NULL DEFAULT '0' COMMENT '0签到 1推广 2抽奖 3注册 4下单 5充值 6累计消费达标(手动领取)',
                    `cid` int(11) unsigned NOT NULL COMMENT '优惠券ID',
                    `params` text COMMENT '场景参数JSON',
                    `active` tinyint(1) NOT NULL DEFAULT '0' COMMENT '是否启用',
                    `add_time` datetime DEFAULT NULL COMMENT '添加时间',
                    `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
                    PRIMARY KEY (`rid`),
                    KEY `idx_zid_scene_active` (`zid`,`scene`,`active`),
                    KEY `idx_cid` (`cid`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='优惠券发放规则表';",
                
                "CREATE TABLE IF NOT EXISTS `pre_coupon_logs` (
                    `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
                    `zid` int(11) unsigned NOT NULL DEFAULT '1' COMMENT '所属站点ID',
                    `cid` int(11) unsigned NOT NULL COMMENT '优惠券ID',
                    `userid` varchar(32) NOT NULL COMMENT '用户ID',
                    `type` tinyint(1) NOT NULL DEFAULT '0' COMMENT '0发放 1使用 2过期 3退回',
                    `reason` varchar(255) DEFAULT NULL COMMENT '原因',
                    `add_time` datetime DEFAULT NULL COMMENT '操作时间',
                    PRIMARY KEY (`id`),
                    KEY `idx_userid_addtime` (`userid`,`add_time`),
                    KEY `idx_cid` (`cid`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='优惠券发放记录表';",

                // 券码池（卡密式：一码一用，跟 pre_faka 同样的思路）
                "CREATE TABLE IF NOT EXISTS `pre_coupon_codes` (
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
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='优惠券券码表（卡密式，一码一用）';"
            );
            
            // 逐条执行SQL语句
            foreach($create_tables as $sql) {
                $DB->exec($sql);
            }
            
            // 检查是否有优惠券数据，如果没有，插入一条测试数据
            // 仅在系统首次安装时执行，通过文件标记判断
            $init_file = __DIR__ . '/coupon_init_flag.txt';
            if(!file_exists($init_file)) {
                $coupon_count = $DB->getColumn("SELECT COUNT(*) FROM `pre_coupons`");
                if($coupon_count == 0) {
                    $DB->exec("INSERT INTO `pre_coupons` (zid, name, type, value, max_discount, min_amount, total, start_time, end_time, valid_days, description, active, add_time) VALUES (0, '测试优惠券', 0, 10, 0, 100, 100, NOW(), DATE_ADD(NOW(), INTERVAL 30 DAY), 0, '测试优惠券描述', 1, NOW())");
                }
                // 创建初始化标记文件
                file_put_contents($init_file, '1');
            }
        } catch (Exception $e) {
            // 忽略错误，继续执行
        }
    }
    
    // 优惠券列表
    if($action == 'list') {
        $page = isset($_GET['page']) ? intval($_GET['page']) : 1;
        $pageSize = 20;
        $start = ($page - 1) * $pageSize;
        
        // 直接使用简单的查询方式，不使用预处理
        $total = $DB->getColumn("SELECT COUNT(*) FROM `pre_coupons`");
        $coupons = $DB->getAll("SELECT * FROM `pre_coupons` ORDER BY cid DESC");
        
        // 先输出状态切换脚本，确保函数在使用前定义
        echo '<script>
        function toggleStatus(cid, status) {
            $.ajax({
                url: "?action=toggle",
                type: "POST",
                data: {
                    cid: cid,
                    status: status
                },
                success: function(data) {
                    location.reload();
                },
                error: function() {
                    alert("状态切换失败，请刷新页面重试");
                }
            });
        }
        </script>';
        
        echo '<div class="col-xs-12">
    <div class="block">
        <div class="block-title">
            <h2><strong>优惠券列表</strong></h2>
            <div class="block-options pull-right">
                <a href="?action=add" class="btn btn-success"><i class="fa fa-plus"></i> 添加优惠券</a>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered table-striped table-vcenter">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>名称</th>
                        <th>类型</th>
                        <th>价值</th>
                        <th>使用门槛</th>
                        <th>发放总量</th>
                        <th>已使用</th>
                        <th>券码</th>
                        <th>有效期</th>
                        <th>状态</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody>';
        
        // 移除页面底部的重复脚本定义
        $remove_script = 'true';
        
        if(count($coupons) > 0) {
            foreach($coupons as $coupon) {
                $type_text = ['满减券', '折扣券', '固定金额券'][$coupon['type']];
                $status_text = $coupon['active'] ? '<span class="label label-success" onclick="toggleStatus(' . $coupon['cid'] . ', 0)" style="cursor: pointer;">启用</span>' : '<span class="label label-default" onclick="toggleStatus(' . $coupon['cid'] . ', 1)" style="cursor: pointer;">禁用</span>';
                
                // 添加AJAX状态切换脚本
                $status_script = 'true';
                
                // 处理有效期显示，确保日期格式正确
                if($coupon['valid_days'] > 0) {
                    $valid_text = '领取后' . $coupon['valid_days'] . '天有效';
                } else {
                    // 检查日期是否有效
                    $start_date = date('Y-m-d', strtotime($coupon['start_time']));
                    $end_date = date('Y-m-d', strtotime($coupon['end_time']));
                    
                    // 如果日期无效，显示默认值
                    if($start_date == '1970-01-01') $start_date = '';
                    if($end_date == '1970-01-01') $end_date = '';
                    
                    $valid_text = $start_date . ' 至 ' . $end_date;
                }

                // 券码（卡密式）：显示剩余/总数，点按钮进入券码管理
                $code_text = '<span class="text-muted">无需券码</span>';
                if (class_exists('\\lib\\Coupon')) {
                    if (!isset($__couponSrv)) {
                        $__couponSrv = new \lib\Coupon();
                    }
                    $__st = $__couponSrv->codeStats($coupon['cid']);
                    if (!empty($coupon['code'])) {
                        $code_text = '<b class="text-success">' . $__st['unused'] . '</b> / ' . $__st['total']
                                   . ' <span class="text-muted">(前缀 ' . htmlspecialchars($coupon['code']) . ')</span>';
                    } elseif ($__st['total'] > 0) {
                        $code_text = '<b class="text-success">' . $__st['unused'] . '</b> / ' . $__st['total']
                                   . ' <span class="text-muted">(历史券码)</span>';
                    }
                }

                echo '<tr>
                    <td>' . $coupon['cid'] . '</td>
                    <td>' . $coupon['name'] . '</td>
                    <td>' . $type_text . '</td>
                    <td>' . ($coupon['type'] == 1 ? $coupon['value'].'折' : '¥'.$coupon['value']) . '</td>
                    <td>¥' . $coupon['min_amount'] . '</td>
                    <td>' . ($coupon['total'] == 0 ? '无限' : $coupon['total']) . '</td>
                    <td>' . $coupon['used'] . '</td>
                    <td>' . $code_text . '</td>
                    <td>' . $valid_text . '</td>
                    <td>' . $status_text . '</td>
                    <td>
                        <a href="?action=edit&cid=' . $coupon['cid'] . '" class="btn btn-xs btn-warning" title="编辑"><i class="fa fa-pencil"></i></a>
                        <a href="coupon_codes.php?cid=' . $coupon['cid'] . '" class="btn btn-xs btn-info" title="券码管理（卡密式）"><i class="fa fa-barcode"></i> 券码</a>
                        <a href="?action=delete&cid=' . $coupon['cid'] . '" class="btn btn-xs btn-danger" title="删除"><i class="fa fa-trash"></i></a>
                    </td>
                </tr>';
            }
        } else {
            echo '<tr><td colspan="11" class="text-center">暂无优惠券</td></tr>';
        }
        
        echo '</tbody>
            </table>
        </div>
        <div class="pull-right">';
        echo page($page, $pageSize, $total, '?page=');
        echo '</div>
    </div>
</div>';
        
        // 删除测试数据脚本
        if(file_exists('test_coupons_db.php')) {
            unlink('test_coupons_db.php');
        }
    }
    
    // 添加优惠券
    elseif($action == 'add') {
        echo '<div class="col-xs-12">
    <div class="block">
        <div class="block-title">
            <h2><strong>添加优惠券</strong></h2>
        </div>
        <form action="?action=save" method="post" class="form-horizontal form-bordered">
            <div class="form-group">
                <label class="col-md-3 control-label" for="name">优惠券名称</label>
                <div class="col-md-6">
                    <input type="text" id="name" name="name" class="form-control" placeholder="请输入优惠券名称" required>
                </div>
            </div>
            <div class="form-group">
                <label class="col-md-3 control-label" for="type">优惠券类型</label>
                <div class="col-md-6">
                    <select id="type" name="type" class="form-control" required>
                        <option value="0">满减券</option>
                        <option value="1">折扣券</option>
                        <option value="2">固定金额券</option>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label class="col-md-3 control-label" for="value">优惠券价值</label>
                <div class="col-md-6">
                    <input type="number" id="value" name="value" class="form-control" placeholder="请输入优惠券价值" step="0.01" min="0" required>
                    <span class="help-block">折扣券请输入小数（如8.5折输入8.5），满减券和固定金额券请输入金额</span>
                </div>
            </div>
            <div class="form-group">
                <label class="col-md-3 control-label" for="max_discount">最大优惠金额</label>
                <div class="col-md-6">
                    <input type="number" id="max_discount" name="max_discount" class="form-control" placeholder="请输入最大优惠金额（仅折扣券有效）" step="0.01" min="0" required>
                </div>
            </div>
            <div class="form-group">
                <label class="col-md-3 control-label" for="min_amount">使用门槛</label>
                <div class="col-md-6">
                    <input type="number" id="min_amount" name="min_amount" class="form-control" placeholder="请输入使用门槛（0表示无门槛）" step="0.01" min="0" required>
                </div>
            </div>
            <div class="form-group">
                <label class="col-md-3 control-label" for="total">发放总量</label>
                <div class="col-md-6">
                    <input type="number" id="total" name="total" class="form-control" placeholder="请输入发放总量（0表示无限量）" min="0" required>
                </div>
            </div>
            <div class="form-group">
                <label class="col-md-3 control-label" for="limit_per_user">每人限领</label>
                <div class="col-md-6">
                    <input type="number" id="limit_per_user" name="limit_per_user" class="form-control" placeholder="0表示每人不限量" min="0" value="0">
                    <span class="help-block">留空或填 0 = 每人不限量；填 N = 每人最多领 N 张。<br>不限量时，发放次数由「优惠券发放规则」控制（如连续签到 N 天才发一次）；抽奖场景抽中即归用户，不占此项额度。</span>
                </div>
            </div>
            <div class="form-group">
                <label class="col-md-3 control-label" for="code">券码前缀</label>
                <div class="col-md-6">
                    <input type="text" id="code" name="code" class="form-control" placeholder="留空=无需券码，可直接领取/自动发放">
                    <span class="help-block">券码已改为<b>卡密模式</b>：填写后该券变为「凭码兑换」，并在<a href="coupon_codes.php" target="_blank">券码管理</a>里批量生成一码一用的券码（此处填的值作为券码前缀）。<br>留空 = 无需券码，用户可直接领、系统也能自动发放。</span>
                </div>
            </div>
            <div class="form-group">
                <label class="col-md-3 control-label" for="scope">适用范围</label>
                <div class="col-md-6">
                    <select id="scope" name="scope" class="form-control">
                        <option value="0">全部商品</option>
                        <option value="1">指定分类</option>
                        <option value="2">指定商品</option>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label class="col-md-3 control-label" for="scope_ids">范围ID</label>
                <div class="col-md-6">
                    <input type="text" id="scope_ids" name="scope_ids" class="form-control" placeholder="分类ID或商品ID，逗号分隔，如 1,2,3">
                </div>
            </div>
            <div class="form-group">
                <label class="col-md-3 control-label" for="valid_type">有效期类型</label>
                <div class="col-md-6">
                    <select id="valid_type" name="valid_type" class="form-control" required>
                        <option value="0">固定时间</option>
                        <option value="1">领取后N天有效</option>
                    </select>
                </div>
            </div>
            <div class="form-group" id="fixed_time">
                <label class="col-md-3 control-label">固定有效期</label>
                <div class="col-md-3">
                    <input type="date" name="start_time" class="form-control" required>
                    <span class="help-block">开始时间</span>
                </div>
                <div class="col-md-3">
                    <input type="date" name="end_time" class="form-control" required>
                    <span class="help-block">结束时间</span>
                </div>
            </div>
            <div class="form-group" id="valid_days" style="display: none;">
                <label class="col-md-3 control-label" for="days">有效期天数</label>
                <div class="col-md-6">
                    <input type="number" id="days" name="days" class="form-control" placeholder="请输入有效期天数" min="1" disabled>
                </div>
            </div>
            <div class="form-group">
                <label class="col-md-3 control-label" for="description">优惠券描述</label>
                <div class="col-md-6">
                    <textarea id="description" name="description" class="form-control" rows="3" placeholder="请输入优惠券描述"></textarea>
                </div>
            </div>
            <div class="form-group">
                <label class="col-md-3 control-label" for="active">状态</label>
                <div class="col-md-6">
                    <select id="active" name="active" class="form-control" required>
                        <option value="1">启用</option>
                        <option value="0">禁用</option>
                    </select>
                </div>
            </div>
            <div class="form-group form-actions">
                <div class="col-md-9 col-md-offset-3">
                    <button type="submit" class="btn btn-success"><i class="fa fa-check"></i> 保存</button>
                    <button type="button" class="btn btn-default" onclick="window.location.href=\'coupons.php\'">返回</button>
                </div>
            </div>
        </form>
    </div>
</div>';
    
    echo '<script>
$(function() {
    // 有效期类型切换
    // 关键点：隐藏分组的输入框必须 disabled。
    // 浏览器会对隐藏字段照样做 HTML5 校验（required / min），
    // 而字段不可聚焦时无法提示，提交被静默拦截 —— 表现就是「点保存没反应」。
    function syncValidType(v) {
        if(v == "0") {
            $("#fixed_time").show();
            $("#valid_days").hide();
            $("#fixed_time input").prop("disabled", false).prop("required", true);
            $("#valid_days input").prop("disabled", true).prop("required", false);
        } else {
            $("#fixed_time").hide();
            $("#valid_days").show();
            $("#fixed_time input").prop("disabled", true).prop("required", false);
            $("#valid_days input").prop("disabled", false).prop("required", true);
        }
    }
    $("#valid_type").change(function() {
        syncValidType($(this).val());
    });
    syncValidType($("#valid_type").val());

    // 提交兜底：仍处于隐藏状态的输入框一律禁用，避免被校验拦截
    // 注意：必须跳过 input[type=hidden]（如携带 cid 的隐藏域）。
    // jQuery 的 :hidden 会命中 type=hidden，若把它禁用，
    // 若把它禁用，POST 里的 cid 就不存在，保存时会走「新增」分支而不是更新原有数据。
    $("form").on("submit", function() {
        syncValidType($("#valid_type").val());
        var $f = $(this);
        $f.find("input,select,textarea").each(function() {
            var $el = $(this);
            if ($el.is("input[type=hidden]")) {
                return; // 隐藏域必须原样提交
            }
            if ($el.is(":hidden")) {
                $el.prop("disabled", true);
            } else if ($el.closest(".form-group").length && $el.closest(".form-group").is(":hidden")) {
                $el.prop("disabled", true);
            }
        });
        return true;
    });
});
</script>';
    
    // 添加页面脚本修改完成
    }
    
    // 编辑优惠券
    elseif($action == 'edit') {
        $cid = intval($_GET['cid']);
        $coupon = $DB->getRow("SELECT * FROM `pre_coupons` WHERE cid = ? AND zid = ?", [$cid, $zid]);
        
        if(!$coupon) {
            showmsg('优惠券不存在', 'coupons.php');
        }
        
        echo '<div class="col-xs-12">
    <div class="block">
        <div class="block-title">
            <h2><strong>编辑优惠券</strong></h2>
        </div>
        <form action="?action=save&cid=' . intval($coupon['cid']) . '" method="post" class="form-horizontal form-bordered">
            <input type="hidden" name="cid" value="' . intval($coupon['cid']) . '">
            <div class="form-group">
                <label class="col-md-3 control-label" for="name">优惠券名称</label>
                <div class="col-md-6">
                    <input type="text" id="name" name="name" class="form-control" placeholder="请输入优惠券名称" value="' . htmlspecialchars($coupon['name']) . '" required>
                </div>
            </div>
            <div class="form-group">
                <label class="col-md-3 control-label" for="type">优惠券类型</label>
                <div class="col-md-6">
                    <select id="type" name="type" class="form-control" required>
                        <option value="0"' . ($coupon['type'] == 0 ? ' selected' : '') . '>满减券</option>
                        <option value="1"' . ($coupon['type'] == 1 ? ' selected' : '') . '>折扣券</option>
                        <option value="2"' . ($coupon['type'] == 2 ? ' selected' : '') . '>固定金额券</option>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label class="col-md-3 control-label" for="value">优惠券价值</label>
                <div class="col-md-6">
                    <input type="number" id="value" name="value" class="form-control" placeholder="请输入优惠券价值" step="0.01" min="0" value="' . $coupon['value'] . '" required>
                    <span class="help-block">折扣券请输入小数（如8.5折输入8.5），满减券和固定金额券请输入金额</span>
                </div>
            </div>
            <div class="form-group">
                <label class="col-md-3 control-label" for="max_discount">最大优惠金额</label>
                <div class="col-md-6">
                    <input type="number" id="max_discount" name="max_discount" class="form-control" placeholder="请输入最大优惠金额（仅折扣券有效）" step="0.01" min="0" value="' . $coupon['max_discount'] . '" required>
                </div>
            </div>
            <div class="form-group">
                <label class="col-md-3 control-label" for="min_amount">使用门槛</label>
                <div class="col-md-6">
                    <input type="number" id="min_amount" name="min_amount" class="form-control" placeholder="请输入使用门槛（0表示无门槛）" step="0.01" min="0" value="' . $coupon['min_amount'] . '" required>
                </div>
            </div>
            <div class="form-group">
                <label class="col-md-3 control-label" for="total">发放总量</label>
                <div class="col-md-6">
                    <input type="number" id="total" name="total" class="form-control" placeholder="请输入发放总量（0表示无限量）" min="0" value="' . $coupon['total'] . '" required>
                </div>
            </div>
            <div class="form-group">
                <label class="col-md-3 control-label" for="limit_per_user">每人限领</label>
                <div class="col-md-6">
                    <input type="number" id="limit_per_user" name="limit_per_user" class="form-control" placeholder="0表示每人不限量" min="0" value="' . intval(isset($coupon['limit_per_user']) ? $coupon['limit_per_user'] : 0) . '">
                    <span class="help-block">留空或填 0 = 每人不限量；填 N = 每人最多领 N 张。<br>不限量时，发放次数由「优惠券发放规则」控制（如连续签到 N 天才发一次）；抽奖场景抽中即归用户，不占此项额度。</span>
                </div>
            </div>
            <div class="form-group">
                <label class="col-md-3 control-label" for="code">券码前缀</label>
                <div class="col-md-6">
                    <input type="text" id="code" name="code" class="form-control" placeholder="留空=无需券码，可直接领取/自动发放" value="' . htmlspecialchars(isset($coupon['code']) ? $coupon['code'] : '') . '">
                    <span class="help-block">券码已改为<b>卡密模式</b>：填写后该券变为「凭码兑换」，请到<a href="coupon_codes.php?cid=' . intval($coupon['cid']) . '" target="_blank">券码管理</a>批量生成一码一用的券码（此处填的值作为券码前缀）。<br>留空 = 无需券码，用户可直接领、系统也能自动发放。<br><b>注意：</b>券码不会再影响自动发放（签到/下单/注册等场景照常发券）。</span>
                </div>
            </div>
            <div class="form-group">
                <label class="col-md-3 control-label" for="scope">适用范围</label>
                <div class="col-md-6">
                    <select id="scope" name="scope" class="form-control">
                        <option value="0"' . (intval(isset($coupon['scope']) ? $coupon['scope'] : 0) == 0 ? ' selected' : '') . '>全部商品</option>
                        <option value="1"' . (intval(isset($coupon['scope']) ? $coupon['scope'] : 0) == 1 ? ' selected' : '') . '>指定分类</option>
                        <option value="2"' . (intval(isset($coupon['scope']) ? $coupon['scope'] : 0) == 2 ? ' selected' : '') . '>指定商品</option>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label class="col-md-3 control-label" for="scope_ids">范围ID</label>
                <div class="col-md-6">
                    <input type="text" id="scope_ids" name="scope_ids" class="form-control" placeholder="分类ID或商品ID，逗号分隔" value="' . htmlspecialchars(isset($coupon['scope_ids']) ? $coupon['scope_ids'] : '') . '">
                </div>
            </div>
            <div class="form-group">
                <label class="col-md-3 control-label" for="valid_type">有效期类型</label>
                <div class="col-md-6">
                    <select id="valid_type" name="valid_type" class="form-control" required>
                        <option value="0"' . ($coupon['valid_days'] == 0 ? ' selected' : '') . '>固定时间</option>
                        <option value="1"' . ($coupon['valid_days'] > 0 ? ' selected' : '') . '>领取后N天有效</option>
                    </select>
                </div>
            </div>
            <div class="form-group" id="fixed_time"' . ($coupon['valid_days'] > 0 ? ' style="display: none;"' : '') . '>
                <label class="col-md-3 control-label">固定有效期</label>
                <div class="col-md-3">
                    <input type="date" name="start_time" class="form-control" value="' . (is_numeric($coupon['start_time']) ? date('Y-m-d', $coupon['start_time']) : date('Y-m-d', strtotime($coupon['start_time']))) . '"' . ($coupon['valid_days'] > 0 ? ' disabled' : ' required') . '>
                    <span class="help-block">开始时间</span>
                </div>
                <div class="col-md-3">
                    <input type="date" name="end_time" class="form-control" value="' . (is_numeric($coupon['end_time']) ? date('Y-m-d', $coupon['end_time']) : date('Y-m-d', strtotime($coupon['end_time']))) . '"' . ($coupon['valid_days'] > 0 ? ' disabled' : ' required') . '>
                    <span class="help-block">结束时间</span>
                </div>
            </div>
            <div class="form-group" id="valid_days"' . ($coupon['valid_days'] == 0 ? ' style="display: none;"' : '') . '>
                <label class="col-md-3 control-label" for="days">有效期天数</label>
                <div class="col-md-6">
                    <input type="number" id="days" name="days" class="form-control" placeholder="请输入有效期天数" min="1" value="' . (intval($coupon['valid_days']) > 0 ? intval($coupon['valid_days']) : 1) . '"' . ($coupon['valid_days'] == 0 ? ' disabled' : ' required') . '>
                </div>
            </div>
            <div class="form-group">
                <label class="col-md-3 control-label" for="description">优惠券描述</label>
                <div class="col-md-6">
                    <textarea id="description" name="description" class="form-control" rows="3" placeholder="请输入优惠券描述">' . htmlspecialchars($coupon['description']) . '</textarea>
                </div>
            </div>
            <div class="form-group">
                <label class="col-md-3 control-label" for="active">状态</label>
                <div class="col-md-6">
                    <select id="active" name="active" class="form-control" required>
                        <option value="1"' . ($coupon['active'] == 1 ? ' selected' : '') . '>启用</option>
                        <option value="0"' . ($coupon['active'] == 0 ? ' selected' : '') . '>禁用</option>
                    </select>
                </div>
            </div>
            <div class="form-group form-actions">
                <div class="col-md-9 col-md-offset-3">
                    <button type="submit" class="btn btn-success"><i class="fa fa-check"></i> 保存</button>
                    <button type="button" class="btn btn-default" onclick="window.location.href=\'coupons.php\'">返回</button>
                </div>
            </div>
        </form>
    </div>
</div>';
    
    echo '<script>
$(function() {
    // 有效期类型切换
    // 关键点：隐藏分组的输入框必须 disabled。
    // 浏览器会对隐藏字段照样做 HTML5 校验（required / min），
    // 而字段不可聚焦时无法提示，提交被静默拦截 —— 表现就是「点保存没反应」。
    function syncValidType(v) {
        if(v == "0") {
            $("#fixed_time").show();
            $("#valid_days").hide();
            $("#fixed_time input").prop("disabled", false).prop("required", true);
            $("#valid_days input").prop("disabled", true).prop("required", false);
        } else {
            $("#fixed_time").hide();
            $("#valid_days").show();
            $("#fixed_time input").prop("disabled", true).prop("required", false);
            $("#valid_days input").prop("disabled", false).prop("required", true);
        }
    }
    $("#valid_type").change(function() {
        syncValidType($(this).val());
    });
    syncValidType($("#valid_type").val());

    // 提交兜底：仍处于隐藏状态的输入框一律禁用，避免被校验拦截
    // 注意：必须跳过 input[type=hidden]（如携带 cid 的隐藏域）。
    // jQuery 的 :hidden 会命中 type=hidden，若把它禁用，
    // 若把它禁用，POST 里的 cid 就不存在，保存时会走「新增」分支而不是更新原有数据。
    $("form").on("submit", function() {
        syncValidType($("#valid_type").val());
        var $f = $(this);
        $f.find("input,select,textarea").each(function() {
            var $el = $(this);
            if ($el.is("input[type=hidden]")) {
                return; // 隐藏域必须原样提交
            }
            if ($el.is(":hidden")) {
                $el.prop("disabled", true);
            } else if ($el.closest(".form-group").length && $el.closest(".form-group").is(":hidden")) {
                $el.prop("disabled", true);
            }
        });
        return true;
    });
});
</script>';
    
    // 同时确保添加页面也有初始化逻辑
    }
    
    // 保存优惠券
    elseif($action == 'save') {
        if($_SERVER['REQUEST_METHOD'] == 'POST') {
            $name = trim($_POST['name']);
            $type = intval($_POST['type']);
            $value = floatval($_POST['value']);
            $max_discount = floatval($_POST['max_discount']);
            $min_amount = floatval($_POST['min_amount']);
            $total = intval($_POST['total']);
            $valid_type = intval($_POST['valid_type']);
            $description = trim($_POST['description']);
            $active = intval($_POST['active']);
            // 新增字段：券码、每人限领、适用范围（老库缺列时由 Coupon 类自愈补齐）
            $code           = isset($_POST['code']) ? trim($_POST['code']) : '';
            $limit_per_user = isset($_POST['limit_per_user']) ? intval($_POST['limit_per_user']) : 0;
            $scope          = isset($_POST['scope']) ? intval($_POST['scope']) : 0;
            $scope_ids      = isset($_POST['scope_ids']) ? trim($_POST['scope_ids']) : '';
            
            // 处理有效期
            if($valid_type == 0) {
                // 固定时间，使用date函数格式化正确的日期字符串
                // 容错：日期为空或解析失败时不再回退成 1970（会让券直接失效），改为当天起一年
                $ts_start = !empty($_POST['start_time']) ? strtotime($_POST['start_time']) : false;
                $ts_end   = !empty($_POST['end_time']) ? strtotime($_POST['end_time']) : false;
                $start_time = $ts_start ? date('Y-m-d H:i:s', $ts_start) : date('Y-m-d H:i:s');
                if ($ts_end) {
                    $end_time = date('Y-m-d H:i:s', $ts_end);
                } else {
                    $end_time = date('Y-m-d H:i:s', strtotime('+365 days'));
                }
                $valid_days = 0;
            } else {
                // 领取后N天有效，使用NULL表示不固定时间
                $start_time = date('Y-m-d H:i:s');
                $end_time = date('Y-m-d H:i:s', strtotime('+365 days'));
                $valid_days = intval($_POST['days']);
            }
            
            // 优先取表单隐藏域；若被禁用丢失，则从 URL 参数兜底，
            // 避免编辑保存时被当成新增，凭空多出一条重复券
            $editCid = isset($_POST['cid']) ? intval($_POST['cid']) : (isset($_GET['cid']) ? intval($_GET['cid']) : 0);
            if($editCid > 0) {
                // 编辑
                $cid = $editCid;
                $DB->exec("UPDATE `pre_coupons` SET name = ?, type = ?, value = ?, max_discount = ?, min_amount = ?, total = ?, start_time = ?, end_time = ?, valid_days = ?, code = ?, limit_per_user = ?, scope = ?, scope_ids = ?, description = ?, active = ?, add_time = ? WHERE cid = ? AND zid = ?", [$name, $type, $value, $max_discount, $min_amount, $total, $start_time, $end_time, $valid_days, $code, $limit_per_user, $scope, $scope_ids, $description, $active, date('Y-m-d H:i:s'), $cid, $zid]);
            } else {
                // 添加
                $DB->exec("INSERT INTO `pre_coupons` (zid, name, type, value, max_discount, min_amount, total, start_time, end_time, valid_days, code, limit_per_user, scope, scope_ids, description, active, used, add_time) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?)", [$zid, $name, $type, $value, $max_discount, $min_amount, $total, $start_time, $end_time, $valid_days, $code, $limit_per_user, $scope, $scope_ids, $description, $active, date('Y-m-d H:i:s')]);
            }
            
            showmsg('优惠券保存成功', 'coupons.php');
        } else {
            showmsg('非法请求', 'coupons.php');
        }
    }
    
    // 切换优惠券状态
    elseif($action == 'toggle') {
        if($_SERVER['REQUEST_METHOD'] == 'POST') {
            $cid = intval($_POST['cid']);
            $status = intval($_POST['status']);
            
            $DB->exec("UPDATE `pre_coupons` SET active = ? WHERE cid = ? AND zid = ?", [$status, $cid, $zid]);
            exit('success');
        } else {
            exit('error');
        }
    }
    
    // 删除优惠券
    elseif($action == 'delete') {
        $cid = intval($_GET['cid']);
        $DB->exec("DELETE FROM `pre_coupons` WHERE cid = ? AND zid = ?", [$cid, $zid]);
        $DB->exec("DELETE FROM `pre_user_coupons` WHERE cid = ? AND zid = ?", [$cid, $zid]);
        $DB->exec("DELETE FROM `pre_coupon_rules` WHERE cid = ? AND zid = ?", [$cid, $zid]);
        // 顺带清掉该券的券码池（表不存在时静默失败，不影响删除流程）
        try {
            $DB->exec("DELETE FROM `pre_coupon_codes` WHERE cid = ?", [$cid]);
        } catch (Exception $e) {
        } catch (Throwable $e) {
        }
        showmsg('优惠券删除成功', 'coupons.php');
    }
} else {
    showmsg('登录失败，可能是密码错误或者账号不存在！', 'login.php');
}

?></body>
</html>