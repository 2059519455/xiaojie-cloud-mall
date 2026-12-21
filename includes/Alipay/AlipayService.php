<?php
// 预授权回调 / 应用网关 / 转账：复用同一套签名与验签实现
namespace Alipay;

require_once __DIR__ . '/AlipayTradeService.php';
require_once __DIR__ . '/Aop/AlipayResponseException.php';

class AlipayService extends AlipayTradeService
{
        // 兼容官方 SDK 的 transfer($bizContent, $config) 调用形式
    public function transfer($bizContent, $config = null)
    {
        return parent::transfer($bizContent);
    }
}
