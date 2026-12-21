<?php
class AuthController {
    private $DB, $conf;
    public function __construct($DB,$conf){$this->DB=$DB;$this->conf=$conf;}
    public function makeToken(){
        $key=isset($_GET['key'])?daddslashes($_GET['key']):'';
        if(empty($key))ApiResponse::error(-5,'缺少key参数');
        $addsalt=md5(mt_rand(0,999).time());
        if(strtolower($key)===md5("APP".$_SERVER["HTTP_HOST"]."KEY"))$_SESSION["addsalt"]=$addsalt;
        $token=authcode($addsalt,"ENCODE","APP99KEYWW");
        ApiResponse::success(['token'=>$token,'time'=>time()]);
    }
}
