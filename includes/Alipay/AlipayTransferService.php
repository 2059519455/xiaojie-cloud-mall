<?php
// 转账查询 / 账户余额：复用同一套签名实现
namespace Alipay;

require_once __DIR__ . '/AlipayTradeService.php';

class AlipayTransferService extends AlipayTradeService
{
        // 插件调用 query($orderid, 1)，第一个参数是订单号
    public function query($bizContent = null, $tradeNo = null)
    {
        if (!is_array($bizContent)) {
            $bizContent = array('out_biz_no' => $bizContent);
        }
        if (empty($bizContent['out_biz_no']) && empty($bizContent['order_id']) && $tradeNo) {
            $bizContent['out_biz_no'] = $tradeNo;
        }
        return $this->call('alipay.fund.trans.common.query', $bizContent);
    }
}
