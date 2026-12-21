<?php
include("../includes/common.php");
include_once("../includes/mail_scene_map.php");
$title = "邮件模板管理";
include "./head.php";
if ($islogin == 1) {
} else {
    exit("<script language='javascript'>window.location.href='./login.php';</script>");
}
adminpermission('set', 1);

// 模板三分类：管理后台 / 用户中心 / 供货商
$groups = array('admin'=>'管理后台','user'=>'用户中心','supplier'=>'供货商');
$curGroup = isset($_GET['group']) ? $_GET['group'] : 'user';
if(!isset($groups[$curGroup])) $curGroup = 'user';
require_once ROOT . 'includes/lib/NotifyCenter.php';
?>
<div class="col-xs-12 col-sm-10 col-lg-8 center-block" style="float: none;">
    <div class="block">
        <div class="block-title clearfix">
            <h2 class="pull-left">邮件模板管理</h2>
            <ul class="nav nav-tabs" style="margin-bottom:12px;clear:both;">
                <?php foreach($groups as $gk=>$gn){ ?>
                <li class="<?php echo $curGroup===$gk?'active':'';?>"><a href="./mail-template.php?group=<?php echo $gk;?>"><?php echo $gn;?></a></li>
                <?php } ?>
            </ul>
            <a href="javascript:addTemplate()" class="btn btn-primary btn-sm pull-right"><i class="fa fa-plus"></i> 新增模板</a>
            <a href="./mail-html-template.php" class="btn btn-info btn-sm pull-right" style="margin-right:10px;"><i class="fa fa-folder-open"></i> HTML模板管理</a>
        </div>
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead><tr>
                    <th>ID</th>
                    <th>模板名称</th>
                    <th>场景</th>
                    <th>类型</th>
                    <th>主题</th>
                    <th>默认</th>
                    <th>状态</th>
                    <th>操作</th>
                </tr></thead>
                <tbody>
                <?php
                $groupScenes = \lib\NotifyCenter::scenesByGroup($curGroup);
                $sceneKeys = array_keys($groupScenes);
                if($sceneKeys){
                    $phs = array(); $bind = array();
                    foreach($sceneKeys as $i=>$sk){ $phs[] = ':s'.$i; $bind[':s'.$i] = $sk; }
                    $in = implode(',', $phs);
                    $rs = $DB->query("SELECT * FROM pre_mail_template WHERE scene IN ($in) ORDER BY id DESC", $bind);
                }else{
                    $rs = $DB->query("SELECT * FROM pre_mail_template WHERE 1=0 ORDER BY id DESC");
                }
                $__cnt = 0;
                while($row = $rs->fetch()){
                    $__cnt++;
                    $scene_name = isset($groupScenes[$row['scene']]) ? $groupScenes[$row['scene']]['name'] : mail_scene_name($row['scene']);
                    $is_preset = ($row['id'] <= 9);
                ?>
                <tr>
                    <td><?php echo $row['id'];?></td>
                    <td><?php echo htmlspecialchars($row['name']);?></td>
                    <td><span class="label label-info"><?php echo $scene_name;?></span></td>
                    <td>
                        <?php if($row['type']=='html'){ ?>
                            <span class="label label-warning">HTML</span>
                            <?php if($row['html_dir']){ ?><small class="text-muted">(<?php echo htmlspecialchars($row['html_dir']);?>)</small><?php } ?>
                        <?php }else{ ?>
                            <span class="label label-default">纯文本</span>
                        <?php } ?>
                    </td>
                    <td><?php echo htmlspecialchars(mb_substr($row['subject'],0,30));?></td>
                    <td><?php echo $row['is_default']==1?'<span class="label label-success">是</span>':'<span class="label label-default">否</span>';?></td>
                    <td><?php echo $row['status']==1?'<span class="label label-success">启用</span>':'<span class="label label-danger">禁用</span>';?></td>
                    <td>
                        <a href="javascript:editTemplate(<?php echo $row['id'];?>)" class="btn btn-xs btn-info">编辑</a>
                        <a href="javascript:previewTemplate(<?php echo $row['id'];?>)" class="btn btn-xs btn-primary">预览</a>
                        <?php if($row['is_default']==0){?><a href="javascript:setDefault(<?php echo $row['id'];?>)" class="btn btn-xs btn-success">设为默认</a><?php }?>
                        <a href="javascript:delTemplate(<?php echo $row['id'];?>)" class="btn btn-xs btn-danger">删除</a>
                    </td>
                </tr>
                <?php } ?>
                <?php if($__cnt==0){ ?><tr><td colspan="8" style="text-align:center;color:#999;padding:24px;">【<?php echo $groups[$curGroup];?>】分类下暂无邮件模板，点击右上角「新增模板」即可为该场景添加。系统未配置时使用内置默认文案。</td></tr><?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function addTemplate(){
    var w = $(window).width();
    var h = $(window).height();
    var area = w > 768 ? ['800px', '90%'] : ['95%', '85%'];
    layer.open({
        type: 2,
        title: '新增邮件模板',
        shadeClose: true,
        maxmin: true,
        area: area,
        content: './mail-template-edit.php?group=<?php echo $curGroup;?>',
        success: function(layero, index){
            var iframe = layero.find('iframe');
            iframe.css('overflow', 'auto');
        }
    });
}
function editTemplate(id){
    var w = $(window).width();
    var h = $(window).height();
    var area = w > 768 ? ['800px', '90%'] : ['95%', '85%'];
    layer.open({
        type: 2,
        title: '编辑邮件模板',
        shadeClose: true,
        maxmin: true,
        area: area,
        content: './mail-template-edit.php?id='+id,
        success: function(layero, index){
            // 确保 iframe 内容可滚动
            var iframe = layero.find('iframe');
            iframe.css('overflow', 'auto');
        }
    });
}
function previewTemplate(id){
    layer.open({
        type: 2,
        title: '预览邮件模板',
        shadeClose: true,
        area: ['90%', '90%'],
        content: './mail-template-preview.php?id='+id
    });
}
function setDefault(id){
    $.ajax({
        type: 'POST',
        url: 'ajax.php?act=mailTemplateDefault',
        data: {id: id},
        dataType: 'json',
        success: function(data){
            layer.alert(data.msg, function(){location.reload();});
        }
    });
}
function delTemplate(id){
    layer.confirm('确定删除此模板吗？', function(){
        $.ajax({
            type: 'POST',
            url: 'ajax.php?act=mailTemplateDel',
            data: {id: id},
            dataType: 'json',
            success: function(data){
                layer.alert(data.msg, function(){location.reload();});
            }
        });
    });
}
</script>
