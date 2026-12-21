<?php
if(!defined('AI_GUARD')) exit('Access Denied');

class DeepSeekProvider extends AiBaseProvider {
    protected $baseUrl = 'https://api.deepseek.com';

    public function name() { return 'deepseek'; }
    public function defaultModel() { return 'deepseek-chat'; }
    public function modelList() { return array('deepseek-chat', 'deepseek-reasoner'); }
}
