<?php
// 我的优惠券
include("../includes/common.php");
$title = '我的优惠券';

// 券码兑换 / 领取（AJAX 接口）
$my = isset($_GET['my']) ? trim($_GET['my']) : 'list';

if ($my == 'receive' && $_SERVER['REQUEST_METHOD'] == 'POST') {
    // 丢弃此前所有已缓冲/已输出的内容，保证响应体是纯净的 JSON
    while (ob_get_level() > 0) {
        @ob_end_clean();
    }
    if (!headers_sent()) {
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store, no-cache, must-revalidate');
    }
    if ($islogin2 != 1) {
        exit(json_encode(array('code' => -1, 'msg' => '请先登录后再兑换')));
    }
    $cid  = isset($_POST['cid']) ? intval($_POST['cid']) : 0;
    $code = isset($_POST['code']) ? trim(daddslashes($_POST['code'])) : '';
    $res  = array('code' => -1, 'msg' => '兑换失败');
    try {
        $couponSrv = new \lib\Coupon();
        // 第 6 个参数 strictCode=true：券码模式（卡密式）的券不能直接领，必须凭券码兑换
        $res = $cid > 0
            ? $couponSrv->receive($cid, $userrow['zid'], $userrow['zid'], $code, false, true)
            : $couponSrv->receiveByCode($code, $userrow['zid'], $userrow['zid']);
    } catch (Exception $e) {
        $res = array('code' => -1, 'msg' => '兑换异常：' . $e->getMessage());
    } catch (Throwable $e) {
        $res = array('code' => -1, 'msg' => '兑换异常：' . $e->getMessage());
    }
    if (!is_array($res)) {
        $res = array('code' => -1, 'msg' => '兑换失败');
    }
    if (!isset($res['code'])) {
        $res['code'] = -1;
    }
    if (!isset($res['msg']) || $res['msg'] === '') {
        $res['msg'] = ($res['code'] == 0) ? '兑换成功' : '兑换失败';
    }
    exit(json_encode($res, JSON_UNESCAPED_UNICODE));
}

// 以下是正常页面渲染，才需要页头
include './head.php';
if ($islogin2 == 1) {
} else exit("<script language='javascript'>window.location.href='./login.php';</script>");

$couponSrv = new \lib\Coupon();
$status    = isset($_GET['status']) ? $_GET['status'] : 'all';
$statusSql = ($status === 'all' || $status === '') ? null : intval($status);
$myCoupons = $couponSrv->getUserCoupons($userrow['zid'], $statusSql);

$unused  = 0;
$used    = 0;
$expired = 0;
foreach ($myCoupons as $c) {
    if (intval($c['status']) == 0) $unused++;
    elseif (intval($c['status']) == 1) $used++;
    else $expired++;
}
?>
<style>
.coupon-stat{display:flex;gap:10px;margin-bottom:14px;}
.coupon-stat .box{flex:1;background:#fff;border-radius:8px;padding:12px 8px;text-align:center;border:1px solid #e6e9f0;}
.coupon-stat .num{font-size:20px;font-weight:700;color:#3482FF;line-height:1.2;}
.coupon-stat .lbl{font-size:12px;color:#888;margin-top:4px;}
.coupon-item{background:#fff;border:1px solid #e6e9f0;border-radius:8px;margin-bottom:10px;display:flex;overflow:hidden;position:relative;}
.coupon-left{width:110px;flex-shrink:0;background:linear-gradient(135deg,#FF7A55,#FF4E6A);color:#fff;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:12px 6px;}
.coupon-left .val{font-size:22px;font-weight:700;line-height:1.1;}
.coupon-left .cond{font-size:11px;opacity:.9;margin-top:4px;}
.coupon-right{flex:1;padding:12px 14px;min-width:0;}
.coupon-right .name{font-size:14px;font-weight:600;color:#333;margin-bottom:4px;word-break:break-all;}
.coupon-right .meta{font-size:12px;color:#999;line-height:1.6;}
.coupon-item.disabled{opacity:.6;}
.coupon-item.disabled .coupon-left{background:linear-gradient(135deg,#C7CCD4,#A8AFBA);}
.badge-pos{position:absolute;right:10px;top:10px;font-size:11px;padding:2px 7px;border-radius:9px;}
.redeem-box{background:#fff;border:1px solid #e6e9f0;border-radius:8px;padding:12px;margin-bottom:12px;display:flex;gap:8px;flex-wrap:wrap;}
.redeem-box input{flex:1;min-width:140px;border:1px solid #e3e6ec;border-radius:6px;padding:8px 10px;font-size:13px;outline:none;}
.redeem-box button{border:none;background:#3482FF;color:#fff;border-radius:6px;padding:8px 16px;font-size:13px;}
.btn-gift{display:inline-flex;align-items:center;gap:4px;background:#fff8e6;border:1px solid #ffd591;color:#d46b08;border-radius:6px;padding:8px 12px;font-size:13px;text-decoration:none;white-space:nowrap;}
.btn-gift:hover,.btn-gift:focus{background:#ffe7ba;color:#d46b08;text-decoration:none;}
.coupon-tabs{display:flex;gap:8px;margin-bottom:12px;}
.coupon-tabs a{flex:1;text-align:center;background:#fff;border:1px solid #e6e9f0;border-radius:6px;padding:7px 0;font-size:13px;color:#666;text-decoration:none;}
.coupon-tabs a.on{background:#3482FF;color:#fff;border-color:#3482FF;}
.coupon-empty{text-align:center;padding:40px 10px;color:#999;background:#fff;border:1px solid #e6e9f0;border-radius:8px;}
</style>

<div class="wrapper">
	<div class="col-sm-12">
		<div class="panel panel-default">
			<div class="panel-heading font-bold">我的优惠券</div>
			<div class="panel-body">

				<div class="coupon-stat">
					<div class="box"><div class="num"><?php echo $unused?></div><div class="lbl">可用</div></div>
					<div class="box"><div class="num"><?php echo $used?></div><div class="lbl">已使用</div></div>
					<div class="box"><div class="num"><?php echo $expired?></div><div class="lbl">已失效</div></div>
				</div>

				<div class="redeem-box">
					<input type="text" id="coupon_code" placeholder="输入优惠券券码兑换">
					<button type="button" onclick="redeemCode()">兑换</button>
					<a href="../?mod=coupon" class="btn-gift" title="领券中心"><i class="fa fa-gift"></i> 领券中心</a>
				</div>

				<div class="coupon-tabs">
					<a href="?status=all" class="<?php echo $status=='all'?'on':''?>">全部</a>
					<a href="?status=0" class="<?php echo $status==='0'?'on':''?>">可用</a>
					<a href="?status=1" class="<?php echo $status==='1'?'on':''?>">已使用</a>
					<a href="?status=2" class="<?php echo $status==='2'?'on':''?>">已失效</a>
				</div>

				<?php if (empty($myCoupons)) { ?>
				<div class="coupon-empty">
					<div style="font-size:40px;color:#dcdfe6;"><i class="fa fa-ticket"></i></div>
					<p>你还没有优惠券</p>
					<p><a href="../?mod=coupon">去领券中心看看 →</a></p>
				</div>
				<?php } else { ?>
					<?php foreach ($myCoupons as $c) {
						$disabled   = intval($c['status']) != 0;
						$statusText = intval($c['status']) == 0 ? '可用' : (intval($c['status']) == 1 ? '已使用' : '已失效');
						$cond       = floatval($c['min_amount']) > 0 ? ('满¥' . number_format($c['min_amount'], 2, '.', '') . '可用') : '无门槛';
					?>
					<div class="coupon-item <?php echo $disabled ? 'disabled' : ''?>">
						<div class="coupon-left">
							<div class="val"><?php echo htmlspecialchars($c['discount_text'])?></div>
							<div class="cond"><?php echo $cond?></div>
						</div>
						<div class="coupon-right">
							<div class="name"><?php echo htmlspecialchars($c['name'])?></div>
							<div class="meta">
								类型：<?php echo htmlspecialchars($c['type_text'])?><br>
								有效期：<?php echo !empty($c['expire_time']) && $c['expire_time'] != '0000-00-00 00:00:00' ? substr($c['expire_time'], 0, 16) : '长期'?>
								<?php if (!empty($c['use_time']) && $c['use_time'] != '0000-00-00 00:00:00') { ?><br>使用时间：<?php echo substr($c['use_time'], 0, 16)?><?php } ?>
							</div>
						</div>
						<span class="badge-pos" style="background:<?php echo $disabled ? '#eee;color:#999' : '#e8f2ff;color:#3482FF'?>;"><?php echo $statusText?></span>
					</div>
					<?php } ?>
				<?php } ?>

				<div style="text-align:center;margin:18px 0;">
					<a href="../?mod=coupon" class="btn btn-primary btn-sm"><i class="fa fa-gift"></i> 去领券中心领取更多</a>
				</div>

			</div>
		</div>
	</div>
</div>

<script>
function redeemCode() {
	var code = ($('#coupon_code').val() || '').replace(/^\s+|\s+$/g, '');
	if (code === '') { layer.msg('请输入券码'); return; }
	var ii = layer.load(2, {shade: [0.1, '#fff']});
	$.ajax({
		type: 'POST',
		url: 'coupon.php?my=receive',
		data: {code: code},
		dataType: 'text',          // 先按纯文本接收，自己解析：
		                           // 万一服务端混进了 HTML/警告，也不会被判成"请求失败"
		success: function (text) {
			layer.close(ii);
			var res = null;
			try {
				res = JSON.parse(text);
			} catch (e) {
				// 从混杂内容里抠出最后一段 {...} 试试
				var m = String(text).match(/\{[\s\S]*\}/);
				if (m) {
					try { res = JSON.parse(m[0]); } catch (e2) { res = null; }
				}
			}
			if (res && typeof res.code !== 'undefined') {
				layer.msg(res.msg || (res.code === 0 ? '兑换成功' : '兑换失败'));
				if (String(res.code) === '0') {
					setTimeout(function(){ location.reload(); }, 900);
				}
			} else {
				// 解析不出来：服务端可能报错了，但也可能券已到账，引导刷新确认
				layer.msg('响应异常，请刷新页面确认是否兑换成功');
				setTimeout(function(){ location.reload(); }, 1500);
			}
		},
		error: function (xhr) {
			layer.close(ii);
			// 券可能已经发放成功，只是回包有问题 —— 刷新一下最准
			layer.msg('网络异常，正在刷新确认结果');
			setTimeout(function(){ location.reload(); }, 1200);
		}
	});
}
</script>
<?php include './foot.php';?>
</body>
</html>
