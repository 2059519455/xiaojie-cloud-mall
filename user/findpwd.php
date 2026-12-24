<?php
$is_defend=true;
include("../includes/common.php");
if(isset($_GET['act']) && $_GET['act']=='qrlogin'){
	if(isset($_SESSION['findpwd_qq']) && $qq=$_SESSION['findpwd_qq']){
		$row=$DB->getRow("SELECT zid,user,pwd,status,qq,findpwd_qq FROM pre_site WHERE qq=:qq LIMIT 1", [':qq'=>$qq]);
		unset($_SESSION['findpwd_qq']);
		if($row['user']){
			if(intval($row['findpwd_qq'])!==1 || empty($row['qq'])){
				@header('Content-Type: application/json; charset=UTF-8');
				exit('{"code":-1,"msg":"该QQ未绑定账号或已关闭QQ验证"}');
			}
			if($row['status']==0){
				exit('{"code":-1,"msg":"当前账号已被封禁！"}');
			}
			$session=md5($row['user'].$row['pwd'].$password_hash);
			$token=authcode("{$row['zid']}\t{$session}", 'ENCODE', SYS_KEY);
			setcookie("user_token", $token, time() + 604800, "/", '', false, true);
			log_result('分站找回密码', 'User:'.$row['user'].' IP:'.$clientip, null, 1);
			$DB->exec("UPDATE pre_site SET lasttime=:__cs0 WHERE zid=:__cs1",array(':__cs0' => $date,':__cs1' => $row['zid']));
			exit('{"code":1,"msg":"登录成功，请在用户资料设置里重置密码","url":"./"}');
		}else{
			@header('Content-Type: application/json; charset=UTF-8');
			exit('{"code":-1,"msg":"该QQ未绑定账号或已关闭QQ验证"}');
		}
	}else{
		@header('Content-Type: application/json; charset=UTF-8');
			exit('{"code":-2,"msg":"验证失败，请重新扫码"}');
	}
}elseif($islogin2==1){
	@header('Content-Type: text/html; charset=UTF-8');
	exit("<script language='javascript'>alert('您已登陆！');window.location.href='./';</script>");
}
$title='找回密码';

// 设置CDN路径
if($conf['cdnpublic']==1){
	$cdnpublic = '//lib.baomitu.com/';
}elseif($conf['cdnpublic']==2){
	$cdnpublic = 'https://cdn.bootcdn.net/ajax/libs/';
}elseif($conf['cdnpublic']==4){
	$cdnpublic = '//s1.pstatp.com/cdn/expire-1-M/';
}else{
	$cdnpublic = '//lib.baomitu.com/';
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $title;?></title>
    <link rel="stylesheet" href="../assets/css/login-new.css?ver=<?php echo asset_ver() ?>">
</head>
<body class="login-page">
    <div class="page">
        <div class="left">
            <div class="characters-wrap">
                <div class="characters" id="characters">
                    <div class="char char-purple" id="purple">
                        <div class="eyes-wrap" id="purple-eyes">
                            <div class="eyeball" id="purple-eye-l" style="width: 18px; height: 18px">
                                <div class="pupil" style="width: 7px; height: 7px"></div>
                            </div>
                            <div class="eyeball" id="purple-eye-r" style="width: 18px; height: 18px">
                                <div class="pupil" style="width: 7px; height: 7px"></div>
                            </div>
                        </div>
                    </div>
                    <div class="char char-black" id="black">
                        <div class="eyes-wrap" id="black-eyes">
                            <div class="eyeball" id="black-eye-l" style="width: 16px; height: 16px">
                                <div class="pupil" style="width: 6px; height: 6px"></div>
                            </div>
                            <div class="eyeball" id="black-eye-r" style="width: 16px; height: 16px">
                                <div class="pupil" style="width: 6px; height: 6px"></div>
                            </div>
                        </div>
                    </div>
                    <div class="char char-orange" id="orange">
                        <div class="eyes-wrap" id="orange-eyes">
                            <div class="pupil-only" style="width: 12px; height: 12px"></div>
                            <div class="pupil-only" style="width: 12px; height: 12px"></div>
                        </div>
                    </div>
                    <div class="char char-yellow" id="yellow">
                        <div class="eyes-wrap" id="yellow-eyes">
                            <div class="pupil-only" style="width: 12px; height: 12px"></div>
                            <div class="pupil-only" style="width: 12px; height: 12px"></div>
                        </div>
                        <div class="mouth" id="yellow-mouth"></div>
                    </div>
                </div>
            </div>
            <div class="grid-overlay"></div>
            <div class="blob1"></div>
            <div class="blob2"></div>
        </div>
        
        <div class="right">
            <div class="form-box">
                <div class="header">
                    <h1>找回密码</h1>
                    <p>通过手机号、邮箱或QQ验证找回</p>
                </div>
                <div class="form">
                    <!-- 验证方式切换 -->
                    <div id="fptabs" style="display:flex; gap:8px; margin-bottom:22px;">
                        <button type="button" class="fp-tab active" data-tab="phone">手机号</button>
                        <button type="button" class="fp-tab" data-tab="email">邮箱</button>
                        <button type="button" class="fp-tab" data-tab="qq">QQ</button>
                    </div>

                    <!-- 手机号找回 -->
                    <div class="fp-panel" id="fp-panel-phone">
                        <div class="field">
                            <label>手机号</label>
                            <input type="tel" id="fp_phone_val" placeholder="请输入注册时绑定的手机号" maxlength="11">
                        </div>
                        <div class="field">
                            <label>短信验证码</label>
                            <div class="code-box">
                                <input type="text" id="fp_phone_code" placeholder="请输入短信验证码" maxlength="6">
                                <button type="button" id="fp_phone_send">获取验证码</button>
                            </div>
                        </div>
                        <div class="field">
                            <label>新密码</label>
                            <input type="text" id="fp_phone_pwd" placeholder="请输入6位以上新密码">
                        </div>
                        <button type="button" class="hover-btn" onclick="fpReset('phone')" style="margin-top:8px;">
                            <span class="label">确认重置密码</span>
                            <div class="overlay"><span>确认重置密码</span><svg class="arrow-icon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"></path></svg></div>
                        </button>
                    </div>

                    <!-- 邮箱找回 -->
                    <div class="fp-panel" id="fp-panel-email" style="display:none;">
                        <div class="field">
                            <label>邮箱</label>
                            <input type="email" id="fp_email_val" placeholder="请输入注册时绑定的邮箱">
                        </div>
                        <div class="field">
                            <label>邮箱验证码</label>
                            <div class="code-box">
                                <input type="text" id="fp_email_code" placeholder="请输入邮箱验证码" maxlength="8">
                                <button type="button" id="fp_email_send">获取验证码</button>
                            </div>
                        </div>
                        <div class="field">
                            <label>新密码</label>
                            <input type="text" id="fp_email_pwd" placeholder="请输入6位以上新密码">
                        </div>
                        <button type="button" class="hover-btn" onclick="fpReset('email')" style="margin-top:8px;">
                            <span class="label">确认重置密码</span>
                            <div class="overlay"><span>确认重置密码</span><svg class="arrow-icon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"></path></svg></div>
                        </button>
                    </div>

                    <!-- QQ找回（扫码） -->
                    <div class="fp-panel" id="fp-panel-qq" style="display:none;">
                        <div style="text-align: center; margin: 10px 0;">
                            <div style="font-weight: 500; color: #6b7280; margin-bottom: 20px; font-size: 14px;">
                                <span id="loginmsg">请使用QQ手机版扫描二维码</span><span id="loginload" style="padding-left: 10px;color: #790909;">.</span>
                            </div>
                            <div id="qrimg" style="margin: 20px 0; display: flex; justify-content: center;"></div>
                            <button type="button" onclick="qrlogin()" class="hover-btn" style="margin-top: 20px;">
                                <span class="label">我已完成登录</span>
                                <div class="overlay"><span>我已完成登录</span><svg class="arrow-icon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"></path></svg></div>
                            </button>
                        </div>
                        <?php if($conf['login_qq']==1){?>
                        <div style="margin: 20px 0; padding: 16px; background-color: #f0f9ff; border-radius: 8px; font-size: 13px; color: #6b7280; line-height: 1.6;">
                            提示：只能找回注册时填写了QQ号码的帐号密码，QQ快捷登录的暂不支持该方式找回密码。
                        </div>
                        <?php }?>
                    </div>

                    <div class="divider">
                        <a href="login.php">返回登录</a>
                        <span style="margin:0 8px;">|</span>
                        <a href="reg.php">注册用户</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <style>
    .fp-tab{flex:1;padding:10px 0;border:1px solid #e5e7eb;background:#fff;color:#6b7280;font-size:14px;font-weight:500;cursor:pointer;border-radius:8px;transition:all .2s;}
    .fp-tab.active{background:#111;color:#fff;border-color:#111;}
    .code-box{display:flex;gap:10px;}
    .code-box input{flex:1;}
    .code-box button{white-space:nowrap;padding:0 20px;background:#3482FF;color:#fff;border:none;border-radius:8px;cursor:pointer;font-size:14px;}
    .code-box button:disabled{background:#ccc;cursor:not-allowed;}
    </style>
    <script>window.__capCaptchaUrl='../ajax.php?act=captcha';</script>
    <script src="<?php echo $cdnpublic?>jquery/1.12.4/jquery.min.js"></script>
    <script src="<?php echo $cdnpublic?>layer/2.3/layer.js"></script>
    <script src="../assets/js/captcha_bridge.js?ver=<?php echo asset_ver() ?>"></script>
    <script src="../assets/js/qrlogin.js?ver=<?php echo asset_ver() ?>"></script>
    <script src="../assets/js/login-new.js?ver=<?php echo asset_ver() ?>"></script>
    <input type="hidden" id="fp_captcha_type" value="<?php echo intval($conf['captcha_open']);?>">
    <input type="hidden" name="appid" value="<?php echo intval($conf['captcha_open'])>=2?htmlspecialchars($conf['captcha_id']):'';?>">
    <script>
    // 验证方式切换
    $('.fp-tab').on('click', function(){
        $('.fp-tab').removeClass('active'); $(this).addClass('active');
        $('.fp-panel').hide();
        $('#fp-panel-' + $(this).data('tab')).show();
    });

    // 获取验证码（手机/邮箱），captcha_bridge 全局拦截会在后端要求验证时自动弹框
    function fpSendCode(type){
        var val = type==='phone' ? $.trim($('#fp_phone_val').val()) : $.trim($('#fp_email_val').val());
        if(!val){ layer.msg(type==='phone'?'请输入手机号':'请输入邮箱'); return; }
        if(type==='phone' && !/^1[3-9]\d{9}$/.test(val)){ layer.msg('手机号格式不正确'); return; }
        if(type==='email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val)){ layer.msg('邮箱格式不正确'); return; }
        var btn = $('#fp_'+type+'_send');
        btn.prop('disabled',true).text('发送中...');
        $.ajax({
            type:'POST', url:'ajax.php?act=findpwdSend',
            data:{type:type, value:val}, dataType:'json',
            success:function(data){
                if(data && parseInt(data.code,10)===2){ btn.prop('disabled',false).text('获取验证码'); return; }
                if(data.code==0){
                    layer.msg(data.msg||'验证码已发送');
                    var s=60, t=setInterval(function(){ btn.text(s-- + '秒后重试'); if(s<0){clearInterval(t); btn.prop('disabled',false).text('获取验证码');} },1000);
                }else{
                    layer.msg(data.msg); btn.prop('disabled',false).text('获取验证码');
                }
            },
            error:function(){ layer.msg('请求失败'); btn.prop('disabled',false).text('获取验证码'); }
        });
    }
    $('#fp_phone_send').on('click', function(){ fpSendCode('phone'); });
    $('#fp_email_send').on('click', function(){ fpSendCode('email'); });

    // 确认重置密码
    function fpReset(type){
        var val = type==='phone' ? $.trim($('#fp_phone_val').val()) : $.trim($('#fp_email_val').val());
        var code = $.trim($('#fp_'+type+'_code').val());
        var pwd = $.trim($('#fp_'+type+'_pwd').val());
        if(!val||!code||!pwd){ layer.msg('请填写完整信息'); return; }
        if(pwd.length<6){ layer.msg('密码不能低于6位'); return; }
        var ii=layer.load(2,{shade:[0.1,'#fff']});
        $.ajax({
            type:'POST', url:'ajax.php?act=findpwdReset',
            data:{type:type, value:val, code:code, newpwd:pwd}, dataType:'json',
            success:function(data){
                layer.close(ii);
                layer.msg(data.msg, function(){ if(data.code==0) window.location.href='./'; });
            },
            error:function(){ layer.close(ii); layer.msg('请求失败'); }
        });
    }
    </script>
</body>
</html>
