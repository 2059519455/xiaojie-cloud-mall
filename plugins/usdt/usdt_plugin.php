<?php
// USDT-TRC20 链上支付插件

class usdt_plugin
{
    static public $info = [
        'name'     => 'usdt',
        'showname' => 'USDT-TRC20 链上支付',
        'author'   => '小杰云商城',
        'link'     => '',
        'types'    => ['usdt', 'usdt_pay'],
        'transtypes' => [],
        'inputs' => [
            'address' => [
                'name' => 'USDT收款地址',
                'type' => 'input',
                'note' => 'TRC20 格式，T 开头的波场地址',
            ],
            'rate' => [
                'name' => '汇率',
                'type' => 'input',
                'note' => '1 USDT = ? 元，留空则自动从行情接口获取',
            ],
            'valid_time' => [
                'name' => '支付有效期',
                'type' => 'input',
                'note' => '单位分钟，默认 30',
            ],
            'api_url' => [
                'name' => '链上查询接口',
                'type' => 'input',
                'note' => '一般留空即可（默认 TronScan）',
            ],
        ],
        'select'    => null,
        'note'      => '需配置定时任务轮询链上到账，否则只有用户停留在收银台才会确认',
        'bindwxmp'  => false,
        'bindwxa'   => false,
    ];


        // 读取通道配置（自定义字段存在 config 里，buildChannel 已合并进 $channel）
    static private function cfg()
    {
        global $channel;
        $address    = isset($channel['address']) ? trim($channel['address']) : '';
        $rate       = isset($channel['rate']) ? floatval($channel['rate']) : 0;
        $validTime  = isset($channel['valid_time']) ? intval($channel['valid_time']) : 0;
        $apiUrl     = isset($channel['api_url']) ? trim($channel['api_url']) : '';

        if ($validTime <= 0) $validTime = 30;
        if ($apiUrl === '') $apiUrl = 'https://apilist.tronscan.org/api/token_trc20/transfers';

        return array(
            'address'    => $address,
            'rate'       => $rate,
            'valid_time' => $validTime,
            'api_url'    => $apiUrl,
        );
    }

        // 金额锁目录（按站点隔离，避免多站点互相干扰）
    static private function lockDir()
    {
        $base = defined('SYSTEM_ROOT') ? SYSTEM_ROOT : (defined('ROOT') ? ROOT : dirname(dirname(dirname(__DIR__))) . '/');
        $dir  = $base . 'includes/cache/usdt/';
        if (!is_dir($dir)) @mkdir($dir, 0755, true);
        if (!is_dir($dir) || !is_writable($dir)) $dir = sys_get_temp_dir() . '/';
        return $dir;
    }

    static private function lockFile($trade_no)
    {
        return self::lockDir() . 'usdt_' . preg_replace('/[^a-zA-Z0-9_]/', '', $trade_no) . '.dat';
    }


    static public function submit()
    {
        global $order, $DB;

        $cfg = self::cfg();
        if ($cfg['address'] === '') {
            return ['type' => 'error', 'msg' => 'USDT 收款地址未配置，请到后台支付通道填写'];
        }

        // 锁文件里已有金额就复用（刷新页面不变金额，避免用户重复转账）
        $lock = self::lockFile($order['trade_no']);
        if (file_exists($lock)) {
            $usdt = file_get_contents($lock);
        } else {
                        // 汇率接口或依赖异常时兜底，绝不让下单流程直接抛出
            try {
                $usdt = self::calcAmount($order, $cfg, $DB);
            } catch(Throwable $e) {
                $usdt = 0;
                if (function_exists('payplugin_log')) payplugin_log('USDT 计算金额异常: ' . $e->getMessage());
            } catch (Throwable $e) {
                $usdt = 0;
                if (function_exists('payplugin_log')) payplugin_log('USDT 计算金额异常: ' . $e->getMessage());
            }
            if (!is_numeric($usdt) || $usdt <= 0) {
                $usdt = round(floatval($order['money']) / 7.2, 2);
            }
            if ($usdt <= 0) $usdt = 0.01;
            @file_put_contents($lock, $usdt);
        }
        if (!is_numeric($usdt) || $usdt <= 0) $usdt = 0.01;

        $valid = (strtotime($order['addtime']) + $cfg['valid_time'] * 60) * 1000;

        return [
            'type' => 'page',
            'page' => 'usdt',
            'data' => [
                'usdt'       => $usdt,
                'address'    => $cfg['address'],
                'valid'      => $valid,
                'valid_time' => $cfg['valid_time'],
                'rate'       => self::getRate($cfg),
            ],
        ];
    }

    static public function mapi()
    {
        return self::submit();
    }

    // 计算本单应付 USDT 数量
    static private function calcAmount($order, $cfg, $DB)
    {
        $rate = self::getRate($cfg);
        $usdt = round(floatval($order['money']) / $rate, 2);

        $addTime = date('Y-m-d H:i:s', strtotime($order['addtime']) - $cfg['valid_time'] * 60);
        $exist   = $DB->getRow(
            "SELECT * FROM pre_pay WHERE type IN ('usdt','usdt_pay') AND trade_no<>:t AND money=:m AND status=0 AND addtime>=:a ORDER BY trade_no DESC LIMIT 1",
            array(':t' => $order['trade_no'], ':m' => $order['money'], ':a' => $addTime)
        );
        if ($exist) {
            $dat = self::lockFile($exist['trade_no']);
            if (file_exists($dat)) {
                $old = file_get_contents($dat);
                $usdt = function_exists('bcadd') ? bcadd($old, 0.01, 2) : round($old + 0.01, 2);
            }
        }
        return $usdt;
    }


    // notify：兼容两种用法
    static public function notify()
    {
        global $order;

        $cfg = self::cfg();
        $list = self::transferInList($cfg);

        if (!empty($list)) {
            self::matchOrders($list, $cfg, function ($row, $item) use ($order) {
                // 优先处理当前这笔订单（轮询场景），其余交给全量扫描
                if (function_exists('processNotify')) {
                    processNotify($row, $item['trade_id'], '');
                }
            }, $order ? $order['trade_no'] : '');
        }

        return ['type' => 'html', 'data' => 'success'];
    }

    static public function return()
    {
        return self::notify();
    }

    static public function ok()
    {
        return self::notify();
    }

    // 定时任务入口：扫描所有未支付的 USDT 订单确认到账
    static public function cron()
    {
        global $DB, $channel;

        $rows = $DB->getAll("SELECT id FROM pre_pay_channel WHERE plugin='usdt' AND status=1");
        if (!$rows || !class_exists('\lib\PayPlugin')) return 0;

        $done  = 0;
        $saved = isset($channel) ? $channel : null;

        foreach ($rows as $r) {
            // 逐通道处理：不同通道可配不同收款地址
            $channel = \lib\PayPlugin::buildChannel(intval($r['id']));
            if (!$channel) continue;

            $cfg = self::cfg();
            if ($cfg['address'] === '') continue;

            $list = self::transferInList($cfg);
            if (empty($list)) continue;

            self::matchOrders($list, $cfg, function ($row, $item) use (&$done) {
                if (function_exists('processNotify') && processNotify($row, $item['trade_id'], '')) $done++;
            }, '');
        }

        $channel = $saved;
        return $done;
    }

        // 单笔订单主动查单（供前台「检测支付状态」实时调用）
    static public function queryOrder($trade_no)
    {
        global $DB, $channel;

        if (!class_exists('\lib\PayPlugin')) return false;

        $order = $DB->getRow("SELECT * FROM pre_pay WHERE trade_no=:tn LIMIT 1", array(':tn' => $trade_no));
        if (!$order) return false;
        if (intval($order['status']) > 0) return true;   // 已支付

        // 定位该订单使用的通道（优先订单上记录的通道）
        $cid = isset($order['channel']) ? intval($order['channel']) : 0;
        if ($cid <= 0) {
            $cid = intval($DB->getColumn(
                "SELECT id FROM pre_pay_channel WHERE plugin='usdt' AND status=1 ORDER BY weight DESC, id ASC LIMIT 1"
            ));
        }
        if ($cid <= 0) return false;

        $saved   = isset($channel) ? $channel : null;
        $channel = \lib\PayPlugin::buildChannel($cid);

        $ok = false;
        if ($channel) {
            $cfg = self::cfg();
            if ($cfg['address'] !== '') {
                $list = self::transferInList($cfg);
                if (!empty($list)) {
                    self::matchOrders($list, $cfg, function ($row, $item) use (&$ok, $trade_no) {
                        if ($row['trade_no'] !== $trade_no) return;
                        if (function_exists('processNotify') && processNotify($row, $item['trade_id'], '')) $ok = true;
                    }, $trade_no);
                }
            }
        }

        $channel = $saved;
        return $ok;
    }

    // 把链上到账记录与未支付订单配对
    static private function matchOrders($list, $cfg, $callback, $onlyTradeNo = '')
    {
        global $DB;

        $add = date('Y-m-d H:i:s', time() - ($cfg['valid_time'] * 60));
        $sql = "SELECT * FROM pre_pay WHERE status=0 AND (type IN ('usdt','usdt_pay') OR channel IN (SELECT id FROM pre_pay_channel WHERE plugin='usdt')) AND addtime>=:addtime";
        $bind = array(':addtime' => $add);
        if ($onlyTradeNo !== '') {
            $sql .= " AND trade_no=:tn";
            $bind[':tn'] = $onlyTradeNo;
        }

        $rows = $DB->getAll($sql, $bind);
        if (!$rows) return;

        foreach ($rows as $row) {
            $lock = self::lockFile($row['trade_no']);
            if (!file_exists($lock)) continue;
            $want = file_get_contents($lock);

            // 转成整数分比较，消除浮点误差
            $wantFen = intval(round(floatval($want) * 100));

            foreach ($list as $item) {
                $gotFen = intval(round(floatval($item['money']) * 100));
                if ($gotFen !== $wantFen) continue;
                if ($item['time'] < strtotime($row['addtime'])) continue;

                $callback($row, $item);
                break;
            }
        }
    }


        // 获取最近 3 小时内该地址的所有 USDT 收入
    static private function transferInList($cfg)
    {
        $result = array();
        try {
            $params = array(
                'limit'           => 300,
                'start'           => 0,
                'direction'       => 'in',
                'relatedAddress'  => $cfg['address'],
                'start_timestamp' => strtotime('-3 hour') * 1000,
                'end_timestamp'   => time() * 1000,
            );
            $resp = self::curl($cfg['api_url'] . '?' . http_build_query($params));
            if (empty($resp)) return $result;

            $data = json_decode($resp, true);
            if (empty($data['token_transfers']) || !is_array($data['token_transfers'])) return $result;

            // USDT 官方合约地址：防止其它 TRC20 代币伪装成 USDT
            $contract = 'TR7NHqjeKQxGTCi8q8ZY4pL8otSzgjLj6t';

            foreach ($data['token_transfers'] as $t) {
                if (empty($t['to_address']) || $t['to_address'] != $cfg['address']) continue;
                if (empty($t['finalResult']) || $t['finalResult'] != 'SUCCESS') continue;
                if (empty($t['contract_address']) || $t['contract_address'] != $contract) continue;
                if (empty($t['token_info']['symbol']) || $t['token_info']['symbol'] != 'USDT') continue;
                if (empty($t['transaction_id']) || !isset($t['block_ts'], $t['quant'])) continue;

                $result[] = array(
                    'time'     => intval($t['block_ts'] / 1000),
                    'money'    => floatval($t['quant']) / 1000000,
                    'trade_id' => $t['transaction_id'],
                );
            }
        } catch(Throwable $e) {
        } catch (Throwable $e) {
        }
        return $result;
    }

        // 汇率：优先用通道配置，否则取行情（异常时兜底 7.2）
    static private function getRate($cfg)
    {
        if ($cfg['rate'] > 0) return $cfg['rate'];

        $apis = array(
            'https://www.okx.com/api/v5/market/ticker?instId=USDT-CNY',
        );
        foreach ($apis as $api) {
            $resp = self::curl($api);
            if (empty($resp)) continue;
            $data = json_decode($resp, true);
            $rate = null;
            if (isset($data['data'][0]['last'])) $rate = floatval($data['data'][0]['last']);
            elseif (isset($data['price']))      $rate = floatval($data['price']);
            if ($rate !== null && $rate > 5 && $rate < 10) return $rate;
        }
        return 7.2;
    }

    static private function curl($url)
    {
        if (!function_exists('curl_init')) {
            $ctx = stream_context_create(array('http' => array('timeout' => 10)));
            return @file_get_contents($url, false, $ctx);
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => 1,
            CURLOPT_TIMEOUT        => 12,
            CURLOPT_CONNECTTIMEOUT => 6,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
        ));
        $res = curl_exec($ch);
        curl_close($ch);
        return $res === false ? '' : $res;
    }
}
