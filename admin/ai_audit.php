<?php
// AI 操作记录
include("../includes/common.php");
$title = 'AI操作记录';
include './head.php';

if ($islogin != 1) {
    exit("<script>window.location.href='./login.php';</script>");
}
require_once __DIR__ . '/ai/bootstrap.php';
ai_ensure_tables();

$page = max(1, intval($_GET['page'] ?? 1));
$tool = trim($_GET['tool'] ?? '');
$kw = trim($_GET['kw'] ?? '');
$res = trim($_GET['res'] ?? '');
$where = "tool IN ('db_list_tables','db_describe','db_select','db_count_affected','db_plan','execute')";
$args = array();
if($tool !== '') { $where .= " AND tool=:t"; $args[':t'] = $tool; }
if($kw !== '') { $where .= " AND (user_said LIKE :kw OR target LIKE :kw OR detail LIKE :kw)"; $args[':kw'] = '%' . $kw . '%'; }
if($res !== '' && in_array($res, array('success','fail'))) { $where .= " AND result=:r"; $args[':r'] = $res; }
// CSV导出（最多5000条）
if(isset($_GET['export']) && $_GET['export'] === 'csv') {
    $allRows = $DB->getAll("SELECT * FROM shua_ai_audit WHERE $where ORDER BY id DESC LIMIT 5000", $args);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="ai_audit_' . date('YmdHis') . '.csv"');
    echo "\xEF\xBB\xBF";
    $out = fopen('php://output', 'w');
    fputcsv($out, array('时间','管理员','原话','工具','目标','结果','详情'));
    foreach($allRows as $rr) { fputcsv($out, array($rr['created_at'], $rr['admin_user'], $rr['user_said'], $rr['tool'], $rr['target'], $rr['result'], $rr['detail'])); }
    fclose($out);
    exit;
}
$total = $DB->getColumn("SELECT COUNT(*) FROM shua_ai_audit WHERE $where", $args);
$rows = $DB->getAll("SELECT * FROM shua_ai_audit WHERE $where ORDER BY id DESC LIMIT " . (($page-1)*50) . ",50", $args);

$toolNames = array(
    '' => '全部工具', 'db_list_tables' => '列出数据表', 'db_describe' => '查看表结构',
    'db_select' => '查询', 'db_count_affected' => '预演影响', 'db_plan' => '执行计划',
    'execute' => '执行', 'site_map' => '站点地图'
);

$groups = array();
foreach($rows as $r) {
    if(!empty($r['user_said'])) {
        $merge = false;
        if(!empty($groups) && !empty($r['session_id'])) {
            $last = $groups[count($groups)-1];
            if(!empty($last['head'])
                && $last['head']['session_id'] === $r['session_id']
                && $last['head']['user_said'] === $r['user_said']) {
                $merge = true;
            }
        }
        if($merge) {
            $groups[count($groups)-1]['ops'][] = $r;
        } else {
            $groups[] = array('head' => $r, 'ops' => array());
        }
    } elseif(!empty($groups)) {
        $groups[count($groups)-1]['ops'][] = $r;
    } else {
        $groups[] = array('head' => null, 'ops' => array($r));
    }
}
?>
<style>
.ai-op-row{display:none;}
.ai-op-row.open{display:table-row;}
.ai-grp-arrow{display:inline-block;width:18px;cursor:pointer;color:#1bbae1;font-size:12px;
    transition:transform .15s;user-select:none;}
.ai-grp-arrow.open{transform:rotate(90deg);}
.ai-grp-head{cursor:pointer;}
.ai-grp-head:hover{background:#f2f9fc !important;}
.ai-grp-count{background:#eaf6fb;color:#1bbae1;border-radius:8px;padding:1px 8px;font-size:11px;margin-left:6px;}
.ai-seq{display:inline-block;background:#f0f4f7;border-radius:50%;width:18px;height:18px;line-height:18px;
    text-align:center;font-size:11px;color:#7a8a99;margin-right:6px;}
</style>
<div class="block">
    <div class="block-title">
        <h2><i class="fa fa-list"></i> AI 操作记录
            <small class="pull-right" style="font-size:12px;">共 <?php echo intval($total) ?> 条记录 · 本页 <?php echo count($groups) ?> 段对话</small>
        </h2>
    </div>

    <form class="form-inline" method="get" style="margin-bottom:15px;">
        <select name="tool" class="form-control">
            <?php foreach($toolNames as $k => $v): ?>
            <option value="<?php echo $k ?>" <?php echo $tool===$k?'selected':'' ?>><?php echo $v ?></option>
            <?php endforeach; ?>
        </select>
        <input type="text" name="kw" class="form-control" value="<?php echo htmlspecialchars($kw) ?>" placeholder="搜索：原话 / SQL / 结果">
        <select name="res" class="form-control">
            <option value="">全部结果</option>
            <option value="success" <?php echo $res==='success'?'selected':'' ?>>成功</option>
            <option value="fail" <?php echo $res==='fail'?'selected':'' ?>>失败</option>
        </select>
        <button type="submit" class="btn btn-primary"><i class="fa fa-search"></i> 搜索</button>
        <a href="ai_audit.php" class="btn btn-default">重置</a>
        <a href="ai_audit.php?<?php echo http_build_query(array('tool'=>$tool,'kw'=>$kw,'res'=>$res,'export'=>'csv')) ?>" class="btn btn-default"><i class="fa fa-download"></i> 导出CSV</a>
    </form>

    <div class="table-responsive">
        <table class="table table-striped table-hover table-bordered" style="font-size:13px;">
            <thead>
                <tr>
                    <th style="width:150px;">时间</th>
                    <th style="width:70px;">管理员</th>
                    <th>内容</th>
                    <th style="width:80px;">结果</th>
                </tr>
            </thead>
            <tbody>
            <?php if(empty($groups)): ?>
                <tr><td colspan="4" class="text-center text-muted">暂无记录</td></tr>
            <?php endif; ?>

            <?php $gi = 0; foreach($groups as $g): $gi++; $h = $g['head'];
                $grpFail = false;
                if($h && $h['result'] === 'fail') $grpFail = true;
                foreach($g['ops'] as $op) { if($op['result'] === 'fail') $grpFail = true; }
                $hOk = $h && $h['result'] === 'success';
                $hLabel = $hOk ? 'label-success' : ($h && $h['result'] === 'fail' ? 'label-danger' : 'label-default');
                $hToolName = $h ? ($toolNames[$h['tool']] ?? $h['tool']) : '';
            ?>
                <?php if($h): ?>
                <tr class="ai-grp-head" data-g="g<?php echo $gi ?>">
                    <td class="text-muted"><?php echo $h['created_at'] ?></td>
                    <td><i class="fa fa-user"></i> <?php echo htmlspecialchars($h['admin_user']) ?></td>
                    <td>
                        <span class="ai-grp-arrow" data-g="g<?php echo $gi ?>">▶</span>
                        <strong>说：</strong><?php echo htmlspecialchars($h['user_said']) ?>
                        <?php if(!empty($g['ops'])): ?>
                            <span class="ai-grp-count">展开 <?php echo count($g['ops']) ?> 步</span>
                        <?php endif; ?>
                        <?php if($hToolName !== ''): ?>
                            <br><span class="label <?php echo $hLabel ?>" style="margin-right:6px;">
                                <?php echo $hOk ? '✓' : ($h['result'] === 'fail' ? '✕' : '–') ?> <?php echo htmlspecialchars($hToolName) ?>
                            </span>
                            <?php if($h['target'] !== ''): ?><code style="font-size:12px;word-break:break-all;"><?php echo htmlspecialchars($h['target']) ?></code><?php endif; ?>
                        <?php endif; ?>
                        <?php if($h['detail']): ?><br><span class="text-muted" style="font-size:12px;"><?php echo htmlspecialchars($h['detail']) ?></span><?php endif; ?>
                    </td>
                    <td>
                        <?php if($grpFail): ?><span class="text-danger">失败</span>
                        <?php elseif($hOk): ?><span class="text-success">成功</span>
                        <?php else: ?><span class="text-muted"><?php echo htmlspecialchars($h['result']) ?></span><?php endif; ?>
                    </td>
                </tr>
                <?php endif; ?>
                <?php $oi = 0; foreach($g['ops'] as $op): $oi++;
                    $tname = $toolNames[$op['tool']] ?? $op['tool'];
                    $ok = $op['result'] === 'success';
                ?>
                <tr class="ai-op-row" data-g="g<?php echo $gi ?>">
                    <td class="text-muted"><?php echo $h ? '' : $op['created_at'] ?></td>
                    <td></td>
                    <td style="padding-left:34px;">
                        <span class="ai-seq"><?php echo $oi ?></span>
                        <span class="label <?php echo $ok?'label-success':($op['result']==='fail'?'label-danger':'label-default') ?>" style="margin-right:6px;">
                            <?php echo $ok ? '✓' : ($op['result']==='fail' ? '✕' : '–') ?> <?php echo htmlspecialchars($tname) ?>
                        </span>
                        <code style="font-size:12px;word-break:break-all;"><?php echo htmlspecialchars($op['target']) ?></code>
                        <?php if($op['detail']): ?>
                            <br><span class="text-muted" style="font-size:12px;"><?php echo htmlspecialchars($op['detail']) ?></span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if($ok): ?><span class="text-success">成功</span>
                        <?php elseif($op['result']==='fail'): ?><span class="text-danger">失败</span>
                        <?php else: ?><span class="text-muted"><?php echo htmlspecialchars($op['result']) ?></span><?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="text-center">
        <?php
        $pages = ceil($total / 50);
        for($i = 1; $i <= $pages; $i++) {
            if($i == $page) echo " <b>[$i]</b> ";
            else echo ' <a href="?page=' . $i . '&tool=' . urlencode($tool) . '&kw=' . urlencode($kw) . '">' . $i . '</a> ';
        }
        ?>
    </div>
</div>
<script>
$(function() {
    // 点箭头或组头行 -> 展开/收起该组的操作明细
    $(document).on('click', '.ai-grp-arrow, .ai-grp-head', function(e) {
        // 避免点行内链接时误触发
        if ($(e.target).is('a') && !$(e.target).hasClass('ai-grp-arrow')) return;
        var g = $(this).data('g');
        if (!g) g = $(this).find('.ai-grp-arrow').data('g');
        if (!g) return;
        $('.ai-op-row[data-g="' + g + '"]').toggleClass('open');
        $('.ai-grp-arrow[data-g="' + g + '"]').toggleClass('open');
        e.stopPropagation();
    });
});
</script>
</body>
</html>
