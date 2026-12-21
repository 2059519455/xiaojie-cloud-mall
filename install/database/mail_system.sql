-- 1. 邮箱黑名单表
CREATE TABLE IF NOT EXISTS `shua_email_blacklist` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `email` varchar(191) NOT NULL COMMENT '被禁用的邮箱或域名',
  `type` tinyint(1) NOT NULL DEFAULT '0' COMMENT '0精确邮箱 1域名后缀',
  `reason` varchar(191) DEFAULT NULL COMMENT '封禁原因',
  `is_enabled` tinyint(1) NOT NULL DEFAULT '1' COMMENT '0禁用 1启用',
  `addtime` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  KEY `is_enabled` (`is_enabled`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='邮箱黑名单表';

-- 2. 邮件总模板（主题风格）
CREATE TABLE IF NOT EXISTS `shua_email_theme` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL COMMENT '模板名称',
  `dir` varchar(50) NOT NULL COMMENT '目录名',
  `preview` varchar(191) DEFAULT NULL COMMENT '预览图',
  `status` tinyint(1) NOT NULL DEFAULT '1',
  `sort` int(10) NOT NULL DEFAULT '0',
  `addtime` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `dir` (`dir`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='邮件总模板';

-- 插入初始主题（使用 INSERT IGNORE 避免重复）
INSERT IGNORE INTO `shua_email_theme` (`id`, `name`, `dir`, `preview`, `status`, `sort`, `addtime`) VALUES
(1, '默认蓝色', 'default', NULL, 1, 0, NOW()),
(2, '商务深色', 'dark', NULL, 1, 1, NOW()),
(3, '清新绿色', 'green', NULL, 1, 2, NOW()),
(4, '活力橙色', 'orange', NULL, 1, 3, NOW()),
(5, '简约灰色', 'gray', NULL, 1, 4, NOW());

-- 3. 邮件发送锁（防并发）- 使用 TIMESTAMP 兼容 5.5
CREATE TABLE IF NOT EXISTS `shua_mail_lock` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `lock_key` varchar(64) NOT NULL,
  `unlock_time` datetime DEFAULT NULL COMMENT '解锁时间',
  `create_time` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `lock_key` (`lock_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. 邮件发送日志
CREATE TABLE IF NOT EXISTS `shua_mail_log` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `zid` int(11) UNSIGNED NOT NULL DEFAULT '0' COMMENT '用户ID，0为系统发送',
  `scene` varchar(32) NOT NULL DEFAULT '' COMMENT '发送场景',
  `to_email` varchar(191) NOT NULL COMMENT '收件邮箱',
  `subject` varchar(191) NOT NULL COMMENT '邮件主题',
  `content` text COMMENT '邮件内容',
  `template_id` int(11) UNSIGNED NOT NULL DEFAULT '0' COMMENT '使用的模板ID',
  `status` tinyint(1) NOT NULL DEFAULT '0' COMMENT '0失败 1成功',
  `result` varchar(191) DEFAULT NULL COMMENT '发送结果/错误信息',
  `ip` varchar(45) DEFAULT NULL COMMENT '发送IP',
  `addtime` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `zid` (`zid`),
  KEY `scene` (`scene`),
  KEY `to_email` (`to_email`),
  KEY `addtime` (`addtime`),
  KEY `idx_time_status_scene` (`addtime`,`status`,`scene`),
  KEY `idx_to_email_time` (`to_email`,`addtime`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='邮件发送日志表';

-- 5. 邮件队列
CREATE TABLE IF NOT EXISTS `shua_mail_queue` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `to_email` varchar(191) NOT NULL,
  `subject` varchar(191) NOT NULL,
  `content` text NOT NULL,
  `is_html` tinyint(1) NOT NULL DEFAULT '1',
  `zid` int(11) NOT NULL DEFAULT '0',
  `scene` varchar(50) NOT NULL,
  `template_id` int(11) NOT NULL DEFAULT '0',
  `status` tinyint(1) NOT NULL DEFAULT '0' COMMENT '0待发送 1成功 2失败',
  `retry` tinyint(1) NOT NULL DEFAULT '0',
  `result` varchar(191) DEFAULT NULL,
  `ip` varchar(50) DEFAULT NULL,
  `addtime` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `sendtime` datetime DEFAULT NULL COMMENT '发送完成时间',
  PRIMARY KEY (`id`),
  KEY `status` (`status`),
  KEY `addtime` (`addtime`),
  KEY `idx_status_addtime` (`status`,`addtime`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. 邮件安全配置表
CREATE TABLE IF NOT EXISTS `shua_mail_security` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `scene` varchar(32) NOT NULL DEFAULT 'global' COMMENT '场景',
  `use_global` tinyint(1) NOT NULL DEFAULT '0' COMMENT '是否跟随全局配置:0=独立,1=跟随全局',
  `send_interval` int(11) NOT NULL DEFAULT '60' COMMENT '发送间隔（秒）',
  `email_day_limit` int(11) NOT NULL DEFAULT '10' COMMENT '同一邮箱单日发送上限',
  `ip_day_limit` int(11) NOT NULL DEFAULT '20' COMMENT '同一IP单日发送上限',
  `ip_hour_limit` int(11) NOT NULL DEFAULT '10' COMMENT '同一IP单小时发送上限',
  `code_expire` int(11) NOT NULL DEFAULT '300' COMMENT '验证码有效期（秒）',
  `code_length` int(11) NOT NULL DEFAULT '6' COMMENT '验证码位数',
  `captcha_before_send` tinyint(1) NOT NULL DEFAULT '0' COMMENT '发送前是否需要图形验证码',
  `ip_blacklist_check` tinyint(1) NOT NULL DEFAULT '1' COMMENT '是否检查IP黑名单',
  `email_blacklist_check` tinyint(1) NOT NULL DEFAULT '1' COMMENT '是否检查邮箱黑名单',
  `max_fail_per_ip` int(11) NOT NULL DEFAULT '5' COMMENT '同一IP连续失败多少次后锁定',
  `lock_duration` int(11) NOT NULL DEFAULT '1800' COMMENT 'IP锁定时间（秒）',
  `max_same_code` int(11) NOT NULL DEFAULT '3' COMMENT '同一验证码最多验证次数',
  `night_mode_start` int(11) NOT NULL DEFAULT '0' COMMENT '夜间模式开始时间',
  `night_mode_end` int(11) NOT NULL DEFAULT '0' COMMENT '夜间模式结束时间',
  `night_limit` int(11) NOT NULL DEFAULT '3' COMMENT '夜间模式发送上限',
  `region_limit` tinyint(1) NOT NULL DEFAULT '0' COMMENT '是否开启地区限制',
  `region_allow` text COMMENT '允许的地区（JSON数组）',
  `region_deny` text COMMENT '禁止的地区（JSON数组）',
  `device_limit` tinyint(1) NOT NULL DEFAULT '0' COMMENT '是否限制设备',
  `max_device_per_email` int(11) NOT NULL DEFAULT '3' COMMENT '同一邮箱最多绑定设备数',
  `addtime` datetime DEFAULT NULL,
  `edittime` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `scene` (`scene`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='邮件安全配置表';

-- 插入初始安全配置（使用 INSERT IGNORE 避免重复）
INSERT IGNORE INTO `shua_mail_security` (`scene`, `use_global`, `send_interval`, `email_day_limit`, `ip_day_limit`, `ip_hour_limit`, `code_expire`, `code_length`, `captcha_before_send`, `ip_blacklist_check`, `email_blacklist_check`, `max_fail_per_ip`, `lock_duration`, `max_same_code`, `night_mode_start`, `night_mode_end`, `night_limit`, `region_limit`, `region_allow`, `region_deny`, `device_limit`, `max_device_per_email`, `addtime`, `edittime`) VALUES
('global', 0, 60, 20, 20, 20, 300, 6, 0, 1, 1, 5, 1800, 3, 0, 0, 3, 0, '', '', 0, 3, NOW(), NOW()),
('register', 1, 60, 5, 10, 5, 300, 6, 1, 1, 1, 3, 3600, 3, 0, 0, 2, 0, '', '', 0, 3, NOW(), NOW()),
('login', 1, 60, 20, 20, 20, 300, 6, 0, 1, 1, 5, 1800, 3, 0, 0, 3, 0, '', '', 0, 3, NOW(), NOW()),
('findpwd', 1, 120, 3, 5, 3, 600, 6, 1, 1, 1, 3, 3600, 3, 0, 0, 1, 0, '', '', 0, 3, NOW(), NOW()),
('bind', 1, 60, 5, 10, 5, 300, 6, 1, 1, 1, 3, 1800, 3, 0, 0, 2, 0, '', '', 0, 3, NOW(), NOW()),
('order', 1, 0, 50, 100, 50, 0, 0, 0, 1, 1, 10, 600, 0, 0, 0, 10, 0, '', '', 0, 0, NOW(), NOW()),
('workorder', 1, 0, 20, 50, 20, 0, 0, 0, 1, 1, 5, 1800, 0, 0, 0, 5, 0, '', '', 0, 0, NOW(), NOW()),
('query', 1, 60, 10, 20, 10, 300, 6, 0, 1, 1, 5, 1800, 3, 0, 0, 3, 0, '', '', 0, 3, NOW(), NOW());

-- 7. 邮件发送统计（日汇总）
CREATE TABLE IF NOT EXISTS `shua_mail_stats` (
  `stat_date` date NOT NULL,
  `sent_count` int(11) NOT NULL DEFAULT '0',
  `fail_count` int(11) NOT NULL DEFAULT '0',
  `open_count` int(11) NOT NULL DEFAULT '0' COMMENT '邮件打开数',
  PRIMARY KEY (`stat_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 8. 邮件内容模板表
CREATE TABLE IF NOT EXISTS `shua_mail_template` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(64) NOT NULL COMMENT '模板名称',
  `scene` varchar(32) NOT NULL DEFAULT '' COMMENT '场景标识',
  `type` varchar(20) NOT NULL DEFAULT 'text' COMMENT '模板类型：text/html',
  `theme` varchar(50) NOT NULL DEFAULT 'default' COMMENT '关联总模板目录',
  `html_dir` varchar(191) DEFAULT NULL COMMENT 'HTML模板目录名称',
  `subject` varchar(191) NOT NULL COMMENT '邮件主题',
  `content` longtext NOT NULL COMMENT '邮件内容（支持HTML）',
  `is_default` tinyint(1) NOT NULL DEFAULT '0' COMMENT '1为默认模板',
  `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '0禁用 1启用',
  `addtime` datetime DEFAULT NULL,
  `edittime` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `scene` (`scene`),
  KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='邮件模板表';

-- 插入初始模板（27 个场景，含登录安全提醒/充值退款/供货商全套；INSERT IGNORE 幂等）
INSERT IGNORE INTO `shua_mail_template` VALUES (1,'注册验证码','register','html','default','register','【{sitename}】您的注册验证码','',1,1,'2026-11-07 22:50:37',NULL);
INSERT IGNORE INTO `shua_mail_template` VALUES (2,'登录验证码','login','html','default','login','【{sitename}】您的登录验证码','',1,1,'2026-11-07 22:50:37',NULL);
INSERT IGNORE INTO `shua_mail_template` VALUES (3,'找回密码验证码','findpass','html','default','findpass','【{sitename}】您的密码找回验证码','',1,1,'2026-11-07 22:50:37',NULL);
INSERT IGNORE INTO `shua_mail_template` VALUES (4,'修改邮箱验证码','changebind','html','default','changebind','【{sitename}】您的邮箱修改验证码','',1,1,'2026-11-07 22:50:37',NULL);
INSERT IGNORE INTO `shua_mail_template` VALUES (5,'订单查询验证码','query','html','default','query','【{sitename}】您的查询验证码','',1,1,'2026-11-07 22:50:37','2026-11-07 22:50:37');
INSERT IGNORE INTO `shua_mail_template` VALUES (6,'新工单通知','workorder','html','default','workorder','【{sitename}】新工单提醒','',1,1,'2026-11-07 22:50:37',NULL);
INSERT IGNORE INTO `shua_mail_template` VALUES (7,'工单回复通知','workorder_reply','html','default','workorder_reply','【{sitename}】工单回复提醒','',1,1,'2026-11-07 22:50:37',NULL);
INSERT IGNORE INTO `shua_mail_template` VALUES (8,'订单成功通知','order','html','default','order','【{sitename}】订单通知','',1,1,'2026-11-07 22:50:37',NULL);
INSERT IGNORE INTO `shua_mail_template` VALUES (9,'订单失败通知','order_fail','html','default','order_fail','【{sitename}】订单对接失败提醒','111',1,1,'2026-11-07 22:50:37','2026-11-07 22:50:37');
INSERT IGNORE INTO `shua_mail_template` VALUES (10,'卡密发货通知','faka','html','default','faka','【{sitename}】卡密发货通知','',1,1,'2026-11-07 22:50:37',NULL);
INSERT IGNORE INTO `shua_mail_template` VALUES (11,'系统通知','system','html','default','system','【{sitename}】系统通知','{content}',1,1,'2026-11-07 22:50:37','2026-11-07 22:50:37');
INSERT IGNORE INTO `shua_mail_template` VALUES (12,'重置密码验证码','reset','html','default',NULL,'【小杰云商城】您的密码重置验证码','<p>您的密码重置验证码为：</p>',1,1,'2026-12-06 13:10:57','2026-12-06 13:10:57');
INSERT IGNORE INTO `shua_mail_template` VALUES (13,'充值成功通知','recharge','html','default','recharge','【{sitename}】充值成功通知','',1,1,'2026-12-09 22:32:53','2026-12-09 22:32:53');
INSERT IGNORE INTO `shua_mail_template` VALUES (14,'退款成功通知','refund','html','default','refund','【{sitename}】退款成功通知','',1,1,'2026-12-09 22:32:53','2026-12-09 22:32:53');
INSERT IGNORE INTO `shua_mail_template` VALUES (16,'登录安全提醒','login_alert','html','default','login_alert','【{sitename}】账号登录提醒','',1,1,'2026-12-09 22:32:53','2026-12-13 00:58:16');
INSERT IGNORE INTO `shua_mail_template` VALUES (17,'密码修改成功通知','password_change','html','default','password_change','【{sitename}】密码修改成功通知','',1,1,'2026-12-09 22:32:53','2026-12-09 22:32:53');
INSERT IGNORE INTO `shua_mail_template` VALUES (20,'邀请奖励到账通知','invite_reward','html','default','invite_reward','【{sitename}】邀请奖励到账通知','',1,1,'2026-12-09 22:32:53','2026-12-09 22:32:53');
INSERT IGNORE INTO `shua_mail_template` VALUES (21,'每日运营报表','daily_report','html','default','daily_report','【{sitename}】每日运营报表','',1,1,'2026-12-09 22:32:53','2026-12-09 22:32:53');
INSERT IGNORE INTO `shua_mail_template` VALUES (49,'供货商注册成功','sup_register','html','default','sup_register','【{sitename}】供货商注册成功','供货商 {supplier} 您好：\n\n您已成功注册供货商账号，入驻申请已提交，请等待平台审核。\n\n如非本人操作，请忽略此邮件。',1,1,'2026-12-13 14:13:44','2026-12-13 14:13:44');
INSERT IGNORE INTO `shua_mail_template` VALUES (50,'供货商登录提醒','sup_login','html','default','sup_login','【{sitename}】供货商登录提醒','供货商 {supplier} 您好：\n\n您的供货商账号于 {time} 登录（IP：{ip}）。\n\n如非本人操作，请立即修改密码，以防账号被盗。',1,1,'2026-12-13 14:13:44','2026-12-13 14:13:44');
INSERT IGNORE INTO `shua_mail_template` VALUES (51,'供货商保证金变动','sup_bond','html','default','sup_bond','【{sitename}】供货商保证金变动通知','供货商 {supplier} 您好：\n\n您的保证金发生变动：{content}\n\n当前保证金：{bond} 元。',1,1,'2026-12-13 14:13:44','2026-12-13 14:13:44');
INSERT IGNORE INTO `shua_mail_template` VALUES (52,'供货商提现审核结果','sup_tixian','html','default','sup_tixian','【{sitename}】提现审核结果通知','供货商 {supplier} 您好：\n\n您申请的提现 {money} 元，审核结果：{status}。\n\n请登录供货商中心查看详情。',1,1,'2026-12-13 14:13:44','2026-12-13 14:13:44');
INSERT IGNORE INTO `shua_mail_template` VALUES (53,'供货商商品审核结果','sup_goods_audit','html','default','sup_goods_audit','【{sitename}】商品审核结果通知','供货商 {supplier} 您好：\n\n您的商品「{goodsname}」审核结果：{status}。\n\n请登录供货商中心查看详情。',1,1,'2026-12-13 14:13:44','2026-12-13 14:13:44');
INSERT IGNORE INTO `shua_mail_template` VALUES (54,'供货商新订单','sup_order','html','default','sup_order','【{sitename}】供货商新订单通知','供货商 {supplier} 您好：\n\n您的店铺有新订单：{order_id}，商品 {product_name}，金额 {money} 元。\n\n请登录供货商中心及时处理。',1,1,'2026-12-13 14:13:44','2026-12-13 14:13:44');
INSERT IGNORE INTO `shua_mail_template` VALUES (55,'供货商充值到账','sup_recharge','html','default','sup_recharge','【{sitename}】充值到账通知','供货商 {supplier} 您好：\n\n您的充值 {money} 元已到账，当前余额 {balance} 元。',1,1,'2026-12-13 14:13:44','2026-12-13 14:13:44');
INSERT IGNORE INTO `shua_mail_template` VALUES (56,'供货商提现申请','sup_withdraw_apply','html','default','sup_withdraw_apply','【{sitename}】供货商提现申请通知','管理员您好：\n\n供货商 {supplier} 提交了提现申请，金额 {money} 元，请登录后台及时处理。',1,1,'2026-12-13 14:13:44','2026-12-13 14:13:44');
INSERT IGNORE INTO `shua_mail_template` VALUES (57,'供货商库存预警','sup_stock_warn','html','default','sup_stock_warn','【{sitename}】库存预警提醒','供货商 {supplier} 您好：\n\n以下商品库存不足，请及时补货：{goodsname}\n\n请登录供货商中心处理。',1,1,'2026-12-13 14:13:44','2026-12-13 14:13:44');
