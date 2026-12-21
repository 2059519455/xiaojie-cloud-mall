-- SQLyog Community v13.1.6



-- Table structure for table

DROP TABLE IF EXISTS `shua_account`;

CREATE TABLE `shua_account` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(32) NOT NULL,
  `password` varchar(32) NOT NULL,
  `permission` text,
  `addtime` datetime DEFAULT NULL,
  `lasttime` datetime DEFAULT NULL,
  `active` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Data for the table `shua_account`

-- Table structure for table

DROP TABLE IF EXISTS `shua_apps`;

CREATE TABLE `shua_apps` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `zid` int(11) unsigned NOT NULL DEFAULT '1',
  `taskid` int(11) unsigned NOT NULL DEFAULT '0',
  `domain` varchar(191) NOT NULL,
  `name` varchar(191) DEFAULT NULL,
  `icon` varchar(191) DEFAULT NULL,
  `package` varchar(191) DEFAULT NULL,
  `android_url` varchar(191) DEFAULT NULL,
  `ios_url` varchar(191) DEFAULT NULL,
  `addtime` datetime DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `domain` (`domain`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Data for the table `shua_apps`

-- Table structure for table

DROP TABLE IF EXISTS `shua_article`;

CREATE TABLE `shua_article` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `zid` int(11) unsigned NOT NULL DEFAULT '1',
  `title` varchar(191) NOT NULL,
  `content` text NOT NULL,
  `keywords` varchar(191) DEFAULT NULL,
  `description` varchar(191) DEFAULT NULL,
  `color` varchar(20) DEFAULT NULL,
  `addtime` datetime NOT NULL,
  `count` int(11) unsigned NOT NULL DEFAULT '0',
  `top` tinyint(1) NOT NULL DEFAULT '0',
  `active` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Data for the table `shua_article`

-- Table structure for table

DROP TABLE IF EXISTS `shua_cache`;

CREATE TABLE `shua_cache` (
  `k` varchar(32) NOT NULL,
  `v` longtext,
  `expire` int(11) NOT NULL DEFAULT '0',
  PRIMARY KEY (`k`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Data for the table `shua_cache`

insert  into `shua_cache`(`k`,`v`,`expire`) values 
('config','a:63:{s:9:\"admin_pwd\";s:6:\"123456\";s:10:\"admin_user\";s:5:\"admin\";s:10:\"alipay_api\";s:1:\"2\";s:7:\"anounce\";s:1211:\"<p>\r\n<li class=\"list-group-item\"><span class=\"btn btn-danger btn-xs\">1</span> 售后问题可直接联系平台在线QQ客服</li>\r\n<li class=\"list-group-item\"><span class=\"btn btn-success btn-xs\">2</span> 下单之前请一定要看完该商品的注意事项再进行下单！</li>\r\n<li class=\"list-group-item\"><span class=\"btn btn-info btn-xs\">3</span> 所有业务全部恢复，都可以正常下单，欢迎尝试</li>\r\n<li class=\"list-group-item\"><span class=\"btn btn-warning btn-xs\">4</span> 温馨提示：请勿重复下单哦！必须要等待前面任务订单完成才可以下单！</li>\r\n<li class=\"list-group-item\"><span class=\"btn btn-primary btn-xs\">5</span> <a href=\"./user/regsite.php\">价格贵？不怕，点击0元搭建，在后台超低价下单！</a></li>\r\n<div class=\"btn-group btn-group-justified\">\r\n<a target=\"_blank\" class=\"btn btn-info\" href=\"http://wpa.qq.com/msgrd?v=3&uin=123456&site=qq&menu=yes\"><i class=\"fa fa-qq\"></i> 联系客服</a>\r\n<a target=\"_blank\" class=\"btn btn-warning\" href=\"http://qun.qq.com/join.html\"><i class=\"fa fa-users\"></i> 官方Q群</a>\r\n<a target=\"_blank\" class=\"btn btn-danger\" href=\"./\"><i class=\"fa fa-cloud-download\"></i> APP下载</a>\r\n</div></p>\";s:6:\"bottom\";s:0:\"\";s:5:\"build\";s:10:\"2023-05-28\";s:17:\"captcha_open_free\";s:1:\"1\";s:16:\"captcha_open_reg\";s:1:\"1\";s:9:\"cdnpublic\";s:1:\"0\";s:9:\"chatframe\";s:0:\"\";s:5:\"cishu\";s:1:\"3\";s:7:\"cronkey\";s:6:\"555267\";s:11:\"description\";s:120:\"小杰云商城系统，专注数字娱乐产品、网络生活服务产品销售，只为您方便、快捷、省心！\";s:9:\"faka_mail\";s:231:\"<b>商品名称：</b> [name]<br/><b>购买时间：</b>[date]<br/><b>以下是你的卡密信息：</b><br/>[kmdata]<br/>----------<br/><b>使用说明：</b><br/>[alert]<br/>----------<br/>云商城自助下单平台<br/>[domain]\";s:11:\"fenzhan_buy\";s:1:\"1\";s:16:\"fenzhan_edithtml\";s:1:\"1\";s:14:\"fenzhan_expiry\";s:2:\"12\";s:12:\"fenzhan_free\";s:1:\"0\";s:12:\"fenzhan_kfqq\";s:1:\"1\";s:13:\"fenzhan_price\";s:2:\"10\";s:14:\"fenzhan_price2\";s:2:\"20\";s:18:\"fenzhan_pricelimit\";s:1:\"1\";s:12:\"fenzhan_rank\";s:1:\"1\";s:14:\"fenzhan_tixian\";s:1:\"0\";s:21:\"fenzhan_tixian_alipay\";s:1:\"1\";s:17:\"fenzhan_tixian_qq\";s:1:\"1\";s:17:\"fenzhan_tixian_wx\";s:1:\"1\";s:9:\"gg_search\";s:400:\"<span class=\"label label-primary\">待处理</span> 说明正在努力提交到服务器！<p></p><p></p><span class=\"label label-success\">已完成</span> 已经提交到接口正在处理！<p></p><p></p><span class=\"label label-warning\">处理中</span> 已经开始为您开单 请耐心等！<p></p><p></p><span class=\"label label-danger\">有异常</span> 下单信息有误 联系客服处理！\";s:9:\"gift_open\";s:1:\"0\";s:14:\"invite_content\";s:185:\"特价名片赞0.1元起，免费领名片赞，空间人气、QQ钻、大会员、名片赞、说说赞、空间访问、全民K歌，链接：[url] (请复制链接到浏览器打开)\";s:8:\"keywords\";s:50:\"QQ云商城,自助下单,网红助手,网红速成\";s:4:\"kfqq\";s:6:\"123456\";s:10:\"lt_version\";s:4:\"1012\";s:9:\"mail_port\";s:3:\"465\";s:9:\"mail_smtp\";s:11:\"smtp.qq.com\";s:5:\"modal\";s:0:\"\";s:6:\"paymsg\";s:203:\"<hr/>小提示：<b style=\"color:red\">如果微信出现无法付款时，您可以把微信的钱转到QQ里，然后使用QQ钱包支付！<a href=\"./?mod=wx\" target=\"_blank\">点击查看教程</a></b>\";s:12:\"pricejk_time\";s:3:\"600\";s:11:\"qiandao_day\";s:2:\"15\";s:12:\"qiandao_mult\";s:4:\"1.05\";s:14:\"qiandao_reward\";s:4:\"0.02\";s:9:\"qqpay_api\";s:1:\"2\";s:11:\"search_open\";s:1:\"1\";s:15:\"shopdesc_editor\";s:1:\"1\";s:12:\"shoppingcart\";s:1:\"1\";s:8:\"sitename\";s:21:\"小杰云商城系统\";s:5:\"style\";s:1:\"1\";s:8:\"sup_bond\";s:1:\"0\";s:6:\"syskey\";s:16:\"Sv???t?$-????q\";s:8:\"template\";s:8:\"CX-NEW1\";s:12:\"tixian_limit\";s:1:\"1\";s:10:\"tixian_min\";s:2:\"10\";s:11:\"tixian_rate\";s:2:\"98\";s:11:\"tongji_time\";s:3:\"300\";s:13:\"ui_background\";s:1:\"3\";s:12:\"updatestatus\";s:1:\"0\";s:21:\"updatestatus_interval\";s:1:\"6\";s:9:\"user_open\";s:1:\"1\";s:11:\"verify_open\";s:1:\"1\";s:7:\"version\";s:4:\"1010\";s:14:\"workorder_open\";s:1:\"1\";s:14:\"workorder_type\";s:66:\"业务补单|卡密错误|充值没到账|订单中途改了密码\";s:9:\"wxpay_api\";s:1:\"2\";}',0),
('getcount','a:2:{s:4:\"time\";i:1685236943;s:4:\"data\";a:20:{s:4:\"code\";i:0;s:4:\"yxts\";d:1;s:6:\"count1\";s:1:\"0\";s:6:\"count2\";s:1:\"0\";s:6:\"count3\";s:1:\"0\";s:6:\"count4\";s:1:\"0\";s:6:\"count5\";d:0;s:6:\"count6\";s:1:\"0\";s:6:\"count7\";s:1:\"0\";s:6:\"count8\";d:0;s:6:\"count9\";d:0;s:7:\"count10\";d:0;s:7:\"count11\";d:0;s:7:\"count12\";d:0;s:7:\"count13\";d:0;s:7:\"count14\";d:0;s:7:\"count15\";d:0;s:7:\"count16\";d:0;s:7:\"count17\";s:1:\"0\";s:5:\"chart\";a:3:{s:4:\"date\";a:7:{i:0;a:2:{i:0;i:1;i:1;s:4:\"0521\";}i:1;a:2:{i:0;i:2;i:1;s:4:\"0522\";}i:2;a:2:{i:0;i:3;i:1;s:4:\"0523\";}i:3;a:2:{i:0;i:4;i:1;s:4:\"0524\";}i:4;a:2:{i:0;i:5;i:1;s:4:\"0525\";}i:5;a:2:{i:0;i:6;i:1;s:4:\"0526\";}i:6;a:2:{i:0;i:7;i:1;s:4:\"0527\";}}s:6:\"orders\";a:7:{i:0;a:2:{i:0;i:1;i:1;s:1:\"0\";}i:1;a:2:{i:0;i:2;i:1;s:1:\"0\";}i:2;a:2:{i:0;i:3;i:1;s:1:\"0\";}i:3;a:2:{i:0;i:4;i:1;s:1:\"0\";}i:4;a:2:{i:0;i:5;i:1;s:1:\"0\";}i:5;a:2:{i:0;i:6;i:1;s:1:\"0\";}i:6;a:2:{i:0;i:7;i:1;s:1:\"0\";}}s:5:\"money\";a:7:{i:0;a:2:{i:0;i:1;i:1;d:0;}i:1;a:2:{i:0;i:2;i:1;d:0;}i:2;a:2:{i:0;i:3;i:1;d:0;}i:3;a:2:{i:0;i:4;i:1;d:0;}i:4;a:2:{i:0;i:5;i:1;d:0;}i:5;a:2:{i:0;i:6;i:1;d:0;}i:6;a:2:{i:0;i:7;i:1;d:0;}}}}}',0),
('tongji','a:7:{s:6:\"orders\";s:1:\"0\";s:7:\"orders1\";s:1:\"0\";s:7:\"orders2\";s:1:\"0\";s:5:\"money\";d:0;s:6:\"money1\";d:0;s:4:\"site\";s:1:\"0\";s:4:\"gift\";N;}',0);

-- Table structure for table

DROP TABLE IF EXISTS `shua_cart`;

CREATE TABLE `shua_cart` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `userid` varchar(32) NOT NULL,
  `zid` int(11) unsigned NOT NULL DEFAULT '1',
  `tid` int(11) NOT NULL,
  `input` text NOT NULL,
  `address` varchar(191) DEFAULT '' COMMENT '收货地址',
  `num` int(11) unsigned NOT NULL DEFAULT '1',
  `money` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '购物车金额',
  `addtime` datetime DEFAULT NULL COMMENT '加入时间',
  `endtime` datetime DEFAULT NULL COMMENT '结算时间',
  `blockdj` tinyint(1) NOT NULL DEFAULT '0' COMMENT '是否禁止对接',
  `status` tinyint(1) NOT NULL DEFAULT '0' COMMENT '0待结算 1已下单 2已删除',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `idx_userid_status` (`userid`,`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='购物车表';

-- Data for the table `shua_cart`

-- Table structure for table

DROP TABLE IF EXISTS `shua_class`;

CREATE TABLE `shua_class` (
  `cid` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `zid` int(11) unsigned NOT NULL DEFAULT '1',
  `pid` int(11) unsigned NOT NULL DEFAULT '0' COMMENT '父分类ID，0为一级分类',
  `sort` int(11) NOT NULL DEFAULT '10',
  `name` varchar(191) NOT NULL,
  `shopimg` text,
  `block` text,
  `blockpay` varchar(80) DEFAULT NULL,
  `active` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`cid`),
  KEY `pid` (`pid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Data for the table `shua_class`

-- Table structure for table

DROP TABLE IF EXISTS `shua_config`;

CREATE TABLE `shua_config` (
  `k` varchar(32) NOT NULL,
  `v` text,
  PRIMARY KEY (`k`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Data for the table `shua_config`

insert  into `shua_config`(`k`,`v`) values 
('adminlogin','2023-05-28 09:22:21'),
('anounce','<p>\r\n<li class=\"list-group-item\"><span class=\"btn btn-danger btn-xs\">1</span> 售后问题可直接联系平台在线QQ客服</li>\r\n<li class=\"list-group-item\"><span class=\"btn btn-success btn-xs\">2</span> 下单之前请一定要看完该商品的注意事项再进行下单！</li>\r\n<li class=\"list-group-item\"><span class=\"btn btn-info btn-xs\">3</span> 所有业务全部恢复，都可以正常下单，欢迎尝试</li>\r\n<li class=\"list-group-item\"><span class=\"btn btn-warning btn-xs\">4</span> 温馨提示：请勿重复下单哦！必须要等待前面任务订单完成才可以下单！</li>\r\n<li class=\"list-group-item\"><span class=\"btn btn-primary btn-xs\">5</span> <a href=\"./user/regsite.php\">价格贵？不怕，点击0元搭建，在后台超低价下单！</a></li>\r\n<div class=\"btn-group btn-group-justified\">\r\n<a target=\"_blank\" class=\"btn btn-info\" href=\"http://wpa.qq.com/msgrd?v=3&uin=123456&site=qq&menu=yes\"><i class=\"fa fa-qq\"></i> 联系客服</a>\r\n<a target=\"_blank\" class=\"btn btn-warning\" href=\"http://qun.qq.com/join.html\"><i class=\"fa fa-users\"></i> 官方Q群</a>\r\n<a target=\"_blank\" class=\"btn btn-danger\" href=\"./\"><i class=\"fa fa-cloud-download\"></i> APP下载</a>\r\n</div></p>'),
('bottom',''),
('build','2023-05-28'),
('cache',''),
('captcha_open_free','1'),
('captcha_open_reg','1'),
('cdnpublic','0'),
('chatframe',''),
('cishu','3'),
('cronkey','555267'),
('datepoint','a:7:{i:0;a:3:{s:4:\"date\";s:4:\"0527\";s:6:\"orders\";s:1:\"0\";s:5:\"money\";d:0;}i:1;a:3:{s:4:\"date\";s:4:\"0526\";s:6:\"orders\";s:1:\"0\";s:5:\"money\";d:0;}i:2;a:3:{s:4:\"date\";s:4:\"0525\";s:6:\"orders\";s:1:\"0\";s:5:\"money\";d:0;}i:3;a:3:{s:4:\"date\";s:4:\"0524\";s:6:\"orders\";s:1:\"0\";s:5:\"money\";d:0;}i:4;a:3:{s:4:\"date\";s:4:\"0523\";s:6:\"orders\";s:1:\"0\";s:5:\"money\";d:0;}i:5;a:3:{s:4:\"date\";s:4:\"0522\";s:6:\"orders\";s:1:\"0\";s:5:\"money\";d:0;}i:6;a:3:{s:4:\"date\";s:4:\"0521\";s:6:\"orders\";s:1:\"0\";s:5:\"money\";d:0;}}'),
('description','小杰云商城系统，专注数字娱乐产品、网络生活服务产品销售，只为您方便、快捷、省心！'),
('faka_mail','<b>商品名称：</b> [name]<br/><b>购买时间：</b>[date]<br/><b>以下是你的卡密信息：</b><br/>[kmdata]<br/>----------<br/><b>使用说明：</b><br/>[alert]<br/>----------<br/>云商城自助下单平台<br/>[domain]'),
('fenzhan_buy','1'),
('fenzhan_edithtml','1'),
('fenzhan_expiry','12'),
('fenzhan_free','0'),
('fenzhan_kfqq','1'),
('fenzhan_price','10'),
('fenzhan_price2','20'),
('fenzhan_pricelimit','1'),
('fenzhan_rank','1'),
('fenzhan_tixian','0'),
('fenzhan_tixian_alipay','1'),
('fenzhan_tixian_qq','1'),
('fenzhan_tixian_wx','1'),
('gg_search','<span class=\"label label-primary\">待处理</span> 说明正在努力提交到服务器！<p></p><p></p><span class=\"label label-success\">已完成</span> 已经提交到接口正在处理！<p></p><p></p><span class=\"label label-warning\">处理中</span> 已经开始为您开单 请耐心等！<p></p><p></p><span class=\"label label-danger\">有异常</span> 下单信息有误 联系客服处理！'),
('gift_open','0'),
('invite_content','特价名片赞0.1元起，免费领名片赞，空间人气、QQ钻、大会员、名片赞、说说赞、空间访问、全民K歌，链接：[url] (请复制链接到浏览器打开)'),
('keywords','QQ云商城,自助下单,网红助手,网红速成'),
('kfqq','123456'),
('lt_version','1012'),
('mail_port','465'),
('mail_smtp','smtp.qq.com'),
('modal',''),
('paymsg','<hr/>小提示：<b style=\"color:red\">如果微信出现无法付款时，您可以把微信的钱转到QQ里，然后使用QQ钱包支付！<a href=\"./?mod=wx\" target=\"_blank\">点击查看教程</a></b>'),
('pricejk_time','600'),
('qiandao_day','15'),
('qiandao_mult','1.05'),
('qiandao_reward','0.02'),
('search_open','1'),
('shopdesc_editor','1'),
('shoppingcart','1'),
('sitename','小杰云商城'),
('style','1'),
('sup_bond','0'),
('syskey','Sv???t?$-????q'),
('template','CX-NEW1'),
('tixian_limit','1'),
('tixian_min','10'),
('tixian_rate','98'),
('tongji_cachetime','1685236915'),
('tongji_time','300'),
('ui_background','3'),
('updatestatus','0'),
('updatestatus_interval','6'),
('user_open','1'),
('verify_open','1'),
('version','1010'),
('workorder_open','1'),
('workorder_type','业务补单|卡密错误|充值没到账|订单中途改了密码');

-- Table structure for table

DROP TABLE IF EXISTS `shua_faka`;

CREATE TABLE `shua_faka` (
  `kid` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `tid` int(11) unsigned NOT NULL,
  `km` varchar(191) DEFAULT NULL,
  `pw` varchar(191) DEFAULT NULL,
  `addtime` datetime DEFAULT NULL,
  `usetime` datetime DEFAULT NULL,
  `orderid` int(11) unsigned NOT NULL DEFAULT '0',
  `sid` int(11) unsigned DEFAULT '0',
  PRIMARY KEY (`kid`),
  KEY `orderid` (`orderid`),
  KEY `tid` (`tid`),
  KEY `getleft` (`tid`,`orderid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Data for the table `shua_faka`

-- Table structure for table

DROP TABLE IF EXISTS `shua_gift`;

CREATE TABLE `shua_gift` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `name` text NOT NULL,
  `tid` int(11) unsigned NOT NULL,
  `rate` int(3) NOT NULL,
  `ok` tinyint(1) NOT NULL DEFAULT '0',
  `not` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Data for the table `shua_gift`

-- Table structure for table

DROP TABLE IF EXISTS `shua_giftlog`;

CREATE TABLE `shua_giftlog` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `zid` int(11) unsigned NOT NULL DEFAULT '0',
  `tid` int(11) unsigned NOT NULL,
  `gid` int(11) unsigned NOT NULL,
  `userid` varchar(32) NOT NULL,
  `ip` varchar(20) NOT NULL,
  `addtime` datetime DEFAULT NULL,
  `tradeno` varchar(32) DEFAULT NULL,
  `input` varchar(64) DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Data for the table `shua_giftlog`

-- Table structure for table

DROP TABLE IF EXISTS `shua_invite`;

CREATE TABLE `shua_invite` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `nid` int(11) unsigned NOT NULL,
  `tid` int(11) unsigned NOT NULL,
  `qq` varchar(20) NOT NULL,
  `input` text NOT NULL,
  `key` varchar(30) NOT NULL,
  `ip` varchar(25) DEFAULT NULL,
  `plan` int(11) unsigned NOT NULL DEFAULT '0',
  `click` int(11) unsigned NOT NULL DEFAULT '0',
  `count` int(11) unsigned NOT NULL DEFAULT '0',
  `date` datetime DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `key` (`key`),
  KEY `nid` (`nid`),
  KEY `qq` (`qq`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Data for the table `shua_invite`

-- Table structure for table

DROP TABLE IF EXISTS `shua_invitelog`;

CREATE TABLE `shua_invitelog` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `iid` int(11) unsigned NOT NULL,
  `type` tinyint(1) NOT NULL DEFAULT '0',
  `date` datetime DEFAULT NULL,
  `ip` varchar(50) DEFAULT NULL,
  `orderid` int(11) unsigned DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `iid` (`iid`,`status`),
  KEY `iidip` (`iid`,`ip`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Data for the table `shua_invitelog`

-- Table structure for table

DROP TABLE IF EXISTS `shua_inviteshop`;

CREATE TABLE `shua_inviteshop` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `tid` int(11) unsigned NOT NULL,
  `type` tinyint(1) NOT NULL DEFAULT '0',
  `times` tinyint(1) NOT NULL DEFAULT '0',
  `value` decimal(10,2) NOT NULL DEFAULT '0.00',
  `sort` int(11) NOT NULL DEFAULT '10',
  `addtime` datetime DEFAULT NULL,
  `active` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `tid` (`tid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Data for the table `shua_inviteshop`

-- Table structure for table

DROP TABLE IF EXISTS `shua_kms`;

CREATE TABLE `shua_kms` (
  `kid` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `type` tinyint(1) NOT NULL DEFAULT '0',
  `zid` int(11) unsigned NOT NULL DEFAULT '0',
  `tid` int(11) unsigned NOT NULL DEFAULT '0',
  `num` int(11) unsigned NOT NULL DEFAULT '1',
  `km` varchar(191) NOT NULL,
  `money` decimal(10,2) NOT NULL DEFAULT '0.00',
  `addtime` datetime DEFAULT NULL COMMENT '添加时间',
  `usetime` datetime DEFAULT NULL COMMENT '使用时间',
  `status` tinyint(1) NOT NULL DEFAULT '0',
  `orderid` int(11) unsigned DEFAULT '0',
  PRIMARY KEY (`kid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Data for the table `shua_kms`

-- Table structure for table

DROP TABLE IF EXISTS `shua_logs`;

CREATE TABLE `shua_logs` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `action` varchar(32) NOT NULL,
  `param` varchar(191) NOT NULL,
  `result` text,
  `addtime` datetime DEFAULT NULL COMMENT '操作时间',
  `status` tinyint(1) NOT NULL DEFAULT '0' COMMENT '0失败 1成功',
  PRIMARY KEY (`id`),
  KEY `idx_addtime` (`addtime`),
  KEY `idx_action_addtime` (`action`,`addtime`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COMMENT='系统日志表';

-- Data for the table `shua_logs`

insert  into `shua_logs`(`id`,`action`,`param`,`result`,`addtime`,`status`) values 
(1,'后台登录','IP:127.0.0.1','','2023-05-28 09:22:21',1);

-- Table structure for table

DROP TABLE IF EXISTS `shua_message`;

CREATE TABLE `shua_message` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `zid` int(11) unsigned NOT NULL DEFAULT '1',
  `type` int(1) NOT NULL DEFAULT '0',
  `touid` int(11) unsigned NOT NULL DEFAULT '0' COMMENT '定向接收用户zid，0=全体广播公告',
  `title` varchar(191) NOT NULL,
  `content` text NOT NULL,
  `color` varchar(20) DEFAULT NULL,
  `addtime` datetime NOT NULL,
  `count` int(11) unsigned NOT NULL DEFAULT '0',
  `active` tinyint(1) NOT NULL DEFAULT '0',
  `is_top` tinyint(1) NOT NULL DEFAULT '0' COMMENT '是否置顶',
  `revoked` tinyint(1) NOT NULL DEFAULT '0' COMMENT '是否撤回',
  PRIMARY KEY (`id`),
  KEY `type` (`type`),
  KEY `idx_touid` (`touid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Data for the table `shua_message`

-- Table structure for table

DROP TABLE IF EXISTS `shua_orders`;

CREATE TABLE `shua_orders` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `tid` int(11) unsigned NOT NULL,
  `zid` int(11) unsigned NOT NULL DEFAULT '1',
  `input` varchar(191) NOT NULL,
  `input2` varchar(191) DEFAULT NULL,
  `input3` varchar(191) DEFAULT NULL,
  `input4` varchar(191) DEFAULT NULL,
  `input5` varchar(191) DEFAULT NULL,
  `address` varchar(191) DEFAULT '' COMMENT '收货地址',
  `value` int(11) unsigned NOT NULL DEFAULT '0',
  `status` tinyint(1) NOT NULL DEFAULT '0',
  `djzt` tinyint(1) NOT NULL DEFAULT '0',
  `djorder` varchar(32) DEFAULT NULL,
  `url` varchar(32) DEFAULT NULL,
  `result` text,
  `userid` varchar(32) DEFAULT NULL,
  `tradeno` varchar(32) DEFAULT NULL,
  `money` decimal(10,2) NOT NULL DEFAULT '0.00',
  `cost` decimal(10,2) NOT NULL DEFAULT '0.00',
  `addtime` datetime DEFAULT NULL,
  `endtime` datetime DEFAULT NULL,
  `uptime` int(11) DEFAULT NULL COMMENT '最后对接更新时间戳',
  `reorder_times` int(11) NOT NULL DEFAULT '0' COMMENT '自动补单已重试次数',
  `last_reorder_time` datetime DEFAULT NULL COMMENT '最后一次自动补单时间',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `idx_tradeno` (`tradeno`),
  KEY `idx_input` (`input`),
  KEY `idx_userid_addtime` (`userid`,`addtime`),
  KEY `idx_tid_addtime` (`tid`,`addtime`),
  KEY `idx_zid_status_addtime` (`zid`,`status`,`addtime`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='订单表';

-- Data for the table `shua_orders`

-- Table structure for table

DROP TABLE IF EXISTS `shua_pay`;

CREATE TABLE `shua_pay` (
  `trade_no` varchar(64) NOT NULL COMMENT '本站订单号',
  `api_trade_no` varchar(64) DEFAULT NULL COMMENT '支付接口订单号',
  `type` varchar(10) DEFAULT NULL COMMENT '支付方式(alipay/wxpay/qqpay/rmb/free)',
  `channel` varchar(10) DEFAULT NULL COMMENT '支付通道',
  `zid` int(11) unsigned NOT NULL DEFAULT '1' COMMENT '站点ID',
  `tid` int(11) NOT NULL COMMENT '商品ID',
  `input` text NOT NULL COMMENT '下单信息',
  `address` varchar(191) DEFAULT '' COMMENT '收货地址',
  `num` int(11) unsigned NOT NULL DEFAULT '1' COMMENT '购买数量',
  `addtime` datetime DEFAULT NULL COMMENT '下单时间',
  `endtime` datetime DEFAULT NULL COMMENT '支付完成时间',
  `name` varchar(64) DEFAULT NULL COMMENT '商品名称',
  `money` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '应付金额(已扣除优惠券)',
  `origin_money` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '优惠前原始金额',
  `coupon_id` int(11) unsigned NOT NULL DEFAULT '0' COMMENT '使用的用户优惠券ID(user_coupons.ucid)',
  `coupon_money` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '优惠券抵扣金额',
  `seckill_id` int(11) unsigned NOT NULL DEFAULT '0' COMMENT '秒杀活动ID 0=普通订单',
  `ip` varchar(20) DEFAULT NULL COMMENT '下单IP',
  `userid` varchar(32) DEFAULT NULL COMMENT '用户ID(zid)',
  `inviteid` int(11) unsigned DEFAULT NULL COMMENT '邀请人ID',
  `domain` varchar(64) DEFAULT NULL COMMENT '下单域名',
  `blockdj` tinyint(1) NOT NULL DEFAULT '0' COMMENT '是否禁止对接',
  `status` tinyint(1) NOT NULL DEFAULT '0' COMMENT '支付状态 0未支付 1已支付',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`trade_no`),
  KEY `idx_addtime` (`addtime`),
  KEY `idx_status_addtime` (`status`,`addtime`),
  KEY `idx_userid_addtime` (`userid`,`addtime`),
  KEY `idx_zid_status` (`zid`,`status`),
  KEY `idx_tid` (`tid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='支付订单表';

-- Data for the table `shua_pay`

-- Table structure for table

DROP TABLE IF EXISTS `shua_points`;

CREATE TABLE `shua_points` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `zid` int(11) unsigned NOT NULL DEFAULT '0',
  `action` varchar(191) NOT NULL,
  `point` decimal(10,2) NOT NULL DEFAULT '0.00',
  `bz` varchar(191) DEFAULT NULL,
  `addtime` datetime DEFAULT NULL,
  `orderid` int(11) unsigned DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `zid` (`zid`),
  KEY `action` (`action`),
  KEY `orderid` (`orderid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Data for the table `shua_points`

-- Table structure for table

DROP TABLE IF EXISTS `shua_price`;

CREATE TABLE `shua_price` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `zid` int(11) unsigned NOT NULL DEFAULT '0',
  `kind` tinyint(1) NOT NULL DEFAULT '0' COMMENT '0 倍数 1 价格',
  `name` varchar(191) NOT NULL,
  `p_0` decimal(8,2) NOT NULL DEFAULT '0.00',
  `p_1` decimal(8,2) NOT NULL DEFAULT '0.00',
  `p_2` decimal(8,2) NOT NULL DEFAULT '0.00',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Data for the table `shua_price`

-- Table structure for table

DROP TABLE IF EXISTS `shua_qiandao`;

CREATE TABLE `shua_qiandao` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `zid` int(11) unsigned NOT NULL DEFAULT '1',
  `qq` varchar(20) DEFAULT NULL,
  `reward` decimal(10,2) NOT NULL DEFAULT '0.00',
  `date` date NOT NULL,
  `time` datetime NOT NULL,
  `ip` varchar(50) DEFAULT NULL,
  `continue_days` int(11) unsigned NOT NULL DEFAULT '1' COMMENT '连续签到天数（原字段名 continue 为MySQL保留字）',
  PRIMARY KEY (`id`),
  KEY `zid` (`zid`),
  KEY `ip` (`ip`),
  KEY `date` (`date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Data for the table `shua_qiandao`

-- Table structure for table

DROP TABLE IF EXISTS `shua_sendcode`;

CREATE TABLE `shua_sendcode` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `uid` int(11) NOT NULL DEFAULT '0',
  `type` tinyint(1) NOT NULL DEFAULT '0' COMMENT '0邮箱 1手机',
  `mode` tinyint(1) NOT NULL DEFAULT '0' COMMENT '0注册 1找回 2改绑',
  `code` varchar(32) NOT NULL,
  `to` varchar(32) DEFAULT NULL,
  `time` int(11) NOT NULL,
  `ip` varchar(20) DEFAULT NULL,
  `status` int(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Data for the table `shua_sendcode`

-- Table structure for table

DROP TABLE IF EXISTS `shua_shequ`;

CREATE TABLE `shua_shequ` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `url` varchar(191) DEFAULT NULL,
  `username` varchar(191) DEFAULT NULL,
  `password` text COMMENT '密码/密钥',
  `paypwd` varchar(191) DEFAULT NULL,
  `paytype` tinyint(1) NOT NULL DEFAULT '0',
  `type` varchar(20) NOT NULL,
  `result` tinyint(1) NOT NULL DEFAULT '1',
  `status` tinyint(1) NOT NULL DEFAULT '0',
  `remark` varchar(191) DEFAULT NULL,
  `protocol` tinyint(1) NOT NULL DEFAULT '0',
  `monitor` tinyint(1) NOT NULL DEFAULT '0',
  `default_status` tinyint(1) NOT NULL DEFAULT '0' COMMENT '下单后默认状态 0=待处理 1=已完成',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Data for the table `shua_shequ`

-- Table structure for table

DROP TABLE IF EXISTS `shua_site`;

CREATE TABLE `shua_site` (
  `zid` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `upzid` int(11) unsigned NOT NULL DEFAULT '0',
  `utype` int(1) unsigned NOT NULL DEFAULT '0',
  `power` tinyint(1) unsigned NOT NULL DEFAULT '0',
  `domain` varchar(50) DEFAULT NULL,
  `domain2` varchar(50) DEFAULT NULL,
  `domain6` varchar(255) DEFAULT NULL,
  `domain5` varchar(255) DEFAULT NULL,
  `domain4` varchar(255) DEFAULT NULL,
  `domain3` varchar(255) DEFAULT NULL,
  `user` varchar(20) NOT NULL,
  `pwd` varchar(32) NOT NULL,
  `findpwd_email` tinyint(1) NOT NULL DEFAULT '0' COMMENT '允许邮箱找回密码 0关闭1开启',
  `findpwd_phone` tinyint(1) NOT NULL DEFAULT '0' COMMENT '允许手机号找回密码 0关闭1开启',
  `login_sms_notify_interval` int(11) NOT NULL DEFAULT '60' COMMENT '登录提醒短信节流时长(分钟) 0=不节流',
  `login_mail_notify_interval` int(11) NOT NULL DEFAULT '10' COMMENT '登录提醒邮件节流时长(分钟) 0=不节流',
  `login_sms_notify_at` datetime DEFAULT NULL COMMENT '上次发送登录提醒短信时间',
  `login_mail_notify_at` datetime DEFAULT NULL COMMENT '上次发送登录提醒邮件时间',
  `email` varchar(64) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `qq_openid` varchar(64) DEFAULT NULL,
  `wx_openid` varchar(64) DEFAULT NULL,
  `nickname` varchar(64) DEFAULT NULL,
  `faceimg` varchar(191) DEFAULT NULL,
  `rmb` decimal(10,2) NOT NULL DEFAULT '0.00',
  `rmbtc` decimal(10,2) NOT NULL DEFAULT '0.00',
  `point` int(11) NOT NULL DEFAULT '0',
  `pay_type` int(1) NOT NULL DEFAULT '0',
  `pay_account` varchar(50) DEFAULT NULL,
  `pay_name` varchar(50) DEFAULT NULL,
  `qq` varchar(12) DEFAULT NULL,
  `findpwd_qq` tinyint(1) NOT NULL DEFAULT '0' COMMENT '允许QQ找回密码 0关闭1开启',
  `sitename` varchar(80) DEFAULT NULL,
  `title` varchar(80) DEFAULT NULL,
  `keywords` text,
  `description` text,
  `kfqq` varchar(12) DEFAULT NULL,
  `kfwx` varchar(20) DEFAULT NULL,
  `anounce` text,
  `bottom` text,
  `modal` text,
  `alert` text,
  `price` text,
  `iprice` text,
  `appurl` varchar(191) DEFAULT NULL,
  `class` varchar(191) DEFAULT NULL,
  `ktfz_price` decimal(10,2) NOT NULL DEFAULT '0.00',
  `ktfz_price2` decimal(10,2) NOT NULL DEFAULT '0.00',
  `ktfz_domain` text,
  `addtime` datetime DEFAULT NULL,
  `lasttime` datetime DEFAULT NULL,
  `endtime` datetime DEFAULT NULL,
  `template` varchar(10) DEFAULT NULL,
  `msgread` varchar(191) DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '0',
  `email_verify` tinyint(1) NOT NULL DEFAULT '0' COMMENT '邮箱是否已验证',
  `email_verify_time` datetime DEFAULT NULL COMMENT '邮箱验证时间',
  `reg_ip` varchar(64) DEFAULT NULL COMMENT '注册IP',
  `notify_prefs` text COMMENT '用户通知偏好JSON',
  PRIMARY KEY (`zid`),
  UNIQUE KEY `user` (`user`),
  KEY `domain` (`domain`),
  KEY `domain2` (`domain2`),
  KEY `qq` (`qq`),
  KEY `qq_openid` (`qq_openid`),
  KEY `wx_openid` (`wx_openid`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4;

-- Data for the table `shua_site`

-- Table structure for table

DROP TABLE IF EXISTS `shua_site_price`;

CREATE TABLE `shua_site_price` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `zid` int(11) unsigned NOT NULL,
  `tid` int(11) unsigned NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `cost` decimal(10,2) NOT NULL DEFAULT '0.00',
  `cost2` decimal(10,2) NOT NULL DEFAULT '0.00',
  `del` tinyint(1) NOT NULL DEFAULT '0',
  `create_time` datetime NOT NULL,
  `update_time` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `zid_tid` (`zid`,`tid`),
  KEY `zid` (`zid`),
  KEY `tid` (`tid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Data for the table `shua_site_price`

-- Table structure for table

DROP TABLE IF EXISTS `shua_supplier`;

CREATE TABLE `shua_supplier` (
  `sid` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `user` varchar(20) NOT NULL,
  `pwd` varchar(32) NOT NULL,
  `email` varchar(64) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `qq_openid` varchar(64) DEFAULT NULL,
  `wx_openid` varchar(64) DEFAULT NULL,
  `nickname` varchar(64) DEFAULT NULL,
  `faceimg` varchar(191) DEFAULT NULL,
  `rmb` decimal(10,2) NOT NULL DEFAULT '0.00',
  `bond` decimal(10,2) NOT NULL DEFAULT '0.00',
  `stock_warn` int(11) NOT NULL DEFAULT '5' COMMENT '供货商库存预警阈值(0=关闭)',
  `notify_pref` text COMMENT '供货商通知偏好JSON',
  `point` int(11) NOT NULL DEFAULT '0',
  `pay_type` int(1) NOT NULL DEFAULT '0',
  `pay_account` varchar(50) DEFAULT NULL,
  `pay_name` varchar(50) DEFAULT NULL,
  `qq` varchar(12) DEFAULT NULL,
  `addtime` datetime DEFAULT NULL,
  `lasttime` datetime DEFAULT NULL,
  `endtime` datetime DEFAULT NULL,
  `msgread` varchar(191) DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`sid`),
  UNIQUE KEY `user` (`user`),
  KEY `qq` (`qq`),
  KEY `qq_openid` (`qq_openid`),
  KEY `wx_openid` (`wx_openid`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4;
-- 表的结构 `shua_supplier_log`
CREATE TABLE IF NOT EXISTS `shua_supplier_log` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `sid` int(11) unsigned NOT NULL DEFAULT '0' COMMENT '供货商SID',
  `action` varchar(50) NOT NULL DEFAULT '' COMMENT '操作类型',
  `content` varchar(500) NOT NULL DEFAULT '' COMMENT '操作说明',
  `ip` varchar(50) NOT NULL DEFAULT '' COMMENT '操作IP',
  `addtime` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_sid` (`sid`),
  KEY `idx_action` (`action`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='供货商操作审计';

-- 表的结构 `shua_supplier_report`
CREATE TABLE IF NOT EXISTS `shua_supplier_report` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `sid` int(11) unsigned NOT NULL DEFAULT '0' COMMENT '被举报供货商SID',
  `tid` int(11) unsigned NOT NULL DEFAULT '0' COMMENT '关联商品TID',
  `uid` int(11) unsigned NOT NULL DEFAULT '0' COMMENT '举报人用户ZID(游客为0)',
  `reason` varchar(50) NOT NULL DEFAULT '' COMMENT '举报理由',
  `content` text COMMENT '举报描述',
  `evidence` varchar(500) NOT NULL DEFAULT '' COMMENT '证据图URL(多个逗号分隔)',
  `status` tinyint(1) NOT NULL DEFAULT '0' COMMENT '0待处理 1已处理 2已驳回',
  `handle_note` varchar(500) NOT NULL DEFAULT '' COMMENT '处理备注',
  `adminid` int(11) NOT NULL DEFAULT '0' COMMENT '处理管理员',
  `addtime` datetime DEFAULT NULL,
  `handle_time` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_sid` (`sid`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='供货商举报记录';


-- Data for the table `shua_supplier`

-- Table structure for table

DROP TABLE IF EXISTS `shua_suppoints`;

CREATE TABLE `shua_suppoints` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `sid` int(11) unsigned NOT NULL DEFAULT '0',
  `action` varchar(191) NOT NULL,
  `point` decimal(10,2) NOT NULL DEFAULT '0.00',
  `bz` varchar(191) DEFAULT NULL,
  `addtime` datetime DEFAULT NULL,
  `orderid` int(11) unsigned DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `sid` (`sid`),
  KEY `action` (`action`),
  KEY `orderid` (`orderid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Data for the table `shua_suppoints`

-- Table structure for table

DROP TABLE IF EXISTS `shua_suptixian`;

CREATE TABLE `shua_suptixian` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `sid` int(11) unsigned NOT NULL,
  `money` decimal(10,2) NOT NULL DEFAULT '0.00',
  `realmoney` decimal(10,2) NOT NULL DEFAULT '0.00',
  `pay_type` int(1) NOT NULL DEFAULT '0',
  `pay_account` varchar(50) NOT NULL,
  `pay_name` varchar(50) NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '0',
  `addtime` datetime DEFAULT NULL,
  `endtime` datetime DEFAULT NULL,
  `note` text,
  PRIMARY KEY (`id`),
  KEY `sid` (`sid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Data for the table `shua_suptixian`

-- Table structure for table

DROP TABLE IF EXISTS `shua_tixian`;

CREATE TABLE `shua_tixian` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `zid` int(11) unsigned NOT NULL,
  `money` decimal(10,2) NOT NULL DEFAULT '0.00',
  `realmoney` decimal(10,2) NOT NULL DEFAULT '0.00',
  `pay_type` int(1) NOT NULL DEFAULT '0',
  `pay_account` varchar(50) NOT NULL,
  `pay_name` varchar(50) NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '0',
  `addtime` datetime DEFAULT NULL,
  `endtime` datetime DEFAULT NULL,
  `note` text,
  PRIMARY KEY (`id`),
  KEY `zid` (`zid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Data for the table `shua_tixian`

-- Table structure for table

DROP TABLE IF EXISTS `shua_toollogs`;

CREATE TABLE `shua_toollogs` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `content` longtext NOT NULL,
  `date` date DEFAULT NULL,
  `addtime` datetime DEFAULT NULL,
  `active` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4;

-- Data for the table `shua_toollogs`

insert  into `shua_toollogs`(`id`,`content`,`date`,`addtime`,`active`) values 
(1,'1111','2023-05-26','2023-05-26 00:00:00',1);

-- Table structure for table

DROP TABLE IF EXISTS `shua_tools`;

CREATE TABLE `shua_tools` (
  `tid` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `zid` int(11) unsigned NOT NULL DEFAULT '1',
  `cid` int(11) unsigned NOT NULL DEFAULT '0',
  `sort` int(11) NOT NULL DEFAULT '10',
  `name` varchar(191) NOT NULL,
  `value` int(11) unsigned NOT NULL DEFAULT '0',
  `price` decimal(10,2) NOT NULL DEFAULT '0.00',
  `prid` int(11) NOT NULL DEFAULT '0',
  `cost` decimal(10,2) NOT NULL DEFAULT '0.00',
  `cost2` decimal(10,2) NOT NULL DEFAULT '0.00',
  `prices` varchar(191) DEFAULT '' COMMENT '批发优惠',
  `input` varchar(191) NOT NULL DEFAULT '' COMMENT '下单输入框标题',
  `inputs` varchar(191) DEFAULT '' COMMENT '多输入框配置 空字符串比NULL安全(前端拼接会显示null)',
  `desc` text,
  `alert` text,
  `shopimg` text,
  `validate` tinyint(1) NOT NULL DEFAULT '0',
  `valiserv` varchar(15) DEFAULT NULL,
  `min` int(11) NOT NULL DEFAULT '0',
  `max` int(11) NOT NULL DEFAULT '0',
  `is_curl` tinyint(1) NOT NULL DEFAULT '0',
  `curl` varchar(191) DEFAULT NULL,
  `showcontent` text COMMENT '购买后直接显示的内容',
  `repeat` tinyint(1) NOT NULL DEFAULT '0',
  `multi` tinyint(1) NOT NULL DEFAULT '0',
  `shequ` int(3) NOT NULL DEFAULT '0',
  `goods_id` int(11) NOT NULL DEFAULT '0',
  `goods_type` int(11) NOT NULL DEFAULT '0',
  `goods_param` text,
  `close` tinyint(1) NOT NULL DEFAULT '0',
  `active` tinyint(1) NOT NULL DEFAULT '0',
  `uptime` int(11) NOT NULL DEFAULT '0',
  `sales` int(11) NOT NULL DEFAULT '0',
  `stock` int(11) DEFAULT '0' COMMENT '库存 0=不限/未设置',
  `addtime` datetime DEFAULT NULL,
  `goods_sid` int(11) unsigned NOT NULL DEFAULT '0',
  `audit_status` tinyint(1) NOT NULL DEFAULT '0',
  `sup_price` decimal(10,2) NOT NULL DEFAULT '0.00',
  `ts` tinyint(1) DEFAULT '0',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`tid`),
  KEY `idx_cid_active` (`cid`,`active`),
  KEY `idx_zid_active` (`zid`,`active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='商品表';

-- Data for the table `shua_tools`

-- Table structure for table

DROP TABLE IF EXISTS `shua_workorder`;

CREATE TABLE `shua_workorder` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `zid` int(11) unsigned NOT NULL DEFAULT '1',
  `type` int(1) unsigned NOT NULL DEFAULT '0',
  `orderid` int(11) unsigned NOT NULL DEFAULT '0',
  `content` text NOT NULL,
  `picurl` varchar(191) DEFAULT NULL,
  `addtime` datetime NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '0',
  `ts` tinyint(1) DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `zid` (`zid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Data for the table `shua_workorder`

-- 创建优惠券表
CREATE TABLE IF NOT EXISTS `shua_coupons` (
  `cid` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `zid` int(11) unsigned NOT NULL DEFAULT '1' COMMENT '所属站点ID 0=全站通用',
  `name` varchar(191) NOT NULL COMMENT '优惠券名称',
  `type` tinyint(1) NOT NULL DEFAULT '0' COMMENT '优惠券类型：0满减券 1折扣券 2无门槛现金券',
  `value` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '券面值：满减=减免金额 折扣=折扣率(如8.5表示85折) 现金=抵扣金额',
  `min_amount` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '最低使用门槛金额 0=无门槛',
  `max_discount` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '最大优惠金额 仅折扣券有效 0=不限制',
  `total` int(11) unsigned NOT NULL DEFAULT '0' COMMENT '发放总量 0=不限量',
  `used` int(11) unsigned NOT NULL DEFAULT '0' COMMENT '已发放/已使用数量',
  `start_time` datetime DEFAULT NULL COMMENT '活动开始时间',
  `end_time` datetime DEFAULT NULL COMMENT '活动结束时间',
  `valid_days` int(11) NOT NULL DEFAULT '0' COMMENT '领取后有效天数 0=使用起止时间',
  `code` varchar(32) DEFAULT NULL COMMENT '兑换券码 为空表示可直接领取',
  `limit_per_user` int(11) NOT NULL DEFAULT '0' COMMENT '每人限领数量 0=不限',
  `scope` tinyint(1) NOT NULL DEFAULT '0' COMMENT '适用范围 0全部商品 1指定分类 2指定商品',
  `scope_ids` varchar(191) DEFAULT NULL COMMENT '适用范围ID集合 逗号分隔',
  `description` text COMMENT '优惠券描述',
  `active` tinyint(1) NOT NULL DEFAULT '0' COMMENT '是否启用',
  `add_time` datetime DEFAULT NULL COMMENT '添加时间',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`cid`),
  KEY `idx_code` (`code`),
  KEY `idx_zid_active` (`zid`,`active`),
  KEY `idx_time` (`start_time`,`end_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='优惠券表';

-- 创建用户优惠券关联表
CREATE TABLE IF NOT EXISTS `shua_user_coupons` (
  `ucid` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `zid` int(11) unsigned NOT NULL DEFAULT '1' COMMENT '所属站点ID',
  `cid` int(11) unsigned NOT NULL COMMENT '优惠券ID',
  `userid` varchar(32) NOT NULL COMMENT '用户ID(站点zid)',
  `code` varchar(32) DEFAULT NULL COMMENT '领取时使用的券码',
  `orderid` int(11) unsigned NOT NULL DEFAULT '0' COMMENT '使用的支付订单号ID',
  `trade_no` varchar(64) DEFAULT NULL COMMENT '使用的支付订单号',
  `status` tinyint(1) NOT NULL DEFAULT '0' COMMENT '状态：0未使用 1已使用 2已过期 3已退回',
  `get_time` datetime DEFAULT NULL COMMENT '获取时间',
  `use_time` datetime DEFAULT NULL COMMENT '使用时间',
  `expire_time` datetime DEFAULT NULL COMMENT '过期时间',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`ucid`),
  KEY `idx_userid_status` (`userid`,`status`),
  KEY `idx_userid_expire` (`userid`,`expire_time`),
  KEY `idx_cid` (`cid`),
  KEY `idx_zid` (`zid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='用户优惠券关联表';

-- 创建优惠券发放记录表
CREATE TABLE IF NOT EXISTS `shua_coupon_logs` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `zid` int(11) unsigned NOT NULL DEFAULT '1',
  `cid` int(11) unsigned NOT NULL COMMENT '优惠券ID',
  `userid` varchar(32) NOT NULL COMMENT '用户ID',
  `type` tinyint(1) NOT NULL DEFAULT '0' COMMENT '类型：0发放 1使用 2过期 3退回',
  `reason` varchar(191) DEFAULT NULL COMMENT '原因',
  `trade_no` varchar(32) DEFAULT '' COMMENT '关联订单号(下单发券时记录，便于订单详情反查发券来源)',
  `add_time` datetime DEFAULT NULL COMMENT '操作时间',
  PRIMARY KEY (`id`),
  KEY `idx_userid_addtime` (`userid`,`add_time`),
  KEY `idx_cid` (`cid`),
  KEY `idx_zid_type` (`zid`,`type`),
  KEY `idx_trade_no` (`trade_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='优惠券发放记录表';

-- 创建优惠券发放规则表
CREATE TABLE IF NOT EXISTS `shua_coupon_rules` (
  `rid` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `zid` int(11) unsigned NOT NULL DEFAULT '1' COMMENT '所属站点ID',
  `scene` tinyint(1) NOT NULL DEFAULT '0' COMMENT '场景：0每日签到 1推广链接 2抽奖商品 3注册赠送 4下单完成 5首次充值 6累计消费达标(领券中心手动领取)',
  `cid` int(11) unsigned NOT NULL COMMENT '优惠券ID',
  `params` text COMMENT '场景参数（JSON格式）',
  `active` tinyint(1) NOT NULL DEFAULT '0' COMMENT '是否启用',
  `add_time` datetime DEFAULT NULL COMMENT '添加时间',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`rid`),
  KEY `idx_zid_scene_active` (`zid`,`scene`,`active`),
  KEY `idx_cid` (`cid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='优惠券发放规则表';

-- 创建地区加价规则表
CREATE TABLE IF NOT EXISTS `shua_region_price_rules` (
  `id` int(11) NOT NULL AUTO_INCREMENT COMMENT '主键ID',
  `region_name` varchar(191) NOT NULL COMMENT '地区名称',
  `region_keywords` text NOT NULL COMMENT '地区关键词，逗号分隔',
  `add_price_type` tinyint(1) NOT NULL DEFAULT '1' COMMENT '加价类型：1固定金额，2百分比',
  `add_price_value` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '加价数值',
  `min_price` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '最低价格限制',
  `max_price` decimal(10,2) NOT NULL DEFAULT '999999.99' COMMENT '最高价格限制',
  `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '状态：1启用，0禁用',
  `sort_order` int(11) NOT NULL DEFAULT '0' COMMENT '排序',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `idx_status_sort` (`status`,`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='地区加价规则表';

-- 创建地区加价计算日志表
CREATE TABLE IF NOT EXISTS `shua_region_price_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT COMMENT '主键ID',
  `order_id` varchar(50) NOT NULL COMMENT '订单号',
  `tid` int(11) NOT NULL COMMENT '商品ID',
  `tool_name` varchar(191) NOT NULL COMMENT '商品名称',
  `original_price` decimal(10,2) NOT NULL COMMENT '原价',
  `final_price` decimal(10,2) NOT NULL COMMENT '最终价格',
  `add_price_amount` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '加价金额',
  `region_id` int(11) DEFAULT NULL COMMENT '匹配的规则ID',
  `region_name` varchar(191) DEFAULT NULL COMMENT '地区名称',
  `add_price_type` tinyint(1) DEFAULT NULL COMMENT '加价类型',
  `add_price_value` decimal(10,2) DEFAULT NULL COMMENT '加价数值',
  `address` text COMMENT '收货地址',
  `user_ip` varchar(50) DEFAULT NULL COMMENT '用户IP',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  PRIMARY KEY (`id`),
  KEY `idx_order_id` (`order_id`),
  KEY `idx_create_time` (`create_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='地区加价计算日志表';

CREATE TABLE IF NOT EXISTS `shua_ip_blacklist` (
    `id` INT NOT NULL AUTO_INCREMENT COMMENT '主键ID',
    `ip_address` VARCHAR(45) NOT NULL COMMENT 'IP地址',
    `reason` TEXT COMMENT '封禁原因',
    `is_enabled` TINYINT(1) NOT NULL DEFAULT '1' COMMENT '是否启用（1=启用，0=禁用）',
    `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
    `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
    PRIMARY KEY (`id`),
    UNIQUE KEY `idx_ip` (`ip_address`),
    KEY `idx_enabled` (`is_enabled`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='IP黑名单表';

CREATE TABLE IF NOT EXISTS `shua_config_transfer` (
  `k` varchar(191) NOT NULL,
  `v` text,
  PRIMARY KEY (`k`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `shua_transfer` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `transfer_id` int(11) NOT NULL COMMENT '转账方用户ID',
  `receive_id` int(11) NOT NULL COMMENT '收款方用户ID',
  `transfer_user` varchar(50) NOT NULL COMMENT '转账方用户名',
  `receive_user` varchar(50) NOT NULL COMMENT '收款方用户名',
  `amount` decimal(10,2) NOT NULL COMMENT '转账金额',
  `fee` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '手续费',
  `memo` varchar(191) DEFAULT NULL COMMENT '转账备注',
  `addtime` datetime NOT NULL COMMENT '转账时间',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `idx_transfer_addtime` (`transfer_id`,`addtime`),
  KEY `idx_receive_addtime` (`receive_id`,`addtime`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `shua_config_transfer` (`k`, `v`) VALUES 
('transfer_enabled', '1'),
('transfer_rate', '2'),
('transfer_min', '1'),
('transfer_max', '500'),
('transfer_daily_limit', '2000')
ON DUPLICATE KEY UPDATE `v` = VALUES(`v`);

-- 创建秒杀商品表
CREATE TABLE IF NOT EXISTS `shua_seckillshop` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `tid` int(11) unsigned NOT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `value` int(11) unsigned NOT NULL DEFAULT 0,
  `num` int(11) unsigned NOT NULL DEFAULT 0,
  `count` int(11) unsigned NOT NULL DEFAULT 0,
  `sort` int(11) NOT NULL DEFAULT 10,
  `starttime` datetime NOT NULL,
  `endtime` datetime NOT NULL,
  `addtime` datetime DEFAULT NULL COMMENT '添加时间',
  `active` tinyint(1) NOT NULL DEFAULT '1' COMMENT '是否启用',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `idx_tid` (`tid`),
  KEY `idx_active_time` (`active`,`starttime`,`endtime`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='秒杀商品表';

-- 创建站点任务表
CREATE TABLE IF NOT EXISTS `shua_sitetask` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(191) NOT NULL,
  `task` tinyint(1) NOT NULL DEFAULT 0,
  `type` tinyint(1) NOT NULL DEFAULT 0,
  `tid` int(11) unsigned NOT NULL DEFAULT 0,
  `value` varchar(32) NOT NULL,
  `money` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '任务奖励金额',
  `quantity` int(11) NOT NULL,
  `desc` text,
  `sort` int(11) NOT NULL DEFAULT 10,
  `addtime` datetime DEFAULT NULL COMMENT '添加时间',
  `active` tinyint(1) NOT NULL DEFAULT '1' COMMENT '是否启用',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  PRIMARY KEY (`id`),
  KEY `idx_active_sort` (`active`,`sort`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='站点任务表';
-- 表的结构 `shua_sitetask_log`
CREATE TABLE IF NOT EXISTS `shua_sitetask_log` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `userid` int(11) unsigned NOT NULL,
  `taskid` int(11) unsigned NOT NULL,
  `taskname` varchar(255) NOT NULL,
  `money` varchar(32) NOT NULL,
  `addtime` datetime DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '0',
  `remark` text,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='站点任务记录表';


-- 易支付插件引擎

-- 支付插件表：记录 /plugins/ 下已安装的插件
CREATE TABLE IF NOT EXISTS `shua_pay_plugin` (
  `name` varchar(30) NOT NULL COMMENT '插件目录名',
  `showname` varchar(60) DEFAULT NULL COMMENT '插件显示名称',
  `author` varchar(30) DEFAULT NULL COMMENT '作者',
  `link` varchar(191) DEFAULT NULL COMMENT '作者链接',
  `types` varchar(191) DEFAULT NULL COMMENT '支持的支付方式',
  `addtime` datetime DEFAULT NULL COMMENT '安装时间',
  PRIMARY KEY (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='支付插件表';

-- 支付方式表
CREATE TABLE IF NOT EXISTS `shua_pay_type` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(20) NOT NULL COMMENT '调用值，如 alipay/wxpay/qqpay，需与支付文档一致',
  `showname` varchar(60) DEFAULT NULL COMMENT '显示名称',
  `device` tinyint(1) NOT NULL DEFAULT '0' COMMENT '0=PC+Mobile 1=PC 2=Mobile',
  `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '1开启 0关闭',
  `sort` int(11) NOT NULL DEFAULT '0' COMMENT '排序，越小越靠前',
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='支付方式表';

INSERT INTO `shua_pay_type` (`name`,`showname`,`device`,`status`,`sort`) VALUES
('alipay','支付宝',0,1,1),
('wxpay','微信支付',0,1,2),
('qqpay','QQ钱包',0,1,3),
('bank','云闪付',0,0,4),
('jdpay','京东支付',0,0,5),
('douyinpay','抖音支付',0,0,6),
('usdt_pay','USDT-TRC20',0,0,7)
ON DUPLICATE KEY UPDATE `showname`=VALUES(`showname`),`sort`=VALUES(`sort`);

-- 支付通道表
CREATE TABLE IF NOT EXISTS `shua_pay_channel` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `plugin` varchar(30) NOT NULL COMMENT '插件名',
  `name` varchar(60) DEFAULT NULL COMMENT '通道名称',
  `type` varchar(20) NOT NULL COMMENT '支付方式 alipay/wxpay/qqpay/bank/jdpay/douyinpay...',
  `scene` tinyint(1) NOT NULL DEFAULT '0' COMMENT '适用场景 0通用 1仅下单 2仅充值',
  `appurl` varchar(191) DEFAULT NULL COMMENT '接口地址',
  `appid` varchar(191) DEFAULT NULL COMMENT '商户ID/APPID',
  `appkey` text COMMENT '密钥（易支付V2为平台公钥，RSA密钥很长，必须TEXT）',
  `appsecret` text COMMENT '应用密钥（易支付V2为商户私钥，必须TEXT）',
  `appmchid` varchar(191) DEFAULT NULL COMMENT '商户号',
  `appswitch` tinyint(1) NOT NULL DEFAULT '0' COMMENT '开关（各插件自定义）',
  `config` text COMMENT '扩展参数JSON，按插件 $info["inputs"] 动态存储',
  `status` tinyint(1) NOT NULL DEFAULT '1' COMMENT '1启用 0停用',
  `weight` int(11) NOT NULL DEFAULT '10' COMMENT '权重，越大越优先',
  `minmoney` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '最小金额',
  `maxmoney` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT '最大金额 0不限',
  `addtime` datetime DEFAULT NULL COMMENT '添加时间',
  PRIMARY KEY (`id`),
  KEY `idx_type` (`type`),
  KEY `idx_scene` (`scene`),
  KEY `idx_plugin` (`plugin`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='支付通道表';

-- 支付回调地址前缀（伪静态没配好时的兜底，留空则自动用站点域名）
INSERT INTO `shua_config` (`k`, `v`) VALUES ('pay_localurl', '') ON DUPLICATE KEY UPDATE `v`='';

-- 内置示例插件
INSERT INTO `shua_pay_plugin` (`name`,`showname`,`author`,`link`,`types`,`addtime`) VALUES
('epay','彩虹易支付','彩虹','','alipay,qqpay,wxpay,bank,jdpay,douyinpay',NOW())
ON DUPLICATE KEY UPDATE `showname`=VALUES(`showname`);

-- 内置插件登记
INSERT INTO `shua_pay_plugin` (`name`,`showname`,`author`,`link`,`types`,`addtime`) VALUES
('usdt','USDT-TRC20 链上支付','小杰云商城','','usdt,usdt_pay',NOW())
ON DUPLICATE KEY UPDATE `showname`=VALUES(`showname`);

-- 自助退款开关
INSERT INTO `shua_config` (`k`, `v`) VALUES ('selfrefund', '0') ON DUPLICATE KEY UPDATE `v`=`v`;

-- 升级完成！

--  新增功能表（短信/邮件/AI/API/支付健康/审计/赞助/统计等）
DROP TABLE IF EXISTS `shua_admin_login_history`;
CREATE TABLE IF NOT EXISTS `shua_admin_login_history` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `admin_type` tinyint(4) NOT NULL DEFAULT '0',
  `admin_user` varchar(255) NOT NULL,
  `login_ip` varchar(50) NOT NULL,
  `login_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_admin` (`admin_type`,`admin_user`),
  KEY `idx_ip` (`login_ip`),
  KEY `idx_time` (`login_time`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4;

DROP TABLE IF EXISTS `shua_audit_log`;
CREATE TABLE IF NOT EXISTS `shua_audit_log` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `category` varchar(20) NOT NULL DEFAULT 'operation',
  `action` varchar(60) NOT NULL,
  `action_name` varchar(120) NOT NULL DEFAULT '',
  `operator` varchar(120) NOT NULL DEFAULT '',
  `operator_type` tinyint(4) NOT NULL DEFAULT '0',
  `detail` text,
  `ip` varchar(50) NOT NULL DEFAULT '',
  `result` tinyint(4) NOT NULL DEFAULT '1',
  `addtime` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_cat` (`category`),
  KEY `idx_action` (`action`),
  KEY `idx_time` (`addtime`),
  KEY `idx_op` (`operator_type`,`operator`)
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4;

DROP TABLE IF EXISTS `shua_coupon_codes`;
CREATE TABLE IF NOT EXISTS `shua_coupon_codes` (
  `kid` int(11) unsigned NOT NULL AUTO_INCREMENT COMMENT '券码ID',
  `zid` int(11) unsigned NOT NULL DEFAULT '1' COMMENT '所属站点 0=全站通用',
  `cid` int(11) unsigned NOT NULL DEFAULT '0' COMMENT '绑定的优惠券ID',
  `code` varchar(64) NOT NULL COMMENT '券码',
  `batch` varchar(32) DEFAULT NULL COMMENT '批次号',
  `status` tinyint(1) NOT NULL DEFAULT '0' COMMENT '0未使用 1已使用 2已停用',
  `userid` varchar(32) DEFAULT NULL COMMENT '使用者ID',
  `ucid` int(11) unsigned NOT NULL DEFAULT '0' COMMENT '兑换出的用户券ID',
  `used_time` datetime DEFAULT NULL COMMENT '使用时间',
  `add_time` datetime DEFAULT NULL COMMENT '生成时间',
  PRIMARY KEY (`kid`),
  UNIQUE KEY `uk_code` (`code`),
  KEY `idx_cid_status` (`cid`,`status`),
  KEY `idx_zid_cid` (`zid`,`cid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='优惠券券码表（卡密式，一码一用）';

DROP TABLE IF EXISTS `shua_domain_landing`;
CREATE TABLE IF NOT EXISTS `shua_domain_landing` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `old_domain` varchar(255) NOT NULL,
  `new_domain` varchar(255) NOT NULL,
  `addtime` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `old_domain` (`old_domain`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

DROP TABLE IF EXISTS `shua_local_images`;
CREATE TABLE IF NOT EXISTS `shua_local_images` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `filename` varchar(191) NOT NULL,
  `original_name` varchar(191) NOT NULL DEFAULT '',
  `category` varchar(40) NOT NULL DEFAULT 'general',
  `filesize` int(11) NOT NULL DEFAULT '0',
  `mime` varchar(60) NOT NULL DEFAULT '',
  `admin_user` varchar(120) NOT NULL DEFAULT '',
  `addtime` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_cat` (`category`),
  KEY `idx_name` (`filename`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

DROP TABLE IF EXISTS `shua_local_update_config`;
CREATE TABLE IF NOT EXISTS `shua_local_update_config` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `current_ver` varchar(50) NOT NULL DEFAULT '1.0.11-stable2',
  `auto_upgrade` tinyint(1) NOT NULL DEFAULT '1' COMMENT '0=关闭 1=开启（仅常规版本）',
  `subscribe_channel` varchar(200) NOT NULL DEFAULT 'preview,beta,rc,stable' COMMENT '订阅通道，逗号分隔',
  `last_check_time` int(11) NOT NULL DEFAULT '0',
  `version_list` text COMMENT '待更新版本列表JSON',
  `backup_keep_num` int(11) NOT NULL DEFAULT '3' COMMENT '备份保留数量',
  `last_direct_pkg_id` int(11) NOT NULL DEFAULT '0' COMMENT '上次处理的定向包ID',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4;

DROP TABLE IF EXISTS `shua_local_update_log`;
CREATE TABLE IF NOT EXISTS `shua_local_update_log` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `package_type` tinyint(1) NOT NULL DEFAULT '0' COMMENT '0=常规 1=定向',
  `version_label` varchar(100) NOT NULL,
  `old_ver` varchar(50) NOT NULL,
  `new_ver` varchar(50) NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '0',
  `msg` text,
  `addtime` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

DROP TABLE IF EXISTS `shua_pay_alert_log`;
CREATE TABLE IF NOT EXISTS `shua_pay_alert_log` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `channel_id` int(11) NOT NULL DEFAULT '0',
  `alert_type` varchar(20) NOT NULL DEFAULT 'down',
  `receiver` varchar(120) NOT NULL DEFAULT '',
  `status` tinyint(4) NOT NULL DEFAULT '1',
  `error_msg` varchar(255) NOT NULL DEFAULT '',
  `addtime` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_channel` (`channel_id`),
  KEY `idx_time` (`addtime`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4;

DROP TABLE IF EXISTS `shua_pay_health`;
CREATE TABLE IF NOT EXISTS `shua_pay_health` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `channel_id` int(11) NOT NULL DEFAULT '0',
  `plugin` varchar(30) NOT NULL DEFAULT '',
  `channel_name` varchar(120) NOT NULL DEFAULT '',
  `type` varchar(30) NOT NULL DEFAULT '',
  `check_url` varchar(255) NOT NULL DEFAULT '',
  `status` tinyint(4) NOT NULL DEFAULT '1',
  `http_code` int(11) NOT NULL DEFAULT '0',
  `latency` int(11) NOT NULL DEFAULT '0',
  `error_msg` varchar(255) NOT NULL DEFAULT '',
  `addtime` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_channel` (`channel_id`),
  KEY `idx_time` (`addtime`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=31 DEFAULT CHARSET=utf8mb4;

DROP TABLE IF EXISTS `shua_sms_channel`;
CREATE TABLE IF NOT EXISTS `shua_sms_channel` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(64) NOT NULL DEFAULT '' COMMENT '通道名称',
  `plugin` varchar(64) NOT NULL DEFAULT '' COMMENT '短信插件目录名',
  `config` text COMMENT '插件配置(JSON)',
  `enabled` tinyint(1) NOT NULL DEFAULT '0' COMMENT '是否启用 1是',
  `weight` int(11) NOT NULL DEFAULT '1' COMMENT '权重',
  `addtime` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `plugin` (`plugin`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4;

DROP TABLE IF EXISTS `shua_sms_log`;
CREATE TABLE IF NOT EXISTS `shua_sms_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `phone` varchar(32) NOT NULL DEFAULT '' COMMENT '接收手机号',
  `scene` varchar(32) NOT NULL DEFAULT '' COMMENT '业务场景',
  `plugin` varchar(64) NOT NULL DEFAULT '' COMMENT '使用的插件',
  `channel_id` int(11) NOT NULL DEFAULT '0' COMMENT '通道ID',
  `template` varchar(128) NOT NULL DEFAULT '' COMMENT '模板ID/文案',
  `params` text COMMENT '模板参数(JSON)',
  `content` text COMMENT '实际发送内容',
  `result` tinyint(1) NOT NULL DEFAULT '0' COMMENT '1成功 0失败',
  `err` varchar(500) NOT NULL DEFAULT '' COMMENT '错误/返回说明',
  `ip` varchar(50) NOT NULL DEFAULT '',
  `addtime` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `scene` (`scene`),
  KEY `phone` (`phone`),
  KEY `addtime` (`addtime`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4;

DROP TABLE IF EXISTS `shua_sms_template`;
CREATE TABLE IF NOT EXISTS `shua_sms_template` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `scene` varchar(64) NOT NULL DEFAULT '' COMMENT '场景',
  `title` varchar(64) NOT NULL DEFAULT '' COMMENT '模板名称',
  `content` text COMMENT '短信文案(支持变量占位)',
  `template_id` varchar(128) NOT NULL DEFAULT '' COMMENT '平台模板ID(阿里云/腾讯云)',
  `status` tinyint(1) NOT NULL DEFAULT '1',
  `addtime` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `scene` (`scene`)
) ENGINE=InnoDB AUTO_INCREMENT=64 DEFAULT CHARSET=utf8mb4;

DROP TABLE IF EXISTS `shua_sponsor_cache`;
CREATE TABLE IF NOT EXISTS `shua_sponsor_cache` (
  `ckey` varchar(64) NOT NULL,
  `cvalue` mediumtext,
  `updatetime` datetime DEFAULT NULL,
  PRIMARY KEY (`ckey`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

DROP TABLE IF EXISTS `shua_sponsor_donor`;
CREATE TABLE IF NOT EXISTS `shua_sponsor_donor` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `remote_id` varchar(64) NOT NULL DEFAULT '',
  `name` varchar(64) NOT NULL DEFAULT '',
  `avatar` varchar(255) NOT NULL DEFAULT '',
  `item` varchar(128) NOT NULL DEFAULT '',
  `amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `pay_type` varchar(32) NOT NULL DEFAULT '',
  `message` varchar(255) NOT NULL DEFAULT '',
  `url` varchar(255) NOT NULL DEFAULT '',
  `donate_time` datetime DEFAULT NULL,
  `addtime` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `remote_id` (`remote_id`),
  KEY `amount` (`amount`),
  KEY `donate_time` (`donate_time`)
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4;

DROP TABLE IF EXISTS `shua_sponsor_tier`;
CREATE TABLE IF NOT EXISTS `shua_sponsor_tier` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `remote_id` varchar(64) NOT NULL DEFAULT '',
  `name` varchar(128) NOT NULL DEFAULT '',
  `amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `intro` varchar(255) NOT NULL DEFAULT '',
  `icon` varchar(64) NOT NULL DEFAULT '',
  `pay_type` varchar(64) NOT NULL DEFAULT '',
  `sort_order` int(11) NOT NULL DEFAULT '0',
  `active` tinyint(1) NOT NULL DEFAULT '1',
  `updatetime` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `remote_id` (`remote_id`),
  KEY `sort_order` (`sort_order`)
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4;

DROP TABLE IF EXISTS `shua_visit_ips`;
CREATE TABLE IF NOT EXISTS `shua_visit_ips` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `date` date NOT NULL,
  `ip` varchar(45) NOT NULL,
  `url` varchar(255) DEFAULT '-',
  `user_agent` text,
  `region` varchar(100) DEFAULT '未知地区',
  `visits` int(11) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_ip_date` (`date`,`ip`)
) ENGINE=InnoDB AUTO_INCREMENT=26 DEFAULT CHARSET=utf8mb4;

DROP TABLE IF EXISTS `shua_visit_statistics`;
CREATE TABLE IF NOT EXISTS `shua_visit_statistics` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `date` date NOT NULL,
  `visits` int(11) NOT NULL DEFAULT '0',
  `ip_count` int(11) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `date` (`date`)
) ENGINE=InnoDB AUTO_INCREMENT=70 DEFAULT CHARSET=utf8mb4;

--  通知中心默认配置 
INSERT IGNORE INTO `shua_config` (`k`,`v`) VALUES
('notify_enable','1'),
('sms_enable','1'),
('sms_login_open','0'),
('sms_reg_open','0'),
('sms_code_interval','60'),
('sms_code_expire','300'),
('sms_code_day_limit','10'),
('mail_cloud','0'),
('mail_port','465'),
('email_reg_open','1'),
('email_login_open','0'),
('message_type','0'),
('message_buy','1'),
('message_duijie','1'),
('message_workorder','1');

--  26 个短信场景模板（含登录安全提醒/admin_new_order/供货商全套；INSERT IGNORE 幂等）
INSERT IGNORE INTO `shua_sms_template` VALUES (40,'code','验证码','您的验证码为{code}。尊敬的客户，以上验证码5分钟内有效，请注意保密，切勿告知他人。','',1,'2026-12-06 16:14:23');
INSERT IGNORE INTO `shua_sms_template` VALUES (43,'client_change_password','客户更改密码','您的密码被改为：{client_password}，请注意账户安全！','',1,'2026-12-06 16:14:23');
INSERT IGNORE INTO `shua_sms_template` VALUES (44,'order_create','订单创建','您已下单，订单：{order_id}（订单号），请及时支付！','',1,'2026-12-06 16:14:23');
INSERT IGNORE INTO `shua_sms_template` VALUES (45,'order_overdue','订单未付款通知','您的订单：{order_id}（订单号）尚未支付，金额{order_amount}，请及时支付！','',1,'2026-12-06 16:14:23');
INSERT IGNORE INTO `shua_sms_template` VALUES (48,'order_recharge','充值成功通知','充值成功，本次充值金额为：{order_amount}元！','',1,'2026-12-06 16:14:23');
INSERT IGNORE INTO `shua_sms_template` VALUES (51,'submit_ticket','提交工单','您好，我们已经收到您提交的工单：{subject}。团队将火速处理您的问题，请耐心等待！','',1,'2026-12-06 16:14:23');
INSERT IGNORE INTO `shua_sms_template` VALUES (52,'ticket_reply','工单回复','您提交的工单{subject}有新的回复，请注意查收！','',1,'2026-12-06 16:14:23');
INSERT IGNORE INTO `shua_sms_template` VALUES (53,'send_code','发送验证码','您的验证码{code}，该验证码5分钟内有效,请勿泄漏于他人。','',1,'2026-12-06 16:14:23');
INSERT IGNORE INTO `shua_sms_template` VALUES (54,'login_sms_remind','登录短信提醒','您好，您的账号在{time}时间登录。如您未曾尝试登录，请立即更改登录密码，以防账号被盗。','',1,'2026-12-06 16:14:23');
INSERT IGNORE INTO `shua_sms_template` VALUES (55,'order_refund','订单退款','您好，您的订单{order_id}，金额{order_total_fee}已退款，请及时关注！','',1,'2026-12-06 16:14:23');
INSERT IGNORE INTO `shua_sms_template` VALUES (59,'registration_success','注册成功','您已成功注册账号，感谢您的使用。请完善账号个人信息并妥善保管，切勿向他人透漏登录密码！','',1,'2026-12-06 16:14:23');
INSERT IGNORE INTO `shua_sms_template` VALUES (62,'realname_pass_remind','实名认证通过提醒（用户）','{username}，您提交的实名认证审核已通过！您可以登录平台查看审核结果。','',1,'2026-12-06 16:14:23');
INSERT IGNORE INTO `shua_sms_template` VALUES (63,'binding_remind','账号绑定提示（用户）','尊敬的{username}，您好，您的账号已成功绑定，如非您本人操作，请立即更改登录密码，以防账号被盗。','',1,'2026-12-06 16:14:23');
INSERT IGNORE INTO `shua_sms_template` VALUES (64,'invite_reward','邀请奖励','【{sitename}】恭喜！您邀请的好友已完成注册，奖励已发放到您的账户，请注意查收。','',1,'2026-12-09 22:32:53');
INSERT IGNORE INTO `shua_sms_template` VALUES (65,'login_alert','异常登录提醒','【{sitename}】安全提醒：您的账号于{time}在异地或新设备登录（IP：{ip}）。如非本人操作，请立即修改密码。','',1,'2026-12-09 22:32:53');
INSERT IGNORE INTO `shua_sms_template` VALUES (66,'daily_report','运营日报','【{sitename}】运营日报（{date}）：今日新增订单{order_count}笔，销售额{money}元，新增用户{user_count}人。','',1,'2026-12-09 22:32:53');
INSERT IGNORE INTO `shua_sms_template` VALUES (69,'admin_new_order','新订单提醒(管理员)','【{sitename}】新订单提醒：订单号{order_id}，商品{product_name}，数量{num}，金额{money}元，下单账号{account}，支付方式{paytype}，状态{status}。请登录后台及时处理。','',1,'2026-12-13 00:32:33');
INSERT IGNORE INTO `shua_sms_template` VALUES (70,'sup_register','供货商注册成功','【{sitename}】供货商{supplier}注册成功，您的入驻申请已提交，请等待审核。','',1,'2026-12-13 14:13:44');
INSERT IGNORE INTO `shua_sms_template` VALUES (71,'sup_login','供货商登录提醒','【{sitename}】安全提醒：供货商账号{supplier}于{time}登录（IP：{ip}）。如非本人操作请立即修改密码。','',1,'2026-12-13 14:13:44');
INSERT IGNORE INTO `shua_sms_template` VALUES (72,'sup_bond','供货商保证金变动','【{sitename}】供货商{supplier}保证金变动：{content}，当前保证金{bond}元。','',1,'2026-12-13 14:13:44');
INSERT IGNORE INTO `shua_sms_template` VALUES (73,'sup_tixian','供货商提现审核结果','【{sitename}】供货商{supplier}提现申请{money}元处理结果：{status}。','',1,'2026-12-13 14:13:44');
INSERT IGNORE INTO `shua_sms_template` VALUES (74,'sup_goods_audit','供货商商品审核结果','【{sitename}】您的商品「{goodsname}」审核{status}，请登录供货商中心查看。','',1,'2026-12-13 14:13:44');
INSERT IGNORE INTO `shua_sms_template` VALUES (75,'sup_order','供货商新订单','【{sitename}】供货商{supplier}有新订单：{order_id}，商品{product_name}，金额{money}元。','',1,'2026-12-13 14:13:44');
INSERT IGNORE INTO `shua_sms_template` VALUES (76,'sup_recharge','供货商充值到账','【{sitename}】供货商{supplier}充值{money}元已到账，当前余额{balance}元。','',1,'2026-12-13 14:13:44');
INSERT IGNORE INTO `shua_sms_template` VALUES (77,'sup_withdraw_apply','供货商提现申请','【{sitename}】供货商{supplier}提交提现申请{money}元，请登录后台及时处理。','',1,'2026-12-13 14:13:44');
INSERT IGNORE INTO `shua_sms_template` VALUES (78,'sup_stock_warn','供货商库存预警','【{sitename}】供货商{supplier}库存预警：{goodsname}，请及时登录供货商中心补货。','',1,'2026-12-13 14:13:44');


DROP TABLE IF EXISTS `shua_msg_template`;
CREATE TABLE IF NOT EXISTS `shua_msg_template` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(64) NOT NULL COMMENT '模板名称',
  `scene` varchar(64) NOT NULL COMMENT '场景标识',
  `title` varchar(191) NOT NULL COMMENT '站内信标题(支持变量)',
  `content` text NOT NULL COMMENT '站内信内容(支持变量)',
  `status` tinyint(1) NOT NULL DEFAULT '1',
  `addtime` datetime DEFAULT NULL,
  `edittime` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_scene` (`scene`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='站内信模板表';
INSERT IGNORE INTO `shua_msg_template` VALUES (1,'系统通知','system','【{sitename}】系统通知','{content}',1,'2026-12-09 22:32:53','2026-12-09 22:32:53');
INSERT IGNORE INTO `shua_msg_template` VALUES (2,'充值成功','recharge','充值成功通知','您已成功充值 {money} 元，感谢您的支持。',1,'2026-12-09 22:32:53','2026-12-09 22:32:53');
INSERT IGNORE INTO `shua_msg_template` VALUES (3,'退款成功','refund','退款成功通知','订单 {orderid} 退款 {money} 元已到账。',1,'2026-12-09 22:32:53','2026-12-09 22:32:53');
INSERT IGNORE INTO `shua_msg_template` VALUES (4,'发卡通知','faka','卡密发货通知','您的订单 {orderid} 已发货，请注意查收。',1,'2026-12-09 22:32:53','2026-12-09 22:32:53');
INSERT IGNORE INTO `shua_msg_template` VALUES (5,'实名通过','realname','实名认证通过','您的实名认证已审核通过。',1,'2026-12-09 22:32:53','2026-12-09 22:32:53');
INSERT IGNORE INTO `shua_msg_template` VALUES (6,'工单关闭','workorder_close','工单处理完成','您的工单 {title} 已处理完成，请注意查看。',1,'2026-12-09 22:32:53','2026-12-09 22:32:53');


-- 新增场景三通道开关（默认关闭）
INSERT IGNORE INTO `shua_config` (`k`,`v`) VALUES
('notify_recharge_sms','0'),('notify_recharge_mail','0'),('notify_recharge_msg','0'),
('notify_refund_sms','1'),('notify_refund_mail','1'),('notify_refund_msg','1'),
('notify_realname_sms','0'),('notify_realname_mail','0'),('notify_realname_msg','0'),
('notify_order_overdue_sms','0'),('notify_order_overdue_mail','0'),('notify_order_overdue_msg','0'),
('notify_invite_reward_sms','0'),('notify_invite_reward_mail','0'),('notify_invite_reward_msg','0'),
('notify_balance_change_sms','0'),('notify_balance_change_mail','0'),('notify_balance_change_msg','0'),
('notify_password_change_sms','0'),('notify_password_change_mail','0'),('notify_password_change_msg','0'),
('notify_login_alert_sms','0'),('notify_login_alert_mail','0'),('notify_login_alert_msg','0'),
('notify_workorder_close_sms','0'),('notify_workorder_close_mail','0'),('notify_workorder_close_msg','0'),
('notify_stock_alert_sms','0'),('notify_stock_alert_mail','0'),('notify_stock_alert_msg','0'),
('notify_daily_report_sms','0'),('notify_daily_report_mail','0'),('notify_daily_report_msg','0'),
('message_wechat','0'),('mail_track_open','0');

