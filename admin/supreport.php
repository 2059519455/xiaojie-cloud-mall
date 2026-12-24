<?php
// 供货商举报处理（后台）
include("../includes/common.php");
if ($islogin == 1) {} else exit("<script language='javascript'>window.location.href='../sup/login.php';</script>");
adminpermission('site', 1);

$my = isset($_GET['my']) ? $_GET['my'] : null;
$act = isset($_POST['act']) ? $_POST['act'] : '';

// 处理动作（AJAX，必须在任何 HTML 输出之前返回纯 JSON）
if ($act === 'handle') {
    @header('Content-Type: application/json; charset=UTF-8');
    $id = intval(isset($_POST['id']) ? $_POST['id'] : 0);
    $status = intval(isset($_POST['status']) ? $_POST['status'] : 0); // 1通过 2驳回
    $note = trim(strip_tags(daddslashes(isset($_POST['note']) ? $_POST['note'] : '')));
    $ban = intval(isset($_POST['ban']) ? $_POST['ban'] : 0);
    $reward = intval(isset($_POST['reward']) ? $_POST['reward'] : 0);
    if (!in_array($status, array(1, 2), true)) exit('{"code":-1,"msg":"无效的处理状态"}');
    $rep = $DB->getRow("SELECT * FROM pre_supplier_report WHERE id=:id LIMIT 1", array(':id' => $id));
    if (!$rep) exit('{"code":-1,"msg":"举报记录不存在"}');
    if (intval($rep['status']) !== 0) exit('{"code":-1,"msg":"该举报已处理"}');

    $adminid = isset($adminuserrow) && isset($adminuserrow['id']) ? intval($adminuserrow['id']) : 0; // 超级管理员记 0
    $_rewardVal = ($status === 1 && $reward === 1) ? 1 : 0;
    $DB->exec("UPDATE pre_supplier_report SET status=:st,handle_note=:nt,adminid=:aid,reward=:rw,handle_time=NOW() WHERE id=:id",
        array(':st' => $status, ':nt' => $note, ':aid' => $adminid, ':rw' => $_rewardVal, ':id' => $id));

    // 通过且勾选封禁 → 关闭供货商账号
    $banned = 0;
    if ($status === 1 && $ban === 1 && intval($rep['sid']) > 0) {
        $DB->exec("UPDATE pre_supplier SET status=0 WHERE sid=:sid", array(':sid' => $rep['sid']));
        $banned = 1;
    }
    // 审计
    try {
        $DB->exec("INSERT INTO pre_supplier_log(sid,action,content,ip,addtime) VALUES(:sid,:act,:ct,:ip,NOW())",
            array(':sid' => intval($rep['sid']), ':act' => 'report_handle',
                  ':ct' => '举报#' . $id . '处理为' . ($status === 1 ? '通过' : '驳回') . ($banned ? '并封禁供货商' : ''),
                  ':ip' => $clientip));
    } catch (Exception $e) {}
    exit('{"code":0,"msg":"处理成功"}');
}

// 以下为页面渲染：头部框架放在 AJAX 分支之后，避免污染 JSON 响应
$title = '举报处理';
include './head.php';

// 查看详情
if ($my === 'view') {
    $id = intval(isset($_GET['id']) ? $_GET['id'] : 0);
    $row = $DB->getRow("SELECT r.*,s.user AS sup_user,s.nickname AS sup_nick FROM pre_supplier_report r LEFT JOIN pre_supplier s ON s.sid=r.sid WHERE r.id=:id LIMIT 1", array(':id' => $id));
    if (!$row) showmsg('举报记录不存在', 4);
    echo '<div class="block"><div class="block-title"><h3 class="panel-title">举报详情 #' . $id . '</h3></div><div class="block-content">';
    echo '<table class="table table-bordered">';
    echo '<tr><th width="120">供货商</th><td>' . htmlspecialchars(($row['sup_nick'] ? $row['sup_nick'] : $row['sup_user']) . '（ID:' . $row['sid'] . '）') . '</td></tr>';
    echo '<tr><th>商品ID</th><td>' . intval($row['tid']) . '</td></tr>';
    echo '<tr><th>举报人UID</th><td>' . intval($row['uid']) . '</td></tr>';
    echo '<tr><th>举报人QQ</th><td>' . htmlspecialchars(isset($row['qq'])?$row['qq']:'') . '</td></tr>';
    echo '<tr><th>联系方式</th><td>' . htmlspecialchars(isset($row['contact'])?$row['contact']:'') . '</td></tr>';
    echo '<tr><th>举报理由</th><td>' . htmlspecialchars($row['reason']) . '</td></tr>';
    echo '<tr><th>举报内容</th><td>' . nl2br(htmlspecialchars($row['content'])) . '</td></tr>';
    // 证据图片：站内相对路径转成可访问的完整地址，支持缩略图预览
    $evRaw = trim((string)$row['evidence']);
    $evHtml = '无';
    if ($evRaw !== '') {
        $evHtml = '<div style="display:flex;flex-wrap:wrap;gap:10px">';
        foreach (explode(',', $evRaw) as $evOne) {
            $evOne = trim($evOne);
            if ($evOne === '') continue;
            $evUrl = (preg_match('#^https?://#i', $evOne)) ? $evOne : '../' . ltrim($evOne, '/');
            $evHtml .= '<div style="text-align:center">'
                . '<a href="' . htmlspecialchars($evUrl, ENT_QUOTES, 'UTF-8') . '" target="_blank">'
                . '<img src="' . htmlspecialchars($evUrl, ENT_QUOTES, 'UTF-8') . '" style="max-width:160px;max-height:160px;border:1px solid #ddd;border-radius:6px" onerror="this.style.display=\'none\'">'
                . '</a>'
                . '<div class="code" style="margin-top:4px;word-break:break-all;max-width:180px">' . htmlspecialchars($evOne, ENT_QUOTES, 'UTF-8') . '</div>'
                . '</div>';
        }
        $evHtml .= '</div>';
    }
    echo '<tr><th>证据图片</th><td>' . $evHtml . '</td></tr>';
    echo '<tr><th>举报时间</th><td>' . htmlspecialchars($row['addtime']) . '</td></tr>';
    echo '<tr><th>当前状态</th><td>' . ($row['status'] == 0 ? '<span class="label label-warning">待处理</span>' : ($row['status'] == 1 ? '<span class="label label-success">已通过</span>' : '<span class="label label-default">已驳回</span>')) . '</td></tr>';
    if (intval($row['status']) !== 0) {
        echo '<tr><th>处理备注</th><td>' . nl2br(htmlspecialchars($row['handle_note'])) . '</td></tr>';
        if (intval($row['reward']) === 1) echo '<tr><th>举报奖励</th><td><span class="label label-success">已发放</span></td></tr>';
    }
    echo '</table>';
    if (intval($row['status']) === 0) {
        echo '<form id="formHandle" onsubmit="return false;">';
        echo '<input type="hidden" name="id" value="' . $id . '">';
        echo '<div class="form-group"><label>处理备注</label><textarea class="form-control" name="note" rows="2" placeholder="可选，填写处理说明"></textarea></div>';
        echo '<div class="checkbox"><label><input type="checkbox" name="ban" value="1"> 通过的同时封禁该供货商账号</label></div>';
        echo '<div class="checkbox"><label><input type="checkbox" name="reward" value="1"> 举报成立，标记发放举报人奖励</label></div>';
        echo '<button type="button" class="btn btn-success" onclick="doHandle(1)">通过举报</button> ';
        echo '<button type="button" class="btn btn-default" onclick="doHandle(2)">驳回举报</button> ';
        echo '<a href="./supreport.php" class="btn btn-primary">返回列表</a>';
        echo '</form>';
    } else {
        echo '<a href="./supreport.php" class="btn btn-primary">返回列表</a>';
    }
    echo '</div></div>';
?>
<script>
function doHandle(st){
  var note=$('textarea[name=note]').val()||'';
  var ban=$('input[name=ban]:checked').length?1:0;
  var reward=$('input[name=reward]:checked').length?1:0;
  var id=$('input[name=id]').val();
  var idx=layer.load(2,{shade:[0.1,'#fff']});
  $.post('./supreport.php',{act:'handle',id:id,status:st,note:note,ban:ban,reward:reward},function(d){
    layer.close(idx);
    if(d.code==0){layer.alert(d.msg,{icon:1},function(){location.href='./supreport.php';});}
    else layer.alert(d.msg,{icon:2});
  },'json').fail(function(){layer.close(idx);layer.alert('请求失败',{icon:2});});
}
</script>
<?php
    exit;
}

// 列表
$statusFilter = isset($_GET['status']) ? intval($_GET['status']) : -1;
$where = '1';
$link = '';
if (in_array($statusFilter, array(0, 1, 2), true)) {
    $where .= ' AND status=' . $statusFilter;
    $link .= '&status=' . $statusFilter;
}
$numrows = intval($DB->getColumn("SELECT COUNT(*) FROM pre_supplier_report WHERE $where"));
$pagesize = 20;
$pages = max(1, ceil($numrows / $pagesize));
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
if ($page > $pages) $page = $pages;
$offset = $pagesize * ($page - 1);
$rows = $DB->getAll("SELECT r.*,s.user AS sup_user,s.nickname AS sup_nick FROM pre_supplier_report r LEFT JOIN pre_supplier s ON s.sid=r.sid WHERE $where ORDER BY r.id DESC LIMIT $offset,$pagesize");
$pending = intval($DB->getColumn("SELECT COUNT(*) FROM pre_supplier_report WHERE status=0"));
?>
<div class="col-md-12 center-block" style="float:none;">
  <div class="block">
    <div class="block-title clearfix">
      <h2>供货商举报处理（共 <b><?php echo $numrows; ?></b> 条<?php echo $pending > 0 ? '，<span style="color:#e74a3b">待处理 ' . $pending . ' 条</span>' : ''; ?>）</h2>
    </div>
    <div style="margin-bottom:10px;">
      <a href="./supreport.php" class="btn <?php echo $statusFilter === -1 ? 'btn-primary' : 'btn-default'; ?>">全部</a>
      <a href="./supreport.php?status=0" class="btn <?php echo $statusFilter === 0 ? 'btn-warning' : 'btn-default'; ?>">待处理</a>
      <a href="./supreport.php?status=1" class="btn <?php echo $statusFilter === 1 ? 'btn-success' : 'btn-default'; ?>">已通过</a>
      <a href="./supreport.php?status=2" class="btn <?php echo $statusFilter === 2 ? 'btn-default' : 'btn-default'; ?>">已驳回</a>
    </div>
    <div class="table-responsive">
      <table class="table table-bordered table-hover" style="font-size:13px;">
        <thead><tr>
          <th>ID</th><th>供货商</th><th>商品</th><th>理由</th><th>举报人</th><th>状态/奖励</th><th>举报时间</th><th>操作</th>
        </tr></thead>
        <tbody>
        <?php if (empty($rows)): ?>
          <tr><td colspan="8" style="text-align:center;color:#999;">暂无举报记录</td></tr>
        <?php else: foreach ($rows as $r): ?>
          <tr>
            <td><?php echo intval($r['id']); ?></td>
            <td><?php echo htmlspecialchars(($r['sup_nick'] ? $r['sup_nick'] : $r['sup_user']) ?: ('ID:' . $r['sid'])); ?></td>
            <td><?php echo intval($r['tid']) ? ('#' . intval($r['tid'])) : '-'; ?></td>
            <td><?php echo htmlspecialchars($r['reason']); ?></td>
            <td><?php echo htmlspecialchars(isset($r['qq'])?$r['qq']:'') ?: (intval($r['uid']) ? ('UID:' . intval($r['uid'])) : '游客'); ?></td>
            <td><?php echo $r['status'] == 0 ? '<span class="label label-warning">待处理</span>' : ($r['status'] == 1 ? '<span class="label label-success">已通过</span>' : '<span class="label label-default">已驳回</span>'); ?><?php if (intval($r['reward'])===1) echo ' <span class="label label-danger" title="已发奖励">奖</span>'; ?></td>
            <td><?php echo htmlspecialchars($r['addtime']); ?></td>
            <td><a href="./supreport.php?my=view&id=<?php echo intval($r['id']); ?>" class="btn btn-info btn-xs">查看<?php echo $r['status'] == 0 ? '/处理' : ''; ?></a></td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
    <ul class="pagination">
      <?php
      $first = 1; $last = $pages; $prev = max(1, $page - 1); $next = min($pages, $page + 1);
      if ($page > 1) {
          echo '<li><a href="supreport.php?page=' . $first . $link . '">首页</a></li>';
          echo '<li><a href="supreport.php?page=' . $prev . $link . '">&laquo;</a></li>';
      }
      $start = $page - 10 > 1 ? $page - 10 : 1;
      $end = $page + 10 < $pages ? $page + 10 : $pages;
      for ($i = $start; $i < $page; $i++) echo '<li><a href="supreport.php?page=' . $i . $link . '">' . $i . '</a></li>';
      echo '<li class="active"><a>' . $page . '</a></li>';
      for ($i = $page + 1; $i <= $end; $i++) echo '<li><a href="supreport.php?page=' . $i . $link . '">' . $i . '</a></li>';
      if ($page < $pages) {
          echo '<li><a href="supreport.php?page=' . $next . $link . '">&raquo;</a></li>';
          echo '<li><a href="supreport.php?page=' . $last . $link . '">尾页</a></li>';
      }
      ?>
    </ul>
  </div>
</div>
