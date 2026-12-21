<?php
include './includes/common.php';

$pageSize = 15;
$currentPage = intval($_GET['page'] ?? 1);
$offset = ($currentPage - 1) * $pageSize;

// 超快分页查询
$logSql = "SELECT content, date FROM pre_toollogs ORDER BY date DESC LIMIT {$offset}, {$pageSize}";
$logRs = $DB->query($logSql);
$groupedLogs = [];
if ($logRs) {
    while ($res = $logRs->fetch()) {
        $dateKey = date('Y-m-d', strtotime($res['date']) ?: time());
        $groupedLogs[$dateKey][] = $res;
    }
    krsort($groupedLogs);
}

$totalCount = 0;
if (!isset($_GET['ajax'])) {
    $totalRs = $DB->query("SELECT COUNT(*) FROM pre_toollogs");
    $totalRow = $totalRs->fetch();
    $totalCount = $totalRow[0];
}
$totalPage = $totalCount > 0 ? ceil($totalCount / $pageSize) : 1;
$currentPage = min($currentPage, $totalPage);

$pageTitle = $conf['sitename'] . $conf['title'] . ' - 商品动态';

if (isset($_GET['ajax']) && $_GET['ajax'] == 1) {
    $iconList = ['fa-box-open', 'fa-bell', 'fa-sync-alt', 'fa-plus-circle', 'fa-edit'];
    $iconIndex = 0;
    foreach ($groupedLogs as $date => $logs):
        $icon = $iconList[$iconIndex % count($iconList)];
        $iconIndex++;
?>
<div class="timeline-item">
    <div class="timeline-icon"><i class="fas <?= $icon ?>"></i></div>
    <div class="timeline-card">
        <div class="card-header">
            <span class="card-badge">更新</span>
            <span class="card-date"><?= $date ?></span>
        </div>
        <div class="log-content">
            <?php foreach ($logs as $key => $log): ?>
            <div class="log-item"><?= nl2br(htmlspecialchars($log['content'], ENT_QUOTES)) ?></div>
            <?php if ($key !== count($logs)-1) echo '<hr class="log-sep">'; ?>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php
    endforeach;
    exit;
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
<title><?php echo $pageTitle;?></title>

<!-- 国内最快公共CDN -->
<link rel="stylesheet" href="https://cdn.staticfile.org/bootstrap/5.3.0/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.staticfile.org/font-awesome/6.4.0/css/all.min.css">

<style>
:root {
    --primary: #2563eb;
    --bg-blur: rgba(255,255,255,0.85);
    --shadow: 0 8px 32px rgba(0,0,0,0.08);
    --shadow-hover: 0 12px 40px rgba(0,0,0,0.12);
    --radius: 16px;
    --radius-sm: 10px;
    --title-margin-top: 20px;
    --title-margin-bottom: 10px;
    --card-margin-bottom: 15px;
    --btn-margin-bottom: 20px;
}
* {margin:0;padding:0;box-sizing:border-box;}
body {
    min-height:100vh;
    background:linear-gradient(120deg, #f1f5f9, #e2e8f0) fixed;
    font-family:"Microsoft YaHei",sans-serif;
    color:#1e293b;
}
.container {max-width:900px;padding:0 14px;margin:0 auto;}

.page-title {
    width:100%;
    height:22vh;
    display:flex;
    align-items:center;
    justify-content:center;
    margin-top:var(--title-margin-top);
    margin-bottom:var(--title-margin-bottom);
    text-align:center;
}
.page-title h1 {
    font-size:2.2rem;
    font-weight:700;
    background:linear-gradient(90deg, var(--primary), #60a5fa);
    -webkit-background-clip:text;
    background-clip:text;
    color:transparent;
}

.top-btns {
    display:flex;
    gap:12px;
    flex-wrap:wrap;
    justify-content:center;
    margin-bottom:var(--btn-margin-bottom);
}
.top-btns a {
    padding:9px 20px;
    background:var(--bg-blur);
    backdrop-filter:blur(10px);
    border:1px solid rgba(255,255,255,0.6);
    border-radius:10px;
    box-shadow:var(--shadow);
    color:var(--primary);
    font-size:14px;
    text-decoration:none;
    transition:all .3s;
}
.top-btns a:hover {
    transform:translateY(-2px);
    box-shadow:var(--shadow-hover);
    border-color:rgba(37,99,235,0.2);
}

.timeline {
    position:relative;
    padding:10px 0 30px;
    opacity:0;
    transition:opacity .8s;
}
.timeline.show {opacity:1;}
.timeline::before {
    content:'';
    position:absolute;
    left:32px;
    top:0;bottom:0;
    width:2px;
    background:linear-gradient(to bottom, var(--primary), rgba(37,99,235,0.15), transparent);
    z-index:1;
}
.timeline-item {
    position:relative;
    padding:18px 0 18px 70px;
    margin-bottom:var(--card-margin-bottom);
    display:flex;
    align-items:flex-start;
}
.timeline-icon {
    position:absolute;
    left:10px;top:18px;
    width:42px;height:42px;
    border-radius:50%;
    background:#fff;
    box-shadow:0 4px 16px rgba(37,99,235,0.12);
    display:flex;
    align-items:center;
    justify-content:center;
    z-index:2;
    transition:all .3s;
}
.timeline-item:hover .timeline-icon {transform:scale(1.06);}
.timeline-icon i {color:var(--primary);font-size:17px;}

.timeline-card {
    flex:1;
    background:#fff;
    border-radius:var(--radius-sm);
    box-shadow:var(--shadow);
    padding:20px 22px;
    transition:all .3s;
}
.timeline-card:hover {transform:translateY(-3px);box-shadow:var(--shadow-hover);}
.card-header {
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:16px;
    padding-bottom:12px;
    border-bottom:1px solid rgba(148,163,184,0.14);
}
.card-badge {
    padding:4px 12px;
    background:linear-gradient(90deg, #3b82f6, var(--primary));
    color:#fff;
    font-size:12px;
    border-radius:30px;
}
.card-date {font-size:13px;color:#94a3b8;}
.log-content {font-size:14px;line-height:1.7;}
.log-item {margin-bottom:14px;}
.log-item:last-child {margin-bottom:0;}
.log-sep {height:1px;background:rgba(148,163,184,0.1);border:0;margin:16px 0;}

.load-wrap {
    text-align:center;
    padding:20px 0 40px;
    opacity:0;
    transition:opacity .8s;
}
.load-wrap.show {opacity:1;}
.load-more {
    display:inline-block;
    padding:8px 22px;
    background:#fff;
    border:1px solid rgba(226,232,240,1);
    border-radius:30px;
    font-size:13px;
    color:var(--primary);
    text-decoration:none;
    box-shadow:0 4px 10px rgba(0,0,0,0.05);
    transition:all .3s;
}
.load-more:hover {
    background:rgba(37,99,235,0.04);
    border-color:rgba(37,99,235,0.2);
}
.no-more {font-size:13px;color:#94a3b8;padding:10px;}

.empty-timeline {
    background:#fff;
    border-radius:12px;
    box-shadow:var(--shadow);
    padding:70px 20px;
    text-align:center;
    opacity:0;
    transition:opacity .8s;
}
.empty-timeline.show {opacity:1;}
.empty-timeline i {font-size:4.4rem;color:rgba(148,163,184,0.2);margin-bottom:16px;}
.empty-timeline h4 {font-size:18px;margin-bottom:10px;font-weight:500;}
.empty-timeline p {font-size:14px;color:#94a3b8;line-height:1.6;}

@media (max-width:768px) {
    .page-title {height:18vh;}
    .page-title h1 {font-size:1.8rem;}
    .timeline::before {left:28px;}
    .timeline-item {padding-left:62px;}
    .timeline-icon {width:38px;height:38px;left:10px;}
    .timeline-card {padding:18px 20px;}
}
</style>
</head>
<body>

<div class="page-title">
    <h1><?php echo $pageTitle;?></h1>
</div>

<div class="container">
    <div class="top-btns">
        <a href="./"><i class="fas fa-home"></i> 首页</a>
        <a href="./user/"><i class="fas fa-user-circle"></i> 用户中心</a>
        <a href="./sup/"><i class="fas fa-store-alt"></i> 供货商</a>
    </div>

<?php if (!empty($groupedLogs)): ?>
    <div class="timeline" id="timelineContent">
<?php
$iconList = ['fa-box-open','fa-bell','fa-sync-alt','fa-plus-circle','fa-edit'];
$iconIndex=0;
foreach($groupedLogs as $date=>$logs):
$icon = $iconList[$iconIndex%5];
$iconIndex++;
?>
<div class="timeline-item">
    <div class="timeline-icon"><i class="fas <?= $icon ?>"></i></div>
    <div class="timeline-card">
        <div class="card-header">
            <span class="card-badge">更新</span>
            <span class="card-date"><?= $date ?></span>
        </div>
        <div class="log-content">
            <?php foreach($logs as $key=>$log): ?>
            <div class="log-item"><?= nl2br(htmlspecialchars($log['content'], ENT_QUOTES)) ?></div>
            <?php if($key!=count($logs)-1)echo'<hr class="log-sep">'; ?>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php endforeach; ?>
    </div>

    <div class="load-wrap" id="loadMoreContent">
        <?php if($currentPage<$totalPage): ?>
            <a href="?page=<?= $currentPage+1 ?>" class="load-more" id="loadMoreBtn" data-total="<?= $totalPage ?>" data-current="<?= $currentPage ?>">
                <i class="fas fa-angle-down"></i> 加载更多
            </a>
        <?php else: ?>
            <p class="no-more"><i class="fas fa-minus-circle"></i> 我也是有底线的</p>
        <?php endif; ?>
    </div>

<?php else: ?>
    <div class="empty-timeline" id="emptyContent">
        <i class="fas fa-clock"></i>
        <h4>暂无商品动态</h4>
        <p>后续更新会在这里展示</p>
    </div>
<?php endif; ?>
</div>

<script src="https://cdn.staticfile.org/bootstrap/5.3.0/js/bootstrap.bundle.min.js" async></script>
<script>
document.addEventListener('DOMContentLoaded',function(){
    const timeline = document.getElementById('timelineContent');
    const loadWrap = document.getElementById('loadMoreContent');
    const empty = document.getElementById('emptyContent');
    if(timeline)timeline.classList.add('show');
    if(loadWrap)loadWrap.classList.add('show');
    if(empty)empty.classList.add('show');

    const btn = document.getElementById('loadMoreBtn');
    if(!btn)return;

    let total = parseInt(btn.dataset.total);
    let page = parseInt(btn.dataset.current);

    btn.onclick = function(e){
        e.preventDefault();
        const next = page+1;
        if(next>total){
            loadWrap.innerHTML='<p class="no-more"><i class="fas fa-minus-circle"></i> 我也是有底线的</p>';
            return;
        }
        btn.innerHTML='<i class="fas fa-spinner fa-spin"></i> 加载中...';
        btn.style.pointerEvents='none';
        fetch(`?page=${next}&ajax=1&t=${+new Date}`)
            .then(r=>r.text())
            .then(html=>{
                if(html.trim()){
                    timeline.insertAdjacentHTML('beforeend',html);
                    page=next;
                    btn.dataset.current=page;
                    if(page>=total){
                        loadWrap.innerHTML='<p class="no-more"><i class="fas fa-minus-circle"></i> 我也是有底线的</p>';
                    }else{
                        btn.innerHTML='<i class="fas fa-angle-down"></i> 加载更多';
                        btn.style.pointerEvents='auto';
                        btn.href=`?page=${page+1}`;
                    }
                }
            })
    }
});
</script>
</body>
</html>