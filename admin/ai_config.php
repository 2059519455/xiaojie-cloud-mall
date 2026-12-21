<?php
// AI 助手设置页
include("../includes/common.php");
$title = 'AI助手设置';
include './head.php';

if ($islogin != 1) {
    exit("<script>window.location.href='./login.php';</script>");
}

$providers = array('deepseek' => 'DeepSeek（深度求索）', 'kimi' => 'Kimi（月之暗面）', 'doubao' => '豆包（火山方舟）');
$cur = isset($conf['ai_provider']) && $conf['ai_provider'] ? $conf['ai_provider'] : 'deepseek';
$model_ph = array(
    'deepseek' => 'deepseek-chat（默认）或 deepseek-reasoner',
    'kimi' => 'kimi-k2.6（默认，15元赠金可用）；moonshot-v1已全线下线勿填；K3需充值',
    'doubao' => '必填：接入点ID，ep- 开头'
);
?>
<style>
.switch-ai input{display:none}
.switch-ai-track{position:relative;display:inline-block;width:44px;height:24px;
    background:#d5dde3;border-radius:12px;transition:background .2s;flex-shrink:0}
.switch-ai-dot{position:absolute;top:2px;left:2px;width:20px;height:20px;border-radius:50%;
    background:#fff;box-shadow:0 1px 3px rgba(0,0,0,.2);transition:left .2s}
.switch-ai input:checked + .switch-ai-track{background:linear-gradient(135deg,#29c6e6,#1bbae1)}
.switch-ai input:checked + .switch-ai-track .switch-ai-dot{left:22px}
.switch-ai-txt{font-size:13px;color:#5a6b7a}
</style>
<div class="row">
    <div class="col-sm-8 col-sm-offset-2">
        <div class="block">
            <div class="block-title"><h2><i class="fa fa-cog"></i> AI 助手设置</h2></div>
            <form class="form-horizontal" onsubmit="return false;">
                <div class="form-group">
                    <label class="col-sm-3 control-label">AI 厂商</label>
                    <div class="col-sm-6">
                        <select id="ai_provider" class="form-control">
                            <?php foreach($providers as $k => $v): ?>
                            <option value="<?php echo $k ?>" <?php echo $cur===$k?'selected':'' ?>><?php echo $v ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group ai-key-row" id="row_deepseek" <?php echo $cur!=='deepseek'?'style="display:none;"':'' ?>>
                    <label class="col-sm-3 control-label">DeepSeek Key</label>
                    <div class="col-sm-6"><input type="text" id="ai_apikey_deepseek" class="form-control" value="<?php echo htmlspecialchars($conf['ai_apikey_deepseek'] ?? '') ?>" placeholder="sk-..."></div>
                </div>
                <div class="form-group ai-key-row" id="row_kimi" <?php echo $cur!=='kimi'?'style="display:none;"':'' ?>>
                    <label class="col-sm-3 control-label">Kimi Key</label>
                    <div class="col-sm-6"><input type="text" id="ai_apikey_kimi" class="form-control" value="<?php echo htmlspecialchars($conf['ai_apikey_kimi'] ?? '') ?>" placeholder="sk-..."></div>
                </div>
                <div class="form-group ai-key-row" id="row_doubao" <?php echo $cur!=='doubao'?'style="display:none;"':'' ?>>
                    <label class="col-sm-3 control-label">豆包 Key</label>
                    <div class="col-sm-6"><input type="text" id="ai_apikey_doubao" class="form-control" value="<?php echo htmlspecialchars($conf['ai_apikey_doubao'] ?? '') ?>" placeholder="火山方舟API Key"></div>
                </div>
                <div class="form-group">
                    <label class="col-sm-3 control-label">模型名</label>
                    <div class="col-sm-6">
                        <input type="text" id="ai_model" class="form-control" value="<?php echo htmlspecialchars($conf['ai_model'] ?? '') ?>" placeholder="<?php echo htmlspecialchars($model_ph[$cur]) ?>">
                        <span class="help-block" id="ai_model_hint"><?php echo htmlspecialchars($model_ph[$cur]) ?></span>
                    </div>
                </div>
                <div class="form-group">
                    <label class="col-sm-3 control-label">自定义API地址</label>
                    <div class="col-sm-6">
                        <input type="text" id="ai_baseurl" class="form-control" value="<?php echo htmlspecialchars($conf['ai_baseurl_' . $cur] ?? '') ?>" placeholder="官方用户留空；中转站/代理用户填网关地址，如 https://api.example.com/v1">
                        <span class="help-block">仅当前所选厂商生效；保存后地址跟随厂商切换（每家可存一个）。</span>
                    </div>
                </div>
                <div class="form-group">
                    <label class="col-sm-3 control-label">全站悬浮助手</label>
                    <div class="col-sm-6">
                        <label class="switch-ai" style="display:flex;align-items:center;gap:10px;cursor:pointer;font-weight:normal;margin:0">
                            <input type="checkbox" id="ai_float_enabled" <?php echo (($conf['ai_float_enabled'] ?? '1') == '1') ? 'checked' : '' ?>>
                            <span class="switch-ai-track"><span class="switch-ai-dot"></span></span>
                            <span class="switch-ai-txt" id="ai_float_txt"></span>
                        </label>
                        <span class="help-block">
                            控制所有后台页面右下角的悬浮 AI 助手（含导航栏入口）。<br>
                            关闭后浮窗不再出现，AI 助手页面本身不受影响，仍可正常使用。
                        </span>
                    </div>
                </div>
                <div class="form-group">
                    <div class="col-sm-offset-3 col-sm-6">
                        <button class="btn btn-primary" id="ai-save-btn"><i class="fa fa-save"></i> 保存设置</button>
                        <button class="btn btn-success" id="ai-test-btn"><i class="fa fa-plug"></i> 测试连接</button>
                        <a href="ai_chat.php" class="btn btn-default"><i class="fa fa-comments"></i> 打开AI助手</a>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
var AI_MODEL_PH = <?php echo json_encode($model_ph, JSON_UNESCAPED_UNICODE) ?>;

// 切换厂商：Key输入框、模型提示、已保存的自定义地址 同步切换
var AI_BASEURL = {
    deepseek: <?php echo json_encode($conf['ai_baseurl_deepseek'] ?? '') ?>,
    kimi: <?php echo json_encode($conf['ai_baseurl_kimi'] ?? '') ?>,
    doubao: <?php echo json_encode($conf['ai_baseurl_doubao'] ?? '') ?>
};
$('#ai_provider').on('change', function() {
    var p = $(this).val();
    $('.ai-key-row').hide();
    $('#row_' + p).show();
    $('#ai_model').attr('placeholder', AI_MODEL_PH[p] || '');
    $('#ai_model_hint').text(AI_MODEL_PH[p] || '');
    $('#ai_baseurl').val(AI_BASEURL[p] || '');
});

// 测试连接：先保存当前表单，再发最小请求
$('#ai-test-btn').on('click', function() {
    var btn = $(this);
    btn.prop('disabled', true);
    var ii = layer.load(2, {shade: [0.1, '#fff']});
    var pdata = {
        ai_provider: $('#ai_provider').val(),
        ai_model: $('#ai_model').val(),
        ai_baseurl: $('#ai_baseurl').val()
    };
    ['deepseek','kimi','doubao'].forEach(function(name){
        var $f = $('#ai_apikey_' + name);
        pdata['ai_apikey_' + name] = $f.length ? $f.val() : '';
    });
    pdata['ai_float_enabled'] = $('#ai_float_enabled').is(':checked') ? 1 : 0;
    $.post('ai/save_settings.php', pdata, function(res) {
        if (res.code !== 0) { layer.close(ii); btn.prop('disabled', false); layer.msg(res.msg, {icon: 2}); return; }
        $.post('ai/test.php', {}, function(t) {
            layer.close(ii); btn.prop('disabled', false);
            if (t.code === 0) layer.alert(t.msg, {icon: 1, title: '连接测试'});
            else layer.alert(t.msg, {icon: 2, title: '连接测试'});
        }, 'json').fail(function(xhr) {
            layer.close(ii); btn.prop('disabled', false);
            layer.msg('测试请求失败：HTTP ' + xhr.status, {icon: 2});
        });
    }, 'json');
});

// 悬浮助手开关：文案联动
function syncFloatTxt(){
    $('#ai_float_txt').text($('#ai_float_enabled').is(':checked') ? '已开启（所有后台页面显示）' : '已关闭（浮窗不显示）');
}
$('#ai_float_enabled').on('change', syncFloatTxt);
syncFloatTxt();

$('#ai-save-btn').on('click', function() {
    // 系统原生加载方式
    var ii = layer.load(2, {shade: [0.1, '#fff']});
    var data = {
        ai_provider: $('#ai_provider').val(),
        ai_model: $('#ai_model').val(),
        ai_baseurl: $('#ai_baseurl').val()
    };
    ['deepseek','kimi','doubao'].forEach(function(name){
        var $f = $('#ai_apikey_' + name);
        data['ai_apikey_' + name] = $f.length ? $f.val() : '';
    });
    data['ai_float_enabled'] = $('#ai_float_enabled').is(':checked') ? 1 : 0;
    $.post('ai/save_settings.php', data, function(res) {
        layer.close(ii);
        if(res.code === 0) layer.msg('保存成功', {icon: 1});
        else layer.msg((res && res.msg) ? res.msg : '保存失败', {icon: 2});
    }, 'json').fail(function(xhr) {
        layer.close(ii);
        var tip = '请求失败：HTTP ' + xhr.status;
        if (xhr.statusText === 'parsererror') {
            var m = (xhr.responseText || '').replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').trim();
            tip = '服务器返回异常：' + m.substring(0, 150);
        } else if (xhr.status === 404) tip = '找不到 ai/save_settings.php，请确认 admin/ai/ 目录已完整上传';
        layer.msg(tip, {icon: 2, time: 6000});
    });
});
</script>
</body>
</html>
