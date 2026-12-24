<?php


include("../includes/common.php");
if($islogin==1){}else exit("<script language='javascript'>window.location.href='./login.php';</script>");
$act=isset($_GET['act'])?daddslashes($_GET['act']):null;
@header('Content-Type: application/json; charset=UTF-8');
if(!checkRefererHost())exit('{"code":403}');
@set_time_limit(0);
switch($act){
case 'upInputTitle':	
	$id=$_POST['shequ'];
	$keyword=$_POST['keyword'];
	$title=$_POST['title'];
	$ret = $DB->exec("UPDATE pre_tools SET `input` = :__cs0 WHERE shequ=:__cs1 AND `desc` LIKE :__cs2",array(':__cs0' => $title,':__cs1' => $id,':__cs2' => '%'. $keyword.'%'));
	exit('{"code":1,"msg":"替换了 '.$ret.' 个"}');
break;	
case 'downloaddescimg':	
	$id=$_POST['shequ'];
	$sum=isset($_POST['sum'])?daddslashes($_POST['sum']):1;
	$kw = 'src="http';
	$ok=0;
    $no=0;
	
	$re=$DB->query("SELECT * FROM `pre_tools` WHERE shequ=:id AND `desc` like :kw limit :sum", [':id'=>$id, ':kw'=>'%'. $kw.'%', ':sum'=>$sum]);
	while($res = $re->fetch()){
		preg_match_all ('/src="(.*)"/U', $res['desc'], $pat_array);
		$img1 =array();
		$img2 =array();
		foreach ($pat_array[1] as $i => $value) {
			$file_name = 'assets/img/Product/shop_tid_'.$res['tid'].'_desc'.$i.'.png';
		    $file_name2 = '../'.$file_name;
		    $ret = file_download($value,$file_name2);
		    if($ret){
			    $img1[] = $value;
			    $img2[] = $file_name;
		    }
		}
		if(count($img1) == 0){
			$no++;
			continue;
		}
		$desc = str_replace($img1,$img2,$res['desc']);
		$sql="update pre_tools set `desc`=:desc WHERE tid='{$res['tid']}'";
		$data=[':desc'=>$desc];
		if($DB->exec($sql,$data)){
			$ok++;
		}else{
			$no++;
		}
	}
	exit('{"code":1,"msg":"成功 '.$ok.' 个，失败 '.$no.' 个"}');
break;	
case 'downloadimg':
	$id=$_POST['shequ'];
	$sum=isset($_POST['sum'])?daddslashes($_POST['sum']):1;
    $ok=0;
    $no=0;
    $is = true;
    $i=0;
    do{
    	
	$row=$DB->getRow("SELECT * FROM pre_tools WHERE shequ=:id AND `shopimg` like :pattern limit 1", [':id'=>$id, ':pattern'=>'%http%']);
    	if($row){
    		
		$re=$DB->query("SELECT * FROM pre_tools WHERE shequ=:id AND shopimg=:shopimg", [':id'=>$id, ':shopimg'=>$row['shopimg']]);
    		$tidArr =array();
    		while($res = $re->fetch()){   			
				$tidArr[] = $res['tid'];
    		}
	    	$file_name = 'assets/img/Product/shop_tid_'.$row['tid'].'_shequ_'.$id.'.png';
		    $file_name2 = '../'.$file_name;
		    $ret = file_download($row['shopimg'],$file_name2);
		    if($ret){
		    	$DB->exec("update pre_tools set `shopimg`='{$file_name}' WHERE tid in(".implode(',',$tidArr).")");
		    	$ok++;
		    }else{
		    	
		    	$no++;
		    }    		
		    if($i>$sum){
		    	break;
		    }
		    $i++;
    	}else{
    		$is = false;
    	}

    }while($is);
	exit('{"code":1,"msg":"成功 '.$ok.' 个，失败 '.$no.' 个"}');
break;
case 'downloadimg2':
	$id=$_POST['shequ'];
	$sum=isset($_POST['sum'])?daddslashes($_POST['sum']):1;
    $ok=0;
    $no=0;
    $i=0;
	
	$re=$DB->query("SELECT * FROM pre_tools WHERE shequ=:id AND `shopimg` like :pattern", [':id'=>$id, ':pattern'=>'%http%']);
	while($res = $re->fetch()){   
		if(stripos($res['shopimg'].']','?is=xbc')){continue;}

		
	$re2=$DB->query("SELECT * FROM pre_tools WHERE shequ=:id AND shopimg=:shopimg", [':id'=>$id, ':shopimg'=>$res['shopimg']]);
		$tidArr =array();
		while($res2 = $re2->fetch()){   			
			$tidArr[] = $res2['tid'];
		}
		if(count($tidArr)==0){continue;}
    	$file_name = 'assets/img/Product/shop_tid_'.$res['tid'].'_shequ_'.$id.'.png';
	    $file_name2 = '../'.$file_name;
	    $ret = file_download($res['shopimg'],$file_name2);
	    if($ret){
	    	$DB->exec("update pre_tools set `shopimg`='{$file_name}' WHERE tid in(".implode(',',$tidArr).")");
	    	$ok++;
	    }else{
	    	$DB->exec("update pre_tools set `shopimg`='{$res['shopimg']}?is=xbc' WHERE tid in(".implode(',',$tidArr).")");
	    	$no++;
	    }    		
	    if($i>$sum){
	    	break;
	    }
	    $i++;
	}

	exit('{"code":1,"msg":"成功 '.$ok.' 个，失败 '.$no.' 个"}');
break;
case 'batchUpDesc':	
	$shequ = daddslashes($_POST['shequ']);
	
	if($DB->getColumn("SELECT count(*) FROM `pre_tools` WHERE shequ=:shequ", [':shequ'=>$shequ]) == 0){
		exit('{"code":-1,"msg":"该社区没有商品"}');
	}
	
	$row=$DB->getRow("SELECT * FROM `pre_shequ` WHERE type='daishua' AND id=:shequ LIMIT 1", [':shequ'=>$shequ]);
	if($row){
        $url = ($row['protocol']==1?'https://':'http://') . $row['url'];
        $post = 'user='.$row['username'].'&pass='.$row['password'];
        $list = json_decode(get_curl($url.'/api_tool/api/api.php?act=getGoodsDesc', $post),true);
		if($list['code'] == 1){
			$update_success=0;
			foreach ($list['data'] as $value) {
				if(stripos($value['desc'],'src="assets/')){
					$desc = str_replace('src="assets','src="'.$url.'/assets',$value['desc']);
				}else{
					$desc = $value['desc'];
				}
				
						$sql = "UPDATE `pre_tools` SET `desc`=:desc WHERE shequ=:shequ AND `goods_id`=:goods_id";
						$data = [':desc'=>$desc, ':shequ'=>$shequ, ':goods_id'=>$value['tid']];
				$DB->exec($sql, $data);
			$update_success++;
			}	
			$result=['code'=>1, 'msg'=>$DB->error().'成功更新'.$update_success.'个商品'];
			exit(json_encode($result));
		}else{
			exit('{"code":-1,"msg":"获取社区商品失败"}');
		}
	}else{
		exit('{"code":-1,"msg":"社区不存"}');
	}
break;
case 'batchAddGoods_ds2':	
    $shequ = daddslashes($_POST['shequ']);
    $prid = daddslashes($_POST['prid']);
    $row=$DB->getRow("SELECT * FROM `pre_shequ` WHERE type='daishua' AND id=:__cs0 LIMIT 1",array(':__cs0' => $shequ));
    if($row){
        $url = ($row['protocol']==1?'https://':'http://') . $row['url'];
        $post = 'user='.$row['username'].'&pass='.$row['password'];
        $list = json_decode(get_curl($url.'/api_tool/api/api.php?act=getGoodsLiti', $post),true);
        $add_success=0;
        $add_class_one=0;
        $add_class=0;
        if($list['code'] == 1){
        	$tidArr =array();
			
						$re=$DB->query("SELECT tid,goods_id FROM pre_tools WHERE shequ=:shequ_id", [':shequ_id'=>$row['id']]);
			while($res = $re->fetch()){   			
				$tidArr[] = $res['goods_id'];
			}
			$class_sort = $DB->getRow("SELECT sort FROM `pre_class` order by sort desc limit 1");
			$class_sort = $class_sort['sort'] + 1;

			$tools_sort = $DB->getRow("SELECT sort FROM `pre_tools` order by sort desc limit 1");
			$tools_sort = $tools_sort['sort'] + 1;

			$is=$DB->getRow("select*from information_schema.tableS where table_name = 'shua_class_one'");
			$values = array();
			$valueBinds = array();
			if($is){
				$class_one_sort = $DB->getRow("SELECT sort FROM `pre_class_one` order by sort desc limit 1");
				$class_one_sort = $class_one_sort['sort'] + 1;
	        	foreach ($list['data'] as $one) {
	        		
	        		
								$class_one_row = $DB->getRow("SELECT * FROM pre_class_one WHERE `name` = :name limit 1", [':name'=>$one['one_name']]);
	        		if($class_one_row){
	        			$oneid=$class_one_row['cid'];
	        		}else{
		        		
	      				if(stripos('['.$one['shopimg'],'assets/img/')){
	      					$shopimg = $url.'/'.$one['shopimg'];
	      				}else{
	      					$shopimg = $one['shopimg'];
	      				}
						
						$sql="INSERT INTO `pre_class_one` (`sort`,`name`,`active`,`shopimg`) VALUES (:sort,:name,:active,:shopimg)";
						$DB->exec($sql, array(':sort'=>$class_one_sort, ':name'=>$one['one_name'], ':active'=>1, ':shopimg'=>$shopimg));
						$oneid=$DB->lastInsertId();	  
						$add_class_one++;      			
	        		}
					$class_one_sort++;
	        		foreach ($one['two'] as $two) {

	        			
										$class_row = $DB->getRow("SELECT * FROM pre_class WHERE `name` = :name limit 1", [':name'=>$two['two_name']]);
	        			if($class_row){
	        				$cid=$class_row['cid'];
	        			}else{
			 				
		      				if(stripos('['.$two['shopimg'],'assets/img/')){
		      					$shopimg = $url.'/'.$two['shopimg'];
		      				}else{
		      					$shopimg = $two['shopimg'];
		      				}						
							
							$sql="INSERT INTO `pre_class` (`sort`,`name`,`active`,`shopimg`,`oneid`) VALUES (:sort,:name,:active,:shopimg,:oneid)";
							$DB->exec($sql, array(':sort'=>$class_sort, ':name'=>$two['two_name'], ':active'=>1, ':shopimg'=>$shopimg, ':oneid'=>$oneid));
							$cid=$DB->lastInsertId();
							$add_class++;
	        			}
						$class_sort++;
	          			foreach ($two['data'] as $v) {
							if(in_array($v['tid'],$tidArr))continue;
	          				if(stripos('['.$v['shopimg'],'assets/img/')){
	          					$shopimg = $url.'/'.$v['shopimg'];
	          				}else{
	          					$shopimg = $v['shopimg'];
	          				}
							
							
							$__fields = array($tools_sort,$cid,$v['name'],$v['price'],'0','0',$prid,'',$v['input'],$v['inputs'],'',$v['alert'],$shopimg,$v['value'],'2','',$row['id'],$v['tid'],($v['isfaka']?'1':'0'),'',$v['repeat'],$v['multi'],$v['min'],$v['max'],$v['validate'],$v['valiserv'],$v['close'],$v['active'],$date);
							$__ph = array();
							$__seq = count($valueBinds);
							foreach($__fields as $__k => $__val){
								$__key = ':bv' . $__seq . '_' . $__k;
								$__ph[] = $__key;
								$valueBinds[$__key] = $__val;
							}
							$values[] = '(' . implode(',', $__ph) . ')';
							$tools_sort++;
							$add_success++;
	        			}
	        		}
	        	}

			}else{
	        	foreach ($list['data'] as $one) {
	        		foreach ($one['two'] as $two) {
	        			
	        			$class_row = $DB->getRow("SELECT * FROM pre_class WHERE `name` = :name limit 1", array(':name'=>$two['two_name']));
	        			if($class_row){
	        				$cid=$class_row['cid'];
	        			}else{
			 				
		      				if(stripos('['.$two['shopimg'],'assets/img/')){
		      					$shopimg = $url.'/'.$two['shopimg'];
		      				}else{
		      					$shopimg = $two['shopimg'];
		      				}						
							
							$sql="INSERT INTO `pre_class` (`sort`,`name`,`active`,`shopimg`) VALUES (:sort,:name,:active,:shopimg)";
							$DB->exec($sql, array(':sort'=>$class_sort, ':name'=>$two['two_name'], ':active'=>1, ':shopimg'=>$shopimg));
							$cid=$DB->lastInsertId();
							$add_class++;	        				
	        			}
						$class_sort++;
	          			foreach ($two['data'] as $v) {
	          				if(in_array($v['tid'],$tidArr))continue;
	          				if(stripos('['.$v['shopimg'],'assets/img/')){
	          					$shopimg = $url.'/'.$v['shopimg'];
	          				}else{
	          					$shopimg = $v['shopimg'];
	          				}
							
							
							$__fields = array($tools_sort,$cid,$v['name'],$v['price'],'0','0',$prid,'',$v['input'],$v['inputs'],'',$v['alert'],$shopimg,$v['min'],'2','',$row['id'],$v['tid'],($v['isfaka']?'1':'0'),'',$v['repeat'],$v['multi'],'1',$v['max'],$v['validate'],$v['valiserv'],$v['close'],$v['active'],$date);
							$__ph = array();
							$__seq = count($valueBinds);
							foreach($__fields as $__k => $__val){
								$__key = ':bv' . $__seq . '_' . $__k;
								$__ph[] = $__key;
								$valueBinds[$__key] = $__val;
							}
							$values[] = '(' . implode(',', $__ph) . ')';
							$tools_sort++;
							$add_success++;
	        			}
	        		}
	        	}
			}
			if(count($values)==0){
	        	$add_success=0;
			}else{
	        	$sql="INSERT INTO `pre_tools` (`sort`,`cid`,`name`,`price`,`cost`,`cost2`,`prid`,`prices`,`input`,`inputs`,`desc`,`alert`,`shopimg`,`value`,`is_curl`,`curl`,`shequ`,`goods_id`,`goods_type`,`goods_param`,`repeat`,`multi`,`min`,`max`,`validate`,`valiserv`,`close`,`active`,`addtime`) VALUES ".implode(',',$values);
	        	$DB->exec($sql, $valueBinds);
	        	
	        	foreach ($list['data'] as $one) {
	        		foreach ($one['two'] as $two) {
	        			foreach ($two['data'] as $v) {
	        				if(in_array($v['tid'],$tidArr))continue;
	        				$content = "商品上架：{$v['name']}";
	        				$DB->exec("INSERT INTO `pre_toollogs` (`content`,`date`,`addtime`,`active`) VALUES (:content, CURDATE(), NOW(), 1)", array(':content' => $content));
	        			}
	        		}
	        	}
			}
			$result=['code'=>1, 'msg'=>$DB->error().'成功添加'.$add_success.'个商品'];
			exit(json_encode($result));
        }else{
        	exit('{"code":-1,"msg":"获取社区失败"}');
    	}

    }else{
        exit('{"code":-1,"msg":"社区不存"}');
    }
break;
case 'batchAddGoods_ds':	
    $shequ = daddslashes($_POST['shequ']);
    $prid = daddslashes($_POST['prid']);
    $row=$DB->getRow("SELECT * FROM `pre_shequ` WHERE type='daishua' AND id=:__cs0 LIMIT 1",array(':__cs0' => $shequ));
    if($row){
        $url = ($row['protocol']==1?'https://':'http://') . $row['url'];
        $post = 'user='.$row['username'].'&pass='.$row['password'];
        $list = json_decode(get_curl($url.'/api_tool/api/api.php?act=getGoodsLiti', $post),true);
        $add_success=0;
        if($list['code'] == 1){

			$class_sort = $DB->getRow("SELECT sort FROM `pre_class` order by sort desc limit 1");
			$class_sort = $class_sort['sort'] + 1;

			$tools_sort = $DB->getRow("SELECT sort FROM `pre_tools` order by sort desc limit 1");
			$tools_sort = $tools_sort['sort'] + 1;

			$is=$DB->getRow("select*from information_schema.tableS where table_name = 'shua_class_one'");
			$values = array();
			$valueBinds = array();
			if($is){
				$class_one_sort = $DB->getRow("SELECT sort FROM `pre_class_one` order by sort desc limit 1");
				$class_one_sort = $class_one_sort['sort'] + 1;
	        	foreach ($list['data'] as $one) {
	        		
      				if(stripos('['.$one['shopimg'],'assets/img/')){
      					$shopimg = $url.'/'.$one['shopimg'];
      				}else{
      					$shopimg = $one['shopimg'];
      				}
					
					$sql="INSERT INTO `pre_class_one` (`sort`,`name`,`active`,`shopimg`) VALUES (:sort,:name,:active,:shopimg)";
					$DB->exec($sql, array(':sort'=>$class_one_sort, ':name'=>$one['one_name'], ':active'=>1, ':shopimg'=>$shopimg));
					$oneid=$DB->lastInsertId();
					$class_one_sort++;
	        		foreach ($one['two'] as $two) {

		 				
	      				if(stripos('['.$two['shopimg'],'assets/img/')){
	      					$shopimg = $url.'/'.$two['shopimg'];
	      				}else{
	      					$shopimg = $two['shopimg'];
	      				}						
						
						$sql="INSERT INTO `pre_class` (`sort`,`name`,`active`,`shopimg`,`oneid`) VALUES (:sort,:name,:active,:shopimg,:oneid)";
						$DB->exec($sql, array(':sort'=>$class_sort, ':name'=>$two['two_name'], ':active'=>1, ':shopimg'=>$shopimg, ':oneid'=>$oneid));
						$cid=$DB->lastInsertId();
						$class_sort++;
	          			foreach ($two['data'] as $v) {
	          				if(stripos('['.$v['shopimg'],'assets/img/')){
	          					$shopimg = $url.'/'.$v['shopimg'];
	          				}else{
	          					$shopimg = $v['shopimg'];
	          				}
							
							
							$__fields = array($tools_sort,$cid,$v['name'],$v['price'],'0','0',$prid,'',$v['input'],$v['inputs'],'',$v['alert'],$shopimg,$v['value'],'2','',$row['id'],$v['tid'],($v['isfaka']?'1':'0'),'',$v['repeat'],$v['multi'],$v['min'],$v['max'],$v['validate'],$v['valiserv'],$v['close'],$v['active'],$date);
							$__ph = array();
							$__seq = count($valueBinds);
							foreach($__fields as $__k => $__val){
								$__key = ':bv' . $__seq . '_' . $__k;
								$__ph[] = $__key;
								$valueBinds[$__key] = $__val;
							}
							$values[] = '(' . implode(',', $__ph) . ')';
							$tools_sort++;
							$add_success++;
	        			}
	        		}
	        	}

			}else{
	        	foreach ($list['data'] as $one) {
	        		foreach ($one['two'] as $two) {
		 				
	      				if(stripos('['.$two['shopimg'],'assets/img/')){
	      					$shopimg = $url.'/'.$two['shopimg'];
	      				}else{
	      					$shopimg = $two['shopimg'];
	      				}						
						
						$sql="INSERT INTO `pre_class` (`sort`,`name`,`active`,`shopimg`) VALUES (:sort,:name,:active,:shopimg)";
						$DB->exec($sql, array(':sort'=>$class_sort, ':name'=>$two['two_name'], ':active'=>1, ':shopimg'=>$shopimg));
						$cid=$DB->lastInsertId();
						$class_sort++;
	          			foreach ($two['data'] as $v) {
	          				if(stripos('['.$v['shopimg'],'assets/img/')){
	          					$shopimg = $url.'/'.$v['shopimg'];
	          				}else{
	          					$shopimg = $v['shopimg'];
	          				}
							
							
							$__fields = array($tools_sort,$cid,$v['name'],$v['price'],'0','0',$prid,'',$v['input'],$v['inputs'],'',$v['alert'],$shopimg,$v['min'],'2','',$row['id'],$v['tid'],($v['isfaka']?'1':'0'),'',$v['repeat'],$v['multi'],'1',$v['max'],$v['validate'],$v['valiserv'],$v['close'],$v['active'],$date);
							$__ph = array();
							$__seq = count($valueBinds);
							foreach($__fields as $__k => $__val){
								$__key = ':bv' . $__seq . '_' . $__k;
								$__ph[] = $__key;
								$valueBinds[$__key] = $__val;
							}
							$values[] = '(' . implode(',', $__ph) . ')';
							$tools_sort++;
							$add_success++;
	        			}
	        		}
	        	}
			}

        	$sql="INSERT INTO `pre_tools` (`sort`,`cid`,`name`,`price`,`cost`,`cost2`,`prid`,`prices`,`input`,`inputs`,`desc`,`alert`,`shopimg`,`value`,`is_curl`,`curl`,`shequ`,`goods_id`,`goods_type`,`goods_param`,`repeat`,`multi`,`min`,`max`,`validate`,`valiserv`,`close`,`active`,`addtime`) VALUES ".implode(',',$values);
        	$DB->exec($sql);
        	
        	foreach ($list['data'] as $one) {
        		foreach ($one['two'] as $two) {
        			foreach ($two['data'] as $v) {
        				$content = "商品上架：{$v['name']}";
        				$DB->exec("INSERT INTO `pre_toollogs` (`content`,`date`,`addtime`,`active`) VALUES (:content, CURDATE(), NOW(), 1)", array(':content' => $content));
        			}
        		}
        	}
			$result=['code'=>1, 'msg'=>$DB->error().'成功添加'.$add_success.'个商品'];
			exit(json_encode($result));
        }else{
        	exit('{"code":-1,"msg":"获取社区失败"}');
    	}

    }else{
        exit('{"code":-1,"msg":"社区不存"}');
    }
break;
case 'getdswgoods': 
	$shequ=intval($_POST['shequ']);
    $re=$DB->query("SELECT * FROM `pre_tools` WHERE shequ=:__cs0",array(':__cs0' => $shequ));
    while($res = $re->fetch()){
    	if(strpos('['.$res['shopimg'],'http://') || strpos('['.$res['shopimg'],'https://')){
    		$data[] = array('tid' => $res['tid'] , 'cid' => $res['cid'], 'name' => $res['name'], 'shopimg' => $res['shopimg']);
    	}
    	
    }
    if(count($data)==0){
    	$result['code'] = -1;
    	$result['msg'] = '该社区的商品图，都在本地哦';
    }else{
    	$result['code'] = '0';
    }
    $result['data'] = $data;
	exit(json_encode($result));
break;	
case 'getGoodsList': 
	$shequ=intval($_POST['shequ']);
	$is=intval($_POST['is']);
	$goodscid=daddslashes($_POST['goodscid']);
	
	
	$category_ids = null;
	if(isset($_POST['category_id']) && !empty($_POST['category_id'])){
		$category_ids = explode(',', $_POST['category_id']);
		
		$category_ids = array_filter($category_ids, function($val){
			return is_numeric($val) && $val > 0;
		});
	}
	
	$row=$DB->getRow("select * from pre_shequ where id=:__cs0 limit 1",array(':__cs0' => $shequ));
	$url = ($row['protocol']==1?'https://':'http://') . $row['url'];
	$idArr = array();
	$idArr2 = array();
	if($is==1){
        $re=$DB->query("SELECT * FROM pre_tools WHERE shequ=:__cs0",array(':__cs0' => $row['id']));
        while($res = $re->fetch()){
            $idArr[$res['goods_id']] = $res['goods_id'];
        }
	}

	if($row['type'] == 'jiuwu'){
		$list = get_jiuwu_goods_list($url,$row['username'],$row['password'],$idArr,$category_ids);
	}elseif($row['type'] == 'yile'){
		$list = get_yile_goods_list($url,$row['username'],$row['password'],$idArr,$category_ids);
	}elseif($row['type'] == 'zhike'){
		$list = third_call($row['type'], $row, 'goods_list');
	}elseif($row['type'] == 'shangzhanwl'){
		
		if($category_ids !== null && is_array($category_ids) && count($category_ids) > 0){
			$list = goods_list_shangzhanwl_cate($url, $row['username'], $row['password'], $category_ids, $idArr);
		}elseif($goodscid == '全部'){
			$list = goods_list_shangzhanwl_cate($url, $row['username'], $row['password'], null, $idArr);
		}elseif($goodscid != ''){
			$list = goods_list_shangzhanwl_cate($url, $row['username'], $row['password'], array($goodscid), $idArr);
		}else{
			$list = goods_list_shangzhanwl_cate($url, $row['username'], $row['password'], null, $idArr);
		}
	}elseif($row['type'] == 'yiciyuan'){
		
		if($category_ids !== null && is_array($category_ids) && count($category_ids) > 0){
			$list = third_call($row['type'], $row, 'goods_list', [$category_ids]);
		}elseif($goodscid != ''){
			$list = third_call($row['type'], $row, 'goods_list', [[$goodscid]]);
		}else{
			$list = third_call($row['type'], $row, 'goods_list');
		}
		
		if(is_array($list) && $is == 1){
			$list = array_filter($list, function($goods) use ($idArr){
				return !isset($idArr[$goods['id']]);
			});
			$list = array_values($list);
		}
	}else{
		
		
		$getInfo = \lib\Plugin::getConfig("third_" . $row['type']);
		
		
		if(isset($getInfo['batchgoods']) && $getInfo['batchgoods'] == true){
			
			if($category_ids !== null && is_array($category_ids) && count($category_ids) > 0){
				$list = array();
				foreach($category_ids as $cid){
					$goods_list = third_call($row['type'], $row, 'goods_list_by_cid', [$cid]);
					if(is_array($goods_list)){
						foreach($goods_list as $goods){
							
							if($is == 1 && isset($idArr[$goods['tid']])){
								continue;
							}
							$list[] = $goods;
						}
					}
				}
			}else{
				
				$list = third_call($row['type'], $row, 'batch_goods_list');
				if(is_array($list) && $is == 1){
					
					$list = array_filter($list, function($goods) use ($idArr){
						return !isset($idArr[$goods['tid']]);
					});
					$list = array_values($list);
				}
			}
		}else{
			exit('{"code":-1,"msg":"该对接系统不支持批量对接"}');
		}
	}

	if($list === false) exit('{"code":-1,"msg":"请直接在参数名处填写下单页面地址"}');
	if(!is_array($list))$result=array('code'=>-1,'msg'=>$list);
	else $result=array('code'=>0,'msg'=>'succ','type'=>$row['type'],'data'=>$list);
	exit(json_encode($result));

break;
case 'getGoodsParam': 
	$shequ=intval($_POST['shequ']);
	$count=intval($_POST['count']);
	if($count==1000){
		$sql = '';
	}else{
		$sql = ' limit '.$count;
	}

	$row=$DB->getRow("SELECT * FROM pre_shequ WHERE id=:__cs0 limit 1",array(':__cs0' => $shequ));
	if($row['type'] =='zhike'){
		$tools=$DB->getRow("SELECT * FROM pre_tools WHERE shequ=:__cs0 and goods_id='694319649' limit 1",array(':__cs0' => $row['id']));
	}else{
		$tools=$DB->getRow("SELECT * FROM pre_tools WHERE shequ=:__cs0 and goods_param='694319649' limit 1",array(':__cs0' => $row['id']));
	}

	if($tools){
		$url = ($row['protocol']==1?'https://':'http://') . $row['url'];
		if($row['type'] == 'jiuwu'){
			$cookie = null;
			$get = get_curl($url.'/index.php?m=Home&c=User&a=login', 'username='.urlencode($row['username']).'&username_password='.urlencode($row['password']), 0, 0, 1);
			if (strpos($get, "登录成功")) {
				if (preg_match_all('/Set-Cookie:\s?([A-Za-z0-9\_=\|]+);/is', $get, $arr2)) {
					foreach ($arr2['1'] as $item) {
						$cookie .= $item . ';';
					}
					$cookie = base64_encode($cookie);
				}else{
					exit('{"code":-1,"msg":"玖伍社区登录失败"}');
				}
				$re=$DB->query("SELECT * FROM `pre_tools` WHERE shequ=:__cs0 and goods_param='694319649'{$sql}",array(':__cs0' => $row['id']));
			}
		
		}elseif($row['type'] =='zhike'){
			$re=$DB->query("SELECT * FROM `pre_tools` WHERE shequ=:__cs0 and goods_id='694319649'{$sql}",array(':__cs0' => $row['id']));
		}else{
			$re=$DB->query("SELECT * FROM `pre_tools` WHERE shequ=:__cs0 and goods_param='694319649'{$sql}",array(':__cs0' => $row['id']));
		}

	}else{
		exit('{"code":-1,"msg":"没有商品需要同步的"}');
	}

	

	
	$issq=$DB->getRow("desc `shua_orders` `xbc_start_num`");
    $success = 0;
    $i = 0;
    $n = 0;
    $aaaaa = '';
    $bbbbb = '';
    while($res = $re->fetch()){

    	if($row['type'] == 'jiuwu'){
	    	$urls = $url.'/index.php?m=Home&c=Goods&a=detail&id='.$res['goods_id'];
	    	$param[] = array("url" => $urls ,"post" => "");
    	}elseif($row['type'] == 'zhike'){

    		$result = third_call($row['type'], $row, 'goods_info', [$res['goods_param']]);
    		$input = $result['input'];
    		$inputs = $result['inputs'];
			
			if($issq['Field'] == 'xbc_start_num'){
				
				$value = 1;
				$price = $result['price'];
			}else{
				$value = $result['unitnum'];
				$result['limit_min'] = '1';
				$price = $result['unitnum'] * $result['price'];
			}

			if($row['type'] == 'zhike'){
				$goods_param = $result['id'].'#'.$result['alias'];
			}else{
				$goods_param = '';
			}
	    	$close=$result['close']==0?'0':'1';
	    	$aaaaa .= 'id='.$result['gid'].'_'.$close;
    		if($result['code'] == 0){
    			$sql = "UPDATE `pre_tools` SET goods_id='0',shopimg=:gimage,price=:gprice,value=:gvalue,input=:ginput,inputs=:ginputs,goods_param=:gparam,min=:gmin,max=:gmax,close=:gclose,active='1',`desc`=:gdesc
    			WHERE shequ=:gsid AND tid=:gtid";
    			$desc = [
    				':gimage'=>(string)$result['image'], ':gprice'=>$price, ':gvalue'=>$value,
    				':ginput'=>(string)$input, ':ginputs'=>(string)$inputs, ':gparam'=>(string)$goods_param,
    				':gmin'=>(string)$result['min'], ':gmax'=>(string)$result['max'], ':gclose'=>$close,
    				':gdesc'=>(string)$result['desc'], ':gsid'=>$row['id'], ':gtid'=>$res['tid']
    			];
	    		$DB->exec($sql,$desc);
	    		$bbbbb .= 'id='.$result['gid'].'_'.$DB->error();
	    		$success++;
            }else{
            	$n++;
            }
    	}elseif($row['type'] == 'yile'){
    		$result = third_call($row['type'], $row, 'goods_info', [$res['goods_id']]);
    		$param = explode('|',$result['paramname']);
    		$inputs = '';
    		$input = '';
			for ($i=0; $i < count($param); $i++) { 
	    		if($i == 0){
	    			$input = $param[$i];
	    		}else{
	    			$inputs .= $param[$i].'|';
	    		}
	    	}
	    	$inputs = trim($inputs,'|');
			
			if($issq['Field'] == 'xbc_start_num'){
				
				$value = 1;
				$price = $result['price'];
			}else{
				$value = $result['limit_min'];
				$result['limit_min'] = '1';
				$price = $result['limit_min'] * $result['price'];
			}	    	
	    	$close=$result['close']==0?'0':'1';
	    	$aaaaa .= 'id='.$result['gid'].'_'.$close;
    		if($result['code'] == 0){
    			$sql = "UPDATE `pre_tools` SET shopimg=:gimage,price=:gprice,value=:gvalue,input=:ginput,inputs=:ginputs,goods_param='',min=:gmin,max=:gmax,close=:gclose,active='1',`desc`=:gdesc WHERE shequ=:gsid AND goods_id=:ggid AND goods_param='694319649'";
    			$desc = [
    				':gimage'=>(string)$result['image'], ':gprice'=>$price, ':gvalue'=>$value,
    				':ginput'=>(string)$input, ':ginputs'=>(string)$inputs,
    				':gmin'=>(string)$result['limit_min'], ':gmax'=>(string)$result['limit_max'], ':gclose'=>$close,
    				':gdesc'=>(string)$result['desc'], ':gsid'=>$row['id'], ':ggid'=>$result['gid']
    			];
	    		$DB->exec($sql,$desc);
	    		$bbbbb .= 'id='.$result['gid'].'_'.$DB->error();
	    		$success++;
            }else{
            	$n++;
            }
    	}elseif($row['type'] == 'shangzhanwl'){
    		$result = third_call($row['type'], $row, 'goods_info', [$res['goods_id']]);
    		if($result['code'] == 0){
				$close = $result['supply_state']==1?'0':'1';
				$goods_type = $result['type']==1?'1':'0';
    			$inputs = $result['inputs'] == ''?'':$result['inputs'];
    			$info = $result['recharge_url']==''?$result['info']:'卡密激活地址：'.$result['recharge_url'].'<br>'.$result['info'];
    			$sql = "UPDATE `pre_tools` SET shopimg=:gimage,price=:gprice,value='1',input=:ginput,inputs=:ginputs,goods_param='',min='1',max=:gmax,close=:gclose,active='1',goods_type=:ggtype,`desc`=:gdesc WHERE shequ=:gsid AND goods_id=:ggid AND goods_param='694319649'";
    			$desc = [
    				':gimage'=>(string)$result['img'], ':gprice'=>(string)$result['price'],
    				':ginput'=>(string)$result['input'], ':ginputs'=>(string)$inputs,
    				':gmax'=>(string)$result['quantity'], ':gclose'=>$close, ':ggtype'=>$goods_type,
    				':gdesc'=>(string)$info, ':gsid'=>$row['id'], ':ggid'=>$result['id']
    			];
	    		$DB->exec($sql,$desc);
	    		$success++;
            }else{
            	$n++;
            }

    	}else{
    		exit('{"code":-1,"msg":"该对接类型暂不支持此操作，请升级对应插件"}');
    	}
    	$i++;
    }

    
    if($row['type'] == 'jiuwu'){
	    $ret = duo_curl_jiuwu($param,$cookie,$shequ,'50000');
		exit('{"code":0,"msg":"'.$ret.'"}');
    }elseif ($row['type'] == 'yile') {
    	exit('{"code":0,"msg":"亿乐，本次获取'.$i.'个，成功 '.$success.' 个，失败 '.$n.' 个"}');
    }elseif ($row['type'] == 'zhike') {
    	exit('{"code":0,"msg":"直客，本次获取'.$i.'个，成功 '.$success.' 个，失败 '.$n.' 个"}');
    }elseif ($row['type'] == 'shangzhanwl') {
    	exit('{"code":0,"msg":"商战网，本次获取'.$i.'个，成功 '.$success.' 个，失败 '.$n.' 个"}');
    }else{
    	exit('{"code":-1,"msg":"该对接类型暂不支持此操作，请升级对应插件"}');
    }


break;	
case 'batchaddgoods':
	$shequ=isset($_POST['shequ'])?intval($_POST['shequ']):exit('{"code":-1,"msg":"no shequ"}');
	$mcid=isset($_POST['mcid'])?$_POST['mcid']:exit('{"code":-1,"msg":"no mcid"}');
	$parent_cid=isset($_POST['parent_cid'])?intval($_POST['parent_cid']):0;
	$prid=isset($_POST['prid'])?intval($_POST['prid']):exit('{"code":-1,"msg":"no prid"}');

	$num_arr = array();
	foreach($_POST['numlist'] as $res){
		$row = json_decode($res, true);
		$num_arr[$row['id']] = $row['value'];

	}
	if(count($_POST['list'])==0)exit('{"code":-1,"msg":"请至少选中一个商品"}');
	$row_shequ=$DB->getRow("SELECT * FROM pre_shequ WHERE id=:__cs0 limit 1",array(':__cs0' => $shequ));

	
	$issq=$DB->getRow("desc `shua_orders` `xbc_start_num`");
	$sort = $DB->getColumn("select sort from pre_tools order by sort desc limit 1");
	$i = 1;
	$msg = '';
	$add_success = 0;
	$update_success = 0;
	$new_category_count = 0;
	$category_map = array();
	
	foreach($_POST['list'] as $res){
		$row = json_decode($res, true);
		if(!$row || !$row['id'])continue;
		
		
		if($row_shequ['type'] == 'yile'){
			
			$url = ($row_shequ['protocol']==1?'https://':'http://') . $row_shequ['url'];
			$goods_id = $row['id'];
			
			
			$detail_url = 'http://' . $row_shequ['url'] . '/openapi/customer/Goods/Show';
			$detail_param = array('goods_id' => intval($goods_id));
			$detail_timestamp = time();
			$detail_token = sha1($row_shequ['username'] . $row_shequ['password'] . '/openapi/customer/Goods/Show' . $detail_timestamp);
			$detail_headers = array(
				'Appid: ' . $row_shequ['username'],
				'AppTimestamp: ' . $detail_timestamp,
				'AppToken: ' . $detail_token
			);
			$detail_ret = get_curl_with_headers_yile($detail_url, json_encode($detail_param), $detail_headers);
			if ($detail_ret = json_decode($detail_ret, true)) {
				if ($detail_ret['code'] === 0 && isset($detail_ret['data'])) {
					$detail = $detail_ret['data'];
					
					
					$price = isset($detail['price']) && is_numeric($detail['price']) ? floatval($detail['price']) : 0;
					
					
					$minnum = isset($detail['buy_min_limit']) && is_numeric($detail['buy_min_limit']) ? intval($detail['buy_min_limit']) : 1;
					$maxnum = isset($detail['buy_max_limit']) && is_numeric($detail['buy_max_limit']) ? intval($detail['buy_max_limit']) : 0;
					
					
					$shopimg = '';
					if(isset($detail['image_urls']) && is_array($detail['image_urls']) && count($detail['image_urls']) > 0){
						$shopimg = $detail['image_urls'][0];
					}elseif(isset($detail['thumb']) && !empty($detail['thumb'])){
						$shopimg = $detail['thumb'];
					}
					
					
					$input = '';
					$inputs = '';
					$desc = isset($detail['particulars']) ? $detail['particulars'] : '';
					$alert = isset($detail['alert']) ? $detail['alert'] : '';
					
					
					if(empty($alert)){
						$alert = isset($detail['notice']) ? $detail['notice'] : '';
					}
					if(empty($alert)){
						$alert = isset($detail['tip']) ? $detail['tip'] : '';
					}
					if(empty($alert)){
						$alert = isset($detail['hint']) ? $detail['hint'] : '';
					}
					if(empty($alert)){
						$alert = isset($detail['remark']) ? $detail['remark'] : '';
					}
					
					
					if(isset($detail['buy_params']) && is_array($detail['buy_params']) && count($detail['buy_params']) > 0){
						
						$input = isset($detail['buy_params'][0]['name']) ? $detail['buy_params'][0]['name'] : '';
						if(empty($input)){
							$input = isset($detail['buy_params'][0]['key']) ? $detail['buy_params'][0]['key'] : '';
						}
						
						
						if(count($detail['buy_params']) > 1){
							$input_names = array();
							foreach($detail['buy_params'] as $param){
								$param_name = isset($param['name']) ? $param['name'] : (isset($param['key']) ? $param['key'] : '');
								if(!empty($param_name)){
									$input_names[] = $param_name;
								}
							}
							$inputs = implode('|', $input_names);
						}
					}
					
					
					$row['price'] = $price;
					$row['minnum'] = $minnum;
					$row['maxnum'] = $maxnum;
					$row['shopimg'] = $shopimg;
					$row['input'] = $input;
					$row['inputs'] = $inputs;
					$row['desc'] = $desc;
					$row['alert'] = $alert;
				}
			}
		}elseif($row_shequ['type'] == 'jiuwu'){
			
			$url = ($row_shequ['protocol']==1?'https://':'http://') . $row_shequ['url'];
			$goods_info = get_jiuwu_goods_info($url, $row['id']);
			if(is_array($goods_info) && $goods_info['code'] == 0){
				
				$row = array_merge($row, $goods_info);
			}
		}elseif($row_shequ['type'] == 'zhike'){
			
			$goods_info = third_call($row_shequ['type'], $row_shequ, 'goods_info', [$row['id']]);
			if(is_array($goods_info)){
				
				$row = array_merge($row, $goods_info);
			}
		}elseif($row_shequ['type'] == 'shangzhanwl'){
			
			
		}elseif($row_shequ['type'] == 'yiciyuan'){
			
			$goods_info = third_call($row_shequ['type'], $row_shequ, 'goods_info', [$row['id']]);
			if(is_array($goods_info)){
				
				$row = array_merge($row, $goods_info);
			}
		}
		
		
		$current_mcid = $mcid;
		
		
		if($mcid=='new' && !empty($row['original_cname'])){
			$original_cname = $row['original_cname'];
			
			
			if(!isset($category_map[$original_cname])){
				
				
				$existing_cid = $DB->getColumn("SELECT cid FROM pre_class WHERE name=:name AND pid=:pid LIMIT 1", [':name'=>$original_cname, ':pid'=>$parent_cid]);
				
				if($existing_cid){
					
					$category_map[$original_cname] = $existing_cid;
				} else {
					
					$sort = $DB->getColumn("select sort from pre_class WHERE pid=:pid order by sort desc limit 1", [':pid'=>$parent_cid]);
					
					if($sort === null) {
						$sort = 0;
					}
					
					$new_sort = $sort + 1;
					$insert_sql = "INSERT INTO `pre_class` (`pid`, `name`, `sort`, `active`) VALUES (:pid, :name, :sort, 1)";
					$insert_data = [':pid'=>$parent_cid, ':name'=>$original_cname, ':sort'=>$new_sort];
					$DB->exec($insert_sql, $insert_data);
					
					
					$new_cid = $DB->lastInsertId();
					$category_map[$original_cname] = $new_cid;
					$new_category_count++;
				}
			}
			
			
			$current_mcid = $category_map[$original_cname];
		} elseif(!is_numeric($mcid)) {
			
			$current_mcid = 0;
		}
		
		
		if($issq['Field'] == 'xbc_start_num'){
			
			$value = 1;
		}else{
			$value = $num_arr[$row['id']];
		}
		
		
		if($row_shequ['type'] == 'zhike'){
			
			$cost_price = isset($row['price']) ? floatval($row['price']) : 0;
			
			
			$default_num = intval($row['value'] ?? $row['unitnum'] ?? $row['min'] ?? $row['limit_min'] ?? $row['minnum'] ?? 1);
			
			if($default_num < 1) {
				$default_num = 1;
			}
			
			if($default_num == 1 && floatval($cost_price) < 0.01) {
				$default_num = intval($row['min'] ?? $row['limit_min'] ?? $row['minnum'] ?? 100);
				if($default_num < 1) {
					$default_num = 100;
				}
			}
			
			$min_num = 1;
			
			if($default_num < $min_num) {
				$default_num = $min_num;
			}
			
			
			$price = $cost_price * $default_num;
			
			
			if($price < 0.01) {
				
				$adjustment_factor = ceil(0.01 / $price);
				
				$adjustment_factor = ceil($adjustment_factor / 10) * 10;
				
				$min_num = $min_num * $adjustment_factor;
				$default_num = $default_num * $adjustment_factor;
				
				$price = $cost_price * $default_num;
			}
			
			
			$row['price'] = $price;
			$row['minnum'] = $min_num;
			$value = $default_num;
		}else{
			
			if($issq['Field'] != 'xbc_start_num'){
				$row['price'] = round($value * $row['price'],2);
			}
		}

		$goods_param = '694319649';
		if($row_shequ['type'] == 'yile'){
			
			
			
			
			
			
			$value = 1;
		}elseif($row_shequ['type'] == 'zhike'){
			
			
			$row['type'] = 0;
			
			
			
			
			$goods_param = isset($row['goods_param']) ? $row['goods_param'] : $row['id'];
			
			
			
			
		}elseif($row_shequ['type'] == 'jiuwu'){

		}elseif($row_shequ['type'] == 'shangzhanwl'){
			
			
			
			
			
			$value = 1;
		}elseif($row_shequ['type'] == 'yiciyuan'){
			
			$value = 1;
		}else{
			exit('{"code":-1,"msg":"该对接类型暂不支持此操作，请改用标准批量对接或升级对应插件"}');
		}

		
		$existing_tool = $DB->getRow("SELECT * FROM pre_tools WHERE shequ=:shequ AND goods_id=:goods_id LIMIT 1", 
			[':shequ'=>$shequ, ':goods_id'=>$row['id']]);
		
		if($existing_tool){
			
			$sql = "UPDATE `pre_tools` SET `cid`=:cid, `sort`=:sort, `name`=:name, `price`=:price, `prid`=:prid, `value`=:value, `min`=:min, `max`=:max, `close`=:close, `input`=:input, `inputs`=:inputs, `desc`=:desc, `alert`=:alert, `shopimg`=:shopimg WHERE `tid`=:tid";
			
			$close = isset($row['close']) && $row['close'] == true ? 1 : 0;
			
			$input = isset($row['input']) ? $row['input'] : '';
			$inputs = isset($row['inputs']) ? $row['inputs'] : '';
			$desc = isset($row['desc']) ? $row['desc'] : '';
			$alert = isset($row['alert']) ? $row['alert'] : '';
			$shopimg = isset($row['shopimg']) ? $row['shopimg'] : '';
			$data = [':cid'=>$current_mcid, ':sort'=>$sort, ':name'=>$row['name'], ':price'=>$row['price'], ':prid'=>$prid, ':value'=>$value, ':min'=>$row['minnum'], ':max'=>$row['maxnum'], ':close'=>$close, ':input'=>$input, ':inputs'=>$inputs, ':desc'=>$desc, ':alert'=>$alert, ':shopimg'=>$shopimg, ':tid'=>$existing_tool['tid']];
			$DB->exec($sql, $data);
			$update_success++;
			
			$content = "商品上架：{$row['name']}";
			$DB->exec("INSERT INTO `pre_toollogs` (`content`,`date`,`addtime`,`active`) VALUES (:content, CURDATE(), NOW(), 1)", array(':content' => $content));
		} else {
			$sort++;
			$sql="INSERT INTO `pre_tools` (`cid`,`sort`,`name`,`price`,`cost`,`cost2`,`prid`,`prices`,`input`,`inputs`,`desc`,`alert`,`shopimg`,`value`,`is_curl`,`curl`,`shequ`,`goods_id`,`goods_type`,`goods_param`,`repeat`,`multi`,`min`,`max`,`validate`,`valiserv`,`close`,`active`,`addtime`) VALUES (:cid,:sort,:name,:price,:cost,:cost2,:prid,:prices,:input,:inputs,:desc,:alert,:shopimg,:value,:is_curl,:curl,:shequ,:goods_id,:goods_type,:goods_param,:repeat,:multi,:min,:max,:validate,:valiserv,:close,:active,NOW())";
			
			$close = isset($row['close']) && $row['close'] == true ? 1 : 0;
			
			$active = 1;
			
			$input = isset($row['input']) ? $row['input'] : '';
			$inputs = isset($row['inputs']) ? $row['inputs'] : '';
			$desc = isset($row['desc']) ? $row['desc'] : '';
			$alert = isset($row['alert']) ? $row['alert'] : '';
			$data = [':cid'=>$current_mcid, ':sort'=>$sort, ':name'=>$row['name'], ':price'=>$row['price'], ':cost'=>0, ':cost2'=>0, ':prid'=>$prid, ':prices'=>'', ':input'=>$input, ':inputs'=>$inputs, ':desc'=>$desc, ':alert'=>$alert, ':shopimg'=>$row['shopimg'], ':value'=>$value, ':is_curl'=>2, ':curl'=>null, ':shequ'=>$shequ, ':goods_id'=>$row['id'], ':goods_type'=>$row['type'], ':goods_param'=>$goods_param, ':repeat'=>1, ':multi'=>1, ':min'=>$row['minnum'], ':max'=>$row['maxnum'], ':validate'=>0, ':valiserv'=>null, ':close'=>$close, ':active'=>$active];
			$DB->exec($sql, $data);
			$add_success++;
			
			$content = "商品上架：{$row['name']}";
			$DB->exec("INSERT INTO `pre_toollogs` (`content`,`date`,`addtime`,`active`) VALUES (:content, CURDATE(), NOW(), 1)", array(':content' => $content));
		}
	}
	
	
	$msg = '成功添加'.$add_success.'个商品，更新'.$update_success.'个商品！';
	if($new_category_count > 0){
		if($parent_cid > 0) {
			$parent_name = $DB->getColumn("SELECT name FROM pre_class WHERE cid=:cid LIMIT 1", [':cid'=>$parent_cid]);
			$msg .= ' 新建了'.$new_category_count.'个二级分类到"'.$parent_name.'"下！';
		} else {
			$msg .= ' 新建了'.$new_category_count.'个一级分类！';
		}
	}
	
	
	if($row_shequ['type'] == 'jiuwu' && ($add_success > 0 || $update_success > 0)){
		$msg .= '<br>注意：玖伍社区需要下单参数的，请初始化商品，会自动获取对接参数、商品介绍、下单标题>';
	}
	
	$result=['code'=>0, 'msg'=>$msg];
	exit(json_encode($result));

break;
case 'getDockedTids': 
	$shequ=intval($_GET['shequ']);
	$re=$DB->query("SELECT goods_id, addtime FROM pre_tools WHERE shequ=:shequ AND active=1", [':shequ'=>$shequ]);
	$data = array();
	while($res = $re->fetch()){
		$data[$res['goods_id']] = $res['addtime'];
	}
	$result=['code'=>0, 'msg'=>'succ', 'data'=>$data];
	exit(json_encode($result));
break;
case 'getCategoryList': 
	$shequ=intval($_POST['shequ']);
	$row=$DB->getRow("select * from pre_shequ where id=:__cs0 limit 1",array(':__cs0' => $shequ));
	if(!$row) exit('{"code":-1,"msg":"对接站点不存在"}');
	$url = ($row['protocol']==1?'https://':'http://') . $row['url'];
	$err = '';

	// 根 api.php 就是唯一网关：同系统对接（daishua）与其它标准插件
	// 一律走各自的 class_list()，不另起炉灶、不重写网关。
	if($row['type'] == 'yile'){
		$list = get_yile_category_list($url,$row['username'],$row['password']);
	}elseif($row['type'] == 'jiuwu'){
		$list = get_jiuwu_category_list($url,$row['username'],$row['password']);
	}elseif($row['type'] == 'shangzhanwl'){
		$list = get_shangzhanwl_category_list($url,$row['username'],$row['password']);
	}else{
		try {
			$list = third_call($row['type'], $row, 'class_list');
		} catch (Throwable $e) {
			$list = false;
			$err = '对接插件未装载或异常：'.$e->getMessage();
		}
		// 部分插件失败时返回 ['_error'=>'...']，不能当成分类列表
		if(is_array($list) && isset($list['_error'])){
			$err = '对接插件返回：'.$list['_error'];
			$list = false;
		}
	}

	if($list === false){
		exit(json_encode(array('code'=>-1,'msg'=>($err !== '' ? $err : '获取分类失败：上游无响应')), JSON_UNESCAPED_UNICODE));
	}
	if(!is_array($list)){
		exit(json_encode(array('code'=>-1,'msg'=>'上游返回：'.(is_string($list) ? $list : '不是分类数组')), JSON_UNESCAPED_UNICODE));
	}
	$out = array();
	foreach($list as $k=>$v){
		if(is_array($v)){
			if(isset($v['_error'])) continue;
			$cid = isset($v['cid']) ? $v['cid'] : (isset($v['id']) ? $v['id'] : $k);
			$name = isset($v['name']) ? $v['name'] : ('分类 #'.$cid);
			if(isset($v['active']) && intval($v['active']) === 0) continue;
		}else{
			$cid = $k; $name = $v;
		}
		if($cid === '' || $cid === null || $cid === '_error') continue;
		$out[] = array('cid'=>(string)$cid, 'name'=>(string)$name);
	}
	if(!$out){
		exit(json_encode(array('code'=>0,'msg'=>'上游返回了 0 个分类，请确认上游已添加并启用商品分类','data'=>array()), JSON_UNESCAPED_UNICODE));
	}
	exit(json_encode(array('code'=>0,'msg'=>'succ','data'=>$out), JSON_UNESCAPED_UNICODE));
break;

default:
	exit('{"code":-4,"msg":"No Act"}');
break;
}

function get_yile_category_list($url,$user,$pwd){
	
	$url = preg_replace('/^(https?:\/\/)/i', '', $url);
	$api_url = 'http://' . $url . '/openapi/customer/Goods/CategoryList';
	$timestamp = time();
	$token = sha1($user . $pwd . '/openapi/customer/Goods/CategoryList' . $timestamp);
	$headers = array(
		'Appid: ' . $user,
		'AppTimestamp: ' . $timestamp,
		'AppToken: ' . $token
	);
	$ret = get_curl_with_headers_yile($api_url, '', $headers);
	if (!$ret = json_decode($ret, true)) {
		return '打开对接网站失败';
	} elseif ($ret['code'] !== 0) {
		return $ret['message'];
	} else {
		$list = array();
		foreach ($ret['data'] as $v) {
			
			$list[] = array(
				'cid' => $v['id'],
				'name' => $v['name'],
				'parent_id' => $v['parent_id']
			);
			
			
			if(isset($v['parent_infos']) && is_array($v['parent_infos']) && count($v['parent_infos']) > 0){
				foreach($v['parent_infos'] as $sub_v){
					$list[] = array(
						'cid' => $sub_v['id'],
						'name' => '&nbsp;&nbsp;&nbsp;&nbsp;' . $sub_v['name'],
						'parent_id' => $sub_v['parent_id']
					);
				}
			}
		}
		return $list;
	}
}

function get_yile_goods_list($url,$user,$pwd,$listid=array(),$category_ids=null){
	
	$url = preg_replace('/^(https?:\/\/)/i', '', $url);
	
	
	$list = array();
	
	
	$categories = array();
	$category_url = 'http://' . $url . '/openapi/customer/Goods/CategoryList';
	$category_timestamp = time();
	$category_token = sha1($user . $pwd . '/openapi/customer/Goods/CategoryList' . $category_timestamp);
	$category_headers = array(
		'Appid: ' . $user,
		'AppTimestamp: ' . $category_timestamp,
		'AppToken: ' . $category_token
	);
	$category_ret = get_curl_with_headers_yile($category_url, '', $category_headers);
	if ($category_ret = json_decode($category_ret, true)) {
		if ($category_ret['code'] === 0 && isset($category_ret['data'])) {
			foreach ($category_ret['data'] as $cat) {
				$categories[$cat['id']] = $cat['name'];
				
				if(isset($cat['parent_infos']) && is_array($cat['parent_infos'])) {
					foreach($cat['parent_infos'] as $sub_cat) {
						$categories[$sub_cat['id']] = $sub_cat['name'];
					}
				}
			}
		}
	}
	
	
	if($category_ids === null || !is_array($category_ids) || count($category_ids) == 0){
		$api_url = 'http://' . $url . '/openapi/customer/Goods/List';
		$param = array('goods_category_id' => null);
		$timestamp = time();
		$token = sha1($user . $pwd . '/openapi/customer/Goods/List' . $timestamp);
		$headers = array(
			'Appid: ' . $user,
			'AppTimestamp: ' . $timestamp,
			'AppToken: ' . $token
		);
		$ret = get_curl_with_headers_yile($api_url, json_encode($param), $headers);
		if (!$ret = json_decode($ret, true)) {
			return '打开对接网站失败';
		} elseif ($ret['code'] !== 0) {
			return $ret['message'];
		} else {
			$list = process_yile_goods_data($ret['data'], $url, $user, $pwd, $listid, $categories);
		}
	}else{
		
		foreach($category_ids as $category_id){
			$api_url = 'http://' . $url . '/openapi/customer/Goods/List';
			$param = array('goods_category_id' => intval($category_id));
			$timestamp = time();
			$token = sha1($user . $pwd . '/openapi/customer/Goods/List' . $timestamp);
			$headers = array(
				'Appid: ' . $user,
				'AppTimestamp: ' . $timestamp,
				'AppToken: ' . $token
			);
			$ret = get_curl_with_headers_yile($api_url, json_encode($param), $headers);
			if ($ret = json_decode($ret, true)) {
				if ($ret['code'] === 0 && isset($ret['data'])) {
					$category_goods = process_yile_goods_data($ret['data'], $url, $user, $pwd, $listid, $categories, intval($category_id));
					
					$list = array_merge($list, $category_goods);
				}
			}
		}
	}
	
	return $list;
}


function process_yile_goods_data($data, $url, $user, $pwd, $listid, $categories = array(), $current_category_id = null){
	$list = array();
	foreach ($data as $v) {
		if(count($listid)>0){
			if(isset($listid[$v['id']]))continue;
		}
		
		
		$goods_id = $v['id'];
		$detail_url = 'http://' . $url . '/openapi/customer/Goods/Show';
		$detail_param = array('goods_id' => intval($goods_id));
		$detail_timestamp = time();
		$detail_token = sha1($user . $pwd . '/openapi/customer/Goods/Show' . $detail_timestamp);
		$detail_headers = array(
			'Appid: ' . $user,
			'AppTimestamp: ' . $detail_timestamp,
			'AppToken: ' . $detail_token
		);
		$detail_ret = get_curl_with_headers_yile($detail_url, json_encode($detail_param), $detail_headers);
		if ($detail_ret = json_decode($detail_ret, true)) {
			if ($detail_ret['code'] === 0 && isset($detail_ret['data'])) {
				$detail = $detail_ret['data'];
				
				
				$price = isset($detail['price']) && is_numeric($detail['price']) ? floatval($detail['price']) : 0;
				
				
				$minnum = isset($detail['buy_min_limit']) && is_numeric($detail['buy_min_limit']) ? intval($detail['buy_min_limit']) : 1;
				$maxnum = isset($detail['buy_max_limit']) && is_numeric($detail['buy_max_limit']) ? intval($detail['buy_max_limit']) : 0;
				
				
				$shopimg = '';
				if(isset($detail['image_urls']) && is_array($detail['image_urls']) && count($detail['image_urls']) > 0){
					$shopimg = $detail['image_urls'][0];
				}elseif(isset($detail['thumb']) && !empty($detail['thumb'])){
					$shopimg = $detail['thumb'];
				}
				
				
				$original_cname = '';
				if(isset($detail['category_id']) && isset($categories[$detail['category_id']])){
					$original_cname = $categories[$detail['category_id']];
				} elseif($current_category_id && isset($categories[$current_category_id])){
					$original_cname = $categories[$current_category_id];
				}
				
				
				$input = '';
				$inputs = '';
				$desc = isset($detail['particulars']) ? $detail['particulars'] : '';
				$alert = isset($detail['alert']) ? $detail['alert'] : '';
				
				
				if(empty($alert)){
					$alert = isset($detail['notice']) ? $detail['notice'] : '';
				}
				if(empty($alert)){
					$alert = isset($detail['tip']) ? $detail['tip'] : '';
				}
				if(empty($alert)){
					$alert = isset($detail['hint']) ? $detail['hint'] : '';
				}
				if(empty($alert)){
					$alert = isset($detail['remark']) ? $detail['remark'] : '';
				}
				
				
				if(isset($detail['buy_params']) && is_array($detail['buy_params']) && count($detail['buy_params']) > 0){
					
					$input = isset($detail['buy_params'][0]['name']) ? $detail['buy_params'][0]['name'] : '';
					if(empty($input)){
						$input = isset($detail['buy_params'][0]['key']) ? $detail['buy_params'][0]['key'] : '';
					}
					
					
					if(count($detail['buy_params']) > 1){
						$input_names = array();
						foreach($detail['buy_params'] as $param){
							$param_name = isset($param['name']) ? $param['name'] : (isset($param['key']) ? $param['key'] : '');
							if(!empty($param_name)){
								$input_names[] = $param_name;
							}
						}
						$inputs = implode('|', $input_names);
					}
				}
				
				$list[] = array(
					'id' => $v['id'],
					'name' => $v['name'],
					'close' => isset($v['is_close']) && $v['is_close'] == 1 ? 1 : 0,
					'price' => $price,
					'minnum' => $minnum,
					'maxnum' => $maxnum,
					'shopimg' => $shopimg,
					'original_cname' => $original_cname,
					'input' => $input,
					'inputs' => $inputs,
					'desc' => $desc,
					'alert' => $alert
				);
			}
		}
	}
	return $list;
}

function get_curl_with_headers_yile($url,$post=0,$headers=array()){
	$ch = curl_init();
	curl_setopt($ch, CURLOPT_URL, $url);
	curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, (!defined('SEC_TLS_ON') || SEC_TLS_ON === 1));
	curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, (!defined('SEC_TLS_ON') || SEC_TLS_ON === 1) ? 2 : 0);
	curl_setopt($ch, CURLOPT_TIMEOUT, 30);
	
	$httpheader = array(
		'Accept: */*',
		'Accept-Encoding: gzip,deflate',
		'Accept-Language: zh-CN,zh;q=0.8',
		'Connection: close',
		'Content-Type: application/json; charset=UTF-8'
	);
	
	if($headers && is_array($headers)){
		$httpheader = array_merge($httpheader, $headers);
	}
	
	curl_setopt($ch, CURLOPT_HTTPHEADER, $httpheader);
	
	if($post){
		curl_setopt($ch, CURLOPT_POST, 1);
		curl_setopt($ch, CURLOPT_POSTFIELDS, $post);
	}
	
	curl_setopt($ch, CURLOPT_ENCODING, "gzip");
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
	curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; WOW64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/55.0.2883.87 Safari/537.36');
	
	$ret = curl_exec($ch);
	curl_close($ch);
	
	return $ret;
}
function getSign_batch($param, $key){
	$signPars = "";
	ksort($param);
	foreach ($param as $k => $v) {
		if ("sign" != $k && "" != $v) {
			$signPars .= $k . "=" . $v . "&";
		}
	}
	$signPars = trim($signPars, '&');
	$signPars .= $key;
	$sign = md5($signPars);
	return $sign;
}

function get_jiuwu_category_list($url,$user,$pwd){
	$url = $url.'/index.php?m=home&c=api&a=user_get_goods_category&Api_UserName='.urlencode($user).'&Api_UserMd5Pass='.md5($pwd);
	$ret = get_curl($url);
	if (!$ret = json_decode($ret, true)) {
		return '打开对接网站失败';
	} elseif ($ret['status'] !== true) {
		return $ret['msg'];
	} else {
		$list = array();
		if(isset($ret['user_goods_category']) && is_array($ret['user_goods_category'])){
			foreach ($ret['user_goods_category'] as $v) {
				$list[] = array(
					'cid' => $v['id'],
					'name' => $v['name'],
					'parent_id' => isset($v['parent_id']) ? $v['parent_id'] : 0
				);
			}
		}
		return $list;
	}
}

function get_jiuwu_goods_list($url,$user,$pwd,$listid=array(),$category_ids=null){
	
	$list = array();
	
	
	$categories = array();
	$category_url = $url.'/index.php?m=home&c=api&a=user_get_goods_category&Api_UserName='.urlencode($user).'&Api_UserMd5Pass='.md5($pwd);
	$category_ret = get_curl($category_url);
	if ($category_ret = json_decode($category_ret, true)) {
		if ($category_ret['status'] === true && isset($category_ret['user_goods_category'])) {
			foreach ($category_ret['user_goods_category'] as $cat) {
				$categories[$cat['id']] = $cat['name'];
			}
		}
	}
	
	
	if($category_ids === null || !is_array($category_ids) || count($category_ids) == 0){
		$api_url = $url.'/index.php?m=home&c=api&a=user_get_goods_lists_details&Api_UserName='.urlencode($user).'&Api_UserMd5Pass='.md5($pwd);
		$ret = get_curl($api_url);
		if (!$ret = json_decode($ret, true)) {
			return '打开对接网站失败';
		} elseif ($ret['status'] !== true) {
			return $ret['msg'];
		} else {
			foreach ($ret['user_goods_lists_details'] as $v) {
				if(count($listid)>0){
					if(isset($listid[$v['id']]))continue;
				}
				
				$original_cname = '';
				if(isset($v['cate_id']) && isset($categories[$v['cate_id']])){
					$original_cname = $categories[$v['cate_id']];
				}
				
				
				$goods_info = array(
					'id' => $v['id'],
					'type' => $v['goods_type'],
					'name' => $v['title'],
					'shopimg' => $v['thumb'],
					'minnum' => $v['minbuynum_0'],
					'maxnum' => $v['maxbuynum_0'],
					'price' => $v['user_unitprice'],
					'close' => $v['goods_status'],
					'original_cname' => $original_cname,
					'input' => isset($v['input']) ? $v['input'] : '',
					'inputs' => isset($v['inputs']) ? $v['inputs'] : '',
					'desc' => isset($v['desc']) ? $v['desc'] : '',
					'alert' => isset($v['alert']) ? $v['alert'] : ''
				);
				$list[] = $goods_info;
			}
		}
	}else{
		
		foreach($category_ids as $category_id){
			$api_url = $url.'/index.php?m=home&c=api&a=user_get_goods_lists_details&Api_UserName='.urlencode($user).'&Api_UserMd5Pass='.md5($pwd).'&category_id='.$category_id;
			$ret = get_curl($api_url);
			if ($ret = json_decode($ret, true)) {
				if ($ret['status'] === true && isset($ret['user_goods_lists_details'])) {
					foreach ($ret['user_goods_lists_details'] as $v) {
						if(count($listid)>0){
							if(isset($listid[$v['id']]))continue;
						}
						
						$original_cname = '';
						if(isset($v['cate_id']) && isset($categories[$v['cate_id']])){
							$original_cname = $categories[$v['cate_id']];
						} elseif(isset($categories[$category_id])){
							$original_cname = $categories[$category_id];
						}
						
						
						$goods_info = array(
							'id' => $v['id'],
							'type' => $v['goods_type'],
							'name' => $v['title'],
							'shopimg' => $v['thumb'],
							'minnum' => $v['minbuynum_0'],
							'maxnum' => $v['maxbuynum_0'],
							'price' => $v['user_unitprice'],
							'close' => $v['goods_status'],
							'original_cname' => $original_cname,
							'input' => isset($v['input']) ? $v['input'] : '',
							'inputs' => isset($v['inputs']) ? $v['inputs'] : '',
							'desc' => isset($v['desc']) ? $v['desc'] : '',
							'alert' => isset($v['alert']) ? $v['alert'] : ''
						);
						$list[] = $goods_info;
					}
				}
			}
		}
	}
	
	return $list;
}
function get_jiuwu_goods_info($url,$goods_id=0,$cookie=0){
	$data = $url;
	
	
	$start = strpos($data, 'action="/index.php?m=home&c=order');
	$end = strpos($data, 'name="pay_type');
	if ($start > 1 && $end > 1) {
		$get = substr($data, $start, $end - $start);
		if (preg_match_all('/name="([a-z0-9A-Z\_\-]+)"/is', $get, $arr)) {
			$param = "";
			foreach ($arr[1] as $k => $item) {
				if ($item == 'need_num_0' || $item == 'goods_id' || $item == 'goods_type' || $item == 'ssnr' || $item == 'qmkg_url' || $item == 'kszp_url' || $item == 'kszy_url' || $item == 'kszp_dwz')continue;
				$param .= $item.'|';
			}
			$param = trim($param, '|');
			preg_match('/现金单价：<\/span><span  title=".*?">(.*?)<\/span>/',$data,$match);
			$result = array(
				'code' => 0,
				'message' => 'succ',
				'price' => $match[1],
				'param' => $param
			);

			
			$start = strpos($data, 'action="/index.php?m=home&c=order');
			$end = strpos($data, '<span class="fixed-width-right-80">支付方式：</span>');
			$get = substr($data, $start, $end - $start);
			unset($arr);
			unset($item);
			preg_match_all('/class="fixed-width-right-80">(.*?)<\/span>/',$get,$arr);
			$param = "";
			foreach ($arr[1] as $k => $item) {
				if ($item == '接口：' || $item == '说说：' || $item == '下单赞：' || $item == '每条数量：' || $item == '下单数量：' || $item == '下单浏览：' || $item == '下单浏览量：' || $item == '下单方式：'|| $item == '下单喜欢：')continue;
				$param .= $item.'|';
			}
			$param = trim($param, '|');
	    	$input = explode('|',$param);
	    	$param = "";
	    	$zh = '';
	    	for ($i=0; $i < count($input); $i++) { 
	    		if($i == 0){
	    			if($input[$i] == '掌心ID：' || $input[$i] == '作品链接：' || $input[$i] == '歌曲Id：'){
	    				$zh = '作品链接';
	    			}else{
	    				$zh = $input[$i];
	    			}
	    			$result['input'] = str_replace('：', '', $zh);
	    		}else{
	    			if($input[$i] == '说说ID：'){
	    				$zh = '说说ID';
	    			}else{
	    				$zh = $input[$i];
	    			}
	    			$param .= str_replace('：', '', $zh).'|';
	    		}
	    	}
	    	$param = trim($param, '|');
	    	$result['inputs'] = $param;
			
			$start = strpos($data, '<div class="col-md-12 banner">');
			$end = strpos($data, '<!--内容-->');
			$get = substr($data, $start, $end - $start);
			$start = '<div class="col-md-12 banner">';
			$left = strpos($get, $start);
			$right = strpos($get, '<!--内容-->',$left);
			$get = substr($get, $left + strlen($start),$right-$left-strlen($start));
			$get = trim($get);
			$get = trim($get,'</div>');
			$get = trim($get);
			$get = trim($get,'</div>');
			$get = trim($get);
			$get = '<'.trim($get,'</div>').'>';
			$result['desc'] = $get;
		} else {
			$result['code'] = -1;
			$result['msg'] = '匹配商品POST数据失败';
		}
	} else {
		$result['code'] = -1;
		$result['msg'] = '获取商品POST数据失败';
	}
	return $result;
}
function duo_curl_jiuwu($param,$cookie,$shequid,$delay=0){
	global $DB;
	$cookie = base64_decode($cookie);
    $ua = 'Mozilla/5.0 (Windows NT 6.1; WOW64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/40.0.2214.93 Safari/537.36';
    $queue = curl_multi_init();
    $map = [];
    foreach ($param as $value) {
    	$url = $value['url'];
        $ch = curl_init();
		curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, (!defined('SEC_TLS_ON') || SEC_TLS_ON === 1));
		curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, (!defined('SEC_TLS_ON') || SEC_TLS_ON === 1) ? 2 : 0);
        curl_setopt($ch, CURLOPT_URL, $url);
		if($value['post']){
			curl_setopt($ch, CURLOPT_POST, 1);
			curl_setopt($ch, CURLOPT_POSTFIELDS, $value['post']);
		}
		if($cookie){
			curl_setopt($ch, CURLOPT_COOKIE, $cookie);
		}		
        curl_setopt($ch, CURLOPT_TIMEOUT, 60);
        curl_setopt($ch, CURLOPT_USERAGENT, $ua);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_HEADER, 0);
        curl_setopt($ch, CURLOPT_NOSIGNAL, true);
        curl_multi_add_handle($queue, $ch);
        $map[(string)$ch] = $url;

        if($delay){
        	usleep($delay);
        }
    }
    $i = 0;
    $n = 0;
    $success = 0;
    $string = '';
    do {
        while (($code = curl_multi_exec($queue, $active)) == CURLM_CALL_MULTI_PERFORM) ;
        if ($code != CURLM_OK) {
            break;
        }
        while ($done = curl_multi_info_read($queue)) {
            $info = curl_getinfo($done['handle']);
            $error = curl_error($done['handle']);
            $results = curl_multi_getcontent($done['handle']);
            $urlarr = parse_url($info['url']);

            $data = get_jiuwu_goods_info($results);

            if($data['code'] == 0){
            	$id = getSubstr($urlarr['query'].'&','&id=','&');
            	$string .= $data['desc'].'<br><hr><br>'.$id;
	    		$sql = "UPDATE `pre_tools` SET input='{$data['input']}',inputs='{$data['inputs']}',goods_param='{$data['param']}',close='0',active='1',`desc`=:desc WHERE shequ='{$shequid}' AND goods_id='{$id}' AND goods_param='694319649'";
	    		$desc = [':desc'=>$data['desc']];
	    		$DB->exec($sql,$desc);
	    		$success++;
            }else{
            	$n++;
            }
           $i++;
            curl_multi_remove_handle($queue, $done['handle']);
            curl_close($done['handle']);
        }
        if ($active > 0) {
            curl_multi_select($queue, 0.5);
        }
    } while ($active);
    curl_multi_close($queue);
    $ret = '本次获取'.$i.'个，成功 '.$success.' 个，失败 '.$n.' 个';
    return $ret;
}
function file_download($url,$path=0){
	$state = @file_get_contents($url,0,null,0,1);
    if($state){
    	if($path){
			$filename = $path;
    	}else{
    		$filename = date("dMYHis").'.jpg';
    	}
	    ob_start();
	    readfile($url);
	    $img = ob_get_contents();
	    ob_end_clean();
	    $size = strlen($img);
	    $fp2 = @fopen($filename, "a");       
	    fwrite($fp2, $img);
	    fclose($fp2);       
	    return true;
    }else{       
       return false;
    }
}

function goods_list_shangzhanwl_cate($url,$user,$pwd,$cid,$listid=array()){
	
	$list = array();
	
	
	$categories = array();
	$category_url = $url.'/api.php/Client/categoryList';
	$category_param = array('customerid'=>$user);
	$category_sign = md5($user . $pwd);
	$category_param['sign'] = $category_sign;
	$category_post = http_build_query($category_param);
	$category_ret = get_curl($category_url, $category_post);
	if ($category_ret = json_decode($category_ret, true) && $category_ret['code'] == 1000) {
		foreach ($category_ret['data'] as $cat) {
			$categories[$cat['id']] = $cat['name'];
		}
	}
	
	
	if($cid === null || !is_array($cid) || count($cid) == 0){
		$api_url = $url.'/api.php/Client/goodsList';
		$param = array('customerid'=>$user);
		$sign = md5($user . $pwd);
		$param['sign'] = $sign;
		$post = http_build_query($param);
		$ret = get_curl($api_url, $post);
		if (!$ret = json_decode($ret, true)) {
			return '打开对接网站失败';
		} else if ($ret['code'] != 1000) {
			return $ret['info'];
		} else {
			foreach ($ret['data'] as $v) {
				if(count($listid)>0){
					if(isset($listid[$v['id']]))continue;
				}
				
				$original_cname = '';
				if(isset($v['cate_id']) && isset($categories[$v['cate_id']])){
					$original_cname = $categories[$v['cate_id']];
				}
				
				
				$goods_info = array(
					'id' => $v['id'],
					'name' => $v['name'],
					'type' => $v['type'],
					'price' => $v['price'],
					'stock_state' => $v['stock_state'],
					'supply_state' => $v['supply_state'],
					'stock_num' => $v['stock_num'],
					'original_cname' => $original_cname,
					'input' => isset($v['input']) ? $v['input'] : '',
					'inputs' => isset($v['inputs']) ? $v['inputs'] : '',
					'desc' => isset($v['info']) ? $v['info'] : '',
					'alert' => isset($v['alert']) ? $v['alert'] : '',
					'minnum' => isset($v['quantity']) ? 1 : 1,
					'maxnum' => isset($v['quantity']) ? $v['quantity'] : 0,
					'shopimg' => isset($v['img']) ? $v['img'] : ''
				);
				$list[] = $goods_info;
			}
		}
	}else{
		
		foreach($cid as $category_id){
			$api_url = $url.'/api.php/Client/getCateGoods';
			$param = array('customerid'=>$user, 'cate_id'=>$category_id);
			$sign = md5($user . $category_id. $pwd);
			$param['sign'] = $sign;
			$post = http_build_query($param);
			$ret = get_curl($api_url, $post);
			if ($ret = json_decode($ret, true)) {
				if ($ret['code'] == 1000 && isset($ret['data'])) {
					foreach ($ret['data'] as $v) {
						if(count($listid)>0){
							if(isset($listid[$v['id']]))continue;
						}
						
						$original_cname = '';
						if(isset($v['cate_id']) && isset($categories[$v['cate_id']])){
							$original_cname = $categories[$v['cate_id']];
						} elseif(isset($categories[$category_id])) {
							$original_cname = $categories[$category_id];
						}
						
						
						$goods_info = array(
							'id' => $v['id'],
							'name' => $v['name'],
							'type' => $v['type'],
							'price' => $v['price'],
							'stock_state' => $v['stock_state'],
							'supply_state' => $v['supply_state'],
							'stock_num' => $v['stock_num'],
							'original_cname' => $original_cname,
							'input' => isset($v['input']) ? $v['input'] : '',
							'inputs' => isset($v['inputs']) ? $v['inputs'] : '',
							'desc' => isset($v['info']) ? $v['info'] : '',
							'alert' => isset($v['alert']) ? $v['alert'] : '',
							'minnum' => isset($v['quantity']) ? 1 : 1,
							'maxnum' => isset($v['quantity']) ? $v['quantity'] : 0,
							'shopimg' => isset($v['img']) ? $v['img'] : ''
						);
						$list[] = $goods_info;
					}
				}
			}
		}
	}
	
	return $list;
}

function get_shangzhanwl_category_list($url,$user,$pwd){
	$url = $url.'/api.php/Client/categoryList';
	$param = array('customerid'=>$user);
	$sign = md5($user . $pwd);
	$param['sign'] = $sign;
	$post = http_build_query($param);
	$ret = get_curl($url, $post);
	if (!$ret = json_decode($ret, true)) {
		return '打开对接网站失败';
	} else if ($ret['code'] != 1000) {
		return $ret['info'];
	} else {
		$list = array();
		if(isset($ret['data']) && is_array($ret['data'])){
			foreach ($ret['data'] as $v) {
				$list[] = array(
					'cid' => $v['id'],
					'name' => $v['name'],
					'parent_id' => isset($v['parent_id']) ? $v['parent_id'] : 0
				);
			}
		}
		return $list;
	}
}