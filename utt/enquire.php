<?php
/* Receives every website enquiry: saves it, emails the team (+ customer), answers JSON (or redirects without JS). */
require __DIR__ . '/inc/bootstrap.php';
$json = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
$out = function (array $r, int $code = 200) use ($json) {
    if ($json) json_out($r, $code);
    redirect(url($r['ok'] ? 'index.php?sent=' . rawurlencode($r['ref']) . '#booking-engine' : 'index.php#contact'));
};
if (!is_post()) redirect(url(''));
csrf_check();
if (post('website') !== '') $out(['ok' => false, 'msg' => 'Rejected'], 400);

$service = array_key_exists(post('service'), ENQ_SERVICES) ? post('service') : 'callback';
$name = mb_substr(post('name'), 0, 100);
$digits = preg_replace('/\D/', '', post('phone'));
if (strlen($digits) === 10 && preg_match('/^[6-9]/', $digits)) $digits = '91' . $digits;   // Indian mobile
$email = mb_substr(post('email'), 0, 150);
$message = mb_substr(post('message'), 0, 1000);

if (mb_strlen($name) < 2) $out(['ok' => false, 'msg' => 'Please enter your name.'], 422);
if (strlen($digits) < 8 || strlen($digits) > 15) $out(['ok' => false, 'msg' => 'Please enter a valid phone / WhatsApp number with country code.'], 422);
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $out(['ok' => false, 'msg' => 'Please enter a valid email or leave it empty.'], 422);
if (rate_limited('enq-ip:' . client_ip(), 8, 3600) || rate_limited('enq-ph:' . $digits, 5, 3600)) {
    $out(['ok' => false, 'msg' => 'Too many requests. Please WhatsApp us instead.'], 429);
}

// Details from the booking desk: a small flat list of label → value (sanitised).
$details = [];
$raw = json_decode(post('details', '{}'), true);
if (is_array($raw)) {
    foreach (array_slice($raw, 0, 12, true) as $k => $v) {
        if (is_scalar($v) && trim((string) $v) !== '') $details[mb_substr(trim((string) $k), 0, 40)] = mb_substr(trim((string) $v), 0, 200);
    }
}
if (post('service_pick') !== '') $details['Service'] = mb_substr(post('service_pick'), 0, 80);
$title = mb_substr(post('title') ?: (ENQ_SERVICES[$service]), 0, 200);
if ($service === 'callback' && isset($details['Service'])) $title = 'Callback: ' . $details['Service'];
$date = valid_date(post('travel_date')) ? post('travel_date') : null;
foreach ($details as $k => $v) {   // no bookings for a past date
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && $v < date('Y-m-d')) $out(['ok' => false, 'msg' => 'Please choose a date from today onwards — we cannot book for a past date.'], 422);
}
if ($date && $date < date('Y-m-d')) $out(['ok' => false, 'msg' => 'Please choose a date from today onwards — we cannot book for a past date.'], 422);

$enq = enquiry_create(compact('service', 'title', 'details', 'name', 'email', 'message') + ['phone' => $digits, 'travel_date' => $date]);
$out(['ok' => true, 'ref' => $enq['ref'], 'unigo' => on('unigo_show') && in_array($service, ['flight', 'umrah'], true) ? unigo_link($enq) : null]);
