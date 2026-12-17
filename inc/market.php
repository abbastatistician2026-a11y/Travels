<?php
/*
 * Automatic mode: Pilot rides and passenger requests go live at once, Pilots accept requests themselves,
 * passengers and Pilots bargain on the price, and only exceptions (a Pilot asking to cancel) need the admin.
 * Shared by the website, the API and both apps.
 */

/** Admin → Site settings → "Automatic mode" (on by default). Off = the old flow where the admin approves each step. */
function auto_mode_on(): bool { return setting('auto_publish', '1') === '1'; }

/** The fair-price rule shown to Pilots and passengers (website, apps, help, terms). */
const FAIR_PRICE_EN = [
    'Pilots set one price per seat.',
    'The more seats that get booked, the lower the price per seat should be — a fuller car costs you less per person.',
    'Passengers may offer more, or bargain politely. A Pilot can accept, or send a counter-price.',
    'The trip is fixed only when both sides agree, so everyone is happy with what they pay and what they get.',
];
const FAIR_PRICE_TA = [
    'பைலட் ஒரு சீட்டுக்கு ஒரு விலை வைப்பாங்க.',
    'எவ்வளவு சீட் புக் ஆகுதோ, அவ்வளவு ஒரு சீட்டுக்கான விலை குறையணும் — கார் நிறைஞ்சா ஒருத்தருக்கு செலவு குறையும்.',
    'பயணி கூடுதலா கொடுக்கலாம், இல்லன்னா மரியாதையா பேரம் பேசலாம். பைலட் ஒத்துக்கலாம், இல்லன்னா வேற விலை சொல்லலாம்.',
    'ரெண்டு பேரும் ஒத்துக்கிட்டா தான் ட்ரிப் உறுதி — கொடுக்குறவங்களுக்கும் வாங்குறவங்களுக்கும் திருப்தி.',
];
/** Suggested price per seat when more seats are booked (a gentle tip, never forced): −5% per extra seat, at most −20%. */
function fair_seat_price(int $price, int $seatsBooked): int {
    $off = min(0.20, max(0, $seatsBooked - 1) * 0.05);
    return max(100, round10($price * (1 - $off)));
}

/* ---------------- Pilot rides ---------------- */
/**
 * A Pilot posts a ride (website or app). Automatic mode: live at once; otherwise it waits for the admin.
 * @return array [errors, message]
 */
function ride_offer_create(array $me, array $in): array {
    $from = mb_substr(trim((string) ($in['from'] ?? '')), 0, 120); $to = mb_substr(trim((string) ($in['to'] ?? '')), 0, 120);
    $date = (string) ($in['date'] ?? ''); $time = (string) ($in['time'] ?? '');
    $fare = (int) ($in['fare'] ?? 0); $seats = (int) ($in['seats'] ?? 0);
    $e = [];
    if (mb_strlen($from) < 2) $e['from'] = 'Enter From';
    if (mb_strlen($to) < 2) $e['to'] = 'Enter To';
    if (!valid_date($date) || $date < date('Y-m-d')) $e['date'] = 'Choose a date from today';
    if ($time !== '' && !valid_time($time)) $e['time'] = 'Invalid time';
    if ($fare < 100) $e['fare'] = 'Enter your price per seat (₹100 or more)';
    $maxSeats = vehicle_max_seats((string) $me['vehicle_type']);
    if ($seats < 1 || $seats > $maxSeats) $e['seats'] = "Seats must be 1–$maxSeats for your car";
    if (!isset($e['to']) && place_key($from) === place_key($to)) $e['to'] = 'From and To cannot be the same';
    if (!$e && $date === date('Y-m-d') && $time !== '' && strtotime("$date $time") < time()) $e['time'] = 'This time has already passed';
    $sp = $in['seat_prices'] ?? null;
    if (is_string($sp)) $sp = json_decode($sp, true);
    $seatPrices = is_array($sp) ? seat_prices_from_input($sp, (string) $me['vehicle_type']) : null;
    if ($e) return [$e, ''];
    if (rate_limited('ride-offer:' . $me['id'], 10, 86400)) return [['form' => 'Too many ride offers today'], ''];
    $auto = auto_mode_on();
    $rid = insert('rides', ['pilot_id' => $me['id'], 'from_place' => $from, 'to_place' => $to, 'ride_date' => $date, 'ride_time' => $time ?: null,
        'pilot_fare' => $fare, 'seats_total' => $seats, 'seats_left' => $seats, 'note' => mb_substr((string) ($in['note'] ?? ''), 0, 255), 'seat_prices' => $seatPrices,
        'status' => $auto ? 'published' : 'pending', 'created_at' => now(), 'updated_at' => now()]);
    if ($auto) update('rides', $rid, ['fare_per_seat' => customer_price_for($fare)]);
    $line = "$from → $to, " . date('d M', strtotime($date)) . ($time ? ' ' . date('g:i A', strtotime($time)) : '') . ", $seats seats, " . money($fare) . '/seat';
    notify_email(null, (string) cfg('owner.email'), 'owner', '[UniGo] ' . ($auto ? 'Ride published' : 'New ride to approve') . ' — Pilot ' . $me['name'],
        email_layout($auto ? 'A Pilot published a ride (live now)' : 'New Pilot ride to approve', email_table(['Pilot' => $me['name'] . ' — ' . show_phone($me['phone']),
            'Vehicle' => $me['vehicle_type'] . ' ' . $me['vehicle_no'], 'Ride' => $line, 'Note' => (string) ($in['note'] ?? '')])
        . '<p><a href="' . e(url('admin/rides.php')) . '">' . ($auto ? 'View or edit' : 'Approve or edit') . '</a></p>'));
    if (!$auto) notify_whatsapp(null, (string) cfg('owner.phone'), 'owner', "Pilot {$me['name']} offered a ride: $line. Approve: " . url('admin/rides.php'));
    return [[], $auto ? 'Your ride is live — passengers can book it now.' : 'Ride sent to UniGo for approval. It goes live once approved.'];
}

/* ---------------- Open requests board (all Pilots see them; no phone numbers) ---------------- */
function board_requests(int $pilotId, int $limit = 60): array {
    return rows("SELECT b.*, c.name AS cname, (SELECT fare_per_seat FROM quotes q WHERE q.booking_id = b.id AND q.pilot_id = ?) AS my_quote
        FROM bookings b JOIN customers c ON c.id = b.customer_id
        WHERE b.status IN ('requested','confirmed') AND b.pilot_id IS NULL AND b.ride_id IS NULL AND b.travel_date >= ?
        ORDER BY b.travel_date, b.travel_time LIMIT $limit", [$pilotId, date('Y-m-d')]);
}
/** First name only (privacy on the open board). */
function first_name(string $n): string { $n = trim($n); return $n === '' ? 'Passenger' : explode(' ', $n)[0]; }
/** A request as JSON for the Pilot app: name, trip, date, time, pickup, drop and kind — never the phone number. */
function board_json(array $b): array {
    require_once ROOT . '/inc/api.php';   // booking_json() lives with the app helpers
    return booking_json($b, 'pilot') + [
        'passenger_name' => first_name((string) $b['cname']), 'fare_mode' => $b['fare_mode'],
        'offer' => booking_in_hand($b), 'own_offer' => $b['fare_mode'] === 'offer',
        'normal' => $b['fare_mode'] === 'offer' ? booking_ref_in_hand($b) : null,
        'extra' => (int) $b['extra_per_seat'] > 0 ? pilot_amount_for((int) $b['extra_per_seat']) : 0,
        'unit' => unit_label($b), 'units' => units($b), 'my_quote' => $b['my_quote'] !== null ? (int) $b['my_quote'] : null,
        'kind' => board_kind($b), 'can_accept' => $b['total_amount'] !== null && booking_in_hand($b) !== null,
    ];
}
function board_kind(array $b): string {
    if ($b['trip_type'] === 'airport') return 'Airport ' . ($b['airport_dir'] === 'pickup' ? 'pickup' : 'drop') . ' · share';
    if ($b['trip_type'] === 'full') return 'Full car · ' . (VEHICLES[$b['vehicle']] ?? 'Sedan') . ($b['round_trip'] ? ' · return' : ' · one way');
    return TRIP_TYPES[$b['trip_type']] ?? $b['trip_type'];
}

/**
 * A Pilot accepts an open request at its price. First Pilot wins (atomic).
 * Cash → confirmed at once. Online → the passenger pays online and it confirms itself (Razorpay).
 * @return array [booking|null, error]
 */
function pilot_accept(array $b, array $pilot, string $via = 'pilot'): array {
    if ($pilot['status'] !== 'approved') return [null, 'Your account is not active.'];
    if ($b['total_amount'] === null || ($inHand = booking_in_hand($b)) === null) return [null, 'This trip has no price yet — send your price instead.'];
    if (pickup_ts($b) < time() - 1800) return [null, 'This trip time has passed.'];
    $n = q("UPDATE bookings SET pilot_id = ?, status = 'matched', pilot_fare = ?, updated_at = ?
            WHERE id = ? AND pilot_id IS NULL AND ride_id IS NULL AND status IN ('requested','confirmed')", [$pilot['id'], $inHand, now(), $b['id']])->rowCount();
    if (!$n) return [null, 'Sorry, another Pilot has already taken this trip.'];
    // The Pilot's amount now includes any extra the passenger added, so it is not counted twice.
    update('bookings', (int) $b['id'], ['seats_pilot' => null]);
    q('DELETE FROM quotes WHERE booking_id = ?', [$b['id']]);
    $b = booking_get((int) $b['id']);
    booking_log((int) $b['id'], 'matched', 'Accepted by Pilot ' . $pilot['name'] . ' at ' . money($inHand) . ' ' . unit_label($b) . " ($via)", 'pilot');
    if ($b['paid_at'] && !is_cash($b)) {   // paid online earlier (a previous Pilot was released): confirmed straight away
        $b = booking_set_status($b, 'paid', [], 'Already paid — confirmed with the new Pilot', 'system');
        notify_paid($b);
    } else {
        notify_matched($b);
        if (is_cash($b)) $b = confirm_cash($b, 'system');
    }
    return [$b, ''];
}

/** A Pilot sends a counter-price (in hand, per seat / per cab). The passenger accepts it or offers more. */
function pilot_counter(array $b, array $pilot, int $fare, string $note = ''): string {
    if ($fare < 100 || $fare > 100000) return 'Enter a price of ₹100 or more.';
    q('DELETE FROM quotes WHERE booking_id = ? AND pilot_id = ?', [$b['id'], $pilot['id']]);
    insert('quotes', ['booking_id' => $b['id'], 'pilot_id' => $pilot['id'], 'fare_per_seat' => $fare, 'note' => mb_substr($note, 0, 200), 'created_at' => now()]);
    $pays = customer_price_for($fare);
    booking_log((int) $b['id'], $b['status'], 'Pilot ' . $pilot['name'] . ' offered ' . money($fare) . ' in hand ' . unit_label($b) . ' (passenger pays ' . money($pays) . ')', 'pilot');
    if (auto_mode_on()) {
        notify_customer($b, bi("A Pilot offers your trip {$b['ref']} (" . trip_line($b) . ') for ' . money($pays) . ' ' . unit_label($b) . '. Accept it, or offer a little more / bargain:',
            "உங்க ட்ரிப் {$b['ref']}-க்கு ஒரு பைலட் " . money($pays) . ' விலை சொல்றாங்க. ஓகே பண்ணுங்க, இல்லன்னா உங்க விலையை சொல்லுங்க:') . "\n" . booking_link($b) . '#offers',
            'A Pilot sent a price / பைலட் விலை சொல்றாங்க');
    } else {
        notify_whatsapp((int) $b['id'], (string) cfg('owner.phone'), 'owner', "Pilot {$pilot['name']} quoted " . money($fare) . ' in hand ' . unit_label($b) . ' (passenger pays ' . money($pays) . ") for {$b['ref']} (" . trip_line($b) . '). ' . admin_link($b), $b['ref']);
    }
    return '';
}

/** Pilot prices the passenger can accept (no phone numbers; first name, car and rating only). */
function booking_offers(array $b): array {
    if (!in_array($b['status'], ['requested', 'confirmed'], true) || $b['pilot_id'] || $b['ride_id']) return [];
    return array_map(fn($q) => ['id' => (int) $q['id'], 'pays' => customer_price_for((int) $q['fare_per_seat']), 'unit' => unit_label($b),
        'pilot' => first_name((string) $q['pname']), 'vehicle' => trim($q['vehicle_type'] . ' ' . $q['vehicle_model']), 'rating' => pilot_rating((int) $q['pilot_id']),
        'note' => (string) $q['note'], 'at' => $q['created_at']],
        rows("SELECT q.*, p.name AS pname, p.vehicle_type, p.vehicle_model FROM quotes q JOIN pilots p ON p.id = q.pilot_id AND p.status = 'approved'
              WHERE q.booking_id = ? ORDER BY q.fare_per_seat, q.id", [$b['id']]));
}
/** The passenger accepts a Pilot's price: the trip goes to that Pilot at once. @return array [booking|null, error] */
function customer_accept_offer(array $b, int $quoteId): array {
    $qt = row('SELECT * FROM quotes WHERE id = ? AND booking_id = ?', [$quoteId, $b['id']]);
    $pl = $qt ? row("SELECT * FROM pilots WHERE id = ? AND status = 'approved'", [$qt['pilot_id']]) : null;
    if (!$qt || !$pl) return [null, 'This price is no longer available.'];
    if (!in_array($b['status'], ['requested', 'confirmed'], true) || $b['pilot_id']) return [null, 'This booking already has a Pilot.'];
    $pf = (int) $qt['fare_per_seat'];
    update('bookings', (int) $b['id'], ['fare_per_seat' => customer_price_for($pf), 'pilot_fare' => $pf, 'extra_per_seat' => 0, 'seats_fare' => null, 'seats_pilot' => null]);
    $b = booking_recalc((int) $b['id']);
    booking_log((int) $b['id'], $b['status'], 'Passenger accepted Pilot ' . $pl['name'] . "'s price " . money((int) $b['fare_per_seat']) . ' ' . unit_label($b), 'customer');
    return pilot_accept($b, $pl, 'passenger accepted the price');
}

/* ---------------- A Pilot cannot cancel: they ask, the admin decides ---------------- */
function can_request_cancel(array $b): bool {
    return in_array($b['status'], ['matched', 'payment_review', 'paid'], true) && empty($b['pilot_cancel_at']);
}
function pilot_cancel_request(array $b, array $pilot, string $reason): string {
    if ((int) $b['pilot_id'] !== (int) $pilot['id'] || !can_request_cancel($b)) return 'This trip cannot be changed now. Please call UniGo.';
    $reason = mb_substr(trim($reason), 0, 200) ?: 'No reason given';
    update('bookings', (int) $b['id'], ['pilot_cancel_reason' => $reason, 'pilot_cancel_at' => now()]);
    booking_log((int) $b['id'], $b['status'], 'Pilot ' . $pilot['name'] . ' asked to cancel: ' . $reason, 'pilot');
    $b = booking_get((int) $b['id']);
    notify_whatsapp((int) $b['id'], (string) cfg('owner.phone'), 'owner', "Pilot {$pilot['name']} asks to CANCEL {$b['ref']} (" . trip_line($b) . "): $reason. Approve or reject: " . admin_link($b), $b['ref']);
    owner_email($b, 'Pilot asks to cancel — please approve or reject', 'Pilot ' . $pilot['name'] . ' asked to cancel this trip. Reason: ' . $reason
        . '. If you approve, the trip goes back to the open board for other Pilots (the passenger keeps the booking).');
    return '';
}
/** Admin approves: the Pilot is released and the trip goes back to the board. */
function pilot_cancel_approve(array $b): array {
    $pl = pilot_of($b);
    update('bookings', (int) $b['id'], ['pilot_cancel_reason' => null, 'pilot_cancel_at' => null]);
    $b = booking_get((int) $b['id']);
    if (!$pl) return $b;
    $b = booking_pilot_declined($b, $pl, 'cancellation approved by UniGo');
    notify_whatsapp((int) $b['id'], $pl['phone'], 'pilot', bi("UniGo approved your cancellation for {$b['ref']} (" . trip_line($b) . ').', "{$b['ref']} ரத்து கோரிக்கையை UniGo ஏத்துக்கிச்சு."), $b['ref']);
    return $b;
}
function pilot_cancel_reject(array $b, string $note = ''): array {
    $pl = pilot_of($b);
    update('bookings', (int) $b['id'], ['pilot_cancel_reason' => null, 'pilot_cancel_at' => null]);
    booking_log((int) $b['id'], $b['status'], 'Pilot cancellation not approved' . ($note !== '' ? ": $note" : ''), 'owner');
    if ($pl) notify_whatsapp((int) $b['id'], $pl['phone'], 'pilot', bi("UniGo could not approve cancelling {$b['ref']} (" . trip_line($b) . '). Please do the trip, or call UniGo.' . ($note !== '' ? " Note: $note" : ''),
        "{$b['ref']} ரத்து பண்ண முடியாது. ட்ரிப்பை பண்ணுங்க, இல்லன்னா UniGo-வை கூப்பிடுங்க."), $b['ref']);
    return booking_get((int) $b['id']);
}

/* ---------------- Passenger cancellation policy (like the big travel apps) ---------------- */
/** [hours before pickup, refund %] — checked from the top. */
const CANCEL_TIERS = [[24, 100], [6, 75], [2, 50], [0, 0]];
const FREE_CANCEL_MINUTES = 10;
/** Why this cancellation is free, or '' when the normal tiers apply. */
function free_cancel_reason(array $b): string {
    if (!$b['pilot_id']) return 'No Pilot has accepted yet';
    if (strtotime((string) $b['created_at']) > time() - FREE_CANCEL_MINUTES * 60 && pickup_ts($b) > time() + 2 * 3600) return 'Cancelled within ' . FREE_CANCEL_MINUTES . ' minutes of booking';
    return '';
}
function cancel_percent(array $b): int {
    if (free_cancel_reason($b) !== '') return 100;
    $hours = (pickup_ts($b) - time()) / 3600;
    foreach (CANCEL_TIERS as [$h, $p]) if ($hours >= $h) return $p;
    return 0;
}
/** Cash trips cannot charge a fee, so late cancellations are counted: after 2, cash is turned off for that passenger. */
const LATE_CANCEL_LIMIT = 2;
function cash_allowed_for(?array $c): bool { return !$c || (int) ($c['late_cancels'] ?? 0) < LATE_CANCEL_LIMIT; }
function cancel_policy_lines(): array {
    return [
        ['Free cancellation until a Pilot accepts your trip, and within ' . FREE_CANCEL_MINUTES . ' minutes of booking (if pickup is more than 2 hours away).',
         'பைலட் ஒத்துக்கிற வரைக்கும், புக் பண்ண ' . FREE_CANCEL_MINUTES . ' நிமிஷத்துக்குள்ள (பிக்கப்புக்கு 2 மணி நேரத்துக்கு மேல இருந்தா) — இலவசமா ரத்து பண்ணலாம்.'],
        ['24 hours or more before pickup: 100% refund.', 'பிக்கப்புக்கு 24 மணி நேரம் அல்லது அதுக்கு மேல: 100% பணம் திரும்ப.'],
        ['6 to 24 hours before pickup: 75% refund.', '6 முதல் 24 மணி நேரம் முன்னாடி: 75% திரும்ப.'],
        ['2 to 6 hours before pickup: 50% refund.', '2 முதல் 6 மணி நேரம் முன்னாடி: 50% திரும்ப.'],
        ['Less than 2 hours before pickup, or no-show: no refund.', '2 மணி நேரத்துக்குள்ள, இல்லன்னா வரலைன்னா: பணம் திரும்ப கிடையாது.'],
        ['If the Pilot or UniGo cancels, you always get 100% back.', 'பைலட் அல்லது UniGo ரத்து பண்ணா, எப்பவும் 100% திரும்ப.'],
        ['Cash trips: after ' . LATE_CANCEL_LIMIT . ' late cancellations (less than 6 hours before pickup), only online payment is offered.',
         'கேஷ் ட்ரிப்: ' . LATE_CANCEL_LIMIT . ' தடவை கடைசி நேரத்துல (6 மணி நேரத்துக்குள்ள) ரத்து பண்ணா, அதுக்கு அப்புறம் ஆன்லைன் பேமெண்ட் மட்டும் தான்.'],
    ];
}

/* ---------------- Live pop-ups (website + apps) ---------------- */
/**
 * Recent happenings for a person, newest first: [{id, kind, title, text, ref}].
 * Passenger: changes on their bookings. Pilot: new open requests and changes on their trips.
 */
function live_events(string $role, int $uid, int $since): array {
    $since = max($since, (int) val('SELECT COALESCE(MAX(id), 0) FROM booking_events') - 200);
    if ($role === 'customer') {
        $ev = rows("SELECT e.id, e.status, e.note, e.actor, b.ref, b.from_place, b.to_place FROM booking_events e JOIN bookings b ON b.id = e.booking_id
            WHERE b.customer_id = ? AND e.id > ? AND e.actor <> 'customer' ORDER BY e.id DESC LIMIT 5", [$uid, $since]);
    } else {
        $ev = rows("SELECT e.id, e.status, e.note, e.actor, b.ref, b.from_place, b.to_place, b.pilot_id FROM booking_events e JOIN bookings b ON b.id = e.booking_id
            WHERE e.id > ? AND e.actor <> 'pilot' AND ((b.pilot_id = ?) OR (e.status = 'requested' AND e.actor = 'customer' AND b.pilot_id IS NULL AND b.ride_id IS NULL)
              OR (b.ride_id IN (SELECT id FROM rides WHERE pilot_id = ?)))
            ORDER BY e.id DESC LIMIT 5", [$since, $uid, $uid]);
    }
    return array_map(fn($e) => ['id' => (int) $e['id'], 'kind' => event_kind($e), 'title' => event_title($e, $role),
        'text' => $e['from_place'] . ' → ' . $e['to_place'] . ' · ' . $e['ref'], 'ref' => $e['ref']], $ev);
}
function event_kind(array $e): string {
    $n = strtolower((string) $e['note']);
    if ($e['status'] === 'cancelled' || str_contains($n, 'cancel')) return 'cancel';
    if (str_contains($n, 'offered') || str_contains($n, 'added')) return 'price';
    if (in_array($e['status'], ['matched', 'paid'], true)) return 'accept';
    return 'booking';
}
function event_title(array $e, string $role): string {
    $k = event_kind($e);
    if ($role === 'pilot') return match ($k) {
        'cancel' => 'Trip cancelled', 'price' => 'Price update', 'accept' => 'Trip confirmed',
        default => $e['status'] === 'requested' ? 'New ride request' : 'Booking update' };
    return match ($k) { 'cancel' => 'Booking cancelled', 'price' => 'New price for your trip', 'accept' => $e['status'] === 'paid' ? 'Trip confirmed' : 'A Pilot accepted your trip', default => 'Booking update' };
}
