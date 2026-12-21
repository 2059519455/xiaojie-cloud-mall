<?php
// 客服会话公共逻辑

if (!function_exists('chat_close_session_core')) {

// 取上一条写语句的影响行数（PdoHelper::exec 带参数时只返回布尔值）
function chat_affected($DB)
{
    try { return intval($DB->getColumn("SELECT ROW_COUNT()")); }
    catch (Exception $e) { return -1; }
    catch (Throwable $e) { return -1; }
}

// 当前操作人（管理员账号名 / 系统）
function chat_admin_name()
{
    global $adminuserrow, $conf;
    if (!empty($adminuserrow['username'])) return (string)$adminuserrow['username'];
    if (!empty($conf['admin_user'])) return (string)$conf['admin_user'];
    return 'admin';
}

function chat_get_session($DB, $sid)
{
    try {
        return $DB->getRow("SELECT * FROM `shua_chat_session` WHERE `id`=? LIMIT 1", [intval($sid)]);
    } catch (Exception $e) {
        return null;
    }
}

// 会话展示名：username > 按 zid 查站点账号 > 访客 IP
function chat_display_name($DB, $row)
{
    $name = isset($row['username']) ? trim((string)$row['username']) : '';
    if ($name !== '') return $name;
    $zid = isset($row['zid']) ? intval($row['zid']) : 0;
    if ($zid <= 0 && isset($row['user_id'])) $zid = intval($row['user_id']);
    if ($zid > 0) {
        try {
            $u = $DB->getRow("SELECT `user`,`nickname` FROM `pre_site` WHERE `zid`=? LIMIT 1", [$zid]);
            if ($u) {
                if (!empty($u['nickname'])) return (string)$u['nickname'];
                if (!empty($u['user'])) return (string)$u['user'];
            }
        } catch (Exception $e) {}
    }
    return isset($row['user_ip']) ? (string)$row['user_ip'] : ('会话 ' . intval($row['id']));
}

// 绑定访客信息：zid 与 user_id 同值写入，兼容两种查询入口
function chat_bind_user($DB, $sid, $zid, $username)
{
    try {
        return $DB->exec(
            "UPDATE `shua_chat_session` SET `zid`=?, `user_id`=?, `username`=? WHERE `id`=?",
            [intval($zid), intval($zid), (string)$username, intval($sid)]
        );
    } catch (Exception $e) { return false; }
}

// 写一条系统提示消息（sender=admin，is_system=1，前台挂件渲染「系统」标）
function chat_system_message($DB, $sid, $content, $isSystem = 1)
{
    try {
        return $DB->exec(
            "INSERT INTO `shua_chat_message` (`session_id`,`sender`,`content`,`type`,`is_system`,`create_time`) VALUES (?,?,?,0,?,NOW())",
            [intval($sid), 'admin', (string)$content, intval($isSystem) ? 1 : 0]
        );
    } catch (Exception $e) { return false; }
}

// 会话关闭前的临近提醒（全站扫描，供前台每10秒轮询的
function chat_autoclose_warn($DB, $minutes)
{
    $minutes = intval($minutes);
    // 按关闭时长决定要发哪几档提前提醒
    if ($minutes > 10) $aheads = array(10, 5);
    elseif ($minutes > 5) $aheads = array(5);
    else return 0; // 关闭时间 <= 5 分钟：不发
    $now = time();
    $sent = 0;
    foreach ($aheads as $ahead) {
        // 静默达到 (关闭时长 - 提前分钟数) 时进入本档窗口
        $threshold = $minutes - $ahead;
        if ($threshold <= 0) continue;
        // 每档窗口宽 5 分钟（=相邻提醒档间隔），10秒轮询不会漏；消息去重保证每档只发一次。
        // 两档 threshold 相差 5 分钟，窗口首尾相接、互不重叠。
        $gap = 5;
        $lo = date('Y-m-d H:i:s', $now - ($threshold + $gap) * 60);
        $hi = date('Y-m-d H:i:s', $now - $threshold * 60);
        try {
            $rows = $DB->getAll(
                "SELECT `id` FROM `shua_chat_session` WHERE `status`=1 AND `last_msg_time`>? AND `last_msg_time`<=? ORDER BY `last_msg_time` ASC LIMIT 200",
                array($lo, $hi)
            );
        } catch (Exception $e) { continue; }
        if (!is_array($rows) || empty($rows)) continue;
        $mark = '【系统提醒】会话将在' . $ahead . '分钟后自动结束';
        foreach ($rows as $r) {
            $sid = intval($r['id']);
            if ($sid <= 0) continue;
            // 去重：该会话已发过本档提醒则跳过（查最近100条消息）
            try {
                $exists = $DB->getColumn(
                    "SELECT COUNT(*) FROM `shua_chat_message` WHERE `session_id`=? AND `is_system`=1 AND `content` LIKE ?",
                    array($sid, '%' . $mark . '%')
                );
            } catch (Exception $e) { $exists = 1; }
            if ($exists) continue;
            chat_system_message($DB, $sid, $mark . '，如有未解决的问题请继续发送消息。', 1);
            $sent++;
        }
    }
    return $sent;
}

// 同一访客的匹配条件（登录按账号，游客按 IP）
function chat_same_visitor($DB, $row)
{
    $zid = isset($row['zid']) ? intval($row['zid']) : 0;
    if ($zid <= 0 && isset($row['user_id'])) $zid = intval($row['user_id']);
    if ($zid > 0) {
        return array('(`zid`=? OR `user_id`=?) AND `id`<>?', array($zid, $zid, intval($row['id'])));
    }
    return array('`zid`=0 AND `user_ip`=? AND `id`<>?', array(isset($row['user_ip']) ? $row['user_ip'] : '', intval($row['id'])));
}

// 关闭会话（核心）
function chat_close_session_core($DB, $sid, $by, $reason = '', $type = 'manual')
{
    $sid = intval($sid);
    if ($sid <= 0) return array('ok' => false, 'code' => -1, 'msg' => '会话参数无效');

    $row = chat_get_session($DB, $sid);
    if (!$row) return array('ok' => false, 'code' => -1, 'msg' => '会话不存在或已被清理');

    if (intval($row['status']) === 0) {
        return array('ok' => true, 'code' => 0, 'already' => true, 'msg' => '该会话已关闭，无需重复操作', 'data' => array(
            'session_id' => $sid, 'status' => 0,
            'close_time' => $row['close_time'], 'close_by' => $row['close_by'],
            'close_type' => $row['close_type'], 'close_reason' => $row['close_reason'],
        ));
    }

    if (function_exists('mb_substr')) $reason = mb_substr(trim((string)$reason), 0, 200, 'utf-8');
    else $reason = substr(trim((string)$reason), 0, 200);
    if ($type !== 'auto') $type = 'manual';
    if ($by === '') $by = ($type === 'auto' ? 'system' : 'admin');

    try {
        $ok = $DB->exec(
            "UPDATE `shua_chat_session` SET `status`=0, `close_time`=NOW(), `close_by`=?, `close_reason`=?, `close_type`=? WHERE `id`=? AND `status`=1",
            [$by, $reason, $type, $sid]
        );
    } catch (Exception $e) { $ok = false; }
    catch (Throwable $e) { $ok = false; }
    if ($ok === false) return array('ok' => false, 'code' => -1, 'msg' => '关闭失败，数据库写入异常');

    $affected = chat_affected($DB);
    $verify = chat_get_session($DB, $sid);
    if (!$verify || intval($verify['status']) !== 0) {
        return array('ok' => false, 'code' => -1, 'msg' => '关闭失败，请刷新后重试');
    }
    // 并发下由别的客服先关闭：本请求不重复写系统消息
    if ($affected === 0 && $verify['close_by'] !== '' && $verify['close_by'] !== $by) {
        return array('ok' => true, 'code' => 0, 'already' => true, 'msg' => '该会话已被其他客服关闭', 'data' => array(
            'session_id' => $sid, 'status' => 0,
            'close_time' => $verify['close_time'], 'close_by' => $verify['close_by'],
            'close_type' => $verify['close_type'], 'close_reason' => $verify['close_reason'],
        ));
    }

    // 前台挂件把消息内容直接拼进 HTML，必须转义管理员输入的关闭原因
    $safeReason = htmlspecialchars($reason, ENT_QUOTES, 'UTF-8');
    $tip = ($type === 'auto')
        ? '【系统】本会话因长时间无新消息已自动结束。如有新的问题，直接发送消息即可开启新会话。'
        : '【系统】本次会话已由客服结束' . ($safeReason !== '' ? '（' . $safeReason . '）' : '') . '。如有新的问题，直接发送消息即可开启新会话。';
    chat_system_message($DB, $sid, $tip);

    return array('ok' => true, 'code' => 0, 'already' => false,
        'msg' => ($type === 'auto' ? '会话已自动关闭' : '会话已关闭'),
        'data' => array(
            'session_id'   => $sid,
            'status'       => 0,
            'close_time'   => $verify['close_time'],
            'close_by'     => $by,
            'close_type'   => $type,
            'reason'       => $reason,
            'close_reason' => $reason, // 与列表接口字段名一致，供工作台即时展示
        ));
}

// 重新打开会话：必须确保该访客当前没有其它活跃会话
function chat_reopen_session_core($DB, $sid, $by)
{
    $sid = intval($sid);
    if ($sid <= 0) return array('ok' => false, 'code' => -1, 'msg' => '会话参数无效');
    $row = chat_get_session($DB, $sid);
    if (!$row) return array('ok' => false, 'code' => -1, 'msg' => '会话不存在或已被清理');
    if (intval($row['status']) === 1) return array('ok' => false, 'code' => -1, 'msg' => '该会话已在进行中');

    list($where, $params) = chat_same_visitor($DB, $row);
    try {
        $other = $DB->getRow("SELECT `id` FROM `shua_chat_session` WHERE `status`=1 AND " . $where . " ORDER BY `id` DESC LIMIT 1", $params);
    } catch (Exception $e) { $other = null; }
    if ($other) {
        return array('ok' => false, 'code' => -2,
            'msg' => '该访客已有进行中的会话 #' . intval($other['id']) . '，不能重开旧会话；请直接接待新会话');
    }

    try {
        $ok = $DB->exec(
            "UPDATE `shua_chat_session` SET `status`=1, `last_msg_time`=NOW(), `reopen_time`=NOW(), `close_time`=NULL, `close_by`='', `close_reason`='', `close_type`='' WHERE `id`=? AND `status`=0",
            [$sid]
        );
    } catch (Exception $e) { $ok = false; }
    catch (Throwable $e) { $ok = false; }
    if ($ok === false) return array('ok' => false, 'code' => -1, 'msg' => '重新打开失败，数据库写入异常');

    $affected = chat_affected($DB);
    $verify = chat_get_session($DB, $sid);
    if (!$verify || intval($verify['status']) !== 1) {
        return array('ok' => false, 'code' => -1, 'msg' => '该会话已被其他操作处理，请刷新后重试');
    }
    // 并发下别的客服已重开：不重复写系统消息
    if ($affected !== 0) {
        chat_system_message($DB, $sid,
            '【系统】会话已由客服 ' . htmlspecialchars($by, ENT_QUOTES, 'UTF-8') . ' 重新打开，可以继续沟通。');
    }
    return array('ok' => true, 'code' => 0, 'msg' => '会话已重新打开',
        'data' => array('session_id' => $sid, 'status' => 1, 'reopen_by' => $by));
}

// 超时自动关闭：按后台「自动关闭时间(分钟)」批量关闭静默会话
function chat_autoclose_idle($DB, $minutes)
{
    $minutes = intval($minutes);
    if ($minutes <= 0) return 0;
    $cut = date('Y-m-d H:i:s', time() - $minutes * 60);
    try {
        $rows = $DB->getAll("SELECT `id` FROM `shua_chat_session` WHERE `status`=1 AND `last_msg_time`<? ORDER BY `last_msg_time` ASC LIMIT 200", [$cut]);
    } catch (Exception $e) { return 0; }
    if (!is_array($rows) || empty($rows)) return 0;
    $n = 0;
    foreach ($rows as $r) {
        if (!is_array($r) || empty($r['id'])) continue;
        $res = chat_close_session_core($DB, $r['id'], 'system', '超时自动关闭', 'auto');
        if (!empty($res['ok']) && empty($res['already'])) $n++;
    }
    return $n;
}

// 统一输出会话状态字段，供工作台只读态判断
function chat_session_state($DB, $row)
{
    return array(
        'status'       => intval($row['status']),
        'close_time'   => (string)$row['close_time'],
        'close_by'     => (string)$row['close_by'],
        'close_reason' => (string)$row['close_reason'],
        'close_type'   => (string)$row['close_type'],
        'reopen_time'  => (string)$row['reopen_time'],
    );
}

} // end function_exists guard
