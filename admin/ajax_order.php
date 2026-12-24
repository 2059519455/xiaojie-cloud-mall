<?php
include("../includes/common.php");
if($islogin==1){}else exit("<script language='javascript'>window.location.href='./login.php';</script>");
$act=isset($_GET['act'])?daddslashes($_GET['act']):null;

@header('Content-Type: application/json; charset=UTF-8');

if(!checkRefererHost())exit('{"code":403}');

// 操作审计自动埋点（订单状态变更/补单/退款/删除支付记录等敏感操作）
\lib\OptimizeHelper::auditAuto($DB, $act, array(
    'setStatus'=>'修改订单状态', 'editOrder'=>'编辑订单', 'editOrderNum'=>'修改订单数量',
    'operation'=>'订单操作', 'setresult'=>'修改订单结果', 'refund'=>'订单退款',
    'refundCustom'=>'自定义退款', 'dock_refund'=>'对接退款', 'djOrder'=>'订单接单',
    'fillPayOrder'=>'补录支付订单', 'delPayOrder'=>'删除支付记录',
), isset($conf['admin_user'])?$conf['admin_user']:'admin', 0);

//发送订单邮件函数
function sendOrderEmail($row, $shoprow) {
    if($row['email_sent'] == 1 || !$row['input'] || !$shoprow['send_email'])
        return true;
    
    $email = $row['input'];
    if(!filter_var($email, FILTER_VALIDATE_EMAIL))
        return false;
    
    $mailconf = $DB->getRow("SELECT * FROM pre_config WHERE k='mail_config' limit 1");
    if(!$mailconf || !$mailconf['v'])
        return false;
    
    $mailconf = json_decode($mailconf['v'], true);
    if(!$mailconf['smtp_host'] || !$mailconf['smtp_user'] || !$mailconf['smtp_pwd'] || !$mailconf['from_email'])
        return false;
    
    require_once '../includes/mail.class.php';
    $mail = new Mailer($mailconf['smtp_host'], $mailconf['smtp_port'], $mailconf['smtp_ssl']);
    $mail->setAccount($mailconf['smtp_user'], $mailconf['smtp_pwd']);
    $mail->setFrom($mailconf['from_email'], $mailconf['from_name']);
    $mail->setReceiver($email);
    $mail->setMail('您的订单已完成 - '.date('Y-m-d H:i:s'), $shoprow['showcontent']);
    $result = $mail->sendMail();
    
    if($result['error'] == 0){
        $DB->query("update pre_orders set email_sent=1 where id='" . $row['id'] . "'");
        return true;
    }
    return false;
}

switch($act){
case 'setStatus':
	adminpermission('order', 2);
	$id=intval($_GET['name']);
	$status=intval($_GET['status']);
	if(!in_array($status, array(0,1,2,3,4,5)))
		exit('{"code":400,"msg":"无效的状态值"}');
	if($status==5){
		if($DB->exec("DELETE FROM pre_orders WHERE id=:__cs0",array(':__cs0' => $id)))
			exit('{"code":200}');
		else
			exit('{"code":400,"msg":"删除订单失败！'.$DB->error().'"}');
	}else{
		// 当状态为已完成时，保留result字段（手动发货信息），其它状态才清理result
		if($status == 1){
			$sql = "update pre_orders set status='$status' where id='$id'";
		} else {
			$sql = "update pre_orders set status='$status',result=NULL where id='$id'";
		}
		if($DB->exec($sql))
			exit('{"code":200}');
		else
			exit('{"code":400,"msg":"修改订单失败！'.$DB->error().'"}');
	}
break;
case 'order':
	adminpermission('order', 2);
	$id=intval($_GET['id']);
	$rows=$DB->getRow("select * from pre_orders where id=:__cs0 limit 1",array(':__cs0' => $id));
	if(!$rows)
		exit('{"code":-1,"msg":"当前订单不存在！"}');
	$tool=$DB->getRow("select * from pre_tools where tid=:__cs0 limit 1",array(':__cs0' => $rows['tid']));
	if(strpos($rows['tradeno'],'kid')!==false){
		$kid=explode(':',$rows['tradeno']);
		$kid=$kid[1];
		$trade=$DB->getRow("select * from pre_kms where kid=:__cs0 limit 1",array(':__cs0' => $kid));
		$trade['type']='卡密';
		$addstr='<li class="list-group-item"><b>使用卡密：</b>'.$trade['km'].'</li>';
	}elseif(strpos($rows['tradeno'],'invite')!==false){
		$trade['type']='推广赠送';
	}elseif(!empty($rows['tradeno'])){
		$trade=$DB->getRow("select * from pre_pay where trade_no=:__cs0 limit 1",array(':__cs0' => $rows['tradeno']));
		$addstr='<li class="list-group-item"><b>支付订单号：</b>'.$trade['trade_no'].'</li><li class="list-group-item"><b>支付金额：</b>'.$trade['money'].' 元'.($trade['tid']==-3?'（'.$trade['num'].'件商品）':null).'</li><li class="list-group-item"><b>获得利润：</b>'.($rows['money'] - $rows['cost']).' 元</li><li class="list-group-item"><b>支付IP：</b><a href="https://m.ip138.com/iplookup.asp?ip='.$trade['ip'].'" target="_blank" rel="noreferrer">'.$trade['ip'].'</a></li>';
		if($trade['type']=='rmb'||is_numeric($rows['userid']))$addstr.='<li class="list-group-item"><b>支付用户ID：</b>'.($rows['userid']!=$rows['zid']?'<a href ="userlist.php?zid='.$rows['userid'].'" target="_blank">'.$rows['userid'].'</a>':'<a href ="sitelist.php?zid='.$rows['zid'].'" target="_blank">'.$rows['zid'].'</a>').'</li>';
	}else{
		$trade['type']='默认';
	}
	// 优惠券信息：支付表 pre_pay 里存了 coupon_id(user_coupons.ucid) 与 coupon_money
	$coupon_info = '';
	try {
		if (!empty($rows['tradeno'])) {
			$cRow = $DB->getRow(
				"SELECT coupon_id, coupon_money, origin_money FROM pre_pay WHERE trade_no=:t LIMIT 1",
				array(':t' => $rows['tradeno'])
			);
			if ($cRow && intval($cRow['coupon_id']) > 0) {
				$ucRow = $DB->getRow(
					"SELECT uc.ucid, uc.status, c.name, c.type, c.value, c.min_amount
					 FROM pre_user_coupons uc LEFT JOIN pre_coupons c ON uc.cid=c.cid
					 WHERE uc.ucid=:ucid LIMIT 1",
					array(':ucid' => intval($cRow['coupon_id']))
				);
				$cm = number_format(floatval($cRow['coupon_money']), 2, '.', '');
				$co = number_format(floatval($cRow['origin_money']), 2, '.', '');
				$cName = $ucRow ? htmlspecialchars($ucRow['name']) : '（券已删除）';
				$coupon_info = '<li class="list-group-item od-item"><span class="od-k">优惠券</span>'
					. '<span class="od-v"><b>' . $cName . '</b>　已抵扣 <font color="red">￥' . $cm . '</font>'
					. ($co > 0 ? '<span class="od-sub">原价 ￥' . $co . '</span>' : '')
					. '</span></li>';
			} else {
				$coupon_info = '<li class="list-group-item od-item"><span class="od-k">优惠券</span>'
					. '<span class="od-v"><span class="od-sub">未使用优惠券</span></span></li>';
			}
		}
	} catch (Exception $e) {
		$coupon_info = '';
	} catch (Throwable $e) {
		$coupon_info = '';
	}

	// 本单自动发放了哪些券（依据 coupon_logs.trade_no 反查）
	// 没发券就返回空数组 —— 弹窗里自然不显示这一行
	$auto_sent_info = '';
	try {
		if (!empty($rows['tradeno']) && class_exists('\\lib\\Coupon')) {
			$__cs   = new \lib\Coupon();
			$__sent = $__cs->getAutoSentByOrder($rows['tradeno']);
			if ($__sent) {
				$auto_sent_info = '<li class="list-group-item od-item"><span class="od-k">发券赠送</span><span class="od-v">';
				foreach ($__sent as $__it) {
					$auto_sent_info .= '<div style="margin-bottom:4px;"><i class="fa fa-gift" style="color:#52c41a;"></i> '
						. '已满足「<b>' . htmlspecialchars($__it['rule_text']) . '</b>」，自动发放优惠券'
						. ($__it['name'] ? '：<b>' . htmlspecialchars($__it['name']) . '</b>' : '')
						. '<span class="od-sub">已放入用户「我的优惠券」</span></div>';
				}
				$auto_sent_info .= '</span></li>';
			}
		}
	} catch (Exception $e) {
		$auto_sent_info = '';
	} catch (Throwable $e) {
		$auto_sent_info = '';
	}

	// 卡密信息
	$km_info = '';
	$km_rows = $DB->getAll("select * from pre_faka where orderid=:__cs0 limit 10",array(':__cs0' => $id));
	if($km_rows){
		$km_info = '<li class="list-group-item"><b>卡密信息：</b><br/>';
		foreach($km_rows as $km_row){
			$km_info .= '卡号：'.$km_row['km'].'<br/>密码：'.$km_row['pw'].'<br/><br/>';
		}
		$km_info .= '</li>';
	}
	$input=$tool['input']?htmlspecialchars($tool['input']):'下单QQ';
	$inputs=explode('|',$tool['inputs']);
	$value=$tool['value']>0?$tool['value']:1;
	$data = '<style>
.od-item{display:flex;flex-wrap:wrap;align-items:flex-start;padding:10px 12px;}
.od-k{flex:0 0 96px;font-weight:bold;color:#555;}
.od-v{flex:1;min-width:0;word-break:break-all;color:#222;}
.od-sub{color:#999;font-size:12px;margin-left:6px;}
@media (max-width:520px){
  .od-item{flex-direction:column;padding:8px 10px;}
  .od-k{flex:none;width:100%;margin-bottom:3px;font-size:12px;color:#888;}
  .od-v{width:100%;font-size:13px;}
  .od-sub{display:block;margin-left:0;margin-top:2px;}
}
</style><li class="list-group-item od-item"><span class="od-k">商品名称</span><span class="od-v">'.htmlspecialchars($tool['name']).'</span></li><li class="list-group-item" style="word-break:break-all;"><b>下单数据：</b><br/>'.$input.'：'.htmlspecialchars($rows['input']).($rows['input2']?'<br/>'.htmlspecialchars($inputs[0]).'：'.htmlspecialchars($rows['input2']):null).($rows['input3']?'<br/>'.htmlspecialchars($inputs[1]).'：'.htmlspecialchars($rows['input3']):null).($rows['input4']?'<br/>'.htmlspecialchars($inputs[2]).'：'.htmlspecialchars($rows['input4']):null).($rows['input5']?'<br/>'.htmlspecialchars($inputs[3]).'：'.htmlspecialchars($rows['input5']):null).'</li><li class="list-group-item"><b>下单数量：</b>'.($rows['value']*$value).'</li><li class="list-group-item"><b>站点ID：</b>'.$rows['zid'].'</li><li class="list-group-item"><b>下单时间：</b>'.$rows['addtime'].'</li><li class="list-group-item"><b>购买方式：</b>'.$trade['type'].'</li>'.$coupon_info.$auto_sent_info.$addstr.$km_info;
	$result=array("code"=>0,"msg"=>"succ","data"=>$data);
	exit(json_encode($result));
break;
case 'order2':
	adminpermission('order', 2);
	$id=intval($_GET['id']);
	$rows=$DB->getRow("select * from pre_orders where id=:__cs0 limit 1",array(':__cs0' => $id));
	if(!$rows)
		exit('{"code":-1,"msg":"当前订单不存在！"}');
	$tool=$DB->getRow("select * from pre_tools where tid=:__cs0 limit 1",array(':__cs0' => $rows['tid']));
	$input=$tool['input']?htmlspecialchars($tool['input']):'下单ＱＱ';
	$inputs=explode('|',$tool['inputs']);
	if(strpos($input,'[')!==false && strpos($input,']')!==false)$input = explode('[',$input)[0];
	$data = '<div class="form-group"><div class="input-group"><div class="input-group-addon" id="inputname">'.$input.'</div><input type="text" id="inputvalue" value="'.htmlspecialchars($rows['input']).'" class="form-control" required/></div></div>';
	$i=2;
	foreach($inputs as $input){
		if(!$input)continue;
		if(strpos($input,'{')!==false && strpos($input,'}')!==false){
			$inputname = substr($input,0,strpos($input,'{'));
			$arr = explode(',',getSubstr($input,'{','}'));
			$select='<option value="'.htmlspecialchars($rows['input'.$i]).'">'.htmlspecialchars($rows['input'.$i]).'</option>';
			foreach($arr as $option){
				if(strpos($option,':')!==false){
					$select.='<option value="'.htmlspecialchars(explode(':',$option)[0]).'">'.htmlspecialchars($option).'</option>';
				}else{
					$select.='<option value="'.htmlspecialchars($option).'">'.htmlspecialchars($option).'</option>';
				}
			}
			$data .= '<div class="form-group"><div class="input-group"><div class="input-group-addon" id="inputname'.$i.'">'.htmlspecialchars($inputname).'</div><select id="inputvalue'.$i.'" class="form-control">'. $select.'</select></div></div>';
		}else{
			$data .= '<div class="form-group"><div class="input-group"><div class="input-group-addon" id="inputname'.$i.'">'.htmlspecialchars($input).'</div><input type="text" id="inputvalue'.$i.'" value="'.htmlspecialchars($rows['input'.$i]).'" class="form-control" required/></div></div>';
		}
		$i++;
	}
	$data .= '<input type="submit" id="save" onclick="saveOrder('.$id.')" class="btn btn-primary btn-block" value="保存">';
	$result=array("code"=>0,"msg"=>"succ","data"=>$data);
	exit(json_encode($result));
break;
case 'order3':
	adminpermission('order', 2);
	$id=intval($_GET['id']);
	$rows=$DB->getRow("select * from pre_orders where id=:__cs0 limit 1",array(':__cs0' => $id));
	if(!$rows)
		exit('{"code":-1,"msg":"当前订单不存在！"}');
	$data = '<div class="form-group"><div class="input-group"><div class="input-group-addon">份数</div><input type="text" id="num" value="'.$rows['value'].'" class="form-control" required/></div></div>';
	$data .= '<input type="submit" id="save" onclick="saveOrderNum('.$id.')" class="btn btn-primary btn-block" value="保存">';
	$result=array("code"=>0,"msg"=>"succ","data"=>$data);
	exit(json_encode($result));
break;
case 'editOrder':
	adminpermission('order', 2);
	$id=intval($_POST['id']);
	$inputvalue=trim(daddslashes($_POST['inputvalue']));
	$inputvalue2=trim(daddslashes($_POST['inputvalue2']));
	$inputvalue3=trim(daddslashes($_POST['inputvalue3']));
	$inputvalue4=trim(daddslashes($_POST['inputvalue4']));
	$inputvalue5=trim(daddslashes($_POST['inputvalue5']));
	$sds=$DB->exec("update `pre_orders` set `input`=:__cs0,`input2`=:__cs1,`input3`=:__cs2,`input4`=:__cs3,`input5`=:__cs4 where `id`=:__cs5",array(':__cs0' => $inputvalue,':__cs1' => $inputvalue2,':__cs2' => $inputvalue3,':__cs3' => $inputvalue4,':__cs4' => $inputvalue5,':__cs5' => $id));
	if($sds!==false)
		exit('{"code":0,"msg":"修改订单成功！"}');
	else
		exit('{"code":-1,"msg":"修改订单失败！'.$DB->error().'"}');
break;
case 'editOrderNum':
	adminpermission('order', 2);
	$id=intval($_POST['id']);
	$num=intval($_POST['num']);
	$sds=$DB->exec("update `pre_orders` set `value`='$num' where `id`=:__cs0",array(':__cs0' => $id));
	if($sds!==false)
		exit('{"code":0,"msg":"修改订单成功！"}');
	else
		exit('{"code":-1,"msg":"修改订单失败！'.$DB->error().'"}');
break;
case 'operation':
	adminpermission('order', 2);
	$status=$_POST['status'];
	$checkbox=$_POST['checkbox'];
	$i=0;
	$statuss=$conf['shequ_status']?$conf['shequ_status']:1;
	foreach($checkbox as $id){
		$id = intval($id);
		if($status=='操作订单' || $status=='改状态')continue;
		if($status==4)$DB->exec("DELETE FROM pre_orders WHERE id=:__cs0",array(':__cs0' => $id));
		elseif($status==5){
			$result = do_goods($id);
		}elseif($status==6){
			$row=$DB->getRow("select * from pre_orders where id=:__cs0 limit 1",array(':__cs0' => $id));
			if($row && ($row['zid']>1 || is_numeric($row['userid'])) && in_array(intval($row['status']), array(0,3))){
				// 修复：pre_tools 查询参数化；应退金额口径与 refund/getmoney 一致
				$tool=$DB->getRow("select * from pre_tools where tid=:tid limit 1",array(':tid'=>$row['tid']));
				$orderMoney = $row['money']>0 ? round(floatval($row['money']),2) : round(floatval($tool?$tool['price']:0) * floatval($row['value']),2);
				$money = $orderMoney;
				if($money>0){
					$zid = is_numeric($row['userid']) ? intval($row['userid']) : 0;
					// 修复：事务包裹 + 原子抢占订单状态(仅仍为0/3才推进到4)，防并发/重复退款
					$DB->beginTransaction();
					try{
						$claimed = $DB->execRows("UPDATE pre_orders SET status='4', result=NULL WHERE id=:id AND status IN ('0','3')", array(':id'=>$id));
						if($claimed!==1) throw new \RuntimeException('订单状态已变化或已退款');
						if($zid>0 && !changeUserMoney($zid, $money, true, '退款', '订单(ID'.$id.')已退款到余额'))
							throw new \RuntimeException('用户余额退款失败');
						if($tool && $tool['is_curl'] == 4 && $tool['goods_sid'] != 0){
							$_refund_trade_no = isset($row['tradeno']) ? $row['tradeno'] : ('订单ID'.$id);
							if(!changeSupMoney($tool['goods_sid'], $tool['sup_price'], false, "退款", "订单号：".$_refund_trade_no."|站长已经退款，扣除您本次的销售金额" . $tool['sup_price'] . "元"))
								throw new \RuntimeException('供货商销售金额扣回失败');
						}
						$DB->commit();
						$ok = true;
					}catch(\Throwable $e){
						try{ $DB->rollBack(); }catch(\Throwable $e2){}
						$ok = false;
					}
					// 上级提成分滚内部自行管理事务，放在外层事务提交后执行
					if(!empty($ok)) rollbackPoint($id);
				}
			}
		}
		elseif(in_array($status, array(0,1,2,3))) $DB->exec("update pre_orders set status=:__cs0 where id=:__cs1 limit 1",array(':__cs0' => $status,':__cs1' => $id));
		$i++;
	}
	exit('{"code":0,"msg":"成功改变'.$i.'条订单状态"}');
break;
case 'result':
	adminpermission('order', 1);
	$id=intval($_POST['id']);
	$rows=$DB->getRow("select * from pre_orders where id=:__cs0 limit 1",array(':__cs0' => $id));
	if(!$rows)
		exit('{"code":-1,"msg":"当前订单不存在！"}');
	exit(json_encode(array('code'=>0,'result'=>$rows['result'])));
break;
case 'setresult':
	adminpermission('order', 2);
	$id=intval($_POST['id']);
	$rows=$DB->getRow("select * from pre_orders where id=:__cs0 limit 1",array(':__cs0' => $id));
	if(!$rows)
		exit('{"code":-1,"msg":"当前订单不存在！"}');
	$result=daddslashes(str_replace(array("\r\n","\n"),'',$_POST['result']));
	if($DB->exec("update pre_orders set result=:__cs0 where id=:__cs1",array(':__cs0' => $result,':__cs1' => $id))!==false)
		exit('{"code":0,"msg":"修改订单成功！"}');
	else
		exit('{"code":-1,"msg":"修改订单失败！'.$DB->error().'"}');
break;
case 'getmoney': //退款查询
	adminpermission('refund', 2);
	$id=intval($_POST['id']);
	$row=$DB->getRow("select * from pre_orders where id=:__cs0 limit 1",array(':__cs0' => $id));
	if(!$row)
		exit('{"code":-1,"msg":"当前订单不存在！"}');
	if($row['zid']<1 && !is_numeric($row['userid']))exit('{"code":-1,"msg":"退款失败，该订单属于主站"}');
	if($row['status']==4)exit('{"code":-1,"msg":"该订单已退款请勿重复提交"}');
	//if($row['status']!=0&&$row['status']!=3)exit('{"code":-1,"msg":"只有未处理和异常的订单才支持退款"}');

	if($row['money']==0){
	    $tool=$DB->getRow("select * from pre_tools where tid='" . $row['tid'] . "' limit 1");
		$money=$tool['price'];
		$money=$row['value']*$money;
	}else{
		$money=$row['money'];
	}
	
	//$tc_point=$DB->getColumn("select point from pre_points where zid='" . $row['zid'] . "' and action='提成' and orderid='$id' limit 1");
	//if($tc_point>0)$money-=$tc_point;
	if($money==0)exit('{"code":-1,"msg":"该订单为0元"}');
	exit('{"code":0,"money":"'.$money.'"}');
break;
case 'refund': //退款操作
	adminpermission('refund', 2);
	$id=intval($_POST['id']);
	$row=$DB->getRow("select * from pre_orders where id=:__cs0 limit 1",array(':__cs0' => $id));
	if(!$row)
		exit('{"code":-1,"msg":"当前订单不存在！"}');
	if($row['zid']<1 && !is_numeric($row['userid']))exit('{"code":-1,"msg":"退款失败，该订单属于主站"}');
	if($row['status']==4)exit('{"code":-1,"msg":"该订单已退款请勿重复提交"}');
	if($row['status']!=0&&$row['status']!=3)exit('{"code":-1,"msg":"只有未处理和异常的订单才支持退款"}');

	$tool=$DB->getRow("select * from pre_tools where tid=:tid limit 1",array(':tid'=>$row['tid']));
	// 应退金额上限 = 订单实付金额；0 元订单按 商品价 × 份数（与 getmoney/refundInfo 口径一致）
	$orderMoney = $row['money']>0 ? round(floatval($row['money']),2) : round(floatval($tool?$tool['price']:0) * floatval($row['value']),2);
	$money = round(floatval(trim((string)($_POST['money'] ?? ''))), 2);
	if($money<=0) $money=$orderMoney;
	// 修复：退款金额不得超过订单金额，防止超额退款
	if($money>$orderMoney) exit('{"code":-1,"msg":"退款金额不能超过订单金额（¥'.$orderMoney.'）"}');

	$zid = is_numeric($row['userid']) ? intval($row['userid']) : 0;

	// 修复：事务包裹 + 原子抢占订单状态（status 仍为 0/3 才推进到 4），防止并发重复退款；
	// 任一资金动作失败则整体回滚（含已加余额与订单状态）。
	$DB->beginTransaction();
	try {
		$claimed = $DB->execRows("UPDATE pre_orders SET status='4', result=NULL WHERE id=:id AND status IN ('0','3')", array(':id'=>$id));
		if($claimed!==1) throw new \RuntimeException('该订单状态已变化或已退款，请勿重复提交');
		if($zid>0){
			if(!changeUserMoney($zid, $money, true, '退款', '订单(ID'.$id.')已退款到余额'))
				throw new \RuntimeException('用户余额退款失败');
		}
		if($tool && $tool['is_curl'] == 4 && $tool['goods_sid'] != 0){
			// 退款备注直接用订单号 $row['tradeno'] 即可，无需再查 pre_pay。
			$_refund_trade_no = isset($row['tradeno']) ? $row['tradeno'] : ('订单ID'.$id);
			if(!changeSupMoney($tool['goods_sid'], $tool['sup_price'], false, "退款", "订单号：".$_refund_trade_no."|站长已经退款，扣除您本次的销售金额" . $tool['sup_price'] . "元"))
				throw new \RuntimeException('供货商销售金额扣回失败');
		}
		$DB->commit();
	} catch(\Throwable $e) {
		try { $DB->rollBack(); } catch(\Throwable $e2) {}
		exit(json_encode(['code'=>-1,'msg'=>'退款失败：'.$e->getMessage()], JSON_UNESCAPED_UNICODE));
	}

	// 上级提成分滚：其内部自行管理事务，放在外层事务提交后 best-effort 执行
	$addstr = rollbackPoint($id) ? '上级提成扣除成功' : '但扣除上级提成失败';

	if($zid>0){
		// 退款成功通知（统一通知中心，发给订单用户）
		if (function_exists('notify_push')) {
			$_ru = $DB->getRow("SELECT user,email,phone FROM pre_site WHERE zid=:z LIMIT 1", array(':z' => $zid));
			if ($_ru) {
				notify_push('refund', array(
					'uid' => $zid, 'zid' => $zid, 'username' => $_ru['user'],
					'orderid' => $row['tradeno'], 'money' => $money,
					'email' => $_ru['email'] ?? '', 'phone' => $_ru['phone'] ?? '',
				));
			}
		}
		exit('{"code":0,"msg":"该订单已成功退款给UID'.$zid.'！'.$addstr.'"}');
	}else{
		exit('{"code":0,"msg":"该订单属于未注册用户，需要手动退款！'.$addstr.'"}');
	}
break;
case 'refundInfo': // 退款弹窗：取三类金额默认值
		adminpermission('refund', 2);
		$id = intval($_POST['id'] ?? $_GET['id'] ?? 0);
		$row = $DB->getRow("select * from pre_orders where id=:id limit 1", [':id'=>$id]);
		if(!$row) exit(json_encode(['code'=>-1,'msg'=>'当前订单不存在！'], JSON_UNESCAPED_UNICODE));
		$tool = $DB->getRow("select * from pre_tools where tid=:tid limit 1", [':tid'=>$row['tid']]);
		$money = $row['money'] > 0 ? round($row['money'],2) : round(($tool ? $tool['price'] : 0) * $row['value'], 2);
		// 下级分站利润 = 本订单已入账且未回滚的提成记录之和
		$siteProfit = 0;
		$spSql = [
			"SELECT SUM(point) FROM pre_points WHERE orderid=:id AND action='提成' AND point>0 AND (status IS NULL OR status<>4)",
			"SELECT SUM(point) FROM pre_points WHERE orderid=:id AND action='提成' AND point>0",
		];
		foreach($spSql as $sql){
			try { $siteProfit = round(floatval($DB->getColumn($sql, [':id'=>$id])), 2); break; }
			catch(\Throwable $e) { $siteProfit = 0; }
		}
		// 供应商利润 = 供货价 × 份数（与 do_goods 里 changeSupMoney 的入账口径一致）
		$supProfit = ($tool && $tool['goods_sid'] > 0) ? round($tool['sup_price'] * $row['value'], 2) : 0;
		$isFaka = ($tool && $tool['is_curl'] == 4) ? 1 : 0;
		$cardCount = 0;
		if($isFaka){
			try { $cardCount = intval($DB->getColumn("SELECT COUNT(*) FROM pre_faka WHERE orderid=:id", [':id'=>$id])); }
			catch(\Throwable $e) { $cardCount = 0; }
		}
		exit(json_encode([
			'code'=>0, 'id'=>$id, 'money'=>$money, 'user_money'=>$money,
			'site_profit'=>$siteProfit, 'sup_profit'=>$supProfit,
			'is_faka'=>$isFaka, 'card_count'=>$cardCount,
			'can_user'=>is_numeric($row['userid']) ? 1 : 0,
			'status'=>intval($row['status'])
		], JSON_UNESCAPED_UNICODE));
	break;
	case 'refundCustom': // 自定义退款：余额 / 分站利润 / 供应商利润 / 卡密回库
		adminpermission('refund', 2);
		$id      = intval($_POST['id'] ?? 0);
		$fUser   = !empty($_POST['f_user']) ? 1 : 0;
		$fSite   = !empty($_POST['f_site']) ? 1 : 0;
		$fSup    = !empty($_POST['f_sup'])  ? 1 : 0;
		$fCard   = !empty($_POST['f_card']) ? 1 : 0;
		$mUser   = round(floatval($_POST['m_user'] ?? 0), 2);
		$mSite   = round(floatval($_POST['m_site'] ?? 0), 2);
		$mSup    = round(floatval($_POST['m_sup']  ?? 0), 2);
		$row = $DB->getRow("select * from pre_orders where id=:id limit 1", [':id'=>$id]);
		if(!$row) exit(json_encode(['code'=>-1,'msg'=>'当前订单不存在！'], JSON_UNESCAPED_UNICODE));
		if($row['status'] == 4) exit(json_encode(['code'=>-1,'msg'=>'该订单已退款请勿重复提交'], JSON_UNESCAPED_UNICODE));
		$tool = $DB->getRow("select * from pre_tools where tid=:tid limit 1", [':tid'=>$row['tid']]);
		$money = $row['money'] > 0 ? round($row['money'],2) : round(($tool ? $tool['price'] : 0) * $row['value'], 2);
		$siteProfit = 0;
		$spSql = [
			"SELECT SUM(point) FROM pre_points WHERE orderid=:id AND action='提成' AND point>0 AND (status IS NULL OR status<>4)",
			"SELECT SUM(point) FROM pre_points WHERE orderid=:id AND action='提成' AND point>0",
		];
		foreach($spSql as $sql){
			try { $siteProfit = round(floatval($DB->getColumn($sql, [':id'=>$id])), 2); break; }
			catch(\Throwable $e) { $siteProfit = 0; }
		}
		$supDefault = ($tool && $tool['goods_sid'] > 0) ? round($tool['sup_price'] * $row['value'], 2) : 0;
		if(!$fUser && !$fSite && !$fSup && !$fCard)
			exit(json_encode(['code'=>-1,'msg'=>'请至少勾选一项'], JSON_UNESCAPED_UNICODE));
		if($fUser && !is_numeric($row['userid']))
			exit(json_encode(['code'=>-1,'msg'=>'该订单无注册用户，无法退到余额'], JSON_UNESCAPED_UNICODE));
		if($fUser && ($mUser <= 0 || $mUser > $money))
			exit(json_encode(['code'=>-1,'msg'=>'退余额金额需在 0 ~ 订单金额（¥'.$money.'）之间'], JSON_UNESCAPED_UNICODE));
		// 没取到利润就不允许扣：前端不显示该项，后端也必须堵住伪造请求
		if($fSite && $siteProfit <= 0)
			exit(json_encode(['code'=>-1,'msg'=>'该订单没有下级分站利润记录，无法扣除'], JSON_UNESCAPED_UNICODE));
		if($fSite && ($mSite <= 0 || $mSite > max($siteProfit, $money)))
			exit(json_encode(['code'=>-1,'msg'=>'分站利润扣除金额不合理'], JSON_UNESCAPED_UNICODE));
		if($fSup && ($supDefault <= 0 || !$tool || intval($tool['goods_sid']) <= 0))
			exit(json_encode(['code'=>-1,'msg'=>'该订单没有供应商利润，无法扣除'], JSON_UNESCAPED_UNICODE));
		if($fSup && ($mSup <= 0 || $mSup > max($supDefault, $money)))
			exit(json_encode(['code'=>-1,'msg'=>'供应商利润扣除金额不合理'], JSON_UNESCAPED_UNICODE));

		$parts = []; $didMoney = false;
		$DB->beginTransaction();
		try {
			// 1. 退余额给用户
			if($fUser){
				changeUserMoney(intval($row['userid']), $mUser, true, '退款', '订单(ID'.$id.')已退款到余额');
				$parts[] = '已退余额 ¥'.$mUser; $didMoney = true;
			}
			// 2. 扣除下级分站利润（按各条提成记录占比拆分，可只退一部分）
			if($fSite){
				$recs = [];
				$recSql = [
					"SELECT id,zid,point FROM pre_points WHERE orderid=:id AND action='提成' AND point>0 AND (status IS NULL OR status<>4)",
					"SELECT id,zid,point FROM pre_points WHERE orderid=:id AND action='提成' AND point>0",
				];
				foreach($recSql as $sql){
					try { $rs = $DB->query($sql, [':id'=>$id]); while($r = $rs->fetch()) $recs[] = $r; break; }
					catch(\Throwable $e) { $recs = []; }
				}
				if(empty($recs)){
					throw new \RuntimeException('该订单没有下级分站利润记录，无法扣除');
				}
				else {
					$total = 0; foreach($recs as $r) $total += floatval($r['point']);
					$used = 0; $n = count($recs); $idx = 0;
					foreach($recs as $r){
						$idx++;
						$cut = ($idx == $n) ? round($mSite - $used, 2) : round($mSite * floatval($r['point']) / $total, 2);
						$cut = min($cut, round(floatval($r['point']), 2));
						if($cut <= 0) continue;
						$used = round($used + $cut, 2);
						$DB->exec("UPDATE pre_site SET rmb=rmb-:c WHERE zid=:z", [':c'=>$cut, ':z'=>intval($r['zid'])]);
						try {
							$DB->exec("INSERT INTO pre_points (`zid`,`action`,`point`,`bz`,`addtime`,`orderid`,`status`) VALUES (:z,'退款',:c,'订单(ID". $id.")退款，扣除分站利润',NOW(),:oid,4)",
								[':z'=>intval($r['zid']), ':c'=>-$cut, ':oid'=>$id]);
						} catch(\Throwable $e) {
							$DB->exec("INSERT INTO pre_points (`zid`,`action`,`point`,`bz`,`addtime`,`orderid`) VALUES (:z,'退款',:c,'订单(ID". $id.")退款，扣除分站利润',NOW(),:oid)",
								[':z'=>intval($r['zid']), ':c'=>-$cut, ':oid'=>$id]);
						}
						try { $DB->exec("UPDATE pre_points SET status='4' WHERE id=:pid", [':pid'=>intval($r['id'])]); }
						catch(\Throwable $e) {}
					}
					$parts[] = '已扣分站利润 ¥'.$used; $didMoney = true;
				}
			}
			// 3. 扣除供应商利润
			if($fSup){
				if($tool && $tool['goods_sid'] > 0){
					changeSupMoney($tool['goods_sid'], $mSup, false, '退款', '订单(ID'.$id.')退款，扣除供应商利润'.$mSup.'元');
					$parts[] = '已扣供应商利润 ¥'.$mSup; $didMoney = true;
				}else{
					$parts[] = '该订单无供应商，未扣除';
				}
			}
			// 4. 发卡商品：卡密恢复未使用并重新入库
			if($fCard){
				if($tool && $tool['is_curl'] == 4){
					$n = $DB->exec("UPDATE pre_faka SET orderid='0', usetime=NULL WHERE orderid=:id", [':id'=>$id]);
					$parts[] = intval($n).' 张卡密已恢复未使用并重新入库';
				}else{
					$parts[] = '非发卡商品，未处理卡密';
				}
			}
			// 有实际资金动作才把订单标记为已退单；只回库卡密时不改状态
			if($didMoney){
				$DB->exec("UPDATE pre_orders SET status='4', result=NULL WHERE id=:id", [':id'=>$id]);
				$parts[] = '订单已标记为已退单';
			}
			$DB->commit();
			exit(json_encode(['code'=>0,'msg'=>implode('；', $parts)], JSON_UNESCAPED_UNICODE));
		} catch(\Throwable $e) {
			try { $DB->rollback(); } catch(\Throwable $e2) {}
			exit(json_encode(['code'=>-1,'msg'=>'退款失败：'.$e->getMessage()], JSON_UNESCAPED_UNICODE));
		}
	break;
	case 'dock_refund': //对接退款（仅小杰云商城RSA认证）
		adminpermission('refund', 2);
		$debug = [];
		try{
			$id = intval($_POST['id']);
			$money = trim(daddslashes($_POST['money'] ?? ''));
			$reason = trim(daddslashes($_POST['reason'] ?? ''));
			if(empty($money) || !is_numeric($money) || floatval($money) <= 0){
				exit(json_encode(['code'=>-1,'msg'=>'退款金额必须大于0']));
			}
			if(empty($reason)){
				exit(json_encode(['code'=>-1,'msg'=>'退款原因不能为空']));
			}
			$order = $DB->getRow("SELECT * FROM pre_orders WHERE id=:id LIMIT 1", [':id'=>$id]);
			if(!$order){
				exit(json_encode(['code'=>-1,'msg'=>'当前订单不存在！']));
			}
			if(floatval($money) > floatval($order['money'])){
				exit(json_encode(['code'=>-1,'msg'=>'退款金额不能超过订单金额（订单金额：¥'.$order['money'].'）']));
			}
			$debug[] = '步骤1: 订单ID=' . $id . ', 金额=' . $money . ', 原因=' . $reason;

			if(!$order){
				exit(json_encode(['code'=>-1,'msg'=>'当前订单不存在！','debug'=>$debug]));
			}
			$debug[] = '步骤2: 订单存在, tid=' . $order['tid'] . ', djorder=' . ($order['djorder'] ?: '空') . ', status=' . $order['status'];

			$tool = $DB->getRow("SELECT * FROM pre_tools WHERE tid=:tid LIMIT 1", [':tid'=>$order['tid']]);
			if(!$tool || $tool['is_curl'] != 2){
				exit(json_encode(['code'=>-1,'msg'=>'该订单不是对接订单','debug'=>$debug]));
			}
			$debug[] = '步骤3: 商品存在, shequ=' . ($tool['shequ'] ?: '空') . ', is_curl=' . $tool['is_curl'];

			$shequ = $DB->getRow("SELECT * FROM pre_shequ WHERE id=:id LIMIT 1", [':id'=>$tool['shequ']]);
			if(!$shequ || $shequ['type'] != 'xiaojie'){
				exit(json_encode(['code'=>-1,'msg'=>'该订单不是小杰云商城对接订单，不支持对接退款','debug'=>$debug]));
			}
			$debug[] = '步骤4: 对接站存在, type=' . $shequ['type'] . ', url=' . $shequ['url'];

			if(strpos($shequ['password'], 'rsa|') !== 0){
				$authHint = substr($shequ['password'], 0, strpos($shequ['password'], '|') ?: strlen($shequ['password']));
				$debug[] = '步骤5: 认证类型=' . $authHint . ' (非RSA)';
				exit(json_encode(['code'=>-1,'msg'=>'对接退款仅限RSA认证方式，当前对接站点未使用RSA认证','debug'=>$debug]));
			}
			$debug[] = '步骤5: RSA认证确认';

			// 加载对接插件
			$pluginClass = '\plugins\third_xiaojie';
			$debug[] = '步骤6: 尝试加载类 ' . $pluginClass;
			if(!class_exists($pluginClass)){
				$debug[] = '错误: 类不存在';
				exit(json_encode(['code'=>-1,'msg'=>'对接插件类不存在，请检查插件文件','debug'=>$debug]));
			}
			$debug[] = '步骤7: 类加载成功';

			$pluginInstance = new $pluginClass($shequ);
			$debug[] = '步骤8: 实例化成功';

			if(!method_exists($pluginInstance, 'refund_order')){
				$debug[] = '错误: 类中没有refund_order方法';
				exit(json_encode(['code'=>-1,'msg'=>'对接插件不支持退款功能','debug'=>$debug]));
			}
			$debug[] = '步骤9: refund_order方法存在';

			$result = $pluginInstance->refund_order(
				$order['djorder'],
				$tool['goods_id'],
				[$order['input'], $order['input2'], $order['input3'], $order['input4'], $order['input5']],
				$money,
				$reason
			);
			$debug[] = '步骤10: 退款请求已发送, 返回=' . json_encode($result, JSON_UNESCAPED_UNICODE);

			if($result && isset($result['code']) && $result['code'] == 0){
				exit(json_encode(['code'=>0,'msg'=>'对接退款申请成功：'.($result['msg'] ?? $result['message'] ?? '成功'),'debug'=>$debug]));
			}else{
				exit(json_encode(['code'=>-1,'msg'=>'对接退款申请失败：'.($result['msg'] ?? $result['message'] ?? '未知错误'),'debug'=>$debug]));
			}
		}catch(Exception $e){
			$debug[] = '异常: ' . $e->getMessage() . ' 文件:' . $e->getFile() . ':' . $e->getLine();
			exit(json_encode(['code'=>-1,'msg'=>'服务器错误: ' . $e->getMessage(),'debug'=>$debug]));
		}catch(Error $e){
			$debug[] = '致命错误: ' . $e->getMessage() . ' 文件:' . $e->getFile() . ':' . $e->getLine();
			exit(json_encode(['code'=>-1,'msg'=>'服务器错误: ' . $e->getMessage(),'debug'=>$debug]));
		}
		break;
case 'djOrder': //重新下单
	adminpermission('order', 2);
	$id=intval($_GET['id']);
	// 安全修复：不再接受外部传入的 url/post（do_goods 在 $url 非空时会 get_curl 任意地址 => SSRF）。
	// 正常重试下单只需 orderid，走商品自身对接配置。
	$result = do_goods($id);
	if(strpos($result,'成功')!==false){
		exit('{"code":0,"msg":"下单成功！"}');
	} else {
		exit('{"code":-1,"msg":"'.$result.'"}');
	}
break;
case 'showStatus': //订单进度查询
	adminpermission('order', 2);
	$id=intval($_GET['id']);
	$row=$DB->getRow("select * from pre_orders where id=:__cs0 limit 1",array(':__cs0' => $id));
	if(!$row)
		exit('{"code":-1,"msg":"当前订单不存在！"}');
	$tool=$DB->getRow("select * from pre_tools where tid=:__cs0 limit 1",array(':__cs0' => $row['tid']));
	if(!$tool['shequ'])exit('{"code":-1,"msg":"非对接商品,无法查询进度"}');
	$shequ=$DB->getRow("select * from pre_shequ where id=:__cs0 limit 1",array(':__cs0' => $tool['shequ']));
	$list = third_call($shequ['type'], $shequ, 'query_order', [$row['djorder'], $tool['goods_id'], [$row['input'], $row['input2'], $row['input3'], $row['input4'], $row['input5']]]);

	if($list === false){
		exit('{"code":-1,"msg":"该对接暂不支持查询订单进度"}');
	}
	
	if(is_array($list)){
		$shopurl = '';
		if($shequ['type']=='yile'){
			$shopurl = 'http://'.$shequ['url'].'/home/order/'.$tool['goods_id'];
		}elseif($shequ['type']=='jiuwu'){
			$shopurl = 'http://'.$shequ['url'].'/index.php?m=home&c=goods&a=detail&id='.$tool['goods_id'].'&goods_type='.$tool['goods_type'];
		}elseif($shequ['type']=='shangmeng'){
			$shopurl = 'http://'.$shequ['url'].'/#/goodsDetail?id='.$tool['goods_id'];
		}elseif($shequ['type']=='kashangwl'){
			$shopurl = 'http://'.$shequ['url'].'/buy/'.$tool['goods_id'];
		}elseif($shequ['type']=='shangzhanwl'||$shequ['type']=='mengchuang'){
			$shopurl = 'http://'.$shequ['url'].'/product/'.$tool['goods_id'].'.html';
		}elseif($shequ['type']=='daishua'){
			$shopurl = 'http://'.$shequ['url'].'/?tid='.$tool['tid'];
		}elseif($shequ['type']=='zhike'){
			$shopurl = 'http://'.$shequ['url'].'/shop/goods/detail/?sn='.$tool['goods_param'];
		}elseif($shequ['type']=='xingouka'){
			$shopurl = 'http://'.$shequ['url'].'/buy/'.$tool['goods_id'].'.html';
		}elseif($shequ['type']=='kakayun'){
			$shopurl = 'http://'.$shequ['url'].'/pg/'.$tool['goods_id'].'.html';
		}elseif($shequ['type']=='yunbao'){
			$shopurl = 'http://'.$shequ['url'].'/index/p/id/'.$tool['goods_id'];
		}elseif($shequ['type']=='fanqin'){
			$shopurl = 'http://'.$shequ['url'].'/goods/showGoodsDetail?shopGoodsId='.$tool['goods_id'];
		}

		if(($list['order_state']=='已完成'||$list['order_state']=='订单已完成'||$list['订单状态']=='已完成'||$list['订单状态']=='已发货'||$list['订单状态']=='交易成功'||$list['订单状态']=='已支付') && $row['status']==2){
			$DB->exec("UPDATE `pre_orders` SET `status`=1 WHERE id='" . $id . "'");
			// 订单完成后发送邮件
			$shoprow = $DB->getRow("SELECT * FROM pre_tools WHERE tid='" . $row['tid'] . "' LIMIT 1");
			if($shoprow && $shoprow['send_email'] == 1){
				sendOrderEmail($row, $shoprow);
			}
		}
		if((strpos($list['order_state'],'异常')!==false||strpos($list['order_state'],'退单')!==false||strpos($list['order_state'],'退款')!==false||$list['订单状态']=='异常'||$list['订单状态']=='已退单'||$list['订单状态']=='支付失败') && $row['status']<3){
			$DB->exec("UPDATE `pre_orders` SET `status`=3 WHERE id=:__cs0",array(':__cs0' => $id));
		}
		$list['对接订单号'] = $row['djorder'];
		$result=array('code'=>0,'msg'=>'succ','domain'=>$shequ['url'],'shopid'=>$tool['goods_id'],'shopurl'=>$shopurl,'list'=>$list);
	}elseif($list){
		$result=array('code'=>-1,'msg'=>$list);
	}else{
		$result=array('code'=>-1,'msg'=>'获取数据失败');
	}
	exit(json_encode($result));
break;

case 'fillPayOrder':
	adminpermission('order', 2);
	require_once ROOT.'includes/paycompat.php';
	$trade_no = trim((string)(isset($_POST['trade_no']) ? $_POST['trade_no'] : ''));
	// 与异步回调共用同一把发货锁，避免补单与回调并发重叠
	$fp = processNotify_lock($trade_no);
	$result = null;
	try {
		$srow = $DB->getRow("SELECT * FROM pre_pay WHERE trade_no=:trade_no", [':trade_no'=>$trade_no]);
		if (!$srow) {
			$result = array('code'=>-1,'msg'=>'记录不存在');
		} elseif ($srow['status'] != 0) {
			$result = array('code'=>-1,'msg'=>'该订单已经是完成状态');
		} else {
			// 原子占位：仅当 status=0 才抢占，execRows 返回真实影响行数，防止与回调重复发货
			$affected = $DB->execRows("UPDATE `pre_pay` SET `status`='1',`endtime`=NOW() WHERE `trade_no`=:trade_no AND `status`='0'", [':trade_no'=>$trade_no]);
			if ($affected === 1) {
				$conf['message_duijie']=0;
				$conf['message_buy']=0;
				$srow = $DB->getRow("SELECT * FROM pre_pay WHERE trade_no=:trade_no", [':trade_no'=>$trade_no]);
				$orderid = processOrder($srow);
				$result = array('code'=>0,'msg'=>'补单成功！','orderid'=>$orderid);
			} else {
				$result = array('code'=>-1,'msg'=>'该订单已被其它流程处理，请勿重复补单');
			}
		}
	} finally {
		processNotify_unlock($fp);
	}
	exit(json_encode($result));
break;

case 'delPayOrder':
// 兼容两种调用：旧版单条 trade_no=xxx；新版批量 trade_no[]=a&trade_no[]=b
	adminpermission('order', 2);
	$raw = isset($_POST['trade_no']) ? $_POST['trade_no'] : null;
	if(is_array($raw)){
		$list = array_map('strval', $raw);
	}elseif($raw !== null){
		$list = [trim((string)$raw)];
	}else{
		$list = [];
	}
	$list = array_values(array_unique(array_filter($list, function($v){
		return $v !== '' && strlen($v) <= 64;
	})));
	if(empty($list)) exit(json_encode(['code'=>-1,'msg'=>'请选择要删除的支付记录'], JSON_UNESCAPED_UNICODE));
	if(count($list) > 200) exit(json_encode(['code'=>-1,'msg'=>'单次最多删除 200 条，请分批操作'], JSON_UNESCAPED_UNICODE));
	$deleted = 0;
	$DB->beginTransaction();
	try{
		foreach($list as $no){
			$deleted += intval($DB->exec("DELETE FROM pre_pay WHERE trade_no=:t", [':t'=>$no]));
		}
		$DB->commit();
	}catch(\Throwable $ex){
		try{ $DB->rollback(); }catch(\Throwable $e2){}
		exit(json_encode(['code'=>-1,'msg'=>'删除支付记录失败：'.$ex->getMessage()], JSON_UNESCAPED_UNICODE));
	}
	exit(json_encode(['code'=>0,'msg'=>'成功删除 '.$deleted.' 条支付记录'], JSON_UNESCAPED_UNICODE));
break;

default:
	exit('{"code":-4,"msg":"No Act"}');
break;
}