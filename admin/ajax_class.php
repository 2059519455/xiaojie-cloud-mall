<?php
include("../includes/common.php");
if($islogin==1){}else exit("<script language='javascript'>window.location.href='./login.php';</script>");
$act=isset($_GET['act'])?daddslashes($_GET['act']):null;

@header('Content-Type: application/json; charset=UTF-8');

if(!checkRefererHost())exit('{"code":403}');

switch($act){
case 'addClass':	adminpermission('shop', 2);
	$name=trim($_POST['name']);
	if($name==null)
		exit('{"code":-1,"msg":"分类名不能为空"}');
	// 获取pid参数，默认为0（一级分类）
	$pid=intval($_POST['pid']);
	// 如果是子分类，检查父分类是否存在
	if($pid>0){
		$parent=$DB->getRow("select * from shua_class where cid=:__cs0 limit 1",array(':__cs0' => $pid));
		if(!$parent)
			exit('{"code":-1,"msg":"父分类不存在"}');
	}
	// 检查分类名称是否已存在
	$rows=$DB->getRow("select * from shua_class where name=:__cs0 and pid=:__cs1 limit 1",array(':__cs0' => $name,':__cs1' => $pid));
	if($rows)
		exit('{"code":-1,"msg":"当前分类名称已存在"}');
	$sort = $DB->getColumn("select sort from shua_class order by sort desc limit 1");
	$sql="insert into `shua_class` (`name`,`sort`,`active`,`pid`) values ('". $name."','".($sort+1)."','1','$pid')";
	if($DB->exec($sql)!==false){
		$cid=$DB->lastInsertId();
		exit('{"code":0,"msg":"添加分类成功！"}');
	}else
		exit('{"code":-1,"msg":"添加分类失败！'.$DB->error().'"}');
break;
case 'editClass':	adminpermission('shop', 2);
	$cid=intval($_GET['cid']);
	$rows=$DB->getRow("select * from shua_class where cid=:__cs0 limit 1",array(':__cs0' => $cid));
	if(!$rows)
		exit('{"code":-1,"msg":"分类不存在"}');
	$name=$_POST['name'];
	if($name==null)
		exit('{"code":-1,"msg":"分类名不能为空"}');
	if($DB->exec("update shua_class set name=:__cs0 where cid=:__cs1",array(':__cs0' => $name,':__cs1' => $cid))!==false)
		exit('{"code":0,"msg":"修改分类成功！"}');
	else
		exit('{"code":-1,"msg":"修改分类失败！'.$DB->error().'"}');
break;
case 'delClass':	adminpermission('shop', 2);
	$cid=intval($_GET['cid']);
	// 检查是否有子分类
	$subClasses = $DB->getColumn("select count(*) from shua_class where pid=:__cs0",array(':__cs0' => $cid));
	if($subClasses > 0){
		exit('{"code":-1,"msg":"请先删除该分类下的所有子分类"}');
	}
	// 删除分类下的所有商品
	$DB->exec("DELETE FROM shua_tools WHERE cid=:__cs0",array(':__cs0' => $cid));
	// 删除分类
	$sql="DELETE FROM shua_class WHERE cid='$cid'";
	if($DB->exec($sql)!==false)
		exit('{"code":0,"msg":"删除分类成功！"}');
	else
		exit('{"code":-1,"msg":"删除分类失败！'.$DB->error().'"}');
break;
case 'editClassAll':	adminpermission('shop', 2);
	foreach($_POST['name'] as $cid=>$name){
		if(isset($_POST['sort'][$cid]) && $_POST['sort'][$cid]>0){
			$sort = intval($_POST['sort'][$cid]);
			$DB->exec("update shua_class set name=:__cs0,sort=:__cs1 where cid=:__cs2",array(':__cs0' => $name,':__cs1' => $sort,':__cs2' => $cid));
		}else{
			$DB->exec("update shua_class set name=:__cs0 where cid=:__cs1",array(':__cs0' => $name,':__cs1' => $cid));
		}
	}
	exit('{"code":0,"msg":"修改分类成功！"}');
break;
case 'editClassImages':	adminpermission('shop', 2);
	foreach($_POST['img'] as $k=>$v){
		$DB->exec("update shua_class set shopimg=:__cs0 where cid=:__cs1",array(':__cs0' => $v,':__cs1' => $k));
	}
	exit('{"code":0,"msg":"修改分类成功！"}');
break;
case 'getClassImage':	$cid=intval($_GET['cid']);
	$rows=$DB->getRow("select shopimg from shua_tools where cid=:__cs0 and shopimg is not null limit 1",array(':__cs0' => $cid));
	if(!$rows)
		exit('{"code":-1,"msg":"分类不存在"}');
	exit('{"code":0,"msg":"succ","url":"'.$rows['shopimg'].'"}');
break;

case 'setBlock':	adminpermission('shop', 2);
	$cid=intval($_POST['cid']);
	$data=trim($_POST['data']);
	if($DB->exec("update shua_class set block=:__cs0 where cid=:__cs1",array(':__cs0' => $data,':__cs1' => $cid))!==false)
		exit('{"code":0,"msg":"设置成功"}');
	else
		exit('{"code":-1,"msg":"设置失败！'.$DB->error().'"}');
break;
case 'getBlock':	$cid=intval($_POST['cid']);
	$rows=$DB->getRow("select * from shua_class where cid=:__cs0 limit 1",array(':__cs0' => $cid));
	if(!$rows)
		exit('{"code":-1,"msg":"当前分类不存在！"}');
	$result=array("code"=>0,"msg"=>"succ","data"=>$rows['block']);
	exit(json_encode($result));
break;
case 'setBlockPay':	adminpermission('shop', 2);
	$cid=intval($_POST['cid']);
	$paytype=implode(',',$_POST['paytype']);
	if($DB->exec("update shua_class set blockpay=:__cs0 where cid=:__cs1",array(':__cs0' => $paytype,':__cs1' => $cid))!==false)
		exit('{"code":0,"msg":"设置成功"}');
	else
		exit('{"code":-1,"msg":"设置失败！'.$DB->error().'"}');
break;
case 'getBlockPay':	$cid=intval($_POST['cid']);
	$rows=$DB->getRow("select * from shua_class where cid=:__cs0 limit 1",array(':__cs0' => $cid));
	if(!$rows)
		exit('{"code":-1,"msg":"当前分类不存在！"}');
	$result=array("code"=>0,"msg"=>"succ","data"=>explode(',',$rows['blockpay']));
	exit(json_encode($result));
break;
case 'setClass': //分类上下架
	adminpermission('shop', 2);
	$cid=intval($_GET['cid']);
	$active=intval($_GET['active']);
	$DB->exec("update shua_class set active=:__cs0 where cid=:__cs1",array(':__cs0' => $active,':__cs1' => $cid));
	exit('{"code":0,"msg":"succ"}');
break;
case 'setClassSort': //排序操作
	adminpermission('shop', 2);
	$cid=intval($_GET['cid']);
	$sort=intval($_GET['sort']);
	if(setClassSort($cid,$sort)){
		exit('{"code":0,"msg":"succ"}');
	}else{
		exit('{"code":-1,"msg":"失败"}');
	}
break;
case 'setDiscount': //设置商品分类折扣
	adminpermission('shop', 2);
	$cid=intval($_POST['cid']);
	$discount=trim($_POST['discount']);
	if($discount==''){
		$DB->exec("update shua_class set discount=100 where cid=:__cs0",array(':__cs0' => $cid));
	}else{
		$discount=round($discount);
		$DB->exec("update shua_class set discount=:__cs0 where cid=:__cs1",array(':__cs0' => $discount,':__cs1' => $cid));
	}
	exit('{"code":0,"msg":"设置折扣成功"}');
break;
case 'batchOperation': //批量操作分类
	adminpermission('shop', 2);
	$aid=intval($_POST['aid']);
	$checkbox=$_POST['checkbox'];
	$i=0;
	foreach($checkbox as $cid){
		$cid=intval($cid);
		if($aid==1){
			$DB->exec("update shua_class set active=1 where cid=:cid limit 1", array(':cid' => $cid));
		}elseif($aid==2){
			$DB->exec("update shua_class set active=0 where cid=:cid limit 1", array(':cid' => $cid));
		}elseif($aid==3){
			$DB->exec("DELETE FROM shua_class WHERE cid=:cid limit 1", array(':cid' => $cid));
			$DB->exec("DELETE FROM shua_tools WHERE cid=:cid", array(':cid' => $cid));
		}
		$i++;
	}
	exit('{"code":0,"msg":"成功改变'.$i.'个分类"}');
break;

// 设置二级分类提示语
case 'setNotice':
	adminpermission('shop', 2);
	$cid=intval($_POST['cid']);
	$notice=trim($_POST['notice']);
	// 防止XSS攻击，对提示语进行转义
	$notice=htmlspecialchars($notice, ENT_QUOTES, 'UTF-8');
	if($DB->exec("update shua_class set notice=:__cs0 where cid=:__cs1",array(':__cs0' => $notice,':__cs1' => $cid))!==false)
		exit('{"code":0,"msg":"设置提示语成功！"}');
	else
		exit('{"code":-1,"msg":"设置失败！'.$DB->error().'"}');
break;

// 获取二级分类提示语
case 'getNotice':
	$cid=intval($_POST['cid']);
	$rows=$DB->getRow("select notice from shua_class where cid=:__cs0 limit 1",array(':__cs0' => $cid));
	if(!$rows)
		exit('{"code":-1,"msg":"当前分类不存在！"}');
	$result=array("code"=>0,"msg"=>"succ","data"=>$rows['notice']);
	exit(json_encode($result));
break;

default:
	exit('{"code":-4,"msg":"No Act"}');
break;
}