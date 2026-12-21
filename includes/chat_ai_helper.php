<?php
// 客服 AI 助手

if (!function_exists('chat_ai_conf')) {

function chat_ai_conf($k, $default)
{
    global $conf;
    return isset($conf[$k]) && $conf[$k] !== '' ? $conf[$k] : $default;
}

function chat_ai_mb_len($s) { return function_exists('mb_strlen') ? mb_strlen((string)$s, 'UTF-8') : strlen((string)$s); }
function chat_ai_mb_sub($s, $n) { return function_exists('mb_substr') ? mb_substr((string)$s, 0, $n, 'UTF-8') : substr((string)$s, 0, $n); }
function chat_ai_mb_lower($s) { return function_exists('mb_strtolower') ? mb_strtolower((string)$s, 'UTF-8') : strtolower((string)$s); }

// 归一化：去空白、去标点、转小写
function chat_ai_norm($s)
{
    $s = chat_ai_mb_lower(trim((string)$s));
    $s = preg_replace('/\s+/u', '', $s);
    $s = preg_replace('/[，。！？、；：""\'\'（）\[\]【】,.!?;:()~～\-\/\\\\*#<>]/u', '', $s);
    return (string)$s;
}

// 中文二元切分集合
function chat_ai_grams($s)
{
    $s = chat_ai_norm($s);
    $out = array();
    $len = chat_ai_mb_len($s);
    if ($len === 0) return $out;
    if ($len === 1) { $out[$s] = 1; return $out; }
    for ($i = 0; $i < $len - 1; $i++) {
        $g = function_exists('mb_substr') ? mb_substr($s, $i, 2, 'UTF-8') : substr($s, $i * 2, 2);
        $out[$g] = 1;
    }
    return $out;
}

// 语义槽表：把同一个意思的不同说法归一到同一标记
function chat_ai_syn_groups()
{
    return array(
        'WHY'   => array('为什么','为啥','为嘛','为何','啥原因','什么原因','怎么回事','怎么','怎样','咋'),
        'CANT'  => array('用不了','不能用','没法用','用不起','使不了','不好使','用不上','没法使','用不来','用不成','打不开','不管用','没反应','失效','不行'),
        'CARD'  => array('卡密','卡号','兑换码','激活码','密码','密钥','cdk','卡','密'),
        'DONEQ' => array('好了没有','好了吗','好了没','好了么','好了嘛','行了吗','行没','搞定没','弄好了吗','可以了吗','能用了吗','好了不'),
        'WAIT'  => array('稍等一下','稍等下','等一下','稍等','等会儿','等会','等下','马上'),
        'LOOK'  => array('看一下','核实一下','确认一下','检查一下','看看是','看下','看看','查一下','查查'),
        'WHERE' => array('怎么找','找不到','在哪','哪里','哪儿'),
        'ORDER' => array('订单号','订单','单号','单子'),
        'REFUND'=> array('退款','退钱','退回','退'),
        'MONEY' => array('多少钱','贵不贵','价格','价钱','费用','多少','贵'),
        'HUMAN' => array('转人工','人工客服','人工','客服','真人'),
        'SEND'  => array('没收到','补发','发货','发了吗','没发'),
    );
}

// 单字集合：完全不依赖字序，这是「顺序变了也能认出来」的主力信号
function chat_ai_charset($s)
{
    $s = chat_ai_norm($s);
    $out = array();
    $n = chat_ai_mb_len($s);
    for ($i = 0; $i < $n; $i++) {
        $c = function_exists('mb_substr') ? mb_substr($s, $i, 1, 'UTF-8') : substr($s, $i, 1);
        $out[$c] = 1;
    }
    return $out;
}

// 抽取语义槽集合
function chat_ai_slots($s)
{
    static $flat = null;
    if ($flat === null) {
        $flat = array();
        foreach (chat_ai_syn_groups() as $tag => $words) {
            foreach ((array)$words as $w) $flat[] = array(chat_ai_norm($w), $tag);
        }
        usort($flat, function($x, $y) {
            return chat_ai_mb_len($y[0]) - chat_ai_mb_len($x[0]);
        });
    }
    $t = chat_ai_norm($s);
    $out = array();
    foreach ($flat as $pair) {
        list($w, $tag) = $pair;
        if ($w === '') continue;
        $hit = function_exists('mb_strpos')
            ? (mb_strpos($t, $w, 0, 'UTF-8') !== false)
            : (strpos($t, $w) !== false);
        if ($hit) $out[$tag] = 1;
    }
    return $out;
}

function chat_ai_jaccard($a, $b)
{
    $i = count(array_intersect_key($a, $b));
    $u = count($a) + count($b) - $i;
    return $u > 0 ? $i / $u : 0.0;
}

// 2-gram Jaccard：保留原来的顺序敏感信号，作为辅证
function chat_ai_bigram_jaccard($na, $nb)
{
    $ga = chat_ai_grams($na); $gb = chat_ai_grams($nb);
    if (empty($ga) || empty($gb)) return 0.0;
    return chat_ai_jaccard($ga, $gb);
}

// 综合相似度（0~1）
function chat_ai_sim($a, $b)
{
    $na = chat_ai_norm($a); $nb = chat_ai_norm($b);
    if ($na === '' || $nb === '') return 0.0;
    if ($na === $nb) return 1.0;

    $jc = chat_ai_jaccard(chat_ai_charset($na), chat_ai_charset($nb));
    $j2 = chat_ai_bigram_jaccard($na, $nb);
    $sa = chat_ai_slots($a); $sb = chat_ai_slots($b);
    $js = chat_ai_jaccard($sa, $sb);
    $shared = count(array_intersect_key($sa, $sb));

    $la = chat_ai_mb_len($na); $lb = chat_ai_mb_len($nb);
    $ratio = ($la > 0 && $lb > 0) ? min($la, $lb) / max($la, $lb) : 0.0;

    $score = 0.55 * $jc + 0.20 * $j2 + 0.25 * $js;

    // A. 语义骨架高度一致（共同槽 >=2 且槽 Jaccard >=0.8）：
    //    哪怕用字几乎不重叠，也是同一个意思换了个说法
    if ($shared >= 2 && $js >= 0.8) $score = max($score, 0.80);
    // B. 槽一致 + 用字接近：同一个意思换了顺序
    if ($shared > 0 && $jc >= 0.55 && $js >= 0.5) $score = max($score, 0.82);
    // C. 包含加成：只在长度比不悬殊时给，避免「卡密」命中一整句
    if ($ratio >= 0.5 && (strpos($na, $nb) !== false || strpos($nb, $na) !== false)) $score = max($score, 0.78);

    // 长度比太小 / 关键槽数量差太多 → 降权
    if ($ratio < 0.5) $score *= 0.80;
    if (abs(count($sa) - count($sb)) >= 2) $score *= 0.65;

    return round(min(1.0, $score), 4);
}

// 是不是同一句回复（用于「不复读」）。
// 不再按文本全等：标点/空格/语气词变化、换几个字、换顺序都算同一句。
function chat_ai_same_reply($a, $b)
{
    $na = chat_ai_norm($a); $nb = chat_ai_norm($b);
    if ($na === '' || $nb === '') return false;
    if ($na === $nb) return true;
    $sa = chat_ai_slots($a); $sb = chat_ai_slots($b);
    $jc = chat_ai_jaccard(chat_ai_charset($na), chat_ai_charset($nb));
    $shared = count(array_intersect_key($sa, $sb));

    // 实体槽（卡密 / 订单 / 钱 / 退款 / 发货 / 位置 / 人工）不一致时，
    // 说明是两件不同的事，不能因为都带「稍等」「看一下」就当成同一句
    $entityTags = array_flip(array('CARD','ORDER','MONEY','REFUND','SEND','WHERE','HUMAN'));
    $ea = array_intersect_key($sa, $entityTags); $eb = array_intersect_key($sb, $entityTags);
    $entityDiff = count(array_diff_key($ea, $eb)) + count(array_diff_key($eb, $ea));
    if ($entityDiff > 0) return chat_ai_sim($a, $b) >= 0.90;

    // 话术骨架一致（如都是「稍等 + 去看一下」）且用字接近 → 同一句
    if ($shared >= 2 && $jc >= 0.5) return true;
    return chat_ai_sim($a, $b) >= 0.85;
}

// 敏感问题：命中即转人工，AI 不回
function chat_ai_is_sensitive($text)
{
    $raw = chat_ai_conf('chat_ai_sensitive',
        '退款,退钱,投诉,赔偿,起诉,订单号,卡密,补发,发货,价格,多少钱,优惠,发票,加我,微信,QQ,支付宝,密码,封号,人工,客服,举报,维权');
    $words = preg_split('/[,，\r\n]+/u', (string)$raw);
    $t = chat_ai_mb_lower((string)$text);
    foreach ((array)$words as $w) {
        $w = trim($w);
        if ($w === '') continue;
        $w = chat_ai_mb_lower($w);
        if (function_exists('mb_strpos')) {
            if (mb_strpos($t, $w, 0, 'UTF-8') !== false) return $w;
        } elseif (strpos($t, $w) !== false) return $w;
    }
    return '';
}

function chat_ai_clean_output($s)
{
    $s = trim((string)$s);
    if ($s === '') return '';
    $s = preg_replace('/```[\s\S]*?```/u', '', $s);
    $s = str_replace(array('```', '**', '__', '###', '##', '#', '> '), '', $s);
    $s = preg_replace('/^\s*(客服|回复|AI|助手|机器人|答案|建议)\s*[:：]\s*/u', '', $s);
    $s = preg_replace('/https?:\/\/\S+/u', '', $s);
    $s = preg_replace('/\/(assets|uploads|template|includes)\/\S+/u', '', $s);
    $s = str_replace(
        array('<', '>', '&', '"', "'", '`'),
        array('＜', '＞', '＆', '「', '」', '·'),
        $s
    );
    $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $s);
    $s = str_replace(array("\r\n", "\r"), "\n", $s);
    $s = preg_replace('/\n{2,}/u', "\n", $s);
    $max = intval(chat_ai_conf('chat_ai_max_len', 300));
    $s = trim(chat_ai_mb_sub($s, $max));
    foreach (array('作为AI', '我是AI', '人工智能助手', '根据您的描述', '语言模型',
                   '这类问题我帮您转人工客服确认一下哈～', '这类问题我帮您转人工客服确认一下哈') as $w) {
        $s = str_replace($w, '', $s);
    }
    return trim($s);
}

// 复用后台 AI 助手已配置的 provider，不引入运维 Agent
function chat_ai_provider()
{
    global $conf;
    if (!defined('AI_GUARD')) define('AI_GUARD', true);
    $p = dirname(__DIR__) . '/admin/ai/providers/registry.php';
    if (!is_file($p)) return array(null, 'AI 助手模块不存在（admin/ai/providers/registry.php）');
    require_once $p;
    try {
        return array(AiRegistry::get($conf), '');
    } catch (Exception $e) {
        return array(null, $e->getMessage());
    } catch (Throwable $e) {
        return array(null, $e->getMessage());
    }
}

function chat_ai_call($provider, $messages, $timeout)
{
    try {
        $resp = $provider->chatOnce($messages, array(), $timeout);
        $txt = isset($resp['choices'][0]['message']['content']) ? $resp['choices'][0]['message']['content'] : '';
        return array(trim((string)$txt), '');
    } catch (Exception $e) {
        return array('', $e->getMessage());
    } catch (Throwable $e) {
        return array('', $e->getMessage());
    }
}

// 每分钟调用上限：默认 30，后台「客服设置 → 每分钟调用上限」可调，0=不限
function chat_ai_rate_check($DB)
{
    $limit = intval(chat_ai_conf('chat_ai_limit', 30));
    if ($limit <= 0) return array(true, '');
    try {
        // 只统计真正调用过模型的请求：话术建议 suggest
        $n = intval($DB->getColumn(
            "SELECT COUNT(*) FROM shua_chat_ai_log WHERE `kind` IN ('suggest','auto') AND create_time > DATE_SUB(NOW(), INTERVAL 1 MINUTE)"
        ));
    } catch (Exception $e) { return array(true, ''); }
    if ($n >= $limit) return array(false, 'AI 调用已达每分钟上限 ' . $limit . ' 次，已自动降级，请稍后再试');
    return array(true, '');
}

function chat_ai_log($DB, $kind, $sid, $ok, $ms, $err = '')
{
    try {
        $DB->exec("INSERT INTO shua_chat_ai_log (`kind`,`session_id`,`ok`,`cost_ms`,`err`,`create_time`) VALUES (?,?,?,?,?,NOW())",
            array((string)$kind, intval($sid), $ok ? 1 : 0, intval($ms), chat_ai_mb_sub($err, 200)));
    } catch (Exception $e) {}
}

// 会话里最近 N 条访客文本（含当前这条，DESC 取回）
function chat_ai_recent_user_texts($DB, $sid, $n = 4)
{
    $n = max(1, min(20, intval($n)));
    try {
        $rows = $DB->getAll("SELECT `content` FROM shua_chat_message WHERE `session_id`=? AND `sender`='user' AND `type`=0 ORDER BY `id` DESC LIMIT " . $n, array(intval($sid)));
    } catch (Exception $e) { return array(); }
    $out = array();
    foreach ((array)$rows as $r) {
        $c = trim((string)$r['content']);
        if ($c !== '') $out[] = $c;
    }
    return $out;
}

// 会话里最近 N 条客服回复文本，用于避免 AI 把刚发过的话再复读一遍
function chat_ai_recent_admin_texts($DB, $sid, $n = 8)
{
    $n = max(1, min(30, intval($n)));
    try {
        $rows = $DB->getAll("SELECT `content` FROM shua_chat_message WHERE `session_id`=? AND `sender`='admin' AND `type`=0 ORDER BY `id` DESC LIMIT " . $n, array(intval($sid)));
    } catch (Exception $e) { return array(); }
    $out = array();
    foreach ((array)$rows as $r) {
        $c = trim((string)$r['content']);
        if ($c !== '') $out[] = $c;
    }
    return $out;
}

// 上下文敏感词：当前问题 + 最近几条访客消息
function chat_ai_context_sensitive($DB, $sid, $question)
{
    $texts = array_merge(array(trim((string)$question)), chat_ai_recent_user_texts($DB, $sid, 3));
    foreach ($texts as $t) {
        $w = chat_ai_is_sensitive($t);
        if ($w !== '') return $w;
    }
    return '';
}

// ② 原话检索（带上下文关联）：当前问题优先，没命中再拿上一轮访客问题检索。
// 解决「为什么我存了问答，追问一句却没用上」——追问会关联回上一轮。
function chat_ai_search_corpus_context($DB, $sid, $question)
{
    $texts = array_merge(array(trim((string)$question)), chat_ai_recent_user_texts($DB, $sid, 4));
    $seen = array(); $best = null;
    foreach ($texts as $q) {
        if ($q === '' || isset($seen[$q])) continue;
        $seen[$q] = 1;
        $hits = chat_ai_search_corpus($DB, $q, 1);
        if (!empty($hits) && ($best === null || $hits[0]['score'] > $best['score'])) $best = $hits[0];
        if ($best && $best['score'] >= 0.8) break;
    }
    return $best; // array 或 null
}

// 写一条 AI 回复（统一入口，保证 is_ai / ai_pending 一致）
function chat_ai_write_reply($DB, $sid, $text, $kind)
{
    try {
        $DB->exec("INSERT INTO shua_chat_message (`session_id`,`sender`,`content`,`type`,`is_ai`,`create_time`) VALUES (?,?,?,0,1,NOW())",
            array(intval($sid), 'admin', $text));
        $DB->exec("UPDATE shua_chat_session SET `last_msg_time`=NOW(), `ai_pending`=1 WHERE `id`=?", array(intval($sid)));
        chat_ai_log($DB, $kind, $sid, 1, 0, '');
        return true;
    } catch (Exception $e) { return false; }
}

// 敏感词自动回复文案：后台可配，默认「请等待人工客服处理」
function chat_ai_sensitive_reply_text($DB)
{
    $t = trim((string)chat_ai_conf('chat_ai_sensitive_reply', '请等待人工客服处理'));
    // 前台挂件不转义消息内容，工作台又会 cwEsc：统一删危险字符，两边都安全
    $t = str_replace(array('<', '>', '&', '"', "'", "\r", "\n"), '', $t);
    $t = preg_replace('/\s+/u', ' ', $t);
    $t = trim($t);
    if ($t === '') $t = '请等待人工客服处理';
    return chat_ai_mb_sub($t, 100);
}

function chat_ai_reply_sensitive($DB, $sid, $word)
{
    $text = chat_ai_sensitive_reply_text($DB);
    foreach (chat_ai_recent_admin_texts($DB, $sid, 8) as $a) {
        if (chat_ai_same_reply($a, $text)) return 'dup';
    }
    $ok = chat_ai_write_reply($DB, $sid, $text, 'sensitive_reply');
    if ($ok) chat_ai_log($DB, 'sensitive', $sid, 1, 0, '命中「'.$word.'」，已回复固定文案');
    return $ok ? 'replied' : 'failed';
}

// ② 原话检索
function chat_ai_search_corpus($DB, $q, $top = 3)
{
    $th = floatval(chat_ai_conf('chat_ai_min_sim', 0.42));
    if ($th <= 0) $th = 0.42;
    try {
        $rows = $DB->getAll("SELECT `id`,`question`,`answer`,`source`,`quality` FROM shua_chat_corpus ORDER BY `quality` DESC, `hit_count` DESC LIMIT 500");
    } catch (Exception $e) { return array(); }
    $scored = array();
    foreach ((array)$rows as $r) {
        $s = chat_ai_sim($q, $r['question']);
        if ($s >= $th) {
            $scored[] = array(
                'id'      => intval($r['id']),
                'question'=> (string)$r['question'],
                'answer'  => (string)$r['answer'],
                'source'  => intval($r['source']),
                'quality' => intval($r['quality']),
                'score'   => round($s, 3),
            );
        }
    }
    usort($scored, function($a, $b) {
        if ($b['score'] == $a['score']) return $b['quality'] - $a['quality'];
        return ($b['score'] > $a['score']) ? 1 : -1;
    });
    $out = array_slice($scored, 0, intval($top));
    foreach ($out as $o) {
        try { $DB->exec("UPDATE shua_chat_corpus SET `hit_count`=`hit_count`+1 WHERE `id`=?", array($o['id'])); } catch (Exception $e) {}
    }
    return $out;
}

// few-shot 范文：优先优质语料
function chat_ai_fewshot($DB, $n)
{
    $n = max(1, min(30, intval($n)));
    try {
        $rows = $DB->getAll("SELECT `question`,`answer` FROM shua_chat_corpus WHERE `quality`=1 ORDER BY `hit_count` DESC LIMIT " . $n);
        if (empty($rows)) $rows = $DB->getAll("SELECT `question`,`answer` FROM shua_chat_corpus ORDER BY `id` DESC LIMIT " . $n);
    } catch (Exception $e) { return array(); }
    return (array)$rows;
}

// 当前会话最近 N 条纯文本
function chat_ai_context($DB, $sid, $n)
{
    $n = max(0, min(40, intval($n)));
    if ($n === 0) return array();
    try {
        $rows = $DB->getAll("SELECT `sender`,`content`,`is_ai` FROM shua_chat_message WHERE `session_id`=? AND `type`=0 ORDER BY `id` DESC LIMIT " . $n, array(intval($sid)));
    } catch (Exception $e) { return array(); }
    return array_reverse((array)$rows);
}

// 组装 few-shot + 上下文的 messages
function chat_ai_messages($DB, $sid, $question)
{
    $sys = "你是本站在线客服。请严格模仿下列真人客服的说话方式：简短、口语、亲切，"
         . "会用哈、啦、呢、～这类语气词，不要客套长句，不要书面语腔调。\n"
         . "硬性规则：\n"
         . "1. 只输出要发给访客的那一句话，不要加客服：或回复：等前缀，不要解释、不要分点。\n"
         . "2. 严禁编造订单号、金额、发货时间、优惠、赔偿、退款结果，严禁承诺任何具体处理动作。\n"
         . "3. 遇到退款、投诉、价格、卡密、订单号等敏感问题，只回复这一句：" . chat_ai_sensitive_reply_text($DB) . "（不要加任何别的字、不要解释）。\n"
         . "4. 不要用 Markdown、表情符号、链接、引号把整句包起来。\n"
         . "5. 不超过 80 个字。\n\n===== 真人客服话术范例 =====\n";
    foreach (chat_ai_fewshot($DB, chat_ai_conf('chat_ai_fewshot', 8)) as $p) {
        $sys .= "访客：" . $p['question'] . "\n客服：" . $p['answer'] . "\n";
    }
    $sys .= "===== 范例结束 =====\n";
    $msgs = array(array('role' => 'system', 'content' => $sys));
    foreach (chat_ai_context($DB, $sid, chat_ai_conf('chat_ai_ctx', 10)) as $m) {
        $role = ($m['sender'] === 'admin') ? 'assistant' : 'user';
        $msgs[] = array('role' => $role, 'content' => (string)$m['content']);
    }
    $last = end($msgs);
    if ($last['role'] !== 'user') $msgs[] = array('role' => 'user', 'content' => (string)$question);
    return $msgs;
}


// 商品报价（确定性查库，不调用模型）

// 商品名/券名来自数据库，前台挂件不转义消息内容，统一删危险字符
function chat_ai_plain($s, $max = 60)
{
    $s = str_replace(array('<', '>', '&', '"', "'", "\r", "\n", "\t"), '', (string)$s);
    $s = preg_replace('/\s+/u', ' ', $s);
    return chat_ai_mb_sub(trim($s), intval($max));
}

// 是不是在问商品价格
function chat_ai_is_price_query($q)
{
    $t = chat_ai_mb_lower((string)$q);
    // 退款/售后/账号类问题优先交给敏感词分支，别当成报价
    // 只排除真正的售后意图；「卡密/密码/封号」常出现在商品名里，不能拦
    $block = array('退款','退钱','投诉','赔偿','起诉','发票','举报','维权',
                   '补发','发货','订单号','解封','转人工','人工客服');
    foreach ($block as $w) {
        if ($t !== '' && strpos($t, $w) !== false) return false;
    }
    $words = array('多少钱','什么价','啥价','怎么卖','售价','报价','单价',
                   '几块钱','几块','多少米','贵不贵','价位','多少元','价格','价钱','价格多少');
    foreach ($words as $w) {
        if ($t !== '' && strpos($t, $w) !== false) return true;
    }
    return false;
}

// 把价格意图词剥掉，得到商品核心词（用于「商品名包含问句」的反向命中）
function chat_ai_strip_price_words($nq)
{
    $words = array('多少钱','什么价格','什么价','价格多少','多少钱啊','啥价格','怎么卖',
                   '售价','报价','单价','几块钱','几块','多少米','贵不贵','价位',
                   '多少元','价格','价钱','这个','那个','请问','我想买','我想问',
                   '问一下','咨询一下','现在','请问一下',
                   '这类的','这类','分类','里的','里面','中的','类','的');
    $t = (string)$nq;
    foreach ($words as $w) {
        $n = chat_ai_norm($w);
        if ($n !== '') $t = str_replace($n, '', $t);
    }
    return trim($t);
}

// 问句里提到的分类（名字归一化后是问句的子串即命中，>=2 字）
function chat_ai_match_classes($DB, $q)
{
    $nq = chat_ai_norm($q);
    if ($nq === '') return array();
    try {
        $rows = $DB->getAll("SELECT `cid`,`name` FROM pre_class WHERE `active`=1 ORDER BY `sort` ASC, `cid` ASC LIMIT 500");
    } catch (Exception $e) { return array(); }
    $out = array();
    foreach ((array)$rows as $r) {
        $n = chat_ai_norm($r['name']);
        if (chat_ai_mb_len($n) < 2) continue;
        if (strpos($nq, $n) !== false) $out[intval($r['cid'])] = chat_ai_plain($r['name'], 20);
    }
    return $out;
}

// 上架商品（跟随系统表前缀，只取报价需要的列）
function chat_ai_goods_rows($DB)
{
    try {
        return $DB->getAll("SELECT `tid`,`cid`,`name`,`price`,`prid` FROM pre_tools WHERE `active`=1 AND `close`<>1 ORDER BY `sort` ASC, `tid` ASC LIMIT 3000");
    } catch (Exception $e) { return array(); }
}

// 从问句里找商品。返回 status
function chat_ai_find_goods($DB, $q)
{
    $nq      = chat_ai_norm($q);
    $classes = chat_ai_match_classes($DB, $q);
    $cidlist = array_keys($classes);
    // 带上分类时，先把分类名从问句里剥掉，剩下的才是真正的商品描述。
    // 例：「会员类的QQ会员多少钱」→ 剥「会员」和「多少钱」→「QQ会员」
    $nqBase = $nq;
    foreach ($classes as $cn) {
        $nc = chat_ai_norm($cn);
        if ($nc === '') continue;
        // 只剥第一次出现：分类名往往也出现在商品名里
        // （「会员」类的「QQ会员」），全删会把商品描述一起吃掉
        $pos = strpos($nqBase, $nc);
        if ($pos !== false) {
            $nqBase = substr($nqBase, 0, $pos) . substr($nqBase, $pos + strlen($nc));
        }
    }
    $core  = chat_ai_strip_price_words($nqBase);
    $rows  = chat_ai_goods_rows($DB);
    if (empty($rows)) return array('status' => 'empty', 'classes' => $classes);

    $scored = array();
    foreach ((array)$rows as $r) {
        $nn  = chat_ai_norm($r['name']);
        $len = chat_ai_mb_len($nn);
        if ($len < 2) continue;                       // 单字商品名不参与，避免乱命中
        $s = 0.0;
        if ($nq !== '' && strpos($nq, $nn) !== false) {
            // 商品名完整出现在问句里，最可信；名字越长越可信
            $s = 0.74 + min(0.22, $len / 18);
        } elseif ($core !== '' && chat_ai_mb_len($core) >= 2 && strpos($nn, $core) !== false) {
            // 「QQ会员多少钱」→ 剩下「QQ会员」被「QQ会员月卡」包含
            $s = 0.70 + min(0.20, chat_ai_mb_len($core) / 18);
        } else {
            // 问句剥完价格词后什么都没剩（只问「多少钱」），不让相似度乱认商品
            $s = ($core !== '' && chat_ai_mb_len($core) >= 2)
                ? max(chat_ai_sim($r['name'], $core), chat_ai_sim($r['name'], $q)) * 0.92 : 0.0;
        }
        if ($cidlist) {
            // 分类是「更精准」的加权项，不是硬过滤：访客可能说错分类，
            // 商品名/核心词已明确命中的不降级，只有靠相似度兜底猜的才降权
            if (in_array(intval($r['cid']), $cidlist, true)) $s += 0.12;
            elseif ($s < 0.70) $s *= 0.72;
        }
        $scored[] = array('row' => $r, 'score' => round(min(1.0, $s), 4),
                          'name' => chat_ai_plain($r['name'], 60));
    }
    if (empty($scored)) return array('status' => 'empty', 'classes' => $classes);
    usort($scored, function($a, $b) {
        if ($b['score'] == $a['score']) return intval($a['row']['tid']) - intval($b['row']['tid']);
        return ($b['score'] > $a['score']) ? 1 : -1;
    });

    $top = $scored[0];
    $th  = floatval(chat_ai_conf('chat_ai_quote_min_sim', 0.62));
    if ($th <= 0) $th = 0.62;
    if ($top['score'] < $th) return array('status' => 'none', 'classes' => $classes);

    // 分数咬得很近 → 列候选让用户挑，不猜一个错的
    if (isset($scored[1]) && $scored[1]['score'] >= $th
        && ($top['score'] - $scored[1]['score']) < 0.07) {
        $names = array();
        for ($i = 0; $i < min(3, count($scored)); $i++) {
            if ($scored[$i]['score'] < $th) break;
            $names[] = $scored[$i]['name'];
        }
        return array('status' => 'ambiguous', 'candidates' => $names, 'classes' => $classes);
    }

    $class = '';
    if (isset($classes[intval($top['row']['cid'])])) $class = $classes[intval($top['row']['cid'])];
    return array('status' => 'found', 'goods' => $top['row'], 'name' => $top['name'],
                 'score' => $top['score'], 'class' => $class, 'classes' => $classes);
}

// 商品售价：基础价 + 加价模板 + 分站价（对齐 lib\Price）
function chat_ai_goods_price($DB, $row, $zid)
{
    $base  = round(floatval($row['price']), 2);
    $price = $base;
    $prid  = intval($row['prid']);
    if ($prid > 0) {
        try { $tpl = $DB->getRow("SELECT `kind`,`p_0` FROM pre_price WHERE `id`=? LIMIT 1", array($prid)); }
        catch (Exception $e) { $tpl = null; }
        if ($tpl) {
            if (intval($tpl['kind']) === 1) $price = round($base + floatval($tpl['p_0']), 2);
            else $price = round($base * floatval($tpl['p_0']), 2);
        }
    }
    if ($zid > 1) {
        try { $sp = $DB->getRow("SELECT `price`,`del` FROM pre_site_price WHERE `zid`=? AND `tid`=? LIMIT 1",
                                array(intval($zid), intval($row['tid']))); }
        catch (Exception $e) { $sp = null; }
        if ($sp && intval($sp['del']) === 0 && floatval($sp['price']) > 0) {
            $price = round(floatval($sp['price']), 2);
        }
    }
    if ($price <= 0) $price = $base;
    return round($price, 2);
}

// 券是否适用于该商品：0全部 1指定分类 2指定商品
function chat_ai_coupon_scope($c, $tid, $cid)
{
    $scope = intval($c['scope']);
    if ($scope === 0) return true;
    $ids = preg_split('/[,，\s]+/u', (string)$c['scope_ids']);
    if (!$ids) return false;
    $ids = array_map('intval', $ids);
    if ($scope === 1) return in_array(intval($cid), $ids, true);
    if ($scope === 2) return in_array(intval($tid), $ids, true);
    return false;
}

// 优惠金额，逐条对齐 lib\Coupon::calcDiscount
function chat_ai_coupon_discount($c, $amount)
{
    $amount = round(floatval($amount), 2);
    if ($amount <= 0) return 0;
    $type  = intval($c['type']);
    $value = floatval($c['value']);
    if ($value <= 0) return 0;
    $min = floatval($c['min_amount']);
    if ($min > 0 && $amount < $min) return 0;       // 没到门槛
    $d = 0;
    if ($type === 1) {                               // 折扣券 8.5 = 85折
        $rate = $value / 10;
        if ($rate <= 0 || $rate >= 10) return 0;
        $d = $amount * (1 - $rate);
        $max = floatval($c['max_discount']);
        if ($max > 0 && $d > $max) $d = $max;
    } else {                                        // 0满减 / 2现金
        $d = $value;
    }
    if ($d > $amount) $d = $amount;
    if ($d < 0) $d = 0;
    return round($d, 2);
}

// 该账号对本商品「最划算」的一张可用券；游客 / 无券返回 null
function chat_ai_best_coupon($DB, $userid, $tid, $cid, $price)
{
    $userid = intval($userid);
    if ($userid <= 0 || $price <= 0) return null;
    try {
        $rows = $DB->getAll(
            "SELECT uc.`ucid`, uc.`expire_time`, c.`name`, c.`type`, c.`value`, c.`min_amount`,
                    c.`max_discount`, c.`scope`, c.`scope_ids`, c.`active`, c.`start_time`, c.`end_time`
             FROM pre_user_coupons uc LEFT JOIN pre_coupons c ON uc.`cid`=c.`cid`
             WHERE uc.`userid`=? AND uc.`status`=0 LIMIT 200", array($userid));
    } catch (Exception $e) { return null; }
    if (!$rows) return null;
    $now = time(); $best = null;
    foreach ((array)$rows as $r) {
        if (intval($r['active']) !== 1) continue;                     // 券已停用
        $st = (string)$r['start_time']; $et = (string)$r['end_time'];
        if ($st !== '' && $st !== '0000-00-00 00:00:00' && strtotime($st) > $now) continue;
        if ($et !== '' && $et !== '0000-00-00 00:00:00' && strtotime($et) < $now) continue;
        $ex = (string)$r['expire_time'];
        if ($ex !== '' && $ex !== '0000-00-00 00:00:00' && strtotime($ex) < $now) continue;
        if (!chat_ai_coupon_scope($r, $tid, $cid)) continue;
        $d = chat_ai_coupon_discount($r, $price);
        if ($d <= 0) continue;
        if (!$best || $d > $best['discount']) {
            $best = array('name' => chat_ai_plain($r['name'], 30), 'discount' => $d,
                          'pay' => round(max(0, $price - $d), 2));
        }
    }
    return $best;
}

// 组装报价文本；返回 '' 表示不是报价意图 / 功能关闭
function chat_ai_quote_text($DB, $sid, $q)
{
    if (intval(chat_ai_conf('chat_ai_quote_enable', 1)) !== 1) return '';
    if (!chat_ai_is_price_query($q)) return '';

    // 会话里的登录账号：zid / user_id 同值，就是 user_coupons.userid
    $zid = 0;
    try {
        $s = $DB->getRow("SELECT `zid`,`user_id` FROM shua_chat_session WHERE `id`=? LIMIT 1", array(intval($sid)));
        if ($s) { $zid = intval($s['zid']); if ($zid <= 0) $zid = intval($s['user_id']); }
    } catch (Exception $e) { $zid = 0; }

    $nofind = trim((string)chat_ai_conf('chat_ai_quote_nofind', '没有找到和你描述相同的商品，请说出具体的商品名'));
    if ($nofind === '') $nofind = '没有找到和你描述相同的商品，请说出具体的商品名';
    $f = chat_ai_find_goods($DB, $q);
    if ($f['status'] === 'empty' || $f['status'] === 'none') return chat_ai_plain($nofind, 120);
    if ($f['status'] === 'ambiguous') {
        $pre = trim((string)chat_ai_conf('chat_ai_quote_ambiguous', '找到几个相近的商品'));
        if ($pre === '') $pre = '找到几个相近的商品';
        return chat_ai_plain($pre . '：' . implode('、', $f['candidates']) . '，请说出具体的商品名', 160);
    }

    $row   = $f['goods'];
    $price = chat_ai_goods_price($DB, $row, $zid);
    $head  = ($f['class'] !== '' ? '【' . $f['class'] . '】' : '') . '【' . $f['name'] . '】';
    $text  = $head . '当前售价 ¥' . number_format($price, 2, '.', '');

    // 游客不查券；登录账号才查，且只展示真正可用的
    if ($zid > 0 && intval(chat_ai_conf('chat_ai_quote_show_coupon', 1)) === 1) {
        $c = chat_ai_best_coupon($DB, $zid, intval($row['tid']), intval($row['cid']), $price);
        if ($c) {
            $text .= '；你有「' . $c['name'] . '」，用券后 ¥' . number_format($c['pay'], 2, '.', '')
                   . '（省 ¥' . number_format($c['discount'], 2, '.', '') . '）';
        } else {
            $text .= '，你的账号暂时没有可用优惠券';
        }
    }
    return chat_ai_plain($text, 240);
}

// ① + ② 主入口：给工作台的建议（不写消息表）
// 命中真人原话时默认不调模型（省钱），可传 force=1 强制再生成一条仿写。
function chat_ai_suggest($DB, $sid, $question, $force = false)
{
    if (intval(chat_ai_conf('chat_ai_enable', 1)) !== 1) {
        return array('code' => -1, 'msg' => 'AI 辅助未开启', 'items' => array());
    }
    $q = trim((string)$question);
    if ($q === '') return array('code' => -1, 'msg' => '访客消息为空', 'items' => array());

    // ⓪ 商品报价：实时查库，优先于敏感词（「价格/多少钱」本身在敏感词表里）。
    //    工作台这里只给建议，客服可一键采用；是否自动发给访客由托管开关决定。
    $quote = chat_ai_quote_text($DB, $sid, $q);
    if ($quote !== '') {
        return array('code' => 0, 'tier' => 0,
            'items' => array(array('type' => 'quote', 'label' => '商品报价',
                                   'text' => $quote, 'score' => 0, 'id' => 0, 'quality' => 0)),
            'note' => '按商品库实时查价（含分类精准匹配 / 账号优惠券），未调用模型',
            'quote' => 1);
    }

    // 敏感问题：直接给确定性的等待提示，不调模型（也不占每分钟额度）
    $sw0 = chat_ai_is_sensitive($q);
    if ($sw0 !== '') {
        return array('code' => 0, 'tier' => 0,
            'items' => array(array('type' => 'notice', 'label' => '人工等待提示',
                                   'text' => chat_ai_sensitive_reply_text($DB),
                                   'score' => 0, 'id' => 0, 'quality' => 0)),
            'note' => '命中敏感词「'.$sw0.'」，自动托管会回复固定提示，建议人工确认后再回复',
            'sensitive' => $sw0);
    }

    $items = array();
    $corpus = chat_ai_search_corpus($DB, $q, 3);
    foreach ($corpus as $r) {
        $items[] = array('type' => 'corpus', 'label' => '真人原话', 'text' => $r['answer'],
                         'score' => $r['score'], 'id' => $r['id'], 'quality' => $r['quality']);
    }
    if (!$force && !empty($items)) {
        return array('code' => 0, 'tier' => 2, 'items' => $items,
                     'note' => '命中真人原话，未调用大模型（0 成本）', 'sensitive' => chat_ai_is_sensitive($q));
    }

    list($ok, $err) = chat_ai_rate_check($DB);
    if (!$ok) return array('code' => 0, 'tier' => 2, 'items' => $items, 'note' => $err, 'limited' => 1);
    list($provider, $perr) = chat_ai_provider();
    if (!$provider) {
        return array('code' => 0, 'tier' => empty($items) ? 0 : 2, 'items' => $items,
                     'note' => $perr, 'no_key' => 1);
    }

    $t0 = microtime(true);
    list($raw, $cerr) = chat_ai_call($provider, chat_ai_messages($DB, $sid, $q), intval(chat_ai_conf('chat_ai_timeout', 12)));
    $ms = round((microtime(true) - $t0) * 1000);
    $clean = chat_ai_clean_output($raw);
    chat_ai_log($DB, 'suggest', $sid, $clean !== '' ? 1 : 0, $ms, $cerr);
    if ($clean !== '') {
        $items[] = array('type' => 'ai', 'label' => 'AI 仿写', 'text' => $clean,
                         'score' => null, 'id' => 0, 'quality' => 0);
    }
    return array(
        'code' => 0,
        'tier' => !empty($corpus) ? 2 : 1,
        'items' => $items,
        'note' => $clean === '' ? ($cerr !== '' ? $cerr : '模型未返回可用内容') : '',
        'cost_ms' => $ms,
        'sensitive' => chat_ai_is_sensitive($q),
    );
}

// 从历史消息抽取「访客问 → 人工客服答」配对，重建语料库
function chat_ai_corpus_build($DB)
{
    try {
        $rows = $DB->getAll("SELECT `session_id`,`sender`,`content`,`is_ai` FROM shua_chat_message WHERE `type`=0 ORDER BY `id` ASC LIMIT 20000");
    } catch (Exception $e) { return 0; }
    $last = array(); $n = 0;
    foreach ((array)$rows as $m) {
        $sid = $m['session_id'];
        $c = trim((string)$m['content']);
        $bad = ($c === '' || strpos($c, '【系统】') === 0 || strpos($c, '【订单信息】') !== false
                || strpos($c, '/assets/') === 0 || preg_match('/^https?:\/\//i', $c));
        if ($m['sender'] === 'user') {
            $last[$sid] = $bad ? '' : chat_ai_mb_sub($c, 200);
            continue;
        }
        $q = isset($last[$sid]) ? $last[$sid] : '';
        $last[$sid] = '';
        if ($bad || $q === '' || chat_ai_norm($c) === chat_ai_norm($q)) continue;
        if (intval($m['is_ai']) === 1) continue; // 不学 AI 自己生成的话
        if (chat_ai_mb_len($c) < 2 || chat_ai_mb_len($c) > 300) continue;
        if (preg_match('/^[a-zA-Z0-9_\-\/.]+\.(jpg|jpeg|png|gif|webp|mp4)$/i', $c)) continue;
        $hash = md5($q . '|' . $c);
        try {
            $DB->exec("INSERT INTO shua_chat_corpus (`qhash`,`question`,`answer`,`source`,`quality`,`create_time`) VALUES (?,?,?,1,0,NOW()) ON DUPLICATE KEY UPDATE `answer`=VALUES(`answer`)",
                array($hash, $q, chat_ai_mb_sub($c, 300)));
            $n++;
        } catch (Exception $e) {}
    }
    return $n;
}

// 客服采纳 / 手工录入回喂语料
function chat_ai_corpus_add($DB, $q, $a, $quality, $admin)
{
    $q = trim(chat_ai_mb_sub($q, 200)); $a = trim(chat_ai_mb_sub($a, 300));
    if ($q === '' || $a === '') return false;
    $hash = md5($q . '|' . $a);
    try {
        return $DB->exec("INSERT INTO shua_chat_corpus (`qhash`,`question`,`answer`,`source`,`quality`,`admin_user`,`create_time`) VALUES (?,?,?,3,?,?,NOW()) ON DUPLICATE KEY UPDATE `quality`=VALUES(`quality`)",
            array($hash, $q, $a, $quality ? 1 : 0, (string)$admin));
    } catch (Exception $e) { return false; }
}

// ③ 入队：访客发消息后调用
function chat_ai_enqueue($DB, $sid, $msg_id, $question, $type = 0)
{
    if (intval(chat_ai_conf('chat_ai_auto', 0)) !== 1 || intval(chat_ai_conf('chat_ai_enable', 1)) !== 1) return '';
    if (intval($type) !== 0) return '';
    try {
        $s = $DB->getRow("SELECT `status`,`ai_enabled` FROM shua_chat_session WHERE `id`=? LIMIT 1", array(intval($sid)));
    } catch (Exception $e) { return ''; }
    if (!$s || intval($s['status']) !== 1 || intval($s['ai_enabled']) !== 1) return '';
    $q = trim((string)$question);
    if ($q === '') return '';

    // ⓪ 商品报价：确定性数据查询，排在语料/敏感词/模型之前。
    //    命中即写一条 admin 消息（is_ai=1，工作台标 AI 待复核），不入队、不调模型。
    $quote = chat_ai_quote_text($DB, $sid, $q);
    if ($quote !== '') {
        $dup = false;
        foreach (chat_ai_recent_admin_texts($DB, $sid, 6) as $a) {
            if (chat_ai_same_reply($a, $quote)) { $dup = true; break; }
        }
        if (!$dup) chat_ai_write_reply($DB, $sid, $quote, 'quote');
        return 'quote';
    }

    // ① 语料优先：真人确认过的话术可信，敏感词不拦它。
    //    当前问题 + 上一轮问题都参与检索，追问也能命中。
    $best = chat_ai_search_corpus_context($DB, $sid, $q);
    if ($best) {
        $ans = chat_ai_clean_output($best['answer']);
        if ($ans !== '') {
            $dup = false;
            foreach (chat_ai_recent_admin_texts($DB, $sid, 8) as $a) {
                if (chat_ai_same_reply($a, $ans)) { $dup = true; break; }
            }
            if (!$dup) {
                return chat_ai_write_reply($DB, $sid, $ans, 'auto_corpus') ? 'corpus' : '';
            }
            // 命中但本会话刚发过同一句（含换字/换序）：不复读，也不交给模型自由发挥
            return 'corpus_dup';
        }
    }

    // ② 语料没命中才检查敏感词（含上下文）：
    //    不让模型自由发挥，直接回一句确定性的「请等待人工客服处理」（后台可配）。
    //    写 admin 消息 → 访客看得到；ai_pending=1 → 工作台标「AI 待复核」。
    $sw = chat_ai_context_sensitive($DB, $sid, $q);
    if ($sw !== '') {
        chat_ai_reply_sensitive($DB, $sid, $sw);
        return 'sensitive';
    }

    // ③ 入队，交给模型仿写
    try {
        $DB->exec("INSERT IGNORE INTO shua_chat_ai_queue (`session_id`,`user_msg_id`,`question`,`status`,`create_time`) VALUES (?,?,?,0,NOW())",
            array(intval($sid), intval($msg_id), chat_ai_mb_sub($q, 500)));
        return 'queued';
    } catch (Exception $e) { return ''; }
}

// ③ 消费队列：由前台 act=get 的 3 秒轮询触发（访客页面开着才需要回复）。
// 每次只处理 1 条，UPDATE ... status=0 抢占防并发重复回复。
function chat_ai_process_queue($DB, $sid)
{
    if (intval(chat_ai_conf('chat_ai_auto', 0)) !== 1) return array('done' => 0);
    $sid = intval($sid);
    // 回收卡死在处理中的任务
    try {
        $DB->exec("UPDATE shua_chat_ai_queue SET `status`=0 WHERE `session_id`=? AND `status`=1 AND `create_time` < DATE_SUB(NOW(), INTERVAL 2 MINUTE)", array($sid));
        $q = $DB->getRow("SELECT * FROM shua_chat_ai_queue WHERE `session_id`=? AND `status`=0 ORDER BY `id` ASC LIMIT 1", array($sid));
    } catch (Exception $e) { return array('done' => 0); }
    if (!$q) return array('done' => 0);

    try {
        $lock = $DB->exec("UPDATE shua_chat_ai_queue SET `status`=1 WHERE `id`=? AND `status`=0", array($q['id']));
        if ($lock === false || intval($DB->getColumn("SELECT ROW_COUNT()")) === 0) return array('done' => 0);
    } catch (Exception $e) { return array('done' => 0); }

    $skip = function($reason) use ($DB, $q) {
        try { $DB->exec("UPDATE shua_chat_ai_queue SET `status`=3, `reason`=?, `handle_time`=NOW() WHERE `id`=?", array(chat_ai_mb_sub($reason, 200), $q['id'])); } catch (Exception $e) {}
        return array('done' => 0, 'reason' => $reason);
    };

    // 二次校验：客服可能已接管 / 会话已关闭 / 敏感词中途命中
    try {
        $s = $DB->getRow("SELECT `status`,`ai_enabled` FROM shua_chat_session WHERE `id`=? LIMIT 1", array($sid));
    } catch (Exception $e) { $s = null; }
    if (!$s || intval($s['status']) !== 1 || intval($s['ai_enabled']) !== 1) return $skip('会话已关闭或客服已接管');
    // ⓪ 报价与入队前保持一致，避免开关中途变化漏回
    $quote = chat_ai_quote_text($DB, $sid, $q['question']);
    if ($quote !== '') {
        chat_ai_write_reply($DB, $sid, $quote, 'quote');
        $DB->exec("UPDATE shua_chat_ai_queue SET `status`=2, `reason`='商品报价', `handle_time`=NOW() WHERE `id`=?", array($q['id']));
        return array('done' => 1, 'mode' => 'quote');
    }
    // 入队后可能新加了语料：再查一次，命中就直接回真人原话，不再调模型
    $best = chat_ai_search_corpus_context($DB, $sid, $q['question']);
    if ($best) {
        $ans = chat_ai_clean_output($best['answer']);
        if ($ans !== '') {
            $dup = false;
            foreach (chat_ai_recent_admin_texts($DB, $sid, 8) as $a) {
                if (chat_ai_same_reply($a, $ans)) { $dup = true; break; }
            }
            if (!$dup && chat_ai_write_reply($DB, $sid, $ans, 'auto_corpus')) {
                $DB->exec("UPDATE shua_chat_ai_queue SET `status`=2, `reason`='命中真人原话', `handle_time`=NOW() WHERE `id`=?", array($q['id']));
                return array('done' => 1, 'mode' => 'corpus');
            }
        }
    }
    // 上下文里出现敏感词 → 回固定人工等待文案，不调模型
    $sw = chat_ai_context_sensitive($DB, $sid, $q['question']);
    if ($sw !== '') {
        chat_ai_reply_sensitive($DB, $sid, $sw);
        return $skip('敏感词「' . $sw . '」已回复固定文案');
    }

    list($ok, $err) = chat_ai_rate_check($DB);
    if (!$ok) {
        // 限流直接转人工：标记待复核，避免 3 秒轮询无限重试把队列卡死
        try {
            $DB->exec("UPDATE shua_chat_ai_queue SET `status`=3, `reason`=?, `handle_time`=NOW() WHERE `id`=?", array($err, $q['id']));
            $DB->exec("UPDATE shua_chat_session SET `ai_pending`=1 WHERE `id`=?", array($sid));
        } catch (Exception $e) {}
        return array('done' => 0, 'reason' => $err);
    }
    list($provider, $perr) = chat_ai_provider();
    if (!$provider) return $skip($perr);

    $t0 = microtime(true);
    list($raw, $cerr) = chat_ai_call($provider, chat_ai_messages($DB, $sid, $q['question']), intval(chat_ai_conf('chat_ai_timeout', 12)));
    $ms = round((microtime(true) - $t0) * 1000);
    $clean = chat_ai_clean_output($raw);
    chat_ai_log($DB, 'auto', $sid, $clean !== '' ? 1 : 0, $ms, $cerr);
    if ($clean === '') return $skip($cerr !== '' ? $cerr : '模型未返回可用内容');

    try {
        $DB->exec("INSERT INTO shua_chat_message (`session_id`,`sender`,`content`,`type`,`is_ai`,`create_time`) VALUES (?,?,?,0,1,NOW())",
            array($sid, 'admin', $clean));
        $DB->exec("UPDATE shua_chat_session SET `last_msg_time`=NOW(), `ai_pending`=1 WHERE `id`=?", array($sid));
        $DB->exec("UPDATE shua_chat_ai_queue SET `status`=2, `handle_time`=NOW() WHERE `id`=?", array($q['id']));
    } catch (Exception $e) { return $skip('写入消息失败'); }
    return array('done' => 1, 'cost_ms' => $ms);
}

// 统计：语料数 / 优质数 / 今日调用 / 命中率，供设置页显示
function chat_ai_stats($DB)
{
    $r = array('corpus' => 0, 'quality' => 0, 'today' => 0, 'ok' => 0, 'queue' => 0);
    try {
        $r['corpus']  = intval($DB->getColumn("SELECT COUNT(*) FROM shua_chat_corpus"));
        $r['quality'] = intval($DB->getColumn("SELECT COUNT(*) FROM shua_chat_corpus WHERE `quality`=1"));
        $r['today']   = intval($DB->getColumn("SELECT COUNT(*) FROM shua_chat_ai_log WHERE `create_time`>=CURDATE()"));
        $r['ok']      = intval($DB->getColumn("SELECT COUNT(*) FROM shua_chat_ai_log WHERE `create_time`>=CURDATE() AND `ok`=1"));
        $r['queue']   = intval($DB->getColumn("SELECT COUNT(*) FROM shua_chat_ai_queue WHERE `status`=0"));
    } catch (Exception $e) {}
    return $r;
}

} // end function_exists guard
