<?php
include("../includes/common.php");
$title = "邮件安全配置";
include "./head.php";
if ($islogin == 1) {
} else {
    exit("<script language='javascript'>window.location.href='./login.php';</script>");
}
adminpermission('set', 1);
?>
<style>
html,body{height:100%;margin:0;}
.main-container{min-height:100vh;}
</style>
<div class="col-xs-12 col-sm-10 col-lg-8 center-block main-container" style="float: none;">
    <div class="block">
        <div class="block-title"><h2>邮件安全配置</h2></div>
        <div class="table-responsive">
            <table class="table table-striped">
                <thead><tr>
                    <th>场景</th>
                    <th>模式</th>
                    <th>发送间隔</th>
                    <th>邮箱日限</th>
                    <th>IP日限</th>
                    <th>IP小时限</th>
                    <th>验证码有效期</th>
                    <th>验证码位数</th>
                    <th>发前验证</th>
                    <th>IP黑名单</th>
                    <th>邮箱黑名单</th>
                    <th>连续失败锁定</th>
                    <th>夜间模式</th>
                    <th>地区限制</th>
                    <th>操作</th>
                </tr></thead>
                <tbody>
                <?php
                $rs = $DB->query("SELECT * FROM pre_mail_security ORDER BY id ASC");
                while($row = $rs->fetch()){
                    $scene_names = ['global'=>'全局默认','register'=>'用户注册','login'=>'邮箱登录','findpwd'=>'找回密码','bind'=>'绑定邮箱','order'=>'订单通知','workorder'=>'工单通知','query'=>'订单查询'];
                    if($row['scene'] == 'global'){
                        $mode_label = '<span class="label label-primary">全局配置</span>';
                    }elseif($row['use_global'] == 1){
                        $mode_label = '<span class="label label-warning">跟随全局</span>';
                    }else{
                        $mode_label = '<span class="label label-success">独立配置</span>';
                    }
                ?>
                <tr>
                    <td><span class="label label-primary"><?php echo $scene_names[$row['scene']] ?? $row['scene'];?></span></td>
                    <td><?php echo $mode_label;?></td>
                    <td><?php echo $row['send_interval'];?>秒</td>
                    <td><?php echo $row['email_day_limit'];?>次</td>
                    <td><?php echo $row['ip_day_limit'];?>次</td>
                    <td><?php echo $row['ip_hour_limit'];?>次</td>
                    <td><?php echo $row['code_expire'];?>秒</td>
                    <td><?php echo $row['code_length'];?>位</td>
                    <td><?php echo $row['captcha_before_send']==1?'<span class="label label-success">是</span>':'<span class="label label-default">否</span>';?></td>
                    <td><?php echo $row['ip_blacklist_check']==1?'<span class="label label-success">是</span>':'<span class="label label-default">否</span>';?></td>
                    <td><?php echo $row['email_blacklist_check']==1?'<span class="label label-success">是</span>':'<span class="label label-default">否</span>';?></td>
                    <td><?php echo $row['max_fail_per_ip'];?>次/<?php echo ceil($row['lock_duration']/60);?>分钟</td>
                    <td><?php echo $row['night_mode_start']>0? $row['night_mode_start'].':00-'.$row['night_mode_end'].':00 ('.$row['night_limit'].'次)':'关闭';?></td>
                    <td><?php echo $row['region_limit']==1?'<span class="label label-success">开启</span>':'<span class="label label-default">关闭</span>';?></td>
                    <td><a href="javascript:editSecurity('<?php echo $row['scene'];?>')" class="btn btn-xs btn-info">编辑</a></td>
                </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="../assets/cdn/jquery/1.12.4/jquery.min.js"></script>

<script>
function editSecurity(scene){
    var screenWidth = $(window).width();
    var screenHeight = $(window).height();
    var popupWidth = screenWidth < 768 ? "96%" : "720px";
    // 手机弹窗高度占屏幕85%，电脑auto自适应，彻底解决固定高度裁切
    var popupHeight = screenWidth < 768 ? (screenHeight * 0.85) + "px" : "auto";
    layer.open({
        type: 2,
        title: '编辑安全配置',
        shadeClose: true,
        area: [popupWidth, popupHeight],
        maxmin: true,
        scrollbar: true, // 弹窗外层强制滚动
        content: './mail-security-edit.php?scene='+scene
    });
}
</script>
