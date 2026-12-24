<?php
$nosession = true;
include(__DIR__ . '/includes/common.php');
@header('Content-Type: application/json; charset=UTF-8');
$act = $_GET['act'] ?? exit('{"code":-4,"msg":"No Act"}');
switch ($act) {
    case 'goodslistbycid':

        if (isset($_POST['user']) && isset($_POST['pass'])) {
            $user = trim($_POST['user']);
            $pass = trim($_POST['pass']);
            $userrow = $DB->getRow("SELECT * FROM `pre_site` WHERE `user` = :u LIMIT 1", array(':u' => $user));

            if ($userrow && $userrow['user'] == $user && $userrow['pwd'] == $pass && $userrow['status'] == 1) {
                $islogin2 = 1;
                $price_obj = new \lib\Price($userrow['zid'], $userrow);
            } elseif ($userrow && ($userrow['status'] == 0 || $userrow['power'] > 0 && $conf['fenzhan_expiry'] > 0 && $userrow['endtime'] < $date)) {
                exit('{"code":-1,"message":"该账户已被封禁或到期"}');
            } else {
                exit('{"code":-1,"message":"用户名/密码不正确"}');
            }
        }

        $limit = (int)$_POST['limit'];
        $offset = $limit * ((int)$_POST['page'] - 1);
        if ($_POST['status'] == 'all') {
            $sql = ' t.active=1';
            if ($_POST['cid'] > -1) {
                $sql .= ' AND c.cid =' . (int)$_POST['cid'];
            }
            $params = array();
            $kw = trim($_POST['kw']);
            if (!empty($kw)) {
                $sql .= " AND t.name LIKE :kw";
                $params[':kw'] = '%' . $kw . '%';
            }
            if (!empty($_POST['range']) && $_POST['range'] <> 'all') {
                switch ($_POST['range']) {
                    case 'today':
                        $thtime = date("Y-m-d") . ' 00:00:00';
                        $sql .= " AND t.addtime > '{$thtime}'";
                        break;
                    case 'yesterday':
                        $thtime = date("Y-m-d") . ' 00:00:00';
                        $yesterday_time = date("Y-m-d", strtotime("-1 day")) . ' 00:00:00';
                        $sql .= " AND t.addtime < '{$thtime}' AND t.addtime > '{$yesterday_time}'";
                        break;
                }
            }
            $total = $DB->getColumn("SELECT COUNT(*) FROM `pre_tools` t LEFT JOIN `pre_class` c ON t.cid = c.cid WHERE {$sql} ORDER BY c.sort ASC", $params);
            $params[':off'] = $offset; $params[':lim'] = $limit;
            $rs = $DB->getAll("SELECT t.*,c.name as classname FROM `pre_tools` t LEFT JOIN `pre_class` c ON c.cid = t.cid WHERE {$sql} ORDER BY c.sort ASC,t.sort ASC LIMIT :off,:lim", $params);
            $data = [];
            foreach ($rs as $res) {
                if (isset($price_obj)) {
                    $price_obj->setToolInfo($res['tid'], $res);
                    $price = $price_obj->getToolPrice($res['tid']);
                } else $price = $res['price'];
                if ($res['is_curl'] == 4) {
                    $isfaka = 1;
                    $res['stock'] = $DB->getColumn("SELECT count(*) FROM pre_faka WHERE tid=:__cs0 AND orderid=0",array(':__cs0' => $res['tid']));
                    $res['input'] = getFakaInput();
                } elseif ($res['is_curl'] == 2 && $res['goods_type'] == 1) {
                    $isfaka = 1;
                } else {
                    $isfaka = 0;
                }
                $data[] = ['tid' => $res['tid'], 'cid' => $res['cid'], 'classname' => $res['classname'], 'sort' => $res['sort'], 'name' => $res['name'], 'value' => $res['value'], 'price' => $price, 'input' => $res['input'], 'inputs' => $res['inputs'], 'desc' => $res['desc'], 'alert' => $res['alert'], 'shopimg' => $res['shopimg'], 'validate' => $res['validate'], 'valiserv' => $res['valiserv'], 'repeat' => $res['repeat'], 'multi' => $res['multi'], 'close' => $res['close'], 'prices' => $res['prices'], 'min' => $res['min'], 'max' => $res['max'], 'sales' => $res['sales'], 'isfaka' => $isfaka, 'stock' => $res['stock'], 'addtime' => $res['addtime']];
            }
            $result = ['code' => 0, 'msg' => 'succ', 'data' => $data, 'count' => count($data), 'total' => $total];
        } else {
            $sql = "active=1";
            if ($_POST['cid'] > -1) {
                $sql .= ' AND cid =' . (int)$_POST['cid'];
            }
            $params = array();
            $kw = trim($_POST['kw']);
            if (!empty($kw)) {
                $sql .= " AND name LIKE :kw";
                $params[':kw'] = '%' . $kw . '%';
            }
            if (!empty($_POST['range']) && $_POST['range'] <> 'all') {
                switch ($_POST['range']) {
                    case 'today':
                        $thtime = date("Y-m-d") . ' 00:00:00';
                        $sql .= " AND addtime > '{$thtime}'";
                        break;
                    case 'yesterday':
                        $thtime = date("Y-m-d") . ' 00:00:00';
                        $yesterday_time = date("Y-m-d", strtotime("-1 day")) . ' 00:00:00';
                        $sql .= " AND addtime < '{$thtime}' AND addtime > '{$yesterday_time}'";
                        break;
                }
            }
            $total = $DB->getColumn("SELECT count(*) from pre_tools WHERE {$sql}", $params);
            if ($_POST['cid'] == '-1') {
                $rs = $DB->getAll("SELECT * FROM pre_tools WHERE {$sql} ORDER BY sort ASC", $params);
            } else {
                $p2 = $params; $p2[':off'] = $offset; $p2[':lim'] = $limit;
                $rs = $DB->getAll("SELECT * FROM pre_tools WHERE {$sql} ORDER BY sort ASC LIMIT :off,:lim", $p2);
            }

            $data = [];
            foreach ($rs as $res) {
                if (isset($price_obj)) {
                    $price_obj->setToolInfo($res['tid'], $res);
                    $price = $price_obj->getToolPrice($res['tid']);
                } else $price = $res['price'];
                if ($res['is_curl'] == 4) {
                    $isfaka = 1;
                    $res['stock'] = $DB->getColumn("SELECT count(*) FROM pre_faka WHERE tid=:__cs0 AND orderid=0",array(':__cs0' => $res['tid']));
                    $res['input'] = getFakaInput();
                } elseif ($res['is_curl'] == 2 && $res['goods_type'] == 1) {
                    $isfaka = 1;
                } else {
                    $isfaka = 0;
                }
                $classname = $DB->getColumn("SELECT name FROM pre_class WHERE cid=:__cs0",array(':__cs0' => $res['cid'])) ?: 0;
                $data[] = ['tid' => $res['tid'], 'cid' => $res['cid'], 'classname' => $classname, 'sort' => $res['sort'], 'name' => $res['name'], 'value' => $res['value'], 'price' => $price, 'input' => $res['input'], 'inputs' => $res['inputs'], 'desc' => $res['desc'], 'alert' => $res['alert'], 'shopimg' => $res['shopimg'], 'validate' => $res['validate'], 'valiserv' => $res['valiserv'], 'repeat' => $res['repeat'], 'multi' => $res['multi'], 'close' => $res['close'], 'prices' => $res['prices'], 'min' => $res['min'], 'max' => $res['max'], 'sales' => $res['sales'], 'isfaka' => $isfaka, 'stock' => $res['stock'], 'addtime' => $res['addtime']];
            }
            $result = ['code' => 0, 'msg' => 'succ', 'data' => $data, 'count' => count($data), 'total' => $total];
        }
        exit(json_encode($result));
        break;
    default:
        exit(json_encode(array("code" => -5, "msg" => "No Act!")));
        break;
}