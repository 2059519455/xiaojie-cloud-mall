<?php
class GoodsController {
    private $DB, $conf;
    public function __construct($DB,$conf){$this->DB=$DB;$this->conf=$conf;}
    public function handle($act,$params,$zid=0,$userrow=null){
        switch($act){
            case 'classlist':$this->classList();break;
            case 'classlistall':$this->classListAll();break;
            case 'subclasslist':$this->subClassList();break;
            case 'goodslist':$this->goodsList($zid,$userrow);break;
            case 'goodslistbycid':$this->goodsListByCid($params,$zid,$userrow);break;
            case 'goodsdetails':$this->goodsDetails($params,$zid,$userrow);break;
            case 'getleftcount':$this->getLeftCount($params);break;
            default:ApiResponse::error(-5,'未知商品接口');
        }
    }
        // 主分类列表（仅返回pid=0的分类）
    public function classList(){
        $rs=$this->DB->query("SELECT * FROM pre_class WHERE active=1 AND (pid=0 OR pid IS NULL) ORDER BY sort ASC");
        $data=[];while($r=$rs->fetch(PDO::FETCH_ASSOC))$data[]=['cid'=>intval($r['cid']),'zid'=>intval($r['zid']),'sort'=>intval($r['sort']),'name'=>$r['name'],'shopimg'=>$r['shopimg']??'','active'=>intval($r['active'])];
        ApiResponse::success($data,'succ');
    }
        // 全部分类列表（包含子分类，子分类绑定在父分类下）
    public function classListAll(){
        $rs=$this->DB->query("SELECT * FROM pre_class WHERE active=1 ORDER BY sort ASC");
        $all=[];while($r=$rs->fetch(PDO::FETCH_ASSOC)){
            $all[]=['cid'=>intval($r['cid']),'zid'=>intval($r['zid']),'pid'=>intval($r['pid']??0),'sort'=>intval($r['sort']),'name'=>$r['name'],'shopimg'=>$r['shopimg']??'','active'=>intval($r['active'])];
        }
        // 构建树形结构
        $tree=[];
        foreach($all as $c){
            if($c['pid']==0){
                $c['children']=[];
                $tree[]=$c;
            }
        }
        foreach($all as $c){
            if($c['pid']>0){
                foreach($tree as &$parent){
                    if($parent['cid']==$c['pid']){
                        $parent['children'][]=$c;
                        break;
                    }
                }
            }
        }
        ApiResponse::success($tree,'succ');
    }
        // 全部子分类列表（返回所有pid>0的分类，带parent_id标识）
    public function subClassList(){
        $rs=$this->DB->query("SELECT * FROM pre_class WHERE active=1 AND pid>0 ORDER BY pid ASC,sort ASC");
        $data=[];while($r=$rs->fetch(PDO::FETCH_ASSOC)){
            $data[]=['cid'=>intval($r['cid']),'zid'=>intval($r['zid']),'parent_id'=>intval($r['pid']),'sort'=>intval($r['sort']),'name'=>$r['name'],'shopimg'=>$r['shopimg']??'','active'=>intval($r['active'])];
        }
        ApiResponse::success($data,'succ');
    }
    public function goodsList($zid=0,$userrow=null){
        $priceObj=null;if($zid>0&&$userrow){$priceObj=new \lib\Price($zid,$userrow);}
        $rs=$this->DB->query("SELECT * FROM pre_tools WHERE active=1 ORDER BY cid ASC,sort ASC");
        $data=[];while($r=$rs->fetch(PDO::FETCH_ASSOC)){
            $price=$r['price'];if($priceObj){$priceObj->setToolInfo($r['tid'],$r);$price=$priceObj->getToolPrice($r['tid']);}
            $isfaka=0;$stock=$r['stock'];if($r['is_curl']==4){$stock=$this->DB->getColumn("SELECT count(*) FROM pre_faka WHERE tid=:t AND orderid=0",[':t'=>$r['tid']]);$isfaka=1;}
            $data[]=['tid'=>intval($r['tid']),'cid'=>intval($r['cid']),'name'=>$r['name'],'shopimg'=>$r['shopimg']??'','close'=>intval($r['close']),'price'=>floatval($price),'value'=>intval($r['value']),'isfaka'=>$isfaka,'stock'=>$stock!==null?intval($stock):null,'input'=>$r['input'],'inputs'=>$r['inputs']??'','desc'=>$r['desc']??'','alert'=>$r['alert']??'','repeat'=>intval($r['repeat']),'multi'=>intval($r['multi']),'min'=>intval($r['min']),'max'=>intval($r['max']),'sales'=>intval($r['sales']),'validate'=>intval($r['validate']),'valiserv'=>$r['valiserv']??'','prices'=>$r['prices']??''];
        }
        ApiResponse::success($data,'succ');
    }
    public function goodsListByCid($params,$zid=0,$userrow=null){
        $cid=isset($params['cid'])?intval($params['cid']):0;
        $priceObj=null;if($zid>0&&$userrow){$priceObj=new \lib\Price($zid,$userrow);}
        $rs=$this->DB->query("SELECT * FROM pre_tools WHERE cid=:c AND active=1 ORDER BY sort ASC",[':c'=>$cid]);
        $data=[];while($r=$rs->fetch(PDO::FETCH_ASSOC)){
            $price=$r['price'];if($priceObj){$priceObj->setToolInfo($r['tid'],$r);$price=$priceObj->getToolPrice($r['tid']);}
            $isfaka=0;$stock=$r['stock'];if($r['is_curl']==4){$stock=$this->DB->getColumn("SELECT count(*) FROM pre_faka WHERE tid=:t AND orderid=0",[':t'=>$r['tid']]);$isfaka=1;}
            $data[]=['tid'=>intval($r['tid']),'cid'=>intval($r['cid']),'sort'=>intval($r['sort']),'name'=>$r['name'],'value'=>intval($r['value']),'price'=>floatval($price),'input'=>$r['input'],'inputs'=>$r['inputs']??'','desc'=>$r['desc']??'','alert'=>$r['alert']??'','shopimg'=>$r['shopimg']??'','validate'=>intval($r['validate']),'valiserv'=>$r['valiserv']??'','repeat'=>intval($r['repeat']),'multi'=>intval($r['multi']),'close'=>intval($r['close']),'prices'=>$r['prices']??'','min'=>intval($r['min']),'max'=>intval($r['max']),'sales'=>intval($r['sales']),'isfaka'=>$isfaka,'stock'=>$stock!==null?intval($stock):null];
        }
        ApiResponse::success($data,'succ');
    }
    public function goodsDetails($params,$zid=0,$userrow=null){
        $tid=isset($params['tid'])?intval($params['tid']):0;if(!$tid)ApiResponse::error(-1,'商品ID不能为空');
        $tool=$this->DB->getRow("SELECT * FROM pre_tools WHERE tid=:t AND active=1 LIMIT 1",[':t'=>$tid]);if(!$tool)ApiResponse::error(-1,'商品不存在');
        $price=$tool['price'];if($zid>0&&$userrow){$po=new \lib\Price($zid,$userrow);$po->setToolInfo($tid,$tool);$price=$po->getToolPrice($tid);}
        $cn='';if($tool['cid']){$c=$this->DB->getRow("SELECT name FROM pre_class WHERE cid=:c LIMIT 1",[':c'=>$tool['cid']]);$cn=$c['name']??'';}
        $stock=$tool['stock'];if($tool['is_curl']==4)$stock=$this->DB->getColumn("SELECT count(*) FROM pre_faka WHERE tid=:t AND orderid=0",[':t'=>$tid]);
        ApiResponse::success(['tid'=>intval($tool['tid']),'cid'=>intval($tool['cid']),'class_name'=>$cn,'name'=>$tool['name'],'value'=>intval($tool['value']),'price'=>floatval($price),'input'=>$tool['input'],'inputs'=>$tool['inputs']??'','desc'=>$tool['desc']??'','alert'=>$tool['alert']??'','shopimg'=>$tool['shopimg']??'','validate'=>intval($tool['validate']),'valiserv'=>$tool['valiserv']??'','min'=>intval($tool['min']),'max'=>intval($tool['max']),'repeat'=>intval($tool['repeat']),'multi'=>intval($tool['multi']),'close'=>intval($tool['close']),'sales'=>intval($tool['sales']),'stock'=>$stock!==null?intval($stock):null,'is_curl'=>intval($tool['is_curl']),'prices'=>$tool['prices']??'']);
    }
    public function getLeftCount($params){
        $tid=isset($params['tid'])?intval($params['tid']):0;if(!$tid)ApiResponse::error(-1,'商品ID不能为空');
        $tool=$this->DB->getRow("SELECT is_curl,stock FROM pre_tools WHERE tid=:t LIMIT 1",[':t'=>$tid]);if(!$tool)ApiResponse::error(-1,'商品不存在');
        $count=$tool['is_curl']==4?$this->DB->getColumn("SELECT count(*) FROM pre_faka WHERE tid=:t AND orderid=0",[':t'=>$tid]):$tool['stock'];
        ApiResponse::success(['tid'=>$tid,'stock'=>intval($count??0)]);
    }
}
