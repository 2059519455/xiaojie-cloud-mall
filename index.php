<?php

$is_defend=true;
if (version_compare(PHP_VERSION, '7.4.0', '<')) {
    die('PHP版本过低，请使用PHP7.4.0版本');
}
if (isset($_SERVER) && $_SERVER['REQUEST_URI'] == '/favicon.ico')exit;

include("./includes/common.php");

@header('Content-Type: text/html; charset=UTF-8');
if($conf['parapet']==1 && !isset($_SESSION['time'])){
	$_SESSION['time'] = time();
	exit("<script language='javascript'>window.location.href='?key=".$_SESSION['time']."';</script>");
}
if($conf['fenzhan_page']==1 && !empty($conf['fenzhan_remain']) && !in_array($domain,explode(',',$conf['fenzhan_remain'])) && $is_fenzhan==false){
	include ROOT.'template/default/404.html';
	exit;
}

$qq=isset($_GET['qq'])?htmlspecialchars(strip_tags(trim($_GET['qq']))):null;

$addsalt=md5(mt_rand(0,999).time());
$_SESSION['addsalt']=$addsalt;
$x = new \lib\hieroglyphy();
$addsalt_js = $x->hieroglyphyString($addsalt);

if($is_fenzhan==true && file_exists(ROOT.'assets/img/logo_'.$conf['zid'].'.png')){
	$logo = 'assets/img/logo_'.$conf['zid'].'.png';
}else{
	$logo = 'assets/img/logo.png';
}
if($conf['cdnpublic']==1){
	$cdnpublic = '//lib.baomitu.com/';
}elseif($conf['cdnpublic']==2){
	$cdnpublic = 'https://cdn.bootcdn.net/ajax/libs/';
}elseif($conf['cdnpublic']==4){
	$cdnpublic = '//s1.pstatp.com/cdn/expire-1-M/';
}else{
	$cdnpublic = '//lib.baomitu.com/';
}
if(!empty($conf['staticurl'])){
	$cdnserver = '//'.$conf['staticurl'].'/';
}else{
	$cdnserver = null;
}

if(!empty($conf['gg_announce']))$conf['anounce']=$conf['gg_announce'].$conf['anounce'];

if($is_fenzhan == true && $siterow['power']==2){
	if($siterow['ktfz_price']>0)$conf['fenzhan_price']=$siterow['ktfz_price'];
	if($conf['fenzhan_cost2']<=0)$conf['fenzhan_cost2']=$conf['fenzhan_price2'];
	if($siterow['ktfz_price2']>0 && $siterow['ktfz_price2']>=$conf['fenzhan_cost2'])$conf['fenzhan_price2']=$siterow['ktfz_price2'];
}

if($conf['sitename_hide']==1 && !empty($conf['title'])){
	$hometitle = $conf['title'];
}else{
	$hometitle = $conf['sitename'].(!empty($conf['title'])?' - '.$conf['title']:null);
}

list($background_image, $background_css) = \lib\Template::getBackground();

if($conf['invite_tid'] && isset($_GET['i']) && $_GET['i']!=$_COOKIE['invite']){
	$invite_result = processInvite($_GET['i']);
	if($invite_result=='captcha'){
		@header('Content-Type: text/html; charset=UTF-8');
		include TEMPLATE_ROOT.'default/captcha.php';
		exit;
	}
}

if($conf['forceloginhome']==1 && !$islogin2){
	exit("<script language='javascript'>window.location.href='./user/login.php?back=index';</script>");
}

$mod = isset($_GET['mod'])?$_GET['mod']:'index';

if (isset($_GET['template_preview']) && preg_match('/^[\x{4e00}-\x{9fa5}a-zA-Z0-9\-_]+$/u', $_GET['template_preview'])) {
	$conf['template'] = $_GET['template_preview'];
}

$loadfile = \lib\Template::load($mod);
include $loadfile;

$template_layout_config = TEMPLATE_ROOT . $conf['template'] . '/layout_config.json';
// 编辑器 iframe 自带回显，避免两处抢改导致基准漂移
if (empty($_GET['tpl_editor']) && file_exists($template_layout_config)) {
	$layout_data = json_decode(file_get_contents($template_layout_config), true);
	if (!empty($layout_data['textEdits']) && is_array($layout_data['textEdits'])) {
		echo '<script>';
		echo '(function(){';
		echo 'var edits=' . json_encode($layout_data['textEdits'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . ';';
		echo 'function tplNorm(s){return String(s==null?\'\':s).replace(/[\\u200B-\\u200D\\uFEFF]/g,\'\').replace(/\\s+/g,\' \').trim();} function tplHash(s){var h=5381;for(var i=0;i<s.length;i++){h=((h<<5)+h+s.charCodeAt(i))>>>0;}return h.toString(36);} /* 编辑器会注入自有 class，算哈希前必须剔除，否则与前台永远对不上 */function tplCleanCls(c){return tplNorm(String(c==null?\'\':c).replace(/\\btpl-editable-text\\b|\\bediting\\b|\\btpl-editor-input\\b/g,\' \')).replace(/\\s+/g,\' \').trim().slice(0,40);} function tplBaseKey(el,text){var tag=(el.tagName||\'span\').toLowerCase();return tag+\'_\'+tplHash(tplNorm(text))+\'_\'+tplHash(tplCleanCls(el.className));} function tplBuildKeys(els){var seen={},out=[];for(var i=0;i<els.length;i++){var el=els[i];var text=tplNorm(el.innerText||el.textContent||\'\');var b=tplBaseKey(el,text);var n=(seen[b]=(seen[b]||0)+1);out.push({el:el,key:b+\'#\'+n,text:text});}return out;} /* 用 data-original-text（模板原文）重建基准，与前台 index.php 逐字一致 */function tplOriginalKeys(els){var fake=[],i,e,o;for(i=0;i<els.length;i++){e=els[i];o=e.getAttribute?tplNorm(e.getAttribute(\'data-original-text\')):\'\';if(!o)o=tplNorm(e.innerText||e.textContent||\'\');fake.push({tagName:e.tagName,className:e.className,innerText:o,textContent:o});}return tplBuildKeys(fake);} function tplSetText(el,v){var i,n;for(i=0;i<el.childNodes.length;i++){n=el.childNodes[i];if(n.nodeType===3&&tplNorm(n.nodeValue)!==\'\'){n.nodeValue=v;return;}}el.textContent=v;} function tplIsEditable(el){if(el.closest(\'script\')||el.closest(\'style\')||el.closest(\'link\')||el.closest(\'meta\'))return false;if(el.querySelector(\'input,textarea,select,button,img,iframe,canvas,svg\'))return false;if(el.children.length!==0)return false;var t=tplNorm(el.innerText||el.textContent||\'\');return t.length>0&&t.length<200;} var TPL_SEL=\'h1,h2,h3,h4,h5,span,p,a,b,strong,small,label,button,td,th,li,.btn,.list-group-item,.widget-heading,.panel-title,.block-title h4\'; function tplCollect(doc){var all=doc.querySelectorAll(TPL_SEL),els=[];for(var i=0;i<all.length;i++){if(tplIsEditable(all[i]))els.push(all[i]);}return els;}';
		echo 'document.addEventListener("DOMContentLoaded",function(){';
		echo 'var els=tplCollect(document),keys=tplBuildKeys(els),ks=Object.keys(edits);';
		echo 'var legacy=ks.length>0&&ks.every(function(k){return /^\d+$/.test(k);});';
		echo 'for(var i=0;i<keys.length;i++){var id=legacy?String(i):keys[i].key;if(edits[id]!=null&&edits[id]!==""){tplSetText(keys[i].el,edits[id]);}}';
		echo '});})();';
		echo '</script>';
	}
}

include ROOT."template/default/chat/widget.php";