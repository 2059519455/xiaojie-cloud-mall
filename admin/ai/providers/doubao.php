<?php
if(!defined('AI_GUARD')) exit('Access Denied');

class DoubaoProvider extends AiBaseProvider {
    protected $baseUrl = 'https://ark.cn-beijing.volces.com/api/v3';

    public function name() { return 'doubao'; }
    public function defaultModel() { return ''; } // 需填接入点ID ep-xxxx
    public function modelList() { return array(''); }
}
