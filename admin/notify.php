<?php
// 小杰云商城后台 · 统一通知中心设置（短信 / 邮件 / 站内信 全部集中于此）
// 一个页面配置所有通道与场景，旧的分散配置页已从菜单移除。
include "../includes/common.php";

require_once ROOT . 'includes/lib/NotifyCenter.php';
$scenes = \lib\NotifyCenter::scenes();

// 保存全部通知设置，返回提示文案
// 抽成函数供「AJAX 异步保存」与「普通表单提交」两条路径复用
function save_notify_settings($scenes)
{
    global $CACHE;
    // —— 总开关 ——
    saveSetting('notify_enable', isset($_POST['notify_enable']) ? 1 : 0);
    // —— 短信 ——
    saveSetting('sms_enable', isset($_POST['sms_enable']) ? 1 : 0);
    saveSetting('sms_receiver', trim($_POST['sms_receiver'] ?? ''));
    saveSetting('sms_login_open', isset($_POST['sms_login_open']) ? 1 : 0);
    saveSetting('sms_reg_open', isset($_POST['sms_reg_open']) ? 1 : 0);
    // 供货商短信登录/注册（与用户中心分离）
    saveSetting('sup_sms_login_open', isset($_POST['sup_sms_login_open']) ? 1 : 0);
    saveSetting('sup_sms_reg_open', isset($_POST['sup_sms_reg_open']) ? 1 : 0);
    saveSetting('sms_code_interval', max(30, intval($_POST['sms_code_interval'] ?? 60)));
    saveSetting('sms_code_expire', max(60, intval($_POST['sms_code_expire'] ?? 300)));
    saveSetting('sms_code_day_limit', max(1, intval($_POST['sms_code_day_limit'] ?? 10)));
    // —— 邮件（原 mail.php 的全部核心配置，整合至此）——
    $mailFields = array('message_type','message_duijie','message_buy','message_workorder','mail_recv',
        'email_reg_open','email_login_open','sup_email_reg_open','sup_email_login_open',
        'mail_smtp','mail_port','mail_name','mail_pwd','mail_cloud','mail_name2','mail_apiuser','mail_apikey');
    foreach ($mailFields as $f) {
        saveSetting($f, daddslashes(trim($_POST[$f] ?? '')));
    }
    // 独立开关（checkbox）：微信通知、邮件打开追踪
    saveSetting('message_wechat', isset($_POST['message_wechat']) ? 1 : 0);
    saveSetting('mail_track_open', isset($_POST['mail_track_open']) ? 1 : 0);
    if (!isset($_POST['mail_port']) || trim($_POST['mail_port']) === '') saveSetting('mail_port', '465');
    // —— 场景 × 通道 ——
    foreach ($scenes as $scene => $def) {
        foreach (array('sms', 'mail', 'msg') as $ch) {
            $v = isset($_POST['n_' . $scene . '_' . $ch]) ? 1 : 0;
            // 站内信锁定场景：无论是否勾选，一律强制关闭（防止后台误开）
            if ($ch === 'msg' && \lib\NotifyCenter::msgChannelLocked($scene)) $v = 0;
            saveSetting('notify_' . $scene . '_' . $ch, $v);
        }
    }
    $CACHE->update();
    return '通知中心设置已保存（短信 / 邮件 / 站内信）';
}

// AJAX 异步保存：必须在 head.php 输出任何 HTML 之前处理，保证 JSON 纯净
if ($_SERVER['REQUEST_METHOD'] == 'POST' && !empty($_POST['ajax'])) {
    @header('Content-Type: application/json; charset=UTF-8');
    if ($islogin != 1) {
        echo json_encode(array('code' => 1, 'msg' => '登录已过期，请重新登录'));
        exit;
    }
    adminpermission('set', 2);
    try {
        $m = save_notify_settings($scenes);
        echo json_encode(array('code' => 0, 'msg' => $m));
    } catch (Exception $e) {
        echo json_encode(array('code' => 1, 'msg' => '保存失败：' . $e->getMessage()));
    }
    exit;
}

$title = "通知中心";
include "./head.php";
if ($islogin == 1) {
} else {
    exit("<script language='javascript'>window.location.href='./login.php';</script>");
}
adminpermission('set', 2);

$msg = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save'])) {
    $msg = save_notify_settings($scenes);
}

function sel($name, $cur, $options)
{
    $h = '<select class="form-control" name="' . $name . '">';
    foreach ($options as $v => $label) {
        $h .= '<option value="' . $v . '"' . (strval($cur) === strval($v) ? ' selected' : '') . '>' . htmlspecialchars($label) . '</option>';
    }
    return $h . '</select>';
}
$yn = array('0' => '关闭', '1' => '开启');
?>
<style>
/* 统一通知中心 · 三端响应式（手机 / 平板 */
.nc-wrap{float:none;max-width:1080px;margin:0 auto;padding:0;}
.nc-section{padding:12px 16px;font-weight:600;border-left:4px solid #f59e0b;background:#f8f9fa;margin:15px 0 8px;border-radius:0 4px 4px 0;}
.nc-section.sms{border-left-color:#0ea5e9;}
.nc-section.mail{border-left-color:#059669;}
.nc-section.matrix{border-left-color:#7c3aed;}
.nc-grid{display:flex;flex-wrap:wrap;gap:6px 18px;align-items:center;}
.nc-grid label{display:inline-flex;align-items:center;gap:5px;margin:0;font-weight:400;}
.nc-grid .form-control{width:auto;display:inline-block;}
.nc-tip{display:block;color:#999;font-size:12px;margin-top:4px;}
.nc-table{font-size:13px;}
.nc-table th,.nc-table td{white-space:nowrap;}
.nc-table .nc-desc{white-space:normal;min-width:200px;}
.nc-save-wrap{padding:15px 0 4px;}
@media (max-width: 767px){
  .nc-wrap{padding:0 4px;}
  .nc-section{padding:10px 12px;font-size:14px;}
  .nc-grid{gap:10px;}
  .nc-grid .form-control{width:100%;}
  .form-horizontal .control-label{text-align:left;padding-bottom:4px;}
  .nc-table>thead>tr>th,.nc-table>tbody>tr>td{padding:8px 6px;font-size:12px;}
  .nc-save-wrap .btn{width:100%;font-size:15px;min-height:42px;}
}
@media (min-width: 768px) and (max-width: 991px){
  .nc-grid .form-control{width:160px;}
}
</style>
<div class="col-xs-12 nc-wrap">
  <?php if ($msg): ?><div class="alert alert-success"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
  <div class="block">
    <div class="block-title"><h2><i class="fa fa-bell" style="color:#f59e0b"></i> 统一通知中心</h2>
    </div>
    <form method="post" class="form-horizontal form-bordered" id="notifyForm" data-no-ajax>
      <input type="hidden" name="save" value="1">

      <div class="nc-section"><i class="fa fa-toggle-on" style="color:#f59e0b"></i> 总开关</div>
      <div class="form-group">
        <label class="col-sm-3 control-label">通知中心</label>
        <div class="col-sm-9">
          <label class="checkbox-inline"><input type="checkbox" name="notify_enable" value="1" <?php echo !array_key_exists('notify_enable', $conf) || !empty($conf['notify_enable']) ? 'checked' : ''; ?>> 启用统一通知中心（关闭后所有场景的全部通道都不再发送）</label>
        </div>
      </div>

      <!-- 短信 -->
      <div class="nc-section sms"><i class="fa fa-commenting-o" style="color:#0ea5e9"></i> 短信配置</div>
      <div class="form-group">
        <label class="col-sm-3 control-label">短信通道</label>
        <div class="col-sm-9"><label class="checkbox-inline"><input type="checkbox" name="sms_enable" value="1" <?php echo !empty($conf['sms_enable']) ? 'checked' : ''; ?>> 启用短信发送</label></div>
      </div>
      <div class="form-group">
        <label class="col-sm-3 control-label">管理员接收号码</label>
        <div class="col-sm-9"><input type="text" name="sms_receiver" class="form-control" value="<?php echo htmlspecialchars($conf['sms_receiver'] ?? ''); ?>" placeholder="如 13800138000"><span class="nc-tip">工单/订单/支付告警等发到此号码</span></div>
      </div>
      <div class="form-group">
        <label class="col-sm-3 control-label">用户中心 · 短信登录/注册</label>
        <div class="col-sm-9 nc-grid">
          <label><input type="checkbox" name="sms_login_open" value="1" <?php echo !empty($conf['sms_login_open']) ? 'checked' : ''; ?>> 开启短信验证码登录</label>
          <label><input type="checkbox" name="sms_reg_open" value="1" <?php echo !empty($conf['sms_reg_open']) ? 'checked' : ''; ?>> 开启短信验证码注册</label>
        </div>
      </div>
      <div class="form-group">
        <label class="col-sm-3 control-label">供货商 · 短信登录/注册</label>
        <div class="col-sm-9 nc-grid">
          <label><input type="checkbox" name="sup_sms_login_open" value="1" <?php echo !empty($conf['sup_sms_login_open']) ? 'checked' : ''; ?>> 开启供货商短信登录</label>
          <label><input type="checkbox" name="sup_sms_reg_open" value="1" <?php echo !empty($conf['sup_sms_reg_open']) ? 'checked' : ''; ?>> 开启供货商短信注册（必填验证码）</label>
        </div>
      </div>
      <div class="form-group">
        <label class="col-sm-3 control-label">验证码频率</label>
        <div class="col-sm-9"><div class="nc-grid">
          <label>间隔 <input type="number" name="sms_code_interval" class="form-control input-sm" style="width:80px" value="<?php echo intval($conf['sms_code_interval'] ?? 60); ?>"> 秒</label>
          <label>有效 <input type="number" name="sms_code_expire" class="form-control input-sm" style="width:80px" value="<?php echo intval($conf['sms_code_expire'] ?? 300); ?>"> 秒</label>
          <label>每日上限 <input type="number" name="sms_code_day_limit" class="form-control input-sm" style="width:80px" value="<?php echo intval($conf['sms_code_day_limit'] ?? 10); ?>"> 次</label>
        </div><span class="nc-tip">间隔内重复点击会被拦截，前端按钮同步倒计时</span></div>
      </div>

      <!-- 邮件 -->
      <div class="nc-section mail"><i class="fa fa-envelope-o" style="color:#059669"></i> 邮件配置</div>
      <div class="form-group">
        <label class="col-sm-3 control-label">发信模式</label>
        <div class="col-sm-9"><?php echo sel('mail_cloud', $conf['mail_cloud'] ?? 0, array('0'=>'SMTP发信（推荐）','1'=>'Sendcloud','2'=>'阿里云邮件推送')); ?></div>
      </div>
      <div class="form-group">
        <label class="col-sm-3 control-label">SMTP服务器 / 端口</label>
        <div class="col-sm-9"><div class="nc-grid">
          <input type="text" name="mail_smtp" class="form-control" style="width:200px" value="<?php echo htmlspecialchars($conf['mail_smtp'] ?? ''); ?>" placeholder="smtp.qq.com">
          <input type="number" name="mail_port" class="form-control" style="width:100px" value="<?php echo htmlspecialchars($conf['mail_port'] ?? '465'); ?>" placeholder="465">
        </div></div>
      </div>
      <div class="form-group">
        <label class="col-sm-3 control-label">发信邮箱 / 授权码</label>
        <div class="col-sm-9"><div class="nc-grid">
          <input type="text" name="mail_name" class="form-control" style="width:200px" value="<?php echo htmlspecialchars($conf['mail_name'] ?? ''); ?>" placeholder="yourname@qq.com">
          <input type="text" name="mail_pwd" class="form-control" style="width:200px" value="<?php echo htmlspecialchars($conf['mail_pwd'] ?? ''); ?>" placeholder="密码/授权码">
        </div></div>
      </div>
      <div class="form-group">
        <label class="col-sm-3 control-label">发件人显示名称</label>
        <div class="col-sm-9"><input type="text" name="mail_name2" class="form-control" value="<?php echo htmlspecialchars($conf['mail_name2'] ?? ($conf['sitename'] ?? '系统通知')); ?>"></div>
      </div>
      <div class="form-group">
        <label class="col-sm-3 control-label">云API User / Key</label>
        <div class="col-sm-9"><div class="nc-grid">
          <input type="text" name="mail_apiuser" class="form-control" style="width:200px" value="<?php echo htmlspecialchars($conf['mail_apiuser'] ?? ''); ?>" placeholder="API User / AccessKey ID">
          <input type="text" name="mail_apikey" class="form-control" style="width:200px" value="<?php echo htmlspecialchars($conf['mail_apikey'] ?? ''); ?>" placeholder="API Key / AccessKey Secret">
        </div><span class="nc-tip">仅 Sendcloud / 阿里云邮件推送需要</span></div>
      </div>
      <div class="form-group">
        <label class="col-sm-3 control-label">管理员接收邮箱</label>
        <div class="col-sm-9"><input type="text" name="mail_recv" class="form-control" value="<?php echo htmlspecialchars($conf['mail_recv'] ?? ''); ?>" placeholder="留空则用发信邮箱账号"></div>
      </div>
      <div class="form-group">
        <label class="col-sm-3 control-label">用户中心 · 邮箱注册/登录</label>
        <div class="col-sm-9 nc-grid">
          <label>注册 <?php echo sel('email_reg_open', $conf['email_reg_open'] ?? 0, $yn); ?></label>
          <label>登录 <?php echo sel('email_login_open', $conf['email_login_open'] ?? 0, $yn); ?></label>
        </div>
      </div>
      <div class="form-group">
        <label class="col-sm-3 control-label">供货商 · 邮箱注册/登录</label>
        <div class="col-sm-9 nc-grid">
          <label>注册 <?php echo sel('sup_email_reg_open', $conf['sup_email_reg_open'] ?? 0, $yn); ?></label>
          <label>登录 <?php echo sel('sup_email_login_open', $conf['sup_email_login_open'] ?? 0, $yn); ?></label>
        </div>
        <div class="col-sm-9"><span class="nc-tip">开启注册后，供货商注册必须填写邮箱并通过邮箱验证码验证；开启登录后在供货商登录页显示邮箱登录。</span></div>
      </div>
      <div class="form-group">
        <label class="col-sm-3 control-label">独立通知开关</label>
        <div class="col-sm-9">
          <label class="checkbox-inline"><input type="checkbox" name="message_wechat" value="1" <?php echo !empty($conf['message_wechat']) ? 'checked' : ''; ?>> 启用微信通知（与邮件可同时开启，不再互斥）</label>
          <label class="checkbox-inline"><input type="checkbox" name="mail_track_open" value="1" <?php echo !empty($conf['mail_track_open']) ? 'checked' : ''; ?>> 邮件打开追踪</label>
          <span class="nc-tip">微信通知默认按旧配置（提醒方式为微信时开启）；勾选后强制开启。邮件始终按邮件场景开关发送。</span>
        </div>
      </div>
      <div class="form-group">
        <label class="col-sm-3 control-label">默认提醒方式</label>
        <div class="col-sm-9"><?php echo sel('message_type', $conf['message_type'] ?? 0, array('0'=>'邮件通知','1'=>'微信通知')); ?></div>
      </div>
      <div class="form-group">
        <label class="col-sm-3 control-label">业务提醒开关</label>
        <div class="col-sm-9 nc-grid">
          <label>下单失败 <?php echo sel('message_duijie', $conf['message_duijie'] ?? 0, $yn); ?></label>
          <label>商品下单 <?php echo sel('message_buy', $conf['message_buy'] ?? 0, array('0'=>'关闭','1'=>'全部商品','2'=>'仅付费商品')); ?></label>
          <label>新工单 <?php echo sel('message_workorder', $conf['message_workorder'] ?? 0, $yn); ?></label>
        </div>
      </div>

      <!-- 场景矩阵 -->
      <div class="nc-section matrix"><i class="fa fa-th-list" style="color:#7c3aed"></i> 场景 × 通道开关矩阵</div>
      <div style="padding:0 12px">
        <div class="table-responsive">
        <table class="table table-striped table-bordered nc-table">
          <thead><tr><th style="width:120px">业务场景</th><th style="width:64px;text-align:center">短信</th><th style="width:64px;text-align:center">邮件</th><th style="width:64px;text-align:center">站内信</th><th>说明</th></tr></thead>
          <tbody>
          <?php foreach ($scenes as $scene => $def): ?>
            <tr>
              <td><b><?php echo htmlspecialchars($def['name']); ?></b><br><code style="font-size:11px"><?php echo $scene; ?></code></td>
              <?php foreach (array('sms','mail','msg') as $ch):
                $key = 'notify_' . $scene . '_' . $ch;
                if (array_key_exists($key, $conf)) $on = !empty($conf[$key]); else $on = !empty($def[$ch]);
              ?>
              <?php if ($ch === 'msg' && \lib\NotifyCenter::msgChannelLocked($scene)): ?>
              <td style="text-align:center" title="该场景站内信已按系统策略锁定，不可开启"><input type="checkbox" disabled checked><input type="hidden" name="n_<?php echo $scene; ?>_msg" value="0"><span class="text-muted" style="font-size:10px">锁</span></td>
              <?php else: ?>
              <td style="text-align:center"><input type="checkbox" name="n_<?php echo $scene; ?>_<?php echo $ch; ?>" value="1" <?php echo $on ? 'checked' : ''; ?>></td>
              <?php endif; ?>
              <?php endforeach; ?>
              <td class="nc-desc" style="color:#666"><?php echo htmlspecialchars($def['desc']); ?> <span class="label label-default" style="font-size:10px"><?php $to=$def['to']; echo $to=='admin'?'管理员':($to=='supplier'?'供货商':'用户'); ?></span></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        </div>
        <p class="text-muted" style="font-size:12px">未单独保存过的场景使用系统默认开关。短信还受“短信总开关”和“短信通道”状态约束；邮件受上方发信配置约束。</p>
      </div>

      <div class="form-group nc-save-wrap">
        <div class="col-xs-12 col-sm-offset-3 col-sm-9">
          <button type="submit" class="btn btn-primary btn-lg" id="notifySaveBtn"><i class="fa fa-save"></i> 保存全部通知设置</button>
        </div>
      </div>
    </form>
  </div>
</div>

<script>

// 统一通知中心：AJAX 异步保存 + layer 提示，成功后局部刷新状态，不整页跳转
$(function () {
  $('#notifyForm').on('submit', function (e) {
    e.preventDefault();
    var $btn = $('#notifySaveBtn');
    if ($btn.prop('disabled')) return false;
    $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> 保存中...');
    $.ajax({
      url: location.href,
      type: 'POST',
      data: $(this).serialize() + '&ajax=1',
      dataType: 'json',
      success: function (res) {
        if (res && res.code == 0) {
          layer.msg(res.msg || '保存成功', {icon: 1, time: 2200});
          // 局部刷新：重新读取已保存的总开关状态，保证显示与库一致
          refreshNotifyStatus();
        } else {
          layer.msg((res && res.msg) || '保存失败', {icon: 2, time: 3000});
        }
      },
      error: function () {
        layer.msg('网络异常，保存失败', {icon: 2, time: 3000});
      },
      complete: function () {
        $btn.prop('disabled', false).html('<i class="fa fa-save"></i> 保存全部通知设置');
      }
    });
    return false;
  });

  // 保存成功后向 ajax 拉取已保存的开关值，回填到表单（局部刷新，不整页跳转）
  function refreshNotifyStatus() {
    $.ajax({
      url: 'ajax.php?act=notify_status',
      type: 'GET',
      dataType: 'json',
      success: function (r) {
        if (!r || r.code != 0 || !r.data) return;
        var d = r.data;
        $('#notifyForm [name]').each(function () {
          var n = $(this).attr('name');
          if (!n || !(n in d)) return;
          if ($(this).attr('type') === 'checkbox') $(this).prop('checked', !!d[n]);
          else $(this).val(d[n]);
        });
      }
    });
  }
});
</script>
</body>
</html>
