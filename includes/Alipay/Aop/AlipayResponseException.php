<?php
// 支付宝网关业务异常：插件 scanPay() 会 catch 它并读 getRetCode()
namespace Alipay\Aop;

class AlipayResponseException extends \Exception
{
    private $retCode = '';

    public function setRetCode($code) { $this->retCode = (string)$code; return $this; }
    public function getRetCode()      { return $this->retCode; }
}
