<?php
// 支付方式管理（对应易支付 pre_type 表）

namespace lib;

class PayType
{
        // 内置图标（未找到时用文字）
    public static function icon($name)
    {
        $map = array(
            'alipay'    => 'fa-alipay',
            'wxpay'     => 'fa-weixin',
            'qqpay'     => 'fa-qq',
            'bank'      => 'fa-credit-card',
            'jdpay'     => 'fa-shopping-cart',
            'douyinpay' => 'fa-music',
            'paypal'    => 'fa-paypal',
            'usdt'      => 'fa-btc',
            'usdt_pay'  => 'fa-btc',
        );
        return isset($map[$name]) ? $map[$name] : 'fa-credit-card';
    }

    public static function deviceName($device)
    {
        if ($device == 1) return 'PC';
        if ($device == 2) return 'Mobile';
        return 'PC+Mobile';
    }

        // 全部支付方式（表不存在时返回空，避免未升级的站点整页报错）
    public static function all()
    {
        global $DB;
        try {
            return $DB->getAll("SELECT * FROM pre_pay_type ORDER BY sort ASC, id ASC");
        } catch (Exception $e) {
            return array();
        } catch (Throwable $e) {
            return array();
        }
    }

        // 已开启的支付方式
    public static function active()
    {
        global $DB;
        try {
            return $DB->getAll("SELECT * FROM pre_pay_type WHERE status=1 ORDER BY sort ASC, id ASC");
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
            return $DB->getRow("SELECT * FROM pre_pay_type WHERE id=:id LIMIT 1", array(':id' => intval($id)));
        } catch (Exception $e) {
            return false;
        } catch (Throwable $e) {
            return false;
        }
    }

    public static function findByName($name)
    {
        global $DB;
        try {
            return $DB->getRow("SELECT * FROM pre_pay_type WHERE name=:name LIMIT 1", array(':name' => $name));
        } catch (Exception $e) {
            return false;
        } catch (Throwable $e) {
            return false;
        }
    }

    public static function save($data, $id = 0)
    {
        global $DB;
        $row = array(
            'name'     => preg_replace('/[^a-zA-Z0-9_]/', '', $data['name']),
            'showname' => trim($data['showname']),
            'device'   => intval($data['device']),
            'status'   => intval($data['status']),
            'sort'     => intval($data['sort']),
        );
        if ($row['name'] == '') return false;
        if ($id > 0) return $DB->update('pay_type', $row, array('id' => $id));
        return $DB->insert('pay_type', $row);
    }

    public static function delete($id)
    {
        global $DB;
        $row = self::find($id);
        if ($row) {
            $DB->exec("DELETE FROM pre_pay_channel WHERE type=:t", array(':t' => $row['name']));
        }
        return $DB->exec("DELETE FROM pre_pay_type WHERE id=:id", array(':id' => intval($id)));
    }

    public static function setStatus($id, $status)
    {
        global $DB;
        return $DB->update('pay_type', array('status' => intval($status)), array('id' => intval($id)));
    }

        // 该支付方式下的通道数
    public static function channelCount($name)
    {
        global $DB;
        return intval($DB->getColumn("SELECT COUNT(*) FROM pre_pay_channel WHERE type=:t", array(':t' => $name)));
    }

        // 前台可用判断：支付方式开启 + 有启用通道 +
    public static function available($name, &$conf = null, $blockpay = '')
    {
        global $DB;

        // 强制余额支付
        if (is_array($conf) && !empty($conf['forcermb'])) return 0;

        // 商品级禁用
        if (!empty($blockpay)) {
            $arr = is_array($blockpay) ? $blockpay : explode(',', $blockpay);
            if (in_array($name, $arr)) return 0;
        }

        $type = self::findByName($name);
        if (!$type) return 0;
        if (!$type['status']) return 0;

        // 设备匹配：1=PC 2=Mobile
        if ($type['device'] > 0) {
            $isMobile = self::isMobile();
            if ($type['device'] == 1 && $isMobile) return 0;
            if ($type['device'] == 2 && !$isMobile) return 0;
        }

        // 必须有启用的通道
        $c = $DB->getColumn("SELECT COUNT(*) FROM pre_pay_channel WHERE type=:t AND status=1", array(':t' => $name));
        return intval($c) > 0 ? 1 : 0;
    }

    public static function isMobile()
    {
        if (function_exists('checkmobile')) return checkmobile();
        $ua = isset($_SERVER['HTTP_USER_AGENT']) ? strtolower($_SERVER['HTTP_USER_AGENT']) : '';
        $mobileAgents = array('iphone', 'android', 'mobile', 'windows phone', 'ipad');
        foreach ($mobileAgents as $a) {
            if (strpos($ua, $a) !== false) return true;
        }
        return false;
    }

        // 前台可用的支付方式列表（供模板动态渲染）
    public static function frontList(&$conf = null, $blockpay = '')
    {
        $list = array();
        foreach (self::all() as $row) {
            if (!self::available($row['name'], $conf, $blockpay)) continue;
            $list[] = array(
                'name'     => $row['name'],
                'showname' => $row['showname'],
                'icon'     => self::icon($row['name']),
            );
        }
        return $list;
    }
}
