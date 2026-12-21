<?php
// 后台RSA密钥管理
include("../includes/common.php");
$title='RSA密钥管理';
include './head.php';
if($islogin==1){}else exit("<script language='javascript'>window.location.href='./login.php';</script>");

$zid = isset($_GET['zid']) ? intval($_GET['zid']) : 0;
$sql = "1=1";
$binds = [];
if($zid > 0){
    $sql .= " AND `zid` = :zid";
    $binds[':zid'] = $zid;
}

$total = $DB->getColumn("SELECT COUNT(*) FROM `shua_api_rsa` WHERE $sql", $binds);
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

$rs = $DB->query("SELECT * FROM `shua_api_rsa` WHERE $sql ORDER BY `created_at` DESC LIMIT $offset, $limit", $binds);
?>
<div class="col-sm-12 col-md-10 center-block" style="float:none;">
    <div class="block">
        <div class="block-title">
            <h2><i class="fa fa-lock"></i> RSA密钥管理</h2>
        </div>

        <form method="get" class="form-inline" style="margin-bottom:15px;">
            <input type="text" name="zid" class="form-control" placeholder="分站ID" value="<?php echo $zid>0?$zid:''; ?>" style="width:100px;">
            <button type="submit" class="btn btn-primary"><i class="fa fa-search"></i> 搜索</button>
            <span class="text-muted" style="margin-left:15px;">共 <?php echo $total; ?> 条记录</span>
        </form>

        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>分站ID</th>
                        <th>商户公钥</th>
                        <th>私钥状态</th>
                        <th>密钥状态</th>
                        <th>创建时间</th>
                        <th>更新时间</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody>
                <?php while($res = $rs->fetch(PDO::FETCH_ASSOC)): ?>
                    <tr>
                        <td><?php echo $res['id']; ?></td>
                        <td><a href="siteinfo.php?zid=<?php echo $res['zid']; ?>" target="_blank"><?php echo $res['zid']; ?></a></td>
                        <td><code style="font-size:10px;max-width:300px;display:inline-block;overflow:hidden;text-overflow:ellipsis;"><?php echo substr($res['merchant_public_key'], 0, 50); ?>...</code></td>
                        <td>
                            <?php if($res['private_key_shown']==1): ?>
                                <span class="label label-warning">已展示</span>
                            <?php else: ?>
                                <span class="label label-success">未展示</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if($res['status']==1): ?>
                                <span class="label label-success" id="rsa_status_<?php echo $res['id']; ?>">启用</span>
                            <?php else: ?>
                                <span class="label label-danger" id="rsa_status_<?php echo $res['id']; ?>">禁用</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo $res['created_at']; ?></td>
                        <td><?php echo $res['updated_at'] ?? '-'; ?></td>
                        <td>
                            <a href="javascript:void(0);" class="btn btn-xs btn-<?php echo $res['status']==1?'warning':'success'; ?>" onclick="toggleRsa(<?php echo $res['id']; ?>)"><?php echo $res['status']==1?'禁用':'启用'; ?></a>
                            <a href="javascript:void(0);" class="btn btn-xs btn-danger" onclick="delRsa(<?php echo $res['id']; ?>)">删除</a>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <?php if($total > $limit): ?>
        <ul class="pagination">
            <?php
            $totalPage = ceil($total / $limit);
            for($i = 1; $i <= $totalPage; $i++){
                $active = $i == $page ? 'class="active"' : '';
                echo '<li '.$active.'><a href="?page='.$i.($zid>0?'&zid='.$zid:'').'">'.$i.'</a></li>';
            }
            ?>
        </ul>
        <?php endif; ?>
    </div>
</div>

<script>
function toggleRsa(id){
    $.ajax({
        url: 'api_rsa_ajax.php?act=toggle&id=' + id,
        type: 'GET',
        dataType: 'json',
        success: function(res){
            if(res.code == 1){
                layer.msg(res.msg, {icon: 1});
                setTimeout(function(){ location.reload(); }, 500);
            }else{
                layer.alert(res.msg, {icon: 2});
            }
        }
    });
}
function delRsa(id){
    layer.confirm('确定要删除该RSA密钥吗？', {
        icon: 3,
        btn: ['确定','取消']
    }, function(index){
        layer.close(index);
        $.ajax({
            url: 'api_rsa_ajax.php?act=del&id=' + id,
            type: 'GET',
            dataType: 'json',
            success: function(res){
                if(res.code == 1){
                    layer.msg(res.msg, {icon: 1});
                    setTimeout(function(){ location.reload(); }, 500);
                }else{
                    layer.alert(res.msg, {icon: 2});
                }
            }
        });
    });
}
</script>
</body>
</html>
