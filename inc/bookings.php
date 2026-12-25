<?php
/* Booking rules: pricing, coupons, status changes, cancellation, notifications. */

/** Shown to customers wherever a pickup time is mentioned. */
const TIME_NOTE = 'This is a share taxi: pickup and drop times may vary from the plan (mostly EARLIER), so please be ready early. The Pilot calls before pickup and waits at most 10 minutes at the pickup point.';
const TIME_NOTE_TA = 'இது ஷேர் டாக்ஸி: பிக்அப், டிராப் நேரம் மாறலாம் (பெரும்பாலும் முன்னதாக), அதனால் சீக்கிரமே தயாராக இருங்க. பைலட் வருவதற்கு முன் போன் பண்ணுவாங்க; பிக்அப் இடத்தில் அதிகபட்சம் 10 நிமிடம் மட்டுமே காத்திருப்பார்.';
const RULES_EN = 'Rules: no alcohol, drugs or fighting in the car — the Pilot can stop the trip and ask such passengers to get down, with no refund.';
const RULES_TA = 'விதி: காரில் மது, போதைப் பொருள், சண்டை கூடாது — அப்படி இருந்தால் பைலட் பயணத்தை நிறுத்தி இறக்கி விடலாம், பணம் திரும்ப கிடையாது.';

/** One message in simple English, then the same in simple spoken Tamil. */
function bi(string $en, string $ta): string { return trim($en) . "

" . trim($ta); }

/* ---------------- How customers pay ---------------- */
/** 'both' = customer chooses cash to Pilot or online in advance; 'online' = online payment only. */
function pay_mode(): string { return setting('pay_mode', 'online') === 'both' ? 'both' : 'online'; }
/** Advance-payment offer (only when cash is also allowed): ['type' => 'pct'|'amt', 'value' => n, 'max' => n]. */
function adv_offer(): ?array {
    if (pay_mode() !== 'both') return null;
    $v = (int) setting('adv_offer_value', '0');
    if ($v <= 0) return null;
    return ['type' => setting('adv_offer_type', 'pct') === 'amt' ? 'amt' : 'pct', 'value' => $v, 'max' => (int) setting('adv_offer_max', '0')];
}
function adv_discount(int $amount): int {
    $o = adv_offer();
    if (!$o || $amount <= 0) return 0;
    $d = $o['type'] === 'pct' ? (int) floor($amount * min(50, $o['value']) / 100) : $o['value'];
    if ($o['max'] > 0) $d = min($d, $o['max']);
    return max(0, min($d, $amount));
}
function adv_offer_text(): string {
    $o = adv_offer();
    if (!$o) return '';
    return ($o['type'] === 'pct' ? $o['value'] . '% off' : money($o['value']) . ' off') . ($o['max'] > 0 && $o['type'] === 'pct' ? ' (up to ' . money($o['max']) . ')' : '');
}
const PAY_CHOICES = ['online' => 'Online payment', 'advance' => 'Online in advance', 'cash' => 'Cash to Pilot'];
function is_cash(array $b): bool { return ($b['pay_choice'] ?? '') === 'cash'; }
/** How a booking was paid, in plain words ("UPI", "Cash to Pilot"…) — never "manual". */
function pay_method_label(array $b): string {
    if (is_cash($b) || ($b['payment_method'] ?? '') === 'cash') return 'Cash to Pilot';
    return ['upi' => 'UPI', 'razorpay' => 'Online (UPI / Card)', 'bank' => 'Bank transfer'][$b['payment_method'] ?? ''] ?? 'Online';
}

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
    $s = preg_replace('/\s*[-,(]?\s*\d{6}\)?\s*$/', '', $s);   // "Lalpet - 608303" → "Lalpet"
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
function route_price(?array $r, string $type, string $veh = 'sedan', bool $ret = false): ?array {
    if (!$r) return null;
    if ($type === 'full') {
        // Full cab: only the prices you entered for this route (Sedan / SUV, one way / return). No guessing.
        $regular = (int) ($r[route_col(cab_key($veh, $ret))] ?? 0);
        if ($regular <= 0) return null;
        $pay = end9($regular);
    } else {
        $regular = route_full_seat($r);
        if ($regular <= 0) return null;
        $pay = end9(promo_on() && $r['pilot_fare'] !== null ? min((int) $r['pilot_fare'], $regular) : $regular);
    }
    // Launch offer on: the regular price is shown crossed out. Offer off: only the full price, no breakdown.
    $list = promo_on() ? strike_price($regular) : $pay;
    return ['list' => $list, 'pay' => $pay, 'saving' => max(0, $list - $pay)];
}
const VEHICLES = ['sedan' => 'Sedan (4 seats)', 'suv' => 'SUV (6–7 seats)'];
/** Column / rate key for a cab: sedan, sedan_return, suv, suv_return. */
function cab_key(string $veh, bool $ret): string {
    $veh = $veh === 'suv' ? 'suv' : 'sedan';
    return $ret ? $veh . '_return' : ($veh === 'sedan' ? 'sedan' : 'suv');
}
function route_col(string $key): string { return ['sedan' => 'sedan_fare', 'suv' => 'suv_fare'][$key] ?? $key; }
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
/**
 * ₹ per km learnt from the routes YOU entered in Admin → Routes & fares:
 * total price ÷ total km over every route that has that price and a distance.
 * Keys: share (per person), sedan, sedan_return, suv, suv_return. Null = no data yet → no estimate.
 */
function derived_rates(bool $fresh = false): array {
    static $cache = null;
    if ($cache !== null && !$fresh) return $cache;
    $sum = []; $km = []; $n = [];
    foreach (active_routes() as $r) {
        $d = (int) $r['distance_km'];
        if ($d < 5) continue;
        $prices = ['share' => ($p = route_price($r, 'shared')) ? $p['pay'] : 0];
        foreach (['sedan', 'sedan_return', 'suv', 'suv_return'] as $k) $prices[$k] = (int) ($r[route_col($k)] ?? 0);
        foreach ($prices as $k => $p) {
            if ($p <= 0) continue;
            $sum[$k] = ($sum[$k] ?? 0) + $p; $km[$k] = ($km[$k] ?? 0) + $d; $n[$k] = ($n[$k] ?? 0) + 1;
        }
    }
    $cache = [];
    foreach (['share', 'sedan', 'sedan_return', 'suv', 'suv_return'] as $k) {
        $cache[$k] = isset($sum[$k]) ? ['rate' => round($sum[$k] / $km[$k], 2), 'routes' => $n[$k]] : null;
    }
    return $cache;
}
/** Minimum fare for an estimate (Admin → Routes & fares). */
function min_fare(string $key): int {
    $base = str_starts_with($key, 'suv') ? 'suv' : (str_starts_with($key, 'sedan') ? 'sedan' : 'share');
    return (int) setting($base . '_min_fare', '0');
}
/** Estimated fare for a distance: max(minimum fare, ₹/km × km). Null when you have not entered prices for this kind yet. */
function estimate_fare(string $key, ?int $km): ?array {
    if (!$km || $km < 1) return null;
    $r = derived_rates()[$key] ?? null;
    if (!$r) return null;
    $pay = end9((int) max(min_fare($key), round($r['rate'] * $km / 10) * 10));
    return ['pay' => $pay, 'list' => $pay, 'saving' => 0, 'km' => $km, 'estimate' => true, 'rate' => $r['rate']];
}
/** Waiting charges for a full cab: the route's own values, otherwise the average of the routes you entered. */
function wait_terms(?array $route): ?array {
    if ($route && $route['wait_per_hour']) return ['per_hour' => (int) $route['wait_per_hour'], 'free' => (float) $route['free_wait_hours']];
    $p = []; $f = [];
    foreach (active_routes() as $r) if ($r['wait_per_hour']) { $p[] = (int) $r['wait_per_hour']; $f[] = (float) $r['free_wait_hours']; }
    if (!$p) return null;
    return ['per_hour' => (int) (round(array_sum($p) / count($p) / 10) * 10), 'free' => min($f)];
}
function wait_text(?array $w): string {
    if (!$w) return '';
    $free = rtrim(rtrim(number_format($w['free'], 1), '0'), '.');
    return ($free !== '0' ? "First $free hr" . ($free === '1' ? '' : 's') . ' waiting free, then ' : 'Waiting ') . money($w['per_hour']) . '/hr';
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

/** Pilot's share for a route and trip type (full cab = per-seat × seats per cab). */
function route_pilot_fare(?array $r, string $type): ?int {
    if (!$r || $r['pilot_fare'] === null || $type === 'full') return null;   // full cab: set the Pilot fare when confirming
    return (int) $r['pilot_fare'];
}
/** UniGo's profit on a booking: what the customer pays minus what the Pilot gets. */
function booking_profit(array $b): ?int {
    if ($b['total_amount'] === null || ($b['pilot_fare'] === null && $b['seats_pilot'] === null)) return null;
    return (int) $b['total_amount'] - pilot_total($b);
}
function units(array $b): int { return $b['trip_type'] === 'full' ? 1 : max(1, (int) $b['seats']); }
function unit_label(array $b): string { return $b['trip_type'] === 'full' ? 'for the cab' : 'per seat'; }

function subtotal(array $b): ?int {
    if ($b['fare_per_seat'] === null || $b['fare_per_seat'] === '') return null;
    // Seats picked on a seat map can have different prices: use their exact sum.
    if (($b['seats_fare'] ?? null) !== null && $b['seats_fare'] !== '') return (int) $b['seats_fare'] + (int) $b['extra_per_seat'] * units($b);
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
    $adv = $sub !== null && ($b['pay_choice'] ?? '') === 'advance' ? adv_discount(max(0, $sub - $discount - $offer)) : 0;
    update('bookings', $id, ['discount' => $discount, 'adv_discount' => $adv, 'total_amount' => $sub === null ? null : max(0, $sub - $discount - $offer - $adv), 'updated_at' => now()]);
    return booking_get($id);
}

function booking_log(int $id, string $status, string $note = '', string $actor = ''): void {
    insert('booking_events', ['booking_id' => $id, 'status' => $status, 'note' => mb_substr($note, 0, 250), 'actor' => $actor, 'created_at' => now()]);
    try { push_booking_event($id, $status, $note, $actor); } catch (Throwable $e) { error_log('UniGo push: ' . $e->getMessage()); }   // inc/push.php
}
function booking_set_status(array $b, string $status, array $extra = [], string $note = '', string $actor = ''): array {
    update('bookings', (int) $b['id'], array_merge(['status' => $status, 'updated_at' => now()], $extra));
    booking_log((int) $b['id'], $status, $note, $actor);
    return booking_get((int) $b['id']);
}

/**
 * Whether the passenger has already sent money online for this booking: paid, or a UPI payment UniGo has not
 * checked yet. It stays true when the Pilot is released and the status goes back to "confirmed".
 */
function money_in(array $b): bool {
    if (is_cash($b)) return false;
    return !empty($b['paid_at']) || in_array($b['status'], ['paid', 'payment_review'], true)
        || (($b['payment_method'] ?? '') === 'upi' && !empty($b['payment_ref']));
}
/** Cash or online can be changed only while the booking is open and nothing has been paid. */
function can_change_pay(array $b): bool {
    return pay_mode() === 'both' && in_array($b['status'], ['requested', 'confirmed', 'matched'], true) && !money_in($b);
}
/** A Pilot has just taken a booking that was already paid for (an earlier Pilot was released). */
function carry_payment(array $b, string $actor = 'system'): ?array {
    if (!money_in($b) || $b['status'] !== 'matched') return null;
    if (!empty($b['paid_at'])) {
        $b = booking_set_status($b, 'paid', [], 'Already paid — confirmed with the new Pilot', $actor);
        notify_paid($b);
        return $b;
    }
    return booking_set_status($b, 'payment_review', [], 'UPI payment still to be checked', $actor);
}

/** Refund rule: % depends on hours left before pickup (see config 'cancellation'). */
function refund_policy(array $b): array {
    $hours = (pickup_ts($b) - time()) / 3600;
    $pct = cancel_percent($b);   // inc/market.php: free before a Pilot accepts / within 10 min, then 24h 100%, 6h 75%, 2h 50%, later 0%
    $paid = money_in($b) ? (int) $b['total_amount'] : 0;
    return ['hours' => $hours, 'percent' => $pct, 'paid' => $paid, 'amount' => intdiv($paid * $pct, 100), 'free' => free_cancel_reason($b)];
}
/**
 * A trip has started once pickup time has come and the Pilot reached the pickup point (tapped "I've arrived",
 * or the shared location was there). A Pilot who came more than 60 minutes late does not count: the passenger
 * may then still cancel (terms, section 5).
 */
function pilot_arrived_at(array $b): ?int {
    if (empty($b['pilot_id']) || !(((int) ($b['reminded'] ?? 0)) & 4)) return null;
    $at = val('SELECT MAX(created_at) FROM booking_events WHERE booking_id = ? AND note = ?', [(int) $b['id'], 'Pilot arrived at the pickup point']);
    return $at ? strtotime((string) $at) : null;
}
function trip_started(array $b): bool {
    if (time() < pickup_ts($b)) return false;
    $at = pilot_arrived_at($b);
    return $at !== null && $at <= pickup_ts($b) + 3600;
}
/** The Pilot is recorded as reaching the pickup point more than 60 minutes late (terms, section 5: full refund). */
function pilot_late(array $b): bool {
    $at = pilot_arrived_at($b);
    return $at !== null && $at > pickup_ts($b) + 3600;
}
/** When the Pilot may mark a paid trip completed: from pickup time, or up to an hour before it once they are at the pickup point. */
function pilot_can_complete(array $b): bool {
    if ($b['status'] !== 'paid') return false;
    if (time() >= pickup_ts($b)) return true;
    return pilot_arrived_at($b) !== null && time() >= pickup_ts($b) - 3600;
}
/** Whether the passenger may cancel. UniGo (the owner) can still cancel a started trip from the admin page. */
function can_cancel(array $b): bool {
    return !in_array($b['status'], ['completed', 'cancelled'], true) && !trip_started($b);
}
function can_edit_seats(array $b): bool {
    // Seats picked on a seat map are changed by booking again, not here.
    return in_array($b['status'], ['requested', 'confirmed'], true) && $b['trip_type'] !== 'full' && empty($b['seat_codes'])
        && !money_in($b) && pickup_ts($b) > time();
}

function booking_cancel(array $b, string $by, string $reason, ?int $overridePct = null): array {
    $pol = refund_policy($b);
    $pct = $overridePct ?? $pol['percent'];
    $amount = intdiv($pol['paid'] * $pct, 100);
    $b = booking_set_status($b, 'cancelled', [
        'cancelled_at' => now(), 'cancelled_by' => $by, 'cancel_reason' => mb_substr($reason, 0, 250),
        'refund_percent' => $pct, 'refund_amount' => $amount,
        'refund_status' => $amount > 0 ? 'pending' : ($pol['paid'] > 0 ? 'none' : null),
    ], 'Cancelled by ' . who_label($by) . ($reason !== '' ? ' — Reason: ' . mb_substr($reason, 0, 150) : '') . ". Refund $pct% (" . money($amount) . ')', $by);
    if ($b['coupon_code']) coupon_use($b['coupon_code'], +1);
    // Cash trips can't charge a fee: count late cancellations by the passenger (after the limit, cash is turned off for them).
    if ($by === 'customer' && is_cash($b) && $b['pilot_id'] && $pol['hours'] < 6 && free_cancel_reason($b) === '') q('UPDATE customers SET late_cancels = late_cancels + 1 WHERE id = ?', [$b['customer_id']]);
    if ($b['ride_id']) q('UPDATE rides SET seats_left = seats_left + ? WHERE id = ?', [(int) $b['seats'], $b['ride_id']]);
    // Late-Pilot refunds are checked by UniGo first (they stay "pending" on the admin page).
    if ($amount > 0 && $b['payment_method'] === 'razorpay' && !pilot_late($b)) payment_refund($b);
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
/** $forCustomer: rows for the passenger's own email (Pilot number hidden unless Admin allows it). */
function booking_rows(array $b, ?array $c = null, ?array $p = null, bool $forCustomer = false): array {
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
    if ($b['trip_type'] === 'full' && !empty($b['vehicle'])) $r['Car'] = (VEHICLES[$b['vehicle']] ?? $b['vehicle']) . (!empty($b['round_trip']) ? ' — RETURN trip' : ' — one way');
    if (!empty($b['declined_count'])) $r['Declined'] = (int) $b['declined_count'] . ' time(s) by Pilots — last ' . date('d M, g:i A', strtotime($b['declined_at']));
    $r['Fare'] = $b['total_amount'] === null
        ? ($b['fare_mode'] === 'request' ? 'Enquire for price — please call the customer' : 'To be confirmed')
        : money($b['total_amount']) . ($b['discount'] ? ' (after ' . money($b['discount']) . ' coupon ' . $b['coupon_code'] . ')' : '')
          . ($b['extra_per_seat'] ? ' — includes customer extra ₹' . $b['extra_per_seat'] . ' ' . unit_label($b) : '')
          . ($b['offer_discount'] ? ' — special offer −' . money($b['offer_discount']) : '')
          . ($b['fare_mode'] === 'estimate' ? ' — ESTIMATE from map (~' . $b['est_km'] . ' km), may vary' : '')
          . ($b['list_fare'] && $b['list_fare'] > $b['fare_per_seat'] ? ' (regular ' . money($b['list_fare']) . ' ' . unit_label($b) . ', promotion ' . money($b['fare_per_seat']) . ')' : '');
    $r['Payment'] = (is_cash($b) ? '💵 Cash to Pilot' : '💳 ' . (PAY_CHOICES[$b['pay_choice'] ?? 'online'] ?? 'Online'))
        . ((int) ($b['adv_discount'] ?? 0) ? ' — advance offer −' . money($b['adv_discount']) : '');
    if ($b['notes']) $r['Customer note'] = $b['notes'];
    $r['Customer'] = $c['name'] . ' — ' . show_phone($c['phone']) . ($c['email'] ? ' — ' . $c['email'] : '');
    if ($p) $r['Pilot'] = implode(' — ', array_filter([$p['name'], $forCustomer ? pilot_contact_en($p) : show_phone($p['phone']), trim($p['vehicle_type'] . ' ' . $p['vehicle_model'] . ' ' . $p['vehicle_no'])]));
    return $r;
}
/** How an actor / recipient is shown to people: the internal "owner" role is called Admin everywhere. */
function who_label(?string $w): string { return $w === 'owner' ? 'admin' : (string) $w; }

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
            email_layout($subject, '<p>' . nl2br(e($text)) . '</p><p><a href="' . e(booking_link($b)) . '">View your booking / உங்க புக்கிங்கை பாருங்க</a></p>'));
    }
}
/** "Pay ₹X online" / "Pay ₹X cash to the Pilot" lines for a booking. */
function pay_line(array $b): array {
    if ($b['total_amount'] === null) return ['', ''];
    $amt = money($b['total_amount']);
    return is_cash($b)
        ? ["Please pay $amt in cash to your Pilot.", "$amt-ஐ பைலட்டிடம் ரொக்கமாக (cash) கொடுங்க."]
        : ["Amount: $amt" . ((int) $b['adv_discount'] ? ' (you saved ' . money($b['adv_discount']) . ' by paying online)' : '') . '.',
           "தொகை: $amt" . ((int) $b['adv_discount'] ? ' (ஆன்லைனில் கட்டியதால் ' . money($b['adv_discount']) . ' சேமிப்பு)' : '') . '.'];
}

function notify_new_booking(array $b): void {
    $c = customer_of($b);
    if (auto_mode_on()) {   // live for Pilots at once — nobody needs to call
        $priced = $b['total_amount'] !== null;
        notify_customer($b, bi("Hi {$c['name']}, your UniGo request {$b['ref']} is live for our Pilots: " . trip_line($b) . '. '
            . ($priced ? 'You will get a message as soon as a Pilot accepts it.' : 'Pilots will send you their price — accept the one you like.') . ' ' . TIME_NOTE,
            "வணக்கம் {$c['name']}, உங்க UniGo கோரிக்கை {$b['ref']} பைலட்டுகளுக்கு போயாச்சு: " . trip_line($b) . '. '
            . ($priced ? 'ஒரு பைலட் ஒத்துக்கிட்டதும் மெசேஜ் வரும்.' : 'பைலட்டுகள் விலை சொல்லுவாங்க — பிடிச்சதை ஓகே பண்ணுங்க.') . ' ' . TIME_NOTE_TA
        ) . "\n" . booking_link($b), 'Request is live / கோரிக்கை போயாச்சு');
        return;
    }
    notify_customer($b, bi(
        "Hi {$c['name']}, we got your UniGo booking {$b['ref']}: " . trip_line($b) . ". We will call you soon to confirm. " . TIME_NOTE,
        "வணக்கம் {$c['name']}, உங்க UniGo புக்கிங் {$b['ref']} கிடைத்தது: " . trip_line($b) . ". உறுதி செய்ய சீக்கிரம் போன் பண்றோம். " . TIME_NOTE_TA
    ) . "\n" . booking_link($b), 'Booking received / புக்கிங் கிடைத்தது');
    notify_whatsapp((int) $b['id'], (string) cfg('owner.phone'), 'owner',
        "New UniGo booking {$b['ref']}: " . trip_line($b) . ' (' . (PAY_CHOICES[$b['pay_choice']] ?? 'Online') . "). Call {$c['name']} on " . show_phone($c['phone']) . ' to confirm. ' . admin_link($b), $b['ref']);
    owner_email($b, 'New booking — call the customer to confirm', 'A new booking was placed. Please call the customer to confirm.');
}
function notify_confirmed(array $b): void {
    $amt = $b['total_amount'] !== null ? money($b['total_amount']) : '';
    notify_customer($b, bi(
        "Your UniGo booking {$b['ref']} is confirmed" . ($amt ? " at $amt" : '') . ". We are now finding a Pilot for you. You will get the Pilot details soon.",
        "உங்க UniGo புக்கிங் {$b['ref']} உறுதி ஆயிடுச்சு" . ($amt ? " — $amt" : '') . ". இப்போ உங்களுக்கு ஒரு பைலட்டை பார்க்குறோம். பைலட் விவரம் சீக்கிரம் அனுப்புவோம்."
    ) . "\n" . booking_link($b), 'Booking confirmed / புக்கிங் உறுதி');
}
function notify_matched(array $b): void {
    $c = customer_of($b); $p = pilot_of($b);
    $fl = flight_line($b);
    $pick = $b['pickup_address'] . ($b['pickup_lat'] ? ' (map: ' . gmaps_link($b['pickup_lat'], $b['pickup_lng'], true) . ')' : '');
    $drop = $b['drop_address'] ? $b['drop_address'] . ($b['drop_lat'] ? ' (map: ' . gmaps_link($b['drop_lat'], $b['drop_lng'], true) . ')' : '') : '';
    $cash = is_cash($b) && $b['total_amount'] !== null ? money($b['total_amount']) : '';
    notify_whatsapp((int) $b['id'], $p['phone'], 'pilot', bi(
        "New UniGo trip {$b['ref']}: " . trip_line($b) . ($fl ? ". $fl" : '') . ".\n" . passenger_contact_en($c) . ".\nPickup: $pick"
            . ($drop ? ".\nDrop: $drop" : '') . '.' . ($cash ? "\nCASH trip: collect $cash from the customer." : "\nThe trip is confirmed once the customer pays online."),
        "புது UniGo ட்ரிப் {$b['ref']}: " . trip_line($b) . '. ' . passenger_contact_ta($c) . '.'
            . ($cash ? " கேஷ் ட்ரிப்: பயணிகிட்ட $cash வாங்கிக்கோங்க." : ' பயணி ஆன்லைன்ல பணம் கட்டினதும் ட்ரிப் கன்பார்ம்.')
    ) . "\nPilot app: " . url('pilot/'), $b['ref']);
    if (is_cash($b)) { if (!auto_mode_on()) owner_email($b, 'Pilot matched — cash trip', 'The booking has been matched with a Pilot. The customer pays cash to the Pilot.'); return; }
    $amt = $b['total_amount'] !== null ? money($b['total_amount']) : '';
    notify_customer($b, bi(
        "Your Pilot for {$b['ref']}: {$p['name']}, " . pilot_contact_en($p) . ", {$p['vehicle_type']} {$p['vehicle_no']}. "
            . ($amt ? "Please pay $amt online to confirm your trip:" : 'We will send your fare soon. Your booking:'),
        "{$b['ref']}-க்கு உங்க பைலட்: {$p['name']}, " . pilot_contact_ta($p) . ", {$p['vehicle_type']} {$p['vehicle_no']}. "
            . ($amt ? "பயணத்தை உறுதி செய்ய $amt ஆன்லைனில் கட்டுங்க:" : 'கட்டணத்தை சீக்கிரம் அனுப்புவோம். உங்க புக்கிங்:')
    ) . "\n" . booking_link($b), $amt ? 'Pilot assigned — please pay / பைலட் ரெடி — பணம் கட்டுங்க' : 'Pilot assigned / பைலட் ரெடி');
    if (!auto_mode_on()) owner_email($b, 'Pilot matched — waiting for payment', 'The booking has been matched with a Pilot. Customer and Pilot details are below.');
}
/** Cash trip: confirmed as soon as a Pilot is assigned and the fare is known (no online payment). */
function confirm_cash(array $b, string $actor = 'owner'): array {
    if (!is_cash($b) || $b['total_amount'] === null || !$b['pilot_id'] || !in_array($b['status'], ['matched', 'confirmed', 'requested'], true)) return $b;
    $b = booking_set_status($b, 'paid', ['payment_method' => 'cash', 'payment_ref' => 'Pay Pilot'], 'Cash trip confirmed — customer pays ' . money($b['total_amount']) . ' to the Pilot', $actor);
    notify_paid($b);
    return $b;
}
function notify_payment_review(array $b): void {
    notify_whatsapp((int) $b['id'], (string) cfg('owner.phone'), 'owner',
        "UPI payment to verify for {$b['ref']}: " . money($b['total_amount']) . ", UTR {$b['payment_ref']}. " . admin_link($b), $b['ref']);
    owner_email($b, 'UPI payment to verify', 'The customer submitted a UPI transaction ID. Check your bank/UPI app and mark the booking as paid.');
}
function notify_paid(array $b): void {
    $p = pilot_of($b); $c = customer_of($b);
    [$payEn, $payTa] = pay_line($b);
    $cash = is_cash($b);
    $text = bi(
        ($cash ? '' : 'Payment received. ') . "Your UniGo trip {$b['ref']} is CONFIRMED: " . trip_line($b) . ". Pilot {$p['name']} (" . pilot_contact_en($p) . ") will pick you up. $payEn " . TIME_NOTE . ' ' . RULES_EN,
        ($cash ? '' : 'பணம் கிடைத்தது. ') . "உங்க UniGo பயணம் {$b['ref']} உறுதி: " . trip_line($b) . ". பைலட் {$p['name']} (" . pilot_contact_ta($p) . ") உங்களை அழைத்துச் செல்வாங்க. $payTa " . TIME_NOTE_TA . ' ' . RULES_TA
    ) . "\nE-ticket / இ-டிக்கெட்: " . ticket_link($b) . "\nLive tracking (share with family) / நேரலை டிராக்கிங்: " . track_link($b);
    notify_whatsapp((int) $b['id'], $c['phone'], 'customer', $text, $b['ref']);
    if ($c['email']) {
        $rules = '<ol style="margin:6px 0 0 18px;padding:0">' . implode('', array_map(fn($r) => '<li>' . e($r) . '</li>', PASSENGER_RULES)) . '</ol>';
        notify_email((int) $b['id'], $c['email'], 'customer', "UniGo: Trip confirmed / பயணம் உறுதி — e-ticket ({$b['ref']})", email_layout('Trip confirmed — your e-ticket / பயணம் உறுதி',
            '<p>' . nl2br(e(bi("Hi {$c['name']}, your trip is confirmed. $payEn Your e-ticket (PDF) is attached.",
                "வணக்கம் {$c['name']}, உங்க பயணம் உறுதி. $payTa உங்க இ-டிக்கெட் (PDF) இணைக்கப்பட்டுள்ளது."))) . '</p>' . email_table(booking_rows($b, $c, $p, true))
            . '<div style="background:#FFF7E6;border:1px solid #D4A23A;border-radius:10px;padding:12px;margin-top:14px"><b>Passenger rules / பயணி விதிகள்</b>' . $rules
            . '<p style="margin:8px 0 0">' . e(RULES_TA) . '</p></div>'
            . '<p style="margin-top:14px"><a href="' . e(track_link($b)) . '">🚖 Live tracking / டிராக்கிங்</a> · <a href="' . e(booking_link($b)) . '">View booking / புக்கிங்</a> · <a href="' . e(ticket_link($b)) . '">Download e-ticket / டிக்கெட்</a></p>'),
            ['UniGo-ticket-' . $b['ref'] . '.pdf' => ticket_pdf($b)]);
    }
    notify_whatsapp((int) $b['id'], $p['phone'], 'pilot', bi(
        ($cash ? "CASH trip {$b['ref']} confirmed: " . trip_line($b) . ". Collect " . money($b['total_amount']) . " from the customer." : "Payment received for {$b['ref']}. Trip confirmed: " . trip_line($b) . '.')
            . ' ' . passenger_contact_en($c) . '.',
        ($cash ? "கேஷ் ட்ரிப் {$b['ref']} கன்பார்ம். பயணிகிட்ட " . money($b['total_amount']) . ' வாங்கிக்கோங்க.' : "{$b['ref']} பணம் வந்தாச்சு. ட்ரிப் கன்பார்ம்.")
            . ' ' . passenger_contact_ta($c) . '.'
    ), $b['ref']);
    notify_whatsapp((int) $b['id'], (string) cfg('owner.phone'), 'owner', "✅ Booking CONFIRMED {$b['ref']}: " . trip_line($b) . ' · ' . money($b['total_amount'])
        . ($cash ? ' cash to Pilot' : ' paid online') . " · Pilot {$p['name']}. " . admin_link($b), $b['ref']);
    owner_email($b, $cash ? 'Cash trip confirmed' : 'Payment received — travel confirmed', $cash ? 'Pilot assigned and fare known. The customer pays cash to the Pilot.' : 'Payment is complete. The trip is confirmed for the customer and the Pilot.');
}
/** Called when a Pilot starts sharing live location: sends each passenger of today's trips the tracking link once. */
function notify_tracking_started(int $pilotId): void {
    $rows = rows("SELECT * FROM bookings WHERE pilot_id = ? AND status = 'paid' AND tracking_notified = 0 AND travel_date BETWEEN ? AND ?",
        [$pilotId, date('Y-m-d', strtotime('-1 day')), date('Y-m-d', strtotime('+1 day'))]);
    foreach ($rows as $b) {
        if (abs(strtotime($b['travel_date'] . ' ' . $b['travel_time']) - time()) > 12 * 3600) continue;
        update('bookings', (int) $b['id'], ['tracking_notified' => 1]);
        notify_customer($b, bi("Your UniGo Pilot for {$b['ref']} has started. See the car live (you can share this link with family):",
            "உங்க UniGo பைலட் கிளம்பிவிட்டார். காரை நேரலையாக பாருங்க (இந்த லிங்கை குடும்பத்துடன் பகிரலாம்):") . "\n" . track_link($b),
            'Your Pilot is on the way / பைலட் வருகுறாங்க');
        push_user('customer', [$b['customer_id']], ['Your Pilot is on the way — track live', trip_line($b) . ' · ' . $b['ref'] . ' · Tap to see the car on the map.'],
            ['உங்க பைலட் வருகிறார் — நேரலையில் பாருங்க', trip_line($b) . ' · ' . $b['ref']], ['kind' => 'track', 'ref' => $b['ref'], 'booking' => (int) $b['id']]);
    }
}
function notify_completed(array $b, ?array $coupon): void {
    $en = 'Thank you for riding with UniGo! Please rate your Pilot and car, or tell us if there was any problem.';
    $ta = 'UniGo-வில் பயணம் செய்ததற்கு நன்றி! பைலட்டையும் காரையும் மதிப்பிடுங்க, ஏதாவது பிரச்சனை இருந்தால் சொல்லுங்க.';
    if ($coupon) {
        $en .= " Gift for your next ride: use code {$coupon['code']} for " . coupon_describe($coupon) . ' (valid 30 days).';
        $ta .= " அடுத்த பயணத்துக்கு பரிசு: கோடு {$coupon['code']} — " . coupon_describe($coupon) . ' (30 நாள் வரை).';
    }
    notify_customer($b, bi($en, $ta) . "\n" . feedback_link($b), 'How was your ride? / பயணம் எப்படி இருந்தது?');
}
function notify_cancelled(array $b): void {
    $refund = $b['refund_amount'] ? 'Refund of ' . money($b['refund_amount']) . ' (' . $b['refund_percent'] . '%) will reach you in 5–7 working days.'
        : ((int) $b['refund_percent'] === 0 && $b['paid_at'] && !is_cash($b) ? 'As per our cancellation policy, there is no refund for this cancellation.' : '');
    $refundTa = $b['refund_amount'] ? money($b['refund_amount']) . ' (' . $b['refund_percent'] . '%) பணம் 5–7 வேலை நாட்களில் திரும்ப வரும்.'
        : ((int) $b['refund_percent'] === 0 && $b['paid_at'] && !is_cash($b) ? 'ரத்து விதிப்படி இதற்கு பணம் திரும்ப கிடையாது.' : '');
    notify_customer($b, bi("Your UniGo booking {$b['ref']} (" . trip_line($b) . ") is cancelled. $refund", "உங்க UniGo புக்கிங் {$b['ref']} ரத்து ஆனது. $refundTa"),
        'Booking cancelled / புக்கிங் ரத்து');
    if ($p = pilot_of($b)) notify_whatsapp((int) $b['id'], $p['phone'], 'pilot', bi("UniGo trip {$b['ref']} (" . trip_line($b) . ') is CANCELLED.', "UniGo பயணம் {$b['ref']} ரத்து ஆனது."), $b['ref']);
    owner_email($b, 'Booking cancelled by ' . who_label($b['cancelled_by']), "Reason: {$b['cancel_reason']}. $refund");
}

/** Approximate town centres (lat, lng), used for distance estimates when the customer has not pinned a point. */
const PLACE_COORDS = [
    'lalpet' => [11.3236, 79.5650], 'chidambaram' => [11.3993, 79.6936], 'kattumannarkoil' => [11.2779, 79.5524],
    'sethiathope' => [11.4686, 79.5393], 'bhuvanagiri' => [11.4458, 79.6464], 'srimushnam' => [11.4011, 79.4033],
    'vriddhachalam' => [11.5183, 79.3242], 'neyveli' => [11.6088, 79.4870], 'cuddalore' => [11.7480, 79.7714],
    'panruti' => [11.7766, 79.5522], 'kodipallam' => [11.3500, 79.6300], 'parangipettai' => [11.4910, 79.7550],
    'vadalur' => [11.5570, 79.5520], 'kollidam' => [11.3450, 79.7500], 'sirkazhi' => [11.2400, 79.7360],
    'karuvi' => [11.3000, 79.6000], 'poompuhar' => [11.1400, 79.8550], 'akkur' => [11.1250, 79.7550],
    'mayiladuthurai' => [11.1035, 79.6550], 'thirukkadaiyur' => [11.0717, 79.8282], 'kuthalam' => [11.0650, 79.5600],
    'poraiyar' => [11.0300, 79.8400], 'aduthurai' => [11.0100, 79.4800], 'karaikal' => [10.9254, 79.8380],
    'kumbakonam' => [10.9617, 79.3881], 'nachiyarkovil' => [10.9150, 79.4450], 'swamimalai' => [10.9570, 79.3280],
    'papanasam' => [10.9230, 79.2710], 'thiruvarur' => [10.7720, 79.6368], 'ayyampettai' => [10.9030, 79.1800],
    'mannargudi' => [10.6650, 79.4510], 'thanjavur' => [10.7870, 79.1378], 'tiruchirappalli' => [10.7905, 78.7047],
    'puducherry' => [11.9416, 79.8083], 'chennai' => [13.0827, 80.2707], 'chennai airport maa' => [12.9941, 80.1709],
    'velankanni' => [10.6806, 79.8487], 'nagore' => [10.8200, 79.8430], 'nagapattinam' => [10.7672, 79.8449],
    'madurai' => [9.9252, 78.1198], 'coimbatore' => [11.0168, 76.9558], 'bengaluru' => [12.9716, 77.5946], 'bangalore' => [12.9716, 77.5946],
    'tirupati' => [13.6288, 79.4192], 'villupuram' => [11.9401, 79.4861], 'tindivanam' => [12.2340, 79.6550],
    'kanchipuram' => [12.8342, 79.7036], 'vellore' => [12.9165, 79.1325], 'salem' => [11.6643, 78.1460],
    'erode' => [11.3410, 77.7172], 'tiruppur' => [11.1085, 77.3411], 'karur' => [10.9601, 78.0766],
    'namakkal' => [11.2189, 78.1674], 'dindigul' => [10.3673, 77.9803], 'tirunelveli' => [8.7139, 77.7567],
    'thoothukudi' => [8.7642, 78.1348], 'tuticorin' => [8.7642, 78.1348], 'nagercoil' => [8.1833, 77.4119], 'kanyakumari' => [8.0883, 77.5385],
    'rameswaram' => [9.2881, 79.3129], 'ramanathapuram' => [9.3639, 78.8395], 'pudukkottai' => [10.3833, 78.8001],
    'karaikudi' => [10.0731, 78.7733], 'sivaganga' => [9.8433, 78.4809], 'virudhunagar' => [9.5680, 77.9624],
    'ooty' => [11.4102, 76.6950], 'kodaikanal' => [10.2381, 77.4892], 'yercaud' => [11.7753, 78.2093],
    'tiruvannamalai' => [12.2253, 79.0747], 'mahabalipuram' => [12.6208, 80.1945], 'perambalur' => [11.2342, 78.8807],
    'ariyalur' => [11.1401, 79.0786], 'kallakurichi' => [11.7383, 78.9639], 'hosur' => [12.7409, 77.8253],
    'krishnagiri' => [12.5266, 78.2150], 'dharmapuri' => [12.1211, 78.1582], 'kanchipuram town' => [12.8342, 79.7036],
    'tambaram' => [12.9249, 80.1000], 'chengalpattu' => [12.6819, 79.9888], 'trichy airport trz' => [10.7654, 78.7097],
    'kochi' => [9.9312, 76.2673], 'thiruvananthapuram' => [8.5241, 76.9366], 'trivandrum' => [8.5241, 76.9366],
    'palakkad' => [10.7867, 76.6548], 'mysuru' => [12.2958, 76.6394], 'mysore' => [12.2958, 76.6394],
    'nellore' => [14.4426, 79.9865], 'chittoor' => [13.2172, 79.1003], 'kurnool' => [15.8281, 78.0373], 'hyderabad' => [17.3850, 78.4867],
];
/** Approximate point for a typed place: admin-pinned route ends first, then the built-in table. */
function place_point(string $name): ?array {
    $k = place_key($name);
    if ($k === '') return null;
    if (preg_match('/(\d{6})\)?\s*$/', $name, $m)) {   // chosen from the list: exact name + PIN
        foreach (place_search($m[1], 50) as $p) if (place_key($p['name']) === $k && $p['lat']) return [$p['lat'], $p['lng']];
    }
    foreach (active_routes() as $r) {
        if (($r['from_lat'] ?? null) && place_key($r['from_place']) === $k) return [(float) $r['from_lat'], (float) $r['from_lng']];
        if (($r['to_lat'] ?? null) && place_key($r['to_place']) === $k) return [(float) $r['to_lat'], (float) $r['to_lng']];
    }
    if (isset(PLACE_COORDS[$k])) return PLACE_COORDS[$k];
    foreach (place_search($name, 1) as $p) if (place_key($p['name']) === $k && $p['lat']) return [$p['lat'], $p['lng']];
    foreach (PLACE_COORDS as $pk => $pt) if (str_starts_with($k, $pk . ' ') || str_ends_with($k, ' ' . $pk)) return $pt;   // "Lalpet bus stand"
    return null;
}

/** A pickup or drop must be this close to the chosen place, or to a Pilot's route. */
const PIN_RADIUS_KM = 10;

/** Every point a place name can mean (several villages share a name). Empty when the place is not known. */
function place_points(string $name): array {
    $k = place_key($name);
    if ($k === '') return [];
    $first = place_point($name);
    $out = $first ? [[(float) $first[0], (float) $first[1]]] : [];
    if (!preg_match('/\d{6}\)?\s*$/', $name)) foreach (place_search($name, 20) as $p)
        if (place_key($p['name']) === $k && $p['lat']) $out[] = [(float) $p['lat'], (float) $p['lng']];
    return $out;
}

/** False only when the place is known and the pin is farther than PIN_RADIUS_KM from it. */
function pin_near_place(string $place, ?float $lat, ?float $lng): bool {
    if ($lat === null || $lng === null) return true;
    $points = place_points($place);
    foreach ($points as [$a, $o]) if (km_apart($a, $o, $lat, $lng) <= PIN_RADIUS_KM) return true;
    return !$points;
}

const STATE_NAMES = ['TN' => 'Tamil Nadu', 'PY' => 'Puducherry', 'KL' => 'Kerala', 'KA' => 'Karnataka', 'AP' => 'Andhra Pradesh', 'TG' => 'Telangana'];
/**
 * Search the South India place list (name, PIN, district, state, lat, lng).
 * Best first: name starts with the text, towns (head/sub post offices) before villages, Tamil Nadu & Pondy first.
 */
/** Other names people type for a town → the name in the post-office list. */
const PLACE_SEARCH_ALIASES = ['puducherry' => 'pondicherry', 'puduchery' => 'pondicherry', 'puduchcheri' => 'pondicherry', 'pondy' => 'pondicherry',
    'bangalore' => 'bengaluru', 'trichy' => 'tiruchirappalli', 'tiruchi' => 'tiruchirappalli', 'tiruchirapalli' => 'tiruchirappalli',
    'thoothukudi' => 'tuticorin', 'kancheepuram' => 'kanchipuram', 'trivandrum' => 'thiruvananthapuram', 'cochin' => 'kochi',
    'mysore' => 'mysuru', 'tirupathi' => 'tirupati', 'thiruvannamalai' => 'tiruvannamalai', 'ooty' => 'udagamandalam',
    'udhagamandalam' => 'udagamandalam', 'kanyakumari' => 'kanniyakumari'];
function place_search(string $q, int $limit = 12): array {
    $q = trim(preg_replace('/\s+/', ' ', mb_substr($q, 0, 60)));
    $q = trim(preg_replace('/\s*[-,(]?\s*\d{6}\)?$/', '', $q)) ?: $q;   // "Lalpet - 608303" → "Lalpet"
    if (mb_strlen($q) < 2) return [];
    $fh = @fopen(__DIR__ . '/data/places-south.tsv', 'r');
    if (!$fh) return [];
    $isPin = ctype_digit($q);
    $ql = strtolower($q); $n = strlen($ql);
    $also = [];   // "Pondy" / "Puducherry" also find "Pondicherry"
    if ($n >= 3) foreach (PLACE_SEARCH_ALIASES as $a => $real) if (strncmp($a, $ql, $n) === 0 || strncmp($ql, $a, strlen($a)) === 0) $also[$real] = true;
    $hits = [];
    while (($line = fgets($fh)) !== false) {
        if ($line[0] === '#') continue;
        if ($isPin) { if (strncmp(substr($line, strpos($line, "\t") + 1, $n), $q, $n) !== 0) continue; $score = 0; }
        else {
            $name = strtolower(substr($line, 0, strpos($line, "\t")));
            if (strncmp($name, $ql, $n) === 0) $score = $name === $ql ? 0 : 1;
            elseif (isset($also[$name])) $score = 0;
            elseif (str_contains($name, ' ' . $ql)) $score = 3;
            else continue;
        }
        $r = explode("\t", rtrim($line, "\n"));
        $score = $score * 10 + (int) $r[6] * 2 + (in_array($r[3], ['TN', 'PY'], true) ? 0 : 1);
        $hits[] = [$score, $r];
        if (count($hits) > 4000) break;
    }
    fclose($fh);
    usort($hits, fn($a, $b) => $a[0] <=> $b[0] ?: strcmp($a[1][0], $b[1][0]));
    $out = [];
    foreach (array_slice($hits, 0, $limit) as [, $r]) {
        $out[] = ['name' => $r[0], 'pin' => $r[1], 'district' => $r[2], 'state' => STATE_NAMES[$r[3]] ?? $r[3],
            'label' => $r[0] . ' - ' . $r[1], 'lat' => (float) $r[4], 'lng' => (float) $r[5]];
    }
    return $out;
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
    $list = promo_on() ? strike_price((int) $p['price']) : $pay;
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
    if (is_cash($b) && !$b['paid_at']) update('bookings', (int) $b['id'], ['paid_at' => now()]);   // cash collected by the Pilot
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

function ride_get(int $id): ?array { return row('SELECT r.*, p.vehicle_type FROM rides r LEFT JOIN pilots p ON p.id = r.pilot_id WHERE r.id = ?', [$id]); }
/** A ride customers can book right now. */
function ride_bookable(int $id): ?array {
    $r = row("SELECT r.*, p.name AS pilot_name, p.vehicle_type FROM rides r JOIN pilots p ON p.id = r.pilot_id
        WHERE r.id = ? AND r.status = 'published' AND r.seats_left > 0 AND r.ride_date >= ? AND p.status = 'approved'", [$id, date('Y-m-d')]);
    return $r;
}
function rides_published(int $limit = 9): array {
    return rows("SELECT r.*, p.name AS pilot_name, p.vehicle_type, p.car_photo, p.photo AS pilot_photo FROM rides r JOIN pilots p ON p.id = r.pilot_id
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
function trip_price(string $type, string $from, string $to, string $pkg = '', array $pts = [], ?string $airport = null, string $veh = 'sedan', bool $ret = false): array {
    if ($type === 'tour') {
        $p = package_price(package_by_name($pkg));
        return $p ? $p + ['mode' => 'fixed', 'km' => null] : ['mode' => 'request', 'km' => null];
    }
    [$aLat, $aLng, $bLat, $bLng] = array_pad(array_map(fn($x) => is_numeric($x) && (float) $x != 0.0 ? (float) $x : null, $pts), 4, null);
    // No point from the browser? Use the town's approximate centre.
    $origin = $type === 'airport' && $airport && place_key($from) === place_key(airport_place($airport)) ? $to : $from;
    if ($aLat === null && ($p = place_point($origin))) [$aLat, $aLng] = $p;
    if ($bLat === null && $type !== 'airport' && ($p = place_point($to))) [$bLat, $bLng] = $p;
    $km = null;
    if ($type === 'airport' && $airport && isset(AIRPORT_COORDS[$airport]) && $aLat !== null) {
        $km = road_km($aLat, $aLng, AIRPORT_COORDS[$airport][0], AIRPORT_COORDS[$airport][1]);
    } elseif ($aLat !== null && $bLat !== null) {
        $km = road_km($aLat, $aLng, $bLat, $bLng);
    }
    $route = route_fare($from, $to);
    $rkm = $route && $route['distance_km'] ? (int) $route['distance_km'] : null;
    if ($type === 'full') {
        $key = cab_key($veh, $ret);
        $wait = wait_terms($route);
        if ($p = route_price($route, 'full', $veh, $ret)) return $p + ['mode' => 'fixed', 'km' => $rkm ?? $km, 'route' => $route, 'wait' => $wait];
        if ($e = estimate_fare($key, $km ?? $rkm)) return $e + ['mode' => 'estimate', 'wait' => $wait];
        return ['mode' => 'request', 'km' => $km, 'wait' => $wait];
    }
    if ($type === 'airport') {
        if ($p = route_price($route, 'airport')) return $p + ['mode' => 'fixed', 'km' => $rkm, 'route' => $route];
        if ($e = estimate_fare('share', $km)) return $e + ['mode' => 'estimate'];
        return ['mode' => 'request', 'km' => $km];
    }
    // Share, town to town: only an ESTIMATE, once the places are known; the Pilot quotes the final price.
    if ($p = route_price($route, 'shared')) return $p + ['mode' => 'estimate', 'km' => $rkm ?? $km, 'route' => $route];
    if ($e = estimate_fare('share', $km)) return $e + ['mode' => 'estimate'];
    return ['mode' => 'request', 'km' => $km];
}

/* ---------------- Pilot declines → customer can add money and ask again ---------------- */
/** The assigned Pilot can't do the trip: free the booking so it can be offered again. */
function booking_pilot_declined(array $b, array $pilot, string $reason = ''): array {
    update('bookings', (int) $b['id'], ['pilot_id' => null,
        'declined_count' => (int) ($b['declined_count'] ?? 0) + 1, 'declined_at' => now(),
        'reminded' => ((int) ($b['reminded'] ?? 0)) & ~7, 'tracking_notified' => 0]);
    q('DELETE FROM quotes WHERE booking_id = ? AND pilot_id = ?', [$b['id'], $pilot['id']]);
    $keep = money_in($b);
    $b = booking_set_status($b, 'confirmed', ['payment_ref' => $keep ? $b['payment_ref'] : null, 'payment_method' => $keep ? $b['payment_method'] : null],
        'Pilot ' . $pilot['name'] . ' released' . ($reason !== '' ? ": $reason" : ''), 'pilot');
    if (auto_mode_on()) {
        notify_customer($b, bi("The Pilot for your UniGo trip {$b['ref']} (" . trip_line($b) . ") can no longer do it. Your trip is back on our board and another Pilot will take it."
            . ($keep ? ' Your payment is safe.' : ''), "உங்க பயணம் {$b['ref']}-ஐ பைலட்டால் எடுக்க முடியல. வேற பைலட் எடுப்பாங்க." . ($keep ? ' உங்க பணம் பத்திரமா இருக்கு.' : ''))
            . "\n" . booking_link($b), 'Finding you another Pilot / வேறு பைலட்டை பார்க்குறோம்');
        return $b;
    }
    notify_customer($b, bi("Sorry, the Pilot for your UniGo trip {$b['ref']} (" . trip_line($b) . ") could not take it. We are finding another Pilot. Tip: add a little extra to your fare and Pilots accept it faster:",
        "மன்னிக்கவும், உங்க பயணம் {$b['ref']}-ஐ பைலட்டால் எடுக்க முடியல. வேறு பைலட்டை பார்க்குறோம். கொஞ்சம் கூடுதல் பணம் சேர்த்தால் சீக்கிரம் உறுதியாகும்:")
        . "\n" . booking_link($b) . '#reask', 'Finding you another Pilot / வேறு பைலட்டை பார்க்குறோம்');
    notify_whatsapp((int) $b['id'], (string) cfg('owner.phone'), 'owner', "Pilot {$pilot['name']} DECLINED {$b['ref']} (" . trip_line($b) . ')'
        . ($reason !== '' ? " — $reason" : '') . '. Please assign another Pilot. ' . admin_link($b), $b['ref']);
    owner_email($b, 'Pilot declined — assign another Pilot', 'Pilot ' . $pilot['name'] . ' declined this trip' . ($reason !== '' ? " ($reason)" : '') . '.');
    return $b;
}
/** Can the customer add money to get the trip accepted? (waiting for a Pilot, not yet paid) */
function can_bump(array $b): bool {
    return in_array($b['status'], ['requested', 'confirmed'], true) && !$b['pilot_id'] && !$b['ride_id'] && !money_in($b) && pickup_ts($b) > time();
}
/** Customer adds ₹ per seat (per cab for a full cab) and asks again. */
function booking_bump(array $b, int $add): array {
    $add = max(0, min(2000, $add));
    $extra = min(5000, (int) $b['extra_per_seat'] + $add);
    update('bookings', (int) $b['id'], ['extra_per_seat' => $extra]);
    $b = booking_recalc((int) $b['id']);
    $b = booking_set_status($b, 'requested', [], 'Customer added ' . money($add) . ' ' . unit_label($b) . ' (extra now ' . money($extra) . ') and asked again', 'customer');
    if (auto_mode_on()) return $b;   // the open board shows the new price to every Pilot
    notify_whatsapp((int) $b['id'], (string) cfg('owner.phone'), 'owner', "Customer added +" . money($add) . ' ' . unit_label($b) . " to {$b['ref']} (" . trip_line($b) . ')'
        . ($b['total_amount'] !== null ? '. New total ' . money($b['total_amount']) : '') . '. Please assign a Pilot. ' . admin_link($b), $b['ref']);
    owner_email($b, 'Customer increased the fare — please assign a Pilot', 'The customer added ' . money($add) . ' ' . unit_label($b) . ' to get the trip accepted faster.');
    return $b;
}

/* ---------------- Pilot live status (for admin) ---------------- */
/** Online / sharing location / offline, with when and a map link. */
function pilot_live_badge(array $pl): string {
    $loc = $pl['last_loc_at'] ? strtotime($pl['last_loc_at']) : 0;
    $map = $pl['last_lat'] ? ' · <a href="' . e(gmaps_link($pl['last_lat'], $pl['last_lng'])) . '" target="_blank" rel="noopener">map</a>' : '';
    if ($pl['online'] && $loc > time() - 600) return '<span class="badge green">📡 On a trip — sharing location</span><br><small class="small">' . e(time_ago($loc)) . $map . '</small>';
    if ($pl['online']) return '<span class="badge green">🟢 Online</span>' . (!empty($pl['online_at']) ? '<br><small class="small">since ' . e(date('d M, g:i A', strtotime($pl['online_at']))) . '</small>' : '');
    return '<span class="badge">⚪ Offline</span>' . ($loc ? '<br><small class="small">last seen ' . e(time_ago($loc)) . $map . '</small>' : '');
}
function time_ago(int $ts): string {
    $d = max(0, time() - $ts);
    return $d < 90 ? 'just now' : ($d < 3600 ? round($d / 60) . ' min ago' : ($d < 86400 ? round($d / 3600) . ' hr ago' : date('d M, g:i A', $ts)));
}
