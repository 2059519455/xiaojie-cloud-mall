<?php
class CloneController {
    private $DB, $conf;
    public function __construct($DB,$conf){$this->DB=$DB;$this->conf=$conf;}
    public function handle($params){
        $key=isset($params['key'])?daddslashes($params['key']):'';
        if(!$key)ApiResponse::error(-5,'克隆密钥不能为空');
        $expected=md5($GLOBALS['password_hash'].md5(SYS_KEY).$this->conf['apikey']);
        if($key!==$expected)ApiResponse::error(-4,'克隆密钥错误');
        $rs=$this->DB->query("SELECT * FROM pre_class ORDER BY cid ASC");$class=[];while($r=$rs->fetch(PDO::FETCH_ASSOC))$class[]=$r;
        $rs=$this->DB->query("SELECT * FROM pre_tools ORDER BY tid ASC");$tools=[];while($r=$rs->fetch(PDO::FETCH_ASSOC))$tools[]=$r;
        $rs=$this->DB->query("SELECT id,url,type FROM pre_shequ ORDER BY id ASC");$shequ=[];while($r=$rs->fetch(PDO::FETCH_ASSOC))$shequ[]=$r;
        $rs=$this->DB->query("SELECT * FROM pre_price ORDER BY id ASC");$price=[];while($r=$rs->fetch(PDO::FETCH_ASSOC))$price[]=$r;
        ApiResponse::success(['class'=>$class,'tools'=>$tools,'shequ'=>$shequ,'price'=>$price]);
    }
}
