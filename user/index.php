<?php
$is_defend=true;
require '../includes/common.php';
if($islogin2==1){}else exit("<script language='javascript'>window.location.href='./login.php';</script>");

if($_GET['mod']=='faka'){
	// 安全加固：外部参数拼进 JS 跳转前先做 URL 编码 + HTML 转义，防止引号闭合导致 XSS
	$_faka_id  = isset($_GET['id']) ? urlencode(htmlspecialchars((string)$_GET['id'], ENT_QUOTES, 'UTF-8')) : '';
	$_faka_key = isset($_GET['skey']) ? urlencode(htmlspecialchars((string)$_GET['skey'], ENT_QUOTES, 'UTF-8')) : '';
	exit("<script language='javascript'>window.location.href='../?mod=faka&id={$_faka_id}&skey={$_faka_key}';</script>");
}
$title = '用户中心';
include 'head.php';

$scriptpath = str_replace('\\','/',$_SERVER['SCRIPT_NAME']);
$scriptpath = substr($scriptpath, 0, strrpos($scriptpath, '/'));
$scriptpath = substr($scriptpath, 0, strrpos($scriptpath, '/'));
$fenzhan_url = 'http://'.$userrow['domain'].$scriptpath.'/';

// 账户统计：服务端直接算好渲染，避免前端 AJAX 未返回 / 接口异常时永远显示 0
$stat_income_today = 0;   // 今日收益
$stat_consumption  = 0;   // 累计消费
$stat_reg_days     = 0;   // 注册天数
try {
    $thtime = date('Y-m-d') . ' 00:00:00';
    $stat_income_today = round(floatval($DB->getColumn("SELECT sum(point) FROM pre_points WHERE zid=:zid AND action='提成' AND addtime>:t", [':zid'=>$userrow['zid'], ':t'=>$thtime])), 2);
} catch (\Throwable $e) { $stat_income_today = 0; }
try {
    // 口径与 user/record.php「今日消费」一致：余额消费流水合计
    $stat_consumption = round(floatval($DB->getColumn("SELECT sum(point) FROM pre_points WHERE zid=:zid AND action='消费'", [':zid'=>$userrow['zid']])), 2);
} catch (\Throwable $e) { $stat_consumption = 0; }
try {
    $addtime = $DB->getColumn("SELECT addtime FROM pre_site WHERE zid=:zid LIMIT 1", [':zid'=>$userrow['zid']]);
    if ($addtime && ($ts = strtotime($addtime)) > 0) {
        $stat_reg_days = max(1, (int)floor((time() - $ts) / 86400) + 1);
    }
} catch (\Throwable $e) { $stat_reg_days = 0; }
?>
<link rel="stylesheet" href="<?php echo $cdnpublic?>toastr.js/latest/css/toastr.min.css">
<style>
:root{--primary-color:#3482FF;--primary-light:#EAF2FF;--primary-dark:#1D6FE5;--text-primary:#1A1A1A;--text-secondary:#666666;--text-muted:#999999;--border-color:#F0F0F0;--card-background:#FFFFFF;--background-color:#F8F9FA;--shadow-color:rgba(52,130,255,0.05);--success-color:#06D6A0;--warning-color:#FFD166;--danger-color:#FF6B6B;--info-color:#118AB2;}body{font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,"Helvetica Neue",Arial,sans-serif;background-color:var(--background-color);color:var(--text-primary);line-height:1.5;}.wrapper{padding:10px;max-width:1200px;margin:0 auto;}.panel,.panel-default{background:var(--card-background);border:1px solid var(--border-color);border-radius:10px;box-shadow:0 1px 3px var(--shadow-color);margin-bottom:12px;overflow:hidden;animation:fadeInUp 0.3s ease-out;}.panel-heading{background:var(--primary-light);border-bottom:1px solid var(--border-color);padding:12px 15px;border-radius:10px 10px 0 0;}.panel-title{color:var(--text-primary);font-weight:600;font-size:14px;margin:0;display:flex;align-items:center;gap:8px;}.panel-title i{color:var(--primary-color);font-size:15px;}.dashboard-header-compact{display:flex;align-items:center;justify-content:space-between;padding:15px;min-height:80px;}.user-section{display:flex;align-items:center;gap:12px;flex:1;}.user-avatar-compact{width:50px;height:50px;border-radius:50%;border:2px solid var(--primary-light);flex-shrink:0;}.user-info-compact{flex-grow:1;min-width:0;}.user-name-compact{font-size:22px;font-weight:600;color:var(--text-primary);margin-bottom:4px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}.user-id-compact{font-size:12px;color:var(--text-secondary);background:var(--primary-light);padding:2px 8px;border-radius:10px;display:inline-block;}.balance-section{text-align:right;flex-shrink:0;}.balance-amount-compact{font-size:22px;font-weight:700;color:var(--primary-color);margin-bottom:6px;}.user-actions-compact{display:flex;gap:8px;justify-content:flex-end;}.stats-horizontal{display:flex;justify-content:space-around;padding:12px 10px;}.stat-item-horizontal{text-align:center;padding:8px 12px;flex:1;min-width:0;}.stat-value-horizontal{font-size:18px;font-weight:700;color:var(--primary-color);margin-bottom:4px;line-height:1;}.stat-label-horizontal{font-size:11px;color:var(--text-secondary);text-transform:uppercase;letter-spacing:0.5px;}.quick-actions-compact{display:grid;grid-template-columns:repeat(2,1fr);gap:10px;padding:15px;}.quick-action-compact{display:flex;align-items:center;padding:12px;background:var(--card-background);border:1px solid var(--border-color);border-radius:8px;color:var(--text-primary);text-decoration:none;transition:all 0.2s ease;position:relative;min-height:60px;}.quick-action-compact:hover{background:var(--primary-light);border-color:var(--primary-color);transform:translateY(-2px);box-shadow:0 3px 8px rgba(52,130,255,0.1);text-decoration:none;color:var(--text-primary);}.action-icon{width:36px;height:36px;border-radius:8px;background:var(--primary-light);display:flex;align-items:center;justify-content:center;margin-right:12px;flex-shrink:0;}.action-icon i{font-size:18px;color:var(--primary-color);}.action-info{flex-grow:1;min-width:0;}.action-title{font-size:13px;font-weight:600;color:var(--text-primary);margin-bottom:3px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}.action-desc{font-size:11px;color:var(--text-secondary);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}.message-badge-compact{position:absolute;top:-5px;right:-5px;min-width:18px;height:18px;padding:0 4px;background:var(--danger-color);color:white;border-radius:9px;font-size:10px;display:flex;align-items:center;justify-content:center;font-weight:bold;border:2px solid white;}.site-info-compact .info-list-compact{list-style:none;padding:0;margin:0;}.info-item-compact{display:flex;justify-content:space-between;align-items:center;padding:8px 12px;border-bottom:1px solid var(--border-color);min-height:44px;}.info-item-compact:last-child{border-bottom:none;}.info-label-compact{display:flex;align-items:center;gap:6px;font-weight:500;color:var(--text-primary);font-size:13px;min-width:80px;flex-shrink:0;}.info-label-compact i{color:var(--primary-color);width:16px;text-align:center;font-size:14px;}.info-value-compact{color:var(--text-secondary);font-weight:500;text-align:left;flex:1;margin:0 10px;font-size:13px;display:flex;align-items:center;min-height:32px;}.info-value-compact a{color:var(--primary-color);text-decoration:none;font-weight:500;display:inline-block;max-width:100%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}.info-value-compact a:hover{text-decoration:underline;}.info-actions{display:flex;gap:6px;flex-shrink:0;align-items:center;}.announcement-compact{padding:15px;line-height:1.5;color:var(--text-primary);font-size:13px;}.announcement-compact p{margin-bottom:8px;}.announcement-compact p:last-child{margin-bottom:0;}.btn-compact{border-radius:6px;font-weight:500;border:none;padding:6px 12px;font-size:11px;transition:all 0.2s ease;line-height:1.3;min-height:20px;display:inline-flex;align-items:center;justify-content:center;gap:4px;}.btn-compact.btn-primary{background:var(--primary-color);color:white;}.btn-compact.btn-success{background:var(--success-color);color:white;}.btn-compact.btn-info{background:var(--info-color);color:white;}.btn-compact.btn-danger{background:var(--danger-color);color:white;}.btn-compact.btn-default{background:#f0f0f0;color:var(--text-primary);border:1px solid #ddd;}.btn-compact.btn-xs{padding:5px 10px !important;font-size:12px !important;min-height:26px;}.btn-recharge{background:linear-gradient(135deg,#10C987 0%,#0DB37A 100%) !important;color:white !important;border:none !important;}.btn-withdraw{background:linear-gradient(135deg,#FF8A65 0%,#FF7043 100%) !important;color:white !important;border:none !important;}.btn-recharge:hover{background:linear-gradient(135deg,#0EB977 0%,#0CA36A 100%) !important;transform:translateY(-1px);box-shadow:0 4px 12px rgba(16,201,135,0.3);}.btn-withdraw:hover{background:linear-gradient(135deg,#FF7A55 0%,#FF6033 100%) !important;transform:translateY(-1px);box-shadow:0 4px 12px rgba(255,138,101,0.3);}.alert-compact{border-radius:8px;border:none;margin-bottom:12px;padding:10px 15px;font-size:13px;animation:fadeInUp 0.3s ease-out;}.alert-compact.alert-danger{background:rgba(255,107,107,0.1);color:var(--danger-color);}.alert-compact a{color:var(--primary-color);font-weight:500;text-decoration:underline;}@keyframes fadeInUp{from{opacity:0;transform:translateY(5px);}to{opacity:1;transform:translateY(0);}}.copy-btn-compact{cursor:pointer;color:var(--primary-color);font-weight:500;display:inline-block;max-width:150px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;vertical-align:middle;font-size:13px;}@media (max-width:768px){.wrapper{padding:8px;}.dashboard-header-compact{flex-direction:row !important;flex-wrap:wrap;padding:10px;}.user-section{width:60%;margin-bottom:0;}.balance-section{width:40%;text-align:right;}.user-actions-compact{justify-content:flex-end;width:100%;margin-top:10px;}.quick-actions-compact{grid-template-columns:repeat(2,1fr) !important;gap:8px;padding:12px;}.info-item-compact{flex-direction:row;align-items:center;gap:8px;padding:8px 10px;flex-wrap:wrap;}.info-label-compact{min-width:70px;font-size:12px;}.info-value-compact{text-align:left;margin:0;flex:1;min-width:0;}.info-actions{margin:0;justify-content:flex-end;width:auto;}}@media (min-width:992px){.quick-actions-compact{grid-template-columns:repeat(3,1fr);}}.panel-heading-gradient{background:linear-gradient(135deg,#6C8EFF 0%,#4A7BFF 100%);color:white;}.panel-heading-gradient .panel-title{color:white;}.panel-heading-gradient .panel-title i{color:rgba(255,255,255,0.9);}.row-compact{display:grid;grid-template-columns:1fr 1fr;gap:12px;}@media (max-width:768px){.row-compact{grid-template-columns:1fr;}}.message-badge-compact:empty,.message-badge-compact[style*="display:none"]{display:none;}.message-badge-compact{position:absolute;top:-6px;right:-6px;min-width:20px !important;height:20px !important;padding:0 6px;background:var(--danger-color);color:white;border-radius:10px;font-size:11px !important;display:flex;align-items:center;justify-content:center;font-weight:bold;border:2px solid white;opacity:0;transition:opacity 0.3s;}.message-badge-compact.active{opacity:1;}@media (min-width:1200px){.quick-actions-compact{grid-template-columns:repeat(4,1fr);}}@media (min-width:992px) and (max-width:1199px){.quick-actions-compact{grid-template-columns:repeat(3,1fr);}}@media (min-width:768px) and (max-width:991px){.quick-actions-compact{grid-template-columns:repeat(2,1fr);}}
/* 桌面端铺开适配：顶部个人中心横卡片 + 账户统计 */
.balance-label-compact{font-size:11px;color:var(--text-secondary);margin-bottom:4px;}
.stat-unit{font-size:11px;font-weight:600;color:var(--text-secondary);margin-left:3px;}
@media (min-width:992px){
  .dashboard-header-compact{display:grid;grid-template-columns:minmax(0,1fr) auto auto;align-items:center;padding:24px 30px;min-height:128px;}
  .user-section{gap:18px;}
  .user-avatar-compact{width:72px;height:72px;border-width:3px;}
  .user-name-compact{font-size:26px;margin-bottom:6px;}
  .user-id-compact{font-size:13px;padding:3px 10px;}
  .balance-section{width:auto !important;text-align:right;padding:0 30px;border-left:1px solid var(--border-color);border-right:1px solid var(--border-color);}
  .balance-label-compact{font-size:12px;margin-bottom:8px;}
  .balance-amount-compact{font-size:32px;margin-bottom:0;}
  .user-actions-compact{width:auto !important;justify-content:flex-end;gap:10px;padding-left:30px;margin-top:0;}
  .user-actions-compact .btn-xs{padding:9px 18px !important;font-size:13px !important;min-height:36px;}
  .stats-horizontal{padding:22px 12px;}
  .stat-item-horizontal{padding:10px 18px;}
  .stat-item-horizontal + .stat-item-horizontal{border-left:1px solid var(--border-color);}
  .stat-value-horizontal{font-size:26px;margin-bottom:8px;}
  .stat-label-horizontal{font-size:12px;letter-spacing:1px;}
  .panel-heading{padding:14px 20px;}
  .panel-title{font-size:15px;}
  .quick-actions-compact{padding:20px;gap:14px;}
  .quick-action-compact{padding:16px;min-height:72px;}
  .action-icon{width:44px;height:44px;}
  .action-title{font-size:14px;}
  .action-desc{font-size:12px;}
  .info-item-compact{padding:10px 16px;}
  .announcement-compact{padding:20px;font-size:14px;}
}
</style>

<div class="wrapper">
	<?php if($userrow['rmb']>4){if(strlen($userrow['pwd'])<6 || is_numeric($userrow['pwd']) && strlen($userrow['pwd'])<=10 || $userrow['pwd']===$userrow['qq']){echo '<div class="alert alert-compact alert-danger"><i class="fa fa-exclamation-triangle"></i> 你的密码过于简单，请不要使用较短的纯数字或自己的QQ号当做密码，以免造成资金损失！ <a href="uset.php?mod=user">点此修改密码</a></div>';}elseif($userrow['user']===$userrow['pwd']){echo '<div class="alert alert-compact alert-danger"><i class="fa fa-exclamation-triangle"></i> 你的用户名与密码相同，极易被黑客破解，请及时修改密码 <a href="uset.php?mod=user">点此修改密码</a></div>';}}?>
	<div class="panel panel-default">
		<div class="panel-heading panel-heading-gradient">
			<h3 class="panel-title"><i class="fa fa-user-circle"></i> 个人中心</h3>
		</div>
		<div class="dashboard-header-compact">
			<div class="user-section"> <img src="<?php echo $faceimg ?>" alt="用户头像" class="user-avatar-compact">
				<div class="user-info-compact">
					<div class="user-name-compact"><?php echo $nickname?></div>
					<div class="user-id-compact">UID: <?php echo $userrow['zid']?></div>
				</div>
			</div>
			<div class="balance-section">
				<a href="balance.php" style="text-decoration:none;color:inherit;display:block;">
					<div class="balance-label-compact">账户余额</div>
					<div class="balance-amount-compact" style="cursor:pointer;transition:all 0.2s;" onmouseover="this.style.opacity='0.8'" onmouseout="this.style.opacity='1'">
						<?php echo $userrow['rmb']?>元
					</div>
				</a>
			</div>
				<div class="user-actions-compact"> <a href="recharge.php" class="btn btn-compact btn-recharge btn-xs"> <i class="fa fa-money"></i> 充值 </a> <a href="tx.php" class="btn btn-compact btn-withdraw btn-xs"> <i class="fa fa-bank"></i> 提现 </a> </div>
			</div>
		</div>
	</div>
	<div class="panel panel-default">
		<div class="panel-heading">
			<h3 class="panel-title"><i class="fa fa-bar-chart"></i> 账户统计</h3>
		</div>
		<div class="stats-horizontal">
			<div class="stat-item-horizontal">
				<div class="stat-value-horizontal" id="today_income"><?php echo $stat_income_today?><small class="stat-unit">元</small></div>
				<div class="stat-label-horizontal">今日收益</div>
			</div>
			<div class="stat-item-horizontal">
				<div class="stat-value-horizontal" id="today_orders"><?php echo $stat_consumption?><small class="stat-unit">元</small></div>
				<div class="stat-label-horizontal">累计消费</div>
			</div>
			<div class="stat-item-horizontal">
				<div class="stat-value-horizontal" id="today_users"><?php echo $stat_reg_days?><small class="stat-unit">天</small></div>
				<div class="stat-label-horizontal">注册天数</div>
			</div>
		</div>
	</div>
	<div class="panel panel-default">
		<div class="panel-heading">
			<h3 class="panel-title"><i class="fa fa-rocket"></i> 快捷操作</h3>
		</div>
		<div class="quick-actions-compact"> <a href="<?php echo $userrow['power']>0?'../':'../';?>" class="quick-action-compact">
				<div class="action-icon"> <i class="fa fa-shopping-cart"></i> </div>
				<div class="action-info">
					<div class="action-title"><?php echo $userrow['power']>0?'低价下单':'自助下单';?></div>
					<div class="action-desc">在线购买商品</div>
				</div>
			</a> <?php if($conf['qiandao_reward']){?> <a href="./qiandao.php" class="quick-action-compact">
				<div class="action-icon"> <i class="fa fa-check-square"></i> </div>
				<div class="action-info">
					<div class="action-title">每日签到</div>
					<div class="action-desc">领取每日奖励</div>
				</div>
			</a> <?php }else{?> <a href="recharge.php" class="quick-action-compact">
				<div class="action-icon"> <i class="fa fa-money"></i> </div>
				<div class="action-info">
					<div class="action-title">充值余额</div>
					<div class="action-desc">账户余额充值</div>
				</div>
			</a> <?php }?> <a href="message.php" class="quick-action-compact">
				<div class="action-icon"> <i class="fa fa-bullhorn"></i> </div>
				<div class="action-info">
					<div class="action-title">站内通知</div>
					<div class="action-desc">查看系统消息</div>
				</div> <span id="message_count" class="message-badge-compact"></span>
			</a> <a href="./workorder.php" class="quick-action-compact">
				<div class="action-icon"> <i class="fa fa-check-square-o"></i> </div>
				<div class="action-info">
					<div class="action-title">我的工单</div>
					<div class="action-desc">问题反馈咨询</div>
				</div> <span id="work_count" class="message-badge-compact"></span>
			</a> <a href="record.php" class="quick-action-compact">
				<div class="action-icon"> <i class="fa fa-hashtag"></i> </div>
				<div class="action-info">
					<div class="action-title">收支明细</div>
					<div class="action-desc">查看交易记录</div>
				</div>
			</a> <?php if($userrow['power']>0){?> <a href="shoplist.php" class="quick-action-compact">
				<div class="action-icon"> <i class="fa fa-list-alt"></i> </div>
				<div class="action-info">
					<div class="action-title">商品管理</div>
					<div class="action-desc">管理商品列表</div>
				</div>
			</a> <a href="list.php" class="quick-action-compact">
				<div class="action-icon"> <i class="fa fa-list"></i> </div>
				<div class="action-info">
					<div class="action-title">订单记录</div>
					<div class="action-desc">查看所有订单</div>
				</div>
			</a> <?php if($userrow['power']==2){?> <a href="sitelist.php" class="quick-action-compact">
				<div class="action-icon"> <i class="fa fa-sitemap"></i> </div>
				<div class="action-info">
					<div class="action-title">分站管理</div>
					<div class="action-desc">管理下级站点</div>
				</div>
			</a> <?php }else{?> <a href="login.php?logout" class="quick-action-compact">
				<div class="action-icon"> <i class="fa fa-sign-out"></i> </div>
				<div class="action-info">
					<div class="action-title">安全退出</div>
					<div class="action-desc">退出登录</div>
				</div>
			</a> <?php }?> <?php }?> <?php if($userrow['power']==0){?> <a href="login.php?logout" class="quick-action-compact">
				<div class="action-icon"> <i class="fa fa-sign-out"></i> </div>
				<div class="action-info">
					<div class="action-title">安全退出</div>
					<div class="action-desc">退出登录</div>
				</div>
			</a> <?php }?> </div>
	</div>
	<div class="row-compact">
		<div>
			<div class="panel panel-default site-info-compact">
				<div class="panel-heading">
					<h3 class="panel-title"><i class="fa fa-globe"></i> 站点信息</h3>
				</div>
				<ul class="info-list-compact"> <?php if($userrow['power']>0){?> <li class="info-item-compact">
						<div class="info-label-compact"> <i class="fa fa-bell"></i>通知提醒 </div>
						<div class="info-value-compact"> <span id="tiaosu" style="color: var(--warning-color); font-weight: bold;">0</span>条未读 </div>
						<div class="info-actions"> <a href="./message.php" class="btn btn-compact btn-primary btn-xs"><i class="fa fa-eye"></i>查看</a> </div>
					</li>
					<li class="info-item-compact">
						<div class="info-label-compact"> <i class="fa fa-link"></i>站点域名 </div>
						<div class="info-value-compact"> <a href="<?php echo $fenzhan_url?>" target="_blank" rel="noreferrer"><?php echo $userrow['domain']?></a> </div>
						<div class="info-actions"> <a href="cdomain.php" class="btn btn-compact btn-info btn-xs"><i class="fa fa-edit"></i>编辑</a> </div>
					</li> <?php if($conf['fanghong_api']){?> <li class="info-item-compact">
						<div class="info-label-compact"> <i class="fa fa-shield"></i>防红链接 </div>
						<div class="info-value-compact"> <span id="copy-btn" class="copy-btn-compact" data-clipboard-text="">加载中...</span> </div>
						<div class="info-actions"> <button class="btn btn-compact btn-default btn-xs" id="recreate_url"><i class="fa fa-refresh"></i>生成</button> </div>
					</li> <?php }?> <li class="info-item-compact">
						<div class="info-label-compact"> <i class="fa fa-tag"></i>网站名称 </div>
						<div class="info-value-compact"> <?php echo $userrow['sitename']?> </div>
						<div class="info-actions"> </div>
						<div class="info-actions"> <a href="uset.php?mod=site" class="btn btn-compact btn-info btn-xs"><i class="fa fa-edit"></i>修改</a> </div>
					</li>
					<li class="info-item-compact">
						<div class="info-label-compact"> <i class="fa fa-star"></i>站点类型 </div>
						<div class="info-value-compact"> <?php echo ($userrow['power']==2?'<span style="color:var(--danger-color);font-weight:bold">专业版</span>':'<span style="color:var(--primary-color);font-weight:bold">普及版</span>')?> </div>
						<div class="info-actions"> <?php if($conf['fenzhan_upgrade']>0 && $userrow['power']==1){?> <a href="upsite.php" class="btn btn-compact btn-danger btn-xs"><i class="fa fa-arrow-up"></i>升级</a> <?php }else if($userrow['power']==2) {?> <a href="./sitelist.php" class="btn btn-compact btn-danger btn-xs"><i
									class="fa fa-cog"></i>管理</a> <?php }?> </div>
					</li> <?php if($conf['fenzhan_expiry']>0){?> <li class="info-item-compact">
						<div class="info-label-compact"> <i class="fa fa-clock-o"></i>到期时间 </div>
						<div class="info-value-compact"> <?php echo $userrow['endtime']?> </div>
						<div class="info-actions"> <a href="renew.php" class="btn btn-compact btn-primary btn-xs"><i class="fa fa-calendar-plus-o"></i>续期</a> </div>
					</li> <?php }?> <?php if($conf['appcreate_open']==1){?> <li class="info-item-compact">
						<div class="info-label-compact"> <i class="fa fa-mobile"></i>客户端APP </div>
						<div class="info-value-compact"> <?php echo ($userrow['appurl']?'<a href="'.$userrow['appurl'].'" target="_blank">点击下载</a>':'未生成')?> </div>
						<div class="info-actions"> <a href="appCreate.php" class="btn btn-compact btn-warning btn-xs"><i class="fa fa-refresh"></i>生成</a> </div>
					</li> <?php }?> <?php }else{?> <li class="info-item-compact">
						<div class="info-label-compact"> <i class="fa fa-info-circle"></i>站点状态 </div>
						<div class="info-value-compact"> <span style="color:var(--text-muted);">未开通分站</span> </div>
						<div class="info-actions"> <a href="regsite.php" class="btn btn-compact btn-primary"><i class="fa fa-plus-circle"></i>立即开通</a> </div>
					</li> <?php }?>
				</ul>
			</div>
		</div>
		<div>
			<div class="panel panel-default">
				<div class="panel-heading">
					<h3 class="panel-title"><i class="fa fa-volume-up"></i> 系统公告</h3>
				</div>
				<div class="announcement-compact"> <?php echo $conf['gg_panel']?> </div>
			</div>
		</div>
	</div>
</div>

<?php include './foot.php';?>
<script src="<?php echo $cdnpublic?>clipboard.js/1.7.1/clipboard.min.js"></script>
<script src="<?php echo $cdnpublic?>toastr.js/latest/toastr.min.js"></script>
<script>
$(document).ready(function(){
	// 复制防红链接
	var clip = new Clipboard('#copy-btn');
	clip.on('success', function(){ layer.msg('复制成功！', {icon:1}); });
	clip.on('error', function(){ layer.msg('复制失败，请长按链接后手动复制', {icon:2}); });

	$("#recreate_url").click(function(){
		var b = $(this);
		if(b.attr("data-lock") === "true") return;
		b.attr("data-lock", "true");
		var d = layer.load(1, {shade:[0.1,'#fff']});
		$.get("ajax_user.php?act=create_url&force=1", function(a){
			layer.close(d);
			if(a.code == 0){
				layer.msg('生成链接成功');
				$("#copy-btn").html(a.url).attr('data-clipboard-text', a.url);
			}else{
				layer.alert(a.msg);
			}
			b.attr("data-lock", "false");
		}, 'json');
	});

	if(window.location.hash == '#chongzhi'){ $("#userjs").modal('show'); }

	// 账户统计：三个请求互不阻塞；接口异常时保留服务端已渲染的真实值，不再写死 0
	$.ajax({type:"GET", url:"ajax_user.php?act=msg", dataType:'json', success:function(b){
		if(b.code == 0){
			$("#today_income").html(b.income_today + '<small class="stat-unit">元</small>');
			if(b.count > 0){
				$("#tiaosu").text(b.count);
				$("#message_count").text(b.count).addClass('active');
				toastr.info('<a href="message.php" style="color:#3482FF;font-weight:bold;">您有<b>'+b.count+'</b>条新消息，请注意查收！</a>', '消息提醒');
			}else{
				$("#message_count").removeClass('active').hide();
			}
			if(b.count2 > 0){
				$("#work_count").text(b.count2).addClass('active');
				toastr.warning('<a href="workorder.php" style="color:#FFD166;font-weight:bold;">您有<b>'+b.count2+'</b>个工单已被管理员回复！</a>', '工单提醒');
			}else{
				$("#work_count").removeClass('active').hide();
			}
		}
	}});
	$.ajax({type:"GET", url:"ajax_user.php?act=get_consumption", dataType:'json', success:function(a){
		if(a.code == 0) $("#today_orders").html(a.total_consumption + '<small class="stat-unit">元</small>');
	}});
	$.ajax({type:"GET", url:"ajax_user.php?act=get_reg_days", dataType:'json', success:function(a){
		if(a.code == 0) $("#today_users").html(a.reg_days + '<small class="stat-unit">天</small>');
	}});
	$.ajax({type:"GET", url:"ajax_user.php?act=create_url", dataType:'json', success:function(a){
		if(a.code == 0) $("#copy-btn").html(a.url).attr('data-clipboard-text', a.url);
		else $("#copy-btn").html(a.msg);
	}});
});
</script>
</body>
</html>