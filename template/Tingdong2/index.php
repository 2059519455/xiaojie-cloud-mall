<?php
// 彩虹原创模板
if(!defined('IN_CRONLITE'))exit();
?>
<!DOCTYPE html>
<html lang="zh-cn">
<head>
  <meta charset="utf-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no"/>
  <title><?php echo $hometitle?></title>
  <meta name="keywords" content="<?php echo $conf['keywords']?>">
  <meta name="description" content="<?php echo $conf['description']?>">
  <link href="<?php echo $cdnpublic?>twitter-bootstrap/3.3.7/css/bootstrap.min.css" rel="stylesheet"/>
  <link href="<?php echo $cdnpublic?>font-awesome/4.7.0/css/font-awesome.min.css" rel="stylesheet"/>
  <link rel="stylesheet" href="<?php echo $cdnserver?>assets/simple/css/plugins.css">
  <link rel="stylesheet" href="<?php echo $cdnserver?>assets/simple/css/main.css">
  <link rel="stylesheet" href="<?php echo $cdnserver?>assets/tingdong/css/anim.css">
  <link rel="stylesheet" href="<?php echo $cdnserver?>assets/simple/css/oneui.css">
  <link rel="stylesheet" href="<?php echo $cdnserver?>assets/css/common.css?ver=<?php echo asset_ver() ?>">
  <script src="<?php echo $cdnpublic?>modernizr/2.8.3/modernizr.min.js"></script>
  <!--[if lt IE 9]>
    <script src="<?php echo $cdnpublic?>html5shiv/3.7.3/html5shiv.min.js"></script>
    <script src="<?php echo $cdnpublic?>respond.js/1.4.2/respond.min.js"></script>
  <![endif]-->
<?php echo $background_css?>

<style>:root{--primary-color:#3482FF;--primary-light:#EAF2FF;--text-primary:#1A1A1A;--text-secondary:#666666;--background-color:#FFFFFF;--card-background:#FFFFFF;--border-color:#F0F0F0;--shadow-color:rgba(52,130,255,0.05);}body{font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,"Helvetica Neue",Arial,sans-serif;background-color:#F8F9FA;color:var(--text-primary);}.widget,.block.full2,.block.block-themed,.block:not(.block-content){background:var(--card-background);border-radius:12px;box-shadow:0 1px 3px var(--shadow-color);border:1px solid var(--border-color);margin:0 2px 10px 2px;overflow:hidden;}.widget .widget-content.themed-background-flat{background-image:url(./assets/tingdong/img/top_bg.png) !important;background-size:100% 100% !important;display:block !important;padding:15px 0 !important;}.widget .widget-content,.block.full2 .tab-content,.block.block-themed .block-content,.block .block-content{box-shadow:none !important;background:transparent !important;border:none !important;}.btn{border-radius:8px;font-weight:500;border:none;transition:all 0.2s ease;padding:6px 12px;}.btn-default,.btn-effect-ripple.btn-default{background-color:var(--primary-light) !important;color:var(--primary-color) !important;border:1px solid rgba(52,130,255,0.2) !important;}.btn-default:hover,.btn-effect-ripple.btn-default:hover{background-color:rgba(52,130,255,0.1) !important;border-color:var(--primary-color) !important;transform:translateY(-1px);}.btn-primary{background-color:var(--primary-color) !important;color:white !important;}.btn-info{background-color:var(--primary-color) !important;color:white !important;}.btn-danger{background-color:#FF4D4F !important;color:white !important;}.nav-tabs{border-bottom:1px solid var(--border-color);padding:0 10px;}.nav-tabs > li > a{color:var(--text-secondary);border:none !important;border-radius:8px 8px 0 0;margin:0 2px;padding:10px 6px;font-weight:500;font-size:15px;}.nav-tabs > li > a span img{vertical-align:middle;position:relative;top:-1px;}.nav-tabs > li.active > a{color:var(--primary-color) !important;background-color:var(--primary-light) !important;border-bottom:2px solid var(--primary-color) !important;}.nav-tabs > li > a:hover{background-color:rgba(52,130,255,0.05);}#more .widget{background:var(--card-background);border-radius:10px;box-shadow:0 1px 2px var(--shadow-color);border:1px solid var(--border-color);transition:all 0.3s ease;overflow:hidden;margin-bottom:10px;}#more .widget:hover{transform:translateY(-1px);box-shadow:0 2px 6px rgba(52,130,255,0.08);border-color:var(--primary-color);}#more .widget-content{padding:12px;}#more .widget-icon{font-size:18px;color:var(--primary-color);}#more .widget-heading{color:var(--text-primary);font-size:15px;margin-bottom:3px;}#more .widget-content span{color:var(--text-secondary);font-size:12px;}.block.block-themed .block-content{padding:8px 0px 8px 0px;}.article-item{display:flex;align-items:center;background:var(--card-background);border:1px solid var(--border-color);border-radius:8px;margin-bottom:8px;padding:12px 15px;color:var(--text-primary);text-decoration:none;transition:all 0.2s ease;min-height:44px;}.article-item:hover{border-color:var(--primary-color);background-color:var(--primary-light);transform:translateX(1px);text-decoration:none;color:var(--text-primary);}.article-index{width:26px;height:26px;display:flex;align-items:center;justify-content:center;border-radius:6px;margin-right:12px;font-size:12px;font-weight:bold;background-color:var(--primary-light);color:var(--primary-color);flex-shrink:0;}.article-item:nth-child(1) .article-index{background-color:#FF6B6B;color:white;}.article-item:nth-child(2) .article-index{background-color:#4ECDC4;color:white;}.article-item:nth-child(3) .article-index{background-color:#FFD166;color:#333;}.article-item:nth-child(4) .article-index{background-color:#06D6A0;color:white;}.article-item:nth-child(5) .article-index{background-color:#118AB2;color:white;}.article-item:nth-child(6) .article-index{background-color:#EF476F;color:white;}.article-item:nth-child(7) .article-index{background-color:#073B4C;color:white;}.article-item:nth-child(8) .article-index{background-color:#7209B7;color:white;}.view-all-link{color:var(--primary-color);text-decoration:none;font-weight:500;font-size:13px;display:inline-block;padding:4px 8px;border-radius:4px;transition:all 0.2s ease;margin-top:6px;float:right;}.view-all-link:hover{color:var(--primary-color);text-decoration:none;background-color:var(--primary-light);}.block.block-themed .block-content::after{content:"";display:table;clear:both;}.table{color:var(--text-primary);}.table thead th{border-bottom:2px solid var(--border-color);color:var(--text-secondary);font-weight:600;}.table-striped > tbody > tr:nth-of-type(odd){background-color:rgba(52,130,255,0.02);}.form-control{border-radius:8px;border:1px solid var(--border-color);padding:6px 10px;transition:all 0.2s ease;}.form-control:focus{border-color:var(--primary-color);box-shadow:0 0 0 2px rgba(52,130,255,0.1);}.modal{padding-left:0 !important;padding-right:0 !important;text-align:center;}.modal:before{content:'';display:inline-block;height:100%;vertical-align:middle;}.modal-dialog{display:inline-block;text-align:left;vertical-align:middle;margin:10px auto !important;width:90% !important;max-width:500px;}@media (max-width:768px){.modal{padding-left:0 !important;padding-right:0 !important;padding-top:20px;}.modal-dialog{margin:10px auto !important;width:95% !important;max-width:95% !important;float:none !important;}.modal.fade .modal-dialog{-webkit-transform:translate(0,0) !important;-ms-transform:translate(0,0) !important;transform:translate(0,0) !important;}}.modal-content{border-radius:12px !important;border:none;box-shadow:0 4px 12px rgba(0,0,0,0.1);overflow:hidden;}.modal-header{background-color:var(--primary-light);border-bottom:1px solid var(--border-color);padding:15px;border-radius:12px 12px 0 0;}.modal-header-tabs{background-color:var(--primary-light);border-bottom:1px solid var(--border-color);padding:15px;border-radius:12px 12px 0 0;}.modal-title{color:var(--text-primary);font-weight:600;}.modal-body{padding:15px;border-radius:0 !important;}.modal-footer{padding:15px;border-top:1px solid var(--border-color);border-radius:0 0 12px 12px !important;background-color:#f8f9fa;}.row.text-center h5{color:var(--text-secondary);font-size:13px;margin-bottom:3px;}.row.text-center .themed-color-flat{color:var(--primary-color) !important;font-size:15px !important;font-weight:600;}.row.text-center .widget-heading small{font-size:11px;}.block-content.border-t{border-top:1px solid var(--border-color);padding-top:12px;color:var(--text-secondary);font-size:12px;}.block-content.border-t a{color:var(--primary-color);text-decoration:none;}.block-content.border-t a:hover{text-decoration:underline;}@media (max-width:768px){.widget,.block.full2,.block.block-themed{margin-left:2px;margin-right:2px;margin-bottom:8px;}.nav-tabs > li{width:25% !important;}.nav-tabs > li > a{padding:8px 4px;font-size:13px;}.col-xs-12.col-sm-10.col-md-8.col-lg-5.center-block{padding-left:2px;padding-right:2px;}.article-item{padding:10px 12px;min-height:40px;}.article-index{width:24px;height:24px;font-size:11px;margin-right:10px;}}@keyframes fadeInUp{from{opacity:0;transform:translateY(10px);}to{opacity:1;transform:translateY(0);}}.widget,.block{animation:fadeInUp 0.3s ease-out;}.block:last-child{margin-bottom:15px;}.mt-3{margin-top:12px;}.text-right{text-align:right;}.pb-2{padding-bottom:8px;}.themed-background-muted > a img{vertical-align:middle;position:relative;top:-1px;}</style>
<!--Shop.inc的样式覆盖-->
<style>.input-group-addon{font-weight:bold;}#shop .input-group,#shop .form-control,#shop .btn-info,#shop .form-group{height:36px;}.rubberBand{border-radius:8px;}</style>
</head>
<body> <?php if($background_image){?> <img src="<?php echo $background_image;?>" alt="Full Background" class="full-bg full-bg-bottom animated pulse " ondragstart="return false;" oncontextmenu="return false;"> <?php }?> <br />
	<div class="col-xs-12 col-sm-10 col-md-8 col-lg-5 center-block" style="float: none;">
		<!--弹出公告-->
		<div class="modal fade" align="left" id="myModal" tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true">
			<div class="modal-dialog">
				<div class="modal-content">
					<div class="modal-header-tabs">
						<button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">&times;</span><span class="sr-only">Close</span></button>
						<h4 class="modal-title" id="myModalLabel"><?php echo $conf['sitename']?></h4>
					</div>
					<div class="modal-body"> <?php echo $conf['modal']?> </div>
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
					<div class="modal-body"> <?php echo $conf['anounce']?> </div>
					<div class="modal-footer">
						<button type="button" class="btn btn-default" data-dismiss="modal">关闭</button>
					</div>
				</div>
			</div>
		</div>
		<!--公告-->
		<div class="widget">
			<!--logo-->
			<div class="widget-content themed-background-flat text-center" style="background-image: url(./assets/tingdong/img/top_bg.png);background-size: 100% 100%;">
				<a href="javascript:void(0)">
					<img src="//q4.qlogo.cn/headimg_dl?dst_uin=<?php echo $conf['kfqq'];?>&spec=640" alt="Avatar" width="80" alt="avatar" style="height: auto filter: alpha(Opacity=80);-moz-opacity: 0.80;opacity: 0.80;" class="img-circle img-thumbnail img-thumbnail-avatar-1x animated zoomInDown">
				</a>
			</div>
			<!--logo-->
			<!--logo下面按钮-->
			<div class="widget-content themed-background-muted text-center ">
				<div class="btn-group themed-background-muted ">
					<a href="#anounce" data-toggle="modal" class="btn btn-effect-ripple btn-default collapsed "><b>
							<font color="#ff0000"><img src="./assets/tingdong/icon/6.png" width="20px" height="auto"> <span style="font-weight:bold">平台公告</span></font>
						</b></a> <?php if($islogin2==1){?> <a href="./user/" class="btn btn-effect-ripple btn-default"><img src="./assets/tingdong/icon/7.png" width="20px" height="auto"> <span style="font-weight:bold">管理后台</span></a> <?php }else{?> <a href="./user/login.php"
						class="btn btn-effect-ripple btn-default"><img src="./assets/tingdong/icon/8.png" width="20px" height="auto"> <span style="font-weight:bold">登录</span></a>
					<a href="./user/reg.php" class="btn btn-effect-ripple btn-default"><img src="./assets/tingdong/icon/9.png" width="20px" height="auto"> <span style="font-weight:bold">注册</span></a> <?php }?>
				</div>
				<div id="mustsee" class="panel-collapse collapse" aria-expanded="false" style="height: 0px;">
					<div id="mustsee" class="panel-collapse collapse in" aria-expanded="true" style="">
					</div>
				</div>
			</div>
		</div>
		<div class="block full2">
			<!--TAB标签-->
			<div class="block-title">
				<ul class="nav nav-tabs" data-toggle="tabs">
					<li style="width: 25%;" align="center" class="active"><a href="#shop" data-toggle="tab"><span style="font-weight:bold"><img src="./assets/tingdong/icon/1.png" width="22px" height="auto"> 下单</span></a></li>
					<li style="width: 25%;" align="center"><a href="#search" data-toggle="tab" id="tab-query"><span style="font-weight:bold"><img src="./assets/tingdong/icon/2.png" width="20px" height="auto"> 查询</span></a></li> <?php if($conf['fenzhan_buy']==1){?><li style="width: 25%;"
						align="center"><a href="#Substation" data-toggle="tab"><span style="font-weight:bold">
								<font color="#ff0000"><img src="./assets/tingdong/icon/3.png" width="20px" height="auto"> 分站
							</span></font></a></li><?php }?> <?php if($conf['gift_open']==1&&$conf['fenzhan_buy']==0){?><li style="width: 25%;" align="center"><a href="#gift" data-toggle="tab"><span style="font-weight:bold"><i class="fa fa-gift fa-fw"></i> 抽奖</span></a></li><?php }?>
					<?php if($conf['fenzhan_buy']==0&&$conf['gift_open']==0){?><li style="width: 25%;" align="center"><a onclick="window.location.href='./user/'"><span style="font-weight:bold"><i class="fa fa-user fa-fw"></i> 登录</span></a></li><?php }?> <li style="width: 25%;" align="center"><a
							href="#more" data-toggle="tab"><span style="font-weight:bold"><img src="./assets/tingdong/icon/4.png" width="16px" height="auto"> 更多</span></a></li>
				</ul>
			</div>
			<!--TAB标签-->
			<div class="tab-content">
				<!--在线下单-->
				<div class="tab-pane active" id="shop"> <?php include TEMPLATE_ROOT.'default/shop.inc.php'; ?> </div>
				<!--在线下单-->
				<!--查询订单-->
				<div class="tab-pane" id="search">
					<div class="col-xs-12 well well-sm animation-pullUp" <?php if(empty($conf['gg_search'])){?>style="display:none;" <?php }?>><?php echo $conf['gg_search']?></div>
					<div class="form-group">
						<div class="input-group">
							<div class="input-group-btn">
								<select class="form-control" id="searchtype" style="padding: 6px 4px;width:90px">
									<option value="0">下单账号</option>
									<option value="1">订单号</option>
								</select>
							</div>
							<input type="text" name="qq" id="qq3" value="<?php echo $qq?>" class="form-control" placeholder="请输入查询内容..." onkeydown="if(event.keyCode==13){submit_query.click()}" required />
							<span class="input-group-btn"><a tabindex="0" class="btn btn-default" role="button" data-container="body" data-toggle="popover" data-trigger="focus" data-placement="top" title="我该怎么填？" data-content="不知道填什么就留空不填直接查询"><i
										class="glyphicon glyphicon-exclamation-sign"></i></a></span>
						</div>
					</div>
					<input type="submit" id="submit_query" class="btn btn-primary btn-block" style="height:38px" value="立即查询">
					<div id="result2" class="form-group" style="display:none;">
						<center><small>
								<font color="#ff0000">手机用户可以左右滑动</font>
							</small></center>
						<div class="table-responsive">
							<table class="table table-vcenter table-condensed table-striped">
								<thead>
									<tr>
										<th>操作</th>
										<th>状态</th>
										<th>下单账号</th>
										<th>商品名称</th>
										<th>数量</th>
										<th class="hidden-xs">购买时间</th>
									</tr>
								</thead>
								<tbody id="list">
								</tbody>
							</table>
						</div>
					</div><br />
				</div>
				<!--查询订单--> <?php if($conf['fenzhan_buy']==1){?><div class="tab-pane" id="Substation">
								</div>
							</a>
						</div><?php }?> <div class="col-sm-6">
							<a href="./user/" target="_blank" class="widget">
								<div class="widget-content themed-background-info text-right clearfix" style="color: #fff;">
									<div class="widget-icon pull-left">
										<i class="fa fa-certificate"></i>
									</div>
									<h2 class="widget-heading h3">
										<strong>分站后台</strong>
									</h2>
									<span>登录分站后台</span>
								</div>
							</a>
						</div>
					</div>
				</div>
				<!--更多-->
			</div>
		</div> <?php if($conf['articlenum']>0){
$limit = intval($conf['articlenum']);
$rs=$DB->query("SELECT id,title FROM pre_article WHERE active=1 ORDER BY top DESC,id DESC LIMIT {$limit}");
$msgrow=array();
while($res = $rs->fetch()){
	$msgrow[]=$res;
}
$class_arr = ['danger','warning','primary','success','info'];
$i=0;
?> <!--文章列表-->
		<div class="block block-themed">
			<div class="block-title">
				<h4><img src="./assets/tingdong/icon/5.png" width="20px" height="auto"> 文章列表</h4>
			</div>
			<div class="block-content"> <?php foreach($msgrow as $row){
        echo '<a target="_blank" class="article-item" href="'.article_url($row['id']).'"><span class="article-index">'.$i.'</span>'.$row['title'].'</a>';
        $i++;
        }?> <div class="text-right mt-3">
					<a href="<?php echo article_url()?>" title="查看全部文章" class="view-all-link" target="_blank">>>> 查看全部文章</a>
				</div>
			</div>
		</div>
		<!--文章列表--> <?php }?> <!--关于我们弹窗-->
		<div class="block">
			<!--网站日志--> <?php if(!$conf['hide_tongji']){?> <div class="row text-center">
				<div class="col-xs-4">
					<h5 class="widget-heading"><small>订单总数</small><br><a href="javascript:void(0)" class="themed-color-flat"><span id="count_orders"></span>条</a></h5>
				</div>
				<div class="col-xs-4">
					<h5 class="widget-heading"><small>今日订单</small><br><a href="javascript:void(0)" class="themed-color-flat"><span id="count_orders2"></span>条</a></h5>
				</div>
				<div class="col-xs-4">
					<h5 class="widget-heading"><small>运营天数</small><br><a href="javascript:void(0)" class="themed-color-flat"><span id="count_yxts"></span>天</a></h5>
				</div>
			</div> <?php }?> <!--网站日志-->
			<!--底部导航-->
			<div class="block-content text-center border-t">
				<p><span style="font-weight:bold"><?php echo $conf['sitename'] ?> <i class="fa fa-heart text-danger"></i> <?php echo date("Y")?></span></span><br /><?php echo $conf['footer']?></p>
			</div>
			<!--底部导航-->
		</div>
		<!--版本介绍--> <?php if($conf['fenzhan_buy']==1){?> <div class="modal fade" id="userjs" tabindex="-1" role="dialog" aria-labelledby="versionModalLabel">
			<div class="modal-dialog modal-sm">
				<div class="modal-content">
					<div class="modal-header" style="background: var(--primary-light); border-bottom: 1px solid var(--border-color); padding: 16px 20px;">
						<h4 class="modal-title" id="versionModalLabel" style="color: var(--primary-color); font-weight: 600; font-size: 17px;">
							<i class="fa fa-list-alt" style="margin-right: 8px;"></i> 版本功能对比
						</h4>
						<button type="button" class="close" data-dismiss="modal" aria-label="关闭" style="color: var(--text-secondary); opacity: 0.7; font-size: 22px; margin-top: -5px;">
							<span aria-hidden="true">&times;</span>
						</button>
					</div>
					<div class="modal-body" style="padding: 20px;">
						<div class="version-comparison">
							<table class="table" style="margin-bottom: 0; border: none;">
								<thead>
									<tr style="background: #f8f9fa;">
										<th style="width: 50%; border: none; padding: 12px 15px; font-weight: 600; color: var(--text-primary);">功能特性</th>
										<th class="text-center" style="width: 25%; border: none; padding: 12px 10px; font-weight: 600; color: var(--text-secondary);">普及版</th>
										<th class="text-center" style="width: 25%; border: none; padding: 12px 10px; font-weight: 600; color: var(--primary-color);">专业版</th>
									</tr>
								</thead>
								<tbody>
									<tr>
										<td style="padding: 14px 15px; border-bottom: 1px solid #f0f0f0; color: var(--text-secondary);">
											<i class="fa fa-shopping-cart" style="margin-right: 10px; color: var(--primary-color);"></i> 专属商城平台
										</td>
										<td class="text-center" style="padding: 14px 10px; border-bottom: 1px solid #f0f0f0;">
											<span class="version-badge version-yes">
												<i class="fa fa-check"></i>
											</span>
										</td>
										<td class="text-center" style="padding: 14px 10px; border-bottom: 1px solid #f0f0f0;">
											<span class="version-badge version-yes">
												<i class="fa fa-check"></i>
											</span>
										</td>
									</tr>
									<tr>
										<td style="padding: 14px 15px; border-bottom: 1px solid #f0f0f0; color: var(--text-secondary);">
											<i class="fa fa-globe" style="margin-right: 10px; color: var(--primary-color);"></i> 专属网站域名
										</td>
										<td class="text-center" style="padding: 14px 10px; border-bottom: 1px solid #f0f0f0;">
											<span class="version-badge version-yes">
												<i class="fa fa-check"></i>
											</span>
										</td>
										<td class="text-center" style="padding: 14px 10px; border-bottom: 1px solid #f0f0f0;">
											<span class="version-badge version-yes">
												<i class="fa fa-check"></i>
											</span>
										</td>
									</tr>
									<tr>
										<td style="padding: 14px 15px; border-bottom: 1px solid #f0f0f0; color: var(--text-secondary);">
											<i class="fa fa-money" style="margin-right: 10px; color: var(--primary-color);"></i> 赚取用户提成
										</td>
										<td class="text-center" style="padding: 14px 10px; border-bottom: 1px solid #f0f0f0;">
											<span class="version-badge version-yes">
												<i class="fa fa-check"></i>
											</span>
										</td>
										<td class="text-center" style="padding: 14px 10px; border-bottom: 1px solid #f0f0f0;">
											<span class="version-badge version-yes">
												<i class="fa fa-check"></i>
											</span>
										</td>
									</tr>
									<tr>
										<td style="padding: 14px 15px; border-bottom: 1px solid #f0f0f0; color: var(--text-secondary);">
											<i class="fa fa-tags" style="margin-right: 10px; color: var(--primary-color);"></i> 设置商品价格
										</td>
										<td class="text-center" style="padding: 14px 10px; border-bottom: 1px solid #f0f0f0;">
											<span class="version-badge version-yes">
												<i class="fa fa-check"></i>
											</span>
										</td>
										<td class="text-center" style="padding: 14px 10px; border-bottom: 1px solid #f0f0f0;">
											<span class="version-badge version-yes">
												<i class="fa fa-check"></i>
											</span>
										</td>
									</tr>
									<tr>
										<td style="padding: 14px 15px; border-bottom: 1px solid #f0f0f0; color: var(--text-secondary);">
											<i class="fa fa-users" style="margin-right: 10px; color: var(--primary-color);"></i> 下级分站提成
										</td>
										<td class="text-center" style="padding: 14px 10px; border-bottom: 1px solid #f0f0f0;">
											<span class="version-badge version-no">
												<i class="fa fa-times"></i>
											</span>
										</td>
										<td class="text-center" style="padding: 14px 10px; border-bottom: 1px solid #f0f0f0;">
											<span class="version-badge version-yes">
												<i class="fa fa-check"></i>
											</span>
										</td>
									</tr>
									<tr>
										<td style="padding: 14px 15px; border-bottom: 1px solid #f0f0f0; color: var(--text-secondary);">
											<i class="fa fa-sliders" style="margin-right: 10px; color: var(--primary-color);"></i> 设置下级价格
										</td>
										<td class="text-center" style="padding: 14px 10px; border-bottom: 1px solid #f0f0f0;">
											<span class="version-badge version-no">
												<i class="fa fa-times"></i>
											</span>
										</td>
										<td class="text-center" style="padding: 14px 10px; border-bottom: 1px solid #f0f0f0;">
											<span class="version-badge version-yes">
												<i class="fa fa-check"></i>
											</span>
										</td>
									</tr>
									<tr>
										<td style="padding: 14px 15px; color: var(--text-secondary);">
											<i class="fa fa-sitemap" style="margin-right: 10px; color: var(--primary-color);"></i> 搭建下级分站
										</td>
										<td class="text-center" style="padding: 14px 10px;">
											<span class="version-badge version-no">
												<i class="fa fa-times"></i>
											</span>
										</td>
										<td class="text-center" style="padding: 14px 10px;">
											<span class="version-badge version-yes">
												<i class="fa fa-check"></i>
											</span>
										</td>
									</tr>
								</tbody>
							</table>
							<div class="version-tip" style="margin-top: 20px; padding: 15px; background: var(--primary-light); border-radius: 8px;">
								<div style="display: flex; align-items: flex-start;">
									<i class="fa fa-lightbulb-o" style="color: var(--primary-color); margin-right: 10px; margin-top: 2px; font-size: 16px;"></i>
									<div>
										<p style="color: var(--text-primary); margin-bottom: 5px; font-size: 14px; font-weight: 500;">版本选择建议</p>
										<p style="color: var(--text-secondary); font-size: 13px; line-height: 1.5; margin: 0;"> 选择适合自己的版本，开启赚钱之旅。专业版适合想建立团队的用户。 </p>
									</div>
								</div>
							</div>
						</div>
					</div>
					<div class="modal-footer" style="padding: 15px 20px; border-top: 1px solid var(--border-color); background: #fff;">
						<button type="button" class="btn btn-default" data-dismiss="modal" style="border-radius: 8px; padding: 8px 20px; border: 1px solid var(--border-color); color: var(--text-secondary); background: #fff;">
							<i class="fa fa-times"></i> 关闭 </button>
						<a href="user/regsite.php" target="_blank" class="btn btn-primary" style="border-radius: 8px; padding: 8px 20px; background: var(--primary-color); border: none; color: white;">
							<i class="fa fa-rocket"></i> 立即开通 </a>
					</div>
				</div>
			</div>
		</div>
		<style>
			.version-badge{display:inline-flex;align-items:center;justify-content:center;width:26px;height:26px;border-radius:50%;font-size:12px;}.version-yes{background-color:var(--primary-color);color:white;}.version-no{background-color:#e0e0e0;color:#999;}.version-comparison tbody tr:hover{background-color:var(--primary-light) !important;transition:background-color 0.2s ease;}#userjs .modal-content{border-radius:12px !important;border:1px solid var(--border-color);box-shadow:0 4px 20px rgba(52,130,255,0.08);}#userjs .modal-header{border-bottom:1px solid var(--border-color);}#userjs .modal-body{max-height:65vh;overflow-y:auto;}#userjs .modal-body::-webkit-scrollbar{width:4px;}#userjs .modal-body::-webkit-scrollbar-track{background:#f1f1f1;border-radius:2px;}#userjs .modal-body::-webkit-scrollbar-thumb{background:var(--primary-color);border-radius:2px;}#userjs .modal-footer .btn-default:hover{background-color:#f8f9fa;border-color:var(--primary-color);color:var(--primary-color);}#userjs .modal-footer .btn-primary:hover{background-color:#2970ff;transform:translateY(-1px);box-shadow:0 2px 8px rgba(52,130,255,0.3);}@media (max-width:768px){#userjs .modal-dialog{margin:20px auto !important;width:95% !important;}#userjs .modal-body{padding:15px !important;}#userjs .table td:first-child{font-size:13px;padding-left:10px !important;}.version-badge{width:24px;height:24px;}}</style>
    <?php }?>
	</div>
	<!--音乐代码-->
	<div id="audio-play" <?php if(empty($conf['musicurl'])){?>style="display:none;" <?php }?>>
		<div id="audio-btn" class="on" onclick="audio_init.changeClass(this,'media')">
			<audio loop="loop" src="<?php echo $conf['musicurl']?>" id="media" preload="preload"></audio>
		</div>
	</div>
	<!--音乐代码-->
	<script src="<?php echo $cdnpublic?>jquery/1.12.4/jquery.min.js"></script>
	<script src="<?php echo $cdnpublic?>jquery.lazyload/1.9.1/jquery.lazyload.min.js"></script>
	<script src="<?php echo $cdnpublic?>twitter-bootstrap/3.3.7/js/bootstrap.min.js"></script>
	<script src="<?php echo $cdnpublic?>jquery-cookie/1.4.1/jquery.cookie.min.js"></script>
	<script src="<?php echo $cdnpublic?>layer/2.3/layer.js"></script>
	<script src="<?php echo $cdnserver?>assets/appui/js/app.js"></script>
	<script src="<?php echo $cdnserver?>assets/tingdong/js/gg.js"></script>
	<script type="text/javascript">
		var isModal=<?php echo empty($conf['modal'])?'false':'true';?>;
		var homepage=true;
		var hashsalt=<?php echo $addsalt_js?>;
		$(function() {
		    $("img.lazy").lazyload({effect: "fadeIn"});
		    
		    // 公告弹窗显示控制
		    if(isModal) {
		        var modalShown = localStorage.getItem('modal_shown');
		        // 检查cookie兼容性
		        var cookieShown = document.cookie.indexOf('modal_shown=') !== -1;
		        
		        if(!modalShown && !cookieShown) {
		            setTimeout(function() {
		                $('#myModal').modal('show');
		                // 同时设置localStorage和cookie
		                localStorage.setItem('modal_shown', 'true');
		                document.cookie = "modal_shown=true; max-age=" + (24*60*60) + "; path=/";
		            }, 1000);
		        }
		        
		        // 关闭时也设置标记
		        $('#myModal').on('hidden.bs.modal', function() {
		            localStorage.setItem('modal_shown', 'true');
		            document.cookie = "modal_shown=true; max-age=" + (24*60*60) + "; path=/";
		        });
		    }
		});
	</script>
	<script src="assets/tingdong/js/main.js?ver=<?php echo asset_ver() ?>"></script> <?php if($conf['classblock']==1 || $conf['classblock']==2 && checkmobile()==false)include TEMPLATE_ROOT.'default/classblock.inc.php'; ?>
</body>
</html>