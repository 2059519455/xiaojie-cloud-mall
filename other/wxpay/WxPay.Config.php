<?php
// 配置账号信息

// 全局配置已在inc.php中加载，直接使用$conf数组
if (!defined('WX_API_APPID')) {
    global $conf;
    define("WX_API_APPID", $conf['wxpay_appid']);
    define("WX_API_MCHID", $conf['wxpay_mchid']);
    define("WX_API_KEY", $conf['wxpay_key']);
    define("WX_API_APPSECRET", $conf['wxpay_appsecret']);
    define("WX_SSLCERT_PATH", SYSTEM_ROOT.'wxpay/cert/apiclient_cert.pem');
    define("WX_SSLKEY_PATH", SYSTEM_ROOT.'wxpay/cert/apiclient_key.pem');
}

class WxPayConfig
{
	//【基本信息设置】
	//
		// TODO: 修改这里配置为您自己申请的商户信息
	const APPID = WX_API_APPID;
	const MCHID = WX_API_MCHID;
	const KEY = WX_API_KEY;
	const APPSECRET = WX_API_APPSECRET;

	//【证书路径设置】
		// TODO：设置商户证书路径
	const SSLCERT_PATH = WX_SSLCERT_PATH;
	const SSLKEY_PATH = WX_SSLKEY_PATH;
	
	//【curl代理设置】
		// TODO：这里设置代理机器，只有需要代理的时候才设置
	const CURL_PROXY_HOST = "0.0.0.0";//"10.152.18.220";
	const CURL_PROXY_PORT = 0;//8080;
	
	//【上报信息配置】
		// TODO：接口调用上报等级，默认紧错误上报（注意：上报超时间为【1s】
	const REPORT_LEVENL = 1;
}
