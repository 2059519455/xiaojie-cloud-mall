
var pagesize = 30;

var dstatus = 0;
function listTable(query){
	var url = window.document.location.href.toString();
	var queryString = url.split("?")[1];
	query = query || queryString;
	if(query == 'start' || query == undefined){
		query = '';
		history.replaceState({}, null, './payorder.php?'+query);
	}else if(query != undefined){
		history.replaceState({}, null, './payorder.php?'+query);
	}
	layer.closeAll();
	var ii = layer.load(2, {shade:[0.1,'#fff']});
	$.ajax({
		type : 'GET',
		url : 'payorder-table.php?dstatus='+dstatus+'&num='+pagesize+'&'+query,
		dataType : 'html',
		cache : false,
		success : function(data) {
			layer.close(ii);
			$("#listTable").html(data)
		},
		error:function(data){
			layer.msg('服务器错误');
		}
	});
}
function searchItem(){
	var column=$("select[name='column']").val();
	var kw=$("input[name='kw']").val();
	var type=$("select[name='type']").val();
	if(kw==''){
		listTable('type='+type);
	}else{
		listTable('type='+type+'&column='+column+'&kw='+kw);
	}
	return false;
}
function clearItem(){
	$("input[name='kw']").val('');
	$("select[name='type']").val('all');
	listTable('start')
}
function fillOrder(trade_no) {
	var confirmobj = layer.confirm('你确定要将此订单状态修改为已完成并补单吗？', {
	  btn: ['确定','取消']
	}, function(){
	  var ii = layer.load(2, {shade:[0.1,'#fff']});
	  $.ajax({
		type : 'POST',
		url : 'ajax_order.php?act=fillPayOrder',
		data : {trade_no: trade_no},
		dataType : 'json',
		success : function(data) {
			layer.close(ii);
			if(data.code == 0){
				layer.alert(data.msg, {icon:1}, function(){listTable();});	
			}else{
				layer.alert(data.msg);
			}
		},
		error:function(data){
			layer.msg('服务器错误');
		}
	  });
	}, function(){
	  layer.close(confirmobj);
	});
}
function delOrder(trade_no) {
	var confirmobj = layer.confirm('你确定要删除此支付记录吗？', {
	  btn: ['确定','取消']
	}, function(){
	  $.ajax({
		type : 'POST',
		url : 'ajax_order.php?act=delPayOrder',
		data : {trade_no: trade_no},
		dataType : 'json',
		success : function(data) {
			if(data.code == 0){
				layer.msg('删除成功');
				listTable();
			}else{
				layer.alert(data.msg);
			}
		},
		error:function(data){
			layer.msg('服务器错误');
		}
	  });
	}, function(){
	  layer.close(confirmobj);
	});
}
// 批量删除支付记录
function payCheckedList(){
	var arr = [];
	$('#listTable .pay-chk:checked').each(function(){ arr.push($(this).val()); });
	return arr;
}
function syncPayChk(){
	var all = $('#listTable .pay-chk').length;
	var n = payCheckedList().length;
	$('#payChkCount').text('已选 ' + n + ' 条');
	$('#payChkAll, #payChkAll2').prop('checked', all > 0 && n === all);
}
function delSelectedPay(){
	var arr = payCheckedList();
	if(arr.length === 0){ layer.msg('请先勾选要删除的支付记录'); return; }
	layer.confirm('确定要删除选中的 <b>' + arr.length + '</b> 条支付记录吗？<br/><span style="color:#d9534f;">删除后不可恢复</span>', {
		btn: ['确定删除','取消'], title: '批量删除'
	}, function(idx){
		var ii = layer.load(2, {shade:[0.1,'#fff']});
		$.ajax({
			type : 'POST',
			url : 'ajax_order.php?act=delPayOrder',
			data : { 'trade_no[]' : arr },
			dataType : 'json',
			success : function(data){
				layer.close(ii); layer.close(idx);
				if(data.code == 0){
					layer.msg(data.msg, {icon:1});
					listTable();
				}else{
					layer.alert(data.msg);
				}
			},
			error : function(){ layer.close(ii); layer.msg('服务器错误'); }
		});
	});
}
$(document).on('change', '#payChkAll, #payChkAll2', function(){
	$('#listTable .pay-chk').prop('checked', $(this).prop('checked'));
	$('#payChkAll, #payChkAll2').prop('checked', $(this).prop('checked'));
	syncPayChk();
});
$(document).on('change', '#listTable .pay-chk', syncPayChk);
$(document).ready(function(){
	listTable();
	$("#dstatus").change(function () {
		var val = $(this).val();
		dstatus = val;
		listTable();
	});
	$("#pagesize").change(function () {
		var size = $(this).val();
		pagesize = size;
		listTable();
	});
})