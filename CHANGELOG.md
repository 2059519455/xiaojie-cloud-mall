# 更新日志（CHANGELOG）

> 与程序包内 `更新日志.md` 一致，按版本倒序排列；每项标注性质（新增 / 修复 / 优化 / 重构 / 删除 / 安全 / 配置）与落点文件。版本号与仓库 Git Tag 对应。


## V1.0.11stable3


版本：`1.0.11-stable2` → `1.0.11-stable3`
性质：安全加固型大版本 + 新后台子系统 + 全站代码重构 ｜ 数据库：是（3 字段 + 1 索引）｜ 规模：文件 1591 → 2104（新增 563，其中有效 97、运行时垃圾 466；修改 308；删除 50）；更新包覆盖 404 个文件，`config.php` 排除
主线：CSRF/TLS/SQL 参数化三面加固，落地站长联动与安全中心，并把邮件、资金、CDN、并发抢单全部抽成公共类库。

### 支付与资金
- **[修复] 退款事务与超额退款**：退款纳入事务并原子抢占订单状态（仅 status 0/3 推进 4），失败整体回滚，新增金额不得超过订单金额校验；补单与回调共用发货锁、status=0 原子占位；落点：`admin/ajax_order.php` `[并发]`
- **[修复] 加款卡事务**：「抢占 + 加款 + 返利」并入同一事务，任一步失败整笔回滚；落点：`user/ajax_user.php` `[并发]`
- **[重构] 资金层抽出 MoneyService**：由散落实现改为公共类；落点：`includes/lib/MoneyService.php`、`includes/function.php`
- **[配置] 资金层迁移**：`includes/function.php` 直接实现 → `\lib\MoneyService`；落点：`includes/function.php`

### 订单·商品·卡密
- **[修复] 卡密并发重复分配**：改 `UPDATE ... WHERE kid=:kid AND orderid=0` 原子抢占 + `execRows()` 判断影响行数，抢到才发；`LIMIT` 改 `max(1,intval(...))` 并绑定 tid；落点：`includes/core.func.php` `do_goods()` / `processOrder()` `[并发]`
- **[修复] 抽奖并发双扣**：注册 shutdown 释放 gift 锁；落点：`ajax.php` `[并发]`
- **[新增] PdoHelper 影响行数能力**：新增 `execRows()` 与 `inTransaction()`，`fixLimit()` 修正 MySQL 不接受 LIMIT 命名占位符字符串；落点：`includes/lib/PdoHelper.php` `[并发]`
- **[新增] 通用工具补齐**：`clear_cached_count()` 与 `page()` 通用分页；落点：`includes/function.php`
- **[修复] orderbuy_fail 签名补参**：补 `$orderid` 参数并同步消息层；落点：`includes/lib/MessageSend.php`
- **[修复] 发卡邮件去重**：主流程设 `$GLOBALS['faka_notified_'.$orderid]`，`MessageSend::orderbuy` 跳过重复发；收件邮箱优先 `shua_site.email`，游客回退下单输入邮箱；落点：`includes/lib/MessageSend.php`
- **[修复] 邀请奖励收货账号**：改取 `$invite_row['qq']`（原按 `invitelog[nid]` 反查不存在字段），`status=1` 更新条件由日志 id 改 iid；落点：`includes/core.func.php`

### 供货商与对接
- **[新增] 供货商举报前台**：表单、证据图上传、QQ 查进度、10 分钟防刷、行为/图形验证码降级；落点：`sup/report.php`、`sup/core/Report.php`
- **[新增] 后台举报字段补齐**：增加 QQ、联系方式、举报奖励标记；落点：`admin/supreport.php`、`shua_supplier_report`
- **[新增] 供货商库存预警间隔**：`warnInterval()` / `setWarnInterval()`（0/60/180/360/720/1440/10080 分钟）；落点：`sup/core/Enhanced.php`
- **[新增] 供货商注册成功站内信**：`type=5` + `touid=sid` 定向私信，与用户中心 type 0-4 隔离；落点：`sup/ajax.php`
- **[修复] 供货商模板变量**：补齐 `supplier`，修复库存预警邮件 `{supplier}` 不替换；落点：`sup/core/Enhanced.php`

### 用户·分站·域名
- **[新增] 用户中心菜单按需显示**：无启用任务、无券/领券规则、无 API 内容时隐藏入口；落点：`user/head.php`
- **[删除] 用户转账页面**：移除 `user/transfer.php`；落点：`user/transfer.php`

### 客服与工单
- **[新增] 工单验证码场景**：「工单验证」开关 + 极验/顶象/VAPTCHA，未开启回落图形验证码；落点：`user/workorder.php`、`user/workorder2.php`
- **[新增] 客服会话前台改道**：后台移除 `create_chat_session` 免管理员白名单，前台改走 `user/ajax_chat.php`；落点：`admin/ajax.php`、`user/ajax_chat.php` `[安全]`

### 通知·邮件·短信
- **[新增] 邮件模板扩充**：83 个 `includes/emailhtml/{主题}/{场景}/index.html`，覆盖 21 类场景（daily_report、invite_reward、login_alert、password_change、payalert、payrecover、realname、recharge、refund、register_success、reset、sup_bond、sup_goods_audit、sup_login、sup_order、sup_recharge、sup_register、sup_stock_warn、sup_tixian、sup_withdraw_apply、workorder_feedback），主题 dark/gray/green/orange 各 20、default 3；落点：`includes/emailhtml/`
- **[新增] 通知场景扩充**：`register_success`、`workorder_feedback` 写入场景表与映射；`msgChannelLocked()` 限定验证码类与管理员类场景不可改投用户站内信；落点：`NotifyCenter::scenes()`、`includes/mail_scene_map.php`
- **[修复] 邮件占位符兜底**：`{content}` 提供场景默认文案（含 `workorder_close`），kami 为空兼容新旧两套模板结构；落点：`includes/lib/MailSystem.php`
- **[修复] 邮件验证码通道**：跟随通知开关（`notify_enable` / `notify_<scene>_mail`），与 `SmsCode` 对称；落点：通知配置 `[配置]`
- **[重构] 邮件管理领域拆分**：`admin/ajax.php` 删约 355 行邮件管理代码，改由控制器委托 `mailNotifySave`、`mailTemplateSaveAll`、`getHtmlTemplateVars`、`getHtmlTemplate`、`mailTemplateSave`、`mailTemplateDefault`、`mailTemplateDel`、`mailSecurity*` 等 act；邮件日志支持 scene 筛选、上限 20000 行；落点：`admin/controllers/MailController.php`、`admin/ajax.php`
- **[优化] 邮件主题统一**：73 个既有模板换统一响应式主题；落点：`includes/emailhtml/`

### 营销·任务·优惠券
- **[新增] 站点任务条件检测**：`sitetask_check_condition()` 支持 6 类任务（指定商品订单数、充值金额、订单数、销售金额、邀新开户、连续签到），今日/累计两周期；`user/sitetask.php` 支持人工审核与自动发放（事务原子）；落点：`includes/core.func.php`、`user/sitetask.php` `[并发]`
- **[新增] 自动发券场景扩充**：首次充值、抽奖商品、下单完成、推广链接；`Coupon` 补齐最低金额/邀请人数条件；落点：`includes/lib/Coupon.php`
- **[修复] 优惠券重复核销**：核销带 `status=UNUSED` + `execRows()`，退款退回带 `status=USED` 保证幂等；落点：`includes/lib/Coupon.php` `[并发]`

### 后台管理与审计
- **[新增] 站长联动体系（对外联动）**：`admin/hub.php` 五标签页（附加配置、货源/支付展示、站长聊天室、营业额双榜、模板市场）、`hub_ajax.php` 后端、`HubClient.php`（归属权验证、`collectAndReport()` 营业额上报）、`hub_sql.php`（根目录对外入口，HMAC-SHA256 签名 + 时间戳 + nonce 防重放下发 SQL，自建 `pre_hub_sql_nonce`，结果集上限 20000 行）、`cron_hub.php`（每日 23:55 上报计划任务，`cache/hub_cron.lock` 文件锁）；配置写入 `pre_config.hub_config`，门户密码不落库；落点：`admin/hub.php`、`admin/hub_ajax.php`、`admin/includes/HubClient.php`、`hub_sql.php`、`cron_hub.php`、`admin/head.php`、`pre_config.hub_config`
- **[新增] 后台自动操作审计埋点**：`auditAuto()`，覆盖订单状态变更/补单/退款/删除支付记录；落点：`includes/lib/OptimizeHelper.php`、`admin/ajax_order.php`
- **[新增] 后台首页安全检查清单与更新检查状态配色**；落点：`admin/index.php`
- **[优化] 后台导航**：新增安全中心、站长联动及子入口；安全项拼音索引（aqzx / aqsj / czydlsj / yggl / iphmd）；落点：`admin/head.php`

### 在线更新与远程执行
- **[新增] 在线更新执行入口**：根目录新增独立入口文件，仅放行白名单操作 `ping`、`save_config`、`progress`、`start`、`backups`、`rollback`；采用 hex `payload` 封装 + `station_secret` HMAC-SHA256 签名（覆盖方法、路径、时间戳、nonce 与原始请求体 MD5）+ 时间戳 ±300s + `pre_hub_sql_nonce` 唯一键防重放；`start` 下载地址强制限定官方中心域名白名单并做包 MD5 校验；落点：`hub_update.php`
- **[新增] 后台异步 CLI 执行器**：接收 `start` 后立即返回任务已受理，通过后台进程方式拉起独立 CLI 执行升级，兼容 `exec`、`proc_open`、`popen`、`shell_exec` 多种调用环境；执行结果与最终状态写入结果文件与进度文件；落点：`includes/hub_update_cli.php`、`hub_update.php`
- **[新增] 官方同源升级引擎**：完整复刻商城原生 `doUpgrade` 流程——升级前打包 `source.zip` 源码备份与 `database.sql` 数据库备份（优先 `mysqldump`，未开启 `exec` 或导出为空时自动使用纯 PHP 导出）并按保留数清理旧备份；下载携带 `X-Update-Token` 请求头并校验 MD5；解压覆盖排除 `config.php`、`includes/db.config.php`、`includes/db.config.sample.php`、`.env` 与 `temp/`、`cache/`、`uploads/`、`assets/uploads/`、`runtime/` 目录；落点：`includes/hub_update_engine.php`
- **[修复] 跨版本 SQL 执行与事务兼容**：SQL 逐条剥离注释后执行并显式判断 `$DB->query` 返回值，执行失败立即抛出异常中止升级；拦截 `DROP DATABASE` 高危语句；对 PHP 8 下 DDL 隐式提交导致的 `beginTransaction/commit/rollBack` 异常全部做兼容捕获；落点：`includes/hub_update_engine.php`
- **[新增] 跨版本连升与失败自动回滚**：支持按 `packages` 包链顺序连续升级多个版本并实时汇总进度；每个版本升级成功后清理缓存、写本地更新日志并向中心 `report_result.php` 上报结果；任一环节抛出异常时自动调用 `restoreBackup` 回滚——源码从备份 ZIP 解压覆盖，数据库优先用 `mysql` 命令导入、失败自动回退纯 PHP 多语句恢复（自动剥离注释、整段执行失败再逐句执行）；落点：`includes/hub_update_engine.php`
- **[优化] 进度跟踪、备份回滚查询与配置写入**：升级进度实时写入任务 JSON，任务结束强制写入 `done=1` 最终状态（含成功/失败标记），供中心轮询准确收尾；`backups` 返回最近 10 个可用备份的时间与体积，`rollback` 支持按备份 ID 指定恢复；`save_config` 支持远程修改订阅通道、自动升级与备份保留数；本地配置表自动兼容补齐 `version_list`、`backup_keep_num`（默认 3）、`last_direct_pkg_id` 字段；落点：`hub_update.php`、`includes/hub_update_engine.php`

### 安全与防护
- **[新增] 安全中心**：6 项开关、防护评分、状态联动；`csrf_guard` / `csrf_inject` / `xss_filter` / `tls_verify` / `referer_check` / `upload_check` 默认全开；落点：`admin/security.php`、`admin/security_tools.php`、`includes/security_config.php` `[安全][配置]`
- **[重构] 公共类库分层**：落点：`includes/lib/CsrfGuard.php`、`InputFilter.php` + `inputfilter_rules.php`、`MoneyService.php`、`TemplateRoute.php`、`admin/controllers/MailController.php`
- **[安全] CSRF 体系**：`includes/common.php` 定义 `SEC_XSS_ON` / `SEC_TLS_ON` / `SEC_REFERER_ON` / `SEC_UPLOAD_ON`，独立脚本 `defined()` 回落安全默认；全局 POST 守卫仅覆盖 `user/`、`admin/` 普通页面，豁免 ajax/api/ai/callback/includes/带 act/带 X-Requested-With 接口；输出缓冲注入 `csrf_token` 与 `window.CSRF_TOKEN`；`ajax.php` 携带即校验、未携带回落 Referer；落点：`includes/common.php`、`admin/head.php`、`assets/js/main.js`、`ajax.php`
- **[安全] 输入/输出过滤**：移除 `360safe/360webscan.php` 与 `xss.php`，统一 `\lib\InputFilter::run()`；`includes/function.php` 新增 `h()`（`htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`）；落点：`includes/function.php`、`includes/lib/InputFilter.php`
- **[安全] Referer 同源与推广参数注入**：`includes/ajax.func.php` Referer 同源校验受开关控制、修复 `$_GET['i']` 推广参数拼 SQL 注入、验证码随机数改密码学安全随机；落点：`includes/ajax.func.php`
- **[安全] TLS 证书校验**：约 50 个文件（41 个纯两行机械替换，plugins 占 21）把 `CURLOPT_SSL_VERIFYPEER/VERIFYHOST` 的 false 改为受 `SEC_TLS_ON` 控制的 true / 2；落点：`includes/auth.php`、`includes/function.php`、`includes/lib/OptimizeHelper.php`、`admin/update_api.php`、支付与对接插件
- **[安全] CC 防护 token 可伪造**：`cc_defender()` 由 `md5(IP+日期)` 前 32 位校验改为 `$_SESSION` 内 `random_bytes(24)` 生成 + `hash_equals` 全量比对；落点：CC 防护实现
- **[安全] 安装器锁定**：`install/index.php` 检测 `install/install.lock` 后除 step1 外全步骤阻断；`SYS_KEY` 由安装 SQL 写死改为安装时随机生成写入 `pre_config`；落点：`install/index.php`、`pre_config` `[配置]`
- **[安全] 会话目录隔离**：`session.save_path` 指向 `other/session_data`（0700 自动创建），避免同机其他站点清理共享 `/tmp` 误删会话；落点：`includes/common.php` `[配置]`
- **[安全] 上传校验**：新增 `upload_check` 开关与图片格式/真伪校验；落点：`includes/security_config.php`
- **[安全] SQL 参数化改造**：61 个文件约 966 处字面量拼接改 `:__csN` 命名占位符绑定，覆盖 admin 17、template 18、user 16、sup 5、includes 2 及 `ajax.php` / `cron.php` / `newApi.php`；`newAjax.php` / `newApi.php` 的 `LIMIT :off,:lim`、`LIKE :kw`、用户/订单查询全参数化；`admin/payorder-table.php` 保持 type/column 白名单 + 参数化；落点：全站 61 个文件 `[安全][重构]`
- **[删除] 旧 CC 防护页**：`admin/cc_protect.php`，由 `admin/security.php` 承接；落点：`admin/cc_protect.php`

### 模板·前端·静态资源
- **[重构] CDN 路由收敛**：`user/head.php` 等映射收敛到 `\lib\TemplateRoute`，URL 不变；落点：`includes/lib/TemplateRoute.php`、`user/head.php`
- **[优化] CSRF 前端适配**：`admin/head.php`、`assets/js/main.js` 加 jQuery 全局 `$.ajaxPrefilter`，老页面无需逐个改表单；落点：`admin/head.php`、`assets/js/main.js`
- **[优化] 注释与风格**：`config.php` 块注释改行注释（仅注释变化，更新包排除）；落点：`config.php`
- **[优化] 模板与静态资源适配**：44 个 template 文件、3 个 assets 文件改动（参数化、CSRF 注入、版本号、XSS 转义适配）；落点：`template/`、`assets/`
- **[删除] 模板遗留脚本**：`assets/Agod/woodyapp.js`；落点：`assets/Agod/woodyapp.js`

### 安装·升级·运行时·包体
- **[配置] 会话目录**：共享 `/tmp` → `other/session_data`（0700）；落点：`includes/common.php`
- **[配置] 输入过滤**：`360safe/360webscan.php` + `xss.php` → `\lib\InputFilter`；落点：`includes/lib/InputFilter.php`
- **[配置] CDN 映射**：各页面分散 → `\lib\TemplateRoute`；落点：`includes/lib/TemplateRoute.php`
- **[配置] 安全开关**：无 → `includes/security_config.php` 6 项默认全开；落点：`includes/security_config.php`

---

## V1.0.11stable2

版本：`1.0.11-stable2`
性质：功能扩充型大版本（通知/短信/邮件/审计/供货商体系重写）｜ 数据库：是（安装流程整合、模板与配置初始数据）｜ 规模：全站注释风格规范化涉及 371 个 PHP、60 个 JS、55 个 CSS
主线：把通知、短信、邮件、审计、供货商五大体系各自重写成可集中配置的分层结构，并整合安装流程一次写入初始数据。

### 通知·邮件·短信
- **[新增] 统一通知中心**：短信/邮件/站内信三通道集中配置，按场景定义默认通道与收件人类型，支持 AJAX 异步保存与批量通知；落点：`admin/notify.php`、`includes/lib/NotifyCenter.php`、`admin/notify_batch.php`
- **[新增] 消息通知中心**：聚合站内通知、支付告警、审计异常三类消息；落点：`admin/notifications.php`
- **[新增] 用户通知偏好设置**：可自选各场景接收通道；落点：`user/notify_prefs.php`、`notify_prefs` / `notify_pref`
- **[新增] 短信插件引擎**：与支付插件共用 `plugins/` 目录，内置阿里云、腾讯云、短信宝、MC云 4 个通道插件；落点：`includes/lib/SmsPlugin.php`
- **[新增] 短信统一发送门面**：24 个通用模板 + 5 个系统告警模板代码兜底，通道/签名模板/发送记录/发送日志后台全套管理页；落点：`includes/lib/SmsSender.php`
- **[新增] 短信验证码服务**：注册、登录、找回密码、换绑、重置、查询等场景与 `sendcode.mode` 映射，支持发送间隔、每日上限与有效期配置；落点：`includes/lib/SmsCode.php`
- **[新增] 极验 4.0 行为验证码**：GeetestLibV4 服务端 SDK、`CaptchaVerify` 统一适配层与 `captcha_bridge.js` 前端桥接层，按场景开关（免费领取/注册/登录/短信/邮件/充值/后台登录），可切回图形验证码；落点：`CaptchaVerify`、`captcha_bridge.js`
- **[新增] 邮件场景中文名称统一映射**：后台邮件相关页面共用；落点：`includes/mail_scene_map.php`
- **[新增] 邮件打开追踪**：1×1 透明 GIF 像素，UPSERT 当日 `shua_mail_stats.open_count`；落点：`track_open.php`、`shua_mail_stats`
- **[新增] 邮件 HTML 模板扩充至 18 套场景目录**：安装数据补齐 27 条邮件模板、26 条短信模板、6 条站内消息模板；落点：`includes/emailhtml/`、安装初始数据
- **[修复] 后台登录验证码无法按场景配置**：新增 `captcha_open` / `captcha_open_adminlogin` 开关，并保留图形验证码降级路径；落点：验证码配置 `[安全]`
- **[修复] 邮件场景名称多处重复定义、部分场景显示英文**：统一为 `includes/mail_scene_map.php`；落点：`includes/mail_scene_map.php`
- **[优化] 通知体系场景化**：`notify_*` 系列配置按用户/管理员/供货商区分收件人，短信、邮件、站内信三通道独立开关；落点：通知配置
- **[删除] 后台分散的旧通知/短信配置菜单**：统一由 `admin/notify.php` 承载；落点：后台导航配置

### 客服与工单
- **[新增] 客服 AI 助手**：语料库、AI 回复队列、调用日志、待复核、敏感词与会话禁用，配套 10 项 `chat_ai_*` 配置；落点：`includes/chat_ai_helper.php`、`admin/chat_ai_set.php`
- **[新增] 客服会话公共逻辑**：关闭/重开、关闭原因与操作人、超时自动关闭、AI 托管与待复核状态；落点：`includes/chat_session_helper.php`
- **[修复] 客服会话影响行数判断不准**：`PdoHelper::exec` 带参数时只返回布尔值，改用 `ROW_COUNT()` 获取；落点：`includes/lib/PdoHelper.php`
- **[修复] 客服聊天表结构不足**：`chat_tables.sql` 由 2 张表扩至 6 张，补齐 AI 队列/日志/语料/禁用表及相关索引；落点：`chat_tables.sql` `[数据库]`

### 后台管理与审计
- **[新增] 经营数据看板**：API 调用量/成功率、支付方式分布、近 7/14/30 日趋势；落点：`admin/dashboard.php`
- **[新增] 操作与登录审计**：`shua_audit_log` + `shua_admin_login_history` + `shua_logs` 三源合一，首次进入自动迁移历史登录记录；落点：`admin/audit.php`
- **[新增] 支付通道健康巡检**：巡检历史、当前状态、手动巡检与告警邮件/短信测试；落点：`admin/payhealth.php`
- **[新增] 数据导出中心**：订单/商品/审计日志按时间范围导出 CSV；落点：`admin/export_center.php`
- **[新增] 本地图片资源管理**：上传/管理/预览 `assets/localimg` 图片摆脱第三方图床，新增 18 个本地 SVG 图标；落点：`admin/images.php`、`assets/localimg/`
- **[修复] 后台原生 alert/confirm 弹窗样式不统一**：新增全站交互适配层统一转 layer，封装 LA 全局工具（确认/提示/加载/AJAX），`admin/update.php` 等改用 `LA.confirm`；落点：后台交互适配层、`admin/update.php`
- **[优化] 后台导航栏扩充**：新增经营看板、通知中心、导出中心、图片资源、支付巡检、审计日志、供货商举报等入口；落点：`admin/head.php`
- **[删除] 旧版后台登录日志页面**：`admin/loginLog.php`、`admin/loginghs.php`、`admin/loginht.php`，统一由 `admin/audit.php` 承接；落点：见上
- **[删除] 根目录自动化入口**：`api_user_automation.php`、`user_automation.php`、`sd.php`；落点：站点根目录

### 供货商与对接
- **[重构] 供货商系统重写**：统一引导与命名空间自动加载，拆出审计、认证、商品、资金、通知、渲染、报表、安全、校验等分层；落点：`sup/bootstrap.php`、`sup/core/` 十个类
- **[新增] 供货商举报处理**：举报理由/描述/证据图、通过或驳回、处理备注；落点：`admin/supreport.php`、`shua_supplier_report`

### 模板·前端·静态资源
- **[新增] CX-NEW2 商城模板与布局配置**；落点：`template/CX-NEW2/`、`layout_config.json`
- **[新增] 公共 CDN 补充**：bootstrap-colorpicker 2.5.3、bootstrap-datepicker 1.9.0 中文语言包、clipboard.js 1.7.1；落点：公共 CDN 清单
- **[优化] 全站代码注释与风格规范化**：块注释改行注释、精简冗余说明，涉及 371 个 PHP、60 个 JS、55 个 CSS 文件；落点：全站 `[重构]`
- **[删除] 打包/安装残留**：`assets/Agod/归档.zip` 与 `install/database/update.sql`；落点：见上
- **[删除] 遗留登录失败计数缓存文件**：`includes/login_attempts.json`；落点：`includes/`

### 安装·升级·运行时·包体
- **[重构] 安装流程整合**：67 张表与模板/配置初始数据一次写入，AI、短信、通知、邮件模板数据随安装完成，无需手工补 SQL；落点：`install/`
- **[修复] 安装脚本残留的 5 处 ALTER 补列**：字段直接写入建表语句，stable2 安装版不再依赖安装后补列；落点：`install/database/install.sql` `[数据库]`
- **[修复] utf8mb4 下索引长度超限风险**：83 处 `varchar(255/500/1024)` 收敛为 `varchar(191)`；落点：安装建表语句 `[数据库]`

---

## V1.0.11stable1

版本：`1.0.11-stable1`
性质：配置调整型小版本 ｜ 数据库：否 ｜ 规模：1 项
主线：仅切换远程服务端接口升级域名。

### 安装·升级·运行时·包体
- **[配置] 远程服务端接口升级域名**；落点：更新服务配置

---

## V1.0.11

版本：`1.0.11`
性质：支付插件化 + AI 重构 + 优惠券体系的大版本 ｜ 数据库：是（支付三表、AI 数据表、退款审核、优惠券规则）｜ 规模：内置 64 个支付插件、15 个支付场景页、5 张 AI 表
主线：支付全面插件化、AI 助手独立引擎重构、优惠券体系成型，同时把退款改成「申请—审核」两段式。

### 支付与资金
- **[重构] 支付插件引擎**：对齐彩虹易支付插件机制，内置 64 个支付插件（支付宝、微信、QQ、银联、京东、抖音、PayPal、Stripe、USDT-TRC20 等）；落点：`plugins/`
- **[新增] 后台支付插件管理**：在线上传压缩包安装、卸载与查看插件信息；落点：`admin/pay_plugin.php`
- **[新增] 后台支付通道管理**：通道列表 + 弹窗配置，参数表单按插件 inputs 动态生成，支持通用/仅下单/仅充值场景；落点：`admin/pay_channel.php`
- **[新增] 后台支付方式管理**：增删改查，AJAX + Layer 无刷新操作；落点：`admin/pay_type.php`
- **[新增] 统一支付路由**：submit / notify / return / mapi / status，配套 15 个支付场景页（H5、扫码、WAP、小程序、USDT 等）；落点：`pay.php`、`other/pay.php`、`other/paypage/`
- **[新增] 易支付插件兼容层**：兼容易支付插件依赖的全局函数与 `\lib\Payment` 输出约定；落点：`includes/paycompat.php`
- **[配置] 支付方式默认开关与本地地址**：alipay、wxpay、qqpay、bank、jdpay、douyinpay、usdt、epay 与 `pay_localurl`；落点：站点配置
- **[新增] 支付宝官方 SDK 接入**：交易、转账、对账与异常类，配套自动加载；手机网站支付由服务端生成表单直连支付宝网关，内置 `QUICK_WAP_WAY` 产品码、请求签名 `sign_type` 与中途退出回站地址 `quit_url`；落点：`includes/Alipay/`
- **[新增] 订单管理可填金额退款**：退余额给用户/扣下级分站利润/扣供应商利润默认全选且金额均可手填（1 元订单可只退 0.9 元），发卡商品可选「卡密改为未使用并重新加入库存」，资金动作在同一事务内完成；落点：`admin/ajax_order.php` `[并发]`
- **[新增] 全站「申请退款」统一接入审核**：前台各模板与用户中心只提交待审核申请，管理员同意后才退余额、改订单状态；对接退款、后台手动退款与渠道退款保持独立流程；落点：`admin/refund_audit.php`
- **[新增] 退款申请可填金额与审核自定义实退**：申请弹窗留空默认订单金额，审核页展示申请理由/申请金额/订单金额，并可分别自定义实退金额与两项利润扣除；列表新增「实退/扣除」列，审核结果写入 `admin_remark`；落点：`admin/refund_audit.php`
- **[新增] API 目录退款参数**：`act=refund` 支持 `money` 参数（留空默认订单金额），`refund_query` 新增 `apply_money` / `order_money`，新版开发文档与后台文档同步；落点：`api/`、开发文档
- **[新增] 支付记录批量删除**：表头全选、批量删除工具栏、事务删除，删除接口补齐管理员权限校验；落点：`admin/` 支付记录页 `[安全][并发]`
- **[修复] 支付记录删除接口未做管理员权限校验**；落点：删除接口 `[安全]`
- **[优化] 支付体系全面插件化**：散落在 `other/` 的旧支付接口统一由 `plugins/` 插件承载；落点：`plugins/`、`other/` `[重构]`
- **[优化] 支付插件、通道、支付方式三表独立**：与插件机制对齐；落点：`shua_pay_plugin`、`shua_pay_channel`、`shua_pay_type` `[数据库]`
- **[删除] `other/` 下旧版支付接口文件**：`alipay.php`、`wxpay.php`、`wxwappay.php`、`wxjspay.php`、`wxminipay.php`、`wxpay_final.php`、`qqpay.php`、`qqwappay.php`、`codepay.php`、`epay_notify.php`、`epay_return.php`、`alipay_notify.php`、`alipay_return.php`、`alipay2_notify.php`、`alipay2_return.php`、`codepay_notify.php`、`codepay_return.php`、`qqpay_notify.php`、`wxpay_notify.php`、`wxwap_return.php`、`wxwap_ok.php`、`getshop.php`、`getdatashow.php`、`mapi_*` 等；落点：`other/`
- **[删除] 旧支付类库目录**：`other/alipay/`、`other/codepay/`、`other/epay/`；落点：`other/`

### 订单·商品·卡密
- **[修复] 手机端订单管理页弹窗图标压字**（全局 `.layui-layer-content` padding 被覆盖），以及下拉选过同一项后点取消再选不再触发；落点：订单管理页样式
- **[修复] 订单详情状态文案不一致**：状态 0 由「正在提交」统一为「待处理」；落点：订单详情
- **[修复] 4 个模板订单操作行表格标签未闭合**：导致申请退款按钮浮到标题左上角；落点：`template/`
- **[修复] 后台发卡商品两个「下单标题」冲突**：第二项改为「自定义下单标题」、修正写反的显示条件、消除重复元素 id 导致的联动错选；落点：后台发卡商品页
- **[修复] 自动同步上架日志不产生**：`admin/cx-api-synchronization.php` 写入表由 `pre_tools_log` 统一为 `pre_toollogs`，与后台日志页一致；并修复致命错误白屏、查询失败仍取数、上游错误数据被当成正常商品入库、脏数据行、零价除零、分类模式变量未定义、配置表缺列告警与任务无法收尾；落点：`admin/cx-api-synchronization.php`、`pre_toollogs`

### 营销·任务·优惠券
- **[新增] 优惠券券码（卡密式）**：批量生成、导出、兑换，一码一用，杜绝共享码被无限复用；落点：`admin/coupon_codes.php`
- **[新增] 优惠券服务类**：统一封装领取、校验、核销、退回与规则发放，支持满减券、折扣券、无门槛现金券；落点：`includes/lib/Coupon.php`
- **[新增] 优惠券自动发放场景**：签到、推广链接、抽奖商品、注册、下单完成、首次充值，触发结果写入 `coupon_trigger.log` 便于排查；落点：`includes/cache/coupon_trigger.log`
- **[新增] 优惠券用户端页面与前台模板页**；落点：`user/coupon.php`、`template/default/coupon.php`
- **[新增] 优惠券「累计消费达标」领券规则**：在领券中心手动领取，券面显示门槛与当前累计消费、未达标显示差额，服务端二次校验；未配置任何规则的优惠券不再出现在领券中心；落点：`user/coupon.php`、领券规则配置
- **[修复] 订单支付成功后优惠券未核销**：支付完成流程增加券核销；落点：支付完成流程
- **[修复] 游客下单自动发券异常**：`userid` 为 cookie 串，非数字用户跳过并记录日志，避免发券流程报错；落点：发券流程
- **[优化] 优惠券逻辑抽出公共服务类**：前台与后台共用；落点：`includes/lib/Coupon.php` `[重构]`

### AI 助手
- **[重构] AI 助手全新重构**：独立引擎（AiEngine + Guard + providers 注册器），支持 DeepSeek、Kimi、豆包多模型一键切换；落点：`admin/ai/`
- **[新增] AI 助手工具调用**：数据库工具 `DbTool`、文件工具 `FileTool`、站点地图工具 `SiteMapTool`（自动扫描站点结构与当前模板）；落点：`admin/ai/`
- **[新增] AI 会话管理**：上下文持久化、历史对话（标题/模型/条数/置顶）、待执行计划确认与丢弃、会话重置；落点：`admin/ai/`
- **[新增] AI 审计日志**：逐条记录管理员与 AI 的完整对话内容；落点：`admin/ai_audit.php`、`shua_ai_chat`
- **[新增] AI 悬浮助手**：后台任意页面唤起对话，配套 `ai_chat.css` / `ai_chat.js`；落点：`admin/ai_float.php`、`nav_ai_float.php`
- **[新增] AI 助手设置页**：模型、密钥、接入点配置与连通性测试，支持模型热切换；落点：`admin/ai_config.php`
- **[新增] 安装程序「创建 AI 助手数据表」步骤**：写入 AI 模型、悬浮助手等默认配置；落点：`install/ai_tables.sql`（`shua_ai_chat`、`shua_ai_session`、`shua_ai_conversations`、`shua_ai_hist_msgs`、`shua_ai_audit`）`[数据库]`
- **[新增] AI 悬浮助手图标交互**：支持左右拖动、垂直位置固定，位置按屏宽比例本地持久化，拖动与点击互不误触发；落点：`admin/ai_float.php`
- **[优化] AI 相关数据表独立为安装脚本**：安装与升级互不干扰；落点：`install/ai_tables.sql` `[数据库]`

### 后台管理与审计
- **[新增] 「关于程序」页面**：程序介绍、功能特性、开发人员、赞赏档位/赞赏人员/收款码，版本号与更新日志与「检查更新」同源；落点：`admin/about.php`、`about_ajax.php`
- **[新增] 计划任务链接汇总**：按两套密钥分组列出全站 19 条任务链接，支持一键复制、密钥 URL 编码、缺密钥告警与防重复监控提示，并按启用同步站点动态生成按站点分离的链接；落点：`admin/set.php?mod=cron`
- **[修复] 后台首页一直显示「加载中」**：统计接口失败重试最多 3 次，之后明确提示超时或失败，并支持手动重试、关闭；落点：`admin/index.php`
- **[修复] 后台首页 Flot 图表偶发加载失败**：改为 defer 异步加载并等待组件就绪（上限约 5 秒），不再误判为图表失败；落点：`admin/index.php`
- **[修复] 后台多页面并发卡顿**：后台页面执行前提前释放会话锁 `session_write_close`（AI 优化、AJAX、登录等页面除外）；落点：后台公共入口 `[并发]`
- **[优化] 后台首页与列表页静态资源**：统一加版本号并改为 defer 加载，降低阻塞、提升打开速度；落点：`admin/`
- **[删除] 后台遗留临时文件**：`admin/assets/js` 下的 `.tmp` 文件；落点：`admin/assets/js/`

### 客服与工单
- **[新增] 客服工作台全新界面**：顶栏、会话列表与未读红点、用户与客服双色聊天气泡，手机端列表/聊天双屏切换，桌面端双栏同时可见；落点：`admin/chatwork.php`

### 用户·分站·域名
- **[新增] 用户中心「账户统计」**：补齐今日收益、累计消费、注册天数后端接口，服务端预算写入页面，累计消费按消费流水合计，接口异常时保留服务端数值不再回写 0；个人中心横卡片补齐桌面端三栏铺开适配；落点：`user/` 个人中心

### 模板·前端·静态资源
- **[新增] 本地静态资源兜底目录**：jQuery 1.12.4 / 2.1.4、Bootstrap 3.3.7 / 3.4.1、Layer 3.1.1、Font Awesome 4.7.0、Flot、EasyPieChart、html5shiv、Modernizr、respond.js、jquery.qrcode，公共 CDN 不可用时自动回退；落点：`assets/cdn/`
- **[修复] 修改 JS/CSS 后前台不生效**：静态资源版本号由写死常量改为 `asset_ver()`（按文件修改时间生成）；落点：`asset_ver()`
- **[优化] 全站模板静态资源版本号统一**：由 `asset_ver()` 生成，改动即生效且不影响缓存命中；落点：`template/`

### 安装·升级·运行时·包体
- **[修复] 安装程序表前缀识别错误**：表名匹配与替换由 `ZC_` 修正为 `shua_`，并清理 AI 数据表脚本中残留的 `ZC_` 表名引用，避免安装流程中断、管理员账号与配置文件未生成；落点：`install/`、`install/ai_tables.sql`
- **[修复] 地区加价规则表前缀错误**：`pre_region_price_rules` / `pre_region_price_logs` 统一为 `shua_` 前缀；落点：地区加价表 `[数据库]`
- **[修复] 签到报「签到失败」**：连续天数字段 `continue` 为 MySQL 保留字，新增兼容层自动迁移为 `continue_days`，并提供安全读取函数；落点：签到兼容层 `[数据库]`
- **[修复] Session 垃圾回收每次请求扫描目录的性能问题**：改为节流清理（1 小时一次、单次上限 3000 个）；落点：会话回收 `[并发]`
- **[修复] 数据库连接检测语句过重**：`select * from pre_config where 1` 改为 `SELECT 1 FROM pre_config LIMIT 1`；落点：`pre_config`
- **[删除] `install/` 下零散补充安装脚本**：`add_address_field.sql`、`create_domain_landing_table.php`、`create_history_table.php`、`init_wall_guide_config.php`；落点：`install/`

---

## V1.0.10

版本：`1.0.10`
性质：API V2 + 退款重构 + 安全集中加固版本 ｜ 数据库：是（API 日志/密钥、退款申请）｜ 规模：安全与支付缺陷集中修复 30+ 项
主线：API 全面 V2 化、退款三段式重构，并把支付回调与资金竞态漏洞一次性收口。

### API 与开放接口
- **[重构] 全新 API V2 系统**：独立目录架构、MVC 控制器设计、三种认证方式；落点：`api/`
- **[新增] API 接口频率限制**：每 IP 每分钟最多 30 次请求；落点：`api/` `[安全]`
- **[新增] API 请求日志系统**：入站/出站双向记录，支持按认证方式/IP/时间筛选；落点：`api/` 日志表
- **[新增] API V2.0 开发文档**：响应式界面；落点：`api/index.html`
- **[新增] 用户中心 API 对接配置**：自主创建/删除 API KEY，支持 IP 白名单；落点：`user/`
- **[新增] 后台 API 管理面板**：API 全局配置 / API KEY 管理 / API 日志审计 / RSA 密钥管理；落点：`admin/`
- **[修复] MAPI 密钥 URL 明文传输漏洞**：改为 POST 提交；落点：`other/mapi_*` `[安全]`
- **[修复] 易支付回调仅支持 POST、不兼容 GET 通知的问题**；落点：易支付回调
- **[修复] 支付轮询接口安全重构**：防抓包设计、Referer 同源验证、IP 频率限制；落点：轮询接口 `[安全]`
- **[优化] 用户端 AJAX 接口全面改用预处理语句**；落点：`user/` `[安全][重构]`
- **[删除] 旧版易支付 V2 独立配置文件**：`epay_v2_config.php`；落点：站点根目录
- **[删除] 旧版易支付 V2 通知/返回文件**；落点：`other/`
- **[删除] 固定金额微信支付文件**、**简化微信支付文件**：`wxpay_fixed.php`、`wxpay_simple.php`；落点：`other/`

### 支付与资金
- **[重构] 退款系统**：用户端申请 + 管理端审核 + 对接站远程退款；落点：`admin/refund_audit.php`、`api/`、`user/`
- **[新增] 小杰云官方对接插件**：支持退款接口；落点：`plugins/`
- **[新增] 十度对接插件**；落点：`plugins/`
- **[修复] 支付异步通知安全漏洞**：强制 POST、乐观锁防并发、严格金额校验、0 元订单防护；落点：支付通知入口 `[安全][并发]`
- **[修复] MAPI 支付接口安全隐患**：移除 `daddslashes`，全面改用 PDO 预处理；落点：`other/mapi_*` `[安全]`
- **[修复] 支付公共配置文件安全设置**：关闭错误显示，统一配置加载；落点：支付公共配置 `[安全]`
- **[修复] `other/mapi_notify.php`**：关闭 WAF（`is_defend = false`）；修复字段名 `get_pay_api(order['channel'])` 而非 type；补上缺失的 `processOrder()` 调用（致命 bug，支付成功不发货）；增加 `$date` 容错；落点：`other/mapi_notify.php`
- **[修复] `other/alipay_notify.php`**：修复单引号日志换行符；`TRADE_CLOSED` 确认执行 SQL；增加 `$date` 容错；关闭 WAF；落点：`other/alipay_notify.php`
- **[修复] `other/usdt-trc20/inc.php`**：汇率 API 由已失效的 CoinMarketCap 改 OKX 公开接口；浮点金额比较改 `abs` 差值 < 0.01 防精度问题；查询条件同时兼容 channel 和 type 字段；落点：`other/usdt-trc20/inc.php`
- **[修复] 多个通知文件统一加固**：`alipay2_notify.php` / `codepay_notify.php` / `qqpay_notify.php` / `epay_notify.php` / `wxpay_notify.php` 统一增加 `$date` 容错、统一关闭 WAF（`is_defend = false`）；落点：`other/`
- **[修复] 定时任务 SQL 注入漏洞**：卡密获取改用参数化查询；落点：计划任务 `[安全]`
- **[修复] 自动同步空监控密钥绕过漏洞**；落点：自动同步 `[安全]`
- **[修复] 并发竞态刷余额漏洞（`includes/function.php`）**：`changeUserMoney` 改原子 UPDATE 增减余额，扣款加余额判断防负数；落点：`includes/function.php` `[并发][安全]`
- **[修复] 并发竞态刷余额漏洞（`includes/lib/Price.php`）**：`changeUserMoney` 逻辑重构，同时修复注入；落点：`includes/lib/Price.php` `[并发][安全]`
- **[修复] 并发竞态刷余额漏洞（`api/controller/PayController.php`）**：原子扣款，余额不足拦截；落点：`api/controller/PayController.php` `[并发][安全]`
- **[修复] 并发竞态刷余额漏洞（`user/ajax_user.php`）**：加款卡原子 UPDATE 核销，防止重复消耗；落点：`user/ajax_user.php` `[并发][安全]`
- **[修复] 充值订单 `trade_no` 重复生成漏洞**；落点：充值订单
- **[修复] 微信支付浮点金额精度校验漏洞**：改为分单位整数比对；落点：微信支付通知 `[安全]`
- **[修复] QQ 支付回调查询结果未判空漏洞**；落点：QQ 支付回调
- **[修复] 多渠道支付回调状态更新非原子问题**：增加事务控制；落点：支付回调 `[并发]`
- **[修复] MAPI 接口 SSL 校验关闭风险**：HTTPS 启用证书校验；落点：`other/mapi_*` `[安全]`
- **[修复] USDT-TRC20 假代币充值攻击**：增加合约白名单校验；落点：`other/usdt-trc20/` `[安全]`
- **[修复] USDT-TRC20 金额浮点精度比对问题**；落点：`other/usdt-trc20/`
- **[修复] USDT-TRC20 汇率源单点故障**：增加双源容错；落点：`other/usdt-trc20/`
- **[修复] USDT-TRC20 文件锁失效问题**：改用数据库唯一索引锁；落点：`other/usdt-trc20/` `[并发]`
- **[修复] 支付页面 XSS 漏洞**：输出增加 `htmlspecialchars` 转义；落点：支付页 `[安全]`
- **[修复] `alipay_notify.php` 语法错误、事务嵌套混乱、SQL 参数缺失**：重构逻辑、补全参数、增加乐观锁防重单与完整回调日志；落点：`other/alipay_notify.php` `[并发]`
- **[修复] `AlipayTradeService.php` 验签后错误二次订单查询**：移除多余订单校验，仅保留签名验证；落点：`includes/Alipay/`
- **[修复] `getshop.php` 前端轮询仅支持易支付状态查询**：新增支付宝当面付主动查询兜底，回调异常时仍可自动更新订单并发货；落点：`other/getshop.php`
- **[修复] `alipay.php` 调试输出污染页面、无效异常捕获、无效 notify 设置、`setTimeout` 跳转语法错误**：增加输出缓冲防止 header 报错；落点：`other/alipay.php`
- **[优化] 订单列表增加「已退单」状态选项和「对接退款」操作项**；落点：订单列表
- **[优化] 自动同步性能优化**：批量 API 调用、批量插入/更新商品；落点：自动同步
- **[优化] 易支付 V2 类库安全加固**：RSA 密钥格式自动兼容、防重放攻击、XSS 过滤；落点：易支付 V2 类库 `[安全]`
- **[优化] 对接站点管理完全插件化**：动态扫描插件目录，根据插件配置自动渲染表单字段；落点：`plugins/` `[重构]`
- **[优化] 对接站支持自定义下单默认状态**：待处理/已完成；落点：对接站配置
- **[优化] 供应商登录增加暴力破解防护统一检查**；落点：供货商登录 `[安全]`
- **[优化] 优化设置增加配置项白名单校验**：防止篡改支付/认证等敏感配置；落点：`admin/set.php` `[安全]`
- **[优化] 安装程序支持邮件系统表和 API 系统表自动安装**；落点：`install/` `[数据库]`

### 订单·商品·卡密
- **[修复] SQL 注入漏洞（`processOrder()` `tid==-3` 分支）**：12 处 SQL 拼接改参数化查询；落点：`includes/core.func.php` `[安全]`
- **[修复] SQL 注入漏洞（`do_goods()`）**：查询、INSERT、UPDATE 语句改参数化查询；落点：`includes/core.func.php` `[安全]`
- **[修复] SQL 注入漏洞（加款卡 `km` 字段）**：改参数化；落点：`user/ajax_user.php` `[安全]`
- **[修复] SQL 注入漏洞（`admin/payorder-table.php`）**：payorder 查询增加 type/column 白名单 + 参数化；落点：`admin/payorder-table.php` `[安全]`
- **[优化] 前端新增卡密复制、查询结果复制功能**；落点：`template/`

### 用户·分站·域名
- **[修复] 域名查询旧表结构兼容性问题**：先查 `domain+domain2`，失败再扩展查询；落点：域名查询

### 模板·前端·静态资源
- **[新增] Aurora（晨雾）模板**：三端设备识别，10+ 可视化配置项；落点：`template/Aurora/`

---

## V1.0.9

版本：`1.0.9`
性质：邮件系统 + 用户/模板/安全基线大版本 ｜ 数据库：是（邮件模板、黑名单、日志、域名扩展字段）｜ 规模：新增 24 项
主线：邮件系统从零建成，安全基线与用户体系补齐，storeg 商城模板上线。

### 通知·邮件·短信
- **[新增] 全新邮件系统**：支持邮件模板管理（5 套主题 × 10 种场景）；落点：`admin/` 邮件模板管理
- **[新增] 邮件队列 + 熔断机制 + 频率限制**；落点：邮件队列
- **[新增] 邮箱黑名单 + 发送日志**；落点：邮件黑名单/日志表
- **[新增] 验证码发送与验证功能**：支持注册/登录/找回密码/换绑等场景；落点：验证码服务
- **[新增] 邮箱验证码登录方式**：支持密码登录与邮箱验证码登录切换；落点：登录页
- **[新增] 邮箱注册功能**：支持邮箱验证码验证；落点：注册页
- **[新增] 修改邮箱、解绑邮箱功能**；落点：用户中心
- **[新增] 后台管理统一引入 Layui Layer 弹层组件**：`layer.msg` 智能图标自动判断；落点：`admin/`

### 用户·分站·域名
- **[新增] 域名系统扩展至 6 个**：`domain1~domain6`，支持自动添加字段；落点：域名表 `[数据库]`
- **[新增] 新增批量生成虚拟用户功能**：随机姓名 + 随机余额；落点：`admin/`

### 安全与防护
- **[新增] 后台登录失败次数限制**：5 次错误锁定 24 小时，记录登录历史；落点：后台登录 `[安全]`
- **[新增] 用户端登录失败限制**：IP 缓存文件机制；落点：用户登录 `[安全]`
- **[新增] CSRF Token 验证**：站点任务操作等；落点：站点任务 `[安全]`
- **[新增] IP 封禁功能（`ban_ip`）**：支持封禁 IP 并禁用关联用户；落点：`ban_ip` 配置 `[安全]`

### 支付与资金
- **[新增] 独立支付页面样式**：支付宝/微信/QQ；落点：`other/paypage/`
- **[新增] 充值接口多通道配置**：支持易支付 3 组通道并行；落点：充值配置
- **[新增] 卡卡云（新）对接插件**；落点：`plugins/`

### 订单·商品·卡密
- **[新增] 手动发货功能**；落点：订单管理
- **[新增] 商品全选/反选功能**；落点：商品管理
- **[新增] 查询结果复制功能、分页跳转、日期筛选清除**；落点：查询页
- **[新增] 卡密批量生成、清空、随机字符串生成**；落点：卡密管理

### 模板·前端·静态资源
- **[新增] storeg 商城模板**：整套 27 个文件，支持购物车功能、二级分类展示、虚拟数据/销量/代理价格开关；落点：`template/storeg/`
- **[新增] 模板预览功能**：`?template_preview=模板名` 参数；落点：前台入口
- **[新增] 模板布局可视化编辑功能**；落点：`layout_config.json`

---

## V1.0.8

版本：`1.0.8`
性质：支付方式扩充 + 缺陷集中修复 + UI 更新 ｜ 数据库：否（配置开关类为主）｜ 规模：16 项
主线：接入 USDT-TRC20，集中修复支付与模板缺陷，重做用户端三页与后台登录页。

### 支付与资金
- **[新增] 前台购买商品支付方式新增 USDT - TRC20**；落点：支付方式配置
- **[新增] 更新免费商品登录领取开关**；落点：站点配置
- **[修复] 自动补单功能**：修复点击补单无响应；落点：自动补单
- **[修复] 直客部分商品没获取到参数名的情况**；落点：直客对接
- **[修复] USDT - TRC20 支付显示该支付方式已关闭的问题**；落点：USDT 支付
- **[修复] 易支付 V2 接口显示 MD5 校验失败的问题**；落点：易支付 V2
- **[修复] 用户充值时使用易支付 mapi 接口支付完成后跳转到订单详情页面的问题**；落点：`other/mapi_*`
- **[删除] 删除自助退款相关代码**；落点：退款相关文件

### 模板·前端·静态资源
- **[修复] XHY-01 模板公告显示一瞬间的问题**；落点：`template/XHY-01/`
- **[修复] 后台登录页二维码显示问题**；落点：后台登录页
- **[修复] 部分模板的显示问题**；落点：`template/`
- **[优化] 更新用户端登录页**、**注册页**、**二维码页**；落点：`user/` 三页
- **[优化] 重新优化后台登录页**（更舒适流畅）；落点：后台登录页
- **[删除] 删除用户充值页面的一个广告**；落点：充值页模板

---

## V1.0.7

版本：`1.0.7`
性质：营销与任务功能小版本 ｜ 数据库：是（分站任务）｜ 规模：7 项
主线：补齐秒杀、分站任务与常见问题页等营销/任务能力。

### 营销·任务·优惠券
- **[新增] 新增加款卡密快捷按钮**；落点：加款卡入口
- **[新增] 新增秒杀商品功能**；落点：商品与秒杀配置
- **[新增] 新增分站任务功能**；落点：分站任务表 `[数据库]`
- **[新增] 导航栏分类优化**；落点：导航配置
- **[新增] 新增常见问题页面**；落点：`template/` 常见问题页
- **[优化] 优化 store 客服页面**、**storegg 模板客服页面**；落点：`template/store/`、`template/storegg/`

---

## V1.0.6

版本：`1.0.6`
性质：查询限额、批量对接与客服能力增强 ｜ 数据库：否（配置类为主）｜ 规模：11 项
主线：给查询加验证码限额，给对接加批量能力，重构 IP 黑名单后台。

### 用户·分站·域名
- **[新增] 新版查询订单后台可自定义设置单日单邮箱验证码发送上限、单日单 IP 验证码发送上限**；落点：查询订单配置 `[安全]`

### 供货商与对接
- **[新增] 自动同步支持新增分类 + 商品同步**：商品正常归属对应分类；落点：自动同步
- **[新增] 卡卡云批量对接、分类批量、商品批量功能**；落点：卡卡云对接插件
- **[新增] 新增二级分类提示语功能**；落点：分类配置
- **[修复] 修复批量易客对接问题，优化批量对接商品加载速度**；落点：批量对接
- **[修复] 完善修复域名落地页配置问题**；落点：域名落地页
- **[优化] 前台信息输入查询逻辑优化，适配二级分类**；落点：前台查询

### 客服与工单
- **[新增] 客服系统新增视频上传功能**；落点：客服系统

### 订单·商品·卡密
- **[优化] 商品动态功能逻辑优化**；落点：商品动态

### 安全与防护
- **[重构] IP 黑名单管理后台全面重构**；落点：`admin/` IP 黑名单页

### 安装·升级·运行时·包体
- **[新增] 新增检查版本更新功能**；落点：`admin/update.php`

---

## V1.0.5

版本：`1.0.5`
性质：安装流程、支付接口与模板修复版本 ｜ 数据库：否（安装配置类为主）｜ 规模：20 项
主线：安装可自定义管理员与重装，易支付补齐 V2 与 mapi，后台首页 UI 重构。

### 安装·升级·运行时·包体
- **[新增] 安装时新增自定义管理员账号和密码**；落点：`install/`
- **[新增] 安装时支持强制重新安装和跳过安装**；落点：`install/`
- **[优化] 优化安装逻辑**；落点：`install/`

### 支付与资金
- **[新增] 易支付新增 V2 支付接口**；落点：`other/` 易支付 V2
- **[新增] 易支付新增 mapi 支付接口**；落点：`other/mapi_*`
- **[修复] 修复用户转账配置页面相关问题**；落点：转账配置页

### 用户·分站·域名
- **[新增] 用户中心新增余额详情，合并用户转账**；落点：`user/` 余额详情

### 订单·商品·卡密
- **[新增] 商品动态新增同步记录功能**；落点：商品动态
- **[新增] 商品动态新增批量删除动态和全部删除功能**；落点：商品动态
- **[修复] 修复商品归类逻辑 bug**：添加商品不会再进入未分类；落点：商品归类
- **[修复] 修复 TingdongCat 模板无法加载二级分类问题**；落点：`template/TingdongCat/`
- **[修复] 修复管理后台无 IP 黑名单配置页面访问按钮问题**；落点：后台导航
- **[优化] Agod 模板优化**、**优化部分模板样式**、**TingdongCat 模板功能优化**、**AgodN 模板优化**；落点：`template/Agod/`、`template/TingdongCat/`、`template/AgodN/`

### 客服与工单
- **[修复] 修复客服功能无法发送消息问题**；落点：客服系统

### 后台管理与审计
- **[修复] 修复访问日志无法加载问题**；落点：访问日志页
- **[优化] 优化用户后台访问过慢问题**；落点：`user/`
- **[重构] 后台首页 UI 重构**：解决电脑端 UI 显示问题；落点：`admin/index.php`
- **[优化] 管理后台导航栏访问速度优化**；落点：`admin/head.php`

---

## V1.0.4

版本：`1.0.4`
性质：地区加价、商品动态与客服/工单增强 + 批量缺陷修复 ｜ 数据库：是（地区加价规则、导出日志）｜ 规模：36 项
主线：地区加价规则体系成型，商品动态与客服工单增强，并批量修复模板与后台缺陷。

### 订单·商品·卡密
- **[新增] 商品动态后端新增批量删除、全部删除功能**；落点：商品动态
- **[新增] 新增指定地区加价功能**、**指定地区批量导入功能**、**导出规则功能**、**可查看日志功能**、**地区关键词判断功能**、**加价类型自定义功能**、**价格限制自定义设置功能**、**价格判断是否加价自定义设置功能**；落点：地区加价规则表、导出日志 `[数据库]`
- **[修复] 修复商品管理不添加分类则无法添加商品问题**；落点：商品管理
- **[优化] 商品动态前端 UI 重构**；落点：商品动态 `[重构]`
- **[优化] 优惠券添加逻辑优化**；落点：优惠券
- **[优化] 订单详情时间戳格式化函数优化**；落点：订单详情
- **[优化] 重新实现实时订单数据显示**；落点：后台首页
- **[优化] 用户转账参数设置使用 AJAX 异步通知 + layer**；落点：转账设置页

### 客服与工单
- **[新增] 客服系统新增用户提示音自定义开关功能**；落点：客服系统
- **[新增] 客服系统支持观察 IP 用户**；落点：客服工作台
- **[新增] 工单新增可提交图片功能**；落点：工单
- **[修复] 修复通知提示音问题**；落点：通知提示音
- **[修复] 修复客服工作台登录显示名字问题**；落点：`admin/chatwork.php`
- **[修复] 修复退出不显示 IP 的 bug**；落点：登录/退出
- **[优化] 客服工作台跳转优化**；落点：`admin/chatwork.php`

### 模板·前端·静态资源
- **[新增] 新增前台自定义背景图片功能**；落点：前台美化配置
- **[修复] 修复 AgodN 模板输入框标题显示问题**、**购买显示少框问题**；落点：`template/AgodN/`
- **[修复] 修复 AgodM 模板输入标题框显示错误问题**、**位置错乱问题**；落点：`template/AgodM/`
- **[修复] 修复管理员后台简介无法上传图片问题**；落点：后台简介
- **[修复] 修复 XHY-01 模板导航按钮无法点击问题**；落点：`template/XHY-01/`
- **[修复] 修复分站模板设置更新问题**；落点：分站模板设置
- **[优化] 优化 AgodN 模板购买显示问题**；落点：`template/AgodN/`
- **[优化] 前台美化背景统一规范**；落点：前台美化
- **[优化] XHY-01 模板默认文章居中优化**；落点：`template/XHY-01/`
- **[优化] store 模板图片加载优化**；落点：`template/store/`

### 后台管理与审计
- **[优化] 系统概况优化**；落点：`admin/index.php`
- **[优化] 安装系统文字优化**；落点：`install/`

---

## V1.0.3

版本：`1.0.3`
性质：转账功能 + 支付稳定性修复 ｜ 数据库：是（转账）｜ 规模：9 项
主线：上线用户转账，集中修复微信/支付宝官方支付稳定性。

### 用户·分站·域名
- **[新增] 新增用户转账功能**；落点：`user/transfer.php`、转账表 `[数据库]`

### 支付与资金
- **[修复] 修复微信支付错误 275 代码问题**；落点：微信支付
- **[修复] 修复支付宝官方支付功能异常问题**；落点：`includes/Alipay/`
- **[修复] 修复微信支付官方接口配置漏洞，优化对接稳定性**；落点：微信支付配置 `[安全]`
- **[修复] 修复部分已知问题**；落点：全站

### 模板·前端·静态资源
- **[优化] 商品列表更多按钮电脑端直接全部显示**；落点：商品列表
- **[优化] 调整商品列表更多按钮、搜索按钮布局适配**；落点：商品列表
- **[删除] 删除管理后台加载动画**；落点：`admin/`
- **[删除] 删除开发文档**；落点：开发文档

---

## V1.0.2

版本：`1.0.2`
性质：支付日志功能小版本 ｜ 数据库：是（支付日志）｜ 规模：3 项
主线：后台补齐支付日志的补单、删除、查看能力。

### 支付与资金
- **[新增] 管理后台新增支付日志功能**：支持补单、删除、查看；落点：`admin/` 支付日志、支付日志表 `[数据库]`

### 订单·商品·卡密
- **[优化] 管理后台新增商品介绍替换功能**；落点：商品管理
- **[优化] 前台商品动态加载速度优化**；落点：商品动态

---

## V1.0.1

版本：`1.0.1`
性质：自动化、营销与美化体系铺开的首个增量版本 ｜ 数据库：是（优惠券、充值返利、IP 黑名单配置）｜ 规模：23 项
主线：自动化、营销、美化三套体系同时铺开，并完成多套 UI 与安全基线重构。

### 后台管理与审计
- **[新增] 后台管理新增开发文档**；落点：`admin/`
- **[优化] 后台导航恢复彩虹默认模板**；落点：`admin/head.php`

### 客服与工单
- **[新增] 客服功能新增违禁词过滤、关键词自动回复、防刷屏**；落点：客服系统

### 供货商与对接
- **[新增] 新增自动同步设置**、**自动补单设置**；落点：自动同步/补单配置
- **[重构] 供货商首页及导航模板重构**、**供货商注册登录 UI 重构**；落点：`sup/`、`template/`
- **[优化] 供货商首页优化**；落点：`sup/`

### 安全与防护
- **[新增] 防 CC 攻击新增高级防 CC**：IP 重定向；落点：CC 防护 `[安全]`
- **[重构] IP 黑名单功能重构上线**；落点：IP 黑名单
- **[优化] 增强系统安全性**；落点：全站 `[安全]`

### 营销·任务·优惠券
- **[新增] 新增充值返利功能**；落点：充值返利配置 `[数据库]`
- **[新增] 新增优惠券系统**；落点：优惠券表 `[数据库]`
- **[优化] 订单退款功能优化**；落点：订单退款

### 用户·分站·域名
- **[修复] 修复邮箱提示免费商品问题**；落点：邮件提示
- **[修复] 修复用户开通分站后域名后缀显示 dws 问题**；落点：分站域名
- **[修复] 修复部分已知问题**；落点：全站
- **[重构] 用户注册登录 UI 重构**、**用户中心 UI 重构**；落点：`user/`
- **[优化] 分站功能优化**；落点：分站
- **[优化] 支付弹窗优化**；落点：支付弹窗

### 模板·前端·静态资源
- **[新增] 后台新增字体更改、前台美化、鼠标美化、侧边栏框架美化**；落点：站点美化配置

### 安装·升级·运行时·包体
- **[优化] 优化安装逻辑**；落点：`install/`

---

## V1.0.0

版本：`1.0.0`
性质：全新重构的首个基线版本 ｜ 数据库：是（全新安装体系）｜ 规模：9 项
主线：基线重构，客服工作台、网站美化、防墙引导、AI 设置与仿鲸发卡模板落地。

### 安装·升级·运行时·包体
- **[重构] 从 V1.0.0 开始全新重构**；落点：全站
- **[优化] 优化安装逻辑**；落点：`install/`
- **[重构] 解决代码过于拥挤问题**；落点：全站

### 客服与工单
- **[新增] 新增客服工作台**；落点：`admin/chatwork.php`

### 模板·前端·静态资源
- **[新增] 新增网站美化功能**；落点：站点美化
- **[新增] 防墙引导页新增主题颜色设置**；落点：防墙引导页
- **[新增] 新增仿鲸发卡模板**；落点：`template/` 仿鲸发卡
- **[删除] 去除雪花下落特效**：对应原【功能优化】3；落点：前台特效

### AI 助手
- **[新增] 新增 AI 设置、AI 智能优化、AI 对话助手（deepseek）**；落点：`admin/` AI 设置

---

