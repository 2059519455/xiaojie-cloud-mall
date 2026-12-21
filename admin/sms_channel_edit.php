<?php
// 短信通道编辑（layer 弹窗子页）
include("../includes/common.php");
if ($islogin == 1) {
} else {
    exit("<script language='javascript'>window.location.href='./login.php';</script>");
}
adminpermission('set', 2);
require_once ROOT . 'includes/lib/SmsPlugin.php';

$id = intval($_GET['id'] ?? 0);
$edit = $id > 0 ? $DB->getRow("SELECT * FROM pre_sms_channel WHERE id=:id", array(':id' => $id)) : null;
$pluginSel = trim($_GET['plugin'] ?? '');
if (!$pluginSel && $edit) $pluginSel = $edit['plugin'];
$formCfg = ($edit && $edit['config']) ? (json_decode($edit['config'], true) ?: array()) : array();
$info = $pluginSel ? \lib\SmsPlugin::getConfig($pluginSel) : false;
$plugins = \lib\SmsPlugin::getList();
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>短信通道编辑</title>
<link href="../assets/cdn/twitter-bootstrap/3.4.1/css/bootstrap.min.css" rel="stylesheet">
<script src="../assets/cdn/jquery/1.12.4/jquery.min.js"></script>
<style>body{padding:18px 22px;} .form-horizontal .control-label{text-align:right;}</style>
</head>
<body>
<form id="editForm" class="form-horizontal">
  <input type="hidden" name="id" value="<?php echo $id; ?>">
  <div class="form-group">
    <label class="col-sm-3 control-label">选择插件</label>
    <div class="col-sm-9">
      <select name="plugin" id="pluginSel" class="form-control" required onchange="location.href='sms_channel_edit.php?id=<?php echo $id; ?>&plugin='+this.value">
        <option value="">请选择短信插件</option>
        <?php foreach ($plugins as $p): $pi = \lib\SmsPlugin::getConfig($p); ?>
        <option value="<?php echo $p; ?>" <?php echo $pluginSel === $p ? 'selected' : ''; ?>><?php echo htmlspecialchars($pi ? $pi['showname'] : $p); ?></option>
        <?php endforeach; ?>
      </select>
    </div>
  </div>
  <div class="form-group">
    <label class="col-sm-3 control-label">通道名称</label>
    <div class="col-sm-9"><input type="text" name="name" class="form-control" value="<?php echo $edit ? htmlspecialchars($edit['name']) : ''; ?>" placeholder="如：阿里云主通道" required></div>
  </div>
  <?php if ($info && !empty($info['inputs'])): foreach ($info['inputs'] as $key => $field): ?>
  <div class="form-group">
    <label class="col-sm-3 control-label"><?php echo htmlspecialchars($field['name']); ?></label>
    <div class="col-sm-9">
      <input type="text" name="cfg_<?php echo $key; ?>" class="form-control" value="<?php echo htmlspecialchars($formCfg[$key] ?? ''); ?>" placeholder="<?php echo htmlspecialchars($field['note'] ?? ''); ?>">
      <?php if (!empty($field['note'])): ?><span class="help-block" style="margin:2px 0 0;color:#999"><?php echo htmlspecialchars($field['note']); ?></span><?php endif; ?>
    </div>
  </div>
  <?php endforeach; endif; ?>
  <div class="form-group">
    <label class="col-sm-3 control-label">权重</label>
    <div class="col-sm-9"><input type="number" name="weight" class="form-control" value="<?php echo $edit ? intval($edit['weight']) : 1; ?>"><span class="help-block" style="margin:2px 0 0;color:#999">多个启用通道按权重随机分配</span></div>
  </div>
  <div class="form-group">
    <label class="col-sm-3 control-label">启用</label>
    <div class="col-sm-9"><label class="checkbox-inline"><input type="checkbox" name="enabled" value="1" <?php echo ($edit && $edit['enabled']) || (!$edit) ? 'checked' : ''; ?>> 启用此通道</label></div>
  </div>
  <div class="form-group">
    <div class="col-sm-offset-3 col-sm-9">
      <button type="button" id="saveBtn" class="btn btn-primary"><i class="fa fa-save"></i> 保存通道</button>
      <button type="button" class="btn btn-default" onclick="parent.layer.closeAll();">取消</button>
    </div>
  </div>
</form>
<script>
$('#saveBtn').click(function(){
  if(!$('#pluginSel').val()){ parent.layer.alert('请选择短信插件',{icon:2}); return; }
  var btn=$(this);
  btn.prop('disabled',true).html('<i class="fa fa-spinner fa-spin"></i> 保存中...');
  $.post('ajax.php?act=smsChannelSave', $('#editForm').serialize(), function(d){
    if(d.code==0){ parent.layer.msg(d.msg,{icon:1},function(){parent.layer.closeAll();parent.location.reload();}); }
    else{ parent.layer.alert(d.msg,{icon:2}); btn.prop('disabled',false).html('<i class="fa fa-save"></i> 保存通道'); }
  },'json').fail(function(){ parent.layer.alert('请求失败',{icon:2}); btn.prop('disabled',false).html('<i class="fa fa-save"></i> 保存通道'); });
});
</script>
</body>
</html>
