<?php
include("../includes/common.php");
include_once("../includes/mail_scene_map.php");
$title = "邮件发送日志";
include "./head.php";
?>
<style>
html[data-theme="dark"] .alert-warning{background:#3a2f15;border-color:#6b5420;color:#e8d08a;}
html[data-theme="dark"] .alert-warning a{color:#ffd76b;}
html[data-theme="dark"] .block,
html[data-theme="dark"] .table,
html[data-theme="dark"] .table>thead>tr>th,
html[data-theme="dark"] .table>tbody>tr>td{background:#16212f!important;color:#dbe4ef!important;border-color:#26344a!important;}
html[data-theme="dark"] .table-striped>tbody>tr:nth-of-type(odd){background:#1a2735!important;}
html[data-theme="dark"] .block-title,
html[data-theme="dark"] .block-title h2{background:#16212f!important;color:#dbe4ef!important;border-color:#26344a!important;}
html[data-theme="dark"] .form-control{background:#0f1926;color:#dbe4ef;border-color:#314158;}
</style>
<?php
if ($islogin == 1) {
} else {
    exit("<script language='javascript'>window.location.href='./login.php';</script>");
}
adminpermission('set', 1);

$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$page = max(1, $page);
$limit = 20;
$start = ($page - 1) * $limit;

$where = '';
$params = [];
if(isset($_GET['scene']) && !empty($_GET['scene'])){
    $where .= "scene=:scene AND ";
    $params[':scene'] = $_GET['scene'];
}
if(isset($_GET['status']) && $_GET['status'] !== ''){
    $where .= "status=:status AND ";
    $params[':status'] = intval($_GET['status']);
}
if(isset($_GET['keyword']) && !empty($_GET['keyword'])){
    $where .= "(to_email LIKE :kw OR subject LIKE :kw) AND ";
    $params[':kw'] = '%' . $_GET['keyword'] . '%';
}
if($where) $where = substr($where, 0, -4);

$total = $DB->getColumn("SELECT COUNT(*) FROM pre_mail_log".($where?" WHERE $where":""), $params);
$pages = ceil($total / $limit);

// 失败原因诊断：按 result 关键词归类
$failGroups = array(
    '配置缺失/未配置' => 0, '连接/超时失败' => 0, '认证失败' => 0, '被限流' => 0, '黑名单拦截' => 0, '其他' => 0,
);
$failRows = $DB->getAll("SELECT result FROM pre_mail_log WHERE status=0 ORDER BY id DESC LIMIT 500");
foreach ($failRows as $fr) {
    $r = $fr['result'] ?? '';
    if (stripos($r, '未配置') !== false || stripos($r, '配置') !== false) $failGroups['配置缺失/未配置']++;
    elseif (stripos($r, '认证') !== false || stripos($r, 'auth') !== false || stripos($r, '密码') !== false) $failGroups['认证失败']++;
    elseif (stripos($r, '限流') !== false || stripos($r, '频繁') !== false || stripos($r, '上限') !== false) $failGroups['被限流']++;
    elseif (stripos($r, '黑名单') !== false || stripos($r, '限制发送') !== false) $failGroups['黑名单拦截']++;
    elseif (stripos($r, '超时') !== false || stripos($r, '连接') !== false || stripos($r, 'could not') !== false || stripos($r, 'failed') !== false) $failGroups['连接/超时失败']++;
    else $failGroups['其他']++;
}
$hasConfigIssue = !empty($conf['mail_name']) && empty($conf['mail_pwd']) ? false : (empty($conf['mail_name']) || empty($conf['mail_pwd']));
?>
<div class="col-xs-12 col-sm-10 col-lg-8 center-block" style="float: none;">
    <?php if ($hasConfigIssue && intval($conf['mail_cloud'] ?? 0) === 0): ?>
    <div class="alert alert-warning" style="line-height:1.8">
        <i class="fa fa-exclamation-triangle"></i> <b>诊断提示：</b>检测到发信邮箱账号或授权码未配置，这是验证码/发卡/告警邮件发送失败的最常见原因。请到 <a href="mail.php"><b>邮件系统配置</b></a> 补全账号与授权码。
    </div>
    <?php endif; ?>
    <?php if (!empty($failRows)): ?>
    <div class="block" style="margin-bottom:15px">
        <div class="block-title"><h2>失败原因诊断 <small style="font-weight:normal;color:#999">（最近 <?php echo count($failRows); ?> 条失败记录归类）</small></h2></div>
        <div style="padding:12px 16px">
            <?php foreach ($failGroups as $label => $cnt): if ($cnt <= 0) continue; ?>
            <span class="label <?php echo $label==='配置缺失/未配置'?'label-danger':($label==='认证失败'?'label-warning':'label-default'); ?>" style="margin:0 8px 8px 0;font-size:13px;padding:6px 10px"><?php echo $label; ?>：<?php echo $cnt; ?></span>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
    <div class="block">
        <div class="block-title clearfix">
            <h2 class="pull-left">邮件发送日志</h2>
            <div class="pull-right" style="margin-right:10px;">
                <button type="button" class="btn btn-success btn-sm" onclick="exportMailLog()"><i class="fa fa-download"></i> 导出CSV</button>
                <button type="button" class="btn btn-warning btn-sm" onclick="clearFailLogs()"><i class="fa fa-trash"></i> 清理失败日志</button>
            </div>
            <form class="form-inline pull-right" method="get" action="">
                <select name="scene" class="form-control input-sm">
                    <option value="">全部场景</option>
                    <option value="register"<?php echo $_GET['scene']=='register'?' selected':'';?>>注册</option>
                    <option value="login"<?php echo $_GET['scene']=='login'?' selected':'';?>>登录</option>
                    <option value="findpwd"<?php echo $_GET['scene']=='findpwd'?' selected':'';?>>找回密码</option>
                    <option value="findpass"<?php echo $_GET['scene']=='findpass'?' selected':'';?>>找回密码</option>
                    <option value="bind"<?php echo $_GET['scene']=='bind'?' selected':'';?>>绑定邮箱</option>
                    <option value="changebind"<?php echo $_GET['scene']=='changebind'?' selected':'';?>>换绑通知</option>
                    <option value="order"<?php echo $_GET['scene']=='order'?' selected':'';?>>订单通知</option>
                    <option value="workorder"<?php echo $_GET['scene']=='workorder'?' selected':'';?>>工单通知</option>
                    <option value="workorder_reply"<?php echo $_GET['scene']=='workorder_reply'?' selected':'';?>>工单回复</option>
                    <option value="query"<?php echo $_GET['scene']=='query'?' selected':'';?>>订单查询</option>
                    <option value="faka"<?php echo $_GET['scene']=='faka'?' selected':'';?>>卡密发货</option>
                    <option value="system"<?php echo $_GET['scene']=='system'?' selected':'';?>>系统通知</option>
                </select>
                <select name="status" class="form-control input-sm">
                    <option value="">全部状态</option>
                    <option value="1"<?php echo $_GET['status']==='1'?' selected':'';?>>成功</option>
                    <option value="0"<?php echo $_GET['status']==='0'?' selected':'';?>>失败</option>
                </select>
                <input type="text" name="keyword" class="form-control input-sm" placeholder="邮箱/主题" value="<?php echo htmlspecialchars($_GET['keyword']??'');?>">
                <button type="submit" class="btn btn-primary btn-sm"><i class="fa fa-search"></i> 搜索</button>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-striped">
                <thead><tr>
                    <th>ID</th>
                    <th>场景</th>
                    <th>收件邮箱</th>
                    <th>主题</th>
                    <th>模板ID</th>
                    <th>状态</th>
                    <th>结果</th>
                    <th>IP</th>
                    <th>发送时间</th>
                    <th>操作</th>
                </tr></thead>
                <tbody>
                <?php
                $rs = $DB->query("SELECT * FROM pre_mail_log".($where?" WHERE $where":"")." ORDER BY id DESC LIMIT $start, $limit", $params);
                while($row = $rs->fetch()){
                ?>
                <tr>
                    <td><?php echo $row['id'];?></td>
                    <td><span class="label label-info"><?php echo mail_scene_name($row['scene']);?></span></td>
                    <td><?php echo htmlspecialchars($row['to_email']);?></td>
                    <td><?php echo htmlspecialchars(mb_substr($row['subject'],0,40));?></td>
                    <td><?php echo $row['template_id'];?></td>
                    <td><?php echo $row['status']==1?'<span class="label label-success">成功</span>':'<span class="label label-danger">失败</span>';?></td>
                    <td><?php echo htmlspecialchars(mb_substr($row['result'],0,30));?></td>
                    <td><?php echo $row['ip'];?></td>
                    <td><?php echo $row['addtime'];?></td>
                    <td><a href="javascript:viewDetail(<?php echo $row['id'];?>)" class="btn btn-xs btn-info">详情</a><?php if($row['status']==0){?> <a href="javascript:resendMail(<?php echo $row['id'];?>)" class="btn btn-xs btn-success">重发</a><?php }?></td>
                </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>
        <?php if($pages>1){?>
        <div class="text-center">
            <ul class="pagination">
                <li<?php if($page==1)echo ' class="disabled"';?>><a href="?<?php echo http_build_query(array_merge($_GET,['page'=>max(1,$page-1)]));?>">上一页</a></li>
                <?php for($i=max(1,$page-2);$i<=min($pages,$page+2);$i++){?>
                <li<?php if($i==$page)echo ' class="active"';?>><a href="?<?php echo http_build_query(array_merge($_GET,['page'=>$i]));?>"><?php echo $i;?></a></li>
                <?php }?>
                <li<?php if($page==$pages)echo ' class="disabled"';?>><a href="?<?php echo http_build_query(array_merge($_GET,['page'=>min($pages,$page+1)]));?>">下一页</a></li>
            </ul>
        </div>
        <?php }?>
    </div>
</div>

<script>
function viewDetail(id){
    var screenWidth = $(window).width();
    var screenHeight = $(window).height();
    var popupWidth = screenWidth < 768 ? "96%" : "800px";
    var popupHeight = screenWidth < 768 ? (screenHeight * 0.85) + "px" : "600px";
    layer.open({
        type: 2,
        title: '邮件详情',
        shadeClose: true,
        area: [popupWidth, popupHeight],
        maxmin: true,
        scrollbar: true,
        content: './mail-log-detail.php?id='+id
    });
}
function resendMail(id){
  layer.confirm('确定重新发送这封邮件吗？',{icon:3,title:'重发确认'},function(idx){
    layer.close(idx);
    var load=layer.load(2);
    $.ajax({url:'ajax.php?act=mailLogResend',type:'POST',dataType:'json',data:{id:id},
      success:function(res){ layer.close(load); layer.msg(res.msg||'操作完成',{icon:res.code===0?1:5}); if(res.code===0)setTimeout(function(){location.reload();},1200); },
      error:function(){ layer.close(load); layer.msg('请求失败',{icon:5}); }
    });
  });
}
function clearFailLogs(){
  layer.confirm('确定清理全部发送失败的日志记录吗？此操作不可恢复。',{icon:3,title:'清理确认'},function(idx){
    layer.close(idx);
    var load=layer.load(2);
    $.ajax({url:'ajax.php?act=mailLogClear',type:'POST',dataType:'json',data:{status:0},
      success:function(res){ layer.close(load); layer.msg(res.msg||'操作完成',{icon:res.code===0?1:5}); if(res.code===0)setTimeout(function(){location.reload();},1200); },
      error:function(){ layer.close(load); layer.msg('请求失败',{icon:5}); }
    });
  });
}
function exportMailLog(){
  var qs = window.location.search.replace(/^\?/,'');
  layer.msg('正在生成CSV...',{icon:16,time:800});
  window.location.href = 'ajax.php?act=mailLogExport&'+qs;
}
</script>
