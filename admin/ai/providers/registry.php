<?php
if(!defined('AI_GUARD')) exit('Access Denied');

require_once __DIR__ . '/base.php';
require_once __DIR__ . '/deepseek.php';
require_once __DIR__ . '/kimi.php';
require_once __DIR__ . '/doubao.php';

class AiRegistry {
    // 新增厂商：复制一个适配器文件，在此数组加一行即可
    public static $map = array(
        'deepseek' => 'DeepSeekProvider',
        'kimi'     => 'KimiProvider',
        'doubao'   => 'DoubaoProvider',
    );

    
    public static function get($conf) {
        $name = isset($conf['ai_provider']) && $conf['ai_provider'] ? $conf['ai_provider'] : 'deepseek';
        if(!isset(self::$map[$name])) $name = 'deepseek';
        $cls = self::$map[$name];
        $key = isset($conf['ai_apikey_' . $name]) ? $conf['ai_apikey_' . $name] : '';
        if(!$key) throw new Exception('未配置 ' . $name . ' 的API Key，请先到【AI助手设置】填写');
        $model = isset($conf['ai_model']) && $conf['ai_model'] ? $conf['ai_model'] : '';
        $baseUrl = isset($conf['ai_baseurl_' . $name]) ? trim($conf['ai_baseurl_' . $name]) : '';
        return new $cls($key, $model, $baseUrl);
    }

    public static function providerNames() {
        return array_keys(self::$map);
    }
}
