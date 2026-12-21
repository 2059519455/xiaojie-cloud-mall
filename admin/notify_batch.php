<?php
include "../includes/common.php";
$title = "批量通知中心";
include "./head.php";
if ($islogin == 1) {
} else {
    exit("<script language='javascript'>window.location.href='./login.php';</script>");
}
require_once ROOT . 'includes/lib/NotifyCenter.php';
$scenes = \lib\NotifyCenter::scenes();
?>
<div class="col-sm-12 col-md-10 center-block" style="float: none;">
<?php adminpermission("set", 1); ?>
<link rel="stylesheet" href="../assets/css/font-awesome.min.css">
<div class="block">
<div class="block-title">
  <h3 class="panel-title"><i class="fa fa-bullhorn"></i> 批量通知中心</h3>
  <span class="pull-right" style="font-size:12px;font-weight:normal;color:#999">选择用户，一次群发邮件 / 短信 / 站内信</span>
</div>
<div style="padding:15px;">
  <div class="form-horizontal">
    <div class="form-group">
      <label class="col-sm-2 control-label">选择用户</label>
      <div class="col-sm-10">
        <div class="input-group" style="margin-bottom:8px;">
          <input type="text" id="batchUserKw" class="form-control" placeholder="输入用户名 / UID / 昵称 / 手机号搜索">
          <span class="input-group-btn"><button class="btn btn-default" type="button" onclick="batchLoadUsers(1)"><i class="fa fa-search"></i> 搜索</button></span>
        </div>
        <div id="batchUserList" style="max-height:260px;overflow:auto;border:1px solid #ddd;border-radius:4px;padding:6px;background:#fff;">
          <div style="padding:20px;text-align:center;color:#999;">加载中...</div>
        </div>
        <div style="margin-top:6px;">
          <label style="font-weight:normal;"><input type="checkbox" id="batchSelectAll" onchange="batchToggleAll(this.checked)"> 全选本页</label>
          <span class="pull-right" id="batchSelectedTip" style="color:#16a085;font-size:13px;">已选择 0 位用户</span>
        </div>
        <div id="batchPager" style="margin-top:8px;"></div>
      </div>
    </div>
    <div class="form-group">
      <label class="col-sm-2 control-label">发送通道</label>
      <div class="col-sm-10">
        <label class="checkbox-inline"><input type="checkbox" class="batchCh" value="mail"> <i class="fa fa-envelope"></i> 邮件</label>
        <label class="checkbox-inline"><input type="checkbox" class="batchCh" value="sms"> <i class="fa fa-mobile-phone"></i> 短信</label>
        <label class="checkbox-inline"><input type="checkbox" class="batchCh" value="msg" checked> <i class="fa fa-envelope-o"></i> 站内信</label>
        <span class="help-block" style="color:#999;font-size:12px;">邮件需用户已绑定邮箱；短信需用户已绑定手机号（手动发送忽略场景开关）。</span>
      </div>
    </div>
    <div class="form-group">
      <label class="col-sm-2 control-label">通知场景</label>
      <div class="col-sm-10">
        <select id="batchScene" class="form-control">
          <option value="">— 使用自定义内容（system）—</option>
          <?php foreach ($scenes as $k => $d): ?>
          <option value="<?php echo htmlspecialchars($k); ?>"><?php echo htmlspecialchars($d['name']); ?>（<?php echo htmlspecialchars($k); ?>）</option>
          <?php endforeach; ?>
        </select>
        <span class="help-block" style="color:#999;font-size:12px;">选场景时邮件/站内信会套用对应模板标题；不选则用下方自定义标题与内容。</span>
      </div>
    </div>
    <div class="form-group">
      <label class="col-sm-2 control-label">通知标题</label>
      <div class="col-sm-10"><input type="text" id="batchSubject" class="form-control" maxlength="100" placeholder="请输入标题（邮件主题 / 站内信标题）"></div>
    </div>
    <div class="form-group">
      <label class="col-sm-2 control-label">通知内容</label>
      <div class="col-sm-10"><textarea id="batchContent" class="form-control" rows="6" placeholder="请输入内容。邮件支持 HTML；支持 {username} 等变量"></textarea></div>
    </div>
    <div class="form-group">
      <div class="col-sm-offset-2 col-sm-10">
        <button type="button" class="btn btn-success btn-block" onclick="batchSendSubmit()" id="batchSendBtn"><i class="fa fa-paper-plane"></i> 批量发送</button>
      </div>
    </div>
  </div>
</div>
</div>
</div>
<script>
var batchSelected = {};
var batchCurPage = 1;
function batchLoadUsers(page){
  batchCurPage = page || 1;
  var kw = $('#batchUserKw').val() || '';
  var box = $('#batchUserList');
  box.html('<div style="padding:20px;text-align:center;color:#999;">加载中...</div>');
  $.ajax({
    url:'ajax.php?act=get_msg_users', type:'GET', dataType:'json', data:{kw:kw,page:batchCurPage},
    success:function(res){
      if(res.code!==0){ box.html('<div style="padding:20px;text-align:center;color:#e74c3c;">加载失败</div>'); return; }
      if(!res.rows || !res.rows.length){ box.html('<div style="padding:20px;text-align:center;color:#999;">没有找到用户</div>'); $('#batchPager').html(''); return; }
      var h='';
      for(var i=0;i<res.rows.length;i++){
        var u=res.rows[i], zid=u.zid, checked=batchSelected[zid]?' checked':'';
        h+='<label style="display:block;padding:6px 8px;margin:0;border-bottom:1px solid #f2f2f2;cursor:pointer;font-weight:normal;">'+
           '<input type="checkbox" class="batchUChk" value="'+zid+'"'+checked+' onchange="batchOnChk(this)"> '+u.label+'</label>';
      }
      box.html(h);
      var pages=Math.ceil(res.total/20), ph='';
      if(pages>1){
        ph+='<button class="btn btn-xs btn-default" onclick="batchLoadUsers('+(batchCurPage-1)+')"'+(batchCurPage<=1?' disabled':'')+'>上一页</button> ';
        ph+='<span style="margin:0 8px;">第 '+batchCurPage+' / '+pages+' 页</span> ';
        ph+='<button class="btn btn-xs btn-default" onclick="batchLoadUsers('+(batchCurPage+1)+')"'+(batchCurPage>=pages?' disabled':'')+'>下一页</button>';
      }
      $('#batchPager').html(ph);
      $('#batchSelectAll').prop('checked', false);
      batchUpdateTip();
    },
    error:function(){ box.html('<div style="padding:20px;text-align:center;color:#e74c3c;">加载失败，请重试</div>'); }
  });
}
function batchOnChk(el){
  var zid=el.value;
  if(el.checked) batchSelected[zid]=1; else delete batchSelected[zid];
  batchUpdateTip();
}
function batchToggleAll(checked){
  $('.batchUChk').each(function(){ this.checked=checked; var z=this.value; if(checked)batchSelected[z]=1; else delete batchSelected[z]; });
  batchUpdateTip();
}
function batchUpdateTip(){ $('#batchSelectedTip').text('已选择 '+Object.keys(batchSelected).length+' 位用户'); }
function batchSendSubmit(){
  var zids=Object.keys(batchSelected);
  var channels=[]; $('.batchCh:checked').each(function(){ channels.push(this.value); });
  var scene=$('#batchScene').val();
  var subject=$('#batchSubject').val().trim();
  var content=$('#batchContent').val().trim();
  if(!zids.length){ layer.msg('请先选择接收用户',{icon:5}); return; }
  if(!channels.length){ layer.msg('请至少选择一个发送通道',{icon:5}); return; }
  if(!content){ layer.msg('请填写通知内容',{icon:5}); return; }
  layer.confirm('确定要给 <b style="color:#e67e22">'+zids.length+'</b> 位用户通过 <b>'+channels.join(' + ')+'</b> 发送通知吗？',{icon:3,title:'确认批量发送'},function(idx){
    layer.close(idx);
    var btn=$('#batchSendBtn'); btn.prop('disabled',true).html('<i class="fa fa-spinner fa-spin"></i> 发送中...');
    $.ajax({
      url:'ajax.php?act=notify_batch_send', type:'POST', dataType:'json',
      data:{zids:zids.join(','),channels:channels.join(','),scene:scene,subject:subject,content:content},
      success:function(res){
        btn.prop('disabled',false).html('<i class="fa fa-paper-plane"></i> 批量发送');
        if(res.code===0) layer.alert(res.msg,{icon:1});
        else layer.msg(res.msg||'发送失败',{icon:5});
      },
      error:function(){ btn.prop('disabled',false).html('<i class="fa fa-paper-plane"></i> 批量发送'); layer.msg('请求失败，请重试',{icon:5}); }
    });
  });
}
$(function(){ batchLoadUsers(1); });
</script>
