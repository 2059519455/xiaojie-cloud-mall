<?php
namespace sup;

// 统一渲染与响应（全新），head/foot 保留模板路由兼容
class Render
{
    public static function head($title = '')
    {
        global $suprow, $conf, $cdnpublic, $cdnserver, $newuserhead, $newuserfoot;
        if ($title !== '') $GLOBALS['title'] = $title;
        require SUP_ROOT . 'head.php';
    }
    public static function foot() { require SUP_ROOT . 'foot.php'; }
    public static function json($code, $msg, $data = null)
    {
        @header('Content-Type: application/json; charset=UTF-8');
        $out = array('code' => $code, 'msg' => $msg);
        if ($data !== null) $out['data'] = $data;
        echo json_encode($out, JSON_UNESCAPED_UNICODE);
        exit;
    }
    public static function msg($text, $seconds = 3, $url = '')
    {
        if (function_exists('showmsg')) showmsg($text, $seconds);
        else { echo $text; if ($url) echo '<script>setTimeout(function(){location.href="' . $url . '"},' . ($seconds * 1000) . ')</script>'; exit; }
    }
}
