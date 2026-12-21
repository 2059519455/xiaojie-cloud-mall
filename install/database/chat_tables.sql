-- 客服会话表
CREATE TABLE IF NOT EXISTS `shua_chat_session` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `zid` int(11) UNSIGNED NOT NULL DEFAULT '0' COMMENT '账号ID，0为游客',
  `user_ip` varchar(50) NOT NULL DEFAULT '',
  `user_agent` varchar(500) DEFAULT NULL,
  `user_id` int(11) UNSIGNED NOT NULL DEFAULT '0' COMMENT '与 zid 同值',
  `username` varchar(50) NOT NULL DEFAULT '' COMMENT '访客显示名',
  `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '0:关闭 1:进行中',
  `create_time` datetime NOT NULL COMMENT '创建时间',
  `last_msg_time` datetime NOT NULL COMMENT '最后消息时间',
  `close_time` datetime DEFAULT NULL COMMENT '关闭时间',
  `close_by` varchar(64) NOT NULL DEFAULT '' COMMENT '关闭操作人',
  `close_reason` varchar(255) NOT NULL DEFAULT '' COMMENT '关闭原因',
  `close_type` varchar(16) NOT NULL DEFAULT '' COMMENT 'manual=人工 auto=超时自动',
  `reopen_time` datetime DEFAULT NULL COMMENT '重新打开时间',
  `ai_enabled` tinyint(1) NOT NULL DEFAULT '0' COMMENT '单会话AI托管',
  `ai_pending` tinyint(1) NOT NULL DEFAULT '0' COMMENT 'AI回复待复核',
  PRIMARY KEY (`id`),
  KEY `idx_zid` (`zid`),
  KEY `idx_user_ip` (`user_ip`),
  KEY `idx_status_lastmsg` (`status`,`last_msg_time`),
  KEY `idx_close_time` (`close_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='客服会话表';

-- 客服消息表
CREATE TABLE IF NOT EXISTS `shua_chat_message` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `session_id` int(11) UNSIGNED NOT NULL,
  `type` tinyint(1) NOT NULL DEFAULT '0' COMMENT '0:文本 1:图片 2:视频',
  `sender` enum('user','admin') NOT NULL DEFAULT 'user',
  `content` text NOT NULL COMMENT '消息内容',
  `is_read` tinyint(1) NOT NULL DEFAULT '0' COMMENT '是否已读 0未读 1已读',
  `is_ai` tinyint(1) NOT NULL DEFAULT '0' COMMENT '0人工 1AI生成',
  `is_system` tinyint(1) NOT NULL DEFAULT '0' COMMENT '0普通 1系统消息(带系统标)',
  `create_time` datetime NOT NULL COMMENT '发送时间',
  PRIMARY KEY (`id`),
  KEY `idx_session_time` (`session_id`,`create_time`),
  KEY `idx_is_ai` (`is_ai`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='客服消息表';

-- 客服AI话术语料库
CREATE TABLE IF NOT EXISTS `shua_chat_corpus` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `qhash` char(32) NOT NULL COMMENT 'question|answer 的 md5，防重复',
  `question` varchar(500) NOT NULL DEFAULT '',
  `answer` text NOT NULL,
  `source` tinyint(1) NOT NULL DEFAULT '1' COMMENT '1历史抽取 2采纳回喂 3手工录入',
  `quality` tinyint(1) NOT NULL DEFAULT '0' COMMENT '1优质话术，优先作 few-shot 范文',
  `hit_count` int(11) UNSIGNED NOT NULL DEFAULT '0',
  `admin_user` varchar(50) NOT NULL DEFAULT '',
  `create_time` datetime NOT NULL,
  `update_time` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_qhash` (`qhash`),
  KEY `idx_quality` (`quality`,`hit_count`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='客服AI话术语料库';

-- 客服AI自动回复队列
CREATE TABLE IF NOT EXISTS `shua_chat_ai_queue` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `session_id` int(11) UNSIGNED NOT NULL,
  `user_msg_id` int(11) UNSIGNED NOT NULL DEFAULT '0',
  `question` text NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '0' COMMENT '0待处理 1处理中 2已完成 3跳过',
  `reason` varchar(255) NOT NULL DEFAULT '',
  `create_time` datetime NOT NULL,
  `handle_time` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_session_msg` (`session_id`,`user_msg_id`),
  KEY `idx_status` (`status`,`create_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='客服AI自动回复队列';

-- 客服AI调用日志
CREATE TABLE IF NOT EXISTS `shua_chat_ai_log` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `kind` varchar(20) NOT NULL DEFAULT 'suggest' COMMENT 'suggest/auto/auto_corpus',
  `session_id` int(11) UNSIGNED NOT NULL DEFAULT '0',
  `ok` tinyint(1) NOT NULL DEFAULT '0',
  `cost_ms` int(11) NOT NULL DEFAULT '0',
  `err` varchar(255) NOT NULL DEFAULT '',
  `create_time` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_time` (`create_time`),
  KEY `idx_kind` (`kind`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='客服AI调用日志';

-- 客服禁言表
CREATE TABLE IF NOT EXISTS `shua_chat_ban` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_ip` varchar(50) NOT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `session_id` varchar(50) NOT NULL,
  `ban_time` int(11) NOT NULL,
  `ban_end_time` datetime NOT NULL,
  `create_time` datetime NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 客服AI默认配置（幂等写入，已存在不覆盖）
INSERT INTO `shua_config` (`k`,`v`) VALUES
('chat_ai_enable','1'),
('chat_ai_auto','0'),
('chat_ai_min_sim','0.42'),
('chat_ai_fewshot','8'),
('chat_ai_ctx','10'),
('chat_ai_limit','3'),
('chat_ai_timeout','12'),
('chat_ai_max_len','300'),
('chat_ai_sensitive','退款,退钱,投诉,赔偿,起诉,订单号,卡密,补发,发货,价格,多少钱,优惠,发票,加我,微信,QQ,支付宝,密码,封号,人工,客服,举报,维权')
ON DUPLICATE KEY UPDATE `v`=VALUES(`v`);
