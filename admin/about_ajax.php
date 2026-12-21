<?php
// 小杰云商城 - 「关于程序 · 赞赏支持」数据接口
include("../includes/common.php");
require_once __DIR__ . '/includes/SponsorClient.php';

@header('Content-Type: application/json; charset=UTF-8');
error_reporting(0);

if (function_exists('set_time_limit')) @set_time_limit(45);

$act = isset($_GET['act']) ? trim($_GET['act']) : '';

if ($islogin != 1) {
    exit(json_encode(array('code' => -1, 'msg' => '请先登录后台'), JSON_UNESCAPED_UNICODE));
}
if (function_exists('checkRefererHost') && !checkRefererHost()) {
    exit(json_encode(array('code' => 403, 'msg' => '来源校验失败'), JSON_UNESCAPED_UNICODE));
}
adminpermission('set', 2);

$client = new SponsorClient($DB);

function sponsor_ok($data = array(), $extra = array())
{
    $out = array('code' => 0, 'msg' => 'ok', 'data' => $data);
    if ($extra) $out = array_merge($out, $extra);
    exit(json_encode($out, JSON_UNESCAPED_UNICODE));
}

function sponsor_fail($msg)
{
    exit(json_encode(array('code' => -1, 'msg' => $msg), JSON_UNESCAPED_UNICODE));
}

// 打包前端渲染所需的完整数据
function sponsor_payload(SponsorClient $client, $info, $tiers, $qr, $version)
{
    return array(
        'info'    => $info,
        'tiers'   => $tiers,
        'qrcode'  => $qr,
        'version' => $version,
        'stats'   => $client->stats(),
        'config'  => $client->cfg(),
        'last_sync' => $client->lastSyncTime(),
                // 生产环境不暴露内部错误详情，仅给一个标记供前端提示
        'db_warn' => $client->dbError ? 1 : 0,
    );
}

switch ($act) {

        // 首屏：最多 5 秒，超时用本地缓存，保证秒开
    case 'boot':
        $client->setBudget(5);

        $forced = $client->tickSync();
        $need   = $client->needSync();
        $do     = ($forced || $need);

        $info   = $client->getInfo($do);
        $tiers  = $client->getTiers($do);
        $ver    = $client->getVersion($do);
        $donors = $client->getDonors($do);

        $qr = array('data' => array(), 'source' => 'none', 'time' => '', 'error' => '');
        if (!empty($tiers['data'])) {
            $first = $tiers['data'][0];
            $qr = $client->getQrcode($first['remote_id'], floatval($first['amount']), $do, 4);
        }

                // boot 已经完整同步过就不再让前端重复拉一次；
        // 只有在预算耗尽或某项失败时才交给 sync 用更长预算补一次
        $complete = ($info['source'] === 'remote')
                 && ($tiers['source'] === 'remote')
                 && ($ver['source'] === 'remote')
                 && ($donors['source'] === 'remote');

        sponsor_ok(sponsor_payload($client, $info, $tiers, $qr, $ver), array(
            'need_sync' => ($do && !$complete) ? 1 : 0,
        ));
        break;

        // 后台补同步：页面渲染后单独调用，最多 14 秒
    case 'sync':
        $client->setBudget(14);

        $info   = $client->getInfo(true);
        $tiers  = $client->getTiers(true);
        $ver    = $client->getVersion(true);
        $donors = $client->getDonors(true);

        $qr = array('data' => array(), 'source' => 'none', 'time' => '', 'error' => '');
        if (!empty($tiers['data'])) {
            $first = $tiers['data'][0];
            $qr = $client->getQrcode($first['remote_id'], floatval($first['amount']), true, 5);
        }

        $ok = ($info['source'] === 'remote') || ($tiers['source'] === 'remote')
            || ($ver['source'] === 'remote') || ($donors['source'] === 'remote');
        $msg = $ok ? '已同步最新数据' : '暂时无法连接开发者服务器，当前展示最近一次缓存';

        sponsor_ok(sponsor_payload($client, $info, $tiers, $qr, $ver), array(
            'need_sync' => 0,
            'msg' => $msg,
        ));
        break;

        // 单独刷新版本信息（走版本管理接口）
    case 'get_version':
        $force = isset($_GET['force']) && intval($_GET['force']) == 1;
        $client->setBudget($force ? 10 : 4);
        sponsor_ok($client->getVersion($force));
        break;

        // 赞赏名单
    case 'get_donors':
        $page  = isset($_GET['page']) ? intval($_GET['page']) : 1;
        $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 20;
        $kw    = isset($_GET['kw']) ? trim($_GET['kw']) : '';
        $item  = isset($_GET['item']) ? trim($_GET['item']) : '';
        $order = isset($_GET['order']) ? trim($_GET['order']) : 'time';
        $res = $client->localDonors($page, $limit, $kw, $item, $order);
        sponsor_ok(array(
            'list'  => $res['list'],
            'total' => $res['total'],
            'pages' => $res['pages'],
            'page'  => $res['page'],
            'limit' => $res['limit'],
            'stats' => $client->stats(),
        ));
        break;

        // 收款码 / 付款码
    case 'get_qrcode':
        $tierId = isset($_GET['tier_id']) ? trim($_GET['tier_id']) : '';
        $amount = isset($_GET['amount']) ? floatval($_GET['amount']) : 0;
        $force  = isset($_GET['force']) && intval($_GET['force']) == 1;
        $client->setBudget($force ? 8 : 3);
        sponsor_ok($client->getQrcode($tierId, $amount, $force, 5));
        break;

        // 清空本地缓存
    case 'clear':
        $client->clearCache();
        sponsor_ok(array(), array('msg' => '本地缓存已清空'));
        break;

    default:
        sponsor_fail('未知操作');
}
