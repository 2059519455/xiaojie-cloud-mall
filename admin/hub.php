<?php
include "../includes/common.php";
$title = "站长联动";
include "./head.php";
if ($islogin != 1) exit("<script language='javascript'>window.location.href='./login.php';</script>");
require_once __DIR__ . '/includes/HubClient.php';
$hub = new HubClient($DB);
$cfg = $hub->cfg();
$bound = $hub->bound();
$domain = HubClient::currentDomain();
$tab = preg_replace('/[^a-z]/', '', (string)(isset($_GET['tab']) ? $_GET['tab'] : 'config'));
if (!in_array($tab, array('config','source','chat','rank','style'), true)) $tab = 'config';
$tabs = array('config'=>'附加配置','source'=>'货源 / 支付','chat'=>'聊天室','rank'=>'营业额双榜','style'=>'模板市场');
?>
<style>
.hubchat{display:flex;flex-direction:column;gap:14px;height:360px;overflow-y:auto;border:1px solid #ddd;border-radius:8px;padding:14px;background:#ededed;margin-bottom:10px}
.hubchat-row{display:flex;align-items:flex-start;gap:8px}
.hubchat-row.me{flex-direction:row-reverse}
.hubchat-avatar{position:relative;width:36px;height:36px;border-radius:6px;flex-shrink:0;background:#cbd5e1;color:#fff;display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:700;overflow:hidden}
.hubchat-avatar img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}
.hubchat-row.me .hubchat-avatar{background:#07c160}
.hubchat-main{max-width:calc(100% - 90px);display:flex;flex-direction:column}
.hubchat-row.me .hubchat-main{align-items:flex-end}
.hubchat-name{font-size:11px;color:#94a3b8;margin-bottom:3px;word-break:break-all}
.hubchat-bubble{padding:8px 12px;border-radius:8px;background:#fff;color:#1e293b;font-size:13.5px;line-height:1.5;word-break:break-word;box-shadow:0 1px 2px rgba(15,23,42,.06)}
.hubchat-row.me .hubchat-bubble{background:#95ec69;color:#111}
.hubchat-time{font-size:10.5px;color:#94a3b8;margin-top:3px}
</style>
<script>
function hubNotify(r){
  var msg = r ? (r.msg || (Number(r.code)===0?'操作成功':'操作失败')) : '请求失败，请稍后重试';
  var icon = r && Number(r.code)===0 ? 1 : 2;
  if(typeof layer === 'undefined' || !layer.msg){alert(msg);return;}
  layer.msg(msg,{icon:icon});
}
</script>
<div class="col-xs-12 col-sm-10 col-lg-8 center-block" style="float:none;">
<div class="panel panel-default">
  <div class="panel-heading"><h3 class="panel-title"><i class="fa fa-sitemap"></i> 站长联动 · <?php echo $tabs[$tab]; ?></h3></div>
  <div class="panel-body">

<?php if($tab==='config'): ?>
  <div class="alert alert-info">
    本站域名：<b><?php echo htmlspecialchars($domain, ENT_QUOTES, 'UTF-8'); ?></b>　绑定状态：<?php if($bound){ ?><span class="label label-success">已验证接入（<?php echo htmlspecialchars($cfg['station_id'], ENT_QUOTES, 'UTF-8'); ?>）</span><?php } else { ?><span class="label label-warning">未绑定</span><?php } ?>
    <br>请先到 <a href="<?php echo HubClient::PORTAL; ?>login.php" target="_blank" rel="noopener noreferrer">站长联动中心</a> 注册账号并「添加站点」，获取一次性归属权验证码后在此完成验证。
  </div>
  <form id="form-bind" class="form-horizontal">
    <div class="form-group"><label class="col-sm-3 control-label">门户账号</label><div class="col-sm-9"><input class="form-control" name="username" value="<?php echo htmlspecialchars(isset($cfg['username'])?$cfg['username']:'', ENT_QUOTES, 'UTF-8'); ?>" required></div></div>
    <div class="form-group"><label class="col-sm-3 control-label">门户密码</label><div class="col-sm-9"><input class="form-control" type="password" name="password" required></div></div>
    <div class="form-group"><label class="col-sm-3 control-label">归属权验证码</label><div class="col-sm-9"><input class="form-control" name="verify_code" placeholder="首次绑定时填写；已验证站点可留空直接重取密钥"></div></div>
    <div class="form-group"><div class="col-sm-9 col-sm-offset-3">
      <button class="btn btn-primary" type="submit"><i class="fa fa-check"></i> 验证并接入</button>
    </div></div>
  </form>
  <hr>
  <p class="text-muted">附加配置仅保存本站的站点 ID 与密钥（用于联动接口 HMAC 签名），门户密码不落库；验证依据是「账号密码 + 归属验证码 + 本站域名」。</p>
<script>
$('#form-bind').submit(function(e){
  e.preventDefault();var idx=layer.msg('验证中...',{icon:16,time:0});
  $.post('hub_ajax.php',$('#form-bind').serialize()+'&act=bind',function(r){
    layer.close(idx);hubNotify(r);
    if(Number(r.code)===0)setTimeout(function(){location.reload();},800);
  },'json').fail(function(){layer.close(idx);layer.msg('请求失败，请稍后重试',{icon:2});});
});
</script>
<?php endif; ?>

<?php if($tab==='source'): ?>
  <div id="sourceBox"><p class="text-muted">加载中...</p></div>
<script>
function esc(s){return $('<div>').text(String(s==null?'':s)).html();}
$.get('hub_ajax.php?act=sources',function(r){
  if(Number(r.code)!==0){hubNotify(r);$('#sourceBox').html('<p class="text-muted">加载失败</p>');return;}
  var d=r.data||{},ss=d.sources||[],ps=d.pays||[],h='';
  h+='<h4><i class="fa fa-truck"></i> 货源站展示</h4>';
  h+= ss.length?'<table class="table table-striped table-bordered"><thead><tr><th>名称</th><th>分类</th><th>简介</th><th>联系方式</th><th>链接</th></tr></thead><tbody>'+ss.map(function(s){return '<tr><td><b>'+esc(s.name)+'</b></td><td>'+esc(s.category)+'</td><td>'+esc(s.intro)+'</td><td>'+esc(s.contact)+'</td><td>'+(s.url?'<a href="'+esc(s.url)+'" target="_blank" rel="noopener noreferrer">访问</a>':'')+'</td></tr>';}).join('')+'</tbody></table>':'<p class="text-muted">暂无收录</p>';
  h+='<h4 style="margin-top:20px"><i class="fa fa-credit-card"></i> 支付平台展示</h4>';
  h+= ps.length?'<table class="table table-striped table-bordered"><thead><tr><th>名称</th><th>通道</th><th>费率</th><th>简介</th><th>链接</th></tr></thead><tbody>'+ps.map(function(s){return '<tr><td><b>'+esc(s.name)+'</b></td><td>'+esc(s.channel)+'</td><td>'+esc(s.fee)+'</td><td>'+esc(s.intro)+'</td><td>'+(s.url?'<a href="'+esc(s.url)+'" target="_blank" rel="noopener noreferrer">访问</a>':'')+'</td></tr>';}).join('')+'</tbody></table>':'<p class="text-muted">暂无收录</p>';
  $('#sourceBox').html(h);
},'json');
</script>
<?php endif; ?>

<?php if($tab==='chat'): $mySid = isset($cfg['station_id']) ? $cfg['station_id'] : ''; ?>
  <div class="hubchat" id="chatBox"><div class="text-center text-muted" style="padding:24px">正在加载消息...</div></div>
  <div class="input-group">
    <input class="form-control" id="chatInput" maxlength="500" placeholder="输入聊天内容（1-500字）">
    <span class="input-group-btn"><button class="btn btn-primary" id="chatSend">发送</button></span>
  </div>
<script>
var sinceId=0, mySid=<?php echo json_encode($mySid); ?>;
function esc(s){return $('<div>').text(String(s==null?'':s)).html();}
function chatEmpty(txt,err){
  if(err && $('#chatBox .hubchat-row').length){$('#chatBox .chat-err').remove();$('#chatBox').append('<div class="chat-err text-center text-danger" style="padding:8px">'+esc(txt)+' <a href="javascript:;" onclick="loadChat()">点击重试</a></div>');return;}
  $('#chatBox').html('<div class="text-center '+(err?'text-danger':'text-muted')+'" style="padding:24px">'+esc(txt)+(err?'<br><a href="javascript:;" onclick="loadChat()">点击重试</a>':'')+'</div>');
}
function loadChat(){
  $.get('hub_ajax.php?act=chat_pull&since_id='+sinceId,function(r){
    if(Number(r.code)!==0){chatEmpty(r.msg||'加载失败',true);hubNotify(r);return;}
    var msgs=r.data.messages||[];
    $('#chatBox .chat-err, #chatBox .text-center').remove();
    msgs.forEach(function(m){
      var me=(mySid && m.station_id===mySid), name=esc(m.domain||m.nickname||''), av=name.charAt(0).toUpperCase()||'?';
      var qq=String(m.qq||''), avHtml=qq?av+'<img src="https://q.qlogo.cn/headimg_dl?dst_uin='+encodeURIComponent(qq)+'&amp;spec=100" alt="" onerror="this.remove()">':av;
      $('#chatBox').append('<div class="hubchat-row'+(me?' me':'')+'">'+
        '<div class="hubchat-avatar">'+avHtml+'</div>'+
        '<div class="hubchat-main"><div class="hubchat-name">'+name+'</div>'+
        '<div class="hubchat-bubble">'+esc(m.content)+'</div>'+
        '<div class="hubchat-time">'+esc(m.addtime)+'</div></div></div>');
    });
    if(!$('#chatBox .hubchat-row').length)chatEmpty('暂无消息，来发第一条吧');
    else $('#chatBox').scrollTop($('#chatBox')[0].scrollHeight);
    sinceId=r.data.since_id||sinceId;
  },'json').fail(function(){chatEmpty('网络异常，加载失败',true);});
}
function askQQ(){
  layer.prompt({title:'请填写QQ号（用于聊天室实时头像）',formType:0,value:'',placeholder:'5-12位数字QQ号'},function(v,idx){
    v=String(v||'').trim();
    if(!/^[1-9][0-9]{4,11}$/.test(v)){layer.msg('请填写正确的QQ号（5-12位数字）',{icon:2});return;}
    var ld=layer.msg('保存中...',{icon:16,time:0});
    $.post('hub_ajax.php',{act:'set_qq',qq:v},function(r){
      layer.close(ld);hubNotify(r);if(Number(r.code)===0){layer.close(idx);loadChat();}
    },'json').fail(function(){layer.close(ld);layer.msg('请求失败',{icon:2});});
  });
}
$('#chatSend').click(function(){
  var c=$('#chatInput').val().trim();if(!c){hubNotify({code:-1,msg:'请输入聊天内容'});return;}
  var btn=$('#chatSend').prop('disabled',true);
  $.post('hub_ajax.php',{act:'chat_send',content:c},function(r){
    btn.prop('disabled',false);hubNotify(r);
    if(Number(r.code)===0){$('#chatInput').val('');loadChat();}
    else if(String(r.msg||'').indexOf('QQ')>=0) askQQ();
  },'json').fail(function(){btn.prop('disabled',false);hubNotify({code:-1,msg:'发送失败，请稍后重试'});});
});
$('#chatInput').keydown(function(e){if(e.keyCode===13)$('#chatSend').click();});
loadChat();setInterval(loadChat,15000);
</script>
<?php endif; ?>

<?php if($tab==='rank'): ?>
  <div style="margin-bottom:12px">
    <button class="btn btn-default rank-p" data-p="day">日榜</button>
    <button class="btn btn-primary rank-p" data-p="month">月榜</button>
    <button class="btn btn-default rank-p" data-p="all">总榜</button>
    <button class="btn btn-success pull-right" id="btnReport"><i class="fa fa-refresh"></i> 立即上报本站今日数据</button>
  </div>
  <h4>支付流水榜</h4><table class="table table-striped table-bordered" id="payRank"><thead><tr><th>#</th><th>站点</th><th>支付流水(¥)</th><th>笔数</th></tr></thead><tbody></tbody></table>
  <h4 style="margin-top:20px">订单营业额榜</h4><table class="table table-striped table-bordered" id="ordRank"><thead><tr><th>#</th><th>站点</th><th>订单营业额(¥)</th><th>笔数</th></tr></thead><tbody></tbody></table>
<script>
function esc(s){return $('<div>').text(String(s==null?'':s)).html();}
function loadRank(p){
  $.get('hub_ajax.php?act=rank&period='+p,function(r){
    if(Number(r.code)!==0){hubNotify(r);return;}
    var a=r.data.pay_rank||[],b=r.data.order_rank||[],h1='',h2='';
    if(!a.length)h1='<tr><td colspan="4" class="text-center text-muted">暂无数据</td></tr>';
    a.forEach(function(x,i){h1+='<tr><td>'+(i+1)+'</td><td>'+esc(x.sitename)+'</td><td><b>'+Number(x.pay_amount).toFixed(2)+'</b></td><td>'+x.pay_count+'</td></tr>';});
    if(!b.length)h2='<tr><td colspan="4" class="text-center text-muted">暂无数据</td></tr>';
    b.forEach(function(x,i){h2+='<tr><td>'+(i+1)+'</td><td>'+esc(x.sitename)+'</td><td><b>'+Number(x.order_amount).toFixed(2)+'</b></td><td>'+x.order_count+'</td></tr>';});
    $('#payRank tbody').html(h1);$('#ordRank tbody').html(h2);
  },'json');
}
$('.rank-p').click(function(){$('.rank-p').removeClass('btn-primary').addClass('btn-default');$(this).addClass('btn-primary').removeClass('btn-default');loadRank($(this).data('p'));});
$('#btnReport').click(function(){var idx=layer.msg('上报中...',{icon:16,time:0});$.post('hub_ajax.php',{act:'report'},function(r){layer.close(idx);hubNotify(r);if(Number(r.code)===0)loadRank('month');},'json').fail(function(){layer.close(idx);layer.msg('请求失败，请稍后重试',{icon:2});});});
loadRank('month');
</script>
<?php endif; ?>

<?php if($tab==='style'): ?>
  <div class="alert alert-info">模板市场由官方审核，可预览、下载并一键启用为本站首页模板（启用逻辑与「网站模板」一致）。也可上传自己的模板包投稿审核（≤5MB，仅拒绝加密文件）。</div>
  <form id="form-up" style="border:1px dashed #ccc;padding:12px;border-radius:6px;margin-bottom:16px">
    <input type="hidden" name="act" value="upload_style">
    <div class="row" style="margin-bottom:8px">
      <div class="col-sm-3"><input class="form-control" name="title" placeholder="模板标题" required></div>
      <div class="col-sm-3"><input class="form-control" name="name" placeholder="模板目录名(字母数字)" required></div>
      <div class="col-sm-2"><input class="form-control" name="category" value="通用" placeholder="分类"></div>
      <div class="col-sm-2"><input class="form-control" name="version" value="1.0" placeholder="版本"></div>
    </div>
    <div class="row">
      <div class="col-sm-6"><input type="file" name="file" accept=".zip" required></div>
      <div class="col-sm-6"><button class="btn btn-primary" type="submit"><i class="fa fa-upload"></i> 提交审核</button></div>
    </div>
  </form>
  <div class="row" id="styleGrid"></div>
<script>
function esc(s){return $('<div>').text(String(s==null?'':s)).html();}
function loadStyles(){
  $.get('hub_ajax.php?act=styles',function(r){
    if(Number(r.code)!==0){hubNotify(r);$('#styleGrid').html('<div class="col-xs-12 text-muted">加载失败</div>');return;}
    var ls=r.data.styles||[],h='';
    if(!ls.length)h='<div class="col-xs-12 text-muted">暂无过审模板</div>';
    ls.forEach(function(s){
      var img=s.preview_url?'<img src="'+esc(s.preview_url)+'" style="width:100%;height:140px;object-fit:cover">':'<div style="height:140px;background:#f5f5f5;line-height:140px;text-align:center;color:#999">暂无预览图</div>';
      h+='<div class="col-sm-6 col-md-4" style="margin-bottom:16px"><div class="thumbnail">'+img+
        '<div class="caption"><h4>'+esc(s.title)+'</h4><p class="text-muted">目录：'+esc(s.name)+' · '+esc(s.version)+' · 下载 '+s.downloads+'</p>'+
        '<p>'+(s.preview_url?'<a href="'+esc(s.preview_url)+'" target="_blank" class="btn btn-default btn-xs"><i class="fa fa-eye"></i> 预览</a> ':'')+
        '<button class="btn btn-primary btn-xs" onclick="installStyle('+s.id+',\''+esc(s.name).replace(/'/g,"\\'")+'\')"><i class="fa fa-download"></i> 下载并启用</button></p></div></div></div>';
    });
    $('#styleGrid').html(h);
  },'json');
}
function installStyle(id,name){
  layer.confirm('确认下载模板「'+name+'」并启用为本站首页模板？当前模板会先自动备份。',{icon:3,title:'提示'},function(idx){
    layer.close(idx);
    var ld=layer.msg('下载并启用中...',{icon:16,time:0});
    $.post('hub_ajax.php',{act:'install_style',id:id,name:name},function(r){
      layer.close(ld);hubNotify(r);if(Number(r.code)===0&&r.data&&r.data.preview){window.open(r.data.preview,'_blank');}
    },'json').fail(function(){layer.close(ld);layer.msg('请求失败，请稍后重试',{icon:2});});
  });
}
$('#form-up').submit(function(e){
  e.preventDefault();var ld=layer.msg('提交中...',{icon:16,time:0});
  $.ajax({url:'hub_ajax.php',type:'POST',data:new FormData(this),processData:false,contentType:false,
    success:function(r){layer.close(ld);hubNotify(r);if(Number(r.code)===0){$('#form-up')[0].reset();}},
    error:function(){layer.close(ld);layer.msg('上传失败',{icon:2});}});
});
loadStyles();
</script>
<?php endif; ?>
  </div>
</div>
</div>
<?php include "./foot.php"; ?>
