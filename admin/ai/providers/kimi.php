<?php
if(!defined('AI_GUARD')) exit('Access Denied');

class KimiProvider extends AiBaseProvider {
    protected $baseUrl = 'https://api.moonshot.cn/v1';

    public function name() { return 'kimi'; }
    public function defaultModel() { return 'kimi-k2.6'; }
    public function modelList() {
        // 重要：moonshot-v1 全系列已于2026-08-31官方下线（调用返回404）
        return array('kimi-k2.6', 'kimi-k2.7-code', 'kimi-k2.7-code-highspeed', 'kimi-k2-turbo-preview', 'kimi-k2-0905-preview');
    }
}
