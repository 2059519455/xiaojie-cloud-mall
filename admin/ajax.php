<?php
include("../includes/common.php");
$act=isset($_GET['act'])?daddslashes($_GET['act']):null;


$noAdminActions = ['create_chat_session'];
if(!in_array($act, $noAdminActions) && $islogin==1){}else if(in_array($act, $noAdminActions)){}else exit("<script language='javascript'>window.location.href='./login.php';</script>");

@header('Content-Type: application/json; charset=UTF-8');

if(!checkRefererHost())exit('{"code":403}');

// 操作审计自动埋点：对敏感动作自动写入统一审计日志
if (!in_array($act, $noAdminActions)) {
    $auditMap = [
        'delSeckill'=>'删除秒杀商品', 'delworkorder'=>'删除工单', 'del_member'=>'删除会员',
        'delToolLog'=>'删除商品动态', 'delete'=>'删除记录', 'delCut'=>'删除',
        'delGroup'=>'删除分组', 'delInvite'=>'删除邀请', 'delInviteLog'=>'删除邀请记录',
        'setSeckill'=>'设置秒杀商品', 'setMessage'=>'修改消息设置', 'setArticle'=>'修改文章',
        'set'=>'系统设置变更', 'setCut'=>'设置', 'setGroup'=>'设置分组',
        'refund'=>'退款处理', 'refundAudit'=>'退款审核', 'set_autoreorder'=>'自动补单设置',
    ];
    if (isset($auditMap[$act])) {
        try {
            \lib\OptimizeHelper::initTables($DB);
            $auditDetail = [];
            foreach (['id','tid','zid','orderid','trade_no','status','mod'] as $k) {
                if (isset($_GET[$k])) $auditDetail[$k] = daddslashes($_GET[$k]);
            }
            if (isset($_POST) && !empty($_POST)) {
                foreach (['id','tid','zid','status','money'] as $k) {
                    if (isset($_POST[$k])) $auditDetail['post_'.$k] = daddslashes($_POST[$k]);
                }
            }
            \lib\OptimizeHelper::audit($DB, [
                'category' => 'operation',
                'action' => $act,
                'action_name' => $auditMap[$act],
                'operator' => isset($conf['admin_user']) ? $conf['admin_user'] : 'admin',
                'operator_type' => 0,
                'detail' => $auditDetail,
                'ip' => isset($clientip) ? $clientip : '',
                'result' => 1,
            ]);
        } catch (\Exception $e) {}
    }
}


// 短信平台管理：按插件加载类并返回类名
function smsPlatformClass($plugin){
    $map = array('sms_mcloud'=>'sms_mcloud_plugin','sms_aliyun'=>'sms_aliyun_plugin','sms_smsbao'=>'sms_smsbao_plugin','sms_tencent'=>'sms_tencent_plugin');
    if (!isset($map[$plugin])) return false;
    require_once ROOT . 'includes/lib/SmsPlugin.php';
    require_once ROOT . 'plugins/' . $plugin . '/' . $plugin . '_plugin.php';
    return $map[$plugin];
}

switch($act){
case 'setSeckill': 
	adminpermission('shop', 2);
	$id=intval($_GET['id']);
	$active=intval($_GET['active']);
	$DB->exec("update pre_seckillshop set active=:active where id=:id", array(':active' => $active, ':id' => $id));
	exit('{"code":0,"msg":"succ"}');
break;
case 'delSeckill': 
	adminpermission('shop', 2);
	$id=intval($_GET['id']);
	$DB->exec("DELETE FROM pre_seckillshop WHERE id=:id limit 1", array(':id' => $id));
	exit('{"code":0,"msg":"删除成功！"}');
break;
case 'syncToolLogs':
    if (!$islogin) exit(json_encode(['code'=>-1, 'msg'=>'未登录']));
    adminpermission('shop', 1);
    
    $type = $_POST['type'] ?? 'missing';
    $startDate = $_POST['start_date'] ?? '';
    $endDate = $_POST['end_date'] ?? '';
    $clear = intval($_POST['clear'] ?? 0); 
    $skip = intval($_POST['skip'] ?? 1); 
    
    $success = 0;
    $skipCount = 0;
    $delete = 0;
    
    
    if ($type == 'all' && $clear == 1) {
        $delete = $DB->exec("DELETE FROM pre_toollogs");
    }
    
    
    $where = "active=1";
    $params = [];
    
    if ($type == 'date' && ($startDate || $endDate)) {
        if ($startDate) {
            $where .= " AND addtime >= :start";
            $params[':start'] = $startDate . ' 00:00:00';
        }
        if ($endDate) {
            $where .= " AND addtime <= :end";
            $params[':end'] = $endDate . ' 23:59:59';
        }
    }
    
    
    $existingContents = [];
    if ($type == 'missing') {
        $rows = $DB->query("SELECT content FROM pre_toollogs");
        while($r = $rows->fetch()){
            $name = str_replace('上架：', '', $r['content']);
            $existingContents[$name] = true;
        }
    }
    
    
    if ($type == 'date' && $skip == 1) {
        $rows = $DB->query("SELECT content FROM pre_toollogs");
        while($r = $rows->fetch()){
            $existingContents[$r['content']] = true;
        }
    }
    
    $tools = $DB->query("SELECT tid, name, addtime FROM pre_tools WHERE {$where} ORDER BY addtime ASC", $params);
    
    while($tool = $tools->fetch()){
        $date = date('Y-m-d', strtotime($tool['addtime']));
        $content = "上架：{$tool['name']}";
        
        
        if ($type == 'missing') {
            if (isset($existingContents[$tool['name']])) {
                $skipCount++;
                continue;
            }
        }
        
        
        if ($type == 'date' && $skip == 1) {
            if (isset($existingContents[$content])) {
                $skipCount++;
                continue;
            }
        }
        
        
        
        
        
        
        $sql = "INSERT INTO pre_toollogs (content, date, addtime, active) VALUES (:content, :date, NOW(), 1)";
        if ($DB->exec($sql, [':content'=>$content, ':date'=>$date])) {
            $success++;
            
            if ($type == 'date' && $skip == 1) {
                $existingContents[$content] = true;
            }
            if ($type == 'missing') {
                $existingContents[$tool['name']] = true;
            }
        }
    }
    
    exit(json_encode([
        'code' => 0,
        'data' => [
            'success' => $success,
            'skip' => $skipCount,
            'delete' => $delete
        ]
    ]));
    break;
case 'getcount':
	
	$result = $CACHE->read('getcount');
	$isUpdate = false;
	if (!empty($result)) {
		$result = unserialize($result);
		if ((time() - $result['time']) > 300)
			$isUpdate = true;
		else
			$result = $result['data'];
	} else {
		$isUpdate = true;
	}
	if($isUpdate){
		$thtime=date("Y-m-d").' 00:00:00';
		$yesterday_time = date("Y-m-d",strtotime("-1 day")).' 00:00:00';
		$count1=$DB->getColumn("SELECT count(*) FROM pre_orders");
		$count2=$DB->getColumn("SELECT count(*) FROM pre_orders WHERE status=1");
		$count3=$DB->getColumn("SELECT count(*) FROM pre_orders WHERE status=0");
		$count4=$DB->getColumn("SELECT count(*) FROM pre_orders WHERE addtime>='$thtime'");
		$count5=$DB->getColumn("SELECT sum(money) FROM pre_pay WHERE `type` IN ('qqpay','wxpay','alipay') AND addtime>='$thtime' AND status=1");

		$strtotime=strtotime($conf['build']);
		$now=time();
		$yxts=ceil(($now-$strtotime)/86400);

		$count6=$DB->getColumn("SELECT count(*) FROM pre_site");
		$count7=$DB->getColumn("SELECT count(*) FROM pre_site WHERE addtime>='$thtime'");
		$count8=$DB->getColumn("SELECT sum(point) FROM pre_points WHERE action='提成' and addtime>='$thtime'");

		$count11=$DB->getColumn("SELECT sum(realmoney) FROM `pre_tixian` WHERE `status` = 0");

		$count12=$DB->getColumn("SELECT sum(money) FROM `pre_pay` WHERE `type` = 'qqpay' AND `addtime` > '$thtime' AND `status` = 1");
		$count13=$DB->getColumn("SELECT sum(money) FROM `pre_pay` WHERE `type` = 'wxpay' AND `addtime` > '$thtime' AND `status` = 1");
		$count14=$DB->getColumn("SELECT sum(money) FROM `pre_pay` WHERE `type` = 'alipay' AND `addtime` > '$thtime' AND `status` = 1");

		
		$today_total_money = $DB->getColumn("SELECT SUM(`money`-`cost`) FROM pre_orders WHERE (status = 1 or status = 2) AND `addtime` >= '$thtime'");
		$yesterday_total_money = $DB->getColumn("SELECT SUM(`money`-`cost`) FROM pre_orders WHERE (status = 1 or status = 2) AND `addtime` >= '$yesterday_time' AND `addtime` < '$thtime'");
		
		if($today_total_money === false || $today_total_money === null) $today_total_money = 0;
		if($yesterday_total_money === false || $yesterday_total_money === null) $yesterday_total_money = 0;

		$count17=$DB->getColumn("SELECT count(*) FROM pre_workorder where status=0 or status=1");
	
	
	$today = date('Y-m-d');
	$visit_today = $DB->getColumn("SELECT visits FROM shua_visit_statistics WHERE date = :date", array(':date' => $today));
	$ip_today = $DB->getColumn("SELECT ip_count FROM shua_visit_statistics WHERE date = :date", array(':date' => $today));
	
	
	if($visit_today === false) $visit_today = 0;
	if($ip_today === false) $ip_today = 0;
	
	
	$visit_chart = array('date' => array(), 'visits' => array(), 'ips' => array());
	try {
		for($i=6; $i>=0; $i--) {
			$date = date('Y-m-d', strtotime("-$i days"));
			$short_date = date('m-d', strtotime("-$i days"));
			$visit_chart['date'][] = $short_date;
			
			$stat = $DB->getRow("SELECT visits, ip_count FROM shua_visit_statistics WHERE date = :date", array(':date' => $date));
			if($stat) {
				$visit_chart['visits'][] = array($i, $stat['visits']);
				$visit_chart['ips'][] = array($i, $stat['ip_count']);
			} else {
				$visit_chart['visits'][] = array($i, 0);
				$visit_chart['ips'][] = array($i, 0);
			}
		}
	} catch (Exception $e) {
		
		$visit_chart = null;
	}

	$result=array("code"=>0,"yxts"=>$yxts,"count1"=>$count1,"count2"=>$count2,"count3"=>$count3,"count4"=>$count4,"count5"=>round($count5,2),"count6"=>$count6,"count7"=>$count7,"count8"=>round($count8,2),"count9"=>0,"count10"=>0,"count11"=>round($count11,2),"count12"=>round($count12,2),"count13"=>round($count13,2),"count14"=>round($count14,2),"count15"=>round($today_total_money,2),"count16"=>round($yesterday_total_money,2),"count17"=>$count17,"chart"=>getDatePoint(), "visit_today"=>$visit_today, "ip_today"=>$ip_today, "visit_chart"=>$visit_chart);
		$CACHE->save('getcount', serialize(['time' => time(), 'data' => $result]));
	}
	exit(json_encode($result));
break;
case 'notice':
	if(!isset($_SESSION['notice'])){
		$_SESSION['notice'] = getNotice();
	}
	if(!isset($_SESSION['Exten'])){
		$_SESSION['Exten'] = getExten();
	}
	$result = array("code" => 0, "notice" => $_SESSION['notice'], 'exten' => $_SESSION['Exten']);
	exit(json_encode($result));
	break;
case 'qdcount':
	$day=date("Y-m-d");
	$lastday = date("Y-m-d",strtotime("-1 day"));
	$count1=$DB->getColumn("SELECT count(*) FROM pre_qiandao WHERE date='$day'");
	$count2=$DB->getColumn("SELECT count(*) FROM pre_qiandao WHERE date='$lastday'");
	$count3=$DB->getColumn("SELECT count(*) FROM pre_qiandao");
	$count4=$DB->getColumn("SELECT sum(reward) FROM pre_qiandao WHERE date='$day'");
	$count5=$DB->getColumn("SELECT sum(reward) FROM pre_qiandao WHERE date='$lastday'");
	$count6=$DB->getColumn("SELECT sum(reward) FROM pre_qiandao");
	$result=array("count1"=>$count1,"count2"=>$count2,"count3"=>$count3,"count4"=>round($count4,2),"count5"=>round($count5,2),"count6"=>round($count6,2));
	exit(json_encode($result));
break;
case 'tool':
	adminpermission('shop', 2);
	$tid=intval($_POST['tid']);
	$rows=$DB->getRow("select * from pre_tools where tid=:tid limit 1", array(':tid' => $tid));
	if(!$rows)
		exit('{"code":-1,"msg":"商品ID不存在"}');
	exit('{"code":0,"name":"'.$rows['name'].'"}');
break;
case 'uploadimg':
	adminpermission('shop', 2);
	if(!isset($_POST['do']) || empty($_POST['do'])){
		exit(json_encode(array('code'=>-1,'msg'=>'缺少do参数')));
	}
	if($_POST['do']=='upload'){
		$type = isset($_POST['type']) ? $_POST['type'] : 'product';
		
		
		if(!isset($_FILES['file']) || $_FILES['file']['error'] != UPLOAD_ERR_OK){
			exit(json_encode(array('code'=>-1,'msg'=>'请选择要上传的文件')));
		}
		
		
		$allowed_types = array('image/jpeg', 'image/png', 'image/gif', 'image/webp');
		$file_type = $_FILES['file']['type'];
		$file_ext = strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION));
		$allowed_exts = array('jpg', 'jpeg', 'png', 'gif', 'webp');
		$max_size = 5 * 1024 * 1024; 
		
		
		if (!in_array($file_type, $allowed_types) || !in_array($file_ext, $allowed_exts)) {
			exit(json_encode(array('code'=>-1,'msg'=>'只允许上传JPG、PNG、GIF、WEBP格式的图片文件！')));
		}
		
		
		if ($_FILES['file']['size'] > $max_size) {
			exit(json_encode(array('code'=>-1,'msg'=>'文件大小不能超过5MB！')));
		}
		
		
		$image_info = getimagesize($_FILES['file']['tmp_name']);
		if (!$image_info) {
			exit(json_encode(array('code'=>-1,'msg'=>'请上传真实的图片文件！')));
		}
		
		
		$filename = $type.'_'.md5(uniqid(mt_rand(), true) . time() . file_get_contents($_FILES['file']['tmp_name'])).'.'.$file_ext;
		$fileurl = 'assets/img/Product/'.$filename;
		
		
		if (!is_dir(ROOT.'assets/img/Product/')) {
			mkdir(ROOT.'assets/img/Product/', 0755, true);
		}
		
		
		if(move_uploaded_file($_FILES['file']['tmp_name'], ROOT.'assets/img/Product/'.$filename)){
			exit(json_encode(array('code'=>0,'msg'=>'succ','url'=>$fileurl)));
		}else{
			exit(json_encode(array('code'=>-1,'msg'=>'上传失败，请确保有本地写入权限')));
		}
	}
	exit(json_encode(array('code'=>-1,'msg'=>'无效的操作参数')));
break;
case 'article_upload':
	adminpermission('article', 2);
	$file_name = $_FILES['imgFile']['name'];
	$tmp_name = $_FILES['imgFile']['tmp_name'];
	
	$temp_arr = explode(".", $file_name);
	$file_ext = array_pop($temp_arr);
	$file_ext = strtolower(trim($file_ext));
	if (in_array($file_ext, array('gif', 'jpg', 'jpeg', 'png', 'bmp', 'webp')) === false) {
		exit('{"error":1,"message":"上传文件扩展名是不允许的扩展名。"}');
	}
	
	
	$image_info = getimagesize($tmp_name);
	if (!$image_info) {
		exit('{"error":1,"message":"请上传真实的图片文件！"}');
	}
	
	$filename = md5_file($tmp_name).'.'.$file_ext;
	$fileurl = '/assets/img/article/'.$filename;
	if(copy($tmp_name, ROOT.'assets/img/article/'.$filename)){
		exit('{"error":0,"url":"'.$fileurl.'"}');
	}else{
		exit('{"error":1,"message":"上传失败，请确保有本地写入权限"}');
	}
break;

case 'upload_favicon':
	adminpermission('set', 2);
	if(!isset($_FILES['favicon'])){
		exit('{"code":-1,"msg":"请选择要上传的图标文件"}');
	}
	$file_name = $_FILES['favicon']['name'];
	$tmp_name = $_FILES['favicon']['tmp_name'];
	
	$temp_arr = explode(".", $file_name);
	$file_ext = array_pop($temp_arr);
	$file_ext = strtolower(trim($file_ext));
	
	$allowed_ext = array('ico', 'png', 'jpg', 'jpeg', 'gif');
	if (!in_array($file_ext, $allowed_ext)) {
		exit('{"code":-1,"msg":"上传文件扩展名不允许，仅支持ico、png、jpg、jpeg、gif格式"}');
	}
	
	
	if($file_ext != 'ico'){
		$image_info = getimagesize($tmp_name);
		if (!$image_info) {
			exit('{"code":-1,"msg":"请上传真实的图片文件！"}');
		}
	}
	
	
	$favicon_dir = ROOT.'assets/img/favicon/';
	if(!is_dir($favicon_dir)){
		mkdir($favicon_dir, 0755, true);
	}
	
	$filename = 'favicon.'.($file_ext=='ico' ? 'ico' : 'png');
	$fileurl = '/assets/img/favicon/'.$filename;
	
	if(copy($tmp_name, $favicon_dir.$filename)){
		exit('{"code":0,"msg":"上传成功","url":"'.$fileurl.'"}');
	}else{
		exit('{"code":-1,"msg":"上传失败，请确保有本地写入权限"}');
	}
break;

case 'kms':
	adminpermission('faka', 2);
	$id=intval($_GET['id']);
	$rows=$DB->getRow("select * from pre_faka where kid=:id limit 1", array(':id' => $id));
	if(!$rows)
		exit('{"code":-1,"msg":"当前卡密不存在！"}');
	$data = '<li class="list-group-item" style="word-break:break-all;"><b>卡号：</b>'.$rows['km'].'</li><li class="list-group-item" style="word-break:break-all;"><b>密码：</b>'.$rows['pw'].'</li>';
	$result=array("code"=>0,"msg"=>"succ","data"=>$data);
	exit(json_encode($result));
break;
case 'checkshequ':
	$url = $_POST['url'];
	if(gethostbyname($url)=='127.0.0.1'){
		exit('{"code":0}');
	}else{
		exit('{"code":1}');
	}
break;
case 'checkclone':
	$url = $_POST['url'];
	$url_arr = parse_url($url);
	if($url_arr['host']==$_SERVER['HTTP_HOST'])exit('{"code":2}');
	$data = get_curl($url.'api.php?act=clone');
	$arr = json_decode($data,true);
	if(is_array($arr) && array_key_exists('code',$arr) && array_key_exists('msg',$arr)){
		exit('{"code":1}');
	}elseif(substr(bin2hex($data),0,6)=='efbbbf'){
		exit('{"code":3}');
	}else{
		exit('{"code":0}');
	}
break;
case 'checkdwz':
	$url = $_POST['url'];
	$data = get_curl($url);
	if(json_decode($data,true)){
		exit('{"code":1}');
	}elseif($data){
		exit('{"code":2}');
	}else{
		exit('{"code":0}');
	}
break;

case 'gettool': 
	$cid=intval($_GET['cid']);
	$rs=$DB->query("SELECT * FROM pre_tools WHERE cid=:cid AND active=1 order by sort asc", array(':cid' => $cid));
	$data = array();
	while($res = $rs->fetch()){
		$data[]=array('tid'=>$res['tid'],'name'=>$res['name']);
	}
	$result=array("code"=>0,"msg"=>"succ","data"=>$data);
	exit(json_encode($result));
break;
case 'getfakatool': 
	$cid=intval($_GET['cid']);
	$rs=$DB->query("SELECT * FROM pre_tools WHERE cid=:cid and is_curl=4 and active=1 order by sort asc", array(':cid' => $cid));
	$data = array();
	while($res = $rs->fetch()){
		$data[]=array('tid'=>$res['tid'],'name'=>$res['name']);
	}
	$result=array("code"=>0,"msg"=>"succ","data"=>$data);
	exit(json_encode($result));
break;

case 'setMessage': 
	adminpermission('message', 2);
	$id=intval($_GET['id']);
	$active=intval($_GET['active']);
	$DB->exec("update pre_message set active=:active where id=:id", array(':active' => $active, ':id' => $id));
	exit('{"code":0,"msg":"succ"}');
break;
case 'getMessage': 
	$id=intval($_GET['id']);
	$row=$DB->getRow("select * from pre_message where id=:id limit 1", array(':id' => $id));
	if(!$row)
		exit('{"code":-1,"msg":"当前通知不存在！"}');
	$result=array("code"=>0,"msg"=>"succ","title"=>$row['title'],"type"=>$row['type'],"content"=>$row['content'],"date"=>$row['addtime']);
	exit(json_encode($result));
break;
case 'setArticle': 
	adminpermission('article', 2);
	$id=intval($_GET['id']);
	$active=intval($_GET['active']);
	$DB->exec("update pre_article set active=:active where id=:id", array(':active' => $active, ':id' => $id));
	exit('{"code":0,"msg":"succ"}');
break;

case 'workorder_change':
	adminpermission('workorder', 2);
	$aid=$_POST['aid'];
	$checkbox=$_POST['checkbox'];
	$i=0;
	foreach($checkbox as $id){
		if($aid==1){
			$DB->exec("update pre_workorder set status=0 where id=:id limit 1", array(':id' => $id));
			$i++;
		}elseif($aid==2){
			$DB->exec("update pre_workorder set status=2 where id=:id limit 1", array(':id' => $id));
			// 工单关闭通知用户（统一通知中心）
			if (function_exists('notify_push')) {
				$_wr = $DB->getRow("select zid,content from pre_workorder where id=:id limit 1", array(':id' => $id));
				$_wu = $_wr ? $DB->getRow("SELECT user,email,phone FROM pre_site WHERE zid=:z LIMIT 1", array(':z' => $_wr['zid'])) : null;
				if ($_wu) {
					notify_push('workorder_close', array(
						'uid' => intval($_wr['zid']), 'zid' => intval($_wr['zid']),
						'username' => $_wu['user'], 'title' => mb_substr(strip_tags($_wr['content']), 0, 20, 'utf-8'),
						'email' => $_wu['email'] ?? '', 'phone' => $_wu['phone'] ?? '',
					));
				}
			}
			$i++;
		}elseif($aid==3){
			$rows=$DB->getRow("select * from pre_workorder where id=:id limit 1", array(':id' => $id));
			$content=str_replace(array('*','^','|'),'',trim(strip_tags(daddslashes($_POST['content']))));
			if($rows && $rows['status']<2 && !empty($content)){
				$content = addslashes($rows['content']).'*1^'.$date.'^'.$content;
				$DB->exec("update pre_workorder set content=:content,status=1 where id=:id limit 1", array(':content' => $content, ':id' => $id));
				$i++;
			}
		}elseif($aid==4){
			$DB->exec("DELETE FROM pre_workorder WHERE id=:id limit 1", array(':id' => $id));
			$i++;
		}
	}
	exit('{"code":0,"msg":"成功改变'.$i.'个工单"}');
break;
case 'delworkorder':
	adminpermission('workorder', 2);
	$id=intval($_GET['id']);
	$sql="DELETE FROM pre_workorder WHERE id='$id' limit 1";
	if($DB->exec($sql)!==false){
		exit('{"code":0,"msg":"删除成功！"}');
	}else{
		exit('{"code":-1,"msg":"删除失败！'.$DB->error().'"}');
	}
break;
case 'add_speedy_text':
	$content = trim(strip_tags(daddslashes($_POST['content'])));
	if($conf['speedy_list']){
		$speedy_list = explode("^", $conf['speedy_list']);
	}else{
		$speedy_list = [];
	}
	$speedy_list[] = $content;
	saveSetting('speedy_list', implode("^",$speedy_list));
	$CACHE->clear();
	exit(json_encode(['code'=>0,'msg'=>'添加快捷回复成功！','id'=>count($speedy_list)-1,'content'=>$content]));
break;
case 'del_speedy_text':
	$ids = explode(',',$_POST['ids']);
	if (!isset($_POST['ids']) || count($ids)<=0) {
		exit(json_encode(['code' => -1, 'msg' => '缺少参数']));
	}
	$speedy_list = explode("^", $conf['speedy_list']);
	foreach($ids as $id){
		array_splice($speedy_list, $id, 1);
	}
	saveSetting('speedy_list', implode("^",$speedy_list));
	$CACHE->clear();
	exit(json_encode(['code'=>0,'msg'=>'删除快捷回复成功！']));
break;

case 'add_member':
	adminpermission('set', 2);
	$name=$_POST['name'];
	$tid=$_POST['tid'];
	$rate=str_replace('%','',$_POST['rate']);
	if(!$name||!$tid||!$rate){
		exit('{"code":-1,"msg":"请输入完整！"}');
	}
	$sql=$DB->exec("INSERT INTO `pre_gift`(`name`,`tid`,`rate`,`ok`) VALUES (:name,:tid,:rate,0)", array(':name' => $name, ':tid' => $tid, ':rate' => $rate));
	if($sql){
		exit('{"code":0,"msg":"添加成功"}');
	}else{
		exit('{"code":1,"msg":"添加失败，'.$DB->error().'"}');
	}
break;
case 'edit_cj':
	adminpermission('set', 2);
	$id=$_POST['id'];
	if(!$id){
		exit('{"code":-1,"msg":"请输入完整！"}');
	}
	$sql=$DB->getRow("SELECT * FROM pre_gift where id=:id", array(':id' => $id));
	if($sql){
		$cid = $DB->getColumn("select cid from pre_tools where tid=:tid limit 1", array(':tid' => $sql['tid']));
		exit('{"code":0,"msg":"查询成功","id":"'.$id.'","name":"'.$sql['name'].'","cid":"'.$cid.'","tid":"'.$sql['tid'].'","rate":"'.$sql['rate'].'"}');
	}else{
		exit('{"code":1,"msg":"查询失败，'.$DB->error().'"}');
	}
break;
case 'edit_cj_ok':
	adminpermission('set', 2);
	$id=$_POST['id'];
	$name=$_POST['name'];
	$tid=$_POST['tid'];
	$rate=$_POST['rate'];
	if(!$id){
		exit('{"code":-1,"msg":"请输入完整！"}');
	}
	$sql=$DB->exec("UPDATE pre_gift set name=:name,tid=:tid,rate=:rate where id=:id", array(':name' => $name, ':tid' => $tid, ':rate' => $rate, ':id' => $id));
	if($sql!==false){
		exit('{"code":0,"msg":"修改成功"}');
	}else{
		exit('{"code":1,"msg":"修改失败，'.$DB->error().'"}');
	}
break;
case 'del_member':
	adminpermission('set', 2);
	$id=$_POST['id'];
	if(!$id){
		exit('{"code":-1,"msg":"请输入完整！"}');
	}
	$sql=$DB->exec("DELETE FROM pre_gift WHERE id=:id", array(':id' => $id));
	if($sql!==false){
		exit('{"code":0,"msg":"删除成功"}');
	}else{
		exit('{"code":1,"msg":"删除失败，'.$DB->error().'"}');
	}
break;
case 'cishu':
	adminpermission('set', 2);
	$cishu=$_GET['cishu'];
	$gift_open=$_GET['gift_open'];
	$cjmsg=$_GET['cjmsg'];
	$cjmoney=$_GET['cjmoney'];
	$gift_log=$_GET['gift_log'];
	if($cishu==''||$cishu==0 || $gift_open==''||$cjmsg==''){
		exit('{"code":-1,"msg":"请输入完整！"}');
	}
	if($cjmoney==''){
		$cjmoney=0;
	}
	saveSetting('cjcishu',$cishu);
	saveSetting('gift_open',$gift_open);
	saveSetting('cjmsg',$cjmsg);
	saveSetting('cjmoney',$cjmoney);
	saveSetting('gift_log',$gift_log);
	$ad=$CACHE->clear();
	if($ad){
		exit('{"code":0,"msg":"修改成功"}');
	}else{
		exit('{"code":1,"msg":"修改失败，'.$DB->error().'"}');
	}
break;
case 'delCut':
	adminpermission('shop', 2);
	$id=intval($_GET['id']);
	$sql="DELETE FROM pre_cutshop WHERE id='$id' limit 1";
	if($DB->exec($sql)!==false){
		exit('{"code":0,"msg":"删除商品成功！"}');
	}else
		exit('{"code":-1,"msg":"删除商品失败！'.$DB->error().'"}');
break;
case 'setCut': 
	adminpermission('shop', 2);
	$id=intval($_GET['id']);
	$active=intval($_GET['active']);
	$DB->exec("update pre_cutshop set active=:active where id=:id", array(':active' => $active, ':id' => $id));
	exit('{"code":0,"msg":"succ"}');
break;
case 'delCutLog':
	adminpermission('shop', 2);
	$id=intval($_GET['id']);
	$sql="DELETE FROM pre_cut WHERE id='$id' limit 1";
	if($DB->exec($sql)!==false){
		exit('{"code":0,"msg":"删除记录成功！"}');
	}else
		exit('{"code":-1,"msg":"删除记录失败！'.$DB->error().'"}');
break;
case 'delGroup':
	adminpermission('shop', 2);
	$id=intval($_GET['id']);
	$sql="DELETE FROM pre_groupshop WHERE id='$id' limit 1";
	if($DB->exec($sql)!==false){
		exit('{"code":0,"msg":"删除商品成功！"}');
	}else
		exit('{"code":-1,"msg":"删除商品失败！'.$DB->error().'"}');
break;
case 'setGroup': 
	adminpermission('shop', 2);
	$id=intval($_GET['id']);
	$active=intval($_GET['active']);
	$DB->exec("update pre_groupshop set active=:active where id=:id", array(':active' => $active, ':id' => $id));
	exit('{"code":0,"msg":"succ"}');
break;
case 'delGroupLog':
	adminpermission('shop', 2);
	$id=intval($_GET['id']);
	$sql="DELETE FROM pre_group WHERE id='$id' limit 1";
	if($DB->exec($sql)!==false){
		exit('{"code":0,"msg":"删除记录成功！"}');
	}else
		exit('{"code":-1,"msg":"删除记录失败！'.$DB->error().'"}');
break;
case 'delInvite':
	adminpermission('shop', 2);
	$id=intval($_GET['id']);
	$sql="DELETE FROM pre_inviteshop WHERE id='$id' limit 1";
	if($DB->exec($sql)!==false){
		exit('{"code":0,"msg":"删除商品成功！"}');
	}else
		exit('{"code":-1,"msg":"删除商品失败！'.$DB->error().'"}');
break;
case 'setInvite': 
	adminpermission('shop', 2);
	$id=intval($_GET['id']);
	$active=intval($_GET['active']);
	$DB->exec("update pre_inviteshop set active=:active where id=:id", array(':active' => $active, ':id' => $id));
	exit('{"code":0,"msg":"succ"}');
break;
case 'delInviteLog':
	adminpermission('shop', 2);
	$id=intval($_GET['id']);
	$sql="DELETE FROM pre_invite WHERE id='$id' limit 1";
	if($DB->exec($sql)!==false){
		exit('{"code":0,"msg":"删除记录成功！"}');
	}else
		exit('{"code":-1,"msg":"删除记录失败！'.$DB->error().'"}');
break;
case 'create_url':
	$force = trim(daddslashes($_GET['force']));
    $url = trim(daddslashes($_GET['longurl']));
	if($force==1){
		$turl = fanghongdwz($url,true);
	}else{
		$turl = fanghongdwz($url);
	}
	if($turl == $url){
		$result = array('code'=>-1, 'msg'=>'生成失败，请更换接口');
	}elseif(strpos($turl,'/')){
		$result = array('code'=>0, 'msg'=>'succ', 'url'=> $turl);
	}else{
		$result = array('code'=>-1, 'msg'=>'生成失败：'.$turl);
	}
	exit(json_encode($result));
break;
case 'rewrite':
	adminpermission('set', 2);
	$article_rewrite = intval($_POST['article_rewrite']);
	$server_software = strtolower($_SERVER['SERVER_SOFTWARE']);
	if($article_rewrite==1 && (strpos($server_software,'apache')!==false || strpos($server_software,'kangle')!==false)){
		$filecontent = '<IfModule mod_rewrite.c>
  Options +FollowSymlinks
  RewriteEngine On

  RewriteCond %{REQUEST_FILENAME} !-d
  RewriteCond %{REQUEST_FILENAME} !-f
  RewriteRule ^article-(.[0-9]*).html$ index.php?mod=article&id=$1 [QSA,PT,L]
  RewriteRule ^(.[a-zA-Z0-9\-\_]+).html$ index.php?mod=$1 [QSA,PT,L]
</IfModule>';
		if(!file_put_contents(ROOT.'.htaccess', $filecontent)){
			exit('{"code":-1,"msg":"写入.htaccess失败，请确认有写入权限"}');
		}
	}
	saveSetting('article_rewrite', $article_rewrite);
	$ad=$CACHE->clear();
	if($ad)exit('{"code":0,"msg":"succ"}');
	else exit('{"code":-1,"msg":"修改设置失败['.$DB->error().']"}');
break;
case 'set':
	adminpermission('set', 2);
	foreach($_POST as $k=>$v){
		saveSetting($k, $v);
	}
	$ad=$CACHE->clear();
	if($ad)exit('{"code":0,"msg":"succ"}');
	else exit('{"code":-1,"msg":"修改设置失败['.$DB->error().']"}');
break;
case 'map':
	adminpermission('set', 2);
	$map_type = trim(daddslashes(strip_tags($_POST['map_type'])));
	$map_urlpattern = trim(daddslashes(strip_tags($_POST['map_urlpattern'])));
	$map_priority = floatval(daddslashes(strip_tags($_POST['map_priority'])));
	if (empty($map_urlpattern)) {
		exit('{"code":-1,"msg":"生成链接规则不能为空！"}');
	} else {
		$fileName = explode('spider/', $filePath)[1];
		
		$xml =<<<'xml'
<?xml version="1.0" encoding="utf-8"?>
	<urlset>
xml;
		if (!is_dir(ROOT . 'spider')) {
			mkdir(ROOT . 'spider');
		}

		if ($map_type == 1) {
			$count = $DB->getColumn("SELECT count(*) FROM pre_class WHERE active='1'");
			if ($count>0) {
				$data = $DB->getAll("SELECT * FROM pre_class WHERE active='1' order by sort asc");
			}

			foreach ($data as $row) {
				$url = $map_urlpattern;
				$url = str_replace('[siteurl]', $_SERVER['HTTP_HOST'], $url);
				$url = str_replace('[cid]', $row['cid'], $url);
				$xml.="\n\t\t<url>\n";
				$xml.="\t\t\t<loc>" .$url. "</loc>\n";
				$xml.="\t\t\t<lastmod>" .date("Y-m-d"). "</lastmod>\n";
				$xml.="\t\t\t<changefreq>daily</changefreq>\n";
				$xml.="\t\t\t<priority>" .$map_priority. "</priority>\n";
				$xml.="\t\t</url>";
			}

			$xml.="\n\t</urlset>";

			$filePath = ROOT . 'spider/map_class.xml';
		} else if ($map_type == 2) {
			$count = $DB->getColumn("SELECT count(*) FROM pre_tools WHERE active='1' and close='0'");
			if ($count>0) {
				$data = $DB->getAll("SELECT * FROM pre_tools WHERE active='1' and close='0' order by sort asc");
			}

			foreach ($data as $row) {
				$url = $map_urlpattern;
				$url = str_replace('[siteurl]', $_SERVER['HTTP_HOST'], $url);
				$url = str_replace('[cid]', $row['cid'], $url);
				$url = str_replace('[tid]', $row['tid'], $url);
				$xml.="\n\t\t<url>\n";
				$xml.="\t\t\t<loc>" .$url. "</loc>\n";
				$xml.="\t\t\t<lastmod>" .date("Y-m-d"). "</lastmod>\n";
				$xml.="\t\t\t<changefreq>daily</changefreq>\n";
				$xml.="\t\t\t<priority>" .$map_priority. "</priority>\n";
				$xml.="\t\t</url>";
			}

			$xml.="\n\t</urlset>";

			$filePath = ROOT . 'spider/map_goods.xml';
		} else if ($map_type == 3) {
			$count = $DB->getColumn("SELECT count(*) FROM pre_article WHERE active='1'");
			if ($count>0) {
				$data = $DB->getAll("SELECT id FROM pre_article WHERE active='1' order by id asc");
			}

			$url = $map_urlpattern;
			$url = str_replace('[siteurl]', $_SERVER['HTTP_HOST'], $url);
			$url = str_replace('[aid]', 'index', $url);
			$url = str_replace('[cid]', 'index', $url);
			$xml.="\n\t\t<url>\n";
			$xml.="\t\t\t<loc>" .$url. "</loc>\n";
			$xml.="\t\t\t<lastmod>" .date("Y-m-d"). "</lastmod>\n";
			$xml.="\t\t\t<changefreq>daily</changefreq>\n";
			$xml.="\t\t\t<priority>" .$map_priority. "</priority>\n";
			$xml.="\t\t</url>";

			foreach ($data as $row) {
				$url = $map_urlpattern;
				$url = str_replace('[siteurl]', $_SERVER['HTTP_HOST'], $url);
				$url = str_replace('[aid]', $row['id'], $url);
				$url = str_replace('[cid]', $row['id'], $url);
				$xml.="\n\t\t<url>\n";
				$xml.="\t\t\t<loc>" .$url. "</loc>\n";
				$xml.="\t\t\t<lastmod>" .date("Y-m-d"). "</lastmod>\n";
				$xml.="\t\t\t<changefreq>daily</changefreq>\n";
				$xml.="\t\t\t<priority>" .$map_priority. "</priority>\n";
				$xml.="\t\t</url>";
			}

			$xml.="\n\t</urlset>";

			$filePath = ROOT . 'spider/map_message.xml';
		} else {
			exit('{"code":-1,"msg":"生成类型错误"}');
		}

		if (file_put_contents($filePath, $xml)) {
			$result = array("code"=>0,"msg"=>'生成'.$fileName.'网站地图成功， 本次共'.$count.'个页面！',"data"=>$data);
		} else {
			$result = array("code"=>-1,"msg"=>'生成网站地图失败，请检查文件权限！',"filePath"=>$filePath);
		}
		exit(json_encode($result));
	}
break;
case 'thirdloginunbind':
	adminpermission('set', 2);
	$type = isset($_POST['type'])?$_POST['type']:exit;
	$key = $type=='wx'?'thirdlogin_wx':'thirdlogin_qq';
	saveSetting($key, '');
	$CACHE->clear();
	exit('{"code":0,"msg":"succ"}');
break;
case 'getServerIp':
	$ip = getServerIp();
	exit('{"code":0,"ip":"'.$ip.'"}');
break;
case 'epayurl':
	$id = intval($_GET['id']);
	$conf['payapi']=$id;
	if($id>0 && $url = pay_api()){
		exit('{"code":0,"url":"'.$url.'"}');
	}else{
		exit('{"code":-1}');
	}
break;
case 'micropayurl':
	$id = intval($_GET['id']);
	$conf['micropayapi']=$id;
	if($url = micropay_api()){
		exit('{"code":0,"url":"'.$url.'"}');
	}else{
		exit('{"code":-1}');
	}
break;
case 'iptype':
	$result = [
	['name'=>'0_X_FORWARDED_FOR', 'ip'=>real_ip(0), 'city'=>get_ip_city(real_ip(0))],
	['name'=>'1_X_REAL_IP', 'ip'=>real_ip(1), 'city'=>get_ip_city(real_ip(1))],
	['name'=>'2_REMOTE_ADDR', 'ip'=>real_ip(2), 'city'=>get_ip_city(real_ip(2))]
	];
	exit(json_encode($result));
break;
case 'transfer':
	adminpermission('super', 2);
	$id = intval($_POST['id']);
	if(!$conf['fenzhan_daifu'])exit(json_encode(array('code'=>0,'msg'=>'请先在分站设置开启代付接口')));
	if(!$conf['transfer_id'] || !$conf['transfer_key'] || !$conf['transfer_check'] || !$_SESSION["transfer_pass"])exit(json_encode(array('code'=>0,'msg'=>'请先配置好自动转账接口信息')));
	$res = $DB->getRow("SELECT * FROM pre_tixian WHERE id=:id AND status=0", array(':id' => $id));
	if (!$res) exit(json_encode(array('code'=>0,'msg'=>'记录不存在或状态不是待处理！')));
	if ($res['pay_type'].'' == '1') {
		$type = '3';
	}elseif ($res['pay_type'].'' == '0') {
		$type = '1';
	}else{
		$type = $res['pay_type'];
	}
	$param = [
	    'api_id'=>trim($conf['transfer_id']),
	    'money'=>$res['realmoney'],
	    'payee_type'=>$type,
	    'payee_account'=>$res['pay_account'],
		'payee_name'=>$res['pay_name'],
		'realname'=>$conf['transfer_check'],
		'timestamp'=>time(),
		'pay_pass'=>$_SESSION["transfer_pass"],
	];
	$param['sign'] = yile_getSign($param, trim($conf['transfer_key']));
	$data = get_curl('https://这里是汇款的接口/transfer', $param);
	$json = json_decode($data,true);
	if (isset($json['code']) && $json['code']) {
		if($DB->exec("update pre_tixian set status=1,endtime=NOW() where id=:id", array(':id' => $id))===false) exit(json_encode(array('code'=>0,'msg'=>'汇款成功!但是结算记录状态改变失败！')));
	    exit(json_encode(array('code'=>1,'msg'=>'汇款成功')));
	}else{
	    exit(json_encode(array('code'=>0,'msg'=>isset($json['msg'])?$json['msg']:'对接平台未知错误')));
	}
break;
case 'transfer_config':
	adminpermission('super', 2);
	if(!$conf['fenzhan_daifu'])exit(json_encode(array('code'=>0,'msg'=>'请先在分站设置开启代付接口')));
	if (!$_POST['id'] || !$_POST['key'] || !$_POST['pass']) exit(json_encode(['code'=>0,'msg'=>'请填写完整']));
	if ($_POST['check'] !== 'NO_CHECK' && $_POST['check'] !== 'FORCE_CHECK') exit(json_encode(['code'=>0,'msg'=>'验证选项错误']));
	saveSetting('transfer_id',$_POST['id']);
	saveSetting('transfer_key',$_POST['key']);
	saveSetting('transfer_check',$_POST['check']);
	$CACHE->clear();
	$_SESSION["transfer_pass"] = md5($_POST['pass']);
	$_SESSION["transfer"] = true;
	exit(json_encode(['code'=>1,'msg'=>'修改成功']));
break;
case 'create_chat_session':
    // 创建聊天会话（无需管理员权限，用户端调用）
    $user_ip = isset($_POST['user_ip']) ? daddslashes($_POST['user_ip']) : '';
    if(empty($user_ip)) $user_ip = real_ip(1);
    
    $user_id = 0;
    $username = '';
    
    // 从cookie中获取用户信息
    if(isset($_COOKIE['user_token'])){
        $token = authcode(daddslashes($_COOKIE['user_token']), 'DECODE', SYS_KEY);
        list($zid, $sid) = explode("\t", $token);
        if($userrow = $DB->getRow("SELECT * FROM pre_site WHERE zid=:zid LIMIT 1", [':zid' => intval($zid)])){
            $session = md5($userrow['user'].$userrow['pwd'].$password_hash);
            if($session === $sid && $userrow['status'] == 1){
                $user_id = $userrow['zid'];
                $username = $userrow['user'];
            }
        }
    }
    
    // 检查是否已有相同IP的活跃会话
    $existing_session = $DB->getRow("SELECT id FROM shua_chat_session WHERE user_ip=? AND status=1 LIMIT 1", [$user_ip]);
    
    if($existing_session){
        // 已有活跃会话，更新用户信息
        if($user_id > 0){
            $DB->exec("UPDATE shua_chat_session SET user_id=?, username=? WHERE id=?", [$user_id, $username, $existing_session['id']]);
        }
        // 直接返回
        exit(json_encode(['code'=>1,'data'=>['session_id'=>$existing_session['id']]]));
    }
    
    // 创建新会话
    $DB->exec("INSERT INTO shua_chat_session (user_ip, user_id, username, status, create_time, last_msg_time) VALUES (?, ?, ?, 1, NOW(), NOW())", [$user_ip, $user_id, $username]);
    $session_id = $DB->lastInsertId();
    
    exit(json_encode(['code'=>1,'data'=>['session_id'=>$session_id]]));
    break;
case 'chat_session_list':
    // 获取会话列表
    adminpermission('chat', 2);
    $sessions = $DB->getAll("SELECT * FROM shua_chat_session ORDER BY last_msg_time DESC LIMIT 100");
    $data = [];
    foreach($sessions as $row){
        // 检查是否需要更新用户信息
        if($row['user_id'] == 0 && isset($_COOKIE['user_token'])){
            $token = authcode(daddslashes($_COOKIE['user_token']), 'DECODE', SYS_KEY);
            list($zid, $sid) = explode("\t", $token);
            if($userrow = $DB->getRow("SELECT * FROM pre_site WHERE zid=:zid LIMIT 1", [':zid' => intval($zid)])){
                $session = md5($userrow['user'].$userrow['pwd'].$password_hash);
                if($session === $sid && $userrow['status'] == 1){
                    $user_id = $userrow['zid'];
                    $username = $userrow['user'];
                    $DB->exec("UPDATE shua_chat_session SET user_id=?, username=? WHERE id=?", [$user_id, $username, $row['id']]);
                    $row['user_id'] = $user_id;
                    $row['username'] = $username;
                }
            }
        }
        
        $unread = $DB->getColumn("SELECT COUNT(*) FROM shua_chat_message WHERE session_id=? AND sender='user' AND id>(SELECT IFNULL(MAX(id),0) FROM shua_chat_message WHERE session_id=? AND sender='admin')", [$row['id'],$row['id']]);
        $data[] = [
            'id' => $row['id'],
            'user_ip' => $row['user_ip'],
            'user_id' => $row['user_id'],
            'username' => $row['username'],
            'status' => $row['status'],
            'last_msg_time' => $row['last_msg_time'],
            'create_time' => $row['create_time'],
            'unread' => $unread,
            'ai_enabled' => intval($row['ai_enabled'] ?? 0),
            'ai_pending' => intval($row['ai_pending'] ?? 0)
        ];
    }
    exit(json_encode(['code'=>0,'data'=>$data]));
    break;
case 'chat_message_list':
    // 获取指定会话消息
    adminpermission('chat', 2);
    $session_id = intval($_GET['session_id']);
    $messages = $DB->getAll("SELECT * FROM shua_chat_message WHERE session_id=? ORDER BY id ASC LIMIT 100", [$session_id]);
    $session = $DB->getRow("SELECT id,status,ai_enabled,ai_pending FROM shua_chat_session WHERE id=?", [$session_id]);
    $data = [];
    foreach($messages as $msg){
        $data[] = [
            'id' => $msg['id'],
            'sender' => $msg['sender'],
            'content' => $msg['content'],
            'type' => $msg['type'],
            'is_ai' => intval($msg['is_ai'] ?? 0),
            'create_time' => $msg['create_time']
        ];
    }
    exit(json_encode(['code'=>0,'data'=>$data,'session'=>$session]));
    break;
case 'chat_send_message':
    // 发送消息（支持图片）
    $session_id = intval($_POST['session_id']);
    $content = trim($_POST['content']);
    $type = isset($_POST['type']) ? intval($_POST['type']) : 0;
    $sender = isset($_POST['sender']) && in_array($_POST['sender'], ['user', 'admin']) ? $_POST['sender'] : 'admin';
    
    // 安全修复：强制验证管理员权限，防止伪造sender参数
    adminpermission('chat', 2);
    
    // 更新会话用户信息
    if($sender == 'user'){
        if(isset($_COOKIE['user_token'])){
            $token = authcode(daddslashes($_COOKIE['user_token']), 'DECODE', SYS_KEY);
            list($zid, $sid) = explode("\t", $token);
            if($userrow = $DB->getRow("SELECT * FROM pre_site WHERE zid=:zid LIMIT 1", [':zid' => intval($zid)])){
                $session = md5($userrow['user'].$userrow['pwd'].$password_hash);
                if($session === $sid && $userrow['status'] == 1){
                    $user_id = $userrow['zid'];
                    $username = $userrow['user'];
                    $DB->exec("UPDATE shua_chat_session SET user_id=?, username=? WHERE id=?", [$user_id, $username, $session_id]);
                }
            }
        }
    }
    
    if(isset($_FILES['image']) && $_FILES['image']['size']>0){
        // 检查文件类型和大小
        $allowed_types = array('image/jpeg', 'image/png', 'image/gif', 'image/webp');
        $file_type = $_FILES['image']['type'];
        $file_ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $allowed_exts = array('jpg', 'jpeg', 'png', 'gif', 'webp');
        $max_size = 2 * 1024 * 1024; // 2MB
        
        if (!in_array($file_type, $allowed_types) || !in_array($file_ext, $allowed_exts)) {
            exit(json_encode(['code'=>-1,'msg'=>'只允许上传JPG、PNG、GIF、WEBP格式的图片文件！']));
        }
        
        if ($_FILES['image']['size'] > $max_size) {
            exit(json_encode(['code'=>-1,'msg'=>'文件大小不能超过2MB！']));
            
        }
        
        // 检查文件是否为真实图片
        $image_info = getimagesize($_FILES['image']['tmp_name']);
        if (!$image_info) {
            exit(json_encode(['code'=>-1,'msg'=>'请上传真实的图片文件！']));
        }
        
        $filename = 'chat_'.date('YmdHis').'_'.rand(1000,9999).'.'.$file_ext;
        $filepath = ROOT.'assets/img/chat/'.$filename;
        if(!is_dir(ROOT.'assets/img/chat/')) mkdir(ROOT.'assets/img/chat/',0777,true);
        if(move_uploaded_file($_FILES['image']['tmp_name'], $filepath)){
            $content = '/assets/img/chat/'.$filename;
            $type = 1;
        }else{
            exit(json_encode(['code'=>-1,'msg'=>'图片上传失败']));
        }
    }
    // 处理视频上传
    if(isset($_FILES['video']) && $_FILES['video']['size']>0){
        // 检查视频上传是否开启
        $chat_video_enable = $conf['chat_video_enable'] ?? 1;
        if($chat_video_enable != 1){
            exit(json_encode(['code'=>-10,'msg'=>'视频上传功能已关闭']));
        }
        
        // 检查文件类型和大小
        $allowed_types = array('video/mp4');
        $file_type = $_FILES['video']['type'];
        $file_ext = strtolower(pathinfo($_FILES['video']['name'], PATHINFO_EXTENSION));
        $allowed_exts = array('mp4');
        $max_size = ($conf['chat_video_max_size'] ?? 10) * 1024 * 1024; // 默认10MB
        
        if (!in_array($file_type, $allowed_types) || !in_array($file_ext, $allowed_exts)) {
            exit(json_encode(['code'=>-1,'msg'=>'只允许上传MP4格式的视频文件！']));
        }
        
        if ($_FILES['video']['size'] > $max_size) {
            exit(json_encode(['code'=>-1,'msg'=>'视频大小不能超过'.($max_size/1024/1024).'MB！']));
        }
        
        $filename = 'chat_video_'.date('YmdHis').'_'.rand(1000,9999).'.'.$file_ext;
        $filepath = ROOT.'assets/img/chat/'.$filename;
        if(!is_dir(ROOT.'assets/img/chat/')) mkdir(ROOT.'assets/img/chat/',0777,true);
        if(move_uploaded_file($_FILES['video']['tmp_name'], $filepath)){
            $content = '/assets/img/chat/'.$filename;
            $type = 2;
        }else{
            exit(json_encode(['code'=>-1,'msg'=>'视频上传失败']));
        }
    }
    if(empty($content)) exit(json_encode(['code'=>-1,'msg'=>'消息内容不能为空']));
    
    // 插入消息
    $DB->exec("INSERT INTO shua_chat_message (session_id,sender,content,type,create_time) VALUES (?,?,?,?,NOW())", [$session_id,$sender,$content,$type]);
    $DB->exec("UPDATE shua_chat_session SET last_msg_time=NOW() WHERE id=?", [$session_id]);
    
    // 如果是图片消息，返回图片URL
    if($type == 1 && $sender == 'user'){
        exit(json_encode(['code'=>0,'msg'=>'发送成功','data'=>['image_url'=>$content]]));
    }
    
    exit(json_encode(['code'=>0,'msg'=>'发送成功']));
    break;
case 'chat_close_session':
    // 关闭会话
    adminpermission('chat', 2);
    $session_id = intval($_POST['session_id']);
    $DB->exec("UPDATE shua_chat_session SET status=0 WHERE id=?", [$session_id]);
    exit(json_encode(['code'=>0,'msg'=>'会话已关闭']));
    break;

// 客服工作台 AI 辅助接口（前端 chatwork.php 调用）
case 'chat_ai_suggest':
    adminpermission('chat', 2);
    require_once(ROOT . 'includes/chat_ai_helper.php');
    $sid = intval($_POST['session_id'] ?? 0);
    $question = trim(daddslashes($_POST['message'] ?? ''));
    $force = intval($_POST['force'] ?? 0) === 1;
    $res = chat_ai_suggest($DB, $sid, $question, $force);
    $res['stats'] = chat_ai_stats($DB);
    exit(json_encode($res, JSON_UNESCAPED_UNICODE));
    break;
case 'chat_ai_toggle':
    // 单会话 AI 托管开关
    adminpermission('chat', 2);
    $sid = intval($_POST['session_id'] ?? 0);
    $enabled = intval($_POST['enabled'] ?? 0) === 1 ? 1 : 0;
    if (!$sid) exit(json_encode(['code'=>-1,'msg'=>'会话参数错误']));
    if (!$DB->getRow("SELECT id FROM shua_chat_session WHERE id=?", [$sid])) exit(json_encode(['code'=>-1,'msg'=>'会话不存在']));
    $DB->exec("UPDATE shua_chat_session SET ai_enabled=?, ai_pending=0 WHERE id=?", [$enabled, $sid]);
    exit(json_encode(['code'=>0,'msg'=>$enabled ? '已开启该会话 AI 托管' : '已关闭该会话 AI 托管']));
    break;
case 'chat_ai_toggle_new':
    // 新会话自动 AI 全局开关
    adminpermission('set', 2);
    $enabled = intval($_POST['enabled'] ?? 0) === 1 ? 1 : 0;
    saveSetting('chat_ai_auto_new', $enabled);
    exit(json_encode(['code'=>0,'msg'=>$enabled ? '已开启「新会话自动 AI」' : '已关闭「新会话自动 AI」']));
    break;
case 'chat_ai_review':
    // 客服打开会话即视为已复核，清掉 AI 待复核橙标
    adminpermission('chat', 2);
    $sid = intval($_POST['session_id'] ?? 0);
    if ($sid) $DB->exec("UPDATE shua_chat_session SET ai_pending=0 WHERE id=?", [$sid]);
    exit(json_encode(['code'=>0]));
    break;
case 'chat_ai_retract':
    // 撤回 AI 回复：删除该条消息（仅允许撤回 is_ai=1 的消息）
    adminpermission('chat', 2);
    $mid = intval($_POST['msg_id'] ?? 0);
    $row = $DB->getRow("SELECT id,is_ai,sender FROM shua_chat_message WHERE id=?", [$mid]);
    if (!$row) exit(json_encode(['code'=>-1,'msg'=>'消息不存在']));
    if (intval($row['is_ai']) !== 1 || $row['sender'] !== 'admin') exit(json_encode(['code'=>-1,'msg'=>'只能撤回 AI 回复的消息']));
    $DB->exec("DELETE FROM shua_chat_message WHERE id=?", [$mid]);
    exit(json_encode(['code'=>0,'msg'=>'已撤回']));
    break;
case 'chat_ai_corpus_list':
    // 语料库列表 + 统计
    adminpermission('chat', 2);
    require_once(ROOT . 'includes/chat_ai_helper.php');
    $list = $DB->getAll("SELECT id,question,answer,quality,hit_count FROM shua_chat_corpus ORDER BY quality DESC, hit_count DESC, id DESC LIMIT 200");
    exit(json_encode(['code'=>0,'data'=>$list,'stats'=>chat_ai_stats($DB)], JSON_UNESCAPED_UNICODE));
    break;
case 'chat_ai_corpus_build':
    // 从历史人工会话重建语料库
    adminpermission('chat', 2);
    require_once(ROOT . 'includes/chat_ai_helper.php');
    $n = chat_ai_corpus_build($DB);
    exit(json_encode(['code'=>0,'msg'=>'重建完成，新增/更新 ' . intval($n) . ' 组话术']));
    break;
case 'chat_ai_corpus_quality':
    // 设为优质话术
    adminpermission('chat', 2);
    $id = intval($_POST['id'] ?? 0);
    $quality = intval($_POST['quality'] ?? 1) === 1 ? 1 : 0;
    if (!$id) exit(json_encode(['code'=>-1,'msg'=>'参数错误']));
    $DB->exec("UPDATE shua_chat_corpus SET quality=? WHERE id=?", [$quality, $id]);
    exit(json_encode(['code'=>0,'msg'=>$quality ? '已设为优质话术' : '已取消优质']));
    break;
case 'chat_ai_corpus_del':
    // 删除语料
    adminpermission('chat', 2);
    $id = intval($_POST['id'] ?? 0);
    if (!$id) exit(json_encode(['code'=>-1,'msg'=>'参数错误']));
    $DB->exec("DELETE FROM shua_chat_corpus WHERE id=?", [$id]);
    exit(json_encode(['code'=>0,'msg'=>'已删除']));
    break;
case 'delToolLog':
	adminpermission('shop', 2);
	$id=intval($_POST['id']);
	$sql="DELETE FROM pre_toollogs WHERE id='$id' limit 1";
	if($DB->exec($sql)!==false){
		exit('{"code":0,"msg":"删除上架日志成功！"}');
	}else
		exit('{"code":-1,"msg":"删除上架日志失败！'.$DB->error().'"}');
break;
case 'batchToolLogOperation': //批量操作上架日志
	adminpermission('shop', 2);
	$aid=intval($_POST['aid']);
	$checkbox=$_POST['checkbox'];
	$i=0;
	foreach($checkbox as $id){
		$id=intval($id);
		if($aid==1){
			$DB->exec("DELETE FROM pre_toollogs WHERE id=:id limit 1", array(':id' => $id));
		}
		$i++;
	}
	exit('{"code":0,"msg":"成功改变'.$i.'条记录"}');
break;
case 'upload_favicon':
	adminpermission('set', 2);
	if(!isset($_FILES['favicon'])){
		exit(json_encode(['code' => -1, 'msg' => '请选择要上传的图标文件']));
	}
	
	$file = $_FILES['favicon'];
	$ext = pathinfo($file['name'], PATHINFO_EXTENSION);
	$allowed_exts = ['ico', 'png', 'jpg', 'jpeg', 'gif'];
	
	// 检查文件类型
	if(!in_array(strtolower($ext), $allowed_exts)){
		exit(json_encode(['code' => -1, 'msg' => '不支持的文件格式，仅支持ico、png、jpg、jpeg、gif格式']));
	}
	
	// 检查文件大小（限制为2MB）
	if($file['size'] > 2 * 1024 * 1024){
		exit(json_encode(['code' => -1, 'msg' => '文件大小超过限制（2MB）']));
	}
	
	// 检查文件是否为真实图片或图标
	if(strtolower($ext) != 'ico'){
		$image_info = getimagesize($file['tmp_name']);
		if (!$image_info) {
			exit(json_encode(['code' => -1, 'msg' => '请上传真实的图片文件！']));
		}
	}
	
	// 创建保存目录
	$upload_dir = ROOT.'assets/img/favicon/';
	if(!is_dir($upload_dir)){
		mkdir($upload_dir, 0777, true);
	}
	
	// 生成唯一文件名
	$filename = 'favicon_'.date('YmdHis').'_'.rand(1000,9999).'.'.$ext;
	$file_path = $upload_dir.$filename;
	
	// 保存文件
	if(move_uploaded_file($file['tmp_name'], $file_path)){
		// 生成可访问的URL
		$file_url = '/assets/img/favicon/'.$filename;
		exit(json_encode(['code' => 0, 'msg' => '上传成功', 'url' => $file_url]));
	}else{
		exit(json_encode(['code' => -1, 'msg' => '文件保存失败，请检查目录权限']));
	}
break;
case 'system_info':
	
	// 获取数据库大小
	function get_db_size() {
		global $DB;
		try {
			$result = $DB->getAll("SELECT table_name, ROUND(((data_length + index_length) / 1024 / 1024), 2) as size FROM information_schema.TABLES WHERE table_schema = DATABASE()");
			$size = 0;
			foreach($result as $row) {
				$size += $row['size'];
			}
			return round($size, 2);
		} catch (Exception $e) {
			return 0;
		}
	}
	
	// 获取系统运行时间（真实值；open_basedir 限制下用 shell_exec）
	function uptime() {
		try {
			$raw = function_exists('shell_exec') ? @shell_exec('cat /proc/uptime 2>/dev/null') : '';
			if (empty($raw) && is_readable('/proc/uptime')) $raw = @file_get_contents('/proc/uptime');
			if (!empty($raw)) {
				$parts = explode(' ', trim($raw));
				$sec = isset($parts[0]) ? floatval($parts[0]) : 0;
				if ($sec > 0) return round($sec / 86400, 2);
			}
			return 0;
		} catch (Exception $e) {
			return 0;
		}
	}
	
	// 获取内存使用情况（真实值；open_basedir 限制下用 shell_exec）
	function get_memory_usage() {
		$total = 0; $available = 0;
		$raw = function_exists('shell_exec') ? @shell_exec('cat /proc/meminfo 2>/dev/null') : '';
		if (empty($raw) && is_readable('/proc/meminfo')) $raw = @file_get_contents('/proc/meminfo');
		if (!empty($raw)) {
			if (preg_match('/MemTotal:\s*(\d+)\s*kB/i', $raw, $m)) $total = intval($m[1]) / 1024;
			if (preg_match('/MemAvailable:\s*(\d+)\s*kB/i', $raw, $m)) $available = intval($m[1]) / 1024;
		}
		if ($total <= 0) {
			$mm = ini_get('memory_limit'); $u = strtolower(substr($mm, -1)); $v = intval($mm);
			switch ($u) { case 'g': $total = $v*1024; break; case 'm': $total = $v; break; case 'k': $total = $v/1024; break; default: $total = $v/1024/1024; }
			if ($total < 100) $total = 512;
			$available = $total;
		}
		$used = max(0, $total - $available);
		$percent = $total > 0 ? round($used / $total * 100, 2) : 0;
		return array('used' => round($used, 2), 'total' => round($total, 2), 'percent' => $percent);
	}
	
	// 获取CPU使用率（真实值，基于 sys_getloadavg 与 CPU 核数）
	function get_cpu_usage() {
		$usage = 0;
		if (function_exists('sys_getloadavg')) {
			$load = sys_getloadavg();
			$cores = 1;
			$raw = function_exists('shell_exec') ? @shell_exec('grep -c ^processor /proc/cpuinfo 2>/dev/null') : '';
			if (!empty($raw) && intval($raw) > 0) $cores = intval($raw);
			$one = isset($load[0]) ? floatval($load[0]) : 0;
			$usage = round($one / max(1, $cores) * 100, 2);
		}
		return min(100, $usage);
	}
	
	// 获取磁盘使用情况
	function get_disk_usage() {
		try {
			$disk_total = disk_total_space('.');
			$disk_free = disk_free_space('.');
			$disk_used = $disk_total - $disk_free;
			$disk_percent = ($disk_used / $disk_total) * 100;
			return array('used' => round($disk_used/1024/1024/1024, 2), 'total' => round($disk_total/1024/1024/1024, 2), 'percent' => round($disk_percent, 2));
		} catch (Exception $e) {
			// 发生错误时返回模拟值
			return array('used' => 0, 'total' => 0, 'percent' => 0);
		}
	}
	
	// 组装返回数据
	$db_size = get_db_size();
	$system_days = uptime();
	$memory_info = get_memory_usage();
	$cpu_usage = get_cpu_usage();
	$disk_info = get_disk_usage();
	
	// 构建最终结果数组
	$result = array(
		'code' => 0,
		'db_size' => $db_size,
		'system_days' => $system_days,
		'cpu_usage' => $cpu_usage,
		'memory_usage' => $memory_info['percent'],
		'memory_used' => $memory_info['used'],
		'memory_total' => $memory_info['total'],
		'disk_percent' => $disk_info['percent'],
		'disk_used' => $disk_info['used'],
		'disk_total' => $disk_info['total']
	);
	
	// 设置JSON响应头
	header('Content-Type: application/json');
	// 输出JSON格式数据
	exit(json_encode($result, JSON_UNESCAPED_UNICODE));
break;
case 'notify_status':
	// 统一通知中心：读取全部已保存配置，供保存成功后局部回填（AJAX 刷新，不整页跳转）
	require_once ROOT . 'includes/lib/NotifyCenter.php';
	$_scenes = \lib\NotifyCenter::scenes();
	$_keys = array('notify_enable','sms_enable','sms_receiver','sms_login_open','sms_reg_open',
		'sms_code_interval','sms_code_expire','sms_code_day_limit',
		'message_type','message_duijie','message_buy','message_workorder','mail_recv',
		'email_reg_open','email_login_open','mail_smtp','mail_port','mail_name','mail_pwd',
		'mail_cloud','mail_name2','mail_apiuser','mail_apikey','message_wechat','mail_track_open');
	foreach ($_scenes as $_s => $_def) {
		foreach (array('sms','mail','msg') as $_ch) { $_keys[] = 'notify_' . $_s . '_' . $_ch; }
	}
	$_data = array();
	foreach ($_keys as $_k) {
		if (array_key_exists($_k, $conf)) $_data[$_k] = $conf[$_k];
	}
	exit(json_encode(array('code' => 0, 'data' => $_data), JSON_UNESCAPED_UNICODE));
break;
case 'get_visit_details':
	// 获取访问详情数据
	$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
	$pageSize = isset($_GET['pageSize']) ? intval($_GET['pageSize']) : 20;
	$offset = ($page - 1) * $pageSize;
	
	// 查询访问记录
	try {
		// 检查shua_visit_ips表是否存在
		$tableExists = $DB->getColumn("SHOW TABLES LIKE 'shua_visit_ips'");
		if(!$tableExists) {
			exit(json_encode(['code' => 1, 'msg' => '访问记录表不存在']));
		}
		
		// 查询总记录数
		$total = $DB->getColumn("SELECT COUNT(*) FROM shua_visit_ips");
		
		// 查询当前页数据（使用表中实际存在的字段）
		$visits = $DB->getAll("SELECT * FROM shua_visit_ips ORDER BY updated_at DESC LIMIT $offset, $pageSize");
		
		// 格式化数据
		$visitList = array();
		foreach($visits as $visit) {
			$visitList[] = array(
				'ip' => $visit['ip'],
				'url' => $visit['url'] ?: '-',
				'user_agent' => $visit['user_agent'] ?: '-',
				'visit_time' => $visit['updated_at'],
				'region' => $visit['region'] ?: '未知地区',
				'visits' => $visit['visits']
			);
		}
		
		exit(json_encode([
			'code' => 0,
			'total' => $total,
			'page' => $page,
			'pageSize' => $pageSize,
			'visits' => $visitList
		]));
	} catch (Exception $e) {
		exit(json_encode(['code' => -1, 'msg' => '查询失败: ' . $e->getMessage()]));
	}
	break;
case 'ip_blacklist':
    // IP黑名单管理接口
    $response = ['code' => 1, 'msg' => '未知错误', 'data' => null];
    $op = $_GET['op'] ?? '';
    
    try {
        switch ($op) {
            case 'stats':
                $stats = $DB->getRow("SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN is_enabled = 1 THEN 1 ELSE 0 END) as enabled,
                    SUM(CASE WHEN is_enabled = 0 THEN 1 ELSE 0 END) as disabled
                FROM ".DBQZ."_ip_blacklist");
                $response = ['code' => 0, 'msg' => 'success', 'data' => $stats];
                break;
                
            case 'list':
                $page = intval($_GET['page'] ?? 1);
                $limit = intval($_GET['limit'] ?? 15);
                $offset = ($page - 1) * $limit;
                
                $list = $DB->getAll("SELECT * FROM ".DBQZ."_ip_blacklist ORDER BY created_at DESC LIMIT {$offset},{$limit}");
                $total = $DB->getColumn("SELECT COUNT(*) FROM ".DBQZ."_ip_blacklist");
                
                $response = [
                    'code' => 0, 
                    'msg' => 'success', 
                    'data' => $list,
                    'total' => intval($total),
                    'page' => $page,
                    'limit' => $limit
                ];
                break;
                
            case 'add':
                $ip = trim($_POST['ip_address'] ?? '');
                $reason = trim($_POST['reason'] ?? '');
                $currentIp = x_real_ip();
                
                if (empty($ip)) throw new Exception('IP地址不能为空');
                if (!filter_var($ip, FILTER_VALIDATE_IP)) throw new Exception('请输入有效的IP地址格式');
                
                // 严格禁止封禁当前IP
                if ($ip === $currentIp) {
                    throw new Exception('不能封禁当前访问IP（你自己），操作已拦截');
                }
                
                $exists = $DB->getRow("SELECT id FROM ".DBQZ."_ip_blacklist WHERE ip_address = ? LIMIT 1", [$ip]);
                if ($exists) throw new Exception('该IP已存在于黑名单中');
                
                $result = $DB->exec("INSERT INTO ".DBQZ."_ip_blacklist (ip_address, reason, is_enabled, created_at) VALUES (?, ?, 1, NOW())", [$ip, $reason]);
                if ($result === false) throw new Exception('数据库插入失败');
                
                $newId = $DB->lastInsertId();
                $newData = $DB->getRow("SELECT * FROM ".DBQZ."_ip_blacklist WHERE id = ?", [$newId]);
                
                $response = ['code' => 0, 'msg' => "IP {$ip} 已成功添加到黑名单", 'data' => $newData];
                break;
                
            case 'delete':
                $id = intval($_POST['id'] ?? 0);
                if ($id <= 0) throw new Exception('无效的ID');
                
                $info = $DB->getRow("SELECT ip_address FROM ".DBQZ."_ip_blacklist WHERE id = ?", [$id]);
                $DB->exec("DELETE FROM ".DBQZ."_ip_blacklist WHERE id = ?", [$id]);
                
                $response = ['code' => 0, 'msg' => "IP ".($info['ip_address'] ?? '')." 已成功从黑名单删除", 'data' => ['id' => $id]];
                break;
                
            case 'toggle':
                $id = intval($_POST['id'] ?? 0);
                if ($id <= 0) throw new Exception('无效的ID');
                
                $DB->exec("UPDATE ".DBQZ."_ip_blacklist SET is_enabled = 1 - is_enabled WHERE id = ?", [$id]);
                $newStatus = $DB->getRow("SELECT is_enabled, ip_address FROM ".DBQZ."_ip_blacklist WHERE id = ?", [$id]);
                
                $statusText = $newStatus['is_enabled'] ? '启用' : '禁用';
                $response = [
                    'code' => 0, 
                    'msg' => "IP {$newStatus['ip_address']} 已{$statusText}", 
                    'data' => ['id' => $id, 'is_enabled' => intval($newStatus['is_enabled'])]
                ];
                break;
                
            case 'batch_delete':
                $ids = $_POST['ids'] ?? [];
                if (!is_array($ids) || empty($ids)) throw new Exception('请选择要删除的IP');
                
                $idList = implode(',', array_map('intval', $ids));
                $count = $DB->getColumn("SELECT COUNT(*) FROM ".DBQZ."_ip_blacklist WHERE id IN ({$idList})");
                $DB->exec("DELETE FROM ".DBQZ."_ip_blacklist WHERE id IN ({$idList})");
                
                $response = ['code' => 0, 'msg' => "成功删除 {$count} 个IP地址", 'data' => ['count' => $count]];
                break;
                
            default:
                throw new Exception('未知操作');
        }
    } catch (Exception $e) {
        $response = ['code' => 1, 'msg' => $e->getMessage()];
    }
    
    echo json_encode($response);
    break;

case 'ban_ip':
	adminpermission('site', 1);
	
	$ip = isset($_POST['ip']) ? daddslashes($_POST['ip']) : null;
	$zid = isset($_POST['zid']) ? intval($_POST['zid']) : 0;
	$duration = isset($_POST['duration']) ? intval($_POST['duration']) : 24;
	$reason = isset($_POST['reason']) ? daddslashes($_POST['reason']) : '';
	$block_user = isset($_POST['block_user']) ? intval($_POST['block_user']) : 1;
	
	if(empty($ip)) {
		exit(json_encode(['code' => -1, 'msg' => 'IP地址不能为空']));
	}
	
	if($zid <= 0) {
		exit(json_encode(['code' => -1, 'msg' => '用户ID无效']));
	}
	
	try {
		$result = $DB->query("DESCRIBE pre_site");
		$columns = [];
		while ($row = $result->fetch()) {
			$columns[] = $row['Field'];
		}
		
		if(in_array('reg_ip', $columns)) {
			$reg_ip_field = 'reg_ip';
		} else {
			$reg_ip_field = null;
		}
		
		$result = $DB->query("DESCRIBE shua_site");
		$shua_columns = [];
		while ($row = $result->fetch()) {
			$shua_columns[] = $row['Field'];
		}
		
		if(in_array('reg_ip', $shua_columns)) {
			$shua_reg_ip_field = 'reg_ip';
		} else {
			$shua_reg_ip_field = null;
		}
		
		$now = date('Y-m-d H:i:s');
		
		if($block_user == 1) {
			$DB->exec("UPDATE pre_site SET status=0 WHERE zid=:zid", [':zid' => $zid]);
			
			if($shua_reg_ip_field !== null) {
				$DB->exec("UPDATE shua_site SET status=0 WHERE zid=:zid", [':zid' => $zid]);
			}
		}
		
		$expire_time = 0;
		if($duration > 0) {
			$expire_time = time() + ($duration * 3600);
			$expire_time = date('Y-m-d H:i:s', $expire_time);
		}
		
		$ban_sql = "INSERT INTO `shua_ip_ban` (`ip`, `zid`, `reason`, `duration`, `expire_time`, `addtime`, `status`) VALUES (:ip, :zid, :reason, :duration, :expire_time, :addtime, 1)";
		$ban_data = [
			':ip' => $ip,
			':zid' => $zid,
			':reason' => $reason,
			':duration' => $duration,
			':expire_time' => $expire_time > 0 ? $expire_time : null,
			':addtime' => $now,
		];
		
		$DB->exec($ban_sql, $ban_data);
		
		$duration_text = '';
		if($duration == 0) {
			$duration_text = '永久';
		} else if($duration == 24) {
			$duration_text = '24小时';
		} else if($duration == 72) {
			$duration_text = '3天';
		} else if($duration == 168) {
			$duration_text = '7天';
		} else if($duration == 720) {
			$duration_text = '30天';
		} else {
			$duration_text = $duration . '小时';
		}
		
		$block_user_text = $block_user == 1 ? '，同时封禁用户账号' : '';
		
		log_result('IP封禁', 'IP:' . $ip . ' 时长:' . $duration_text . $block_user_text . ' 原因:' . ($reason ? $reason : '未填写'), null, 1);
		
		exit(json_encode(['code' => 1, 'msg' => 'IP封禁成功！' . $duration_text . $block_user_text]));
		
	} catch (Exception $e) {
		if(strpos($e->getMessage(), 'shua_ip_ban') !== false && strpos($e->getMessage(), "doesn't exist") !== false) {
			$DB->exec("CREATE TABLE IF NOT EXISTS `shua_ip_ban` (
				`id` int(11) unsigned NOT NULL AUTO_INCREMENT,
				`ip` varchar(50) NOT NULL,
				`zid` int(11) unsigned DEFAULT 0,
				`reason` varchar(255) DEFAULT NULL,
				`duration` int(11) NOT NULL DEFAULT 0 COMMENT '封禁时长（小时），0为永久',
				`expire_time` datetime DEFAULT NULL COMMENT '过期时间',
				`addtime` datetime DEFAULT NULL,
				`status` tinyint(1) NOT NULL DEFAULT 1,
				PRIMARY KEY (`id`),
				KEY `ip` (`ip`),
				KEY `zid` (`zid`)
			) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='IP封禁表'");
			
			$now = date('Y-m-d H:i:s');
			
			if($block_user == 1) {
				$DB->exec("UPDATE pre_site SET status=0 WHERE zid=:zid", [':zid' => $zid]);
				
				$result = $DB->query("DESCRIBE shua_site");
				$shua_columns = [];
				while ($row = $result->fetch()) {
					$shua_columns[] = $row['Field'];
				}
				
				if(in_array('reg_ip', $shua_columns)) {
					$DB->exec("UPDATE shua_site SET status=0 WHERE zid=:zid", [':zid' => $zid]);
				}
			}
			
			$expire_time = 0;
			if($duration > 0) {
				$expire_time = time() + ($duration * 3600);
				$expire_time = date('Y-m-d H:i:s', $expire_time);
			}
			
			$ban_sql = "INSERT INTO `shua_ip_ban` (`ip`, `zid`, `reason`, `duration`, `expire_time`, `addtime`, `status`) VALUES (:ip, :zid, :reason, :duration, :expire_time, :addtime, 1)";
			$ban_data = [
				':ip' => $ip,
				':zid' => $zid,
				':reason' => $reason,
				':duration' => $duration,
				':expire_time' => $expire_time > 0 ? $expire_time : null,
				':addtime' => $now,
			];
			
			$DB->exec($ban_sql, $ban_data);
			
			$duration_text = '';
			if($duration == 0) {
				$duration_text = '永久';
			} else if($duration == 24) {
				$duration_text = '24小时';
			} else if($duration == 72) {
				$duration_text = '3天';
			} else if($duration == 168) {
				$duration_text = '7天';
			} else if($duration == 720) {
				$duration_text = '30天';
			} else {
				$duration_text = $duration . '小时';
			}
			
			$block_user_text = $block_user == 1 ? '，同时封禁用户账号' : '';
			
			log_result('IP封禁', 'IP:' . $ip . ' 时长:' . $duration_text . $block_user_text . ' 原因:' . ($reason ? $reason : '未填写'), null, 1);
			
			exit(json_encode(['code' => 1, 'msg' => 'IP封禁成功！' . $duration_text . $block_user_text]));
		} else {
			exit(json_encode(['code' => -1, 'msg' => '封禁失败：' . $e->getMessage()]));
		}
	}
	break;

case 'save_template_layout':
	adminpermission('set', 1);
	$template = isset($_POST['template']) ? daddslashes($_POST['template']) : null;
	$config = isset($_POST['config']) ? $_POST['config'] : null;
	if (empty($template)) {
		exit(json_encode(['code' => -1, 'msg' => '模板名称不能为空']));
	}
	if (empty($config)) {
		exit(json_encode(['code' => -1, 'msg' => '配置数据不能为空']));
	}
	if (!preg_match('/^[a-zA-Z0-9\-]+$/', $template)) {
		exit(json_encode(['code' => -1, 'msg' => '模板名称不合法']));
	}
	// 编码兜底：非法 UTF-8 会让 JSON_UNESCAPED_UNICODE 写出乱码字节
	if (function_exists('mb_check_encoding') && !mb_check_encoding($config, 'UTF-8')) {
		$config = mb_convert_encoding($config, 'UTF-8', 'GBK,GB18030,UTF-8');
	}
	$config = preg_replace('/^\xEF\xBB\xBF/', '', $config);
	$config_arr = json_decode($config, true);
	if (!is_array($config_arr)) {
		exit(json_encode(['code' => -1, 'msg' => '配置数据格式错误（不是合法 JSON）']));
	}
	if (!isset($config_arr['textEdits']) || !is_array($config_arr['textEdits'])) {
		$config_arr['textEdits'] = [];
	}
	// 逐项清洗，防止单条脏数据污染整个文件
	foreach ($config_arr['textEdits'] as $k => $v) {
		if (!is_string($v)) { unset($config_arr['textEdits'][$k]); continue; }
		if (function_exists('mb_check_encoding') && !mb_check_encoding($v, 'UTF-8')) {
			$config_arr['textEdits'][$k] = mb_convert_encoding($v, 'UTF-8', 'GBK,GB18030,UTF-8');
		}
	}
	$config_file = ROOT . 'template/' . $template . '/layout_config.json';
	$backup_file = ROOT . 'template/' . $template . '/layout_config.bak.json';
	if (!is_dir(dirname($config_file))) {
		exit(json_encode(['code' => -1, 'msg' => '模板目录不存在']));
	}
	// 保存前备份（保留最近 1 份），供「回滚上次」使用
	if (file_exists($config_file)) {
		$old_raw = file_get_contents($config_file);
		if ($old_raw !== false && json_decode($old_raw, true) !== null) {
			@file_put_contents($backup_file, $old_raw, LOCK_EX);
		}
	}
	$save_data = json_encode($config_arr, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
	if ($save_data === false) {
		exit(json_encode(['code' => -1, 'msg' => '配置编码失败，请检查是否含非法字符']));
	}
	// 原子写：LOCK_EX 防并发截断
	$written = @file_put_contents($config_file, $save_data, LOCK_EX);
	if ($written === false) {
		exit(json_encode(['code' => -1, 'msg' => '文件写入失败，请检查目录权限']));
	}
	// 写后回读比对，不一致立即回滚并报错
	$read_back = @file_get_contents($config_file);
	$check = ($read_back === false) ? null : json_decode($read_back, true);
	if (!is_array($check) || json_encode($check) !== json_encode($config_arr)) {
		if (file_exists($backup_file)) {
			@file_put_contents($config_file, file_get_contents($backup_file), LOCK_EX);
		} else {
			@unlink($config_file);
		}
		exit(json_encode(['code' => -1, 'msg' => '写入校验不一致，已自动回滚；可点「回滚上次」恢复']));
	}
	exit(json_encode(['code' => 0, 'msg' => '保存成功']));
	break;

case 'reset_template_layout':
	adminpermission('set', 1);
	$template = isset($_POST['template']) ? daddslashes($_POST['template']) : null;
	if (empty($template)) {
		exit(json_encode(['code' => -1, 'msg' => '模板名称不能为空']));
	}
	if (!preg_match('/^[a-zA-Z0-9\-]+$/', $template)) {
		exit(json_encode(['code' => -1, 'msg' => '模板名称不合法']));
	}
	$config_file = ROOT . 'template/' . $template . '/layout_config.json';
	$backup_file = ROOT . 'template/' . $template . '/layout_config.bak.json';
	// 重置前也备份，可用「回滚上次」找回
	if (file_exists($config_file)) {
		$old_raw = file_get_contents($config_file);
		if ($old_raw !== false && json_decode($old_raw, true) !== null) {
			@file_put_contents($backup_file, $old_raw, LOCK_EX);
		}
		@unlink($config_file);
	}
	exit(json_encode(['code' => 0, 'msg' => '重置成功']));
	break;

case 'rollback_template_layout':
	adminpermission('set', 1);
	$template = isset($_POST['template']) ? daddslashes($_POST['template']) : null;
	if (empty($template)) {
		exit(json_encode(['code' => -1, 'msg' => '模板名称不能为空']));
	}
	if (!preg_match('/^[a-zA-Z0-9\-]+$/', $template)) {
		exit(json_encode(['code' => -1, 'msg' => '模板名称不合法']));
	}
	$config_file = ROOT . 'template/' . $template . '/layout_config.json';
	$backup_file = ROOT . 'template/' . $template . '/layout_config.bak.json';
	if (!file_exists($backup_file)) {
		exit(json_encode(['code' => -1, 'msg' => '没有可回滚的备份（至少先保存或重置一次）']));
	}
	$bak_raw = file_get_contents($backup_file);
	$bak = json_decode($bak_raw, true);
	if (!is_array($bak)) {
		exit(json_encode(['code' => -1, 'msg' => '备份文件已损坏，无法回滚']));
	}
	if (@file_put_contents($config_file, $bak_raw, LOCK_EX) === false) {
		exit(json_encode(['code' => -1, 'msg' => '回滚写入失败，请检查目录权限']));
	}
	$read_back = @file_get_contents($config_file);
	if (!is_array(json_decode($read_back, true))) {
		exit(json_encode(['code' => -1, 'msg' => '回滚后校验失败']));
	}
	exit(json_encode(['code' => 0, 'msg' => '已回滚到上一次保存前的配置']));
	break;

// 邮件系统管理接口


case 'mailNotifySave':
    adminpermission('set', 2);
    $fields = ['message_type','message_duijie','message_buy','message_workorder','mail_recv','email_reg_open','email_login_open','mail_smtp','mail_port','mail_name','mail_pwd','mail_cloud','mail_name2','mail_apiuser','mail_apikey'];
    foreach ($fields as $f) {
        $val = isset($_POST[$f]) ? daddslashes(trim($_POST[$f])) : '';
        // 修复：UPDATE 改为 REPLACE INTO，确保记录不存在时也能插入
        $DB->exec("REPLACE INTO pre_config SET v=:val, k=:k", [':val'=>$val, ':k'=>$f]);
    }
    // 更新缓存，确保刷新后生效
    $CACHE->update();
    exit('{"code":0,"msg":"通知设置保存成功"}');
break;

case 'mailTemplateSaveAll':
    adminpermission('set', 2);
    try {
        $id = intval($_POST['id'] ?? 0);
        $name = daddslashes(trim($_POST['name'] ?? ''));
        $scene = daddslashes(trim($_POST['scene'] ?? ''));
        $subject = daddslashes(trim($_POST['subject'] ?? ''));
        $content = $_POST['content'] ?? '';
        $type = daddslashes(trim($_POST['type'] ?? 'text'));
        $html_dir = daddslashes(trim($_POST['html_dir'] ?? ''));
        $status = intval($_POST['status'] ?? 1);

        if (empty($name) || empty($subject) || empty($content)) {
            exit('{"code":-1,"msg":"请填写完整模板信息"}');
        }

        // 验证 type 值
        if (!in_array($type, ['text', 'html'])) {
            $type = 'text';
        }

        // 验证 html_dir 防止路径遍历
        if ($type == 'html' && !empty($html_dir)) {
            if (preg_match('/[\.\\/\x00]/', $html_dir)) {
                exit('{"code":-1,"msg":"HTML模板目录名包含非法字符"}');
            }
            $theme = daddslashes(trim($_POST['theme'] ?? ''));
            if (!empty($theme)) {
                $html_path = ROOT . 'includes/emailhtml/' . $theme . '/' . $html_dir . '/index.html';
            } else {
                $html_path = ROOT . 'includes/emailhtml/' . $html_dir . '/index.html';
            }
            if (!file_exists($html_path)) {
                exit('{"code":-1,"msg":"HTML模板文件不存在\n检查路径: ' . str_replace(ROOT, '', $html_path) . '\n主题: ' . $theme . '\n场景: ' . $html_dir . '"}');
            }
        }

        $data = [
            ':name' => $name,
            ':scene' => $scene,
            ':subject' => $subject,
            ':content' => $content,
            ':type' => $type,
            ':html_dir' => $html_dir,
            ':status' => $status,
        ];

        if ($id > 0) {
            $data[':id'] = $id;
            $DB->exec("UPDATE pre_mail_template SET name=:name, scene=:scene, subject=:subject, content=:content, type=:type, html_dir=:html_dir, status=:status, edittime=NOW() WHERE id=:id", $data);
            exit('{"code":0,"msg":"模板修改成功"}');
        } else {
            $DB->exec("INSERT INTO pre_mail_template (name, scene, subject, content, type, html_dir, status, addtime, edittime) VALUES (:name, :scene, :subject, :content, :type, :html_dir, :status, NOW(), NOW())", $data);
            exit('{"code":0,"msg":"模板添加成功"}');
        }
    } catch (Exception $e) {
        exit(json_encode([
            'code' => -1,
            'msg' => '数据库操作失败：' . $e->getMessage()
        ]));
    }
break;

case 'getHtmlTemplateVars':
    adminpermission('set', 1);
    $tpl = daddslashes(trim($_POST['tpl'] ?? ''));

    if (empty($tpl)) {
        exit(json_encode(['code' => -1, 'msg' => '模板名称不能为空']));
    }

    // 防止路径遍历
    if (preg_match('/[\\.\\/\\x00]/', $tpl)) {
        exit(json_encode(['code' => -1, 'msg' => '模板名称包含非法字符']));
    }

    $scene = daddslashes(trim($_POST['scene'] ?? ''));
    if (!empty($scene)) {
        $html_path = ROOT . 'includes/emailhtml/' . $tpl . '/' . $scene . '/index.html';
    } else {
        $html_path = ROOT . 'includes/emailhtml/' . $tpl . '/index.html';
    }
    if (!file_exists($html_path)) {
        exit(json_encode(['code' => -1, 'msg' => '模板文件不存在']));
    }

    $content = file_get_contents($html_path);

    // 提取模板中使用的变量
    preg_match_all('/\\{([a-zA-Z0-9_]+)\\}/', $content, $matches);
    $vars_found = array_unique($matches[1]);

    exit(json_encode([
        'code' => 0,
        'msg' => 'success',
        'data' => [
            'vars_found' => array_values($vars_found)
        ]
    ]));
break;

case 'getHtmlTemplate':
    adminpermission('set', 1);
    $tpl = daddslashes(trim($_POST['tpl'] ?? ''));
    $scene = daddslashes(trim($_POST['scene'] ?? 'system'));
    $custom = json_decode($_POST['custom'] ?? '{}', true);
    if (!is_array($custom)) $custom = [];

    if (empty($tpl)) {
        exit(json_encode(['code' => -1, 'msg' => '模板名称不能为空']));
    }

    // 防止路径遍历
    if (preg_match('/[\\.\\/\\x00]/', $tpl)) {
        exit(json_encode(['code' => -1, 'msg' => '模板名称包含非法字符']));
    }

    $scene = daddslashes(trim($_POST['scene'] ?? ''));
    if (!empty($scene)) {
        $html_path = ROOT . 'includes/emailhtml/' . $tpl . '/' . $scene . '/index.html';
    } else {
        $html_path = ROOT . 'includes/emailhtml/' . $tpl . '/index.html';
    }
    if (!file_exists($html_path)) {
        exit(json_encode(['code' => -1, 'msg' => '模板文件不存在']));
    }

    $content = file_get_contents($html_path);

    // 提取模板中使用的变量
    preg_match_all('/\\{([a-zA-Z0-9_]+)\\}/', $content, $matches);
    $vars_found = array_unique($matches[1]);

    // 场景示例数据（默认）
    $demoData = [
        'sitename' => $conf['sitename'] ?? '小杰云商城',
        'domain' => $_SERVER['HTTP_HOST'] ?? '',
        'date' => $date,
        'username' => '测试用户',
        'email' => 'test@example.com',
        'ip' => $clientip,
        'code' => '123456',
        'expire' => '5',
        'orderid' => '202506280001',
        'goodsname' => 'VIP会员月卡',
        'money' => '29.99',
        'kami' => "卡号：ABC123456789\n密码：XYZ987654321",
    ];

    // 合并自定义参数（自定义优先级更高）
    $demoData = array_merge($demoData, $custom);

    // 替换变量
    $preview = $content;
    foreach ($demoData as $key => $val) {
        $preview = str_replace('{' . $key . '}', htmlspecialchars($val), $preview);
    }

    // 将相对路径转为绝对URL
    $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
    $base_url = $protocol . '://' . ($_SERVER['HTTP_HOST'] ?? '') . '/includes/emailhtml/' . $tpl . '/';
    $preview = str_replace(['src="./', "src='./", 'href="./', "href='./"], ['src="' . $base_url, "src='" . $base_url, 'href="' . $base_url, "href='" . $base_url], $preview);

    exit(json_encode([
        'code' => 0,
        'msg' => 'success',
        'data' => [
            'preview' => $preview,
            'vars_found' => array_values($vars_found)
        ]
    ]));
break;

case 'mailTemplateSave':
    adminpermission('set', 2);
    try {
        $id = intval($_POST['id'] ?? 0);
        $name = daddslashes(trim($_POST['name']));
        $scene = daddslashes(trim($_POST['scene']));
        $subject = daddslashes(trim($_POST['subject']));
        $content = $_POST['content'];
        $status = intval($_POST['status'] ?? 1);

        if (empty($name) || empty($subject) || empty($content)) {
            exit('{"code":-1,"msg":"请填写完整模板信息"}');
        }

        $data = [
            ':name' => $name,
            ':scene' => $scene,
            ':subject' => $subject,
            ':content' => $content,
            ':status' => $status,
        ];

        if ($id > 0) {
            $data[':id'] = $id;
            $DB->exec("UPDATE pre_mail_template SET name=:name, scene=:scene, subject=:subject, content=:content, status=:status, edittime=NOW() WHERE id=:id", $data);
            exit('{"code":0,"msg":"模板修改成功"}');
        } else {
            $DB->exec("INSERT INTO pre_mail_template (name, scene, subject, content, status, addtime, edittime) VALUES (:name, :scene, :subject, :content, :status, NOW(), NOW())", $data);
            exit('{"code":0,"msg":"模板添加成功"}');
        }
    } catch (Exception $e) {
        exit(json_encode([
            'code' => -1,
            'msg' => '数据库操作失败：' . $e->getMessage()
        ]));
    }
break;

case 'mailTemplateDefault':
    adminpermission('set', 2);
    $id = intval($_POST['id']);
    $row = $DB->getRow("SELECT scene FROM pre_mail_template WHERE id=:id LIMIT 1", [':id'=>$id]);
    if ($row) {
        $DB->exec("UPDATE pre_mail_template SET is_default=0 WHERE scene=:scene", [':scene'=>$row['scene']]);
        $DB->exec("UPDATE pre_mail_template SET is_default=1 WHERE id=:id", [':id'=>$id]);
        exit('{"code":0,"msg":"设置成功"}');
    }
    exit('{"code":-1,"msg":"模板不存在"}');
break;

case 'mailTemplateDel':
    adminpermission('set', 2);
    $id = intval($_POST['id']);
    $DB->exec("DELETE FROM pre_mail_template WHERE id=:id AND is_default=0", [':id'=>$id]);
    exit('{"code":0,"msg":"删除成功"}');
break;

case 'mailSecuritySave':
    adminpermission('set', 2);
    $scene = daddslashes($_POST['scene']);
    $fields = ['send_interval','email_day_limit','ip_day_limit','ip_hour_limit','code_expire','code_length','captcha_before_send','ip_blacklist_check','email_blacklist_check','max_fail_per_ip','lock_duration','night_mode_start','night_mode_end','night_limit','region_limit'];
    $updates = [];
    $params = [':scene'=>$scene];
    foreach ($fields as $f) {
        $val = isset($_POST[$f]) ? daddslashes($_POST[$f]) : 0;
        $updates[] = "$f=:$f";
        $params[":$f"] = $val;
    }
    $updates[] = "region_allow=:region_allow";
    $updates[] = "region_deny=:region_deny";
    $updates[] = "edittime=NOW()";
    $params[':region_allow'] = daddslashes($_POST['region_allow'] ?? '');
    $params[':region_deny'] = daddslashes($_POST['region_deny'] ?? '');
    
    $sql = "UPDATE pre_mail_security SET ".implode(',', $updates)." WHERE scene=:scene";
    $DB->exec($sql, $params);
    exit('{"code":0,"msg":"保存成功"}');
break;

case 'mailBlacklistAdd':
    adminpermission('set', 2);
    $email = daddslashes(trim($_POST['email']));
    $type = intval($_POST['type']);
    $reason = daddslashes(trim($_POST['reason'] ?? ''));
    if (empty($email)) exit('{"code":-1,"msg":"请输入邮箱或域名"}');
    
    $DB->exec("INSERT INTO pre_email_blacklist (email, type, reason, is_enabled, addtime) VALUES (:email, :type, :reason, 1, NOW()) ON DUPLICATE KEY UPDATE type=:type, reason=:reason, is_enabled=1", [
        ':email' => $email,
        ':type' => $type,
        ':reason' => $reason
    ]);
    exit('{"code":0,"msg":"添加成功"}');
break;

case 'mailBlacklistToggle':
    adminpermission('set', 2);
    $id = intval($_POST['id']);
    $row = $DB->getRow("SELECT is_enabled FROM pre_email_blacklist WHERE id=:id LIMIT 1", [':id'=>$id]);
    if ($row) {
        $new_status = $row['is_enabled'] == 1 ? 0 : 1;
        $DB->exec("UPDATE pre_email_blacklist SET is_enabled=:status WHERE id=:id", [':status'=>$new_status, ':id'=>$id]);
        exit('{"code":0,"msg":"操作成功"}');
    }
    exit('{"code":-1,"msg":"记录不存在"}');
break;

case 'mailBlacklistDel':
    adminpermission('set', 2);
    $id = intval($_POST['id']);
    $DB->exec("DELETE FROM pre_email_blacklist WHERE id=:id", [':id'=>$id]);
    exit('{"code":0,"msg":"删除成功"}');
break;

case 'mailSendManual':
    adminpermission('set', 2);
    $to = daddslashes(trim($_POST['to_email']));
    $send_type = $_POST['send_type'];
    
    if (empty($to) || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
        exit('{"code":-1,"msg":"收件邮箱格式不正确"}');
    }
    
    if ($send_type == 'template') {
        $template_id = intval($_POST['template_id'] ?? 0);
        if ($template_id <= 0) exit('{"code":-1,"msg":"请选择模板"}');
        $template = $DB->getRow("SELECT * FROM pre_mail_template WHERE id=:id LIMIT 1", [':id'=>$template_id]);
        if (!$template) exit('{"code":-1,"msg":"模板不存在"}');
        
        $result = \lib\MailSystem::send($to, $template['scene'], ['username'=>'用户'], 0, '', '', false, array('skip_notify_check'=>1));
    } else {
        $subject = daddslashes(trim($_POST['subject'] ?? ''));
        $content = $_POST['content'] ?? '';
        if (empty($subject) || empty($content)) exit('{"code":-1,"msg":"请填写主题和内容"}');
        
        $result = \lib\MailSystem::send($to, 'system', ['username'=>'用户'], 0, $subject, $content, false, array('skip_notify_check'=>1));
    }
    
    exit(json_encode($result));
break;

case 'mailTestSend':
    adminpermission('set', 2);
    $to = $conf['mail_recv'] ? $conf['mail_recv'] : $conf['mail_name'];
    if (empty($to)) exit('{"code":-1,"msg":"未配置收信邮箱，请在邮件设置中配置"}');
    
    $send_type = $_POST['send_type'];
    if ($send_type == 'template') {
        $template_id = intval($_POST['template_id'] ?? 0);
        if ($template_id <= 0) exit('{"code":-1,"msg":"请选择模板"}');
        $template = $DB->getRow("SELECT * FROM pre_mail_template WHERE id=:id LIMIT 1", [':id'=>$template_id]);
        if (!$template) exit('{"code":-1,"msg":"模板不存在"}');
        
        $result = \lib\MailSystem::send($to, $template['scene'], ['username'=>'测试用户'], 0, '', '', false, array('skip_notify_check'=>1));
    } else {
        $subject = daddslashes(trim($_POST['subject'] ?? '测试邮件'));
        $content = $_POST['content'] ?? '<div style="max-width:600px;margin:0 auto;padding:20px;"><h2>测试邮件</h2><p>这是一封测试邮件，如果您收到说明邮件配置正确。</p></div>';
        if (empty($content)) {
            $content = '<div style="max-width:600px;margin:0 auto;font-family:Arial,sans-serif;background:#f5f5f5;padding:20px;"><div style="background:#fff;border-radius:8px;padding:30px;"><h2 style="color:#3482FF;">邮件测试</h2><p style="color:#666;">这是一封测试邮件。</p><p style="color:#666;">如果您收到此邮件，说明您的邮件配置正确！</p><hr><p style="color:#999;font-size:12px;text-align:center;">' . $conf['sitename'] . ' · ' . date('Y-m-d H:i:s') . '</p></div></div>';
        }
        $result = \lib\MailSystem::send($to, 'system', ['username'=>'测试用户'], 0, $subject, $content, false, array('skip_notify_check'=>1));
    }
    
    exit(json_encode($result));
break;

case 'mailConfigTest':
    adminpermission('set', 1);
    $to = $conf['mail_recv'] ? $conf['mail_recv'] : $conf['mail_name'];
    if (empty($to)) exit('{"code":-1,"msg":"未配置收信邮箱"}');
    
    $subject = '【' . $conf['sitename'] . '】邮件配置测试';
    $content = '<div style="max-width:600px;margin:0 auto;font-family:Arial,sans-serif;background:#f5f5f5;padding:20px;"><div style="background:#fff;border-radius:8px;padding:30px;box-shadow:0 2px 10px rgba(0,0,0,0.1);"><h2 style="color:#3482FF;border-bottom:2px solid #3482FF;padding-bottom:15px;">邮件配置测试</h2><p style="color:#666;font-size:15px;line-height:1.8;">尊敬的管理员，您好！</p><p style="color:#666;font-size:15px;line-height:1.8;">这是一封测试邮件，用于验证您的邮件配置是否正确。</p><div style="background:#f0f7ff;border-left:4px solid #3482FF;padding:15px 20px;margin:20px 0;"><p style="margin:5px 0;"><strong>发信模式：</strong>' . ($conf['mail_cloud']==0?'SMTP':($conf['mail_cloud']==1?'Sendcloud':'阿里云')) . '</p><p style="margin:5px 0;"><strong>测试时间：</strong>' . date('Y-m-d H:i:s') . '</p><p style="margin:5px 0;"><strong>服务器IP：</strong>' . $_SERVER['SERVER_ADDR'] . '</p></div><p style="color:#999;font-size:13px;">如果您收到此邮件，说明邮件配置正确，可以正常使用。</p><hr style="border:none;border-top:1px solid #eee;margin:25px 0;"><p style="color:#999;font-size:12px;text-align:center;">' . $conf['sitename'] . ' · ' . $_SERVER['HTTP_HOST'] . '</p></div></div>';
    
    $result = send_mail($to, $subject, $content);
    
    $status = ($result === true) ? 1 : 0;
    $result_msg = ($result === true) ? '测试发送成功' : (is_string($result) ? $result : '测试发送失败');
    $DB->exec("INSERT INTO pre_mail_log (zid, scene, to_email, subject, content, template_id, status, result, ip, addtime) VALUES (0, 'system', :to_email, :subject, :content, 0, :status, :result, :ip, NOW())", [
        ':to_email' => $to,
        ':subject' => $subject,
        ':content' => $content,
        ':status' => $status,
        ':result' => $result_msg,
        ':ip' => $clientip
    ]);
    
    if ($result === true) {
        exit('{"code":0,"msg":"测试邮件发送成功，请查收"}');
    } else {
        exit('{"code":-1,"msg":"发送失败：' . $result_msg . '"}');
    }
break;

case 'smsChannelSave':
    adminpermission('set', 2);
    require_once ROOT . 'includes/lib/SmsPlugin.php';
    $id = intval($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $plugin = trim($_POST['plugin'] ?? '');
    $enabled = intval($_POST['enabled'] ?? 0) === 1 ? 1 : 0;
    $weight = intval($_POST['weight'] ?? 1);
    if ($name === '' || !preg_match('/^sms_[a-zA-Z0-9_]+$/', $plugin) || !\lib\SmsPlugin::exists($plugin)) {
        exit('{"code":-1,"msg":"通道名称或插件不合法"}');
    }
    $info = \lib\SmsPlugin::getConfig($plugin);
    $cfg = array();
    if (!empty($info['inputs'])) {
        foreach ($info['inputs'] as $key => $field) {
            $cfg[$key] = trim($_POST['cfg_' . $key] ?? '');
        }
    }
    $data = array(
        'name' => $name, 'plugin' => $plugin,
        'config' => json_encode($cfg, JSON_UNESCAPED_UNICODE),
        'enabled' => $enabled, 'weight' => $weight,
    );
    try {
        if ($id > 0) {
            $DB->update('sms_channel', $data, array('id' => $id));
            exit('{"code":0,"msg":"通道已保存"}');
        } else {
            $data['addtime'] = date('Y-m-d H:i:s');
            $DB->insert('sms_channel', $data);
            exit('{"code":0,"msg":"通道已添加"}');
        }
    } catch (Exception $e) {
        exit(json_encode(['code'=>-1,'msg'=>'保存异常：'.$e->getMessage()], JSON_UNESCAPED_UNICODE));
    }
break;

case 'smsChannelDel':
    adminpermission('set', 2);
    $id = intval($_POST['id'] ?? 0);
    $DB->exec("DELETE FROM pre_sms_channel WHERE id=:id", array(':id' => $id));
    exit('{"code":0,"msg":"通道已删除"}');
break;

case 'smsChannelToggle':
    adminpermission('set', 2);
    $id = intval($_POST['id'] ?? 0);
    $row = $DB->getRow("SELECT enabled FROM pre_sms_channel WHERE id=:id", array(':id' => $id));
    if (!$row) exit('{"code":-1,"msg":"通道不存在"}');
    $DB->exec("UPDATE pre_sms_channel SET enabled=:e WHERE id=:id", array(':e' => $row['enabled'] ? 0 : 1, ':id' => $id));
    exit('{"code":0,"msg":"状态已切换"}');
break;

case 'smsTemplateSave':
    adminpermission('set', 2);
    $id = intval($_POST['id'] ?? 0);
    $scene = trim($_POST['scene'] ?? '');
    $title = trim($_POST['title'] ?? '');
    $content = $_POST['content'] ?? '';
    $templateId = trim($_POST['template_id'] ?? '');
    $status = isset($_POST['status']) ? 1 : 0;
    if ($scene === '' || !preg_match('/^[a-zA-Z0-9_]+$/', $scene)) exit('{"code":-1,"msg":"场景代码不合法"}');
    $data = array('scene' => $scene, 'title' => $title, 'content' => $content, 'template_id' => $templateId, 'status' => $status);
    try {
        if ($id > 0) {
            $DB->update('sms_template', $data, array('id' => $id));
            exit('{"code":0,"msg":"模板已保存"}');
        }
        $exist = $DB->getRow("SELECT id FROM pre_sms_template WHERE scene=:s", array(':s' => $scene));
        if ($exist) {
            $DB->update('sms_template', $data, array('id' => $exist['id']));
            exit('{"code":0,"msg":"模板已更新"}');
        }
        $data['addtime'] = date('Y-m-d H:i:s');
        $DB->insert('sms_template', $data);
        exit('{"code":0,"msg":"模板已添加"}');
    } catch (Exception $e) {
        exit(json_encode(['code'=>-1,'msg'=>'保存异常：'.$e->getMessage()], JSON_UNESCAPED_UNICODE));
    }
break;

case 'smsTemplateDel':
    adminpermission('set', 2);
    $id = intval($_POST['id'] ?? 0);
    $DB->exec("DELETE FROM pre_sms_template WHERE id=:id", array(':id' => $id));
    exit('{"code":0,"msg":"模板已删除"}');
break;

case 'smsTestSend':
    adminpermission('set', 2);
    require_once ROOT . 'includes/lib/SmsPlugin.php';
    require_once ROOT . 'includes/lib/SmsSender.php';
    $phone = trim($_POST['phone'] ?? '');
    $chid = intval($_POST['chid'] ?? 0);
    if (!preg_match('/^1[3-9]\d{9}$/', $phone)) exit('{"code":-1,"msg":"手机号格式不正确"}');
    $ch = $DB->getRow("SELECT * FROM pre_sms_channel WHERE id=:id", array(':id' => $chid));
    if (!$ch) exit('{"code":-1,"msg":"请选择有效通道"}');
    $cfg = json_decode($ch['config'], true) ?: array();
    $tpl = \lib\SmsSender::getTemplate('test');
    $content = \lib\SmsSender::render($tpl['content'], array());
    $res = \lib\SmsPlugin::send($ch['plugin'], $cfg, $phone, $content, array('scene' => 'test', 'template_id' => $tpl['template_id'], 'vars' => array(), 'content' => $content));
    if (isset($res['code']) && intval($res['code']) === 0) exit('{"code":0,"msg":"测试短信发送成功"}');
    exit(json_encode(['code'=>-1,'msg'=>'发送失败：'.htmlspecialchars((string)($res['msg']??'未知错误'), ENT_QUOTES, 'UTF-8')], JSON_UNESCAPED_UNICODE));
break;


case 'smsMcloudOverview':
    adminpermission('set', 2);
    require_once ROOT . 'includes/lib/SmsPlugin.php';
    require_once ROOT . 'plugins/sms_mcloud/sms_mcloud_plugin.php';
    $chid = intval($_POST['chid'] ?? $_GET['chid'] ?? 0);
    $ch = $DB->getRow("SELECT * FROM pre_sms_channel WHERE id=:id", array(':id' => $chid));
    if (!$ch || $ch['plugin'] !== 'sms_mcloud') exit('{"code":-1,"msg":"请选择有效的MC云通道"}');
    $cfg = json_decode($ch['config'], true) ?: array();
    $balance = \sms_mcloud_plugin::balance($cfg);
    $signs = \sms_mcloud_plugin::signatures($cfg);
    $tpls = \sms_mcloud_plugin::templates($cfg);
    exit(json_encode(array(
        'code' => 0,
        'balance' => ($balance['code'] === 0 ? $balance['data'] : array()),
        'signatures' => ($signs['code'] === 0 && isset($signs['data']['list']) ? $signs['data']['list'] : array()),
        'templates' => ($tpls['code'] === 0 && isset($tpls['data']['list']) ? $tpls['data']['list'] : array()),
        'errors' => array_filter(array(
            $balance['code'] !== 0 ? '余额：'.$balance['msg'] : '',
            $signs['code'] !== 0 ? '签名：'.$signs['msg'] : '',
            $tpls['code'] !== 0 ? '模板：'.$tpls['msg'] : '',
        )),
    ), JSON_UNESCAPED_UNICODE));
break;

case 'smsMcloudSubmitSign':
    adminpermission('set', 2);
    require_once ROOT . 'includes/lib/SmsPlugin.php';
    require_once ROOT . 'plugins/sms_mcloud/sms_mcloud_plugin.php';
    $chid = intval($_POST['chid'] ?? 0);
    $ch = $DB->getRow("SELECT * FROM pre_sms_channel WHERE id=:id", array(':id' => $chid));
    if (!$ch || $ch['plugin'] !== 'sms_mcloud') exit('{"code":-1,"msg":"请选择有效的MC云通道"}');
    $cfg = json_decode($ch['config'], true) ?: array();
    $data = array(
        'id' => intval($_POST['id'] ?? 0),
        'name' => trim($_POST['name'] ?? ''),
        'sign_type' => trim($_POST['sign_type'] ?? 'enterprise'),
        'remark' => trim($_POST['remark'] ?? ''),
        'license_image' => trim($_POST['license_image'] ?? ''),
        'channel_id' => intval($_POST['channel_id'] ?? 0),
    );
    if ($data['name'] === '') exit('{"code":-1,"msg":"请填写签名名称"}');
    $res = \sms_mcloud_plugin::submitSignature($cfg, $data);
    exit(json_encode(array('code' => $res['code'] === 0 ? 0 : -1, 'msg' => $res['code'] === 0 ? ($res['data']['message'] ?? '签名已提交，等待审核') : $res['msg'], 'data' => $res['data'] ?? null), JSON_UNESCAPED_UNICODE));
break;

case 'smsMcloudSubmitTpl':
    adminpermission('set', 2);
    require_once ROOT . 'includes/lib/SmsPlugin.php';
    require_once ROOT . 'includes/lib/SmsSender.php';
    require_once ROOT . 'plugins/sms_mcloud/sms_mcloud_plugin.php';
    $chid = intval($_POST['chid'] ?? 0);
    $ch = $DB->getRow("SELECT * FROM pre_sms_channel WHERE id=:id", array(':id' => $chid));
    if (!$ch || $ch['plugin'] !== 'sms_mcloud') exit('{"code":-1,"msg":"请选择有效的MC云通道"}');
    $cfg = json_decode($ch['config'], true) ?: array();
    $scene = trim($_POST['scene'] ?? '');
    $name = trim($_POST['name'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $mscene = trim($_POST['mcloud_scene'] ?? 'notify');
    if ($name === '' || $content === '') exit('{"code":-1,"msg":"请填写模板名称和内容"}');
    if (!in_array($mscene, array('verify', 'notify', 'marketing'))) exit('{"code":-1,"msg":"使用场景不合法"}');
    // 把系统 {var} 变量转为 MC 云 ${var} 形式，并移除签名前缀
    $content = preg_replace('/^【[^】]*】\s*/u', '', $content);
    $content = preg_replace('/\{([a-zA-Z0-9_]+)\}/', '${\1}', $content);
    $data = array('name' => $name, 'scene' => $mscene, 'content' => $content, 'remark' => '小杰云商城-' . $scene);
    if (!empty($_POST['tpl_id'])) $data['id'] = intval($_POST['tpl_id']);
    $res = \sms_mcloud_plugin::submitTemplate($cfg, $data);
    exit(json_encode(array('code' => $res['code'] === 0 ? 0 : -1, 'msg' => $res['code'] === 0 ? ($res['data']['message'] ?? '模板已提交，等待审核') : $res['msg'], 'data' => $res['data'] ?? null), JSON_UNESCAPED_UNICODE));
break;

case 'smsMcloudImportTpl':
    adminpermission('set', 2);
    $id = intval($_POST['id'] ?? 0);
    $tplId = intval($_POST['tpl_id'] ?? 0);
    if ($id <= 0 || $tplId <= 0) exit('{"code":-1,"msg":"参数不完整"}');
    $DB->exec("UPDATE pre_sms_template SET template_id=:t WHERE id=:id", array(':t' => (string)$tplId, ':id' => $id));
    exit('{"code":0,"msg":"模板ID已回填到本地"}');
break;


case 'smsMcloudVerify':
    adminpermission('set', 2);
    require_once ROOT . 'includes/lib/SmsPlugin.php';
    require_once ROOT . 'plugins/sms_mcloud/sms_mcloud_plugin.php';
    $chid = intval($_POST['chid'] ?? 0);
    $uid = trim($_POST['uid'] ?? '');
    $apikey = trim($_POST['apikey'] ?? '');
    $ch = $DB->getRow("SELECT * FROM pre_sms_channel WHERE id=:id", array(':id' => $chid));
    if (!$ch || $ch['plugin'] !== 'sms_mcloud') exit('{"code":-1,"msg":"请选择有效的MC云通道"}');
    $cfg = json_decode($ch['config'], true) ?: array();
    if ($apikey !== '') $cfg['apikey'] = $apikey;
    if ($uid !== '') $cfg['uid'] = $uid;
    // 用余额接口验证 uid 与 key 是否匹配
    $res = \sms_mcloud_plugin::balance($cfg);
    exit(json_encode(array('code' => $res['code'] === 0 ? 0 : -1, 'msg' => $res['code'] === 0 ? ('验证成功，剩余 '.(isset($res['data']['remaining_text'])?$res['data']['remaining_text']:'?').' 条') : $res['msg']), JSON_UNESCAPED_UNICODE));
break;

case 'smsMcloudChannels':
    adminpermission('set', 2);
    $rows = $DB->getAll("SELECT id,name,config FROM pre_sms_channel WHERE plugin='sms_mcloud' ORDER BY id ASC");
    $list = array();
    foreach ($rows as $r) {
        $cfg = json_decode($r['config'], true) ?: array();
        $list[] = array('id' => $r['id'], 'name' => $r['name'], 'uid' => isset($cfg['uid'])?$cfg['uid']:'', 'apikey_set' => !empty($cfg['apikey']));
    }
    exit(json_encode(array('code' => 0, 'list' => $list), JSON_UNESCAPED_UNICODE));
break;

case 'smsMcloudPushTpl':
    adminpermission('set', 2);
    require_once ROOT . 'includes/lib/SmsPlugin.php';
    require_once ROOT . 'includes/lib/SmsSender.php';
    require_once ROOT . 'plugins/sms_mcloud/sms_mcloud_plugin.php';
    $chid = intval($_POST['chid'] ?? 0);
    $localId = intval($_POST['local_id'] ?? 0);
    $ch = $DB->getRow("SELECT * FROM pre_sms_channel WHERE id=:id", array(':id' => $chid));
    if (!$ch || $ch['plugin'] !== 'sms_mcloud') exit('{"code":-1,"msg":"请选择有效的MC云通道"}');
    $tpl = $DB->getRow("SELECT * FROM pre_sms_template WHERE id=:id", array(':id' => $localId));
    if (!$tpl) exit('{"code":-1,"msg":"本地模板不存在"}');
    $cfg = json_decode($ch['config'], true) ?: array();
    $defs = \lib\SmsSender::defaultTemplates();
    $scene = $tpl['scene'];
    // 验证码类用 verify，其余 notify
    $mscene = (strpos($scene, 'verify') !== false || strpos($scene, 'code') !== false) ? 'verify' : 'notify';
    $content = preg_replace('/^【[^】]*】\s*/u', '', $tpl['content']);
    $content = preg_replace('/\{([a-zA-Z0-9_]+)\}/', '${\1}', $content);
    $data = array(
        'id' => intval($tpl['template_id']) > 0 && is_numeric($tpl['template_id']) ? intval($tpl['template_id']) : 0,
        'name' => $tpl['title'] ?: (isset($defs[$scene]['title']) ? $defs[$scene]['title'] : $scene),
        'scene' => $mscene,
        'content' => $content,
        'remark' => '小杰云商城-' . $scene,
    );
    $res = \sms_mcloud_plugin::submitTemplate($cfg, $data);
    if ($res['code'] !== 0) exit(json_encode(array('code'=>-1,'msg'=>$res['msg']), JSON_UNESCAPED_UNICODE));
    $mTplId = isset($res['data']['id']) ? $res['data']['id'] : 0;
    if ($mTplId) $DB->exec("UPDATE pre_sms_template SET template_id=:t WHERE id=:id", array(':t'=>(string)$mTplId, ':id'=>$localId));
    exit(json_encode(array('code'=>0,'msg'=>'已提交到MC云，模板ID：'.$mTplId,'tpl_id'=>$mTplId), JSON_UNESCAPED_UNICODE));
break;


case 'smsPlatformOverview':
    adminpermission('set', 2);
    $chid = intval($_POST['chid'] ?? $_GET['chid'] ?? 0);
    $ch = $DB->getRow("SELECT * FROM pre_sms_channel WHERE id=:id", array(':id' => $chid));
    if (!$ch) exit('{"code":-1,"msg":"请选择有效通道"}');
    $cls = smsPlatformClass($ch['plugin']);
    if (!$cls) exit('{"code":-1,"msg":"该平台不支持管理接口"}');
    $cfg = json_decode($ch['config'], true) ?: array();
    $names = array('sms_mcloud'=>'MC云短信','sms_aliyun'=>'阿里云短信','sms_smsbao'=>'短信宝','sms_tencent'=>'腾讯云短信');
    $balance = call_user_func(array($cls,'balance'), $cfg);
    $signs = call_user_func(array($cls,'signatures'), $cfg);
    $tpls = call_user_func(array($cls,'templates'), $cfg);
    $errors = array_filter(array(
        $balance['code'] !== 0 ? '余额：'.$balance['msg'] : '',
        $signs['code'] !== 0 ? '签名：'.$signs['msg'] : '',
        $tpls['code'] !== 0 ? '模板：'.$tpls['msg'] : '',
    ));
    exit(json_encode(array(
        'code' => 0,
        'plugin_name' => isset($names[$ch['plugin']])?$names[$ch['plugin']]:$ch['plugin'],
        'balance' => $balance['code'] === 0 ? $balance['data'] : array('remaining_text'=>'-'),
        'signatures' => ($signs['code'] === 0 && isset($signs['data']['list'])) ? $signs['data']['list'] : array(),
        'templates' => ($tpls['code'] === 0 && isset($tpls['data']['list'])) ? $tpls['data']['list'] : array(),
        'sign_unsupported' => !empty($signs['data']['unsupported']),
        'tpl_unsupported' => !empty($tpls['data']['unsupported']),
        'errors' => array_values($errors),
    ), JSON_UNESCAPED_UNICODE));
break;

case 'smsPlatformVerify':
    adminpermission('set', 2);
    $chid = intval($_POST['chid'] ?? 0);
    $ch = $DB->getRow("SELECT * FROM pre_sms_channel WHERE id=:id", array(':id' => $chid));
    if (!$ch) exit('{"code":-1,"msg":"请选择有效通道"}');
    $cls = smsPlatformClass($ch['plugin']);
    if (!$cls) exit('{"code":-1,"msg":"该平台不支持验证"}');
    $cfg = json_decode($ch['config'], true) ?: array();
    $res = call_user_func(array($cls,'balance'), $cfg);
    if ($res['code'] === 0 && !empty($res['data']['unsupported'])) {
        // 无余额API的平台，用签名查询验证鉴权
        $r2 = call_user_func(array($cls,'signatures'), $cfg);
        $res = $r2;
    }
    exit(json_encode(array('code' => $res['code'] === 0 ? 0 : -1, 'msg' => $res['code'] === 0 ? '验证成功，账号可用' : $res['msg']), JSON_UNESCAPED_UNICODE));
break;

case 'smsPlatformSubmitSign':
    adminpermission('set', 2);
    $chid = intval($_POST['chid'] ?? 0);
    $ch = $DB->getRow("SELECT * FROM pre_sms_channel WHERE id=:id", array(':id' => $chid));
    if (!$ch) exit('{"code":-1,"msg":"请选择有效通道"}');
    $cls = smsPlatformClass($ch['plugin']);
    if (!$cls || !method_exists($cls,'submitSignature')) exit('{"code":-1,"msg":"该平台不支持提交签名，请在平台控制台操作"}');
    $cfg = json_decode($ch['config'], true) ?: array();
    $data = array(
        'name' => trim($_POST['name'] ?? ''),
        'sign_type' => trim($_POST['sign_type'] ?? '1'),
        'remark' => trim($_POST['remark'] ?? ''),
        'license_image' => trim($_POST['license_image'] ?? ''),
    );
    if ($data['name'] === '') exit('{"code":-1,"msg":"请填写签名名称"}');
    $res = call_user_func(array($cls,'submitSignature'), $cfg, $data);
    exit(json_encode(array('code' => $res['code'] === 0 ? 0 : -1, 'msg' => $res['code'] === 0 ? '签名已提交，等待审核' : $res['msg']), JSON_UNESCAPED_UNICODE));
break;

case 'smsPlatformSubmitTpl':
    adminpermission('set', 2);
    $chid = intval($_POST['chid'] ?? 0);
    $ch = $DB->getRow("SELECT * FROM pre_sms_channel WHERE id=:id", array(':id' => $chid));
    if (!$ch) exit('{"code":-1,"msg":"请选择有效通道"}');
    $cls = smsPlatformClass($ch['plugin']);
    if (!$cls || !method_exists($cls,'submitTemplate')) exit('{"code":-1,"msg":"该平台不支持提交模板，请在平台控制台操作"}');
    $cfg = json_decode($ch['config'], true) ?: array();
    $data = array(
        'name' => trim($_POST['name'] ?? ''),
        'scene' => trim($_POST['scene'] ?? 'notify'),
        'content' => trim($_POST['content'] ?? ''),
        'remark' => trim($_POST['remark'] ?? ''),
    );
    if ($data['name'] === '' || $data['content'] === '') exit('{"code":-1,"msg":"请填写模板名称和内容"}');
    $res = call_user_func(array($cls,'submitTemplate'), $cfg, $data);
    $tid = isset($res['data']['id']) ? $res['data']['id'] : 0;
    exit(json_encode(array('code' => $res['code'] === 0 ? 0 : -1, 'msg' => $res['code'] === 0 ? ('模板已提交，等待审核'.($tid?'（ID:'.$tid.'）':'')) : $res['msg'], 'tpl_id' => $tid), JSON_UNESCAPED_UNICODE));
break;

case 'smsPlatformPushLocalTpl':
    adminpermission('set', 2);
    $chid = intval($_POST['chid'] ?? 0);
    $localId = intval($_POST['local_id'] ?? 0);
    $ch = $DB->getRow("SELECT * FROM pre_sms_channel WHERE id=:id", array(':id' => $chid));
    if (!$ch) exit('{"code":-1,"msg":"请选择有效通道"}');
    $cls = smsPlatformClass($ch['plugin']);
    if (!$cls || !method_exists($cls,'submitTemplate')) exit('{"code":-1,"msg":"该平台不支持提交模板，请在平台控制台操作"}');
    $tpl = $DB->getRow("SELECT * FROM pre_sms_template WHERE id=:id", array(':id' => $localId));
    if (!$tpl) exit('{"code":-1,"msg":"本地模板不存在"}');
    $cfg = json_decode($ch['config'], true) ?: array();
    $content = preg_replace('/^【[^】]*】\s*/u', '', $tpl['content']);
    $content = preg_replace('/\{([a-zA-Z0-9_]+)\}/', '${\1}', $content);
    $scene = $tpl['scene'];
    $mscene = (strpos($scene,'verify')!==false || strpos($scene,'code')!==false) ? 'verify' : 'notify';
    $data = array('name'=>$tpl['title'],'scene'=>$mscene,'content'=>$content,'remark'=>'小杰云商城-'.$scene);
    $res = call_user_func(array($cls,'submitTemplate'), $cfg, $data);
    if ($res['code'] !== 0) exit(json_encode(array('code'=>-1,'msg'=>$res['msg']), JSON_UNESCAPED_UNICODE));
    $tid = isset($res['data']['id']) ? $res['data']['id'] : 0;
    if ($tid) $DB->exec("UPDATE pre_sms_template SET template_id=:t WHERE id=:id", array(':t'=>(string)$tid, ':id'=>$localId));
    exit(json_encode(array('code'=>0,'msg'=>'已提交到平台'.($tid?'，模板ID：'.$tid:''),'tpl_id'=>$tid), JSON_UNESCAPED_UNICODE));
break;

case 'smsPlatformPushAllTpl':
    adminpermission('set', 2);
    $chid = intval($_POST['chid'] ?? 0);
    $force = intval($_POST['force'] ?? 0); // 是否覆盖已回填的模板
    $ch = $DB->getRow("SELECT * FROM pre_sms_channel WHERE id=:id", array(':id' => $chid));
    if (!$ch) exit('{"code":-1,"msg":"请选择有效通道"}');
    $cls = smsPlatformClass($ch['plugin']);
    if (!$cls || !method_exists($cls,'submitTemplate')) exit('{"code":-1,"msg":"该平台不支持提交模板，请在平台控制台操作"}');
    $cfg = json_decode($ch['config'], true) ?: array();
    $tpls = $DB->getAll("SELECT * FROM pre_sms_template ORDER BY id ASC");
    if (empty($tpls)) exit('{"code":-1,"msg":"暂无本地模板"}');
    $ok = 0; $failed = 0; $skipped = 0; $details = array();
    foreach ($tpls as $tpl) {
        if (!$force && !empty($tpl['template_id'])) {
            $skipped++;
            $details[] = array('name'=>$tpl['title'],'status'=>'skip','msg'=>'已有模板ID('.$tpl['template_id'].')，跳过');
            continue;
        }
        $content = preg_replace('/^【[^】]*】\s*/u', '', $tpl['content']);
        $content = preg_replace('/\{([a-zA-Z0-9_]+)\}/', '${\1}', $content);
        $scene = $tpl['scene'];
        $mscene = (strpos($scene,'verify')!==false || strpos($scene,'code')!==false) ? 'verify' : 'notify';
        $data = array('name'=>$tpl['title'],'scene'=>$mscene,'content'=>$content,'remark'=>'小杰云商城-'.$scene);
        $res = call_user_func(array($cls,'submitTemplate'), $cfg, $data);
        $tid = ($res['code'] === 0 && isset($res['data']['id'])) ? $res['data']['id'] : 0;
        if ($tid) {
            $DB->exec("UPDATE pre_sms_template SET template_id=:t WHERE id=:id", array(':t'=>(string)$tid, ':id'=>$tpl['id']));
            $ok++;
            $details[] = array('name'=>$tpl['title'],'status'=>'ok','tpl_id'=>$tid,'msg'=>'已推送并回填ID:'.$tid);
        } else {
            $failed++;
            $details[] = array('name'=>$tpl['title'],'status'=>'fail','msg'=>isset($res['msg'])?$res['msg']:'推送失败');
        }
    }
    exit(json_encode(array('code'=>0,'ok'=>$ok,'failed'=>$failed,'skipped'=>$skipped,'total'=>count($tpls),'details'=>$details), JSON_UNESCAPED_UNICODE));
break;

case 'get_msg_users': {
    // 站内信-选择接收用户：返回用户列表（支持关键词搜索）
    $kw = isset($_GET['kw']) ? trim(daddslashes($_GET['kw'])) : '';
    $page = max(1, intval($_GET['page'] ?? 1));
    $limit = 20;
    $offset = ($page - 1) * $limit;
    $where = '1=1';
    $params = array();
    if ($kw !== '') {
        $where .= ' AND (user LIKE :kw OR nickname LIKE :kw2 OR phone LIKE :kw3)';
        $params[':kw'] = '%'.$kw.'%';
        $params[':kw2'] = '%'.$kw.'%';
        $params[':kw3'] = '%'.$kw.'%';
    }
    $total = $DB->getColumn("SELECT count(*) FROM pre_site WHERE $where", $params);
    $rows = $DB->getAll("SELECT zid,user,nickname,power,phone FROM pre_site WHERE $where ORDER BY zid ASC LIMIT $offset,$limit", $params);
    foreach ($rows as &$r) {
        $pname = $r['power']==2 ? '专业版站长' : ($r['power']==1 ? '普及版站长' : '普通用户');
        $r['pname'] = $pname;
        $r['label'] = $r['user'].'（UID:'.$r['zid'].' · '.$pname.'）';
    }
    exit(json_encode(array('code'=>0,'total'=>intval($total),'page'=>$page,'rows'=>$rows), JSON_UNESCAPED_UNICODE));
}
break;

case 'send_msg_users': {
    // 站内信-批量定向发送：给每个选中的 zid 插入一条私信
    $zidsRaw = $_POST['zids'] ?? '';
    $zids = is_array($zidsRaw) ? $zidsRaw : explode(',', $zidsRaw);
    $zids = array_values(array_unique(array_filter(array_map('intval', $zids))));
    $title = trim(daddslashes($_POST['title'] ?? ''));
    $content = trim(daddslashes($_POST['content'] ?? ''));
    if (empty($zids)) exit('{"code":-1,"msg":"请先选择接收用户"}');
    if ($title === '') exit('{"code":-1,"msg":"请填写站内信标题"}');
    if ($content === '') exit('{"code":-1,"msg":"请填写站内信内容"}');
    $title = mb_substr($title, 0, 100, 'utf-8');
    $content = mb_substr($content, 0, 5000, 'utf-8');
    $ok = 0; $skip = 0;
    global $date;
    $now = isset($date) ? $date : date('Y-m-d H:i:s');
    foreach ($zids as $zid) {
        if ($zid <= 0) continue;
        $exists = $DB->getColumn('SELECT count(*) FROM pre_site WHERE zid=:z', array(':z'=>$zid));
        if (!$exists) { $skip++; continue; }
        $DB->insert('message', array(
            'zid'=>1, 'type'=>0, 'touid'=>$zid,
            'title'=>$title, 'content'=>$content, 'color'=>'',
            'addtime'=>$now, 'count'=>0, 'active'=>1,
        ));
        $ok++;
    }
    try { \lib\OptimizeHelper::audit($DB, ['category'=>'operation','action'=>'send_msg_users','action_name'=>'批量发送站内信','operator'=>isset($conf['admin_user'])?$conf['admin_user']:'admin','operator_type'=>0,'detail'=>['count'=>$ok,'title'=>$title,'zids'=>implode(',',$zids)],'result'=>1]); } catch (\Exception $e) {}
    exit(json_encode(array('code'=>0,'ok'=>$ok,'skip'=>$skip,'msg'=>"已成功发送给 $ok 位用户"), JSON_UNESCAPED_UNICODE));
}
break;

case 'notify_batch_send': {
    // 统一批量通知：选多个用户 + 选通道(邮箱/短信/站内信) + 选场景模板或自定义内容
    adminpermission('set', 2);
    $zidsRaw = $_POST['zids'] ?? '';
    $zids = is_array($zidsRaw) ? $zidsRaw : explode(',', $zidsRaw);
    $zids = array_values(array_unique(array_filter(array_map('intval', $zids))));
    if (empty($zids)) exit('{"code":-1,"msg":"请先选择接收用户"}');
    $channels = $_POST['channels'] ?? array();
    $channels = is_array($channels) ? $channels : explode(',', $channels);
    $channels = array_values(array_intersect(array('mail', 'sms', 'msg'), $channels));
    if (empty($channels)) exit('{"code":-1,"msg":"请至少选择一个发送通道"}');
    $scene = trim($_POST['scene'] ?? '');
    $subject = trim(daddslashes($_POST['subject'] ?? ''));
    $content = trim($_POST['content'] ?? '');
    if (empty($content)) exit('{"code":-1,"msg":"请填写通知内容"}');
    $limit = count($zids);
    if ($limit > 500) exit('{"code":-1,"msg":"单次最多选择500个用户"}');

    require_once ROOT . 'includes/lib/NotifyCenter.php';
    require_once ROOT . 'includes/lib/MailSystem.php';
    require_once ROOT . 'includes/lib/SmsSender.php';

    $stat = array('mail' => 0, 'sms' => 0, 'msg' => 0, 'fail' => 0, 'total' => 0);
    foreach ($zids as $zid) {
        if ($zid <= 0) continue;
        $u = $DB->getRow("SELECT zid,user,email,phone FROM pre_site WHERE zid=:z LIMIT 1", array(':z' => $zid));
        if (!$u) { $stat['fail']++; continue; }
        $vars = array(
            'uid' => $zid, 'zid' => $zid, 'username' => $u['user'],
            'email' => $u['email'] ?? '', 'phone' => $u['phone'] ?? '',
            'title' => $subject ?: '系统通知', 'content' => $content,
            'sitename' => $conf['sitename'] ?? '系统',
        );
        foreach ($channels as $ch) {
            try {
                if ($ch === 'mail') {
                    if (empty($u['email'])) { $stat['fail']++; continue; }
                    // 自定义内容走 system 场景 + skip 开关（管理员手动发送绕过场景开关）
                    $r = \lib\MailSystem::send($u['email'], $scene ?: 'system', $vars, $zid,
                        $subject ?: (($conf['sitename'] ?? '系统') . ' - 系统通知'),
                        $content, false, array('skip_notify_check' => 1));
                    if (isset($r['code']) && intval($r['code']) === 0) $stat['mail']++; else $stat['fail']++;
                } elseif ($ch === 'sms') {
                    if (empty($u['phone'])) { $stat['fail']++; continue; }
                    // 手动发送用 test 场景 force=1，custom_content 直接发送自定义内容（忽略开关）
                    $r = \lib\SmsSender::send('test', $u['phone'], array('content' => $content, 'sitename' => $conf['sitename'] ?? '', 'time' => date('Y-m-d H:i:s')), array('force' => 1, 'custom_content' => $content));
                    if (isset($r['code']) && intval($r['code']) === 0) $stat['sms']++; else $stat['fail']++;
                } elseif ($ch === 'msg') {
                    // 站内信定向发给该用户，直接用 notify_push 的 msg 通道（force 绕过场景开关）
                    $r = \lib\NotifyCenter::send($scene ?: 'system', $vars, array('channels' => array('msg'), 'force' => 1, 'force_touid' => $zid));
                    if (isset($r['msg']['code']) && intval($r['msg']['code']) === 0) $stat['msg']++; else $stat['fail']++;
                }
            } catch (\Throwable $e) { $stat['fail']++; }
        }
        $stat['total']++;
    }
    try { \lib\OptimizeHelper::audit($DB, array('category'=>'operation','action'=>'notify_batch_send','action_name'=>'批量发送通知','operator'=>isset($conf['admin_user'])?$conf['admin_user']:'admin','operator_type'=>0,'detail'=>array('users'=>count($zids),'channels'=>implode(',',$channels),'scene'=>$scene),'result'=>1)); } catch (\Exception $e) {}
    $msg = '发送完成：邮件'.$stat['mail'].'封，短信'.$stat['sms'].'条，站内信'.$stat['msg'].'条，失败'.$stat['fail'].'条';
    exit(json_encode(array('code'=>0,'msg'=>$msg,'stat'=>$stat), JSON_UNESCAPED_UNICODE));
}
break;

case 'mailLogResend': {
    adminpermission('set', 2);
    $id = intval($_POST['id'] ?? 0);
    $row = $DB->getRow("SELECT * FROM pre_mail_log WHERE id=:id LIMIT 1", array(':id'=>$id));
    if (!$row) exit('{"code":-1,"msg":"日志不存在"}');
    require_once ROOT . 'includes/lib/MailSystem.php';
    // 重发：用原场景模板 + 日志里存的收件人/主题，skip 开关（管理员主动重发）
    $r = \lib\MailSystem::send($row['to_email'], $row['scene'], array('username'=>'用户'), intval($row['zid']),
        $row['subject'], '', false, array('skip_notify_check'=>1));
    if (isset($r['code']) && intval($r['code']) === 0) {
        $DB->exec("UPDATE pre_mail_log SET status=1,result='管理员手动重发成功',addtime=NOW() WHERE id=:id", array(':id'=>$id));
        exit('{"code":0,"msg":"重发成功"}');
    }
    exit(json_encode(array('code'=>-1,'msg'=>'重发失败：'.($r['msg']??'未知')), JSON_UNESCAPED_UNICODE));
}
break;

case 'mailLogClear': {
    adminpermission('set', 2);
    $status = isset($_POST['status']) ? intval($_POST['status']) : 0;
    $days = max(0, intval($_POST['days'] ?? 0));
    $where = "status=".$status;
    if ($days > 0) $where .= " AND addtime<'".date('Y-m-d H:i:s', strtotime('-'.$days.' days'))."'";
    $n = $DB->exec("DELETE FROM pre_mail_log WHERE $where");
    exit(json_encode(array('code'=>0,'msg'=>'已清理 '.$n.' 条日志','n'=>$n), JSON_UNESCAPED_UNICODE));
}
break;

case 'mailLogExport': {
    adminpermission('set', 2);
    $where = '1=1';
    if (isset($_GET['scene']) && $_GET['scene'] !== '') $where .= " AND scene='".daddslashes($_GET['scene'])."'";
    if (isset($_GET['status']) && $_GET['status'] !== '') $where .= " AND status=".intval($_GET['status']);
    if (!empty($_GET['keyword'])) {
        $kw = daddslashes($_GET['keyword']);
        $where .= " AND (to_email LIKE '%$kw%' OR subject LIKE '%$kw%')";
    }
    $rows = $DB->getAll("SELECT id,scene,to_email,subject,status,result,ip,addtime FROM pre_mail_log WHERE $where ORDER BY id DESC LIMIT 20000");
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="mail_log_'.date('Ymd_His').'.csv"');
    echo "\xEF\xBB\xBF"; // BOM
    $out = fopen('php://output', 'w');
    fputcsv($out, array('ID','场景','收件邮箱','主题','状态','结果','IP','时间'));
    foreach ($rows as $r) {
        fputcsv($out, array($r['id'],$r['scene'],$r['to_email'],$r['subject'],$r['status']==1?'成功':'失败',$r['result'],$r['ip'],$r['addtime']));
    }
    fclose($out);
    exit;
}
break;

case 'mailBlacklistImport': {
    adminpermission('set', 2);
    $raw = trim($_POST['list'] ?? '');
    if ($raw === '') exit('{"code":-1,"msg":"内容不能为空"}');
    $lines = preg_split('/[\r\n,，;；\s]+/', $raw);
    $added = 0; $skip = 0;
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '') continue;
        $isDomain = (strpos($line, '@') === 0);
        $email = $isDomain ? $line : (filter_var($line, FILTER_VALIDATE_EMAIL) ? $line : '');
        if ($email === '') { $skip++; continue; }
        $exists = $DB->getColumn("SELECT count(*) FROM pre_email_blacklist WHERE email=:e", array(':e'=>$email));
        if ($exists) { $skip++; continue; }
        $DB->exec("INSERT INTO pre_email_blacklist (email,type,reason,is_enabled,addtime) VALUES (:e,:t,'批量导入',1,NOW())",
            array(':e'=>$email, ':t'=>$isDomain?1:0));
        $added++;
    }
    exit(json_encode(array('code'=>0,'msg'=>'导入完成：新增 '.$added.' 条，跳过 '.$skip.' 条','added'=>$added,'skip'=>$skip), JSON_UNESCAPED_UNICODE));
}
break;

case 'msgToggle': {
    adminpermission('message', 2);
    $id = intval($_POST['id'] ?? 0);
    $field = $_POST['field'] ?? '';
    if (!in_array($field, array('top','revoke'), true)) exit('{"code":-1,"msg":"无效操作"}');
    $row = $DB->getRow("SELECT is_top,revoked FROM pre_message WHERE id=:id LIMIT 1", array(':id'=>$id));
    if (!$row) exit('{"code":-1,"msg":"通知不存在"}');
    if ($field === 'top') {
        $new = $row['is_top'] ? 0 : 1;
        $DB->exec("UPDATE pre_message SET is_top=:v WHERE id=:id", array(':v'=>$new, ':id'=>$id));
        exit(json_encode(array('code'=>0,'msg'=>$new?'已置顶':'已取消置顶'), JSON_UNESCAPED_UNICODE));
    } else {
        $new = $row['revoked'] ? 0 : 1;
        $DB->exec("UPDATE pre_message SET revoked=:v WHERE id=:id", array(':v'=>$new, ':id'=>$id));
        exit(json_encode(array('code'=>0,'msg'=>$new?'已撤回':'已恢复'), JSON_UNESCAPED_UNICODE));
    }
}
break;

default:
exit('{"code":-4,"msg":"No Act"}');
break;
}