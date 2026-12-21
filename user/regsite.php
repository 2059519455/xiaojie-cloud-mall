<?php
// 自助开通分站 —— 采用与注册/登录一致的自研 UI
$is_defend=true;
include("../includes/common.php");
if($islogin2==1 && $userrow['power']>0){
	@header('Content-Type: text/html; charset=UTF-8');
	exit("<script language='javascript'>alert('您已开通过分站！');window.location.href='./';</script>");
}elseif($conf['fenzhan_buy']==0){
	@header('Content-Type: text/html; charset=UTF-8');
	exit("<script language='javascript'>alert('当前站点未开启自助开通分站功能！');window.location.href='./';</script>");
}

if($is_fenzhan == true && $siterow['power']==2){
	if($siterow['ktfz_price']>0)$conf['fenzhan_price']=$siterow['ktfz_price'];
	if($conf['fenzhan_cost2']<=0)$conf['fenzhan_cost2']=$conf['fenzhan_price2'];
	if($siterow['ktfz_price2']>0 && $siterow['ktfz_price2']>=$conf['fenzhan_cost2'])$conf['fenzhan_price2']=$siterow['ktfz_price2'];
}
$title='自助开通分站';

$addsalt=md5(mt_rand(0,999).time());
$_SESSION['addsalt']=$addsalt;
$x = new \lib\hieroglyphy();
$addsalt_js = $x->hieroglyphyString($addsalt);

// CDN 路径（与 reg.php / login.php 保持一致）
if($conf['cdnpublic']==1){
	$cdnpublic = '//lib.baomitu.com/';
}elseif($conf['cdnpublic']==2){
	$cdnpublic = 'https://cdn.bootcdn.net/ajax/libs/';
}elseif($conf['cdnpublic']==4){
	$cdnpublic = '//s1.pstatp.com/cdn/expire-1-M/';
}else{
	$cdnpublic = '//lib.baomitu.com/';
}

$kind = isset($_GET['kind'])?$_GET['kind']:0;

if($is_fenzhan == true && $siterow['power']==2 && !empty($siterow['ktfz_domain'])){
	$domains=explode(',',$siterow['ktfz_domain']);
}else{
	$domains=explode(',',$conf['fenzhan_domain']);
}
$select='';
foreach($domains as $domain){
	$select.='<option value="'.htmlspecialchars($domain).'">'.htmlspecialchars($domain).'</option>';
}
if(empty($select))showmsg('请先到后台分站设置，填写可选分站域名',3);

// 版本介绍表内容（原 modal 数据，改为 layer 承载）
$versionRows = array(
	array('专属商城平台', 1, 1),
	array('专属网站域名', 1, 1),
	array('赚取用户提成', 1, 1),
	array('赚取下级分站提成', 0, 1),
	array('设置商品价格', 1, 1),
	array('设置下级分站商品价格', 0, 1),
	array('搭建下级分站', 0, 1),
);
$versionHtml = '<div style="font-size:14px;line-height:1.6"><table style="width:100%;border-collapse:collapse">'
	. '<thead><tr style="background:#f5f5f5"><th style="padding:8px;text-align:left">功能</th><th style="padding:8px;text-align:center">普及版</th><th style="padding:8px;text-align:center">专业版</th></tr></thead><tbody>';
foreach($versionRows as $r){
	$y = $r[1] ? '<span style="color:#16a34a;font-weight:bold">✓</span>' : '<span style="color:#dc2626;font-weight:bold">✕</span>';
	$z = $r[2] ? '<span style="color:#16a34a;font-weight:bold">✓</span>' : '<span style="color:#dc2626;font-weight:bold">✕</span>';
	$versionHtml .= '<tr style="border-bottom:1px solid #eee"><td style="padding:8px">'.$r[0].'</td><td style="padding:8px;text-align:center">'.$y.'</td><td style="padding:8px;text-align:center">'.$z.'</td></tr>';
}
$versionHtml .= '</tbody></table></div>';
$introHtml = '<div style="font-size:14px;line-height:1.8">'
	. '<p><b>1. 分站是怎么获取收益的？</b><br>你只需把分站域名发给用户下单，下单付款成功后账户即增加你所赚差价，销售价格可自行设置。</p>'
	. '<p><b>2. 赚到的钱在哪里？如何获得？</b><br>分站后台有完整消费明细和余额，满 '.htmlspecialchars($conf['tixian_min']).' 元可提现到QQ钱包、微信或支付宝。</p>'
	. '<p><b>3. 需要自己供货吗？</b><br>所有商品由主站提供，无需担心货源，订单由我们处理；缺少商品可联系主站客服添加。</p>'
	. '<p><b>4. 可以自己上架商品/修改售价吗？</b><br>所有分站不支持自行上架商品，但可修改销售价格。</p>'
	. '<p><b>5. 为什么选择我们？</b><br>专业商城系统，商品齐全、货源稳定、价格低廉、售后保障，实体工作室运营，精挑细选全网高性价比货源。</p>'
	. '</div>';
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo $title;?></title>
<link rel="stylesheet" href="../assets/css/login-new.css?ver=<?php echo asset_ver() ?>">
<style>
.login-page .field select{width:100%;height:48px;padding:0 16px;border:1px solid #e5e7eb;border-radius:8px;font-size:15px;outline:none;transition:border-color .2s;background:#fff;color:#111;}
.login-page .field select:focus{border-color:#111;}
.login-page .field .field-inline{display:flex;gap:10px;}
.login-page .field .field-inline input,.login-page .field .field-inline select{flex:1;min-width:0;}
.login-page .field .rand-btn{white-space:nowrap;padding:0 16px;background:#f5f5f5;color:#111;border:1px solid #e5e7eb;border-radius:8px;cursor:pointer;font-size:14px;}
.login-page .field .rand-btn:hover{background:#ececec;}
.login-page .field small{display:block;margin-top:6px;color:#9ca3af;font-size:12px;line-height:1.5;}
.login-page .link-btn{display:inline-block;background:none;border:none;color:#3482FF;cursor:pointer;font-size:14px;padding:0;}
.login-page .link-btn:hover{text-decoration:underline;}
.info-btns{display:flex;gap:10px;margin-bottom:22px;}
.info-btns button{flex:1;padding:10px;background:#f5f5f5;color:#111;border:1px solid #e5e7eb;border-radius:8px;cursor:pointer;font-size:14px;transition:all .2s;}
.info-btns button:hover{background:#111;color:#fff;border-color:#111;}
</style>
</head>
<body class="login-page">
<div class="page">
    <div class="left">
        <div class="characters-wrap">
            <div class="characters" id="characters">
                <div class="char char-purple" id="purple">
                    <div class="eyes-wrap" id="purple-eyes">
                        <div class="eyeball" id="purple-eye-l" style="width: 18px; height: 18px"><div class="pupil" style="width: 7px; height: 7px"></div></div>
                        <div class="eyeball" id="purple-eye-r" style="width: 18px; height: 18px"><div class="pupil" style="width: 7px; height: 7px"></div></div>
                    </div>
                </div>
                <div class="char char-black" id="black">
                    <div class="eyes-wrap" id="black-eyes">
                        <div class="eyeball" id="black-eye-l" style="width: 16px; height: 16px"><div class="pupil" style="width: 6px; height: 6px"></div></div>
                        <div class="eyeball" id="black-eye-r" style="width: 16px; height: 16px"><div class="pupil" style="width: 6px; height: 6px"></div></div>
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
                <h1>自助开通分站</h1>
                <p>拥有属于您的专属商城平台</p>
            </div>
            <div class="info-btns">
                <button type="button" onclick="showIntro('version')">分站版本介绍</button>
                <button type="button" onclick="showIntro('about')">分站详细介绍</button>
            </div>
            <form id="regsiteForm">
                <input type="hidden" name="captcha_type" value="<?php echo intval($conf['captcha_open']);?>">
                <?php if(intval($conf['captcha_open'])>=2){?><input type="hidden" name="appid" value="<?php echo htmlspecialchars($conf['captcha_id']);?>"><?php }?>
                <input type="hidden" name="invitecode" value="">
                <div class="field">
                    <label for="kind">分站版本</label>
                    <select name="kind" id="kind">
                        <option value="1" <?php if($kind==0){?>selected<?php }?>>普及版（<?php echo $conf['fenzhan_price']?>元）</option>
                        <option value="2" <?php if($kind==1){?>selected<?php }?>>专业版（<?php echo $conf['fenzhan_price2']?>元）</option>
                    </select>
                    <?php if($conf['fenzhan_regalert']){?><small>专业版可无限免费搭建下级网站，下级下单您还有提成，商品更便宜、利润更多！</small><?php }?>
                </div>
                <div class="field">
                    <label for="qz">二级域名</label>
                    <div class="field-inline">
                        <input type="text" id="qz" name="qz" onkeyup="value=value.replace(/[^\w\.\/]/ig,'')" required data-parsley-length="[2,8]" placeholder="输入你想要的前缀">
                        <?php if($conf['fenzhan_regrand']){?><button type="button" class="rand-btn" onclick="$('input[name=\'qz\']').val(Math.random().toString(36).substr(6))">随机</button><?php }?>
                    </div>
                    <select name="domain" id="domain" style="margin-top:10px;"><?php echo $select?></select>
                    <?php if($conf['fenzhan_regalert']){?><small>可用字母、数字，建议2-5字，不能有标点符号（越简短越便于推广）！</small><?php }?>
                </div>
                <?php if(!$islogin2){?>
                <div class="field">
                    <label for="user">管理账号</label>
                    <input type="text" id="user" name="user" required placeholder="请输入登录用户名">
                    <?php if($conf['fenzhan_regalert']){?><small>建议填写您的QQ号，方便记住！</small><?php }?>
                </div>
                <div class="field">
                    <label for="pwd">管理密码</label>
                    <input type="password" id="pwd" name="pwd" required placeholder="请输入6位以上密码">
                    <?php if($conf['fenzhan_regalert']){?><small>可使用字母或数字，密码不能低于6位！</small><?php }?>
                </div>
                <div class="field">
                    <label for="qq">绑定QQ</label>
                    <input type="number" id="qq" name="qq" required data-parsley-length="[5,10]" placeholder="请输入你的QQ号">
                    <?php if($conf['fenzhan_regalert']){?><small>输入您的QQ号，方便联系和找回密码！</small><?php }?>
                </div>
                <?php }?>
                <div class="field">
                    <label for="name">网站名称</label>
                    <input type="text" id="name" name="name" required data-parsley-length="[2,10]" placeholder="请输入网站名称">
                    <?php if($conf['fenzhan_regalert']){?><small>例如：XX业务网、XX百货商城，自定义你想要的名字！</small><?php }?>
                </div>
                <button type="button" id="submit_buy" class="hover-btn">
                    <span class="label">点此立即拥有分站</span>
                    <div class="overlay">
                        <span>点此立即拥有分站</span>
                        <svg class="arrow-icon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"></path>
                        </svg>
                    </div>
                </button>
            </form>
        </div>
    </div>
</div>

<script src="<?php echo $cdnpublic?>jquery/1.12.4/jquery.min.js"></script>
<script src="<?php echo $cdnpublic?>layer/2.3/layer.js"></script>
<script>
var hashsalt=<?php echo $addsalt_js?>;
var __versionHtml=<?php echo json_encode($versionHtml, JSON_UNESCAPED_UNICODE)?>;
var __introHtml=<?php echo json_encode($introHtml, JSON_UNESCAPED_UNICODE)?>;
function showIntro(type){
    // 弹窗宽度自适应：PC 最大 560px，移动端不超出屏幕（左右各留 12px）
    var vw = document.documentElement.clientWidth || window.innerWidth || 375;
    var w = Math.min(560, Math.max(280, vw - 24));
    layer.open({
        type: 1,
        title: type==='version' ? '版本介绍' : '详细介绍',
        area: [w + 'px', '70%'],
        skin: 'layui-layer-rim',
        content: '<div style="padding:18px;max-height:100%;overflow:auto;background:#fff;">' + (type==='version' ? __versionHtml : __introHtml) + '</div>'
    });
}
</script>
<script src="../assets/js/regsite.js?ver=<?php echo asset_ver() ?>"></script>
<script src="../assets/js/login-new.js?ver=<?php echo asset_ver() ?>"></script>
</body>
</html>
