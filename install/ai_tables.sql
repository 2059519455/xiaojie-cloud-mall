-- AI 聊天消息（逐条记录，用于审计）
CREATE TABLE IF NOT EXISTS `shua_ai_chat` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `zid` int(11) NOT NULL DEFAULT 0,
  `admin_user` varchar(50) NOT NULL,
  `role` varchar(10) NOT NULL,
  `content` text,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`), KEY `zid` (`zid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- AI 会话运行态（上下文 / 待执行计划 / 分步状态）
CREATE TABLE IF NOT EXISTS `shua_ai_session` (
  `session_id` varchar(64) NOT NULL,
  `zid` int(11) NOT NULL DEFAULT 0,
  `admin_user` varchar(50) NOT NULL,
  `messages` mediumtext,
  `pending_plan` text,
  `ai_state` text,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`session_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 历史对话元数据（标题 / 模型 / 条数 / 置顶）
CREATE TABLE IF NOT EXISTS `shua_ai_conversations` (
  `session_id` varchar(64) NOT NULL,
  `zid` int(11) NOT NULL DEFAULT 0,
  `admin_user` varchar(50) NOT NULL,
  `title` varchar(191) NOT NULL DEFAULT '',
  `model` varchar(32) NOT NULL DEFAULT 'kimi',
  `msg_count` int(11) NOT NULL DEFAULT 0,
  `is_top` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`session_id`),
  KEY `zid` (`zid`),
  KEY `idx_owner` (`zid`, `admin_user`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 历史消息独立表（脱离 shua_ai_session，避免新会话/reset 把历史删掉）
CREATE TABLE IF NOT EXISTS `shua_ai_hist_msgs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `session_id` varchar(64) NOT NULL DEFAULT '',
  `zid` int(11) NOT NULL DEFAULT 0,
  `admin_user` varchar(64) NOT NULL DEFAULT '',
  `role` varchar(16) NOT NULL DEFAULT '',
  `content` mediumtext NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_sid` (`session_id`),
  KEY `idx_owner` (`zid`, `admin_user`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- AI 操作审计记录
CREATE TABLE IF NOT EXISTS `shua_ai_audit` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `session_id` varchar(64) NOT NULL DEFAULT '',
  `zid` int(11) NOT NULL DEFAULT 0,
  `admin_user` varchar(50) NOT NULL,
  `user_said` text,
  `tool` varchar(30) NOT NULL,
  `target` text,
  `result` varchar(20) NOT NULL,
  `detail` text,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`), KEY `zid` (`zid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 新版 AI 默认配置
INSERT INTO `shua_config` (`k`, `v`) VALUES ('ai_provider', 'deepseek') ON DUPLICATE KEY UPDATE `v`=VALUES(`v`);
INSERT INTO `shua_config` (`k`, `v`) VALUES ('ai_model', '') ON DUPLICATE KEY UPDATE `v`=VALUES(`v`);
INSERT INTO `shua_config` (`k`, `v`) VALUES ('ai_float_enabled', '1') ON DUPLICATE KEY UPDATE `v`=VALUES(`v`);
