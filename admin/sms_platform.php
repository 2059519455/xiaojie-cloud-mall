<?php
// 小杰云商城后台 · 短信平台签名/模板统一管理（layer 弹窗子页）
// 支持：MC云 / 阿里云 / 腾讯云 / 短信宝（按通道插件自动适配能力）
include("../includes/common.php");
if ($islogin == 1) {
} else {
    exit("<script language='javascript'>window.location.href='./login.php';</script>");
}
adminpermission('set', 2);
require_once ROOT . 'includes/lib/SmsPlugin.php';
require_once ROOT . 'includes/lib/SmsSender.php';

$channels = $DB->getAll("SELECT id,name,plugin FROM pre_sms_channel WHERE plugin IN ('sms_mcloud','sms_aliyun','sms_tencent','sms_smsbao') ORDER BY FIELD(plugin,'sms_mcloud','sms_aliyun','sms_tencent','sms_smsbao'), id ASC");
$localTpls = $DB->getAll("SELECT * FROM pre_sms_template ORDER BY id ASC");
$pluginNames = array('sms_mcloud' => 'MC云短信', 'sms_aliyun' => '阿里云短信', 'sms_tencent' => '腾讯云短信', 'sms_smsbao' => '短信宝');
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>短信平台签名与模板管理</title>
<link href="../assets/cdn/twitter-bootstrap/3.4.1/css/bootstrap.min.css" rel="stylesheet">
<script src="../assets/cdn/jquery/1.12.4/jquery.min.js"></script>
<script src="../assets/cdn/twitter-bootstrap/3.4.1/js/bootstrap.min.js"></script>
<style>
body{padding:18px 22px;font-size:13px}
.nav-tabs{margin-bottom:15px}
table{font-size:12.5px}
.balance-box{background:#f5f8fa;border:1px solid #dfe6ec;border-radius:4px;padding:12px 16px;margin-bottom:14px}
.balance-box b{font-size:20px;color:#2b7b3e}
.help{color:#999;font-size:12px}
code{word-break:break-all}
</style>
</head>
<body>
<?php if (empty($channels)): ?>
<div class="alert alert-warning">还没有可用的短信通道，请先在「短信通道」添加并选择 MC云/阿里云/腾讯云/短信宝 插件。</div>
<?php else: ?>
<div class="form-inline" style="margin-bottom:12px">
  <label>选择通道&nbsp;</label>
  <select id="chid" class="form-control">
    <?php foreach ($channels as $c): ?><option value="<?php echo $c['id']; ?>" data-plugin="<?php echo $c['plugin']; ?>"><?php echo htmlspecialchars($c['name']); ?>（<?php echo $pluginNames[$c['plugin']]; ?>）</option><?php endforeach; ?>
  </select>
  <button type="button" id="refreshBtn" class="btn btn-default btn-sm"><i class="fa fa-refresh"></i> 刷新</button>
  <button type="button" id="verifyBtn" class="btn btn-info btn-sm"><i class="fa fa-check-circle"></i> 验证账号</button>
  <span class="help" id="statusHint"></span>
</div>

<div class="balance-box" id="balanceBox">余额加载中...</div>

<ul class="nav nav-tabs" id="tabs">
  <li class="active"><a href="#tabTpl" data-toggle="tab">模板管理</a></li>
  <li><a href="#tabSign" data-toggle="tab">签名管理</a></li>
  <li><a href="#tabPush" data-toggle="tab">推送本地模板</a></li>
</ul>
<div class="tab-content">
  <div class="tab-pane active" id="tabTpl">
    <div style="margin-bottom:8px"><button type="button" class="btn btn-primary btn-sm" onclick="showTplForm()"><i class="fa fa-plus"></i> 新建模板</button></div>
    <table class="table table-striped table-bordered">
      <thead><tr><th>ID</th><th>名称</th><th>场景/类型</th><th>状态</th><th>内容</th><th>操作</th></tr></thead>
      <tbody id="tplList"><tr><td colspan="6" class="text-center text-muted">加载中...</td></tr></tbody>
    </table>
  </div>
  <div class="tab-pane" id="tabSign">
    <div style="margin-bottom:8px"><button type="button" class="btn btn-primary btn-sm" onclick="showSignForm()"><i class="fa fa-plus"></i> 提交新签名</button></div>
    <table class="table table-striped table-bordered">
      <thead><tr><th>ID/名称</th><th>签名名称</th><th>类型</th><th>状态</th><th>原因</th><th>操作</th></tr></thead>
      <tbody id="signList"><tr><td colspan="6" class="text-center text-muted">加载中...</td></tr></tbody>
    </table>
  </div>
  <div class="tab-pane" id="tabPush">
    <p class="help">把本程序的短信模板推送到当前平台：自动转换变量、去掉签名前缀，<b>推送成功后自动回填模板ID，无需手动确认</b>。腾讯云变量会自动转成 <code>{1}</code> 数字占位符。</p>
    <div style="margin-bottom:10px;padding:10px;background:#f5f8fa;border:1px solid #dfe6ec;border-radius:4px">
      <button type="button" id="pushAllBtn" class="btn btn-primary btn-sm"><i class="fa fa-cloud-upload"></i> 一键批量推送</button>
      <label style="margin-left:12px"><input type="checkbox" id="pushForce"> 覆盖已有模板ID（重新推送全部）</label>
      <span class="help" id="pushTip">已回填的模板默认跳过，只推送未配置ID的模板。</span>
    </div>
    <div id="pushResult"></div>
    <table class="table table-striped table-bordered">
      <thead><tr><th>本地场景</th><th>名称</th><th>文案</th><th>平台模板ID</th><th>操作</th></tr></thead>
      <tbody>
      <?php foreach ($localTpls as $t): ?>
        <tr>
          <td><code><?php echo htmlspecialchars($t['scene']); ?></code></td>
          <td><?php echo htmlspecialchars($t['title']); ?></td>
          <td style="max-width:320px"><?php echo htmlspecialchars(mb_substr($t['content'], 0, 80)); ?></td>
          <td><?php echo htmlspecialchars($t['template_id'] ?: '-'); ?></td>
          <td>
            <button type="button" class="btn btn-success btn-xs" onclick="pushTpl(<?php echo $t['id']; ?>, this)">推送</button>
            <button type="button" class="btn btn-default btn-xs" onclick="fillTplId(<?php echo $t['id']; ?>)">手动填ID</button>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (empty($localTpls)): ?><tr><td colspan="5" class="text-center text-muted">暂无本地模板</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- 模板表单 -->
<div id="tplFormBox" style="display:none;padding:12px;background:#f7f9fb;border:1px solid #dfe6ec;border-radius:4px;margin-top:10px">
  <div class="form-horizontal">
    <div class="form-group"><label class="col-sm-2 control-label">模板名称</label><div class="col-sm-8"><input id="tf_name" class="form-control" placeholder="如 登录验证码"></div></div>
    <div class="form-group"><label class="col-sm-2 control-label">使用场景</label><div class="col-sm-8">
      <select id="tf_scene" class="form-control"><option value="verify">verify 验证码</option><option value="notify" selected>notify 通知</option><option value="marketing">marketing 营销</option></select>
    </div></div>
    <div class="form-group"><label class="col-sm-2 control-label">模板内容</label><div class="col-sm-8"><textarea id="tf_content" class="form-control" rows="3" placeholder="您的验证码是 ${code}，5 分钟内有效。"></textarea><span class="help">变量用 ${变量名}，如 ${code}</span></div></div>
    <div class="form-group"><label class="col-sm-2 control-label">签名类型<br><span class="help">(仅签名)</span></label><div class="col-sm-8">
      <select id="tf_sign_type" class="form-control"><option value="1">通知/企业(1)</option><option value="0">验证码(0)</option><option value="2">营销(2)</option></select>
    </div></div>
    <div class="form-group"><label class="col-sm-2 control-label">申请说明</label><div class="col-sm-8"><input id="tf_remark" class="form-control" placeholder="如 用于登录验证码"></div></div>
    <div class="form-group"><div class="col-sm-offset-2 col-sm-8"><button type="button" id="tf_save" class="btn btn-primary btn-sm">提交</button> <button type="button" class="btn btn-default btn-sm" onclick="$('#tplFormBox').hide()">取消</button></div></div>
  </div>
</div>

<!-- 签名表单 -->
<div id="signFormBox" style="display:none;padding:12px;background:#f7f9fb;border:1px solid #dfe6ec;border-radius:4px;margin-top:10px">
  <div class="form-horizontal">
    <div class="form-group"><label class="col-sm-2 control-label">签名名称</label><div class="col-sm-8"><input id="sf_name" class="form-control" placeholder="2-20 个字符"></div></div>
    <div class="form-group"><label class="col-sm-2 control-label">签名类型</label><div class="col-sm-8">
      <select id="sf_type" class="form-control"><option value="1">通知/企业(1)</option><option value="0">验证码(0)</option><option value="2">营销(2)</option><option value="enterprise">企业(阿里云可填)</option><option value="personal">个人(MC云)</option></select>
    </div></div>
    <div class="form-group"><label class="col-sm-2 control-label">申请说明</label><div class="col-sm-8"><input id="sf_remark" class="form-control" placeholder="如 用于登录验证码"></div></div>
    <div class="form-group"><label class="col-sm-2 control-label">资质图片</label><div class="col-sm-8"><input id="sf_license" class="form-control" placeholder="可选，图片地址"></div></div>
    <div class="form-group"><div class="col-sm-offset-2 col-sm-8"><button type="button" id="sf_save" class="btn btn-primary btn-sm">提交</button> <button type="button" class="btn btn-default btn-sm" onclick="$('#signFormBox').hide()">取消</button></div></div>
  </div>
</div>
<?php endif; ?>

<script>
var _localContents = <?php echo json_encode(array_combine(array_column($localTpls, 'id'), array_column($localTpls, 'content')), JSON_UNESCAPED_UNICODE); ?>;
window._localContents = _localContents;
var chid = $('#chid').val() || 0;
var plugin = $('#chid option:selected').attr('data-plugin') || '';

$(function(){
  if ($('#chid').length) { loadOverview(); }
  $('#chid').change(function(){ chid=$(this).val(); plugin=$(this).find('option:selected').attr('data-plugin')||''; loadOverview(); });
  $('#refreshBtn').click(loadOverview);
  $('#verifyBtn').click(verifyAccount);
  $('#tf_save').click(saveTpl);
  $('#sf_save').click(saveSign);
  $('#pushAllBtn').click(pushAllTpl);
  $('#pushForce').change(function(){ $('#pushTip').text($(this).is(':checked')?'将重新推送全部模板并覆盖现有ID':'已回填的模板默认跳过，只推送未配置ID的模板。'); });
});

function unsupported(name){
  $('#tplList').html('<tr><td colspan="6" class="text-center text-muted">当前平台（'+name+'）无公开模板管理API，请在平台控制台操作</td></tr>');
  $('#signList').html('<tr><td colspan="6" class="text-center text-muted">当前平台（'+name+'）无公开签名管理API，请在平台控制台操作</td></tr>');
}
function verifyAccount(){
  $.post('ajax.php?act=smsPlatformVerify', {chid:chid}, function(d){
    parent.layer.alert(d.msg,{icon:d.code==0?1:2});
    if(d.code==0) $('#statusHint').html(' &nbsp;<span class="label label-success">账号可用</span>');
  },'json').fail(function(){ parent.layer.alert('请求失败',{icon:2}); });
}
function loadOverview(){
  $.post('ajax.php?act=smsPlatformOverview', {chid:chid}, function(d){
    if(d.code!=0){ $('#balanceBox').html('<span class="text-danger">'+d.msg+'</span>'); return; }
    var b=d.balance||{};
    if(b.unsupported) $('#balanceBox').html('<span class="text-muted">'+b.remaining_text+'（当前平台无公开余额API）</span>');
    else $('#balanceBox').html('剩余短信 <b>'+(b.remaining_text||b.remaining||0)+'</b> 条'+(d.errors&&d.errors.length?' <span class="text-danger">'+d.errors.join('；')+'</span>':''));
    if(d.tpl_unsupported||d.sign_unsupported){ unsupported(d.plugin_name||'当前平台'); }
    else { renderTpls(d.templates||[]); renderSigns(d.signatures||[]); }
  },'json').fail(function(){ $('#balanceBox').html('<span class="text-danger">请求失败</span>'); });
}
function statusLabel(status, text){
  if(text) return '<span class="label label-'+(/通过|success|OK/.test(text)?'success':(/失败|reject/.test(text)?'danger':'warning'))+'">'+esc(text)+'</span>';
  var s=parseInt(status)||0;
  if(s===1) return '<span class="label label-success">已通过</span>';
  if(s===2) return '<span class="label label-danger">未通过</span>';
  return '<span class="label label-warning">待审核</span>';
}
function renderTpls(list){
  var h='';
  if(!list.length) h='<tr><td colspan="6" class="text-center text-muted">暂无模板</td></tr>';
  $.each(list,function(i,t){
    h+='<tr><td>'+esc(t.id||'')+'</td><td>'+esc(t.name||'')+'</td><td><code>'+esc(t.scene||'')+'</code></td><td>'+statusLabel(t.status,t.status_text)+'</td><td style="max-width:300px;word-break:break-all">'+esc((t.content||'').substring(0,80))+'</td><td>'+(t.reason?('<span class="text-danger" title="'+esc(t.reason)+'">原因</span> '):'')+'</td></tr>';
  });
  $('#tplList').html(h);
}
function renderSigns(list){
  var h='';
  if(!list.length) h='<tr><td colspan="6" class="text-center text-muted">暂无签名</td></tr>';
  $.each(list,function(i,s){
    h+='<tr><td>'+esc(s.id||'')+'</td><td>'+esc(s.name||'')+'</td><td>'+esc(s.sign_type||'')+'</td><td>'+statusLabel(s.status,s.status_text)+'</td><td>'+esc((s.reason||'').substring(0,40))+'</td><td></td></tr>';
  });
  $('#signList').html(h);
}
function esc(s){ return $('<div>').text(s==null?'':s).html(); }
function showTplForm(){ $('#tf_name').val(''); $('#tf_content').val(''); $('#tf_scene').val('notify'); $('#tplFormBox').show(); }
function showSignForm(){ $('#sf_name').val(''); $('#sf_remark').val(''); $('#sf_license').val(''); $('#signFormBox').show(); }
function saveTpl(){
  var name=$('#tf_name').val().trim(), content=$('#tf_content').val().trim();
  if(!name||!content){ parent.layer.alert('请填写模板名称和内容',{icon:2}); return; }
  $.post('ajax.php?act=smsPlatformSubmitTpl', {chid:chid,name:name,scene:$('#tf_scene').val(),content:content,remark:$('#tf_remark').val(),sign_type:$('#tf_sign_type').val()}, function(d){
    if(d.code==0) parent.layer.msg(d.msg,{icon:1},function(){ $('#tplFormBox').hide(); loadOverview(); });
    else parent.layer.alert(d.msg,{icon:2});
  },'json').fail(function(){ parent.layer.alert('请求失败',{icon:2}); });
}
function saveSign(){
  var name=$('#sf_name').val().trim();
  if(!name){ parent.layer.alert('请填写签名名称',{icon:2}); return; }
  $.post('ajax.php?act=smsPlatformSubmitSign', {chid:chid,name:name,sign_type:$('#sf_type').val(),remark:$('#sf_remark').val(),license_image:$('#sf_license').val()}, function(d){
    if(d.code==0) parent.layer.msg(d.msg,{icon:1},function(){ $('#signFormBox').hide(); loadOverview(); });
    else parent.layer.alert(d.msg,{icon:2});
  },'json').fail(function(){ parent.layer.alert('请求失败',{icon:2}); });
}
function escHtml(s){ return $('<div>').text(s==null?'':s).html(); }
function pushTpl(id, btn){
  var $btn=$(btn); if($btn.hasClass('disabled')) return;
  $btn.addClass('disabled').text('推送中...');
  $.post('ajax.php?act=smsPlatformPushLocalTpl', {chid:chid,local_id:id}, function(d){
    $btn.removeClass('disabled').text('推送');
    if(d.code==0){ parent.layer.msg(d.msg+'（已自动回填）',{icon:1},function(){ location.reload(); }); }
    else parent.layer.alert(d.msg,{icon:2});
  },'json').fail(function(){ $btn.removeClass('disabled').text('推送'); parent.layer.alert('请求失败',{icon:2}); });
}
function pushAllTpl(){
  var $btn=$('#pushAllBtn'); if($btn.hasClass('disabled')) return;
  var force=$('#pushForce').is(':checked')?1:0;
  $btn.addClass('disabled').html('<i class="fa fa-spinner fa-spin"></i> 批量推送中...');
  $('#pushResult').html('<div class="alert alert-info">正在逐条推送，请稍候...</div>');
  $.post('ajax.php?act=smsPlatformPushAllTpl', {chid:chid,force:force}, function(d){
    $btn.removeClass('disabled').html('<i class="fa fa-cloud-upload"></i> 一键批量推送');
    if(d.code!=0){ $('#pushResult').html('<div class="alert alert-danger">'+escHtml(d.msg)+'</div>'); return; }
    var h='<div class="alert alert-success">推送完成：成功 <b>'+d.ok+'</b> 条，失败 <b>'+d.failed+'</b> 条，跳过 <b>'+d.skipped+'</b> 条（共 '+d.total+' 条）。模板ID已自动回填。</div>';
    h+='<table class="table table-condensed table-bordered"><thead><tr><th>模板</th><th>结果</th><th>说明</th></tr></thead><tbody>';
    $.each(d.details||[], function(i,x){
      var lab = x.status=='ok' ? '<span class="label label-success">成功</span>' : (x.status=='skip' ? '<span class="label label-default">跳过</span>' : '<span class="label label-danger">失败</span>');
      h+='<tr><td>'+escHtml(x.name)+'</td><td>'+lab+'</td><td>'+escHtml(x.msg||'')+'</td></tr>';
    });
    h+='</tbody></table>';
    $('#pushResult').html(h);
    if(d.ok>0) setTimeout(function(){ location.reload(); }, 2500);
  },'json').fail(function(){ $btn.removeClass('disabled').html('<i class="fa fa-cloud-upload"></i> 一键批量推送'); $('#pushResult').html('<div class="alert alert-danger">请求失败，请重试</div>'); });
}
function fillTplId(id){ parent.layer.prompt({title:'手动输入平台模板ID',formType:0},function(v){ $.post('ajax.php?act=smsMcloudImportTpl',{id:id,tpl_id:parseInt(v)||0},function(d){ parent.layer.msg(d.msg,{icon:1},function(){location.reload();}); },'json'); }); }
</script>
</body>
</html>
