<?php
// 小杰云商城后台 · 短信通知设置（总开关/场景开关/告警号码）
include "../includes/common.php";
$title = "短信通知设置";
include "./head.php";
if ($islogin == 1) {
} else {
    exit("<script language='javascript'>window.location.href='./login.php';</script>");
}
adminpermission('set', 2);

require_once ROOT . 'includes/lib/SmsSender.php';

$msg = '';
$err = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save'])) {
    saveSetting('sms_enable', isset($_POST['sms_enable']) ? 1 : 0);
    saveSetting('sms_receiver', trim($_POST['sms_receiver'] ?? ''));
    $scenes = array('workorder', 'workorder_reply', 'order', 'order_fail', 'faka', 'payalert', 'verifycode');
    foreach ($scenes as $s) {
        saveSetting('sms_scene_' . $s, isset($_POST['scene_' . $s]) ? 1 : 0);
    }
    // 刷新配置缓存，确保刷新页面后生效（与邮件配置保存逻辑一致）
    $CACHE->update();
    $msg = '短信通知设置已保存';
}

$defScenes = array(
    'workorder'      => '新工单提醒',
    'workorder_reply'=> '工单回复提醒',
    'order'          => '新订单提醒',
    'order_fail'     => '对接失败提醒',
    'faka'           => '发卡通知',
    'payalert'       => '支付通道告警',
    'verifycode'     => '验证码发送',
);
?>
<div class="col-xs-12 col-sm-10 col-lg-8 center-block" style="float: none;">
  <?php if ($msg): ?><div class="alert alert-success"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
  <div class="block">
    <div class="block-title"><h2><i class="fa fa-cog" style="color:#059669"></i> 短信通知设置</h2></div>
    <form method="post" class="form-horizontal form-bordered">
      <input type="hidden" name="save" value="1">

      <div style="padding:12px 20px;font-weight:600;border-left:4px solid #059669;background:#f8f9fa;margin-bottom:15px"><i class="fa fa-toggle-on" style="color:#059669"></i> 总开关</div>
      <div class="form-group">
        <label class="col-sm-3 control-label">启用短信通知</label>
        <div class="col-sm-9">
          <label class="checkbox-inline"><input type="checkbox" name="sms_enable" value="1" <?php echo !empty($conf['sms_enable']) ? 'checked' : ''; ?>> 开启后短信功能才会发送</label>
          <span class="help-block" style="margin:2px 0 0;color:#999">关闭后所有短信场景均不发送（邮件不受影响）</span>
        </div>
      </div>
      <div class="form-group">
        <label class="col-sm-3 control-label">告警接收手机号</label>
        <div class="col-sm-9">
          <input type="text" name="sms_receiver" class="form-control" value="<?php echo htmlspecialchars($conf['sms_receiver'] ?? ''); ?>" placeholder="如 13800138000">
          <span class="help-block" style="margin:2px 0 0;color:#999">管理员接收工单/订单/支付告警的手机号（短信通知统一发到此号码）</span>
        </div>
      </div>

      <div style="padding:12px 20px;font-weight:600;border-left:4px solid #f0ad4e;background:#f8f9fa;margin:15px 0"><i class="fa fa-bell" style="color:#f0ad4e"></i> 场景开关（按业务类型决定是否发短信）</div>
      <?php foreach ($defScenes as $key => $label):
        $k = 'sms_scene_' . $key;
        $checked = !array_key_exists($k, $conf) ? true : !empty($conf[$k]);
      ?>
      <div class="form-group">
        <label class="col-sm-3 control-label"><?php echo htmlspecialchars($label); ?></label>
        <div class="col-sm-9">
          <label class="checkbox-inline"><input type="checkbox" name="scene_<?php echo $key; ?>" value="1" <?php echo $checked ? 'checked' : ''; ?>> 发送短信</label>
          <span class="help-block" style="margin:2px 0 0;color:#999">场景代码：<code><?php echo $key; ?></code>　模板可在「短信模板」中配置</span>
        </div>
      </div>
      <?php endforeach; ?>

      <div class="form-group">
        <div class="col-sm-offset-3 col-sm-9">
          <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> 保存设置</button>
          <a href="sms_channel.php" class="btn btn-default"><i class="fa fa-sliders"></i> 短信通道</a>
          <a href="sms_template.php" class="btn btn-default"><i class="fa fa-file-text-o"></i> 短信模板</a>
        </div>
      </div>
    </form>
  </div>

  <div class="alert alert-info" style="margin-top:15px;line-height:2;font-size:12.5px">
    <b>说明：</b><br/>
    · 短信与邮件、微信通知<b>相互独立</b>，可同时开启，互不干扰。<br/>
    · 短信发送需先在「短信插件」安装平台、在「短信通道」配置密钥并启用。<br/>
    · 模板变量（如 <code>{goodsname}</code>、<code>{money}</code>）会在发送时自动替换为实际值。
  </div>
</div>
