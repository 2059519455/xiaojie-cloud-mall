<?php
// 电子回单：复用同一套签名实现
namespace Alipay;

require_once __DIR__ . '/AlipayTradeService.php';

class AlipayBillService extends AlipayTradeService
{
    // ereceiptApply() / ereceiptQuery() 由父类提供，签名与网关请求共用
}
