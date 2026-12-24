<?php

function third_call($type, $shequ, $cztype, $data = [])
{
	$third = '\\plugins\\third_' . $type;
	$third = new $third($shequ);
	$getInfo = \lib\Plugin::getConfig('third_' . $type);
	if ($cztype == "goods_list") {
		return $third->goods_list();
	} elseif ($cztype == "goods_info") {
		return $third->goods_info($data[0]);
	} elseif ($cztype == "getKyxCategory") {
		return $third->getKyxCategory();
	} elseif ($cztype == "getKyxProductList") {
		return $third->getKyxProductList($data[0]);
	} elseif ($cztype == "goods_list_by_cid") {
		return $third->goods_list_by_cid($data[0]);
	} elseif ($cztype == "query_order") {
		return $third->query_order($data[0], $data[1], $data[2]);
	} elseif ($cztype == "pricejk" && $getInfo['pricejk'] >= 1) {
		return $third->pricejk($data[0], $data[1]);
	} elseif ($cztype == "pricejk_one" && $getInfo['pricejk'] == 2) {
		return $third->pricejk_one($data[0]);
	} elseif ($cztype == "pre_check") {
		return $third->pre_check($data[0], $data[1]);
	} elseif ($cztype == "notify") {
		return $third->notify($data[0]);
	} elseif ($cztype == "do_goods") {
		return $third->do_goods($data[0], $data[1], $data[2], $data[3], $data[4], $data[5], $data[6], $data[7]);
	} elseif ($cztype == "shopeditjs") {
		return $third->shopeditjs($data[0]);
	} elseif ($cztype == "class_list") {
		return $third->class_list();
	} elseif ($cztype == "goods_list_by_cid") {
		return $third->goods_list_by_cid($data[0]);
	} elseif ($cztype == "batch_goods_list") {
		return $third->batch_goods_list();
	} elseif ($cztype == "goods_info_batch") {
	return $third->goods_info_batch($data[0]);
    } elseif ($cztype == "batch_goods_info") {
		if ($type == "daishua" || $type == "jiuwu" || $type == "mengchuang" || $type == "zhike" || $type == "skysq" || $type == "yunshanggou") {
			return $third->goods_info($data[0]);
		} else {
			return $third->batch_goods_info($data[0]);
		}
	} else {
		return "操作类型错误，请重试！！！";
	}
}
function getFakaInput()
{
	global $conf;
	if ($conf["faka_input"] == 1) {
		return "手机号码";
	}
	if ($conf["faka_input"] == 2) {
		return "你的ＱＱ";
	}
	if ($conf["faka_input"] == 3) {
		return "";
	}
	if ($conf["faka_input"] == 4) {
		return "取卡密码";
	}
	if ($conf["faka_input"] == 5) {
		return $conf["faka_inputname"];
	}
	return "你的邮箱";
}
function sitetask_type($type)
{
	if ($type == 1) {
		return "余额充值";
	}
	if ($type == 2) {
		return "订单数量";
	}
	if ($type == 3) {
		return "销售金额";
	}
	if ($type == 4) {
		return "邀新开户";
	}
	if ($type == 5) {
		return "连续签到";
	}
	return "商品推广";
}
/**
 * 检测用户是否满足站点任务条件
 * @param array $task 任务行（含 task/type/tid/value）
 * @param int $uid 用户 zid
 * @return array {completed:bool, detail:string, current:number, target:number, unit:string}
 */
function sitetask_check_condition($task, $uid) {
    global $DB;
    $today = date('Y-m-d');
    $uid = intval($uid);
    $taskType = intval($task['task']);
    $period = intval($task['type']); // 0=今日 1=总计
    $target = floatval($task['value']);
    $periodText = $period == 0 ? '今日' : '累计';
    $current = 0;
    $detail = '';
    $unit = '';
    $completed = false;

    switch ($taskType) {
        case 0: // 商品推广（指定商品订单数）
            $unit = '单';
            $detail = $periodText . '购买指定商品订单数 ≥ ' . $target . ' 单';
            $tid = intval($task['tid']);
            if ($tid > 0) {
                if ($period == 0) {
                    $current = $DB->getColumn("SELECT COUNT(*) FROM pre_orders WHERE zid=:uid AND tid=:tid AND DATE(addtime)=:today", array(':uid'=>$uid, ':tid'=>$tid, ':today'=>$today));
                } else {
                    $current = $DB->getColumn("SELECT COUNT(*) FROM pre_orders WHERE zid=:uid AND tid=:tid", array(':uid'=>$uid, ':tid'=>$tid));
                }
            }
            $completed = ($tid > 0 && $current >= $target);
            break;
        case 1: // 余额充值
            $unit = '元';
            $detail = $periodText . '充值金额 ≥ ' . $target . ' 元';
            if ($period == 0) {
                $current = $DB->getColumn("SELECT COALESCE(SUM(point),0) FROM pre_points WHERE zid=:uid AND action='充值' AND DATE(addtime)=:today", array(':uid'=>$uid, ':today'=>$today));
            } else {
                $current = $DB->getColumn("SELECT COALESCE(SUM(point),0) FROM pre_points WHERE zid=:uid AND action='充值'", array(':uid'=>$uid));
            }
            $completed = ($current >= $target);
            break;
        case 2: // 订单数量
            $unit = '单';
            $detail = $periodText . '下单数 ≥ ' . $target . ' 单';
            if ($period == 0) {
                $current = $DB->getColumn("SELECT COUNT(*) FROM pre_orders WHERE zid=:uid AND DATE(addtime)=:today", array(':uid'=>$uid, ':today'=>$today));
            } else {
                $current = $DB->getColumn("SELECT COUNT(*) FROM pre_orders WHERE zid=:uid", array(':uid'=>$uid));
            }
            $completed = ($current >= $target);
            break;
        case 3: // 销售金额
            $unit = '元';
            $detail = $periodText . '销售金额 ≥ ' . $target . ' 元';
            if ($period == 0) {
                $current = $DB->getColumn("SELECT COALESCE(SUM(money),0) FROM pre_orders WHERE zid=:uid AND DATE(addtime)=:today", array(':uid'=>$uid, ':today'=>$today));
            } else {
                $current = $DB->getColumn("SELECT COALESCE(SUM(money),0) FROM pre_orders WHERE zid=:uid", array(':uid'=>$uid));
            }
            $completed = ($current >= $target);
            break;
        case 4: // 邀新开户
            $unit = '个';
            $detail = $periodText . '邀请下级数 ≥ ' . $target . ' 个';
            if ($period == 0) {
                $current = $DB->getColumn("SELECT COUNT(*) FROM pre_site WHERE upzid=:uid AND DATE(addtime)=:today", array(':uid'=>$uid, ':today'=>$today));
            } else {
                $current = $DB->getColumn("SELECT COUNT(*) FROM pre_site WHERE upzid=:uid", array(':uid'=>$uid));
            }
            $completed = ($current >= $target);
            break;
        case 5: // 连续签到
            $unit = '天';
            $detail = '连续签到 ≥ ' . $target . ' 天';
            $sign = $DB->getRow("SELECT continue_days FROM pre_qiandao WHERE zid=:uid AND date=:today ORDER BY id DESC LIMIT 1", array(':uid'=>$uid, ':today'=>$today));
            $current = $sign ? intval($sign['continue_days']) : 0;
            $completed = ($current >= $target);
            break;
        default:
            $detail = '未知任务类型';
            break;
    }

    return array(
        'completed' => $completed,
        'detail' => $detail,
        'current' => $current,
        'target' => $target,
        'unit' => $unit,
    );
}

function processOrder($srow, $is_fenzhan = true)
{
	global $islogin2;
	global $DB;
	global $date;
	global $conf;
	$input = explode("|", $srow['input']);

	// 优惠券核销：订单支付成功后将券置为已使用
	if ($srow['tid'] > 0 && intval(isset($srow['coupon_id']) ? $srow['coupon_id'] : 0) > 0) {
		try {
			$coupon_ucid = intval($srow['coupon_id']);
			$coupon_row = $DB->getRow("SELECT * FROM pre_user_coupons WHERE ucid=:ucid AND status=0 LIMIT 1", [':ucid' => $coupon_ucid]);
			if ($coupon_row) {
				$couponSrv = new \lib\Coupon();
				$couponSrv->useCoupon($coupon_ucid, isset($srow['trade_no']) ? $srow['trade_no'] : '');
			}
		} catch (Exception $e) {
		} catch (Throwable $e) {
		}
	}
	// 下单完成自动发券
	// 注意：pre_pay.userid 在游客下单时是32位cookie串，
	// intval() 后为 0，此时发不了券（券必须挂在具体用户下）。
	if ($srow['tid'] > 0 && !empty($srow['userid'])) {
		$__uid  = intval($srow['userid']);
		$__zid  = intval($srow['zid']);
		$__amt  = floatval($srow['money']);
		$__got    = 0;
		$__note   = '';
		$__report = '';
		try {
			$couponSrv2 = new \lib\Coupon();
			$__got = $couponSrv2->trigger(\lib\Coupon::SCENE_ORDER, $__uid, $__zid, array(
				'tid'      => intval($srow['tid']),
				'amount'   => $__amt,
				// 带上支付流水号，写入 coupon_logs.trade_no，
				// 这样订单详情就能反查「这笔单触发了哪条发券规则」
				'trade_no' => isset($srow['trade_no']) ? $srow['trade_no'] : '',
			));
			// 逐条规则的判定结果：多条「下单满X元」规则并存时，
			// 能直接看出哪条没满足、哪条被同券其它档位顶掉
			if (!empty($couponSrv2->lastTriggerReport)) {
				$__report = json_encode($couponSrv2->lastTriggerReport, JSON_UNESCAPED_UNICODE);
			}
			if ($__uid <= 0) {
				$__note = 'userid 非数字（游客下单），跳过发券';
			} elseif ($__got <= 0) {
				// 没发出去时做一次干跑，把原因写进日志，方便排查
				try {
					$__dbg = $couponSrv2->dryRunTrigger(\lib\Coupon::SCENE_ORDER, $__uid, $__zid, array(
						'tid' => intval($srow['tid']), 'amount' => $__amt,
					));
					$__note = json_encode($__dbg, JSON_UNESCAPED_UNICODE);
				} catch (Exception $e) {
					$__note = 'dryRun异常:' . $e->getMessage();
				} catch (Throwable $e) {
					$__note = 'dryRun异常:' . $e->getMessage();
				}
			}
		} catch (Exception $e) {
			$__note = 'trigger异常:' . $e->getMessage();
		} catch (Throwable $e) {
			$__note = 'trigger异常:' . $e->getMessage();
		}
		if ($__report !== '') {
			$__note .= ($__note !== '' ? ' | ' : '') . 'rules=' . $__report;
		}
		// 记录到日志，便于事后排查（目录不可写时静默跳过）
		try {
			$__dir = defined('SYSTEM_ROOT') ? SYSTEM_ROOT . 'cache/' : ROOT . 'includes/cache/';
			if (is_dir($__dir)) {
				@file_put_contents(
					$__dir . 'coupon_trigger.log',
					date('Y-m-d H:i:s') . " | tid={$srow['tid']} trade=" . (isset($srow['trade_no']) ? $srow['trade_no'] : '')
						. " userid={$__uid} zid={$__zid} money={$__amt} got={$__got}"
						. ($__note ? ' | ' . $__note : '') . "\n",
					FILE_APPEND
				);
			}
		} catch (Exception $e) {
		} catch (Throwable $e) {
		}
	}

	if ($srow['tid'] == -1) {
		$zid = intval($srow['input']);
		changeUserMoney($zid, $srow['money'], true, "充值", "你在线充值了" . $srow['money'] . "元余额");
		// 首次充值场景自动发券（scene=5）：以本次充值金额为门槛条件，失败不影响充值结果
		try {
			if (class_exists('\\lib\\Coupon')) {
				$_couponSrv = new \lib\Coupon();
				$_couponSrv->trigger(\lib\Coupon::SCENE_RECHARGE, $zid, $zid, array('amount' => floatval($srow['money'])));
			}
		} catch (Exception $e) {
		} catch (Throwable $e) {
		}
		// 充值成功通知（统一通知中心，在线支付到账）
		if (function_exists('notify_push')) {
			$_ru = $DB->getRow("SELECT user,email,phone FROM pre_site WHERE zid=:z LIMIT 1", array(':z' => $zid));
			notify_push('recharge', array(
				'uid' => $zid, 'zid' => $zid,
				'username' => $_ru['user'] ?? '',
				'money' => $srow['money'],
				'email' => $_ru['email'] ?? '', 'phone' => $_ru['phone'] ?? '',
			));
		}
		if ($conf['fenzhan_gift']) {
			$fenzhan_gift = explode('|', $conf['fenzhan_gift']);
			$fenzhan_gift_arr = array();
			foreach ($fenzhan_gift as $row) {
				$arr = explode(':', $row);
				$fenzhan_gift_arr[$arr[0]] = $arr[1];
			}
			krsort($fenzhan_gift_arr);
			foreach ($fenzhan_gift_arr as $key => $value) {
				if ($srow['money'] >= $key) {
					$money = round($value, 2);
				}
			}
			if ($money < $srow['money'] && $money > 0) {
				changeUserMoney($zid, $money, true, "返利", "你在线充值了" . $srow['money'] . "元余额，本次返利" . $money . "元已到账，感谢充值！");
			}
		}
		return true;
	}
	if ($srow['tid'] == -4) {
		$sid = intval($srow['input']);
		changeSupMoney($sid, $srow['money'], true, "充值", "你在线充值了" . $srow['money'] . "元余额");
		return true;
	}
	if ($srow['tid'] == -2) {
		$type = addslashes($input[0]);
		if ($type == "update") {
			$zid = intval($input[1]);
			$kind = intval($input[2]);
			$domain = addslashes($input[3]);
			$sitename = addslashes($input[4]);
			$endtime = addslashes($input[5]);
			$upzid = intval($srow['zid']);
			$fenzhan_free = $conf['fenzhan_free'] && $srow['money'] > $conf['fenzhan_free'] ? $conf['fenzhan_free'] : 0;
			$title = addslashes($conf['title']);
			$keywords = addslashes($conf['keywords']);
			$description = addslashes($conf['description']);
			if ($conf['fenzhan_html'] == 1) {
				$anounce = addslashes($conf['anounce']);
				$alert = addslashes($conf['alert']);
			}
			$sql = "UPDATE `pre_site` SET `power`=:power,`domain`=:domain,`sitename`=:sitename,`title`=:title,`keywords`=:keywords,`description`=:description,`anounce`=:anounce,`alert`=:alert,`endtime`=:endtime WHERE `zid`=:zid";
			$data = array(':power' => $kind, ':domain' => $domain, ':sitename' => $sitename, ':title' => $title, ':keywords' => $keywords, ':description' => $description, ':anounce' => $anounce, ':alert' => $alert, ':endtime' => $endtime, ':zid' => $zid);
			$DB->exec($sql, $data);
		} else {
			$kind = intval($input[1]);
			$domain = addslashes($input[2]);
			$user = addslashes($input[3]);
			$pwd = addslashes($input[4]);
			$sitename = addslashes($input[5]);
			$qq = addslashes($input[6]);
			$endtime = addslashes($input[7]);
			$upzid = intval($srow['zid']);
			$fenzhan_free = $conf['fenzhan_free'] && $srow['money'] > $conf['fenzhan_free'] ? $conf['fenzhan_free'] : 0;
			$keywords = addslashes($conf['keywords']);
			$description = addslashes($conf['description']);
			if ($conf['fenzhan_html'] == 1) {
				$anounce = addslashes($conf['anounce']);
				$alert = addslashes($conf['alert']);
			}
			$sql = "INSERT INTO `pre_site` (`upzid`,`power`,`domain`,`domain2`,`user`,`pwd`,`rmb`,`qq`,`sitename`,`title`,`keywords`,`description`,`anounce`,`alert`,`kfqq`,`addtime`,`endtime`,`status`) VALUES (:upzid, :power, :domain, NULL, :user, :pwd , :rmb, :qq, :sitename, :title, :keywords, :description, :anounce, :alert, :kfqq, NOW(), :endtime, 1)";
			$data = array(':upzid' => $upzid, ':power' => $kind, ':domain' => $domain, ':user' => $user, ':pwd' => $pwd,  ':rmb' => $fenzhan_free, ':qq' => $qq, ':sitename' => $sitename, ':title' => $conf['title'], ':keywords' => $keywords, ':description' => $description, ':anounce' => $anounce, ':alert' => $alert, ':kfqq' => $qq, ':endtime' => $endtime);
			$DB->exec($sql, $data);
			$zid = $DB->lastInsertId();
			if (strlen($srow['userid']) == 32) {
				$DB->exec("update `pre_orders` set `userid`='" . $zid . "' where `userid`='" . $srow['userid'] . "'");
			}
		}
		if ($fenzhan_free > 0) {
			addPointRecord($zid, $fenzhan_free, "赠送", "你首次开通分站获赠" . $fenzhan_free . "元余额");
		}
		if ($srow['zid'] > 1) {
			$siterow = $DB->getColumn("SELECT power FROM pre_site WHERE zid='" . $srow['zid'] . "' limit 1");
			if ($siterow == 2 && $kind == 1) {
				$money = round($srow['money'] - $fenzhan_free, 2);
				changeUserMoney($srow['zid'], $money, true, "提成", "你网站的用户开通分站获得" . $money . "元提成");
			} else {
				if ($kind == 1 && $conf['fenzhan_cost'] > 0 && $srow['money'] > $conf['fenzhan_cost']) {
					$money = round($srow['money'] - $conf['fenzhan_cost'], 2);
					changeUserMoney($srow['zid'], $money, true, "提成", "你网站的用户开通分站获得" . $money . "元提成");
				} else {
					if ($kind == 2 && $conf['fenzhan_cost2'] > 0 && $srow['money'] > $conf['fenzhan_cost2']) {
						$money = round($srow['money'] - $conf['fenzhan_cost2'], 2);
						changeUserMoney($srow['zid'], $money, true, "提成", "你网站的用户开通分站获得" . $money . "元提成");
					}
				}
			}
		}
		return true;
	}
	if ($srow['tid'] == -3) {
		$cart_num = count($input);
		for ($i = 0; $i < $cart_num; $i++) {
			$cart_id = $input[$i];
			if (intval($cart_id) < 1) {
				continue;
			}
			$cart_item = $DB->getRow("SELECT * FROM `pre_cart` WHERE `id`=:id LIMIT 1", [":id"=>$cart_id]);
			if ($cart_item && $cart_item['input']) {
				if ($cart_id > 0 && $cart_num > 0) {
					$cart_item = $DB->getRow("SELECT * FROM `pre_cart` WHERE `id`=:id LIMIT 1", [":id"=>$cart_id]);
					$tools = $DB->getRow("SELECT * FROM `pre_tools` WHERE `tid`=:tid LIMIT 1", [":tid"=>$cart_item['tid']]);
					$input = explode("|", $cart_item['input']);
					$cost = $tools['price'] * $cart_item['num'];
					$DB->exec("INSERT INTO `pre_orders` (`tid`,`zid`,`input`,`input2`,`input3`,`input4`,`input5`,`value`,`userid`,`addtime`,`tradeno`,`money`,`cost`,`status`,`djzt`,`address`) VALUES (:tid, :zid, :input0, :input1, :input2, :input3, :input4, :value, :userid, :addtime, :tradeno, :money, :cost, 0, :djzt, '')", [
    ':tid'=>$cart_item['tid'], ':zid'=>$srow['zid'], ':input0'=>addslashes($input[0]), ':input1'=>addslashes($input[1]),
    ':input2'=>addslashes($input[2]), ':input3'=>addslashes($input[3]), ':input4'=>addslashes($input[4]),
    ':value'=>$cart_item['num'], ':userid'=>$srow['userid'], ':addtime'=>$date, ':tradeno'=>'cart'.$srow['trade_no'],
    ':money'=>$cart_item['money'], ':cost'=>$cost, ':djzt'=>($tools['is_curl']==2?2:0)
]);
					$orderid = $DB->lastInsertId();
					if (do_goods($orderid)) {
						$DB->exec("UPDATE `pre_cart` SET `endtime`=:date, `status`=1 WHERE `id`=:id", [":date"=>$date, ":id"=>$cart_id]);
						$invitelog_row = $DB->getRow("SELECT * FROM `pre_invitelog` WHERE `id`=:id LIMIT 1", [":id"=>$srow['inviteid']]);
						$invite_row = $DB->getRow("SELECT * FROM `pre_invite` WHERE `id`=:id LIMIT 1", [":id"=>$invitelog_row['iid']]);
						$inviteshop_row = $DB->getRow("SELECT * FROM `pre_inviteshop` WHERE `id`=:id LIMIT 1", [":id"=>$invite_row['nid']]);
						if ($srow['inviteid'] > 0 && $conf['invite_tid'] && ($inviteshop_row['value'] > 0 && $srow['money'] >= $inviteshop_row['value'])) {
							if ($invitelog_row && $invitelog_row['status'] == 0 && $invite_row && $invite_row['status'] == 0 && $inviteshop_row && $invite_row['active'] == 1) {
								$qq = isset($invite_row['qq']) ? $invite_row['qq'] : ''; // 邀请奖励收货账号取当前邀请记录的 qq（原按 invitelog[nid] 反查，字段不存在导致为空）
								$DB->exec("INSERT INTO `pre_orders` (`tid`,`zid`,`input`,`value`,`status`,`djzt`,`money`,`cost`,`tradeno`,`addtime`,`endtime`) VALUES (:tid, :zid, :qq, 1, 0, 2, '0', '0', :tradeno, :addtime, :endtime)", [
    ':tid'=>$inviteshop_row['tid'], ':zid'=>$srow['zid'], ':qq'=>$qq, ':tradeno'=>'invite'.$srow['trade_no'],
    ':addtime'=>$date, ':endtime'=>$date
]);
								$invite_orderid = $DB->lastInsertId();
								do_goods($invite_orderid);
								if ($inviteshop_row['times'] == 0) {
									// 修复：pre_invite 的 id 应取邀请日志的 iid，而非日志自身 id（口径与普通订单分支一致）
									$DB->exec("UPDATE `pre_invite` SET `status`=1 WHERE `id`=:id", [":id"=>$invitelog_row['iid']]);
								}
								$DB->exec("UPDATE `pre_invitelog` SET `orderid`=:orderid, `status`=1 WHERE `id`=:id", [":orderid"=>$invite_orderid, ":id"=>$srow['inviteid']]);
								// 邀请奖励到账通知（发给邀请人 nid）
								if (function_exists('notify_push') && !empty($invite_row['nid'])) {
									$_ir = $DB->getRow("SELECT user,email,phone FROM pre_site WHERE zid=:z LIMIT 1", array(':z' => $invite_row['nid']));
									notify_push('invite_reward', array(
										'uid' => intval($invite_row['nid']), 'zid' => intval($invite_row['nid']),
										'username' => $_ir['user'] ?? '',
										'money' => isset($inviteshop_row['money']) ? $inviteshop_row['money'] : '0',
										'email' => $_ir['email'] ?? '', 'phone' => $_ir['phone'] ?? '',
									));
								}
							}
						}
					}
				}
			}
		}
		return true;
	}
	$tools = $DB->getRow("SELECT * FROM `pre_tools` WHERE `tid`='" . $srow['tid'] . "' LIMIT 1");
	$status = 0;
	// 对接站默认状态：如果是对接商品，获取对接站的 default_status
	if ($tools && $tools['is_curl'] == 2 && $tools['shequ'] > 0) {
		$shequ = $DB->getRow("SELECT `default_status` FROM `pre_shequ` WHERE `id`='" . $tools['shequ'] . "' LIMIT 1");
		if ($shequ && isset($shequ['default_status'])) {
			$status = intval($shequ['default_status']);
		}
	}
	if ($tools['prid'] == 0) {
		$cost = $tools['cost2'] * $srow['num'];
	} else {
		$cost = $tools['price'] * $srow['num'];
	}
	// 地区加价日志记录
	$address = isset($srow['address']) ? $srow['address'] : '';
	if (!empty($address)) {
		$regionPrice = new \lib\RegionPrice();
		$price_obj = new \lib\Price($srow['zid']);
		$price_obj->setToolInfo($srow['tid'], $tools);
		$original_price = $price_obj->getToolPrice($srow['tid']);
		$region_result = $regionPrice->calculatePrice($original_price, $address, $srow['tid'], $tools['name'], $srow['trade_no']);
	}
	$sql2="INSERT INTO `pre_orders` (`tid`,`zid`,`input`,`input2`,`input3`,`input4`,`input5`,`value`,`userid`,`addtime`,`tradeno`,`money`,`cost`,`status`,`djzt`,`address`) VALUES (:tid,:zid,:input,:input2,:input3,:input4,:input5,:value,:userid,:addtime,:tradeno,:money,:cost,:status,:djzt,:address)";
	
	$data2 = array(
		':tid' => $srow['tid'], 
		':zid' => $srow['zid'], 
		':input' => addslashes(isset($input[0]) ? $input[0] : ''), 
		':input2' => addslashes(isset($input[1]) ? $input[1] : ''), 
		':input3' => addslashes(isset($input[2]) ? $input[2] : ''),  
		':input4' => addslashes(isset($input[3]) ? $input[3] : ''), 
		':input5' => addslashes(isset($input[4]) ? $input[4] : ''), 
		':value' => $srow['num'], 
		':userid' => $srow['userid'], 
		':addtime' => $date, 
		':tradeno' => $srow['trade_no'], 
		':money' => $srow['money'], 
		':cost' => $cost, 
		':status' => $status, 
		':djzt' => ($tools['is_curl'] == 2 ? 2 : 0),
		':address' => $address
	);
	$DB->exec($sql2, $data2);
	$orderid = $DB->lastInsertId();
	if (!$orderid) {
		return false;
	}
	if ($srow['zid'] > 1 && $srow['money'] > 0 && $is_fenzhan == true) {
		$price_obj = new \lib\Price($srow['zid']);
		$price_obj->setToolInfo($srow['tid'], $tools);
		$price_obj->setToolProfit($srow['tid'], $srow['num'], $tools['name'], $srow['money'], $orderid, $srow['userid']);
	}
	$num = $tools['value'] * $srow['num'];
	if ($num <= 0) {
		$num = 1;
	}
	if ($tools['is_curl'] == 1) {
		$result = do_curl($tools['curl'], $input, $num, $tools['name'], $tools['money'], $orderid, $tools['goods_param']);
		if ($result = json_decode($result, true)) {
			if ($result['code'] == 0) {
				$status = 1;
			} else {
				$status = 0;
			}
		} else {
			$status = 1;
		}
		$param = "url:" . $tools['curl'] . " data:" . http_build_query($input);
		log_result("自动访问URL", $param, $result, 0);
	} elseif ($tools['is_curl'] == 2 && $srow['blockdj'] == 0) {
		$inputsname = $tools['inputs'] ? $tools['input'] . "|" . $tools['inputs'] : $tools['input'];
		$shequ = $DB->getRow("SELECT * FROM `pre_shequ` WHERE `id`='" . $tools['shequ'] . "' limit 1");
		if ($shequ && $shequ['type'] && $shequ['username'] && $shequ['password']) {
			$result = third_call($shequ['type'], $shequ, 'do_goods', array($tools['goods_id'], $tools['goods_type'], $tools['goods_param'], $num, $input, $srow['money'], $srow['trade_no'], $inputsname));
			$param = $shequ['type'] . ":" . $tools['shequ'] . " goods_id:" . $tools['goods_id'] . " num:" . $num . " data:" . http_build_query($input);
			if ($result['faka'] == true) {
				$kmdata = '';
				foreach ($result['kmdata'] as $km_arr) {
					$DB->query("INSERT INTO `pre_faka` (`tid`,`km`,`pw`,`orderid`,`addtime`,`usetime`) VALUES ('" . $srow['tid'] . "','" . $km_arr['card'] . "','" . $km_arr['pass'] . "','" . $orderid . "',NOW(),NOW())");
					if (!empty($km_arr['pass'])) {
						$kmdata = $kmdata . ("卡号：" . $km_arr['card'] . " 密码：" . $km_arr['pass'] . "<br/>");
					} else {
						$kmdata = $kmdata . ($km_arr['card'] . "<br/>");
					}
				}
				$DB->exec("UPDATE `pre_orders` SET `status`='1',`djzt`='3',`result`='" . $kmdata . "',`djorder`='" . $result['id'] . "' WHERE `id`='" . $orderid . "'");
				if (!empty($kmdata)) {
					if (is_numeric($input[0]) && strlen($input[0]) <= 10) {
						$to = $input[0] . "@qq.com";
					} else {
						if (strpos($input[0], "@")) {
							$to = $input[0];
						}
					}
					if (checkEmail($to)) {
						$sub = $conf['sitename'] . " 卡密购买提醒";
						$msg = $conf['faka_mail'];
						$msg = str_replace("[kmdata]", $kmdata, $msg);
						$msg = str_replace("[alert]", $tools['desc'], $msg);
						$msg = str_replace("[name]", $tools['name'], $msg);
						$msg = str_replace("[date]", $date, $msg);
						$msg = str_replace("[email]", $to, $msg);
						$msg = str_replace("[domain]", $_SERVER['HTTP_HOST'], $msg);
						$msg = str_replace("[sitename]", $conf['sitename'], $msg);
						\lib\MailSystem::send($to, 'faka', ['email'=>$to, 'orderid'=>$orderid, 'goodsname'=>$tools['name'], 'kami'=>$kmdata, 'alert'=>(!empty($tools['desc']) ? $tools['desc'] : (!empty($tools['alert']) ? $tools['alert'] : '暂无简介')), 'date'=>$date, 'sitename'=>$conf['sitename'], 'money'=>(!empty($srow['money']) ? $srow['money'] : '0.00')], 0);
					}
				}
			}
			log_result("社区对接", $param, $result, 0);
			if ($result['code'] == 0) {
				if (!strpos($_SERVER['PHPRC'], "phpStudy") && $shequ['status'] == 0) {
					$DB->exec("UPDATE `pre_shequ` SET status=1 WHERE `id`='" . $shequ['id'] . "'");
				}
				$status = $shequ['result'] ?: 1;
			} else {
				if ($conf['message_duijie'] == 1) {
					\lib\MessageSend::orderbuy_fail($tools['name'], $tools['input'], $tools['inputs'], $input, $srow['money'], $num, $srow['type'], 0, $param, $result, $orderid);
				}
				$status = 0;
			}
		} else {
			$status = 0;
		}
	} elseif ($tools['is_curl'] == 3) {
		\lib\MessageSend::orderbuy($tools['name'], $tools['input'], $tools['inputs'], $input, $srow['money'], $num, $srow['type'], 0, $orderid, $kmdata, $tools['desc'], $input[0], isset($srow['zid']) ? $srow['zid'] : 0);
	} elseif ($tools['is_curl'] == 4) {
		if ($tools['goods_sid'] != 0) {
			$tcmoney = $tools['sup_price'] * $srow['num'];
			changeSupMoney($tools['goods_sid'], $tcmoney, true, '提成', '网站用户下单 ' . $tools['name'] . ' 获得' . $tcmoney . '元');
			// 供货商新订单通知：按供货商通知偏好发送（短信/邮件/站内信），同一订单只发一次
			try {
				$_supSid = intval($tools['goods_sid']);
				$_notifyKey = 'sup_order_notified_' . $orderid . '_' . $_supSid;
				$_notified = function_exists('getSetting') ? getSetting($_notifyKey, true) : 0;
				if ($_notified != 1) {
					$_sup = $DB->getRow('SELECT sid,user,email,phone,notify_pref FROM pre_supplier WHERE sid=:sid LIMIT 1', array(':sid' => $_supSid));
					if ($_sup) {
						$_email = isset($_sup['email']) ? $_sup['email'] : '';
						$_phone = isset($_sup['phone']) ? $_sup['phone'] : '';
						$_vars = array(
							'title' => '供货商新订单',
							'supplier' => $_sup['user'],
							'order_id' => $orderid,
							'product_name' => $tools['name'],
							'goodsname' => $tools['name'],
							'money' => $srow['money'],
							'num' => $num,
							'email' => $_email,
							'phone' => $_phone,
							'content' => '您的商品「' . $tools['name'] . '」产生新订单：' . $orderid . '，数量 ' . $num . '，金额 ' . $srow['money'] . ' 元，请登录供货商中心处理。',
						);
						// 短信/邮件：走主站通知中心，遵循后台 sup_order 场景开关
						notify_push('sup_order', $_vars, array('email' => $_email, 'phone' => $_phone));
						// 站内信：供货商为广播型，读其偏好 sup_order.msg 决定是否写入
						$_pref = json_decode(isset($_sup['notify_pref']) ? $_sup['notify_pref'] : '', true);
						$_pref = is_array($_pref) ? $_pref : array();
						$_msgOn = isset($_pref['sup_order']['msg']) ? intval($_pref['sup_order']['msg']) : 0;
						if ($_msgOn === 1) {
							$DB->exec('INSERT INTO `pre_message` (`type`,`title`,`content`,`addtime`,`active`) VALUES (0,:t,:c,:d,1)',
								array(':t' => $_vars['title'], ':c' => $_vars['content'], ':d' => (isset($date) ? $date : date('Y-m-d H:i:s'))));
						}
						if (function_exists('saveSetting')) saveSetting($_notifyKey, 1);
					}
				}
			} catch (\Throwable $e) {}
		}
		$limit = max(1, intval($srow['num']));
		$rs = $DB->query("SELECT * FROM pre_faka WHERE `tid`=:tid AND orderid=0 LIMIT {$limit}", array(':tid' => $srow['tid']));
		$kmdata = '';
		while ($res = $rs->fetch(PDO::FETCH_ASSOC)) {
			// 并发修复：带 orderid=0 条件原子抢占，只有真正抢到的卡密才发给客户，
			// 防止同一张卡被并发下单重复分配（check-then-act -> act-then-use）
			$claimed = $DB->execRows("UPDATE `pre_faka` SET `orderid`=:orderid, `usetime`=:date WHERE `kid`=:kid AND orderid=0",
				[":orderid"=>$orderid, ":date"=>$date, ":kid"=>$res['kid']]);
			if ($claimed !== 1) continue;
			if (!empty($res['pw'])) {
				$kmdata = $kmdata . ("卡号：" . $res['km'] . " 密码：" . $res['pw'] . "<br/>");
			} else {
				$kmdata = $kmdata . ($res['km'] . "<br/>");
			}
		}
		switch ($conf['faka_input']) {
			case 0:
				$to = $input[0];
				break;
			case 2:
				if (is_numeric($input[0]) && strlen($input[0]) <= 10) {
					$to = $input[0] . "@qq.com";
				} else {
					if (strpos($input[0], "@")) {
						$to = $input[0];
					}
				}
				break;
			default:
				break;
		}
		if (!empty($kmdata)) {
			$status = 1;
			$DB->exec("UPDATE `pre_orders` SET `status`='1',`result`='" . $kmdata . "',`djzt`='3' WHERE `id`='" . $orderid . "'");
			// 发卡后即时检测供货商库存（低于阈值当天提醒一次，不依赖 cron）
			if (!empty($tools['goods_sid'])) supWarnStockAfterFaka($tools['goods_sid']);
			$sub = $conf['sitename'] . " 卡密购买提醒";
			$msg = $conf['faka_mail'];
			$msg = str_replace("[kmdata]", $kmdata, $msg);
			$msg = str_replace("[alert]", $tools['alert'], $msg);
			$msg = str_replace("[name]", $tools['name'], $msg);
			$msg = str_replace("[date]", $date, $msg);
			$msg = str_replace("[email]", $to, $msg);
			$msg = str_replace("[domain]", $_SERVER['HTTP_HOST'], $msg);
			$msg = str_replace("[sitename]", $conf['sitename'], $msg);
			if (isset($to)) {
				if (checkEmail($to)) {
					\lib\MailSystem::send($to, 'faka', ['email'=>$to, 'orderid'=>$orderid, 'goodsname'=>$tools['name'], 'kami'=>$kmdata, 'alert'=>(!empty($tools['desc']) ? $tools['desc'] : (!empty($tools['alert']) ? $tools['alert'] : '暂无简介')), 'date'=>$date, 'sitename'=>$conf['sitename'], 'money'=>(!empty($srow['money']) ? $srow['money'] : '0.00')], 0);
				}
			}
		} else {
			$status = 0;
			$DB->exec("UPDATE `pre_orders` SET `status`=0, `djzt`=4 WHERE `id`=:id", [":id"=>$orderid]);
		}
	} elseif ($tools['is_curl'] == 5) {
		$DB->exec("UPDATE `pre_orders` SET `status`=1, `djzt`=3, `result`=:result WHERE `id`=:id", [":result"=>$tools['showcontent'], ":id"=>$orderid]);
	}
	if ($tools['is_curl'] != 3) {
		// 发卡去重：本请求内 processOrder 已直发过卡密邮件（is_curl 0/1/2/4 成功发卡分支），
		// 告知 orderbuy 不要再发一封相同内容的 faka 邮件（is_curl==3 走下面单独分支，kmdata 为空，不受影响）。
		if (!empty($kmdata)) $GLOBALS['faka_notified_'.$orderid] = true;
		\lib\MessageSend::orderbuy($tools['name'], $tools['input'], $tools['inputs'], $input, $srow['money'], $num, $srow['type'], $status, $orderid, $kmdata, $tools['desc'], $input[0], isset($srow['zid']) ? $srow['zid'] : 0);
	}
	if ($status > 0 && $tools['is_curl'] != 4) {
		if (!$result['faka'] && $tools['is_curl'] == 2) {
			$DB->exec("update `pre_orders` set `status`='" . $status . "',`djzt`='1',`djorder`='" . $result['id'] . "' where `id`='" . $orderid . "'");
		} else {
			if ($tools['is_curl'] == 0) {
				$DB->exec("update `pre_orders` set `djzt`='0' where `id`='" . $orderid . "'");
			}
		}
	}
	$invitelog_row = $DB->getRow("SELECT * FROM `pre_invitelog` WHERE `id`=:id LIMIT 1", [":id"=>$srow['inviteid']]);
	$invite_row = $DB->getRow("SELECT * FROM `pre_invite` WHERE `id`=:id LIMIT 1", [":id"=>$invitelog_row['iid']]);
	$inviteshop_row = $DB->getRow("SELECT * FROM `pre_inviteshop` WHERE `id`=:id LIMIT 1", [":id"=>$invite_row['nid']]);
	if ($srow['inviteid'] > 0 && $conf['invite_tid'] && ($inviteshop_row['value'] > 0 && $srow['money'] >= $inviteshop_row['value'])) {
		if ($invitelog_row && $invitelog_row['status'] == 0 && $invite_row && $invite_row['status'] == 0 && $inviteshop_row && $invite_row['active'] == 1) {
			$qq = isset($invite_row['qq']) ? $invite_row['qq'] : ''; // 邀请奖励收货账号取当前邀请记录的 qq（原按 invitelog[nid] 反查，字段不存在导致为空）
			$DB->exec("INSERT INTO `pre_orders` (`tid`,`zid`,`input`,`value`,`status`,`djzt`,`money`,`cost`,`tradeno`,`addtime`,`endtime`) VALUES (:tid, :zid, :qq, 1, 0, 2, '0', '0', :tradeno, :addtime, :endtime)", [
    ':tid'=>$inviteshop_row['tid'], ':zid'=>$srow['zid'], ':qq'=>$qq, ':tradeno'=>'invite'.$srow['trade_no'],
    ':addtime'=>$date, ':endtime'=>$date
]);
			$invite_orderid = $DB->lastInsertId();
			do_goods($invite_orderid);
			if ($inviteshop_row['times'] == 0) {
				$DB->exec("UPDATE `pre_invite` SET `status` = '1' WHERE `id` = :iid", [':iid' => $invitelog_row['iid']]);
			}
			$DB->exec("UPDATE `pre_invitelog` SET `orderid`=:orderid, `status`=1 WHERE `id`=:id", [":orderid"=>$invite_orderid, ":id"=>$srow['inviteid']]);
			// 邀请奖励到账通知（发给邀请人 nid）
			if (function_exists('notify_push') && !empty($invite_row['nid'])) {
				$_ir = $DB->getRow("SELECT user,email,phone FROM pre_site WHERE zid=:z LIMIT 1", array(':z' => $invite_row['nid']));
				notify_push('invite_reward', array(
					'uid' => intval($invite_row['nid']), 'zid' => intval($invite_row['nid']),
					'username' => $_ir['user'] ?? '',
					'money' => isset($inviteshop_row['money']) ? $inviteshop_row['money'] : '0',
					'email' => $_ir['email'] ?? '', 'phone' => $_ir['phone'] ?? '',
				));
			}
		}
	}
	return $orderid;
}
function do_curl($curl, $input, $num, $name, $money, $orderid, $param)
{
	$curl = str_replace("[input]", urlencode($input[0]), $curl);
	$curl = str_replace("[input2]", urlencode($input[1]), $curl);
	$curl = str_replace("[input3]", urlencode($input[2]), $curl);
	$curl = str_replace("[input4]", urlencode($input[3]), $curl);
	$curl = str_replace("[input5]", urlencode($input[4]), $curl);
	$curl = str_replace("[num]", $num, $curl);
	$curl = str_replace("[name]", urlencode($name), $curl);
	$curl = str_replace("[money]", $money, $curl);
	$curl = str_replace("[time]", time(), $curl);
	$curl = str_replace("[id]", $orderid, $curl);
	if (!empty($param) && strpos($param, "=")) {
		$param = str_replace("[input]", urlencode($input[0]), $param);
		$param = str_replace("[input2]", urlencode($input[1]), $param);
		$param = str_replace("[input3]", urlencode($input[2]), $param);
		$param = str_replace("[input4]", urlencode($input[3]), $param);
		$param = str_replace("[input5]", urlencode($input[4]), $param);
		$param = str_replace("[num]", $num, $param);
		$param = str_replace("[name]", urlencode($name), $param);
		$param = str_replace("[money]", $money, $param);
		$param = str_replace("[time]", time(), $param);
		$param = str_replace("[id]", $orderid, $param);
		return get_curl($curl, $param);
	}
	return get_curl($curl);
}
function do_goods($orderid, $url = '', $post = '')
{
	global $DB;
	global $date;
	global $conf;
	$message = ''; // 初始化 $message 变量
	
	if (!empty($url)) {
		$ret = get_curl($url, $post);
		return $ret;
	}
	
	$order_row = $DB->getRow("SELECT * FROM `pre_orders` WHERE `id`=:id LIMIT 1", [":id"=>$orderid]);
	
	if (!$order_row) {
		return "订单不存在！";
	}
	
	$tools = $DB->getRow("SELECT * FROM `pre_tools` WHERE `tid`=:tid LIMIT 1", [":tid"=>$order_row['tid']]);
	
	if (!$tools) {
		return "商品不存在！";
	}
	$status = 0;
	$input = array($order_row['input'], $order_row['input2'], $order_row['input3'], $order_row['input4'], $order_row['input5']);
	$num = $tools['value'] * $order_row['value'];
	if ($num <= 0) {
		$num = 1;
	}
	if ($tools['is_curl'] == 1) {
		$result = do_curl($tools['curl'], $input, $num, $tools['name'], $tools['money'], $orderid, $tools['goods_param']);
		if ($result = json_decode($result, true)) {
			if ($result['code'] == 0) {
				$status = 1;
				$message = "下单成功！订单号:" . $result['id'];
			} else {
				$status = 0;
				$message = "下单失败，原因未知，请查看日志";
			}
		} else {
			$status = 1;
			$message = "下单成功！";
		}
		$DB->exec("UPDATE `pre_orders` SET `status`=:status WHERE `id`=:id", [":status"=>$status, ":id"=>$orderid]);
		$param = "url:" . $tools['curl'] . " data:" . http_build_query($input);
		log_result("自动访问URL", $param, $result, 0);
	} elseif ($tools['is_curl'] == 2) {
		$inputsname = $tools['inputs'] ? $tools['input'] . "|" . $tools['inputs'] : $tools['input'];
		$shequ = $DB->getRow("SELECT * FROM pre_shequ WHERE id=:id LIMIT 1", [":id"=>$tools['shequ']]);
		if ($shequ && $shequ['type'] && $shequ['username'] && $shequ['password']) {
			$result = third_call($shequ['type'], $shequ, 'do_goods', array($tools['goods_id'], $tools['goods_type'], $tools['goods_param'], $num, $input, $order_row['money'], $order_row['trade_no'], $inputsname));
			$param = $shequ['type'] . ":" . $tools['shequ'] . " goods_id:" . $tools['goods_id'] . " num:" . $num . " data:" . http_build_query($input);
			if ($result['faka'] == true) {
				$kmdata = '';
				foreach ($result['kmdata'] as $km_arr) {
					$DB->query("INSERT INTO `pre_faka` (`tid`,`km`,`pw`,`orderid`,`addtime`,`usetime`) VALUES (:tid, :card, :pass, :orderid, NOW(), NOW())", [':tid'=>$order_row['tid'], ':card'=>$km_arr['card'], ':pass'=>$km_arr['pass'], ':orderid'=>$orderid]);
					if (!empty($km_arr['pass'])) {
						$kmdata = $kmdata . ("卡号：" . $km_arr['card'] . " 密码：" . $km_arr['pass'] . "<br/>");
					} else {
						$kmdata = $kmdata . ($km_arr['card'] . "<br/>");
					}
				}
				$DB->exec("UPDATE `pre_orders` SET `status`=1, `djzt`=3, `djorder`=:djorder WHERE `id`=:id", [":djorder"=>$result['id'], ":id"=>$orderid]);
				if (!empty($kmdata)) {
					if (is_numeric($input[0]) && strlen($input[0]) <= 10) {
						$to = $input[0] . "@qq.com";
					} else {
						if (strpos($input[0], "@")) {
							$to = $input[0];
						}
					}
					if (checkEmail($to)) {
						$sub = $conf['sitename'] . " 卡密购买提醒";
						$msg = $conf['faka_mail'];
						$msg = str_replace("[kmdata]", $kmdata, $msg);
						$msg = str_replace("[alert]", $tools['desc'], $msg);
						$msg = str_replace("[name]", $tools['name'], $msg);
						$msg = str_replace("[date]", $date, $msg);
						$msg = str_replace("[email]", $to, $msg);
						$msg = str_replace("[domain]", $_SERVER['HTTP_HOST'], $msg);
						$msg = str_replace("[sitename]", $conf['sitename'], $msg);
						\lib\MailSystem::send($to, 'faka', ['email'=>$to, 'orderid'=>$orderid, 'goodsname'=>$tools['name'], 'kami'=>$kmdata, 'alert'=>(!empty($tools['desc']) ? $tools['desc'] : (!empty($tools['alert']) ? $tools['alert'] : '暂无简介')), 'date'=>$date, 'sitename'=>$conf['sitename'], 'money'=>(!empty($order_row['money']) ? $order_row['money'] : '0.00')], 0);
					}
				}
			}
			if ($result['code'] == 0) {
				$status = $shequ['result'] ?: 1;
				if ($status > 0 && !$result['faka']) {
					$DB->exec("UPDATE `pre_orders` SET `status`=:status, `djzt`=1, `djorder`=:djorder, result=NULL WHERE `id`=:id", [":status"=>$status, ":djorder"=>$result['id'], ":id"=>$orderid]);
				}
				$message = "下单成功!订单号:" . $result['id'];
			} else {
				if ($result['message']) {
					$message = "下单失败：" . $result['message'];
				} else {
					$message = "下单失败，原因未知，请查看日志";
				}
			}
			log_result("社区对接", $param, $result, 0);
		} else {
			$message = "未配置好网站对接信息";
		}
	} elseif ($tools['is_curl'] == 3) {
		\lib\MessageSend::orderbuy($tools['name'], $tools['input'], $tools['inputs'], $input, $order_row['money'], $num, $order_row['type'], 0, $orderid, $kmdata, $tools['desc'], $input[0], isset($order_row['zid']) ? $order_row['zid'] : 0);
		$message = "下单成功，商品发货成功！";
	} elseif ($tools['is_curl'] == 4) {
		$limit = max(1, intval($order_row['value']));
		$rs = $DB->query("SELECT * FROM pre_faka WHERE tid=:tid AND orderid=0 LIMIT {$limit}", array(':tid' => $order_row['tid']));
		$kmdata = '';
		while ($res = $rs->fetch(PDO::FETCH_ASSOC)) {
			// 并发修复：条件抢占，抢到才发，防止重复发同一张卡
			$claimed = $DB->execRows("UPDATE `pre_faka` SET `orderid`=:orderid, `usetime`=:date WHERE `kid`=:kid AND orderid=0",
				[":orderid"=>$orderid, ":date"=>$date, ":kid"=>$res['kid']]);
			if ($claimed !== 1) continue;
			if (!empty($res['pw'])) {
				$kmdata = $kmdata . ("卡号：" . $res['km'] . " 密码：" . $res['pw'] . "<br/>");
			} else {
				$kmdata = $kmdata . ($res['km'] . "<br/>");
			}
		}
		if (!empty($kmdata)) {
			$DB->exec("UPDATE `pre_orders` SET `status`='1',`djzt`='3' WHERE `id`='" . $orderid . "'");
			// 补发卡后同样即时检测供货商库存
			$_fwSid = $DB->getColumn("SELECT goods_sid FROM pre_tools WHERE tid=:tid LIMIT 1", array(':tid' => $order_row['tid']));
			if (!empty($_fwSid)) supWarnStockAfterFaka($_fwSid);
			if (is_numeric($input[0]) && strlen($input[0]) <= 10) {
				$to = $input[0] . "@qq.com";
			} else {
				if (strpos($input[0], "@")) {
					$to = $input[0];
				}
			}
			// 使用faka模板系统发送卡密邮件
			if (checkEmail($to)) {
				\lib\MailSystem::send($to, 'faka', ['email'=>$to, 'orderid'=>$orderid, 'goodsname'=>$tools['name'], 'kami'=>$kmdata, 'alert'=>(!empty($tools['desc']) ? $tools['desc'] : (!empty($tools['alert']) ? $tools['alert'] : '暂无简介')), 'date'=>$date, 'sitename'=>$conf['sitename'], 'money'=>(!empty($order_row['money']) ? $order_row['money'] : '0.00')], 0);
			}
			$message = "发卡成功，商品发货成功！";
		} else {
			$DB->exec("UPDATE `pre_orders` SET `status`=0, `djzt`=4 WHERE `id`=:id", [":id"=>$orderid]);
			$message = "卡密库存不足，发卡失败！";
		}
	} elseif ($tools['is_curl'] == 5) {
		$DB->exec("UPDATE `pre_orders` SET `status`=1, `djzt`=3, `result`=:result WHERE `id`=:id", [":result"=>$tools['showcontent'], ":id"=>$orderid]);
		$message = "下单成功，商品发货成功！";
	}
	$message = str_replace(array("\r\n", "\r", "\n"), '', $message);
	$message = htmlspecialchars($message);
	return $message;
}
function addPointRecord($zid, $money = 0, $action = "提成", $bz = NULL)
{
	global $DB;
	$action = addslashes($action);
	$bz = addslashes($bz);
	$DB->exec("INSERT INTO `pre_points` (`zid`, `action`, `point`, `bz`, `addtime`) VALUES (:zid, :action, :point, :bz, NOW())", array(':zid' => $zid, ':action' => $action, ':point' => $money, ':bz' => $bz));
}
function addSupPointRecord($sid, $money = 0, $action = "提成", $bz = NULL)
{
	global $DB;
	$action = addslashes($action);
	$bz = addslashes($bz);
	$DB->exec("INSERT INTO `pre_suppoints` (`sid`, `action`, `point`, `bz`, `addtime`) VALUES (:sid, :action, :point, :bz, NOW())", array(':sid' => $sid, ':action' => $action, ':point' => $money, ':bz' => $bz));
}

// 发卡后即时库存预警：供货商品每卖一次就检测，低于其自设阈值时按通知偏好发送。
// 与每日 cron 共用按天去重键 sup_stock_warn_scan_日期，避免同一天重复打扰。
function supWarnStockAfterFaka($sid)
{
	global $DB;
	$sid = intval($sid);
	if ($sid <= 0) return false;
	try {
		$sup = $DB->getRow('SELECT sid,user,email,phone,stock_warn,stock_warn_interval,notify_pref FROM pre_supplier WHERE sid=:sid LIMIT 1', array(':sid' => $sid));
		if (!$sup) return false;
		$warn = intval($sup['stock_warn']);
		if ($warn <= 0) return false;
		$low = $DB->getAll(
			'SELECT a.name, (SELECT count(*) FROM pre_faka b WHERE b.tid=a.tid AND b.sid=:sid AND b.orderid=0) AS leftcount
			 FROM pre_tools a WHERE a.goods_sid=:sid AND a.is_curl=4 AND a.audit_status=1
			 HAVING leftcount<=:warn ORDER BY leftcount ASC LIMIT 20',
			array(':sid' => $sid, ':warn' => $warn));
		if (!$low) {
			// 库存已恢复到阈值以上：清除"仅一次"待发标记，便于下次缺货重新提醒
			if (function_exists('saveSetting')) saveSetting('sup_stock_warn_pending_' . $sid, 0);
			return false;
		}
		// 通知频率（供货商自设）：0=仅一次直到库存恢复；>0=间隔分钟数
		$interval = isset($sup['stock_warn_interval']) ? intval($sup['stock_warn_interval']) : 1440;
		$lastKey = 'sup_stock_warn_last_' . $sid;
		$pendingKey = 'sup_stock_warn_pending_' . $sid;
		if (function_exists('getSetting')) {
			if ($interval === 0) {
				// 仅一次：已有待处理标记且库存仍低 -> 不再打扰
				if (getSetting($pendingKey, 0) == 1) return false;
			} else {
				$last = intval(getSetting($lastKey, 0));
				if ($last > 0 && (time() - $last) < $interval * 60) return false;
			}
		}
		$names = array();
		foreach ($low as $g) $names[] = $g['name'] . '(剩' . intval($g['leftcount']) . ')';
		$title = '库存预警';
		$content = '以下商品库存不足，请及时补货：' . implode('、', $names);
		$pref = json_decode(isset($sup['notify_pref']) ? $sup['notify_pref'] : '', true);
		$pref = is_array($pref) ? $pref : array();
		$cfg = isset($pref['sup_stock_warn']) ? $pref['sup_stock_warn'] : array('sms' => 0, 'mail' => 1, 'msg' => 0);
		$channels = array();
		foreach (array('sms', 'mail', 'msg') as $ch) { if (!empty($cfg[$ch])) $channels[] = $ch; }
		if (!$channels) return false;
		if (in_array('msg', $channels, true)) {
			$DB->exec('INSERT INTO `pre_message` (`type`,`title`,`content`,`addtime`,`active`) VALUES (0,:t,:c,:d,1)',
				array(':t' => $title, ':c' => $content, ':d' => date('Y-m-d H:i:s')));
		}
		$remote = array_values(array_diff($channels, array('msg')));
		if ($remote && function_exists('notify_push')) {
			notify_push('sup_stock_warn', array(
				'title' => $title, 'supplier' => $sup['user'], 'content' => $content,
				'goodsname' => implode('、', $names),
			), array('channels' => $remote, 'email' => $sup['email'], 'phone' => $sup['phone']));
		}
		if (function_exists('saveSetting')) {
			if ($interval === 0) saveSetting($pendingKey, 1);
			else { saveSetting($lastKey, time()); saveSetting($pendingKey, 1); }
		}
		return true;
	} catch (\Throwable $e) { return false; }
}
function rollbackPoint($orderid)
{
	global $DB;
	
	$DB->exec("CREATE TABLE IF NOT EXISTS pre_points (
		id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
		zid INT UNSIGNED NOT NULL,
		action VARCHAR(50) NOT NULL,
		point DECIMAL(10,2) NOT NULL,
		bz VARCHAR(255),
		addtime DATETIME NOT NULL,
		orderid VARCHAR(50),
		status TINYINT DEFAULT 0,
		INDEX idx_orderid (orderid),
		INDEX idx_zid (zid)
	) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
	
	$column_exists = $DB->getColumn("SHOW COLUMNS FROM pre_points LIKE 'status'");
	if (!$column_exists) {
		$DB->exec("ALTER TABLE pre_points ADD COLUMN status TINYINT DEFAULT 0 AFTER orderid");
	}
	
	$rs = $DB->query("SELECT id,zid,point FROM pre_points WHERE orderid=:orderid AND action='提成' LIMIT 2", [':orderid' => $orderid]);
	$isSuccess = false;
	while ($res = $rs->fetch()) {
		$point = floatval($res['point']);
		$zid = intval($res['zid']);
		$id = intval($res['id']);
		
		if ($point <= 0) {
			continue;
		}
		
		$DB->beginTransaction();
		try {
			$DB->exec("UPDATE pre_site SET rmb=rmb-:point WHERE zid=:zid", [':point' => $point, ':zid' => $zid]);
			
			$DB->exec("INSERT INTO `pre_points` (`zid`, `action`, `point`, `bz`, `addtime`, `orderid`) VALUES (
				:zid, '退款', -:point, :bz, NOW(), :orderid
			)", [':zid' => $zid, ':point' => $point, ':bz' => '订单(ID:' . $orderid . ')退款，扣除提成', ':orderid' => $orderid]);
			
			$DB->exec("UPDATE pre_points SET status='4' WHERE id=:id", [':id' => $id]);
			
			$DB->commit();
			$isSuccess = true;
		} catch (Exception $e) {
			$DB->rollBack();
			error_log("退款回滚失败: " . $e->getMessage());
		}
	}
	return $isSuccess;
}
function log_result($action, $param, $array, $status = 0)
{
	global $DB;
	if (array_key_exists("code", $array) && $array['code'] == 0) {
		$result = "下单成功!订单号:" . $array['id'];
	} else {
		$result = $array['message'];
		if (strlen($result) > 200) {
			$result = substr($result, 0, 200);
		}
		$result = htmlspecialchars($result);
	}
	$action = addslashes($action);
	$param = addslashes($param);
	$result = addslashes($result);
	$DB->exec("INSERT INTO `pre_logs` (`action`, `param`, `result`, `addtime`, `status`) VALUES ('" . $action . "', '" . $param . "', '" . $result . "', NOW(), '" . $status . "')");
}
function isWeiXin()
{
	$useragent = addslashes($_SERVER['HTTP_USER_AGENT']);
	if (strpos($useragent, 'MicroMessenger') === true && strpos($useragent, 'Windows Phone') === true) {
		return 1;
	} else {
		return 0;
	}
}
function micropay_api()
{
	global $conf;
	// 修复Undefined index: micropayapi错误
	$micropayapi = isset($conf['micropayapi']) ? $conf['micropayapi'] : 0;
	if ($micropayapi == 1) {
		return "https://api1.7t.ink/";
	} elseif ($micropayapi == 2) {
		return "https://api1.7t.ink/";
	} else {
		return "https://api1.7t.ink/";
	}
}
function get_pay_api($type)
{
	global $conf;
	
	// 如果传入的是channel值，直接返回对应的配置
	if ($type == 'epay1') {
		return array(
			"url" => $conf['epay_url'], 
			"pid" => $conf['epay_pid'], 
			"key" => $conf['epay_key'], 
			"channel" => "epay1",
			"version" => $conf['epay_version'] ?? 'v1',
			"platform_public_key" => $conf['epay_platform_public_key'] ?? '',
			"merchant_private_key" => $conf['epay_merchant_private_key'] ?? ''
		);
	} elseif ($type == 'epay2') {
		return array(
			"url" => $conf['epay_url2'], 
			"pid" => $conf['epay_pid2'], 
			"key" => $conf['epay_key2'], 
			"channel" => "epay2",
			"version" => $conf['epay_version2'] ?? 'v1',
			"platform_public_key" => $conf['epay_platform_public_key2'] ?? '',
			"merchant_private_key" => $conf['epay_merchant_private_key2'] ?? ''
		);
	} elseif ($type == 'epay3') {
		return array(
			"url" => $conf['epay_url3'], 
			"pid" => $conf['epay_pid3'], 
			"key" => $conf['epay_key3'], 
			"channel" => "epay3",
			"version" => $conf['epay_version3'] ?? 'v1',
			"platform_public_key" => $conf['epay_platform_public_key3'] ?? '',
			"merchant_private_key" => $conf['epay_merchant_private_key3'] ?? ''
		);
	} elseif ($type == 'epay4') {
		return array(
			"url" => $conf['epay_url4'], 
			"pid" => $conf['epay_pid4'], 
			"key" => $conf['epay_key4'], 
			"channel" => "epay4",
			"version" => $conf['epay_version4'] ?? 'v1',
			"platform_public_key" => $conf['epay_platform_public_key4'] ?? '',
			"merchant_private_key" => $conf['epay_merchant_private_key4'] ?? ''
		);
	}

	
	// 处理充值专用支付接口
	if ($type == "recharge_alipay" && $conf['recharge_alipay_api'] > 0) {
		// 使用充值专用的支付宝API
		if ($conf['recharge_alipay_api'] == 2) { // 易支付接口
			// 使用充值专用易支付配置
			if (!empty($conf['recharge_epay_url']) && !empty($conf['recharge_epay_pid']) && !empty($conf['recharge_epay_key'])) {
				$url = $conf['recharge_epay_url'];
				$pid = $conf['recharge_epay_pid'];
				$key = $conf['recharge_epay_key'];
				$channel = "recharge_epay";
			} else {
				$url = $conf['epay_url'];
				$pid = $conf['epay_pid'];
				$key = $conf['epay_key'];
				$channel = "epay1";
			}
		} else if ($conf['recharge_alipay_api'] == 8) { // 易支付接口(备用1)
			// 使用充值专用易支付配置
			if (!empty($conf['recharge_epay_url']) && !empty($conf['recharge_epay_pid']) && !empty($conf['recharge_epay_key'])) {
				$url = $conf['recharge_epay_url'];
				$pid = $conf['recharge_epay_pid'];
				$key = $conf['recharge_epay_key'];
				$channel = "recharge_epay";
			} else {
				$url = $conf['epay_url2'];
				$pid = $conf['epay_pid2'];
				$key = $conf['epay_key2'];
				$channel = "epay2";
			}
		} else {
			// 其他官方支付接口类型则直接使用对应类型
			$type = "alipay"; // 转为标准支付宝类型处理
			$channel = "alipay_recharge";
		}
	} else if ($type == "recharge_qqpay" && $conf['recharge_qqpay_api'] > 0) {
		// 使用充值专用的QQ钱包API
		if ($conf['recharge_qqpay_api'] == 2) { // 易支付接口
			// 使用充值专用易支付配置
			if (!empty($conf['recharge_epay_url']) && !empty($conf['recharge_epay_pid']) && !empty($conf['recharge_epay_key'])) {
				$url = $conf['recharge_epay_url'];
				$pid = $conf['recharge_epay_pid'];
				$key = $conf['recharge_epay_key'];
				$channel = "recharge_epay";
			} else {
				$url = $conf['epay_url'];
				$pid = $conf['epay_pid'];
				$key = $conf['epay_key'];
				$channel = "epay1";
			}
		} else if ($conf['recharge_qqpay_api'] == 8 || $conf['recharge_wxpay_api'] == 8) { // 易支付接口(备用1)
			// 使用充值专用易支付备用1配置
			if (!empty($conf['recharge_epay_url2']) && !empty($conf['recharge_epay_pid2']) && !empty($conf['recharge_epay_key2'])) {
				$url = $conf['recharge_epay_url2'];
				$pid = $conf['recharge_epay_pid2'];
				$key = $conf['recharge_epay_key2'];
				$channel = "recharge_epay2";
			} else {
				$url = $conf['epay_url2'];
				$pid = $conf['epay_pid2'];
				$key = $conf['epay_key2'];
				$channel = "epay2";
			}
		} else {
			// 其他官方支付接口类型则直接使用对应类型
			$type = "qqpay"; // 转为标准QQ钱包类型处理
			$channel = "qqpay_recharge";
		}
	} else if ($type == "recharge_wxpay" && $conf['recharge_wxpay_api'] > 0) {
		// 使用充值专用的微信支付API
		if ($conf['recharge_wxpay_api'] == 2) { // 易支付接口
			// 使用充值专用易支付配置
			if (!empty($conf['recharge_epay_url']) && !empty($conf['recharge_epay_pid']) && !empty($conf['recharge_epay_key'])) {
				$url = $conf['recharge_epay_url'];
				$pid = $conf['recharge_epay_pid'];
				$key = $conf['recharge_epay_key'];
				$channel = "recharge_epay";
			} else {
				$url = $conf['epay_url'];
				$pid = $conf['epay_pid'];
				$key = $conf['epay_key'];
				$channel = "epay1";
			}
		} else if ($conf['recharge_wxpay_api'] == 9) { // 易支付接口(备用2)
			// 使用充值专用易支付备用2配置
			if (!empty($conf['recharge_epay_url3']) && !empty($conf['recharge_epay_pid3']) && !empty($conf['recharge_epay_key3'])) {
				$url = $conf['recharge_epay_url3'];
				$pid = $conf['recharge_epay_pid3'];
				$key = $conf['recharge_epay_key3'];
				$channel = "recharge_epay3";
			} else {
				$url = $conf['epay_url3'];
				$pid = $conf['epay_pid3'];
				$key = $conf['epay_key3'];
				$channel = "epay3";
			}
		} else {
			// 其他官方支付接口类型则直接使用对应类型
			$type = "wxpay"; // 转为标准微信支付类型处理
			$channel = "wxpay_recharge";
		}
	}
	
	// 处理标准支付接口
	if (!isset($url) && !isset($pid) && !isset($key) && !isset($channel)) {
		if ($type == "alipay" && $conf['alipay_api'] == 2 || $type == "qqpay" && $conf['qqpay_api'] == 2 || $type == "wxpay" && $conf['wxpay_api'] == 2 || $type == "recharge" && $conf['recharge_api'] == 2) {
			$url = $conf['epay_url'];
			$pid = $conf['epay_pid'];
			$key = $conf['epay_key'];
			$channel = "epay1";
		} elseif ($type == "qqpay" && $conf['qqpay_api'] == 8 || $type == "wxpay" && $conf['wxpay_api'] == 8 || $type == "recharge" && $conf['recharge_api'] == 8) {
			$url = $conf['epay_url2'];
			$pid = $conf['epay_pid2'];
			$key = $conf['epay_key2'];
			$channel = "epay2";
		} elseif ($type == "wxpay" && $conf['wxpay_api'] == 9) {
			$url = $conf['epay_url3'];
			$pid = $conf['epay_pid3'];
			$key = $conf['epay_key3'];
			$channel = "epay3";
		} elseif ($type == "recharge" && $conf['recharge_api'] == 10) {
			if($conf['payapi4'] == -1) {
				$url = $conf['epay_url4'];
			} else {
				$url = $conf['payapi4'];
			}
			$pid = $conf['epay_pid4'];
			$key = $conf['epay_key4'];
			$channel = "epay4";
		} else {
			$url = $conf['epay_url'];
			$pid = $conf['epay_pid'];
			$key = $conf['epay_key'];
			$channel = "epay1";
		}
	}
	
	// 根据channel获取对应的version和RSA密钥
$version = 'v1';
$platform_public_key = '';
$merchant_private_key = '';

if ($channel == "epay1") {
    $version = $conf['epay_version'] ?? 'v1';
    $platform_public_key = $conf['epay_platform_public_key'] ?? '';
    $merchant_private_key = $conf['epay_merchant_private_key'] ?? '';
} elseif ($channel == "epay2") {
    $version = $conf['epay_version2'] ?? 'v1';
    $platform_public_key = $conf['epay_platform_public_key2'] ?? '';
    $merchant_private_key = $conf['epay_merchant_private_key2'] ?? '';
} elseif ($channel == "epay3") {
    $version = $conf['epay_version3'] ?? 'v1';
    $platform_public_key = $conf['epay_platform_public_key3'] ?? '';
    $merchant_private_key = $conf['epay_merchant_private_key3'] ?? '';
} elseif ($channel == "epay4") {
    $version = $conf['epay_version4'] ?? 'v1';
    $platform_public_key = $conf['epay_platform_public_key4'] ?? '';
    $merchant_private_key = $conf['epay_merchant_private_key4'] ?? '';
}

return array(
    "url" => empty($url) ? null : $url, 
    "pid" => empty($pid) ? null : $pid, 
    "key" => empty($key) ? null : $key, 
    "channel" => empty($channel) ? null : $channel,
    "version" => $version,
    "platform_public_key" => $platform_public_key,
    "merchant_private_key" => $merchant_private_key
);
}
function pay_api()
{
	global $conf;
	return $conf['epay_url'];
}