<?php
namespace lib;

class MailSystem {

        // 最大重试次数
    const MAX_RETRY = 3;
        // 基础重试间隔（秒）
    const RETRY_DELAY = 2;
        // 日志内容最大长度
    const LOG_MAX_LENGTH = 50000;
        // 邮件队列表名
    const QUEUE_TABLE = 'pre_mail_queue';
        // 熔断连续失败阈值
    const CIRCUIT_FAILURE_THRESHOLD = 10;
        // 熔断冷却时间（秒）
    const CIRCUIT_COOLDOWN = 300;
        // 模板缓存有效期（秒）
    const TEMPLATE_CACHE_TTL = 3600;
        // Cron 最大执行时间（秒）
    const CRON_MAX_EXEC_TIME = 25;

        // 场景模式映射（用于夜间发送统计隔离）
    const SCENE_MODE_MAP = [
        'register' => 0, 'login' => 0, 'query' => 0,
        'findpass' => 1, 'reset' => 1,
        'changebind' => 2,
    ];

        // 默认错误文案（可通过 $conf['mail_messages'] 覆盖）
    static private $defaultMessages = [
        'email_invalid'         => '收件邮箱格式不正确',
        'email_blacklisted'     => '该邮箱已被限制发送',
        'template_missing'      => '邮件模板不存在',
        'queue_failed'          => '加入队列失败',
        'send_success'          => '发送成功',
        'send_failed'           => '发送失败',
        'rate_limit_email_day'  => '该邮箱今日发送次数已达上限({limit}次)',
        'rate_limit_ip_day'     => '您今日发送次数已达上限，已临时锁定',
        'rate_limit_ip_hour'    => '您当前小时发送次数已达上限',
        'rate_limit_night'      => '夜间时段发送次数已达上限',
        'rate_limit_interval'   => '发送过于频繁，请{remain}秒后再试',
        'rate_limit_lock'       => '发送过于频繁，请{remain}分钟后再试',
        'ip_blacklisted'        => '您的IP已被限制',
        'region_denied'         => '当前地区暂不支持发送',
        'code_expired'          => '验证码已过期',
        'code_mismatch'         => '验证码与邮箱不匹配',
        'code_error'            => '验证码错误',
        'code_not_sent'         => '验证码未发送或已过期',
        'verify_success'        => '验证成功',
        'circuit_open'          => 'SMTP服务暂时不可用，请稍后重试',
        'max_same_code'         => '验证码发送次数已达上限，请使用已发送的验证码或等待过期后重试',
        'host_invalid'          => '请求来源不合法',
        'email_change_success'  => '邮箱修改成功',
        'email_change_fail'   => '邮箱修改失败',
        'email_already_used'    => '该邮箱已被其他账号使用',
        'email_same'            => '新邮箱不能与当前邮箱相同',
    ];

        // 获取数据库表前缀
    static private function getTablePrefix($config = []) {
        $conf = self::getConf($config);
        return $conf['dbqz'] ?? 'shua';
    }

        // 获取完整表名（自动适配前缀）
    static private function table($name, $config = []) {
        $prefix = self::getTablePrefix($config);
        // 如果 name 已经是 pre_ 开头，替换为实际前缀
        if (strpos($name, 'pre_') === 0) {
            $name = $prefix . '_' . substr($name, 4);
        }
        return $name;
    }

        // 获取配置化的错误文案
    static private function msg($key, $replacements = []) {
        global $conf;
        $messages = $conf['mail_messages'] ?? self::$defaultMessages;
        $msg = $messages[$key] ?? $key;
        foreach ($replacements as $k => $v) {
            $msg = str_replace('{' . $k . '}', $v, $msg);
        }
        return $msg;
    }

        // 获取客户端 IP（兼容 CLI 环境）
    static private function getClientIp() {
        if (PHP_SAPI === 'cli') {
            return '0.0.0.0';
        }
        // 优先使用 REMOTE_ADDR（直连客户端真实IP，不可伪造）
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        // 仅在服务器位于可信代理后时，才从 X-Forwarded-For 取最后一个可信IP
        $conf = self::getConf();
        if (!empty($conf['mail_trust_proxy']) && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ips = array_map('trim', explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']));
            // 从右向左遍历，找到第一个非内网IP
            foreach (array_reverse($ips) as $fwd_ip) {
                if (filter_var($fwd_ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    $ip = $fwd_ip;
                    break;
                }
            }
        }
        return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
    }

        // 获取当前时间（兼容无全局 $date 环境）
    static private function getDate($config = []) {
        return $config['date'] ?? $GLOBALS['date'] ?? date('Y-m-d H:i:s');
    }

        // 获取数据库实例
    static private function getDB($config = []) {
        return $config['DB'] ?? $GLOBALS['DB'] ?? null;
    }

        // 获取配置数组
    static private function getConf($config = []) {
        return $config['conf'] ?? $GLOBALS['conf'] ?? [];
    }

        // 解析站点域名（防 HTTP_HOST 伪造，优先使用配置）
    static private function getDomain($config = []) {
        $conf = self::getConf($config);
        if (!empty($conf['siteurl'])) {
            $host = parse_url($conf['siteurl'], PHP_URL_HOST);
            if ($host) return $host;
        }
        if (!empty($conf['domain'])) {
            return $conf['domain'];
        }
        if (PHP_SAPI === 'cli') {
            return 'localhost';
        }
        return $_SERVER['HTTP_HOST'] ?? 'localhost';
    }

        // 发送邮件（统一入口）
    static public function send($to, $scene, $vars = [], $zid = 0, $customSubject = '', $customContent = '', $useQueue = false, $config = []) {
        $DB = self::getDB($config);
        $conf = self::getConf($config);
        $date = self::getDate($config);
        $clientip = $config['clientip'] ?? $GLOBALS['clientip'] ?? self::getClientIp();

        // 1. 基础校验
        if (empty($to) || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return ['code' => -1, 'msg' => self::msg('email_invalid')];
        }

        // 1.5 统一通知中心开关
        // NotifyCenter 统一分发时已判定开关并透传 skip_notify_check=1，避免重复判定。
        // 手动测试邮件等非业务场景调用方可传 skip_notify_check=1 绕过。
        if (empty($config['skip_notify_check'])) {
            if (array_key_exists('notify_enable', $conf) && empty($conf['notify_enable'])) {
                return ['code' => -2, 'msg' => '统一通知中心已关闭'];
            }
            $sceneKey = 'notify_' . $scene . '_mail';
            if (array_key_exists($sceneKey, $conf) && empty($conf[$sceneKey])) {
                return ['code' => -2, 'msg' => '场景【' . $scene . '】邮件通知已关闭'];
            }
        }

        // 2. 检查邮箱黑名单
        if (self::isEmailBlacklisted($to, $DB, $config)) {
            return ['code' => -1, 'msg' => self::msg('email_blacklisted')];
        }

        // 3. 获取模板
        $template_id = 0;
        $is_html = false;
        $alt_body = '';

        if (!empty($customContent)) {
            $subject = $customSubject ?: ($conf['sitename'] ?? '系统') . ' - 系统通知';
            $content = $customContent;
            $template_id = 0;
            $is_html = true;
            $alt_body = strip_tags($content);
            $alt_body = html_entity_decode($alt_body, ENT_QUOTES, 'UTF-8');
            $alt_body = preg_replace('/\s+/', ' ', $alt_body);
        } else {
            // 优先场景模板，回退 system 默认模板
            $template = $DB->getRow("SELECT * FROM " . self::table('pre_mail_template', $config) . " WHERE scene=:scene AND status=1 AND is_default=1 LIMIT 1", [':scene' => $scene]);
            if (!$template) {
                $template = $DB->getRow("SELECT * FROM " . self::table('pre_mail_template', $config) . " WHERE scene='system' AND status=1 AND is_default=1 LIMIT 1");
            }
            if (!$template) {
                return ['code' => -1, 'msg' => self::msg('template_missing')];
            }
            $subject = $template['subject'];
            $template_id = $template['id'];

            $theme = $template['theme'] ?? 'default';
        if ($template['type'] == 'html' && !empty($template['html_dir'])) {
                $html_dir = $template['html_dir'];
                if (!preg_match('/^[a-zA-Z0-9_-]+$/', $html_dir)) {
                    return ['code' => -1, 'msg' => 'HTML模板目录名包含非法字符'];
                }
                if (!preg_match('/^[a-zA-Z0-9_-]+$/', $theme)) {
                    return ['code' => -1, 'msg' => '模板主题包含非法字符'];
                }
                $html_path = ROOT . 'includes/emailhtml/' . $theme . '/' . $html_dir . '/index.html';

                // 模板文件缓存
                $cacheKey = 'mail_tpl_' . $theme . '_' . $html_dir;
                $content = self::getCache($cacheKey);

                if ($content === null && file_exists($html_path)) {
                    $content = file_get_contents($html_path);
                    self::setCache($cacheKey, $content);
                    $is_html = true;
                } elseif ($content !== null) {
                    $is_html = true;
                } else {
                    $content = $template['content'];
                    $is_html = false;
                }

                if ($is_html) {
                    // 生成纯文本备用版本
                    $alt_body = strip_tags($content);
                    $alt_body = html_entity_decode($alt_body, ENT_QUOTES, 'UTF-8');
                    $alt_body = preg_replace('/\s+/', ' ', $alt_body);

                    // 将模板中的相对路径转为绝对 URL（图片等资源）
                    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
                    $domain = self::getDomain($config);
                    $base_url = $protocol . '://' . $domain . '/includes/emailhtml/' . $theme . '/' . $html_dir . '/';
                    $parent_url = rtrim(dirname($base_url), '/') . '/';

                    // 先替换 ../ 为 parent_url
                    $content = str_replace('src="../', 'src="' . $parent_url, $content);
                    $content = str_replace("src='../", "src='" . $parent_url, $content);
                    $content = str_replace('href="../', 'href="' . $parent_url, $content);
                    $content = str_replace("href='../", "href='" . $parent_url, $content);
                    $content = str_replace('url("../', 'url("' . $parent_url, $content);
                    $content = str_replace("url('../", "url('" . $parent_url, $content);
                    $content = str_replace('url(../', 'url(' . $parent_url, $content);

                    // 再替换 ./ 为 base_url（图片等资源）
                    $content = str_replace('src="./', 'src="' . $base_url, $content);
                    $content = str_replace("src='./", "src='" . $base_url, $content);
                    $content = str_replace('url("./', 'url("' . $base_url, $content);
                    $content = str_replace("url('./", "url('" . $base_url, $content);
                    $content = str_replace('url(./', 'url(' . $base_url, $content);
                    $content = str_replace('href="./', 'href="' . $base_url, $content);
                    $content = str_replace("href='./", "href='" . $base_url, $content);

                    // CSS 处理：读取 theme 的 style.css 拼接到 <head> 中
                    $css_file = ROOT . 'includes/emailhtml/' . $theme . '/style.css';
                    $css_content = '';
                    if (file_exists($css_file)) {
                        $css_content = @file_get_contents($css_file);
                    }
                    if (!empty($css_content)) {
                        // 移除 CSS 中的注释，减少体积
                        $css_content = preg_replace('/\/\*.*?\*\//s', '', $css_content);
                        $css_content = preg_replace('/\s+/', ' ', $css_content);
                        $css_content = trim($css_content);
                        // 将 CSS 拼接到 </head> 之前
                        $style_tag = '<style type="text/css">' . $css_content . '</style>';
                        $content = str_replace('</head>', $style_tag . '</head>', $content);
                    }
                    // CSS 处理结束
                }
            } else {
                $content = $template['content'];
                $is_html = false;
            }
        }

        // 4. 渲染模板变量（统一替换）
        $merged_vars = [];
        foreach ($vars as $k => $v) {
            $key = (strpos($k, '{') === 0) ? $k : '{' . $k . '}';
            $merged_vars[$key] = self::escapeVar($v, $is_html);
        }

        $default_vars = [
            '{sitename}' => self::escapeVar($conf['sitename'] ?? '小杰云商城', $is_html),
            '{domain}'   => self::escapeVar(self::getDomain($config), $is_html),
            '{date}'     => self::escapeVar($date, $is_html),
            '{username}' => self::escapeVar($merged_vars['{username}'] ?? ($merged_vars['username'] ?? '用户'), $is_html),
            '{email}'    => self::escapeVar($to, $is_html),
            '{ip}'       => self::escapeVar($clientip, $is_html),
        ];
        foreach ($default_vars as $k => $v) {
            if (!isset($merged_vars[$k])) {
                $merged_vars[$k] = $v;
            }
        }
        foreach ($merged_vars as $key => $val) {
            $subject = str_replace($key, $val, $subject);
            $content = str_replace($key, $val, $content);
        }
        // 兜底：模板含 {content} 但调用方未提供 content 时，用场景默认文案替换，
        // 避免 balance_change 回退 system 模板、工单关闭等场景发出裸占位符。
        if (strpos($content, '{content}') !== false) {
            $__contentMap = array(
                'workorder_close' => '您提交的工单已处理完成，请登录用户中心查看。',
                'register_success' => '注册成功，欢迎使用我们的服务。',
                'stock_alert' => '商品库存不足，请登录后台及时处理。',
                'system' => '您有一条新的系统通知，请登录查看。',
            );
            $__fallback = isset($__contentMap[$scene]) ? $__contentMap[$scene] : $__contentMap['system'];
            $content = str_replace('{content}', self::escapeVar($__fallback, $is_html), $content);
        }

        // 如果kami为空，删除卡密区域（兼容旧模板 kami-section 与新主题模板 kami 结构）
        if (empty($vars['kami']) && empty($vars['{kami}'])) {
            $content = preg_replace('/<!-- 卡密信息.*?-->/s', '', $content);
            $content = preg_replace('/<div[^>]*class="kami-section"[^>]*>.*?<\/div>/s', '', $content);
            // 新主题模板：卡密框为 <div class="kami">…<v>{kami}</v></div>（green 主题前带 secttl 小标题）
            $content = preg_replace('/(?:<div[^>]*class="secttl"[^>]*>[^<]*<\/div>)?<div[^>]*class="[^"]*\bkami\b[^"]*"[^>]*>.*?<v>[^<]*<\/v><\/div>/s', '', $content);
        }

        // 删除重复的卡密安全提示（保留第一个，删除后续相同的）
        $content = preg_replace('/(<div[^>]*class="alert-box"[^>]*>.*?卡密信息具有唯一性.*?<\/div>).*?(<div[^>]*class="alert-box"[^>]*>.*?卡密信息具有唯一性.*?<\/div>)/s', '$1', $content);
        $content = preg_replace('/(<div[^>]*class="danger-box"[^>]*>.*?卡密信息具有唯一性.*?<\/div>).*?(<div[^>]*class="alert-box"[^>]*>.*?卡密信息具有唯一性.*?<\/div>)/s', '$1', $content);

        // 协议自适应：根据站点配置自动替换//为http或https
        $protocol = (!empty($conf['siteurl']) && strpos($conf['siteurl'], 'https://') === 0) ? 'https' : 'http';
        $content = str_replace('href="//', 'href="' . $protocol . '://', $content);
        $content = str_replace("href='//", "href='" . $protocol . '://', $content);
        $content = str_replace('src="//', 'src="' . $protocol . '://', $content);
        $content = str_replace("src='//", "src='" . $protocol . '://', $content);

        // 4.5 邮件打开追踪（F7）：配置项 mail_track_open=1 时，HTML 邮件注入 1px 追踪像素
        if (!empty($conf['mail_track_open']) && $is_html) {
            $track_url = $protocol . '://' . self::getDomain($config) . '/track_open.php?s=' . urlencode($scene) . '&t=' . time();
            $pixel = '<img src="' . $track_url . '" width="1" height="1" style="display:none" alt="">';
            $content = (strpos($content, '</body>') !== false)
                ? str_replace('</body>', $pixel . '</body>', $content)
                : $content . $pixel;
        }

        // 5. 邮件主题 Header-Injection 防护
        $subject = preg_replace('/[\r\n]+/s', '', $subject);
        $subject = preg_replace('/[\x00-\x1F\x7F]/', '', $subject);

        // 6. 如果启用队列，写入队列表
        if ($useQueue) {
            $queue_id = self::addToQueue($to, $subject, $content, $is_html, $zid, $scene, $template_id, $clientip, $DB, $config);
            if ($queue_id) {
                return ['code' => 0, 'msg' => '已加入发送队列'];
            }
            return ['code' => -1, 'msg' => self::msg('queue_failed')];
        }

        // 7. 发送邮件（带重试机制）
        $result = self::sendWithRetry($to, $subject, $content, $is_html, $alt_body, $config);

        // 8. 记录日志
        $log_content = mb_substr($content, 0, self::LOG_MAX_LENGTH);
        try {
            $DB->exec("INSERT INTO " . self::table('pre_mail_log', $config) . " (zid, scene, to_email, subject, content, template_id, status, result, ip, addtime) VALUES (:zid, :scene, :to_email, :subject, :content, :template_id, :status, :result, :ip, :addtime)", [
                ':zid' => $zid,
                ':scene' => $scene,
                ':to_email' => $to,
                ':subject' => mb_substr($subject, 0, 191),   // 字段 varchar(191)，超长会导致整条日志写入失败
                ':content' => $log_content,
                ':template_id' => $template_id,
                ':status' => $result['status'],
                ':result' => mb_substr((string)$result['msg'], 0, 191), // 字段 varchar(191)
                ':ip' => $clientip,
                ':addtime' => $date
            ]);
        } catch (Exception $e) {
            self::writeFileLog("DB_LOG_FAIL: " . $e->getMessage() . " | to={$to} scene={$scene}");
        }

        // 9. 更新发送统计
        self::updateStats($result['status'], $DB, $config);

        // 错误日志额外写入文件
        if ($result['status'] != 1) {
            self::writeFileLog("SEND_FAIL: to={$to} scene={$scene} msg={$result['msg']}");
        }

        if ($result['status'] == 1) {
            return ['code' => 0, 'msg' => self::msg('send_success')];
        } else {
            return ['code' => -1, 'msg' => $result['msg']];
        }
    }

        // 带重试的邮件发送（指数退避 + 随机抖动）
    static private function sendWithRetry($to, $subject, $content, $is_html, $alt_body = '', $config = []) {
        $last_error = '';
        for ($i = 0; $i < self::MAX_RETRY; $i++) {
            if ($i > 0) {
                $delay = self::RETRY_DELAY * pow(2, $i - 1) + (mt_rand(0, 1000) / 1000);
                usleep(intval($delay * 1000000));
            }
            $result = self::doSend($to, $subject, $content, $is_html, $alt_body, $config);
            if ($result === true) {
                return ['status' => 1, 'msg' => '发送成功'];
            }
            $last_error = is_string($result) ? $result : '发送失败';
        }
        return ['status' => 0, 'msg' => self::msg('send_failed') . '（已重试' . self::MAX_RETRY . '次）：' . $last_error];
    }

        // 执行单次邮件发送
    // 扩展点：第三方邮件接口接入
    static private function doSend($to, $subject, $content, $is_html, $alt_body = '', $config = []) {
        $conf = self::getConf($config);

        // 第三方邮件接口扩展点
        if (!empty($conf['mail_sender']) && is_callable($conf['mail_sender'])) {
            try {
                return call_user_func($conf['mail_sender'], $to, $subject, $content, $alt_body, $is_html);
            } catch (Exception $e) {
                return $e->getMessage();
            }
        }

        // 兼容旧版 send_mail
        try {
            return send_mail($to, $subject, $content, $is_html);
        } catch (Exception $e) {
            return $e->getMessage();
        }
    }

        // 变量值 XSS 过滤（防大小写、换行分割、事件属性绕过）
    static private function escapeVar($val, $is_html = true) {
        if (is_array($val)) {
            return array_map(function($v) use ($is_html) {
                return self::escapeVar($v, $is_html);
            }, $val);
        }
        $val = (string)$val;

        // 1. 先解码 URL 编码，防御 java%0ascript: 等换行分割绕过
        $decoded = rawurldecode($val);

        // 2. 过滤所有事件处理器（onclick/onmouseover/onfocus 等，大小写不敏感）
        $decoded = preg_replace('/\s*on\w+\s*=/i', ' data-blocked-event=', $decoded);

        // 3. 过滤 javascript: 协议（包括换行分割）
        $decoded = preg_replace('/javascript\s*:/i', 'javascript&#58;', $decoded);

        // 4. 过滤 <script> 标签及其内容
        $decoded = preg_replace('/<script\b[^>]*>(.*?)<\/script>/is', '', $decoded);
        $decoded = preg_replace('/<script\b[^>]*>/i', '', $decoded);
        $decoded = str_replace('</script>', '', $decoded);

        // 5. 过滤 <iframe>, <object>, <embed>, <form>, <input>, <style>, <link>, <meta> 等危险标签
        $decoded = preg_replace('/<(iframe|object|embed|form|input|textarea|style|link|meta)\b[^>]*>/i', '', $decoded);

        // 6. 如果解码后发现了绕过特征，使用过滤后的值
        if ($decoded !== rawurldecode($val)) {
            $val = $decoded;
        }

        // 7. 兜底基础替换（保留原有逻辑作为二次防护）
        $val = str_ireplace(['<script', '</script>', 'javascript:', 'onerror=', 'onload='], ['&lt;script', '&lt;/script&gt;', 'javascript&#58;', 'onerror&#61;', 'onload&#61;'], $val);

        if (!$is_html) {
            $val = htmlspecialchars($val, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }
        return $val;
    }

        // 加入邮件队列
    static private function addToQueue($to, $subject, $content, $is_html, $zid, $scene, $template_id, $clientip, $DB, $config = []) {
        try {
            // 优先尝试带 retry 字段插入
            $DB->exec("INSERT INTO " . self::table(self::QUEUE_TABLE, $config) . " (to_email, subject, content, is_html, zid, scene, template_id, status, retry, ip, addtime) VALUES (:to_email, :subject, :content, :is_html, :zid, :scene, :template_id, 0, 0, :ip, NOW())", [
                ':to_email' => $to,
                ':subject' => mb_substr($subject, 0, 500),
                ':content' => mb_substr($content, 0, self::LOG_MAX_LENGTH),
                ':is_html' => $is_html ? 1 : 0,
                ':zid' => $zid,
                ':scene' => $scene,
                ':template_id' => $template_id,
                ':ip' => $clientip
            ]);
            return $DB->lastInsertId();
        } catch (Exception $e) {
            // 如果 retry 字段不存在导致插入失败，降级为不带 retry 插入
            try {
                $DB->exec("INSERT INTO " . self::table(self::QUEUE_TABLE, $config) . " (to_email, subject, content, is_html, zid, scene, template_id, status, ip, addtime) VALUES (:to_email, :subject, :content, :is_html, :zid, :scene, :template_id, 0, :ip, NOW())", [
                    ':to_email' => $to,
                    ':subject' => mb_substr($subject, 0, 500),
                    ':content' => mb_substr($content, 0, self::LOG_MAX_LENGTH),
                    ':is_html' => $is_html ? 1 : 0,
                    ':zid' => $zid,
                    ':scene' => $scene,
                    ':template_id' => $template_id,
                    ':ip' => $clientip
                ]);
                return $DB->lastInsertId();
            } catch (Exception $e2) {
                self::writeFileLog("QUEUE_INSERT_FAIL: " . $e2->getMessage());
                return false;
            }
        }
    }

        // 处理邮件队列（由 cron 调用）
    static public function processQueue($limit = 50, $config = []) {
        $DB = self::getDB($config);
        $startTime = time();

        // 检查熔断
        $cb = self::checkCircuitBreaker();
        if ($cb) {
            return ['success' => 0, 'fail' => 0, 'msg' => $cb['msg']];
        }

        $items = $DB->getAll("SELECT * FROM " . self::table(self::QUEUE_TABLE, $config) . " WHERE status=0 ORDER BY id ASC LIMIT " . intval($limit));
        $success = 0;
        $fail = 0;

        foreach ($items as $item) {
            if (time() - $startTime > self::CRON_MAX_EXEC_TIME) {
                break;
            }
            $retry = isset($item['retry']) ? intval($item['retry']) : 0;

            $result = self::doSend($item['to_email'], $item['subject'], $item['content'], $item['is_html'] == 1);
            if ($result === true) {
                $DB->exec("UPDATE " . self::table(self::QUEUE_TABLE, $config) . " SET status=1, sendtime=NOW() WHERE id=:id", [':id' => $item['id']]);
                $success++;
                self::recordCircuitSuccess();
            } else {
                $retry++;
                if ($retry >= self::MAX_RETRY) {
                    $DB->exec("UPDATE " . self::table(self::QUEUE_TABLE, $config) . " SET status=2, retry=:retry, result=:result, sendtime=NOW() WHERE id=:id", [
                        ':retry' => $retry,
                        ':result' => is_string($result) ? $result : '发送失败',
                        ':id' => $item['id']
                    ]);
                    $fail++;
                    self::recordCircuitFailure();
                } else {
                    $DB->exec("UPDATE " . self::table(self::QUEUE_TABLE, $config) . " SET retry=:retry, result=:result WHERE id=:id", [
                        ':retry' => $retry,
                        ':result' => is_string($result) ? $result : '发送失败',
                        ':id' => $item['id']
                    ]);
                    self::recordCircuitFailure();
                }
            }
        }
        return ['success' => $success, 'fail' => $fail];
    }

        // 更新发送统计
    static private function updateStats($status, $DB, $config = []) {
        $today = date('Y-m-d');
        $field = $status == 1 ? 'sent_count' : 'fail_count';
        try {
            $DB->exec("INSERT INTO " . self::table('pre_mail_stats', $config) . " (stat_date, sent_count, fail_count) VALUES (:today, 0, 0) ON DUPLICATE KEY UPDATE {$field}={$field}+1", [':today' => $today]);
        } catch (Exception $e) {
            // 统计失败不影响主流程
        }
    }

        // 发送验证码邮件（带完整安全校验）
    static public function sendCode($email, $scene, $zid = 0, $config = []) {
        $DB = self::getDB($config);
        $conf = self::getConf($config);
        $clientip = $config['clientip'] ?? $GLOBALS['clientip'] ?? self::getClientIp();

        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['code' => -1, 'msg' => self::msg('email_invalid')];
        }

        // 邮件验证码跟随全站统一通知开关（与短信验证码 SmsCode 对称）：
        // 总开关 notify_enable 或本场景 notify_<scene>_mail 关闭时不发送验证码。
        $ncFile = defined('ROOT') ? ROOT . 'includes/lib/NotifyCenter.php' : dirname(__DIR__) . '/lib/NotifyCenter.php';
        if (!class_exists('\lib\NotifyCenter', false) && file_exists($ncFile)) require_once $ncFile;
        if (class_exists('\lib\NotifyCenter', false) && !\lib\NotifyCenter::channelEnabled($scene, 'mail')) {
            return ['code' => -2, 'msg' => '邮件验证码通道已关闭，请联系管理员'];
        }

        if (self::isEmailBlacklisted($email, $DB, $config)) {
            return ['code' => -1, 'msg' => self::msg('email_blacklisted')];
        }

        // 场景别名映射：后台安全配置用 findpwd/bind，验证码场景代码用 findpass/changebind
        $securitySceneMap = ['findpass' => 'findpwd', 'changebind' => 'bind', 'reset' => 'findpwd'];
        $secScene = $securitySceneMap[$scene] ?? $scene;
        $security = $DB->getRow("SELECT * FROM " . self::table('pre_mail_security', $config) . " WHERE scene=:scene LIMIT 1", [':scene' => $secScene]);
        if (!$security && $secScene !== $scene) {
            // 别名没找到再尝试原始场景名
            $security = $DB->getRow("SELECT * FROM " . self::table('pre_mail_security', $config) . " WHERE scene=:scene LIMIT 1", [':scene' => $scene]);
        }
        if (!$security) {
            $security = $DB->getRow("SELECT * FROM " . self::table('pre_mail_security', $config) . " WHERE scene='global' LIMIT 1");
        }
        if (!$security) {
            $security = [
                'send_interval' => 60,
                'email_day_limit' => 10,
                'ip_day_limit' => 20,
                'ip_hour_limit' => 10,
                'code_expire' => 300,
                'code_length' => 6,
                'captcha_before_send' => 0,
                'ip_blacklist_check' => 1,
                'email_blacklist_check' => 1,
                'max_fail_per_ip' => 5,
                'lock_duration' => 1800,
                'max_same_code' => 3,
                'night_mode_start' => 0,
                'night_mode_end' => 0,
                'night_limit' => 3,
                'region_limit' => 0,
                'device_limit' => 0,
            ];
        }

        if ($security['ip_blacklist_check'] == 1) {
            $ip_black = $DB->getRow("SELECT * FROM " . self::table('pre_ip_blacklist', $config) . " WHERE ip_address=:ip AND is_enabled=1 LIMIT 1", [':ip' => $clientip]);
            if ($ip_black) {
                return ['code' => -1, 'msg' => self::msg('ip_blacklisted')];
            }
        }

        $lock_key = 'mail_lock_' . md5($clientip);
        $lock_data = $DB->getRow("SELECT * FROM " . self::table('pre_mail_lock', $config) . " WHERE lock_key=:key LIMIT 1", [':key' => $lock_key]);
        if ($lock_data && strtotime($lock_data['unlock_time']) > time()) {
            $remain = ceil((strtotime($lock_data['unlock_time']) - time()) / 60);
            return ['code' => -1, 'msg' => self::msg('rate_limit_lock', ['remain' => $remain])];
        }

        $last_send = $DB->getRow("SELECT MAX(time) as last_time FROM " . self::table('pre_sendcode', $config) . " WHERE ip=:ip AND type=0 AND time>:time_limit", [
            ':ip' => $clientip,
            ':time_limit' => time() - $security['send_interval']
        ]);
        if ($last_send && $last_send['last_time']) {
            $elapsed = time() - $last_send['last_time'];
            if ($elapsed < $security['send_interval']) {
                $remain = $security['send_interval'] - $elapsed;
                return ['code' => -1, 'msg' => self::msg('rate_limit_interval', ['remain' => $remain])];
            }
        }

        // 发送限制按场景隔离 + 数据库兜底
        $startDate = strtotime(date('Y-m-d 00:00:00'));

        // 邮箱日限制
        $emailSceneKey = 'email_send_count_' . $scene . '_' . md5($email) . '_' . date('Ymd');
        $emailCount = $_SESSION[$emailSceneKey] ?? 0;
        if ($emailCount >= $security['email_day_limit']) {
            return ['code' => -1, 'msg' => self::msg('rate_limit_email_day', ['limit' => $security['email_day_limit']])];
        }
        $dbEmailCount = $DB->getColumn("SELECT COUNT(*) FROM " . self::table('pre_sendcode', $config) . " WHERE `to`=:email AND type=0 AND time>:start", [
            ':email' => $email,
            ':start' => $startDate
        ]);
        if ($dbEmailCount >= $security['email_day_limit']) {
            return ['code' => -1, 'msg' => self::msg('rate_limit_email_day', ['limit' => $security['email_day_limit']])];
        }

        // IP 日限制
        $ipSceneKey = 'ip_send_count_' . $scene . '_' . md5($clientip) . '_' . date('Ymd');
        $ipDayCount = $_SESSION[$ipSceneKey] ?? 0;
        if ($ipDayCount >= $security['ip_day_limit']) {
            $DB->exec("INSERT INTO " . self::table('pre_mail_lock', $config) . " (lock_key, unlock_time, create_time) VALUES (:key, :unlock, NOW()) ON DUPLICATE KEY UPDATE unlock_time=:unlock2", [
                ':key' => $lock_key,
                ':unlock' => date('Y-m-d H:i:s', time() + $security['lock_duration']),
                ':unlock2' => date('Y-m-d H:i:s', time() + $security['lock_duration'])
            ]);
            return ['code' => -1, 'msg' => self::msg('rate_limit_ip_day')];
        }
        $dbIpDayCount = $DB->getColumn("SELECT COUNT(*) FROM " . self::table('pre_sendcode', $config) . " WHERE ip=:ip AND type=0 AND time>:start", [
            ':ip' => $clientip,
            ':start' => $startDate
        ]);
        if ($dbIpDayCount >= $security['ip_day_limit']) {
            return ['code' => -1, 'msg' => self::msg('rate_limit_ip_day')];
        }

        // IP 小时限制
        $ipHourSceneKey = 'ip_send_count_hour_' . $scene . '_' . md5($clientip) . '_' . date('YmdH');
        $ipHourCount = $_SESSION[$ipHourSceneKey] ?? 0;
        if ($ipHourCount >= $security['ip_hour_limit']) {
            return ['code' => -1, 'msg' => self::msg('rate_limit_ip_hour')];
        }
        $hourStart = strtotime(date('Y-m-d H:00:00'));
        $dbIpHourCount = $DB->getColumn("SELECT COUNT(*) FROM " . self::table('pre_sendcode', $config) . " WHERE ip=:ip AND type=0 AND time>:start", [
            ':ip' => $clientip,
            ':start' => $hourStart
        ]);
        if ($dbIpHourCount >= $security['ip_hour_limit']) {
            return ['code' => -1, 'msg' => self::msg('rate_limit_ip_hour')];
        }

        // 启用 max_same_code
        if ($security['max_same_code'] > 0) {
            $recentCodeCount = $DB->getColumn("SELECT COUNT(*) FROM " . self::table('pre_sendcode', $config) . " WHERE `to`=:email AND type=0 AND time>:time_limit", [
                ':email' => $email,
                ':time_limit' => time() - $security['code_expire']
            ]);
            if ($recentCodeCount >= $security['max_same_code']) {
                return ['code' => -1, 'msg' => self::msg('max_same_code')];
            }
        }

        // 夜间发送统计增加 scene 隔离
        if ($security['night_mode_start'] > 0 && $security['night_mode_end'] > 0) {
            $hour = intval(date('H'));
            $start_h = intval($security['night_mode_start']);
            $end_h = intval($security['night_mode_end']);
            $is_night = false;
            if ($start_h < $end_h) {
                $is_night = ($hour >= $start_h && $hour < $end_h);
            } else {
                $is_night = ($hour >= $start_h || $hour < $end_h);
            }
            if ($is_night) {
                $mode = self::SCENE_MODE_MAP[$scene] ?? 0;
                $night_count = $DB->getColumn("SELECT COUNT(*) FROM " . self::table('pre_sendcode', $config) . " WHERE ip=:ip AND type=0 AND time>:start AND mode=:mode", [
                    ':ip' => $clientip,
                    ':start' => $startDate,
                    ':mode' => $mode
                ]);
                if ($night_count >= $security['night_limit']) {
                    return ['code' => -1, 'msg' => self::msg('rate_limit_night')];
                }
            }
        }

        if ($security['region_limit'] == 1) {
            $ip_city = get_ip_city($clientip);
            if (!empty($security['region_deny'])) {
                $deny_regions = json_decode($security['region_deny'], true);
                if (is_array($deny_regions)) {
                    foreach ($deny_regions as $region) {
                        if (strlen($region) > 0 && strpos($ip_city, $region) !== false) {
                            return ['code' => -1, 'msg' => self::msg('region_denied')];
                        }
                    }
                }
            }
            if (!empty($security['region_allow'])) {
                $allow_regions = json_decode($security['region_allow'], true);
                if (is_array($allow_regions)) {
                    $allowed = false;
                    foreach ($allow_regions as $region) {
                        if (strlen($region) > 0 && strpos($ip_city, $region) !== false) {
                            $allowed = true;
                            break;
                        }
                    }
                    if (!$allowed) {
                        return ['code' => -1, 'msg' => self::msg('region_denied')];
                    }
                }
            }
        }

        $code_len = max(4, min(8, intval($security['code_length'])));
        $min = (int)pow(10, $code_len - 1);
        $max = (int)pow(10, $code_len) - 1;
        try {
            $code = random_int($min, $max);
        } catch (Exception $e) {
            $code = mt_rand($min, $max);
        }

        // 场景开关已在 sendCode 开头通过 NotifyCenter::channelEnabled 统一判定，
        // 此处透传 skip_notify_check=1 避免 send() 层重复判定。
        $codeCfg = $config;
        $codeCfg['skip_notify_check'] = 1;
        $result = self::send($email, $scene, [
            'code'   => $code,
            'expire' => ceil($security['code_expire'] / 60),
        ], $zid, '', '', false, $codeCfg);

        if ($result['code'] == 0) {
            $_SESSION['email_code_' . $scene] = (string)$code;
            $_SESSION['email_code_time_' . $scene] = time();
            $_SESSION['email_code_expire_' . $scene] = $security['code_expire'];
            $_SESSION['email_to_' . $scene] = $email;
            $_SESSION['email_code_ip_' . $scene] = $clientip;

            $_SESSION[$emailSceneKey] = ($emailCount ?? 0) + 1;
            $_SESSION[$ipSceneKey] = ($ipDayCount ?? 0) + 1;
            $_SESSION[$ipHourSceneKey] = ($ipHourCount ?? 0) + 1;

            $mode = self::SCENE_MODE_MAP[$scene] ?? 0;
            $DB->exec("INSERT INTO " . self::table('pre_sendcode', $config) . " (`type`, `mode`, `to`, `code`, `time`, `ip`, `status`) VALUES (0, :mode, :email, :code, :time, :ip, 1)", [
                ':mode' => $mode,
                ':email' => $email,
                ':code' => $code,
                ':time' => time(),
                ':ip' => $clientip
            ]);
            return ['code' => 0, 'msg' => self::msg('send_success')];
        } else {
            return $result;
        }
    }

        // 验证验证码（按场景隔离 + IP 绑定）
    static public function verifyCode($email, $scene, $input_code, $config = []) {
        $clientip = $config['clientip'] ?? $GLOBALS['clientip'] ?? self::getClientIp();

        $session_code = $_SESSION['email_code_' . $scene] ?? null;
        $session_time = $_SESSION['email_code_time_' . $scene] ?? 0;
        $session_expire = $_SESSION['email_code_expire_' . $scene] ?? 300;
        $session_email = $_SESSION['email_to_' . $scene] ?? '';
        $session_ip = $_SESSION['email_code_ip_' . $scene] ?? '';

        if (empty($session_code)) {
            return ['code' => -1, 'msg' => self::msg('code_not_sent')];
        }

        if ($session_email !== $email) {
            return ['code' => -1, 'msg' => self::msg('code_mismatch')];
        }

        if ($session_ip !== $clientip) {
            return ['code' => -1, 'msg' => '验证码与当前设备不匹配，请重新发送'];
        }

        if (time() - $session_time > $session_expire) {
            self::clearCode($scene);
            return ['code' => -1, 'msg' => self::msg('code_expired')];
        }

        if ((string)$session_code !== (string)$input_code) {
            return ['code' => -1, 'msg' => self::msg('code_error')];
        }

        $_SESSION['email_code_verified_' . $scene] = true;

        return ['code' => 0, 'msg' => self::msg('verify_success')];
    }

        // 修改邮箱（带验证码校验）
    static public function changeEmail($zid, $oldEmail, $newEmail, $code, $scene, $config = []) {
        $DB = self::getDB($config);

        if (empty($newEmail) || !filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
            return ['code' => -1, 'msg' => self::msg('email_invalid')];
        }

        if (self::isEmailBlacklisted($newEmail, $DB, $config)) {
            return ['code' => -1, 'msg' => self::msg('email_blacklisted')];
        }

        if ($oldEmail === $newEmail) {
            return ['code' => -1, 'msg' => self::msg('email_same')];
        }

        // 检查新邮箱是否已被其他用户使用
        $existing = $DB->getRow("SELECT zid FROM " . self::table('pre_site', $config) . " WHERE email=:email AND zid!=:zid LIMIT 1", [
            ':email' => $newEmail,
            ':zid' => $zid
        ]);
        if ($existing) {
            return ['code' => -1, 'msg' => self::msg('email_already_used')];
        }

        // 验证验证码
        $verify = self::verifyCode($newEmail, $scene, $code, $config);
        if ($verify['code'] !== 0) {
            return $verify;
        }

        // 更新邮箱
        $res = $DB->exec("UPDATE " . self::table('pre_site', $config) . " SET email=:email, email_verify=1, email_verify_time=NOW() WHERE zid=:zid", [
            ':email' => $newEmail,
            ':zid' => $zid
        ]);

        if ($res) {
            self::clearCode($scene);
            return ['code' => 0, 'msg' => self::msg('email_change_success')];
        } else {
            return ['code' => -1, 'msg' => self::msg('email_change_fail')];
        }
    }

        // 清理指定场景的验证码 Session
    static public function clearCode($scene) {
        unset($_SESSION['email_code_' . $scene]);
        unset($_SESSION['email_code_time_' . $scene]);
        unset($_SESSION['email_code_expire_' . $scene]);
        unset($_SESSION['email_to_' . $scene]);
        unset($_SESSION['email_code_verified_' . $scene]);
        unset($_SESSION['email_code_ip_' . $scene]);
    }

        // 检查邮箱是否在黑名单
    static public function isEmailBlacklisted($email, $DB = null, $config = []) {
        if ($DB === null) {
            $DB = $GLOBALS['DB'] ?? null;
        }
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }
        $at_pos = strpos($email, '@');
        if ($at_pos === false) {
            return false;
        }
        $domain = substr($email, $at_pos + 1);
        $domainPattern = '@' . $domain;
        $prefix = self::getTablePrefix($config);

        // 1. 精确匹配（type=0）
        $black = $DB->getRow("SELECT * FROM {$prefix}_email_blacklist WHERE email=:email AND type=0 AND is_enabled=1 LIMIT 1", [':email' => $email]);
        if ($black) {
            return true;
        }

        // 2. 域名后缀匹配（type=1）：表中存的是 @域名，如 @qq.com
        $black = $DB->getRow("SELECT * FROM {$prefix}_email_blacklist WHERE email=:pattern AND type=1 AND is_enabled=1 LIMIT 1", [':pattern' => $domainPattern]);
        return $black ? true : false;
    }

        // 熔断机制

    static private function getCircuitFile() {
        return sys_get_temp_dir() . '/mail_circuit_breaker.json';
    }

    static private function checkCircuitBreaker() {
        $file = self::getCircuitFile();
        if (!file_exists($file)) {
            return null;
        }
        $data = json_decode(file_get_contents($file), true);
        if (!$data || empty($data['open'])) {
            return null;
        }
        if (time() - $data['time'] > self::CIRCUIT_COOLDOWN) {
            @unlink($file);
            return null;
        }
        return ['status' => 0, 'msg' => self::msg('circuit_open')];
    }

    static private function recordCircuitFailure() {
        $file = self::getCircuitFile();
        $count = 0;
        if (file_exists($file)) {
            $data = json_decode(file_get_contents($file), true);
            $count = $data['count'] ?? 0;
        }
        $count++;
        if ($count >= self::CIRCUIT_FAILURE_THRESHOLD) {
            file_put_contents($file, json_encode(['open' => true, 'time' => time(), 'count' => $count]), LOCK_EX);
        } else {
            file_put_contents($file, json_encode(['open' => false, 'time' => time(), 'count' => $count]), LOCK_EX);
        }
    }

    static private function recordCircuitSuccess() {
        $file = self::getCircuitFile();
        if (file_exists($file)) {
            @unlink($file);
        }
    }

        // 模板缓存

    static private function getCache($key) {
        $file = sys_get_temp_dir() . '/mail_cache_' . md5($key) . '.tmp';
        if (file_exists($file) && (time() - filemtime($file)) < self::TEMPLATE_CACHE_TTL) {
            return file_get_contents($file);
        }
        return null;
    }

    static private function setCache($key, $value) {
        $file = sys_get_temp_dir() . '/mail_cache_' . md5($key) . '.tmp';
        file_put_contents($file, $value, LOCK_EX);
    }

        // 清理模板缓存（模板编辑保存后调用）
    static public function clearCache($theme = '', $html_dir = '') {
        if ($theme && $html_dir) {
            $key = 'mail_tpl_' . $theme . '_' . $html_dir;
            $file = sys_get_temp_dir() . '/mail_cache_' . md5($key) . '.tmp';
            if (file_exists($file)) {
                @unlink($file);
            }
        } else {
            // 清理所有邮件模板缓存
            foreach (glob(sys_get_temp_dir() . '/mail_cache_*.tmp') as $f) {
                @unlink($f);
            }
        }
    }

        // 日志工具

    static private function writeFileLog($message) {
        $logDir = sys_get_temp_dir() . '/mail_logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0755, true);
        }
        $logFile = $logDir . '/mail_system_' . date('Y-m-d') . '.log';
        $line = date('Y-m-d H:i:s') . ' [' . (PHP_SAPI === 'cli' ? 'CLI' : 'WEB') . '] ' . $message . PHP_EOL;
        error_log($line, 3, $logFile);
    }
}
