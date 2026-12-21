function screen() {
    const width = $(window).width();
    if (width > 1200) {
        return 3; //大屏幕
    } else if (width > 992) {
        return 2; //中屏幕
    } else if (width > 768) {
        return 1; //小屏幕
    } else {
        return 0; //超小屏幕
    }
}

function checkInput() {
    if ($('#inputname').attr("gettype") == 'shareid') {
        if ($("#inputvalue").val() != '' && $("#inputvalue").val().indexOf('http') >= 0) {
            getshareid();
        }
    } else if ($('#inputname').attr("gettype") == 'shareurl') {
        if ($("#inputvalue").val() != '' && $("#inputvalue").val().indexOf('http') >= 0) {
            getsharelink();
        }
    } else if ($('#inputname').attr("gettype") == 'pinduoduo') {
        if ($("#inputvalue").val() != '') {
            getpddinput();
        }
    }
}

function checklogin(islogin) {
    if (islogin == 1) {
        return true;
    } else {
        var confirmobj = layer.confirm('为方便反馈处理结果，投诉订单前请先登录网站！', {
            btn: ['登录', '注册', '取消']
        }, function () {
            window.location.href = './user/login.php';
        }, function () {
            window.location.href = './user/reg.php';
        }, function () {
            layer.close(confirmobj);
        });
        return false;
    }
}

function showOrder(id, skey) {
    const ii = layer.load(2, {shade: [0.1, '#fff']});
    const status = ['<span class="label label-primary">待处理</span>', '<span class="btn btn-success btn-xs" style="background-color: #16b777">已完成</span>', '<span class="label label-warning">处理中</span>', '<span class="label label-danger">异常</span>', '<font color=red>已退款</font>'];
    $.ajax({
        type: "POST",
        url: "ajax.php?act=order",
        data: {id, skey},
        dataType: 'json',
        success: function (data) {
            layer.close(ii);
            if (data.code == 0) {
                var item = '<table class="table table-condensed table-hover" id="orderItem">';
                item += '<tr><td colspan="6" style="text-align:center" class="orderTitle"><b>订单详细信息</b></td></tr><tr><td class="info orderTitle">订单号</td><td colspan="5" class="orderContent">' + id + '</td></tr><tr><td class="info orderTitle">商品名称</td><td colspan="5" class="orderContent">' + data.name + '</td></tr><tr><td class="info orderTitle">订单金额</td><td colspan="5" class="orderContent">' + data.money + '元</td></tr><tr><td class="info orderTitle">购买时间</td><td colspan="5">' + data.date + '</td></tr><tr><td class="info orderTitle">下单信息</td><td colspan="5" class="orderContent">' + data.inputs + '</td><tr><td class="info orderTitle">订单状态</td><td colspan="5" class="orderContent">' + status[data.status] + '</td></tr>' +
                    // 优惠券：用了券显示券名与抵扣额，未用则提示
                    (data.coupon_name
                        ? '<tr><td class="info orderTitle">优惠券</td><td colspan="5" class="orderContent"><b>' + data.coupon_name + '</b>　已抵扣 <font color="red">￥' + parseFloat(data.coupon_money || 0).toFixed(2) + '</font>' + (parseFloat(data.coupon_origin || 0) > 0 ? '<span style="color:#999;font-size:12px;">（原价 ￥' + parseFloat(data.coupon_origin).toFixed(2) + '）</span>' : '') + '</td></tr>'
                        : '<tr><td class="info orderTitle">优惠券</td><td colspan="5" class="orderContent"><span style="color:#999;">未使用优惠券</span></td></tr>') +
                    // 自动发券提示：本单满足了哪条规则就显示，没满足就不显示这一行
                    (function(){
                        var sent = data.auto_sent;
                        if (!sent || !sent.length) return '';
                        var html = '<tr><td class="info orderTitle">发券赠送</td><td colspan="5" class="orderContent">';
                        for (var i = 0; i < sent.length; i++) {
                            var it = sent[i];
                            html += '<div style="margin-bottom:4px;"><i class="fa fa-gift" style="color:#52c41a;"></i> '
                                  + '已满足「<b>' + (it.rule_text || '') + '</b>」，自动发放优惠券'
                                  + (it.name ? '：<b>' + it.name + '</b>' : '')
                                  + '<span style="color:#999;font-size:12px;">（已放入「我的优惠券」）</span></div>';
                        }
                        html += '</td></tr>';
                        return html;
                    })();
                // 申请退款独立于「投诉订单按钮」开关，避免后台没开投诉时退款入口一起消失
                var orderOps = '';
                if (data.complain) {
                    orderOps += '<a href="./user/workorder.php?my=add&orderid=' + id + '&skey=' + skey + '" target="_blank" onclick="return checklogin(' + data.islogin + ')" class="btn btn-xs btn-default">投诉订单</a>';
                }
                if (data.selfrefund == 1 && data.islogin == 1 && (data.status == 0 || data.status == 3)) {
                    orderOps += '&nbsp;<a onclick="return apply_refund(' + id + ',\'' + skey + '\',' + (data.money||0) + ')\" class="btn btn-xs btn-danger">申请退款</a>';
                }
                if (orderOps !== '') {
                    item += '<tr><td class="info orderTitle">订单操作</td><td class="orderContent">' + orderOps + '</td></tr>';
                }
                if (data.list && typeof data.list === "object") {
                    if (typeof data.list.order_state !== "undefined" && data.list.order_state && typeof data.list.now_num !== "undefined") {
                        item += '<tr><td colspan="6" style="text-align:center" class="orderTitle"><b>订单实时状态</b></td><tr><td class="warning">下单数量</td><td>' + data.list.num + '</td><td class="warning">下单时间</td><td colspan="3">' + data.list.add_time + '</td></tr><tr><td class="warning">初始数量</td><td>' + data.list.start_num + '</td><td class="warning">当前数量</td><td>' + data.list.now_num + '</td><td class="warning">订单状态</td><td><font color=blue>' + data.list.order_state + '</font></td></tr>';
                        if (typeof data.list.result !== "undefined" && data.list.result) {
                            item += '<tr><td class="warning orderTitle">异常信息</td><td class="orderContent">' + data.list.result + '</td></tr>';
                        }
                    } else {
                        item += '<tr><td colspan="6" style="text-align:center" class="orderTitle"><b>订单实时状态</b></td>';
                        $.each(data.list, function (i, v) {
                            item += '<tr><td class="warning orderTitle">' + i + '</td><td class="orderContent">' + v + '</td></tr>';
                        });
                    }
                } else if (data.kminfo) {
                    var kamiText = data.kminfo.replace(/<[^>]+>/g, '').replace(/&nbsp;/g, ' ').trim();
                    item += '<tr><td colspan="6" style="text-align:center" class="orderTitle"><b>以下是您的卡密信息</b></td></tr>';
                    item += '<tr><td colspan="6" class="orderContent"><div id="kami-content-' + id + '">' + data.kminfo + '</div>';
                    item += '<div style="margin-top:8px;text-align:center;"><button class="btn btn-xs btn-primary" onclick="copyKami(' + id + ')"><i class="fa fa-copy"></i> 复制卡密</button></div></td></tr>';
                } else if (data.result) {
                    item += '<tr><td colspan="6" style="text-align:center" class="orderTitle"><b>处理结果</b></td><tr><td colspan="6" class="orderContent">' + data.result + '</td></tr>';
                }
                if (data.desc) {
                    item += '<tr><td colspan="6" style="text-align:center" class="orderTitle"><b>商品简介</b>' + (data.ts == 1 ? '<a href="./user/workorder2.php?my=add&orderid=' + id + '&skey=' + skey + '&ts=1" target="_blank" onclick="return checklogin(' + data.islogin + ')" class="btn btn-xs btn-danger">网盘链接失效投诉</a>' : '') + '</td><tr><td colspan="6" class="orderContent">' + data.desc + '</td></tr>';
                }
                item += '</table>';
                layer.open({
                    type: 1,
                    area: [$(window).width() > 480 ? '480px' : '100%', ';max-height:100%'],
                    shadeClose: true,
                    title: '订单信息',
                    zIndex: 2001,
                    content: item
                });
            } else {
                layer.alert(data.msg);
            }
        }
    });
}

function createTableData(data) {
    let status, html = ``;
    $.each(data, function (i, item) {
        if (item.status == 1)
            status = '<span class="btn btn-success btn-xs" style="background-color: #16b777">已完成</span>';
        else if (item.status == 2)
            status = '<span class="label label-warning">处理中</span>';
        else if (item.status == 3)
            status = '<span class="label label-danger">异常</span>&nbsp;<button type="submit" class="btn btn-info btn-xs" onclick="fillOrder(' + item.id + ',\'' + item.skey + '\')">补交</button>';
        else if (item.status == 4)
            status = '<font color=red>已退款</font>';
        else
            status = '<span class="label label-primary">待处理</span>';

        const orderTime = item.addtime || '未知时间';
        const timeHtml = `<span onclick="layer.tip('下单时间：${orderTime}', this, {tips: [2, '#3595CC'], time: 3000})" 
                          style="cursor: pointer; white-space: nowrap; overflow: hidden; 
                          text-overflow: ellipsis; max-width: 110px; display: inline-block;"
                          title="点击查看完整时间">${orderTime}</span>`;

        html += `<tr orderid=${item.id}>
                    <td style="max-width: 120px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">${item.name}</td>
                    <td>${item.value}</td>
                    <td>${timeHtml}</td>
                    <td>${status}</td>
                    <td><a onclick="showOrder(${item.id},'${item.skey}')" title="查看订单详细" class="btn btn-info btn-xs" style="background-color: #1e9fff">详细</a></td>
                </tr>`;
        
        if (item.result != null && item.status == 3) {
            html += `<tr><td colspan=5><font color="red">异常原因：${item.result}</font></td></tr>`;
        }
    });

    $("table caption").html(`COOKIE查询，共<span style="color:blue;font-weight: bold;text-decoration: underline;">${data.length}</span>条订单`);
    $("table").empty().append(`
        <thead>
            <tr>
                <th style="width: 30%;">商品名称</th>
                <th style="width: 10%;">份数</th>
                <th style="width: 25%;">购买时间</th>
                <th style="width: 20%;">状态</th>
                <th style="width: 15%;">操作</th>
            </tr>
        </thead>
        <tbody>${html}</tbody>
    `);
}
function cookieSearch()
{
    $.ajax({
        type: "POST",
        url: "newAjax.php?act=search",
        dataType: 'json',
        success: function (data) {
            if (data.code == 0) {
                $("table caption").siblings().remove()
                if (data.count < 1) {
                    $("table caption").text('COOKIE查询，暂无订单');
                } else {
                    createTableData(data.data)
                }
            } else {
                layer.alert(data.msg, {icon: 7});
            }
        }
    });
}
$(".change_type").click(function () {
    const type = $(this).data("type");
    const ii = layer.msg('加载中...', {icon: 16, time: 9999999});
    switch (type) {
        case 'cookie':
            layer.close(ii);
            cookieSearch()
            break;
        case 'fakaPwd':
            $.ajax({
                type: "POST",
                url: "api.php?act=classlist",
                dataType: 'json',
                success: function (data) {
                    layer.close(ii);
                    if (data.code == 0) {
                        let option = `<option value="0">请先选择分类</option>`;
                        // 支持一级/二级分类显示
                        let parentCats = {};
                        $.each(data.data, function (i, item) {
                            if(!item.pid || item.pid == 0) {
                                parentCats[item.cid] = item;
                            }
                        });
                        $.each(data.data, function (i, item) {
                            if(!item.pid || item.pid == 0) {
                                option += '<option value="' + item.cid + '">「' + item.name + '」</option>';
                            } else if(parentCats[item.pid]) {
                                option += '<option value="' + item.cid + '">&nbsp;&nbsp;└ ' + item.name + '</option>';
                            } else {
                                option += '<option value="' + item.cid + '">' + item.name + '</option>';
                            }
                        });
                        const layIndex = layer.open({
                            type: 1,
                            title: '信息输入查询',
                            shade: .1,
                            shadeClose: true,
                            offset: "10%",
                            area: screen() < 2 ? ['90%', '70%'] : ['600px', '400px'],
                            content: [
                                `
<div class="panel-body">
<div class="form-group" id="display_searchBar">
				<div class="input-group"><div class="input-group-addon">搜索商品</div>
				<input type="text" id="searchkw" class="form-control" placeholder="搜索商品" onkeydown="if(event.keyCode==13){$('#doSearch').click()}"/>
				<div class="input-group-addon"><span class="glyphicon glyphicon-search onclick" title="搜索" id="doSearch"></span></div>
			</div></div>
<div class="input-group"><div class="input-group-addon">选择分类</div>
              <select name="cid" id="cid" class="form-control">${option}</select>
            </div><br/>
<div class="input-group"><div class="input-group-addon">选择商品</div>
              <select name="tid" id="tid" class="form-control"></select>
            </div>
<br/><div id="inputsname"></div><input type="submit" name="submit" id="submitInput" value="点击验证" class="btn btn-primary btn-block hidden"></div>
        `
                            ].join(''),
                            success: function () {
                                $("#doSearch").click(function () {
                                    const kw = $("#searchkw").val();
                                    if (kw == '') {
                                        layer.msg('请先输入要搜索的内容', {time: 500});
                                        return;
                                    }
                                    const ii = layer.load(2, {shade: [0.1, '#fff']});
                                    $("#tid").empty();
                                    $("#tid").append('<option value="0">请选择商品</option>');
                                    $.ajax({
                                        type: "POST",
                                        url: "ajax.php?act=gettool",
                                        data: {kw},
                                        dataType: 'json',
                                        success: function (data) {
                                            layer.close(ii);
                                            if (data.code == 0) {
                                                var num = 0;
                                                $.each(data.data, function (i, res) {
                                                    $("#tid").append('<option value="' + res.tid + '" cid="' + res.cid + '" price="' + res.price + '" desc="' + escape(res.desc) + '" alert="' + escape(res.alert) + '" inputname="' + res.input + '" inputsname="' + res.inputs + '" multi="' + res.multi + '" isfaka="' + res.isfaka + '" isinvitegift="' + res.isinvitegift + '" invitegift_money="' + res.invitegift_money + '" invite_gift="' + res.invite_gift + '" count="' + res.value + '" close="' + res.close + '" prices="' + res.prices + '" max="' + res.max + '" min="' + res.min + '" stock="' + res.stock + '">' + res.name + '</option>');
                                                    num++;
                                                });
                                                $("#tid").val(0);
                                                if (num == 0 && cid != 0) layer.msg('<option value="0">没有搜索到相关商品</option>', {
                                                    icon: 2,
                                                    time: 500
                                                });
                                                else layer.msg('成功搜索到' + num + '个商品', {
                                                    icon: 1,
                                                    time: 1000
                                                });
                                            } else {
                                                layer.alert(data.msg);
                                            }
                                        },
                                        error: function (data) {
                                            layer.msg('加载失败，请刷新重试');
                                            return false;
                                        }
                                    });
                                });
                                $("#cid").change(function () {
                                    $('#inputsname').text('')
                                    var cid = $(this).val();
                                    var ii = layer.load(2, {shade: [0.1, '#fff']});
                                    $("#tid").empty();
                                    $("#tid").append('<option value="0">请选择商品</option>');
                                    $.ajax({
                                        type: "GET",
                                        url: "ajax.php?act=gettool&cid=" + cid + "&info=1",
                                        dataType: 'json',
                                        success: function (data) {
                                            layer.close(ii);
                                            $("#tid").empty();
                                            $("#tid").append('<option value="0">请选择商品</option>');
                                            if (data.code == 0) {
                                                if (data.info != null) {
                                                    $("#className").html(data.info.name);
                                                    $("#classImg").attr('src', data.info.shopimg);
                                                }
                                                var num = 0;
                                                $.each(data.data, function (i, res) {
                                                    $("#tid").append('<option value="' + res.tid + '" cid="' + res.cid + '" price="' + res.price + '" desc="' + escape(res.desc) + '" alert="' + escape(res.alert) + '" inputname="' + res.input + '" inputsname="' + res.inputs + '" multi="' + res.multi + '" isfaka="' + res.isfaka + '" isinvitegift="' + res.isinvitegift + '" invitegift_money="' + res.invitegift_money + '" invite_gift="' + res.invite_gift + '" count="' + res.value + '" close="' + res.close + '" prices="' + res.prices + '" max="' + res.max + '" min="' + res.min + '" stock="' + res.stock + '">' + res.name + '</option>');
                                                    num++;
                                                });
                                                if (num == 0 && cid != 0) $("#tid").html('<option value="0">该分类下没有商品</option>');
                                            } else {
                                                layer.alert(data.msg);
                                            }
                                        },
                                        error: function (data) {
                                            layer.msg('加载失败，请刷新重试');
                                            return false;
                                        }
                                    });
                                });
                                $("#cid").change();
                                $("#tid").change(function () {
                                    var inputnametype = '';
                                    $('#inputsname').html("");
                                    var inputname = $('#tid option:selected').attr('inputname');
                                    if (inputname == 'hide') {
                                        $('#inputsname').append('<input type="hidden" name="inputvalue" id="inputvalue" value="' + $.cookie('mysid') + '"/>');
                                    } else {
                                        if (inputname == '') inputname = '下单账号';
                                        if (inputname.indexOf('[') > 0 && inputname.indexOf(']') > 0) {
                                            inputnametype = inputname.split('[')[1].split(']')[0];
                                            inputname = inputname.split('[')[0];
                                        }
                                        $('#inputsname').append('<div class="form-group"><div class="input-group"><div class="input-group-addon" id="inputname">' + inputname + '</div><input type="text" name="inputvalue" id="inputvalue" value="" class="form-control" required onblur="checkInput()"/></div></div>');
                                    }
                                    var inputsname = $('#tid option:selected').attr('inputsname');
                                    if (inputsname != '') {
                                        $.each(inputsname.split('|'), function (i, value) {
                                            let inputsnametype = '';
                                            if (value.indexOf('[') > 0 && value.indexOf(']') > 0) {
                                                inputsnametype = value.split('[')[1].split(']')[0];
                                                value = value.split('[')[0];
                                            }
                                            if (value.indexOf('{') > 0 && value.indexOf('}') > 0) {
                                                var addstr = '';
                                                var selectname = value.split('{')[0];
                                                var selectstr = value.split('{')[1].split('}')[0];
                                                $.each(selectstr.split(','), function (i, v) {
                                                    if (v.indexOf(':') > 0) {
                                                        i = v.split(':')[0];
                                                        v = v.split(':')[1];
                                                    } else {
                                                        i = v;
                                                    }
                                                    addstr += '<option value="' + i + '">' + v + '</option>';
                                                });
                                                $('#inputsname').append('<div class="form-group"><div class="input-group"><div class="input-group-addon" id="inputname' + (i + 2) + '">' + selectname + '</div><select name="inputvalue' + (i + 2) + '" id="inputvalue' + (i + 2) + '" class="form-control">' + addstr + '</select></div></div>');
                                            } else if (inputsnametype == 'multi') {
                                                $('#inputsname').append('<div class="form-group"><div class="input-group"><div class="input-group-addon" id="inputname' + (i + 2) + '" gettype="' + inputsnametype + '">' + value + '</div><input type="number" name="inputvalue' + (i + 2) + '" id="inputvalue' + (i + 2) + '" value="1" class="form-control" required min="1" max="99999" onchange="getmulti(this)" act="getmulti"/></div></div>');
                                            } else {
                                                if (value == '说说ID' || value == '说说ＩＤ' || inputsnametype == 'ssid')
                                                    var addstr = '<div class="input-group-addon onclick" onclick="get_shuoshuo(\'inputvalue' + (i + 2) + '\',$(\'#inputvalue\').val())">自动获取</div>';
                                                else if (value == '作品ID' || value == '作品ＩＤ' || inputsnametype == 'zpid')
                                                    var addstr = '<div class="input-group-addon onclick" onclick="getshareid2(\'inputvalue' + (i + 2) + '\',$(\'#inputvalue\').val())">自动获取</div>';
                                                else if (value == '收货地址' || value == '收货人地址' || inputsnametype == 'address')
                                                    var addstr = '<div class="input-group-addon onclick" onclick="getCity(\'inputvalue' + (i + 2) + '\')">点此选择</div>';
                                                else
                                                    var addstr = '';
                                                $('#inputsname').append('<div class="form-group"><div class="input-group"><div class="input-group-addon" id="inputname' + (i + 2) + '" gettype="' + inputsnametype + '">' + value + '</div><input type="text" name="inputvalue' + (i + 2) + '" id="inputvalue' + (i + 2) + '" value="" class="form-control" required/>' + addstr + '</div></div>');

                                            }
                                        });
                                    }
                                    if ($("#inputname2").html() == '说说ID' || $("#inputname2").html() == '说说ＩＤ' || $("#inputname2").attr('gettype') == 'ssid') {
                                        $('#inputvalue2').attr("disabled", true);
                                        $('#inputvalue2').attr("placeholder", "填写QQ账号后点击→");
                                    } else if ($("#inputname").html() == '作品ID' || $("#inputname").html() == '作品ＩＤ' || $("#inputname").html() == '帖子ID' || $("#inputname").html() == '用户ID' || $("#inputname").html() == '用户ＩＤ' || inputnametype == 'shareid') {
                                        $('#inputvalue').attr("placeholder", "在此输入分享链接 可自动获取");
                                        $('#inputname').attr("gettype", "shareid");
                                        if ($("#inputname2").html() == '作品ID' || $("#inputname2").html() == '作品ＩＤ' || $("#inputname2").attr('gettype') == 'zpid') {
                                            $('#inputvalue2').attr("placeholder", "填写作品链接后点击→");
                                            $("#inputvalue2").attr('disabled', true);
                                        }
                                    } else if ($("#inputname").html() == '作品链接' || $("#inputname").html() == '视频链接' || $("#inputname").html() == '分享链接' || inputnametype == 'shareurl') {
                                        $('#inputvalue').attr("placeholder", "在此输入复制后的链接 可自动转换");
                                        $('#inputname').attr("gettype", "shareurl");
                                    } else if (inputnametype == 'pinduoduo') {
                                        $('#inputvalue').attr("placeholder", "在此粘贴你的拼多多助力口令");
                                        $('#inputname').attr("gettype", "pinduoduo");
                                    } else {
                                        $('#inputvalue').removeAttr("placeholder");
                                        $('#inputvalue2').removeAttr("placeholder");
                                    }
                                    $('#submitInput').removeClass('hidden');
                                })
                                $("#submitInput").on('click', function() {
                                    if($("#inputvalue").val()=="")
                                    {
                                        layer.alert('请输入完整', {icon: 7});
                                        return false;
                                    }
                                    const tid = $("#tid").val(),value = JSON.stringify({inputvalue:$("#inputvalue").val(),inputvalue2:$("#inputvalue2").val(),inputvalue3:$("#inputvalue3").val(),inputvalue4:$("#inputvalue4").val(),inputvalue5:$("#inputvalue5").val()});
                                    if(tid == ""){
                                        layer.alert('请先选择商品', {icon: 7});
                                        return false;
                                    }
                                    const ii = layer.msg('查询中...', {icon: 16, time: 9999999});
                                    $.ajax({
                                        type: "POST",
                                        url: "newAjax.php?act=search&type=input",
                                        data :{tid,value},
                                        dataType: 'json',
                                        success: function (data) {
                                            layer.close(ii);
                                            if (data.code == 0) {
                                                layer.close(layIndex)
                                                $("table caption").siblings().remove()
                                                if (data.count < 1) {
                                                    $("table caption").text(`<font color="blue">信息输入</font>查询，暂无订单`);
                                                } else {
                                                    createTableData(data.data)
                                                }
                                            } else {
                                                layer.alert(data.msg, {icon: 7});
                                            }
                                        },
                                        error: function (data) {
                                            layer.msg('加载失败，请刷新重试');
                                            return false;
                                        }
                                    });
                                })
                            }, end: function () {
                                layer.closeAll('tips');
                            }
                        });
                    } else {
                        layer.alert(data.msg, {icon: 7});
                    }
                }
            });
            break;
        case 'email':
            layer.close(ii);
            const layIndex = layer.open({
                type: 1,
                title: '邮箱查询',
                shade: .1,
                shadeClose: true,
                area: [$(window).width() > 480 ? '350px' : '80%'],
                content: [
                    `<div class="panel-body">
<div class="input-group"><div class="input-group-addon">您的邮箱</div>
              <input type="email" name="email" value="" class="form-control" required="required" placeholder="下单邮箱"/>
            </div><br/>
<div class="input-group"><div class="input-group-addon">验证码</div>
              <input type="number" name="code" class="form-control" autocomplete="off" required="required" placeholder="输入验证码"/>
			 <span class="input-group-btn">
  <span class="btn btn-default" id="getCode">获取验证码</span>
            </div><br/><input type="submit" name="submit" id="verifyInput" value="点击验证" class="btn btn-primary btn-block"></div>
        `
                ].join(''),
                success: function () {
                    $('#getCode').click(function () {
                        const ii = layer.msg('发送中...', {icon: 16, time: 9999999});
                        const email = $("input[name='email']").val();
                        if(email == ""){
                            layer.alert('请输入邮箱');
                            return;
                        }
                        $.ajax({
                            type: "POST",
                            url: "newAjax.php?act=getCode",
                            data : {email},
                            dataType: 'json',
                            success: function (data) {
                                layer.close(ii);
                                if (data.code == 0) {
                                    layer.alert(data.msg,{icon:1})
                                } else {
                                    layer.alert(data.msg);
                                }
                            },
                            error: function (data) {
                                layer.msg('加载失败，请刷新重试');
                                return false;
                            }
                        });
                    });
                    $('#verifyInput').click(function () {
                        const ii = layer.msg('发送中...', {icon: 16, time: 9999999});
                        const email = $("input[name='email']").val();
                        const code = $("input[name='code']").val();
                        if(email == ""){
                            layer.alert('请输入邮箱');
                            return false;
                        }
                        if (code.length != 6 && isNaN(code)) {
                            layer.msg('请输入正确的验证码');
                            return false;
                        }
                        $.ajax({
                            type: "POST",
                            url: "newAjax.php?act=search&type=email",
                            data : {email,code},
                            dataType: 'json',
                            success: function (data) {
                                layer.close(ii);
                                if (data.code == 0) {
                                    layer.close(layIndex)
                                    $("table caption").siblings().remove()
                                    if (data.count < 1) {
                                        $("table caption").text('邮箱查询，暂无订单');
                                    } else {
                                        createTableData(data.data)
                                    }
                                } else {
                                    layer.alert(data.msg, {icon: 7});
                                }
                            },
                            error: function () {
                                layer.msg('加载失败，请刷新一下吧！');
                                return false;
                            }
                        });
                    });
                }
            });
            break;
    }
})
cookieSearch()

function copyKami(id){
    var content = document.getElementById('kami-content-' + id);
    if(!content){
        layer.msg('卡密内容不存在', {icon:2});
        return;
    }
    var text = content.innerText || content.textContent;
    text = text.replace(/\s+/g, '\n').trim();

    if(navigator.clipboard && navigator.clipboard.writeText){
        navigator.clipboard.writeText(text).then(function(){
            layer.msg('卡密已复制到剪贴板', {icon:1});
        }).catch(function(){
            fallbackCopy(text);
        });
    }else{
        fallbackCopy(text);
    }
}

function fallbackCopy(text){
    var textarea = document.createElement('textarea');
    textarea.value = text;
    textarea.style.position = 'fixed';
    textarea.style.opacity = '0';
    document.body.appendChild(textarea);
    textarea.select();
    try{
        document.execCommand('copy');
        layer.msg('卡密已复制到剪贴板', {icon:1});
    }catch(e){
        layer.msg('复制失败，请手动复制', {icon:2});
    }
    document.body.removeChild(textarea);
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
