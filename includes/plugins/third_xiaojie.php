<?php
namespace plugins;

// 小杰云商城对接插件 V4.0（加强版）
class third_xiaojie{

    private $config = [];

    static public $info = [
        'name'        => 'third_xiaojie',
        'type'        => 'third',
        'title'       => '小杰云商城对接',
        'author'      => '小杰云商城',
        'version'     => '4.0',
        'link'        => '',
        'sort'        => 33,
        'showedit'    => false,
        'showip'      => false,
        'batchgoods'  => true,
        'pricejk'     => 1,
        'input' => [
            'url' => '网站域名',
            'auth_type' => ['userpass'=>'用户名密码', 'md5'=>'MD5签名', 'rsa'=>'RSA签名'],
            'username' => '登录账号 / API Key / ZID',
            'password' => '登录密码 / Secret / 私钥',
            'paypwd' => false,
            'paytype' => false,
        ],
    ];

    public function __construct($config)
    {
        $this->config = $config;
    }

        // 解析认证配置
    // 格式：password 可为 "rsa|私钥" 或 "md5|secret" 或纯文本密码
    private function parseAuthConfig(){
        $authType = 'userpass';
        $username = $this->config['username'];
        $password = $this->config['password'];
        if(strpos($password, '|') !== false){
            $parts = explode('|', $password, 2);
            $authType = $parts[0];
            $password = $parts[1];
        }
        return [
            'auth_type' => $authType,
            'username'  => $username,
            'password'  => $password,
        ];
    }

        // 清理私钥：去掉换行、空格、制表符（只兼容纯 base64）
    private function cleanKey($key){
        return trim(str_replace(["\r", "\n", "\t", " "], "", $key));
    }

        // 生成随机 nonce（16位以上）
    private function generateNonce(){
        if(function_exists('random_bytes')){
            return bin2hex(random_bytes(12));
        }elseif(function_exists('openssl_random_pseudo_bytes')){
            return bin2hex(openssl_random_pseudo_bytes(12));
        }else{
            return md5(uniqid(mt_rand(), true) . microtime(true));
        }
    }

        // 构建认证参数
    // RSA V4.0：所有参数（除sign外）按key排序后拼接签名，新增 nonce
    private function buildAuthParams($extra = []){
        $cfg = $this->parseAuthConfig();
        $params = [];

        if($cfg['auth_type'] == 'userpass'){
            $params = array_merge($extra, [
                'user' => $cfg['username'],
                'pass' => $cfg['password'],
            ]);
        }elseif($cfg['auth_type'] == 'md5'){
            $apikey = $cfg['username'];
            $secret = $cfg['password'];
            $timestamp = time();
            $sign = md5($apikey . $timestamp . $secret);
            $params = array_merge($extra, [
                'apikey' => $apikey,
                'timestamp' => $timestamp,
                'sign' => $sign,
            ]);
        }elseif($cfg['auth_type'] == 'rsa'){
            $zid = intval($cfg['username']);
            $timestamp = time();
            $nonce = $this->generateNonce();
            $privateKeyRaw = $this->cleanKey($cfg['password']);

            // 检查私钥长度（2048位RSA私钥base64约1600+字符）
            $keyLen = strlen($privateKeyRaw);
            if($keyLen < 1000){
                $params['_rsa_error'] = 'RSA私钥长度异常('.$keyLen.'字符)，可能被数据库截断。请执行SQL：ALTER TABLE pre_shequ MODIFY password TEXT;';
                return $params;
            }

            // 先组装所有参数（不含sign）
            $params = array_merge($extra, [
                'zid' => $zid,
                'timestamp' => $timestamp,
                'nonce' => $nonce,
                'sign_type' => 'RSA'
            ]);
            $params['act'] = $extra['act'] ?? '';

            // 构建签名字符串：所有参数按key排序后 key=value&key2=value2...
            $signParams = $params;
            ksort($signParams);
            $signStr = '';
            foreach($signParams as $k => $v){
                if(is_array($v)) { $v = json_encode($v); }
                $signStr .= $k . '=' . $v . '&';
            }
            $signStr = rtrim($signStr, '&');

            // 构造私钥PEM（纯 base64 -> PEM），优先 PKCS#8，失败回退 PKCS#1
            $privateKey = "-----BEGIN PRIVATE KEY-----\n" . chunk_split($privateKeyRaw, 64, "\n") . "-----END PRIVATE KEY-----";

            $signature = '';
            if(openssl_sign($signStr, $signature, $privateKey, OPENSSL_ALGO_SHA256)){
                $params['sign'] = base64_encode($signature);
            }else{
                // 回退到 PKCS#1
                $privateKeyPkcs1 = "-----BEGIN RSA PRIVATE KEY-----\n" . chunk_split($privateKeyRaw, 64, "\n") . "-----END RSA PRIVATE KEY-----";
                if(openssl_sign($signStr, $signature, $privateKeyPkcs1, OPENSSL_ALGO_SHA256)){
                    $params['sign'] = base64_encode($signature);
                }else{
                    $err = '';
                    while($e = openssl_error_string()) $err .= $e . '; ';
                    $params['_rsa_error'] = 'RSA签名失败: ' . $err;
                }
            }
        }

        return $params;
    }

    private function getUrl($path){
        $base = $this->config['url'];
        $base = preg_replace('/^(https?:\/\/)/i', '', $base);
        $base = rtrim($base, '/');
        $protocol = (isset($this->config['protocol']) && $this->config['protocol'] == 1) ? 'https://' : 'http://';
        return $protocol . $base . $path;
    }

        // 发送请求并记录 OUTBOUND 日志
    private function request($path, $params = []){
        global $DB;
        $url = $this->getUrl($path);
        $post = http_build_query($params);

        $startTime = microtime(true) * 1000;
        $response = get_curl($url, $post);
        $cost = intval((microtime(true) * 1000) - $startTime);

        // 记录 OUTBOUND 日志（如果 ApiLogger 可用）
        if (class_exists('\\ApiLogger') && isset($DB) && $DB !== null) {
            \ApiLogger::logOutbound($url, $params, $response, $cost, $this->config['id'] ?? 0, 'xiaojie');
        }

        return $response;
    }

    private function parseResponse($data){
        $json = json_decode($data, true);
        if(!$json){
            return ['code' => -1, 'message' => '解析响应失败：' . $data];
        }
        return $json;
    }

    public function do_goods($goods_id, $goods_type, $goods_param, $num = 1, $input = array(), $money, $tradeno, $inputsname)
    {
        $result = ['code' => -1];
        if($goods_id == 0 && !empty($goods_param)){
            $goods_param_parts = explode('#', $goods_param);
            $goods_id = isset($goods_param_parts[0]) ? intval($goods_param_parts[0]) : 0;
        }
        if(!$goods_id){
            $result['message'] = '商品ID不能为空';
            return $result;
        }
        $extra = [
            'act' => 'pay',
            'tid' => $goods_id,
            'num' => $num,
        ];
        if(is_array($input) && $input){
            $i = 1;
            foreach($input as $val){
                if($val !== '' && $val !== null){
                    $key = ($i == 1) ? 'input' : 'input' . $i;
                    $extra[$key] = $val;
                    $i++;
                }
            }
        }
        $params = $this->buildAuthParams($extra);
        if(isset($params['_rsa_error'])){
            $result['message'] = $params['_rsa_error'];
            return $result;
        }
        $data = $this->request('/api/index.php', $params);
        $json = $this->parseResponse($data);
        if(isset($json['code']) && $json['code'] == 1 && isset($json['data'])){
            $biz = $json['data'];
            if(isset($biz['orderid'])){
                $result = ['code' => 0, 'id' => $biz['orderid']];
                if(!empty($biz['faka']) && $biz['faka'] === true){
                    $result['faka'] = true;
                    $result['kmdata'] = $biz['kmdata'];
                }
            }elseif(isset($biz['message'])){
                $result['message'] = $biz['message'];
            }else{
                $result['message'] = '下单成功但返回数据异常';
            }
        }elseif(isset($json['msg'])){
            $result['message'] = $json['msg'];
        }else{
            $result['message'] = $data;
        }
        return $result;
    }

    public function goods_list(){
        $params = $this->buildAuthParams(['act' => 'goodslist']);
        if(isset($params['_rsa_error'])) return ['_error' => $params['_rsa_error']];
        $data = $this->request('/api/index.php', $params);
        $json = $this->parseResponse($data);
        if(isset($json['code']) && $json['code'] == 1 && isset($json['data']) && is_array($json['data'])){
            $list = [];
            foreach($json['data'] as $v){
                if(!empty($v['shopimg']) && substr($v['shopimg'], 0, 4) != 'http' && substr($v['shopimg'], 0, 2) != '//'){
                    $protocol = ($this->config['protocol'] == 1) ? 'https://' : 'http://';
                    $v['shopimg'] = $protocol . $this->config['url'] . '/' . $v['shopimg'];
                }
                $list[] = [
                    'id' => $v['tid'], 'cid' => $v['cid'], 'name' => $v['name'],
                    'value' => $v['value'], 'shopimg' => $v['shopimg'] ?? '',
                    'close' => $v['close'], 'price' => $v['price'], 'stock' => $v['stock']
                ];
            }
            return $list;
        }elseif(isset($json['msg'])){
            return $json['msg'];
        }else{
            return '获取商品列表失败';
        }
    }

    public function goods_info($goods_id){
        $params = $this->buildAuthParams(['act' => 'goodsdetails', 'tid' => $goods_id]);
        if(isset($params['_rsa_error'])) return ['_error' => $params['_rsa_error']];
        $data = $this->request('/api/index.php', $params);
        $json = $this->parseResponse($data);
        if(isset($json['code']) && $json['code'] == 1 && isset($json['data'])){
            $ret = $json['data'];
            if(!empty($ret['shopimg']) && substr($ret['shopimg'], 0, 4) != 'http' && substr($ret['shopimg'], 0, 2) != '//'){
                $protocol = ($this->config['protocol'] == 1) ? 'https://' : 'http://';
                $ret['shopimg'] = $protocol . $this->config['url'] . '/' . $ret['shopimg'];
            }
            if(isset($ret['cid']) && !empty($ret['cid'])){
                $class_list = $this->class_list();
                if(is_array($class_list) && !isset($class_list['_error'])){
                    foreach($class_list as $class){
                        if(isset($class['cid']) && $class['cid'] == $ret['cid']){
                            $ret['class_name'] = $class['name'];
                            $ret['category'] = $class['name'];
                            break;
                        }
                    }
                }
            }
            return $ret;
        }elseif(isset($json['msg'])){
            return $json['msg'];
        }else{
            return '获取商品详情失败';
        }
    }

    public function query_order($orderid, $goodsid, $value = []){
        $order_state = [0=>'待处理', 1=>'已完成', 2=>'正在处理', 3=>'异常', 4=>'已退单'];
        $params = $this->buildAuthParams(['act' => 'search', 'id' => $orderid]);
        if(isset($params['_rsa_error'])) return ['_error' => $params['_rsa_error']];
        $data = $this->request('/api/index.php', $params);
        $json = $this->parseResponse($data);
        if(isset($json['code']) && $json['code'] == 1 && isset($json['data'])){
            $arr = $json['data'];
            if(isset($arr['status'])){
                return ['订单状态' => $order_state[$arr['status']] ?? '未知状态'];
            }
        }elseif(isset($json['msg'])){
            return $json['msg'];
        }
        return false;
    }

    public function class_list(){
        $params = $this->buildAuthParams(['act' => 'classlist']);
        if(isset($params['_rsa_error'])){
            return ['_error' => $params['_rsa_error']];
        }
        $data = $this->request('/api/index.php', $params);
        $json = $this->parseResponse($data);
        if(isset($json['code']) && $json['code'] == 1 && isset($json['data']) && is_array($json['data'])){
            return $json['data'];
        }elseif(isset($json['msg'])){
            return ['_error' => $json['msg']];
        }else{
            return ['_error' => '获取分类列表失败'];
        }
    }

    public function goods_list_by_cid($cid){
        $params = $this->buildAuthParams(['act' => 'goodslistbycid', 'cid' => $cid]);
        if(isset($params['_rsa_error'])) return ['_error' => $params['_rsa_error']];
        $data = $this->request('/api/index.php', $params);
        $json = $this->parseResponse($data);
        if(isset($json['code']) && $json['code'] == 1 && isset($json['data']) && is_array($json['data'])){
            $list = [];
            foreach($json['data'] as $v){
                if(!empty($v['shopimg']) && substr($v['shopimg'], 0, 4) != 'http' && substr($v['shopimg'], 0, 2) != '//'){
                    $protocol = ($this->config['protocol'] == 1) ? 'https://' : 'http://';
                    $v['shopimg'] = $protocol . $this->config['url'] . '/' . $v['shopimg'];
                }
                $list[] = $v;
            }
            return $list;
        }elseif(isset($json['msg'])){
            return $json['msg'];
        }else{
            return '获取商品列表失败';
        }
    }

public function pricejk($shequid, &$success = 0){
		global $DB, $conf;
		$list = $this->goods_list();
		if(is_array($list)){
			$price_arr = []; $goods_status_arr = []; $stock_arr = []; $value_arr = [];
			foreach($list as $row){
				$price_arr[$row['id']] = $row['price'];
				$goods_status_arr[$row['id']] = $row['close'];
				$stock_arr[$row['id']] = $row['stock'];
				$value_arr[$row['id']] = $row['value'];
			}
			$cid_arr = [];
        if(!empty($conf['pricejk_cid'])){
            $cid_arr = explode(',', $conf['pricejk_cid']);
            $cid_arr = array_map('intval', $cid_arr);
        }
        $cid_str = implode(',', $cid_arr);
        if(empty($cid_str)) return;
        $rs2 = $DB->query("SELECT * FROM pre_tools WHERE is_curl=2 AND shequ='{$shequid}' AND active=1 AND cid IN ({$cid_str})");
			while($res2 = $rs2->fetch()){
				if($res2['price'] === '0.00') continue;
				if(isset($price_arr[$res2['goods_id']]) && $price_arr[$res2['goods_id']] > 0){
					$price = ceil($price_arr[$res2['goods_id']] * $res2['value'] * 100) / 100;
					if($conf['pricejk_edit'] == 1 && $price > $res2['price']){
						$DB->exec("UPDATE `pre_tools` SET `price` = '{$price}' WHERE `tid` = '{$res2['tid']}'");
						$success++;
					}elseif($conf['pricejk_edit'] == 0 && $price != $res2['price']){
						$DB->exec("UPDATE `pre_tools` SET `price` = '{$price}' WHERE `tid` = '{$res2['tid']}'");
						$success++;
					}
				}
				if(isset($goods_status_arr[$res2['goods_id']])){
					if($goods_status_arr[$res2['goods_id']] == 1 && $res2['close'] == 0){
						$DB->exec("UPDATE `pre_tools` SET `close` = 1 WHERE `tid` = '{$res2['tid']}'");
						$success++;
					}elseif($goods_status_arr[$res2['goods_id']] == 0 && $res2['close'] == 1){
						$DB->exec("UPDATE `pre_tools` SET `close` = 0 WHERE `tid` = '{$res2['tid']}'");
						$success++;
					}
				}
				if(isset($stock_arr[$res2['goods_id']]) && $stock_arr[$res2['goods_id']] !== null && $stock_arr[$res2['goods_id']] !== ''){
					$DB->exec("UPDATE `pre_tools` SET `stock` = '{$stock_arr[$res2['goods_id']]}' WHERE `tid` = '{$res2['tid']}'");
				}
				if(isset($value_arr[$res2['goods_id']]) && $value_arr[$res2['goods_id']] !== null && $value_arr[$res2['goods_id']] !== ''){
					$DB->exec("UPDATE `pre_tools` SET `value` = '{$value_arr[$res2['goods_id']]}' WHERE `tid` = '{$res2['tid']}'");
				}
			}
		}
	}


        // 对接退款申请
    public function refund_order($orderid, $goodsid, $input = [], $money = 0, $remark = ''){
        $extra = [
            'act' => 'refund',
            'id' => $orderid,
            'reason' => $remark,
        ];
        $params = $this->buildAuthParams($extra);
        if(isset($params['_rsa_error'])){
            return ['code' => -1, 'message' => $params['_rsa_error']];
        }
        $data = $this->request('/api/index.php', $params);
        $json = $this->parseResponse($data);
        if(isset($json['code']) && $json['code'] == 1){
            return ['code' => 0, 'msg' => $json['msg'] ?? '退款申请已提交'];
        }elseif(isset($json['msg'])){
            return ['code' => -1, 'message' => $json['msg']];
        }else{
            return ['code' => -1, 'message' => '退款申请失败：' . $data];
        }
    }

}