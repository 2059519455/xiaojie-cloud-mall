<?php
// 退款审核 AJAX 接口
include("../includes/common.php");
if($islogin!=1) exit('{"code":-1,"msg":"未登录"}');

// 修复：CSRF 守卫，阻断管理员登录态下被诱导跨站提交退款审批/驳回
if(!checkRefererHost()) exit('{"code":-1,"msg":"非法请求来源，请从本站后台提交"}');

$act = isset($_GET['act']) ? $_GET['act'] : '';

// 操作审计自动埋点（退款资金操作）
\lib\OptimizeHelper::auditAuto($DB, $act, array(
    'refund'=>'退款处理', 'refundAudit'=>'退款审核', 'refundCustom'=>'自定义退款',
), isset($conf['admin_user'])?$conf['admin_user']:'admin', 0);

// 取某笔订单的两项利润默认值（与 admin/ajax_order.php 的 refundInfo / refundCustom 同口径）
function refundAuditProfits($DB, $orderId, $row, $tool){
    $orderMoney = $row['money'] > 0 ? round(floatval($row['money']),2) : round(($tool ? $tool['price'] : 0) * $row['value'], 2);
    // 下级分站利润 = 本订单已入账且未回滚的提成记录之和
    $siteProfit = 0;
    $spSql = [
        "SELECT SUM(point) FROM pre_points WHERE orderid=:id AND action='提成' AND point>0 AND (status IS NULL OR status<>4)",
        "SELECT SUM(point) FROM pre_points WHERE orderid=:id AND action='提成' AND point>0",
    ];
    foreach($spSql as $sql){
        try { $siteProfit = round(floatval($DB->getColumn($sql, [':id'=>$orderId])), 2); break; }
        catch(\Throwable $e) { $siteProfit = 0; }
    }
    // 供应商利润 = 供货价 × 份数
    $supProfit = ($tool && $tool['goods_sid'] > 0) ? round($tool['sup_price'] * $row['value'], 2) : 0;
    $isFaka = ($tool && $tool['is_curl'] == 4) ? 1 : 0;
    $cardCount = 0;
    if($isFaka){
        try { $cardCount = intval($DB->getColumn("SELECT COUNT(*) FROM pre_faka WHERE orderid=:id", [':id'=>$orderId])); }
        catch(\Throwable $e) { $cardCount = 0; }
    }
    return [
        'order_money'=>$orderMoney, 'site_profit'=>$siteProfit, 'sup_profit'=>$supProfit,
        'is_faka'=>$isFaka, 'card_count'=>$cardCount,
        'has_sup'=>($tool && $tool['goods_sid'] > 0) ? 1 : 0,
    ];
}

if($act == 'approve'){
    adminpermission('refund', 2);
    $id = intval($_GET['id'] ?? 0);
    if(!$id) exit('{"code":-1,"msg":"参数错误"}');

    $req = $DB->getRow("SELECT * FROM pre_refund_requests WHERE id=:id LIMIT 1", [':id'=>$id]);
    if(!$req) exit('{"code":-1,"msg":"退款申请不存在"}');
    if($req['status'] != 0) exit('{"code":-1,"msg":"该申请已处理，请勿重复操作"}');

    $order = $DB->getRow("SELECT * FROM pre_orders WHERE id=:oid LIMIT 1", [':oid'=>$req['order_id']]);
    if(!$order) exit('{"code":-1,"msg":"关联订单不存在，无法退款"}');
    if(intval($order['status']) == 4) exit('{"code":-1,"msg":"该订单已退款，请勿重复操作"}');
    $tool = $DB->getRow("SELECT * FROM pre_tools WHERE tid=:tid LIMIT 1", [':tid'=>$order['tid']]);
    $p = refundAuditProfits($DB, $req['order_id'], $order, $tool);
    $orderMoney = $p['order_money'];
    $siteProfit = $p['site_profit'];
    $supProfit  = $p['sup_profit'];

    $fUser = !empty($_POST['f_user']) ? 1 : 0;
    $fSite = !empty($_POST['f_site']) ? 1 : 0;
    $fSup  = !empty($_POST['f_sup'])  ? 1 : 0;
    $fCard = !empty($_POST['f_card']) ? 1 : 0;
    $mUser = round(floatval($_POST['m_user'] ?? 0), 2);
    $mSite = round(floatval($_POST['m_site'] ?? 0), 2);
    $mSup  = round(floatval($_POST['m_sup']  ?? 0), 2);
    $note  = isset($_POST['note']) ? trim(daddslashes($_POST['note'])) : '';
    if(function_exists('mb_substr')) $note = mb_substr($note, 0, 100, 'utf-8');

    // 校验沿用订单管理页 refundCustom 的硬规则：没取到利润就拒绝，防止伪造请求扣钱
    if(!$fUser && !$fSite && !$fSup && !$fCard)
        exit(json_encode(['code'=>-1,'msg'=>'请至少勾选一项'], JSON_UNESCAPED_UNICODE));
    if($fUser && ($mUser <= 0 || $mUser > $orderMoney))
        exit(json_encode(['code'=>-1,'msg'=>'实际退款金额需在 0 ~ 订单金额（¥'.$orderMoney.'）之间'], JSON_UNESCAPED_UNICODE));
    if($fSite && $siteProfit <= 0)
        exit(json_encode(['code'=>-1,'msg'=>'该订单没有下级分站利润记录，无法扣除'], JSON_UNESCAPED_UNICODE));
    if($fSite && ($mSite <= 0 || $mSite > max($siteProfit, $orderMoney)))
        exit(json_encode(['code'=>-1,'msg'=>'分站利润扣除金额不合理'], JSON_UNESCAPED_UNICODE));
    if($fSup && ($supProfit <= 0 || !$tool || intval($tool['goods_sid']) <= 0))
        exit(json_encode(['code'=>-1,'msg'=>'该订单没有供应商利润，无法扣除'], JSON_UNESCAPED_UNICODE));
    if($fSup && ($mSup <= 0 || $mSup > max($supProfit, $orderMoney)))
        exit(json_encode(['code'=>-1,'msg'=>'供应商利润扣除金额不合理'], JSON_UNESCAPED_UNICODE));
    if($fCard && !$p['is_faka'])
        exit(json_encode(['code'=>-1,'msg'=>'非发卡商品，无法恢复卡密'], JSON_UNESCAPED_UNICODE));

    $parts = []; $didMoney = false; $siteUsed = 0;
    $DB->beginTransaction();
    try {
        // 1. 退余额给用户（沿用 changeUserMoney，同时写 pre_points 流水）
        if($fUser){
            changeUserMoney(intval($req['zid']), $mUser, true, '退款', '订单(ID'.$req['order_id'].')退款申请审核通过，退回余额');
            $parts[] = '已退余额 ¥'.$mUser; $didMoney = true;
        }
        // 2. 扣除下级分站利润（按各条提成记录占比拆分，可只扣一部分）
        if($fSite){
            $recs = [];
            $recSql = [
                "SELECT id,zid,point FROM pre_points WHERE orderid=:id AND action='提成' AND point>0 AND (status IS NULL OR status<>4)",
                "SELECT id,zid,point FROM pre_points WHERE orderid=:id AND action='提成' AND point>0",
            ];
            foreach($recSql as $sql){
                try { $rs = $DB->query($sql, [':id'=>$req['order_id']]); while($r = $rs->fetch()) $recs[] = $r; break; }
                catch(\Throwable $e) { $recs = []; }
            }
            if(empty($recs)) throw new \RuntimeException('该订单没有下级分站利润记录，无法扣除');
            $total = 0; foreach($recs as $r) $total += floatval($r['point']);
            $used = 0; $n = count($recs); $idx = 0;
            foreach($recs as $r){
                $idx++;
                $cut = ($idx == $n) ? round($mSite - $used, 2) : round($mSite * floatval($r['point']) / $total, 2);
                $cut = min($cut, round(floatval($r['point']), 2));
                if($cut <= 0) continue;
                $used = round($used + $cut, 2);
                $DB->exec("UPDATE pre_site SET rmb=rmb-:c WHERE zid=:z", [':c'=>$cut, ':z'=>intval($r['zid'])]);
                try {
                    $DB->exec("INSERT INTO pre_points (`zid`,`action`,`point`,`bz`,`addtime`,`orderid`,`status`) VALUES (:z,'退款',:c,'订单(ID".$req['order_id'].")退款，扣除分站利润',NOW(),:oid,4)",
                        [':z'=>intval($r['zid']), ':c'=>-$cut, ':oid'=>$req['order_id']]);
                } catch(\Throwable $e) {
                    $DB->exec("INSERT INTO pre_points (`zid`,`action`,`point`,`bz`,`addtime`,`orderid`) VALUES (:z,'退款',:c,'订单(ID".$req['order_id'].")退款，扣除分站利润',NOW(),:oid)",
                        [':z'=>intval($r['zid']), ':c'=>-$cut, ':oid'=>$req['order_id']]);
                }
                try { $DB->exec("UPDATE pre_points SET status='4' WHERE id=:pid", [':pid'=>intval($r['id'])]); }
                catch(\Throwable $e) {}
            }
            $siteUsed = $used;
            $parts[] = '已扣分站利润 ¥'.$used; $didMoney = true;
        }
        // 3. 扣除供应商利润
        if($fSup){
            changeSupMoney($tool['goods_sid'], $mSup, false, '退款', '订单(ID'.$req['order_id'].')退款，扣除供应商利润'.$mSup.'元');
            $parts[] = '已扣供应商利润 ¥'.$mSup; $didMoney = true;
        }
        // 4. 发卡商品：卡密恢复未使用并重新入库
        if($fCard){
            $n = $DB->exec("UPDATE pre_faka SET orderid='0', usetime=NULL WHERE orderid=:id", [':id'=>$req['order_id']]);
            $parts[] = intval($n).' 张卡密已恢复未使用并重新入库';
        }
        // 有实际资金动作才把订单标记为已退单；只回库卡密时不改状态
        if($didMoney){
            $DB->exec("UPDATE pre_orders SET status='4', result=NULL WHERE id=:id", [':id'=>$req['order_id']]);
            $parts[] = '订单已标记为已退单';
        }
        // 审核结果结构化存进 admin_remark（零 DDL，老站无需改表）
        $audit = [
            'apply_money'=>round(floatval($req['money']),2),
            'refund_money'=>$fUser ? $mUser : 0,
            'site_cut'=>$fSite ? $siteUsed : 0,
            'sup_cut'=>$fSup ? $mSup : 0,
            'card_back'=>$fCard ? 1 : 0,
            'note'=>$note,
        ];
        $DB->exec("UPDATE pre_refund_requests SET status=1, admin_remark=:remark, handled_by=:admin, updated_at=NOW() WHERE id=:id", [
            ':remark' => json_encode($audit, JSON_UNESCAPED_UNICODE),
            ':admin'  => $admin_id ?? 1,
            ':id'     => $id
        ]);
        $DB->commit();

        // 退款成功通知：事务提交后发给下单用户本人（短信/邮件/站内信三通道互不干扰）。
        // notify_push 内部已 try-catch 吞异常，通知失败不影响到账结果。
        try {
            $_zid = intval($req['zid']);
            $_u = $DB->getRow("SELECT user,email,phone FROM pre_site WHERE zid=:z LIMIT 1", [':z' => $_zid]);
            if ($_u && $_zid > 0) {
                $_vars = [
                    'uid' => $_zid, 'zid' => $_zid, 'username' => $_u['user'],
                    'orderid' => $req['order_id'], 'money' => ($fUser ? $mUser : round(floatval($req['money']), 2)),
                    'email' => $_u['email'] ?? '', 'phone' => $_u['phone'] ?? '',
                    'title' => '退款成功通知',
                    'content' => '订单 ' . $req['order_id'] . ' 退款 ' . ($fUser ? $mUser : round(floatval($req['money']), 2)) . ' 元已到账，请及时关注。',
                ];
                if (function_exists('notify_push')) {
                    notify_push('refund', $_vars);
                }
            }
        } catch (\Throwable $e) {
        }

        clear_cached_count('pending_refund');
        exit(json_encode(['code'=>1,'msg'=>'审核通过：'.implode('；', $parts)], JSON_UNESCAPED_UNICODE));
    } catch(\Throwable $e) {
        try { $DB->rollBack(); } catch(\Throwable $e2) {}
        exit(json_encode(['code'=>-1,'msg'=>'退款失败：'.$e->getMessage()], JSON_UNESCAPED_UNICODE));
    }
}
elseif($act == 'refundInfo'){
    adminpermission('refund', 2);
    $id = intval($_GET['id'] ?? 0);
    if(!$id) exit(json_encode(['code'=>-1,'msg'=>'参数错误'], JSON_UNESCAPED_UNICODE));
    $req = $DB->getRow("SELECT r.*, s.user as site_user, s.rmb as site_rmb, o.input as order_input, t.name as tool_name
        FROM pre_refund_requests r
        LEFT JOIN pre_site s ON r.zid = s.zid
        LEFT JOIN pre_orders o ON r.order_id = o.id
        LEFT JOIN pre_tools t ON o.tid = t.tid
        WHERE r.id=:id LIMIT 1", [':id'=>$id]);
    if(!$req) exit(json_encode(['code'=>-1,'msg'=>'退款申请不存在'], JSON_UNESCAPED_UNICODE));
    if($req['status'] != 0) exit(json_encode(['code'=>-1,'msg'=>'该申请已处理'], JSON_UNESCAPED_UNICODE));
    $order = $DB->getRow("SELECT * FROM pre_orders WHERE id=:oid LIMIT 1", [':oid'=>$req['order_id']]);
    $tool  = $DB->getRow("SELECT * FROM pre_tools WHERE tid=:tid LIMIT 1", [':tid'=>$order ? $order['tid'] : 0]);
    $p = $order ? refundAuditProfits($DB, $req['order_id'], $order, $tool) : ['order_money'=>0,'site_profit'=>0,'sup_profit'=>0,'is_faka'=>0,'card_count'=>0,'has_sup'=>0];
    exit(json_encode([
        'code'=>0,
        'data'=>[
            'id'=>intval($req['id']),
            'order_id'=>intval($req['order_id']),
            'zid'=>intval($req['zid']),
            'site_user'=>$req['site_user'] ?? '',
            'site_rmb'=>floatval($req['site_rmb'] ?? 0),
            'tool_name'=>$req['tool_name'] ?? '-',
            'order_input'=>$req['order_input'] ?? '',
            'apply_money'=>round(floatval($req['money']),2),
            'order_money'=>$p['order_money'],
            'site_profit'=>$p['site_profit'],
            'sup_profit'=>$p['sup_profit'],
            'is_faka'=>$p['is_faka'],
            'card_count'=>$p['card_count'],
            'has_sup'=>$p['has_sup'],
            'reason'=>$req['reason'] ?? '',
            'created_at'=>$req['created_at'],
            'order_status'=>$order ? intval($order['status']) : -1,
        ]
    ], JSON_UNESCAPED_UNICODE));
}
elseif($act == 'reject'){
    adminpermission('refund', 2);
    $id = intval($_GET['id'] ?? 0);
    if(!$id) exit('{"code":-1,"msg":"参数错误"}');

    $req = $DB->getRow("SELECT * FROM pre_refund_requests WHERE id=:id LIMIT 1", [':id'=>$id]);
    if(!$req) exit('{"code":-1,"msg":"退款申请不存在"}');
    if($req['status'] != 0) exit('{"code":-1,"msg":"该申请已处理，请勿重复操作"}');

    $remark = isset($_POST['remark']) ? trim(daddslashes($_POST['remark'])) : '管理员拒绝退款';
    if(empty($remark)) exit('{"code":-1,"msg":"拒绝原因不能为空"}');

    $DB->exec("UPDATE pre_refund_requests SET status=2, admin_remark=:remark, handled_by=:admin, updated_at=NOW() WHERE id=:id", [
        ':remark' => $remark, ':admin' => $admin_id ?? 1, ':id' => $id
    ]);
    clear_cached_count('pending_refund');
    exit('{"code":1,"msg":"已拒绝退款申请"}');
}
elseif($act == 'detail'){
    adminpermission('refund', 1);
    $id = intval($_GET['id'] ?? 0);
    if(!$id) exit('{"code":-1,"msg":"参数错误"}');

    $req = $DB->getRow("SELECT r.*, s.user as site_user, s.rmb as site_rmb, o.input as order_input, o.tid as order_tid, t.name as tool_name
        FROM pre_refund_requests r
        LEFT JOIN pre_site s ON r.zid = s.zid
        LEFT JOIN pre_orders o ON r.order_id = o.id
        LEFT JOIN pre_tools t ON o.tid = t.tid
        WHERE r.id=:id LIMIT 1", [':id'=>$id]);
    if(!$req) exit('{"code":-1,"msg":"退款申请不存在"}');

    // 审核通过后 admin_remark 是结构化 JSON；拒绝时是纯文本
    $audit = json_decode($req['admin_remark'] ?? '', true);
    $isJson = is_array($audit) && isset($audit['apply_money']);
    exit(json_encode([
        'code' => 1,
        'msg' => '查询成功',
        'data' => [
            'id' => intval($req['id']),
            'order_id' => intval($req['order_id']),
            'zid' => intval($req['zid']),
            'site_user' => $req['site_user'] ?? '',
            'site_rmb' => floatval($req['site_rmb'] ?? 0),
            'tool_name' => $req['tool_name'] ?? '',
            'order_input' => $req['order_input'] ?? '',
            'money' => floatval($req['money']),
            'status' => intval($req['status']),
            'reason' => $req['reason'] ?? '',
            'admin_remark' => $isJson ? ($audit['note'] ?? '') : ($req['admin_remark'] ?? ''),
            'refund_money' => $isJson ? floatval($audit['refund_money'] ?? 0) : null,
            'site_cut'     => $isJson ? floatval($audit['site_cut'] ?? 0) : null,
            'sup_cut'      => $isJson ? floatval($audit['sup_cut'] ?? 0) : null,
            'card_back'    => $isJson ? intval($audit['card_back'] ?? 0) : 0,
            'handled_by' => intval($req['handled_by'] ?? 0),
            'created_at' => $req['created_at'],
            'updated_at' => $req['updated_at'] ?? ''
        ]
    ], JSON_UNESCAPED_UNICODE));
}
else{
    exit('{"code":-4,"msg":"No Act"}');
}
