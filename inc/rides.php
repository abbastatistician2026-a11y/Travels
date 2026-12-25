<?php
/*
 * Pilot rides: prices with UniGo's share, seat limits, optional seat selection,
 * passengers joining on the way, and the "Rides, prices & privacy" switches
 * (Admin → Site settings). Used by the website, the API and both apps.
 */

/* ---------------- Switches (Admin → Site settings → Rides, prices & privacy) ---------------- */
/** UniGo's share on top of a Pilot's price: ['type' => 'amt'|'pct', 'value' => n]. 0 = none (launch promotion). */
function commission_setting(): array {
    return ['type' => setting('commission_type', 'amt') === 'pct' ? 'pct' : 'amt', 'value' => max(0, (float) setting('commission_value', '0'))];
}
function commission_for(int $pilotFare): int {
    $c = commission_setting();
    if ($c['value'] <= 0 || $pilotFare <= 0) return 0;
    return $c['type'] === 'pct' ? (int) ceil($pilotFare * min(100, $c['value']) / 100) : (int) round($c['value']);
}
/** Price a passenger pays for a Pilot's price. Launch offer on → the Pilot's price (UniGo's share waived). */
function customer_price_for(int $pilotFare): int {
    if ($pilotFare <= 0) return 0;
    return promo_on() ? end9($pilotFare) : end9($pilotFare + commission_for($pilotFare));
}
/** Regular price shown crossed out during the launch offer, or null when there is nothing to show. Never called "commission". */
function regular_price_for(int $pilotFare, int $pay): ?int {
    if (!promo_on() || commission_for($pilotFare) <= 0) return null;
    $list = strike_price($pilotFare + commission_for($pilotFare));
    return $list - $pay >= 10 ? $list : null;
}
function auto_share_on(): bool { return setting('auto_share', '0') === '1'; }
function show_pilot_phone(): bool { return setting('show_pilot_phone', '0') === '1'; }
function seat_select_on(): bool { return setting('seat_select', '0') === '1'; }
/** UniGo's number for passengers while Pilot numbers are hidden. */
function support_phone(): string {   // "Call us" always rings the office landline (WhatsApp stays a separate button)
    foreach (contacts() as $c) if ($c['kind'] === 'phone' && preg_replace('/\D/', '', $c['value']) !== '') return digits_intl($c['value']);
    return (string) cfg('owner.phone');
}
/** How a passenger reaches the Pilot: the Pilot's number, or UniGo's while Pilot numbers are hidden. */
function pilot_phone_for_customer(?array $p): string { return $p && show_pilot_phone() ? (string) $p['phone'] : ''; }
function pilot_contact_en(array $p): string {
    return show_pilot_phone() && $p['phone'] ? show_phone($p['phone']) : 'call UniGo on ' . show_phone(support_phone()) . ' to reach your Pilot';
}
function pilot_contact_ta(array $p): string {
    return show_pilot_phone() && $p['phone'] ? show_phone($p['phone']) : 'பைலட்டை தொடர்பு கொள்ள UniGo-வை ' . show_phone(support_phone()) . ' கூப்பிடுங்க';
}

/* ---------------- Vehicles & seats ---------------- */
/** sedan / suv / tempo from a Pilot's vehicle text ("Sedan (4 seats)", "Innova / MUV", …). */
function vehicle_class(string $type): string {
    $t = strtolower($type);
    if (str_contains($t, 'tempo') || str_contains($t, 'traveller')) return 'tempo';
    if (preg_match('/suv|innova|muv|ertiga|xylo|marazzo|carens|7 seat|6.?7/', $t)) return 'suv';
    if ($t === '') return 'suv';   // not filled in yet: allow up to 7
    return 'sedan';
}
/** Most passenger seats: Sedan 4, SUV 7 (Tempo Traveller 12). */
function vehicle_max_seats(string $type): int { return ['sedan' => 4, 'suv' => 7, 'tempo' => 12][vehicle_class($type)]; }

/** Seat maps for seat selection (passenger seats only; the driver's seat is not listed). */
const SEAT_LAYOUTS = [
    'sedan' => ['F' => 'Front', 'BL' => 'Back left', 'BM' => 'Back middle', 'BR' => 'Back right'],
    'suv'   => ['F' => 'Front', 'ML' => 'Middle left', 'MM' => 'Middle centre', 'MR' => 'Middle right', 'BL' => 'Back left', 'BM' => 'Back centre', 'BR' => 'Back right'],
];
const SEAT_LAYOUTS_TA = ['F' => 'முன்', 'BL' => 'பின் இடது', 'BM' => 'பின் நடு', 'BR' => 'பின் வலது', 'ML' => 'நடு இடது', 'MM' => 'நடு மையம்', 'MR' => 'நடு வலது'];
function seat_layout(string $vehicleType): ?array { return SEAT_LAYOUTS[vehicle_class($vehicleType)] ?? null; }

/** The Pilot's own price per seat code, when seat selection is on and the ride has seat prices. */
function ride_seat_prices(array $ride): ?array {
    if (!seat_select_on() || empty($ride['seat_prices'])) return null;
    $p = json_decode((string) $ride['seat_prices'], true);
    if (!is_array($p)) return null;
    $out = [];
    foreach ($p as $k => $v) if (is_string($k) && (int) $v > 0) $out[$k] = (int) $v;
    return $out ?: null;
}
/** Seat codes already booked on a ride. */
function ride_taken_seats(int $rideId): array {
    $taken = [];
    foreach (rows("SELECT seat_codes FROM bookings WHERE ride_id = ? AND status <> 'cancelled' AND seat_codes IS NOT NULL", [$rideId]) as $r) {
        foreach (explode(',', (string) $r['seat_codes']) as $c) if ($c !== '') $taken[$c] = true;
    }
    return array_keys($taken);
}
/** Clean "F,BL" seat input against the layout. */
function seat_codes_clean(string $in, array $layout): array {
    $codes = array_values(array_unique(array_filter(array_map('trim', explode(',', strtoupper($in))))));
    return array_values(array_filter($codes, fn($c) => isset($layout[$c])));
}
/** Pilot seat prices from a form: ['F' => '900', ...] → JSON (only seats with a price ≥ ₹100). */
function seat_prices_from_input(array $in, string $vehicleType): ?string {
    $layout = seat_layout($vehicleType);
    if (!$layout) return null;
    $out = [];
    foreach ($layout as $code => $_) if (isset($in[$code]) && (int) $in[$code] >= 100) $out[$code] = min(100000, (int) $in[$code]);
    return $out ? json_encode($out) : null;
}

/* ---------------- Joining a ride on the way ---------------- */
/** Customer price for a Pilot amount on this ride, keeping the margin the owner set when publishing it. */
function ride_customer_price(array $ride, int $pilotAmount): int {
    $pf = (int) $ride['pilot_fare']; $cf = (int) ($ride['fare_per_seat'] ?? 0);
    if ($pf > 0 && $cf > 0) return end9((int) (round($pilotAmount * $cf / $pf / 10) * 10));
    return customer_price_for($pilotAmount);
}
function round10(float $n): int { return (int) (round($n / 10) * 10); }
function ride_points(array $ride): array { return [place_point($ride['from_place']), place_point($ride['to_place'])]; }
/** Where a point lies against the straight line start → end: [km from that stretch, position (0 = start, 1 = end)]. */
function route_gap(array $p, array $a, array $b): array {
    $kx = 111.32 * cos(deg2rad(($a[0] + $b[0]) / 2)); $ky = 110.57;
    $bx = ($b[1] - $a[1]) * $kx; $by = ($b[0] - $a[0]) * $ky; $px = ($p[1] - $a[1]) * $kx; $py = ($p[0] - $a[0]) * $ky;
    $l2 = $bx * $bx + $by * $by; $t = $l2 > 0 ? ($px * $bx + $py * $by) / $l2 : 0.0; $c = max(0.0, min(1.0, $t));
    return [sqrt(($px - $c * $bx) ** 2 + ($py - $c * $by) ** 2), $t];
}
/** True unless the ride's ends are known and the pin is more than PIN_RADIUS_KM from the way between them. */
function pin_on_route(array $ride, ?float $lat, ?float $lng): bool {
    [$a, $b] = ride_points($ride);
    return $lat === null || $lng === null || !$a || !$b || route_gap([$lat, $lng], $a, $b)[0] <= PIN_RADIUS_KM;
}
/** Approximate road km of the whole ride. */
function ride_km(array $ride): ?int {
    if (!empty($ride['ride_km'])) return (int) $ride['ride_km'];
    [$a, $b] = ride_points($ride);
    return $a && $b ? max(1, road_km($a[0], $a[1], $b[0], $b[1])) : null;
}

/**
 * Price and checks for booking a ride from $from to $to (all of it or a part on the way).
 * $pts: optional exact pins [pickup lat, lng, drop lat, lng]. $seatCodes: seats picked (seat selection), '*' = preview.
 * @return array ok, error, field, part, km, ratio, unit (customer per seat), pilot (Pilot per seat),
 *               list, seats_fare, seats_pilot, seats (count), seat_codes
 */
function ride_quote(array $ride, string $from, string $to, int $seats, array $pts = [], string $seatCodes = ''): array {
    $from = trim($from) === '' ? $ride['from_place'] : trim($from);
    $to = trim($to) === '' ? $ride['to_place'] : trim($to);
    $out = ['ok' => true, 'error' => '', 'field' => '', 'part' => false, 'km' => ride_km($ride), 'ratio' => 1.0, 'from' => $from, 'to' => $to];
    $fail = fn(string $field, string $msg) => ['ok' => false, 'field' => $field, 'error' => $msg] + $out;
    $full = place_key($from) === place_key($ride['from_place']) && place_key($to) === place_key($ride['to_place']);
    if (!$full) {
        if (place_key($from) === place_key($to)) return $fail('to', 'From and To cannot be the same');
        [$a, $b] = ride_points($ride);
        [$pLat, $pLng, $dLat, $dLng] = array_pad(array_map(fn($x) => is_numeric($x) && (float) $x != 0.0 ? (float) $x : null, $pts), 4, null);
        $p = $pLat !== null ? [$pLat, $pLng] : (place_key($from) === place_key($ride['from_place']) ? $a : place_point($from));
        $q = $dLat !== null ? [$dLat, $dLng] : (place_key($to) === place_key($ride['to_place']) ? $b : place_point($to));
        if (!$a || !$b) return $fail('from', 'This ride can only be booked for the whole trip. Please call UniGo for a pickup on the way.');
        if (!$p) return $fail('from', 'We could not find this pickup town. Pick it from the list.');
        if (!$q) return $fail('to', 'We could not find this drop town. Pick it from the list.');
        $total = max(1, road_km($a[0], $a[1], $b[0], $b[1]));
        $pq = road_km($p[0], $p[1], $q[0], $q[1]);
        // On the way = within PIN_RADIUS_KM of the stretch from the ride's start to its end, pickup before drop.
        [$pGap, $pAt] = route_gap($p, $a, $b); [$qGap, $qAt] = route_gap($q, $a, $b);
        $where = "within " . PIN_RADIUS_KM . " km of the Pilot's route ({$ride['from_place']} → {$ride['to_place']}).";
        if ($pGap > PIN_RADIUS_KM) return $fail('from', 'Choose a pickup ' . $where);
        if ($qGap > PIN_RADIUS_KM) return $fail('to', 'Choose a drop ' . $where);
        if ($pAt >= $qAt) return $fail('to', 'Your drop must come after your pickup on this route.');
        $out['part'] = true; $out['km'] = max(1, $pq); $out['ratio'] = min(1.0, max(0.05, $pq / $total));
    }
    // Seats: number, or the exact seats when seat selection is on.
    $max = min((int) $ride['seats_left'], vehicle_max_seats((string) ($ride['vehicle_type'] ?? '')));
    $prices = ride_seat_prices($ride);
    $layout = $prices ? seat_layout((string) ($ride['vehicle_type'] ?? '')) : null;
    $minFare = max(50, min_fare('share'));
    $unitPilot = $full ? (int) $ride['pilot_fare'] : max($minFare, round10((int) $ride['pilot_fare'] * $out['ratio']));
    $unitCust = $full ? (int) ($ride['fare_per_seat'] ?: customer_price_for((int) $ride['pilot_fare'])) : max($minFare, ride_customer_price($ride, $unitPilot));
    $out += ['unit' => $unitCust, 'pilot' => $unitPilot, 'seats_fare' => null, 'seats_pilot' => null, 'seat_codes' => null, 'seats' => $seats];
    if ($prices && $layout && $seatCodes !== '*') {   // '*' = a preview before seats are picked
        $codes = seat_codes_clean($seatCodes, $layout);
        $taken = ride_taken_seats((int) $ride['id']);
        if (!$codes) return $fail('seats', 'Choose your seat(s)');
        foreach ($codes as $c) {
            if (!isset($prices[$c])) return $fail('seats', 'Seat ' . $layout[$c] . ' is not offered on this ride');
            if (in_array($c, $taken, true)) return $fail('seats', 'Seat ' . $layout[$c] . ' was just taken. Please choose another.');
        }
        $sp = 0; $sc = 0;
        foreach ($codes as $c) {
            $pp = $full ? $prices[$c] : max($minFare, round10($prices[$c] * $out['ratio']));
            $sp += $pp; $sc += $full ? ride_customer_price($ride, $prices[$c]) : max($minFare, ride_customer_price($ride, $pp));
        }
        $out['seats'] = count($codes); $out['seat_codes'] = implode(',', $codes);
        $out['seats_pilot'] = $sp; $out['seats_fare'] = $sc;
        $out['pilot'] = (int) round($sp / count($codes)); $out['unit'] = (int) round($sc / count($codes));
    }
    if ($out['seats'] < 1 || $out['seats'] > $max) return $fail('seats', 'Only ' . $max . ' seat(s) can be booked on this ride');
    $out['list'] = $full && !$prices ? regular_price_for($unitPilot, $unitCust) : null;
    return $out;
}

/** Published rides that pass from → to (for "A Pilot is going your way"). */
function rides_along(string $from, string $to, int $limit = 3): array {
    if (mb_strlen(trim($from)) < 2 || mb_strlen(trim($to)) < 2) return [];
    $out = [];
    foreach (rides_published(30) as $r) {
        $q = ride_quote($r, $from, $to, 1, [], '*');
        if (!$q['ok']) continue;
        $out[] = ride_json($r) + ['quote' => ['from' => $q['from'], 'to' => $q['to'], 'part' => $q['part'], 'unit' => $q['unit'], 'km' => $q['km']]];
        if (count($out) >= $limit) break;
    }
    return $out;
}

/** A ride as JSON for the apps / website. */
function ride_json(array $r): array {
    $prices = ride_seat_prices($r);
    $layout = seat_layout((string) ($r['vehicle_type'] ?? ''));
    $seats = null;
    if ($prices && $layout) {
        $taken = ride_taken_seats((int) $r['id']);
        $seats = [];
        foreach ($layout as $code => $label) {
            if (!isset($prices[$code])) continue;
            $seats[] = ['code' => $code, 'label' => $label, 'label_ta' => SEAT_LAYOUTS_TA[$code] ?? $label,
                'price' => ride_customer_price($r, $prices[$code]), 'taken' => in_array($code, $taken, true)];
        }
    }
    $fare = (int) ($r['fare_per_seat'] ?: customer_price_for((int) $r['pilot_fare']));
    return ['id' => (int) $r['id'], 'from' => $r['from_place'], 'to' => $r['to_place'], 'date' => $r['ride_date'], 'time' => $r['ride_time'],
        'fare' => $fare, 'list' => regular_price_for((int) $r['pilot_fare'], $fare), 'seats_left' => (int) $r['seats_left'],
        'max_seats' => min((int) $r['seats_left'], vehicle_max_seats((string) ($r['vehicle_type'] ?? ''))),
        'pilot' => $r['pilot_name'] ?? '', 'vehicle' => $r['vehicle_type'] ?? '', 'car_photo' => photo_url($r['car_photo'] ?? null),
        'seat_map' => $seats, 'along' => true];
}

/* ---------------- After a ride booking ---------------- */
/**
 * Auto-share (Admin switch): a priced booking on a Pilot's ride is matched to that Pilot at once —
 * the Pilot gets the passenger's details and the passenger gets the Pilot's details.
 */
function ride_auto_match(array $b): array {
    if (!(auto_share_on() || auto_mode_on()) || !$b['ride_id'] || $b['pilot_id'] || $b['total_amount'] === null || ($b['seg_status'] ?? '') === 'pending'
        || !in_array($b['status'], ['requested', 'confirmed'], true)) return $b;
    $ride = ride_get((int) $b['ride_id']);
    $pl = $ride ? row("SELECT * FROM pilots WHERE id = ? AND status = 'approved'", [$ride['pilot_id']]) : null;
    if (!$pl) return $b;
    $b = booking_set_status($b, 'matched', ['pilot_id' => $pl['id']], 'Details shared automatically with Pilot ' . $pl['name'] . ' (ride #' . $ride['id'] . ')', 'system');
    notify_matched($b);
    if (is_cash($b)) $b = confirm_cash($b, 'system');
    return $b;
}

/** Tell the Pilot (and the owner) that a passenger wants to join their ride on the way. */
function notify_seg_request(array $b, array $ride): void {
    $pl = row('SELECT * FROM pilots WHERE id = ?', [$ride['pilot_id']]);
    if (!$pl) return;
    $per = money((int) $b['pilot_fare']) . ' per seat';
    $ref = booking_ref_in_hand($b);
    $refEn = $ref ? ' (normal: ' . money($ref) . ')' : ''; $refTa = $ref ? ' (சாதாரண விலை: ' . money($ref) . ')' : '';
    $own = $b['fare_mode'] === 'offer';
    $part = !empty($b['seg_km']);
    notify_whatsapp((int) $b['id'], $pl['phone'], 'pilot', bi(
        ($part ? "A passenger wants to join your ride {$ride['from_place']} → {$ride['to_place']} on the way: {$b['from_place']} → {$b['to_place']} (~{$b['seg_km']} km)"
               : "A passenger wants your ride {$ride['from_place']} → {$ride['to_place']}") . ", {$b['seats']} seat(s). "
            . ($own ? "They offer: $per in your hand$refEn." : "Price for you: $per in hand.") . ' Please accept or change the price in the Pilot app.',
        ($part ? "உங்க ட்ரிப் {$ride['from_place']} → {$ride['to_place']}-ல வழியில ஒருத்தர் ஏறணும்னு கேக்குறாங்க: {$b['from_place']} → {$b['to_place']} (~{$b['seg_km']} கி.மீ)"
               : "உங்க ட்ரிப் {$ride['from_place']} → {$ride['to_place']}-க்கு ஒருத்தர் கேக்குறாங்க") . ", {$b['seats']} சீட். "
            . ($own ? "அவங்க சொல்ற விலை: உங்க கையில $per$refTa." : "உங்களுக்கு: கையில $per.") . ' பைலட் ஆப்ல ஓகே பண்ணுங்க இல்லன்னா விலையை மாத்துங்க.'
    ) . "\n" . url('pilot/?tab=rides'), $b['ref']);
}

/** Pilot accepts (or edits) the price for a passenger joining on the way. $pilotFare = per seat for the Pilot, or null to keep it. */
function seg_price_set(array $b, array $pilot, ?int $pilotFare): array {
    $ride = ride_get((int) $b['ride_id']);
    $upd = ['seg_status' => 'approved', 'fare_mode' => 'fixed'];
    if ($pilotFare !== null) {
        $cust = $ride ? ride_customer_price($ride, $pilotFare) : customer_price_for($pilotFare);
        $upd += ['pilot_fare' => $pilotFare, 'fare_per_seat' => $cust];
        if ($b['seats_fare'] !== null) $upd += ['seats_fare' => $cust * units($b), 'seats_pilot' => $pilotFare * units($b)];
    }
    update('bookings', (int) $b['id'], $upd);
    $b = booking_recalc((int) $b['id']);
    booking_log((int) $b['id'], $b['status'], 'Pilot ' . $pilot['name'] . ($pilotFare !== null ? ' set the price to ' . money($pilotFare) . ' per seat' : ' accepted the price'), 'pilot');
    notify_customer($b, bi("Good news: the Pilot accepted your booking {$b['ref']} (" . trip_line($b) . '). Fare: ' . money($b['total_amount']) . '.',
        "நல்ல செய்தி: பைலட் ஓகே சொல்லிட்டாங்க ({$b['ref']}). கட்டணம்: " . money($b['total_amount']) . '.') . "\n" . booking_link($b),
        'Pilot accepted / பைலட் ஒப்புக்கொண்டார்');
    notify_whatsapp((int) $b['id'], (string) cfg('owner.phone'), 'owner', "Pilot {$pilot['name']} accepted on-the-way booking {$b['ref']} at " . money($b['total_amount']) . '. ' . admin_link($b), $b['ref']);
    return ride_auto_match($b);
}
/** Pilot cannot pick up this passenger on the way. */
function seg_decline(array $b, array $pilot): array {
    $b = booking_cancel($b, 'pilot', 'Pilot ' . $pilot['name'] . ' cannot pick up on the way', 100);
    return $b;
}
/** Bookings on this Pilot's rides that wait for the Pilot to accept the on-the-way price. */
function seg_requests(int $pilotId): array {
    return rows("SELECT b.*, r.from_place AS ride_from, r.to_place AS ride_to, r.pilot_fare AS ride_pilot_fare FROM bookings b JOIN rides r ON r.id = b.ride_id
        WHERE r.pilot_id = ? AND b.seg_status = 'pending' AND b.status IN ('requested','confirmed') ORDER BY b.travel_date, b.id", [$pilotId]);
}
/** The Pilot's total for a booking (exact seat prices when seats were picked). */
function pilot_total(array $b): int {
    return $b['seats_pilot'] !== null && $b['seats_pilot'] !== '' ? (int) $b['seats_pilot'] : (int) $b['pilot_fare'] * units($b);
}

/* ---------------- Pilot sign-up (website + Pilot app) ---------------- */
const PILOT_VEHICLES = ['Sedan (4 seats)', 'SUV (6–7 seats)', 'Innova / MUV', 'Tempo Traveller'];
/**
 * Pilot application: only name + mobile are required. Everything else is optional but helps
 * the admin verify the Pilot by hand (Admin → Pilots). Optional fields are checked only when filled in.
 * $in keys: name, phone, town, address, vehicle, vehicle_no, vehicle_model, vehicle_color, licence, licence_expiry,
 *           rc_no, insurance_expiry, experience, notes
 * @return array [row for the pilots table, errors]
 */
function pilot_application(array $in): array {
    $s = fn(string $k) => trim((string) ($in[$k] ?? ''));
    $e = [];
    $phone = norm_phone($s('phone'));
    if (mb_strlen($s('name')) < 2) $e['name'] = 'Enter your name';
    if (!$phone) $e['phone'] = 'Enter a valid 10-digit mobile number';
    elseif (val('SELECT 1 FROM pilots WHERE phone = ?', [$phone])) $e['phone'] = 'This number is already registered as a Pilot. Please log in or call UniGo.';
    $veh = $s('vehicle');
    if ($veh !== '' && !in_array($veh, PILOT_VEHICLES, true)) $e['vehicle'] = 'Choose a vehicle';
    $vno = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $s('vehicle_no')));
    if ($vno !== '' && !preg_match('/^[A-Z]{2}\d{1,2}[A-Z]{0,3}\d{1,4}$/', $vno)) $e['vehicle_no'] = 'Vehicle number looks wrong (like TN31AB1234) — or leave it empty';
    $dl = strtoupper(mb_substr(preg_replace('/\s+/', '', $s('licence')), 0, 30));
    if ($dl !== '' && strlen(preg_replace('/\W/', '', $dl)) < 8) $e['licence'] = 'Licence number looks too short — or leave it empty';
    $exp = $s('experience');
    if ($exp !== '' && (!ctype_digit($exp) || (int) $exp > 50)) $e['experience'] = 'Years of experience: 0–50 — or leave it empty';
    $date = function (string $k) use ($s, &$e): ?string {
        $d = $s($k);
        if ($d === '') return null;
        if (!valid_date($d)) { $e[$k] = 'Choose a valid date — or leave it empty'; return null; }
        return $d;
    };
    $row = [
        'phone' => $phone, 'name' => mb_substr($s('name'), 0, 100), 'town' => mb_substr($s('town'), 0, 80), 'address' => mb_substr($s('address'), 0, 255),
        'vehicle_type' => $veh, 'vehicle_no' => $vno, 'vehicle_model' => mb_substr($s('vehicle_model'), 0, 60), 'vehicle_color' => mb_substr($s('vehicle_color'), 0, 30),
        'licence_no' => $dl, 'licence_expiry' => $date('licence_expiry'), 'rc_no' => strtoupper(mb_substr($s('rc_no'), 0, 30)),
        'insurance_expiry' => $date('insurance_expiry'), 'experience' => (int) $exp, 'notes' => mb_substr($s('notes'), 0, 500),
        'status' => 'pending', 'created_at' => now(),
    ];
    return [$row, $e];
}
/** Tell the owner about a new Pilot application (to verify by hand). */
function notify_pilot_application(array $row, string $email, string $via): void {
    $missing = array_keys(array_filter(['vehicle' => $row['vehicle_type'], 'vehicle number' => $row['vehicle_no'], 'licence' => $row['licence_no']], fn($x) => $x === ''));
    notify_email(null, (string) cfg('owner.email'), 'owner', "[UniGo] New Pilot application ($via) — " . $row['name'],
        email_layout('New Pilot application — please verify', email_table(array_filter([
            'Name' => $row['name'], 'Mobile' => show_phone($row['phone']), 'Email' => $email, 'Town' => $row['town'], 'Address' => $row['address'],
            'Vehicle' => trim($row['vehicle_type'] . ' ' . $row['vehicle_no'] . ' ' . $row['vehicle_model'] . ' ' . $row['vehicle_color']),
            'Licence' => trim($row['licence_no'] . ($row['licence_expiry'] ? ' (valid till ' . $row['licence_expiry'] . ')' : '')),
            'RC' => $row['rc_no'], 'Insurance till' => (string) $row['insurance_expiry'], 'Experience' => $row['experience'] ? $row['experience'] . ' years' : '',
            'Note' => $row['notes'], 'Not given yet' => implode(', ', $missing),
        ], fn($x) => $x !== '')) . '<p><a href="' . e(url('admin/pilots.php')) . '">Verify and approve in admin</a></p>'));
    notify_whatsapp(null, (string) cfg('owner.phone'), 'owner', "New Pilot application ($via): {$row['name']}, " . show_phone($row['phone'])
        . ($row['vehicle_no'] ? ", {$row['vehicle_no']}" : '') . '. Verify: ' . url('admin/pilots.php'));
}

/* ---------------- Prices both ways (customer "total payable" ⇄ Pilot "in hand") ---------------- */
/**
 * What the Pilot gets in hand for a price the customer pays (the reverse of customer_price_for()).
 * Launch offer on → the same amount. Otherwise UniGo's share is taken off. Pilots never see the word "commission".
 */
function pilot_amount_for(int $customerAmount): int {
    if ($customerAmount <= 0) return 0;
    if (promo_on()) return $customerAmount;
    $c = commission_setting();
    if ($c['value'] <= 0) return $customerAmount;
    $n = $c['type'] === 'pct' ? (int) floor($customerAmount / (1 + min(100, $c['value']) / 100) + 1e-6) : $customerAmount - (int) round($c['value']);
    return max(0, $n);
}
/**
 * The normal (reference) price for a trip: 'pay' = total payable per seat/cab for the passenger,
 * 'pilot' = in hand for the Pilot. Null values when there is no normal price for this trip.
 */
function ref_prices(string $type, string $from, string $to, array $pts = [], ?string $airport = null, string $veh = 'sedan', bool $ret = false, string $pkg = ''): array {
    $tp = trip_price($type, $from, $to, $pkg, $pts, $airport, $veh, $ret);
    $pay = in_array($tp['mode'], ['fixed', 'estimate'], true) ? (int) $tp['pay'] : null;
    $pilot = route_pilot_fare($tp['route'] ?? null, $type);
    if ($pay !== null) $pilot = $pilot === null ? pilot_amount_for($pay) : min($pilot, $pay);
    return ['pay' => $pay, 'pilot' => $pilot, 'km' => $tp['km'] ?? null, 'mode' => $tp['mode']];
}
/** In hand per seat/cab for the Pilot on a booking (what the customer pays, without UniGo's share). */
function booking_in_hand(array $b): ?int {
    if ($b['pilot_fare'] !== null && $b['pilot_fare'] !== '') return (int) $b['pilot_fare'] + pilot_amount_for((int) $b['extra_per_seat']);
    if ($b['fare_per_seat'] === null || $b['fare_per_seat'] === '') return null;
    return pilot_amount_for((int) $b['fare_per_seat'] + (int) $b['extra_per_seat']);
}
/** Normal price for a booking, for the Pilot (in hand). */
function booking_ref_in_hand(array $b): ?int {
    if (empty($b['ref_fare'])) return null;
    if ($b['ride_id'] && ($r = ride_get((int) $b['ride_id']))) {   // on a ride: the Pilot's own price, in proportion for a part
        $pf = (int) $r['pilot_fare']; $cf = (int) ($r['fare_per_seat'] ?: customer_price_for($pf));
        if ($pf > 0 && $cf > 0) return round10((int) $b['ref_fare'] * $pf / $cf);
    }
    return pilot_amount_for((int) $b['ref_fare']);
}

/* ---------------- More switches ---------------- */
/** Pilots see the passenger's name and number (off = hidden; the Pilot calls UniGo). */
function show_passenger_details(): bool { return setting('show_passenger_details', '0') === '1'; }
/** How a Pilot reaches the passenger: name + number when allowed, otherwise through UniGo. */
function passenger_contact_en(array $c): string {
    return show_passenger_details() ? "Passenger: {$c['name']}, " . show_phone($c['phone']) : 'Passenger details are private — call UniGo on ' . show_phone(support_phone()) . ' to reach them';
}
function passenger_contact_ta(array $c): string {
    return show_passenger_details() ? "பயணி: {$c['name']}, " . show_phone($c['phone']) : 'பயணியை கூப்பிடணும்னா UniGo-க்கு ' . show_phone(support_phone()) . ' கால் பண்ணுங்க';
}
/** "Guide me" price tips for Pilots (hidden until the admin turns it on). */
function pilot_guide_on(): bool { return setting('pilot_guide', '0') === '1'; }

/* ---------------- Pilot money: stats, expenses, profit ---------------- */
const EXPENSE_KINDS = ['diesel' => 'Diesel / fuel', 'maintenance' => 'Service / repair', 'toll' => 'Toll / parking', 'food' => 'Food', 'other' => 'Other'];
const EXPENSE_KINDS_TA = ['diesel' => 'டீசல் / பெட்ரோல்', 'maintenance' => 'சர்வீஸ் / ரிப்பேர்', 'toll' => 'டோல் / பார்க்கிங்', 'food' => 'சாப்பாடு', 'other' => 'மத்தது'];

/** Trips done, passengers picked, earnings, overall rating, expenses and profit. $since = 'Y-m-d' or null for all time. */
function pilot_stats(int $pid, ?string $since = null): array {
    $w = $since ? ' AND b.completed_at >= ?' : '';
    $args = $since ? [$pid, $since . ' 00:00:00'] : [$pid];
    $done = rows("SELECT b.* FROM bookings b WHERE b.pilot_id = ? AND b.status = 'completed'$w", $args);
    $trips = []; $pax = 0; $earn = 0;
    foreach ($done as $b) {
        $trips[$b['ride_id'] ? 'r' . $b['ride_id'] : 'b' . $b['id']] = true;
        $pax += $b['trip_type'] === 'full' ? max(1, (int) $b['seats']) : units($b);
        $earn += pilot_total($b);
    }
    $exp = (int) val('SELECT COALESCE(SUM(amount),0) FROM pilot_expenses WHERE pilot_id = ?' . ($since ? ' AND spent_on >= ?' : ''), $since ? [$pid, $since] : [$pid]);
    $rt = row('SELECT AVG(pilot_rating) AS a, COUNT(*) AS n FROM feedback WHERE pilot_id = ?', [$pid]);
    return ['rides' => count($trips), 'passengers' => $pax, 'earned' => $earn, 'expenses' => $exp, 'profit' => $earn - $exp,
        'rating' => $rt && $rt['a'] !== null ? round((float) $rt['a'], 1) : null, 'ratings' => (int) ($rt['n'] ?? 0)];
}
function pilot_expenses_list(int $pid, int $limit = 40): array {
    return array_map(fn($x) => ['id' => (int) $x['id'], 'kind' => $x['kind'], 'label' => EXPENSE_KINDS[$x['kind']] ?? $x['kind'],
        'label_ta' => EXPENSE_KINDS_TA[$x['kind']] ?? $x['kind'], 'amount' => (int) $x['amount'], 'note' => $x['note'], 'date' => $x['spent_on'],
        'booking_id' => $x['booking_id'] ? (int) $x['booking_id'] : null],
        rows("SELECT * FROM pilot_expenses WHERE pilot_id = ? ORDER BY spent_on DESC, id DESC LIMIT $limit", [$pid]));
}
/** Add an expense. @return string error or '' */
function pilot_expense_add(int $pid, array $in): string {
    $kind = array_key_exists($in['kind'] ?? '', EXPENSE_KINDS) ? $in['kind'] : '';
    $amt = (int) ($in['amount'] ?? 0);
    $date = (string) ($in['date'] ?? '') ?: date('Y-m-d');
    if ($kind === '') return 'Choose what you spent on';
    if ($amt < 1 || $amt > 500000) return 'Enter the amount';
    if (!valid_date($date) || $date > date('Y-m-d') || $date < date('Y-m-d', strtotime('-1 year'))) return 'Choose a date in the last year';
    $bid = (int) ($in['booking_id'] ?? 0);
    if ($bid && !val('SELECT 1 FROM bookings WHERE id = ? AND pilot_id = ?', [$bid, $pid])) $bid = 0;
    if (rate_limited('pexp:' . $pid, 60, 86400)) return 'Too many entries today';
    insert('pilot_expenses', ['pilot_id' => $pid, 'booking_id' => $bid ?: null, 'kind' => $kind, 'amount' => $amt,
        'note' => mb_substr(trim((string) ($in['note'] ?? '')), 0, 150), 'spent_on' => $date, 'created_at' => now()]);
    return '';
}
function pilot_expense_delete(int $pid, int $id): void { q('DELETE FROM pilot_expenses WHERE id = ? AND pilot_id = ?', [$id, $pid]); }

/** Pilot rates the passenger(s) of a completed trip (only UniGo sees it). @return string error or '' */
function pilot_rate_passenger(int $pid, int $bookingId, int $stars, string $note): string {
    $b = row("SELECT * FROM bookings WHERE id = ? AND pilot_id = ? AND status = 'completed'", [$bookingId, $pid]);
    if (!$b) return 'You can rate after the trip is completed.';
    if ($b['passenger_rating'] !== null) return 'Already rated. Thank you!';
    if ($stars < 1 || $stars > 5) return 'Choose 1 to 5 stars';
    update('bookings', $bookingId, ['passenger_rating' => $stars, 'passenger_note' => mb_substr(trim($note), 0, 255)]);
    if ($stars <= 2) notify_whatsapp($bookingId, (string) cfg('owner.phone'), 'owner', "Pilot gave a low passenger rating ($stars★) on {$b['ref']}: " . mb_substr($note, 0, 150) . '. ' . admin_link($b), $b['ref']);
    return '';
}
/** Average passenger rating of a customer (admin only). */
function customer_rating(int $customerId): ?float {
    $v = val('SELECT AVG(passenger_rating) FROM bookings WHERE customer_id = ? AND passenger_rating IS NOT NULL', [$customerId]);
    return $v === null ? null : round((float) $v, 1);
}

/** Completed trips the Pilot can still rate / add expenses to (no passenger names). */
function pilot_done_list(int $pid, int $limit = 20): array {
    return array_map(fn($b) => ['id' => (int) $b['id'], 'ref' => $b['ref'], 'from' => $b['from_place'], 'to' => $b['to_place'], 'date' => $b['travel_date'],
        'seats' => (int) $b['seats'], 'earned' => pilot_total($b), 'can_rate' => $b['passenger_rating'] === null && strtotime((string) $b['completed_at']) > time() - 14 * 86400,
        'rated' => $b['passenger_rating'] !== null ? (int) $b['passenger_rating'] : null],
        rows("SELECT * FROM bookings WHERE pilot_id = ? AND status = 'completed' ORDER BY completed_at DESC LIMIT $limit", [$pid]));
}

/** The Pilot's last prices per route (to reuse and edit when offering a new ride). */
function pilot_saved_prices(int $pid): array {
    $out = [];
    foreach (rows('SELECT from_place, to_place, pilot_fare, seat_prices, seats_total FROM rides WHERE pilot_id = ? ORDER BY id DESC LIMIT 60', [$pid]) as $r) {
        $k = place_key($r['from_place']) . '>' . place_key($r['to_place']);
        if (isset($out[$k])) continue;
        $out[$k] = ['from' => $r['from_place'], 'to' => $r['to_place'], 'fare' => (int) $r['pilot_fare'], 'seats' => (int) $r['seats_total'],
            'seat_prices' => $r['seat_prices'] ? json_decode($r['seat_prices'], true) : null];
        if (count($out) >= 10) break;
    }
    return array_values($out);
}

/**
 * "Guide me": a suggested price per seat (in hand) for a ride, from the Pilot's own income and expenses
 * and what similar trips were done for. Shown only when the admin turns it on.
 */
function pilot_guide(int $pid, string $from, string $to, int $seats = 4): array {
    $ref = ref_prices('shared', $from, $to);
    $km = $ref['km'];
    $lines = []; $costP = null; $market = null;
    // 1) the Pilot's cost per km (last 90 days of expenses ÷ km driven on UniGo trips)
    $since = date('Y-m-d', strtotime('-90 days'));
    $exp = (int) val('SELECT COALESCE(SUM(amount),0) FROM pilot_expenses WHERE pilot_id = ? AND spent_on >= ?', [$pid, $since]);
    $kmDone = 0; $seen = [];
    foreach (rows("SELECT id, ride_id, seats, trip_type, est_km, seg_km FROM bookings WHERE pilot_id = ? AND status = 'completed' AND completed_at >= ?", [$pid, $since . ' 00:00:00']) as $b) {
        $k = $b['ride_id'] ? 'r' . $b['ride_id'] : 'b' . $b['id'];
        $seen[$k] = max($seen[$k] ?? 0, (int) ($b['est_km'] ?: $b['seg_km'] ?: (($b['ride_id'] && ($r = ride_get((int) $b['ride_id']))) ? ride_km($r) : 0)));
    }
    $kmDone = array_sum($seen);
    $trips = count($seen);
    $avgPax = $trips ? max(1.0, (float) val("SELECT COALESCE(SUM(seats),0) FROM bookings WHERE pilot_id = ? AND status = 'completed' AND completed_at >= ?", [$pid, $since . ' 00:00:00']) / $trips) : 3.0;
    $enough = $exp > 0 && $kmDone >= 200 && $trips >= 3;
    $costKm = $enough ? $exp / $kmDone : null;
    if ($costKm && $km) {
        $seatsUse = max(1, min($seats, (int) round($avgPax)));
        $cost = $costKm * $km;   // all your costs (return drive included) per km of UniGo trips
        $p = round10(($cost * 1.35) / $seatsUse);   // ~35% profit over your cost
        $costP = $p;
        $lines[] = ['en' => 'Your cost is about ₹' . number_format($costKm, 1) . "/km. With about $seatsUse passenger(s), ₹" . number_format($p) . ' per seat gives you a good profit.',
            'ta' => 'உங்க செலவு கி.மீ-க்கு சுமார் ₹' . number_format($costKm, 1) . ". சுமார் $seatsUse பேர் வந்தா, ஒரு சீட்டுக்கு ₹" . number_format($p) . ' வெச்சா நல்ல லாபம் கிடைக்கும்.'];
    }
    // 2) what similar trips were done for (all Pilots, last 180 days)
    $fk = place_key($from); $tk = place_key($to); $fares = [];
    foreach (rows("SELECT from_place, to_place, pilot_fare FROM bookings WHERE status = 'completed' AND pilot_fare IS NOT NULL AND trip_type <> 'full' AND completed_at >= ?", [date('Y-m-d', strtotime('-180 days')) . ' 00:00:00']) as $b) {
        if (place_key($b['from_place']) === $fk && place_key($b['to_place']) === $tk) $fares[] = (int) $b['pilot_fare'];
    }
    if (count($fares) >= 3) {
        sort($fares); $mid = $fares[intdiv(count($fares), 2)];
        $market = $mid;
        $lines[] = ['en' => 'Similar trips were done for about ₹' . number_format($mid) . ' per seat (in hand).', 'ta' => 'இதே ரூட்டுல சுமார் ₹' . number_format($mid) . ' ஒரு சீட்டுக்கு (கையில) போயிருக்கு.'];
    }
    // 3) the normal price
    if ($ref['pilot']) {
        $lines[] = ['en' => 'Normal price: ₹' . number_format($ref['pilot']) . ' per seat in hand.', 'ta' => 'சாதாரண விலை: ஒரு சீட்டுக்கு கையில ₹' . number_format($ref['pilot']) . '.'];
    }
    if (!$enough) $lines[] = ['en' => 'Add your diesel and other costs after each trip — the tips get better with more data.', 'ta' => 'ஒவ்வொரு ட்ரிப்புக்கும் டீசல், மத்த செலவுகளை போடுங்க — டேட்டா அதிகமானா டிப்ஸ் இன்னும் சரியா வரும்.'];
    // what passengers really pay on this route (or the normal price), but never below your cost + profit
    $s = $market ?: $ref['pilot'];
    if ($costP) $s = $s ? max($s, $costP) : $costP;
    if (!$s) return ['ok' => false, 'lines' => $lines ?: [['en' => 'Not enough data for this route yet.', 'ta' => 'இந்த ரூட்டுக்கு இன்னும் போதுமான டேட்டா இல்ல.']], 'km' => $km];
    $s = round10($s);
    return ['ok' => true, 'suggest' => $s, 'low' => round10($s * 0.9), 'high' => round10($s * 1.1), 'km' => $km,
        'passenger_pays' => customer_price_for($s), 'cost_km' => $costKm ? round($costKm, 1) : null, 'lines' => $lines, 'enough' => $enough];
}

/** Share pack for a Pilot's open ride: booking link + ready-made text for WhatsApp status, Instagram, Facebook. null = not shareable now. */
function ride_share(array $r): ?array {
    if ($r['status'] !== 'published' || (int) $r['seats_left'] < 1 || $r['ride_date'] < date('Y-m-d')) return null;
    if ($r['ride_date'] === date('Y-m-d') && $r['ride_time'] && strtotime($r['ride_date'] . ' ' . $r['ride_time']) < time()) return null;
    $link = url('book.php?ride=' . (int) $r['id']);
    $price = (int) $r['fare_per_seat'] ?: customer_price_for((int) $r['pilot_fare']);
    $when = date('D d M', strtotime($r['ride_date'])) . ($r['ride_time'] ? ', ' . date('g:i A', strtotime($r['ride_time'])) : '');
    $seats = (int) $r['seats_left'];
    $en = "🚕 Share taxi {$r['from_place']} → {$r['to_place']}\n📅 $when\n💺 $seats seat" . ($seats > 1 ? 's' : '') . ' left · ' . money($price) . "/seat\nBook your seat on UniGo 👉 $link";
    $ta = "🚕 ஷேர் டாக்ஸி {$r['from_place']} → {$r['to_place']}\n📅 $when\n💺 $seats சீட் மீதம் · ஒரு சீட் " . money($price) . "\nUniGo-வில் சீட் புக் பண்ணுங்க 👉 $link";
    return ['url' => $link, 'price' => $price, 'when' => $when, 'text' => $en, 'text_ta' => $ta];
}

/** Address for a map pin (OpenStreetMap). Cached on disk; '' if unknown. Short, readable: house/road, area, town. */
function reverse_address(float $lat, float $lng): string {
    if ($lat < 5 || $lat > 38 || $lng < 67 || $lng > 99) return '';
    $key = sprintf('%.4f,%.4f', $lat, $lng);
    $dir = __DIR__ . '/../storage/geo';
    $file = $dir . '/' . md5($key) . '.txt';
    if (is_file($file)) return (string) file_get_contents($file);
    $ctx = stream_context_create(['http' => ['timeout' => 6, 'header' => "User-Agent: UniGo-booking/1.0 (" . url('') . ")\r\nAccept-Language: en\r\n"]]);
    $j = @file_get_contents('https://nominatim.openstreetmap.org/reverse?format=jsonv2&zoom=18&addressdetails=1&lat=' . $lat . '&lon=' . $lng, false, $ctx);
    $d = $j ? json_decode($j, true) : null;
    if (!is_array($d) || empty($d['address'])) return '';
    $a = $d['address'];
    $parts = array_filter([
        trim(($a['house_number'] ?? '') . ' ' . ($a['road'] ?? ($a['pedestrian'] ?? ''))),
        $a['neighbourhood'] ?? ($a['suburb'] ?? ($a['quarter'] ?? '')),
        $a['village'] ?? ($a['town'] ?? ($a['city'] ?? ($a['county'] ?? ''))),
        $a['postcode'] ?? '',
    ], fn($x) => trim((string) $x) !== '');
    $addr = mb_substr(implode(', ', array_unique($parts)) ?: (string) ($d['display_name'] ?? ''), 0, 200);
    if ($addr !== '') { @mkdir($dir, 0775, true); @file_put_contents($file, $addr); }
    return $addr;
}
