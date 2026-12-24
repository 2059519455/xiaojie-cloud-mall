<?php
// 统一资金服务层：用户/供货商资金的原子变更与流水，全部收敛到这里。
// changeUserMoney() / changeSupMoney() 为兼容旧调用点，委托本类实现。
// \sup\Money::change() 为供货商域的强一致实现（事务+行锁），供提现等关键路径使用。
namespace lib;

class MoneyService
{
    /**
     * 用户余额变更（原子 SQL + 流水 + 可选余额变动通知）
     * @return bool 成功 true；余额不足/用户不存在/金额非法 false
     */
    public static function userChange($zid, $money, $add = true, $action = null, $bz = null, $orderid = null)
    {
        global $DB;
        $zid = intval($zid);
        $money = round(floatval($money), 2);
        if ($zid <= 0 || $money <= 0) return false;

        $action = addslashes($action);
        $bz = addslashes($bz);

        // 事务包裹"余额变更+流水"，保证二者同成同败；若外层已开事务则不重复开启（兼容订单/退款嵌套调用）
        $ownTx = false;
        if (method_exists($DB, 'inTransaction') && !$DB->inTransaction()) {
            $DB->beginTransaction();
            $ownTx = true;
        }
        try {
            if ($add) {
                $res = $DB->execRows("UPDATE pre_site SET rmb = rmb + :money WHERE zid = :zid", [':money'=>$money, ':zid'=>$zid]);
            } else {
                $res = $DB->execRows("UPDATE pre_site SET rmb = rmb - :money WHERE zid = :zid AND rmb >= :money", [':money'=>$money, ':zid'=>$zid]);
            }
            // 受影响行数 0 = 用户不存在或余额不足，禁止继续记流水/发通知
            if ($res !== 1) {
                if ($ownTx) $DB->rollBack();
                return false;
            }

            if ($orderid) {
                $ins = $DB->exec("INSERT INTO `pre_points` (`zid`, `action`, `point`, `bz`, `addtime`, `orderid`) VALUES (:zid, :action, :point, :bz, NOW(), :orderid)", [':zid'=>$zid, ':action'=>$action, ':point'=>$money, ':bz'=>$bz, ':orderid'=>$orderid]);
            } else {
                $ins = $DB->exec("INSERT INTO `pre_points` (`zid`, `action`, `point`, `bz`, `addtime`) VALUES (:zid, :action, :point, :bz, NOW())", [':zid'=>$zid, ':action'=>$action, ':point'=>$money, ':bz'=>$bz]);
            }
            // PDO 为 SILENT 模式，INSERT 失败只返回 false 不抛异常，需显式判断以触发回滚
            if ($ins === false) {
                if ($ownTx) $DB->rollBack();
                return false;
            }
            if ($ownTx) $DB->commit();
        } catch (\Throwable $e) {
            if ($ownTx) { try { $DB->rollBack(); } catch (\Throwable $e2) {} }
            return false;
        }
        // 余额变动通知：充值/退款/返利/赠送有专属通知，跳过避免重复
        if (function_exists('notify_push') && !in_array($action, array('充值', '退款', '充值返利', '赠送'), true)) {
            $_bu = $DB->getRow("SELECT user,email,phone FROM pre_site WHERE zid=:z LIMIT 1", array(':z' => $zid));
            if ($_bu) {
                notify_push('balance_change', array(
                    'uid' => $zid, 'zid' => $zid, 'username' => $_bu['user'],
                    'money' => $money, 'action' => str_replace('\\', '', $action),
                    'content' => ($add ? '增加' : '减少').$money.'元（'.str_replace('\\', '', $action).'），请登录用户中心查看。',
                    'email' => $_bu['email'] ?? '', 'phone' => $_bu['phone'] ?? '',
                ));
            }
        }
        return true;
    }

    /**
     * 供货商余额变更（原子 SQL + 流水）
     * @return bool
     */
    public static function supChange($sid, $money, $add = true, $action = null, $bz = null)
    {
        global $DB;
        $sid = intval($sid);
        $money = round(floatval($money), 2);
        if ($sid <= 0 || $money <= 0) return false;

        $action = addslashes($action);
        $bz = addslashes($bz);

        // 事务包裹"余额变更+流水"，保证二者同成同败；若外层已开事务则不重复开启
        $ownTx = false;
        if (method_exists($DB, 'inTransaction') && !$DB->inTransaction()) {
            $DB->beginTransaction();
            $ownTx = true;
        }
        try {
            // rmb=rmb±money 单条 SQL 原子完成；扣款带 rmb>=money 防止扣成负数
            if ($add) {
                $res = $DB->execRows("UPDATE pre_supplier SET rmb=round(rmb+:money, 2) WHERE sid=:sid", [':money'=>$money, ':sid'=>$sid]);
            } else {
                $res = $DB->execRows("UPDATE pre_supplier SET rmb=round(rmb-:money, 2) WHERE sid=:sid AND rmb>=:money", [':money'=>$money, ':sid'=>$sid]);
            }
            if ($res !== 1) {
                if ($ownTx) $DB->rollBack();
                return false;
            }

            $ins = $DB->exec("INSERT INTO `pre_suppoints` (`sid`, `action`, `point`, `bz`, `addtime`) VALUES (:sid, :action, :point, :bz, NOW())", [':sid'=>$sid, ':action'=>$action, ':point'=>$money, ':bz'=>$bz]);
            if ($ins === false) {
                if ($ownTx) $DB->rollBack();
                return false;
            }
            if ($ownTx) $DB->commit();
        } catch (\Throwable $e) {
            if ($ownTx) { try { $DB->rollBack(); } catch (\Throwable $e2) {} }
            return false;
        }
        return true;
    }

    /** 用户当前余额 */
    public static function userBalance($zid)
    {
        global $DB;
        return round(floatval($DB->getColumn("SELECT rmb FROM pre_site WHERE zid=:z LIMIT 1", [':z'=>intval($zid)])), 2);
    }

    /** 供货商当前余额 */
    public static function supBalance($sid)
    {
        global $DB;
        return round(floatval($DB->getColumn("SELECT rmb FROM pre_supplier WHERE sid=:s LIMIT 1", [':s'=>intval($sid)])), 2);
    }
}
