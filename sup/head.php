<?php
// 供货商控制台 · 框架头部（结构重写版 v2）
// 模板路由统一：CDN 映射收敛到 lib\TemplateRoute（等价迁移，URL 不变）
require_once SYSTEM_ROOT . 'lib/TemplateRoute.php';
$cdnpublic = \lib\TemplateRoute::cdnPrefix($conf, 'sup');
$cdnserver = \lib\TemplateRoute::cdnServer($conf);

if(substr($suprow['user'],0,3)=='qq_' && !empty($suprow['nickname'])){
	$nickname = htmlspecialchars($suprow['nickname']);
}else{
	$nickname = $suprow['user'];
}
if(empty($suprow['qq']) && !empty($suprow['faceimg'])){
	$faceimg = htmlspecialchars($suprow['faceimg']);
}elseif(!empty($suprow['qq'])){
	$faceimg = '//q4.qlogo.cn/headimg_dl?dst_uin='.$suprow['qq'].'&spec=100';
}else{
	$faceimg = '../assets/img/user.png';
}

$newuserhead=null;
$newuserfoot=null;
$template_route = \lib\Template::loadRoute();
if($template_route){
	$newuserhead = $template_route['userhead'];
	$newuserfoot = $template_route['userfoot'];
	if($template_route['userindex'] && checkIfActive(',index')){
		include($template_route['userindex']);exit;
	}
}
if($newuserhead){
	include($newuserhead);
	return;
}

// 导航结构：一级分类 + 二级功能，全部常驻侧边栏
$_self = isset($_SERVER['SCRIPT_NAME']) ? basename($_SERVER['SCRIPT_NAME']) : 'index.php';
$_modNow = isset($_GET['mod']) ? $_GET['mod'] : 'user';
$SUP_NAV = array(
	array('key'=>'dash','label'=>'工作台','icon'=>'fa-th-large','url'=>'./','pages'=>array('index.php'),
		'sub'=>array(
			array('label'=>'控制台概览','url'=>'./','icon'=>'fa-tachometer','pages'=>array('index.php')),
		)),
	array('key'=>'goods','label'=>'商品中心','icon'=>'fa-cube','url'=>'shoplist.php','pages'=>array('shoplist.php','shopedit.php','fakalist.php','fakakms.php','list.php'),
		'sub'=>array(
			array('label'=>'商品管理','url'=>'shoplist.php','icon'=>'fa-list','pages'=>array('shoplist.php','shopedit.php')),
			array('label'=>'发卡库存','url'=>'fakalist.php','icon'=>'fa-cubes','pages'=>array('fakalist.php')),
			array('label'=>'订单管理','url'=>'list.php','icon'=>'fa-shopping-cart','pages'=>array('list.php')),
		)),
	array('key'=>'fund','label'=>'资金中心','icon'=>'fa-credit-card','url'=>'record.php','pages'=>array('bond.php','recharge.php','tixian.php','record.php'),
		'sub'=>array(
			array('label'=>'保证金','url'=>'bond.php','icon'=>'fa-lock','pages'=>array('bond.php')),
			array('label'=>'在线充值','url'=>'recharge.php','icon'=>'fa-plus-circle','pages'=>array('recharge.php')),
			array('label'=>'余额提现','url'=>'tixian.php','icon'=>'fa-bank','pages'=>array('tixian.php')),
			array('label'=>'收支明细','url'=>'record.php','icon'=>'fa-exchange','pages'=>array('record.php')),
		)),
	array('key'=>'msg','label'=>'消息中心','icon'=>'fa-envelope-o','url'=>'message.php','pages'=>array('message.php','workorder.php'),
		'sub'=>array(
			array('label'=>'站内消息','url'=>'message.php','icon'=>'fa-envelope','pages'=>array('message.php')),
			array('label'=>'我的工单','url'=>'workorder.php','icon'=>'fa-life-ring','pages'=>array('workorder.php')),
		)),
	array('key'=>'setting','label'=>'账户设置','icon'=>'fa-cog','url'=>'uset.php?mod=user','pages'=>array('uset.php'),
		'sub'=>array(
			array('label'=>'资料设置','url'=>'uset.php?mod=user','icon'=>'fa-user','pages'=>array('uset.php'),'mod'=>'user'),
			array('label'=>'收款信息','url'=>'uset.php?mod=skimg','icon'=>'fa-image','pages'=>array('uset.php'),'mod'=>'skimg'),
			array('label'=>'通知偏好','url'=>'uset.php?mod=notify','icon'=>'fa-bell','pages'=>array('uset.php'),'mod'=>'notify'),
		)),
);
// 二级项是否高亮：同页面时再用 mod 精确区分（uset.php 三个页共用同一文件）
function supNavActive($it, $self, $modNow){
	if(!in_array($self, $it['pages'], true)) return false;
	if(isset($it['mod'])) return ($modNow === $it['mod']);
	return true;
}
$curGroup='dash'; $curGroupLabel='工作台';
foreach($SUP_NAV as $g){
	$hit=false;
	foreach($g['sub'] as $it){ if(supNavActive($it,$_self,$_modNow)){ $hit=true; break; } }
	if($hit || in_array($_self,$g['pages'],true)){ $curGroup=$g['key']; $curGroupLabel=$g['label']; break; }
}

// 未读消息数（顶栏铃铛角标）
$sup_unread = 0;
if(isset($suprow['power'])){
	if($suprow['power']==2) $_mt='0,2,4';
	elseif($suprow['power']==1) $_mt='0,2,3';
	else $_mt='0,1';
	$_read = array_filter(explode(',',(string)(isset($suprow['msgread'])?$suprow['msgread']:'')));
	$_dsid = intval(isset($suprow['sid']) ? $suprow['sid'] : 0);
	$_rs = $DB->query("SELECT id FROM pre_message WHERE active=1 AND ((type IN ($_mt) AND touid=0) OR (type=5 AND touid=$_dsid)) ORDER BY id DESC LIMIT 50");
	while($_r = $_rs->fetch()){ if(!in_array($_r['id'],$_read)) $sup_unread++; }
}

@header('Content-Type: text/html; charset=UTF-8');
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
  <meta charset="utf-8" />
  <title><?php echo $title ?></title>
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge,chrome=1" />
  <link href="<?php echo $cdnpublic?>twitter-bootstrap/3.4.1/css/bootstrap.min.css" rel="stylesheet"/>
  <link href="<?php echo $cdnpublic?>font-awesome/4.7.0/css/font-awesome.min.css" rel="stylesheet"/>
  <link rel="stylesheet" href="<?php echo $cdnserver?>assets/user/css/animate.css" type="text/css" />
  <link rel="stylesheet" href="<?php echo $cdnserver?>assets/user/css/app.css" type="text/css" />
  <style>
    /* SupplyOS 供货商工作台 —— 结构重写 */
  :root{
    --ink-900:#0b1220; --ink-800:#131c30; --ink-700:#1e293b;
    --brand:#4f46e5; --brand-600:#4338ca; --brand-300:#a5b4fc; --brand-050:#eef2ff;
    --doc-bg:#f4f6fb; --card:#fff; --line:#e7eaf1;
    --txt:#1e293b; --txt-2:#64748b; --ok:#16a34a; --warn:#d97706; --danger:#dc2626; --info:#0891b2;
    --top-h:58px; --rail-w:236px; --radius:14px;
    --shadow:0 1px 2px rgba(16,24,40,.04),0 10px 30px rgba(16,24,40,.06);
    --shadow-sm:0 1px 3px rgba(16,24,40,.08);
  }
  *{box-sizing:border-box;}
  html,body{margin:0;padding:0;}
  body{
    font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,"Helvetica Neue","PingFang SC","Microsoft YaHei",sans-serif;
    background:var(--doc-bg);color:var(--txt);font-size:14px;line-height:1.55;
    -webkit-font-smoothing:antialiased;-moz-osx-font-smoothing:grayscale;
  }
  a{color:var(--brand)!important;text-decoration:none;}
  a:hover,a:focus{color:var(--brand-600)!important;text-decoration:none;}
  .app-shell{padding-top:var(--top-h);min-height:100vh;}

    /* 顶部工具条（仅品牌/位置/消息/账户，无主导航） */
  .sup-topbar{
    position:fixed;top:0;left:0;right:0;height:var(--top-h);z-index:1050;
    background:var(--ink-900);box-shadow:0 1px 0 rgba(255,255,255,.05);
    display:flex;align-items:center;
  }
  .sup-topbar .menu-btn{
    display:none;background:transparent;border:none;color:#cbd5e1;font-size:19px;
    padding:0 14px;height:100%;cursor:pointer;
  }
  .sup-topbar .brand{
    width:var(--rail-w);flex:0 0 var(--rail-w);height:100%;
    display:flex;align-items:center;gap:10px;padding:0 20px;
    color:#f8fafc!important;font-weight:700;font-size:17px;letter-spacing:.2px;
    border-right:1px solid rgba(255,255,255,.07);
  }
  .sup-topbar .brand i{color:var(--brand-300);font-size:20px;}
  .sup-topbar .brand .brand-mini{display:none;}
  .top-context{
    flex:1 1 auto;display:flex;align-items:center;gap:9px;padding:0 22px;min-width:0;
    color:#9fb0c9;font-size:13px;
  }
  .top-context .tc-dot{width:7px;height:7px;border-radius:50%;background:var(--brand-300);flex:0 0 7px;}
  .top-context .tc-sep{color:#4b5a72;}
  .top-context .tc-cur{color:#e7edf7;font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
  .sup-topright{display:flex;align-items:center;gap:6px;padding:0 16px 0 8px;flex:0 0 auto;}
  .icon-btn{
    position:relative;width:38px;height:38px;border-radius:10px;border:none;
    background:transparent;color:#cbd5e1;font-size:17px;cursor:pointer;
    display:flex;align-items:center;justify-content:center;transition:background .15s,color .15s;
  }
  .icon-btn:hover{background:rgba(255,255,255,.08);color:#fff;}
  .icon-btn .badge{
    position:absolute;top:2px;right:1px;min-width:17px;height:17px;padding:0 4px;
    background:var(--danger);color:#fff;font-size:10px;font-weight:700;line-height:17px;
    border-radius:9px;text-align:center;border:2px solid var(--ink-900);
  }
  .top-user{
    display:flex;align-items:center;gap:9px;padding:5px 8px!important;border-radius:10px!important;
    color:#e2e8f0!important;cursor:pointer;
  }
  .top-user:hover{background:rgba(255,255,255,.08)!important;}
  .top-user img{width:30px;height:30px;border-radius:50%;object-fit:cover;border:2px solid rgba(255,255,255,.25);}
  .top-user .caret{border-top-color:#94a3b8;}
  .top-user .uname{font-size:13px;font-weight:600;max-width:120px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
  .sup-topright .dropdown-menu{
    left:auto!important;right:0!important;    /* 右上角对齐，避免手机端向左溢出被裁切 */
    border:1px solid var(--line)!important;border-radius:12px!important;
    box-shadow:var(--shadow)!important;padding:6px 0!important;min-width:180px;max-width:calc(100vw - 24px);margin-top:8px!important;
  }
  .sup-topright .dropdown-menu li a{color:var(--txt)!important;font-size:13px;padding:9px 15px;display:flex;align-items:center;gap:9px;}
  .sup-topright .dropdown-menu li a:hover{background:var(--brand-050)!important;color:var(--brand)!important;}
  .sup-topright .dropdown-menu .divider{margin:6px 0;background:var(--line);}

    /* 左侧完整分类树 */
  .sup-rail{
    position:fixed;left:0;top:var(--top-h);bottom:0;width:var(--rail-w);z-index:1040;
    background:var(--card);border-right:1px solid var(--line);
    display:flex;flex-direction:column;overflow-y:auto;
  }
  .rail-nav{padding:12px 11px 8px;flex:1 1 auto;}
  .nav-group{margin-bottom:6px;}
  .nav-group-hd{
    display:flex;align-items:center;gap:2px;border-radius:10px;
    transition:background .15s;
  }
  .nav-group-hd:hover{background:#f6f7fb;}
  .ng-link{
    flex:1 1 auto;display:flex;align-items:center;gap:11px;padding:10px 11px;min-width:0;
    color:var(--ink-700)!important;font-size:14px;font-weight:700;cursor:pointer;user-select:none;
  }
  .ng-ico{
    width:34px;height:34px;flex:0 0 34px;border-radius:9px;background:#f1f3f9;
    display:flex;align-items:center;justify-content:center;font-size:15px;color:#7c8aa5;transition:all .15s;
  }
  .nav-group.cur .ng-ico{background:var(--brand-050);color:var(--brand);}
  .ng-label{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
  .nav-group.cur .ng-label{color:var(--brand)!important;}
  .ng-toggle{
    flex:0 0 30px;width:30px;height:34px;border:none;background:transparent;
    color:#9aa6bc;cursor:pointer;font-size:13px;
    display:flex;align-items:center;justify-content:center;
  }
  .ng-toggle i{transition:transform .2s;}
  .nav-group.open .ng-toggle i{transform:rotate(180deg);}
  .nav-group-bd{
    overflow:hidden;max-height:0;transition:max-height .25s ease;
    margin:2px 0 0 15px;padding-left:12px;border-left:1px solid var(--line);
  }
  .nav-group.open .nav-group-bd{max-height:420px;}
  .nav-item{
    display:flex;align-items:center;gap:9px;padding:8px 12px;margin:2px 0;
    border-radius:8px;color:var(--txt-2)!important;font-size:13px;font-weight:500;
    position:relative;transition:background .15s,color .15s;
  }
  .nav-item i{width:16px;text-align:center;color:#9aa6bc;font-size:13px;}
  .nav-item:hover{background:#f6f7fb!important;color:var(--ink-700)!important;}
  .nav-item.active{background:var(--brand-050)!important;color:var(--brand)!important;font-weight:600;}
  .nav-item.active i{color:var(--brand);}
  .nav-item.active:before{
    content:"";position:absolute;left:-16px;top:9px;bottom:9px;width:3px;
    background:var(--brand);border-radius:0 3px 3px 0;
  }
  .rail-foot{border-top:1px solid var(--line);padding:10px 12px 16px;}
  .rail-foot a{
    display:flex;align-items:center;gap:12px;padding:9px 13px;border-radius:9px;
    color:var(--txt-2)!important;font-size:13px;
  }
  .rail-foot a:hover{background:#f6f7fb!important;color:var(--ink-700)!important;}
  .rail-foot a i{width:18px;text-align:center;color:#94a3b8;}
  .sup-rail::-webkit-scrollbar{width:5px;}
  .sup-rail::-webkit-scrollbar-thumb{background:#d7dce6;border-radius:3px;}

    /* 内容区 */
  .sup-main{margin-left:var(--rail-w);min-height:calc(100vh - var(--top-h));transition:margin-left .25s ease;}
  .sup-content{padding:22px 28px 44px;}
  .sup-crumb{display:flex;align-items:center;gap:8px;font-size:13px;color:var(--txt-2);margin-bottom:18px;flex-wrap:wrap;}
  .sup-crumb a{color:var(--txt-2)!important;}
  .sup-crumb a:hover{color:var(--brand)!important;}
  .sup-crumb .sep{color:#c3cbd8;}
  .sup-crumb .cur{color:var(--ink-700);font-weight:600;}
  .sup-page-h{display:flex;align-items:center;justify-content:space-between;gap:14px;margin-bottom:20px;flex-wrap:wrap;}
  .sup-page-h h1{font-size:20px;font-weight:700;margin:0;color:var(--ink-900);letter-spacing:.2px;}
  .sup-content > .wrapper{padding:0;}

    /* 覆盖页面内通用组件（保留 bootstrap */
  .panel{border:1px solid var(--line)!important;border-radius:var(--radius)!important;box-shadow:var(--shadow-sm)!important;margin-bottom:18px;background:var(--card)!important;overflow:hidden;}
  .panel-heading{background:#fff!important;color:var(--ink-700)!important;border-bottom:1px solid var(--line)!important;font-weight:600;padding:14px 18px;}
  .panel-heading[style*="9999CC"],.panel-heading[style*="9999cc"]{background:var(--ink-800)!important;color:#fff!important;}
  .panel-body{padding:18px;}
  .panel-footer{background:#f8fafc!important;border-top:1px solid var(--line)!important;padding:12px 18px;}
  .well{background:#f8fafc!important;border:1px solid var(--line)!important;border-radius:10px!important;box-shadow:none!important;}
  .table{background:var(--card)!important;}
  .table>thead>tr>th{background:#f8fafc!important;color:var(--ink-700)!important;font-weight:600;font-size:13px;border-bottom:1px solid var(--line)!important;}
  .table>tbody>tr>td{border-top:1px solid var(--line)!important;vertical-align:middle!important;}
  .table-striped>tbody>tr:nth-of-type(odd){background:#fbfcfe!important;}
  .table-hover>tbody>tr:hover{background:var(--brand-050)!important;}
  .table-responsive{border-radius:var(--radius)!important;}
  .btn{border-radius:9px!important;font-weight:500;padding:7px 14px;transition:all .15s;}
  .btn-primary{background:var(--brand)!important;border-color:var(--brand)!important;}
  .btn-primary:hover,.btn-primary:focus{background:var(--brand-600)!important;border-color:var(--brand-600)!important;}
  .btn-default{background:#fff!important;border-color:var(--line)!important;color:var(--txt)!important;}
  .btn-default:hover{background:#f8fafc!important;}
  .btn-danger{background:var(--danger)!important;border-color:var(--danger)!important;}
  .btn-success{background:var(--ok)!important;border-color:var(--ok)!important;}
  .btn-info{background:var(--info)!important;border-color:var(--info)!important;}
  .btn-warning{background:var(--warn)!important;border-color:var(--warn)!important;}
  .btn-xs{padding:4px 9px!important;font-size:12px;border-radius:6px!important;}
  .form-control,.form-control[readonly]{background:#fff!important;border:1px solid var(--line)!important;border-radius:9px!important;color:var(--txt)!important;box-shadow:none!important;}
  .form-control:focus{border-color:var(--brand)!important;box-shadow:0 0 0 3px rgba(79,70,229,.12)!important;}
  input[type="text"],input[type="password"],input[type="email"],input[type="number"],input[type="url"],textarea,select{background:#fff!important;border:1px solid var(--line)!important;color:var(--txt)!important;border-radius:9px;}
  input:focus,textarea:focus,select:focus{border-color:var(--brand)!important;outline:none;}
  .control-label{font-weight:600;color:var(--ink-700);}
  .pagination>li>a,.pagination>li>span{color:var(--brand)!important;border-color:var(--line)!important;}
  .pagination>.active>a,.pagination>.active>span{background:var(--brand)!important;border-color:var(--brand)!important;}
  .label-success{background:var(--ok)!important;}
  .label-warning{background:var(--warn)!important;}
  .breadcrumb{background:transparent!important;}
  .apple-btn,.apple-btn-primary{border-radius:9px!important;border:none!important;background:var(--brand)!important;color:#fff!important;font-weight:500;font-size:14px;padding:9px 18px;transition:all .2s;}
  .apple-btn:hover,.apple-btn-primary:hover{background:var(--brand-600)!important;color:#fff!important;}
  .apple-btn-secondary{background:#eef1f7!important;color:var(--ink-700)!important;}
  .apple-btn-white{background:#fff!important;color:var(--brand)!important;border:1px solid var(--line)!important;}

    /* 遮罩（移动端抽屉） */
  .rail-backdrop{position:fixed;inset:0;background:rgba(11,18,32,.5);z-index:1035;display:none;}
  .rail-backdrop.show{display:block;}

    /* 五档响应式 */
  @media (min-width:1200px){
    .sup-content{padding:24px 34px 48px;max-width:1500px;margin:0 auto;}
  }
  @media (min-width:992px) and (max-width:1199px){
    :root{--rail-w:216px;}
    .sup-topbar .brand{padding:0 14px;font-size:15px;}
    .nav-item{font-size:12px;}
  }
  @media (max-width:991px){
    :root{--top-h:54px;--rail-w:260px;}
    .sup-topbar .menu-btn{display:block;}
    .sup-topbar .brand{width:auto;flex:0 0 auto;border-right:none;padding:0 6px 0 0;}
    .sup-topbar .brand .brand-full{display:none;}
    .sup-topbar .brand .brand-mini{display:inline;}
    .sup-rail{left:calc(var(--rail-w) * -1);top:var(--top-h);box-shadow:8px 0 30px rgba(11,18,32,.25);transition:left .25s ease;}
    .sup-rail.drawer-open{left:0;}
    .sup-main{margin-left:0!important;}
    .top-user .uname{display:none;}
    .top-context{padding:0 12px;}
  }
  @media (max-width:767px){
    .sup-content{padding:14px 13px 32px;}
    .sup-page-h h1{font-size:18px;}
    .sup-crumb{margin-bottom:14px;}
    .panel-heading{padding:12px 14px;}
    .panel-body{padding:14px;}
    .btn-group{width:100%;flex-wrap:wrap;gap:6px;}
    .btn-group .btn{flex:1 1 auto;}
    .table{font-size:13px;}
    input,select,textarea{max-width:100%;}
    .top-context .tc-group{display:none;}
  }
  @media (max-width:400px){
    :root{--top-h:50px;--rail-w:240px;}
    .sup-content{padding:10px 8px 24px;}
    .sup-crumb{font-size:12px;}
    .panel{margin-bottom:12px;border-radius:11px!important;}
    .panel-heading{padding:10px 12px;font-size:13px;}
    .panel-body{padding:12px;}
    .btn{padding:6px 10px!important;font-size:12px;}
    .btn-xs{padding:3px 6px!important;font-size:11px;}
    .table{font-size:12px;}
    .form-control{font-size:13px;padding:6px 10px;}
    .col-xs-12,.col-xs-6,.col-xs-4,.col-xs-8{float:none!important;width:100%!important;}
    .icon-btn{width:34px;height:34px;}
    .top-context{padding:0 6px;}
  }
  </style>
    <script src="<?php echo $cdnpublic?>jquery/2.1.4/jquery.min.js"></script>
    <script src="<?php echo $cdnpublic?>twitter-bootstrap/3.4.1/js/bootstrap.min.js"></script>
    <script src="<?php echo $cdnpublic?>layer/3.1.1/layer.js"></script>
    <script>
    /* 全局 layer 助手（沿用原约定，全面 layer 化） */
    window.supConfirm = function(el, msg, yes){
      layer.confirm(msg || '确定执行此操作吗？', {icon:3, title:'操作确认', btn:['确定','取消']}, function(idx){
        layer.close(idx);
        if(typeof yes === 'function'){ yes(); }
        else if(el && el.href){ window.location.href = el.href; }
      });
      return false;
    };
    window.supMsg = function(msg, icon, cb){
      layer.msg(msg, {icon:(typeof icon === 'number' ? icon : 1), time:1800}, typeof cb === 'function' ? cb : function(){});
    };
    </script>
    <script src="<?php echo $cdnserver?>assets/user/js/app.js"></script>
    <script>
    $(document).ready(function(){
      var aside = $('.sup-rail'), backdrop = $('<div class="rail-backdrop"></div>');
      $(document.body).append(backdrop);
      function openRail(){ aside.addClass('drawer-open'); backdrop.addClass('show'); }
      function closeRail(){ aside.removeClass('drawer-open'); backdrop.removeClass('show'); }
      $('.sup-topbar .menu-btn').on('click', function(e){ e.preventDefault(); aside.hasClass('drawer-open') ? closeRail() : openRail(); });
      backdrop.on('click', closeRail);
      // 分类手风琴：点整行分类头（文字/图标/箭头均可）只展开或收起，不跳转；
      // 点开一个组时收起其它组；点已展开的组则关闭。真正的跳转只由二级 .nav-item 负责。
      aside.on('click', '.nav-group-hd', function(e){
        e.preventDefault(); e.stopPropagation();
        var $g = $(this).closest('.nav-group');
        var willOpen = !$g.hasClass('open');
        aside.find('.nav-group').removeClass('open');
        if(willOpen) $g.addClass('open');
      });
      // 移动端点击二级功能项（真正跳转）后关闭抽屉；点分类头仅展开，不关闭
      aside.on('click', '.nav-item', function(){ if($(window).width()<=991) closeRail(); });
      $(window).on('resize', function(){ if($(window).width()>991) closeRail(); });

      // 通用 ajax 异步表单
      // 给表单加 data-ajax 即走异步提交：后端保持原逻辑（输出 layer 脚本/JSON），
      // 这里拦截 submit，ajax 提交后执行响应中的 <script>（保留原 layer 反馈与跳转），
      // 不刷新整页。上传表单用 data-ajax="form" 走 FormData。
      $(document).on('submit', 'form[data-ajax]', function(e){
        e.preventDefault();
        var $f = $(this), mode = $f.attr('data-ajax');
        var url = $f.attr('action') || location.href;
        var method = ($f.attr('method') || 'POST').toUpperCase();
        var isFormData = (mode === 'form');
        var payload = isFormData ? new FormData(this) : $f.serialize();
        var $btn = $f.find('[type=submit]').prop('disabled', true);
        var ii = layer.load(2, {shade:[0.1,'#fff']});
        $.ajax({
          url: url, type: method, data: payload,
          processData: isFormData ? false : true,
          contentType: isFormData ? false : undefined,
          dataType: 'text', timeout: 30000,
          success: function(resp){
            layer.close(ii); $btn.prop('disabled', false);
            resp = $.trim(resp || '');
            // JSON 响应
            if(resp.charAt(0) === '{'){
              var obj = {}; try{ obj = JSON.parse(resp); }catch(err){}
              if(obj.code !== undefined && obj.code < 0){ layer.msg(obj.msg || '操作失败', {icon:2}); return; }
              layer.msg(obj.msg || '操作成功', {icon:1}, function(){ if(obj.url) location.href = obj.url; });
              return;
            }
            // 执行后端输出的 <script>（原 layer.alert / 跳转逻辑）
            var scripts = resp.match(/<script[^>]*>[\s\S]*?<\/script>/gi) || [];
            if(scripts.length){
              scripts.forEach(function(s){
                var code = s.replace(/^<script[^>]*>/i, '').replace(/<\/script>\s*$/i, '');
                try{ (0, eval)(code); }catch(err){}
              });
              return;
            }
            // showmsg 输出的 panel HTML：提取提示文本 + 跳转链接，弹窗后跳转
            if(resp.indexOf('class="panel') !== -1 && resp.indexOf('panel-body') !== -1){
              var $panel = $('<div>'+resp+'</div>');
              var bodyHtml = $panel.find('.panel-body').first().html() || '';
              var link = $panel.find('.panel-body a[href]').first().attr('href') || '';
              var icon = /panel-success/.test(resp) ? 1 : (/panel-danger/.test(resp) ? 2 : 0);
              // 去掉"返回上一页"链接，只保留主提示文案
              var tmp = $('<div>'+bodyHtml+'</div>');
              tmp.find('hr').remove();
              tmp.find('a').each(function(){ var t=$(this).text(); if(/返回上一页/.test(t)) $(this).remove(); });
              var text = $.trim(tmp.text() || '操作成功');
              var doJump = function(){ if(link && link.indexOf('javascript:')!==0 && /^(\.\/|\/|https?:|\?)/.test(link)) location.href = link; };
              if(icon===1){ layer.alert(text, {icon:1}, doJump); }
              else { layer.alert(text, {icon:icon}, doJump); }
              return;
            }
            layer.msg('操作成功', {icon:1});
          },
          error: function(){
            layer.close(ii); $btn.prop('disabled', false);
            layer.msg('请求失败，请稍后重试', {icon:2});
          }
        });
      });
    });
    </script>
  <!--[if lt IE 9]>
    <script src="<?php echo $cdnpublic?>html5shiv/3.7.3/html5shiv.min.js"></script>
    <script src="<?php echo $cdnpublic?>respond.js/1.4.2/respond.min.js"></script>
  <![endif]-->
</head>
<body>
<?php if($islogin3==1){
if($suprow['status']==0){
	sysmsg('你的账号已被封禁！',true);exit;
}
?>
<div class="app-shell">
  <!-- 顶部工具条：品牌 / 当前位置 / 消息 / 账户 -->
  <header class="sup-topbar">
    <button class="menu-btn" type="button" aria-label="展开菜单"><i class="fa fa-bars"></i></button>
    <a href="./" class="brand">
      <i class="fa fa-cubes"></i>
      <span class="brand-full">供货商工作台</span>
      <span class="brand-mini">SUP</span>
    </a>
    <div class="top-context">
      <span class="tc-dot"></span>
      <span class="tc-group"><?php echo $curGroupLabel?></span>
      <span class="tc-sep tc-group">/</span>
      <span class="tc-cur"><?php echo $title?></span>
    </div>
    <div class="sup-topright">
      <a href="message.php" class="icon-btn" title="消息通知">
        <i class="fa fa-bell-o"></i>
        <?php if($sup_unread>0){ ?><span class="badge"><?php echo $sup_unread>99?'99+':$sup_unread?></span><?php } ?>
      </a>
      <div class="dropdown user-dropdown">
        <a href="#" class="top-user" data-toggle="dropdown">
          <img src="<?php echo $faceimg?>" alt="avatar">
          <span class="uname"><?php echo $nickname?></span>
          <b class="caret"></b>
        </a>
        <ul class="dropdown-menu">
          <li><a href="./"><i class="fa fa-th-large"></i> 工作台</a></li>
          <li><a href="uset.php?mod=user"><i class="fa fa-user"></i> 修改资料</a></li>
          <li><a href="../"><i class="fa fa-external-link"></i> 返回首页</a></li>
          <li class="divider"></li>
          <li><a href="login.php?logout"><i class="fa fa-sign-out"></i> 退出登录</a></li>
        </ul>
      </div>
    </div>
  </header>

  <!-- 左侧完整分类树：一级分类 + 二级功能常驻 -->
  <aside class="sup-rail">
    <nav class="rail-nav">
      <?php foreach($SUP_NAV as $g){
        $gActive = ($curGroup === $g['key']);
      ?>
      <div class="nav-group <?php echo $gActive?'open cur':''?>">
        <div class="nav-group-hd" role="button" tabindex="0">
          <div class="ng-link">
            <span class="ng-ico"><i class="fa <?php echo $g['icon']?>"></i></span>
            <span class="ng-label"><?php echo $g['label']?></span>
          </div>
          <button class="ng-toggle" type="button" aria-label="展开/收起"><i class="fa fa-angle-down"></i></button>
        </div>
        <div class="nav-group-bd">
          <?php foreach($g['sub'] as $it){
            $itActive = supNavActive($it, $_self, $_modNow);
          ?>
          <a href="<?php echo $it['url']?>" class="nav-item <?php echo $itActive?'active':''?>">
            <i class="fa <?php echo $it['icon']?>"></i><span><?php echo $it['label']?></span>
          </a>
          <?php } ?>
        </div>
      </div>
      <?php } ?>
    </nav>
    <div class="rail-foot">
      <a href="../"><i class="fa fa-home"></i> 返回商城首页</a>
      <a href="login.php?logout"><i class="fa fa-sign-out"></i> 退出登录</a>
    </div>
  </aside>

  <!-- 内容区 -->
  <div class="sup-main">
    <div class="sup-content">
      <div class="sup-crumb">
        <a href="./">工作台</a>
        <span class="sep">/</span>
        <span><?php echo $curGroupLabel?></span>
        <span class="sep">/</span>
        <span class="cur"><?php echo $title?></span>
      </div>
      <div class="sup-page-h">
        <div><h1><?php echo $title?></h1></div>
      </div>
<?php }?>
