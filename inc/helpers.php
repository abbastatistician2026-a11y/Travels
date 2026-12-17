<?php
/* Shared helpers: escaping, CSRF, sessions, validation, rate limits. */

function e($s): string { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
function now(): string { return date('Y-m-d H:i:s'); }
function url(string $path = ''): string { return rtrim((string) cfg('app_url'), '/') . '/' . ltrim($path, '/'); }
function redirect(string $to): never { header('Location: ' . $to); exit; }
function is_post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'; }
function post(string $k, $d = '') { return is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : $d; }
function get(string $k, $d = '') { return is_string($_GET[$k] ?? null) ? trim($_GET[$k]) : $d; }
function client_ip(): string { return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'; }
function money($n): string { return $n === null ? '—' : '₹' . number_format((int) $n); }
function rand_token(int $bytes = 24): string { return bin2hex(random_bytes($bytes)); }

/** Human-friendly code without look-alike characters (0/O, 1/I). */
function rand_code(int $len = 6): string {
    $abc = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $s = '';
    for ($i = 0; $i < $len; $i++) $s .= $abc[random_int(0, strlen($abc) - 1)];
    return $s;
}

/** Returns 91XXXXXXXXXX for a valid Indian mobile, or null. */
function norm_phone(string $p): ?string {
    $d = preg_replace('/\D/', '', $p);
    if (strlen($d) === 12 && str_starts_with($d, '91')) $d = substr($d, 2);
    if (strlen($d) === 11 && $d[0] === '0') $d = substr($d, 1);
    return preg_match('/^[6-9]\d{9}$/', $d) ? '91' . $d : null;
}
function show_phone(?string $p): string {
    if (!$p) return '';
    $p = preg_replace('/\D/', '', $p);
    if (strlen($p) === 11 && $p[0] === '0') $p = substr($p, 1);   // 04144 454653 → 4144454653
    if (strlen($p) === 10) $p = '91' . $p;
    if (strlen($p) !== 12 || !str_starts_with($p, '91')) return '+' . $p;   // international number
    $d = substr($p, -10);
    // Mobiles start with 6–9: +91 98765 43210. Landlines (STD code): +91 4144 454653.
    return preg_match('/^[6-9]/', $d) ? '+91 ' . substr($d, 0, 5) . ' ' . substr($d, 5) : '+91 ' . substr($d, 0, 4) . ' ' . substr($d, 4);
}
function valid_date(string $d): bool {
    $x = DateTime::createFromFormat('Y-m-d', $d);
    return $x && $x->format('Y-m-d') === $d;
}
function valid_time(string $t): bool { return (bool) preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $t); }

/* ---- CSRF ---- */
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = rand_token(16);
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_check(): void {
    $t = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!is_string($t) || !hash_equals(csrf_token(), $t)) {
        http_response_code(419);
        exit('Session expired. Please go back, refresh the page and try again.');
    }
}

/* ---- Flash messages ---- */
function flash(string $msg, string $type = 'ok', string $i18n = ''): void {
    $_SESSION['flash'][] = [$type, $msg, $i18n];
}
/** Messages after an action, shown as a pop-up card for a few seconds (website + admin). */
function flashes(): string {
    $out = '';
    foreach ($_SESSION['flash'] ?? [] as [$type, $msg, $key]) {
        $out .= '<div class="toast toast-' . e($type) . '" role="status"><i>' . toast_icon($type, $msg) . '</i><div' . ($key ? ' data-i18n="' . e($key) . '"' : '') . '>'
            . e($msg) . '</div><button type="button" class="toast-x" aria-label="Close">×</button></div>';
    }
    unset($_SESSION['flash']);
    return $out ? '<div class="toasts" aria-live="polite">' . $out . '</div>' : '';
}
function toast_icon(string $type, string $msg): string {
    if ($type === 'err') return '⚠️';
    $m = strtolower($msg);
    return match (true) {
        str_contains($m, 'cancel') => '❌', str_contains($m, 'accept') || str_contains($m, 'confirmed') => '🤝',
        str_contains($m, 'price') || str_contains($m, 'fare') => '💬', str_contains($m, 'live') || str_contains($m, 'ride') => '🚖',
        str_contains($m, 'book') || str_contains($m, 'request') => '🎫', default => '✅' };
}

/* ---- Rate limiting (per key in a time window) ---- */
function rate_limited(string $key, int $max, int $seconds): bool {
    $since = date('Y-m-d H:i:s', time() - $seconds);
    if (random_int(1, 50) === 1) q('DELETE FROM rate_limits WHERE created_at < ?', [date('Y-m-d H:i:s', time() - 86400)]);
    $n = (int) val('SELECT COUNT(*) FROM rate_limits WHERE rkey = ? AND created_at > ?', [$key, $since]);
    if ($n >= $max) return true;
    insert('rate_limits', ['rkey' => $key, 'created_at' => now()]);
    return false;
}

/* ---- Logged-in users ---- */
function login_user(string $role, int $id, string $phone = ''): void {
    session_regenerate_id(true);
    $_SESSION['user'] = ['role' => $role, 'id' => $id, 'phone' => $phone];
}
function logout_user(): void {
    $_SESSION = [];
    session_regenerate_id(true);
}
function user(?string $role = null): ?array {
    $u = $_SESSION['user'] ?? null;
    // Owner/admin sessions end after 45 minutes without activity (safety on shared phones/PCs).
    if ($u && $u['role'] === 'admin') {
        $last = $_SESSION['seen'] ?? time();
        if (time() - $last > 2700) { unset($_SESSION['user'], $_SESSION['seen']); return null; }
        $_SESSION['seen'] = time();
    }
    if (!$u || ($role && $u['role'] !== $role)) return null;
    return $u;
}
function require_role(string $role): array {
    $u = user($role);
    if (!$u) redirect($role === 'admin' ? url('admin/login.php') : url('login.php?role=' . $role));
    return $u;
}
function current_customer(): ?array {
    $u = user('customer');
    return $u ? row('SELECT * FROM customers WHERE id = ?', [$u['id']]) : null;
}
function current_pilot(): ?array {
    $u = user('pilot');
    return $u ? row('SELECT * FROM pilots WHERE id = ?', [$u['id']]) : null;
}

/** Find or create a customer by phone, updating name/email if given. */
function upsert_customer(string $phone, string $name = '', string $email = ''): array {
    $c = row('SELECT * FROM customers WHERE phone = ?', [$phone]);
    if (!$c) {
        $id = insert('customers', ['phone' => $phone, 'name' => $name, 'email' => $email, 'created_at' => now()]);
        return row('SELECT * FROM customers WHERE id = ?', [$id]);
    }
    // Only fill in missing details: a booking made with someone's number must never
    // change the name/email on their account (the email is used for login codes).
    $upd = [];
    if ($name !== '' && $c['name'] === '') $upd['name'] = $name;
    if ($email !== '' && $c['email'] === '') $upd['email'] = $email;
    if ($upd) { update('customers', (int) $c['id'], $upd); $c = array_merge($c, $upd); }
    return $c;
}

function json_out($data, int $code = 200): never {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}

/* ---------------- Photo uploads (Pilot photo, car photo, car-type photos) ---------------- */
/**
 * Save an uploaded photo safely: only real JPEG/PNG/WebP images up to 6 MB; the picture is re-drawn
 * (resized to max 1200 px, EXIF/hidden data removed) and saved as JPEG under uploads/<dir>/ with a random name.
 * @return array [relative path|null, error|null]  — [null, null] when no file was chosen.
 */
function save_photo(string $field, string $dir): array {
    $f = $_FILES[$field] ?? null;
    if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return [null, null];
    if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) return [null, 'Upload failed. Please try again.'];
    if ($f['size'] > 6 * 1024 * 1024) return [null, 'Photo is too big (max 6 MB).'];
    $info = @getimagesize($f['tmp_name']);
    if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) return [null, 'Please choose a JPG, PNG or WebP photo.'];
    if (!function_exists('imagecreatetruecolor')) return [null, 'Photo upload needs the PHP GD extension.'];
    $src = match ($info[2]) { IMAGETYPE_JPEG => @imagecreatefromjpeg($f['tmp_name']), IMAGETYPE_PNG => @imagecreatefrompng($f['tmp_name']), default => @imagecreatefromwebp($f['tmp_name']) };
    if (!$src) return [null, 'This photo could not be read.'];
    [$w, $h] = [imagesx($src), imagesy($src)];
    $k = min(1, 1200 / max($w, $h));
    $nw = max(1, (int) round($w * $k)); $nh = max(1, (int) round($h * $k));
    $dst = imagecreatetruecolor($nw, $nh);
    imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
    $dir = preg_replace('/[^a-z0-9_-]/', '', $dir);
    $abs = dirname(__DIR__) . "/uploads/$dir";
    if (!is_dir($abs) && !@mkdir($abs, 0755, true)) return [null, 'Could not create the uploads folder.'];
    $guard = dirname(__DIR__) . '/uploads/.htaccess';   // never run scripts from uploads/
    if (!is_file($guard)) @file_put_contents($guard, "Options -Indexes\n<FilesMatch \"\\.(php|phtml|phar|pl|py|cgi|sh|html?|svg|js)$\">\nRequire all denied\n</FilesMatch>\n");
    $name = bin2hex(random_bytes(10)) . '.jpg';
    if (!imagejpeg($dst, "$abs/$name", 82)) return [null, 'Could not save the photo.'];
    imagedestroy($src); imagedestroy($dst);
    return ["uploads/$dir/$name", null];
}
/** Delete a previously saved photo (only files inside uploads/). */
function delete_photo(?string $rel): void {
    if (!$rel || !preg_match('#^uploads/[a-z0-9_-]+/[a-f0-9]{20}\.jpg$#', $rel)) return;
    @unlink(dirname(__DIR__) . '/' . $rel);
}
function photo_url(?string $rel): string { return $rel ? url($rel) : ''; }
