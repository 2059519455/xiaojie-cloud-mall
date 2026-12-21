<?php
include("../includes/common.php");
if($islogin==1){}else exit(json_encode(['code'=>-1,'msg'=>'未登录']));

$act = isset($_GET['act']) ? $_GET['act'] : '';

if($act == 'fields'){
    $type = trim(daddslashes($_GET['type'] ?? ''));
    if(empty($type)){
        exit(json_encode(['code'=>-1,'msg'=>'类型不能为空']));
    }
    $plugin = \lib\Plugin::getConfig('third_' . $type);
    if(!$plugin){
        exit(json_encode(['code'=>-1,'msg'=>'插件不存在']));
    }
    $fields = isset($plugin['input']) ? $plugin['input'] : [];
    exit(json_encode(['code'=>0,'data'=>$fields]));
}
elseif($act == 'check'){
    $url = trim(daddslashes($_GET['url'] ?? ''));
    if(empty($url)){
        exit(json_encode(['code'=>-1,'msg'=>'URL不能为空']));
    }
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_NOBODY, true);
    curl_setopt($ch, CURLOPT_HEADER, true);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $totalTime = curl_getinfo($ch, CURLINFO_TOTAL_TIME);
    $err = curl_error($ch);
    curl_close($ch);
    if($err){
        exit(json_encode(['code'=>-1,'msg'=>'连接失败: '.$err]));
    }
    $timeMs = round($totalTime * 1000, 2);
    if($httpCode >= 200 && $httpCode < 400){
        exit(json_encode(['code'=>0,'status'=>$httpCode,'time'=>$timeMs]));
    }else{
        exit(json_encode(['code'=>-1,'msg'=>'HTTP状态码: '.$httpCode,'status'=>$httpCode,'time'=>$timeMs]));
    }
}

exit(json_encode(['code'=>-1,'msg'=>'未知操作']));
