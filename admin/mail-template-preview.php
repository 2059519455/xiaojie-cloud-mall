<?php
include("../includes/common.php");
if ($islogin != 1) {
    exit("<script language='javascript'>window.location.href='./login.php';</script>");
}
adminpermission('set', 1);

$id = intval($_GET['id'] ?? 0);
$tpl = daddslashes(trim($_GET['tpl'] ?? ''));
$scene = daddslashes(trim($_GET['scene'] ?? 'system'));


$all_vars = ['sitename','domain','date','username','email','ip','code','expire','orderid','goodsname','money','kami'];


$customVars = [];
foreach ($_GET as $key => $val) {
    if (strpos($key, 'var_') === 0) {
        $varName = substr($key, 4);
        
        $customVars[$varName] = htmlspecialchars(trim($val), ENT_QUOTES, 'UTF-8');
    }
}


$demoData = [
    'sitename' => $conf['sitename'] ?? '小杰云商城',
    'domain'   => $_SERVER['HTTP_HOST'] ?? '',
    'date'     => $date,
    'username' => '测试用户',
    'email'    => 'test@example.com',
    'ip'       => $clientip,
    'code'     => '123456',
    'expire'   => '5',
    'orderid'  => '202506280001',
    'goodsname'=> 'VIP会员月卡',
    'money'    => '29.99',
    'kami'     => "卡号：ABC123456789\n密码：XYZ987654321",
];

foreach ($customVars as $k => $v) {
    if (!empty($v)) {
        $demoData[$k] = $v;
    }
}

if ($id > 0) {
    $row = $DB->getRow("SELECT * FROM pre_mail_template WHERE id=:id LIMIT 1", [':id' => $id]);
    if (!$row) exit('模板不存在');
    $template_name = $row['name'];
    $template_scene = $row['scene'];
    $template_type = $row['type'];
    $template_subject = $row['subject'];

    if ($row['type'] == 'html' && !empty($row['html_dir'])) {
        
        $html_dir = $row['html_dir'];
        $theme = $row['theme'] ?? 'default';
        if (!preg_match('/^[a-zA-Z0-9_-]+$/', $html_dir)) {
            exit('HTML模板目录名包含非法字符');
        }
        if (!preg_match('/^[a-zA-Z0-9_-]+$/', $theme)) {
            exit('模板主题包含非法字符');
        }
        $html_path = ROOT . 'includes/emailhtml/' . $theme . '/' . $html_dir . '/index.html';
        if (file_exists($html_path)) {
            $content = file_get_contents($html_path);
            $is_html = true;
            $html_dir = $row['html_dir'];
        } else {
            $content = $row['content'];
            $is_html = false;
            $html_dir = '';
        }
    } else {
        $content = $row['content'];
        $is_html = false;
        $html_dir = '';
    }
} elseif (!empty($tpl)) {
    
    if (!preg_match('/^[a-zA-Z0-9_-]+$/', $tpl)) {
        exit('模板名称包含非法字符');
    }
    $html_path = ROOT . 'includes/emailhtml/' . $tpl . '/' . $scene . '/index.html';
    if (!file_exists($html_path)) {
        exit('模板文件不存在');
    }
    $template_name = $tpl;
    $template_scene = $scene;
    $template_type = 'html';
    $template_subject = 'HTML模板预览';
    $content = file_get_contents($html_path);
    $is_html = true;
    $html_dir = $tpl;
    $theme = $tpl; 
} else {
    exit('缺少模板参数');
}

if ($is_html && !empty($html_dir)) {
    $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
    $domain = $_SERVER['HTTP_HOST'] ?? '';
    $theme = $theme ?? 'default';
    $base_url = $protocol . '://' . $domain . '/includes/emailhtml/' . $tpl . '/' . $scene . '/';
    $parent_url = rtrim(dirname($base_url), '/') . '/';

    
    $content = str_replace('src="../', 'src="' . $parent_url, $content);
    $content = str_replace("src='../", "src='" . $parent_url, $content);
    $content = str_replace('href="../', 'href="' . $parent_url, $content);
    $content = str_replace("href='../", "href='" . $parent_url, $content);
    $content = str_replace('url("../', 'url("' . $parent_url, $content);
    $content = str_replace("url('../", "url('" . $parent_url, $content);
    $content = str_replace('url(../', 'url(' . $parent_url, $content);

    
    $content = str_replace('src="./', 'src="' . $base_url, $content);
    $content = str_replace("src='./", "src='" . $base_url, $content);
    $content = str_replace('url("./', 'url("' . $base_url, $content);
    $content = str_replace("url('./", "url('" . $base_url, $content);
    $content = str_replace('url(./', 'url(' . $base_url, $content);
    
    $content = str_replace('href="./style.css', 'href="' . $parent_url . 'style.css', $content);
    $content = str_replace("href='./style.css", "href='" . $parent_url . 'style.css', $content);
    $content = str_replace('href="./', 'href="' . $base_url, $content);
    $content = str_replace("href='./", "href='" . $base_url, $content);

    
    $theme = $theme ?? 'default';
    $css_file = ROOT . 'includes/emailhtml/' . $theme . '/style.css';
    $css_content = '';
    if (file_exists($css_file)) {
        $css_content = @file_get_contents($css_file);
    }
    if (!empty($css_content)) {
        
        $css_content = preg_replace('/\/\*.*?\*\//s', '', $css_content);
        $css_content = preg_replace('/\s+/', ' ', $css_content);
        $css_content = trim($css_content);
        
        $style_tag = '<style type="text/css">' . $css_content . '</style>';
        $content = str_replace('</head>', $style_tag . '</head>', $content);
    }
    
}

preg_match_all('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', $content, $matches);
$vars_found = array_unique($matches[1]);

$preview = $content;
foreach ($demoData as $key => $val) {
    $var_name = trim($key, '{}');
    $preview = str_replace('{' . $var_name . '}', $val, $preview);
}

$unavailable = [];
foreach ($vars_found as $v) {
    if (!isset($demoData[$v]) || empty($demoData[$v])) {
        $unavailable[] = $v;
    }
}

$customUsed = [];
foreach ($customVars as $k => $v) {
    if (!empty($v)) {
        $customUsed[$k] = $v;
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>邮件模板预览 - <?php echo htmlspecialchars($template_name); ?></title>
    <link href="../assets/cdn/twitter-bootstrap/3.4.1/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body{padding:20px; background:#f5f5f5;}
        .preview-box{background:#fff; border:1px solid #ddd; border-radius:4px; padding:20px; min-height:300px;}
        .var-tag{display:inline-block; padding:3px 8px; margin:2px; border-radius:3px; font-size:12px;}
        .var-ok{background:#d4edda; color:#155724;}
        .var-warn{background:#fff3cd; color:#856404;}
        .var-custom{background:#cce5ff; color:#004085;}
        .info-box{background:#e7f3ff; border-left:4px solid #2196F3; padding:15px; margin:15px 0;}
        .custom-box{background:#d4edda; border-left:4px solid #28a745; padding:15px; margin:15px 0;}
        @media (max-width: 768px) {
            body{padding:10px;}
            .preview-box{padding:10px;}
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <h3>邮件模板预览：<?php echo htmlspecialchars($template_name); ?></h3>
        <p>
            <span class="label label-info"><?php echo htmlspecialchars($template_scene); ?></span>
            <?php if($template_type=='html'){ ?>
                <span class="label label-warning">HTML模板</span>
            <?php }else{ ?>
                <span class="label label-default">纯文本</span>
            <?php } ?>
        </p>

        <?php if(!empty($customUsed)){ ?>
        <div class="custom-box">
            <strong><i class="fa fa-edit"></i> 已应用的自定义参数：</strong><br>
            <?php foreach($customUsed as $k => $v){ ?>
            <span class="var-tag var-custom">{<?php echo htmlspecialchars($k); ?>} = <?php echo htmlspecialchars(mb_substr($v, 0, 50)); ?></span>
            <?php } ?>
        </div>
        <?php } ?>

        <div class="row">
            <div class="col-md-8">
                <div class="panel panel-default">
                    <div class="panel-heading">
                        <h4 class="panel-title">邮件正文预览</h4>
                    </div>
                    <div class="panel-body">
                        <p><strong>主题：</strong><?php echo htmlspecialchars($template_subject); ?></p>
                        <hr>
                        <div class="preview-box">
                            <?php if($is_html){ echo $preview; }else{ echo nl2br(htmlspecialchars($preview)); } ?>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="panel panel-default">
                    <div class="panel-heading">
                        <h4 class="panel-title">变量分析</h4>
                    </div>
                    <div class="panel-body">
                        <p><strong>可用变量（所有场景）：</strong></p>
                        <?php foreach($all_vars as $v){ 
                            $isCustom = isset($customUsed[$v]);
                            $hasValue = !empty($demoData[$v]);
                            $class = $isCustom ? 'var-custom' : ($hasValue ? 'var-ok' : 'var-warn');
                        ?>
                        <span class="var-tag <?php echo $class; ?>">{<?php echo $v; ?>}<?php echo $isCustom ? '*' : ''; ?></span>
                        <?php } ?>

                        <hr>
                        <p><strong>模板中发现的所有变量：</strong></p>
                        <?php foreach($vars_found as $v){ 
                            $class = in_array($v, $all_vars) ? (isset($customUsed[$v]) ? 'var-custom' : 'var-ok') : 'var-warn';
                        ?>
                        <span class="var-tag <?php echo $class; ?>">{<?php echo $v; ?>}</span>
                        <?php } ?>

                        <?php if(!empty($unavailable)){ ?>
                        <div class="alert alert-info" style="margin-top:15px;">
                            <strong>以下变量未配置值：</strong><br>
                            <?php echo implode(', ', array_map(function($v){return '{'.$v.'}';}, $unavailable)); ?><br>
                            <small>这些变量在模板中存在，但未提供替换值</small>
                        </div>
                        <?php } ?>

                        <?php if($is_html && !empty($html_dir)){ ?>
                        <div class="info-box">
                            <strong>HTML模板信息</strong><br>
                            目录：<?php echo htmlspecialchars($html_dir); ?><br>
                            路径：/includes/emailhtml/<?php echo htmlspecialchars($tpl); ?>/<?php echo htmlspecialchars($scene); ?>/index.html
                        </div>
                        <?php } ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
