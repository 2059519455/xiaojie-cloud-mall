<?php
namespace lib;

// 支付渠道 / 微信公众号查询兼容层（本轮新增）
class Channel
{
        // 取 DB 句柄
    private static function db()
    {
        global $DB;
        return (isset($DB) && is_object($DB)) ? $DB : null;
    }

        // 安全单行查询（表不存在 / 驱动异常一律返回 false）
    private static function row($sql, $p = array())
    {
        try {
            $d = self::db();
            if (!$d || !method_exists($d, 'getRow')) return false;
            $r = $d->getRow($sql, $p);
            return is_array($r) ? $r : false;
        } catch (\Throwable $e) {
            return false;
        }
    }

        // 把 config 扩展 JSON 展开成普通字段
    private static function expand($r)
    {
        if (!is_array($r)) return $r;
        if (!empty($r['config'])) {
            $x = json_decode($r['config'], true);
            if (is_array($x)) {
                foreach ($x as $k => $v) {
                    if (!isset($r[$k]) || $r[$k] === '' || $r[$k] === null) $r[$k] = $v;
                }
            }
        }
        return $r;
    }

        // 按通道 ID 取完整配置（含 config 展开）
    public static function get($id)
    {
        if (!$id) return false;
        $r = self::row("SELECT * FROM pre_pay_channel WHERE id=:id LIMIT 1", array(':id' => intval($id)));
        if (!$r) return false;
        return self::expand($r);
    }

        // 子通道：本系统无独立子商户表，按同一行处理
    public static function getSub($id)
    {
        return self::get($id);
    }

        // 从任意配置数组里抽出公众号/小程序 appid + appsecret
    private static function fromRow($r)
    {
        if (!is_array($r)) return false;
        $pairs = array(
            array('appwxmp_appid', 'appwxmp_appsecret', 'wxmp'),
            array('appwxa_appid',  'appwxa_appsecret',  'wxa'),
            array('wxmp_appid',    'wxmp_appsecret',    'wxmp'),
            array('wxa_appid',     'wxa_appsecret',     'wxa'),
            array('wx_appid',      'wx_appsecret',      'wxmp'),
            array('appid',         'appsecret',         'wxmp'),
        );
        foreach ($pairs as $p) {
            if (!empty($r[$p[0]])) {
                return array(
                    'id'        => isset($r['id']) ? $r['id'] : 0,
                    'appid'     => $r[$p[0]],
                    'appsecret' => isset($r[$p[1]]) ? $r[$p[1]] : '',
                    'type'      => $p[2],
                );
            }
        }
        return false;
    }

        // 取公众号 / 小程序配置，供 wechat_oauth()
    public static function getWeixin($id = null)
    {
        // 1) 数字 ID：先按通道表查（管理员把公众号配在另一条通道里）
        if (is_numeric($id) && intval($id) > 0) {
            $r = self::get(intval($id));
            if ($r) {
                $wx = self::fromRow($r);
                if ($wx) return $wx;
            }
            // 兼容旧版独立微信表；表不存在时 row() 已静默返回 false
            $r2 = self::row("SELECT * FROM pre_weixin WHERE id=:id LIMIT 1", array(':id' => intval($id)));
            if ($r2) {
                $wx = self::fromRow($r2);
                if ($wx) return $wx;
            }
        }

        // 2) 直接传了 appid 字符串
        if (is_string($id) && $id !== '' && !is_numeric($id)) {
            global $conf;
            $secret = isset($conf['appwxmp_appsecret']) ? $conf['appwxmp_appsecret'] : '';
            return array('id' => 0, 'appid' => $id, 'appsecret' => $secret, 'type' => 'wxmp');
        }

        // 3) 回退：当前运行时支付通道（PayPlugin::run 注入）里的扩展字段
        global $channel, $conf;
        if (isset($channel) && is_array($channel)) {
            $wx = self::fromRow(self::expand($channel));
            if ($wx) return $wx;
        }
        // 4) 最后回退站点配置
        if (isset($conf) && is_array($conf)) {
            $wx = self::fromRow($conf);
            if ($wx) return $wx;
        }
        return false;
    }
}
