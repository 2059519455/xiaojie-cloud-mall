<?php
// 供货商商品操作接口（补齐历史断链）
require __DIR__ . '/bootstrap.php';

use sup\Auth;
use sup\Goods;
use sup\Render;
use sup\Audit;

@header('Content-Type: application/json; charset=UTF-8');
if (!checkRefererHost()) Render::json(403, 'Forbidden');
if (!Auth::isLogin()) Render::json(-1, '未登录');

$sid = Auth::sid();
$act = isset($_GET['act']) ? daddslashes($_GET['act']) : '';

switch ($act) {
case 'setActive':
    $tid = intval(isset($_GET['tid']) ? $_GET['tid'] : 0);
    $active = intval(isset($_GET['active']) ? $_GET['active'] : 0);
    if (!Goods::ownTool($sid, $tid)) Render::json(-1, '商品不存在或无权限');
    Goods::setActive($sid, $tid, $active);
    Audit::log($sid, 'goods_active', ($active ? '上架' : '下架') . '商品#' . $tid, $clientip);
    Render::json(0, 'succ');
break;

case 'setToolSort':
    $tid = intval(isset($_GET['tid']) ? $_GET['tid'] : 0);
    $cid = intval(isset($_GET['cid']) ? $_GET['cid'] : 0);
    $sort = intval(isset($_GET['sort']) ? $_GET['sort'] : 0);
    if (!Goods::ownTool($sid, $tid)) Render::json(-1, '商品不存在或无权限');
    Goods::setSort($sid, $cid, $tid, $sort);
    Render::json(0, 'succ');
break;

default:
    Render::json(-4, 'No Act');
}
