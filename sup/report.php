<?php
// 举报供货商（全新）：真实举报表单 + 入库 + QQ查询进度
require __DIR__ . '/bootstrap.php';

use sup\Report;

@header('Content-Type:text/html;charset=UTF-8');
$sid = intval(isset($_GET['sid']) ? $_GET['sid'] : 0);
$tid = intval(isset($_GET['tid']) ? $_GET['tid'] : 0);
$title = '举报供货商';

// 验证码场景：后台设置→验证场景→「供货商举报」开关 + 全局行为验证码类型。
// 与全站共用 captcha_open / captcha_id / captcha_key；未开启行为验证时回落图形验证码。
// 举报上传图片开关（后台「设置 → 供货商相关配置 → 举报上传图片」）
$reportPicOn = isset($conf['sup_report_pic']) ? intval($conf['sup_report_pic']) : 1;

// 登录检测：使用用户中心（会员）登录态，不做供货商登录检测
$userLogged  = (isset($islogin2) && intval($islogin2) === 1 && !empty($userrow) && !empty($userrow['zid']));
$loginUserZid = $userLogged ? intval($userrow['zid']) : 0;

$_cap_type        = isset($conf['captcha_open']) ? intval($conf['captcha_open']) : 0;
$_report_scene_on = isset($conf['captcha_open_report']) && intval($conf['captcha_open_report']) === 1;
$use_behavior     = ($_report_scene_on && $_cap_type >= 1);
$verifycode       = (!$use_behavior && function_exists('imagecreate') && file_exists(__DIR__ . '/code.php')) ? 1 : 0;

$sup = $DB->getRow('SELECT sid,nickname,user FROM pre_supplier WHERE sid=:sid LIMIT 1', array(':sid' => $sid));

$msg = ''; $msgOk = false;
// 提交举报
if (isset($_POST['submit'])) {
    if (!$sup) { $msg = '供货商不存在'; }
    else {
        $uid = $loginUserZid; // 举报人：用户中心（会员）ZID，未登录为 0（游客）
        $reason = trim(strip_tags(daddslashes(isset($_POST['reason']) ? $_POST['reason'] : '')));
        $content = trim(strip_tags(daddslashes(isset($_POST['content']) ? $_POST['content'] : '')));
        $evidence = trim(strip_tags(daddslashes(isset($_POST['evidence']) ? $_POST['evidence'] : '')));
        $qq = trim(daddslashes(isset($_POST['qq']) ? $_POST['qq'] : ''));
        $contact = trim(strip_tags(daddslashes(isset($_POST['contact']) ? $_POST['contact'] : '')));
        $capPass = true;
        if ($use_behavior) {
            // 统一验证码适配层（极验3/4、顶象、VAPTCHA），失败自行输出 JSON 并中断
            try {
                $bkconf = $conf;
                $bkconf['captcha_open_report'] = 1;
                $clientip = isset($clientip) ? $clientip : '';
                \lib\CaptchaVerify::check('report', $bkconf, $uid, $clientip);
            } catch (\Throwable $e) {
                $capPass = false;
                $msg = '安全验证失败，请重试';
            }
        } elseif ($verifycode === 1) {
            $vcode = isset($_POST['vcode']) ? strtolower(trim($_POST['vcode'])) : '';
            if (!$vcode || !isset($_SESSION['vc_code']) || $vcode !== strtolower($_SESSION['vc_code'])) {
                $capPass = false;
                $msg = '验证码错误';
            }
            unset($_SESSION['vc_code']);
        }
        if ($capPass) {
            $res = Report::submit($sid, $tid, $uid, $reason, $content, $evidence, $qq, $contact);
            $msg = $res['msg']; $msgOk = $res['ok'];
        }
    }
}

// QQ查询
$queryList = null; $queryQq = '';
if (isset($_GET['q']) && $_GET['q'] !== '') {
    $queryQq = trim($_GET['q']);
    $queryList = Report::queryByQq($queryQq);
}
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
.wrap{max-width:520px;margin:24px auto;padding:0 12px}
.card{background:#fff;border-radius:14px;box-shadow:0 8px 30px rgba(0,0,0,.06);padding:24px;margin-bottom:16px}
.card h2{font-size:18px;color:#303133;margin:0 0 6px}
.card .sub{font-size:13px;color:#909399;margin-bottom:20px}
.f-label{font-size:14px;color:#606266;margin:14px 0 8px;font-weight:600}
.f-input,.f-select,.f-textarea{width:100%;border:1px solid #dcdfe6;border-radius:8px;padding:10px 12px;font-size:14px;box-sizing:border-box;outline:none}
.f-input:focus,.f-select:focus,.f-textarea:focus{border-color:#409eff}
.f-textarea{min-height:100px;resize:vertical}
.btn-submit{width:100%;height:44px;background:linear-gradient(135deg,#f56c6c,#e64242);color:#fff;border:none;border-radius:8px;font-size:15px;font-weight:600;cursor:pointer;margin-top:20px}
.btn-query{width:100%;height:42px;background:linear-gradient(135deg,#409eff,#337ecc);color:#fff;border:none;border-radius:8px;font-size:14px;font-weight:600;cursor:pointer;margin-top:10px}
.tip{font-size:12px;color:#c0c4cc;margin-top:12px;text-align:center}
.vcode-row{display:flex;gap:8px;align-items:center}
.vcode-row input{flex:1}
.vcode-row img{height:42px;border-radius:6px;cursor:pointer;border:1px solid #dcdfe6}
#captcha{min-height:48px}
#captcha_text{color:#909399;font-size:13px;padding:12px 0}
.msg{padding:10px 14px;border-radius:8px;margin-bottom:14px;font-size:14px}
.msg-ok{background:#f0f9eb;color:#67c23a}
.msg-err{background:#fef0f0;color:#f56c6c}
.res-item{border:1px solid #ebeef5;border-radius:8px;padding:12px;margin-top:10px;font-size:13px;color:#606266}
.res-item .st{float:right;font-weight:600}
.tabs{display:flex;gap:8px;margin-bottom:14px}
.tabs a{flex:1;text-align:center;padding:10px;border-radius:8px;font-size:14px;text-decoration:none;background:#f5f7fa;color:#606266}
.tabs a.on{background:#409eff;color:#fff}
</style>
</head>
<body>
<div class="wrap">
<?php if ($msg !== ''): ?>
  <div class="msg <?php echo $msgOk ? 'msg-ok' : 'msg-err'; ?>"><?php echo htmlspecialchars($msg); ?><?php if ($msgOk) echo ' <a href="report.php?sid='.$sid.'">继续举报</a>'; ?></div>
<?php endif; ?>

  <div class="tabs">
    <a href="report.php?sid=<?php echo $sid; ?><?php echo $tid?'&tid='.$tid:''; ?>" class="<?php echo !isset($_GET['q']) ? 'on' : ''; ?>">提交举报</a>
    <a href="javascript:void(0)" onclick="showQuery()" class="<?php echo isset($_GET['q']) ? 'on' : ''; ?>">查询进度</a>
  </div>

  <div class="card" id="reportForm" style="<?php echo isset($_GET['q']) ? 'display:none' : ''; ?>">
    <h2><i class="fa fa-flag"></i> 举报供货商</h2>
    <?php if ($sup): ?>
    <p class="sub">被举报供货商：<?php echo htmlspecialchars($sup['nickname'] ?: $sup['user']); ?>（ID: <?php echo $sid; ?><?php if ($tid) echo ' · 商品ID: ' . $tid; ?>）</p>
    <?php endif; ?>
    <form method="post" action="" id="submitForm">
      <div class="f-label">举报理由</div>
      <select name="reason" class="f-select" required>
        <option value="">请选择举报理由</option>
        <?php foreach (Report::reasons() as $r) { ?><option value="<?php echo htmlspecialchars($r); ?>"><?php echo htmlspecialchars($r); ?></option><?php } ?>
      </select>
      <div class="f-label">详细描述</div>
      <textarea name="content" class="f-textarea" required placeholder="请描述具体情况（至少5个字），便于我们核实处理"></textarea>
      <div class="f-label">证据图片（选填，可直接上传或填地址）</div>
      <?php if ($reportPicOn === 1): ?>
      <input type="file" id="evfile" accept="image/*" style="display:none" onchange="uploadEv()">
      <div class="vcode-row">
        <input type="text" id="evidence" name="evidence" class="f-input" placeholder="上传后自动填入，或手动填图片地址（多个用英文逗号分隔）">
        <button type="button" class="btn btn-default" onclick="$('#evfile').trigger('click')" style="white-space:nowrap"><i class="fa fa-upload"></i> 上传</button>
      </div>
      <div id="evPreview"></div>
      <?php if (!$userLogged): ?>
        <p class="tip" style="text-align:left;color:#e6a23c;margin-top:6px"><i class="fa fa-exclamation-circle"></i> 上传图片需先登录用户中心，不登录仍可手动填写图片地址。</p>
      <?php endif; ?>
      <?php else: ?>
      <input type="text" id="evidence" name="evidence" class="f-input" placeholder="手动填图片地址（多个用英文逗号分隔）">
      <p class="tip" style="text-align:left;color:#909399;margin-top:6px"><i class="fa fa-info-circle"></i> 当前未开启举报上传图片功能，请手动填写图片地址。</p>
      <?php endif; ?>
      <div class="f-label">您的QQ号 <span style="color:#f56c6c">*</span></div>
      <input type="text" name="qq" class="f-input" placeholder="用于查询举报时的QQ号（5-12位数字）" required pattern="\d{5,12}">
      <div class="f-label">其他联系方式（选填）</div>
      <input type="text" name="contact" class="f-input" placeholder="手机/微信等，便于核实">
      <div class="f-label">安全验证</div>
      <?php if ($use_behavior): ?>
        <div id="captcha"><div id="captcha_text">正在加载安全验证...</div></div>
        <div id="captchaform"></div>
        <input type="hidden" name="captcha_type" value="<?php echo $_cap_type; ?>">
      <?php elseif ($verifycode === 1): ?>
        <div class="vcode-row">
          <input type="text" name="vcode" class="f-input" placeholder="输入右侧验证码" required>
          <img id="vcodeImg" src="./code.php?r=<?php echo time(); ?>" onclick="this.src='./code.php?r='+Math.random();" title="点击更换">
        </div>
      <?php else: ?>
        <div style="color:#909399;font-size:13px">当前未开启验证码</div>
      <?php endif; ?>
      <button type="submit" name="submit" value="1" class="btn-submit">提交举报</button>
    </form>
    <p class="tip">请勿恶意举报，虚假举报将被记录。我们会在 1-3 个工作日内处理。<br>
      <?php if ($userLogged): ?>当前举报人：用户中心会员（ZID: <?php echo $loginUserZid; ?>）
      <?php else: ?>当前未登录用户中心，将以游客身份提交，可填写 QQ 号查询处理进度。<a href="../user/login.php" target="_blank" style="color:#409eff">登录用户中心</a><?php endif; ?>
    </p>
  </div>

  <div class="card" id="queryBox" style="<?php echo !isset($_GET['q']) ? 'display:none' : ''; ?>">
    <h2><i class="fa fa-search"></i> 查询举报进度</h2>
    <p class="sub">输入举报时填写的QQ号，查看处理结果</p>
    <form method="get" action="report.php" onsubmit="return checkQq()">
      <input type="hidden" name="sid" value="<?php echo $sid; ?>">
      <input type="text" name="q" id="qqQuery" class="f-input" placeholder="输入举报时的QQ号" value="<?php echo htmlspecialchars($queryQq); ?>" required pattern="\d{5,12}">
      <button type="submit" class="btn-query">查询</button>
    </form>
    <?php if ($queryList !== null): ?>
      <?php if (empty($queryList)): ?>
        <div class="res-item" style="text-align:center;color:#909399">未查询到该QQ的举报记录</div>
      <?php else: foreach ($queryList as $it): ?>
        <div class="res-item">
          <span class="st" style="color:<?php echo $it['status']==1?'#67c23a':($it['status']==2?'#909399':'#e6a23c'); ?>"><?php echo Report::statusText($it['status']); ?></span>
          <div><b>举报 #<?php echo intval($it['id']); ?></b> · <?php echo htmlspecialchars($it['reason']); ?></div>
          <div style="color:#909399;margin-top:4px">被举报：<?php echo htmlspecialchars(($it['sup_nick'] ?: $it['sup_user']) ?: ('ID'.$it['sid'])); ?> · <?php echo htmlspecialchars($it['addtime']); ?></div>
          <?php if (!empty($it['handle_note'])): ?><div style="margin-top:6px">处理说明：<?php echo nl2br(htmlspecialchars($it['handle_note'])); ?></div><?php endif; ?>
          <?php if (intval($it['reward']) === 1): ?><div style="margin-top:6px;color:#f56c6c"><i class="fa fa-gift"></i> 恭喜！该举报已核实，奖励已发放</div><?php endif; ?>
        </div>
      <?php endforeach; endif; ?>
    <?php endif; ?>
  </div>
</div>
<script src="//lib.baomitu.com/jquery/3.6.0/jquery.min.js"></script>
<script src="//lib.baomitu.com/layer/3.1.1/layer.js"></script>
<script>
function showQuery(){ document.getElementById('reportForm').style.display='none'; document.getElementById('queryBox').style.display=''; }
function checkQq(){ var q=document.getElementById('qqQuery').value; if(!/^\d{5,12}$/.test(q)){ alert('请输入正确的QQ号'); return false; } return true; }
function uploadEv(){
  var f=document.getElementById('evfile').files[0]; if(!f)return;
  var fd=new FormData(); fd.append('do','upload'); fd.append('type','report'); fd.append('file',f);
  var ii=layer.load(2);
  jQuery.ajax({url:'ajax_report.php?act=upload',data:fd,type:'POST',dataType:'json',processData:false,contentType:false,
    success:function(d){ layer.close(ii); if(d.code==0){ var u=d.data.url; var el=document.getElementById('evidence'); var cur=el.value; el.value=cur?cur+','+u:u; document.getElementById('evPreview').innerHTML='<img class="ev-img" src="../'+u+'" style="max-width:100%;max-height:120px;border-radius:6px;margin-top:4px;cursor:pointer" onclick="window.open(\'../'+u+'\')">'; layer.msg('上传成功'); }else layer.alert(d.msg||'上传失败'); },
    error:function(){layer.close(ii);layer.msg('服务器错误');}
  });
}
</script>
<?php if ($use_behavior): ?>
<!-- 举报验证码：统一桥接层 + 初始化，与全站共用 captcha_open 配置 -->
<script src="../assets/js/captcha_bridge.js?ver=<?php echo function_exists('asset_ver') ? asset_ver() : '1'; ?>"></script>
<script>
(function(){
  var capType = <?php echo intval($_cap_type); ?>;
  var capId = <?php echo json_encode(isset($conf['captcha_id']) ? (string)$conf['captcha_id'] : ''); ?>;
  var verified = false;

  if (window.CaptchaBridge && (capType === 1 || capType === 4)) {
    window.CaptchaBridge.init({
      type: capType,
      captchaId: capId,
      captchaUrl: '../ajax.php?act=captcha&t=' + (new Date()).getTime(),
      container: '#captcha',
      product: 'popup',
      onReady: function(){ var t=document.getElementById('captcha_text'); if(t) t.style.display='none'; },
      onSuccess: function(result){
        verified = true;
        var box = document.getElementById('captchaform');
        if (box && window.CaptchaBridge.resultToInputs) box.innerHTML = window.CaptchaBridge.resultToInputs(result);
      }
    });
  } else if (capType === 2 || capType === 3) {
    // 顶象 / VAPTCHA 由各自场景脚本处理，此处无需极验容器
    verified = true;
  }

  var form = document.getElementById('submitForm');
  if (form) {
    form.addEventListener('submit', function(e){
      if ((capType === 1 || capType === 4) && !verified) {
        e.preventDefault();
        if (window.layer) layer.msg('请先完成安全验证'); else alert('请先完成安全验证');
        return false;
      }
    });
  }
})();
</script>
<?php endif; ?>
</body>
</html>
