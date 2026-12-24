<?php
// 小杰云商城后台 · 支付插件管理（对齐彩虹易支付插件机制）
// 上传 / 安装 / 卸载 / 查看，操作走 AJAX + layer
include "../includes/common.php";
$title = "支付插件";
include "./head.php";
if ($islogin == 1) {
} else {
    exit("<script language='javascript'>window.location.href='./login.php';</script>");
}

require_once ROOT . 'includes/paycompat.php';
require_once ROOT . 'includes/lib/PayPlugin.php';
require_once ROOT . 'includes/lib/PayChannel.php';
require_once ROOT . 'includes/lib/PayType.php';
if (!defined('PAYPLUGIN_ROOT')) define('PAYPLUGIN_ROOT', ROOT . 'plugins/');

$act = isset($_GET['act']) ? $_GET['act'] : (isset($_POST['act']) ? $_POST['act'] : 'list');
$msg = '';
$err = '';

if ($act == 'upload' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!checkRefererHost()) { $err = '非法请求来源，请从本站后台提交'; $act = 'list'; }
    elseif (empty($_FILES['plugin_zip']['tmp_name'])) {
        $err = '请选择要上传的插件压缩包';
    } elseif (!class_exists('ZipArchive')) {
        $err = '服务器未开启 ZipArchive 扩展，无法在线安装，请手动解压上传到 /plugins/ 目录';
    } else {
        $zip = new ZipArchive();
        if ($zip->open($_FILES['plugin_zip']['tmp_name']) !== true) {
            $err = '压缩包打开失败';
        } else {
            $pluginName = '';
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $n = $zip->getNameIndex($i);
                if (preg_match('#(?:^|/)([a-zA-Z0-9_]+)/\1_plugin\.php$#', $n, $m)) { $pluginName = $m[1]; break; }
            }
            if (!$pluginName) {
                $err = '压缩包中未找到插件文件（xxx/xxx_plugin.php），请确认是易支付插件包';
            } else {
                if (!is_dir(PAYPLUGIN_ROOT)) @mkdir(PAYPLUGIN_ROOT, 0755, true);
                $prefix = '';
                for ($i = 0; $i < $zip->numFiles; $i++) {
                    $n = $zip->getNameIndex($i);
                    if (strpos($n, $pluginName . '/' . $pluginName . '_plugin.php') !== false) {
                        $prefix = substr($n, 0, strpos($n, $pluginName . '/' . $pluginName . '_plugin.php'));
                        break;
                    }
                }
                $ok = true;
                for ($i = 0; $i < $zip->numFiles; $i++) {
                    $n   = $zip->getNameIndex($i);
                    if (substr($n, -1) == '/') continue;
                    $rel = $prefix ? substr($n, strlen($prefix)) : $n;
                    if (strpos($rel, $pluginName . '/') !== 0 && $rel !== $pluginName . '_plugin.php') continue;
                    // 修复 zip slip：拒绝目录穿越/绝对路径/NUL，且解压目标必须落在 PAYPLUGIN_ROOT 内
                    if ($rel === '' || strpos($rel, "\0") !== false) continue;
                    if (preg_match('#(^|/)\.\.($|/)#', $rel) || $rel[0] === '/' || preg_match('#^[a-zA-Z]:#', $rel)) continue;
                    $dest = PAYPLUGIN_ROOT . $rel;
                    $rootReal = realpath(PAYPLUGIN_ROOT) ?: rtrim(PAYPLUGIN_ROOT, '/');
                    $destReal = dirname($dest);
                    if (!is_dir($destReal)) @mkdir($destReal, 0755, true);
                    $destReal = realpath($destReal);
                    if ($destReal === false || strpos($destReal . '/', rtrim($rootReal, '/') . '/') !== 0) { $ok = false; continue; }
                    $dest = $destReal . '/' . basename($dest);
                    $fp = @fopen($dest, 'w');
                    if (!$fp) { $ok = false; continue; }
                    fwrite($fp, $zip->getFromIndex($i));
                    fclose($fp);
                }
                $zip->close();
                if ($ok) {
                    \lib\PayPlugin::updateAll();
                    $msg = '插件【' . $pluginName . '】安装成功，请到「支付通道」配置参数后启用';
                } else {
                    $err = '部分文件写入失败，请检查 /plugins/ 目录权限（建议属主 www，权限 755）';
                }
            }
        }
    }
    $act = 'list';
}

if ($act == 'sync') {
    \lib\PayPlugin::updateAll();
    $msg = '已重新扫描，共识别 ' . count(\lib\PayPlugin::getList()) . ' 个插件';
}

$installed = \lib\PayPlugin::getList();
$cdn       = isset($cdnpublic) && $cdnpublic ? $cdnpublic : 'https://s4.zstatic.net/ajax/libs/';
?>
<div class="col-md-12 center-block" style="float: none;">
  <div class="panel panel-info">
    <div class="panel-heading">
      <h3 class="panel-title">
        共安装 <b><?php echo count($installed); ?></b> 个支付插件
        <span class="pull-right">
          <a href="pay_type.php" class="btn btn-default btn-xs"><i class="fa fa-list"></i> 支付方式</a>
          <a href="pay_channel.php" class="btn btn-default btn-xs"><i class="fa fa-credit-card"></i> 支付通道</a>
          <a href="?act=sync" class="btn btn-default btn-xs"><i class="fa fa-refresh"></i> 重新扫描</a>
        </span>
      </h3>
    </div>

    <?php if ($msg): ?><div class="alert alert-success" style="margin:10px"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-danger" style="margin:10px"><?php echo htmlspecialchars($err); ?></div><?php endif; ?>

    <div class="alert alert-info" style="margin:10px">
      插件目录：<code><?php echo htmlspecialchars(PAYPLUGIN_ROOT); ?></code>　·
      把彩虹易支付的插件目录（如 <code>plugins/wxpayn/</code>）整个复制进来，或上传压缩包。<br/>
      装好后到 <a href="pay_channel.php"><b>支付通道</b></a> 添加通道，前台自动生效。
    </div>

    <div class="table-responsive">
      <table class="table table-striped table-bordered">
        <thead><tr><th>插件名</th><th>名称</th><th>作者</th><th>支持支付方式</th><th>通道数</th><th>操作</th></tr></thead>
        <tbody>
        <?php if (empty($installed)): ?>
          <tr><td colspan="6" style="text-align:center;color:#999">暂无插件，请上传或复制插件到 plugins 目录</td></tr>
        <?php else: foreach ($installed as $name):
            $info = \lib\PayPlugin::getConfig($name);
            $cnt  = $DB->getColumn("SELECT COUNT(*) FROM pre_pay_channel WHERE plugin=:p", array(':p' => $name));
        ?>
          <tr>
            <td><code><?php echo htmlspecialchars($name); ?></code></td>
            <td><?php echo htmlspecialchars($info ? $info['showname'] : $name); ?></td>
            <td><?php echo htmlspecialchars($info && !empty($info['author']) ? $info['author'] : '-'); ?></td>
            <td>
            <?php
            if ($info && !empty($info['types'])) {
                foreach ($info['types'] as $t) echo '<span class="label label-default" style="margin-right:4px">' . htmlspecialchars($t) . '</span>';
            } else {
                echo '<span class="text-muted">未声明</span>';
            }
            ?>
            </td>
            <td><?php echo intval($cnt); ?></td>
            <td>
              <a class="btn btn-xs btn-primary" href="pay_channel.php">添加通道</a>
              <a class="btn btn-xs btn-danger" onclick="delPlugin('<?php echo htmlspecialchars($name); ?>')">卸载</a>
            </td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="panel panel-default">
    <div class="panel-heading"><h3 class="panel-title">上传插件压缩包</h3></div>
    <div class="panel-body">
      <form method="POST" action="?act=upload" enctype="multipart/form-data">
        <div class="form-group">
          <input type="file" name="plugin_zip" class="form-control" accept=".zip"/>
        </div>
        <button type="submit" class="btn btn-success"><i class="fa fa-upload"></i> 上传并安装</button>
        <span class="help-block">支持易支付官方插件 zip 包（内含 xxx/xxx_plugin.php 结构）</span>
      </form>
    </div>
  </div>
</div>

<?php  ?>
<script>
// 仅做一次就绪确认：head.php 里 layui.use(['layer']) 已完成赋值
(function(){
  if (typeof layer !== 'undefined' && layer && typeof layer.msg === 'function') return;
  if (typeof layui !== 'undefined' && layui && typeof layui.use === 'function') {
    layui.use(['layer'], function(){ window.layer = layui.layer; });
  }
})();
</script>
<script>
function delPlugin(name){
  layer.confirm('确定卸载并删除插件【'+name+'】及其通道配置？',{icon:3,title:'警告'},function(index){
    layer.close(index);
    var ii = layer.load(2,{shade:[0.1,'#fff']});
    $.ajax({
      type:'GET', url:'ajax_pay.php?act=delPlugin&name='+encodeURIComponent(name), dataType:'json',
      success:function(data){
        layer.close(ii);
        if(data.code==0){ layer.msg(data.msg,{icon:1}); setTimeout(function(){location.reload();},600); }
        else layer.alert(data.msg,{icon:2});
      },
      error:function(){ layer.close(ii); layer.msg('服务器错误'); }
    });
  });
}
</script>
</body>
</html>
