<?php
include("../includes/common.php");
if ($islogin == 1) {
} else {
    exit("<script language='javascript'>window.location.href='./login.php';</script>");
}
adminpermission('set', 2);

$scene = isset($_GET['scene']) ? daddslashes($_GET['scene']) : 'global';
$row = $DB->getRow("SELECT * FROM pre_mail_security WHERE scene=:scene LIMIT 1", [':scene' => $scene]);
if (!$row) exit('配置不存在');

$scene_names = ['global'=>'全局默认','register'=>'用户注册','login'=>'邮箱登录','findpwd'=>'找回密码','bind'=>'绑定邮箱','order'=>'订单通知','workorder'=>'工单通知','query'=>'订单查询'];
$is_global = ($scene == 'global');
$hideConfigBlock = (!$is_global && $row['use_global'] == 1);
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=yes">
    <title>编辑安全配置 - <?php echo $scene_names[$scene] ?? $scene;?></title>
    <link href="../assets/cdn/twitter-bootstrap/3.4.1/css/bootstrap.min.css" rel="stylesheet">
    <script src="../assets/cdn/jquery/1.12.4/jquery.min.js"></script>
    <script src="../assets/Agod/layer.js"></script>
    <link href="../assets/Agod/theme/default/layer.css" rel="stylesheet">

    <style>
        body{padding:20px 12px; margin:0; overflow-y:auto;}
        .form-group{margin-bottom:16px;}
        .row div[class*="col-xs"]{padding-left:4px;padding-right:4px;}
        .btn-block{margin-top:8px; padding:0; font-size:16px; height:46px; line-height:24px;}
        textarea{resize:vertical;}
    </style>
</head>
<body>
<form id="editForm" class="form-horizontal">
    <input type="hidden" name="scene" value="<?php echo $scene;?>">

    <?php if(!$is_global){ ?>
    <div class="form-group">
        <label class="col-sm-3 col-xs-12 control-label">配置模式</label>
        <div class="col-sm-9 col-xs-12">
            <select name="use_global" class="form-control" id="use_global">
                <option value="1"<?php echo $row['use_global']==1?' selected':'';?>>跟随全局配置</option>
                <option value="0"<?php echo $row['use_global']==0?' selected':'';?>>独立配置</option>
            </select>
            <span class="help-block">选择"跟随全局"将使用全局默认配置，选择"独立配置"可自定义本场景的安全策略</span>
        </div>
    </div>
    <?php } ?>

    <div id="configArea" class="<?php echo $hideConfigBlock ? 'hidden' : '';?>">
        <div class="form-group">
            <label class="col-sm-3 col-xs-12 control-label">发送间隔</label>
            <div class="col-sm-9 col-xs-12">
                <div class="input-group">
                    <input type="number" name="send_interval" class="form-control" value="<?php echo $row['send_interval'];?>" min="0">
                    <span class="input-group-addon">秒</span>
                </div>
            </div>
        </div>
        <div class="form-group">
            <label class="col-sm-3 col-xs-12 control-label">邮箱日限</label>
            <div class="col-sm-9 col-xs-12">
                <div class="input-group">
                    <input type="number" name="email_day_limit" class="form-control" value="<?php echo $row['email_day_limit'];?>" min="0">
                    <span class="input-group-addon">次</span>
                </div>
            </div>
        </div>
        <div class="form-group">
            <label class="col-sm-3 col-xs-12 control-label">IP日限</label>
            <div class="col-sm-9 col-xs-12">
                <div class="input-group">
                    <input type="number" name="ip_day_limit" class="form-control" value="<?php echo $row['ip_day_limit'];?>" min="0">
                    <span class="input-group-addon">次</span>
                </div>
            </div>
        </div>
        <div class="form-group">
            <label class="col-sm-3 col-xs-12 control-label">IP小时限</label>
            <div class="col-sm-9 col-xs-12">
                <div class="input-group">
                    <input type="number" name="ip_hour_limit" class="form-control" value="<?php echo $row['ip_hour_limit'];?>" min="0">
                    <span class="input-group-addon">次</span>
                </div>
            </div>
        </div>
        <div class="form-group">
            <label class="col-sm-3 col-xs-12 control-label">验证码有效期</label>
            <div class="col-sm-9 col-xs-12">
                <div class="input-group">
                    <input type="number" name="code_expire" class="form-control" value="<?php echo $row['code_expire'];?>" min="0">
                    <span class="input-group-addon">秒</span>
                </div>
            </div>
        </div>
        <div class="form-group">
            <label class="col-sm-3 col-xs-12 control-label">验证码位数</label>
            <div class="col-sm-9 col-xs-12">
                <input type="number" name="code_length" class="form-control" value="<?php echo $row['code_length'];?>" min="4" max="8">
            </div>
        </div>
        <div class="form-group">
            <label class="col-sm-3 col-xs-12 control-label">发前验证</label>
            <div class="col-sm-9 col-xs-12">
                <select name="captcha_before_send" class="form-control">
                    <option value="1"<?php echo $row['captcha_before_send']==1?' selected':'';?>>开启</option>
                    <option value="0"<?php echo $row['captcha_before_send']==0?' selected':'';?>>关闭</option>
                </select>
            </div>
        </div>
        <div class="form-group">
            <label class="col-sm-3 col-xs-12 control-label">IP黑名单检查</label>
            <div class="col-sm-9 col-xs-12">
                <select name="ip_blacklist_check" class="form-control">
                    <option value="1"<?php echo $row['ip_blacklist_check']==1?' selected':'';?>>开启</option>
                    <option value="0"<?php echo $row['ip_blacklist_check']==0?' selected':'';?>>关闭</option>
                </select>
            </div>
        </div>
        <div class="form-group">
            <label class="col-sm-3 col-xs-12 control-label">邮箱黑名单检查</label>
            <div class="col-sm-9 col-xs-12">
                <select name="email_blacklist_check" class="form-control">
                    <option value="1"<?php echo $row['email_blacklist_check']==1?' selected':'';?>>开启</option>
                    <option value="0"<?php echo $row['email_blacklist_check']==0?' selected':'';?>>关闭</option>
                </select>
            </div>
        </div>
        <div class="form-group">
            <label class="col-sm-3 col-xs-12 control-label">连续失败锁定</label>
            <div class="col-sm-9 col-xs-12">
                <div class="row">
                    <div class="col-xs-6">
                        <div class="input-group">
                            <input type="number" name="max_fail_per_ip" class="form-control" value="<?php echo $row['max_fail_per_ip'];?>" min="0">
                            <span class="input-group-addon">次</span>
                        </div>
                    </div>
                    <div class="col-xs-6">
                        <div class="input-group">
                            <input type="number" name="lock_duration" class="form-control" value="<?php echo $row['lock_duration'];?>" min="0">
                            <span class="input-group-addon">秒</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="form-group">
            <label class="col-sm-3 col-xs-12 control-label">夜间模式</label>
            <div class="col-sm-9 col-xs-12">
                <div class="row">
                    <div class="col-xs-4">
                        <input type="number" name="night_mode_start" class="form-control" value="<?php echo $row['night_mode_start'];?>" min="0" max="23" placeholder="开始小时">
                    </div>
                    <div class="col-xs-4">
                        <input type="number" name="night_mode_end" class="form-control" value="<?php echo $row['night_mode_end'];?>" min="0" max="23" placeholder="结束小时">
                    </div>
                    <div class="col-xs-4">
                        <div class="input-group">
                            <input type="number" name="night_limit" class="form-control" value="<?php echo $row['night_limit'];?>" min="0">
                            <span class="input-group-addon">次</span>
                        </div>
                    </div>
                </div>
                <span class="help-block">开始和结束小时填0表示关闭夜间模式</span>
            </div>
        </div>
        <div class="form-group">
            <label class="col-sm-3 col-xs-12 control-label">地区限制</label>
            <div class="col-sm-9 col-xs-12">
                <select name="region_limit" class="form-control">
                    <option value="1"<?php echo $row['region_limit']==1?' selected':'';?>>开启</option>
                    <option value="0"<?php echo $row['region_limit']==0?' selected':'';?>>关闭</option>
                </select>
            </div>
        </div>
        <div class="form-group">
            <label class="col-sm-3 col-xs-12 control-label">允许地区</label>
            <div class="col-sm-9 col-xs-12">
                <textarea name="region_allow" class="form-control" rows="2" placeholder='JSON格式 ["北京","上海"]'><?php echo htmlspecialchars($row['region_allow'] ?? '');?></textarea>
            </div>
        </div>
        <div class="form-group">
            <label class="col-sm-3 col-xs-12 control-label">禁止地区</label>
            <div class="col-sm-9 col-xs-12">
                <textarea name="region_deny" class="form-control" rows="2" placeholder='JSON格式 ["国外"]'><?php echo htmlspecialchars($row['region_deny'] ?? '');?></textarea>
            </div>
        </div>
    </div>

    <!-- 方案B美化按钮：上下堆叠、统一高度、文字居中、保留原位置 -->
    <div class="form-group">
        <div class="col-sm-offset-3 col-sm-9 col-xs-12">
            <button type="button" id="saveBtn" class="btn btn-primary btn-block" style="height:46px;line-height:24px;padding:0;font-size:16px;border-radius:8px;background:#2385bb;border-color:#1e73a2;">保存配置</button>
            <button type="button" class="btn btn-default btn-block" onclick="parent.layer.closeAll();" style="height:46px;line-height:24px;padding:0;font-size:16px;border-radius:8px;margin-top:10px;">取消</button>
        </div>
    </div>
</form>
<script>
$('#use_global').on('change', function(){
    let val = $(this).val();
    if(val == '1'){
        $('#configArea').addClass('hidden');
    }else{
        $('#configArea').removeClass('hidden');
    }
});

$(document).on('click','#saveBtn',function(){
    var btn = $(this);
    btn.prop('disabled', true).text('保存中...');
    $.ajax({
        type: 'POST',
        url: 'ajax.php?act=mailSecuritySave',
        data: $('#editForm').serialize(),
        dataType: 'json',
        success: function(data){
            btn.prop('disabled', false).text('保存配置');
            layer.alert(data.msg, function(){
                parent.location.reload();
            });
        },
        error: function(){
            btn.prop('disabled', false).text('保存配置');
            layer.msg('请求失败，请刷新重试');
        }
    });
});
</script>
</body>
</html>