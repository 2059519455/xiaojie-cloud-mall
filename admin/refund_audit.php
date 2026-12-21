<?php
// 退款审核管理
include("../includes/common.php");
$title='退款审核管理';
include './head.php';
if($islogin==1){}else exit("<script language='javascript'>window.location.href='./login.php';</script>");

$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$zid_filter = isset($_GET['zid']) ? intval($_GET['zid']) : 0;
$oid_filter = isset($_GET['oid']) ? intval($_GET['oid']) : 0;

$sql = "1=1";
$binds = [];
if($status_filter !== ''){
    $sql .= " AND r.status = :status";
    $binds[':status'] = intval($status_filter);
}
if($zid_filter > 0){
    $sql .= " AND r.zid = :zid";
    $binds[':zid'] = $zid_filter;
}
if($oid_filter > 0){
    $sql .= " AND r.order_id = :oid";
    $binds[':oid'] = $oid_filter;
}

$countPending = $DB->getColumn("SELECT COUNT(*) FROM pre_refund_requests WHERE status=0");
$countApproved = $DB->getColumn("SELECT COUNT(*) FROM pre_refund_requests WHERE status=1");
$countRejected = $DB->getColumn("SELECT COUNT(*) FROM pre_refund_requests WHERE status=2");

$total = $DB->getColumn("SELECT COUNT(*) FROM pre_refund_requests r WHERE $sql", $binds);
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// 审核通过时 admin_remark 是结构化 JSON，列表里显示成「实退 / 扣分站 / 扣供应商」
function refundAuditRemark($remark, $status){
    if($status != 1 || empty($remark)) return ['', htmlspecialchars($remark ?? '')];
    $a = json_decode($remark, true);
    if(!is_array($a) || !isset($a['apply_money'])) return ['', htmlspecialchars($remark)];
    $bits = [];
    if(floatval($a['refund_money'] ?? 0) > 0) $bits[] = '退余额 ¥'.number_format($a['refund_money'],2);
    if(floatval($a['site_cut'] ?? 0) > 0)    $bits[] = '扣分站 ¥'.number_format($a['site_cut'],2);
    if(floatval($a['sup_cut'] ?? 0) > 0)     $bits[] = '扣供应商 ¥'.number_format($a['sup_cut'],2);
    if(!empty($a['card_back']))              $bits[] = '卡密已回库';
    $note = trim($a['note'] ?? '');
    return [htmlspecialchars(implode(' / ', $bits) ?: '无资金动作'), htmlspecialchars($note)];
}

$rs = $DB->query("SELECT r.*, s.user as site_user, s.rmb as site_rmb, o.input as order_input, o.tid as order_tid, t.name as tool_name 
    FROM pre_refund_requests r 
    LEFT JOIN pre_site s ON r.zid = s.zid 
    LEFT JOIN pre_orders o ON r.order_id = o.id 
    LEFT JOIN pre_tools t ON o.tid = t.tid 
    WHERE $sql 
    ORDER BY r.id DESC LIMIT $offset, $limit", $binds);
?>

<div class="col-sm-12 col-md-10 center-block" style="float:none;">
    <div class="block">
        <div class="block-title"><h2><i class="fa fa-money"></i> 退款审核管理</h2></div>

        <!-- 统计 -->
        <div class="row text-center" style="margin-bottom:15px;">
            <div class="col-xs-4">
                <div class="panel panel-warning">
                    <div class="panel-heading" style="padding:8px;"><small>待审核</small></div>
                    <div class="panel-body" style="padding:10px;font-size:20px;font-weight:bold;color:#f0ad4e;"><?php echo $countPending; ?></div>
                </div>
            </div>
            <div class="col-xs-4">
                <div class="panel panel-success">
                    <div class="panel-heading" style="padding:8px;"><small>已通过</small></div>
                    <div class="panel-body" style="padding:10px;font-size:20px;font-weight:bold;color:#5cb85c;"><?php echo $countApproved; ?></div>
                </div>
            </div>
            <div class="col-xs-4">
                <div class="panel panel-danger">
                    <div class="panel-heading" style="padding:8px;"><small>已拒绝</small></div>
                    <div class="panel-body" style="padding:10px;font-size:20px;font-weight:bold;color:#d9534f;"><?php echo $countRejected; ?></div>
                </div>
            </div>
        </div>

        <!-- 筛选 -->
        <form method="get" class="form-inline" style="margin-bottom:15px;">
            <div class="form-group">
                <select name="status" class="form-control input-sm">
                    <option value="">全部状态</option>
                    <option value="0" <?php echo $status_filter==='0'?'selected':''; ?>>待审核</option>
                    <option value="1" <?php echo $status_filter==='1'?'selected':''; ?>>已通过</option>
                    <option value="2" <?php echo $status_filter==='2'?'selected':''; ?>>已拒绝</option>
                </select>
            </div>
            <div class="form-group">
                <input type="text" name="zid" class="form-control input-sm" placeholder="分站ID" value="<?php echo $zid_filter>0?$zid_filter:''; ?>" style="width:90px;">
            </div>
            <div class="form-group">
                <input type="text" name="oid" class="form-control input-sm" placeholder="订单ID" value="<?php echo $oid_filter>0?$oid_filter:''; ?>" style="width:90px;">
            </div>
            <button type="submit" class="btn btn-primary btn-sm"><i class="fa fa-search"></i> 筛选</button>
            <a href="refund_audit.php" class="btn btn-default btn-sm">重置</a>
            <span class="text-muted pull-right" style="line-height:30px;">共 <?php echo $total; ?> 条</span>
        </form>

        <!-- 列表 -->
        <div class="table-responsive">
            <table class="table table-striped table-bordered table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>订单</th>
                        <th>分站</th>
                        <th>商品</th>
                        <th>申请金额</th>
                        <th>申请理由</th>
                        <th>实退 / 扣除</th>
                        <th>状态</th>
                        <th>时间</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody>
                <?php if($total == 0): ?>
                    <tr><td colspan="10" class="text-center text-muted" style="padding:40px;"><i class="fa fa-inbox" style="font-size:24px;display:block;margin-bottom:8px;"></i>暂无退款申请记录</td></tr>
                <?php else: ?>
                <?php while($res = $rs->fetch(PDO::FETCH_ASSOC)): ?>
                    <tr id="row_<?php echo $res['id']; ?>">
                        <td><b><?php echo $res['id']; ?></b></td>
                        <td><a href="list.php?id=<?php echo $res['order_id']; ?>" target="_blank">#<?php echo $res['order_id']; ?></a></td>
                        <td><?php echo htmlspecialchars($res['site_user'] ?? '-'); ?><br><small class="text-muted">zid:<?php echo $res['zid']; ?></small></td>
                        <td><?php echo htmlspecialchars($res['tool_name'] ?? '-'); ?></td>
                        <td style="color:#d9534f;font-weight:bold;">¥<?php echo number_format($res['money'], 2); ?></td>
                        <td style="max-width:200px;">
                            <?php 
                            $reasonText = htmlspecialchars($res['reason'] ?: '-');
                            $reasonShort = mb_strlen($res['reason'] ?? '') > 20 ? mb_substr($res['reason'], 0, 20) . '...' : $reasonText;
                            ?>
                            <span style="word-break:break-all;cursor:pointer;color:#337ab7;" onclick="showDetail(<?php echo $res['id']; ?>)" title="点击查看完整详情"><?php echo $reasonShort; ?></span>
                        </td>
                        <td style="font-size:12px;">
                            <?php $ra = refundAuditRemark($res['admin_remark'] ?? '', intval($res['status'])); ?>
                            <?php if($ra[0] !== ''): ?><span style="color:#5cb85c;"><?php echo $ra[0]; ?></span><?php else: ?><span class="text-muted">-</span><?php endif; ?>
                            <?php if($ra[1] !== ''): ?><br><small class="text-muted" title="管理员备注"><?php echo $ra[1]; ?></small><?php endif; ?>
                        </td>
                        <td>
                            <?php if($res['status']==0): ?>
                                <span class="label label-warning">待审核</span>
                            <?php elseif($res['status']==1): ?>
                                <span class="label label-success">已通过</span>
                            <?php else: ?>
                                <span class="label label-danger">已拒绝</span>
                            <?php endif; ?>
                        </td>
                        <td><small class="text-muted"><?php echo $res['created_at']; ?></small></td>
                        <td>
                            <button class="btn btn-xs btn-info" onclick="showDetail(<?php echo $res['id']; ?>)"><i class="fa fa-eye"></i> 详情</button>
                            <?php if($res['status']==0): ?>
                                <button class="btn btn-xs btn-success" onclick="doApprove(<?php echo $res['id']; ?>)"><i class="fa fa-check"></i> 同意</button>
                                <button class="btn btn-xs btn-danger" onclick="doReject(<?php echo $res['id']; ?>)"><i class="fa fa-times"></i> 拒绝</button>
                            <?php else: ?>
                                <span class="text-muted">已处理</span>
                                <?php $ra2 = refundAuditRemark($res['admin_remark'] ?? '', intval($res['status'])); ?>
                                <?php if($ra2[0] !== '' || $ra2[1] !== ''): ?>
                                    <br><small class="<?php echo intval($res['status'])==2?'text-danger':'text-success'; ?>"><?php echo $ra2[0] ?: $ra2[1]; ?></small>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if($total > $limit): ?>
        <div class="text-center">
            <ul class="pagination pagination-sm">
                <?php 
                $totalPage = ceil($total / $limit);
                $baseUrl = 'refund_audit.php?status='.$status_filter.'&zid='.$zid_filter.'&oid='.$oid_filter;
                for($i = 1; $i <= $totalPage; $i++){
                    $active = $i == $page ? 'class="active"' : '';
                    echo '<li '.$active.'><a href="'.$baseUrl.'&page='.$i.'">'.$i.'</a></li>';
                }
                ?>
            </ul>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
function doApprove(id){
    var ii = layer.load(2, {shade:[0.1,'#fff']});
    $.get('ajax_refund.php?act=refundInfo&id='+id+'&_='+Date.now(), function(res){
        layer.close(ii);
        if(res.code != 0){ layer.alert(res.msg || '获取申请信息失败', {icon:2}); return; }
        var d = res.data;
        var esc = function(v){ return $('<div/>').text(v == null ? '' : String(v)).html(); };
        var moneyBox = function(key, val, max){
            return '<input id="ra_'+key+'" type="number" step="0.01" min="0.01" class="form-control input-sm" style="width:110px;display:inline-block;" value="'+val.toFixed(2)+'" data-max="'+max.toFixed(2)+'">';
        };
        var h = '<div style="padding:14px 16px 8px;font-size:13px;line-height:1.6;">';
        h += '<div style="background:#f7f9fc;border-radius:6px;padding:10px;margin-bottom:12px;">';
        h += '<div><b>申请理由：</b><span style="word-break:break-all;">' + esc(d.reason || '未填写') + '</span></div>';
        h += '<div><b>申请金额：</b><span style="color:#d9534f;font-size:16px;font-weight:bold;">¥' + Number(d.apply_money).toFixed(2) + '</span>';
        h += '　<small class="text-muted">订单金额 ¥' + Number(d.order_money).toFixed(2) + '</small></div>';
        h += '<div><b>订单：</b>#' + d.order_id + '　' + esc(d.tool_name || '-') + '　<small class="text-muted">' + esc(d.site_user || '') + ' (zid:' + d.zid + ')</small></div>';
        h += '</div>';
        h += '<div style="color:#666;margin-bottom:8px;">勾选要执行的资金动作，金额可自行修改：</div>';
        // 1. 退余额给用户（默认 = 用户申请金额）
        h += '<div style="padding:7px 0;border-bottom:1px solid #eee;">';
        h += '<label style="font-weight:normal;margin:0;"><input type="checkbox" id="ra_f_user" checked> 退余额给用户</label> ';
        h += moneyBox('m_user', Number(d.apply_money) > 0 ? Number(d.apply_money) : Number(d.order_money), Number(d.order_money));
        h += ' <small class="text-muted">上限 ¥' + Number(d.order_money).toFixed(2) + '</small></div>';
        // 2/3. 两项利润：取到才显示（沿用订单管理页「无利润不显示」规则）
        if(Number(d.site_profit) > 0){
            h += '<div style="padding:7px 0;border-bottom:1px solid #eee;">';
            h += '<label style="font-weight:normal;margin:0;"><input type="checkbox" id="ra_f_site" checked> 扣下级分站利润</label> ';
            h += moneyBox('m_site', Number(d.site_profit), Number(d.site_profit));
            h += ' <small class="text-muted">本单已入账 ¥' + Number(d.site_profit).toFixed(2) + '</small></div>';
        }
        if(Number(d.sup_profit) > 0){
            h += '<div style="padding:7px 0;border-bottom:1px solid #eee;">';
            h += '<label style="font-weight:normal;margin:0;"><input type="checkbox" id="ra_f_sup" checked> 扣供应商利润</label> ';
            h += moneyBox('m_sup', Number(d.sup_profit), Number(d.sup_profit));
            h += ' <small class="text-muted">供货价×份数 ¥' + Number(d.sup_profit).toFixed(2) + '</small></div>';
        }
        if(Number(d.is_faka) === 1){
            h += '<div style="padding:7px 0;border-bottom:1px solid #eee;">';
            h += '<label style="font-weight:normal;margin:0;"><input type="checkbox" id="ra_f_card"> 卡密改为未使用并重新入库</label>';
            h += ' <small class="text-muted">本单 ' + d.card_count + ' 张</small></div>';
        }
        h += '<div style="margin-top:10px;"><input id="ra_note" class="form-control input-sm" maxlength="100" placeholder="管理员备注（选填）"></div>';
        h += '<div style="margin-top:8px;color:#999;font-size:12px;">同一事务执行，失败整体回滚；只回库卡密时不改订单状态。</div>';
        h += '</div>';
        layer.open({
            type: 1,
            title: '审核退款申请 #' + id,
            area: window.innerWidth < 768 ? ['94%', 'auto'] : ['540px', 'auto'],
            content: h,
            btn: ['同意并退款', '取消'],
            yes: function(index){
                var payload = {note: $('#ra_note').val() || ''};
                var any = false;
                var take = function(flag, key){
                    var on = $('#ra_'+flag).length && $('#ra_'+flag).is(':checked');
                    if(!on) return;
                    var v = parseFloat($('#ra_'+key).val());
                    var mx = parseFloat($('#ra_'+key).attr('data-max'));
                    if(isNaN(v) || v <= 0){ layer.msg('请填写有效金额', {icon:2}); return null; }
                    if(v > mx + 0.001){ layer.msg('金额不能超过 ¥'+mx.toFixed(2), {icon:2}); return null; }
                    payload[flag] = 1; payload[key] = v; any = true; return v;
                };
                if($('#ra_f_user').length){
                    if($('#ra_f_user').is(':checked')){
                        var v = parseFloat($('#ra_m_user').val());
                        var mx = parseFloat($('#ra_m_user').attr('data-max'));
                        if(isNaN(v) || v <= 0){ layer.msg('请填写实际退款金额', {icon:2}); return; }
                        if(v > mx + 0.001){ layer.msg('实际退款金额不能超过订单金额 ¥'+mx.toFixed(2), {icon:2}); return; }
                        payload.f_user = 1; payload.m_user = v; any = true;
                    }
                }
                if($('#ra_f_site').length && $('#ra_f_site').is(':checked')){
                    if(take('f_site','m_site') === null) return; any = true;
                }
                if($('#ra_f_sup').length && $('#ra_f_sup').is(':checked')){
                    if(take('f_sup','m_sup') === null) return; any = true;
                }
                if($('#ra_f_card').length && $('#ra_f_card').is(':checked')){ payload.f_card = 1; any = true; }
                if(!any){ layer.msg('请至少勾选一项', {icon:2}); return; }
                layer.close(index);
                var ii2 = layer.load(2, {shade:[0.1,'#fff']});
                $.post('ajax_refund.php?act=approve&id='+id, payload, function(data){
                    layer.close(ii2);
                    if(data.code == 1){
                        layer.alert(data.msg, {icon:1, title:'审核通过'}, function(){ location.reload(); });
                    }else{
                        layer.alert(data.msg, {icon:2, title:'操作失败'});
                    }
                }, 'json').fail(function(){
                    layer.close(ii2); layer.alert('请求失败', {icon:2});
                });
            }
        });
    }, 'json').fail(function(){
        layer.close(ii); layer.alert('请求失败', {icon:2});
    });
}

function doReject(id){
    layer.prompt({
        title: '拒绝退款申请',
        formType: 2,
        value: '',
        maxlength: 200,
        area: ['320px', '120px']
    }, function(text, index){
        if(!text || text.trim() === ''){
            layer.msg('拒绝原因不能为空', {icon:2, time:2000});
            return false;
        }
        layer.close(index);
        var ii = layer.load(2, {shade:[0.1,'#fff']});
        $.post('ajax_refund.php?act=reject&id='+id, {remark: text}, function(data){
            layer.close(ii);
            if(data.code == 1){
                layer.alert(data.msg, {icon:1, title:'操作成功'}, function(){ location.reload(); });
            }else{
                layer.alert(data.msg, {icon:2, title:'操作失败'});
            }
        }, 'json').fail(function(){
            layer.close(ii);
            layer.alert('请求失败', {icon:2});
        });
    });
}

function showDetail(id){
    var ii = layer.load(2, {shade:[0.1,'#fff']});
    $.get('ajax_refund.php?act=detail&id='+id, function(data){
        layer.close(ii);
        if(data.code == 1){
            var d = data.data;
            var statusText = d.status==0 ? '<span class="label label-warning">待审核</span>' : (d.status==1 ? '<span class="label label-success">已通过</span>' : '<span class="label label-danger">已拒绝</span>');
            var html = '<div style="padding:15px;font-size:14px;line-height:1.8;">' +
                '<p><b>申请ID：</b>#' + d.id + '</p>' +
                '<p><b>订单ID：</b><a href="list.php?id=' + d.order_id + '" target="_blank">#' + d.order_id + '</a></p>' +
                '<p><b>分站：</b>' + (d.site_user || '-') + ' <small class="text-muted">(zid:' + d.zid + ')</small></p>' +
                '<p><b>商品：</b>' + (d.tool_name || '-') + '</p>' +
                '<p><b>申请金额：</b><span style="color:#d9534f;font-weight:bold;">¥' + Number(d.money).toFixed(2) + '</span></p>' +
                '<p><b>状态：</b>' + statusText + '</p>' +
                (d.refund_money !== null && d.refund_money !== undefined ?
                    '<div style="background:#f7f9fc;border-radius:6px;padding:9px;margin:6px 0;">' +
                    '<div><b>实际退款：</b><span style="color:#5cb85c;font-weight:bold;">¥' + Number(d.refund_money).toFixed(2) + '</span></div>' +
                    '<div><b>扣下级分站利润：</b>¥' + Number(d.site_cut||0).toFixed(2) + '　<b>扣供应商利润：</b>¥' + Number(d.sup_cut||0).toFixed(2) + '</div>' +
                    (d.card_back ? '<div><b>卡密：</b>已恢复未使用并重新入库</div>' : '') +
                    '</div>' : '') +
                '<p><b>退款原因：</b><div style="padding:8px;background:#f5f5f5;border-radius:4px;word-break:break-all;max-height:200px;overflow-y:auto;">' + (d.reason || '<span class="text-muted">未填写</span>') + '</div></p>' +
                '<p><b>提交时间：</b>' + d.created_at + '</p>' +
                '<p><b>处理时间：</b>' + (d.updated_at || '<span class="text-muted">未处理</span>') + '</p>' +
                (d.admin_remark ? '<p><b>管理员备注：</b><span class="text-danger">' + d.admin_remark + '</span></p>' : '') +
                '</div>';
            layer.open({
                type: 1,
                title: '退款申请详情 #' + d.id,
                area: window.innerWidth < 768 ? ['95%', 'auto'] : ['480px', 'auto'],
                content: html,
                shadeClose: true
            });
        }else{
            layer.alert(data.msg, {icon:2});
        }
    }, 'json').fail(function(){
        layer.close(ii);
        layer.alert('请求失败', {icon:2});
    });
}
</script>
</body>
</html>