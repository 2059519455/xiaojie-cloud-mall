<?php
namespace sup;

// 供货商资金核心（交易域底层）
class Money
{
        // 计入「收益」的流水类型
    const INCOME = array('提成', '奖励', '赠送', '退款', '退回', '充值', '加款', '解冻保证金', '提现退回');

        // 计入「消费」的流水类型
    const OUTCOME = array('消费', '扣除', '提现', '缴纳保证金');

        // 统一资金变更：事务 + 行锁 + 流水
    public static function change($sid, $money, $add = true, $action = '', $bz = '', $orderid = 0)
    {
        global $DB;
        $sid = intval($sid);
        $money = round(floatval($money), 2);
        if ($sid <= 0 || $money <= 0) return false;

        $DB->beginTransaction();
        try {
            $old = $DB->getColumn('SELECT rmb FROM pre_supplier WHERE sid=:sid LIMIT 1 FOR UPDATE', array(':sid' => $sid));
            if ($old === null) { $DB->rollBack(); return false; }
            $new = $add ? round(floatval($old) + $money, 2) : round(floatval($old) - $money, 2);
            if ($new < 0) { $DB->rollBack(); return false; }

            $ok = $DB->exec('UPDATE pre_supplier SET rmb=:rmb WHERE sid=:sid', array(':rmb' => $new, ':sid' => $sid));
            if ($ok === false) { $DB->rollBack(); return false; }

            $ok = $DB->exec(
                'INSERT INTO pre_suppoints (sid,action,point,bz,addtime,orderid) VALUES (:sid,:action,:point,:bz,NOW(),:orderid)',
                array(':sid' => $sid, ':action' => $action, ':point' => $money, ':bz' => $bz, ':orderid' => intval($orderid))
            );
            if ($ok === false) { $DB->rollBack(); return false; }

            $DB->commit();
            return true;
        } catch (\Throwable $e) {
            $DB->rollBack();
            return false;
        }
    }

        // 当前可用余额
    public static function balance($sid)
    {
        global $DB;
        return round(floatval($DB->getColumn('SELECT rmb FROM pre_supplier WHERE sid=:sid LIMIT 1', array(':sid' => intval($sid)))), 2);
    }

        // 当前保证金
    public static function bond($sid)
    {
        global $DB;
        return round(floatval($DB->getColumn('SELECT bond FROM pre_supplier WHERE sid=:sid LIMIT 1', array(':sid' => intval($sid)))), 2);
    }

        // 最近流水（供小额展示，最多 100 条）
    public static function logs($sid, $limit = 20, $action = null)
    {
        global $DB;
        $limit = max(1, min(100, intval($limit)));
        $where = 'sid=:sid';
        $data = array(':sid' => intval($sid));
        if ($action !== null && $action !== '') {
            $where .= ' AND action=:action';
            $data[':action'] = $action;
        }
        return $DB->getAll('SELECT * FROM pre_suppoints WHERE ' . $where . ' ORDER BY id DESC LIMIT ' . $limit, $data);
    }

        // 分页流水
    public static function page($sid, $page = 1, $pagesize = 30)
    {
        global $DB;
        $sid = intval($sid);
        $pagesize = max(1, min(100, intval($pagesize)));
        $page = max(1, intval($page));
        $total = intval($DB->getColumn('SELECT count(*) FROM pre_suppoints WHERE sid=:sid', array(':sid' => $sid)));
        $pages = max(1, (int)ceil($total / $pagesize));
        $page = min($page, $pages);
        $offset = ($page - 1) * $pagesize;
        $rows = $DB->getAll('SELECT * FROM pre_suppoints WHERE sid=:sid ORDER BY id DESC LIMIT ' . $offset . ',' . $pagesize, array(':sid' => $sid));
        return array('rows' => $rows, 'total' => $total, 'pages' => $pages, 'page' => $page, 'pagesize' => $pagesize);
    }

        // 收支统计（今日 / 昨日），语义与原程序保持一致：
    // 收益=提成，消费=消费。
    public static function stats($sid)
    {
        global $DB;
        $sid = intval($sid);
        $today = date('Y-m-d') . ' 00:00:00';
        $lastday = date('Y-m-d', strtotime('-1 day')) . ' 00:00:00';
        $sql = 'SELECT
            SUM(CASE WHEN action=\'提成\' AND addtime>:today THEN point ELSE 0 END) AS income_today,
            SUM(CASE WHEN action=\'消费\' AND addtime>:today THEN point ELSE 0 END) AS outcome_today,
            SUM(CASE WHEN action=\'提成\' AND addtime<=:today AND addtime>:lastday THEN point ELSE 0 END) AS income_lastday,
            SUM(CASE WHEN action=\'消费\' AND addtime<=:today AND addtime>:lastday THEN point ELSE 0 END) AS outcome_lastday
            FROM pre_suppoints WHERE sid=:sid';
        $row = $DB->getRow($sql, array(':sid' => $sid, ':today' => $today, ':lastday' => $lastday));
        if (!$row) $row = array();
        foreach (array('income_today', 'outcome_today', 'income_lastday', 'outcome_lastday') as $k) {
            $row[$k] = round(floatval(isset($row[$k]) ? $row[$k] : 0), 2);
        }
        return $row;
    }

        // 缴纳保证金：余额 -> 保证金（事务）
    public static function payBond($sid, $money, $ip = '')
    {
        global $DB;
        $sid = intval($sid);
        $money = round(floatval($money), 2);
        if ($sid <= 0 || $money <= 0) return array(false, '缴纳金额必须大于0');

        $DB->beginTransaction();
        try {
            $row = $DB->getRow('SELECT rmb,bond FROM pre_supplier WHERE sid=:sid LIMIT 1 FOR UPDATE', array(':sid' => $sid));
            if (!$row) { $DB->rollBack(); return array(false, '供货商不存在'); }
            if (floatval($row['rmb']) < $money) { $DB->rollBack(); return array(false, '余额不足，请先充值'); }
            $DB->exec('UPDATE pre_supplier SET rmb=rmb-:m,bond=bond+:m WHERE sid=:sid', array(':m' => $money, ':sid' => $sid));
            $DB->exec('INSERT INTO pre_suppoints (sid,action,point,bz,addtime) VALUES (:sid,:action,:point,:bz,NOW())',
                array(':sid' => $sid, ':action' => '缴纳保证金', ':point' => $money, ':bz' => '余额缴纳保证金' . $money . '元'));
            $DB->commit();
            if (class_exists('\\sup\\Audit')) Audit::log($sid, 'bond_pay', '缴纳保证金' . $money . '元', $ip);
            return array(true, '缴纳保证金成功');
        } catch (\Throwable $e) {
            $DB->rollBack();
            return array(false, '缴纳失败，请稍后重试');
        }
    }

        // 解冻保证金：保证金 -> 余额（事务）
    public static function thawBond($sid, $money, $ip = '')
    {
        global $DB;
        $sid = intval($sid);
        $money = round(floatval($money), 2);
        if ($sid <= 0 || $money <= 0) return array(false, '解冻金额必须大于0');

        $DB->beginTransaction();
        try {
            $row = $DB->getRow('SELECT bond FROM pre_supplier WHERE sid=:sid LIMIT 1 FOR UPDATE', array(':sid' => $sid));
            if (!$row) { $DB->rollBack(); return array(false, '供货商不存在'); }
            if (floatval($row['bond']) < $money) { $DB->rollBack(); return array(false, '解冻金额不能大于已缴纳保证金'); }
            $DB->exec('UPDATE pre_supplier SET rmb=rmb+:m,bond=bond-:m WHERE sid=:sid', array(':m' => $money, ':sid' => $sid));
            $DB->exec('INSERT INTO pre_suppoints (sid,action,point,bz,addtime) VALUES (:sid,:action,:point,:bz,NOW())',
                array(':sid' => $sid, ':action' => '解冻保证金', ':point' => $money, ':bz' => '保证金解冻到余额' . $money . '元'));
            $DB->commit();
            if (class_exists('\\sup\\Audit')) Audit::log($sid, 'bond_thaw', '解冻保证金' . $money . '元', $ip);
            return array(true, '解冻保证金成功');
        } catch (\Throwable $e) {
            $DB->rollBack();
            return array(false, '解冻失败，请稍后重试');
        }
    }

        // 提交提现申请：事务 + 行锁 + 收款信息校验
    public static function applyWithdraw($sid, $money, $conf, $ip = '')
    {
        global $DB;
        $sid = intval($sid);
        $money = round(floatval($money), 2);
        if ($sid <= 0 || $money <= 0) return array(false, '提现金额必须大于0', 0);

        $rate = isset($conf['sup_tixian_rate']) ? floatval($conf['sup_tixian_rate']) : 100;
        $min = isset($conf['sup_tixian_min']) ? floatval($conf['sup_tixian_min']) : 0;
        if ($money < $min) return array(false, '单笔提现金额不能低于' . $min . '元', 0);
        $realmoney = round($money * $rate / 100, 2);
        if ($realmoney <= 0) return array(false, '实际到账金额必须大于0', 0);

        $DB->beginTransaction();
        try {
            $row = $DB->getRow('SELECT * FROM pre_supplier WHERE sid=:sid LIMIT 1 FOR UPDATE', array(':sid' => $sid));
            if (!$row) { $DB->rollBack(); return array(false, '供货商不存在', 0); }
            if (!empty($conf['sup_skimg']) && !file_exists(ROOT . 'assets/img/skimg/sk_sup' . $sid . '.png')) {
                $DB->rollBack(); return array(false, '请先上传收款图', 0);
            }
            if (empty($row['pay_account']) || empty($row['pay_name'])) {
                $DB->rollBack(); return array(false, '请先设置收款账号', 0);
            }
            if (floatval($row['rmb']) < $money) { $DB->rollBack(); return array(false, '提现金额不能大于余额', 0); }

            $ok = $DB->exec(
                'INSERT INTO pre_suptixian (sid,money,realmoney,pay_type,pay_account,pay_name,status,addtime) VALUES (:sid,:money,:realmoney,:pay_type,:pay_account,:pay_name,0,NOW())',
                array(':sid' => $sid, ':money' => $money, ':realmoney' => $realmoney, ':pay_type' => intval($row['pay_type']), ':pay_account' => $row['pay_account'], ':pay_name' => $row['pay_name'])
            );
            if ($ok === false) { $DB->rollBack(); return array(false, '提现申请写入失败', 0); }
            $ok = $DB->exec('UPDATE pre_supplier SET rmb=rmb-:m WHERE sid=:sid', array(':m' => $money, ':sid' => $sid));
            if ($ok === false) { $DB->rollBack(); return array(false, '余额扣减失败', 0); }
            $DB->exec('INSERT INTO pre_suppoints (sid,action,point,bz,addtime) VALUES (:sid,:action,:point,:bz,NOW())',
                array(':sid' => $sid, ':action' => '提现', ':point' => $money, ':bz' => '余额提现' . $money . '元，实际到账' . $realmoney . '元'));
            $DB->commit();
            if (class_exists('\\sup\\Audit')) Audit::log($sid, 'withdraw_apply', '申请提现' . $money . '元', $ip);
            return array(true, '提现申请成功', $realmoney);
        } catch (\Throwable $e) {
            $DB->rollBack();
            return array(false, '提现失败，请稍后重试', 0);
        }
    }

        // 创建在线充值订单（供前台 ajax 与支付回调共用）
    // 支付成功后由 includes/core.func.php 的 tid=-4 分支调用 changeSupMoney 入账。
    public static function rechargeOrder($sid, $value, $conf, $ip = '')
    {
        global $DB;
        $sid = intval($sid);
        $value = round(floatval($value), 2);
        if ($sid <= 0 || $value <= 0) return array(false, '充值金额必须大于0');
        $min = isset($conf['recharge_min']) ? floatval($conf['recharge_min']) : 0;
        if ($min > 0 && $value < $min) return array(false, '最低充值' . $min . '元');

        $trade_no = date('YmdHis') . rand(111, 999);
        $ok = $DB->exec(
            'INSERT INTO pre_pay (trade_no,tid,input,name,money,ip,addtime,status) VALUES (:trade_no,:tid,:input,:name,:money,:ip,NOW(),0)',
            array(':trade_no' => $trade_no, ':tid' => -4, ':input' => (string)$sid, ':name' => '在线充值余额', ':money' => $value, ':ip' => $ip)
        );
        if ($ok === false) return array(false, '提交订单失败');
        return array(true, '', array('trade_no' => $trade_no, 'money' => $value, 'name' => '在线充值余额'));
    }

        // 提现记录（只读，参数化）
    public static function withdrawLogs($sid, $limit = 10)
    {
        global $DB;
        $limit = max(1, min(100, intval($limit)));
        return $DB->getAll('SELECT * FROM pre_suptixian WHERE sid=:sid ORDER BY id DESC LIMIT ' . $limit, array(':sid' => intval($sid)));
    }

        // 提现失败原因（只读）
    public static function withdrawNote($sid, $id)
    {
        global $DB;
        $row = $DB->getRow('SELECT note FROM pre_suptixian WHERE id=:id AND sid=:sid LIMIT 1', array(':id' => intval($id), ':sid' => intval($sid)));
        return ($row && $row['note'] !== null) ? (string)$row['note'] : '';
    }
}
