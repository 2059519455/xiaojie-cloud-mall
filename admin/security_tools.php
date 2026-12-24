<?php
// 安全中心·运维工具端点：清模板缓存 / 场景模板对照 / 代码健康自检 / 资金对账
include("../includes/common.php");
if ($islogin <> 1) exit(json_encode(['code'=>-1,'msg'=>'未登录']));
adminpermission('set', 1);

$do = isset($_GET['do']) ? $_GET['do'] : '';

// ---------- 1. 一键清除邮件模板缓存 ----------
if ($do === 'clear_mail_cache') {
    $n = 0;
    foreach (glob(sys_get_temp_dir() . '/mail_cache_*.tmp') as $f) { if (@unlink($f)) $n++; }
    exit(json_encode(['code'=>0,'msg'=>'已清除 '.$n.' 个邮件模板缓存文件，新模板即时生效','count'=>$n]));
}

// ---------- 2. 通知场景-模板-收件人对照 ----------
if ($do === 'scene_map') {
    require_once SYSTEM_ROOT . 'mail_scene_map.php';
    $map = mail_scene_map();
    $tpls = $DB->getAll("SELECT scene,name,type,theme,html_dir,status FROM pre_mail_template ORDER BY scene,id");
    $byScene = [];
    foreach ($tpls as $t) { $byScene[$t['scene']][] = $t; }
    // 场景开关配置
    $notify = [];
    foreach ($DB->getAll("SELECT k,v FROM pre_config WHERE k LIKE 'notify_%'") as $r) { $notify[$r['k']] = $r['v']; }
    $rows = [];
    foreach ($map as $scene=>$name) {
        $ts = isset($byScene[$scene]) ? $byScene[$scene] : [];
        $tplDesc = [];
        foreach ($ts as $t) {
            $tplDesc[] = $t['name'].'['.$t['type'].'/'.$t['theme'].($t['html_dir']?'/'.$t['html_dir']:'').']'.($t['status']?'':'·停用');
        }
        $sw = [];
        foreach (['mail','sms','msg'] as $ch) {
            $k = 'notify_'.$scene.'_'.$ch;
            if (array_key_exists($k, $notify)) $sw[] = $ch.'='.$notify[$k];
        }
        $rows[] = ['scene'=>$scene,'name'=>$name,'templates'=>$tplDesc ? implode('；',$tplDesc) : '（无专用模板，走默认）','switch'=>$sw ? implode(' ',$sw) : '—'];
    }
    exit(json_encode(['code'=>0,'rows'=>$rows]));
}

// ---------- 3. 代码健康自检 ----------
if ($do === 'health_scan') {
    $root = dirname(rtrim(SYSTEM_ROOT, '/\\')) . DIRECTORY_SEPARATOR; // 站点根目录（SYSTEM_ROOT 指向 includes/）
    $findings = [];
    // 3.1 exec 返回值与整数比较（历史 bug 模式）
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
    $assign = [];
    $checked = 0;
    $self = __FILE__;
    foreach ($it as $f) {
        $p = $f->getPathname();
        if ($f->getExtension() !== 'php') continue;
        if (strpos($p, '/vendor/') !== false || strpos($p, '/install/') !== false) continue;
        if (realpath($p) === realpath($self)) continue; // 排除自检工具自身
        $lines = @file($p); if (!$lines) continue;
        $local = [];
        foreach ($lines as $i=>$line) {
            if (preg_match('/\$(\w+)\s*=\s*\$DB->exec\s*\(/', $line, $m)) $local[$m[1]] = $i;
            if (preg_match('/\$(\w+)\s*(===|!==|==|!=)\s*(-?\d+)/', $line, $m2) && isset($local[$m2[1]]) && ($i-$local[$m2[1]])<=15) {
                $findings[] = ['level'=>'高','type'=>'exec行数误用','file'=>str_replace($root,'',$p),'line'=>$i+1,'desc'=>'对 exec() 布尔返回值做整数比较，条件恒真/恒假'];
            }
        }
        $checked++;
    }
    // 3.2 危险函数（跳过注释行与只读 /proc 的监控调用，降低误报）
    foreach ($it as $f) {
        $p = $f->getPathname();
        if ($f->getExtension() !== 'php') continue;
        if (strpos($p, '/vendor/') !== false || strpos($p, '/install/') !== false) continue;
        if (realpath($p) === realpath($self)) continue;
        $lines = @file($p); if (!$lines) continue;
        foreach ($lines as $i=>$line) {
            $t = ltrim($line);
            if (strpos($t,'//')===0 || strpos($t,'#')===0 || strpos($t,'*')===0) continue; // 纯注释
            if (preg_match('/\b(eval|system|shell_exec|passthru|assert)\s*\(/', $line, $m)) {
                // shell_exec 仅用于读取 /proc 系统信息的视为安全
                if ($m[1]==='shell_exec' && stripos($line,'/proc/')!==false) continue;
                $findings[] = ['level'=>'中','type'=>'危险函数','file'=>str_replace($root,'',$p),'line'=>$i+1,'desc'=>'出现 '.$m[1].'() 调用，需人工确认'];
            }
        }
    }
    exit(json_encode(['code'=>0,'scanned'=>$checked,'findings'=>$findings]));
}

// ---------- 4. 资金对账 ----------
if ($do === 'fund_reconcile') {
    // 用户余额：流水收入-支出 与 当前 rmb 对比（仅提示，因历史/初始余额可能不一致）
    $userRmb = floatval($DB->getColumn("SELECT COALESCE(SUM(rmb),0) FROM pre_site"));
    $userIn  = floatval($DB->getColumn("SELECT COALESCE(SUM(point),0) FROM pre_points WHERE point>0"));
    $userOut = floatval($DB->getColumn("SELECT COALESCE(SUM(-point),0) FROM pre_points WHERE point<0"));
    $supRmb  = floatval($DB->getColumn("SELECT COALESCE(SUM(rmb),0) FROM pre_supplier"));
    $supIn   = floatval($DB->getColumn("SELECT COALESCE(SUM(point),0) FROM pre_suppoints WHERE point>0"));
    $supOut  = floatval($DB->getColumn("SELECT COALESCE(SUM(-point),0) FROM pre_suppoints WHERE point<0"));
    // 真正可判定的异常：余额为负
    $negUser = intval($DB->getColumn("SELECT COUNT(*) FROM pre_site WHERE rmb<0"));
    $negSup  = intval($DB->getColumn("SELECT COUNT(*) FROM pre_supplier WHERE rmb<0"));
    exit(json_encode(['code'=>0,'data'=>[
        'user'=>['rmb'=>round($userRmb,2),'income'=>round($userIn,2),'outcome'=>round($userOut,2),'net'=>round($userIn-$userOut,2),'neg_count'=>$negUser],
        'sup' =>['rmb'=>round($supRmb,2),'income'=>round($supIn,2),'outcome'=>round($supOut,2),'net'=>round($supIn-$supOut,2),'neg_count'=>$negSup],
    ]]));
}

exit(json_encode(['code'=>-1,'msg'=>'未知操作']));
