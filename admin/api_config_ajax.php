<?php
include("../includes/common.php");
header('Content-Type: application/json; charset=utf-8');
if($islogin != 1) exit(json_encode(['code'=>-1,'msg'=>'未登录']));
$api_md5_enabled = isset($_POST['api_md5_enabled']) ? intval($_POST['api_md5_enabled']) : 1;
$api_rsa_enabled = isset($_POST['api_rsa_enabled']) ? intval($_POST['api_rsa_enabled']) : 1;
$api_max_keys_per_user = isset($_POST['api_max_keys_per_user']) ? intval($_POST['api_max_keys_per_user']) : 5;
$api_log_enabled = isset($_POST['api_log_enabled']) ? intval($_POST['api_log_enabled']) : 1;
$api_rate_limit = isset($_POST['api_rate_limit']) ? intval($_POST['api_rate_limit']) : 100;
$settings = ['api_md5_enabled'=>$api_md5_enabled,'api_rsa_enabled'=>$api_rsa_enabled,'api_max_keys_per_user'=>$api_max_keys_per_user,'api_log_enabled'=>$api_log_enabled,'api_rate_limit'=>$api_rate_limit];
foreach($settings as $k=>$v){
    $k=addslashes($k); $v=addslashes($v);
    $sql="REPLACE INTO `shua_config` (`k`,`v`) VALUES ('$k','$v')";
    $result=$DB->exec($sql);
    if($result===false) exit(json_encode(['code'=>-1,'msg'=>'保存失败：'.$DB->error()]));
}
$CACHE->update(); // 关键修复：更新缓存
exit(json_encode(['code'=>1,'msg'=>'保存成功']));
