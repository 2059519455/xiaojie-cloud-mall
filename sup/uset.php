<?php

require __DIR__ . '/bootstrap.php';
if (!\sup\Auth::isLogin()) {
	exit("<script language='javascript'>window.location.href='./login.php';</script>");
}
// 手机/邮箱换绑 CSRF token（与用户中心一致）
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = md5(uniqid() . rand(100000, 999999));
}
$sid = \sup\Auth::sid();
$mod = isset($_GET["mod"]) ? $_GET["mod"] : null;
$_titleMap = array('user_n'=>'设置登录用户名','user'=>'资料设置','skimg'=>'收款信息','notify'=>'通知偏好');
$title = isset($_titleMap[$mod]) ? $_titleMap[$mod] : '资料设置';
include "head.php";
if ($conf["sup_cost2"] <= 0) {
	$conf["sup_cost2"] = $conf["sup_price2"];
}
?><div class="wrapper">
<div class="col-sm-12">
<?php 
$mod = isset($_GET["mod"]) ? $_GET["mod"] : null;
if ($mod == "user_n") {
	if (!checkRefererHost()) {
		exit;
	}
	$qq = daddslashes(htmlspecialchars(strip_tags($_POST["qq"])));
	$pay_type = daddslashes(intval($_POST["pay_type"]));
	$pay_account = daddslashes(htmlspecialchars(strip_tags($_POST["pay_account"])));
	$pay_name = daddslashes(htmlspecialchars(strip_tags($_POST["pay_name"])));
	$pwd = daddslashes(htmlspecialchars(strip_tags($_POST["pwd"])));
	if (!empty($pwd) && !preg_match("/^[a-zA-Z0-9\\_\\!\\@\\#\\\$~\\%\\^\\&\\*.,]+\$/", $pwd)) {
		exit("<script language='javascript'>layer.alert('密码只能为英文与数字！',{icon:2},function(){history.go(-1);});</script>");
	} elseif (!preg_match("/^[0-9]{5,11}+\$/", $qq)) {
		exit("<script language='javascript'>layer.alert('QQ格式不正确！',{icon:2},function(){history.go(-1);});</script>");
	} else {
		$DB->exec("UPDATE pre_supplier SET qq=:qq,pay_type=:pay_type,pay_account=:pay_account,pay_name=:pay_name WHERE sid=:sid", array(":qq" => $qq, ":pay_type" => $pay_type, ":pay_account" => $pay_account, ":pay_name" => $pay_name, ":sid" => $suprow["sid"]));
		if (!empty($pwd)) {
			$DB->exec("update pre_supplier set pwd=:pwd where sid=:sid", array(":pwd" => \sup\Auth::hashPassword($pwd), ":sid" => $suprow["sid"]));
		}
		exit("<script language='javascript'>layer.alert('修改保存成功！',{icon:1},function(){history.go(-1);});</script>");
	}
} elseif ($mod == "user") {
	$url = "https://api.fcypay.com/";
	$m = md5(rand(1000000, 9999999) . date("YmdHis") . uniqid());
	$code_url = $url . "get_openid_qrcode?mark=" . $m;
	$cron_url = $url . "get_openid_status?mark=" . $m;
	?><div class="panel panel-default">
<div class="panel-heading font-bold" style="background-color: #9999CC;color: white;" >用户资料设置</div>
<div class="panel-body">
  <form action="./uset.php?mod=user_n" method="post" role="form" data-ajax>
  <?php 
	if ($conf["login_qq"] == 1) {
		?>  <div class="form-group">
    <label><img src="https://qzonestyle.gtimg.cn/qzone/vas/opensns/res/img/bt_blue_24X24.png">&nbsp;QQ快捷登录：</label><?php 
		if ($suprow["qq_openid"]) {
			?><font color="green">已绑定</font>&nbsp;<a class="btn btn-xs btn-default" href="javascript:unbind('qq')">解绑</a><?php 
		} else {
			?><font color="red">未绑定</font>&nbsp;<a class="btn btn-xs btn-success" href="javascript:connect('qq')">立即绑定</a><?php 
		}
		?>  </div>
  <?php 
	}
	?>	<div class="form-group">
	  <label>登录用户名:</label><br/>
	  <input type="text" value="<?php echo $suprow["user"];?>" class="form-control" disabled/>
	</div>
	<div class="form-group">
	  <label>联系ＱＱ:</label><br/>
	  <input type="text" name="qq" value="<?php echo $suprow["qq"];?>" class="form-control" placeholder="用于联系与找回密码" required/>
	</div>

	<div class="form-group">
	  <label>提现方式:</label><br/>
	  <select class="form-control" name="pay_type" default="<?php echo $suprow["pay_type"];?>"><?php 
	if ($conf["sup_tixian_alipay"] == 1) {
		?><option value="0">支付宝</option><?php 
	}
	if ($conf["sup_tixian_wx"] == 1) {
		?><option value="1">微信</option><?php 
	}
	if ($conf["sup_tixian_qq"] == 1) {
		?><option value="2">QQ钱包</option><?php 
	}
	?></select>
	</div>
	<div class="form-group">
	  <label>提现账号:</label><br/>
	  <input type="text" name="pay_account" value="<?php echo $suprow["pay_account"];?>" class="form-control"/>
      <a href="javascript:getopenid()" class="btn btn-info" style="display:none" id="getopenid">自动获取</a>
	</div>
	<div class="form-group">
	  <label>提现姓名:</label><br/>
	  <input type="text" name="pay_name" value="<?php echo $suprow["pay_name"];?>" class="form-control"/>
	</div>

	<?php 
	if (substr($suprow["user"], 0, 3) != "qq_") {
		?>	<div class="form-group">
	  <label>重置密码:</label><br/>
	  <input type="text" name="pwd" value="" class="form-control" placeholder="不修改请留空"/>
	</div>
	<?php 
	}
	?>	<div class="form-group">
	  <input type="submit" name="submit" value="修改" class="btn btn-primary form-control"/>
	</div>
  </form>
  </div>
</div>

<!-- 修改邮箱（与用户中心一致） -->
<div class="panel panel-default">
  <div class="panel-heading font-bold" style="background-color:#9999CC;color:white;"><i class="fa fa-envelope"></i> 修改邮箱</div>
  <div class="panel-body">
    <input type="hidden" id="csrf_token_email" value="<?php echo $_SESSION['csrf_token']; ?>">
    <div class="form-group">
      <label>当前邮箱</label>
      <input type="text" class="form-control" value="<?php echo htmlspecialchars($suprow["email"] ?: '未绑定'); ?>" disabled>
    </div>
    <div class="form-group">
      <label>新邮箱</label>
      <input type="email" class="form-control" id="sup_new_email" placeholder="请输入新邮箱地址">
    </div>
    <div class="form-group">
      <label>邮箱验证码</label>
      <div class="input-group">
        <input type="text" class="form-control" id="sup_email_code" placeholder="请输入验证码" maxlength="8">
        <span class="input-group-btn"><button type="button" class="btn btn-info" id="supSendEmailCode">获取验证码</button></span>
      </div>
    </div>
    <div class="form-group">
      <label>当前密码（解绑时填写）</label>
      <input type="password" class="form-control" id="sup_pwd_email" placeholder="解绑邮箱需验证登录密码">
    </div>
    <button type="button" class="btn btn-primary btn-block" id="supChangeEmail">确认修改邮箱</button>
    <button type="button" class="btn btn-danger btn-block" style="margin-top:10px;" id="supUnbindEmail" <?php if(empty($suprow["email"])){ ?>disabled title="当前未绑定邮箱"<?php } ?>>取消绑定邮箱</button>
  </div>
</div>

<!-- 绑定手机号（与用户中心一致） -->
<div class="panel panel-default">
  <div class="panel-heading font-bold" style="background-color:#9999CC;color:white;"><i class="fa fa-mobile"></i> 绑定手机号</div>
  <div class="panel-body">
    <input type="hidden" id="csrf_token_phone" value="<?php echo $_SESSION['csrf_token']; ?>">
    <div class="form-group">
      <label>当前手机号</label>
      <input type="text" class="form-control" value="<?php echo htmlspecialchars($suprow["phone"] ?: ''); ?><?php echo empty($suprow["phone"]) ? '（未绑定）' : ''; ?>" disabled>
    </div>
    <div class="form-group">
      <label>新手机号</label>
      <input type="tel" class="form-control" id="sup_new_phone" placeholder="请输入11位手机号" maxlength="11">
    </div>
    <div class="form-group">
      <label>短信验证码</label>
      <div class="input-group">
        <input type="text" class="form-control" id="sup_phone_code" placeholder="请输入验证码" maxlength="6">
        <span class="input-group-btn"><button type="button" class="btn btn-info" id="supSendPhoneCode">获取验证码</button></span>
      </div>
    </div>
    <div class="form-group">
      <label>当前密码（解绑时填写）</label>
      <input type="password" class="form-control" id="sup_pwd_phone" placeholder="解绑手机号需验证登录密码">
    </div>
    <button type="button" class="btn btn-primary btn-block" id="supChangePhone">确认绑定手机号</button>
    <button type="button" class="btn btn-danger btn-block" style="margin-top:10px;" id="supUnbindPhone" <?php if(empty($suprow["phone"])){ ?>disabled title="当前未绑定手机号"<?php } ?>>取消绑定手机号</button>
  </div>
</div>

<script>
(function($){
  function supCountdown(btn,sec){ btn.prop('disabled',true); var left=Math.max(1,parseInt(sec)||60); btn.text(left+'秒后重试'); var t=setInterval(function(){left--;if(left<=0){clearInterval(t);btn.prop('disabled',false).text('获取验证码');}else btn.text(left+'秒后重试');},1000); }
  // 邮箱
  $('#supSendEmailCode').click(function(){
    var btn=$(this), email=$('#sup_new_email').val().trim();
    if(btn.prop('disabled'))return;
    if(!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)){layer.msg('请输入有效的邮箱地址');return;}
    btn.prop('disabled',true).text('发送中...');
    $.ajax({type:'POST',url:'ajax.php?act=sendEmailCode',data:{email:email,scene:'changebind'},dataType:'json',
      success:function(d){var m=d&&d.msg?d.msg:'';if(d&&parseInt(d.code)===0){layer.msg(m||'验证码已发送');supCountdown(btn,60);}else{btn.prop('disabled',false).text('获取验证码');layer.msg(m||'发送失败');}},
      error:function(){btn.prop('disabled',false).text('获取验证码');layer.msg('请求失败');}});
  });
  $('#supChangeEmail').click(function(){
    $.ajax({type:'POST',url:'ajax.php?act=changeEmail',data:{new_email:$('#sup_new_email').val().trim(),new_code:$('#sup_email_code').val().trim(),csrf_token:$('#csrf_token_email').val()},dataType:'json',headers:{'X-Requested-With':'XMLHttpRequest'},
      success:function(d){layer.msg(d.msg);if(d.code==0)setTimeout(function(){location.reload();},1500);}});
  });
  $('#supUnbindEmail').click(function(){
    layer.confirm('确定取消绑定邮箱吗？取消后将无法用邮箱登录/找回。',function(){
      $.ajax({type:'POST',url:'ajax.php?act=unbindEmail',data:{csrf_token:$('#csrf_token_email').val(),password:$('#sup_pwd_email').val()},dataType:'json',headers:{'X-Requested-With':'XMLHttpRequest'},
        success:function(d){layer.msg(d.msg);if(d.code==0)setTimeout(function(){location.reload();},1500);}});
    });
  });
  // 手机
  var supPhoneInterval=<?php echo max(30,intval($conf['sms_code_interval']??60)); ?>;
  $('#supSendPhoneCode').click(function(){
    var btn=$(this), phone=$('#sup_new_phone').val().trim();
    if(btn.prop('disabled'))return;
    if(!/^1[3-9]\d{9}$/.test(phone)){layer.msg('请输入正确的手机号');return;}
    btn.prop('disabled',true).text('发送中...');
    $.ajax({type:'POST',url:'ajax.php?act=sendSmsCode',data:{phone:phone,scene:'changebind'},dataType:'json',
      success:function(d){var m=d&&d.msg?d.msg:'';if(d&&parseInt(d.code)===0){layer.msg(m||'验证码已发送');supCountdown(btn,supPhoneInterval);}else{btn.prop('disabled',false).text('获取验证码');layer.msg(m||'发送失败');}},
      error:function(){btn.prop('disabled',false).text('获取验证码');layer.msg('请求失败');}});
  });
  $('#supChangePhone').click(function(){
    $.ajax({type:'POST',url:'ajax.php?act=changePhone',data:{new_phone:$('#sup_new_phone').val().trim(),sms_code:$('#sup_phone_code').val().trim(),csrf_token:$('#csrf_token_phone').val()},dataType:'json',headers:{'X-Requested-With':'XMLHttpRequest'},
      success:function(d){layer.msg(d.msg);if(d.code==0)setTimeout(function(){location.reload();},1500);}});
  });
  $('#supUnbindPhone').click(function(){
    layer.confirm('确定取消绑定手机号吗？取消后将无法用短信登录/找回。',function(){
      $.ajax({type:'POST',url:'ajax.php?act=unbindPhone',data:{csrf_token:$('#csrf_token_phone').val(),password:$('#sup_pwd_phone').val()},dataType:'json',headers:{'X-Requested-With':'XMLHttpRequest'},
        success:function(d){layer.msg(d.msg);if(d.code==0)setTimeout(function(){location.reload();},1500);}});
    });
  });
})(jQuery);
</script>
<?php 
	if (substr($suprow["user"], 0, 3) == "qq_") {
		?><div class="panel panel-default">
<div class="panel-heading font-bold" style="background-color: #9999CC;color: white;" >登录用户名与密码设置</div>
<div class="panel-body">
<div class="alert alert-info">设置登录用户名与密码之后，就可以使用对接与用户名密码登录了，不会影响到QQ快捷登录</div>
  <form onsubmit="return setpwd()" method="post" role="form" data-ajax>
	<div class="form-group">
	  <label>登录用户名:</label><br/>
	  <input type="text" name="user" placeholder="输入登录用户名" class="form-control" required/><font color="green">登录用户名一经设置无法修改</font>
	</div>
	<div class="form-group">
	  <label>登录密码:</label><br/>
	  <input type="text" name="pwd" placeholder="输入6位以上密码" class="form-control" required/>
	</div>
	<div class="form-group">
	  <input type="submit" name="submit" value="保存" class="btn btn-primary form-control"/>
	</div>	
  </form>
  </div>
</div>
<?php 
	}
} elseif ($mod == "skimg") {
	?><div class="panel panel-default">
<div class="panel-heading font-bold" style="background-color: #9999CC;color: white;" >提现收款图设置</div>
<div class="panel-body"><?php 
	if ($_POST["s"] == 1) {
		if (!checkRefererHost()) {
			exit;
		}
		// 检查文件类型和大小
		$allowed_types = array('image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/bmp');
		$file_type = $_FILES["shoukuan"]["type"];
		$file_ext = strtolower(pathinfo($_FILES["shoukuan"]["name"], PATHINFO_EXTENSION));
		$allowed_exts = array('jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp');
		$max_size = 2 * 1024 * 1024; // 2MB
		
		if (!in_array($file_type, $allowed_types) || !in_array($file_ext, $allowed_exts)) {
			exit("只允许上传JPG、PNG、GIF、WEBP、BMP格式的图片文件！");
		}
		
		if ($_FILES["shoukuan"]["size"] > $max_size) {
			exit("文件大小不能超过2MB！");
		}
		
		// 检查文件是否为真实图片
		$image_info = getimagesize($_FILES["shoukuan"]["tmp_name"]);
		if (!$image_info) {
			exit("请上传真实的图片文件！");
		}
		
		copy($_FILES["shoukuan"]["tmp_name"], ROOT . "assets/img/skimg/sk_sup" . $suprow["sid"] . ".png");
		echo "成功上传文件!<br>（可能需要清空浏览器缓存才能看到效果，按Ctrl+F5即可一键刷新缓存）";
	}
	if (file_exists(ROOT . "assets/img/skimg/sk_sup" . $suprow["sid"] . ".png")) {
		$logo = "../assets/img/skimg/sk_sup" . $suprow["sid"] . ".png";
	} else {
		$logo = "../assets/img/skimg/sk.png";
	}
	echo "<form action=\"uset.php?mod=skimg\" method=\"POST\" enctype=\"multipart/form-data\" data-ajax=\"form\"><label for=\"file\"></label><input type=\"file\" name=\"shoukuan\" id=\"shoukuan\" /><input type=\"hidden\" name=\"s\" value=\"1\" /><br><input type=\"submit\" class=\"btn btn-primary form-control\" value=\"确认上传\" /></form><br>现在的收款图：<br><img src=\"" . $logo . "\" style=\"max-width:30%\">";
	?></div></div><?php 
} elseif ($mod == "notify") {
		// 通知偏好：库存预警阈值 + 各场景三通道自主开关
	if (!class_exists('\\lib\\NotifyCenter', false)) require_once ROOT . 'includes/lib/NotifyCenter.php';
	if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['do_save'])) {
		if (!checkRefererHost()) exit;
		\sup\Enhanced::setWarnThreshold($suprow['sid'], isset($_POST['stock_warn']) ? intval($_POST['stock_warn']) : 0);
		\sup\Enhanced::setWarnInterval($suprow['sid'], isset($_POST['stock_warn_interval']) ? intval($_POST['stock_warn_interval']) : 1440);
		\sup\Enhanced::savePref($suprow['sid'], $_POST);
		exit("<script language='javascript'>layer.alert('设置已保存！',{icon:1},function(){location.href='./uset.php?mod=notify';});</script>");
	}
	$_scenes = \sup\Enhanced::prefScenesForSetting();
	$_curPref = \sup\Enhanced::pref($suprow['sid']);
	$_curWarn = \sup\Enhanced::warnThreshold($suprow['sid']);
	$_curInterval = \sup\Enhanced::warnInterval($suprow['sid']);
	?>
	<style>
	.notify-wrap{overflow-x:auto;-webkit-overflow-scrolling:touch;}
	.notify-tbl{width:100%;min-width:430px;border-collapse:collapse;font-size:14px;}
	.notify-tbl th{background:#f8fafc;color:#475569;font-weight:600;text-align:left;padding:11px 14px;border-bottom:1px solid #e7eaf1;}
	.notify-tbl td{padding:11px 14px;border-bottom:1px solid #eef0f5;}
	.notify-tbl th:first-child,.notify-tbl td:first-child{min-width:150px;white-space:nowrap;}
	.notify-tbl tr:last-child td{border-bottom:none;}
	.notify-tbl .n-name{font-weight:600;color:#1e293b;}
	.notify-tbl .n-desc{font-size:12px;color:#94a3b8;margin-top:2px;white-space:normal;}
	@media (max-width:767px){
	  .notify-tbl{font-size:13px;min-width:352px;}
	  .notify-tbl th,.notify-tbl td{padding:10px 6px;}
	  .notify-tbl th:first-child,.notify-tbl td:first-child{min-width:118px;}
	  .notify-tbl th:not(:first-child),.notify-tbl td:not(:first-child){width:70px;}
	  .notify-tbl .n-desc{font-size:11px;}
	}
	.switch{position:relative;display:inline-block;width:40px;height:22px;}
	.switch input{opacity:0;width:0;height:0;}
	.switch .slider{position:absolute;left:0;top:0;right:0;bottom:0;background:#cbd5e1;border-radius:22px;transition:.2s;cursor:pointer;}
	.switch .slider:before{content:"";position:absolute;width:18px;height:18px;left:2px;top:2px;background:#fff;border-radius:50%;transition:.2s;}
	.switch input:checked + .slider{background:#4f46e5;}
	.switch input:checked + .slider:before{transform:translateX(18px);}
	.warn-set{display:flex;align-items:center;gap:12px;flex-wrap:wrap;background:#fffbeb;border:1px solid #fed7aa;border-radius:10px;padding:14px 16px;margin-bottom:18px;}
	.warn-set input.form-control{width:110px;display:inline-block;}
	</style>
	<div class="panel panel-default">
	<div class="panel-heading font-bold" style="background-color:#9999CC;color:white;">通知偏好设置</div>
	<div class="panel-body">
	  <form action="./uset.php?mod=notify" method="post" data-ajax>
		<input type="hidden" name="do_save" value="1">
		<div class="warn-set">
		  <i class="fa fa-exclamation-triangle" style="color:#ea580c;font-size:18px;"></i>
		  <div style="flex:1;min-width:200px;"><b>库存预警阈值</b><div style="font-size:12px;color:#9a3412;">商品剩余卡密低于该数量时，通过你开启的通道提醒你（0 = 关闭预警）</div></div>
		  <input type="number" min="0" max="99999" name="stock_warn" class="form-control" value="<?php echo intval($_curWarn)?>">
		  <span style="color:#9a3412;font-size:13px;">件</span>
		  <div style="width:100%;margin-top:6px;display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
			<span style="color:#9a3412;font-size:13px;">通知频率：</span>
			<select name="stock_warn_interval" class="form-control" style="width:150px;display:inline-block;">
			  <?php
			  $_intervals = array(0=>'仅通知一次（直到补货恢复）',30=>'每30分钟',60=>'每1小时',180=>'每3小时',360=>'每6小时',720=>'每12小时',1440=>'每天一次',10080=>'每周一次');
			  foreach($_intervals as $_iv=>$_label){ echo '<option value="'.$_iv.'"'.(intval($_curInterval)===$_iv?' selected':'').'>'.$_label.'</option>'; }
			  ?>
			</select>
		  </div>
		</div>
		<div style="font-size:12px;color:#94a3b8;margin-bottom:10px;"><i class="fa fa-lock" style="color:#cbd5e1;"></i> 灰色锁定 = 管理员已在后台关闭该通道，无法自行开启</div>
		<div class="notify-wrap"><table class="notify-tbl">
		  <thead><tr><th>通知场景</th><th style="width:76px;text-align:center;">短信</th><th style="width:76px;text-align:center;">邮件</th><th style="width:76px;text-align:center;">站内信</th></tr></thead>
		  <tbody>
		  <?php foreach($_scenes as $_sc=>$_def){
			$_cfg = isset($_curPref[$_sc]) ? $_curPref[$_sc] : array('sms'=>isset($_def['sms'])?$_def['sms']:0,'mail'=>isset($_def['mail'])?$_def['mail']:0,'msg'=>isset($_def['msg'])?$_def['msg']:0);
		  ?>
			<tr>
			  <td><div class="n-name"><?php echo htmlspecialchars($_def['name'])?></div><div class="n-desc"><?php echo htmlspecialchars($_def['desc'])?></div></td>
			  <?php foreach(array('sms','mail','msg') as $_ch){
				// 后台总开关/场景通道开关决定是否允许供货商自主设置
				$_masterOn = \lib\NotifyCenter::channelEnabled($_sc, $_ch);
				$_on = $_masterOn && !empty($_cfg[$_ch]);
			  ?>
			  <td style="text-align:center;">
				<?php if($_masterOn){ ?>
				<label class="switch"><input type="checkbox" name="<?php echo $_sc?>_<?php echo $_ch?>" value="1" <?php echo $_on?'checked':'';?>><span class="slider"></span></label>
				<?php }else{ ?>
				<span title="管理员已在后台关闭该通知通道，无法自行开启" style="display:inline-block;color:#cbd5e1;font-size:18px;cursor:not-allowed;"><i class="fa fa-lock"></i></span>
				<input type="hidden" name="<?php echo $_sc?>_<?php echo $_ch?>" value="0" data-locked="1">
				<?php } ?>
			  </td>
			  <?php } ?>
			</tr>
		  <?php } ?>
		  </tbody>
		</table></div>
		<div style="margin-top:18px;"><button type="submit" class="btn btn-primary"><i class="fa fa-check"></i> 保存设置</button></div>
	  </form>
	</div>
	</div>
	<?php 
}
?>	</div>
</div>
<?php 
include "./foot.php";
?>
<?php if(!empty($conf['captcha_open'])){?>
<!-- 验证码桥接：发码时弹行为验证码框，验证通过后自动重发（与用户中心一致） -->
<input type="hidden" name="captcha_type" value="<?php echo intval($conf['captcha_open']);?>" />
<input type="hidden" name="appid" value="<?php echo htmlspecialchars($conf['captcha_id']);?>" />
<script>window.__capCaptchaUrl='../ajax.php?act=captcha';</script>
<script src="../assets/js/captcha_bridge.js?ver=<?php echo asset_ver()?>"></script>
<?php }?>
<script src="<?php echo $cdnpublic;?>jquery.qrcode/1.0/jquery.qrcode.min.js"></script>
<?php 
if ($mod == "user") {
	?><script>
var items = $("select[default]");
for (i = 0; i < items.length; i++) {
	$(items[i]).val($(items[i]).attr("default")||0);
}
<?php 
	if ($conf["sup_daifu"] == 1) {
		?>var getopenid = function () {
    var open = layer.open({
        type:1,
        title:'',
        content:'<div class="layui-card-body"><h3 style="text-align:center">请使用微信扫一扫</h3><div><div id="qrcode" style="padding:15px;"></div></div></div>',
        cancel: function(index, layero){ 
            layer.close(open);
            window.clearInterval(cron); 
        },success: function(){ 
			var code_url = '<?php echo $code_url;?>';
			$('#qrcode').qrcode({
				text: code_url,
				width: 230,
				height: 230,
				foreground: "#000000",
				background: "#ffffff",
				typeNumber: -1
			});
        }
    });
    var cron = setInterval(function(){
        $.ajax({
            type: "GET",
            url: '<?php echo $cron_url;?>'+'&r='+Math.random(),
            dataType: "json",
            success: function(data){
                if (data.code) {
                    $("input[name=pay_account]").val(data.data);
                    layer.close(open);
                    window.clearInterval(cron); 
                }
            }
        });
    },3000);
}
$("select[name='pay_type']").change(function(){
	if($(this).val() == 1){
		$("#getopenid").show();
		$("input[name=pay_account]").attr("readOnly","readOnly");
	}else{
		$("#getopenid").hide();
		$("input[name=pay_account]").removeAttr("readOnly");
	}
});
$("select[name='pay_type']").change();
<?php 
	}
	?>
function setpwd(){
	var user = $("input[name='user']").val();
	var pwd = $("input[name='pwd']").val();
	if(user=='' || pwd==''){layer.alert('请确保每项不能为空！');return false;}
	if(user.length<3){
		layer.alert('用户名太短'); return false;
	}else if(user.length>20){
		layer.alert('用户名太长'); return false;
	}else if(pwd.length<6){
		layer.alert('密码不能低于6位'); return false;
	}else if(pwd.length>30){
		layer.alert('密码太长'); return false;
	}
	var ii = layer.load(2, {shade:[0.1,'#fff']});
	$.ajax({
		type : "POST",
		url : "ajax_user.php?act=setpwd",
		data : {user:user, pwd:pwd},
		dataType : 'json',
		success : function(data) {
			layer.close(ii);
			if(data.code == 0){
				layer.alert(data.msg,{
				  closeBtn: 0
				}, function(){
				  window.location.reload();
				});
			}else{
				layer.alert(data.msg, {icon:0});
			}
		} 
	});
	return false;
}
function connect(type){
	var ii = layer.load(2, {shade:[0.1,'#fff']});
	$.ajax({
		type : "POST",
		url : "ajax.php?act=connect",
		data : {type:type},
		dataType : 'json',
		success : function(data) {
			layer.close(ii);
			if(data.code == 0){
				window.location.href = data.url;
			}else{
				layer.alert(data.msg, {icon: 7});
			}
		} 
	});
}
function unbind(type){
	var confirmobj = layer.confirm('解绑后将无法通过QQ一键登录，是否确定解绑？', function () {
	var ii = layer.load(2, {shade:[0.1,'#fff']});
		$.ajax({
			type : "POST",
			url : "ajax.php?act=unbind",
			data : {type:type},
			dataType : 'json',
			success : function(data) {
				layer.close(ii);
				if(data.code == 0){
					layer.alert(data.msg, {icon: 1}, function(){ window.location.reload();});
				}else{
					layer.alert(data.msg, {icon: 0});
				}
			} 
		});
	}, function(){
	  layer.close(confirmobj);
	});
}
</script>
<?php 
}
?></body>
</html>