<?php
require __DIR__ . '/inc/bootstrap.php';

$airports = cfg('airports', []);
$me = current_customer();
$v = [
    'type' => get('type', 'shared'), 'from' => get('from'), 'to' => get('to'),
    'dir' => get('dir', 'drop'), 'airport' => get('airport', 'MAA'), 'town' => get('town'),
    'pkg' => get('pkg'), 'date' => get('date', date('Y-m-d', strtotime('+1 day'))), 'time' => '06:00',
    'seats' => (int) get('seats', '1'), 'address' => '', 'landmark' => '', 'drop_address' => '', 'addr_lat' => '', 'addr_lng' => '', 'drop_lat' => '', 'drop_lng' => '', 'offers' => '', 'flight_no' => '', 'flight_date' => valid_date(get('flight_date')) ? get('flight_date') : '', 'flight_time' => '',
    'vehicle' => get('vehicle') === 'suv' ? 'suv' : 'sedan', 'ret' => get('ret') === '1' ? '1' : '',
    'from_lat' => get('flat'), 'from_lng' => get('flng'), 'to_lat' => get('tlat'), 'to_lng' => get('tlng'),
    'price_choice' => 'request', 'pay_choice' => pay_mode() === 'both' ? 'advance' : 'online', 'offer' => '', 'extra' => '', 'coupon' => get('coupon'), 'utt_ref' => mb_substr(get('utt_ref'), 0, 30),
    'name' => $me['name'] ?? '', 'phone' => $me ? substr($me['phone'], 2) : '', 'email' => $me['email'] ?? '', 'notes' => '', 'seat_codes' => '',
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
    if ($ride['ride_time']) $v['time'] = substr((string) $ride['ride_time'], 0, 5);
    $rideMax = min((int) $ride['seats_left'], vehicle_max_seats((string) $ride['vehicle_type']));
    $v['seats'] = min(max(1, $v['seats']), $rideMax);
    $seatPrices = ride_seat_prices($ride);
    $seatLayout = $seatPrices ? seat_layout((string) $ride['vehicle_type']) : null;
    $seatTaken = $seatPrices ? ride_taken_seats((int) $ride['id']) : [];
}

if (is_post()) {
    csrf_check();
    foreach ($v as $k => $_) if (isset($_POST[$k])) $v[$k] = post($k);
    $v['agree'] = post('agree');
    if (post('website') !== '') { http_response_code(400); exit; } // spam bot honeypot
    [$errors, $b] = booking_submit($v, $ride, 'email_verified', function (string $phone, string $name, string $email): array {
        $c = upsert_customer($phone, $name, $email);
        if (strtolower($c['email']) === $email && $c['verified_email'] !== $email) { update('customers', (int) $c['id'], ['verified_email' => $email]); }
        return [$c, ''];
    });
    if (!$errors) {
        $_SESSION['my_bookings'][] = (int) $b['id'];
        flash('Booking received! Our team will call you shortly to confirm.', 'ok', 'bk.received');
        redirect(booking_link($b));
    }
}

function err(array $errors, string $k): string {
    return isset($errors[$k]) ? '<span class="field-err">' . e($errors[$k]) . '</span>' : '';
}
$og = [];
if ($ride && ($sh = ride_share($ride))) $og = ['og_title' => '🚕 ' . $ride['from_place'] . ' → ' . $ride['to_place'] . ' · ' . $sh['when'],
    'desc' => $ride['seats_left'] . ' seat(s) left · ' . money($sh['price']) . '/seat · Book your seat on UniGo'];
page_head('Book a ride', ['body' => 'page-book'] + $og);
?>
<section class="page-top">
  <div class="container">
    <h1 data-i18n="bf.title">Book your ride</h1>
    <p data-i18n="bf.sub2">3 quick steps · no payment now · we confirm by phone</p>
  </div>
</section>

<div class="container book-layout">
  <?php $ao = adv_offer(); ?>
  <form method="post" id="bookForm" class="book-main" novalidate<?= $ride ? ' data-ride-fare="' . (int) $ride['fare_per_seat'] . '" data-ride-id="' . (int) $ride['id'] . '"' : '' ?><?= $ao ? ' data-adv-type="' . e($ao['type']) . '" data-adv-val="' . (int) $ao['value'] . '" data-adv-max="' . (int) $ao['max'] . '"' : '' ?>>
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
        <div class="row">
          <div class="field"><label for="rideFrom" data-i18n="rd.pickTown">Pickup town</label>
            <input id="rideFrom" name="from" list="places" value="<?= e($v['from']) ?>" autocomplete="off"><?= err($errors, 'from') ?></div>
          <div class="field"><label for="rideTo" data-i18n="rd.dropTown">Drop town</label>
            <input id="rideTo" name="to" list="places" value="<?= e($v['to']) ?>" autocomplete="off"><?= err($errors, 'to') ?></div>
        </div>
        <p class="small" data-i18n="rd.onway">Going only part of the way? Change the pickup / drop to a town on this route. The price is worked out per km and the Pilot confirms it.</p>
        <p class="field-msg hidden" id="rideMsg"></p>
        <?php if ($seatLayout): ?>
          <div class="field" id="seatMap"><label data-i18n="rd.pickSeats">Choose your seat(s)</label>
            <div class="seat-map seat-map-<?= e(vehicle_class((string) $ride['vehicle_type'])) ?>">
              <span class="seat driver" aria-hidden="true">🛞</span>
              <?php $picked = explode(',', strtoupper((string) $v['seat_codes'])); foreach ($seatLayout as $code => $lbl): if (!isset($seatPrices[$code])) continue; $tk = in_array($code, $seatTaken, true); ?>
                <label class="seat seat-<?= e($code) ?><?= $tk ? ' taken' : '' ?>"><input type="checkbox" value="<?= e($code) ?>"<?= $tk ? ' disabled' : (in_array($code, $picked, true) ? ' checked' : '') ?>>
                  <span><?= e($lbl) ?><b><?= $tk ? '—' : money(ride_customer_price($ride, $seatPrices[$code])) ?></b></span></label>
              <?php endforeach; ?>
            </div>
            <input type="hidden" name="seat_codes" id="seat_codes" value="<?= e($v['seat_codes']) ?>"><?= err($errors, 'seats') ?></div>
        <?php endif; ?>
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
              <input id="flight_date" name="flight_date" type="date" min="<?= date('Y-m-d') ?>" value="<?= e($v['flight_date']) ?>"><?= err($errors, 'flight_date') ?></div>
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
          <div class="stepper"><button type="button" data-step="-1" aria-label="Less">−</button><input id="seats" name="seats" type="number" min="1" max="<?= $ride ? $rideMax : 7 ?>" value="<?= (int) $v['seats'] ?>" inputmode="numeric"<?= !empty($seatLayout) ? ' readonly' : '' ?>><button type="button" data-step="1" aria-label="More">+</button></div>
          <?= err($errors, 'seats') ?></div>
        <div class="field"><label for="address"><span data-addr="pickup" data-i18n="bf.address2">Pickup point (street / landmark)</span><span data-addr="drop" class="hidden" data-i18n="bf.dropAddrHome">Drop address / landmark (where we take you)</span></label>
          <div class="inline-btn"><input id="address" name="address" data-ac="1" value="<?= e($v['address']) ?>" placeholder="Street, landmark" data-i18n-ph="bf.addrPh"><button type="button" class="btn btn-ghost btn-sm map-btn" data-map="address" data-i18n="bf.onMap">📍 Map</button></div>
          <input type="hidden" name="addr_lat" id="addr_lat" value="<?= e($v['addr_lat']) ?>"><input type="hidden" name="addr_lng" id="addr_lng" value="<?= e($v['addr_lng']) ?>">
          <span class="field-msg ok map-set<?= $v['addr_lat'] !== '' ? '' : ' hidden' ?>" id="address_pin" data-i18n="bf.pinSet">✓ Location pinned on map</span>
          <?= err($errors, 'address') ?></div>
        <div class="field"><label for="landmark" data-i18n="bf.landmark">Landmark (optional)</label>
          <input id="landmark" name="landmark" maxlength="100" value="<?= e($v['landmark']) ?>" placeholder="e.g. Opposite the bus stand, near the mosque" data-i18n-ph="bf.landmarkPh"></div>
      </div>
      <details class="more"<?= $v['drop_address'] !== '' ? ' open' : '' ?> data-show="shared full tour">
        <summary data-i18n="bf.dropMore">+ Add exact drop point (optional)</summary>
        <div class="field"><div class="inline-btn"><input id="drop_address" name="drop_address" data-ac="1" value="<?= e($v['drop_address']) ?>" placeholder="Where should we drop you?" data-i18n-ph="bf.dropPh"><button type="button" class="btn btn-ghost btn-sm map-btn" data-map="drop_address" data-i18n="bf.onMap">📍 Map</button></div>
          <input type="hidden" name="drop_lat" id="drop_address_lat" value="<?= e($v['drop_lat']) ?>"><input type="hidden" name="drop_lng" id="drop_address_lng" value="<?= e($v['drop_lng']) ?>">
          <span class="field-msg ok map-set<?= $v['drop_lat'] !== '' ? '' : ' hidden' ?>" id="drop_address_pin" data-i18n="bf.pinSet">✓ Location pinned on map</span></div>
      </details>
      <p class="small time-note" data-i18n="bf.timeVary">⏱ This is a share taxi: pickup and drop times may vary — mostly <b>earlier</b> than planned. Plan early and be ready ahead of time. The Pilot waits at most 10 minutes after reaching the pickup point.</p>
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
      </div>
      <div id="offerBox" class="hidden">
        <label class="check"><input type="checkbox" id="offerToggle" name="price_choice" value="offer" <?= $v['price_choice'] === 'offer' ? 'checked' : '' ?>><span data-i18n="bf.offerMine2">💬 Name your own price</span></label>
        <div class="field<?= $v['price_choice'] === 'offer' ? '' : ' hidden' ?>" id="offerField"><label for="offer"><span data-i18n="bf.offerAmt">Your offer</span> <span class="small" id="offerPer"></span></label>
          <div class="money-input"><span>₹</span><input id="offer" name="offer" type="number" min="100" step="10" value="<?= e($v['offer']) ?>" placeholder="900"></div><?= err($errors, 'offer') ?>
          <p class="ref-price hidden" id="offerRef"></p>
          <p class="small" data-i18n="<?= $ride ? 'bf.offerHintRide' : 'bf.offerHint3' ?>"><?= $ride ? 'The Pilot sees your price and accepts it or tells you their price. Nothing to pay now.' : 'Every Pilot sees your price at once. One accepts it, or sends you their price — you accept or offer more. Nothing to pay now.' ?></p>
          <?= fair_price_box() ?></div>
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
          <div class="field"><label for="notes" data-i18n="bf.notes">Notes for us (optional)</label><input id="notes" name="notes" value="<?= e($v['notes']) ?>" placeholder="Luggage, elderly passenger, ladies seat…" data-i18n-ph="bf.notesPh"></div>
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
