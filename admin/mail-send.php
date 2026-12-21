<?php
include("../includes/common.php");
$title = "手动发送邮件";
include "./head.php";
if ($islogin == 1) {
} else {
    exit("<script language='javascript'>window.location.href='./login.php';</script>");
}
adminpermission('set', 2);
?>
<div class="col-xs-12 col-sm-10 col-lg-8 center-block" style="float: none;">
    <div class="block">
        <div class="block-title"><h2>手动发送邮件</h2></div>
        <form id="sendForm" class="form-horizontal form-bordered">
            <div class="form-group">
                <label class="col-sm-3 control-label">收件邮箱</label>
                <div class="col-sm-9">
                    <input type="email" name="to_email" class="form-control" placeholder="请输入收件邮箱" required>
                </div>
            </div>
            <div class="form-group">
                <label class="col-sm-3 control-label">发送方式</label>
                <div class="col-sm-9">
                    <label class="radio-inline"><input type="radio" name="send_type" value="template" checked> 使用模板</label>
                    <label class="radio-inline"><input type="radio" name="send_type" value="custom"> 自定义内容</label>
                </div>
            </div>
            <div class="form-group" id="template_select">
                <label class="col-sm-3 control-label">选择模板</label>
                <div class="col-sm-9">
                    <select name="template_id" class="form-control">
                        <option value="">请选择模板</option>
                        <?php
                        $rs = $DB->query("SELECT id,name,scene FROM pre_mail_template WHERE status=1 ORDER BY id DESC");
                        while($row = $rs->fetch()){
                            echo '<option value="'.$row['id'].'">'.htmlspecialchars($row['name']).' ('.$row['scene'].')</option>';
                        }
                        ?>
                    </select>
                </div>
            </div>
            <div class="form-group hidden" id="custom_content">
                <label class="col-sm-3 control-label">邮件主题</label>
                <div class="col-sm-9">
                    <input type="text" name="subject" class="form-control" placeholder="邮件主题">
                </div>
            </div>
            <div class="form-group hidden" id="custom_html">
                <label class="col-sm-3 control-label">邮件内容</label>
                <div class="col-sm-9">
                    <textarea name="content" class="form-control" rows="8" placeholder="支持HTML代码"></textarea>
                </div>
            </div>
            <div class="form-group">
                <div class="col-sm-offset-3 col-sm-9">
                    <button type="button" id="sendBtn" class="btn btn-primary"><i class="fa fa-paper-plane"></i> 发送邮件</button>
                    <button type="button" id="testBtn" class="btn btn-success"><i class="fa fa-flask"></i> 测试发送（到管理员邮箱）</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
$('input[name="send_type"]').change(function(){
    if($(this).val()=='template'){
        $('#template_select').removeClass('hidden');
        $('#custom_content,#custom_html').addClass('hidden');
    }else{
        $('#template_select').addClass('hidden');
        $('#custom_content,#custom_html').removeClass('hidden');
    }
});
$('#sendBtn').click(function(){
    var btn = $(this);
    btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> 发送中...');
    $.ajax({
        type: 'POST',
        url: 'ajax.php?act=mailSendManual',
        data: $('#sendForm').serialize(),
        dataType: 'json',
        success: function(data){
            btn.prop('disabled', false).html('<i class="fa fa-paper-plane"></i> 发送邮件');
            layer.alert(data.msg);
        },
        error: function(){
            btn.prop('disabled', false).html('<i class="fa fa-paper-plane"></i> 发送邮件');
            layer.msg('请求失败');
        }
    });
});
$('#testBtn').click(function(){
    var btn = $(this);
    btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> 测试中...');
    $.ajax({
        type: 'POST',
        url: 'ajax.php?act=mailTestSend',
        data: $('#sendForm').serialize(),
        dataType: 'json',
        success: function(data){
            btn.prop('disabled', false).html('<i class="fa fa-flask"></i> 测试发送（到管理员邮箱）');
            layer.alert(data.msg);
        },
        error: function(){
            btn.prop('disabled', false).html('<i class="fa fa-flask"></i> 测试发送（到管理员邮箱）');
            layer.msg('请求失败');
        }
    });
});
</script>
