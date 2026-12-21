var pagesize = 30;
var checkflag1 = "false";
function check1(field) {
if (checkflag1 == "false") {
for (i = 0; i < field.length; i++) {
field[i].checked = true;}
checkflag1 = "true";
return "false"; }
else {
for (i = 0; i < field.length; i++) {
field[i].checked = false; }
checkflag1 = "false";
return "true"; }
}

function unselectall1()
{
    if(document.form1.chkAll1.checked){
	document.form1.chkAll1.checked = document.form1.chkAll1.checked&0;
	checkflag1 = "false";
    }
}

function listTable(query){
	var url = window.document.location.href.toString();
	var queryString = url.split("?")[1];
	query = query || queryString;
	if(query == 'start' || query == undefined){
		query = '';
		history.replaceState({}, null, './list.php');
	}else if(query != undefined){
		history.replaceState({}, null, './list.php?'+query);
	}
	layer.closeAll();
	var ii = layer.load(2, {shade:[0.1,'#fff']});
	$.ajax({
		type : 'GET',
		url : 'list-table.php?num='+pagesize+'&'+query,
		dataType : 'html',
		cache : false,
		success : function(data) {
			layer.close(ii);
			$("#listTable").html(data)
		},
		error:function(data){
			layer.msg('服务器错误');
			return false;
		}
	});
}
function searchOrder(){
	var kw=$("input[name='kw']").val();
	var type=$("select[name='type']").val();
	var tid=$("input[name='tid']").val();
	var zid=$("input[name='zid']").val();
	var uid=$("input[name='uid']").val();
	var starttime=$("input[name='starttime']").val();
	var endtime=$("input[name='endtime']").val();
	var addstr="";
	if(tid!='')addstr="tid="+tid+"&";
	else if(zid!='')addstr="zid="+zid+"&";
	else if(uid!='')addstr="uid="+uid+"&";
	if(starttime!='')addstr+="starttime="+starttime+"&";
	if(endtime!='')addstr+="endtime="+endtime+"&";
	if(kw==''){
		listTable(addstr+'type='+type);
	}else{
		$("select[name='type']").val(-1);
		listTable(addstr+'kw='+kw);
	}
	return false;
}
function clearOrder(){
	$("input[name='kw']").val('');
	$("input[name='starttime']").val('');
	$("input[name='endtime']").val('');
	listTable('start')
}
function operation(){
	var ii = layer.load(2, {shade:[0.1,'#fff']});
	$.ajax({
		type : 'POST',
		url : 'ajax_order.php?act=operation',
		data : $('#form1').serialize(),
		dataType : 'json',
		success : function(data) {
			layer.close(ii);
			if(data.code == 0){
				listTable();
				layer.alert(data.msg);
			}else{
				layer.alert(data.msg);
			}
		},
		error:function(data){
			layer.msg('请求超时');
			listTable();
		}
	});
	return false;
}
function showStatus(id) {
	var ii = layer.load(2, {shade:[0.1,'#fff']});
	$.ajax({
		type : 'GET',
		url : 'ajax_order.php?act=showStatus&id='+id,
		dataType : 'json',
		success : function(data) {
			layer.close(ii);
			if(data.code == 0){
				var item = '以下数据来自'+data.domain+'  商品ID：<a '+(data.shopurl?'href="'+data.shopurl+'"':'javascript:;')+' target="_blank" rel="noreferrer">'+data.shopid+'</a><br/><table class="table">';
				if(typeof data.list.order_state !== "undefined" && data.list.order_state && typeof data.list.now_num !== "undefined"){
					item += '<tr><td class="warning">订单ID</td><td>'+data.list.orderid+'</td><td class="warning">订单状态</td><td><font color=blue>'+data.list.order_state+'</font></td></tr><tr><td class="warning">下单数量</td><td>'+data.list.num+'</td><td class="warning">下单时间</td><td>'+data.list.add_time+'</td></tr><tr><td class="warning">初始数量</td><td>'+data.list.start_num+'</td><td class="warning">当前数量</td><td>'+data.list.now_num+'</td></tr>';
				}else{
					$.each(data.list, function(i, v){
						item += '<tr><td class="warning">'+i+'</td><td>'+v+'</td></tr>';
					});
				}
				item += '</table>';
				var area = [$(window).width() > 400 ? '400px' : '100%', ';max-height:100%'];
				layer.open({
				  type: 1,
				  area: area,
				  title: '订单进度查询',
				  content: item,
				  shadeClose: true
				});
			}else{
				layer.alert(data.msg, {shadeClose: true});
			}
		},
		error:function(data){
			layer.msg('服务器错误');
			return false;
		}
	});
}
function djOrder(id) {
	var ii = layer.load(2, {shade:[0.1,'#fff']});
	$.ajax({
		type : 'GET',
		url : 'ajax_order.php?act=djOrder&id='+id,
		dataType : 'json',
		success : function(data) {
			layer.close(ii);
			if(data.code == 0){
				layer.msg(data.msg, {shadeClose: true});
				listTable();
			}else{
				layer.alert(data.msg, {shadeClose: true});
			}
		},
		error:function(data){
			layer.msg('服务器错误');
			return false;
		}
	});
}
function attachLayerClose(layero, index){
	// 清掉任何可能残留的关闭元素（含解析残缺产生的）
	layero.find('.layui-layer-close').remove();
	// 保证 layero 是定位上下文，否则 absolute 会相对更外层跑偏
	if(layero.css('position') === 'static'){
		layero.css('position', 'relative');
	}
	var $btn = $('<a href="javascript:;" class="od-layer-close" ' +
		'style="position:absolute;right:8px;top:6px;z-index:99999;' +
		'width:34px;height:34px;line-height:32px;text-align:center;' +
		'font-size:24px;font-weight:bold;color:#666;text-decoration:none;' +
		'background:transparent;">&times;</a>');
	$btn.on('click', function(){ layer.close(index); });
	layero.append($btn);
}

// 订单详情弹窗（点击订单列表「商品名称」触发）
// 手机端适配：窄屏宽高占屏、内容可滚动
function showOrderDetail(id) {
	var ii = layer.load(2, {shade:[0.1,'#fff']});
	$.ajax({
		type : 'GET',
		url : 'ajax_order.php?act=order&id='+id,
		dataType : 'json',
		success : function(data) {
			layer.close(ii);
			if(data.code == 0){
				var isMobile = window.innerWidth < 768;
				layer.open({
				  type: 1,
				  title: '订单详情 #' + id,
				  skin: 'layui-layer-rim',
				  area: isMobile ? ['92%', '80%'] : ['620px', 'auto'],
				  // 不用 maxmin：最小化/最大化按钮会占住标题栏右上
				  content: '<div style="max-height:' + (isMobile ? '70vh' : '60vh') + ';overflow-y:auto;-webkit-overflow-scrolling:touch;"><ul class="list-group" style="margin:0;">' + data.data + '</ul></div>',
				  shadeClose: true,
				  // 关键：0 = 不让 layer 生成默认关闭按钮，改由 attachLayerClose 自建
				  closeBtn: 0,
				  success: function(layero, index){
					  attachLayerClose(layero, index);
				  }
				});
			}else{
				layer.alert(data.msg);
			}
		},
		error:function(data){
			layer.close(ii);
			layer.msg('服务器错误');
			return false;
		}
	});
}

function showOrder(id) {
	var ii = layer.load(2, {shade:[0.1,'#fff']});
	$.ajax({
		type : 'GET',
		url : 'ajax_order.php?act=order&id='+id,
		dataType : 'json',
		success : function(data) {
			layer.close(ii);
			if(data.code == 0){
				layer.open({
				  type: 1,
				  title: '订单详情',
				  skin: 'layui-layer-rim',
				  content: data.data,
				  shadeClose: true,
				  // 同样用 closeBtn: 0 + 自建，避免两个 X
				  closeBtn: 0,
				  success: function(layero, index){
					  attachLayerClose(layero, index);
				  }
				});
			}else{
				layer.alert(data.msg);
			}
		},
		error:function(data){
			layer.msg('服务器错误');
			return false;
		}
	});
}
function inputOrder(id) {
	var ii = layer.load(2, {shade:[0.1,'#fff']});
	$.ajax({
		type : 'GET',
		url : 'ajax_order.php?act=order2&id='+id,
		dataType : 'json',
		success : function(data) {
			layer.close(ii);
			if(data.code == 0){
				layer.open({
				  type: 1,
				  title: '修改数据',
				  skin: 'layui-layer-rim',
				  content: data.data,
				  shadeClose: true
				});
			}else{
				layer.alert(data.msg);
			}
		},
		error:function(data){
			layer.msg('服务器错误');
			return false;
		}
	});
}
function inputNum(id) {
	var ii = layer.load(2, {shade:[0.1,'#fff']});
	$.ajax({
		type : 'GET',
		url : 'ajax_order.php?act=order3&id='+id,
		dataType : 'json',
		success : function(data) {
			layer.close(ii);
			if(data.code == 0){
				layer.open({
				  type: 1,
				  title: '修改份数',
				  skin: 'layui-layer-rim',
				  content: data.data,
				  shadeClose: true
				});
			}else{
				layer.alert(data.msg);
			}
		},
		error:function(data){
			layer.msg('服务器错误');
			return false;
		}
	});
}
function refund(id) {
	var ii = layer.load(2, {shade:[0.1,'#fff']});
	$.ajax({
		type : 'POST',
		url : 'ajax_order.php?act=refundInfo',
		data : {id:id},
		dataType : 'json',
		success : function(d) {
			layer.close(ii);
			if(d.code != 0){ layer.alert(d.msg || '读取退款信息失败'); return; }
			if(d.status == 4){ layer.alert('该订单已退款，请勿重复操作'); return; }
			// 没取到利润就不显示对应项：没有提成记录 / 没有供应商（或供货价为 0）
			var hasSite = Number(d.site_profit) > 0;
			var hasSup  = Number(d.sup_profit)  > 0;
			if(!Number(d.can_user) && !hasSite && !hasSup && Number(d.is_faka) != 1){
				layer.alert('该订单没有可退的余额或利润项，无法发起退款'); return;
			}
			var money = Number(d.money).toFixed(2);
			var html2 = '<div style="padding:12px 14px;font-size:14px;line-height:1.6;">'
				+ '<div style="margin-bottom:10px;color:#666;">订单 #' + d.id + ' · 订单金额 ¥' + money + '</div>';
			function row2(chk, aid, label, val, note, disabled){
				html2 += '<div style="margin-bottom:9px;padding:8px 10px;border:1px solid #e9edf3;border-radius:6px;">'
					+ '<label style="display:block;margin:0;font-weight:600;cursor:' + (disabled?'not-allowed':'pointer') + ';">'
					+ '<input type="checkbox" id="' + chk + '"' + (disabled?'':' checked') + (disabled?' disabled':'') + '> ' + label + '</label>'
					+ '<div style="display:flex;align-items:center;gap:6px;margin-top:6px;">'
					+ '<span style="color:#888;font-size:12px;">金额 ¥</span>'
					+ '<input type="number" id="' + aid + '" value="' + Number(val).toFixed(2) + '" step="0.01" min="0" style="flex:1;padding:6px 8px;border:1px solid #d9e0e9;border-radius:5px;font-size:14px;"' + (disabled?' disabled':'') + '>'
					+ '</div>'
					+ (note ? '<div style="color:#999;font-size:11px;margin-top:4px;">' + note + '</div>' : '')
					+ '</div>';
			}
			row2('rf_user','rf_user_m','退余额给用户', d.user_money, d.can_user ? '' : '该订单无注册用户，无法退到余额', !d.can_user);
			if(hasSite) row2('rf_site','rf_site_m','扣除下级分站利润', d.site_profit, '', false);
			if(hasSup)  row2('rf_sup','rf_sup_m','扣除供应商利润', d.sup_profit, '', false);
			if(d.is_faka == 1){
				html2 += '<div style="margin-bottom:9px;padding:8px 10px;border:1px solid #e9edf3;border-radius:6px;">'
					+ '<label style="display:block;margin:0;font-weight:600;cursor:pointer;">'
					+ '<input type="checkbox" id="rf_card"> 卡密改为未使用并重新加入库存（共 ' + d.card_count + ' 张）</label>'
					+ '<div style="color:#999;font-size:11px;margin-top:4px;">勾选后该订单占用的卡密会重新可被购买</div></div>';
			}
			html2 += '<div style="color:#999;font-size:12px;margin-top:6px;">金额可手动改，例如 1 元订单只退 0.90 元；取消勾选即不执行该项。没有利润记录的订单不会显示对应扣除项。</div></div>';
			layer.open({
				type: 1, title: '订单退款', area: ['94%','auto'], maxWidth: 430,
				content: html2, btn: ['确认退款','取消'],
				success: function(layero){
					var pairs = [['rf_user','rf_user_m']];
					if(hasSite) pairs.push(['rf_site','rf_site_m']);
					if(hasSup)  pairs.push(['rf_sup','rf_sup_m']);
					$.each(pairs, function(_,p){
						var $c = layero.find('#'+p[0]);
						if(!$c.length) return;
						$c.on('change', function(){
							layero.find('#'+p[1]).prop('disabled', !this.checked);
						}).trigger('change');
					});
				},
				yes: function(index, layero){
					var f_user = layero.find('#rf_user').length && layero.find('#rf_user').prop('checked') ? 1 : 0;
					var f_site = layero.find('#rf_site').length && layero.find('#rf_site').prop('checked') ? 1 : 0;
					var f_sup  = layero.find('#rf_sup').length  && layero.find('#rf_sup').prop('checked')  ? 1 : 0;
					var f_card = layero.find('#rf_card').length && layero.find('#rf_card').prop('checked') ? 1 : 0;
					var m_user = layero.find('#rf_user_m').length ? (parseFloat(layero.find('#rf_user_m').val()) || 0) : 0;
					var m_site = layero.find('#rf_site_m').length ? (parseFloat(layero.find('#rf_site_m').val()) || 0) : 0;
					var m_sup  = layero.find('#rf_sup_m').length  ? (parseFloat(layero.find('#rf_sup_m').val())  || 0) : 0;
					if(!f_user && !f_site && !f_sup && !f_card){ layer.alert('请至少勾选一项'); return; }
					if(f_user && !(m_user > 0)){ layer.alert('退余额金额必须大于 0'); return; }
					if(f_site && !(m_site > 0)){ layer.alert('分站利润扣除金额必须大于 0'); return; }
					if(f_sup  && !(m_sup  > 0)){ layer.alert('供应商利润扣除金额必须大于 0'); return; }
					var ii2 = layer.load(2, {shade:[0.1,'#fff']});
					$.ajax({
						type : 'POST',
						url : 'ajax_order.php?act=refundCustom',
						data : {id:id, f_user:f_user, f_site:f_site, f_sup:f_sup, f_card:f_card,
							m_user:m_user, m_site:m_site, m_sup:m_sup},
						dataType : 'json',
						success : function(r) {
							layer.close(ii2);
							if(r.code == 0){
								layer.close(index);
								layer.alert(r.msg, {icon:1, shadeClose:true}, function(){ listTable(); });
							}else{
								layer.alert(r.msg, {shadeClose:true});
							}
						},
						error:function(){ layer.close(ii2); layer.msg('服务器错误'); }
					});
				}
			});
		},
		error:function(){ layer.close(ii); layer.msg('服务器错误'); }
	});
}
function dockRefund(id) {
	var content = '<div style="padding:10px 5px;">' +
		'<div style="margin-bottom:10px;padding:8px 12px;background:#fff7e6;border:1px solid #ffd591;border-radius:4px;color:#d48806;font-size:13px;">' +
		'<i class="fa fa-exclamation-circle" style="margin-right:4px;"></i>' +
		'<strong>此操作将通过API向对接站发起退款申请，仅限RSA认证</strong>' +
		'</div>' +
		'<p style="margin-bottom:8px;"><input type="number" id="dock_refund_money" style="width:100%;padding:8px 10px;border:1px solid #d9d9d9;border-radius:4px;font-size:14px;box-sizing:border-box;" placeholder="退款金额"></p>' +
		'<p><textarea id="dock_refund_reason" style="width:100%;padding:8px 10px;border:1px solid #d9d9d9;border-radius:4px;font-size:14px;box-sizing:border-box;height:70px;resize:none;" placeholder="退款原因（必填）"></textarea></p>' +
		'</div>';
	layer.open({
		type: 1,
		title: '对接退款申请',
		area: ['320px', 'auto'],
		content: content,
		btn: ['确定申请', '取消'],
		btn1: function(idx){
			var money = document.getElementById('dock_refund_money').value;
			var reason = document.getElementById('dock_refund_reason').value;
			if(!money || isNaN(money) || parseFloat(money) <= 0){
				layer.msg('退款金额必须大于0', {icon:2, time:2000});
				return false;
			}
			if(!reason || reason.trim() === ''){
				layer.msg('退款原因不能为空', {icon:2, time:2000});
				return false;
			}
			layer.close(idx);
			var ii = layer.load(2, {shade:[0.1,'#fff']});
			$.ajax({
				type : 'POST',
				url : 'ajax_order.php?act=dock_refund',
				data : {id:id, money:money.trim(), reason:reason.trim()},
				dataType : 'json',
				success : function(data) {
					layer.close(ii);
					if(data.code == 0){
						layer.alert(data.msg, {icon:1, title:'申请成功'}, function(){ listTable(); });
					}else{
						layer.alert(data.msg || '未知错误', {icon:2, title:'对接退款失败'});
					}
				},
				error:function(xhr){
					layer.close(ii);
					layer.alert('服务器错误，请稍后重试', {icon:2, title:'请求失败'});
				}
			});
		}
	});
}

function setStatus(name, status, el) {
	if(status==='改状态' || status==='操作订单' || status==='' || isNaN(parseInt(status,10))){ return false; }
	// 弹窗类操作：先把下拉复位到占位项，否则取消弹窗后
	// select 仍停在「退款」，再次选同一项不会触发 onchange，弹窗打不开
	if(el && (status==6 || status==7 || status==1)) el.selectedIndex = 0;
	if(status==6){
		refund(name);
		return false;
	}
	if(status==7){
		dockRefund(name);
		return false;
	}
	// 选择"已完成"时弹出填写发货信息对话框，保存后自动将订单标记为已完成
	if(status==1){
		manualDelivery(name);
		return false;
	}
	var ii = layer.load(2, {shade:[0.1,'#fff']});
	$.ajax({
		type : 'get',
		url : 'ajax_order.php',
		data : 'act=setStatus&name=' + name + '&status=' + status,
		dataType : 'json',
		success : function(ret) {
			layer.close(ii);
			if (ret['code'] != 200) {
				alert(ret['msg'] ? ret['msg'] : '操作失败');
			}
			listTable();
		},
		error:function(data){
			layer.msg('服务器错误');
			return false;
		}
	});
}
// 手动发货：填写发货信息并自动将订单状态改为已完成
function manualDelivery(id) {
	var ii = layer.load(2, {shade:[0.1,'#fff']});
	$.ajax({
		type : 'POST',
		url : 'ajax_order.php?act=result',
		data : {id:id},
		dataType : 'json',
		success : function(data) {
			layer.close(ii);
			if(data.code == 0){
				var pro = layer.prompt({title: '填写发货信息（手动发货内容将展示给用户）', value: data.result, formType: 2, shadeClose: true}, function(text, index){
					var ii = layer.load(2, {shade:[0.1,'#fff']});
					$.ajax({
						type : 'POST',
						url : 'ajax_order.php?act=setresult',
						data : {id:id,result:text},
						dataType : 'json',
						success : function(data) {
							if(data.code == 0){
								// 保存发货信息后，再将订单状态更新为已完成（不清理result）
								$.ajax({
									type : 'get',
									url : 'ajax_order.php',
									data : 'act=setStatus&name=' + id + '&status=1',
									dataType : 'json',
									success : function(ret) {
										layer.close(ii);
										layer.close(pro);
										if (ret['code'] != 200) {
											layer.alert(ret['msg'] ? ret['msg'] : '发货信息已保存，但状态更新失败', {shadeClose: true});
										} else {
											layer.msg('发货成功',{time:1000,icon:1});
										}
										listTable();
									},
									error:function(data){
										layer.close(ii);
										layer.msg('服务器错误');
										return false;
									}
								});
							}else{
								layer.close(ii);
								layer.alert(data.msg, {shadeClose: true});
							}
						},
						error:function(data){
							layer.close(ii);
							layer.msg('服务器错误');
							return false;
						}
					});
				});
			}else{
				layer.alert(data.msg);
			}
		},
		error:function(data){
			layer.msg('服务器错误');
			return false;
		}
	});
}
function setResult(id,title) {
	var title = title || '异常原因';
	var ii = layer.load(2, {shade:[0.1,'#fff']});
	$.ajax({
		type : 'POST',
		url : 'ajax_order.php?act=result',
		data : {id:id},
		dataType : 'json',
		success : function(data) {
			layer.close(ii);
			if(data.code == 0){
				var pro = layer.prompt({title: '填写'+title, value: data.result, formType: 2, shadeClose: true}, function(text, index){
					var ii = layer.load(2, {shade:[0.1,'#fff']});
				$.ajax({
					type : 'POST',
					url : 'ajax_order.php?act=setresult',
					data : {id:id,result:text},
					dataType : 'json',
					success : function(data) {
						layer.close(ii);
						if(data.code == 0){
							layer.close(pro);
							layer.msg('填写'+title+'成功',{time:500,icon:1});
						}else{
							layer.alert(data.msg, {shadeClose: true});
						}
					},
					error:function(data){
						layer.msg('服务器错误');
						return false;
					}
				});
			});
			}else{
				layer.alert(data.msg);
			}
		},
		error:function(data){
			layer.msg('服务器错误');
			return false;
		}
	});
}
function saveOrder(id) {
	var inputvalue=$("#inputvalue").val();
	if(inputvalue=='' || $("#inputvalue2").val()=='' || $("#inputvalue3").val()=='' || $("#inputvalue4").val()=='' || $("#inputvalue5").val()==''){layer.alert('请确保每项不能为空！');return false;}

	$('#save').val('Loading');
	var ii = layer.load(2, {shade:[0.1,'#fff']});
	$.ajax({
		type : "POST",
		url : "ajax_order.php?act=editOrder",
		data : {id:id,inputvalue:inputvalue,inputvalue2:$("#inputvalue2").val(),inputvalue3:$("#inputvalue3").val(),inputvalue4:$("#inputvalue4").val(),inputvalue5:$("#inputvalue5").val()},
		dataType : 'json',
		success : function(data) {
			layer.close(ii);
			if(data.code == 0){
				layer.msg('保存成功！');
				listTable();
			}else{
				layer.alert(data.msg);
			}
			$('#save').val('保存');
		} 
	});
}
function saveOrderNum(id) {
	var num=$("#num").val();
	if(num==''){layer.alert('请确保每项不能为空！');return false;}
	$('#save').val('Loading');
	var ii = layer.load(2, {shade:[0.1,'#fff']});
	$.ajax({
		type : "POST",
		url : "ajax_order.php?act=editOrderNum",
		data : {id:id,num:num},
		dataType : 'json',
		success : function(data) {
			layer.close(ii);
			if(data.code == 0){
				layer.msg('保存成功！');
				listTable();
			}else{
				layer.alert(data.msg);
			}
			$('#save').val('保存');
		} 
	});
}
$(document).ready(function(){
	listTable();
	$('.input-datepicker, .input-daterange').datepicker({
        format: 'yyyy-mm-dd',
		autoclose: true,
        clearBtn: true,
        language: 'zh-CN'
    });
	$("#pagesize").change(function () {
		var size = $(this).val();
		pagesize = size;
		listTable();
	});
})

var ordersucc=0;
var orderfail=0;
function onekeyDj() {
	var confirmobj = layer.confirm('此操作会将当前页面所有对接状态<font color="red">失败</font>的订单重新提交，是否确定继续？', {
	  btn: ['确定','取消']
	}, function(){
	  djOrder2()
	}, function(){
	  layer.close(confirmobj);
	});
}
function djOrder2() {
	if($(".resubmit").length <= 0){
		layer.alert('一键补单完成！成功:'+ordersucc+'个，失败:'+orderfail+'个', {icon:1}, function(){
			ordersucc=0;orderfail=0;
			listTable();
		});
		return;
	}else{
		var obj = $(".resubmit").first();
		var orderid = obj.attr('data-id');
		layer.msg('正在重新提交订单ID:'+orderid, {icon: 16,time: 10000,shade:[0.3, "#000"]});
		$.ajax({
			type : 'GET',
			url : 'ajax_order.php?act=djOrder&id='+orderid,
			dataType : 'json',
			success : function(data) {
				if(data.code == 0){
					ordersucc++;
					layer.msg(data.msg, {icon:1});
				}else{
					orderfail++;
					layer.msg(data.msg, {icon:2});
				}
				obj.removeClass('resubmit');
				djOrder2();
			},
			error:function(data){
				layer.msg('服务器错误');
				return false;
			}
		});
	}
}