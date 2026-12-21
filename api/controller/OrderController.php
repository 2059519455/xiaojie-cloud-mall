<?php
// 订单控制器
class OrderController {
    private $DB, $conf;
    public function __construct($DB, $conf) { $this->DB = $DB; $this->conf = $conf; }

    public function handle($act, $params, $zid = 0, $userrow = null) {
        switch ($act) {
            case 'orders': $this->orders($params, $zid); break;
            case 'search': $this->search($params); break;
            case 'change': $this->change($params); break;
            case 'refund': $this->refund($params, $zid, $userrow); break;
            case 'refund_query': $this->refundQuery($params, $zid); break;
            default: ApiResponse::error(-5, '未知订单接口');
        }
    }

    public function orders($params, $zid = 0) {
        $tid = isset($params['tid']) ? intval($params['tid']) : 0;
        $limit = isset($params['limit']) ? intval($params['limit']) : 50;
        $format = isset($params['format']) ? daddslashes($params['format']) : 'json';
        $sign = isset($params['sign']) ? intval($params['sign']) : 0;
        if ($limit < 1 || $limit > 500) $limit = 50;
        $sql = "SELECT * FROM pre_orders WHERE status=0"; $sp = [];
        if ($tid) { $sql .= " AND tid=:t"; $sp[':t'] = $tid; }
        if ($zid > 0) { $sql .= " AND zid=:z"; $sp[':z'] = $zid; }
        $sql .= " ORDER BY id ASC LIMIT " . intval($limit);
        $rs = $this->DB->query($sql, $sp); $data = [];
        while ($r = $rs->fetch(PDO::FETCH_ASSOC)) {
            $row = [
                'id' => intval($r['id']), 'tid' => intval($r['tid']),
                'input' => $r['input'], 'input2' => $r['input2'] ?? '',
                'input3' => $r['input3'] ?? '', 'input4' => $r['input4'] ?? '',
                'input5' => $r['input5'] ?? '', 'value' => intval($r['value']),
                'status' => intval($r['status']), 'money' => floatval($r['money']),
                'addtime' => $r['addtime']
            ];
            $data[] = $row;
            if ($sign == 1) $this->DB->exec("UPDATE pre_orders SET status=1 WHERE id=:id", [':id' => $r['id']]);
        }
        if ($format == 'text') {
            $txt = '';
            foreach ($data as $r) {
                $txt .= $r['input'];
                if ($r['input2']) $txt .= '----' . $r['input2'];
                if ($r['input3']) $txt .= '----' . $r['input3'];
                if ($r['input4']) $txt .= '----' . $r['input4'];
                if ($r['input5']) $txt .= '----' . $r['input5'];
                $txt .= '----' . $r['value'] . "\r\n";
            }
            header('Content-Type:text/plain;charset=utf-8');
            exit($txt);
        }
        ApiResponse::success($data);
    }

    public function search($params) {
        $id = isset($params['id']) ? intval($params['id']) : 0;
        if (!$id) ApiResponse::error(-1, '订单ID不能为空');
        $row = $this->DB->getRow("SELECT * FROM pre_orders WHERE id=:id LIMIT 1", [':id' => $id]);
        if (!$row) ApiResponse::error(-1, '订单不存在');
        $tool = $this->DB->getRow("SELECT * FROM pre_tools WHERE tid=:t LIMIT 1", [':t' => $row['tid']]);
        $list = false;
        if ($tool && $tool['is_curl'] == 2) {
            $shequ = $this->DB->getRow("SELECT * FROM pre_shequ WHERE id=:id LIMIT 1", [':id' => $tool['shequ']]);
            if ($shequ) {
                $list = third_call($shequ['type'], $shequ, 'query_order', [$row['djorder'], $tool['goods_id'], [$row['input'], $row['input2'], $row['input3'], $row['input4'], $row['input5']]]);
                if ($list && is_array($list)) {
                    $os = $list['order_state'] ?? ($list['订单状态'] ?? '');
                    if (($os == '已完成' || $os == '订单已完成' || $os == '已发货' || $os == '交易成功' || $os == '已支付') && $row['status'] == 2) {
                        $this->DB->exec("UPDATE pre_orders SET status=1 WHERE id=:id", [':id' => $id]);
                        $row['status'] = 1;
                    }
                    if ((strpos($os, '异常') !== false || strpos($os, '退单') !== false || $os == '异常' || $os == '已退单') && $row['status'] < 3) {
                        $this->DB->exec("UPDATE pre_orders SET status=3 WHERE id=:id", [':id' => $id]);
                        $row['status'] = 3;
                    }
                }
            }
        }
        if ($row['result']) { if (!is_array($list)) $list = []; $list['订单结果'] = $row['result']; }
        ApiResponse::success([
            'id' => intval($row['id']), 'tid' => intval($row['tid']),
            'status' => intval($row['status']), 'type' => $tool['is_curl'] ?? 0,
            'money' => floatval($row['money']), 'addtime' => $row['addtime'],
            'endtime' => $row['endtime'] ?? '', 'result' => $row['result'] ?? '',
            'data' => $list
        ]);
    }

    public function change($params) {
        $id = isset($params['id']) ? intval($params['id']) : 0;
        $status = isset($params['zt']) ? intval($params['zt']) : -1;
        if (!$id || $status < 0) ApiResponse::error(-5, '订单ID和状态不能为空');
        $row = $this->DB->getRow("SELECT id FROM pre_orders WHERE id=:id LIMIT 1", [':id' => $id]);
        if (!$row) ApiResponse::error(-5, '订单ID不存在');
        $r = $this->DB->exec("UPDATE pre_orders SET status=:s WHERE id=:id LIMIT 1", [':s' => $status, ':id' => $id]);
        if ($r !== false) ApiResponse::success(['id' => $id], '修改成功');
        else ApiResponse::error(-2, '修改失败');
    }

        // 退款申请接口
    public function refund($params, $zid, $userrow) {
        // 1. 检查后台是否开启自助退款
        $selfrefund = isset($this->conf['selfrefund']) ? intval($this->conf['selfrefund']) : 0;
        if ($selfrefund != 1) {
            ApiResponse::error(-1, '当前站点未开启自助退款功能，请联系管理员');
            return;
        }

        // 2. 参数校验
        $orderId = isset($params['id']) ? intval($params['id']) : 0;
        $reason = isset($params['reason']) ? trim(daddslashes($params['reason'])) : '';
        // 待退款金额（申请金额）：不传 / 留空 / 0 均按订单金额全额申请
        $applyMoney = isset($params['money']) ? round(floatval($params['money']), 2) : 0;
        if (!$orderId) {
            ApiResponse::error(-5, '订单ID不能为空');
            return;
        }

        // 3. 查询订单
        $row = $this->DB->getRow("SELECT * FROM pre_orders WHERE id=:id AND zid=:zid LIMIT 1", [
            ':id' => $orderId, ':zid' => $zid
        ]);
        if (!$row) {
            ApiResponse::error(-1, '订单不存在或无权限操作');
            return;
        }

        // 4. 检查订单状态
        $status = intval($row['status']);
        if ($status == 4) {
            ApiResponse::error(-1, '该订单已经退款');
            return;
        }
        if ($status == 1) {
            ApiResponse::error(-1, '已完成的订单无法申请退款');
            return;
        }
        if ($status != 0 && $status != 3) {
            ApiResponse::error(-1, '当前订单状态(' . $status . ')不允许申请退款，仅待处理(0)或异常(3)订单可申请');
            return;
        }

        // 5. 检查是否已有待审核的退款申请
        $existing = $this->DB->getRow("SELECT id, status FROM pre_refund_requests WHERE order_id=:oid AND status=0 LIMIT 1", [':oid' => $orderId]);
        if ($existing) {
            ApiResponse::error(-1, '该订单已存在待审核的退款申请，请勿重复提交');
            return;
        }

        // 6. 检查是否已有已通过的退款申请
        $passed = $this->DB->getRow("SELECT id FROM pre_refund_requests WHERE order_id=:oid AND status=1 LIMIT 1", [':oid' => $orderId]);
        if ($passed) {
            ApiResponse::error(-1, '该订单退款申请已通过，无需重复申请');
            return;
        }

        // 7. 申请金额：与全站前台口径一致（留空默认订单金额，超额/负数拒绝）
        $orderMoney = round(floatval($row['money']), 2);
        if ($applyMoney < 0) {
            ApiResponse::error(-5, '申请退款金额不能为负数');
            return;
        }
        if ($applyMoney > $orderMoney + 0.001) {
            ApiResponse::error(-5, '申请退款金额不能超过订单金额（¥' . $orderMoney . '）');
            return;
        }
        $money = $applyMoney > 0 ? $applyMoney : $orderMoney;
        if ($money <= 0) {
            ApiResponse::error(-1, '订单金额异常，无法申请退款');
            return;
        }

        // 8. 创建退款申请记录（只写审核表，不退余额、不改订单状态）
        $result = $this->DB->exec(
            "INSERT INTO pre_refund_requests (order_id, zid, money, status, reason, created_at, updated_at) VALUES (:oid, :zid, :money, 0, :reason, NOW(), NOW())",
            [':oid' => $orderId, ':zid' => $zid, ':money' => $money, ':reason' => $reason]
        );

        if ($result) {
            $requestId = $this->DB->lastInsertId();
            ApiResponse::success([
                'request_id' => $requestId,
                'order_id' => $orderId,
                'money' => $money,
                'order_money' => $orderMoney,
                'status' => 0,
                'status_text' => '待审核',
                'msg' => '退款申请已提交（申请 ¥' . number_format($money, 2) . '），等待管理员审核。管理员可自定义实际退款金额，通过后才会退回余额。'
            ], '申请提交成功');
        } else {
            ApiResponse::error(-2, '退款申请提交失败：' . $this->DB->error());
        }
    }

        // 查询退款申请状态
    public function refundQuery($params, $zid) {
        $orderId = isset($params['id']) ? intval($params['id']) : 0;
        if (!$orderId) {
            ApiResponse::error(-5, '订单ID不能为空');
            return;
        }

        $req = $this->DB->getRow(
            "SELECT * FROM pre_refund_requests WHERE order_id=:oid AND zid=:zid ORDER BY id DESC LIMIT 1",
            [':oid' => $orderId, ':zid' => $zid]
        );

        if (!$req) {
            ApiResponse::success(['has_request' => false, 'msg' => '该订单暂无退款申请记录']);
            return;
        }

        $statusMap = [0 => '待审核', 1 => '已通过', 2 => '已拒绝'];
        // 申请金额上限 = 订单金额，便于客户端对照展示（只增字段，不影响旧客户端）
        $orderMoney = 0;
        $oRow = $this->DB->getRow("SELECT money FROM pre_orders WHERE id=:oid LIMIT 1", [':oid' => $orderId]);
        if ($oRow) $orderMoney = round(floatval($oRow['money']), 2);
        ApiResponse::success([
            'has_request' => true,
            'request_id' => intval($req['id']),
            'order_id' => intval($req['order_id']),
            'money' => floatval($req['money']),
            'apply_money' => floatval($req['money']),
            'order_money' => $orderMoney,
            'status' => intval($req['status']),
            'status_text' => $statusMap[intval($req['status'])] ?? '未知',
            'reason' => $req['reason'] ?? '',
            'admin_remark' => $req['admin_remark'] ?? '',
            'created_at' => $req['created_at'],
            'updated_at' => $req['updated_at']
        ]);
    }
}
