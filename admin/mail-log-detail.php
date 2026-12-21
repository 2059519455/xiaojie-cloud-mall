<?php
include("../includes/common.php");
include_once("../includes/mail_scene_map.php");
if ($islogin == 1) {
} else {
    exit("<script language='javascript'>window.location.href='./login.php';</script>");
}
adminpermission('set', 1);

$id = intval($_GET['id'] ?? 0);
$row = $DB->getRow("SELECT * FROM pre_mail_log WHERE id=:id LIMIT 1", [':id' => $id]);
if (!$row) exit('记录不存在');

$is_html = (stripos($row['content'], '<html') !== false || stripos($row['content'], '<body') !== false || stripos($row['content'], '<div') !== false || stripos($row['content'], '<table') !== false);
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>邮件详情</title>
    <link href="../assets/cdn/twitter-bootstrap/3.4.1/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body{padding:15px;}
        .mail-content{border:1px solid #ddd;padding:15px;background:#f9f9f9;min-height:200px;overflow:auto;max-width:100%;}
        .field-label{font-weight:bold;color:#666;}
        .mail-iframe{width:100%;min-height:400px;border:1px solid #ddd;background:#fff;}
        @media (max-width: 768px) {
            body{padding:10px;}
            .table-bordered td, .table-bordered th {font-size:12px;}
        }
    </style>

</head>
<body>
    <h4>邮件基本信息</h4>
    <table class="table table-bordered">
        <tr>
            <td width="100" class="field-label">ID</td>
            <td><?php echo intval($row['id']);?></td>
            <td width="100" class="field-label">场景</td>
            <td><?php echo htmlspecialchars(mail_scene_name($row['scene']));?></td>
        </tr>
        <tr>
            <td class="field-label">收件邮箱</td>
            <td><?php echo htmlspecialchars($row['to_email']);?></td>
            <td class="field-label">发送状态</td>
            <td><?php echo $row['status']==1?'<span class="label label-success">成功</span>':'<span class="label label-danger">失败</span>';?></td>
        </tr>
        <tr>
            <td class="field-label">主题</td>
            <td colspan="3"><?php echo htmlspecialchars($row['subject']);?></td>
        </tr>
        <tr>
            <td class="field-label">模板ID</td>
            <td><?php echo intval($row['template_id']);?></td>
            <td class="field-label">发送IP</td>
            <td><?php echo htmlspecialchars($row['ip']);?></td>
        </tr>
        <tr>
            <td class="field-label">发送时间</td>
            <td><?php echo htmlspecialchars($row['addtime']);?></td>
            <td class="field-label">结果</td>
            <td><?php echo htmlspecialchars($row['result']);?></td>
        </tr>
    </table>

    <h4>邮件正文</h4>
    <?php if ($is_html) { ?>
    <div class="alert alert-info">
        <i class="fa fa-info-circle"></i> 该邮件包含HTML内容，以下在沙箱iframe中预览：
    </div>
    <iframe class="mail-iframe" sandbox="allow-same-origin"></iframe>
    <script>
    (function(){
        var iframe = document.querySelector('.mail-iframe');
        var doc = iframe.contentDocument || iframe.contentWindow.document;
        doc.open();
        doc.write(<?php echo json_encode($row['content']); ?>);
        doc.close();
    })();
    </script>
    <?php } else { ?>
    <div class="mail-content">
        <pre style="background:none;border:none;margin:0;padding:0;white-space:pre-wrap;word-wrap:break-word;"><?php echo htmlspecialchars($row['content']); ?></pre>
    </div>
    <?php } ?>

    <div style="margin-top:20px;text-align:center;">
        <button type="button" class="btn btn-default" onclick="parent.layer.closeAll()">关闭</button>
    </div>
</body>
</html>