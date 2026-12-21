<?php
// API请求日志系统
class ApiLogger {
    private static $DB = null;

        // 日志方向
    const DIR_INBOUND  = 'inbound';   // 外部请求本系统API
    const DIR_OUTBOUND = 'outbound';  // 本系统请求外部对接站

    public static function init($DB) { 
        self::$DB = $DB; 
    }

        // 记录 API 请求日志（INBOUND - 外部请求本系统）
    public static function log($auth, $act, $req, $resp, $start = 0, $error = '') {
        if (!self::$DB) return;

        $cost = $start > 0 ? (int)((microtime(true) * 1000) - $start) : 0;
        $ip = self::getClientIp();
        $rq = json_encode($req, JSON_UNESCAPED_UNICODE); 
        $rp = json_encode($resp, JSON_UNESCAPED_UNICODE);

        // 截断过长数据
        if (strlen($rq) > 8000) $rq = substr($rq, 0, 8000) . '...[截断，原长' . strlen($rq) . ']';
        if (strlen($rp) > 8000) $rp = substr($rp, 0, 8000) . '...[截断，原长' . strlen($rp) . ']';

        // 提取响应状态码
        $respCode = -1;
        if (is_string($resp)) {
            $decoded = json_decode($resp, true);
            if (isset($decoded['code'])) $respCode = intval($decoded['code']);
        } elseif (is_array($resp) && isset($resp['code'])) {
            $respCode = intval($resp['code']);
        }
        $status = ($respCode === 1) ? 1 : 0;

        // 请求URL
        $requestUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://') 
                    . ($_SERVER['HTTP_HOST'] ?? 'localhost') 
                    . ($_SERVER['REQUEST_URI'] ?? '/api/index.php');

        self::$DB->exec(
            "INSERT INTO `shua_api_logs`
            (`zid`,`apikey_id`,`auth_type`,`act`,`direction`,`request_method`,`request_url`,`request_data`,`response_data`,`response_code`,`ip`,`user_agent`,`referer`,`cost_time`,`status`,`error_msg`,`shequ_id`,`shequ_type`,`created_at`) 
            VALUES(:z,:kid,:at,:act,:dir,:m,:url,:rq,:rp,:rc,:ip,:ua,:ref,:c,:s,:err,:sid,:stype,NOW())",
            [
                ':z'      => $auth['zid'] ?? 0,
                ':kid'    => $auth['key_id'] ?? 0,
                ':at'     => $auth['type'] ?? '',
                ':act'    => $act,
                ':dir'    => self::DIR_INBOUND,
                ':m'      => $_SERVER['REQUEST_METHOD'] ?? 'GET',
                ':url'    => $requestUrl,
                ':rq'     => $rq,
                ':rp'     => $rp,
                ':rc'     => $respCode,
                ':ip'     => $ip,
                ':ua'     => substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 512),
                ':ref'    => substr($_SERVER['HTTP_REFERER'] ?? '', 0, 512),
                ':c'      => $cost,
                ':s'      => $status,
                ':err'    => $error ? substr($error, 0, 1000) : '',
                ':sid'    => 0,
                ':stype'  => ''
            ]
        );
    }

        // 记录 OUTBOUND 日志（本系统请求外部对接站点）
    public static function logOutbound($url, $params, $response, $cost, $shequId = 0, $shequType = '', $error = '') {
        if (!self::$DB) return;

        $rq = json_encode($params, JSON_UNESCAPED_UNICODE);
        $rp = is_string($response) ? $response : json_encode($response, JSON_UNESCAPED_UNICODE);

        if (strlen($rq) > 8000) $rq = substr($rq, 0, 8000) . '...[截断]';
        if (strlen($rp) > 8000) $rp = substr($rp, 0, 8000) . '...[截断]';

        // 尝试解析响应状态
        $status = 0;
        $respCode = -1;
        $decoded = json_decode($rp, true);
        if ($decoded && isset($decoded['code'])) {
            $respCode = intval($decoded['code']);
            $status = ($respCode === 1 || $respCode === 0) ? 1 : 0;
        } elseif (strlen($rp) > 0 && strpos($rp, 'error') === false && strpos($rp, '失败') === false) {
            $status = 1;
        }

        self::$DB->exec(
            "INSERT INTO `shua_api_logs`
            (`zid`,`apikey_id`,`auth_type`,`act`,`direction`,`request_method`,`request_url`,`request_data`,`response_data`,`response_code`,`ip`,`user_agent`,`referer`,`cost_time`,`status`,`error_msg`,`shequ_id`,`shequ_type`,`created_at`) 
            VALUES(0,0,'','outbound',:dir,'POST',:url,:rq,:rp,:rc,'','','',:c,:s,:err,:sid,:stype,NOW())",
            [
                ':dir'    => self::DIR_OUTBOUND,
                ':url'    => substr($url, 0, 2048),
                ':rq'     => $rq,
                ':rp'     => $rp,
                ':rc'     => $respCode,
                ':c'      => $cost,
                ':s'      => $status,
                ':err'    => $error ? substr($error, 0, 1000) : '',
                ':sid'    => $shequId,
                ':stype'  => $shequType
            ]
        );
    }

        // 获取客户端IP
    private static function getClientIp() {
        if (isset($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            return trim(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0]);
        }
        if (isset($_SERVER['REMOTE_ADDR'])) {
            return $_SERVER['REMOTE_ADDR'];
        }
        return '';
    }
}
