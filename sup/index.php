<?php
$is_defend=true;
require __DIR__ . '/bootstrap.php';
if(!\sup\Auth::isLogin()) exit("<script language='javascript'>window.location.href='./login.php';</script>");
$sid = \sup\Auth::sid();

if(isset($_GET['mod']) && $_GET['mod']=='faka'){
	$fid = intval(isset($_GET['id']) ? $_GET['id'] : 0);
	$skey = preg_match('/^[a-zA-Z0-9_-]+$/', isset($_GET['skey']) ? $_GET['skey'] : '') ? $_GET['skey'] : '';
	exit("<script language='javascript'>window.location.href='../?mod=faka&id=" . $fid . "&skey=" . $skey . "';</script>");
}

$dash = \sup\Enhanced::dashboard($sid);
// 库存预警：供货商每天首次访问工作台时惰性扫描一次（不依赖服务器 cron）
\sup\Enhanced::maybeStockWarn($sid);
$title = '工作台概览';
include 'head.php';

$helloHour = (int)date('H');
$hello = $helloHour < 6 ? '夜深了' : ($helloHour < 11 ? '早上好' : ($helloHour < 14 ? '中午好' : ($helloHour < 18 ? '下午好' : '晚上好')));
?>
<style>
/* 数据工作台组件 */
.dash-hero{background:linear-gradient(120deg,#1e293b,#312e81);border-radius:16px;padding:22px 26px;color:#fff;display:flex;align-items:center;justify-content:space-between;gap:18px;margin-bottom:20px;flex-wrap:wrap;position:relative;overflow:hidden;}
.dash-hero:after{content:"";position:absolute;right:-40px;top:-60px;width:200px;height:200px;background:radial-gradient(circle,rgba(129,140,248,.35),transparent 70%);}
.dash-hero h2{margin:0;font-size:21px;font-weight:700;}
.dash-hero p{margin:6px 0 0;font-size:13px;color:#c7d2fe;}
.dash-hero .hero-badge{background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.18);border-radius:10px;padding:10px 16px;font-size:13px;display:flex;align-items:center;gap:9px;z-index:1;}
.dash-hero .hero-badge b{font-size:18px;}

.kpi-grid{display:grid;grid-template-columns:repeat(6,1fr);gap:14px;margin-bottom:20px;}
.kpi{background:var(--card);border:1px solid var(--line);border-radius:14px;padding:16px 16px 15px;box-shadow:var(--shadow-sm);position:relative;transition:transform .18s,box-shadow .18s;}
.kpi:hover{transform:translateY(-2px);box-shadow:var(--shadow);}
.kpi .k-ic{width:38px;height:38px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:17px;margin-bottom:12px;}
.kpi .k-val{font-size:22px;font-weight:750;color:var(--ink-900);line-height:1.2;}
.kpi .k-lab{font-size:12px;color:var(--txt-2);margin-top:4px;}
.kpi .k-tag{position:absolute;right:12px;top:14px;font-size:11px;}
.k-ic.indigo{background:#eef2ff;color:#4f46e5;} .k-ic.green{background:#ecfdf5;color:#16a34a;}
.k-ic.amber{background:#fffbeb;color:#d97706;} .k-ic.blue{background:#ecfeff;color:#0891b2;}
.k-ic.rose{background:#fff1f2;color:#e11d48;} .k-ic.slate{background:#f1f5f9;color:#475569;}

.warn-bar{background:#fff7ed;border:1px solid #fed7aa;border-radius:14px;padding:15px 18px;margin-bottom:20px;display:flex;align-items:flex-start;gap:12px;}
.warn-bar .wb-ic{color:#ea580c;font-size:19px;}
.warn-bar h4{margin:0 0 4px;font-size:14px;color:#9a3412;font-weight:700;}
.warn-bar .wb-list{font-size:13px;color:#9a3412;line-height:1.9;}
.warn-bar .wb-list span{display:inline-block;background:#ffedd5;border-radius:6px;padding:1px 9px;margin:2px 5px 0 0;}
.warn-bar a{color:#c2410c!important;font-weight:600;}

.dash-grid{display:grid;grid-template-columns:1.35fr 1fr;gap:18px;margin-bottom:18px;}
.dash-card{background:var(--card);border:1px solid var(--line);border-radius:14px;box-shadow:var(--shadow-sm);overflow:hidden;}
.dash-card .dc-hd{padding:14px 18px;border-bottom:1px solid var(--line);display:flex;align-items:center;justify-content:space-between;font-weight:600;color:var(--ink-700);}
.dash-card .dc-hd .more{font-size:12px;color:var(--brand)!important;font-weight:500;}
.dash-card .dc-bd{padding:8px 18px 14px;}

.quick-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;}
.quick{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:9px;padding:16px 8px;border-radius:12px;background:#f8fafc;border:1px solid var(--line);color:var(--ink-700)!important;font-size:13px;transition:all .18s;text-align:center;}
.quick:hover{background:var(--brand-050);border-color:var(--brand-300);color:var(--brand)!important;transform:translateY(-2px);}
.quick i{font-size:20px;color:var(--brand);}

.mini-table{width:100%;font-size:13px;border-collapse:collapse;}
.mini-table td{padding:9px 2px;border-bottom:1px solid var(--line);}
.mini-table tr:last-child td{border-bottom:none;}
.mini-table .m-amt{font-weight:600;}
.mini-table .m-time{color:var(--txt-2);font-size:12px;}
.empty-mini{text-align:center;color:var(--txt-2);padding:26px 0;font-size:13px;}
.pill{display:inline-block;padding:2px 9px;border-radius:20px;font-size:11px;font-weight:600;}
.pill.ok{background:#ecfdf5;color:#16a34a;} .pill.wait{background:#fffbeb;color:#d97706;} .pill.no{background:#f1f5f9;color:#64748b;}

@media(max-width:1199px){.kpi-grid{grid-template-columns:repeat(3,1fr);}}
@media(max-width:767px){.kpi-grid{grid-template-columns:repeat(2,1fr);gap:10px;}.dash-grid{grid-template-columns:1fr;}.quick-grid{grid-template-columns:repeat(2,1fr);}.dash-hero h2{font-size:18px;}.kpi .k-val{font-size:19px;}}
@media(max-width:400px){.kpi-grid{grid-template-columns:repeat(2,1fr);gap:8px;}.kpi{padding:12px;}.kpi .k-ic{width:32px;height:32px;font-size:15px;margin-bottom:8px;}}
</style>
<div class="wrapper">
  <div class="dash-hero">
    <div>
      <h2><?php echo $hello?>，<?php echo $nickname?> <i class="fa fa-smile-o" style="font-size:22px;vertical-align:middle;"></i></h2>
      <p>今天是 <?php echo date('Y年m月d日')?>，这里是你的供货经营概览。</p>
    </div>
    <div class="hero-badge">
      <i class="fa fa-shield"></i>
      <div>供货商 ID <b><?php echo $suprow['sid']?></b></div>
    </div>
  </div>

  <?php if($suprow['rmb']>4){
    if(strlen($suprow['pwd'])<6 || (is_numeric($suprow['pwd']) && strlen($suprow['pwd'])<=10) || $suprow['pwd']===$suprow['qq']){
  ?>
  <div class="alert alert-danger" style="border-radius:12px;">
    <i class="fa fa-exclamation-triangle"></i> <strong>安全提醒：</strong>你的密码过于简单，请勿使用纯数字或 QQ 号作为密码，以免造成资金损失！ <a href="uset.php?mod=user" class="apple-btn-primary" style="margin-left:8px;">立即修改</a>
  </div>
  <?php } elseif($suprow['user']===$suprow['pwd']){ ?>
  <div class="alert alert-danger" style="border-radius:12px;">
    <i class="fa fa-exclamation-triangle"></i> <strong>安全提醒：</strong>你的用户名与密码相同，极易被破解，请及时修改！ <a href="uset.php?mod=user" class="apple-btn-primary" style="margin-left:8px;">立即修改</a>
  </div>
  <?php }} ?>

  <!-- 库存预警 -->
  <?php if($dash['stock_warn']>0 && $dash['alert_count']>0){ ?>
  <div class="warn-bar">
    <div class="wb-ic"><i class="fa fa-exclamation-circle"></i></div>
    <div style="flex:1;">
      <h4>库存预警 · <?php echo $dash['alert_count']?> 个商品库存低于 <?php echo $dash['stock_warn']?> 件</h4>
      <div class="wb-list">
        <?php foreach($dash['stock_alerts'] as $a){ ?>
        <span><?php echo htmlspecialchars($a['name'])?> · 剩 <?php echo intval($a['leftcount'])?></span>
        <?php } ?>
      </div>
    </div>
    <a href="fakalist.php">去补货 <i class="fa fa-arrow-right"></i></a>
  </div>
  <?php } elseif($dash['stock_warn']==0){ ?>
  <div class="warn-bar" style="background:#f8fafc;border-color:var(--line);">
    <div class="wb-ic" style="color:#64748b;"><i class="fa fa-info-circle"></i></div>
    <div style="flex:1;color:var(--txt-2);font-size:13px;">尚未开启库存预警。设置库存低于多少件时提醒你，<a href="uset.php?mod=notify">现在去设置 <i class="fa fa-arrow-right"></i></a></div>
  </div>
  <?php } ?>

  <!-- KPI 卡片 -->
  <div class="kpi-grid">
    <div class="kpi"><div class="k-ic indigo"><i class="fa fa-money"></i></div><div class="k-val">¥<?php echo $dash['rmb']?></div><div class="k-lab">账户余额</div></div>
    <div class="kpi"><div class="k-ic green"><i class="fa fa-line-chart"></i></div><div class="k-val">¥<?php echo round($dash['income_today'],2)?></div><div class="k-lab">今日收益</div></div>
    <div class="kpi"><div class="k-ic blue"><i class="fa fa-calendar"></i></div><div class="k-val">¥<?php echo round($dash['income_lastday'],2)?></div><div class="k-lab">昨日收益</div></div>
    <div class="kpi"><div class="k-ic amber"><i class="fa fa-lock"></i></div><div class="k-val">¥<?php echo $dash['bond']?></div><div class="k-lab">保证金</div></div>
    <div class="kpi"><div class="k-ic slate"><i class="fa fa-shopping-bag"></i></div><div class="k-val"><?php echo $dash['onsale']?></div><div class="k-lab">在售商品</div><span class="k-tag pill <?php echo $dash['pending']>0?'wait':'ok'?>">待审 <?php echo $dash['pending']?></span></div>
    <div class="kpi"><div class="k-ic rose"><i class="fa fa-key"></i></div><div class="k-val"><?php echo $dash['stock']?></div><div class="k-lab">卡密库存</div><span class="k-tag" style="color:#64748b;">已售 <?php echo $dash['sold']?></span></div>
  </div>

  <div class="dash-grid">
    <!-- 最近资金流水 -->
    <div class="dash-card">
      <div class="dc-hd"><span><i class="fa fa-exchange"></i> 最近资金流水</span><a class="more" href="record.php">查看全部 <i class="fa fa-angle-right"></i></a></div>
      <div class="dc-bd">
        <?php if($dash['logs']){ ?>
        <table class="mini-table">
          <?php foreach($dash['logs'] as $lg){ $in = in_array($lg['action'],\sup\Money::INCOME); ?>
          <tr>
            <td style="width:70px;"><span class="pill <?php echo $in?'ok':'no'?>" style="background:<?php echo $in?'#ecfdf5':'#f1f5f9'?>;color:<?php echo $in?'#16a34a':'#64748b'?>;"><?php echo $lg['action']?></span></td>
            <td style="color:var(--txt-2);"><?php echo htmlspecialchars($lg['bz'])?></td>
            <td class="m-amt" style="text-align:right;color:<?php echo $in?'#16a34a':'#dc2626'?>;"><?php echo $in?'+':'-'?><?php echo $lg['point']?></td>
          </tr>
          <?php } ?>
        </table>
        <?php } else { ?><div class="empty-mini"><i class="fa fa-inbox"></i> 暂无流水记录</div><?php } ?>
      </div>
    </div>

    <!-- 提现进度 -->
    <div class="dash-card">
      <div class="dc-hd"><span><i class="fa fa-bank"></i> 提现进度</span><a class="more" href="tixian.php">去提现 <i class="fa fa-angle-right"></i></a></div>
      <div class="dc-bd">
        <?php if($dash['withdraw']){ ?>
        <table class="mini-table">
          <?php foreach($dash['withdraw'] as $w){
            $st = intval($w['status']);
            $label = $st==1?'已到账':($st==2?'已驳回':'审核中');
            $cls = $st==1?'ok':($st==2?'no':'wait');
          ?>
          <tr>
            <td>¥<?php echo $w['money']?></td>
            <td style="color:var(--txt-2);"><?php echo $w['addtime']?></td>
            <td style="text-align:right;"><span class="pill <?php echo $cls?>"><?php echo $label?></span></td>
          </tr>
          <?php } ?>
        </table>
        <?php } else { ?><div class="empty-mini"><i class="fa fa-inbox"></i> 暂无提现记录</div><?php } ?>
      </div>
    </div>
  </div>

  <!-- 快捷操作 -->
  <div class="dash-card" style="margin-bottom:18px;">
    <div class="dc-hd"><span><i class="fa fa-bolt"></i> 快捷操作</span></div>
    <div class="dc-bd" style="padding:16px 18px;">
      <div class="quick-grid">
        <a class="quick" href="shopedit.php?my=add"><i class="fa fa-plus-circle"></i>上架商品</a>
        <a class="quick" href="shoplist.php"><i class="fa fa-list"></i>商品管理</a>
        <a class="quick" href="fakalist.php"><i class="fa fa-credit-card"></i>卡密库存</a>
        <a class="quick" href="recharge.php"><i class="fa fa-plus"></i>账户充值</a>
        <a class="quick" href="tixian.php"><i class="fa fa-bank"></i>余额提现</a>
        <a class="quick" href="record.php"><i class="fa fa-list-alt"></i>收支明细</a>
        <a class="quick" href="message.php"><i class="fa fa-envelope"></i>站内消息<?php if($dash['unread']>0){?> <span class="pill wait"><?php echo $dash['unread']?></span><?php }?></a>
        <a class="quick" href="uset.php?mod=notify"><i class="fa fa-bell"></i>通知设置</a>
      </div>
    </div>
  </div>

  <!-- 系统公告 -->
  <div class="dash-card">
    <div class="dc-hd"><span><i class="fa fa-bullhorn"></i> 系统公告</span></div>
    <div class="dc-bd" style="padding:16px 18px;">
      <?php if(!empty($conf['sup_notice'])){ ?>
        <div style="line-height:1.7;color:var(--txt-2);font-size:13px;"><?php echo $conf['sup_notice']?></div>
      <?php }else{ ?>
        <div style="text-align:center;color:#94a3b8;padding:16px 0;"><i class="fa fa-info-circle" style="font-size:24px;display:block;margin-bottom:8px;"></i>暂无公告信息</div>
      <?php } ?>
    </div>
  </div>
</div>
<?php include './foot.php';?>
</body>
</html>
