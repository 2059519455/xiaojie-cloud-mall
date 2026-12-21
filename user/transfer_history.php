<?php
// 用户侧 - 独立转账记录页（完整版）
// 显示当前用户的所有转出和转入记录
include("../includes/common.php");
if ($islogin2 != 1) {
    exit("<script language='javascript'>window.location.href='./login.php?back=transfer_history';</script>");
}

$title = '我的转账记录';
include './head.php';

// 分页设置
$page = intval($_GET['page'] ?? 1);
$limit = 15;
$offset = ($page - 1) * $limit;

// 查询总记录数（转出 + 转入）
$total_out = $DB->getColumn("SELECT COUNT(*) FROM shua_transfer WHERE transfer_id = ?", [$userrow['zid']]);
$total_in = $DB->getColumn("SELECT COUNT(*) FROM shua_transfer WHERE receive_id = ?", [$userrow['zid']]);
$total = $total_out + $total_in;

// 获取转出记录（标记 type=out）
$rs_out = $DB->query("SELECT *, 'out' as type FROM shua_transfer 
                      WHERE transfer_id = ? 
                      ORDER BY id DESC LIMIT {$offset},{$limit}", [$userrow['zid']]);

// 获取转入记录（标记 type=in）
$rs_in = $DB->query("SELECT *, 'in' as type FROM shua_transfer 
                     WHERE receive_id = ? 
                     ORDER BY id DESC LIMIT {$offset},{$limit}", [$userrow['zid']]);

// 合并并按时间倒序（简单方案：因LIMIT相同，前端再排序；或改用UNION）
// 此处为保证性能 & 兼容性，采用两轮查询后合并（适合中小数据量）
$records = [];
while ($row = $rs_out->fetch()) {
    $records[] = $row;
}
while ($row = $rs_in->fetch()) {
    $records[] = $row;
}

// 按 addtime 倒序
usort($records, function($a, $b) {
    return strtotime($b['addtime']) - strtotime($a['addtime']);
});

// 只取本页数量（避免超过 limit）
$records = array_slice($records, 0, $limit);
?>

<style>
.transfer-record-out { color: #dc3545; }
.transfer-record-in  { color: #28a745; }
.record-badge { font-size: 12px; padding: 2px 6px; border-radius: 3px; }
.out-badge { background-color: #f8d7da; color: #721c24; }
.in-badge  { background-color: #d4edda; color: #155724; }
</style>

<div class="wrapper">
    <div class="col-md-12">
        <div class="panel panel-default">
            <div class="panel-heading font-bold">
                <i class="fa fa-exchange"></i> 我的转账记录（共 <?php echo $total; ?> 条）
            </div>
            <div class="panel-body">
                <?php if (empty($records)): ?>
                    <div class="text-center text-muted" style="padding: 40px;">
                        <i class="fa fa-inbox fa-3x"></i><br><br>
                        暂无转账记录
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>时间</th>
                                    <th>方向</th>
                                    <th>对方账号</th>
                                    <th>金额</th>
                                    <th>手续费</th>
                                    <th>备注</th>
                                    <th>状态</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($records as $row): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($row['addtime']); ?></td>
                                        <td>
                                            <?php if ($row['type'] === 'out'): ?>
                                                <span class="record-badge out-badge">转出</span>
                                            <?php else: ?>
                                                <span class="record-badge in-badge">转入</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($row['type'] === 'out'): ?>
                                                <?php echo htmlspecialchars($row['receive_user']); ?>
                                            <?php else: ?>
                                                <?php echo htmlspecialchars($row['transfer_user']); ?>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($row['type'] === 'out'): ?>
                                                <span class="transfer-record-out">-<?php echo number_format($row['amount'], 2); ?>元</span>
                                            <?php else: ?>
                                                <span class="transfer-record-in">+<?php echo number_format($row['amount'], 2); ?>元</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($row['type'] === 'out'): ?>
                                                <span class="text-danger"><?php echo number_format($row['fee'], 2); ?>元</span>
                                            <?php else: ?>
                                                <span class="text-muted">—</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($row['memo'] ?: '—'); ?></td>
                                        <td><span class="label label-success">成功</span></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- 分页 -->
                    <?php if ($total > $limit): ?>
                        <div class="text-center">
                            <ul class="pagination">
                                <?php
                                $total_pages = ceil($total / $limit);
                                $prev = max(1, $page - 1);
                                $next = min($total_pages, $page + 1);

                                echo '<li><a href="?page=1">&laquo; 首页</a></li>';
                                echo '<li><a href="?page=' . $prev . '">&lt; 上一页</a></li>';

                                // 显示当前页附近页码
                                $start = max(1, $page - 2);
                                $end = min($total_pages, $page + 2);
                                for ($i = $start; $i <= $end; $i++) {
                                    if ($i == $page) {
                                        echo '<li class="active"><a href="#">' . $i . '</a></li>';
                                    } else {
                                        echo '<li><a href="?page=' . $i . '">' . $i . '</a></li>';
                                    }
                                }

                                echo '<li><a href="?page=' . $next . '">下一页 &gt;</a></li>';
                                echo '<li><a href="?page=' . $total_pages . '">末页 &raquo;</a></li>';
                                ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>

                <div class="text-center mt10">
                    <a href="transfer.php" class="btn btn-primary btn-sm">
                        <i class="fa fa-exchange"></i> 返回转账
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include './foot.php'; ?>
