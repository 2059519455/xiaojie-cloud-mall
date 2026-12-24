<?php
// 对接站点管理
include("../includes/common.php");
$title='对接站点管理';
include './head.php';
if($islogin==1){}else exit("<script language='javascript'>window.location.href='./login.php';</script>");

$plugins = \lib\Plugin::getThirdPluginsList();

$my = isset($_GET['my']) ? $_GET['my'] : null;

if($my == 'add')
{
    // 预生成JS字段配置
    $fields_js = [];
    foreach($plugins as $p){
        $cfg = \lib\Plugin::getConfig($p['name']);
        $fields_js[$p['code']] = isset($cfg['input']) ? $cfg['input'] : [];
    }
    $fields_js_json = json_encode($fields_js);
?>
<div class="col-md-12 center-block" style="float: none;">
<div class="block">
<div class="block-title"><h3 class="panel-title">添加对接站点</h3></div>
<div class="">
<form action="./shequlist.php?my=add_submit" method="POST" id="addForm">
<div class="form-group">
<label>对接类型:</label>
<div class="input-group">
<select class="form-control" name="type" id="plugin_type" required onchange="loadPluginFields()">
<option value="">请选择对接类型</option>
<?php
foreach($plugins as $plugin){
    $code = htmlspecialchars($plugin['code']);
    $title = htmlspecialchars($plugin['title']);
    echo '<option value="'.$code.'">'.$title.'</option>';
}
?>
</select>
<span class="input-group-btn">
<button type="button" class="btn btn-default" onclick="refreshPlugins()" title="刷新对接插件列表"><i class="fa fa-refresh"></i> 刷新</button>
</span>
</div>
</div>
<div class="form-group">
<label>网站域名:</label>
<div class="input-group">
<span class="input-group-btn">
<select class="form-control" name="protocol" style="width:auto;min-width:90px;">
<option value="0">http://</option>
<option value="1">https://</option>
</select>
</span>
<input type="text" class="form-control" name="url" value="" placeholder="填写域名，如：www.example.com" required>
</div>
</div>
<div id="dynamic_fields"></div>
<div class="form-group">
<label>备注:</label>
<input type="text" class="form-control" name="remark" value="" placeholder="可填写站点说明、联系人等">
</div>
<div class="form-group">
<label>价格监控:</label>
<select class="form-control" name="monitor">
<option value="0">关闭</option>
<option value="1">开启</option>
</select>
</div>
<div class="form-group">
<label>下单后默认状态:</label>
<select class="form-control" name="default_status">
<option value="0">待处理</option>
<option value="1">已完成</option>
</select>
<span class="help-block">设置该对接站下单后订单的默认状态</span>
</div>
<input type="submit" class="btn btn-primary btn-block" value="确定添加">
</form>
<br/><a href="./shequlist.php">&gt;&gt;返回对接站点列表</a>
</div></div>
</div>
<script>
var pluginFields = <?php echo $fields_js_json;?>;
function loadPluginFields(){
    var type = $("#plugin_type").val();
    if(!type){
        $("#dynamic_fields").html("");
        return;
    }
    var ii = layer.load(1, {shade:[0.1,'#fff']});
    $.get("ajax_shequ.php?act=fields&type="+encodeURIComponent(type), function(data){
        layer.close(ii);
        if(data.code != 0){
            layer.msg(data.msg || "加载字段失败");
            return;
        }
        var fields = data.data || {};
        var html = "";
        for(var key in fields){
            var val = fields[key];
            if(val === false) continue;
            if(key === "url") continue;
            if(typeof val === "object" && val !== null){
                html += '<div class="form-group">';
                html += '<label>' + (key == "auth_type" ? "认证方式" : (key == "paytype" ? "支付方式" : key)) + ':</label>';
                html += '<select class="form-control" name="' + key + '" id="field_' + key + '" onchange="onFieldChange(\'' + key + '\',this.value)">';
                for(var opt in val){
                    html += '<option value="' + opt + '">' + val[opt] + '</option>';
                }
                html += '</select>';
                html += '</div>';
            }else{
                html += '<div class="form-group">';
                html += '<label>' + val + ':</label>';
                html += '<input type="text" class="form-control" name="' + key + '" id="field_' + key + '" placeholder="' + val + '">';
                html += '</div>';
            }
        }
        $("#dynamic_fields").html(html);
        if(fields["auth_type"]){
            onFieldChange("auth_type", $("#field_auth_type").val());
        }
    }, 'json').fail(function(){
        layer.close(ii);
        layer.msg("请求失败");
    });
}
function onFieldChange(key, val){
    if(key == "auth_type"){
        var pwdLabel = $("label[for='field_password']");
        if(val == "rsa"){
            if(pwdLabel.length) pwdLabel.text("RSA私钥:");
            $("#field_password").attr("placeholder", "粘贴RSA私钥内容");
        }else if(val == "md5"){
            if(pwdLabel.length) pwdLabel.text("Secret/密钥:");
            $("#field_password").attr("placeholder", "填写MD5密钥");
        }else{
            if(pwdLabel.length) pwdLabel.text("登录密码:");
            $("#field_password").attr("placeholder", "填写登录密码");
        }
    }
}
function checkConnect(){
    var url = $("input[name='url']").val();
    var protocol = $("select[name='protocol']").val();
    if(!url){
        layer.msg("请先填写网站域名");
        return;
    }
    var fullUrl = (protocol == '1' ? 'https://' : 'http://') + url;
    var ii = layer.load(2, {shade:[0.1,'#fff']});
    $.get("ajax_shequ.php?act=check&url="+encodeURIComponent(fullUrl), function(data){
        layer.close(ii);
        if(data.code == 0){
            layer.alert('目标网站连通性检测成功！<br>HTTP状态码: ' + data.status + '<br>响应时间: ' + data.time + 'ms', {icon:1, title:'连通性检测'});
        }else{
            layer.alert('目标网站连通性检测失败！<br>错误信息: ' + (data.msg || '无法连接'), {icon:2, title:'连通性检测'});
        }
    }, 'json').fail(function(){
        layer.close(ii);
        layer.alert('检测请求失败，请检查网络', {icon:2, title:'连通性检测'});
    });
}
</script>
<?php
}
elseif($my == 'edit')
{
    $id = intval($_GET['id']);
    $row = $DB->getRow("select * from pre_shequ where id=:__cs0 limit 1",array(':__cs0' => $id));
    if(!$row) showmsg('当前记录不存在！',3);
    $type_code = $row['type'];
    if(strpos($type_code, 'third_') === 0){
        $type_code = substr($type_code, 6);
    }
    $plugin = \lib\Plugin::getConfig('third_' . $type_code);
    $plugin_fields = isset($plugin['input']) ? $plugin['input'] : [];
    $auth_type_val = '';
    $password_val = $row['password'];
    if(strpos($password_val, '|') !== false){
        $auth_type_val = substr($password_val, 0, strpos($password_val, '|'));
        $password_val = substr($password_val, strpos($password_val, '|')+1);
    }
?>
<div class="col-md-12 center-block" style="float: none;">
<div class="block">
<div class="block-title"><h3 class="panel-title">修改对接站点</h3></div>
<div class="">
<form action="./shequlist.php?my=edit_submit&id=<?php echo $id;?>" method="POST" id="editForm">
<div class="form-group">
<label>对接类型:</label>
<div class="input-group">
<select class="form-control" name="type" id="plugin_type" required>
<option value="">请选择对接类型</option>
<?php
foreach($plugins as $plugin){
    $code = htmlspecialchars($plugin['code']);
    $title = htmlspecialchars($plugin['title']);
    $selected = ($type_code == $plugin['code']) ? ' selected' : '';
    echo '<option value="'.$code.'"'.$selected.'>'.$title.'</option>';
}
?>
</select>
<span class="input-group-btn">
<button type="button" class="btn btn-default" onclick="refreshPlugins()" title="刷新对接插件列表"><i class="fa fa-refresh"></i> 刷新</button>
</span>
</div>
</div>
<div class="form-group">
<label>网站域名:</label>
<div class="input-group">
<span class="input-group-btn">
<select class="form-control" name="protocol" style="width:auto;min-width:90px;">
<option value="0"<?php if($row['protocol']==0)echo ' selected';?>>http://</option>
<option value="1"<?php if($row['protocol']==1)echo ' selected';?>>https://</option>
</select>
</span>
<input type="text" class="form-control" name="url" value="<?php echo htmlspecialchars($row['url']);?>" placeholder="填写域名，不要带http://或https://" required>
</div>
</div>
<?php
foreach($plugin_fields as $key=>$val){
    if($val===false || $key==='url') continue;
    if(is_array($val)){
        $label_text = ($key=='auth_type') ? '认证方式' : (($key=='paytype') ? '支付方式' : $key);
        echo '<div class="form-group">';
        echo '<label>'.$label_text.':</label>';
        echo '<select class="form-control" name="'. $key.'" id="field_'. $key.'" onchange="onFieldChange(\''. $key.'\',this.value)">';
        foreach($val as $opt=>$optname){
            $selected = ($key=='auth_type' && $auth_type_val==$opt) ? ' selected' : '';
            echo '<option value="'.$opt.'"'.$selected.'>'.$optname.'</option>';
        }
        echo '</select></div>';
    }else{
        echo '<div class="form-group">';
        echo '<label>'.$val.':</label>';
        if($key=='password'){
            echo '<input type="text" class="form-control" name="password" id="field_password" value="'.htmlspecialchars($password_val).'" placeholder="'.$val.'">';
        }else{
            $field_val = isset($row[$key]) ? htmlspecialchars($row[$key]) : '';
            echo '<input type="text" class="form-control" name="'.$key.'" id="field_'.$key.'" value="'.$field_val.'" placeholder="'.$val.'">';
        }
        echo '</div>';
    }
}
?>
<div class="form-group">
<label>备注:</label>
<input type="text" class="form-control" name="remark" value="<?php echo htmlspecialchars($row['remark']);?>" placeholder="可填写站点说明、联系人等">
</div>
<div class="form-group">
<label>价格监控:</label>
<select class="form-control" name="monitor">
<option value="0"<?php if($row['monitor']==0)echo ' selected';?>>关闭</option>
<option value="1"<?php if($row['monitor']==1)echo ' selected';?>>开启</option>
</select>
</div>
<div class="form-group">
<label>下单后默认状态:</label>
<select class="form-control" name="default_status">
<option value="0"<?php if(($row['default_status']??0)==0)echo ' selected';?>>待处理</option>
<option value="1"<?php if(($row['default_status']??0)==1)echo ' selected';?>>已完成</option>
</select>
<span class="help-block">设置该对接站下单后订单的默认状态</span>
</div>
<input type="submit" class="btn btn-primary btn-block" value="确定修改">
</form>
<br/><a href="./shequlist.php">&gt;&gt;返回对接站点列表</a>
<script>
$(function(){
    var authSel = $("#field_auth_type");
    if(authSel.length){
        onFieldChange("auth_type", authSel.val());
    }
});
function onFieldChange(key, val){
    if(key == "auth_type"){
        var pwdLabel = $("label[for='field_password']");
        if(val == "rsa"){
            if(pwdLabel.length) pwdLabel.text("RSA私钥:");
            $("#field_password").attr("placeholder", "粘贴RSA私钥内容");
        }else if(val == "md5"){
            if(pwdLabel.length) pwdLabel.text("Secret/密钥:");
            $("#field_password").attr("placeholder", "填写MD5密钥");
        }else{
            if(pwdLabel.length) pwdLabel.text("登录密码:");
            $("#field_password").attr("placeholder", "填写登录密码");
        }
    }
}
</script>
</div></div>
</div>
<?php
}
elseif($my == 'add_submit')
{
    $type = trim(daddslashes($_POST['type']));
    $url = trim(daddslashes($_POST['url']));
    $protocol = intval($_POST['protocol']);
    $username = trim(daddslashes($_POST['username'] ?? ''));
    $password = trim($_POST['password'] ?? '');
    $paypwd = trim(daddslashes($_POST['paypwd'] ?? ''));
    $paytype = trim(daddslashes($_POST['paytype'] ?? ''));
    $remark = trim(daddslashes($_POST['remark'] ?? ''));
    $monitor = intval($_POST['monitor']);
    $default_status = intval($_POST['default_status'] ?? 0);

    $auth_type = trim(daddslashes($_POST['auth_type'] ?? ''));
    if($auth_type && $type == 'xiaojie' && $password && strpos($password, '|') === false){
        $password = $auth_type . '|' . $password;
    }

    if($type == '' || $url == ''){
        showmsg('保存错误,请确保对接类型和域名都不为空!',3);
    } else {
        $url = preg_replace('/^(https?:\/\/)?/i', '', $url);
        $url = rtrim($url, '/');
        $sql = "INSERT INTO `pre_shequ` (`url`,`username`,`password`,`paypwd`,`paytype`,`type`,`result`,`status`,`remark`,`protocol`,`monitor`,`default_status`) VALUES (:url, :username, :password, :paypwd, :paytype, :type, 1, 0, :remark, :protocol, :monitor, :default_status)";
        $data = [':url'=>$url, ':username'=>$username, ':password'=>$password, ':paypwd'=>$paypwd, ':paytype'=>$paytype, ':type'=>$type, ':remark'=>$remark, ':protocol'=>$protocol, ':monitor'=>$monitor, ':default_status'=>$default_status];
        if($DB->exec($sql, $data)!==false){
            showmsg('添加对接站点成功！<br/><br/><a href="./shequlist.php">&gt;&gt;返回对接站点列表</a>',1);
        }else{
            showmsg('添加对接站点失败！'.$DB->error(),4);
        }
    }
}
elseif($my == 'edit_submit')
{
    $id = intval($_GET['id']);
    $row = $DB->getRow("select id from pre_shequ where id=:__cs0 limit 1",array(':__cs0' => $id));
    if(!$row) showmsg('当前记录不存在！',3);

    $type = trim(daddslashes($_POST['type']));
    $url = trim(daddslashes($_POST['url']));
    $protocol = intval($_POST['protocol']);
    $username = trim(daddslashes($_POST['username'] ?? ''));
    $password = trim($_POST['password'] ?? '');
    $paypwd = trim(daddslashes($_POST['paypwd'] ?? ''));
    $paytype = trim(daddslashes($_POST['paytype'] ?? ''));
    $remark = trim(daddslashes($_POST['remark'] ?? ''));
    $monitor = intval($_POST['monitor']);
    $default_status = intval($_POST['default_status'] ?? 0);

    $auth_type = trim(daddslashes($_POST['auth_type'] ?? ''));
    if($auth_type && $type == 'xiaojie' && $password && strpos($password, '|') === false){
        $password = $auth_type . '|' . $password;
    }

    if($type == '' || $url == ''){
        showmsg('保存错误,请确保对接类型和域名都不为空!',3);
    } else {
        $url = preg_replace('/^(https?:\/\/)?/i', '', $url);
        $url = rtrim($url, '/');
        $sql = "UPDATE `pre_shequ` SET `url`=:url, `username`=:username, `password`=:password, `paypwd`=:paypwd, `paytype`=:paytype, `type`=:type, `remark`=:remark, `protocol`=:protocol, `monitor`=:monitor, `default_status`=:default_status WHERE `id`=:id";
        $data = [':url'=>$url, ':username'=>$username, ':password'=>$password, ':paypwd'=>$paypwd, ':paytype'=>$paytype, ':type'=>$type, ':remark'=>$remark, ':protocol'=>$protocol, ':monitor'=>$monitor, ':default_status'=>$default_status, ':id'=>$id];
        if($DB->exec($sql, $data)!==false){
            showmsg('修改对接站点成功！<br/><br/><a href="./shequlist.php">&gt;&gt;返回对接站点列表</a>',1);
        }else{
            showmsg('修改对接站点失败！'.$DB->error(),4);
        }
    }
}
elseif($my == 'toggle_status')
{
    $id = intval($_GET['id']);
    $row = $DB->getRow("select status from pre_shequ where id=:__cs0 limit 1",array(':__cs0' => $id));
    if(!$row) exit(json_encode(['code'=>-1,'msg'=>'记录不存在']));
    $new_status = $row['status'] == 1 ? 0 : 1;
    $DB->exec("UPDATE pre_shequ SET status=:__cs0 WHERE id=:__cs1",array(':__cs0' => $new_status,':__cs1' => $id));
    exit(json_encode(['code'=>0,'status'=>$new_status]));
}
elseif($my == 'delete')
{
    $id = intval($_GET['id']);
    $count = $DB->getColumn("SELECT COUNT(*) FROM pre_tools WHERE shequ=:__cs0 AND is_curl=2",array(':__cs0' => $id));
    if($count > 0){
        showmsg('该对接站点下还有 '.$count.' 个商品正在使用，无法删除！请先修改或删除相关商品。',3);
    }
    $sql = "DELETE FROM pre_shequ WHERE id='$id'";
    if($DB->exec($sql)!==false){
        showmsg('删除成功！<br/><br/><a href="./shequlist.php">&gt;&gt;返回对接站点列表</a>',1);
    }else{
        showmsg('删除失败！'.$DB->error(),4);
    }
}
else
{
    $numrows = $DB->getColumn("SELECT count(*) from pre_shequ WHERE 1");
?>
    <div class="col-md-12 center-block" style="float: none;">
    <div class="block">
    <div class="block-title clearfix">
    <h2>系统共有 <b><?php echo $numrows;?></b> 个对接站点</h2>
    </div>
    <a href="./shequlist.php?my=add" class="btn btn-primary"><i class="fa fa-plus"></i> 添加对接站点</a>&nbsp;
    <a href="javascript:location.reload()" class="btn btn-default" title="刷新列表"><i class="fa fa-refresh"></i></a>

    <div class="table-responsive" style="margin-top:15px;">
    <table class="table table-striped table-bordered table-vcenter">
    <thead><tr>
    <th>ID</th>
    <th>对接类型</th>
    <th>域名/API地址</th>
    <th>协议</th>
    <th>账号</th>
    <th>价格监控</th>
    <th>备注</th>
    <th>操作</th>
    </tr></thead>
    <tbody>
<?php
    $rs = $DB->query("SELECT * FROM pre_shequ ORDER BY id DESC");
    while($res = $rs->fetch()){
        $type_code = $res['type'];
        if(strpos($type_code, 'third_') === 0) $type_code = substr($type_code, 6);
        $plugin_title = $type_code;
        foreach($plugins as $p){
            if($p['code'] == $type_code){
                $plugin_title = $p['title'];
                break;
            }
        }
        $protocol_str = $res['protocol'] == 1 ? '<span class="label label-success">HTTPS</span>' : '<span class="label label-info">HTTP</span>';
        $status_str = $res['status'] == 1 ? '<span class="label label-danger" style="cursor:pointer;" onclick="toggleStatus('.$res['id'].',this)">异常</span>' : '<span class="label label-success" style="cursor:pointer;" onclick="toggleStatus('.$res['id'].',this)">正常</span>';
        $monitor_str = $res['monitor'] == 1 ? '<span class="label label-primary">开启</span>' : '<span class="label label-default">关闭</span>';
        echo '<tr>
        <td><b>'.$res['id'].'</b></td>
        <td>'.htmlspecialchars($plugin_title).'</td>
        <td style="max-width:200px;word-break:break-all;">'.htmlspecialchars($res['url']).'</td>
        <td>'.$protocol_str.'</td>
        <td>'.htmlspecialchars($res['username']).'</td>
        <td>'.$monitor_str.'</td>
        <td>'.htmlspecialchars($res['remark']).'</td>
        <td>
            <a href="./shequlist.php?my=edit&id='.$res['id'].'" class="btn btn-xs btn-info">编辑</a>
            <a href="javascript:void(0)" class="btn btn-xs btn-danger" onclick="delShequ('.$res['id'].')">删除</a>
        </td>
        </tr>';
    }
?>
    </tbody>
    </table>
    </div>
    </div>
    </div>
    <script>
    function refreshPlugins(){
    var ii = layer.load(1, {shade:[0.1,'#fff']});
    $.get("ajax_shequ.php?act=plugins", function(data){
        layer.close(ii);
        if(data.code == 0){
            var options = '<option value="">请选择对接类型</option>';
            for(var i=0; i<data.plugins.length; i++){
                var p = data.plugins[i];
                options += '<option value="'+p.code+'">'+p.title+'</option>';
            }
            $("#plugin_type").html(options);
            $("#dynamic_fields").html("");
            layer.msg('插件列表已刷新', {icon:1});
        }else{
            layer.msg(data.msg || '刷新失败', {icon:2});
        }
    }, 'json').fail(function(){
        layer.close(ii);
        layer.msg('请求失败', {icon:2});
    });
}
function delShequ(id){
        layer.confirm('确定要删除该对接站点吗？<br>如果有商品正在使用此对接，将无法删除。', {btn:['确定','取消'], icon:3, title:'提示'}, function(){
            location.href = './shequlist.php?my=delete&id=' + id;
        });
    }
    </script>
<?php }?>
</body>
</html>
