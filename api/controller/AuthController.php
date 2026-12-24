<?php
class AuthController {
    private $DB, $conf;
    public function __construct($DB,$conf){$this->DB=$DB;$this->conf=$conf;}
    public function makeToken(){
        $key=isset($_GET['key'])?daddslashes($_GET['key']):'';
        if(empty($key))ApiResponse::error(-5,'缺少key参数');
        // 使用密码学安全随机，避免 mt_rand(0,999)+time() 低熵被预测
        try {
            $addsalt=bin2hex(random_bytes(16));
        } catch (Throwable $e) {
            $addsalt=md5(uniqid('', true).SYS_KEY.microtime(true));
        }
        if(strtolower($key)===md5("APP".$_SERVER["HTTP_HOST"]."KEY"))$_SESSION["addsalt"]=$addsalt;
        $token=authcode($addsalt,"ENCODE","APP99KEYWW");
        ApiResponse::success(['token'=>$token,'time'=>time()]);
    }
}
