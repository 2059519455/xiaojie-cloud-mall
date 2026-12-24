<?php
namespace sup;

// 登录态与密码（全新）
class Auth
{
    public static function isLogin()
    {
        global $islogin3;
        return isset($islogin3) && $islogin3 === 1;
    }
    public static function row()
    {
        global $suprow;
        return self::isLogin() && isset($suprow) ? $suprow : null;
    }
    public static function sid()
    {
        $row = self::row();
        return $row ? intval($row['sid']) : 0;
    }
    public static function bondOk()
    {
        global $conf;
        $row = self::row();
        if (!$row) return false;
        return floatval($row['bond']) >= floatval(isset($conf['sup_bond']) ? $conf['sup_bond'] : 0);
    }
    public static function requireLogin($redirect = 'login.php')
    {
        if (!self::isLogin()) { header('Location: ' . $redirect); exit; }
    }
    public static function requireBond($redirect = 'bond.php')
    {
        self::requireLogin();
        if (!self::bondOk()) { header('Location: ' . $redirect); exit; }
    }
    // 密码沿用本系统历史约定：纯明文存储、明文比对（与 admin/suplist.php、会员后台一致）
    public static function hashPassword($plain) { return $plain; }
    public static function verifyPassword($plain, $stored)
    {
        return hash_equals((string)$stored, (string)$plain);
    }
    public static function setLoginCookie($row, $password_hash, $expire = 604800)
    {
        $session = md5($row['user'] . $row['pwd'] . $password_hash);
        $token = authcode($row['sid'] . "\t" . $session, 'ENCODE', SYS_KEY);
        ob_clean(); // 清空缓冲，确保 setcookie 的 header 能正常发出（与主站登录逻辑一致）
        // expire<=0 表示会话 cookie（关闭浏览器即失效），供"不记住登录"的短信/邮箱登录使用
        setcookie('sup_token', $token, $expire > 0 ? time() + $expire : 0, '/', '', false, true);
    }
    public static function clearLoginCookie() { setcookie('sup_token', '', time() - 3600, '/', '', false, true); }
    public static function clearOauthSession()
    {
        foreach (array('Oauth_qq_type', 'Oauth_qq_openid', 'Oauth_qq_token', 'Oauth_qq_nickname', 'Oauth_qq_faceimg') as $k) unset($_SESSION[$k]);
    }
}
