<?php
require __DIR__ . '/bootstrap.php';

use sup\Auth;
use sup\Money;

$title = "收支明细";
include "./head.php";

if (!Auth::isLogin()) {
	exit("<script language='javascript'>window.location.href='./login.php';</script>");
}
$sid = Auth::sid();
$stat = Money::stats($sid);
$income_today = $stat['income_today'];
$outcome_today = $stat['outcome_today'];
$income_lastday = $stat['income_lastday'];
$outcome_lastday = $stat['outcome_lastday'];
$link = '';
?><div class="wrapper">
	<div class="col-sm-12">
		   <div class="panel panel-default">
		   <div class="panel-heading font-bold" style="background-color: #9999CC;color: white;">收支明细</div>
<table class="table table-bordered">
<tbody>
<tr height="25">
<td align="center"><font color="#808080"><b><span class="glyphicon glyphicon-tint"></span>今日收益</b></br><?php echo round($income_today, 2);?>元</font></td>
<td align="center"><font color="#808080"><b><i class="glyphicon glyphicon-check"></i>今日消费</b></br></span><?php echo round($outcome_today, 2);?>元</font></td>
<td align="center"><font color="#808080"><b><span class="glyphicon glyphicon-tint"></span>昨日收益</b></br><?php echo round($income_lastday, 2);?>元</font></td>
<td align="center"><font color="#808080"><b><i class="glyphicon glyphicon-check"></i>昨日消费</b></br></span><?php echo round($outcome_lastday, 2);?>元</font></td>
</tr>
</tbody>
</table>
      <div class="table-responsive">
        <table class="table table-striped">
          <thead><tr><th>ID</th><th>类型</th><th>金额</th><th>详情</th><th>时间</th></tr></thead>
          <tbody>
<?php 
$pg = Money::page($sid, isset($_GET['page']) ? intval($_GET['page']) : 1, 30);
$pages = $pg['pages'];
$page = $pg['page'];
foreach ($pg['rows'] as $res) {
	echo "<tr><td><b>" . $res["id"] . "</b></td><td>" . $res["action"] . "</td><td><font color=\"" . (in_array($res["action"], Money::INCOME) ? "red" : "green") . "\">" . $res["point"] . "</font></td><td>" . $res["bz"] . "</td><td>" . $res["addtime"] . "</td></tr>";
}
?>

          </tbody>
        </table>
      </div>
<center><ul class="pagination"><?php 
$first = 1;
$prev = $page - 1;
$next = $page + 1;
$last = $pages;
if ($page > 1) {
	echo "<li><a href=\"record.php?page=" . $first . $link . "\">首页</a></li>";
	echo "<li><a href=\"record.php?page=" . $prev . $link . "\">&laquo;</a></li>";
} else {
	echo "<li class=\"disabled\"><a>首页</a></li>";
	echo "<li class=\"disabled\"><a>&laquo;</a></li>";
}
$start = $page - 10 > 1 ? $page - 10 : 1;
$end = $page + 10 < $pages ? $page + 10 : $pages;
for ($i = $start; $i < $page; $i++) {
	echo "<li><a href=\"record.php?page=" . $i . $link . "\">" . $i . "</a></li>";
}
echo "<li class=\"disabled\"><a>" . $page . "</a></li>";
for ($i = $page + 1; $i <= $end; $i++) {
	echo "<li><a href=\"record.php?page=" . $i . $link . "\">" . $i . "</a></li>";
}
if ($page < $pages) {
	echo "<li><a href=\"record.php?page=" . $next . $link . "\">&raquo;</a></li>";
	echo "<li><a href=\"record.php?page=" . $last . $link . "\">尾页</a></li>";
} else {
	echo "<li class=\"disabled\"><a>&raquo;</a></li>";
	echo "<li class=\"disabled\"><a>尾页</a></li>";
}
?></ul></center>   </div>
  </div>
 </div>
</div>
<?php 
include "./foot.php";
?></body>
</html>