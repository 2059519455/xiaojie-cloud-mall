<?php
// 安全中心：代码层防护控制台（总览 + 策略开关 + 状态联动）
include("../includes/common.php");
if ($islogin <> 1) exit("<script language='javascript'>window.location.href='./login.php';</script>");
$title = "安全中心";
adminpermission('set', 1);

$cfgFile = SYSTEM_ROOT . 'security_config.php';
$defaults = array('csrf_guard' => 1, 'csrf_inject' => 1, 'xss_filter' => 1, 'tls_verify' => 1, 'referer_check' => 1, 'upload_check' => 1);
$sec = is_file($cfgFile) ? @include $cfgFile : array();
if (!is_array($sec)) $sec = array();
$sec = array_merge($defaults, $sec);

$msg = ''; $msgOk = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save'])) {
    foreach ($defaults as $k => $v) {
        $sec[$k] = isset($_POST[$k]) ? 1 : 0;
    }
    $body = "<?php\n// 代码层防护开关（由后台「安全中心」写入，全局即时生效）\n"
          . "// csrf_guard    : 全局 CSRF POST 守卫（user/admin 普通页面表单）\n"
          . "// csrf_inject   : 输出缓冲自动注入 csrf_token 隐藏域 / window.CSRF_TOKEN\n"
          . "// xss_filter    : XSS 输出转义（h() 统一转义用户可控字段）\n"
          . "// tls_verify    : 对外 HTTPS 请求校验证书\n"
          . "// referer_check : Referer 同源校验\n"
          . "// upload_check  : 图片上传格式/真伪校验\n"
          . "return array(\n"
          . "    'csrf_guard'    => " . intval($sec['csrf_guard']) . ",\n"
          . "    'csrf_inject'   => " . intval($sec['csrf_inject']) . ",\n"
          . "    'xss_filter'    => " . intval($sec['xss_filter']) . ",\n"
          . "    'tls_verify'    => " . intval($sec['tls_verify']) . ",\n"
          . "    'referer_check' => " . intval($sec['referer_check']) . ",\n"
          . "    'upload_check'  => " . intval($sec['upload_check']) . ",\n"
          . ");\n";
    $ok = @file_put_contents($cfgFile, $body, LOCK_EX) !== false;
    if ($ok) { @chmod($cfgFile, 0644); }
    $msg = $ok ? '保存成功，防护策略已即时生效' : '保存失败：配置文件不可写，请检查 includes/ 目录权限';
    $msgOk = $ok;
}

// 评分与状态
$enabledCount = 0;
foreach ($defaults as $k => $v) { if (!empty($sec[$k])) $enabledCount++; }
$totalCount = count($defaults);
$score = round($enabledCount / $totalCount * 100);
if ($score >= 100)      { $level = '优秀'; $levelColor = '#18a058'; $levelLabel = 'label-success'; $stateText = '全面保护'; $stateLabel = 'label-success'; }
elseif ($score >= 70)   { $level = '良好'; $levelColor = '#3a9b3a'; $levelLabel = 'label-primary';  $stateText = '保护中';   $stateLabel = 'label-success'; }
elseif ($score >= 40)   { $level = '注意'; $levelColor = '#e0a800'; $levelLabel = 'label-warning';  $stateText = '防护降级'; $stateLabel = 'label-warning'; }
else                    { $level = '高危'; $levelColor = '#dc2626'; $levelLabel = 'label-danger';   $stateText = '高风险';   $stateLabel = 'label-danger'; }
$cfgMtime = is_file($cfgFile) ? @filemtime($cfgFile) : 0;

include './head.php';
?>
<style>
.sec-wrap{max-width:1180px;margin:0 auto}
.sec-sub{font-size:12px;font-weight:400;color:#8892a3;margin-left:6px}
/* 总览 */
.sec-overview{background:linear-gradient(135deg,rgba(220,38,38,.06),rgba(220,38,38,0));border:1px solid rgba(220,38,38,.14)}
.sec-ring-box{position:relative;width:132px;height:132px;margin:2px auto 0}
.sec-ring-num{position:absolute;top:50%;left:0;right:0;transform:translateY(-50%);text-align:center;line-height:1}
.sec-ring-num b{font-size:38px;font-weight:700}
.sec-ring-num span{display:block;font-size:12px;color:#8892a3;margin-top:4px}
.sec-kpis{display:flex;flex-wrap:wrap;gap:10px}
.sec-kpi{flex:1;min-width:120px;border:1px solid rgba(128,128,128,.18);border-radius:8px;padding:12px 14px;background:rgba(128,128,128,.04)}
.sec-kpi .k-val{font-size:24px;font-weight:700;line-height:1.1}
.sec-kpi .k-name{font-size:12px;color:#8892a3;margin-top:6px}
.sec-tip{margin-top:12px;font-size:13px}
/* 防护卡片 */
.sec-card{border:1px solid rgba(128,128,128,.18);border-radius:10px;padding:16px;height:100%;transition:box-shadow .2s,border-color .2s,transform .2s;background:rgba(128,128,128,.03)}
.sec-card:hover{box-shadow:0 6px 18px rgba(0,0,0,.08);transform:translateY(-2px)}
.sec-card.off{opacity:.72}
.sec-card-head{display:flex;align-items:flex-start;gap:11px}
.sec-ico{width:40px;height:40px;flex:0 0 40px;border-radius:9px;display:flex;align-items:center;justify-content:center;font-size:18px;color:#fff}
.sec-ico.red{background:linear-gradient(135deg,#ef4444,#dc2626)}
.sec-ico.blue{background:linear-gradient(135deg,#3b9eff,#1d7fd6)}
.sec-ico.purple{background:linear-gradient(135deg,#a855f7,#7e22ce)}
.sec-ico.teal{background:linear-gradient(135deg,#14b8a6,#0f766e)}
.sec-ico.amber{background:linear-gradient(135deg,#f59e0b,#b45309)}
.sec-card-title{flex:1;min-width:0}
.sec-card-title .t{font-size:14px;font-weight:600;display:block}
.sec-card-title .c{font-size:11px;color:#8892a3;margin-top:2px;display:block}
.sec-card-desc{font-size:12px;color:#8892a3;line-height:1.7;margin:12px 0 0;min-height:60px}
.sec-card-foot{display:flex;align-items:center;justify-content:space-between;margin-top:12px;padding-top:11px;border-top:1px dashed rgba(128,128,128,.18)}
/* 开关 */
.sec-switch{position:relative;display:inline-block;width:46px;height:24px;flex:0 0 46px;cursor:pointer}
.sec-switch input{position:absolute;opacity:0;width:0;height:0}
.sec-slider{position:absolute;inset:0;background:#c2c8d0;border-radius:24px;transition:.25s}
.sec-slider:before{content:"";position:absolute;width:18px;height:18px;left:3px;top:3px;background:#fff;border-radius:50%;transition:.25s;box-shadow:0 1px 3px rgba(0,0,0,.25)}
.sec-switch input:checked + .sec-slider{background:#18a058}
.sec-switch input:checked + .sec-slider:before{transform:translateX(22px)}
.sec-switch input:disabled + .sec-slider{opacity:.5;cursor:not-allowed}
/* 只读行 */
.sec-fixed{display:flex;align-items:center;gap:12px;padding:12px 4px;border-bottom:1px solid rgba(128,128,128,.12)}
.sec-fixed:last-child{border-bottom:0}
.sec-fixed .fx-ico{width:34px;height:34px;flex:0 0 34px;border-radius:8px;background:rgba(24,160,88,.12);color:#18a058;display:flex;align-items:center;justify-content:center;font-size:15px}
.sec-fixed .fx-body{flex:1}
.sec-fixed .fx-body b{font-size:13px}
.sec-fixed .fx-body small{display:block;color:#8892a3;font-size:11px;margin-top:2px}
/* 关联入口 */
.sec-link{display:flex;align-items:center;gap:11px;padding:12px;border:1px solid rgba(128,128,128,.16);border-radius:8px;margin-bottom:9px;color:inherit;text-decoration:none;transition:.2s}
.sec-link:hover{border-color:rgba(220,38,38,.4);background:rgba(220,38,38,.04);text-decoration:none}
.sec-link .lk-ico{width:30px;text-align:center;font-size:16px;color:#dc2626}
.sec-link .lk-body{flex:1;font-size:13px}
.sec-link .lk-body small{display:block;color:#8892a3;font-size:11px;margin-top:2px}
.sec-link .lk-arrow{color:#b6bec9}
.sec-foot-note{font-size:11px;color:#8892a3}
@media (max-width:767px){.sec-ring-num b{font-size:30px}}
</style>

<div class="sec-wrap">
<?php if ($msg !== ''): ?>
  <div class="alert <?php echo $msgOk ? 'alert-success' : 'alert-danger'; ?> alert-dismissible" role="alert">
    <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
    <i class="fa <?php echo $msgOk ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
    <?php echo htmlspecialchars($msg, ENT_QUOTES, 'UTF-8'); ?>
  </div>
<?php endif; ?>

  <!-- 安全态势总览 -->
  <div class="block sec-overview">
    <div class="block-title">
      <h2><i class="fa fa-shield text-danger"></i> 安全态势总览<span class="sec-sub">全站代码层防护实时评估</span></h2>
      <div class="block-options pull-right"><span class="label <?php echo $stateLabel; ?>" id="secStateBadge"><i class="fa fa-circle"></i> <?php echo $stateText; ?></span></div>
    </div>
    <div class="block-content">
      <div class="row">
        <div class="col-sm-3 text-center">
          <div class="sec-ring-box">
            <svg width="132" height="132" viewBox="0 0 132 132">
              <circle cx="66" cy="66" r="54" fill="none" stroke="rgba(128,128,128,.18)" stroke-width="11"></circle>
              <circle id="secRing" cx="66" cy="66" r="54" fill="none" stroke="<?php echo $levelColor; ?>" stroke-width="11"
                      stroke-linecap="round" stroke-dasharray="339.29" stroke-dashoffset="<?php echo round(339.29 * (1 - $score / 100), 2); ?>"
                      transform="rotate(-90 66 66)" style="transition:stroke-dashoffset .5s,stroke .5s"></circle>
            </svg>
            <div class="sec-ring-num"><b id="secScore" style="color:<?php echo $levelColor; ?>"><?php echo $score; ?></b><span>安全评分</span></div>
          </div>
          <div style="margin-top:6px"><span class="label <?php echo $levelLabel; ?>" id="secLevelBadge" style="font-size:12px">防护等级 · <?php echo $level; ?></span></div>
        </div>
        <div class="col-sm-9">
          <div class="sec-kpis">
            <div class="sec-kpi"><div class="k-val text-success" id="kpiOn"><?php echo $enabledCount; ?></div><div class="k-name">已启用防护</div></div>
            <div class="sec-kpi"><div class="k-val" id="kpiOff"><?php echo ($totalCount - $enabledCount); ?></div><div class="k-name">已关闭防护</div></div>
            <div class="sec-kpi"><div class="k-val text-info"><?php echo $totalCount; ?></div><div class="k-name">可配置策略</div></div>
            <div class="sec-kpi"><div class="k-val" style="color:#18a058">2</div><div class="k-name">内置固化防护</div></div>
          </div>
          <div class="alert alert-info sec-tip" id="secTip" style="margin-bottom:0">
            <i class="fa fa-info-circle"></i>
            <span id="secTipText">全站 6 项代码层防护已启用，系统处于全面保护状态。关闭任一开关将即时降低对应防护能力。</span>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- 防护策略配置 -->
  <form method="post" action="" id="secForm">
    <input type="hidden" name="save" value="1">
    <div class="block">
      <div class="block-title">
        <h2><i class="fa fa-sliders text-primary"></i> 防护策略配置<span class="sec-sub">修改后点击保存，即时生效</span></h2>
        <div class="block-options pull-right">
          <button type="button" class="btn btn-xs btn-default" id="secAllOn"><i class="fa fa-toggle-on"></i> 全部启用</button>
          <button type="button" class="btn btn-xs btn-default" id="secAllOff"><i class="fa fa-toggle-off"></i> 全部关闭</button>
        </div>
      </div>
      <div class="block-content">
        <div class="row">

          <div class="col-sm-6 col-md-4">
            <div class="sec-card" data-card="csrf_guard">
              <div class="sec-card-head">
                <span class="sec-ico red"><i class="fa fa-exchange"></i></span>
                <div class="sec-card-title"><span class="t">全局 CSRF 守卫</span><span class="c">请求防护</span></div>
                <label class="sec-switch"><input type="checkbox" name="csrf_guard" value="1" <?php echo $sec['csrf_guard'] ? 'checked' : ''; ?>><span class="sec-slider"></span></label>
              </div>
              <p class="sec-card-desc">对 user/admin 普通页面表单 POST 校验 csrf_token；数据接口（ajax/api）自动豁免。关闭后此类校验不再拦截。</p>
              <div class="sec-card-foot"><span class="sec-state label <?php echo $sec['csrf_guard'] ? 'label-success' : 'label-default'; ?>"><?php echo $sec['csrf_guard'] ? '已启用' : '已关闭'; ?></span><span class="sec-foot-note">csrf_guard</span></div>
            </div>
          </div>

          <div class="col-sm-6 col-md-4">
            <div class="sec-card" data-card="csrf_inject">
              <div class="sec-card-head">
                <span class="sec-ico red"><i class="fa fa-key"></i></span>
                <div class="sec-card-title"><span class="t">Token 输出注入</span><span class="c">请求防护</span></div>
                <label class="sec-switch"><input type="checkbox" name="csrf_inject" value="1" <?php echo $sec['csrf_inject'] ? 'checked' : ''; ?>><span class="sec-slider"></span></label>
              </div>
              <p class="sec-card-desc">自动向页面表单注入 csrf_token 隐藏域及 window.CSRF_TOKEN，前端 AJAX 自动携带。关闭会导致开启守卫的表单校验失败。</p>
              <div class="sec-card-foot"><span class="sec-state label <?php echo $sec['csrf_inject'] ? 'label-success' : 'label-default'; ?>"><?php echo $sec['csrf_inject'] ? '已启用' : '已关闭'; ?></span><span class="sec-foot-note">csrf_inject</span></div>
            </div>
          </div>

          <div class="col-sm-6 col-md-4">
            <div class="sec-card" data-card="referer_check">
              <div class="sec-card-head">
                <span class="sec-ico blue"><i class="fa fa-link"></i></span>
                <div class="sec-card-title"><span class="t">Referer 同源校验</span><span class="c">请求防护</span></div>
                <label class="sec-switch"><input type="checkbox" name="referer_check" value="1" <?php echo $sec['referer_check'] ? 'checked' : ''; ?>><span class="sec-slider"></span></label>
              </div>
              <p class="sec-card-desc">无 token 请求回落同源 Referer 判定（checkRefererHost）。关闭后此类回落校验直接放行。</p>
              <div class="sec-card-foot"><span class="sec-state label <?php echo $sec['referer_check'] ? 'label-success' : 'label-default'; ?>"><?php echo $sec['referer_check'] ? '已启用' : '已关闭'; ?></span><span class="sec-foot-note">referer_check</span></div>
            </div>
          </div>

          <div class="col-sm-6 col-md-4">
            <div class="sec-card" data-card="xss_filter">
              <div class="sec-card-head">
                <span class="sec-ico purple"><i class="fa fa-filter"></i></span>
                <div class="sec-card-title"><span class="t">XSS 输出转义</span><span class="c">内容防护</span></div>
                <label class="sec-switch"><input type="checkbox" name="xss_filter" value="1" <?php echo $sec['xss_filter'] ? 'checked' : ''; ?>><span class="sec-slider"></span></label>
              </div>
              <p class="sec-card-desc">用户可控字段输出统一经 h() 转义（HTML 实体编码）。关闭后页面可能输出原始内容，存在 XSS 风险。</p>
              <div class="sec-card-foot"><span class="sec-state label <?php echo $sec['xss_filter'] ? 'label-success' : 'label-default'; ?>"><?php echo $sec['xss_filter'] ? '已启用' : '已关闭'; ?></span><span class="sec-foot-note">xss_filter</span></div>
            </div>
          </div>

          <div class="col-sm-6 col-md-4">
            <div class="sec-card" data-card="upload_check">
              <div class="sec-card-head">
                <span class="sec-ico amber"><i class="fa fa-upload"></i></span>
                <div class="sec-card-title"><span class="t">图片上传校验</span><span class="c">内容防护</span></div>
                <label class="sec-switch"><input type="checkbox" name="upload_check" value="1" <?php echo $sec['upload_check'] ? 'checked' : ''; ?>><span class="sec-slider"></span></label>
              </div>
              <p class="sec-card-desc">校验图片 MIME / 扩展名 / getimagesize() 真伪（2MB 大小限制始终保留）。关闭后不再校验格式真伪。</p>
              <div class="sec-card-foot"><span class="sec-state label <?php echo $sec['upload_check'] ? 'label-success' : 'label-default'; ?>"><?php echo $sec['upload_check'] ? '已启用' : '已关闭'; ?></span><span class="sec-foot-note">upload_check</span></div>
            </div>
          </div>

          <div class="col-sm-6 col-md-4">
            <div class="sec-card" data-card="tls_verify">
              <div class="sec-card-head">
                <span class="sec-ico teal"><i class="fa fa-lock"></i></span>
                <div class="sec-card-title"><span class="t">TLS 证书校验</span><span class="c">传输防护</span></div>
                <label class="sec-switch"><input type="checkbox" name="tls_verify" value="1" <?php echo $sec['tls_verify'] ? 'checked' : ''; ?>><span class="sec-slider"></span></label>
              </div>
              <p class="sec-card-desc">对外 HTTPS 请求校验对端证书（VERIFYPEER / VERIFYHOST），中间人攻击防护。仅在对方证书异常且可信时临时关闭。</p>
              <div class="sec-card-foot"><span class="sec-state label <?php echo $sec['tls_verify'] ? 'label-success' : 'label-default'; ?>"><?php echo $sec['tls_verify'] ? '已启用' : '已关闭'; ?></span><span class="sec-foot-note">tls_verify</span></div>
            </div>
          </div>

        </div>
        <div style="margin-top:18px;border-top:1px solid rgba(128,128,128,.14);padding-top:16px;display:flex;align-items:center;gap:12px;flex-wrap:wrap">
          <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> 保存防护策略</button>
          <span class="sec-foot-note">关闭开关仅建议用于故障排查，处理完毕请重新开启。</span>
        </div>
      </div>
    </div>
  </form>

  <!-- 内置防护 + 关联设置 -->
  <div class="row">
    <div class="col-sm-6">
      <div class="block">
        <div class="block-title"><h2><i class="fa fa-lock text-success"></i> 内置固化防护<span class="sec-sub">无需配置 · 始终生效</span></h2></div>
        <div class="block-content">
          <div class="sec-fixed">
            <span class="fx-ico"><i class="fa fa-database"></i></span>
            <div class="fx-body"><b>SQL 参数化</b><small>全站数据库查询统一使用 PDO 占位符绑定，防 SQL 注入</small></div>
            <span class="label label-success">已启用</span>
          </div>
          <div class="sec-fixed">
            <span class="fx-ico"><i class="fa fa-history"></i></span>
            <div class="fx-body"><b>操作与登录审计</b><small>统一记录管理端操作与登录行为，可追溯</small></div>
            <span class="label label-success">已启用</span>
          </div>
        </div>
      </div>
    </div>
    <div class="col-sm-6">
      <div class="block">
        <div class="block-title"><h2><i class="fa fa-cogs text-info"></i> 关联安全设置<span class="sec-sub">前往对应页面调整</span></h2></div>
        <div class="block-content">
          <a class="sec-link" href="./set.php"><span class="lk-ico"><i class="fa fa-check-square-o"></i></span><span class="lk-body">行为验证码 / 举报验证码<small>在「设置 → 验证与IP配置」中调整</small></span><span class="lk-arrow"><i class="fa fa-angle-right"></i></span></a>
          <a class="sec-link" href="./audit.php"><span class="lk-ico"><i class="fa fa-list-alt"></i></span><span class="lk-body">操作与登录审计<small>查看管理端操作与登录日志</small></span><span class="lk-arrow"><i class="fa fa-angle-right"></i></span></a>
          <a class="sec-link" href="./ips.php"><span class="lk-ico"><i class="fa fa-ban"></i></span><span class="lk-body">IP 黑名单<small>封禁恶意来源 IP</small></span><span class="lk-arrow"><i class="fa fa-angle-right"></i></span></a>
          <a class="sec-link" href="./account.php"><span class="lk-ico"><i class="fa fa-users"></i></span><span class="lk-body">员工管理<small>管理后台账号与权限</small></span><span class="lk-arrow"><i class="fa fa-angle-right"></i></span></a>
        </div>
      </div>
    </div>
  </div>

  <!-- 运维工具（优化/新增项） -->
  <div class="block" style="margin-top:4px">
    <div class="block-title"><h2><i class="fa fa-wrench text-warning"></i> 运维工具<span class="sec-sub">自检 · 对账 · 缓存 · 配置对照</span></h2></div>
    <div class="block-content">
      <div class="row">
        <div class="col-sm-6" style="margin-bottom:14px">
          <div style="border:1px solid #e4e7ed;border-radius:6px;padding:14px;height:100%">
            <h4 style="margin:0 0 8px;font-size:15px"><i class="fa fa-heartbeat text-danger"></i> 代码健康自检</h4>
            <p style="color:#888;font-size:12px;line-height:1.7">全站扫描 <code>exec()</code> 行数误用等历史 bug 模式，以及 eval/system 等危险函数调用。发现项需人工确认。</p>
            <button class="btn btn-sm btn-danger" id="secScanBtn"><i class="fa fa-search"></i> 开始扫描</button>
            <div id="secScanResult" style="margin-top:10px;font-size:12px"></div>
          </div>
        </div>
        <div class="col-sm-6" style="margin-bottom:14px">
          <div style="border:1px solid #e4e7ed;border-radius:6px;padding:14px;height:100%">
            <h4 style="margin:0 0 8px;font-size:15px"><i class="fa fa-balance-scale text-success"></i> 资金对账</h4>
            <p style="color:#888;font-size:12px;line-height:1.7">核对用户/供货商余额与流水收支，标出负余额账户，及时发现资金异常。</p>
            <button class="btn btn-sm btn-success" id="secFundBtn"><i class="fa fa-calculator"></i> 开始对账</button>
            <div id="secFundResult" style="margin-top:10px;font-size:12px"></div>
          </div>
        </div>
        <div class="col-sm-6" style="margin-bottom:14px">
          <div style="border:1px solid #e4e7ed;border-radius:6px;padding:14px;height:100%">
            <h4 style="margin:0 0 8px;font-size:15px"><i class="fa fa-trash text-info"></i> 邮件模板缓存</h4>
            <p style="color:#888;font-size:12px;line-height:1.7">改完邮件 HTML 模板后点此清缓存，新模板即时生效，无需等待 TTL 过期。</p>
            <button class="btn btn-sm btn-info" id="secCacheBtn"><i class="fa fa-refresh"></i> 一键清除缓存</button>
            <div id="secCacheResult" style="margin-top:10px;font-size:12px"></div>
          </div>
        </div>
        <div class="col-sm-6" style="margin-bottom:14px">
          <div style="border:1px solid #e4e7ed;border-radius:6px;padding:14px;height:100%">
            <h4 style="margin:0 0 8px;font-size:15px"><i class="fa fa-envelope-o text-primary"></i> 通知场景对照</h4>
            <p style="color:#888;font-size:12px;line-height:1.7">查看每个通知场景对应的模板与三通道开关，减少误配（如签到误发、注册误用验证码模板）。</p>
            <button class="btn btn-sm btn-primary" id="secSceneBtn"><i class="fa fa-list"></i> 查看对照表</button>
            <div id="secSceneResult" style="margin-top:10px;font-size:12px"></div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="text-center sec-foot-note" style="padding:6px 0 16px">
    配置文件 includes/security_config.php<?php if ($cfgMtime): ?> · 最后更新 <?php echo date('Y-m-d H:i:s', $cfgMtime); ?><?php endif; ?>
  </div>
</div>

<script>
(function(){
  var keys = ['csrf_guard','csrf_inject','referer_check','xss_filter','upload_check','tls_verify'];
  var CIRC = 339.29;
  function refresh(){
    var on = 0;
    keys.forEach(function(k){
      var box = document.querySelector('input[name="'+k+'"]');
      if(!box) return;
      var card = document.querySelector('.sec-card[data-card="'+k+'"]');
      var state = card ? card.querySelector('.sec-state') : null;
      if(box.checked){
        on++;
        if(card) card.classList.remove('off');
        if(state){ state.className='sec-state label label-success'; state.textContent='已启用'; }
      }else{
        if(card) card.classList.add('off');
        if(state){ state.className='sec-state label label-default'; state.textContent='已关闭'; }
      }
    });
    var total = keys.length;
    var off = total - on;
    var score = Math.round(on/total*100);
    var color, level, levelLabel, stateText, stateLabel, tip;
    if(score>=100){ color='#18a058'; level='优秀'; levelLabel='label-success'; stateText='全面保护'; stateLabel='label-success'; tip='全站 '+total+' 项代码层防护已启用，系统处于全面保护状态。'; }
    else if(score>=70){ color='#3a9b3a'; level='良好'; levelLabel='label-primary'; stateText='保护中'; stateLabel='label-success'; tip='当前有 '+off+' 项防护关闭，主要防护仍在工作，建议尽快恢复。'; }
    else if(score>=40){ color='#e0a800'; level='注意'; levelLabel='label-warning'; stateText='防护降级'; stateLabel='label-warning'; tip='已有 '+off+' 项防护关闭，存在安全隐患，请排查后重新开启。'; }
    else{ color='#dc2626'; level='高危'; levelLabel='label-danger'; stateText='高风险'; stateLabel='label-danger'; tip='大部分防护已关闭（'+off+'/'+total+'），系统处于高风险状态，请立即恢复！'; }
    var ring=document.getElementById('secRing');
    if(ring){ ring.setAttribute('stroke-dashoffset',(CIRC*(1-score/100)).toFixed(2)); ring.setAttribute('stroke',color); }
    var sn=document.getElementById('secScore'); if(sn){ sn.textContent=score; sn.style.color=color; }
    var kOn=document.getElementById('kpiOn'); if(kOn) kOn.textContent=on;
    var kOff=document.getElementById('kpiOff'); if(kOff) kOff.textContent=off;
    var lb=document.getElementById('secLevelBadge'); if(lb){ lb.className='label '+levelLabel; lb.textContent='防护等级 · '+level; }
    var sb=document.getElementById('secStateBadge'); if(sb){ sb.className='label '+stateLabel; sb.innerHTML='<i class="fa fa-circle"></i> '+stateText; }
    var tp=document.getElementById('secTipText'); if(tp) tp.textContent=tip;
  }
  function setAll(v){
    keys.forEach(function(k){ var box=document.querySelector('input[name="'+k+'"]'); if(box) box.checked=v; });
    refresh();
  }
  document.addEventListener('change',function(e){ if(e.target && e.target.name && keys.indexOf(e.target.name)>=0) refresh(); },true);
  var aOn=document.getElementById('secAllOn'), aOff=document.getElementById('secAllOff');
  if(aOn) aOn.addEventListener('click',function(){ setAll(true); });
  if(aOff) aOff.addEventListener('click',function(){
    if(window.layer && layer.confirm){ layer.confirm('确定关闭全部代码层防护？系统将处于高风险状态。',{ btn:['确定关闭','取消'], title:'提示' },function(idx){ layer.close(idx); setAll(false); }); }
    else if(confirm('确定关闭全部代码层防护？系统将处于高风险状态。')) setAll(false);
  });
  refresh();
})();
</script>

<script>
(function(){
  function api(op, cb){
    var $btn = jQuery;
    jQuery.getJSON('./security_tools.php?do='+op, function(res){ cb(res); }).fail(function(){
      cb({code:-1,msg:'请求失败，请检查登录状态'});
    });
  }
  function esc(s){ return String(s==null?'':s).replace(/[&<>"]/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c];}); }

  // 代码健康自检
  var b1=document.getElementById('secScanBtn');
  if(b1) b1.onclick=function(){
    var box=document.getElementById('secScanResult'); box.innerHTML='<i class="fa fa-spinner fa-spin"></i> 扫描中（全站 PHP）…';
    api('health_scan',function(res){
      if(res.code!==0){ box.innerHTML='<span class="text-danger">'+esc(res.msg)+'</span>'; return; }
      var f=res.findings||[];
      if(!f.length){ box.innerHTML='<span class="text-success"><i class="fa fa-check-circle"></i> 已扫描 '+res.scanned+' 个 PHP 文件，未发现风险模式</span>'; return; }
      var h='<span class="text-warning">已扫描 '+res.scanned+' 个文件，发现 '+f.length+' 处需确认：</span><table class="table table-condensed" style="margin-top:8px"><thead><tr><th>级别</th><th>类型</th><th>文件:行</th><th>说明</th></tr></thead><tbody>';
      f.forEach(function(x){ h+='<tr><td><span class="label '+(x.level==='高'?'label-danger':'label-warning')+'">'+esc(x.level)+'</span></td><td>'+esc(x.type)+'</td><td><code>'+esc(x.file)+(x.line?':'+x.line:'')+'</code></td><td>'+esc(x.desc)+'</td></tr>'; });
      box.innerHTML=h+'</tbody></table>';
    });
  };

  // 资金对账
  var b2=document.getElementById('secFundBtn');
  if(b2) b2.onclick=function(){
    var box=document.getElementById('secFundResult'); box.innerHTML='<i class="fa fa-spinner fa-spin"></i> 对账中…';
    api('fund_reconcile',function(res){
      if(res.code!==0){ box.innerHTML='<span class="text-danger">'+esc(res.msg)+'</span>'; return; }
      var d=res.data;
      function row(label,o){
        var warn=o.neg_count>0?' <span class="label label-danger">'+o.neg_count+' 个负余额</span>':' <span class="label label-success">正常</span>';
        return '<tr><td>'+label+'</td><td>¥'+o.rmb+'</td><td>¥'+o.income+'</td><td>¥'+o.outcome+'</td><td>¥'+o.net+'</td><td>'+warn+'</td></tr>';
      }
      box.innerHTML='<table class="table table-condensed" style="margin-top:6px"><thead><tr><th>账户</th><th>当前余额</th><th>流水收入</th><th>流水支出</th><th>净额</th><th>状态</th></tr></thead><tbody>'
        +row('用户',d.user)+row('供货商',d.sup)+'</tbody></table><small style="color:#999">注：净额与余额含初始/历史数据差异，仅供辅助核对；负余额为确定性异常。</small>';
    });
  };

  // 清缓存
  var b3=document.getElementById('secCacheBtn');
  if(b3) b3.onclick=function(){
    var box=document.getElementById('secCacheResult'); box.innerHTML='<i class="fa fa-spinner fa-spin"></i> 清理中…';
    api('clear_mail_cache',function(res){
      box.innerHTML=res.code===0?'<span class="text-success"><i class="fa fa-check-circle"></i> '+esc(res.msg)+'</span>':'<span class="text-danger">'+esc(res.msg)+'</span>';
    });
  };

  // 场景对照
  var b4=document.getElementById('secSceneBtn');
  if(b4) b4.onclick=function(){
    var box=document.getElementById('secSceneResult'); box.innerHTML='<i class="fa fa-spinner fa-spin"></i> 加载中…';
    api('scene_map',function(res){
      if(res.code!==0){ box.innerHTML='<span class="text-danger">'+esc(res.msg)+'</span>'; return; }
      var rows=res.rows||[];
      var h='<div style="max-height:320px;overflow:auto"><table class="table table-condensed table-striped" style="margin-top:6px"><thead><tr><th>场景</th><th>模板</th><th>通道开关</th></tr></thead><tbody>';
      rows.forEach(function(r){ h+='<tr><td>'+esc(r.name)+'<br><code style="font-size:11px">'+esc(r.scene)+'</code></td><td style="font-size:11px">'+esc(r.templates)+'</td><td style="font-size:11px">'+esc(r.switch)+'</td></tr>'; });
      box.innerHTML=h+'</tbody></table></div>';
    });
  };
})();
</script>
