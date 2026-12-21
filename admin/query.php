<?php
include("../includes/common.php");

$title='查询订单';
include './head.php';
if($islogin==1){}else exit("<script language='javascript'>window.location.href='./login.php';</script>");
?>
<div class="col-xs-12 col-sm-10 col-lg-8 center-block" style="float: none;">
    <div class="block">
        <div class="block-title">
            <h3 class="panel-title" style="text-transform: none;">查询订单（New）</h3>
        </div>
        <div class="alert alert-info">
            <i class="fa fa-info-circle"></i> 
            订单查询的邮箱验证码发送规则已统一至 <a href="mail-security.php" target="_blank">邮件安全配置 → 订单查询场景</a> 中管理，此处不再单独设置。
        </div>
            <form onsubmit="return saveSetting(this)" method="post" class="form" role="form">
                <div class="form-group">
                    <label>邮箱查询</label>
                    <select class="form-control" name="query_email_switch" default="<?php echo $conf['query_email_switch']?>">
                        <option value="0">关闭</option>
                        <option value="1">开启</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>信息输入查询</label>
                    <select class="form-control" name="query_input_switch" default="<?php echo $conf['query_input_switch']?>">
                        <option value="0">关闭</option>
                        <option value="1">开启</option>
                    </select>
                    <font color="green">建议不要单弄一个输入框，比如加第二个输入框为取卡密码</font>
                </div>
                <div class="form-group">
                    <label>公告</label><br />
                    <textarea class="form-control" name="new_order_search" rows="5" style="width:100%;"><?php echo htmlspecialchars($conf['new_order_search']); ?></textarea>
                </div>
                <div class="form-group">
                    <input type="submit" name="submit" value="修改" class="btn btn-primary btn-block" />
                </div>
            </form>
        <div class="panel-footer">
            <span class="glyphicon glyphicon-info-sign"></span>
            自行调用查询订单：/query.php | <a href="/query.php" target="_blank">前往查看</a>
        </div>
    </div>

    <script>
        var items = $("select[default]");
        for (i = 0; i < items.length; i++) {
            $(items[i]).val($(items[i]).attr("default") || 0);
        }

        function saveSetting(obj) {
            if ($("input[name='fenzhan_domain']").length > 0) {
                var fenzhan_domain = $("input[name='fenzhan_domain']").val();
                $("input[name='fenzhan_domain']").val(fenzhan_domain.replace("，", ","));
            }
            if ($("input[name='fenzhan_remain']").length > 0) {
                var fenzhan_remain = $("input[name='fenzhan_remain']").val();
                $("input[name='fenzhan_remain']").val(fenzhan_remain.replace("，", ","));
            }
            var ii = layer.load(2, {
                shade: [0.1, '#fff']
            });
            $.ajax({
                type: 'POST',
                url: 'ajax.php?act=set',
                data: $(obj).serialize(),
                dataType: 'json',
                success: function(data) {
                    layer.close(ii);
                    if (data.code == 0) {
                        layer.alert('设置保存成功！', {
                            icon: 1,
                            closeBtn: false
                        }, function() {
                            window.location.reload()
                        });
                    } else {
                        layer.alert(data.msg, {
                            icon: 2
                        })
                    }
                },
                error: function(data) {
                    layer.msg('服务器错误');
                    return false;
                }
            });
            return false;
        }
    </script>
</div>
