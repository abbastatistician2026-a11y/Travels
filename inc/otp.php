<?php
/*
 * One-time passwords for customer & pilot login.
 * 6 digits, stored hashed, valid 5 minutes, max 5 tries, rate-limited.
 */

/** @return array [ok, message, devCode] */
function otp_send(string $phone, string $role): array {
    if (rate_limited("otp:$phone", 3, 900) || rate_limited('otp-ip:' . client_ip(), 10, 3600)) {
        return [false, 'Too many OTP requests. Please wait a few minutes and try again.', null];
    }
    $code = (string) random_int(100000, 999999);
    q('DELETE FROM otps WHERE phone = ? AND role = ?', [$phone, $role]);
    insert('otps', [
        'phone' => $phone, 'role' => $role, 'code_hash' => password_hash($code, PASSWORD_DEFAULT),
        'attempts' => 0, 'expires_at' => date('Y-m-d H:i:s', time() + 300), 'created_at' => now(),
    ]);

    $provider = cfg('otp.provider', 'dev');
    if ($provider === 'dev') {
        if (!is_local()) return [false, 'OTP service is not configured. Please contact UniGo.', null];
        return [true, 'OTP sent', $code];
    }
    if ($provider === 'whatsapp') {
        // Authentication template with a "copy code" button — both take the code.
        [$ok, $err] = wa_api_template($phone, (string) cfg('whatsapp.otp_template'), [$code], [
            'type' => 'button', 'sub_type' => 'url', 'index' => '0',
            'parameters' => [['type' => 'text', 'text' => $code]],
        ]);
    } elseif ($provider === 'email') {
        // Free: OTP goes to the email saved on the account (pilot registration / earlier booking).
        $to = (string) val($role === 'pilot' ? 'SELECT email FROM pilots WHERE phone = ?' : 'SELECT email FROM customers WHERE phone = ?', [$phone]);
        if ($to === '') return [false, 'No email is saved for this number. Please contact UniGo to add one.', null];
        [$ok, $err] = send_email($to, 'Your UniGo login code', email_layout('Your login code', '<p style="font-size:28px;letter-spacing:6px"><b>' . $code . '</b></p><p>Valid for 5 minutes. Never share this code.</p>'));
        if ($ok) return [true, 'OTP sent to your email ' . preg_replace('/(?<=.).(?=[^@]*@)/', '•', $to), null];
    } elseif ($provider === 'msg91') {
        $u = 'https://control.msg91.com/api/v5/otp?' . http_build_query([
            'template_id' => cfg('msg91.template_id'), 'mobile' => $phone, 'otp' => $code,
        ]);
        [$st, $body] = http_json('POST', $u, [], ['authkey: ' . cfg('msg91.authkey')]);
        $ok = $st === 200 && str_contains($body, '"success"');
        $err = $body;
    } else {
        $ok = false; $err = 'unknown provider';
    }
    if (!$ok) {
        error_log('UniGo OTP send failed: ' . $err);
        return [false, 'Could not send OTP right now. Please try again shortly.', null];
    }
    return [true, 'OTP sent', null];
}

function otp_verify(string $phone, string $role, string $code): bool {
    $o = row('SELECT * FROM otps WHERE phone = ? AND role = ? ORDER BY id DESC LIMIT 1', [$phone, $role]);
    if (!$o || $o['expires_at'] < now() || (int) $o['attempts'] >= 5) return false;
    update('otps', (int) $o['id'], ['attempts' => (int) $o['attempts'] + 1]);
    if (!password_verify($code, $o['code_hash'])) return false;
    q('DELETE FROM otps WHERE id = ?', [$o['id']]);
    return true;
}
