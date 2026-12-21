<?php
// 核心PHP初始化
include("../includes/common.php");
define('IN_CRONLITE', true);
define('IN_ADMIN', true);

// 优先识别AJAX请求
$isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && 
          strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

// 登录状态校验
if ($islogin != 1) {
    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['code' => -1, 'msg' => '登录已过期，请刷新页面重新登录'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    exit("<script>window.location.href='./login.php';</script>");
}

// 清空输出缓冲区，防止JSON污染
if ($isAjax) {
    ob_clean();
}

// 兼容x_real_ip函数
if (!function_exists('x_real_ip')) {
    function x_real_ip() {
        $ip = $_SERVER['REMOTE_ADDR'];
        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ips = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
            $ip = trim($ips[0]);
        } elseif (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            $ip = $_SERVER['HTTP_CLIENT_IP'];
        }
        return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : $_SERVER['REMOTE_ADDR'];
    }
}
$currentIp = x_real_ip();

// 处理所有POST/AJAX请求
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $response = ['code' => 1, 'msg' => '未知错误', 'data' => null];
    
    try {
        switch ($_POST['action']) {
            case 'add':
                $ip = trim($_POST['ip_address'] ?? '');
                $reason = trim($_POST['reason'] ?? '');
                
                if (empty($ip)) {
                    throw new Exception('IP地址不能为空');
                }
                if (!filter_var($ip, FILTER_VALIDATE_IP)) {
                    throw new Exception('请输入有效的IP地址格式');
                }
                
                // 检查重复
                $exists = $DB->getRow("SELECT id FROM ".DBQZ."_ip_blacklist WHERE ip_address = ? LIMIT 1", [$ip]);
                if ($exists) {
                    throw new Exception('该IP已存在于黑名单中');
                }
                
                // 插入数据
                $result = $DB->exec("INSERT INTO ".DBQZ."_ip_blacklist (ip_address, reason, is_enabled, created_at) VALUES (?, ?, 1, NOW())", [$ip, $reason]);
                if ($result === false) {
                    throw new Exception('数据库插入失败，请检查表结构是否正确');
                }
                
                $newId = $DB->lastInsertId();
                $newData = $DB->getRow("SELECT * FROM ".DBQZ."_ip_blacklist WHERE id = ?", [$newId]);
                if (!$newData) {
                    throw new Exception('IP添加成功，但获取记录失败');
                }
                
                $response = ['code' => 0, 'msg' => "IP {$ip} 已成功添加到黑名单", 'data' => $newData];
                break;

            // 新增：批量添加IP
            case 'batch_add':
                $ipListText = trim($_POST['ip_list'] ?? '');
                $reason = trim($_POST['batch_reason'] ?? '');
                
                if (empty($ipListText)) {
                    throw new Exception('请输入要添加的IP地址，一行一个');
                }
                
                // 按换行分割，处理Windows和Linux换行符，过滤空行和空格
                $ipList = preg_split('/\r\n|\n|\r/', $ipListText);
                $ipList = array_map('trim', $ipList);
                $ipList = array_filter($ipList, function($item) {
                    return !empty($item);
                });
                
                if (empty($ipList)) {
                    throw new Exception('没有检测到有效的IP地址');
                }
                
                $successCount = 0;
                $failCount = 0;
                $failList = [];
                $successList = [];
                
                // 去重
                $ipList = array_unique($ipList);
                
                foreach ($ipList as $ip) {
                    // 验证IP格式
                    if (!filter_var($ip, FILTER_VALIDATE_IP)) {
                        $failCount++;
                        $failList[] = "{$ip}（格式无效）";
                        continue;
                    }
                    
                    // 检查是否已存在
                    $exists = $DB->getRow("SELECT id FROM ".DBQZ."_ip_blacklist WHERE ip_address = ? LIMIT 1", [$ip]);
                    if ($exists) {
                        $failCount++;
                        $failList[] = "{$ip}（已存在）";
                        continue;
                    }
                    
                    // 执行插入
                    $result = $DB->exec("INSERT INTO ".DBQZ."_ip_blacklist (ip_address, reason, is_enabled, created_at) VALUES (?, ?, 1, NOW())", [$ip, $reason]);
                    if ($result) {
                        $successCount++;
                        $successList[] = $ip;
                    } else {
                        $failCount++;
                        $failList[] = "{$ip}（插入失败）";
                    }
                }
                
                // 构建返回消息
                $msg = "批量添加完成：成功{$successCount}个";
                if ($failCount > 0) {
                    $msg .= "，失败{$failCount}个<br>失败原因：<br>" . implode('<br>', $failList);
                }
                
                $response = [
                    'code' => 0,
                    'msg' => $msg,
                    'data' => [
                        'success_count' => $successCount,
                        'fail_count' => $failCount,
                        'success_list' => $successList,
                        'fail_list' => $failList
                    ]
                ];
                break;

            // 新增：批量操作（删除/启用/禁用）
            case 'batch_action':
                $ids = $_POST['ids'] ?? [];
                $actionType = trim($_POST['action_type'] ?? '');
                
                if (empty($ids) || !is_array($ids)) {
                    throw new Exception('请先选择要操作的记录');
                }
                if (!in_array($actionType, ['delete', 'enable', 'disable'])) {
                    throw new Exception('无效的操作类型');
                }
                
                // 预处理IN查询的占位符
                $idArr = array_map('intval', $ids);
                $placeholders = implode(',', array_fill(0, count($idArr), '?'));
                
                switch ($actionType) {
                    case 'delete':
                        $DB->exec("DELETE FROM ".DBQZ."_ip_blacklist WHERE id IN ({$placeholders})", $idArr);
                        $msg = "已成功删除 " . count($idArr) . " 条黑名单记录";
                        break;
                    case 'enable':
                        $DB->exec("UPDATE ".DBQZ."_ip_blacklist SET is_enabled = 1 WHERE id IN ({$placeholders})", $idArr);
                        $msg = "已成功启用 " . count($idArr) . " 条黑名单记录";
                        break;
                    case 'disable':
                        $DB->exec("UPDATE ".DBQZ."_ip_blacklist SET is_enabled = 0 WHERE id IN ({$placeholders})", $idArr);
                        $msg = "已成功禁用 " . count($idArr) . " 条黑名单记录";
                        break;
                }
                
                $response = ['code' => 0, 'msg' => $msg, 'data' => ['count' => count($idArr), 'action' => $actionType]];
                break;
                
            case 'delete':
                $id = intval($_POST['id'] ?? 0);
                
                if ($id <= 0) {
                    throw new Exception('无效的记录ID');
                }
                
                $info = $DB->getRow("SELECT ip_address FROM ".DBQZ."_ip_blacklist WHERE id = ?", [$id]);
                if (!$info) {
                    throw new Exception('该IP记录不存在');
                }
                
                $DB->exec("DELETE FROM ".DBQZ."_ip_blacklist WHERE id = ?", [$id]);
                $response = ['code' => 0, 'msg' => "IP " . $info['ip_address'] . " 已成功从黑名单删除", 'data' => ['id' => $id]];
                break;
                
            case 'toggle':
                $id = intval($_POST['id'] ?? 0);
                
                if ($id <= 0) {
                    throw new Exception('无效的记录ID');
                }
                
                $exists = $DB->getRow("SELECT id, ip_address, is_enabled FROM ".DBQZ."_ip_blacklist WHERE id = ? LIMIT 1", [$id]);
                if (!$exists) {
                    throw new Exception('该IP记录不存在');
                }
                
                $DB->exec("UPDATE ".DBQZ."_ip_blacklist SET is_enabled = 1 - is_enabled WHERE id = ?", [$id]);
                $newStatus = $DB->getRow("SELECT is_enabled, ip_address FROM ".DBQZ."_ip_blacklist WHERE id = ?", [$id]);
                if (!$newStatus) {
                    throw new Exception('状态更新失败');
                }
                
                $statusText = $newStatus['is_enabled'] ? '启用' : '禁用';
                $response = ['code' => 0, 'msg' => "IP {$newStatus['ip_address']} 已{$statusText}", 'data' => ['id' => $id, 'is_enabled' => intval($newStatus['is_enabled'])]];
                break;
                
            case 'list':
                $list = $DB->getAll("SELECT * FROM ".DBQZ."_ip_blacklist ORDER BY created_at DESC LIMIT 100");
                $response = ['code' => 0, 'msg' => 'success', 'data' => $list ?: []];
                break;
                
            case 'stats':
                $stats = $DB->getRow("SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN is_enabled = 1 THEN 1 ELSE 0 END) as enabled,
                    SUM(CASE WHEN is_enabled = 0 THEN 1 ELSE 0 END) as disabled
                FROM ".DBQZ."_ip_blacklist");
                $stats['total'] = intval($stats['total'] ?? 0);
                $stats['enabled'] = intval($stats['enabled'] ?? 0);
                $stats['disabled'] = intval($stats['disabled'] ?? 0);
                $response = ['code' => 0, 'msg' => 'success', 'data' => $stats];
                break;
                
            default:
                throw new Exception('无效的操作类型');
        }
    } catch (Exception $e) {
        $response = ['code' => 1, 'msg' => $e->getMessage()];
    }
    
    // AJAX请求返回纯JSON
    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    // 非AJAX表单提交
    $msg = $response['msg'];
    $msgType = $response['code'] === 0 ? 'success' : 'error';
}

// 页面数据查询
$stats = $DB->getRow("SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN is_enabled = 1 THEN 1 ELSE 0 END) as enabled,
    SUM(CASE WHEN is_enabled = 0 THEN 1 ELSE 0 END) as disabled
FROM ".DBQZ."_ip_blacklist");
$stats['total'] = intval($stats['total'] ?? 0);
$stats['enabled'] = intval($stats['enabled'] ?? 0);
$stats['disabled'] = intval($stats['disabled'] ?? 0);

$blacklist = $DB->getAll("SELECT * FROM ".DBQZ."_ip_blacklist ORDER BY created_at DESC LIMIT 100");
$isCurrentIpBlacklisted = $DB->getRow("SELECT id FROM ".DBQZ."_ip_blacklist WHERE ip_address = ? AND is_enabled = 1 LIMIT 1", [$currentIp]);

// HTML页面输出
$title = 'IP黑名单管理';
include './head.php';
?>

<!-- 引入layer弹窗库 -->


<?php if (isset($msg) && !empty($msg)): ?>
<div class="col-lg-12">
    <div class="alert alert-<?php echo $msgType === 'success' ? 'success' : 'danger'; ?>">
        <i class="fa fa-<?php echo $msgType === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
        <?php echo htmlspecialchars($msg); ?>
    </div>
</div>
<?php endif; ?>

<div class="col-lg-12">
    <!-- 当前IP状态 -->
    <div class="block full">
        <div class="block-title">
            <h2><i class="fa fa-shield"></i> IP黑名单管理</h2>
        </div>
        <div class="alert <?php echo $isCurrentIpBlacklisted ? 'alert-danger' : 'alert-info'; ?>">
            <i class="fa <?php echo $isCurrentIpBlacklisted ? 'fa-lock' : 'fa-info-circle'; ?>"></i>
            <strong>当前管理IP：</strong>
            <code style="font-size: 14px;"><?php echo htmlspecialchars($currentIp); ?></code>
            <?php if($isCurrentIpBlacklisted): ?>
                <span class="label label-danger"><i class="fa fa-ban"></i> 已被封禁</span>
            <?php endif; ?>
        </div>
    </div>

    <!-- 统计卡片 -->
    <div class="row">
        <div class="col-sm-4">
            <div class="widget">
                <div class="widget-content widget-content-mini text-right clearfix">
                    <div class="widget-icon pull-left themed-background-default">
                        <i class="fa fa-list text-light"></i>
                    </div>
                    <h2 class="widget-heading h3"><strong><span id="stat-total"><?php echo $stats['total']; ?></span></strong></h2>
                    <span class="text-muted">黑名单总数</span>
                </div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="widget">
                <div class="widget-content widget-content-mini text-right clearfix">
                    <div class="widget-icon pull-left themed-background-success">
                        <i class="fa fa-check-circle text-light"></i>
                    </div>
                    <h2 class="widget-heading h3 text-success"><strong><span id="stat-enabled"><?php echo $stats['enabled']; ?></span></strong></h2>
                    <span class="text-muted">已启用</span>
                </div>
            </div>
        </div>
        <div class="col-sm-4">
            <div class="widget">
                <div class="widget-content widget-content-mini text-right clearfix">
                    <div class="widget-icon pull-left themed-background-danger">
                        <i class="fa fa-ban text-light"></i>
                    </div>
                    <h2 class="widget-heading h3 text-danger"><strong><span id="stat-disabled"><?php echo $stats['disabled']; ?></span></strong></h2>
                    <span class="text-muted">已禁用</span>
                </div>
            </div>
        </div>
    </div>

    <!-- 单个添加表单 -->
    <div class="block full">
        <div class="block-title">
            <h2><i class="fa fa-plus-circle"></i> 单个添加封禁IP</h2>
        </div>
        <form id="addIpForm" class="form-inline" onsubmit="return false;">
            <input type="hidden" name="action" value="add">
            <div class="form-group" style="margin-right: 10px;">
                <div class="input-group">
                    <span class="input-group-addon"><i class="fa fa-globe"></i></span>
                    <input type="text" name="ip_address" id="ip_address" class="form-control" placeholder="输入IP地址" style="width: 200px;" autocomplete="off">
                </div>
            </div>
            <div class="form-group" style="margin-right: 10px;">
                <input type="text" name="reason" id="reason" class="form-control" placeholder="封禁原因（可选）" style="width: 250px;" autocomplete="off">
            </div>
            <button type="button" class="btn btn-primary" id="btnAdd" onclick="submitAdd()">
                <i class="fa fa-plus"></i> 添加封禁
            </button>
            <button type="button" class="btn btn-default" onclick="clearForm()">
                <i class="fa fa-eraser"></i> 清空
            </button>
        </form>
    </div>

    <!-- 新增：批量添加表单 -->
    <div class="block full">
        <div class="block-title">
            <h2><i class="fa fa-plus-square"></i> 批量添加封禁IP</h2>
        </div>
        <form id="batchAddForm" class="form-horizontal" onsubmit="return false;">
            <input type="hidden" name="action" value="batch_add">
            <div class="form-group">
                <label class="col-md-2 control-label">IP地址列表</label>
                <div class="col-md-8">
                    <textarea name="ip_list" id="ip_list" class="form-control" rows="6" placeholder="请输入IP地址，一行一个，支持批量粘贴" style="resize: vertical;"></textarea>
                    <span class="help-block">一行一个IP地址，自动过滤空行和重复IP</span>
                </div>
            </div>
            <div class="form-group">
                <label class="col-md-2 control-label">统一封禁原因</label>
                <div class="col-md-8">
                    <input type="text" name="batch_reason" id="batch_reason" class="form-control" placeholder="可选，所有批量添加的IP共用此原因" autocomplete="off">
                </div>
            </div>
            <div class="form-group form-actions">
                <div class="col-md-8 col-md-offset-2">
                    <button type="button" class="btn btn-primary" id="btnBatchAdd" onclick="submitBatchAdd()">
                        <i class="fa fa-plus"></i> 批量添加封禁
                    </button>
                    <button type="button" class="btn btn-default" onclick="clearBatchForm()">
                        <i class="fa fa-eraser"></i> 清空内容
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- 黑名单列表 -->
    <div class="block full">
        <div class="block-title">
            <h2><i class="fa fa-list-ul"></i> 黑名单列表</h2>
            <!-- 新增：批量操作按钮 -->
            <div class="block-options pull-right">
                <button type="button" class="btn btn-sm btn-success" onclick="batchAction('enable')" style="margin-right: 5px;">
                    <i class="fa fa-check-circle"></i> 批量启用
                </button>
                <button type="button" class="btn btn-sm btn-warning" onclick="batchAction('disable')" style="margin-right: 5px;">
                    <i class="fa fa-ban"></i> 批量禁用
                </button>
                <button type="button" class="btn btn-sm btn-danger" onclick="batchAction('delete')">
                    <i class="fa fa-trash-o"></i> 批量删除
                </button>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-vcenter table-striped table-hover">
                <thead>
                    <tr>
                        <!-- 新增：全选复选框 -->
                        <th style="width: 50px;" class="text-center">
                            <input type="checkbox" id="checkAll" onclick="toggleCheckAll()">
                        </th>
                        <th style="width: 180px;">IP地址</th>
                        <th>封禁原因</th>
                        <th style="width: 150px;">创建时间</th>
                        <th style="width: 80px;" class="text-center">状态</th>
                        <th style="width: 120px;" class="text-center">操作</th>
                    </tr>
                </thead>
                <tbody id="ipTableBody">
                    <?php if (empty($blacklist)): ?>
                    <tr id="emptyRow">
                        <td colspan="6" class="text-center" style="padding: 40px; color: #999;">
                            <i class="fa fa-inbox fa-3x"></i><br><br>暂无黑名单记录
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($blacklist as $item): ?>
                    <tr data-id="<?php echo $item['id']; ?>">
                        <!-- 新增：行复选框 -->
                        <td class="text-center">
                            <input type="checkbox" class="ipCheck" value="<?php echo $item['id']; ?>">
                        </td>
                        <td><code><?php echo htmlspecialchars($item['ip_address']); ?></code></td>
                        <td><?php echo $item['reason'] ? htmlspecialchars($item['reason']) : '<span class="text-muted"><em>未填写</em></span>'; ?></td>
                        <td><small class="text-muted"><?php echo date('Y-m-d H:i', strtotime($item['created_at'])); ?></small></td>
                        <td class="text-center">
                            <span class="label label-<?php echo $item['is_enabled'] ? 'success' : 'default'; ?>" id="status-<?php echo $item['id']; ?>">
                                <i class="fa fa-<?php echo $item['is_enabled'] ? 'check' : 'ban'; ?>"></i> <?php echo $item['is_enabled'] ? '启用' : '禁用'; ?>
                            </span>
                        </td>
                        <td class="text-center">
                            <button class="btn btn-xs btn-default" onclick="toggleIp(<?php echo $item['id']; ?>, <?php echo $item['is_enabled']; ?>)" title="<?php echo $item['is_enabled'] ? '点击禁用' : '点击启用'; ?>">
                                <i class="fa fa-power-off <?php echo $item['is_enabled'] ? 'text-success' : 'text-muted'; ?>"></i>
                            </button>
                            <button class="btn btn-xs btn-danger" onclick="deleteIp(<?php echo $item['id']; ?>, '<?php echo htmlspecialchars($item['ip_address']); ?>')" title="删除">
                                <i class="fa fa-trash-o"></i>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
var loadIndex = null;

// 清空单个添加表单
function clearForm() {
    document.getElementById('ip_address').value = '';
    document.getElementById('reason').value = '';
    document.getElementById('ip_address').focus();
}

// 清空批量添加表单
function clearBatchForm() {
    document.getElementById('ip_list').value = '';
    document.getElementById('batch_reason').value = '';
    document.getElementById('ip_list').focus();
}

// 单个添加提交
function submitAdd() {
    var ip = document.getElementById('ip_address').value.trim();
    var reason = document.getElementById('reason').value.trim();
    var btn = document.getElementById('btnAdd');
    
    if (!ip) {
        layer.msg('请输入IP地址', { icon: 0, time: 2000 });
        document.getElementById('ip_address').focus();
        return;
    }
    
    var ipRegex = /^(\d{1,3}\.){3}\d{1,3}$/;
    if (!ipRegex.test(ip)) {
        layer.msg('IP格式不正确（示例：192.168.1.1）', { icon: 0, time: 3000 });
        document.getElementById('ip_address').focus();
        return;
    }
    
    btn.disabled = true;
    btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> 添加中...';
    
    $.ajax({
        url: 'ips.php',
        type: 'POST',
        data: { action: 'add', ip_address: ip, reason: reason },
        dataType: 'json',
        timeout: 5000,
        beforeSend: function() {
            if (loadIndex) layer.close(loadIndex);
            loadIndex = layer.load(2, { shade: [0.1, '#fff'] });
        },
        success: function(res) {
            if (res.code === 0) {
                layer.msg(res.msg, { icon: 1, time: 2000 });
                clearForm();
                refreshList();
                updateStats();
            } else if (res.code === -1) {
                layer.alert(res.msg, { icon: 2, title: '登录过期' }, function() {
                    window.location.reload();
                });
            } else {
                layer.alert(res.msg, { icon: 2, title: '添加失败' });
            }
        },
        error: function(xhr, status, error) {
            var msg = '请求失败';
            if (status === 'timeout') msg = '请求超时（5秒无响应）';
            else if (xhr.status === 404) msg = '页面不存在（ips.php路径错误）';
            else if (xhr.status === 500) msg = '服务器内部错误，请检查PHP代码语法';
            else if (status === 'parsererror') msg = '返回数据格式错误，请检查页面是否有额外输出';
            layer.msg(msg, { icon: 2, time: 3000 });
        },
        complete: function() {
            btn.disabled = false;
            btn.innerHTML = '<i class="fa fa-plus"></i> 添加封禁';
            if (loadIndex) {
                layer.close(loadIndex);
                loadIndex = null;
            }
        }
    });
}

// 新增：批量添加提交
function submitBatchAdd() {
    var ipList = document.getElementById('ip_list').value.trim();
    var reason = document.getElementById('batch_reason').value.trim();
    var btn = document.getElementById('btnBatchAdd');
    
    if (!ipList) {
        layer.msg('请输入要添加的IP地址，一行一个', { icon: 0, time: 2000 });
        document.getElementById('ip_list').focus();
        return;
    }
    
    btn.disabled = true;
    btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> 批量添加中...';
    
    $.ajax({
        url: 'ips.php',
        type: 'POST',
        data: { action: 'batch_add', ip_list: ipList, batch_reason: reason },
        dataType: 'json',
        timeout: 10000,
        beforeSend: function() {
            if (loadIndex) layer.close(loadIndex);
            loadIndex = layer.load(2, { shade: [0.1, '#fff'] });
        },
        success: function(res) {
            if (res.code === 0) {
                layer.alert(res.msg, { icon: 1, title: '批量添加完成' });
                clearBatchForm();
                refreshList();
                updateStats();
            } else if (res.code === -1) {
                layer.alert(res.msg, { icon: 2, title: '登录过期' }, function() {
                    window.location.reload();
                });
            } else {
                layer.alert(res.msg, { icon: 2, title: '批量添加失败' });
            }
        },
        error: function(xhr, status, error) {
            var msg = '请求失败';
            if (status === 'timeout') msg = '请求超时（10秒无响应）';
            else if (xhr.status === 404) msg = '页面不存在（ips.php路径错误）';
            else if (xhr.status === 500) msg = '服务器内部错误，请检查PHP代码语法';
            layer.msg(msg, { icon: 2, time: 3000 });
        },
        complete: function() {
            btn.disabled = false;
            btn.innerHTML = '<i class="fa fa-plus"></i> 批量添加封禁';
            if (loadIndex) {
                layer.close(loadIndex);
                loadIndex = null;
            }
        }
    });
}

// 新增：全选/取消全选
function toggleCheckAll() {
    var checkAll = document.getElementById('checkAll');
    var checkItems = document.getElementsByClassName('ipCheck');
    for (var i = 0; i < checkItems.length; i++) {
        checkItems[i].checked = checkAll.checked;
    }
}

// 新增：获取选中的ID列表
function getCheckedIds() {
    var checkItems = document.getElementsByClassName('ipCheck');
    var ids = [];
    for (var i = 0; i < checkItems.length; i++) {
        if (checkItems[i].checked) {
            ids.push(checkItems[i].value);
        }
    }
    return ids;
}

// 新增：批量操作
function batchAction(actionType) {
    var ids = getCheckedIds();
    if (ids.length === 0) {
        layer.msg('请先选择要操作的记录', { icon: 0, time: 2000 });
        return;
    }
    
    // 操作确认文案
    var confirmText = '';
    var confirmTitle = '';
    switch (actionType) {
        case 'enable':
            confirmText = '确定要启用选中的 ' + ids.length + ' 条黑名单记录吗？';
            confirmTitle = '确认批量启用';
            break;
        case 'disable':
            confirmText = '确定要禁用选中的 ' + ids.length + ' 条黑名单记录吗？';
            confirmTitle = '确认批量禁用';
            break;
        case 'delete':
            confirmText = '确定要删除选中的 ' + ids.length + ' 条黑名单记录吗？此操作不可恢复！';
            confirmTitle = '确认批量删除';
            break;
    }
    
    layer.confirm(confirmText, {
        title: confirmTitle,
        icon: actionType === 'delete' ? 3 : 0,
        btn: ['确定', '取消']
    }, function(index) {
        layer.close(index);
        
        if (loadIndex) layer.close(loadIndex);
        loadIndex = layer.load(2, { shade: [0.1, '#fff'] });
        
        $.ajax({
            url: 'ips.php',
            type: 'POST',
            data: { action: 'batch_action', action_type: actionType, ids: ids },
            dataType: 'json',
            timeout: 8000,
            success: function(res) {
                if (res.code === 0) {
                    layer.msg(res.msg, { icon: 1, time: 2000 });
                    // 取消全选
                    document.getElementById('checkAll').checked = false;
                    refreshList();
                    updateStats();
                } else if (res.code === -1) {
                    layer.alert(res.msg, { icon: 2, title: '登录过期' }, function() {
                        window.location.reload();
                    });
                } else {
                    layer.alert(res.msg, { icon: 2 });
                }
            },
            error: function() {
                layer.msg('操作失败，请重试', { icon: 2, time: 2000 });
            },
            complete: function() {
                if (loadIndex) {
                    layer.close(loadIndex);
                    loadIndex = null;
                }
            }
        });
    });
}

// 刷新列表
function refreshList() {
    $.ajax({
        url: 'ips.php',
        type: 'POST',
        data: { action: 'list' },
        dataType: 'json',
        success: function(res) {
            if (res.code === 0) {
                renderTable(res.data);
            }
        },
        error: function() {
            console.error('列表刷新失败');
        }
    });
}

// 渲染表格
function renderTable(data) {
    var tbody = document.getElementById('ipTableBody');
    
    if (!data || data.length === 0) {
        tbody.innerHTML = '<tr id="emptyRow"><td colspan="6" class="text-center" style="padding: 40px; color: #999;"><i class="fa fa-inbox fa-3x"></i><br><br>暂无黑名单记录</td></tr>';
        return;
    }
    
    var html = '';
    for (var i = 0; i < data.length; i++) {
        var item = data[i];
        var statusClass = item.is_enabled == 1 ? 'success' : 'default';
        var statusText = item.is_enabled == 1 ? '启用' : '禁用';
        var statusIcon = item.is_enabled == 1 ? 'check' : 'ban';
        var reason = item.reason ? escapeHtml(item.reason) : '<span class="text-muted"><em>未填写</em></span>';
        
        html += '<tr data-id="' + item.id + '">' +
            '<td class="text-center"><input type="checkbox" class="ipCheck" value="' + item.id + '"></td>' +
            '<td><code>' + escapeHtml(item.ip_address) + '</code></td>' +
            '<td>' + reason + '</td>' +
            '<td><small class="text-muted">' + formatDate(item.created_at) + '</small></td>' +
            '<td class="text-center"><span class="label label-' + statusClass + '" id="status-' + item.id + '"><i class="fa fa-' + statusIcon + '"></i> ' + statusText + '</span></td>' +
            '<td class="text-center">' +
            '<button class="btn btn-xs btn-default" onclick="toggleIp(' + item.id + ', ' + item.is_enabled + ')" title="' + (item.is_enabled == 1 ? '点击禁用' : '点击启用') + '">' +
            '<i class="fa fa-power-off ' + (item.is_enabled == 1 ? 'text-success' : 'text-muted') + '"></i>' +
            '</button> ' +
            '<button class="btn btn-xs btn-danger" onclick="deleteIp(' + item.id + ', \'' + escapeHtml(item.ip_address) + '\')" title="删除">' +
            '<i class="fa fa-trash-o"></i>' +
            '</button>' +
            '</td>' +
            '</tr>';
    }
    tbody.innerHTML = html;
    // 重置全选框状态
    document.getElementById('checkAll').checked = false;
}

// 更新统计
function updateStats() {
    $.ajax({
        url: 'ips.php',
        type: 'POST',
        data: { action: 'stats' },
        dataType: 'json',
        success: function(res) {
            if (res.code === 0) {
                document.getElementById('stat-total').innerText = res.data.total;
                document.getElementById('stat-enabled').innerText = res.data.enabled;
                document.getElementById('stat-disabled').innerText = res.data.disabled;
            }
        },
        error: function() {
            console.error('统计更新失败');
        }
    });
}

// 删除IP
function deleteIp(id, ip) {
    var row = document.querySelector('tr[data-id="' + id + '"]');
    var btn = row ? row.querySelector('.btn-danger') : null;

    layer.confirm('确定要删除 IP <code style="background:#f5f5f5;padding:2px 4px;">' + ip + '</code> 吗？', {
        title: '确认删除',
        icon: 3,
        btn: ['确定删除', '取消']
    }, function(index) {
        layer.close(index);
        
        if (btn) btn.disabled = true;
        
        if (loadIndex) layer.close(loadIndex);
        loadIndex = layer.load(2, { shade: [0.1, '#fff'] });
        
        $.ajax({
            url: 'ips.php',
            type: 'POST',
            data: { action: 'delete', id: id },
            dataType: 'json',
            success: function(res) {
                if (res.code === 0) {
                    layer.msg(res.msg, { icon: 1, time: 2000 });
                    if (row) {
                        row.style.transition = 'all 0.3s';
                        row.style.opacity = '0';
                        setTimeout(function() {
                            row.remove();
                            if (document.getElementById('ipTableBody').children.length === 0) {
                                document.getElementById('ipTableBody').innerHTML = '<tr id="emptyRow"><td colspan="6" class="text-center" style="padding: 40px; color: #999;"><i class="fa fa-inbox fa-3x"></i><br><br>暂无黑名单记录</td></tr>';
                            }
                            updateStats();
                        }, 300);
                    }
                } else if (res.code === -1) {
                    layer.alert(res.msg, { icon: 2, title: '登录过期' }, function() {
                        window.location.reload();
                    });
                } else {
                    layer.alert(res.msg, { icon: 2 });
                    if (btn) btn.disabled = false;
                }
            },
            error: function() {
                layer.msg('删除失败，请重试', { icon: 2, time: 2000 });
                if (btn) btn.disabled = false;
            },
            complete: function() {
                if (loadIndex) {
                    layer.close(loadIndex);
                    loadIndex = null;
                }
            }
        });
    });
}

// 切换状态
function toggleIp(id, currentStatus) {
    var row = document.querySelector('tr[data-id="' + id + '"]');
    var btn = row ? row.querySelector('.btn-default') : null;

    if (btn) btn.disabled = true;
    
    if (loadIndex) layer.close(loadIndex);
    loadIndex = layer.load(2, { shade: [0.1, '#fff'] });
    
    $.ajax({
        url: 'ips.php',
        type: 'POST',
        data: { action: 'toggle', id: id },
        dataType: 'json',
        success: function(res) {
            if (res.code === 0) {
                layer.msg(res.msg, { icon: 1, time: 1500 });
                var newStatus = res.data.is_enabled;
                var statusLabel = document.getElementById('status-' + id);
                if (statusLabel) {
                    if (newStatus === 1) {
                        statusLabel.className = 'label label-success';
                        statusLabel.innerHTML = '<i class="fa fa-check"></i> 启用';
                    } else {
                        statusLabel.className = 'label label-default';
                        statusLabel.innerHTML = '<i class="fa fa-ban"></i> 禁用';
                    }
                }
                updateStats();
                setTimeout(function() {
                    refreshList();
                }, 500);
            } else if (res.code === -1) {
                layer.alert(res.msg, { icon: 2, title: '登录过期' }, function() {
                    window.location.reload();
                });
            } else {
                layer.alert(res.msg, { icon: 2 });
            }
        },
        error: function() {
            layer.msg('操作失败，请重试', { icon: 2, time: 2000 });
        },
        complete: function() {
            if (btn) btn.disabled = false;
            if (loadIndex) {
                layer.close(loadIndex);
                loadIndex = null;
            }
        }
    });
}

// 回车提交
document.addEventListener('DOMContentLoaded', function() {
    var ipInput = document.getElementById('ip_address');
    var reasonInput = document.getElementById('reason');
    if (ipInput) {
        ipInput.addEventListener('keypress', function(e) {
            if (e.keyCode === 13) submitAdd();
        });
    }
    if (reasonInput) {
        reasonInput.addEventListener('keypress', function(e) {
            if (e.keyCode === 13) submitAdd();
        });
    }
});

// HTML转义
function escapeHtml(text) {
    if (!text) return '';
    var map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return text.replace(/[&<>"']/g, function(m) { return map[m]; });
}

// 日期格式化
function formatDate(dateStr) {
    if (!dateStr) return '-';
    var date = new Date(dateStr.replace(' ', 'T'));
    if (isNaN(date.getTime())) return dateStr;
    return date.getFullYear() + '-' + 
           pad(date.getMonth() + 1) + '-' + 
           pad(date.getDate()) + ' ' + 
           pad(date.getHours()) + ':' + 
           pad(date.getMinutes());
}

function pad(n) {
    return n < 10 ? '0' + n : n;
}
</script>

<?php include './foot.php'; ?>
