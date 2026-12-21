<?php

include("../includes/common.php");
$title = 'AI助手';

include './head.php';

if ($islogin != 1) {
    exit("<script>window.top.location.href='./login.php';</script>");
}

require_once __DIR__ . '/ai/bootstrap.php';
ai_ensure_tables();


$ai_providers_map = array('deepseek' => 'DeepSeek', 'kimi' => 'Kimi', 'doubao' => '豆包');
$ai_cur_provider = isset($conf['ai_provider']) && $conf['ai_provider'] ? $conf['ai_provider'] : 'deepseek';
$ai_models_map = array(
    'deepseek' => array('deepseek-chat', 'deepseek-reasoner'),
    'kimi' => array('kimi-k2.6', 'kimi-k2.7-code', 'kimi-k2.7-code-highspeed', 'kimi-k2-turbo-preview', 'kimi-k2-0905-preview'),
    'doubao' => array(),
);
$ai_cur_model = isset($conf['ai_model']) && $conf['ai_model'] ? $conf['ai_model'] : '';
// AI 图标用各家官方 logo 图片（内联 data-uri，零路径依赖），不再显示文字
require_once __DIR__ . '/ai/brand_logos.php';
$ai_brand_name = isset($ai_providers_map[$ai_cur_provider]) ? $ai_providers_map[$ai_cur_provider] : 'AI';
$ai_brand_logo_src = isset($AI_BRAND_LOGO_DATA[$ai_cur_provider])
    ? $AI_BRAND_LOGO_DATA[$ai_cur_provider]
    : (isset($AI_BRAND_LOGO_DATA['deepseek']) ? $AI_BRAND_LOGO_DATA['deepseek'] : '');
// 用户头像复用后台导航栏右上角那一套：有客服QQ就取QQ头像，否则用默认图
$ai_user_avatar = !empty($conf['kfqq'])
    ? '//q2.qlogo.cn/headimg_dl?bs=qq&dst_uin='.intval($conf['kfqq']).'&src_uin='.intval($conf['kfqq']).'&fid='.intval($conf['kfqq']).'&spec=100&url_enc=0&referer=bu_interface&term_type=PC'
    : '../assets/img/user.png';
?>
<link rel="stylesheet" href="assets/css/ai_chat.css?ver=<?php echo intval(@filemtime('assets/css/ai_chat.css')) ?>">
<div class="ai-wrap">

<!-- 历史对话侧栏 -->
<div id="ai-history-overlay"></div>
<div id="ai-history-sidebar">
    <div class="ai-hs-head">
        <span class="t"><span class="ai-logo" style="width:26px;height:26px;border-radius:7px;box-shadow:none"><img class="ai-brand-img" data-provider="<?php echo htmlspecialchars($ai_cur_provider) ?>" src="<?php echo $ai_brand_logo_src ?>" alt="<?php echo htmlspecialchars($ai_brand_name) ?>"></span>历史对话</span>
        <button id="ai-hs-new">新对话</button>
        <button id="ai-hs-clear">清空</button>
        <button class="close" id="ai-hs-close">&times;</button>
    </div>
    <div class="ai-fh-search"><input type="text" id="aiFhSearch" placeholder="搜索对话标题..."></div>
    <div id="ai-history-list"></div>
</div>

<div class="ai-main">
    <!-- 顶部栏 -->
    <div class="ai-topbar">
        <div class="ai-brand">
            <span class="ai-logo"><img class="ai-brand-img" data-provider="<?php echo htmlspecialchars($ai_cur_provider) ?>" src="<?php echo $ai_brand_logo_src ?>" alt="<?php echo htmlspecialchars($ai_brand_name) ?>"></span>
            <div class="ai-brand-txt">
                <h1>AI 助手</h1>
                <p>站点智能助手 · 说人话就能改配置</p>
            </div>
        </div>
        <div class="ai-topacts">
            <button class="ai-icobtn" id="ai-history-btn" title="历史对话">
                <svg viewBox="0 0 24 24"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/></svg>历史对话
            </button>
            <button class="ai-icobtn" id="ai-new" title="清空上下文，开始新会话">
                <svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>新会话
            </button>
            <button class="ai-icobtn danger" id="ai-destroy-plan" title="销毁当前会话挂起的计划任务，销毁后不可恢复">
                <svg viewBox="0 0 24 24"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v5M14 11v5"/></svg>计划任务销毁
            </button>
            <a class="ai-icobtn" href="ai_config.php">
                <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-2.9 1.2 2 2 0 1 1-4 0 1.7 1.7 0 0 0-2.9-1.2l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1A1.7 1.7 0 0 0 4.6 15a2 2 0 1 1 0-4 1.7 1.7 0 0 0 1.2-2.9l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1A1.7 1.7 0 0 0 9 4.6a2 2 0 1 1 4 0 1.7 1.7 0 0 0 2.9 1.2l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1A1.7 1.7 0 0 0 19.4 11a2 2 0 1 1 0 4"/></svg>设置
            </a>
            <a class="ai-icobtn" href="ai_audit.php">
                <svg viewBox="0 0 24 24"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>记录
            </a>
        </div>
    </div>

    <!-- 厂商/模型 -->
    <div class="ai-modelbar">
        <div class="ai-mfield">
            <label>厂商</label>
            <select id="ai-provider-sel">
                <?php foreach($ai_providers_map as $pk => $pv): ?>
                <option value="<?php echo $pk ?>" <?php echo $pk===$ai_cur_provider?'selected':'' ?>><?php echo $pv ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="ai-mfield">
            <label>模型</label>
            <select id="ai-model-sel">
                <?php
                $ai_opts = $ai_models_map[$ai_cur_provider] ?? array();
                if($ai_cur_model && !in_array($ai_cur_model, $ai_opts, true)) $ai_opts[] = $ai_cur_model;
                if($ai_cur_provider === 'doubao' && !$ai_cur_model) echo '<option value="">（请到AI设置填接入点ID）</option>';
                foreach($ai_opts as $m) {
                    echo '<option value="' . htmlspecialchars($m) . '"' . ($m === $ai_cur_model ? ' selected' : '') . '>' . htmlspecialchars($m) . '</option>';
                }
                if($ai_cur_provider === 'doubao' && $ai_cur_model) echo '<option value="">（去设置改接入点）</option>';
                ?>
            </select>
        </div>
        <button type="button" class="ai-switchbtn" id="ai-switch-apply">
            <svg viewBox="0 0 24 24"><path d="M16 3l4 4-4 4"/><path d="M20 7H4"/><path d="M8 21l-4-4 4-4"/><path d="M4 17h16"/></svg>切换
        </button>
        <span class="ai-mhint">
            <span class="ai-cur" id="ai-current-tag">当前：<?php echo htmlspecialchars($ai_providers_map[$ai_cur_provider] ?? $ai_cur_provider) ?><?php echo $ai_cur_model ? ' / '.htmlspecialchars($ai_cur_model) : '' ?></span>
            <span class="ai-dirty" id="ai-switch-tip" style="display:none">已改动，点「切换」生效</span>
        </span>
    </div>

    <!-- 聊天区 -->
    <div id="ai-chat-box" class="ai-chat-box">
        <div class="ai-welcome">
            <div class="ai-wlogo"><img class="ai-brand-img" data-provider="<?php echo htmlspecialchars($ai_cur_provider) ?>" src="<?php echo $ai_brand_logo_src ?>" alt="<?php echo htmlspecialchars($ai_brand_name) ?>"></div>
            <h3>有什么可以帮你的？</h3>
            <p>直接用大白话说你要做什么，剩下的交给我</p>
            <div class="ai-suggest">
                <button type="button">把站点名称改成XX商城</button>
                <button type="button">商品名带"测试"的改成5块钱</button>
                <button type="button">商品名带"测试"的全部下架</button>
                <button type="button">看看今天的订单情况</button>
            </div>
        </div>
    </div>

    <!-- 输入区 -->
    <div class="ai-composer">
        <textarea id="ai-input" maxlength="2000" placeholder="输入你的要求，例如：把站点名称改成XX商城"></textarea>
        <div class="ai-composer-foot">
            <span class="ai-hint">Enter 发送 · Shift+Enter 换行 · 涉及修改删除会先列清单等你确认</span>
            <button id="ai-send" class="ai-sendbtn">发送</button>
        </div>
    </div>
</div>
</div>

<script src="assets/js/ai_chat.js?ver=<?php echo intval(@filemtime('assets/js/ai_chat.js')) ?>"></script>
<script>
/* 品牌/头像统一数据源：切换厂商后所有 AI 头像跟着变 */
window.AI_BRAND_MAP = <?php echo json_encode($ai_providers_map, JSON_UNESCAPED_UNICODE) ?>;
window.AI_BRAND_LOGO = <?php echo json_encode($AI_BRAND_LOGO_DATA, JSON_UNESCAPED_UNICODE) ?>;
window.AI_CUR_PROVIDER = <?php echo json_encode($ai_cur_provider, JSON_UNESCAPED_UNICODE) ?>;
window.AI_USER_AVATAR = <?php echo json_encode($ai_user_avatar, JSON_UNESCAPED_UNICODE) ?>;
function brandKey(){
    var p = document.getElementById('ai-provider-sel');
    var k = p && p.value ? p.value : (window.AI_CUR_PROVIDER || 'deepseek');
    return (window.AI_BRAND_MAP && window.AI_BRAND_MAP[k]) ? k : 'deepseek';
}
function brandName(){
    return (window.AI_BRAND_MAP && window.AI_BRAND_MAP[brandKey()]) || 'AI';
}
function brandLogoSrc(k){
    var m = window.AI_BRAND_LOGO || {};
    return m[k] || m['deepseek'] || '';
}
function refreshBrandLabels(){
    // 切换厂商后同步更新页面上所有 AI logo 图片（顶部/侧栏/欢迎页/已渲染气泡）
    var k = brandKey(), src = brandLogoSrc(k), n = brandName();
    var els = document.querySelectorAll('.ai-brand-img');
    for (var i = 0; i < els.length; i++) {
        els[i].setAttribute('data-provider', k);
        els[i].setAttribute('src', src);
        els[i].setAttribute('alt', n);
    }
}
AiChatUI.init({
    chatUrl: 'ai/chat.php',
    confirmUrl: 'ai/confirm.php',
    resetUrl: 'ai/reset.php',
    discardUrl: 'ai/discard.php',
    switchModelUrl: 'ai/switch_model.php',
    providerSel: '#ai-provider-sel',
    modelSel: '#ai-model-sel',
    applyBtn: '#ai-switch-apply',
    switchTip: '#ai-switch-tip',
    currentTag: '#ai-current-tag',
    box: '#ai-chat-box',
    input: '#ai-input',
    sendBtn: '#ai-send',
    newBtn: '#ai-new',
    destroyBtn: '#ai-destroy-plan'
});
</script>

<!-- 历史对话侧栏逻辑 -->
<script>
(function(){
    var HURL='ai/history.php';
    function esc(s){ return String(s==null?'':s).replace(/[&<>"]/g,function(c){
        return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]; }); }
        // 原先没有设 timeout：后端一旦卡住，前端会永远停在"加载中..."。
    // 现在列表类请求 15 秒超时，并明确提示 + 提供重试入口。
    function req(data, cb, eb){
        var x=new XMLHttpRequest();
        x.open('POST', HURL, true);
        x.setRequestHeader('Content-Type','application/x-www-form-urlencoded');
        x.timeout=15000;
        x.onreadystatechange=function(){
            if(x.readyState!==4) return;
            try{ cb(JSON.parse(x.responseText)); }
            catch(e){
                var t=(x.responseText||'').replace(/<[^>]+>/g,' ').replace(/\s+/g,' ').trim();
                eb('解析失败（HTTP '+x.status+'）'+(t?'：'+t.substring(0,120):''));
            }
        };
        x.ontimeout=function(){ eb('请求超时（15秒），请重试'); };
        x.onerror=function(){ eb('网络异常'); };
        var ps=[]; for(var k in data){ if(data.hasOwnProperty(k)) ps.push(encodeURIComponent(k)+'='+encodeURIComponent(data[k])); }
        x.send(ps.join('&'));
    }

    var SB=document.getElementById('ai-history-sidebar'),
        OV=document.getElementById('ai-history-overlay'),
        HL=document.getElementById('ai-history-list'),
        HS=document.getElementById('aiFhSearch'),
        BOX=document.getElementById('ai-chat-box');
    var kw='';

    function open(){ SB.classList.add('open'); OV.classList.add('show'); load(); }
    function close(){ SB.classList.remove('open'); OV.classList.remove('show'); }

    function load(){
        if(!HL) return;
        HL.innerHTML='<div class="ai-hs-empty">加载中...</div>';
        var d={act:'list'}; if(kw) d.kw=kw;
        req(d, function(res){
            if(!res||res.code!==0){
                HL.innerHTML='<div class="ai-hs-empty">加载失败：'+esc((res&&res.msg)||'未知原因')+'</div>'; return;
            }
            var list=res.list||[];
            if(!list.length){
                // 空状态要说清是"真没有"还是"归属标识变了"
                var dg=res.diag||null, tip;
                if(kw){
                    tip='没有匹配「'+esc(kw)+'」的对话';
                }else if(dg && dg.total>0){
                    tip='当前账号下没有历史对话'
                       +'<br><span style="font-size:11px;color:#c5ced8">数据库里共有 '+esc(dg.total)+' 条记录，但不属于当前归属标识（'
                       +esc(dg.owner)+'）。<br>旧数据仍在，通常是后台管理员用户名改过导致的。<br>'
                       +'<a href="javascript:void(0)" id="aiHsRelink" style="color:#1bbae1;text-decoration:underline">点此把全部记录关联到当前账号</a></span>';
                }else{
                    tip='暂无历史对话<br><span style="font-size:11px;color:#c5ced8">发一条消息后就会出现在这里</span>';
                }
                HL.innerHTML='<div class="ai-hs-empty">'+tip+'</div>';
                var rl=document.getElementById('aiHsRelink');
                if(rl) rl.addEventListener('click', function(){
                    LA.confirm('把数据库中全部 '+(dg?dg.total:0)+' 条对话记录关联到当前账号（'+esc(dg?dg.owner:'')+'）？', function(){
                    req({act:'relink'}, function(r2){
                        if(r2&&r2.code===0) load();
                        else alert('关联失败：'+((r2&&r2.msg)||'未知错误'));
                    }, function(e){ alert('关联失败：'+e); });
                    });
                });
                return;
            }
            var h='';
            for(var i=0;i<list.length;i++){
                var c=list[i];
                h+='<div class="ai-hs-item'+(c.is_top?' pinned':'')+'" data-sid="'+esc(c.session_id)+'">'
                  +'<div class="ai-hs-body"><div class="ai-hs-t">'
                  +(c.is_top?'<span class="ai-hs-pin">&#128204;</span>':'')
                  +esc(c.title)+'</div>'
                  +'<div class="ai-hs-m">'+esc(c.time)+' · '+c.msg_count+' 条</div></div>'
                  +'<span class="ai-hs-model"><span class="ai-model-dot '+esc(c.model)+'"></span>'+esc(c.model_name)+'</span>'
                  +'<a class="ai-fh-top" data-sid="'+esc(c.session_id)+'" data-top="'+(c.is_top?0:1)+'" title="'+(c.is_top?'取消置顶':'置顶')+'">&#128204;</a>'
                  +'<a class="ai-hs-del" data-sid="'+esc(c.session_id)+'" title="删除">&#10005;</a></div>';
            }
            HL.innerHTML=h; bind();
        }, function(err){
            HL.innerHTML='<div class="ai-hs-empty">加载失败<br><span style="font-size:11px;color:#c5ced8">'+esc(err||'')+'</span></div>';
        });
    }

    function renderMsgs(msgs, reason){
        if(!BOX) return;
        BOX.innerHTML='';
        if(!msgs.length){
            // 说清为什么是空的，别让人以为历史丢了
            var sub='';
            if(reason==='expired') sub='<p>这条对话的内容已随服务端会话清理（默认7天）被删除，无法恢复。</p>';
            else if(reason==='missing') sub='<p>服务端已找不到这条会话的记录。</p>';
            BOX.innerHTML='<div class="ai-welcome"><div class="ai-wlogo"><img class="ai-brand-img" data-provider="'+esc(brandKey())+'" src="'+esc(brandLogoSrc(brandKey()))+'" alt="'+esc(brandName())+'"></div><h3>该对话暂无消息</h3>'+sub+'</div>';
            return;
        }
        for(var i=0;i<msgs.length;i++){
            var m=msgs[i];
            var $node=null;
            if(m.role==='user') AiChatUI.appendUser(m.content, true);
            else if(m.role==='assistant') $node=AiChatUI.appendAi(m.content, true);
            // 历史里的推理步骤由服务端 load 放在 think 字段带回来，
            // 这里重建折叠的「思考过程 · N 步」面板，而不是平铺成消息气泡。
            if($node && m.think && m.think.length){
                var thinkOk=false;
                if(AiChatUI.attachThink){
                    try{ AiChatUI.attachThink($node, m.think); thinkOk=true; }catch(e){}
                }
                // 兜底：上面那条被静默吞异常 / 方法不存在时，用原生 DOM 再插一次，
                // 避免「代码明明在、面板却不显示」无法排查。两条路只走一条。
                if(!thinkOk){
                    try{
                        var host=$node.get?$node.get(0):$node;
                        var bub=host.querySelector?host.querySelector('.ai-bubble'):null;
                        if(bub && bub.parentNode){
                            var w=document.createElement('div'); w.className='ai-think';
                            var th='<a class="ai-think-toggle">&#128173; 思考过程 · '+m.think.length+' 步 <span class="ai-think-arrow">&#9654;</span></a><div class="ai-think-body">';
                            for(var z=0;z<m.think.length;z++){ var st=m.think[z]||{};
                                th+='<div class="ai-think-item'+(st.ok===false?' fail':'')+'"><span class="ai-think-ico">'+(st.ok===false?'&#10005;':'&#10003;')+'</span><b>'+esc(st.name||'')+'</b>'
                                  +(st.target?'<code>'+esc(st.target)+'</code>':'')
                                  +(st.detail?'<span class="ai-think-detail">'+esc(st.detail)+'</span>':'')+'</div>';
                            }
                            th+='</div>'; w.innerHTML=th;
                            bub.parentNode.insertBefore(w,bub.nextSibling);
                            var tg=w.querySelector('.ai-think-toggle');
                            if(tg) tg.addEventListener('click',function(){
                                w.querySelector('.ai-think-body').classList.toggle('open');
                                this.querySelector('.ai-think-arrow').classList.toggle('open');
                            });
                        }
                    }catch(e2){}
                }
            }
        }
    }

    function bind(){
        if(!HL) return;
        var items=HL.querySelectorAll('.ai-hs-item');
        for(var i=0;i<items.length;i++){ (function(el){
            el.addEventListener('click',function(e){
                if(e.target.closest('.ai-hs-del')||e.target.closest('.ai-fh-top')) return;
                var sid=el.getAttribute('data-sid');
                req({act:'load',session_id:sid}, function(res){
                    if(!res||res.code!==0){ alert('加载失败'); return; }
                    close();
                    try{ AiChatUI.sessionId=sid; localStorage.setItem('ai_chat_sid',sid); }catch(e){}
                    renderMsgs(res.messages||[], res.empty_reason);
                }, function(){ alert('加载失败'); });
            });
        })(items[i]); }
        var tops=HL.querySelectorAll('.ai-fh-top');
        for(var t=0;t<tops.length;t++){ (function(a){
            a.addEventListener('click',function(e){
                e.stopPropagation();
                req({act:'top',session_id:a.getAttribute('data-sid'),val:a.getAttribute('data-top')},
                    function(r){ if(r&&r.code===0) load(); else alert('置顶失败'); }, function(){ alert('置顶失败'); });
            });
        })(tops[t]); }
        var dels=HL.querySelectorAll('.ai-hs-del');
        for(var j=0;j<dels.length;j++){ (function(a){
            a.addEventListener('click',function(e){
                e.stopPropagation();
                var sid=a.getAttribute('data-sid');
                LA.confirm('删除这条对话？', function(){
                req({act:'delete',session_id:sid}, function(r){
                    if(r&&r.code===0){ load(); } else alert('删除失败');
                }, function(){ alert('删除失败'); });
                });
            });
        })(dels[j]); }
    }

    var hb=document.getElementById('ai-history-btn');
    if(hb) hb.addEventListener('click', open);
    var hc=document.getElementById('ai-hs-close');
    if(hc) hc.addEventListener('click', close);
    if(OV) OV.addEventListener('click', close);
    var hn=document.getElementById('ai-hs-new');
    if(hn) hn.addEventListener('click', function(){ close(); if(window.AiChatUI) AiChatUI.newSession(); });
    var hcl=document.getElementById('ai-hs-clear');
    if(hcl) hcl.addEventListener('click', function(){
        LA.confirm('确定清空全部历史对话？此操作不可恢复。', function(){
        req({act:'clear'}, function(r){
            if(r&&r.code===0){ load(); if(window.AiChatUI) AiChatUI.newSession(); } else alert('清空失败');
        }, function(){ alert('清空失败'); });
        });
    });
    if(HS) HS.addEventListener('input', function(){
        kw=(HS.value||'').trim();
        clearTimeout(HS._t);
        HS._t=setTimeout(load, 280);
    });

    // 建议按钮：点击填入输入框
    var sugs=document.querySelectorAll('.ai-suggest button');
    for(var q=0;q<sugs.length;q++){ (function(b){
        b.addEventListener('click', function(){
            var inp=document.getElementById('ai-input');
            if(inp){ inp.value=b.textContent; inp.focus(); }
        });
    })(sugs[q]); }

    // 首次产生真实消息时，自动移除欢迎卡片
    if(BOX && window.MutationObserver){
        new MutationObserver(function(){
            var w=BOX.querySelector('.ai-welcome');
            if(w && BOX.querySelector('.ai-msg')) w.parentNode.removeChild(w);
        }).observe(BOX, {childList:true});
    }
})();
</script>
</body>
</html>
