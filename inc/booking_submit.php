<?php
/*
 * Booking validation + creation, shared by the website (book.php) and the mobile apps (api/app.php),
 * so both follow exactly the same rules and prices.
 *  $v       form values (same keys as book.php); normalised in place
 *  $ride    a Pilot ride being booked, or null
 *  $emailOk fn(string $email): bool  — is this email verified for this person?
 *  $resolve fn(string $phone, string $name, string $email): array [customer|null, error]
 * @return array [errors, booking|null]
 */
function booking_submit(array &$v, ?array $ride, callable $emailOk, callable $resolve): array {
    $errors = [];
    $v['seats'] = (int) $v['seats'];
    // Landmark typed separately (the address itself comes from the map pin): kept with the address so the Pilot sees both.
    $lm = trim(preg_replace('/\s+/', ' ', (string) ($v['landmark'] ?? '')));
    if ($lm !== '' && !str_contains($v['address'], 'Landmark:')) $v['address'] = trim($v['address'], " ,") . ($v['address'] !== '' ? ' · ' : '') . 'Landmark: ' . mb_substr($lm, 0, 100);
    if (in_array($v['type'], ['shared', 'airport'], true)) {
        $v['type'] = in_array($v['share_kind'], ['drop', 'pickup'], true) ? 'airport' : 'shared';
        if ($v['type'] === 'airport') $v['dir'] = $v['share_kind'];
    }
    $type = array_key_exists($v['type'], TRIP_TYPES) ? $v['type'] : 'shared';
    if ($ride) {   // date & time come from the ride; From/To may be a part of the route (joining on the way)
        $type = 'shared'; $v['date'] = $ride['ride_date'];
        if (trim($v['from']) === '') $v['from'] = $ride['from_place'];
        if (trim($v['to']) === '') $v['to'] = $ride['to_place'];
        if ($ride['ride_time']) $v['time'] = substr((string) $ride['ride_time'], 0, 5);
    }


    // --- Where ---
    $from = mb_substr($v['from'], 0, 120);
    $to = mb_substr($v['to'], 0, 120);
    $airport = null; $dir = null;
    if ($type === 'airport') {
        $airport = array_key_exists($v['airport'], cfg('airports', [])) ? $v['airport'] : null;
        $dir = $v['dir'] === 'pickup' ? 'pickup' : 'drop';
        if (!$airport) $errors['airport'] = 'Choose an airport';
        if (mb_strlen($v['town']) < 2) $errors['town'] = 'Enter your town / area';
        [$from, $to] = $dir === 'drop' ? [$v['town'], airport_place((string) $airport)] : [airport_place((string) $airport), $v['town']];
        // Flight number is optional; flight date + time are needed to plan the pickup.
        $fn = strtoupper(preg_replace('/\s+/', '', $v['flight_no']));
        if ($fn !== '' && !preg_match('/^[A-Z0-9]{2,3}\d{1,5}$/', $fn)) $errors['flight_no'] = 'Check the flight number (e.g. 6E 1234) or leave it empty';
        if (!valid_date($v['flight_date'])) $errors['flight_date'] = $dir === 'drop' ? 'Enter the departure date' : 'Enter the arrival date';
        if (!valid_time($v['flight_time'])) $errors['flight_time'] = $dir === 'drop' ? 'Enter the departure time' : 'Enter the arrival time';
    } elseif ($type === 'tour') {
        $to = mb_substr($v['pkg'] ?: $v['to'], 0, 120);
        if (mb_strlen($to) < 2) $errors['pkg'] = 'Choose a tour package';
    }
    if (mb_strlen($from) < 2) $errors['from'] = 'Enter where you start from';
    if ($type !== 'tour' && $type !== 'airport' && mb_strlen($to) < 2) $errors['to'] = 'Enter your destination';
    if ($type !== 'tour' && strcasecmp(trim($from), trim($to)) === 0) $errors['to'] = 'From and To cannot be the same';

    // --- When ---
    if (!valid_date($v['date'])) $errors['date'] = 'Choose a date';
    if (!valid_time($v['time'])) $errors['time'] = 'Choose a pickup time';
    if (!$errors && strtotime($v['date'] . ' ' . $v['time']) < time() + 3600) $errors['time'] = 'Pickup must be at least 1 hour from now';
    if ($v['seats'] < 1 || $v['seats'] > 7) $errors['seats'] = 'Seats must be between 1 and 7';
    elseif ($type === 'full' && $v['vehicle'] !== 'suv' && $v['seats'] > 4) $errors['seats'] = 'A sedan takes up to 4 passengers. Choose SUV for 5 to 7.';
    // Airport: pickup must be BEFORE departure (drop) or AFTER arrival (pickup).
    if ($type === 'airport' && !array_intersect_key($errors, array_flip(['time', 'date', 'flight_date', 'flight_time']))
        && valid_date($v['date']) && valid_time($v['time']) && valid_date($v['flight_date']) && valid_time($v['flight_time'])) {
        $pickTs = strtotime($v['date'] . ' ' . $v['time']);
        $flightTs = strtotime($v['flight_date'] . ' ' . $v['flight_time']);
        if ($dir === 'drop' && $pickTs >= $flightTs) $errors['time'] = 'Pickup time must be before your flight departure time.';
        if ($dir === 'pickup' && $pickTs <= $flightTs) $errors['time'] = 'Pickup time must be after your flight arrival time.';
    }
    $airportPickup = $type === 'airport' && $dir === 'pickup';
    if (mb_strlen($v['address']) < 5) $errors['address'] = $airportPickup ? 'Enter your drop address / landmark' : 'Enter your pickup address / landmark';
    // Optional map points (only accepted inside India's bounding box).
    $pt = function (string $la, string $ln): array {
        $lat = is_numeric($la) ? (float) $la : null; $lng = is_numeric($ln) ? (float) $ln : null;
        return ($lat !== null && $lng !== null && $lat > 5 && $lat < 38 && $lng > 67 && $lng < 99) ? [round($lat, 7), round($lng, 7)] : [null, null];
    };
    [$aLat, $aLng] = $pt($v['addr_lat'], $v['addr_lng']);
    [$dLat, $dLng] = $pt($v['drop_lat'], $v['drop_lng']);
    // A pin must be around the place chosen for it (and, on a Pilot's ride, along the way).
    $startPlace = $type === 'airport' ? (string) $v['town'] : $from;
    foreach ([['address', $startPlace, $aLat, $aLng], ['drop_address', $type === 'airport' || $type === 'tour' ? '' : $to, $dLat, $dLng]] as [$field, $place, $la, $lo]) {
        if (!pin_near_place($place, $la, $lo))
            $errors[$field] = 'The map pin is more than ' . PIN_RADIUS_KM . ' km from ' . trim(preg_replace('/\s*\(?\d{6}\)?\s*$/', '', $place)) . '. Move the pin closer, or choose the right town from the list.';
        elseif ($ride && !pin_on_route($ride, $la, $lo))
            $errors[$field] = "The map pin is more than " . PIN_RADIUS_KM . " km from the Pilot's route. Move it closer to the route.";
    }
    // Approximate town locations (found from the typed names) are used for the distance when no exact pin is set.
    [$fLat, $fLng] = $pt($v['from_lat'], $v['from_lng']);
    [$tLat, $tLng] = $pt($v['to_lat'], $v['to_lng']);
    $veh = $v['vehicle'] === 'suv' ? 'suv' : 'sedan';
    $ret = $type === 'full' && $v['ret'] === '1';

    // --- Who ---
    $phone = norm_phone($v['phone']);
    if (mb_strlen($v['name']) < 2) $errors['name'] = 'Enter your name';
    if (!$phone) $errors['phone'] = 'Enter a valid 10-digit mobile number';
    $v['email'] = strtolower(trim($v['email']));
    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Enter your email — we send your e-ticket there';
    elseif (!$emailOk($v['email'])) $errors['email'] = 'Please verify your email: tap “Send code” and enter the 6-digit code we email you';
    if (empty($v['agree'])) $errors['agree'] = 'Please accept the Terms & Conditions, passenger rules and cancellation policy';

    // --- Price: fixed route / package price, else map-distance estimate, else "Enquire for price" ---
    $tp = trip_price($type, $from, $to, $v['pkg'], [$aLat ?? $fLat, $aLng ?? $fLng, $dLat ?? $tLat, $dLng ?? $tLng], $airport, $veh, $ret);
    $unit = in_array($tp['mode'], ['fixed', 'estimate'], true) ? $tp['pay'] : null;
    $listFare = $tp['mode'] === 'fixed' && ($tp['saving'] ?? 0) >= 10 ? $tp['list'] : null;
    $pilotFare = route_pilot_fare($tp['route'] ?? null, $type);
    $rq = null;
    if ($ride) {
        // Whole ride or a part on the way: price per km in the same proportion as the whole ride.
        $rq = ride_quote($ride, $from, $to, $v['seats'], [$fLat, $fLng, $tLat, $tLng], (string) ($v['seat_codes'] ?? ''));
        if (!$rq['ok']) $errors[$rq['field'] ?: 'form'] = $rq['error'];
        else { $from = $rq['from']; $to = $rq['to']; $v['seats'] = $rq['seats']; unset($errors['seats']); }
        $unit = (int) $rq['unit']; $pilotFare = (int) $rq['pilot']; $listFare = $rq['list'] ?? null; $tp['mode'] = 'fixed'; $tp['km'] = $rq['km'];
    }
    $extra = max(0, min(5000, (int) $v['extra']));
    // Passengers may name their own price for any trip (also fixed fares and Pilot rides).
    // The normal price is kept as a reference for both sides (ref_fare = total payable per seat / cab).
    $refFare = $unit;
    $offer = $v['price_choice'] === 'offer';
    if ($unit !== null && !$offer) {
        $mode = $tp['mode']; $fare = $unit;
    } elseif ($offer) {
        $mode = 'offer'; $fare = (int) $v['offer']; $extra = 0;
        if ($fare < 100 || $fare > 100000) $errors['offer'] = 'Enter the amount you want to offer (₹100 or more)';
        if ($rq && $rq['ok']) $pilotFare = pilot_amount_for($fare);   // the Pilot sees it in hand and accepts or changes it
    } else {
        $mode = 'request'; $fare = null;
    }

    $payChoice = pay_mode() === 'both' ? ($v['pay_choice'] === 'cash' ? 'cash' : 'advance') : 'online';

    $coupon = null;
    if ($v['coupon'] !== '' && $phone) {
        [$coupon, $cerr] = coupon_find($v['coupon'], $phone);
        if (!$coupon) $errors['coupon'] = $cerr;
    }

    // Who the booking belongs to (web: found/created by mobile number; app: the logged-in account).
    $c = null;
    if (!$errors) {
        [$c, $cerr] = $resolve($phone, mb_substr($v['name'], 0, 100), mb_substr($v['email'], 0, 150));
        if (!$c) $errors['phone'] = $cerr ?: 'Could not save your details. Please try again.';
    }
    if (!$errors && $payChoice === 'cash' && !cash_allowed_for($c)) {
        $errors['pay_choice'] = 'Cash is not available on your account after ' . LATE_CANCEL_LIMIT . ' late cancellations. Please pay online (you also get the advance offer).';
    }

    if (!$errors && (rate_limited('book-ip:' . client_ip(), 8, 3600) || rate_limited("book-ph:$phone", 6, 86400))) {
        $errors['form'] = 'Too many bookings from this device/number. Please call or WhatsApp us.';
    }

    // Reserve the seats on the Pilot's ride (atomic, so two customers can't take the last seat).
    if (!$errors && $ride && q('UPDATE rides SET seats_left = seats_left - ? WHERE id = ? AND seats_left >= ?', [$v['seats'], $ride['id'], $v['seats']])->rowCount() === 0) {
        $errors['seats'] = 'Sorry, those seats were just taken. Please choose fewer seats.';
    }

    if ($errors) return [$errors, null];
    {
        if ($v['offers'] && !$c['offers_optin']) update('customers', (int) $c['id'], ['offers_optin' => 1]);
        if (strtolower($c['email']) === $v['email'] && $c['verified_email'] !== $v['email']) update('customers', (int) $c['id'], ['verified_email' => $v['email']]);
        do { $ref = 'UG-' . rand_code(6); } while (val('SELECT 1 FROM bookings WHERE ref = ?', [$ref]));
        $id = insert('bookings', [
            'ref' => $ref, 'token' => rand_token(16), 'customer_id' => $c['id'], 'trip_type' => $type,
            'airport_code' => $airport, 'airport_dir' => $dir,
            'flight_no' => $type === 'airport' && $fn !== '' ? $fn : null,
            'flight_date' => $type === 'airport' ? $v['flight_date'] : null,
            'flight_time' => $type === 'airport' ? $v['flight_time'] : null,
            'utt_ref' => $type === 'airport' && $v['utt_ref'] !== '' ? mb_substr($v['utt_ref'], 0, 30) : null,
            'from_place' => trim($from), 'to_place' => trim($to),
            // Airport pickup: the customer's address is the DROP point; pickup is the arrivals hall.
            'pickup_address' => $airportPickup ? 'Arrivals, ' . airport_place((string) $airport) : mb_substr($v['address'], 0, 255),
            'pickup_lat' => $airportPickup ? null : $aLat, 'pickup_lng' => $airportPickup ? null : $aLng,
            'drop_address' => $airportPickup ? mb_substr($v['address'], 0, 255) : ($type === 'airport' ? '' : mb_substr($v['drop_address'], 0, 255)),
            'drop_lat' => $airportPickup ? $aLat : ($type === 'airport' ? null : $dLat), 'drop_lng' => $airportPickup ? $aLng : ($type === 'airport' ? null : $dLng),
            'travel_date' => $v['date'], 'travel_time' => $v['time'], 'seats' => $v['seats'],
            'fare_mode' => $mode, 'fare_per_seat' => $fare, 'list_fare' => $mode === 'fixed' ? $listFare : null, 'est_km' => $tp['km'] ?? null,
            'vehicle' => $type === 'full' ? $veh : null, 'round_trip' => $ret ? 1 : 0,
            'pilot_fare' => in_array($mode, ['fixed', 'estimate'], true) || ($ride && $mode === 'offer') ? $pilotFare : null, 'extra_per_seat' => $extra,
            'ref_fare' => $refFare,
            'ride_id' => $ride['id'] ?? null,
            'coupon_code' => $coupon['code'] ?? null, 'notes' => mb_substr($v['notes'], 0, 500), 'pay_choice' => $payChoice,
            'status' => 'requested', 'created_at' => now(), 'updated_at' => now(),
        ]);
        // On a ride: a part on the way, or the passenger's own price, waits for the Pilot to accept (or change) the price.
        $segWait = $rq && ($rq['part'] || $mode === 'offer');
        if ($rq) update('bookings', $id, ['seg_status' => $segWait ? 'pending' : null, 'seg_km' => $rq['part'] ? $rq['km'] : null,
            'seat_codes' => $rq['seat_codes'], 'seats_fare' => $mode === 'offer' ? null : $rq['seats_fare'], 'seats_pilot' => $mode === 'offer' ? null : $rq['seats_pilot']]);
        // Two passengers picked the same seat at the same moment: the later booking gives way.
        $clash = false;
        if ($rq && $rq['seat_codes']) foreach (rows("SELECT seat_codes FROM bookings WHERE ride_id = ? AND id < ? AND status <> 'cancelled' AND seat_codes IS NOT NULL", [$ride['id'], $id]) as $o) {
            if (array_intersect(explode(',', (string) $o['seat_codes']), explode(',', $rq['seat_codes']))) $clash = true;
        }
        if ($clash) {
            q('DELETE FROM bookings WHERE id = ?', [$id]);
            q('UPDATE rides SET seats_left = seats_left + ? WHERE id = ?', [$v['seats'], $ride['id']]);
            return [['seats' => 'Sorry, that seat was just taken. Please choose another.'], null];
        }
        if ($coupon) coupon_use($coupon['code'], -1);
        $b = booking_recalc($id);
        booking_log($id, 'requested', 'Booking placed (' . $mode . ')' . ($ride ? " on Pilot {$ride['pilot_name']}'s ride #{$ride['id']}" : '')
            . ($rq && $rq['part'] ? " — joins on the way ({$rq['km']} km)" : '') . ($segWait ? ', waiting for the Pilot to accept the price' : '')
            . ($rq && $rq['seat_codes'] ? " — seats {$rq['seat_codes']}" : ''), 'customer');
        notify_new_booking($b);
        if ($segWait) notify_seg_request($b, $ride);
        else $b = ride_auto_match($b);
    }
    return [[], $b];
}
