<?php
// 供货商快捷登录回调与绑定（全新重写）
$is_defend = true;
require __DIR__ . '/bootstrap.php';

use sup\Auth;

if (!$conf['login_qq'] && !$conf['login_wx']) sysmsg('当前站点未开启QQ或微信快捷登录');

// 找回密码：QQ 扫码登录
if (isset($_GET['act']) && $_GET['act'] == 'qrlogin') {
    @header('Content-Type: application/json; charset=UTF-8');
    if (isset($_SESSION['findpwd_qq']) && $qq = $_SESSION['findpwd_qq']) {
        $row = $DB->getRow('SELECT sid,user,pwd,status FROM pre_supplier WHERE qq=:qq LIMIT 1', array(':qq' => $qq));
        unset($_SESSION['findpwd_qq']);
        if ($row && $row['user']) {
            if ($row['status'] == 0) exit('{"code":-1,"msg":"当前账号已被封禁！"}');
            Auth::setLoginCookie($row, $password_hash);
            $DB->exec("UPDATE pre_supplier SET lasttime=NOW() WHERE sid=:__cs0",array(':__cs0' => $row['sid']));
            log_result('供货商扫码找回', 'User:' . $row['user'] . ' IP:' . $clientip, null, 1);
            exit('{"code":1,"msg":"登录成功，请在用户资料设置里重置密码","url":"./"}');
        }
        exit('{"code":-1,"msg":"当前QQ不存在，请确认你已注册过本站账号"}');
    }
    exit('{"code":-2,"msg":"验证失败，请重新扫码"}');
}

// OAuth 回调
if (($conf['login_qq'] == 1 || $conf['login_wx'] == 1) && $_GET['code'] && $_GET['type']) {
    if ($_GET['state'] != $_SESSION['Oauth_state']) sysmsg('<h2>The state does not match. You may be a victim of CSRF.</h2>');
    $type = $_GET['type'];
    $Oauth = new \lib\Oauth($conf['login_apiurl'], $conf['login_appid'], $conf['login_appkey']);
    $arr = $Oauth->callback();
    if (isset($arr['code']) && $arr['code'] == 0) {
        $openid = $arr['social_uid']; $access_token = $arr['access_token'];
        $nickname = $arr['nickname']; $faceimg = $arr['faceimg'];
    } elseif (isset($arr['code'])) {
        sysmsg('<h3>error:</h3>' . $arr['errcode'] . '<h3>msg  :</h3>' . $arr['msg']);
    } else {
        sysmsg('获取登录数据失败');
    }
    $col = $type == 'wx' ? 'wx_openid' : 'qq_openid';
    $typename = $type == 'wx' ? '微信' : 'QQ';

    $row = $DB->getRow("SELECT * FROM pre_supplier WHERE {$col}=:__cs0 LIMIT 1",array(':__cs0' => $openid));
    if ($row) {
        if (Auth::isLogin()) {
            @header('Content-Type:text/html;charset=UTF-8');
            exit("<script>alert('当前{$typename}已绑定用户:{$row['user']}，请勿重复绑定！');location.href='./uset.php?mod=user';</script>");
        }
        if ($row['status'] == 0) sysmsg('当前账号已被封禁！');
        Auth::setLoginCookie($row, $password_hash);
        log_result('供货商快捷登录', 'User:' . $row['user'] . ' IP:' . $clientip, null, 1);
        $DB->exec("UPDATE pre_supplier SET lasttime=NOW() WHERE sid=:__cs0",array(':__cs0' => $row['sid']));
        $back = isset($_SESSION['Oauth_back']) ? $_SESSION['Oauth_back'] : '';
        $redirect = $back == 'index' ? '../' : ($back == 'recharge' ? './recharge.php' : ($back == 'workorder' ? './workorder.php' : './'));
        exit("<script>location.href='{$redirect}';</script>");
    } elseif (Auth::isLogin()) {
        $DB->exec("UPDATE pre_supplier SET {$col}=:openid WHERE sid=:sid", array(':openid' => $openid, ':sid' => Auth::sid()));
        \sup\Audit::log(Auth::sid(), 'bind', '绑定' . $typename . '快捷登录', $clientip);
        @header('Content-Type:text/html;charset=UTF-8');
        exit("<script>alert('已成功绑定{$typename}！');location.href='./uset.php?mod=user';</script>");
    } else {
        $_SESSION['Oauth_qq_type'] = $type;
        $_SESSION['Oauth_qq_openid'] = $openid;
        $_SESSION['Oauth_qq_token'] = $access_token;
        $_SESSION['Oauth_qq_nickname'] = $nickname;
        $_SESSION['Oauth_qq_faceimg'] = $faceimg;
        @header('Content-Type:text/html;charset=UTF-8');
        $addstr = isset($_SESSION['Oauth_back']) && $_SESSION['Oauth_back'] ? '&back=' . $_SESSION['Oauth_back'] : '';
        exit("<script>location.href='./connect.php?type={$type}{$addstr}';</script>");
    }
} elseif (Auth::isLogin()) {
    @header('Content-Type:text/html;charset=UTF-8');
    exit("<script>alert('您已登录！');location.href='./';</script>");
} elseif ($conf['login_qq'] != 2 && (empty($_SESSION['Oauth_qq_openid']) || empty($_SESSION['Oauth_qq_token']))) {
    exit("<script>location.href='./login.php';</script>");
}

// 展示绑定/注册引导页
$type = isset($_GET['type']) ? $_GET['type'] : '';
if ($type == 'wx') $typename = '微信';
elseif ($type == 'qq') $typename = 'QQ';
else exit("<script>location.href='./login.php';</script>");
$title = $typename . '快捷登录';
$faceimg = !empty($_SESSION['Oauth_qq_faceimg']) ? $_SESSION['Oauth_qq_faceimg'] : '//q4.qlogo.cn/headimg_dl?dst_uin=' . $conf['kfqq'] . '&spec=100';
$subtitle = (isset($_GET['act']) && $_GET['act'] == 'new') ? '请完善以下信息' : ((isset($_GET['act']) && $_GET['act'] == 'bind') ? '绑定已有账号' : $typename . '快捷登录');
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no">
<title><?php echo htmlspecialchars($title); ?> - <?php echo htmlspecialchars($conf['sitename']); ?></title>
<link rel="stylesheet" href="//lib.baomitu.com/twitter-bootstrap/3.4.1/css/bootstrap.min.css">
<link rel="stylesheet" href="//lib.baomitu.com/font-awesome/4.7.0/css/font-awesome.min.css">
<style>
body{background:#f2f4f7;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Arial,sans-serif;margin:0}
.auth-wrap{min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px 12px}
.auth-card{width:100%;max-width:400px;background:#fff;border-radius:16px;box-shadow:0 10px 40px rgba(0,0,0,.08);padding:32px 28px;text-align:center}
.avatar{width:72px;height:72px;border-radius:50%;margin-bottom:16px}
.auth-card h2{font-size:18px;color:#303133;margin:0 0 8px}
.auth-card p{font-size:13px;color:#909399;margin:0 0 24px}
.btn{width:100%;height:44px;border:none;border-radius:8px;font-size:15px;font-weight:600;cursor:pointer;margin-bottom:12px;color:#fff}
.btn-new{background:linear-gradient(135deg,#67c23a,#529b2e)}
.btn-bind{background:linear-gradient(135deg,#409eff,#337ecc)}
</style>
</head>
<body>
<div class="auth-wrap">
  <div class="auth-card">
    <img class="avatar" src="<?php echo htmlspecialchars($faceimg); ?>" alt="avatar">
    <h2><?php echo htmlspecialchars($subtitle); ?></h2>
    <p><?php echo htmlspecialchars($typename); ?>账号已验证，请选择操作</p>
    <button type="button" class="btn btn-new" onclick="doQuick('new')">注册新账号</button>
    <button type="button" class="btn btn-bind" onclick="location.href='./login.php'">绑定已有账号</button>
  </div>
</div>
<script src="//lib.baomitu.com/jquery/1.12.4/jquery.min.js"></script>
<script src="//lib.baomitu.com/layer/2.3/layer.js"></script>
<script>
function doQuick(act){
  var ii=layer.load(2);
  $.ajax({type:'POST',url:'ajax.php?act=quickreg',data:{submit:1,type:'<?php echo $type; ?>'},dataType:'json',success:function(r){
    layer.close(ii);
    if(r.code==0){layer.msg('注册成功',{icon:1});setTimeout(function(){location.href='./';},800);}
    else layer.alert(r.msg,{icon:2});
  }});
}
</script>
</body>
</html>
