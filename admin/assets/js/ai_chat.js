
var AiChatUI = {
    opts: {},
    sessionId: '',
    sending: false,

    init: function(opts) {
        this.opts = opts;
        this.sessionId = localStorage.getItem('ai_chat_sid') || '';
        var self = this;

        $(this.opts.sendBtn).on('click', function() { self.send(); });
        var isTouch = ('ontouchstart' in window) || navigator.maxTouchPoints > 0;
        if (!isTouch) {
            $(this.opts.input).on('keydown', function(e) {
                if (e.keyCode === 13 && !e.shiftKey) { e.preventDefault(); self.send(); }
            });
        }
        $(this.opts.newBtn).on('click', function() { self.newSession(); });
        $(this.opts.destroyBtn).on('click', function() { self.destroyPlan(); });
        this.refreshDestroyBtn();

        
        
        this._drainFloatQueue = function() {
            if (!window.AI_FLOAT_MODE || self.sending) return;
            while (window.__aiInbox && window.__aiInbox.length) {
                var t = window.__aiInbox.shift();
                if (!t) continue;
                $(self.opts.input).val(t);
                self.send();
            }
        };
        if (window.AI_FLOAT_MODE) {
            window.__aiOnMessage = function() { self._drainFloatQueue(); };
            window.__floatReady = true;
            this._drainFloatQueue();
        }

        this.AI_MODELS_MAP = {
            deepseek: ['deepseek-chat', 'deepseek-reasoner'],
            kimi: ['kimi-k2.6', 'kimi-k2.7-code', 'kimi-k2.7-code-highspeed', 'kimi-k2-turbo-preview', 'kimi-k2-0905-preview'],
            doubao: []
        };

        this.rebuildModelSel = function(provider, keepModel) {
            var $ms = $(self.opts.modelSel);
            var opts = self.AI_MODELS_MAP[provider] || [];
            $ms.empty();
            if (provider === 'doubao') {
                if (keepModel) {
                    $ms.append('<option value="' + keepModel + '" selected>' + keepModel + '</option>');
                    $ms.append('<option value="">（去设置改接入点）</option>');
                } else {
                    $ms.append('<option value="">（请到AI设置填接入点ID）</option>');
                }
                return;
            }
            var hasSel = false;
            for (var i = 0; i < opts.length; i++) {
                var sel = (opts[i] === keepModel);
                if (sel) hasSel = true;
                $ms.append('<option value="' + opts[i] + '"' + (sel ? ' selected' : '') + '>' + opts[i] + '</option>');
            }
            if (keepModel && !hasSel) $ms.append('<option value="' + keepModel + '" selected>' + keepModel + '</option>');
        };

        
        this._switchDirty = false;

        this.markSwitchDirty = function(dirty) {
            self._switchDirty = (dirty !== false);
            var $btn = $(self.opts.applyBtn);
            if ($btn.length) $btn.toggleClass('pending', self._switchDirty);
            var $tip = $(self.opts.switchTip);
            if ($tip.length) $tip.toggle(self._switchDirty);
        };

        
        if ($(this.opts.providerSel).length) {
            $(this.opts.providerSel).on('change', function() {
                var p = $(this).val();
                self.rebuildModelSel(p, '');
                self.markSwitchDirty(true);
                // 选中即显示对应厂商名（顶部/侧栏/欢迎页 logo 一起刷新）
                if (typeof refreshBrandLabels === 'function') refreshBrandLabels();
            });
        }

        
        if ($(this.opts.modelSel).length) {
            $(this.opts.modelSel).on('change', function() {
                self.markSwitchDirty(true);
            });
        }

        
        this.applySwitch = function() {
            if (!$(self.opts.providerSel).length) return;
            var p = $(self.opts.providerSel).val();
            var m = $(self.opts.modelSel).val() || '';
            var ii = layer.load(2, {shade: [0.1, '#fff']});
            $.post(self.opts.switchModelUrl, {provider: p, model: m}, function(res) {
                layer.close(ii);
                if (res.code !== 0) { layer.msg(res.msg || '切换失败', {icon: 2}); return; }
                self.markSwitchDirty(false);
                self.refreshCurrentTag(p, m);
                if (typeof refreshBrandLabels === 'function') refreshBrandLabels();
                layer.msg(res.msg + '，已开启新会话', {icon: 1});
                self.newSession();
            }, 'json').fail(function() {
                layer.close(ii);
                layer.msg('切换请求失败', {icon: 2});
            });
        };

        
        if (this.opts.applyBtn && $(this.opts.applyBtn).length) {
            $(this.opts.applyBtn).on('click', function() { self.applySwitch(); });
        }

        this.refreshCurrentTag = function(p, m) {
            var map = {deepseek: 'DeepSeek', kimi: 'Kimi', doubao: '豆包'};
            var $tag = $(self.opts.currentTag);
            if ($tag.length) {
                $tag.text('当前：' + (map[p] || p) + (m ? ' / ' + m : ''));
            }
        };
        $(this.opts.box).on('click', '.ai-plan-reopen', function() {
            if (self._pendingPlan) self.openPlan(self._pendingPlan.plan, self._pendingPlan.token);
        });
        if (this.sessionId) {
            $.post('ai/pending.php', {session_id: this.sessionId}, function(res) {
                if (res && res.has && res.plan) {
                    self._pendingPlan = {plan: res.plan, token: res.plan_token};
                    self.appendPlanNotice();
                    self.refreshDestroyBtn();
                }
            }, 'json');
        }
    },

    newSession: function() {
        this._seq++;
        // 开新会话只把本地 sid 置空，chat.php
        this.sessionId = '';
        localStorage.removeItem('ai_chat_sid');
        $(this.opts.box).empty();
        this._pendingPlan = null;
        this.sending = false;
        // 丢弃尚未落库的旧会话消息，避免开新会话后被补写到新 sid
        this._histQueue.length = 0;
        this._histBusy = false;
        this._drainFloatQueue();
        this.appendAi('已开启新会话。请输入你要做的事。');
        this.refreshDestroyBtn();
    },

    
    
    PEND_RE: /[您你]?还有[^。！？\n]{0,14}?计划(任务)?[^。！？\n]{0,10}?(未|没有|没能|没|有待|待)(确认|执行)|计划(任务)?[^。！？\n]{0,10}?(未|没有|没能|没|有待|待)(确认|执行)|还有[^。！？\n]{0,12}?计划(任务)?[^。！？\n]{0,6}?(未|没有|没能|没|有待|待)(确认|执行)/,

    aiSaysPending: function(text) {
        if (!text) return false;
        return this.PEND_RE.test(String(text));
    },

    surfacePending: function() {
        var $box = $(this.opts.box);
        var $hit = $box.find('.ai-plan-reopen');
        if (!$hit.length) {
            
            if (this._pendingPlan) { this.appendPlanNotice(); $hit = $box.find('.ai-plan-reopen'); }
        }
        if (!$hit.length) return;
        var el = $hit.get(0);
        setTimeout(function() {
            try { el.scrollIntoView({block: 'center', behavior: 'smooth'}); }
            catch (e) { $box.scrollTop($box[0].scrollHeight); }
        }, 60);
    },

    refreshDestroyBtn: function() {
        var $b = $(this.opts.destroyBtn);
        if (!$b.length) return;
        var has = !!(this.sessionId && this._pendingPlan);
        $b.prop('disabled', !has);
        $b.attr('title', has ? '销毁当前挂起的计划任务，销毁后不可恢复' : '当前没有待执行的计划任务');
    },

    destroyPlan: function() {
        var self = this;
        if (!this.sessionId) {
            if (window.layer) layer.msg('当前没有会话', {icon: 0}); else alert('当前没有会话');
            return;
        }
        var has = !!this._pendingPlan;
        var tip = has
            ? '确定销毁当前挂起的计划任务？销毁后不可恢复，需要重新让 AI 生成。'
            : '当前没有检测到待执行的计划任务。仍要执行一次销毁操作吗？';
        if (!confirm(tip)) return;

        var $b = $(this.opts.destroyBtn);
        var oldTxt = $b.text();
        $b.prop('disabled', true).text('销毁中…');
        $.post(this.opts.discardUrl, {session_id: this.sessionId}, function(res) {
            $b.text(oldTxt);
            if (!res || res.code !== 0) {
                if (window.layer) layer.msg((res && res.msg) || '销毁失败', {icon: 2});
                else alert('销毁失败：' + ((res && res.msg) || '未知错误'));
                self.refreshDestroyBtn();
                return;
            }
            
            self._pendingPlan = null;
            $(self.opts.box).find('.ai-plan-reopen').closest('.ai-msg').remove();
            if (window.layer) layer.msg(res.msg || '计划任务已销毁', {icon: 1});
            self.appendAi('计划任务已销毁。');
            self.refreshDestroyBtn();
        }, 'json').fail(function() {
            $b.text(oldTxt);
            if (window.layer) layer.msg('销毁请求失败', {icon: 2}); else alert('销毁请求失败');
            self.refreshDestroyBtn();
        });
    },

    esc: function(s) { return $('<div>').text(s == null ? '' : String(s)).html(); },

    md: function(s) {
        var h = this.esc(s);
        h = h.replace(/\*\*([^*]+)\*\*/g, '<b>$1</b>');
        h = h.replace(/`([^`]+)`/g, '<code style="background:#eef3f7;padding:0 4px;border-radius:3px;font-size:12px;color:#c7254e;">$1</code>');
        return h;
    },

    /* 当前厂商键 / 显示名：优先取页面上的厂商下拉，其次取服务端配置 */
    aiBrandKey: function() {
        var p = document.querySelector(this.opts.providerSel);
        var k = p && p.value ? p.value : (window.AI_CUR_PROVIDER || 'deepseek');
        var map = window.AI_BRAND_MAP || {};
        return map[k] ? k : 'deepseek';
    },
    aiBrand: function() {
        var map = window.AI_BRAND_MAP || {};
        return map[this.aiBrandKey()] || 'AI';
    },
    aiBrandLogoSrc: function() {
        var m = window.AI_BRAND_LOGO || {};
        return m[this.aiBrandKey()] || m['deepseek'] || '';
    },
    /* 用户头像复用后台导航栏右上角那一套（QQ头像 / 默认图），加载失败回退默认图 */
    aiAvatarImg: function() {
        var src = window.AI_USER_AVATAR || '../assets/img/user.png';
        return "<img class='ai-avatar-img' src='" + this.esc(src) + "' alt='avatar' onerror=\"this.onerror=null;this.src='../assets/img/user.png'\">";
    },
    appendUser: function(text, skipHistory) {
        $(this.opts.box).append('<div class="ai-msg ai-right"><div class="ai-avatar">' + this.aiAvatarImg() + '</div>' +
            '<div class="ai-bubble">' + this.esc(text) + '</div></div>');
        this.scrollBottom();
        // 切换历史会话重放时只渲染，不再写一遍历史（否则每切一次消息就翻倍）
        if (!skipHistory) this.histAppend('user', text, text);
    },
    appendAi: function(text, skipHistory) {
        var $m = $('<div class="ai-msg ai-left"><div class="ai-avatar ai-avatar-bot">' +
            "<img class='ai-avatar-img ai-brand-img' data-provider='" + this.esc(this.aiBrandKey()) +
            "' src='" + this.esc(this.aiBrandLogoSrc()) + "' alt='" + this.esc(this.aiBrand()) + "'></div>" +
            '<div class="ai-bubble">' + this.md(text || '') + '</div></div>');
        $(this.opts.box).append($m);
        this.scrollBottom();
        if (!skipHistory) this.histAppend('assistant', text || '', '');
        return $m;
    },

    /* AI 助手页面的对话写进历史 —— 串行队列版 */
    _histQueue: [],
    _histBusy: false,
    histAppend: function(role, content, title, sid) {
        try {
            // 入队时绑定「当时的」sessionId：
            //  1) 全新会话第一条 user 消息发出时 sid 还是空，旧代码直接 return 丢弃，
            //     现在改为入队等待，等 chat.php 返回 session_id 后由 _histFlush 补上再发；
            //  2) 绑定后即使中途切换会话，A 的消息也不会被写到 B（不串台）。
            //  3) 串行发送，保证 user → assistant 的先后顺序。
            this._histQueue.push({
                role: role, content: content, title: title || '',
                sid: sid || this.sessionId, tries: 0
            });
            if (this._histQueue.length > 200) this._histQueue.shift();
            this._histFlush();
        } catch(e) {}
    },
    _histFlush: function() {
        if (this._histBusy || !this._histQueue.length) return;
        var it = this._histQueue[0];
        var sid = it.sid || this.sessionId;
        if (!sid) return;                      // 还没拿到 session_id，继续等
        this._histQueue.shift();
        it.sid = sid;
        this._histBusy = true;
        var self = this;
        // 服务端 history.php 的 model 字段只认厂商键(deepseek/kimi/doubao)，
        // 模型下拉的值是具体模型名，故优先上报厂商下拉值（与悬浮窗 curModel 一致）。
        var psel = document.querySelector(this.opts.providerSel);
        var msel = document.querySelector(this.opts.modelSel);
        var provider = psel ? psel.value : '';
        $.post('ai/history.php', {
            act: 'append',
            session_id: sid,
            role: it.role,
            content: it.content,
            title: it.title,
            model: provider || (msel ? msel.value : '')
        }, function(){ self._histBusy = false; self._histFlush(); }, 'json')
        .fail(function(){
            // 网络抖动/服务端 500 时静默重试最多 2 次，不再一次失败就永久丢消息
            self._histBusy = false;
            if (it.tries < 2) { it.tries++; self._histQueue.unshift(it); }
            setTimeout(function(){ self._histFlush(); }, 300);
        });
    },

    attachThink: function($msg, steps) {
        var html = '<div class="ai-think">' +
            '<a class="ai-think-toggle">&#128173; 思考过程 · ' + steps.length + ' 步 <span class="ai-think-arrow">&#9654;</span></a>' +
            '<div class="ai-think-body">';
        for (var i = 0; i < steps.length; i++) {
            var s = steps[i];
            html += '<div class="ai-think-item' + (s.ok === false ? ' fail' : '') + '">' +
                '<span class="ai-think-ico">' + (s.ok === false ? '&#10005;' : '&#10003;') + '</span>' +
                '<b>' + this.esc(s.name || '') + '</b>' +
                (s.target ? '<code>' + this.esc(s.target) + '</code>' : '') +
                (s.detail ? '<span class="ai-think-detail">' + this.esc(s.detail) + '</span>' : '') +
                '</div>';
        }
        html += '</div></div>';
        $msg.find('.ai-bubble').after(html);
        $msg.find('.ai-think-toggle').on('click', function() {
            $(this).siblings('.ai-think-body').toggleClass('open');
            $(this).find('.ai-think-arrow').toggleClass('open');
        });
        this.scrollBottom();
    },

    appendSys: function(text) {
        var $m = $('<div class="ai-msg ai-sys"><div class="ai-bubble"><i class="fa fa-spinner fa-spin"></i> <span class="ai-sys-text">' +
            this.esc(text) + '</span></div></div>');
        $(this.opts.box).append($m);
        this.scrollBottom();
        return $m;
    },
    scrollBottom: function() {
        var $box = $(this.opts.box);
        $box.scrollTop($box[0].scrollHeight);
    },

    appendPlanNotice: function() {
        $(this.opts.box).append('<div class="ai-msg ai-sys"><a href="javascript:void(0)" class="ai-plan-reopen">' +
            '<i class="fa fa-exclamation-triangle"></i> 有一个待执行的计划，点我重新打开确认窗口</a></div>');
        this.scrollBottom();
    },

    _pendingPlan: null,
    _seq: 0,

    send: function() {
        var $input = $(this.opts.input);
        var text = $input.val().trim();
        if (!text || this.sending) return;
        this.sending = true;
        $input.val('');
        this.appendUser(text);
        var $sys = this.appendSys('正在思考...');
        var self = this;
        var mySeq = ++this._seq;

        // 分步轮询：状态由服务端托管，前端只传 step
        var thinkSteps = [];
        var doStep = function(step) {
            var postData = {session_id: self.sessionId, message: text, step: step};
            $.post(self.opts.chatUrl, postData, function(res) {
                if (mySeq !== self._seq) return;
                if (res.code !== 0) {
                    $sys.remove(); self.sending = false;
                    self.appendAi('出错了：' + (res.msg || '未知错误'));
                    self._drainFloatQueue(); return;
                }
                self.sessionId = res.session_id || self.sessionId;
                localStorage.setItem('ai_chat_sid', self.sessionId);
                self._histFlush();   // 全新会话首条 user 在此补上 sid 后落库
                if (!res.done) {
                    var infos = res.stepInfo || [];
                    for (var k = 0; k < infos.length; k++) thinkSteps.push(infos[k]);
                    $sys.find('.ai-sys-text').text('正在' + (res.status || '处理') + '...');
                    self.scrollBottom();
                    doStep(res.step);
                    return;
                }
                $sys.remove();
                self.sending = false;
                var $msg = self.appendAi(res.text || '');
                if (thinkSteps.length) self.attachThink($msg, thinkSteps);
                if (res.plan && res.plan.groups && res.plan.groups.length > 0) {
                    self._pendingPlan = {plan: res.plan, token: res.plan_token};
                    self.openPlan(res.plan, res.plan_token);
                    self.appendPlanNotice();
                    self.refreshDestroyBtn();
                }
                // AI 说"还有计划任务没确认/没执行" → 重新把待确认计划提示出来
                if (!res.plan && self._pendingPlan && self.aiSaysPending(res.text)) {
                    self.surfacePending();
                }
                self._drainFloatQueue();
            }, 'json').fail(function(xhr) {
                if (mySeq !== self._seq) return;
                $sys.remove();
                self.sending = false;
                var tip = '请求失败：HTTP ' + xhr.status;
                if (xhr.statusText === 'parsererror') {
                    var m = (xhr.responseText || '').replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').trim();
                    tip = '服务器返回异常：' + m.substring(0, 150);
                } else if (xhr.status === 404) {
                    tip = '找不到 ai/chat.php，请确认 admin/ai/ 目录已完整上传';
                }
                self.appendAi(tip);
                self._drainFloatQueue();
            });
        };
        doStep(0);
    },

    // 批量计划确认弹窗（layer） 
    // 支持SQL查看/编辑（编辑后服务端重新校验）、DELETE红色标识、条目过滤
    openPlan: function(plan, token) {
        var self = this;
        var groups = plan.groups || [];
        var html = '<div style="padding:10px 15px;max-height:55vh;overflow-y:auto;" id="ai-plan-body">';
        html += '<label style="margin-bottom:10px;display:block;"><input type="checkbox" id="ai-plan-checkall" checked> <strong>全选（默认全部执行）</strong></label>';
        for (var g = 0; g < groups.length; g++) {
            var grp = groups[g];
            var itemCount = (grp.items || []).length;
            var isDel = /^\s*delete\s/i.test(grp.sql || '');
            var isHigh = isDel || (grp.title || '').indexOf('【高风险】') !== -1 || (grp.title || '').indexOf('【删除】') !== -1;
            html += '<div class="ai-plan-item' + (isHigh ? ' danger' : '') + '" data-gid="' + grp.group_id + '">';
            html += '<div class="ai-plan-ghead">';
            html += '<input type="checkbox" class="ai-g-check" checked> ';
            html += '<span class="ai-gtitle">' + (isDel ? '<span class="ai-del-badge">删除</span> ' : '') + this.esc(grp.title) + '</span>';
            if (grp.risk_note) html += '<span class="ai-risk">&#9888; ' + this.esc(grp.risk_note) + '</span>';
            html += '<a class="ai-sql-toggle" href="javascript:void(0)">查看/编辑SQL</a>';
            if (itemCount > 0) html += '<span class="ai-plan-toggle">&#9660; 展开选择具体条目（' + itemCount + '条）</span>';
            html += '</div>';
            html += '<div class="ai-sql-wrap" style="display:none;"><textarea class="ai-sql-edit form-control" rows="3" spellcheck="false">' + this.esc(grp.sql) + '</textarea>' +
                    '<div class="ai-sql-tip">可直接修改SQL；执行前会重新进行安全校验。带 {{id}} 的批量计划不要删掉占位符。</div></div>';
            if (itemCount > 0) {
                html += '<div class="ai-plan-items">';
                html += '<div class="ai-item-filter-row"><input type="text" class="ai-item-filter form-control input-sm" placeholder="过滤条目..."></div>';
                html += '<label class="item-row"><input type="checkbox" class="ai-g-all" checked> 全部（' + itemCount + '）</label>';
                for (var i = 0; i < grp.items.length; i++) {
                    var it = grp.items[i];
                    html += '<label class="item-row"><input type="checkbox" class="ai-item-check" data-id="' + it.id + '" checked> ' +
                        this.esc(it.label) + (it.desc ? '<span class="desc">' + this.esc(it.desc) + '</span>' : '') + '</label>';
                }
                html += '</div>';
            }
            html += '</div>';
        }
        html += '<div class="ai-plan-count" id="ai-plan-count"></div>';
        html += '</div>';

        var winW = document.documentElement.clientWidth || window.innerWidth;
        var areaW = winW < 768 ? '98%' : (winW < 1100 ? '720px' : '680px');
        if (this._layerIdx) { try { layer.close(this._layerIdx); } catch (e) {} }
        this._layerIdx = layer.open({
            type: 1,
            title: ['&#9888;&#65039; AI 请求执行以下修改', 'background:#f0ad4e;color:#fff;font-size:15px;'],
            area: [areaW, 'auto'],
            shadeClose: false,
            content: html,
            btn: ['取消', '执行'],
            btn2: function() { self.execPlan(token); return false; },
            success: function() { self.bindPlanEvents(); }
        });
    },

    bindPlanEvents: function() {
        var self = this;
        $(document).off('click', '.ai-plan-ghead').on('click', '.ai-plan-ghead', function(e) {
            if ($(e.target).is('input, textarea, a')) return;
            var $items = $(this).siblings('.ai-plan-items');
            $items.toggleClass('open');
            var $t = $(this).find('.ai-plan-toggle');
            if ($t.length) $t.text($items.hasClass('open') ? '▲ 收起' : '▼ 展开选择具体条目');
        });
        // SQL 查看/编辑开关
        $(document).off('click', '.ai-sql-toggle').on('click', '.ai-sql-toggle', function(e) {
            e.stopPropagation();
            var $wrap = $(this).closest('.ai-plan-ghead').siblings('.ai-sql-wrap');
            $wrap.toggle();
            $(this).text($wrap.is(':visible') ? '收起SQL' : '查看/编辑SQL');
        });
        // 条目过滤
        $(document).off('input', '.ai-item-filter').on('input', '.ai-item-filter', function() {
            var kw = $(this).val().toLowerCase();
            $(this).closest('.ai-plan-items').find('.item-row').each(function() {
                var t = $(this).text().toLowerCase();
                $(this).toggle(t.indexOf(kw) !== -1);
            });
        });
        $(document).off('change', '#ai-plan-checkall').on('change', '#ai-plan-checkall', function() {
            var on = $(this).is(':checked');
            $('#ai-plan-body .ai-g-check, #ai-plan-body .ai-item-check, #ai-plan-body .ai-g-all').prop('checked', on).prop('indeterminate', false);
            self.updateCount();
        });
        $(document).off('change', '.ai-g-check').on('change', '.ai-g-check', function() {
            var $item = $(this).closest('.ai-plan-item');
            $item.find('.ai-item-check, .ai-g-all').prop('checked', $(this).is(':checked')).prop('indeterminate', false);
            self.syncTopCheckbox(); self.updateCount();
        });
        $(document).off('change', '.ai-g-all').on('change', '.ai-g-all', function() {
            var $item = $(this).closest('.ai-plan-item');
            $item.find('.ai-item-check').prop('checked', $(this).is(':checked'));
            self.syncGroupHeader($item); self.syncTopCheckbox(); self.updateCount();
        });
        $(document).off('change', '.ai-item-check').on('change', '.ai-item-check', function() {
            var $item = $(this).closest('.ai-plan-item');
            var total = $item.find('.ai-item-check').length;
            var checked = $item.find('.ai-item-check:checked').length;
            var $all = $item.find('.ai-g-all');
            $all.prop('indeterminate', checked > 0 && checked < total);
            $all.prop('checked', checked === total);
            self.syncGroupHeader($item); self.syncTopCheckbox(); self.updateCount();
        });
        this.updateCount();
    },
    syncGroupHeader: function($item) {
        var total = $item.find('.ai-item-check').length;
        if (total === 0) return;
        var checked = $item.find('.ai-item-check:checked').length;
        var $g = $item.find('.ai-g-check');
        $g.prop('indeterminate', checked > 0 && checked < total);
        $g.prop('checked', checked === total);
    },
    syncTopCheckbox: function() {
        var allChecked = true, anyChecked = false;
        $('#ai-plan-body .ai-plan-item').each(function() {
            var $g = $(this).find('.ai-g-check').first();
            if ($g.is(':checked') || $g.prop('indeterminate')) anyChecked = true;
            if (!$g.is(':checked')) allChecked = false;
        });
        var $top = $('#ai-plan-checkall');
        $top.prop('checked', allChecked && anyChecked);
        $top.prop('indeterminate', anyChecked && !allChecked);
    },
    updateCount: function() {
        var totalItems = 0, selItems = 0;
        $('#ai-plan-body .ai-plan-item').each(function() {
            var items = $(this).find('.ai-item-check');
            if (items.length > 0) {
                totalItems += items.length;
                selItems += items.filter(':checked').length;
            } else {
                totalItems += 1;
                if ($(this).find('.ai-g-check').is(':checked')) selItems += 1;
            }
        });
        $('#ai-plan-count').text('已选 ' + selItems + ' / 共 ' + totalItems + ' 条');
    },

    // 收集勾选 + 编辑后的SQL；含DELETE时需二次确认
    execPlan: function(token) {
        var self = this;
        var selected = [];
        var edited = {};
        var hasSel = false;
        var hasDelete = false;
        $('#ai-plan-body .ai-plan-item').each(function() {
            var $it = $(this);
            var gid = $it.data('gid');
            // 编辑后的SQL（与初始值不同才提交）
            var $ta = $it.find('.ai-sql-edit');
            if ($ta.length) {
                var orig = $ta.attr('data-orig') || $ta.text();
                var val = $ta.val();
                if (val !== orig) edited[gid] = val;
            }
            var items = $it.find('.ai-item-check');
            if (items.length > 0) {
                var ids = [];
                items.each(function() { if ($(this).is(':checked')) ids.push($(this).data('id')); });
                if (ids.length > 0) {
                    selected.push({group_id: gid, item_ids: ids}); hasSel = true;
                    if ($it.hasClass('danger')) hasDelete = true;
                }
            } else {
                if ($it.find('.ai-g-check').is(':checked')) {
                    selected.push({group_id: gid, item_ids: []}); hasSel = true;
                    if ($it.hasClass('danger')) hasDelete = true;
                }
            }
        });
        if (!hasSel) { layer.msg('请至少勾选一项', {icon: 0}); return; }

        var doExec = function() {
            layer.close(self._layerIdx);
            self.appendSys('正在执行计划，请稍候...');
            var ii = layer.load(2, {shade: [0.1, '#fff']});
            $.post(self.opts.confirmUrl, {
                plan_token: token,
                selected: JSON.stringify(selected),
                edited: JSON.stringify(edited),
                session_id: self.sessionId
            }, function(res) {
                layer.close(ii);
                $(self.opts.box + ' .ai-sys').last().remove();
                if (res.code !== 0) {
                    self.appendAi('执行失败：' + (res.msg || '未知错误'));
                    layer.msg(res.msg || '执行失败', {icon: 2});
                    return;
                }
                self._pendingPlan = null;
                $(self.opts.box + ' .ai-plan-reopen').closest('.ai-msg').remove();
                var summary = res.summary || (res.results || []).join('\n');
                if (res.rolled_back) summary = '&#9888;&#65039; ' + summary;
                self.appendAi(summary);
                if (res.ai_summary) self.appendAi(res.ai_summary);
            }, 'json').fail(function(xhr) {
                layer.close(ii);
                $(self.opts.box + ' .ai-sys').last().remove();
                var tip = '执行请求失败：HTTP ' + xhr.status;
                if (xhr.statusText === 'parsererror') tip = '服务器执行出错（HTTP 200但返回异常），请查看AI操作记录确认结果';
                self.appendAi(tip);
                layer.msg(tip, {icon: 2});
            });
        };

        // DELETE/高风险二次确认
        if (hasDelete) {
            layer.confirm('所选计划中包含 <b style="color:#d9534f">DELETE 删除操作</b>，执行后数据将无法恢复（本次执行已启用事务保护：出错会自动整体回滚）。<br>确定要继续吗？', {
                icon: 7,
                title: '高风险操作确认',
                btn: ['再想想', '确认执行'],
                btn2: function() { doExec(); }
            }, function() { /* 取消 */ });
        } else {
            doExec();
        }
    }
};
