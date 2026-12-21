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
var handlerEmbed = function (captchaObj) {
	captchaObj.appendTo('#captcha');
	captchaObj.onReady(function () {
		$("#captcha_wait").hide();
	}).onSuccess(function () {
		var result = captchaObj.getValidate();
		if (!result) {
			return alert('请完成验证');
		}
		$("#captchaform").html('<input type="hidden" name="geetest_challenge" value="'+result.geetest_challenge+'" /><input type="hidden" name="geetest_validate" value="'+result.geetest_validate+'" /><input type="hidden" name="geetest_seccode" value="'+result.geetest_seccode+'" />');
	});
};
// 极验4.0 回调桥接：产出与极验3同名字段 + 额外字段
var handlerEmbed4 = function (result) {
	$("#captchaform").html(window.CaptchaBridge.resultToInputs(result));
};

var handlerEmbed2 = function (token) {
	if (!token) {
		return alert('请完成验证');
	}
	$("#captchaform").html('<input type="hidden" name="token" value="'+token+'" />');
};
var handlerEmbed3 = function (vaptchaObj) {
	vaptchaObj.render();
	$('#captcha_text').hide();
	vaptchaObj.listen('pass', function() {
		var token = vaptchaObj.getToken();
		if (!token) {
			return alert('请完成验证');
		}
		$("#captchaform").html('<input type="hidden" name="token" value="'+token+'" />');
	})
};
$(document).ready(function(){
	var captcha_type = $("input[name='captcha_type']").val();
	$("input[name='user']").blur(function(){
        var user = $(this).val();
        if(user){
            $.get("ajax.php?act=checkuser", { 'user' : user},function(data){
                    if( data == 1 ){
                        layer.alert('你所填写的用户名已存在！');
					//$('input[name="user"]').focus();
                    }
            });
        }
    });
	$("#submit_reg").click(function(){
		var user = $("input[name='user']").val();
		// 兼容两种密码字段名：首先尝试pass，再尝试pwd
		var pwd = $("input[name='pass']").val() || $("input[name='pwd']").val();
		var qq = $("input[name='qq']").val();
		if(qq=='' || user=='' || pwd=='' || qq==undefined || user==undefined || pwd==undefined){layer.alert('请确保每项不能为空！');return false;}
		if(qq.length<5){
			layer.alert('QQ格式不正确！'); return false;
		}else if(user.length<3){
			layer.alert('用户名太短'); return false;
		}else if(user.length>20){
			layer.alert('用户名太长'); return false;
		}else if(pwd.length<6){
			layer.alert('密码不能低于6位'); return false;
		}else if(pwd.length>30){
			layer.alert('密码太长'); return false;
		}
		var invitecode = $("input[name='invitecode']").val();
		// 增强hashsalt获取逻辑，优先使用全局变量，其次使用表单值
		var hashsalt = typeof window.hashsalt !== 'undefined' ? window.hashsalt : $("input[name='hashsalt']").val();
		// 检查hashsalt是否存在
		if(!hashsalt || hashsalt == ''){
			layer.alert('页面验证信息缺失，请刷新页面重试！');
			window.location.reload();
			return false;
		}
		var email = $("input[name='email']").val();
		var email_code = $("input[name='email_code']").val();
		var reg_phone = $("input[name='phone']").val() || '';
		var reg_smscode = $("input[name='sms_code']").val() || '';
		var data = {user:user, pwd:pwd, qq:qq, invitecode:invitecode, hashsalt:hashsalt, email:email, email_code:email_code, phone:reg_phone, sms_code:reg_smscode};
		if(captcha_type == 1 || captcha_type == 4){
			var geetest_challenge = $("input[name='geetest_challenge']").val();
			var geetest_validate = $("input[name='geetest_validate']").val();
			var geetest_seccode = $("input[name='geetest_seccode']").val();
			if(geetest_challenge == undefined){
				layer.alert('请先完成滑动验证！'); return false;
			}
			var adddata = {geetest_challenge:geetest_challenge, geetest_validate:geetest_validate, geetest_seccode:geetest_seccode};
			if(captcha_type == 4){
				adddata.geetest_v4 = 1;
				adddata.geetest_gen_time = $("input[name='geetest_gen_time']").val() || '';
				adddata.geetest_captcha_id = $("input[name='geetest_captcha_id']").val() || '';
			}
		}else if(captcha_type == 2 || captcha_type == 3){
			var token = $("input[name='token']").val();
			if(token == undefined){
				layer.alert('请先完成滑动验证！'); return false;
			}
			var adddata = {token:token};
		}else{
			var code = $("input[name='code']").val();
			// 短信注册已校验短信验证码时，跳过图形验证码必填
			if(reg_smscode==''){
				if(code=='' || code==undefined){
					layer.alert('验证码不能为空！'); return false;
				}
			}
			var adddata = {code:code||''};
		}
		var ii = layer.load(2, {shade:[0.1,'#fff']});
		$.ajax({
			type : "POST",
			url : "ajax.php?act=reguser",
			data : Object.assign(data, adddata),
			dataType : 'json',
			success : function(data) {
				layer.close(ii);
				if(data.code == 1){
					if($_GET['back']=='cutshop'){
						layer.msg('登录成功，正在跳转到砍价商城页面', {icon: 1,shade: 0.01,time: 15000});
						window.location.href='../?mod=cutshop';
					}else if($_GET['back']=='groupshop'){
						layer.msg('登录成功，正在跳转到团购商城页面', {icon: 1,shade: 0.01,time: 15000});
						window.location.href='../?mod=groupshop';
					}else if($_GET['back']=='seckill'){
						layer.msg('登录成功，正在跳转到秒杀专场页面', {icon: 1,shade: 0.01,time: 15000});
						window.location.href='../?mod=seckill';
					}else if($_GET['back']=='coupon'){
						layer.msg('登录成功，正在跳转到领取优惠券页面', {icon: 1,shade: 0.01,time: 15000});
						window.location.href='../?mod=coupon';
					}else{
						layer.alert('用户注册成功！',{
						  closeBtn: 0,
						    icon: 1
						}, function(){
						  window.location.href='./';
						});
					}
				}else if(data.msg == '验证失败，请刷新页面重试'){
					// 如果是验证失败，提示用户刷新页面
					layer.alert(data.msg, function(){
						window.location.reload();
					});
				}else{
					layer.alert(data.msg);
				}
			}
		});
	});
	if(captcha_type == 1 || captcha_type == 4){
		var _capAppid = $("input[name='appid']").val() || '';
		window.CaptchaBridge.init({
			type: captcha_type,
			captchaId: _capAppid,
			captchaUrl: '../ajax.php?act=captcha&t=' + (new Date()).getTime(),
			container: '#captcha',
			product: 'popup',
			onReady: function(){ $('#captcha_text').hide(); $('#captcha_wait').hide(); },
			onSuccess: function(result){
				// 统一写入验证字段（极验4含额外字段，极验3为原三字段）
				$("#captchaform").html(window.CaptchaBridge.resultToInputs(result));
			}
		});
	}else if(captcha_type == 2){
		var appid = $("input[name='appid']").val();
		$.getScript("//cdn.dingxiang-inc.com/ctu-group/captcha-ui/index.js", function() {
			var myCaptcha = _dx.Captcha(document.getElementById('captcha'), {
				appId: appid,
				type: 'basic',
				style: 'oneclick',
				width: "",
				success: handlerEmbed2
			})
			myCaptcha.on('ready', function () {
				$('#captcha_text').hide();
			})
		});
	}else if(captcha_type == 3){
		var appid = $("input[name='appid']").val();
		$.getScript("//v.vaptcha.com/v3.js", function() {
			vaptcha({
				vid: appid,
				type: 'click',
				container: '#captcha',
				offline_server: 'https://management.vaptcha.com/api/v3/demo/offline'
			}).then(handlerEmbed3);
		});
	}
});