<?php
// 关于程序
include("../includes/common.php");
$title = '关于程序';
include './head.php';
if ($islogin == 1) {
} else {
    exit("<script language='javascript'>window.location.href='./login.php';</script>");
}
adminpermission('set', 1);
?>
<div class="col-md-12">
<style>
:root{
    --sp-primary:#4f46e5; --sp-primary-2:#7c3aed; --sp-accent:#ec4899;
    --sp-ink:#0f172a; --sp-body:#475569; --sp-muted:#94a3b8;
    --sp-line:#e8edf5; --sp-soft:#f6f8fc;
    --sp-ok:#10b981; --sp-warn:#f59e0b; --sp-err:#ef4444;
    --sp-r:16px; --sp-r-sm:12px;
    --sp-sh:0 1px 2px rgba(15,23,42,.04),0 8px 24px -12px rgba(15,23,42,.12);
    --sp-sh-lg:0 18px 40px -18px rgba(79,70,229,.5);
}
.sp-app{max-width:1180px;margin:0 auto;padding-bottom:32px;}
.sp-app *{box-sizing:border-box;}

/* Hero */
.sp-hero{
    position:relative;overflow:hidden;color:#fff;border-radius:22px;
    padding:28px 30px 24px;margin-bottom:16px;
    background:linear-gradient(135deg,#4338ca 0%,#6d28d9 48%,#be185d 100%);
    box-shadow:var(--sp-sh-lg);
}
.sp-hero:before,.sp-hero:after{content:"";position:absolute;border-radius:50%;pointer-events:none;}
.sp-hero:before{width:340px;height:340px;right:-90px;top:-150px;background:radial-gradient(circle,rgba(255,255,255,.20),rgba(255,255,255,0) 70%);}
.sp-hero:after{width:260px;height:260px;left:-70px;bottom:-140px;background:radial-gradient(circle,rgba(236,72,153,.42),rgba(236,72,153,0) 70%);}

.sp-hero-top{position:relative;z-index:2;display:flex;align-items:flex-start;gap:22px;flex-wrap:wrap;}
.sp-brand{display:flex;align-items:center;gap:18px;flex:1;min-width:280px;}
.sp-logo{
    width:70px;height:70px;border-radius:20px;flex-shrink:0;
    background:rgba(255,255,255,.16);border:1px solid rgba(255,255,255,.26);
    display:flex;align-items:center;justify-content:center;font-size:32px;
    box-shadow:inset 0 1px 0 rgba(255,255,255,.3);
}
.sp-logo img{width:100%;height:100%;object-fit:cover;border-radius:20px;}
.sp-brand h1{margin:0 0 6px;font-size:24px;font-weight:700;letter-spacing:.3px;color:#fff;}
.sp-brand-sub{font-size:13px;line-height:1.75;opacity:.92;max-width:560px;}

/* 版本块 */
.sp-verbox{
    position:relative;z-index:2;display:flex;gap:10px;flex-wrap:wrap;align-items:stretch;
    background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.20);
    border-radius:16px;padding:12px 14px;backdrop-filter:blur(8px);
}
.sp-ver-item{min-width:104px;}
.sp-ver-item .vk{font-size:11px;opacity:.8;letter-spacing:.5px;}
.sp-ver-item .vv{font-size:16px;font-weight:800;margin-top:3px;letter-spacing:-.2px;}
.sp-ver-sep{width:1px;background:rgba(255,255,255,.24);margin:2px 4px;}
.sp-ver-item.state{display:flex;flex-direction:column;justify-content:center;}

.sp-pill{display:inline-flex;align-items:center;gap:5px;padding:4px 11px;border-radius:999px;font-size:12px;font-weight:600;line-height:18px;white-space:nowrap;}
.sp-pill.ok{background:var(--sp-ok);color:#fff;}
.sp-pill.warn{background:var(--sp-warn);color:#fff;}
.sp-pill.err{background:var(--sp-err);color:#fff;}
.sp-pill.ghost{background:rgba(255,255,255,.22);color:#fff;border:1px solid rgba(255,255,255,.28);}
.sp-pill.live .dt{width:6px;height:6px;border-radius:50%;background:currentColor;animation:spPulse 1.4s ease-in-out infinite;}
@keyframes spPulse{0%,100%{opacity:.4;transform:scale(.85);}50%{opacity:1;transform:scale(1.15);}}

.sp-hero-actions{position:relative;z-index:2;margin-top:18px;display:flex;gap:9px;flex-wrap:wrap;}
.sp-btn{
    border:1px solid rgba(255,255,255,.28);border-radius:11px;padding:8px 15px;font-size:13px;
    cursor:pointer;background:rgba(255,255,255,.15);color:#fff;transition:.2s;text-decoration:none;
    display:inline-flex;align-items:center;gap:6px;
}
.sp-btn:hover{background:rgba(255,255,255,.3);color:#fff;transform:translateY(-1px);}
.sp-btn.solid{background:#fff;color:var(--sp-primary);font-weight:600;border-color:#fff;}
.sp-btn.solid:hover{background:#eef2ff;color:var(--sp-primary);}

/* 状态条 */
.sp-status{
    display:flex;align-items:center;gap:14px;flex-wrap:wrap;
    background:#fff;border:1px solid var(--sp-line);border-radius:var(--sp-r-sm);
    padding:11px 16px;margin-bottom:16px;box-shadow:var(--sp-sh);font-size:12.5px;color:var(--sp-body);
}
.sp-status .si{display:flex;align-items:center;gap:6px;}
.sp-status .si b{color:var(--sp-ink);font-weight:600;}
.sp-status .sp{width:1px;height:14px;background:var(--sp-line);}
.sp-status .grow{flex:1;}
.sp-linkbtn{
    border:1px solid var(--sp-line);background:#fff;border-radius:9px;padding:6px 12px;font-size:12.5px;
    cursor:pointer;color:var(--sp-body);transition:.18s;display:inline-flex;align-items:center;gap:6px;
}
.sp-linkbtn:hover{border-color:var(--sp-primary);color:var(--sp-primary);}
.sp-linkbtn.primary{background:linear-gradient(135deg,var(--sp-primary),var(--sp-primary-2));border-color:transparent;color:#fff;box-shadow:0 6px 14px -6px rgba(79,70,229,.7);}
.sp-linkbtn.primary:hover{color:#fff;filter:brightness(1.08);}

/* Tabs */
.sp-tabs{
    display:flex;gap:6px;overflow-x:auto;background:#fff;border:1px solid var(--sp-line);
    border-radius:14px;padding:6px;margin-bottom:18px;box-shadow:var(--sp-sh);scrollbar-width:none;
}
.sp-tabs::-webkit-scrollbar{display:none;}
.sp-tabs a{
    flex:1 0 auto;text-align:center;padding:9px 15px;font-size:13.5px;color:var(--sp-body);
    text-decoration:none;border-radius:10px;transition:.18s;white-space:nowrap;
    display:flex;align-items:center;justify-content:center;gap:6px;
}
.sp-tabs a i{font-size:13px;opacity:.85;}
.sp-tabs a:hover{color:var(--sp-primary);background:#f5f3ff;}
.sp-tabs a.active{
    color:#fff;font-weight:600;background:linear-gradient(135deg,var(--sp-primary),var(--sp-primary-2));
    box-shadow:0 6px 16px -6px rgba(79,70,229,.6);
}
.sp-tabs a.active i{opacity:1;}
.sp-pane{display:none;animation:spIn .26s ease;}
.sp-pane.active{display:block;}
@keyframes spIn{from{opacity:0;transform:translateY(5px);}to{opacity:1;transform:none;}}

/* 卡片 */
.sp-card{background:#fff;border:1px solid var(--sp-line);border-radius:var(--sp-r);padding:20px;margin-bottom:16px;box-shadow:var(--sp-sh);}
.sp-card > h3{margin:0 0 16px;font-size:16px;font-weight:700;color:var(--sp-ink);display:flex;align-items:center;gap:9px;}
.sp-card > h3 i{width:28px;height:28px;border-radius:9px;font-size:13px;background:linear-gradient(135deg,#eef2ff,#f5f3ff);color:var(--sp-primary);display:inline-flex;align-items:center;justify-content:center;}
.sp-card > h3 .sp-linkbtn{margin-left:auto;}
.sp-h4{font-size:13px;font-weight:700;color:var(--sp-ink);margin:20px 0 10px;padding-left:9px;border-left:3px solid var(--sp-primary);}
.sp-h4:first-child{margin-top:0;}

/* 骨架 */
.sk{background:linear-gradient(90deg,#f1f5f9 25%,#e8edf5 37%,#f1f5f9 63%);background-size:400% 100%;animation:skL 1.3s ease infinite;border-radius:8px;}
@keyframes skL{0%{background-position:100% 50%;}100%{background-position:0 50%;}}
.sk-line{height:13px;margin-bottom:10px;}
.sk-line.s{width:55%;} .sk-line.m{width:78%;}
.sk-grid{display:grid;gap:12px;grid-template-columns:repeat(4,1fr);}
.sk-box{height:98px;border-radius:var(--sp-r-sm);}
@media(max-width:991px){.sk-grid{grid-template-columns:repeat(2,1fr);}}
@media(max-width:575px){.sk-grid{grid-template-columns:1fr;}}

/* 介绍 */
.sp-intro-full{font-size:13.5px;line-height:2.1;color:#334155;}

/* 更新日志时间轴 */
.sp-timeline{position:relative;padding-left:26px;}
.sp-timeline:before{content:"";position:absolute;left:7px;top:6px;bottom:6px;width:2px;background:linear-gradient(180deg,#c7d2fe,#fbcfe8);border-radius:2px;}
.tl-item{position:relative;margin-bottom:18px;}
.tl-item:last-child{margin-bottom:0;}
.tl-item:before{content:"";position:absolute;left:-25px;top:5px;width:12px;height:12px;border-radius:50%;background:#fff;border:2px solid var(--sp-primary);box-shadow:0 0 0 3px #eef2ff;}
.tl-head{display:flex;align-items:center;gap:9px;flex-wrap:wrap;margin-bottom:5px;}
.tl-ver{font-size:13.5px;font-weight:800;color:var(--sp-ink);letter-spacing:-.2px;}
.tl-date{font-size:11.5px;color:var(--sp-muted);}
.tl-title{font-size:13px;font-weight:600;color:#334155;margin-bottom:4px;}
.tl-list{margin:0;padding-left:17px;font-size:12.5px;color:var(--sp-body);line-height:1.95;}
.tl-list li{white-space:pre-wrap;}

/* 功能网格 */
.sp-grid{display:grid;gap:12px;grid-template-columns:repeat(4,1fr);}
@media(max-width:991px){.sp-grid{grid-template-columns:repeat(2,1fr);}}
@media(max-width:575px){.sp-grid{grid-template-columns:1fr;}}
.sp-feature{border:1px solid var(--sp-line);border-radius:14px;padding:16px;background:#fff;transition:.22s;position:relative;overflow:hidden;}
.sp-feature:before{content:"";position:absolute;inset:0;opacity:0;transition:.22s;background:linear-gradient(135deg,rgba(79,70,229,.05),rgba(236,72,153,.05));}
.sp-feature:hover{border-color:#c7d2fe;transform:translateY(-3px);box-shadow:0 12px 24px -14px rgba(79,70,229,.5);}
.sp-feature:hover:before{opacity:1;}
.sp-feature > *{position:relative;}
.sp-feature .fi{width:44px;height:44px;border-radius:13px;margin-bottom:12px;background:linear-gradient(135deg,#6366f1,#a855f7);color:#fff;display:flex;align-items:center;justify-content:center;font-size:18px;box-shadow:0 8px 16px -8px rgba(99,102,241,.8);}
.sp-feature h5{margin:0 0 7px;font-size:14px;font-weight:700;color:var(--sp-ink);}
.sp-feature p{margin:0;font-size:12.5px;color:var(--sp-body);line-height:1.75;}

/* 团队 */
.sp-team{display:grid;gap:12px;grid-template-columns:repeat(3,1fr);}
@media(max-width:991px){.sp-team{grid-template-columns:repeat(2,1fr);}}
@media(max-width:575px){.sp-team{grid-template-columns:1fr;}}
.sp-member{display:flex;gap:14px;border:1px solid var(--sp-line);border-radius:14px;padding:16px;background:#fff;transition:.22s;}
.sp-member:hover{border-color:#c7d2fe;box-shadow:0 10px 22px -14px rgba(79,70,229,.45);}
.sp-avatar{width:56px;height:56px;border-radius:50%;object-fit:cover;flex-shrink:0;background:var(--sp-soft);box-shadow:0 0 0 2px #e0e7ff;}
.sp-avatar-txt{width:56px;height:56px;border-radius:50%;flex-shrink:0;background:linear-gradient(135deg,var(--sp-primary),var(--sp-accent));color:#fff;display:flex;align-items:center;justify-content:center;font-size:21px;font-weight:700;box-shadow:0 0 0 2px #e0e7ff;}
.sp-member .mn{font-size:14.5px;font-weight:700;color:var(--sp-ink);}
.sp-member .mr{display:inline-block;font-size:11.5px;color:var(--sp-primary);margin:3px 0 7px;background:#eef2ff;padding:2px 8px;border-radius:999px;}
.sp-member .md{font-size:12.5px;color:var(--sp-body);line-height:1.75;}
.sp-member .mc{margin-top:9px;font-size:12px;color:var(--sp-muted);display:flex;gap:12px;flex-wrap:wrap;}

/* 统计 */
.sp-stats{display:grid;gap:12px;grid-template-columns:repeat(4,1fr);}
@media(max-width:767px){.sp-stats{grid-template-columns:repeat(2,1fr);}}
.sp-stat{border-radius:14px;padding:16px 18px;border:1px solid var(--sp-line);position:relative;overflow:hidden;}
.sp-stat:after{content:"";position:absolute;right:-18px;bottom:-18px;width:70px;height:70px;border-radius:50%;background:rgba(255,255,255,.5);}
.sp-stat .sl{font-size:12px;color:var(--sp-body);position:relative;}
.sp-stat .sv{font-size:24px;font-weight:800;color:var(--sp-ink);margin-top:6px;letter-spacing:-.5px;position:relative;}
.sp-stat.a{background:linear-gradient(135deg,#eef2ff,#fafbff);border-color:#dbe3fe;}
.sp-stat.b{background:linear-gradient(135deg,#ecfdf5,#fafbff);border-color:#c6f0dc;}
.sp-stat.c{background:linear-gradient(135deg,#fffbeb,#fafbff);border-color:#fde9b8;}
.sp-stat.d{background:linear-gradient(135deg,#fdf2f8,#fafbff);border-color:#fbd5e5;}

/* 分布条 */
.sp-bar{margin-bottom:10px;}
.sp-bar .bt{font-size:12.5px;color:#334155;margin-bottom:5px;display:flex;justify-content:space-between;gap:8px;}
.sp-bar .bt .amt{color:var(--sp-accent);font-weight:700;}
.sp-bar .bg{height:8px;background:#f1f5f9;border-radius:6px;overflow:hidden;}
.sp-bar .bg i{display:block;height:100%;border-radius:6px;background:linear-gradient(90deg,#6366f1,#ec4899);}

/* 赞赏墙 */
.sp-wall{display:flex;flex-wrap:wrap;gap:8px;}
.sp-wall-item{
    display:inline-flex;align-items:center;gap:7px;padding:5px 12px 5px 5px;border-radius:999px;
    background:#fff;border:1px solid var(--sp-line);font-size:12.5px;color:#334155;
    transition:.2s;text-decoration:none;
}
.sp-wall-item:hover{border-color:#c7d2fe;background:#f5f3ff;color:#334155;}
.sp-wall-item img{width:26px;height:26px;border-radius:50%;object-fit:cover;}
.sp-wall-item .wa{width:26px;height:26px;border-radius:50%;background:linear-gradient(135deg,var(--sp-primary),var(--sp-accent));color:#fff;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:700;}
.sp-wall-item b{color:var(--sp-accent);}
.sp-wall-item .lk{font-size:10px;color:var(--sp-muted);margin-left:1px;}

/* 档位 */
.sp-tier-grid{display:grid;gap:12px;grid-template-columns:repeat(4,1fr);}
@media(max-width:991px){.sp-tier-grid{grid-template-columns:repeat(2,1fr);}}
@media(max-width:575px){.sp-tier-grid{grid-template-columns:1fr;}}
.sp-tier{
    border:1.5px solid var(--sp-line);border-radius:14px;padding:16px 14px;cursor:pointer;
    background:#fff;transition:.2s;text-align:center;position:relative;
}
.sp-tier:hover{border-color:#a5b4fc;transform:translateY(-2px);}
.sp-tier.active{border-color:var(--sp-primary);background:#f5f3ff;box-shadow:0 0 0 3px rgba(79,70,229,.12);}
.sp-tier.active:after{
    content:"\f00c";font-family:FontAwesome;position:absolute;top:8px;right:9px;
    width:19px;height:19px;border-radius:50%;background:var(--sp-primary);color:#fff;
    font-size:10px;display:flex;align-items:center;justify-content:center;
}
.sp-tier .ti{font-size:27px;margin-bottom:8px;color:var(--sp-primary);}
.sp-tier .tn{font-size:14px;font-weight:700;color:var(--sp-ink);}
.sp-tier .ta{font-size:21px;font-weight:800;color:var(--sp-accent);margin:6px 0;letter-spacing:-.5px;}
.sp-tier .tn + .ta{margin-top:4px;}
.sp-tier .td{font-size:12px;color:var(--sp-muted);min-height:34px;line-height:1.65;}
.sp-tier .tp{font-size:11.5px;color:var(--sp-muted);margin-top:4px;}

/* 二维码 */
.sp-qr{display:grid;gap:16px;grid-template-columns:repeat(2,1fr);}
@media(max-width:767px){.sp-qr{grid-template-columns:1fr;}}
.sp-qr-box{border:1px solid var(--sp-line);border-radius:14px;padding:20px 16px;text-align:center;background:linear-gradient(180deg,#fcfdff,#fff);}
.sp-qr-box .qt{font-size:14.5px;font-weight:700;color:var(--sp-ink);margin-bottom:4px;}
.sp-qr-box .qs{font-size:12px;color:var(--sp-muted);margin-bottom:14px;}
.sp-qr-img{width:196px;height:196px;margin:0 auto 14px;border-radius:14px;border:1px dashed #cbd5e1;display:flex;align-items:center;justify-content:center;background:#fff;overflow:hidden;padding:8px;transition:.2s;}
.sp-qr-img:hover{border-color:var(--sp-primary);}
.sp-qr-img img{width:100%;height:100%;object-fit:contain;}
.sp-qr-meta{font-size:12.5px;color:var(--sp-body);line-height:1.9;}

/* 表格 */
.sp-table-wrap{overflow-x:auto;border:1px solid var(--sp-line);border-radius:var(--sp-r-sm);}
.sp-table{width:100%;border-collapse:collapse;font-size:13px;min-width:680px;}
.sp-table th{background:var(--sp-soft);color:var(--sp-body);font-weight:600;padding:11px 12px;border-bottom:1px solid var(--sp-line);text-align:left;white-space:nowrap;font-size:12.5px;}
.sp-table td{padding:11px 12px;border-bottom:1px solid #f1f5f9;color:#334155;vertical-align:middle;}
.sp-table tbody tr:last-child td{border-bottom:0;}
.sp-table tbody tr:hover{background:#fafbff;}
.sp-table tbody tr.row-link{cursor:pointer;}
.sp-table tbody tr.row-link:hover{background:#f5f3ff;}
.sp-amt{color:var(--sp-accent);font-weight:700;}
.sp-note{color:var(--sp-muted);font-size:12px;}
.sp-empty{text-align:center;padding:44px 20px;color:var(--sp-muted);}
.sp-empty i{font-size:38px;display:block;margin-bottom:12px;color:#cbd5e1;}
.cell-name{display:flex;align-items:center;gap:8px;}
.cell-name img{width:28px;height:28px;border-radius:50%;object-fit:cover;}
.cell-name .wa{width:28px;height:28px;border-radius:50%;background:linear-gradient(135deg,var(--sp-primary),var(--sp-accent));color:#fff;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;flex-shrink:0;}
.cell-name .ext{font-size:10.5px;color:var(--sp-muted);}
.cell-name a{color:#334155;text-decoration:none;}
.cell-name a:hover{color:var(--sp-primary);}

.sp-toolbar{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin-bottom:14px;}
.sp-toolbar input,.sp-toolbar select{border:1px solid var(--sp-line);border-radius:10px;padding:7px 11px;font-size:13px;outline:none;background:#fff;transition:.18s;}
.sp-toolbar input:focus,.sp-toolbar select:focus{border-color:var(--sp-primary);box-shadow:0 0 0 3px rgba(79,70,229,.1);}
.sp-pager{text-align:right;margin-top:12px;}
.sp-pager a{display:inline-block;padding:5px 11px;border:1px solid var(--sp-line);border-radius:8px;margin-left:5px;font-size:12.5px;color:var(--sp-body);text-decoration:none;background:#fff;transition:.18s;}
.sp-pager a:hover{border-color:var(--sp-primary);color:var(--sp-primary);}
.sp-pager a.active{background:linear-gradient(135deg,var(--sp-primary),var(--sp-primary-2));border-color:transparent;color:#fff;font-weight:600;}

/* 提示 */
.sp-alert{border-radius:var(--sp-r-sm);padding:11px 15px;font-size:13px;margin-bottom:16px;line-height:1.8;display:flex;gap:9px;}
.sp-alert i{margin-top:3px;}
.sp-alert.info{background:#eff6ff;border:1px solid #bfdbfe;color:#1d4ed8;}
.sp-alert.warn{background:#fffbeb;border:1px solid #fde68a;color:#92400e;}
.sp-alert.err{background:#fef2f2;border:1px solid #fecaca;color:#b91c1c;}

/* 信息表 */
.sp-info{width:100%;border-collapse:collapse;font-size:13px;}
.sp-info td{padding:10px 4px;border-bottom:1px solid #f1f5f9;}
.sp-info tr:last-child td{border-bottom:0;}
.sp-info td:first-child{width:140px;color:var(--sp-muted);}

/* 说明条款：序号标记，比原生圆点更整齐 */
.sp-terms{margin:0;padding:0;list-style:none;counter-reset:term;}
.sp-terms li{
    counter-increment:term;position:relative;padding:8px 12px 8px 32px;margin-bottom:8px;
    font-size:13px;line-height:1.85;color:var(--sp-body);
    background:var(--sp-soft);border-radius:var(--sp-r-sm);
}
.sp-terms li:last-child{margin-bottom:0;}
.sp-terms li:before{
    content:counter(term);position:absolute;left:10px;top:8px;
    width:18px;height:18px;border-radius:50%;background:var(--sp-primary);color:#fff;
    font-size:11px;font-weight:700;line-height:18px;text-align:center;
}

/* Toast */
#spToast{position:fixed;left:50%;bottom:40px;transform:translateX(-50%);z-index:10000;display:none;}
#spToast .t{background:rgba(15,23,42,.94);color:#fff;padding:11px 20px;border-radius:999px;font-size:13px;box-shadow:0 10px 30px -8px rgba(0,0,0,.4);animation:spT .22s ease;max-width:78vw;}
@keyframes spT{from{opacity:0;transform:translateY(10px);}to{opacity:1;transform:none;}}

@media(max-width:575px){
    .sp-hero{padding:22px 20px;border-radius:18px;}
    .sp-brand h1{font-size:20px;}
    .sp-card{padding:16px;}
    .sp-logo{width:60px;height:60px;font-size:28px;}
    .sp-verbox{width:100%;}
}

/* 深色模式适配 */
html[data-theme="dark"] .sp-app{
    --sp-ink:#e5edf7; --sp-body:#cbd5e1; --sp-muted:#93a3b8;
    --sp-line:#2a3a4f; --sp-soft:#16212f;
    --sp-sh:0 1px 2px rgba(0,0,0,.3),0 8px 24px -12px rgba(0,0,0,.5);
    --sp-sh-lg:0 18px 40px -18px rgba(0,0,0,.7);
}
html[data-theme="dark"] .sp-card,
html[data-theme="dark"] .sp-feature,
html[data-theme="dark"] .sp-member,
html[data-theme="dark"] .sp-tabs,
html[data-theme="dark"] .sp-wall-item,
html[data-theme="dark"] .sp-tier,
html[data-theme="dark"] .sp-qr-box,
html[data-theme="dark"] .sp-qr-img,
html[data-theme="dark"] .sp-toolbar input,
html[data-theme="dark"] .sp-toolbar select,
html[data-theme="dark"] .sp-pager a{background:#1b2838!important;border-color:#2a3a4f!important;color:#dbe4ef!important}
html[data-theme="dark"] .sp-intro-full,
html[data-theme="dark"] .tl-title,
html[data-theme="dark"] .sp-bar .bt,
html[data-theme="dark"] .cell-name a,
html[data-theme="dark"] .sp-terms li{color:#cbd5e1!important}
html[data-theme="dark"] .sp-terms li{background:#16212f!important}
html[data-theme="dark"] .sp-table th{background:#16212f!important;color:#cbd5e1!important;border-color:#2a3a4f!important}
html[data-theme="dark"] .sp-table td{background:#1b2838!important;color:#cbd5e1!important;border-color:#25344a!important}
html[data-theme="dark"] .sp-table tbody tr:hover,
html[data-theme="dark"] .sp-table tbody tr.row-link:hover{background:#223049!important}
html[data-theme="dark"] .sp-info td{border-color:#25344a!important}
html[data-theme="dark"] .sp-linkbtn{background:#243449!important;border-color:#33475f!important;color:#dbe4ef!important}
html[data-theme="dark"] .sp-tabs a:hover{background:#243449!important;color:#a5b4fc!important}
html[data-theme="dark"] .sp-alert.info{background:#16283d!important;border-color:#2f4a6b!important;color:#93c5fd!important}
html[data-theme="dark"] .sp-alert.warn{background:#3a2e17!important;border-color:#6b5423!important;color:#fcd34d!important}
html[data-theme="dark"] .sp-alert.err{background:#3a1d1d!important;border-color:#6b2f2f!important;color:#fca5a5!important}
html[data-theme="dark"] .sp-bar .bg{background:#0d1420!important}
html[data-theme="dark"] .sp-pill.ghost{background:rgba(255,255,255,.12)!important;border-color:rgba(255,255,255,.2)!important}
html[data-theme="dark"] .tl-item:before{background:#1b2838!important;box-shadow:0 0 0 3px #223049!important}
html[data-theme="dark"] .sp-stat.c{background:#2a2517!important;border-color:#6b5423!important}
html[data-theme="dark"] .sp-tier.active{background:#252b4a!important}
html[data-theme="dark"] .sk{background:linear-gradient(90deg,#1b2838 25%,#26374a 37%,#1b2838 63%);background-size:400% 100%}
html[data-theme="dark"] .sp-h4{color:#cbd5e1!important}
html[data-theme="dark"] .sp-note{color:#93a3b8!important}
</style>

<div class="sp-app">

    <!-- Hero -->
    <div class="sp-hero">
        <div class="sp-hero-top">
            <div class="sp-brand">
                <div class="sp-logo" id="spLogo"><i class="fa fa-cube"></i></div>
                <div>
                    <h1 id="spName">小杰云商城</h1>
                    <div class="sp-brand-sub" id="spIntro">正在读取程序介绍…</div>
                </div>
            </div>
            <div class="sp-verbox">
                <div class="sp-ver-item"><div class="vk">当前版本</div><div class="vv" id="verLocal">-</div></div>
                <div class="sp-ver-sep"></div>
                <div class="sp-ver-item"><div class="vk">最新版本</div><div class="vv" id="verLatest">-</div></div>
                <div class="sp-ver-sep"></div>
                <div class="sp-ver-item state"><div class="vk">更新状态</div><div style="margin-top:3px;" id="verState"><span class="sp-pill ghost">检测中</span></div></div>
            </div>
        </div>
        <div class="sp-hero-actions">
            <button class="sp-btn solid" onclick="Sponsor.sync(true)"><i class="fa fa-refresh"></i> 同步最新</button>
            <a class="sp-btn" href="./update.php"><i class="fa fa-cloud-download"></i> 检查更新</a>
            <a class="sp-btn" id="spOfficial" href="javascript:void(0)" style="display:none;" target="_blank" rel="noopener"><i class="fa fa-external-link"></i> 官方网站</a>
            <button class="sp-btn" onclick="Sponsor.clearCache()"><i class="fa fa-trash"></i> 清空缓存</button>
        </div>
    </div>

    <div id="spDbWarn" style="display:none;"></div>
    <div id="spNotice"></div>

    <!-- 状态条 -->
    <div class="sp-status">
        <div class="si">连接状态：<span id="stConn"><span class="sp-pill ghost live"><span class="dt"></span>加载中</span></span></div>
        <div class="sp"></div>
        <div class="si">数据来源：<b id="stSource">-</b></div>
        <div class="sp"></div>
        <div class="si">最后同步：<b id="stLast">-</b></div>
    </div>

    <!-- Tabs -->
    <div class="sp-tabs">
        <a href="javascript:void(0)" class="active" data-tab="pane-overview"><i class="fa fa-compass"></i> 概览</a>
        <a href="javascript:void(0)" data-tab="pane-log"><i class="fa fa-history"></i> 更新日志</a>
        <a href="javascript:void(0)" data-tab="pane-feature"><i class="fa fa-th-large"></i> 功能特性</a>
        <a href="javascript:void(0)" data-tab="pane-team"><i class="fa fa-users"></i> 开发团队</a>
        <a href="javascript:void(0)" data-tab="pane-sponsor"><i class="fa fa-gift"></i> 赞赏支持</a>
        <a href="javascript:void(0)" data-tab="pane-donors"><i class="fa fa-heart"></i> 赞赏名单</a>
        <a href="javascript:void(0)" data-tab="pane-about"><i class="fa fa-info-circle"></i> 关于</a>
    </div>

    <!-- 概览 -->
    <div class="sp-pane active" id="pane-overview">
        <div class="sp-card">
            <h3><i class="fa fa-file-text-o"></i> 程序介绍</h3>
            <div id="ovIntro" class="sp-intro-full"><div class="sk sk-line m"></div><div class="sk sk-line"></div><div class="sk sk-line s"></div></div>
        </div>
        <div class="sp-card">
            <h3><i class="fa fa-star"></i> 核心能力</h3>
            <div id="ovFeatures" class="sk-grid"><div class="sk sk-box"></div><div class="sk sk-box"></div><div class="sk sk-box"></div><div class="sk sk-box"></div></div>
            <div class="sp-h4">开发团队</div>
            <div id="ovTeam" class="sk-grid"><div class="sk sk-box"></div><div class="sk sk-box"></div><div class="sk sk-box"></div></div>
        </div>
        <div class="sp-card">
            <h3><i class="fa fa-heart"></i> 赞赏一览</h3>
            <div class="sp-stats">
                <div class="sp-stat a"><div class="sl">累计赞赏人次</div><div class="sv" id="ovCount">0</div></div>
                <div class="sp-stat b"><div class="sl">累计赞赏金额</div><div class="sv" id="ovTotal">￥0</div></div>
                <div class="sp-stat c"><div class="sl">本月赞赏</div><div class="sv" id="ovMonth">￥0</div></div>
                <div class="sp-stat d"><div class="sl">今日赞赏</div><div class="sv" id="ovToday">￥0</div></div>
            </div>
            <div class="sp-h4">鸣谢榜</div>
            <div id="ovTop" class="sp-wall"><span class="sp-note">暂无数据</span></div>
        </div>
    </div>

    <!-- 更新日志 -->
    <div class="sp-pane" id="pane-log">
        <div class="sp-card">
            <h3><i class="fa fa-history"></i> 更新日志
                <button class="sp-linkbtn" onclick="Sponsor.loadVersion(true)"><i class="fa fa-refresh"></i> 刷新</button>
            </h3>
            <div class="sp-alert info"><i class="fa fa-info-circle"></i><span>日志与版本号来自版本管理，与后台「检查更新」使用同一数据源。</span></div>
            <div id="logBox"><div class="sk sk-line m"></div><div class="sk sk-line"></div><div class="sk sk-line s"></div></div>
        </div>
    </div>

    <!-- 功能特性 -->
    <div class="sp-pane" id="pane-feature">
        <div class="sp-card">
            <h3><i class="fa fa-th-large"></i> 功能特性</h3>
            <div id="ftAll" class="sk-grid"><div class="sk sk-box"></div><div class="sk sk-box"></div><div class="sk sk-box"></div><div class="sk sk-box"></div></div>
        </div>
    </div>

    <!-- 开发团队 -->
    <div class="sp-pane" id="pane-team">
        <div class="sp-card">
            <h3><i class="fa fa-users"></i> 开发团队</h3>
            <div id="tmAll" class="sk-grid"><div class="sk sk-box"></div><div class="sk sk-box"></div><div class="sk sk-box"></div></div>
        </div>
    </div>

    <!-- 赞赏支持 -->
    <div class="sp-pane" id="pane-sponsor">
        <div class="sp-card">
            <h3><i class="fa fa-gift"></i> 赞赏项目</h3>
            <div class="sp-alert info"><i class="fa fa-info-circle"></i><span>点击下方卡片可切换对应的收款码。每个项目可只写物品名、只写金额，或两者都写。</span></div>
            <div id="trBox" class="sk-grid"><div class="sk sk-box"></div><div class="sk sk-box"></div><div class="sk sk-box"></div><div class="sk sk-box"></div></div>
        </div>
        <div class="sp-card">
            <h3><i class="fa fa-qrcode"></i> 赞赏收款码
                <button class="sp-linkbtn" onclick="Sponsor.loadQrcode(true)"><i class="fa fa-refresh"></i> 刷新</button>
            </h3>
            <div class="sp-alert warn"><i class="fa fa-exclamation-triangle"></i><span>请使用页面展示的收款码完成赞赏，付款后可在开发者服务器端登记。切勿向此处以外的任何二维码付款。</span></div>
            <div class="sp-qr-box" style="max-width:420px;margin:0 auto;">
                <div class="qt"><i class="fa fa-qrcode" style="color:#4f46e5;"></i> 赞赏收款码</div>
                <div class="qs" id="qrRecvSub">请选择赞赏项目</div>
                <div class="sp-qr-img" id="qrRecvImg"><span class="sp-note">暂无</span></div>
                <div class="sp-qr-meta" id="qrRecvMeta"></div>
            </div>
        </div>
    </div>

    <!-- 赞赏名单 -->
    <div class="sp-pane" id="pane-donors">
        <div class="sp-card">
            <h3><i class="fa fa-heart"></i> 赞赏统计</h3>
            <div class="sp-stats">
                <div class="sp-stat a"><div class="sl">累计赞赏人次</div><div class="sv" id="dnCount">0</div></div>
                <div class="sp-stat b"><div class="sl">累计赞赏金额</div><div class="sv" id="dnTotal">￥0</div></div>
                <div class="sp-stat c"><div class="sl">本月赞赏</div><div class="sv" id="dnMonth">￥0</div></div>
                <div class="sp-stat d"><div class="sl">今日赞赏</div><div class="sv" id="dnToday">￥0</div></div>
            </div>
            <div class="sp-h4">赞赏项目分布</div>
            <div id="dnByItem"><span class="sp-note">暂无数据</span></div>
            <div class="sp-h4">鸣谢榜</div>
            <div id="dnTop" class="sp-wall"><span class="sp-note">暂无数据</span></div>
        </div>
        <div class="sp-card">
            <h3><i class="fa fa-list"></i> 赞赏名单</h3>
            <div class="sp-toolbar">
                <input type="text" id="dnKw" placeholder="搜索昵称 / 留言 / 项目" style="min-width:200px;">
                <select id="dnItem"><option value="">全部项目</option></select>
                <select id="dnOrder">
                    <option value="time">按时间排序</option>
                    <option value="amount">按金额排序</option>
                    <option value="item">按项目排序</option>
                </select>
                <button class="sp-linkbtn primary" onclick="Sponsor.loadDonors(1)"><i class="fa fa-search"></i> 查询</button>
            </div>
            <div class="sp-table-wrap">
                <table class="sp-table">
                    <thead>
                        <tr><th style="width:200px;">赞赏人</th><th style="width:130px;">赞赏项目</th><th style="width:90px;">金额</th><th style="width:100px;">支付方式</th><th>留言</th><th style="width:150px;">时间</th></tr>
                    </thead>
                    <tbody id="dnList"></tbody>
                </table>
            </div>
            <div class="sp-pager" id="dnPager"></div>
        </div>
    </div>

    <!-- 关于 -->
    <div class="sp-pane" id="pane-about">
        <div class="sp-card">
            <h3><i class="fa fa-server"></i> 运行环境</h3>
            <table class="sp-info">
                <tr><td>程序名称</td><td id="abName">小杰云商城</td></tr>
                <tr><td>当前版本</td><td id="abLocal">-</td></tr>
                <tr><td>最新版本</td><td id="abLatest">-</td></tr>
                <tr><td>运行环境</td><td id="abRuntime">PHP <?php echo PHP_VERSION; ?></td></tr>
                <tr><td>站点标识</td><td id="abSite">-</td></tr>
                <tr><td>数据来源</td><td id="abSource">-</td></tr>
                <tr><td>最后同步</td><td id="abLast">-</td></tr>
            </table>
        </div>
        <div class="sp-card">
            <h3><i class="fa fa-link"></i> 相关链接</h3>
            <div id="abLinks"><span class="sp-note">暂无</span></div>
        </div>
        <div class="sp-card">
            <h3><i class="fa fa-file-text-o"></i> 说明与条款</h3>
            <ul class="sp-terms">
                <li>赞赏为自愿行为，不构成任何商品或服务承诺；涉及退款等问题请联系开发者。</li>
                <li>赞赏名单默认公开昵称与金额，如需匿名或下架，请联系开发者处理。</li>
                <li>赞赏人可附带个人链接，填写后点击昵称即可访问；未填写则不会跳转。</li>
            </ul>
        </div>
    </div>

</div>

<div id="spToast"><div class="t"></div></div>

<script>
var Sponsor = (function () {
    var state = { tiers: [], currentTier: '', page: 1, pages: 1, syncing: false };

    function toast(msg, sec) {
        var box = document.getElementById('spToast');
        box.querySelector('.t').innerText = msg;
        box.style.display = 'block';
        clearTimeout(box._t);
        box._t = setTimeout(function () { box.style.display = 'none'; }, sec || 2400);
    }

    function esc(s) {
        if (s === null || s === undefined) return '';
        return String(s).replace(/[&<>"']/g, function (c) {
            return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c];
        });
    }

    /** 只放行 http/https，防止 javascript: 等伪协议 */
    function safeUrl(u) {
        u = String(u === null || u === undefined ? '' : u).trim();
        if (!u) return '';
        if (/^https?:\/\//i.test(u)) return u;
        if (/^\/\//.test(u)) return 'https:' + u;
        return '';
    }

    function get(act, data, cb) {
        $.get('./about_ajax.php', $.extend({act: act, _: Date.now()}, data || {}), function (res) {
            if (!res || res.code !== 0) {
                if (res && res.code !== undefined && res.code !== 0) toast(res.msg || '请求失败');
                if (cb) cb(false, res);
                return;
            }
            if (cb) cb(true, res.data);
        }, 'json').fail(function () { toast('网络异常，请稍后重试'); if (cb) cb(false, null); });
    }

    function money(n) {
        n = parseFloat(n || 0);
        if (!n) return '';
        return '￥' + n.toFixed(2).replace(/\.00$/, '');
    }

    function srcText(s) {
        return {remote: '服务器实时', cache: '本地缓存', default: '内置默认', none: '无数据'}[s] || s || '-';
    }

    function setConn(source, text) {
        var el = document.getElementById('stConn');
        var cls = source === 'remote' ? 'ok' : (source === 'cache' ? 'warn' : 'err');
        el.innerHTML = '<span class="sp-pill ' + cls + (text ? ' live' : '') + '">'
            + (text ? '<span class="dt"></span>' + esc(text) : esc(srcText(source))) + '</span>';
    }

    /* 赞赏项目：物品名 与 金额 彼此独立（或） */
    function tierCard(t) {
        var h = '';
        h += '<div class="sp-tier" data-id="' + esc(t.remote_id) + '" onclick="Sponsor.pickTier(\'' + esc(t.remote_id) + '\',' + (parseFloat(t.amount) || 0) + ')">';
        h += '<div class="ti"><i class="fa ' + esc(t.icon || 'fa-gift') + '"></i></div>';
        var hasName = !!((t.name || '').toString().trim());
        var hasAmt = !!(parseFloat(t.amount) || 0);
        if (hasName) h += '<div class="tn">' + esc(t.name) + '</div>';
        if (hasAmt)  h += '<div class="ta">' + money(t.amount) + '</div>';
        if (!hasName && !hasAmt) h += '<div class="tn">自由赞赏</div>';
        if (t.intro) h += '<div class="td">' + esc(t.intro) + '</div>';
        if (t.pay_type) h += '<div class="tp">支持：' + esc(t.pay_type) + '</div>';
        h += '</div>';
        return h;
    }

    function renderTiers(w) {
        var list = (w && w.data) || [];
        state.tiers = list;
        var box = document.getElementById('trBox');
        var sel = document.getElementById('dnItem');
        var cur = sel.value;

        var opts = '<option value="">全部项目</option>';
        list.forEach(function (t) {
            var lbl = (t.name && String(t.name).trim()) ? t.name : (parseFloat(t.amount) ? money(t.amount) : '自由赞赏');
            opts += '<option value="' + esc(t.name || '') + '">' + esc(lbl) + '</option>';
        });
        sel.innerHTML = opts;
        sel.value = cur;

        if (!list.length) {
            box.className = '';
            box.innerHTML = '<div class="sp-empty"><i class="fa fa-gift"></i>暂无赞赏项目，请先在开发者服务器端配置</div>';
            return;
        }
        box.className = 'sp-tier-grid';
        box.innerHTML = list.map(tierCard).join('');
        if (!state.currentTier && list.length) state.currentTier = list[0].remote_id;
        highlightTier();
    }

    function highlightTier() {
        var els = document.getElementById('trBox').getElementsByClassName('sp-tier');
        for (var i = 0; i < els.length; i++) {
            els[i].className = 'sp-tier' + (els[i].getAttribute('data-id') === state.currentTier ? ' active' : '');
        }
    }

    function imgHtml(src) {
        if (!src) return '<span class="sp-note">未返回二维码</span>';
        return '<img src="' + esc(src) + '" onerror="this.parentNode.innerHTML=\'<span class=&quot;sp-note&quot;>二维码加载失败</span>\'">';
    }

    function renderQr(w) {
        var d = (w && w.data) || {};
        var rec = d.receive || (d.image || d.url || d.qrcode ? d : {});
        document.getElementById('qrRecvImg').innerHTML = imgHtml(rec.image || rec.url || rec.qrcode);
        document.getElementById('qrRecvSub').innerText = rec.title || '赞赏收款码';
        var rm = [];
        if (rec.amount) rm.push('金额：<b class="sp-amt">' + money(rec.amount) + '</b>');
        if (rec.pay_type) rm.push('收款方式：' + esc(rec.pay_type));
        if (rec.note) rm.push(esc(rec.note));
        if (rec.expire) rm.push('有效期至：' + esc(rec.expire));
        document.getElementById('qrRecvMeta').innerHTML = rm.join('<br>') || '<span class="sp-note">无附加信息</span>';
    }

        // 版本与更新日志
    function renderVersion(w) {
        var d = (w && w.data) || {};
        document.getElementById('verLocal').innerText = d.local_version || '-';
        document.getElementById('abLocal').innerText = d.local_version || '-';
        document.getElementById('verLatest').innerText = d.latest_version || '-';
        document.getElementById('abLatest').innerText = (d.latest_version || '-')
            + (d.latest_channel ? '（' + d.latest_channel + '）' : '');

        var st = document.getElementById('verState');
        if (!d.latest_version) {
            st.innerHTML = '<span class="sp-pill ghost">未知</span>';
        } else if (d.has_update) {
            st.innerHTML = d.is_force
                ? '<span class="sp-pill err">需强制更新</span>'
                : '<span class="sp-pill warn">有新版本</span>';
        } else {
            st.innerHTML = '<span class="sp-pill ok">已是最新</span>';
        }

        var log = d.changelog || [];
        var box = document.getElementById('logBox');
        if (!log.length) {
            box.innerHTML = '<div class="sp-empty"><i class="fa fa-history"></i>暂无更新日志</div>';
            return;
        }
        box.innerHTML = '<div class="sp-timeline">' + log.map(function (x) {
            var h = '<div class="tl-item"><div class="tl-head">';
            h += '<span class="tl-ver">' + esc(x.version || '版本更新') + '</span>';
            if (x.channel) h += '<span class="sp-pill ghost" style="background:#eef2ff;color:#4f46e5;">' + esc(x.channel) + '</span>';
            if (x.date) h += '<span class="tl-date">' + esc(x.date) + '</span>';
            h += '</div>';
            if (x.title) h += '<div class="tl-title">' + esc(x.title) + '</div>';
            var lines = String(x.content || '').split('\n').filter(function (s) { return s.trim(); });
            if (lines.length) {
                h += '<ul class="tl-list">' + lines.map(function (s) { return '<li>' + esc(s.trim()) + '</li>'; }).join('') + '</ul>';
            }
            h += '</div>';
            return h;
        }).join('') + '</div>';
    }

        // 赞赏名单（链接可选）
    function nameCell(r) {
        var av = r.avatar
            ? '<img src="' + esc(r.avatar) + '" onerror="this.style.display=\'none\'">'
            : '<span class="wa">' + esc((r.name || '?').substr(0, 1)) + '</span>';
        var u = safeUrl(r.url);
        var nm = esc(r.name || '匿名好心人');
        var inner = u
            ? '<a href="' + esc(u) + '" target="_blank" rel="noopener noreferrer" onclick="event.stopPropagation()">' + nm + ' <i class="fa fa-external-link ext"></i></a>'
            : nm;
        return '<div class="cell-name">' + av + '<span>' + inner + '</span></div>';
    }

    function renderDonors(d) {
        var list = d.list || [];
        var tbody = document.getElementById('dnList');
        if (!list.length) {
            tbody.innerHTML = '<tr><td colspan="6"><div class="sp-empty"><i class="fa fa-heart-o"></i>暂无赞赏记录，点击「同步最新」从服务器拉取</div></td></tr>';
        } else {
            tbody.innerHTML = list.map(function (r) {
                var u = safeUrl(r.url);
                var tr = '<tr' + (u ? ' class="row-link" data-url="' + esc(u) + '" onclick="Sponsor.openUrl(this)"' : '') + '>';
                tr += '<td>' + nameCell(r) + '</td>';
                tr += '<td>' + (r.item ? esc(r.item) : '<span class="sp-note">-</span>') + '</td>';
                tr += '<td>' + (parseFloat(r.amount) ? '<span class="sp-amt">' + money(r.amount) + '</span>' : '<span class="sp-note">-</span>') + '</td>';
                tr += '<td>' + (r.pay_type ? esc(r.pay_type) : '<span class="sp-note">-</span>') + '</td>';
                tr += '<td>' + (r.message ? esc(r.message) : '<span class="sp-note">-</span>') + '</td>';
                tr += '<td class="sp-note">' + esc(r.donate_time || '') + '</td>';
                tr += '</tr>';
                return tr;
            }).join('');
        }
        state.pages = d.pages || 1;
        state.page = d.page || 1;
        var pg = [];
        for (var i = 1; i <= state.pages; i++) {
            if (state.pages > 8 && i > 3 && i < state.pages - 2) { if (i == 4) pg.push('<a href="javascript:void(0)">…</a>'); continue; }
            pg.push('<a href="javascript:void(0)" class="' + (i == state.page ? 'active' : '') + '" onclick="Sponsor.loadDonors(' + i + ')">' + i + '</a>');
        }
        document.getElementById('dnPager').innerHTML = '共 ' + (d.total || 0) + ' 条 ' + pg.join('');
        renderStats(d.stats, 'dn');
    }

    function renderStats(s, pfx) {
        s = s || {};
        var P = pfx || 'ov';
        document.getElementById(P + 'Count').innerText = s.count || 0;
        document.getElementById(P + 'Total').innerText = money(s.total) || '￥0';
        document.getElementById(P + 'Month').innerText = (money(s.month ? s.month.total : 0) || '￥0') + ' / ' + (s.month ? s.month.count : 0) + ' 笔';
        document.getElementById(P + 'Today').innerText = (money(s.today ? s.today.total : 0) || '￥0') + ' / ' + (s.today ? s.today.count : 0) + ' 笔';

        var items = s.byItem || [], max = 0;
        items.forEach(function (x) { if (parseFloat(x.total) > max) max = parseFloat(x.total); });
        var barHtml = items.length ? items.map(function (x) {
            var w = max > 0 ? Math.round(parseFloat(x.total) / max * 100) : 0;
            return '<div class="sp-bar"><div class="bt"><span>' + esc(x.item) + '</span>'
                + '<span><span class="amt">' + (money(x.total) || '￥0') + '</span> <span class="sp-note">' + x.cnt + ' 笔</span></span></div>'
                + '<div class="bg"><i style="width:' + w + '%;"></i></div></div>';
        }).join('') : '<span class="sp-note">暂无数据</span>';
        if (document.getElementById('dnByItem')) document.getElementById('dnByItem').innerHTML = barHtml;

        var top = s.top || [];
        var wall = top.length ? top.map(function (x) {
            var u = safeUrl(x.url);
            var av = x.avatar
                ? '<img src="' + esc(x.avatar) + '" onerror="this.style.display=\'none\'">'
                : '<span class="wa">' + esc((x.name || '?').substr(0, 1)) + '</span>';
            var txt = esc(x.name) + (parseFloat(x.amount) ? ' <b>' + money(x.amount) + '</b>' : '');
            if (u) {
                return '<a class="sp-wall-item" href="' + esc(u) + '" target="_blank" rel="noopener noreferrer">'
                    + av + txt + ' <i class="fa fa-external-link lk"></i></a>';
            }
            return '<span class="sp-wall-item">' + av + txt + '</span>';
        }).join('') : '<span class="sp-note">暂无数据</span>';
        var w1 = document.getElementById('ovTop'), w2 = document.getElementById('dnTop');
        if (w1) w1.innerHTML = wall;
        if (w2) w2.innerHTML = wall;
    }

    function renderInfo(w) {
        var d = w.data || {}, p = d.program || {};
        document.getElementById('spName').innerText = p.name || '小杰云商城';
        document.getElementById('abName').innerText = p.name || '小杰云商城';
        document.getElementById('spIntro').innerText = (p.intro || '').split('\n')[0] || '暂无介绍';
        document.getElementById('ovIntro').innerHTML =
            '<div>' + esc(p.intro || '暂无介绍').replace(/\n/g, '<br>') + '</div>';
        if (p.runtime) document.getElementById('abRuntime').innerText = p.runtime;
        if (p.logo) {
            document.getElementById('spLogo').innerHTML =
                '<img src="' + esc(p.logo) + '" onerror="this.parentNode.innerHTML=\'<i class=&quot;fa fa-cube&quot;></i>\'">';
        }
        var off = document.getElementById('spOfficial');
        if (p.official && safeUrl(p.official)) { off.href = safeUrl(p.official); off.style.display = ''; }

        var feats = d.features || [];
        var fHtml = feats.length
            ? feats.map(featureCard).join('')
            : '<div class="sp-empty"><i class="fa fa-cubes"></i>暂无功能数据</div>';
        var ovF = document.getElementById('ovFeatures');
        var ftA = document.getElementById('ftAll');
        if (feats.length) {
            ovF.className = 'sp-grid'; ftA.className = 'sp-grid';
                        // 概览只展示前 8 项
            ovF.innerHTML = feats.slice(0, 8).map(featureCard).join('');
            ftA.innerHTML = fHtml;
        } else {
            ovF.className = ''; ftA.className = '';
            ovF.innerHTML = fHtml; ftA.innerHTML = fHtml;
        }

        var devs = d.developers || [];
        var dHtml = devs.length
            ? devs.map(memberCard).join('')
            : '<div class="sp-empty"><i class="fa fa-user-o"></i>暂无开发人员信息</div>';
        var ovT = document.getElementById('ovTeam');
        var tmA = document.getElementById('tmAll');
        if (devs.length) { ovT.className = 'sp-team'; tmA.className = 'sp-team'; }
        else { ovT.className = ''; tmA.className = ''; }
        ovT.innerHTML = dHtml; tmA.innerHTML = dHtml;

        var lk = d.links || [];
        document.getElementById('abLinks').innerHTML = lk.length ? lk.map(function (x) {
            var u = safeUrl(x.url || '');
            if (!u) return '';
            return '<a href="' + esc(u) + '" target="_blank" rel="noopener noreferrer" class="sp-linkbtn" style="margin:0 8px 8px 0;">' + esc(x.name || x.title || u) + '</a>';
        }).join('') || '<span class="sp-note">暂无</span>' : '<span class="sp-note">暂无</span>';

        if (d.notice) {
            document.getElementById('spNotice').innerHTML =
                '<div class="sp-alert info"><i class="fa fa-bullhorn"></i><span>' + esc(d.notice) + '</span></div>';
        }
    }

    function featureCard(f) {
        return '<div class="sp-feature"><div class="fi"><i class="fa ' + esc(f.icon || 'fa-check') + '"></i></div>'
            + '<h5>' + esc(f.title || f.name || '') + '</h5><p>' + esc(f.desc || '') + '</p></div>';
    }

    function memberCard(p) {
        var c = p.contact || {};
        var av = p.avatar
            ? '<img class="sp-avatar" src="' + esc(p.avatar) + '" onerror="this.style.display=\'none\'">'
            : '<div class="sp-avatar-txt">' + esc((p.name || '?').substr(0, 1)) + '</div>';
        var ct = [];
        if (c.qq) ct.push('<span><i class="fa fa-qq"></i> ' + esc(c.qq) + '</span>');
        if (c.email) ct.push('<span><i class="fa fa-envelope"></i> ' + esc(c.email) + '</span>');
        if (c.homepage && safeUrl(c.homepage)) {
            ct.push('<span><a href="' + esc(safeUrl(c.homepage)) + '" target="_blank" rel="noopener noreferrer" style="color:inherit;"><i class="fa fa-globe"></i> 主页</a></span>');
        }
        return '<div class="sp-member">' + av
            + '<div><div class="mn">' + esc(p.name || '') + '</div>'
            + '<div class="mr">' + esc(p.role || '开发') + '</div>'
            + '<div class="md">' + esc(p.desc || '') + '</div>'
            + (ct.length ? '<div class="mc">' + ct.join('') + '</div>' : '') + '</div></div>';
    }

    function applyAll(d) {
        renderInfo(d.info);
        renderVersion(d.version);
        renderTiers(d.tiers);
        renderQr(d.qrcode);
        renderStats(d.stats, 'ov');
        renderStats(d.stats, 'dn');

        document.getElementById('abSite').innerText = (d.config && d.config.site_key) || '-';
        document.getElementById('stLast').innerText = d.last_sync || '从未同步';
        document.getElementById('abLast').innerText = d.last_sync || '从未同步';
        document.getElementById('abSource').innerText = srcText(d.info.source);
        document.getElementById('stSource').innerText = srcText(d.info.source);

        setConn(d.info.source, '');

        warnIfDbError(d.db_warn);
    }

        // 本地缓存写入异常时的提示
    function warnIfDbError(isWarn) {
        var box = document.getElementById('spDbWarn');
        if (isWarn) {
            box.style.display = 'block';
            box.innerHTML = '<div class="sp-alert warn"><i class="fa fa-database"></i><span>'
                + '本地缓存写入异常，本次数据未能保存到数据库，下次进入可能回退到旧数据。</span></div>';
        } else {
            box.style.display = 'none';
            box.innerHTML = '';
        }
    }

    return {
        state: state,
        toast: toast,

        init: function () {
            var self = this;
            $('.sp-tabs a').on('click', function () {
                var a = this;
                $('.sp-tabs a').removeClass('active');
                $(a).addClass('active');
                $('.sp-pane').removeClass('active');
                $('#' + $(a).attr('data-tab')).addClass('sp-pane active');
            });
            $('#dnKw').on('keydown', function (e) { if (e.keyCode === 13) self.loadDonors(1); });
            $('#dnItem,#dnOrder').on('change', function () { self.loadDonors(1); });
            this.boot();
        },

        boot: function () {
            var self = this;
            setConn('default', '加载中');
            get('boot', {}, function (ok, d) {
                if (!ok) { setConn('err', '连接失败'); return; }
                applyAll(d);
                self.loadDonors(1);
                if (d.need_sync) self.sync(false);
            });
        },

        sync: function (manual) {
            var self = this;
            if (self.syncing) return;
            self.syncing = true;
            if (manual) { setConn('cache', '同步中'); toast('正在同步…', 1500); }
            get('sync', {}, function (ok, d) {
                self.syncing = false;
                if (!ok) { setConn('err', '同步失败'); return; }
                applyAll(d);
                self.loadDonors(1);
                if (manual) toast(d.msg || '同步完成', 2200);
                else setConn(d.info.source, '');
            });
        },

        loadVersion: function (force) {
            get('get_version', {force: force ? 1 : 0}, function (ok, w) {
                if (!ok) { toast('版本信息获取失败'); return; }
                renderVersion(w);
                if (force) toast('版本信息已刷新', 1800);
            });
        },

        loadDonors: function (page) {
            state.page = page || 1;
            get('get_donors', {
                page: state.page, limit: 20,
                kw: document.getElementById('dnKw').value,
                item: document.getElementById('dnItem').value,
                order: document.getElementById('dnOrder').value
            }, function (ok, d) { if (ok) renderDonors(d); });
        },

        pickTier: function (id, amount) {
            state.currentTier = id;
            highlightTier();
            this.loadQrcode(false, id, amount);
        },

        loadQrcode: function (force, id, amount) {
            var tid = id || state.currentTier;
            get('get_qrcode', {tier_id: tid, amount: amount || 0, force: force ? 1 : 0}, function (ok, w) {
                if (ok) renderQr(w);
            });
        },

        openUrl: function (el) {
            var u = safeUrl(el ? el.getAttribute('data-url') : '');
            if (u) window.open(u, '_blank', 'noopener');
        },

        clearCache: function () {
            LA.confirm('确定清空本地缓存的赞赏数据吗？清空后需要重新从服务器同步。', function(){
            var self = this;
            $.post('./about_ajax.php?act=clear', {}, function (res) {
                if (res && res.code === 0) { toast('已清空', 1800); self.boot(); }
                else toast((res && res.msg) || '清空失败');
            }, 'json').fail(function () { toast('网络异常，请稍后重试'); });
            });
        }
    };
})();

$(function () { Sponsor.init(); });
</script>

</div>
</div>

</body>
</html>
