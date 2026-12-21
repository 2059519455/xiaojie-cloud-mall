<?php
// 小杰云商城后台 · 支付方式管理（对齐彩虹易支付「支付方式」页）
// 表格 + Modal + layer + AJAX，操作后不整页刷新。
include "../includes/common.php";
$title = "支付方式";
include "./head.php";
if ($islogin == 1) {
} else {
    exit("<script language='javascript'>window.location.href='./login.php';</script>");
}

require_once ROOT . 'includes/paycompat.php';
require_once ROOT . 'includes/lib/PayPlugin.php';
require_once ROOT . 'includes/lib/PayChannel.php';
require_once ROOT . 'includes/lib/PayType.php';
if (!defined('PAYPLUGIN_ROOT')) define('PAYPLUGIN_ROOT', ROOT . 'plugins/');

$list = \lib\PayType::all();
$cdn  = isset($cdnpublic) && $cdnpublic ? $cdnpublic : 'https://s4.zstatic.net/ajax/libs/';
?>
<div class="col-md-10 center-block" style="float: none;">

  <div class="panel panel-info">
    <div class="panel-heading">
      <h3 class="panel-title">
        系统共有 <b><?php echo count($list); ?></b> 个支付方式
        <span class="pull-right">
          <a href="pay_channel.php" class="btn btn-default btn-xs"><i class="fa fa-credit-card"></i> 支付通道</a>
          <a href="pay_plugin.php" class="btn btn-default btn-xs"><i class="fa fa-plug"></i> 插件管理</a>
          <a href="javascript:addframe()" class="btn btn-default btn-xs"><i class="fa fa-plus"></i> 新增</a>
        </span>
      </h3>
    </div>
    <?php if (empty($list)): ?>
    <div class="alert alert-danger" style="margin:10px">
      支付方式表为空或不存在。若你是老站升级，请先执行一次
      <b>install/database/upgrade_pay.sql</b>，再回到本页。
    </div>
    <?php endif; ?>
    <div class="alert alert-warning" style="margin:10px">
      调用值需与支付插件支持的标识一致（alipay / wxpay / qqpay / bank / jdpay / douyinpay ...）。
      <b>前台是否显示 = 支付方式开启 + 该方式下存在启用的支付通道 + 设备匹配。</b>
    </div>
    <div class="table-responsive">
      <table class="table table-striped table-bordered">
        <thead>
          <tr><th>排序</th><th>调用值</th><th>显示名称</th><th>支持设备</th><th>通道数</th><th>状态</th><th>操作</th></tr>
        </thead>
        <tbody>
        <?php if (empty($list)): ?>
          <tr><td colspan="7" style="text-align:center;color:#999">暂无支付方式，点右上角新增</td></tr>
        <?php else: foreach ($list as $res):
            $cnt = \lib\PayType::channelCount($res['name']);
        ?>
          <tr id="row_<?php echo $res['id']; ?>">
            <td><?php echo intval($res['sort']); ?></td>
            <td><b><?php echo htmlspecialchars($res['name']); ?></b></td>
            <td><i class="fa <?php echo \lib\PayType::icon($res['name']); ?>" style="margin-right:4px;color:#666"></i><?php echo htmlspecialchars($res['showname']); ?></td>
            <td><?php echo \lib\PayType::deviceName($res['device']); ?></td>
            <td>
              <a href="pay_channel.php?type=<?php echo urlencode($res['name']); ?>" title="查看该支付方式的通道">
                <?php echo $cnt > 0 ? '<span class="label label-success">' . $cnt . '</span>' : '<span class="label label-default">0</span>'; ?>
              </a>
            </td>
            <td>
              <a class="btn btn-xs <?php echo $res['status'] ? 'btn-success' : 'btn-warning'; ?>"
                 onclick="setStatus(<?php echo $res['id']; ?>,<?php echo $res['status'] ? 0 : 1; ?>)">
                <?php echo $res['status'] ? '已开启' : '已关闭'; ?>
              </a>
            </td>
            <td>
              <a class="btn btn-xs btn-info" onclick="editframe(<?php echo $res['id']; ?>)">编辑</a>
              <a class="btn btn-xs btn-primary" href="pay_channel.php?act=add&type=<?php echo urlencode($res['name']); ?>">加通道</a>
              <a class="btn btn-xs btn-danger" onclick="delItem(<?php echo $res['id']; ?>)">删除</a>
            </td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- 新增/编辑弹窗 -->
<div class="modal" id="modal-store" role="dialog" aria-hidden="true" data-backdrop="static">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">&times;</span></button>
        <h4 class="modal-title" id="modal-title">支付方式修改/添加</h4>
      </div>
      <div class="modal-body">
        <form class="form-horizontal" id="form-store">
          <input type="hidden" name="id" id="id"/>
          <div class="form-group">
            <label class="col-sm-3 control-label">调用值</label>
            <div class="col-sm-9">
              <input type="text" class="form-control" name="name" id="name" placeholder="仅限英文，如 alipay / wxpay">
            </div>
          </div>
          <div class="form-group">
            <label class="col-sm-3 control-label">显示名称</label>
            <div class="col-sm-9">
              <input type="text" class="form-control" name="showname" id="showname" placeholder="如：支付宝">
            </div>
          </div>
          <div class="form-group">
            <label class="col-sm-3 control-label">支持设备</label>
            <div class="col-sm-9">
              <select name="device" id="device" class="form-control">
                <option value="0">PC+Mobile</option>
                <option value="1">PC</option>
                <option value="2">Mobile</option>
              </select>
            </div>
          </div>
          <div class="form-group">
            <label class="col-sm-3 control-label">状态</label>
            <div class="col-sm-9">
              <select name="status" id="status" class="form-control">
                <option value="1">开启</option>
                <option value="0">关闭</option>
              </select>
            </div>
          </div>
          <div class="form-group">
            <label class="col-sm-3 control-label">排序</label>
            <div class="col-sm-9">
              <input type="number" class="form-control" name="sort" id="sort" value="0"/>
            </div>
          </div>
        </form>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-default" data-dismiss="modal">关闭</button>
        <button type="button" class="btn btn-primary" onclick="save()">保存</button>
      </div>
    </div>
  </div>
</div>

<?php  ?>
<script>
// 仅做一次就绪确认：head.php 里 layui.use(['layer']) 已完成赋值
(function(){
  if (typeof layer !== 'undefined' && layer && typeof layer.msg === 'function') return;
  if (typeof layui !== 'undefined' && layui && typeof layui.use === 'function') {
    layui.use(['layer'], function(){ window.layer = layui.layer; });
  }
})();
</script>
<script>
function addframe(){
  $("#modal-store").modal('show');
  $("#modal-title").html("新增支付方式");
  $("#id").val('');
  $("#name").val('').prop('readonly', false);
  $("#showname").val('');
  $("#device").val(0);
  $("#status").val(1);
  $("#sort").val(0);
}
function editframe(id){
  var ii = layer.load(2, {shade:[0.1,'#fff']});
  $.ajax({
    type:'GET', url:'ajax_pay.php?act=getPayType&id='+id, dataType:'json',
    success:function(data){
      layer.close(ii);
      if(data.code==0){
        $("#modal-store").modal('show');
        $("#modal-title").html("修改支付方式");
        $("#id").val(data.data.id);
        $("#name").val(data.data.name).prop('readonly', true);
        $("#showname").val(data.data.showname);
        $("#device").val(data.data.device);
        $("#status").val(data.data.status);
        $("#sort").val(data.data.sort);
      }else{
        layer.alert(data.msg,{icon:2});
      }
    },
    error:function(){ layer.close(ii); layer.msg('服务器错误'); }
  });
}
function save(){
  if($("#name").val()=='' || $("#showname").val()==''){
    layer.alert('调用值和显示名称不能为空！',{icon:2}); return false;
  }
  var ii = layer.load(2, {shade:[0.1,'#fff']});
  $.ajax({
    type:'POST', url:'ajax_pay.php?act=savePayType', data:$("#form-store").serialize(), dataType:'json',
    success:function(data){
      layer.close(ii);
      if(data.code==0){
        layer.msg(data.msg,{icon:1});
        setTimeout(function(){ location.reload(); }, 800);
      }else{
        layer.alert(data.msg,{icon:2});
      }
    },
    error:function(){ layer.close(ii); layer.msg('服务器错误'); }
  });
}
function setStatus(id,status){
  var ii = layer.load(2, {shade:[0.1,'#fff']});
  $.ajax({
    type:'GET', url:'ajax_pay.php?act=setPayTypeStatus&id='+id+'&status='+status, dataType:'json',
    success:function(data){
      layer.close(ii);
      if(data.code==0){ layer.msg(data.msg,{icon:1}); setTimeout(function(){ location.reload(); },600); }
      else layer.alert(data.msg,{icon:2});
    },
    error:function(){ layer.close(ii); layer.msg('服务器错误'); }
  });
}
function delItem(id){
  layer.confirm('确定删除该支付方式？其下所有支付通道也会一并删除！',{icon:3,title:'警告'},function(index){
    layer.close(index);
    var ii = layer.load(2, {shade:[0.1,'#fff']});
    $.ajax({
      type:'GET', url:'ajax_pay.php?act=delPayType&id='+id, dataType:'json',
      success:function(data){
        layer.close(ii);
        if(data.code==0){ layer.msg(data.msg,{icon:1}); setTimeout(function(){ location.reload(); },600); }
        else layer.alert(data.msg,{icon:2});
      },
      error:function(){ layer.close(ii); layer.msg('服务器错误'); }
    });
  });
}
</script>
</body>
</html>
