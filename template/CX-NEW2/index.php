<?php
if(!defined('IN_CRONLITE'))exit();
$zid = $conf['zid'];
$site_info=$DB->getRow("select appurl from pre_site where zid='$zid' limit 1");
if (empty($site_info['appurl'])) {
  $xr=$conf['appurl'];
} else {
  $xr=$site_info['appurl'];
}
// 站点上线时间：取最早的站点创建时间作为「稳定运行」计时基准
$upstart_ts = 0;
try {
    $first_site = $DB->getRow("SELECT addtime FROM pre_site WHERE addtime IS NOT NULL ORDER BY addtime ASC LIMIT 1");
    if (!empty($first_site['addtime'])) {
        $upstart_ts = strtotime($first_site['addtime']);
    }
} catch (Exception $e) { $upstart_ts = 0; }
if (!$upstart_ts || $upstart_ts > time()) $upstart_ts = strtotime('2026-11-12 00:21:13'); // 兜底基准
?>
<!DOCTYPE html>
<html lang="zh-cn">
<head>
  <meta charset="utf-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no"/>
  <title><?php echo $conf['sitename']?><?php echo $conf['title']?></title>
  <meta name="keywords" content="<?php echo $conf['keywords']?>">
  <meta name="description" content="<?php echo $conf['description']?>">
  <?php if(!empty($conf['favicon'])){?>
  <link rel="icon" href="<?php echo $cdnserver?>/<?php echo $conf['favicon']?>" type="image/x-icon" />
  <link rel="shortcut icon" href="<?php echo $cdnserver?>/<?php echo $conf['favicon']?>" type="image/x-icon" />
  <?php }else{?>
  <link rel="icon" href="<?php echo $cdnserver?>assets/img/favicon/favicon.ico" type="image/x-icon" />
  <link rel="shortcut icon" href="<?php echo $cdnserver?>assets/img/favicon/favicon.ico" type="image/x-icon" />
  <?php }?>
  
  <!-- 预加载关键资源 -->
  <!-- 暂时移除预加载，避免跨域问题 -->
  
  <!-- 预加载字体资源 -->
  <link rel="preload" href="//lib.baomitu.com/font-awesome/4.7.0/fonts/fontawesome-webfont.woff2?v=4.7.0" as="font" type="font/woff2" crossorigin>
  <link rel="preload" href="//lib.baomitu.com/twitter-bootstrap/3.3.7/fonts/glyphicons-halflings-regular.woff2" as="font" type="font/woff2" crossorigin>
  
  <!-- 关键CSS优先加载 - 使用最快的CDN -->
  <link href="//lib.baomitu.com/twitter-bootstrap/3.3.7/css/bootstrap.min.css" rel="stylesheet"/>
  <link href="//lib.baomitu.com/font-awesome/4.7.0/css/font-awesome.min.css" rel="stylesheet"/>
  <link rel="stylesheet" href="<?php echo $cdnserver?>assets/simple/css/oneui.css">
  <link rel="stylesheet" href="<?php echo $cdnserver?>assets/css/common.css?ver=<?php echo asset_ver() ?>">
  
  <!-- 非关键JavaScript异步加载 -->
  <script src="//lib.baomitu.com/modernizr/2.8.3/modernizr.min.js" async></script>
  <!--[if lt IE 9]>
    <script src="//lib.baomitu.com/html5shiv/3.7.3/html5shiv.min.js"></script>
    <script src="//lib.baomitu.com/respond.js/1.4.2/respond.min.js"></script>
  <![endif]-->
  
  <!-- 关键JavaScript立即加载 - 使用最快的CDN -->
  <script src="//lib.baomitu.com/jquery/1.12.4/jquery.min.js"></script>
  <script src="//lib.baomitu.com/layer/2.3/layer.js"></script>
  <script src="assets/js/main.js?ver=<?php echo asset_ver() ?>"></script>
  
  <!-- 全局错误处理 -->
  <script>
  window.addEventListener('error', function(e) {
      console.error('全局JavaScript错误:', e.error);
      return false;
  });
  </script>
  
  <!-- 分类点击功能优化 -->
  <script>
  $(document).ready(function(){
      // 立即绑定分类点击事件，不等待其他资源加载
      $(document).on('click', '.goodTypeChange', function(e){
          e.preventDefault();
          e.stopPropagation();
          
          var id = $(this).data('id');
          console.log('分类点击事件触发，ID:', id);
          
          // 立即响应，不等待AJAX
          $("#cid").val(id);
          $("#goodType").hide('fast');
          $("#goodTypeContent").show('fast');
          
          // 异步加载商品数据
          setTimeout(function(){
              $("#cid").trigger('change');
          }, 100);
          
          return false;
      });
      
      // 返回按钮
      $(document).on('click', '.backType', function(e){
          e.preventDefault();
          e.stopPropagation();
          $("#goodType").show('fast');
          $("#goodTypeContent").hide('fast');
          return false;
      });
      
      console.log('关键JavaScript已加载完成');
  });
  </script>

<style>
:root{
  --xh-bg:#eef2f7; --xh-card:#ffffff; --xh-text:#1e293b; --xh-sub:#64748b;
  --xh-primary:#4f46e5; --xh-primary2:#7c3aed; --xh-line:#e8edf4;
  --xh-soft:#f1f5f9; --xh-danger:#e11d48; --xh-success:#059669;
  --xh-shadow:0 8px 28px rgba(30,41,59,.10);
  --xh-glass:rgba(255,255,255,.86);
}
html[data-theme="dark"],html[data-theme="dark"] body{
  --xh-bg:#0d1420; --xh-card:#16212f; --xh-text:#e5edf7; --xh-sub:#93a3b8;
  --xh-primary:#6366f1; --xh-primary2:#a855f7; --xh-line:#26374a;
  --xh-soft:#1b2838; --xh-danger:#fb7185; --xh-success:#34d399;
  --xh-shadow:0 8px 28px rgba(0,0,0,.4); --xh-glass:rgba(22,33,47,.9);
}
*{box-sizing:border-box;}
body{margin:0;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI","Microsoft YaHei",sans-serif;color:var(--xh-text);}
a{text-decoration:none!important;}

/* 背景图保留原样,但加一层柔化让其不喧宾夺主 */
.full-bg{position:fixed!important;inset:0;width:100%!important;height:100%!important;object-fit:cover;z-index:-2;opacity:.5;}
body::before{content:"";position:fixed;inset:0;z-index:-1;background:var(--xh-bg);opacity:.55;pointer-events:none;}

.xh-wrap{max-width:520px;margin:0 auto;padding:14px 12px 30px;position:relative;}
@media(min-width:768px){.xh-wrap{max-width:720px;}}

/* 顶部品牌卡 */
.xh-hero{background:var(--xh-glass);backdrop-filter:blur(12px);border:1px solid var(--xh-line);
  border-radius:20px;padding:22px 18px 18px;text-align:center;box-shadow:var(--xh-shadow);margin-bottom:14px;}
.xh-avatar{width:84px;height:84px;border-radius:50%;object-fit:cover;border:4px solid #fff;
  box-shadow:0 6px 20px rgba(79,70,229,.28);display:block;margin:0 auto 12px;}
html[data-theme="dark"] .xh-avatar{border-color:#26374a;}
.xh-brand{font-size:23px;font-weight:800;letter-spacing:1px;margin:0 0 4px;
  background:linear-gradient(90deg,var(--xh-primary),var(--xh-primary2));
  -webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent;}
.xh-slogan{font-size:13px;color:var(--xh-sub);margin:0 0 16px;letter-spacing:3px;}
.xh-quick{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-bottom:12px;}
.xh-quick a{background:var(--xh-soft);border:1px solid var(--xh-line);border-radius:12px;
  padding:11px 4px;font-size:13px;font-weight:600;color:var(--xh-text);transition:.15s;
  display:flex;flex-direction:column;align-items:center;gap:5px;}
.xh-quick a:active{transform:scale(.96);}
.xh-quick a i{font-size:19px;color:var(--xh-primary);}
.xh-kf{display:inline-flex;align-items:center;gap:8px;background:linear-gradient(90deg,#06b6d4,#3b82f6);
  color:#fff!important;padding:9px 18px;border-radius:999px;font-size:13px;font-weight:600;
  box-shadow:0 4px 14px rgba(6,182,212,.35);}
.xh-uptime{font-size:12px;color:var(--xh-sub);margin-top:12px;}

/* 公告条 */
.xh-notice{background:linear-gradient(90deg,#fef3c7,#fde68a);border:1px solid #fcd34d;
  border-radius:12px;padding:9px 12px;margin-bottom:14px;font-size:12.5px;color:#92400e;
  display:flex;align-items:center;gap:8px;}
html[data-theme="dark"] .xh-notice{background:#3a2e12;border-color:#5b4818;color:#fcd34d;}
.xh-notice i{color:#d97706;flex:none;}

/* 主卡 */
.xh-main{background:var(--xh-card);border:1px solid var(--xh-line);border-radius:18px;
  box-shadow:var(--xh-shadow);overflow:hidden;}
.xh-tabs{display:flex!important;width:100%;border-bottom:1px solid var(--xh-line);
  background:var(--xh-soft);padding:0;margin:0;list-style:none;}
.xh-tabs li{margin:0!important;float:none!important;flex:1;text-align:center;}
.xh-tabs li a{display:flex!important;float:none!important;width:100%;}
.xh-tabs a{display:flex;flex-direction:column;align-items:center;gap:3px;padding:12px 2px;
  font-size:13px;font-weight:600;color:var(--xh-sub);border-bottom:3px solid transparent;transition:.15s;}
.xh-tabs a i{font-size:18px;}
.xh-tabs li.active a{color:var(--xh-primary);border-bottom-color:var(--xh-primary);background:var(--xh-card);}
.xh-tabbody{padding:16px 14px;min-height:220px;}

/* 下单区/查单区里的bootstrap控件适配深色 */
html[data-theme="dark"] .form-control{background:var(--xh-soft)!important;color:var(--xh-text)!important;border-color:var(--xh-line)!important;}
html[data-theme="dark"] .btn-default{background:var(--xh-soft)!important;color:var(--xh-text)!important;border-color:var(--xh-line)!important;}
html[data-theme="dark"] .well,html[data-theme="dark"] .list-group-item{background:var(--xh-soft)!important;color:var(--xh-text)!important;border-color:var(--xh-line)!important;}
html[data-theme="dark"] .table,html[data-theme="dark"] .table>tbody>tr>td,html[data-theme="dark"] .table>thead>tr>th{color:var(--xh-text)!important;border-color:var(--xh-line)!important;}
html[data-theme="dark"] .table-striped>tbody>tr:nth-of-type(odd){background:var(--xh-soft)!important;}
html[data-theme="dark"] .panel{background:var(--xh-card)!important;border-color:var(--xh-line)!important;}
html[data-theme="dark"] .panel-heading{background:var(--xh-soft)!important;color:var(--xh-text)!important;}
html[data-theme="dark"] .modal-content{background:var(--xh-card)!important;color:var(--xh-text)!important;}
html[data-theme="dark"] .modal-header,html[data-theme="dark"] .modal-footer{border-color:var(--xh-line)!important;}

/* 今日订单 */
.xh-section{margin-top:14px;background:var(--xh-card);border:1px solid var(--xh-line);
  border-radius:18px;box-shadow:var(--xh-shadow);overflow:hidden;}
.xh-section-hd{padding:13px 16px;font-weight:700;font-size:14px;border-bottom:1px solid var(--xh-line);
  display:flex;align-items:center;gap:8px;}
.xh-section-hd i{color:var(--xh-primary);}
.xh-orders{padding:6px 0;max-height:230px;overflow:hidden;}
.xh-order-row{display:flex;gap:8px;align-items:center;padding:9px 16px;font-size:12.5px;
  border-bottom:1px dashed var(--xh-line);}
.xh-order-row:last-child{border-bottom:none;}
.xh-order-row .u{color:var(--xh-primary);font-weight:600;flex:none;}
.xh-order-row .t{color:var(--xh-sub);flex:none;}
.xh-order-row .g{color:var(--xh-text);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}

/* 统计 */
.xh-stats{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;padding:16px;text-align:center;}
.xh-stat{background:var(--xh-soft);border-radius:14px;padding:14px 6px;}
.xh-stat .n{font-size:19px;font-weight:800;}
.xh-stat .l{font-size:12px;color:var(--xh-sub);margin-top:4px;}
.xh-stat:nth-child(1) .n{color:#3b82f6;} .xh-stat:nth-child(2) .n{color:var(--xh-danger);} .xh-stat:nth-child(3) .n{color:#d97706;}

/* 页脚 */
.xh-footer{text-align:center;color:var(--xh-sub);font-size:12px;line-height:1.9;padding:20px 8px 0;}
.xh-footer a{color:var(--xh-primary)!important;}

/* 客服悬浮 */
#audio.cywl{position:fixed!important;right:14px;bottom:18px;width:54px;height:54px;z-index:1050;cursor:pointer;}
#audio.cywl img{width:54px;height:54px;border-radius:50%;box-shadow:0 6px 18px rgba(0,0,0,.25);}
.side-notice-tag{bottom:150px!important;right:0!important;left:auto!important;width:auto!important;opacity:.92;}

/* 修掉收藏弹窗的语法bug由PHP端处理,这里仅样式 */
.home-logo-fix{display:none;}
</style>

<?php echo $background_css?>
</head>
<body>

<?php if($background_image){?>
<img src="<?php echo $background_image;?>" alt="Full Background" class="full-bg full-bg-bottom animated pulse " ondragstart="return false;" oncontextmenu="return false;">
<?php }?>
<img src="https://api.suyanw.cn/api/comic" alt="Full Background" class="full-bg full-bg-bottom animated pulse " ondragstart="return false;" oncontextmenu="return false;">
<div class="xh-wrap">

<section class="xh-hero">
  <img class="xh-avatar" src="//q4.qlogo.cn/headimg_dl?dst_uin=<?php echo $conf['kfqq']?>&spec=100" alt="客服头像">
  <h1 class="xh-brand"><?php echo $conf['sitename']?></h1>
  <p class="xh-slogan">低价货源 · 信誉保证</p>
  <div class="xh-quick">
    <a href="./user/regsite.php" target="_blank" class="fenzhan-jump"><i class="fa fa-server"></i><span>自助分站</span></a>
    <a href="#anounce" data-toggle="modal"><i class="fa fa-bullhorn"></i><span>平台公告</span></a>
    <a href="./user/login.php"><i class="fa fa-user-circle"></i><span>注册/登录</span></a>
  </div>
  <a class="xh-kf" href="http://wpa.qq.com/msgrd?v=3&uin=<?php echo $conf['kfqq'] ?>&site=qq&menu=yes" target="_blank"><i class="fa fa-qq"></i> 售后客服 · 9:00-23:00</a>
  <div class="xh-uptime"><i class="fa fa-heartbeat" style="color:var(--xh-success)"></i> 本站已稳定运行 <span id="run_time" data-upstart="<?php echo $upstart_ts; ?>" style="color:var(--xh-primary);font-weight:700;">计算中…</span></div>
</section>
<div class="xh-notice"><i class="fa fa-bell"></i><span>平台所有商品全天24小时自动发货 · 诚信经营 · 卡密质保可退换</span></div>

<div class="modal fade" align="left" id="myModal" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">&times;</span><span class="sr-only">Close</span></button>
        <h4 class="modal-title" id="myModalLabel"><?php echo $conf['sitename']?></h4>
       </div>
        <div class="modal-body">
         	<?php echo $conf['modal']?>
  	    </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-default" data-dismiss="modal">知道啦</button>
      </div>
    </div>
  </div>
</div>
<!--弹出公告-->
<!--公告-->
<div class="modal fade" align="left" id="anounce" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true" style="display: none;">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">×</span><span class="sr-only">Close</span></button>
        <h4 class="modal-title" id="myModalLabel">公告</h4>
      </div>
	  <div class="modal-body">
	  <?php echo $conf['anounce']?>
	  </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-default" data-dismiss="modal">关闭</button>
      </div>
    </div>
  </div>
 </div>
<!--公告-->
<!--查单说明开始-->
<div class="modal fade" align="left" id="cxsm" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">&times;</span><span class="sr-only">Close</span></button>
        <h4 class="modal-title" id="myModalLabel">查询内容是什么？该输入什么？</h4>
      </div>
      	<li class="list-group-item">例如您购买的是预留的手机号或者QQ号，输入下单的手机号或者QQ号即可查询订单</li>
        <li class="list-group-item"><font color="red">如果您不知道下单账号是什么，可以不填写，直接点击查询，则会根据浏览器缓存查询</font></li>


      <div class="modal-footer">
        <button type="button" class="btn btn-default" data-dismiss="modal">关闭</button>
      </div>
    </div>
  </div>
</div>

<section class="xh-main">
<ul class="nav nav-tabs xh-tabs">
  <li class="active"><a href="#shop" data-toggle="tab"><i class="fa fa-shopping-cart"></i><span>下单</span></a></li>
  <li><a href="#search" data-toggle="tab"><i class="fa fa-search"></i><span>查单</span></a></li>
  <li><a href="#Substation" data-toggle="tab"><i class="fa fa-sitemap"></i><span>分站</span></a></li>
  <li><a href="#more" data-toggle="tab"><i class="fa fa-ellipsis-h"></i><span>更多</span></a></li>
</ul>
<div class="tab-content xh-tabbody">

    <div class="tab-pane active" id="shop">	
<?php include ROOT.'user/shop.inc.php'; ?>
	</div>
						<div class="tab-pane fade fade-up" id="search">
							<ul class="list-group animated bounceIn">
      <li class="list-group-item">
        <div class="media">
									<span class="pull-left thumb-sm"><img src="//q4.qlogo.cn/headimg_dl?dst_uin=<?php echo $conf['kfqq']?>&spec=100" class="img-circle img-thumbnail img-avatar"></span>
											<div class="pull-left push-10-t">
									<div class="font-w600 push-5">🚀运营站长 QQ:<?php echo $conf['kfqq']?></div>
									 <div class="text-muted">
              <script>var online = new Array();</script>
									<div class="text-muted"><h8><b>️售后问题请联系网站客服解决！️</b></h8></div>
							</div>
          </div>
        </div>
      </li>
    </ul>
							<div class="col-xs-12 well well-sm animation-pullUp">
			<font color="#0000FF">付款未收到卡密,请自己查单补单<br>
-------------最简单的查单方式--------------</font><br>
<font color="#DC143C">什么浏览器购买的，直接用什么浏览器打开，什么也别填写，直接点立即查询。在手机QQ打开的购买的，用手机QQ打开网址点立即查询~！</font><br>		</div>
							<div class="form-group">
								<div class="input-group">
									<div class="input-group-btn">
										<select class="form-control" id="searchtype" style="padding: 6px 4px;width:90px"><option value="0">下单账号</option><option value="1">17位单号</option></select>
									</div>
									<input type="text" name="qq" id="qq3" value="" class="form-control" placeholder="请输入要查询的内容（留空则显示最新订单）" required="">
									<span class="input-group-btn"><a href="#cxsm" data-toggle="modal" class="btn btn-warning">说明</a></span>
								</div>
							</div>
									<input type="submit" id="submit_query" class="btn btn-default btn-block btn-rounded" style="background-image: url(/assets/localimg/btn-bg.svg);font-weight:bold" value="立即查询">

								<font color="red">
										<i class="">
										</i>
									</font>
									<font color="red">
				查单号:请输入您购买时候填写的手机号，如果填写的时候忘记手机号请点击立即查询即可！
				
									</font>						
							<br>
							<div id="result2" class="form-group" style="display:none;">
								<center>
									<small>
										<font color="#ff0000">
											手机用户可以左右滑动
										</font>
									</small>
								</center>
								<div class="table-responsive">
									<table class="table table-vcenter table-condensed table-striped">
										<thead>
											<tr>
												<th class="hidden-xs">
													下单账号
												</th>
												<th>
													商品名称
												</th>
												<th>
													数量
												</th>
												<th class="hidden-xs">
													购买时间
												</th>
												<th>
													状态
												</th>
												<th>
													操作
												</th>
											</tr>
										</thead>
										<tbody id="list">
										</tbody>
									</table>
								</div>
							</div>
						</div>
    <div class="tab-pane" id="Substation">
	<table class="table table-borderless animated bounceIn" style="text-align: center;">
    <tbody>
      <tr class="active">
        <td>
          <h4>
            <span style="font-weight:bold">
              <font color="#FF8000">搭</font>
              <font color="#EC6D13">建</font>
              <font color="#D95A26">属</font>
              <font color="#C64739"></font>
              <font color="#A0215F">自</font>
              <font color="#8D0E72">己</font>
              <font color="#5400AB">的</font>
              <font color="#4100BE">货</font>
              <font color="#2E00D1">源</font>
              <font color="#1B00E4">站</font></span>
          </h4>
        </td>
      </tr>
      <tr class="active">
        <td>学生/上班族/创业/休闲挣￥必备工具</td></tr>
      <tr class="active">
        <td>
          <strong>
            网站轻轻松松推广日挣上千￥不是梦</strong></td>
      </tr>
            <tr class="active">
        <td><span class="glyphicon glyphicon-magnet"></span>&nbsp;快加入我们成为大家庭中的一员吧<hr> <a href="#userjs" data-toggle="modal" class="btn btn-effect-ripple  btn-info btn-sm" style="float:left;overflow: hidden; position: relative;">
            <span class="glyphicon glyphicon-eye-open"></span>&nbsp;网站详情介绍</a>
          <a href="./user/regsite.php" target="_blank" class="btn btn-effect-ripple  btn-success btn-sm" style="float:right;overflow: hidden; position: relative;">
            <span class="glyphicon glyphicon-share-alt"></span>&nbsp;开通网站</a></td></tr>
      <tr>
    </tbody>
  </table>
	</div>
						<div class="tab-pane fade fade-right" id="more">
							<div class="col-xs-6 col-sm-4 col-lg-4">
								<a class="block block-link-hover2 text-center" href="./user/" target="_blank">
									<div class="block-content block-content-full bg-city">
										<i class="fa fa-certificate fa-3x text-white">
										</i>
										<div class="font-w600 text-white-op push-15-t">
											后宫禁地
										</div>
									</div>
								</a>
							</div>
							<div class="col-xs-6 col-sm-4 col-lg-4 hide">
								<a class="block block-link-hover2 text-center btn btn-block animated zoomInLeft btn-rounded"
								data-toggle="modal" href="#lqq">
									<div class="block-content block-content-full bg-primary">
										<i class="fa fa-circle-o fa-3x text-white">
										</i>
										<div class="font-w600 text-white-op push-15-t">
											免.费.卡.密
										</div>
									</div>
								</a>
							</div>
	</div>
	</div>
</div></section>

<section class="xh-section">
  <div class="xh-section-hd"><i class="fa fa-line-chart"></i>今日订单动态</div>
  <div class="xh-orders">
    <marquee behavior="scroll" direction="up" scrollamount="2" onmouseover="this.stop()" onmouseout="this.start()" style="height:230px;">
                    <?php
                    $c = 80;
                    // 获取商品列表
                    $rs = $DB->query("SELECT name FROM pre_tools WHERE active=1");
                    $goods_list = array();
                    while($res = $rs->fetch()){
                        $goods_list[] = $res['name'];
                    }
                    $goods_count = count($goods_list);
                    
                    for ($a = 0; $a < $c; $a++) {
                        // 随机获取一个商品名称（空列表兜底）
                        $name = $goods_count > 0 ? $goods_list[rand(0, $goods_count-1)] : '热门商品';
                        
                        $date = date('Y-m-d'); #今日
                        $time = date("Y-m-d", strtotime("-1 day"));
                        if ($a > 50) {
                            $date = $time;
                        } else {
                            if (date('H') == 0 || date('H') == 1 || date('H') == 2) {
                                if ($a > 9) {
                                    $date = $time;
                                }
                            }
                        }
                        echo '<div class="xh-order-row">
                            <span class="u">本站用户' . rand(10, 999) . '**' . rand(100, 999) . '**</span>
                            <span class="t">于' . $date . '下单</span>
                            <span class="g">' . htmlspecialchars($name) . '</span>
                        </div>';
                    }
                    ?>
    </marquee>
  </div></section>
<?php if($conf['articlenum']>0){
$limit = intval($conf['articlenum']);
$rs=$DB->query("SELECT id,title FROM ".DBQZ."article WHERE active=1 ORDER BY top DESC,id DESC LIMIT {$limit}");
$msgrow=array();
while($res = $rs->fetch()){
	$msgrow[]=$res;
}
$class_arr = ['danger','warning','primary','success','info'];
$i=0;
?>

	<!--文章列表-->
				<div class="block block-themed" style="border-radius: 20px;box-shadow:0 5px 10px 0 rgba(0, 0, 0, 0.09);">
					<div class="block-header bg-amethyst" style="border-top-left-radius: 20px; border-top-right-radius: 20px;background-color: #b3cde3;border-color: #b3cde3; padding: 10px 10px;">
						<h3 class="block-title"><i class="fa fa-newspaper-o"></i> 文章列表</h3>
					</div>
					<?php foreach($msgrow as $row){
					echo '<a target="_blank" class="list-group-item" href="'.article_url($row['id']).'"><span class="btn btn-'.$class_arr[($i++)%5].' btn-xs">'.$i.'</span>&nbsp;'.$row['title'].'</a>';
					}?>
					<a href="<?php echo article_url()?>" title="查看全部文章" class="btn-default btn btn-block" style="border-bottom-left-radius: 20px; border-bottom-right-radius: 20px;font-weight: 100;/* border-radius: 20px; */-webkit-transition: all 0.15s ease-out;transition: all 0.15s ease-out;" target="_blank">查看全部文章</a>
				</div>
				<!--文章列表-->
<?php }?>

<section class="xh-section">
  <div class="xh-section-hd"><i class="fa fa-bar-chart"></i>近30天数据统计</div>
  <div class="xh-stats">
    <div class="xh-stat"><div class="n">896<span id="count_yxts"></span></div><div class="l">百度收录</div></div>
    <div class="xh-stat"><div class="n">999+<span id="cou1nt_yxts"></span></div><div class="l">销售金额</div></div>
    <div class="xh-stat"><div class="n">999+<span id="co1unt_yxts"></span></div><div class="l">用户好评</div></div>
  </div>
</section>


<div class="xh-footer">
  <a href="javascript:void(0);" onclick="AddFavorite('小杰云商城',location.href)"><i class="fa fa-heart text-danger"></i> 收藏本站</a>
  <div><?php echo $conf['footer']?></div>
  <div>&copy; <?php echo date('Y');?> <?php echo $conf['sitename']?></div>
</div>

</div>
<div class="modal fade" align="left" id="userjs" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
		<div class="modal-header">
			<h4 class="modal-title" id="myModalLabel">版本介绍</h4>
		</div>
		<div class="block">
            <div class="table-responsive">
                <table class="table table-borderless table-vcenter">
                    <thead>
                        <tr>
                            <th style="width: 100px;">功能</th>
                            <th class="text-center" style="width: 20px;">普及版/股东版</th>
                        </tr>
                    </thead>
					<tbody>
						<tr class="active">
                            <td>专属发卡平台</td>
                            <td class="text-center">
								<span class="btn btn-effect-ripple btn-xs btn-success"><i class="fa fa-check"></i></span>
								<span class="btn btn-effect-ripple btn-xs btn-success"><i class="fa fa-check"></i></span>
							</td>
                        </tr>
                        <tr class="">
                            <td>三种在线支付接口</td>
                            <td class="text-center">
								<span class="btn btn-effect-ripple btn-xs btn-success"><i class="fa fa-check"></i></span>
								<span class="btn btn-effect-ripple btn-xs btn-success"><i class="fa fa-check"></i></span>
							</td>
                        </tr>
						<tr class="success">
                            <td>专属网站域名</td>
                            <td class="text-center">
								<span class="btn btn-effect-ripple btn-xs btn-success"><i class="fa fa-check"></i></span>
								<span class="btn btn-effect-ripple btn-xs btn-success"><i class="fa fa-check"></i></span>
							</td>
                        </tr>
						<tr class="">
                            <td>賺取用户提成</td>
                            <td class="text-center">
								<span class="btn btn-effect-ripple btn-xs btn-success"><i class="fa fa-check"></i></span>
								<span class="btn btn-effect-ripple btn-xs btn-success"><i class="fa fa-check"></i></span>
							</td>
                        </tr>
						<tr class="info">
                            <td>賺取下级分战提成</td>
                            <td class="text-center">
								<span class="btn btn-effect-ripple btn-xs btn-danger"><i class="fa fa-close"></i></span>
								<span class="btn btn-effect-ripple btn-xs btn-success"><i class="fa fa-check"></i></span>
							</td>
                        </tr>
						<tr class="">
                            <td>设置商品价格</td>
                            <td class="text-center">
								<span class="btn btn-effect-ripple btn-xs btn-success"><i class="fa fa-check"></i></span>
								<span class="btn btn-effect-ripple btn-xs btn-success"><i class="fa fa-check"></i></span>
							</td>
                        </tr>
						<tr class="warning">
                            <td>设置下级分战商品价格</td>
                            <td class="text-center">
								<span class="btn btn-effect-ripple btn-xs btn-danger"><i class="fa fa-close"></i></span>
								<span class="btn btn-effect-ripple btn-xs btn-success"><i class="fa fa-check"></i></span>
							</td>
                        </tr>
						<tr class="">
                            <td>搭建下级分战</td>
                            <td class="text-center">
								<span class="btn btn-effect-ripple btn-xs btn-danger"><i class="fa fa-close"></i></span>
								<span class="btn btn-effect-ripple btn-xs btn-success"><i class="fa fa-check"></i></span>
							</td>
                        </tr>
						<tr class="danger">
                            <td>赠送专属精致APP</td>
                            <td class="text-center">
								<span class="btn btn-effect-ripple btn-xs btn-danger"><i class="fa fa-close"></i></span>
								<span class="btn btn-effect-ripple btn-xs btn-success"><i class="fa fa-check"></i></span>
							</td>
                        </tr>
                    </tbody>
                </table>
            </div>
				<center style="color: #b2b2b2;"><small><em>* 自己的能力决定着你的收入！</em></small></center>
        </div>
		<div class="modal-footer">
			<button type="button" class="btn btn-default" data-dismiss="modal">关闭</button>
		</div>
    </div>
  </div>
</div>
<div class="modal fade" align="left" id="customerservice" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
		<div class="modal-header">
			<button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">&times;</span><span class="sr-only">Close</span></button>
			<h4 class="modal-title" id="myModalLabel">客服与帮助</h4>
		</div>
		<div class="modal-body" id="accordion">
			<div class="panel panel-default" style="margin-bottom: 6px;">
				<div class="panel-heading">
					<h4 class="panel-title">
						<a data-toggle="collapse" data-parent="#accordion" href="#collapseOne">为什么订单显示已完成了却一直没到账？</a>
					</h4>
				</div>
				<div id="collapseOne" class="panel-collapse in" style="height: auto;">
					<div class="panel-body">
					订单显示（已完成）就证明已经提交到服务器内！并不是订单已刷完。<br>
					可以立即提交工单，客服会优先给您处理！<br>
					订单长时间显示（待处理）请联系客服！
					</div>
				</div>
			</div>
			<div class="panel panel-default" style="margin-bottom: 6px;">
				<div class="panel-heading">
					<h4 class="panel-title">
						<a data-toggle="collapse" data-parent="#accordion" href="#collapseTwo" class="collapsed">QQ会员/钻类等什么时候到账？</a>
					</h4>
				</div>
				<div id="collapseTwo" class="panel-collapse collapse" style="height: 0px;">
					<div class="panel-body">
					下单后的48小时内到账（会员或钻全部都是一样48小时内到账）！<br>
					如果超过48小时，请联系客服退款或补单，提供QQ号码！或提交工单
					</div>
				</div>
			</div>
			<div class="panel panel-default" style="margin-bottom: 6px;">
				<div class="panel-heading">
					<h4 class="panel-title">
						<a data-toggle="collapse" data-parent="#accordion" href="#collapseThree" class="collapsed">卡密/CDK没有发送我的邮箱？</a>
					</h4>
				</div>
				<div id="collapseThree" class="panel-collapse collapse" style="height: 0px;">
					<div class="panel-body">没有收到请检查自己邮箱的垃圾箱！也可以去查单区：输入自己下单时填写的邮箱进行查单。<br>
					查询到订单后点击（详细）就可以看到自己购买的卡密/cdk！
					</div>
				</div>
			</div>
			<div class="panel panel-default" style="margin-bottom: 6px;">
				<div class="panel-heading">
					<h4 class="panel-title">
						<a data-toggle="collapse" data-parent="#accordion" href="#collapseFourth" class="collapsed">已付款了没有查询到我订单？</a>
					</h4>
				</div>
				<div id="collapseFourth" class="panel-collapse collapse" style="height: 0px;">
					<div class="panel-body" style="margin-bottom: 6px;">联系客服处理，请提供（付款详细记录截图）（下单商品名称）（下单账号）<br>直接把三个信息发给客服，然后等待客服回复处理（请不要发抖动窗口或者QQ电话）！
					</div>
				</div>
			</div>
			<ul class="list-group" style="margin-bottom: 0px;">
			<li class="list-group-item">   
			   <div class="media">
					<span class="pull-left thumb-sm"><img src="//q4.qlogo.cn/headimg_dl?dst_uin=<?php echo $conf['kfqq'] ?>&spec=100" alt="..." class="img-circle img-thumbnail img-avatar"></span>
			   <div class="pull-right push-15-t">
					<a href="http://wpa.qq.com/msgrd?v=3&uin=<?php echo $conf['kfqq'] ?>&site=qq&menu=yes" target="_blank"  class="btn btn-sm btn-info">联系</a>
			   </div>
			   <div class="pull-left push-10-t">
					<div class="font-w600 push-5">售.后.客.服</div>
					<div class="text-muted"><b>QQ：<?php echo $conf['kfqq'] ?></b>
					</div>
			   </div>
			   </div>
			</li>
			<li class="list-group-item">
			想要快速回答你的问题就请把问题描述讲清楚!<br>
			下单账号+业务名称+问题，直奔主题，按顺序回复!<br>
			有问题直接留言，请勿抖动语音否则直接无视。<br>			
			</li>
			</ul>
		</div>
    </div>
  </div>
</div>
  <!-- 非关键JavaScript异步加载 - 使用更快的CDN -->
  <script src="//lib.baomitu.com/jquery-cookie/1.4.1/jquery.cookie.min.js"></script>
  <script src="//lib.baomitu.com/jquery.lazyload/1.9.1/jquery.lazyload.min.js"></script>
  <script src="//lib.baomitu.com/twitter-bootstrap/3.3.7/js/bootstrap.min.js"></script>
  <script src="<?php echo $cdnserver?>assets/appui/js/app.js"></script>

  <!-- 延迟加载非关键功能 -->
  <script>
  // 页面完全加载后执行非关键功能
  window.addEventListener('load', function() {
      // 延迟加载懒加载功能
      setTimeout(function() {
          try {
              if(typeof $.fn.lazyload !== 'undefined') {
                  $("img.lazy").lazyload({
                      effect: "fadeIn",
                      threshold: 200
                  });
              }
          } catch(e) {
              console.warn('lazyload初始化失败:', e);
          }
      }, 500);
      
      // 延迟加载其他功能
      setTimeout(function() {
          console.log('页面完全加载完成');
      }, 1000);
  });
  </script>
	  	<script type="text/javascript">
  		var isModal = <?php echo empty($conf['modal']) ? 'false' : 'true'; ?> ;
  		var homepage = true;
  		var hashsalt = <?php echo $addsalt_js ?> ;
  		
  		// 错误处理和调试
  		window.addEventListener('error', function(e) {
  		    console.error('JavaScript错误:', e.error);
  		});
  		
  		$(function() {
  		    // 检查jQuery插件是否加载
  		    try {
  		        if(typeof $.fn.lazyload !== 'undefined') {
  		            $("img.lazy").lazyload({
  		                effect: "fadeIn"
  		            });
  		        } else {
  		            console.warn('lazyload插件未加载');
  		        }
  		        
  		        // 检查Bootstrap tooltip是否可用
  		        if(typeof $.fn.tooltip !== 'undefined') {
  		            $('[data-toggle="tooltip"]').tooltip();
  		        }
  		    } catch(e) {
  		        console.warn('插件初始化失败:', e);
  		    }
  		});
		// 站点稳定运行时间：基于上线基准时间戳实时计算，刷新页面不归零
		function TimeGo() {
		    var el = document.getElementById("run_time");
		    if (!el) return;
		    var upstart = parseInt(el.getAttribute("data-upstart"), 10) || 0;
		    if (!upstart) return;
		    var diff = Math.max(0, Math.floor(Date.now() / 1000) - upstart);
		    var d = Math.floor(diff / 86400);
		    var h = Math.floor((diff % 86400) / 3600);
		    var m = Math.floor((diff % 3600) / 60);
		    var s = diff % 60;
		    el.innerHTML = (d > 0 ? d + "天" : "") + h + "小时" + m + "分" + s + "秒";
		    setTimeout("TimeGo()", 1000);
		}
		$(document).ready(function() {
		    TimeGo();
		});
  </script>
<?php /* 暂时注释掉classblock，文件不存在 */ ?>
<?php include_once SYSTEM_ROOT.'sakura.php'; loadSakuraEffect(); /* loadChatWidget(); */ ?>
<?php if(function_exists('loadChatWidget')) loadChatWidget(); ?>

</body>
</html>