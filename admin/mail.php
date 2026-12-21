<?php
include("../includes/common.php");
$title = "邮件系统管理";
include "./head.php";
// 登录权限校验
if ($islogin != 1) {
    exit("<script language='javascript'>window.location.href='./login.php';</script>");
}
adminpermission('set', 1);

// 预查询统计数据
$today = date('Y-m-d');
$today_sent = $DB->getColumn("SELECT COUNT(*) FROM pre_mail_log WHERE DATE(addtime)=:today AND status=1", [':today'=>$today]);
$today_fail = $DB->getColumn("SELECT COUNT(*) FROM pre_mail_log WHERE DATE(addtime)=:today AND status=0", [':today'=>$today]);
$total_sent = $DB->getColumn("SELECT COUNT(*) FROM pre_mail_log WHERE status=1");
$total_fail = $DB->getColumn("SELECT COUNT(*) FROM pre_mail_log WHERE status=0");
$template_count = $DB->getColumn("SELECT COUNT(*) FROM pre_mail_template");
$blacklist_count = $DB->getColumn("SELECT COUNT(*) FROM pre_email_blacklist WHERE is_enabled=1");

$total_open = $DB->getColumn("SELECT COALESCE(SUM(open_count),0) FROM pre_mail_stats");

// 近7天发送趋势（F5 统计图表）
$chart_days = array();
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime('-' . $i . ' days'));
    $s = $DB->getColumn("SELECT COUNT(*) FROM pre_mail_log WHERE DATE(addtime)=:d AND status=1", [':d'=>$d]);
    $f = $DB->getColumn("SELECT COUNT(*) FROM pre_mail_log WHERE DATE(addtime)=:d AND status=0", [':d'=>$d]);
    $chart_days[] = array('date'=>$d, 'label'=>date('m/d', strtotime($d)), 'sent'=>intval($s), 'fail'=>intval($f));
}
$chart_max = 1;
foreach ($chart_days as $cd) { $chart_max = max($chart_max, $cd['sent'] + $cd['fail']); }

// 发信就绪状态（P0诊断：让管理员一眼看出缺哪项配置）
$mail_cloud = intval($conf['mail_cloud'] ?? 0);
$missing = array();
if ($mail_cloud == 0) {
    if (empty($conf['mail_smtp'])) $missing[] = 'SMTP服务器地址';
    if (empty($conf['mail_port'])) $missing[] = 'SMTP端口';
    if (empty($conf['mail_name'])) $missing[] = '发信邮箱账号';
    if (empty($conf['mail_pwd']))  $missing[] = '邮箱密码/授权码';
} else {
    if (empty($conf['mail_apiuser'])) $missing[] = ($mail_cloud == 1 ? 'Sendcloud' : '阿里云') . ' API User/AccessKey';
    if (empty($conf['mail_apikey']))  $missing[] = ($mail_cloud == 1 ? 'Sendcloud' : '阿里云') . ' API Key';
}
?>
<!-- 手动引入Layer弹窗库，解决后台未全局引入问题 -->
<style>
/* 表单区块化布局 */
.mail-section-title {
    background: #f8f9fa;
    padding: 12px 20px;
    font-size: 15px;
    font-weight: 600;
    color: #333;
    border-left: 4px solid #5bc0de;
    margin: 0;
}
.mail-section-title i { margin-right: 6px; color: #5bc0de; }
.mail-section-smtp { border-left-color: #5cb85c; }
.mail-section-smtp i { color: #5cb85c; }
.mail-section-user { border-left-color: #f0ad4e; }
.mail-section-user i { color: #f0ad4e; }
.mail-section-body {
    padding: 15px 20px 5px 20px;
    background: #fff;
    border-bottom: 1px solid #eee;
}
.mail-section-body .form-group:last-child { margin-bottom: 10px; }
.mail-action-bar {
    padding: 20px;
    text-align: center;
    background: #f8f9fa;
}
.mail-action-bar .btn {
    min-width: 160px;
    margin: 0 6px;
    padding: 10px 24px;
    font-size: 14px;
}
@media (max-width: 767px) {
    .mail-section-title { padding: 10px 15px; font-size: 14px; }
    .mail-section-body { padding: 10px 15px 0 15px; }
    .mail-action-bar { padding: 15px; }
    .mail-action-bar .btn {
        display: block;
        width: 100%;
        margin: 0 0 10px 0;
        min-width: auto;
    }
    .mail-action-bar .btn:last-child { margin-bottom: 0; }
    .form-horizontal .control-label { text-align: left !important; margin-bottom: 5px; font-weight: 600; }
    .form-horizontal .form-group { margin-bottom: 12px; }
    .help-block { font-size: 12px; margin-top: 3px; }
}

/* 统计卡片全新布局 */
.mail-stat-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 15px;
    padding: 15px;
}
@media (max-width: 767px) {
    .mail-stat-grid { grid-template-columns: repeat(2, 1fr); gap: 10px; padding: 10px; }
}
.mail-stat-item {
    background: #fff;
    border-radius: 8px;
    padding: 15px;
    display: flex;
    align-items: center;
    box-shadow: 0 1px 3px rgba(0,0,0,0.08);
    border: 1px solid #eee;
    text-decoration: none !important;
    transition: transform 0.15s, box-shadow 0.15s;
}
.mail-stat-item:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.12);
}
.mail-stat-icon {
    width: 48px;
    height: 48px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    margin-right: 12px;
    font-size: 20px;
    color: #fff;
}
.mail-stat-icon.bg-success { background: #5cb85c; }
.mail-stat-icon.bg-danger  { background: #d9534f; }
.mail-stat-icon.bg-info    { background: #5bc0de; }
.mail-stat-icon.bg-warning { background: #f0ad4e; }
.mail-stat-icon.bg-primary { background: #428bca; }
.mail-stat-icon.bg-dark    { background: #444; }
.mail-stat-text { flex: 1; min-width: 0; }
.mail-stat-num {
    font-size: 26px;
    font-weight: 700;
    line-height: 1.2;
    color: #333;
    display: block;
}
.mail-stat-label {
    font-size: 13px;
    color: #888;
    display: block;
    margin-top: 2px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
@media (max-width: 767px) {
    .mail-stat-icon { width: 40px; height: 40px; font-size: 16px; margin-right: 8px; }
    .mail-stat-num { font-size: 20px; }
    .mail-stat-label { font-size: 12px; }
}
/* 发信就绪状态提示 */
.mail-ready-ok { background:#e8f7ee;border-left:4px solid #28a745;padding:10px 16px;margin:0 0 12px;border-radius:4px;color:#216e3a;font-size:13px; }
.mail-ready-bad { background:#fff2f0;border-left:4px solid #dc2626;padding:10px 16px;margin:0 0 12px;border-radius:4px;color:#a32020;font-size:13px;line-height:1.8; }
/* 云邮件模式专属字段 */
.mail-cloud-only { display:none; }
/* 深色模式适配 */
html[data-theme="dark"] .mail-section-title { background:#1a2536;color:#dbe4ef; }
html[data-theme="dark"] .mail-section-body { background:#16212f;border-bottom-color:#26344a; }
html[data-theme="dark"] .mail-action-bar { background:#16212f; }
html[data-theme="dark"] .mail-stat-item { background:#16212f;border-color:#26344a; }
html[data-theme="dark"] .mail-stat-num,
html[data-theme="dark"] .mail-section-title i { color:#dbe4ef; }
html[data-theme="dark"] .mail-stat-label,
html[data-theme="dark"] .help-block,
html[data-theme="dark"] .text-muted { color:#93a2b8 !important; }
html[data-theme="dark"] .mail-ready-ok { background:#143126;border-left-color:#28a745;color:#7bd3a3; }
html[data-theme="dark"] .mail-ready-bad { background:#331c1c;border-left-color:#dc2626;color:#ff9b9b; }
html[data-theme="dark"] .mail-section-body input,
html[data-theme="dark"] .mail-section-body select,
html[data-theme="dark"] .mail-section-body textarea { background:#0f1926;color:#dbe4ef;border-color:#314158; }
</style>



<div class="col-xs-12 col-sm-10 col-lg-8 center-block" style="float: none;">
    <!-- 模块1：系统全局邮件通知设置 -->
    <div class="block">
        <div class="block-title"><h3>系统全局邮件通知设置</h3></div>
        <form id="notifyForm" class="form-horizontal form-bordered">

            <!-- 区块1：通知提醒设置 -->
            <div class="mail-section-title">
                <i class="fa fa-bell"></i> 通知提醒设置
            </div>
            <div class="mail-section-body">
                <div class="form-group">
                    <label class="col-xs-12 col-sm-3 control-label">默认业务提醒方式</label>
                    <div class="col-xs-12 col-sm-9">
                        <select class="form-control" name="message_type" id="message_type">
                            <option value="0"<?php echo ($conf['message_type']??0)==0?' selected':'';?>>邮件通知</option>
                            <option value="1"<?php echo ($conf['message_type']??0)==1?' selected':'';?>>微信通知</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="col-xs-12 col-sm-3 control-label">对接渠道下单失败提醒</label>
                    <div class="col-xs-12 col-sm-9">
                        <select class="form-control" name="message_duijie" id="message_duijie">
                            <option value="0"<?php echo ($conf['message_duijie']??0)==0?' selected':'';?>>关闭</option>
                            <option value="1"<?php echo ($conf['message_duijie']??0)==1?' selected':'';?>>开启</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="col-xs-12 col-sm-3 control-label">商品下单通知提醒</label>
                    <div class="col-xs-12 col-sm-9">
                        <select class="form-control" name="message_buy" id="message_buy">
                            <option value="0"<?php echo ($conf['message_buy']??0)==0?' selected':'';?>>关闭</option>
                            <option value="1"<?php echo ($conf['message_buy']??0)==1?' selected':'';?>>开启（全部商品包含免费）</option>
                            <option value="2"<?php echo ($conf['message_buy']??0)==2?' selected':'';?>>开启（仅付费商品，不含免费）</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="col-xs-12 col-sm-3 control-label">客户新工单提醒</label>
                    <div class="col-xs-12 col-sm-9">
                        <select class="form-control" name="message_workorder" id="message_workorder">
                            <option value="0"<?php echo ($conf['message_workorder']??0)==0?' selected':'';?>>关闭</option>
                            <option value="1"<?php echo ($conf['message_workorder']??0)==1?' selected':'';?>>开启</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="col-xs-12 col-sm-3 control-label">管理员接收通知邮箱</label>
                    <div class="col-xs-12 col-sm-9">
                        <input type="text" name="mail_recv" id="mail_recv" value="<?php echo htmlspecialchars($conf['mail_recv']??'');?>" class="form-control" placeholder="留空则默认使用发信邮箱账号">
                        <span class="help-block text-muted">用于接收订单异常、工单、渠道报错等管理员告警邮件</span>
                    </div>
                </div>
            </div>

            <!-- 区块2：发信邮箱配置 -->
            <div class="mail-section-title mail-section-smtp">
                <i class="fa fa-envelope-o"></i> 发信邮箱配置
            </div>
            <div class="mail-section-body">
                <?php if (empty($missing)): ?>
                <div class="mail-ready-ok"><i class="fa fa-check-circle"></i> <b>发信配置已就绪</b>，保存后点下方「发送配置测试邮件」验证。</div>
                <?php else: ?>
                <div class="mail-ready-bad"><i class="fa fa-exclamation-triangle"></i> <b>发信配置未完成</b>，缺少：<?php echo htmlspecialchars(implode('、', $missing)); ?>。缺项会导致验证码/发卡/告警邮件全部发送失败。</div>
                <?php endif; ?>
                <div class="form-group">
                    <label class="col-xs-12 col-sm-3 control-label">发信模式</label>
                    <div class="col-xs-12 col-sm-9">
                        <select class="form-control" name="mail_cloud" id="mail_cloud">
                            <option value="0"<?php echo ($conf['mail_cloud']??0)==0?' selected':'';?>>SMTP发信（推荐）</option>
                            <option value="1"<?php echo ($conf['mail_cloud']??0)==1?' selected':'';?>>Sendcloud</option>
                            <option value="2"<?php echo ($conf['mail_cloud']??0)==2?' selected':'';?>>阿里云邮件推送</option>
                        </select>
                        <span class="help-block text-muted">一般选择SMTP发信即可，Sendcloud和阿里云需要额外配置API参数</span>
                    </div>
                </div>
                <div class="form-group">
                    <label class="col-xs-12 col-sm-3 control-label">SMTP服务器地址</label>
                    <div class="col-xs-12 col-sm-9">
                        <input type="text" name="mail_smtp" id="mail_smtp" value="<?php echo htmlspecialchars($conf['mail_smtp']??'');?>" class="form-control" placeholder="例如：smtp.qq.com 或 smtp.163.com">
                        <span class="help-block text-muted">QQ邮箱填 smtp.qq.com，163邮箱填 smtp.163.com</span>
                    </div>
                </div>
                <div class="form-group">
                    <label class="col-xs-12 col-sm-3 control-label">SMTP端口</label>
                    <div class="col-xs-12 col-sm-9">
                        <input type="number" name="mail_port" id="mail_port" value="<?php echo htmlspecialchars($conf['mail_port']??'465');?>" class="form-control" placeholder="例如：465">
                        <span class="help-block text-muted">465（SSL加密）、587（TLS加密）、25（非加密）</span>
                    </div>
                </div>
                <div class="form-group">
                    <label class="col-xs-12 col-sm-3 control-label">发信邮箱账号</label>
                    <div class="col-xs-12 col-sm-9">
                        <input type="email" name="mail_name" id="mail_name" value="<?php echo htmlspecialchars($conf['mail_name']??'');?>" class="form-control" placeholder="例如：yourname@qq.com">
                    </div>
                </div>
                <div class="form-group">
                    <label class="col-xs-12 col-sm-3 control-label">邮箱密码/授权码</label>
                    <div class="col-xs-12 col-sm-9">
                        <input type="text" name="mail_pwd" id="mail_pwd" value="<?php echo htmlspecialchars($conf['mail_pwd']??'');?>" class="form-control" placeholder="SMTP密码或邮箱授权码">
                        <span class="help-block text-muted">建议使用邮箱独立授权码，QQ邮箱在设置→账户→开启SMTP服务中获取</span>
                    </div>
                </div>
                <div class="form-group">
                    <label class="col-xs-12 col-sm-3 control-label">发件人显示名称</label>
                    <div class="col-xs-12 col-sm-9">
                        <input type="text" name="mail_name2" id="mail_name2" value="<?php echo htmlspecialchars($conf['mail_name2']??$conf['sitename']??'系统通知');?>" class="form-control" placeholder="例如：小杰云商城">
                        <span class="help-block text-muted">收件人看到的邮件发件人名称，留空默认使用站点名称</span>
                    </div>
                </div>
                <!-- 云邮件模式专属 API 参数（Sendcloud / 阿里云） -->
                <div class="form-group mail-cloud-only">
                    <label class="col-xs-12 col-sm-3 control-label">API User / AccessKey ID</label>
                    <div class="col-xs-12 col-sm-9">
                        <input type="text" name="mail_apiuser" id="mail_apiuser" value="<?php echo htmlspecialchars($conf['mail_apiuser']??'');?>" class="form-control" placeholder="Sendcloud API USER / 阿里云 AccessKey ID">
                        <span class="help-block text-muted">仅在「Sendcloud」或「阿里云邮件推送」模式下填写</span>
                    </div>
                </div>
                <div class="form-group mail-cloud-only">
                    <label class="col-xs-12 col-sm-3 control-label">API Key / AccessKey Secret</label>
                    <div class="col-xs-12 col-sm-9">
                        <input type="text" name="mail_apikey" id="mail_apikey" value="<?php echo htmlspecialchars($conf['mail_apikey']??'');?>" class="form-control" placeholder="Sendcloud API KEY / 阿里云 AccessKey Secret">
                    </div>
                </div>
            </div>

            <!-- 区块3：用户功能开关 -->
            <div class="mail-section-title mail-section-user">
                <i class="fa fa-users"></i> 用户功能开关
            </div>
            <div class="mail-section-body">
                <div class="form-group">
                    <label class="col-xs-12 col-sm-3 control-label">用户邮箱注册功能</label>
                    <div class="col-xs-12 col-sm-9">
                        <select class="form-control" name="email_reg_open" id="email_reg_open">
                            <option value="0"<?php echo ($conf['email_reg_open']??0)==0?' selected':'';?>>关闭</option>
                            <option value="1"<?php echo ($conf['email_reg_open']??0)==1?' selected':'';?>>开启</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="col-xs-12 col-sm-3 control-label">用户邮箱登录功能</label>
                    <div class="col-xs-12 col-sm-9">
                        <select class="form-control" name="email_login_open" id="email_login_open">
                            <option value="0"<?php echo ($conf['email_login_open']??0)==0?' selected':'';?>>关闭</option>
                            <option value="1"<?php echo ($conf['email_login_open']??0)==1?' selected':'';?>>开启</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- 操作按钮 -->
            <div class="mail-action-bar">
                <button type="button" id="saveNotifyBtn" class="btn btn-primary"><i class="fa fa-save"></i> 保存全部设置</button>
                <button type="button" id="testMailBtn" class="btn btn-success"><i class="fa fa-paper-plane"></i> 发送测试邮件</button>
            </div>
        </form>
    </div>

    <!-- 模块2：邮件发送数据统计概览 -->
    <div class="block">
        <div class="block-title"><h3>邮件发送数据统计概览</h3></div>
        <div class="mail-stat-grid">
            <a href="mail-log.php" class="mail-stat-item">
                <div class="mail-stat-icon bg-success"><i class="fa fa-check-circle"></i></div>
                <div class="mail-stat-text">
                    <span class="mail-stat-num"><?php echo $today_sent;?></span>
                    <span class="mail-stat-label">今日发送成功</span>
                </div>
            </a>
            <a href="mail-log.php" class="mail-stat-item">
                <div class="mail-stat-icon bg-danger"><i class="fa fa-times-circle"></i></div>
                <div class="mail-stat-text">
                    <span class="mail-stat-num"><?php echo $today_fail;?></span>
                    <span class="mail-stat-label">今日发送失败</span>
                </div>
            </a>
            <a href="mail-template.php" class="mail-stat-item">
                <div class="mail-stat-icon bg-info"><i class="fa fa-file-text"></i></div>
                <div class="mail-stat-text">
                    <span class="mail-stat-num"><?php echo $template_count;?></span>
                    <span class="mail-stat-label">可用邮件模板</span>
                </div>
            </a>
            <a href="mail-blacklist.php" class="mail-stat-item">
                <div class="mail-stat-icon bg-warning"><i class="fa fa-ban"></i></div>
                <div class="mail-stat-text">
                    <span class="mail-stat-num"><?php echo $blacklist_count;?></span>
                    <span class="mail-stat-label">生效黑名单</span>
                </div>
            </a>
            <div class="mail-stat-item" style="grid-column: span 2;">
                <div class="mail-stat-icon bg-primary"><i class="fa fa-thumbs-up"></i></div>
                <div class="mail-stat-text">
                    <span class="mail-stat-num"><?php echo $total_sent;?></span>
                    <span class="mail-stat-label">累计全部发送成功</span>
                </div>
            </div>
            <div class="mail-stat-item" style="grid-column: span 2;">
                <div class="mail-stat-icon bg-dark"><i class="fa fa-thumbs-down"></i></div>
                <div class="mail-stat-text">
                    <span class="mail-stat-num"><?php echo $total_fail;?></span>
                    <span class="mail-stat-label">累计全部发送失败</span>
                </div>
            </div>
        </div>
        <!-- 近7天发送趋势图（纯CSS，无外部依赖） -->
        <div style="padding:15px 20px;border-top:1px solid #eee;">
            <h4 style="margin:0 0 15px;font-size:15px;"><i class="fa fa-bar-chart"></i> 近7天发送趋势
                <span class="pull-right" style="font-size:12px;font-weight:normal;color:#999;">累计打开 <?php echo intval($total_open); ?> 次</span>
            </h4>
            <div style="display:flex;align-items:flex-end;gap:10px;height:180px;">
                <?php foreach ($chart_days as $cd): ?>
                <?php
                    $totalBar = $cd['sent'] + $cd['fail'];
                    $h = $totalBar > 0 ? max(4, round($totalBar / $chart_max * 130)) : 0;
                    $fh = $totalBar > 0 ? round($cd['fail'] / $chart_max * 130) : 0;
                    $sh = $h - $fh;
                ?>
                <div style="flex:1;text-align:center;" title="<?php echo $cd['date'];?> 成功<?php echo $cd['sent'];?> / 失败<?php echo $cd['fail'];?>">
                    <div style="font-size:11px;color:#666;margin-bottom:4px;"><?php echo $totalBar ?: '-'; ?></div>
                    <div style="height:<?php echo $h;?>px;width:60%;margin:0 auto;display:flex;flex-direction:column;justify-content:flex-end;border-radius:3px 3px 0 0;overflow:hidden;">
                        <?php if ($sh > 0): ?><div style="height:<?php echo $sh;?>px;background:#27ae60;"></div><?php endif; ?>
                        <?php if ($fh > 0): ?><div style="height:<?php echo $fh;?>px;background:#e74c3c;"></div><?php endif; ?>
                    </div>
                    <div style="font-size:11px;color:#999;margin-top:5px;"><?php echo $cd['label']; ?></div>
                </div>
                <?php endforeach; ?>
            </div>
            <div style="margin-top:10px;font-size:12px;color:#999;">
                <span style="display:inline-block;width:12px;height:12px;background:#27ae60;vertical-align:middle;margin-right:4px;"></span>成功
                <span style="display:inline-block;width:12px;height:12px;background:#e74c3c;vertical-align:middle;margin:0 4px 0 15px;"></span>失败
            </div>
        </div>
    </div>
</div>

<script>
// 发信模式切换：云邮件模式才显示 API 参数字段
function toggleMailCloudFields(){
    var mode = parseInt($('#mail_cloud').val() || 0);
    if(mode === 0){
        $('.mail-cloud-only').hide();
    }else{
        $('.mail-cloud-only').show();
    }
}
$(function(){ toggleMailCloudFields(); $('#mail_cloud').on('change', toggleMailCloudFields); });

// 检测layer是否加载完成，兜底处理
function checkLayer(){
    if(typeof layer == 'undefined'){
        alert("弹窗组件加载失败，请检查网络，操作无法弹出提示框");
        return false;
    }
    return true;
}

// 保存通知配置按钮
$('#saveNotifyBtn').click(function(){
    if(!checkLayer()) return;
    var btn = $(this);
    btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> 保存配置中...');
    $.ajax({
        type: 'POST',
        url: 'ajax.php?act=mailNotifySave',
        data: $('#notifyForm').serialize(),
        cache: false,
        dataType: 'json',
        success: function(data){
            btn.prop('disabled', false).html('<i class="fa fa-save"></i> 保存全部通知设置');
            if(data.code == 0){
                // 成功弹窗
                layer.alert(data.msg, {icon:1, title:'操作成功'}, function(){
                    window.location.reload();
                });
            }else{
                layer.alert(data.msg, {icon:2, title:'操作失败'});
            }
        },
        error: function(xhr,status,err){
            btn.prop('disabled', false).html('<i class="fa fa-save"></i> 保存全部通知设置');
            console.error('保存请求异常：', xhr.responseText);
            layer.msg('请求异常，保存失败！', {icon:2});
        }
    });
});

// 测试邮件发送按钮
$('#testMailBtn').click(function(){
    if(!checkLayer()) return;
    var btn = $(this);
    btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> 测试邮件发送中...');
    $.ajax({
        type: 'POST',
        url: 'ajax.php?act=mailConfigTest',
        cache: false,
        dataType: 'json',
        success: function(data){
            btn.prop('disabled', false).html('<i class="fa fa-paper-plane"></i> 发送配置测试邮件');
            if(data.code == 0){
                layer.alert(data.msg, {icon:1, title:'测试成功'});
            }else{
                layer.alert(data.msg, {icon:2, title:'测试失败'});
            }
        },
        error: function(xhr,status,err){
            btn.prop('disabled', false).html('<i class="fa fa-paper-plane"></i> 发送配置测试邮件');
            console.error('测试邮件请求异常：', xhr.responseText);
            layer.msg('请求失败，测试邮件发送异常', {icon:2});
        }
    });
});
</script>
