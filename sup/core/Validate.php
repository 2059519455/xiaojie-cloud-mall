<?php
namespace sup;

// 统一入参校验（全新）
class Validate
{
    public static function str($key, $default = '', $method = 'post')
    {
        $src = $method === 'get' ? $_GET : $_POST;
        if (!isset($src[$key])) return $default;
        $v = trim(strip_tags((string)$src[$key]));
        return $v === '' ? $default : $v;
    }
    public static function int($key, $default = 0, $method = 'post')
    {
        $src = $method === 'get' ? $_GET : $_POST;
        return isset($src[$key]) ? intval($src[$key]) : $default;
    }
    public static function num($key, $default = 0, $method = 'post')
    {
        $v = self::str($key, '', $method);
        return is_numeric($v) ? floatval($v) : $default;
    }
    public static function money($key, $default = 0, $method = 'post') { return max(0, round(self::num($key, $default, $method), 2)); }
    public static function phone($v) { $v = preg_replace('/\D/', '', (string)$v); return preg_match('/^1[3-9]\d{9}$/', $v) ? $v : ''; }
    public static function email($v) { return filter_var((string)$v, FILTER_VALIDATE_EMAIL) ? (string)$v : ''; }
}
