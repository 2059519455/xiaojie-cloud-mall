<?php
// 小杰云商城后台 · 短信模板管理（列表 + layer 弹窗编辑）
include "../includes/common.php";
$title = "短信模板";
include "./head.php";
if ($islogin == 1) {
} else {
    exit("<script language='javascript'>window.location.href='./login.php';</script>");
}
adminpermission('set', 2);

require_once ROOT . 'includes/lib/SmsSender.php';

// 模板三分类：管理后台 / 用户中心 / 供货商
$groups = array('admin'=>'管理后台','user'=>'用户中心','supplier'=>'供货商');
$curGroup = isset($_GET['group']) ? $_GET['group'] : 'user';
if(!isset($groups[$curGroup])) $curGroup = 'user';

$allRows = $DB->getAll("SELECT * FROM pre_sms_template ORDER BY id ASC");
$rows = array();
foreach($allRows as $r){
    if(\lib\SmsSender::templateGroup($r['scene']) === $curGroup) $rows[] = $r;
}
$defs = \lib\SmsSender::templatesByGroup($curGroup);
?>
<style>
.sms-tpl-head{display:flex;flex-wrap:wrap;align-items:center;gap:8px;}
.sms-tpl-head h3{margin:0;flex:1 1 auto;font-size:16px;}
.sms-tpl-actions{display:flex;flex-wrap:wrap;gap:6px;}
.sms-tpl-actions .btn{margin:0;}
.sms-tpl-alert{word-break:break-word;overflow-wrap:break-word;line-height:1.9;font-size:12.5px;}
.sms-tpl-alert code{word-break:break-all;}
@media (max-width: 767px){
  .sms-tpl-head h3{flex:1 1 100%;margin-bottom:6px;}
  .sms-tpl-actions{width:100%;}
  .sms-tpl-actions .btn{flex:1 1 auto;text-align:center;padding:6px 4px;}
  .panel-heading{padding:10px 12px;}
  .table>thead>tr>th,.table>tbody>tr>td{padding:8px 6px;font-size:12px;white-space:nowrap;}
}
</style>
<div class="col-xs-12 col-md-12 center-block" style="float: none;">
  <div class="panel panel-info">
    <div class="panel-heading">
      <ul class="nav nav-tabs" style="margin-bottom:10px;clear:both;">
        <?php foreach($groups as $gk=>$gn){ ?>
        <li class="<?php echo $curGroup===$gk?'active':'';?>"><a href="./sms_template.php?group=<?php echo $gk;?>"><?php echo $gn;?></a></li>
        <?php } ?>
      </ul>
      <div class="sms-tpl-head">
        <h3 class="panel-title">短信模板列表</h3>
        <span class="sms-tpl-actions">
          <a href="javascript:editTpl('','<?php echo $curGroup;?>')" class="btn btn-primary btn-xs"><i class="fa fa-plus"></i> 新增模板</a>
          <a href="javascript:mcloudManage()" class="btn btn-warning btn-xs"><i class="fa fa-cloud"></i> 平台签名/模板</a>
          <a href="sms_setting.php" class="btn btn-default btn-xs"><i class="fa fa-cog"></i> 通知设置</a>
        </span>
      </div>
    </div>
    <div class="table-responsive">
    <table class="table table-striped table-bordered">
      <thead><tr><th>场景</th><th>名称</th><th class="hidden-xs">模板ID</th><th>状态</th><th>操作</th></tr></thead>
      <tbody>
      <?php if (empty($rows)): ?><tr><td colspan="5" style="text-align:center;color:#999;padding:24px;">【<?php echo $groups[$curGroup];?>】分类下暂无短信模板，点击右上角“新增模板”添加；未配置的场景使用内置默认文案</td></tr>
      <?php else: foreach ($rows as $r): ?>
        <tr>
          <td><code><?php echo htmlspecialchars($r['scene']); ?></code></td>
          <td><?php echo htmlspecialchars($r['title']); ?></td>
          <td class="hidden-xs"><?php echo htmlspecialchars($r['template_id'] ?: '-'); ?></td>
          <td><?php echo $r['status'] ? '<span class="label label-success">启用</span>' : '<span class="label label-default">停用</span>'; ?></td>
          <td>
            <a href="javascript:editTpl(<?php echo $r['id']; ?>)" class="btn btn-primary btn-xs"><i class="fa fa-edit"></i></a>
            <a href="javascript:delTpl(<?php echo $r['id']; ?>)" class="btn btn-danger btn-xs"><i class="fa fa-trash"></i></a>
          </td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody>
    </table>
    </div>
  </div>

  <div class="alert alert-info sms-tpl-alert">
    <b>当前模板库：</b>按业务场景配置（验证码 / 登录 / 注册 / 改密 / 订单 / 工单 / 退款 / 绑定 / 实名 / 告警等）。系统业务场景自动映射到语义对应的模板，例如注册通知→<code>registration_success</code>、登录提醒→<code>login_sms_remind</code>、新订单(客户)→<code>order_create</code>、新订单(管理员)→<code>admin_new_order</code>、工单→<code>submit_ticket</code>；验证码场景（带 code 变量）统一走 <code>code</code> 模板。
  </div>
  <div class="alert alert-info sms-tpl-alert">
    <b>可用变量：</b>
    验证码 <code>{code}</code>；站点 <code>{system_website_name}</code>（同 <code>{sitename}</code>）；时间 <code>{time}</code>；用户 <code>{username}</code>；密码 <code>{client_password}</code>；
    订单 <code>{order_id}</code>（同 orderid） <code>{order_amount}</code> / <code>{order_total_fee}</code>（同 money） <code>{product_name}</code>（同 goodsname） <code>{product_price}</code> <code>{product_binlly_cycle}</code>（同 paytype） <code>{order_create_time}</code>；
    账单 <code>{invoiceid}</code> <code>{total}</code>；工单 <code>{subject}</code>（同 title）；告警 <code>{channel}</code> <code>{reason}</code>。
    <br><span style="color:#999">说明：新增模板文案可用任意 <code>{变量名}</code>，发送时由业务层提供的变量自动替换；未提供的值会留空。MC云/阿里云提交时 <code>{变量}</code> 自动转 <code>${变量}</code>，腾讯云转 <code>{1}</code> 数字占位符。</span>
  </div>
</div>

<script>
var isMobile = (document.documentElement.clientWidth || window.innerWidth || 375) < 768;
function mcloudManage(){
  layer.open({type:2,title:'短信平台签名与模板管理',shadeClose:true,maxmin:true,area:isMobile?['96%','92%']:['94%','90%'],content:'sms_platform.php'});
}
function editTpl(id, group){
  layer.open({
    type: 2,
    title: id ? '编辑短信模板' : '新增短信模板',
    shadeClose: true,
    maxmin: true,
    area: isMobile ? ['96%', '92%'] : ['92%', '88%'],
    content: 'sms_template_edit.php' + (id ? '?id='+id : (group ? '?group='+group : ''))
  });
}
function delTpl(id){
  layer.confirm('确定删除该模板？删除后该场景回退到内置默认文案。', {icon:3}, function(idx){
    $.post('ajax.php?act=smsTemplateDel', {id:id}, function(d){
      layer.close(idx);
      if(d.code==0){ layer.msg(d.msg,{icon:1},function(){location.reload();}); }
      else layer.alert(d.msg,{icon:2});
    },'json');
  });
}
</script>
