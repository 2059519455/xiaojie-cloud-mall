<?php
// 小杰云商城后台 · 手动发送短信
include "../includes/common.php";
$title = "手动发送短信";
include "./head.php";
if ($islogin == 1) {
} else {
    exit("<script language='javascript'>window.location.href='./login.php';</script>");
}
adminpermission('set', 2);

require_once ROOT . 'includes/lib/SmsPlugin.php';
require_once ROOT . 'includes/lib/SmsSender.php';

$msg = '';
$err = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['send'])) {
    $phone = trim($_POST['phone'] ?? '');
    $content = trim($_POST['content'] ?? '');
    if (!preg_match('/^1[3-9]\d{9}$/', $phone)) {
        $err = '手机号格式不正确';
    } elseif ($content === '') {
        $err = '短信内容不能为空';
    } else {
        // 手动发送用 test 场景（force 忽略开关），内容用自定义
        $ch = \lib\SmsSender::pickChannel();
        if (!$ch) {
            $err = '没有启用的短信通道，请先在「短信通道」配置并启用';
        } else {
            $cfg = json_decode($ch['config'], true) ?: array();
            $ctx = array('scene' => 'test', 'template_id' => '', 'vars' => array(), 'content' => $content);
            $res = \lib\SmsPlugin::send($ch['plugin'], $cfg, $phone, $content, $ctx);
            $ok = (isset($res['code']) && intval($res['code']) === 0) ? 1 : 0;
            try {
                $DB->insert('sms_log', array(
                    'phone'=>$phone, 'scene'=>'手动发送', 'plugin'=>$ch['plugin'], 'channel_id'=>intval($ch['id']),
                    'template'=>'', 'params'=>'', 'content'=>$content, 'result'=>$ok,
                    'err'=>mb_substr($res['msg']??'',0,480,'utf-8'), 'ip'=>$_SERVER['REMOTE_ADDR']??'', 'addtime'=>date('Y-m-d H:i:s'),
                ));
            } catch (Exception $e) {}
            if ($ok) $msg = '短信发送成功';
            else $err = '发送失败：' . (isset($res['msg']) ? $res['msg'] : '未知错误');
        }
    }
}
?>
<div class="col-xs-12 col-sm-10 col-lg-8 center-block" style="float: none;">
  <?php if ($msg): ?><div class="alert alert-success"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
  <?php if ($err): ?><div class="alert alert-danger"><?php echo htmlspecialchars($err); ?></div><?php endif; ?>
  <div class="block">
    <div class="block-title"><h2><i class="fa fa-paper-plane" style="color:#059669"></i> 手动发送短信</h2></div>
    <form method="post" class="form-horizontal form-bordered">
      <input type="hidden" name="send" value="1">
      <div class="form-group">
        <label class="col-sm-3 control-label">接收手机号</label>
        <div class="col-sm-9"><input type="text" name="phone" class="form-control" value="<?php echo htmlspecialchars($conf['sms_receiver']??''); ?>" placeholder="如 13800138000" required></div>
      </div>
      <div class="form-group">
        <label class="col-sm-3 control-label">短信内容</label>
        <div class="col-sm-9">
          <textarea name="content" class="form-control" rows="5" placeholder="输入短信内容，短信宝建议带【签名】" required></textarea>
          <span class="help-block" style="margin:2px 0 0;color:#999">手动发送忽略场景开关，直接使用当前启用的通道</span>
        </div>
      </div>
      <div class="form-group">
        <div class="col-sm-offset-3 col-sm-9">
          <button type="submit" class="btn btn-primary"><i class="fa fa-paper-plane"></i> 发送短信</button>
          <a href="sms_log.php" class="btn btn-default"><i class="fa fa-list"></i> 发送日志</a>
        </div>
      </div>
    </form>
  </div>
</div>
