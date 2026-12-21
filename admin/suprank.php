<?php
include("../includes/common.php");

$title='供货商收益排行';
include './head.php';
if($islogin==1){}else exit("<script language='javascript'>window.location.href='./login.php';</script>");
?>
<div class="col-xs-12 col-md-10 center-block" style="float: none;">
            <div class="block">
                <div class="block-title"><h2>分站排行</h2></div>
                <ul class="nav nav-tabs">
                    <li id="one" style="width:50%"><a href="javascript:void(0);" onclick="get(1)"><center>今日收益排行</center></a></li>
                    <li id="two" style="width:50%"><a href="javascript:void(0);" onclick="get(2)"><center>总收益排行</center></a></li>
                </ul>
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead><tr><th class="text-center">排名</th><th class="text-center">SID</th><th class="text-center">用户名</th><th class="text-center">收益</th></tr></thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
    </div>
</div>

<script>
        function get(type)
        {
            if(type==1){
                $('#one').addClass('active')
                $('#two').removeClass('active')
            }else{
                $('#two').addClass('active')
                $('#one').removeClass('active')
            }
            const ii = layer.load(2, {shade: [0.1, '#fff']});
            $.ajax({
                type : "POST",
                url : "ajax_sup.php?act=getRank&type="+type,
                dataType : 'json',
                success : function(data) {
                    layer.close(ii);
                    if(data.code == 200){
                        let html = ``;
                        $.each(data.rows, function(i, item){
                            html+=`<tr><td class="text-center"><span class="badge badge-danger">${++i}</span></td><td class="text-center"><b><a href="suplist.php?zid=${item.sid}" target="_blank">${item.sid}</a></b></td><td class="text-center">${item.user}</td><td class="text-center">${item.money}</td></tr>`
                        });
                        $("tbody").html(html)
                    }
                }
            });
        }
        get(1)
</script>