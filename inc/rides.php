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
function support_phone(): string { return (string) cfg('owner.phone'); }
/** How a passenger reaches the Pilot: the Pilot's number, or UniGo's while Pilot numbers are hidden. */
function pilot_phone_for_customer(?array $p): string { return $p && show_pilot_phone() ? (string) $p['phone'] : ''; }
function pilot_contact_en(array $p): string {
    return show_pilot_phone() && $p['phone'] ? show_phone($p['phone']) : 'call UniGo on ' . show_phone(support_phone()) . ' to reach your Pilot';
}
function pilot_contact_ta(array $p): string {
    return show_pilot_phone() && $p['phone'] ? show_phone($p['phone']) : 'பைலட்டை தொடர்பு கொள்ள UniGo-வை ' . show_phone(support_phone()) . ' அழைக்கவும்';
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
        $ap = road_km($a[0], $a[1], $p[0], $p[1]); $pq = road_km($p[0], $p[1], $q[0], $q[1]); $qb = road_km($q[0], $q[1], $b[0], $b[1]);
        // On the way = the detour is small, and the pickup comes before the drop.
        if ($ap + $pq + $qb > $total * 1.3 + 15) return $fail('from', "This is not on the Pilot's route ({$ride['from_place']} → {$ride['to_place']}).");
        if ($ap >= road_km($a[0], $a[1], $q[0], $q[1])) return $fail('to', 'Your drop must come after your pickup on this route.');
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
    if (!auto_share_on() || !$b['ride_id'] || $b['pilot_id'] || $b['total_amount'] === null || ($b['seg_status'] ?? '') === 'pending'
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
    notify_whatsapp((int) $b['id'], $pl['phone'], 'pilot', bi(
        "A passenger wants to join your ride {$ride['from_place']} → {$ride['to_place']} on the way: {$b['from_place']} → {$b['to_place']} (~{$b['seg_km']} km), {$b['seats']} seat(s). Suggested price for you: $per. Please accept or change the price in the Pilot app.",
        "உங்கள் பயணம் {$ride['from_place']} → {$ride['to_place']}-ல் வழியில் ஒரு பயணி சேர விரும்புகிறார்: {$b['from_place']} → {$b['to_place']} (~{$b['seg_km']} கி.மீ), {$b['seats']} இருக்கை. உங்களுக்கான கட்டணம்: $per. பைலட் ஆப்பில் ஏற்கவும் அல்லது மாற்றவும்."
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
    notify_customer($b, bi("Good news: the Pilot accepted your pickup on the way for {$b['ref']} (" . trip_line($b) . '). Fare: ' . money($b['total_amount']) . '.',
        "நல்ல செய்தி: வழியில் உங்களை ஏற்றிக்கொள்ள பைலட் ஒப்புக்கொண்டார் ({$b['ref']}). கட்டணம்: " . money($b['total_amount']) . '.') . "\n" . booking_link($b),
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
