<?php
namespace lib;

/**
 * CsrfGuard - 轻量 CSRF 防护守卫（渐进覆盖、最小侵入、兼容历史调用）
 * - token 存 session；form 输出时注入隐藏域，HTML 页输出全局 JS 变量。
 * - check() 采用「携带即校验」策略：带 token 必匹配，未带回落同源 Referer。
 */
class CsrfGuard
{
    const PARAM = 'csrf_token';

    public static function token()
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }
        if (empty($_SESSION[self::PARAM]) || !is_string($_SESSION[self::PARAM])) {
            $_SESSION[self::PARAM] = bin2hex(random_bytes(16));
        }
        return $_SESSION[self::PARAM];
    }

    public static function field()
    {
        return '<input type="hidden" name="' . self::PARAM . '" value="' . self::token() . '">';
    }

    public static function check($token = null)
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }
        if ($token === null) {
            $token = isset($_POST[self::PARAM]) ? $_POST[self::PARAM]
                : (isset($_GET[self::PARAM]) ? $_GET[self::PARAM] : null);
        }
        $expect = isset($_SESSION[self::PARAM]) ? $_SESSION[self::PARAM] : null;
        if ($token !== null && is_string($token)) {
            if ($expect !== null && hash_equals((string)$expect, (string)$token)) {
                return true;
            }
            // 兼容旧机制：后台登录/站点任务等历史页面用 md5(session_id().SYS_KEY) 作 token，
            // 它们自身已做校验，全局守卫不应因两套 token 不一致而误拦。
            if (defined('SYS_KEY') && hash_equals(md5(session_id() . SYS_KEY), (string)$token)) {
                return true;
            }
            return false;
        }
        return function_exists('checkRefererHost') ? checkRefererHost() : false;
    }

    /** ob 回调：HTML 页注入全局 JS 变量 + POST 表单注入隐藏域（幂等） */
    public static function injectBuffer($buffer)
    {
        if (stripos($buffer, '<form') === false && stripos($buffer, '</head>') === false) {
            return $buffer;
        }
        $token = self::token();
        $out = $buffer;

        // 1) 注入全局 JS 变量（供前端 ajaxPrefilter 自动携带）
        if (stripos($out, '</head>') !== false && strpos($out, 'window.CSRF_TOKEN') === false) {
            $js = '<script>window.CSRF_TOKEN=' . json_encode($token) . ';</script>';
            $out = preg_replace('/<\/head>/i', $js . '</head>', $out, 1);
        }

        // 2) 注入 POST 表单隐藏域
        if (strpos($out, 'name="' . self::PARAM . '"') === false) {
            $field = '<input type="hidden" name="' . self::PARAM . '" value="' . $token . '">';
            $pattern = '/<form\b[^>]*\bmethod\s*=\s*["\']?post["\']?[^>]*>/i';
            $out = preg_replace_callback($pattern, function ($m) use ($field) {
                return $m[0] . $field;
            }, $out);
            if ($out === null) $out = $buffer;
        }
        return $out;
    }
}
