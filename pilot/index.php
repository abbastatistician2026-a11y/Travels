<?php
require dirname(__DIR__) . '/inc/bootstrap.php';
require_role('pilot');
$me = current_pilot();
if (!$me || $me['status'] !== 'approved') { logout_user(); redirect(url('login.php?role=pilot')); }
$pid = (int) $me['id'];
$self = url('pilot/');
$tab = get('tab', 'trips');

if (is_post()) {
    csrf_check();
    $a = post('action');

    if ($a === 'online') {
        update('pilots', $pid, ['online' => $me['online'] ? 0 : 1, 'online_at' => $me['online'] ? $me['online_at'] : now()]);
    }

    if ($a === 'quote') {
        $b = row("SELECT * FROM bookings WHERE id = ? AND status IN ('requested','confirmed') AND pilot_id IS NULL", [(int) post('booking_id')]);
        $fare = (int) post('fare');
        if ($b && $fare >= 100) {
            q('DELETE FROM quotes WHERE booking_id = ? AND pilot_id = ?', [$b['id'], $pid]);
            insert('quotes', ['booking_id' => $b['id'], 'pilot_id' => $pid, 'fare_per_seat' => $fare, 'note' => mb_substr(post('note'), 0, 200), 'created_at' => now()]);
            notify_whatsapp((int) $b['id'], (string) cfg('owner.phone'), 'owner', "Pilot {$me['name']} quoted " . money($fare) . ' ' . unit_label($b) . " for {$b['ref']} (" . trip_line($b) . '). ' . admin_link($b), $b['ref']);
            flash('Your price was sent to UniGo.', 'ok');
        } else flash('Enter a price of ₹100 or more.', 'err');
        $tab = 'requests';
    }

    if ($a === 'decline') {
        $b = row("SELECT * FROM bookings WHERE id = ? AND pilot_id = ? AND status = 'matched'", [(int) post('booking_id'), $pid]);
        if ($b) { booking_pilot_declined($b, $me, mb_substr(post('reason'), 0, 120)); flash('OK — the trip was returned to UniGo.'); }
        else flash('This trip can no longer be declined. Please call UniGo.', 'err');
    }

    if ($a === 'complete') {
        $b = row("SELECT * FROM bookings WHERE id = ? AND pilot_id = ? AND status = 'paid'", [(int) post('booking_id'), $pid]);
        if ($b && pickup_ts($b) <= time() + 3600) { booking_complete($b, 'pilot'); flash('Trip marked completed. Thank you!'); }
        else flash('You can complete a trip only after pickup time.', 'err');
    }

    if ($a === 'offer_ride') {
        $from = mb_substr(post('from'), 0, 120); $to = mb_substr(post('to'), 0, 120);
        $date = post('date'); $time = post('time');
        $fare = (int) post('fare'); $seats = (int) post('seats');
        $err = [];
        if (mb_strlen($from) < 2 || mb_strlen($to) < 2) $err[] = 'Enter From and To';
        if (!valid_date($date) || $date < date('Y-m-d')) $err[] = 'Choose a date from today';
        if ($time !== '' && !valid_time($time)) $err[] = 'Invalid time';
        if ($fare < 100) $err[] = 'Enter your minimum fare per person';
        $maxSeats = vehicle_max_seats((string) $me['vehicle_type']);
        if ($seats < 1 || $seats > $maxSeats) $err[] = "Seats must be 1–$maxSeats for your car";
        if (place_key($from) === place_key($to)) $err[] = 'From and To cannot be the same';
        $seatPrices = seat_prices_from_input((array) ($_POST['seat_price'] ?? []), (string) $me['vehicle_type']);
        if (!$err && rate_limited("ride-offer:$pid", 10, 86400)) $err[] = 'Too many ride offers today';
        if ($err) { flash(implode('. ', $err) . '.', 'err'); }
        else {
            $rid = insert('rides', [
                'pilot_id' => $pid, 'from_place' => $from, 'to_place' => $to, 'ride_date' => $date, 'ride_time' => $time ?: null,
                'pilot_fare' => $fare, 'seats_total' => $seats, 'seats_left' => $seats, 'note' => mb_substr(post('note'), 0, 255), 'seat_prices' => $seatPrices,
                'status' => 'pending', 'created_at' => now(), 'updated_at' => now(),
            ]);
            $line = "$from → $to, " . date('d M', strtotime($date)) . ($time ? ' ' . date('g:i A', strtotime($time)) : '') . ", $seats seats, min " . money($fare) . '/person';
            notify_whatsapp(null, (string) cfg('owner.phone'), 'owner', "Pilot {$me['name']} offered a ride: $line. Approve: " . url('admin/rides.php'));
            notify_email(null, (string) cfg('owner.email'), 'owner', '[UniGo] New ride offered by Pilot ' . $me['name'],
                email_layout('New Pilot ride to approve', email_table(['Pilot' => $me['name'] . ' — ' . show_phone($me['phone']), 'Vehicle' => $me['vehicle_type'] . ' ' . $me['vehicle_no'], 'Ride' => $line, 'Note' => post('note')])
                . '<p><a href="' . e(url('admin/rides.php')) . '">Approve or edit</a></p>'));
            flash('Ride sent to UniGo for approval. It goes live on the website once approved.');
        }
        $tab = 'rides';
    }

    if (in_array($a, ['seg_ok', 'seg_no'], true)) {
        $b = row("SELECT b.* FROM bookings b JOIN rides r ON r.id = b.ride_id WHERE b.id = ? AND r.pilot_id = ? AND b.seg_status = 'pending' AND b.status IN ('requested','confirmed')",
            [(int) post('booking_id'), $pid]);
        if (!$b) flash('This request is no longer open.', 'err');
        elseif ($a === 'seg_no') { seg_decline($b, $me); flash('OK — the passenger has been told.'); }
        else {
            $f = post('fare') === '' ? null : (int) post('fare');
            if ($f !== null && $f < 50) flash('Enter a price of ₹50 or more per seat.', 'err');
            else { seg_price_set($b, $me, $f); flash('Price confirmed. The passenger has been told.'); }
        }
        $tab = 'rides';
    }

    if ($a === 'close_ride') {
        q("UPDATE rides SET status = 'closed', updated_at = ? WHERE id = ? AND pilot_id = ?", [now(), (int) post('ride_id'), $pid]);
        flash('Ride closed.'); $tab = 'rides';
    }
    redirect($self . '?tab=' . $tab);
}

$me = current_pilot();
$trips = rows("SELECT b.*, c.name AS cname, c.phone AS cphone FROM bookings b JOIN customers c ON c.id = b.customer_id
    WHERE b.pilot_id = ? AND b.status IN ('matched','payment_review','paid') ORDER BY b.travel_date, b.travel_time", [$pid]);
$done = rows("SELECT b.*, f.pilot_rating FROM bookings b LEFT JOIN feedback f ON f.booking_id = b.id WHERE b.pilot_id = ? AND b.status = 'completed' ORDER BY b.completed_at DESC LIMIT 20", [$pid]);
$requests = rows("SELECT b.*, (SELECT fare_per_seat FROM quotes q WHERE q.booking_id = b.id AND q.pilot_id = ?) AS my_quote FROM bookings b
    WHERE b.status IN ('requested','confirmed') AND b.pilot_id IS NULL AND b.fare_mode IN ('request','offer','estimate') AND b.travel_date >= ? ORDER BY b.travel_date LIMIT 50", [$pid, date('Y-m-d')]);
$myRides = rows('SELECT * FROM rides WHERE pilot_id = ? ORDER BY ride_date DESC, id DESC LIMIT 30', [$pid]);
$segs = seg_requests($pid);
$maxSeats = vehicle_max_seats((string) $me['vehicle_type']);
$layout = seat_layout((string) $me['vehicle_type']);
$earned = 0; foreach ($done as $d) $earned += pilot_total($d);
$rating = pilot_rating($pid);
page_head('Pilot app', ['noindex' => true]);
?>
<section class="page-top"><div class="container" style="display:flex;justify-content:space-between;align-items:flex-end;gap:16px;flex-wrap:wrap">
  <div><p class="small light"><?= e(implode(' · ', array_filter([show_phone($me['phone']), trim($me['vehicle_type'] . ' ' . $me['vehicle_no'])]))) ?> · <a href="<?= e(url('account.php')) ?>" data-i18n="ac.title">My account</a> · <a href="<?= e(url('logout.php')) ?>" data-i18n="db.logout">Log out</a></p>
    <h1><span data-i18n="pa.hello">Hello,</span>&nbsp;<?= e($me['name']) ?> 🧑‍✈️</h1></div>
  <form method="post" style="display:flex;align-items:center;gap:12px;background:rgba(255,255,255,.08);padding:10px 16px;border-radius:999px">
    <?= csrf_field() ?><input type="hidden" name="action" value="online">
    <button class="switch <?= $me['online'] ? 'on' : '' ?>" aria-label="Online"></button>
    <span style="font-weight:700" data-i18n="<?= $me['online'] ? 'pa.online' : 'pa.offline' ?>"><?= $me['online'] ? 'You are online' : 'You are offline' ?></span>
  </form>
</div></section>

<div class="container" style="padding-bottom:60px">
  <?= flashes() ?>
  <div class="kpis">
    <div class="kpi"><span data-i18n="pa.trips">My trips</span><strong><?= count($trips) ?></strong></div>
    <div class="kpi"><span data-i18n="pa.done">Completed trips</span><strong><?= count($done) ?></strong></div>
    <div class="kpi"><span data-i18n="pa.earned">Earned (last 20 trips)</span><strong><?= money($earned) ?></strong></div>
    <div class="kpi"><span data-i18n="pa.rating">Your rating</span><strong><?= $rating ? '⭐ ' . $rating : '—' ?></strong></div>
  </div>
  <div class="filters">
    <a class="<?= $tab === 'trips' ? 'on' : '' ?>" href="?tab=trips" data-i18n="pa.trips">My trips</a>
    <a class="<?= $tab === 'rides' ? 'on' : '' ?>" href="?tab=rides"><span data-i18n="pa.rides2">Request passengers</span> <?= $segs ? '<span class="count">' . count($segs) . '</span>' : '' ?></a>
    <a class="<?= $tab === 'requests' ? 'on' : '' ?>" href="?tab=requests"><span data-i18n="pa.requests">Price requests</span> <?= $requests ? '<span class="count">' . count($requests) . '</span>' : '' ?></a>
  </div>

  <?php if ($tab === 'trips'): ?>
    <div class="panel live-share">
      <div><strong data-i18n="pa.liveT">📡 Live location</strong>
        <p class="small" data-i18n="pa.liveD">Turn this on when you start a trip — your paid customers can see where you are. Keep this page open (phone screen on) while driving.</p>
        <p class="small" id="liveStatus"><?= $me['last_loc_at'] ? 'Last shared: ' . e(date('d M, g:i A', strtotime($me['last_loc_at']))) : '' ?></p></div>
      <button type="button" class="btn btn-gold" id="liveBtn" data-on="Stop sharing" data-off="Share live location">Share live location</button>
    </div>
    <div class="panel">
      <?php if (!$trips): ?><p data-i18n="pa.none">Nothing right now.</p><?php endif; ?>
      <?php foreach ($trips as $b): ?>
        <div class="trip">
          <div><strong><?= e($b['from_place']) ?> → <?= e($b['to_place']) ?></strong>
            <div class="small"><?= e($b['ref']) ?> · <?= e(date('D d M, g:i A', strtotime($b['travel_date'] . ' ' . $b['travel_time']))) ?> · <?= (int) $b['seats'] ?> seat(s) · <span data-i18n="pa.youGet">You get</span> <?= money(pilot_total($b)) ?></div>
            <?php if (is_cash($b) && $b['total_amount'] !== null): ?><div class="cash-due small">💵 <span data-i18n="pa.collect">Cash trip — collect from customer:</span> <strong><?= money($b['total_amount']) ?></strong></div><?php endif; ?>
            <?php if ($fl = flight_line($b)): ?><div class="small">✈️ <?= e($fl) ?></div><?php endif; ?>
            <div class="small">👤 <?= e($b['cname']) ?> · <a href="tel:+<?= e($b['cphone']) ?>"><?= e(show_phone($b['cphone'])) ?></a> · 📍 <?= e($b['pickup_address']) ?>
              <?php if ($l = gmaps_link($b['pickup_lat'], $b['pickup_lng'], true)): ?> · <a href="<?= e($l) ?>" target="_blank" rel="noopener" data-i18n="pa.navPickup">Navigate to pickup</a><?php endif; ?></div>
            <?php if ($b['drop_address'] || $b['drop_lat']): ?><div class="small">🏁 <?= e($b['drop_address']) ?><?php if ($l = gmaps_link($b['drop_lat'], $b['drop_lng'], true)): ?> · <a href="<?= e($l) ?>" target="_blank" rel="noopener" data-i18n="pa.navDrop">Navigate to drop</a><?php endif; ?></div><?php endif; ?>
          </div>
          <div style="text-align:right">
            <?= $b['status'] === 'paid' ? status_badge('paid') : '<span class="badge" data-i18n="pa.waitPay">Waiting for payment</span>' ?>
            <?php if ($b['status'] === 'paid'): ?>
              <form method="post" style="margin-top:8px" data-confirm="Mark this trip as completed?"><?= csrf_field() ?><input type="hidden" name="action" value="complete"><input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>">
                <button class="btn btn-gold btn-sm" data-i18n="pa.complete">Trip completed</button></form>
            <?php endif; ?>
            <?php if ($b['status'] === 'matched'): ?>
              <details class="decline"><summary class="small danger-link" data-i18n="pa.cant">Can't do this trip?</summary>
                <form method="post" data-confirm="Return this trip to UniGo?"><?= csrf_field() ?><input type="hidden" name="action" value="decline"><input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>">
                  <select name="reason"><option>Not available on that day</option><option>Fare too low</option><option>Vehicle problem</option><option>Other</option></select>
                  <button class="btn btn-ghost btn-sm" data-i18n="pa.decline">Decline trip</button></form></details>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <?php if ($done): ?><div class="panel"><h3 data-i18n="pa.done">Completed trips</h3>
      <?php foreach ($done as $b): ?><div class="trip"><div><strong><?= e($b['from_place']) ?> → <?= e($b['to_place']) ?></strong><div class="small"><?= e($b['ref']) ?> · <?= e(date('d M', strtotime($b['travel_date']))) ?> · <?= money(pilot_total($b)) ?></div></div><span><?= $b['pilot_rating'] ? '⭐ ' . (int) $b['pilot_rating'] : '' ?></span></div><?php endforeach; ?>
    </div><?php endif; ?>

  <?php elseif ($tab === 'rides'): ?>
    <?php if ($segs): ?>
    <div class="panel" id="onway"><h3 data-i18n="pa.segT">Passengers joining on the way — please confirm the price</h3>
      <p class="small" data-i18n="pa.segD">The price is worked out per km in the same proportion as your full-ride price. Accept it, or type your price per seat.</p>
      <?php foreach ($segs as $b): ?>
        <div class="trip">
          <div><strong><?= e($b['from_place']) ?> → <?= e($b['to_place']) ?></strong> <span class="small">(~<?= (int) $b['seg_km'] ?> km)</span>
            <div class="small"><span data-i18n="pa.onRide">On your ride</span> <?= e($b['ride_from'] . ' → ' . $b['ride_to']) ?> · <?= e(date('D d M', strtotime($b['travel_date']))) ?> · <?= (int) $b['seats'] ?> seat(s)</div>
            <div class="small"><span data-i18n="pa.suggested">Suggested for you:</span> <strong><?= money((int) $b['pilot_fare']) ?></strong>/seat (<span data-i18n="pa.fullRide">full ride</span> <?= money((int) $b['ride_pilot_fare']) ?>) · <span data-i18n="pa.youGet">You get</span> <?= money(pilot_total($b)) ?></div></div>
          <form method="post" style="display:flex;gap:6px;flex-wrap:wrap;align-items:center"><?= csrf_field() ?><input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>">
            <div class="money-input" style="width:130px"><span>₹</span><input name="fare" type="number" min="50" step="10" placeholder="<?= (int) $b['pilot_fare'] ?>"></div>
            <button class="btn btn-gold btn-sm" name="action" value="seg_ok" data-i18n="pa.segOk">Accept</button>
            <button class="btn btn-ghost btn-sm" name="action" value="seg_no" data-i18n="pa.segNo">Can't pick up</button></form>
        </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <form method="post" class="panel">
      <?= csrf_field() ?><input type="hidden" name="action" value="offer_ride">
      <h3 data-i18n="pa.offerT2">Request passengers — post your trip, seats &amp; price per seat</h3>
      <p class="small" style="margin-bottom:12px" data-i18n="pa.offerD">Tell us your trip and the minimum you expect per person. UniGo checks it, adds it to the website and customers book your seats.</p>
      <div class="row">
        <div class="field"><label data-i18n="bk.from">From</label><input name="from" list="places" required placeholder="Town"></div>
        <div class="field"><label data-i18n="bk.to">To</label><input name="to" list="places" required placeholder="Chennai"></div>
      </div>
      <div class="row">
        <div class="field"><label data-i18n="bk.date">Date</label><input name="date" type="date" min="<?= date('Y-m-d') ?>" required></div>
        <div class="field"><label data-i18n="pa.timeOpt">Time (optional)</label><input name="time" type="time"></div>
      </div>
      <div class="row">
        <div class="field"><label data-i18n="pa.pricePerSeat">Your price per seat (₹)</label><div class="money-input"><span>₹</span><input name="fare" type="number" min="100" step="10" required placeholder="800"></div></div>
        <div class="field"><label><span data-i18n="pa.seatsAvail">Seats available</span> (max <?= $maxSeats ?>)</label><input name="seats" type="number" min="1" max="<?= $maxSeats ?>" value="<?= min(4, $maxSeats) ?>" required></div>
      </div>
      <p class="small" data-i18n="pa.onwayNote">Passengers can also join on the way (a town between From and To). You confirm their price first.</p>
      <?php if (seat_select_on() && $layout): ?>
        <details class="field"><summary data-i18n="pa.seatPricesT">Different price for each seat? (optional)</summary>
          <p class="small" data-i18n="pa.seatPricesD">Leave empty to use the same price for every seat. Passengers then pick their seats.</p>
          <div class="row3"><?php foreach ($layout as $code => $lbl): ?>
            <div class="field"><label><?= e($lbl) ?></label><div class="money-input"><span>₹</span><input name="seat_price[<?= e($code) ?>]" type="number" min="100" step="10"></div></div>
          <?php endforeach; ?></div></details>
      <?php endif; ?>
      <div class="field"><label data-i18n="bf.notes">Note (optional)</label><input name="note" placeholder="AC, luggage space, stops on the way…"></div>
      <button class="btn btn-gold" data-i18n="pa.sendRide2">Post request (UniGo approves it)</button>
    </form>
    <div class="panel"><h3 data-i18n="pa.myRides">My ride offers</h3>
      <?php if (!$myRides): ?><p class="small" data-i18n="pa.none">Nothing right now.</p><?php endif; ?>
      <?php foreach ($myRides as $r): ?>
        <div class="trip">
          <div><strong><?= e($r['from_place']) ?> → <?= e($r['to_place']) ?></strong>
            <div class="small"><?= e(date('D d M', strtotime($r['ride_date']))) ?><?= $r['ride_time'] ? ' · ' . e(date('g:i A', strtotime($r['ride_time']))) : '' ?> · <?= (int) $r['seats_left'] ?>/<?= (int) $r['seats_total'] ?> seats left · <span data-i18n="pa.youGet">You get</span> <?= money($r['pilot_fare']) ?>/person</div>
            <?php if ($r['seat_prices'] && ($sp = json_decode($r['seat_prices'], true))): ?><div class="small">💺 <?= e(implode(' · ', array_map(fn($c, $v) => ($layout[$c] ?? $c) . ' ' . money((int) $v), array_keys($sp), $sp))) ?></div><?php endif; ?>
            <?php if ($r['admin_note']): ?><div class="small">💬 UniGo: <?= e($r['admin_note']) ?></div><?php endif; ?></div>
          <div style="text-align:right"><span class="badge <?= ['published' => 'green', 'rejected' => 'red'][$r['status']] ?? '' ?>"><?= e(RIDE_STATUSES[$r['status']]) ?></span>
            <?php if (in_array($r['status'], ['pending', 'published'], true)): ?>
              <form method="post" style="margin-top:6px" data-confirm="Close this ride? Customers can no longer book it."><?= csrf_field() ?><input type="hidden" name="action" value="close_ride"><input type="hidden" name="ride_id" value="<?= (int) $r['id'] ?>"><button class="link small">Close</button></form>
            <?php endif; ?></div>
        </div>
      <?php endforeach; ?>
    </div>

  <?php else: ?>
    <div class="panel">
      <p class="small" style="margin-bottom:10px" data-i18n="pa.reqD">Quote your price for these trips. UniGo picks the best one.</p>
      <?php if (!$requests): ?><p data-i18n="pa.none">Nothing right now.</p><?php endif; ?>
      <?php foreach ($requests as $b): ?>
        <div class="trip">
          <div><strong><?= e($b['from_place']) ?> → <?= e($b['to_place']) ?></strong>
            <div class="small"><?= e(TRIP_TYPES[$b['trip_type']]) ?> · <?= e(date('D d M, g:i A', strtotime($b['travel_date'] . ' ' . $b['travel_time']))) ?> · <?= (int) $b['seats'] ?> seat(s)</div>
            <?php if ($b['fare_mode'] === 'offer'): ?><div class="small">💰 Customer offers <?= money($b['fare_per_seat']) ?> <?= e(unit_label($b)) ?></div><?php endif; ?>
            <?php if ($b['fare_mode'] === 'estimate'): ?><div class="small">📏 Website estimate <?= money($b['fare_per_seat']) ?> <?= e(unit_label($b)) ?><?= $b['est_km'] ? ' · ~' . (int) $b['est_km'] . ' km' : '' ?> — send your final price</div><?php endif; ?>
            <?php if ((int) $b['extra_per_seat'] > 0): ?><div class="small"><span class="badge green">+<?= money($b['extra_per_seat']) ?> extra</span> <?= e(unit_label($b)) ?> from the customer</div><?php endif; ?>
            <?php if ($b['trip_type'] === 'full' && $b['vehicle']): ?><div class="small">🚘 <?= e(VEHICLES[$b['vehicle']] ?? $b['vehicle']) ?><?= $b['round_trip'] ? ' · Return trip' : ' · One way' ?></div><?php endif; ?>
            <?php if ($b['my_quote']): ?><div class="small"><span data-i18n="pa.yourQuote">Your price</span>: <strong><?= money($b['my_quote']) ?></strong></div><?php endif; ?>
          </div>
          <form method="post" class="inline-btn" style="max-width:260px"><?= csrf_field() ?><input type="hidden" name="action" value="quote"><input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>">
            <input name="fare" type="number" min="100" step="10" placeholder="₹ <?= e(unit_label($b)) ?>" required><button class="btn btn-gold btn-sm" data-i18n="pa.quote">Send price</button></form>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
<?= places_datalist() ?>
<script>
(() => {
  const btn = document.getElementById('liveBtn'); if (!btn) return;
  const st = document.getElementById('liveStatus'), csrf = document.querySelector('meta[name=csrf]').content;
  const api = (document.querySelector('meta[name=base]')?.content || '/') + 'api/pilot-location.php';
  let watch = null, last = 0, wake = null;
  async function send(p) {
    if (Date.now() - last < 15000) return;   // at most every 15 s
    last = Date.now();
    try {
      const r = await fetch(api, { method: 'POST', body: new URLSearchParams({ csrf, lat: p.coords.latitude, lng: p.coords.longitude }) });
      st.textContent = r.ok ? '✅ Sharing — last sent ' + new Date().toLocaleTimeString() : '⚠️ Could not send location';
    } catch { st.textContent = '⚠️ No internet — will retry'; }
  }
  btn.addEventListener('click', async () => {
    if (watch !== null) { navigator.geolocation.clearWatch(watch); watch = null; wake?.release?.(); btn.textContent = btn.dataset.off; st.textContent = 'Stopped.'; return; }
    if (!navigator.geolocation) { st.textContent = 'This phone/browser cannot share location.'; return; }
    watch = navigator.geolocation.watchPosition(send, e => { st.textContent = '⚠️ Please allow location access for this website.'; }, { enableHighAccuracy: true, maximumAge: 10000 });
    try { wake = await navigator.wakeLock?.request('screen'); } catch {}
    btn.textContent = btn.dataset.on; st.textContent = 'Starting…';
  });
})();
</script>
<?php page_foot();
