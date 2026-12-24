<?php
// 操作与登录审计日志（统一）
// 三源合一：shua_audit_log（新）+ shua_admin_login_history（历史登录）+ shua_logs（旧操作）
include("../includes/common.php");
if ($islogin <> 1) exit("<script language='javascript'>window.location.href='./login.php';</script>");
$title = "操作与登录审计";

\lib\OptimizeHelper::initTables($DB);
// 首次进入时把历史登录记录迁移进统一审计表
\lib\OptimizeHelper::migrateLoginHistory($DB);

// 筛选条件
$category = isset($_GET['category']) ? trim($_GET['category']) : '';
$keyword  = isset($_GET['keyword']) ? daddslashes(trim($_GET['keyword'])) : '';
$operator = isset($_GET['operator']) ? daddslashes(trim($_GET['operator'])) : '';
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$pagesize = 20;

// 汇总三个数据源
$where1 = "1=1";
$params1 = [];
if ($category && in_array($category, ['login','operation','system'])) { $where1 .= " AND category=:cat"; $params1[':cat'] = $category; }
if ($operator !== '') { $where1 .= " AND operator=:op"; $params1[':op'] = $operator; }
if ($keyword !== '') { $where1 .= " AND (operator LIKE :kw OR action_name LIKE :kw2 OR detail LIKE :kw3 OR ip LIKE :kw4)"; $params1[':kw'] = "%$keyword%"; $params1[':kw2'] = "%$keyword%"; $params1[':kw3'] = "%$keyword%"; $params1[':kw4'] = "%$keyword%"; }

$where2 = "1=1";
$params2 = [];
if ($category === 'login') {
    $where2 .= " AND action LIKE '%登录%'";
} elseif ($category === 'operation') {
    $where2 .= " AND action NOT LIKE '%登录%'";
} elseif ($category === 'system') {
    $where2 .= " AND 0=1";
}
if ($operator !== '' && $operator !== '-') { $where2 .= " AND param LIKE :op2"; $params2[':op2'] = "%User:$operator%"; }
if ($keyword !== '') { $where2 .= " AND (param LIKE :kw OR action LIKE :kw2)"; $params2[':kw'] = "%$keyword%"; $params2[':kw2'] = "%$keyword%"; }

try { $c1 = intval($DB->getColumn("SELECT count(*) FROM shua_audit_log WHERE $where1", $params1)); } catch (\Exception $e) { $c1 = 0; }
try { $c2 = intval($DB->getColumn("SELECT count(*) FROM shua_logs WHERE $where2", $params2)); } catch (\Exception $e) { $c2 = 0; }
$total = $c1 + $c2;
$pages = max(1, ceil($total / $pagesize));
$page = min($page, $pages);
$offset = ($page - 1) * $pagesize;

// 导出 CSV（当前筛选条件下全部记录）
if (isset($_GET['export']) && $_GET['export'] == '1') {
    @header('Content-Type: text/csv; charset=UTF-8');
    @header('Content-Disposition: attachment; filename="audit_'.date('Ymd_His').'.csv"');
    $out = fopen('php://output','w');
    fwrite($out, "\xEF\xBB\xBF"); // BOM，Excel 中文不乱码
    fputcsv($out, ['时间','类型','动作','操作者','详情','IP','结果']);
    $catName = ['login'=>'登录','operation'=>'操作','system'=>'系统'];
    try {
        $rs = $DB->query("SELECT * FROM shua_audit_log WHERE $where1 ORDER BY addtime DESC, id DESC LIMIT 5000", $params1);
        while ($r = $rs->fetch()) {
            fputcsv($out, [$r['addtime'], $catName[$r['category']]??$r['category'], $r['action_name']?:$r['action'], $r['operator'], formatDetail($r['detail'],200), $r['ip'], intval($r['result'])?'成功':'失败']);
        }
    } catch (\Exception $e) {}
    try {
        $rs = $DB->query("SELECT * FROM shua_logs WHERE $where2 ORDER BY addtime DESC, id DESC LIMIT 5000", $params2);
        while ($r = $rs->fetch()) {
            $pu = parseLegacyParam($r['param']);
            fputcsv($out, [$r['addtime'], (strpos($r['action'],'登录')!==false?'登录':'操作'), $r['action'], $pu['user']!==''?$pu['user']:'-', formatDetail($pu['rest'],200), $pu['ip'], intval($r['status'])?'成功':'失败']);
        }
    } catch (\Exception $e) {}
    fclose($out);
    exit;
}

// 在导出判断之后引入 head（导出时不输出任何 HTML）
include './head.php';

$rows = [];
if ($offset < $c1) {
    $take = min($pagesize, $c1 - $offset);
    $rs = $DB->query("SELECT * FROM shua_audit_log WHERE $where1 ORDER BY addtime DESC, id DESC LIMIT $offset,:__cs0", array_merge(array(':__cs0' => $take), $params1));
    while ($r = $rs->fetch()) {
        $rows[] = [
            'time' => $r['addtime'],
            'category' => $r['category'],
            'action' => $r['action'],
            'action_name' => $r['action_name'] ?: $r['action'],
            'operator' => $r['operator'],
            'optype' => intval($r['operator_type']),
            'detail' => $r['detail'],
            'ip' => $r['ip'],
            'result' => intval($r['result']),
        ];
    }
}
if (count($rows) < $pagesize && ($offset + count($rows)) < $total) {
    $oldOffset = max(0, $offset - $c1);
    $need = $pagesize - count($rows);
    $rs = $DB->query("SELECT * FROM shua_logs WHERE $where2 ORDER BY addtime DESC, id DESC LIMIT :__cs0,:__cs1", array_merge(array(':__cs0' => $oldOffset, ':__cs1' => $need), $params2));
    while ($r = $rs->fetch()) {
        // 旧日志 param 形如 "User:205951945 IP:127.0.0.1"，拆到独立列
        $pu = parseLegacyParam($r['param']);
        $rows[] = [
            'time' => $r['addtime'],
            'category' => (strpos($r['action'],'登录')!==false) ? 'login' : 'operation',
            'action' => $r['action'],
            'action_name' => $r['action'],
            'operator' => $pu['user'] !== '' ? $pu['user'] : '-',
            'optype' => (strpos($r['action'],'分站')!==false) ? 1 : 0,
            'detail' => $pu['rest'],
            'ip' => $pu['ip'],
            'result' => intval($r['status']),
            'legacy' => true,
        ];
    }
}
usort($rows, function($a,$b){ return strcmp($b['time'],$a['time']); });

// 旧日志 param 解析：拆出 User / IP，剩余作为详情
function parseLegacyParam($raw)
{
    $raw = strval($raw);
    $user = '';
    $ip = '';
    if (preg_match('/(?:^|\s)User[:：]\s*([^\s;，,]+)/i', $raw, $m)) $user = trim($m[1]);
    if (preg_match('/(?:^|\s)IP[:：]\s*([^\s;，,]+)/i', $raw, $m)) $ip = trim($m[1]);
    // 从详情里移除已拆分出的片段，避免重复显示
    $rest = $raw;
    if ($user !== '') $rest = preg_replace('/(?:^|\s)User[:：]\s*'.preg_quote($user, '/').'/i', '', $rest);
    if ($ip !== '')   $rest = preg_replace('/(?:^|\s)IP[:：]\s*'.preg_quote($ip, '/').'/i', '', $rest);
    $rest = trim($rest, " \t\r\n;；，,|·-");
    return ['user' => $user, 'ip' => $ip, 'rest' => $rest];
}

// 详情格式化：把原始 JSON 转成中文可读短句
function formatDetail($detail, $maxLen = 90)
{
    if ($detail === null || $detail === '') return '';
    $raw = strval($detail);
    $arr = json_decode($raw, true);
    if (!is_array($arr)) return mb_substr($raw, 0, $maxLen);

    $labels = [
        'admin_type' => '管理员类型', 'source' => '来源', 'login_type' => '登录方式',
        'action' => '操作', 'optype' => '操作类型', 'operator' => '操作人',
        'id' => 'ID', 'orderid' => '订单号', 'order_id' => '订单号', 'trade_no' => '交易号',
        'money' => '金额', 'amount' => '金额', 'price' => '金额', 'num' => '数量',
        'user' => '账号', 'username' => '账号', 'uid' => '用户ID', 'userid' => '用户ID',
        'gid' => '商品ID', 'goods' => '商品', 'name' => '名称', 'title' => '标题',
        'status' => '状态', 'old' => '原值', 'new' => '新值', 'value' => '值',
        'reason' => '原因', 'remark' => '备注', 'msg' => '说明', 'result' => '结果',
        'ip' => 'IP', 'site' => '站点', 'plugin' => '插件', 'channel' => '通道',
        'type' => '类型', 'key' => '键', 'field' => '字段', 'module' => '模块',
    ];
    $valueMaps = [
        'admin_type' => ['0'=>'主管理员','1'=>'分站用户','2'=>'供货商','3'=>'系统'],
        'source' => ['history'=>'历史记录','ajax'=>' Ajax登录','login'=>'登录','batch'=>'批量','api'=>'接口'],
        'status' => ['0'=>'失败','1'=>'成功','2'=>'处理中'],
        'result' => ['0'=>'失败','1'=>'成功'],
    ];
    $parts = [];
    foreach ($arr as $k => $v) {
        if (is_array($v)) $v = json_encode($v, JSON_UNESCAPED_UNICODE);
        $v = is_scalar($v) ? strval($v) : '';
        $label = isset($labels[$k]) ? $labels[$k] : $k;
        if (isset($valueMaps[$k][$v])) $v = $valueMaps[$k][$v];
        if ($v === '' || $v === '-') continue;
        $parts[] = $label . '：' . $v;
    }
    $text = implode('，', $parts);
    return mb_substr($text, 0, $maxLen) . (mb_strlen($text) > $maxLen ? '…' : '');
}

function catBadge($c){
    $map = ['login'=>['登录','label-primary'],'operation'=>['操作','label-info'],'system'=>['系统','label-warning']];
    $m = $map[$c] ?? [$c,'label-default'];
    return '<span class="label '.$m[1].'">'.$m[0].'</span>';
}
function optypeName($t){
    return ['主管理员','分站用户','供货商','系统'][$t] ?? '';
}
$baseUrl = 'audit.php?category='.urlencode($category).'&keyword='.urlencode($keyword).'&operator='.urlencode($operator);
?>
<div class="col-sm-12 col-md-10 center-block" style="float:none;">
    <div class="block">
        <div class="block-title">
            <h2><i class="fa fa-history"></i> 操作与登录审计 <small class="text-muted">共 <?php echo $total ?> 条记录</small></h2>
            <div class="block-options pull-right">
                <a href="javascript:listTable()" class="btn btn-default btn-sm" title="刷新"><i class="fa fa-refresh"></i></a>
            </div>
        </div>

        <form method="get" action="audit.php" class="form-inline" style="margin-bottom:15px;">
            <div class="btn-group" style="margin-right:8px;">
                <a href="?category=&operator=<?php echo urlencode($operator) ?>&keyword=<?php echo urlencode($keyword) ?>" class="btn btn-default btn-sm <?php echo $category==''?'active':'' ?>">全部</a>
                <a href="?category=login&operator=<?php echo urlencode($operator) ?>&keyword=<?php echo urlencode($keyword) ?>" class="btn btn-default btn-sm <?php echo $category=='login'?'active':'' ?>">登录</a>
                <a href="?category=operation&operator=<?php echo urlencode($operator) ?>&keyword=<?php echo urlencode($keyword) ?>" class="btn btn-default btn-sm <?php echo $category=='operation'?'active':'' ?>">操作</a>
                <a href="?category=system&operator=<?php echo urlencode($operator) ?>&keyword=<?php echo urlencode($keyword) ?>" class="btn btn-default btn-sm <?php echo $category=='system'?'active':'' ?>">系统</a>
            </div>
            <select name="operator" class="form-control input-sm" style="width:130px;margin-right:8px;">
                <option value="">全部管理员</option>
                <?php
                try {
                    $ops = $DB->getAll("SELECT DISTINCT operator FROM shua_audit_log WHERE operator<>'' ORDER BY operator");
                    foreach ($ops as $o) {
                        $ov = $o['operator'];
                        echo '<option value="'.htmlspecialchars($ov).'"'.($operator===$ov?' selected':'').'>'.htmlspecialchars($ov).'</option>';
                    }
                } catch (\Exception $e) {}
                ?>
            </select>
            <input type="hidden" name="category" value="<?php echo htmlspecialchars($category) ?>">
            <input type="text" name="keyword" class="form-control input-sm" value="<?php echo htmlspecialchars($keyword) ?>" placeholder="账号 / 动作 / IP / 详情" style="width:230px;">
            <button type="submit" class="btn btn-primary btn-sm"><i class="fa fa-search"></i> 搜索</button>
            <a href="audit.php" class="btn btn-default btn-sm">重置</a>
            <a href="<?php echo $baseUrl ?>&export=1" class="btn btn-success btn-sm"><i class="fa fa-download"></i> 导出CSV</a>
        </form>

        <div class="table-responsive">
            <table class="table table-striped table-hover" style="font-size:12.5px;">
                <thead>
                    <tr>
                        <th style="width:135px">时间</th>
                        <th style="width:58px">类型</th>
                        <th style="width:110px">动作</th>
                        <th style="width:105px">操作者</th>
                        <th>详情</th>
                        <th style="width:95px">IP</th>
                        <th style="width:52px">结果</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($rows)): ?>
                    <tr><td colspan="7" class="text-center text-muted" style="padding:30px">暂无日志记录</td></tr>
                <?php else: foreach ($rows as $r): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($r['time']) ?></td>
                        <td><?php echo catBadge($r['category']) ?></td>
                        <td><b><?php echo htmlspecialchars($r['action_name']) ?></b><?php if(!empty($r['legacy'])) echo ' <span class="text-muted" style="font-size:10px">(旧)</span>' ?></td>
                        <td><?php echo htmlspecialchars($r['operator']) ?><?php $ot=optypeName($r['optype']); if($ot): ?><br><span class="text-muted" style="font-size:11px"><?php echo $ot ?></span><?php endif; ?></td>
                        <td style="color:#64748b;max-width:360px"><?php $d=formatDetail($r['detail']); echo $d!=='' ? htmlspecialchars($d) : '<span class="text-muted">无</span>'; ?></td>
                        <td><?php echo htmlspecialchars($r['ip'] ?: '-') ?></td>
                        <td><?php echo $r['result'] ? '<span class="label label-success">成功</span>' : '<span class="label label-danger">失败</span>' ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($pages > 1): ?>
        <div class="text-center">
            <ul class="pagination pagination-sm">
                <?php if($page>1): ?><li><a href="<?php echo $baseUrl ?>&page=<?php echo $page-1 ?>">«</a></li><?php endif; ?>
                <?php $start = max(1, $page-3); $end = min($pages, $page+3);
                  for($i=$start;$i<=$end;$i++) echo '<li'.($i==$page?' class="active"':'').'><a href="'.$baseUrl.'&page='.$i.'">'.$i.'</a></li>'; ?>
                <?php if($page<$pages): ?><li><a href="<?php echo $baseUrl ?>&page=<?php echo $page+1 ?>">»</a></li><?php endif; ?>
            </ul>
        </div>
        <?php endif; ?>
    </div>
</div>
