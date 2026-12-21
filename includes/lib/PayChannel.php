<?php
// 支付通道管理：一个通道 = 一个插件 + 一种支付方式 + 一套参数。
// 固定列存常用字段，其余按插件 $info['inputs'] 动态生成并存进 config(JSON)。

namespace lib;

class PayChannel
{
        // 系统内置的支付方式（与易支付一致，可扩展）
    public static function payTypes()
    {
        return array(
            'alipay'    => '支付宝',
            'wxpay'     => '微信支付',
            'qqpay'     => 'QQ钱包',
            'bank'      => '云闪付',
            'jdpay'     => '京东支付',
            'douyinpay' => '抖音支付',
            'paypal'    => 'PayPal',
            'usdt'      => 'USDT',
            'usdt_pay'  => 'USDT-TRC20',
        );
    }

    public static function getTypeName($type)
    {
        $types = self::payTypes();
        return isset($types[$type]) ? $types[$type] : $type;
    }

        // 适用场景：0通用 1仅下单 2仅充值（原「用户后台充值专属支付接口」）
    public static function scenes()
    {
        return array(
            0 => '通用（下单+充值）',
            1 => '仅下单',
            2 => '仅充值',
        );
    }

    public static function getSceneName($scene)
    {
        $scenes = self::scenes();
        $scene = intval($scene);
        return isset($scenes[$scene]) ? $scenes[$scene] : $scenes[0];
    }

    public static function all()
    {
        global $DB;
        try {
            return $DB->getAll("SELECT * FROM pre_pay_channel ORDER BY type ASC, weight DESC, id ASC");
        } catch (Exception $e) {
            return array();
        } catch (Throwable $e) {
            return array();
        }
    }

    public static function find($id)
    {
        global $DB;
        try {
            return $DB->getRow("SELECT * FROM pre_pay_channel WHERE id=:id LIMIT 1", array(':id' => intval($id)));
        } catch (Exception $e) {
            return false;
        } catch (Throwable $e) {
            return false;
        }
    }

        // 保存（新增/更新），自动把 inputs 动态字段写入 config
    public static function save($data, $id = 0)
    {
        global $DB;

        $fixed = array('plugin', 'name', 'type', 'scene', 'status', 'weight', 'minmoney', 'maxmoney', 'appurl', 'appid', 'appkey', 'appsecret', 'appmchid', 'appswitch');
        // 清洗参数：密钥常带看不见的空白/换行，会原样参与签名导致验签失败
        $row = array();
        foreach ($fixed as $k) {
            $row[$k] = isset($data[$k]) ? self::clean($data[$k], $k) : '';
        }

        // 接口地址必须以 / 结尾（插件里是 $appurl.'mapi.php' 直接拼接）
        if (!empty($row['appurl']) && substr($row['appurl'], -1) !== '/') {
            $row['appurl'] = $row['appurl'] . '/';
        }

        // 动态参数收集
        $extra = array();
        $plugin = $row['plugin'];
        $info = PayPlugin::getConfig($plugin);
        if ($info && !empty($info['inputs'])) {
            foreach ($info['inputs'] as $key => $cfg) {
                if (in_array($key, $fixed)) continue;
                $extra[$key] = isset($data[$key]) ? self::clean($data[$key], $key) : '';
            }
        }
        // 兼容插件未声明但表单提交过来的额外字段
        foreach ($data as $k => $v) {
            if (in_array($k, $fixed) || $k == 'id' || $k == 'act' || $k == 'config') continue;
            if (!isset($extra[$k])) $extra[$k] = self::clean($v, $k);
        }
        $row['config'] = json_encode($extra, JSON_UNESCAPED_UNICODE);

        if ($id > 0) {
            return $DB->update('pay_channel', $row, array('id' => $id));
        }
        return $DB->insert('pay_channel', $row);
    }

    // 深度清洗单个参数值
    public static function clean($v, $key = '')
    {
        if (is_array($v)) {
            foreach ($v as $k => $vv) $v[$k] = self::clean($vv, $k);
            return $v;
        }
        if ($v === null) return '';
        if (!is_scalar($v)) return $v;
        $v = (string)$v;

        // RSA 密钥（appkey/appsecret）特殊处理，不能无脑去换行
        if (in_array($key, array('appkey', 'appsecret'), true)) {
            return self::cleanKey($v);
        }

        // 反斜杠转义残留
        $v = str_replace('\\"', '"', $v);
        $v = str_replace("\\'", "'", $v);
        // 不可见字符 → 空
        $v = str_replace(array("\xc2\xa0", "\xe3\x80\x80", "\xef\xbb\xbf", "\xe2\x80\x8b", "\xe2\x80\x8c", "\xe2\x80\x8d"), '', $v);
        $v = str_replace(array("\t", "\r", "\n", "\0", "\x0B"), '', $v);
        // 两端空白
        $v = trim($v);
        return $v;
    }

    // RSA 密钥清洗
    public static function cleanKey($v)
    {
        $v = str_replace(array("\xc2\xa0", "\xe3\x80\x80", "\xef\xbb\xbf", "\xe2\x80\x8b", "\xe2\x80\x8c", "\xe2\x80\x8d"), '', (string)$v);
        $v = trim($v);

        // 已经是完整 PEM（带 BEGIN 头）→ 剥掉头尾和所有换行，只留主体
        if (stripos($v, '-----BEGIN') !== false) {
            $v = preg_replace('/-----(BEGIN|END)[^-]*-----/i', '', $v);
        }
        // 去掉所有空白字符（含换行、制表、空格）
        $v = preg_replace('/\s+/', '', $v);
        return $v;
    }

    public static function delete($id)
    {
        global $DB;
        return $DB->exec("DELETE FROM pre_pay_channel WHERE id=:id", array(':id' => intval($id)));
    }

        // 某支付方式是否已配置渠道
    public static function hasChannel($type)
    {
        global $DB;
        $c = $DB->getColumn("SELECT COUNT(*) FROM pre_pay_channel WHERE type=:type AND status=1", array(':type' => $type));
        return intval($c) > 0;
    }
}
