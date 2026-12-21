<?php
// 后台API密钥管理
include("../includes/common.php");
$title='API密钥管理';
include './head.php';
if($islogin==1){}else exit("<script language='javascript'>window.location.href='./login.php';</script>");

$zid = isset($_GET['zid']) ? intval($_GET['zid']) : 0;
$kw = isset($_GET['kw']) ? trim(daddslashes($_GET['kw'])) : '';

$sql = "1=1";
$binds = [];
if($zid > 0){
    $sql .= " AND `zid` = :zid";
    $binds[':zid'] = $zid;
}
if(!empty($kw)){
    $sql .= " AND (`name` LIKE :kw OR `apikey` LIKE :kw)";
    $binds[':kw'] = '%'.$kw.'%';
}

$total = $DB->getColumn("SELECT COUNT(*) FROM `shua_api_keys` WHERE $sql", $binds);
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

$rs = $DB->query("SELECT * FROM `shua_api_keys` WHERE $sql ORDER BY `created_at` DESC LIMIT $offset, $limit", $binds);
?>
<div class="col-sm-12 col-md-10 center-block" style="float:none;">
    <div class="block">
        <div class="block-title">
            <h2><i class="fa fa-key"></i> API密钥管理</h2>
        </div>

        <form method="get" class="form-inline" style="margin-bottom:15px;">
            <input type="text" name="zid" class="form-control" placeholder="分站ID" value="<?php echo $zid>0?$zid:''; ?>" style="width:100px;">
            <input type="text" name="kw" class="form-control" placeholder="名称/APIKEY" value="<?php echo htmlspecialchars($kw); ?>">
            <button type="submit" class="btn btn-primary"><i class="fa fa-search"></i> 搜索</button>
            <span class="text-muted" style="margin-left:15px;">共 <?php echo $total; ?> 条记录</span>
        </form>

        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>分站ID</th>
                        <th>名称</th>
                        <th>API KEY</th>
                        <th>状态</th>
                        <th>IP白名单</th>
                        <th>使用次数</th>
                        <th>创建时间</th>
                        <th>最后使用</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody>
                <?php while($res = $rs->fetch(PDO::FETCH_ASSOC)): ?>
                    <tr>
                        <td><?php echo $res['id']; ?></td>
                        <td><a href="siteinfo.php?zid=<?php echo $res['zid']; ?>" target="_blank"><?php echo $res['zid']; ?></a></td>
                        <td><?php echo htmlspecialchars($res['name']); ?></td>
                        <td><code style="font-size:11px;"><?php echo $res['apikey']; ?></code></td>
                        <td>
                            <?php if($res['status']==1): ?>
                                <span class="label label-success" id="status_<?php echo $res['id']; ?>">启用</span>
                            <?php else: ?>
                                <span class="label label-danger" id="status_<?php echo $res['id']; ?>">禁用</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo $res['ip_whitelist'] ? '<span class="text-muted">'.htmlspecialchars($res['ip_whitelist']).'</span>' : '<span class="text-muted">不限制</span>'; ?></td>
                        <td><?php echo $res['use_count']; ?></td>
                        <td><?php echo $res['created_at']; ?></td>
                        <td><?php echo $res['last_used_at'] ?? '-'; ?></td>
                        <td>
                            <a href="javascript:;" class="btn btn-xs btn-<?php echo $res['status']==1?'warning':'success'; ?>" onclick="toggleKey(<?php echo $res['id']; ?>, <?php echo $res['status']; ?>)"><?php echo $res['status']==1?'禁用':'启用'; ?></a>
                            <a href="javascript:;" class="btn btn-xs btn-danger" onclick="delKey(<?php echo $res['id']; ?>)"><i class="fa fa-trash"></i></a>
                        </td>
                    </tr>
                <?php endwhile; ?>
                <?php if($total == 0): ?>
                    <tr><td colspan="10" class="text-center text-muted">暂无API KEY记录</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if($total > $limit): ?>
        <div class="text-center">
            <ul class="pagination">
                <?php 
                $totalPage = ceil($total / $limit);
                for($i = 1; $i <= $totalPage; $i++){
                    $active = $i == $page ? 'class="active"' : '';
                    echo '<li '.$active.'><a href="api_keys.php?page='.$i.'&zid='.$zid.'&kw='.urlencode($kw).'">'.$i.'</a></li>';
                }
                ?>
            </ul>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
function toggleKey(id, currentStatus){
    var action = currentStatus == 1 ? '禁用' : '启用';
    layer.confirm('确定要'+action+'该API KEY吗？', {icon: 3, title:'提示'}, function(index){
        $.get('api_keys_ajax.php?act=toggle_key&id='+id, function(res){
            if(res.code == 1){
                layer.msg(action+'成功', {icon: 1, time: 1000}, function(){
                    location.reload();
                });
            }else{
                layer.msg(res.msg || '操作失败', {icon: 2});
            }
        }, 'json');
        layer.close(index);
    });
}

function delKey(id){
    layer.confirm('确定删除此API KEY？删除后使用此KEY的对接将立即失效。', {icon: 3, title:'删除确认'}, function(index){
        $.get('api_keys_ajax.php?act=del_key&id='+id, function(res){
            if(res.code == 1){
                layer.msg('删除成功', {icon: 1, time: 1000}, function(){
                    location.reload();
                });
            }else{
                layer.msg(res.msg || '删除失败', {icon: 2});
            }
        }, 'json');
        layer.close(index);
    });
}
</script>
</body>
</html>
