<?php
class ApiResponse {
    public static function success($data=null,$msg='请求成功'){ echo json_encode(['code'=>1,'msg'=>$msg,'time'=>time(),'data'=>$data],JSON_UNESCAPED_UNICODE); exit; }
    public static function error($code=-1,$msg='请求失败',$data=null){ $r=['code'=>$code,'msg'=>$msg,'time'=>time()]; if($data!==null)$r['data']=$data; echo json_encode($r,JSON_UNESCAPED_UNICODE); exit; }
}
