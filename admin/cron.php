<?php


include("../includes/common.php");


require_once __DIR__ . '/ai/bootstrap.php';
$cron_authed = false;
if(ai_check_login()) {
    $cron_authed = true;
} else {
    $monitor_key = $DB->getColumn("SELECT v FROM pre_config WHERE k='monitor_key'");
    if(!empty($monitor_key) && isset($_GET['key']) && is_string($_GET['key']) && hash_equals(strval($monitor_key), strval($_GET['key']))) {
        $cron_authed = true;
    }
}
if(!$cron_authed) {
    header('Content-Type: application/json; charset=utf-8');
    exit(json_encode(array('code' => 0, 'msg' => 'Access Denied：未登录或计划任务密钥无效'), JSON_UNESCAPED_UNICODE));
}


$autoreorder = $DB->getColumn("SELECT v FROM pre_config WHERE k='autoreorder'");


$autoreorder_config = [];
$config_keys = [
    'autoreorder_interval' => 5,
    'autoreorder_limit' => 50,
    'autoreorder_max_retries' => 3,
    'autoreorder_status' => '0,1,2',
    'autoreorder_after' => 10,
    'autoreorder_timeout' => 30
];

foreach($config_keys as $key => $default) {
    $value = $DB->getColumn("SELECT v FROM pre_config WHERE k=:__cs0",array(':__cs0' => $key));
    $autoreorder_config[$key] = $value !== false ? $value : $default;
}


$last_reorder_time = $DB->getColumn("SELECT v FROM pre_config WHERE k='last_reorder_time'");
$current_time = time();


$should_reorder = false;
if($autoreorder == 1) {
    if(!$last_reorder_time || ($current_time - strtotime($last_reorder_time) >= $autoreorder_config['autoreorder_interval'] * 60)) {
        $should_reorder = true;
    }
}


if($should_reorder || $_GET['action'] == 'reorder') {
    try {
        
        $config_check = $DB->query("SELECT 1 FROM pre_config LIMIT 1");
        if ($config_check !== false) {
            
            $DB->exec("REPLACE INTO pre_config SET k='last_reorder_time',v=:__cs0",array(':__cs0' => $date));
        }
        
        
        $result = autoReorder($autoreorder_config);
        
        
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'code' => 1,
            'msg' => "自动补单完成，处理订单{$result['processed']}个，成功{$result['success']}个，失败{$result['failed']}个"
        ], JSON_UNESCAPED_UNICODE);
        exit;
    } catch (Exception $e) {
        
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'code' => 0,
            'msg' => '执行错误：' . $e->getMessage()
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}


function autoReorder($config) {
    global $DB, $date;
    
    $processed = 0;
    $success = 0;
    $failed = 0;
    
    try {
        
        $tables = ['shua_orders', 'shua_goods', 'shua_kms', 'shua_shequ'];
        foreach ($tables as $table) {
            $check = $DB->query("SELECT 1 FROM {$table} LIMIT 1");
            if ($check === false) {
                throw new Exception("表 {$table} 不存在");
            }
        }
        
        
        $status_array = explode(',', strval($config['autoreorder_status']));
        $status_condition = [];
        $include_djzt2 = false;
        
        foreach ($status_array as $status) {
            $status = trim($status);
            if ($status === 'djzt2') {
                $include_djzt2 = true;
            } elseif (ctype_digit($status)) {
                // 修复：仅接受纯数字状态码，intval 净化后方可进 SQL
                $status_condition[] = intval($status);
            }
        }
        
        
        if ($_GET['action'] == 'reorder' && isset($_GET['debug'])) {
            echo "<pre>";
            echo "自动补单配置: " . print_r($config, true);
            echo "状态数组: " . print_r($status_array, true);
            echo "是否包含对接失败: " . ($include_djzt2 ? '是' : '否');
            echo "</pre>";
        }
        
        // 修复：状态条件改为占位符绑定，杜绝配置值直接进 SQL
        $params = [];
        $where_condition = '';
        if (!empty($status_condition)) {
            $ph = [];
            foreach ($status_condition as $k => $sv) {
                $key = ':__st' . $k;
                $ph[] = $key;
                $params[$key] = $sv;
            }
            $where_condition = 'status IN (' . implode(',', $ph) . ')';
        }
        
        if ($include_djzt2) {
            if (!empty($where_condition)) {
                $where_condition .= " OR djzt = 2";
            } else {
                $where_condition = "djzt = 2";
            }
        } else if (empty($where_condition)) {
            
            $where_condition = "status IN (0,1)";
        }
        
        
        // 修复：数值配置 intval 净化并 clamp，时间配置也经 intval
        $max_retries = intval($config['autoreorder_max_retries']);
        if ($max_retries < 0) $max_retries = 0;
        $limit = intval($config['autoreorder_limit']);
        if ($limit < 1) $limit = 1;
        if ($limit > 1000) $limit = 1000;
        
        $after_time = date('Y-m-d H:i:s', time() - intval($config['autoreorder_after']) * 60);
        $timeout_time = date('Y-m-d H:i:s', time() - intval($config['autoreorder_timeout']) * 60);
        
        
        if ($_GET['action'] == 'reorder' && isset($_GET['debug'])) {
            echo "<pre>";
            echo "查询条件: " . $where_condition . "<br>";
            echo "时间条件 - 开始: " . $timeout_time . "<br>";
            echo "时间条件 - 结束: " . $after_time . "<br>";
            echo "</pre>";
        }
        
        
        if ($include_djzt2 && empty($status_condition)) {
            
            $query = "SELECT * FROM shua_orders WHERE 
                djzt = 2 AND 
                reorder_times < :__mr
                ORDER BY addtime ASC 
                LIMIT {$limit}";
            $qparams = $params;
            $qparams[':__mr'] = $max_retries;
        } else {
            
            $query = "SELECT * FROM shua_orders WHERE 
                ({$where_condition}) AND 
                addtime >= :__tot AND 
                addtime <= :__aft AND 
                reorder_times < :__mr
                ORDER BY addtime ASC 
                LIMIT {$limit}";
            $qparams = $params;
            $qparams[':__tot'] = $timeout_time;
            $qparams[':__aft'] = $after_time;
            $qparams[':__mr'] = $max_retries;
        }
        
        
        if ($_GET['action'] == 'reorder' && isset($_GET['debug'])) {
            echo "<pre>";
            echo "SQL查询语句: " . $query . "<br>";
            echo "</pre>";
        }
        
        $orders = $DB->query($query, $qparams);
        
        
        if ($orders === false) {
            throw new Exception('查询失败');
        }
        
        
        $order_list = $orders->fetchAll();
        
        
        foreach ($order_list as $order) {
            $processed++;
            
            try {
                
                $DB->update('shua_orders', [
                    'status' => 1,
                    'reorder_times' => $order['reorder_times'] + 1,
                    'last_reorder_time' => $date
                ], ['id' => $order['id']]);
                
                
                if($order['djzt'] == 2) {
                    
                    $result = do_goods($order['id']);
                    
                    
                    if(strpos($result, '成功') !== false) {
                        $DB->update('pre_orders', [
                            'status' => 1,
                            'djzt' => 1,
                            'endtime' => $date,
                            'result' => $result
                        ], ['id' => $order['id']]);
                        $success++;
                    } else {
                        $DB->update('pre_orders', [
                            'result' => $result
                        ], ['id' => $order['id']]);
                        $failed++;
                    }
                } else {
                    
                    $goods = $DB->getRow("SELECT * FROM shua_goods WHERE id=:gid", [':gid' => $order['gid']]);
                    if(!$goods) {
                        $failed++;
                        continue;
                    }
                    
                    
                    $shequ = null;
                    if($goods['shequ_id']) {
                        
                        $shequ = $DB->getRow("SELECT * FROM shua_shequ WHERE id=:id", [':id' => $goods['shequ_id']]);
                    }
                    
                    
                    $result = false;
                    if($shequ) {
                        
                        $result = reorderThirdParty($order, $goods, $shequ);
                    } else {
                        
                        $result = reorderLocal($order, $goods);
                    }
                    
                    
                    if($result) {
                        $DB->update('pre_orders', [
                            'status' => 2,
                            'endtime' => $date,
                            'result' => isset($result['result']) ? $result['result'] : '补单成功'
                        ], ['id' => $order['id']]);
                        $success++;
                    } else {
                        $failed++;
                    }
                }
                
            } catch(Exception $e) {
                $failed++;
                
                $DB->update('pre_orders', [
                    'result' => '补单失败：' . $e->getMessage()
                ], ['id' => $order['id']]);
            }
        }
    } catch (Exception $e) {
        
        $failed = 1;
    }
    
    return [
        'processed' => $processed,
        'success' => $success,
        'failed' => $failed
    ];
}


function reorderThirdParty($order, $goods, $shequ) {
    global $DB;
    
    try {
        
        $plugin_file = SYS_ROOT . 'plugins/third_' . $shequ['type'] . '/index.php';
        if(!file_exists($plugin_file)) {
            throw new Exception("插件不存在 third_{$shequ['type']}");
        }
        
        
        $plugin = new \lib\Plugin('third_' . $shequ['type']);
        
        
        $params = [
            'order_no' => $order['orderno'],
            'goods_id' => $goods['shequ_goods_id'],
            'goods_name' => $goods['name'],
            'goods_price' => $goods['price'],
            'num' => $order['num'],
            'total' => $order['total'],
            'account' => $order['account'],
            'custom' => $order['custom'],
            'buyer' => $order['buyer']
        ];
        
        
        $result = $plugin->call('doGoods', $shequ, $params);
        
        if($result && $result['code'] == 1) {
            
            return $result;
        } else {
            throw new Exception($result['msg'] ?? '补单失败，未知错误');
        }
        
    } catch(Exception $e) {
        throw $e;
    }
}


function reorderLocal($order, $goods) {
    global $DB, $date;
    
    try {
        
        if($goods['stock'] < $order['num']) {
            throw new Exception('库存不足');
        }
        
        
        $num_limit = intval($order['num']);
        $codes = $DB->query("SELECT * FROM shua_kms WHERE gid=:gid AND used=0 LIMIT :__cs0",array(':gid' => $goods['id'],':__cs0' => $num_limit));
        
        
        if ($codes === false) {
            throw new Exception('查询卡密失败');
        }
        
        
        $code_list = [];
        $code_rows = $codes->fetchAll();
        foreach ($code_rows as $code) {
            $code_list[] = $code['km'];
        }
        
        if(count($code_list) < $order['num']) {
            throw new Exception('卡密数量不足');
        }
        
        
        $km_ids = [];
        foreach($code_list as $km) {
            
            $km_row = $DB->getRow("SELECT * FROM shua_kms WHERE km=:km", [':km' => $km]);
            $km_ids[] = $km_row['id'];
        }
        $DB->update('shua_kms', ['used' => 1, 'uid' => $order['uid'], 'oid' => $order['id'], 'usetime' => $date], "id IN (" . implode(',', $km_ids) . ")");
        
        
        $DB->update('shua_goods', ['stock' => $goods['stock'] - $order['num'], 'sales' => $goods['sales'] + $order['num']], ['id' => $goods['id']]);
        
        return [
            'code' => 1,
            'msg' => '补单成功',
            'result' => implode('\n', $code_list)
        ];
        
    } catch(Exception $e) {
        throw $e;
    }
}


if($autoreorder == 0) {
    echo "自动补单功能已关闭<br/>";
} else {
    echo "未达到补单时间间隔，跳过本次执行<br/>";
    echo "上次执行时间: {$last_reorder_time}<br/>";
    echo "设置的间隔: {$autoreorder_config['autoreorder_interval']}分钟<br/>";
}


doOtherTasks();


function doOtherTasks() {
    
    
}
?>