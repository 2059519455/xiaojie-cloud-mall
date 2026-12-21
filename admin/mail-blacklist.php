<?php
include("../includes/common.php");
$title = "邮箱黑名单";
include "./head.php";
if ($islogin == 1) {
} else {
    exit("<script language='javascript'>window.location.href='./login.php';</script>");
}
adminpermission('set', 1);
?>
<div class="col-xs-12 col-sm-10 col-lg-8 center-block" style="float: none;">
    <div class="block">
        <div class="block-title clearfix">
            <h2 class="pull-left">邮箱黑名单</h2>
            <a href="javascript:importBlacklist()" class="btn btn-success btn-sm pull-right" style="margin-left:8px;"><i class="fa fa-upload"></i> 批量导入</a>
            <a href="javascript:addBlacklist()" class="btn btn-primary btn-sm pull-right"><i class="fa fa-plus"></i> 添加黑名单</a>
        </div>
        <div class="table-responsive">
            <table class="table table-striped">
                <thead><tr>
                    <th>ID</th>
                    <th>邮箱/域名</th>
                    <th>类型</th>
                    <th>封禁原因</th>
                    <th>状态</th>
                    <th>添加时间</th>
                    <th>操作</th>
                </tr></thead>
                <tbody>
                <?php
                $rs = $DB->query("SELECT * FROM pre_email_blacklist ORDER BY id DESC");
                while($row = $rs->fetch()){
                ?>
                <tr>
                    <td><?php echo $row['id'];?></td>
                    <td><?php echo htmlspecialchars($row['email']);?></td>
                    <td><?php echo $row['type']==0?'<span class="label label-warning">精确匹配</span>':'<span class="label label-danger">域名后缀</span>';?></td>
                    <td><?php echo htmlspecialchars($row['reason'] ?? '');?></td>
                    <td><?php echo $row['is_enabled']==1?'<span class="label label-success">启用</span>':'<span class="label label-default">禁用</span>';?></td>
                    <td><?php echo $row['addtime'];?></td>
                    <td>
                        <a href="javascript:toggleBlacklist(<?php echo $row['id'];?>)" class="btn btn-xs btn-warning"><?php echo $row['is_enabled']==1?'禁用':'启用';?></a>
                        <a href="javascript:delBlacklist(<?php echo $row['id'];?>)" class="btn btn-xs btn-danger">删除</a>
                    </td>
                </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function addBlacklist(){
    layer.open({
        type: 2,
        title: '添加邮箱黑名单',
        shadeClose: true,
        maxmin: true,
        area: ['90%', '90%'],
        content: './mail-blacklist-edit.php'
    });
}
function importBlacklist(){
    layer.prompt({
        formType: 2,
        title: '批量导入黑名单（每行一个邮箱或 @域名，自动去重）',
        area: ['500px', '260px'],
        value: '',
        btn: ['导入', '取消']
    }, function(text, idx){
        if(!text.trim()){ layer.msg('内容不能为空',{icon:5}); return; }
        layer.close(idx);
        var load = layer.load(2);
        $.ajax({
            type:'POST', url:'ajax.php?act=mailBlacklistImport', dataType:'json',
            data:{list:text},
            success:function(res){ layer.close(load); layer.msg(res.msg||'导入完成',{icon:res.code===0?1:5,time:2500}); if(res.code===0)setTimeout(function(){location.reload();},1500); },
            error:function(){ layer.close(load); layer.msg('请求失败',{icon:5}); }
        });
    });
}
function toggleBlacklist(id){
    $.ajax({
        type: 'POST',
        url: 'ajax.php?act=mailBlacklistToggle',
        data: {id: id},
        dataType: 'json',
        success: function(data){
            layer.alert(data.msg, function(){location.reload();});
        }
    });
}
function delBlacklist(id){
    layer.confirm('确定删除吗？', function(){
        $.ajax({
            type: 'POST',
            url: 'ajax.php?act=mailBlacklistDel',
            data: {id: id},
            dataType: 'json',
            success: function(data){
                layer.alert(data.msg, function(){location.reload();});
            }
        });
    });
}
</script>
