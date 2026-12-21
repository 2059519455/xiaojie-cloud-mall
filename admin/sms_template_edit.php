<?php
// 短信模板编辑（layer 弹窗子页）
include("../includes/common.php");
if ($islogin == 1) {
} else {
    exit("<script language='javascript'>window.location.href='./login.php';</script>");
}
adminpermission('set', 2);
require_once ROOT . 'includes/lib/SmsSender.php';
require_once ROOT . 'includes/lib/SmsPlugin.php';
$mcloudChannels = $DB->getAll("SELECT id,name,plugin FROM pre_sms_channel WHERE plugin IN ('sms_mcloud','sms_aliyun','sms_tencent') ORDER BY FIELD(plugin,'sms_mcloud','sms_aliyun','sms_tencent'), id ASC");

$id = intval($_GET['id'] ?? 0);
$edit = $id > 0 ? $DB->getRow("SELECT * FROM pre_sms_template WHERE id=:id", array(':id' => $id)) : null;
// 新增时按分组过滤场景下拉；编辑时显示全部场景（保持兼容）
$group = isset($_GET['group']) ? $_GET['group'] : '';
if($id === 0 && in_array($group, array('admin','user','supplier'), true)){
    $defs = \lib\SmsSender::templatesByGroup($group);
}else{
    $defs = \lib\SmsSender::defaultTemplates();
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>短信模板编辑</title>
<link href="../assets/cdn/twitter-bootstrap/3.4.1/css/bootstrap.min.css" rel="stylesheet">
<script src="../assets/cdn/jquery/1.12.4/jquery.min.js"></script>
<style>
body{padding:18px 22px;}
.form-horizontal .control-label{text-align:right;}
@media (max-width:767px){
  body{padding:12px 12px;}
  .form-horizontal .control-label{text-align:left;padding-bottom:4px;}
  .form-horizontal .col-sm-3,.form-horizontal .col-sm-9,.form-horizontal .col-sm-offset-3{width:100%;float:none;margin-left:0;}
  .form-horizontal .form-group{margin-bottom:12px;}
}
</style>
</head>
<body>
<form id="editForm" class="form-horizontal">
  <input type="hidden" name="id" value="<?php echo $id; ?>">
  <div class="form-group">
    <label class="col-sm-3 control-label">业务场景</label>
    <div class="col-sm-9">
      <select name="scene" class="form-control" required>
        <?php foreach ($defs as $k => $d): ?>
        <option value="<?php echo $k; ?>" <?php echo ($edit && $edit['scene']==$k) ? 'selected' : ''; ?>><?php echo $k; ?>（<?php echo htmlspecialchars($d['title']); ?>）</option>
        <?php endforeach; ?>
      </select>
      <span class="help-block" style="margin:2px 0 0;color:#999">同一场景只保留一条，重复保存会覆盖。前 24 项为「通用场景」标准模板，末尾为系统告警兜底场景（未单独配置时使用内置文案）</span>
    </div>
  </div>
  <div class="form-group">
    <label class="col-sm-3 control-label">模板名称</label>
    <div class="col-sm-9"><input type="text" name="title" class="form-control" value="<?php echo $edit ? htmlspecialchars($edit['title']) : ''; ?>" placeholder="如 新订单提醒"></div>
  </div>
  <div class="form-group">
    <label class="col-sm-3 control-label">短信文案</label>
    <div class="col-sm-9">
      <textarea name="content" class="form-control" rows="5" placeholder="支持变量，如 {code} {order_id} {money}"><?php echo $edit ? htmlspecialchars($edit['content']) : ''; ?></textarea>
      <span class="help-block" style="margin:2px 0 0;color:#999">可用变量：<code>{code}</code> <code>{username}</code> <code>{system_website_name}</code> <code>{time}</code> <code>{client_password}</code> <code>{order_id}</code> <code>{order_amount}</code> <code>{order_total_fee}</code> <code>{product_name}</code> <code>{product_price}</code> <code>{product_binlly_cycle}</code> <code>{order_create_time}</code> <code>{invoiceid}</code> <code>{total}</code> <code>{subject}</code> <code>{channel}</code> <code>{reason}</code>。短信宝/MC云短信用此文案发送；阿里云/腾讯云优先用下方模板ID，文案仅作记录。</span>
    </div>
  </div>
  <div class="form-group">
    <label class="col-sm-3 control-label">平台模板ID</label>
    <div class="col-sm-9"><input type="text" name="template_id" class="form-control" value="<?php echo $edit ? htmlspecialchars($edit['template_id']) : ''; ?>" placeholder="阿里云 SMS_xxx / 腾讯云 数字ID / MC云 数字ID"></div>
  </div>
  <div class="form-group">
    <label class="col-sm-3 control-label">状态</label>
    <div class="col-sm-9"><label class="checkbox-inline"><input type="checkbox" name="status" value="1" <?php echo (!$edit || $edit['status']) ? 'checked' : ''; ?>> 启用</label></div>
  </div>
  <div class="form-group">
    <div class="col-sm-offset-3 col-sm-9">
      <button type="button" id="saveBtn" class="btn btn-primary"><i class="fa fa-save"></i> 保存模板</button>
      <?php if (!empty($mcloudChannels)): ?>
      <div style="margin-top:10px;padding:10px;background:#f5f8fa;border:1px solid #dfe6ec;border-radius:4px">
        <b><i class="fa fa-cloud"></i> 提交到短信平台</b>
        <div class="form-inline" style="margin-top:6px">
          <select id="pushChid" class="form-control input-sm">
            <?php foreach ($mcloudChannels as $c): ?><option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?>（<?php echo $c['plugin']=='sms_aliyun'?'阿里云':($c['plugin']=='sms_tencent'?'腾讯云':'MC云'); ?>）</option><?php endforeach; ?>
          </select>
          <button type="button" id="pushBtn" class="btn btn-warning btn-sm"><i class="fa fa-upload"></i> 提交/更新模板</button>
        </div>
        <span class="help-block" style="margin:4px 0 0;color:#999;font-size:12px">提交成功后模板ID会自动回填到上方“平台模板ID”。MC云/阿里云自动把 {变量} 转为 ${变量}，腾讯云自动转为 {1} 数字占位符。支持 MC云、阿里云、腾讯云。</span>
      </div>
      <?php endif; ?>
      <button type="button" class="btn btn-default" onclick="parent.layer.closeAll();">取消</button>
    </div>
  </div>
</form>
<script>
$('#pushBtn').click(function(){
  var btn=$(this), chid=$('#pushChid').val();
  var title=$('input[name="title"]').val().trim(), content=$('textarea[name="content"]').val().trim();
  if(!title||!content){ parent.layer.alert('请先填写模板名称和内容',{icon:2}); return; }
  var localId=<?php echo $edit ? intval($edit['id']) : 0; ?>;
  if(!localId){ parent.layer.alert('请先保存模板，再提交到平台',{icon:2}); return; }
  btn.prop('disabled',true).html('<i class="fa fa-spinner fa-spin"></i> 提交中...');
  $.post('ajax.php?act=smsPlatformPushLocalTpl', {chid:chid,local_id:localId}, function(d){
    btn.prop('disabled',false).html('<i class="fa fa-upload"></i> 提交/更新模板');
    if(d.code==0){ parent.layer.alert(d.msg,{icon:1}); if(d.tpl_id) $('input[name="template_id"]').val(d.tpl_id); }
    else parent.layer.alert(d.msg,{icon:2});
  },'json').fail(function(){ btn.prop('disabled',false).html('<i class="fa fa-upload"></i> 提交/更新模板'); parent.layer.alert('请求失败',{icon:2}); });
});
$('#saveBtn').click(function(){
  var btn=$(this);
  btn.prop('disabled',true).html('<i class="fa fa-spinner fa-spin"></i> 保存中...');
  $.post('ajax.php?act=smsTemplateSave', $('#editForm').serialize(), function(d){
    if(d.code==0){ parent.layer.msg(d.msg,{icon:1},function(){parent.layer.closeAll();parent.location.reload();}); }
    else{ parent.layer.alert(d.msg,{icon:2}); btn.prop('disabled',false).html('<i class="fa fa-save"></i> 保存模板'); }
  },'json').fail(function(){ parent.layer.alert('请求失败',{icon:2}); btn.prop('disabled',false).html('<i class="fa fa-save"></i> 保存模板'); });
});
</script>
</body>
</html>
