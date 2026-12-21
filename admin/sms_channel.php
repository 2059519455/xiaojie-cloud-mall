<?php
// 小杰云商城后台 · 短信通道配置（列表 + layer 弹窗编辑）
include "../includes/common.php";
$title = "短信通道";
include "./head.php";
if ($islogin == 1) {
} else {
    exit("<script language='javascript'>window.location.href='./login.php';</script>");
}
adminpermission('set', 2);

require_once ROOT . 'includes/lib/SmsPlugin.php';
require_once ROOT . 'includes/lib/SmsSender.php';

$plugins = \lib\SmsPlugin::getList();
$channels = $DB->getAll("SELECT * FROM pre_sms_channel ORDER BY weight DESC, id ASC");
?>
<div class="col-md-12 center-block" style="float: none;">
  <div class="panel panel-info">
    <div class="panel-heading">
      <h3 class="panel-title">短信通道列表
        <span class="pull-right">
          <a href="javascript:editChannel(0)" class="btn btn-primary btn-xs"><i class="fa fa-plus"></i> 添加通道</a>
          <a href="sms_plugin.php" class="btn btn-default btn-xs"><i class="fa fa-puzzle-piece"></i> 插件管理</a>
          <a href="sms_setting.php" class="btn btn-default btn-xs"><i class="fa fa-cog"></i> 通知设置</a>
        </span>
      </h3>
    </div>
    <table class="table table-striped table-bordered">
      <thead><tr><th>ID</th><th>通道名称</th><th>插件</th><th>状态</th><th>权重</th><th>操作</th></tr></thead>
      <tbody>
      <?php if (empty($channels)): ?><tr><td colspan="6" style="text-align:center;color:#999">暂无通道，点击右上角「添加通道」</td></tr>
      <?php else: foreach ($channels as $c): ?>
        <tr>
          <td><?php echo $c['id']; ?></td>
          <td><?php echo htmlspecialchars($c['name']); ?></td>
          <td><code><?php echo htmlspecialchars($c['plugin']); ?></code></td>
          <td><?php if ($c['enabled']): ?><span class="label label-success">已启用</span><?php else: ?><span class="label label-default">已停用</span><?php endif; ?></td>
          <td><?php echo intval($c['weight']); ?></td>
          <td>
            <a href="javascript:editChannel(<?php echo $c['id']; ?>)" class="btn btn-primary btn-xs"><i class="fa fa-edit"></i> 编辑</a>
            <a href="javascript:toggleChannel(<?php echo $c['id']; ?>)" class="btn <?php echo $c['enabled'] ? 'btn-warning' : 'btn-success'; ?> btn-xs"><?php echo $c['enabled'] ? '停用' : '启用'; ?></a>
            <a href="javascript:delChannel(<?php echo $c['id']; ?>)" class="btn btn-danger btn-xs"><i class="fa fa-trash"></i></a>
          </td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>

  <?php if (!empty($channels)): ?>
  <div class="panel panel-default">
    <div class="panel-heading"><h3 class="panel-title"><i class="fa fa-flask"></i> 测试发送 <a href="javascript:mcloudManage()" class="btn btn-warning btn-xs pull-right"><i class="fa fa-cloud"></i> 平台签名/模板</a></h3></div>
    <div class="panel-body">
      <form class="form-inline" id="testForm">
        <div class="form-group"><label>选择通道&nbsp;</label>
          <select name="chid" id="testCh" class="form-control">
            <?php foreach ($channels as $c): ?><option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="form-group"><label>&nbsp;手机号&nbsp;</label><input type="text" name="phone" id="testPhone" class="form-control" placeholder="输入手机号" required></div>
        <button type="button" id="testBtn" class="btn btn-success"><i class="fa fa-paper-plane"></i> 发送测试短信</button>
      </form>
    </div>
  </div>
  <?php endif; ?>
</div>

<script>
function mcloudManage(){
  layer.open({type:2,title:'短信平台签名与模板管理',shadeClose:true,maxmin:true,area:['94%','90%'],content:'sms_platform.php'});
}
function editChannel(id){
  layer.open({
    type: 2,
    title: id>0 ? '编辑短信通道' : '添加短信通道',
    shadeClose: true,
    maxmin: true,
    area: ['92%', '86%'],
    content: 'sms_channel_edit.php' + (id>0 ? '?id='+id : '')
  });
}
function toggleChannel(id){
  $.post('ajax.php?act=smsChannelToggle', {id:id}, function(d){
    if(d.code==0){ layer.msg(d.msg,{icon:1},function(){location.reload();}); }
    else layer.alert(d.msg,{icon:2});
  },'json');
}
function delChannel(id){
  layer.confirm('确定删除该通道？', {icon:3}, function(idx){
    $.post('ajax.php?act=smsChannelDel', {id:id}, function(d){
      layer.close(idx);
      if(d.code==0){ layer.msg(d.msg,{icon:1},function(){location.reload();}); }
      else layer.alert(d.msg,{icon:2});
    },'json');
  });
}
$('#testBtn').click(function(){
  var btn=$(this), phone=$('#testPhone').val().trim(), chid=$('#testCh').val();
  if(!/^1[3-9]\d{9}$/.test(phone)){ layer.alert('手机号格式不正确',{icon:2}); return; }
  btn.prop('disabled',true).html('<i class="fa fa-spinner fa-spin"></i> 发送中...');
  $.post('ajax.php?act=smsTestSend', {phone:phone,chid:chid}, function(d){
    btn.prop('disabled',false).html('<i class="fa fa-paper-plane"></i> 发送测试短信');
    if(d.code==0) layer.alert(d.msg,{icon:1});
    else layer.alert(d.msg,{icon:2});
  },'json').fail(function(){ btn.prop('disabled',false).html('<i class="fa fa-paper-plane"></i> 发送测试短信'); layer.alert('请求失败',{icon:2}); });
});
</script>
