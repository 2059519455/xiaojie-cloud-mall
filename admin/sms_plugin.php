<?php
// 小杰云商城后台 · 短信插件管理（对齐支付插件机制）
include "../includes/common.php";
$title = "短信插件";
include "./head.php";
if ($islogin == 1) {
} else {
    exit("<script language='javascript'>window.location.href='./login.php';</script>");
}
adminpermission('set', 1);

require_once ROOT . 'includes/lib/SmsPlugin.php';
if (!defined('SMSPLUGIN_ROOT')) define('SMSPLUGIN_ROOT', ROOT . 'plugins/');

$act = isset($_GET['act']) ? $_GET['act'] : (isset($_POST['act']) ? $_POST['act'] : 'list');
$msg = '';
$err = '';

if ($act == 'upload' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    if (empty($_FILES['plugin_zip']['tmp_name'])) {
        $err = '请选择要上传的插件压缩包';
    } elseif (!class_exists('ZipArchive')) {
        $err = '服务器未开启 ZipArchive 扩展，请把插件目录手动上传到 /plugins/';
    } else {
        $zip = new ZipArchive();
        if ($zip->open($_FILES['plugin_zip']['tmp_name']) !== true) {
            $err = '压缩包打开失败';
        } else {
            $pluginName = '';
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $n = $zip->getNameIndex($i);
                if (preg_match('#(?:^|/)(sms_[a-zA-Z0-9_]+)/\1_plugin\.php$#', $n, $m)) { $pluginName = $m[1]; break; }
            }
            if (!$pluginName) {
                $err = '压缩包中未找到短信插件文件（sms_xxx/sms_xxx_plugin.php）';
            } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $pluginName)) {
                $err = '插件名不合法';
            } else {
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
                    $n = $zip->getNameIndex($i);
                    if (substr($n, -1) == '/') continue;
                    $rel = $prefix ? substr($n, strlen($prefix)) : $n;
                    if (strpos($rel, $pluginName . '/') !== 0 && $rel !== $pluginName . '_plugin.php') continue;
                    $dest = SMSPLUGIN_ROOT . $rel;
                    // 防目录穿越
                    if (strpos(realpath(dirname($dest)) ?: dirname($dest), realpath(SMSPLUGIN_ROOT) ?: SMSPLUGIN_ROOT) !== 0 && !is_dir(dirname($dest))) { continue; }
                    if (!is_dir(dirname($dest))) @mkdir(dirname($dest), 0755, true);
                    $fp = @fopen($dest, 'w');
                    if (!$fp) { $ok = false; continue; }
                    fwrite($fp, $zip->getFromIndex($i));
                    fclose($fp);
                }
                $zip->close();
                $msg = $ok ? ('插件【' . $pluginName . '】安装成功，请到「短信通道」配置后启用') : '部分文件写入失败，请检查 /plugins/ 权限';
            }
        }
    }
    $act = 'list';
}

if ($act == 'uninstall' && !empty($_GET['name'])) {
    $name = $_GET['name'];
    if (preg_match('/^sms_[a-zA-Z0-9_]+$/', $name)) {
        $DB->exec("DELETE FROM pre_sms_channel WHERE plugin=:p", array(':p' => $name));
        \lib\SmsPlugin::uninstall($name);
        $msg = '插件【' . htmlspecialchars($name) . '】已卸载，同时删除了关联通道';
    }
    $act = 'list';
}

$installed = \lib\SmsPlugin::getList();
?>
<div class="col-md-12 center-block" style="float: none;">
  <div class="panel panel-info">
    <div class="panel-heading">
      <h3 class="panel-title">
        共安装 <b><?php echo count($installed); ?></b> 个短信插件
        <span class="pull-right">
          <a href="sms_channel.php" class="btn btn-default btn-xs"><i class="fa fa-sliders"></i> 短信通道</a>
          <a href="sms_setting.php" class="btn btn-default btn-xs"><i class="fa fa-cog"></i> 通知设置</a>
        </span>
      </h3>
    </div>

    <?php if ($msg): ?><div class="alert alert-success" style="margin:10px"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-danger" style="margin:10px"><?php echo htmlspecialchars($err); ?></div><?php endif; ?>

    <div class="alert alert-info" style="margin:10px;line-height:2">
      上传符合规范的插件压缩包即可安装（目录内为 <code>sms_xxx/sms_xxx_plugin.php</code>，声明 <code>static $info</code> 并实现 <code>static send()</code>）。<br/>
      配置好插件后到 <a href="sms_channel.php"><b>短信通道</b></a> 填入密钥并启用即可生效。
    </div>

    <div class="table-responsive">
      <table class="table table-striped table-bordered">
        <thead><tr><th>插件名</th><th>名称</th><th>说明</th><th>版本</th><th>通道数</th><th>操作</th></tr></thead>
        <tbody>
        <?php if (empty($installed)): ?>
          <tr><td colspan="6" style="text-align:center;color:#999">暂无插件</td></tr>
        <?php else: foreach ($installed as $name):
            $info = \lib\SmsPlugin::getConfig($name);
            $cnt = $DB->getColumn("SELECT COUNT(*) FROM pre_sms_channel WHERE plugin=:p", array(':p' => $name));
        ?>
          <tr>
            <td><code><?php echo htmlspecialchars($name); ?></code></td>
            <td><?php echo htmlspecialchars($info ? $info['showname'] : $name); ?></td>
            <td><?php echo htmlspecialchars($info && !empty($info['desc']) ? $info['desc'] : '-'); ?></td>
            <td><?php echo htmlspecialchars($info && !empty($info['version']) ? $info['version'] : '1.0'); ?></td>
            <td><?php echo intval($cnt); ?></td>
            <td>
              <a href="sms_channel.php?edit_plugin=<?php echo urlencode($name); ?>" class="btn btn-primary btn-xs"><i class="fa fa-plus"></i> 添加通道</a>
              <a href="?act=uninstall&name=<?php echo urlencode($name); ?>" class="btn btn-danger btn-xs" onclick="return confirm('确定卸载该插件？会同时删除其所有通道配置')"><i class="fa fa-trash"></i> 卸载</a>
            </td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>

    <div style="padding:15px;border-top:1px solid #eee">
      <h4><i class="fa fa-upload"></i> 上传安装插件</h4>
      <form method="post" enctype="multipart/form-data" class="form-inline" style="margin-top:10px">
        <input type="hidden" name="act" value="upload">
        <input type="file" name="plugin_zip" class="form-control" accept=".zip" required>
        <button type="submit" class="btn btn-success"><i class="fa fa-upload"></i> 上传并安装</button>
      </form>
    </div>
  </div>
</div>
