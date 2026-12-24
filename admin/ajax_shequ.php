<?php
include("../includes/common.php");
if($islogin==1){}else exit(json_encode(['code'=>-1,'msg'=>'未登录']));
if(!checkRefererHost())exit(json_encode(['code'=>-1,'msg'=>'非法来源']));

// SSRF 防护：判断解析后的主机是否为公网地址（后台URL连通性检测只允许公网）
if(!function_exists('url_is_public_host')){
function url_is_public_host($host){
    $host = strtolower(trim($host, '[]'));
    if($host === '' || $host === 'localhost' || substr($host, -10) === '.localhost' || substr($host, -6) === '.local') return false;
    if(filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)){
        if($host === '::1') return false;
        if(preg_match('/^f[cd][0-9a-f]{2}:/i', $host)) return false; // fc00::/7 唯一本地
        if(preg_match('/^fe[89ab][0-9a-f]:/i', $host)) return false; // fe80::/10 链路本地
        return true;
    }
    $ip = filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) ? $host : gethostbyname($host);
    if(!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) return false;
    $n = ip2long($ip);
    $deny = array(
        array(ip2long('0.0.0.0'),    ip2long('0.255.255.255')),
        array(ip2long('10.0.0.0'),   ip2long('10.255.255.255')),
        array(ip2long('100.64.0.0'), ip2long('100.127.255.255')),
        array(ip2long('127.0.0.0'),  ip2long('127.255.255.255')),
        array(ip2long('169.254.0.0'),ip2long('169.254.255.255')),
        array(ip2long('172.16.0.0'), ip2long('172.31.255.255')),
        array(ip2long('192.0.0.0'),  ip2long('192.0.0.255')),
        array(ip2long('192.168.0.0'),ip2long('192.168.255.255')),
        array(ip2long('198.18.0.0'), ip2long('198.19.255.255')),
        array(ip2long('224.0.0.0'),  ip2long('255.255.255.255')),
    );
    foreach($deny as $r){ if($n >= $r[0] && $n <= $r[1]) return false; }
    return true;
}
}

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
    // SSRF 防护：协议白名单 + 公网主机校验 + 禁止跟随跳转（防跳转到内网）
    $parts = @parse_url($url);
    if(!$parts || empty($parts['scheme']) || !in_array(strtolower($parts['scheme']), array('http','https')) || empty($parts['host'])){
        exit(json_encode(['code'=>-1,'msg'=>'URL格式不合法，仅允许http/https']));
    }
    if(!url_is_public_host($parts['host'])){
        exit(json_encode(['code'=>-1,'msg'=>'不允许访问内网或本地地址']));
    }
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, (!defined('SEC_TLS_ON') || SEC_TLS_ON === 1));
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, (!defined('SEC_TLS_ON') || SEC_TLS_ON === 1) ? 2 : 0);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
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
