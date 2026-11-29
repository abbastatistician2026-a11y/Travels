<?php
/* Loaded by every page: config, security headers, session, shared code. */
declare(strict_types=1);

date_default_timezone_set('Asia/Kolkata');
define('ROOT', dirname(__DIR__));

function config_path(): ?string {
    // 1) folder above the site (main domain), 2) two folders up (subdomain inside public_html), 3) inc/ (web-blocked)
    foreach ([dirname(ROOT) . '/unigo-config.php', dirname(ROOT, 2) . '/unigo-config.php', ROOT . '/inc/config.php'] as $p) {
        if (is_file($p)) return $p;
    }
    return null;
}
$__cfgPath = config_path();
if (!$__cfgPath) {
    http_response_code(500);
    exit('UniGo is not configured yet. Copy inc/config.sample.php to unigo-config.php (see docs/SETUP-GUIDE.md).');
}
$GLOBALS['CFG'] = require $__cfgPath;

function cfg(string $path, $default = null) {
    $v = $GLOBALS['CFG'];
    foreach (explode('.', $path) as $k) {
        if (!is_array($v) || !array_key_exists($k, $v)) return $default;
        $v = $v[$k];
    }
    return $v;
}
function is_local(): bool { return cfg('env') === 'local'; }

if (!is_local()) {
    ini_set('display_errors', '0');
    error_reporting(E_ALL);
}

/* Security headers */
if (PHP_SAPI !== 'cli') {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), camera=(), microphone=()');
    if (!is_local()) header('Strict-Transport-Security: max-age=31536000');

    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_name('unigo_sid');
    session_set_cookie_params([
        'lifetime' => 0, 'path' => '/', 'secure' => $https,
        'httponly' => true, 'samesite' => 'Lax',
    ]);
    session_start();
}

require __DIR__ . '/db.php';
require __DIR__ . '/helpers.php';
require __DIR__ . '/notify.php';
require __DIR__ . '/otp.php';
require __DIR__ . '/bookings.php';
require __DIR__ . '/payment.php';
require __DIR__ . '/layout.php';
