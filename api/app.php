<?php
/*
 * JSON API for the UniGo mobile apps (passenger app "UniGo" and "UniGo Pilot").
 *   POST/GET api/app.php?a=<action>   body: JSON     login header: X-UniGo-Token: <token>
 * Same database, rules and prices as the website (bookings go through booking_submit()).
 */
const NO_SESSION = true;
require dirname(__DIR__) . '/inc/bootstrap.php';
require dirname(__DIR__) . '/inc/api.php';
require dirname(__DIR__) . '/inc/google.php';

header('Cache-Control: no-store');
if (is_local()) {   // lets the Flutter web build talk to a laptop test server
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Headers: Content-Type, X-UniGo-Token');
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') exit;
}
const API_VERSION = 1;
$a = get('a');
$write = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
$needPost = fn() => $write ?: api_fail('Use POST.', 405);
if (rate_limited('api-ip:' . client_ip(), 600, 600)) api_fail('Too many requests. Please wait a minute.', 429);

switch ($a) {

/* ================= Public ================= */

case 'config':
    api_ok([
        'api' => API_VERSION, 'min_app_build' => (int) setting('app_min_build', '1'),
        'google_client_id' => google_client_ids()[0] ?? '',
        'site' => url(''), 'terms' => url('terms.php'), 'privacy' => url('privacy.php'), 'policy' => url('policy.php'), 'help' => url('help.php'),
        'whatsapp' => whatsapp_number(), 'support_phone' => support_phone(), 'auto_mode' => auto_mode_on(),
        'fair_price' => ['en' => FAIR_PRICE_EN, 'ta' => FAIR_PRICE_TA], 'cancel_policy' => array_map(fn($l) => ['en' => $l[0], 'ta' => $l[1]], cancel_policy_lines()),
        'pay_mode' => pay_mode(), 'adv_offer' => adv_offer_text(),
        'cancel_reasons' => cancel_reasons_json(CUSTOMER_CANCEL_REASONS), 'pilot_cancel_reasons' => cancel_reasons_json(PILOT_CANCEL_REASONS),
        'push' => push_on(), 'firebase' => fcm_app_config(), 'upi' => (bool) cfg('upi.enabled'), 'razorpay' => rzp_enabled(),
        // Admin → Site settings → Rides, prices & privacy
        'seat_select' => seat_select_on(), 'show_pilot_phone' => show_pilot_phone(), 'auto_share' => auto_share_on(),
        'seat_layouts' => SEAT_LAYOUTS, 'seat_layouts_ta' => SEAT_LAYOUTS_TA, 'max_seats' => ['sedan' => 4, 'suv' => 7],
        'pilot_guide' => pilot_guide_on(), 'show_passenger' => show_passenger_details(),
        'expense_kinds' => array_map(fn($k) => ['key' => $k, 'en' => EXPENSE_KINDS[$k], 'ta' => EXPENSE_KINDS_TA[$k]], array_keys(EXPENSE_KINDS)),
        'airports' => array_map(fn($k, $v) => ['code' => $k, 'name' => $v], array_keys(cfg('airports', [])), cfg('airports', [])),
    ]);

case 'geo.point':     // where a chosen place is, so the map can keep the pin around it
    $pr = in_int('ride') ? ride_get(in_int('ride')) : null;
    [$ra, $rb] = $pr ? ride_points($pr) : [null, null];
    api_ok(['points' => place_points(mb_substr(in_str('name'), 0, 120)), 'route' => $ra && $rb ? [$ra, $rb] : null, 'radius' => PIN_RADIUS_KM]);

case 'geo.reverse':   // map pin → street address (the user adds a landmark)
    if (rate_limited('geo:' . client_ip(), 30, 600)) api_fail('Too many requests. Please type the address.', 429);
    api_ok(['address' => reverse_address((float) in_str('lat'), (float) in_str('lng'))]);

case 'page':   // in-app Terms / Privacy / Help / Cancellation policy, per app
    $pg = app_page(in_str('role') === 'pilot' ? 'pilot' : 'customer', in_str('page'));
    if (!$pg) api_fail('Page not found.', 404);
    api_ok(['page' => $pg]);

case 'home':
    $routes = array_map(function ($r) {
        $p = route_price($r, 'shared');
        return ['from' => $r['from_place'], 'to' => $r['to_place'], 'km' => $r['distance_km'] ? (int) $r['distance_km'] : null,
            'duration' => $r['duration'] ?? '', 'seat' => $p['pay'] ?? null, 'list' => isset($p['saving']) && $p['saving'] >= 10 ? $p['list'] : null];
    }, array_slice(active_routes(), 0, 30));
    $pk = array_map(function ($p) {
        $pr = package_price($p);
        return ['name' => $p['name'], 'description' => $p['description'], 'duration' => $p['duration'], 'icon' => $p['icon'], 'price' => $pr['pay'] ?? null];
    }, packages_list());
    $rides = array_map('ride_json', rides_published(20));
    api_ok(['routes' => $routes, 'packages' => $pk, 'rides' => $rides]);

case 'places':
    api_ok(['places' => place_search(in_str('q'), 12)]);

case 'fare':
    $type = array_key_exists(in_str('type'), TRIP_TYPES) ? in_str('type') : 'shared';
    $veh = in_str('vehicle') === 'suv' ? 'suv' : 'sedan'; $ret = in_str('ret') === '1';
    $p = trip_price($type, in_str('from'), in_str('to'), in_str('pkg'), [in_str('plat'), in_str('plng'), in_str('dlat'), in_str('dlng')], in_str('airport') ?: null, $veh, $ret);
    api_ok(['mode' => $p['mode'], 'unit' => $p['pay'] ?? null, 'list' => isset($p['saving']) && $p['saving'] >= 10 ? $p['list'] : null,
        'per' => $type === 'full' ? 'cab' : ($type === 'tour' ? 'person' : 'seat'), 'km' => $p['km'] ?? null,
        'duration' => $p['route']['duration'] ?? '', 'wait' => isset($p['wait']) ? wait_text($p['wait']) : '',
        // Pilots already going this way (whole ride or a part of it)
        'rides' => in_array($type, ['shared'], true) ? rides_along(in_str('from'), in_str('to')) : []]);

case 'ride.quote':   // price for a Pilot ride, whole or a part on the way (and picked seats)
    $ride = ride_bookable(in_int('ride'));
    if (!$ride) api_fail('This ride is full or no longer available.', 404);
    $q = ride_quote($ride, in_str('from'), in_str('to'), max(1, in_int('seats')), [in_str('plat'), in_str('plng'), in_str('dlat'), in_str('dlng')], in_str('seat_codes') ?: '*');
    if (!$q['ok']) api_fail($q['error'], 422, ['fields' => [$q['field'] ?: 'form' => $q['error']]]);
    api_ok(['ride' => ride_json($ride), 'from' => $q['from'], 'to' => $q['to'], 'part' => $q['part'], 'km' => $q['km'], 'unit' => $q['unit'],
        'list' => $q['list'], 'seats' => $q['seats'], 'total' => $q['seats_fare'] ?? $q['unit'] * $q['seats'], 'seat_codes' => $q['seat_codes'],
        'note' => $q['part'] ? 'You join this ride on the way. The Pilot confirms this price.' : '']);

/* ---- Login: email code ---- */
case 'auth.email_send':
    $needPost();
    $role = in_str('role') === 'pilot' ? 'pilot' : 'customer';
    $email = strtolower(in_str('email'));
    if ($role === 'pilot' && filter_var($email, FILTER_VALIDATE_EMAIL) && rate_limited('api-pchk:' . client_ip(), 20, 3600)) api_fail('Too many tries. Please wait.', 429);
    if (is_review_email($email)) api_ok(['message' => 'Enter your test code.']);   // Play review account: no email sent
    [$ok, $msg, $dev] = email_code_send($email);
    $ok ? api_ok(['message' => $msg] + ($dev ? ['dev_code' => $dev] : [])) : api_fail($msg, 422);

case 'auth.email_verify':
    $needPost();
    $role = in_str('role') === 'pilot' ? 'pilot' : 'customer';
    $email = strtolower(in_str('email'));
    if (rate_limited('api-ev:' . client_ip(), 20, 900)) api_fail('Too many tries. Please wait 15 minutes.', 429);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || (!review_code_ok($email, in_str('code')) && !otp_check(email_key($email), 'email', in_str('code')))) api_fail('Wrong or expired code. Check the latest email, or send a new code.', 422);
    api_login($role, $email, '', '', in_str('device'));

/* ---- Login: Google ---- */
case 'auth.google':
    $needPost();
    $role = in_str('role') === 'pilot' ? 'pilot' : 'customer';
    if (rate_limited('api-g:' . client_ip(), 30, 900)) api_fail('Too many tries. Please wait.', 429);
    [$g, $err] = google_verify_id_token(in_str('id_token'));
    if (!$g) api_fail($err, 422);
    api_login($role, $g['email'], $g['name'], $g['sub'], in_str('device'));

/* ---- New Pilot (after a verified email / Google login without a Pilot account) ---- */
case 'pilot.register':
    $needPost();
    $t = api_ticket_read(in_str('ticket'));
    if (!$t || ($t['k'] ?? '') !== 'pilot_reg') api_fail('Please log in with your email again.', 401, ['code' => 'login']);
    // Only name + mobile are required; the rest is optional but helps UniGo verify the Pilot by hand.
    [$row, $e] = pilot_application(['name' => in_str('name'), 'phone' => in_str('phone'), 'town' => in_str('town'), 'address' => in_str('address'),
        'vehicle' => in_str('vehicle'), 'vehicle_no' => in_str('vehicle_no'), 'vehicle_model' => in_str('vehicle_model'), 'vehicle_color' => in_str('vehicle_color'),
        'licence' => in_str('licence'), 'licence_expiry' => in_str('licence_expiry'), 'rc_no' => in_str('rc_no'),
        'insurance_expiry' => in_str('insurance_expiry'), 'experience' => in_str('experience'), 'notes' => in_str('notes')]);
    if (val('SELECT 1 FROM pilots WHERE LOWER(email) = ?', [$t['email']])) $e['name'] = 'A Pilot account with this email already exists.';
    if ($e) api_fail('Please correct the highlighted fields.', 422, ['fields' => $e]);
    if (rate_limited('pilot-reg:' . client_ip(), 5, 3600)) api_fail('Too many attempts. Try later.', 429);
    $row += ['email' => $t['email'], 'google_sub' => $t['sub'] ?: null];
    // the Play review Pilot account is approved at once so reviewers can see the Pilot screens
    if ($t['email'] === strtolower(trim((string) setting('review_email_pilot'))) && is_review_email($t['email'])) $row['status'] = 'approved';
    insert('pilots', $row);
    notify_pilot_application($row, $t['email'], 'app');
    if (val('SELECT status FROM pilots WHERE LOWER(email) = ?', [$t['email']]) === 'approved') api_ok(['status' => 'approved', 'message' => 'Test Pilot account ready. Please log in again.']);
    api_ok(['status' => 'pending', 'message' => 'Thank you! Our team checks your details by hand and will call you to verify them before approval.']);

/* ================= Logged in: both roles ================= */

case 'me':
    $role = in_str('role') === 'pilot' ? 'pilot' : 'customer';
    [, $me] = api_auth($role);
    api_ok(['role' => $role, 'user' => $role === 'pilot' ? pilot_json($me) : customer_json($me)]);

case 'logout':
    $needPost();
    push_forget(in_str('push_token'));
    $t = api_bearer();
    if ($t) q('DELETE FROM api_tokens WHERE token_hash = ?', [hash('sha256', $t)]);
    api_ok();

case 'me.update':   // passenger: name, mobile number, offers
    $needPost();
    [, $me] = api_auth('customer');
    $name = mb_substr(in_str('name'), 0, 100);
    if (mb_strlen($name) < 2) api_fail('Enter your name', 422, ['fields' => ['name' => 'Enter your name']]);
    $upd = ['name' => $name, 'offers_optin' => in_str('offers') === '1' || in_str('offers') === 'true' ? 1 : 0];
    if (in_str('phone') !== '') {
        $phone = norm_phone(in_str('phone'));
        if (!$phone) api_fail('Enter a valid 10-digit mobile number', 422, ['fields' => ['phone' => 'Enter a valid 10-digit mobile number']]);
        [$c, $err] = customer_set_phone($me, $phone);
        if (!$c) api_fail($err, 422, ['fields' => ['phone' => $err]]);
    }
    update('customers', (int) $me['id'], $upd);
    api_ok(['user' => customer_json(row('SELECT * FROM customers WHERE id = ?', [$me['id']]))]);

case 'account.delete':   // Google Play requires in-app account deletion
    $needPost();
    $role = in_str('role') === 'pilot' ? 'pilot' : 'customer';
    if ($role === 'customer') {
        [, $me] = api_auth('customer');
        $open = rows("SELECT * FROM bookings WHERE customer_id = ? AND status NOT IN ('completed','cancelled')", [$me['id']]);
        foreach ($open as $b) if (trip_started($b)) api_fail('Your trip has started. Delete your account after it is completed.', 409);
        foreach ($open as $b) booking_cancel($b, 'customer', 'Account deleted by customer');
        // Bookings stay for accounts/tax records, without personal details.
        update('customers', (int) $me['id'], ['name' => 'Deleted user', 'email' => '', 'verified_email' => null, 'phone' => null,
            'username' => null, 'password_hash' => null, 'google_sub' => null, 'offers_optin' => 0, 'deleted_at' => now()]);
    } else {
        $t = api_bearer();
        $tok = $t ? row("SELECT * FROM api_tokens WHERE token_hash = ? AND role = 'pilot'", [hash('sha256', $t)]) : null;
        $me = $tok ? row('SELECT * FROM pilots WHERE id = ?', [$tok['user_id']]) : null;
        if (!$me) api_fail('Please log in again.', 401, ['code' => 'login']);
        $active = (int) val("SELECT COUNT(*) FROM bookings WHERE pilot_id = ? AND status IN ('matched','payment_review','paid')", [$me['id']]);
        if ($active) api_fail("You have $active upcoming trip(s). Please complete them or ask UniGo to reassign them first.", 409);
        update('pilots', (int) $me['id'], ['status' => 'deleted', 'online' => 0, 'email' => '', 'username' => null, 'password_hash' => null,
            'google_sub' => null, 'phone' => null, 'address' => '', 'licence_no' => '', 'rc_no' => '', 'last_lat' => null, 'last_lng' => null]);
        notify_email(null, (string) cfg('owner.email'), 'owner', '[UniGo] Pilot deleted their account — ' . $me['name'],
            email_layout('Pilot account deleted', '<p>Pilot ' . e($me['name']) . ' (#' . (int) $me['id'] . ') deleted their account in the app.</p>'));
    }
    q('DELETE FROM api_tokens WHERE role = ? AND user_id = ?', [$role, $me['id']]);
    api_ok(['message' => 'Your account was deleted.']);

/* ================= Passenger ================= */

case 'bookings':
    [, $me] = api_auth('customer');
    $list = rows('SELECT * FROM bookings WHERE customer_id = ? ORDER BY (status IN (\'completed\',\'cancelled\')), travel_date DESC, id DESC LIMIT 60', [$me['id']]);
    api_ok(['bookings' => array_map(fn($b) => array_intersect_key(booking_json($b), array_flip(['id', 'ref', 'status', 'status_label', 'type', 'type_label', 'from', 'to', 'date', 'time', 'seats', 'total', 'fare', 'fare_mode'])), $list)]);

case 'booking':
    [, $me] = api_auth('customer');
    $b = row('SELECT * FROM bookings WHERE id = ? AND customer_id = ?', [in_int('id'), $me['id']]);
    $b ? api_ok(['booking' => booking_json($b)]) : api_fail('Booking not found.', 404);

case 'book':
    $needPost();
    [, $me] = api_auth('customer');
    $v = ['type' => 'shared', 'share_kind' => 'town', 'from' => '', 'to' => '', 'dir' => 'drop', 'airport' => 'MAA', 'town' => '', 'pkg' => '',
        'date' => '', 'time' => '', 'seats' => '1', 'address' => '', 'landmark' => '', 'drop_address' => '', 'addr_lat' => '', 'addr_lng' => '', 'drop_lat' => '', 'drop_lng' => '',
        'offers' => '', 'flight_no' => '', 'flight_date' => '', 'flight_time' => '', 'vehicle' => 'sedan', 'ret' => '',
        'from_lat' => '', 'from_lng' => '', 'to_lat' => '', 'to_lng' => '', 'price_choice' => 'request', 'pay_choice' => 'advance',
        'offer' => '', 'extra' => '', 'coupon' => '', 'utt_ref' => '', 'name' => '', 'phone' => '', 'email' => '', 'notes' => '', 'agree' => '', 'seat_codes' => ''];
    foreach ($v as $k => $_) if (array_key_exists($k, api_input())) $v[$k] = in_str($k);
    if ($v['type'] === 'airport') $v['share_kind'] = $v['dir'] === 'pickup' ? 'pickup' : 'drop';
    $v['email'] = strtolower((string) ($me['verified_email'] ?: $me['email']));   // already verified by the login
    $ride = null;
    if (in_int('ride') > 0) {
        $ride = ride_bookable(in_int('ride'));
        if (!$ride) api_fail('Sorry, that ride is full or no longer available.', 409);
    }
    // The mobile number is required for every booking; it is saved to the account.
    if (!norm_phone($v['phone'])) api_fail('Please correct the highlighted fields.', 422, ['fields' => ['phone' => 'Enter a valid 10-digit mobile number']]);
    [$errors, $b] = booking_submit($v, $ride, fn(string $email) => $email !== '' && $email === strtolower((string) ($me['verified_email'] ?: $me['email'])),
        function (string $phone, string $name) use ($me): array {
            [$c, $err] = customer_set_phone($me, $phone);
            if ($c && $c['name'] === '' && $name !== '') { update('customers', (int) $c['id'], ['name' => $name]); $c['name'] = $name; }
            return [$c, $err];
        });
    if ($errors) api_fail($errors['form'] ?? 'Please correct the highlighted fields.', 422, ['fields' => $errors]);
    api_ok(['booking' => booking_json($b), 'message' => ($b['seg_status'] ?? '') === 'pending'
        ? 'Booking received! The Pilot is checking your price — we will tell you soon.'
        : ($b['status'] === 'matched' || $b['status'] === 'paid' ? 'Booking received! Your Pilot has your trip details.'
        : (auto_mode_on() ? 'Request sent to our Pilots! You will get a message when a Pilot accepts.' : 'Booking received! Our team will call you shortly to confirm.'))]);

case 'booking.upi':   // the passenger paid with their UPI app and enters the 12-digit transaction ID
    $needPost();
    [, $me] = api_auth('customer');
    $b = row('SELECT * FROM bookings WHERE id = ? AND customer_id = ?', [in_int('id'), $me['id']]);
    if (!$b) api_fail('Booking not found.', 404);
    if ($b['status'] !== 'matched' || $b['total_amount'] === null || !cfg('upi.enabled')) api_fail('Payment is not open for this booking.', 409);
    $utr = preg_replace('/\D/', '', in_str('utr'));
    if (strlen($utr) !== 12) api_fail('Enter the 12-digit UPI transaction ID (UTR).', 422, ['fields' => ['utr' => 'Enter the 12-digit UPI transaction ID (UTR).']]);
    if (val('SELECT 1 FROM bookings WHERE payment_ref = ? AND id <> ?', [$utr, $b['id']])) api_fail('This transaction ID was already used.', 409);
    $b = booking_set_status($b, 'payment_review', ['payment_method' => 'upi', 'payment_ref' => $utr], "UPI UTR $utr submitted (app)", 'customer');
    notify_payment_review($b);
    api_ok(['booking' => booking_json(booking_get((int) $b['id'])), 'message' => 'Thanks! We are checking your payment — you will get your e-ticket soon.']);

case 'push.register':   // the phone's notification token (Firebase)
    $needPost();
    $role = in_str('role') === 'pilot' ? 'pilot' : 'customer';
    [, $me] = api_auth($role);
    push_register($role, (int) $me['id'], in_str('token'), in_str('tamil') === '1');
    api_ok();

case 'booking.cancel':
case 'booking.seats':
case 'booking.bump':
case 'booking.paychoice':
case 'booking.feedback':
case 'booking.accept_offer':
    $needPost();
    [, $me] = api_auth('customer');
    $b = row('SELECT * FROM bookings WHERE id = ? AND customer_id = ?', [in_int('id'), $me['id']]);
    if (!$b) api_fail('Booking not found.', 404);
    if ($a === 'booking.cancel') {
        if (!can_cancel($b)) api_fail('This booking can no longer be cancelled.', 409);
        [$why, $err] = cancel_reason_from(CUSTOMER_CANCEL_REASONS, in_str('reason_key'), in_str('reason'), false);
        if ($err) api_fail($err, 422, ['fields' => ['reason' => $err]]);
        $b = booking_cancel($b, 'customer', mb_substr($why ?: 'Cancelled by customer (app)', 0, 200));
        api_ok(['booking' => booking_json(booking_get((int) $b['id'])), 'message' => 'Your booking has been cancelled.']);
    }
    if ($a === 'booking.accept_offer') {
        [$nb, $err] = customer_accept_offer($b, in_int('offer_id'));
        if (!$nb) api_fail($err, 409);
        api_ok(['booking' => booking_json(booking_get((int) $b['id'])), 'message' => 'Done! The Pilot has your trip.']);
    }
    if ($a === 'booking.seats') {
        $n = in_int('seats'); $delta = $n - (int) $b['seats'];
        if (!can_edit_seats($b) || $n < 1 || $n > 7) api_fail('Seats can no longer be changed.', 409);
        if ($delta !== 0 && $b['ride_id'] && q('UPDATE rides SET seats_left = seats_left - ? WHERE id = ? AND seats_left >= ?', [$delta, $b['ride_id'], $delta])->rowCount() === 0) api_fail('Not enough seats left on this ride.', 409);
        if ($delta !== 0) {
            update('bookings', (int) $b['id'], ['seats' => $n]);
            $b = booking_recalc((int) $b['id']);
            booking_log((int) $b['id'], $b['status'], "Seats changed to $n (app)", 'customer');
            notify_whatsapp((int) $b['id'], (string) cfg('owner.phone'), 'owner', "Customer changed seats for {$b['ref']} to $n. New total " . money($b['total_amount']) . '. ' . admin_link($b), $b['ref']);
            owner_email($b, "Seats changed to $n", 'The customer changed the number of seats.');
        }
        api_ok(['booking' => booking_json(booking_get((int) $b['id']))]);
    }
    if ($a === 'booking.bump') {
        $add = in_int('add');
        if (!can_bump($b)) api_fail('Not possible for this booking.', 409);
        if ($add < 10 || $add > 2000) api_fail('Choose an amount to add (₹10 – ₹2,000).', 422);
        booking_bump($b, $add);
        api_ok(['booking' => booking_json(booking_get((int) $b['id'])), 'message' => 'Your higher fare was sent to our Pilots.']);
    }
    if ($a === 'booking.paychoice') {
        if (!can_change_pay($b)) api_fail('Not possible for this booking.', 409);
        $pc = in_str('pay_choice') === 'cash' ? 'cash' : 'advance';
        if ($pc === 'cash' && !cash_allowed_for($me)) api_fail('Cash is not available on your account after late cancellations. Please pay online.', 409);
        if ($pc !== $b['pay_choice']) {
            update('bookings', (int) $b['id'], ['pay_choice' => $pc]);
            $b = booking_recalc((int) $b['id']);
            booking_log((int) $b['id'], $b['status'], 'Customer chose: ' . PAY_CHOICES[$pc] . ' (app)', 'customer');
            if ($pc === 'cash' && $b['status'] === 'matched') confirm_cash($b, 'customer');
        }
        api_ok(['booking' => booking_json(booking_get((int) $b['id']))]);
    }
    // feedback
    if ($b['status'] !== 'completed') api_fail('You can rate the ride after it is completed.', 409);
    if (val('SELECT 1 FROM feedback WHERE booking_id = ?', [$b['id']])) api_fail('You already rated this ride. Thank you!', 409);
    $r = fn($k) => max(0, min(5, in_int($k)));
    $pr = $r('pilot_rating'); $cr = $r('car_rating'); $sr = $r('service_rating');
    if (!$pr || !$cr || !$sr) api_fail('Please give a star rating for all three.', 422);
    $complaint = array_key_exists(in_str('complaint'), COMPLAINTS) ? in_str('complaint') : '';
    $comment = mb_substr(in_str('comment'), 0, 1000);
    insert('feedback', ['booking_id' => $b['id'], 'pilot_id' => $b['pilot_id'], 'pilot_rating' => $pr, 'car_rating' => $cr,
        'service_rating' => $sr, 'complaint' => $complaint, 'comment' => $comment, 'created_at' => now()]);
    $bad = $complaint !== '' || min($pr, $cr, $sr) <= 2;
    owner_email($b, $bad ? '⚠️ Complaint / low rating' : 'New feedback', "Pilot $pr★, Car $cr★, UniGo $sr★. Complaint: " . COMPLAINTS[$complaint] . '. Comment: ' . $comment);
    if ($bad) notify_whatsapp((int) $b['id'], (string) cfg('owner.phone'), 'owner', "Complaint/low rating on {$b['ref']}: Pilot $pr★ Car $cr★ UniGo $sr★. " . COMPLAINTS[$complaint] . '. ' . admin_link($b), $b['ref']);
    api_ok(['message' => 'Thank you for your feedback!']);

case 'booking.track':
    [, $me] = api_auth('customer');
    $b = row('SELECT * FROM bookings WHERE id = ? AND customer_id = ?', [in_int('id'), $me['id']]);
    $ok = $b && $b['status'] === 'paid' && $b['pilot_id'] && abs(strtotime($b['travel_date']) - strtotime(date('Y-m-d'))) <= 86400;
    $p = $ok ? row('SELECT last_lat, last_lng, last_loc_at FROM pilots WHERE id = ?', [$b['pilot_id']]) : null;
    if (!$p || !$p['last_loc_at'] || strtotime($p['last_loc_at']) < time() - 1800) api_ok(['live' => false]);
    api_ok(['live' => true, 'lat' => (float) $p['last_lat'], 'lng' => (float) $p['last_lng'], 'age' => time() - strtotime($p['last_loc_at'])]);

/* ================= Pilot ================= */

case 'pilot.home':
    [, $me] = api_auth('pilot');
    $pid = (int) $me['id'];
    $trips = rows("SELECT b.*, c.name AS cname, c.phone AS cphone FROM bookings b JOIN customers c ON c.id = b.customer_id
        WHERE b.pilot_id = ? AND b.status IN ('matched','payment_review','paid') ORDER BY b.travel_date, b.travel_time", [$pid]);
    // Open requests: Pilots can send their own price for any of them (prices shown IN HAND for the Pilot).
    $requests = board_requests($pid);
    $stats = pilot_stats($pid);
    $showPax = show_passenger_details();
    $trip = fn($b) => booking_json($b, 'pilot') + [
        // Passenger name / number only when Admin → Site settings allows it; otherwise the Pilot calls UniGo.
        'passenger' => ['name' => (string) $b['cname'], 'phone' => $showPax ? (string) $b['cphone'] : ''],
        'support_phone' => support_phone(),
        'pilot_fare' => $b['pilot_fare'] !== null ? (int) $b['pilot_fare'] : null, 'units' => units($b), 'unit' => unit_label($b),
        'cash' => is_cash($b), 'collect' => is_cash($b) ? (int) $b['total_amount'] : 0,
        'pilot_total' => $b['pilot_fare'] !== null ? pilot_total($b) : null, 'passenger_name' => first_name((string) $b['cname']),
        'can_complete' => pilot_can_complete($b),
        'arrived' => (bool) (((int) $b['reminded']) & 4),
        'can_arrive' => !(((int) $b['reminded']) & 4) && pickup_ts($b) - time() <= 3 * 3600 && pickup_ts($b) - time() > -6 * 3600,
        // A Pilot cannot cancel an accepted trip — only ask UniGo (the admin approves or rejects).
        'can_decline' => false, 'can_request_cancel' => can_request_cancel($b), 'cancel_requested' => !empty($b['pilot_cancel_at'])];
    // Passengers asking to join this Pilot's rides on the way (the Pilot accepts or changes the price)
    $seg = array_map(fn($b) => booking_json($b, 'pilot') + ['ride_from' => $b['ride_from'], 'ride_to' => $b['ride_to'],
        'suggested' => (int) $b['pilot_fare'], 'ride_fare' => (int) $b['ride_pilot_fare'], 'units' => units($b),
        'suggested_total' => pilot_total($b), 'own_offer' => $b['fare_mode'] === 'offer', 'normal' => booking_ref_in_hand($b)], seg_requests($pid));
    api_ok([
        'me' => pilot_json($me), 'pay' => pilot_pay_public($me),
        'trips' => array_map($trip, $trips),
        'seg_requests' => $seg, 'seat_select' => seat_select_on(), 'max_seats' => vehicle_max_seats((string) $me['vehicle_type']),
        'seat_layout' => seat_layout((string) $me['vehicle_type']),
        // Open board: every Pilot sees name, trip, date, time, pickup, drop and kind — never the passenger's number.
        'requests' => array_map('board_json', $requests), 'auto_mode' => auto_mode_on(),
        'fair_price' => ['en' => FAIR_PRICE_EN, 'ta' => FAIR_PRICE_TA],
        'done' => pilot_done_list($pid),
        'earned' => $stats['earned'], 'stats' => $stats, 'guide' => pilot_guide_on(), 'saved_prices' => pilot_saved_prices($pid),
        'support_phone' => support_phone(),
        'rides' => array_map(fn($r) => ['id' => (int) $r['id'], 'from' => $r['from_place'], 'to' => $r['to_place'], 'date' => $r['ride_date'], 'time' => $r['ride_time'],
            'fare' => (int) $r['pilot_fare'], 'seats_total' => (int) $r['seats_total'], 'seats_left' => (int) $r['seats_left'], 'status' => $r['status'], 'note' => $r['note'],
            'seat_prices' => $r['seat_prices'] ? json_decode($r['seat_prices'], true) : null,
            'bookings' => count(ride_active_bookings((int) $r['id'])), 'can_request_cancel' => ride_can_request_cancel($r), 'cancel_requested' => !empty($r['cancel_req_at']),
            'share' => ride_share($r)],
            rows('SELECT * FROM rides WHERE pilot_id = ? ORDER BY ride_date DESC, id DESC LIMIT 30', [$pid])),
    ]);

case 'pilot.online':
    $needPost();
    [, $me] = api_auth('pilot');
    $on = in_str('online') === '1' || in_str('online') === 'true';
    update('pilots', (int) $me['id'], ['online' => $on ? 1 : 0] + ($on ? ['online_at' => now()] : []));
    api_ok(['online' => $on]);

case 'pilot.location':
    $needPost();
    [, $me] = api_auth('pilot');
    $lat = (float) in_str('lat'); $lng = (float) in_str('lng');
    if ($lat < 5 || $lat > 38 || $lng < 67 || $lng > 99) api_fail('Outside service area', 422);
    if (rate_limited('loc:' . $me['id'], 30, 300)) api_fail('Too frequent', 429);
    update('pilots', (int) $me['id'], ['last_lat' => round($lat, 7), 'last_lng' => round($lng, 7), 'last_loc_at' => now(), 'online' => 1]);
    if (rate_limited('trk:' . $me['id'], 1, 600) === false) notify_tracking_started((int) $me['id']);
    pilot_near_pickups((int) $me['id'], $lat, $lng);
    api_ok();

case 'pilot.arrived':   // "I've arrived" — tells the passenger the car is at the pickup point
    $needPost();
    [, $me] = api_auth('pilot');
    $b = row("SELECT * FROM bookings WHERE id = ? AND pilot_id = ? AND status IN ('paid','matched','payment_review')", [in_int('id'), $me['id']]);
    if (!$b) api_fail('Trip not found.', 404);
    if (pickup_ts($b) - time() > 3 * 3600) api_fail('You can say you have arrived only close to the pickup time.', 409);
    booking_arrived($b);
    api_ok(['message' => 'The passenger has been told you have arrived.']);

case 'pilot.quote':   // counter-price (in hand) — the passenger accepts it or offers more
    $needPost();
    [, $me] = api_auth('pilot');
    $b = row("SELECT * FROM bookings WHERE id = ? AND status IN ('requested','confirmed') AND pilot_id IS NULL AND ride_id IS NULL", [in_int('id')]);
    if (!$b) api_fail('This request is no longer open.', 409);
    if ($err = pilot_counter($b, $me, in_int('fare'), in_str('note'))) api_fail($err, 422);
    api_ok(['message' => auto_mode_on() ? 'Your price was sent to the passenger.' : 'Your price was sent to UniGo.', 'passenger_pays' => customer_price_for(in_int('fare'))]);

case 'pilot.accept':   // take an open request at its price (first Pilot wins)
    $needPost();
    [, $me] = api_auth('pilot');
    $b = row('SELECT * FROM bookings WHERE id = ?', [in_int('id')]);
    if (!$b) api_fail('This request is no longer open.', 409);
    [$nb, $err] = pilot_accept($b, $me, 'app');
    if (!$nb) api_fail($err, 409);
    api_ok(['message' => $nb['status'] === 'paid' ? 'Trip confirmed! It is in My trips.' : 'Accepted! The passenger is paying online — you will be told when it is confirmed.']);

case 'pilot.decline':          // old app versions
case 'pilot.cancel_request':   // Pilots cannot cancel an accepted trip — they ask, the admin decides
    $needPost();
    [, $me] = api_auth('pilot');
    $b = row('SELECT * FROM bookings WHERE id = ? AND pilot_id = ?', [in_int('id'), $me['id']]);
    if (!$b) api_fail('Trip not found.', 404);
    // New apps send a reason category; older ones only free text.
    [$why, $err] = cancel_reason_from(PILOT_CANCEL_REASONS, in_str('reason_key'), in_str('reason'), in_str('reason_key') !== '' || in_str('reason') === '');
    if ($err) api_fail($err, 422, ['fields' => ['reason' => $err]]);
    if ($err = pilot_cancel_request($b, $me, $why)) api_fail($err, 409);
    api_ok(['message' => 'Your request was sent to UniGo. The trip stays yours until UniGo approves.']);

case 'pilot.ride_cancel_request':   // a ride with bookings: ask UniGo (without bookings it simply closes)
    $needPost();
    [, $me] = api_auth('pilot');
    $r = row('SELECT * FROM rides WHERE id = ? AND pilot_id = ?', [in_int('id'), $me['id']]);
    if (!$r) api_fail('Ride not found.', 404);
    $has = (bool) ride_active_bookings((int) $r['id']);
    [$why, $err] = cancel_reason_from(PILOT_CANCEL_REASONS, in_str('reason_key'), in_str('reason'), $has);
    if ($err) api_fail($err, 422, ['fields' => ['reason' => $err]]);
    if ($err = ride_cancel_request($r, $me, $why)) api_fail($err, 409);
    api_ok(['message' => $has ? 'Your request was sent to UniGo. The ride stays as it is until UniGo approves.' : 'Ride closed.']);

case 'pilot.pay_update':   // optional UPI / bank details for payouts (stored encrypted)
    $needPost();
    [, $me] = api_auth('pilot');
    [$data, $errs] = pilot_pay_input(api_input(), $me);
    if ($errs) api_fail(reset($errs), 422, ['fields' => $errs]);
    update('pilots', (int) $me['id'], $data);
    api_ok(['pay' => pilot_pay_public(row('SELECT * FROM pilots WHERE id = ?', [$me['id']])), 'message' => 'Payment details saved.']);

case 'pilot.complete':
    $needPost();
    [, $me] = api_auth('pilot');
    $b = row("SELECT * FROM bookings WHERE id = ? AND pilot_id = ? AND status = 'paid'", [in_int('id'), $me['id']]);
    if (!$b || !pilot_can_complete($b)) api_fail('You can complete a trip only after pickup time.', 409);
    booking_complete($b, 'pilot');
    api_ok(['message' => 'Trip marked completed. Thank you!']);

case 'pilot.ride_offer':
    $needPost();
    [, $me] = api_auth('pilot');
    [$e, $msg] = ride_offer_create($me, api_input());
    if ($e) api_fail($e['form'] ?? 'Please correct the highlighted fields.', isset($e['form']) ? 429 : 422, ['fields' => $e]);
    api_ok(['message' => $msg]);

case 'pilot.seg_price':   // accept / change / decline the price for a passenger joining on the way
    $needPost();
    [, $me] = api_auth('pilot');
    $b = row("SELECT b.* FROM bookings b JOIN rides r ON r.id = b.ride_id WHERE b.id = ? AND r.pilot_id = ? AND b.seg_status = 'pending' AND b.status IN ('requested','confirmed')",
        [in_int('id'), $me['id']]);
    if (!$b) api_fail('This request is no longer open.', 409);
    $do = in_str('do');
    if ($do === 'decline') { seg_decline($b, $me); api_ok(['message' => 'OK — the passenger has been told.']); }
    $fare = in_str('fare') === '' ? null : in_int('fare');
    if ($fare !== null && ($fare < 50 || $fare > 100000)) api_fail('Enter a price of ₹50 or more per seat.', 422, ['fields' => ['fare' => 'Enter a price of ₹50 or more']]);
    seg_price_set($b, $me, $fare);
    api_ok(['message' => 'Price confirmed. The passenger has been told.']);

case 'pilot.money':   // earnings, expenses and profit (all time + this month)
    [, $me] = api_auth('pilot');
    $pid = (int) $me['id'];
    api_ok(['all' => pilot_stats($pid), 'month' => pilot_stats($pid, date('Y-m-01')), 'expenses' => pilot_expenses_list($pid), 'done' => pilot_done_list($pid)]);

case 'pilot.expense_add':
    $needPost();
    [, $me] = api_auth('pilot');
    $err = pilot_expense_add((int) $me['id'], ['kind' => in_str('kind'), 'amount' => in_int('amount'), 'note' => in_str('note'), 'date' => in_str('date'), 'booking_id' => in_int('booking_id')]);
    if ($err) api_fail($err, 422);
    api_ok(['message' => 'Saved.', 'all' => pilot_stats((int) $me['id'])]);

case 'pilot.expense_delete':
    $needPost();
    [, $me] = api_auth('pilot');
    pilot_expense_delete((int) $me['id'], in_int('id'));
    api_ok(['message' => 'Deleted.']);

case 'pilot.rate':   // rate the passenger(s) of a completed trip (only UniGo sees it)
    $needPost();
    [, $me] = api_auth('pilot');
    $err = pilot_rate_passenger((int) $me['id'], in_int('id'), in_int('rating'), in_str('note'));
    $err ? api_fail($err, 422) : api_ok(['message' => 'Thank you!']);

case 'pilot.ref_price':   // normal price for a route: in hand for the Pilot, and what the passenger pays
    [, $me] = api_auth('pilot');
    $r = ref_prices('shared', in_str('from'), in_str('to'));
    api_ok(['in_hand' => $r['pilot'], 'passenger_pays' => $r['pay'], 'km' => $r['km'],
        'pays_for' => in_int('fare') > 0 ? customer_price_for(in_int('fare')) : null]);

case 'pilot.guide':   // "Guide me" price tips (only when the admin turns it on)
    [, $me] = api_auth('pilot');
    if (!pilot_guide_on()) api_fail('Not available yet.', 404);
    if (mb_strlen(in_str('from')) < 2 || mb_strlen(in_str('to')) < 2) api_fail('Enter From and To first.', 422);
    api_ok(pilot_guide((int) $me['id'], in_str('from'), in_str('to'), max(1, in_int('seats') ?: 4)));

case 'pilot.ride_close':
    $needPost();
    [, $me] = api_auth('pilot');
    q("UPDATE rides SET status = 'closed', updated_at = ? WHERE id = ? AND pilot_id = ?", [now(), in_int('id'), $me['id']]);
    api_ok(['message' => 'Ride closed.']);

case 'events':   // live pop-ups: what happened since the last check (passenger or Pilot)
    $role = in_str('role') === 'pilot' ? 'pilot' : 'customer';
    [, $me] = api_auth($role);
    $since = in_int('since');
    $ev = $since > 0 ? live_events($role, (int) $me['id'], $since) : [];
    api_ok(['events' => $ev, 'last' => (int) val('SELECT COALESCE(MAX(id), 0) FROM booking_events')]);

default:
    api_fail('Unknown action.', 404);
}

/** Finish a login with a verified email (email code or Google). */
function api_login(string $role, string $email, string $name, string $sub, string $device): never {
    if ($role === 'customer') {
        $c = customer_for_email($email, $name, $sub);
        api_ok(['token' => api_token_issue('customer', (int) $c['id'], $device), 'role' => 'customer', 'user' => customer_json($c)]);
    }
    $p = ($sub !== '' ? row('SELECT * FROM pilots WHERE google_sub = ?', [$sub]) : null)
        ?: row("SELECT * FROM pilots WHERE LOWER(email) = ? AND status <> 'deleted' ORDER BY id DESC LIMIT 1", [$email]);
    if (!$p) {   // no Pilot account yet: the app shows the "Become a Pilot" form
        api_ok(['register' => true, 'ticket' => api_ticket(['k' => 'pilot_reg', 'email' => $email, 'sub' => $sub]), 'email' => $email, 'name' => $name]);
    }
    if ($why = account_block_reason('pilot', $p)) api_ok(['blocked' => true, 'status' => $p['status'], 'message' => $why]);
    if ($sub !== '' && !$p['google_sub']) update('pilots', (int) $p['id'], ['google_sub' => $sub]);
    api_ok(['token' => api_token_issue('pilot', (int) $p['id'], $device), 'role' => 'pilot', 'user' => pilot_json($p)]);
}
