<?php
namespace sup;

// 供货商举报（全新）：提交 / 列表 / 处理 / QQ查询
class Report
{
    /**
     * 提交举报
     * @param int $sid 被举报供货商
     * @param int $tid 商品ID（可选）
     * @param int $uid 举报人UID（登录时）
     * @param string $reason 理由
     * @param string $content 描述
     * @param string $evidence 证据图片地址（逗号分隔）
     * @param string $qq 举报人QQ（用于后续查询处理结果）
     * @param string $contact 联系方式（可选）
     */
    public static function submit($sid, $tid, $uid, $reason, $content, $evidence, $qq = '', $contact = '')
    {
        global $DB;
        $sid = intval($sid); $tid = intval($tid); $uid = intval($uid);
        $qq = trim((string)$qq); $contact = trim((string)$contact);
        if ($sid <= 0) return array('ok' => false, 'msg' => '供货商不存在');
        if (!in_array($reason, self::reasons(), true)) return array('ok' => false, 'msg' => '举报理由无效');
        if (mb_strlen($content, 'UTF-8') < 5) return array('ok' => false, 'msg' => '请至少填写 5 个字的描述');
        if (!preg_match('/^\d{5,12}$/', $qq)) return array('ok' => false, 'msg' => '请填写正确的QQ号（5-12位数字），用于查询处理结果');
        if (mb_strlen($contact, 'UTF-8') > 50) return array('ok' => false, 'msg' => '联系方式过长');
        // 证据地址：仅保留合法的站内相对路径或 http(s) 链接，多个用英文逗号分隔；总长截断到 191
        $evidence = self::filterEvidence($evidence);
        // 防刷：同一QQ对同一供货商10分钟内不可重复提交
        $last = $DB->getRow("SELECT addtime FROM pre_supplier_report WHERE sid=:sid AND qq=:qq ORDER BY id DESC LIMIT 1",
            array(':sid' => $sid, ':qq' => $qq));
        if ($last && !empty($last['addtime']) && (time() - strtotime($last['addtime'])) < 600) {
            return array('ok' => false, 'msg' => '请勿重复提交，10分钟后再试');
        }
        $DB->exec('INSERT INTO pre_supplier_report (sid,tid,uid,reason,content,evidence,qq,contact,status,addtime) VALUES (:sid,:tid,:uid,:reason,:content,:evidence,:qq,:contact,0,NOW())',
            array(':sid' => $sid, ':tid' => $tid, ':uid' => $uid, ':reason' => $reason, ':content' => $content,
                  ':evidence' => $evidence, ':qq' => $qq, ':contact' => $contact));
        return array('ok' => true, 'msg' => '举报已提交，可用QQ号查询处理结果');
    }

    /**
     * 过滤证据图片地址：只允许站内相对路径（assets/…）或 http(s) 链接；
     * 多个用英文逗号分隔，总长度截断到 191（与字段长度一致）。
     */
    public static function filterEvidence($evidence)
    {
        $evidence = trim((string)$evidence);
        if ($evidence === '') return '';
        $items = array();
        foreach (explode(',', $evidence) as $one) {
            $one = trim($one);
            if ($one === '') continue;
            if (preg_match('#^https?://#i', $one)) {
                $items[] = $one;
            } elseif (preg_match('#^assets/[A-Za-z0-9_/\-]+\.[A-Za-z0-9]{2,5}$#', $one)) {
                $items[] = $one;
            }
        }
        if (empty($items)) return '';
        $out = implode(',', $items);
        if (strlen($out) > 191) {
            $out = substr($out, 0, 191);
            // 截断后可能残留不完整的最后一项，去掉
            $lastComma = strrpos($out, ',');
            if ($lastComma !== false) $out = substr($out, 0, $lastComma);
        }
        return $out;
    }

    public static function reasons()
    {
        return array('商品虚假/诈骗', '发货不及时', '服务态度差', '售假/侵权', '其他违规');
    }

    /** 按QQ查询举报处理状态（前台展示，脱敏供货商信息） */
    public static function queryByQq($qq, $limit = 10)
    {
        global $DB;
        $qq = trim((string)$qq);
        if (!preg_match('/^\d{5,12}$/', $qq)) return array();
        $rows = $DB->getAll("SELECT r.id,r.reason,r.status,r.handle_note,r.reward,r.addtime,r.handle_time,s.user AS sup_user,s.nickname AS sup_nick
            FROM pre_supplier_report r LEFT JOIN pre_supplier s ON s.sid=r.sid
            WHERE r.qq=:qq ORDER BY r.id DESC LIMIT " . intval($limit), array(':qq' => $qq));
        return $rows ? $rows : array();
    }

    public static function statusText($status)
    {
        $status = intval($status);
        if ($status === 1) return '已核实（举报成立）';
        if ($status === 2) return '已驳回（举报不成立）';
        return '处理中';
    }
}
