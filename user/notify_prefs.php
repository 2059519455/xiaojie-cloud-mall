<?php
// 用户通知偏好设置
include("../includes/common.php");
$title = '通知偏好设置';
include './head.php';
if ($islogin2 == 1) {
} else {
    exit("<script language='javascript'>window.location.href='./login.php';</script>");
}
require_once ROOT . 'includes/lib/NotifyCenter.php';
$allScenes = \lib\NotifyCenter::scenes();
// 只展示用户侧场景
$userScenes = array();
foreach ($allScenes as $k => $d) {
    if (isset($d['to']) && $d['to'] === 'user') $userScenes[$k] = $d;
}
$prefs = array();
if (!empty($userrow['notify_prefs'])) {
    $_p = json_decode($userrow['notify_prefs'], true);
    if (is_array($_p)) $prefs = $_p;
}
// 默认：未设置过的场景三通道全开
foreach ($userScenes as $k => $d) {
    if (!isset($prefs[$k])) $prefs[$k] = array('sms'=>1, 'mail'=>1, 'msg'=>1);
}
?>
<div class="wrapper">
  <div class="row">
    <div class="col-sm-12">
      <section class="panel panel-default">
        <header class="panel-heading">
          <i class="fa fa-bell-o"></i> 通知偏好设置
          <span class="pull-right" style="font-weight:normal;color:#999;font-size:12px;">选择你希望接收哪些通知，关闭后对应场景将不再向你发送；<i class="fa fa-lock"></i> 表示管理员已在后台关闭，无法自行开启</span>
        </header>
        <div class="panel-body">
          <div class="table-responsive">
            <table class="table table-striped table-bordered">
              <thead><tr>
                <th style="width:30%">通知场景</th>
                <th class="text-center" style="width:23%">短信</th>
                <th class="text-center" style="width:23%">邮件</th>
                <th class="text-center" style="width:24%">站内信</th>
              </tr></thead>
              <tbody>
              <?php foreach ($userScenes as $k => $d): ?>
                <tr>
                  <td><b><?php echo htmlspecialchars($d['name']); ?></b><br><small style="color:#999"><?php echo htmlspecialchars($d['desc']); ?></small></td>
                  <?php foreach (array('sms','mail','msg') as $ch): 
                    // 后台总开关/场景通道开关决定是否允许用户自主设置
                    $masterOn = \lib\NotifyCenter::channelEnabled($k, $ch);
                    $isOn = $masterOn && !empty($prefs[$k][$ch]);
                  ?>
                  <td class="text-center">
                    <?php if ($masterOn): ?>
                    <label style="margin:0;font-size:18px;cursor:pointer;">
                      <input type="checkbox" class="prefChk" data-scene="<?php echo htmlspecialchars($k); ?>" data-ch="<?php echo $ch; ?>" <?php echo $isOn ? 'checked' : ''; ?>>
                    </label>
                    <?php else: ?>
                    <span class="pref-locked" title="管理员已在后台关闭此通知通道，你无法自行开启" style="display:inline-block;color:#b7bcc6;font-size:18px;line-height:1;cursor:not-allowed;"><i class="fa fa-lock"></i></span>
                    <input type="hidden" class="prefChk" data-scene="<?php echo htmlspecialchars($k); ?>" data-ch="<?php echo $ch; ?>" data-locked="1" value="0">
                    <?php endif; ?>
                  </td>
                  <?php endforeach; ?>
                </tr>
              <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <div style="margin-top:15px;">
            <button type="button" class="btn btn-primary" id="savePrefsBtn" onclick="savePrefs()"><i class="fa fa-save"></i> 保存偏好设置</button>
            <button type="button" class="btn btn-default" onclick="$('.prefChk:not([data-locked="1"])').prop('checked',true)">全部开启</button>
            <button type="button" class="btn btn-default" onclick="$('.prefChk:not([data-locked="1"])').prop('checked',false)">全部关闭</button>
          </div>
        </div>
      </section>
    </div>
  </div>
</div>
<script>
function savePrefs(){
  var prefs = {};
  $('.prefChk').each(function(){
    var s = $(this).data('scene'), c = $(this).data('ch');
    if(!prefs[s]) prefs[s] = {};
    prefs[s][c] = ($(this).data("locked") === 1) ? 0 : (this.checked ? 1 : 0);
  });
  var btn = $('#savePrefsBtn'); btn.prop('disabled',true).html('<i class="fa fa-spinner fa-spin"></i> 保存中...');
  $.ajax({
    url: 'ajax_user.php?act=saveNotifyPrefs', type:'POST', dataType:'json',
    data: {prefs: JSON.stringify(prefs)},
    success: function(res){
      btn.prop('disabled',false).html('<i class="fa fa-save"></i> 保存偏好设置');
      if(res.code===0) layer.msg('偏好设置已保存',{icon:1});
      else layer.msg(res.msg||'保存失败',{icon:5});
    },
    error: function(){ btn.prop('disabled',false).html('<i class="fa fa-save"></i> 保存偏好设置'); layer.msg('请求失败',{icon:5}); }
  });
}
</script>
<?php include './foot.php'; ?>
