<?php
// API认证核心
class ApiAuth {
    private $DB, $conf;

        // nonce 缓存时间（秒）
    const NONCE_TTL = 600;

        // 时间戳容差（秒）
    const TIMESTAMP_TOLERANCE = 300;

    public function __construct($DB, $conf) { 
        $this->DB = $DB; 
        $this->conf = $conf; 
    }

        // 获取频率限制值（从后台配置读取，默认100）
    private function getRateLimit() {
        $limit = isset($this->conf['api_rate_limit']) ? intval($this->conf['api_rate_limit']) : 100;
        if ($limit < 10) $limit = 10;
        if ($limit > 10000) $limit = 10000;
        return $limit;
    }

        // 主验证入口
    public function verify() {
        // 1. 账号密码认证（最高优先级，内部系统对接）
        if (!empty($_REQUEST['user']) && !empty($_REQUEST['pass'])) {
            return $this->verifyUserPass();
        }

        // 2. RSA 签名认证（高安全）
        if (!empty($_REQUEST['sign_type']) && strtoupper($_REQUEST['sign_type']) === 'RSA' && !empty($_REQUEST['sign'])) {
            if ($this->conf['api_rsa_enabled'] == '1') {
                $r = $this->verifyRsa();
                if ($r['success']) return $r;
                return $r; // RSA 失败直接返回，不降级
            }
            return ['success'=>false, 'code'=>-1, 'msg'=>'RSA签名对接已关闭'];
        }

        // 3. MD5 签名认证
        if (!empty($_REQUEST['apikey']) && !empty($_REQUEST['sign'])) {
            if ($this->conf['api_md5_enabled'] == '1') {
                $r = $this->verifyMd5();
                if ($r['success']) return $r;
                return $r; // MD5 失败直接返回
            }
            return ['success'=>false, 'code'=>-1, 'msg'=>'MD5签名对接已关闭'];
        }

        return ['success'=>false, 'code'=>-4, 'msg'=>'认证失败，请检查认证参数。支持方式：user+pass / apikey+sign(MD5) / zid+timestamp+sign_type=RSA+sign'];
    }

    //  账号密码认证 
    private function verifyUserPass() {
        $user = trim(daddslashes($_REQUEST['user'])); 
        $pass = trim(daddslashes($_REQUEST['pass']));
        if (empty($user) || empty($pass)) {
            return ['success'=>false, 'code'=>-5, 'msg'=>'用户名或密码不能为空'];
        }
        $row = $this->DB->getRow("SELECT * FROM `pre_site` WHERE `user`=:user LIMIT 1", [':user'=>$user]);
        if (!$row || $row['pwd'] !== $pass) {
            return ['success'=>false, 'code'=>-4, 'msg'=>'用户名或密码不正确'];
        }
        if ($row['status'] == 0) {
            return ['success'=>false, 'code'=>-4, 'msg'=>'该账户已被封禁'];
        }
        return [
            'success'=>true, 'code'=>1, 'msg'=>'认证成功',
            'zid'=>intval($row['zid']), 'type'=>'userpass',
            'userrow'=>$row, 'key_id'=>0
        ];
    }

    //  MD5 认证 
    private function verifyMd5() {
        $apikey = trim(daddslashes($_REQUEST['apikey'] ?? '')); 
        $timestamp = intval($_REQUEST['timestamp'] ?? 0); 
        $sign = trim(daddslashes($_REQUEST['sign'] ?? ''));

        if (empty($apikey) || empty($sign)) {
            return ['success'=>false, 'code'=>-5, 'msg'=>'MD5认证缺少必要参数(apikey, sign)'];
        }
        if (abs(time() - $timestamp) > self::TIMESTAMP_TOLERANCE) {
            return ['success'=>false, 'code'=>-1, 'msg'=>'请求已过期，请校准本地时间（允许误差±5分钟）'];
        }

        $keyRow = $this->DB->getRow("SELECT * FROM `pre_api_keys` WHERE `apikey`=:k LIMIT 1", [':k'=>$apikey]);
        if (!$keyRow) {
            return ['success'=>false, 'code'=>-4, 'msg'=>'API密钥不存在'];
        }
        if ($keyRow['status'] != 1) {
            return ['success'=>false, 'code'=>-4, 'msg'=>'API密钥已被禁用'];
        }

        // IP 白名单检查
        if (!empty($keyRow['ip_whitelist'])) { 
            $ips = explode(',', $keyRow['ip_whitelist']); 
            $ip = $this->getIp(); 
            if (!in_array($ip, $ips)) {
                return ['success'=>false, 'code'=>-4, 'msg'=>'当前IP('.$ip.')不在白名单内，请联系管理员添加'];
            }
        }

        // 频率限制检查（读取后台配置）
        $rateLimit = $this->getRateLimit();
        $rateCheck = $this->checkRateLimit('md5_' . $keyRow['id'], $rateLimit);
        if (!$rateCheck['allow']) {
            return ['success'=>false, 'code'=>-1, 'msg'=>'请求过于频繁，已超过限制('.$rateLimit.'次/分钟)，请稍后再试'];
        }

        $secret = $keyRow['secret']; 
        $expected = md5($apikey . $timestamp . $secret);

        // 构建签名字符串（兼容两种签名方式）
        $params = $_POST; 
        unset($params['sign']); 
        ksort($params); 
        $str = ''; 
        foreach ($params as $k=>$v) {
            if (is_array($v)) continue; 
            $str .= $k . '=' . $v . '&';
        } 
        $str = rtrim($str, '&');

        if ($sign !== $expected && $sign !== md5($str . $secret)) {
            return ['success'=>false, 'code'=>-4, 'msg'=>'MD5签名错误，请检查签名算法'];
        }

        $this->DB->exec("UPDATE `pre_api_keys` SET `last_used_at`=NOW(),`use_count`=`use_count`+1 WHERE `id`=:id", [':id'=>$keyRow['id']]);
        $userrow = $this->DB->getRow("SELECT * FROM `pre_site` WHERE `zid`=:zid LIMIT 1", [':zid'=>$keyRow['zid']]);

        return [
            'success'=>true, 'code'=>1, 'msg'=>'认证成功',
            'zid'=>intval($keyRow['zid']), 'type'=>'md5',
            'userrow'=>$userrow, 'key_id'=>$keyRow['id']
        ];
    }

    //  RSA 认证
    private function verifyRsa() {
        $zid = intval($_POST['zid'] ?? 0); 
        $timestamp = intval($_POST['timestamp'] ?? 0); 
        $sign = isset($_POST['sign']) ? trim($_POST['sign']) : '';
        $nonce = isset($_POST['nonce']) ? trim($_POST['nonce']) : '';

        // 参数完整性校验
        if ($zid <= 0) {
            return ['success'=>false, 'code'=>-5, 'msg'=>'RSA认证缺少zid参数'];
        }
        if (empty($sign)) {
            return ['success'=>false, 'code'=>-5, 'msg'=>'RSA认证缺少sign参数'];
        }
        if (empty($nonce)) {
            return ['success'=>false, 'code'=>-5, 'msg'=>'RSA认证缺少nonce参数。nonce为随机字符串（建议16位以上），每次请求必须唯一'];
        }
        if (strlen($nonce) < 8) {
            return ['success'=>false, 'code'=>-5, 'msg'=>'nonce长度不能少于8位'];
        }

        // 时间戳校验
        if (abs(time() - $timestamp) > self::TIMESTAMP_TOLERANCE) {
            return ['success'=>false, 'code'=>-1, 'msg'=>'请求已过期，请校准本地时间（允许误差±5分钟）。当前服务器时间：' . time()];
        }

        // nonce 防重放检查
        $nonceKey = 'api_nonce_' . md5($zid . '_' . $nonce);
        $nonceExists = $this->DB->getRow("SELECT 1 FROM `shua_api_nonce` WHERE `nonce_key`=:nk AND `expires_at`>NOW() LIMIT 1", [':nk'=>$nonceKey]);
        if ($nonceExists) {
            return ['success'=>false, 'code'=>-1, 'msg'=>'检测到重放攻击：nonce 已使用过，请更换新的 nonce 重新请求'];
        }

        // 频率限制检查（读取后台配置，不再写死）
        $rateLimit = $this->getRateLimit();
        $clientIp = $this->getIp();
        $rateCheck = $this->checkRateLimit('rsa_' . $zid . '_' . $clientIp, $rateLimit);
        if (!$rateCheck['allow']) {
            return ['success'=>false, 'code'=>-1, 'msg'=>'请求过于频繁，已超过限制('.$rateLimit.'次/分钟)，请稍后再试'];
        }

        // 查询商户信息
        $userrow = $this->DB->getRow("SELECT * FROM `pre_site` WHERE `zid`=:zid LIMIT 1", [':zid'=>$zid]);
        if (!$userrow) {
            return ['success'=>false, 'code'=>-4, 'msg'=>'商户不存在(zid=' . $zid . ')'];
        }
        if ($userrow['status'] == 0) {
            return ['success'=>false, 'code'=>-4, 'msg'=>'该账户已被封禁'];
        }

        // 查询 RSA 密钥
        $rsaRow = $this->DB->getRow("SELECT * FROM `pre_api_rsa` WHERE `zid`=:zid AND `status`=1 LIMIT 1", [':zid'=>$zid]);
        if (!$rsaRow) {
            return ['success'=>false, 'code'=>-4, 'msg'=>'该商户未配置RSA密钥，请先调用 rsainfo 接口生成密钥对'];
        }

        // 公钥格式处理
        $pubKeyRaw = trim($rsaRow['merchant_public_key']);
        $pubKeyRaw = str_replace(["\r", "\n", "\t", " "], "", $pubKeyRaw);
        if (empty($pubKeyRaw)) {
            return ['success'=>false, 'code'=>-5, 'msg'=>'商户公钥为空，请联系管理员重置密钥'];
        }

        // 构造 PEM 格式公钥
        $pem = "-----BEGIN PUBLIC KEY-----\n" . chunk_split($pubKeyRaw, 64, "\n") . "-----END PUBLIC KEY-----";
        $pubKeyId = openssl_pkey_get_public($pem);
        if (!$pubKeyId) {
            $err = '';
            while ($e = openssl_error_string()) $err .= $e . '; ';
            return ['success'=>false, 'code'=>-1, 'msg'=>'公钥格式错误，可能是密钥生成时出错，请重置密钥。错误：' . $err];
        }

        // 构建签名字符串
        $params = $_POST;
        unset($params['sign']);
        ksort($params);
        $signStr = '';
        foreach ($params as $k => $v) {
            if (is_array($v)) continue;
            $signStr .= $k . '=' . $v . '&';
        }
        $signStr = rtrim($signStr, '&');

        // Base64 解码签名
        $signBinary = base64_decode(str_replace(' ', '+', $sign));
        if ($signBinary === false) {
            return ['success'=>false, 'code'=>-4, 'msg'=>'签名Base64解码失败，请确保 sign 参数为有效的Base64字符串'];
        }

        // 执行验签
        $result = openssl_verify($signStr, $signBinary, $pubKeyId, OPENSSL_ALGO_SHA256);

        if ($result === 1) {
            // 验签成功：记录 nonce
            $this->DB->exec(
                "INSERT INTO `shua_api_nonce` (`nonce_key`, `zid`, `ip`, `expires_at`) VALUES (:nk, :zid, :ip, DATE_ADD(NOW(), INTERVAL " . self::NONCE_TTL . " SECOND)) ON DUPLICATE KEY UPDATE `expires_at`=DATE_ADD(NOW(), INTERVAL " . self::NONCE_TTL . " SECOND)",
                [':nk'=>$nonceKey, ':zid'=>$zid, ':ip'=>$clientIp]
            );

            $this->DB->exec("UPDATE `pre_api_rsa` SET `use_count`=`use_count`+1, `last_used_at`=NOW() WHERE `zid`=:zid", [':zid'=>$zid]);

            return [
                'success'=>true, 'code'=>1, 'msg'=>'认证成功',
                'zid'=>$zid, 'type'=>'rsa', 'userrow'=>$userrow
            ];
        } elseif ($result === 0) {
            return ['success'=>false, 'code'=>-4, 'msg'=>'RSA签名验证失败。请检查：(1)私钥是否正确 (2)签名参数是否完整 (3)参数排序是否正确 (4)时间戳是否准确'];
        } else {
            $err = '';
            while ($e = openssl_error_string()) $err .= $e . '; ';
            return ['success'=>false, 'code'=>-1, 'msg'=>'RSA验签过程出错：' . $err];
        }
    }

    //  频率限制（读取后台配置） 
        // 检查请求频率
    private function checkRateLimit($key, $limit) {
        $windowKey = 'ratelimit_' . md5($key) . '_' . date('YmdHi');

        $row = $this->DB->getRow("SELECT `count` FROM `pre_api_rate_limit` WHERE `window_key`=:wk LIMIT 1", [':wk'=>$windowKey]);
        if (!$row) {
            $this->DB->exec("INSERT INTO `pre_api_rate_limit` (`window_key`, `count`, `created_at`) VALUES (:wk, 1, NOW())", [':wk'=>$windowKey]);
            return ['allow'=>true, 'remain'=>$limit - 1];
        }

        if ($row['count'] >= $limit) {
            return ['allow'=>false, 'remain'=>0];
        }

        $this->DB->exec("UPDATE `pre_api_rate_limit` SET `count`=`count`+1 WHERE `window_key`=:wk", [':wk'=>$windowKey]);
        return ['allow'=>true, 'remain'=>$limit - $row['count'] - 1];
    }

    //  工具方法 
    private function getIp() {
        if (isset($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            return trim(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0]);
        }
        if (isset($_SERVER['REMOTE_ADDR'])) {
            return $_SERVER['REMOTE_ADDR'];
        }
        return '';
    }
}
