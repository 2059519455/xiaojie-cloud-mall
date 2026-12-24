<?php
class PayController {
    private $DB, $conf;
    public function __construct($DB,$conf){$this->DB=$DB;$this->conf=$conf;}
    public function handle($act,$params,$zid,$userrow){
        if($act==='pay')$this->pay($params,$zid,$userrow);
        else ApiResponse::error(-5,'未知下单接口');
    }
    public function pay($params,$zid,$userrow){
        if(!$userrow||$zid<=0)ApiResponse::error(-4,'认证信息无效');
        $tid=isset($params['tid'])?intval($params['tid']):0;
        $num=isset($params['num'])?intval($params['num']):1;if($num<1)$num=1;
        $input=[];for($i=1;$i<=5;$i++){$k='input'.$i;if($i==1)$k='input';if(isset($params[$k]))$input[]=daddslashes($params[$k]);}
        $inputStr=implode('|',$input);if(!$inputStr)ApiResponse::error(-5,'下单参数不能为空');
        if(!$tid)ApiResponse::error(-5,'商品ID不能为空');
        $tool=$this->DB->getRow("SELECT * FROM pre_tools WHERE tid=:t AND active=1 LIMIT 1",[':t'=>$tid]);
        if(!$tool)ApiResponse::error(-5,'商品不存在或已下架');
        if($tool['close']==1)ApiResponse::error(-5,'商品已下架');
        $priceObj=new \lib\Price($zid,$userrow);$priceObj->setToolInfo($tid,$tool);
        $price=$priceObj->getToolPrice($tid);$need=round($price*$num,2);
        if($userrow['rmb']<$need)ApiResponse::error(-1,'余额不足，请先充值');
        $trade_no=date('YmdHis').rand(111,999);
        $ip=$_SERVER['REMOTE_ADDR']??'0.0.0.0';
        $this->DB->exec("INSERT INTO pre_pay(trade_no,tid,input,num,addtime,name,money,ip,userid,status) VALUES(:tn,:tid,:in,:n,NOW(),:na,:m,:ip,:uid,0)",[':tn'=>$trade_no,':tid'=>$tid,':in'=>$inputStr,':n'=>$num,':na'=>$tool['name'],':m'=>$need,':ip'=>$ip,':uid'=>$zid]);
        $affected = $this->DB->exec("UPDATE pre_site SET rmb=rmb-:need WHERE zid=:zid AND rmb >= :need",[':need'=>$need,':zid'=>$zid]);
if ($affected == 0) {
    ApiResponse::error(-1, '余额不足，请刷新后重试');
    return;
}
        $this->DB->exec("UPDATE pre_pay SET status=1 WHERE trade_no=:tn AND status=0",[':tn'=>$trade_no]);
        addPointRecord($zid,$need,'消费','API购买 '.$tool['name']);
        $srow=['tid'=>$tid,'num'=>$num,'input'=>$inputStr,'zid'=>$zid,'money'=>$need,'trade_no'=>$trade_no,'userid'=>$zid];
        $orderid=processOrder($srow);
        if($orderid){
            $res=['code'=>0,'message'=>'success','orderid'=>$orderid,'trade_no'=>$trade_no];
            $djzt=$this->DB->getColumn("SELECT djzt FROM pre_orders WHERE id=:id LIMIT 1",[':id'=>$orderid]);
            if($djzt==3){
                $rs=$this->DB->query("SELECT * FROM pre_faka WHERE tid=:t AND orderid=:o ORDER BY kid ASC",[':t'=>$tid,':o'=>$orderid]);
                $kmdata=[];while($r=$rs->fetch(PDO::FETCH_ASSOC))$kmdata[]=!empty($r['pw'])?['card'=>$r['km'],'pass'=>$r['pw']]:['card'=>$r['km']];
                $res['faka']=true;$res['kmdata']=$kmdata;
            }
            ApiResponse::success($res);
        }else ApiResponse::error(-1,'下单失败：'.$this->DB->error());
    }
}
