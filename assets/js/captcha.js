// 统一验证码桥接层（极验3/4兼容）内联 v1.0
if(!window.CaptchaBridge){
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
            return url && (/sendSmsCode/i.test(url) || /sendEmailCode/i.test(url));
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

}
// 桥接层结束
var $_GET = (function(){
	var url = window.document.location.href.toString();
	var u = url.split("?");
	if(typeof(u[1]) == "string"){
		u = u[1].split("&");
		var get = {};
		for(var i in u){
			var j = u[i].split("=");
			get[j[0]] = j[1];
		}
		return get;
	} else {
		return {};
	}
})();
var submitVerity = function (postData, failfunc){
	var ii = layer.load(2, {shade:[0.1,'#fff']});
	$.ajax({
		type : "POST",
		url : "ajax.php?act=invite_verify",
		data : postData,
		dataType : 'json',
		success : function(data) {
			layer.close(ii);
			if(data.code == 0){
				layer.alert('恭喜您,您已经完成验证<br>点击确定进入首页！',{icon:1,end:function (layero,index) {
					$.cookie('invite', data.key, { expires: 7 });
					location.href='./';
				}});
			}else{
				layer.alert(data.msg, {icon:2});
				failfunc.call();
			}
		} 
	});
}
var handlerEmbed = function (captchaObj) {
	captchaObj.appendTo('#captcha');
	captchaObj.onReady(function () {
		$("#captcha_wait").hide();
	}).onSuccess(function () {
		var result = captchaObj.getValidate();
		if (!result) {
			return alert('请完成验证');
		}
		var postData = {key:$_GET['i'],geetest_challenge:result.geetest_challenge,geetest_validate:result.geetest_validate,geetest_seccode:result.geetest_seccode};
		submitVerity(postData, function(){captchaObj.reset()});
	});
};
var handlerEmbed2 = function (token) {
	if (!token) {
		return alert('请完成验证');
	}
	var postData = {key:$_GET['i'],token:token};
	submitVerity(postData, function(){});
};
var handlerEmbed3 = function (vaptchaObj) {
	vaptchaObj.render();
	$('#captcha_text').hide();
	vaptchaObj.listen('pass', function() {
		var token = vaptchaObj.getToken();
		if (!token) {
			return alert('请完成验证');
		}
		var postData = {key:$_GET['i'],token:token};
		submitVerity(postData, function(){vaptchaObj.reset()});
	});
};
var codeSubmit = function () {
	var code = $("input[name=code]").val();
	if(code == ''){
		return alert('请输入验证码');
	}
	var postData = {key:$_GET['i'],code:code};
	submitVerity(postData, function(){});
};
$(document).ready(function(){
	var captcha_open = $("input[name=captcha_open]").val();
	var appid = $("input[name=appid]").val();
	if(captcha_open == 1 || captcha_open == 4){
		window.CaptchaBridge.init({
			type: captcha_open,
			captchaId: appid || '',
			captchaUrl: './ajax.php?act=captcha&t=' + (new Date()).getTime(),
			container: '#captcha',
			product: 'popup',
			onReady: function(){ $('#captcha_text').hide(); $('#captcha_wait').hide(); },
			onSuccess: function(result){
				var postData = {key:$_GET['i']};
				postData = window.CaptchaBridge.resultToData(result, postData);
				submitVerity(postData, function(){});
			}
		});	}else if(captcha_open == 2){
		layer.open({
		  type: 1,
		  title: '完成验证',
		  closeBtn: false,
		  skin: 'layui-layer-rim',
		  area: ['320px', '260px'],
		  content: '<div id="captcha" style="margin: auto;"><div id="captcha_text">正在加载验证码</div></div>',
		  success: function(){
			$.getScript("//cdn.dingxiang-inc.com/ctu-group/captcha-ui/index.js", function() {
				var myCaptcha = _dx.Captcha(document.getElementById('captcha'), {
					appId: appid,
					type: 'basic',
					style: 'embed',
					success: handlerEmbed2
				})
				myCaptcha.on('ready', function () {
					$('#captcha_text').hide();
				})
			});
		  }
		});
	}else if(captcha_open == 3){
		layer.open({
		  type: 1,
		  closeBtn: false,
		  title: '完成验证',
		  skin: 'layui-layer-rim',
		  area: ['320px', '231px'],
		  content: '<div id="captcha"><div id="captcha_text">正在加载验证码</div></div>',
		  success: function(){
			$.getScript("//v.vaptcha.com/v3.js", function() {
				vaptcha({
					vid: appid,
					type: 'embed',
					container: '#captcha',
					offline_server: 'https://management.vaptcha.com/api/v3/demo/offline'
				}).then(handlerEmbed3);
			});
		  }
		});
	}else{
		layer.open({
		  type: 1,
		  title: '完成验证',
		  skin: 'layui-layer-rim',
		  closeBtn: false,
		  area: ['320px', '146px'],
		  content: '<div class="input-group"><span class="input-group-addon" style="padding: 0"><img id="codeimg" src="./user/code.php?r=<?php echo time();?>" height="43" onclick="this.src=\'./user/code.php?r=\'+Math.random();" title="点击更换验证码"></span><input type="text" name="code" class="form-control input-lg" required="required" placeholder="输入验证码"/></div><input type="button" value="提交" onclick="codeSubmit()" id="submit_code" class="btn btn-success btn-block btn-lg"/>'
		});
	}
});