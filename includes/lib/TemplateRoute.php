<?php
// 统一模板路由：集中管理三套控制台（user/sup/admin）的 CDN 映射与静态资源地址。
// 从各自的 head.php 等价收敛而来，URL 与原逻辑逐一对应，行为不变。
namespace lib;

class TemplateRoute
{
    /**
     * 返回 CDN 公共库前缀（等价替换原 head.php 里的 cdnpublic 分支）
     * @param array  $conf      全局配置
     * @param string $variant   'user' | 'sup'（两种风格的默认源/备用源不同）
     */
    public static function cdnPrefix($conf, $variant = 'user')
    {
        $v = isset($conf['cdnpublic']) ? intval($conf['cdnpublic']) : 0;
        if ($variant === 'sup') {
            $map = array(
                1 => '//lib.baomitu.com/',
                2 => 'https://cdn.bootcdn.net/ajax/libs/',
                4 => '//s1.pstatp.com/cdn/expire-1-M/',
            );
            $default = '//lib.baomitu.com/';
        } else {
            $map = array(
                1 => 'https://lib.baomitu.com/',
                2 => 'https://cdn.bootcdn.net/ajax/libs/',
                4 => 'https://www.zstatic.net/',
            );
            $default = 'https://lib.baomitu.com/';
        }
        return isset($map[$v]) ? $map[$v] : $default;
    }

    /** 静态资源服务器前缀（三套一致） */
    public static function cdnServer($conf)
    {
        return !empty($conf['staticurl']) ? '//' . $conf['staticurl'] . '/' : '../';
    }

    /** 当前脚本所在站点根 URL（admin/head.php 的 siteurl 计算，等价迁移） */
    public static function siteUrl($server)
    {
        $scriptpath = str_replace('\\', '/', $server['SCRIPT_NAME']);
        $scriptpath = substr($scriptpath, 0, strrpos($scriptpath, '/'));
        $scriptpath = substr($scriptpath, 0, strrpos($scriptpath, '/'));
        $scheme = (!empty($server['SERVER_PORT']) && intval($server['SERVER_PORT']) == 443)
            ? 'https://' : 'http://';
        return $scheme . $server['HTTP_HOST'] . $scriptpath . '/';
    }
}
