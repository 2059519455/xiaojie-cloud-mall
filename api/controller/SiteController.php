<?php
class SiteController {
    private $DB, $conf;
    public function __construct($DB,$conf){$this->DB=$DB;$this->conf=$conf;}
    public function info(){
        $c1=$this->DB->getColumn("SELECT count(*) FROM pre_orders");
        $c2=$this->DB->getColumn("SELECT count(*) FROM pre_orders WHERE status>=1");
        $c3=$this->DB->getColumn("SELECT count(*) FROM pre_site");
        ApiResponse::success([
            'sitename'=>$this->conf['sitename'],'kfqq'=>$this->conf['qq']?:$this->conf['kfqq'],
            'anounce'=>$this->conf['anounce'],'modal'=>$this->conf['modal'],'bottom'=>$this->conf['bottom'],
            'alert'=>$this->conf['alert'],'gg_search'=>$this->conf['gg_search'],'gg_panel'=>$this->conf['gg_panel']??'',
            'version'=>defined('VERSION')?VERSION:'2.0','build'=>$this->conf['build'],
            'orders'=>intval($c1),'orders1'=>intval($c2),'sites'=>intval($c3),'api_version'=>'2.0'
        ]);
    }
}
