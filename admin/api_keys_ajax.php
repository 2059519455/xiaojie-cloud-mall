<?php
// API密钥管理AJAX接口
include("../includes/common.php");
if($islogin!=1) exit(json_encode(['code'=>-1,'msg'=>'未登录']));

$act = $_GET['act'] ?? '';

if($act == 'toggle_key'){
    $id = intval($_GET['id'] ?? 0);
    $row = $DB->getRow("SELECT `status` FROM `shua_api_keys` WHERE `id` = :id LIMIT 1", [':id'=>$id]);
    if(!$row) exit(json_encode(['code'=>-1,'msg'=>'KEY不存在']));
    $newStatus = $row['status'] == 1 ? 0 : 1;
    $DB->exec("UPDATE `shua_api_keys` SET `status` = :status WHERE `id` = :id", [':status'=>$newStatus, ':id'=>$id]);
    exit(json_encode(['code'=>1,'msg'=>'操作成功']));
}

if($act == 'del_key'){
    $id = intval($_GET['id'] ?? 0);
    $DB->exec("DELETE FROM `shua_api_keys` WHERE `id` = :id", [':id'=>$id]);
    exit(json_encode(['code'=>1,'msg'=>'删除成功']));
}

exit(json_encode(['code'=>-1,'msg'=>'未知操作']));
