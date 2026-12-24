<?php
// 模板路由统一：CDN 映射收敛到 lib\TemplateRoute（等价迁移，URL 不变）
require_once SYSTEM_ROOT . 'lib/TemplateRoute.php';
$cdnpublic = \lib\TemplateRoute::cdnPrefix($conf, 'user');
$cdnserver = \lib\TemplateRoute::cdnServer($conf);

$ui_user = array('bg-primary','bg-primary','bg-light dker');

// 用户中心菜单入口按需显示：无对应内容则隐藏，避免空入口
$showTaskEntry = false; $showCouponEntry = false; $showApiEntry = false;
try {
    // 任务中心：后台有启用的任务
    if (isset($DB) && $DB) {
        $showTaskEntry = $DB->getColumn("SELECT COUNT(*) FROM pre_sitetask WHERE active=1") > 0;
        // 优惠券：本用户有券 / 后台有领券规则 / 后台有优惠券
        $myzid = intval(isset($userrow['zid']) ? $userrow['zid'] : 0);
        $hasMyCoupon = $DB->getColumn("SELECT COUNT(*) FROM pre_user_coupons WHERE zid=:z LIMIT 1", array(':z'=>$myzid));
        $hasRule = $DB->getColumn("SELECT COUNT(*) FROM pre_coupon_rules LIMIT 1");
        $hasCoupon = $DB->getColumn("SELECT COUNT(*) FROM pre_coupons LIMIT 1");
        $showCouponEntry = ($hasMyCoupon > 0 || $hasRule > 0 || $hasCoupon > 0);
    }
} catch (Exception $e) { $showTaskEntry = false; $showCouponEntry = false; }
// 对接配置：MD5 或 RSA 签名至少一个开启
$apiMd5On = (isset($conf['api_md5_enabled']) && $conf['api_md5_enabled'] == '1');
$apiRsaOn = (isset($conf['api_rsa_enabled']) && $conf['api_rsa_enabled'] == '1');
$showApiEntry = ($apiMd5On || $apiRsaOn);

if(substr($userrow['user'],0,3)=='qq_' && !empty($userrow['nickname'])){
	$nickname = htmlspecialchars($userrow['nickname']);
}else{
	$nickname = $userrow['user'];
}
if(empty($userrow['qq']) && !empty($userrow['faceimg'])){
	$faceimg = htmlspecialchars($userrow['faceimg']);
}elseif(!empty($userrow['qq'])){
	$faceimg = '//q4.qlogo.cn/headimg_dl?dst_uin='.$userrow['qq'].'&spec=100';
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

@header('Content-Type: text/html; charset=UTF-8');
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
  <meta charset="utf-8" />
  <title><?php echo $title ?></title>
  <?php if(!empty($conf['favicon'])){echo '<link rel="icon" href="'.htmlspecialchars($conf['favicon']).'" type="image/x-icon" />';}?>
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge,chrome=1" />
  <link href="<?php echo $cdnpublic?>twitter-bootstrap/3.4.1/css/bootstrap.min.css" rel="stylesheet"/>
  <link href="<?php echo $cdnpublic?>font-awesome/4.7.0/css/font-awesome.min.css" rel="stylesheet"/>
  <link rel="stylesheet" href="<?php echo $cdnserver?>assets/user/css/animate.css" type="text/css" />
  <link rel="stylesheet" href="<?php echo $cdnserver?>assets/user/css/app.css" type="text/css" />
  <style>.bg-primary{background-color:#3482FF!important}</style>
  <script src="<?php echo $cdnpublic?>jquery/1.12.4/jquery.min.js"></script>
  <script src="<?php echo $cdnpublic?>twitter-bootstrap/3.4.1/js/bootstrap.min.js"></script>
  <script src="<?php echo $cdnpublic?>layer/3.1.1/layer.js"></script>
  <script src="<?php echo $cdnserver?>assets/user/js/app.js"></script>
  <!--[if lt IE 9]>
    <script src="<?php echo $cdnpublic?>html5shiv/3.7.3/html5shiv.min.js"></script>
    <script src="<?php echo $cdnpublic?>respond.js/1.4.2/respond.min.js"></script>
  <![endif]-->
</head>
<body>
<?php if($islogin2==1){
if($userrow['status']==0){
	sysmsg('你的账号已被封禁！',true);exit;
}elseif($userrow['power']>0 && $conf['fenzhan_expiry']>0 && $userrow['endtime']<$date){
	sysmsg('你的账号已到期，请联系管理员续费！',true);exit;
}
?>
<div class="app app-header-fixed  ">
  <header id="header" class="app-header navbar ng-scope" role="menu">
      <div class="navbar-header <?php echo $ui_user[0]?>">
        <button class="pull-right visible-xs" ui-toggle="off-screen" target=".app-aside" ui-scroll="app">
          <i class="glyphicon glyphicon-align-justify"></i>
        </button>
        <a href="./" class="navbar-brand text-lt">
          <i class="fa fa-desktop hidden-xs"></i>
          <span class="hidden-folded m-l-xs">系统管理中心</span>
        </a>
      </div>

      <div class="collapse pos-rlt navbar-collapse box-shadow <?php echo $ui_user[1]?>">
        <div class="nav navbar-nav hidden-xs">
          <a href="#" class="btn no-shadow navbar-btn" ui-toggle="app-aside-folded" target=".app">
            <i class="fa fa-dedent fa-fw text"> 菜单</i>
            <i class="fa fa-indent fa-fw text-active">菜单</i>
          </a>
        </div>

        <ul class="nav navbar-nav navbar-right">
          <li class="dropdown">
            <a href="#" data-toggle="dropdown" class="dropdown-toggle clear" data-toggle="dropdown">
              <span class="thumb-sm avatar pull-right m-t-n-sm m-b-n-sm m-l-sm">
                <img src="<?php echo $faceimg ?>">
                <i class="on md b-white bottom"></i>
              </span>
              <span class="hidden-sm hidden-md"><?php echo $nickname ?></span> <b class="caret"></b>
            </a>
            <ul class="dropdown-menu animated fadeInRight w">
              <li>
                <a href="./">
                  <span>用户中心</span>
                </a>
              </li>
              <li>
                <a href="./uset.php?mod=user">
                  <span>修改资料</span>
                </a>
              </li>
              <li>
                <a href="./notify_prefs.php">
                  <span>通知偏好</span>
                </a>
              </li>
			  <li>
                <a href="../">
                  <span>返回首页</span>
                </a>
              </li>
              <li class="divider"></li>
              <li>
                <a ui-sref="access.signin" href="login.php?logout">退出登录</a>
              </li>
            </ul>
          </li>
        </ul>
      </div>
  </header>

  <aside id="aside" class="app-aside hidden-xs <?php echo $ui_user[2]?>">
      <div class="aside-wrap">
        <div class="navi-wrap">
          <nav ui-nav class="navi">
            <ul class="nav">
              <li class="hidden-folded padder m-t m-b-sm text-muted text-xs">
                <span>导航</span>
              </li>
              <li class="<?php echo checkIfActive(',index')?>">
                <a href="./">
                  <i class="fa fa-user-circle-o"></i>
                  <span>用户中心</span>
                </a>
              </li>
<?php if($showTaskEntry){ ?>
              <li class="<?php echo checkIfActive('sitetask')?>">
                <a href="./sitetask.php">
                  <i class="fa fa-tasks"></i>
                  <span>任务中心</span>
                </a>
              </li>
<?php } ?>
	<li class="">
                <a href="../">
                  <i class="fa fa-home"></i>
                  <span>返回首页</span>
                </a>
              </li>
              <li class="<?php echo checkIfActive('shop')?>">
                <a href="/user/shop.php">                      
                  <i class="fa fa-shopping-cart"></i>
                  <span>自助下单</span>
                </a>
              </li>
	<?php if($conf['openbatchorder']==1){?><li class="<?php echo checkIfActive('shops')?>">
                <a href="./shops.php">                      
                  <i class="fa fa-copy"></i>
                  <span>批量下单</span>
                </a>
              </li><?php }?>
	<?php if($conf['workorder_open']==1){?>
	<li class="<?php echo checkIfActive('workorder')?>">
                <a href="./workorder.php">
                  <i class="fa fa-ticket"></i>
                  <span>我的工单</span>
                </a>
              </li>
	<?php }?>
	
	<li class="<?php echo checkIfActive('workorder2')?>">
                <a href="./workorder2.php">
                  <i class="fa fa-comment-o"></i>
                  <span>网盘投诉</span>
                </a>
              </li>
	
	
	<?php if($userrow['power']>0){?>
	<li class="<?php echo checkIfActive('classlist,shoplist,sitelist,userlist')?>">
                <a href class="auto">      
                  <span class="pull-right text-muted">
                    <i class="fa fa-fw fa-angle-right text"></i>
                    <i class="fa fa-fw fa-angle-down text-active"></i>
                  </span>
                  <i class="fa fa-cogs"></i>
                  <span>网站管理</span>
                </a>
                <ul class="nav nav-sub dk">
		<li class="<?php echo checkIfActive('classlist')?>">
                    <a href="./classlist.php">
                      <i class="fa fa-th-large w-4 text-center"></i>
                      <span>分类管理</span>
                    </a>
                  </li> 
                  <li class="<?php echo checkIfActive('shoplist')?>">
                    <a href="./shoplist.php">
                      <i class="fa fa-shopping-bag w-4 text-center"></i>
                      <span>商品管理</span>
                    </a>
                  </li>
		<?php if($userrow['power']==2){?>
                  <li class="<?php echo checkIfActive('sitelist')?>">
                    <a href="./sitelist.php">
                      <i class="fa fa-building-o w-4 text-center"></i>
                      <span>分站列表</span>
                    </a>
                  </li><?php }?>
                  <li class="<?php echo checkIfActive('userlist')?>">
                    <a href="./userlist.php">
                      <i class="fa fa-users w-4 text-center"></i>
                      <span>用户列表</span>
                    </a>
                  </li>
                </ul>
              </li>
	<?php }?>
	<li class="hidden-folded padder m-t m-b-sm text-muted text-xs">
                <span>查询</span>
              </li>              
              <li class="<?php echo checkIfActive('list')?>">
                <a href="<?php echo $userrow['power']>0?'./list.php':'../?chadan=1'?>">  
                  <i class="fa fa-search"></i>
                  <span>订单查询</span>
                </a>
              </li>
              <li class="<?php echo checkIfActive('record')?>">
                <a href="./record.php">                      
                  <i class="fa fa-money"></i>
                  <span>收支明细</span>
                </a>
              </li>
<?php if($showCouponEntry){ ?>
              <li class="<?php echo checkIfActive('coupon')?>">
                <a href="./coupon.php">                      
                  <i class="fa fa-ticket"></i>
                  <span>我的优惠券</span>
                </a>
              </li>
<?php } ?>
<?php if($showApiEntry){ ?>
			  <li class="<?php echo checkIfActive('api_config')?>">
                <a href="./api_config.php">
                  <i class="fa fa-plug"></i>
                  <span>对接配置</span>
                </a>
              </li>
<?php } ?>

	<?php if($userrow['power']>0 && $conf['fenzhan_rank']==1){?>
              <li class="<?php echo checkIfActive('rank')?>">
                <a href="./rank.php">                      
                  <i class="fa fa-line-chart"></i>
                  <span>分站排行</span>
                </a>
              </li>
	<?php }?>
              <li class="hidden-folded padder m-t m-b-sm text-muted text-xs">          
                <span>其他</span>
              </li>
              <li class="<?php echo checkIfActive('uset')?>">
                <a href class="auto">      
                  <span class="pull-right text-muted">
                    <i class="fa fa-fw fa-angle-right text"></i>
                    <i class="fa fa-fw fa-angle-down text-active"></i>
                  </span>
                  <i class="fa fa-cog"></i>
                  <span>系统设置</span>
                </a>
                <ul class="nav nav-sub dk">
		<li class="<?php echo checkIfActive('user')?>">
                    <a href="./uset.php?mod=user">
                      <i class="fa fa-user-circle w-4 text-center"></i>
                      <span>用户资料设置</span>
                    </a>
                  </li> 
	<?php if($userrow['power']>0){?>
                  <li class="<?php echo checkIfActive('site')?>">
                    <a href="./uset.php?mod=site">
                      <i class="fa fa-globe w-4 text-center"></i>
                      <span>网站信息设置</span>
                    </a>
                  </li>
		<?php if($conf['fenzhan_edithtml']==1){?>
                  <li class="<?php echo checkIfActive('logo')?>">
                    </a>
                  </li>
                  
		<?php }?>
                  <li class="<?php echo checkIfActive('skimg')?>">
                    <a href="./uset.php?mod=skimg">
                      <i class="fa fa-picture-o w-4 text-center"></i>
                      <span>收款图设置</span>
                    </a>
                  </li>
	<?php }?>
                </ul>
              </li>
              <li class="<?php echo checkIfActive('message')?>">
                <a href="./message.php">
                  <i class="fa fa-bell"></i>
                  <span>消息通知</span>
                </a>
              </li>
                            <li class="<?php echo checkIfActive('message')?>">
                <a href="./usetmoban.php?mod=site2">
                  <i class="fa fa-desktop"></i>
                  <span>前台模板设置</span>
                </a>
              </li>
	<?php if($userrow['power']>0){?>
              <li class="<?php echo checkIfActive('faq')?>">
                <a href="./faq.php">
                  <i class="fa fa-question-circle"></i>
                  <span>常见问题</span>
                </a>
              </li>
	<?php }?>
              <li>
                <a ui-sref="access.signin" href="login.php?logout">
                  <i class="fa fa-sign-out"></i>
                  <span>退出登录</span>
                </a>
              </li>
            </ul>
          </nav>
        </div>
      </div>
  </aside>
<div id="content" class="app-content" role="main">
    <div class="app-content-body ">
				<div class="bg-light lter b-b wrapper-sm ng-scope">
					<ul class="breadcrumb" style="padding: 0;margin: 0;">
						<li><i class="fa fa-home"></i><a href="./">管理中心</a></li>
						<li><?php echo $title ?></li>
					</ul>
				</div>
<?php }?>
