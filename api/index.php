<?php
// 小杰云商城新版API
// 支持：公共接口 + 认证接口（user+pass / MD5 / RSA）
$nosession = true;
include(__DIR__ . '/../includes/common.php');

@header('Content-Type: application/json; charset=UTF-8');
@header('Access-Control-Allow-Origin: *');
@header('Access-Control-Allow-Methods: GET, POST');

require_once __DIR__ . '/lib/ApiResponse.php';
require_once __DIR__ . '/lib/ApiAuth.php';
require_once __DIR__ . '/lib/ApiLogger.php';

ApiLogger::init($DB);

$act = isset($_REQUEST['act']) ? daddslashes($_REQUEST['act']) : '';
$startTime = microtime(true) * 1000;


// 全局日志变量：供 shutdown 函数使用

$GLOBALS['api_log_auth'] = null;
$GLOBALS['api_log_error'] = '';

// 开启输出缓冲，捕获所有响应内容
ob_start();

// 注册 shutdown 函数：无论脚本如何退出，都会执行
register_shutdown_function(function() use ($startTime, $act) {
    $response = ob_get_contents();

    if (ob_get_level() > 0) {
        ob_end_clean();
    }

    $authResult = $GLOBALS['api_log_auth'] ?? ['zid'=>0, 'type'=>'', 'key_id'=>0];
    $errorMsg = $GLOBALS['api_log_error'] ?? '';

    if (empty($response)) {
        $lastError = error_get_last();
        $fatalMsg = $lastError ? sprintf('Fatal Error: %s in %s:%d', $lastError['message'], $lastError['file'], $lastError['line']) : '无响应或服务器内部错误';
        $response = json_encode(['code'=>-1, 'msg'=>$fatalMsg, 'time'=>time()]);
        $errorMsg = $fatalMsg;
    }

    // 记录 API 请求日志（包含错误信息）
    ApiLogger::log($authResult, $act, $_REQUEST, $response, $startTime, $errorMsg);

    echo $response;
});


// 公共接口（无需认证）

$publicActs = ['siteinfo','classlist','classlistall','subclasslist','goodslist','goodslistbycid','goodsdetails','getleftcount','token'];

if (in_array($act, $publicActs)) {
    $GLOBALS['api_log_auth'] = ['success'=>true, 'zid'=>0, 'type'=>'public', 'key_id'=>0];
    switch ($act) {
        case 'siteinfo':
            require_once __DIR__ . '/controller/SiteController.php';
            (new SiteController($DB,$conf))->info();
            break;
        case 'classlist':
            require_once __DIR__ . '/controller/GoodsController.php';
            (new GoodsController($DB,$conf))->classList();
            break;
        case 'classlistall':
            require_once __DIR__ . '/controller/GoodsController.php';
            (new GoodsController($DB,$conf))->classListAll();
            break;
        case 'subclasslist':
            require_once __DIR__ . '/controller/GoodsController.php';
            (new GoodsController($DB,$conf))->subClassList();
            break;
        case 'goodslist':
        case 'goodslistbycid':
        case 'goodsdetails':
        case 'getleftcount':
            require_once __DIR__ . '/controller/GoodsController.php';
            (new GoodsController($DB,$conf))->handle($act, $_REQUEST);
            break;
        case 'token':
            require_once __DIR__ . '/controller/AuthController.php';
            (new AuthController($DB,$conf))->makeToken();
            break;
    }
    exit;
}


// 以下接口需要认证

$auth = new ApiAuth($DB, $conf);
$authResult = $auth->verify();

if (!$authResult['success']) {
    $GLOBALS['api_log_auth'] = ['zid'=>0, 'type'=>'', 'key_id'=>0];
    $GLOBALS['api_log_error'] = $authResult['msg'] ?? '认证失败';
    ApiResponse::error($authResult['code'], $authResult['msg']);
}

$GLOBALS['api_log_auth'] = $authResult;
$zid = $authResult['zid'];
$authType = $authResult['type'];
$userrow = $authResult['userrow'] ?? null;

// 路由
switch ($act) {
    case 'goodslist':
    case 'goodslistbycid':
    case 'goodsdetails':
    case 'getleftcount':
        require_once __DIR__ . '/controller/GoodsController.php';
        (new GoodsController($DB,$conf))->handle($act, $_REQUEST, $zid, $userrow);
        break;

    case 'orders':
    case 'search':
    case 'refund':
        require_once __DIR__ . '/controller/OrderController.php';
        (new OrderController($DB,$conf))->handle($act, $_REQUEST, $zid, $userrow);
        break;

    case 'pay':
        require_once __DIR__ . '/controller/PayController.php';
        (new PayController($DB,$conf))->handle($act, $_REQUEST, $zid, $userrow);
        break;

    case 'clone':
        require_once __DIR__ . '/controller/CloneController.php';
        (new CloneController($DB,$conf))->handle($_REQUEST);
        break;

    case 'rsainfo':
    case 'rsareset':
    case 'rsastatus':
        require_once __DIR__ . '/controller/RsaController.php';
        (new RsaController($DB,$conf))->handle($act, $_REQUEST, $zid);
        break;

    case 'transfer':
        // 读取转账配置
        $transfer_conf = [];
        $rs = $DB->query("SELECT `k`, `v` FROM `shua_config_transfer` WHERE `k` IN ('transfer_enabled','transfer_rate','transfer_min','transfer_max','transfer_daily_limit')");
        while ($row = $rs->fetch()) {
            $transfer_conf[$row['k']] = $row['v'];
        }
        $transfer_enabled = intval($transfer_conf['transfer_enabled'] ?? 0);
        $transfer_rate = floatval($transfer_conf['transfer_rate'] ?? 2.00);
        $transfer_min = floatval($transfer_conf['transfer_min'] ?? 1.00);
        $transfer_max = floatval($transfer_conf['transfer_max'] ?? 1000.00);
        $transfer_daily_limit = floatval($transfer_conf['transfer_daily_limit'] ?? 5000.00);

        if (!$transfer_enabled) {
            ApiResponse::error(-1, '转账功能已关闭');
        }
        if (!$userrow) {
            ApiResponse::error(-1, '用户未登录');
        }

        $targetId = intval($_POST['targetId'] ?? 0);
        $amount = floatval($_POST['amount'] ?? 0);
        $payPassword = $_POST['payPassword'] ?? '';
        $memo = substr(trim($_POST['memo'] ?? ''), 0, 50);

        if ($targetId <= 0 || $amount <= 0) {
            ApiResponse::error(-1, '参数错误');
        }
        if ($amount < $transfer_min) {
            ApiResponse::error(-1, "单笔最低转账 {$transfer_min} 元");
        }
        if ($amount > $transfer_max) {
            ApiResponse::error(-1, "单笔最高只能转账 {$transfer_max} 元");
        }

        $fee = round($amount * $transfer_rate / 100, 2);
        $totalDeduction = $amount + $fee;

        if ($payPassword !== $userrow['pwd']) {
            ApiResponse::error(-1, '登录密码错误');
        }

        $targetRow = $DB->getRow("SELECT zid, user, rmb FROM shua_site WHERE zid = ? LIMIT 1", [$targetId]);
        if (!$targetRow) {
            ApiResponse::error(-1, '目标用户不存在');
        }
        if ($targetRow['zid'] == $userrow['zid']) {
            ApiResponse::error(-1, '不能给自己转账');
        }

        $DB->beginTransaction();
        try {
            // 行锁锁定转出账户，事务内读取实时余额，杜绝并发超支与 check-then-act 竞态
            $lockRow = $DB->getRow("SELECT rmb FROM shua_site WHERE zid = ? FOR UPDATE", [$userrow['zid']]);
            if (!$lockRow || floatval($lockRow['rmb']) < $totalDeduction) {
                $DB->rollBack();
                ApiResponse::error(-1, '余额不足，需支付：' . number_format($totalDeduction, 2) . ' 元');
            }

            // 事务内重新计算当日累计，防止并发请求同时绕过每日限额
            $todayStart = date("Y-m-d") . ' 00:00:00';
            $dailySum = $DB->getColumn("SELECT COALESCE(SUM(amount), 0) FROM shua_transfer WHERE transfer_id = ? AND addtime >= ?", [$userrow['zid'], $todayStart]);
            if ($dailySum + $amount > $transfer_daily_limit) {
                $DB->rollBack();
                $remain = max(0, $transfer_daily_limit - $dailySum);
                ApiResponse::error(-1, '今日转账已达上限，剩余可用额度：' . number_format($remain, 2) . ' 元');
            }

            // 原子扣款：带 rmb>=扣款额 条件，双保险；受影响行数不为 1 则拒绝
            $deduct = $DB->execRows("UPDATE shua_site SET rmb = rmb - ? WHERE zid = ? AND rmb >= ?", [$totalDeduction, $userrow['zid'], $totalDeduction]);
            if ($deduct !== 1) {
                $DB->rollBack();
                ApiResponse::error(-1, '余额不足或数据异常，请重试');
            }
            $DB->exec("UPDATE shua_site SET rmb = rmb + ? WHERE zid = ?", [$amount, $targetRow['zid']]);

            $DB->exec("INSERT INTO shua_transfer (transfer_id, receive_id, transfer_user, receive_user, amount, fee, memo, addtime) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())", [
                $userrow['zid'], $targetRow['zid'], $userrow['user'], $targetRow['user'], $amount, $fee, $memo
            ]);

            $DB->exec("INSERT INTO shua_points(zid,action,point,bz,addtime) VALUES(?,?,?,?,NOW())", 
                [$userrow['zid'], '转账', '-'.$amount, "转给{$targetRow['user']}(ID{$targetRow['zid']})".($memo?" - {$memo}":'')]);

            if ($fee > 0) {
                $DB->exec("INSERT INTO shua_points(zid,action,point,bz,addtime) VALUES(?,?,?,?,NOW())", 
                    [$userrow['zid'], '手续费', '-'.$fee, '转账手续费']);
            }

            $DB->exec("INSERT INTO shua_points(zid,action,point,bz,addtime) VALUES(?,?,?,?,NOW())", 
                [$targetRow['zid'], '转账收入', '+'.$amount, "来自{$userrow['user']}(ID{$userrow['zid']})".($memo?" - {$memo}":'')]);

            $DB->commit();
            ApiResponse::success(['amount' => $amount, 'fee' => $fee, 'target_user' => $targetRow['user']]);
        } catch (Exception $e) {
            $DB->rollBack();
            ApiResponse::error(-1, '系统繁忙，请稍后再试');
        }
        break;

    default:
        $GLOBALS['api_log_error'] = '未知接口动作：' . $act;
        ApiResponse::error(-5, '未知接口动作：' . $act);
        break;
}

$DB->close();
