<?php
// 邮件系统管理控制器（由 admin/ajax.php 按领域拆分，逻辑等价迁移）
// 由 ajax.php 匹配到下列 act 时 require，处理完 controller 内 exit。
if(!defined('IN_CRONLITE'))exit();

switch($act){
case 'mailNotifySave':
    adminpermission('set', 2);
    $fields = ['message_type','message_duijie','message_buy','message_workorder','mail_recv','email_reg_open','email_login_open','mail_smtp','mail_port','mail_name','mail_pwd','mail_cloud','mail_name2','mail_apiuser','mail_apikey'];
    foreach ($fields as $f) {
        $val = isset($_POST[$f]) ? daddslashes(trim($_POST[$f])) : '';
        // 修复：UPDATE 改为 REPLACE INTO，确保记录不存在时也能插入
        $DB->exec("REPLACE INTO pre_config SET v=:val, k=:k", [':val'=>$val, ':k'=>$f]);
    }
    // 更新缓存，确保刷新后生效
    $CACHE->update();
    exit('{"code":0,"msg":"通知设置保存成功"}');
break;

case 'mailTemplateSaveAll':
    adminpermission('set', 2);
    try {
        $id = intval($_POST['id'] ?? 0);
        $name = daddslashes(trim($_POST['name'] ?? ''));
        $scene = daddslashes(trim($_POST['scene'] ?? ''));
        $subject = daddslashes(trim($_POST['subject'] ?? ''));
        $content = $_POST['content'] ?? '';
        $type = daddslashes(trim($_POST['type'] ?? 'text'));
        $html_dir = daddslashes(trim($_POST['html_dir'] ?? ''));
        $status = intval($_POST['status'] ?? 1);

        if (empty($name) || empty($subject) || empty($content)) {
            exit('{"code":-1,"msg":"请填写完整模板信息"}');
        }

        // 验证 type 值
        if (!in_array($type, ['text', 'html'])) {
            $type = 'text';
        }

        // 验证 html_dir 防止路径遍历
        if ($type == 'html' && !empty($html_dir)) {
            if (preg_match('/[\.\\/\x00]/', $html_dir)) {
                exit('{"code":-1,"msg":"HTML模板目录名包含非法字符"}');
            }
            $theme = daddslashes(trim($_POST['theme'] ?? ''));
            if (!empty($theme)) {
                $html_path = ROOT . 'includes/emailhtml/' . $theme . '/' . $html_dir . '/index.html';
            } else {
                $html_path = ROOT . 'includes/emailhtml/' . $html_dir . '/index.html';
            }
            if (!file_exists($html_path)) {
                exit('{"code":-1,"msg":"HTML模板文件不存在\n检查路径: ' . str_replace(ROOT, '', $html_path) . '\n主题: ' . $theme . '\n场景: ' . $html_dir . '"}');
            }
        }

        $data = [
            ':name' => $name,
            ':scene' => $scene,
            ':subject' => $subject,
            ':content' => $content,
            ':type' => $type,
            ':html_dir' => $html_dir,
            ':status' => $status,
        ];

        if ($id > 0) {
            $data[':id'] = $id;
            $DB->exec("UPDATE pre_mail_template SET name=:name, scene=:scene, subject=:subject, content=:content, type=:type, html_dir=:html_dir, status=:status, edittime=NOW() WHERE id=:id", $data);
            exit('{"code":0,"msg":"模板修改成功"}');
        } else {
            $DB->exec("INSERT INTO pre_mail_template (name, scene, subject, content, type, html_dir, status, addtime, edittime) VALUES (:name, :scene, :subject, :content, :type, :html_dir, :status, NOW(), NOW())", $data);
            exit('{"code":0,"msg":"模板添加成功"}');
        }
    } catch (Exception $e) {
        exit(json_encode([
            'code' => -1,
            'msg' => '数据库操作失败：' . $e->getMessage()
        ]));
    }
break;

case 'getHtmlTemplateVars':
    adminpermission('set', 1);
    $tpl = daddslashes(trim($_POST['tpl'] ?? ''));

    if (empty($tpl)) {
        exit(json_encode(['code' => -1, 'msg' => '模板名称不能为空']));
    }

    // 防止路径遍历
    if (preg_match('/[\\.\\/\\x00]/', $tpl)) {
        exit(json_encode(['code' => -1, 'msg' => '模板名称包含非法字符']));
    }

    $scene = daddslashes(trim($_POST['scene'] ?? ''));
    if (!empty($scene)) {
        $html_path = ROOT . 'includes/emailhtml/' . $tpl . '/' . $scene . '/index.html';
    } else {
        $html_path = ROOT . 'includes/emailhtml/' . $tpl . '/index.html';
    }
    if (!file_exists($html_path)) {
        exit(json_encode(['code' => -1, 'msg' => '模板文件不存在']));
    }

    $content = file_get_contents($html_path);

    // 提取模板中使用的变量
    preg_match_all('/\\{([a-zA-Z0-9_]+)\\}/', $content, $matches);
    $vars_found = array_unique($matches[1]);

    exit(json_encode([
        'code' => 0,
        'msg' => 'success',
        'data' => [
            'vars_found' => array_values($vars_found)
        ]
    ]));
break;

case 'getHtmlTemplate':
    adminpermission('set', 1);
    $tpl = daddslashes(trim($_POST['tpl'] ?? ''));
    $scene = daddslashes(trim($_POST['scene'] ?? 'system'));
    $custom = json_decode($_POST['custom'] ?? '{}', true);
    if (!is_array($custom)) $custom = [];

    if (empty($tpl)) {
        exit(json_encode(['code' => -1, 'msg' => '模板名称不能为空']));
    }

    // 防止路径遍历
    if (preg_match('/[\\.\\/\\x00]/', $tpl)) {
        exit(json_encode(['code' => -1, 'msg' => '模板名称包含非法字符']));
    }

    $scene = daddslashes(trim($_POST['scene'] ?? ''));
    if (!empty($scene)) {
        $html_path = ROOT . 'includes/emailhtml/' . $tpl . '/' . $scene . '/index.html';
    } else {
        $html_path = ROOT . 'includes/emailhtml/' . $tpl . '/index.html';
    }
    if (!file_exists($html_path)) {
        exit(json_encode(['code' => -1, 'msg' => '模板文件不存在']));
    }

    $content = file_get_contents($html_path);

    // 提取模板中使用的变量
    preg_match_all('/\\{([a-zA-Z0-9_]+)\\}/', $content, $matches);
    $vars_found = array_unique($matches[1]);

    // 场景示例数据（默认）
    $demoData = [
        'sitename' => $conf['sitename'] ?? '小杰云商城',
        'domain' => $_SERVER['HTTP_HOST'] ?? '',
        'date' => $date,
        'username' => '测试用户',
        'email' => 'test@example.com',
        'ip' => $clientip,
        'code' => '123456',
        'expire' => '5',
        'orderid' => '202506280001',
        'goodsname' => 'VIP会员月卡',
        'money' => '29.99',
        'kami' => "卡号：ABC123456789\n密码：XYZ987654321",
    ];

    // 合并自定义参数（自定义优先级更高）
    $demoData = array_merge($demoData, $custom);

    // 替换变量
    $preview = $content;
    foreach ($demoData as $key => $val) {
        $preview = str_replace('{' . $key . '}', htmlspecialchars($val), $preview);
    }

    // 将相对路径转为绝对URL
    $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
    $base_url = $protocol . '://' . ($_SERVER['HTTP_HOST'] ?? '') . '/includes/emailhtml/' . $tpl . '/';
    $preview = str_replace(['src="./', "src='./", 'href="./', "href='./"], ['src="' . $base_url, "src='" . $base_url, 'href="' . $base_url, "href='" . $base_url], $preview);

    exit(json_encode([
        'code' => 0,
        'msg' => 'success',
        'data' => [
            'preview' => $preview,
            'vars_found' => array_values($vars_found)
        ]
    ]));
break;

case 'mailTemplateSave':
    adminpermission('set', 2);
    try {
        $id = intval($_POST['id'] ?? 0);
        $name = daddslashes(trim($_POST['name']));
        $scene = daddslashes(trim($_POST['scene']));
        $subject = daddslashes(trim($_POST['subject']));
        $content = $_POST['content'];
        $status = intval($_POST['status'] ?? 1);

        if (empty($name) || empty($subject) || empty($content)) {
            exit('{"code":-1,"msg":"请填写完整模板信息"}');
        }

        $data = [
            ':name' => $name,
            ':scene' => $scene,
            ':subject' => $subject,
            ':content' => $content,
            ':status' => $status,
        ];

        if ($id > 0) {
            $data[':id'] = $id;
            $DB->exec("UPDATE pre_mail_template SET name=:name, scene=:scene, subject=:subject, content=:content, status=:status, edittime=NOW() WHERE id=:id", $data);
            exit('{"code":0,"msg":"模板修改成功"}');
        } else {
            $DB->exec("INSERT INTO pre_mail_template (name, scene, subject, content, status, addtime, edittime) VALUES (:name, :scene, :subject, :content, :status, NOW(), NOW())", $data);
            exit('{"code":0,"msg":"模板添加成功"}');
        }
    } catch (Exception $e) {
        exit(json_encode([
            'code' => -1,
            'msg' => '数据库操作失败：' . $e->getMessage()
        ]));
    }
break;

case 'mailTemplateDefault':
    adminpermission('set', 2);
    $id = intval($_POST['id']);
    $row = $DB->getRow("SELECT scene FROM pre_mail_template WHERE id=:id LIMIT 1", [':id'=>$id]);
    if ($row) {
        $DB->exec("UPDATE pre_mail_template SET is_default=0 WHERE scene=:scene", [':scene'=>$row['scene']]);
        $DB->exec("UPDATE pre_mail_template SET is_default=1 WHERE id=:id", [':id'=>$id]);
        exit('{"code":0,"msg":"设置成功"}');
    }
    exit('{"code":-1,"msg":"模板不存在"}');
break;

case 'mailTemplateDel':
    adminpermission('set', 2);
    $id = intval($_POST['id']);
    $DB->exec("DELETE FROM pre_mail_template WHERE id=:id AND is_default=0", [':id'=>$id]);
    exit('{"code":0,"msg":"删除成功"}');
break;

case 'mailSecuritySave':
    adminpermission('set', 2);
    $scene = daddslashes($_POST['scene']);
    $fields = ['send_interval','email_day_limit','ip_day_limit','ip_hour_limit','code_expire','code_length','captcha_before_send','ip_blacklist_check','email_blacklist_check','max_fail_per_ip','lock_duration','night_mode_start','night_mode_end','night_limit','region_limit'];
    $updates = [];
    $params = [':scene'=>$scene];
    foreach ($fields as $f) {
        $val = isset($_POST[$f]) ? daddslashes($_POST[$f]) : 0;
        $updates[] = "$f=:$f";
        $params[":$f"] = $val;
    }
    $updates[] = "region_allow=:region_allow";
    $updates[] = "region_deny=:region_deny";
    $updates[] = "edittime=NOW()";
    $params[':region_allow'] = daddslashes($_POST['region_allow'] ?? '');
    $params[':region_deny'] = daddslashes($_POST['region_deny'] ?? '');
    
    $sql = "UPDATE pre_mail_security SET ".implode(',', $updates)." WHERE scene=:scene";
    $DB->exec($sql, $params);
    exit('{"code":0,"msg":"保存成功"}');
break;

case 'mailBlacklistAdd':
    adminpermission('set', 2);
    $email = daddslashes(trim($_POST['email']));
    $type = intval($_POST['type']);
    $reason = daddslashes(trim($_POST['reason'] ?? ''));
    if (empty($email)) exit('{"code":-1,"msg":"请输入邮箱或域名"}');
    
    $DB->exec("INSERT INTO pre_email_blacklist (email, type, reason, is_enabled, addtime) VALUES (:email, :type, :reason, 1, NOW()) ON DUPLICATE KEY UPDATE type=:type, reason=:reason, is_enabled=1", [
        ':email' => $email,
        ':type' => $type,
        ':reason' => $reason
    ]);
    exit('{"code":0,"msg":"添加成功"}');
break;

case 'mailBlacklistToggle':
    adminpermission('set', 2);
    $id = intval($_POST['id']);
    $row = $DB->getRow("SELECT is_enabled FROM pre_email_blacklist WHERE id=:id LIMIT 1", [':id'=>$id]);
    if ($row) {
        $new_status = $row['is_enabled'] == 1 ? 0 : 1;
        $DB->exec("UPDATE pre_email_blacklist SET is_enabled=:status WHERE id=:id", [':status'=>$new_status, ':id'=>$id]);
        exit('{"code":0,"msg":"操作成功"}');
    }
    exit('{"code":-1,"msg":"记录不存在"}');
break;

case 'mailBlacklistDel':
    adminpermission('set', 2);
    $id = intval($_POST['id']);
    $DB->exec("DELETE FROM pre_email_blacklist WHERE id=:id", [':id'=>$id]);
    exit('{"code":0,"msg":"删除成功"}');
break;

case 'mailSendManual':
    adminpermission('set', 2);
    $to = daddslashes(trim($_POST['to_email']));
    $send_type = $_POST['send_type'];
    
    if (empty($to) || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
        exit('{"code":-1,"msg":"收件邮箱格式不正确"}');
    }
    
    if ($send_type == 'template') {
        $template_id = intval($_POST['template_id'] ?? 0);
        if ($template_id <= 0) exit('{"code":-1,"msg":"请选择模板"}');
        $template = $DB->getRow("SELECT * FROM pre_mail_template WHERE id=:id LIMIT 1", [':id'=>$template_id]);
        if (!$template) exit('{"code":-1,"msg":"模板不存在"}');
        
        $result = \lib\MailSystem::send($to, $template['scene'], ['username'=>'用户'], 0, '', '', false, array('skip_notify_check'=>1));
    } else {
        $subject = daddslashes(trim($_POST['subject'] ?? ''));
        $content = $_POST['content'] ?? '';
        if (empty($subject) || empty($content)) exit('{"code":-1,"msg":"请填写主题和内容"}');
        
        $result = \lib\MailSystem::send($to, 'system', ['username'=>'用户'], 0, $subject, $content, false, array('skip_notify_check'=>1));
    }
    
    exit(json_encode($result));
break;

case 'mailTestSend':
    adminpermission('set', 2);
    $to = $conf['mail_recv'] ? $conf['mail_recv'] : $conf['mail_name'];
    if (empty($to)) exit('{"code":-1,"msg":"未配置收信邮箱，请在邮件设置中配置"}');
    
    $send_type = $_POST['send_type'];
    if ($send_type == 'template') {
        $template_id = intval($_POST['template_id'] ?? 0);
        if ($template_id <= 0) exit('{"code":-1,"msg":"请选择模板"}');
        $template = $DB->getRow("SELECT * FROM pre_mail_template WHERE id=:id LIMIT 1", [':id'=>$template_id]);
        if (!$template) exit('{"code":-1,"msg":"模板不存在"}');
        
        $result = \lib\MailSystem::send($to, $template['scene'], ['username'=>'测试用户'], 0, '', '', false, array('skip_notify_check'=>1));
    } else {
        $subject = daddslashes(trim($_POST['subject'] ?? '测试邮件'));
        $content = $_POST['content'] ?? '<div style="max-width:600px;margin:0 auto;padding:20px;"><h2>测试邮件</h2><p>这是一封测试邮件，如果您收到说明邮件配置正确。</p></div>';
        if (empty($content)) {
            $content = '<div style="max-width:600px;margin:0 auto;font-family:Arial,sans-serif;background:#f5f5f5;padding:20px;"><div style="background:#fff;border-radius:8px;padding:30px;"><h2 style="color:#3482FF;">邮件测试</h2><p style="color:#666;">这是一封测试邮件。</p><p style="color:#666;">如果您收到此邮件，说明您的邮件配置正确！</p><hr><p style="color:#999;font-size:12px;text-align:center;">' . $conf['sitename'] . ' · ' . date('Y-m-d H:i:s') . '</p></div></div>';
        }
        $result = \lib\MailSystem::send($to, 'system', ['username'=>'测试用户'], 0, $subject, $content, false, array('skip_notify_check'=>1));
    }
    
    exit(json_encode($result));
break;

case 'mailConfigTest':
    adminpermission('set', 1);
    $to = $conf['mail_recv'] ? $conf['mail_recv'] : $conf['mail_name'];
    if (empty($to)) exit('{"code":-1,"msg":"未配置收信邮箱"}');
    
    $subject = '【' . $conf['sitename'] . '】邮件配置测试';
    $content = '<div style="max-width:600px;margin:0 auto;font-family:Arial,sans-serif;background:#f5f5f5;padding:20px;"><div style="background:#fff;border-radius:8px;padding:30px;box-shadow:0 2px 10px rgba(0,0,0,0.1);"><h2 style="color:#3482FF;border-bottom:2px solid #3482FF;padding-bottom:15px;">邮件配置测试</h2><p style="color:#666;font-size:15px;line-height:1.8;">尊敬的管理员，您好！</p><p style="color:#666;font-size:15px;line-height:1.8;">这是一封测试邮件，用于验证您的邮件配置是否正确。</p><div style="background:#f0f7ff;border-left:4px solid #3482FF;padding:15px 20px;margin:20px 0;"><p style="margin:5px 0;"><strong>发信模式：</strong>' . ($conf['mail_cloud']==0?'SMTP':($conf['mail_cloud']==1?'Sendcloud':'阿里云')) . '</p><p style="margin:5px 0;"><strong>测试时间：</strong>' . date('Y-m-d H:i:s') . '</p><p style="margin:5px 0;"><strong>服务器IP：</strong>' . $_SERVER['SERVER_ADDR'] . '</p></div><p style="color:#999;font-size:13px;">如果您收到此邮件，说明邮件配置正确，可以正常使用。</p><hr style="border:none;border-top:1px solid #eee;margin:25px 0;"><p style="color:#999;font-size:12px;text-align:center;">' . $conf['sitename'] . ' · ' . $_SERVER['HTTP_HOST'] . '</p></div></div>';
    
    // 接入统一邮件系统：由 MailSystem 负责通道（SMTP/Sendcloud/阿里云）、黑名单、打开追踪与日志，
    // 场景用 system + 自定义主题/正文，skip_notify_check=1 因为这是管理员主动触发的配置测试。
    if (!class_exists('\\lib\\MailSystem', false)) require_once ROOT . 'includes/lib/MailSystem.php';
    $result = \lib\MailSystem::send($to, 'system', array('username' => '管理员'), 0, $subject, $content, false, array('skip_notify_check' => 1));
    $ok = isset($result['code']) && intval($result['code']) === 0;
    $result_msg = $ok ? '测试发送成功' : (($result['msg'] ?? '') ?: '测试发送失败');

    if ($ok) {
        exit('{"code":0,"msg":"测试邮件发送成功，请查收"}');
    } else {
        exit(json_encode(array('code' => -1, 'msg' => '发送失败：' . $result_msg), JSON_UNESCAPED_UNICODE));
    }
break;
}
