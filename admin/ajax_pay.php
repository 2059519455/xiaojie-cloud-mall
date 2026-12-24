<?php
// 小杰云商城后台 · 支付配置异步接口
include "../includes/common.php";
if ($islogin != 1) exit(json_encode(array('code' => -1, 'msg' => '未登录')));
// 修复：CSRF 守卫，阻断跨站提交支付配置变更
if (!checkRefererHost()) exit(json_encode(array('code' => -1, 'msg' => '非法请求来源')));


require_once ROOT . 'includes/paycompat.php';
require_once ROOT . 'includes/lib/PayPlugin.php';
require_once ROOT . 'includes/lib/PayChannel.php';
require_once ROOT . 'includes/lib/PayType.php';
if (!defined('PAYPLUGIN_ROOT')) define('PAYPLUGIN_ROOT', ROOT . 'plugins/');

@header('Content-Type: application/json; charset=UTF-8');

$act = isset($_REQUEST['act']) ? $_REQUEST['act'] : '';

function json_out($code, $msg, $data = null)
{
    $r = array('code' => $code, 'msg' => $msg);
    if ($data !== null) $r['data'] = $data;
    exit(json_encode($r, JSON_UNESCAPED_UNICODE));
}

// 出错文件 + 行号 + 该行源码，便于定位语法错误
function errLoc($e)
{
    if (!$e || !method_exists($e, 'getFile')) return '';
    $file = $e->getFile();
    $line = intval($e->getLine());
    if (!$file || $line <= 0) return '';

    $src = '';
    if (is_readable($file)) {
        $lines = @file($file);
        if ($lines && isset($lines[$line - 1])) {
            $src = '　出错行内容：' . trim($lines[$line - 1]);
        }
    }
    $root = defined('ROOT') ? rtrim(str_replace('\\', '/', ROOT), '/') . '/' : '';
    $rel  = $root ? str_replace($root, '', str_replace('\\', '/', $file)) : $file;

    return '　【位置】' . ($rel ? $rel : $file) . ' 第 ' . $line . ' 行' . $src;
}

switch ($act) {

    case 'getPayType':
        $id  = intval($_GET['id']);
        $row = \lib\PayType::find($id);
        $row ? json_out(0, 'ok', $row) : json_out(-1, '支付方式不存在');
        break;

    case 'savePayType':
        $id   = intval($_POST['id']);
        $name = isset($_POST['name']) ? trim($_POST['name']) : '';
        if ($name == '' || empty($_POST['showname'])) json_out(-1, '调用值和显示名称不能为空');
        $data = array(
            'name'     => $name,
            'showname' => trim($_POST['showname']),
            'device'   => intval($_POST['device']),
            'status'   => intval($_POST['status']),
            'sort'     => intval($_POST['sort']),
        );
        \lib\PayType::save($data, $id) !== false
            ? json_out(0, '保存成功')
            : json_out(-1, '保存失败，调用值可能已存在');
        break;

    case 'setPayTypeStatus':
        $id = intval($_GET['id']);
        $st = intval($_GET['status']);
        \lib\PayType::setStatus($id, $st);
        json_out(0, $st ? '已开启' : '已关闭');
        break;

    case 'delPayType':
        \lib\PayType::delete(intval($_GET['id']));
        json_out(0, '删除成功');
        break;

    case 'getChannel':
        $row = \lib\PayChannel::find(intval($_GET['id']));
        if (!$row) json_out(-1, '通道不存在');
        if (!empty($row['config'])) {
            $extra = json_decode($row['config'], true);
            if (is_array($extra)) foreach ($extra as $k => $v) $row[$k] = $v;
        }
        json_out(0, 'ok', $row);
        break;

    case 'saveChannel':
        $id = intval($_POST['id']);
        $data = array(
            'plugin'   => preg_replace('/[^a-zA-Z0-9_]/', '', $_POST['plugin']),
            'name'     => trim($_POST['name']),
            'type'     => preg_replace('/[^a-zA-Z0-9_]/', '', $_POST['type']),
            'scene'    => intval(isset($_POST['scene']) ? $_POST['scene'] : 0),
            'status'   => intval($_POST['status']),
            'weight'   => intval($_POST['weight']),
            'minmoney' => floatval($_POST['minmoney']),
            'maxmoney' => floatval($_POST['maxmoney']),
        );
        foreach (array('appurl', 'appid', 'appkey', 'appsecret', 'appmchid', 'appswitch') as $k) {
            if (isset($_POST[$k])) $data[$k] = trim($_POST[$k]);
        }
        $info = \lib\PayPlugin::getConfig($data['plugin']);
        if ($info && !empty($info['inputs'])) {
            foreach ($info['inputs'] as $key => $cfg) {
                if (isset($_POST['extra'][$key])) $data[$key] = trim($_POST['extra'][$key]);
            }
        }
        // 插件 $info['select'] 的勾选项（已签约支付接口）
        if (isset($_POST['apptype_present'])) {
            $ap = isset($_POST['apptype']) ? $_POST['apptype'] : array();
            // 「已签约接口编号」手填框提交的是逗号分隔字符串（如 "2,3"），
            // 先拆成数组；复选框提交时本来就是数组，保持兼容。
            if (is_string($ap)) $ap = preg_split('/[\s,，]+/', trim($ap), -1, PREG_SPLIT_NO_EMPTY);
            if (!is_array($ap)) $ap = array($ap);
            $ap = array_map('strval', $ap);
            $ap = array_filter($ap, function ($v) { return preg_match('/^[0-9]+$/', $v); });
            $data['apptype'] = implode(',', array_values(array_unique($ap)));
        }
        if (!$data['plugin']) json_out(-1, '请选择支付插件');
        if (!$data['type'])   json_out(-1, '请选择支付方式');

        $res = \lib\PayChannel::save($data, $id);
        json_out(0, '保存成功', array('id' => $res));
        break;

    case 'setChannelStatus':
        global $DB;
        $id = intval($_GET['id']);
        $st = intval($_GET['status']);
        $DB->update('pay_channel', array('status' => $st), array('id' => $id));
        json_out(0, $st ? '已启用' : '已停用');
        break;

    case 'delChannel':
        \lib\PayChannel::delete(intval($_GET['id']));
        json_out(0, '删除成功');
        break;

    case 'pluginInputs':
        $name = preg_replace('/[^a-zA-Z0-9_]/', '', isset($_GET['plugin']) ? $_GET['plugin'] : '');
        $file = PAYPLUGIN_ROOT . $name . '/' . $name . '_plugin.php';

        if ($name === '') json_out(-1, '插件名为空');
        if (!file_exists($file)) {
            json_out(-1, '插件文件不存在：plugins/' . $name . '/' . $name . '_plugin.php');
        }

        // 捕获加载异常，把真实原因（含文件行号）返回给前端，避免只提示「服务器错误」
        ob_start();
        $info = null;
        $err  = null;
        try {
            $info = \lib\PayPlugin::getConfig($name);
        } catch (Exception $e) {
            $err = $e->getMessage();
        } catch (Throwable $e) {
            $err = $e->getMessage();
        }
        $noise = trim(ob_get_clean());

        if ($err !== null) {
            json_out(-1, '插件加载出错：' . $err . errLoc(isset($e) ? $e : null));
        }
        if (!$info) {
            json_out(-1, '插件无法读取（类或 $info 缺失）' . ($noise ? '；页面多余输出：' . substr($noise, 0, 120) : ''));
        }
        json_out(0, 'ok', $info);
        break;

    case 'syncPlugin':
        \lib\PayPlugin::updateAll();
        json_out(0, '已重新扫描，共 ' . count(\lib\PayPlugin::getList()) . ' 个插件');
        break;

    case 'delPlugin':
        $name = preg_replace('/[^a-zA-Z0-9_]/', '', $_GET['name']);
        \lib\PayPlugin::uninstall($name);
        json_out(0, '插件已卸载');
        break;

    default:
        json_out(-1, '未知操作');
}
