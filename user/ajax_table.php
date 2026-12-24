<?php
include("../includes/common.php");
@header('Content-Type: application/json; charset=UTF-8');
$act = $_GET['act'] ?? exit('{"code":403}');
if (!checkRefererHost()) exit('{"code":403}');
if (!$islogin2) exit('{"code":-1,"msg":"未登录"}');

switch ($act) {
case 'loginLog':
    $rs = $DB->getAll("SELECT `param`,`addtime` FROM pre_logs WHERE action='分站登录' and param LIKE :__cs0 order by id desc limit 10",array(':__cs0' => '%'.$userrow['user'].'%'));
    $list = [];
    foreach ($rs as $res) {
        // 提取User信息
        $userPos = strpos($res['param'], "User:");
        $ipPos = strpos($res['param'], "IP:");
        
        if ($userPos === false || $ipPos === false) continue;
        
        // 验证用户名匹配（防止类似用户名混淆）
        $phonePos = strpos($res['param'], "Phone:");
        if ($phonePos !== false && $phonePos < $ipPos) {
            // 如果有手机号，提取User:到Phone:之间的内容
            $userStr = trim(substr($res['param'], $userPos + 5, $phonePos - $userPos - 5));
        } else {
            // 如果没有手机号，提取User:到IP:之间的内容
            $userStr = trim(substr($res['param'], $userPos + 5, $ipPos - $userPos - 5));
        }
        
        if ($userStr <> $userrow['user']) continue;
        
        // 提取IP
        $ip = trim(substr($res['param'], $ipPos + 3));
        
        // 提取手机号（如果有）
        $phone = '-';
        if ($phonePos !== false) {
            // 提取 Phone: 到 IP: 之间的内容
            $phoneStr = trim(substr($res['param'], $phonePos + 6, $ipPos - $phonePos - 6));
            if (!empty($phoneStr)) {
                $phone = $phoneStr;
                // 手机号脱敏处理（可选）：中间4位隐藏
                // $phone = substr_replace($phone, '****', 3, 4);
            }
        }
        
        $list[] = [
            'time' => $res['addtime'],
            'ip' => $ip,
            'phone' => $phone
        ];
    }
    unset($rs);
    exit(json_encode(['code' => 0, 'list' => $list]));
    break;
    case 'userList':
        if ($userrow['power']<1) exit('{"code":-1,"msg":"权限不足"}');
        $sql = " upzid=:upzid AND power=0";
        $params = [':upzid' => $userrow['zid']];
        if (!empty($_POST['zid'])) {
            $zid = (int)$_POST['zid'];
            $sql .= " AND zid=:zid";
            $params[':zid'] = $zid;
        }
        if(!empty($_POST['kw']) && !empty($_POST['type'])){
            $kw = trim($_POST['kw']);
            switch ($_POST['type']){
                case 1:
                    $sql.=" AND zid = :kw";
                    $params[':kw'] = $kw;
                    break;
                case 2:
                    $sql.=" AND user = :kw";
                    $params[':kw'] = $kw;
                    break;
                case 3:
                    $sql.=" AND qq = :kw";
                    $params[':kw'] = $kw;
                    break;
                default:
                    $sql.=" AND (user=:kw or zid=:kw or qq=:kw)";
                    $params[':kw'] = $kw;
                    break;
            }

        }
        $offset = intval($_POST['offset']);
        $limit = intval($_POST['limit']);
        $total = $DB->getColumn("SELECT count(*) from pre_site WHERE{$sql}", $params);
        $list = $DB->getAll("SELECT zid,user,rmb,qq,addtime FROM pre_site WHERE{$sql} ORDER BY zid DESC LIMIT $offset,$limit", $params);
        exit(json_encode(['total' => $total, 'rows' => $list]));
        break;
    case 'siteList':
        if ($userrow['power']<2) exit('{"code":-1,"msg":"权限不足"}');
        $sql = " upzid=:upzid AND power=1";
        $params = [':upzid' => $userrow['zid']];
        if (!empty($_POST['zid'])) {
            $zid = (int)$_POST['zid'];
            $sql .= " AND zid=:zid";
            $params[':zid'] = $zid;
        }
        if(!empty($_POST['kw']) && !empty($_POST['type'])){
            $kw = trim($_POST['kw']);
            switch ($_POST['type']){
                case 1:
                    $sql.=" AND zid = :kw";
                    break;
                case 2:
                    $sql.=" AND user = :kw";
                    break;
                case 3:
                    $sql.=" AND qq = :kw";
                    break;
                case 4:
                    $sql.=" AND domain = :kw";
                    break;
                case 5:
                    $sql.=" AND domain2 = :kw";
                    break;
                default:
                    $sql.=" AND (user=:kw or zid=:kw or qq=:kw or domain=:kw or domain2=:kw)";
                    break;
            }
            $params[':kw'] = $kw;
        }
        $offset = intval($_POST['offset']);
        $limit = intval($_POST['limit']);
        $total = $DB->getColumn("SELECT count(*) from pre_site WHERE{$sql}", $params);
        $list = $DB->getAll("SELECT zid,user,rmb,qq,addtime,endtime,domain,domain2,sitename FROM pre_site WHERE{$sql} ORDER BY zid DESC LIMIT $offset,$limit", $params);
        exit(json_encode(['total' => $total, 'rows' => $list]));
        break;
    case 'toolList':
        $sql = " active=1";
        $params = [];
        if (isset($_POST['cid']) && $_POST['cid'] > 0) {
            $cid = (int)$_POST['cid'];
            $sql .= " AND cid=:cid";
            $params[':cid'] = $cid;
        }
        if (!empty($_POST['name'])) {
            $sql .= " AND name LIKE :name";
            $params[':name'] = '%' . $_POST['name'] . '%';
        }
        if (!empty($_POST['tid'])) {
            $tid = (int)$_POST['tid'];
            $sql .= " AND tid=:tid";
            $params[':tid'] = $tid;
        }
        $offset = intval($_POST['offset']);
        $limit = intval($_POST['limit']);
        $price_obj = new \lib\Price($userrow['zid'],$userrow);
        $total = $DB->getColumn("SELECT count(*) from pre_tools WHERE{$sql}", $params);
        $rs = $DB->getAll("SELECT tid,name,cost,cost2,price,prid,close,cid FROM pre_tools WHERE{$sql} order by sort asc limit $offset,$limit", $params);
        unset($islogin2);
        $list = [];
        foreach ($rs as $res){
            $price_obj->setToolInfo($res['tid'],$res);
            if($userrow['power']==2){
                $res['cost'] = $price_obj->getToolCost2($res['tid']);
                $res['cost2'] = $price_obj->getToolCost($res['tid']);
            }else{
                $res['cost'] = $price_obj->getToolCost($res['tid']);
                unset($res['cost2']);
            }
            $res['price'] = $price_obj->getToolPrice($res['tid']);
            $res['close'] = $price_obj->getToolDel($res['tid'])==1 || $res['close']==1?1:0;
            unset($res['prid']);
            $list[] = $res;
        }
        exit(json_encode(['total' => $total, 'rows' => $list, 'power' => $userrow['power']]));
        break;
    case 'orderList':
        $params = [];
        $sqls = $userrow['power'] > 0 ? " A.`zid`=:ownerzid" : " A.`userid`=:ownerzid";
        $params[':ownerzid'] = $userrow['zid'];
        if (!empty($_POST['starttime'])) {
            $sqls .= " AND A.`addtime`>=:starttime";
            $params[':starttime'] = $_POST['starttime'] . ' 00:00:00';
        }
        if (!empty($_POST['endtime'])) {
            $sqls .= " AND A.`endtime`<=:endtime";
            $params[':endtime'] = $_POST['endtime'] . ' 23:59:59';
        }
        if (!empty($_POST['kw'])) {
            $sqls .= " AND (A.`input`=:kw OR A.`id`=:kw OR A.`tradeno`=:kw)";
            $params[':kw'] = $_POST['kw'];
        }
        if (isset($_POST['type']) && $_POST['type'] >= 0) {
            $type = (int)$_POST['type'];
            $sqls .= " AND A.`status`=:status";
            $params[':status'] = $type;
        }
        $offset = intval($_POST['offset']);
        $limit = intval($_POST['limit']);
        $total = $DB->getColumn("SELECT count(*) from pre_orders A WHERE{$sqls}", $params);
        $list = $DB->getAll("SELECT A.id,A.input,A.userid,A.djzt,A.value,A.addtime,A.status,B.name FROM pre_orders A left join pre_tools B on A.tid=B.tid WHERE{$sqls} ORDER BY id DESC LIMIT $offset,$limit", $params);
        $newList = [];
        foreach ($list as $row) {
            $row['showOrderSkey'] = md5($row['id'] . SYS_KEY . $row['id']);
            if ($row['userid'] <> $userrow['zid']) {
                if ($row['djzt'] == 3) {
                    $row['input'] = '****' . substr($row['input'], 4);
                }
                $row['notShow'] = true;
            }
            $newList[] = $row;
        }
        unset($list);
        exit(json_encode(['total' => $total, 'rows' => $newList, 'gg_search' => $conf['gg_search']]));
        break;
    case 'recordList':
        $sql = " zid=$zid";
        $offset = intval($_POST['offset']);
        $limit = intval($_POST['limit']);
        $total = $DB->getColumn("SELECT count(*) from pre_points WHERE{$sql}");
        $list = $DB->getAll("SELECT * FROM pre_points WHERE{$sql} order by id desc limit $offset,$limit");
        exit(json_encode(['total' => $total, 'rows' => $list]));
        break;
    case 'recordData':
        $thtime = date("Y-m-d") . ' 00:00:00';
        $lastday = date("Y-m-d", strtotime("-1 day")) . ' 00:00:00';
        $income_today = $DB->getColumn("SELECT sum(point) FROM pre_points WHERE zid=:__cs0 AND action='提成' AND addtime>:__cs1",array(':__cs0' => $userrow['zid'],':__cs1' => $thtime));
        $outcome_today = $DB->getColumn("SELECT sum(point) FROM pre_points WHERE zid=:__cs0 AND action='消费' AND addtime>:__cs1",array(':__cs0' => $userrow['zid'],':__cs1' => $thtime));
        $income_lastday = $DB->getColumn("SELECT sum(point) FROM pre_points WHERE zid=:__cs0 AND action='提成' AND addtime<:__cs1 AND addtime>:__cs2",array(':__cs0' => $userrow['zid'],':__cs1' => $thtime,':__cs2' => $lastday));
        $outcome_lastday = $DB->getColumn("SELECT sum(point) FROM pre_points WHERE zid=:__cs0 AND action='消费' AND addtime<:__cs1 AND addtime>:__cs2",array(':__cs0' => $userrow['zid'],':__cs1' => $thtime,':__cs2' => $lastday));
        exit(json_encode(['code' => 0, 'income_today' => round($income_today, 2), 'outcome_today' => round($outcome_today, 2), 'income_lastday' => round($income_lastday, 2), 'outcome_lastday' => round($outcome_lastday, 2)]));
        break;
    case 'tixianList':
        $sql = " zid=$zid";
        $offset = intval($_POST['offset']);
        $limit = intval($_POST['limit']);
        $total = $DB->getColumn("SELECT count(*) from pre_tixian WHERE{$sql}");
        $list = $DB->getAll("SELECT id,money,realmoney,pay_type,pay_account,pay_name,addtime,endtime,status FROM pre_tixian WHERE{$sql} order by id desc limit $offset,$limit");
        exit(json_encode(['total' => $total, 'rows' => $list]));
        break;
    case 'messageList':
        if($userrow['power']==2){
            $type = '0,2,4';
        }elseif($userrow['power']==1){
            $type = '0,2,3';
        }else{
            $type = '0,1';
        }
        $offset = intval($_POST['offset']);
        $limit = intval($_POST['limit']);
        $myzid = intval($userrow['zid']);
        $msgscope = "type IN ({$type}) AND active=1 AND revoked=0 AND (touid=0 OR touid=$myzid)";
        $total = $DB->getColumn("SELECT count(*) FROM pre_message WHERE $msgscope");
        $rs = $DB->getAll("SELECT id,title,addtime,is_top FROM pre_message WHERE $msgscope ORDER BY is_top DESC, id DESC LIMIT $offset,$limit");
        $list = [];
        $readStr = explode(',',$userrow['msgread']);
        foreach ($rs as $res){
            $res['read'] = in_array($res['id'],$readStr);
            $list[]=$res;
        }
        unset($rs);
        exit(json_encode(['total' => $total, 'rows' => $list]));
        break;
    default:
        exit('{"code":-4,"msg":"No Act"}');
        break;
}