<?php
// API请求日志
include("../includes/common.php");
$title='API请求日志';
include './head.php';
if($islogin==1){}else exit("<script language='javascript'>window.location.href='./login.php';</script>");

$zid = isset($_GET['zid']) ? intval($_GET['zid']) : 0;
$act_filter = isset($_GET['act_filter']) ? trim(daddslashes($_GET['act_filter'])) : '';
$ip = isset($_GET['ip']) ? trim(daddslashes($_GET['ip'])) : '';
$status = isset($_GET['status']) ? $_GET['status'] : '';
$direction = isset($_GET['direction']) ? trim(daddslashes($_GET['direction'])) : '';
$shequ_type = isset($_GET['shequ_type']) ? trim(daddslashes($_GET['shequ_type'])) : '';
$error_only = isset($_GET['error_only']) ? intval($_GET['error_only']) : 0;

$sql = "1=1";
$binds = [];
if($zid > 0){
    $sql .= " AND `zid` = :zid";
    $binds[':zid'] = $zid;
}
if(!empty($act_filter)){
    $sql .= " AND `act` = :act";
    $binds[':act'] = $act_filter;
}
if(!empty($ip)){
    $sql .= " AND `ip` = :ip";
    $binds[':ip'] = $ip;
}
if($status !== ''){
    $sql .= " AND `status` = :status";
    $binds[':status'] = intval($status);
}
if(!empty($direction)){
    $sql .= " AND `direction` = :dir";
    $binds[':dir'] = $direction;
}
if(!empty($shequ_type)){
    $sql .= " AND `shequ_type` = :stype";
    $binds[':stype'] = $shequ_type;
}
if($error_only == 1){
    $sql .= " AND (`error_msg` IS NOT NULL AND `error_msg` != '')";
}

$total = $DB->getColumn("SELECT COUNT(*) FROM `shua_api_logs` WHERE $sql", $binds);
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 30;
$offset = ($page - 1) * $limit;

$rs = $DB->query("SELECT * FROM `shua_api_logs` WHERE $sql ORDER BY `id` DESC LIMIT $offset, $limit", $binds);

// 获取所有对接站点类型（用于筛选）
$typeList = $DB->query("SELECT DISTINCT `shequ_type` FROM `shua_api_logs` WHERE `shequ_type` != '' ORDER BY `shequ_type`")->fetchAll(PDO::FETCH_COLUMN);
?>
<div class="col-sm-12 col-md-10 center-block" style="float:none;">
    <div class="block">
        <div class="block-title">
            <h2><i class="fa fa-list-alt"></i> API请求日志 <small class="text-muted">V4.0</small></h2>
        </div>

        <div class="alert alert-info" style="font-size:12px;">
            <strong>📌 日志说明：</strong>
            <span class="label label-primary">INBOUND</span> = 外部系统请求<strong>本系统</strong>的API &nbsp;|&nbsp;
            <span class="label label-warning">OUTBOUND</span> = <strong>本系统</strong>请求外部对接站点 &nbsp;|&nbsp;
            共 <strong><?php echo $total; ?></strong> 条记录
        </div>

        <form method="get" class="form-inline" style="margin-bottom:15px;">
            <input type="text" name="zid" class="form-control input-sm" placeholder="分站ID" value="<?php echo $zid>0?$zid:''; ?>" style="width:70px;">
            <input type="text" name="act_filter" class="form-control input-sm" placeholder="接口动作" value="<?php echo htmlspecialchars($act_filter); ?>" style="width:100px;">
            <input type="text" name="ip" class="form-control input-sm" placeholder="IP地址" value="<?php echo htmlspecialchars($ip); ?>" style="width:120px;">
            <select name="direction" class="form-control input-sm" style="width:110px;">
                <option value="">全部方向</option>
                <option value="inbound" <?php echo $direction=='inbound'?'selected':''; ?>>⬇ INBOUND</option>
                <option value="outbound" <?php echo $direction=='outbound'?'selected':''; ?>>⬆ OUTBOUND</option>
            </select>
            <select name="status" class="form-control input-sm" style="width:90px;">
                <option value="">全部状态</option>
                <option value="1" <?php echo $status==='1'?'selected':''; ?>>✅ 成功</option>
                <option value="0" <?php echo $status==='0'?'selected':''; ?>>❌ 失败</option>
            </select>
            <?php if(!empty($typeList)): ?>
            <select name="shequ_type" class="form-control input-sm" style="width:110px;">
                <option value="">全部类型</option>
                <?php foreach($typeList as $t): ?>
                <option value="<?php echo htmlspecialchars($t); ?>" <?php echo $shequ_type==$t?'selected':''; ?>><?php echo htmlspecialchars($t); ?></option>
                <?php endforeach; ?>
            </select>
            <?php endif; ?>
            <label class="checkbox-inline" style="font-size:12px;">
                <input type="checkbox" name="error_only" value="1" <?php echo $error_only==1?'checked':''; ?>> 仅显示有错误
            </label>
            <button type="submit" class="btn btn-primary btn-sm"><i class="fa fa-search"></i> 筛选</button>
            <a href="api_logs.php" class="btn btn-default btn-sm">重置</a>
        </form>

        <div class="table-responsive">
            <table class="table table-striped table-hover" style="font-size:12px;">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>方向</th>
                        <th>分站ID</th>
                        <th>认证</th>
                        <th>动作</th>
                        <th>请求URL</th>
                        <th>响应码</th>
                        <th>IP</th>
                        <th>耗时</th>
                        <th>状态</th>
                        <th>错误信息</th>
                        <th>时间</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody>
                <?php while($res = $rs->fetch(PDO::FETCH_ASSOC)): ?>
                    <tr>
                        <td><?php echo $res['id']; ?></td>
                        <td>
                            <?php if($res['direction'] == 'outbound'): ?>
                                <span class="label label-warning" title="本系统请求外部对接站点">⬆ OUT</span>
                            <?php else: ?>
                                <span class="label label-primary" title="外部请求本系统API">⬇ IN</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo $res['zid'] > 0 ? $res['zid'] : '-'; ?></td>
                        <td>
                            <?php 
                            $authLabel = strtoupper($res['auth_type'] ?? 'N/A');
                            $labelClass = 'default';
                            if($authLabel == 'RSA') $labelClass = 'danger';
                            elseif($authLabel == 'MD5') $labelClass = 'info';
                            elseif($authLabel == 'USERPASS') $labelClass = 'warning';
                            ?>
                            <span class="label label-<?php echo $labelClass; ?>"><?php echo $authLabel; ?></span>
                        </td>
                        <td><code><?php echo $res['act'] ?: '-'; ?></code></td>
                        <td style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="<?php echo htmlspecialchars($res['request_url'] ?? ''); ?>">
                            <?php echo htmlspecialchars(substr($res['request_url'] ?? '', 0, 60)); ?>
                        </td>
                        <td>
                            <?php 
                            $rc = intval($res['response_code'] ?? -1);
                            if($rc === 1) echo '<span class="label label-success">1</span>';
                            elseif($rc === 0) echo '<span class="label label-info">0</span>';
                            elseif($rc === -1) echo '<span class="label label-default">-1</span>';
                            else echo '<span class="label label-warning">'.$rc.'</span>';
                            ?>
                        </td>
                        <td><?php echo $res['ip'] ?: '-'; ?></td>
                        <td><?php echo $res['cost_time']; ?>ms</td>
                        <td>
                            <?php if($res['status']==1): ?>
                                <span class="label label-success">成功</span>
                            <?php else: ?>
                                <span class="label label-danger">失败</span>
                            <?php endif; ?>
                        </td>
                        <td style="max-width:150px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="<?php echo htmlspecialchars($res['error_msg'] ?? ''); ?>">
                            <?php if(!empty($res['error_msg'])): ?>
                                <span class="text-danger"><i class="fa fa-exclamation-circle"></i> <?php echo htmlspecialchars(substr($res['error_msg'], 0, 30)); ?></span>
                            <?php else: ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo $res['created_at']; ?></td>
                        <td>
                            <a href="javascript:;" class="btn btn-xs btn-info" onclick="showDetail(<?php echo $res['id']; ?>)"><i class="fa fa-eye"></i> 详情</a>
                        </td>
                    </tr>
                    <tr id="detail_<?php echo $res['id']; ?>" style="display:none;background:#f9f9f9;">
                        <td colspan="13">
                            <div class="row">
                                <div class="col-md-4">
                                    <h5><i class="fa fa-globe"></i> 请求信息</h5>
                                    <table class="table table-condensed" style="font-size:11px;">
                                        <tr><td width="80"><b>请求URL</b></td><td style="word-break:break-all;"><?php echo htmlspecialchars($res['request_url'] ?? '-'); ?></td></tr>
                                        <tr><td><b>请求方法</b></td><td><?php echo $res['request_method'] ?? '-'; ?></td></tr>
                                        <tr><td><b>User-Agent</b></td><td style="word-break:break-all;"><?php echo htmlspecialchars($res['user_agent'] ?? '-'); ?></td></tr>
                                        <tr><td><b>Referer</b></td><td style="word-break:break-all;"><?php echo htmlspecialchars($res['referer'] ?? '-'); ?></td></tr>
                                        <tr><td><b>对接站点</b></td><td><?php echo $res['shequ_id'] > 0 ? 'ID:'.$res['shequ_id'].' / '.$res['shequ_type'] : '-'; ?></td></tr>
                                    </table>
                                </div>
                                <div class="col-md-4">
                                    <h5><i class="fa fa-arrow-right"></i> 请求参数</h5>
                                    <pre style="max-height:250px;overflow:auto;font-size:11px;"><?php echo htmlspecialchars($res['request_data'] ?? '无'); ?></pre>
                                </div>
                                <div class="col-md-4">
                                    <h5><i class="fa fa-arrow-left"></i> 响应数据</h5>
                                    <pre style="max-height:250px;overflow:auto;font-size:11px;"><?php echo htmlspecialchars($res['response_data'] ?? '无'); ?></pre>
                                    <?php if(!empty($res['error_msg'])): ?>
                                    <div class="alert alert-danger" style="margin-top:8px;font-size:11px;padding:8px;">
                                        <strong><i class="fa fa-exclamation-triangle"></i> 错误详情：</strong><br>
                                        <?php echo nl2br(htmlspecialchars($res['error_msg'])); ?>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>
                    </tr>
                <?php endwhile; ?>
                <?php if($total == 0): ?>
                    <tr><td colspan="13" class="text-center text-muted">暂无日志记录</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if($total > $limit): ?>
        <div class="text-center">
            <ul class="pagination pagination-sm">
                <?php 
                $totalPage = ceil($total / $limit);
                $baseUrl = 'api_logs.php?zid='.$zid.'&act_filter='.urlencode($act_filter).'&ip='.urlencode($ip).'&status='.$status.'&direction='.urlencode($direction).'&shequ_type='.urlencode($shequ_type).'&error_only='.$error_only;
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
function showDetail(id){
    var row = document.getElementById('detail_'+id);
    if(row.style.display == 'none'){
        row.style.display = 'table-row';
    }else{
        row.style.display = 'none';
    }
}
</script>
</body>
</html>
