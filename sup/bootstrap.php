<?php
// 供货商系统 · 统一引导（全新重写）
define('SUP_ROOT', __DIR__ . '/');

require_once dirname(__DIR__) . '/includes/common.php';

spl_autoload_register(function ($class) {
    $prefix = 'sup\\';
    if (strpos($class, $prefix) !== 0) return false;
    $relative = substr($class, strlen($prefix));
    if (!preg_match('/^[A-Za-z][A-Za-z0-9_]*$/', $relative)) return false;
    $file = SUP_ROOT . 'core/' . $relative . '.php';
    if (is_file($file)) { require_once $file; return true; }
    return false;
});
