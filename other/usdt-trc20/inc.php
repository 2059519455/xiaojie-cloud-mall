<?php
$USDT_ADDRESS = trim($conf['codepay_key']);
[$USDT_VALID_TIME, $USDT_RATE] = explode('|', $conf['codepay_id']);

// 支付结果 回调检测
function checkResult(bool $output = false)
{
    global $DB, $USDT_VALID_TIME;

    try {
        $list = getTransferInList();
        if (empty($list)) {
            if ($output) echo "USDT-TRC20 暂无到账记录\n";
            return;
        }

        $date = date('Y-m-d H:i:s');
        $add  = date('Y-m-d H:i:s', time() - ($USDT_VALID_TIME * 60));
        // 修复：channel 字段名统一，同时兼容 type
        $rows = $DB->query("select * from pre_pay where status = 0 and (channel = 'usdtpay' or type = 'usdtpay') and addtime >= :addtime", [':addtime' => $add]);
        if ($rows !== false) {
            while ($row = $rows->fetch(PDO::FETCH_ASSOC)) {
                foreach ($list as $item) {
                    // 使用数据库唯一索引防止重复处理
                    // 在 pre_pay 表增加唯一索引：ALTER TABLE pre_pay ADD UNIQUE INDEX uk_trade_no_status (trade_no, status);
                    $affected = $DB->execRows("UPDATE pre_pay SET status=1, endtime=NOW() WHERE trade_no=:trade_no AND status=0", [':trade_no'=>$row['trade_no']]);
                    if ($affected !== 1) continue; // 抢占失败：已被其他进程处理，防止重复入账

                    $lock = sys_get_temp_dir() . '/usdt-trc20_pay_' . $row['trade_no'] . '.dat';
                    if (!file_exists($lock)) {
                        continue;
                    }

                    $money = file_get_contents($lock);
                    // 转为整数分单位比较，消除浮点误差
                    $actual_fen = intval(round(floatval($money) * 100));
                    $expected_fen = intval(round(floatval($item['money']) * 100));
                    if ($actual_fen === $expected_fen 
                        && $item['time'] >= strtotime($row['addtime'])) {
                        $trade_no = $row['trade_no'];
                        try {
                            $DB->beginTransaction();
                            $DB->exec("UPDATE `pre_pay` SET `status`='1',`endtime`=:date,`api_trade_no`=:trade_id WHERE `trade_no`=:trade_no AND `status`='0'", [':date' => $date, ':trade_id' => $item['trade_id'], ':trade_no' => $trade_no]);
                            $row = $DB->getRow("SELECT * FROM pre_pay WHERE trade_no=:trade_no LIMIT 1", [':trade_no' => $trade_no]);
                            if ($row && $row['status'] == 1 && function_exists('processOrder')) {
                                processOrder($row);
                            }
                            $DB->commit();
                        } catch (Exception $e) {
                            $DB->rollBack();
                        }

                        if ($output) {
                            echo "USDT-TRC20 收款成功：{$item['money']} 订单号：$trade_no  交易ID：{$item['trade_id']}\n";
                        }
                        break;
                    }
                }
            }
        }

        if ($output) {
            echo "USDT-TRC20 回调检测成功：$date \n";
        }
    } catch (Exception $e) {
        if ($output) {
            echo "USDT-TRC20 回调检测失败：" . $e->getMessage() . "\n";
        }
    }
}

// 获取最近3小时内 usdt-trc20 所有收入转账
function getTransferInList(): array
{
    global $USDT_ADDRESS;

    $result = [];
    try {
        $end    = time() * 1000;
        $start  = strtotime('-3 hour') * 1000;
        $params = [
            'limit'           => 300,
            'start'           => 0,
            'direction'       => 'in',
            'relatedAddress'  => $USDT_ADDRESS,
            'start_timestamp' => $start,
            'end_timestamp'   => $end,
        ];
        $api    = "https://apilist.tronscan.org/api/token_trc20/transfers?" . http_build_query($params);
        $resp   = get_curl($api);
        if (empty($resp)) {
            return $result;
        }
        $data   = json_decode($resp, true);
        if (empty($data) || !isset($data['token_transfers']) || !is_array($data['token_transfers'])) {
            return $result;
        }

        foreach ($data['token_transfers'] as $transfer) {
            // USDT官方合约地址，防止假币攻击（其他TRC20代币伪装成USDT）
            $USDT_CONTRACT = 'TR7NHqjeKQxGTCi8q8ZY4pL8otSzgjLj6t';
            if (isset($transfer['to_address'], $transfer['finalResult'], $transfer['block_ts'], $transfer['quant'], $transfer['transaction_id'], $transfer['contract_address'], $transfer['token_info']) && 
                $transfer['to_address'] == $USDT_ADDRESS && 
                $transfer['finalResult'] == 'SUCCESS' && 
                $transfer['contract_address'] == $USDT_CONTRACT && 
                $transfer['token_info']['symbol'] == 'USDT') {
                $result[] = [
                    'time'     => $transfer['block_ts'] / 1000,
                    'money'    => $transfer['quant'] / 1000000,
                    'trade_id' => $transfer['transaction_id'],
                ];
            }
        }
    } catch (Exception $e) {
        // 忽略
    }

    return $result;
}

function getLatestRate(): float
{
    global $USDT_RATE;

    if ($USDT_RATE) {
        return floatval($USDT_RATE);
    }

    // 尝试多个公开汇率源
    $apis = [
        'https://www.okx.com/api/v5/market/ticker?instId=USDT-CNY',
        'https://api.binance.com/api/v3/ticker/price?symbol=USDTBRL', // 备用源
    ];

    $rate = null;
    foreach ($apis as $api) {
        try {
            $resp = get_curl($api);
            if (empty($resp)) continue;
            $data = json_decode($resp, true);

            // OKX 格式
            if (isset($data['data'][0]['last'])) {
                $rate = floatval($data['data'][0]['last']);
            }
            // Binance 格式
            elseif (isset($data['price'])) {
                $rate = floatval($data['price']);
            }

            // 异常值检测（正常汇率应在5-10之间）
            if ($rate !== null && $rate > 5 && $rate < 10) {
                return $rate;
            }
        } catch (Exception $e) {
            continue;
        }
    }

    return 7.2; // 仅所有源都失败才用默认值
}
