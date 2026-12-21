<?php

include "../includes/common.php";
$title = "站内通知";
include "./head.php";
if ($islogin == 1) {
} else {
	exit("<script language='javascript'>window.location.href='./login.php';</script>");
}
?>    <div class="col-sm-12 col-md-10 center-block" style="float: none;">
<?php 
adminpermission("message", 1);
$my = isset($_GET["my"]) ? $_GET["my"] : null;
if ($my == "send") {
	?>
<link rel="stylesheet" href="../assets/css/font-awesome.min.css">
<div class="block">
<div class="block-title"><h3 class="panel-title"><i class="fa fa-paper-plane"></i> 给用户发站内信</h3>
<span class="pull-right" style="font-size:12px;font-weight:normal;color:#999">定向发送 · 只有选中的用户能看到，支持多选批量</span></div>
<div style="padding:15px;">
  <div class="form-horizontal">
    <div class="form-group">
      <label class="col-sm-2 control-label">选择用户</label>
      <div class="col-sm-10">
        <div class="input-group" style="margin-bottom:8px;">
          <input type="text" id="msgUserKw" class="form-control" placeholder="输入用户名 / UID / 昵称 / 手机号搜索">
          <span class="input-group-btn"><button class="btn btn-default" type="button" onclick="msgLoadUsers(1)"><i class="fa fa-search"></i> 搜索</button></span>
        </div>
        <div id="msgUserList" style="max-height:280px;overflow:auto;border:1px solid #ddd;border-radius:4px;padding:6px;background:#fff;">
          <div style="padding:20px;text-align:center;color:#999;">加载中...</div>
        </div>
        <div style="margin-top:6px;">
          <label style="font-weight:normal;"><input type="checkbox" id="msgSelectAll" onchange="msgToggleAll(this.checked)"> 全选本页</label>
          <span class="pull-right" id="msgSelectedTip" style="color:#16a085;font-size:13px;">已选择 0 位用户</span>
        </div>
        <div id="msgPager" style="margin-top:8px;"></div>
      </div>
    </div>
    <div class="form-group">
      <label class="col-sm-2 control-label">站内信标题</label>
      <div class="col-sm-10"><input type="text" id="msgSendTitle" class="form-control" maxlength="100" placeholder="请输入标题"></div>
    </div>
    <div class="form-group">
      <label class="col-sm-2 control-label">站内信内容</label>
      <div class="col-sm-10"><textarea id="msgSendContent" class="form-control" rows="6" placeholder="请输入内容，支持 HTML"></textarea></div>
    </div>
    <div class="form-group">
      <div class="col-sm-offset-2 col-sm-10">
        <button type="button" class="btn btn-success btn-block" onclick="msgSendSubmit()" id="msgSendBtn"><i class="fa fa-paper-plane"></i> 发送给选中用户</button>
        <br/><a href="./message.php" class="btn btn-default btn-block">&laquo; 返回通知列表</a>
      </div>
    </div>
  </div>
</div>
</div>
<script>
var msgSelected = {};   // zid -> label
var msgCurPage = 1;
function msgLoadUsers(page){
  msgCurPage = page || 1;
  var kw = $('#msgUserKw').val() || '';
  var box = $('#msgUserList');
  box.html('<div style="padding:20px;text-align:center;color:#999;">加载中...</div>');
  $.ajax({
    url:'ajax.php?act=get_msg_users', type:'GET', dataType:'json',
    data:{kw:kw, page:msgCurPage},
    success:function(res){
      if(res.code!==0){ box.html('<div style="padding:20px;text-align:center;color:#e74c3c;">加载失败：'+(res.msg||'未知错误')+'</div>'); return; }
      if(!res.rows || !res.rows.length){ box.html('<div style="padding:20px;text-align:center;color:#999;">没有找到用户</div>'); $('#msgPager').html(''); return; }
      var h='';
      for(var i=0;i<res.rows.length;i++){
        var u=res.rows[i], zid=u.zid;
        var checked = msgSelected[zid] ? ' checked' : '';
        h+='<label style="display:block;padding:6px 8px;margin:0;border-bottom:1px solid #f2f2f2;cursor:pointer;font-weight:normal;">'+
           '<input type="checkbox" class="msgUChk" value="'+zid+'"'+checked+' onchange="msgOnChk(this)"> '+u.label+'</label>';
      }
      box.html(h);
      // 分页
      var pages=Math.ceil(res.total/20), ph='';
      if(pages>1){
        ph+='<button class="btn btn-xs btn-default" onclick="msgLoadUsers('+(msgCurPage-1)+')"'+(msgCurPage<=1?' disabled':'')+'>上一页</button> ';
        ph+='<span style="margin:0 8px;">第 '+msgCurPage+' / '+pages+' 页</span> ';
        ph+='<button class="btn btn-xs btn-default" onclick="msgLoadUsers('+(msgCurPage+1)+')"'+(msgCurPage>=pages?' disabled':'')+'>下一页</button>';
      }
      $('#msgPager').html(ph);
      $('#msgSelectAll').prop('checked', false);
      msgUpdateTip();
    },
    error:function(){ box.html('<div style="padding:20px;text-align:center;color:#e74c3c;">加载失败，请重试</div>'); }
  });
}
function msgOnChk(el){
  var zid=el.value;
  if(el.checked) msgSelected[zid]=$(el).parent().text().trim();
  else delete msgSelected[zid];
  msgUpdateTip();
}
function msgToggleAll(checked){
  $('.msgUChk').each(function(){
    this.checked=checked;
    var zid=this.value;
    if(checked) msgSelected[zid]=$(this).parent().text().trim();
    else delete msgSelected[zid];
  });
  msgUpdateTip();
}
function msgUpdateTip(){
  var n=Object.keys(msgSelected).length;
  $('#msgSelectedTip').text('已选择 '+n+' 位用户');
}
function msgSendSubmit(){
  var zids=Object.keys(msgSelected);
  var title=$('#msgSendTitle').val().trim();
  var content=$('#msgSendContent').val().trim();
  if(!zids.length){ layer.msg('请先选择接收用户',{icon:5}); return; }
  if(!title){ layer.msg('请填写站内信标题',{icon:5}); return; }
  if(!content){ layer.msg('请填写站内信内容',{icon:5}); return; }
  layer.confirm('确定要给 <b style="color:#e67e22">'+zids.length+'</b> 位用户发送这条站内信吗？',{icon:3,title:'确认发送'},function(idx){
    layer.close(idx);
    var btn=$('#msgSendBtn'); btn.prop('disabled',true).html('<i class="fa fa-spinner fa-spin"></i> 发送中...');
    $.ajax({
      url:'ajax.php?act=send_msg_users', type:'POST', dataType:'json',
      data:{zids:zids.join(','), title:title, content:content},
      success:function(res){
        btn.prop('disabled',false).html('<i class="fa fa-paper-plane"></i> 发送给选中用户');
        if(res.code===0){
          layer.alert('发送成功！'+res.msg,{icon:1},function(){ location.href='./message.php'; });
        }else{
          layer.msg(res.msg||'发送失败',{icon:5});
        }
      },
      error:function(){ btn.prop('disabled',false).html('<i class="fa fa-paper-plane"></i> 发送给选中用户'); layer.msg('请求失败，请重试',{icon:5}); }
    });
  });
}
$(function(){ msgLoadUsers(1); });
</script>
<?php
} elseif ($my == "add") {
	?><div class="block">
<div class="block-title"><h3 class="panel-title">发布新通知</h3></div>
<div class="">
  <form action="./message.php?my=add_submit" method="post" class="form-horizontal" role="form">
    <div class="form-group">
	  <label class="col-sm-2 control-label">通知标题</label>
	  <div class="col-sm-10"><input type="text" name="title" value="" class="form-control"/></div>
	</div><br/>
	<div class="form-group">
	  <label class="col-sm-2 control-label">接收用户类别</label>
	  <div class="col-sm-10"><select class="form-control" name="type"><option value="0">全部用户</option><option value="1">普通用户</option><option value="2">所有分站站长</option><option value="3">普及版站长</option><option value="4">专业版站长</option></select></div>
	</div><br/>
	<div class="form-group">
	  <label class="col-sm-2 control-label">通知内容</label>
	  <div class="col-sm-10"><textarea id="editor_id" class="form-control" name="content" rows="8" style="width:100%;"></textarea></div>
	</div><br/>
	<div class="form-group">
	  <div class="col-sm-offset-2 col-sm-10"><input type="submit" name="submit" value="发布" class="btn btn-primary btn-block"/><br/>
	 </div>
	</div>
  </form>
  <br/><a href="./message.php">>>返回通知列表</a>
</div>
</div>
<script charset="utf-8" src="../assets/kindeditor/kindeditor-all-min.js"></script>
<script charset="utf-8" src="../assets/kindeditor/zh-CN.js"></script>
<script>
        KindEditor.ready(function(K) {
                window.editor = K.create('#editor_id', {
					resizeType : 1,
					allowUpload : false,
					allowPreviewEmoticons : false,
					allowImageUpload : false,
					items : [
						'fontname', 'fontsize', '|', 'forecolor', 'hilitecolor', 'bold', 'italic', 'underline',
						'removeformat','formatblock','hr', '|', 'justifyleft', 'justifycenter', 'justifyright', 'insertorderedlist',
						'insertunorderedlist', '|', 'emoticons', 'image', 'link','unlink', 'code', '|','fullscreen','source','preview']
				});
        });
</script>
<?php 
} elseif ($my == "edit") {
	$id = $_GET["id"];
	$row = $DB->getRow("select * from pre_message where id='" . $id . "' limit 1");
	?><div class="block">
<div class="block-title"><h3 class="panel-title">修改通知</h3></div>
<div class="">
  <form action="./message.php?my=edit_submit&id=<?php echo $id;?>" method="post" class="form-horizontal" role="form">
    <div class="form-group">
	  <label class="col-sm-2 control-label">通知标题</label>
	  <div class="col-sm-10"><input type="text" name="title" value="<?php echo $row["title"];?>" class="form-control"/></div>
	</div><br/>
	<div class="form-group">
	  <label class="col-sm-2 control-label">接收用户类别</label>
	  <div class="col-sm-10">
	  <?php $__touid = intval($row["touid"]); if ($__touid > 0) { ?>
	    <p class="form-control-static"><span class="label label-warning">定向用户 #<?php echo $__touid;?></span> <span style="color:#999;font-size:12px;">（定向接收对象不可在此修改，仅可改标题和内容）</span></p>
	    <input type="hidden" name="type" value="<?php echo intval($row["type"]);?>"/>
	  <?php } else { $__ctype = intval($row["type"]); ?>
	    <select class="form-control" name="type">
	    <?php foreach (array(0=>'全部用户',1=>'普通用户',2=>'所有分站站长',3=>'普及版站长',4=>'专业版站长') as $__tv => $__tl) { ?>
	      <option value="<?php echo $__tv;?>"<?php echo $__ctype === $__tv ? ' selected' : '';?>><?php echo $__tl;?></option>
	    <?php } ?>
	    </select>
	  <?php } ?>
	  </div>
	</div><br/>
	<div class="form-group">
	  <label class="col-sm-2 control-label">通知内容</label>
	  <div class="col-sm-10"><textarea id="editor_id" class="form-control" name="content" rows="8" style="width:100%;"><?php echo htmlspecialchars($row["content"]);?></textarea></div>
	</div><br/>
	<div class="form-group">
	  <div class="col-sm-offset-2 col-sm-10"><input type="submit" name="submit" value="发布" class="btn btn-primary btn-block"/><br/>
	 </div>
	</div>
  </form>
  <br/><a href="./message.php">>>返回通知列表</a>
</div>
</div>
<script>
var items = $("select[default]");
for (i = 0; i < items.length; i++) {
	$(items[i]).val($(items[i]).attr("default")||0);
}
</script>
<script charset="utf-8" src="../assets/kindeditor/kindeditor-all-min.js"></script>
<script charset="utf-8" src="../assets/kindeditor/zh-CN.js"></script>
<script>
        KindEditor.ready(function(K) {
                window.editor = K.create('#editor_id', {
					resizeType : 1,
					allowUpload : false,
					allowPreviewEmoticons : false,
					allowImageUpload : false,
					items : [
						'fontname', 'fontsize', '|', 'forecolor', 'hilitecolor', 'bold', 'italic', 'underline',
						'removeformat','formatblock','hr', '|', 'justifyleft', 'justifycenter', 'justifyright', 'insertorderedlist',
						'insertunorderedlist', '|', 'emoticons', 'image', 'link','unlink', 'code', '|','fullscreen','source','preview']
				});
        });
</script>
<?php 
} elseif ($my == "add_submit") {
	$title = daddslashes($_POST["title"]);
	$type = intval($_POST["type"]);
	$content = daddslashes($_POST["content"]);
	if ($title == NULL || $content == NULL) {
		showmsg("保存错误,请确保每项都不为空!", 3);
	} else {
		$rows = $DB->getRow("select * from pre_message where type='" . $type . "' and title='" . $title . "' limit 1");
		if ($rows) {
			showmsg("通知标题已存在！", 3);
		}
		$sql = "insert into `pre_message` (`type`,`title`,`content`,`addtime`,`active`) values ('" . $type . "','" . $title . "','" . $content . "','" . $date . "','1')";
		if ($DB->exec($sql) !== false) {
			showmsg("发布站内通知成功！<br/><br/><a href=\"./message.php\">>>返回通知列表</a>", 1);
		} else {
			showmsg("发布站内通知失败！" . $DB->error(), 4);
		}
	}
} elseif ($my == "edit_submit") {
	$id = $_GET["id"];
	$rows = $DB->getRow("select * from pre_message where id='" . $id . "' limit 1");
	if (!$rows) {
		showmsg("当前记录不存在！", 3);
	}
	$title = daddslashes($_POST["title"]);
	$type = intval($_POST["type"]);
	$content = daddslashes($_POST["content"]);
	if ($title == NULL || $content == NULL) {
		showmsg("保存错误,请确保每项都不为空!", 3);
	} else {
		if ($DB->exec("UPDATE `pre_message` SET `type`='" . $type . "',`title`='" . $title . "',`content`='" . $content . "' WHERE `id`='" . $id . "'") !== false) {
			showmsg("修改站内通知成功！<br/><br/><a href=\"./message.php\">>>返回通知列表</a>", 1);
		} else {
			showmsg("修改站内通知失败！" . $DB->error(), 4);
		}
	}
} elseif ($my == "delete") {
	$id = $_GET["id"];
	$sql = "DELETE FROM pre_message WHERE id='" . $id . "'";
	if ($DB->exec($sql) !== false) {
		showmsg("删除成功！<br/><br/><a href=\"./message.php\">>>返回通知列表</a>", 1);
	} else {
		showmsg("删除失败！" . $DB->error(), 4);
	}
} else {
	$numrows = $DB->getColumn("SELECT count(*) from pre_message");
	?><div class="block">
<div class="block-title clearfix">
<h2>系统共有 <b><?php echo $numrows;?></b> 个站内通知</h2>
</div>
<a href="./message.php?my=add" class="btn btn-primary"><i class="fa fa-plus"></i>&nbsp;发布新通知</a>
<a href="./message.php?my=send" class="btn btn-success"><i class="fa fa-paper-plane"></i>&nbsp;给用户发站内信</a>
      <div class="table-responsive">
        <table class="table table-striped">
          <thead><tr><th>ID</th><th>通知标题</th><th>接收对象</th><th>发布时间</th><th>已查阅人数</th><th>状态</th><th>操作</th></tr></thead>
          <tbody>
<?php 
	$pagesize = 30;
	$pages = ceil($numrows / $pagesize);
	$page = isset($_GET["page"]) ? intval($_GET["page"]) : 1;
	$offset = $pagesize * ($page - 1);
	$rs = $DB->query("SELECT * FROM pre_message WHERE 1 order by id desc limit " . $offset . "," . $pagesize);
	while ($res = $rs->fetch()) {
		$recv = intval(isset($res['touid']) ? $res['touid'] : 0) > 0
			? '<span class="label label-warning">定向用户 #' . intval($res['touid']) . '</span>'
			: '<span class="label label-info">全体广播</span>';
		echo "<tr><td><b>" . $res["id"] . "</b></td><td>" . $res["title"] . "</td><td>" . $recv . "</td><td>" . $res["addtime"] . "</td><td>" . $res["count"] . "</td><td>" . ($res["active"] == 1 ? "<span class=\"btn btn-xs btn-success\" onclick=\"setActive(" . $res["id"] . ",0)\">显示</span>" : "<span class=\"btn btn-xs btn-warning\" onclick=\"setActive(" . $res["id"] . ",1)\">隐藏</span>") . "</td><td><span class=\"btn btn-xs btn-success\" onclick=\"show(" . $res["id"] . ")\">查看</span>&nbsp;<span class=\"btn btn-xs " . (!empty($res["is_top"]) ? "btn-warning" : "btn-default") . "\" onclick=\"msgToggle(" . $res["id"] . ",'top')\">" . (!empty($res["is_top"]) ? "取消置顶" : "置顶") . "</span>&nbsp;<span class=\"btn btn-xs " . (!empty($res["revoked"]) ? "btn-default" : "btn-danger") . "\" onclick=\"msgToggle(" . $res["id"] . ",'revoke')\">" . (!empty($res["revoked"]) ? "恢复" : "撤回") . "</span>&nbsp;<a href=\"./message.php?my=edit&id=" . $res["id"] . "\" class=\"btn btn-info btn-xs\">编辑</a>&nbsp;<a href=\"./message.php?my=delete&id=" . $res["id"] . "\" class=\"btn btn-xs btn-danger\" onclick=\"return confirm('你确实要删除此记录吗？');\">删除</a></td></tr>";
	}
	?>          </tbody>
        </table>
      </div>
<ul class="pagination"><?php 
	$first = 1;
	$prev = $page - 1;
	$next = $page + 1;
	$last = $pages;
	if ($page > 1) {
		echo "<li><a href=\"message.php?page=" . $first . $link . "\">首页</a></li>";
		echo "<li><a href=\"message.php?page=" . $prev . $link . "\">&laquo;</a></li>";
	} else {
		echo "<li class=\"disabled\"><a>首页</a></li>";
		echo "<li class=\"disabled\"><a>&laquo;</a></li>";
	}
	$start = $page - 10 > 1 ? $page - 10 : 1;
	$end = $page + 10 < $pages ? $page + 10 : $pages;
	for ($i = $start; $i < $page; $i++) {
		echo "<li><a href=\"message.php?page=" . $i . $link . "\">" . $i . "</a></li>";
	}
	echo "<li class=\"disabled\"><a>" . $page . "</a></li>";
	for ($i = $page + 1; $i <= $end; $i++) {
		echo "<li><a href=\"message.php?page=" . $i . $link . "\">" . $i . "</a></li>";
	}
	if ($page < $pages) {
		echo "<li><a href=\"message.php?page=" . $next . $link . "\">&raquo;</a></li>";
		echo "<li><a href=\"message.php?page=" . $last . $link . "\">尾页</a></li>";
	} else {
		echo "<li class=\"disabled\"><a>&raquo;</a></li>";
		echo "<li class=\"disabled\"><a>尾页</a></li>";
	}
	?></ul><?php 
}
?>    </div>
  </div>
</div>

<script src="assets/js/message.js?ver=<?php echo @filemtime(__DIR__.'/assets/js/message.js')?>"></script>
<script>
function msgToggle(id, field){
  var tip = field==='top' ? '确定切换该通知的置顶状态吗？' : '确定切换该通知的撤回状态吗？（撤回后用户将看不到）';
  layer.confirm(tip,{icon:3,title:'操作确认'},function(idx){
    layer.close(idx);
    var load=layer.load(2);
    $.ajax({url:'ajax.php?act=msgToggle',type:'POST',dataType:'json',data:{id:id,field:field},
      success:function(res){ layer.close(load); layer.msg(res.msg||'操作完成',{icon:res.code===0?1:5}); if(res.code===0)setTimeout(function(){location.reload();},1000); },
      error:function(){ layer.close(load); layer.msg('请求失败',{icon:5}); }
    });
  });
}
</script>
</body>
</html>