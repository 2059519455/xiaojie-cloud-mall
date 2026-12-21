<?php
// 通用批量对接 · 一页工作台
// 后端接口全部沿用：ajax_batch_docking.php / ajax_shop.php，零 DDL。
include "../includes/common.php";

// 标准插件系统的分类：复用 third_call(class_list)，保证任何情况都返回 JSON
if (isset($_REQUEST['act']) && $_REQUEST['act'] === 'cates') {
    if (ob_get_level() > 0) { @ob_clean(); }
    header('Content-Type: application/json; charset=utf-8');
    if (!isset($islogin) || $islogin != 1) {
        exit(json_encode(array('code'=>-1,'msg'=>'未登录或登录已失效'), JSON_UNESCAPED_UNICODE));
    }
    $sid = isset($_REQUEST['shequ']) ? intval($_REQUEST['shequ']) : 0;
    $row = $DB->getRow("select * from pre_shequ where id=:id limit 1", array(':id'=>$sid));
    if (!$row) { exit(json_encode(array('code'=>-1,'msg'=>'对接站点不存在 shequ='.$sid), JSON_UNESCAPED_UNICODE)); }

    $list = null; $err = ''; $raw = '';
    ob_start();
    try {
        $list = third_call($row['type'], $row, 'class_list');
    } catch (Throwable $e) {
        $err = '插件异常：'.$e->getMessage();
    }
    $raw = trim(ob_get_clean());

    // 插件若自己 echo/exit 了 JSON，优先采用它的输出
    if (!is_array($list) && $raw !== '') {
        $try = json_decode($raw, true);
        if (is_array($try)) { $list = (isset($try['data']) && is_array($try['data'])) ? $try['data'] : $try; }
        else { $err = '插件返回了非 JSON 输出：'.substr($raw, 0, 120); }
    }
    if ($list === false) { $err = '对接插件 class_list 返回 false（插件未装载或上游不通）'; $list = null; }
    if (is_string($list)) { $err = '上游返回：'.substr($list, 0, 160); $list = null; }
    // 部分插件失败时返回 ['_error'=>'...']，以前会被当成一条分类渲染
    if (is_array($list) && isset($list['_error'])) {
        $err = '上游返回：'.substr($list['_error'], 0, 160);
        $list = null;
    }
    if ($err !== '' || !is_array($list)) {
        exit(json_encode(array('code'=>-1,'msg'=>($err !== '' ? $err : '分类获取失败：返回不是数组')), JSON_UNESCAPED_UNICODE));
    }

    $out = array();
    foreach ($list as $k => $r) {
        if (is_array($r)) {
            if (isset($r['_error'])) continue;
            $cid  = isset($r['cid']) ? $r['cid'] : (isset($r['id']) ? $r['id'] : $k);
            $name = isset($r['name']) ? $r['name'] : ('分类 #'.$cid);
            if (isset($r['active']) && intval($r['active']) === 0) continue;
        } else {
            $cid  = $k;            // 兼容 ['cid' => '分类名'] 关联数组
            $name = $r;
        }
        if ($cid === '' || $cid === null || $cid === '_error') continue;
        $out[] = array('cid'=>(string)$cid, 'name'=>(string)$name);
    }
    if (!$out) {
        exit(json_encode(array('code'=>0,'msg'=>'上游返回了 0 个分类，请确认上游已添加并启用商品分类','data'=>array()), JSON_UNESCAPED_UNICODE));
    }
    exit(json_encode(array('code'=>0,'msg'=>'succ','data'=>$out), JSON_UNESCAPED_UNICODE));
}
$title = "通用批量对接";
include "./head.php";
if ($islogin != 1) { exit("<script language='javascript'>window.location.href='./login.php';</script>"); }
adminpermission("shop", 1);

$rs = $DB->query("SELECT * FROM pre_class WHERE active=1 order by sort asc");
$parentOptions = '<option value="">请选择分类</option><option value="0">不放在任何分类下</option>';
$classMap = array('0'=>'不放在任何分类下');
while ($res = $rs->fetch()) {
    $parentOptions .= '<option value="'.$res['cid'].'">'.htmlspecialchars($res['name']).'（已有）</option>';
    $classMap[$res['cid']] = $res['name'];
}

$rs = $DB->query("SELECT * FROM pre_shequ order by id asc");
$siteOptions = '<option value="">--请选择对接站点--</option>';
$sites = array(); $siteCount = 0; $shangzhanwl = false;
while ($res = $rs->fetch()) {
    $getInfo = \lib\Plugin::getConfig("third_".$res['type']);
    $support = (isset($getInfo['batchgoods']) && $getInfo['batchgoods'] == true)
        || in_array($res['type'], array('jiuwu','yile','zhike','shangzhanwl'));
    if (!$support) continue;
    $trad = in_array($res['type'], array('jiuwu','yile','zhike','shangzhanwl'));
    $names = array('jiuwu'=>'玖伍','yile'=>'亿乐','zhike'=>'直客','shangzhanwl'=>'商战网');
    $tag = isset($names[$res['type']]) ? $names[$res['type']] : (isset($getInfo['title']) ? $getInfo['title'] : $res['type']);
    $label = '['.$tag.'] '.$res['url'].($res['remark'] ? ' ('.$res['remark'].')' : '');
    $siteOptions .= '<option value="'.$res['id'].'">'.htmlspecialchars($label).'</option>';
    $sites[$res['id']] = array('n'=>$label, 't'=>$res['type'], 'trad'=>$trad?1:0);
    $siteCount++;
    if ($res['type'] === 'shangzhanwl') $shangzhanwl = true;
}

$rs = $DB->query("SELECT * FROM pre_price order by id asc");
$priceOptions = '<option value="">--请选择加价模板--</option><option value="0">不使用加价模板</option>';
$priceMeta = array('0'=>array('k'=>0,'p'=>0));
while ($res = $rs->fetch()) {
    $kind = $res['kind'] == 1 ? '元' : '倍';
    $priceOptions .= '<option value="'.$res['id'].'">'.htmlspecialchars($res['name']).'('.$res['p_2'].$kind.'|'.$res['p_1'].$kind.'|'.$res['p_0'].$kind.')</option>';
    $priceMeta[$res['id']] = array('k'=>intval($res['kind']), 'p'=>floatval($res['p_0']));
}

$sitesJson = json_encode($sites, JSON_UNESCAPED_UNICODE);
$classJson = json_encode($classMap, JSON_UNESCAPED_UNICODE);
$priceJson = json_encode($priceMeta, JSON_UNESCAPED_UNICODE);
$initSite  = isset($_GET['shequ']) ? intval($_GET['shequ']) : 0;
?>

<link rel="stylesheet" href="./assets/css/batchgoods.css?v=<?php echo @filemtime(__DIR__.'/assets/css/batchgoods.css'); ?>">

<div class="bg-wrap">
  <div class="bg-topbar">
    <span class="bg-site-chip"><span class="bg-dot" id="sitedot"></span><span id="chip">当前站点：<b>未选择</b></span></span>
    <div class="bg-top-actions">
      <button class="bg-ghost-btn" onclick="location.href='./cx-synchronization.php'">自动同步</button>
      <button class="bg-ghost-btn" onclick="resetAll()">重置</button>
    </div>
  </div>

  <div class="bg-grid">
    <!-- 左：数据选择 -->
    <div class="bg-card">
      <div class="bg-card-hd"><h2>数据选择</h2></div>
      <div class="bg-card-bd">
        <div class="bg-frow" id="f-site"><label>对接站点<span class="bg-req">*</span></label>
          <select id="site" onchange="onSite()"><?php echo $siteOptions; ?></select></div>
        <div class="bg-frow"><label>数据范围</label>
          <select id="range" onchange="refresh()">
            <option value="all">全部商品</option><option value="new">仅未对接商品</option>
            <option value="ok">仅已对接商品</option><option value="off">仅上游停售商品</option>
          </select></div>

        <!-- 分类多选：chips，手机端可点 -->
        <div class="bg-catebox" id="f-cate">
          <div class="bg-cate-hd">
            <span class="bg-lb">对接站分类<span class="bg-req">*</span></span>
            <input id="cateSearch" placeholder="筛选分类" oninput="renderCates()">
            <button class="bg-mini" onclick="cateAll()">全部分类</button>
            <button class="bg-mini" onclick="cateInv()">反选</button>
            <button class="bg-mini" onclick="cateClear()">清空</button>
          </div>
          <div class="bg-cate-list" id="cateList"></div>
          <div class="bg-cate-ft"><span>可多选</span><span>已选 <b id="cateN">0</b> 个</span></div>
        </div>

        <div class="bg-frow"><label>显示数量</label>
          <select id="limit" onchange="refresh()"><option value="5">5</option><option selected>30</option><option>50</option><option>100</option><option value="9999">全部</option></select></div>
        <?php if($shangzhanwl): ?>
        <div class="bg-frow" id="f-goodscid"><label>商品目录</label><input id="goodscid" placeholder="输入 全部 获取全部"></div>
        <?php endif; ?>
        <div class="bg-frow"><label>搜索内容</label>
          <input id="kw" placeholder="搜商品名或 ID" oninput="refresh()"><span class="bg-unit" id="kwClr" style="display:none"><a href="javascript:;" onclick="clearKw()" style="color:#3aabb9;text-decoration:none">清空</a></span></div>
        <button class="bg-primary" id="fetchBtn" onclick="doFetch()">获取商品列表</button>
        
      </div>
    </div>

    <!-- 右：模式 + 提示 + 统计 + 固定导入设置 -->
    <div>
      <div class="bg-card" style="padding:10px 12px">
        <div class="bg-notice" id="notice" style="margin-top:0"><span id="ntxt">请先选择对接站点与分类，再获取商品列表</span><span id="nact"></span></div>
      </div>

      <div class="bg-stats">
        <div class="bg-stat"><b id="sTotal">0</b><span>商品总数</span></div>
        <div class="bg-stat bg-hl"><b id="sOk">0</b><span>已对接</span></div>
        <div class="bg-stat"><b id="sNew">0</b><span>待对接</span></div>
        <div class="bg-stat bg-warn"><b id="sOff">0</b><span>上游停售</span></div>
      </div>

      <!-- 导入设置：固定展示，全部必填 -->
      <div class="bg-card bg-importbox">
        <div class="bg-card-hd"><h2>导入设置</h2></div>
        <div class="bg-card-bd">
          <div class="bg-import-grid">
            <div class="bg-frow bg-full" id="f-way"><label>商品怎么分类<span class="bg-req">*</span></label>
              <select id="way" onchange="onWay()">
                <option value="">请选择</option>
                <option value="new">照着上游分类名新建</option>
                <option value="join">全部放进同一个分类</option>
                <option value="parent">上游分类挂到指定分类下面</option>
              </select></div>
            <div class="bg-full bg-hintline" id="wayHint">上游叫「分类1」，本站也建一个「分类1」；已有同名就只更新商品。</div>
            <div class="bg-frow" id="f-parent"><label id="parentLb">新分类放在哪<span class="bg-req">*</span></label>
              <select id="parent" onchange="updatePreview()"><?php echo $parentOptions; ?></select></div>
            <div class="bg-frow" id="f-price"><label>加价模板<span class="bg-req">*</span></label>
              <select id="price" onchange="onPrice()"><?php echo $priceOptions; ?></select></div>
          </div>
          <div class="bg-preview" id="preview">还没选怎么分类</div>
        </div>
      </div>
    </div>
  </div>

  <!-- 商品列表 -->
  <div class="bg-card bg-tablecard">
    <div class="bg-card-hd">
      <h2>商品列表</h2>
      <div class="bg-toolbar">
        <label><input type="checkbox" class="bg-cb" id="onlySel" onchange="renderTable()"> 仅看已选</label>
        <label><input type="checkbox" class="bg-cb" id="onlyNew" onchange="renderTable()"> 仅看未对接</label>
        <label><input type="checkbox" class="bg-cb" id="prioNew" onchange="renderTable()"> 未对接优先</label>
        <label><input type="checkbox" class="bg-cb" id="onlyOn" onchange="renderTable()"> 仅看在售商品</label>
        <span class="bg-sp"></span>
        <span class="bg-hd-sub" id="listCount">0 件</span>
      </div>
    </div>
    <div id="tableWrap">
      <div class="bg-empty">选好站点和分类后，点「获取商品列表」</div>
    </div>
    <div class="bg-bar">
      <div class="bg-selinfo" id="selinfo">已选 <b>0</b> 件</div>
      <div class="bg-btns">
        <button class="bg-linkbtn" onclick="selectAll()">全选</button>
        <button class="bg-linkbtn" onclick="clearSel()">清空选择</button>
        <button class="bg-do-btn" id="dobtn" disabled onclick="doImport()">导入选中商品</button>
      </div>
    </div>
  </div>

</div>

<div class="bg-mask" id="mask"><div class="bg-dlg" id="dlg"></div></div>
<div class="bg-toast" id="toast"></div>
<div id="selftest-result"></div>

<script>(function(){

// 样式严格限定在 .bg-wrap 内，不给 body 加任何 class，避免影响后台导航与侧边栏

var SITES = <?php echo $sitesJson; ?>;
var CLASS_MAP = <?php echo $classJson; ?>;
var PRICE_META = <?php echo $priceJson; ?>;
var INIT_SITE = <?php echo $initSite; ?>;
var WAY_NAME = {'new':'照着上游分类名新建','join':'全部放进同一个分类','parent':'上游分类挂到指定分类下面'};
var TRAD = ['jiuwu','yile','zhike','shangzhanwl'];

var ST = {site:'', cates:[], range:'all', kw:'', limit:'30', way:'', parent:'', price:'',
          fetched:false, sel:{}, rows:[], goods:[], docked:{}, busy:false, catesState:'idle'};
var CATES = [];   // [{id,name}]

function bgId(id){ return document.getElementById(id); }
function esc(s){ return String(s==null?'':s).replace(/[&<>"]/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]}); }
function toast(msg){ var t=bgId('toast'); t.textContent=msg; t.className='bg-toast bg-show'; clearTimeout(t._t); t._t=setTimeout(function(){t.className='bg-toast';},2200); }
function notice(type,txt,act){ var n=bgId('notice'); n.className='bg-notice'+(type?' bg-'+type:''); bgId('ntxt').textContent=txt; bgId('nact').innerHTML=act||''; }
function setErr(id,on){ var e=bgId(id); if(e) e.className=on?(e.className.replace(' bg-err','')+' bg-err'):e.className.replace(' bg-err',''); }
function syncFromDom(){ ST.site=bgId('site').value; ST.range=bgId('range').value; ST.limit=bgId('limit').value;
  ST.way=bgId('way').value; ST.parent=bgId('parent').value; ST.price=bgId('price').value; }
function save(){ try{ localStorage.setItem('batchgoods_v2', JSON.stringify({site:ST.site,cates:ST.cates,
   way:ST.way,parent:ST.parent,price:ST.price,range:ST.range,limit:ST.limit})); }catch(e){} }
function restore(){ try{ var o=JSON.parse(localStorage.getItem('batchgoods_v2')||'{}');
  if(o.site&&SITES[o.site]) bgId('site').value=o.site;
  if(o.cates) ST.cates=o.cates;
  if(o.way) bgId('way').value=o.way; if(o.parent!==undefined) bgId('parent').value=o.parent;
  if(o.price!==undefined) bgId('price').value=o.price;
  if(o.range) bgId('range').value=o.range; if(o.limit) bgId('limit').value=o.limit;
}catch(e){} }

// 分类：chips 多选，手机端可点
function renderCates(){
  var box=bgId('cateList'), kw=bgId('cateSearch').value.trim();
  if(!ST.site){ box.innerHTML='<span style="font-size:12px;color:#aab4bd;padding:6px">请先选择对接站点</span>'; bgId('cateN').textContent='0'; return; }
  if(!CATES.length){
    var msg = ST.catesState==='loading' ? '正在加载上游分类…'
            : ST.catesState==='empty'  ? (ST.catesWhy?esc(ST.catesWhy):'上游返回了 0 个分类，请确认上游已添加并启用商品分类')+'，<a onclick="loadCates()">点此重试</a>'
            : ST.catesState==='error'  ? (ST.catesWhy?esc(ST.catesWhy):'分类加载失败')+'，<a onclick="loadCates()">点此重试</a> 或检查对接站域名 / 账号密码 / 上游 API 是否可访问'
            : '请先选择对接站点';
    box.innerHTML='<span class="bg-cate-msg">'+msg+'</span>'; bgId('cateN').textContent='0'; return;
  }
  var h='';
  for(var i=0;i<CATES.length;i++){
    var c=CATES[i]; if(kw && c.name.indexOf(kw)<0) continue;
    h+='<span class="bg-chip'+(ST.cates.indexOf(c.id)>=0?' bg-on':'')+'" onclick="toggleCate('+i+')">'+esc(c.name)+'</span>';
  }
  if(!h) h='<span style="font-size:12px;color:#aab4bd;padding:6px">没有匹配的分类</span>';
  box.innerHTML=h; bgId('cateN').textContent=ST.cates.length; setErr('f-cate',false);
}
function toggleCate(i){ var id=CATES[i].id, k=ST.cates.indexOf(id); if(k>=0) ST.cates.splice(k,1); else ST.cates.push(id);
  renderCates(); save(); ready(); }
function cateAll(){ ST.cates=CATES.map(function(c){return c.id}); renderCates(); save(); ready(); }
function cateClear(){ ST.cates=[]; renderCates(); save(); ready(); }
function cateInv(){ ST.cates=CATES.filter(function(c){return ST.cates.indexOf(c.id)<0}).map(function(c){return c.id}); renderCates(); save(); ready(); }
function loadCates(cb){
  CATES=[]; ST.catesState='loading'; renderCates();
  var s=SITES[ST.site]; if(!s){ ST.catesState='idle'; renderCates(); cb&&cb(false); return; }
  var retry = '<button class="bg-act" onclick="loadCates()">重试</button>';
  var sid=ST.site, catesUrl='./batchgoods.php?act=cates&shequ='+encodeURIComponent(sid);
  // 两条都走同一套根 api.php 契约，只是入口不同：主路径 = 页内 ?act=cates，
  // 备用 = ajax_batch_docking。两条失败原因都保留，主路径在前。
  var tries = (s.trad==1)
    ? [{tag:'备用分类接口',m:'POST',u:'ajax_batch_docking.php?act=getCategoryList',d:{shequ:sid}},
       {tag:'上游分类接口',m:'GET',u:catesUrl,d:{}}]
    : [{tag:'上游分类接口',m:'GET',u:catesUrl,d:{}},
       {tag:'备用分类接口',m:'POST',u:'ajax_batch_docking.php?act=getCategoryList',d:{shequ:sid}}];
  var idx=0, whyList=[];
  function collect(r){
    var arr=[];
    if(!r||r.code!=0||!r.data) return arr;
    var d=r.data, i, x;
    if(Object.prototype.toString.call(d)==='[object Array]'){
      for(i=0;i<d.length;i++){ x=d[i]; if(x&&typeof x==='object'){
        var cid=isset(x.cid)?x.cid:(isset(x.id)?x.id:'');
        if(cid!==''&&cid!==null&&cid!==undefined) arr.push({id:String(cid),name:String(x.name||cid)});
      }}
    } else {
      for(var k in d){ x=d[k];
        if(x&&typeof x==='object'){
          var c2=isset(x.cid)?x.cid:(isset(x.id)?x.id:k);
          arr.push({id:String(c2),name:String(x.name||c2)});
        } else { arr.push({id:String(k),name:String(x)}); }
      }
    }
    return arr;
  }
  function isset(v){return v!==undefined&&v!==null}
  function fail(why){
    ST.catesState='error'; ST.catesWhy=why; renderCates();
    notice('bad','分类加载失败：'+why, retry);
    cb&&cb(false);
  }
  function next(){
    if(typeof jQuery==='undefined' || typeof jQuery.ajax!=='function'){
      fail('页面 jQuery 未加载或被覆盖，无法发起分类请求'); return;
    }
    if(idx>=tries.length){ fail(whyList.length ? whyList.join('；') : '两个分类接口都没拿到分类数据'); return; }
    var a=tries[idx++];
    jQuery.ajax({type:a.m,url:a.u,data:a.d,dataType:'json',timeout:12000,cache:false,
      success:function(r){
        var arr=collect(r);
        if(arr.length){
          CATES=arr;
          ST.cates=ST.cates.filter(function(id){return CATES.some(function(c){return c.id===id})});
          ST.catesState='ok'; renderCates(); cb&&cb(true); return;
        }
        whyList.push(a.tag+'：上游返回 0 个分类'+(r&&r.msg?'（'+String(r.msg).substring(0,90)+'）':''));
        next();
      },
      error:function(xhr,status){
        var resp=String((xhr&&xhr.responseText)||'').replace(/\s+/g,' ').substring(0,60);
        whyList.push(a.tag+'：'+(status==='timeout'?'超时 12 秒':status==='parsererror'?'返回不是 JSON':'请求 '+status)+
          '，HTTP '+((xhr&&xhr.status)||'?')+(resp?'，响应「'+resp+'」':''));
        next();
      }
    });
  }
  next();
}
function clearKw(){ bgId('kw').value=''; bgId('kwClr').style.display='none'; renderTable(); }

// 站点 / 归类方式 / 加价
function onSite(){
  syncFromDom(); ST.cates=[]; ST.sel={}; ST.fetched=false; ST.goods=[]; CATES=[];
  var s=SITES[ST.site];
  bgId('chip').innerHTML='当前站点：<b>'+esc(s?s.n:'未选择')+'</b>';
  bgId('sitedot').className='bg-dot'+(s?' bg-on':'');
  bgId('tableWrap').innerHTML='<div class="bg-empty">选好站点和分类后，点「获取商品列表」</div>';
  bgId('listCount').textContent='0 件'; updateStats([]); updateBar(); save();
  if(!s){ renderCates(); notice('','请先选择对接站点与分类，再获取商品列表'); return; }
  loadCates(function(ok){ if(ok){ ready(); if(INIT_SITE && INIT_SITE==ST.site){ /* 兼容旧收藏链接 */ } } });
}
function onWay(){
  syncFromDom(); var hint=bgId('wayHint'), lb=bgId('parentLb');
  if(ST.way==='parent'){
    hint.textContent='先选一个本站分类当上级，上游分类作为它的子分类建；已有同名就只更新商品。';
    lb.innerHTML='上级分类<span class="bg-req">*</span>';
  } else if(ST.way==='join'){
    hint.textContent='不建新分类，所有商品都进下面选的那个分类。';
    lb.innerHTML='放进哪个分类<span class="bg-req">*</span>';
  } else {
    hint.textContent='上游叫「分类1」，本站也建一个「分类1」；已有同名就只更新商品。';
    lb.innerHTML='新分类放在哪<span class="bg-req">*</span>';
  }
  setErr('f-way',false); updatePreview(); save(); ready();
}
function onPrice(){ syncFromDom(); setErr('f-price',false); updatePreview(); save();
  if(ST.fetched){ renderTable(); toast('售价已重算'); } ready(); }
function priceAfter(cost){ var m=PRICE_META[ST.price]; if(!m||!m.k||!m.p) return cost;
  return m.k==1 ? cost+m.p : cost*m.p; }
function updatePreview(){
  syncFromDom();
  var sel=bgId('price'), pn=sel.selectedIndex>=0?sel.options[sel.selectedIndex].text:'未选择';
  var line;
  if(!ST.way) line='还没选怎么分类';
  else {
    var where = ST.parent==='' ? '还没选分类' : (CLASS_MAP[ST.parent]||ST.parent);
    line = WAY_NAME[ST.way]+'，'+where;
  }
  bgId('preview').textContent=line+'；加价：'+pn;
  if(ST.parent!=='') setErr('f-parent',false);
}
function ready(){
  if(ST.busy) return;
  syncFromDom();
  if(!ST.site){ notice('','请先选择对接站点与分类，再获取商品列表'); return; }
  if(!CATES.length){
    var retryBtn='<button class="bg-act" onclick="loadCates()">重试</button>';
    if(ST.catesState==='error') notice('bad','上游分类加载失败，请先重试',retryBtn);
    else if(ST.catesState==='empty') notice('bad','该对接站暂无分类，无法继续',retryBtn);
    else notice('run','正在加载上游分类…');
    return;
  }
  if(!ST.cates.length){ notice('','请选择至少一个对接站分类（可多选）'); return; }
  if(!ST.way||ST.parent===''||ST.price===''){ notice('','还有必填项没选'); return; }
  notice('ok','可以获取商品列表了');
}
function validate(needImport){
  syncFromDom(); var miss=[];
  if(!ST.site) miss.push('f-site');
  if(!ST.cates.length) miss.push('f-cate');
  if(needImport){
    if(!ST.way) miss.push('f-way');
    if(ST.parent==='') miss.push('f-parent');
    if(ST.price==='') miss.push('f-price');
    if(ST.way==='parent' && ST.parent==='0') miss.push('f-parent');
  }
  ['f-site','f-cate','f-way','f-parent','f-price'].forEach(function(id){setErr(id,false)});
  miss.forEach(function(id){setErr(id,true)});
  if(miss.length){ notice('bad', needImport?'还有必填项没选（已标红）'+(ST.way==='parent'&&ST.parent==='0'?'；挂到指定分类下面时不能选「不放在任何分类下」':''):'请先选择对接站点与至少一个分类'); return false; }
  return true;
}

// 拉取商品（沿用两套既有接口）
function num(v,d){ v=parseFloat(v); return isNaN(v)?(d||0):v; }
function normalizeTrad(item, cname){
  var id=item.id||item.gid||item.tid||0; if(!id) return null;
  var name=item.name||item.title||'未知商品';
  var price=0, pf=['price','user_unitprice','goodsPrice','unitPrice'];
  for(var i=0;i<pf.length;i++){ var v=num(item[pf[i]],0); if(v>0){ price=v; break; } }
  var maxnum=num(item.maxnum||item.maxbuynum_0||item.limit_max,0);
  var close=parseInt(item.close||item.goods_status||0);
  var cname2=item.original_cname||item.category_name||item.cname||cname||'';
  var n=1, vf=['value','default_num','def_num','defaultnum','defnum','minnum','minbuynum_0'];
  for(var j=0;j<vf.length;j++){ var q=parseInt(item[vf[j]]); if(q>0){ n=q; break; } }
  if(n<=0) n=500;
  var raw={id:id,name:name,price:price,minnum:1,maxnum:maxnum,close:close,
           shopimg:item.shopimg||item.thumb||'',type:SITES[ST.site].t,value:n,original_cname:cname2};
  return {id:String(id),nm:name,cate:cname2||'未分类',cost:price,min:1,up:close==1?0:1,
          dock:'new',raw:JSON.stringify(raw),num:n};
}
function normalizeStd(item, cname){
  var id=item.tid||item.id||item.gid; if(!id) return null;
  item.original_cname=cname;
  return {id:String(id),nm:item.name||item.title||'未知商品',cate:cname,cost:num(item.price,0),min:1,
          up:(parseInt(item.close||0)==1?0:1),dock:'new',raw:JSON.stringify(item),num:1};
}
function doFetch(){
  if(!validate(false)) return;
  ST.busy=true; var btn=bgId('fetchBtn'); btn.className='bg-primary bg-busy'; btn.textContent='正在拉取…';
  notice('run','正在从 '+SITES[ST.site].n+' 拉取商品列表…');
  jQuery.ajax({url:'ajax_batch_docking.php?act=getDockedTids&shequ='+encodeURIComponent(ST.site),dataType:'json',timeout:12000,
    success:function(r){
    ST.docked=(r&&r.code==0&&r.data)?r.data:{};
    var s=SITES[ST.site];
    if(s.trad==1){
      var ids=ST.cates.join(',');
      jQuery.ajax({type:'POST',url:'ajax_batch_docking.php?act=getGoodsList',dataType:'json',timeout:20000,
        data:{shequ:ST.site,is:(ST.range==='new'?1:0),type:s.t,goodscid:(bgId('goodscid')?bgId('goodscid').value:''),category_id:ids},
        success:function(d){ if(d&&d.code==0&&d.data){ var arr=[];
            for(var i=0;i<d.data.length;i++){ var g=normalizeTrad(d.data[i],''); if(g) arr.push(g); }
            finishFetch(arr); } else failFetch((d&&d.msg)||'上游返回异常'); },
        error:function(){ failFetch('请求失败'); } });
    } else {
      var pending=ST.cates.length, arr=[];
      if(!pending){ finishFetch([]); return; }
      ST.cates.forEach(function(cid){
        var cname=(CATES.filter(function(c){return c.id===cid})[0]||{}).name||cid;
        jQuery.ajax({type:'POST',url:'ajax_shop.php?act=goodslistbycid',dataType:'json',timeout:20000,
          data:{shequ:ST.site,cid:cid},
          success:function(d){ if(d&&d.code==0&&d.data) for(var i=0;i<d.data.length;i++){
            var g=normalizeStd(d.data[i],cname); if(g) arr.push(g); } },
          complete:function(){ if(--pending===0) finishFetch(arr); } });
      });
    }
  }, error:function(){ ST.docked={}; failFetch('对接查询失败或超时'); }});
}
function failFetch(msg){ ST.busy=false; var btn=bgId('fetchBtn'); btn.className='bg-primary'; btn.textContent='获取商品列表';
  notice('bad','拉取失败：'+esc(msg),'<button class="bg-act" onclick="doFetch()">重试</button>'); }
function finishFetch(arr){
  ST.busy=false; var btn=bgId('fetchBtn'); btn.className='bg-primary'; btn.textContent='获取商品列表';
  ST.goods=arr; ST.fetched=true; ST.sel={};
  for(var i=0;i<arr.length;i++) arr[i].dock=ST.docked.hasOwnProperty(arr[i].id)?'ok':'new';
  renderTable();
  if(!arr.length) notice('bad','当前条件下没有匹配的商品，试试放宽数据范围或换个分类','<button class="bg-act" onclick="cateAll();doFetch()">全部分类重试</button>');
  else { notice('ok','已获取 '+arr.length+' 件商品 · '+ST.cates.length+' 个分类 · 请勾选后导入'); toast('拉取完成，共 '+arr.length+' 件'); }
}

// 过滤 / 渲染
function filtered(){
  syncFromDom();
  var kw=bgId('kw').value.trim(); bgId('kwClr').style.display=kw?'inline-block':'none';
  var onlySel=bgId('onlySel').checked, onlyNew=bgId('onlyNew').checked, prioNew=bgId('prioNew').checked, onlyOn=bgId('onlyOn').checked;
  var a=ST.goods.filter(function(g){
    if(ST.range==='new' && g.dock!=='new') return false;
    if(ST.range==='ok'  && g.dock!=='ok')  return false;
    if(ST.range==='off' && g.up!==0)       return false;
    if(kw && g.nm.indexOf(kw)<0 && g.id.indexOf(kw)<0) return false;
    if(onlySel && !ST.sel[g.id]) return false;
    if(onlyNew && g.dock!=='new') return false;
    if(onlyOn && g.up===0) return false;
    return true;
  });
  if(prioNew) a.sort(function(x,y){ return (y.dock==='new'?1:0)-(x.dock==='new'?1:0); });
  return a;
}
function updateStats(a){
  bgId('sTotal').textContent=a.length;
  bgId('sOk').textContent=a.filter(function(g){return g.dock==='ok'}).length;
  bgId('sNew').textContent=a.filter(function(g){return g.dock==='new'}).length;
  bgId('sOff').textContent=a.filter(function(g){return g.up===0}).length;
}
function renderTable(){
  if(!ST.fetched){ updateStats([]); updateBar(); return; }
  var all=filtered(), lim=parseInt(ST.limit)||30;
  updateStats(all); ST.rows=all.slice(0,lim);
  bgId('listCount').textContent='共 '+all.length+' 件';
  if(!ST.rows.length){ bgId('tableWrap').innerHTML='<div class="bg-empty">没有符合条件的商品</div>'; updateBar(); return; }
  var h='<table><thead><tr><th style="width:42px"><input type="checkbox" class="bg-cb" id="allcb" onclick="selAll(this)"></th>'+
    '<th>商品</th><th style="width:104px">成本价</th><th style="width:124px">售价</th>'+
    '<th style="width:96px">上游</th><th style="width:106px">对接</th></tr></thead><tbody>';
  ST.rows.forEach(function(g){
    var dis=g.up===0, ck=ST.sel[g.id]&&!dis;
    var cls=(ck?'bg-sel ':'')+(g.dock==='new'?'bg-chgrow ':'')+(dis?'bg-disabled':'');
    h+='<tr class="'+cls.trim()+'" data-id="'+esc(g.id)+'" tabindex="0"'+(dis?' aria-disabled="true"':'')+'>';
    h+='<td class="bg-chk-cell" data-l="选择"><input type="checkbox" class="bg-cb bg-rowcb" data-id="'+esc(g.id)+'" '+(ck?'checked':'')+(dis?' disabled':'')+' onclick="togRow(\''+esc(g.id)+'\',this.checked)"></td>';
    h+='<td class="bg-goods-cell"><div class="bg-goods"><div><div class="bg-nm">'+esc(g.nm)+'</div><div class="bg-meta">ID '+esc(g.id)+'　分类 '+esc(g.cate)+'</div></div></div></td>';
    h+='<td data-l="成本价">¥ '+num(g.cost,0).toFixed(2)+'</td>';
    h+='<td data-l="售价" class="bg-price">¥ '+priceAfter(num(g.cost,0)).toFixed(2)+'</td>';
    h+='<td data-l="上游"><span class="bg-badge '+(g.up?'bg-ok':'bg-off')+'">'+(g.up?'在售':'停售')+'</span></td>';
    h+='<td data-l="对接"><span class="bg-badge '+(g.dock==='ok'?'bg-ok':'bg-new')+'">'+(g.dock==='ok'?'已对接':'未对接')+'</span></td></tr>';
  });
  h+='</tbody></table>';
  if(all.length>ST.rows.length) h+='<div class="bg-more">还有 '+(all.length-ST.rows.length)+' 件没显示</div>';
  bgId('tableWrap').innerHTML=h;
  var cb=bgId('allcb'); if(cb){ var can=ST.rows.filter(function(g){return g.up!==0});
    cb.checked=can.length>0&&can.every(function(g){return ST.sel[g.id]});
    cb.indeterminate=can.some(function(g){return ST.sel[g.id]})&&!cb.checked; }
  updateBar();
}
function refresh(){ renderTable(); ready(); }
function togRow(id,on){ if(on) ST.sel[id]=1; else delete ST.sel[id]; renderTable(); }
function selAll(cb){ ST.rows.forEach(function(g){ if(g.up===0) return; if(cb.checked) ST.sel[g.id]=1; else delete ST.sel[g.id]; }); renderTable(); }
function clearSel(){ ST.sel={}; renderTable(); toast('已清空'); }
function selectedRows(){ return ST.goods.filter(function(g){return ST.sel[g.id]&&g.up!==0}); }
function updateBar(){
  var a=selectedRows(), nw=a.filter(function(g){return g.dock==='new'}).length;
  bgId('selinfo').innerHTML='已选 <b>'+a.length+'</b> 件';
  bgId('dobtn').disabled=a.length===0;
}

// 全选 / 清空（放在商品列表下面的操作条）
function selectAll(){
  var a=filtered(), n=0;
  a.forEach(function(g){ if(g.up!==0){ ST.sel[g.id]=1; n++; } });
  renderTable(); toast('已选中全部 '+n+' 件');
}

// 弹窗 / 导入
function confirmDlg(title,body,onOk){
  bgId('dlg').innerHTML='<h3>'+esc(title)+'</h3><p>'+body+'</p><div class="bg-dbtns"><button class="bg-cancel" onclick="closeDlg()">取消</button><button class="bg-confirm" id="dlgOk">确定</button></div>';
  bgId('mask').className='bg-mask bg-show'; bgId('dlgOk').onclick=function(){ closeDlg(); onOk(); };
}
function closeDlg(){ bgId('mask').className='bg-mask'; }
function doImport(){
  if(!validate(true)) return;
  var a=selectedRows(); if(!a.length){ notice('bad','还没有勾选任何商品'); return; }
  var nw=a.filter(function(g){return g.dock==='new'}).length;
  var pn=bgId('price').options[bgId('price').selectedIndex].text;
  confirmDlg('确认导入','导入 <b>'+a.length+'</b> 件（新增 '+nw+' 件，更新 '+(a.length-nw)+' 件）<br>'+
    esc(WAY_NAME[ST.way])+'，'+esc(CLASS_MAP[ST.parent]||ST.parent)+'<br>加价：'+esc(pn), function(){ runImport(a); });
}
function runImport(a){
  syncFromDom();
  var mcid, parent_cid;
  if(ST.way==='join'){ mcid=ST.parent; parent_cid=0; }
  else { mcid='new'; parent_cid=parseInt(ST.parent)||0; }
  var list=[], numlist=[], cnames=[];
  a.forEach(function(g){ list.push(g.raw); numlist.push('{"id":"'+g.id+'","value":"'+g.num+'"}'); });
  ST.cates.forEach(function(cid){ var c=CATES.filter(function(x){return x.id===cid})[0]; if(c) cnames.push(c.name); });
  var trad=SITES[ST.site].trad==1;
  var ajaxData={shequ:ST.site,mcid:mcid,parent_cid:parent_cid,prid:ST.price,list:list};
  if(trad) ajaxData.numlist=numlist;
  else { ajaxData.cname=cnames.join(', '); ajaxData.cimg=''; }

  bgId('dlg').innerHTML='<h3>正在导入</h3><p>共 '+a.length+' 件，先别关页面</p><div class="bg-prog"><i></i></div>';
  bgId('mask').className='bg-mask bg-show';
  bgId('dobtn').disabled=true;
  jQuery.ajax({type:'POST', url: trad?'ajax_batch_docking.php?act=batchaddgoods':'ajax_shop.php?act=batchaddgoods',
    dataType:'json', data:ajaxData,
    success:function(r){
      bgId('dobtn').disabled=false;
      if(r&&r.code==0){
        a.forEach(function(g){ g.dock='ok'; delete ST.sel[g.id]; });
        bgId('dlg').innerHTML='<h3>导入完成</h3><p>'+esc(r.msg||('成功处理 '+a.length+' 件'))+'</p><div class="bg-dbtns"><button class="bg-confirm" onclick="closeDlg()">完成</button></div>';
        renderTable(); toast('导入成功：'+a.length+' 件');
      } else {
        bgId('dlg').innerHTML='<h3>没导入成功</h3><p>'+esc((r&&r.msg)||'服务端没返回结果')+'</p><div class="bg-dbtns"><button class="bg-cancel" onclick="closeDlg()">返回检查</button></div>';
        notice('bad','导入未成功：'+esc((r&&r.msg)||'未知错误'));
      }
    },
    error:function(){ bgId('dobtn').disabled=false;
      bgId('dlg').innerHTML='<h3>网络异常</h3><p>没确认导入结果，刷新页面核对一下再操作。</p><div class="bg-dbtns"><button class="bg-cancel" onclick="closeDlg()">关闭</button></div>';
    }
  });
}
function resetAll(){
  try{ localStorage.removeItem('batchgoods_v2'); }catch(e){}
  ['site','way','parent','price'].forEach(function(id){ bgId(id).value=''; });
  bgId('range').value='all'; bgId('limit').value='30'; bgId('kw').value=''; bgId('cateSearch').value='';
  ST.cates=[]; ST.sel={}; ST.fetched=false; ST.goods=[]; ST.docked={}; CATES=[];
  syncFromDom(); onSite(); onWay(); updatePreview(); toast('已重置');
}

// 侧边栏兜底：appui 的 App 缺失/报错时菜单照样能开
(function(){
  function bind(){
    var btn=document.querySelector('a[onclick*="toggle-sidebar"]');
    if(!btn || btn.getAttribute('data-bgd-bind')==='1') return;
    btn.setAttribute('data-bgd-bind','1');
    btn.removeAttribute('onclick');           // 去掉会抛 App is not defined 的内联调用
    btn.addEventListener('click',function(e){
      e.preventDefault();
      var pc=document.getElementById('page-container');
      if(!pc) return;
      var before=pc.className;
      try{ if(window.App && typeof window.App.sidebar==='function') window.App.sidebar('toggle-sidebar'); }catch(err){}
      if(pc.className===before){             // App 没生效 → 按 app.js 原规则纯 DOM 切换
        if(window.innerWidth>991){
          if(pc.classList.contains('sidebar-visible-lg-full')){pc.classList.remove('sidebar-visible-lg-full');pc.classList.add('sidebar-visible-lg-mini');}
          else if(pc.classList.contains('sidebar-visible-lg-mini')){pc.classList.remove('sidebar-visible-lg-mini');pc.classList.add('sidebar-visible-lg-full');}
          else pc.classList.add('sidebar-visible-lg-mini');
        } else {
          pc.classList.toggle('sidebar-visible-xs');
        }
      }
    });
  }
  if(document.readyState==='loading') document.addEventListener('DOMContentLoaded',bind); else bind();
})();

/* 快捷键与遮罩 */
document.addEventListener('keydown',function(e){
  if(e.key==='Escape'){ closeDlg(); return; }
  if((e.ctrlKey||e.metaKey)&&e.key.toLowerCase()==='a' && !/INPUT|TEXTAREA|SELECT/.test(document.activeElement.tagName) && ST.fetched){
    e.preventDefault(); ST.rows.forEach(function(g){ if(g.up!==0) ST.sel[g.id]=1; }); renderTable(); toast('已全选'); }
});
bgId('mask').addEventListener('click',function(e){ if(e.target===bgId('mask')) closeDlg(); });

// 点击整张卡片切换选择（事件委托，renderTable 反复重写也不丢）
function togCard(id){
  var g=null;
  for(var i=0;i<ST.goods.length;i++){ if(ST.goods[i].id===id){ g=ST.goods[i]; break; } }
  if(!g) return;
  if(g.up===0){ toast('上游停售，不能选择'); return; }
  if(ST.sel[id]) delete ST.sel[id]; else ST.sel[id]=1;
  renderTable();
}
bgId('tableWrap').addEventListener('click',function(e){
  var t=e.target;
  if(t && t.closest && t.closest('input.bg-cb')) return;   // 复选框有自己的 onclick，不重复切换
  var tr=t && t.closest ? t.closest('tr[data-id]') : null;
  if(!tr) return;                                          // 表头行没有 data-id
  togCard(tr.getAttribute('data-id'));
});
bgId('tableWrap').addEventListener('keydown',function(e){
  if(e.key!=='Enter' && e.key!==' ') return;
  if(e.target && e.target.tagName==='INPUT') return;
  var tr=e.target && e.target.closest ? e.target.closest('tr[data-id]') : null;
  if(!tr) return;
  e.preventDefault(); togCard(tr.getAttribute('data-id'));
});

/* 初始化 */
restore(); syncFromDom();
if(INIT_SITE && SITES[INIT_SITE]) bgId('site').value=INIT_SITE;
onSite(); onWay(); updatePreview(); ready();

// 页面自检：?selftest=1
function runSelfTest(){
  var P=0,F=0,log=[];
  function ck(c,l){ if(c){P++;log.push('PASS '+l);}else{F++;log.push('FAIL '+l);} }
  var W=document.documentElement.clientWidth, SW=document.documentElement.scrollWidth;
  ck(SW<=W+1,'★ 无横向溢出（W='+W+' SW='+SW+'）');
  var wr=bgId('tableWrap').closest('.bg-wrap')||document.querySelector('.bg-wrap');
  ck(Math.abs(wr.getBoundingClientRect().width-W)<40,'★ 容器铺满视口，右侧不留空白');
  ck(bgId('fetchBtn').textContent.indexOf('🔍')<0 && bgId('fetchBtn').textContent==='获取商品列表','按钮纯文字，无放大镜');
  ck(!document.querySelector('details'),'无折叠的高级设置');
  ck(!!document.querySelector('.bg-importbox'),'导入设置固定展示');
  ck(!document.querySelector('select[multiple]'),'页面不存在 multiple select');
  ck(!document.querySelector('.bg-mode-row'),'已无四个快捷模式按钮');
  ck(typeof selectAll==='function' && /onclick="selectAll\(\)"/.test(bgId('selinfo').parentNode.innerHTML),'商品列表下面有「全选」');
  ck(!!bgId('way').querySelector('option[value="parent"]'),'保留「挂到指定分类下面」选项');
  ck(bgId('parent').options.length>=3,'父级分类可选已有分类');
  ck(bgId('sOff')!==null && bgId('onlyNew')!==null,'统计与筛选为真实语义（上游停售 / 未对接）');
  ck(!!bgId('onlyOn') && bgId('onlyOn').closest('.bg-toolbar')!==null,'「仅看在售商品」在工具栏里，紧挨未对接优先');
  ck(document.documentElement.innerHTML.indexOf('batchgoods_'+'debug.php')<0,'诊断页面入口已全部移除');
  ck(typeof doFetch==='function' && typeof runImport==='function','真实拉取与导入函数存在');
  ck(typeof togCard==='function','整卡点击切换函数存在');
  ck(/ajax_batch_docking\.php\?act=getGoodsList/.test(document.documentElement.innerHTML),'沿用 getGoodsList 接口');
  ck(/ajax_shop\.php\?act=goodslistbycid/.test(document.documentElement.innerHTML),'沿用标准插件商品接口');
  ck(/act=batchaddgoods/.test(document.documentElement.innerHTML),'沿用 batchaddgoods 提交接口');
  var r=bgId('selftest-result'); r.style.display='block';
  r.textContent='SELFTEST PASS '+P+' / FAIL '+F+'\n'+log.join('\n');
}
if(location.search.indexOf('selftest=1')>=0) setTimeout(runSelfTest,300);

/* 只暴露 HTML inline onclick 需要的接口，其余变量一律留在闭包内，不污染全局 */
var __bgApi = {selectAll:selectAll, onSite:onSite, onWay:onWay, onPrice:onPrice, updatePreview:updatePreview, refresh:refresh, renderCates:renderCates, renderTable:renderTable, toggleCate:toggleCate, cateAll:cateAll, cateClear:cateClear, cateInv:cateInv, clearKw:clearKw, loadCates:loadCates, doFetch:doFetch, clearSel:clearSel, togRow:togRow, selAll:selAll, closeDlg:closeDlg, doImport:doImport, resetAll:resetAll};
for(var __bgK in __bgApi){ window[__bgK] = __bgApi[__bgK]; }
})();
</script>

</body>
</html>
