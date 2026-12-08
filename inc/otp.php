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
    q('DELETE FROM otps WHERE phone = ? AND role = ? AND expires_at < ?', [$key, $role, now()]);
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
        [$ok, $err] = send_email($a['email'], 'Your UniGo login code / உள்நுழைவு கோடு: ' . $code, email_layout('Your login code / உள்நுழைவு கோடு',
            '<p style="font-size:30px;letter-spacing:6px"><b>' . $code . '</b></p><p>Valid for 10 minutes. Never share this code with anyone — UniGo staff will never ask for it.</p>'
            . '<p>இந்த கோடு 10 நிமிடம் மட்டும் வேலை செய்யும். யாரிடமும் சொல்லாதீர்கள் — UniGo ஊழியர்கள் இதை ஒருபோதும் கேட்க மாட்டார்கள்.</p>'));
        if ($ok) return [true, 'Code sent to your email ' . mask_email($a['email']) . '. Check Inbox and Spam.', null];
        error_log('UniGo email code failed: ' . $err);
        return [false, 'Could not send the email right now. Please try again shortly.', null];
    }
    return [false, 'This account has no email address for login codes. Log in with your password, or contact UniGo to add an email.', null];
}

/**
 * Check a code against the unexpired codes sent for this key (the latest 3), so a code
 * from an email that arrived late still works after "Send again". Each code allows 5 tries.
 */
function otp_check(string $key, string $role, string $code): bool {
    $code = preg_replace('/\D/', '', $code);
    if (strlen($code) !== 6) return false;
    $list = rows('SELECT * FROM otps WHERE phone = ? AND role = ? AND expires_at >= ? AND attempts < 5 ORDER BY id DESC LIMIT 3', [$key, $role, now()]);
    foreach ($list as $o) {
        if (password_verify($code, $o['code_hash'])) {
            q('DELETE FROM otps WHERE phone = ? AND role = ?', [$key, $role]);
            return true;
        }
    }
    foreach ($list as $o) update('otps', (int) $o['id'], ['attempts' => (int) $o['attempts'] + 1]);
    return false;
}

function login_code_verify(string $role, int $id, string $code): bool {
    return otp_check($role[0] . ':' . $id, $role, $code);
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

/* ---------- Email check before booking (one-time code) ---------- */
/** Short key (15 chars) so it also fits databases created by early versions, where otps.phone is VARCHAR(15). */
function email_key(string $email): string { return 'e:' . substr(hash('sha256', strtolower(trim($email))), 0, 13); }

/** Is this email verified for the current visitor (this session, or a logged-in customer who verified it before)? */
function email_verified(string $email): bool {
    $e = strtolower(trim($email));
    if ($e === '') return false;
    if (hash_equals((string) ($_SESSION['email_ok'] ?? ''), $e)) return true;
    $me = current_customer();
    return $me && strtolower((string) $me['verified_email']) === $e;
}

/** Send a 6-digit code to an email. @return array [ok, message, devCode] */
function email_code_send(string $email): array {
    $email = strtolower(trim($email));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) return [false, 'Enter a valid email address.', null];
    $key = email_key($email);
    if (rate_limited("ecode:$key", 3, 900) || rate_limited('ecode-ip:' . client_ip(), 8, 3600)) {
        return [false, 'Too many codes requested. Please wait a few minutes and try again.', null];
    }
    $code = (string) random_int(100000, 999999);
    q('DELETE FROM otps WHERE phone = ? AND role = ? AND expires_at < ?', [$key, 'email', now()]);
    insert('otps', ['phone' => $key, 'role' => 'email', 'code_hash' => password_hash($code, PASSWORD_DEFAULT),
        'attempts' => 0, 'expires_at' => date('Y-m-d H:i:s', time() + 600), 'created_at' => now()]);
    if (is_local() && cfg('otp.provider', 'email') === 'dev') return [true, 'TEST MODE — your code is shown below.', $code];
    [$ok, $err] = send_email($email, 'UniGo email code / இமெயில் கோடு: ' . $code, email_layout('Check your email / இமெயில் சரிபார்ப்பு',
        '<p>Enter this code on the UniGo booking page to confirm your email:</p><p style="font-size:30px;letter-spacing:6px"><b>' . $code . '</b></p>'
        . '<p>Valid for 10 minutes. Never share this code with anyone.</p>'
        . '<p>UniGo புக்கிங் பக்கத்தில் இந்த கோடை போடுங்கள். 10 நிமிடம் மட்டும் வேலை செய்யும். யாரிடமும் சொல்லாதீர்கள்.</p>'
        . '<p class="small">Did not ask for this? Just ignore this email. / நீங்கள் கேட்கவில்லை என்றால் இதை விட்டுவிடுங்கள்.</p>'));
    if ($ok) return [true, 'Code sent to ' . mask_email($email) . '. Check Inbox and Spam.', null];
    error_log('UniGo email check failed: ' . $err);
    return [false, 'Could not send the email right now. Please check the address or try again shortly.', null];
}

function email_code_verify(string $email, string $code): bool {
    $email = strtolower(trim($email));
    if ($email !== '' && hash_equals((string) ($_SESSION['email_ok'] ?? ''), $email)) return true; // already verified (double tap)
    if (!otp_check(email_key($email), 'email', $code)) return false;
    $_SESSION['email_ok'] = $email;
    if ($me = current_customer()) {
        if (strtolower($me['email']) === $email || $me['email'] === '') update('customers', (int) $me['id'], ['verified_email' => $email] + ($me['email'] === '' ? ['email' => $email] : []));
    }
    return true;
}
