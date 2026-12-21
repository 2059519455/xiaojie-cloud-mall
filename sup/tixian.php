<?php
// 余额提现（交易域薄控制器）
// 提现申请、余额扣减、流水与审计统一由 sup\Money 事务处理。
require __DIR__ . '/bootstrap.php';

use sup\Auth;
use sup\Money;

$title = "余额提现";
include "./head.php";

if (!Auth::isLogin()) {
	exit("<script language='javascript'>window.location.href='./login.php';</script>");
}
$sid = Auth::sid();

if ($conf["sup_tixian"] == 0) {
	showmsg("当前站点未开放提现功能！");
}
if (isset($_POST["money"])) {
	if (!checkRefererHost()) exit;
	$money = daddslashes(strip_tags($_POST["money"]));
	if (!is_numeric($money) || !preg_match("/^[0-9.]+\$/", $money)) {
		showmsg("提现金额输入不规范", 3);
	}
	$ret = Money::applyWithdraw($sid, $money, $conf, $clientip);
	if ($ret[0]) {
		// 提现申请通知：供货商本人 + 站长
		$supContact = \sup\Notify::contact($sid);
		$supName = $supContact ? $supContact['user'] : ('SID'.$sid);
		\sup\Notify::toSupplier($sid, 'sup_tixian', array('supplier' => $supName, 'money' => $money, 'status' => '已提交，待审核'));
		\sup\Notify::toAdmin('sup_withdraw_apply', array('supplier' => $supName, 'money' => $money, 'content' => '供货商 '.$supName.' 提交提现申请 '.$money.' 元，请及时处理。'));
		exit("<script>layer.alert('提现申请成功，本次实际到账金额:" . $ret[2] . "元，请等待管理员人工转账！',{icon:1},function(){window.location.href='tixian.php';});</script>");
	}
	exit("<script>layer.alert('" . addslashes($ret[1]) . "',{icon:2},function(){history.go(-1);});</script>");
}
?><div class="wrapper">
<div class="col-xs-12">
<?php 
?><div class="panel panel-default">
    <div class="panel-heading font-bold" style="background-color: #9999CC;color: white;">
		余额提现
	</div>
	<div class="list-group-item list-group-item-info">
	<?php 
if ($conf["sup_skimg"] == 1 && file_exists(ROOT . "assets/img/skimg/sk_sup" . $suprow["sid"] . ".png")) {
	?>		已绑定结算账号信息：结算方式：<?php echo display_type($suprow["pay_type"]);?>		<br>
		当前收款图：<img onclick="img('<?php echo $suprow["sid"];?>')"  width="100" src="<?php echo "../assets/img/skimg/sk_sup" . $suprow["sid"] . ".png";?>">
		<hr>
		<a href="uset.php?mod=skimg" class="btn btn-warning btn-sm">修改收款图</a>&nbsp;&nbsp;<a href="uset.php?mod=user" class="btn btn-info btn-sm">修改提现方式</a>
	<?php 
} elseif ($conf["sup_skimg"] == 1) {
	?>		请先上传收款图！ <a href="uset.php?mod=skimg" class="btn btn-warning btn-sm">点此上传</a>
	<?php 
} elseif (!empty($suprow["pay_account"]) && !empty($suprow["pay_name"])) {
	?>		已绑定结算账号信息：结算方式：<?php echo display_type($suprow["pay_type"]);?> 账号：<?php echo $suprow["pay_account"];?> 姓名：<?php echo $suprow["pay_name"];?> <a href="uset.php?mod=user" class="btn btn-warning btn-sm">修改绑定</a>
	<?php 
} else {
	?>		请先绑定收款账号！ <a href="uset.php?mod=user" class="btn btn-warning btn-sm">点此设置</a>
	<?php 
}
?>	</div>
	<div class="list-group-item list-group-item-warning">
		单笔提现金额最低<?php echo $conf["sup_tixian_min"];?>元。提现手续费<?php echo 100 - $conf["sup_tixian_rate"];?>%。
	</div>
	<div class="panel-body">
		<form method="post" class="form-horizontal">
			<input type="hidden" name="action" value="tixian">
			<div class="form-group">
				<label class="col-lg-3 control-label">账户余额</label>
				<div class="col-lg-8">
					<input type="text" name="tmoney" class="form-control" value="<?php echo $suprow["rmb"];?> 元" disabled>
				</div>
			</div>
			<div class="form-group">
				<label class="col-lg-3 control-label">提现金额</label>
				<div class="col-lg-8">
					<div class="input-group"><input type="text" name="money" class="form-control" placeholder="输入要提现金额" required><a href="javascript:inputMoney()" class="input-group-addon">全部</a></div>
				</div>
			</div>

			<div class="form-group">
				<div class="col-lg-offset-3 col-lg-8">
					<button class="btn btn-primary" type="submit">确认提现</button>
				</div>
			</div>
		</form>
	</div>
</div>
</div>
<div class="col-xs-12">
	<div class="panel panel-default">
    <div class="panel-heading font-bold" style="background-color: #9999CC;color: white;">提现记录</div>
		  <div class="panel-body">

      <div class="table-responsive">
        <table class="table table-striped">
          <thead><tr><th>ID</th><th>金额</th><th>实际到账</th><th>提现方式</th><th>提现账号</th><th>姓名</th><th>申请时间</th><th>完成时间</th><th>状态</th></tr></thead>
          <tbody>
<?php 
foreach (Money::withdrawLogs($sid, 10) as $res) {
	echo "<tr><td><b>" . $res["id"] . "</b></td><td>" . $res["money"] . "</td><td>" . $res["realmoney"] . "</td><td>" . display_type($res["pay_type"]) . "</td><td>" . $res["pay_account"] . "</td><td>" . $res["pay_name"] . "</td><td>" . $res["addtime"] . "</td><td>" . ($res["status"] == 1 ? $res["endtime"] : null) . "</td><td>" . display_zt($res["status"], $res["id"]) . "</td></tr>";
}
?>          </tbody>
        </table>
      </div>
    </div>
  </div>
 </div>
</div>
<?php 
include "./foot.php";
?><script>
function inputMoney(){
	var tmoney = $("input[name='tmoney']").val();
	$("input[name='money']").val(tmoney.split(' ')[0]);
}
function getResult(id) {
	var ii = layer.load(2, {shade:[0.1,'#fff']});
	$.ajax({
		type : 'POST',
		url : 'ajax_user.php?act=sup_tixian_note',
		data : {id:id},
		dataType : 'json',
		success : function(data) {
			layer.close(ii);
			if(data.result!=null)
				layer.alert(data.result);
			else
				layer.alert('提现失败，如有疑问请联系主站站长');
		},
		error:function(data){
			layer.msg('服务器错误');
			return false;
		}
	});
}
</script>
</body>
</html><?php 
function display_zt($zt, $id)
{
	if ($zt == 2) {
		return "<a onclick=\"getResult(" . $id . ")\"><font color=red>查看失败原因</font></a>";
	} elseif ($zt == 1) {
		return "<font color=green>已完成</font>";
	} else {
		return "<font color=blue>未完成</font>";
	}
}
function display_type($type)
{
	if ($type == 1) {
		return "微信";
	} elseif ($type == 2) {
		return "QQ钱包";
	} else {
		return "支付宝";
	}
}