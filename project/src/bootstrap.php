<?php
// Abel Onmonya Odoh (A00024091), CSC 456, Fall 2026, American University of Nigeria
declare(strict_types=1);

// Application bootstrap: configuration, HTTPS, secure session, security headers.
// Every page, the REST API and the SOAP endpoint include this file first.

$configFile = __DIR__ . '/../config/config.php';
if (!is_file($configFile)) {
    $configFile = __DIR__ . '/../config/config.example.php';
}
$GLOBALS['CONFIG'] = require $configFile;

// On hosting like Vercel the settings come from environment variables instead of config.php
if (getenv('DB_HOST')) {
    $GLOBALS['CONFIG']['db'] = [
        'host'    => getenv('DB_HOST'),
        'port'    => (int)(getenv('DB_PORT') ?: 3306),
        'name'    => getenv('DB_NAME') ?: 'aun_lost_found',
        'user'    => getenv('DB_USER'),
        'pass'    => getenv('DB_PASS') ?: '',
        'charset' => 'utf8mb4',
        'ssl'     => getenv('DB_SSL') === '1',
    ];
    $GLOBALS['CONFIG']['force_https'] = getenv('FORCE_HTTPS') !== '0';
    $GLOBALS['CONFIG']['session_store'] = 'db';
}
date_default_timezone_set('Africa/Lagos');
define('BASE_URL', rtrim($GLOBALS['CONFIG']['base_url'], '/'));

$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
define('IS_HTTPS', $isHttps);

if (PHP_SAPI !== 'cli' && $GLOBALS['CONFIG']['force_https'] && !$isHttps) {
    header('Location: https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'], true, 301);
    exit;
}

require __DIR__ . '/helpers.php';
require __DIR__ . '/AppError.php';
require __DIR__ . '/Validator.php';
require __DIR__ . '/ItemRepository.php';
require __DIR__ . '/ClaimRepository.php';
require __DIR__ . '/DbSessionHandler.php';

if (PHP_SAPI !== 'cli') {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('aunlf_sid');
    if (($GLOBALS['CONFIG']['session_store'] ?? 'files') === 'db') {
        session_set_save_handler(new DbSessionHandler(), true);
    }
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();

    // Idle timeout
    $idle = (int)($GLOBALS['CONFIG']['session_idle_minutes'] ?? 30) * 60;
    if (isset($_SESSION['last_seen']) && time() - $_SESSION['last_seen'] > $idle) {
        $_SESSION = [];
        session_regenerate_id(true);
    }
    $_SESSION['last_seen'] = time();

    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: same-origin');
    header("Content-Security-Policy: default-src 'self'; style-src 'self' https://fonts.googleapis.com; "
        . "font-src https://fonts.gstatic.com; img-src 'self' data:; script-src 'self'; "
        . "connect-src 'self'; frame-ancestors 'none'; form-action 'self'; base-uri 'self'");
    if ($isHttps) {
        header('Strict-Transport-Security: max-age=31536000');
    }
}
