<?php
/**
 * Hanief – bootstrap: config, session, database, helpers.
 */
if (!defined('HANIEF_ROOT')) {
    define('HANIEF_ROOT', dirname(__DIR__));
}

$configFile = HANIEF_ROOT . '/inc/config.php';
if (!is_file($configFile)) {
    if (basename($_SERVER['SCRIPT_NAME'] ?? '') !== 'install.php') {
        header('Location: install.php');
        exit;
    }
    return;
}

$GLOBALS['CONFIG'] = require $configFile;

if (session_status() !== PHP_SESSION_ACTIVE) {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'secure' => $https,
        'samesite' => 'Lax',
    ]);
    session_name('hanief_session');
    session_start();
}

date_default_timezone_set('Asia/Tehran');

require_once HANIEF_ROOT . '/inc/db.php';
require_once HANIEF_ROOT . '/inc/helpers.php';
require_once HANIEF_ROOT . '/inc/lang.php';
require_once HANIEF_ROOT . '/inc/auth.php';
require_once HANIEF_ROOT . '/inc/messaging.php';
require_once HANIEF_ROOT . '/inc/admin_tools.php';

hanief_migrate();
