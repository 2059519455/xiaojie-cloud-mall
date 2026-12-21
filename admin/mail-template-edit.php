<?php
include("../includes/common.php");
include_once("../includes/mail_scene_map.php");
if ($islogin != 1) {
    exit("<script language='javascript'>window.location.href='./login.php';</script>");
}
adminpermission('set', 2);

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$row = [];
if ($id > 0) {
    $row = $DB->getRow("SELECT * FROM pre_mail_template WHERE id=:id LIMIT 1", [':id' => $id]);
    if (!$row) exit('<script>parent.layer.alert("模板不存在",{icon:2},function(){parent.layer.closeAll()})</script>');
}
// 新增时按分组过滤场景下拉；编辑时显示全部场景（保持兼容）
$group = isset($_GET['group']) ? $_GET['group'] : '';
$sceneOptions = mail_scene_map();
if($id === 0 && in_array($group, array('admin','user','supplier'), true)){
    require_once ROOT . 'includes/lib/NotifyCenter.php';
    $groupScenes = \lib\NotifyCenter::scenesByGroup($group);
    $sceneOptions = array();
    foreach($groupScenes as $sk=>$sd){
        $sceneOptions[$sk] = isset($sd['name']) ? $sd['name'] : mail_scene_name($sk);
    }
}
$is_preset = ($id > 0 && $id <= 9);
$title = $id > 0 ? '编辑邮件模板' : '新增邮件模板';


$templates = $DB->getAll("SELECT * FROM pre_email_theme WHERE status=1 ORDER BY sort ASC, id ASC");

if(count($templates) == 0){
    $templates = [
        ['dir'=>'default', 'name'=>'默认蓝色'],
        ['dir'=>'dark', 'name'=>'商务深色'],
        ['dir'=>'green', 'name'=>'清新绿色'],
        ['dir'=>'orange', 'name'=>'活力橙色'],
        ['dir'=>'gray', 'name'=>'简约灰色'],
    ];
}


$scene_vars = [
    'register'  => ['code'=>'验证码', 'expire'=>'有效期(分钟)', 'sitename'=>'站点名', 'domain'=>'域名', 'date'=>'时间', 'username'=>'用户名', 'email'=>'邮箱', 'ip'=>'IP地址'],
    'login'     => ['code'=>'验证码', 'expire'=>'有效期(分钟)', 'sitename'=>'站点名', 'domain'=>'域名', 'date'=>'时间', 'username'=>'用户名', 'email'=>'邮箱', 'ip'=>'IP地址'],
    'findpwd'   => ['code'=>'验证码', 'expire'=>'有效期(分钟)', 'sitename'=>'站点名', 'domain'=>'域名', 'date'=>'时间', 'username'=>'用户名', 'email'=>'邮箱', 'ip'=>'IP地址'],
    'bind'      => ['code'=>'验证码', 'expire'=>'有效期(分钟)', 'sitename'=>'站点名', 'domain'=>'域名', 'date'=>'时间', 'username'=>'用户名', 'email'=>'邮箱', 'ip'=>'IP地址'],
    'order'     => ['orderid'=>'订单号', 'goodsname'=>'商品名', 'money'=>'金额', 'sitename'=>'站点名', 'domain'=>'域名', 'date'=>'时间', 'username'=>'用户名', 'email'=>'邮箱', 'ip'=>'IP地址'],
    'workorder' => ['sitename'=>'站点名', 'domain'=>'域名', 'date'=>'时间', 'username'=>'用户名', 'email'=>'邮箱', 'ip'=>'IP地址'],
    'query'     => ['code'=>'验证码', 'expire'=>'有效期(分钟)', 'sitename'=>'站点名', 'domain'=>'域名', 'date'=>'时间', 'username'=>'用户名', 'email'=>'邮箱', 'ip'=>'IP地址'],
    'faka'      => ['orderid'=>'订单号', 'goodsname'=>'商品名', 'kami'=>'卡密内容', 'money'=>'金额', 'sitename'=>'站点名', 'domain'=>'域名', 'date'=>'时间', 'username'=>'用户名', 'email'=>'邮箱', 'ip'=>'IP地址'],
    'system'    => ['sitename'=>'站点名', 'domain'=>'域名', 'date'=>'时间', 'username'=>'用户名', 'email'=>'邮箱', 'ip'=>'IP地址'],
    'login_alert' => ['username'=>'用户名', 'time'=>'登录时间', 'method'=>'登录方式', 'ip'=>'登录IP', 'sitename'=>'站点名', 'domain'=>'域名', 'date'=>'时间'],
];
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $title; ?></title>
    <link href="../assets/cdn/twitter-bootstrap/3.4.1/css/bootstrap.min.css" rel="stylesheet">
    <script src="../assets/cdn/jquery/1.12.4/jquery.min.js"></script>

    <style>
        body{padding:20px;}
        .help-block {color:#666;}
        textarea{resize: vertical;}
        .var-tip{background:#f5f5f5;border:1px dashed #ccc;padding:10px;border-radius:4px;margin-top:5px;font-size:12px;color:#555;}
        .var-tip code{background:#e8e8e8;padding:2px 5px;border-radius:3px;color:#d9534f;cursor:pointer;margin:2px;display:inline-block;}
        .var-tip code:hover{background:#d9534f;color:#fff;}
    </style>
</head>
<body>
<?php if($is_preset){ ?>
<div class="alert alert-info">
    <i class="fa fa-info-circle"></i> 系统预设模板，部分字段可能受保护
</div>
<?php } ?>
<form id="baseForm" class="form-horizontal" method="post">
    <input type="hidden" name="id" id="form_tid" value="<?php echo $id;?>">
    <div class="form-group">
        <label class="col-sm-2 control-label">模板名称</label>
        <div class="col-sm-10">
            <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($row['name'] ?? '');?>" required>
        </div>
    </div>
    <div class="form-group">
        <label class="col-sm-2 control-label">适用场景</label>
        <div class="col-sm-10">
            <select name="scene" id="scene_select" class="form-control">
                <?php foreach ($sceneOptions as $scVal => $scLabel): ?>
                <option value="<?php echo htmlspecialchars($scVal);?>"<?php echo ($row['scene']??'')===$scVal?' selected':'';?>><?php echo htmlspecialchars($scLabel);?></option>
                <?php endforeach; ?>
            </select>

        </div>
    </div>
    <div class="form-group">
        <label class="col-sm-2 control-label">模板类型</label>
        <div class="col-sm-10">
            <select name="type" id="template_type" class="form-control">
                <option value="text"<?php echo ($row['type']??'text')=='text'?' selected':'';?>>纯文本内容</option>
                <option value="html"<?php echo ($row['type']??'')=='html'?' selected':'';?>>HTML文件模板</option>
            </select>
            <span class="help-block">
                <strong>纯文本：</strong>使用下方「邮件内容」作为邮件正文<br>
                <strong>HTML文件模板：</strong>读取 /includes/emailhtml/ 对应目录下的 index.html 作为邮件正文，同时支持变量替换
            </span>
        </div>
    </div>
    <!-- 模板选择（HTML类型时显示） -->
    <div class="form-group" id="template_box" style="<?php echo ($row['type']??'')=='html'?'':'display:none;'?>">
        <label class="col-sm-2 control-label">模板主题</label>
        <div class="col-sm-10">
            <select name="theme" id="template_select" class="form-control">
                <option value="">-- 请选择模板主题 --</option>
                <?php foreach($templates as $tmpl){ 
                    $selected = ($row['theme']??'') == $tmpl['dir'] ? ' selected' : '';
                ?>
                <option value="<?php echo htmlspecialchars($tmpl['dir']);?>"<?php echo $selected;?>><?php echo htmlspecialchars($tmpl['name']);?></option>
                <?php } ?>
            </select>
            <span class="help-block">选择HTML邮件的模板主题风格</span>
        </div>
    </div>
    <div class="form-group" id="html_dir_box" style="<?php echo ($row['type']??'')=='html'?'':'display:none;'?>">
        <label class="col-sm-2 control-label">场景目录</label>
        <div class="col-sm-10">
            <input type="text" class="form-control" id="scene_dir_display" value="<?php echo htmlspecialchars($row['html_dir']??$row['scene']??'请选择场景');?>" disabled>
            <input type="hidden" name="html_dir" id="html_dir_input" value="<?php echo htmlspecialchars($row['html_dir']??$row['scene']??'');?>">
            <span class="help-block">场景目录固定为场景标识</span>
        </div>
    </div>
    </div>


    <div class="form-group">
        <label class="col-sm-2 control-label">邮件主题</label>
        <div class="col-sm-10">
            <input type="text" name="subject" id="subject_input" class="form-control" value="<?php echo htmlspecialchars($row['subject'] ?? '');?>" required>
            <span class="help-block">支持变量，如：{sitename} - 您的验证码</span>
        </div>
    </div>
    <div class="form-group">
        <label class="col-sm-2 control-label">邮件内容</label>
        <div class="col-sm-10">
            <textarea name="content" id="contentBox" class="form-control" rows="12" required><?php echo htmlspecialchars($row['content'] ?? '');?></textarea>
            <div class="var-tip" id="var_tip_box">
                <strong>点击变量可直接插入到内容中：</strong><br>
                <span id="var_tip_text"></span>
                <br><small>在邮件主题和内容中使用 <code>{变量名}</code> 即可自动替换，HTML模板文件中同样支持这些变量</small>
            </div>
            <span class="help-block">
                <strong>纯文本模板：</strong>此处内容即为邮件正文<br>
                <strong>HTML模板：</strong>此处内容为备用纯文本版本（当HTML文件不存在时回退使用），同时可用于预览变量效果
            </span>
        </div>
    </div>
    <div class="form-group">
        <label class="col-sm-2 control-label">状态</label>
        <div class="col-sm-10">
            <select name="status" class="form-control">
                <option value="1"<?php echo ($row['status']??1)==1?' selected':'';?>>启用</option>
                <option value="0"<?php echo ($row['status']??1)==0?' selected':'';?>>禁用</option>
            </select>
        </div>
    </div>
    <div class="form-group">
        <div class="col-sm-offset-2 col-sm-10">
            <button type="button" id="saveAllBtn" class="btn btn-primary">保存全部信息</button>
            <button type="button" class="btn btn-default" onclick="parent.layer.closeAll();">取消</button>
        </div>
    </div>
</form>

<script>
// 场景变量数据
var sceneVars = <?php echo json_encode($scene_vars);?>;

function updateVarTips() {
    var scene = $('#scene_select').val();
    var vars = sceneVars[scene] || sceneVars['system'];
    var html = '';
    for (var key in vars) {
        html += '<code onclick="insertVar(\'{' + key + '}\')">{' + key + '} ' + vars[key] + '</code> ';
    }
    $('#var_tip_text').html(html);
}

function insertVar(varStr) {
    var activeEl = document.activeElement;
    if (activeEl && (activeEl.id == 'subject_input' || activeEl.id == 'contentBox')) {
        var start = activeEl.selectionStart;
        var end = activeEl.selectionEnd;
        var text = activeEl.value;
        activeEl.value = text.substring(0, start) + varStr + text.substring(end);
        activeEl.selectionStart = activeEl.selectionEnd = start + varStr.length;
        activeEl.focus();
    } else {
        // 默认插入到内容框
        var box = document.getElementById('contentBox');
        var start = box.selectionStart;
        var end = box.selectionEnd;
        var text = box.value;
        box.value = text.substring(0, start) + varStr + text.substring(end);
        box.selectionStart = box.selectionEnd = start + varStr.length;
        box.focus();
    }
}

$('#scene_select').change(updateVarTips);

$('#template_type').change(function(){
    if($(this).val() == 'html'){
        $('#template_box').show();
        $('#html_dir_box').show();
    }else{
        $('#template_box').hide();
        $('#html_dir_box').hide();
    }
});
updateVarTips();

$('#template_type').change(function(){
    if($(this).val() == 'html'){
        $('#template_box').show();
        $('#html_dir_box').show();
    }else{
        $('#template_box').hide();
        $('#html_dir_box').hide();
    }
});

// 场景改变时自动更新场景目录
$('#scene_select').change(function(){
    var scene = $(this).val();
    $('#html_dir_input').val(scene);
    $('#scene_dir_display').val(scene);
});

// 页面加载时，如果场景目录为空，自动填充当前场景
$(function(){
    var scene = $('#scene_select').val();
    if(scene && $('#html_dir_input').val() === ''){
        $('#html_dir_input').val(scene);
        $('#scene_dir_display').val(scene);
    }
});

$('#saveAllBtn').click(function(){
    var btn = $(this);
    btn.prop('disabled',true).text('保存中...');

    // 使用 serialize 替代 FormData，确保所有字段正确传递
    // HTML类型必须选择主题
    if($('#template_type').val() == 'html' && $('#template_select').val() === ''){
        btn.prop('disabled',false).text('保存全部信息');
        parent.layer.alert('请选择HTML模板主题',{icon:2, area: 'auto'});
        return;
    }

    var formData = $('#baseForm').serialize();

    // 调试输出
    console.log('=== 保存模板调试信息 ===');
    console.log('模板类型:', $('#template_type').val());
    console.log('主题:', $('#template_select').val());
    console.log('场景:', $('#scene_select').val());
    console.log('场景目录(html_dir):', $('#html_dir_input').val());
    console.log('表单数据:', formData);
    console.log('========================');

    $.ajax({
        url:'ajax.php?act=mailTemplateSaveAll',
        type:'POST',
        data: formData,
        dataType:'json',
        success:function(res){
            btn.prop('disabled',false).text('保存全部信息');
            if(res.code==0){
                parent.layer.alert('保存成功',{icon:1, area: 'auto'},function(){
                    parent.location.reload();
                    parent.layer.closeAll();
                });
            }else{
                parent.layer.alert(res.msg ? String(res.msg).replace(/<[^>]+>/g, '') : '保存失败',{icon:2, area: 'auto'});
            }
        },
        error:function(xhr, status, error){
            btn.prop('disabled',false).text('保存全部信息');
            var msg = '提交失败';
            if(xhr.responseText){
                // 尝试从HTML错误页面中提取纯文本
                var tmp = document.createElement('div');
                tmp.innerHTML = xhr.responseText;
                var text = tmp.textContent || tmp.innerText || '';
                // 去掉多余空白，只保留关键信息
                text = text.replace(/\s+/g, ' ').trim();
                if(text.length > 10){
                    // 提取"输入内容存在危险字符"这类关键提示
                    var match = text.match(/输入内容存在危险字符[^。]*/);
                    if(match) msg = match[0];
                    else msg = text.substring(0, 100);
                }
            }
            parent.layer.alert(msg,{icon:2, area: 'auto'});
        }
    });
});
</script>


</body>
</html>