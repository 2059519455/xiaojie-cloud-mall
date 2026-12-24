<?php
$is_defend=true;
require '../includes/common.php';
if($islogin2!=1) exit("<script>window.location.href='./login.php';</script>");

error_reporting(0);
ini_set('display_errors', '0');

$title = '余额详情';

$transfer_conf = [];
$rs = $DB->query("SELECT `k`, `v` FROM `shua_config_transfer` WHERE `k` IN ('transfer_enabled','transfer_rate','transfer_min','transfer_max','transfer_daily_limit')");
while ($row = $rs->fetch()) {
    $transfer_conf[$row['k']] = $row['v'];
}

$transfer_enabled = intval($transfer_conf['transfer_enabled'] ?? 0);
$transfer_rate = floatval($transfer_conf['transfer_rate'] ?? 2.00);
$transfer_min = floatval($transfer_conf['transfer_min'] ?? 1.00);
$transfer_max = floatval($transfer_conf['transfer_max'] ?? 1000.00);
$transfer_daily_limit = floatval($transfer_conf['transfer_daily_limit'] ?? 5000.00);

if(isset($_GET['check']) && isset($_GET['zid'])){
    header('Content-Type: application/json; charset=UTF-8');
    $zid = intval($_GET['zid']);
    $row = $DB->getRow("SELECT zid, user FROM shua_site WHERE zid = ? LIMIT 1", [$zid]);
    if(!$row) exit(json_encode(['code'=>-1, 'msg'=>'用户不存在']));
    if($row['zid'] == $userrow['zid']) exit(json_encode(['code'=>-1, 'msg'=>'不能转给自己']));
    exit(json_encode(['code'=>0, 'user'=>$row['user']]));
}

if($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['act']) && $_POST['act'] == 'userTransfer'){
    header('Content-Type: application/json; charset=UTF-8');

    $targetId   = intval($_POST['targetId'] ?? 0);
    $amount     = floatval($_POST['amount'] ?? 0);
    $payPassword= $_POST['payPassword'] ?? '';
    $memo       = substr(trim($_POST['memo'] ?? ''), 0, 50);

    if (!$transfer_enabled) {
        exit(json_encode(['code' => -1, 'msg' => '转账功能已关闭']));
    }

    if ($targetId <= 0 || $amount <= 0) {
        exit(json_encode(['code' => -1, 'msg' => '参数错误']));
    }

    if ($amount < $transfer_min) {
        exit(json_encode(['code' => -1, 'msg' => "单笔最低转账 {$transfer_min} 元"]));
    }
    if ($amount > $transfer_max) {
        exit(json_encode(['code' => -1, 'msg' => "单笔最高只能转账 {$transfer_max} 元"]));
    }

    $fee = round($amount * $transfer_rate / 100, 2);
    $totalDeduction = $amount + $fee;

    if($payPassword !== $userrow['pwd']){
        exit(json_encode(['code' => -1, 'msg' => '登录密码错误']));
    }

    $targetRow = $DB->getRow("SELECT zid, user, rmb FROM shua_site WHERE zid = ? LIMIT 1", [$targetId]);
    if (!$targetRow) {
        exit(json_encode(['code' => -1, 'msg' => '目标用户不存在']));
    }

    if ($targetRow['zid'] == $userrow['zid']) {
        exit(json_encode(['code' => -1, 'msg' => '不能给自己转账']));
    }

    $DB->beginTransaction();
    try {
        // 行锁锁定转出账户，事务内读取实时余额，杜绝并发超支与 check-then-act 竞态
        $lockRow = $DB->getRow("SELECT rmb FROM shua_site WHERE zid = ? FOR UPDATE", [$userrow['zid']]);
        if (!$lockRow || floatval($lockRow['rmb']) < $totalDeduction) {
            $DB->rollBack();
            exit(json_encode(['code' => -1, 'msg' => '余额不足，需支付：' . number_format($totalDeduction, 2) . ' 元']));
        }

        // 事务内重新计算当日累计，防止并发请求同时绕过每日限额
        $todayStart = date("Y-m-d") . ' 00:00:00';
        $dailySum = $DB->getColumn("SELECT COALESCE(SUM(amount), 0) FROM shua_transfer WHERE transfer_id = ? AND addtime >= ?", [$userrow['zid'], $todayStart]);
        if ($dailySum + $amount > $transfer_daily_limit) {
            $DB->rollBack();
            $remain = max(0, $transfer_daily_limit - $dailySum);
            exit(json_encode(['code' => -1, 'msg' => '今日转账已达上限，剩余可用额度：' . number_format($remain, 2) . ' 元']));
        }

        // 原子扣款：带 rmb>=扣款额 条件，双保险；受影响行数不为 1 则拒绝
        $deduct = $DB->execRows("UPDATE shua_site SET rmb = rmb - ? WHERE zid = ? AND rmb >= ?", [$totalDeduction, $userrow['zid'], $totalDeduction]);
        if ($deduct !== 1) {
            $DB->rollBack();
            exit(json_encode(['code' => -1, 'msg' => '余额不足或数据异常，请重试']));
        }
        $DB->exec("UPDATE shua_site SET rmb = rmb + ? WHERE zid = ?", [$amount, $targetRow['zid']]);
        
        $DB->exec("INSERT INTO shua_transfer (transfer_id, receive_id, transfer_user, receive_user, amount, fee, memo, addtime) 
                   VALUES (?, ?, ?, ?, ?, ?, ?, NOW())", [
            $userrow['zid'],
            $targetRow['zid'],
            $userrow['user'],
            $targetRow['user'],
            $amount,
            $fee,
            $memo
        ]);

        $DB->exec("INSERT INTO shua_points(zid,action,point,bz,addtime) VALUES(?,?,?,?,NOW())", 
            [$userrow['zid'], '转账', '-'.$amount, "转给{$targetRow['user']}(ID{$targetRow['zid']})".($memo?" - {$memo}":'')]);
        
        if($fee > 0){
            $DB->exec("INSERT INTO shua_points(zid,action,point,bz,addtime) VALUES(?,?,?,?,NOW())", 
                [$userrow['zid'], '手续费', '-'.$fee, '转账手续费']);
        }
        
        $DB->exec("INSERT INTO shua_points(zid,action,point,bz,addtime) VALUES(?,?,?,?,NOW())", 
            [$targetRow['zid'], '转账收入', '+'.$amount, "来自{$userrow['user']}(ID{$userrow['zid']})".($memo?" - {$memo}":'')]);

        $DB->commit();
        exit(json_encode([
            'code' => 0,
            'msg' => '转账成功！对方已收到 ' . number_format($amount, 2) . ' 元'
        ]));

    } catch (Exception $e) {
        $DB->rollBack();
        exit(json_encode(['code' => -1, 'msg' => '系统繁忙，请稍后再试']));
    }
}

$records = $DB->query("SELECT * FROM shua_points WHERE zid = ? ORDER BY id DESC LIMIT 10", [$userrow['zid']]);

include 'head.php';
?>

<style>
:root{--primary-color:#3482FF;--primary-light:#EAF2FF;--primary-dark:#1D6FE5;--success-color:#06D6A0;--danger-color:#FF6B6B;--warning-color:#FFD166;}
body{background:#f5f5f5;margin:0;padding:0;}
.balance-box{background:linear-gradient(135deg,var(--primary-color),var(--primary-dark));border-radius:12px;padding:30px 20px;text-align:center;color:white;margin:15px;box-shadow:0 4px 12px rgba(52,130,255,0.3);}
.balance-num{font-size:36px;font-weight:bold;margin:10px 0;}
.balance-actions{display:flex;flex-direction:row;gap:12px;justify-content:center;margin-top:20px;}
.balance-btn{flex:1;max-width:120px;padding:12px;border-radius:8px;border:none;background:rgba(255,255,255,0.2);color:white;font-size:14px;font-weight:500;cursor:pointer;text-decoration:none;display:flex;align-items:center;justify-content:center;gap:6px;}
.balance-btn:hover{background:rgba(255,255,255,0.3);color:white;text-decoration:none;}
.panel{background:#fff;border-radius:12px;padding:20px;margin:15px;box-shadow:0 2px 8px rgba(0,0,0,0.05);}
.panel-title{font-size:16px;font-weight:600;margin-bottom:20px;display:flex;align-items:center;gap:8px;color:#333;}
.panel-title i{color:var(--primary-color);}
.input-group{margin-bottom:15px;width:100%;display:block;}
.input-group label{display:block;margin-bottom:5px;color:#666;font-size:14px;font-weight:500;}
.input-group input{width:100%;padding:12px 16px;border:2px solid #e0e0e0;border-radius:8px;font-size:14px;box-sizing:border-box;-webkit-box-sizing:border-box;display:block;}
.input-group input:focus{border-color:var(--primary-color);outline:none;}
.input-group input.ok{border-color:var(--success-color);background:#f0fff9;}
.input-group input.err{border-color:var(--danger-color);background:#fff5f5;}
.calc-info{background:#f0f7ff;padding:15px;border-radius:8px;margin:15px 0;display:none;}
.calc-row{display:flex;justify-content:space-between;margin-bottom:8px;font-size:14px;}
.calc-total{border-top:1px solid #ddd;padding-top:8px;margin-top:8px;color:var(--danger-color);font-weight:bold;font-size:16px;}
.btn-main{width:100%;padding:14px;background:var(--primary-color);color:#fff;border:none;border-radius:8px;font-size:16px;cursor:pointer;margin-top:10px;display:block;}
.btn-main:hover{background:var(--primary-dark);}
.btn-main:disabled{background:#ccc;cursor:not-allowed;}
.record-item{padding:15px 0;border-bottom:1px solid #eee;display:flex;justify-content:space-between;align-items:center;}
.record-item:last-child{border-bottom:none;}
.record-left{flex:1;min-width:0;}
.record-type{font-weight:600;color:#333;margin-bottom:4px;}
.record-bz{font-size:12px;color:#999;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.record-time{font-size:12px;color:#bbb;margin-top:2px;}
.record-amount{font-weight:bold;font-size:15px;margin-left:10px;}
.text-red{color:var(--danger-color);}
.text-green{color:var(--success-color);}
.tip-box{background:#fff3cd;border-left:4px solid var(--warning-color);padding:12px;margin-bottom:15px;font-size:13px;color:#856404;border-radius:0 8px 8px 0;}
.empty-tip{text-align:center;padding:40px;color:#999;}
.view-all{text-align:center;margin-top:15px;padding-top:15px;border-top:1px solid #eee;}
.view-all a{color:var(--primary-color);text-decoration:none;}
</style>

<div class="balance-box">
    <div style="font-size:14px;opacity:0.9;">当前余额</div>
    <div class="balance-num">¥<?php echo number_format($userrow['rmb'],2); ?></div>
    <div class="balance-actions">
        <a href="recharge.php" class="balance-btn"><i class="fa fa-plus"></i> 充值</a>
        <a href="tx.php" class="balance-btn"><i class="fa fa-minus"></i> 提现</a>
    </div>
</div>

<div class="panel">
    <div class="panel-title"><i class="fa fa-exchange"></i> 转账给好友</div>
    
    <?php if($transfer_enabled): ?>
    <div class="tip-box">
        <i class="fa fa-info-circle"></i> 手续费率<?php echo $transfer_rate; ?>%，单笔限额<?php echo $transfer_min; ?>~<?php echo $transfer_max; ?>元
    </div>

    <form id="transferForm" onsubmit="return false;">
        <div class="input-group">
            <label>对方用户ID（ZID）</label>
            <input type="number" name="targetId" id="toZid" placeholder="输入对方ZID" onblur="checkUser()">
        </div>
        
        <div class="input-group">
            <label>转账金额（元）</label>
            <input type="text" name="amount" id="amount" placeholder="0.00" oninput="calc()" onkeypress="return !isNaN(Number(this.value+event.key))&&event.key!=='-'">
        </div>
        
        <div class="calc-info" id="calcbox">
            <div class="calc-row"><span>转账金额</span><span id="calcAmount">0.00元</span></div>
            <div class="calc-row"><span>手续费(<?php echo $transfer_rate; ?>%)</span><span id="fee">0.00元</span></div>
            <div class="calc-total"><span>实际扣除</span><span id="total">0.00元</span></div>
        </div>
        
        <div class="input-group">
            <label>备注（可选）</label>
            <input type="text" name="memo" id="memo" placeholder="转账备注" maxlength="50">
        </div>
        
        <div class="input-group">
            <label>登录密码</label>
            <input type="password" name="payPassword" id="password" placeholder="输入密码">
        </div>
        
        <button type="button" class="btn-main" id="btn" onclick="doTransfer()">
            <i class="fa fa-paper-plane"></i> 确认转账
        </button>
    </form>
    <?php else: ?>
    <div class="empty-tip">
        <i class="fa fa-ban fa-3x" style="margin-bottom:10px;opacity:0.3;"></i>
        <div>转账功能已关闭</div>
    </div>
    <?php endif; ?>
</div>

<div class="panel">
    <div class="panel-title"><i class="fa fa-list"></i> 最近收支明细</div>
    
    <?php 
    $has = false;
    $income_types = ['充值','提成','奖励','退款','转账收入'];
    while($r = $records->fetch()):
        $has = true;
        $is_in = in_array($r['action'], $income_types);
        $color = $is_in ? 'text-green' : 'text-red';
        $sign = $is_in ? '+' : '';
    ?>
    <div class="record-item">
        <div class="record-left">
            <div class="record-type"><?php echo $r['action']; ?></div>
            <div class="record-bz" title="<?php echo htmlspecialchars($r['bz']); ?>"><?php echo htmlspecialchars($r['bz']); ?></div>
            <div class="record-time"><?php echo $r['addtime']; ?></div>
        </div>
        <div class="record-amount <?php echo $color; ?>"><?php echo $sign.$r['point']; ?>元</div>
    </div>
    <?php endwhile; ?>
    
    <?php if(!$has): ?>
    <div class="empty-tip">暂无收支记录</div>
    <?php else: ?>
    <div class="view-all">
        <a href="record.php">查看全部记录 <i class="fa fa-angle-right"></i></a>
    </div>
    <?php endif; ?>
</div>

<script src="https://lf3-cdn-tos.bytecdntp.com/cdn/jquery/3.6.0/jquery.min.js"></script>
<script src="https://lf3-cdn-tos.bytecdntp.com/cdn/layer/3.5.1/layer.js"></script>

<script>
// 严格限制输入：只允许数字和小数点，完全禁止 e/E 和其他所有符号
function restrictInput(e) {
    var key = e.which || e.keyCode;
    var char = String.fromCharCode(key);
    
    // 允许：退格(8)、删除(46)、Tab(9)、方向键(37-40)、Home(36)、End(35)
    if ([8, 46, 9, 35, 36, 37, 38, 39, 40].includes(key)) {
        return true;
    }
    
    // 只允许数字(48-57)和小数点(46->'.')
    // keyCode 46 是 Delete 键，这里需要判断 char
    if (char === '.') {
        // 检查是否已有小数点
        var val = e.target.value;
        if (val.indexOf('.') !== -1) {
            e.preventDefault();
            return false;
        }
        return true;
    }
    
    // 必须是数字
    if (key >= 48 && key <= 57) {
        return true;
    }
    
    // 阻止其他所有字符（包括 e, E, +, - 等）
    e.preventDefault();
    return false;
}

// 粘贴时过滤
function filterPaste(e) {
    e.preventDefault();
    var pasted = (e.clipboardData || window.clipboardData).getData('text');
    // 只保留数字和小数点，且只能有一个小数点
    var filtered = pasted.replace(/[^0-9.]/g, '');
    var parts = filtered.split('.');
    if (parts.length > 2) {
        filtered = parts[0] + '.' + parts.slice(1).join('');
    }
    // 插入到光标位置
    var input = e.target;
    var start = input.selectionStart;
    var end = input.selectionEnd;
    var val = input.value;
    input.value = val.substring(0, start) + filtered + val.substring(end);
    // 触发计算
    if (input.id === 'amount') calc();
}

// 实时过滤（防止通过输入法或其他方式输入非法字符）
function realtimeFilter(e) {
    var val = e.target.value;
    var filtered = val.replace(/[^0-9.]/g, '');
    // 处理多个小数点
    var parts = filtered.split('.');
    if (parts.length > 2) {
        filtered = parts[0] + '.' + parts.slice(1).join('');
    }
    if (val !== filtered) {
        e.target.value = filtered;
    }
}

// 绑定事件
$('#toZid').on('keypress', restrictInput).on('paste', filterPaste);

$('#amount')
    .on('keypress', restrictInput)
    .on('keydown', function(e) {
        // 额外阻止 e/E 键（防止某些浏览器 keypress 不触发的情况）
        if (e.key === 'e' || e.key === 'E' || e.keyCode === 69) {
            e.preventDefault();
            return false;
        }
    })
    .on('paste', filterPaste)
    .on('input', realtimeFilter);

// 原有函数保持不变...
function checkUser(){
    var id = $('#toZid').val();
    if(!id) return;
    
    $.ajax({
        type: "GET",
        url: "?check=1&zid=" + id,
        dataType: "json",
        success: function(data) {
            if(data.code == 0){
                $('#toZid').removeClass('err').addClass('ok');
                layer.msg('用户：' + data.user, {icon: 1, time: 1000});
            }else{
                layer.alert(data.msg, {icon: 2});
                $('#toZid').removeClass('ok').addClass('err').val('').focus();
            }
        },
        error: function(){
            layer.alert('网络错误', {icon: 2});
        }
    });
}

function calc(){
    var m = parseFloat($('#amount').val()) || 0;
    var rate = <?php echo $transfer_rate; ?>;
    if(m > 0){
        var fee = (m * rate / 100).toFixed(2);
        var total = (m + parseFloat(fee)).toFixed(2);
        $('#calcAmount').text(m.toFixed(2)+'元');
        $('#fee').text(fee+'元');
        $('#total').text(total+'元');
        $('#calcbox').show();
    }else{
        $('#calcbox').hide();
    }
}

function doTransfer(){
    var targetId = $('#toZid').val().trim();
    var money = $('#amount').val().trim();
    var memo = $('#memo').val().trim();
    var pwd = $('#password').val();
    
    if(!targetId){ layer.msg('请输入对方ID', {icon: 2}); return; }
    if(!money || money <= 0){ layer.msg('请输入金额', {icon: 2}); return; }
    if(!pwd){ layer.msg('请输入密码', {icon: 2}); return; }
    if($('#toZid').hasClass('err')){ layer.msg('对方ID无效', {icon: 2}); return; }
    
    var fee = (parseFloat(money)*<?php echo $transfer_rate; ?>/100).toFixed(2);
    var total = (parseFloat(money)+parseFloat(fee)).toFixed(2);
    
    var confirmHtml = '<div style="text-align:left;line-height:2;">' +
        '<p><strong>对方ID：</strong>' + targetId + '</p>' +
        '<p><strong>转账金额：</strong>' + money + '元</p>' +
        '<p><strong>手续费：</strong>' + fee + '元</p>' +
        '<p style="color:#FF6B6B;"><strong>实际扣除：</strong>' + total + '元</p>' +
        '</div>';
    
    layer.confirm(confirmHtml, {
        title: '确认转账',
        btn: ['确认转账', '取消'],
        area: ['360px', 'auto']
    }, function(index){
        layer.close(index);
        executeTransfer();
    });
}

function executeTransfer(){
    $('#btn').prop('disabled', true).text('处理中...');
    
    $.ajax({
        type: "POST",
        url: "",
        data: {
            act: 'userTransfer',
            targetId: $('#toZid').val(),
            amount: $('#amount').val(),
            memo: $('#memo').val(),
            payPassword: $('#password').val()
        },
        dataType: "json",
        success: function(data) {
            if(data.code == 0){
                layer.msg(data.msg, {icon: 1, time: 2000}, function(){
                    location.reload();
                });
            }else{
                layer.alert(data.msg, {icon: 2});
                $('#btn').prop('disabled', false).html('<i class="fa fa-paper-plane"></i> 确认转账');
            }
        },
        error: function(){
            layer.alert('网络错误', {icon: 2});
            $('#btn').prop('disabled', false).html('<i class="fa fa-paper-plane"></i> 确认转账');
        }
    });
}
</script>

<?php include 'foot.php'; ?>
