<?php
include "../includes/common.php";
@header('Content-Type: application/json; charset=UTF-8');
if ($islogin != 1) exit(json_encode(array('code' => -9, 'msg' => '未登录')));
if (function_exists('checkRefererHost') && !checkRefererHost()) exit(json_encode(array('code' => 403, 'msg' => '非法来源')));
require_once __DIR__ . '/includes/HubClient.php';
$hub = new HubClient($DB);
$act = isset($_REQUEST['act']) ? trim((string)$_REQUEST['act']) : '';
$writeActs = array('bind','chat_send','chat_recall','set_qq','report','upload_style','install_style');
if (in_array($act, $writeActs, true) && $_SERVER['REQUEST_METHOD'] !== 'POST')
    exit(json_encode(array('code' => -1, 'msg' => '请使用 POST 提交')));

switch ($act) {
    case 'bind':
        $user = isset($_POST['username']) ? trim((string)$_POST['username']) : '';
        $pass = isset($_POST['password']) ? (string)$_POST['password'] : '';
        $vc   = isset($_POST['verify_code']) ? trim((string)$_POST['verify_code']) : '';
        if ($user === '' || $pass === '') exit(json_encode(array('code' => -1, 'msg' => '请填写门户账号和密码')));
        exit(json_encode($vc !== '' ? $hub->bind($user, $pass, $vc) : $hub->recheck($user, $pass)));
    case 'sources':
        exit(json_encode($hub->sources()));
    case 'chat_pull':
        $extra = array();
        if (intval(isset($_REQUEST['sync_window']) ? $_REQUEST['sync_window'] : 0) === 1) $extra['sync_window'] = 1;
        if (isset($_REQUEST['known_ids'])) $extra['known_ids'] = substr((string)$_REQUEST['known_ids'], 0, 2000);
        if (isset($_REQUEST['limit'])) $extra['limit'] = max(1, min(100, intval($_REQUEST['limit'])));
        $ch = isset($_REQUEST['channel']) ? preg_replace('/[^a-zA-Z0-9_\-]/', '', (string)$_REQUEST['channel']) : 'all';
        exit(json_encode($hub->chatPull(isset($_REQUEST['since_id']) ? intval($_REQUEST['since_id']) : 0, $ch ?: 'all', $extra)));
    case 'chat_send':
        exit(json_encode($hub->chatSend(isset($_POST['content']) ? trim((string)$_POST['content']) : '', 'all', isset($_POST['reply_to']) ? intval($_POST['reply_to']) : 0)));
    case 'chat_recall':
        exit(json_encode($hub->chatRecall(isset($_POST['id']) ? intval($_POST['id']) : 0)));
    case 'set_qq':
        exit(json_encode($hub->setQQ(isset($_POST['qq']) ? trim((string)$_POST['qq']) : '')));
    case 'rank':
        $p = isset($_GET['period']) ? preg_replace('/[^a-z]/', '', (string)$_GET['period']) : 'month';
        if (!in_array($p, array('day','month','all'), true)) $p = 'month';
        exit(json_encode($hub->rank($p)));
    case 'report':
        exit(json_encode($hub->collectAndReport()));
    case 'styles':
        exit(json_encode($hub->styles()));
    case 'upload_style':
        if (empty($_FILES['file']) || !is_uploaded_file($_FILES['file']['tmp_name']))
            exit(json_encode(array('code' => -1, 'msg' => '请选择模板压缩包')));
        $fields = array(
            'title'    => isset($_POST['title']) ? trim((string)$_POST['title']) : '',
            'name'     => isset($_POST['name']) ? trim((string)$_POST['name']) : '',
            'category' => isset($_POST['category']) ? trim((string)$_POST['category']) : '通用',
            'version'  => isset($_POST['version']) ? trim((string)$_POST['version']) : '1.0',
        );
        exit(json_encode($hub->uploadStyle($fields, $_FILES['file']['tmp_name'])));
    case 'install_style':
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        $name = isset($_POST['name']) ? trim((string)$_POST['name']) : '';
        exit(json_encode($hub->installStyle($id, $name)));
}
exit(json_encode(array('code' => -1, 'msg' => '未知操作')));
