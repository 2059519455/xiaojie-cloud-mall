<?php
// 优惠券券码管理（卡密式）
include('../includes/common.php');
$title = '优惠券券码管理';
include_once('head.php');

if ($islogin != 1) {
    showmsg('未登录', 'login.php');
    exit;
}

if (!class_exists('\\lib\\Coupon')) {
    echo '<div class="col-xs-12"><div class="block"><div class="block-content">优惠券服务类未加载，请确认 includes/lib/Coupon.php 存在。</div></div></div>';
    exit;
}

$couponSrv = new \lib\Coupon();
$cid  = isset($_GET['cid']) ? intval($_GET['cid']) : 0;
$act  = isset($_GET['act']) ? trim($_GET['act']) : 'list';
$zid  = 0;

$coupon = null;
if ($cid > 0) {
    $coupon = $DB->getRow("SELECT * FROM pre_coupons WHERE cid=:cid LIMIT 1", array(':cid' => $cid));
    if (!$coupon) {
        showmsg('优惠券不存在', 'coupons.php');
        exit;
    }
}

// 动作处理
$msg = '';
$msgType = 'success';

// 批量生成
if ($act == 'gen' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $genCid = isset($_POST['cid']) ? intval($_POST['cid']) : 0;
    $num    = isset($_POST['num']) ? intval($_POST['num']) : 10;
    $len    = isset($_POST['len']) ? intval($_POST['len']) : 16;
    $prefix = isset($_POST['prefix']) ? trim($_POST['prefix']) : '';
    $batch  = isset($_POST['batch']) ? trim($_POST['batch']) : '';
    if ($genCid <= 0 || $num <= 0) {
        $msg = '请填写有效的优惠券和生成数量';
        $msgType = 'danger';
    } else {
        $res = $couponSrv->genCodes($genCid, 0, $num, $len, $prefix, $batch);
        if ($res['ok'] > 0) {
            $msg = '已生成 ' . $res['ok'] . ' 个券码，批次：' . htmlspecialchars($res['batch'])
                 . '（可在下方列表中查看 / 导出）';
        } else {
            $msg = '生成失败，请检查券码表是否可用';
            $msgType = 'danger';
        }
    }
    $cid = $genCid;
    $act = 'list';
}

// 修改状态（1已用 / 2停用 / 0恢复）
elseif ($act == 'status' && isset($_GET['kid'])) {
    $st = isset($_GET['st']) ? intval($_GET['st']) : 0;
    if ($couponSrv->setCodeStatus(intval($_GET['kid']), $st)) {
        $msg = '状态已更新';
    } else {
        $msg = '状态更新失败';
        $msgType = 'danger';
    }
    $act = 'list';
}

// 删除单个码
elseif ($act == 'delete' && isset($_GET['kid'])) {
    if ($couponSrv->deleteCode(intval($_GET['kid']))) {
        $msg = '已删除';
    } else {
        $msg = '删除失败';
        $msgType = 'danger';
    }
    $act = 'list';
}

// 清空（默认只清未使用的）
elseif ($act == 'clear' && $cid > 0) {
    if ($couponSrv->clearCodes($cid, true)) {
        $msg = '已清空该券下所有未使用的券码';
    } else {
        $msg = '清空失败';
        $msgType = 'danger';
    }
    $act = 'list';
}

// 导出（纯文本下载）
elseif ($act == 'export' && $cid > 0) {
    $st = isset($_GET['st']) ? intval($_GET['st']) : 0;
    $codes = $couponSrv->exportCodes($cid, $st);
    header('Content-Type: text/plain; charset=utf-8');
    header('Content-Disposition: attachment; filename="coupon_codes_' . $cid . '_' . date('YmdHis') . '.txt"');
    echo implode("\r\n", $codes);
    exit;
}

// 列表数据
if ($act == 'list') {
    if ($cid > 0 && !$coupon) {
        $coupon = $DB->getRow("SELECT * FROM pre_coupons WHERE cid=:cid LIMIT 1", array(':cid' => $cid));
    }
    $stats  = $cid > 0 ? $couponSrv->codeStats($cid) : array('total' => 0, 'unused' => 0, 'used' => 0, 'disabled' => 0);
    $status = isset($_GET['status']) ? intval($_GET['status']) : -1;
    $kw     = isset($_GET['kw']) ? trim($_GET['kw']) : '';
    $bt     = isset($_GET['batch']) ? trim($_GET['batch']) : '';
    $page   = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
    $size   = 50;
    $total  = $couponSrv->countCodes($cid, $status, $kw, $bt);
    $pages  = max(1, ceil($total / $size));
    if ($page > $pages) {
        $page = $pages;
    }
    $rows   = $couponSrv->listCodes($cid, $status, ($page - 1) * $size, $size, $kw, $bt);

    echo '<div class="col-xs-12">';

    if ($msg !== '') {
        echo '<div class="alert alert-' . $msgType . '">' . $msg . '</div>';
    }

    // ---- 顶部：券信息 + 统计 ----
    echo '<div class="block">
        <div class="block-title">
            <h2><strong>券码管理</strong>' . ($coupon ? '　<small>' . htmlspecialchars($coupon['name']) . '（ID ' . $coupon['cid'] . '）</small>' : '') . '</h2>
        </div>
        <div class="block-content">
            <div class="row">
                <div class="col-md-8">
                    <p class="form-control-static">
                        券码池：<b class="text-success">' . $stats['unused'] . '</b> 个未使用
                        ／ <b class="text-muted">' . $stats['used'] . '</b> 个已使用
                        ／ <b class="text-danger">' . $stats['disabled'] . '</b> 个已停用
                        ／ 共 <b>' . $stats['total'] . '</b> 个
                    </p>
                    <p class="help-block">
                        券码与卡密同逻辑：<b>一码一用</b>，用户在前台输入券码兑换后即标记已用。<br>
                        券上「券码」字段现在当作<b>券码前缀 + 启用券码模式的开关</b>：留空 = 无需券码，可直接领取 / 自动发放；填写 = 该券需凭码兑换（自动发放不受影响）。
                    </p>
                </div>
                <div class="col-md-4 text-right">
                    <a href="coupons.php" class="btn btn-default"><i class="fa fa-arrow-left"></i> 返回优惠券列表</a>
                    ' . ($cid > 0 ? '<a href="?cid=' . $cid . '&act=export&st=0" class="btn btn-primary"><i class="fa fa-download"></i> 导出未使用</a>
                    <a href="?cid=' . $cid . '&act=export&st=-1" class="btn btn-default"><i class="fa fa-download"></i> 导出全部</a>' : '') . '
                </div>
            </div>
        </div>
    </div>';

    // ---- 生成表单 ----
    if ($cid > 0) {
        echo '<div class="block">
        <div class="block-title"><h3 class="panel-title"><strong>批量生成券码</strong></h3></div>
        <div class="block-content">
            <form method="post" action="?act=gen" class="form-horizontal form-bordered">
                <input type="hidden" name="cid" value="' . $cid . '">
                <div class="form-group">
                    <label class="col-md-2 control-label">生成数量</label>
                    <div class="col-md-3">
                        <input type="number" name="num" class="form-control" value="10" min="1" max="5000" required>
                    </div>
                    <label class="col-md-2 control-label">随机长度</label>
                    <div class="col-md-3">
                        <input type="number" name="len" class="form-control" value="16" min="6" max="32">
                        <span class="help-block">不含前缀，已剔除 0/O/1/I 等易混淆字符</span>
                    </div>
                </div>
                <div class="form-group">
                    <label class="col-md-2 control-label">券码前缀</label>
                    <div class="col-md-3">
                        <input type="text" name="prefix" class="form-control" placeholder="如 VIP，留空则用券上配置" value="' . htmlspecialchars(isset($coupon['code']) ? $coupon['code'] : '') . '">
                    </div>
                    <label class="col-md-2 control-label">批次号</label>
                    <div class="col-md-3">
                        <input type="text" name="batch" class="form-control" placeholder="留空自动生成">
                    </div>
                </div>
                <div class="form-group form-actions">
                    <div class="col-md-10 col-md-offset-2">
                        <button type="submit" class="btn btn-success"><i class="fa fa-magic"></i> 生成</button>
                        <a href="?cid=' . $cid . '&act=clear" class="btn btn-danger" onclick="return confirm(\'确定清空该券下所有未使用的券码？\');"><i class="fa fa-trash"></i> 清空未使用</a>
                    </div>
                </div>
            </form>
        </div>
    </div>';
    }

    // ---- 筛选 ----
    echo '<div class="block">
        <div class="block-content">
            <form method="get" class="form-inline">
                <input type="hidden" name="cid" value="' . $cid . '">
                <div class="form-group">
                    <select name="status" class="form-control">
                        <option value="-1"' . ($status == -1 ? ' selected' : '') . '>全部状态</option>
                        <option value="0"' . ($status == 0 ? ' selected' : '') . '>未使用</option>
                        <option value="1"' . ($status == 1 ? ' selected' : '') . '>已使用</option>
                        <option value="2"' . ($status == 2 ? ' selected' : '') . '>已停用</option>
                    </select>
                </div>
                <div class="form-group">
                    <input type="text" name="kw" class="form-control" placeholder="券码关键词" value="' . htmlspecialchars($kw) . '">
                </div>
                <div class="form-group">
                    <input type="text" name="batch" class="form-control" placeholder="批次号" value="' . htmlspecialchars($bt) . '">
                </div>
                <button type="submit" class="btn btn-primary"><i class="fa fa-search"></i> 筛选</button>
                <a href="?cid=' . $cid . '" class="btn btn-default">重置</a>
            </form>
        </div>
    </div>';

    // ---- 列表 ----
    // 列比较多（券码本身又长），手机上放不下，这里用横向滑动窗口：
    // 外层容器 overflow-x:auto + 触摸惯性滚动，表格给一个最小宽度保证列不被挤压变形。
    echo '<style>
.cc-scroll {
    overflow-x: auto;
    overflow-y: hidden;
    -webkit-overflow-scrolling: touch;   /* iOS 惯性滑动 */
    width: 100%;
}
.cc-scroll > table {
    min-width: 760px;      /* 保证列不被挤扁，超出部分靠滑动看 */
    margin-bottom: 0;
}
.cc-scroll th,
.cc-scroll td {
    white-space: nowrap;   /* 单元格不换行，才有"横向滑动"的意义 */
}
.cc-scroll td code {
    white-space: nowrap;
    font-size: 12px;
}
.cc-scroll::-webkit-scrollbar { height: 8px; }
.cc-scroll::-webkit-scrollbar-thumb { background: #c1c1c1; border-radius: 4px; }
.cc-scroll::-webkit-scrollbar-track { background: #f1f1f1; }
/* 手机上给操作按钮留点点击面积 */
@media (max-width: 767px) {
    .cc-scroll .btn-xs { padding: 5px 8px; font-size: 12px; }
}
.cc-swipe-tip { display: none; font-size: 12px; color: #999; margin-bottom: 6px; }
@media (max-width: 767px) {
    .cc-swipe-tip { display: block; }
}
</style>';

    echo '<div class="block">
        <div class="block-content">
            <div class="cc-swipe-tip"><i class="fa fa-hand-o-right"></i> 表格可左右滑动查看全部列</div>
            <div class="table-responsive cc-scroll">
            <table class="table table-bordered table-striped table-vcenter">
                <thead>
                    <tr>
                        <th style="width:60px;">ID</th>
                        <th>券码</th>
                        ' . ($cid <= 0 ? '<th style="width:160px;">所属优惠券</th>' : '') . '
                        <th style="width:80px;">状态</th>
                        <th style="width:90px;">使用者</th>
                        <th style="width:150px;">使用时间</th>
                        <th style="width:130px;">批次</th>
                        <th style="width:170px;">操作</th>
                    </tr>
                </thead>
                <tbody>';
    if (!empty($rows)) {
        $stText = array(0 => '<span class="label label-success">未使用</span>',
                        1 => '<span class="label label-default">已使用</span>',
                        2 => '<span class="label label-danger">已停用</span>');
        $cnameCache = array();
        foreach ($rows as $r) {
            $name = '';
            if ($cid <= 0) {
                $rcid = intval($r['cid']);
                if (!isset($cnameCache[$rcid])) {
                    $c = $DB->getRow("SELECT name FROM pre_coupons WHERE cid=:cid LIMIT 1", array(':cid' => $rcid));
                    $cnameCache[$rcid] = $c ? $c['name'] : '（券已删除）';
                }
                $name = '<td>' . htmlspecialchars($cnameCache[$rcid]) . '</td>';
            }
            echo '<tr>
                <td>' . intval($r['kid']) . '</td>
                <td><code>' . htmlspecialchars($r['code']) . '</code></td>
                ' . $name . '
                <td>' . (isset($stText[intval($r['status'])]) ? $stText[intval($r['status'])] : '') . '</td>
                <td>' . (intval($r['status']) == 1 ? htmlspecialchars($r['userid']) : '-') . '</td>
                <td>' . (empty($r['used_time']) ? '-' : htmlspecialchars($r['used_time'])) . '</td>
                <td>' . htmlspecialchars(isset($r['batch']) ? $r['batch'] : '') . '</td>
                <td>
                    ' . (intval($r['status']) != 1 ? '<a href="?cid=' . $cid . '&act=status&kid=' . intval($r['kid']) . '&st=1" class="btn btn-xs btn-warning" onclick="return confirm(\'标记为已使用？该码将不能再兑换\');">标记已用</a>' : '') . '
                    ' . (intval($r['status']) != 2 ? '<a href="?cid=' . $cid . '&act=status&kid=' . intval($r['kid']) . '&st=2" class="btn btn-xs btn-danger" onclick="return confirm(\'停用该券码？\');">停用</a>' : '<a href="?cid=' . $cid . '&act=status&kid=' . intval($r['kid']) . '&st=0" class="btn btn-xs btn-info" onclick="return confirm(\'恢复为未使用？\');">恢复</a>') . '
                    <a href="?cid=' . $cid . '&act=delete&kid=' . intval($r['kid']) . '" class="btn btn-xs btn-default" onclick="return confirm(\'删除该券码？\');"><i class="fa fa-trash"></i></a>
                </td>
            </tr>';
        }
    } else {
        $colspan = ($cid > 0) ? 7 : 8;
        echo '<tr><td colspan="' . $colspan . '" class="text-center">暂无券码，用上方表单批量生成</td></tr>';
    }
    echo '</tbody></table>
            </div><!-- /.cc-scroll -->';

    // 简易分页
    if ($pages > 1) {
        echo '<div class="pull-right"><ul class="pagination">';
        for ($p = 1; $p <= $pages; $p++) {
            echo '<li' . ($p == $page ? ' class="active"' : '') . '><a href="?cid=' . $cid . '&status=' . $status
               . '&kw=' . urlencode($kw) . '&batch=' . urlencode($bt) . '&page=' . $p . '">' . $p . '</a></li>';
        }
        echo '</ul></div><div class="clearfix"></div>';
    }

    echo '</div></div></div>';
}
?>
</body>
</html>
