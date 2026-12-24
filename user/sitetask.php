<?php

include "../includes/common.php";

function createSiteTaskLogTable() {
    global $DB;
    
    $sql = "CREATE TABLE IF NOT EXISTS `pre_sitetask_log` (
      `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
      `userid` int(11) unsigned NOT NULL,
      `taskid` int(11) unsigned NOT NULL,
      `taskname` varchar(255) NOT NULL,
      `money` varchar(32) NOT NULL,
      `addtime` datetime DEFAULT NULL,
      `status` tinyint(1) NOT NULL DEFAULT 0,
      `remark` text,
      PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='站点任务记录表';";
    
    try {
        $DB->exec($sql);
    } catch (Exception $e) {
    }
}

createSiteTaskLogTable();

$title = "站点任务";
include "./head.php";
if ($islogin2 == 1) {
} else {
    exit("<script language='javascript'>window.location.href='./login.php';</script>");
}

$my = isset($_GET["my"]) ? $_GET["my"] : null;

if ($my == "claim") {
    $taskid = intval($_GET["id"]);
    $uid = intval($userrow['zid']);
    $today = date('Y-m-d');
    $task = $DB->getRow("SELECT * FROM pre_sitetask WHERE id=:id AND active=1 LIMIT 1", array(':id' => $taskid));
    
    if (!$task) {
        showmsg('任务不存在或已关闭！', 3);
    }
    
    $count = $DB->getColumn("SELECT COUNT(*) FROM pre_sitetask_log WHERE userid=:uid AND taskid=:taskid AND DATE(addtime)=:today", array(':uid' => $uid, ':taskid' => $taskid, ':today' => $today));
    
    if ($count > 0) {
        showmsg('今天已提交过该任务申请！', 3);
    }
    
    $totalCount = $DB->getColumn("SELECT COUNT(*) FROM pre_sitetask_log WHERE taskid=:taskid AND status=1", array(':taskid' => $taskid));
    if ($totalCount >= $task['quantity']) {
        showmsg('该任务奖励已发放完毕！', 3);
    }
    
    // 统一条件判定（复用公共函数）
    $cond = sitetask_check_condition($task, $uid);
    if (!$cond['completed']) {
        showmsg('您还未完成该任务条件（' . $cond['detail'] . '，当前 ' . $cond['current'] . $cond['unit'] . '）！', 3);
    }

    $auditMode = (isset($conf['sitetask_audit']) ? $conf['sitetask_audit'] : '1') == '1';
    $amount = round(floatval($task['money']), 2);

    if ($auditMode) {
        // 人工审核：提交待审申请
        $DB->exec("INSERT INTO pre_sitetask_log (userid, taskid, taskname, money, addtime, status) VALUES (:uid, :taskid, :taskname, :money, :addtime, 0)", array(':uid' => $uid, ':taskid' => $taskid, ':taskname' => $task['name'], ':money' => $task['money'], ':addtime' => $date));
        showmsg('任务申请已提交，请等待管理员审核！<br/><br/><a href="./sitetask.php">>>返回任务列表</a>', 1);
    } else {
        // 自动发放：条件满足直接发奖（事务保证 log + 资金原子）
        $DB->beginTransaction();
        try {
            if ($amount <= 0) throw new Exception('任务奖励金额异常');
            if (!\lib\MoneyService::userChange($uid, $amount, true, '任务奖励', '自动完成任务「' . $task['name'] . '」奖励')) {
                throw new Exception('奖励发放失败');
            }
            $DB->exec("INSERT INTO pre_sitetask_log (userid, taskid, taskname, money, addtime, status) VALUES (:uid, :taskid, :taskname, :money, :addtime, 1)", array(':uid' => $uid, ':taskid' => $taskid, ':taskname' => $task['name'], ':money' => $task['money'], ':addtime' => $date));
            $DB->commit();
            showmsg('任务完成，奖励 ' . $amount . ' 元已自动发放！<br/><br/><a href="./sitetask.php">>>返回任务列表</a>', 1);
        } catch (Exception $e) {
            $DB->rollBack();
            showmsg('奖励发放失败：' . $e->getMessage(), 4);
        }
    }
} else {
?>
<div class="wrapper-md">
    <div class="row">
        <div class="col-sm-12">
            <div class="panel panel-default">
                <div class="panel-heading font-bold">
                    <i class="fa fa-tasks"></i> 站点任务
                </div>
                <div class="panel-body">
                    <p class="text-muted"><?php echo (isset($conf["sitetask_audit"]) ? $conf["sitetask_audit"] : "1") == "1" ? "完成任务提交申请，等待管理员审核后即可获得奖励！" : "完成任务后点击「获取奖励」，系统自动检测条件并发放奖励！"; ?></p>
                </div>
                <div class="table-responsive">
                    <table class="table table-striped b-t b-light">
                        <thead>
                            <tr>
                                <th>任务名称</th>
                                <th>任务类型</th>
                                <th>任务条件</th>
                                <th>奖励金额</th>
                                <th>剩余数量</th>
                                <th>状态</th>
                                <th>操作</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $uid = intval($userrow['zid']);
                            $rs = $DB->query("SELECT * FROM pre_sitetask WHERE active=1 ORDER BY sort ASC");
                            $today = date('Y-m-d');
                            while ($res = $rs->fetch()) {
                                $type = $res['type'] == 0 ? '今日' : '总计';
                                $tasktype = sitetask_type($res['task']);
                                if ($res['task'] == 5) {
                                    $tasktype = $tasktype . '任务';
                                } else {
                                    $tasktype = $type . $tasktype . '任务';
                                }
                                
                                $claimed = $DB->getColumn("SELECT COUNT(*) FROM pre_sitetask_log WHERE userid=:uid AND taskid=:taskid AND DATE(addtime)=:today", array(':uid' => $uid, ':taskid' => $res['id'], ':today' => $today));
                                $totalClaimed = $DB->getColumn("SELECT COUNT(*) FROM pre_sitetask_log WHERE taskid=:taskid AND status=1", array(':taskid' => $res['id']));
                                $remain = $res['quantity'] - $totalClaimed;
                                
                                $btnClass = $claimed > 0 ? 'btn-default' : 'btn-success';
                                $auditMode = (isset($conf['sitetask_audit']) ? $conf['sitetask_audit'] : '1') == '1';
                                $btnText = $claimed > 0 ? ($auditMode ? '今日已提交' : '今日已领取') : ($auditMode ? '提交审核' : '获取奖励');
                                $disabled = $claimed > 0 || $remain <= 0 ? 'disabled' : '';
                                
                                echo '<tr>
                                    <td>' . $res['name'] . '</td>
                                    <td>' . $tasktype . '</td>
                                    <td>' . $res['value'] . '</td>
                                    <td><span class="text-danger">' . $res['money'] . ' 元</span></td>
                                    <td>' . ($remain > 0 ? $remain : '<span class="text-muted">已领完</span>') . '</td>
                                    <td>' . ($res['desc'] ? $res['desc'] : '-') . '</td>
                                    <td>
                                        <a href="./sitetask.php?my=claim&id=' . $res['id'] . '" class="btn ' . $btnClass . ' btn-sm" ' . $disabled . '>
                                            <i class="fa fa-paper-plane"></i> ' . $btnText . '
                                        </a>
                                    </td>
                                </tr>';
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <div class="panel panel-default">
                <div class="panel-heading font-bold">
                    <i class="fa fa-history"></i> 我的任务记录
                </div>
                <div class="table-responsive">
                    <table class="table table-striped b-t b-light">
                        <thead>
                            <tr>
                                <th>任务名称</th>
                                <th>奖励金额</th>
                                <th>提交时间</th>
                                <th><?php echo (isset($conf["sitetask_audit"]) ? $conf["sitetask_audit"] : "1") == "1" ? "审核状态" : "领取状态"; ?></th>
                                <th>备注</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $logRs = $DB->query("SELECT * FROM pre_sitetask_log WHERE userid=:uid ORDER BY id DESC LIMIT 20", array(':uid' => $uid));
                            while ($log = $logRs->fetch()) {
                                $statusText = '';
                                $statusClass = '';
                                switch ($log['status']) {
                                    case 0:
                                        $statusText = '待审核';
                                        $statusClass = 'label-warning';
                                        break;
                                    case 1:
                                        $statusText = '已通过';
                                        $statusClass = 'label-success';
                                        break;
                                    case 2:
                                        $statusText = '已拒绝';
                                        $statusClass = 'label-danger';
                                        break;
                                }
                                echo '<tr>
                                    <td>' . $log['taskname'] . '</td>
                                    <td><span class="text-success">' . $log['money'] . ' 元</span></td>
                                    <td>' . $log['addtime'] . '</td>
                                    <td><span class="label ' . $statusClass . '">' . $statusText . '</span></td>
                                    <td>' . ($log['remark'] ? $log['remark'] : '-') . '</td>
                                </tr>';
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?php
}
include "./foot.php";
?>