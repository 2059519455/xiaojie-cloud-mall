<?php
include("../includes/common.php");
if ($islogin != 1) {
    exit("<script language='javascript'>window.location.href='./login.php';</script>");
}

// 自动建表+补全默认配置
$DB->exec("CREATE TABLE IF NOT EXISTS `shua_config_transfer` (
  `k` varchar(50) NOT NULL COMMENT '配置键名',
  `v` varchar(255) NOT NULL DEFAULT '' COMMENT '配置值',
  PRIMARY KEY (`k`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COMMENT='转账功能配置表'");
$default_conf = [
    'transfer_enabled'      => '0',
    'transfer_rate'         => '2.00',
    'transfer_min'          => '1.00',
    'transfer_max'          => '1000.00',
    'transfer_daily_limit'  => '5000.00'
];
foreach ($default_conf as $k => $v) {
    $exists = $DB->getColumn("SELECT COUNT(*) FROM `shua_config_transfer` WHERE `k`=?", [$k]);
    if ($exists == 0) {
        $DB->exec("INSERT INTO `shua_config_transfer` (`k`, `v`) VALUES (?, ?)", [$k, $v]);
    }
}

// AJAX异步提交处理
if ($_POST && isset($_POST['ajax_save']) && $_POST['ajax_save'] == 1) {
    $res = ['code' => 0, 'msg' => '操作失败', 'data' => []];
    // 防重复提交
    if (isset($_COOKIE['transfer_ajax_lock'])) {
        $res['msg'] = '请勿重复点击！';
        exit(json_encode($res));
    }
    setcookie('transfer_ajax_lock', '1', time() + 6, $scriptpath.'/');

    // 接收并过滤参数
    $transfer_enabled = intval($_POST['transfer_enabled'] ?? 0);
    $transfer_rate = round(floatval($_POST['transfer_rate'] ?? 2.00), 2);
    $transfer_min = round(floatval($_POST['transfer_min'] ?? 1.00), 2);
    $transfer_max = round(floatval($_POST['transfer_max'] ?? 1000.00), 2);
    $transfer_daily_limit = round(floatval($_POST['transfer_daily_limit'] ?? 5000.00), 2);
    $data = compact('transfer_enabled','transfer_rate','transfer_min','transfer_max','transfer_daily_limit');

    // 后端校验
    if ($data['transfer_rate'] < 0 || $data['transfer_rate'] > 100) {
        $res['msg'] = '手续费率需在0~100之间';
    } elseif ($data['transfer_min'] < 0.01 || $data['transfer_max'] < 0.01) {
        $res['msg'] = '单笔金额不能小于0.01元';
    } elseif ($data['transfer_min'] > $data['transfer_max']) {
        $res['msg'] = '最小金额不能大于最大金额';
    } elseif ($data['transfer_daily_limit'] < 0.01) {
        $res['msg'] = '每日限额不能小于0.01元';
    } else {
        try {
            foreach ($data as $k => $v) {
                $DB->exec("REPLACE INTO `shua_config_transfer` (`k`, `v`) VALUES (?, ?)", [$k, $v]);
            }
            // 重新从数据库读取最新配置返回给前端
            $new_conf = [];
            $rs = $DB->query("SELECT `k`, `v` FROM `shua_config_transfer` WHERE `k` IN ('transfer_enabled','transfer_rate','transfer_min','transfer_max','transfer_daily_limit')");
            while ($row = $rs->fetch()) {
                $new_conf[$row['k']] = $row['v'];
            }
            $res['code'] = 1;
            $res['msg'] = '配置保存成功';
            $res['data'] = $new_conf; // 返回最新数据
        } catch (Exception $e) {
            $res['msg'] = '保存失败：' . str_replace(["'", '"'], '', $e->getMessage());
        }
    }
    exit(json_encode($res));
}

// 读取配置 - 关键修复：改用 $transfer_conf 避免覆盖全局 $conf
$transfer_conf = [];
$rs = $DB->query("SELECT `k`, `v` FROM `shua_config_transfer` WHERE `k` IN ('transfer_enabled','transfer_rate','transfer_min','transfer_max','transfer_daily_limit')");
if ($rs) {
    while ($row = $rs->fetch()) {
        $transfer_conf[$row['k']] = $row['v'];
    }
}
$transfer_enabled      = intval($transfer_conf['transfer_enabled'] ?? 0);
$transfer_rate        = number_format(floatval($transfer_conf['transfer_rate'] ?? 2.00), 2, '.', '');
$transfer_min         = number_format(floatval($transfer_conf['transfer_min'] ?? 1.00), 2, '.', '');
$transfer_max         = number_format(floatval($transfer_conf['transfer_max'] ?? 1000.00), 2, '.', '');
$transfer_daily_limit = number_format(floatval($transfer_conf['transfer_daily_limit'] ?? 5000.00), 2, '.', '');
?>

<?php
$title = '转账参数配置';
include './head.php';
?>
<!-- 重新引入独立Layer样式+JS，避免和后台框架冲突，放在head后、内容前 -->



<div class="wrapper" style="padding: 15px; margin-top: 10px;">
    <div class="col-md-8 col-sm-12" style="padding: 0 15px;">
        <div class="panel panel-primary">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-cog"></i> 转账功能参数配置</h3>
            </div>
            <div class="panel-body">
                <form id="transferForm" class="form-horizontal">
                    <!-- 功能状态 -->
                    <div class="form-group">
                        <label class="col-sm-3 control-label">功能状态</label>
                        <div class="col-sm-8">
                            <div class="radio" style="margin-top: 7px;">
                                <label><input type="radio" name="transfer_enabled" value="1" <?php echo $transfer_enabled == 1 ? 'checked' : ''; ?>> 启用</label>
                                &nbsp;&nbsp;&nbsp;
                                <label><input type="radio" name="transfer_enabled" value="0" <?php echo $transfer_enabled != 1 ? 'checked' : ''; ?>> 禁用</label>
                            </div>
                            <p class="help-block">关闭后用户端无法进行转账操作</p>
                        </div>
                    </div>

                    <!-- 手续费率 -->
                    <div class="form-group">
                        <label class="col-sm-3 control-label">手续费率 (%)</label>
                        <div class="col-sm-4">
                            <input type="number" step="0.01" min="0" max="100" class="form-control" name="transfer_rate" value="<?php echo $transfer_rate; ?>" required>
                        </div>
                        <div class="col-sm-5">
                            <p class="form-control-static text-muted">例：2.50 表示收取2.50%手续费</p>
                        </div>
                    </div>

                    <!-- 单笔转账限制 -->
                    <div class="form-group">
                        <label class="col-sm-3 control-label">单笔转账限制</label>
                        <div class="col-sm-4">
                            <div class="input-group">
                                <input type="number" step="0.01" min="0.01" class="form-control" name="transfer_min" value="<?php echo $transfer_min; ?>" required>
                                <span class="input-group-addon">~</span>
                                <input type="number" step="0.01" min="0.01" class="form-control" name="transfer_max" value="<?php echo $transfer_max; ?>" required>
                            </div>
                        </div>
                        <div class="col-sm-5">
                            <p class="form-control-static text-muted">单位：元，保留2位小数</p>
                        </div>
                    </div>

                    <!-- 每日转账上限 -->
                    <div class="form-group">
                        <label class="col-sm-3 control-label">每日转账上限</label>
                        <div class="col-sm-4">
                            <div class="input-group">
                                <input type="number" step="0.01" min="0.01" class="form-control" name="transfer_daily_limit" value="<?php echo $transfer_daily_limit; ?>" required>
                                <span class="input-group-addon">元/天</span>
                            </div>
                        </div>
                        <div class="col-sm-5">
                            <p class="form-control-static text-muted">单个用户每日转出限额（不含手续费）</p>
                        </div>
                    </div>

                    <!-- 提交按钮 -->
                    <div class="form-group">
                        <div class="col-sm-offset-3 col-sm-8">
                            <button type="button" class="btn btn-success btn-block" id="saveBtn" style="border-radius: 4px;">
                                <i class="fa fa-save"></i> 保存配置
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- 删除"5秒后自动刷新"的文字说明 -->
        <div class="alert alert-info" style="margin-top: 10px;">
            <i class="fa fa-lightbulb-o"></i> 配置说明：<br>
            • 手续费 = 转账金额 × 手续费率 ÷ 100<br>
            • 用户扣款 = 转账金额 + 手续费<br>
            • 收款方到账 = 转账金额（不含手续费）<br>
            • 配置修改后<strong>立即生效</strong>
        </div>
    </div>

    <div class="col-md-4 col-sm-12" style="padding: 0 15px;margin-top: 15px;">
        <div class="panel panel-default">
            <div class="panel-heading">
                <h3 class="panel-title"><i class="fa fa-list"></i> 快捷操作</h3>
            </div>
            <div class="panel-body">
                <a href="./record.php" class="btn btn-info btn-block" style="margin-bottom: 10px;border-radius: 4px;">
                    <i class="fa fa-exchange"></i> 查看转账记录
                </a>
                <a href="javascript:layer.msg('功能待开发',{icon:7,time:1500})" class="btn btn-primary btn-block" style="margin-bottom: 10px;border-radius: 4px;">
                    <i class="fa fa-file-text"></i> 转账规则设置
                </a>
            </div>
        </div>
    </div>
</div>

<script>
$(function() {
    $("#saveBtn").click(function() {
        var $this = $(this);
        // 前端校验
        var rate = parseFloat($("input[name='transfer_rate']").val());
        var min = parseFloat($("input[name='transfer_min']").val());
        var max = parseFloat($("input[name='transfer_max']").val());
        var daily = parseFloat($("input[name='transfer_daily_limit']").val());
        var error = '';
        if (isNaN(rate) || rate < 0 || rate > 100) error = '手续费率需在0~100之间';
        else if (isNaN(min) || isNaN(max) || min < 0.01 || max < 0.01) error = '单笔金额不能小于0.01元';
        else if (min > max) error = '最小金额不能大于最大金额';
        else if (isNaN(daily) || daily < 0.01) error = '每日限额不能小于0.01元';

        if (error) {
            layer.msg(error, {icon:2,time:2000});
            return;
        }

        // AJAX无刷新提交
        $.ajax({
            type: "POST",
            url: window.location.href,
            data: {
                ajax_save: 1,
                transfer_enabled: $("input[name='transfer_enabled']:checked").val(),
                transfer_rate: rate,
                transfer_min: min,
                transfer_max: max,
                transfer_daily_limit: daily
            },
            dataType: "json",
            success: function(res) {
                if (res.code == 1) {
                    layer.msg(res.msg, {icon:1,time:2000});
                    // 保存成功后，重新从数据库读取数据更新页面（无刷新）
                    if(res.data) {
                        // 更新单选按钮
                        $("input[name='transfer_enabled'][value='" + (res.data.transfer_enabled == 1 ? '1' : '0') + "']").prop('checked', true);
                        // 更新输入框数值（保留2位小数）
                        $("input[name='transfer_rate']").val(parseFloat(res.data.transfer_rate).toFixed(2));
                        $("input[name='transfer_min']").val(parseFloat(res.data.transfer_min).toFixed(2));
                        $("input[name='transfer_max']").val(parseFloat(res.data.transfer_max).toFixed(2));
                        $("input[name='transfer_daily_limit']").val(parseFloat(res.data.transfer_daily_limit).toFixed(2));
                    }
                } else {
                    layer.msg(res.msg, {icon:2,time:2000});
                }
            },
            error: function() {
                layer.msg('网络错误，提交失败！', {icon:2,time:3000});
            }
        });
    });
});
</script>

<?php
include './foot.php';
?>
