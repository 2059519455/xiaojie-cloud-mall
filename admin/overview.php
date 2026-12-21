<?php
// 系统概况 · 使用后台统一 UI（block / well / table / progress）重构
// 所有数据均为真实值：PHP / MySQL / 磁盘 / 负载 / 数据库大小 / 系统运行时间
include("../includes/common.php");

require_once __DIR__ . '/ai/bootstrap.php';
if (!ai_check_login()) {
    exit("<script language='javascript'>window.location.href='./login.php';</script>");
}

$title = '系统概况 - 小杰云商城管理中心';
include './head.php';

// 真实数据收集

// MySQL 版本
try { $mysqlversion = $DB->getColumn("SELECT VERSION()"); } catch (Exception $e) { $mysqlversion = '未知'; }

// 数据库大小（真实）
$dbsize = 0;
try {
    $rows = $DB->getAll("SELECT ROUND(((data_length + index_length)/1024/1024),2) AS sz FROM information_schema.TABLES WHERE table_schema = DATABASE()");
    foreach ($rows as $r) { $dbsize += floatval($r['sz']); }
    $dbsize = round($dbsize, 2);
} catch (Exception $e) { $dbsize = 0; }

// 系统运行时间（读取 /proc/uptime，真实值；open_basedir 限制下用 shell_exec）
function real_uptime_text() {
    $sec = 0;
    $raw = '';
    if (function_exists('shell_exec')) {
        $raw = @shell_exec('cat /proc/uptime 2>/dev/null');
    }
    if (empty($raw) && is_readable('/proc/uptime')) {
        $raw = @file_get_contents('/proc/uptime');
    }
    if (!empty($raw)) {
        $parts = explode(' ', trim($raw));
        $sec = isset($parts[0]) ? floatval($parts[0]) : 0;
    }
    if ($sec <= 0) return '未知';
    $days = floor($sec / 86400);
    $hours = floor(($sec % 86400) / 3600);
    $mins = floor(($sec % 3600) / 60);
    if ($days > 0) return $days . '天 ' . $hours . '小时 ' . $mins . '分';
    if ($hours > 0) return $hours . '小时 ' . $mins . '分';
    return $mins . '分钟';
}

// 磁盘
$disk_total = 0; $disk_free = 0; $disk_used = 0; $disk_percent = 0;
try {
    $dt = @disk_total_space('.'); $df = @disk_free_space('.');
    if ($dt !== false && $df !== false && $dt > 0) {
        $disk_total = round($dt / 1024 / 1024 / 1024, 2);
        $disk_free  = round($df / 1024 / 1024 / 1024, 2);
        $disk_used  = round(($dt - $df) / 1024 / 1024 / 1024, 2);
        $disk_percent = round(($dt - $df) / $dt * 100, 1);
    }
} catch (Exception $e) {}

// 系统负载
$loadavg = function_exists('sys_getloadavg') ? sys_getloadavg() : array(0, 0, 0);
$load_text = implode(' / ', array_map(function ($v) { return round($v, 2); }, $loadavg));

// 表完整性检测（按真实前缀动态生成，避免误报）
function check_table_integrity() {
    global $DB;
    $_qz = defined('DBQZ') ? DBQZ : 'shua';
    $_core_suffix = array(
        'account','apps','article','cache','cart','class','config','faka','gift','giftlog',
        'invite','invitelog','inviteshop','kms','logs','message','orders','pay','points','price',
        'qiandao','sendcode','shequ','site','site_price','supplier','suppoints','suptixian','tixian',
        'toollogs','tools','workorder','coupons','user_coupons','coupon_logs','coupon_rules',
        'visit_ips','visit_statistics','chat_session','chat_message'
    );
    $core_tables = array();
    foreach ($_core_suffix as $_s) { $core_tables[] = $_qz . '_' . $_s; }
    $existing_tables = array(); $missing = array();
    try {
        $rs = $DB->query("SHOW TABLES");
        while ($row = $rs->fetch()) { $existing_tables[] = $row[0]; }
        foreach ($core_tables as $t) { if (!in_array($t, $existing_tables)) $missing[] = $t; }
        return array(
            'status' => empty($missing) ? 'complete' : 'incomplete',
            'core' => count($core_tables),
            'existing' => count($existing_tables),
            'missing' => $missing
        );
    } catch (Exception $e) {
        return array('status' => 'error', 'core' => count($core_tables), 'existing' => 0, 'missing' => array());
    }
}
$tbl = check_table_integrity();

// 功能模块状态（真实探测）
$modules = array();
$modules[] = array('数据库连接', 'fa-database', $mysqlversion !== '未知' ? 'success' : 'error', $mysqlversion !== '未知' ? '正常 · ' . $mysqlversion : '连接失败', '#');
$modules[] = array('文件系统权限', 'fa-file', is_writable(ROOT) ? 'success' : 'warning', is_writable(ROOT) ? '可写' : '不可写', '#');
$mailOn = !empty($conf['mail_smtp']) || !empty($conf['mail_cloud']);
$modules[] = array('邮件发送功能', 'fa-envelope', $mailOn ? 'success' : 'warning', $mailOn ? '已配置' : '未配置', './notify.php');
$smsOn = !empty($conf['sms_enable']);
$modules[] = array('短信发送功能', 'fa-commenting-o', $smsOn ? 'success' : 'warning', $smsOn ? '已启用' : '未启用', './notify.php');
$payOn = !empty($conf['pay_api']) || !empty($conf['alipay']) || !empty($conf['wxpay']);
$modules[] = array('支付接口状态', 'fa-credit-card', $payOn ? 'success' : 'warning', $payOn ? '已配置' : '未配置', './set.php?mod=pay');

function badge($status) {
    if ($status === 'success') return '<span class="label label-success">正常</span>';
    if ($status === 'warning') return '<span class="label label-warning">注意</span>';
    return '<span class="label label-danger">异常</span>';
}
function bar_color($pct) {
    return $pct > 80 ? 'progress-bar-danger' : ($pct > 50 ? 'progress-bar-warning' : 'progress-bar-success');
}
?>
<div class="col-sm-12 col-md-10 center-block" style="float:none;">

  <!-- 运行状态 -->
  <div class="block">
    <div class="block-title"><h2><i class="fa fa-heartbeat text-primary"></i> 系统运行状态</h2></div>
    <div class="block-content">
      <div class="row">
        <div class="col-sm-6">
          <table class="table table-condensed" style="margin-bottom:0">
            <tbody>
              <tr><td style="width:130px;color:#8592a3"><i class="fa fa-server text-info"></i> 服务器系统</td><td><b><?php echo htmlspecialchars(PHP_OS); ?></b></td></tr>
              <tr><td style="color:#8592a3"><i class="fa fa-clock-o text-primary"></i> 系统时间</td><td><b><?php echo date('Y-m-d H:i:s'); ?></b></td></tr>
              <tr><td style="color:#8592a3"><i class="fa fa-connectdevelop text-success"></i> 运行时间</td><td><b id="sys-uptime"><?php echo real_uptime_text(); ?></b></td></tr>
              <tr><td style="color:#8592a3"><i class="fa fa-globe text-warning"></i> Web 服务</td><td><b><?php echo htmlspecialchars(isset($_SERVER['SERVER_SOFTWARE']) ? $_SERVER['SERVER_SOFTWARE'] : '-'); ?></b></td></tr>
            </tbody>
          </table>
        </div>
        <div class="col-sm-6">
          <table class="table table-condensed" style="margin-bottom:0">
            <tbody>
              <tr><td style="width:130px;color:#8592a3"><i class="fa fa-code text-info"></i> PHP 版本</td><td><b><?php echo PHP_VERSION; ?></b></td></tr>
              <tr><td style="color:#8592a3"><i class="fa fa-database text-success"></i> MySQL 版本</td><td><b><?php echo htmlspecialchars($mysqlversion); ?></b></td></tr>
              <tr><td style="color:#8592a3"><i class="fa fa-tachometer text-warning"></i> 系统负载</td><td><b id="sys-load"><?php echo $load_text; ?></b></td></tr>
              <tr><td style="color:#8592a3"><i class="fa fa-database text-primary"></i> 数据库大小</td><td><b id="db-size"><?php echo $dbsize; ?> MB</b></td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <!-- 资源使用 -->
  <div class="block">
    <div class="block-title"><h2><i class="fa fa-microchip text-primary"></i> 系统资源使用</h2>
      <div class="block-options pull-right"><span class="text-muted" style="font-size:12px;font-weight:normal">每 5 秒自动刷新</span></div>
    </div>
    <div class="block-content">
      <div style="margin-bottom:14px">
        <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:5px"><span><i class="fa fa-microchip text-info"></i> CPU 使用率</span><b id="cpu-val">--</b></div>
        <div class="progress" style="height:12px;margin:0"><div id="cpu-bar" class="progress-bar progress-bar-success" style="width:0%"></div></div>
      </div>
      <div style="margin-bottom:14px">
        <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:5px"><span><i class="fa fa-memory text-info"></i> 内存使用率</span><b id="mem-val">--</b></div>
        <div class="progress" style="height:12px;margin:0"><div id="mem-bar" class="progress-bar progress-bar-success" style="width:0%"></div></div>
      </div>
      <div>
        <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:5px"><span><i class="fa fa-hdd-o text-info"></i> 磁盘使用率</span><b id="disk-val"><?php echo $disk_percent; ?>% (<?php echo $disk_used; ?>GB / <?php echo $disk_total; ?>GB)</b></div>
        <div class="progress" style="height:12px;margin:0"><div id="disk-bar" class="progress-bar <?php echo bar_color($disk_percent); ?>" style="width:<?php echo $disk_percent; ?>%"></div></div>
      </div>
    </div>
  </div>

  <!-- 表完整性 + 模块状态 -->
  <div class="row">
    <div class="col-sm-6">
      <div class="block">
        <div class="block-title"><h2><i class="fa fa-database text-primary"></i> 数据表完整性</h2></div>
        <div class="block-content">
          <table class="table table-condensed" style="margin-bottom:0">
            <tbody>
              <tr><td style="color:#8592a3">核心表数</td><td><b><?php echo $tbl['core']; ?></b></td></tr>
              <tr><td style="color:#8592a3">当前表总数</td><td><b><?php echo $tbl['existing']; ?></b></td></tr>
              <tr><td style="color:#8592a3">检测状态</td><td><?php echo $tbl['status'] === 'complete' ? '<span class="label label-success">完整</span>' : ($tbl['status'] === 'error' ? '<span class="label label-danger">检测失败</span>' : '<span class="label label-warning">缺失 '.count($tbl['missing']).' 张</span>'); ?></td></tr>
            </tbody>
          </table>
          <?php if (!empty($tbl['missing'])): ?>
          <div class="alert alert-warning" style="margin:10px 0 0;font-size:12px">
            <?php echo implode('、', array_map('htmlspecialchars', $tbl['missing'])); ?>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <div class="col-sm-6">
      <div class="block">
        <div class="block-title"><h2><i class="fa fa-shield text-primary"></i> 功能模块状态</h2></div>
        <div class="block-content" style="padding:0">
          <table class="table table-condensed" style="margin-bottom:0">
            <tbody>
              <?php foreach ($modules as $m): ?>
              <tr>
                <td><i class="fa <?php echo $m[1]; ?>"></i> <?php echo $m[0]; ?></td>
                <td style="width:150px"><?php echo badge($m[2]); ?> <span class="text-muted" style="font-size:12px"><?php echo htmlspecialchars($m[3]); ?></span></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

</div>

<script>
$(function () {
  function refreshInfo() {
    $.ajax({
      url: 'ajax.php?act=system_info',
      type: 'GET',
      dataType: 'json',
      cache: false,
      success: function (d) {
        if (!d || d.code != 0) return;
        var cpu = Number(d.cpu_usage) || 0;
        var mem = Number(d.memory_usage) || 0;
        var dp  = Number(d.disk_percent) || 0;
        function setBar(id, val) {
          $('#' + id).css('width', val + '%')
            .removeClass('progress-bar-danger progress-bar-warning progress-bar-success')
            .addClass(val > 80 ? 'progress-bar-danger' : (val > 50 ? 'progress-bar-warning' : 'progress-bar-success'));
        }
        $('#cpu-val').text(cpu + '%');               setBar('cpu-bar', cpu);
        $('#mem-val').text(mem + '% (' + (d.memory_used||0) + ' / ' + (d.memory_total||0) + ' MB)'); setBar('mem-bar', mem);
        $('#disk-val').text(dp + '% (' + (d.disk_used||0) + 'GB / ' + (d.disk_total||0) + 'GB)'); setBar('disk-bar', dp);
        if (d.db_size) $('#db-size').text(d.db_size + ' MB');
      }
    });
  }
  refreshInfo();
  setInterval(refreshInfo, 5000);
});
</script>
