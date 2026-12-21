<?php
include "../includes/common.php";
$title = '商品动态';
include './head.php';
if ($islogin == 1) {
} else {
	exit("<script language='javascript'>window.location.href='./login.php';</script>");
}
adminpermission('site', 1);
$my = isset($_GET['my']) ? $_GET['my'] : null;

if ($my == 'add') {
?>
<div class="block">
<div class="block-title"><h3 class="panel-title">添加动态</h3></div>
<div class="">
<form action="./toollogsedit.php?my=add_submit" method="POST">
<div class="form-group">
	<div class="input-group">
		<span class="input-group-addon">动态内容</span>
	    <textarea class="form-control" name="content" rows="8" placeholder="请输入动态内容..."></textarea>
	</div>
</div>
<div class="form-group">
	<div class="input-group">
		<span class="input-group-addon">上架日期</span>
		<input type="date" name="date" value="<?php echo date('Y-m-d'); ?>" class="form-control"/>
	</div>
</div>
<input type="submit" class="btn btn-primary btn-block" value="确定添加">
</form>
<br/>
<a href="./toollogs.php">>>返回列表</a>
</div>
</div>
<?php 
} elseif ($my == 'edit') {
	$id = intval($_GET['id']);
	$row = $DB->getRow("SELECT * FROM shua_toollogs WHERE id = :id LIMIT 1", [':id' => $id]);
	if (!$row) {
		showmsg('记录不存在！', 3);
		exit;
	}
?>
<div class="block">
<div class="block-title"><h3 class="panel-title">修改动态信息</h3></div>
<div class="">
<form action="./toollogsedit.php?my=edit_submit&id=<?php echo $id; ?>" method="POST">
<div class="form-group">
	<div class="input-group">
		<span class="input-group-addon">动态内容</span>
		<textarea class="form-control" name="content" rows="8" placeholder="请输入动态内容..."><?php echo htmlspecialchars($row['content']); ?></textarea>
	</div>
</div>
<div class="form-group">
	<div class="input-group">
		<span class="input-group-addon">上架日期</span>
		<input type="date" name="date" value="<?php echo $row['date']; ?>" class="form-control"/>
	</div>
</div>
<input type="submit" class="btn btn-primary btn-block" value="确定修改">
</form>
<br/>
<a href="./toollogs.php">>>返回列表</a>
</div>
</div>
<?php 
} elseif ($my == 'add_submit') {
	$date = trim($_POST['date']);
	$content = trim($_POST['content']);
	
	// 移除单日限制：不再检查日期是否已存在
	// 原有限制代码已删除，现在同一天可以添加多条动态
	
	if (empty($content)) {
		showmsg('动态内容不能为空！', 3);
		exit;
	}
	
	if (empty($date)) {
		$date = date('Y-m-d');
	}
	
	// 使用预处理语句防止SQL注入
	$sql = "INSERT INTO `shua_toollogs` (`content`, `date`, `addtime`, `active`) VALUES (:content, :date, :addtime, 1)";
	$data = array(
		':content' => $content, 
		':date' => $date, 
		':addtime' => date('Y-m-d H:i:s')
	);
	
	if ($DB->exec($sql, $data) !== false) {
		showmsg('添加动态成功！<br/><br/><a href="./toollogs.php">>>返回列表</a>', 1);
	} else {
		showmsg('添加动态失败！' . $DB->error(), 4);
	}
	
} elseif ($my == 'edit_submit') {
	$id = intval($_GET['id']);
	$date = !empty($_POST['date']) ? trim($_POST['date']) : date('Y-m-d');
	$content = trim($_POST['content']);
	
	if (empty($content)) {
		showmsg('动态内容不能为空！', 3);
		exit;
	}
	
	// 检查记录是否存在
	$exists = $DB->getColumn("SELECT COUNT(*) FROM shua_toollogs WHERE id = :id", [':id' => $id]);
	if (!$exists) {
		showmsg('不存在此记录！', 3);
		exit;
	}
	
	// 使用预处理语句更新
	$sql = "UPDATE shua_toollogs SET content = :content, date = :date WHERE id = :id";
	$params = array(
		':content' => $content,
		':date' => $date,
		':id' => $id
	);
	
	if ($DB->exec($sql, $params) !== false) {
		showmsg('修改动态成功！<br/><br/><a href="./toollogs.php">>>返回列表</a>', 1);
	} else {
		showmsg('修改动态失败！' . $DB->error(), 4);
	}
	
} elseif ($my == 'delete') {
	$id = intval($_GET['id']);
	
	// 使用预处理语句删除
	$sql = "DELETE FROM shua_toollogs WHERE id = :id";
	if ($DB->exec($sql, [':id' => $id]) !== false) {
		showmsg('删除成功！<br/><br/><a href="./toollogs.php">>>返回列表</a>', 1);
	} else {
		showmsg('删除失败！' . $DB->error(), 4);
	}
}
?>
</body>
</html>
