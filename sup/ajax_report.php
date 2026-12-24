<?php
// 供货商举报 · 证据图片上传接口（前台专用）
// 登录检测：使用「用户中心」会员登录态（$islogin2 / $userrow），与供货商登录态（$islogin3）完全无关。
// 开关：后台「设置 → 供货商相关配置 → 举报上传图片」（sup_report_pic），关闭后不允许上传。
require __DIR__ . '/bootstrap.php';

@header('Content-Type: application/json; charset=UTF-8');

global $conf, $islogin2, $userrow;

if (!function_exists('checkRefererHost') || !checkRefererHost()) {
    echo json_encode(array('code' => 403, 'msg' => '来源校验失败，请刷新页面重试'), JSON_UNESCAPED_UNICODE);
    exit;
}

$act = isset($_GET['act']) ? trim((string)$_GET['act']) : '';
if ($act !== 'upload') {
    echo json_encode(array('code' => -1, 'msg' => '无效的操作'), JSON_UNESCAPED_UNICODE);
    exit;
}

// 后台开关：举报上传图片
$picOn = isset($conf['sup_report_pic']) ? intval($conf['sup_report_pic']) : 1;
if ($picOn !== 1) {
    echo json_encode(array('code' => -1, 'msg' => '未开启举报上传图片功能'), JSON_UNESCAPED_UNICODE);
    exit;
}

// 登录检测：用户中心（会员）登录态，不做供货商登录检测
if (empty($islogin2) || empty($userrow) || empty($userrow['zid'])) {
    echo json_encode(array('code' => -1, 'msg' => '请先登录用户中心后再上传证据图片'), JSON_UNESCAPED_UNICODE);
    exit;
}

if (!isset($_POST['do']) || $_POST['do'] !== 'upload') {
    echo json_encode(array('code' => -1, 'msg' => '无效的操作'), JSON_UNESCAPED_UNICODE);
    exit;
}
if (empty($_FILES['file']) || !isset($_FILES['file']['tmp_name']) || !is_uploaded_file($_FILES['file']['tmp_name'])) {
    echo json_encode(array('code' => -1, 'msg' => '请选择要上传的图片'), JSON_UNESCAPED_UNICODE);
    exit;
}
if (intval($_FILES['file']['error']) !== UPLOAD_ERR_OK) {
    echo json_encode(array('code' => -1, 'msg' => '上传失败，错误码：' . intval($_FILES['file']['error'])), JSON_UNESCAPED_UNICODE);
    exit;
}

// 大小限制 2MB
$maxSize = 2 * 1024 * 1024;
if (intval($_FILES['file']['size']) <= 0 || intval($_FILES['file']['size']) > $maxSize) {
    echo json_encode(array('code' => -1, 'msg' => '文件大小不能超过2MB！'), JSON_UNESCAPED_UNICODE);
    exit;
}

// 真实图片类型校验（防止伪造扩展名）
// 服务器未启用 exif 扩展，统一走 detect_image_type()（内部用 getimagesize 判定）
$tmp = $_FILES['file']['tmp_name'];
$imgType = detect_image_type($tmp);
if ($imgType <= 0) {
    echo json_encode(array('code' => -1, 'msg' => '请上传真实的图片文件！'), JSON_UNESCAPED_UNICODE);
    exit;
}
$allowedTypes = array(IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP, IMAGETYPE_BMP);
if (!in_array($imgType, $allowedTypes, true)) {
    echo json_encode(array('code' => -1, 'msg' => '只允许上传 JPG、PNG、GIF、WEBP、BMP 格式的真实图片'), JSON_UNESCAPED_UNICODE);
    exit;
}
// 扩展名与真实类型一致校验
$extMap = array(
    IMAGETYPE_JPEG => 'jpg',
    IMAGETYPE_PNG  => 'png',
    IMAGETYPE_GIF  => 'gif',
    IMAGETYPE_WEBP => 'webp',
    IMAGETYPE_BMP  => 'bmp',
);
$ext = $extMap[$imgType];
$fileExt = strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION));
$allowExt = array('jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp');
if (!in_array($fileExt, $allowExt, true)) {
    echo json_encode(array('code' => -1, 'msg' => '只允许上传 JPG、PNG、GIF、WEBP、BMP 格式的图片文件！'), JSON_UNESCAPED_UNICODE);
    exit;
}

// 保存到 assets/img/report/
$dir = 'assets/img/report/';
$absDir = ROOT . $dir;
if (!is_dir($absDir)) {
    @mkdir($absDir, 0755, true);
}
if (!is_dir($absDir) || !is_writable($absDir)) {
    echo json_encode(array('code' => -1, 'msg' => '上传失败，图片目录不可写'), JSON_UNESCAPED_UNICODE);
    exit;
}
$filename = md5(uniqid((string)mt_rand(), true) . $userrow['zid'] . $tmp . microtime(true)) . '.' . $ext;
$fileurl = $dir . $filename;
if (!@copy($tmp, ROOT . $fileurl)) {
    echo json_encode(array('code' => -1, 'msg' => '上传失败，请确保有本地写入权限'), JSON_UNESCAPED_UNICODE);
    exit;
}
@chmod(ROOT . $fileurl, 0644);

echo json_encode(array('code' => 0, 'msg' => 'succ', 'data' => array('url' => $fileurl)), JSON_UNESCAPED_UNICODE);
exit;
