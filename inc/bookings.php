<?php
/* Booking rules: pricing, coupons, status changes, cancellation, notifications. */

/** Shown to customers wherever a pickup time is mentioned. */
const TIME_NOTE = 'Pickup time is approximate and may vary by about ±1 hour; your Pilot will call you before pickup.';

const STATUSES = [
    'requested'      => 'Requested',
    'confirmed'      => 'Confirmed by UniGo',
    'matched'        => 'Pilot assigned – pay now',
    'payment_review' => 'Payment being verified',
    'paid'           => 'Travel confirmed',
    'completed'      => 'Completed',
    'cancelled'      => 'Cancelled',
];
const TRIP_TYPES = ['shared' => 'Share', 'full' => 'Full cab', 'airport' => 'Share · Airport', 'tour' => 'Package'];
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
/* ---------------- Places & fares ---------------- */

/** Spelling variants customers type → the name used in Routes & fares. */
const PLACE_ALIASES = [
    'pondy' => 'Puducherry', 'pondicherry' => 'Puducherry', 'puducherry' => 'Puducherry',
    'trichy' => 'Tiruchirappalli', 'tiruchi' => 'Tiruchirappalli', 'tiruchirapalli' => 'Tiruchirappalli', 'tiruchirappalli' => 'Tiruchirappalli',
    'tanjore' => 'Thanjavur', 'mayavaram' => 'Mayiladuthurai', 'sirkali' => 'Sirkazhi', 'seerkazhi' => 'Sirkazhi',
    'tiruvarur' => 'Thiruvarur', 'thirukadaiyur' => 'Thirukkadaiyur', 'thirukkadaiyur' => 'Thirukkadaiyur',
    'parangipet' => 'Parangipettai', 'portonovo' => 'Parangipettai', 'kattumannarkudi' => 'Kattumannarkoil',
    'chennai airport' => 'Chennai Airport (MAA)', 'maa' => 'Chennai Airport (MAA)', 'chennai airport maa' => 'Chennai Airport (MAA)',
    'meenambakkam' => 'Chennai Airport (MAA)',
];
/** Comparable key for a place name: lower-case, no punctuation, aliases resolved. */
function place_key(string $s): string {
    $k = trim(preg_replace('/[^a-z0-9]+/', ' ', strtolower($s)));
    if (isset(PLACE_ALIASES[$k])) $k = strtolower(PLACE_ALIASES[$k]);
    return trim(preg_replace('/[^a-z0-9]+/', ' ', $k));
}
function active_routes(): array {
    static $all = null;
    return $all ??= rows('SELECT * FROM routes WHERE active = 1 ORDER BY id');
}
/** Route for two places in either direction (typing variants like Pondy / Trichy are understood). */
function route_fare(string $from, string $to): ?array {
    $a = place_key($from); $b = place_key($to);
    if ($a === '' || $b === '') return null;
    foreach (active_routes() as $r) {
        $x = place_key($r['from_place']); $y = place_key($r['to_place']);
        if (($x === $a && $y === $b) || ($x === $b && $y === $a)) return $r;
    }
    return null;
}

/* Promotion settings (Admin → Routes & fares). */
function promo_on(): bool { return setting('promo_no_commission', '1') === '1'; }
function end9_on(): bool { return setting('price_end9', '1') === '1'; }
/** Charm price: the nearest amount ending in 9 that is not higher (3000 → 2999, 3150 → 3149). */
function end9(int $n): int {
    if ($n < 10 || !end9_on()) return $n;
    return $n % 10 === 9 ? $n : $n - ($n % 10) - 1;
}
/** Regular per-seat fare = Pilot fare + commission (flat ₹ if set, otherwise %). */
function route_full_seat(array $r): int {
    if ($r['pilot_fare'] === null) return (int) $r['fare_per_seat'];
    $comm = $r['commission_amt'] !== null && $r['commission_amt'] !== ''
        ? (int) $r['commission_amt']
        : (int) round((int) $r['pilot_fare'] * (float) ($r['commission_pct'] ?? 0) / 100);
    return (int) $r['pilot_fare'] + $comm;
}
/**
 * Prices for a route & trip type: list = regular price, pay = what the customer pays now.
 * During the launch promotion the commission is waived (pay = Pilot fare) and prices end in 9.
 */
function route_price(?array $r, string $type): ?array {
    if (!$r) return null;
    if ($type === 'full') {
        // Full cab: only when you have entered a full-cab price for this route (no guessing).
        if (!$r['full_cab_fare']) return null;
        $regular = (int) $r['full_cab_fare'];
        $pay = end9($regular);
    } else {
        $regular = route_full_seat($r);
        $pay = end9(promo_on() && $r['pilot_fare'] !== null ? min((int) $r['pilot_fare'], $regular) : $regular);
    }
    $list = strike_price($regular);
    return ['list' => $list, 'pay' => $pay, 'saving' => max(0, $list - $pay)];
}
/** Crossed-out price: the regular fare rounded UP to the next ₹100 (₹3,150 → ₹3,200). */
function strike_price(int $regular): int { return (int) (ceil($regular / 100) * 100); }

/* ---------------- Per-km estimates (for places without a fixed route) ---------------- */

/** Airport locations (for distance estimates). */
const AIRPORT_COORDS = [
    'MAA' => [12.9941, 80.1709], 'TRZ' => [10.7654, 78.7097], 'PNY' => [11.9686, 79.8100],
    'IXM' => [9.8345, 78.0934], 'CJB' => [11.0300, 77.0434], 'BLR' => [13.1986, 77.7066],
];
/** Approximate road distance: straight line × 1.25 (no paid routing service needed). */
function road_km(float $lat1, float $lng1, float $lat2, float $lng2): int {
    $r = 6371; $dLat = deg2rad($lat2 - $lat1); $dLng = deg2rad($lng2 - $lng1);
    $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
    return (int) round(2 * $r * asin(min(1, sqrt($a))) * 1.25);
}
/** Per-km settings (Admin → Routes & fares). Empty = no estimate → "Enquire for price". */
function rate_settings(string $type): array {
    $k = $type === 'full' ? 'full' : 'share';
    $perKm = setting($k . '_per_km'); $min = setting($k . '_min_fare');
    return [$perKm === '' ? null : (float) $perKm, $min === '' ? 0 : (int) $min];
}
/** Estimated fare for a distance: max(minimum fare, ₹/km × km), shown as "may vary". */
function estimate_fare(string $type, ?int $km): ?array {
    if (!$km || $km < 1 || $type === 'tour') return null;
    [$perKm, $min] = rate_settings($type);
    if ($perKm === null || $perKm <= 0) return null;
    $pay = end9((int) max($min, round($perKm * $km)));
    return ['pay' => $pay, 'list' => $pay, 'saving' => 0, 'km' => $km, 'estimate' => true];
}
/** What the customer pays per unit (seat, or whole cab for full-cab trips). */
function route_unit_fare(?array $r, string $type): ?int {
    return ($p = route_price($r, $type)) ? $p['pay'] : null;
}
/** Lowest "~₹ per km" among airport routes, for the home-page rate card. */
function airport_rate_per_km(): ?float {
    $best = null;
    foreach (active_routes() as $r) {
        if (!$r['distance_km'] || !str_contains(strtolower($r['from_place'] . $r['to_place']), 'airport')) continue;
        $rate = route_price($r, 'shared')['pay'] / (int) $r['distance_km'];
        $best = $best === null ? $rate : min($best, $rate);
    }
    return $best === null ? null : floor($best * 10) / 10;   // e.g. 11.86 → 11.8
}
/** Towns with an airport fare (shown as chips — without prices). */
function airport_towns(): array {
    $t = [];
    foreach (active_routes() as $r) {
        foreach ([[$r['from_place'], $r['to_place']], [$r['to_place'], $r['from_place']]] as [$town, $other]) {
            if (str_contains(strtolower($other), 'airport') && !str_contains(strtolower($town), 'airport')) $t[$town] = $r['distance_km'] ?? 999;
        }
    }
    asort($t);
    return array_keys($t);
}

/** Standard airport fares (Chennai Airport MAA ⇄ town): [town, km, Pilot base fare, agent commission ₹]. */
const STANDARD_AIRPORT_FARES = [
    ['Puducherry', 150, 2500, 150], ['Cuddalore', 180, 3000, 150], ['Panruti', 180, 3000, 150], ['Kodipallam', 200, 3000, 150],
    ['Neyveli', 200, 3000, 150], ['Parangipettai', 205, 3000, 150], ['Vadalur', 210, 3000, 150], ['Bhuvanagiri', 215, 3000, 150],
    ['Chidambaram', 220, 3000, 150], ['Kollidam', 225, 3000, 150], ['Lalpet', 240, 3000, 150], ['Sirkazhi', 240, 3000, 150],
    ['Karuvi', 250, 3500, 200], ['Poompuhar', 260, 3500, 200], ['Akkur', 260, 3500, 200], ['Mayiladuthurai', 260, 3500, 200],
    ['Thirukkadaiyur', 265, 3500, 200], ['Kuthalam', 270, 3500, 200], ['Poraiyar', 275, 3500, 200], ['Aduthurai', 280, 3500, 200],
    ['Karaikal', 285, 3500, 200], ['Kumbakonam', 290, 3500, 200], ['Nachiyarkovil', 295, 3500, 200], ['Swamimalai', 295, 3500, 200],
    ['Papanasam', 305, 4000, 200], ['Thiruvarur', 310, 4000, 200], ['Ayyampettai', 310, 4500, 250], ['Mannargudi', 320, 4000, 200],
    ['Tiruchirappalli', 325, 5500, 300], ['Thanjavur', 330, 4500, 250],
];
/** Add or update the standard airport fares (existing routes with the same towns are updated). Returns [added, updated]. */
function load_standard_fares(): array {
    $added = $updated = 0;
    $airport = 'Chennai Airport (MAA)';
    foreach (STANDARD_AIRPORT_FARES as [$town, $km, $base, $comm]) {
        $data = ['pilot_fare' => $base, 'commission_amt' => $comm, 'commission_pct' => null, 'fare_per_seat' => $base + $comm,
                 'distance_km' => $km, 'duration' => '~' . (round($km / 50 * 2) / 2) . ' hrs', 'active' => 1];
        $r = route_fare($town, $airport);
        if ($r) { update('routes', (int) $r['id'], $data); $updated++; }
        else { insert('routes', $data + ['from_place' => $town, 'to_place' => $airport, 'full_cab_fare' => null, 'featured' => 0]); $added++; }
    }
    return [$added, $updated];
}

/** Customer price = Pilot fare + commission %, rounded up to the next ₹10. */
function price_with_commission(int $pilotFare, float $pct): int {
    return (int) (ceil(round($pilotFare * (1 + $pct / 100), 2) / 10) * 10);
}
/** Default customer price for a Pilot's own price: promotion → Pilot price (ending in 9), otherwise + commission %. */
function customer_price_for(int $pilotFare, ?float $pct = null): int {
    return promo_on() ? end9($pilotFare) : end9(price_with_commission($pilotFare, $pct ?? (float) cfg('default_commission', 10)));
}
/** Pilot's share for a route and trip type (full cab = per-seat × seats per cab). */
function route_pilot_fare(?array $r, string $type): ?int {
    if (!$r || $r['pilot_fare'] === null || $type === 'full') return null;   // full cab: set the Pilot fare when confirming
    return (int) $r['pilot_fare'];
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
/** Read-only live-tracking link that the passenger can open any time or share with family (no login, no personal data). */
function track_key(array $b): string { return substr(hash_hmac('sha256', 'track|' . $b['ref'] . '|' . $b['token'], (string) cfg('app_secret')), 0, 24); }
function track_link(array $b): string { return url('track.php?ref=' . $b['ref'] . '&k=' . track_key($b)); }
function booking_by_track(string $ref, string $key): ?array {
    $b = row('SELECT * FROM bookings WHERE ref = ?', [strtoupper($ref)]);
    return $b && $key !== '' && hash_equals(track_key($b), $key) ? $b : null;
}
function ticket_link(array $b): string { return url('ticket.php?ref=' . $b['ref'] . '&t=' . $b['token']); }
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
    $offer = min((int) $b['offer_discount'], max(0, (int) $sub - $discount));
    update('bookings', $id, ['discount' => $discount, 'total_amount' => $sub === null ? null : max(0, $sub - $discount - $offer), 'updated_at' => now()]);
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
    if ($b['trip_type'] !== 'airport' || !$b['flight_date'] || !$b['flight_time']) return '';
    $what = $b['airport_dir'] === 'pickup' ? 'arrives' : 'departs';
    return 'Flight' . ($b['flight_no'] ? ' ' . $b['flight_no'] : '') . ' ' . $what . ' ' . date('d M', strtotime($b['flight_date'])) . ' ' . date('g:i A', strtotime($b['flight_time']));
}
function booking_rows(array $b, ?array $c = null, ?array $p = null): array {
    $c ??= row('SELECT * FROM customers WHERE id = ?', [$b['customer_id']]);
    if (!$p && $b['pilot_id']) $p = row('SELECT * FROM pilots WHERE id = ?', [$b['pilot_id']]);
    $r = [
        'Booking' => $b['ref'] . ' — ' . status_label($b['status']),
        'Trip' => TRIP_TYPES[$b['trip_type']] . ': ' . trip_line($b),
        'Pickup address' => $b['pickup_address'] . ($b['pickup_lat'] ? "\n" . gmaps_link($b['pickup_lat'], $b['pickup_lng']) : ''),
    ];
    if ($b['drop_address'] || $b['drop_lat']) $r['Drop address'] = $b['drop_address'] . ($b['drop_lat'] ? "\n" . gmaps_link($b['drop_lat'], $b['drop_lng']) : '');
    if ($fl = flight_line($b)) $r['Flight'] = $fl;
    if ($b['utt_ref']) $r['UTT flight booking'] = $b['utt_ref'];
    $r['Fare'] = $b['total_amount'] === null
        ? ($b['fare_mode'] === 'request' ? 'Enquire for price — please call the customer' : 'To be confirmed')
        : money($b['total_amount']) . ($b['discount'] ? ' (after ' . money($b['discount']) . ' coupon ' . $b['coupon_code'] . ')' : '')
          . ($b['extra_per_seat'] ? ' — includes customer extra ₹' . $b['extra_per_seat'] . ' ' . unit_label($b) : '')
          . ($b['offer_discount'] ? ' — special offer −' . money($b['offer_discount']) : '')
          . ($b['fare_mode'] === 'estimate' ? ' — ESTIMATE from map (~' . $b['est_km'] . ' km), may vary' : '')
          . ($b['list_fare'] && $b['list_fare'] > $b['fare_per_seat'] ? ' (regular ' . money($b['list_fare']) . ' ' . unit_label($b) . ', promotion ' . money($b['fare_per_seat']) . ')' : '');
    if ($b['notes']) $r['Customer note'] = $b['notes'];
    $r['Customer'] = $c['name'] . ' — ' . show_phone($c['phone']) . ($c['email'] ? ' — ' . $c['email'] : '');
    if ($p) $r['Pilot'] = implode(' — ', array_filter([$p['name'], show_phone($p['phone']), trim($p['vehicle_type'] . ' ' . $p['vehicle_model'] . ' ' . $p['vehicle_no'])]));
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
        . ". Our team will call you shortly to confirm. " . TIME_NOTE . "\nTrack: " . booking_link($b), 'Booking received');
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
        . ".\nPickup: {$b['pickup_address']}" . ($b['pickup_lat'] ? ' (map: ' . gmaps_link($b['pickup_lat'], $b['pickup_lng'], true) . ')' : '')
        . ($b['drop_address'] ? ".\nDrop: {$b['drop_address']}" . ($b['drop_lat'] ? ' (map: ' . gmaps_link($b['drop_lat'], $b['drop_lng'], true) . ')' : '') : '')
        . ".\nTrip is confirmed once the customer pays. Pilot app: " . url('pilot/'), $b['ref']);
    notify_customer($b, "Your Pilot for {$b['ref']}: {$p['name']}, " . show_phone($p['phone']) . ", {$p['vehicle_type']} {$p['vehicle_no']}.\n"
        . ($b['total_amount'] !== null ? 'Please pay ' . money($b['total_amount']) . ' to confirm your travel: ' : 'We will send your fare shortly. Your booking: ')
        . booking_link($b), $b['total_amount'] !== null ? 'Pilot assigned — please pay' : 'Pilot assigned');
    owner_email($b, 'Pilot matched — waiting for payment', 'The booking has been matched with a Pilot. Customer and Pilot details are below.');
}
function notify_payment_review(array $b): void {
    notify_whatsapp((int) $b['id'], (string) cfg('owner.phone'), 'owner',
        "UPI payment to verify for {$b['ref']}: " . money($b['total_amount']) . ", UTR {$b['payment_ref']}. " . admin_link($b), $b['ref']);
    owner_email($b, 'UPI payment to verify', 'The customer submitted a UPI transaction ID. Check your bank/UPI app and mark the booking as paid.');
}
function notify_paid(array $b): void {
    $p = pilot_of($b); $c = customer_of($b);
    $text = "Payment received. Your UniGo travel {$b['ref']} is CONFIRMED: " . trip_line($b) . ". Pilot {$p['name']} (" . show_phone($p['phone']) . ") will pick you up. " . TIME_NOTE
        . "\nE-ticket: " . ticket_link($b) . "\nLive tracking (share with family): " . track_link($b)
        . "\nRules: no alcohol, drugs or violence — the Pilot may de-board such passengers without refund. Happy journey!";
    notify_whatsapp((int) $b['id'], $c['phone'], 'customer', $text, $b['ref']);
    if ($c['email']) {
        $rules = '<ol style="margin:6px 0 0 18px;padding:0">' . implode('', array_map(fn($r) => '<li>' . e($r) . '</li>', PASSENGER_RULES)) . '</ol>';
        notify_email((int) $b['id'], $c['email'], 'customer', "UniGo: Travel confirmed — e-ticket ({$b['ref']})", email_layout('Travel confirmed — your e-ticket',
            '<p>' . nl2br(e("Hi {$c['name']}, your payment is received and your trip is confirmed. Your e-ticket (PDF) is attached.")) . '</p>' . email_table(booking_rows($b))
            . '<div style="background:#FFF7E6;border:1px solid #D4A23A;border-radius:10px;padding:12px;margin-top:14px"><b>Passenger rules</b>' . $rules . '</div>'
            . '<p style="margin-top:14px"><a href="' . e(track_link($b)) . '">🚖 Live tracking</a> · <a href="' . e(booking_link($b)) . '">View booking</a> · <a href="' . e(ticket_link($b)) . '">Download e-ticket</a></p>'),
            ['UniGo-ticket-' . $b['ref'] . '.pdf' => ticket_pdf($b)]);
    }
    notify_whatsapp((int) $b['id'], $p['phone'], 'pilot', "Payment received for {$b['ref']}. Trip confirmed: " . trip_line($b) . ". Customer {$c['name']} " . show_phone($c['phone']) . '.', $b['ref']);
    owner_email($b, 'Payment received — travel confirmed', 'Payment is complete. The trip is confirmed for the customer and the Pilot.');
}
/** Called when a Pilot starts sharing live location: sends each passenger of today's trips the tracking link once. */
function notify_tracking_started(int $pilotId): void {
    $rows = rows("SELECT * FROM bookings WHERE pilot_id = ? AND status = 'paid' AND tracking_notified = 0 AND travel_date BETWEEN ? AND ?",
        [$pilotId, date('Y-m-d', strtotime('-1 day')), date('Y-m-d', strtotime('+1 day'))]);
    foreach ($rows as $b) {
        if (abs(strtotime($b['travel_date'] . ' ' . $b['travel_time']) - time()) > 12 * 3600) continue;
        update('bookings', (int) $b['id'], ['tracking_notified' => 1]);
        notify_customer($b, "Your UniGo Pilot for {$b['ref']} has started the trip. Track the car live (you can share this link with family): " . track_link($b), 'Your Pilot is on the way');
    }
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
    'Neyveli', 'Cuddalore', 'Panruti', 'Kodipallam', 'Parangipettai', 'Vadalur', 'Kollidam', 'Sirkazhi', 'Karuvi', 'Poompuhar',
    'Akkur', 'Mayiladuthurai', 'Thirukkadaiyur', 'Kuthalam', 'Poraiyar', 'Aduthurai', 'Karaikal', 'Kumbakonam', 'Nachiyarkovil',
    'Swamimalai', 'Papanasam', 'Thiruvarur', 'Ayyampettai', 'Mannargudi', 'Thanjavur', 'Tiruchirappalli', 'Puducherry',
    'Chennai', 'Kumaratchi', 'Velankanni', 'Nagore', 'Madurai', 'Coimbatore', 'Bengaluru', 'Tirupati'];
/** Starting packages (added once; edit prices & texts in Admin → Packages). Prices are left empty on purpose. */
const DEFAULT_PACKAGES = [
    ['Chidambaram Temple Circuit', 'Nataraja Temple, Thillai Kali and Vaitheeswaran Koil.', '1 day', '🛕'],
    ['Pichavaram Mangroves', 'Boat ride through the mangrove forest and a beach evening.', 'Half day', '🛶'],
    ['Pondicherry Getaway', 'French Town, beaches and Auroville.', '1–2 days', '🏖️'],
    ['Navagraha Temples', 'All nine Navagraha shrines around Kumbakonam.', '2 days', '🪔'],
    ['Velankanni & Nagore', 'Velankanni Basilica and Nagore Dargah.', '1 day', '🕌'],
    ['Kodaikanal / Ooty Hills', 'Cool hills, lakes and viewpoints.', '3 days', '⛰️'],
];
function packages_list(): array {
    try { return rows('SELECT * FROM packages WHERE active = 1 ORDER BY sort, id'); } catch (Throwable $e) { return []; }
}
function package_by_name(string $name): ?array {
    foreach (packages_list() as $p) if (strcasecmp($p['name'], trim($name)) === 0) return $p;
    return null;
}
/** Package price for the booking (per person). Null = "Enquire for price". */
function package_price(?array $p): ?array {
    if (!$p || $p['price'] === null || $p['price'] === '') return null;
    $pay = end9((int) $p['price']);
    $list = strike_price((int) $p['price']);
    return ['pay' => $pay, 'list' => $list, 'saving' => max(0, $list - $pay)];
}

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

/**
 * The price for a trip, worked out the same way for the page and the server:
 *  1) a fixed route fare (or package price),
 *  2) otherwise an estimate from the map distance × your ₹/km (minimum fare applies) — "may vary",
 *  3) otherwise null → "Enquire for price" (the owner calls the customer).
 * $pts = [pickup lat, pickup lng, drop lat, drop lng] (any may be null); $airport = airport code for airport trips.
 */
function trip_price(string $type, string $from, string $to, string $pkg = '', array $pts = [], ?string $airport = null): array {
    if ($type === 'tour') {
        $p = package_price(package_by_name($pkg));
        return $p ? $p + ['mode' => 'fixed', 'km' => null] : ['mode' => 'request', 'km' => null];
    }
    $route = route_fare($from, $to);
    if ($p = route_price($route, $type)) return $p + ['mode' => 'fixed', 'km' => $route['distance_km'] ? (int) $route['distance_km'] : null, 'route' => $route];
    [$aLat, $aLng, $bLat, $bLng] = array_pad(array_map(fn($x) => is_numeric($x) ? (float) $x : null, $pts), 4, null);
    $km = null;
    if ($type === 'airport' && $airport && isset(AIRPORT_COORDS[$airport]) && $aLat !== null) {
        $km = road_km($aLat, $aLng, AIRPORT_COORDS[$airport][0], AIRPORT_COORDS[$airport][1]);
    } elseif ($aLat !== null && $bLat !== null) {
        $km = road_km($aLat, $aLng, $bLat, $bLng);
    }
    if ($e = estimate_fare($type, $km)) return $e + ['mode' => 'estimate'];
    return ['mode' => 'request', 'km' => $km];
}
