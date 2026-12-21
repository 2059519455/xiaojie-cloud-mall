<?php
// 本地图片资源管理
// 上传/管理/预览本地图片，供前台模板引用，摆脱第三方图床
include("../includes/common.php");
if ($islogin <> 1) exit("<script language='javascript'>window.location.href='./login.php';</script>");
$title = "本地图片资源管理";
include './head.php';


require_once ROOT . 'includes/lib/OptimizeHelper.php';
\lib\OptimizeHelper::initTables($DB);

$imgDir = ROOT . 'assets/localimg/';
$imgUrl = '../assets/localimg/';
if (!is_dir($imgDir)) @mkdir($imgDir, 0755, true);
$msg = ''; $msgType = 'ok';

// 上传处理（支持批量）
if (isset($_POST['upload']) && !empty($_FILES['file']['name'])) {
    $__files = is_array($_FILES['file']['name'])
        ? array_map(function($n,$e,$t,$s,$er){ return ['name'=>$n,'type'=>$e,'tmp_name'=>$t,'size'=>$s,'error'=>$er]; },
            $_FILES['file']['name'],$_FILES['file']['type'],$_FILES['file']['tmp_name'],$_FILES['file']['size'],$_FILES['file']['error'])
        : [$_FILES['file']];
    $__ok=0; $__fail=0;
    foreach ($__files as $file) {
    if ($file['error'] != 0) { $msg = '上传失败，错误码：' . $file['error']; $msgType = 'bad'; }
    else {
        $allowed = ['image/jpeg','image/png','image/gif','image/webp','image/svg+xml','image/x-icon'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        if (!in_array($mime, $allowed)) { $msg = '不支持的文件类型：' . $mime; $msgType = 'bad'; }
        elseif ($file['size'] > 5 * 1024 * 1024) { $msg = '文件过大，最大 5MB'; $msgType = 'bad'; }
        else {
            $extMap = ['image/jpeg'=>'jpg','image/png'=>'png','image/gif'=>'gif','image/webp'=>'webp','image/svg+xml'=>'svg','image/x-icon'=>'ico'];
            $ext = $extMap[$mime];
            $prefix = preg_replace('/[^a-zA-Z0-9_-]/', '', $_POST['prefix'] ?? '') ?: 'img';
            $filename = $prefix . '_' . date('YmdHis') . '_' . substr(md5(uniqid()), 0, 6) . '.' . $ext;
            $category = preg_replace('/[^a-zA-Z0-9_-]/', '', $_POST['category'] ?? '') ?: 'general';
            if (move_uploaded_file($file['tmp_name'], $imgDir . $filename)) {
                @chmod($imgDir . $filename, 0644);
                try {
                    $DB->exec("INSERT INTO shua_local_images (filename, original_name, category, filesize, mime, admin_user, addtime)
                               VALUES (:fn,:orig,:cat,:size,:mime,:admin,NOW())", [
                        ':fn'=>$filename, ':orig'=>mb_substr($file['name'],0,150), ':cat'=>$category,
                        ':size'=>$file['size'], ':mime'=>$mime,
                        ':admin'=>isset($conf['admin_user'])?$conf['admin_user']:'admin',
                    ]);
                } catch (\Exception $e) {}
                $__ok++;
            } else { $__fail++; }
        }
    }
    }
    $msg = '上传完成：成功 '.$__ok.' 张'.($__fail?'，失败 '.$__fail.' 张':'');
    if($__ok==0){ $msg='上传失败，请检查文件类型/大小'; $msgType='bad'; }
}

// 删除处理
if (isset($_GET['del']) && !empty($_GET['del'])) {
    $fn = basename($_GET['del']);
    if (file_exists($imgDir . $fn)) {
        @unlink($imgDir . $fn);
        try { $DB->exec("DELETE FROM shua_local_images WHERE filename=:fn", [':fn'=>$fn]); } catch (\Exception $e) {}
        $msg = '已删除：' . $fn;
    } else { $msg = '文件不存在'; $msgType = 'bad'; }
}

// 批量导入本地已有图片到库
if (isset($_GET['sync']) && $_GET['sync'] == 1) {
    $n = 0;
    $dh = opendir($imgDir);
    while (($f = readdir($dh)) !== false) {
        if ($f=='.'||$f=='..'||is_dir($imgDir.$f)) continue;
        $exist = $DB->getColumn("SELECT count(*) FROM shua_local_images WHERE filename=:fn", [':fn'=>$f]);
        if (!$exist) {
            $mime = function_exists('mime_content_type') ? mime_content_type($imgDir.$f) : '';
            $DB->exec("INSERT INTO shua_local_images (filename, original_name, category, filesize, mime, admin_user, addtime)
                       VALUES (:fn,:orig,'general',:size,:mime,'system',NOW())", [
                ':fn'=>$f, ':orig'=>$f, ':size'=>filesize($imgDir.$f), ':mime'=>$mime,
            ]);
            $n++;
        }
    }
    closedir($dh);
    $msg = "同步完成，新增 {$n} 张图片";
}

// 图片列表：以数据库为准，兼容目录里未入库的
$filterCat = isset($_GET['cat']) ? trim($_GET['cat']) : '';
$records = $DB->getAll("SELECT * FROM shua_local_images ORDER BY id DESC LIMIT 500");
if ($filterCat !== '') { $records = array_values(array_filter($records, function($r) use ($filterCat){ return ($r['category']??'') === $filterCat; })); }
$allFiles = glob($imgDir . '*');
$inDb = array_column($records, 'filename');
foreach ($allFiles as $fp) {
    $fn = basename($fp);
    if (!in_array($fn, $inDb) && !is_dir($fp)) {
        $records[] = ['id'=>0,'filename'=>$fn,'original_name'=>$fn,'category'=>'目录','filesize'=>filesize($fp),'mime'=>'','addtime'=>date('Y-m-d H:i:s', filemtime($fp))];
    }
}
$siteurl = rtrim($conf['siteurl'] ?? '', '/');
function catLabel($c){
    return ['general'=>'通用','banner'=>'横幅/广告','decor'=>'装饰图','logo'=>'Logo','goods'=>'商品图','pay'=>'支付相关','目录'=>'未归类'][$c] ?? $c;
}
?>
<div class="col-sm-12 col-md-10 center-block" style="float:none;">
    <div class="block">
        <div class="block-title">
            <h2><i class="fa fa-picture-o"></i> 本地图片管理</h2>
            <div class="block-options pull-right">
                <a href="?sync=1" class="btn btn-default btn-sm" onclick="return confirm('将目录中未入库的图片同步到管理列表？')"><i class="fa fa-refresh"></i> 同步目录图片</a>
            </div>
        </div>

        <?php if($msg): ?><div class="alert <?php echo $msgType=='bad'?'alert-danger':'alert-success' ?>" style="font-size:13px"><?php echo htmlspecialchars($msg) ?></div><?php endif; ?>

        <form method="post" enctype="multipart/form-data" class="form-inline" style="margin-bottom:16px;">
            <div class="form-group" style="margin-right:8px;">
                <label class="sr-only">选择图片</label>
                <input type="file" name="file[]" class="form-control input-sm" accept="image/*" multiple required style="width:260px;">
            </div>
            <div class="form-group" style="margin-right:8px;">
                <input type="text" name="prefix" class="form-control input-sm" value="img" placeholder="文件名前缀" style="width:110px;">
            </div>
            <div class="form-group" style="margin-right:8px;">
                <select name="category" class="form-control input-sm">
                    <option value="general">通用</option>
                    <option value="banner">横幅/广告图</option>
                    <option value="decor">装饰图</option>
                    <option value="logo">Logo</option>
                    <option value="goods">商品图</option>
                    <option value="pay">支付相关</option>
                </select>
            </div>
            <button type="submit" name="upload" value="1" class="btn btn-primary btn-sm"><i class="fa fa-upload"></i> 上传</button> <small class="text-muted">可一次选多张</small>
        </form>
        <div class="alert alert-info" style="font-size:12px;">
            <i class="fa fa-info-circle"></i> 分类只是便于自己归类查找的标签，不影响图片功能与前台显示路径。图片保存在 <code>assets/localimg/</code>，前台引用 <code>/assets/localimg/文件名</code>。支持 JPG/PNG/GIF/WebP/SVG/ICO，单张不超过 5MB。
        </div>
    </div>

    <div class="block">
        <div class="block-title">
            <h2><i class="fa fa-th"></i> 图片列表 <small class="text-muted">共 <?php echo count($records) ?> 张</small></h2>
            <div class="block-options pull-right">
                <select class="form-control input-sm" style="width:150px" onchange="if(this.value)location.href='?cat='+this.value;else location.href='images.php'">
                    <option value="">全部分类</option>
                    <?php foreach(['general'=>'通用','banner'=>'横幅/广告','decor'=>'装饰图','logo'=>'Logo','goods'=>'商品图','pay'=>'支付相关'] as $ck=>$cv): ?>
                    <option value="<?php echo $ck ?>" <?php echo $filterCat===$ck?'selected':'' ?>><?php echo $cv ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <?php if(empty($records)): ?>
            <div class="text-center text-muted" style="padding:30px">暂无图片，上传一张试试</div>
        <?php else: ?>
        <div class="row">
        <?php foreach($records as $r): $fn=$r['filename']; $fullUrl = $siteurl ? $siteurl.'/assets/localimg/'.rawurlencode($fn) : '/assets/localimg/'.rawurlencode($fn); ?>
            <div class="col-xs-6 col-sm-4 col-md-3">
                <div class="thumbnail" style="margin-bottom:16px;">
                    <a href="<?php echo $imgUrl . rawurlencode($fn) ?>" target="_blank" style="height:120px;display:flex;align-items:center;justify-content:center;background:#f8fafc;overflow:hidden;">
                        <img src="<?php echo $imgUrl . rawurlencode($fn) ?>" loading="lazy" alt="<?php echo htmlspecialchars($fn) ?>" style="max-width:100%;max-height:100%;object-fit:contain;">
                    </a>
                    <div class="caption" style="padding:8px 10px;">
                        <div title="<?php echo htmlspecialchars($fn) ?>" style="font-weight:600;color:#34495e;word-break:break-all;margin-bottom:6px;font-size:12.5px"><?php echo htmlspecialchars(mb_substr($fn,0,28)) ?></div>
                        <div style="color:#95a5a6;font-size:11px;margin-bottom:8px"><span class="label label-info"><?php echo htmlspecialchars(catLabel($r['category'])) ?></span> · <?php echo round($r['filesize']/1024,1) ?>KB</div>
                        <div class="btn-group btn-group-sm">
                            <a href="javascript:;" class="btn btn-default btn-sm" onclick="copyPath('<?php echo htmlspecialchars($fullUrl, ENT_QUOTES) ?>')">复制路径</a>
                            <a href="javascript:;" class="btn btn-default btn-sm" onclick="showQR('<?php echo htmlspecialchars($fullUrl, ENT_QUOTES) ?>')" title="生成访问二维码"><i class="fa fa-qrcode"></i></a>
                            <a href="<?php echo $imgUrl . rawurlencode($fn) ?>" target="_blank" class="btn btn-default btn-sm">预览</a>
                            <a href="?del=<?php echo rawurlencode($fn) ?>" class="btn btn-danger btn-sm" onclick="return confirm('确认删除 <?php echo htmlspecialchars($fn, ENT_QUOTES) ?>？')">删除</a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>
<script src="../assets/cdn/jquery.qrcode/1.0/jquery.qrcode.min.js"></script>
<script>
function copyPath(t){
  if(navigator.clipboard&&navigator.clipboard.writeText){navigator.clipboard.writeText(t).then(function(){layer.msg('路径已复制');},function(){fallback(t);});}else fallback(t);
}
function showQR(url){
  layer.open({type:1,title:'图片访问二维码',area:'280px',content:'<div id="qrBox" style="padding:18px;text-align:center"></div><div style="padding:0 18px 16px;text-align:center;word-break:break-all;font-size:11px;color:#64748b">'+url+'</div>'});
  $('#qrBox').qrcode({width:200,height:200,text:url});
}
function fallback(t){var i=document.createElement('textarea');i.value=t;document.body.appendChild(i);i.select();document.execCommand('copy');document.body.removeChild(i);layer.msg('路径已复制');}
</script>
