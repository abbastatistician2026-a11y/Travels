<?php
/*
 * App notifications (Firebase Cloud Messaging, HTTP v1) and sealed (encrypted) storage.
 *
 * Admin → Site settings → "App notifications": upload the Firebase service-account key file once.
 * It is stored encrypted in the database. Without it nothing is sent and the apps still show
 * pop-ups while open (they check for news every 25 seconds).
 */

/* ---------- Encryption for private data (Pilot bank / UPI details, the Firebase key) ---------- */
function seal_key(): string {
    // Works with or without PHP's sodium extension (some hosts don't have it).
    return function_exists('sodium_crypto_generichash')
        ? sodium_crypto_generichash('unigo-seal-v1|' . cfg('app_secret'), '', 32)
        : hash('sha256', 'unigo-seal-v1|' . cfg('app_secret'), true);
}
function seal(string $plain): string {
    if ($plain === '') return '';
    if (function_exists('sodium_crypto_secretbox')) {
        $nonce = random_bytes(24);
        return 'v1:' . base64_encode($nonce . sodium_crypto_secretbox($plain, $nonce, seal_key()));
    }
    $iv = random_bytes(12); $tag = '';
    $ct = openssl_encrypt($plain, 'aes-256-gcm', seal_key(), OPENSSL_RAW_DATA, $iv, $tag);
    if ($ct === false) throw new RuntimeException('This server cannot encrypt data (no sodium or openssl).');
    return 'v2:' . base64_encode($iv . $tag . $ct);
}
function unseal(?string $box): string {
    if (!$box) return '';
    if (str_starts_with($box, 'v2:')) {
        $raw = base64_decode(substr($box, 3), true);
        if ($raw === false || strlen($raw) <= 28) return '';
        $out = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', seal_key(), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
        return $out === false ? '' : $out;
    }
    if (!str_starts_with($box, 'v1:') || !function_exists('sodium_crypto_secretbox_open')) return '';
    $raw = base64_decode(substr($box, 3), true);
    if ($raw === false || strlen($raw) <= 24) return '';
    $out = sodium_crypto_secretbox_open(substr($raw, 24), substr($raw, 0, 24), seal_key());
    return $out === false ? '' : $out;
}

/* ---------- Firebase key ---------- */
/** @return array|null the service account (project_id, client_email, private_key, token_uri) */
function fcm_account(): ?array {
    static $sa = false;
    if ($sa !== false) return $sa;
    $j = json_decode(unseal(setting('fcm_sa')), true);
    return $sa = (is_array($j) && !empty($j['project_id']) && !empty($j['client_email']) && !empty($j['private_key'])) ? $j : null;
}
function push_on(): bool { return fcm_account() !== null; }

/** Checks an uploaded key file. @return array [account|null, error] */
/* ---- App side: google-services.json (not secret — these IDs are inside every Android app) ---- */
const FCM_PACKAGES = ['passenger' => 'com.unicorntravelandtourism.unigo', 'pilot' => 'com.unicorntravelandtourism.unigo.pilot'];

/** Read google-services.json → [config, missing-app list, error]. */
function fcm_parse_app(string $json): array {
    $j = json_decode(trim(preg_replace('/^\xEF\xBB\xBF/', '', $json)), true);
    $p = $j['project_info'] ?? null;
    if (!is_array($j) || !is_array($p) || empty($p['project_id']) || empty($p['project_number'])) return [null, [], 'This is not a google-services.json file.'];
    $cfg = ['project_id' => (string) $p['project_id'], 'sender_id' => (string) $p['project_number'], 'api_key' => '', 'app_ids' => []];
    foreach ((array) ($j['client'] ?? []) as $c) {
        $pkg = $c['client_info']['android_client_info']['package_name'] ?? '';
        $role = array_search($pkg, FCM_PACKAGES, true);
        if ($role === false) continue;
        $cfg['app_ids'][$role] = (string) ($c['client_info']['mobilesdk_app_id'] ?? '');
        $cfg['api_key'] = $cfg['api_key'] ?: (string) ($c['api_key'][0]['current_key'] ?? '');
    }
    if ($cfg['api_key'] === '' || !$cfg['app_ids']) return [null, [], 'This google-services.json has no UniGo app in it. In Firebase add Android apps with package names ' . implode(' and ', FCM_PACKAGES) . ', then download google-services.json again.'];
    return [$cfg, array_values(array_diff(array_keys(FCM_PACKAGES), array_keys($cfg['app_ids']))), ''];
}
function fcm_app_config(): ?array {
    $c = json_decode(setting('fcm_app'), true);
    return is_array($c) && !empty($c['app_ids']) ? $c : null;
}

function fcm_parse_key(string $json): array {
    $json = trim(preg_replace('/^\xEF\xBB\xBF/', '', $json));   // Windows/Notepad may add a BOM
    $j = json_decode($json, true);
    if (!is_array($j)) return [null, 'This file is not valid JSON. Download the key again from Firebase and upload it without opening or editing it.'];
    if (isset($j['project_info']) || isset($j['client'])) {
        return [null, 'google-services.json'];
    }
    if (($j['type'] ?? '') !== 'service_account' || empty($j['project_id']) || empty($j['client_email']) || empty($j['private_key'])) {
        return [null, 'This is not a Firebase service-account key. Use ⚙️ Project settings → Service accounts → “Generate new private key”.'];
    }
    if (!function_exists('openssl_pkey_get_private')) return [null, 'This server is missing PHP openssl. Turn it on in Hostinger → Advanced → PHP Configuration → Extensions.'];
    if (!openssl_pkey_get_private($j['private_key'])) return [null, 'The private key inside this file cannot be read. Generate a new private key in Firebase and upload the new file unchanged.'];
    return [['type' => 'service_account', 'project_id' => $j['project_id'], 'client_email' => $j['client_email'],
        'private_key' => $j['private_key'], 'token_uri' => $j['token_uri'] ?? 'https://oauth2.googleapis.com/token'], ''];
}

function fcm_access_token(): string {
    $sa = fcm_account();
    if (!$sa) return '';
    [$tok, $exp] = array_pad(explode('|', unseal(setting('fcm_token'))), 2, '0');
    if ($tok !== '' && (int) $exp > time() + 120) return $tok;
    if ((int) setting('fcm_fail_at') > time() - 300) return '';   // failed a moment ago: wait 5 minutes
    $b64 = fn($s) => rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
    $now = time();
    $head = $b64(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
    $claim = $b64(json_encode(['iss' => $sa['client_email'], 'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
        'aud' => $sa['token_uri'], 'iat' => $now, 'exp' => $now + 3600]));
    if (!openssl_sign("$head.$claim", $sig, $sa['private_key'], OPENSSL_ALGO_SHA256)) return '';
    $ch = curl_init($sa['token_uri']);
    curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 8,
        CURLOPT_POSTFIELDS => http_build_query(['grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer', 'assertion' => "$head.$claim." . $b64($sig)])]);
    $r = json_decode((string) curl_exec($ch), true);
    curl_close($ch);
    if (empty($r['access_token'])) { setting_set('fcm_fail_at', (string) time()); error_log('UniGo push: token failed ' . substr(json_encode($r), 0, 200)); return ''; }
    setting_set('fcm_token', seal($r['access_token'] . '|' . ($now + (int) ($r['expires_in'] ?? 3600))));
    return $r['access_token'];
}

/* ---------- Devices ---------- */
function push_register(string $role, int $uid, string $token, bool $tamil): void {
    $token = substr(trim($token), 0, 255);
    if ($token === '' || !in_array($role, ['customer', 'pilot'], true)) return;
    q('DELETE FROM device_tokens WHERE token = ?', [$token]);
    insert('device_tokens', ['role' => $role, 'user_id' => $uid, 'token' => $token, 'tamil' => $tamil ? 1 : 0, 'updated_at' => now()]);
}
function push_forget(string $token): void { if ($token !== '') q('DELETE FROM device_tokens WHERE token = ?', [$token]); }

/* ---------- Sending (queued, sent after the page has been answered) ---------- */
/**
 * @param array $to list of [role, user_id]
 * @param array $msg ['en' => [title, body], 'ta' => [title, body], 'data' => [...]]
 */
function push_queue(array $to, array $msg): void {
    static $registered = false;
    if (!push_on() || !$to) return;
    $GLOBALS['__push_q'][] = [$to, $msg];
    if (!$registered) { $registered = true; register_shutdown_function('push_flush'); }
}
function push_flush(): void {
    $q = $GLOBALS['__push_q'] ?? [];
    $GLOBALS['__push_q'] = [];
    if (!$q) return;
    if (function_exists('fastcgi_finish_request')) @fastcgi_finish_request();   // the user does not wait for this
    try { push_send_now($q); } catch (Throwable $e) { error_log('UniGo push: ' . $e->getMessage()); }
}
function push_send_now(array $q): void {
    $sa = fcm_account();
    $tok = fcm_access_token();
    if (!$sa || $tok === '') return;
    $url = 'https://fcm.googleapis.com/v1/projects/' . rawurlencode($sa['project_id']) . '/messages:send';
    $mh = curl_multi_init();
    $handles = [];
    foreach ($q as [$to, $msg]) {
        $byRole = [];
        foreach ($to as [$role, $uid]) $byRole[$role][(int) $uid] = true;
        foreach ($byRole as $role => $ids) {
            $ids = array_keys($ids);
            $ph = implode(',', array_fill(0, count($ids), '?'));
            foreach (rows("SELECT token, tamil FROM device_tokens WHERE role = ? AND user_id IN ($ph)", array_merge([$role], $ids)) as $d) {
                [$title, $body] = $d['tamil'] && !empty($msg['ta']) ? $msg['ta'] : $msg['en'];
                $payload = ['message' => [
                    'token' => $d['token'],
                    'notification' => ['title' => $title, 'body' => $body],
                    'data' => array_map('strval', $msg['data'] ?? []),
                    'android' => ['priority' => 'high', 'notification' => ['channel_id' => 'unigo_alerts', 'sound' => 'default']],
                ]];
                $ch = curl_init($url);
                curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10,
                    CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $tok, 'Content-Type: application/json'],
                    CURLOPT_POSTFIELDS => json_encode($payload)]);
                curl_multi_add_handle($mh, $ch);
                $handles[] = [$ch, $d['token']];
            }
        }
    }
    do { $st = curl_multi_exec($mh, $running); if ($running) curl_multi_select($mh, 1); } while ($running && $st === CURLM_OK);
    foreach ($handles as [$ch, $token]) {
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $res = (string) curl_multi_getcontent($ch);
        if ($code === 404 || str_contains($res, 'UNREGISTERED') || str_contains($res, 'INVALID_ARGUMENT')) push_forget($token);   // app removed / token old
        curl_multi_remove_handle($mh, $ch);
        curl_close($ch);
    }
    curl_multi_close($mh);
}

/* ---------- What to send, for each booking event ---------- */
const PUSH_TITLES_TA = [
    'New ride request' => 'புது ட்ரிப் கோரிக்கை', 'Trip confirmed' => 'ட்ரிப் உறுதி', 'Trip cancelled' => 'ட்ரிப் ரத்து',
    'Price update' => 'விலை மாற்றம்', 'Booking update' => 'புக்கிங் அப்டேட்', 'Booking cancelled' => 'புக்கிங் ரத்து',
    'New price for your trip' => 'உங்க ட்ரிப்புக்கு புது விலை', 'A Pilot accepted your trip' => 'ஒரு பைலட் உங்க ட்ரிப்பை ஒத்துக்கிட்டார்',
    'Passenger cancelled the trip' => 'பயணி ட்ரிப்பை ரத்து செய்தார்', 'Cancel request not approved' => 'ரத்து கோரிக்கை ஏற்கப்படவில்லை',
    'Cancel request sent to UniGo' => 'ரத்து கோரிக்கை UniGo-க்கு அனுப்பப்பட்டது', 'Passenger offered more money' => 'பயணி கூடுதல் பணம் தருகிறார்',
    'Passenger accepted your price' => 'பயணி உங்க விலையை ஏற்றார்', 'Trip completed' => 'ட்ரிப் முடிந்தது',
    'UniGo cancelled your trip' => 'UniGo உங்க ட்ரிப்பை ரத்து செய்தது', 'Refund update' => 'பணம் திரும்ப — அப்டேட்',
    '📍 Your Pilot has arrived at the pickup point' => '📍 உங்க பைலட் பிக்கப் இடத்துக்கு வந்துவிட்டார்',
    'Finding you another Pilot' => 'உங்களுக்கு வேறு பைலட்டை தேடுகிறோம்',
    'Thanks for riding — rate your trip' => 'பயணத்துக்கு நன்றி — மதிப்பிடுங்க',
];
/** Called from booking_log(): tells the passenger and the Pilot(s) on their phones (once per booking per page). */
function push_booking_event(int $bookingId, string $status, string $note, string $actor): void {
    static $sent = [];
    if (!push_on()) return;
    $b = row('SELECT id, ref, from_place, to_place, travel_date, travel_time, customer_id, pilot_id, ride_id, seats, trip_type FROM bookings WHERE id = ?', [$bookingId]);
    if (!$b) return;
    $e = ['status' => $status, 'note' => $note, 'actor' => $actor];
    $body = $b['from_place'] . ' → ' . $b['to_place'] . ' · ' . date('d M', strtotime($b['travel_date'])) . ' ' . date('g:i A', strtotime($b['travel_time'])) . ' · ' . $b['ref'];
    if (preg_match('/Reason: (.+?)\. Refund/u', (string) $e['note'], $m)) $body = '“' . $m[1] . '” · ' . $body;
    $send = function (string $role, array $ids) use (&$sent, $b, $e, $body) {
        if (event_title($e, $role) === '') return;
        $ids = array_values(array_filter($ids, function ($id) use (&$sent, $role, $b) {
            $k = "$role:$id:{$b['id']}";
            if (isset($sent[$k])) return false;
            return $sent[$k] = true;
        }));
        if (!$ids) return;
        $title = event_title($e, $role);
        push_queue(array_map(fn($id) => [$role, $id], $ids), ['en' => [$title, $body], 'ta' => [PUSH_TITLES_TA[$title] ?? $title, $body],
            'data' => ['kind' => event_kind($e), 'ref' => $b['ref'], 'booking' => $b['id'], 'role' => $role]]);
    };
    if ($actor !== 'customer') $send('customer', [(int) $b['customer_id']]);
    if ($actor === 'pilot') return;
    if ($b['pilot_id']) $send('pilot', [(int) $b['pilot_id']]);
    elseif ($b['ride_id']) $send('pilot', [(int) val('SELECT pilot_id FROM rides WHERE id = ?', [$b['ride_id']])]);
    elseif ($status === 'requested' && $actor === 'customer') {
        // A new open request: every approved Pilot with the app hears about it.
        $send('pilot', array_map('intval', array_column(rows("SELECT DISTINCT d.user_id FROM device_tokens d JOIN pilots p ON p.id = d.user_id AND p.status = 'approved' WHERE d.role = 'pilot'"), 'user_id')));
    }
}

/** One alert to some users. $en / $ta = [title, body]. */
function push_user(string $role, array $ids, array $en, array $ta, array $data = []): void {
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
    if (!$ids || !push_on()) return;
    push_queue(array_map(fn($id) => [$role, $id], $ids), ['en' => $en, 'ta' => $ta, 'data' => $data + ['role' => $role]]);
}

/* ---- Reminders: 1 day and 1 hour before each accepted trip (passenger + Pilot) ----
   No cron needed: checked at most every 5 minutes after any page / app request has been answered. */
function push_tick(): void {
    if (!push_on() || (int) setting('remind_run') > time() - 300) return;
    setting_set('remind_run', (string) time());
    register_shutdown_function(function () {
        try { push_reminders(); push_flush(); } catch (Throwable $e) { error_log('UniGo reminders: ' . $e->getMessage()); }
    });
}
function push_reminders(): void {
    payment_reminders();
    $list = rows("SELECT b.id, b.ref, b.from_place, b.to_place, b.travel_date, b.travel_time, b.customer_id, b.pilot_id, b.reminded, r.pilot_id AS ride_pilot
        FROM bookings b LEFT JOIN rides r ON r.id = b.ride_id
        WHERE b.status IN ('matched','paid','payment_review') AND (b.pilot_id IS NOT NULL OR b.ride_id IS NOT NULL)
          AND b.travel_date BETWEEN ? AND ? AND (b.reminded & 3) < 3", [date('Y-m-d'), date('Y-m-d', strtotime('+2 days'))]);
    foreach ($list as $b) {
        $left = strtotime($b['travel_date'] . ' ' . $b['travel_time']) - time();
        $r = (int) $b['reminded'];
        if ($left <= 0) continue;
        $when = date('D d M, g:i A', time() + $left);
        $trip = $b['from_place'] . ' → ' . $b['to_place'] . ' · ' . $when . ' · ' . $b['ref'];
        $pilot = (int) ($b['pilot_id'] ?: $b['ride_pilot']);
        $data = ['kind' => 'remind', 'ref' => $b['ref'], 'booking' => (int) $b['id']];
        if ($left <= 75 * 60 && !($r & 2)) {
            update('bookings', (int) $b['id'], ['reminded' => $r | 3]);
            push_user('customer', [$b['customer_id']], ['Your trip starts in about 1 hour', $trip . ' · Please be ready at the pickup point.'],
                ['இன்னும் சுமார் 1 மணி நேரத்தில் உங்க பயணம்', $trip . ' · பிக்கப் இடத்தில் தயாராக இருங்க.'], $data);
            push_user('pilot', [$pilot], ['Trip in about 1 hour — please start on time', $trip], ['சுமார் 1 மணி நேரத்தில் ட்ரிப் — நேரத்துக்கு கிளம்புங்க', $trip], $data);
        } elseif ($left <= 26 * 3600 && $left > 12 * 3600 && !($r & 1)) {
            update('bookings', (int) $b['id'], ['reminded' => $r | 1]);
            push_user('customer', [$b['customer_id']], ['Reminder: your UniGo trip is coming up', $trip], ['நினைவூட்டல்: உங்க UniGo பயணம் விரைவில்', $trip], $data);
            push_user('pilot', [$pilot], ['Reminder: you have a trip coming up', $trip], ['நினைவூட்டல்: உங்களுக்கு விரைவில் ஒரு ட்ரிப்', $trip], $data);
        }
    }
}

/* ---- Payment reminder: online trips accepted by a Pilot but still unpaid — 12 hours and 3 hours before pickup ---- */
function payment_reminders(): void {
    $list = rows("SELECT * FROM bookings WHERE status = 'matched' AND paid_at IS NULL AND total_amount > 0
        AND travel_date BETWEEN ? AND ? AND (reminded & 24) < 24", [date('Y-m-d'), date('Y-m-d', strtotime('+1 day'))]);
    foreach ($list as $b) {
        if (is_cash($b)) continue;
        $left = pickup_ts($b) - time();
        $r = (int) $b['reminded'];
        if ($left <= 0) continue;
        $bit = $left <= 3 * 3600 ? 16 : ($left <= 12 * 3600 ? 8 : 0);
        if (!$bit || ($r & $bit)) continue;
        update('bookings', (int) $b['id'], ['reminded' => $r | $bit | ($bit === 16 ? 8 : 0)]);
        $trip = trip_line($b) . ' · ' . $b['ref'];
        push_user('customer', [$b['customer_id']],
            ['💳 Please pay ' . money($b['total_amount']) . ' to confirm your trip', $trip . ' · Tap to pay with UPI. Unpaid trips may go to other passengers.'],
            ['💳 உங்க ட்ரிப்பை உறுதி செய்ய ' . money($b['total_amount']) . ' செலுத்துங்க', $trip . ' · UPI-ல் செலுத்த தட்டுங்க.'],
            ['kind' => 'pay', 'ref' => $b['ref'], 'booking' => (int) $b['id']]);
    }
}

/* ---- "Your Pilot has arrived" — automatically when the car is near the pickup point, or when the Pilot taps "I've arrived" ---- */
function booking_arrived(array $b): bool {
    if (((int) $b['reminded']) & 4) return false;
    update('bookings', (int) $b['id'], ['reminded' => ((int) $b['reminded']) | 4]);
    booking_log((int) $b['id'], $b['status'], 'Pilot arrived at the pickup point', 'pilot');
    return true;
}
function km_apart(float $a1, float $o1, float $a2, float $o2): float {
    $r = M_PI / 180; $d = sin(($a2 - $a1) * $r / 2) ** 2 + cos($a1 * $r) * cos($a2 * $r) * sin(($o2 - $o1) * $r / 2) ** 2;
    return 12742 * asin(min(1, sqrt($d)));
}
function pilot_near_pickups(int $pilotId, float $lat, float $lng): void {
    $list = rows("SELECT * FROM bookings WHERE pilot_id = ? AND status IN ('paid','matched','payment_review') AND pickup_lat IS NOT NULL
        AND travel_date BETWEEN ? AND ? AND (reminded & 4) = 0", [$pilotId, date('Y-m-d', strtotime('-1 day')), date('Y-m-d', strtotime('+1 day'))]);
    foreach ($list as $b) {
        $t = pickup_ts($b) - time();
        if ($t > 3 * 3600 || $t < -2 * 3600) continue;
        if (km_apart($lat, $lng, (float) $b['pickup_lat'], (float) $b['pickup_lng']) <= 0.3) booking_arrived($b);
    }
}
