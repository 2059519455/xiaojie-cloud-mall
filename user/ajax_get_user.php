<?php
// 实时查询用户信息（用于转账页下方提示）

include("../includes/common.php");
header('Content-Type: application/json; charset=UTF-8');

if ($islogin2 != 1) {
    exit(json_encode(['code' => -1, 'msg' => '未登录']));
}

$input = trim($_GET['q'] ?? '');
$type = trim($_GET['type'] ?? ''); // 'user' 或 'id'

if (empty($input)) {
    exit(json_encode(['code' => 0, 'data' => null]));
}

// 安全校验 & 查询
if ($type === 'id') {
    if (!ctype_digit($input)) {
        exit(json_encode(['code' => -2, 'msg' => '用户ID必须为纯数字']));
    }
    $row = $DB->getRow("SELECT zid, user FROM shua_site WHERE zid = ?", [$input]);
} elseif ($type === 'user') {
    // 允许 1~20 位字母、数字、下划线（根据你的业务调整）
    if (!preg_match('/^[a-zA-Z0-9_]{1,20}$/', $input)) {
        exit(json_encode(['code' => -2, 'msg' => '用户名只能包含字母、数字、下划线，长度1-20位']));
    }
    $row = $DB->getRow("SELECT zid, user FROM shua_site WHERE user = ?", [$input]);
} else {
    exit(json_encode(['code' => -1, 'msg' => '查询类型错误']));
}

// 判断结果
if (!$row) {
    // 用户不存在
    exit(json_encode(['code' => 0, 'data' => null]));
} elseif ((int)$row['zid'] === (int)$userrow['zid']) {
    // 是当前用户自己
    exit(json_encode(['code' => -3, 'msg' => '不能转账给自己']));
} else {
    // 正常返回对方信息
    exit(json_encode([
        'code' => 0,
        'data' => [
            'zid' => (int)$row['zid'],
            'user' => htmlspecialchars($row['user'], ENT_QUOTES, 'UTF-8')
        ]
    ]));
}
