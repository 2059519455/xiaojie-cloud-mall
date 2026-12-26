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
.hubchat-avatar{position:relative;width:36px;height:36px;border-radius:6px;flex-shrink:0;background:#cbd5e1;color:#fff;display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:700;overflow:hidden;cursor:pointer;user-select:none;-webkit-user-select:none;touch-action:manipulation}
.hubchat-avatar img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}
.hubchat-row.me .hubchat-avatar{background:#07c160}
.hubchat-main{max-width:calc(100% - 90px);display:flex;flex-direction:column;cursor:pointer;user-select:none;-webkit-user-select:none;touch-action:manipulation}
.hubchat-row.me .hubchat-main{align-items:flex-end}
.hubchat-name{font-size:11px;color:#94a3b8;margin-bottom:3px;word-break:break-all}
.hubchat-bubble{padding:8px 12px;border-radius:8px;background:#fff;color:#1e293b;font-size:13.5px;line-height:1.5;word-break:break-word;box-shadow:0 1px 2px rgba(15,23,42,.06)}
.hubchat-row.me .hubchat-bubble{background:#95ec69;color:#111}
.hubchat-time{font-size:10.5px;color:#94a3b8;margin-top:3px}
.hubchat-row.sys{justify-content:center}
.hubchat-sys{background:#dcdcdc;color:#64748b;border-radius:14px;padding:6px 14px;font-size:12.5px;text-align:center;max-width:82%}
.hubchat-sys-tag{display:inline-block;background:#334155;color:#fff;border-radius:4px;padding:1px 6px;font-size:11px;margin-right:6px}
.hubchat-recall{display:flex;justify-content:center}
.hubchat-recall-tip{background:#dcdcdc;color:#64748b;border-radius:14px;padding:5px 14px;font-size:12px}
.hubchat-reedit{color:#2563eb;cursor:pointer;margin-left:8px;font-weight:600}
.hubchat-quote{background:rgba(15,23,42,.06);border-left:3px solid #94a3b8;border-radius:4px;padding:4px 8px;font-size:11.5px;color:#64748b;margin-bottom:4px;cursor:pointer}
.hubchat-quote:hover{background:rgba(37,99,235,.09);border-left-color:#2563eb;color:#1e40af}
.hubchat-hl .hubchat-bubble,.hubchat-hl .hubchat-sys{outline:2px solid #f59e0b;outline-offset:2px}
.hubchat-at{color:#2563eb;font-weight:600}
#chatQuoteBar{margin-bottom:8px;padding:8px 12px;border:1px solid #93c5fd;border-left:3px solid #2563eb;background:#eff6ff;border-radius:8px;font-size:12.5px;color:#1e40af}
#chatQuoteBar .qb-content{color:#475569;margin-top:4px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.cli-pop{position:fixed;z-index:9999;background:#fff;border:1px solid #e2e8f0;border-radius:8px;box-shadow:0 6px 24px rgba(15,23,42,.18);padding:6px;display:flex;flex-wrap:wrap;gap:6px;max-width:min(92vw,400px)}
.cli-pop button{border:0;background:#f1f5f9;color:#1e293b;padding:7px 12px;border-radius:6px;font-size:12.5px;cursor:pointer;white-space:nowrap}
.cli-pop button:hover{background:#e2e8f0}
.cli-pop button.cli-pop-danger{background:#fee2e2;color:#dc2626}
.cli-pop button.cli-pop-danger:hover{background:#fecaca}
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
    本站为小杰云商城，已原生内置「站长联动」客户端，无需下载或上传任何客户端文件。<br>
    本站域名：<b><?php echo htmlspecialchars($domain, ENT_QUOTES, 'UTF-8'); ?></b>　接入方式：<span class="label label-info">原生内置</span>　绑定状态：<?php if($bound){ ?><span class="label label-success">已验证接入（<?php echo htmlspecialchars($cfg['station_id'], ENT_QUOTES, 'UTF-8'); ?>）</span><?php } else { ?><span class="label label-warning">未绑定</span><?php } ?>
    <br>请先到 <a href="<?php echo HubClient::PORTAL; ?>login.php" target="_blank" rel="noopener noreferrer">站长联动中心</a> 注册账号并「添加站点」，获取一次性归属权验证码后在此完成验证；验证通过后将自动完成签名握手并接入联动。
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
  <div id="chatMuteTip" style="display:none;margin-bottom:8px;padding:8px 12px;border-radius:6px;background:#fef3c7;color:#92400e;font-size:13px"></div>
  <div id="chatQuoteBar" style="display:none"></div>
  <div class="cli-pop" id="cliPop" style="display:none"></div>
  <div class="input-group">
    <input class="form-control" id="chatInput" maxlength="500" placeholder="输入聊天内容（1-500字，长按头像可 @ 对方）">
    <span class="input-group-btn"><button class="btn btn-primary" id="chatSend" type="button">发送</button><button class="btn btn-default" id="chatRefreshBtn" type="button" title="刷新聊天">刷新</button></span>
  </div>
<script>
var sinceId=0, mySid=<?php echo json_encode($mySid); ?>, quoteId=0;
function esc(s){return $('<div>').text(String(s==null?'':s)).html();}
function rich(s){return esc(s).replace(/@([\w\.\-\u4e00-\u9fa5]+)/g,'<span class="hubchat-at">@$1</span>');}
function chatEmpty(txt,err){
  if(err && $('#chatBox .hubchat-row').length){$('#chatBox .chat-err').remove();$('#chatBox').append('<div class="chat-err text-center text-danger" style="padding:8px">'+esc(txt)+' <a href="javascript:;" onclick="loadChat()">点击重试</a></div>');return;}
  $('#chatBox').html('<div class="text-center '+(err?'text-danger':'text-muted')+'" style="padding:24px">'+esc(txt)+(err?'<br><a href="javascript:;" onclick="loadChat()">点击重试</a>':'')+'</div>');
}
function cliMsgName(m){
  return (m.sender_role==='admin'||m.sender_role==='system')?(m.admin_nickname||m.nickname||'管理员'):(m.domain||m.nickname||'');
}
function setCliQuote(id,label,content){
  quoteId=id;
  $('#chatQuoteBar').show().html('引用 '+esc(label)+'：<span class="qb-content">'+esc(content||'')+'</span>'+
    ' <a href="javascript:;" style="float:right;margin-left:8px" onclick="clearCliQuote()">取消</a>');
  $('#chatInput').focus();
  layer.msg('已引用 '+label,{icon:1,time:1200});
}
function clearCliQuote(){quoteId=0;$('#chatQuoteBar').hide();}
function reeditCliMsg(id){
  var m=window.__cliMsgs&&window.__cliMsgs[id];
  if(!m){layer.msg('消息已过期',{icon:2});return;}
  var inp=$('#chatInput');
  inp.val(String(m.content||'')).focus();
  try{inp[0].setSelectionRange(inp.val().length,inp.val().length);}catch(e){}
  layer.msg('已填入输入框，修改后点发送',{icon:1,time:1500});
}
function jumpCliToMsg(id){
  id=Number(id)||0;
  if(id<=0)return;
  var $box=$('#chatBox'), $t=$box.find('.hubchat-row[data-mid="'+id+'"]').first();
  if(!$t.length){layer.msg('原消息已不在当前记录中',{icon:2,time:1500});return;}
  var top=$t.position().top+$box.scrollTop()-$box.height()/2+$t.outerHeight()/2;
  $box.stop(true).animate({scrollTop:Math.max(0,top)},220);
  $t.addClass('hubchat-hl');
  setTimeout(function(){$t.removeClass('hubchat-hl');},1800);
}
function copyCliText(t){
  t=String(t==null?'':t);
  var ok=false;
  var ta=$('<textarea>').val(t).css({position:'fixed',left:'0',top:'0',width:'2px',height:'2px',opacity:'0.01',zIndex:'-1'}).appendTo('body');
  ta[0].focus();ta[0].select();
  try{ta[0].setSelectionRange(0,t.length);}catch(e){}
  try{ok=document.execCommand('copy');}catch(e){ok=false;}
  ta.remove();
  if(ok){layer.msg('已复制',{icon:1,time:1200});return;}
  if(navigator.clipboard&&navigator.clipboard.writeText)navigator.clipboard.writeText(t).then(function(){layer.msg('已复制',{icon:1,time:1200});},function(){cliCopyManual(t);});
  else cliCopyManual(t);
}
function cliCopyManual(t){
  layer.open({type:1,title:'复制内容',area:['92%','auto'],maxWidth:'420px',
    content:'<div style="padding:14px"><textarea readonly class="form-control" rows="3" onclick="this.select()">'+esc(t)+'</textarea><p class="text-muted" style="margin:8px 0 0;font-size:12px">长按或选中文本即可复制</p></div>',
    btn:['关闭']});
}
function recallCliMsg(id){
  var map=window.__cliMsgs||{}, old=map[id]?$.extend({},map[id]):null;
  if(map[id]){map[id].status=2;map[id].can_recall=0;map[id].can_reedit=1;renderCliAll('keep');}
  $.post('hub_ajax.php',{act:'chat_recall',id:id},function(r){
    if(Number(r.code)===0){layer.msg('撤回成功',{icon:1,time:1200});loadChat('keep');}
    else{if(old&&map[id]){map[id]=old;renderCliAll('keep');}layer.msg(r.msg||'撤回失败',{icon:2});loadChat('keep');}
  },'json').fail(function(){if(old&&map[id]){map[id]=old;renderCliAll('keep');}layer.msg('撤回请求失败，请检查网络',{icon:2});});
}
function hideCliPop(){$('#cliPop').hide().empty();}
function placeCliPop($pop,x,y){
  $pop.show();
  var w=$pop.outerWidth(),h=$pop.outerHeight(),vw=$(window).width(),vh=$(window).height();
  var left=Math.max(8,Math.min((x||vw/2)-w/2,vw-w-8));
  var top=(y||vh/2)-h-12;
  if(top<8)top=Math.min((y||vh/2)+16,vh-h-8);
  $pop.css({left:left+'px',top:top+'px'});
}
function cliPopAct(op){
  var m=$('#cliPop').data('m')||{};
  hideCliPop();
  if(op==='quote'){setCliQuote(Number(m.id),cliMsgName(m),m.content||'');return;}
  if(op==='copy'){copyCliText(m.content||'');return;}
  if(op==='recall')recallCliMsg(Number(m.id));
}
function showCliMsgMenu(m,x,y){
  hideCliPop();
  var isSys=(m.sender_role==='system');
  $('#cliPop').data('m',m).html(
    (isSys?'':'<button type="button" onclick="cliPopAct(\'quote\')">引用</button>')+
    '<button type="button" onclick="cliPopAct(\'copy\')">复制</button>'+
    (Number(m.can_recall)===1?'<button type="button" class="cli-pop-danger" onclick="cliPopAct(\'recall\')">撤回</button>':'')
  );
  placeCliPop($('#cliPop'),x,y);
}
function bindCliLongPress($el,m,type){
  var timer=null,x=0,y=0;
  function pt(e){var t=(e.touches&&e.touches[0])||(e.changedTouches&&e.changedTouches[0])||e;x=Number(t.clientX)||0;y=Number(t.clientY)||0;}
  function fire(){timer=null;if(type==='avatar'){
    var name=cliMsgName(m),inp=$('#chatInput'),v=inp.val();
    inp.val(v+(v&&!/\s$/.test(v)?' ':'')+'@'+name+' ').focus();layer.msg('已 @ '+name,{icon:1});
  }else showCliMsgMenu(m,x,y);}
  function start(e){e.stopPropagation();pt(e);clearTimeout(timer);timer=setTimeout(fire,550);}
  function stop(e){e.stopPropagation();clearTimeout(timer);timer=null;}
  $el.on('touchstart mousedown',start).on('touchmove touchend mouseup mouseleave',stop);
  $el.on('contextmenu',function(e){e.preventDefault();e.stopPropagation();pt(e);stop(e);fire();});
}
$(document).on('mousedown touchstart',function(e){if(!$(e.target).closest('#cliPop'))hideCliPop();});
$('#chatBox').on('scroll',hideCliPop);
$(window).on('resize',hideCliPop);
var cliChatSig='', cliLoading=false, cliLastMaxId=0;
function cliMsgSig(m){
  return [m.id,m.status,m.content,m.can_recall,m.can_reedit,m.qq,m.domain,m.nickname,m.admin_nickname,m.admin_avatar,m.reply_to,m.reply_content].join(':');
}
function renderCliAll(scrollMode){
  var $box=$('#chatBox');
  var nearBottom=($box[0].scrollHeight-$box[0].scrollTop-$box[0].clientHeight)<90;
  var prevTop=$box.scrollTop(), prevH=$box[0].scrollHeight;
  var map=window.__cliMsgs||{}, keys=Object.keys(map).map(Number).sort(function(a,b){return a-b;});
  if(keys.length>200)keys=keys.slice(keys.length-200);
  var sig=keys.map(function(k){return cliMsgSig(map[k]);}).join('|');
  if(sig===cliChatSig){return;}
  cliChatSig=sig;
  var h='';
  for(var i=0;i<keys.length;i++){
    var m=map[keys[i]];
    if(Number(m.status)===2){
      var who0=cliMsgName(m), mine0=Number(m.can_reedit)===1;
      h+='<div class="hubchat-recall"><div class="hubchat-recall-tip">'+(mine0?'你':esc(who0))+'撤回了一条消息'+
        (mine0?'<span class="hubchat-reedit" data-reedit="'+Number(m.id)+'">重新编辑</span>':'')+'</div></div>';
      continue;
    }
    var isSys=(m.sender_role==='system'), isAdmin=(m.sender_role==='admin'||isSys);
    if(isSys){
      h+='<div class="hubchat-row sys" data-mid="'+Number(m.id)+'"><div class="hubchat-sys"><span class="hubchat-sys-tag">系统消息</span>'+rich(m.content)+'<div style="margin-top:3px;font-size:10.5px">'+esc(m.addtime)+'</div></div></div>';
      continue;
    }
    var name=esc(isAdmin?(m.admin_nickname||m.nickname||'管理员'):(m.domain||m.nickname||''));
    var av=name.charAt(0).toUpperCase()||'?';
    var avUrl=isAdmin?(m.admin_avatar||''):(m.qq?'https://q.qlogo.cn/headimg_dl?dst_uin='+encodeURIComponent(m.qq)+'&spec=100':'');
    var avHtml=av+(avUrl?'<img src="'+esc(avUrl)+'" alt="" onerror="this.remove()">':'');
    var me=(!isAdmin && mySid && String(m.station_id)===String(mySid));
    var quote=m.reply_to>0?'<div class="hubchat-quote" data-jump="'+Number(m.reply_to)+'" title="点击定位到原消息">引用 '+esc(m.reply_name||'消息')+'：'+esc(m.reply_content||'')+'</div>':'';
    h+='<div class="hubchat-row'+(me?' me':'')+'" data-mid="'+Number(m.id)+'">'+
      '<div class="hubchat-avatar" title="长按 @ TA">'+avHtml+'</div>'+
      '<div class="hubchat-main"><div class="hubchat-name">'+name+(isAdmin?' · 管理员':'')+'</div>'+
      quote+'<div class="hubchat-bubble">'+rich(m.content)+'</div>'+
      '<div class="hubchat-time">'+esc(m.addtime)+'</div></div></div>';
  }
  $box.html(h||'<div class="text-center text-muted" style="padding:24px">暂无消息，来发第一条吧</div>');
  $box.find('.hubchat-row[data-mid]').each(function(){
    var mid=Number($(this).attr('data-mid')), m=map[mid];if(!m||m.sender_role==='system')return;
    bindCliLongPress($(this).find('.hubchat-avatar'),m,'avatar');
    bindCliLongPress($(this).find('.hubchat-main'),m,'message');
  });
  $box.find('[data-jump]').on('click',function(){jumpCliToMsg(Number($(this).attr('data-jump')));});
  $box.find('[data-reedit]').on('click',function(){reeditCliMsg(Number($(this).attr('data-reedit')));});
  var maxId=keys.length?keys[keys.length-1]:0;
  if(scrollMode===true || (nearBottom && scrollMode!=='keep') || (maxId>cliLastMaxId && scrollMode!=='keep')) $box.scrollTop($box[0].scrollHeight);
  else $box.scrollTop(Math.max(0,prevTop+($box[0].scrollHeight-prevH)));
  cliLastMaxId=maxId;
}
function loadChat(scrollMode){
  if(cliLoading)return;
  cliLoading=true;
  var map=window.__cliMsgs||{}, known=Object.keys(map).slice(0,300).join(',');
  $.post('hub_ajax.php',{act:'chat_pull',sync_window:1,limit:80,known_ids:known},function(r){
    cliLoading=false;
    if(Number(r.code)!==0){
      if(!Object.keys(map).length)$('#chatBox').html('<div class="text-center text-danger" style="padding:24px">'+esc(r.msg||'加载失败')+' <a href="javascript:;" onclick="loadChat(true)">点击重试</a></div>');
      return;
    }
    if(!window.__cliMsgs)window.__cliMsgs={};
    var m2=window.__cliMsgs, msgs=r.data.messages||[], present={};
    for(var i=0;i<msgs.length;i++){m2[msgs[i].id]=msgs[i];present[Number(msgs[i].id)]=1;}
    var rem=r.data.removed_ids||[];
    for(var j=0;j<rem.length;j++){delete m2[rem[j]];delete m2[String(rem[j])];}
    var wmin=Number(r.data.window_min_id)||0;
    if(wmin>0){Object.keys(m2).forEach(function(id){if(Number(id)>=wmin&&!present[Number(id)])delete m2[id];});}
    if(r.data.global_mute||r.data.muted){$('#chatMuteTip').show().text(r.data.global_mute?'当前已全体禁言，暂不能发言':'本站已被禁言，暂不能发言');}
    else $('#chatMuteTip').hide();
    hideCliPop();
    renderCliAll(scrollMode);
  },'json').fail(function(){
    cliLoading=false;
    if(!Object.keys(window.__cliMsgs||{}).length)$('#chatBox').html('<div class="text-center text-danger" style="padding:24px">网络异常，加载失败 <a href="javascript:;" onclick="loadChat(true)">点击重试</a></div>');
  });
}
function askQQ(){
  layer.prompt({title:'请填写QQ号（用于聊天室实时头像）',formType:0,value:'',placeholder:'5-12位数字QQ号'},function(v,idx){
    v=String(v||'').trim();
    if(!/^[1-9][0-9]{4,11}$/.test(v)){layer.msg('请填写正确的QQ号（5-12位数字）',{icon:2});return;}
    var ld=layer.msg('保存中...',{icon:16,time:0});
    $.post('hub_ajax.php',{act:'set_qq',qq:v},function(r){
      layer.close(ld);hubNotify(r);if(Number(r.code)===0){layer.close(idx);loadChat(true);}
    },'json').fail(function(){layer.close(ld);layer.msg('请求失败',{icon:2});});
  });
}
$('#chatSend').click(function(){
  var c=$('#chatInput').val().trim();if(!c){hubNotify({code:-1,msg:'请输入聊天内容'});return;}
  var btn=$('#chatSend').prop('disabled',true);
  $.post('hub_ajax.php',{act:'chat_send',content:c,reply_to:quoteId},function(r){
    btn.prop('disabled',false);hubNotify(r);
    if(Number(r.code)===0){$('#chatInput').val('');clearCliQuote();loadChat(true);}
    else if(String(r.msg||'').indexOf('QQ')>=0) askQQ();
  },'json').fail(function(){btn.prop('disabled',false);hubNotify({code:-1,msg:'发送失败，请稍后重试'});});
});
$('#chatInput').keydown(function(e){if(e.keyCode===13&&!e.shiftKey){e.preventDefault();$('#chatSend').click();}});
$('#chatRefreshBtn').click(function(){loadChat(true);layer.msg('已刷新聊天消息',{icon:1,time:1000});});
document.addEventListener('visibilitychange',function(){if(!document.hidden)loadChat('keep');});
loadChat(true);setInterval(function(){if(!document.hidden)loadChat('keep');},4000);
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
