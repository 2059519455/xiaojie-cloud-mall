<?php
namespace sup;

// 内容域底层：商品 / 卡密的归属校验与参数化操作
class Goods
{
        // 校验商品归属：返回该供货商名下的商品行，否则 null
    public static function ownTool($sid, $tid)
    {
        global $DB;
        return $DB->getRow('SELECT * FROM pre_tools WHERE tid=:tid AND goods_sid=:sid LIMIT 1',
            array(':tid' => intval($tid), ':sid' => intval($sid)));
    }

        // 上架 / 下架（带归属）
    public static function setActive($sid, $tid, $active)
    {
        global $DB;
        $active = intval($active) === 1 ? 1 : 0;
        return $DB->exec('UPDATE pre_tools SET active=:a WHERE tid=:tid AND goods_sid=:sid',
            array(':a' => $active, ':tid' => intval($tid), ':sid' => intval($sid)));
    }

        // 修改排序（带归属、带 cid 防串类）
    public static function setSort($sid, $cid, $tid, $sort)
    {
        global $DB;
        $sort = intval($sort);
        $where = 'tid=:tid AND goods_sid=:sid';
        $data = array(':sort' => $sort, ':tid' => intval($tid), ':sid' => intval($sid));
        if (intval($cid) > 0) { $where .= ' AND cid=:cid'; $data[':cid'] = intval($cid); }
        return $DB->exec('UPDATE pre_tools SET sort=:sort WHERE ' . $where, $data);
    }

        // 删除商品及其卡密（带归属，事务）
    public static function deleteTool($sid, $tid)
    {
        global $DB;
        $sid = intval($sid); $tid = intval($tid);
        if (!$DB->getRow('SELECT tid FROM pre_tools WHERE tid=:tid AND goods_sid=:sid LIMIT 1', array(':tid' => $tid, ':sid' => $sid))) return false;
        $DB->beginTransaction();
        try {
            $DB->exec('DELETE FROM pre_faka WHERE tid=:tid AND sid=:sid', array(':tid' => $tid, ':sid' => $sid));
            $DB->exec('DELETE FROM pre_tools WHERE tid=:tid AND goods_sid=:sid', array(':tid' => $tid, ':sid' => $sid));
            $DB->commit();
            return true;
        } catch (\Throwable $e) { $DB->rollBack(); return false; }
    }

        // 批量操作商品（带归属）
    public static function batchTool($sid, $tids, $op)
    {
        global $DB;
        $sid = intval($sid);
        $tids = array_values(array_unique(array_filter(array_map('intval', (array)$tids))));
        if (!$tids) return 0;
        $in = implode(',', $tids);
        if ($op === 'delete') {
            // 先删除卡密，再删商品，均带归属
            $DB->exec('DELETE FROM pre_faka WHERE tid IN (' . $in . ') AND sid=:sid', array(':sid' => $sid));
            return $DB->exec('DELETE FROM pre_tools WHERE tid IN (' . $in . ') AND goods_sid=:sid', array(':sid' => $sid)) === false ? 0 : count($tids);
        }
        $active = ($op === 'on') ? 1 : 0;
        $ok = $DB->exec('UPDATE pre_tools SET active=:a WHERE tid IN (' . $in . ') AND goods_sid=:sid', array(':a' => $active, ':sid' => $sid));
        return $ok === false ? 0 : count($tids);
    }

        // 分类列表（只读）
    public static function categories()
    {
        global $DB;
        return $DB->getAll('SELECT cid,name FROM pre_class WHERE active=1 ORDER BY sort ASC');
    }

        // 商品列表（带归属 + 分页）
    public static function myTools($sid, $cid = 0, $page = 1, $pagesize = 30, $fakaOnly = false)
    {
        global $DB;
        $sid = intval($sid); $cid = intval($cid);
        $where = 'goods_sid=:sid' . ($fakaOnly ? ' AND is_curl=4 AND audit_status=1' : '');
        $data = array(':sid' => $sid);
        if ($cid > 0) { $where .= ' AND cid=:cid'; $data[':cid'] = $cid; }
        $total = intval($DB->getColumn('SELECT count(*) FROM pre_tools WHERE ' . $where, $data));
        $pages = max(1, (int)ceil($total / $pagesize));
        $page = max(1, min(intval($page), $pages));
        $offset = ($page - 1) * $pagesize;
        $rows = $DB->getAll('SELECT * FROM pre_tools WHERE ' . $where . ' ORDER BY sort ASC LIMIT ' . $offset . ',' . $pagesize, $data);
        return array('rows' => $rows, 'total' => $total, 'pages' => $pages, 'page' => $page);
    }

        // 发卡库存（含剩余/售出统计，带归属 + 分页）
    public static function fakaTools($sid, $cid = 0, $tid = 0, $page = 1, $pagesize = 30)
    {
        global $DB;
        $sid = intval($sid); $cid = intval($cid); $tid = intval($tid);
        $where = 'a.goods_sid=:sid AND a.is_curl=4 AND a.audit_status=1';
        $data = array(':sid' => $sid);
        if ($cid > 0) { $where .= ' AND a.cid=:cid'; $data[':cid'] = $cid; }
        if ($tid > 0) { $where .= ' AND a.tid=:tid'; $data[':tid'] = $tid; }
        $total = intval($DB->getColumn('SELECT count(*) FROM pre_tools a WHERE ' . $where, $data));
        $pages = max(1, (int)ceil($total / $pagesize));
        $page = max(1, min(intval($page), $pages));
        $offset = ($page - 1) * $pagesize;
        // 子查询用已 intval 校验的 sid 字面量，避免重复命名占位符绑定歧义
        $sql = 'SELECT a.*,
            (SELECT count(*) FROM pre_faka b WHERE b.tid=a.tid AND b.sid=' . $sid . ' AND b.orderid=0) AS leftcount,
            (SELECT count(*) FROM pre_faka b WHERE b.tid=a.tid AND b.sid=' . $sid . ' AND b.orderid<>0) AS sellcount
            FROM pre_tools a WHERE ' . $where . ' ORDER BY a.sort ASC LIMIT ' . $offset . ',' . $pagesize;
        $rows = $DB->getAll($sql, $data);
        return array('rows' => $rows, 'total' => $total, 'pages' => $pages, 'page' => $page);
    }

        // 卡密列表条件构造（带归属，参数化）
    public static function kmsWhere($sid, $params)
    {
        $where = 'sid=:sid';
        $data = array(':sid' => intval($sid));
        if (isset($params['kw']) && $params['kw'] !== '') {
            $where .= ' AND (`km`=:kw OR `pw`=:kw)';
            $data[':kw'] = (string)$params['kw'];
        }
        if (isset($params['kid']) && intval($params['kid']) > 0) {
            $where .= ' AND kid=:kid'; $data[':kid'] = intval($params['kid']);
        }
        if (isset($params['orderid']) && intval($params['orderid']) > 0) {
            $where .= ' AND orderid=:orderid'; $data[':orderid'] = intval($params['orderid']);
        }
        if (isset($params['tid']) && intval($params['tid']) > 0) {
            $where .= ' AND tid=:tid'; $data[':tid'] = intval($params['tid']);
        }
        if (isset($params['use']) && $params['use'] === '0') { $where .= ' AND orderid=0'; }
        if (isset($params['use']) && $params['use'] === '1') { $where .= ' AND orderid<>0'; }
        return array($where, $data);
    }

        // 卡密分页（带归属）
    public static function kmsPage($sid, $params, $page = 1, $pagesize = 30)
    {
        global $DB;
        list($where, $data) = self::kmsWhere($sid, $params);
        $total = intval($DB->getColumn('SELECT count(*) FROM pre_faka WHERE ' . $where, $data));
        $pages = max(1, (int)ceil($total / $pagesize));
        $page = max(1, min(intval($page), $pages));
        $offset = ($page - 1) * $pagesize;
        $rows = $DB->getAll('SELECT * FROM pre_faka WHERE ' . $where . ' ORDER BY kid DESC LIMIT ' . $offset . ',' . $pagesize, $data);
        return array('rows' => $rows, 'total' => $total, 'pages' => $pages, 'page' => $page);
    }

        // 加卡（带归属，返回成功条数）
    public static function addKms($sid, $tid, $kms, $split, $checkRepeat)
    {
        global $DB;
        $sid = intval($sid); $tid = intval($tid);
        if (!self::ownTool($sid, $tid)) return -1; // 商品不属于该供货商
        $lines = preg_split('/\r\n|\r|\n/', (string)$kms);
        $split = (string)$split;
        $added = 0;
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') continue;
            $arr = ($split === '') ? preg_split('/\s+/', $line, 2) : explode($split, $line, 2);
            $km = trim(isset($arr[0]) ? $arr[0] : '');
            $pw = trim(isset($arr[1]) ? $arr[1] : '');
            if ($km === '') continue;
            if ($checkRepeat && $DB->getColumn('SELECT count(*) FROM pre_faka WHERE km=:km LIMIT 1', array(':km' => $km))) continue;
            if ($DB->exec('INSERT INTO pre_faka (tid,sid,km,pw,addtime) VALUES (:tid,:sid,:km,:pw,NOW())',
                array(':tid' => $tid, ':sid' => $sid, ':km' => $km, ':pw' => $pw)) !== false) $added++;
        }
        return $added;
    }

        // 删除单张卡密（带归属）
    public static function delKm($sid, $kid)
    {
        global $DB;
        return $DB->exec('DELETE FROM pre_faka WHERE kid=:kid AND sid=:sid', array(':kid' => intval($kid), ':sid' => intval($sid)));
    }

        // 批量删除卡密（带归属）
    public static function delKms($sid, $kids)
    {
        global $DB;
        $kids = array_values(array_unique(array_filter(array_map('intval', (array)$kids))));
        if (!$kids) return 0;
        $in = implode(',', $kids);
        $ok = $DB->exec('DELETE FROM pre_faka WHERE kid IN (' . $in . ') AND sid=:sid', array(':sid' => intval($sid)));
        return $ok === false ? 0 : count($kids);
    }

        // 清空卡密：type=all 全部 / used 已使用（带归属）
    public static function clearKms($sid, $tid, $type)
    {
        global $DB;
        $where = 'tid=:tid AND sid=:sid';
        if ($type === 'used') $where .= ' AND orderid<>0';
        return $DB->exec('DELETE FROM pre_faka WHERE ' . $where, array(':tid' => intval($tid), ':sid' => intval($sid)));
    }

        // 导出卡密（带归属，返回行数组）
    public static function exportKms($sid, $params, $limit = 0)
    {
        global $DB;
        list($where, $data) = self::kmsWhere($sid, $params);
        $sql = 'SELECT * FROM pre_faka WHERE ' . $where . ' ORDER BY kid ASC';
        if ($limit > 0) $sql .= ' LIMIT ' . intval($limit);
        return $DB->getAll($sql, $data);
    }

        // 导出时标记卡密为已使用（带归属）
    public static function markKmsUsed($sid, $kids)
    {
        global $DB;
        $kids = array_values(array_unique(array_filter(array_map('intval', (array)$kids))));
        if (!$kids) return;
        $in = implode(',', $kids);
        $DB->exec('UPDATE pre_faka SET orderid=1,usetime=NOW() WHERE kid IN (' . $in . ') AND sid=:sid AND orderid=0', array(':sid' => intval($sid)));
    }
}
