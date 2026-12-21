<?php

if(!defined('IN_CRONLITE')) return;
if(empty($islogin) || $islogin != 1) return;
if(basename($_SERVER['SCRIPT_NAME']) === 'ai_chat.php') return;

if(isset($conf['ai_float_enabled']) && $conf['ai_float_enabled'] === '0') return;
// AI 图标用各家官方 logo 图片；用户头像复用后台导航栏右上角那一套
require_once __DIR__ . '/ai/brand_logos.php';
$ai_float_brands = array('deepseek' => 'DeepSeek', 'kimi' => 'Kimi', 'doubao' => '豆包');
$ai_float_provider = isset($conf['ai_provider']) && $conf['ai_provider'] ? $conf['ai_provider'] : 'deepseek';
$ai_float_brand = isset($ai_float_brands[$ai_float_provider]) ? $ai_float_brands[$ai_float_provider] : 'AI';
$ai_float_logo_src = isset($AI_BRAND_LOGO_DATA[$ai_float_provider])
    ? $AI_BRAND_LOGO_DATA[$ai_float_provider]
    : (isset($AI_BRAND_LOGO_DATA['deepseek']) ? $AI_BRAND_LOGO_DATA['deepseek'] : '');
$ai_float_avatar = !empty($conf['kfqq'])
    ? '//q2.qlogo.cn/headimg_dl?bs=qq&dst_uin='.intval($conf['kfqq']).'&src_uin='.intval($conf['kfqq']).'&fid='.intval($conf['kfqq']).'&spec=100&url_enc=0&referer=bu_interface&term_type=PC'
    : '../assets/img/user.png';
?>
<style>
/* 悬浮助手主体 */
#aiFloatLauncher{position:fixed;right:18px;bottom:18px;z-index:99990;width:52px;height:52px;
    border-radius:18px;border:none;cursor:grab;padding:0;
    background:linear-gradient(135deg,#3ec6f0 0%,#1bbae1 55%,#1297cf 100%);
    box-shadow:0 4px 14px rgba(27,186,225,.45),0 2px 6px rgba(0,0,0,.15);
    display:flex;align-items:center;justify-content:center;
    transition:transform .12s ease, box-shadow .12s ease;
        /* 只接管水平手势：上下滑动交还浏览器滚动页面，图标垂直位置永远不动 */
    touch-action:pan-y;user-select:none;-webkit-user-select:none;-webkit-touch-callout:none}
#aiFloatLauncher:hover{transform:translateY(-2px)}
#aiFloatLauncher:active{transform:translateY(0) scale(.94)}
/* 拖动中：禁掉 hover/点击的缩放与过渡，保证水平跟手且不产生上下位移 */
#aiFloatLauncher.ai-dragging{transform:none !important;transition:none;cursor:grabbing}
/* 收起瞬间：球若正好出现在刚才那次点击的坐标下（拖到最左与 */
#aiFloatLauncher.ai-just-shown{pointer-events:none}
#aiFloatLauncher svg{width:30px;height:30px}

#aiFloatDock{position:fixed;right:18px;bottom:18px;z-index:99991;display:none;
    flex-direction:column;gap:10px;align-items:flex-end}
#aiFloatPanel{width:400px;height:min(600px,calc(100vh - 130px));background:#fff;border-radius:16px;
    border:1px solid #eceff3;box-shadow:0 8px 36px rgba(20,50,80,.18);
    display:none;flex-direction:column;overflow:hidden;position:relative}
#aiFloatPanel.open{display:flex}
#aiFloatHead{display:flex;align-items:center;gap:6px;padding:8px 10px;background:#fff;border-bottom:1px solid #f0f2f5;flex-shrink:0}
#aiFloatHead .ai-float-title{display:flex;align-items:center;gap:6px;font-size:13px;color:#4a5560;flex:1}
#aiFloatHead .fbtn{width:28px;height:28px;display:flex;align-items:center;justify-content:center;
    color:#9aa3ad;cursor:pointer;border-radius:8px;border:none;background:transparent;font-size:13px;padding:0}
#aiFloatHead .fbtn:hover{background:#f0f2f5;color:#4a5560}
#aiFloatHead .fbtn svg{width:15px;height:15px;stroke:currentColor;fill:none;stroke-width:2;stroke-linecap:round}
#aiFloatHead .fbtn svg.f{fill:currentColor;stroke:none}

#aiFloatBody{flex:1;overflow-y:auto;padding:14px;background:#f7f8fa;position:relative}
.ai-fmsg{display:flex;gap:8px;margin-bottom:12px;align-items:flex-start;flex-wrap:wrap}
.ai-fmsg.user{flex-direction:row-reverse}
.ai-fav{flex-shrink:0;width:28px;height:28px;border-radius:50%;display:flex;align-items:center;
    justify-content:center;font-size:11px;font-weight:700;color:#fff;line-height:1}
.ai-fmsg.ai .ai-fav{background:linear-gradient(135deg,#3ec6f0,#1bbae1 55%,#1297cf)}
.ai-fmsg.user .ai-fav{background:#8a97a3;overflow:hidden}
.ai-fav .ai-fav-img,.ai-fav .ai-brand-img{width:100%;height:100%;object-fit:cover;
    border-radius:inherit;display:block}
.ai-fbubble{max-width:78%;padding:9px 12px;border-radius:12px;font-size:13.5px;line-height:1.6;
    white-space:pre-wrap;word-break:break-word}
.ai-fmsg.ai .ai-fbubble{background:#fff;border:1px solid #e8e8e8;color:#1a1a1a}
.ai-fmsg.user .ai-fbubble{background:#1bbae1;color:#fff}
.ai-ftip{padding:40px 10px;text-align:center;color:#c5c5c5;font-size:13px}

#aiFloatBar{display:flex;align-items:center;gap:6px;width:400px;height:54px;padding:0 8px 0 6px;
    background:#fff;border-radius:27px;border:1px solid #eceff3;box-shadow:0 6px 24px rgba(20,50,80,.14);
    position:relative}
#aiFloatChevron{width:38px;height:38px;min-width:38px;border:none;border-radius:50%;background:transparent;
    cursor:pointer;display:flex;align-items:center;justify-content:center;padding:0;color:#8a97a3;
    position:relative;-webkit-tap-highlight-color:transparent;user-select:none;touch-action:manipulation}
#aiFloatChevron:hover{background:#f0f2f5;color:#4a5560}
#aiFloatChevron svg{width:17px;height:17px;stroke:currentColor;fill:none;stroke-width:2.2;stroke-linecap:round;
    transition:transform .2s ease}

/* 长按 ▼ 箭头 → 直接展开完整对话面板：按下期间给一圈旋转进度反馈 */
#aiFloatChevron.ai-lp{background:#e4f2f9;color:#1bbae1}
#aiFloatChevron.ai-lp svg{transform:rotate(180deg)}
#aiFloatChevron.ai-lp::after{content:'';position:absolute;inset:-1px;border-radius:50%;
    border:2px solid transparent;border-top-color:#1bbae1;border-right-color:rgba(27,186,225,.35);
    animation:aiLpSpin .48s linear forwards;pointer-events:none}
@keyframes aiLpSpin{from{transform:rotate(0)}to{transform:rotate(360deg)}}

/* 首次进入输入条状态时的一次性用法提示 */
.ai-lp-tip{position:absolute;left:6px;bottom:calc(100% + 8px);white-space:nowrap;z-index:2;
    background:rgba(38,50,60,.94);color:#fff;font-size:12px;line-height:1.4;padding:6px 10px;border-radius:8px;
    box-shadow:0 4px 14px rgba(0,0,0,.18);pointer-events:none;
    visibility:hidden;opacity:0;transform:translateY(4px);
    transition:opacity .2s ease,transform .2s ease,visibility .2s}
.ai-lp-tip.show{visibility:visible;opacity:1;transform:translateY(0)}
#aiFloatInput{flex:1;height:38px;border:none;background:transparent;outline:none;font-size:14px;color:#333;padding:0 4px}
#aiFloatInput::placeholder{color:#b3bcc6}
#aiFloatSend{width:38px;height:38px;min-width:38px;border-radius:50%;border:none;cursor:pointer;padding:0;
    background:linear-gradient(135deg,#3ec6f0,#1bbae1 55%,#1297cf);
    box-shadow:0 3px 8px rgba(27,186,225,.4);display:flex;align-items:center;justify-content:center;
    transition:transform .1s ease}
#aiFloatSend svg{width:17px;height:17px;fill:#fff;margin-left:-1px}
#aiFloatSend:active:not(:disabled){transform:scale(.9)}
#aiFloatSend:disabled{background:#d5dde3;box-shadow:none;cursor:not-allowed}
#aiFloatSend.busy{width:auto;min-width:62px;border-radius:19px;padding:0 12px;font-size:12px;color:#fff}
#aiFloatSend.busy svg{display:none}
#aiFloatSend.busy::after{content:'发送中'}

/* 状态条（正在思考…） */
.ai-fsys{display:flex;align-items:center;gap:7px;padding:8px 12px;margin-bottom:10px;
    background:#f0f7fb;border:1px solid #dceaf3;border-radius:12px;
    font-size:12.5px;color:#4a7893;animation:aiFadeIn .2s ease}
.ai-fsys-spin{width:13px;height:13px;border-radius:50%;flex-shrink:0;
    border:2px solid #cfe4ef;border-top-color:#1bbae1;animation:aiSpin .7s linear infinite}
@keyframes aiSpin{to{transform:rotate(360deg)}}
@keyframes aiFadeIn{from{opacity:0}to{opacity:1}}

/* 思考过程折叠面板 */
/* 思考面板作为 .ai-fmsg 的第三个 flex */
.ai-fthink{flex:0 0 calc(100% - 36px);width:auto;max-width:none;
    margin:6px 0 0 36px;box-sizing:border-box}
.ai-fthink-toggle{display:inline-block;font-size:12px;color:#8aa0b4;cursor:pointer;
    background:#eef4f9;border-radius:10px;padding:3px 10px;user-select:none}
.ai-fthink-toggle:hover{color:#1bbae1;background:#e4f2f9}
.ai-fthink-arrow{display:inline-block;font-size:10px;transition:transform .15s;margin-left:2px}
.ai-fthink-arrow.open{transform:rotate(90deg)}
.ai-fthink-body{display:none;margin-top:6px;background:#f6fafc;border:1px solid #e6eef5;
    border-radius:10px;padding:8px 12px}
.ai-fthink-body.open{display:block}
.ai-fthink-item{font-size:12px;color:#5d7183;padding:4px 0;border-bottom:1px dashed #e8eff5;
    display:flex;flex-wrap:wrap;gap:4px;align-items:baseline}
.ai-fthink-item:last-child{border-bottom:none}
.ai-fthink-item b{color:#3a5568;font-weight:600}
.ai-fthink-item.fail b{color:#c0392b}
.ai-fthink-item code{flex-basis:100%;background:#eaf1f7;border-radius:4px;padding:2px 8px;
    font-size:11px;color:#c7254e;word-break:break-all}
.ai-fthink-detail{color:#93a5b5;font-size:11px;flex-basis:100%}
.ai-fthink-ico{color:#4caf50;font-size:11px}
.ai-fthink-item.fail .ai-fthink-ico{color:#c0392b}

/* 修改确认卡片 */
.ai-fcard{width:100%;margin:10px 0;background:#fff;border:1px solid #f0d9a8;border-radius:14px;
    overflow:hidden;box-shadow:0 3px 14px rgba(240,173,78,.14);animation:aiFadeIn .2s ease}
.ai-fcard-head{display:flex;align-items:center;gap:6px;padding:10px 12px;
    background:linear-gradient(135deg,#f0ad4e,#e89b32);color:#fff;font-size:13px;font-weight:600}
.ai-fcard-head .ai-fcard-ico{font-size:13px}
.ai-fcard-body{max-height:300px;overflow-y:auto;padding:8px 12px}
.ai-fp-all{display:flex;align-items:center;gap:6px;font-size:12.5px;color:#3a5568;
    padding:6px 0;border-bottom:1px dashed #eee;margin-bottom:6px}
.ai-fp-group{border:1px solid #eceff3;border-radius:10px;margin-bottom:8px;overflow:hidden}
.ai-fp-group.danger{border-color:#e0b4b4;background:#fdf7f7}
.ai-fp-ghead{display:flex;align-items:center;gap:6px;padding:8px 10px;font-size:12.5px;flex-wrap:wrap;cursor:pointer}
.ai-fp-gtitle{font-weight:600;color:#3a5568;flex:1;min-width:0;word-break:break-all}
.ai-fp-group.danger .ai-fp-gtitle{color:#a94442}
.ai-fp-badge{background:#d9534f;color:#fff;font-size:10px;padding:1px 6px;border-radius:3px;flex-shrink:0}
.ai-fp-risk{font-size:11px;color:#c0392b;flex-basis:100%}
.ai-fp-toggle{font-size:11px;color:#1bbae1;cursor:pointer;flex-shrink:0}
.ai-fp-sql{display:none;padding:0 10px 8px}
.ai-fp-sql textarea{width:100%;font-family:Menlo,Monaco,Consolas,monospace;font-size:11px;
    border:1px solid #dde4ea;border-radius:6px;padding:6px;resize:vertical;min-height:52px}
.ai-fp-sqltip{font-size:10.5px;color:#999;margin-top:3px}
.ai-fp-items{display:none;padding:4px 10px 8px;border-top:1px dashed #eee}
.ai-fp-items.open{display:block}
.ai-fp-row{display:flex;align-items:flex-start;gap:6px;padding:4px 0;font-size:12px;color:#5d7183}
.ai-fp-row .desc{color:#a0aab4;font-size:11px;margin-left:4px}
.ai-fp-foot{display:flex;align-items:center;gap:8px;padding:10px 12px;border-top:1px solid #f0f0f0;background:#fafbfc}
.ai-fp-count{flex:1;font-size:12px;color:#8a97a3}
.ai-fp-btn{border:none;border-radius:8px;padding:6px 14px;font-size:12.5px;cursor:pointer}
.ai-fp-btn.cancel{background:#f0f2f5;color:#6b7785}
.ai-fp-btn.cancel:hover{background:#e4e8ec}
.ai-fp-btn.exec{background:#1bbae1;color:#fff}
.ai-fp-btn.exec:hover{background:#1297cf}
.ai-fp-btn.exec:disabled{background:#d5dde3;cursor:not-allowed}
.ai-fp-confirm{padding:8px 12px;background:#fff2f0;border-top:1px solid #ffccc7;
    color:#cf1322;font-size:12px;display:none}
.ai-fp-confirm.show{display:block}
.ai-fp-confirm button{margin-top:6px;border:none;border-radius:8px;padding:5px 12px;
    font-size:12px;cursor:pointer;background:#d9534f;color:#fff;margin-right:6px}
.ai-fp-confirm button.gray{background:#f0f2f5;color:#6b7785}
.ai-fp-done{padding:8px 12px;font-size:12px;color:#4caf50;background:#f3faf5}

/* 取消后折叠成的可点击提示条（点击即恢复成完整确认卡片） */
.ai-fp-pending{display:flex;align-items:center;gap:8px;padding:9px 12px;cursor:pointer;
    background:#fff8ec;border-top:1px solid #f5e3c0;color:#a0691a;font-size:12.5px;
    user-select:none;transition:background .15s ease}
.ai-fp-pending:hover{background:#fdf1dc}
.ai-fp-pending:active{background:#fbe9cd}
.ai-fp-pending .ai-fp-pending-ico{font-size:13px;flex-shrink:0;line-height:1}
.ai-fp-pending .ai-fp-pending-txt{flex:1;min-width:0;word-break:break-all}
.ai-fp-pending .ai-fp-pending-go{font-size:11px;color:#c08a3e;flex-shrink:0}
.ai-fp-pending .ai-fp-pending-del{font-size:11px;color:#c0392b;flex-shrink:0;
    padding:2px 8px;border-radius:6px;background:#fdeceb;border:1px solid #f5c6c3;cursor:pointer}
.ai-fp-pending .ai-fp-pending-del:hover{background:#fbd9d6}

/* 计划任务销毁按钮 */
.ai-fp-btn.destroy{background:#fff1f0;color:#c0392b;border:1px solid #f5c6c3}
.ai-fp-btn.destroy:hover{background:#fde2e0}
.ai-fp-btn.destroy:disabled{opacity:.55;cursor:not-allowed}

/* 模型切换条 */
.ai-fmodel{display:none;align-items:center;gap:6px;padding:8px 12px;background:#f7fafd;
    border-bottom:1px solid #edf1f5;flex-shrink:0;flex-wrap:wrap}
.ai-fmodel.show{display:flex}
.ai-fmodel label{font-size:12px;color:#7a8a99;flex-shrink:0}
.ai-fmodel select{font-size:12px;border:1px solid #dde4ea;border-radius:7px;padding:3px 6px;
    background:#fff;color:#3a5568;outline:none;max-width:130px}
.ai-fmodel .ai-fmodel-tip{flex-basis:100%;font-size:11px;color:#93a5b5}
.ai-fmodel button{border:none;background:#1bbae1;color:#fff;border-radius:7px;
    padding:4px 10px;font-size:12px;cursor:pointer}
.ai-fmodel button:hover{background:#1297cf}

/* 历史对话面板 */
#aiFloatHist{position:absolute;top:0;left:0;right:0;bottom:0;background:#fff;z-index:5;
    display:none;flex-direction:column;transform:translateX(-100%);transition:transform .22s ease}
#aiFloatHist.open{display:flex;transform:translateX(0)}
.ai-fh-head{display:flex;align-items:center;gap:6px;padding:10px 12px;border-bottom:1px solid #edf1f5;flex-shrink:0}
.ai-fh-head .t{flex:1;font-size:13px;font-weight:600;color:#2c3e50}
.ai-fh-head button{border:none;background:transparent;color:#9aa8b5;font-size:12px;cursor:pointer;padding:3px 6px;border-radius:6px}
.ai-fh-head button:hover{background:#f0f2f5;color:#1bbae1}
.ai-fh-head button.close{font-size:16px}
#aiFloatHistList{flex:1;overflow-y:auto;padding:6px 0}
.ai-fh-search{padding:8px 12px;border-bottom:1px solid #f0f2f5;flex-shrink:0}
.ai-fh-search input{width:100%;font-size:12.5px;border:1px solid #dde4ea;border-radius:8px;
    padding:6px 10px;outline:none;color:#3a5568}
.ai-fh-search input:focus{border-color:#1bbae1}
.ai-fh-top{position:absolute;right:30px;top:50%;transform:translateY(-50%);
    font-size:11px;color:#c8b677;cursor:pointer;opacity:0;transition:opacity .15s}
.ai-fh-item:hover .ai-fh-top{opacity:1}
.ai-fh-item.pinned .ai-fh-top{opacity:1;color:#e0a83c}
.ai-fh-pin{color:#e0a83c;font-size:11px;margin-right:3px}
.ai-fh-empty{text-align:center;color:#b5c0c9;font-size:12.5px;padding:34px 0}
.ai-fh-item{position:relative;display:flex;align-items:center;gap:8px;padding:9px 30px 9px 12px;
    cursor:pointer;border-left:3px solid transparent}
.ai-fh-item:hover{background:#f4f9fc;border-left-color:#1bbae1}
.ai-fh-item.active{background:#eaf6fb;border-left-color:#1bbae1}
.ai-fh-body{flex:1;min-width:0}
.ai-fh-t{font-size:12.5px;color:#2c3e50;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.ai-fh-m{font-size:10.5px;color:#93a5b5;margin-top:2px}
.ai-fh-model{flex-shrink:0;display:flex;align-items:center;gap:4px;font-size:10.5px;color:#7a8a99}
.ai-fdot{display:inline-block;width:7px;height:7px;border-radius:50%;background:#d9d9d9}
.ai-fdot.kimi{background:#1a7f5a}
.ai-fdot.deepseek{background:#4E6EF2}
.ai-fdot.doubao{background:#1AD6A2}
.ai-fh-del{position:absolute;right:8px;top:50%;transform:translateY(-50%);color:#c5ced8;
    font-size:14px;text-decoration:none;opacity:0;transition:opacity .15s}
.ai-fh-item:hover .ai-fh-del{opacity:1}
.ai-fh-del:hover{color:#d9534f}

@media (max-width:480px){
    #aiFloatDock{right:0;left:0;bottom:0;align-items:stretch}
    #aiFloatPanel{width:100%;height:80vh;border-radius:16px 16px 0 0;border-left:none;border-right:none}
    #aiFloatBar{width:auto;margin:0 10px 10px}
}
</style>
<button id="aiFloatLauncher" aria-label="智能助手">
    <svg viewBox="0 0 48 48" aria-hidden="true">
        <circle cx="16.5" cy="20" r="3.1" fill="#fff"/>
        <circle cx="31.5" cy="20" r="3.1" fill="#fff"/>
        <path d="M13.5 29.5c2.7 3.6 6.2 5.3 10.5 5.3s7.8-1.7 10.5-5.3" stroke="#fff" stroke-width="3.4" fill="none" stroke-linecap="round"/>
    </svg>
</button>
<div id="aiFloatDock">
    <div id="aiFloatPanel">
        <div id="aiFloatHead">
            <span class="ai-float-title"><span class="ai-fav" style="background:linear-gradient(135deg,#3ec6f0,#1bbae1 55%,#1297cf)"><img class="ai-brand-img" id="aiFBrand" data-provider="<?php echo htmlspecialchars($ai_float_provider) ?>" src="<?php echo $ai_float_logo_src ?>" alt="<?php echo htmlspecialchars($ai_float_brand) ?>"></span>智能助手</span>
            <button class="fbtn" id="aiFloatModel" title="切换模型">⚙</button>
            <button class="fbtn" id="aiFloatNew" title="新对话">＋</button>
            <button class="fbtn" id="aiFloatHistBtn" title="历史对话">☰</button>
            <button class="fbtn" id="aiFloatClose" title="关闭" aria-label="关闭">
                <svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>
        <div class="ai-fmodel" id="aiFloatModelBar">
            <label>厂商</label>
            <select id="aiFProvider">
                <option value="deepseek">DeepSeek</option>
                <option value="kimi">Kimi</option>
                <option value="doubao">豆包</option>
            </select>
            <label>模型</label>
            <select id="aiFModelSel"></select>
            <button id="aiFApply">切换并新会话</button>
            <div class="ai-fmodel-tip">切换后自动开启新对话</div>
        </div>
        <div id="aiFloatBody">
            <div class="ai-ftip">有什么可以帮你的？</div>
        </div>
        <div id="aiFloatHist">
            <div class="ai-fh-head">
                <span class="t">历史对话</span>
                <button id="aiFhClear">清空</button>
                <button class="close" id="aiFhClose">✕</button>
            </div>
            <div class="ai-fh-search"><input type="text" id="aiFhSearch" placeholder="搜索对话标题..."></div>
            <div id="aiFloatHistList"></div>
        </div>
    </div>
    <div id="aiFloatBar">
        <div class="ai-lp-tip" id="aiFloatLpTip">长按 ▼ 可直接打开完整对话</div>
        <button id="aiFloatChevron" aria-label="收起（长按可直接打开对话）" title="单击收起，长按直接打开对话">
            <svg viewBox="0 0 24 24"><polyline points="6 9 12 15 18 9"/></svg>
        </button>
        <input type="text" id="aiFloatInput" maxlength="2000" placeholder="向助手描述你要做的事" autocomplete="off">
        <button id="aiFloatSend" disabled aria-label="发送">
            <svg viewBox="0 0 24 24"><path d="M2.7 21.3 23 12 2.7 2.7 2.4 9.9l15 2.1-15 2.1z"/></svg>
        </button>
    </div>
</div>
<script>
(function(){
    var L=document.getElementById('aiFloatLauncher'), D=document.getElementById('aiFloatDock'),
        P=document.getElementById('aiFloatPanel'), B=document.getElementById('aiFloatBody'),
        C=document.getElementById('aiFloatChevron'), IW=document.getElementById('aiFloatInput'),
        S=document.getElementById('aiFloatSend'), CB=document.getElementById('aiFloatClose'),
        NB=document.getElementById('aiFloatNew'), HB=document.getElementById('aiFloatHistBtn'),
        H=document.getElementById('aiFloatHist'), HL=document.getElementById('aiFloatHistList'),
        HCB=document.getElementById('aiFhClose'), HCL=document.getElementById('aiFhClear'),
        HS=document.getElementById('aiFhSearch'),
        MB=document.getElementById('aiFloatModel'), MBAR=document.getElementById('aiFloatModelBar'),
        MP=document.getElementById('aiFProvider'), MS=document.getElementById('aiFModelSel'),
        MA=document.getElementById('aiFApply'), LPT=document.getElementById('aiFloatLpTip');
    if(!L||!D||!P||!B||!C||!IW||!S||!CB){ return; }

    var KEY='ai_float_state', SID_KEY='ai_float_sid';
    var API='ai/chat.php', CONFIRM='ai/confirm.php', HIST='ai/history.php';
    var BRANDS=<?php echo json_encode($ai_float_brands, JSON_UNESCAPED_UNICODE) ?>;
    var LOGOS=<?php echo json_encode($AI_BRAND_LOGO_DATA, JSON_UNESCAPED_UNICODE) ?>;
    var AVATAR=<?php echo json_encode($ai_float_avatar, JSON_UNESCAPED_UNICODE) ?>;
    function brandKey(){
        var k = MP && MP.value ? MP.value : <?php echo json_encode($ai_float_provider, JSON_UNESCAPED_UNICODE) ?>;
        return BRANDS[k] ? k : 'deepseek';
    }
    function brandName(){ return BRANDS[brandKey()] || 'AI'; }
    function brandLogoSrc(k){ return LOGOS[k] || LOGOS['deepseek'] || ''; }
    function refreshBrandLabels(){
        var k=brandKey(), n=brandName(), src=brandLogoSrc(k);
        var avs=document.querySelectorAll('#aiFloatBody .ai-brand-img, #aiFBrand');
        for(var i=0;i<avs.length;i++){
            avs[i].setAttribute('data-provider', k);
            avs[i].setAttribute('src', src);
            avs[i].setAttribute('alt', n);
        }
    }
    var sending=false, sessionId='';
    try{ sessionId=localStorage.getItem(SID_KEY)||''; }catch(e){}

    function esc(s){ return String(s==null?'':s).replace(/[&<>"/]/g,function(c){
        return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;','/':'&#47;'}[c]; }); }
    function saveState(v){ try{ localStorage.setItem(KEY,v); }catch(e){} }
    function loadState(){ try{ return localStorage.getItem(KEY)||'icon'; }catch(e){ return 'icon'; } }
    function setSid(v){
        sessionId=v;
        try{ localStorage.setItem(SID_KEY,v||''); }catch(e){}
        // 清空会话时一并丢弃未发送的历史队列，避免串到下一个会话
        if(!v){ if(histQueue) histQueue.length=0; return; }
        histFlush();   // 拿到会话ID后，把此前排队的第一条用户消息补发
    }

    // 通用请求
    /**
     * @param {number} [timeoutMs] 超时（毫秒，默认 60000；列表类请传 15000）。
     *   列表类请求应传短超时（如 15000）：原先统一 180 秒，
     *   后端一旦被锁住，前端要干等 3 分钟才提示，看上去就是"永远加载中"。
     */
    function req(url, data, cb, eb, timeoutMs){
        var xhr=new XMLHttpRequest();
        xhr.open('POST', url, true);
        xhr.setRequestHeader('Content-Type','application/x-www-form-urlencoded');
        /**
         * 默认超时 180 秒 → 60 秒。
         *
         * 旧值危害：AI 请求等待期间一直占着浏览器连接；配合后端 session 锁，
         * 一次 AI 卡顿能把整个后台堵住三分钟（其他页面全卡在 session_start）。
         * 60 秒对一轮模型返回足够，超时后用户可手动重试。
         */
        xhr.timeout=(typeof timeoutMs==='number'&&timeoutMs>0)?timeoutMs:60000;
        xhr.onreadystatechange=function(){
            if(xhr.readyState!==4) return;
            var raw=xhr.responseText||'';
            try{ cb(JSON.parse(raw)); return; }
            catch(e){
                // 带上响应原文片段，便于定位（PHP notice / 500 页面等）
                var tip=(raw||'').replace(/<[^>]+>/g,' ').replace(/\s+/g,' ').trim();
                eb('返回解析失败（HTTP '+xhr.status+'）'+(tip?'：'+tip.substring(0,120):''));
            }
        };
        xhr.ontimeout=function(){ eb('请求超时，请重试'); };
        xhr.onerror=function(){ eb('网络异常'); };
        var parts=[]; for(var k in data){ if(data.hasOwnProperty(k)) parts.push(encodeURIComponent(k)+'='+encodeURIComponent(data[k])); }
        xhr.send(parts.join('&'));
    }

    // 气泡
    function bubbleEl(role, text){
        var tip=B.querySelector('.ai-ftip'); if(tip) tip.remove();
        var d=document.createElement('div'); d.className='ai-fmsg '+(role==='user'?'user':'ai');
        var av = role==='user'
        ? '<span class="ai-fav"><img class="ai-fav-img" src="'+esc(AVATAR)+'" alt="avatar" onerror="this.onerror=null;this.src=\'../assets/img/user.png\'"></span>'
        : '<span class="ai-fav"><img class="ai-brand-img" data-provider="'+esc(brandKey())+'" src="'+esc(brandLogoSrc(brandKey()))+'" alt="'+esc(brandName())+'"></span>';
    d.innerHTML=av+'<span class="ai-fbubble">'+esc(text)+'</span>';
        B.appendChild(d); B.scrollTop=B.scrollHeight; return d;
    }
    /**
     * @param {boolean} [noSave] true = 只渲染、不写历史库。
     *   打开一条历史对话时会用它逐条回放消息；若不跳过，
     *   每回放一次就会把整段对话再 INSERT 一遍，消息数成倍增长。
     */
    function bubble(role,text,noSave){
        var el=bubbleEl(role,text);
        if(!noSave) histAppend(role, text, role==='user'?text:'');
        return el;
    }
    function rawEl(html){
        var tip=B.querySelector('.ai-ftip'); if(tip) tip.remove();
        var d=document.createElement('div'); d.innerHTML=html;
        B.appendChild(d); B.scrollTop=B.scrollHeight; return d;
    }

    // 状态条
    var sysEl=null;
    function showSys(t){ hideSys(); sysEl=document.createElement('div'); sysEl.className='ai-fsys';
        sysEl.innerHTML='<span class="ai-fsys-spin"></span><span class="ai-fsys-text">'+esc(t)+'</span>';
        B.appendChild(sysEl); B.scrollTop=B.scrollHeight; }
    function setSys(t){ if(sysEl){ var n=sysEl.querySelector('.ai-fsys-text'); if(n) n.textContent=t; } }
    function hideSys(){ if(sysEl&&sysEl.parentNode) sysEl.parentNode.removeChild(sysEl); sysEl=null; }

    // 思考过程
    function attachThink(msgEl, steps){
        if(!steps||!steps.length||!msgEl) return;
        var w=document.createElement('div'); w.className='ai-fthink';
        var h='<a class="ai-fthink-toggle">思考过程 · '+steps.length+' 步 <span class="ai-fthink-arrow">&#9654;</span></a><div class="ai-fthink-body">';
        for(var i=0;i<steps.length;i++){ var s2=steps[i];
            h+='<div class="ai-fthink-item'+(s2.ok===false?' fail':'')+'">'
              +'<span class="ai-fthink-ico">'+(s2.ok===false?'&#10005;':'&#10003;')+'</span>'
              +'<b>'+esc(s2.name||'')+'</b>'
              +(s2.target?'<code>'+esc(s2.target)+'</code>':'')
              +(s2.detail?'<span class="ai-fthink-detail">'+esc(s2.detail)+'</span>':'')+'</div>'; }
        h+='</div>'; w.innerHTML=h; msgEl.appendChild(w);
        w.querySelector('.ai-fthink-toggle').addEventListener('click',function(){
            w.querySelector('.ai-fthink-body').classList.toggle('open');
            w.querySelector('.ai-fthink-arrow').classList.toggle('open'); });
        B.scrollTop=B.scrollHeight;
    }

    // 修改确认卡片
    /* 确认卡片的「折叠 ⇄ 展开」 
     * 交互约定：
     *   取消        → 卡片收起成一行可点击提示：「您有一个计划任务未确认」
     *   点击提示    → 立刻恢复成完整确认卡片
     *   再次取消    → 又变回提示文字（可反复来回）
     *   期间继续发消息 → 提示改为「您还有一个计划任务未执行」*/
    var PEND_TXT_UNCONFIRMED='您有一个计划任务未确认';
    var PEND_TXT_PENDING='您还有一个计划任务未执行';
    var pendingCard=null;   // 当前处于折叠待确认状态的卡片

    function isCardCollapsed(card){
        if(!card) return false;
        return !!card.querySelector('.ai-fp-pending');
    }
    /** 收起成提示文字 */
    function collapseCard(card, text){
        if(!card) return;
        var body=card.querySelector('.ai-fcard-body'); if(body) body.style.display='none';
        var foot=card.querySelector('.ai-fp-foot');   if(foot) foot.style.display='none';
        var cf=card.querySelector('.ai-fp-confirm');  if(cf){ cf.classList.remove('show'); cf.innerHTML=''; }
        var old=card.querySelector('.ai-fp-pending'); if(old) old.remove();
        var oldDone=card.querySelector('.ai-fp-done'); if(oldDone) oldDone.remove();

        var tip=document.createElement('div');
        tip.className='ai-fp-pending';
        tip.innerHTML='<span class="ai-fp-pending-ico">&#9888;</span>'
                     +'<span class="ai-fp-pending-txt">'+esc(text||PEND_TXT_UNCONFIRMED)+'</span>'
                     +'<span class="ai-fp-pending-go">点击展开 &#9654;</span>'
                     +'<span class="ai-fp-pending-del" title="作废这个计划任务">销毁</span>';
        tip.addEventListener('click', function(e){
            if(e.target && e.target.classList && e.target.classList.contains('ai-fp-pending-del')) return;
            expandCard(card);
        });
        var dbtn=tip.querySelector('.ai-fp-pending-del');
        if(dbtn) dbtn.addEventListener('click', function(e){ e.stopPropagation(); destroyPlan(card); });
        card.appendChild(tip);
        pendingCard=card;
        B.scrollTop=B.scrollHeight;
    }
    /** 恢复成完整卡片（再次取消又会变回提示） */
    function expandCard(card){
        if(!card) return;
        var tip=card.querySelector('.ai-fp-pending'); if(tip) tip.remove();
        var oldDone=card.querySelector('.ai-fp-done'); if(oldDone) oldDone.remove();
        var body=card.querySelector('.ai-fcard-body'); if(body) body.style.display='';
        var foot=card.querySelector('.ai-fp-foot');   if(foot) foot.style.display='';
        updateCardCount(card);
        B.scrollTop=B.scrollHeight;
        setTimeout(function(){ try{ card.scrollIntoView({block:'nearest'}); }catch(e){} }, 0);
    }
    /** 只改提示文案，不展开 */
    function setPendingText(card, text){
        if(!card) return;
        var el=card.querySelector('.ai-fp-pending');
        if(!el){ collapseCard(card, text); return; }
        var t=el.querySelector('.ai-fp-pending-txt');
        if(t) t.textContent=text;
    }
    /** 计划已处理（执行成功/被销毁），不再追踪 */
    function clearPending(card){
        if(!card || pendingCard===card) pendingCard=null;
    }

    /**
     * 判断 AI 的回复是否在说「还有计划任务没确认/没执行」。
     * 命中就把已折叠的待确认计划重新顶出来（滚动到可见位置），
     * 让管理员不用往上翻去找那张卡片。
     */
    var PEND_RE=/[您你]?还有[^。！？\n]{0,14}?计划(任务)?[^。！？\n]{0,10}?(未|没有|没能|没|有待|待)(确认|执行)|计划(任务)?[^。！？\n]{0,10}?(未|没有|没能|没|有待|待)(确认|执行)|还有[^。！？\n]{0,12}?计划(任务)?[^。！？\n]{0,6}?(未|没有|没能|没|有待|待)(确认|执行)/;
    function aiSaysPending(text){
        if(!text) return false;
        return PEND_RE.test(String(text));
    }
    /** AI 提到还有未确认计划 → 把那张卡片/提示重新弄出来 */
    function surfacePending(){
        if(!pendingCard) return;
        if(isCardCollapsed(pendingCard)){
            setPendingText(pendingCard, PEND_TXT_PENDING);
        }
        // 滚动到可见位置
        setTimeout(function(){
            try{ pendingCard.scrollIntoView({block:'center', behavior:'smooth'}); }
            catch(e){ B.scrollTop=B.scrollHeight; }
        }, 60);
    }

    function renderPlanCard(plan, token){
        var groups=plan.groups||[];
        var h='<div class="ai-fcard" data-token="'+esc(token)+'">'
            + '<div class="ai-fcard-head"><span class="ai-fcard-ico">&#9888;</span> AI 请求执行以下修改</div>'
            + '<div class="ai-fcard-body">'
            + '<label class="ai-fp-all"><input type="checkbox" class="fp-checkall" checked> <strong>全选（默认全部执行）</strong></label>';
        for(var g=0; g<groups.length; g++){
            var grp=groups[g], items=grp.items||[];
            var isDel=/^\s*delete\s/i.test(grp.sql||'');
            var isHigh=isDel||(grp.title||'').indexOf('【高风险】')!==-1||(grp.title||'').indexOf('【删除】')!==-1;
            h+='<div class="ai-fp-group'+(isHigh?' danger':'')+'" data-gid="'+esc(grp.group_id)+'" data-danger="'+(isHigh?1:0)+'">'
              +'<div class="ai-fp-ghead">'
              +'<input type="checkbox" class="fp-gcheck" checked> '
              +'<span class="ai-fp-gtitle">'+(isDel?'<span class="ai-fp-badge">删除</span> ':'')+esc(grp.title)+'</span>'
              +(grp.risk_note?'<span class="ai-fp-risk">&#9888; '+esc(grp.risk_note)+'</span>':'')
              +'<a class="ai-fp-toggle fp-sql-toggle">查看SQL</a>'
              +(items.length?'<a class="ai-fp-toggle fp-items-toggle">展开条目（'+items.length+'）</a>':'')
              +'</div>'
              +'<div class="ai-fp-sql"><textarea spellcheck="false" data-orig="'+esc(grp.sql||'')+'">'+esc(grp.sql||'')+'</textarea>'
              +'<div class="ai-fp-sqltip">可修改 SQL，执行前会重新安全校验。带 {{id}} 的批量计划请勿删占位符。</div></div>';
            if(items.length){
                h+='<div class="ai-fp-items"><label class="ai-fp-row"><input type="checkbox" class="fp-gall" checked> <b>全部（'+items.length+'）</b></label>';
                for(var i=0;i<items.length;i++){
                    var it=items[i];
                    h+='<label class="ai-fp-row"><input type="checkbox" class="fp-item" data-id="'+esc(it.id)+'" checked> '
                      +esc(it.label)+(it.desc?'<span class="desc">'+esc(it.desc)+'</span>':'')+'</label>';
                }
                h+='</div>';
            }
            h+='</div>';
        }
        h+='</div>'
          +'<div class="ai-fp-confirm"></div>'
          +'<div class="ai-fp-foot"><span class="ai-fp-count"></span>'
          +'<button class="ai-fp-btn destroy" title="作废这个计划任务，不可恢复">计划任务销毁</button>'
          +'<button class="ai-fp-btn cancel">取消</button>'
          +'<button class="ai-fp-btn exec">执行</button></div></div>';
        var card=rawEl(h);
        bindCard(card, token);
        updateCardCount(card);
        B.scrollTop=B.scrollHeight;
        return card;
    }

    function bindCard(card, token){
        var body=card.querySelector('.ai-fcard-body');
        if(!body) return;
        // SQL 展开
        var sqls=card.querySelectorAll('.fp-sql-toggle');
        for(var i=0;i<sqls.length;i++){ (function(a){
            a.addEventListener('click',function(e){
                e.stopPropagation();
                var w=a.closest('.ai-fp-ghead').parentNode.querySelector('.ai-fp-sql');
                if(!w) return;
                w.style.display = (w.style.display==='block')?'none':'block';
                a.textContent = (w.style.display==='block')?'收起SQL':'查看SQL';
            });
        })(sqls[i]); }
        // 条目展开
        var its=card.querySelectorAll('.fp-items-toggle');
        for(var j=0;j<its.length;j++){ (function(a){
            a.addEventListener('click',function(e){
                e.stopPropagation();
                var w=a.closest('.ai-fp-ghead').parentNode.querySelector('.ai-fp-items');
                if(!w) return;
                var open=w.classList.toggle('open');
                a.textContent = open?'收起条目':'展开条目（'+w.querySelectorAll('.fp-item').length+'）';
            });
        })(its[j]); }
        // 全选
        var ca=card.querySelector('.fp-checkall');
        if(ca) ca.addEventListener('change',function(){
            var on=ca.checked;
            setAll(card,'.fp-gcheck',on); setAll(card,'.fp-gall',on); setAll(card,'.fp-item',on);
            updateCardCount(card);
        });
        // 组选
        var gcs=card.querySelectorAll('.fp-gcheck');
        for(var k=0;k<gcs.length;k++){ (function(c){
            c.addEventListener('change',function(){
                var grp=c.closest('.ai-fp-group');
                setAllIn(grp,'.fp-item',c.checked); setAllIn(grp,'.fp-gall',c.checked);
                updateCardCount(card);
            });
        })(gcs[k]); }
        // 组内全选
        var gas=card.querySelectorAll('.fp-gall');
        for(var m=0;m<gas.length;m++){ (function(c){
            c.addEventListener('change',function(){
                var grp=c.closest('.ai-fp-group');
                setAllIn(grp,'.fp-item',c.checked);
                var gc=grp.querySelector('.fp-gcheck'); if(gc) gc.checked=c.checked;
                updateCardCount(card);
            });
        })(gas[m]); }
        // 单条
        var pis=card.querySelectorAll('.fp-item');
        for(var n=0;n<pis.length;n++){ (function(c){
            c.addEventListener('change',function(){
                var grp=c.closest('.ai-fp-group');
                var all=grp.querySelectorAll('.fp-item'), sel=grp.querySelectorAll('.fp-item:checked');
                var ga=grp.querySelector('.fp-gall'), gc=grp.querySelector('.fp-gcheck');
                if(ga){ ga.checked=(sel.length===all.length); ga.indeterminate=(sel.length>0&&sel.length<all.length); }
                if(gc){ gc.checked=(sel.length===all.length); gc.indeterminate=(sel.length>0&&sel.length<all.length); }
                updateCardCount(card);
            });
        })(pis[n]); }
        // 取消 / 执行
        var bc=card.querySelector('.ai-fp-btn.cancel');
        if(bc) bc.addEventListener('click',function(){
            // 取消 = 收起成一行提示文字（不销毁计划），点击文字可随时恢复卡片
            collapseCard(card, PEND_TXT_UNCONFIRMED);
        });
        var bd=card.querySelector('.ai-fp-btn.destroy');
        if(bd) bd.addEventListener('click',function(){ destroyPlan(card); });
        var be=card.querySelector('.ai-fp-btn.exec');
        if(be) be.addEventListener('click',function(){
            var danger=card.querySelector('.ai-fp-group[data-danger="1"]');
            var hasDel=false;
            var gs=card.querySelectorAll('.ai-fp-group');
            for(var q=0;q<gs.length;q++){
                if(gs[q].getAttribute('data-danger')!=='1') continue;
                var gc2=gs[q].querySelector('.fp-gcheck');
                if(gc2&&gc2.checked) hasDel=true;
            }
            if(hasDel){
                var cf=card.querySelector('.ai-fp-confirm');
                cf.innerHTML='所选含 <b>DELETE 删除操作</b>，执行后无法恢复（出错会自动整体回滚）。确定继续吗？'
                    +'<div><button class="yes">确认执行</button><button class="gray">再想想</button></div>';
                cf.classList.add('show');
                cf.querySelector('.yes').addEventListener('click',function(){ cf.classList.remove('show'); execCard(card, token); });
                cf.querySelector('.gray').addEventListener('click',function(){ cf.classList.remove('show'); });
                return;
            }
            execCard(card, token);
        });
    }
    /**
     * 计划任务销毁：作废当前会话挂起的计划（服务端 pending_plan 置空）。
     * 销毁后该计划的 token 失效，卡片无法再被执行。
     */
    var DISCARD='ai/discard.php';
    function destroyPlan(card){
        if(!card) return;
        LA.confirm('确定销毁这个计划任务？销毁后不可恢复，需要重新让 AI 生成。', function(){
        var btn=card.querySelector('.ai-fp-btn.destroy');
        if(btn){ btn.disabled=true; btn.textContent='销毁中…'; }
        req(DISCARD, {session_id:sessionId}, function(res){
            if(!res||res.code!==0){
                if(btn){ btn.disabled=false; btn.textContent='计划任务销毁'; }
                alert('销毁失败：'+((res&&res.msg)||'未知错误'));
                return;
            }
            clearPending(card);
            if(card.parentNode) card.parentNode.removeChild(card);
            bubble('ai','计划任务已销毁'+(res.msg?'（'+res.msg+'）':''), true);
            B.scrollTop=B.scrollHeight;
        }, function(err){
            if(btn){ btn.disabled=false; btn.textContent='计划任务销毁'; }
            alert('销毁失败：'+err);
        });
        });
    }
    function setAll(root,sel,v){ var ns=root.querySelectorAll(sel); for(var i=0;i<ns.length;i++){ ns[i].checked=v; ns[i].indeterminate=false; } }
    function setAllIn(root,sel,v){ if(!root) return; var ns=root.querySelectorAll(sel); for(var i=0;i<ns.length;i++){ ns[i].checked=v; ns[i].indeterminate=false; } }
    function updateCardCount(card){
        var total=0, sel=0, gs=card.querySelectorAll('.ai-fp-group');
        for(var i=0;i<gs.length;i++){
            var items=gs[i].querySelectorAll('.fp-item');
            if(items.length>0){
                total+=items.length;
                var c=gs[i].querySelectorAll('.fp-item:checked'); sel+=c.length;
            }else{
                total+=1; var gc=gs[i].querySelector('.fp-gcheck'); if(gc&&gc.checked) sel+=1;
            }
        }
        var n=card.querySelector('.ai-fp-count'); if(n) n.textContent='已选 '+sel+' / 共 '+total+' 条';
    }
    function execCard(card, token){
        var selected=[], edited={}, hasSel=false;
        var gs=card.querySelectorAll('.ai-fp-group');
        for(var i=0;i<gs.length;i++){
            var grp=gs[i], gid=grp.getAttribute('data-gid');
            var ta=grp.querySelector('.ai-fp-sql textarea');
            if(ta){ var orig=ta.getAttribute('data-orig')||''; if(ta.value!==orig) edited[gid]=ta.value; }
            var items=grp.querySelectorAll('.fp-item');
            if(items.length>0){
                var ids=[]; for(var j=0;j<items.length;j++){ if(items[j].checked) ids.push(items[j].getAttribute('data-id')); }
                if(ids.length>0){ selected.push({group_id:gid, item_ids:ids}); hasSel=true; }
            }else{
                var gc=grp.querySelector('.fp-gcheck');
                if(gc&&gc.checked){ selected.push({group_id:gid, item_ids:[]}); hasSel=true; }
            }
        }
        if(!hasSel){ var n=card.querySelector('.ai-fp-count'); if(n) n.textContent='请至少勾选一项'; return; }
        var be=card.querySelector('.ai-fp-btn.exec'); if(be){ be.disabled=true; be.textContent='执行中…'; }
        showSys('正在执行计划，请稍候...');
        req(CONFIRM, {plan_token:token, selected:JSON.stringify(selected), edited:JSON.stringify(edited), session_id:sessionId},
            function(res){
                hideSys();
                if(res.code!==0){ bubble('ai','执行失败：'+(res.msg||'未知错误')); if(be){ be.disabled=false; be.textContent='执行'; } return; }
                var body=card.querySelector('.ai-fcard-body'); if(body) body.style.display='none';
                var foot=card.querySelector('.ai-fp-foot'); if(foot) foot.style.display='none';
                var pm=card.querySelector('.ai-fp-pending'); if(pm) pm.remove();
                var done=document.createElement('div'); done.className='ai-fp-done';
                done.textContent='✔ '+(res.summary||'执行完成'); card.appendChild(done);
                clearPending(card);   // 已执行，不再追踪
                if(res.ai_summary) bubble('ai', res.ai_summary);
                B.scrollTop=B.scrollHeight;
            },
            function(err){ hideSys(); bubble('ai','执行请求失败：'+err); if(be){ be.disabled=false; be.textContent='执行'; } });
    }

    // 历史对话
    var histKw='';
    function openHist(){ if(!H) return; H.classList.add('open'); loadHist(); }
    function closeHist(){ if(!H) return; H.classList.remove('open'); }
    function loadHist(){
        if(!HL) return;
        HL.innerHTML='<div class="ai-fh-empty">加载中...</div>';
        var data={act:'list'};
        if(histKw) data.kw=histKw;
        req(HIST, data, function(res){
            if(!res||res.code!==0){
                HL.innerHTML='<div class="ai-fh-empty">加载失败：'+esc((res&&res.msg)||'未知原因')+'</div>'; return;
            }
            var list=res.list||[];
            if(!list.length){
                /**
                 * 空状态要说清楚是"真没有"还是"归属标识变了导致查不到"。
                 * 服务端在列表为空时会回传 diag：库里总数 + 当前归属标识，
                 * 只看数量与标识，不涉及任何对话内容。
                 */
                var d=res.diag||null;
                var tip;
                if(histKw){
                    tip='没有匹配「'+esc(histKw)+'」的对话';
                }else if(d && d.total>0){
                    tip='当前账号下没有历史对话'
                       +'<br><span style="font-size:11px;color:#c5ced8">数据库里共有 '+esc(d.total)+' 条记录，但不属于当前归属标识（'
                       +esc(d.owner)+'）。<br>旧数据仍在，通常是后台管理员用户名改过导致的。<br>'
                       +'<a href="javascript:void(0)" id="aiFhRelink" style="color:#1bbae1;text-decoration:underline">点此把全部记录关联到当前账号</a></span>';
                }else{
                    tip='暂无历史对话<br><span style="font-size:11px;color:#c5ced8">发一条消息后就会出现在这里</span>';
                }
                HL.innerHTML='<div class="ai-fh-empty">'+tip+'</div>';
                var rl=document.getElementById('aiFhRelink');
                if(rl) rl.addEventListener('click', function(){
                    LA.confirm('把数据库中全部 '+ (d?d.total:0) +' 条对话记录关联到当前账号（'+esc(d?d.owner:'')+'）？', function(){
                    req(HIST,{act:'relink'},function(r2){
                        if(r2&&r2.code===0){ loadHist(); }
                        else alert('关联失败：'+((r2&&r2.msg)||'未知错误'));
                    },function(e){ alert('关联失败：'+e); });
                    });
                });
                return;
            }
            var h='';
            for(var i=0;i<list.length;i++){
                var c=list[i];
                h+='<div class="ai-fh-item'+(c.session_id===sessionId?' active':'')+(c.is_top?' pinned':'')+'" data-sid="'+esc(c.session_id)+'">'
                  +'<div class="ai-fh-body"><div class="ai-fh-t">'
                  +(c.is_top?'<span class="ai-fh-pin">&#128204;</span>':'')
                  +esc(c.title)+'</div>'
                  +'<div class="ai-fh-m">'+esc(c.time)+' · '+c.msg_count+' 条</div></div>'
                  +'<span class="ai-fh-model"><span class="ai-fdot '+esc(c.model)+'"></span>'+esc(c.model_name)+'</span>'
                  +'<a class="ai-fh-top" data-sid="'+esc(c.session_id)+'" data-top="'+(c.is_top?0:1)+'" title="'+(c.is_top?'取消置顶':'置顶')+'">&#128204;</a>'
                  +'<a class="ai-fh-del" data-sid="'+esc(c.session_id)+'" title="删除">✕</a></div>';
            }
            HL.innerHTML=h;
            bindHist();
        }, function(err){
            HL.innerHTML='<div class="ai-fh-empty">加载失败'
               +'<br><span style="font-size:11px;color:#c5ced8">'+esc(err||'')+'</span>'
               +'<br><a href="javascript:void(0)" id="aiFhRetry" style="font-size:11px;color:#1bbae1">点此重试</a></div>';
            var rt=document.getElementById('aiFhRetry');
            if(rt) rt.addEventListener('click', function(){ loadHist(); });
        }, 15000);
    }
    function bindHist(){
        if(!HL) return;
        var items=HL.querySelectorAll('.ai-fh-item');
        for(var i=0;i<items.length;i++){ (function(el){
            el.addEventListener('click',function(e){
                if(e.target.closest('.ai-fh-del')) return;
                var sid=el.getAttribute('data-sid');
                req(HIST,{act:'load',session_id:sid},function(res){
                    if(!res||res.code!==0){ alert('加载失败'); return; }
                    pendingCard=null;   // 切入历史对话，旧的待确认卡片不再追踪
                    setSid(sid); closeHist();
                    B.innerHTML='';
                    var ms=res.messages||[];
                    if(!ms.length){
                        // 明确说明为什么是空的，而不是一片空白让人以为历史丢了
                        var why='';
                        if(res.empty_reason==='expired'){
                            why='<br><span style="font-size:11px;color:#c5ced8">这条对话的内容已随服务端会话清理（默认7天）被删除，无法恢复。</span>';
                        }else if(res.empty_reason==='missing'){
                            why='<br><span style="font-size:11px;color:#c5ced8">服务端已找不到这条会话的记录。</span>';
                        }
                        B.innerHTML='<div class="ai-ftip">该对话暂无消息'+why+'</div>'; return;
                    }
                    for(var k=0;k<ms.length;k++){
                        var m=ms[k], msgEl=null;
                        // 第三个参数 true = 回放不入库，避免每次打开都把消息再写一遍
                        if(m.role==='user') bubble('user',m.content,true);
                        else if(m.role==='assistant') msgEl=bubble('ai',m.content,true);
                        // 第7包只给主页面 renderMsgs 补了 think 面板，悬浮窗这条回放
                        // 链路漏了，导致「切到别的对话再切回来，思考过程又没了」。
                        // 服务端 load 把推理放在 m.think，bubble 返回的原生 el
                        // 正好是 attachThink 需要的 msgEl。
                        if(msgEl && m.think && m.think.length && typeof attachThink==='function'){
                            try{ attachThink(msgEl, m.think); }catch(e){}
                        }
                    }
                    B.scrollTop=B.scrollHeight;
                },function(){ alert('加载失败'); });
            });
        })(items[i]); }
        var tops=HL.querySelectorAll('.ai-fh-top');
        for(var t=0;t<tops.length;t++){ (function(a){
            a.addEventListener('click',function(e){
                e.stopPropagation();
                var sid=a.getAttribute('data-sid'), val=a.getAttribute('data-top');
                req(HIST,{act:'top',session_id:sid,val:val},function(res){
                    if(res&&res.code===0) loadHist(); else alert('置顶失败');
                },function(){ alert('置顶失败'); });
            });
        })(tops[t]); }
        var dels=HL.querySelectorAll('.ai-fh-del');
        for(var j=0;j<dels.length;j++){ (function(a){
            a.addEventListener('click',function(e){
                e.stopPropagation();
                var sid=a.getAttribute('data-sid');
                LA.confirm('删除这条对话？', function(){
                req(HIST,{act:'delete',session_id:sid},function(res){
                    if(res&&res.code===0){ if(sid===sessionId) setSid(''); loadHist(); }
                    else alert('删除失败');
                },function(){ alert('删除失败'); });
                });
            });
        })(dels[j]); }
    }
    function newChat(){
        if(sending) return;
        pendingCard=null;   // 开启新对话，旧的待确认卡片不再追踪
        setSid(''); B.innerHTML='<div class="ai-ftip">有什么可以帮你的？</div>';
        closeHist();
    }
    function clearAll(){
        LA.confirm('确定清空全部历史对话？此操作不可恢复。', function(){
        req(HIST,{act:'clear'},function(res){
            if(res&&res.code===0){ pendingCard=null; setSid(''); loadHist(); B.innerHTML='<div class="ai-ftip">有什么可以帮你的？</div>'; }
            else alert('清空失败');
        },function(){ alert('清空失败'); });
        });
    }

    /**
     * 每条消息即时写入历史（不再等 AI 回复完成才存一次）。
     *
     * 修复要点：
     * 1) 原先 `if(!sessionId) return;` —— 新会话的第一条用户消息发生时
     *    sessionId 还是空的（要等 chat.php 回包才有），于是这条消息直接被丢弃，
     *    连带导致会话标题永远是「新对话」（标题取自第一条 user 消息）。
     *    现在改为先入队，等拿到 sessionId 再补发。
     * 2) 改成串行队列，保证「用户消息 → AI 回复」的先后顺序；
     *    否则两条请求并发，AI 回复可能先落库，标题就取不到了。
     */
    var histQueue=[], histBusy=false, HIST_MAX=200;
    function curModel(){
        // 服务端按厂商键（deepseek/kimi/doubao）匹配，
        // 传具体模型名（如 deepseek-chat）会被判为非法并回退成 kimi，
        // 所以这里优先取厂商下拉的值。
        var psel=document.getElementById('aiFProvider');
        if(psel && psel.value) return psel.value;
        return lsGet(M_KEY_P);
    }
    function histFlush(){
        if(histBusy || !histQueue) return;
        if(!sessionId) return;          // 还没有会话ID，继续等着
        if(!histQueue.length) return;
        histBusy=true;
        var it=histQueue.shift();
        req(HIST,{act:'append', session_id:sessionId, role:it.role,
                  content:it.content, title:it.title||'', model:it.model||''},
            function(){ histBusy=false; histFlush(); },
            function(){ histBusy=false; histFlush(); });
    }
    function histAppend(role, content, title){
        try{
            if(!histQueue) return;
            if(histQueue.length >= HIST_MAX) histQueue.shift();
            histQueue.push({role:role, content:content, title:title||'', model:curModel()});
            histFlush();
        }catch(e){}
    }

    function endSend(){
        hideSys(); sending=false; S.classList.remove('busy'); S.disabled=IW.value.trim()==='';
        try{ IW.focus(); }catch(e){}
    }

    function send(){
        var t=IW.value.trim(); if(!t||sending) return;
        sending=true; S.classList.add('busy'); S.disabled=true; IW.value='';
        bubble('user',t); showSys('正在思考...');
        var thinkSteps=[];
        var doStep=function(step){
            req(API,{session_id:sessionId, message:t, step:step}, function(r){
                if(r&&r.code===0&&r.session_id) setSid(r.session_id);
                if(!r||r.code!==0){ endSend(); bubble('ai','出错了：'+((r&&r.msg)||'未知错误')); return; }
                if(!r.done){
                    var infos=r.stepInfo||[];
                    for(var k=0;k<infos.length;k++) thinkSteps.push(infos[k]);
                    setSys('正在'+(r.status||'处理')+'...'); B.scrollTop=B.scrollHeight;
                    doStep(r.step); return;
                }
                endSend();
                var msgEl=bubble('ai', r.text||'');
                attachThink(msgEl, thinkSteps);
                if(r.plan&&r.plan.groups&&r.plan.groups.length){ renderPlanCard(r.plan, r.plan_token); }
                // AI 说"还有计划任务没确认/没执行" → 把已折叠的那张计划卡片重新顶出来
                else if(aiSaysPending(r.text)){ surfacePending(); }
            }, function(err){ endSend(); bubble('ai',err); });
        };
        doStep(0);
    }

    /**
     * 一次性用法提示：告诉用户「长按 ▼ 可直接打开完整对话」。
     * 只在首次展开输入条时出现一次（记录到 localStorage），避免反复打扰。
     */
    var LP_TIP_KEY='ai_float_lp_tip_v1';
    function lpTipSeen(){ try{ return localStorage.getItem(LP_TIP_KEY)==='1'; }catch(e){ return true; } }
    function hideLpTip(markSeen){
        if(markSeen){ try{ localStorage.setItem(LP_TIP_KEY,'1'); }catch(e){} }
        if(!LPT) return;
        if(lpTipTimer){ clearTimeout(lpTipTimer); lpTipTimer=null; }
        LPT.classList.remove('show');
    }
    function showLpTipOnce(){
        if(!LPT || lpTipSeen()) return;
        LPT.classList.add('show');
        if(lpTipTimer) clearTimeout(lpTipTimer);
        lpTipTimer=setTimeout(function(){ hideLpTip(false); }, 4000);
    }

    function setIcon(){ L.style.display='flex'; D.style.display='none'; saveState('icon'); }
    function setBar(){ L.style.display='none'; D.style.display='flex'; P.classList.remove('open'); C.style.display='flex'; saveState('bar'); setTimeout(function(){try{IW.focus();}catch(e){}},120); showLpTipOnce(); }
    function setPanel(){ L.style.display='none'; D.style.display='flex'; P.classList.add('open'); C.style.display='none'; saveState('panel'); }
    function closePanel(){ P.classList.remove('open'); C.style.display='flex'; saveState('bar'); showLpTipOnce(); }

    window.AIFloat={ open:setPanel, close:setIcon };

    // 模型切换
    var MODELS={
        'deepseek':['deepseek-chat','deepseek-reasoner'],
        'kimi':['kimi-k2.6','kimi-k2.7-code','kimi-k2.7-code-highspeed','kimi-k2-turbo-preview','kimi-k2-0905-preview'],
        'doubao':[]
    };
    // 记住上次选择的厂商/模型，避免每次打开都要重新切换
    var M_KEY_P='ai_float_provider', M_KEY_M='ai_float_model';
    function lsGet(k){ try{ return localStorage.getItem(k)||''; }catch(e){ return ''; } }
    function lsSet(k,v){ try{ localStorage.setItem(k,String(v==null?'':v)); }catch(e){} }

    function pickModel(m){
        if(!MS||!m) return;
        var opts=MS.options;
        for(var i=0;i<opts.length;i++){ if(opts[i].value===m){ MS.value=m; return; } }
    }
    function fillModels(p){
        if(!MS) return;
        var arr=MODELS[p]||[];
        var h='';
        for(var i=0;i<arr.length;i++) h+='<option value="'+esc(arr[i])+'">'+esc(arr[i])+'</option>';
        if(p==='doubao') h='<option value="">（请到 AI 设置填接入点 ID）</option>'+h;
        MS.innerHTML=h;
        // 若上次用过的模型属于当前厂商，自动选上
        pickModel(lsGet(M_KEY_M));
    }
    function saveModel(p, m){ lsSet(M_KEY_P, p); lsSet(M_KEY_M, m||''); }
    /** 打开页面时还原上次的厂商与模型 */
    function restoreModel(){
        if(!MP) return;
        var p=lsGet(M_KEY_P);
        if(p==='deepseek'||p==='kimi'||p==='doubao') MP.value=p;
        fillModels(MP.value);
        pickModel(lsGet(M_KEY_M));
        refreshBrandLabels();
    }
    function toggleModelBar(){
        if(!MBAR) return;
        MBAR.classList.toggle('show');
        if(MBAR.classList.contains('show') && MP){ fillModels(MP.value); }
    }
    function applyModel(){
        if(!MP) return;
        var provider=MP.value, model=MS?MS.value:'';
        if(MA){ MA.disabled=true; MA.textContent='切换中…'; }
        req('ai/switch_model.php',{provider:provider, model:model}, function(res){
            if(MA){ MA.disabled=false; MA.textContent='切换并新会话'; }
            if(!res||res.code!==0){ alert('切换失败：'+((res&&res.msg)||'未知错误')); return; }
            // 记住厂商 + 具体模型，下次打开自动还原（也能让历史列表显示正确标签）
            saveModel(provider, model);
            refreshBrandLabels();
            newChat();
            // 第三参 true：这是一条界面提示，不作为对话内容写进历史
            bubble('ai','已切换至 '+({deepseek:'DeepSeek',kimi:'Kimi',doubao:'豆包'}[provider]||provider)
                +(model?' / '+model:'')+'，已开启新对话。', true);
            if(MBAR) MBAR.classList.remove('show');
        }, function(err){
            if(MA){ MA.disabled=false; MA.textContent='切换并新会话'; }
            alert('切换失败：'+err);
        });
    }
    if(MB) MB.addEventListener('click', toggleModelBar);
    if(MP) MP.addEventListener('change', function(){ fillModels(MP.value); refreshBrandLabels(); });
    if(MA) MA.addEventListener('click', applyModel);

    function refreshSend(){ if(!sending) S.disabled=IW.value.trim()===''; }
    IW.addEventListener('input', refreshSend);
    // 悬浮球（未展开的那个图标）：只支持左右滑动，垂直位置固定
    var LX_KEY='ai_float_launcher_x', LX_MIN=8;
    var lxDrag=null, lxMoved=false, lxSuppress=false, lxSuppressTimer=null;
    function lxWidth(){ return L.offsetWidth || 52; }
    function lxMax(){
        var w=window.innerWidth || (document.documentElement && document.documentElement.clientWidth) || 360;
        return Math.max(0, w - lxWidth());
    }
    function lxApply(px){
        var x=Math.max(0, Math.min(lxMax(), px));
        L.style.left=x+'px';
        L.style.right='auto';
        /* 这里从不设置 top / bottom：上下位置完全不参与拖动 */
        return x;
    }
    function lxSave(px){
        var mx=lxMax();
        try{ localStorage.setItem(LX_KEY, String(mx>0 ? Math.max(0,Math.min(1,px/mx)) : 0)); }catch(e){}
    }
    function lxRestore(){
        var v;
        try{ v=parseFloat(localStorage.getItem(LX_KEY)); }catch(e){ return; }
        if(isNaN(v) || v<0) return;                 // 没拖过 → 保持 CSS 默认 right:18px
        lxApply(Math.min(1,v)*lxMax());
    }
    /** 统一开启「忽略下一次 click」窗口：同时用 CSS 屏蔽命中 + JS 标志双保险 */
    function lxArmSuppress(ms){
        lxSuppress=true;
        L.classList.add('ai-just-shown');
        if(lxSuppressTimer!==null) clearTimeout(lxSuppressTimer);
        lxSuppressTimer=setTimeout(function(){
            lxSuppressTimer=null; lxSuppress=false;
            L.classList.remove('ai-just-shown');
        }, ms||350);
    }
    /** 判断某个屏幕坐标是否落在球的矩形内（用于识别「收起后球盖住点击点」） */
    function lxCoversPoint(x,y){
        if(x===undefined||y===undefined) return false;
        var w=lxWidth(), h=L.offsetHeight||52;
        var vw=window.innerWidth||(document.documentElement&&document.documentElement.clientWidth)||360;
        var vh=window.innerHeight||(document.documentElement&&document.documentElement.clientHeight)||640;
        var left;
        if(L.style.left!=='' && L.style.left!==undefined && L.style.right==='auto'){
            left=parseFloat(L.style.left)||0;         // 拖过：用 left
        }else{
            left=vw-18-w;                              // 没拖过：CSS 默认 right:18px
        }
        var top=vh-18-h;                               // bottom 永远固定 18px
        return x>=left && x<=left+w && y>=top && y<=top+h;
    }
    function lxStart(x,y){
        var r=L.getBoundingClientRect();
        lxDrag={sx:x, sy:y, base:r.left};
        lxMoved=false;
        L.classList.add('ai-dragging');
    }
    function lxMove(x,y,e){
        if(!lxDrag) return;
        var dx=x-lxDrag.sx, dy=y-lxDrag.sy;
        if(!lxMoved){
            if(Math.abs(dy)>12 && Math.abs(dx)<LX_MIN){ lxEnd(); return; }  // 纯上下：不拖，交还页面滚动
            if(Math.abs(dx)<LX_MIN) return;                                   // 未到阈值，仍视为点击
            lxMoved=true;
        }
        if(e && e.preventDefault) e.preventDefault();
        lxApply(lxDrag.base + dx);                                            // 只用 dx，dy 一律丢弃
    }
    function lxEnd(){
        if(!lxDrag) return;
        var moved=lxMoved;
        lxDrag=null; lxMoved=false;
        L.classList.remove('ai-dragging');
        if(moved){
            var r=L.getBoundingClientRect();
            lxSave(r.left);
            lxArmSuppress(350);                    // 抑制拖完紧接着的 click
        }
    }
    function lxClick(e){
        if(lxSuppress){ if(e&&e.preventDefault)e.preventDefault(); return; }  // 交给定时器统一复位
        setBar();
    }
    L.addEventListener('click', lxClick);
    L.addEventListener('contextmenu', function(e){ e.preventDefault(); });  // 移动端长按不弹系统菜单
    if(window.PointerEvent){
        L.addEventListener('pointerdown', function(e){
            if(e.pointerType==='mouse' && e.button!==0) return;
            lxStart(e.clientX, e.clientY);
            try{ L.setPointerCapture(e.pointerId); }catch(err){}
        });
        L.addEventListener('pointermove', function(e){ lxMove(e.clientX, e.clientY, e); });
        L.addEventListener('pointerup', lxEnd);
        L.addEventListener('pointercancel', lxEnd);
    }else{
        L.addEventListener('mousedown', function(e){ if(e.button!==0)return; lxStart(e.clientX, e.clientY); });
        document.addEventListener('mousemove', function(e){ lxMove(e.clientX, e.clientY, e); });
        document.addEventListener('mouseup', lxEnd);
        L.addEventListener('touchstart', function(e){ var t=e.touches&&e.touches[0]||{}; lxStart(t.clientX, t.clientY); }, {passive:true});
        L.addEventListener('touchmove', function(e){ var t=e.touches&&e.touches[0]||{}; lxMove(t.clientX, t.clientY, e); }, {passive:false});
        L.addEventListener('touchend', lxEnd);
        L.addEventListener('touchcancel', lxEnd);
    }
    window.addEventListener('resize', lxRestore);   // 窗口变化后按原比例重新落位并钳制在屏内
    lxRestore();                                    // 打开页面还原上次拖到的水平位置

    /**
     * ▼ 箭头按钮：新增「长按直接呼出完整对话面板」
     *   - 单击：保持原行为（收起到小圆球图标）
     *   - 长按 480ms：一步展开完整对话面板，并聚焦输入框
     * 手指按下期间按钮会显示一圈旋转进度反馈，松手或移开即取消。
     */
    var LP_MS=480, LP_MOVE=12;
    var lpTimer=null, lpFired=false, lpCanceled=false, lpPt=null, lpTipTimer=null;

    function lpClear(){
        if(lpTimer){ clearTimeout(lpTimer); lpTimer=null; }
        if(C) C.classList.remove('ai-lp');
    }
    function lpDown(x, y){
        lpFired=false; lpCanceled=false; lpPt={x:x||0, y:y||0};
        if(C) C.classList.add('ai-lp');
        lpTimer=setTimeout(function(){
            lpTimer=null; lpFired=true;
            if(C) C.classList.remove('ai-lp');
            hideLpTip(true);
            setPanel();                                  // 直接展开完整对话面板
            try{ IW.focus(); }catch(e){}
            try{ if(navigator.vibrate) navigator.vibrate(15); }catch(e){}
        }, LP_MS);
    }
    function lpUp(x, y){
        var had = !!lpTimer;
        lpClear();
        if(lpFired){ lpFired=false; lpPt=null; return; }   // 长按已处理，不再触发单击
        if(lpCanceled || !had){ lpPt=null; return; }       // 已被移开/滑动取消
        if(lpPt && x!==undefined && y!==undefined){
            var dx=x-lpPt.x, dy=y-lpPt.y;
            if(dx*dx+dy*dy > LP_MOVE*LP_MOVE){ lpPt=null; return; }  // 视为滑动，不响应
        }
        var pt=lpPt?{x:lpPt.x,y:lpPt.y}:null;
        lpPt=null;
        /* 球被拖到最左、正好压在 ▼ 收回按钮上时：setIcon() 会让球出现在同一次
           点击的坐标下，浏览器随后补发的 click 命中刚出现的球 → lxClick→setBar，
           输入条又被展开，肉眼就是「收不回去 / 收回又弹出来」。
           只有坐标确实落在球矩形内才短暂屏蔽，默认右下角收起完全无感。 */
        if(pt && lxCoversPoint(pt.x, pt.y)) lxArmSuppress(400);
        setIcon();                                         // 短按：原行为
    }
    function lpCancel(){ lpCanceled=true; lpClear(); lpPt=null; }
    function lpMove(x, y){
        if(!lpTimer || !lpPt) return;
        var dx=x-lpPt.x, dy=y-lpPt.y;
        if(dx*dx+dy*dy > LP_MOVE*LP_MOVE) lpCancel();
    }

    // 移动端长按会弹出系统菜单，需要抑制
    C.addEventListener('contextmenu', function(e){ e.preventDefault(); });

    if(window.PointerEvent){
        C.addEventListener('pointerdown', function(e){
            if(e.pointerType==='mouse' && e.button!==0) return;   // 只响应鼠标左键
            lpDown(e.clientX, e.clientY);
        });
        C.addEventListener('pointerup', function(e){ lpUp(e.clientX, e.clientY); });
        C.addEventListener('pointermove', function(e){ lpMove(e.clientX, e.clientY); });
        C.addEventListener('pointercancel', lpCancel);
        C.addEventListener('pointerleave', function(){ if(lpTimer) lpCancel(); });
    }else{
        C.addEventListener('mousedown', function(e){
            if(e.button!==0) return;
            lpDown(e.clientX, e.clientY);
        });
        C.addEventListener('mouseup', function(e){ lpUp(e.clientX, e.clientY); });
        C.addEventListener('mouseleave', function(){ if(lpTimer) lpCancel(); });
        C.addEventListener('touchstart', function(e){
            var t=e.touches&&e.touches[0]||{}; lpDown(t.clientX, t.clientY);
        }, false);
        C.addEventListener('touchend', function(){ lpUp(); }, false);
        C.addEventListener('touchmove', function(e){
            var t=e.touches&&e.touches[0]||{}; lpMove(t.clientX, t.clientY);
        }, false);
        C.addEventListener('touchcancel', lpCancel, false);
    }
    CB.addEventListener('click', closePanel);
    S.addEventListener('click', function(){ setPanel(); send(); });
    IW.addEventListener('keydown', function(e){ if(e.keyCode===13&&!e.shiftKey){ e.preventDefault(); setPanel(); send(); } });
    if(NB) NB.addEventListener('click', newChat);
    if(HB) HB.addEventListener('click', function(){ setPanel(); openHist(); });
    if(HCB) HCB.addEventListener('click', closeHist);
    if(HCL) HCL.addEventListener('click', clearAll);
    if(HS) HS.addEventListener('input', function(){
        histKw=(HS.value||'').trim();
        clearTimeout(HS._t);
        HS._t=setTimeout(loadHist, 280);   // 防抖，避免每敲一个字都请求
    });

    var st=loadState();
    restoreModel();   // 还原上次选的厂商/模型
    if(st==='bar') setBar(); else if(st==='panel') setPanel(); else setIcon();
    refreshSend();
})();
</script>
