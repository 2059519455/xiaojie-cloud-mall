<?php
// 后台API配置页面
include("../includes/common.php");
$title='API配置管理';
include './head.php';
if($islogin==1){}else exit("<script language='javascript'>window.location.href='./login.php';</script>");

$api_md5 = $conf['api_md5_enabled'] ?? '1';
$api_rsa = $conf['api_rsa_enabled'] ?? '1';
$max_keys = $conf['api_max_keys_per_user'] ?? '5';
$log_enabled = $conf['api_log_enabled'] ?? '1';
$rate_limit = $conf['api_rate_limit'] ?? '100';
?>
<div class="col-sm-12 col-md-10 center-block" style="float:none;">
    <div class="block">
        <div class="block-title">
            <h2><i class="fa fa-plug"></i> API对接配置</h2>
        </div>
        <form class="form-horizontal" id="configForm">
            <div class="form-group">
                <label class="col-sm-3 control-label">MD5签名对接</label>
                <div class="col-sm-6">
                    <select name="api_md5_enabled" class="form-control">
                        <option value="1" <?php echo $api_md5=='1'?'selected':''; ?>>开启</option>
                        <option value="0" <?php echo $api_md5=='0'?'selected':''; ?>>关闭</option>
                    </select>
                    <span class="help-block">关闭后所有MD5签名认证接口将拒绝访问</span>
                </div>
            </div>
            <div class="form-group">
                <label class="col-sm-3 control-label">RSA签名对接</label>
                <div class="col-sm-6">
                    <select name="api_rsa_enabled" class="form-control">
                        <option value="1" <?php echo $api_rsa=='1'?'selected':''; ?>>开启</option>
                        <option value="0" <?php echo $api_rsa=='0'?'selected':''; ?>>关闭</option>
                    </select>
                    <span class="help-block">关闭后所有RSA签名认证接口将拒绝访问</span>
                </div>
            </div>
            <div class="form-group">
                <label class="col-sm-3 control-label">每用户最大API KEY数</label>
                <div class="col-sm-6">
                    <input type="number" name="api_max_keys_per_user" class="form-control" value="<?php echo $max_keys; ?>" min="1" max="50">
                    <span class="help-block">每个分站/用户最多可创建的API KEY数量</span>
                </div>
            </div>
            <div class="form-group">
                <label class="col-sm-3 control-label">API请求日志</label>
                <div class="col-sm-6">
                    <select name="api_log_enabled" class="form-control">
                        <option value="1" <?php echo $log_enabled=='1'?'selected':''; ?>>开启</option>
                        <option value="0" <?php echo $log_enabled=='0'?'selected':''; ?>>关闭</option>
                    </select>
                    <span class="help-block">开启后会记录所有API请求到 shua_api_logs 表</span>
                </div>
            </div>
            <div class="form-group">
                <label class="col-sm-3 control-label">频率限制(次/分钟)</label>
                <div class="col-sm-6">
                    <input type="number" name="api_rate_limit" class="form-control" value="<?php echo $rate_limit; ?>" min="10" max="10000">
                    <span class="help-block">单个IP每分钟最大请求次数</span>
                </div>
            </div>
            <div class="form-group">
                <div class="col-sm-offset-3 col-sm-6">
                    <button type="button" class="btn btn-primary" id="saveBtn"><i class="fa fa-save"></i> 保存配置</button>
                </div>
            </div>
        </form>

        <hr>
        <h4><i class="fa fa-info-circle"></i> 对接说明</h4>
        <div class="well">
            <p><b>开发文档：</b><code><?php echo $siteurl; ?>api/index.html</code></p>
            <p><b>接口入口：</b><code><?php echo $siteurl; ?>api/index.php</code></p>
            <p><b>MD5认证参数：</b><code>apikey</code> + <code>timestamp</code> + <code>sign</code></p>
            <p><b>RSA认证参数：</b><code>zid</code> + <code>timestamp</code> + <code>sign_type=RSA</code> + <code>sign</code></p>
            <p><b>用户管理入口：</b>用户中心 &rarr; 对接配置</p>
        </div>
    </div>
</div>

<script>
$(function(){
    $('#saveBtn').click(function(){
        var loadIndex = layer.load(1, {shade: [0.3, '#000']});
        $.ajax({
            url: 'api_config_ajax.php',
            type: 'POST',
            data: $('#configForm').serialize(),
            dataType: 'json',
            success: function(res){
                layer.close(loadIndex);
                if(res.code == 1){
                    layer.msg(res.msg, {icon: 1, time: 1500}, function(){
                        location.reload();
                    });
                }else{
                    layer.alert(res.msg || '保存失败', {icon: 2, title: '错误'});
                }
            },
            error: function(xhr, status, error){
                layer.close(loadIndex);
                layer.alert('网络错误：' + error, {icon: 2, title: '错误'});
            }
        });
    });
});
</script>
</body>
</html>
