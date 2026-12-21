<?php

include("../includes/common.php");
$title = '数据迁移';
include './head.php';
if ($islogin == 1) {
} else exit("<script language='javascript'>window.location.href='./login.php';</script>");
?>
<div class="col-sm-12 col-md-10 center-block" style="float: none;">
    <?php
    $my = isset($_GET['my']) ? $_GET['my'] : null;
    if($my=='add'){

    ?>
        <div class="block">
            <div class="block-title">
                <h3 class="panel-title">数据迁移</h3>
            </div>
            <div class="">
                <form action="./datamove.php?my=add_submit" method="post" role="form">
                    <div class="form-group">
                        <label>功能正在开发中</label>
    <?php
    }
    ?>
