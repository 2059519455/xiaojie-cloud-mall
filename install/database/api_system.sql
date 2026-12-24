SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";


--
-- 1. API KEY管理表
--
CREATE TABLE IF NOT EXISTS `shua_api_keys` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `zid` int(11) UNSIGNED NOT NULL DEFAULT '0' COMMENT '用户/分站ID',
  `name` varchar(64) NOT NULL DEFAULT '' COMMENT 'API KEY名称',
  `apikey` varchar(64) NOT NULL COMMENT 'API KEY',
  `secret` varchar(191) NOT NULL COMMENT 'API Secret（用于MD5签名）',
  `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '状态: 0禁用 1启用',
  `ip_whitelist` text COMMENT 'IP白名单，多个用逗号分隔，空表示不限制',
  `created_at` datetime DEFAULT NULL,
  `last_used_at` datetime DEFAULT NULL,
  `use_count` int(11) UNSIGNED NOT NULL DEFAULT '0' COMMENT '使用次数',
  PRIMARY KEY (`id`),
  KEY `zid` (`zid`),
  KEY `apikey` (`apikey`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='API KEY管理表';


--
-- 2. API请求日志表
--
CREATE TABLE IF NOT EXISTS `shua_api_logs` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `zid` int(11) UNSIGNED NOT NULL DEFAULT '0' COMMENT '用户/分站ID',
  `apikey_id` int(11) UNSIGNED NOT NULL DEFAULT '0' COMMENT 'API KEY ID',
  `auth_type` varchar(16) NOT NULL DEFAULT '' COMMENT '认证方式: md5/rsa',
  `act` varchar(64) NOT NULL DEFAULT '' COMMENT '接口动作',
  `direction` varchar(16) DEFAULT 'inbound' COMMENT '请求方向: inbound=外部请求本系统, outbound=本系统请求外部',
  `request_method` varchar(10) NOT NULL DEFAULT '' COMMENT '请求方式',
  `request_url` varchar(191) DEFAULT NULL COMMENT '请求完整URL',
  `request_data` text COMMENT '请求参数',
  `response_data` text COMMENT '响应数据',
  `response_code` int(11) DEFAULT '-1' COMMENT '响应业务码',
  `ip` varchar(50) NOT NULL DEFAULT '' COMMENT '请求IP',
  `user_agent` varchar(191) DEFAULT NULL COMMENT 'User-Agent',
  `referer` varchar(191) DEFAULT NULL COMMENT 'Referer',
  `cost_time` int(11) NOT NULL DEFAULT '0' COMMENT '耗时(ms)',
  `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '状态: 0失败 1成功',
  `error_msg` text COMMENT '错误信息',
  `shequ_id` int(11) DEFAULT '0' COMMENT '对接站点ID(OUTBOUND时)',
  `shequ_type` varchar(32) DEFAULT NULL COMMENT '对接站点类型(OUTBOUND时)',
  `created_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `zid` (`zid`),
  KEY `apikey_id` (`apikey_id`),
  KEY `act` (`act`),
  KEY `created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='API请求日志表';


--
-- 3. API nonce防重发表
--
CREATE TABLE IF NOT EXISTS `shua_api_nonce` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `nonce_key` varchar(64) NOT NULL COMMENT 'nonce哈希键',
  `zid` int(11) UNSIGNED NOT NULL DEFAULT '0' COMMENT '商户ID',
  `ip` varchar(45) NOT NULL COMMENT '请求IP',
  `expires_at` datetime NOT NULL COMMENT '过期时间',
  `created_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `nonce_key` (`nonce_key`),
  KEY `expires_at` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='API nonce防重发表';


--
-- 4. API请求频率限制表
--
CREATE TABLE IF NOT EXISTS `shua_api_rate_limit` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `window_key` varchar(64) NOT NULL COMMENT '时间窗口键',
  `count` int(11) UNSIGNED NOT NULL DEFAULT '0' COMMENT '该窗口内请求次数',
  `created_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `window_key` (`window_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='API请求频率限制表';


--
-- 5. RSA密钥对管理表
--
CREATE TABLE IF NOT EXISTS `shua_api_rsa` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `zid` int(11) UNSIGNED NOT NULL DEFAULT '0' COMMENT '用户/分站ID',
  `platform_public_key` text NOT NULL COMMENT '平台公钥（用于商户验证平台签名）',
  `merchant_public_key` text NOT NULL COMMENT '商户公钥（用于平台验证商户签名）',
  `merchant_private_key` text NOT NULL COMMENT '商户私钥（加密存储）',
  `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '状态: 0禁用 1启用',
  `private_key_shown` tinyint(1) NOT NULL DEFAULT '0' COMMENT '私钥是否已展示过: 0否 1是',
  `key_fingerprint` varchar(32) DEFAULT NULL COMMENT '公钥指纹(SHA256前16位)',
  `use_count` int(11) DEFAULT '0' COMMENT '使用次数',
  `last_used_at` datetime DEFAULT NULL COMMENT '最后使用时间',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `zid` (`zid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='RSA密钥对管理表';


--
-- 6. 商品表
--
CREATE TABLE IF NOT EXISTS `shua_goods` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(191) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `stock` int(11) NOT NULL DEFAULT '0',
  `sales` int(11) NOT NULL DEFAULT '0',
  `shequ_id` int(11) NOT NULL DEFAULT '0',
  `shequ_goods_id` varchar(191) NOT NULL DEFAULT '',
  `type` int(11) NOT NULL DEFAULT '0',
  `cid` int(11) NOT NULL DEFAULT '0',
  `active` int(11) NOT NULL DEFAULT '1',
  `addtime` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `cid` (`cid`),
  KEY `shequ_id` (`shequ_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


--
-- 7. 退款申请表
--
CREATE TABLE IF NOT EXISTS `shua_refund_requests` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` int(11) UNSIGNED NOT NULL COMMENT '订单ID',
  `zid` int(11) UNSIGNED NOT NULL DEFAULT '0' COMMENT '分站ID',
  `money` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '退款金额',
  `status` tinyint(1) NOT NULL DEFAULT '0' COMMENT '状态:0=待审核 1=已通过 2=已拒绝',
  `reason` varchar(191) DEFAULT NULL COMMENT '用户申请原因',
  `admin_remark` varchar(191) DEFAULT NULL COMMENT '管理员备注',
  `handled_by` int(11) DEFAULT '0' COMMENT '处理人admin_id',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `order_id` (`order_id`),
  KEY `zid` (`zid`),
  KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='退款申请表';


--
-- 8. 同步配置表
--
CREATE TABLE IF NOT EXISTS `shua_sync_config` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `shequ_id` int(11) NOT NULL,
  `sync_interval` int(11) NOT NULL DEFAULT '60',
  `sync_limit` int(11) NOT NULL DEFAULT '100',
  `auto_update` tinyint(1) NOT NULL DEFAULT '1',
  `delete_rule` tinyint(1) NOT NULL DEFAULT '0',
  `sync_class` tinyint(1) NOT NULL DEFAULT '1',
  `sync_sort` tinyint(1) NOT NULL DEFAULT '1',
  `sync_goods_sort` tinyint(1) NOT NULL DEFAULT '1',
  `sync_log` tinyint(1) NOT NULL DEFAULT '1',
  `sync_name` tinyint(1) NOT NULL DEFAULT '1',
  `sync_price` tinyint(1) NOT NULL DEFAULT '1',
  `sync_cost` tinyint(1) NOT NULL DEFAULT '1',
  `sync_desc` tinyint(1) NOT NULL DEFAULT '1',
  `sync_image` tinyint(1) NOT NULL DEFAULT '1',
  `sync_workorder` tinyint(1) NOT NULL DEFAULT '1',
  `sync_details` tinyint(1) NOT NULL DEFAULT '0',
  `add_class` tinyint(1) NOT NULL DEFAULT '1',
  `add_goods` tinyint(1) NOT NULL DEFAULT '1',
  `markup_template` tinyint(1) NOT NULL DEFAULT '0',
  `status` tinyint(1) NOT NULL DEFAULT '0',
  `addtime` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `shequ_id` (`shequ_id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4;
