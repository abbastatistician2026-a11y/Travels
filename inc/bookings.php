<?php
/* Booking rules: pricing, coupons, status changes, cancellation, notifications. */

const STATUSES = [
    'requested'      => 'Requested',
    'confirmed'      => 'Confirmed by UniGo',
    'matched'        => 'Pilot assigned – pay now',
    'payment_review' => 'Payment being verified',
    'paid'           => 'Travel confirmed',
    'completed'      => 'Completed',
    'cancelled'      => 'Cancelled',
];
const TRIP_TYPES = ['shared' => 'Shared seat', 'full' => 'Full cab', 'airport' => 'Airport', 'tour' => 'Tour package'];
const COMPLAINTS = [
    '' => 'No complaint', 'pilot_behaviour' => 'Pilot behaviour', 'rash_driving' => 'Rash driving',
    'late' => 'Late pickup / delay', 'car_condition' => 'Car condition / AC', 'cleanliness' => 'Cleanliness',
    'overcharge' => 'Asked for extra money', 'other' => 'Other',
];

function status_label(string $s): string { return STATUSES[$s] ?? $s; }
function status_badge(string $s): string {
    $cls = ['paid' => 'green', 'completed' => 'green', 'cancelled' => 'red', 'matched' => 'blue', 'payment_review' => 'blue'][$s] ?? '';
    return '<span class="badge ' . $cls . '" data-i18n="st.' . e($s) . '">' . e(status_label($s)) . '</span>';
}

function airport_place(string $code): string {
    $label = cfg("airports.$code", $code);
    return preg_replace('/\s*\(/', ' Airport (', $label, 1);
}

/** Fixed fare for a route in either direction, or null when it must be requested. */
function route_fare(string $from, string $to): ?array {
    return row('SELECT * FROM routes WHERE active = 1 AND ((LOWER(from_place) = LOWER(?) AND LOWER(to_place) = LOWER(?)) OR (LOWER(from_place) = LOWER(?) AND LOWER(to_place) = LOWER(?))) LIMIT 1',
        [trim($from), trim($to), trim($to), trim($from)]);
}
/** Unit price for a trip type from a route row. Full cab = whole car. */
function route_unit_fare(?array $r, string $type): ?int {
    if (!$r) return null;
    if ($type === 'full') return (int) ($r['full_cab_fare'] ?: $r['fare_per_seat'] * (int) cfg('seats_per_cab', 4));
    return (int) $r['fare_per_seat'];
}
/** Customer price = Pilot fare + commission %, rounded up to the next ₹10. */
function price_with_commission(int $pilotFare, float $pct): int {
    return (int) (ceil(round($pilotFare * (1 + $pct / 100), 2) / 10) * 10);
}
/** Pilot's share for a route and trip type (full cab = per-seat × seats per cab). */
function route_pilot_fare(?array $r, string $type): ?int {
    if (!$r || $r['pilot_fare'] === null) return null;
    return $type === 'full' ? (int) $r['pilot_fare'] * (int) cfg('seats_per_cab', 4) : (int) $r['pilot_fare'];
}
/** UniGo's profit on a booking: what the customer pays minus what the Pilot gets. */
function booking_profit(array $b): ?int {
    if ($b['total_amount'] === null || $b['pilot_fare'] === null) return null;
    return (int) $b['total_amount'] - (int) $b['pilot_fare'] * units($b);
}
function units(array $b): int { return $b['trip_type'] === 'full' ? 1 : max(1, (int) $b['seats']); }
function unit_label(array $b): string { return $b['trip_type'] === 'full' ? 'for the cab' : 'per seat'; }

function subtotal(array $b): ?int {
    if ($b['fare_per_seat'] === null || $b['fare_per_seat'] === '') return null;
    return ((int) $b['fare_per_seat'] + (int) $b['extra_per_seat']) * units($b);
}

/* ---------------- Coupons ---------------- */

/** @return array [couponRow|null, errorMessage] */
function coupon_find(string $code, string $phone): array {
    $code = strtoupper(trim($code));
    if ($code === '') return [null, ''];
    $c = row('SELECT * FROM coupons WHERE code = ? AND active = 1', [$code]);
    if (!$c) return [null, 'Coupon code not found'];
    if ($c['expires_at'] && $c['expires_at'] < now()) return [null, 'This coupon has expired'];
    if ($c['uses_left'] !== null && (int) $c['uses_left'] <= 0) return [null, 'This coupon has already been used'];
    if ($c['phone'] && $c['phone'] !== $phone) return [null, 'This coupon belongs to a different mobile number'];
    return [$c, ''];
}
function coupon_discount(array $c, int $subtotal): int {
    if ($subtotal < (int) $c['min_amount']) return 0;
    $d = $c['kind'] === 'percent' ? intdiv($subtotal * (int) $c['value'], 100) : (int) $c['value'];
    if ($c['max_discount']) $d = min($d, (int) $c['max_discount']);
    return max(0, min($d, $subtotal));
}
function coupon_describe(array $c): string {
    $s = $c['kind'] === 'percent' ? $c['value'] . '% off' : '₹' . $c['value'] . ' off';
    if ($c['kind'] === 'percent' && $c['max_discount']) $s .= ' (up to ₹' . $c['max_discount'] . ')';
    return $s;
}
function coupon_use(string $code, int $delta): void {
    q('UPDATE coupons SET uses_left = uses_left + ? WHERE code = ? AND uses_left IS NOT NULL', [$delta, $code]);
}
function coupon_create(array $data): array {
    do { $code = ($data['prefix'] ?? 'UG') . rand_code(6); } while (val('SELECT 1 FROM coupons WHERE code = ?', [$code]));
    unset($data['prefix']);
    insert('coupons', array_merge(['code' => $code, 'created_at' => now(), 'active' => 1, 'min_amount' => 0], $data));
    return row('SELECT * FROM coupons WHERE code = ?', [$code]);
}
function issue_utt_coupon(string $phone, string $uttRef): array {
    return coupon_create([
        'prefix' => 'UTT', 'kind' => cfg('utt_coupon.kind', 'percent'), 'value' => (int) cfg('utt_coupon.value', 10),
        'max_discount' => cfg('utt_coupon.max_discount'), 'uses_left' => 1, 'phone' => $phone, 'source' => 'utt_flight',
        'note' => 'UTT flight ' . $uttRef, 'expires_at' => date('Y-m-d 23:59:59', strtotime('+' . (int) cfg('utt_coupon.valid_days', 60) . ' days')),
    ]);
}
/** Random "thank you" coupon for the next ride, during the launch period only. */
function issue_reward_coupon(array $b, array $customer): ?array {
    $until = (string) cfg('promo.ride_reward_until', '');
    if ($until === '' || date('Y-m-d') > $until) return null;
    $offers = [['percent', 5, 100], ['percent', 10, 150], ['flat', 50, null], ['flat', 75, null], ['flat', 100, null]];
    [$kind, $value, $max] = $offers[random_int(0, count($offers) - 1)];
    return coupon_create([
        'kind' => $kind, 'value' => $value, 'max_discount' => $max, 'min_amount' => 300, 'uses_left' => 1,
        'phone' => $customer['phone'], 'source' => 'ride_reward', 'note' => 'Reward for ' . $b['ref'],
        'expires_at' => date('Y-m-d 23:59:59', strtotime('+30 days')),
    ]);
}

/* ---------------- Booking records ---------------- */

function booking_by_ref(string $ref, string $token): ?array {
    $b = row('SELECT * FROM bookings WHERE ref = ?', [strtoupper($ref)]);
    return $b && hash_equals($b['token'], $token) ? $b : null;
}
function booking_get(int $id): ?array { return row('SELECT * FROM bookings WHERE id = ?', [$id]); }
function booking_link(array $b): string { return url('booking.php?ref=' . $b['ref'] . '&t=' . $b['token']); }
function feedback_link(array $b): string { return url('feedback.php?ref=' . $b['ref'] . '&t=' . $b['token']); }
function admin_link(array $b): string { return url('admin/booking.php?id=' . $b['id']); }
function pickup_ts(array $b): int { return strtotime($b['travel_date'] . ' ' . $b['travel_time']); }

/** Recompute discount + total from fare, extra, seats and coupon. */
function booking_recalc(int $id): array {
    $b = booking_get($id);
    $sub = subtotal($b);
    $discount = 0;
    if ($sub !== null && $b['coupon_code']) {
        $c = row('SELECT * FROM coupons WHERE code = ?', [$b['coupon_code']]);
        if ($c) $discount = coupon_discount($c, $sub);
    }
    update('bookings', $id, ['discount' => $discount, 'total_amount' => $sub === null ? null : $sub - $discount, 'updated_at' => now()]);
    return booking_get($id);
}

function booking_log(int $id, string $status, string $note = '', string $actor = ''): void {
    insert('booking_events', ['booking_id' => $id, 'status' => $status, 'note' => mb_substr($note, 0, 250), 'actor' => $actor, 'created_at' => now()]);
}
function booking_set_status(array $b, string $status, array $extra = [], string $note = '', string $actor = ''): array {
    update('bookings', (int) $b['id'], array_merge(['status' => $status, 'updated_at' => now()], $extra));
    booking_log((int) $b['id'], $status, $note, $actor);
    return booking_get((int) $b['id']);
}

/** Refund rule: % depends on hours left before pickup (see config 'cancellation'). */
function refund_policy(array $b): array {
    $hours = (pickup_ts($b) - time()) / 3600;
    $pct = 0;
    foreach (cfg('cancellation', [[48, 100], [0, 0]]) as [$h, $p]) {
        if ($hours >= $h) { $pct = (int) $p; break; }
    }
    $paid = in_array($b['status'], ['paid', 'payment_review'], true) ? (int) $b['total_amount'] : 0;
    return ['hours' => $hours, 'percent' => $pct, 'paid' => $paid, 'amount' => intdiv($paid * $pct, 100)];
}
function can_cancel(array $b): bool {
    return !in_array($b['status'], ['completed', 'cancelled'], true);
}
function can_edit_seats(array $b): bool {
    return in_array($b['status'], ['requested', 'confirmed'], true) && $b['trip_type'] !== 'full';
}

function booking_cancel(array $b, string $by, string $reason, ?int $overridePct = null): array {
    $pol = refund_policy($b);
    $pct = $overridePct ?? $pol['percent'];
    $amount = intdiv($pol['paid'] * $pct, 100);
    $b = booking_set_status($b, 'cancelled', [
        'cancelled_at' => now(), 'cancelled_by' => $by, 'cancel_reason' => mb_substr($reason, 0, 250),
        'refund_percent' => $pct, 'refund_amount' => $amount,
        'refund_status' => $amount > 0 ? 'pending' : ($pol['paid'] > 0 ? 'none' : null),
    ], "Cancelled by $by. Refund $pct% (" . money($amount) . ')', $by);
    if ($b['coupon_code']) coupon_use($b['coupon_code'], +1);
    if ($b['ride_id']) q('UPDATE rides SET seats_left = seats_left + ? WHERE id = ?', [(int) $b['seats'], $b['ride_id']]);
    if ($amount > 0 && $b['payment_method'] === 'razorpay') payment_refund($b);
    notify_cancelled(booking_get((int) $b['id']));
    return booking_get((int) $b['id']);
}

/* ---------------- Messages ---------------- */

function trip_line(array $b): string {
    $s = $b['from_place'] . ' → ' . $b['to_place'] . ', ' . date('D d M Y', strtotime($b['travel_date'])) . ' ' . date('g:i A', strtotime($b['travel_time']));
    if ($b['trip_type'] === 'full') return $s . ' (full cab)';
    return $s . ', ' . $b['seats'] . ' seat' . ($b['seats'] > 1 ? 's' : '');
}
function flight_line(array $b): string {
    if ($b['trip_type'] !== 'airport' || !$b['flight_no']) return '';
    $what = $b['airport_dir'] === 'pickup' ? 'arrives' : 'departs';
    return 'Flight ' . $b['flight_no'] . ' ' . $what . ' ' . date('d M', strtotime($b['flight_date'])) . ' ' . date('g:i A', strtotime($b['flight_time']));
}
function booking_rows(array $b, ?array $c = null, ?array $p = null): array {
    $c ??= row('SELECT * FROM customers WHERE id = ?', [$b['customer_id']]);
    if (!$p && $b['pilot_id']) $p = row('SELECT * FROM pilots WHERE id = ?', [$b['pilot_id']]);
    $r = [
        'Booking' => $b['ref'] . ' — ' . status_label($b['status']),
        'Trip' => TRIP_TYPES[$b['trip_type']] . ': ' . trip_line($b),
        'Pickup address' => $b['pickup_address'],
    ];
    if ($fl = flight_line($b)) $r['Flight'] = $fl;
    if ($b['utt_ref']) $r['UTT flight booking'] = $b['utt_ref'];
    $r['Fare'] = $b['total_amount'] === null
        ? ($b['fare_mode'] === 'request' ? 'Price requested' : 'To be confirmed')
        : money($b['total_amount']) . ($b['discount'] ? ' (after ' . money($b['discount']) . ' coupon ' . $b['coupon_code'] . ')' : '')
          . ($b['extra_per_seat'] ? ' — includes customer extra ₹' . $b['extra_per_seat'] . ' ' . unit_label($b) : '');
    if ($b['notes']) $r['Customer note'] = $b['notes'];
    $r['Customer'] = $c['name'] . ' — ' . show_phone($c['phone']) . ($c['email'] ? ' — ' . $c['email'] : '');
    if ($p) $r['Pilot'] = $p['name'] . ' — ' . show_phone($p['phone']) . ' — ' . $p['vehicle_type'] . ' ' . $p['vehicle_no'];
    return $r;
}
function owner_email(array $b, string $subject, string $intro): void {
    $html = email_layout($subject, '<p>' . e($intro) . '</p>' . email_table(booking_rows($b))
        . '<p style="margin-top:16px"><a href="' . e(admin_link($b)) . '" style="background:#D4A23A;color:#0A1128;padding:10px 18px;border-radius:999px;text-decoration:none;font-weight:bold">Open in admin</a></p>');
    notify_email((int) $b['id'], (string) cfg('owner.email'), 'owner', "[UniGo] $subject — {$b['ref']}", $html);
}
function customer_of(array $b): array { return row('SELECT * FROM customers WHERE id = ?', [$b['customer_id']]); }
function pilot_of(array $b): ?array { return $b['pilot_id'] ? row('SELECT * FROM pilots WHERE id = ?', [$b['pilot_id']]) : null; }

function notify_customer(array $b, string $text, string $subject = ''): void {
    $c = customer_of($b);
    notify_whatsapp((int) $b['id'], $c['phone'], 'customer', $text, $b['ref']);
    if ($c['email'] && $subject) {
        notify_email((int) $b['id'], $c['email'], 'customer', "UniGo: $subject ({$b['ref']})",
            email_layout($subject, '<p>' . nl2br(e($text)) . '</p><p><a href="' . e(booking_link($b)) . '">View your booking</a></p>'));
    }
}

function notify_new_booking(array $b): void {
    $c = customer_of($b);
    notify_customer($b, "Hi {$c['name']}, we received your UniGo booking {$b['ref']}: " . trip_line($b)
        . ". Our team will call you shortly to confirm.\nTrack: " . booking_link($b), 'Booking received');
    notify_whatsapp((int) $b['id'], (string) cfg('owner.phone'), 'owner',
        "New UniGo booking {$b['ref']}: " . trip_line($b) . ". Call {$c['name']} on " . show_phone($c['phone']) . ' to confirm. ' . admin_link($b), $b['ref']);
    owner_email($b, 'New booking — call the customer to confirm', 'A new booking was placed. Please call the customer to confirm.');
}
function notify_confirmed(array $b): void {
    notify_customer($b, "Your UniGo booking {$b['ref']} is confirmed" . ($b['total_amount'] !== null ? ' at ' . money($b['total_amount']) : '')
        . ". We are now matching a Pilot for you. You'll get the Pilot details and payment link soon.\n" . booking_link($b), 'Booking confirmed');
}
function notify_matched(array $b): void {
    $c = customer_of($b); $p = pilot_of($b);
    $fl = flight_line($b);
    notify_whatsapp((int) $b['id'], $p['phone'], 'pilot',
        "UniGo trip {$b['ref']}: " . trip_line($b) . ($fl ? ". $fl" : '') . ".\nCustomer: {$c['name']}, " . show_phone($c['phone'])
        . ".\nPickup: {$b['pickup_address']}.\nTrip is confirmed once the customer pays. Pilot app: " . url('pilot/'), $b['ref']);
    notify_customer($b, "Your Pilot for {$b['ref']}: {$p['name']}, " . show_phone($p['phone']) . ", {$p['vehicle_type']} {$p['vehicle_no']}.\nPlease pay "
        . money($b['total_amount']) . " to confirm your travel: " . booking_link($b), 'Pilot assigned — please pay');
    owner_email($b, 'Pilot matched — waiting for payment', 'The booking has been matched with a Pilot. Customer and Pilot details are below.');
}
function notify_payment_review(array $b): void {
    notify_whatsapp((int) $b['id'], (string) cfg('owner.phone'), 'owner',
        "UPI payment to verify for {$b['ref']}: " . money($b['total_amount']) . ", UTR {$b['payment_ref']}. " . admin_link($b), $b['ref']);
    owner_email($b, 'UPI payment to verify', 'The customer submitted a UPI transaction ID. Check your bank/UPI app and mark the booking as paid.');
}
function notify_paid(array $b): void {
    $p = pilot_of($b); $c = customer_of($b);
    notify_customer($b, "Payment received. Your UniGo travel {$b['ref']} is CONFIRMED: " . trip_line($b) . ". Pilot {$p['name']} (" . show_phone($p['phone']) . ") will pick you up. Happy journey!", 'Travel confirmed');
    notify_whatsapp((int) $b['id'], $p['phone'], 'pilot', "Payment received for {$b['ref']}. Trip confirmed: " . trip_line($b) . ". Customer {$c['name']} " . show_phone($c['phone']) . '.', $b['ref']);
    owner_email($b, 'Payment received — travel confirmed', 'Payment is complete. The trip is confirmed for the customer and the Pilot.');
}
function notify_completed(array $b, ?array $coupon): void {
    $text = "Thank you for riding with UniGo! Please rate your Pilot and car, or tell us about any problem: " . feedback_link($b);
    if ($coupon) $text .= "\nGift for your next ride: use code {$coupon['code']} for " . coupon_describe($coupon) . ' (valid 30 days).';
    notify_customer($b, $text, 'How was your ride?');
}
function notify_cancelled(array $b): void {
    $refund = $b['refund_amount'] ? 'Refund of ' . money($b['refund_amount']) . ' (' . $b['refund_percent'] . '%) will be processed in 5–7 working days.'
        : ((int) $b['refund_percent'] === 0 && $b['paid_at'] ? 'As per our cancellation policy, this cancellation is not eligible for a refund.' : '');
    notify_customer($b, "Your UniGo booking {$b['ref']} (" . trip_line($b) . ") has been cancelled. $refund", 'Booking cancelled');
    if ($p = pilot_of($b)) notify_whatsapp((int) $b['id'], $p['phone'], 'pilot', "UniGo trip {$b['ref']} (" . trip_line($b) . ') has been CANCELLED.', $b['ref']);
    owner_email($b, 'Booking cancelled by ' . $b['cancelled_by'], "Reason: {$b['cancel_reason']}. $refund");
}

/* Suggestions for the From / To boxes. Customers can still type any place. */
const PLACES = ['Lalpet', 'Chidambaram', 'Kattumannarkoil', 'Sethiathope', 'Bhuvanagiri', 'Srimushnam', 'Vriddhachalam',
    'Neyveli', 'Cuddalore', 'Kumaratchi', 'Chennai', 'Puducherry', 'Tiruchirappalli', 'Kumbakonam', 'Mayiladuthurai',
    'Thanjavur', 'Velankanni', 'Nagore', 'Madurai', 'Coimbatore', 'Bengaluru', 'Tirupati'];
const PACKAGES = [
    'Chidambaram Temple Circuit', 'Pichavaram Mangroves', 'Pondicherry Getaway',
    'Navagraha Temples', 'Velankanni & Nagore', 'Kodaikanal / Ooty Hills',
];

function places_datalist(): string {
    $h = '<datalist id="places">';
    foreach (PLACES as $p) $h .= '<option value="' . e($p) . '">';
    return $h . '</datalist>';
}
function airport_options(?string $sel = null): string {
    $h = '';
    foreach (cfg('airports', []) as $code => $label) {
        $h .= '<option value="' . e($code) . '" data-place="' . e(airport_place($code)) . '"' . ($sel === $code ? ' selected' : '') . '>' . e($label) . '</option>';
    }
    return $h;
}

/** Finish a ride: status → completed, random reward coupon (launch period), feedback link to customer. */
function booking_complete(array $b, string $actor): array {
    if ($b['status'] !== 'paid') return $b;
    $coupon = issue_reward_coupon($b, customer_of($b));
    $b = booking_set_status($b, 'completed', ['completed_at' => now(), 'reward_coupon' => $coupon['code'] ?? null], 'Ride completed', $actor);
    notify_completed($b, $coupon);
    return $b;
}

function pilot_rating(int $pilotId): ?float {
    $v = val('SELECT AVG(pilot_rating) FROM feedback WHERE pilot_id = ?', [$pilotId]);
    return $v === null ? null : round((float) $v, 1);
}

/* ---------------- Pilot rides (trips offered by Pilots) ---------------- */
const RIDE_STATUSES = ['pending' => 'Waiting for approval', 'published' => 'Live on website', 'rejected' => 'Not approved', 'closed' => 'Closed'];

function ride_get(int $id): ?array { return row('SELECT * FROM rides WHERE id = ?', [$id]); }
/** A ride customers can book right now. */
function ride_bookable(int $id): ?array {
    $r = row("SELECT r.*, p.name AS pilot_name, p.vehicle_type FROM rides r JOIN pilots p ON p.id = r.pilot_id
        WHERE r.id = ? AND r.status = 'published' AND r.seats_left > 0 AND r.ride_date >= ? AND p.status = 'approved'", [$id, date('Y-m-d')]);
    return $r;
}
function rides_published(int $limit = 9): array {
    return rows("SELECT r.*, p.name AS pilot_name, p.vehicle_type FROM rides r JOIN pilots p ON p.id = r.pilot_id
        WHERE r.status = 'published' AND r.seats_left > 0 AND r.ride_date >= ? AND p.status = 'approved'
        ORDER BY r.ride_date, r.ride_time LIMIT $limit", [date('Y-m-d')]);
}
