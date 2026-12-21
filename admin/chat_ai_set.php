<?php
// AI 客服助手设置（从 set.php?mod=chat 剥离出来的独立页）
include "../includes/common.php";
$title = "AI 客服助手设置";
include "./head.php";
if ($islogin != 1) {
    exit("<script language='javascript'>window.location.href='./login.php';</script>");
}
adminpermission("set", 1);

// 本页只保存 AI 相关字段，不碰任何客服基础设置
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['do']) && $_POST['do'] == 'save_ai') {
    saveSetting('chat_ai_enable', intval($_POST['chat_ai_enable'] ?? 0));
    saveSetting('chat_ai_auto', intval($_POST['chat_ai_auto'] ?? 0));
    saveSetting('chat_ai_auto_new', intval($_POST['chat_ai_auto_new'] ?? 0));
    saveSetting('chat_ai_min_sim', trim($_POST['chat_ai_min_sim'] ?? '0.42'));
    saveSetting('chat_ai_fewshot', intval($_POST['chat_ai_fewshot'] ?? 8));
    saveSetting('chat_ai_ctx', intval($_POST['chat_ai_ctx'] ?? 10));
    saveSetting('chat_ai_limit', intval($_POST['chat_ai_limit'] ?? 30));
    saveSetting('chat_ai_timeout', intval($_POST['chat_ai_timeout'] ?? 12));
    saveSetting('chat_ai_max_len', intval($_POST['chat_ai_max_len'] ?? 300));
    saveSetting('chat_ai_sensitive', trim($_POST['chat_ai_sensitive'] ?? ''));
    saveSetting('chat_ai_sensitive_reply', trim($_POST['chat_ai_sensitive_reply'] ?? '请等待人工客服处理'));
    // 商品报价
    saveSetting('chat_ai_quote_enable', intval($_POST['chat_ai_quote_enable'] ?? 1));
    saveSetting('chat_ai_quote_show_coupon', intval($_POST['chat_ai_quote_show_coupon'] ?? 1));
    saveSetting('chat_ai_quote_min_sim', trim($_POST['chat_ai_quote_min_sim'] ?? '0.62'));
    saveSetting('chat_ai_quote_nofind', trim($_POST['chat_ai_quote_nofind'] ?? '没有找到和你描述相同的商品，请说出具体的商品名'));
    saveSetting('chat_ai_quote_ambiguous', trim($_POST['chat_ai_quote_ambiguous'] ?? '找到几个相近的商品'));
    $ad = $CACHE->clear();
    if ($ad) {
        showmsg('AI 客服助手设置保存成功！', 1, 'chat_ai_set.php');
    } else {
        showmsg('保存失败！<br/>' . $DB->error(), 4, 'chat_ai_set.php');
    }
}
?>
<div class="col-xs-12 col-sm-10 col-lg-8 center-block" style="float: none;">
    <div class="block">
        <div class="block-title">
            <h3 class="panel-title"><i class="fa fa-magic"></i> AI 客服助手设置</h3>
        </div>
        <div style="padding:14px 18px 0;">
            <a href="set.php?mod=chat" class="btn btn-default btn-sm"><i class="fa fa-arrow-left"></i> 返回客服设置</a>
            <a href="chatwork.php" class="btn btn-default btn-sm"><i class="fa fa-comments"></i> 去客服工作台</a>
            <span class="help-block" style="margin:10px 0 0;">这里集中管理 AI 的所有开关与参数。模型 Key 仍在「系统设置 → AI助手设置」里配置，本页面不重复配置。</span>
        </div>
        <form method="post" class="form-horizontal form-bordered" role="form" style="padding-top:6px;">
            <input type="hidden" name="do" value="save_ai">
<div class="form-group" style="margin-top:18px;">
            <div class="col-sm-10 col-sm-offset-2" style="border-top:1px solid #eef1f7;padding-top:14px;">
                <h4 style="margin:0 0 4px;color:#6b45d8;"><i class="fa fa-magic"></i> AI 客服助手 · 三层漏斗</h4>
                <span class="help-block" style="margin:0;">②命中真人原话（0成本）→ ①未命中才 AI 仿写建议 → ③可选自动托管。模型复用后台「AI助手设置」里已填的 Key，不额外配置。</span>
            </div>
        </div>
        <div class="form-group">
            <label class="col-sm-2 control-label">启用 AI 辅助</label>
            <div class="col-sm-10">
                <select class="form-control" name="chat_ai_enable">
                    <option value="1" <?php if(($conf['chat_ai_enable'] ?? 1)==1)echo 'selected';?>>开启</option>
                    <option value="0" <?php if(($conf['chat_ai_enable'] ?? 1)!=1)echo 'selected';?>>关闭</option>
                </select>
                <span class="help-block">关闭后工作台不再显示「AI 仿写」，也不会有任何模型调用</span>
            </div>
        </div>
        <div class="form-group">
            <label class="col-sm-2 control-label">自动托管</label>
            <div class="col-sm-10">
                <select class="form-control" name="chat_ai_auto">
                    <option value="0" <?php if(($conf['chat_ai_auto'] ?? 0)!=1)echo 'selected';?>>关闭（默认，AI 只给建议）</option>
                    <option value="1" <?php if(($conf['chat_ai_auto'] ?? 0)==1)echo 'selected';?>>开启（AI 可直接回复访客）</option>
                </select>
                <span class="help-block" style="color:#b06a12;">建议先跑一两周原话与仿写、确认语料干净后再开；开启后还需要在工作台对单个会话打开「AI 托管」才会真正自动回复</span>
            </div>
        </div>
        <div class="form-group">
            <label class="col-sm-2 control-label">新会话自动 AI</label>
            <div class="col-sm-10">
                <select class="form-control" name="chat_ai_auto_new">
                    <option value="0" <?php if(($conf['chat_ai_auto_new'] ?? 0)!=1)echo 'selected';?>>关闭（默认，每个新会话手动开）</option>
                    <option value="1" <?php if(($conf['chat_ai_auto_new'] ?? 0)==1)echo 'selected';?>>开启（之后新建的会话自动进入 AI 托管）</option>
                </select>
                <span class="help-block">只影响新建会话，已有会话不变；需先开启上面的「自动托管」。工作台会话列表头部也有同名快捷按钮，两边状态同步</span>
            </div>
        </div>
        <div class="form-group">
            <label class="col-sm-2 control-label">原话命中阈值</label>
            <div class="col-sm-10">
                <input type="text" class="form-control" name="chat_ai_min_sim" value="<?php echo htmlspecialchars($conf['chat_ai_min_sim'] ?? '0.42');?>">
                <span class="help-block">0~1，越高越严格。默认 0.42；调高会更多走 AI 仿写，调低更容易复读旧话</span>
            </div>
        </div>
        <div class="form-group">
            <label class="col-sm-2 control-label">仿写范文条数</label>
            <div class="col-sm-10">
                <input type="number" class="form-control" name="chat_ai_fewshot" value="<?php echo intval($conf['chat_ai_fewshot'] ?? 8);?>" min="1" max="30">
                <span class="help-block">从语料库取多少组真人问答当 few-shot 范文。优质话术优先</span>
            </div>
        </div>
        <div class="form-group">
            <label class="col-sm-2 control-label">每分钟调用上限</label>
            <div class="col-sm-10">
                <input type="number" class="form-control" name="chat_ai_limit" value="<?php echo intval($conf['chat_ai_limit'] ?? 30);?>" min="0" max="600">
                <span class="help-block">默认每分钟 30 次，按你模型的实际限额自行调整，保存后立即生效，填 0 表示不限。只统计真正调用模型的请求（话术建议 + 自动托管仿写）；命中真人原话、敏感词转人工都不占额度。达到上限后不再请求模型，自动托管转为人工待复核、建议区只显示已命中的真人原话，不报错给访客</span>
            </div>
        </div>
        <div class="form-group">
            <label class="col-sm-2 control-label">敏感词转人工</label>
            <div class="col-sm-10">
                <textarea class="form-control" name="chat_ai_sensitive" rows="3" placeholder="逗号分隔"><?php echo htmlspecialchars($conf['chat_ai_sensitive'] ?? '退款,退钱,投诉,赔偿,起诉,订单号,卡密,补发,发货,价格,多少钱,优惠,发票,加我,微信,QQ,支付宝,密码,封号,人工,客服,举报,维权');?></textarea>
                <span class="help-block">命中任意一个词，自动托管会直接回复下方的固定提示（不调用模型、不编造内容），同时工作台标记「AI 待复核」等人工接手；工作台建议区也会给出同一句可一键采用。逗号或换行分隔</span>
            </div>
        </div>
        <div class="form-group">
            <label class="col-sm-2 control-label">敏感词自动回复文案</label>
            <div class="col-sm-10">
                <input type="text" class="form-control" name="chat_ai_sensitive_reply" value="<?php echo htmlspecialchars($conf['chat_ai_sensitive_reply'] ?? '请等待人工客服处理');?>" maxlength="100" placeholder="请等待人工客服处理">
                <span class="help-block">默认「请等待人工客服处理」，可自行改文案。这是确定性回复，不经过模型；留空会自动恢复默认句。纯文本，不支持 HTML</span>
            </div>
        </div>
        <div class="form-group">
            <label class="col-sm-2 control-label">语料库</label>
            <div class="col-sm-10">
                <a href="chatwork.php" class="btn btn-default btn-sm"><i class="fa fa-book"></i> 去工作台管理语料</a>
                <span class="help-block">支持从历史人工会话一键重建、标优质话术、删除；客服采纳的回复也会回喂，越用越像</span>
            </div>
        </div>
        <div class="form-group" style="margin-top:16px;">
            <div class="col-sm-10 col-sm-offset-2" style="border-top:1px solid #eef1f7;padding-top:12px;">
                <h5 style="margin:0;color:#6b45d8;">高级参数</h5>
                <span class="help-block" style="margin:0;">这三项原先只在保存逻辑里、客服设置页没有输入框，现在一并补齐</span>
            </div>
        </div>
        <div class="form-group">
            <label class="col-sm-2 control-label">上下文条数</label>
            <div class="col-sm-10">
                <input type="number" class="form-control" name="chat_ai_ctx" value="<?php echo intval($conf['chat_ai_ctx'] ?? 10);?>" min="0" max="40">
                <span class="help-block">仿写时带多少条本会话最近消息给模型，默认 10，填 0 不带上下文</span>
            </div>
        </div>
        <div class="form-group">
            <label class="col-sm-2 control-label">模型超时（秒）</label>
            <div class="col-sm-10">
                <input type="number" class="form-control" name="chat_ai_timeout" value="<?php echo intval($conf['chat_ai_timeout'] ?? 12);?>" min="3" max="60">
                <span class="help-block">单次请求最长等待时间，默认 12 秒；超时自动降级，不报错给访客</span>
            </div>
        </div>
        <div class="form-group">
            <label class="col-sm-2 control-label">回复最大长度</label>
            <div class="col-sm-10">
                <input type="number" class="form-control" name="chat_ai_max_len" value="<?php echo intval($conf['chat_ai_max_len'] ?? 300);?>" min="20" max="1000">
                <span class="help-block">模型输出与语料答案的字符上限，默认 300</span>
            </div>
        </div>
        <div class="form-group" style="margin-top:18px;">
            <div class="col-sm-10 col-sm-offset-2" style="border-top:1px solid #eef1f7;padding-top:12px;">
                <h4 style="margin:0 0 4px;color:#6b45d8;"><i class="fa fa-tag"></i> 商品报价</h4>
                <span class="help-block" style="margin:0;">访客问「多少钱 / 价格」时，直接查商品库回复售价；问句里带分类名会更精准。登录账号自动查其可用优惠券并给出券后价，游客不查券。全程查库、不调用模型、不占调用额度。</span>
            </div>
        </div>
        <div class="form-group">
            <label class="col-sm-2 control-label">启用商品报价</label>
            <div class="col-sm-10">
                <select class="form-control" name="chat_ai_quote_enable">
                    <option value="1" <?php if(($conf['chat_ai_quote_enable'] ?? 1)==1)echo 'selected';?>>开启（默认）</option>
                    <option value="0" <?php if(($conf['chat_ai_quote_enable'] ?? 1)!=1)echo 'selected';?>>关闭</option>
                </select>
                <span class="help-block">关闭后价格问题回到语料 / 敏感词 / 仿写的原流程。自动发给访客仍需开启「自动托管」+ 工作台单会话「AI 托管」；未开时报价只出现在工作台建议区，可一键采用</span>
            </div>
        </div>
        <div class="form-group">
            <label class="col-sm-2 control-label">报价时查优惠券</label>
            <div class="col-sm-10">
                <select class="form-control" name="chat_ai_quote_show_coupon">
                    <option value="1" <?php if(($conf['chat_ai_quote_show_coupon'] ?? 1)==1)echo 'selected';?>>开启（默认）</option>
                    <option value="0" <?php if(($conf['chat_ai_quote_show_coupon'] ?? 1)!=1)echo 'selected';?>>关闭</option>
                </select>
                <span class="help-block">只查该登录账号未使用、未过期、已启用、达门槛且适用于该商品的券，取优惠最多的一张。游客一律不查</span>
            </div>
        </div>
        <div class="form-group">
            <label class="col-sm-2 control-label">商品匹配阈值</label>
            <div class="col-sm-10">
                <input type="text" class="form-control" name="chat_ai_quote_min_sim" value="<?php echo htmlspecialchars($conf['chat_ai_quote_min_sim'] ?? '0.62');?>">
                <span class="help-block">0~1，默认 0.62。调高更严格（更容易回「请说出具体商品名」），调低更容易认错商品</span>
            </div>
        </div>
        <div class="form-group">
            <label class="col-sm-2 control-label">未找到时回复</label>
            <div class="col-sm-10">
                <input type="text" class="form-control" name="chat_ai_quote_nofind" value="<?php echo htmlspecialchars($conf['chat_ai_quote_nofind'] ?? '没有找到和你描述相同的商品，请说出具体的商品名');?>" maxlength="120">
                <span class="help-block">留空恢复默认句。纯文本，不支持 HTML</span>
            </div>
        </div>
        <div class="form-group">
            <label class="col-sm-2 control-label">多个候选时前缀</label>
            <div class="col-sm-10">
                <input type="text" class="form-control" name="chat_ai_quote_ambiguous" value="<?php echo htmlspecialchars($conf['chat_ai_quote_ambiguous'] ?? '找到几个相近的商品');?>" maxlength="60">
                <span class="help-block">匹配到多个分数接近的商品时，会列出前 3 个名字并请访客说具体商品名</span>
            </div>
        </div>
            <div class="form-group" style="margin-top:18px;">
                <div class="col-sm-10 col-sm-offset-2">
                    <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> 保存 AI 设置</button>
                    <a href="set.php?mod=chat" class="btn btn-default" style="margin-left:8px;">返回客服设置</a>
                </div>
            </div>
        </form>
    </div>
</div>
<?php include "./foot.php";?>
