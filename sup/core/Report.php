<?php
namespace sup;

// 供货商举报（全新）：提交 / 列表 / 处理
class Report
{
    public static function submit($sid, $tid, $uid, $reason, $content, $evidence)
    {
        global $DB;
        $sid = intval($sid); $tid = intval($tid); $uid = intval($uid);
        if ($sid <= 0) return array('ok' => false, 'msg' => '供货商不存在');
        if (!in_array($reason, self::reasons(), true)) return array('ok' => false, 'msg' => '举报理由无效');
        if (mb_strlen($content, 'UTF-8') < 5) return array('ok' => false, 'msg' => '请至少填写 5 个字的描述');
        $DB->exec('INSERT INTO pre_supplier_report (sid,tid,uid,reason,content,evidence,status,addtime) VALUES (:sid,:tid,:uid,:reason,:content,:evidence,0,NOW())',
            array(':sid' => $sid, ':tid' => $tid, ':uid' => $uid, ':reason' => $reason, ':content' => $content, ':evidence' => $evidence));
        return array('ok' => true, 'msg' => '举报已提交，我们会尽快处理');
    }
    public static function reasons()
    {
        return array('商品虚假/诈骗', '发货不及时', '服务态度差', '售假/侵权', '其他违规');
    }
}
