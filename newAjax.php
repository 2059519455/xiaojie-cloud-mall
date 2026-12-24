<?php
require(__DIR__ . '/includes/common.php');
@header('Content-Type: application/json; charset=UTF-8');
$act = $_GET['act'] ?? exit('{"code":-4,"msg":"No Act"}');
if (!checkRefererHost()) exit('{"code":403}');

// 初始化用户ID，修复未登录时变量未定义问题
$cookiesid = 0;
if ($islogin2 == 1) $cookiesid = $userrow['zid'];

switch ($act)
{
    case 'search':
        if($_GET['type']=='input'){
            if($conf['query_input_switch']<>1)exit(json_encode(['code'=>-1,'msg'=>'未开启信息输入查询']));
            $tid = (int)$_POST['tid'];
            if(empty($_POST['value']) || empty($tid))exit(json_encode(['code'=>-1,'msg'=>'必要参数为空']));
            $value = json_decode($_POST['value'],true);
            if(empty($value['inputvalue']))exit(json_encode(['code'=>-1,'msg'=>'必要参数为空']));

            $params = array(':iv' => $value['inputvalue'], ':tid' => $tid);
            $sql = " A.`input`=:iv AND A.tid=:tid";

        }elseif($_GET['type']=='email'){
            if($conf['query_email_switch']<>1)exit(json_encode(['code'=>-1,'msg'=>'未开启邮箱查询']));
            $email = daddslashes(trim($_POST['email']));
            if (!filter_var($email, FILTER_VALIDATE_EMAIL))exit(json_encode(['code'=>-1,'msg'=>'请输入有效邮箱']));
            $code = trim($_POST['code']);
            if (strlen($code) <> 6 || !is_numeric($code)) exit(json_encode(['code'=>-1,'msg'=>'请输入正确的验证码']));

            // [修复] 使用 MailSystem 验证验证码（scene='query'）
            $verify = \lib\MailSystem::verifyCode($email, 'query', $code);
            if ($verify['code'] !== 0) {
                exit(json_encode($verify));
            }


            $params = array(':iv' => $email);
            $sql = " A.`input`=:iv";
        }else{
            $params = array(':uid' => $cookiesid);
            $sql = " A.`userid`=:uid";
        }
        $page = isset($_POST['page']) ? intval($_POST['page']) : 1;
        $limit = 10;
        $start = $limit * ($page - 1);
        $params = isset($params) ? $params : array();
        $params[':off'] = $start; $params[':lim'] = $limit;
        $sql = "SELECT A.*,B.`name` FROM `shua_orders` A LEFT JOIN `shua_tools` B ON A.`tid`=B.`tid` WHERE {$sql} ORDER BY A.`id` DESC LIMIT :off,:lim";
        $rs = $DB->getAll($sql, $params);
        $data = [];
        $count = 0;
        foreach ($rs as $res) {
            $count++;
            $data[] = array(
                'id' => $res['id'],
                'tid' => $res['tid'],
                'input' => htmlspecialchars($res['input'], ENT_QUOTES),
                'name' => htmlspecialchars($res['name'], ENT_QUOTES),
                'value' => htmlspecialchars($res['value'], ENT_QUOTES),
                'addtime' => $res['addtime'],
                'endtime' => $res['endtime'],
                'result' => htmlspecialchars($res['result'], ENT_QUOTES),
                'status' => $res['status'],
                'skey' => md5($res['id'] . SYS_KEY . $res['id'])
            );
        }
        if ($page > 1 && $count == 0) exit(json_encode(['code'=>0,'msg'=>'没有更多订单了','count'=>0]));
        $result = array("code" => 0, "msg" => "succ", 'count' => $count, "page" => $page, "isnext" => ($count == $limit ? true : false), "islast" => ($page > 1 ? true : false), "data" => $data);
        exit(json_encode($result));
        break;

    case 'articelist':
        $ap = array();
        if (isset($_POST['value']) && trim($_POST['value']) !== '') {
            $sql = " title LIKE :kw";
            $ap[':kw'] = '%' . trim($_POST['value']) . '%';
        } else {
            $sql = "1=1";
        }
        $total = $DB->getColumn("SELECT count(*) FROM `shua_article` WHERE {$sql}", $ap);
        $page = isset($_GET['page']) ? intval($_GET['page']) : 1;
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 5;
        $pages= ceil($total/$limit);
        $offset= $limit*($page-1);
        $ap[':off']=$offset; $ap[':lim']=$limit;
        $data = $DB->getAll("SELECT id,title,content,addtime FROM `shua_article` WHERE {$sql} ORDER BY top DESC,id DESC limit :off,:lim", $ap);
        if ($conf['article_rewrite'] == 1) {
            $strStart = './article-';
            $strEnd = '.html';
        } else {
            $strStart = './?mod=article&id=';
            $strEnd = '';
        }
        foreach ($data as $key => $value){
            $data[$key]['jump'] = $strStart.$value['id'].$strEnd;
        }
        $result = ['code'=>0,'msg'=>'success','data'=>$data,'total'=>$total,'page'=>$pages];
        exit(json_encode($result));
        break;

    case 'toollogs':
        if (isset($_GET['page'])) {
            $total = $DB->getColumn("SELECT count(*) FROM `shua_toollogs`");
            $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 5;
            $pages = ceil($total / $limit);
            $page = intval($_GET['page']);
            $offset = $limit * ($page - 1);
            $data = $DB->getAll("SELECT id,content,date FROM `shua_toollogs` ORDER BY date DESC limit $offset,$limit");
            $result = ['code' => 0, 'msg' => 'success', 'data' => $data, 'total' => $total, 'page' => $pages];
        } else {
            // 架构防护：无分页请求限制最大返回条数，避免日志膨胀拖垮接口
            $data = $DB->getAll("SELECT id,content,date FROM `shua_toollogs` ORDER BY date DESC LIMIT 1000");
            $result = ['code' => 0, 'msg' => 'success', 'data' => $data, 'total' => count($data)];
        }
        exit(json_encode($result));
        break;

    // [修复] 获取验证码：使用 MailSystem，scene='query'
    case 'getCode':
        $email = daddslashes(trim($_POST['email'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            exit(json_encode(['code' => -1, 'msg' => '请输入有效邮箱']));
        }

        $result = \lib\MailSystem::sendCode($email, 'query', 0);
        exit(json_encode($result));
        break;

    case 'cartTable':
        if($islogin2 != 1) exit(json_encode(['code'=>-1,'msg'=>'请先登录后再查看购物车']));

        $rs=$DB->getAll("SELECT a.*,b.name,b.input AS inputname,b.shopimg,b.is_curl FROM `shua_cart` AS a LEFT JOIN `shua_tools` AS b ON a.tid=b.tid WHERE a.userid=:__cs0 AND a.status<=1 ORDER BY a.id ASC",array(':__cs0' => $cookiesid));
        $data = [];
        foreach ($rs as $res){
            if($res['is_curl']==2)$res['inputname'] = getFakaInput();
            unset($res['is_curl']);
            $data[] = $res;
        }
        unset($rs);
        $result = array('code'=>200, 'msg'=>'succ','data'=>$data);
        exit(json_encode($result));
        break;

    default:
        exit('{"code":-4,"msg":"No Act"}');
        break;
}
