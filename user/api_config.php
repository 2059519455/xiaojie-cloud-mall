<?php

$nosession = false;
include("../includes/common.php");
if(!$islogin2) exit("<script language='javascript'>window.location.href='./login.php';</script>");
$title='对接配置';

$my = isset($_GET['my']) ? $_GET['my'] : null;
$zid = $userrow['zid'];
$max_keys = intval($conf['api_max_keys_per_user'] ?? 5);

//  处理操作 

// 创建API KEY
if($my == 'create_key' && $_SERVER['REQUEST_METHOD'] == 'POST'){
    if($conf['api_md5_enabled'] != '1'){
        exit('<script>alert("当前站点已关闭MD5签名对接");history.go(-1);</script>');
    }
    $name = trim(daddslashes($_POST['name'] ?? ''));
    $ip_whitelist = trim(daddslashes($_POST['ip_whitelist'] ?? ''));
    if(empty($name)) exit('<script>alert("名称不能为空");history.go(-1);</script>');

    $currentCount = $DB->getColumn("SELECT COUNT(*) FROM `shua_api_keys` WHERE `zid` = :zid", [':zid'=>$zid]);
    if($currentCount >= $max_keys){
        exit('<script>alert("已达到API KEY数量上限（'.$max_keys.'个）");history.go(-1);</script>');
    }

    $apikey = generateRandomKey(32);
    $secret = generateRandomKey(48);

    $sql = "INSERT INTO `shua_api_keys` (`zid`,`name`,`apikey`,`secret`,`status`,`ip_whitelist`,`created_at`,`use_count`) VALUES (:zid, :name, :apikey, :secret, 1, :ip, NOW(), 0)";
    $DB->exec($sql, [':zid'=>$zid, ':name'=>$name, ':apikey'=>$apikey, ':secret'=>$secret, ':ip'=>$ip_whitelist]);

    $_SESSION['api_new_key'] = ['apikey'=>$apikey, 'secret'=>$secret];
    exit('<script>window.location.href="api_config.php";</script>');
}

// 删除API KEY
if($my == 'del_key'){
    $id = intval($_GET['id'] ?? 0);
    $DB->exec("DELETE FROM `shua_api_keys` WHERE `id` = :id AND `zid` = :zid", [':id'=>$id, ':zid'=>$zid]);
    exit('<script>window.location.href="api_config.php";</script>');
}

// 切换KEY状态
if($my == 'toggle_key'){
    $id = intval($_GET['id'] ?? 0);
    $row = $DB->getRow("SELECT `status` FROM `shua_api_keys` WHERE `id` = :id AND `zid` = :zid LIMIT 1", [':id'=>$id, ':zid'=>$zid]);
    if($row){
        $newStatus = $row['status'] == 1 ? 0 : 1;
        $DB->exec("UPDATE `shua_api_keys` SET `status` = :status WHERE `id` = :id", [':status'=>$newStatus, ':id'=>$id]);
    }
    exit('<script>window.location.href="api_config.php";</script>');
}

// 新增：修改IP白名单
if($my == 'edit_ip' && $_SERVER['REQUEST_METHOD'] == 'POST'){
    $id = intval($_POST['id'] ?? 0);
    $ip_whitelist = trim(daddslashes($_POST['ip_whitelist'] ?? ''));

    // 验证该KEY属于当前用户
    $keyRow = $DB->getRow("SELECT * FROM `shua_api_keys` WHERE `id` = :id AND `zid` = :zid LIMIT 1", [':id'=>$id, ':zid'=>$zid]);
    if(!$keyRow){
        exit('<script>alert("API KEY不存在或无权限");history.go(-1);</script>');
    }

    // 验证IP格式
    if(!empty($ip_whitelist)){
        $ips = explode(',', $ip_whitelist);
        foreach($ips as $ip){
            $ip = trim($ip);
            if(!empty($ip) && !filter_var($ip, FILTER_VALIDATE_IP)){
                exit('<script>alert("IP地址格式不正确: '.$ip.'");history.go(-1);</script>');
            }
        }
    }

    $DB->exec("UPDATE `shua_api_keys` SET `ip_whitelist` = :ip WHERE `id` = :id AND `zid` = :zid", [
        ':ip' => $ip_whitelist,
        ':id' => $id,
        ':zid' => $zid
    ]);
    exit('<script>window.location.href="api_config.php";</script>');
}

// 生成RSA密钥对
if($my == 'gen_rsa'){
    if($conf['api_rsa_enabled'] != '1'){
        exit('<script>alert("当前站点已关闭RSA签名对接");history.go(-1);</script>');
    }
    $existing = $DB->getRow("SELECT `id` FROM `shua_api_rsa` WHERE `zid` = :zid LIMIT 1", [':zid'=>$zid]);
    if($existing){
        exit('<script>alert("RSA密钥对已存在");window.location.href="api_config.php";</script>');
    }

    $keys = generateRsaKeyPair();
    $sql = "INSERT INTO `shua_api_rsa` (`zid`,`merchant_public_key`,`merchant_private_key`,`status`,`private_key_shown`,`created_at`,`updated_at`) VALUES (:zid, :mpk, :mpri, 1, 0, NOW(), NOW())";
    $DB->exec($sql, [
        ':zid'=>$zid,
        ':mpk'=>$keys['public'],
        ':mpri'=>encryptPrivateKey($keys['private'])
    ]);
    exit('<script>window.location.href="api_config.php";</script>');
}

// 重置RSA密钥对
if($my == 'reset_rsa'){
    if($conf['api_rsa_enabled'] != '1'){
        exit('<script>alert("当前站点已关闭RSA签名对接");history.go(-1);</script>');
    }
    $keys = generateRsaKeyPair();
    $sql = "UPDATE `shua_api_rsa` SET `merchant_public_key` = :mpk, `merchant_private_key` = :mpri, `private_key_shown` = 0, `updated_at` = NOW() WHERE `zid` = :zid";
    $DB->exec($sql, [
        ':mpk'=>$keys['public'],
        ':mpri'=>encryptPrivateKey($keys['private']),
        ':zid'=>$zid
    ]);
    exit('<script>window.location.href="api_config.php";</script>');
}

//  辅助函数 
function generateRandomKey($length = 32) {
    $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    $key = '';
    for($i = 0; $i < $length; $i++){
        $key .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return $key;
}

function generateRsaKeyPair() {
    $config = ['private_key_bits'=>2048, 'private_key_type'=>OPENSSL_KEYTYPE_RSA];
    $res = openssl_pkey_new($config);
    if(!$res) return null;

    openssl_pkey_export($res, $privateKey);
    $pubKeyData = openssl_pkey_get_details($res);
    $publicKey = $pubKeyData['key'];

    // 清理PEM格式（兼容PKCS#1和PKCS#8）
    $privateKey = preg_replace('/-----BEGIN\s*(RSA\s*)?PRIVATE\s*KEY-----/', '', $privateKey);
    $privateKey = preg_replace('/-----END\s*(RSA\s*)?PRIVATE\s*KEY-----/', '', $privateKey);
    $privateKey = preg_replace('/\s+/', '', trim($privateKey));

    $publicKey = preg_replace('/-----BEGIN\s*(RSA\s*)?PUBLIC\s*KEY-----/', '', $publicKey);
    $publicKey = preg_replace('/-----END\s*(RSA\s*)?PUBLIC\s*KEY-----/', '', $publicKey);
    $publicKey = preg_replace('/\s+/', '', trim($publicKey));

    return ['public'=>$publicKey, 'private'=>$privateKey];
}

function encryptPrivateKey($privateKey) {
    $key = md5(SYS_KEY . 'xiaojie_rsa_v2');
    $encrypted = '';
    for($i = 0; $i < strlen($privateKey); $i++){
        $encrypted .= $privateKey[$i] ^ $key[$i % 32];
    }
    return base64_encode($encrypted);
}

//  页面渲染 
include './head.php';

// 获取用户API KEY列表
$keyRs = $DB->query("SELECT `id`,`name`,`apikey`,`status`,`ip_whitelist`,`created_at`,`last_used_at`,`use_count` FROM `shua_api_keys` WHERE `zid` = :zid ORDER BY `created_at` DESC", [':zid'=>$zid]);
$keyList = [];
while($r = $keyRs->fetch(PDO::FETCH_ASSOC)) $keyList[] = $r;
$keyCount = count($keyList);

// 获取RSA信息
$rsaRow = $DB->getRow("SELECT * FROM `shua_api_rsa` WHERE `zid` = :zid LIMIT 1", [':zid'=>$zid]);
$hasRsa = !!$rsaRow;

$api_md5 = $conf['api_md5_enabled'] ?? '1';
$api_rsa = $conf['api_rsa_enabled'] ?? '1';
$siteurl = rtrim($siteurl, '/');
?>
<div class="col-sm-12 col-md-10 center-block" style="float:none;">
    <div class="block">
        <div class="block-title">
            <h2><i class="fa fa-plug"></i> 对接配置</h2>
        </div>

        <!-- 接口信息 -->
        <div class="panel panel-default">
            <div class="panel-heading"><i class="fa fa-info-circle"></i> 接口信息</div>
            <div class="panel-body">
                <div class="row">
                    <div class="col-sm-6">
                        <p>
                            <b>接口地址：</b>
                            <code id="apiUrl">http://<?php echo $_SERVER['HTTP_HOST']; ?>/api/index.php</code>
                            <button type="button" class="btn btn-xs btn-default" onclick="copyText('apiUrl')"><i class="fa fa-copy"></i> 复制</button>
                        </p>
                        <p>
                            <b>站点ID(zid)：</b>
                            <code id="userZid"><?php echo $zid; ?></code>
                            <button type="button" class="btn btn-xs btn-default" onclick="copyText('userZid')"><i class="fa fa-copy"></i> 复制</button>
                        </p>
                    </div>
                    <div class="col-sm-6">
                        <p><b>MD5签名：</b><?php echo $api_md5=='1'?'<span class="label label-success">已开启</span>':'<span class="label label-default">已关闭</span>'; ?></p>
                        <p><b>RSA签名：</b><?php echo $api_rsa=='1'?'<span class="label label-success">已开启</span>':'<span class="label label-default">已关闭</span>'; ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- API KEY管理 -->
        <div class="panel panel-info">
            <div class="panel-heading">
                <i class="fa fa-key"></i> API KEY管理 (MD5签名方式)
                <span class="pull-right"><?php echo $keyCount; ?> / <?php echo $max_keys; ?></span>
            </div>
            <div class="panel-body">
                <?php if($api_md5 != '1'): ?>
                    <div class="alert alert-warning">当前站点已关闭MD5签名对接方式</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover" style="font-size:13px;">
                            <thead>
                                <tr>
                                    <th>名称</th>
                                    <th>API KEY</th>
                                    <th>IP白名单</th>
                                    <th>状态</th>
                                    <th>使用次数</th>
                                    <th>最后使用</th>
                                    <th>操作</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach($keyList as $k): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($k['name']); ?></td>
                                    <td><code style="font-size:11px;"><?php echo $k['apikey']; ?></code></td>
                                    <td>
                                        <?php 
                                        $ips = !empty($k['ip_whitelist']) ? explode(',', $k['ip_whitelist']) : [];
                                        $ips = array_filter(array_map('trim', $ips));
                                        if(empty($ips)): 
                                        ?>
                                            <span class="text-muted">无限制</span>
                                        <?php else: ?>
                                            <?php foreach($ips as $ip): ?>
                                                <span class="label label-default"><?php echo $ip; ?></span>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                        <a href="javascript:void(0)" onclick="showEditIpModal(<?php echo $k['id']; ?>, '<?php echo htmlspecialchars($k['ip_whitelist'] ?? ''); ?>')" class="btn btn-xs btn-link"><i class="fa fa-edit"></i> 编辑</a>
                                    </td>
                                    <td>
                                        <?php if($k['status']==1): ?>
                                            <span class="label label-success">启用</span>
                                        <?php else: ?>
                                            <span class="label label-danger">禁用</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $k['use_count']; ?></td>
                                    <td><?php echo $k['last_used_at'] ?? '-'; ?></td>
                                    <td>
                                        <a href="api_config.php?my=toggle_key&id=<?php echo $k['id']; ?>" class="btn btn-xs btn-<?php echo $k['status']==1?'warning':'success'; ?>"><?php echo $k['status']==1?'禁用':'启用'; ?></a>
                                        <a href="api_config.php?my=del_key&id=<?php echo $k['id']; ?>" class="btn btn-xs btn-danger" onclick="return confirm('确定删除？删除后使用此KEY的对接将立即失效。');"><i class="fa fa-trash"></i></a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if($keyCount == 0): ?>
                                <tr><td colspan="7" class="text-center text-muted">暂无API KEY，点击下方按钮创建</td></tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php if($keyCount < $max_keys): ?>
                        <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#createKeyModal"><i class="fa fa-plus"></i> 创建新API KEY</button>
                    <?php else: ?>
                        <span class="text-muted">已达到API KEY数量上限</span>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- RSA密钥管理 -->
        <div class="panel panel-success">
            <div class="panel-heading"><i class="fa fa-lock"></i> RSA密钥管理</div>
            <div class="panel-body">
                <?php if($api_rsa != '1'): ?>
                    <div class="alert alert-warning">当前站点已关闭RSA签名对接方式</div>
                <?php elseif(!$hasRsa): ?>
                    <p>您尚未配置RSA密钥对。</p>
                    <p>配置后，您可以使用RSA签名方式进行API对接，安全性更高。</p>
                    <a href="api_config.php?my=gen_rsa" class="btn btn-success btn-sm" onclick="return confirm('确定生成RSA密钥对？');"><i class="fa fa-plus"></i> 生成RSA密钥对</a>
                <?php else: ?>
                    <div class="form-group">
                        <label>平台公钥（用于验证平台响应签名）</label>
                        <textarea class="form-control" rows="3" readonly onclick="this.select()"><?php echo $rsaRow['platform_public_key'] ?? $rsaRow['merchant_public_key']; ?></textarea>
                    </div>
                    <div class="form-group">
                        <label>商户公钥（请求时传递给平台验证签名）</label>
                        <textarea class="form-control" rows="3" readonly onclick="this.select()"><?php echo $rsaRow['merchant_public_key']; ?></textarea>
                    </div>
                    <div class="form-group">
                        <label>商户私钥（用于对请求签名）
                            <?php if($rsaRow['private_key_shown']==0): ?>
                                <span class="text-danger">首次查看，请立即保存</span>
                            <?php endif; ?>
                        </label>
                        <?php if($rsaRow['private_key_shown']==0): 
                            $key = md5(SYS_KEY . 'xiaojie_rsa_v2');
                            $encrypted = base64_decode($rsaRow['merchant_private_key']);
                            $decrypted = '';
                            for($i = 0; $i < strlen($encrypted); $i++){
                                $decrypted .= $encrypted[$i] ^ $key[$i % 32];
                            }
                            $DB->exec("UPDATE `shua_api_rsa` SET `private_key_shown` = 1 WHERE `zid` = :zid", [':zid'=>$zid]);
                        ?>
                        <textarea class="form-control" rows="5" readonly onclick="this.select()" style="color:#e74c3c;font-weight:bold;"><?php echo $decrypted; ?></textarea>
                        <p class="text-danger"><i class="fa fa-exclamation-triangle"></i> 【重要】私钥仅显示这一次，请立即复制保存！刷新页面后将无法再次查看。</p>
                        <?php else: ?>
                        <textarea class="form-control" rows="2" readonly placeholder="*** 私钥已展示过，无法再次查看 ***"></textarea>
                        <?php endif; ?>
                    </div>
                    <a href="api_config.php?my=reset_rsa" class="btn btn-danger btn-sm" onclick="return confirm('【警告】重置后原密钥对将立即失效，所有使用旧密钥的对接将中断！确定重置？');"><i class="fa fa-refresh"></i> 重置RSA密钥对</a>
                <?php endif; ?>
            </div>
        </div>

        <!-- 使用说明 -->
        <div class="panel panel-default">
            <div class="panel-heading"><i class="fa fa-book"></i> 对接文档</div>
            <div class="panel-body">
                <p>完整的开发文档和代码示例请访问：</p>
                <p><a href="http://<?php echo $_SERVER['HTTP_HOST']; ?>/api/index.html" target="_blank" class="btn btn-info"><i class="fa fa-external-link"></i> 查看开发文档</a></p>
                <hr>
                <h5>快速开始</h5>
                <p><b>1. MD5签名方式</b></p>
                <ol>
                    <li>创建API KEY，保存 <code>apikey</code> 和 <code>secret</code></li>
                    <li>请求时携带 <code>apikey</code> + <code>timestamp</code> + <code>sign</code></li>
                    <li>签名算法: <code>sign = MD5(apikey + timestamp + secret)</code></li>
                </ol>
                <p><b>2. RSA签名方式</b></p>
                <ol>
                    <li>生成RSA密钥对，保存 <code>商户私钥</code> 和 <code>商户公钥</code></li>
                    <li>请求时携带 <code>zid</code> + <code>merchant_public_key</code> + <code>timestamp</code> + <code>sign_type=RSA</code> + <code>sign</code></li>
                    <li>使用商户私钥对排序后的参数字符串进行 SHA256WithRSA 签名</li>
                    <li>平台用请求中的 <code>merchant_public_key</code> 验证签名</li>
                </ol>
            </div>
        </div>
    </div>
</div>

<!-- 创建KEY模态框 -->
<div class="modal fade" id="createKeyModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title">创建新API KEY</h4>
            </div>
            <form method="post" action="api_config.php?my=create_key">
                <div class="modal-body">
                    <div class="form-group">
                        <label>名称</label>
                        <input type="text" name="name" class="form-control" placeholder="例如：主站对接、备用对接" required>
                    </div>
                    <div class="form-group">
                        <label>IP白名单（可选）</label>
                        <input type="text" name="ip_whitelist" class="form-control" placeholder="多个IP用逗号分隔，留空表示不限制">
                        <span class="help-block">限制只有指定IP才能使用此KEY，提高安全性</span>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">取消</button>
                    <button type="submit" class="btn btn-primary">创建</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- 编辑IP白名单模态框 -->
<div class="modal fade" id="editIpModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title">编辑IP白名单</h4>
            </div>
            <form method="post" action="api_config.php?my=edit_ip">
                <input type="hidden" name="id" id="editIpKeyId">
                <div class="modal-body">
                    <div class="form-group">
                        <label>IP白名单</label>
                        <input type="text" name="ip_whitelist" id="editIpInput" class="form-control" placeholder="多个IP用逗号分隔，留空表示不限制">
                        <span class="help-block">限制只有指定IP才能使用此KEY。留空表示不限制任何IP。</span>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">取消</button>
                    <button type="submit" class="btn btn-primary">保存</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- 创建成功显示Secret模态框 -->
<?php if(isset($_SESSION['api_new_key'])): 
    $newKey = $_SESSION['api_new_key'];
    unset($_SESSION['api_new_key']);
?>
<div class="modal fade" id="showSecretModal" tabindex="-1" role="dialog" data-backdrop="static">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header" style="background:#e74c3c;color:#fff;">
                <h4 class="modal-title"><i class="fa fa-exclamation-triangle"></i> 重要：请立即保存Secret</h4>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger">Secret 仅在创建时显示一次，之后无法通过任何方式查看！</div>
                <div class="form-group">
                    <label>API KEY</label>
                    <input type="text" class="form-control" value="<?php echo $newKey['apikey']; ?>" readonly onclick="this.select()">
                </div>
                <div class="form-group">
                    <label>Secret（仅显示一次）</label>
                    <input type="text" class="form-control" value="<?php echo $newKey['secret']; ?>" readonly onclick="this.select()" style="color:#e74c3c;font-weight:bold;">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" data-dismiss="modal" onclick="location.reload();">我已保存</button>
            </div>
        </div>
    </div>
</div>
<script>$('#showSecretModal').modal('show');</script>
<?php endif; ?>

<script>
// 复制文本
function copyText(elementId){
    var el = document.getElementById(elementId);
    var text = el.innerText;
    var temp = document.createElement('textarea');
    temp.value = text;
    document.body.appendChild(temp);
    temp.select();
    document.execCommand('copy');
    document.body.removeChild(temp);
    alert('已复制: ' + text);
}

// 显示编辑IP白名单模态框
function showEditIpModal(keyId, currentIps){
    document.getElementById('editIpKeyId').value = keyId;
    document.getElementById('editIpInput').value = currentIps;
    $('#editIpModal').modal('show');
}
</script>

</body>
</html>
