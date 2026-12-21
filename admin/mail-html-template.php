<?php
include("../includes/common.php");
$title = "HTML邮件模板管理";
include "./head.php";
if ($islogin == 1) {
} else {
    exit("<script language='javascript'>window.location.href='./login.php';</script>");
}
adminpermission('set', 1);

$html_base = ROOT . 'includes/emailhtml/';
$templates = [];

if (is_dir($html_base)) {
    $dirs = array_filter(glob($html_base . '*'), 'is_dir');
    foreach ($dirs as $dir) {
        $dir_name = basename($dir);

        
        $sub_dirs = array_filter(glob($dir . '/*'), 'is_dir');
        $has_subdirs = count($sub_dirs) > 0;

        if ($has_subdirs) {
            
            $scenes = [];
            foreach ($sub_dirs as $sub_dir) {
                $scene_name = basename($sub_dir);
                $scene_index = $sub_dir . '/index.html';
                $scenes[] = [
                    'name' => $scene_name,
                    'has_index' => file_exists($scene_index),
                    'path' => $dir_name . '/' . $scene_name
                ];
            }

            
            $images = [];
            foreach ($sub_dirs as $sub_dir) {
                $all_files = glob($sub_dir . '/*');
                foreach ($all_files as $file) {
                    if (is_file($file)) {
                        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
                        if (in_array($ext, ['png', 'jpg', 'jpeg', 'gif', 'webp', 'svg'])) {
                            $images[] = [
                                'name' => basename($file),
                                'path' => 'includes/emailhtml/' . $dir_name . '/' . basename($sub_dir) . '/' . basename($file),
                                'size' => round(filesize($file) / 1024, 2) . ' KB'
                            ];
                        }
                    }
                }
            }

            
            $preview = '';
            $first_scene = reset($sub_dirs);
            if ($first_scene) {
                $index_file = $first_scene . '/index.html';
                if (file_exists($index_file)) {
                    $content = file_get_contents($index_file);
                    preg_match('/<title>(.*?)<\/title>/i', $content, $title_match);
                    $preview = [
                        'title' => $title_match[1] ?? '无标题',
                        'size' => round(filesize($index_file) / 1024, 2) . ' KB',
                        'content' => $content
                    ];
                }
            }

            $templates[] = [
                'name' => $dir_name,
                'has_index' => true,
                'images' => $images,
                'preview' => $preview,
                'modify_time' => date('Y-m-d H:i:s', filemtime($dir)),
                'scenes' => $scenes,
                'is_new_structure' => true
            ];
        } else {
            
            $index_file = $dir . '/index.html';
            $has_index = file_exists($index_file);

            $images = [];
            $all_files = glob($dir . '/*');
            foreach ($all_files as $file) {
                if (is_file($file)) {
                    $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
                    if (in_array($ext, ['png', 'jpg', 'jpeg', 'gif', 'webp', 'svg'])) {
                        $images[] = [
                            'name' => basename($file),
                            'path' => 'includes/emailhtml/' . $dir_name . '/' . basename($file),
                            'size' => round(filesize($file) / 1024, 2) . ' KB'
                        ];
                    }
                }
            }

            $preview = '';
            if ($has_index) {
                $content = file_get_contents($index_file);
                preg_match('/<title>(.*?)<\/title>/i', $content, $title_match);
                $preview = [
                    'title' => $title_match[1] ?? '无标题',
                    'size' => round(filesize($index_file) / 1024, 2) . ' KB',
                    'content' => $content
                ];
            }

            $templates[] = [
                'name' => $dir_name,
                'has_index' => $has_index,
                'images' => $images,
                'preview' => $preview,
                'modify_time' => date('Y-m-d H:i:s', filemtime($dir)),
                'scenes' => [],
                'is_new_structure' => false
            ];
        }
    }
}
?>
<div class="col-xs-12 col-sm-10 col-lg-8 center-block" style="float: none;">
    <div class="block">
        <div class="block-title clearfix">
            <h2 class="pull-left">HTML邮件模板管理</h2>
            <a href="javascript:location.reload()" class="btn btn-info btn-sm pull-right"><i class="fa fa-refresh"></i> 刷新</a>
            <a href="./mail-template.php" class="btn btn-default btn-sm pull-right" style="margin-right:10px;"><i class="fa fa-arrow-left"></i> 返回邮件模板</a>
        </div>
        <div class="alert alert-info">
            <i class="fa fa-info-circle"></i> 
            HTML模板存放在 <code>/includes/emailhtml/</code> 目录下，每个模板一个独立目录，目录内必须包含 <code>index.html</code> 作为邮件正文。
            图片等资源直接放在同级目录，HTML中使用 <code>./xxx.png</code> 相对路径引用。
        </div>

        <?php if (empty($templates)) { ?>
        <div class="alert alert-warning">暂无HTML模板，请在 /includes/emailhtml/ 目录下创建模板文件夹</div>
        <?php } else { ?>

        <div class="row">
            <?php foreach ($templates as $tpl) { ?>
            <div class="col-md-6">
                <div class="panel panel-default">
                    <div class="panel-heading">
                        <h3 class="panel-title">
                            <i class="fa fa-folder-open"></i> <?php echo htmlspecialchars($tpl['name']); ?>
                            <?php if ($tpl['has_index']) { ?>
                                <span class="label label-success pull-right">可用</span>
                            <?php } else { ?>
                                <span class="label label-danger pull-right">缺少index.html</span>
                            <?php } ?>
                        </h3>
                    </div>
                    <div class="panel-body">
                        <p><strong>修改时间：</strong><?php echo $tpl['modify_time']; ?></p>
                        <?php if ($tpl['has_index']) { ?>
                        <p><strong>标题：</strong><?php echo htmlspecialchars($tpl['preview']['title']); ?></p>
                        <p><strong>大小：</strong><?php echo $tpl['preview']['size']; ?></p>
                        <?php } ?>

                        <?php if (!empty($tpl['scenes'])) { ?>
                        <p><strong>包含场景：</strong></p>
                        <div class="list-group" style="margin-bottom:10px;">
                            <?php foreach ($tpl['scenes'] as $scene) { ?>
                            <div class="list-group-item" style="padding:5px 10px;font-size:12px;">
                                <span class="badge" style="background:<?php echo $scene['has_index']?'#5cb85c':'#d9534f';?>"><?php echo $scene['has_index']?'有文件':'缺文件';?></span>
                                <?php echo htmlspecialchars($scene['name']); ?>
                                <code style="font-size:11px;"><?php echo htmlspecialchars($scene['path']); ?></code>
                            </div>
                            <?php } ?>
                        </div>
                        <?php } ?>

                        <?php if (!empty($tpl['images'])) { ?>
                        <p><strong>资源文件：</strong></p>
                        <div class="row">
                            <?php foreach ($tpl['images'] as $img) { ?>
                            <div class="col-xs-4">
                                <a href="/<?php echo $img['path']; ?>" target="_blank" class="thumbnail">
                                    <img src="/<?php echo $img['path']; ?>" alt="<?php echo htmlspecialchars($img['name']); ?>" style="height:80px; object-fit:cover;">
                                    <div class="caption text-center" style="padding:5px;">
                                        <small><?php echo htmlspecialchars($img['name']); ?><br><?php echo $img['size']; ?></small>
                                    </div>
                                </a>
                            </div>
                            <?php } ?>
                        </div>
                        <?php } ?>

                        <?php if ($tpl['has_index']) { ?>
                        <?php $firstScene = !empty($tpl['scenes']) ? $tpl['scenes'][0]['name'] : ''; ?>
<button type="button" class="btn btn-primary btn-sm btn-block" onclick="previewTemplate('<?php echo $tpl['name']; ?>', '<?php echo $firstScene; ?>')">
                            <i class="fa fa-eye"></i> 预览模板效果
                        </button>
                        <?php } ?>
                    </div>
                </div>
            </div>
            <?php } ?>
        </div>

        <?php } ?>
    
</div>
</div>


<script src="../assets/cdn/twitter-bootstrap/3.4.1/js/bootstrap.min.js"></script>
<script>
// 各场景的可用变量
var sceneVars = {
    'register':  ['sitename','domain','date','username','email','ip','code','expire'],
    'login':     ['sitename','domain','date','username','email','ip','code','expire'],
    'findpwd':   ['sitename','domain','date','username','email','ip','code','expire'],
    'bind':      ['sitename','domain','date','username','email','ip','code','expire'],
    'order':     ['sitename','domain','date','username','email','ip','orderid','goodsname','money'],
    'faka':      ['sitename','domain','date','username','email','ip','orderid','goodsname','money','kami'],
    'workorder': ['sitename','domain','date','username','email','ip'],
    'query':     ['sitename','domain','date','username','email','ip','code','expire'],
    'system':    ['sitename','domain','date','username','email','ip']
};

// 变量标签
var varLabels = {
    'sitename': '站点名称', 'domain': '域名', 'date': '时间', 'username': '用户名',
    'email': '邮箱', 'ip': 'IP地址', 'code': '验证码', 'expire': '有效期(分钟)',
    'orderid': '订单号', 'goodsname': '商品名', 'money': '金额', 'kami': '卡密内容'
};

// 默认值
var demoData = {
    'sitename': '<?php echo addslashes($conf["sitename"] ?? "小杰云商城"); ?>',
    'domain': '<?php echo addslashes($_SERVER["HTTP_HOST"] ?? ""); ?>',
    'date': '<?php echo addslashes($date); ?>',
    'username': '测试用户',
    'email': 'test@example.com',
    'ip': '192.168.1.1',
    'code': '123456',
    'expire': '5',
    'orderid': '202506280001',
    'goodsname': 'VIP会员月卡',
    'money': '29.99',
    'kami': '卡号：ABC123456789\n密码：XYZ987654321'
};

function previewTemplate(tplName, sceneName) {
    // 先获取模板变量列表
    $.ajax({
        url: 'ajax.php?act=getHtmlTemplateVars',
        type: 'POST',
        data: {tpl: tplName, scene: sceneName},
        dataType: 'json',
        success: function(res) {
            if (res.code == 0) {
                showPreviewForm(tplName, res.data.vars_found);
            } else {
                layer.alert(res.msg || '获取模板变量失败', {icon: 2, area: 'auto'});
            }
        },
        error: function() {
            layer.alert('请求失败', {icon: 2, area: 'auto'});
        }
    });
}

function showPreviewForm(tplName, varsFound) {
    // 根据屏幕宽度自适应弹窗尺寸
    var w = $(window).width();
    var h = $(window).height();
    var area = w > 768 ? ['500px', '80%'] : ['95%', '85%'];

    var html = '<form id="previewForm" style="padding:10px;">' +
        '<div class="form-group">' +
            '<label>选择场景：</label>' +
            '<select name="scene" id="previewScene" class="form-control">' +
                '<option value="register">用户注册（验证码场景）</option>' +
                '<option value="login">邮箱登录（验证码场景）</option>' +
                '<option value="findpwd">找回密码（验证码场景）</option>' +
                '<option value="bind">绑定邮箱（验证码场景）</option>' +
                '<option value="order">订单通知</option>' +
                '<option value="faka">卡密发货</option>' +
                '<option value="workorder">工单通知</option>' +
                '<option value="query">订单查询（验证码场景）</option>' +
                '<option value="system">系统通知</option>' +
            '</select>' +
        '</div>' +
        '<div class="form-group">' +
            '<label>自定义参数（留空使用默认值）：</label>' +
            '<div id="varInputs" style="max-height:300px;overflow-y:auto;">'

    // 只显示模板实际包含的变量
    for (var i = 0; i < varsFound.length; i++) {
        var v = varsFound[i];
        var label = varLabels[v] || v;
        var defaultVal = demoData[v] || '';
        html += '<div class="row" style="margin-bottom:8px;">' +
            '<div class="col-xs-4" style="padding-top:7px;text-align:right;">' +
                '<label style="font-size:13px;font-weight:normal;">' + label + ' <code>{' + v + '}</code></label>' +
            '</div>' +
            '<div class="col-xs-8">' +
                '<input type="text" name="var_' + v + '" class="form-control input-sm" placeholder="默认: ' + defaultVal.replace(/"/g, '&quot;') + '" value="' + defaultVal.replace(/"/g, '&quot;') + '">' +
            '</div>' +
        '</div>';
    }

    html += '</div></div></form>';

    layer.open({
        type: 1,
        title: '预览模板：' + tplName,
        area: area,
        shadeClose: true,
        content: html,
        // 修复：添加 success 回调，场景切换时动态更新变量
        success: function(layero, index) {
            $(document).off('change', '#previewScene').on('change', '#previewScene', function(){
                updatePreviewVars();
            });
            updatePreviewVars();
        },
        btn: ['确定预览', '取消'],
        yes: function(index, layero) {
            // 收集参数
            var params = {tpl: tplName, scene: $('#previewScene').val()};
            $('#varInputs input').each(function(){
                var name = $(this).attr('name');
                var val = $(this).val().trim();
                if (val) {
                    params[name] = val;
                }
            });

            // 构建 URL
            var url = 'mail-template-preview.php?' + $.param(params);

            // 在新窗口打开
            window.open(url, '_blank');
            layer.close(index);
        }
    });
}
        // 修复：添加 updatePreviewVars 函数，场景切换时动态更新变量
        function updatePreviewVars() {
            var scene = $('#previewScene').val();
            var demoData = {
                'sitename': '<?php echo addslashes($conf['sitename'] ?? '小杰云商城'); ?>',
                'domain': '<?php echo addslashes($_SERVER['HTTP_HOST'] ?? ''); ?>',
                'date': '<?php echo addslashes($date); ?>',
                'username': '测试用户',
                'email': 'test@example.com',
                'ip': '<?php echo addslashes($clientip); ?>',
                'code': '123456',
                'expire': '5',
                'orderid': '202506280001',
                'goodsname': 'VIP会员月卡',
                'money': '29.99',
                'kami': '卡号：ABC123456789\n密码：XYZ987654321'
            };

            if (scene === 'register' || scene === 'login' || scene === 'findpwd' || scene === 'bind' || scene === 'query') {
                demoData.code = '654321';
                demoData.expire = '10';
            } else if (scene === 'order') {
                demoData.orderid = '202506280002';
                demoData.goodsname = '测试商品';
                demoData.money = '99.99';
            } else if (scene === 'faka') {
                demoData.orderid = '202506280003';
                demoData.goodsname = '卡密商品';
                demoData.money = '19.99';
                demoData.kami = '卡号：TEST123456\n密码：PASS789012';
            } else if (scene === 'workorder') {
                demoData.username = '工单用户';
            }

            $('#varInputs input').each(function(){
                var name = $(this).attr('name');
                if (name && name.indexOf('var_') === 0) {
                    var varName = name.substring(4);
                    if (demoData[varName]) {
                        $(this).attr('placeholder', '默认: ' + demoData[varName]);
                        if (!$(this).val()) {
                            $(this).val(demoData[varName]);
                        }
                    }
                }
            });
        }
</script>
</body>
</html>