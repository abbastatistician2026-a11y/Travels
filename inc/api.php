<?php
/*
 * Helpers for the mobile apps' JSON API (api/app.php).
 * Login = a random token kept on the phone (secure storage); the server keeps only its SHA-256 hash.
 * Tokens last 180 days from the last use and can be revoked (log out, account deletion, Pilot suspended).
 */

const API_TOKEN_DAYS = 180;

function api_input(): array {
    static $in = null;
    if ($in !== null) return $in;
    $raw = file_get_contents('php://input') ?: '';
    $j = $raw !== '' ? json_decode($raw, true) : null;
    $in = array_merge($_GET, is_array($j) ? $j : $_POST);
    return $in;
}
function in_str(string $k, string $d = ''): string { $v = api_input()[$k] ?? $d; return is_scalar($v) ? trim((string) $v) : $d; }
function in_int(string $k, int $d = 0): int { $v = api_input()[$k] ?? $d; return is_numeric($v) ? (int) $v : $d; }

function api_ok(array $data = []): never { json_out(['ok' => true] + $data); }
function api_fail(string $msg, int $code = 400, array $extra = []): never { json_out(['ok' => false, 'error' => $msg] + $extra, $code); }

function api_token_issue(string $role, int $userId, string $device = ''): string {
    $t = rand_token(32);
    insert('api_tokens', ['token_hash' => hash('sha256', $t), 'role' => $role, 'user_id' => $userId,
        'device' => mb_substr($device, 0, 80), 'created_at' => now(), 'last_used_at' => now(),
        'expires_at' => date('Y-m-d H:i:s', time() + API_TOKEN_DAYS * 86400)]);
    if (random_int(1, 20) === 1) q('DELETE FROM api_tokens WHERE expires_at < ?', [now()]);
    return $t;
}

/** The token sent by the app (custom header, because some hosts drop "Authorization"). */
function api_bearer(): string {
    $h = $_SERVER['HTTP_X_UNIGO_TOKEN'] ?? '';
    if ($h === '') {
        $a = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        if (stripos($a, 'Bearer ') === 0) $h = substr($a, 7);
    }
    return preg_match('/^[a-f0-9]{64}$/', $h) ? $h : '';
}

/** @return array [tokenRow, account] or fails with 401. */
function api_auth(string $role): array {
    $t = api_bearer();
    $tok = $t ? row('SELECT * FROM api_tokens WHERE token_hash = ? AND role = ? AND expires_at > ?', [hash('sha256', $t), $role, now()]) : null;
    if (!$tok) api_fail('Please log in again.', 401, ['code' => 'login']);
    $acct = row('SELECT * FROM ' . ROLE_TABLES[$role] . ' WHERE id = ?', [$tok['user_id']]);
    if (!$acct || ($role === 'customer' && $acct['deleted_at'])) { q('DELETE FROM api_tokens WHERE id = ?', [$tok['id']]); api_fail('Please log in again.', 401, ['code' => 'login']); }
    if ($role === 'pilot' && ($why = account_block_reason('pilot', $acct))) api_fail($why, 403, ['code' => 'blocked']);
    if (strtotime($tok['last_used_at']) < time() - 3600) {   // sliding expiry, updated at most hourly
        update('api_tokens', (int) $tok['id'], ['last_used_at' => now(), 'expires_at' => date('Y-m-d H:i:s', time() + API_TOKEN_DAYS * 86400)]);
    }
    return [$tok, $acct];
}

/* ---------- Signed short-lived "ticket" (e.g. verified email waiting for Pilot registration) ---------- */
function api_ticket(array $data, int $ttl = 1800): string {
    $p = rtrim(strtr(base64_encode(json_encode($data + ['exp' => time() + $ttl])), '+/', '-_'), '=');
    return $p . '.' . hash_hmac('sha256', $p, 'ticket|' . cfg('app_secret'));
}
function api_ticket_read(string $t): ?array {
    [$p, $sig] = array_pad(explode('.', $t, 2), 2, '');
    if ($p === '' || !hash_equals(hash_hmac('sha256', $p, 'ticket|' . cfg('app_secret')), $sig)) return null;
    $d = json_decode(b64url_decode($p), true);
    return is_array($d) && ($d['exp'] ?? 0) >= time() ? $d : null;
}

/* ---------- Accounts by verified email / Google ---------- */
/** Passenger account for a verified email: existing (verified email first) or a new one. */
function customer_for_email(string $email, string $name = '', string $sub = ''): array {
    $email = strtolower(trim($email));
    $c = ($sub !== '' ? row('SELECT * FROM customers WHERE google_sub = ? AND deleted_at IS NULL', [$sub]) : null)
        ?: row('SELECT * FROM customers WHERE LOWER(verified_email) = ? AND deleted_at IS NULL ORDER BY id DESC LIMIT 1', [$email])
        ?: row('SELECT * FROM customers WHERE LOWER(email) = ? AND deleted_at IS NULL ORDER BY id DESC LIMIT 1', [$email]);
    if (!$c) {
        $id = insert('customers', ['phone' => null, 'name' => mb_substr($name, 0, 100), 'email' => $email, 'verified_email' => $email,
            'google_sub' => $sub ?: null, 'created_at' => now()]);
        return row('SELECT * FROM customers WHERE id = ?', [$id]);
    }
    $upd = ['verified_email' => $email];
    if ($c['email'] === '') $upd['email'] = $email;
    if ($c['name'] === '' && $name !== '') $upd['name'] = mb_substr($name, 0, 100);
    if ($sub !== '' && !$c['google_sub']) $upd['google_sub'] = $sub;
    update('customers', (int) $c['id'], $upd);
    return array_merge($c, $upd);
}

/**
 * Give an app account its mobile number (required for every booking).
 * If the number belongs to an older website-only record (no login, no verified email), that record's
 * bookings are moved into this account. A number used by another real account is refused.
 * @return array [customer|null, error]
 */
function customer_set_phone(array $c, string $phone): array {
    if ($c['phone'] === $phone) return [$c, ''];
    $other = row('SELECT * FROM customers WHERE phone = ? AND id <> ?', [$phone, $c['id']]);
    if ($other) {
        $isGuest = !$other['password_hash'] && !$other['google_sub'] && !$other['username']
            && (!$other['verified_email'] || strtolower($other['verified_email']) === strtolower((string) $c['verified_email']))
            && !val('SELECT 1 FROM api_tokens WHERE role = ? AND user_id = ?', ['customer', $other['id']]);
        if (!$isGuest) return [null, 'This mobile number is linked to another UniGo account. Log in with that account, or use a different number.'];
        q('UPDATE bookings SET customer_id = ? WHERE customer_id = ?', [$c['id'], $other['id']]);
        update('customers', (int) $other['id'], ['phone' => null, 'deleted_at' => now(), 'email' => '', 'name' => 'Merged into #' . $c['id']]);
    }
    update('customers', (int) $c['id'], ['phone' => $phone]);
    $c['phone'] = $phone;
    return [$c, ''];
}

/* ---------- JSON shapes ---------- */
function customer_json(array $c): array {
    return ['id' => (int) $c['id'], 'name' => $c['name'], 'email' => $c['verified_email'] ?: $c['email'],
        'phone' => $c['phone'] ? substr($c['phone'], 2) : '', 'offers' => (bool) $c['offers_optin']];
}
function pilot_json(array $p): array {
    return ['id' => (int) $p['id'], 'name' => $p['name'], 'email' => $p['email'], 'phone' => $p['phone'] ? substr($p['phone'], 2) : '',
        'status' => $p['status'], 'online' => (bool) $p['online'], 'town' => $p['town'],
        'vehicle' => trim($p['vehicle_type']), 'vehicle_no' => $p['vehicle_no'], 'vehicle_model' => trim($p['vehicle_model'] . ' ' . $p['vehicle_color']),
        'photo' => photo_url($p['photo']), 'rating' => pilot_rating((int) $p['id'])];
}

function booking_json(array $b, string $for = 'customer'): array {
    $j = [
        'id' => (int) $b['id'], 'ref' => $b['ref'], 'status' => $b['status'], 'status_label' => status_label($b['status']),
        'type' => $b['trip_type'], 'type_label' => TRIP_TYPES[$b['trip_type']] ?? $b['trip_type'],
        'from' => $b['from_place'], 'to' => $b['to_place'],
        'pickup_address' => $b['pickup_address'], 'drop_address' => $b['drop_address'],
        'pickup' => $b['pickup_lat'] ? [(float) $b['pickup_lat'], (float) $b['pickup_lng']] : null,
        'drop' => $b['drop_lat'] ? [(float) $b['drop_lat'], (float) $b['drop_lng']] : null,
        'date' => $b['travel_date'], 'time' => $b['travel_time'], 'seats' => (int) $b['seats'],
        'airport' => $b['airport_code'], 'airport_dir' => $b['airport_dir'], 'flight_no' => $b['flight_no'],
        'flight_date' => $b['flight_date'], 'flight_time' => $b['flight_time'], 'vehicle' => $b['vehicle'], 'round_trip' => (bool) $b['round_trip'],
        'notes' => $b['notes'], 'created_at' => $b['created_at'],
        'seg_status' => $b['seg_status'] ?? null, 'seg_km' => isset($b['seg_km']) ? (int) $b['seg_km'] : null,
        'seat_codes' => $b['seat_codes'] ?? null, 'ride_id' => $b['ride_id'] ? (int) $b['ride_id'] : null,
    ];
    if ($for === 'customer') {
        $p = in_array($b['status'], ['matched', 'payment_review', 'paid', 'completed'], true) ? pilot_of($b) : null;
        $j += [
            'fare_mode' => $b['fare_mode'], 'fare' => $b['fare_per_seat'] !== null ? (int) $b['fare_per_seat'] + (int) $b['extra_per_seat'] : null,
            'ref_fare' => !empty($b['ref_fare']) ? (int) $b['ref_fare'] : null,
            'unit' => unit_label($b), 'total' => $b['total_amount'] !== null ? (int) $b['total_amount'] : null,
            'discount' => (int) $b['discount'] + (int) $b['offer_discount'] + (int) $b['adv_discount'],
            'pay_choice' => $b['pay_choice'], 'pay_mode' => pay_mode(), 'paid' => (bool) $b['paid_at'],
            'can_cancel' => can_cancel($b), 'can_edit_seats' => can_edit_seats($b), 'can_bump' => can_bump($b),
            'can_pay' => $b['status'] === 'matched' && !is_cash($b) && (int) $b['total_amount'] > 0,
            'upi_pay' => $b['status'] === 'matched' && !is_cash($b) && (int) $b['total_amount'] > 0 && cfg('upi.enabled')
                ? ['link' => upi_link($b), 'vpa' => (string) cfg('upi.vpa'), 'payee' => (string) cfg('upi.payee', 'UniGo')] : null,
            'refund' => can_cancel($b) ? refund_policy($b) : null,
            'cancel' => $b['status'] === 'cancelled' ? ['by' => (string) $b['cancelled_by'], 'reason' => (string) $b['cancel_reason'],
                'refund' => (int) $b['refund_amount'], 'refund_status' => (string) $b['refund_status']] : null,
            'offers' => booking_offers($b), 'cash_allowed' => cash_allowed_for(customer_of($b)),
            // The Pilot's number only when Admin → Site settings allows it; otherwise the app shows "Call UniGo".
            'pilot' => $p ? ['name' => $p['name'], 'phone' => $b['status'] === 'completed' ? '' : pilot_phone_for_customer($p), 'vehicle' => $p['vehicle_type'],
                'vehicle_no' => $p['vehicle_no'], 'vehicle_model' => trim($p['vehicle_model'] . ' ' . $p['vehicle_color']),
                'photo' => photo_url($p['photo']), 'car_photo' => photo_url($p['car_photo']), 'rating' => pilot_rating((int) $p['id'])] : null,
            'support_phone' => support_phone(),
            'web_url' => booking_link($b), 'ticket_url' => in_array($b['status'], ['paid', 'completed'], true) ? ticket_link($b) : '',
            'track_url' => $b['status'] === 'paid' ? track_link($b) : '',
            'can_rate' => $b['status'] === 'completed' && !val('SELECT 1 FROM feedback WHERE booking_id = ?', [$b['id']]),
            'events' => array_map(fn($e) => ['status' => $e['status'], 'label' => status_label($e['status']), 'at' => $e['created_at']],
                rows('SELECT status, created_at FROM booking_events WHERE booking_id = ? ORDER BY id DESC LIMIT 12', [$b['id']])),
        ];
    }
    return $j;
}


/* ---------- Google Play review login ----------
 * Play reviewers cannot read our login emails, so the owner can name one passenger and one Pilot
 * test email in Admin → Site settings → Mobile apps, with a fixed 6-digit code. Only those exact
 * emails accept that code; every other email still needs a real emailed code. Empty code = off. */
function review_emails(): array {
    return array_values(array_filter([strtolower(trim((string) setting('review_email_passenger'))), strtolower(trim((string) setting('review_email_pilot')))]));
}
function is_review_email(string $email): bool {
    return preg_match('/^\d{6}$/', (string) setting('review_code')) === 1 && in_array(strtolower(trim($email)), review_emails(), true);
}
function review_code_ok(string $email, string $code): bool {
    return is_review_email($email) && hash_equals((string) setting('review_code'), preg_replace('/\D/', '', $code));
}
