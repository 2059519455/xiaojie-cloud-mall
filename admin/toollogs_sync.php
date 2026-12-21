<?php
// 商品动态同步处理
// 支持：全部同步、日期段同步、仅缺失同步
include "../includes/common.php";
header('Content-Type: application/json');

// 权限检查
if (!$islogin) {
    exit(json_encode(['code' => -1, 'msg' => '请先登录']));
}
adminpermission('shop', 1);

// CSRF检查（如果系统支持）
if (function_exists('checkCsrfToken') && !checkCsrfToken($_POST['csrf_token'] ?? '')) {
    // 如果系统没有CSRF函数，注释掉这行
    // exit(json_encode(['code' => -1, 'msg' => '安全验证失败']));
}

$type = $_POST['type'] ?? 'all';
$startDate = $_POST['start_date'] ?? '';
$endDate = $_POST['end_date'] ?? '';
$force = intval($_POST['force'] ?? 0);

// 统计
$success = 0;
$skip = 0;
$fail = 0;

try {
    // 构建商品查询条件
    $toolWhere = "active = 1"; // 只同步上架的商品
    $toolParams = [];
    
    if ($type === 'date_range') {
        if ($startDate) {
            $toolWhere .= " AND addtime >= :start";
            $toolParams[':start'] = $startDate . ' 00:00:00';
        }
        if ($endDate) {
            $toolWhere .= " AND addtime <= :end";
            $toolParams[':end'] = $endDate . ' 23:59:59';
        }
    }
    
    // 查询符合条件的商品
    $tools = $DB->query("SELECT tid, name, addtime FROM shua_tools WHERE {$toolWhere} ORDER BY addtime ASC", $toolParams);
    
    // 获取已存在的日期记录（用于缺失判断）
    $existingDates = [];
    if ($type === 'missing' || !$force) {
        $logs = $DB->query("SELECT DISTINCT date FROM shua_toollogs");
        while ($log = $logs->fetch()) {
            $existingDates[$log['date']] = true;
        }
    }
    
    $DB->beginTransaction();
    
    while ($tool = $tools->fetch()) {
        // 提取日期
        $date = date('Y-m-d', strtotime($tool['addtime']));
        
        // 构建动态内容
        $content = "商品【{$tool['name']}】已上架，欢迎下单购买！";
        
        // 检查是否已存在
        if (!$force) {
            $checkSql = "SELECT COUNT(*) FROM shua_toollogs WHERE date = :date OR content LIKE :content";
            $checkParams = [':date' => $date, ':content' => "%{$tool['name']}%"];
            
            // 如果是仅缺失模式，检查该日期是否有任何记录
            if ($type === 'missing' && isset($existingDates[$date])) {
                $skip++;
                continue;
            }
            
            // 检查具体商品是否已同步
            $exists = $DB->getColumn($checkSql, $checkParams);
            if ($exists > 0) {
                $skip++;
                continue;
            }
        } else {
            // 强制模式：先删除旧记录
            $DB->exec("DELETE FROM shua_toollogs WHERE content LIKE :content", [':content' => "%{$tool['name']}%"]);
        }
        
        // 插入新记录
        $insertData = [
            'content' => $content,
            'date' => $date,
            'addtime' => $tool['addtime'],
            'active' => 1
        ];
        
        $insertId = $DB->insert('shua_toollogs', $insertData);
        if ($insertId) {
            $success++;
            $existingDates[$date] = true; // 更新内存中的日期记录
        } else {
            $fail++;
        }
    }
    
    $DB->commit();
    
    echo json_encode([
        'code' => 0,
        'msg' => 'success',
        'data' => [
            'success' => $success,
            'skip' => $skip,
            'fail' => $fail,
            'type' => $type
        ]
    ]);
    
} catch (Exception $e) {
    $DB->rollBack();
    echo json_encode([
        'code' => -1,
        'msg' => '同步失败：' . $e->getMessage()
    ]);
}
