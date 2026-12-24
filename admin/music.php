<?php
include("../includes/common.php");
$title='音乐系统配置';
include './head.php';
if($islogin==1){}else exit("<script language='javascript'>window.location.href='./login.php';</script>");

$mod=isset($_GET['mod'])?$_GET['mod']:null;

if($mod=='set'){
    $music_open=isset($_POST['music_open'])?intval($_POST['music_open']):0;
    $musicurl=isset($_POST['musicurl'])?trim($_POST['musicurl']):'';
    $music_volume=isset($_POST['music_volume'])?intval($_POST['music_volume']):80;
    $music_autoplay=isset($_POST['music_autoplay'])?intval($_POST['music_autoplay']):1;
    // 新增循环播放参数接收
    $music_loop=isset($_POST['music_loop'])?intval($_POST['music_loop']):1;

    if(!empty($musicurl)){
        $ext = strtolower(substr($musicurl, -4));
        if(!in_array($ext, ['.mp3', '.m4a'])){
            showmsg('音乐地址必须以.mp3或.m4a为后缀！', 3);
        }
    }

    $success = true;
    $DB->beginTransaction();
    try {
        $DB->exec("REPLACE INTO pre_config SET `k`='music_open',`v`=:__cs0",array(':__cs0' => $music_open));
        $DB->exec("REPLACE INTO pre_config SET `k`='musicurl',`v`=:__cs0",array(':__cs0' => $musicurl));
        $DB->exec("REPLACE INTO pre_config SET `k`='music_volume',`v`=:__cs0",array(':__cs0' => $music_volume));
        $DB->exec("REPLACE INTO pre_config SET `k`='music_autoplay',`v`=:__cs0",array(':__cs0' => $music_autoplay));
        $DB->exec("REPLACE INTO pre_config SET `k`='music_loop',`v`=:__cs0",array(':__cs0' => $music_loop));
        
        saveSetting('music_open',$music_open);
        saveSetting('musicurl',$musicurl);
        saveSetting('music_volume',$music_volume);
        saveSetting('music_autoplay',$music_autoplay);
        saveSetting('music_loop',$music_loop);
        
        $DB->commit();
        $CACHE->clear();
        showmsg('修改成功！',1);
    } catch(Exception $e) {
        $DB->rollBack();
        showmsg('修改失败！<br/>'.$e->getMessage(),4);
    }
}

$music_open = $conf['music_open'];
$musicurl = $conf['musicurl'];
$music_volume = $conf['music_volume'];
$music_autoplay = $conf['music_autoplay'];
$music_loop = isset($conf['music_loop']) ? intval($conf['music_loop']) : 1;
?>

<div class="col-xs-12 col-sm-10 col-lg-8 center-block" style="float: none;">
<div class="block">
<div class="block-title"><h3 class="panel-title">使用说明</h3></div>
<div class="alert alert-info" style="margin-bottom:0;">
    <h4><i class="fa fa-info-circle"></i> 如何在网站中添加背景音乐系统？</h4>
    <hr/>
    <p>1. 在需要显示背景音乐的PHP页面中,找到已有的 &lt;?php ?&gt; 标签,在其中添加以下代码：</p>
    <pre style="background:#f5f5f5;padding:10px;border-radius:4px;margin:10px 0;color:#333;font-family:Menlo,Monaco,Consolas,'Courier New',monospace;">include ROOT.'music/music.php';</pre>
    <p>2. 例如，添加在首页的话，添加在目录在template/模板文件/index.php文件的顶部
    <p>3. 添加后将在页面左下角显示音乐播放器，可控制音乐播放</p>
    <p>4. 支持 <strong>.mp3</strong> 和 <strong>.m4a</strong> 格式的音乐链接</p>
    <p>5. 当前配置：首页背景音乐开关：<?php echo $music_open ? '开启' : '关闭'; ?> <br/>
       音乐地址：<?php echo htmlspecialchars($musicurl); ?><br/>
       循环播放：<?php echo $music_loop ? '是' : '否'; ?></p>
</div>
</div>

<div class="block">
<div class="block-title"><h3 class="panel-title">音乐系统设置</h3></div>
<form action="./music.php?mod=set" method="post" class="form-horizontal" role="form" id="musicForm">
    <div class="form-group">
        <label class="col-sm-3 control-label">背景音乐开关</label>
        <div class="col-sm-9">
            <select class="form-control" name="music_open">
                <option value="0" <?php echo ($music_open == 0) ? 'selected' : '' ?>>关闭</option>
                <option value="1" <?php echo ($music_open == 1) ? 'selected' : '' ?>>开启</option>
            </select>
        </div>
    </div>
    <div class="form-group">
        <label class="col-sm-3 control-label">音乐地址</label>
        <div class="col-sm-9">
            <div class="input-group">
                <input type="text" name="musicurl" value="<?php echo htmlspecialchars($musicurl); ?>" class="form-control" placeholder="请输入以.mp3或.m4a为后缀的音乐链接" id="musicUrlInput"/>
                <span class="input-group-btn">
                    <button type="button" class="btn btn-primary" id="getMusicBtn">获取音乐</button>
                </span>
            </div>
            <span class="help-block text-danger">支持以 <strong>.mp3</strong> 或 <strong>.m4a</strong> 为后缀的有效音乐链接！<br/>(例如：http://music.163.com/song/media/outer/url?id=2655793300.mp3)</span>
        </div>
    </div>
    <div class="form-group">
        <label class="col-sm-3 control-label">音量大小(%)</label>
        <div class="col-sm-9">
            <input type="number" name="music_volume" value="<?php echo $music_volume; ?>" min="0" max="100" class="form-control" placeholder="请输入音量值"/>
        </div>
    </div>
    <div class="form-group">
        <label class="col-sm-3 control-label">自动播放</label>
        <div class="col-sm-9">
            <select class="form-control" name="music_autoplay">
                <option value="0" <?php echo ($music_autoplay == 0) ? 'selected' : '' ?>>否</option>
                <option value="1" <?php echo ($music_autoplay == 1) ? 'selected' : '' ?>>是</option>
            </select>
        </div>
    </div>
    <div class="form-group">
        <label class="col-sm-3 control-label">循环播放</label>
        <div class="col-sm-9">
            <select class="form-control" name="music_loop">
                <option value="0" <?php echo ($music_loop == 0) ? 'selected' : '' ?>>否</option>
                <option value="1" <?php echo ($music_loop == 1) ? 'selected' : '' ?>>是</option>
            </select>
        </div>
    </div>
    <div class="form-group">
        <div class="col-sm-offset-3 col-sm-9">
            <button type="submit" class="btn btn-primary btn-block">保存设置</button>
        </div>
    </div>
</form>
</div>
</div>
</div>
</div>

<!-- 外链站模态框 -->
<div class="modal fade" id="musicModal" tabindex="-1" role="dialog" aria-labelledby="musicModalLabel">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="musicModalLabel">获取音乐地址（选择音乐后点击"插入地址"）</h4>
            </div>
            <div class="modal-body">
                <iframe id="musicFrame" src="/music/index.php" width="100%" height="500px" frameborder="0"></iframe>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">关闭</button>
                <button type="button" class="btn btn-primary" id="insertMusicBtn">插入地址</button>
            </div>
        </div>
    </div>
</div>

<?php include './foot.php';?>

<script>
$(document).ready(function(){
    function validateMusicUrl(url) {
        const lowerUrl = url.toLowerCase();
        return lowerUrl.endsWith('.mp3') || lowerUrl.endsWith('.m4a');
    }

    $("#getMusicBtn").click(function(){
        $("#musicModal").modal('show');
    });
    
    $("#insertMusicBtn").click(function(){
        try {
            const iframe = document.getElementById('musicFrame');
            const iframeDoc = iframe.contentDocument || iframe.contentWindow.document;
            if (!iframeDoc) {
                alert("无法访问音乐页面，请确保页面已加载完成！");
                return;
            }

            const links = iframeDoc.querySelectorAll('a[href]');
            const musicUrls = [];
            links.forEach(link => {
                const href = link.getAttribute('href').trim();
                if (href && validateMusicUrl(href)) {
                    musicUrls.push(href);
                }
            });

            if (musicUrls.length === 0) {
                const input = iframeDoc.getElementById('j-src');
                if (input && input.value) {
                    const inputVal = input.value.trim();
                    if (validateMusicUrl(inputVal)) {
                        musicUrls.push(inputVal);
                    }
                }
            }

            if (musicUrls.length > 0) {
                $("#musicUrlInput").val(musicUrls[0]);
                $("#musicModal").modal('hide');
                alert(`已找到 ${musicUrls.length} 个音乐链接，已插入第一个`);
            } else {
                alert("未在音乐页面中找到.mp3或.m4a格式的链接，请先选择音乐！");
            }
        } catch (err) {
            alert("提取链接失败：" + err.message + "（请确保音乐页面已正确加载）");
        }
    });

    $("#musicForm").submit(function(e){
        const musicUrl = $("#musicUrlInput").val().trim();
        if(musicUrl && !validateMusicUrl(musicUrl)){
            alert("音乐地址必须以.mp3或.m4a为后缀，请检查！");
            e.preventDefault();
            return false;
        }
        return true;
    });

    $("#musicUrlInput").on('blur', function(){
        const musicUrl = $(this).val().trim();
        if(musicUrl && !validateMusicUrl(musicUrl)){
            $(this).addClass('border-danger');
            alert("请输入以.mp3或.m4a为后缀的音乐链接！");
        } else {
            $(this).removeClass('border-danger');
        }
    });
});
</script>