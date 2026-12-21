// 统一验证码前端桥接层 v1.0

(function (global) {
    var V4_SEP = '||v4||';

    function loadScript(url, cb) {
        if (global.__capScripts && global.__capScripts[url]) return cb();
        $.getScript(url, cb);
        global.__capScripts = global.__capScripts || {};
        global.__capScripts[url] = 1;
    }

    // 极验4：把四元组转成极验3同名字段
    // gen_time / captcha_id 用分隔符编码进 seccode，兼容只提交三个字段的老页面
    function v4ResultToV3(r) {
        var output = r.captcha_output || '';
        if (r.gen_time || r.captcha_id) {
            output = output + V4_SEP + (r.gen_time || '') + V4_SEP + (r.captcha_id || '');
        }
        return {
            geetest_challenge: r.lot_number || '',
            geetest_validate:  r.pass_token || '',
            geetest_seccode:   output,
            geetest_gen_time:  r.gen_time || '',
            geetest_captcha_id: r.captcha_id || '',
            is_v4: true
        };
    }

    var Bridge = {
                // 初始化验证码，自动按 type 分流极验3/4
        init: function (opts) {
            var type = parseInt(opts.type, 10);
            var container = opts.container || '#captcha';
            var onSuccess = opts.onSuccess || function () {};
            var onReady = opts.onReady || function () {};

            if (type === 4) {
                // 极验4.0：前端直接用 captcha_id 初始化，无需服务端出水口
                loadScript('//static.geetest.com/v4/gt4.js', function () {
                    if (typeof global.initGeetest4 !== 'function') {
                        onReady();
                        return;
                    }
                    global.initGeetest4({
                        captchaId: opts.captchaId || '',
                        // 极验4用 popup：点击验证按钮弹出滑块；nativeButton 让按钮宽度撑满父容器(与输入框一致)
                        product: 'popup',
                        nativeButton: { width: '100%', height: '48px' }
                    }, function (captchaObj) {
                        captchaObj.appendTo(container);
                        captchaObj.onReady(function () { onReady(); });
                        captchaObj.onSuccess(function () {
                            var r = captchaObj.getValidate();
                            if (!r) return;
                            onSuccess(v4ResultToV3(r));
                        });
                        global.__geetest4Obj = captchaObj;
                    });
                });
                return;
            }

            // 极验3.0：沿用原出水口 + initGeetest
            loadScript('//static.geetest.com/static/tools/gt.js', function () {
                $.ajax({
                    url: opts.captchaUrl || ('ajax.php?act=captcha&t=' + (new Date()).getTime()),
                    type: 'get',
                    dataType: 'json',
                    success: function (data) {
                        onReady();
                        if (typeof global.initGeetest !== 'function') return;
                        global.initGeetest({
                            gt: data.gt,
                            challenge: data.challenge,
                            new_captcha: data.new_captcha,
                            product: opts.product || 'popup',
                            width: '100%',
                            offline: !data.success
                        }, function (captchaObj) {
                            captchaObj.appendTo(container);
                            captchaObj.onReady(function () { onReady(); });
                            captchaObj.onSuccess(function () {
                                var result = captchaObj.getValidate();
                                if (!result) return;
                                onSuccess(result);
                            });
                            global.__geetest3Obj = captchaObj;
                        });
                    }
                });
            });
        },

                // 把验证结果对象转成可直接提交的隐藏域 HTML（含极验4额外字段）
        resultToInputs: function (result) {
            var html = '<input type="hidden" name="geetest_challenge" value="' + (result.geetest_challenge || '') + '" />' +
                       '<input type="hidden" name="geetest_validate" value="' + (result.geetest_validate || '') + '" />' +
                       '<input type="hidden" name="geetest_seccode" value="' + (result.geetest_seccode || '') + '" />';
            if (result.is_v4) {
                html += '<input type="hidden" name="geetest_v4" value="1" />' +
                        '<input type="hidden" name="geetest_gen_time" value="' + (result.geetest_gen_time || '') + '" />' +
                        '<input type="hidden" name="geetest_captcha_id" value="' + (result.geetest_captcha_id || '') + '" />';
            }
            return html;
        },

                // 把验证结果对象转成可直接提交的参数对象
        resultToData: function (result, base) {
            var d = base || {};
            d.geetest_challenge = result.geetest_challenge || '';
            d.geetest_validate  = result.geetest_validate || '';
            d.geetest_seccode   = result.geetest_seccode || '';
            if (result.is_v4) {
                d.geetest_v4 = 1;
                d.geetest_gen_time = result.geetest_gen_time || '';
                d.geetest_captcha_id = result.geetest_captcha_id || '';
            }
            return d;
        },

                // 把原有的 handlerEmbed(captchaObj)
        wrapEmbed: function (handlerEmbed) {
            return function (result) {
                var fakeObj = {
                    appendTo: function () { return this; },
                    onReady:  function (cb) { return this; },
                    onSuccess: function (cb) { cb(); return this; },
                    reset: function () {
                        if (global.__geetest4Obj) global.__geetest4Obj.reset();
                        if (global.__geetest3Obj) global.__geetest3Obj.reset();
                    },
                    getValidate: function () { return result; }
                };
                handlerEmbed(fakeObj);
            };
        },

        // 供各页面读取当前验证码类型
        getType: function () {
            var v = $("input[name='captcha_type']").val();
            return v === undefined ? 0 : parseInt(v, 10);
        }
    };

    global.CaptchaBridge = Bridge;

        // 全局拦截：发送短信/邮件验证码时，若后端要求先过验证码(code==2)
    (function () {
        if (!global.jQuery || global.__capCodeInterceptorReady) return;
        global.__capCodeInterceptorReady = true;
        var jq = global.jQuery;

        function isCodeSend(url) {
            return url && (/sendSmsCode/i.test(url) || /sendEmailCode/i.test(url) || /findpwdSend/i.test(url));
        }

        // 弹验证框，验证成功后回调 onVerified(result)
        function popupVerify(type, appid, onVerified) {
            var captchaUrl = (global.__capCaptchaUrl || 'ajax.php?act=captcha');
            layer.open({
                type: 1,
                title: '完成验证',
                closeBtn: false,
                skin: 'layui-layer-rim',
                area: ['320px', '260px'],
                content: '<div id="cap_verify_box" style="margin:10px;"><div id="cap_verify_text">正在加载验证码...</div></div>',
                success: function () {
                    Bridge.init({
                        type: type,
                        captchaId: appid || '',
                        captchaUrl: captchaUrl + '&t=' + (new Date()).getTime(),
                        container: '#cap_verify_box',
                        product: 'popup',
                        onReady: function () { $('#cap_verify_text').hide(); },
                        onSuccess: function (result) {
                            layer.closeAll('page');
                            onVerified(result);
                        }
                    });
                }
            });
        }

        jq.ajaxPrefilter(function (options, originalOptions, jqXHR) {
            if (!isCodeSend(options.url)) return;
            if (options.__capVerified) return; // 已带验证字段，避免递归

            var origSuccess = options.success;
            options.success = function (data, textStatus, xhr) {
                // 后端要求先完成验证码
                if (data && parseInt(data.code, 10) === 2 && data.type) {
                    var appid = data.appid || (jq("input[name='appid']").val() || '');
                    var type = parseInt(data.type, 10);
                    popupVerify(type, appid, function (result) {
                        // 用原请求配置重发，带上验证字段
                        var newData = {};
                        try {
                            if (typeof options.data === 'string') {
                                var pairs = options.data.split('&');
                                for (var i = 0; i < pairs.length; i++) {
                                    if (!pairs[i]) continue;
                                    var kv = pairs[i].split('=');
                                    newData[decodeURIComponent(kv[0])] = decodeURIComponent(kv[1] || '');
                                }
                            } else if (options.data) {
                                newData = jq.extend({}, options.data);
                            }
                        } catch (e) {}
                        newData = Bridge.resultToData(result, newData);
                        jq.ajax(jq.extend({}, originalOptions, {
                            data: newData,
                            __capVerified: true,
                            success: origSuccess
                        }));
                    });
                    return;
                }
                if (typeof origSuccess === 'function') origSuccess(data, textStatus, xhr);
            };
        });
    })();
})(window);
