<?php
include("../includes/common.php");
$title = '系统更新中心';
if ($islogin != 1) {
    exit("<script>window.location.href='./login.php';</script>");
}
include './head.php';
?>

<style>
/* 基础 */
.upd-wrap { padding: 20px; max-width: 1200px; margin: 0 auto; }
.upd-wrap * { box-sizing: border-box; }

/* 页面标题 */
.upd-header {
    display: flex; align-items: center; justify-content: space-between;
    margin-bottom: 24px; flex-wrap: wrap; gap: 12px;
}
.upd-header h2 {
    margin: 0; font-size: 24px; font-weight: 700; color: #1e293b;
    display: flex; align-items: center; gap: 12px;
}
.upd-header h2 i {
    width: 44px; height: 44px; border-radius: 12px;
    background: linear-gradient(135deg, #6366f1, #8b5cf6);
    color: #fff; display: flex; align-items: center; justify-content: center;
    font-size: 20px; box-shadow: 0 4px 12px rgba(99,102,241,0.3);
}

/* 状态横幅 */
.upd-status {
    background: #fff; border-radius: 16px; padding: 20px 24px;
    margin-bottom: 24px; display: flex; align-items: center; gap: 16px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.08); border: 1px solid #e2e8f0;
    transition: all 0.3s ease;
}
.upd-status.ok { border-color: #86efac; background: linear-gradient(135deg, #f0fdf4, #fff); }
.upd-status.warn { border-color: #fde68a; background: linear-gradient(135deg, #fffbeb, #fff); }
.upd-status.err { border-color: #fca5a5; background: linear-gradient(135deg, #fef2f2, #fff); }
.upd-status .st-icon {
    width: 48px; height: 48px; border-radius: 14px;
    display: flex; align-items: center; justify-content: center; font-size: 22px;
    flex-shrink: 0; transition: all 0.3s;
}
.upd-status.ok .st-icon { background: #dcfce7; color: #16a34a; }
.upd-status.warn .st-icon { background: #fef3c7; color: #d97706; }
.upd-status.err .st-icon { background: #fee2e2; color: #dc2626; }
.upd-status .st-info { flex: 1; }
.upd-status .st-info h4 { margin: 0 0 4px 0; font-size: 16px; font-weight: 600; color: #1e293b; }
.upd-status .st-info p { margin: 0; font-size: 13px; color: #64748b; }

/* 网格布局 */
.upd-grid { display: grid; gap: 20px; margin-bottom: 24px; }
.upd-grid.cols-4 { grid-template-columns: repeat(4, 1fr); }
.upd-grid.cols-2 { grid-template-columns: repeat(2, 1fr); }
@media (max-width: 992px) { .upd-grid.cols-4 { grid-template-columns: repeat(2, 1fr); } }
@media (max-width: 576px) { .upd-grid.cols-4, .upd-grid.cols-2 { grid-template-columns: 1fr; } }

/* 卡片基础 */
.upd-card {
    background: #fff; border-radius: 16px; padding: 24px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.06); border: 1px solid #e2e8f0;
    transition: all 0.3s ease;
}
.upd-card:hover { box-shadow: 0 4px 20px rgba(0,0,0,0.08); }
.upd-card .uc-title {
    font-size: 15px; font-weight: 600; color: #334155;
    margin-bottom: 16px; display: flex; align-items: center; gap: 8px;
}
.upd-card .uc-title i { color: #94a3b8; font-size: 14px; }

/* 环境卡片 */
.env-box {
    display: flex; align-items: center; gap: 14px; padding: 20px;
    border-radius: 14px; background: #f8fafc; border: 1px solid #e2e8f0;
    transition: all 0.3s ease; position: relative; overflow: hidden;
}
.env-box::after {
    content: ''; position: absolute; top: 0; right: 0; width: 60px; height: 60px;
    background: radial-gradient(circle at top right, rgba(99,102,241,0.06), transparent 70%);
}
.env-box:hover { transform: translateY(-2px); border-color: #c7d2fe; }
.env-box.ok { border-color: #86efac; background: linear-gradient(135deg, #f0fdf4, #f8fafc); }
.env-box.ok::after { background: radial-gradient(circle at top right, rgba(22,163,74,0.08), transparent 70%); }
.env-box.err { border-color: #fca5a5; background: linear-gradient(135deg, #fef2f2, #f8fafc); }
.env-box.err::after { background: radial-gradient(circle at top right, rgba(220,38,38,0.08), transparent 70%); }
.env-box .eb-icon {
    width: 42px; height: 42px; border-radius: 10px;
    display: flex; align-items: center; justify-content: center; font-size: 18px;
    flex-shrink: 0; background: #e0e7ff; color: #6366f1;
}
.env-box.ok .eb-icon { background: #dcfce7; color: #16a34a; }
.env-box.err .eb-icon { background: #fee2e2; color: #dc2626; }
.env-box .eb-info { flex: 1; position: relative; z-index: 1; }
.env-box .eb-info .eb-name { font-size: 12px; color: #64748b; margin-bottom: 3px; text-transform: uppercase; letter-spacing: 0.5px; }
.env-box .eb-info .eb-val { font-size: 15px; font-weight: 700; color: #1e293b; }
.env-box .eb-tag {
    font-size: 11px; padding: 3px 10px; border-radius: 20px; font-weight: 600;
    flex-shrink: 0; position: relative; z-index: 1;
}
.env-box.ok .eb-tag { background: #dcfce7; color: #15803d; }
.env-box.err .eb-tag { background: #fee2e2; color: #b91c1c; }
.env-box .eb-tag.loading { background: #e0e7ff; color: #4f46e5; }

/* 版本卡片 */
.ver-card { padding: 0; overflow: hidden; }
.ver-card .vc-head {
    padding: 18px 24px; background: linear-gradient(135deg, #f8fafc, #f1f5f9);
    border-bottom: 1px solid #e2e8f0; display: flex; align-items: center; gap: 10px;
}
.ver-card .vc-head i { font-size: 18px; }
.ver-card .vc-head h4 { margin: 0; font-size: 15px; font-weight: 600; color: #475569; }
.ver-card .vc-body { padding: 20px 24px; }
.ver-card .vc-row {
    display: flex; justify-content: space-between; align-items: center;
    padding: 10px 0; font-size: 14px; border-bottom: 1px solid #f1f5f9;
}
.ver-card .vc-row:last-child { border-bottom: none; }
.ver-card .vc-row .vc-lbl { color: #64748b; }
.ver-card .vc-row .vc-val { font-weight: 600; color: #1e293b; }

.ch-pill {
    display: inline-block; padding: 2px 8px; border-radius: 6px;
    font-size: 11px; margin-left: 6px; font-weight: 600;
}
.ch-pill.preview { background: #fef3c7; color: #92400e; }
.ch-pill.beta { background: #dbeafe; color: #1e40af; }
.ch-pill.rc { background: #e0e7ff; color: #4338ca; }
.ch-pill.stable { background: #dcfce7; color: #166534; }

/* 更新详情卡片 */
.upd-detail {
    display: none; margin-bottom: 24px;
    background: #fff; border-radius: 16px; overflow: hidden;
    box-shadow: 0 1px 3px rgba(0,0,0,0.06); border: 1px solid #e2e8f0;
    animation: slideDown 0.4s ease;
}
.upd-detail.show { display: block; }
@keyframes slideDown {
    from { opacity: 0; transform: translateY(-12px); }
    to { opacity: 1; transform: translateY(0); }
}
.upd-detail .ud-head {
    padding: 18px 24px; background: linear-gradient(135deg, #eff6ff, #f8fafc);
    border-bottom: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: space-between;
}
.upd-detail .ud-head h4 { margin: 0; font-size: 16px; font-weight: 600; color: #1e293b; display: flex; align-items: center; gap: 8px; }
.upd-detail .ud-head .ud-badge {
    font-size: 12px; padding: 4px 12px; border-radius: 20px; font-weight: 600;
}
.ud-badge.force { background: #fee2e2; color: #dc2626; }
.ud-badge.optional { background: #dbeafe; color: #1d4ed8; }
.ud-badge.direct { background: #fef3c7; color: #92400e; }
.upd-detail .ud-body {
    padding: 20px 24px; background: #fafafa;
    font-size: 14px; line-height: 1.8; color: #475569;
    max-height: 240px; overflow-y: auto;
}
.upd-detail .ud-body p { margin: 0 0 6px 0; }
.upd-detail .ud-foot {
    padding: 16px 24px; border-top: 1px solid #e2e8f0;
    display: flex; gap: 10px; flex-wrap: wrap;
}

/* 按钮 */
.upd-btn {
    padding: 10px 22px; border-radius: 10px; font-size: 14px;
    font-weight: 600; border: none; cursor: pointer;
    display: inline-flex; align-items: center; gap: 8px;
    transition: all 0.2s ease; position: relative; overflow: hidden;
}
.upd-btn::before {
    content: ''; position: absolute; top: 0; left: -100%; width: 100%; height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
    transition: left 0.5s;
}
.upd-btn:hover::before { left: 100%; }
.upd-btn:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(0,0,0,0.15); }
.upd-btn:disabled { opacity: 0.5; cursor: not-allowed; transform: none; }
.upd-btn:disabled::before { display: none; }
.upd-btn.primary { background: linear-gradient(135deg, #6366f1, #8b5cf6); color: #fff; box-shadow: 0 4px 12px rgba(99,102,241,0.3); }
.upd-btn.success { background: linear-gradient(135deg, #10b981, #059669); color: #fff; box-shadow: 0 4px 12px rgba(16,185,129,0.3); }
.upd-btn.warning { background: linear-gradient(135deg, #f59e0b, #d97706); color: #fff; box-shadow: 0 4px 12px rgba(245,158,11,0.3); }
.upd-btn.danger { background: linear-gradient(135deg, #ef4444, #dc2626); color: #fff; box-shadow: 0 4px 12px rgba(239,68,68,0.3); }
.upd-btn.ghost { background: #f1f5f9; color: #475569; box-shadow: none; }
.upd-btn.ghost:hover { background: #e2e8f0; }

/* 进度条 */
.upd-progress {
    display: none; margin-bottom: 24px;
    background: #fff; border-radius: 16px; padding: 20px 24px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.06); border: 1px solid #e2e8f0;
}
.upd-progress.show { display: block; }
.upd-progress .pg-head {
    display: flex; justify-content: space-between; align-items: center;
    margin-bottom: 12px;
}
.upd-progress .pg-head span { font-size: 14px; color: #475569; }
.upd-progress .pg-head .pg-pct { font-weight: 700; color: #6366f1; }
.upd-progress .pg-bar {
    height: 8px; border-radius: 4px; background: #e2e8f0; overflow: hidden;
}
.upd-progress .pg-fill {
    height: 100%; border-radius: 4px;
    background: linear-gradient(90deg, #6366f1, #8b5cf6, #a78bfa);
    background-size: 200% 100%; animation: shimmer 2s infinite;
    transition: width 0.4s ease;
}
@keyframes shimmer {
    0% { background-position: 200% 0; }
    100% { background-position: -200% 0; }
}

/* 配置区 */
.cfg-row {
    display: flex; align-items: center; padding: 14px 0;
    border-bottom: 1px solid #f1f5f9;
}
.cfg-row:last-child { border-bottom: none; }
.cfg-row .cfg-lbl {
    width: 120px; font-size: 14px; font-weight: 500; color: #334155;
}
@media (max-width: 576px) {
    .cfg-row { flex-direction: column; align-items: flex-start; gap: 8px; }
    .cfg-row .cfg-lbl { width: auto; }
}

/* 开关 */
.xj-toggle {
    position: relative; display: inline-block; width: 48px; height: 26px;
}
.xj-toggle input { opacity: 0; width: 0; height: 0; }
.xj-toggle .tgl {
    position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0;
    background: #cbd5e1; border-radius: 26px; transition: 0.3s;
}
.xj-toggle .tgl::before {
    content: ''; position: absolute; height: 20px; width: 20px;
    left: 3px; bottom: 3px; background: #fff; border-radius: 50%;
    transition: 0.3s; box-shadow: 0 1px 3px rgba(0,0,0,0.2);
}
.xj-toggle input:checked + .tgl { background: linear-gradient(135deg, #6366f1, #8b5cf6); }
.xj-toggle input:checked + .tgl::before { transform: translateX(22px); }

/* 通道标签 */
.ch-tags { display: flex; gap: 8px; flex-wrap: wrap; }
.ch-tag {
    padding: 4px 12px; border-radius: 8px; font-size: 12px; font-weight: 600;
    background: #f1f5f9; color: #64748b; border: 1px solid #e2e8f0;
    transition: all 0.2s;
}
.ch-tag:hover { background: #e0e7ff; color: #4f46e5; border-color: #c7d2fe; }

/* 历史记录 */
.his-empty {
    text-align: center; padding: 48px; color: #94a3b8;
}
.his-empty i { font-size: 48px; margin-bottom: 16px; display: block; opacity: 0.3; }

.his-item {
    padding: 16px; border-radius: 12px; margin-bottom: 10px;
    background: #f8fafc; border: 1px solid #e2e8f0;
    transition: all 0.2s; position: relative;
}
.his-item:hover { background: #f1f5f9; border-color: #cbd5e1; transform: translateX(4px); }
.his-item::before {
    content: ''; position: absolute; left: 0; top: 12px; bottom: 12px; width: 3px;
    border-radius: 0 3px 3px 0; background: #cbd5e1; transition: all 0.2s;
}
.his-item.ok::before { background: #22c55e; }
.his-item.fail::before { background: #ef4444; }
.his-item .hi-top {
    display: flex; justify-content: space-between; align-items: center;
    margin-bottom: 6px;
}
.his-check { cursor: pointer; }
.his-item.selected { background: #e0e7ff; border-color: #c7d2fe; }
.his-item .hi-top .hi-ver { font-weight: 700; font-size: 14px; color: #1e293b; }
.his-item .hi-top .hi-time { font-size: 12px; color: #94a3b8; }
.his-item .hi-mid {
    font-size: 13px; color: #64748b; display: flex; gap: 12px; flex-wrap: wrap;
}
.his-item .hi-mid .hi-st { font-weight: 600; }
.his-item .hi-mid .hi-st.ok { color: #16a34a; }
.his-item .hi-mid .hi-st.fail { color: #dc2626; }
.his-item .hi-msg { font-size: 12px; color: #94a3b8; margin-top: 6px; }

/* 活动列表 */
.act-empty {
    text-align: center; padding: 48px; color: #94a3b8;
}
.act-empty i { font-size: 48px; margin-bottom: 16px; display: block; opacity: 0.3; }

.act-item {
    padding: 18px; border-radius: 12px; background: #f8fafc;
    border: 1px solid #e2e8f0; margin-bottom: 10px; cursor: pointer;
    display: flex; justify-content: space-between; align-items: center;
    transition: all 0.25s ease;
}
.act-item:hover {
    background: #fff; border-color: #c7d2fe;
    box-shadow: 0 4px 12px rgba(99,102,241,0.1);
    transform: translateX(6px);
}
.act-item .act-info .act-name { font-size: 15px; font-weight: 700; color: #1e293b; margin-bottom: 4px; }
.act-item .act-info .act-meta { font-size: 12px; color: #64748b; }
.act-item .act-arrow { color: #cbd5e1; transition: all 0.2s; }
.act-item:hover .act-arrow { color: #6366f1; transform: translateX(4px); }

/* 骨架屏 */
.skel {
    background: linear-gradient(90deg, #e2e8f0 25%, #f1f5f9 50%, #e2e8f0 75%);
    background-size: 200% 100%; animation: skel-anim 1.5s infinite;
    border-radius: 4px; display: inline-block;
}
@keyframes skel-anim {
    0% { background-position: 200% 0; }
    100% { background-position: -200% 0; }
}

/* 模态框内表单 */
.upd-modal-form .form-group { margin-bottom: 16px; }
.upd-modal-form label { font-weight: 500; margin-bottom: 6px; display: block; color: #374151; }
.upd-modal-form .form-control { border-radius: 8px; border: 1px solid #d1d5db; padding: 10px 12px; }
.upd-modal-form .form-control:focus { border-color: #6366f1; box-shadow: 0 0 0 3px rgba(99,102,241,0.1); }

/* 备份表格 */
.bk-table { width: 100%; border-collapse: collapse; font-size: 13px; }
.bk-table th { text-align: left; padding: 10px 12px; background: #f8fafc; color: #64748b; font-weight: 600; border-bottom: 1px solid #e2e8f0; }
.bk-table td { padding: 10px 12px; border-bottom: 1px solid #f1f5f9; color: #334155; }
.bk-table tr:hover td { background: #f8fafc; }
.bk-table code { background: #f1f5f9; padding: 2px 6px; border-radius: 4px; font-size: 11px; color: #475569; }
.bk-btn { padding: 4px 10px; border-radius: 6px; font-size: 12px; border: none; cursor: pointer; margin-right: 6px; transition: all 0.2s; }
.bk-btn-dl { background: #dbeafe; color: #1d4ed8; }
.bk-btn-dl:hover { background: #bfdbfe; }
.bk-btn-del { background: #fee2e2; color: #dc2626; }
.bk-btn-del:hover { background: #fecaca; }
@media (max-width: 576px) {
    .bk-table th:nth-child(1), .bk-table td:nth-child(1) { max-width: 80px; overflow: hidden; text-overflow: ellipsis; }
    .bk-table th, .bk-table td { padding: 8px 6px; font-size: 12px; }
    .bk-btn { padding: 3px 6px; font-size: 11px; margin-right: 3px; }
}

/* 响应式：更新详情卡片 */
@media (max-width: 768px) {
    .upd-detail { margin-left: -10px; margin-right: -10px; border-radius: 0; border-left: none; border-right: none; }
    .upd-detail .ud-head { padding: 14px 16px; }
    .upd-detail .ud-body { padding: 14px 16px; max-height: 50vh; }
    .upd-detail .ud-foot { padding: 12px 16px; }
    .upd-wrap { padding: 10px; }
    .upd-grid.cols-4 { grid-template-columns: repeat(2, 1fr); }
}
@media (max-width: 480px) {
    .upd-grid.cols-4, .upd-grid.cols-2 { grid-template-columns: 1fr; }
    .upd-header h2 { font-size: 18px; }
    .upd-header h2 i { width: 36px; height: 36px; font-size: 16px; }
    .upd-btn { padding: 8px 16px; font-size: 13px; }
}
</style>

    <!-- 状态横幅 -->
    <div id="upd-status" class="upd-status">
        <div class="st-icon"><i class="fa fa-spinner fa-spin"></i></div>
        <div class="st-info">
            <h4>正在初始化</h4>
            <p>正在检测系统运行环境，请稍候...</p>
        </div>
    </div>

    <!-- 环境检测 -->
    <div class="upd-card" style="margin-bottom: 20px;">
        <div class="uc-title"><i class="fa fa-shield"></i>运行环境检测</div>
        <div class="upd-grid cols-4">
            <div class="env-box" id="env-php">
                <div class="eb-icon"><i class="fa fa-code"></i></div>
                <div class="eb-info">
                    <div class="eb-name">PHP 版本</div>
                    <div class="eb-val" id="val-php"><span class="skel" style="width:70px;height:16px;"></span></div>
                </div>
                <div class="eb-tag loading" id="tag-php">检测中</div>
            </div>
            <div class="env-box" id="env-zip">
                <div class="eb-icon"><i class="fa fa-file-archive-o"></i></div>
                <div class="eb-info">
                    <div class="eb-name">Zip 扩展</div>
                    <div class="eb-val" id="val-zip"><span class="skel" style="width:50px;height:16px;"></span></div>
                </div>
                <div class="eb-tag loading" id="tag-zip">检测中</div>
            </div>
            <div class="env-box" id="env-curl">
                <div class="eb-icon"><i class="fa fa-exchange"></i></div>
                <div class="eb-info">
                    <div class="eb-name">Curl 扩展</div>
                    <div class="eb-val" id="val-curl"><span class="skel" style="width:50px;height:16px;"></span></div>
                </div>
                <div class="eb-tag loading" id="tag-curl">检测中</div>
            </div>
            <div class="env-box" id="env-perm">
                <div class="eb-icon"><i class="fa fa-folder-open-o"></i></div>
                <div class="eb-info">
                    <div class="eb-name">目录权限</div>
                    <div class="eb-val" id="val-perm"><span class="skel" style="width:50px;height:16px;"></span></div>
                </div>
                <div class="eb-tag loading" id="tag-perm">检测中</div>
            </div>
        </div>
    </div>

    <!-- 版本信息 -->
    <div class="upd-grid cols-2" style="margin-bottom: 20px;">
        <div class="upd-card ver-card">
            <div class="vc-head"><i class="fa fa-desktop" style="color:#6366f1;"></i><h4>本地版本</h4></div>
            <div class="vc-body">
                <div class="vc-row"><span class="vc-lbl">当前版本</span><span class="vc-val" id="local-ver">-</span></div>
                <div class="vc-row"><span class="vc-lbl">更新通道</span><span class="vc-val" id="local-channel">-</span></div>
                <div class="vc-row"><span class="vc-lbl">站点域名</span><span class="vc-val" id="local-domain">-</span></div>
                <div class="vc-row"><span class="vc-lbl">上次检测</span><span class="vc-val" id="last-check">-</span></div>
            </div>
        </div>
        <div class="upd-card ver-card">
            <div class="vc-head"><i class="fa fa-cloud" style="color:#10b981;"></i><h4>远程版本</h4></div>
            <div class="vc-body">
                <div class="vc-row"><span class="vc-lbl">最新版本</span><span class="vc-val" id="remote-ver">-</span></div>
                <div class="vc-row"><span class="vc-lbl">更新类型</span><span class="vc-val" id="remote-type">-</span></div>
                <div class="vc-row"><span class="vc-lbl">更新状态</span><span class="vc-val" id="update-status">-</span></div>
            </div>
        </div>
    </div>

    <!-- 更新详情 -->
    <div id="upd-detail" class="upd-detail">
        <div class="ud-head">
            <h4><i class="fa fa-file-text-o"></i>更新内容</h4>
            <span class="ud-badge optional" id="ud-badge">可选更新</span>
        </div>
        <div class="ud-body" id="ud-body"><p>暂无更新内容</p></div>
        <div class="ud-foot" id="ud-foot">
            <button class="upd-btn primary" id="btn-do-upd"><i class="fa fa-download"></i>立即更新</button>
            <button class="upd-btn ghost" id="btn-skip-upd"><i class="fa fa-times"></i>稍后处理</button>
        </div>
    </div>

    <!-- 进度条 -->
    <div id="upd-progress" class="upd-progress">
        <div class="pg-head"><span id="pg-title">准备更新...</span><span class="pg-pct" id="pg-pct">0%</span></div>
        <div class="pg-bar"><div class="pg-fill" id="pg-fill" style="width:0%"></div></div>
    </div>

    <!-- 操作按钮 -->
    <div class="upd-card" style="margin-bottom: 20px;">
        <div class="uc-title"><i class="fa fa-bolt"></i>操作</div>
        <div style="display:flex;gap:10px;flex-wrap:wrap;">
            <button class="upd-btn primary" id="btn-check"><i class="fa fa-refresh"></i>检测更新</button>
            <button class="upd-btn warning" id="btn-manual"><i class="fa fa-upload"></i>手动上传</button>
            <button class="upd-btn success" id="btn-recheck"><i class="fa fa-stethoscope"></i>重新检测环境</button>
        </div>
    </div>

    <!-- 配置 -->
    <div class="upd-card" style="margin-bottom: 20px;">
        <div class="uc-title"><i class="fa fa-cog"></i>更新配置</div>

        <div class="cfg-row">
            <div class="cfg-lbl">自动升级</div>
            <div style="display:flex;align-items:center;gap:10px;">
                <label class="xj-toggle">
                    <input type="checkbox" id="auto-upd" checked>
                    <span class="tgl"></span>
                </label>
                <span style="font-size:13px;color:#64748b;" id="auto-upd-lbl">开启（仅常规版本）</span>
            </div>
        </div>
        <div class="cfg-row">
            <div class="cfg-lbl">备份保留</div>
            <div style="display:flex;align-items:center;gap:10px;">
                <input type="number" id="backup-keep" min="1" max="20" value="3" style="width:60px;padding:6px 10px;border:1px solid #e2e8f0;border-radius:8px;font-size:14px;text-align:center;">
                <span style="font-size:13px;color:#64748b;">个（超出自动清理最老的）</span>
                <button class="upd-btn ghost" id="btn-save-backup" style="padding:6px 14px;font-size:12px;"><i class="fa fa-save"></i>保存</button>
            </div>
        </div>
    </div>

    <!-- 备份管理 -->
    <div class="upd-card" style="margin-bottom: 20px;">
        <div class="uc-title"><i class="fa fa-archive"></i>备份管理</div>
        <div id="backup-list">
            <div class="act-empty"><i class="fa fa-spinner fa-spin"></i><p>正在加载备份列表...</p></div>
        </div>
    </div>

    <!-- 活动招募 -->
    <div class="upd-card" style="margin-bottom: 20px;">
        <div class="uc-title"><i class="fa fa-bullhorn"></i>测试招募活动</div>
        <div id="act-list">
            <div class="act-empty"><i class="fa fa-spinner fa-spin"></i><p>正在加载活动列表...</p></div>
        </div>
    </div>

    <!-- 历史记录 -->
    <div class="upd-card">
        <div class="uc-title" style="display:flex;justify-content:space-between;align-items:center;">
            <span><input type="checkbox" id="his-check-all" style="margin-right:6px;vertical-align:middle;" onclick="toggleHisCheckAll()">全选 <i class="fa fa-history"></i>升级历史记录</span>
            <button class="upd-btn ghost" id="btn-del-batch-his" style="display:none;padding:4px 10px;font-size:12px;" onclick="batchDelHis()"><i class="fa fa-trash"></i> 批量删除</button>
        </div>
        <div id="his-list">
            <div class="his-empty"><i class="fa fa-spinner fa-spin"></i><p>正在加载历史记录...</p></div>
        </div>
    </div>
</div>

<!-- 手动上传模板 -->
<script type="text/html" id="tpl-manual">
    <div class="upd-modal-form">
        <div class="form-group">
            <label>选择更新包 (.zip)</label>
            <input type="file" id="manual-file" class="form-control" accept=".zip">
        </div>
    </div>
</script>


    
</div>

<script>
(function(){
    'use strict';
    var API = './update_api.php';
    var envPass = false;
    var localCfg = {};
    var updData = null;
    var CH = { preview:'预览版', beta:'Beta版', rc:'公测版', stable:'正式版' };
    var CHC = { preview:'ch-pill preview', beta:'ch-pill beta', rc:'ch-pill rc', stable:'ch-pill stable' };

    $(function(){
        $('#local-domain').text(window.location.host);
        
        loadCfg();
        setTimeout(function(){ checkEnv(); loadHis(); loadAct(); loadBackups(); }, 100);
        bindEvt();
    });

    function bindEvt(){
        $('#btn-check').on('click', function(){ if(!envPass){ toast('环境检测未通过',2); return; } checkUpd(true); });
        $('#btn-recheck').on('click', checkEnv);
        $('#btn-manual').on('click', showManual);
        $('#auto-upd').on('change', function(){
            var on = this.checked;
            $('#auto-upd-lbl').text(on ? '开启（仅常规版本）' : '关闭（仅常规版本）');
            $.post(API, {act:'save_config', auto_upgrade: on?1:0}, function(r){ if(r.code===0) toast('配置已保存',1); }, 'json');
        });
        $('#btn-save-backup').on('click', function(){
            var num = parseInt($('#backup-keep').val());
            if(num<1||num>20){ toast('请输入1-20之间的数字',2); return; }
            $.post(API, {act:'save_config', backup_keep_num: num}, function(r){ if(r.code===0) toast('备份保留数量已保存',1); else toast(r.msg||'保存失败',2); }, 'json');
        });
        $('#btn-do-upd').on('click', doUpd);
        $('#btn-skip-upd').on('click', function(){ $('#upd-detail').removeClass('show'); });
        $(document).on('change', '.his-check', updateHisBatchBtn);
    }

    function checkEnv(){
        setSt('info', 'fa-spinner fa-spin', '正在检测运行环境...', '请稍候，系统正在检查服务器配置');
        resetEnv();
        $.ajax({ url:API, type:'POST', data:{act:'env_check'}, dataType:'json', timeout:10000,
            success:function(res){
                if(res.code===0){
                    var d = res.data;
                    setEnv('php', d.php.pass, d.php.version, '版本');
                    setEnv('zip', d.zip.pass, d.zip.pass?'已安装':'未安装', '');
                    setEnv('curl', d.curl.pass, d.curl.pass?'已安装':'未安装', '');
                    setEnv('perm', d.perm.pass, d.perm.pass?'可写':'不可写', '');
                    envPass = d.all_pass;
                    if(envPass){ setSt('ok', 'fa-check-circle', '环境检测通过', '系统运行环境正常，可以执行更新操作'); checkUpd(false); }
                    else { setSt('err', 'fa-times-circle', '环境检测不通过', '请修复标红项目后再试'); }
                } else { setSt('err', 'fa-times-circle', '检测失败', res.msg||'未知错误'); }
            },
            error:function(xhr,st){ setSt('err', 'fa-times-circle', '请求失败', '网络错误: '+st); }
        });
    }

    function resetEnv(){
        ['php','zip','curl','perm'].forEach(function(k){
            var $b = $('#env-'+k);
            $b.removeClass('ok err').addClass('loading');
            $b.find('.eb-icon').css({background:'#e0e7ff',color:'#6366f1'});
            $b.find('.eb-val').html('<span class="skel" style="width:70px;height:16px;"></span>');
            $b.find('.eb-tag').attr('class','eb-tag loading').text('检测中');
        });
    }

    function setEnv(key, pass, val, suffix){
        var $b = $('#env-'+key);
        $b.removeClass('loading').addClass(pass?'ok':'err');
        var txt = suffix ? val + ' ' + suffix : val;
        $b.find('.eb-val').text(txt).append(pass?' <i class="fa fa-check" style="color:#16a34a;font-size:12px;"></i>':' <i class="fa fa-times" style="color:#dc2626;font-size:12px;"></i>');
        $b.find('.eb-tag').attr('class','eb-tag '+(pass?'ok':'err')).text(pass?'通过':'失败');
        if(pass) $b.find('.eb-icon').css({background:'#dcfce7',color:'#16a34a'});
        else $b.find('.eb-icon').css({background:'#fee2e2',color:'#dc2626'});
    }

    function checkUpd(manual){
        if(manual) setSt('info', 'fa-spinner fa-spin', '正在检查更新...', '连接远程更新服务器中');
        $.ajax({ url:API, type:'POST', data:{act:'check'}, dataType:'json', timeout:15000,
            success:function(res){
                if(res.code===0){
                    updData = res.data;
                    localCfg.last_check_time = Math.floor(Date.now()/1000);
                    $('#last-check').text(new Date().toLocaleString());
                    if(!res.data.has_update){
                        setSt('ok', 'fa-check-circle', '已是最新版本', '当前版本无需更新');
                        // 显示远程最新版本信息（如果有）
                        var latestVersions = res.data.latest_versions || [];
                        function versionCompare(a, b) {
                            a = (a || '').toLowerCase().replace(/-/g, '.');
                            b = (b || '').toLowerCase().replace(/-/g, '.');
                            var pa = a.split('.');
                            var pb = b.split('.');
                            for (var i = 0; i < Math.max(pa.length, pb.length); i++) {
                                var na = parseInt(pa[i]) || 0;
                                var nb = parseInt(pb[i]) || 0;
                                if (na !== nb) return na > nb ? 1 : -1;
                            }
                            return 0;
                        }
                        var myVer = localCfg.current_ver || '1.0.11-stable2';
                        var showVer = myVer;
                        var currentCh = parseVer(myVer).channel || 'stable';
                        var showCh = currentCh;
                        // 1. 先找当前通道中比当前版本高的
                        var currCh = latestVersions.find(function(v) { return (v.channel || v.channel_name) === currentCh; });
                        if (currCh && versionCompare(currCh.new_version, myVer) > 0) {
                            showVer = currCh.new_version;
                            showCh = currCh.channel_name || currCh.channel || parseVer(myVer).channel || 'stable';
                        } else {
                            // 2. 当前通道没有更高版本，找 stable 通道中比当前版本高的
                            var stableCh = latestVersions.find(function(v) { return (v.channel || v.channel_name) === 'stable' && versionCompare(v.new_version, myVer) > 0; });
                            if (stableCh && versionCompare(stableCh.new_version, myVer) > 0) {
                                showVer = stableCh.new_version;
                                showCh = stableCh.channel_name || stableCh.channel || 'stable';
                            }
                        }
                        $('#remote-ver').text(showVer || '-');
                        $('#remote-type').text(CH[showCh] || showCh || '-');
                        $('#update-status').html('<span style="color:#16a34a;font-weight:600;"><i class="fa fa-check"></i> 无需更新</span>');
                        $('#upd-detail').removeClass('show');
                        return;
                    }
                    handleUpd(res.data);
                } else { if(manual) setSt('err', 'fa-times-circle', '检查失败', res.msg||'无法获取版本信息'); }
            },
            error:function(xhr,st){ if(manual) setSt('err', 'fa-times-circle', '连接失败', '远程服务器连接失败: '+st); }
        });
    }

    function handleUpd(data){
        var type = data.update_type;
        var pkg, newVer, label, body, btns;

        // 构建更新内容，支持显示所有中间版本
        var versionList = data.regular_package ? data.regular_package.version_list : [];
        var hasMultiVer = versionList && versionList.length > 1;

        if(type==='direct_auto' || type==='direct_manual'){
            pkg = data.direct_package;
            newVer = pkg.title || '定向补丁';
            label = '定向推送';
            $('#ud-badge').attr('class','ud-badge direct').text('定向推送');
            body = '<p>' + esc(pkg.content||'专项补丁更新') + '</p>';
            btns = '<button class="upd-btn danger" id="btn-do-upd"><i class="fa fa-download"></i> ' + (type==='direct_auto'?'立即执行':'确认升级') + '</button>';
            setSt('warn', 'fa-exclamation-circle', '【定向推送】'+newVer, type==='direct_auto'?'即将自动执行升级':'请手动确认后升级');
        } else {
            pkg = data.regular_package;
            newVer = pkg.new_version || pkg.ver_full || '';
            var ch = pkg.channel || parseVer(newVer).channel || 'stable';
            label = CH[ch] || ch;
            $('#ud-badge').attr('class', type==='force'?'ud-badge force':'ud-badge optional').text(type==='force'?'强制更新':'可选更新');

            // 显示所有中间版本的更新日志
            if(hasMultiVer){
                body = '<div style="margin-bottom:10px;font-weight:600;color:#334155;"><i class="fa fa-list-ul"></i> 本次将跨越 ' + versionList.length + ' 个版本升级：</div>';
                versionList.forEach(function(v, idx){
                    body += '<div style="margin-bottom:8px;padding:10px;background:#f8fafc;border-radius:8px;border-left:3px solid #6366f1;">';
                    body += '<div style="font-weight:600;color:#1e293b;margin-bottom:4px;font-size:13px;">' + (idx+1) + '. ' + esc(v.new_version) + ' - ' + esc(v.title||'版本更新') + '</div>';
                    if(v.content){
                        var logs = v.content.split('\n');
                        body += '<ul style="margin:0;padding-left:16px;font-size:12px;color:#64748b;line-height:1.7;">';
                        logs.forEach(function(log){ if(log.trim()) body += '<li>' + esc(log.trim()) + '</li>'; });
                        body += '</ul>';
                    }
                    body += '</div>';
                });
            } else {
                body = '<p>' + esc(pkg.content||pkg.title||'版本更新').replace(/\n/g, '</p><p>') + '</p>';
            }

            if(type==='force'){
                // 强制更新：只有立即更新按钮，没有取消/跳过按钮
                btns = '<button class="upd-btn danger" id="btn-do-upd"><i class="fa fa-download"></i> 立即更新</button>';
                setSt('err', 'fa-exclamation-circle', '【强制更新】'+newVer, '当前版本低于最低兼容版本，必须升级');
            } else if(type==='optional_auto'){
                btns = '<button class="upd-btn primary" id="btn-do-upd"><i class="fa fa-download"></i> 立即升级</button><button class="upd-btn ghost" id="btn-skip-upd"><i class="fa fa-times"></i> 稍后</button>';
                setSt('ok', 'fa-check-circle', '发现新版本 '+newVer, '自动升级已开启，即将执行');
            } else {
                btns = '<button class="upd-btn primary" id="btn-do-upd"><i class="fa fa-download"></i> 立即升级</button><button class="upd-btn ghost" id="btn-skip-upd"><i class="fa fa-times"></i> 稍后</button>';
                setSt('warn', 'fa-exclamation-circle', '发现新版本 '+newVer, '自动升级已关闭，请手动确认');
            }
        }
        $('#remote-ver').text(newVer);
        $('#remote-type').text(label);
        $('#update-status').html('<span style="color:#d97706;font-weight:600;"><i class="fa fa-exclamation-circle"></i> 有可用更新</span>');
        $('#ud-body').html(body);
        $('#ud-foot').html(btns);
        $('#upd-detail').addClass('show');
        $('#btn-do-upd').on('click', doUpd);
        $('#btn-skip-upd').on('click', function(){ $('#upd-detail').removeClass('show'); });
        $(document).on('change', '.his-check', updateHisBatchBtn);
    }
    function doUpd(){
        if(!envPass){ toast('环境检测未通过，无法更新',2); return; }
        if(!updData || !updData.has_update){ toast('暂无可用更新',2); return; }
        var type = updData.update_type;
        var pkg = type.indexOf('direct')===0 ? updData.direct_package : updData.regular_package;
        if(typeof layer!=='undefined'){
            layer.confirm('确认执行更新？<br>更新过程中请勿关闭页面', {title:'确认更新', icon:3}, function(idx){ layer.close(idx); runUpd(type, pkg); });
        } else if(confirm('确认执行更新？更新过程中请勿关闭页面')){ runUpd(type, pkg); }
    }

    function runUpd(type, pkg){
        var taskId = 'upd_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
        $('#upd-progress').addClass('show');
        setPg(2, '准备升级...');
        $.ajax({
            url:API, type:'POST',
            data:{act:'update', update_type:type, package:JSON.stringify(pkg), task_id: taskId},
            dataType:'json', timeout:300000,
            success:function(res){
                if(res.code===1){
                    setPg(100, '更新完成！');
                    toast('更新成功，即将刷新页面', 1);
                    setTimeout(function(){ window.location.reload(); }, 1500);
                } else {
                    setPg(0, '更新失败');
                    toast('更新失败：'+(res.msg||'未知错误'), 2);
                    $('#upd-progress').removeClass('show');
                }
            },
            error:function(){
                setPg(0, '更新失败');
                toast('更新请求失败，请重试', 2);
                $('#upd-progress').removeClass('show');
            }
        });
        // 轮询进度
        var pollTimer = setInterval(function(){
            $.post(API, {act:'get_progress', task_id: taskId}, function(r){
                if(r.code===0 && r.data){
                    setPg(r.data.percent, r.data.msg);
                    if(r.data.percent >= 100 || r.data.percent === 0){
                        clearInterval(pollTimer);
                    }
                }
            }, 'json');
        }, 800);
    }

    function setPg(pct, text){
        $('#pg-fill').css('width', pct+'%');
        $('#pg-pct').text(pct+'%');
        $('#pg-title').text(text);
    }

    function showManual(){
        if(typeof layer==='undefined'){ alert('弹窗组件未加载'); return; }
        layer.open({
            title:'手动上传更新包',
            content:$('#tpl-manual').html(),
            area:[$(window).width()>500?'450px':'90%', 'auto'],
            btn:['开始更新', '取消'],
            yes:function(idx){
                var file = document.getElementById('manual-file').files[0];
                if(!file){ layer.msg('请选择文件', {icon:2}); return; }
                layer.close(idx); uploadManual(file);
            }
        });
    }

    function uploadManual(file){
        var fd = new FormData();
        fd.append('act', 'manual_update');
        fd.append('package', file);
        var load = typeof layer!=='undefined' ? layer.load(2) : null;
        $('#upd-progress').addClass('show');
        setPg(30, '正在上传...');
        $.ajax({
            url:API, type:'POST', data:fd, processData:false, contentType:false,
            dataType:'json', timeout:120000,
            success:function(res){
                if(load) layer.close(load);
                if(res.code===1){
                    setPg(100, '更新完成！');
                    toast('手动更新成功', 1);
                    setTimeout(function(){ window.location.reload(); }, 1500);
                } else {
                    setPg(0, '更新失败');
                    toast('更新失败：'+(res.msg||'未知错误'), 2);
                    $('#upd-progress').removeClass('show');
                }
            },
            error:function(){
                if(load) layer.close(load);
                setPg(0, '上传失败');
                toast('上传请求失败', 2);
                $('#upd-progress').removeClass('show');
            }
        });
    }

    function loadCfg(){
        $.post(API, {act:'get_config'}, function(res){
            if(res.code===0){
                localCfg = res.data;
                $('#local-ver').text(localCfg.current_ver);
                var currentVer = localCfg.current_ver || '1.0.11-stable2';
                var verInfo = parseVer(currentVer);
                var chName = CH[verInfo.channel] || verInfo.channel;
                var chClass = CHC[verInfo.channel] || 'ch-pill stable';
                $('#local-channel').html('<span class="'+chClass+'">'+esc(chName)+'</span>');
                $('#auto-upd')[0].checked = localCfg.auto_upgrade===1;
                $('#auto-upd-lbl').text(localCfg.auto_upgrade===1?'开启（仅常规版本）':'关闭（仅常规版本）');
                $('#backup-keep').val(localCfg.backup_keep_num || 3);
            }
        },'json');
    }
    function loadHis(){
        $.post(API, {act:'get_history'}, function(res){
            var $box = $('#his-list');
            if(res.code===0 && res.data.history && res.data.history.length>0){
                var html = '';
                res.data.history.forEach(function(item){
                    var cls = item.status===1 ? 'ok' : 'fail';
                    var stText = item.status===1 ? '成功' : (item.status===2?'失败':'执行中');
                    var stCls = item.status===1 ? 'ok' : 'fail';
                    html += '<div class="his-item '+cls+'">'+
                        '<div class="hi-top">'+
                            '<span class="hi-ver"><input type="checkbox" class="his-check" value="'+item.id+'" style="margin-right:8px;vertical-align:middle;">'+esc(item.version)+' <span style="font-size:11px;color:#94a3b8;">'+esc(item.type)+'</span></span>'+
                            '<span class="hi-time">'+esc(item.time)+'</span>'+
                        '</div>'+
                        '<div class="hi-mid">'+
                            '<span>'+esc(item.old_ver)+' &rarr; '+esc(item.new_ver)+'</span>'+
                            '<span class="hi-st '+stCls+'">'+stText+'</span>'+
                        '</div>'+
                        (item.msg?'<div class="hi-msg">'+esc(item.msg)+'</div>':'')+
                    '</div>';
                });
                $box.html(html);
            } else {
                $box.html('<div class="his-empty"><i class="fa fa-inbox"></i><p>暂无升级历史记录</p></div>');
            }
        }, 'json').fail(function(){
            $('#his-list').html('<div class="his-empty"><i class="fa fa-warning"></i><p>加载失败</p></div>');
        });
    }

    function toggleHisCheckAll(){
        var checked = $('#his-check-all').prop('checked');
        $('.his-check').prop('checked', checked);
        updateHisBatchBtn();
    }
    function updateHisBatchBtn(){
        var count = $('.his-check:checked').length;
        $('#btn-del-batch-his').toggle(count > 0);
    }
    function batchDelHis(){
        var ids = $('.his-check:checked').map(function(){ return $(this).val(); }).get().join(',');
        if(!ids) return;
        layer.confirm('确定删除选中的 '+ids.split(',').length+' 条记录？', {icon:3, title:'确认删除'}, function(idx){
            layer.close(idx);
            var load = layer.load(2);
            $.post(API, {act:'del_history', ids:ids}, function(res){
                layer.close(load);
                if(res.code===0){ layer.msg('已删除', {icon:1, time:1500}); loadHis(); $('#his-check-all').prop('checked', false); }
                else { layer.msg(res.msg||'删除失败', {icon:2}); }
            }, 'json').fail(function(){ layer.close(load); layer.msg('请求失败', {icon:2}); });
        });
    }

    function loadAct(){
        $.post(API, {act:'get_activity_list'}, function(res){
            var $box = $('#act-list');
            if(res.code===0 && res.data && res.data.length>0){
                var html = '';
                res.data.forEach(function(item){
                    var statusCls = '';
                    var statusText = '';
                    if(item.apply_status && item.apply_status !== 'none'){
                        var sm = {pending:'status-pending', approved:'status-approved', rejected:'status-rejected'};
                        var tm = {pending:'已报名', approved:'已审核通过', rejected:'已拒绝'};
                        statusCls = sm[item.apply_status] || '';
                        statusText = tm[item.apply_status] || '';
                    }
                    html += '<div class="act-item" data-id="'+item.id+'" data-status="'+(item.apply_status||'none')+'">'+
                        '<div class="act-info">'+
                            '<div class="act-name">'+esc(item.activity_name)+(statusText?'<span class="act-status '+statusCls+'">'+statusText+'</span>':'')+'</div>'+
                            '<div class="act-meta">目标通道：'+(CH[item.target_channel]||item.target_channel)+' | '+fmtTime(item.start_time)+' ~ '+fmtTime(item.end_time)+'</div>'+
                        '</div>'+
                        '<div class="act-arrow"><i class="fa fa-chevron-right"></i></div>'+
                    '</div>';
                });
                $box.html(html);
                $box.find('.act-item').on('click', function(){
                    var st = $(this).data('status');
                    var name = $(this).find('.act-name').text().replace(/已报名|已审核通过|已拒绝/g,'');
                    if(st==='pending'){ layer.msg('已报名，请耐心等待审核', {icon:0, time:2000}); return; }
                    if(st==='approved'){ layer.msg('已审核通过', {icon:1, time:2000}); return; }
                    if(st==='rejected'){ layer.msg('已拒绝', {icon:2, time:2000}); return; }
                    showActForm($(this).data('id'), name);
                });
            } else {
                $box.html('<div class="act-empty"><i class="fa fa-bullhorn"></i><p>暂无进行中的招募活动</p></div>');
            }
        }, 'json').fail(function(xhr, st, err){
            var msg = '加载失败';
            if(st === 'parsererror') msg = '远程服务器返回错误，请检查网络或联系管理员';
            var $box = $('#act-list');
            $box.html('<div class="act-empty"><i class="fa fa-warning"></i><p>'+msg+'</p></div>');
        });
    }

    function loadBackups(){
        $.post(API, {act:'get_backup_list'}, function(res){
            var $box = $('#backup-list');
            if(res.code===0 && res.data.backups && res.data.backups.length>0){
                var html = '<table class="bk-table">'+
                    '<thead><tr><th>备份ID</th><th>时间</th><th>大小</th><th>操作</th></tr></thead><tbody>';
                res.data.backups.forEach(function(b){
                    html += '<tr>'+
                        '<td><code>'+esc(b.id)+'</code></td>'+
                        '<td>'+esc(b.time)+'</td>'+
                        '<td>'+esc(b.size_text)+'</td>'+
                        '<td>'+
                            '<button class="bk-btn bk-btn-dl" data-id="'+esc(b.id)+'"><i class="fa fa-download"></i>下载</button>'+
                            '<button class="bk-btn bk-btn-del" data-id="'+esc(b.id)+'"><i class="fa fa-trash"></i>删除</button>'+
                        '</td>'+
                    '</tr>';
                });
                html += '</tbody></table>';
                $box.html(html);
                $box.find('.bk-btn-dl').on('click', function(){
                    var id = $(this).data('id');
                    $.post(API, {act:'download_backup', backup_id:id}, function(r){
                        if(r.code===0 && r.data.url){ window.open(r.data.url, '_blank'); }
                        else { toast(r.msg||'下载失败',2); }
                    }, 'json');
                });
                $box.find('.bk-btn-del').on('click', function(){
                    var id = $(this).data('id');
                    LA.confirm('确认删除备份 '+id+'？此操作不可恢复！', function(){
                        $.post(API, {act:'delete_backup', backup_id:id}, function(r){
                            if(r.code===0){ toast('备份已删除',1); loadBackups(); }
                            else { toast(r.msg||'删除失败',2); }
                        }, 'json');
                    });
                });
            } else {
                $box.html('<div class="act-empty"><i class="fa fa-archive"></i><p>暂无备份记录</p></div>');
            }
        }, 'json').fail(function(){
            $('#backup-list').html('<div class="act-empty"><i class="fa fa-warning"></i><p>加载失败</p></div>');
        });
    }

    function showActForm(id, name){
        if(typeof layer==='undefined'){ alert('弹窗组件未加载'); return; }
        $.post(API, {act:'get_activity_form', activity_id:id}, function(res){
            if(res.code===0 && res.data && res.data.length>0){
                var formHtml = '<div style="padding:10px 0;" id="af-'+id+'">';
                res.data.forEach(function(f){ formHtml += renderField(f); });
                formHtml += '</div>';
                layer.open({
                    title:'报名：'+name, content:formHtml,
                    area:[$(window).width()>500?'450px':'90%', '80%'],
                    maxHeight: $(window).height() * 0.75,
                    btn:['提交报名', '取消'],
                    yes:function(idx){ if(validFields(res.data)) submitAct(id, res.data, idx); },
                    success: function(layero, index){
                        $(layero).find('.layui-layer-content').css({
                            'overflow-y': 'auto',
                            'max-height': ($(window).height() * 0.65) + 'px'
                        });
                        // 其他选项交互
                        $(layero).find('.other-trigger').on('change', function(){
                            var fid = $(this).data('fid');
                            var $input = $(layero).find('.other-input[data-fid="'+fid+'"]');
                            if($(this).is(':checked') || $(this).is(':selected')){
                                $input.show().focus();
                            } else {
                                $input.hide().val('');
                            }
                        });
                        $(layero).find('select').on('change', function(){
                            var $other = $(this).siblings('.other-input');
                            if($(this).val()==='__other__'){ $other.show().focus(); } else { $other.hide().val(''); }
                        });
                    }
                });
            } else if(res.code===0 && (!res.data||res.data.length===0)){
                layer.confirm('该活动无需填写问卷，确认提交报名？', {title:'确认报名', icon:3}, function(idx){
                    layer.close(idx); submitAct(id, [], null);
                });
            } else { layer.msg(res.msg||'获取表单失败', {icon:2}); }
        }, 'json');
    }

    function renderField(f){
        var html = '<div class="form-group" data-fid="'+f.id+'" style="margin-bottom:15px;">';
        if(f.field_type!=='divider' && f.field_type!=='heading' && f.field_type!=='description'){
            html += '<label style="font-weight:500;margin-bottom:6px;display:block;">'+esc(f.field_title);
            if(parseInt(f.is_required)===1) html += ' <span style="color:#ef4444;">*</span>';
            html += '</label>';
        }
        if(f.field_type==='text'){
            html += '<input type="text" class="form-control" data-type="text" placeholder="请输入">';
        } else if(f.field_type==='textarea'){
            html += '<textarea class="form-control" data-type="textarea" rows="4" placeholder="请输入"></textarea>';
        } else if(f.field_type==='number'){
            html += '<input type="number" class="form-control" data-type="number" placeholder="请输入">';
        } else if(f.field_type==='date'){
            html += '<input type="date" class="form-control" data-type="date">';
        } else if(f.field_type==='select'){
            html += '<select class="form-control" data-type="select">';
            html += '<option value="">请选择</option>';
            (f.field_options||'').split('\n').forEach(function(opt){
                opt = opt.trim(); if(!opt) return;
                if(opt.indexOf('__other__') !== -1){
                    var otherLabel = opt.replace(/__other__/g, '').trim() || '其他';
                    html += '<option value="__other__">'+esc(otherLabel)+'</option>';
                } else {
                    html += '<option value="'+esc(opt)+'">'+esc(opt)+'</option>';
                }
            });
            html += '</select>';
            html += '<input type="text" class="form-control other-input" data-other="select" placeholder="请填写其他内容" style="display:none;margin-top:6px;">';
        } else if(f.field_type==='radio'){
            html += '<div style="display:flex;flex-direction:column;gap:6px;">';
            (f.field_options||'').split('\n').forEach(function(opt){
                opt = opt.trim(); if(!opt) return;
                if(opt.indexOf('__other__') !== -1){
                    var otherLabel = opt.replace(/__other__/g, '').trim() || '其他';
                    html += '<label style="font-weight:normal;margin:0;cursor:pointer;"><input type="radio" name="f_'+f.id+'" value="__other__" class="other-trigger" data-fid="'+f.id+'" style="margin-right:6px;"> '+esc(otherLabel)+'</label>';
                    html += '<input type="text" class="form-control other-input" data-other="radio" data-fid="'+f.id+'" placeholder="请填写其他内容" style="display:none;margin-left:22px;">';
                } else {
                    html += '<label style="font-weight:normal;margin:0;cursor:pointer;"><input type="radio" name="f_'+f.id+'" value="'+esc(opt)+'" style="margin-right:6px;"> '+esc(opt)+'</label>';
                }
            });
            html += '</div>';
        } else if(f.field_type==='checkbox'){
            html += '<div style="display:flex;flex-direction:column;gap:6px;">';
            (f.field_options||'').split('\n').forEach(function(opt){
                opt = opt.trim(); if(!opt) return;
                if(opt.indexOf('__other__') !== -1){
                    var otherLabel = opt.replace(/__other__/g, '').trim() || '其他';
                    html += '<label style="font-weight:normal;margin:0;cursor:pointer;"><input type="checkbox" name="f_'+f.id+'" value="__other__" class="other-trigger" data-fid="'+f.id+'" style="margin-right:6px;"> '+esc(otherLabel)+'</label>';
                    html += '<input type="text" class="form-control other-input" data-other="checkbox" data-fid="'+f.id+'" placeholder="请填写其他内容" style="display:none;margin-left:22px;">';
                } else {
                    html += '<label style="font-weight:normal;margin:0;cursor:pointer;"><input type="checkbox" name="f_'+f.id+'" value="'+esc(opt)+'" style="margin-right:6px;"> '+esc(opt)+'</label>';
                }
            });
            html += '</div>';
        } else if(f.field_type==='heading'){
            html += '<div style="font-size:16px;font-weight:600;color:#1f2937;margin:8px 0;">'+esc(f.field_title)+'</div>';
        } else if(f.field_type==='description'){
            html += '<div style="font-size:13px;color:#64748b;margin:4px 0;line-height:1.5;">'+(f.field_options || f.field_title)+'</div>';
        } else if(f.field_type==='divider'){
            html += '<hr style="border:none;border-top:1px solid #e2e8f0;margin:12px 0;">';
        }
        html += '</div>';
        return html;
    }
function validFields(fields){
        var ok = true;
        fields.forEach(function(f){
            if(parseInt(f.is_required)!==1) return;
            if(f.field_type==='heading' || f.field_type==='description' || f.field_type==='divider') return;
            var $fg = $('[data-fid="'+f.id+'"]');
            var val = '';
            if(f.field_type==='text') val = $fg.find('input[type=text]').val().trim();
            else if(f.field_type==='textarea') val = $fg.find('textarea').val().trim();
            else if(f.field_type==='number') val = $fg.find('input[type=number]').val().trim();
            else if(f.field_type==='date') val = $fg.find('input[type=date]').val().trim();
            else if(f.field_type==='select'){
                val = $fg.find('select').val().trim();
                if(val==='__other__') val = $fg.find('.other-input').val().trim();
            }
            else if(f.field_type==='radio'){
                val = $fg.find('input[type=radio]:checked').val()||'';
                if(val==='__other__') val = $fg.find('.other-input[data-fid="'+f.id+'"]').val().trim();
            }
            else if(f.field_type==='checkbox'){
                var arr=[]; var hasOther=false;
                $fg.find('input[type=checkbox]:checked').each(function(){ var v=$(this).val(); if(v==='__other__') hasOther=true; else arr.push(v); });
                if(hasOther){ 
                    var otherVal=$fg.find('.other-input[data-fid="'+f.id+'"]').val().trim(); 
                    if(!otherVal){ layer.msg('请填写"其他"内容', {icon:2}); ok=false; return false; }
                    arr.push(otherVal); 
                }
                val=arr.join(',');
            }
            if(!val){ layer.msg('请填写：'+f.field_title, {icon:2}); ok=false; return false; }
        });
        return ok;
    }
function submitAct(id, fields, layerIdx){
        var ans = {};
        fields.forEach(function(f){
            var $fg = $('[data-fid="'+f.id+'"]');
            var val = '';
            if(f.field_type==='text') val = $fg.find('input[type=text]').val().trim();
            else if(f.field_type==='textarea') val = $fg.find('textarea').val().trim();
            else if(f.field_type==='number') val = $fg.find('input[type=number]').val().trim();
            else if(f.field_type==='date') val = $fg.find('input[type=date]').val().trim();
            else if(f.field_type==='select'){
                val = $fg.find('select').val().trim();
                if(val==='__other__') val = $fg.find('.other-input').val().trim();
            }
            else if(f.field_type==='radio'){
                val = $fg.find('input[type=radio]:checked').val()||'';
                if(val==='__other__') val = $fg.find('.other-input[data-fid="'+f.id+'"]').val().trim();
            }
            else if(f.field_type==='checkbox'){
                var arr=[]; var hasOther=false;
                $fg.find('input[type=checkbox]:checked').each(function(){ var v=$(this).val(); if(v==='__other__') hasOther=true; else arr.push(v); });
                if(hasOther){ var otherVal=$fg.find('.other-input[data-fid="'+f.id+'"]').val().trim(); if(otherVal) arr.push(otherVal); }
                val=arr.join(',');
            }
            else if(f.field_type==='heading' || f.field_type==='description' || f.field_type==='divider') val = '';
            ans[f.id] = val;
        });
        var load = typeof layer!=='undefined' ? layer.load(2) : null;
        $.post(API, {act:'apply_activity', activity_id:id, answers:JSON.stringify(ans)}, function(res){
            if(load) layer.close(load);
            if(layerIdx!==null) layer.close(layerIdx);
            if(res.code===0){ layer.msg('报名提交成功', {icon:1, time:2000}); loadAct(); }
            else { layer.msg(res.msg||'提交失败', {icon:2}); }
        }, 'json').fail(function(){
            if(load) layer.close(load);
            layer.msg('提交请求失败', {icon:2});
        });
    }

    function setSt(type, icon, title, desc){
        var $b = $('#upd-status');
        $b.removeClass('ok warn err info').addClass(type);
        $b.find('.st-icon').html('<i class="fa '+icon+'"></i>');
        $b.find('h4').text(title);
        $b.find('p').text(desc);
    }

    function parseVer(v){
        var r = {channel:'stable', priority:4, suffix_num:0, main:v, full:v};
        var m = v.match(/^([\d\.]+)-(preview|beta|rc|stable)([\d]*)$/i);
        if(m){ r.main=m[1]; r.channel=m[2].toLowerCase(); r.suffix_num=parseInt(m[3])||0; }
        else { var m2=v.match(/^([\d\.]+)$/); if(m2){ r.main=m2[1]; r.channel='stable'; r.suffix_num=0; } }
        var pm = {preview:1, beta:2, rc:3, stable:4};
        r.priority = pm[r.channel]||4;
        return r;
    }
    function esc(t){ if(!t) return ''; var d=document.createElement('div'); d.appendChild(document.createTextNode(t)); return d.innerHTML; }
    function fmtTime(ts){ if(!ts||ts<=0) return '-'; return new Date(ts*1000).toLocaleString(); }
    function toast(msg, icon){ if(typeof layer!=='undefined') layer.msg(msg, {icon:icon, time:1500}); else alert(msg); }

    })();
</script>

<?php include './foot.php'; ?>
