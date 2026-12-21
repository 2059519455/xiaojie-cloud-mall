<?php
// 客服工作台
include "../includes/common.php";
$title = "客服工作台";
include "./head.php";
if ($islogin != 1) {
    exit("<script language='javascript'>window.location.href='./login.php';</script>");
}

// 表结构由安装 SQL 统一创建，这里只加载会话公共逻辑
require_once("../includes/chat_session_helper.php");

$chat_sound = intval($conf['chat_sound'] ?? 1);
$cw_ai_enable = intval($conf['chat_ai_enable'] ?? 1);
$cw_ai_auto   = intval($conf['chat_ai_auto'] ?? 0);
$cw_ai_new    = intval($conf['chat_ai_auto_new'] ?? 0);
?>
<div class="cw-shell">
    <!-- 音频元素用于客服通知 -->
    <audio id="chat-notification-audio" preload="auto" style="display:none;">
        <source src="/template/default/chat/kefu.wav" type="audio/wav">
    </audio>

    <header class="cw-topbar">
        <div class="cw-topbar-left">
            <span class="cw-logo"><i class="fa fa-headphones"></i></span>
            <div>
                <div class="cw-title">客服工作台</div>
                <div class="cw-subtitle">实时会话 · 消息即时触达</div>
            </div>
        </div>
        <div class="cw-topbar-right">
            <span class="cw-live"><i></i> 在线接待中</span>
            <a href="javascript:;" class="cw-config-btn" id="cwCorpusBtn"><i class="fa fa-book"></i> 语料库</a>
            <a href="set.php?mod=chat" class="cw-config-btn"><i class="fa fa-cog"></i> 客服配置</a>
        </div>
    </header>

    <div class="cw-body">
        <aside class="cw-sidebar" id="chat-session-list">
            <div class="cw-sidebar-head">
                <span>会话列表</span>
                <span class="cw-unread-total" id="cwUnreadTotal">0</span>
            </div>
            <div class="cw-sidebar-filter">
                <label><input type="checkbox" id="cwShowClosed" checked> 显示已关闭</label>
                <a href="javascript:;" class="cw-ai-new-btn<?php echo $cw_ai_new?' on':'';?>" id="cwAiNewBtn" title="开启后，之后新建的会话自动进入 AI 托管"><i class="fa fa-robot"></i> <span id="cwAiNewText">新会话自动AI：<?php echo $cw_ai_new?'开':'关';?></span></a>
                <span id="cwClosedCount">0</span>
            </div>
            <div class="list-group cw-session-list">
                <a href="#" class="list-group-item active">会话列表加载中...</a>
            </div>
            <div class="cw-sidebar-foot">共 <b id="cwSessionCount">0</b> 个会话<a href="javascript:;" class="cw-cleanup-btn" id="cwCleanupBtn" title="批量清理已关闭会话"><i class="fa fa-trash-o"></i> 清理已关闭</a></div>
        </aside>

        <section class="cw-main" id="chat-message-area">
            <div class="cw-chat-head">
                <button type="button" class="cw-back-btn" id="cwBackBtn" title="返回会话列表"><i class="fa fa-chevron-left"></i></button>
                <div class="cw-chat-title-wrap">
                    <div class="cw-chat-title" id="chat-session-title">请选择会话</div>
                    <div class="cw-chat-sub" id="cwChatSub">从左侧选择一个会话开始接待</div>
                </div>
                <label class="cw-ai-switch" id="cwAiSwitchWrap" title="开启后 AI 会自动回复该访客">
                    <input type="checkbox" id="cwAiSwitch"> <span>AI 托管</span>
                </label>
                <button type="button" class="cw-close-btn" id="cwCloseBtn" title="关闭当前会话"><i class="fa fa-times-circle"></i> 关闭会话</button>
            </div>
            <div class="cw-readonly-tip" id="cwReadonlyTip" style="display:none;">
                <i class="fa fa-lock"></i> <span id="cwReadonlyText">该会话已关闭，仅可查看历史消息</span>
            </div>
            <div class="cw-messages" id="chat-message-list">
                <div class="cw-empty"><i class="fa fa-comments-o"></i><p>暂无会话</p><span>点击左侧会话即可查看消息</span></div>
            </div>
            <div class="cw-ai-panel" id="cwAiPanel" style="display:none;">
                <div class="cw-ai-panel-head">
                    <span><i class="fa fa-magic"></i> AI 辅助 <em id="cwAiTier">原话检索 + 仿写</em></span>
                    <span class="cw-ai-actions">
                        <button type="button" id="cwAiRefresh"><i class="fa fa-refresh"></i> 仿写</button>
                        <button type="button" id="cwAiForce"><i class="fa fa-magic"></i> 强制调模型</button>
                        <button type="button" id="cwAiClose"><i class="fa fa-times"></i></button>
                    </span>
                </div>
                <div class="cw-ai-note" id="cwAiNote"></div>
                <div class="cw-ai-items" id="cwAiItems"></div>
            </div>
            <div class="cw-composer" id="chat-reply-box" style="display:none;">
                <form id="chat-reply-form" enctype="multipart/form-data">
                    <input type="hidden" name="session_id" value="">
                    <div class="cw-composer-tools">
                        <button type="button" class="cw-tool" onclick="$('#chat-upload-image').click();"><i class="fa fa-image"></i> 图片</button>
                        <button type="button" class="cw-tool" onclick="$('#chat-upload-video').click();"><i class="fa fa-video-camera"></i> 视频</button>
                        <button type="button" class="cw-tool cw-ai-tool" id="cwAiBtn"><i class="fa fa-magic"></i> AI 仿写</button>
                        <span class="cw-tip">双击标题也可关闭会话</span>
                    </div>
                    <div class="cw-composer-row">
                        <textarea class="cw-input" name="content" rows="2" placeholder="输入回复内容，Enter 发送 / Shift+Enter 换行"></textarea>
                        <button type="submit" class="cw-send"><i class="fa fa-paper-plane"></i> 发送</button>
                    </div>
                    <input type="file" name="image" accept="image/*" style="display:none;" id="chat-upload-image">
                    <input type="file" name="video" accept="video/mp4" style="display:none;" id="chat-upload-video">
                </form>
            </div>
        </section>
    </div>
</div>
<style>
/* 客服工作台 UI */
.cw-shell{max-width:1400px;margin:16px auto;background:#fff;border-radius:16px;box-shadow:0 10px 40px rgba(28,45,80,.10);border:1px solid #e9eef6;overflow:hidden;}
.cw-topbar{display:flex;justify-content:space-between;align-items:center;gap:14px;padding:16px 22px;background:linear-gradient(120deg,#4a7bff 0%,#6c8eff 55%,#8a91ff 100%);color:#fff;}
.cw-topbar-left{display:flex;align-items:center;gap:13px;min-width:0;}
.cw-logo{width:42px;height:42px;border-radius:12px;background:rgba(255,255,255,.20);display:flex;align-items:center;justify-content:center;font-size:20px;flex-shrink:0;}
.cw-title{font-size:18px;font-weight:700;line-height:1.25;}
.cw-subtitle{font-size:12px;opacity:.82;margin-top:2px;}
.cw-topbar-right{display:flex;align-items:center;gap:12px;flex-shrink:0;}
.cw-live{display:inline-flex;align-items:center;gap:6px;font-size:12px;background:rgba(255,255,255,.16);padding:6px 12px;border-radius:20px;}
.cw-live i{width:7px;height:7px;border-radius:50%;background:#4ade80;box-shadow:0 0 0 3px rgba(74,222,128,.25);}
.cw-config-btn{display:inline-flex;align-items:center;gap:6px;background:#fff;color:#3b6fe0;font-size:12px;font-weight:600;padding:7px 14px;border-radius:8px;text-decoration:none;transition:.2s;}
.cw-config-btn:hover{transform:translateY(-1px);box-shadow:0 4px 14px rgba(0,0,0,.12);color:#3b6fe0;text-decoration:none;}

.cw-body{display:grid;grid-template-columns:320px minmax(0,1fr);height:620px;}
.cw-sidebar{display:flex;flex-direction:column;border-right:1px solid #eef1f6;background:#fbfcff;min-width:0;}
.cw-sidebar-head{display:flex;align-items:center;gap:8px;padding:14px 16px;font-size:13px;font-weight:700;color:#33415c;border-bottom:1px solid #eef1f6;}
.cw-unread-total{background:#ff5b6a;color:#fff;font-size:11px;min-width:20px;height:20px;padding:0 6px;border-radius:10px;display:inline-flex;align-items:center;justify-content:center;}
.cw-session-list{flex:1;overflow-y:auto;margin:0;padding:8px;border-radius:0;}
.cw-session-list .list-group-item,
.cw-session-list a.list-group-item{display:flex;align-items:center;gap:10px;margin:0 0 6px;padding:11px 12px;border:1px solid transparent;border-radius:10px;background:transparent;color:#33415c;transition:.18s;}
.cw-session-list a.list-group-item:hover{background:#f0f5ff;border-color:#dce7ff;text-decoration:none;}
.cw-session-list a.list-group-item.active,
.cw-session-list a.list-group-item.active:hover,
.cw-session-list a.list-group-item.active:focus{background:#eaf1ff;border-color:#c9dcff;color:#2f63d8;box-shadow:inset 3px 0 0 #4a7bff;}
.cw-session-avatar{width:38px;height:38px;border-radius:50%;background:linear-gradient(135deg,#8fb0ff,#5a7ff0);color:#fff;font-size:14px;font-weight:700;display:flex;align-items:center;justify-content:center;flex-shrink:0;}
.cw-session-list a.list-group-item.active .cw-session-avatar{background:linear-gradient(135deg,#4a7bff,#6c8eff);}
.cw-session-main{flex:1;min-width:0;}
.cw-session-top{display:flex;justify-content:space-between;align-items:center;gap:6px;}
.cw-session-name{font-size:13px;font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
.cw-session-time{font-size:11px;color:#9aa6bb;flex-shrink:0;}
.cw-session-sub{display:flex;align-items:center;gap:6px;margin-top:4px;font-size:11px;color:#9aa6bb;}
.cw-session-closed{background:#eef1f5;color:#8a97a8;padding:1px 7px;border-radius:8px;}
.cw-sess-del{border:0;background:#fff0f1;color:#d2454f;font-size:10px;line-height:1;padding:3px 7px;border-radius:8px;cursor:pointer;flex:none;}
.cw-sess-del:hover{background:#ffdfe2;}
.cw-cleanup-btn{float:right;color:#8a97a8;font-size:11px;cursor:pointer;text-decoration:none;}
.cw-cleanup-btn:hover{color:#d2454f;}
.cw-cleanup-box{padding:16px 18px;font-size:13px;line-height:1.8;}
.cw-cleanup-box select{width:100%;height:34px;padding:4px 8px;border:1px solid #dce3ee;border-radius:6px;margin:8px 0 4px;}
.cw-cleanup-box .cw-cleanup-tip{color:#8a97a8;font-size:11px;line-height:1.6;}
.cw-cleanup-box .cw-cleanup-btns{margin-top:14px;text-align:right;}
@media(max-width:480px){.cw-cleanup-box{padding:12px 14px;}}
.cw-session-unread{margin-left:auto;background:#ff5b6a;color:#fff;min-width:18px;height:18px;padding:0 5px;border-radius:9px;font-size:10px;font-weight:700;display:inline-flex;align-items:center;justify-content:center;}
.cw-sidebar-foot{padding:10px 16px;font-size:11px;color:#9aa6bb;border-top:1px solid #eef1f6;text-align:center;}
.cw-sidebar-foot b{color:#4a7bff;}

.cw-main{display:flex;flex-direction:column;min-width:0;background:#fff;}
.cw-chat-head{display:flex;align-items:center;gap:10px;padding:13px 18px;border-bottom:1px solid #eef1f6;background:#fff;}
.cw-chat-title-wrap{flex:1;min-width:0;}
.cw-chat-title{font-size:15px;font-weight:700;color:#2b3854;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
.cw-chat-sub{font-size:11px;color:#9aa6bb;margin-top:2px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
.cw-back-btn,.cw-close-btn{border:1px solid #e4eaf4;background:#fff;color:#6b7891;border-radius:8px;font-size:12px;padding:7px 11px;cursor:pointer;transition:.18s;white-space:nowrap;}
.cw-back-btn{display:none;}
.cw-back-btn:hover,.cw-close-btn:hover{background:#f4f7ff;border-color:#c9dcff;color:#3b6fe0;}
.cw-close-btn:hover{background:#fff2f3;border-color:#ffd0d5;color:#e14b5b;}
.cw-messages{flex:1;overflow-y:auto;padding:18px 22px;background:linear-gradient(180deg,#f8fbff 0%,#f4f7fd 100%);}
.cw-empty{height:100%;display:flex;flex-direction:column;align-items:center;justify-content:center;color:#aab6c8;}
.cw-empty i{font-size:52px;opacity:.45;margin-bottom:14px;}
.cw-empty p{margin:0 0 4px;font-size:15px;font-weight:600;color:#8d9bb0;}
.cw-empty span{font-size:12px;}

.cw-msg{display:flex;gap:9px;margin-bottom:16px;align-items:flex-start;}
.cw-msg-admin{flex-direction:row-reverse;}
.cw-avatar{width:32px;height:32px;border-radius:50%;flex-shrink:0;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;color:#fff;}
.cw-msg-user .cw-avatar{background:linear-gradient(135deg,#9fb4d8,#7d95c4);}
.cw-msg-admin .cw-avatar{background:linear-gradient(135deg,#4a7bff,#6c8eff);}
.cw-msg-body{max-width:72%;min-width:0;}
.cw-bubble{display:inline-block;padding:10px 14px;border-radius:14px;font-size:13px;line-height:1.6;word-break:break-word;box-shadow:0 2px 8px rgba(30,50,90,.06);}
.cw-msg-user .cw-bubble{background:#fff;color:#33415c;border-top-left-radius:4px;}
.cw-msg-admin .cw-bubble{background:linear-gradient(135deg,#4a7bff,#6c8eff);color:#fff;border-top-right-radius:4px;}
.cw-bubble img,.cw-bubble video{border-radius:8px;display:block;max-width:100%;}
.cw-bubble img{max-width:200px;max-height:200px;cursor:pointer;}
.cw-bubble video{max-width:240px;max-height:180px;cursor:pointer;}
.cw-time{font-size:10px;color:#a6b0c2;margin-top:5px;}
.cw-msg-admin .cw-time{text-align:right;}

.cw-composer{border-top:1px solid #eef1f6;padding:10px 16px 14px;background:#fff;}
.cw-composer-tools{display:flex;align-items:center;gap:8px;margin-bottom:8px;}
.cw-tool{border:none;background:#f2f6ff;color:#5c76b8;font-size:12px;padding:6px 12px;border-radius:7px;cursor:pointer;transition:.18s;}
.cw-tool:hover{background:#e2ecff;color:#3b6fe0;}
.cw-tip{margin-left:auto;font-size:11px;color:#b3bdcc;}
.cw-composer-row{display:flex;gap:10px;align-items:flex-end;}
.cw-input{flex:1;resize:none;border:1px solid #e2e9f4;border-radius:10px;padding:10px 12px;font-size:13px;line-height:1.5;outline:none;transition:.18s;background:#fbfcff;color:#33415c;}
.cw-input:focus{border-color:#8fb0ff;background:#fff;box-shadow:0 0 0 3px rgba(74,123,255,.10);}
.cw-send{border:none;background:linear-gradient(135deg,#4a7bff,#6c8eff);color:#fff;font-size:13px;font-weight:600;padding:0 20px;height:42px;border-radius:10px;cursor:pointer;transition:.18s;white-space:nowrap;}
.cw-send:hover{transform:translateY(-1px);box-shadow:0 5px 16px rgba(74,123,255,.35);}

@media (max-width: 991px){
  .cw-shell{margin:8px;border-radius:12px;}
  .cw-body{grid-template-columns:270px minmax(0,1fr);height:calc(100vh - 150px);min-height:460px;}
  .cw-subtitle{display:none;}
}
@media (max-width: 767px){
  .cw-topbar{padding:12px 14px;}
  .cw-title{font-size:16px;}
  .cw-live{display:none;}
  .cw-config-btn{padding:6px 10px;font-size:11px;}
  .cw-body{display:block;height:calc(100vh - 132px);min-height:420px;}
  .cw-sidebar{height:100%;border-right:none;}
  .cw-main{display:none;height:100%;}
  body.cw-chat-open .cw-sidebar{display:none;}
  body.cw-chat-open .cw-main{display:flex;}
  .cw-back-btn{display:inline-flex;}
  .cw-chat-head{padding:11px 12px;}
  .cw-messages{padding:14px 12px;}
  .cw-msg-body{max-width:82%;}
  .cw-tip{display:none;}
  .cw-composer{padding:9px 10px 12px;}
  .cw-send{padding:0 14px;}
}
  /* 关闭会话相关 UI */
 .cw-sidebar-filter{display:flex;align-items:center;justify-content:space-between;padding:6px 14px;
   border-bottom:1px solid #eef0f4;font-size:12px;color:#8a92a0;background:#fafbfd;}
 .cw-sidebar-filter label{margin:0;font-weight:400;cursor:pointer;display:flex;align-items:center;gap:5px;}
 .cw-sidebar-filter input{margin:0;}
 .cw-sidebar-filter span{background:#eef1f6;border-radius:9px;padding:1px 8px;font-size:11px;}
 .cw-session-item-closed{opacity:.72;}
 .cw-session-item-closed .cw-session-avatar{background:#c9cfd8!important;}
 .cw-readonly-tip{background:#fff6e8;color:#a8641a;border-bottom:1px solid #ffe2b8;
   padding:9px 14px;font-size:12px;display:flex;align-items:center;gap:7px;}
 .cw-close-btn.is-reopen,.cw-close-btn.is-reopen:hover{background:#2e9e6b;border-color:#2e9e6b;color:#fff;}
  /* AI 三层漏斗 UI */
 .cw-ai-switch{display:none;align-items:center;gap:5px;font-size:12px;color:#6b7891;cursor:pointer;
   background:#f4f7fd;border:1px solid #e4eaf4;border-radius:8px;padding:6px 10px;white-space:nowrap;}
 .cw-ai-switch input{margin:0;}
 .cw-ai-switch.on{background:#f0ebff;border-color:#d6c8ff;color:#6b45d8;}
 .cw-ai-panel{border-top:1px solid #e8ecf5;background:#fbfcff;max-height:230px;overflow-y:auto;}
 .cw-ai-panel-head{display:flex;align-items:center;justify-content:space-between;padding:8px 14px;
   font-size:12px;font-weight:600;color:#4a5570;border-bottom:1px solid #eef1f7;}
 .cw-ai-panel-head em{font-style:normal;font-weight:400;color:#9aa1ae;margin-left:6px;}
 .cw-ai-actions button{border:0;background:none;color:#7c5cff;font-size:12px;cursor:pointer;padding:2px 6px;}
 .cw-ai-actions button:hover{text-decoration:underline;}
 .cw-ai-note{padding:6px 14px;font-size:11px;color:#a8641a;background:#fff9ee;display:none;}
 .cw-ai-item{display:flex;align-items:flex-start;gap:9px;padding:9px 14px;border-bottom:1px dashed #edf0f6;}
 .cw-ai-item:last-child{border-bottom:0;}
 .cw-ai-tag{flex:none;font-size:10px;padding:2px 7px;border-radius:5px;margin-top:2px;white-space:nowrap;}
 .cw-ai-tag.corpus{background:#e6f6ee;color:#1f8a58;}
 .cw-ai-tag.ai{background:#efe9ff;color:#6b45d8;}
 .cw-ai-text{flex:1;font-size:13px;line-height:1.6;color:#3c465c;word-break:break-all;}
 .cw-ai-item .cw-ai-adopt{flex:none;border:1px solid #cfddff;background:#fff;color:#3b6fe0;
   border-radius:6px;font-size:11px;padding:4px 10px;cursor:pointer;}
 .cw-ai-item .cw-ai-adopt:hover{background:#3b6fe0;color:#fff;}
 .cw-ai-item .cw-ai-quality{flex:none;border:0;background:none;color:#9aa1ae;font-size:11px;cursor:pointer;}
 .cw-msg-ai-badge{display:inline-block;background:#7c5cff;color:#fff;font-size:9px;line-height:1;
   padding:2px 5px;border-radius:4px;margin-left:6px;vertical-align:middle;}
 .cw-ai-retract{border:0;background:none;color:#9aa1ae;font-size:10px;cursor:pointer;margin-left:8px;}
 .cw-ai-retract:hover{color:#e14b5b;}
 .cw-ai-pending{background:#fff0e0;color:#b06a12;border-radius:4px;padding:1px 6px;font-size:10px;margin-left:6px;}
 .cw-ai-tool{color:#7c5cff!important;}
  /* 标题位置与文案一律不动，只禁止被挤成竖排 */
 .cw-title{white-space:nowrap;}
 .cw-topbar-left{flex-shrink:0;}
  /* 「新会话自动AI」放在会话列表头部，不占顶栏 */
 .cw-sidebar-filter .cw-ai-new-btn{
   margin-left:auto;display:inline-flex;align-items:center;gap:4px;
   background:#fff;color:#6b45d8;border:1px solid #d6c8ff;border-radius:20px;
   padding:3px 9px;font-size:11px;font-weight:600;line-height:1.4;
   white-space:nowrap;text-decoration:none;transition:.2s;
 }
 .cw-sidebar-filter .cw-ai-new-btn:hover{text-decoration:none;box-shadow:0 2px 8px rgba(107,69,216,.15);}
 .cw-sidebar-filter .cw-ai-new-btn.on{background:#efe9ff;border-color:#c9b6ff;}
  /* 覆盖 .cw-sidebar-filter span */
 .cw-sidebar-filter .cw-ai-new-btn span{background:none;padding:0;font-size:inherit;}
 @media (max-width:767px){
   .cw-sidebar-filter{padding:6px 10px;gap:6px;}
   .cw-sidebar-filter .cw-ai-new-btn{font-size:11px;padding:3px 7px;}
   .cw-sidebar-filter label{font-size:11px;white-space:nowrap;}
 }
</style>
<script>
var currentSessionId = null;
var currentSessionStatus = 1;   // 1=进行中 0=已关闭（只读）
var currentSessionMeta = null;  // 关闭人 / 时间 / 原因
var showClosedSessions = true;
var pollingTimer = null;
var lastUnreadCount = 0;
var lastMessageIds = {}; // 存储每个会话的最后消息ID，用于检测新消息
var lastMessageListHash = {}; // 存储每个会话的消息列表哈希，用于检测消息变化
var chatSoundEnabled = <?php echo $chat_sound; ?>;
var cwAiEnable = <?php echo $cw_ai_enable; ?>;
var cwAiAuto = <?php echo $cw_ai_auto; ?>;
var cwAiNew = <?php echo $cw_ai_new; ?>;
var cwAiLastQuestion = '';

// 文本消息转义，避免用户发来的内容被当成 HTML 执行
function cwEsc(s){
    return $('<div>').text(s == null ? '' : String(s)).html();
}
function cwEmpty(icon, title, sub){
    return '<div class="cw-empty"><i class="fa '+icon+'"></i><p>'+title+'</p><span>'+sub+'</span></div>';
}
function cwBubble(sender, inner, time, isAi, msgId){
    var admin = sender === 'admin';
    var badge = (isAi && admin) ? '<span class="cw-msg-ai-badge">AI</span>' : '';
    var retract = (isAi && admin) ? '<button type="button" class="cw-ai-retract" data-mid="'+msgId+'">撤回</button>' : '';
    return '<div class="cw-msg '+(admin?'cw-msg-admin':'cw-msg-user')+'">'
        + '<div class="cw-avatar">'+(isAi?'AI':(admin?'客':'用'))+'</div>'
        + '<div class="cw-msg-body"><div class="cw-bubble">'+inner+badge+'</div>'
        + '<div class="cw-time">'+cwEsc(time)+(isAi?' · AI 自动回复':'')+retract+'</div></div></div>';
}
// 只读态统一切换：隐藏回复框、显示只读条、关闭按钮变「重新打开会话」
function cwSetReadonly(isClosed, meta){
    currentSessionStatus = isClosed ? 0 : 1;
    currentSessionMeta = meta || null;
    if(isClosed){
        $('#chat-reply-box').hide();
        $('#cwAiPanel').hide();
        $('#cwAiSwitchWrap').hide();
        $('#cwReadonlyTip').show();
        var bits = ['该会话已关闭，仅可查看历史消息'];
        if(meta && meta.close_by) bits.push('关闭人：' + cwEsc(meta.close_by));
        if(meta && meta.close_time) bits.push('时间：' + cwEsc(meta.close_time));
        if(meta && meta.close_reason) bits.push('原因：' + cwEsc(meta.close_reason));
        if(meta && meta.close_type === 'auto') bits.push('超时自动关闭');
        $('#cwReadonlyText').text(bits.join(' · '));
        $('#cwCloseBtn').addClass('is-reopen').html('<i class="fa fa-undo"></i> 重新打开会话');
        $('#cwChatSub').text('会话已关闭 · 只读');
    }else{
        $('#chat-reply-box').show();
        $('#cwAiSwitchWrap').show();
        $('#cwReadonlyTip').hide();
        $('#cwCloseBtn').removeClass('is-reopen').html('<i class="fa fa-times-circle"></i> 关闭会话');
        $('#cwChatSub').text('会话 ID：' + (currentSessionId || '--') + ' · 消息实时同步');
    }
}

// 清空当前会话选择，避免关闭后继续对旧会话轮询/重复提交
function cwResetCurrentSession(){
    currentSessionId = null;
    currentSessionStatus = 1;
    currentSessionMeta = null;
    $('#chat-session-list .list-group-item').removeClass('active');
    $('#chat-reply-form [name=session_id]').val('');
    $('#chat-reply-box').hide();
    $('#cwReadonlyTip').hide();
    $('#cwCloseBtn').removeClass('is-reopen').html('<i class="fa fa-times-circle"></i> 关闭会话').hide();
    $('#cwAiSwitchWrap').hide();
    $('#cwAiPanel').hide();
    cwAiLastQuestion = '';
    $('#chat-session-title').text('请选择会话');
    $('#cwChatSub').text('从左侧选择一个会话开始接待');
    $('#chat-message-list').html(cwEmpty('fa-comments-o', '暂无会话', '点击左侧会话即可查看消息'));
    $('#chat-message-list').attr('data-sid','');
    lastMessageIds = {};
    lastMessageListHash = {};
}

function cwCanReply(){
    if(!currentSessionId){ layer.msg('请先选择一个会话'); return false; }
    if(currentSessionStatus === 0){ layer.msg('会话已关闭，如需继续请先重新打开会话'); return false; }
    return true;
}

function loadSessionList() {
    $.get('ajax.php?act=chat_session_list&include_closed=' + (showClosedSessions ? 1 : 0), function(res) {
        if(res.code === 0) {
            var html = '';
            var totalUnread = 0;
            if(res.data.length === 0) {
                html = '<div class="cw-empty" style="height:auto;padding:60px 10px;"><i class="fa fa-inbox"></i><p>暂无会话</p><span>有新访客来访时会自动出现</span></div>';
            } else {
                res.data.forEach(function(item) {
                    var st = parseInt(item.status, 10);
                    var unread = parseInt(item.unread || 0);
                    // 已关闭会话不计入总未读，避免关闭后提示音持续响
                    if(st === 1) totalUnread += unread;
                    var displayName = item.username ? item.username : item.user_ip;
                    var initial = String(displayName).trim().charAt(0).toUpperCase() || '客';
                    var label = st === 0
                        ? '<span class="cw-session-closed">已关闭' + (item.close_type === 'auto' ? '（自动）' : '') + '</span>'
                        : '<span>会话进行中</span>';
                    html += '<a href="#" class="list-group-item'+(item.id==currentSessionId?' active':'')+(st===0?' cw-session-item-closed':'')+'"'
                        + ' data-id="'+item.id+'" data-name="'+cwEsc(displayName)+'" data-status="'+st+'"'
                        + ' data-closeby="'+cwEsc(item.close_by||'')+'" data-closetime="'+cwEsc(item.close_time||'')+'"'
                        + ' data-closereason="'+cwEsc(item.close_reason||'')+'" data-closetype="'+cwEsc(item.close_type||'')+'"'
                        + ' data-ai="'+parseInt(item.ai_enabled||0)+'" data-pending="'+parseInt(item.ai_pending||0)+'">'
                        + '<div class="cw-session-avatar">'+cwEsc(initial)+'</div>'
                        + '<div class="cw-session-main">'
                        + '<div class="cw-session-top"><span class="cw-session-name">'+cwEsc(displayName)+'</span>'
                        + '<span class="cw-session-time">'+cwEsc(item.last_msg_time)+'</span></div>'
                        + '<div class="cw-session-sub">' + label
                        + (unread>0?'<span class="cw-session-unread">'+unread+'</span>':'')
                        + (parseInt(item.ai_pending||0)===1?'<span class="cw-ai-pending">AI 待复核</span>':'')
                        + (parseInt(item.ai_enabled||0)===1?'<span class="cw-ai-pending" style="background:#efe9ff;color:#6b45d8;">AI 托管</span>':'')
                        + (st===0?'<span class="cw-sess-del" role="button" data-delid="'+item.id+'" data-delname="'+cwEsc(displayName)+'" title="删除该已关闭会话">删除</span>':'')
                        + '</div></div></a>';
                });
            }
            $('#chat-session-list .list-group').html(html);
            $('#cwUnreadTotal').text(totalUnread).toggle(totalUnread > 0);
            $('#cwSessionCount').text(res.data.length);
            $('#cwClosedCount').text(res.closed_count || 0);

            // 当前会话被别处关闭/重开时，跟随服务端状态刷新只读态
            var $cur = $('#chat-session-list .list-group-item[data-id="'+currentSessionId+'"]');
            if(currentSessionId && $cur.length){
                var serverSt = parseInt($cur.data('status'), 10);
                var meta = {close_by:$cur.data('closeby'), close_time:$cur.data('closetime'),
                            close_reason:$cur.data('closereason'), close_type:$cur.data('closetype')};
                if(serverSt !== currentSessionStatus) cwSetReadonly(serverSt === 0, meta);
            }

            if(totalUnread > lastUnreadCount) {
                if(chatSoundEnabled) {
                    var audio = document.getElementById('chat-notification-audio');
                    if(audio) { audio.play().catch(function(error){ console.log('音频播放失败:', error); }); }
                }
            }
            lastUnreadCount = totalUnread;
        }
    },'json');
}

function loadMessageList(sessionId, scrollBottom, playSound) {
    // 保存当前滚动位置，用于检测新消息
    var currentHeight = $('#chat-message-list')[0].scrollHeight;
    var isAtBottom = $('#chat-message-list').scrollTop() + $('#chat-message-list').height() >= currentHeight - 50;
    
    $.get('ajax.php?act=chat_message_list&session_id='+sessionId, function(res) {
        if(res.code === 0) {
            // 会话被其它客服关闭时，本窗口立即切到只读态
            if(res.session && sessionId == currentSessionId){
                var sst = parseInt(res.session.status, 10);
                if(sst !== currentSessionStatus) cwSetReadonly(sst === 0, res.session);
            }
            // 保存当前会话的最后消息ID
            var currentLastId = lastMessageIds[sessionId] || 0;
            var newUserMessages = [];
            var hasNewUserMessages = false;
            
            // 计算消息列表的哈希值，用于检测消息是否有变化
            var messageHash = '';
            res.data.forEach(function(msg) {
                messageHash += msg.id + '_' + msg.type + '_' + msg.content + '|';
            });
            
            // 检查消息是否有变化
            if(lastMessageListHash[sessionId] === messageHash) {
                // 消息没有变化，不更新DOM，直接返回
                return;
            }
            
            // 更新消息列表哈希
            lastMessageListHash[sessionId] = messageHash;
            
            var html = '';
            res.data.forEach(function(msg) {
                var inner;
                if(msg.type==1) {
                    inner = '<img src="'+cwEsc(msg.content)+'" alt="图片消息" onclick="openImageModal(this.src)">';
                } else if(msg.type==2) {
                    inner = '<video src="'+cwEsc(msg.content)+'" controls onclick="openVideoModal(this.src)"></video>';
                } else {
                    inner = cwEsc(msg.content);
                }
                html += cwBubble(msg.sender, inner, msg.create_time, parseInt(msg.is_ai||0), msg.id);

                // 检查是否是新的用户消息
                if(msg.id > currentLastId && msg.sender !== 'admin') {
                    newUserMessages.push(msg);
                    hasNewUserMessages = true;
                }
            });
            
            // 更新最后消息ID，并记录最后一条访客问题供 AI 仿写
            if(res.data.length > 0) {
                lastMessageIds[sessionId] = res.data[res.data.length - 1].id;
                for(var mi = res.data.length - 1; mi >= 0; mi--){
                    if(res.data[mi].sender !== 'admin' && parseInt(res.data[mi].type||0) === 0){
                        cwAiLastQuestion = res.data[mi].content; break;
                    }
                }
            }
            
            // 只有当有新的用户消息且不是首次加载时才播放声音
            if(hasNewUserMessages && currentLastId > 0 && playSound !== false && chatSoundEnabled) {
                var audio = document.getElementById('chat-notification-audio');
                if(audio) {
                    audio.play().catch(function(error) {
                        console.log('音频播放失败:', error);
                    });
                }
            }
            
            if(html==='') html = cwEmpty('fa-comment-o', '暂无消息', '发送一条消息开始对话吧');
            $('#chat-message-list').html(html);
            
            // 自动滚动到底部（如果之前就在底部）
            if(scrollBottom!==false || isAtBottom) {
                $('#chat-message-list').scrollTop($('#chat-message-list')[0].scrollHeight);
            }
        }
    },'json');
}

function startPolling() {
    if(pollingTimer) clearInterval(pollingTimer);
    var interval = <?php echo intval($conf['chat_polling']??3); ?> * 1000;
    pollingTimer = setInterval(function(){
        if(currentSessionId) loadMessageList(currentSessionId, true, true);
        loadSessionList();
    }, interval);
}

// 弹层宽度：手机端按比例，桌面端固定像素（与后台升级弹层同一口径）
function cwPopWidth(base){
    var winW = $(window).width();
    if(winW > 768) return base + 'px';
    if(winW > 480) return '92%';
    return '96%';
}
// 语料列表最大高度：按屏幕高度算，避免小屏上把整屏顶满
function cwPopListMaxH(){
    var winH = $(window).height();
    return Math.max(180, Math.min(340, Math.floor(winH * 0.55)));
}
// 打开后二次夹紧：layer 会写内联 style，这里再压一层，双保险
function cwPopClamp(layero){
    layero.css('max-width','96vw');
    layero.find('.layui-layer-content').css({'max-width':'96vw','box-sizing':'border-box','overflow-x':'hidden'});
}

$(function(){
    $('#cwCloseBtn').hide();

        // AI 三层漏斗：②原话 → ①仿写 → ③托管
    function cwAiRender(res){
        if(!res || parseInt(res.code,10) < 0){
            layer.msg(res && res.msg ? res.msg : 'AI 辅助未开启');
            return;
        }
        var tierText = res.tier === 2 ? '② 命中真人原话' : (res.tier === 1 ? '① AI 仿写' : '暂无建议');
        $('#cwAiTier').text(tierText + (res.stats ? ' · 语料 ' + res.stats.corpus + ' 组' : ''));
        var html = '';
        (res.items || []).forEach(function(it, idx){
            var tag = it.type === 'corpus' ? '<span class="cw-ai-tag corpus">真人原话'+(it.score?' '+it.score:'')+'</span>'
                    : it.type === 'quote' ? '<span class="cw-ai-tag ai">商品报价</span>'
                    : it.type === 'notice' ? '<span class="cw-ai-tag ai">人工等待提示</span>'
                    : '<span class="cw-ai-tag ai">AI 仿写</span>';
            html += '<div class="cw-ai-item">' + tag
                 + '<div class="cw-ai-text">'+cwEsc(it.text)+'</div>'
                 + (it.type === 'corpus' ? '<button type="button" class="cw-ai-quality" data-cid="'+it.id+'" title="标为优质话术，优先作范文"><i class="fa fa-star'+(it.quality?'':'-o')+'"></i></button>' : '')
                 + '<button type="button" class="cw-ai-adopt" data-idx="'+idx+'">采用</button>'
                 + '</div>';
        });
        if(html === '') html = '<div class="cw-ai-item"><div class="cw-ai-text" style="color:#9aa1ae;">暂无可用建议，可点「强制调模型」或先去语料库重建话术。</div></div>';
        $('#cwAiItems').data('items', res.items || []).html(html);
        $('#cwAiNote').text(res.note || '').toggle(!!(res.note));
        if(res.sensitive) $('#cwAiNote').text('⚠ 命中敏感词「'+res.sensitive+'」，自动托管会回复固定人工等待提示，建议人工确认后再回复').show();
        $('#cwAiPanel').show();
        if(res.stats) $('#cwAiStatLine').text('语料 '+res.stats.corpus+' 组 · 优质 '+res.stats.quality+' 组 · 今日调用 '+res.stats.today+' 次');
    }

    function cwAiSuggest(force){
        if(!cwAiEnable){ layer.msg('请先在【客服设置】里启用 AI 辅助'); return; }
        if(!currentSessionId){ layer.msg('请先选择一个会话'); return; }
        if(currentSessionStatus === 0){ layer.msg('会话已关闭，不能使用 AI 辅助'); return; }
        var $b = $('#cwAiRefresh').prop('disabled', true);
        $.post('ajax.php?act=chat_ai_suggest',
            {session_id:currentSessionId, message:cwAiLastQuestion, force:force?1:0},
            function(res){ $b.prop('disabled', false); cwAiRender(res); },'json')
        .fail(function(){ $b.prop('disabled', false); layer.msg('AI 请求失败，请检查网络或模型配置'); });
    }

    $('#cwAiBtn').on('click', function(){ cwAiSuggest(false); });
    $('#cwAiRefresh').on('click', function(){ cwAiSuggest(false); });
    $('#cwAiForce').on('click', function(){ cwAiSuggest(true); });
    $('#cwAiClose').on('click', function(){ $('#cwAiPanel').hide(); });

    // 采用 → 只填入输入框，不落库；人工点「发送」才写消息表
    $('#cwAiItems').on('click', '.cw-ai-adopt', function(){
        var items = $('#cwAiItems').data('items') || [];
        var it = items[parseInt($(this).data('idx'),10)];
        if(!it) return;
        $('#chat-reply-form [name=content]').val(it.text).focus();
        layer.msg('已填入输入框，确认后再发送');
    });
    // 标为优质话术
    $('#cwAiItems').on('click', '.cw-ai-quality', function(){
        var $btn = $(this);
        $.post('ajax.php?act=chat_ai_corpus_quality', {id:$btn.data('cid'), quality:1}, function(res){
            layer.msg(res.msg || '已标记');
            $btn.find('i').removeClass('fa-star-o').addClass('fa-star');
        },'json');
    });
    // 撤回 AI 回复
    $('#chat-message-list').on('click', '.cw-ai-retract', function(){
        var mid = $(this).data('mid');
        var $self = $(this);
        layer.confirm('撤回这条 AI 回复？访客端将不再显示。', {btn:['撤回','取消']}, function(idx){
            $.post('ajax.php?act=chat_ai_retract', {msg_id:mid}, function(res){
                layer.close(idx);
                layer.msg(res.msg || '');
                if(res.code === 0){ loadMessageList(currentSessionId, true, false); loadSessionList(); }
            },'json');
        });
    });
    // 单会话 AI 托管开关
    $('#cwAiSwitch').on('change', function(){
        var on = $(this).is(':checked') ? 1 : 0;
        if(on && !cwAiAuto){
            $(this).prop('checked', false);
            layer.alert('请先在【系统设置 → 客服设置】里打开「自动托管」总开关，才能对单个会话开启 AI 托管。',
                {area:[cwPopWidth(420),'auto'], success:function(layero){ cwPopClamp(layero); }});
            return;
        }
        $.post('ajax.php?act=chat_ai_toggle', {session_id:currentSessionId, enabled:on}, function(res){
            layer.msg(res.msg || '');
            if(parseInt(res.code,10) !== 0) $('#cwAiSwitch').prop('checked', false);
            $('#cwAiSwitchWrap').toggleClass('on', $('#cwAiSwitch').is(':checked'));
            loadSessionList();
        },'json');
    });
    // 「新会话自动 AI」全局开关：只影响之后新建的会话
    $('#cwAiNewBtn').on('click', function(){
        var want = cwAiNew ? 0 : 1;
        if(want === 1 && !cwAiAuto){
            layer.alert('请先在【系统设置 → 客服设置】里打开「自动托管」总开关，才能开启「新会话自动 AI」。',
                {area:[cwPopWidth(420),'auto'], success:function(layero){ cwPopClamp(layero); }});
            return;
        }
        $.post('ajax.php?act=chat_ai_toggle_new', {enabled:want}, function(res){
            if(parseInt(res.code,10) !== 0){ layer.msg(res.msg || '操作失败'); return; }
            cwAiNew = want;
            $('#cwAiNewBtn').toggleClass('on', !!want);
            $('#cwAiNewText').text('新会话自动AI：' + (want ? '开' : '关'));
            layer.msg(res.msg || '已更新');
        },'json');
    });

    // 客服打开会话即视为已复核，清掉「AI 待复核」橙标
    $(document).on('click', '#chat-session-list .list-group-item', function(){
        var sid = $(this).data('id');
        if(sid && parseInt($(this).data('pending') || 0, 10) === 1){
            $.post('ajax.php?act=chat_ai_review', {session_id:sid}, function(){}, 'json');
        }
    });

    // 语料库管理弹层
    $('#cwCorpusBtn').on('click', function(){
        $.get('ajax.php?act=chat_ai_corpus_list', function(res){
            var listMaxH = cwPopListMaxH();
            var html = '<div class="cw-corpus-wrap" style="padding:14px;box-sizing:border-box;width:100%;">'
                + '<div class="cw-corpus-stat" id="cwAiStatLine" style="margin-bottom:10px;font-size:12px;color:#6b7891;">'
                + '语料 '+(res.stats?res.stats.corpus:0)+' 组 · 优质 '+(res.stats?res.stats.quality:0)+' 组 · 今日调用 '+(res.stats?res.stats.today:0)+' 次</div>'
                + '<div class="cw-corpus-list" style="max-height:'+listMaxH+'px;overflow-y:auto;-webkit-overflow-scrolling:touch;border:1px solid #eef1f7;border-radius:6px;">';
            (res.data || []).forEach(function(r){
                html += '<div class="cw-corpus-item" style="padding:8px 10px;border-bottom:1px dashed #eef1f7;font-size:12px;">'
                     + '<b style="color:#3c465c;">'+cwEsc(r.question)+'</b>'
                     + '<div style="color:#6b7891;margin:3px 0;">'+cwEsc(String(r.answer).substring(0,120))+'</div>'
                     + '<div style="margin-top:4px;">'
                     + '<span style="color:#9aa1ae;">'+(parseInt(r.quality)===1?'★ 优质':'普通')+' · 命中 '+r.hit_count+'</span>'
                     + '<a href="javascript:;" class="cw-corpus-q cw-corpus-op" data-id="'+r.id+'" style="margin-left:8px;color:#3b6fe0;">设优质</a>'
                     + '<a href="javascript:;" class="cw-corpus-d cw-corpus-op" data-id="'+r.id+'" style="margin-left:8px;color:#e14b5b;">删除</a>'
                     + '</div></div>';
            });
            if(!(res.data || []).length) html += '<div style="padding:24px 12px;text-align:center;color:#9aa1ae;">语料库为空，点下方按钮从历史会话重建</div>';
            html += '</div></div>';
            var isNarrow = $(window).width() <= 768;
            layer.open({
                type:1, title:'AI 话术语料库',
                area:[cwPopWidth(620),'auto'], content:html,
                btn:[isNarrow ? '重建语料' : '从历史会话重建','关闭'],
                success:function(layero){ cwPopClamp(layero); },
                yes:function(idx){
                    layer.confirm('会从全部历史人工会话抽取「访客问 → 客服答」配对，AI 自己生成的话不会入库。继续？',
                        {area:[cwPopWidth(420),'auto'], btn:['开始重建','取消'], success:function(layero){ cwPopClamp(layero); }},
                        function(cidx){
                            $.post('ajax.php?act=chat_ai_corpus_build', {}, function(r){
                                layer.close(cidx); layer.close(idx); layer.msg(r.msg || '完成');
                            },'json');
                        });
                }
            });
        },'json');
    });
    $('body').on('click', '.cw-corpus-q', function(){
        var id = $(this).data('id');
        $.post('ajax.php?act=chat_ai_corpus_quality', {id:id, quality:1}, function(){ layer.msg('已设为优质话术'); },'json');
    });
    $('body').on('click', '.cw-corpus-d', function(){
        var id = $(this).data('id'); var $el = $(this).parent();
        $.post('ajax.php?act=chat_ai_corpus_del', {id:id}, function(){ $el.remove(); layer.msg('已删除'); },'json');
    });


    loadSessionList();
    startPolling();

    // 点击会话切换
    $('#chat-session-list').on('click', '.list-group-item', function(e){
        e.preventDefault();
        var sid = $(this).data('id');
        if(!sid) return;
        currentSessionId = sid;
        $('#chat-session-list .list-group-item').removeClass('active');
        $(this).addClass('active');
        $('#chat-reply-form [name=session_id]').val(sid);
        $('#chat-message-list').attr('data-sid', sid);
        lastMessageListHash = {}; // 切换会话强制重渲染

        // 显示会话标题（名称由 data-name 提供，不再从 DOM 文本里猜）
        var displayName = $(this).data('name') || ('会话 ' + sid);
        $('#chat-session-title').text(displayName + (parseInt($(this).data('status'),10) === 0 ? '（已关闭）' : ''));
        $('#cwCloseBtn').show();
        $('#cwAiSwitchWrap').show();
        $('#cwAiSwitch').prop('checked', parseInt($(this).data('ai'),10) === 1);
        $('#cwAiSwitchWrap').toggleClass('on', parseInt($(this).data('ai'),10) === 1);
        cwAiLastQuestion = '';
        $('#cwAiPanel').hide();
        var meta = {close_by:$(this).data('closeby'), close_time:$(this).data('closetime'),
                    close_reason:$(this).data('closereason'), close_type:$(this).data('closetype')};
        cwSetReadonly(parseInt($(this).data('status'),10) === 0, meta);
        $('body').addClass('cw-chat-open'); // 手机端切到聊天视图

        // 清除该会话的未读计数，防止点击后继续响
        $(this).find('.cw-session-unread').remove();
        
        // 加载消息列表，不播放声音
        loadMessageList(sid, true, false);
        
        // 更新全局未读计数
        setTimeout(function() {
            $.get('ajax.php?act=chat_session_list', function(res) {
                if(res.code === 0) {
                    var totalUnread = 0;
                    res.data.forEach(function(item) {
                        totalUnread += parseInt(item.unread || 0);
                    });
                    lastUnreadCount = totalUnread;
                }
            },'json');
        }, 500);
    });

    // 发送消息
    $('#chat-reply-form').submit(function(e){
        e.preventDefault();
        if(!cwCanReply()) return false;
        var formData = new FormData(this);
        $.ajax({
            url: 'ajax.php?act=chat_send_message',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function(res){
                if(res.code===0){
                    // 保存当前会话的最新消息ID，防止自己回复时播放声音
                    $.get('ajax.php?act=chat_message_list&session_id='+currentSessionId, function(msgRes) {
                        if(msgRes.code === 0 && msgRes.data.length > 0) {
                            lastMessageIds[currentSessionId] = msgRes.data[msgRes.data.length - 1].id + 1;
                        }
                        // 加载消息列表，但不播放声音
                        loadMessageList(currentSessionId, true, false);
                    },'json');
                    $('#chat-reply-form [name=content]').val('');
                    $('#chat-reply-form [name=image]').val('');
                }else{
                    alert(res.msg);
                }
            }
        });
    });

    // 发送图片
    $('#chat-upload-image').change(function(){
        if(this.files.length>0){
            if(!cwCanReply()){ $(this).val(''); return false; }
            var formData = new FormData($('#chat-reply-form')[0]);
            $.ajax({
                url: 'ajax.php?act=chat_send_message',
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                dataType: 'json',
                success: function(res){
                    if(res.code===0){
                        // 保存当前会话的最新消息ID，防止自己发送图片时播放声音
                        $.get('ajax.php?act=chat_message_list&session_id='+currentSessionId, function(msgRes) {
                            if(msgRes.code === 0 && msgRes.data.length > 0) {
                                lastMessageIds[currentSessionId] = msgRes.data[msgRes.data.length - 1].id + 1;
                            }
                            // 加载消息列表，但不播放声音
                            loadMessageList(currentSessionId, true, false);
                        },'json');
                        $('#chat-reply-form [name=image]').val('');
                    }else{
                        alert(res.msg);
                    }
                }
            });
        }
    });

    // 发送视频
    $('#chat-upload-video').change(function(){
        if(this.files.length>0){
            if(!cwCanReply()){ $(this).val(''); return false; }
            var formData = new FormData($('#chat-reply-form')[0]);
            $.ajax({
                url: 'ajax.php?act=chat_send_message',
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                dataType: 'json',
                success: function(res){
                    if(res.code===0){
                        // 保存当前会话的最新消息ID，防止自己发送视频时播放声音
                        $.get('ajax.php?act=chat_message_list&session_id='+currentSessionId, function(msgRes) {
                            if(msgRes.code === 0 && msgRes.data.length > 0) {
                                lastMessageIds[currentSessionId] = msgRes.data[msgRes.data.length - 1].id + 1;
                            }
                            // 加载消息列表，但不播放声音
                            loadMessageList(currentSessionId, true, false);
                        },'json');
                        $('#chat-reply-form [name=video]').val('');
                    }else{
                        alert(res.msg);
                    }
                }
            });
        }
    });

        // 关闭会话 / 重新打开会话
    function closeCurrentSession(){
        if(!currentSessionId) { layer.msg('请先选择一个会话'); return; }
        if(currentSessionStatus === 0) { layer.msg('该会话已关闭'); return; }
        var name = $('#chat-session-title').text();
        var box = '<div style="padding:16px 16px 6px;box-sizing:border-box;width:100%;">'
            + '<div style="font-size:13px;margin-bottom:10px;word-break:break-all;">确定关闭与 <b>'+cwEsc(name)+'</b> 的会话？</div>'
            + '<textarea id="cwCloseReason" class="form-control cw-close-reason" rows="2" maxlength="200" placeholder="关闭原因（选填，会记入会话记录）" style="width:100%;box-sizing:border-box;"></textarea>'
            + '<div style="margin-top:9px;color:#9aa1ae;font-size:12px;line-height:1.6;">关闭后访客再发消息会自动开启新会话，历史消息完整保留；当前会话变为只读。</div>'
            + '</div>';
        layer.open({
            type: 1, title: '关闭会话', area: [cwPopWidth(400),'auto'], content: box,
            success:function(layero){ cwPopClamp(layero); },
            btn: ['确定关闭','取消'],
            yes: function(idx){
                var reason = $.trim($('#cwCloseReason').val() || '');
                var $btn = $('#cwCloseBtn').prop('disabled', true);
                $.post('ajax.php?act=chat_close_session', {session_id:currentSessionId, reason:reason}, function(res){
                    layer.close(idx);
                    $btn.prop('disabled', false);
                    if(res.code === 0){
                        layer.msg(res.msg || '会话已关闭');
                        var meta = (res.data || {});
                        cwSetReadonly(true, meta);
                        $('#chat-session-title').text(name.replace('（已关闭）','') + '（已关闭）');
                        loadSessionList();
                    }else{
                        layer.alert(res.msg || '关闭失败');
                    }
                },'json').fail(function(){
                    layer.close(idx);
                    $btn.prop('disabled', false);
                    layer.alert('关闭失败，网络异常');
                });
            }
        });
    }

    function reopenCurrentSession(){
        if(!currentSessionId) { layer.msg('请先选择一个会话'); return; }
        if(currentSessionStatus === 1) { layer.msg('该会话已在进行中'); return; }
        layer.confirm('重新打开后该访客可以继续在此会话中沟通。确定重新打开吗？', {btn:['重新打开','取消']}, function(idx){
            var $btn = $('#cwCloseBtn').prop('disabled', true);
            $.post('ajax.php?act=chat_reopen_session', {session_id:currentSessionId}, function(res){
                layer.close(idx);
                $btn.prop('disabled', false);
                if(res.code === 0){
                    layer.msg(res.msg || '会话已重新打开');
                    cwSetReadonly(false, null);
                    $('#chat-session-title').text($('#chat-session-title').text().replace('（已关闭）',''));
                    loadSessionList();
                    loadMessageList(currentSessionId, true, false);
                }else{
                    layer.alert(res.msg || '重新打开失败');
                    if((res.msg || '').indexOf('不存在') >= 0) cwResetCurrentSession();
                    loadSessionList();
                }
            },'json').fail(function(){
                layer.close(idx);
                $btn.prop('disabled', false);
                layer.alert('重新打开失败，网络异常');
            });
        });
    }

    // 右上角按钮 / 双击标题：按当前状态分发到关闭或重新打开
    function cwSessionAction(){
        if(!currentSessionId) { layer.msg('请先选择一个会话'); return; }
        if(currentSessionStatus === 0) reopenCurrentSession();
        else closeCurrentSession();
    }
    $('#chat-session-title').on('dblclick', cwSessionAction);
    $('#cwCloseBtn').on('click', cwSessionAction);

    // 显示/隐藏已关闭会话
    $('#cwShowClosed').on('change', function(){
        showClosedSessions = $(this).is(':checked');
        loadSessionList();
    });

    // 单条删除已关闭会话（事件委托，列表是动态渲染的）
    $(document).on('click', '.cw-sess-del', function(e){
        e.preventDefault(); e.stopPropagation();
        var sid = parseInt($(this).data('delid'), 10);
        var nm  = $(this).data('delname') || '';
        if(!sid) return;
        layer.confirm('确定删除「'+cwEsc(nm)+'」这个已关闭会话吗？<br><span style="color:#d2454f;font-size:12px;">会话及其全部聊天记录将一并删除，不可恢复。</span>',
            {title:'删除已关闭会话', btn:['删除','取消'], area:cwLayerArea()},
            function(idx){
                layer.close(idx);
                $.post('ajax.php?act=chat_session_delete', {session_id:sid}, function(res){
                    if(res && res.code === 0){
                        if(parseInt(currentSessionId,10) === sid){ currentSessionId = null; currentSessionStatus = 1; }
                        loadSessionList();
                        layer.msg(res.msg || '已删除');
                    }else{
                        layer.msg((res && res.msg) ? res.msg : '删除失败', {icon:2});
                    }
                }, 'json').fail(function(){ layer.msg('请求失败，请重试', {icon:2}); });
            });
    });

    // 批量清理已关闭会话
    $('#cwCleanupBtn').on('click', function(){
        var box = '<div class="cw-cleanup-box">'
            + '<div>批量清理<strong>已关闭</strong>的会话及其聊天记录，进行中的会话不会被删除。</div>'
            + '<select id="cwCleanupDays">'
            + '<option value="0">全部已关闭会话</option>'
            + '<option value="7">仅 7 天前关闭的</option>'
            + '<option value="30" selected>仅 30 天前关闭的</option>'
            + '<option value="90">仅 90 天前关闭的</option>'
            + '</select>'
            + '<div class="cw-cleanup-tip">与计划任务「客服会话自动清理」同一套清理规则。删除后不可恢复；自动清理可在 系统设置 → 计划任务设置 里配置。</div>'
            + '<div class="cw-cleanup-btns"><button type="button" class="btn btn-default btn-sm" id="cwCleanupCancel">取消</button> '
            + '<button type="button" class="btn btn-danger btn-sm" id="cwCleanupGo">确认清理</button></div></div>';
        var idx = layer.open({type:1, title:'清理已关闭会话', content:box, area:cwLayerArea(), shadeClose:true});
        $('#cwCleanupCancel').on('click', function(){ layer.close(idx); });
        $('#cwCleanupGo').on('click', function(){
            var days = parseInt($('#cwCleanupDays').val(), 10) || 0;
            var $b = $(this).prop('disabled', true).text('清理中...');
            $.post('ajax.php?act=chat_session_cleanup', {days:days}, function(res){
                layer.close(idx);
                if(res && res.code === 0){
                    loadSessionList();
                    layer.msg(res.msg || '清理完成', {icon:1});
                }else{
                    layer.msg((res && res.msg) ? res.msg : '清理失败', {icon:2});
                }
            }, 'json').fail(function(){ layer.close(idx); layer.msg('请求失败，请重试', {icon:2}); });
        });
    });

    // 弹层宽度：沿用后台升级弹层口径，窄屏不突出界面
    function cwLayerArea(){
        var ww = window.innerWidth || document.documentElement.clientWidth || 400;
        var wpx = ww > 768 ? '420px' : (ww > 480 ? '92%' : '96%');
        return [wpx, 'auto'];
    }

    // 手机端：返回会话列表
    $('#cwBackBtn').on('click', function(){
        $('body').removeClass('cw-chat-open');
    });

    // 输入框：Enter 发送，Shift+Enter 换行
    $('#chat-reply-form [name=content]').on('keydown', function(e){
        if(e.keyCode === 13 && !e.shiftKey){
            e.preventDefault();
            $('#chat-reply-form').trigger('submit');
        }
    });
});
</script>

<!-- 图片放大样式 -->
<style>
/* 图片放大模态框样式 */
#chat-image-modal {
    display: none;
    position: fixed;
    z-index: 999999;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.9);
    overflow: auto;
}

#chat-image-modal-content {
    margin: auto;
    display: block;
    max-width: 90%;
    max-height: 90vh;
    animation: zoom 0.3s ease;
}

@keyframes zoom {
    from {transform: scale(0); opacity: 0;}
    to {transform: scale(1); opacity: 1;}
}

#chat-image-modal-close {
    position: absolute;
    top: 20px;
    right: 35px;
    color: #f1f1f1;
    font-size: 40px;
    font-weight: bold;
    transition: 0.3s;
    cursor: pointer;
}

#chat-image-modal-close:hover,
#chat-image-modal-close:focus {
    color: #bbb;
    text-decoration: none;
    cursor: pointer;
}

/* 视频播放模态框样式 */
#chat-video-modal {
    display: none;
    position: fixed;
    z-index: 999999;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.9);
    overflow: auto;
}

#chat-video-modal-content {
    margin: auto;
    display: block;
    max-width: 90%;
    max-height: 90vh;
    animation: zoom 0.3s ease;
}

#chat-video-modal-close {
    position: absolute;
    top: 20px;
    right: 35px;
    color: #f1f1f1;
    font-size: 40px;
    font-weight: bold;
    transition: 0.3s;
    cursor: pointer;
}

#chat-video-modal-close:hover,
#chat-video-modal-close:focus {
    color: #bbb;
    text-decoration: none;
    cursor: pointer;
}

/* 手机端适配 */
@media only screen and (max-width: 700px) {
    #chat-image-modal-content {
        width: 100%;
    }
    #chat-video-modal-content {
        width: 100%;
    }
        /* 弹层手机端适配：即便 JS 算出的宽度偏大，也强制夹在视口内 */
    .layui-layer{max-width:96vw!important;box-sizing:border-box;}
    .layui-layer-content{max-width:96vw;box-sizing:border-box;overflow-x:hidden;}
    .layui-layer-title{font-size:15px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
    .layui-layer-btn a{white-space:normal;line-height:1.4;padding:0 10px;box-sizing:border-box;}
    .cw-corpus-wrap{padding:12px!important;}
    .cw-corpus-stat{font-size:12px;line-height:1.7;word-break:break-all;}
    .cw-corpus-item{font-size:12px;word-break:break-all;overflow-wrap:anywhere;}
    .cw-corpus-op{display:inline-block;padding:6px 10px;margin:4px 8px 0 0!important;
        border-radius:6px;background:#f4f7fd;line-height:1.2;}
    .cw-close-reason{width:100%!important;box-sizing:border-box;}
}

/* 聊天图片样式 */
#chat-message-list img {
    cursor: pointer;
    transition: transform 0.2s ease;
}

#chat-message-list img:hover {
    transform: scale(1.05);
}
</style>

<!-- 图片放大模态框 -->
<div id="chat-image-modal">
    <span id="chat-image-modal-close">&times;</span>
    <img class="modal-content" id="chat-image-modal-content">
</div>

<!-- 视频播放模态框 -->
<div id="chat-video-modal">
    <span id="chat-video-modal-close">&times;</span>
    <video class="modal-content" id="chat-video-modal-content" controls></video>
</div>

<script>
// 图片放大功能
function openImageModal(src) {
    var modal = document.getElementById('chat-image-modal');
    var modalImg = document.getElementById('chat-image-modal-content');
    var closeBtn = document.getElementById('chat-image-modal-close');
    
    modal.style.display = 'block';
    modalImg.src = src;
    
    // 点击关闭按钮
    closeBtn.onclick = function() {
        modal.style.display = 'none';
    }
    
    // 点击模态框外部关闭
    modal.onclick = function(event) {
        if (event.target == modal) {
            modal.style.display = 'none';
        }
    }
}

// 视频播放功能
function openVideoModal(src) {
    var modal = document.getElementById('chat-video-modal');
    var modalVideo = document.getElementById('chat-video-modal-content');
    var closeBtn = document.getElementById('chat-video-modal-close');
    
    modal.style.display = 'block';
    modalVideo.src = src;
    modalVideo.play();
    
    // 点击关闭按钮
    closeBtn.onclick = function() {
        modal.style.display = 'none';
        modalVideo.pause();
    }
    
    // 点击模态框外部关闭
    modal.onclick = function(event) {
        if (event.target == modal) {
            modal.style.display = 'none';
            modalVideo.pause();
        }
    }
}
</script>
<?php include "./foot.php";?> 