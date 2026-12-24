<?php

include("../includes/common.php");

$title = '小杰云商城 - 管理控制中心';
include './head.php';

if ($islogin != 1) {
    exit("<script>window.location.href='./login.php';</script>");
}


$check_tables = $DB->getAll("SHOW TABLES LIKE 'shua_visit_%'");
$existing_tables = array_column($check_tables, 0);
if (!in_array('shua_visit_statistics', $existing_tables)) {
    $DB->query("CREATE TABLE `shua_visit_statistics` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `date` DATE NOT NULL UNIQUE,
        `visits` INT NOT NULL DEFAULT 0,
        `ip_count` INT NOT NULL DEFAULT 0,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}
if (!in_array('shua_visit_ips', $existing_tables)) {
    $DB->query("CREATE TABLE `shua_visit_ips` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `date` DATE NOT NULL,
        `ip` VARCHAR(45) NOT NULL,
        `url` VARCHAR(255) DEFAULT '-',
        `user_agent` TEXT,
        `region` VARCHAR(100) DEFAULT '未知地区',
        `visits` INT NOT NULL DEFAULT 1,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY `unique_ip_date` (`date`, `ip`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}


$today = date('Y-m-d');
$ip = x_real_ip();
$url = isset($_SERVER['REQUEST_URI']) ? htmlspecialchars($_SERVER['REQUEST_URI']) : '-';
$user_agent = isset($_SERVER['HTTP_USER_AGENT']) ? htmlspecialchars($_SERVER['HTTP_USER_AGENT']) : '-';

$DB->query("INSERT IGNORE INTO `shua_visit_statistics` (`date`, `visits`, `ip_count`) VALUES (:date, 1, 0)", [':date' => $today]);
$DB->query("UPDATE `shua_visit_statistics` SET `visits` = `visits` + 1 WHERE `date` = :date", [':date' => $today]);

$ip_exists = $DB->getRow("SELECT `id` FROM `shua_visit_ips` WHERE `date` = :date AND `ip` = :ip", [':date' => $today, ':ip' => $ip]);
if ($ip_exists) {
    $DB->query("UPDATE `shua_visit_ips` SET `visits` = `visits` + 1, `url` = :url, `user_agent` = :ua WHERE `date` = :date AND `ip` = :ip", 
        [':date' => $today, ':ip' => $ip, ':url' => $url, ':ua' => $user_agent]);
} else {
    $DB->query("INSERT INTO `shua_visit_ips` (`date`, `ip`, `url`, `user_agent`) VALUES (:date, :ip, :url, :ua)", 
        [':date' => $today, ':ip' => $ip, ':url' => $url, ':ua' => $user_agent]);
    $DB->query("UPDATE `shua_visit_statistics` SET `ip_count` = `ip_count` + 1 WHERE `date` = :date", [':date' => $today]);
}

$mysqlversion = $DB->getColumn("SELECT VERSION()");
$sec_msg = sec_check();
?>

<?php

$flotBase = isset($cdnpublic) ? $cdnpublic : ($siteurl . 'assets/cdn/');
?>
<!-- 引入 Flot 图表库（统一 CDN 源 + defer 异步，不再阻塞页面渲染） -->
<script defer src="<?php echo $flotBase?>flot/0.8.3/jquery.flot.min.js"></script>
<script defer src="<?php echo $flotBase?>flot/0.8.3/jquery.flot.resize.min.js"></script>
<script defer src="<?php echo $flotBase?>flot/0.8.3/jquery.flot.time.min.js"></script>
<script defer src="<?php echo $flotBase?>flot/0.8.3/jquery.flot.tooltip.min.js"></script>


<style>
/* 全新自研首页 UI（v2） */
:root{
  --xh-bg:#eef2f7; --xh-card:#ffffff; --xh-text:#263445; --xh-sub:#8592a3;
  --xh-line:#e6ecf3; --xh-shadow:0 4px 20px rgba(35,52,78,.07); --xh-shadow-h:0 8px 28px rgba(35,52,78,.13);
}
html[data-theme="dark"]{
  --xh-bg:#111827; --xh-card:#1b2738; --xh-text:#e5edf7; --xh-sub:#93a3b8;
  --xh-line:#2a3a4f; --xh-shadow:0 4px 20px rgba(0,0,0,.3); --xh-shadow-h:0 8px 28px rgba(0,0,0,.45);
}
.xh-page{padding:22px 26px 40px;max-width:1680px;margin:0 auto;background:var(--xh-bg);min-height:100vh;color:var(--xh-text)}
html[data-theme="dark"] .xh-page{color:var(--xh-text)}

/* 欢迎条 */
.xh-hero{position:relative;overflow:hidden;border-radius:16px;padding:22px 28px;margin-bottom:20px;color:#fff;
  background:linear-gradient(120deg,#4f46e5 0%,#2563eb 45%,#0891b2 100%);box-shadow:var(--xh-shadow)}
.xh-hero::after{content:"";position:absolute;right:-40px;top:-60px;width:220px;height:220px;border-radius:50%;background:rgba(255,255,255,.08)}
.xh-hero h2{margin:0 0 4px;font-size:20px;font-weight:700;letter-spacing:.5px}
.xh-hero p{margin:0;font-size:12.5px;opacity:.85}
.xh-hero .xh-hero-badge{position:absolute;right:26px;top:24px;z-index:2;font-size:12px;background:rgba(255,255,255,.18);padding:6px 14px;border-radius:20px}

/* 通用卡片 */
.xh-card{background:var(--xh-card);border:1px solid var(--xh-line);border-radius:14px;box-shadow:var(--xh-shadow);margin-bottom:18px;overflow:hidden}
.xh-card-hd{padding:13px 18px;border-bottom:1px solid var(--xh-line);display:flex;align-items:center;justify-content:space-between}
.xh-card-hd h3{margin:0;font-size:14px;font-weight:700;color:var(--xh-text);display:flex;align-items:center;gap:8px}
.xh-card-hd h3 i{color:#4f46e5;font-size:15px}
.xh-card-bd{padding:16px 18px}

/* 统计卡网格 */
.xh-stat-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:18px}
.xh-stat{background:var(--xh-card);border:1px solid var(--xh-line);border-radius:13px;padding:16px 16px 14px;box-shadow:var(--xh-shadow);
  display:flex;align-items:center;gap:13px;transition:transform .18s,box-shadow .18s;position:relative;overflow:hidden}
.xh-stat:hover{transform:translateY(-3px);box-shadow:var(--xh-shadow-h)}
.xh-stat .xh-ic{width:46px;height:46px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:20px;flex:0 0 46px}
.xh-stat .xh-meta{min-width:0}
.xh-stat .xh-label{font-size:12px;color:var(--xh-sub);white-space:nowrap}
.xh-stat .xh-num{font-size:23px;font-weight:800;line-height:1.25;margin-top:2px;color:var(--xh-text)}
.xh-stat .xh-sub{font-size:10.5px;color:var(--xh-sub);margin-top:1px}
.xh-ic.blue{background:#e8f0ff;color:#3b82f6}.xh-ic.orange{background:#fff1e6;color:#f97316}
.xh-ic.green{background:#e6f9f0;color:#10b981}.xh-ic.purple{background:#f0eaff;color:#8b5cf6}
.xh-ic.cyan{background:#e3f8fc;color:#06b6d4}.xh-ic.red{background:#fdecec;color:#ef4444}
.xh-ic.pink{background:#fce8f3;color:#db2777}
html[data-theme="dark"] .xh-ic{background:rgba(255,255,255,.08)}

/* 待办胶囊 */
.xh-todo{display:grid;grid-template-columns:repeat(5,1fr);gap:12px}
.xh-todo a{text-decoration:none}
.xh-todo-item{border-radius:12px;padding:12px 8px;text-align:center;background:var(--xh-card);border:1px solid var(--xh-line);
  border-top:3px solid var(--c,#94a3b8);transition:transform .18s,box-shadow .18s}
.xh-todo-item:hover{transform:translateY(-3px);box-shadow:var(--xh-shadow-h)}
.xh-todo-item .xh-ti-ic{font-size:19px;color:var(--c)}
.xh-todo-item .xh-ti-num{font-size:22px;font-weight:800;color:var(--c);margin:3px 0}
.xh-todo-item .xh-ti-num.zero{color:var(--xh-sub)}
.xh-todo-item .xh-ti-label{font-size:11.5px;color:var(--xh-sub)}

/* 支付通道状态 */
.xh-pay{padding:14px 18px;display:flex;flex-wrap:wrap;gap:10px 22px;font-size:12.5px}
.xh-pay .xh-pay-it{display:flex;align-items:center;gap:6px}

/* 主布局 */
.xh-main{display:grid;grid-template-columns:minmax(0,1.7fr) minmax(300px,1fr);gap:18px}
.xh-tabs{display:flex;gap:4px;background:var(--xh-bg);padding:3px;border-radius:8px}
.xh-tabs button{border:0;background:transparent;color:var(--xh-sub);padding:5px 13px;font-size:12px;border-radius:6px;cursor:pointer;transition:.15s}
.xh-tabs button.active{background:var(--xh-card);color:#4f46e5;font-weight:700;box-shadow:0 1px 4px rgba(0,0,0,.08)}
html[data-theme="dark"] .xh-tabs button.active{background:#2a3a4f;color:#a5b4fc}

/* 信息列表 */
.xh-info{width:100%;font-size:12.5px;border-collapse:collapse}
.xh-info td{padding:7px 4px;border-bottom:1px solid var(--xh-line)}
.xh-info tr:last-child td{border-bottom:0}
.xh-info td:first-child{color:var(--xh-sub);width:88px}
.xh-subgrid{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.xh-subbox{text-align:center;padding:12px 6px;border-radius:10px;background:var(--xh-bg);cursor:pointer;transition:.15s}
.xh-subbox:hover{transform:translateY(-2px)}
.xh-subbox i{font-size:17px}.xh-subbox .n{font-size:19px;font-weight:800;margin:4px 0;color:var(--xh-text)}
.xh-subbox .t{font-size:11px;color:var(--xh-sub)}
.xh-sec{font-size:12.5px;padding:4px 0}
.xh-sec>div,.xh-sec>ul>li{padding:8px 0;border-bottom:1px solid var(--xh-line);display:flex;align-items:flex-start;gap:8px;line-height:1.55}
.xh-sec>div:last-child,.xh-sec>ul>li:last-child{border-bottom:0}
.xh-sec ul{list-style:none;margin:0;padding:0}
.xh-sec li.list-group-item{background:none;border:0;border-bottom:1px solid var(--xh-line);color:var(--xh-text)}
.xh-sec li.list-group-item .btn-sm{display:inline-block;padding:1px 6px;border-radius:4px;font-size:11px;font-weight:700;vertical-align:1px}
.xh-sec li.list-group-item .btn-danger{background:#fee2e2;color:#b91c1c}
.xh-sec li.list-group-item .btn-warning{background:#fef3c7;color:#92400e}
.xh-sec li.list-group-item a{color:#2563eb;text-decoration:none;font-weight:600}
.xh-sec .sec-item,.xh-sec .sec-status{display:flex;align-items:flex-start;gap:8px;padding:8px 0;line-height:1.55}
.xh-sec .sec-item>i,.xh-sec .sec-status>i{flex:0 0 16px;text-align:center;margin-top:2px}
.xh-sec .sec-item>span,.xh-sec .sec-status>span{flex:1;min-width:0}
.xh-sec .sec-item a{font-weight:600;text-decoration:none}
/* 更新检查状态行：结果不同用不同色，避免"已检查完成"与实际失败自相矛盾 */
.sec-status.checking{color:var(--xh-sub)}
.sec-status.ok{color:#059669}
.sec-status.hasupdate{color:#b45309}
.sec-status.fail{color:#b45309}
/* 结果条目配色 */
.xh-sec .sec-item.success{color:#059669}
.xh-sec .sec-item.success>i{color:#059669}
.xh-sec .sec-item.warning{color:#b45309}
.xh-sec .sec-item.warning>i{color:#d97706}
.xh-sec .sec-item.warning a{color:#92400e}
.xh-sec .sec-item.info a{color:#2563eb}
.xh-work{cursor:pointer}
.xh-work .n{font-size:28px;font-weight:800;color:#ef4444}

/* 错误提示 / 加载 */
.xh-loading{text-align:center;padding:40px;color:var(--xh-sub)}

/* 访问详情弹窗（保留原样式精简版） */
#visitDetailModal .modal-dialog{width:90%;max-width:1400px}
#visitDetailModal .modal-content{border-radius:12px;border:none}
#visitDetailModal .modal-header{padding:15px 20px;border-bottom:1px solid #e2e8f0;position:relative}
#visitDetailModal .modal-header h4{margin:0;font-size:16px;font-weight:700}
#visitDetailModal .modal-header .close{position:absolute;right:16px;top:12px;font-size:24px;opacity:.5}
#visitDetailModal .modal-body{padding:16px 20px;max-height:70vh;overflow:auto}
#visitDetailModal .table th{background:#f8fafc;font-weight:600;font-size:13px;color:#64748b}
html[data-theme="dark"] #visitDetailModal .table th{background:#1b2838!important;color:#cbd5e1!important}
#visitDetailModal .table td{padding:10px 12px;font-size:13px}
@media(min-width:1400px){#visitDetailModal .modal-dialog{max-width:1600px}}
@media(max-width:767px){
  .xh-page{padding:14px}
  .xh-stat-grid{grid-template-columns:repeat(2,1fr)}
  .xh-todo{grid-template-columns:repeat(3,1fr)}
  .xh-main{grid-template-columns:1fr}
  #visitDetailModal .modal-dialog{width:auto;margin:10px;max-width:none}
}
</style>
<?php
// 首页待办聚合（独立口径）
$todoRefund   = intval($DB->getColumn("SELECT COUNT(*) FROM pre_refund_requests WHERE status=0"));
$todoSupply   = intval($DB->getColumn("SELECT COUNT(*) FROM pre_tools WHERE active=2"));
$todoCloud    = intval($DB->getColumn("SELECT COUNT(*) FROM pre_workorder WHERE ts=1 AND status IN (0,1)"));
$todoStock    = 0;
$stockRows = $DB->getAll("SELECT `tid` FROM `pre_tools` WHERE `active`=1 AND `close`=0 AND `is_curl`=4");
foreach ($stockRows as $sr) {
    $n = intval($DB->getColumn("SELECT COUNT(*) FROM `pre_faka` WHERE `orderid`=0 AND `tid`=:tid", [':tid'=>$sr['tid']]));
    if ($n < 1) $todoStock++;
}
$todoPayAbnormal = intval($DB->getColumn("SELECT COUNT(*) FROM pre_pay_health WHERE status<>1"));
$todoTotal = $todoRefund + $todoSupply + $todoCloud + $todoStock + $todoPayAbnormal;
$todoItems = array(
    array('refund_audit.php','fa-undo','待审核退款',$todoRefund,'#ef4444'),
    array('supshoplist.php','fa-shopping-basket','待审核供货',$todoSupply,'#f97316'),
    array('workorder2.php','fa-cloud-download','网盘失效',$todoCloud,'#8b5cf6'),
    array('stock_notice.php','fa-exclamation-triangle','库存告急',$todoStock,'#eab308'),
    array('payhealth.php','fa-heartbeat','支付异常',$todoPayAbnormal,'#dc2626'),
);
?>
<div class="xh-page">

    <div class="xh-hero">
        <h2><i class="fa fa-tachometer" style="margin-right:8px"></i>管理控制中心</h2>
        <p>欢迎回来，今天是 <?php echo date('Y年m月d日'); ?></p>
        <span class="xh-hero-badge" id="serverTime"><?php echo date('H:i:s'); ?></span>
    </div>

    <!-- 待办聚合 -->
    <div class="xh-card">
        <div class="xh-card-hd">
            <h3><i class="fa fa-tasks"></i> 今日待办
                <?php if($todoTotal>0): ?><span class="label label-danger" style="margin-left:4px"><?php echo $todoTotal ?> 项待处理</span>
                <?php else: ?><span class="label label-success" style="margin-left:4px">全部处理完毕</span><?php endif; ?>
            </h3>
            <small class="text-muted">点击卡片进入处理页</small>
        </div>
        <div class="xh-card-bd">
            <div class="xh-todo">
                <?php foreach($todoItems as $t): ?>
                <a href="<?php echo $t[0] ?>"><div class="xh-todo-item" style="--c:<?php echo $t[4] ?>">
                    <div class="xh-ti-ic"><i class="fa <?php echo $t[1] ?>"></i></div>
                    <div class="xh-ti-num <?php echo $t[3]==0?'zero':'' ?>"><?php echo $t[3] ?></div>
                    <div class="xh-ti-label"><?php echo $t[2] ?></div>
                </div></a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- 经营概览 -->
    <div class="xh-stat-grid">
        <div class="xh-stat"><div class="xh-ic blue"><i class="fa fa-list-ol"></i></div><div class="xh-meta"><div class="xh-label">订单总数</div><div class="xh-num" id="count1">0</div></div></div>
        <div class="xh-stat"><div class="xh-ic orange"><i class="fa fa-hourglass-half"></i></div><div class="xh-meta"><div class="xh-label">待处理订单</div><div class="xh-num" id="count3" style="color:#f97316">0</div></div></div>
        <div class="xh-stat"><div class="xh-ic green"><i class="fa fa-calendar-check-o"></i></div><div class="xh-meta"><div class="xh-label">今日订单</div><div class="xh-num" id="count4" style="color:#10b981">0</div></div></div>
        <div class="xh-stat"><div class="xh-ic purple"><i class="fa fa-line-chart"></i></div><div class="xh-meta"><div class="xh-label">今日交易额</div><div class="xh-num" id="count5">0</div><div class="xh-sub">QQ/微信/支付宝</div></div></div>
        <div class="xh-stat"><div class="xh-ic green"><i class="fa fa-money"></i></div><div class="xh-meta"><div class="xh-label">今日收益</div><div class="xh-num" id="count15" style="color:#10b981">0</div></div></div>
        <div class="xh-stat"><div class="xh-ic pink"><i class="fa fa-history"></i></div><div class="xh-meta"><div class="xh-label">昨日收益</div><div class="xh-num" id="count16">0</div></div></div>
        <div class="xh-stat"><div class="xh-ic cyan"><i class="fa fa-eye"></i></div><div class="xh-meta"><div class="xh-label">今日访问量</div><div class="xh-num" id="visit_today" style="color:#06b6d4">0</div></div></div>
        <div class="xh-stat"><div class="xh-ic purple"><i class="fa fa-users"></i></div><div class="xh-meta"><div class="xh-label">独立访客</div><div class="xh-num" id="ip_today" style="color:#8b5cf6">0</div></div></div>
    </div>

    <!-- 支付通道状态 -->
    <div class="xh-card">
        <div class="xh-card-hd"><h3><i class="fa fa-heartbeat"></i> 支付通道状态</h3>
            <a href="payhealth.php" class="btn btn-default btn-sm"><i class="fa fa-heartbeat"></i> 健康巡检</a>
        </div>
        <div class="xh-pay">
            <?php
            $payRows = $DB->getAll("SELECT c.name, h.status FROM pre_pay_channel c LEFT JOIN (SELECT channel_id,status FROM pre_pay_health WHERE id IN (SELECT MAX(id) FROM pre_pay_health GROUP BY channel_id)) h ON h.channel_id=c.id WHERE c.appswitch=1 LIMIT 8");
            if(empty($payRows)): ?><span class="text-muted" style="font-size:12.5px">暂无启用的支付通道</span>
            <?php else: foreach($payRows as $pr): $ok=intval($pr['status'])===1; ?>
            <span class="xh-pay-it"><i class="fa <?php echo $ok?'fa-check-circle text-success':'fa-times-circle text-danger' ?>"></i>
                <?php echo htmlspecialchars($pr['name']) ?>
                <span class="label <?php echo $ok?'label-success':'label-danger' ?>"><?php echo $ok?'正常':'异常' ?></span>
            </span>
            <?php endforeach; endif; ?>
        </div>
    </div>

    <div class="xh-main">
        <div>
            <!-- 交易图表 -->
            <div class="xh-card">
                <div class="xh-card-hd">
                    <h3><i class="fa fa-area-chart"></i> 一周交易数据分析</h3>
                    <div class="xh-tabs">
                        <button class="tab-btn active" onclick="switchChart('mixed', this)">混合</button>
                        <button class="tab-btn" onclick="switchChart('line', this)">趋势</button>
                        <button class="tab-btn" onclick="switchChart('bar', this)">柱状</button>
                    </div>
                </div>
                <div class="xh-card-bd">
                    <div id="mainChart" style="height:300px;width:100%"></div>
                    <div id="loadErrorTip" style="display:none;text-align:center;padding:10px;color:#ef4444;font-size:12.5px"></div>
                    <div style="display:flex;justify-content:space-around;padding-top:14px;border-top:1px solid var(--xh-line);margin-top:8px">
                        <div style="text-center"><div style="color:#12b7f5;font-size:17px"><i class="fa fa-qq"></i></div><div id="count12" style="font-weight:700;font-size:15px">0</div><div style="font-size:11px;color:var(--xh-sub)">QQ钱包</div></div>
                        <div style="text-center"><div style="color:#07c160;font-size:17px"><i class="fa fa-weixin"></i></div><div id="count13" style="font-weight:700;font-size:15px">0</div><div style="font-size:11px;color:var(--xh-sub)">微信支付</div></div>
                        <div style="text-center"><div style="color:#1677ff;font-size:17px"><i class="fa fa-credit-card"></i></div><div id="count14" style="font-weight:700;font-size:15px">0</div><div style="font-size:11px;color:var(--xh-sub)">支付宝</div></div>
                    </div>
                </div>
            </div>

            <div class="xh-card" id="visitChartContainer" style="display:none">
                <div class="xh-card-hd"><h3><i class="fa fa-line-chart" style="color:#10b981"></i> 一周访问统计</h3>
                    <button class="btn btn-primary btn-sm" onclick="$('#visitDetailModal').modal('show')"><i class="fa fa-eye"></i> 详细查看</button>
                </div>
                <div class="xh-card-bd"><div id="visitChart" style="height:240px;width:100%"></div></div>
            </div>
        </div>

        <div>
            <div class="xh-card">
                <div class="xh-card-hd"><h3><i class="fa fa-server"></i> 系统信息</h3></div>
                <div class="xh-card-bd">
                    <table class="xh-info">
                        <tr><td><i class="fa fa-cube"></i> 系统名称</td><td>小杰云商城</td></tr>
                        <tr><td><i class="fa fa-qq"></i> 客服QQ</td><td>2059519455</td></tr>
                        <tr><td><i class="fa fa-users"></i> 官方群</td><td><a href="https://qm.qq.com/q/5rgQkCEzio" target="_blank">点击加入 <i class="fa fa-external-link"></i></a></td></tr>
                        <tr><td><i class="fa fa-code"></i> PHP版本</td><td><?php echo phpversion() ?></td></tr>
                        <tr><td><i class="fa fa-database"></i> MySQL</td><td><?php echo $mysqlversion ?></td></tr>
                    </table>
                </div>
            </div>

            <div class="xh-card">
                <div class="xh-card-hd"><h3><i class="fa fa-sitemap"></i> 分站统计</h3></div>
                <div class="xh-card-bd">
                    <div class="xh-subgrid">
                        <div class="xh-subbox"><div style="color:#3b82f6"><i class="fa fa-users"></i></div><div class="n" id="count6">0</div><div class="t">分站/用户</div></div>
                        <div class="xh-subbox"><div style="color:#10b981"><i class="fa fa-plus-circle"></i></div><div class="n" id="count7">0</div><div class="t">今日新开</div></div>
                        <div class="xh-subbox"><div style="color:#f97316"><i class="fa fa-percent"></i></div><div class="n" id="count8">0</div><div class="t">今日提成</div></div>
                        <div class="xh-subbox" onclick="location.href='tixian.php'"><div style="color:#ef4444"><i class="fa fa-exchange"></i></div><div class="n" id="count11" style="color:#ef4444">0</div><div class="t">待处理提现</div></div>
                    </div>
                </div>
            </div>

            <div class="xh-card">
                <div class="xh-card-hd"><h3><i class="fa fa-shield"></i> 安全中心</h3></div>
                <div class="xh-card-bd xh-sec">
                    <div id="updatemsg" class="sec-status checking"><i class="fa fa-refresh fa-spin"></i><span>正在检查更新...</span></div>
                    <?php if (count($sec_msg) > 0) { ?>
                    <ul class="sec-checklist"><?php foreach ($sec_msg as $row) { echo $row; } ?></ul>
                    <?php } else { ?>
                    <div class="sec-item success"><i class="fa fa-check-circle"></i><span>本地安全项检查通过，未发现安全隐患</span></div>
                    <?php } ?>
                    <div id="secList" style="display:contents"></div>
                </div>
            </div>

            <div class="xh-card xh-work" onclick="location.href='workorder.php'">
                <div class="xh-card-hd"><h3><i class="fa fa-bell-o"></i> 待处理工单</h3></div>
                <div class="xh-card-bd"><span class="n" id="count17">0</span> <span style="color:#ef4444;font-size:13px">点击查看 <i class="fa fa-arrow-right"></i></span></div>
            </div>
        </div>
    </div>

</div>
<div class="modal fade" id="visitDetailModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h4>
                    <i class="fa fa-list-alt" style="color: #3b82f6; margin-right: 8px;"></i>
                    访问详情
                </h4>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body" style="padding: 0; max-height: 60vh; overflow-y: auto;">
                <div id="visitDetailLoading" style="padding: 40px; text-align: center;">
                    <i class="fa fa-spinner fa-spin fa-2x" style="color: #3b82f6;"></i>
                    <p style="margin-top: 12px; color: #64748b;">加载中...</p>
                </div>
                <div id="visitDetailContent" style="display: none;">
                    <div class="table-responsive">
                        <table class="table table-hover" style="margin: 0;">
                            <thead>
                                <tr>
                                    <th>IP地址</th>
                                    <th>访问URL</th>
                                    <th>地区</th>
                                    <th>时间</th>
                                    <th>次数</th>
                                    <th>浏览器</th>
                                </tr>
                            </thead>
                            <tbody id="visitDetailTable"></tbody>
                        </table>
                    </div>
                    <div style="padding: 16px; border-top: 1px solid #e2e8f0; display: flex; justify-content: center;">
                        <ul class="pagination" id="visitDetailPagination" style="margin: 0;"></ul>
                    </div>
                </div>
                <div id="visitDetailEmpty" style="display: none; padding: 40px; text-align: center; color: #64748b;">
                    <i class="fa fa-inbox fa-3x" style="margin-bottom: 16px; opacity: 0.3;"></i>
                    <p>暂无访问记录</p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
var mainPlot = null;
var visitPlot = null;
var globalData = {};
var loadRetry = 0;   // 首页数据加载重试次数（配合 error 回调的失败提示）

$(document).ready(function() {
    loadAllData();
    setInterval(updateServerTime, 1000);
});

function updateServerTime() {
    var now = new Date();
    var timeStr = now.getHours().toString().padStart(2, '0') + ':' + 
                  now.getMinutes().toString().padStart(2, '0') + ':' + 
                  now.getSeconds().toString().padStart(2, '0');
    $('#serverTime').text(timeStr);
}

function loadAllData() {
    $('#count1, #count3, #count4, #count5, #count6, #count7, #count8, #count11, #count12, #count13, #count14, #count15, #count16, #count17, #visit_today, #ip_today').text('加载中...');
    
    $.ajax({
        type: "GET",
        url: "ajax.php?act=getcount",
        dataType: 'json',
        timeout: 15000,
        success: function(data) {
            globalData = data;
            
            animateValue('count1', data.count1 || 0);
            animateValue('count3', data.count3 || 0);
            animateValue('count4', data.count4 || 0);
            animateValue('count5', data.count5 || 0);
            animateValue('count6', data.count6 || 0);
            animateValue('count7', data.count7 || 0);
            animateValue('count8', data.count8 || 0);
            animateValue('count11', data.count11 || 0);
            animateValue('count12', data.count12 || 0);
            animateValue('count13', data.count13 || 0);
            animateValue('count14', data.count14 || 0);
            animateValue('count15', data.count15 || 0);
            animateValue('count16', data.count16 || 0);
            animateValue('count17', data.count17 || 0);
            
            if(data.visit_today !== undefined) {
                animateValue('visit_today', data.visit_today);
                animateValue('ip_today', data.ip_today);
            } else {
                $('#visit_today').text('0');
                $('#ip_today').text('0');
            }
            
            setTimeout(function() {
                initMainChart(data);
                if(data.visit_chart && data.visit_chart.visits && data.visit_chart.visits.length > 0) {
                    $('#visitChartContainer').show();
                    initVisitChart(data);
                } else {
                    $('#visitChartContainer').hide();
                }
            }, 300);
        },
        error: function(xhr, status) {
            loadRetry++;
            if(loadRetry <= 3) {
                setTimeout(loadAllData, 3000);
                return;
            }
            var msg = (status === 'timeout') ? '数据加载超时' : '数据加载失败';
            $('#count1, #count3, #count4, #count5, #count6, #count7, #count8, #count11, #count12, #count13, #count14, #count15, #count16, #count17, #visit_today, #ip_today').text('--');
            $('#loadErrorTip').remove();
            $('body').append('<div id="loadErrorTip" style="position:fixed;left:0;right:0;bottom:0;z-index:9999;background:#fee2e2;color:#991b1b;padding:12px 15px;font-size:13px;text-align:center;box-shadow:0 -2px 8px rgba(0,0,0,.1);">' +
                msg + '：首页统计数据接口响应过慢或出错（已重试 3 次）。请检查订单表数据量与数据库负载，' +
                '<a href="javascript:void(0)" onclick="loadRetry=0;loadAllData();" style="color:#991b1b;text-decoration:underline;">点此重试</a>' +
                '<a href="javascript:void(0)" onclick="$(\'#loadErrorTip\').remove();" style="margin-left:15px;color:#991b1b;">关闭</a></div>');
        }
    });

    checkUpdate();
}

function animateValue(id, value) {
    var $el = $('#' + id);
    var current = 0;
    var increment = Math.ceil(value / 20);
    var timer = setInterval(function() {
        current += increment;
        if (current >= value) {
            current = value;
            clearInterval(timer);
        }
        $el.text(current);
    }, 30);
}

function checkUpdate() {
    var $msg = $('#updatemsg');
    $msg.attr('class', 'sec-status checking').html('<i class="fa fa-refresh fa-spin"></i><span>正在检查更新...</span>');

    // 接入系统更新功能的真实检查接口（与 update.php「检查更新」同源）
    $.ajax({
        type: "POST",
        url: "update_api.php",
        data: {act: 'check'},
        dataType: 'json',
        timeout: 15000,
        success: function(res) {
            var html = '';
            if(res.code === 0 && res.data && res.data.has_update) {
                var d = res.data;
                var pkg = d.direct_package || d.regular_package || {};
                var ver = pkg.new_version || pkg.edition || '';
                var label = d.update_type === 'direct_auto' ? '定向更新包' : '新版本';
                $msg.attr('class', 'sec-status hasupdate').html('<i class="fa fa-arrow-circle-up"></i><span>发现新版本，建议尽快更新</span>');
                html = '<div class="sec-item warning">' +
                       '<i class="fa fa-exclamation-circle"></i>' +
                       '<span>发现' + label + (ver ? ' V' + ver : '') +
                       '，<a href="update.php">立即更新</a></span>' +
                       '</div>';
            } else if(res.code === 0) {
                var lv = (res.data && res.data.local_ver) ? ' V' + res.data.local_ver : '';
                $msg.attr('class', 'sec-status ok').html('<i class="fa fa-check-circle"></i><span>更新检查正常</span>');
                html = '<div class="sec-item success">' +
                       '<i class="fa fa-check-circle"></i>' +
                       '<span>当前已是最新版本' + lv + '</span>' +
                       '</div>';
            } else {
                // 远程服务临时不可用（如 530/502）时给出友好提示，技术细节放 title 里
                var detail = res.msg || '未知错误';
                var netFail = /HTTP\s*5\d\d|530|502|连接失败|SSL|超时|timeout/i.test(detail);
                $msg.attr('class', 'sec-status fail').html('<i class="fa fa-wifi"></i><span>更新检查未完成</span>');
                html = '<div class="sec-item warning">' +
                       '<i class="fa fa-exclamation-triangle"></i>' +
                       '<span title="' + String(detail).replace(/"/g, '&quot;') + '">' +
                       (netFail ? '更新服务器暂不可达，检查未完成，请稍后重试' : '检查失败：' + detail) +
                       ' <a href="update.php">前往更新中心</a></span>' +
                       '</div>';
            }
            $('#secList').html(html);
        },
        error: function() {
            $msg.attr('class', 'sec-status fail').html('<i class="fa fa-wifi"></i><span>更新检查未完成</span>');
            $('#secList').html('<div class="sec-item warning">' +
                   '<i class="fa fa-exclamation-triangle"></i>' +
                   '<span>更新服务器连接失败，检查未完成，<a href="update.php">前往更新中心</a>重试</span>' +
                   '</div>');
        }
    });
}

function initMainChart(data) {
    var container = $("#mainChart");
    if (container.length === 0 || !data.chart) {
        container.html('<div style="text-align: center; padding: 50px; color: #94a3b8;">暂无交易数据</div>');
        return;
    }

    // 配 defer 加载：flot 尚未到位时先等待，避免误判成"图表加载失败"。
    // 加 25 次上限（约 5 秒），防止 CDN 彻底不可达时无限重试拖垮浏览器。
    data.__flotWait = (data.__flotWait || 0) + 1;
    if (typeof $.plot !== 'function') {
        if (data.__flotWait <= 25) {
            setTimeout(function() { initMainChart(data); }, 200);
        } else {
            container.html('<div style="text-align:center;padding:50px;color:#94a3b8;">图表组件加载失败（可能为网络问题），统计数据不受影响</div>');
        }
        return;
    }
    
    var hasData = (data.chart.orders && data.chart.orders.length > 0) || 
                  (data.chart.money && data.chart.money.length > 0);
                  
    if (!hasData) {
        container.html('<div style="text-align: center; padding: 50px; color: #94a3b8;">暂无交易数据</div>');
        return;
    }
    
    if (container.width() === 0 || container.height() === 0) {
        setTimeout(function() { initMainChart(data); }, 200);
        return;
    }
    
    try {
        var options = {
            colors: ['#3b82f6', '#10b981'],
            series: {
                shadowSize: 0,
                lines: { show: true, fill: true, fillColor: { colors: [{ opacity: 0.2 }, { opacity: 0.05 }] }, lineWidth: 3 },
                points: { show: true, radius: 5, lineWidth: 2, fill: true, fillColor: "#ffffff" }
            },
            grid: { hoverable: true, clickable: true, borderWidth: 0, backgroundColor: 'transparent', margin: 10 },
            xaxis: { mode: "categories", tickLength: 0, font: { color: '#64748b', size: 11 } },
            yaxis: { font: { color: '#64748b', size: 11 } },
            legend: { show: true, position: "nw", backgroundOpacity: 0, margin: [-10, 0] },
            tooltip: true,
            tooltipOpts: {
                content: function(label, xval, yval) {
                    var unit = (label === '交易量') ? '¥' : '';
                    return label + "：" + unit + yval;
                },
                defaultTheme: false
            }
        };
        
        var chartData = [
            { label: "订单量", data: data.chart.orders || [] },
            { label: "交易量", data: data.chart.money || [], yaxis: 2 }
        ];
        
        mainPlot = $.plot(container, chartData, options);
    } catch(e) {
        container.html('<div style="text-align: center; padding: 50px; color: #ef4444;">图表加载失败</div>');
    }
}

function initVisitChart(data) {
    var container = $("#visitChart");
    if (container.length === 0 || !data.visit_chart) return;

    // 同上：等 flot 加载完成再绘制，同样限制重试次数
    data.__flotWait = (data.__flotWait || 0) + 1;
    if (typeof $.plot !== 'function') {
        if (data.__flotWait <= 25) {
            setTimeout(function() { initVisitChart(data); }, 200);
        }
        return;
    }

    if (container.width() === 0 || container.height() === 0) {
        setTimeout(function() { initVisitChart(data); }, 200);
        return;
    }
    
    try {
        var options = {
            colors: ['#06b6d4', '#8b5cf6'],
            series: {
                shadowSize: 0,
                lines: { show: true, fill: true, fillColor: { colors: [{ opacity: 0.2 }, { opacity: 0.05 }] }, lineWidth: 3 },
                points: { show: true, radius: 4, lineWidth: 2, fill: true, fillColor: "#ffffff" }
            },
            grid: { hoverable: true, borderWidth: 0, backgroundColor: 'transparent' },
            xaxis: { mode: "categories", tickLength: 0, font: { color: '#64748b', size: 11 } },
            yaxis: { font: { color: '#64748b', size: 11 } },
            legend: { show: true, position: "nw", backgroundOpacity: 0 }
        };
        
        var visitData = [
            { label: "访问量", data: data.visit_chart.visits || [] },
            { label: "独立IP", data: data.visit_chart.ips || [] }
        ];
        
        visitPlot = $.plot(container, visitData, options);
    } catch(e) {}
}

function switchChart(type, btn) {
    $('.tab-btn').removeClass('active');
    $(btn).addClass('active');
    
    if (!mainPlot || !globalData.chart) return;
    
    var data = globalData.chart;
    var newData = [];
    
    if (type === 'mixed') {
        newData = [
            { label: "订单量", data: data.orders, lines: { show: true, fill: true, lineWidth: 3 }, points: { show: true, radius: 5 } },
            { label: "交易量", data: data.money, lines: { show: true, fill: true, lineWidth: 3 }, points: { show: true, radius: 5 }, yaxis: 2 }
        ];
    } else if (type === 'line') {
        newData = [
            { label: "订单量", data: data.orders, lines: { show: true, fill: false, lineWidth: 3 }, points: { show: true, radius: 6 } },
            { label: "交易量", data: data.money, lines: { show: true, fill: false, lineWidth: 3 }, points: { show: true, radius: 6 }, yaxis: 2 }
        ];
    } else if (type === 'bar') {
        newData = [
            { label: "订单量", data: data.orders, bars: { show: true, barWidth: 0.3, align: "center", fillColor: '#3b82f6' } },
            { label: "交易量", data: data.money, bars: { show: true, barWidth: 0.3, align: "center", fillColor: '#10b981' }, yaxis: 2 }
        ];
    }
    
    mainPlot.setData(newData);
    mainPlot.setupGrid();
    mainPlot.draw();
}

$('#visitDetailModal').on('show.bs.modal', function() {
    loadVisitDetails(1);
});

function loadVisitDetails(page) {
    $('#visitDetailLoading').show();
    $('#visitDetailContent').hide();
    $('#visitDetailEmpty').hide();
    
    $.ajax({
        url: 'ajax.php?act=get_visit_details',
        data: { page: page, pageSize: 15 },
        timeout: 10000,
        success: function(res) {
            $('#visitDetailLoading').hide();
            
            if (res.code === 0 && res.visits && res.visits.length > 0) {
                var html = '';
                $.each(res.visits, function(i, v) {
                    html += '<tr>' +
                        '<td><span style="background: #eff6ff; color: #3b82f6; padding: 2px 8px; border-radius: 4px; font-size: 12px; font-family: monospace;">' + v.ip + '</span></td>' +
                        '<td style="max-width: 200px; overflow: hidden; text-overflow: ellipsis;" title="' + v.url + '">' + v.url + '</td>' +
                        '<td>' + v.region + '</td>' +
                        '<td>' + v.visit_time + '</td>' +
                        '<td style="font-weight: 600;">' + v.visits + '</td>' +
                        '<td style="font-size: 12px; color: #64748b;" class="text-break">' + v.user_agent + '</td>' +
                        '</tr>';
                });
                $('#visitDetailTable').html(html);
                $('#visitDetailContent').show();
                
                var totalPages = Math.ceil(res.total / 15);
                var phtml = '';
                for(var i=1; i<=totalPages; i++) {
                    phtml += '<li class="' + (i==page?'active':'') + '"><a href="#" onclick="loadVisitDetails(' + i + '); return false;">' + i + '</a></li>';
                }
                $('#visitDetailPagination').html(phtml);
            } else {
                $('#visitDetailEmpty').show();
            }
        },
        error: function() {
            $('#visitDetailLoading').hide();
            $('#visitDetailEmpty').html('<i class="fa fa-exclamation-triangle fa-2x" style="color: #ef4444; margin-bottom: 8px;"></i><br>加载失败').show();
        }
    });
}
</script>
