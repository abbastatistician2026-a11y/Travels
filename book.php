<?php
require __DIR__ . '/inc/bootstrap.php';

$airports = cfg('airports', []);
$me = current_customer();
$v = [
    'type' => get('type', 'shared'), 'from' => get('from'), 'to' => get('to'),
    'dir' => get('dir', 'drop'), 'airport' => get('airport', 'MAA'), 'town' => get('town'),
    'pkg' => get('pkg'), 'date' => get('date', date('Y-m-d', strtotime('+1 day'))), 'time' => '06:00',
    'seats' => (int) get('seats', '1'), 'address' => '', 'drop_address' => '', 'addr_lat' => '', 'addr_lng' => '', 'drop_lat' => '', 'drop_lng' => '', 'offers' => '', 'flight_no' => '', 'flight_date' => valid_date(get('flight_date')) ? get('flight_date') : '', 'flight_time' => '',
    'vehicle' => get('vehicle') === 'suv' ? 'suv' : 'sedan', 'ret' => get('ret') === '1' ? '1' : '',
    'from_lat' => get('flat'), 'from_lng' => get('flng'), 'to_lat' => get('tlat'), 'to_lng' => get('tlng'),
    'price_choice' => 'request', 'pay_choice' => pay_mode() === 'both' ? 'advance' : 'online', 'offer' => '', 'extra' => '', 'coupon' => get('coupon'), 'utt_ref' => mb_substr(get('utt_ref'), 0, 30),
    'name' => $me['name'] ?? '', 'phone' => $me ? substr($me['phone'], 2) : '', 'email' => $me['email'] ?? '', 'notes' => '',
];
if (!array_key_exists($v['type'], TRIP_TYPES)) $v['type'] = 'shared';
// Airport drop / pickup are SHARED-seat trips: they live under the "Share" tab.
$v['share_kind'] = $v['type'] === 'airport' ? ($v['dir'] === 'pickup' ? 'pickup' : 'drop') : 'town';
if ($v['type'] === 'tour' && $v['pkg'] && !$v['from']) $v['from'] = '';
$errors = [];

/* Booking seats on a ride offered by a Pilot (approved by the owner). */
$ride = null;
if (($rideId = (int) (post('ride') ?: get('ride'))) > 0) {
    $ride = ride_bookable($rideId);
    if (!$ride) { flash('Sorry, that ride is full or no longer available.', 'err'); redirect(url('#rides')); }
    $v['type'] = 'shared'; $v['from'] = $ride['from_place']; $v['to'] = $ride['to_place']; $v['date'] = $ride['ride_date'];
    if ($ride['ride_time']) $v['time'] = $ride['ride_time'];
    $v['seats'] = min(max(1, $v['seats']), (int) $ride['seats_left']);
}

if (is_post()) {
    csrf_check();
    foreach ($v as $k => $_) if (isset($_POST[$k])) $v[$k] = post($k);
    $v['seats'] = (int) $v['seats'];
    if (in_array($v['type'], ['shared', 'airport'], true)) {
        $v['type'] = in_array($v['share_kind'], ['drop', 'pickup'], true) ? 'airport' : 'shared';
        if ($v['type'] === 'airport') $v['dir'] = $v['share_kind'];
    }
    $type = array_key_exists($v['type'], TRIP_TYPES) ? $v['type'] : 'shared';
    if ($ride) {   // ride details are fixed by the ride, not by the form
        $type = 'shared'; $v['from'] = $ride['from_place']; $v['to'] = $ride['to_place']; $v['date'] = $ride['ride_date'];
        if ($ride['ride_time']) $v['time'] = $ride['ride_time'];
        if ($v['seats'] > (int) $ride['seats_left']) $errors['seats'] = 'Only ' . $ride['seats_left'] . ' seat(s) left on this ride';
    }

    if (post('website') !== '') { http_response_code(400); exit; } // spam bot honeypot

    // --- Where ---
    $from = mb_substr($v['from'], 0, 120);
    $to = mb_substr($v['to'], 0, 120);
    $airport = null; $dir = null;
    if ($type === 'airport') {
        $airport = array_key_exists($v['airport'], $airports) ? $v['airport'] : null;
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
    elseif (!email_verified($v['email'])) $errors['email'] = 'Please verify your email: tap “Send code” and enter the 6-digit code we email you';
    if (!post('agree')) $errors['agree'] = 'Please accept the Terms & Conditions, passenger rules and cancellation policy';

    // --- Price: fixed route / package price, else map-distance estimate, else "Enquire for price" ---
    $tp = trip_price($type, $from, $to, $v['pkg'], [$aLat ?? $fLat, $aLng ?? $fLng, $dLat ?? $tLat, $dLng ?? $tLng], $airport, $veh, $ret);
    $unit = in_array($tp['mode'], ['fixed', 'estimate'], true) ? $tp['pay'] : null;
    $listFare = $tp['mode'] === 'fixed' && ($tp['saving'] ?? 0) >= 10 ? $tp['list'] : null;
    $pilotFare = route_pilot_fare($tp['route'] ?? null, $type);
    if ($ride) { $unit = (int) $ride['fare_per_seat']; $pilotFare = (int) $ride['pilot_fare']; $listFare = null; $tp['mode'] = 'fixed'; }
    $extra = max(0, min(5000, (int) $v['extra']));
    if ($unit !== null) {
        $mode = $tp['mode']; $fare = $unit;
    } elseif ($v['price_choice'] === 'offer') {
        $mode = 'offer'; $fare = (int) $v['offer']; $extra = 0;
        if ($fare < 100 || $fare > 100000) $errors['offer'] = 'Enter the amount you want to offer (₹100 or more)';
    } else {
        $mode = 'request'; $fare = null;
    }

    $payChoice = pay_mode() === 'both' ? ($v['pay_choice'] === 'cash' ? 'cash' : 'advance') : 'online';

    $coupon = null;
    if ($v['coupon'] !== '' && $phone) {
        [$coupon, $cerr] = coupon_find($v['coupon'], $phone);
        if (!$coupon) $errors['coupon'] = $cerr;
    }

    if (!$errors && (rate_limited('book-ip:' . client_ip(), 8, 3600) || rate_limited("book-ph:$phone", 6, 86400))) {
        $errors['form'] = 'Too many bookings from this device/number. Please call or WhatsApp us.';
    }

    // Reserve the seats on the Pilot's ride (atomic, so two customers can't take the last seat).
    if (!$errors && $ride && q('UPDATE rides SET seats_left = seats_left - ? WHERE id = ? AND seats_left >= ?', [$v['seats'], $ride['id'], $v['seats']])->rowCount() === 0) {
        $errors['seats'] = 'Sorry, those seats were just taken. Please choose fewer seats.';
    }

    if (!$errors) {
        $c = upsert_customer($phone, mb_substr($v['name'], 0, 100), mb_substr($v['email'], 0, 150));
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
            'pilot_fare' => in_array($mode, ['fixed', 'estimate'], true) ? $pilotFare : null, 'extra_per_seat' => $extra,
            'ride_id' => $ride['id'] ?? null,
            'coupon_code' => $coupon['code'] ?? null, 'notes' => mb_substr($v['notes'], 0, 500), 'pay_choice' => $payChoice,
            'status' => 'requested', 'created_at' => now(), 'updated_at' => now(),
        ]);
        if ($coupon) coupon_use($coupon['code'], -1);
        $b = booking_recalc($id);
        booking_log($id, 'requested', 'Booking placed (' . $mode . ')' . ($ride ? " on Pilot {$ride['pilot_name']}'s ride #{$ride['id']}" : ''), 'customer');
        notify_new_booking($b);
        $_SESSION['my_bookings'][] = $id;
        flash('Booking received! Our team will call you shortly to confirm.', 'ok', 'bk.received');
        redirect(booking_link($b));
    }
}

function err(array $errors, string $k): string {
    return isset($errors[$k]) ? '<span class="field-err">' . e($errors[$k]) . '</span>' : '';
}
page_head('Book a ride', ['body' => 'page-book']);
?>
<section class="page-top">
  <div class="container">
    <h1 data-i18n="bf.title">Book your ride</h1>
    <p data-i18n="bf.sub2">3 quick steps · no payment now · we confirm by phone</p>
  </div>
</section>

<div class="container book-layout">
  <?php $ao = adv_offer(); ?>
  <form method="post" id="bookForm" class="book-main" novalidate<?= $ride ? ' data-ride-fare="' . (int) $ride['fare_per_seat'] . '"' : '' ?><?= $ao ? ' data-adv-type="' . e($ao['type']) . '" data-adv-val="' . (int) $ao['value'] . '" data-adv-max="' . (int) $ao['max'] . '"' : '' ?>>
    <?= csrf_field() ?>
    <?php if ($ride): ?><input type="hidden" name="ride" value="<?= (int) $ride['id'] ?>"><?php endif; ?>
    <input type="text" name="website" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
    <input type="hidden" name="type" id="bType" value="<?= e($v['type']) ?>">
    <input type="hidden" name="dir" id="dirInput" value="<?= e($v['dir'] === 'pickup' ? 'pickup' : 'drop') ?>">
    <?php foreach (['from_lat', 'from_lng', 'to_lat', 'to_lng'] as $k): ?><input type="hidden" name="<?= $k ?>" id="<?= $k ?>" value="<?= e($v[$k]) ?>"><?php endforeach; ?>
    <?php if (!empty($errors['form'])): ?><div class="alert alert-err"><?= e($errors['form']) ?></div><?php endif; ?>
    <?php if ($errors && empty($errors['form'])): ?><div class="alert alert-err" data-i18n="bf.fix">Please correct the highlighted fields.</div><?php endif; ?>

    <!-- 1. Trip -->
    <div class="panel">
      <h2 class="panel-title"><span class="num">1</span><span data-i18n="bf.s1">Your trip</span></h2>
      <?php if ($ride): ?>
        <div class="ride-banner">
          <div><span class="badge green" data-i18n="rd.badge">Pilot ride</span>
            <h3><?= e($ride['from_place']) ?> → <?= e($ride['to_place']) ?></h3>
            <p class="small"><?= e(date('D, d M Y', strtotime($ride['ride_date']))) ?><?= $ride['ride_time'] ? ' · ' . e(date('g:i A', strtotime($ride['ride_time']))) : '' ?> · 🧑‍✈️ <?= e($ride['pilot_name']) ?> · <?= e($ride['vehicle_type']) ?></p></div>
          <div class="price"><strong><?= money($ride['fare_per_seat']) ?></strong><span data-i18n="rt.perseat">per seat</span><span class="seats"><?= (int) $ride['seats_left'] ?> <span data-i18n="rd.left">seats left</span></span></div>
        </div>
        <input type="hidden" name="from" value="<?= e($ride['from_place']) ?>"><input type="hidden" name="to" value="<?= e($ride['to_place']) ?>">
      <?php else: ?>
      <div class="type-pick">
        <?php $curTab = in_array($v['type'], ['shared', 'airport'], true) ? 'share' : $v['type'];
        foreach (['share' => ['🚖', 'bk.share', 'Share', 'bk.shareSub', 'Pay per seat'], 'full' => ['🚘', 'bk.full', 'Full cab', 'bk.fullSub', 'Whole car'], 'tour' => ['🛕', 'bk.package', 'Package', 'bk.pkgSub', 'Tours']] as $t => [$ico, $key, $label, $sk, $sub]): ?>
          <button type="button" data-tab="<?= $t ?>" class="<?= $curTab === $t ? 'active' : '' ?>"><span class="emoji"><?= $ico ?></span><span data-i18n="<?= $key ?>"><?= e($label) ?></span><small data-i18n="<?= $sk ?>"><?= e($sub) ?></small></button>
        <?php endforeach; ?>
      </div>
      <div data-show="shared airport">
        <div class="seg seg3">
          <label><input type="radio" name="share_kind" value="town" <?= $v['share_kind'] === 'town' ? 'checked' : '' ?>><span data-i18n="bk.townTown">Town to town</span></label>
          <label><input type="radio" name="share_kind" value="drop" <?= $v['share_kind'] === 'drop' ? 'checked' : '' ?>><span data-i18n="bk.drop">Drop to airport</span></label>
          <label><input type="radio" name="share_kind" value="pickup" <?= $v['share_kind'] === 'pickup' ? 'checked' : '' ?>><span data-i18n="bk.pickup">Pickup from airport</span></label>
        </div>
      </div>
      <div data-show="full">
        <div class="car-pick">
          <?php foreach (['sedan' => ['🚘', 'bk.sedan', 'Sedan · 4 seats', 'Dzire, Etios or similar'], 'suv' => ['🚙', 'bk.suv', 'SUV · 6–7 seats', 'Innova, Ertiga or similar']] as $vk => [$ico, $ik, $lbl, $eg]): $cimg = setting("car_photo_$vk"); ?>
          <label><input type="radio" name="vehicle" value="<?= $vk ?>" <?= ($v['vehicle'] === 'suv') === ($vk === 'suv') ? 'checked' : '' ?>><span>
            <?php if ($cimg): ?><img src="<?= e(photo_url($cimg)) ?>" alt="" loading="lazy"><?php else: ?><i class="car-ico"><?= $ico ?></i><?php endif; ?>
            <b data-i18n="<?= $ik ?>"><?= e($lbl) ?></b><small><?= e($eg) ?></small></span></label>
          <?php endforeach; ?>
        </div>
        <div class="seg">
          <label><input type="radio" name="ret" value="" <?= $v['ret'] !== '1' ? 'checked' : '' ?>><span data-i18n="bk.oneWay">One way</span></label>
          <label><input type="radio" name="ret" value="1" <?= $v['ret'] === '1' ? 'checked' : '' ?>><span data-i18n="bk.return">Return trip</span></label>
        </div>
      </div>

      <div data-show="shared full">
        <div class="row">
          <div class="field"><label for="from" data-i18n="bk.from">From</label>
            <input id="from" name="from" list="places" value="<?= e($v['from']) ?>" placeholder="Your town / area" data-i18n-ph="bk.townPh" autocomplete="off"><?= err($errors, 'from') ?></div>
          <div class="field"><label for="to" data-i18n="bk.to">To</label>
            <input id="to" name="to" list="places" value="<?= e($v['to']) ?>" placeholder="Where to?" data-i18n-ph="bk.toPh" autocomplete="off"><?= err($errors, 'to') ?></div>
        </div>
      </div>

      <div data-show="tour">
        <div class="row">
          <div class="field"><label for="pkg" data-i18n="bf.pkg">Tour package</label>
            <select id="pkg" name="pkg"><?php foreach (packages_list() as $p) echo '<option value="' . e($p['name']) . '"' . ($v['pkg'] === $p['name'] ? ' selected' : '') . '>' . e($p['name']) . ($p['duration'] ? ' · ' . e($p['duration']) : '') . '</option>'; ?></select><?= err($errors, 'pkg') ?></div>
          <div class="field"><label for="tourFrom" data-i18n="bf.startFrom">Start from</label>
            <input id="tourFrom" name="from" list="places" value="<?= e($v['from']) ?>" placeholder="Your town" autocomplete="off" disabled></div>
        </div>
      </div>

      <div data-show="airport">
        <div class="row">
          <div class="field"><label for="airport" data-i18n="bk.airportSel">Airport</label>
            <select id="airport" name="airport"><?= airport_options($v['airport']) ?></select><?= err($errors, 'airport') ?></div>
          <div class="field"><label for="town" data-i18n="bk.town">Your town</label>
            <input id="town" name="town" list="places" value="<?= e($v['town']) ?>" placeholder="Your town / area" data-i18n-ph="bk.townPh" autocomplete="off"><?= err($errors, 'town') ?></div>
        </div>
        <div class="info-box">
          <strong data-i18n="bf.flightInfo2">Flight details — date &amp; time required</strong>
          <div class="row3">
            <div class="field"><label for="flight_date"><span data-show-dir="drop" data-i18n="bf.depDate">Departure date</span><span data-show-dir="pickup" data-i18n="bf.arrDate">Arrival date</span></label>
              <input id="flight_date" name="flight_date" type="date" value="<?= e($v['flight_date']) ?>"><?= err($errors, 'flight_date') ?></div>
            <div class="field"><label for="flight_time"><span data-show-dir="drop" data-i18n="bf.depTime">Departure time</span><span data-show-dir="pickup" data-i18n="bf.arrTime">Arrival time</span></label>
              <input id="flight_time" name="flight_time" type="time" value="<?= e($v['flight_time']) ?>"><?= err($errors, 'flight_time') ?></div>
            <div class="field"><label for="flight_no" data-i18n="bf.flightNoOpt">Flight number (optional)</label>
              <input id="flight_no" name="flight_no" value="<?= e($v['flight_no']) ?>" placeholder="6E 1234" style="text-transform:uppercase"><?= err($errors, 'flight_no') ?></div>
          </div>
          <p class="small" data-show-dir="drop" data-i18n="bf.dropTip3">We fill in a pickup time that reaches the airport 2–3 hours before departure. You can change it.</p>
          <p class="small" data-show-dir="pickup" data-i18n="bf.pickTip2">Your pickup time must be after the arrival time. Your Pilot will wait at arrivals.</p>
          <p class="small warn hidden" id="timeWarn"></p>
          <input type="hidden" name="utt_ref" value="<?= e($v['utt_ref']) ?>">
        </div>
      </div>
      <?php endif; ?>

      <div class="row">
        <div class="field"><label for="date" data-i18n="bf.pDate">Pickup date</label>
          <input id="date" name="date" type="date" min="<?= date('Y-m-d') ?>" value="<?= e($v['date']) ?>"<?= $ride ? ' readonly' : '' ?>><?= err($errors, 'date') ?></div>
        <div class="field"><label for="time" data-i18n="bf.pTime">Pickup time</label>
          <input id="time" name="time" type="time" value="<?= e($v['time']) ?>"<?= $ride && $ride['ride_time'] ? ' readonly' : '' ?>><?= err($errors, 'time') ?></div>
      </div>
      <div class="row">
        <div class="field"><label for="seats"><span data-hide="full" data-i18n="bk.seats">Seats</span><span data-show="full" data-i18n="bf.passengers">Passengers</span></label>
          <div class="stepper"><button type="button" data-step="-1" aria-label="Less">−</button><input id="seats" name="seats" type="number" min="1" max="<?= $ride ? (int) $ride['seats_left'] : 7 ?>" value="<?= (int) $v['seats'] ?>" inputmode="numeric"><button type="button" data-step="1" aria-label="More">+</button></div>
          <?= err($errors, 'seats') ?></div>
        <div class="field"><label for="address"><span data-addr="pickup" data-i18n="bf.address2">Pickup point (street / landmark)</span><span data-addr="drop" class="hidden" data-i18n="bf.dropAddrHome">Drop address / landmark (where we take you)</span></label>
          <div class="inline-btn"><input id="address" name="address" data-ac="1" value="<?= e($v['address']) ?>" placeholder="Street, landmark" data-i18n-ph="bf.addrPh"><button type="button" class="btn btn-ghost btn-sm map-btn" data-map="address" data-i18n="bf.onMap">📍 Map</button></div>
          <input type="hidden" name="addr_lat" id="addr_lat" value="<?= e($v['addr_lat']) ?>"><input type="hidden" name="addr_lng" id="addr_lng" value="<?= e($v['addr_lng']) ?>">
          <span class="field-msg ok map-set<?= $v['addr_lat'] !== '' ? '' : ' hidden' ?>" id="address_pin" data-i18n="bf.pinSet">✓ Location pinned on map</span>
          <?= err($errors, 'address') ?></div>
      </div>
      <details class="more"<?= $v['drop_address'] !== '' ? ' open' : '' ?> data-show="shared full tour">
        <summary data-i18n="bf.dropMore">+ Add exact drop point (optional)</summary>
        <div class="field"><div class="inline-btn"><input id="drop_address" name="drop_address" data-ac="1" value="<?= e($v['drop_address']) ?>" placeholder="Where should we drop you?" data-i18n-ph="bf.dropPh"><button type="button" class="btn btn-ghost btn-sm map-btn" data-map="drop_address" data-i18n="bf.onMap">📍 Map</button></div>
          <input type="hidden" name="drop_lat" id="drop_address_lat" value="<?= e($v['drop_lat']) ?>"><input type="hidden" name="drop_lng" id="drop_address_lng" value="<?= e($v['drop_lng']) ?>">
          <span class="field-msg ok map-set<?= $v['drop_lat'] !== '' ? '' : ' hidden' ?>" id="drop_address_pin" data-i18n="bf.pinSet">✓ Location pinned on map</span></div>
      </details>
      <p class="small time-note" data-i18n="bf.timeVary">⏱ Pickup time is approximate and may vary by about ±1 hour (route, traffic and other passengers). Your Pilot will call you before pickup.</p>
    </div>

    <!-- 2. Price -->
    <div class="panel price-panel">
      <h2 class="panel-title"><span class="num">2</span><span data-i18n="bf.s2">Fare</span></h2>
      <div id="needPlaces" class="price-wait" data-i18n="bf.needPlaces">Type From and To above — we work out the distance and show an estimated fare.</div>
      <div id="fixedBox" class="hidden">
        <p class="fare-line"><span id="fixedLabel">Fare</span> <strong id="fixedFare" class="big-fare"></strong> <span class="small" id="fixedPer"></span></p>
        <p class="small est-note hidden" id="estNote" data-i18n="bf.estNote2">This is an estimate from the distance. The final price will be quoted by your Pilot when the trip is confirmed — it may vary.</p>
        <p class="small hidden" id="waitNote"></p>
      </div>
      <div id="openBox" class="hidden">
        <p class="price-wait"><strong data-i18n="bf.pilotQuote">💬 Your Pilot will quote the price</strong><br><span class="small" data-i18n="bf.pilotQuoteD">Send the request — we call you with the price before anything is confirmed.</span></p>
        <label class="check"><input type="checkbox" id="offerToggle" name="price_choice" value="offer" <?= $v['price_choice'] === 'offer' ? 'checked' : '' ?>><span data-i18n="bf.offerMine">I want to offer my own price</span></label>
        <div class="field<?= $v['price_choice'] === 'offer' ? '' : ' hidden' ?>" id="offerField"><label for="offer"><span data-i18n="bf.offerAmt">Your offer</span> <span class="small" id="offerPer"></span></label>
          <div class="money-input"><span>₹</span><input id="offer" name="offer" type="number" min="100" step="10" value="<?= e($v['offer']) ?>" placeholder="900"></div><?= err($errors, 'offer') ?></div>
      </div>
      <?php if (pay_mode() === 'both'): ?>
      <div class="pay-pick" role="radiogroup" aria-label="How will you pay?">
        <label><input type="radio" name="pay_choice" value="advance" <?= $v['pay_choice'] !== 'cash' ? 'checked' : '' ?>><span><b data-i18n="pay.adv">💳 Pay online in advance</b>
          <small><span data-i18n="pay.advD">UPI / card, after your Pilot is assigned</span><?php if ($ao): ?> · <em class="save"><span data-i18n="pay.save">Save</span> <?= e(adv_offer_text()) ?></em><?php endif; ?></small></span></label>
        <label><input type="radio" name="pay_choice" value="cash" <?= $v['pay_choice'] === 'cash' ? 'checked' : '' ?>><span><b data-i18n="pay.cash">💵 Pay cash to Pilot</b>
          <small data-i18n="pay.cashD">Pay in the car during the trip</small></span></label>
      </div>
      <?php else: ?>
      <p class="small pay-note" data-i18n="pay.onlineOnly">💳 Secure online payment (UPI / card) after your Pilot is assigned — nothing to pay now.</p>
      <?php endif; ?>
      <details class="more" id="extraBox"<?= (int) $v['extra'] > 0 ? ' open' : '' ?>>
        <summary data-i18n="bf.fasterQ">⚡ Want it confirmed faster? Add a little extra</summary>
        <p class="small" data-i18n="bf.fasterD">Pilots pick higher fares first. The extra is added per seat (per cab for a full cab).</p>
        <div class="chips" data-target="extra"><button type="button" data-val="0">₹0</button><button type="button" data-val="50">+₹50</button><button type="button" data-val="100">+₹100</button><button type="button" data-val="200">+₹200</button><button type="button" data-val="500">+₹500</button></div>
        <div class="money-input" style="max-width:200px"><span>₹</span><input id="extra" name="extra" type="number" min="0" max="5000" step="10" value="<?= e($v['extra']) ?>" placeholder="0"></div>
      </details>
    </div>

    <!-- 3. You -->
    <div class="panel">
      <h2 class="panel-title"><span class="num">3</span><span data-i18n="bf.s3">Your details</span></h2>
      <div class="row">
        <div class="field"><label for="name" data-i18n="pr.name">Full name</label><input id="name" name="name" value="<?= e($v['name']) ?>" autocomplete="name"><?= err($errors, 'name') ?></div>
        <div class="field"><label for="phone" data-i18n="au.mobile">Mobile number</label>
          <div class="phone-input"><span>+91</span><input id="phone" name="phone" type="tel" inputmode="numeric" maxlength="11" value="<?= e($v['phone']) ?>" placeholder="98765 43210" autocomplete="tel-national"></div><?= err($errors, 'phone') ?></div>
      </div>
      <?php $emOk = $v['email'] !== '' && email_verified($v['email']); ?>
      <div class="field email-check<?= $emOk ? ' is-ok' : '' ?>" id="emailCheck"><label for="email" data-i18n="bf.email3">Email (we send your e-ticket here)</label>
        <div class="inline-btn"><input id="email" name="email" type="email" value="<?= e($v['email']) ?>" autocomplete="email" required placeholder="you@example.com">
          <button type="button" class="btn btn-ghost btn-sm" id="emailSend" data-i18n="ev.send">Send code</button><span class="ev-ok" data-i18n="ev.ok">✓ Verified</span></div>
        <div class="inline-btn ev-code hidden" id="emailCodeRow"><input id="email_code" inputmode="numeric" maxlength="12" autocomplete="one-time-code" placeholder="6-digit code" data-i18n-ph="ev.ph">
          <button type="button" class="btn btn-navy btn-sm" id="emailVerify" data-i18n="ev.verify">Verify</button></div>
        <p class="field-msg" id="emailMsg" aria-live="polite"><?= $emOk ? '' : '<span data-i18n="ev.why">We email you a 6-digit code to check your email before booking.</span>' ?></p>
        <?= err($errors, 'email') ?></div>
      <details class="more"<?= ($v['coupon'] !== '' || $v['notes'] !== '' || !empty($errors['coupon'])) ? ' open' : '' ?>>
        <summary data-i18n="bf.moreOpt">+ Coupon code, notes, offers</summary>
        <div class="row">
          <div class="field"><label for="coupon" data-i18n="bf.coupon">Coupon code (optional)</label>
            <div class="inline-btn"><input id="coupon" name="coupon" value="<?= e($v['coupon']) ?>" placeholder="UTTXXXXX" style="text-transform:uppercase"><button type="button" class="btn btn-ghost btn-sm" id="applyCoupon" data-i18n="bf.apply">Apply</button></div>
            <span class="field-msg" id="couponMsg"></span><?= err($errors, 'coupon') ?></div>
          <div class="field"><label for="notes" data-i18n="bf.notes">Notes for us (optional)</label><input id="notes" name="notes" value="<?= e($v['notes']) ?>" placeholder="Luggage, elderly passenger, ladies seat…"></div>
        </div>
        <label class="check"><input type="checkbox" name="offers" value="1" <?= post('offers') ? 'checked' : '' ?>>
          <span data-i18n="bf.offersOpt">Send me UniGo offers &amp; discounts on WhatsApp (optional)</span></label>
      </details>
      <p class="small rules-note" data-i18n="bf.rulesNote">🚭 No alcohol, drugs or violence in the car — the Pilot may de-board such passengers without refund.</p>
      <label class="check"><input type="checkbox" name="agree" value="1" <?= post('agree') ? 'checked' : '' ?>>
        <span><span data-i18n="bf.agree2">I agree to the</span> <a href="<?= e(url('terms.php')) ?>#rules" target="_blank" data-i18n="bf.terms">Terms &amp; Conditions and passenger rules</a> <span data-i18n="bf.and">and the</span> <a href="<?= e(url('policy.php')) ?>" target="_blank" data-i18n="nav.policy">cancellation policy</a></span></label>
      <?= err($errors, 'agree') ?>
    </div>
    <div class="submit-bar">
      <div class="submit-total"><span data-i18n="bf.total">Total</span> <strong id="barTotal">—</strong></div>
      <button class="btn btn-gold btn-lg" type="submit" data-i18n="bf.submit2">Send booking request →</button>
    </div>
  </form>

  <aside class="book-side">
    <div class="summary" id="summary">
      <h3 data-i18n="bf.summary">Summary</h3>
      <div class="sum-route" id="sumRoute">—</div>
      <div class="sum-row"><span data-i18n="bf.fareLine">Fare</span><span id="sumFare">—</span></div>
      <div class="sum-row"><span data-i18n="bf.extraLine">Your extra</span><span id="sumExtra">₹0</span></div>
      <div class="sum-row"><span data-i18n="bf.discount">Coupon discount</span><span id="sumDisc">₹0</span></div>
      <div class="sum-row hidden" id="advRow"><span data-i18n="pay.advLine">Advance payment offer</span><span id="sumAdv">₹0</span></div>
      <div class="sum-total"><span data-i18n="bf.total">Total</span><strong id="sumTotal">—</strong></div>
      <p class="small" data-i18n="bf.payLater">You pay only after we confirm and assign your Pilot.</p>
      <ul class="mini-policy">
        <li data-i18n="po.l1">48+ hrs before pickup: 100% refund</li>
        <li data-i18n="po.l2">24–48 hrs before: 50% refund</li>
        <li data-i18n="po.l3">Under 24 hrs / no-show: no refund</li>
      </ul>
    </div>
  </aside>
  <?= places_datalist() ?>
</div>
<?php map_modal(); page_foot();
