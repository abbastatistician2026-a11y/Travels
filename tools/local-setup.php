<?php
/*
 * Creates inc/config.php for testing UniGo on your own computer (SQLite database, test mode).
 * Run by start-local.bat (Windows) or start-local.sh (Mac/Linux). Command line only.
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

$root = dirname(__DIR__);
$cfg = $root . '/inc/config.php';
$port = $argv[1] ?? '8080';

echo "\n  UniGo — local test setup\n  ------------------------\n";
$need = ['pdo_sqlite', 'mbstring', 'curl', 'openssl'];
$missing = array_filter($need, fn($e) => !extension_loaded($e));
if ($missing) {
    echo "  ! PHP is missing these extensions: " . implode(', ', $missing) . "\n";
    echo "    Open php.ini (XAMPP: C:\\xampp\\php\\php.ini), remove the ';' in front of\n";
    foreach ($missing as $m) echo "      extension=$m\n";
    echo "    save, and run start-local again.\n\n";
    exit(1);
}

if (is_file($cfg)) {
    echo "  ✓ inc/config.php already exists (kept as it is)\n";
} else {
    $s = file_get_contents($root . '/inc/config.sample.php');
    $s = str_replace(
        ["'app_url' => 'https://unigo.in'", "'env' => 'production'", "'driver' => 'mysql'", "'CHANGE-ME-to-a-long-random-string-0123456789abcdef'", "'provider' => 'email'"],
        ["'app_url' => 'http://127.0.0.1:$port'", "'env' => 'local'", "'driver' => 'sqlite'", "'" . bin2hex(random_bytes(24)) . "'", "'provider' => 'dev'"],
        $s
    );
    file_put_contents($cfg, $s);
    echo "  ✓ created inc/config.php (test mode, SQLite database in storage/)\n";
}
@mkdir($root . '/storage', 0755, true);

// Unicorn Travel & Tourism site (utt/) — runs on the next port
$uttCfg = $root . '/utt/inc/config.php';
$uttPort = (string) ((int) $port + 1);
if (is_file($root . '/utt/inc/config.sample.php') && !is_file($uttCfg)) {
    $s = file_get_contents($root . '/utt/inc/config.sample.php');
    $s = str_replace(
        ["'app_url'    => 'https://unicorntravelandtourism.com'", "'env'        => 'production'", "'driver' => 'mysql'", "'CHANGE-ME-to-a-long-random-string-0123456789abcdef'"],
        ["'app_url'    => 'http://127.0.0.1:$uttPort'", "'env'        => 'local'", "'driver' => 'sqlite'", "'" . bin2hex(random_bytes(24)) . "'"],
        $s
    );
    file_put_contents($uttCfg, $s);
    echo "  ✓ created utt/inc/config.php (UTT website, test mode)\n";
}
echo "\n  Open in your browser:  http://127.0.0.1:$port/\n";
echo "  First time only:       http://127.0.0.1:$port/install.php   (create your owner login)\n";
echo "  Owner panel:           http://127.0.0.1:$port/admin/\n";
echo "  Test mode: OTPs are shown on screen; WhatsApp/emails are written to storage/whatsapp.log and storage/mail.log\n";
if (is_file($uttCfg)) {
    echo "\n  UTT website:           http://127.0.0.1:$uttPort/   (first time: /install.php)\n";
    echo "  UTT admin:             http://127.0.0.1:$uttPort/admin/\n";
}
echo "\n  Keep this window open while testing. Press Ctrl+C to stop.\n\n";
