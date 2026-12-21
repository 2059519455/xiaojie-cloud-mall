<?php
// 经营数据看板（增强版）
// 在后台首页已有统计基础上，重点补充 API 调用量/成功率、支付方式分布、近7日趋势
include("../includes/common.php");
if ($islogin <> 1) exit("<script language='javascript'>window.location.href='./login.php';</script>");
$title = "经营数据看板";
include './head.php';

\lib\OptimizeHelper::initTables($DB);

// 数据范围：默认近7天，可切换 7/14/30 天
$days = isset($_GET['days']) ? intval($_GET['days']) : 7;
if (!in_array($days, [7, 14, 30])) $days = 7;
$todayStart = date('Y-m-d') . ' 00:00:00';
$yesterdayStart = date('Y-m-d', strtotime('-1 day')) . ' 00:00:00';
$rangeStart = date('Y-m-d', strtotime('-' . ($days - 1) . ' days')) . ' 00:00:00';

// 订单与销售额
$orderTotal     = $DB->getColumn("SELECT count(*) FROM shua_orders");
$orderToday     = $DB->getColumn("SELECT count(*) FROM shua_orders WHERE addtime>=:t", [':t' => $todayStart]);
$orderYesterday = $DB->getColumn("SELECT count(*) FROM shua_orders WHERE addtime>=:y AND addtime<:t", [':y' => $yesterdayStart, ':t' => $todayStart]);
$orderDone      = $DB->getColumn("SELECT count(*) FROM shua_orders WHERE status=1");
$orderPending   = $DB->getColumn("SELECT count(*) FROM shua_orders WHERE status=0");

$salesToday     = $DB->getColumn("SELECT COALESCE(SUM(money-cost),0) FROM shua_orders WHERE (status=1 OR status=2) AND addtime>=:t", [':t' => $todayStart]);
$salesYesterday = $DB->getColumn("SELECT COALESCE(SUM(money-cost),0) FROM shua_orders WHERE (status=1 OR status=2) AND addtime>=:y AND addtime<:t", [':y' => $yesterdayStart, ':t' => $todayStart]);
$salesRange     = $DB->getColumn("SELECT COALESCE(SUM(money-cost),0) FROM shua_orders WHERE (status=1 OR status=2) AND addtime>=:r", [':r' => $rangeStart]);

// API 调用统计
$apiToday       = $DB->getColumn("SELECT count(*) FROM shua_api_logs WHERE created_at>=:t", [':t' => $todayStart]);
$apiOkToday     = $DB->getColumn("SELECT count(*) FROM shua_api_logs WHERE created_at>=:t AND status=1", [':t' => $todayStart]);
$apiRange       = $DB->getColumn("SELECT count(*) FROM shua_api_logs WHERE created_at>=:r", [':r' => $rangeStart]);
$apiOkRange     = $DB->getColumn("SELECT count(*) FROM shua_api_logs WHERE created_at>=:r AND status=1", [':r' => $rangeStart]);
$apiAvgCost     = $DB->getColumn("SELECT ROUND(AVG(cost_time),0) FROM shua_api_logs WHERE created_at>=:r", [':r' => $rangeStart]);
$apiSuccessRate = $apiRange > 0 ? round($apiOkRange / $apiRange * 100, 1) : 0;

// 热门 API 动作 TOP5
$apiActs = $DB->getAll("SELECT act, count(*) AS cnt, SUM(CASE WHEN status=1 THEN 1 ELSE 0 END) AS ok
                        FROM shua_api_logs WHERE created_at>=:r GROUP BY act ORDER BY cnt DESC LIMIT 5", [':r' => $rangeStart]);

// 失败原因 TOP5
$apiErrors = $DB->getAll("SELECT error_msg, count(*) AS cnt FROM shua_api_logs
                          WHERE created_at>=:r AND status=0 AND error_msg<>'' GROUP BY error_msg ORDER BY cnt DESC LIMIT 5", [':r' => $rangeStart]);

// 支付方式分布（今日成交额按 type）
$payTypes = $DB->getAll("SELECT type, ROUND(SUM(money),2) AS amt, count(*) AS cnt
                         FROM shua_pay WHERE status=1 AND addtime>=:t GROUP BY type ORDER BY amt DESC", [':t' => $todayStart]);

// 近 N 日订单/API 趋势
$trend = [];
for ($i = $days - 1; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $dStart = $d . ' 00:00:00';
    $dEnd = $d . ' 23:59:59';
    $trend[] = [
        'date' => date('m-d', strtotime("-$i days")),
        'orders' => intval($DB->getColumn("SELECT count(*) FROM shua_orders WHERE addtime>=:a AND addtime<=:b", [':a' => $dStart, ':b' => $dEnd])),
        'api' => intval($DB->getColumn("SELECT count(*) FROM shua_api_logs WHERE created_at>=:a AND created_at<=:b", [':a' => $dStart, ':b' => $dEnd])),
        'sales' => round(floatval($DB->getColumn("SELECT COALESCE(SUM(money-cost),0) FROM shua_orders WHERE (status=1 OR status=2) AND addtime>=:a AND addtime<=:b", [':a' => $dStart, ':b' => $dEnd])), 2),
    ];
}

$chartOrders = json_encode(array_column($trend, 'orders'));
$chartApi    = json_encode(array_column($trend, 'api'));
$chartSales  = json_encode(array_column($trend, 'sales'));
$chartDates  = json_encode(array_column($trend, 'date'));

// 今日 vs 昨日 同时段订单对比（按小时）
$hourToday = array_fill(0, 24, 0);
$hourYesterday = array_fill(0, 24, 0);
$curHour = intval(date('G'));
try {
    $rt = $DB->query("SELECT HOUR(addtime) AS h, count(*) AS c FROM shua_orders WHERE addtime>=:t GROUP BY HOUR(addtime)", [':t'=>$todayStart]);
    while($x=$rt->fetch()){ $hi=intval($x['h']); if($hi>=0&&$hi<24) $hourToday[$hi]=intval($x['c']); }
    $ry = $DB->query("SELECT HOUR(addtime) AS h, count(*) AS c FROM shua_orders WHERE addtime>=:y AND addtime<:t GROUP BY HOUR(addtime)", [':y'=>$yesterdayStart,':t'=>$todayStart]);
    while($x=$ry->fetch()){ $hi=intval($x['h']); if($hi>=0&&$hi<24) $hourYesterday[$hi]=intval($x['c']); }
} catch (\Exception $e) {}
// 今日未到的时段置 null（不画点）
for($i=$curHour+1;$i<24;$i++) $hourToday[$i]=null;
$chartHourToday = json_encode($hourToday);
$chartHourYesterday = json_encode($hourYesterday);

function growth($today, $yesterday) {
    if ($yesterday > 0) return round(($today - $yesterday) / $yesterday * 100, 1);
    return $today > 0 ? 100 : 0;
}
?>
<div class="col-sm-12 col-md-10 center-block" style="float:none;">
    <div class="block">
        <div class="block-title">
            <h2><i class="fa fa-bar-chart"></i> 经营数据看板 <small class="text-muted">近<?php echo $days ?>天概览</small></h2>
            <div class="block-options pull-right">
                <div class="btn-group btn-group-sm">
                    <?php foreach ([7,14,30] as $d): ?>
                    <a href="?days=<?php echo $d ?>" class="btn btn-default <?php echo $days==$d?'active':'' ?>">近<?php echo $d ?>天</a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="row" style="margin-bottom:6px;">
            <?php
            $cards = [
                ['fa-shopping-cart','text-primary','今日订单',$orderToday,'昨日 '.$orderYesterday.' <span class="'.(growth($orderToday,$orderYesterday)>=0?'text-danger':'text-success').'">'.(growth($orderToday,$orderYesterday)>=0?'↑':'↓').abs(growth($orderToday,$orderYesterday)).'%</span>'],
                ['fa-cny','text-success','今日净销售额','¥'.number_format($salesToday,2),'昨日 ¥'.number_format($salesYesterday,2)],
                ['fa-exchange','text-info','今日 API 调用',$apiToday,'成功 '.$apiOkToday.' 次'],
                ['fa-check-circle',($apiSuccessRate>=90?'text-success':($apiSuccessRate>=70?'text-warning':'text-danger')),'API 成功率（近'.$days.'天）',$apiSuccessRate.'%','共 '.$apiRange.' 次调用'],
                ['fa-clock-o','text-warning','API 平均响应',$apiAvgCost.' <small style="font-size:14px">ms</small>','近'.$days.'天'],
                ['fa-list-alt','text-primary','订单总览',$orderTotal,'已完成 '.$orderDone.' · 待处理 '.$orderPending],
            ];
            foreach($cards as $c): ?>
            <div class="col-xs-6 col-sm-4 col-md-2">
                <div class="well well-sm text-center" style="margin-bottom:12px;border-radius:8px;">
                    <div style="font-size:12px;color:#7f8c8d"><i class="fa <?php echo $c[0] ?> <?php echo $c[1] ?>"></i> <?php echo $c[2] ?></div>
                    <div style="font-size:22px;font-weight:700;color:#2c3e50;margin:6px 0"><?php echo $c[3] ?></div>
                    <div style="font-size:11px;color:#95a5a6"><?php echo $c[4] ?></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="block" style="margin-bottom:14px;box-shadow:none;border:1px solid #e8edf4;">
            <div class="block-title"><h2><i class="fa fa-line-chart"></i> 近<?php echo $days ?>天趋势（订单 / API调用 / 净销售额）</h2></div>
            <div id="trendChart" style="height:260px;width:100%"></div>
        </div>

        <div class="block" style="margin-bottom:14px;box-shadow:none;border:1px solid #e8edf4;">
            <div class="block-title"><h2><i class="fa fa-clock-o"></i> 今日 vs 昨日 同时段订单对比</h2>
                <small class="text-muted">按小时 · 实线为今日，虚线为昨日，今日未到时段不显示</small></div>
            <div id="hourCompareChart" style="height:240px;width:100%"></div>
        </div>

        <div class="row">
            <div class="col-md-6">
                <div class="block" style="box-shadow:none;border:1px solid #e8edf4;">
                    <div class="block-title"><h2><i class="fa fa-exchange"></i> 热门 API 动作 TOP5</h2></div>
                    <?php if (empty($apiActs)): ?><div class="text-center text-muted" style="padding:24px">暂无数据</div><?php else: ?>
                    <table class="table table-striped table-condensed" style="font-size:12.5px;">
                        <thead><tr><th>动作</th><th>调用次数</th><th>成功率</th></tr></thead><tbody>
                        <?php foreach ($apiActs as $a): $rate = $a['cnt']>0?round($a['ok']/$a['cnt']*100,1):0; ?>
                        <tr><td><code><?php echo htmlspecialchars($a['act']) ?></code></td>
                            <td><?php echo $a['cnt'] ?><div class="progress progress-mini" style="margin-top:5px"><div class="progress-bar" style="width:<?php echo min(100,$a['cnt']/max(1,$apiActs[0]['cnt'])*100) ?>%"></div></div></td>
                            <td><span class="label <?php echo $rate>=90?'label-success':'label-danger' ?>"><?php echo $rate ?>%</span></td></tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table><?php endif; ?>
                </div>
            </div>
            <div class="col-md-6">
                <div class="block" style="box-shadow:none;border:1px solid #e8edf4;">
                    <div class="block-title"><h2><i class="fa fa-credit-card"></i> 今日支付方式分布</h2></div>
                    <?php if (empty($payTypes)): ?><div class="text-center text-muted" style="padding:24px">今日暂无支付记录</div><?php else: ?>
                    <table class="table table-striped table-condensed" style="font-size:12.5px;">
                        <thead><tr><th>支付方式</th><th>笔数</th><th>金额</th></tr></thead><tbody>
                        <?php $maxAmt = max(1, $payTypes[0]['amt']); foreach ($payTypes as $p): ?>
                        <tr><td><?php echo htmlspecialchars($p['type']) ?></td>
                            <td><?php echo $p['cnt'] ?></td>
                            <td>¥<?php echo number_format($p['amt'],2) ?><div class="progress progress-mini" style="margin-top:5px"><div class="progress-bar progress-bar-success" style="width:<?php echo $p['amt']/$maxAmt*100 ?>%"></div></div></td></tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table><?php endif; ?>
                </div>
            </div>
        </div>

        <div class="block" style="box-shadow:none;border:1px solid #e8edf4;">
            <div class="block-title"><h2><i class="fa fa-exclamation-triangle"></i> API 失败原因 TOP5</h2></div>
            <?php if (empty($apiErrors)): ?><div class="text-center text-success" style="padding:24px">近<?php echo $days ?>天没有失败调用，很棒！</div><?php else: ?>
            <table class="table table-striped table-condensed" style="font-size:12.5px;">
                <thead><tr><th>失败原因</th><th style="width:80px">次数</th></tr></thead><tbody>
                <?php foreach ($apiErrors as $e): ?>
                <tr><td><?php echo htmlspecialchars(mb_substr($e['error_msg'],0,120)) ?></td><td><span class="label label-danger"><?php echo $e['cnt'] ?></span></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table><?php endif; ?>
        </div>
    </div>
</div>

<script>
$(function(){
  if (typeof $.plot === 'undefined') { $('#trendChart').html('<div class="empty">图表库未加载，统计数据仍可正常查看</div>'); return; }
  var d1 = <?php echo $chartOrders ?>, d2 = <?php echo $chartApi ?>, d3 = <?php echo $chartSales ?>, labels = <?php echo $chartDates ?>;
  var maxVal = Math.max.apply(null, d1.concat(d2).concat([1]));
  $.plot('#trendChart', [
    {label:'订单数', data:d1.map(function(v,i){return [i,v];}), color:'#4f46e5'},
    {label:'API调用', data:d2.map(function(v,i){return [i,v];}), color:'#0ea5e9'},
    {label:'净销售额(¥)', data:d3.map(function(v,i){return [i,v];}), color:'#f59e0b', yaxis:2}
  ], {
    xaxis:{ticks:d1.map(function(v,i){return [i,labels[i]];}), tickDecimals:0},
    yaxes:[{min:0},{min:0, position:'right', tickFormatter:function(v){return '¥'+(Math.round(v*100)/100);}}],
    legend:{position:'nw',backgroundColor:'#fff',borderOpacity:0.2},
    grid:{hoverable:true,clickable:true,borderColor:'#eef2f7'},
    series:{lines:{show:true,lineWidth:2},points:{show:true,radius:3},shadowSize:0}
  });
  // 今日 vs 昨日同时段对比
  var ht = <?php echo $chartHourToday ?>, hy = <?php echo $chartHourYesterday ?>;
  var hourData = ht.map(function(v,i){ return v===null?null:[i,v]; }).filter(Boolean);
  $.plot('#hourCompareChart', [
    {label:'昨日', data:hy.map(function(v,i){return [i,v];}), color:'#94a3b8', lines:{lineWidth:1.5,style:'dashed'}},
    {label:'今日', data:hourData, color:'#4f46e5', lines:{lineWidth:2.5}}
  ], {
    xaxis:{ticks:[[0,'00'],[3,'03'],[6,'06'],[9,'09'],[12,'12'],[15,'15'],[18,'18'],[21,'21'],[23,'23']], tickDecimals:0},
    yaxes:[{min:0}],
    legend:{position:'nw',backgroundColor:'#fff',borderOpacity:0.2},
    grid:{hoverable:true,clickable:true,borderColor:'#eef2f7'},
    series:{points:{show:false},shadowSize:0}
  });

  $('#trendChart').bind('plothover', function(e,pos,item){
    $('#dash-tip').remove();
    if(item){
      var val = item.series.label.indexOf('销售额')>=0 ? '¥'+item.datapoint[1] : item.datapoint[1];
      $('<div id="dash-tip">'+labels[item.dataIndex]+' · '+item.series.label+'：<b>'+val+'</b></div>')
        .css({position:'absolute',top:item.pageY-30,left:item.pageX+10,'background-color':'#1e293b',color:'#fff',padding:'5px 10px','border-radius':'5px','font-size':'12px',opacity:0.9,'z-index':9999})
        .appendTo('body');
    }
  });
});
</script>
