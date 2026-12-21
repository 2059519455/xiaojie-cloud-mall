<?php
// 开发文档（按当前程序结构重构）
include("../includes/common.php");
$title='开发文档';
include './head.php';
if($islogin==1){}else exit("<script language='javascript'>window.location.href='./login.php';</script>");
?>
<style>
/* 开发文档 · 统一后台 block UI */
.devdoc-wrap{max-width:1200px;margin:0 auto;padding-bottom:30px}
.devdoc-hero{background:#fff;border:1px solid #e6ecf3;border-left:4px solid #12b7f5;border-radius:4px;padding:14px 18px;margin-bottom:14px;box-shadow:0 2px 8px rgba(35,52,78,.06)}
html[data-theme="dark"] .devdoc-hero{background:#16212f;border-color:#26374a;border-left-color:#12b7f5}
.devdoc-hero h2{margin:0 0 4px;font-size:17px;font-weight:700;color:#2c3e50}
html[data-theme="dark"] .devdoc-hero h2{color:#e5edf7}
.devdoc-hero p{margin:0;font-size:13px;color:#8592a3;line-height:1.7}
.devdoc-tip{background:#f4f8ff;border:1px solid #d6e4ff;color:#3f5c8a;border-radius:4px;padding:12px 16px;font-size:13px;margin-bottom:14px;line-height:1.9}
html[data-theme="dark"] .devdoc-tip{background:#1b2740;border-color:#2f4470;color:#a5b4fc}
.devdoc-tip code{background:rgba(18,183,245,.12);padding:1px 6px;border-radius:3px;color:#0e9fd0}
html[data-theme="dark"] .devdoc-tip code{background:rgba(165,180,252,.14);color:#a5b4fc}
.devdoc-sec{margin-bottom:16px}
.devdoc-sec>h3{font-size:14px;font-weight:700;color:#2c3e50;border-left:3px solid #12b7f5;padding-left:10px;margin:0 0 10px}
html[data-theme="dark"] .devdoc-sec>h3{color:#e5edf7}
.devdoc-card{background:#fff;border:1px solid #e6ecf3;border-radius:4px;padding:0;margin-bottom:12px;box-shadow:0 1px 4px rgba(35,52,78,.04)}
html[data-theme="dark"] .devdoc-card{background:#16212f;border-color:#26374a}
.devdoc-card h4{margin:0;padding:10px 16px;font-size:14px;font-weight:700;color:#2c3e50;background:#f8fafc;border-bottom:1px solid #e6ecf3;border-left:3px solid #12b7f5}
html[data-theme="dark"] .devdoc-card h4{color:#e5edf7;background:#1b2838;border-bottom-color:#26374a}
.devdoc-card .desc{font-size:12.5px;color:#8592a3;margin:0;padding:10px 16px 0;line-height:1.8}
html[data-theme="dark"] .devdoc-card .desc{color:#93a3b8}
.devdoc-card table{font-size:12.5px;margin:0}
.devdoc-card th{background:#f8fafc;color:#5a6b80;font-weight:600}
html[data-theme="dark"] .devdoc-card th{background:#1b2838;color:#cbd5e1}
.devdoc-card td{vertical-align:middle}
.devdoc-card pre{background:#0f172a;color:#e2e8f0;border-radius:4px;padding:14px 16px;font-size:12.5px;line-height:1.7;overflow:auto;margin:10px 16px 16px}
.devdoc-card pre code{background:none;padding:0}
.devdoc-stat{display:inline-block;background:#eef7fc;color:#0e9fd0;border-radius:3px;padding:3px 10px;font-size:12px;font-weight:600;margin-left:8px}
html[data-theme="dark"] .devdoc-stat{background:#252b4a;color:#a5b4fc}
.devdoc-card>.table-responsive{margin:0}
.devdoc-card>table{margin:0}
</style>
<div class="devdoc-wrap">
  <div class="devdoc-hero">
    <h2><i class="fa fa-book"></i> 开发文档</h2>
    <p>小杰云商城 · 当前程序结构与数据库说明 · 已按最新版本重构</p>
  </div>
  <div class="devdoc-tip">
    <b>阅读须知：</b>数据库表前缀为 <code>shua_</code>；程序代码中统一写作 <code>pre_</code>，由数据库层在运行时自动替换为真实前缀（这不是 bug，无需修改）。
    所有 tables 均以当前线上库为准，共 <b>23</b> 张核心表收录于本文档。
  </div>

  <ul class="nav nav-tabs">
    <li class="active"><a href="#tab-tables" data-toggle="tab"><i class="fa fa-database"></i> 数据表总览</a></li>
    <li><a href="#tab-fields" data-toggle="tab"><i class="fa fa-list-alt"></i> 字段说明</a></li>
    <li><a href="#tab-guide" data-toggle="tab"><i class="fa fa-code"></i> 开发指南</a></li>
  </ul>
  <div class="tab-content">
    <div class="tab-pane active" id="tab-tables">
<div class="devdoc-sec"><h3>管理员与权限</h3><div class="devdoc-card"><table class="table table-striped table-hover"><thead><tr><th style="width:220px">表名</th><th>说明</th><th style="width:90px">字段数</th></tr></thead><tbody><tr><td><code>shua_account</code></td><td>管理员账号表，存储后台管理员账号、密码哈希、权限与状态</td><td>7</td></tr><tr><td><code>shua_admin_login_history</code></td><td>管理员登录历史表（旧），已迁移至 audit_log</td><td>5</td></tr><tr><td><code>shua_audit_log</code></td><td>【新】统一操作与登录审计表，三源合一（新审计+历史登录+旧操作）</td><td>10</td></tr></tbody></table></div></div><div class="devdoc-sec"><h3>站点与用户</h3><div class="devdoc-card"><table class="table table-striped table-hover"><thead><tr><th style="width:220px">表名</th><th>说明</th><th style="width:90px">字段数</th></tr></thead><tbody><tr><td><code>shua_site</code></td><td>分站/站点表，存放站点域名、名称、余额、模板、状态等信息（主站亦为一条记录）</td><td>51</td></tr><tr><td><code>shua_api_keys</code></td><td>API 密钥表，存放对接方密钥与权限</td><td>10</td></tr></tbody></table></div></div><div class="devdoc-sec"><h3>商品与分类</h3><div class="devdoc-card"><table class="table table-striped table-hover"><thead><tr><th style="width:220px">表名</th><th>说明</th><th style="width:90px">字段数</th></tr></thead><tbody><tr><td><code>shua_tools</code></td><td>商品（发卡/下单）主表，存放商品名称、价格、分类、库存与表单定义</td><td>40</td></tr><tr><td><code>shua_class</code></td><td>商品分类表</td><td>9</td></tr></tbody></table></div></div><div class="devdoc-sec"><h3>订单与支付</h3><div class="devdoc-card"><table class="table table-striped table-hover"><thead><tr><th style="width:220px">表名</th><th>说明</th><th style="width:90px">字段数</th></tr></thead><tbody><tr><td><code>shua_orders</code></td><td>订单主表，记录下单、支付、发货全流程</td><td>25</td></tr><tr><td><code>shua_pay</code></td><td>支付记录表，记录每笔支付流水与通道</td><td>24</td></tr><tr><td><code>shua_pay_health</code></td><td>【新】支付通道健康巡检记录表，供支付健康巡检与告警使用</td><td>11</td></tr><tr><td><code>shua_pay_alert_log</code></td><td>【新】支付告警发送记录表，记录告警邮件/通知的发送结果</td><td>7</td></tr><tr><td><code>shua_refund_requests</code></td><td>【新】退款申请单表，记录用户退款申请与审核处理</td><td>10</td></tr></tbody></table></div></div><div class="devdoc-sec"><h3>资金与营销</h3><div class="devdoc-card"><table class="table table-striped table-hover"><thead><tr><th style="width:220px">表名</th><th>说明</th><th style="width:90px">字段数</th></tr></thead><tbody><tr><td><code>shua_tixian</code></td><td>提现记录表</td><td>11</td></tr><tr><td><code>shua_coupons</code></td><td>优惠券主表</td><td>20</td></tr><tr><td><code>shua_supplier</code></td><td>供货商表</td><td>21</td></tr></tbody></table></div></div><div class="devdoc-sec"><h3>内容与素材</h3><div class="devdoc-card"><table class="table table-striped table-hover"><thead><tr><th style="width:220px">表名</th><th>说明</th><th style="width:90px">字段数</th></tr></thead><tbody><tr><td><code>shua_message</code></td><td>站内消息通知表</td><td>9</td></tr><tr><td><code>shua_local_images</code></td><td>【新】本地图片资源表，管理后台上传的本地图片与分类</td><td>8</td></tr></tbody></table></div></div><div class="devdoc-sec"><h3>统计与审计</h3><div class="devdoc-card"><table class="table table-striped table-hover"><thead><tr><th style="width:220px">表名</th><th>说明</th><th style="width:90px">字段数</th></tr></thead><tbody><tr><td><code>shua_visit_statistics</code></td><td>【新】访问统计表，按天汇总访问量与独立IP数</td><td>6</td></tr><tr><td><code>shua_visit_ips</code></td><td>【新】访问IP明细表，记录每日来访IP、URL、UA与地区</td><td>9</td></tr><tr><td><code>shua_logs</code></td><td>通用操作日志表（旧版），新版操作审计见 audit_log</td><td>6</td></tr></tbody></table></div></div><div class="devdoc-sec"><h3>赞助与积分</h3><div class="devdoc-card"><table class="table table-striped table-hover"><thead><tr><th style="width:220px">表名</th><th>说明</th><th style="width:90px">字段数</th></tr></thead><tbody><tr><td><code>shua_sponsor_tier</code></td><td>【新】赞赏档位配置表（关于程序页）</td><td>10</td></tr><tr><td><code>shua_sponsor_donor</code></td><td>【新】赞赏人员记录表（关于程序页）</td><td>11</td></tr></tbody></table></div></div>
      <div class="devdoc-card">
        <h4>本次新增功能涉及的数据表</h4>
        <p class="desc">以下为最近一次功能升级新增的数据表，开发/对接时请重点关注。</p>
        <table class="table table-striped table-hover"><thead><tr><th style="width:220px">表名</th><th>用途</th></tr></thead><tbody>
        <tr><td><code>shua_audit_log</code></td><td>操作与登录统一审计，支持类型筛选、操作者筛选、CSV 导出</td></tr>
        <tr><td><code>shua_pay_health</code></td><td>支付通道主动健康巡检（HTTP 状态、延迟、错误信息）</td></tr>
        <tr><td><code>shua_pay_alert_log</code></td><td>支付异常告警记录，配合计划任务发送邮件</td></tr>
        <tr><td><code>shua_local_images</code></td><td>后台本地图片资源库（批量上传、分类、二维码）</td></tr>
        <tr><td><code>shua_refund_requests</code></td><td>退款申请与审核流程</td></tr>
        <tr><td><code>shua_visit_statistics</code> / <code>shua_visit_ips</code></td><td>访问量统计与 IP 明细，供看板图表使用</td></tr>
        </tbody></table>
      </div>
    </div>

    <div class="tab-pane" id="tab-fields">
<div class="devdoc-sec"><h3>管理员与权限</h3><div class="devdoc-card"><h4>shua_account</h4><p class="desc">管理员账号表，存储后台管理员账号、密码哈希、权限与状态</p><div class="table-responsive"><table class="table table-striped table-hover"><thead><tr><th style="width:200px">字段</th><th style="width:180px">类型</th><th>键</th></tr></thead><tbody><tr><td><code>id</code></td><td>int(11) unsigned</td><td><span class="label label-primary">主键</span></td></tr>
<tr><td><code>username</code></td><td>varchar(32)</td><td></td></tr>
<tr><td><code>password</code></td><td>varchar(32)</td><td></td></tr>
<tr><td><code>permission</code></td><td>text</td><td></td></tr>
<tr><td><code>addtime</code></td><td>datetime</td><td></td></tr>
<tr><td><code>lasttime</code></td><td>datetime</td><td></td></tr>
<tr><td><code>active</code></td><td>tinyint(1)</td><td></td></tr></tbody></table></div></div><div class="devdoc-card"><h4>shua_admin_login_history</h4><p class="desc">管理员登录历史表（旧），已迁移至 audit_log</p><div class="table-responsive"><table class="table table-striped table-hover"><thead><tr><th style="width:200px">字段</th><th style="width:180px">类型</th><th>键</th></tr></thead><tbody><tr><td><code>id</code></td><td>int(11)</td><td><span class="label label-primary">主键</span></td></tr>
<tr><td><code>admin_type</code></td><td>tinyint(4)</td><td><span class="label label-default">索引</span></td></tr>
<tr><td><code>admin_user</code></td><td>varchar(255)</td><td></td></tr>
<tr><td><code>login_ip</code></td><td>varchar(50)</td><td><span class="label label-default">索引</span></td></tr>
<tr><td><code>login_time</code></td><td>datetime</td><td><span class="label label-default">索引</span></td></tr></tbody></table></div></div><div class="devdoc-card"><h4>shua_audit_log</h4><p class="desc">【新】统一操作与登录审计表，三源合一（新审计+历史登录+旧操作）</p><div class="table-responsive"><table class="table table-striped table-hover"><thead><tr><th style="width:200px">字段</th><th style="width:180px">类型</th><th>键</th></tr></thead><tbody><tr><td><code>id</code></td><td>int(10) unsigned</td><td><span class="label label-primary">主键</span></td></tr>
<tr><td><code>category</code></td><td>varchar(20)</td><td><span class="label label-default">索引</span></td></tr>
<tr><td><code>action</code></td><td>varchar(60)</td><td><span class="label label-default">索引</span></td></tr>
<tr><td><code>action_name</code></td><td>varchar(120)</td><td></td></tr>
<tr><td><code>operator</code></td><td>varchar(120)</td><td></td></tr>
<tr><td><code>operator_type</code></td><td>tinyint(4)</td><td><span class="label label-default">索引</span></td></tr>
<tr><td><code>detail</code></td><td>text</td><td></td></tr>
<tr><td><code>ip</code></td><td>varchar(50)</td><td></td></tr>
<tr><td><code>result</code></td><td>tinyint(4)</td><td></td></tr>
<tr><td><code>addtime</code></td><td>datetime</td><td><span class="label label-default">索引</span></td></tr></tbody></table></div></div></div><div class="devdoc-sec"><h3>站点与用户</h3><div class="devdoc-card"><h4>shua_site</h4><p class="desc">分站/站点表，存放站点域名、名称、余额、模板、状态等信息（主站亦为一条记录）</p><div class="table-responsive"><table class="table table-striped table-hover"><thead><tr><th style="width:200px">字段</th><th style="width:180px">类型</th><th>键</th></tr></thead><tbody><tr><td><code>zid</code></td><td>int(11) unsigned</td><td><span class="label label-primary">主键</span></td></tr>
<tr><td><code>upzid</code></td><td>int(11) unsigned</td><td></td></tr>
<tr><td><code>utype</code></td><td>int(1) unsigned</td><td></td></tr>
<tr><td><code>power</code></td><td>tinyint(1) unsigned</td><td></td></tr>
<tr><td><code>domain</code></td><td>varchar(50)</td><td><span class="label label-default">索引</span></td></tr>
<tr><td><code>domain2</code></td><td>varchar(50)</td><td><span class="label label-default">索引</span></td></tr>
<tr><td><code>domain6</code></td><td>varchar(255)</td><td></td></tr>
<tr><td><code>domain5</code></td><td>varchar(255)</td><td></td></tr>
<tr><td><code>domain4</code></td><td>varchar(255)</td><td></td></tr>
<tr><td><code>domain3</code></td><td>varchar(255)</td><td></td></tr>
<tr><td><code>user</code></td><td>varchar(20)</td><td><span class="label label-info">唯一</span></td></tr>
<tr><td><code>pwd</code></td><td>varchar(32)</td><td></td></tr>
<tr><td><code>email</code></td><td>varchar(64)</td><td></td></tr>
<tr><td><code>phone</code></td><td>varchar(20)</td><td></td></tr>
<tr><td><code>qq_openid</code></td><td>varchar(64)</td><td><span class="label label-default">索引</span></td></tr>
<tr><td><code>wx_openid</code></td><td>varchar(64)</td><td><span class="label label-default">索引</span></td></tr>
<tr><td><code>nickname</code></td><td>varchar(64)</td><td></td></tr>
<tr><td><code>faceimg</code></td><td>varchar(191)</td><td></td></tr>
<tr><td><code>rmb</code></td><td>decimal(10,2)</td><td></td></tr>
<tr><td><code>rmbtc</code></td><td>decimal(10,2)</td><td></td></tr>
<tr><td><code>point</code></td><td>int(11)</td><td></td></tr>
<tr><td><code>pay_type</code></td><td>int(1)</td><td></td></tr>
<tr><td><code>pay_account</code></td><td>varchar(50)</td><td></td></tr>
<tr><td><code>pay_name</code></td><td>varchar(50)</td><td></td></tr>
<tr><td><code>qq</code></td><td>varchar(12)</td><td><span class="label label-default">索引</span></td></tr>
<tr><td><code>sitename</code></td><td>varchar(80)</td><td></td></tr>
<tr><td><code>title</code></td><td>varchar(80)</td><td></td></tr>
<tr><td><code>keywords</code></td><td>text</td><td></td></tr>
<tr><td><code>description</code></td><td>text</td><td></td></tr>
<tr><td><code>kfqq</code></td><td>varchar(12)</td><td></td></tr>
<tr><td><code>kfwx</code></td><td>varchar(20)</td><td></td></tr>
<tr><td><code>anounce</code></td><td>text</td><td></td></tr>
<tr><td><code>bottom</code></td><td>text</td><td></td></tr>
<tr><td><code>modal</code></td><td>text</td><td></td></tr>
<tr><td><code>alert</code></td><td>text</td><td></td></tr>
<tr><td><code>price</code></td><td>text</td><td></td></tr>
<tr><td><code>iprice</code></td><td>text</td><td></td></tr>
<tr><td><code>appurl</code></td><td>varchar(191)</td><td></td></tr>
<tr><td><code>class</code></td><td>varchar(191)</td><td></td></tr>
<tr><td><code>ktfz_price</code></td><td>decimal(10,2)</td><td></td></tr>
<tr><td><code>ktfz_price2</code></td><td>decimal(10,2)</td><td></td></tr>
<tr><td><code>ktfz_domain</code></td><td>text</td><td></td></tr>
<tr><td><code>addtime</code></td><td>datetime</td><td></td></tr>
<tr><td><code>lasttime</code></td><td>datetime</td><td></td></tr>
<tr><td><code>endtime</code></td><td>datetime</td><td></td></tr>
<tr><td><code>template</code></td><td>varchar(10)</td><td></td></tr>
<tr><td><code>msgread</code></td><td>varchar(191)</td><td></td></tr>
<tr><td><code>status</code></td><td>tinyint(1)</td><td></td></tr>
<tr><td><code>email_verify</code></td><td>tinyint(1)</td><td></td></tr>
<tr><td><code>email_verify_time</code></td><td>datetime</td><td></td></tr>
<tr><td><code>reg_ip</code></td><td>varchar(64)</td><td></td></tr></tbody></table></div></div><div class="devdoc-card"><h4>shua_api_keys</h4><p class="desc">API 密钥表，存放对接方密钥与权限</p><div class="table-responsive"><table class="table table-striped table-hover"><thead><tr><th style="width:200px">字段</th><th style="width:180px">类型</th><th>键</th></tr></thead><tbody><tr><td><code>id</code></td><td>int(11) unsigned</td><td><span class="label label-primary">主键</span></td></tr>
<tr><td><code>zid</code></td><td>int(11) unsigned</td><td><span class="label label-default">索引</span></td></tr>
<tr><td><code>name</code></td><td>varchar(64)</td><td></td></tr>
<tr><td><code>apikey</code></td><td>varchar(64)</td><td><span class="label label-default">索引</span></td></tr>
<tr><td><code>secret</code></td><td>varchar(191)</td><td></td></tr>
<tr><td><code>status</code></td><td>tinyint(1)</td><td></td></tr>
<tr><td><code>ip_whitelist</code></td><td>text</td><td></td></tr>
<tr><td><code>created_at</code></td><td>datetime</td><td></td></tr>
<tr><td><code>last_used_at</code></td><td>datetime</td><td></td></tr>
<tr><td><code>use_count</code></td><td>int(11) unsigned</td><td></td></tr></tbody></table></div></div></div><div class="devdoc-sec"><h3>商品与分类</h3><div class="devdoc-card"><h4>shua_tools</h4><p class="desc">商品（发卡/下单）主表，存放商品名称、价格、分类、库存与表单定义</p><div class="table-responsive"><table class="table table-striped table-hover"><thead><tr><th style="width:200px">字段</th><th style="width:180px">类型</th><th>键</th></tr></thead><tbody><tr><td><code>tid</code></td><td>int(11) unsigned</td><td><span class="label label-primary">主键</span></td></tr>
<tr><td><code>zid</code></td><td>int(11) unsigned</td><td><span class="label label-default">索引</span></td></tr>
<tr><td><code>cid</code></td><td>int(11) unsigned</td><td><span class="label label-default">索引</span></td></tr>
<tr><td><code>sort</code></td><td>int(11)</td><td></td></tr>
<tr><td><code>name</code></td><td>varchar(191)</td><td></td></tr>
<tr><td><code>value</code></td><td>int(11) unsigned</td><td></td></tr>
<tr><td><code>price</code></td><td>decimal(10,2)</td><td></td></tr>
<tr><td><code>prid</code></td><td>int(11)</td><td></td></tr>
<tr><td><code>cost</code></td><td>decimal(10,2)</td><td></td></tr>
<tr><td><code>cost2</code></td><td>decimal(10,2)</td><td></td></tr>
<tr><td><code>prices</code></td><td>varchar(191)</td><td></td></tr>
<tr><td><code>input</code></td><td>varchar(191)</td><td></td></tr>
<tr><td><code>inputs</code></td><td>varchar(191)</td><td></td></tr>
<tr><td><code>desc</code></td><td>text</td><td></td></tr>
<tr><td><code>alert</code></td><td>text</td><td></td></tr>
<tr><td><code>shopimg</code></td><td>text</td><td></td></tr>
<tr><td><code>validate</code></td><td>tinyint(1)</td><td></td></tr>
<tr><td><code>valiserv</code></td><td>varchar(15)</td><td></td></tr>
<tr><td><code>min</code></td><td>int(11)</td><td></td></tr>
<tr><td><code>max</code></td><td>int(11)</td><td></td></tr>
<tr><td><code>is_curl</code></td><td>tinyint(1)</td><td></td></tr>
<tr><td><code>curl</code></td><td>varchar(191)</td><td></td></tr>
<tr><td><code>showcontent</code></td><td>text</td><td></td></tr>
<tr><td><code>repeat</code></td><td>tinyint(1)</td><td></td></tr>
<tr><td><code>multi</code></td><td>tinyint(1)</td><td></td></tr>
<tr><td><code>shequ</code></td><td>int(3)</td><td></td></tr>
<tr><td><code>goods_id</code></td><td>int(11)</td><td></td></tr>
<tr><td><code>goods_type</code></td><td>int(11)</td><td></td></tr>
<tr><td><code>goods_param</code></td><td>text</td><td></td></tr>
<tr><td><code>close</code></td><td>tinyint(1)</td><td></td></tr>
<tr><td><code>active</code></td><td>tinyint(1)</td><td></td></tr>
<tr><td><code>uptime</code></td><td>int(11)</td><td></td></tr>
<tr><td><code>sales</code></td><td>int(11)</td><td></td></tr>
<tr><td><code>stock</code></td><td>int(11)</td><td></td></tr>
<tr><td><code>addtime</code></td><td>datetime</td><td></td></tr>
<tr><td><code>goods_sid</code></td><td>tinyint(1)</td><td></td></tr>
<tr><td><code>audit_status</code></td><td>tinyint(1)</td><td></td></tr>
<tr><td><code>sup_price</code></td><td>decimal(10,2)</td><td></td></tr>
<tr><td><code>ts</code></td><td>tinyint(1)</td><td></td></tr>
<tr><td><code>update_time</code></td><td>datetime</td><td></td></tr></tbody></table></div></div><div class="devdoc-card"><h4>shua_class</h4><p class="desc">商品分类表</p><div class="table-responsive"><table class="table table-striped table-hover"><thead><tr><th style="width:200px">字段</th><th style="width:180px">类型</th><th>键</th></tr></thead><tbody><tr><td><code>cid</code></td><td>int(11) unsigned</td><td><span class="label label-primary">主键</span></td></tr>
<tr><td><code>zid</code></td><td>int(11) unsigned</td><td></td></tr>
<tr><td><code>pid</code></td><td>int(11) unsigned</td><td><span class="label label-default">索引</span></td></tr>
<tr><td><code>sort</code></td><td>int(11)</td><td></td></tr>
<tr><td><code>name</code></td><td>varchar(191)</td><td></td></tr>
<tr><td><code>shopimg</code></td><td>text</td><td></td></tr>
<tr><td><code>block</code></td><td>text</td><td></td></tr>
<tr><td><code>blockpay</code></td><td>varchar(80)</td><td></td></tr>
<tr><td><code>active</code></td><td>tinyint(1)</td><td></td></tr></tbody></table></div></div></div><div class="devdoc-sec"><h3>订单与支付</h3><div class="devdoc-card"><h4>shua_orders</h4><p class="desc">订单主表，记录下单、支付、发货全流程</p><div class="table-responsive"><table class="table table-striped table-hover"><thead><tr><th style="width:200px">字段</th><th style="width:180px">类型</th><th>键</th></tr></thead><tbody><tr><td><code>id</code></td><td>int(11) unsigned</td><td><span class="label label-primary">主键</span></td></tr>
<tr><td><code>tid</code></td><td>int(11) unsigned</td><td><span class="label label-default">索引</span></td></tr>
<tr><td><code>zid</code></td><td>int(11) unsigned</td><td><span class="label label-default">索引</span></td></tr>
<tr><td><code>input</code></td><td>varchar(191)</td><td><span class="label label-default">索引</span></td></tr>
<tr><td><code>input2</code></td><td>varchar(191)</td><td></td></tr>
<tr><td><code>input3</code></td><td>varchar(191)</td><td></td></tr>
<tr><td><code>input4</code></td><td>varchar(191)</td><td></td></tr>
<tr><td><code>input5</code></td><td>varchar(191)</td><td></td></tr>
<tr><td><code>address</code></td><td>varchar(191)</td><td></td></tr>
<tr><td><code>value</code></td><td>int(11) unsigned</td><td></td></tr>
<tr><td><code>status</code></td><td>tinyint(1)</td><td></td></tr>
<tr><td><code>djzt</code></td><td>tinyint(1)</td><td></td></tr>
<tr><td><code>djorder</code></td><td>varchar(32)</td><td></td></tr>
<tr><td><code>url</code></td><td>varchar(32)</td><td></td></tr>
<tr><td><code>result</code></td><td>text</td><td></td></tr>
<tr><td><code>userid</code></td><td>varchar(32)</td><td><span class="label label-default">索引</span></td></tr>
<tr><td><code>tradeno</code></td><td>varchar(32)</td><td><span class="label label-default">索引</span></td></tr>
<tr><td><code>money</code></td><td>decimal(10,2)</td><td></td></tr>
<tr><td><code>cost</code></td><td>decimal(10,2)</td><td></td></tr>
<tr><td><code>addtime</code></td><td>datetime</td><td></td></tr>
<tr><td><code>endtime</code></td><td>datetime</td><td></td></tr>
<tr><td><code>uptime</code></td><td>int(11)</td><td></td></tr>
<tr><td><code>reorder_times</code></td><td>int(11)</td><td></td></tr>
<tr><td><code>last_reorder_time</code></td><td>datetime</td><td></td></tr>
<tr><td><code>update_time</code></td><td>datetime</td><td></td></tr></tbody></table></div></div><div class="devdoc-card"><h4>shua_pay</h4><p class="desc">支付记录表，记录每笔支付流水与通道</p><div class="table-responsive"><table class="table table-striped table-hover"><thead><tr><th style="width:200px">字段</th><th style="width:180px">类型</th><th>键</th></tr></thead><tbody><tr><td><code>trade_no</code></td><td>varchar(64)</td><td><span class="label label-primary">主键</span></td></tr>
<tr><td><code>api_trade_no</code></td><td>varchar(64)</td><td></td></tr>
<tr><td><code>type</code></td><td>varchar(10)</td><td></td></tr>
<tr><td><code>channel</code></td><td>varchar(10)</td><td></td></tr>
<tr><td><code>zid</code></td><td>int(11) unsigned</td><td><span class="label label-default">索引</span></td></tr>
<tr><td><code>tid</code></td><td>int(11)</td><td><span class="label label-default">索引</span></td></tr>
<tr><td><code>input</code></td><td>text</td><td></td></tr>
<tr><td><code>address</code></td><td>varchar(191)</td><td></td></tr>
<tr><td><code>num</code></td><td>int(11) unsigned</td><td></td></tr>
<tr><td><code>addtime</code></td><td>datetime</td><td><span class="label label-default">索引</span></td></tr>
<tr><td><code>endtime</code></td><td>datetime</td><td></td></tr>
<tr><td><code>name</code></td><td>varchar(64)</td><td></td></tr>
<tr><td><code>money</code></td><td>decimal(10,2)</td><td></td></tr>
<tr><td><code>origin_money</code></td><td>decimal(10,2)</td><td></td></tr>
<tr><td><code>coupon_id</code></td><td>int(11) unsigned</td><td></td></tr>
<tr><td><code>coupon_money</code></td><td>decimal(10,2)</td><td></td></tr>
<tr><td><code>seckill_id</code></td><td>int(11) unsigned</td><td></td></tr>
<tr><td><code>ip</code></td><td>varchar(20)</td><td></td></tr>
<tr><td><code>userid</code></td><td>varchar(32)</td><td><span class="label label-default">索引</span></td></tr>
<tr><td><code>inviteid</code></td><td>int(11) unsigned</td><td></td></tr>
<tr><td><code>domain</code></td><td>varchar(64)</td><td></td></tr>
<tr><td><code>blockdj</code></td><td>tinyint(1)</td><td></td></tr>
<tr><td><code>status</code></td><td>tinyint(1)</td><td><span class="label label-default">索引</span></td></tr>
<tr><td><code>update_time</code></td><td>datetime</td><td></td></tr></tbody></table></div></div><div class="devdoc-card"><h4>shua_pay_health</h4><p class="desc">【新】支付通道健康巡检记录表，供支付健康巡检与告警使用</p><div class="table-responsive"><table class="table table-striped table-hover"><thead><tr><th style="width:200px">字段</th><th style="width:180px">类型</th><th>键</th></tr></thead><tbody><tr><td><code>id</code></td><td>int(10) unsigned</td><td><span class="label label-primary">主键</span></td></tr>
<tr><td><code>channel_id</code></td><td>int(11)</td><td><span class="label label-default">索引</span></td></tr>
<tr><td><code>plugin</code></td><td>varchar(30)</td><td></td></tr>
<tr><td><code>channel_name</code></td><td>varchar(120)</td><td></td></tr>
<tr><td><code>type</code></td><td>varchar(30)</td><td></td></tr>
<tr><td><code>check_url</code></td><td>varchar(255)</td><td></td></tr>
<tr><td><code>status</code></td><td>tinyint(4)</td><td><span class="label label-default">索引</span></td></tr>
<tr><td><code>http_code</code></td><td>int(11)</td><td></td></tr>
<tr><td><code>latency</code></td><td>int(11)</td><td></td></tr>
<tr><td><code>error_msg</code></td><td>varchar(255)</td><td></td></tr>
<tr><td><code>addtime</code></td><td>datetime</td><td><span class="label label-default">索引</span></td></tr></tbody></table></div></div><div class="devdoc-card"><h4>shua_pay_alert_log</h4><p class="desc">【新】支付告警发送记录表，记录告警邮件/通知的发送结果</p><div class="table-responsive"><table class="table table-striped table-hover"><thead><tr><th style="width:200px">字段</th><th style="width:180px">类型</th><th>键</th></tr></thead><tbody><tr><td><code>id</code></td><td>int(10) unsigned</td><td><span class="label label-primary">主键</span></td></tr>
<tr><td><code>channel_id</code></td><td>int(11)</td><td><span class="label label-default">索引</span></td></tr>
<tr><td><code>alert_type</code></td><td>varchar(20)</td><td></td></tr>
<tr><td><code>receiver</code></td><td>varchar(120)</td><td></td></tr>
<tr><td><code>status</code></td><td>tinyint(4)</td><td></td></tr>
<tr><td><code>error_msg</code></td><td>varchar(255)</td><td></td></tr>
<tr><td><code>addtime</code></td><td>datetime</td><td><span class="label label-default">索引</span></td></tr></tbody></table></div></div><div class="devdoc-card"><h4>shua_refund_requests</h4><p class="desc">【新】退款申请单表，记录用户退款申请与审核处理</p><div class="table-responsive"><table class="table table-striped table-hover"><thead><tr><th style="width:200px">字段</th><th style="width:180px">类型</th><th>键</th></tr></thead><tbody><tr><td><code>id</code></td><td>int(11) unsigned</td><td><span class="label label-primary">主键</span></td></tr>
<tr><td><code>order_id</code></td><td>int(11) unsigned</td><td><span class="label label-default">索引</span></td></tr>
<tr><td><code>zid</code></td><td>int(11) unsigned</td><td><span class="label label-default">索引</span></td></tr>
<tr><td><code>money</code></td><td>decimal(10,2)</td><td></td></tr>
<tr><td><code>status</code></td><td>tinyint(1)</td><td><span class="label label-default">索引</span></td></tr>
<tr><td><code>reason</code></td><td>varchar(191)</td><td></td></tr>
<tr><td><code>admin_remark</code></td><td>varchar(191)</td><td></td></tr>
<tr><td><code>handled_by</code></td><td>int(11)</td><td></td></tr>
<tr><td><code>created_at</code></td><td>datetime</td><td></td></tr>
<tr><td><code>updated_at</code></td><td>datetime</td><td></td></tr></tbody></table></div></div></div><div class="devdoc-sec"><h3>资金与营销</h3><div class="devdoc-card"><h4>shua_tixian</h4><p class="desc">提现记录表</p><div class="table-responsive"><table class="table table-striped table-hover"><thead><tr><th style="width:200px">字段</th><th style="width:180px">类型</th><th>键</th></tr></thead><tbody><tr><td><code>id</code></td><td>int(11) unsigned</td><td><span class="label label-primary">主键</span></td></tr>
<tr><td><code>zid</code></td><td>int(11) unsigned</td><td><span class="label label-default">索引</span></td></tr>
<tr><td><code>money</code></td><td>decimal(10,2)</td><td></td></tr>
<tr><td><code>realmoney</code></td><td>decimal(10,2)</td><td></td></tr>
<tr><td><code>pay_type</code></td><td>int(1)</td><td></td></tr>
<tr><td><code>pay_account</code></td><td>varchar(50)</td><td></td></tr>
<tr><td><code>pay_name</code></td><td>varchar(50)</td><td></td></tr>
<tr><td><code>status</code></td><td>tinyint(1)</td><td></td></tr>
<tr><td><code>addtime</code></td><td>datetime</td><td></td></tr>
<tr><td><code>endtime</code></td><td>datetime</td><td></td></tr>
<tr><td><code>note</code></td><td>text</td><td></td></tr></tbody></table></div></div><div class="devdoc-card"><h4>shua_coupons</h4><p class="desc">优惠券主表</p><div class="table-responsive"><table class="table table-striped table-hover"><thead><tr><th style="width:200px">字段</th><th style="width:180px">类型</th><th>键</th></tr></thead><tbody><tr><td><code>cid</code></td><td>int(11) unsigned</td><td><span class="label label-primary">主键</span></td></tr>
<tr><td><code>zid</code></td><td>int(11) unsigned</td><td><span class="label label-default">索引</span></td></tr>
<tr><td><code>name</code></td><td>varchar(191)</td><td></td></tr>
<tr><td><code>type</code></td><td>tinyint(1)</td><td></td></tr>
<tr><td><code>value</code></td><td>decimal(10,2)</td><td></td></tr>
<tr><td><code>min_amount</code></td><td>decimal(10,2)</td><td></td></tr>
<tr><td><code>max_discount</code></td><td>decimal(10,2)</td><td></td></tr>
<tr><td><code>total</code></td><td>int(11) unsigned</td><td></td></tr>
<tr><td><code>used</code></td><td>int(11) unsigned</td><td></td></tr>
<tr><td><code>start_time</code></td><td>datetime</td><td><span class="label label-default">索引</span></td></tr>
<tr><td><code>end_time</code></td><td>datetime</td><td></td></tr>
<tr><td><code>valid_days</code></td><td>int(11)</td><td></td></tr>
<tr><td><code>code</code></td><td>varchar(32)</td><td><span class="label label-default">索引</span></td></tr>
<tr><td><code>limit_per_user</code></td><td>int(11)</td><td></td></tr>
<tr><td><code>scope</code></td><td>tinyint(1)</td><td></td></tr>
<tr><td><code>scope_ids</code></td><td>varchar(191)</td><td></td></tr>
<tr><td><code>description</code></td><td>text</td><td></td></tr>
<tr><td><code>active</code></td><td>tinyint(1)</td><td></td></tr>
<tr><td><code>add_time</code></td><td>datetime</td><td></td></tr>
<tr><td><code>update_time</code></td><td>datetime</td><td></td></tr></tbody></table></div></div><div class="devdoc-card"><h4>shua_supplier</h4><p class="desc">供货商表</p><div class="table-responsive"><table class="table table-striped table-hover"><thead><tr><th style="width:200px">字段</th><th style="width:180px">类型</th><th>键</th></tr></thead><tbody><tr><td><code>sid</code></td><td>int(11) unsigned</td><td><span class="label label-primary">主键</span></td></tr>
<tr><td><code>user</code></td><td>varchar(20)</td><td><span class="label label-info">唯一</span></td></tr>
<tr><td><code>pwd</code></td><td>varchar(32)</td><td></td></tr>
<tr><td><code>email</code></td><td>varchar(64)</td><td></td></tr>
<tr><td><code>phone</code></td><td>varchar(20)</td><td></td></tr>
<tr><td><code>qq_openid</code></td><td>varchar(64)</td><td><span class="label label-default">索引</span></td></tr>
<tr><td><code>wx_openid</code></td><td>varchar(64)</td><td><span class="label label-default">索引</span></td></tr>
<tr><td><code>nickname</code></td><td>varchar(64)</td><td></td></tr>
<tr><td><code>faceimg</code></td><td>varchar(191)</td><td></td></tr>
<tr><td><code>rmb</code></td><td>decimal(10,2)</td><td></td></tr>
<tr><td><code>bond</code></td><td>decimal(10,2)</td><td></td></tr>
<tr><td><code>point</code></td><td>int(11)</td><td></td></tr>
<tr><td><code>pay_type</code></td><td>int(1)</td><td></td></tr>
<tr><td><code>pay_account</code></td><td>varchar(50)</td><td></td></tr>
<tr><td><code>pay_name</code></td><td>varchar(50)</td><td></td></tr>
<tr><td><code>qq</code></td><td>varchar(12)</td><td><span class="label label-default">索引</span></td></tr>
<tr><td><code>addtime</code></td><td>datetime</td><td></td></tr>
<tr><td><code>lasttime</code></td><td>datetime</td><td></td></tr>
<tr><td><code>endtime</code></td><td>datetime</td><td></td></tr>
<tr><td><code>msgread</code></td><td>varchar(191)</td><td></td></tr>
<tr><td><code>status</code></td><td>tinyint(1)</td><td></td></tr></tbody></table></div></div></div><div class="devdoc-sec"><h3>内容与素材</h3><div class="devdoc-card"><h4>shua_message</h4><p class="desc">站内消息通知表</p><div class="table-responsive"><table class="table table-striped table-hover"><thead><tr><th style="width:200px">字段</th><th style="width:180px">类型</th><th>键</th></tr></thead><tbody><tr><td><code>id</code></td><td>int(11) unsigned</td><td><span class="label label-primary">主键</span></td></tr>
<tr><td><code>zid</code></td><td>int(11) unsigned</td><td></td></tr>
<tr><td><code>type</code></td><td>int(1)</td><td><span class="label label-default">索引</span></td></tr>
<tr><td><code>title</code></td><td>varchar(191)</td><td></td></tr>
<tr><td><code>content</code></td><td>text</td><td></td></tr>
<tr><td><code>color</code></td><td>varchar(20)</td><td></td></tr>
<tr><td><code>addtime</code></td><td>datetime</td><td></td></tr>
<tr><td><code>count</code></td><td>int(11) unsigned</td><td></td></tr>
<tr><td><code>active</code></td><td>tinyint(1)</td><td></td></tr></tbody></table></div></div><div class="devdoc-card"><h4>shua_local_images</h4><p class="desc">【新】本地图片资源表，管理后台上传的本地图片与分类</p><div class="table-responsive"><table class="table table-striped table-hover"><thead><tr><th style="width:200px">字段</th><th style="width:180px">类型</th><th>键</th></tr></thead><tbody><tr><td><code>id</code></td><td>int(10) unsigned</td><td><span class="label label-primary">主键</span></td></tr>
<tr><td><code>filename</code></td><td>varchar(191)</td><td><span class="label label-default">索引</span></td></tr>
<tr><td><code>original_name</code></td><td>varchar(191)</td><td></td></tr>
<tr><td><code>category</code></td><td>varchar(40)</td><td><span class="label label-default">索引</span></td></tr>
<tr><td><code>filesize</code></td><td>int(11)</td><td></td></tr>
<tr><td><code>mime</code></td><td>varchar(60)</td><td></td></tr>
<tr><td><code>admin_user</code></td><td>varchar(120)</td><td></td></tr>
<tr><td><code>addtime</code></td><td>datetime</td><td></td></tr></tbody></table></div></div></div><div class="devdoc-sec"><h3>统计与审计</h3><div class="devdoc-card"><h4>shua_visit_statistics</h4><p class="desc">【新】访问统计表，按天汇总访问量与独立IP数</p><div class="table-responsive"><table class="table table-striped table-hover"><thead><tr><th style="width:200px">字段</th><th style="width:180px">类型</th><th>键</th></tr></thead><tbody><tr><td><code>id</code></td><td>int(11)</td><td><span class="label label-primary">主键</span></td></tr>
<tr><td><code>date</code></td><td>date</td><td><span class="label label-info">唯一</span></td></tr>
<tr><td><code>visits</code></td><td>int(11)</td><td></td></tr>
<tr><td><code>ip_count</code></td><td>int(11)</td><td></td></tr>
<tr><td><code>created_at</code></td><td>timestamp</td><td></td></tr>
<tr><td><code>updated_at</code></td><td>timestamp</td><td></td></tr></tbody></table></div></div><div class="devdoc-card"><h4>shua_visit_ips</h4><p class="desc">【新】访问IP明细表，记录每日来访IP、URL、UA与地区</p><div class="table-responsive"><table class="table table-striped table-hover"><thead><tr><th style="width:200px">字段</th><th style="width:180px">类型</th><th>键</th></tr></thead><tbody><tr><td><code>id</code></td><td>int(11)</td><td><span class="label label-primary">主键</span></td></tr>
<tr><td><code>date</code></td><td>date</td><td><span class="label label-default">索引</span></td></tr>
<tr><td><code>ip</code></td><td>varchar(45)</td><td></td></tr>
<tr><td><code>url</code></td><td>varchar(255)</td><td></td></tr>
<tr><td><code>user_agent</code></td><td>text</td><td></td></tr>
<tr><td><code>region</code></td><td>varchar(100)</td><td></td></tr>
<tr><td><code>visits</code></td><td>int(11)</td><td></td></tr>
<tr><td><code>created_at</code></td><td>timestamp</td><td></td></tr>
<tr><td><code>updated_at</code></td><td>timestamp</td><td></td></tr></tbody></table></div></div><div class="devdoc-card"><h4>shua_logs</h4><p class="desc">通用操作日志表（旧版），新版操作审计见 audit_log</p><div class="table-responsive"><table class="table table-striped table-hover"><thead><tr><th style="width:200px">字段</th><th style="width:180px">类型</th><th>键</th></tr></thead><tbody><tr><td><code>id</code></td><td>int(11) unsigned</td><td><span class="label label-primary">主键</span></td></tr>
<tr><td><code>action</code></td><td>varchar(32)</td><td><span class="label label-default">索引</span></td></tr>
<tr><td><code>param</code></td><td>varchar(191)</td><td></td></tr>
<tr><td><code>result</code></td><td>text</td><td></td></tr>
<tr><td><code>addtime</code></td><td>datetime</td><td><span class="label label-default">索引</span></td></tr>
<tr><td><code>status</code></td><td>tinyint(1)</td><td></td></tr></tbody></table></div></div></div><div class="devdoc-sec"><h3>赞助与积分</h3><div class="devdoc-card"><h4>shua_sponsor_tier</h4><p class="desc">【新】赞赏档位配置表（关于程序页）</p><div class="table-responsive"><table class="table table-striped table-hover"><thead><tr><th style="width:200px">字段</th><th style="width:180px">类型</th><th>键</th></tr></thead><tbody><tr><td><code>id</code></td><td>int(11)</td><td><span class="label label-primary">主键</span></td></tr>
<tr><td><code>remote_id</code></td><td>varchar(64)</td><td><span class="label label-info">唯一</span></td></tr>
<tr><td><code>name</code></td><td>varchar(128)</td><td></td></tr>
<tr><td><code>amount</code></td><td>decimal(10,2)</td><td></td></tr>
<tr><td><code>intro</code></td><td>varchar(255)</td><td></td></tr>
<tr><td><code>icon</code></td><td>varchar(64)</td><td></td></tr>
<tr><td><code>pay_type</code></td><td>varchar(64)</td><td></td></tr>
<tr><td><code>sort_order</code></td><td>int(11)</td><td><span class="label label-default">索引</span></td></tr>
<tr><td><code>active</code></td><td>tinyint(1)</td><td></td></tr>
<tr><td><code>updatetime</code></td><td>datetime</td><td></td></tr></tbody></table></div></div><div class="devdoc-card"><h4>shua_sponsor_donor</h4><p class="desc">【新】赞赏人员记录表（关于程序页）</p><div class="table-responsive"><table class="table table-striped table-hover"><thead><tr><th style="width:200px">字段</th><th style="width:180px">类型</th><th>键</th></tr></thead><tbody><tr><td><code>id</code></td><td>int(11)</td><td><span class="label label-primary">主键</span></td></tr>
<tr><td><code>remote_id</code></td><td>varchar(64)</td><td><span class="label label-info">唯一</span></td></tr>
<tr><td><code>name</code></td><td>varchar(64)</td><td></td></tr>
<tr><td><code>avatar</code></td><td>varchar(255)</td><td></td></tr>
<tr><td><code>item</code></td><td>varchar(128)</td><td></td></tr>
<tr><td><code>amount</code></td><td>decimal(10,2)</td><td><span class="label label-default">索引</span></td></tr>
<tr><td><code>pay_type</code></td><td>varchar(32)</td><td></td></tr>
<tr><td><code>message</code></td><td>varchar(255)</td><td></td></tr>
<tr><td><code>url</code></td><td>varchar(255)</td><td></td></tr>
<tr><td><code>donate_time</code></td><td>datetime</td><td><span class="label label-default">索引</span></td></tr>
<tr><td><code>addtime</code></td><td>datetime</td><td></td></tr></tbody></table></div></div></div>
    </div>

    <div class="tab-pane" id="tab-guide">
      <div class="devdoc-sec"><h3>数据库操作规范</h3>
        <div class="devdoc-card"><h4>1. 表前缀约定</h4>
          <p class="desc">代码中统一使用 <code>pre_</code> 前缀书写 SQL，数据库层会自动替换为配置的前缀（当前为 <code>shua_</code>）。请勿在代码中直接写死 <code>shua_</code>。</p>
          <pre><code>// 正确写法：使用 pre_ 前缀
$DB->getRow("SELECT * FROM pre_site WHERE zid=:zid", array(':zid'=>$zid));
// 错误写法：写死真实前缀
$DB->getRow("SELECT * FROM shua_site WHERE zid=1");</code></pre>
        </div>
        <div class="devdoc-card"><h4>2. 参数绑定</h4>
          <p class="desc">所有用户输入必须走参数绑定，禁止字符串拼接，避免 SQL 注入。</p>
          <pre><code>$rows = $DB->getAll(
  "SELECT * FROM pre_orders WHERE zid=:zid AND status=:status",
  array(':zid'=>$zid, ':status'=>1)
);</code></pre>
        </div>
      </div>

      <div class="devdoc-sec"><h3>审计与支付健康（新增功能）</h3>
        <div class="devdoc-card"><h4>写入审计日志</h4>
          <p class="desc">统一调用 OptimizeHelper 提供的公共方法，自动带上操作者、IP、结果。</p>
          <pre><code>\lib\OptimizeHelper::audit($DB, $category, $action, $detail, $result);
// category: login / operation / system</code></pre>
        </div>
        <div class="devdoc-card"><h4>支付健康巡检计划任务</h4>
          <p class="desc">通过 cron.php 触发，巡检支付通道并在异常时发送告警邮件到后台配置的接收邮箱。</p>
          <pre><code>// 巡检地址
cron.php?key=229689&do=payhealth
// 告警接收邮箱取自系统配置 mail_recv
// 告警记录写入 shua_pay_alert_log</code></pre>
        </div>
      </div>

      <div class="devdoc-sec"><h3>模板开发</h3>
        <div class="devdoc-card"><h4>模板目录结构</h4>
          <p class="desc">模板位于 <code>template/</code> 下，每个模板目录包含 <code>config.php</code>（模板信息）、<code>index.php</code>（首页）、<code>layout_config.json</code>（布局配置）、<code>preview.png</code>（预览图）。系统自动扫描目录，无需登记。</p>
          <pre><code>// config.php 必须定义
$template_info = [
  'name' => '模板名',
  'version' => 1.0,
];
$template_settings = [
  'top_image' => ['name'=>'顶部图片','type'=>'input','note'=>'仅支持本地路径'],
];</code></pre>
        </div>
        <div class="devdoc-card"><h4>当前内置模板</h4>
          <p class="desc">CX-NEW1（当前启用）、default、XHY-00/01/02、Agod 系列、store 系列等。首页可通过「首页模板设置」切换。</p>
        </div>
      </div>

      <div class="devdoc-sec"><h3>本地图片与菜单</h3>
        <div class="devdoc-card"><h4>本地图片资源</h4>
          <p class="desc">后台上传的图片存入 <code>assets/localimg/</code>，元数据写入 <code>shua_local_images</code>，支持分类筛选与二维码生成。</p>
        </div>
        <div class="devdoc-card"><h4>后台菜单</h4>
          <p class="desc">菜单位于 <code>admin/head.php</code>，按功能分组，支持中文/拼音首字母/英文缩写搜索（navSearch）。新增页面后需在此登记入口。</p>
        </div>
      </div>
    </div>
  </div>
</div>
