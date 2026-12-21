<?php
$is_defend=true;
include(__DIR__. '/includes/common.php');
switch($conf['cdnpublic']){
    case '1':
        $cdnpublic = '//lib.baomitu.com/';
        break;
    case '2':
        $cdnpublic = 'https://cdn.bootcdn.net/ajax/libs/';
        break;
    case '4':
        $cdnpublic = '//lf26-cdn-tos.bytecdntp.com/cdn/expire-1-M/';
        break;
    default:
        $cdnpublic = '//cdn.staticfile.org/';
        break;
}
if($conf['staticsite']==2){
    $cdnserver = '//'.$conf['staticurl'].'/';
}else{
    $cdnserver = null;
}
?>
<!DOCTYPE html>
<html lang="zh-cn">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no"/>
    <title><?php echo $conf['sitename'] ?> - 查询订单</title>
    <link href="<?php echo $cdnpublic ?>twitter-bootstrap/3.3.7/css/bootstrap.min.css" rel="stylesheet"/>
<style>
/* 全局优化：字体、行距、背景 */
body {
    background: #ecedf0 url('<?php echo $cdnserver ?>assets/img/bg_login.svg') fixed;
    background-size: cover;
    font-family: "Inter", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
    color: #1f2937;
    line-height: 1.6;
}

/* 容器居中 */
.col-xs-12.col-sm-10.col-md-10.col-lg-6 {
    float: none !important;
    margin: 2rem auto;
    padding: 0 1rem;
}

/* 面板样式 */
.panel {
    border: none;
    border-radius: 18px/14px;
    box-shadow: 0 8px 30px rgba(0,0,0,0.06), 0 2px 8px rgba(0,0,0,0.04);
    overflow: hidden;
    background: #ffffff;
}

.panel-heading {
    background: #3b82f6;
    color: #fff;
    border-bottom: none;
    font-size: 1.125rem;
    font-weight: 600;
    padding: 1.25rem 1.75rem;
    letter-spacing: -0.01em;
}

.panel-body {
    padding: 1.75rem;
}

/* 按钮组 */
.btn-group {
    margin-bottom: 1.5rem;
    display: flex;
    gap: 0.75rem;
}

.change_type {
    border-radius: 10px !important;
    padding: 0.625rem 1.25rem;
    font-size: 0.875rem;
    font-weight: 500;
    transition: all 0.22s cubic-bezier(0.4,0,0.2,1);
    border: 1px solid #d1d5db;
    background: #f9fafb;
    color: #374151;
}

.change_type.active {
    background: #3b82f6;
    color: #fff;
    border-color: #3b82f6;
}

.change_type:hover {
    transform: translateY(-1px);
    box-shadow: 0 2px 6px rgba(0,0,0,0.05);
    background: #f3f4f6;
}

/* 提示框 */
.well {
    background: #f9fafb;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    padding: 1.25rem;
    margin-bottom: 1.5rem;
}
.table-container {
    display: block;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
    padding-bottom: 8px;
}
.table {
    background: #fff;
    border-radius: 12px;
    overflow: hidden;
    border: 1px solid #e5e7eb;
    min-width: 520px !important;     /* 强制宽度，触发滑动 */
    width: 100%;
}

.table > thead > tr > th {
    background: #f9fafb;
    border-bottom: 2px solid #e5e7eb;
    font-weight: 600;
    padding: 0.875rem 1rem;
    color: #374151;
    white-space: nowrap;
}

.table > tbody > tr > td {
    padding: 1rem;
    border-color: #e5e7eb;
    white-space: nowrap;
}

.table > tbody > tr:hover {
    background: #f9fafb;
}
</style>

    <!--[if lt IE 9]>
    <script src="<?php echo $cdnpublic ?>html5shiv/3.7.3/html5shiv.min.js"></script>
    <script src="<?php echo $cdnpublic ?>respond.js/1.4.2/respond.min.js"></script>
    <![endif]-->

    <!-- 引入Inter字体，提升整体质感 -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap">
</head>
<body style="background:#ecedf0 url('<?php echo $cdnserver ?>assets/img/bg_login.svg') fixed;">
<br/>
<div class="col-xs-12 col-sm-10 col-md-10 col-lg-6 center-block" style="float: none;">
    <?php if (!empty($conf['new_order_search'])) { ?>
        <div class="widget">
            <div class="well">
                <?php echo $conf['new_order_search'] ?>
            </div>
        </div>
    <?php } ?>
    <div class="panel panel-default">
        <div class="panel-heading">
            订单查询
        </div>
        <div class="panel-body">
            <div class="btn-group">
                <button type="button" class="btn btn-default btn-sm change_type" data-type="cookie">COOKIE查询 ( 默认 )</button>
                <?php if($conf['query_email_switch']==1){?>
                <button type="button" class="btn btn-default btn-sm change_type" data-type="email">邮箱查询</button>
                <?php }?>
                <?php if($conf['query_input_switch']==1){?>
                <button type="button" class="btn btn-default btn-sm change_type" data-type="fakaPwd">信息输入查询</button>
                <?php }?>
            </div>
            <div class="table-container">
    <table class="table"><caption></caption></table>
</div>
        </div>
        <script src="<?php echo $cdnpublic ?>jquery/1.12.4/jquery.min.js"></script>
        <script src="<?php echo $cdnpublic ?>layer/2.3/layer.js"></script>
        <script src="assets/js/query.js?ver=<?php echo asset_ver() ?>"></script>
    </div>
</div>
</body>
</html>
