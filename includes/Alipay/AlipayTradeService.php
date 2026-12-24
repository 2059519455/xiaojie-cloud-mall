<?php
// 支付宝官方支付 · 自包含 SDK 兼容层（仅兜底

namespace Alipay;

class AlipayTradeService
{
    
    protected $cfg;

    public function __construct($config = array())
    {
        $this->cfg = is_array($config) ? $config : array();
        if (empty($this->cfg['gateway_url'])) {
            $this->cfg['gateway_url'] = 'https://openapi.alipay.com/gateway.do';
        }
        if (empty($this->cfg['charset']))     $this->cfg['charset'] = 'UTF-8';
        if (empty($this->cfg['sign_type']))   $this->cfg['sign_type'] = 'RSA2';
        if (!empty($this->cfg['app_cert_path']) || !empty($this->cfg['alipay_cert_path'])) {
            // 公钥模式与证书模式是两套不同的签名材料；本站后台默认填的是「支付宝公钥」
            throw new \Exception('检测到证书模式配置。当前兼容层仅支持公钥模式（后台填应用APPID/支付宝公钥/应用私钥），请改用公钥模式，或安装完整版支付宝官方 SDK。');
        }
    }

        // 密钥规范化：后台 textarea 里常粘的是「无 PEM 头的纯 base64」
    protected function pem($raw, $kind)
    {
        $raw = trim((string)$raw);
        if ($raw === '') throw new \Exception('支付宝密钥为空，请到后台「支付通道」补全应用私钥/支付宝公钥');
        if (strpos($raw, '-----BEGIN') !== false) return $raw;   // 已是 PEM

        $b64 = preg_replace('/\s+/', '', $raw);                   // 去掉换行/空格
        $lines = trim(chunk_split($b64, 64, "\n"));

        if ($kind === 'private') {
            // 先按 PKCS#8（BEGIN PRIVATE KEY）试，失败再按 PKCS#1（BEGIN RSA PRIVATE KEY）
            $pkcs8 = "-----BEGIN PRIVATE KEY-----\n" . $lines . "\n-----END PRIVATE KEY-----";
            if (openssl_pkey_get_private($pkcs8)) return $pkcs8;
            $pkcs1 = "-----BEGIN RSA PRIVATE KEY-----\n" . $lines . "\n-----END RSA PRIVATE KEY-----";
            if (openssl_pkey_get_private($pkcs1)) return $pkcs1;
            throw new \Exception('应用私钥格式无法识别（PKCS#1 / PKCS#8 均解析失败）。请检查是否把「应用私钥」错填成了「应用公钥」，或前后含多余字符');
        }
        return "-----BEGIN PUBLIC KEY-----\n" . $lines . "\n-----END PUBLIC KEY-----";
    }

        // 公共请求参数 + RSA2 签名
    protected function buildParams($method, $bizContent, $extra = array())
    {
        $params = array(
            'app_id'     => isset($this->cfg['app_id']) ? $this->cfg['app_id'] : '',
            'method'     => $method,
            'format'     => 'JSON',
            'charset'    => $this->cfg['charset'],
            'sign_type'  => $this->cfg['sign_type'],
            'timestamp'  => date('Y-m-d H:i:s'),
            'version'    => '1.0',
            'biz_content'=> is_string($bizContent) ? $bizContent
                : json_encode($bizContent, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        );
        if (!empty($this->cfg['notify_url'])) $params['notify_url'] = $this->cfg['notify_url'];
        if (!empty($this->cfg['return_url'])) $params['return_url'] = $this->cfg['return_url'];
        if (!empty($this->cfg['app_auth_token'])) $params['app_auth_token'] = $this->cfg['app_auth_token'];
        foreach ($extra as $k => $v) {
            if ($v !== '' && $v !== null) $params[$k] = $v;
        }
        if (empty($params['app_id'])) throw new \Exception('应用APPID为空，请到后台「支付通道」填写');
        $params['sign'] = $this->sign($params);
        return $params;
    }

    protected function toSignString($params)
    {
        // 【请求签名】支付宝开放平台 OpenAPI 网关（openapi.alipay.com/gateway.do）
        unset($params['sign']);
        ksort($params);
        $parts = array();
        foreach ($params as $k => $v) {
            if ($v === '' || $v === null || is_array($v)) continue;
            $parts[] = $k . '=' . $v;
        }
        return implode('&', $parts);
    }

    protected function sign($params)
    {
        $key = $this->pem(isset($this->cfg['app_private_key']) ? $this->cfg['app_private_key'] : '', 'private');
        $ok  = openssl_sign($this->toSignString($params), $signature, $key, OPENSSL_ALGO_SHA256);
        if (!$ok) throw new \Exception('RSA2 签名失败：openssl_sign 返回 false，请检查应用私钥');
        return base64_encode($signature);
    }

        // 回调验签（notify / return /
    public function check($params)
    {
        if (!is_array($params) || empty($params['sign'])) return false;
        $sign = $params['sign'];
        unset($params['sign'], $params['sign_type']);
        ksort($params);
        $parts = array();
        foreach ($params as $k => $v) {
            if ($v === '' || $v === null || is_array($v)) continue;
            $parts[] = $k . '=' . $v;
        }
        $pub = $this->pem(isset($this->cfg['alipay_public_key']) ? $this->cfg['alipay_public_key'] : '', 'public');
        $ret = openssl_verify(implode('&', $parts), base64_decode($sign), $pub, OPENSSL_ALGO_SHA256);
        return $ret === 1;
    }

        // 网关 HTTP 请求
    protected function httpPost($url, $params)
    {
        $body = http_build_query($params, '', '&', PHP_QUERY_RFC3986);
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, (!defined('SEC_TLS_ON') || SEC_TLS_ON === 1));
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, (!defined('SEC_TLS_ON') || SEC_TLS_ON === 1) ? 2 : 0);
            curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/x-www-form-urlencoded;charset=' . $this->cfg['charset']));
            $res = curl_exec($ch);
            $err = curl_error($ch);
            curl_close($ch);
            if ($res === false) throw new \Exception('请求支付宝网关失败：' . $err);
            return $res;
        }
        $ctx = stream_context_create(array('http' => array(
            'method'  => 'POST', 'timeout' => 30,
            'header'  => 'Content-Type: application/x-www-form-urlencoded;charset=' . $this->cfg['charset'],
            'content' => $body,
        )));
        $res = @file_get_contents($url, false, $ctx);
        if ($res === false) throw new \Exception('请求支付宝网关失败（curl 不可用且 stream 请求失败）');
        return $res;
    }

        // 调网关并取出 xxx_response 节点；非 10000 抛可诊断异常
    protected function call($method, $bizContent, $extra = array())
    {
        $params = $this->buildParams($method, $bizContent, $extra);
        $raw    = $this->httpPost($this->cfg['gateway_url'], $params);
        $data   = json_decode($raw, true);
        $node   = str_replace('.', '_', $method) . '_response';
        if (!is_array($data) || !isset($data[$node])) {
            $errNode = isset($data['error_response']) ? $data['error_response'] : null;
            $msg = $errNode ? (isset($errNode['sub_msg']) ? $errNode['sub_msg'] : (isset($errNode['msg']) ? $errNode['msg'] : '网关错误'))
                            : ('支付宝网关返回无法解析：' . mb_substr($raw, 0, 200));
            throw new \Exception($msg);
        }
        $r = $data[$node];
        if (isset($r['code']) && $r['code'] !== '10000') {
            $msg = (isset($r['sub_msg']) && $r['sub_msg'] !== '') ? $r['sub_msg'] : (isset($r['msg']) ? $r['msg'] : '未知错误');
            $e = new \Alipay\Aop\AlipayResponseException($msg . '（code=' . $r['code'] . '）');
            $e->setRetCode($r['code']);
            throw $e;
        }
        return $r;
    }

        // 生成自动提交的网关表单（pagePay / wapPay 用）
    protected function buildForm($method, $bizContent, $extra = array())
    {
        $params = $this->buildParams($method, $bizContent, $extra);
        $html = '<form id="alipaysubmit" name="alipaysubmit" action="'
              . htmlspecialchars($this->cfg['gateway_url'] . '?charset=' . rawurlencode($this->cfg['charset']), ENT_QUOTES, 'UTF-8')
              . '" method="POST">';
        foreach ($params as $k => $v) {
            $html .= '<input type="hidden" name="' . htmlspecialchars($k, ENT_QUOTES, 'UTF-8')
                   . '" value="' . htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8') . '"/>';
        }
        $html .= '<input type="submit" value="正在跳转到支付宝，请稍候..." style="display:none"/>';
        $html .= '</form><script>document.forms["alipaysubmit"].submit();</script>';
        return $html;
    }

        // 插件实际会调用的方法（对齐官方 SDK 的返回约定）

        // 补销售产品码 product_code
    protected function withProductCode($bizContent, $defaultCode)
    {
        if (!is_array($bizContent)) return $bizContent;
        if (!isset($bizContent['product_code']) || $bizContent['product_code'] === '') {
            $bizContent['product_code'] = $defaultCode;
        }
        return $bizContent;
    }

        // 电脑网站支付：返回自动提交表单 HTML
    public function pagePay($bizContent, $config = null)
    {
        return $this->buildForm('alipay.trade.page.pay',
            $this->withProductCode($bizContent, 'FAST_INSTANT_TRADE_PAY'));
    }

        // 手机网站支付：返回自动提交表单 HTML
    public function wapPay($bizContent, $config = null)
    {
        return $this->buildForm('alipay.trade.wap.pay',
            $this->withProductCode($bizContent, 'QUICK_WAP_WAY'));
    }

        // 当面付扫码：product_code 为可选，插件会按需自己设 QR_CODE_OFFLINE，这里不覆盖
    public function qrPay($bizContent, $config = null)
    {
        return $this->call('alipay.trade.precreate', $bizContent);
    }

        // JSAPI / 小程序支付：返回含 trade_no 的数组（该接口不要求 product_code）
    public function jsPay($bizContent, $config = null)
    {
        return $this->call('alipay.trade.create', $bizContent);
    }

        // APP 支付：官方 SDK 返回 orderInfo 字符串
    public function appPay($bizContent, $config = null)
    {
        $params = $this->buildParams('alipay.trade.app.pay',
            $this->withProductCode($bizContent, 'QUICK_MSECURITY_PAY'));
        return http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    }

        // 条码/扫码支付：返回交易结果数组
    public function scanPay($bizContent, $config = null)
    {
        return $this->call('alipay.trade.pay', $bizContent);
    }

        // 预授权冻结
    public function preAuthFreeze($bizContent, $config = null)
    {
        return $this->call('alipay.fund.auth.order.freeze', $bizContent);
    }

        // 查单：兼容官方 SDK 的 query($bizContent, $tradeNo) 两种签名
    public function query($bizContent = null, $tradeNo = null)
    {
        $biz = is_array($bizContent) ? $bizContent : array();
        if (empty($biz['out_trade_no']) && empty($biz['trade_no']) && $tradeNo) {
            $biz['out_trade_no'] = $tradeNo;
        }
        return $this->call('alipay.trade.query', $biz);
    }

    public function refund($bizContent, $config = null)
    {
        return $this->call('alipay.trade.refund', $bizContent);
    }

    public function close($bizContent, $config = null)
    {
        return $this->call('alipay.trade.close', $bizContent);
    }

    public function cancel($bizContent, $config = null)
    {
        return $this->call('alipay.trade.cancel', $bizContent);
    }

        // 账户余额查询（转账插件用）
    public function accountQuery($userId = null, $userType = 0)
    {
        $biz = array('alipay_user_id' => $userId);
        return $this->call('alipay.fund.account.query', $biz);
    }

    public function ereceiptApply($type, $orderId)
    {
        return $this->call('alipay.data.bill.ereceipt.apply', array('type' => $type, 'key' => $orderId));
    }

    public function ereceiptQuery($fileId)
    {
        return $this->call('alipay.data.bill.ereceipt.query', array('file_id' => $fileId));
    }

        // 转账（AlipayService::transfer 会转到这里）
    public function transfer($bizContent)
    {
        return $this->call('alipay.fund.trans.uni.transfer', $bizContent);
    }

        // 通用入口：未显式封装的网关方法也能走，避免「方法不存在」再抛 Error
    public function __call($name, $args)
    {
        $map = array(
            'transferQuery' => 'alipay.fund.trans.common.query',
            'orderQuery'    => 'alipay.trade.query',
        );
        if (isset($map[$name])) {
            return $this->call($map[$name], isset($args[0]) ? $args[0] : array());
        }
        throw new \Exception('兼容层未实现的支付宝接口：' . $name . '，请安装完整版官方 SDK');
    }
}
