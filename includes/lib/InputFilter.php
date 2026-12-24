<?php
// 现代输入过滤：替代老旧的 360webscan / xss.php。
// 保留原有 SQLi/XSS 检测规则与 URL 白名单，代码集中可维护，去掉外部图片/回传/不当提示。
namespace lib;

class InputFilter
{
    // 过滤规则从独立配置文件加载（从原 360webscan 等价迁移，集中可维护）
    private static $rules = null;
    private static function rules()
    {
        if (self::$rules === null) {
            self::$rules = require dirname(__FILE__) . '/inputfilter_rules.php';
        }
        return self::$rules;
    }

    // URL 白名单（与原配置一致）：这些页面/动作放行，避免后台配置保存被误拦
    private static $whiteUrl = array(
        'shopedit.php' => 'my=edit_submit', '/shopedit.php' => 'my=add_submit',
        'message.php' => 'my=add_submit', '/message.php' => 'my=edit_submit',
        'article.php' => 'my=add_submit', '/article.php' => 'my=edit_submit',
        '/uset.php' => 'mod=site_n', '/ajax.php' => 'act=set',
        '/ajax_shop.php' => 'act=batchaddgoods',
    );

    /** 检查当前请求是否命中 URL 白名单 */
    private static function isWhite()
    {
        $path = isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '';
        $query = isset($_SERVER['QUERY_STRING']) ? $_SERVER['QUERY_STRING'] : '';
        foreach (self::$whiteUrl as $key => $val) {
            if (!empty($query) && !empty($val)) {
                if (stripos($path, $key) !== false && stripos($query, $val) !== false) return true;
            } elseif (empty($query) && empty($val)) {
                if (stripos($path, $key) !== false) return true;
            }
        }
        return false;
    }

    /** 递归展开数组值为字符串 */
    private static function flatten($arr)
    {
        if (!is_array($arr)) return (string)$arr;
        $out = array();
        foreach ($arr as $k => $v) {
            $out[] = (string)$k;
            $out[] = self::flatten($v);
        }
        return implode('', $out);
    }

    /** 拦截处理 */
    private static function stop($key, $value, $rule, $method)
    {
        $v = self::flatten($value);
        if (@preg_match('/' . $rule . '/is', $v) === 1 || @preg_match('/' . $rule . '/is', (string)$key) === 1) {
            $ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
            error_log('[InputFilter] 拦截 ' . $method . ' 来自 ' . $ip . ' 参数=' . (string)$key);
            http_response_code(403);
            exit('<!doctype html><meta charset="utf-8"><title>请求被拦截</title>'
                . '<div style="max-width:520px;margin:80px auto;font:14px/1.6 -apple-system,Arial;padding:24px;border:1px solid #e4e7ed;border-radius:8px">'
                . '<h3 style="color:#dc2626;margin:0 0 12px">安全拦截</h3>'
                . '请求参数包含不安全内容，已被本站安全策略拦截。如属正常操作请联系管理员。'
                . '</div>');
        }
    }

    /**
     * 执行输入过滤（在 common.php 早期调用）。
     * @param bool $enabled 总开关（可由安全中心 xss_filter 联动）
     */
    public static function run($enabled = true)
    {
        if (!$enabled || self::isWhite()) return;
        if (@ini_get('display_errors')) @ini_set('display_errors', '0');
        if (!empty($_GET))    foreach ($_GET as $k => $v)    self::stop($k, $v, self::rules()['get'], 'GET');
        if (!empty($_POST))   foreach ($_POST as $k => $v)   self::stop($k, $v, self::rules()['post'], 'POST');
        if (!empty($_COOKIE)) foreach ($_COOKIE as $k => $v) self::stop($k, $v, self::rules()['cookie'], 'COOKIE');
        $referer = isset($_SERVER['HTTP_REFERER']) ? array('HTTP_REFERER' => $_SERVER['HTTP_REFERER']) : array();
        if (!empty($referer)) foreach ($referer as $k => $v) self::stop($k, $v, self::rules()['post'], 'REFERRER');
    }
}
