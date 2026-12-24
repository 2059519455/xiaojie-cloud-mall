<?php
// 小杰云商城 · 短信插件引擎（SmsPlugin）

namespace lib;

use Exception;

class SmsPlugin
{
        // 插件根目录（与支付插件共用 plugins/）
    public static function root()
    {
        if (defined('SMSPLUGIN_ROOT')) return SMSPLUGIN_ROOT;
        $root = defined('ROOT') ? ROOT : dirname(dirname(__DIR__)) . '/';
        return $root . 'plugins/';
    }

        // 扫描 sms_ 前缀的短信插件目录
    public static function getList()
    {
        $dir = self::root();
        $list = array();
        if (!is_dir($dir)) return $list;
        $items = @scandir($dir);
        if (!$items) return $list;
        foreach ($items as $file) {
            if ($file == '.' || $file == '..' || strpos($file, '.') !== false) continue;
            if (strpos($file, 'sms_') !== 0) continue; // 只认 sms_ 开头
            $sub = rtrim($dir, '/') . '/' . $file . '/';
            if (!is_dir($sub)) continue;
            if (file_exists($sub . $file . '_plugin.php')) {
                $list[] = $file;
                continue;
            }
            $found = @glob($sub . '*_plugin.php');
            if (!empty($found)) $list[] = $file;
        }
        $list = array_unique($list);
        sort($list);
        return $list;
    }

        // 读取插件声明 $info
    public static function getConfig($name)
    {
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $name)) return false;
        $filename = self::root() . $name . '/' . $name . '_plugin.php';
        $classname = '\\' . $name . '_plugin';
        if (!file_exists($filename)) return false;
        if (!class_exists($classname, false)) {
            include_once $filename;
        }
        if (class_exists($classname, false) && property_exists($classname, 'info')) {
            $info = $classname::$info;
            if (!isset($info['name'])) $info['name'] = $name;
            if (!isset($info['showname'])) $info['showname'] = $name;
            if (!isset($info['inputs'])) $info['inputs'] = array();
            return $info;
        }
        return false;
    }

    public static function exists($name)
    {
        return file_exists(self::root() . $name . '/' . $name . '_plugin.php');
    }

        // 调用插件发送短信
    public static function send($name, $config, $phone, $content, $ctx = array())
    {
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $name)) return array('code' => -1, 'msg' => '插件名不合法');
        $filename = self::root() . $name . '/' . $name . '_plugin.php';
        $classname = '\\' . $name . '_plugin';
        if (!file_exists($filename)) return array('code' => -1, 'msg' => '短信插件不存在：' . $name);
        if (!class_exists($classname, false)) include_once $filename;
        if (!class_exists($classname, false)) return array('code' => -1, 'msg' => '插件类不存在：' . $classname);
        if (!method_exists($classname, 'send')) return array('code' => -1, 'msg' => '插件未实现 send() 方法');
        try {
            $res = call_user_func(array($classname, 'send'), $config, $phone, $content, $ctx);
            if (is_array($res) && isset($res['code'])) return $res;
            return array('code' => 0, 'msg' => 'ok', 'data' => $res);
        } catch (Exception $e) {
            return array('code' => -1, 'msg' => $e->getMessage());
        } catch (Throwable $e) {
            return array('code' => -1, 'msg' => $e->getMessage());
        }
    }

        // 通用 HTTP 请求（插件 SDK 复用，优先 curl）
    public static function http($url, $post = null, $headers = array(), $timeout = 15)
    {
        if (function_exists('curl_init')) {
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, (!defined('SEC_TLS_ON') || SEC_TLS_ON === 1));
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, (!defined('SEC_TLS_ON') || SEC_TLS_ON === 1) ? 2 : 0);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            if ($post !== null) {
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, $post);
            }
            if (!empty($headers)) curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            $body = curl_exec($ch);
            $err = curl_error($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($body === false) return array('code' => -1, 'msg' => '请求失败：' . $err, 'http' => $code);
            return array('code' => 0, 'body' => $body, 'http' => $code);
        }
        // stream 兜底
        $opts = array('http' => array('timeout' => $timeout, 'ignore_errors' => true));
        if ($post !== null) {
            $opts['http']['method'] = 'POST';
            $opts['http']['content'] = $post;
        }
        if (!empty($headers)) $opts['http']['header'] = implode("\r\n", $headers);
        $ctx = stream_context_create($opts);
        $body = @file_get_contents($url, false, $ctx);
        if ($body === false) return array('code' => -1, 'msg' => '请求失败');
        return array('code' => 0, 'body' => $body, 'http' => 200);
    }

        // 卸载（删除插件目录）
    public static function uninstall($name)
    {
        $dir = self::root() . $name . '/';
        if (!is_dir($dir)) return false;
        self::deldir($dir);
        return !is_dir($dir);
    }

    public static function deldir($dir)
    {
        if (!is_dir($dir)) return;
        $handle = opendir($dir);
        while (false !== ($f = readdir($handle))) {
            if ($f == '.' || $f == '..') continue;
            $p = $dir . $f;
            is_dir($p) ? self::deldir($p . '/') : @unlink($p);
        }
        closedir($handle);
        @rmdir($dir);
    }
}
