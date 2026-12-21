<?php
// 小杰云商城后台 · MC云签名/模板管理（layer 弹窗子页）
include("../includes/common.php");
if ($islogin == 1) {
} else {
    exit("<script language='javascript'>window.location.href='./login.php';</script>");
}
adminpermission('set', 2);
require_once ROOT . 'includes/lib/SmsPlugin.php';
require_once ROOT . 'includes/lib/SmsSender.php';

$channels = $DB->getAll("SELECT * FROM pre_sms_channel WHERE plugin='sms_mcloud' ORDER BY id ASC");
$defs = \lib\SmsSender::defaultTemplates();
$localTpls = $DB->getAll("SELECT * FROM pre_sms_template ORDER BY id ASC");
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>MC云签名与模板管理</title>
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
<div class="alert alert-warning">还没有 MC 云通道，请先在「短信通道」添加一个选择“MC云短信发送”的通道并填入 API Key。</div>
<?php else: ?>
<div class="form-inline" style="margin-bottom:12px">
  <label>选择通道&nbsp;</label>
  <select id="chid" class="form-control">
    <?php foreach ($channels as $c): ?><option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option><?php endforeach; ?>
  </select>
  <button type="button" id="refreshBtn" class="btn btn-default btn-sm"><i class="fa fa-refresh"></i> 刷新</button>
  <button type="button" id="verifyBtn" class="btn btn-info btn-sm"><i class="fa fa-check-circle"></i> 验证用户名/UID</button>
  <span class="help" id="uidHint"></span>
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
      <thead><tr><th>ID</th><th>名称</th><th>场景</th><th>状态</th><th>内容</th><th>操作</th></tr></thead>
      <tbody id="tplList"><tr><td colspan="6" class="text-center text-muted">加载中...</td></tr></tbody>
    </table>
  </div>
  <div class="tab-pane" id="tabSign">
    <div style="margin-bottom:8px"><button type="button" class="btn btn-primary btn-sm" onclick="showSignForm()"><i class="fa fa-plus"></i> 提交新签名</button></div>
    <table class="table table-striped table-bordered">
      <thead><tr><th>ID</th><th>签名名称</th><th>类型</th><th>状态</th><th>通道</th><th>操作</th></tr></thead>
      <tbody id="signList"><tr><td colspan="6" class="text-center text-muted">加载中...</td></tr></tbody>
    </table>
  </div>
  <div class="tab-pane" id="tabPush">
    <p class="help">把本程序中的短信模板一键推送到 MC 云。系统会自动把 <code>{变量}</code> 转成 MC 云的 <code>${变量}</code>，并去掉签名前缀。推送成功得到模板ID后，可回填到本地对应场景。</p>
    <table class="table table-striped table-bordered">
      <thead><tr><th>本地场景</th><th>名称</th><th>文案</th><th>本地模板ID</th><th>操作</th></tr></thead>
      <tbody>
      <?php foreach ($localTpls as $t): ?>
        <tr>
          <td><code><?php echo htmlspecialchars($t['scene']); ?></code></td>
          <td><?php echo htmlspecialchars($t['title']); ?></td>
          <td style="max-width:320px"><?php echo htmlspecialchars(mb_substr($t['content'], 0, 80)); ?></td>
          <td><?php echo htmlspecialchars($t['template_id'] ?: '-'); ?></td>
          <td>
            <button type="button" class="btn btn-success btn-xs" onclick="pushTpl(<?php echo $t['id']; ?>)">推送</button>
            <button type="button" class="btn btn-default btn-xs" onclick="fillTplId(<?php echo $t['id']; ?>)">填ID</button>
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
    <input type="hidden" id="tf_id" value="0">
    <div class="form-group"><div class="col-sm-offset-2 col-sm-8"><button type="button" id="tf_save" class="btn btn-primary btn-sm">提交</button> <button type="button" class="btn btn-default btn-sm" onclick="$('#tplFormBox').hide()">取消</button></div></div>
  </div>
</div>

<!-- 签名表单 -->
<div id="signFormBox" style="display:none;padding:12px;background:#f7f9fb;border:1px solid #dfe6ec;border-radius:4px;margin-top:10px">
  <div class="form-horizontal">
    <div class="form-group"><label class="col-sm-2 control-label">签名名称</label><div class="col-sm-8"><input id="sf_name" class="form-control" placeholder="2-20 个字符，建议与实名主体一致"></div></div>
    <div class="form-group"><label class="col-sm-2 control-label">签名类型</label><div class="col-sm-8">
      <select id="sf_type" class="form-control"><option value="enterprise">enterprise 企业</option><option value="personal">personal 个人</option><option value="other">other 其他</option></select>
    </div></div>
    <div class="form-group"><label class="col-sm-2 control-label">申请说明</label><div class="col-sm-8"><input id="sf_remark" class="form-control" placeholder="如 用于登录验证码"></div></div>
    <div class="form-group"><label class="col-sm-2 control-label">资质图片</label><div class="col-sm-8"><input id="sf_license" class="form-control" placeholder="可选，上传后的图片地址"></div></div>
    <input type="hidden" id="sf_id" value="0">
    <div class="form-group"><div class="col-sm-offset-2 col-sm-8"><button type="button" id="sf_save" class="btn btn-primary btn-sm">提交</button> <button type="button" class="btn btn-default btn-sm" onclick="$('#signFormBox').hide()">取消</button></div></div>
  </div>
</div>
<?php endif; ?>

<script>
var _localContents = <?php echo json_encode(array_combine(array_column($localTpls, 'id'), array_column($localTpls, 'content')), JSON_UNESCAPED_UNICODE); ?>;
window._localContents = _localContents;
var chid = $('#chid').val() || 0;
$(function(){
  if ($('#chid').length) { loadOverview(); }
  $('#chid').change(function(){ chid=$(this).val(); loadOverview(); });
  $('#refreshBtn').click(loadOverview);
  $('#verifyBtn').click(verifyUid);
  $('#tplFormBox').find('#tf_save').click(saveTpl);
  $('#signFormBox').find('#sf_save').click(saveSign);
});

function verifyUid(){
  parent.layer.prompt({title:'请输入 MC 云用户名/UID（控制台右上角）',formType:0},function(v){
    $.post('ajax.php?act=smsMcloudVerify', {chid:chid,uid:v.trim()}, function(d){
      parent.layer.alert(d.msg,{icon:d.code==0?1:2});
      if(d.code==0) $('#uidHint').html(' &nbsp;<span class="label label-success">UID已验证</span>');
    },'json').fail(function(){ parent.layer.alert('请求失败',{icon:2}); });
  });
}
function loadOverview(){
  $.post('ajax.php?act=smsMcloudOverview', {chid:chid}, function(d){
    if(d.code!=0){ $('#balanceBox').html('<span class="text-danger">'+d.msg+'</span>'); return; }
    var b=d.balance||{};
    $('#balanceBox').html('剩余短信 <b>'+(b.remaining_text||b.remaining||0)+'</b> 条，总计 '+(b.total_text||b.total||0)+' 条，已用 '+(b.used_text||b.used||0)+' 条'+(d.errors&&d.errors.length?' <span class="text-danger">'+d.errors.join('；')+'</span>':''));
    renderTpls(d.templates||[]);
    renderSigns(d.signatures||[]);
  },'json').fail(function(){ $('#balanceBox').html('<span class="text-danger">请求失败</span>'); });
}
function statusLabel(status, final){
  if (final===1 || status===1) return '<span class="label label-success">已通过</span>';
  if (final===2 || status===2) return '<span class="label label-warning">审核中</span>';
  if (final===3 || status===3) return '<span class="label label-danger">未通过</span>';
  return '<span class="label label-default">'+(status||0)+'</span>';
}
function renderTpls(list){
  var h='';
  if(!list.length) h='<tr><td colspan="6" class="text-center text-muted">暂无模板</td></tr>';
  $.each(list,function(i,t){
    h+='<tr><td>'+t.id+'</td><td>'+esc(t.name||'')+'</td><td><code>'+esc(t.scene||'')+'</code></td><td>'+statusLabel(t.status,t.final_status)+'</td><td style="max-width:300px;word-break:break-all">'+esc((t.content||'').substring(0,80))+'</td><td><button class="btn btn-default btn-xs" onclick="editTpl('+t.id+',this)">修改</button></td></tr>';
  });
  $('#tplList').html(h);
}
function renderSigns(list){
  var h='';
  if(!list.length) h='<tr><td colspan="6" class="text-center text-muted">暂无签名</td></tr>';
  $.each(list,function(i,s){
    h+='<tr><td>'+s.id+'</td><td>'+esc(s.name||'')+'</td><td>'+esc(s.sign_type||'')+'</td><td>'+statusLabel(s.status,s.final_status)+'</td><td>'+esc(s.channel_text||s.channel_name||'')+'</td><td><button class="btn btn-default btn-xs" onclick="editSign('+s.id+',this)">修改</button></td></tr>';
  });
  $('#signList').html(h);
}
function esc(s){ return $('<div>').text(s==null?'':s).html(); }
function showTplForm(){ $('#tf_id').val(0); $('#tf_name').val(''); $('#tf_content').val(''); $('#tf_scene').val('notify'); $('#tplFormBox').show(); }
function showSignForm(){ $('#sf_id').val(0); $('#sf_name').val(''); $('#sf_remark').val(''); $('#sf_license').val(''); $('#sf_type').val('enterprise'); $('#signFormBox').show(); }
function editTpl(id,btn){
  var row=$(btn).closest('tr').find('td');
  $('#tf_id').val(id); $('#tf_name').val(row.eq(1).text()); $('#tf_content').val(window._tplContents&&window._tplContents[id]||''); $('#tf_scene').val('notify');
  $('#tplFormBox').show();
  $('html,body').animate({scrollTop:$('#tplFormBox').offset().top-20},200);
}
function editSign(id,btn){
  var row=$(btn).closest('tr').find('td');
  $('#sf_id').val(id); $('#sf_name').val(row.eq(1).text()); $('#sf_type').val(row.eq(2).text().split(' ')[0]);
  $('#signFormBox').show();
  $('html,body').animate({scrollTop:$('#signFormBox').offset().top-20},200);
}
function saveTpl(){
  var name=$('#tf_name').val().trim(), content=$('#tf_content').val().trim();
  if(!name||!content){ parent.layer.alert('请填写模板名称和内容',{icon:2}); return; }
  $.post('ajax.php?act=smsMcloudSubmitTpl', {chid:chid,id:$('#tf_id').val(),name:name,scene:$('#tf_scene').val(),content:content}, function(d){
    if(d.code==0) parent.layer.msg(d.msg,{icon:1},function(){ $('#tplFormBox').hide(); loadOverview(); });
    else parent.layer.alert(d.msg,{icon:2});
  },'json');
}
function saveSign(){
  var name=$('#sf_name').val().trim();
  if(!name){ parent.layer.alert('请填写签名名称',{icon:2}); return; }
  $.post('ajax.php?act=smsMcloudSubmitSign', {chid:chid,id:$('#sf_id').val(),name:name,sign_type:$('#sf_type').val(),remark:$('#sf_remark').val(),license_image:$('#sf_license').val()}, function(d){
    if(d.code==0) parent.layer.msg(d.msg,{icon:1},function(){ $('#signFormBox').hide(); loadOverview(); });
    else parent.layer.alert(d.msg,{icon:2});
  },'json');
}
function pushTpl(id){
  parent.layer.confirm('确定把该模板推送到 MC 云？',{icon:3},function(idx){
    parent.layer.close(idx);
    var row=$('button[onclick="pushTpl('+id+')"]').closest('tr');
    $.post('ajax.php?act=smsMcloudSubmitTpl', {
      chid:chid, name:row.find('td').eq(1).text().trim(),
      scene:row.find('td').eq(0).text().trim(),
      content:window._localContents&&window._localContents[id]||''
    }, function(d){
      if(d.code==0 && d.data && d.data.id){ 
        parent.layer.confirm('推送成功，模板ID：'+d.data.id+'，是否回填到本地？',{icon:1},function(){
          $.post('ajax.php?act=smsMcloudImportTpl',{id:id,tpl_id:d.data.id},function(r){ parent.layer.msg(r.msg,{icon:1},function(){location.reload();}); },'json');
        });
      } else parent.layer.alert(d.msg,{icon:d.code==0?1:2});
    },'json');
  });
}
function fillTplId(id){ parent.layer.prompt({title:'请输入 MC 云模板ID',formType:0},function(v){ $.post('ajax.php?act=smsMcloudImportTpl',{id:id,tpl_id:parseInt(v)||0},function(d){ parent.layer.msg(d.msg,{icon:1},function(){location.reload();}); },'json'); }); }
</script>
</body>
</html>
