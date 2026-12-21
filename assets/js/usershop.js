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
function changepwd(id,skey) {
	pwdlayer = layer.open({
		type: 1,
		title: '修改密码',
		skin: 'layui-layer-rim',
		content: '<div class="form-group"><div class="input-group"><div class="input-group-addon">密码</div><input type="text" id="pwd" value="" class="form-control" placeholder="请填写新的密码" required/></div></div><input type="submit" id="save" onclick="saveOrderPwd('+id+',\''+skey+'\')" class="btn btn-primary btn-block" value="保存">'
	});
}
function saveOrderPwd(id,skey) {
	var pwd=$("#pwd").val();
	if(pwd==''){layer.alert('请确保每项不能为空！');return false;}
	var ii = layer.load(2, {shade:[0.1,'#fff']});
	$.ajax({
		type : "POST",
		url : "../ajax.php?act=changepwd",
		data : {id:id,pwd:pwd,skey:skey},
		dataType : 'json',
		success : function(data) {
			layer.close(ii);
			if(data.code == 0){
				layer.msg('保存成功！');
				layer.close(pwdlayer);
			}else{
				layer.alert(data.msg);
			}
		}
	});
}
// 优惠券选择（用户中心自助下单，与首页 main.js 同一套逻辑）
var COUPON_LIST = [];   // 当前商品可用优惠券缓存

// 加载当前选中商品的可用优惠券；keepSelected=true 时尽量保留已选的券
function loadCouponList(keepSelected) {
	var prevUcid = keepSelected ? ($("#coupon_id").val() || 0) : 0;
	var tid = $("#tid option:selected").val() || 0;
	var price = parseFloat($("#tid option:selected").attr("price") || 0);
	var num = parseInt($("#num").val() || 1);
	if (num < 1) num = 1;
	COUPON_LIST = [];
	$("#coupon_id").html('<option value="0">不使用优惠券</option>');
	$("#coupon_tip").hide();
	if (!tid || tid == "0") { $("#display_coupon").hide(); return; }
	$.ajax({
		type: "GET",
		url: "../ajax.php?act=coupon_list",
		data: { tid: tid, money: (price * num).toFixed(2), status: 0 },
		dataType: "json",
		success: function (res) {
			if (!res || res.code != 0 || !res.data || res.data.length == 0) {
				$("#display_coupon").hide(); return;
			}
			COUPON_LIST = res.data;
			var html = '<option value="0">不使用优惠券</option>';
			var usableCount = 0;
			for (var i = 0; i < res.data.length; i++) {
				var c = res.data[i];
				var label = c.name + "（" + c.discount_text + "）";
				if (c.min_amount > 0) label += " 满" + c.min_amount + "可用";
				if (c.usable) {
					usableCount++;
					if (c.expire_time && c.expire_time != "0000-00-00 00:00:00") {
						label += " 到期" + String(c.expire_time).substring(0, 10);
					}
				} else {
					label += " · " + (c.unusable_msg || "不可用");
				}
				html += '<option value="' + c.ucid + '" data-discount="' + (c.discount || 0) + '"' +
						(c.usable ? "" : " disabled") + ">" + label + "</option>";
			}
			$("#coupon_id").html(html);
			if (prevUcid && String(prevUcid) != "0") {
				var $opt = $("#coupon_id option[value='" + prevUcid + "']");
				if ($opt.length && !$opt.prop("disabled")) $("#coupon_id").val(prevUcid);
			}
			if (usableCount > 0) $("#display_coupon").show();
			else $("#display_coupon").hide();
			calcCouponDiscount();
		},
		error: function () { $("#display_coupon").hide(); }
	});
}

// 选择优惠券后计算并显示优惠金额（shop.inc.php 的 onchange 调用）
function calcCouponDiscount() {
	var ucid = $("#coupon_id").val() || 0;
	var $tip = $("#coupon_tip");
	if (!ucid || ucid == "0" || COUPON_LIST.length == 0) { $tip.hide(); return; }
	var chosen = null;
	for (var i = 0; i < COUPON_LIST.length; i++) {
		if (String(COUPON_LIST[i].ucid) == String(ucid)) { chosen = COUPON_LIST[i]; break; }
	}
	if (!chosen) { $tip.hide(); return; }
	var discount = parseFloat(chosen.discount || 0);
	if (discount > 0) {
		$tip.html("已优惠 ￥" + discount.toFixed(2) + " 元，实付 ￥" +
			Math.max(0, couponOrderAmount() - discount).toFixed(2) + " 元");
		$tip.show();
	} else { $tip.hide(); }
}

// 当前订单金额（单价 × 份数）
function couponOrderAmount() {
	var price = parseFloat($("#tid option:selected").attr("price") || 0);
	var num = parseInt($("#num").val() || 1);
	if (num < 1) num = 1;
	return price * num;
}

function getPoint() {
	if($('#tid option:selected').val()==undefined || $('#tid option:selected').val()=="0"){
		$('#inputsname').html("");
		$('#need').val('');
		$('#display_price').hide();
		$('#display_num').hide();
		$('#display_left').hide();
		$('#display_coupon').hide();
		$('#alert_frame').hide();
		return false;
	}
	history.replaceState({}, null, './shop.php?cid='+$('#cid').val()+'&tid='+$('#tid option:selected').val());
	var multi = $('#tid option:selected').attr('multi');
	var count = $('#tid option:selected').attr('count');
	var price = $('#tid option:selected').attr('price');
	var shopimg = $('#tid option:selected').attr('shopimg');
	var close = $('#tid option:selected').attr('close');
	$('#display_price').show();
	if(multi==1 && count>1){
		$('#need').val('￥'+price +"元 ➠ "+count+"个");
	}else{
		$('#need').val('￥'+price +"元");
	}
	if(close == 1){
		$('#submit_buy').val('当前商品已停止下单');
		$('#submit_buy').html('当前商品已停止下单');
		layer.alert('当前商品维护中，停止下单！');
	}else if(price == 0){
		$('#submit_buy').val('立即免费领取');
		$('#submit_buy').html('立即免费领取');
	}else{
		$('#submit_buy').val('立即购买');
		$('#submit_buy').html('立即购买');
	}
	if(multi == 1){
		$('#display_num').show();
	}else{
		$('#display_num').hide();
	}
	var desc = $('#tid option:selected').attr('desc');
	if(desc!='' && alert!='null'){
		$('#alert_frame').show();
		$('#alert_frame').html(unescape(desc));
	}else{
		$('#alert_frame').hide();
	}
	var inputnametype = '';
	$('#inputsname').html("");
	var inputname = $('#tid option:selected').attr('inputname');
	if(inputname=='hide'){
		$('#inputsname').append('<input type="hidden" name="inputvalue" id="inputvalue" value="'+$.cookie('mysid')+'"/>');
	}else{
		if(inputname=='')inputname='下单账号';
		if(inputname.indexOf('[')>0 && inputname.indexOf(']')>0){
			inputnametype = inputname.split('[')[1].split(']')[0];
			inputname = inputname.split('[')[0];
		}
		$('#inputsname').append('<div class="form-group"><div class="input-group"><div class="input-group-addon" id="inputname">'+inputname+'</div><input type="text" name="inputvalue" id="inputvalue" value="'+($_GET['qq']?$_GET['qq']:'')+'" class="form-control" required onblur="checkInput()"/></div></div>');
	}
	var inputsname = $('#tid option:selected').attr('inputsname');
	if(inputsname!=''){
		$.each(inputsname.split('|'), function(i, value) {
			var inputsnametype = '';
			if(value.indexOf('[')>0 && value.indexOf(']')>0){
				inputsnametype = value.split('[')[1].split(']')[0];
				value = value.split('[')[0];
			}
			if(value.indexOf('{')>0 && value.indexOf('}')>0){
				var addstr = '';
				var selectname = value.split('{')[0];
				var selectstr = value.split('{')[1].split('}')[0];
				$.each(selectstr.split(','), function(i, v) {
					if(v.indexOf(':')>0){
						i = v.split(':')[0];
						v = v.split(':')[1];
					}else{
						i = v;
					}
					addstr += '<option value="'+i+'">'+v+'</option>';
				});
				$('#inputsname').append('<div class="form-group"><div class="input-group"><div class="input-group-addon" id="inputname'+(i+2)+'">'+selectname+'</div><select name="inputvalue'+(i+2)+'" id="inputvalue'+(i+2)+'" class="form-control">'+addstr+'</select></div></div>');
			}else if(inputsnametype=='multi'){
				$('#inputsname').append('<div class="form-group"><div class="input-group"><div class="input-group-addon" id="inputname'+(i+2)+'" gettype="'+inputsnametype+'">'+value+'</div><input type="number" name="inputvalue'+(i+2)+'" id="inputvalue'+(i+2)+'" value="1" class="form-control" required min="1" max="99999" onchange="getmulti(this)" act="getmulti"/></div></div>');
			}else{
				if(value=='说说ID'||value=='说说ＩＤ'||inputsnametype=='ssid')
					var addstr='<div class="input-group-addon onclick" onclick="get_shuoshuo(\'inputvalue'+(i+2)+'\',$(\'#inputvalue\').val())">自动获取</div>';
				else if(value=='日志ID'||value=='日志ＩＤ'||inputsnametype=='rzid')
					var addstr='<div class="input-group-addon onclick" onclick="get_rizhi(\'inputvalue'+(i+2)+'\',$(\'#inputvalue\').val())">自动获取</div>';
				else if(value=='作品ID'||value=='作品ＩＤ'||inputsnametype=='zpid')
					var addstr='<div class="input-group-addon onclick" onclick="getshareid2(\'inputvalue'+(i+2)+'\',$(\'#inputvalue\').val())">自动获取</div>';
				else if(value=='收货地址'||value=='收货人地址'||inputsnametype=='address')
					var addstr='<div class="input-group-addon onclick" onclick="getCity(\'inputvalue'+(i+2)+'\')">点此选择</div>';
				else
					var addstr='';
				$('#inputsname').append('<div class="form-group"><div class="input-group"><div class="input-group-addon" id="inputname'+(i+2)+'" gettype="'+inputsnametype+'">'+value+'</div><input type="text" name="inputvalue'+(i+2)+'" id="inputvalue'+(i+2)+'" value="" class="form-control" required/>'+addstr+'</div></div>');
			}
		});
	}
	if($("#inputname2").html() == '说说ID'||$("#inputname2").html() == '说说ＩＤ'||$("#inputname2").attr('gettype')=='ssid'){
		$('#inputvalue2').attr("disabled", true);
		$('#inputvalue2').attr("placeholder", "填写QQ账号后点击→");
	}else if($("#inputname").html() == '作品ID'||$("#inputname").html() == '作品ＩＤ'||$("#inputname").html() == '帖子ID'||$("#inputname").html() == '用户ID'||$("#inputname").html() == '用户ＩＤ'||inputnametype=='shareid'){
		$('#inputvalue').attr("placeholder", "在此输入分享链接 可自动获取");
		$('#inputname').attr("gettype", "shareid");
		if($("#inputname2").html() == '作品ID'||$("#inputname2").html() == '作品ＩＤ'||$("#inputname2").attr('gettype')=='zpid'){
			$('#inputvalue2').attr("placeholder", "填写作品链接后点击→");
			$("#inputvalue2").attr('disabled', true);
		}
	}else if($("#inputname").html() == '作品链接'||$("#inputname").html() == '视频链接'||$("#inputname").html() == '分享链接'||inputnametype=='shareurl'){
		$('#inputvalue').attr("placeholder", "在此输入复制后的链接 可自动转换");
		$('#inputname').attr("gettype", "shareurl");
	}else if(inputnametype=='pinduoduo'){
		$('#inputvalue').attr("placeholder", "在此粘贴你的拼多多助力口令");
		$('#inputname').attr("gettype", "pinduoduo");
	}else{
		$('#inputvalue').removeAttr("placeholder");
		$('#inputvalue2').removeAttr("placeholder");
	}
	var stock = $('#tid option:selected').attr('stock');
	if($('#tid option:selected').attr('isfaka')==1){
		$('#inputvalue').attr("placeholder", "用于接收卡密以及查询订单使用");
		$('#display_left').show();
		$.ajax({
			type : "POST",
			url : "../ajax.php?act=getleftcount",
			data : {tid:$('#tid option:selected').val()},
			dataType : 'json',
			success : function(data) {
				$('#leftcount').val(data.count)
			}
		});
		if($.cookie('email'))$('#inputvalue').val($.cookie('email'));
	}else if(stock!=null && stock!='' && stock!='null'){
		$('#display_left').show();
		$('#leftcount').val(stock);
	}else{
		$('#display_left').hide();
	}
	var alert = $('#tid option:selected').attr('alert');
	if(alert!='' && alert!='null'){
		var ii=layer.alert(''+unescape(alert)+'',{
			btn:['我知道了'],
			title:'商品提示'
		},function(){
			layer.close(ii);
		});
	}
	try { loadCouponList(); } catch (e) {}
}
function get_shuoshuo(id,uin,km,page){
	km = km || 0;
	page = page || 1;
	if(uin==''){
		layer.alert('请先填写QQ号！');return false;
	}
	var ii = layer.load(2, {shade:[0.1,'#fff']});
	$.ajax({
		type : "GET",
		url : "../ajax.php?act=getshuoshuo&uin="+uin+"&page="+page+"&hashsalt="+hashsalt,
		dataType : 'json',
		success : function(data) {
			layer.close(ii);
			if(data.code == 0){
				var addstr='';
				$.each(data.data, function(i, item){
					addstr+='<option value="'+item.tid+'">'+item.content+'</option>';
				});
				var nextpage = page+1;
				var lastpage = page>1?page-1:1;
				if($('#show_shuoshuo').length > 0){
					$('#show_shuoshuo').html('<div class="input-group"><div class="input-group-addon onclick" title="上一页" onclick="get_shuoshuo(\''+id+'\',$(\'#inputvalue\').val(),'+km+','+lastpage+')"><i class="fa fa-chevron-left"></i></div><select id="shuoid" class="form-control" onchange="set_shuoshuo(\''+id+'\');">'+addstr+'</select><div class="input-group-addon onclick" title="下一页" onclick="get_shuoshuo(\''+id+'\',$(\'#inputvalue\').val(),'+km+','+nextpage+')"><i class="fa fa-chevron-right"></i></div></div>');
				}else{
					$('#inputsname').append('<div class="form-group" id="show_shuoshuo"><div class="input-group"><div class="input-group-addon onclick" title="上一页" onclick="get_shuoshuo(\''+id+'\',$(\'#inputvalue\').val(),'+km+','+lastpage+')"><i class="fa fa-chevron-left"></i></div><select id="shuoid" class="form-control" onchange="set_shuoshuo(\''+id+'\');">'+addstr+'</select><div class="input-group-addon onclick" title="下一页" onclick="get_shuoshuo(\''+id+'\',$(\'#inputvalue\').val(),'+km+','+nextpage+')"><i class="fa fa-chevron-right"></i></div></div></div>');
				}
				set_shuoshuo(id);
			}else{
				layer.alert(data.msg);
			}
		}
	});
}
function set_shuoshuo(id){
	var shuoid = $('#shuoid').val();
	$('#'+id).val(shuoid);
}
function get_rizhi(id,uin,km,page){
	km = km || 0;
	page = page || 1;
	if(uin==''){
		layer.alert('请先填写QQ号！');return false;
	}
	var ii = layer.load(2, {shade:[0.1,'#fff']});
	$.ajax({
		type : "GET",
		url : "../ajax.php?act=getrizhi&uin="+uin+"&page="+page+"&hashsalt="+hashsalt,
		dataType : 'json',
		success : function(data) {
			layer.close(ii);
			if(data.code == 0){
				var addstr='';
				$.each(data.data, function(i, item){
					addstr+='<option value="'+item.blogId+'">'+item.title+'</option>';
				});
				var nextpage = page+1;
				var lastpage = page>1?page-1:1;
				if($('#show_rizhi').length > 0){
					$('#show_rizhi').html('<div class="input-group"><div class="input-group-addon onclick" onclick="get_rizhi(\''+id+'\',$(\'#inputvalue\').val(),'+km+','+lastpage+')"><i class="fa fa-chevron-left"></i></div><select id="blogid" class="form-control" onchange="set_rizhi(\''+id+'\');">'+addstr+'</select><div class="input-group-addon onclick" onclick="get_rizhi(\''+id+'\',$(\'#inputvalue\').val(),'+km+','+nextpage+')"><i class="fa fa-chevron-right"></i></div></div>');
				}else{
					$('#inputsname').append('<div class="form-group" id="show_rizhi"><div class="input-group"><div class="input-group-addon onclick" onclick="get_rizhi(\''+id+'\',$(\'#inputvalue\').val(),'+km+','+lastpage+')"><i class="fa fa-chevron-left"></i></div><select id="blogid" class="form-control" onchange="set_rizhi(\''+id+'\');">'+addstr+'</select><div class="input-group-addon onclick" onclick="get_rizhi(\''+id+'\',$(\'#inputvalue\').val(),'+km+','+nextpage+')"><i class="fa fa-chevron-right"></i></div></div></div>');
				}
				set_rizhi(id);
			}else{
				layer.alert(data.msg);
			}
		}
	});
}
function set_rizhi(id){
	var blogid = $('#blogid').val();
	$('#'+id).val(blogid);
}
function fillOrder(id,skey){
	if(!confirm('是否确定补交订单？'))return;
	$.ajax({
		type : "POST",
		url : "../ajax.php?act=fill",
		data : {orderid:id,skey:skey},
		dataType : 'json',
		success : function(data) {
			layer.alert(data.msg);
			$("#submit_query").click();
		}
	});
}
function getsongid(){
	var songurl=$("#inputvalue").val();
	if(songurl==''){layer.alert('请确保每项不能为空！');return false;}
	if(songurl.indexOf('.qq.com')<0){layer.alert('请输入正确的歌曲的分享链接！');return false;}
	try{
		var songid = songurl.split('s=')[1].split('&')[0];
		layer.msg('ID获取成功！下单即可');
	}catch(e){
		layer.alert('请输入正确的歌曲的分享链接！');return false;
	}
	$('#inputvalue').val(songid);
}
function getsharelink(){
	var songurl=$("#inputvalue").val();
	if(songurl==''){layer.alert('请确保每项不能为空！');return false;}
	if(songurl.indexOf('http')<0){layer.alert('请输入正确的内容！');return false;}
	try{
		if(songurl.indexOf('http://')>=0){
			var songid = 'http://' + songurl.split('http://')[1].split(' ')[0].split('，')[0];
		}else if(songurl.indexOf('https://')>=0){
			var songid = 'https://' + songurl.split('https://')[1].split(' ')[0].split('，')[0];
		}
		if(songid != $("#inputvalue").val())layer.msg('链接转换成功！下单即可');
	}catch(e){
		layer.alert('请输入正确的内容！');return false;
	}
	$('#inputvalue').val(songid);
}
function getshareid(){
	var songurl=$("#inputvalue").val();
	if(songurl==''){layer.alert('请确保每项不能为空！');return false;}
	if(songurl.indexOf('http')<0){layer.alert('请输入正确的内容！');return false;}
	try{
		if(songurl.indexOf('http://')>=0){
			var songurl = 'http://' + songurl.split('http://')[1].split(' ')[0].split('，')[0];
		}else if(songurl.indexOf('https://')>=0){
			var songurl = 'https://' + songurl.split('https://')[1].split(' ')[0].split('，')[0];
		}else{
			throw false;
		}
		var ii = layer.load(2, {shade:[0.1,'#fff']});
		$.ajax({
			type : "POST",
			url : "../ajax.php?act=getshareid",
			data : {url:songurl, hashsalt:hashsalt},
			dataType : 'json',
			success : function(data) {
				layer.close(ii);
				if(data.code == 0){
					$('#inputvalue').val(data.songid);
					if(typeof data.songid2 != "undefined" && $('#inputvalue2').length>0)$('#inputvalue2').val(data.songid2);
					layer.msg('ID获取成功！下单即可');
				}else{
					layer.alert(data.msg);return false;
				}
			}
		});
	}catch(e){
		layer.alert('请输入正确的内容！');return false;
	}
}
function getshareid2(id, songurl){
	if(songurl==''){layer.alert('请确保每项不能为空！');return false;}
	if(songurl.indexOf('http')<0){return false;}
	getshareid();
}
function getpddinput() {
	var result = "";
	var pddinput = $("#inputvalue").val();
	if (pddinput == '') {
		return false;
	}
	if (pddinput.indexOf("PinDuoDuo") != -1 && pddinput.indexOf("http") === -1) {
		pddinput = pddinput.replace("PinDuoDuo", "");
	}
	var pattresult = (/[a-zA-Z0-9=_\&\?\-\/]?[a-zA-Z0-9]{16}[a-zA-Z0-9=_\&\?\-\/]?/).exec(pddinput);
	var patt_str = (/τ[a-zA-Z0-9]{13}τ/).exec(pddinput);
	var pattresult1 = (/(^[a-zA-Z0-9][a-zA-Z0-9]+)点+/).exec(pddinput);
	var pattresult2 = (/(^[0-9]{15})/).exec(pddinput);
	var pattresult3 = (/([0-9]{15}$)/).exec(pddinput);
	var pattresult4 = (/[0-9]{6,20}/).exec(pddinput);
	var pattresult5 = (/(http|https):\/\/[\w\.\=\_\/\-\$\&\!\?\(\)#%+:;]+/).exec(pddinput);
	var pattresult6 = (/([0-9]{8})/).exec(pddinput);
	var pattresult7 = (/[a-zA-Z0-9=_\&\?\-\/]?[a-zA-Z0-9]{15}[a-zA-Z0-9=_\&\?\-\/]?/).exec(pddinput);
	var pattresult12 = (/^[a-zA-Z0-9]{16}/).exec(pddinput);

	var pattresult10 = (/[\ud83a-\ud83f][\u0000-\uFFFF]/).exec(pddinput);
	var no_emoji_input = pddinput.replace(/[\ud83a-\ud83f][\u0000-\uFFFF]/g, "");
	no_emoji_input = no_emoji_input.replace(/[\ufe00-\ufe0f]/g, "");
	no_emoji_input = no_emoji_input.replace(/[\u0000-\uffff][\u20aa-\u20ff]/g, "");

	var pattresult13 = (/[a-zA-Z0-9]{13}/).exec(no_emoji_input);
	var pattresult14 = (/[a-zA-Z0-9]{14}/).exec(no_emoji_input);
	var status = false;
	if (exec_succ(patt_str)) {
		result = patt_str[0];
	} else if (exec_succ(pattresult1) && pattresult1.length > 1) {
		result = pattresult1[1];
	} else if (exec_succ(pattresult2) && pattresult2.length > 1) {
		result = pattresult2[1];
	} else if (exec_succ(pattresult3) && pattresult3.length > 1) {
		result = pattresult3[1];
	} else if (exec_succ(pattresult) && pattresult[0].length == 16) {
		var a = pattresult[0].length;
		result = pattresult[0];
	} else if (exec_succ(pattresult5) && pattresult5.length > 1) {
		var a = pattresult5[0].length;
		result = pattresult5[0];
	} else if (pddinput.indexOf("⇥") != -1 && pddinput.indexOf("⇤") != -1) {
		result = pddinput.substring(pddinput.indexOf("⇥"), pddinput.indexOf("⇤") + 1);
		layer.msg('ID获取成功！提交下单即可');
	} else if (exec_succ(pattresult4) && (pattresult4[0].length == 9 || pattresult4[0].length == 13 || pattresult4[0].length == 15)) {
		result = pattresult4[0];
		status = true;
	} else if (pddinput.indexOf("口令") != -1 && exec_succ(pattresult6) && pattresult6.length > 1) {
		result = pattresult6[1];
	} else if (!exec_succ(pattresult10) && exec_succ(pattresult7) && pattresult7[0].length == 15) {
		var a = pattresult7[0].length;
		result = pattresult7[0];
	} else if (exec_succ(pattresult12)) {
		result = pattresult12[0];
	} else if (exec_succ(pattresult13) && !exec_succ(pattresult14)) {
		var password = "\ud83d\ude42" + pattresult13[0].slice(0, 6) + "\ud83d\ude42" + pattresult13[0].slice(6) + "\ud83d\ude42";
		result = password;
		$('#inputvalue').prop('readonly', true);
	} else {
		result = pddinput;
	}
	$('#inputvalue').val(result);
	return status;
}
function exec_succ(pattresult) {
	if (typeof(pattresult) == 'object' && pattresult != null && pattresult.length > 0) {
		return true;
	} else {
		return false;
	}
}
function getmulti(obj){
	var num = parseInt($(obj).val());
	if(num<1){ num=1; $(obj).val('1'); }

	var mult = 1;
	$("input[act='getmulti']").each(function () {
		mult = mult * parseInt($(this).val());
	});

	var i = parseInt($("#num").val());
	if(isNaN(i))return false;
	var price = parseFloat($('#tid option:selected').attr('price'));
	var count = parseInt($('#tid option:selected').attr('count'));
	var prices = $('#tid option:selected').attr('prices');
	if(i<1) $("#num").val(1);
	if(prices!='' || prices!='null'){
		var discount = 0;
		$.each(prices.split(','), function(index, item){
			if(i>=parseInt(item.split('|')[0]))discount = parseFloat(item.split('|')[1]);
		});
		price = price - discount;
	}
	price = price * i * mult;
	count = count * i;
	if(count>1)$('#need').val('￥'+price.toFixed(2) +"元 ➠ "+count+"个");
	else $('#need').val('￥'+price.toFixed(2) +"元");
}
function queryOrder(type,content,page){
	$('#submit_query').val('Loading');
	$('#result2').hide();
	$('#list').html('');
	$.ajax({
		type : "POST",
		url : "../ajax.php?act=query",
		data : {type:type, qq:content, page:page},
		dataType : 'json',
		success : function(data) {
			if(data.code == 0){
				var status;
				$.each(data.data, function(i, item){
					if(item.status==1)
						status='<span class="label label-success">已完成</span>';
					else if(item.status==2)
						status='<span class="label label-warning">处理中</span>';
					else if(item.status==3)
						status='<span class="label label-danger">异常</span>&nbsp;<button type="submit" class="btn btn-info btn-xs" onclick="fillOrder('+item.id+',\''+item.skey+'\')">补交</button>';
					else if(item.status==4)
						status='<font color=red>已退款</font>';
					else
						status='<span class="label label-primary">待处理</span>';
					$('#list').append('<tr orderid='+item.id+'><td>'+item.input+'</td><td>'+item.name+'</td><td>'+item.value+'</td><td class="hidden-xs">'+item.addtime+'</td><td>'+status+'</td><td><a onclick="showOrder('+item.id+',\''+item.skey+'\')" title="查看订单详细" class="btn btn-info btn-xs">详细</a></td></tr>');
					if(item.result!=null){
						if(item.status==3){
							$('#list').append('<tr><td colspan=6><font color="red">异常原因：'+item.result+'</font></td></tr>');
						}
					}
				});
				var addstr = '';
				if(data.islast==true) addstr += '<button class="btn btn-primary btn-xs pull-left" onclick="queryOrder(\''+data.type+'\',\''+data.content+'\','+(data.page-1)+')">上一页</button>';
				if(data.isnext==true) addstr += '<button class="btn btn-primary btn-xs pull-right" onclick="queryOrder(\''+data.type+'\',\''+data.content+'\','+(data.page+1)+')">下一页</button>';
				$('#list').append('<tr><td colspan=6>'+addstr+'</td></tr>');
				if($(window).width() > 768){
					if($('#list2').length>0){
						$('#list2').html($('#list').html());
					}else{
						layer.open({
							type: 1,
							shadeClose: true,
							shade: false,
							zIndex: 90,
							area: [";max-width:90%;min-width:800px",";max-height:100%"],
							title: '查询订单',
							skin: 'layui-layer-molv',
							content: '<div class="table-responsive"><table class="table table-vcenter table-condensed table-striped"><thead><tr><th>下单账号</th><th>商品名称</th><th>数量</th><th class="hidden-xs">购买时间</th><th>状态</th><th>操作</th></tr></thead><tbody id="list2">'+$('#list').html()+'</tbody></table></div>'
						});
					}
				}else{
					$("#result2").slideDown();
				}
				if($_GET['buyok']){
					showOrder(data.data[0].id,data.data[0].skey)
				}
			}else{
				layer.alert(data.msg);
			}
			$('#submit_query').val('立即查询');
		}
	});
}
function showOrder(id,skey){
	var ii = layer.load(2, {shade:[0.1,'#fff']});
	var status = ['<span class="label label-primary">待处理</span>','<span class="label label-success">已完成</span>','<span class="label label-warning">处理中</span>','<span class="label label-danger">异常</span>','<font color=red>已退款</font>'];
	$.ajax({
		type : "POST",
		url : "../ajax.php?act=order",
		data : {id:id,skey:skey},
		dataType : 'json',
		success : function(data) {
			layer.close(ii);
			if(data.code == 0){
				var item = '<table class="table table-condensed table-hover" id="orderItem">';
				item += '<tr><td colspan="6" style="text-align:center" class="orderTitle"><b>订单基本信息</b></td></tr><tr><td class="info orderTitle">订单编号</td><td colspan="5" class="orderContent">'+id+'</td></tr><tr><td class="info orderTitle">商品名称</td><td colspan="5" class="orderContent">'+data.name+'</td></tr><tr><td class="info orderTitle">订单金额</td><td colspan="5" class="orderContent">'+data.money+'元</td></tr><tr><td class="info orderTitle">购买时间</td><td colspan="5">'+data.date+'</td></tr><tr><td class="info orderTitle">下单信息</td><td colspan="5" class="orderContent">'+data.inputs+'</td></tr><tr><td class="info orderTitle">订单状态</td><td colspan="5" class="orderContent">'+status[data.status]+'</td></tr>';
				// 申请退款与投诉订单并排放在「订单操作」行内（原来 <tr> 未闭合，按钮被挤到表格外）
				var refundBtn = '';
				if (data.selfrefund == 1 && data.islogin == 1 && (data.status == 0 || data.status == 3)) {
					refundBtn = '&nbsp;<a onclick="return apply_refund('+id+',\''+skey+'\','+(data.money||0)+')\" class="btn btn-xs btn-danger">申请退款</a>';
				}
				item += '<tr><td class="info orderTitle">订单操作</td><td class="orderContent"><a href="./workorder.php?my=add&orderid='+id+'&skey='+skey+'" target="_blank" onclick="return checklogin('+data.islogin+')" class="btn btn-xs btn-default">投诉订单</a>' + refundBtn + '</td></tr>';
				// 优惠券：用了券显示券名与抵扣额；没用则提示未使用
				if (data.coupon_name) {
					var cm = parseFloat(data.coupon_money || 0);
					var co = parseFloat(data.coupon_origin || 0);
					item += '<tr><td class="info orderTitle">优惠券</td><td colspan="5" class="orderContent"><b>' + data.coupon_name + '</b>　已抵扣 <font color="red">￥' + cm.toFixed(2) + '</font>' + (co > 0 ? '<span style="color:#999;font-size:12px;">（原价 ￥' + co.toFixed(2) + '）</span>' : '') + '</td></tr>';
				} else {
					item += '<tr><td class="info orderTitle">优惠券</td><td colspan="5" class="orderContent"><span style="color:#999;">未使用优惠券</span></td></tr>';
				}
				// 发券赠送：本单满足某条自动发放规则才显示，没满足就不显示这一行
				if (data.auto_sent && data.auto_sent.length) {
					var sentHtml = '';
					for (var si = 0; si < data.auto_sent.length; si++) {
						var it = data.auto_sent[si];
						sentHtml += '<div style="margin-bottom:4px;"> 已满足「<b>' + (it.rule_text || '') + '</b>」，自动发放优惠券' + (it.name ? '：<b>' + it.name + '</b>' : '') + '<span style="color:#999;font-size:12px;">（已放入「我的优惠券」）</span></div>';
					}
					item += '<tr><td class="info orderTitle">发券赠送</td><td colspan="5" class="orderContent">' + sentHtml + '</td></tr>';
				}


				if(data.list && typeof data.list === "object"){
					if(typeof data.list.order_state !== "undefined" && data.list.order_state && typeof data.list.now_num !== "undefined"){
						item += '<tr><td colspan="6" style="text-align:center" class="orderTitle"><b>订单实时状态</b></td><tr><td class="warning">下单数量</td><td>'+data.list.num+'</td><td class="warning">下单时间</td><td colspan="3">'+data.list.add_time+'</td></tr><tr><td class="warning">初始数量</td><td>'+data.list.start_num+'</td><td class="warning">当前数量</td><td>'+data.list.now_num+'</td><td class="warning">订单状态</td><td><font color=blue>'+data.list.order_state+'</font></td></tr>';
						if(typeof data.list.result !== "undefined" && data.list.result){
							item += '<tr><td class="warning orderTitle">异常信息</td><td class="orderContent">'+data.list.result+'</td></tr>';
						}
					}else{
						item += '<tr><td colspan="6" style="text-align:center" class="orderTitle"><b>订单实时状态</b></td>';
						$.each(data.list, function(i, v){
							item += '<tr><td class="warning orderTitle">'+i+'</td><td class="orderContent">'+v+'</td></tr>';
						});
					}
				}
				if(data.kminfo){
					item += '<tr><td colspan="6" style="text-align:center" class="orderTitle"><b>以下是你的卡密信息</b></td><tr><td colspan="6" class="orderContent">'+data.kminfo+'</td></tr>';
				}else if(data.result){
					item += '<tr><td colspan="6" style="text-align:center" class="orderTitle"><b>处理结果</b></td><tr><td colspan="6" class="orderContent">'+data.result+'</td></tr>';
				}

				if(data.desc){
					item += '<tr><td colspan="6" style="text-align:center" class="orderTitle"><b>商品简介</b>'+(data.ts?'<a href="./workorder2.php?my=add&orderid='+id+'&skey='+skey+'&ts=1" target="_blank" onclick="return checklogin('+data.islogin+')" class="btn btn-xs btn-danger">网盘链接失效投诉</a>':'')+'</td><tr><td colspan="6" class="orderContent">'+data.desc+'</td></tr>';
				}
				item += '</table>';
				var area = [$(window).width() > 480 ? '480px' : '100%', ';max-height:100%'];
				layer.open({
					type: 1,
					area: area,
					title: '订单详细信息',
					skin: 'layui-layer-rim',
					zIndex: 2001,
					content: item,
					closeBtn: '<a href="javascript:;" class="layui-layer-close layui-layer-close1" style="font-size: 20px; color: #666;">X</a>',
					shadeClose: true
				});
			}else{
				layer.alert(data.msg);
			}
		}
	});
}
function apply_refund(id, skey, orderMoney) {
    var om = parseFloat(orderMoney) || 0;
    var html = '<div style="padding:14px 16px 10px;font-size:14px;line-height:1.6;">' +
        '<div style="margin-bottom:10px;color:#555;">订单金额：<b style="color:#d9534f;font-size:16px;">¥' + (om > 0 ? om.toFixed(2) : '见订单详情') + '</b></div>' +
        '<div style="margin-bottom:5px;font-weight:600;">申请退款金额（元）<span style="color:#d9534f;">*</span></div>' +
        '<input id="apply_refund_money" type="number" step="0.01" min="0.01" class="form-control" value="' + (om > 0 ? om.toFixed(2) : '') + '" placeholder="不填则按订单全额申请">' +
        '<div style="margin:10px 0 5px;font-weight:600;">申请理由</div>' +
        '<textarea id="apply_refund_reason" class="form-control" rows="3" maxlength="200" placeholder="请填写退款原因（选填）"></textarea>' +
        '<div style="margin-top:9px;color:#999;font-size:12px;">提交后进入管理员审核；管理员可自定义实际退款金额，通过后才会退回余额。</div>' +
        '</div>';
    layer.open({
        type: 1,
        title: '申请退款 · 需管理员审核',
        area: window.innerWidth < 768 ? ['92%', 'auto'] : ['420px', 'auto'],
        content: html,
        btn: ['提交申请', '取消'],
        yes: function(index) {
            var money = parseFloat($('#apply_refund_money').val());
            var reason = String($('#apply_refund_reason').val() || '').replace(/^\s+|\s+$/g, '');
            if (isNaN(money) || money <= 0) { layer.msg('请填写申请退款金额', {icon:2}); return; }
            if (om > 0 && money > om + 0.001) { layer.msg('申请金额不能超过订单金额 ¥' + om.toFixed(2), {icon:2}); return; }
            layer.close(index);
            var ii = layer.load(2, {shade: [0.1, '#fff']});
            var base = '../ajax.php';
            // 提交前先自检后端版本：旧版 ajax.php 会把「申请退款」直接退到余额，必须拦住
            $.ajax({
                type: 'GET',
                url: base + '?act=refund_version&_=' + Date.now(),
                dataType: 'json',
                success: function(ver) {
                    if (!ver || ver.audit_version != 2) {
                        layer.close(ii);
                        layer.alert('后端文件未更新：网站根目录下的 ajax.php 还是旧版。<br>旧版会把「申请退款」直接退到余额，本次已中止，未产生退款。<br>请覆盖压缩包里的 ajax.php 后重试。', {icon: 2, title: '请更新 ajax.php'});
                        return;
                    }
                    $.ajax({
                        type: "POST",
                        url: base + "?act=apply_refund",
                        data: {id: id, skey: skey, reason: reason, money: money},
                        dataType: 'json',
                        success: function(data) {
                            layer.close(ii);
                            if (data.code == 0 && data.status_text === '待审核') {
                                layer.alert(data.msg || ('退款申请已提交（¥' + money.toFixed(2) + '），等待管理员审核'), {icon: 1}, function() { window.location.reload(); });
                            } else if (data.code == 0) {
                                layer.alert('后端返回的不是审核结果（' + (data.msg || '未知') + '）。<br>请确认网站根目录 ajax.php 已覆盖为最新版，并检查该订单余额是否被旧版直接退回。', {icon: 2, title: '异常'});
                            } else {
                                layer.alert(data.msg, {icon: 2});
                            }
                        },
                        error: function() { layer.close(ii); layer.msg('服务器错误，请稍后重试'); }
                    });
                },
                error: function() {
                    layer.close(ii);
                    layer.alert('无法确认后端版本（自检请求失败）。<br>为避免旧版程序直接退款，本次已中止，未产生退款。<br>请确认网站根目录 ajax.php 已覆盖为最新版。', {icon: 2, title: '请更新 ajax.php'});
                }
            });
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
		var ii = layer.load(2, {shade:[0.1,'#fff']});
		$.ajax({
			type : "POST",
			url : "../ajax.php?act=pay",
			data : {tid:$("#tid").val(),inputvalue:$("#inputvalue").val(),inputvalue2:$("#inputvalue2").val(),inputvalue3:$("#inputvalue3").val(),inputvalue4:$("#inputvalue4").val(),inputvalue5:$("#inputvalue5").val(),num:$("#num").val(),hashsalt:hashsalt,geetest_challenge:result.geetest_challenge,geetest_validate:result.geetest_validate,geetest_seccode:result.geetest_seccode,coupon_id:($("#coupon_id").val()||0)},
			dataType : 'json',
			success : function(data) {
				layer.close(ii);
				if(data.code >= 0){
					$('#alert_frame').hide();
					alert('领取成功！');
					window.location.href='?buyok=1';
				}else{
					layer.alert(data.msg);
					captchaObj.reset();
				}
			}
		});
	});
};
var handlerEmbed2 = function (token) {
	if (!token) {
		return alert('请完成验证');
	}
	var ii = layer.load(2, {shade:[0.1,'#fff']});
	$.ajax({
		type : "POST",
		url : "../ajax.php?act=pay",
		data : {tid:$("#tid").val(),inputvalue:$("#inputvalue").val(),inputvalue2:$("#inputvalue2").val(),inputvalue3:$("#inputvalue3").val(),inputvalue4:$("#inputvalue4").val(),inputvalue5:$("#inputvalue5").val(),num:$("#num").val(),hashsalt:hashsalt,token:token,coupon_id:($("#coupon_id").val()||0)},
		dataType : 'json',
		success : function(data) {
			layer.close(ii);
			if(data.code >= 0){
				$('#alert_frame').hide();
				alert('领取成功！');
				window.location.href='?buyok=1';
			}else{
				layer.alert(data.msg);
			}
		}
	});
};
var handlerEmbed3 = function (vaptchaObj) {
	vaptchaObj.render();
	$('#captcha_text').hide();
	vaptchaObj.listen('pass', function() {
		var token = vaptchaObj.getToken();
		if (!token) {
			return alert('请完成验证');
		}
		var ii = layer.load(2, {shade:[0.1,'#fff']});
		$.ajax({
			type : "POST",
			url : "../ajax.php?act=pay",
			data : {tid:$("#tid").val(),inputvalue:$("#inputvalue").val(),inputvalue2:$("#inputvalue2").val(),inputvalue3:$("#inputvalue3").val(),inputvalue4:$("#inputvalue4").val(),inputvalue5:$("#inputvalue5").val(),num:$("#num").val(),hashsalt:hashsalt,token:token,coupon_id:($("#coupon_id").val()||0)},
			dataType : 'json',
			success : function(data) {
				layer.close(ii);
				if(data.code >= 0){
					$('#alert_frame').hide();
					alert('领取成功！');
					window.location.href='?buyok=1';
				}else{
					layer.alert(data.msg);
					vaptchaObj.reset();
				}
			}
		});
	});
};
function toTool(cid,tid){
	history.replaceState({}, null, './shop.php?cid='+cid+'&tid='+tid);
	$("#recommend").modal('hide');
	$_GET['tid']=tid;
	$_GET["cid"]=cid;
	$("#cid").val(cid);
	$("#cid").change();
	$("#goodType").hide('normal');
	$("#goodTypeContent").show('normal');
}
function dopay(type,orderid){
	if(type == 'rmb'){
		var ii = layer.msg('正在提交订单请稍候...', {icon: 16,shade: 0.5,time: 15000});
		$.ajax({
			type : "POST",
			url : "../ajax.php?act=payrmb",
			data : {orderid: orderid},
			dataType : 'json',
			success : function(data) {
				layer.close(ii);
				if(data.code == 1){
					// 支付成功后，更新购物车计数
					$.ajax({
						type : "GET",
						url : "../ajax.php?act=getcount",
						dataType : 'json',
						async: true,
						success : function(countData) {
							if(countData.cart_count != null){
								$('#cart_count').html(countData.cart_count);
								if(countData.cart_count == 0){
									$('#alert_cart').slideUp();
								}
							}
						}
					});
					alert(data.msg);
					window.location.href='?buyok=1';
				}else if(data.code == -2){
					// 支付成功后，更新购物车计数
					$.ajax({
						type : "GET",
						url : "../ajax.php?act=getcount",
						dataType : 'json',
						async: true,
						success : function(countData) {
							if(countData.cart_count != null){
								$('#cart_count').html(countData.cart_count);
								if(countData.cart_count == 0){
									$('#alert_cart').slideUp();
								}
							}
						}
					});
					alert(data.msg);
					window.location.href='?buyok=1';
				}else if(data.code == -3){
					var confirmobj = layer.confirm('你的余额不足，请充值！', {
						btn: ['立即充值','取消']
					}, function(){
						window.location.href='./recharge.php';
					}, function(){
						layer.close(confirmobj);
					});
				}else{
					layer.alert(data.msg);
				}
			}
		});
	}else{
		window.location.href='../other/submit.php?type='+type+'&orderid='+orderid;
	}
}
function cancel(orderid){
	layer.closeAll();
	$.ajax({
		type : "POST",
		url : "../ajax.php?act=cancel",
		data : {orderid: orderid, hashsalt: hashsalt},
		dataType : 'json',
		async : true,
		success : function(data) {
			if(data.code == 0){
			}else{
				layer.msg(data.msg);
				window.location.reload();
			}
		},
		error:function(data){
			window.location.reload();
		}
	});
}
function checkInput() {
	if($('#inputname').attr("gettype")=='shareid'){
		if($("#inputvalue").val()!='' && $("#inputvalue").val().indexOf('http')>=0){
			getshareid();
		}
	}
	else if($('#inputname').attr("gettype")=='shareurl'){
		if($("#inputvalue").val()!='' && $("#inputvalue").val().indexOf('http')>=0){
			getsharelink();
		}
	}
	else if($('#inputname').attr("gettype")=='pinduoduo'){
		if($("#inputvalue").val()!=''){
			getpddinput();
		}
	}
}
function getCity(inputid,fid,i){
	i = i || 0;
	fid = fid || 0;
	if(i == 0){
		var options='<select class="form-control" id="biaozhi_'+(i+1)+'" onchange="getCity(\''+inputid+'\',this.value,'+(i+1)+')">';
		options+='<option>请选择地址</option>';
		$.each("\u5317\u4eac|1|72|1,\u4e0a\u6d77|2|78|1,\u5929\u6d25|3|51035|1,\u91cd\u5e86|4|113|1,\u6cb3\u5317|5|142,\u5c71\u897f|6|303,\u6cb3\u5357|7|412,\u8fbd\u5b81|8|560,\u5409\u6797|9|639,\u9ed1\u9f99\u6c5f|10|698,\u5185\u8499\u53e4|11|799,\u6c5f\u82cf|12|904,\u5c71\u4e1c|13|1000,\u5b89\u5fbd|14|1116,\u6d59\u6c5f|15|1158,\u798f\u5efa|16|1303,\u6e56\u5317|17|1381,\u6e56\u5357|18|1482,\u5e7f\u4e1c|19|1601,\u5e7f\u897f|20|1715,\u6c5f\u897f|21|1827,\u56db\u5ddd|22|1930,\u6d77\u5357|23|2121,\u8d35\u5dde|24|2144,\u4e91\u5357|25|2235,\u897f\u85cf|26|2951,\u9655\u897f|27|2376,\u7518\u8083|28|2487,\u9752\u6d77|29|2580,\u5b81\u590f|30|2628,\u65b0\u7586|31|2652,\u6e2f\u6fb3|52993|52994,\u53f0\u6e7e|32|2768,\u9493\u9c7c\u5c9b|84|84".split(","), function(a, c) {
			c = c.split("|"),
				options+='<option value="'+c[1]+'">'+c[0]+'</option>'
		});
		options+='</select>';
		layer.alert('<div id="layer_button">'+options+'</div>',function(index){
			var con='';
			$("#layer_button select").each(function(){
				con+=$(this.options[this.selectedIndex]).text();
			});
			if($("#more_dizhi").length>0)con+=$("#more_dizhi").val();
			if(con.length<7)return layer.alert('请选择完整的收货地址！');
			$("#"+inputid).val(con).show();
			$("#button_"+inputid).hide();
			layer.close(index);
		});
	}else{
		$.ajax({
			type:"get",
			url:"https://fts.jd.com/area/get?fid="+fid,
			dataType:"jsonp",
			success:function(data){
				if(data.length<1){
					if($("#layer_button").html().indexOf("getCity('"+inputid+"',this.value,"+(i+1)+")")!=-1){
						$("#biaozhi_"+(i+1)).remove();
					}
					if($("#more_dizhi").length>0){}else $("#layer_button").append('<input class="form-control" id="more_dizhi" placeholder="详细地址(村、门牌号)">');
					return false;
				}
				var options='<select class="form-control" id="biaozhi_'+(i+1)+'" onchange="getCity(\''+inputid+'\',this.value,'+(i+1)+')">';
				options+='<option>请选择地址</option>';
				$.each(data,function(index,res){
					options+='<option value="'+res.id+'">'+res.name+'</option>';
				});
				options+='</select>';
				if($("#layer_button").html().indexOf("getCity('"+inputid+"',this.value,"+(i+1)+")")!=-1){
					$("#more_dizhi").remove();
					$("#biaozhi_"+(i+1)).html(options);
				}else{
					$("#layer_button").append(options);
				}
			}
		});
	}
}
function openCart(){
	var area = [$(window).width() > 640 ? '640px' : '95%', $(window).height() > 600 ? '600px' : '90%'];
	var options = {
		type: 2,
		title: '我的购物车',
		shadeClose: true,
		shade: false,
		maxmin: true,
		moveOut: true,
		area: area,
		content: '../?mod=cart',
		zIndex: layer.zIndex,
		success: function (layero, index) {
			var that = this;
			$(layero).data("callback", that.callback);
			layer.setTop(layero);
			if ($(layero).height() > $(window).height()) {
				layer.style(index, {
					top: 0,
					height: $(window).height()
				});
			}
		},
		cancel: function(){
			window.location.reload();
		}
	}
	if ($(window).width() < 480 || (/iPad|iPhone|iPod/.test(navigator.userAgent) && !window.MSStream && top.$("body").size() > 0)) {
		options.area = [top.$("body").width() + "px", top.$("body").height() + "px"];
		options.offset = [top.$("body").scrollTop() + "px", "0px"];
	}
	layer.open(options);
}
$(document).ready(function(){
	$('.goodTypeChange').click(function(){
		var id = $(this).data('id');
		var img = $(this).data('img');
		history.replaceState({}, null, './shop.php?cid='+id);
		$("#cid").val(id);
		$("#cid").change();
		$("#goodType").hide('normal');
		$("#goodTypeContent").show('normal');
	});
	$(".nav-tabs,.backType").click(function(){
		history.replaceState({}, null, './shop.php');
		$("#goodType").show('normal');
		$("#goodTypeContent").hide('normal');
	})
	$("#showSearchBar").click(function () {
		$("#display_selectclass").slideToggle();
		$("#display_searchBar").slideToggle();
	});
	$("#closeSearchBar").click(function () {
		$("#display_searchBar").slideToggle();
		$("#display_selectclass").slideToggle();
	});
	$("#doSearch").click(function () {
		var kw = $("#searchkw").val();
		if(kw==''){layer.msg('请先输入要搜索的内容', {time: 500});return;}
		var ii = layer.load(2, {shade:[0.1,'#fff']});
		$("#tid").empty();
		$("#tid").append('<option value="0">请选择商品</option>');
		$.ajax({
			type : "POST",
			url : "../ajax.php?act=gettool",
			data : {kw:kw},
			dataType : 'json',
			success : function(data) {
				layer.close(ii);
				if(data.code == 0){
					var num = 0;
					$.each(data.data, function (i, res) {
						$("#tid").append('<option value="'+res.tid+'" cid="'+res.cid+'" price="'+res.price+'" desc="'+escape(res.desc)+'" alert="'+escape(res.alert)+'" inputname="'+res.input+'" inputsname="'+res.inputs+'" multi="'+res.multi+'" isfaka="'+res.isfaka+'" count="'+res.value+'" close="'+res.close+'" prices="'+res.prices+'" max="'+res.max+'" min="'+res.min+'" stock="'+res.stock+'">'+res.name+'</option>');
						num++;
					});
					$("#tid").val(0);
					getPoint();
					if(num==0 && cid!=0)layer.msg('<option value="0">没有搜索到相关商品</option>', {icon: 2, time: 500});
					else layer.msg('成功搜索到'+num+'个商品', {icon: 1, time: 1000});
				}else{
					layer.alert(data.msg);
				}
			},
			error:function(data){
				layer.msg('加载失败，请刷新重试');
				return false;
			}
		});
	});
	$("#cid").change(function () {
		var cid = $(this).val();
		if(cid>0)history.replaceState({}, null, './shop.php?cid='+cid);
		var ii = layer.load(2, {shade:[0.1,'#fff']});
		$("#tid").empty();
		$("#tid").append('<option value="0">请选择商品</option>');
		$.ajax({
			type : "GET",
			url : "../ajax.php?act=gettool&cid="+cid+"&info=1",
			dataType : 'json',
			success : function(data) {
				layer.close(ii);
				$("#tid").empty();
				$("#tid").append('<option value="0">请选择商品</option>');
				if(data.code == 0){
					if(data.info!=null){
						$("#className").html(data.info.name);
						if(data.info.shopimg)
							$("#classImg").attr('src',data.info.shopimg.indexOf("://")>0?data.info.shopimg:'../'+data.info.shopimg);
						else
							$("#classImg").attr('src','');
					}
					var num = 0;
					$.each(data.data, function (i, res) {
						$("#tid").append('<option value="'+res.tid+'" cid="'+res.cid+'" price="'+res.price+'" desc="'+escape(res.desc)+'" alert="'+escape(res.alert)+'" inputname="'+res.input+'" inputsname="'+res.inputs+'" multi="'+res.multi+'" isfaka="'+res.isfaka+'" count="'+res.value+'" close="'+res.close+'" prices="'+res.prices+'" max="'+res.max+'" min="'+res.min+'" stock="'+res.stock+'">'+res.name+'</option>');
						num++;
					});
					if($_GET["tid"] && $_GET["cid"]==cid){
						var tid = parseInt($_GET["tid"]);
						$("#tid").val(tid);
					}else{
						$("#tid").val(0);
					}
					getPoint();
					if(num==0 && cid!=0)$("#tid").html('<option value="0">该分类下没有商品</option>');
				}else{
					layer.alert(data.msg);
				}
			},
			error:function(data){
				layer.msg('加载失败，请刷新重试');
				return false;
			}
		});
	});
	$("#submit_buy").click(function(){
		var tid=$("#tid").val();
		if(tid==0){layer.alert('请选择商品！');return false;}
		var inputvalue=$("#inputvalue").val();
		if(inputvalue=='' || tid==''){layer.alert('请确保每项不能为空！');return false;}
		if($("#inputvalue2").val()=='' || $("#inputvalue3").val()=='' || $("#inputvalue4").val()=='' || $("#inputvalue5").val()==''){layer.alert('请确保每项不能为空！');return false;}
		if(($('#inputname').html()=='下单ＱＱ' || $('#inputname').html()=='ＱＱ账号' || $("#inputname").html() == 'QQ账号') && (inputvalue.length<5 || inputvalue.length>11 || isNaN(inputvalue))){layer.alert('请输入正确的QQ号！');return false;}
		var reg = /^([a-zA-Z0-9_-])+@([a-zA-Z0-9_-])+(.[a-zA-Z0-9_-])+/;
		if($('#inputname').html()=='你的邮箱' && !reg.test(inputvalue)){layer.alert('邮箱格式不正确！');return false;}
		reg=/^[1][0-9]{10}$/;
		if($('#inputname').html()=='手机号码' && !reg.test(inputvalue)){layer.alert('手机号码格式不正确！');return false;}
		if($("#inputname2").html() == '说说ID'||$("#inputname2").html() == '说说ＩＤ'){
			if($("#inputvalue2").val().length != 24){layer.alert('说说必须是原创说说！');return false;}
		}
		checkInput();
		if($("#inputname").html() == '抖音作品ID'||$("#inputname").html() == '火山作品ID'||$("#inputname").html() == '火山直播ID'){
			if($("#inputvalue").val().length != 19){layer.alert('您输入的作品ID有误！');return false;}
		}
		if($("#inputname2").html() == '抖音评论ID'){
			if($("#inputvalue2").val().length != 19){layer.alert('您输入的评论ID有误！请点击自动获取手动选择评论！');return false;}
		}
		if($('#inputname').attr("gettype")=='shareurl'){
			if($("#inputvalue").val().indexOf('http://')==-1 && $("#inputvalue").val().indexOf('https://')==-1){
				layer.alert('您输入的链接有误！请重新输入！');return false;
			}
		}
		var ii = layer.load(2, {shade:[0.1,'#fff']});
		$.ajax({
			type : "POST",
			url : "../ajax.php?act=pay",
			data : {tid:tid,inputvalue:$("#inputvalue").val(),inputvalue2:$("#inputvalue2").val(),inputvalue3:$("#inputvalue3").val(),inputvalue4:$("#inputvalue4").val(),inputvalue5:$("#inputvalue5").val(),num:$("#num").val(),hashsalt:hashsalt,coupon_id:($("#coupon_id").val()||0)},
			dataType : 'json',
			success : function(data) {
				layer.close(ii);
				if(data.code == 0){
					if($('#inputname').html()=='你的邮箱'){
						$.cookie('email', inputvalue);
					}
					var paymsg = '';
					if(data.pay_alipay>0){
						paymsg+='<button class="btn btn-default btn-block" onclick="dopay(\'alipay\',\''+data.trade_no+'\')" style="margin-top:10px;"><img src="../assets/img/alipay.png" class="logo">支付宝</button>';
					}
					if(data.pay_qqpay>0){
						paymsg+='<button class="btn btn-default btn-block" onclick="dopay(\'qqpay\',\''+data.trade_no+'\')" style="margin-top:10px;"><img src="../assets/img/qqpay.png" class="logo">QQ钱包</button>';
					}
					if(data.pay_wxpay>0){
						paymsg+='<button class="btn btn-default btn-block" onclick="dopay(\'wxpay\',\''+data.trade_no+'\')" style="margin-top:10px;"><img src="../assets/img/wxpay.png" class="logo">微信支付</button>';
					}
					if (data.pay_rmb>0) {
						paymsg+='<button class="btn btn-default btn-block" onclick="dopay(\'rmb\',\''+data.trade_no+'\')" style="margin-top:10px;"><img src="../assets/img/rmb.png" class="logo">余额支付</button>';
					}
					if(data.paymsg!=null)paymsg+=data.paymsg;
					layer.alert('<center><h2>￥ '+data.need+'</h2><hr>'+paymsg+'<hr><a class="btn btn-default btn-block" onclick="cancel(\''+data.trade_no+'\')">取消订单</a></center>',{
						btn:[],
						title:'提交订单成功',
						closeBtn: false
					});
					$.cookie('user_order', data.trade_no, { path: '/' });
				}else if(data.code == 1){
					$('#alert_frame').hide();
					if($('#inputname').html()=='你的邮箱'){
						$.cookie('email', inputvalue);
					}
					alert('领取成功！');
					window.location.href='?buyok=1';
				}else if(data.code == 2){
					if(data.type == 1 || data.type == 4){
						layer.open({
							type: 1,
							title: '完成验证',
							skin: 'layui-layer-rim',
							area: ['320px', '100px'],
							content: '<div id="captcha"><div id="captcha_text">正在加载验证码</div><div id="captcha_wait"><div class="loading"><div class="loading-dot"></div><div class="loading-dot"></div><div class="loading-dot"></div><div class="loading-dot"></div></div></div></div>',
							success: function(){
	window.CaptchaBridge.init({
		type: data.type,
		captchaId: (data.appid||''),
		captchaUrl: '../ajax.php?act=captcha&t=' + (new Date()).getTime(),
		container: '#captcha',
		product: 'popup',
		onReady: function(){ $('#captcha_text').hide(); $('#captcha_wait').hide(); },
		onSuccess: window.CaptchaBridge.wrapEmbed(handlerEmbed)
	});
}
						});
					}else if(data.type == 2){
						layer.open({
							type: 1,
							title: '完成验证',
							skin: 'layui-layer-rim',
							area: ['320px', '260px'],
							content: '<div id="captcha" style="margin: auto;"><div id="captcha_text">正在加载验证码</div></div>',
							success: function(){
								$.getScript("//cdn.dingxiang-inc.com/ctu-group/captcha-ui/index.js", function() {
									var myCaptcha = _dx.Captcha(document.getElementById('captcha'), {
										appId: data.appid,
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
					}else if(data.type == 3){
						layer.open({
							type: 1,
							title: '完成验证',
							skin: 'layui-layer-rim',
							area: ['320px', '231px'],
							content: '<div id="captcha"><div id="captcha_text">正在加载验证码</div></div>',
							success: function(){
								$.getScript("//v.vaptcha.com/v3.js", function() {
									vaptcha({
										vid: data.appid,
										type: 'embed',
										container: '#captcha',
										offline_server: 'https://management.vaptcha.com/api/v3/demo/offline'
									}).then(handlerEmbed3);
								});
							}
						});
					}
				}else if(data.code == 3){
					layer.alert(data.msg, {
						closeBtn: false
					}, function(){
						window.location.reload();
					});
				}else{
					layer.alert(data.msg);
				}
			}
		});
	});
	$("#submit_cart_shop").click(function(){
		var tid=$("#tid").val();
		if(tid==0){layer.alert('请选择商品！');return false;}
		var inputvalue=$("#inputvalue").val();
		if(inputvalue=='' || tid==''){layer.alert('请确保每项不能为空！');return false;}
		if($("#inputvalue2").val()=='' || $("#inputvalue3").val()=='' || $("#inputvalue4").val()=='' || $("#inputvalue5").val()==''){layer.alert('请确保每项不能为空！');return false;}
		if(($('#inputname').html()=='下单ＱＱ' || $('#inputname').html()=='ＱＱ账号' || $("#inputname").html() == 'QQ账号') && (inputvalue.length<5 || inputvalue.length>11 || isNaN(inputvalue))){layer.alert('请输入正确的QQ号！');return false;}
		var reg = /^([a-zA-Z0-9_-])+@([a-zA-Z0-9_-])+(.[a-zA-Z0-9_-])+/;
		if($('#inputname').html()=='你的邮箱' && !reg.test(inputvalue)){layer.alert('邮箱格式不正确！');return false;}
		reg=/^[1][0-9]{10}$/;
		if($('#inputname').html()=='手机号码' && !reg.test(inputvalue)){layer.alert('手机号码格式不正确！');return false;}
		if($("#inputname2").html() == '说说ID'||$("#inputname2").html() == '说说ＩＤ'){
			if($("#inputvalue2").val().length != 24){layer.alert('说说必须是原创说说！');return false;}
		}
		checkInput();
		if($("#inputname").html() == '抖音作品ID'||$("#inputname").html() == '火山作品ID'||$("#inputname").html() == '火山直播ID'){
			if($("#inputvalue").val().length != 19){layer.alert('您输入的作品ID有误！');return false;}
		}
		if($("#inputname2").html() == '抖音评论ID'){
			if($("#inputvalue2").val().length != 19){layer.alert('您输入的评论ID有误！请点击自动获取手动选择评论！');return false;}
		}
		if($('#inputname').attr("gettype")=='shareurl'){
			if($("#inputvalue").val().indexOf('http://')==-1 && $("#inputvalue").val().indexOf('https://')==-1){
				layer.alert('您输入的链接有误！请重新输入！');return false;
			}
		}
		var ii = layer.load(2, {shade:[0.1,'#fff']});
		$.ajax({
			type : "POST",
			url : "../ajax.php?act=pay&method=cart_add",
			data : {tid:tid,inputvalue:$("#inputvalue").val(),inputvalue2:$("#inputvalue2").val(),inputvalue3:$("#inputvalue3").val(),inputvalue4:$("#inputvalue4").val(),inputvalue5:$("#inputvalue5").val(),num:$("#num").val(),hashsalt:hashsalt,coupon_id:($("#coupon_id").val()||0)},
			dataType : 'json',
			success : function(data) {
				layer.close(ii);
				if(data.code == 0){
					if($('#inputname').html()=='你的邮箱'){
						$.cookie('email', inputvalue);
					}
					$('#cart_count').html(data.cart_count);
					$('#alert_cart').slideDown();
					layer.msg('添加至购物车成功~点击下方进入购物车列表结算');
				}else if(data.code == 3){
					layer.alert(data.msg, {
						closeBtn: false
					}, function(){
						window.location.reload();
					});
				}else{
					layer.alert(data.msg);
				}
			}
		});
	});
	$("#submit_query").click(function(){
		var qq=$("#qq3").val();
		var type=$("#searchtype").val();
		queryOrder(type,qq,1);
	});

	$("#num_add").click(function () {
		var i = parseInt($("#num").val());
		if ($("#need").val() == ''){
			layer.alert('请先选择商品');
			return false;
		}
		var multi = $('#tid option:selected').attr('multi');
		var count = parseInt($('#tid option:selected').attr('count'));
		if (multi == '0'){
			layer.alert('该商品不支持选择数量');
			return false;
		}
		i++;
		$("#num").val(i);
		var price = parseFloat($('#tid option:selected').attr('price'));
		var prices = $('#tid option:selected').attr('prices');
		if(prices!='' || prices!='null'){
			var discount = 0;
			$.each(prices.split(','), function(index, item){
				if(i>=parseInt(item.split('|')[0]))discount = parseFloat(item.split('|')[1]);
			});
			price = price - discount;
		}

		var mult = 1;
		$("input[act='getmulti']").each(function () {
			mult = mult * parseInt($(this).val());
		});

		price = price * i * mult;
		count = count * i;
		if(count>1)$('#need').val('￥'+price.toFixed(2) +"元 ➠ "+count+"个");
		else $('#need').val('￥'+price.toFixed(2) +"元");
		try { loadCouponList(true); } catch (e) {}
	});
	$("#num_min").click(function (){
		var i = parseInt($("#num").val());
		if(i<=1){
			layer.msg('最低下单一份哦！');
			return false;
		}
		if ($("#need").val() == ''){
			layer.alert('请先选择商品');
			return false;
		}
		var multi = $('#tid option:selected').attr('multi');
		var count = parseInt($('#tid option:selected').attr('count'));
		if (multi == '0'){
			layer.alert('该商品不支持选择数量');
			return false;
		}
		i--;
		if (i <= 0) i = 1;
		$("#num").val(i);
		var price = parseFloat($('#tid option:selected').attr('price'));
		var prices = $('#tid option:selected').attr('prices');
		if(prices!='' || prices!='null'){
			var discount = 0;
			$.each(prices.split(','), function(index, item){
				if(i>=parseInt(item.split('|')[0]))discount = parseFloat(item.split('|')[1]);
			});
			price = price - discount;
		}

		var mult = 1;
		$("input[act='getmulti']").each(function () {
			mult = mult * parseInt($(this).val());
		});

		price = price * i * mult;
		count = count * i;
		if(count>1)$('#need').val('￥'+price.toFixed(2) +"元 ➠ "+count+"个");
		else $('#need').val('￥'+price.toFixed(2) +"元");
		try { loadCouponList(true); } catch (e) {}
	});
	$("#num").keyup(function () {
		var i = parseInt($("#num").val());
		if(isNaN(i))return false;
		var price = parseFloat($('#tid option:selected').attr('price'));
		var count = parseInt($('#tid option:selected').attr('count'));
		var prices = $('#tid option:selected').attr('prices');
		if(i<1) $("#num").val(1);
		if(prices!='' || prices!='null'){
			var discount = 0;
			$.each(prices.split(','), function(index, item){
				if(i>=parseInt(item.split('|')[0]))discount = parseFloat(item.split('|')[1]);
			});
			price = price - discount;
		}

		var mult = 1;
		$("input[act='getmulti']").each(function () {
			mult = mult * parseInt($(this).val());
		});

		price = price * i * mult;
		count = count * i;
		if(count>1)$('#need').val('￥'+price.toFixed(2) +"元 ➠ "+count+"个");
		else $('#need').val('￥'+price.toFixed(2) +"元");
		try { loadCouponList(true); } catch (e) {}
	});


	if($_GET['buyok']){
		var orderid = $_GET['orderid'];
		$("#tab-query").tab('show');
		$("#submit_query").click();
		isModal=false;
	}else if($_GET['chadan']){
		$("#tab-query").tab('show');
		isModal=false;
	}
	if($_GET['cid']){
		var cid = parseInt($_GET['cid']);
		$("#cid").val(cid);
	}
	$("#cid").change();


});

