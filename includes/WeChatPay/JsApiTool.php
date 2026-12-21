<?php
namespace WeChatPay;

// 微信 JSAPI 网页授权取 openid 工具（本轮新增）
class JsApiTool
{
    private $appid;
    private $appsecret;

    public function __construct($appid, $appsecret = '')
    {
        $this->appid     = trim((string)$appid);
        $this->appsecret = trim((string)$appsecret);
    }

        // 网页授权入口：没有 code 就跳转，有 code 就直接换 openid
    public function GetOpenid()
    {
        $code = isset($_GET['code']) ? trim($_GET['code']) : '';
        if ($code !== '') return $this->openidFromCode($code);

        $redirect = $this->currentUrl();
        $url = 'https://open.weixin.qq.com/connect/oauth2/authorize'
            . '?appid=' . urlencode($this->appid)
            . '&redirect_uri=' . urlencode($redirect)
            . '&response_type=code&scope=snsapi_base&state=JSAPI#wechat_redirect';
        if (!headers_sent()) header('Location: ' . $url);
        exit;
    }

        // 小程序 / 已有 code 时直接换 openid
    public function AppGetOpenid($code)
    {
        return $this->openidFromCode(trim((string)$code));
    }

        // 用 code 换取 openid（snsapi_base 不需要用户点确认）
    private function openidFromCode($code)
    {
        if ($code === '' || $this->appid === '') return '';
        $url = 'https://api.weixin.qq.com/sns/oauth2/access_token'
            . '?appid=' . urlencode($this->appid)
            . '&secret=' . urlencode($this->appsecret)
            . '&code=' . urlencode($code)
            . '&grant_type=authorization_code';
        $raw = $this->httpGet($url);
        $d = json_decode($raw, true);
        if (is_array($d) && !empty($d['openid'])) return $d['openid'];
        return '';
    }

        // 当前完整 URL（用于授权回跳，保留原有 query）
    private function currentUrl()
    {
        $https = (isset($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off')
            || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
            || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443);
        $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
        $uri  = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/';
        return ($https ? 'https://' : 'http://') . $host . $uri;
    }

    private function httpGet($url)
    {
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, array(
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 10,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
            ));
            $r = curl_exec($ch);
            curl_close($ch);
            if ($r !== false) return $r;
        }
        $ctx = stream_context_create(array('http' => array('timeout' => 10)));
        $r = @file_get_contents($url, false, $ctx);
        return $r === false ? '' : $r;
    }
}
