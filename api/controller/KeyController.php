<?php
// 小杰云商城 API - API KEY 管理控制器
// 用户中心对接配置用

class KeyController {
    private $DB;
    private $conf;

    public function __construct($DB, $conf) {
        $this->DB = $DB;
        $this->conf = $conf;
    }

    public function handle($act, $params, $zid) {
        switch ($act) {
            case 'keylist':
                $this->keyList($zid);
                break;
            case 'keycreate':
                $this->keyCreate($params, $zid);
                break;
            case 'keydelete':
                $this->keyDelete($params, $zid);
                break;
            case 'keydisable':
                $this->keyToggle($params, $zid, 0);
                break;
            case 'keyenable':
                $this->keyToggle($params, $zid, 1);
                break;
            default:
                ApiResponse::error(-5, '未知KEY管理接口');
        }
    }

        // API KEY 列表
    private function keyList($zid) {
        $maxKeys = intval($this->conf['api_max_keys_per_user'] ?? 5);
        $rs = $this->DB->query("SELECT id, name, apikey, ip_whitelist, status, use_count, created_at, last_used_at FROM pre_api_keys WHERE zid = :zid ORDER BY id DESC", [':zid'=>$zid]);
        $list = [];
        while ($res = $rs->fetch(PDO::FETCH_ASSOC)) {
            $list[] = [
                'id'           => intval($res['id']),
                'name'         => $res['name'],
                'apikey'       => $res['apikey'],
                'ip_whitelist' => $res['ip_whitelist'] ?? '',
                'status'       => intval($res['status']),
                'use_count'    => intval($res['use_count']),
                'created_at'   => $res['created_at'],
                'last_used_at' => $res['last_used_at'] ?? ''
            ];
        }
        ApiResponse::success([
            'list'     => $list,
            'max_keys' => $maxKeys,
            'count'    => count($list)
        ]);
    }

        // 创建 API KEY
    private function keyCreate($params, $zid) {
        $maxKeys = intval($this->conf['api_max_keys_per_user'] ?? 5);
        $count = $this->DB->getColumn("SELECT count(*) FROM pre_api_keys WHERE zid = :zid", [':zid'=>$zid]);
        if ($count >= $maxKeys) {
            ApiResponse::error(-1, '已达到最大API KEY数量限制（' . $maxKeys . '个）');
        }

        $name = isset($params['name']) ? daddslashes($params['name']) : 'API KEY';
        $apikey = $this->generateApiKey();
        $secret = $this->generateSecret();
        $ipWhitelist = isset($params['ip_whitelist']) ? daddslashes($params['ip_whitelist']) : '';

        $sql = "INSERT INTO pre_api_keys (zid, name, apikey, secret, ip_whitelist, status, use_count, created_at) VALUES (:zid, :name, :apikey, :secret, :ip, 1, 0, NOW())";
        $result = $this->DB->exec($sql, [
            ':zid'    => $zid,
            ':name'   => $name,
            ':apikey' => $apikey,
            ':secret' => $secret,
            ':ip'     => $ipWhitelist
        ]);

        if ($result !== false) {
            ApiResponse::success([
                'id'      => $this->DB->lastInsertId(),
                'apikey'  => $apikey,
                'secret'  => $secret,
                'warning' => '【重要】Secret 仅在创建时显示一次，请立即保存！'
            ], '创建成功');
        } else {
            ApiResponse::error(-1, '创建失败');
        }
    }

        // 删除 API KEY
    private function keyDelete($params, $zid) {
        $id = isset($params['id']) ? intval($params['id']) : 0;
        if (!$id) {
            ApiResponse::error(-5, 'KEY ID不能为空');
        }
        $result = $this->DB->exec("DELETE FROM pre_api_keys WHERE id = :id AND zid = :zid", [':id'=>$id, ':zid'=>$zid]);
        if ($result) {
            ApiResponse::success(null, '删除成功');
        } else {
            ApiResponse::error(-1, '删除失败');
        }
    }

        // 启用/禁用 API KEY
    private function keyToggle($params, $zid, $status) {
        $id = isset($params['id']) ? intval($params['id']) : 0;
        if (!$id) {
            ApiResponse::error(-5, 'KEY ID不能为空');
        }
        $result = $this->DB->exec("UPDATE pre_api_keys SET status = :status WHERE id = :id AND zid = :zid", [':status'=>$status, ':id'=>$id, ':zid'=>$zid]);
        if ($result !== false) {
            ApiResponse::success(null, $status == 1 ? '启用成功' : '禁用成功');
        } else {
            ApiResponse::error(-1, '操作失败');
        }
    }

    private function generateApiKey() {
        return 'XJ_' . strtoupper(md5(uniqid() . mt_rand() . time())) . '_' . mt_rand(1000, 9999);
    }

    private function generateSecret() {
        return md5(uniqid() . mt_rand() . time() . rand(100000, 999999));
    }
}
