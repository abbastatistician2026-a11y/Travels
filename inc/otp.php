<?php
/*
 * Accounts & login for customers and Pilots.
 *  - Log in with mobile number, email OR username + password.
 *  - "Login with a code": a 6-digit code is sent to the account's EMAIL (free), or by
 *    WhatsApp / SMS when those are configured (config 'otp.provider'). The page always
 *    says exactly where the code was sent.
 *  - Codes: stored hashed, valid 10 minutes, max 5 tries, rate-limited.
 *  - Usernames are unique across customers AND Pilots.
 */

const ROLE_TABLES = ['customer' => 'customers', 'pilot' => 'pilots'];

function username_clean(string $u): string { return strtolower(trim($u)); }
function username_valid(string $u): bool { return (bool) preg_match('/^[a-z0-9][a-z0-9_.]{2,29}$/', $u); }
/** Is this username used by any customer or Pilot (other than the given account)? */
function username_taken(string $u, string $role = '', int $id = 0): bool {
    foreach (ROLE_TABLES as $r => $t) {
        $x = val("SELECT id FROM $t WHERE username = ?", [$u]);
        if ($x && !($r === $role && (int) $x === $id)) return true;
    }
    return false;
}

/** Find an account by mobile number, email or username. */
function find_account(string $role, string $identifier): ?array {
    $t = ROLE_TABLES[$role] ?? null;
    $id = trim($identifier);
    if (!$t || $id === '') return null;
    if (str_contains($id, '@')) return row("SELECT * FROM $t WHERE LOWER(email) = LOWER(?) LIMIT 1", [$id]);
    if ($phone = norm_phone($id)) return row("SELECT * FROM $t WHERE phone = ? LIMIT 1", [$phone]);
    return row("SELECT * FROM $t WHERE username = ? LIMIT 1", [username_clean($id)]);
}

/** Can this account log in at all? (Pilots must be approved.) */
function account_block_reason(string $role, array $a): string {
    if ($role === 'pilot' && $a['status'] === 'pending') return 'Your Pilot application is still under review. We will call you soon.';
    if ($role === 'pilot' && $a['status'] !== 'approved') return 'This Pilot account is not active. Please contact UniGo.';
    return '';
}

function mask_email(string $e): string { return preg_replace('/(?<=.).(?=[^@]*@)/', '•', $e); }

/** Send a login code. @return array [ok, message, devCode] — message says where it went. */
function login_code_send(string $role, array $a): array {
    $key = $role[0] . ':' . $a['id'];
    if (rate_limited("code:$key", 3, 900) || rate_limited('code-ip:' . client_ip(), 10, 3600)) {
        return [false, 'Too many codes requested. Please wait a few minutes and try again.', null];
    }
    $code = (string) random_int(100000, 999999);
    q('DELETE FROM otps WHERE phone = ? AND role = ?', [$key, $role]);
    insert('otps', ['phone' => $key, 'role' => $role, 'code_hash' => password_hash($code, PASSWORD_DEFAULT),
        'attempts' => 0, 'expires_at' => date('Y-m-d H:i:s', time() + 600), 'created_at' => now()]);

    $provider = (string) cfg('otp.provider', 'email');
    if (is_local() && $provider === 'dev') return [true, 'TEST MODE — your code is shown below.', $code];

    // 1) WhatsApp or SMS (paid) when configured and the account has a mobile number.
    if ($a['phone'] && $provider === 'whatsapp' && cfg('whatsapp.enabled')) {
        [$ok, $err] = wa_api_template($a['phone'], (string) cfg('whatsapp.otp_template'), [$code], [
            'type' => 'button', 'sub_type' => 'url', 'index' => '0', 'parameters' => [['type' => 'text', 'text' => $code]],
        ]);
        if ($ok) return [true, 'Code sent on WhatsApp to ' . show_phone($a['phone']) . '.', null];
        error_log('UniGo WhatsApp code failed: ' . $err);
    }
    if ($a['phone'] && $provider === 'msg91') {
        [$st, $body] = http_json('POST', 'https://control.msg91.com/api/v5/otp?' . http_build_query([
            'template_id' => cfg('msg91.template_id'), 'mobile' => $a['phone'], 'otp' => $code]), [], ['authkey: ' . cfg('msg91.authkey')]);
        if ($st === 200 && str_contains($body, '"success"')) return [true, 'Code sent by SMS to ' . show_phone($a['phone']) . '.', null];
        error_log('UniGo SMS code failed: ' . $body);
    }
    // 2) Email (free).
    if ($a['email'] !== '') {
        [$ok, $err] = send_email($a['email'], 'Your UniGo login code: ' . $code, email_layout('Your login code',
            '<p style="font-size:30px;letter-spacing:6px"><b>' . $code . '</b></p><p>Valid for 10 minutes. Never share this code with anyone — UniGo staff will never ask for it.</p>'));
        if ($ok) return [true, 'Code sent to your email ' . mask_email($a['email']) . '. Check Inbox and Spam.', null];
        error_log('UniGo email code failed: ' . $err);
        return [false, 'Could not send the email right now. Please try again shortly.', null];
    }
    return [false, 'This account has no email address for login codes. Log in with your password, or contact UniGo to add an email.', null];
}

function login_code_verify(string $role, int $id, string $code): bool {
    $key = $role[0] . ':' . $id;
    $o = row('SELECT * FROM otps WHERE phone = ? AND role = ? ORDER BY id DESC LIMIT 1', [$key, $role]);
    if (!$o || $o['expires_at'] < now() || (int) $o['attempts'] >= 5) return false;
    update('otps', (int) $o['id'], ['attempts' => (int) $o['attempts'] + 1]);
    if (!password_verify($code, $o['code_hash'])) return false;
    q('DELETE FROM otps WHERE id = ?', [$o['id']]);
    return true;
}

/** Validate account fields shared by register / account / admin forms. Returns errors. */
function account_errors(string $role, int $id, array $d, bool $passwordRequired): array {
    $e = [];
    if (($d['username'] ?? '') !== '') {
        if (!username_valid($d['username'])) $e['username'] = 'Username: 3–30 letters, numbers, dot or underscore (start with a letter/number).';
        elseif (username_taken($d['username'], $role, $id)) $e['username'] = 'This username is already taken. Please choose another.';
    }
    if (($d['email'] ?? '') !== '') {
        if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $e['email'] = 'Enter a valid email.';
        elseif (val('SELECT id FROM ' . ROLE_TABLES[$role] . ' WHERE LOWER(email) = LOWER(?) AND id <> ?', [$d['email'], $id])) $e['email'] = 'This email is already used by another account.';
    }
    if (($d['password'] ?? '') !== '' || $passwordRequired) {
        if (strlen($d['password'] ?? '') < 8) $e['password'] = 'Password must be at least 8 characters.';
    }
    return $e;
}
