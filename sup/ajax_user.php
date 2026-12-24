<?php
// 供货商用户操作接口（全新重写）
// 保留全部原功能：setpwd/getfakatool/msg/msginfo/msg_read_all/recharge/uploadimg/sup_tixian_note
require __DIR__ . '/bootstrap.php';

use sup\Auth;
use sup\Render;
use sup\Audit;
use sup\Money;

$act = isset($_GET['act']) ? daddslashes($_GET['act']) : null;
@header('Content-Type: application/json; charset=UTF-8');
if (!checkRefererHost()) Render::json(403, 'Forbidden');
if (!Auth::isLogin()) Render::json(-1, '未登录');

$sup = Auth::row();
$sid = Auth::sid();

switch ($act) {
case 'setpwd':
    if (substr($sup['user'], 0, 3) != 'qq_') Render::json(-1, '请勿重复提交');
    $user = trim(htmlspecialchars(strip_tags(daddslashes($_POST['user']))));
    $pwd = trim(htmlspecialchars(strip_tags(daddslashes($_POST['pwd']))));
    if (!preg_match('/^[a-zA-Z0-9\x7f-\xff]+$/', $user)) Render::json(-1, '用户名只能为英文、数字与汉字！');
    elseif ($DB->getRow('SELECT sid FROM pre_supplier WHERE user=:user AND sid<>:sid LIMIT 1', array(':user' => $user, ':sid' => $sid))) Render::json(-1, '用户名已存在！');
    elseif (strlen($pwd) < 6) Render::json(-1, '密码不能低于6位');
    elseif ($pwd == $user) Render::json(-1, '用户名和密码不能相同！');
    $hash = Auth::hashPassword($pwd);
    if ($DB->exec('UPDATE pre_supplier SET user=:user,pwd=:pwd WHERE sid=:sid', array(':user' => $user, ':pwd' => $hash, ':sid' => $sid))) {
        $session = md5($user . $hash . $password_hash);
        $token = authcode($sid . "\t" . $session, 'ENCODE', SYS_KEY);
        ob_clean();
        setcookie('sup_token', $token, time() + 604800, '/', '', false, true);
        Audit::log($sid, 'setpwd', '修改账号密码', $clientip);
        Render::json(0, '保存成功');
    }
    Render::json(-1, '保存失败！' . $DB->error());
break;

case 'getfakatool':
    $cid = intval($_GET['cid']);
    $rows = $DB->getAll('SELECT tid,name FROM pre_tools WHERE cid=:cid AND is_curl=4 AND active=1 AND goods_sid=:sid AND audit_status=1 ORDER BY sort ASC',
        array(':cid' => $cid, ':sid' => $sid));
    $data = array();
    foreach ($rows as $res) $data[] = array('tid' => $res['tid'], 'name' => $res['name']);
    Render::json(0, 'succ', $data);
break;

case 'msg':
    $stat = Money::stats($sid);
    echo json_encode(array('code' => 0, 'income_today' => '' . $stat['income_today'] . '')); exit;
break;

case 'msginfo':
    $types = ($sup['power'] == 2) ? array(0, 2, 4) : (($sup['power'] == 1) ? array(0, 2, 3) : array(0, 1));
    $id = intval($_GET['id']);
    $row = $DB->getRow("SELECT * FROM pre_message WHERE id=:__cs0 AND active=1 LIMIT 1",array(':__cs0' => $id));
    if (!$row) Render::json(-1, '当前消息不存在！');
    // type=5 为供货商定向私信：仅定向给本供货商（touid=sid）的可见；其余仍按广播 type 分组判定，拒绝任何定向私信
    $_isDir = (intval($row['type']) === 5 && intval($row['touid']) === intval($sid));
    if (!$_isDir && (intval($row['touid']) > 0 || !in_array($row['type'], $types))) Render::json(-1, '你没有权限查看此消息内容');
    if (!in_array($id, explode(',', $sup['msgread']))) {
        $msgread_n = $sup['msgread'] . $id . ',';
        $DB->exec("UPDATE pre_message SET count=count+1 WHERE id=:__cs0",array(':__cs0' => $id));
        $DB->exec("UPDATE pre_supplier SET msgread='" . $msgread_n . "' WHERE sid='$sid'");
    }
    Render::json(0, 'succ', array('title' => $row['title'], 'type' => $row['type'], 'content' => $row['content'], 'date' => $row['addtime']));
break;

case 'msg_read_all':
    $types = ($sup['power'] == 2) ? array(0, 2, 4) : (($sup['power'] == 1) ? array(0, 2, 3) : array(0, 1));
    $typeStr = implode(',', $types);
    $rs = $DB->query("SELECT id FROM pre_message WHERE (`type` in ($typeStr) AND touid=0) OR (type=5 AND touid=$sid)");
    $ids = '';
    while ($r = $rs->fetch()) $ids .= $r['id'] . ',';
    if ($ids) $DB->exec("UPDATE pre_supplier SET msgread='" . $ids . "' WHERE sid='$sid'");
    Render::json(0, 'succ');
break;

case 'recharge':
    $value = daddslashes($_GET['value']);
    if (!is_numeric($value) || !preg_match('/^[0-9.]+$/', $value)) Render::json(-1, '提交参数错误！');
    $ret = Money::rechargeOrder($sid, $value, $conf, $clientip);
    if (!$ret[0]) Render::json(-1, $ret[1]);
    Render::json(0, '提交订单成功！', $ret[2]);
break;

case 'uploadimg':
    // 商品图片(type=shop)始终允许上传；工单图片沿用 workorder_pic 开关
    $_upType = isset($_POST['type']) ? $_POST['type'] : '';
    if ($_upType !== 'shop' && !$conf['workorder_pic']) Render::json(-1, '未开启上传图片功能');
    if (isset($_POST['do']) && $_POST['do'] == 'upload') {
        if (empty($_FILES['file']) || !is_uploaded_file($_FILES['file']['tmp_name'])) Render::json(-1, '请选择要上传的图片');
        $max_size = 2 * 1024 * 1024;
        if ($_FILES['file']['size'] > $max_size) Render::json(-1, '文件大小不能超过2MB！');
        // 图片格式/真伪校验：受后台「安全中心」upload_check 开关控制
        // 未加载 common.php 的独立脚本按开启处理（defined 回落）
        if (!defined('SEC_UPLOAD_ON') || SEC_UPLOAD_ON === 1) {
            $allowed_types = array('image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/bmp');
            $file_type = isset($_FILES['file']['type']) ? $_FILES['file']['type'] : '';
            $file_ext = strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION));
            $allowed_exts = array('jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp');
            if (!in_array($file_type, $allowed_types) || !in_array($file_ext, $allowed_exts)) Render::json(-1, '只允许上传JPG、PNG、GIF、WEBP、BMP格式的图片文件！');
            if (!getimagesize($_FILES['file']['tmp_name'])) Render::json(-1, '请上传真实的图片文件！');
        }
        $filename = md5_file($_FILES['file']['tmp_name']) . '.png';
        $_dir = $_upType === 'shop' ? 'assets/img/shop/' : 'assets/img/workorder/';
        $fileurl = $_dir . $filename;
        $_abs = ROOT . $_dir;
        if (!is_dir($_abs)) @mkdir($_abs, 0755, true);
        if (copy($_FILES['file']['tmp_name'], ROOT . $fileurl)) Render::json(0, 'succ', array('url' => $fileurl));
        Render::json(-1, '上传失败，请确保有本地写入权限');
    }
    Render::json(-1, 'null');
break;

case 'sup_tixian_note':
    $id = intval($_POST['id']);
    Render::json(0, 'succ', array('result' => Money::withdrawNote($sid, $id)));
break;

default:
    Render::json(-4, 'No Act');
}
