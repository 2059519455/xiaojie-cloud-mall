<?php
// 订单管理（内容域）：鉴权统一走 Auth，查询参数统一严格清洗。
require __DIR__ . '/bootstrap.php';

use sup\Auth;

$title = "订单管理";
include "./head.php";
if (!Auth::isLogin()) {
	exit("<script language='javascript'>window.location.href='./login.php';</script>");
}
$sid = Auth::sid();
?><style>
td.wbreak{max-width:420px;word-break:break-all;}
#orderItem .orderTitle{word-break:keep-all;}
#orderItem .orderContent{word-break:break-all;}
.form-inline .form-control {
    display: inline-block;
    width: auto;
    vertical-align: middle;
}
.form-inline .form-group {
    display: inline-block;
    margin-bottom: 0;
    vertical-align: middle;
}
.dates{max-width: 120px;}
.input-group-addon{min-width: unset;}
</style>
<link href="../assets/appui/css/datepicker.css" rel="stylesheet">
<div class="wrapper">
  <div class="col-sm-12">
<div class="panel panel-default">
<div class="modal fade" id="search2" tabindex="-1" role="dialog" aria-labelledby="myModalLabel"
aria-hidden="true" style="display: none;">
	<div class="modal-dialog">
		<div class="modal-content">
			<div class="modal-header">
				<button type="button" class="close" data-dismiss="modal">
					<span aria-hidden="true">
						&times;
					</span>
					<span class="sr-only">
						Close
					</span>
				</button>
				<h4 class="modal-title" id="myModalLabel">
					订单状态说明
				</h4>
			</div>
			<div class="modal-body">
			<?php echo $conf["gg_search"];?>			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-default" data-dismiss="modal">
					关闭
				</button>
			</div>
		</div>
	</div>
</div>
<div class="modal fade" id="search" tabindex="-1" role="dialog" aria-labelledby="myModalLabel"
aria-hidden="true" style="display: none;">
	<div class="modal-dialog">
		<div class="modal-content">
			<div class="modal-header">
				<button type="button" class="close" data-dismiss="modal">
					<span aria-hidden="true">
						&times;
					</span>
					<span class="sr-only">
						Close
					</span>
				</button>
				<h4 class="modal-title" id="myModalLabel">
					搜索订单
				</h4>
			</div>
			<div class="modal-body">
				<form action="list.php" method="GET">
					<input type="text" class="form-control" name="kw" placeholder="请输入下单账号">
					<br/>
					<input type="submit" class="btn btn-primary btn-block" value="搜索">
				</form>
			</div>
			<div class="modal-footer">
				<button type="button" class="btn btn-default" data-dismiss="modal">
					关闭
				</button>
			</div>
		</div>
	</div>
</div>
<?php 
// 供货商订单按其名下商品归属关联（订单.tid -> 商品.goods_sid），
// 不再用 userid=供货商sid（userid 实为买家标识）或已废弃的 power/sid 字段。
$sqls = "A.tid IN (SELECT tid FROM pre_tools WHERE goods_sid='" . intval($sid) . "')";
$links = "";
// 商品维度筛选：点某商品的"订单"时只显示该商品订单（须归属本供货商，防越权）
$_tid = isset($_GET["tid"]) ? intval($_GET["tid"]) : 0;
if ($_tid > 0) {
    $_own = intval($DB->getColumn("SELECT COUNT(*) FROM pre_tools WHERE tid=:tid AND goods_sid=:sid", array(':tid'=>$_tid, ':sid'=>intval($sid))));
    if ($_own > 0) {
        $sqls .= " AND A.tid='" . $_tid . "'";
        $links .= "&tid=" . $_tid;
    }
}
// 日期参数仅接受 YYYY-MM-DD，杜绝拼接注入
$starttime = isset($_GET["starttime"]) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET["starttime"]) ? $_GET["starttime"] : '';
$endtime = isset($_GET["endtime"]) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET["endtime"]) ? $_GET["endtime"] : '';
if ($starttime !== '' || $endtime !== '') {
	if ($starttime !== '') {
		$sqls .= " AND A.addtime>='" . $starttime . " 00:00:00'";
		$links .= "&starttime=" . $starttime;
	}
	if ($endtime !== '') {
		$sqls .= " AND A.addtime<='" . $endtime . " 23:59:59'";
		$links .= "&endtime=" . $endtime;
	}
}
$kwRaw = isset($_GET["kw"]) ? trim($_GET["kw"]) : '';
if ($kwRaw !== '') {
	$kw = daddslashes($kwRaw);
	$sql = " (A.`input`='" . $kw . "' OR A.`id`='" . $kw . "' OR A.`tradeno`='" . $kw . "') AND " . $sqls;
	$numrows = $DB->getColumn("SELECT count(*) FROM pre_orders A WHERE" . $sql);
	$kwShow = htmlspecialchars($kwRaw, ENT_QUOTES, 'UTF-8');
	$con = "\r\n\t<div class=\"panel-heading font-bold\" style=\"background-color: #9999CC;color: white;\"> " . $kwShow . " 订单查询 - [<a href=\"list.php\" style=\"color:#fff00f\">查看全部</a>]</div>\r\n\t<div class=\"well well-sm\" style=\"margin: 0;\">包含 " . $kwShow . " 的共有 <b>" . $numrows . "</b> 个订单</div>\r\n\t<div class=\"wrapper\">";
	$link = "&kw=" . urlencode($kwRaw) . $links;
} else {
	$sql = " " . $sqls;
	$type = isset($_GET["type"]) ? intval($_GET["type"]) : -1;
	if ($type >= 0) {
		$sql .= " AND `status`='" . $type . "'";
		$links .= "&type=" . $type;
		$numrows = $DB->getColumn("SELECT count(*) FROM pre_orders A WHERE" . $sql);
		$con = "\r\n\t<div class=\"panel-heading font-bold\" style=\"background-color: #9999CC;color: white;\">订单查询 - [<a href=\"list.php\" style=\"color:#fff00f\">查看全部</a>]</div>\r\n\t<div class=\"well well-sm\" style=\"margin: 0;\">" . display_zt($type) . " 状态的共有 <b>" . $numrows . "</b> 个订单</div>\r\n\t<div class=\"wrapper\">";
	} else {
		$numrows = $DB->getColumn("SELECT count(*) FROM pre_orders A WHERE" . $sql);
		$ondate = $DB->getColumn("SELECT count(*) FROM pre_orders A WHERE status=1 AND" . $sql);
		$ondate2 = $DB->getColumn("SELECT count(*) FROM pre_orders A WHERE status=2 AND" . $sql);
		$con = "\r\n\t<div class=\"panel-heading font-bold\" style=\"background-color: #9999CC;color: white;\">订单查询</div>\r\n\t<div class=\"well well-sm\" style=\"margin: 0;\">共有 <b>" . $numrows . "</b> 个订单，其中已完成的有 <b>" . $ondate . "</b> 个，正在处理的有 <b>" . $ondate2 . "</b> 个。</div>\r\n\t<div class=\"wrapper\">";
	}
	$link = $links;
}
echo $con;
?><form action="./list.php" method="GET" class="form-inline">
  <div class="form-group">
    <label><b>搜索订单</b></label>
    <input type="text" class="form-control" name="kw" placeholder="请输入下单账号或订单号" value="">
	<div class="input-group input-daterange">
	<input type="text" id="starttime" name="starttime" class="form-control dates" placeholder="开始日期" autocomplete="off" title="留空则不限时间范围" value="<?php echo isset($_GET["starttime"]) ? htmlspecialchars($_GET["starttime"], ENT_QUOTES, 'UTF-8') : '';?>">
	<span class="input-group-addon" onclick="$('#starttime').val('');$('#endtime').val('');" title="清除"><i class="fa fa-chevron-right"></i></span>
	<input type="text" id="endtime" name="endtime" class="form-control dates" placeholder="结束日期" autocomplete="off" title="留空则不限时间范围" value="<?php echo isset($_GET["endtime"]) ? htmlspecialchars($_GET["endtime"], ENT_QUOTES, 'UTF-8') : '';?>">
	</div>
	<select name="type" class="form-control"><option value="-1">全部状态</option><option value="0">待处理</option><option value="2">正在处理</option><option value="1">已完成</option><option value="3">异常</option><option value="4">已退单</option></select>
	<button type="submit" class="btn btn-info"><i class="fa fa-search"></i>&nbsp;搜索</button>
	<a href="#" data-toggle="modal" data-target="#search2" id="search2" class="btn btn-success"><i class="fa fa-exclamation-circle"></i>&nbsp;订单状态说明</a>
  </div>
</form>
			</div>
			<div class="table-responsive">
				<table class="table table-striped b-t b-light">
					<thead>
						<tr>
							<th>
								操作
							</th>
							<th>
								订单ID
							</th>
							<th>
								商品名称
							</th>
							<th>
								下单信息
							</th>
							<th>
								份数
							</th>
							<th>
								下单时间
							</th>
							<th>
								状态
							</th>
						</tr>
					</thead>
					<tbody>
						
<?php 
$pagesize = 30;
$pages = ceil($numrows / $pagesize);
$page = isset($_GET["page"]) ? intval($_GET["page"]) : 1;
$offset = $pagesize * ($page - 1);
$rs = $DB->query("SELECT A.*,B.name FROM pre_orders A left join pre_tools B on A.tid=B.tid WHERE" . $sql . " ORDER BY id DESC LIMIT " . $offset . "," . $pagesize);
while ($res = $rs->fetch()) {
	// 供货商对自己商品的订单有完整查看权（需按下单账号处理订单），不再按 userid 遮蔽
	$input = $res["input"];
	$skey = md5($res["id"] . SYS_KEY . $res["id"]);
	echo "<tr>\r\n\t<td>\r\n\t\t\t\t\t\t\t\t<a href=\"javascript:showOrder(" . $res["id"] . ",'" . $skey . "')\" title=\"查看订单详细\" class=\"btn btn-info btn-xs\">详细</a>\r\n\t\t\t\t\t\t\t</td>\r\n\t\t\t\t\t\t\t<td>\r\n\t\t\t\t\t\t\t\t" . $res["id"] . "\r\n\t\t\t\t\t\t\t</td>\r\n\t\t\t\t\t\t\t<td>\r\n\t\t\t\t\t\t\t\t" . $res["name"] . "\r\n\t\t\t\t\t\t\t</td>\r\n\t\t\t\t\t\t\t<td class=\"wbreak\">\r\n\t\t\t\t\t\t\t\t" . htmlspecialchars($input, ENT_QUOTES, 'UTF-8') . "\r\n\t\t\t\t\t\t\t</td>\r\n\t\t\t\t\t\t\t<td>\r\n\t\t\t\t\t\t\t\t" . $res["value"] . "\r\n\t\t\t\t\t\t\t</td>\r\n\t\t\t\t\t\t\t<td>\r\n\t\t\t\t\t\t\t\t" . $res["addtime"] . "\r\n\t\t\t\t\t\t\t</td>\r\n\t\t\t\t\t\t\t<td>\r\n\t\t\t\t\t\t\t\t<font color=green>\r\n\t\t\t\t\t\t\t\t\t" . display_zt($res["status"]) . "\r\n\t\t\t\t\t\t\t\t</font>\r\n\t\t\t\t\t\t\t</td>\r\n\t\t\t\t\t\t</tr>";
}
?>					</tbody>
				</table>
			</div>
			<center>
<ul class="pagination"  style="margin-left:1em"><?php 
$first = 1;
$prev = $page - 1;
$next = $page + 1;
$last = $pages;
if ($page > 1) {
	echo "<li><a href=\"list.php?page=" . $first . $link . "\">首页</a></li>";
	echo "<li><a href=\"list.php?page=" . $prev . $link . "\">&laquo;</a></li>";
} else {
	echo "<li class=\"disabled\"><a>首页</a></li>";
	echo "<li class=\"disabled\"><a>&laquo;</a></li>";
}
$start = $page - 10 > 1 ? $page - 10 : 1;
$end = $page + 10 < $pages ? $page + 10 : $pages;
for ($i = $start; $i < $page; $i++) {
	echo "<li><a href=\"list.php?page=" . $i . $link . "\">" . $i . "</a></li>";
}
echo "<li class=\"disabled\"><a>" . $page . "</a></li>";
for ($i = $page + 1; $i <= $end; $i++) {
	echo "<li><a href=\"list.php?page=" . $i . $link . "\">" . $i . "</a></li>";
}
if ($page < $pages) {
	echo "<li><a href=\"list.php?page=" . $next . $link . "\">&raquo;</a></li>";
	echo "<li><a href=\"list.php?page=" . $last . $link . "\">尾页</a></li>";
} else {
	echo "<li class=\"disabled\"><a>&raquo;</a></li>";
	echo "<li class=\"disabled\"><a>尾页</a></li>";
}
?></ul></center>	</div>
</div>
<?php 
include "./foot.php";
?><script src="//lib.baomitu.com/bootstrap-datepicker/1.9.0/js/bootstrap-datepicker.min.js"></script>
<script src="//lib.baomitu.com/bootstrap-datepicker/1.9.0/locales/bootstrap-datepicker.zh-CN.min.js"></script>
<script>
// 复制文本函数
function copyResult(text, btn) {
    // 将HTML中的<br/>转换为换行符
    var plainText = text.replace(/<br\s*\/?>/gi, '\n').replace(/<[^>]+>/g, '');
    // 创建临时textarea
    var textarea = document.createElement('textarea');
    textarea.value = plainText;
    textarea.style.position = 'fixed';
    textarea.style.opacity = '0';
    document.body.appendChild(textarea);
    textarea.select();
    try {
        document.execCommand('copy');
        layer.msg('复制成功', {icon: 1, time: 1500});
    } catch (e) {
        layer.msg('复制失败，请手动复制', {icon: 2, time: 1500});
    }
    document.body.removeChild(textarea);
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
				item += '<tr><td colspan="6" style="text-align:center" class="orderTitle"><b>订单基本信息</b></td></tr><tr class="orderTitle"><td class="info" class="orderTitle">订单编号</td><td colspan="5" class="orderContent">'+id+'</td></tr><tr><td class="info" class="orderTitle">商品名称</td><td colspan="5" class="orderContent">'+data.name+'</td></tr><tr><td class="info">订单金额</td class="orderTitle"><td colspan="5" class="orderContent">'+data.money+'元</td></tr><tr><td class="info">购买时间</td class="orderTitle"><td colspan="5">'+data.date+'</td></tr><tr><td class="info" class="orderTitle">下单信息</td><td colspan="5" class="orderContent">'+data.inputs+'</td><tr><td class="info" class="orderTitle">订单状态</td><td colspan="5" class="orderContent">'+status[data.status]+'</td></tr>';
				// 申请退款独立于「投诉订单按钮」开关，避免后台没开投诉时退款入口一起消失
				var orderOps = '';
				if(data.complain){
					orderOps += '<a href="./workorder.php?my=add&orderid='+id+'&skey='+skey+'" target="_blank" onclick="return checklogin('+data.islogin+')" class="btn btn-xs btn-default">投诉订单</a>';
				}
				if(data.selfrefund == 1 && data.islogin == 1 && (data.status == 0 || data.status == 3)){
					orderOps += '&nbsp;<a onclick="return apply_refund('+id+',\''+skey+'\','+(data.money||0)+')\" class="btn btn-xs btn-danger">申请退款</a>';
				}
				if(orderOps !== ''){
					item += '<tr><td class="info" class="orderTitle">订单操作</td><td class="orderContent">'+orderOps+'</td></tr>';
				}
				if(data.list && data.list.order_state){
					item += '<tr><td colspan="6" style="text-align:center" class="orderTitle"><b>订单实时状态</b></td><tr><td class="warning">下单数量</td><td>'+data.list.num+'</td><td class="warning">下单时间</td><td colspan="3">'+data.list.add_time+'</td></tr><tr><td class="warning">初始数量</td><td>'+data.list.start_num+'</td><td class="warning">当前数量</td><td>'+data.list.now_num+'</td><td class="warning">订单状态</td><td><font color=blue>'+data.list.order_state+'</font></td></tr>';
				}else if(data.kminfo){
					item += '<tr><td colspan="6" style="text-align:center" class="orderTitle"><b>以下是你的卡密信息</b></td><tr><td colspan="6" class="orderContent"><span id="kminfo_text">'+data.kminfo+'</span></td></tr><tr><td colspan="6" style="text-align:center"><button class="btn btn-info btn-sm" onclick="copyResult(document.getElementById(\'kminfo_text\').innerHTML, this)"><i class="fa fa-copy"></i> 复制卡密</button></td></tr>';
				}else if(data.result){
					item += '<tr><td colspan="6" style="text-align:center" class="orderTitle"><b>处理结果</b></td><tr><td colspan="6" class="orderContent"><span id="result_text">'+data.result+'</span></td></tr><tr><td colspan="6" style="text-align:center"><button class="btn btn-info btn-sm" onclick="copyResult(document.getElementById(\'result_text\').innerHTML, this)"><i class="fa fa-copy"></i> 复制结果</button></td></tr>';
				}
				if(data.desc){
					item += '<tr><td colspan="6" style="text-align:center" class="orderTitle"><b>商品简介</b></td><tr><td colspan="6" class="orderContent">'+data.desc+'</td></tr>';
				}
				item += '</table>';
				var area = [$(window).width() > 480 ? '480px' : '100%', ';max-height:100%'];
				layer.open({
				  type: 1,
				  area: area,
				  title: '订单详细信息',
				  skin: 'layui-layer-rim',
				  content: item
				});
			}else{
				layer.alert(data.msg);
			}
		}
	});
}
function checklogin(islogin){
	if(islogin==1){
		return true;
	}else{
		var confirmobj = layer.confirm('为方便反馈处理结果，投诉订单前请先登录网站！', {
		  btn: ['登录','注册','取消']
		}, function(){
			window.location.href='./login.php';
		}, function(){
			window.location.href='./reg.php';
		}, function(){
			layer.close(confirmobj);
		});
		return false;
	}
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
$(document).ready(function(){
	$('.input-datepicker, .input-daterange').datepicker({
        format: 'yyyy-mm-dd',
		autoclose: true,
        clearBtn: true,
        language: 'zh-CN'
    });
})
</script>
</body>
</html><?php 
function display_zt($zt)
{
	if ($zt == 1) {
		return "<font color=green>已完成</font>";
	} elseif ($zt == 2) {
		return "<font color=orange>正在处理</font>";
	} elseif ($zt == 3) {
		return "<font color=red>异常</font>";
	} elseif ($zt == 4) {
		return "<font color=grey>已退款</font>";
	} else {
		return "<font color=blue>待处理</font>";
	}
}