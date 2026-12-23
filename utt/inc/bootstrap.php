<?php
/* Unicorn Travel & Tourism website — loaded by every page. */
declare(strict_types=1);

date_default_timezone_set('Asia/Kolkata');
define('ROOT', dirname(__DIR__));

function config_path(): ?string {
    // 1) above the site folder  2) two folders up  3) inc/config.php (web-blocked)
    foreach ([dirname(ROOT) . '/utt-config.php', dirname(ROOT, 2) . '/utt-config.php', ROOT . '/inc/config.php'] as $p) {
        if (is_file($p)) return $p;
    }
    return null;
}
$__cfg = config_path();
if (!$__cfg) {
    http_response_code(503);
    // Shown only until the settings file exists: tells the owner exactly where to put it.
    $want = dirname(ROOT) . '/utt-config.php';
    echo '<!DOCTYPE html><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Setup needed</title>'
        . '<div style="font-family:Arial,sans-serif;max-width:640px;margin:10vh auto;padding:24px;line-height:1.6">'
        . '<h2>Unicorn Travel &amp; Tourism — one more setup step</h2>'
        . '<p>The website files are uploaded correctly. Now create the settings file:</p><ol>'
        . '<li>In File Manager, open <code>' . htmlspecialchars(ROOT . '/inc') . '</code> and copy <b>config.sample.php</b>.</li>'
        . '<li>Paste it into <code>' . htmlspecialchars(dirname(ROOT)) . '</code> (one folder above this website).</li>'
        . '<li>Rename the copy to <b>utt-config.php</b> and fill in the database and email details.</li></ol>'
        . '<p>The finished file must be exactly: <code>' . htmlspecialchars($want) . '</code></p>'
        . '<p style="color:#666">(Alternative: name it <code>config.php</code> inside the <code>inc</code> folder.)</p></div>';
    exit;
}
$GLOBALS['CFG'] = require $__cfg;

function cfg(string $path, $default = null) {
    $v = $GLOBALS['CFG'];
    foreach (explode('.', $path) as $k) {
        if (!is_array($v) || !array_key_exists($k, $v)) return $default;
        $v = $v[$k];
    }
    return $v;
}
function is_local(): bool { return cfg('env') === 'local'; }
if (!is_local()) ini_set('display_errors', '0');

set_exception_handler(function (Throwable $ex) {
    error_log('UTT: ' . $ex->getMessage() . ' @ ' . $ex->getFile() . ':' . $ex->getLine());
    $notInstalled = (bool) preg_match("/no such table|doesn't exist/i", $ex->getMessage());
    if (PHP_SAPI === 'cli') { fwrite(STDERR, $ex . "\n"); exit(1); }
    http_response_code($notInstalled ? 503 : 500);
    echo '<!DOCTYPE html><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Unicorn Travel &amp; Tourism</title>'
        . '<div style="font-family:Arial,sans-serif;max-width:520px;margin:15vh auto;padding:24px;text-align:center"><h1 style="color:#0c286d">Unicorn Travel &amp; Tourism</h1>'
        . ($notInstalled ? '<p>The website is not installed yet. Open <a href="install.php">install.php</a>.</p>'
            : '<p>Sorry, something went wrong. Please try again in a minute.</p>' . (is_local() ? '<pre style="text-align:left;white-space:pre-wrap">' . htmlspecialchars($ex->getMessage()) . '</pre>' : ''))
        . '</div>';
});

if (PHP_SAPI !== 'cli') {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    if (!is_local()) header('Strict-Transport-Security: max-age=31536000');
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_name('utt_sid');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

require __DIR__ . '/db.php';
require __DIR__ . '/helpers.php';
require __DIR__ . '/site.php';
require __DIR__ . '/mail.php';
require __DIR__ . '/content.php';
require __DIR__ . '/admin.php';
require __DIR__ . '/places.php';
require __DIR__ . '/bus.php';
if (PHP_SAPI !== 'cli') utt_upgrade_content();
