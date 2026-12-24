<?php
// 前台客服AJAX接口
include("../includes/common.php");
require_once("../includes/chat_session_helper.php");
require_once("../includes/chat_ai_helper.php");
include("../includes/chat_auto_reply.php");
@header('Content-Type: application/json; charset=UTF-8');

$act = isset($_GET['act']) ? $_GET['act'] : null;
$user_ip = real_ip();
$user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';

function getSessionId($DB, $user_ip, $user_agent) {
    global $islogin2, $userrow;
    // 表结构固定（install/database/install.sql），直接读写全部字段
    $zid = ($islogin2 == 1 && isset($userrow['zid'])) ? intval($userrow['zid']) : 0;

    if($zid > 0) {
        $row = $DB->getRow("SELECT * FROM shua_chat_session WHERE zid=? AND status=1 ORDER BY id DESC LIMIT 1", [$zid]);
    } else {
        $row = $DB->getRow("SELECT * FROM shua_chat_session WHERE zid=0 AND user_ip=? AND status=1 ORDER BY id DESC LIMIT 1", [$user_ip]);
    }
    if($row) return $row['id'];

    $ua = substr($user_agent, 0, 450);
    // 新会话自动进入 AI：只有「自动托管」总开关 + 「新会话自动 AI」都开时才生效
    $ai_new = (intval(chat_ai_conf('chat_ai_auto', 0)) === 1
               && intval(chat_ai_conf('chat_ai_auto_new', 0)) === 1) ? 1 : 0;
    $DB->exec("INSERT INTO shua_chat_session (`zid`,`user_id`,`username`,`user_ip`,`user_agent`,`status`,`ai_enabled`,`last_msg_time`,`create_time`) VALUES (?,?,?,?,?,1,?,NOW(),NOW())",
        [$zid, $zid, '', $user_ip, $ua, $ai_new]);
    $session_id = $DB->lastInsertId();

    // 会话被客服关闭后，访客再打开窗口会拿到全新会话：写一条可见提示，
    // 避免历史消息"凭空消失"且用户不知情。用消息承载，三个前台挂件都无需改动。
    if($session_id){
        $prev = null;
        try{
            if($zid > 0){
                $prev = $DB->getRow("SELECT id FROM shua_chat_session WHERE zid=? AND status=0 ORDER BY id DESC LIMIT 1", [$zid]);
            }else{
                $prev = $DB->getRow("SELECT id FROM shua_chat_session WHERE zid=0 AND user_ip=? AND status=0 ORDER BY id DESC LIMIT 1", [$user_ip]);
            }
        }catch(Exception $e){}
        if($prev){
            chat_system_message($DB, $session_id,
                '【系统】上一会话 #'.intval($prev['id']).' 已结束，已为您开启新会话，请直接描述您的问题。');
        }
    }
    return $session_id;
}

switch($act){
    // 全站客服会话惰性维护：前台进入对话轮询一次、之后每10秒轮询一次。
    // 触发全站超时自动关闭 + 关闭前临近提醒；不创建/读取任何会话，纯维护。
    case 'idle_tick':
        $minutes = isset($conf['chat_autoclose']) ? intval($conf['chat_autoclose']) : 0;
        $closed = 0; $warned = 0;
        if ($minutes > 0) {
            try { $warned = chat_autoclose_warn($DB, $minutes); } catch (Throwable $e) { $warned = 0; }
            try { $closed = chat_autoclose_idle($DB, $minutes); } catch (Throwable $e) { $closed = 0; }
        }
        exit(json_encode(array('code' => 0, 'closed' => $closed, 'warned' => $warned)));
        break;
    case 'get':
        // 获取会话和消息
        $session_id = getSessionId($DB, $user_ip, $user_agent);
        // ③ 消费自动托管队列：访客页面开着才需要回复，每次最多 1 条
        chat_ai_process_queue($DB, $session_id);
        $messages = $DB->getAll("SELECT * FROM shua_chat_message WHERE session_id=? ORDER BY id ASC LIMIT 100", [$session_id]);
        $data = [];
        foreach($messages as $msg){
            $data[] = [
                'id' => $msg['id'],
                'sender' => $msg['sender'],
                'content' => $msg['content'],
                'type' => $msg['type'],
                'is_ai' => intval($msg['is_ai']),
                'is_system' => intval($msg['is_system'] ?? 0),
                'create_time' => $msg['create_time']
            ];
        }
        exit(json_encode(['code'=>0,'session_id'=>$session_id,'session_status'=>1,'data'=>$data]));
        break;
    case 'get_orders':
        // 获取用户订单
        $data = [];
        if(isset($islogin2) && $islogin2 === 1){
            // 用户已登录，获取其订单
            $orders = $DB->getAll("SELECT o.id, t.name, o.money, o.status, o.addtime 
                                 FROM shua_orders o 
                                 LEFT JOIN shua_tools t ON o.tid = t.tid 
                                 WHERE o.userid = ? 
                                 ORDER BY o.id DESC LIMIT 20", [$userrow['zid']]);
            
            foreach($orders as $order){
                $data[] = [
                    'id' => $order['id'],
                    'name' => $order['name'],
                    'money' => $order['money'],
                    'status' => $order['status'],
                    'addtime' => $order['addtime']
                ];
            }
        }
        exit(json_encode(['code'=>0,'data'=>$data]));
        break;
    case 'send':
        // 发送消息（支持图片）
        $session_id = getSessionId($DB, $user_ip, $user_agent);
        // 双保险：绝不把消息写进已关闭会话
        $srow = chat_get_session($DB, $session_id);
        if(!$srow || intval($srow['status']) !== 1){
            exit(json_encode(['code'=>-3,'msg'=>'会话已结束，请刷新页面后重新发送']));
        }

        // 获取订单ID
        $order_id = isset($_POST['order_id']) ? intval($_POST['order_id']) : 0;
        
        // 防刷屏功能实现
        $chat_anti_spam_enable = $conf['chat_anti_spam_enable'] ?? 1;
        if($chat_anti_spam_enable == 1){
            // 自动检查表是否存在，不存在则创建
            try {
                $prefix = $conf['prefix'] ?? 'shua_';
                $table_name = "{$prefix}chat_ban";
                
                // 检查表是否存在
                $stmt = $DB->query("SHOW TABLES LIKE :__cs0",array(':__cs0' => $table_name));
                $table_exists = $stmt->rowCount() > 0;
                
                if (!$table_exists) {
                    // 创建表
                    $sql = "CREATE TABLE $table_name (
                        id INT AUTO_INCREMENT PRIMARY KEY,
                        user_ip VARCHAR(50) NOT NULL,
                        user_agent VARCHAR(255) NULL,
                        session_id VARCHAR(50) NOT NULL,
                        ban_time INT NOT NULL,
                        ban_end_time DATETIME NOT NULL,
                        create_time DATETIME NOT NULL
                    )";
                    
                    $DB->exec($sql);
                }
            } catch (Exception $e) {
                // 表创建失败不影响程序运行，但可以记录日志
                // error_log('Failed to create chat ban table: ' . $e->getMessage());
            }
            // 检查用户是否被封禁
            $ban_info = $DB->getRow("SELECT * FROM shua_chat_ban WHERE user_ip=? AND ban_end_time>NOW() LIMIT 1", [$user_ip]);
            if($ban_info){
                // 计算剩余封禁时间
                $ban_end = strtotime($ban_info['ban_end_time']);
                $now = time();
                $remaining = $ban_end - $now;
                $remaining_text = '';
                if($remaining < 60){
                    $remaining_text = "{$remaining}秒";
                }elseif($remaining < 3600){
                    $remaining_text = floor($remaining/60)."分钟";
                }else{
                    $remaining_text = floor($remaining/3600)."小时";
                }
                exit(json_encode(['code'=>-7,'msg'=>'您已被禁言，剩余时间：{$remaining_text}']));
            }
            
            // 检查一分钟内发送的消息数量
            $max_messages = $conf['chat_max_messages'] ?? 10;
            $one_minute_ago = date('Y-m-d H:i:s', time() - 60);
            $msg_count = $DB->getColumn("SELECT COUNT(*) FROM shua_chat_message WHERE session_id=? AND sender='user' AND create_time>?", [$session_id, $one_minute_ago]);
            
            if($msg_count >= $max_messages){
                // 获取用户的违规次数
                $violations = $DB->getColumn("SELECT COUNT(*) FROM shua_chat_ban WHERE user_ip=?", [$user_ip]);
                
                // 设置封禁时长
                if($violations >= 1){
                    // 二次违规，封禁一天
                    $ban_time = $conf['chat_second_ban_time'] ?? 24;
                    $ban_end_time = date('Y-m-d H:i:s', time() + ($ban_time * 3600));
                    $ban_msg = "由于您在短时间内发送消息过多（二次违规），已被禁言{$ban_time}小时";
                }else{
                    // 首次违规，封禁3分钟
                    $ban_time = $conf['chat_first_ban_time'] ?? 3;
                    $ban_end_time = date('Y-m-d H:i:s', time() + ($ban_time * 60));
                    $ban_msg = "由于您在短时间内发送消息过多，已被禁言{$ban_time}分钟";
                }
                
                // 记录封禁信息
                $DB->exec("INSERT INTO shua_chat_ban (user_ip, user_agent, session_id, ban_time, ban_end_time, create_time) VALUES (?,?,?,?,?,NOW())", 
                          [$user_ip, $user_agent, $session_id, $ban_time, $ban_end_time]);
                
                // 清除用户的刷屏消息（只保留最早的几条）
                $keep_count = 5; // 保留的消息数量
                $delete_ids = $DB->getCol("SELECT id FROM shua_chat_message WHERE session_id=? AND sender='user' AND create_time>? ORDER BY id DESC LIMIT ?", 
                                         [$session_id, $one_minute_ago, $msg_count - $keep_count]);
                if(!empty($delete_ids)){
                    $DB->exec("DELETE FROM shua_chat_message WHERE id IN (".implode(',', $delete_ids).")");
                }
                
                exit(json_encode(['code'=>-7,'msg'=>$ban_msg]));
            }
        }
        $content = trim($_POST['content'] ?? '');
        $type = 0;
        if(isset($_FILES['image']) && $_FILES['image']['size']>0){
            // 获取图片上传限制配置
            $chat_image_limit_enable = $conf['chat_image_limit_enable'] ?? 1;
            $chat_image_max_size = ($conf['chat_image_max_size'] ?? 2048) * 1024; // 转换为字节
            $chat_image_formats = strtolower($conf['chat_image_formats'] ?? 'jpg,jpeg,png,gif,webp');
            $allowed_formats = array_map('trim', explode(',', $chat_image_formats));
            
            // 获取文件信息
            $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            $file_size = $_FILES['image']['size'];
            $file_type = $_FILES['image']['type'];
            $allowed_mime_types = array('image/jpeg', 'image/png', 'image/gif', 'image/webp');
            
            // 检查文件大小
            if($file_size > $chat_image_max_size){
                exit(json_encode(['code'=>-5,'msg'=>'图片大小超过限制，请上传小于'.($chat_image_max_size/1024).'KB的图片']));
            }
            
            // 检查图片格式
            if(!in_array($ext, $allowed_formats)){
                exit(json_encode(['code'=>-6,'msg'=>'不支持的图片格式，请上传'.implode(',', $allowed_formats).'格式的图片']));
            }
            
            // 检查MIME类型
            if(!in_array($file_type, $allowed_mime_types)){
                exit(json_encode(['code'=>-6,'msg'=>'不支持的文件类型，请上传真实的图片文件']));
            }
            
            // 检查文件是否为真实图片
            $image_info = getimagesize($_FILES['image']['tmp_name']);
            if (!$image_info) {
                exit(json_encode(['code'=>-6,'msg'=>'请上传真实的图片文件']));
            }
            
            $filename = 'chat_'.date('YmdHis').'_'.rand(1000,9999).'.'.$ext;
            $filepath = ROOT.'assets/img/chat/'.$filename;
            if(!is_dir(ROOT.'assets/img/chat/')) mkdir(ROOT.'assets/img/chat/',0755,true);
            if(move_uploaded_file($_FILES['image']['tmp_name'], $filepath)){
                $content = '/assets/img/chat/'.$filename;
                $type = 1;
            }else{
                exit(json_encode(['code'=>-1,'msg'=>'图片上传失败']));
            }
        }
        // 处理视频上传
        if(isset($_FILES['video']) && $_FILES['video']['size']>0){
            // 检查视频上传是否开启
            $chat_video_enable = $conf['chat_video_enable'] ?? 1;
            if($chat_video_enable != 1){
                exit(json_encode(['code'=>-10,'msg'=>'视频上传功能已关闭']));
            }
            
            // 获取视频上传限制配置
            $chat_video_max_size = ($conf['chat_video_max_size'] ?? 10) * 1024 * 1024; // 转换为字节，默认10MB
            $allowed_video_formats = ['mp4'];
            $allowed_video_mime_types = ['video/mp4'];
            
            // 获取文件信息
            $ext = strtolower(pathinfo($_FILES['video']['name'], PATHINFO_EXTENSION));
            $file_size = $_FILES['video']['size'];
            $file_type = $_FILES['video']['type'];
            
            // 检查文件大小
            if($file_size > $chat_video_max_size){
                exit(json_encode(['code'=>-8,'msg'=>'视频大小超过限制，请上传小于'.($chat_video_max_size/1024/1024).'MB的视频']));
            }
            
            // 检查视频格式
            if(!in_array($ext, $allowed_video_formats)){
                exit(json_encode(['code'=>-9,'msg'=>'不支持的视频格式，请上传MP4格式的视频']));
            }
            
            // 检查MIME类型
            if(!in_array($file_type, $allowed_video_mime_types)){
                exit(json_encode(['code'=>-9,'msg'=>'不支持的文件类型，请上传真实的MP4视频文件']));
            }
            
            $filename = 'chat_video_'.date('YmdHis').'_'.rand(1000,9999).'.'.$ext;
            $filepath = ROOT.'assets/img/chat/'.$filename;
            if(!is_dir(ROOT.'assets/img/chat/')) mkdir(ROOT.'assets/img/chat/',0755,true);
            if(move_uploaded_file($_FILES['video']['tmp_name'], $filepath)){
                $content = '/assets/img/chat/'.$filename;
                $type = 2; // 2表示视频类型
            }else{
                exit(json_encode(['code'=>-1,'msg'=>'视频上传失败']));
            }
        }
        if(empty($content)) exit(json_encode(['code'=>-1,'msg'=>'消息内容不能为空']));
        
        // 违禁词检查（仅对文本消息进行检查）
        if($type == 0 && checkProhibitedWords($content)) {
            exit(json_encode(['code'=>-3,'msg'=>getProhibitedMessage()]));
        }
        
        // 如果选择了订单，在消息中添加订单信息
        if($order_id > 0 && $type == 0) {
            // 获取订单详情
            $order = $DB->getRow("SELECT o.id, t.name, o.input, o.money, o.status 
                                 FROM shua_orders o 
                                 LEFT JOIN shua_tools t ON o.tid = t.tid 
                                 WHERE o.id = ? AND o.userid = ? LIMIT 1", [$order_id, isset($userrow['zid']) ? $userrow['zid'] : 0]);
            
            if($order) {
                // 添加订单信息到消息内容
                $content .= "\n\n【订单信息】\n";
                $content .= "订单号：#{$order['id']}\n";
                $content .= "商品名称：{$order['name']}\n";
                $content .= "商品链接/账号：{$order['input']}\n";
                $content .= "订单金额：{$order['money']}元\n";
                $content .= "订单状态：" . ($order['status'] == 1 ? '已完成' : ($order['status'] == 0 ? '处理中' : '失败'));
            }
        }
        
        $result = $DB->exec("INSERT INTO shua_chat_message (session_id,sender,content,type,is_ai,create_time) VALUES (?,?,?,?,0,NOW())", [$session_id,'user',$content,$type]);
        if($result === false) exit(json_encode(['code'=>-2,'msg'=>'数据库写入失败:'.print_r($DB->error(),true)]));
        $user_msg_id = $DB->lastInsertId();
        $DB->exec("UPDATE shua_chat_session SET last_msg_time=NOW(), status=1 WHERE id=?", [$session_id]);
        
        // 自动回复处理
        $auto_reply = getAutoReply($content);
        if($auto_reply) {
            $DB->exec("INSERT INTO shua_chat_message (session_id,sender,content,type,create_time) VALUES (?,?,?,?,NOW())", [$session_id,'admin',$auto_reply['reply'],0]);
            $DB->exec("UPDATE shua_chat_session SET last_msg_time=NOW() WHERE id=?", [$session_id]);
            exit(json_encode(['code'=>0,'msg'=>'发送成功','auto_reply'=>$auto_reply]));
        }
        
        // 关键词自动回复没命中时，才进入 AI 三层漏斗（敏感词/未开托管会自动跳过）
        $ai_mode = chat_ai_enqueue($DB, $session_id, $user_msg_id, $content, $type);
        exit(json_encode(['code'=>0,'msg'=>'发送成功','ai_mode'=>$ai_mode]));
        break;
    default:
        exit(json_encode(['code'=>-4,'msg'=>'No Act']));
}