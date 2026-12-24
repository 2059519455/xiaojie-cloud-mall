<?php
include("../includes/common.php");
if($islogin==1){}else exit("<script language='javascript'>window.location.href='./login.php';</script>");
$act=isset($_GET['act'])?daddslashes($_GET['act']):null;

@header('Content-Type: application/json; charset=UTF-8');

if(!checkRefererHost())exit('{"code":403}');

// 操作审计自动埋点（统一覆盖供货商增删改与资金/提现操作）
\lib\OptimizeHelper::auditAuto($DB, $act, array(
    'delSup'=>'删除供货商', 'setSup'=>'编辑供货商', 'supRecharge'=>'供货商加减款',
    'edittixian'=>'编辑提现记录', 'optixian'=>'审核供货商提现', 'set_tixian_note'=>'修改提现备注',
), isset($conf['admin_user'])?$conf['admin_user']:'admin', 0);

switch($act){

    case 'delSup': //删除站点
        adminpermission('site', 2);
        $sid=intval($_GET['sid']);
        if($DB->exec("DELETE FROM pre_supplier WHERE sid=:__cs0",array(':__cs0' => $sid))!==false)
            exit('{"code":0,"msg":"succ"}');
        else
            exit('{"code":-1,"msg":"删除失败！'.$DB->error().'"}');
        break;
    case 'setSup': //开启关闭站点
        adminpermission('site', 2);
        $sid=intval($_GET['sid']);
        $active=intval($_GET['active']);
        $DB->exec("update pre_supplier set status=:__cs0 where sid=:__cs1",array(':__cs0' => $active,':__cs1' => $sid));
        exit('{"code":0,"msg":"succ"}');
        break;
    case 'supRecharge': //分站充值
        adminpermission('site', 2);
        $sid=intval($_POST['sid']);
        $do=intval($_POST['actdo']);
        $rmb=floatval($_POST['rmb']);
        $remark=trim($_POST['remark']);
        $row=$DB->getRow("select sid,rmb from pre_supplier where sid=:__cs0 limit 1",array(':__cs0' => $sid));
        if(!$row)
            exit('{"code":-1,"msg":"当前供货商不存在！"}');
        if($do==1 && $rmb>$row['rmb'])$rmb=$row['rmb'];
        if($remark)$addstr = '（'.$remark.'）';
        if($do==0){
            changeSupMoney($sid, $rmb, true, '加款', '后台加款'.$rmb.'元'.$addstr);
        }else{
            changeSupMoney($sid, $rmb, false, '扣除', '后台扣款'.$rmb.'元'.$addstr);
        }
        exit('{"code":0,"msg":"succ"}');
        break;
    case 'getsuptixian': //查看提现信息
        adminpermission('tixian', 2);
        $id=intval($_GET['id']);
        $rows=$DB->getRow("select * from pre_suptixian where id=:__cs0 limit 1",array(':__cs0' => $id));
        if(!$rows)
            exit('{"code":-1,"msg":"当前提现记录不存在！"}');
        $data = '<div class="form-group"><div class="input-group"><div class="input-group-addon">提现方式</div><select class="form-control" id="pay_type" default="'.$rows['pay_type'].'"><option value="0">支付宝</option><option value="1">微信</option><option value="2">QQ钱包</option></select></div></div>';
        $data .= '<div class="form-group"><div class="input-group"><div class="input-group-addon">提现账号</div><input type="text" id="pay_account" value="'.$rows['pay_account'].'" class="form-control" required/></div></div>';
        $data .= '<div class="form-group"><div class="input-group"><div class="input-group-addon">提现姓名</div><input type="text" id="pay_name" value="'.$rows['pay_name'].'" class="form-control" required/></div></div>';
        $data .= '<input type="submit" id="save" onclick="saveInfo('.$id.')" class="btn btn-primary btn-block" value="保存">';
        $result=array("code"=>0,"msg"=>"succ","data"=>$data);
        exit(json_encode($result));
        break;
    case 'edittixian': //修改提现信息
        adminpermission('tixian', 2);
        $id=intval($_POST['id']);
        $pay_type=trim(daddslashes($_POST['pay_type']));
        $pay_account=trim(daddslashes($_POST['pay_account']));
        $pay_name=trim(daddslashes($_POST['pay_name']));
        $sds=$DB->exec("update `pre_suptixian` set `pay_type`=:__cs0,`pay_account`=:__cs1,`pay_name`=:__cs2 where `id`=:__cs3",array(':__cs0' => $pay_type,':__cs1' => $pay_account,':__cs2' => $pay_name,':__cs3' => $id));
        if($sds!==false)
            exit('{"code":0,"msg":"修改记录成功！"}');
        else
            exit('{"code":-1,"msg":"修改记录失败！'.$DB->error().'"}');
        break;
    case 'optixian': //操作提现
        adminpermission('tixian', 2);
        $id=intval($_POST['id']);
        $op=$_POST['op'];
        if($op == 'delete'){
            $sql="DELETE FROM pre_suptixian WHERE id='$id'";
            if($DB->exec($sql)!==false)
                exit('{"code":0,"msg":"删除成功！"}');
            else
                exit('{"code":-1,"msg":"删除失败！'.$DB->error().'"}');
        }elseif($op == 'complete'){
            $trow = $DB->getRow("select * from pre_suptixian where id=:__cs0 limit 1",array(':__cs0' => $id));
            if($DB->exec("update pre_suptixian set status=1,endtime=NOW() where id=:__cs0",array(':__cs0' => $id))!==false){
                // 提现审核通过通知供货商
                if($trow){
                    $srow = $DB->getRow("select user,email,phone from pre_supplier where sid='".$trow['sid']."' limit 1");
                    if($srow){
                        $vars = array('supplier'=>$srow['user'],'money'=>$trow['money'],'status'=>'已通过，请注意查收','email'=>$srow['email'],'phone'=>$srow['phone']);
                        notify_push('sup_tixian', $vars, array('email'=>$srow['email'],'phone'=>$srow['phone'],'channels'=>array('sms','mail')));
                    }
                }
                exit('{"code":0,"msg":"已变更为已完成状态"}');
            }else
                exit('{"code":-1,"msg":"变更失败！'.$DB->error().'"}');
        }elseif($op == 'reset'){
            if($DB->exec("update pre_suptixian set status=0 where id=:__cs0",array(':__cs0' => $id))!==false)
                exit('{"code":0,"msg":"已变更为未完成状态"}');
            else
                exit('{"code":-1,"msg":"变更失败！'.$DB->error().'"}');
        }elseif($op == 'fail'){
            // 修复：驳回退回必须写供货商账户（原误用 changeUserMoney 写到主站 pre_site），
            // 且仅允许从「待审核 status=0」流转一次，防止重复点击/并发重复退回。
            $rows=$DB->getRow("select * from pre_suptixian where id=:__cs0 limit 1",array(':__cs0' => $id));
            if(!$rows || intval($rows['status'])!==0) exit('{"code":-1,"msg":"该提现记录当前状态不可退回"}');
            $reason=$conf['sup_skimg']==1?'提现账号错误或收款图无法识别，请修改后重新提交！':'提现账号错误，请修改后重新提交！';

            // 通过条件 UPDATE 抢占状态（status=0 -> 2），affected=1 才说明本次抢到退款权
            $affected=$DB->execRows("update pre_suptixian set status=2,note=:__cs0,endtime=NOW() where id=:__cs1 AND status=0",array(':__cs0' => $reason,':__cs1' => $id));
            if($affected===1){
                $refunded = false;
                if(file_exists(ROOT.'sup/core/Money.php')){
                    require_once ROOT.'sup/core/Money.php';
                    $refunded = \sup\Money::change($rows['sid'], $rows['money'], true, '提现退回', '提现驳回退回余额'.$rows['money'].'元');
                }
                if(!$refunded){
                    // 退款失败则回滚状态，允许管理员重试，避免「钱没退、状态却已驳回」
                    $DB->exec("update pre_suptixian set status=0,note='' where id=:__cs0 AND status=2",array(':__cs0' => $id));
                    exit('{"code":-1,"msg":"退款写入供货商余额失败，请重试"}');
                }
                // 提现驳回通知供货商
                $srow = $DB->getRow("select user,email,phone from pre_supplier where sid='".$rows['sid']."' limit 1");
                if($srow){
                    $vars = array('supplier'=>$srow['user'],'money'=>$rows['money'],'status'=>'已驳回（'.$reason.'），金额已退回余额','email'=>$srow['email'],'phone'=>$srow['phone']);
                    notify_push('sup_tixian', $vars, array('email'=>$srow['email'],'phone'=>$srow['phone'],'channels'=>array('sms','mail')));
                }
                exit('{"code":0,"msg":"已成功退回到供货商余额"}');
            }else
                exit('{"code":-1,"msg":"退回失败或已被处理，请刷新后重试"}');
        }
        break;
    case 'tixian_note': //提现失败原因
        $id=intval($_POST['id']);
        $rows=$DB->getRow("select * from pre_suptixian where id=:__cs0 limit 1",array(':__cs0' => $id));
        $result=array("code"=>0,"msg"=>"succ","result"=>$rows['note']);
        exit(json_encode($result));
        break;
    case 'set_tixian_note': //修改提现失败原因
        adminpermission('tixian', 2);
        $id=intval($_POST['id']);
        $result=trim(daddslashes($_POST['result']));
        $sds=$DB->exec("update `pre_suptixian` set `note`=:__cs0 where `id`=:__cs1",array(':__cs0' => $result,':__cs1' => $id));
        if($sds!==false)
            exit('{"code":0,"msg":"修改成功！"}');
        else
            exit('{"code":-1,"msg":"修改失败！'.$DB->error().'"}');
        break;

    default:
        exit('{"code":-4,"msg":"No Act"}');
        break;
}