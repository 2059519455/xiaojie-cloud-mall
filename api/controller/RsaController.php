<?php
// RSA密钥管理控制器
class RsaController {
    private $DB;
    private $conf;
    private static $encryptKey = null;
    private static $cipherMethod = 'AES-256-CBC';

    public function __construct($DB, $conf) {
        $this->DB = $DB;
        $this->conf = $conf;
        self::$encryptKey = hash('sha256', SYS_KEY . 'xiaojie_rsa_v4_aes', true);
    }

    public function handle($act, $params, $zid) {
        switch ($act) {
            case 'rsainfo':
                $this->rsaInfo($zid);
                break;
            case 'rsareset':
                $this->rsaReset($zid);
                break;
            case 'rsastatus':
                $this->rsaStatus($zid);
                break;
            default:
                ApiResponse::error(-5, '未知RSA管理接口，支持：rsainfo, rsareset, rsastatus');
        }
    }

        // 获取/生成 RSA 密钥对
    private function rsaInfo($zid) {
        $row = $this->DB->getRow("SELECT * FROM pre_api_rsa WHERE zid = :zid LIMIT 1", [':zid'=>$zid]);

        if (!$row) {
            // 首次生成密钥对
            $keys = $this->generateRsaKeys();
            if (!$keys) {
                ApiResponse::error(-1, '生成RSA密钥对失败，请检查服务器OpenSSL扩展是否正常');
                return;
            }

            $fingerprint = $this->getKeyFingerprint($keys['merchant_public']);

            $sql = "INSERT INTO pre_api_rsa (zid, merchant_public_key, merchant_private_key, status, private_key_shown, key_fingerprint, use_count, created_at, updated_at) VALUES (:zid, :mpk, :mpri, 1, 0, :fp, 0, NOW(), NOW())";
            $result = $this->DB->exec($sql, [
                ':zid'  => $zid,
                ':mpk'  => $keys['merchant_public'],
                ':mpri' => $this->encryptPrivateKey($keys['merchant_private']),
                ':fp'   => $fingerprint
            ]);

            if ($result === false) {
                ApiResponse::error(-1, '保存RSA密钥失败：' . $this->DB->error());
                return;
            }

            $data = [
                'zid'                  => $zid,
                'merchant_public_key'  => $keys['merchant_public'],
                'merchant_private_key' => $keys['merchant_private'],
                'key_fingerprint'      => $fingerprint,
                'private_key_shown'    => 0,
                'warning'              => '【重要】商户私钥仅在生成时显示一次，请立即保存！泄露私钥将导致账户被盗用。'
            ];
            $this->DB->exec("UPDATE pre_api_rsa SET private_key_shown = 1 WHERE zid = :zid", [':zid'=>$zid]);
            ApiResponse::success($data, 'RSA密钥对已自动生成');
        } else {
            // 已存在密钥对
            $data = [
                'zid'                  => $zid,
                'merchant_public_key'  => $row['merchant_public_key'],
                'key_fingerprint'      => $row['key_fingerprint'] ?? $this->getKeyFingerprint($row['merchant_public_key']),
                'status'               => intval($row['status']),
                'use_count'            => intval($row['use_count'] ?? 0),
                'last_used_at'         => $row['last_used_at'] ?? '',
                'created_at'           => $row['created_at'],
                'updated_at'           => $row['updated_at'] ?? ''
            ];

            // 检查密钥是否过期（90天未使用提醒）
            $lastUsed = strtotime($row['last_used_at'] ?? '1970-01-01');
            $daysSinceLastUse = floor((time() - $lastUsed) / 86400);
            if ($daysSinceLastUse > 90 && $row['use_count'] > 0) {
                $data['warning'] = '【提醒】该密钥已 ' . $daysSinceLastUse . ' 天未使用，建议定期更换密钥对以保障安全。';
            }

            if ($row['private_key_shown'] == 0) {
                // 私钥尚未展示过（可能是刚重置的）
                $decrypted = $this->decryptPrivateKey($row['merchant_private_key']);
                if ($decrypted === false) {
                    ApiResponse::error(-1, '私钥解密失败，可能是加密密钥已变更。请联系管理员重置密钥对。');
                    return;
                }
                $data['merchant_private_key'] = $decrypted;
                $data['warning'] = ($data['warning'] ?? '') . '【重要】商户私钥仅在生成时显示一次，请立即保存！';
                $this->DB->exec("UPDATE pre_api_rsa SET private_key_shown = 1 WHERE zid = :zid", [':zid'=>$zid]);
            } else {
                $data['merchant_private_key'] = null;
                $data['warning'] = ($data['warning'] ?? '') . '商户私钥已展示过，如需查看请调用 rsareset 接口重置密钥对（重置后旧私钥立即失效）。';
            }
            ApiResponse::success($data);
        }
    }

        // 重置 RSA 密钥对
    private function rsaReset($zid) {
        $row = $this->DB->getRow("SELECT * FROM pre_api_rsa WHERE zid = :zid LIMIT 1", [':zid'=>$zid]);
        if (!$row) {
            ApiResponse::error(-1, '该商户尚未配置RSA密钥，请先调用 rsainfo 接口生成');
            return;
        }

        $keys = $this->generateRsaKeys();
        if (!$keys) {
            ApiResponse::error(-1, '生成RSA密钥对失败，请检查服务器OpenSSL扩展');
            return;
        }

        $fingerprint = $this->getKeyFingerprint($keys['merchant_public']);

        $sql = "UPDATE pre_api_rsa SET merchant_public_key = :mpk, merchant_private_key = :mpri, key_fingerprint = :fp, private_key_shown = 0, use_count = 0, last_used_at = NULL, updated_at = NOW() WHERE zid = :zid";
        $result = $this->DB->exec($sql, [
            ':mpk'  => $keys['merchant_public'],
            ':mpri' => $this->encryptPrivateKey($keys['merchant_private']),
            ':fp'   => $fingerprint,
            ':zid'  => $zid
        ]);

        if ($result !== false) {
            ApiResponse::success([
                'zid'                  => $zid,
                'merchant_public_key'  => $keys['merchant_public'],
                'merchant_private_key' => $keys['merchant_private'],
                'key_fingerprint'      => $fingerprint,
                'warning'              => '【重要】RSA密钥对已重置！新私钥仅显示一次，旧私钥立即失效。'
            ], '重置成功');
        } else {
            ApiResponse::error(-1, '重置失败：' . $this->DB->error());
        }
    }

        // 查询 RSA 密钥状态（不暴露私钥）
    private function rsaStatus($zid) {
        $row = $this->DB->getRow("SELECT zid, merchant_public_key, key_fingerprint, status, use_count, last_used_at, created_at, updated_at FROM pre_api_rsa WHERE zid = :zid LIMIT 1", [':zid'=>$zid]);
        if (!$row) {
            ApiResponse::error(-1, '该商户尚未配置RSA密钥');
            return;
        }

        $lastUsed = strtotime($row['last_used_at'] ?? '1970-01-01');
        $daysSinceLastUse = floor((time() - $lastUsed) / 86400);

        ApiResponse::success([
            'zid'              => intval($row['zid']),
            'status'           => intval($row['status']),
            'key_fingerprint'  => $row['key_fingerprint'] ?? '',
            'use_count'        => intval($row['use_count'] ?? 0),
            'last_used_at'     => $row['last_used_at'] ?? '',
            'days_since_use'   => $daysSinceLastUse,
            'created_at'       => $row['created_at'],
            'updated_at'       => $row['updated_at'] ?? ''
        ]);
    }

        // 生成 2048 位 RSA 密钥对
    private function generateRsaKeys() {
        $config = [
            'private_key_bits' => 2048,
            'private_key_type' => OPENSSL_KEYTYPE_RSA,
        ];

        $res = openssl_pkey_new($config);
        if (!$res) return false;

        $privateKeyPem = '';
        openssl_pkey_export($res, $privateKeyPem);

        $pubKeyData = openssl_pkey_get_details($res);
        $publicKeyPem = $pubKeyData['key'];

        $privateKey = $this->stripPem($privateKeyPem, 'PRIVATE KEY');
        $publicKey = $this->stripPem($publicKeyPem, 'PUBLIC KEY');

        return [
            'merchant_public'  => $publicKey,
            'merchant_private' => $privateKey
        ];
    }

        // 去除 PEM 头尾和空白
    private function stripPem($pem, $label) {
        $patterns = [
            '/-----BEGIN\s*(RSA\s*)?' . preg_quote($label, '/') . '-----/',
            '/-----END\s*(RSA\s*)?' . preg_quote($label, '/') . '-----/',
        ];
        foreach ($patterns as $p) {
            $pem = preg_replace($p, '', $pem);
        }
        $pem = preg_replace('/\s+/', '', $pem);
        return trim($pem);
    }

        // 计算公钥指纹（SHA256前16位）
    private function getKeyFingerprint($publicKey) {
        return substr(hash('sha256', $publicKey), 0, 16);
    }

        // AES-256-CBC 加密私钥
    private function encryptPrivateKey($privateKey) {
        $iv = openssl_random_pseudo_bytes(16);
        $encrypted = openssl_encrypt($privateKey, self::$cipherMethod, self::$encryptKey, OPENSSL_RAW_DATA, $iv);
        if ($encrypted === false) {
            return false;
        }
        // 格式: base64(iv + encrypted)
        return base64_encode($iv . $encrypted);
    }

        // AES-256-CBC 解密私钥（兼容 XOR 加密）
    private function decryptPrivateKey($encrypted) {
        $raw = base64_decode($encrypted);
        if ($raw === false) {
            return false;
        }

        // 尝试 AES-256-CBC 解密（新版，iv 16字节 + 密文）
        if (strlen($raw) > 16) {
            $iv = substr($raw, 0, 16);
            $ciphertext = substr($raw, 16);
            $decrypted = openssl_decrypt($ciphertext, self::$cipherMethod, self::$encryptKey, OPENSSL_RAW_DATA, $iv);
            if ($decrypted !== false) {
                return $decrypted;
            }
        }

        // 兼容旧版 XOR 加密
        $key = md5(SYS_KEY . 'xiaojie_rsa_v2');
        $decrypted = '';
        for ($i = 0; $i < strlen($raw); $i++) {
            $decrypted .= $raw[$i] ^ $key[$i % 32];
        }
        // 验证解密结果是否为有效的 base64 私钥格式
        if (preg_match('/^[A-Za-z0-9+\/=]+$/', $decrypted) && strlen($decrypted) > 500) {
            return $decrypted;
        }

        return false;
    }
}
