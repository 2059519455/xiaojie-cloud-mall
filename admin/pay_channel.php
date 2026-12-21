<?php
// 小杰云商城后台 · 支付通道配置（对齐彩虹易支付「支付通道」页）
// 列表 + Modal + layer + AJAX，参数表单按插件 $info['inputs'] 动态生成。
include "../includes/common.php";
$title = "支付通道";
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

$filterType = isset($_GET['type']) ? preg_replace('/[^a-zA-Z0-9_]/', '', $_GET['type']) : '';

// 容错：任何一步异常都不能让页面中断，否则弹窗和脚本渲染不出来
$errs = array();

try {
    $plugins = \lib\PayPlugin::getList();
} catch (Exception $e) {
    $plugins = array(); $errs[] = '插件列表：' . $e->getMessage();
} catch (Throwable $e) {
    $plugins = array(); $errs[] = '插件列表：' . $e->getMessage();
}
if (!is_array($plugins)) $plugins = array();

try {
    $types = \lib\PayType::all();
} catch (Exception $e) {
    $types = array(); $errs[] = '支付方式：' . $e->getMessage();
} catch (Throwable $e) {
    $types = array(); $errs[] = '支付方式：' . $e->getMessage();
}
if (!is_array($types) || empty($types)) {
    // 表不存在或为空时兜底，保证「支付方式」下拉仍可用
    $types = array(
        array('name' => 'alipay', 'showname' => '支付宝'),
        array('name' => 'wxpay',  'showname' => '微信支付'),
        array('name' => 'qqpay',  'showname' => 'QQ钱包'),
        array('name' => 'usdt_pay', 'showname' => 'USDT-TRC20'),
    );
}

try {
    $list = $DB->getAll("SELECT * FROM pre_pay_channel ORDER BY type ASC, weight DESC, id ASC");
} catch (Exception $e) {
    $list = array(); $errs[] = '通道列表：' . $e->getMessage();
} catch (Throwable $e) {
    $list = array(); $errs[] = '通道列表：' . $e->getMessage();
}
if (!is_array($list)) $list = array();

// 插件显示名：单独 try，避免某个插件有语法问题就拖垮整页
function ch_plugin_name($p)
{
    try {
        $pi = \lib\PayPlugin::getConfig($p);
        return $pi ? $pi['showname'] : $p;
    } catch (Exception $e) {
        return $p;
    } catch (Throwable $e) {
        return $p;
    }
}

// 构建「插件 → 支持的支付方式」映射
$pluginMeta = array();
foreach ($plugins as $p) {
    $ts = array();
    try {
        $pi = \lib\PayPlugin::getConfig($p);
        if ($pi && !empty($pi['types']) && is_array($pi['types'])) {
            $ts = array_values($pi['types']);
        }
    } catch (Exception $e) {
    } catch (Throwable $e) {
    }
    $pluginMeta[$p] = array(
        'name'  => ch_plugin_name($p),
        'types' => $ts,
    );
}
?>
<?php if (!empty($errs)): ?>
<div class="col-md-12 center-block" style="float:none">
  <div class="alert alert-danger">
    <b>页面部分数据加载异常（已降级处理，功能仍可用）：</b><br>
    <?php foreach ($errs as $e) echo htmlspecialchars($e) . '<br>'; ?>
    <small>常见原因：尚未执行 install/database/upgrade_pay.sql 建表</small>
  </div>
</div>
<?php endif; ?>
<div class="col-md-12 center-block" style="float: none;">
  <div class="panel panel-info">
    <div class="panel-heading">
      <h3 class="panel-title">
        系统共有 <b><?php echo count($list); ?></b> 个支付通道
        <?php if ($filterType): ?>（<?php echo htmlspecialchars($filterType); ?>）<a href="pay_channel.php" class="btn btn-xs btn-default">全部</a><?php endif; ?>
        <span class="pull-right">
          <a href="pay_type.php" class="btn btn-default btn-xs"><i class="fa fa-list"></i> 支付方式</a>
          <a href="pay_plugin.php" class="btn btn-default btn-xs"><i class="fa fa-plug"></i> 插件管理</a>
          <a href="javascript:addframe()" class="btn btn-default btn-xs"><i class="fa fa-plus"></i> 新增通道</a>
        </span>
      </h3>
    </div>

    <div class="table-responsive">
      <table class="table table-striped table-bordered">
        <thead>
          <tr><th>ID</th><th>通道名称</th><th>插件</th><th>支付方式</th><th>适用场景</th><th>权重</th><th>金额区间</th><th>状态</th><th>操作</th></tr>
        </thead>
        <tbody>
        <?php if (empty($list)): ?>
          <tr><td colspan="9" style="text-align:center;color:#999">暂无通道，点右上角新增</td></tr>
        <?php else: foreach ($list as $row): ?>
          <tr id="ch_<?php echo $row['id']; ?>">
            <td><?php echo $row['id']; ?></td>
            <td><?php echo htmlspecialchars($row['name']); ?></td>
            <td><code><?php echo htmlspecialchars($row['plugin']); ?></code></td>
            <td><?php echo htmlspecialchars($row['type']); ?></td>
            <td><?php
                $sc = intval(isset($row['scene']) ? $row['scene'] : 0);
                echo $sc == 2 ? '<span class="label label-warning">仅充值</span>'
                   : ($sc == 1 ? '<span class="label label-info">仅下单</span>'
                   : '<span class="label label-default">通用</span>');
            ?></td>
            <td><?php echo intval($row['weight']); ?></td>
            <td><?php echo ($row['minmoney'] > 0 || $row['maxmoney'] > 0) ? ($row['minmoney'] . ' ~ ' . ($row['maxmoney'] > 0 ? $row['maxmoney'] : '不限')) : '不限'; ?></td>
            <td>
              <a class="btn btn-xs <?php echo $row['status'] ? 'btn-success' : 'btn-warning'; ?>"
                 onclick="setStatus(<?php echo $row['id']; ?>,<?php echo $row['status'] ? 0 : 1; ?>)">
                <?php echo $row['status'] ? '已启用' : '已停用'; ?>
              </a>
            </td>
            <td>
              <a class="btn btn-xs btn-info" onclick="editframe(<?php echo $row['id']; ?>)">编辑</a>
              <a class="btn btn-xs btn-danger" onclick="delItem(<?php echo $row['id']; ?>)">删除</a>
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
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal" onclick="hideModal()"><span aria-hidden="true">&times;</span></button>
        <h4 class="modal-title" id="modal-title">支付通道 添加/修改</h4>
      </div>
      <div class="modal-body">
        <form class="form-horizontal" id="form-store">
          <input type="hidden" name="id" id="id"/>
          <div class="form-group">
            <label class="col-sm-2 control-label">支付方式</label>
            <div class="col-sm-10">
              <select name="type" id="type" class="form-control" onchange="onTypeChange(this.value)">
                <?php foreach ($types as $t): ?>
                  <option value="<?php echo htmlspecialchars($t['name']); ?>"><?php echo htmlspecialchars($t['showname']); ?> (<?php echo htmlspecialchars($t['name']); ?>)</option>
                <?php endforeach; ?>
              </select>
              <span class="help-block">先选支付方式，下方插件列表会自动只显示支持它的插件</span>
            </div>
          </div>
          <div class="form-group">
            <label class="col-sm-2 control-label">支付插件</label>
            <div class="col-sm-10">
              <select name="plugin" id="plugin" class="form-control" onchange="loadInputs(this.value)">
                <option value="">请选择插件</option>
                <?php foreach ($plugins as $p): ?>
                  <option value="<?php echo htmlspecialchars($p); ?>"><?php echo htmlspecialchars(ch_plugin_name($p)); ?> (<?php echo htmlspecialchars($p); ?>)</option>
                <?php endforeach; ?>
              </select>
              <span class="help-block" id="plugin-tip">没有想要的插件？到 <a href="pay_plugin.php" target="_blank">插件管理</a> 上传</span>
            </div>
          </div>
          <div class="form-group">
            <label class="col-sm-2 control-label">通道名称</label>
            <div class="col-sm-10">
              <input type="text" name="name" id="name" class="form-control" placeholder="如：微信通道A"/>
            </div>
          </div>

          <div class="form-group">
            <label class="col-sm-2 control-label">适用场景</label>
            <div class="col-sm-10">
              <select name="scene" id="scene" class="form-control">
                <?php foreach (\lib\PayChannel::scenes() as $sv => $sn): ?>
                  <option value="<?php echo $sv; ?>"><?php echo htmlspecialchars($sn); ?></option>
                <?php endforeach; ?>
              </select>
              <span class="help-block">选「仅充值」可作为用户后台余额充值专属通道，下单不会用到它；选「仅下单」则充值不用它</span>
            </div>
          </div>

          <div id="inputs-box"></div>

          <hr/>
          <div class="form-group">
            <label class="col-sm-2 control-label">状态</label>
            <div class="col-sm-4">
              <select name="status" id="status" class="form-control">
                <option value="1">启用</option>
                <option value="0">停用</option>
              </select>
            </div>
            <label class="col-sm-2 control-label">权重</label>
            <div class="col-sm-4">
              <input type="number" name="weight" id="weight" class="form-control" value="10"/>
            </div>
          </div>
          <div class="form-group">
            <label class="col-sm-2 control-label">最小金额</label>
            <div class="col-sm-4">
              <input type="text" name="minmoney" id="minmoney" class="form-control" value="0"/>
            </div>
            <label class="col-sm-2 control-label">最大金额</label>
            <div class="col-sm-4">
              <input type="text" name="maxmoney" id="maxmoney" class="form-control" value="0" placeholder="0=不限"/>
            </div>
          </div>
        </form>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-default" data-dismiss="modal" onclick="hideModal()">关闭</button>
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

// jQuery 兜底：CDN 加载失败时用站点本地 jQuery，避免整页脚本失效
(function(){
  if (typeof window.jQuery === 'undefined' || !window.jQuery) {
    document.write('<script src="../assets/Agod/jquery.min.js"><\/script>');
  }
})();

// 把错误直接显示在页面上，避免「点了没反应」却看不到原因
window.addEventListener('error', function(ev){
  var box = document.getElementById('jserr');
  if (!box) {
    box = document.createElement('div');
    box.id = 'jserr';
    box.style.cssText = 'position:fixed;left:0;right:0;top:0;z-index:99999;background:#c00;color:#fff;padding:10px 14px;font-size:13px;line-height:1.7';
    (document.body || document.documentElement).appendChild(box);
  }
  box.innerHTML = '<b>JS 错误：</b>' + (ev.message || '') +
                  (ev.filename ? ' <br>文件：' + ev.filename + ' 行：' + ev.lineno : '');
});
</script>
<script>
var FIXED = ['appurl','appid','appkey','appsecret','appmchid','appswitch'];

// 插件 → 支持的支付方式（types 为空表示支持全部）
var PLUGIN_META = <?php echo json_encode($pluginMeta, JSON_UNESCAPED_UNICODE); ?>;
var PLUGIN_ALL  = <?php echo json_encode(array_values($plugins), JSON_UNESCAPED_UNICODE); ?>;

function escHtml(s){
  return jQuery('<div/>').text(s === undefined || s === null ? '' : s).html();
}

// 该插件是否支持某支付方式
function pluginSupport(p, type){
  if (!type) return true;                       // 未选支付方式：全部显示
  var meta = PLUGIN_META[p];
  if (!meta) return true;
  var ts = meta.types || [];
  if (ts.length === 0) return true;              // 插件未声明 = 支持全部
  return ts.indexOf(type) >= 0;
}

// 按支付方式重建插件下拉
function rebuildPlugins(type, keep){
  var html = '<option value="">请选择插件</option>', n = 0;
  for (var i = 0; i < PLUGIN_ALL.length; i++) {
    var p = PLUGIN_ALL[i];
    if (!pluginSupport(p, type)) continue;
    var nm = (PLUGIN_META[p] && PLUGIN_META[p].name) ? PLUGIN_META[p].name : p;
    html += '<option value="' + escHtml(p) + '">' + escHtml(nm) + ' (' + escHtml(p) + ')</option>';
    n++;
  }
  var sel = jQuery('#plugin');
  sel.html(html);

  var tip = jQuery('#plugin-tip');
  if (n === 0) {
    tip.html('<span class="text-danger">没有任何插件支持该支付方式，请先到 <a href="pay_plugin.php" target="_blank">插件管理</a> 安装对应插件</span>');
    return false;
  }
  var tn = jQuery('#type option:selected').text();
  tip.html('共 <b>' + n + '</b> 个插件支持' + (type ? '「' + escHtml(tn) + '」' : '支付方式'));

  if (keep && pluginSupport(keep, type)) { sel.val(keep); return true; }
  sel.val('');
  return false;
}

// 支付方式切换
function onTypeChange(type){
  var cur = jQuery('#plugin').val();
  var kept = rebuildPlugins(type, cur);
  if (kept && cur) {
    loadInputs(cur);                       // 插件仍可用，保留已填参数
  } else {
    jQuery('#inputs-box').html('<div class="alert alert-info">选择插件后会自动加载该插件所需参数</div>');
  }
}

// 打开弹窗：弹窗移到 body 下避免被裁剪；
function showModal(){
  var m = document.getElementById('modal-store');
  if (!m) throw new Error('页面未渲染出弹窗 #modal-store（PHP 可能中断了）');
  if (m.parentNode !== document.body) document.body.appendChild(m);

  if (window.jQuery && jQuery.fn && jQuery.fn.modal) {
    jQuery(m).modal('show');
  } else {
    m.style.display = 'block';
    m.style.position = 'fixed';
    m.style.left = m.style.right = m.style.top = m.style.bottom = '0';
    m.style.zIndex = '1050';
    m.style.overflow = 'auto';
    m.style.background = 'rgba(0,0,0,.5)';
    m.className = m.className.replace(/\s*\bin\b/g, '') + ' in';
    var bd = document.getElementById('pay-modal-backdrop');
    if (!bd) {
      bd = document.createElement('div');
      bd.id = 'pay-modal-backdrop';
      bd.className = 'modal-backdrop in';
      document.body.appendChild(bd);
      bd.onclick = hideModal;
    }
  }
}
function hideModal(){
  var m = document.getElementById('modal-store');
  if (!m) return;
  if (window.jQuery && jQuery.fn && jQuery.fn.modal) { jQuery(m).modal('hide'); return; }
  m.style.display = 'none';
  var bd = document.getElementById('pay-modal-backdrop');
  if (bd) bd.parentNode.removeChild(bd);
}

function addframe(){
  try {
    showModal();
    jQuery("#modal-title").html("新增支付通道");
    var f = document.getElementById('form-store');
    if (f && f.reset) f.reset();
    jQuery("#id").val(0);
    jQuery("#weight").val(10);
    jQuery("#status").val(1);
    var sc = document.getElementById('scene');
    if (sc) jQuery(sc).val(0);
        // 表单 reset 后 type 回到第一项，按它重建插件列表
    rebuildPlugins(jQuery('#type').val(), '');
    jQuery("#inputs-box").html('<div class="alert alert-info">选择插件后会自动加载该插件所需参数</div>');
  } catch (e) {
    alert('打开新增弹窗失败：' + (e && e.message ? e.message : e));
    throw e;
  }
}
function editframe(id){
  var ii = layer.load(2, {shade:[0.1,'#fff']});
  $.ajax({
    type:'GET', url:'ajax_pay.php?act=getChannel&id='+id, dataType:'json',
    success:function(data){
      layer.close(ii);
      if(data.code!=0){ layer.alert(data.msg,{icon:2}); return; }
      var d = data.data;
      showModal();
      $("#modal-title").html("修改支付通道");
      $("#id").val(d.id);
      $("#name").val(d.name||'');
            // 先定支付方式，再按它重建插件列表并保留原插件
      $("#type").val(d.type);
      rebuildPlugins(d.type, d.plugin);
      $("#plugin").val(d.plugin);
      $("#scene").val(d.scene!==undefined && d.scene!==null ? d.scene : 0);
      $("#weight").val(d.weight||10);
      $("#status").val(d.status);
      $("#minmoney").val(d.minmoney||0);
      $("#maxmoney").val(d.maxmoney||0);
      loadInputs(d.plugin, d);
    },
    error:function(){ layer.close(ii); layer.msg('服务器错误'); }
  });
}
function loadInputs(plugin, values){
  if(!plugin){ $("#inputs-box").html(''); return; }
  var ii = layer.load(2, {shade:[0.1,'#fff']});
  $.ajax({
    type:'GET', url:'ajax_pay.php?act=pluginInputs&plugin='+encodeURIComponent(plugin), dataType:'json',
    success:function(data){
      layer.close(ii);
      if(data.code!=0){ $("#inputs-box").html('<div class="alert alert-danger">'+data.msg+'</div>'); return; }
      var inputs = data.data.inputs || {}, html = '<hr/><h4 style="margin-bottom:14px">接口参数（由插件自动生成）</h4>';
      var n = 0;
      for(var k in inputs){
        var cfg = inputs[k], val = (values && values[k]!==undefined && values[k]!=='') ? values[k] : '';
        var fname = (FIXED.indexOf(k)>=0) ? k : 'extra['+k+']';
        var label = (typeof cfg==='object') ? (cfg.name||k) : cfg;
        var note  = (typeof cfg==='object' && cfg.note) ? '<span class="help-block">'+cfg.note+'</span>' : '';
        html += '<div class="form-group"><label class="col-sm-2 control-label">'+label+'</label><div class="col-sm-10">';
        if(typeof cfg==='object' && cfg.type=='select'){
          html += '<select name="'+fname+'" class="form-control">';
          for(var ov in cfg.options){
            html += '<option value="'+ov+'"'+(String(val)===String(ov)?' selected':'')+'>'+cfg.options[ov]+'</option>';
          }
          html += '</select>';
        }else if(typeof cfg==='object' && cfg.type=='textarea'){
          html += '<textarea name="'+fname+'" class="form-control" rows="4">'+val+'</textarea>';
        }else{
          html += '<input type="text" name="'+fname+'" class="form-control" value="'+val+'"/>';
        }
        html += note + '</div></div>';
        n++;
      }
      html += (n===0 ? '<div class="alert alert-warning">该插件未声明参数</div>' : '');
      var sels = data.data.select || {};
      var skeys = [];
      for(var sk in sels){ skeys.push(sk); }
      if(skeys.length){
        var cur = (values && values.apptype!==undefined && values.apptype!==null) ? values.apptype : '';
        if(typeof cur === 'string') cur = cur.split(',');
        if(!Array.isArray(cur)) cur = [];
        html += '<div class="form-group"><label class="col-sm-2 control-label">已签约接口</label><div class="col-sm-10">';
        html += '<input type="hidden" name="apptype_present" value="1"/>';
        for(var si=0; si<skeys.length; si++){
          var sv = skeys[si];
          var on = false;
          for(var ci=0; ci<cur.length; ci++){ if(String(cur[ci])===String(sv)){ on=true; break; } }
          html += '<label style="margin-right:14px;font-weight:normal;cursor:pointer">'
            + '<input type="checkbox" name="apptype[]" value="'+sv+'"'+(on?' checked':'')+'> '
            + sels[sv] + '</label>';
        }
        html += '<span class="help-block">只勾选已在支付宝/微信等平台签约的产品；一个都不勾会无法发起支付</span>';
        html += '</div></div>';
      }
      if(data.data.note) html += '<div class="alert alert-warning">'+data.data.note+'</div>';
      $("#inputs-box").html(html);
    },
    error:function(){ layer.close(ii); layer.msg('服务器错误'); }
  });
}
function save(){
  if($("#type").val()==''){ layer.alert('请选择支付方式',{icon:2}); return false; }
  if($("#plugin").val()==''){ layer.alert('请选择支付插件',{icon:2}); return false; }
    // 插件必须支持所选支付方式
  if(!pluginSupport($("#plugin").val(), $("#type").val())){
    layer.alert('所选插件不支持「' + $("#type option:selected").text() + '」，请更换插件或支付方式',{icon:2});
    return false;
  }
  var ii = layer.load(2, {shade:[0.1,'#fff']});
  $.ajax({
    type:'POST', url:'ajax_pay.php?act=saveChannel', data:$("#form-store").serialize(), dataType:'json',
    success:function(data){
      layer.close(ii);
      if(data.code==0){ layer.msg(data.msg,{icon:1}); setTimeout(function(){ location.reload(); },800); }
      else layer.alert(data.msg,{icon:2});
    },
    error:function(){ layer.close(ii); layer.msg('服务器错误'); }
  });
}
function setStatus(id,status){
  var ii = layer.load(2, {shade:[0.1,'#fff']});
  $.ajax({
    type:'GET', url:'ajax_pay.php?act=setChannelStatus&id='+id+'&status='+status, dataType:'json',
    success:function(data){
      layer.close(ii);
      if(data.code==0){ layer.msg(data.msg,{icon:1}); setTimeout(function(){ location.reload(); },600); }
      else layer.alert(data.msg,{icon:2});
    },
    error:function(){ layer.close(ii); layer.msg('服务器错误'); }
  });
}
function delItem(id){
  layer.confirm('确定删除该通道？',{icon:3,title:'警告'},function(index){
    layer.close(index);
    var ii = layer.load(2, {shade:[0.1,'#fff']});
    $.ajax({
      type:'GET', url:'ajax_pay.php?act=delChannel&id='+id, dataType:'json',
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
