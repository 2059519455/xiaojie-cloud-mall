<?php
//
include("../includes/common.php");
$title='商品动态';
include './head.php';
if($islogin==1){}else exit("<script language='javascript'>window.location.href='./login.php';</script>");
?>
<style>
.table thead > tr > th{ font-size:15px}
.orderList tbody tr>td:nth-child(3),.orderList tbody tr>td:nth-child(4){max-width:320px;}
.orderList tbody tr>td:nth-child(5),.orderList tbody tr>td:nth-child(6),.orderList tbody tr>td:nth-child(8){min-width:65px;text-align:center}
.orderList tbody tr>td:nth-child(7){min-width:150px;text-align:center}

/* 同步弹窗样式 */
.sync-modal .radio{margin:10px 0;padding:10px;border:1px solid #ddd;border-radius:4px;transition:all 0.3s}
.sync-modal .radio:hover{background:#f5f5f5;border-color:#337ab7}
.sync-modal .radio.selected{background:#e3f2fd;border-color:#2196F3}
.sync-modal .radio label{display:block;cursor:pointer;margin:0;font-weight:normal}
.sync-modal .radio input[type="radio"]{margin-right:8px}
.sync-modal .text-primary{color:#337ab7;font-weight:bold}
.sync-modal .text-info{color:#5bc0de;font-weight:bold}
.sync-modal .text-success{color:#5cb85c;font-weight:bold}
.sync-modal .option-box{margin-top:15px;padding:15px;background:#f8f9fa;border-radius:4px;border:1px solid #e9ecef;display:none}
.sync-modal .checkbox{margin:0}
.sync-modal .checkbox label{font-weight:normal}
</style>
    <div class="col-md-12 center-block" style="float: none;">
<?php

adminpermission('shop', 1);

?>
<div class="block">
<div class="block-title clearfix">
<h2 id="blocktitle">上架记录</h2>
<span class="pull-right"><select id="pagesize" class="form-control"><option value="30">30</option><option value="50">50</option><option value="60">60</option><option value="80">80</option><option value="100">100</option></select><span>
</span></span>
</div>
  <form onsubmit="return searchItem()" method="GET" class="form-inline">
  
  <a href="./toollogsedit.php?my=add" class="btn btn-primary"><i class="fa fa-plus"></i>&nbsp;添加动态</a>&nbsp;

  <a href="javascript:void(0)" onclick="openSyncModal()" class="btn btn-success"><i class="fa fa-refresh"></i>&nbsp;同步商品记录</a>&nbsp;

  <a href="javascript:clearItem()" class="btn btn-default" title="刷新列表"><i class="fa fa-refresh"></i></a>
  
</form>

<div id="listTable"></div>
<div class="panel-footer">
				<span class="glyphicon glyphicon-info-sign"></span>
				自行调用商品动态：/toollogs.php | <a href="/toollogs.php">前往查看商品动态</a>
			</div>
    </div>
    
  </div>

<!-- 同步设置弹窗 -->
<div class="modal fade sync-modal" id="syncModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
        <h4 class="modal-title"><i class="fa fa-refresh"></i> 同步商品到上架记录</h4>
      </div>
      <div class="modal-body">
        <div class="alert alert-warning">
          <i class="fa fa-info-circle"></i> 
          此功能将把商品列表中的商品同步到上架日志。
        </div>
        
        <div class="form-group">
          <label>同步范围：</label>
          
          <div class="radio selected" data-value="missing">
            <label>
              <input type="radio" name="sync_type" value="missing" checked> 
              <span class="text-success"><i class="fa fa-plus-circle"></i> 仅同步缺失记录</span>
              <small class="text-muted">（只同步还没有上架记录的商品）</small>
            </label>
          </div>
          
          <div class="radio" data-value="all">
            <label>
              <input type="radio" name="sync_type" value="all"> 
              <span class="text-primary"><i class="fa fa-database"></i> 全部同步</span>
              <small class="text-muted">（同步所有商品）</small>
            </label>
          </div>
          
          <div class="option-box" id="allOptionsBox">
            <div class="checkbox">
              <label>
                <input type="checkbox" id="clearOld" value="1"> 
                <strong class="text-danger">先清空旧记录再生成</strong>
                <small class="text-muted">（不勾选则直接追加）</small>
              </label>
            </div>
          </div>
          
          <div class="radio" data-value="date">
            <label>
              <input type="radio" name="sync_type" value="date"> 
              <span class="text-info"><i class="fa fa-calendar"></i> 按添加时间同步</span>
              <small class="text-muted">（只同步指定日期范围内添加的商品）</small>
            </label>
          </div>
          
          <div class="option-box" id="dateRangeBox">
            <div class="row" style="margin-bottom:15px">
              <div class="col-xs-6">
                <label>开始日期：</label>
                <input type="date" class="form-control" id="sync_start_date">
              </div>
              <div class="col-xs-6">
                <label>结束日期：</label>
                <input type="date" class="form-control" id="sync_end_date">
              </div>
            </div>
            <div class="checkbox">
              <label>
                <input type="checkbox" id="skipExists" value="1" checked> 
                跳过已存在的记录（不勾选则强制添加）
              </label>
            </div>
          </div>
        </div>
        
        <div class="alert alert-info" style="margin-top:15px;margin-bottom:0">
          <i class="fa fa-lightbulb-o"></i> 
          <span id="syncTipText">检测哪些商品还没有上架记录，仅补充缺失的部分。</span>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-default" data-dismiss="modal">取消</button>
        <button type="button" class="btn btn-primary" id="startSyncBtn" onclick="startSync()">
          <i class="fa fa-refresh"></i> 开始同步
        </button>
      </div>
    </div>
  </div>
</div>
      

<script src="assets/js/toollogs.js?ver=<?php echo @filemtime(__DIR__.'/assets/js/toollogs.js')?>"></script>

<script>
// 打开同步弹窗
function openSyncModal() {
    $('#syncModal').modal('show');
    
    // 默认选中"仅同步缺失"
    $('input[name="sync_type"][value="missing"]').prop('checked', true);
    $('.sync-modal .radio').removeClass('selected');
    $('input[name="sync_type"][value="missing"]').closest('.radio').addClass('selected');
    
    // 重置选项
    $('#allOptionsBox').hide();
    $('#dateRangeBox').hide();
    $('#clearOld').prop('checked', false);
    $('#skipExists').prop('checked', true);
    $('#sync_start_date').val('');
    $('#sync_end_date').val('');
    $('#syncTipText').text('检测哪些商品还没有上架记录，仅补充缺失的部分。');
    $('#startSyncBtn').html('<i class="fa fa-refresh"></i> 开始同步').prop('disabled', false);
}

// 切换同步类型
$('input[name="sync_type"]').on('change', function() {
    $('.sync-modal .radio').removeClass('selected');
    $(this).closest('.radio').addClass('selected');
    
    var type = $(this).val();
    
    if (type === 'all') {
        $('#allOptionsBox').slideDown();
        $('#dateRangeBox').slideUp();
        $('#syncTipText').text('全部同步所有商品，可选择是否先清空旧表。');
    } else if (type === 'date') {
        $('#allOptionsBox').slideUp();
        $('#dateRangeBox').slideDown();
        var today = new Date().toISOString().split('T')[0];
        var weekAgo = new Date(Date.now() - 7 * 24 * 60 * 60 * 1000).toISOString().split('T')[0];
        $('#sync_end_date').val(today);
        $('#sync_start_date').val(weekAgo);
        $('#syncTipText').text('只同步指定时间段内添加的商品。');
    } else {
        $('#allOptionsBox').slideUp();
        $('#dateRangeBox').slideUp();
        $('#syncTipText').text('检测哪些商品还没有上架记录，仅补充缺失的部分。');
    }
});

// 开始同步
function startSync() {
    var type = $('input[name="sync_type"]:checked').val();
    var startDate = $('#sync_start_date').val();
    var endDate = $('#sync_end_date').val();
    var clearOld = $('#clearOld').is(':checked') ? 1 : 0;
    var skipExists = $('#skipExists').is(':checked') ? 1 : 0;
    
    if (type === 'date') {
        if (!startDate || !endDate) {
            layer.msg('请选择开始和结束日期', {icon: 2});
            return;
        }
        if (startDate > endDate) {
            layer.msg('开始日期不能大于结束日期', {icon: 2});
            return;
        }
    }
    
    $('#startSyncBtn').html('<i class="fa fa-spinner fa-spin"></i> 同步中...').prop('disabled', true);
    var loadIndex = layer.load(2, {shade: [0.3, '#fff']});
    
    $.ajax({
        type: 'POST',
        url: 'ajax.php?act=syncToolLogs',
        data: {
            type: type, 
            start_date: startDate, 
            end_date: endDate,
            clear: clearOld,
            skip: skipExists
        },
        dataType: 'json',
        success: function(res) {
            layer.close(loadIndex);
            
            if (res.code === 0) {
                var content = '<div style="text-align:left;line-height:2;font-size:14px">' +
                    '<p style="margin-bottom:10px;font-size:16px"><i class="fa fa-check-circle text-success"></i> <strong>处理结果</strong></p>' +
                    '<p>新增记录：<span class="text-success">' + res.data.success + '</span> 条</p>';
                
                if (res.data.skip > 0) {
                    content += '<p>跳过重复：<span class="text-muted">' + res.data.skip + '</span> 条</p>';
                }
                
                if (res.data.delete > 0) {
                    content += '<p>清空旧数据：<span class="text-danger">' + res.data.delete + '</span> 条</p>';
                }
                
                content += '</div>';
                
                layer.alert(content, {
                    title: '同步结果',
                    icon: 1,
                    btn: ['确定'],
                    time: 0,
                    closeBtn: 0,
                    shadeClose: false,
                    zIndex: 999999,
                    yes: function(index){
                        layer.close(index);
                        $('#syncModal').modal('hide');
                        if (typeof clearItem === 'function') {
                            clearItem();
                        } else {
                            location.reload();
                        }
                        $('#startSyncBtn').html('<i class="fa fa-refresh"></i> 开始同步').prop('disabled', false);
                    }
                });
            } else {
                layer.alert(res.msg || '同步失败', {
                    icon: 2,
                    btn: ['确定'],
                    time: 0,
                    yes: function(index){
                        layer.close(index);
                        $('#startSyncBtn').html('<i class="fa fa-refresh"></i> 重新同步').prop('disabled', false);
                    }
                });
            }
        },
        error: function() {
            layer.close(loadIndex);
            layer.alert('服务器错误', {
                icon: 2,
                btn: ['确定'],
                time: 0,
                yes: function(index){
                    layer.close(index);
                    $('#startSyncBtn').html('<i class="fa fa-refresh"></i> 重新同步').prop('disabled', false);
                }
            });
        }
    });
}
</script>
</body>
</html>
