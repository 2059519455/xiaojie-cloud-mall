/* CSRF token 自动注入（渐进覆盖） */
(function(){
  if(typeof jQuery==='undefined')return;
  if(jQuery._csrfPrefilterInstalled)return;
  jQuery._csrfPrefilterInstalled=true;
  jQuery.ajaxPrefilter(function(options, original, xhr){
    try{
      var t = window.CSRF_TOKEN;
      if(!t)return;
      var m = (options.type||original.type||'GET').toUpperCase();
      if(m!=='POST')return;
      if(options.data && (options.data instanceof FormData || Object.prototype.toString.call(options.data)==='[object FormData]'))return;
      if(options.processData===false)return;
      options.data = options.data || {};
      if(typeof options.data==='string'){
        options.data += '&csrf_token='+encodeURIComponent(t);
      }else if(jQuery.isPlainObject(options.data)){
        if(!('csrf_token' in options.data)) options.data.csrf_token = t;
      }
    }catch(e){}
  });
})();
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
// 支付方式选项动态渲染
function buildPayOptions(data) {
  var ICON = {
    alipay: "assets/img/alipay.png",
    wxpay: "assets/img/wxpay.png",
    qqpay: "assets/img/qqpay.png",
    rmb: "assets/img/rmb.png",
    bank: "assets/img/unionpay.png",
    usdt: "plugins/usdt/icon.svg",
    usdt_pay: "plugins/usdt/icon.svg"
  };
  var html = "";

  function esc(s) {
    return String(s === undefined || s === null ? "" : s)
      .replace(/&/g, "&amp;").replace(/</g, "&lt;")
      .replace(/>/g, "&gt;").replace(/"/g, "&quot;");
  }
  function label(name, showname) {
    var t = showname || name;
    // 与原视觉一致：名称里没有「支付」二字时补上
    return t.indexOf("支付") >= 0 ? t : t + "支付";
  }
  function one(name, text, ico) {
    return (
      '<button class="payment-btn pay-btn-' + esc(name) + '"' +
      ' onclick="dopay(\'' + esc(name) + "','" + esc(data.trade_no) + '\')">' +
      '<img src="' + ico + '" class="payment-logo" alt="' + esc(text) +
      '" onerror="this.style.display=\'none\'">' +
      "<span>" + esc(text) + "</span></button>"
    );
  }

  if (data.pay_types && data.pay_types.length) {
    for (var i = 0; i < data.pay_types.length; i++) {
      var t = data.pay_types[i];
      if (!t || !t.name) continue;
      var ico = ICON[t.name] || "plugins/" + t.name + "/icon.svg";
      html += one(t.name, label(t.name, t.showname), ico);
    }
  } else {
    if (data.pay_alipay > 0) html += one("alipay", "支付宝支付", ICON.alipay);
    if (data.pay_wxpay > 0) html += one("wxpay", "微信支付", ICON.wxpay);
    if (data.pay_qqpay > 0) html += one("qqpay", "QQ钱包支付", ICON.qqpay);
  }

  // 余额支付由 pay_rmb 单独控制，不在 pay_types 内
  if (data.pay_rmb > 0) {
    html +=
      '<button class="payment-btn balance-btn" onclick="dopay(\'rmb\',\'' +
      esc(data.trade_no) + '\')">' +
      '<img src="' + ICON.rmb + '" class="payment-logo" alt="余额">' +
      "<span>余额支付</span>" +
      '<span class="balance-remain">(剩余 ' + esc(data.user_rmb) + "元)</span></button>";
  }
  return html;
}

var $_GET = (function () {
  var url = window.document.location.href.toString();
  var u = url.split("?");
  if (typeof u[1] == "string") {
    u = u[1].split("&");
    var get = {};
    for (var i in u) {
      var j = u[i].split("=");
      get[j[0]] = j[1];
    }
    return get;
  } else {
    return {};
  }
})();
var isModal = false;
function getcount() {
  $.ajax({
    type: "GET",
    url: "ajax.php?act=getcount",
    dataType: "json",
    async: true,
    success: function (data) {
      $("#count_yxts").html(data.yxts);
      $("#count_orders").html(data.orders);
      $("#count_orders1").html(data.orders1);
      $("#count_orders2").html(data.orders2);
      $("#count_orders_all").html(data.orders);
      $("#count_orders_today").html(data.orders2);
      $("#count_money").html(data.money);
      $("#count_money1").html(data.money1);
      $("#count_site").html(data.site);
      if (data.gift != null) {
        $.each(data.gift, function (k, v) {
          $("#pst_1").append(
            "<li><strong>" + k + "</strong> 获得&nbsp;" + v + "</li>"
          );
        });
        $(".giftlist").show();
        $(".giftlist ul").css("height", 35 * $("#pst_1 li").length + "px");
        scollgift();
      }
      if (data.cart_count != null && data.cart_count > 0) {
        $("#cart_count").html(data.cart_count);
        $("#alert_cart").slideDown();
      }
    },
  });
}
var pwdlayer;
function changepwd(id, skey) {
  pwdlayer = layer.open({
    type: 1,
    title: "修改密码",
    skin: "layui-layer-rim",
    content:
      '<div class="form-group"><div class="input-group"><div class="input-group-addon">密码</div><input type="text" id="pwd" value="" class="form-control" placeholder="请填写新的密码" required/></div></div><input type="submit" id="save" onclick="saveOrderPwd(' +
      id +
      ",'" +
      skey +
      '\')" class="btn btn-primary btn-block" value="保存">',
  });
}
function saveOrderPwd(id, skey) {
  var pwd = $("#pwd").val();
  if (pwd == "") {
    layer.alert("请确保每项不能为空！");
    return false;
  }
  var ii = layer.load(2, { shade: [0.1, "#fff"] });
  $.ajax({
    type: "POST",
    url: "ajax.php?act=changepwd",
    data: { id: id, pwd: pwd, skey: skey },
    dataType: "json",
    success: function (data) {
      layer.close(ii);
      if (data.code == 0) {
        layer.msg("保存成功！");
        layer.close(pwdlayer);
      } else {
        layer.alert(data.msg);
      }
    },
  });
}
function scollgift() {
  setInterval(function () {
    var frist_li_idx = $("#pst_1 li:first");
    var c_li = frist_li_idx.clone();
    frist_li_idx.animate(
      {
        marginTop: "-35px",
        opacity: "hide",
      },
      600,
      function () {
        $(this).remove();
        $("#pst_1").append(c_li);
      }
    );
  }, 2000);
}
// 优惠券：加载可用列表 / 计算优惠
var COUPON_LIST = [];   // 当前商品可用优惠券缓存

// 加载当前选中商品的可用优惠券
// 依赖接口 ajax.php?act=coupon_list（未登录返回 code=-1，此时隐藏选择器）
function loadCouponList(keepSelected) {
  // 改变份数会改变订单金额，可能影响满减门槛，需要重新拉取；
  // 此时尽量保留用户已选的券，避免每次加减份数都被重置
  var prevUcid = keepSelected ? ($("#coupon_id").val() || 0) : 0;
  var tid = $("#tid option:selected").val() || 0;
  var price = parseFloat($("#tid option:selected").attr("price") || 0);
  var num = parseInt($("#num").val() || 1);
  if (num < 1) num = 1;
  COUPON_LIST = [];
  $("#coupon_id").html('<option value="0">不使用优惠券</option>');
  $("#coupon_tip").hide();
  if (!tid || tid == "0") {
    $("#display_coupon").hide();
    return;
  }
  $.ajax({
    type: "GET",
    url: "ajax.php?act=coupon_list",
    data: { tid: tid, money: (price * num).toFixed(2), status: 0 },
    dataType: "json",
    success: function (res) {
      // 未登录或没有券时不显示这一行
      if (!res || res.code != 0 || !res.data || res.data.length == 0) {
        $("#display_coupon").hide();
        return;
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
        // 不可用的也列出但禁用，方便用户知道为什么用不了
        html += '<option value="' + c.ucid + '" data-discount="' + (c.discount || 0) + '"' +
                (c.usable ? "" : " disabled") + ">" + label + "</option>";
      }
      $("#coupon_id").html(html);
      // 恢复之前的选择（仅当该券仍然可用）
      if (prevUcid && String(prevUcid) != "0") {
        var $opt = $("#coupon_id option[value='" + prevUcid + "']");
        if ($opt.length && !$opt.prop("disabled")) {
          $("#coupon_id").val(prevUcid);
        }
      }
      if (usableCount > 0) {
        $("#display_coupon").show();
      } else {
        $("#display_coupon").hide();
      }
      calcCouponDiscount();
    },
    error: function () {
      $("#display_coupon").hide();
    }
  });
}

// 选择优惠券后计算并显示优惠金额
function calcCouponDiscount() {
  var ucid = $("#coupon_id").val() || 0;
  var $tip = $("#coupon_tip");
  if (!ucid || ucid == "0" || COUPON_LIST.length == 0) {
    $tip.hide();
    return;
  }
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
  } else {
    $tip.hide();
  }
}

// 当前订单金额（单价 × 份数）
function couponOrderAmount() {
  var price = parseFloat($("#tid option:selected").attr("price") || 0);
  var num = parseInt($("#num").val() || 1);
  if (num < 1) num = 1;
  return price * num;
}

function getPoint() {
  if (
    $("#tid option:selected").val() == undefined ||
    $("#tid option:selected").val() == "0"
  ) {
    $("#inputsname").html("");
    $("#need").val("");
    $("#display_price").hide();
    $("#display_num").hide();
    $("#display_left").hide();
    $("#display_coupon").hide();
    $("#alert_frame").hide();
    return false;
  }
  history.replaceState(
    {},
    null,
    "./?cid=" + $("#cid").val() + "&tid=" + $("#tid option:selected").val()
  );
  var multi = $("#tid option:selected").attr("multi");
  var count = $("#tid option:selected").attr("count");
  var price = $("#tid option:selected").attr("price");
  var shopimg = $("#tid option:selected").attr("shopimg");
  var close = $("#tid option:selected").attr("close");
  $("#display_price").show();
  if (multi == 1 && count > 1) {
    $("#need").val("￥" + price + "元 ➠ " + count + "个");
  } else {
    $("#need").val("￥" + price + "元");
  }
  if (close == 1) {
    $("#submit_buy").val("当前商品已停止下单");
    $("#submit_buy").html("当前商品已停止下单");
    layer.alert("当前商品维护中，停止下单！");
  } else if (price == 0) {
    $("#submit_buy").val("立即免费领取");
    $("#submit_buy").html("立即免费领取");
  } else {
    $("#submit_buy").val("立即购买");
    $("#submit_buy").html("立即购买");
  }
  if (multi == 1 && price != 0) {
    $("#display_num").show();
  } else {
    $("#display_num").hide();
  }
  // 切换商品后重新加载可用优惠券
  try { loadCouponList(); } catch (e) {}
  var desc = $("#tid option:selected").attr("desc");
  if (desc != "" && alert != "null") {
    $("#alert_frame").show();
    $("#alert_frame").html(unescape(desc));
  } else {
    $("#alert_frame").hide();
  }
  // 供货商只读卡片：仅 goods_sid>0 显示，服务端渲染，前端无编辑入口
  try {
    var gsid = parseInt($("#tid option:selected").attr("goods_sid")) || 0;
    var $card = $("#supplier_card");
    if (gsid > 0) {
      var ctid = parseInt($("#tid option:selected").val()) || 0;
      $.get("./sup/card.php", { sid: gsid, tid: ctid, _t: Date.now() }, function(html) {
        if (html && $.trim(html) !== "") {
          $card.html(html).show();
        } else {
          $card.hide().empty();
        }
      });
    } else {
      $card.hide().empty();
    }
  } catch (e) {}
  var inputnametype = "";
  $("#inputsname").html("");
  var inputname = $("#tid option:selected").attr("inputname");
  if (inputname == "hide") {
    $("#inputsname").append(
      '<input type="hidden" name="inputvalue" id="inputvalue" value="' +
        $.cookie("mysid") +
        '"/>'
    );
  } else {
    if (inputname == "") inputname = "下单账号";
    if (inputname.indexOf("[") > 0 && inputname.indexOf("]") > 0) {
      inputnametype = inputname.split("[")[1].split("]")[0];
      inputname = inputname.split("[")[0];
    }
    $("#inputsname").append(
      '<div class="form-group"><div class="input-group"><div class="input-group-addon" id="inputname">' +
        inputname +
        '</div><input type="text" name="inputvalue" id="inputvalue" value="' +
        ($_GET["qq"] ? $_GET["qq"] : "") +
        '" class="form-control" required onblur="checkInput()"/></div></div>'
    );
  }
  var inputsname = $("#tid option:selected").attr("inputsname");
  if (inputsname != "") {
    $.each(inputsname.split("|"), function (i, value) {
      var inputsnametype = "";
      if (value.indexOf("[") > 0 && value.indexOf("]") > 0) {
        inputsnametype = value.split("[")[1].split("]")[0];
        value = value.split("[")[0];
      }
      if (value.indexOf("{") > 0 && value.indexOf("}") > 0) {
        var addstr = "";
        var selectname = value.split("{")[0];
        var selectstr = value.split("{")[1].split("}")[0];
        $.each(selectstr.split(","), function (i, v) {
          if (v.indexOf(":") > 0) {
            i = v.split(":")[0];
            v = v.split(":")[1];
          } else {
            i = v;
          }
          addstr += '<option value="' + i + '">' + v + "</option>";
        });
        $("#inputsname").append(
          '<div class="form-group"><div class="input-group"><div class="input-group-addon" id="inputname' +
            (i + 2) +
            '">' +
            selectname +
            '</div><select name="inputvalue' +
            (i + 2) +
            '" id="inputvalue' +
            (i + 2) +
            '" class="form-control">' +
            addstr +
            "</select></div></div>"
        );
      } else if (inputsnametype == "multi") {
        $("#inputsname").append(
          '<div class="form-group"><div class="input-group"><div class="input-group-addon" id="inputname' +
            (i + 2) +
            '" gettype="' +
            inputsnametype +
            '">' +
            value +
            '</div><input type="number" name="inputvalue' +
            (i + 2) +
            '" id="inputvalue' +
            (i + 2) +
            '" value="1" class="form-control" required min="1" max="99999" onchange="getmulti(this)" act="getmulti"/></div></div>'
        );
      } else if (inputsnametype == "domain") {
        $("#inputsname").append(
          '<div class="form-group"><div class="input-group"><div class="input-group-addon" id="inputname' +
            (i + 2) +
            '" gettype="' +
            inputsnametype +
            '">' +
            value +
            '</div><input type="text" name="inputvalue' +
            (i + 2) +
            '" id="inputvalue' +
            (i + 2) +
            '" value="" class="form-control" onchange="getDomain(\'inputvalue' +
            (i + 2) +
            "')\" required/></div></div>"
        );
      } else {
        if (
          value == "说说ID" ||
          value == "说说ＩＤ" ||
          inputsnametype == "ssid"
        )
          var addstr =
            '<div class="input-group-addon onclick" onclick="get_shuoshuo(\'inputvalue' +
            (i + 2) +
            "',$('#inputvalue').val())\">自动获取</div>";
        else if (
          value == "日志ID" ||
          value == "日志ＩＤ" ||
          inputsnametype == "rzid"
        )
          var addstr =
            '<div class="input-group-addon onclick" onclick="get_rizhi(\'inputvalue' +
            (i + 2) +
            "',$('#inputvalue').val())\">自动获取</div>";
        else if (
          value == "作品ID" ||
          value == "作品ＩＤ" ||
          inputsnametype == "zpid"
        )
          var addstr =
            '<div class="input-group-addon onclick" onclick="getshareid2(\'inputvalue' +
            (i + 2) +
            "',$('#inputvalue').val())\">自动获取</div>";
        else if (
          value == "收货地址" ||
          value == "收货人地址" ||
          inputsnametype == "address"
        )
          var addstr =
            '<div class="input-group-addon onclick" onclick="getCity(\'inputvalue' +
            (i + 2) +
            "')\">点此选择</div>";
        else var addstr = "";
        $("#inputsname").append(
          '<div class="form-group"><div class="input-group"><div class="input-group-addon" id="inputname' +
            (i + 2) +
            '" gettype="' +
            inputsnametype +
            '">' +
            value +
            '</div><input type="text" name="inputvalue' +
            (i + 2) +
            '" id="inputvalue' +
            (i + 2) +
            '" value="" class="form-control" required/>' +
            addstr +
            "</div></div>"
        );
      }
    });
  }
  if (
    $("#inputname2").html() == "说说ID" ||
    $("#inputname2").html() == "说说ＩＤ" ||
    $("#inputname2").attr("gettype") == "ssid"
  ) {
    $("#inputvalue2").attr("disabled", true);
    $("#inputvalue2").attr("placeholder", "填写QQ账号后点击→");
  } else if (
    $("#inputname").html() == "作品ID" ||
    $("#inputname").html() == "作品ＩＤ" ||
    $("#inputname").html() == "帖子ID" ||
    $("#inputname").html() == "用户ID" ||
    $("#inputname").html() == "用户ＩＤ" ||
    inputnametype == "shareid"
  ) {
    $("#inputvalue").attr("placeholder", "在此输入分享链接 可自动获取");
    $("#inputname").attr("gettype", "shareid");
    if (
      $("#inputname2").html() == "作品ID" ||
      $("#inputname2").html() == "作品ＩＤ" ||
      $("#inputname2").attr("gettype") == "zpid"
    ) {
      $("#inputvalue2").attr("placeholder", "填写作品链接后点击→");
      $("#inputvalue2").attr("disabled", true);
    }
  } else if (
    $("#inputname").html() == "作品链接" ||
    $("#inputname").html() == "视频链接" ||
    $("#inputname").html() == "分享链接" ||
    inputnametype == "shareurl"
  ) {
    $("#inputvalue").attr("placeholder", "在此输入复制后的链接 可自动转换");
    $("#inputname").attr("gettype", "shareurl");
  } else if (inputnametype == "pinduoduo") {
    $("#inputvalue").attr("placeholder", "在此粘贴你的拼多多助力口令");
    $("#inputname").attr("gettype", "pinduoduo");
  } else if (inputnametype == "domain") {
    $("#inputvalue").removeAttr("placeholder");
    $("#inputname").attr("gettype", "domain");
  } else {
    $("#inputvalue").removeAttr("placeholder");
    $("#inputvalue2").removeAttr("placeholder");
  }
  var stock = $("#tid option:selected").attr("stock");
  if ($("#tid option:selected").attr("isfaka") == 1) {
    $("#inputvalue").attr("placeholder", "用于接收卡密以及查询订单使用");
    $("#display_left").show();
    $.ajax({
      type: "POST",
      url: "ajax.php?act=getleftcount",
      data: { tid: $("#tid option:selected").val() },
      dataType: "json",
      success: function (data) {
        $("#leftcount").val(data.count);
      },
    });
    if ($.cookie("email")) $("#inputvalue").val($.cookie("email"));
  } else if (stock != null && stock != "" && stock != "null") {
    $("#display_left").show();
    $("#leftcount").val(stock);
  } else {
    $("#display_left").hide();
  }
  var alert = $("#tid option:selected").attr("alert");
  if (alert != "" && alert != "null") {
    var ii = layer.alert(
      "" + unescape(alert) + "",
      {
        btn: ["我知道了"],
        title: "商品提示",
      },
      function () {
        layer.close(ii);
      }
    );
  }
}
function get_shuoshuo(id, uin, km, page) {
  km = km || 0;
  page = page || 1;
  if (uin == "") {
    layer.alert("请先填写QQ号！");
    return false;
  }
  var ii = layer.load(2, { shade: [0.1, "#fff"] });
  $.ajax({
    type: "GET",
    url:
      "ajax.php?act=getshuoshuo&uin=" +
      uin +
      "&page=" +
      page +
      "&hashsalt=" +
      hashsalt,
    dataType: "json",
    success: function (data) {
      layer.close(ii);
      if (data.code == 0) {
        var addstr = "";
        $.each(data.data, function (i, item) {
          addstr +=
            '<option value="' + item.tid + '">' + item.content + "</option>";
        });
        var nextpage = page + 1;
        var lastpage = page > 1 ? page - 1 : 1;
        if ($("#show_shuoshuo").length > 0) {
          $("#show_shuoshuo").html(
            '<div class="input-group"><div class="input-group-addon onclick" title="上一页" onclick="get_shuoshuo(\'' +
              id +
              "',$('#inputvalue').val()," +
              km +
              "," +
              lastpage +
              ')"><i class="fa fa-chevron-left"></i></div><select id="shuoid" class="form-control" onchange="set_shuoshuo(\'' +
              id +
              "');\">" +
              addstr +
              '</select><div class="input-group-addon onclick" title="下一页" onclick="get_shuoshuo(\'' +
              id +
              "',$('#inputvalue').val()," +
              km +
              "," +
              nextpage +
              ')"><i class="fa fa-chevron-right"></i></div></div>'
          );
        } else {
          $("#inputsname").append(
            '<div class="form-group" id="show_shuoshuo"><div class="input-group"><div class="input-group-addon onclick" title="上一页" onclick="get_shuoshuo(\'' +
              id +
              "',$('#inputvalue').val()," +
              km +
              "," +
              lastpage +
              ')"><i class="fa fa-chevron-left"></i></div><select id="shuoid" class="form-control" onchange="set_shuoshuo(\'' +
              id +
              "');\">" +
              addstr +
              '</select><div class="input-group-addon onclick" title="下一页" onclick="get_shuoshuo(\'' +
              id +
              "',$('#inputvalue').val()," +
              km +
              "," +
              nextpage +
              ')"><i class="fa fa-chevron-right"></i></div></div></div>'
          );
        }
        set_shuoshuo(id);
      } else {
        layer.alert(data.msg);
      }
    },
  });
}
function set_shuoshuo(id) {
  var shuoid = $("#shuoid").val();
  $("#" + id).val(shuoid);
}
function get_rizhi(id, uin, km, page) {
  km = km || 0;
  page = page || 1;
  if (uin == "") {
    layer.alert("请先填写QQ号！");
    return false;
  }
  var ii = layer.load(2, { shade: [0.1, "#fff"] });
  $.ajax({
    type: "GET",
    url:
      "ajax.php?act=getrizhi&uin=" +
      uin +
      "&page=" +
      page +
      "&hashsalt=" +
      hashsalt,
    dataType: "json",
    success: function (data) {
      layer.close(ii);
      if (data.code == 0) {
        var addstr = "";
        $.each(data.data, function (i, item) {
          addstr +=
            '<option value="' + item.blogId + '">' + item.title + "</option>";
        });
        var nextpage = page + 1;
        var lastpage = page > 1 ? page - 1 : 1;
        if ($("#show_rizhi").length > 0) {
          $("#show_rizhi").html(
            '<div class="input-group"><div class="input-group-addon onclick" onclick="get_rizhi(\'' +
              id +
              "',$('#inputvalue').val()," +
              km +
              "," +
              lastpage +
              ')"><i class="fa fa-chevron-left"></i></div><select id="blogid" class="form-control" onchange="set_rizhi(\'' +
              id +
              "');\">" +
              addstr +
              '</select><div class="input-group-addon onclick" onclick="get_rizhi(\'' +
              id +
              "',$('#inputvalue').val()," +
              km +
              "," +
              nextpage +
              ')"><i class="fa fa-chevron-right"></i></div></div>'
          );
        } else {
          $("#inputsname").append(
            '<div class="form-group" id="show_rizhi"><div class="input-group"><div class="input-group-addon onclick" onclick="get_rizhi(\'' +
              id +
              "',$('#inputvalue').val()," +
              km +
              "," +
              lastpage +
              ')"><i class="fa fa-chevron-left"></i></div><select id="blogid" class="form-control" onchange="set_rizhi(\'' +
              id +
              "');\">" +
              addstr +
              '</select><div class="input-group-addon onclick" onclick="get_rizhi(\'' +
              id +
              "',$('#inputvalue').val()," +
              km +
              "," +
              nextpage +
              ')"><i class="fa fa-chevron-right"></i></div></div></div>'
          );
        }
        set_rizhi(id);
      } else {
        layer.alert(data.msg);
      }
    },
  });
}
function set_rizhi(id) {
  var blogid = $("#blogid").val();
  $("#" + id).val(blogid);
}
function fillOrder(id, skey) {
  if (!confirm("是否确定补交订单？")) return;
  $.ajax({
    type: "POST",
    url: "ajax.php?act=fill",
    data: { orderid: id, skey: skey },
    dataType: "json",
    success: function (data) {
      layer.alert(data.msg);
      $("#submit_query").click();
    },
  });
}
function getsongid() {
  var songurl = $("#inputvalue").val();
  if (songurl == "") {
    layer.alert("请确保每项不能为空！");
    return false;
  }
  if (songurl.indexOf(".qq.com") < 0) {
    layer.alert("请输入正确的歌曲的分享链接！");
    return false;
  }
  try {
    var songid = songurl.split("s=")[1].split("&")[0];
    layer.msg("ID获取成功！下单即可");
  } catch (e) {
    layer.alert("请输入正确的歌曲的分享链接！");
    return false;
  }
  $("#inputvalue").val(songid);
}
function getsharelink() {
  var songurl = $("#inputvalue").val();
  if (songurl == "") {
    layer.alert("请确保每项不能为空！");
    return false;
  }
  if (songurl.indexOf("http") < 0) {
    layer.alert("请输入正确的内容！");
    return false;
  }
  try {
    if (songurl.indexOf("http://") >= 0) {
      var songid =
        "http://" + songurl.split("http://")[1].split(" ")[0].split("，")[0];
    } else if (songurl.indexOf("https://") >= 0) {
      var songid =
        "https://" + songurl.split("https://")[1].split(" ")[0].split("，")[0];
    }
    if (songid != $("#inputvalue").val()) layer.msg("链接转换成功！下单即可");
  } catch (e) {
    layer.alert("请输入正确的内容！");
    return false;
  }
  $("#inputvalue").val(songid);
}
function getshareid() {
  var songurl = $("#inputvalue").val();
  if (songurl == "") {
    layer.alert("请确保每项不能为空！");
    return false;
  }
  if (songurl.indexOf("http") < 0) {
    layer.alert("请输入正确的内容！");
    return false;
  }
  try {
    if (songurl.indexOf("http://") >= 0) {
      var songurl =
        "http://" + songurl.split("http://")[1].split(" ")[0].split("，")[0];
    } else if (songurl.indexOf("https://") >= 0) {
      var songurl =
        "https://" + songurl.split("https://")[1].split(" ")[0].split("，")[0];
    } else {
      throw false;
    }
    var ii = layer.load(2, { shade: [0.1, "#fff"] });
    $.ajax({
      type: "POST",
      url: "ajax.php?act=getshareid",
      data: { url: songurl, hashsalt: hashsalt },
      dataType: "json",
      success: function (data) {
        layer.close(ii);
        if (data.code == 0) {
          $("#inputvalue").val(data.songid);
          if (
            typeof data.songid2 != "undefined" &&
            $("#inputvalue2").length > 0
          )
            $("#inputvalue2").val(data.songid2);
          layer.msg("ID获取成功！下单即可");
        } else {
          layer.alert(data.msg);
          return false;
        }
      },
    });
  } catch (e) {
    layer.alert("请输入正确的内容！");
    return false;
  }
}
function getshareid2(id, songurl) {
  if (songurl == "") {
    layer.alert("请确保每项不能为空！");
    return false;
  }
  if (songurl.indexOf("http") < 0) {
    return false;
  }
  getshareid();
}
function getpddinput() {
  var result = "";
  var pddinput = $("#inputvalue").val();
  if (pddinput == "") {
    return false;
  }
  if (pddinput.indexOf("PinDuoDuo") != -1 && pddinput.indexOf("http") === -1) {
    pddinput = pddinput.replace("PinDuoDuo", "");
  }
  var pattresult =
    /[a-zA-Z0-9=_\&\?\-\/]?[a-zA-Z0-9]{16}[a-zA-Z0-9=_\&\?\-\/]?/.exec(
      pddinput
    );
  var patt_str = /τ[a-zA-Z0-9]{13}τ/.exec(pddinput);
  var pattresult1 = /(^[a-zA-Z0-9][a-zA-Z0-9]+)点+/.exec(pddinput);
  var pattresult2 = /(^[0-9]{15})/.exec(pddinput);
  var pattresult3 = /([0-9]{15}$)/.exec(pddinput);
  var pattresult4 = /[0-9]{6,20}/.exec(pddinput);
  var pattresult5 = /(http|https):\/\/[\w\.\=\_\/\-\$\&\!\?\(\)#%+:;]+/.exec(
    pddinput
  );
  var pattresult6 = /([0-9]{8})/.exec(pddinput);
  var pattresult7 =
    /[a-zA-Z0-9=_\&\?\-\/]?[a-zA-Z0-9]{15}[a-zA-Z0-9=_\&\?\-\/]?/.exec(
      pddinput
    );
  var pattresult12 = /^[a-zA-Z0-9]{16}/.exec(pddinput);

  var pattresult10 = /[\ud83a-\ud83f][\u0000-\uFFFF]/.exec(pddinput);
  var no_emoji_input = pddinput.replace(/[\ud83a-\ud83f][\u0000-\uFFFF]/g, "");
  no_emoji_input = no_emoji_input.replace(/[\ufe00-\ufe0f]/g, "");
  no_emoji_input = no_emoji_input.replace(
    /[\u0000-\uffff][\u20aa-\u20ff]/g,
    ""
  );

  var pattresult13 = /[a-zA-Z0-9]{13}/.exec(no_emoji_input);
  var pattresult14 = /[a-zA-Z0-9]{14}/.exec(no_emoji_input);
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
    result = pddinput.substring(
      pddinput.indexOf("⇥"),
      pddinput.indexOf("⇤") + 1
    );
    layer.msg("ID获取成功！提交下单即可");
  } else if (
    exec_succ(pattresult4) &&
    (pattresult4[0].length == 9 ||
      pattresult4[0].length == 13 ||
      pattresult4[0].length == 15)
  ) {
    result = pattresult4[0];
    status = true;
  } else if (
    pddinput.indexOf("口令") != -1 &&
    exec_succ(pattresult6) &&
    pattresult6.length > 1
  ) {
    result = pattresult6[1];
  } else if (
    !exec_succ(pattresult10) &&
    exec_succ(pattresult7) &&
    pattresult7[0].length == 15
  ) {
    var a = pattresult7[0].length;
    result = pattresult7[0];
  } else if (exec_succ(pattresult12)) {
    result = pattresult12[0];
  } else if (exec_succ(pattresult13) && !exec_succ(pattresult14)) {
    var password =
      "\ud83d\ude42" +
      pattresult13[0].slice(0, 6) +
      "\ud83d\ude42" +
      pattresult13[0].slice(6) +
      "\ud83d\ude42";
    result = password;
    $("#inputvalue").prop("readonly", true);
  } else {
    result = pddinput;
  }
  $("#inputvalue").val(result);
  return status;
}
function exec_succ(pattresult) {
  if (
    typeof pattresult == "object" &&
    pattresult != null &&
    pattresult.length > 0
  ) {
    return true;
  } else {
    return false;
  }
}
function getmulti(obj) {
  var num = parseInt($(obj).val());
  if (num < 1) {
    num = 1;
    $(obj).val("1");
  }

  var mult = 1;
  $("input[act='getmulti']").each(function () {
    mult = mult * parseInt($(this).val());
  });

  var i = parseInt($("#num").val());
  if (isNaN(i)) return false;
  var price = parseFloat($("#tid option:selected").attr("price"));
  var count = parseInt($("#tid option:selected").attr("count"));
  var prices = $("#tid option:selected").attr("prices");
  if (i < 1) $("#num").val(1);
  if (prices != "" || prices != "null") {
    var discount = 0;
    $.each(prices.split(","), function (index, item) {
      if (i >= parseInt(item.split("|")[0]))
        discount = parseFloat(item.split("|")[1]);
    });
    price = price - discount;
  }
  price = price * i * mult;
  count = count * i;
  if (count > 1)
    $("#need").val("￥" + price.toFixed(2) + "元 ➠ " + count + "个");
  else $("#need").val("￥" + price.toFixed(2) + "元");
}
function getDomain(dom) {
  var inputvalue = $("#" + dom).val();
  if (inputvalue == "") return false;
  inputvalue = inputvalue.toLowerCase();
  if (inputvalue.indexOf(" ") >= 0) {
    inputvalue = inputvalue.replace(/ /g, "");
  }
  if (inputvalue.indexOf("http://") == 0) {
    inputvalue = inputvalue.slice(7);
  }
  if (inputvalue.indexOf("https://") == 0) {
    inputvalue = inputvalue.slice(8);
  }
  if (inputvalue.slice(inputvalue.length - 1) == "/") {
    inputvalue = inputvalue.slice(0, inputvalue.length - 1);
  }
  $("#" + dom).val(inputvalue);
}
function checkDomain(domain) {
  if (
    domain == "" ||
    domain.indexOf(".") <= 0 ||
    domain.indexOf("*") >= 0 ||
    domain.indexOf("/") >= 0 ||
    domain.indexOf("?") >= 0 ||
    domain.length < 4
  ) {
    return false;
  }
  return true;
}
var queryOrderExecuting = false; // 防止重复执行标志位
function queryOrder(type, content, page) {
  // 防止重复执行
  if (queryOrderExecuting) {
    return;
  }
  queryOrderExecuting = true;
  
  $("#submit_query").val("Loading");
  $("#result2").hide();
  $("#list").html("");
  $.ajax({
    type: "POST",
    url: "ajax.php?act=query",
    data: { type: type, qq: content, page: page },
    dataType: "json",
    success: function (data) {
      if (data.code == 0) {
        var status;
        $.each(data.data, function (i, item) {
          if (item.status == 1)
            status = '<span class="label label-success">已完成</span>';
          else if (item.status == 2)
            status = '<span class="label label-warning">处理中</span>';
          else if (item.status == 3)
            status =
              '<span class="label label-danger">异常中</span>&nbsp;<button type="submit" class="btn btn-info btn-xs" onclick="fillOrder(' +
              item.id +
              ",'" +
              item.skey +
              "')\">补交</button>";
          else if (item.status == 4) status = "<font color=red>已退款</font>";
          else status = '<span class="label label-primary">待处理</span>';
          $("#list").append(
            "<tr orderid=" +
              item.id +
              '><td><a onclick="showOrder(' +
              item.id +
              ",'" +
              item.skey +
              '\')" title="查看订单详细" class="btn btn-info btn-xs">查看订单</a></td><td>' +
              status +
              "</td><td>" +
              item.input +
              "</td><td>" +
              item.name +
              "</td><td>" +
              item.value +
              '</td><td class="hidden-xs">' +
              item.addtime +
              "</td></tr>"
          );
          if (item.result != null) {
            if (item.status == 3) {
              $("#list").append(
                '<tr><td colspan=6><font color="red">异常原因：' +
                  item.result +
                  "</font></td></tr>"
              );
            }
          }
        });
        var addstr = "";
        if (data.islast == true)
          addstr +=
            '<button class="btn btn-primary btn-xs pull-left" onclick="queryOrder(\'' +
            data.type +
            "','" +
            data.content +
            "'," +
            (data.page - 1) +
            ')">上一页</button>';
        if (data.isnext == true)
          addstr +=
            '<button class="btn btn-primary btn-xs pull-right" onclick="queryOrder(\'' +
            data.type +
            "','" +
            data.content +
            "'," +
            (data.page + 1) +
            ')">下一页</button>';
        $("#list").append("<tr><td colspan=6>" + addstr + "</td></tr>");
        if ($(window).width() > 768 && typeof querymode === "undefined") {
          if ($("#list2").length > 0) {
            $("#list2").html($("#list").html());
          } else {
            layer.open({
              type: 1,
              shadeClose: true,
              shade: false,
              zIndex: 90,
              area: [";max-width:90%;min-width:800px", ";max-height:100%"],
              title: "查询订单",
              skin: "layui-layer-rim",
              content:
                '<div class="table-responsive"><table class="table table-vcenter table-condensed table-striped"><thead><tr><th>操作</th><th>状态</th><th>下单账号</th><th>商品名称</th><th>数量</th><th class="hidden-xs">购买时间</th></tr></thead><tbody id="list2">' +
                $("#list").html() +
                "</tbody></table></div>",
            });
          }
        } else {
          // 移除可能存在的#list2元素，避免重复显示订单
          $("#list2").remove();
          $("#result2").slideDown();
        }
        if ($_GET["buyok"] && !window.__orderDetailShown) {
          // 支付成功后的订单详情仅弹出一次，避免反复查询时重复弹出
          window.__orderDetailShown = true;
          showOrder(data.data[0].id, data.data[0].skey);
        }
      } else {
        layer.alert(data.msg);
      }
      $("#submit_query").val("立即查询");
      // 重置执行标志位
      queryOrderExecuting = false;
    },
    error: function() {
      $("#submit_query").val("立即查询");
      layer.alert("查询失败，请重试");
      // 重置执行标志位
      queryOrderExecuting = false;
    }
  });
}
function showOrder(id, skey) {
  // 防重：同一订单的详情窗口已打开时不重复弹出（关闭后可再次打开）
  if (window.__orderDetailLock === id) return;
  window.__orderDetailLock = id;
  var ii = layer.load(2, { shade: [0.1, "#fff"] });
  var status = [
    '<span class="label label-primary">待处理</span>',
    '<span class="label label-success">✅已完成</span>',
    '<span class="label label-warning">⚡️处理中 (耐心等待哦~)</span>',
    '<span class="label label-danger">❌订单异常</span>',
    "<font color=red>已退款（在网站后台）</font>",
  ];

  $.ajax({
    type: "POST",
    url: "ajax.php?act=order",
    data: { id: id, skey: skey },
    dataType: "json",
    success: function (data) {
      layer.close(ii);
      if (data.code == 0) {
        // 获取状态对应的CSS类
        var statusColor = "#666";
        if (data.status == 1) statusColor = "#06d6a0";
        else if (data.status == 2) statusColor = "#3482ff";
        else if (data.status == 3) statusColor = "#ff3b30";

        var item =
          '<div class="order-modal-content" style="max-height:70vh; overflow-y:auto; padding:0 4px;">';
        item += "<style>";
        // 隐藏所有滚动条
        item += ".order-modal-content::-webkit-scrollbar { display: none; }";
        item +=
          ".order-modal-content { -ms-overflow-style: none; scrollbar-width: none; }";
        item +=
          ".order-table { width:100%; border-collapse:collapse; border-radius:6px; margin-bottom:12px; background:#fff; }";
        item +=
          ".order-table td { padding:14px 12px; border-bottom:1px solid #f0f0f0; vertical-align:middle; }";
        item += ".order-table tr:last-child td { border-bottom:none; }";
        item +=
          ".order-label { width:90px; color:#666; font-weight:500; white-space:nowrap; font-size:14px; }";
        item += ".order-value { color:#333; font-size:14px; }";
        item +=
          ".copy-btn { padding:4px 10px; background:#EAF2FF; color:#3482FF; border-radius:6px; cursor:pointer; transition:all 0.3s; border:1px solid rgba(52,130,255,0.3); font-size:12px; font-weight:500; margin-left:8px; display:inline-flex; align-items:center; }";
        item += ".copy-btn:hover { background:#3482FF; color:white; }";
        item +=
          ".btn-small { padding:6px 12px; font-size:13px; border-radius:6px; margin-right:8px; display:inline-block; }";
        item += "</style>";

        item += '<table class="order-table">';

        // 订单基本信息
        item +=
          '<tr><td class="order-label">订单编号</td><td class="order-value" style="display:flex; align-items:center;">';
        item +=
          '<span style="font-family:monospace; font-size:13px;">' +
          id +
          "</span>";
        item +=
          '<div class="copy-btn" onclick="copyText(\'' +
          id +
          '\')"><i class="fa fa-copy" style="margin-right:4px;"></i>复制</div>';
        item += "</td></tr>";

        item +=
          '<tr><td class="order-label">商品名称</td><td class="order-value" style="font-weight:500;">' +
          data.name +
          "</td></tr>";

        item +=
          '<tr><td class="order-label">付款金额</td><td class="order-value" style="color:#ff6b6b; font-weight:600;">' +
          data.money +
          "元</td></tr>";

        item +=
          '<tr><td class="order-label">购买时间</td><td class="order-value">' +
          data.date +
          "</td></tr>";

        item +=
          '<tr><td class="order-label">下单信息</td><td class="order-value">' +
          data.inputs +
          "</td></tr>";

        item +=
          '<tr><td class="order-label">订单状态</td><td class="order-value"><span style="color:' +
          statusColor +
          '; font-weight:500;">' +
          status[data.status] +
          "</span></td></tr>";

        // 优惠券：用了券显示券名与抵扣额；没用则提示未使用
        if (data.coupon_name) {
          var cm = parseFloat(data.coupon_money || 0);
          var co = parseFloat(data.coupon_origin || 0);
          item +=
            '<tr><td class="order-label">优惠券</td><td class="order-value">' +
            '<b>' + data.coupon_name + '</b>　已抵扣 <font color="red">￥' + cm.toFixed(2) + '</font>' +
            (co > 0 ? '<span style="color:#999;font-size:12px;">（原价 ￥' + co.toFixed(2) + '）</span>' : '') +
            '</td></tr>';
        } else {
          item +=
            '<tr><td class="order-label">优惠券</td><td class="order-value">' +
            '<span style="color:#999;">未使用优惠券</span></td></tr>';
        }

        // 发券赠送：本单满足了某条自动发放规则才显示，没满足就不显示这一行
        if (data.auto_sent && data.auto_sent.length) {
          var sentHtml = '';
          for (var si = 0; si < data.auto_sent.length; si++) {
            var it = data.auto_sent[si];
            sentHtml +=
              '<div style="margin-bottom:4px;"> 已满足「<b>' + (it.rule_text || '') + '</b>」，自动发放优惠券' +
              (it.name ? '：<b>' + it.name + '</b>' : '') +
              '<span style="color:#999;font-size:12px;">（已放入「我的优惠券」）</span></div>';
          }
          item +=
            '<tr><td class="order-label">发券赠送</td><td class="order-value">' +
            sentHtml + '</td></tr>';
        }

        var orderOps = "";
        if (data.complain) {
          orderOps +=
            '<a href="./user/workorder.php?my=add&orderid=' +
            id +
            "&skey=" +
            skey +
            '" target="_blank" onclick="return checklogin(' +
            data.islogin +
            ')" class="btn btn-default btn-small" style="background:white; color:#3482FF; border:1px solid rgba(52,130,255,0.3);">申请售后</a>';
        }
        if (
          data.selfrefund == 1 &&
          data.islogin == 1 &&
          (data.status == 0 || data.status == 3)
        ) {
          orderOps +=
            '<a onclick="return apply_refund(' +
            id +
            ",'" +
            skey +
            "'," +
            Number(data.money || 0) +
            ')" class="btn btn-danger btn-small" style="background:#ff6b6b; color:white; border:none;">申请退款</a>';
        }
        if (orderOps !== "") {
          item +=
            '<tr><td class="order-label">操作订单</td><td class="order-value">' +
            orderOps +
            "</td></tr>";
        }

        item += "</table>";

        // 订单实际情况或卡密信息
        // 优先显示卡密信息（如果有）
        if (data.kminfo) {
          item +=
            '<div style="color:#3482FF; font-weight:600; margin:10px 0 8px 0; padding-bottom:6px; border-bottom:2px solid #EAF2FF; font-size:14px;">卡密信息</div>';
          item +=
            '<div style="padding:12px; background:#f8f9fa; border-radius:6px; border:1px dashed #e0e0e0; font-family:monospace; line-height:1.6; font-size:13px; display:flex; justify-content:space-between; align-items:flex-start;">';
          item += '<span id="kminfo_content">' + data.kminfo + '</span>';
          item += '<button class="copy-btn" onclick="copyHtmlContent(\'kminfo_content\')"><i class="fa fa-copy" style="margin-right:4px;"></i>复制</button>';
          item += "</div>";
        }
        
        // 显示订单实时状态（如果有，且数量大于100或者是div对接商品）
        if (data.list && typeof data.list === "object") {
          // 检查是否需要显示订单实时状态
          var showRealTimeStatus = false;
          if (
            typeof data.list.order_state !== "undefined" &&
            data.list.order_state &&
            typeof data.list.now_num !== "undefined"
          ) {
            // 检查默认数量是否高于100
            var defaultNum = parseInt(data.list.start_num) || 0;
            if (defaultNum > 100) {
              showRealTimeStatus = true;
            }
          } else {
            // 检查是否有数量相关的字段，并且值大于100
            var hasLargeNum = false;
            $.each(data.list, function (i, v) {
              if ((i.includes('num') || i.includes('数量')) && parseInt(v) > 100) {
                hasLargeNum = true;
                return false;
              }
            });
            if (hasLargeNum) {
              showRealTimeStatus = true;
            }
          }
          
          // 只有当需要显示实时状态时才显示
          if (showRealTimeStatus) {
            item +=
              '<div style="color:#3482FF; font-weight:600; margin:10px 0 8px 0; padding-bottom:6px; border-bottom:2px solid #EAF2FF; font-size:14px;">订单实时状态</div>';
            item += '<table class="order-table">';

            if (
              typeof data.list.order_state !== "undefined" &&
              data.list.order_state
            ) {
              // 显示详细的实时状态信息
              if (typeof data.list.num !== "undefined") {
                item +=
                  '<tr><td class="order-label" style="width:80px;">下单数量</td><td class="order-value">' +
                  data.list.num +
                  "</td></tr>";
              }
              if (typeof data.list.start_num !== "undefined") {
                item +=
                  '<tr><td class="order-label">初始数量</td><td class="order-value">' +
                  data.list.start_num +
                  "</td></tr>";
              }
              if (typeof data.list.now_num !== "undefined") {
                item +=
                  '<tr><td class="order-label">当前数量</td><td class="order-value">' +
                  data.list.now_num +
                  "</td></tr>";
              }
              if (typeof data.list.add_time !== "undefined") {
                item +=
                  '<tr><td class="order-label">下单时间</td><td class="order-value">' +
                  formatTimestamp(data.list.add_time) +
                  "</td></tr>";
              }
              item +=
                '<tr><td class="order-label">订单状态</td><td class="order-value" style="color:#3482FF; font-weight:500;">' +
                data.list.order_state +
                "</td></tr>";
              if (typeof data.list.result !== "undefined" && data.list.result) {
                item +=
                  '<tr><td class="order-label">异常信息</td><td class="order-value" style="color:#ff9500;">' +
                  data.list.result +
                  "</td></tr>";
              }
            } else {
              $.each(data.list, function (i, v) {
                item +=
                  '<tr><td class="order-label" style="width:80px;">' +
                  i +
                  '</td><td class="order-value">' +
                  v +
                  "</td></tr>";
              });
            }
            item += "</table>";
          }
        } else if (data.result && !data.kminfo) {
          // 只有在没有卡密信息的情况下才显示处理结果
          item +=
            '<div style="color:#3482FF; font-weight:600; margin:10px 0 8px 0; padding-bottom:6px; border-bottom:2px solid #EAF2FF; font-size:14px;">处理结果</div>';
          item +=
            '<div style="padding:12px; background:#e7f7ef; border-radius:6px; color:#06d6a0; border:1px solid #c5eedb; font-size:14px; display:flex; justify-content:space-between; align-items:flex-start;">';
          item += '<span id="result_content">' + data.result + '</span>';
          item += '<button class="copy-btn" style="background:#fff; color:#06d6a0; border-color:#06d6a0;" onclick="copyHtmlContent(\'result_content\')"><i class="fa fa-copy" style="margin-right:4px;"></i>复制</button>';
          item += "</div>";
        }
       if (data.desc) {
                    item += '<tr><td colspan="6" style="text-align:center" class="orderTitle"><b>商品简介</b></td><tr><td colspan="6" class="orderContent">' + data.desc + '</td></tr>';
                }
                item += '</table>';
        item += "</div>"; // 关闭order-modal-content

        var area = [$(window).width() > 500 ? "800px" : "100%", "auto"];
        layer.open({
          type: 1,
          area: area,
          title:
            '<span style="color:#3482FF; font-weight:600;"><i class="fa fa-file-text-o"></i> 订单详情（截图保存）</span>',
          skin: "layui-layer-rim",
          zIndex: 2001,
          content: item,
          closeBtn: 1,
          shadeClose: true, // 点击屏幕外部关闭弹窗
          success: function (layero) {
            // 设置弹窗圆角
            $(layero).css({
              "border-radius": "16px",
              overflow: "hidden",
            });

            // 隐藏弹窗的所有滚动条
            $(layero).find(".layui-layer-content").css({
              overflow: "hidden",
              padding: "15px",
            });

            // 设置弹窗内部边距
            $(layero).find(".layui-layer-content").css("padding", "0px 18px");

            // 确保内容区域也没有滚动条
            $(layero)
              .find(".order-modal-content")
              .parent()
              .css("overflow", "hidden");
          },
          end: function () {
            // 弹窗关闭后解除防重锁，允许再次查看同一订单
            if (window.__orderDetailLock === id) window.__orderDetailLock = null;
          },
        });
      } else {
        layer.alert(data.msg, { icon: 2 });
      }
    },
  });
}
function copyText(text) {
  var input = document.createElement("textarea");
  input.value = text;
  document.body.appendChild(input);
  input.select();
  document.execCommand("Copy");
  document.body.removeChild(input);
  layer.msg("复制成功");
}

// 复制HTML内容（将br转换为换行符）
function copyHtmlContent(elementId) {
  var element = document.getElementById(elementId);
  if (!element) {
    layer.msg("复制失败，内容不存在", {icon: 2});
    return;
  }
  // 获取HTML内容并转换为纯文本
  var htmlContent = element.innerHTML;
  var plainText = htmlContent.replace(/<br\s*\/?>/gi, '\n').replace(/<[^>]+>/g, '');
  // 创建临时textarea
  var input = document.createElement("textarea");
  input.value = plainText;
  input.style.position = "fixed";
  input.style.opacity = "0";
  document.body.appendChild(input);
  input.select();
  try {
    document.execCommand("Copy");
    layer.msg("复制成功", {icon: 1});
  } catch (e) {
    layer.msg("复制失败，请手动复制", {icon: 2});
  }
  document.body.removeChild(input);
}

function formatTimestamp(timestamp) {
  if (!timestamp) return '';
  
  var time = parseInt(timestamp);
  if (isNaN(time)) return timestamp;
  
  var date = new Date(time * 1000);
  if (isNaN(date.getTime())) return timestamp;
  
  var year = date.getFullYear();
  var month = String(date.getMonth() + 1).padStart(2, '0');
  var day = String(date.getDate()).padStart(2, '0');
  var hours = String(date.getHours()).padStart(2, '0');
  var minutes = String(date.getMinutes()).padStart(2, '0');
  var seconds = String(date.getSeconds()).padStart(2, '0');
  
  return year + '-' + month + '-' + day + ' ' + hours + ':' + minutes + ':' + seconds;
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
            var base = 'ajax.php';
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
  captchaObj.appendTo("#captcha");
  captchaObj
    .onReady(function () {
      $("#captcha_wait").hide();
    })
    .onSuccess(function () {
      var result = captchaObj.getValidate();
      if (!result) {
        return alert("请完成验证");
      }
      var ii = layer.load(2, { shade: [0.1, "#fff"] });
      $.ajax({
        type: "POST",
        url: "ajax.php?act=pay",
        data: {
          tid: $("#tid").val(),
          inputvalue: $("#inputvalue").val(),
          inputvalue2: $("#inputvalue2").val(),
          inputvalue3: $("#inputvalue3").val(),
          inputvalue4: $("#inputvalue4").val(),
          inputvalue5: $("#inputvalue5").val(),
          num: $("#num").val(),
          hashsalt: hashsalt,
          geetest_challenge: result.geetest_challenge,
          geetest_validate: result.geetest_validate,
          geetest_seccode: result.geetest_seccode,
        },
        dataType: "json",
        success: function (data) {
          layer.close(ii);
          if (data.code >= 0) {
            $("#alert_frame").hide();
            alert("领取成功！");
            window.location.href = "?buyok=1";
          } else {
            layer.alert(data.msg);
            captchaObj.reset();
          }
        },
      });
    });
};
var handlerEmbed2 = function (token) {
  if (!token) {
    return alert("请完成验证");
  }
  var ii = layer.load(2, { shade: [0.1, "#fff"] });
  $.ajax({
    type: "POST",
    url: "ajax.php?act=pay",
    data: {
      tid: $("#tid").val(),
      inputvalue: $("#inputvalue").val(),
      inputvalue2: $("#inputvalue2").val(),
      inputvalue3: $("#inputvalue3").val(),
      inputvalue4: $("#inputvalue4").val(),
      inputvalue5: $("#inputvalue5").val(),
      num: $("#num").val(),
      hashsalt: hashsalt,
      token: token,
    },
    dataType: "json",
    success: function (data) {
      layer.close(ii);
      if (data.code >= 0) {
        $("#alert_frame").hide();
        alert("领取成功！");
        window.location.href = "?buyok=1";
      } else {
        layer.alert(data.msg);
      }
    },
  });
};
var handlerEmbed3 = function (vaptchaObj) {
  vaptchaObj.render();
  $("#captcha_text").hide();
  vaptchaObj.listen("pass", function () {
    var token = vaptchaObj.getToken();
    if (!token) {
      return alert("请完成验证");
    }
    var ii = layer.load(2, { shade: [0.1, "#fff"] });
    $.ajax({
      type: "POST",
      url: "ajax.php?act=pay",
      data: {
        tid: $("#tid").val(),
        inputvalue: $("#inputvalue").val(),
        inputvalue2: $("#inputvalue2").val(),
        inputvalue3: $("#inputvalue3").val(),
        inputvalue4: $("#inputvalue4").val(),
        inputvalue5: $("#inputvalue5").val(),
        num: $("#num").val(),
        hashsalt: hashsalt,
        token: token,
      },
      dataType: "json",
      success: function (data) {
        layer.close(ii);
        if (data.code >= 0) {
          $("#alert_frame").hide();
          alert("领取成功！");
          window.location.href = "?buyok=1";
        } else {
          layer.alert(data.msg);
          vaptchaObj.reset();
        }
      },
    });
  });
};
function toTool(cid, tid) {
  history.replaceState({}, null, "./?cid=" + cid + "&tid=" + tid);
  $("#recommend").modal("hide");
  $_GET["tid"] = tid;
  $_GET["cid"] = cid;
  $("#cid").val(cid);
  $("#cid").change();
  $("#goodType").hide("normal");
  $("#goodTypeContent").show("normal");
}
function dopay(type, orderid) {
  if (type == "rmb") {
    var ii = layer.msg("正在提交订单请稍候...", {
      icon: 16,
      shade: 0.5,
      time: 15000,
    });
    $.ajax({
      type: "POST",
      url: "ajax.php?act=payrmb",
      data: { orderid: orderid },
      dataType: "json",
      success: function (data) {
        layer.close(ii);
        if (data.code == 1) {
          // 移除alert弹窗，直接跳转，避免部分浏览器崩溃
          window.location.href = "?buyok=1";
        } else if (data.code == -2) {
          // 移除alert弹窗，直接跳转，避免部分浏览器崩溃
          window.location.href = "?buyok=1";
        } else if (data.code == -3) {
          var confirmobj = layer.confirm(
            "你的余额不足，请充值！",
            {
              btn: ["立即充值", "取消"],
            },
            function () {
              window.location.href = "./user/recharge.php";
            },
            function () {
              layer.close(confirmobj);
            }
          );
        } else if (data.code == -4) {
          var confirmobj = layer.confirm(
            "你还未登录，是否现在登录？",
            {
              btn: ["登录", "注册", "取消"],
            },
            function () {
              window.location.href = "./user/login.php";
            },
            function () {
              window.location.href = "./user/reg.php";
            },
            function () {
              layer.close(confirmobj);
            }
          );
        } else {
          layer.alert(data.msg);
        }
      },
    });
  } else {
    window.location.href =
      "other/submit.php?type=" + type + "&orderid=" + orderid;
  }
}
function cancel(orderid) {
  layer.closeAll();
  $.ajax({
    type: "POST",
    url: "ajax.php?act=cancel",
    data: { orderid: orderid, hashsalt: hashsalt },
    dataType: "json",
    async: true,
    success: function (data) {
      if (data.code == 0) {
      } else {
        layer.msg(data.msg);
        window.location.reload();
      }
    },
    error: function (data) {
      window.location.reload();
    },
  });
}
function checkInput() {
  if ($("#inputname").attr("gettype") == "shareid") {
    if (
      $("#inputvalue").val() != "" &&
      $("#inputvalue").val().indexOf("http") >= 0
    ) {
      getshareid();
    }
  } else if ($("#inputname").attr("gettype") == "shareurl") {
    if (
      $("#inputvalue").val() != "" &&
      $("#inputvalue").val().indexOf("http") >= 0
    ) {
      getsharelink();
    }
  } else if ($("#inputname").attr("gettype") == "pinduoduo") {
    if ($("#inputvalue").val() != "") {
      getpddinput();
    }
  } else if ($("#inputname").attr("gettype") == "domain") {
    if ($("#inputvalue").val() != "") {
      getDomain("inputvalue");
    }
  }
}
function getCity(inputid, fid, i) {
  i = i || 0;
  fid = fid || 0;
  if (i == 0) {
    var options =
      '<select class="form-control" id="biaozhi_' +
      (i + 1) +
      '" onchange="getCity(\'' +
      inputid +
      "',this.value," +
      (i + 1) +
      ')">';
    options += "<option>请选择地址</option>";
    $.each(
      "\u5317\u4eac|1|72|1,\u4e0a\u6d77|2|78|1,\u5929\u6d25|3|51035|1,\u91cd\u5e86|4|113|1,\u6cb3\u5317|5|142,\u5c71\u897f|6|303,\u6cb3\u5357|7|412,\u8fbd\u5b81|8|560,\u5409\u6797|9|639,\u9ed1\u9f99\u6c5f|10|698,\u5185\u8499\u53e4|11|799,\u6c5f\u82cf|12|904,\u5c71\u4e1c|13|1000,\u5b89\u5fbd|14|1116,\u6d59\u6c5f|15|1158,\u798f\u5efa|16|1303,\u6e56\u5317|17|1381,\u6e56\u5357|18|1482,\u5e7f\u4e1c|19|1601,\u5e7f\u897f|20|1715,\u6c5f\u897f|21|1827,\u56db\u5ddd|22|1930,\u6d77\u5357|23|2121,\u8d35\u5dde|24|2144,\u4e91\u5357|25|2235,\u897f\u85cf|26|2951,\u9655\u897f|27|2376,\u7518\u8083|28|2487,\u9752\u6d77|29|2580,\u5b81\u590f|30|2628,\u65b0\u7586|31|2652,\u6e2f\u6fb3|52993|52994,\u53f0\u6e7e|32|2768,\u9493\u9c7c\u5c9b|84|84".split(
        ","
      ),
      function (a, c) {
        (c = c.split("|")),
          (options += '<option value="' + c[1] + '">' + c[0] + "</option>");
      }
    );
    options += "</select>";
    layer.alert(
      '<div id="layer_button">' + options + "</div>",
      function (index) {
        var con = "";
        $("#layer_button select").each(function () {
          con += $(this.options[this.selectedIndex]).text();
        });
        if ($("#more_dizhi").length > 0) con += $("#more_dizhi").val();
        if (con.length < 7) return layer.alert("请选择完整的收货地址！");
        $("#" + inputid)
          .val(con)
          .show();
        $("#button_" + inputid).hide();
        layer.close(index);
      }
    );
  } else {
    $.ajax({
      type: "get",
      url: "https://fts.jd.com/area/get?fid=" + fid,
      dataType: "jsonp",
      success: function (data) {
        if (data.length < 1) {
          if (
            $("#layer_button")
              .html()
              .indexOf(
                "getCity('" + inputid + "',this.value," + (i + 1) + ")"
              ) != -1
          ) {
            $("#biaozhi_" + (i + 1)).remove();
          }
          if ($("#more_dizhi").length > 0) {
          } else
            $("#layer_button").append(
              '<input class="form-control" id="more_dizhi" placeholder="详细地址(村、门牌号)">'
            );
          return false;
        }
        var options =
          '<select class="form-control" id="biaozhi_' +
          (i + 1) +
          '" onchange="getCity(\'' +
          inputid +
          "',this.value," +
          (i + 1) +
          ')">';
        options += "<option>请选择地址</option>";
        $.each(data, function (index, res) {
          options += '<option value="' + res.id + '">' + res.name + "</option>";
        });
        options += "</select>";
        if (
          $("#layer_button")
            .html()
            .indexOf("getCity('" + inputid + "',this.value," + (i + 1) + ")") !=
          -1
        ) {
          $("#more_dizhi").remove();
          $("#biaozhi_" + (i + 1)).html(options);
        } else {
          $("#layer_button").append(options);
        }
      },
    });
  }
}
function checklogin(islogin) {
  if (islogin == 1) {
    return true;
  } else {
    var confirmobj = layer.confirm(
      "为方便反馈处理结果，投诉订单前请先登录网站！",
      {
        btn: ["登录", "注册", "取消"],
      },
      function () {
        window.location.href = "./user/login.php";
      },
      function () {
        window.location.href = "./user/reg.php";
      },
      function () {
        layer.close(confirmobj);
      }
    );
    return false;
  }
}
function openCart() {
  window.location.href = "./?mod=cart";
}
var audio_init = {
  changeClass: function (target, id) {
    var className = $(target).attr("class");
    var ids = document.getElementById(id);
    className == "on"
      ? $(target).removeClass("on").addClass("off")
      : $(target).removeClass("off").addClass("on");
    className == "on" ? ids.pause() : ids.play();
  },
  play: function () {
    document.getElementById("media").play();
  },
};
$(document).ready(function () {
  // 二级分类点击事件
  $(".goodTypeChange").click(function () {
    var id = $(this).data("id");
    var img = $(this).data("img");
    var notice = $(this).data("notice");
    
    // 如果有提示语，显示弹窗
    if(notice && notice.trim() != '') {
      layer.alert(notice, {
        title: '温馨提示',
        icon: 0,
        btn: ['我知道了']
      });
    }
    
    history.replaceState({}, null, "./?cid=" + id);
    $("#cid").val(id);
    $("#cid").change();
    $("#goodType").hide("normal");
    $("#goodTypeContent").show("normal");
  });
  $(".nav-tabs,.backType").click(function () {
    history.replaceState({}, null, "./");
    $("#goodType").show("normal");
    $("#goodTypeContent").hide("normal");
  });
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
    if (kw == "") {
      layer.msg("请先输入要搜索的内容", { time: 500 });
      return;
    }
    var ii = layer.load(2, { shade: [0.1, "#fff"] });
    $("#tid").empty();
    $("#tid").append('<option value="0">请选择商品</option>');
    $.ajax({
      type: "POST",
      url: "ajax.php?act=gettool",
      data: { kw: kw },
      dataType: "json",
      success: function (data) {
        layer.close(ii);
        if (data.code == 0) {
          var num = 0;
          $.each(data.data, function (i, res) {
            $("#tid").append(
              '<option value="' +
                res.tid +
                '" cid="' +
                res.cid +
                '" price="' +
                res.price +
                '" desc="' +
                escape(res.desc) +
                '" alert="' +
                escape(res.alert) +
                '" inputname="' +
                res.input +
                '" inputsname="' +
                res.inputs +
                '" multi="' +
                res.multi +
                '" isfaka="' +
                res.isfaka +
                '" count="' +
                res.value +
                '" close="' +
                res.close +
                '" prices="' +
                res.prices +
                '" max="' +
                res.max +
                '" min="' +
                res.min +
                '" stock="' +
                res.stock +
                '" goods_sid="' +
                res.goods_sid +
                '">' +
                res.name +
                "</option>"
            );
            num++;
          });
          $("#tid").val(0);
          getPoint();
          if (num == 0 && cid != 0)
            layer.msg('<option value="0">没有搜索到相关商品</option>', {
              icon: 2,
              time: 500,
            });
          else
            layer.msg("成功搜索到" + num + "个商品", { icon: 1, time: 1000 });
        } else {
          layer.alert(data.msg);
        }
      },
      error: function (data) {
        layer.msg("加载失败，请刷新重试");
        return false;
      },
    });
  });
  $("#cid").change(function () {
    var cid = $(this).val();
    if (cid > 0) history.replaceState({}, null, "./?cid=" + cid);
    var ii = layer.load(2, { shade: [0.1, "#fff"] });
    $("#tid").empty();
    $("#tid").append('<option value="0">请选择商品</option>');
    $.ajax({
      type: "GET",
      url: "ajax.php?act=gettool&cid=" + cid + "&info=1",
      dataType: "json",
      success: function (data) {
        layer.close(ii);
        $("#tid").empty();
        $("#tid").append('<option value="0">请选择商品</option>');
        if (data.code == 0) {
          if (data.info != null) {
            $("#className").html(data.info.name);
            $("#classImg").attr("src", data.info.shopimg);
          }
          var num = 0;
          $.each(data.data, function (i, res) {
            $("#tid").append(
              '<option value="' +
                res.tid +
                '" cid="' +
                res.cid +
                '" price="' +
                res.price +
                '" desc="' +
                escape(res.desc) +
                '" alert="' +
                escape(res.alert) +
                '" inputname="' +
                res.input +
                '" inputsname="' +
                res.inputs +
                '" multi="' +
                res.multi +
                '" isfaka="' +
                res.isfaka +
                '" count="' +
                res.value +
                '" close="' +
                res.close +
                '" prices="' +
                res.prices +
                '" max="' +
                res.max +
                '" min="' +
                res.min +
                '" stock="' +
                res.stock +
                '" goods_sid="' +
                res.goods_sid +
                '">' +
                res.name +
                "</option>"
            );
            num++;
          });
          if ($_GET["tid"] && $_GET["cid"] == cid) {
            var tid = parseInt($_GET["tid"]);
            $("#tid").val(tid);
          } else {
            $("#tid").val(0);
          }
          getPoint();
          if (num == 0 && cid != 0)
            $("#tid").html('<option value="0">该分类下没有商品</option>');
        } else {
          layer.alert(data.msg);
        }
      },
      error: function (data) {
        layer.msg("加载失败，请刷新重试");
        return false;
      },
    });
  });
  $("#submit_buy").click(function () {
    var tid = $("#tid").val();
    if (tid == 0) {
      layer.alert("请选择商品！");
      return false;
    }
    var inputvalue = $("#inputvalue").val();
    if (inputvalue == "" || tid == "") {
      layer.alert("请确保每项不能为空！");
      return false;
    }
    if (
      $("#inputvalue2").val() == "" ||
      $("#inputvalue3").val() == "" ||
      $("#inputvalue4").val() == "" ||
      $("#inputvalue5").val() == ""
    ) {
      layer.alert("请确保每项不能为空！");
      return false;
    }
    if (
      ($("#inputname").html() == "下单ＱＱ" ||
        $("#inputname").html() == "ＱＱ账号" ||
        $("#inputname").html() == "QQ账号") &&
      (inputvalue.length < 5 || inputvalue.length > 11 || isNaN(inputvalue))
    ) {
      layer.alert("请输入正确的QQ号！");
      return false;
    }
    var reg = /^([a-zA-Z0-9_-])+@([a-zA-Z0-9_-])+(.[a-zA-Z0-9_-])+/;
    if ($("#inputname").html() == "你的邮箱" && !reg.test(inputvalue)) {
      layer.alert("邮箱格式不正确！");
      return false;
    }
    reg = /^[1][0-9]{10}$/;
    if ($("#inputname").html() == "手机号码" && !reg.test(inputvalue)) {
      layer.alert("手机号码格式不正确！");
      return false;
    }
    if (
      $("#inputname2").html() == "说说ID" ||
      $("#inputname2").html() == "说说ＩＤ"
    ) {
      if ($("#inputvalue2").val().length != 24) {
        layer.alert("说说必须是原创说说！");
        return false;
      }
    }
    checkInput();
    if (
      $("#inputname").html() == "抖音作品ID" ||
      $("#inputname").html() == "火山作品ID" ||
      $("#inputname").html() == "火山直播ID"
    ) {
      if ($("#inputvalue").val().length != 19) {
        layer.alert("您输入的作品ID有误！");
        return false;
      }
    }
    if ($("#inputname2").html() == "抖音评论ID") {
      if ($("#inputvalue2").val().length != 19) {
        layer.alert("您输入的评论ID有误！请点击自动获取手动选择评论！");
        return false;
      }
    }
    if ($("#inputname").attr("gettype") == "shareurl") {
      if (
        $("#inputvalue").val().indexOf("http://") == -1 &&
        $("#inputvalue").val().indexOf("https://") == -1
      ) {
        layer.alert("您输入的链接有误！请重新输入！");
        return false;
      }
    }
    if ($("#inputname").attr("gettype") == "domain") {
      if (!checkDomain($("#inputvalue").val())) {
        $("#inputvalue").focus();
        layer.alert("您输入的域名格式不正确！");
        return false;
      }
    }
    if ($("#inputname2").attr("gettype") == "domain") {
      if (!checkDomain($("#inputvalue2").val())) {
        layer.alert("您输入的域名格式不正确！");
        return false;
      }
    }
    var ii = layer.load(2, { shade: [0.1, "#fff"] });
    $.ajax({
      type: "POST",
      url: "ajax.php?act=pay",
      data: {
        tid: tid,
        inputvalue: $("#inputvalue").val(),
        inputvalue2: $("#inputvalue2").val(),
        inputvalue3: $("#inputvalue3").val(),
        inputvalue4: $("#inputvalue4").val(),
        inputvalue5: $("#inputvalue5").val(),
        num: $("#num").val(),
        hashsalt: hashsalt,
        coupon_id: ($("#coupon_id").val() || 0),
        seckill_id: (($("#tid").find("option:selected").attr("seckill_id")) || 0),
      },
      dataType: "json",
      success: function (data) {
        layer.close(ii);
        if (data.code == 0) {
          if ($("#inputname").html() == "你的邮箱") {
            $.cookie("email", inputvalue);
          }
          var paymsg = "";

          // 先添加样式覆盖layer的默认样式
          $("head").append(
            '<style id="payment-layer-fix">.layui-layer-page .layui-layer-content{padding:0!important;overflow:hidden!important;scrollbar-width:none!important;-ms-overflow-style:none!important}.layui-layer-page .layui-layer-content::-webkit-scrollbar{display:none!important}</style>'
          );

          layer.open({
            type: 1, // 明确指定类型
            title: false,
            closeBtn: 0,
            shadeClose: true,
            shade: 0.5,
            area: ["90%", "auto"], // 自适应宽度
            maxWidth: 400, // 最大宽度
            offset: "auto", // 居中显示
            move: ".order-header", // 可拖动区域
            skin: "payment-layer-custom",
            content: `
<div class="order-success-container">
<style>
    .payment-layer-custom {
      position: fixed !important;
      top: 50% !important;
      left: 50% !important;
      transform: translate(-50%, -50%) !important;
      bottom: auto !important;
      right: auto !important;
      margin: 0 !important;
      max-width: 400px !important;
      width: 90% !important;
      background: #fff !important;
      border-radius: 14px !important;
      box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15) !important;
      padding: 20px !important;
      max-height: 85vh !important;
      overflow-y: auto !important;
      scrollbar-width: none !important;
      -ms-overflow-style: none !important;
      pointer-events: auto !important;
      user-select: none !important;
      resize: none !important;
    }
    
    .layui-layer {
      position: fixed !important;
      top: 50% !important;
      left: 50% !important;
      transform: translate(-50%, -50%) !important;
      margin: 0 !important;
      pointer-events: auto !important;
      resize: none !important;
      -webkit-user-drag: none !important;
      user-drag: none !important;
    }
    
    .layui-layer-shade {
      pointer-events: auto !important;
    }
    
    .payment-layer-custom::-webkit-scrollbar {
      display: none !important;
    }
    
    @media (min-width: 768px) {
      .payment-layer-custom {
        padding: 24px !important;
      }
    }
    
    .order-header {
      text-align: center;
      padding: 8px 0 16px;
      margin-bottom: 10px;
    }
    
    .success-icon {
      color: #52c41a;
      font-size: 40px;
      margin-bottom: 8px;
      display: block;
    }
    
    .order-title {
      font-size: 16px;
      color: #333;
      font-weight: 500;
      margin: 0 0 12px 0;
    }
    
    .order-amount {
      font-size: 28px;
      color: #1677ff;
      font-weight: 600;
      margin: 0;
    }
    
    /* 金额响应式 */
    @media (max-width: 360px) {
      .order-amount {
        font-size: 24px;
      }
    }
    
    .payment-options {
      display: flex;
      flex-direction: column;
      gap: 10px;
      margin: 20px 0;
    }
    
    .payment-btn {
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 14px 16px;
      border-radius: 10px;
      border: none;
      color: white;
      /* 兜底配色：未预设的自定义支付方式也能正常显示 */
      background: #5b8ff9;
      font-size: 15px;
      font-weight: 500;
      transition: all 0.2s;
      width: 100%;
      cursor: pointer;
    }
    
    .payment-btn:active {
      transform: translateY(1px);
      opacity: 0.9;
    }
    
    .alipay-btn { 
      background: #4096ff;
    }
    
    .wechat-btn { 
      background: #07c160;
    }
    
    .qqpay-btn { 
      background: #12b7f5;
    }
    
    .balance-btn { 
      background: #597ef7;
    }
    

    /* 各支付方式按钮配色：按后台配置的支付方式自动匹配 */
    .pay-btn-alipay { background: #4096ff; }
    .pay-btn-wxpay { background: #07c160; }
    .pay-btn-qqpay { background: #12b7f5; }
    .pay-btn-bank { background: #e02020; }
    .pay-btn-jdpay { background: #e1251b; }
    .pay-btn-douyinpay { background: #161823; }
    .pay-btn-usdt, .pay-btn-usdt_pay { background: #26a17b; }
    .pay-btn-paypal { background: #003087; }
    .payment-logo {
      width: 22px;
      height: 22px;
      margin-right: 10px;
      flex-shrink: 0;
    }
    
    .balance-remain {
      margin-left: 6px;
      font-size: 13px;
      opacity: 0.9;
    }
    
    .custom-paymsg {
      margin-top: 8px;
      font-size: 13px;
      line-height: 1.5;
    }
    
    .cancel-order-btn {
      width: 100%;
      padding: 12px;
      background: #f5f5f5;
      border: none;
      border-radius: 10px;
      color: #666;
      font-size: 15px;
      font-weight: 500;
      transition: all 0.2s;
      cursor: pointer;
      margin-top: 15px;
    }
    
    .cancel-order-btn:active {
      background: #e8e8e8;
    }
    
    .cancel-order-btn i {
      margin-right: 6px;
    }
    
    @media (max-width: 375px) {
      .payment-layer-custom {
        padding: 18px !important;
        border-radius: 18px 18px 0 0 !important;
      }
      
      .payment-btn {
        padding: 12px 16px;
        font-size: 14px;
        border-radius: 8px;
      }
      
      .payment-logo {
        width: 20px;
        height: 20px;
        margin-right: 8px;
      }
      
      .order-title {
        font-size: 15px;
      }
      
      .order-amount {
        font-size: 26px;
      }
      
      .success-icon {
        font-size: 36px;
      }
      
      .cancel-order-btn {
        padding: 11px;
        font-size: 14px;
        border-radius: 8px;
      }
    }
</style>
  
  <div class="order-header">
    <i class="fa fa-check-circle success-icon"></i>
    <h2 class="order-title">请选择支付方式</h2>
    <div class="order-amount">¥ ${data.need}</div>
  </div>
  
  <div class="payment-options">
    ${buildPayOptions(data)}
    ${data.paymsg ? `<div class="custom-paymsg">${data.paymsg}</div>` : ""}
  </div>
  
  <button class="cancel-order-btn" onclick="cancel('${data.trade_no}')">
    <i class="fa fa-times"></i> 取消订单
  </button>
</div>
        `,
            success: function (layero) {
              // 弹窗关闭时移除样式
              $(layero).on("click", ".layui-layer-close", function () {
                $("#payment-layer-fix").remove();
              });
            },
            end: function () {
              // 确保样式被移除
              $("#payment-layer-fix").remove();
            },
          });
        } else if (data.code == 1) {
          $("#alert_frame").hide();
          if ($("#inputname").html() == "你的邮箱") {
            $.cookie("email", inputvalue);
          }
          alert("领取成功！");
          window.location.href = "?buyok=1";
        } else if (data.code == 2) {
          if (data.type == 1 || data.type == 4) {
            layer.open({
              type: 1,
              title: "完成验证",
              skin: "layui-layer-rim",
              area: ["320px", "100px"],
              content:
                '<div id="captcha"><div id="captcha_text">正在加载验证码</div><div id="captcha_wait"><div class="loading"><div class="loading-dot"></div><div class="loading-dot"></div><div class="loading-dot"></div><div class="loading-dot"></div></div></div></div>',
              success: function () {
                window.CaptchaBridge.init({
                  type: data.type,
                  captchaId: (data.appid || ''),
                  captchaUrl: 'ajax.php?act=captcha&t=' + new Date().getTime(),
                  container: '#captcha',
                  product: 'popup',
                  onReady: function () { $("#captcha_text").hide(); $("#captcha_wait").hide(); },
                  onSuccess: window.CaptchaBridge.wrapEmbed(handlerEmbed)
                });
              },
            });
          } else if (data.type == 2) {
            layer.open({
              type: 1,
              title: "完成验证",
              skin: "layui-layer-rim",
              area: ["320px", "260px"],
              content:
                '<div id="captcha" style="margin: auto;"><div id="captcha_text">正在加载验证码</div></div>',
              success: function () {
                $.getScript(
                  "//cdn.dingxiang-inc.com/ctu-group/captcha-ui/index.js",
                  function () {
                    var myCaptcha = _dx.Captcha(
                      document.getElementById("captcha"),
                      {
                        appId: data.appid,
                        type: "basic",
                        style: "embed",
                        success: handlerEmbed2,
                      }
                    );
                    myCaptcha.on("ready", function () {
                      $("#captcha_text").hide();
                    });
                  }
                );
              },
            });
          } else if (data.type == 3) {
            layer.open({
              type: 1,
              title: "完成验证",
              skin: "layui-layer-rim",
              area: ["320px", "231px"],
              content:
                '<div id="captcha"><div id="captcha_text">正在加载验证码</div></div>',
              success: function () {
                $.getScript("//v.vaptcha.com/v3.js", function () {
                  vaptcha({
                    vid: data.appid,
                    type: "embed",
                    container: "#captcha",
                    offline_server:
                      "https://management.vaptcha.com/api/v3/demo/offline",
                  }).then(handlerEmbed3);
                });
              },
            });
          }
        } else if (data.code == 3) {
          layer.alert(
            data.msg,
            {
              closeBtn: false,
            },
            function () {
              window.location.reload();
            }
          );
        } else if (data.code == 4) {
          var confirmobj = layer.confirm(
            "请登录后再购买，是否现在登录？",
            {
              btn: ["登录", "注册", "取消"],
            },
            function () {
              window.location.href = "./user/login.php";
            },
            function () {
              window.location.href = "./user/reg.php";
            },
            function () {
              layer.close(confirmobj);
            }
          );
        } else {
          layer.alert(data.msg);
        }
      },
    });
  });
  $("#submit_cart_shop").click(function () {
    var tid = $("#tid").val();
    if (tid == 0) {
      layer.alert("请选择商品！");
      return false;
    }
    var inputvalue = $("#inputvalue").val();
    if (inputvalue == "" || tid == "") {
      layer.alert("请确保每项不能为空！");
      return false;
    }
    if (
      $("#inputvalue2").val() == "" ||
      $("#inputvalue3").val() == "" ||
      $("#inputvalue4").val() == "" ||
      $("#inputvalue5").val() == ""
    ) {
      layer.alert("请确保每项不能为空！");
      return false;
    }
    if (
      ($("#inputname").html() == "下单ＱＱ" ||
        $("#inputname").html() == "ＱＱ账号" ||
        $("#inputname").html() == "QQ账号") &&
      (inputvalue.length < 5 || inputvalue.length > 11 || isNaN(inputvalue))
    ) {
      layer.alert("请输入正确的QQ号！");
      return false;
    }
    var reg = /^([a-zA-Z0-9_-])+@([a-zA-Z0-9_-])+(.[a-zA-Z0-9_-])+/;
    if ($("#inputname").html() == "你的邮箱" && !reg.test(inputvalue)) {
      layer.alert("邮箱格式不正确！");
      return false;
    }
    reg = /^[1][0-9]{10}$/;
    if ($("#inputname").html() == "手机号码" && !reg.test(inputvalue)) {
      layer.alert("手机号码格式不正确！");
      return false;
    }
    if (
      $("#inputname2").html() == "说说ID" ||
      $("#inputname2").html() == "说说ＩＤ"
    ) {
      if ($("#inputvalue2").val().length != 24) {
        layer.alert("说说必须是原创说说！");
        return false;
      }
    }
    checkInput();
    if (
      $("#inputname").html() == "抖音作品ID" ||
      $("#inputname").html() == "火山作品ID" ||
      $("#inputname").html() == "火山直播ID"
    ) {
      if ($("#inputvalue").val().length != 19) {
        layer.alert("您输入的作品ID有误！");
        return false;
      }
    }
    if ($("#inputname2").html() == "抖音评论ID") {
      if ($("#inputvalue2").val().length != 19) {
        layer.alert("您输入的评论ID有误！请点击自动获取手动选择评论！");
        return false;
      }
    }
    if ($("#inputname").attr("gettype") == "shareurl") {
      if (
        $("#inputvalue").val().indexOf("http://") == -1 &&
        $("#inputvalue").val().indexOf("https://") == -1
      ) {
        layer.alert("您输入的链接有误！请重新输入！");
        return false;
      }
    }
    if ($("#inputname").attr("gettype") == "domain") {
      if (!checkDomain($("#inputvalue").val())) {
        layer.alert("您输入的域名格式不正确！");
        return false;
      }
    }
    if ($("#inputname2").attr("gettype") == "domain") {
      if (!checkDomain($("#inputvalue2").val())) {
        layer.alert("您输入的域名格式不正确！");
        return false;
      }
    }
    var ii = layer.load(2, { shade: [0.1, "#fff"] });
    $.ajax({
      type: "POST",
      url: "ajax.php?act=pay&method=cart_add",
      data: {
        tid: tid,
        inputvalue: $("#inputvalue").val(),
        inputvalue2: $("#inputvalue2").val(),
        inputvalue3: $("#inputvalue3").val(),
        inputvalue4: $("#inputvalue4").val(),
        inputvalue5: $("#inputvalue5").val(),
        num: $("#num").val(),
        hashsalt: hashsalt,
      },
      dataType: "json",
      success: function (data) {
        layer.close(ii);
        if (data.code == 0) {
          if ($("#inputname").html() == "你的邮箱") {
            $.cookie("email", inputvalue);
          }
          $("#cart_count").html(data.cart_count);
          $("#alert_cart").slideDown();
          layer.msg("添加至购物车成功~点击下方进入购物车列表结算");
        } else if (data.code == 3) {
          layer.alert(
            data.msg,
            {
              closeBtn: false,
            },
            function () {
              window.location.reload();
            }
          );
        } else if (data.code == 4) {
          var confirmobj = layer.confirm(
            "请登录后再购买，是否现在登录？",
            {
              btn: ["登录", "注册", "取消"],
            },
            function () {
              window.location.href = "./user/login.php";
            },
            function () {
              window.location.href = "./user/reg.php";
            },
            function () {
              layer.close(confirmobj);
            }
          );
        } else {
          layer.alert(data.msg);
        }
      },
    });
  });
  $("#submit_query").click(function () {
    var qq = $("#qq3").val();
    var type = $("#searchtype").val();
    queryOrder(type, qq, 1);
  });
  $("#num_add").click(function () {
    var i = parseInt($("#num").val());
    if ($("#need").val() == "") {
      layer.alert("请先选择商品");
      return false;
    }
    var multi = $("#tid option:selected").attr("multi");
    var count = parseInt($("#tid option:selected").attr("count"));
    if (multi == "0") {
      layer.alert("该商品不支持选择数量");
      return false;
    }
    i++;
    $("#num").val(i);
    var price = parseFloat($("#tid option:selected").attr("price"));
    var prices = $("#tid option:selected").attr("prices");
    if (prices != "" || prices != "null") {
      var discount = 0;
      $.each(prices.split(","), function (index, item) {
        if (i >= parseInt(item.split("|")[0]))
          discount = parseFloat(item.split("|")[1]);
      });
      price = price - discount;
    }

    var mult = 1;
    $("input[act='getmulti']").each(function () {
      mult = mult * parseInt($(this).val());
    });

    price = price * i * mult;
    count = count * i;
    if (count > 1)
      $("#need").val("￥" + price.toFixed(2) + "元 ➠ " + count + "个");
    else $("#need").val("￥" + price.toFixed(2) + "元");
    // 份数变化可能改变满减门槛，重新拉取优惠券（保留已选项）
    try { loadCouponList(true); } catch (e) {}
  });
  $("#num_min").click(function () {
    var i = parseInt($("#num").val());
    if (i <= 1) {
      layer.msg("最低下单一份哦！");
      return false;
    }
    if ($("#need").val() == "") {
      layer.alert("请先选择商品");
      return false;
    }
    var multi = $("#tid option:selected").attr("multi");
    var count = parseInt($("#tid option:selected").attr("count"));
    if (multi == "0") {
      layer.alert("该商品不支持选择数量");
      return false;
    }
    i--;
    if (i <= 0) i = 1;
    $("#num").val(i);
    var price = parseFloat($("#tid option:selected").attr("price"));
    var prices = $("#tid option:selected").attr("prices");
    if (prices != "" || prices != "null") {
      var discount = 0;
      $.each(prices.split(","), function (index, item) {
        if (i >= parseInt(item.split("|")[0]))
          discount = parseFloat(item.split("|")[1]);
      });
      price = price - discount;
    }

    var mult = 1;
    $("input[act='getmulti']").each(function () {
      mult = mult * parseInt($(this).val());
    });

    price = price * i * mult;
    count = count * i;
    if (count > 1)
      $("#need").val("￥" + price.toFixed(2) + "元 ➠ " + count + "个");
    else $("#need").val("￥" + price.toFixed(2) + "元");
    // 份数变化可能改变满减门槛，重新拉取优惠券（保留已选项）
    try { loadCouponList(true); } catch (e) {}
  });
  $("#num").keyup(function () {
    var i = parseInt($("#num").val());
    if (isNaN(i)) return false;
    var price = parseFloat($("#tid option:selected").attr("price"));
    var count = parseInt($("#tid option:selected").attr("count"));
    var prices = $("#tid option:selected").attr("prices");
    if (i < 1) $("#num").val(1);
    if (prices != "" || prices != "null") {
      var discount = 0;
      $.each(prices.split(","), function (index, item) {
        if (i >= parseInt(item.split("|")[0]))
          discount = parseFloat(item.split("|")[1]);
      });
      price = price - discount;
    }

    var mult = 1;
    $("input[act='getmulti']").each(function () {
      mult = mult * parseInt($(this).val());
    });

    price = price * i * mult;
    count = count * i;
    if (count > 1)
      $("#need").val("￥" + price.toFixed(2) + "元 ➠ " + count + "个");
    else $("#need").val("￥" + price.toFixed(2) + "元");
  });

  var gogo;
  $("#start").click(function () {
    ii = layer.load(1, { shade: 0.3 });
    $.ajax({
      type: "GET",
      url: "ajax.php?act=gift_start",
      dataType: "json",
      success: function (choujiang) {
        layer.close(ii);
        if (choujiang.code == 0) {
          $("#start").css("display", "none");
          $("#stop").css("display", "block");
          var obj = eval(choujiang.data);
          var len = obj.length;
          gogo = setInterval(function () {
            var num = Math.floor(Math.random() * len);
            var id = obj[num]["tid"];
            var v = obj[num]["name"];
            $("#roll").html(v);
          }, 100);
        } else if (choujiang.login == 1) {
          layer.confirm(choujiang.msg, { icon: 3, title: "提示", btn: ["去登录", "取消"] }, function (index) {
            layer.close(index);
            window.location.href = choujiang.loginurl || "./user/login.php";
          });
        } else {
          layer.alert(choujiang.msg);
        }
      },
      error: function (xhr, status, error) {
        layer.close(ii);
        layer.alert("抽奖请求失败：" + error, { icon: 2, shade: 0.3 });
      }
    });
  });
  $("#stop").click(function () {
    ii = layer.load(1, { shade: 0.3 });
    clearInterval(gogo);
    $("#roll").html("正在抽奖中..");
    var rand = Math.random(1);
    $.ajax({
      type: "GET",
      url: "ajax.php?act=gift_start&action=ok&r=" + rand,
      dataType: "json",
      success: function (msg) {
        layer.close(ii);
        if (msg.code == 0) {
          $.ajax({
            type: "POST",
            url: "ajax.php?act=gift_stop&r=" + rand,
            data: { hashsalt: hashsalt, token: msg.token },
            dataType: "json",
            success: function (data) {
              if (data.code == 0) {
                $("#roll").html("恭喜您抽到奖品：" + data.name);
                $("#start").css("display", "block");
                $("#stop").css("display", "none");
                layer.alert(
                  "恭喜您抽到奖品：" + data.name + "，请填写中奖信息",
                  {
                    skin: "layui-layer-lan",
                    closeBtn: 0,
                  },
                  function () {
                    window.location.href =
                      "?gift=1&cid=" + data.cid + "&tid=" + data.tid;
                  }
                );
              } else {
                layer.alert(data.msg, { icon: 2, shade: 0.3 });
                $("#roll").html("点击下方按钮开始抽奖");
                $("#start").css("display", "block");
                $("#stop").css("display", "none");
              }
            },
          });
        } else {
          layer.alert(msg.msg, { icon: 2, shade: 0.3 });
          $("#start").css("display", "block");
          $("#stop").css("display", "none");
        }
      },
    });
  });

  $(document).on('click', '#recommendBtn', function () {
    loadRecommendList();
  });

  function loadRecommendList() {
    var ii = layer.load(1, {shade: [0.3, '#000']});
    $.ajax({
      type: "GET",
      url: "ajax.php?act=getRecommend",
      dataType: "json",
      timeout: 10000,
      success: function (data) {
        layer.close(ii);
        if (data && data.code == 0 && data.data) {
          var html = "";
          if (data.data.length > 0) {
            $.each(data.data, function (index, item) {
              html += '<div class="recommend-item" style="padding: 12px; border-bottom: 1px dashed #eee; cursor: pointer; transition: all 0.3s;" data-cid="' + (item.cid || 0) + '" data-tid="' + (item.tid || 0) + '">';
              html += '<div style="display: flex; align-items: center;">';
              html += '<span style="margin-right: 10px; color: #ff9f43;">★</span>';
              html += '<span style="font-weight: bold; color: #333; flex: 1;">' + (item.name || '') + '</span>';
              html += '<span style="color: #ff6b6b; font-size: 14px;">¥' + (item.price || '0.00') + '</span>';
              html += '</div>';
              html += '</div>';
            });
          } else {
            html = '<div style="text-align: center; padding: 40px; color: #999;">暂无推荐商品</div>';
          }
          
          layer.open({
            type: 1,
            title: '<i class="fa fa-star" style="color: #ff9f43;"></i> 商品推荐',
            area: ['90%', '500px'],
            content: '<div style="max-height: 420px; overflow-y: auto; padding: 10px;">' + html + '</div>',
            success: function(layero, index){
              $(layero).find('.recommend-item').click(function(){
                var cid = $(this).attr("data-cid");
                var tid = $(this).attr("data-tid");
                layer.close(index);
                
                if (cid && $("#cid").length > 0) {
                  $("#cid").val(cid);
                  $("#cid").trigger("change");
                  
                  setTimeout(function() {
                    if (tid && $("#tid").length > 0) {
                      $("#tid").val(tid);
                      $("#tid").trigger("change");
                    }
                  }, 300);
                }
              });
            }
          });
        } else {
          layer.msg(data ? (data.msg || '获取失败') : '获取失败', {icon: 2});
        }
      },
      error: function (xhr, status, error) {
        layer.close(ii);
        layer.msg('网络错误，请稍后重试', {icon: 2});
        console.log('Recommend load error:', error);
      }
    });
  }

  if (homepage == true) {
    getcount();
  }
  if ($_GET["buyok"]) {
    var orderid = $_GET["orderid"];
    $("#tab-query").tab("show");
    $("#submit_query").click();
    isModal = false;
  } else if ($_GET["chadan"]) {
    $("#tab-query").tab("show");
    isModal = false;
  }
  if ($_GET["gift"]) {
    isModal = false;
  }
  if ($_GET["cid"]) {
    var cid = parseInt($_GET["cid"]);
    $("#cid").val(cid);
  }
  $("#cid").change();

  if ($.cookie("sec_defend_time"))
    $.removeCookie("sec_defend_time", { path: "/" });
  if (!$.cookie("op") && isModal == true) {
    $("#myModal").modal({
      keyboard: true,
    });
    var cookietime = new Date();
    cookietime.setTime(cookietime.getTime() + 60 * 60 * 1000);
    $.cookie("op", false, { expires: cookietime });
  }
  var visits = $.cookie("counter");
  if (!visits) {
    visits = 1;
  } else {
    visits = parseInt(visits) + 1;
  }
  $("#counter").html(visits);
  $.cookie("counter", visits, 24 * 60 * 60 * 30);

  if ($("#audio-play").is(":visible")) {
    audio_init.play();
  }
});
