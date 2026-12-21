<?php
// 发卡库存管理（内容域薄控制器）
// 批量上下架/删除统一走 sup\Goods，强制 goods_sid 归属校验，杜绝越权。
require __DIR__ . '/bootstrap.php';

use sup\Auth;
use sup\Goods;

$title = "发卡库存管理";
include "./head.php";
if (!Auth::isLogin()) {
	exit("<script language='javascript'>window.location.href='./login.php';</script>");
}
if (!Auth::bondOk()) {
	exit("<script>layer.alert('您当前未缴纳保证金，正在为您跳转…',{icon:0},function(){window.location.href='./bond.php';});</script>");
}
$sid = Auth::sid();
?>    <div class="col-md-12 center-panel panel-default" style="float: none;">
<?php 
$select = "<option value=\"0\">所有</option>";
foreach (Goods::categories() as $res) {
	$select .= "<option value=\"" . $res["cid"] . "\">" . $res["name"] . "</option>";
}
$my = isset($_GET["my"]) ? $_GET["my"] : null;
if ($my == "move") {
	if (!checkRefererHost()) exit;
	$op = intval(isset($_POST["cid"]) ? $_POST["cid"] : 0);
	$map = array(-1 => 'on', -2 => 'off', -3 => 'delete');
	if (!isset($map[$op])) {
		exit("<script language='javascript'>layer.alert('请选择分类',{icon:2},function(){history.go(-1);});</script>");
	}
	$i = Goods::batchTool($sid, isset($_POST["checkbox"]) ? $_POST["checkbox"] : array(), $map[$op]);
	\sup\Audit::log($sid, 'goods_batch', '批量操作' . $map[$op] . ' ' . $i . '件', $clientip);
	exit("<script language='javascript'>layer.alert('成功操作" . $i . "个商品',{icon:1},function(){history.go(-1);});</script>");
} else {
	$cid = isset($_GET["cid"]) ? intval($_GET["cid"]) : 0;
	$tid = isset($_GET["tid"]) ? intval($_GET["tid"]) : 0;
	$link = '';
	if ($cid > 0) { $link = "&cid=" . $cid; }
	elseif ($tid > 0) { $link = "&tid=" . $tid; }
	?><div class="panel panel-default">
<div class="panel-heading">
<form action="fakalist.php" method="GET" class="form-inline">
  <div class="form-group">
    <select name="cid" class="form-control" default="<?php echo isset($_GET["cid"]) ? htmlspecialchars($_GET["cid"], ENT_QUOTES, 'UTF-8') : '';?>"><?php echo $select;?></select>
  </div>
  <button type="submit" class="btn btn-primary">进入分类</button>&nbsp;
</form>
</div>
    <div class="panel-body">
	  <form name="form1" method="post" action="fakalist.php?my=move">
	  <div class="table-responsive">
        <table class="table table-striped">
          <thead><tr><th>ID</th><th>商品名称</th><th>剩余卡密</th><th>已售出</th><th>状态</th><th>操作</th></tr></thead>
          <tbody>
<?php 
	$page = isset($_GET["page"]) ? intval($_GET["page"]) : 1;
	$faka = Goods::fakaTools($sid, $cid, $tid, $page, 30);
	$pages = $faka['pages'];
	$page = $faka['page'];
	foreach ($faka['rows'] as $res) {
		echo "<tr><td><input type=\"checkbox\" name=\"checkbox[]\" id=\"list1\" value=\"" . $res["tid"] . "\" onClick=\"unselectall1()\"><b>" . $res["tid"] . "</b></td><td>" . $res["name"] . "</td><td>" . $res["leftcount"] . "</td><td>" . $res["sellcount"] . "</td><td>" . ($res["active"] == 1 ? "<span class=\"btn btn-xs btn-success\" onclick=\"setActive(" . $res["tid"] . ",0)\">上架中</span>" : "<span class=\"btn btn-xs btn-warning\" onclick=\"setActive(" . $res["tid"] . ",1)\">已下架</span>") . "</td><td><a href=\"./fakakms.php?tid=" . $res["tid"] . "\" class=\"btn btn-info btn-xs\">查看卡密</a>&nbsp;<a href=\"./fakakms.php?my=add&tid=" . $res["tid"] . "\" class=\"btn btn-success btn-xs\">加卡</a>&nbsp;<a href=\"./list.php?tid=" . $res["tid"] . "\" class=\"btn btn-warning btn-xs\">订单</a>&nbsp;<a href=\"./shopedit.php?my=delete&tid=" . $res["tid"] . "\" class=\"btn btn-xs btn-danger\" onclick=\"return supConfirm(this,'确定要删除此商品吗？删除后不可恢复！');\">删除</a></td></tr>\r\n";
	}
	?>          </tbody>
        </table>
<input name="chkAll1" type="checkbox" id="chkAll1" onClick="this.value=check1(this.form.list1)" value="checkbox">&nbsp;全选&nbsp;
<select name="cid"><option selected>批量操作</option><option value="-1">&gt;改为上架中</option><option value="-2">&gt;改为已下架</option><option value="-3">&gt;删除选中</option></select>
<input type="submit" name="Submit" value="确定">
</div>
</form>
<script src="<?php echo $cdnpublic;?>layer/3.1.1/layer.js"></script>
<script>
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

function setActive(tid,active) {
	$.ajax({
		type : 'GET',
		url : 'ajax_shop.php?act=setTools&tid='+tid+'&active='+active,
		dataType : 'json',
		success : function(data) {
			window.location.reload();
		},
		error:function(data){
			layer.msg('服务器错误');
			return false;
		}
	});
}
function sort(cid,tid,sort) {
	$.ajax({
		type : 'GET',
		url : 'ajax_shop.php?act=setToolSort&cid='+cid+'&tid='+tid+'&sort='+sort,
		dataType : 'json',
		success : function(data) {
			window.location.reload();
		},
		error:function(data){
			layer.msg('服务器错误');
			return false;
		}
	});
}
var items = $("select[default]");
for (i = 0; i < items.length; i++) {
	$(items[i]).val($(items[i]).attr("default")||0);
}
</script>

<ul class="pagination"><?php 
	$first = 1;
	$prev = $page - 1;
	$next = $page + 1;
	$last = $pages;
	if ($page > 1) {
		echo "<li><a href=\"fakalist.php?page=" . $first . $link . "\">首页</a></li>";
		echo "<li><a href=\"fakalist.php?page=" . $prev . $link . "\">&laquo;</a></li>";
	} else {
		echo "<li class=\"disabled\"><a>首页</a></li>";
		echo "<li class=\"disabled\"><a>&laquo;</a></li>";
	}
	$start = $page - 10 > 1 ? $page - 10 : 1;
	$end = $page + 10 < $pages ? $page + 10 : $pages;
	for ($i = $start; $i < $page; $i++) {
		echo "<li><a href=\"fakalist.php?page=" . $i . $link . "\">" . $i . "</a></li>";
	}
	echo "<li class=\"disabled\"><a>" . $page . "</a></li>";
	for ($i = $page + 1; $i <= $end; $i++) {
		echo "<li><a href=\"fakalist.php?page=" . $i . $link . "\">" . $i . "</a></li>";
	}
	if ($page < $pages) {
		echo "<li><a href=\"fakalist.php?page=" . $next . $link . "\">&raquo;</a></li>";
		echo "<li><a href=\"fakalist.php?page=" . $last . $link . "\">尾页</a></li>";
	} else {
		echo "<li class=\"disabled\"><a>&raquo;</a></li>";
		echo "<li class=\"disabled\"><a>尾页</a></li>";
	}
	?></ul><?php 
}
?></div>
    </div>
  </div>