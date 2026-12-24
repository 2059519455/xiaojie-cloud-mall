<?php
// 数据导出中心
// 订单 / 商品 / 审计日志 统一导出 CSV，支持时间范围
include("../includes/common.php");
if ($islogin <> 1) exit("<script language='javascript'>window.location.href='./login.php';</script>");
$title = "数据导出中心";

// CSV 公式注入防护：以 = + - @ 开头的文本字段前置单引号，数值原样保留
if (!function_exists('csv_cell_safe')) {
    function csv_cell_safe($v) {
        if ($v === null) return '';
        if (is_int($v) || is_float($v)) return $v;
        $s = (string)$v;
        if ($s === '' || is_numeric($s)) return $s;
        if (preg_match('/^[\s]*[=+\-@]/', $s)) return "'" . $s;
        return $s;
    }
}

$type = isset($_GET['type']) ? trim($_GET['type']) : 'orders';
if (!in_array($type, ['orders','goods','audit'])) $type = 'orders';
$start = isset($_GET['start']) ? trim($_GET['start']) : date('Y-m-d', strtotime('-30 days'));
$end   = isset($_GET['end']) ? trim($_GET['end']) : date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/',$start)) $start = date('Y-m-d', strtotime('-30 days'));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/',$end)) $end = date('Y-m-d');
$sTime = $start . ' 00:00:00';
$eTime = $end . ' 23:59:59';

// 导出处理（必须在任何 HTML 输出之前）
if (isset($_GET['export']) && $_GET['export'] == '1') {
    @header('Content-Type: text/csv; charset=UTF-8');
    @header('Content-Disposition: attachment; filename="'.$type.'_'.date('Ymd_His').'.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    try {
        if ($type === 'orders') {
            fputcsv($out, ['订单ID','商品ID','账号','订金状态','状态','金额','成本','交易号','下单时间','完成时间']);
            $rs = $DB->query("SELECT * FROM shua_orders WHERE addtime>=:s AND addtime<=:e ORDER BY id DESC LIMIT 20000", [':s'=>$sTime,':e'=>$eTime]);
            $statusMap = ['0'=>'待处理','1'=>'已完成','2'=>'处理中','3'=>'已退款','-1'=>'已取消'];
            while ($r = $rs->fetch()) {
                fputcsv($out, array_map('csv_cell_safe', [$r['id'],$r['tid'],$r['userid'],$r['djzt'],$statusMap[$r['status']]??$r['status'],$r['money'],$r['cost'],$r['tradeno'],$r['addtime'],$r['endtime']]));
            }
        } elseif ($type === 'goods') {
            fputcsv($out, ['商品ID','名称','分类ID','售价','成本','库存数','状态','添加时间']);
            $rs = $DB->query("SELECT t.tid,t.name,t.cid,t.price,t.cost,t.active,t.value,(SELECT count(*) FROM shua_faka f WHERE f.tid=t.tid AND f.orderid=0) AS stock FROM shua_tools t ORDER BY t.tid DESC LIMIT 20000");
            while ($r = $rs->fetch()) {
                fputcsv($out, array_map('csv_cell_safe', [$r['tid'],$r['name'],$r['cid'],$r['price'],$r['cost'],$r['stock'],intval($r['active'])===1?'上架':'下架',$r['value']]));
            }
        } else {
            fputcsv($out, ['时间','类型','动作','操作者','IP','结果','详情']);
            $rs = $DB->query("SELECT * FROM shua_audit_log WHERE addtime>=:s AND addtime<=:e ORDER BY id DESC LIMIT 20000", [':s'=>$sTime,':e'=>$eTime]);
            $catMap = ['login'=>'登录','operation'=>'操作','system'=>'系统'];
            while ($r = $rs->fetch()) {
                fputcsv($out, array_map('csv_cell_safe', [$r['addtime'],$catMap[$r['category']]??$r['category'],$r['action_name']?:$r['action'],$r['operator'],$r['ip'],intval($r['result'])?'成功':'失败',mb_substr(strval($r['detail']),0,200)]));
            }
        }
    } catch (\Exception $e) {}
    fclose($out);
    exit;
}

// 导出判断之后才引入 head（导出时不输出任何 HTML）
include './head.php';

// 预览统计
$preview = 0;
try {
    if ($type === 'orders') $preview = intval($DB->getColumn("SELECT count(*) FROM shua_orders WHERE addtime>=:s AND addtime<=:e", [':s'=>$sTime,':e'=>$eTime]));
    elseif ($type === 'audit') $preview = intval($DB->getColumn("SELECT count(*) FROM shua_audit_log WHERE addtime>=:s AND addtime<=:e", [':s'=>$sTime,':e'=>$eTime]));
    else $preview = intval($DB->getColumn("SELECT count(*) FROM shua_tools"));
} catch (\Exception $e) {}
?>
<div class="col-sm-12 col-md-10 center-block" style="float:none;">
    <div class="block">
        <div class="block-title"><h2><i class="fa fa-download"></i> 数据导出中心</h2></div>
        <div class="alert alert-info" style="font-size:12.5px">
            <i class="fa fa-info-circle"></i> 统一导出订单 / 商品 / 审计日志为 Excel 可直接打开的 CSV（UTF-8 BOM，中文不乱码）。单次最多 2 万条。
        </div>
        <form method="get" action="export_center.php" class="form-inline" style="margin-bottom:14px;">
            <div class="form-group" style="margin-right:10px">
                <label>数据类型　</label>
                <select name="type" class="form-control input-sm">
                    <option value="orders" <?php echo $type==='orders'?'selected':'' ?>>订单数据</option>
                    <option value="goods" <?php echo $type==='goods'?'selected':'' ?>>商品数据</option>
                    <option value="audit" <?php echo $type==='audit'?'selected':'' ?>>审计日志</option>
                </select>
            </div>
            <div class="form-group" style="margin-right:10px">
                <label>开始　</label><input type="date" name="start" class="form-control input-sm" value="<?php echo htmlspecialchars($start) ?>">
            </div>
            <div class="form-group" style="margin-right:10px">
                <label>结束　</label><input type="date" name="end" class="form-control input-sm" value="<?php echo htmlspecialchars($end) ?>">
            </div>
            <button type="submit" class="btn btn-primary btn-sm"><i class="fa fa-search"></i> 预览</button>
            <a href="?type=<?php echo $type ?>&start=<?php echo urlencode($start) ?>&end=<?php echo urlencode($end) ?>&export=1" class="btn btn-success btn-sm" onclick="return confirm('确认导出当前筛选的数据？')"><i class="fa fa-download"></i> 导出 CSV</a>
        </form>
        <table class="table table-bordered" style="font-size:13px;max-width:520px">
            <tr><th style="width:140px">当前数据类型</th><td><?php echo ['orders'=>'订单数据','goods'=>'商品数据','audit'=>'审计日志'][$type] ?></td></tr>
            <tr><th>时间范围</th><td><?php echo htmlspecialchars($start) ?> ~ <?php echo htmlspecialchars($end) ?><?php echo $type==='goods'?'（商品为全量）':'' ?></td></tr>
            <tr><th>预计导出条数</th><td><b class="text-primary"><?php echo $preview ?></b> 条</td></tr>
        </table>
    </div>
</div>
