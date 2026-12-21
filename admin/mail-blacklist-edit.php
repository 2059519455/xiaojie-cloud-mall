<?php
include("../includes/common.php");
if ($islogin == 1) {
} else {
    exit("<script language='javascript'>window.location.href='./login.php';</script>");
}
adminpermission('set', 2);
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>添加邮箱黑名单</title>
    <link href="../assets/cdn/twitter-bootstrap/3.4.1/css/bootstrap.min.css" rel="stylesheet">
    <script src="../assets/cdn/jquery/1.12.4/jquery.min.js"></script>
    <script src="../assets/Agod/layer.js"></script>
    <link href="../assets/Agod/theme/default/layer.css" rel="stylesheet">

    <style>body{padding:20px;}</style>
</head>
<body>
<form id="editForm" class="form-horizontal">
    <div class="form-group">
        <label class="col-sm-3 control-label">邮箱/域名</label>
        <div class="col-sm-9">
            <input type="text" name="email" class="form-control" placeholder="如：test@qq.com 或 @qq.com" required>
        </div>
    </div>
    <div class="form-group">
        <label class="col-sm-3 control-label">类型</label>
        <div class="col-sm-9">
            <select name="type" class="form-control">
                <option value="0">精确匹配</option>
                <option value="1">域名后缀</option>
            </select>
        </div>
    </div>
    <div class="form-group">
        <label class="col-sm-3 control-label">封禁原因</label>
        <div class="col-sm-9">
            <input type="text" name="reason" class="form-control" placeholder="可选">
        </div>
    </div>
    <div class="form-group">
        <div class="col-sm-offset-3 col-sm-9">
            <button type="button" id="saveBtn" class="btn btn-primary">添加</button>
            <button type="button" class="btn btn-default" onclick="parent.layer.closeAll();">取消</button>
        </div>
    </div>
</form>
<script>
$('#saveBtn').click(function(){
    var btn = $(this);
    btn.prop('disabled', true).text('保存中...');
    $.ajax({
        type: 'POST',
        url: 'ajax.php?act=mailBlacklistAdd',
        data: $('#editForm').serialize(),
        dataType: 'json',
        success: function(data){
            btn.prop('disabled', false).text('添加');
            layer.alert(data.msg, function(){
                parent.location.reload();
            });
        },
        error: function(){
            btn.prop('disabled', false).text('添加');
            layer.msg('请求失败');
        }
    });
});
</script>
</body>
</html>
