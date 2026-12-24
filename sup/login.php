<?php
// 登录
$is_defend=true;
require __DIR__ . '/bootstrap.php';
if(isset($_GET['logout'])){
	if(!checkRefererHost())exit();
	setcookie("sup_token", "", time() - 604800, "/", '', false, true);
	@header('Content-Type: text/html; charset=UTF-8');
	exit("<script language='javascript'>alert('您已成功注销本次登录！');window.location.href='./login.php';</script>");
}elseif($islogin3==1){
	@header('Content-Type: text/html; charset=UTF-8');
	exit("<script language='javascript'>alert('您已登录！');window.location.href='./';</script>");
}
$title='供货商登录';

// 供货商登录验证码场景：场景开关 AND 全局行为验证码类型
$sup_cap_type = isset($conf['captcha_open']) ? intval($conf['captcha_open']) : 0;
$sup_scene_on = isset($conf['captcha_open_suplogin']) && intval($conf['captcha_open_suplogin']) === 1;
$sup_use_geetest = ($sup_scene_on && $sup_cap_type >= 1);

@header('Content-Type: text/html; charset=UTF-8');
?>
<!DOCTYPE html>
<html lang="zh-cn">
<head>
  <meta charset="utf-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no"/>
  <title><?php echo $title ?></title>
  <link href="//lib.baomitu.com/font-awesome/4.7.0/css/font-awesome.min.css" rel="stylesheet"/>
  <style>
        /* 全局样式 */
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }
    
    body {
      font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
      background-color: #f2f2f7;
      color: #333;
      line-height: 1.6;
      -webkit-font-smoothing: antialiased;
      -moz-osx-font-smoothing: grayscale;
      position: relative;
      min-height: 100vh;
      overflow-x: hidden;
    }
    
        /* 背景图片 */
    .bg-image {
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      z-index: -1;
      <?php if($conf['background_image_enable'] == 1 && $conf['background_type'] == 'image'){ echo 'background-image: url(\'../assets/img/bj.png\');'; } ?>
      background-size: cover;
      background-position: center;
      background-repeat: no-repeat;
      filter: brightness(0.9);
    }
    
        /* 容器样式 */
    .container {
      display: flex;
      flex-direction: column;
      min-height: 100vh;
      justify-content: center;
      align-items: center;
      padding: 20px;
      position: relative;
    }
    
        /* 登录卡片 */
    .login-card {
      width: 100%;
      max-width: 420px;
      background-color: rgba(255, 255, 255, 0.92);
      border-radius: 20px;
      box-shadow: 0 8px 32px rgba(0, 0, 0, 0.12);
      backdrop-filter: blur(10px);
      -webkit-backdrop-filter: blur(10px);
      overflow: hidden;
      padding: 45px 35px;
      margin-bottom: 20px;
      border: 1px solid rgba(255, 255, 255, 0.5);
      transition: transform 0.3s ease, box-shadow 0.3s ease;
    }
    
        /* 电脑端横向布局 */
    @media (min-width: 1024px) {
      .container {
        flex-direction: row;
        justify-content: center;
        align-items: flex-start;
        gap: 40px;
        padding: 40px;
      }
      
      .login-card {
        width: 50%;
        max-width: 500px;
        margin-bottom: 0;
        margin-top: 10vh;
      }
      
      .home-button {
        position: absolute;
        top: 40px;
        left: 40px;
        margin-bottom: 0;
      }
    }
    
    .login-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 12px 40px rgba(0, 0, 0, 0.15);
    }
    
        /* 标题样式 */
    .logo-container {
      text-align: center;
      margin-bottom: 35px;
      position: relative;
    }
    
    .logo {
      width: 100px;
      height: 100px;
      border-radius: 24px;
      margin-bottom: 20px;
      border: 4px solid rgba(255, 255, 255, 0.8);
      transition: transform 0.3s ease;
    }
    
    .logo:hover {
      transform: rotate(5deg) scale(1.05);
    }
    
    h1 {
      font-size: 26px;
      font-weight: 700;
      color: #1c1c1e;
      margin-bottom: 10px;
      background: linear-gradient(90deg, #00bcd4, #03a9f4, #2196f3);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
      display: inline-block;
    }
    
    .subtitle {
      font-size: 16px;
      color: #8e8e93;
      margin-bottom: 5px;
    }
    
        /* 表单样式 */
    .form-group {
      margin-bottom: 22px;
      position: relative;
    }
    
    .input-field {
      width: 100%;
      padding: 16px 16px;
      border: 2px solid #e0e0e5;
      border-radius: 12px;
      font-size: 17px;
      background-color: rgba(255, 255, 255, 0.85);
      transition: all 0.3s ease;
      font-family: inherit;
      color: #1c1c1e;
    }
    
    .input-field:focus {
      outline: none;
      border-color: #007aff;
      background-color: white;
      box-shadow: 0 0 0 4px rgba(0, 122, 255, 0.1);
    }
    
    .input-field::placeholder {
      color: #8e8e93;
    }
    
    .input-icon {
      position: absolute;
      right: 16px;
      top: 50%;
      transform: translateY(-50%);
      color: #8e8e93;
      font-size: 18px;
    }
    
        /* 按钮样式 */
    .btn {
      width: 100%;
      padding: 16px;
      font-size: 17px;
      font-weight: 600;
      border: none;
      border-radius: 12px;
      cursor: pointer;
      transition: all 0.3s ease;
      font-family: inherit;
      position: relative;
      overflow: hidden;
      z-index: 1;
    }
    
    .btn-primary {
      background: linear-gradient(135deg, #007aff, #5ac8fa);
      color: white;
      box-shadow: 0 4px 15px rgba(0, 122, 255, 0.3);
    }
    
    .btn-primary:hover {
      box-shadow: 0 6px 20px rgba(0, 122, 255, 0.4);
      transform: translateY(-2px);
    }
    
    .btn-primary:active {
      transform: translateY(0);
    }

        /* 登录方式切换 */
    .login-type-tabs{display:flex;gap:8px;margin-bottom:20px;}
    .login-type-tabs a{flex:1;text-align:center;padding:10px 6px;border-radius:8px;text-decoration:none;color:#666;background:#f2f2f7;cursor:pointer;font-size:14px;transition:all .2s;}
    .login-type-tabs a.active{background:#3482FF;color:#fff;}
    .hidden{display:none!important;}
    .code-inline{display:flex;gap:8px;}
    .code-inline .input-field{flex:1;}
    .code-inline .btn-code{width:110px;height:48px;white-space:nowrap;font-size:13px;}
    
    .btn-secondary {
      background-color: #f2f2f7;
      color: #1c1c1e;
      border: 2px solid #e0e0e5;
    }
    
    .btn-secondary:hover {
      background-color: #e5e5ea;
      border-color: #d1d1d6;
    }
    
        /* 操作链接 */
    .action-links {
      display: flex;
      justify-content: space-between;
      margin-top: 25px;
    }
    
    .action-link {
      color: #007aff;
      text-decoration: none;
      font-size: 16px;
      font-weight: 500;
      transition: all 0.2s ease;
      position: relative;
      padding: 5px 0;
    }
    
    .action-link:hover {
      color: #0056b3;
    }
    
    .action-link::after {
      content: '';
      position: absolute;
      width: 0;
      height: 2px;
      bottom: 0;
      left: 0;
      background-color: #007aff;
      transition: width 0.3s ease;
    }
    
    .action-link:hover::after {
      width: 100%;
    }
    
        /* 返回首页按钮 */
    .home-button {
      background-color: rgba(255, 255, 255, 0.85);
      color: #007aff;
      border: 2px solid #e0e0e5;
      font-size: 16px;
      font-weight: 500;
      cursor: pointer;
      padding: 12px 24px;
      border-radius: 12px;
      transition: all 0.3s ease;
      text-decoration: none;
      display: inline-block;
      backdrop-filter: blur(5px);
      -webkit-backdrop-filter: blur(5px);
    }
    
    .home-button:hover {
      background-color: rgba(255, 255, 255, 0.95);
      border-color: #007aff;
      transform: translateY(-2px);
    }
    
        /* 加载状态 */
    .loading {
      text-align: center;
      color: #8e8e93;
      padding: 20px;
    }
    
    .loading-dots {
      display: inline-block;
    }
    
    .loading-dots span {
      display: inline-block;
      width: 10px;
      height: 10px;
      border-radius: 50%;
      background-color: #007aff;
      margin: 0 3px;
      animation: loading 1.4s infinite ease-in-out both;
    }
    
    .loading-dots span:nth-child(1) { animation-delay: -0.32s; }
    .loading-dots span:nth-child(2) { animation-delay: -0.16s; }
    
    @keyframes loading {
      0%, 80%, 100% { transform: scale(0); }
      40% { transform: scale(1); background-color: #5ac8fa; }
    }
    
        /* 分割线 */
    .divider {
      display: flex;
      align-items: center;
      margin: 30px 0;
    }
    
    .divider::before, .divider::after {
      content: '';
      flex: 1;
      height: 1px;
      background-color: #e0e0e5;
    }
    
    .divider-text {
      padding: 0 15px;
      color: #8e8e93;
      font-size: 14px;
    }
    
        /* 第三方登录 */
    .third-party-login {
      display: flex;
      justify-content: center;
      gap: 25px;
      margin-top: 25px;
    }
    
    .third-party-btn {
      width: 50px;
      height: 50px;
      border-radius: 12px;
      border: 2px solid #e0e0e5;
      background-color: rgba(255, 255, 255, 0.85);
      display: flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      transition: all 0.3s ease;
      font-size: 24px;
      color: #333;
    }
    
    .third-party-btn:hover {
      transform: translateY(-3px);
      box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
      border-color: #007aff;
    }
    
        /* 验证码样式 */
    #captchaform {
      margin-top: 15px;
    }
    
        /* 响应式设计 - 移动端 */
    @media (max-width: 480px) {
      .login-card {
        padding: 35px 25px;
      }
      
      h1 {
        font-size: 24px;
      }
      
      .input-field, .btn {
        font-size: 16px;
      }
      
      .logo {
        width: 80px;
        height: 80px;
      }
      
      .third-party-login {
        gap: 15px;
      }
      
      .third-party-btn {
        width: 45px;
        height: 45px;
        font-size: 22px;
      }
    }
    
        /* 响应式调整 - 平板端 */
    @media (min-width: 768px) and (max-width: 1023px) {
      .login-card {
        max-width: 500px;
      }
    }
    
        /* 动画效果 */
    @keyframes fadeInUp {
      from {
        opacity: 0;
        transform: translateY(20px);
      }
      to {
        opacity: 1;
        transform: translateY(0);
      }
    }
    
    .fade-in-up {
      animation: fadeInUp 0.6s ease-out;
    }
    
    .form-group {
      animation: fadeInUp 0.6s ease-out;
    }
    
    .form-group:nth-child(2) { animation-delay: 0.1s; }
    .form-group:nth-child(3) { animation-delay: 0.2s; }
    .form-group:nth-child(4) { animation-delay: 0.3s; }
    .form-group:nth-child(5) { animation-delay: 0.4s; }
  </style>
</head>
<body>
  <!-- 背景图片 -->
  <div class="bg-image"></div>
  
  <div class="container">
    <div class="login-card fade-in-up">
      <div class="logo-container">
        <img src="//q4.qlogo.cn/headimg_dl?dst_uin=<?php echo $conf['kfqq'];?>&spec=100" alt="供货商" class="logo">
        <h1>供货商登录</h1>
        <p class="subtitle">欢迎回来，请登录您的账户</p>
      </div>
      
      <?php if(!empty($conf['sup_email_login_open']) || !empty($conf['sup_sms_login_open'])){?>
      <div class="login-type-tabs">
        <a href="javascript:switchSupLogin('password')" class="active" id="suptab-password">密码登录</a>
        <?php if(!empty($conf['sup_email_login_open'])){?><a href="javascript:switchSupLogin('email')" id="suptab-email">邮箱登录</a><?php }?>
        <?php if(!empty($conf['sup_sms_login_open'])){?><a href="javascript:switchSupLogin('sms')" id="suptab-sms">短信登录</a><?php }?>
      </div>
      <?php }?>

      <!-- 密码登录 -->
      <form id="loginForm-password">
        <div class="form-group">
          <input type="text" name="user" class="input-field" required="required" placeholder="用户名"/>
          <span class="input-icon"><i class="fa fa-user"></i></span>
        </div>
        
        <div class="form-group">
          <input type="password" name="pass" class="input-field" required="required" placeholder="密码"/>
          <span class="input-icon"><i class="fa fa-lock"></i></span>
        </div>
        
        <?php if($sup_use_geetest){?>
          <input type="hidden" name="captcha_type" value="<?php echo $sup_cap_type?>"/>
          <?php if($sup_cap_type>=2){?><input type="hidden" name="appid" value="<?php echo $conf['captcha_id']?>"/><?php }?>
          <div id="captcha" style="text-align: center;">
            <div id="captcha_text" class="loading">
              正在加载验证码<span class="loading-dots"><span></span><span></span><span></span></span>
            </div>
            <div id="captchaform"></div>
          </div>
        <?php }else{?>
        <div class="form-group">
          <input type="text" name="code" id="code" class="input-field" required="required" placeholder="验证码" style="width:60%;float:left;"/>
          <img src="./code.php" onclick="this.src='./code.php?'+Math.random()" style="width:35%;float:right;height:42px;cursor:pointer;border-radius:8px;"/>
          <div style="clear:both;"></div>
        </div>
        <?php }?>
        
        <div class="form-group">
          <button type="button" id="submit_login" class="btn btn-primary">立即登录</button>
        </div>
        
        <div class="action-links">
          <a href="findpwd.php" class="action-link">找回密码</a>
          <a href="reg.php" class="action-link">没有账号，去注册</a>
        </div>
        
        <div class="divider">
          <span class="divider-text">其他登录方式</span>
        </div>
        
        <div class="third-party-login">
          <button type="button" class="third-party-btn"><i class="fa fa-qq"></i></button>
          <button type="button" class="third-party-btn"><i class="fa fa-weixin"></i></button>
          <button type="button" class="third-party-btn"><i class="fa fa-weibo"></i></button>
        </div>
        
        <?php if($conf['forceloginhome']==1){ echo '<p style="text-align:center; color:#8e8e93; font-size:14px; margin-top:20px;">'.$conf['footer'].'</p>';}?>
      </form>

      <?php if(!empty($conf['sup_email_login_open'])){?>
      <!-- 邮箱登录 -->
      <form id="loginForm-email" class="hidden">
        <div class="form-group">
          <input type="email" name="email" id="sup_email" class="input-field" required="required" placeholder="注册邮箱"/>
          <span class="input-icon"><i class="fa fa-envelope-o"></i></span>
        </div>
        <div class="form-group">
          <div class="code-inline">
            <input type="text" name="code" id="sup_email_code" class="input-field" required="required" placeholder="邮箱验证码" maxlength="8"/>
            <button type="button" class="btn btn-default btn-code" id="supSendEmailCode">获取验证码</button>
          </div>
        </div>
        <div class="form-group">
          <button type="button" id="supSubmitEmailLogin" class="btn btn-primary">立即登录</button>
        </div>
        <div class="action-links">
          <a href="findpwd.php" class="action-link">找回密码</a>
          <a href="reg.php" class="action-link">没有账号，去注册</a>
        </div>
      </form>
      <?php }?>

      <?php if(!empty($conf['sup_sms_login_open'])){?>
      <!-- 短信登录 -->
      <form id="loginForm-sms" class="hidden">
        <div class="form-group">
          <input type="tel" name="phone" id="sup_sms_phone" class="input-field" required="required" placeholder="注册手机号"/>
          <span class="input-icon"><i class="fa fa-mobile"></i></span>
        </div>
        <div class="form-group">
          <div class="code-inline">
            <input type="text" name="code" id="sup_sms_code" class="input-field" required="required" placeholder="短信验证码" maxlength="6"/>
            <button type="button" class="btn btn-default btn-code" id="supSendSmsCode">获取验证码</button>
          </div>
        </div>
        <div class="form-group">
          <button type="button" id="supSubmitSmsLogin" class="btn btn-primary">立即登录</button>
        </div>
        <div class="action-links">
          <a href="findpwd.php" class="action-link">找回密码</a>
          <a href="reg.php" class="action-link">没有账号，去注册</a>
        </div>
      </form>
      <?php }?>
    </div>
    
    <a href="../" class="home-button">返回首页</a>
  </div>
  
  <script src="//lib.baomitu.com/jquery/1.12.4/jquery.min.js"></script>
  <script src="//lib.baomitu.com/layer/2.3/layer.js"></script>
  <script src="../assets/js/login.js?ver=<?php echo asset_ver() ?>"></script>
  <?php if(!$sup_use_geetest){?>
  <script>
  // 图形验证码场景：login.js 未收集 code 字段，这里在发送登录请求时补上（校验由后端完成）
  $(document).ajaxSend(function(e, xhr, settings){
    if(settings.url && settings.url.indexOf('act=login') !== -1 && typeof settings.data === 'string'){
      var code = $('input[name="code"]').val() || '';
      settings.data += '&code=' + encodeURIComponent(code);
    }
  });
  </script>
  <?php }?>
  <?php if(!empty($conf['sup_email_login_open']) || !empty($conf['sup_sms_login_open'])){?>
  <script>
  function switchSupLogin(type){
    $('#loginForm-password').addClass('hidden');
    $('#loginForm-email').addClass('hidden');
    $('#loginForm-sms').addClass('hidden');
    $('#suptab-password').removeClass('active');
    $('#suptab-email').removeClass('active');
    $('#suptab-sms').removeClass('active');
    if(type==='email'){ $('#loginForm-email').removeClass('hidden'); $('#suptab-email').addClass('active'); }
    else if(type==='sms'){ $('#loginForm-sms').removeClass('hidden'); $('#suptab-sms').addClass('active'); }
    else { $('#loginForm-password').removeClass('hidden'); $('#suptab-password').addClass('active'); }
  }
  function supBtnCount(btn, sec){
    btn.prop('disabled',true); var left=Math.max(1,parseInt(sec)||60);
    btn.text(left+'秒后重试');
    var t=setInterval(function(){ left--; if(left<=0){clearInterval(t);btn.prop('disabled',false).text('获取验证码');}else btn.text(left+'秒后重试'); },1000);
  }
  <?php if(!empty($conf['sup_email_login_open'])){?>
  $('#supSendEmailCode').click(function(){
    var btn=$(this), email=$('#sup_email').val().trim();
    if(btn.prop('disabled')) return;
    if(!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)){ layer.msg('请输入有效的邮箱地址'); return; }
    btn.prop('disabled',true).text('发送中...');
    $.ajax({type:'POST',url:'ajax.php?act=sendEmailCode',data:{email:email,scene:'login'},dataType:'json',
      success:function(d){ var m=d&&d.msg?d.msg:''; if(d&&parseInt(d.code)===0){layer.msg(m||'验证码已发送');supBtnCount(btn,60);}else{btn.prop('disabled',false).text('获取验证码');layer.msg(m||'发送失败');} },
      error:function(){btn.prop('disabled',false).text('获取验证码');layer.msg('请求失败');}});
  });
  $('#supSubmitEmailLogin').click(function(){
    var email=$('#sup_email').val().trim(), code=$('#sup_email_code').val().trim();
    if(!email||!code){ layer.msg('请填写完整信息'); return; }
    var ii=layer.load(2,{shade:[0.1,'#fff']});
    $.ajax({type:'POST',url:'ajax.php?act=emailLogin',data:{email:email,code:code},dataType:'json',
      success:function(d){ layer.close(ii); if(d.code==0){ layer.msg('登录成功',function(){location.href='./';}); }else layer.msg(d.msg); },
      error:function(){ layer.close(ii); layer.msg('请求失败'); }});
  });
  <?php }?>
  <?php if(!empty($conf['sup_sms_login_open'])){?>
  var supLoginSmsInterval=<?php echo max(30,intval($conf['sms_code_interval']??60)); ?>;
  $('#supSendSmsCode').click(function(){
    var btn=$(this), phone=$('#sup_sms_phone').val().trim();
    if(btn.prop('disabled')) return;
    if(!/^1[3-9]\d{9}$/.test(phone)){ layer.msg('请输入正确的手机号'); return; }
    btn.prop('disabled',true).text('发送中...');
    $.ajax({type:'POST',url:'ajax.php?act=sendSmsCode',data:{phone:phone,scene:'login'},dataType:'json',
      success:function(d){ var m=d&&d.msg?d.msg:''; if(d&&parseInt(d.code)===0){layer.msg(m||'验证码已发送');supBtnCount(btn,supLoginSmsInterval);}else if(m&&(m.indexOf('频繁')>=0||m.indexOf('秒后再')>=0||m.indexOf('上限')>=0)){var mt=m.match(/(\d+)秒/);supBtnCount(btn,mt?parseInt(mt[1]):supLoginSmsInterval);layer.msg(m);}else{btn.prop('disabled',false).text('获取验证码');layer.msg(m||'发送失败');} },
      error:function(){btn.prop('disabled',false).text('获取验证码');layer.msg('请求失败');}});
  });
  $('#supSubmitSmsLogin').click(function(){
    var phone=$('#sup_sms_phone').val().trim(), code=$('#sup_sms_code').val().trim();
    if(!phone||!code){ layer.msg('请填写完整信息'); return; }
    var ii=layer.load(2,{shade:[0.1,'#fff']});
    $.ajax({type:'POST',url:'ajax.php?act=smsLogin',data:{phone:phone,code:code},dataType:'json',
      success:function(d){ layer.close(ii); if(d.code==0){ layer.msg('登录成功',function(){location.href='./';}); }else layer.msg(d.msg); },
      error:function(){ layer.close(ii); layer.msg('请求失败'); }});
  });
  <?php }?>
  </script>
  <?php }?>
</body>
</html>