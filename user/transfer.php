<?php
include("../includes/common.php");
$title='用户转账';
include './head.php';
if($islogin2==1){}else exit("<script language='javascript'>window.location.href='./login.php?back=transfer';</script>");

// 从独立配置表读取
$transfer_config = $DB->getAll("SELECT * FROM shua_config_transfer");
$conf_transfer = array();
foreach($transfer_config as $row){
    $conf_transfer[$row['k']] = $row['v'];
}

$transfer_enabled = $conf_transfer['transfer_enabled'] ?? 0;
$transfer_rate = $conf_transfer['transfer_rate'] ?? 0;
$transfer_min = $conf_transfer['transfer_min'] ?? 1;
$transfer_max = $conf_transfer['transfer_max'] ?? 1000;
$transfer_daily_limit = $conf_transfer['transfer_daily_limit'] ?? 5000;
?>
<link rel="stylesheet" href="./public/css/blue_theme.css">
<style>
.transfer-calculator {
    background: #e8f4f8;
    padding: 12px;
    border-radius: 4px;
    margin: 10px 0;
    border-left: 4px solid #17a2b8;
}
.transfer-rate-info {
    font-size: 14px;
    color: #856404;
    background: #fff3cd;
    padding: 8px;
    border-radius: 4px;
    margin-bottom: 15px;
}
.form-group { margin-bottom: 20px; }
.help-text { font-size: 12px; color: #6c757d; margin-top: 5px; }
.amount-display { font-size: 18px; font-weight: bold; color: #28a745; }
.amount-fee { color: #dc3545; }
</style>

<div class="wrapper">
<div class="col-md-6">
<div class="panel panel-default">
    <div class="panel-heading font-bold">
        <i class="fa fa-exchange"></i> 用户转账
    </div>
    <div class="panel-body">
        <?php if($transfer_enabled != 1){ ?>
            <div class="alert alert-danger text-center">
                <i class="fa fa-warning"></i> 当前转账功能已关闭
            </div>
        <?php }else{ ?>
            <div class="transfer-rate-info">
                <i class="fa fa-info-circle"></i> 转账手续费率：<strong><?php echo $transfer_rate; ?>%</strong><br>
                <small>最低转账：<strong><?php echo $transfer_min; ?>元</strong> | 单笔上限：<strong><?php echo $transfer_max; ?>元</strong> | 每日限额：<strong><?php echo $transfer_daily_limit; ?>元</strong></small>
            </div>
            
            <div class="alert alert-info text-center">
                <b>我的余额：<span style="font-size:16px; color:#FF6133;"><?php echo $userrow['rmb']?></span> 元</b>
            </div>
            
            <form id="transferForm">
            <div class="form-group">
    <label for="targetUser">对方用户名：</label>
    <input type="text" class="form-control" id="targetUser" name="targetUser" autocomplete="off" placeholder="请输入对方用户名" required>
    <div class="help-text">输入对方登录用户名</div>
    <div id="userQueryResult" class="text-muted small mt-1" style="min-height:18px;"></div>
</div>

<div class="form-group">
    <label for="targetId">对方用户ID（可选）：</label>
    <input type="text" class="form-control" id="targetId" name="targetId" autocomplete="off" placeholder="用于确认身份">
    <div class="help-text">防止转错账号</div>
    <div id="idQueryResult" class="text-muted small mt-1" style="min-height:18px;"></div>
</div>
                
                <div class="form-group">
                    <label for="transferAmount">转账金额：</label>
                    <input type="number" 
                           class="form-control" 
                           id="transferAmount" 
                           name="transferAmount" 
                           autocomplete="off" 
                           placeholder="输入金额（如 33.00）" 
                           oninput="calculateTransfer()" 
                           min="<?php echo $transfer_min; ?>" 
                           max="<?php echo $transfer_max; ?>" 
                           step="0.01" 
                           required>
                    <div class="help-text">范围：<?php echo $transfer_min; ?>-<?php echo $transfer_max; ?>元</div>
                </div>
                
                <div class="transfer-calculator" id="transferCalc" style="display:none;">
                    <div class="row">
                        <div class="col-xs-6 text-right">手续费：</div>
                        <div class="col-xs-6 amount-fee" id="transferFee">0.00元</div>
                    </div>
                    <div class="row">
                        <div class="col-xs-6 text-right">实际扣除：</div>
                        <div class="col-xs-6 amount-display" id="totalDeduction">0.00元</div>
                    </div>
                    <div class="row">
                        <div class="col-xs-6 text-right">对方到账：</div>
                        <div class="col-xs-6 amount-display" id="actualArrival">0.00元</div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="payPassword">登录密码：</label>
                    <input type="password" class="form-control" id="payPassword" name="payPassword" autocomplete="off" placeholder="请输入登录密码" required>
                </div>
                
                <div class="form-group">
                    <label for="transferMemo">备注（可选）：</label>
                    <input type="text" class="form-control" id="transferMemo" name="transferMemo" autocomplete="off" placeholder="给对方的留言" maxlength="50">
                </div>
                
                <hr>
                <button type="submit" class="btn btn-success btn-block">
                    <i class="fa fa-check"></i> 确认转账
                </button>
                <button type="reset" class="btn btn-default btn-block">
                    <i class="fa fa-refresh"></i> 重置表单
                </button>
            </form>
        <?php } ?>
    </div>
</div>
</div>

<div class="col-md-6">
    <div class="panel panel-default">
        <div class="panel-heading font-bold">
            <i class="fa fa-list-alt"></i> 转账记录
        </div>
        <div class="panel-body">
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>时间</th>
                            <th>对方账号</th>
                            <th>金额</th>
                            <th>手续费</th>
                            <th>状态</th>
                        </tr>
                    </thead>
                    <tbody>
<?php
$flag=false;
$rs=$DB->query("SELECT t.*, s.user as target_user FROM shua_transfer t LEFT JOIN shua_site s ON t.receive_id=s.zid WHERE t.transfer_id='{$userrow['zid']}' ORDER BY t.id DESC LIMIT 10");
while($res = $rs->fetch())
{
    $flag=true;
    echo '<tr><td>'.$res['addtime'].'</td><td>'.$res['target_user'].'</td><td><font color="green">-'.$res['amount'].'元</font></td><td>'.$res['fee'].'元</td><td><font color="green">成功</font></td></tr>';
}
if(!$flag)echo '<tr><td colspan="99">暂无转账记录</td></tr>';
?>
                    </tbody>
                </table>
            </div>
            <div class="text-center">
            <a href="transfer_history.php" class="btn btn-xs btn-primary">转账记录</a>
            </div>
        </div>
    </div>
</div>
</div>

<?php include './foot.php';?>
<script src="<?php echo $cdnpublic?>layer/2.3/layer.js"></script>
<script src="<?php echo $cdnpublic?>clipboard.js/1.7.1/clipboard.min.js"></script>
<script src="<?php echo $cdnpublic?>toastr.js/latest/toastr.min.js"></script>
<script>
// 实时计算手续费
function calculateTransfer() {
    var amount = parseFloat($("#transferAmount").val());
    var rate = <?php echo $transfer_rate; ?>;
    var calcDiv = document.getElementById('transferCalc');
    
    if (!isNaN(amount) && amount > 0) {
        var fee = amount * (rate / 100);
        $("#transferFee").text(fee.toFixed(2) + '元');
        $("#totalDeduction").text((amount + fee).toFixed(2) + '元');
        $("#actualArrival").text(amount.toFixed(2) + '元');
        calcDiv.style.display = 'block';
    } else {
        calcDiv.style.display = 'none';
    }
}

// 节流函数（500ms 内只发一次请求）
function throttle(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// 清空提示
function clearUserResult() { $('#userQueryResult').html(''); }
function clearIdResult() { $('#idQueryResult').html(''); }

// 查询并显示结果
const queryAndShow = throttle(function(value, type, targetEl) {
    if (!value.trim()) {
        $(targetEl).html('');
        return;
    }
    $.getJSON('ajax_get_user.php', { q: value, type: type })
        .done(function(res) {
            if (res.code === 0 && res.data) {
                if (type === 'user') {
                    $(targetEl).html(`<i class="fa fa-check text-success"></i> 匹配用户ID：<strong>${res.data.zid}</strong>`);
                                } else if (type === 'id') {
                    $(targetEl).html(`<i class="fa fa-check text-success"></i> 匹配用户名：<strong>${res.data.user}</strong>`);
                }
            } else {
                $(targetEl).html('<i class="fa fa-times text-danger"></i> 未找到该用户');
            }
        })
        .fail(function() {
            $(targetEl).html('<i class="fa fa-exclamation-triangle text-warning"></i> 查询失败');
        });
}, 500);

// 绑定输入事件
$(document).ready(function(){
    $('#targetUser').on('input', function() {
        const val = $(this).val().trim();
        if (val) {
            queryAndShow(val, 'user', '#userQueryResult');
        } else {
            clearUserResult();
        }
    });

    $('#targetId').on('input', function() {
        const val = $(this).val().trim();
        if (val) {
            queryAndShow(val, 'id', '#idQueryResult');
        } else {
            clearIdResult();
        }
    });
});

// 表单提交
$(document).ready(function(){
    $("#transferForm").submit(function(e){
        e.preventDefault();
        
        var targetUser = $("#targetUser").val();
        var targetId = $("#targetId").val();
        var amount = $("#transferAmount").val();
        var payPassword = $("#payPassword").val();
        var memo = $("#transferMemo").val();
        
        // 验证
        if(!targetUser || !amount || !payPassword){
            layer.alert('请填写所有必填项'); return;
        }
        if(amount < <?php echo $transfer_min; ?>){
            layer.alert('金额不能低于最低限制'); return;
        }
        
        // 计算显示金额（用于弹窗）
        var totalDeduction = (parseFloat(amount) + parseFloat(amount * <?php echo $transfer_rate; ?>/100)).toFixed(2);
        
        // 确认提示（保留你要求的弹窗）
        layer.confirm('确认转账给 ' + targetUser + ' ?<br>实际到账金额: ' + totalDeduction + '元', {
            title: '转账确认',
            btn: ['确认', '取消']
        }, function(){
            var load = layer.load(2, {shade:[0.3,'#fff']});
            
            $.ajax({
                url: "ajax_transfer.php",
                type: "POST",
                data: {
                    act: 'userTransfer',          
                    targetUser: targetUser,
                    targetId: targetId,
                    amount: amount,
                    payPassword: payPassword,
                    memo: memo
                },
                dataType: 'json',
                success: function(data){
                    layer.close(load);
                    if(data.code == 0){
                        layer.alert(data.msg, {icon:1}, function(){location.reload();});
                    }else{
                        layer.alert(data.msg, {icon:2});
                    }
                },
                error: function(xhr){
                    layer.close(load);
                    layer.alert('请求失败: ' + xhr.status + ' ' + xhr.responseText.substring(0,100), {icon:2});
                }
            });
        });
    });
});
</script>
