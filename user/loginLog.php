<?php
include("../includes/common.php");
if ($islogin2 <> 1) exit("<script language='javascript'>window.location.href='./login.php';</script>");
$title = '登录日志';
include './head.php';
?>
    <div class="col-md-10 col-lg-8 center-block" style="float: none;">
        <div class="wrapper control">
            <div class="panel panel-default">
                <div class="panel-heading">登录日志</div>
                <div class="panel-body">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th style="width: 180px;">登录时间</th>
                                <th style="width: 130px;">手机号</th>
                                <th>登录IP</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td colspan="3" style="text-align: center; color: #999;">正在加载...</td></tr>
                        </tbody>
                    </table>
                </div>
                <div class="panel-footer" style="color: green">显示近10次登录记录</div>
            </div>
        </div>
    </div>
<?php include './foot.php'; ?>
<script>
    $.ajax({
        type: 'GET',
        url: 'ajax_table.php?act=loginLog',
        dataType: 'json',
        success: function (data) {
            if (data.code == 0) {
                $('tbody').empty();
                if (data.list.length == 0) {
                    $('tbody').append('<tr><td colspan="3" style="text-align: center;">暂无登录记录</td></tr>');
                } else {
                    $.each(data.list, function(k, v) {
                        var phoneDisplay = v.phone == '-' ? '<span style="color: #999;">未绑定</span>' : v.phone;
                        $('tbody').append(
                            '<tr>' +
                                '<td>' + v.time + '</td>' +
                                '<td>' + phoneDisplay + '</td>' +
                                '<td>' + v.ip + '</td>' +
                            '</tr>'
                        );
                    });
                }
            } else {
                $('tbody').html('<tr><td colspan="3" style="text-align: center; color: red;">' + (data.msg || '加载失败') + '</td></tr>');
            }
        },
        error: function () {
            $('tbody').html('<tr><td colspan="3" style="text-align: center; color: red;">服务器错误，请刷新重试</td></tr>');
        }
    });
</script>
