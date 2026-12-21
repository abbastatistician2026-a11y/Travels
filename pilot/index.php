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

    if ($a === 'quote') {   // counter-price: the passenger accepts it or offers more
        $b = row("SELECT * FROM bookings WHERE id = ? AND status IN ('requested','confirmed') AND pilot_id IS NULL AND ride_id IS NULL", [(int) post('booking_id')]);
        $err = $b ? pilot_counter($b, $me, (int) post('fare'), post('note')) : 'This request is no longer open.';
        flash($err ?: 'Your price was sent. Passenger pays ' . money(customer_price_for((int) post('fare'))) . '.', $err ? 'err' : 'ok');
        $tab = 'requests';
    }

    if ($a === 'accept') {   // take an open request at its price — first Pilot wins
        $b = booking_get((int) post('booking_id'));
        [$nb, $err] = $b ? pilot_accept($b, $me, 'website') : [null, 'This request is no longer open.'];
        if ($nb) { flash($nb['status'] === 'paid' ? 'Trip confirmed! It is now in My trips.' : 'Accepted! The passenger is paying online — you will be told when it is confirmed.', 'ok', 'pa.acceptOk'); $tab = 'trips'; }
        else { flash($err, 'err'); $tab = 'requests'; }
    }

    if ($a === 'cancel_request') {   // Pilots cannot cancel an accepted trip — they ask UniGo
        $b = row('SELECT * FROM bookings WHERE id = ? AND pilot_id = ?', [(int) post('booking_id'), $pid]);
        [$why, $err] = cancel_reason_from(PILOT_CANCEL_REASONS, post('reason_key'), post('reason'), true);
        if (!$err) $err = $b ? pilot_cancel_request($b, $me, $why) : 'Trip not found.';
        flash($err ?: 'Your request was sent to UniGo. The trip stays yours until UniGo approves.', $err ? 'err' : 'ok');
    }

    if ($a === 'arrived') {
        $b = row("SELECT * FROM bookings WHERE id = ? AND pilot_id = ? AND status IN ('paid','matched','payment_review')", [(int) post('booking_id'), $pid]);
        if ($b && pickup_ts($b) - time() <= 3 * 3600) { booking_arrived($b); flash('The passenger has been told you have arrived.'); }
        else flash('You can say you have arrived only close to the pickup time.', 'err');
    }

    if ($a === 'complete') {
        $b = row("SELECT * FROM bookings WHERE id = ? AND pilot_id = ? AND status = 'paid'", [(int) post('booking_id'), $pid]);
        if ($b && pickup_ts($b) <= time() + 3600) { booking_complete($b, 'pilot'); flash('Trip marked completed. Thank you!'); }
        else flash('You can complete a trip only after pickup time.', 'err');
    }

    if ($a === 'offer_ride') {
        [$err, $msg] = ride_offer_create($me, ['from' => post('from'), 'to' => post('to'), 'date' => post('date'), 'time' => post('time'),
            'fare' => post('fare'), 'seats' => post('seats'), 'note' => post('note'), 'seat_prices' => (array) ($_POST['seat_price'] ?? [])]);
        flash($err ? implode('. ', $err) . '.' : $msg, $err ? 'err' : 'ok');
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

    if ($a === 'expense_add') {
        $err = pilot_expense_add($pid, ['kind' => post('kind'), 'amount' => (int) post('amount'), 'note' => post('note'), 'date' => post('date'), 'booking_id' => (int) post('booking_id')]);
        flash($err ?: 'Saved.', $err ? 'err' : 'ok');
        $tab = 'money';
    }
    if ($a === 'expense_del') { pilot_expense_delete($pid, (int) post('id')); flash('Deleted.'); $tab = 'money'; }
    if ($a === 'rate') {
        $err = pilot_rate_passenger($pid, (int) post('booking_id'), (int) post('rating'), post('note'));
        flash($err ?: 'Thank you!', $err ? 'err' : 'ok');
        $tab = 'money';
    }

    if ($a === 'ride_cancel_request') {   // a ride with bookings: UniGo decides
        $r = row('SELECT * FROM rides WHERE id = ? AND pilot_id = ?', [(int) post('ride_id'), $pid]);
        [$why, $err] = cancel_reason_from(PILOT_CANCEL_REASONS, post('reason_key'), post('reason'), true);
        if (!$err) $err = $r ? ride_cancel_request($r, $me, $why) : 'Ride not found.';
        flash($err ?: 'Your request was sent to UniGo. The ride stays as it is until UniGo approves.', $err ? 'err' : 'ok'); $tab = 'rides';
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
$done = pilot_done_list($pid);
// Any open request: Pilots can send their own price. Prices are shown IN HAND for the Pilot.
$requests = board_requests($pid);
$stats = pilot_stats($pid);
$month = pilot_stats($pid, date('Y-m-01'));
$showPax = show_passenger_details();
$saved = pilot_saved_prices($pid);
$myRides = rows('SELECT * FROM rides WHERE pilot_id = ? ORDER BY ride_date DESC, id DESC LIMIT 30', [$pid]);
$segs = seg_requests($pid);
$maxSeats = vehicle_max_seats((string) $me['vehicle_type']);
$layout = seat_layout((string) $me['vehicle_type']);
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
    <div class="kpi"><span data-i18n="pa.kRides">Rides done</span><strong><?= $stats['rides'] ?></strong></div>
    <div class="kpi"><span data-i18n="pa.kPax">Passengers picked</span><strong><?= $stats['passengers'] ?></strong></div>
    <div class="kpi"><span data-i18n="pa.kEarned">Total earned</span><strong><?= money($stats['earned']) ?></strong></div>
    <div class="kpi"><span data-i18n="pa.rating">Your rating</span><strong><?= $stats['rating'] ? '⭐ ' . $stats['rating'] : '—' ?></strong></div>
  </div>
  <div class="filters">
    <a class="<?= $tab === 'trips' ? 'on' : '' ?>" href="?tab=trips" data-i18n="pa.trips">My trips</a>
    <a class="<?= $tab === 'rides' ? 'on' : '' ?>" href="?tab=rides"><span data-i18n="pa.rides2">Request passengers</span> <?= $segs ? '<span class="count">' . count($segs) . '</span>' : '' ?></a>
    <a class="<?= $tab === 'requests' ? 'on' : '' ?>" href="?tab=requests"><span data-i18n="pa.requests2">Ride requests</span> <?= $requests ? '<span class="count">' . count($requests) . '</span>' : '' ?></a>
    <a class="<?= $tab === 'money' ? 'on' : '' ?>" href="?tab=money"><span data-i18n="pa.money">My money</span> <?= ($n = count(array_filter($done, fn($d) => $d['can_rate']))) ? '<span class="count">' . $n . '</span>' : '' ?></a>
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
            <div class="small">👤 <?= e($b['cname']) ?> · <?php if ($showPax): ?><a href="tel:+<?= e($b['cphone']) ?>"><?= e(show_phone($b['cphone'])) ?></a><?php else: ?>📞 <a href="tel:+<?= e(support_phone()) ?>" data-i18n="pa.callUnigo">Call UniGo to reach the passenger</a><?php endif; ?> · 📍 <?= e($b['pickup_address']) ?>
              <?php if ($l = gmaps_link($b['pickup_lat'], $b['pickup_lng'], true)): ?> · <a href="<?= e($l) ?>" target="_blank" rel="noopener" data-i18n="pa.navPickup">Navigate to pickup</a><?php endif; ?></div>
            <?php if ($b['drop_address'] || $b['drop_lat']): ?><div class="small">🏁 <?= e($b['drop_address']) ?><?php if ($l = gmaps_link($b['drop_lat'], $b['drop_lng'], true)): ?> · <a href="<?= e($l) ?>" target="_blank" rel="noopener" data-i18n="pa.navDrop">Navigate to drop</a><?php endif; ?></div><?php endif; ?>
          </div>
          <div style="text-align:right">
            <?= $b['status'] === 'paid' ? status_badge('paid') : '<span class="badge" data-i18n="pa.waitPay">Waiting for payment</span>' ?>
            <?php if (!(((int) $b['reminded']) & 4) && pickup_ts($b) - time() <= 3 * 3600 && pickup_ts($b) - time() > -6 * 3600): ?>
              <form method="post" style="margin-top:8px"><?= csrf_field() ?><input type="hidden" name="action" value="arrived"><input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>">
                <button class="btn btn-ghost btn-sm" data-i18n="pa.arrived">📍 I've arrived</button></form>
            <?php elseif (((int) $b['reminded']) & 4): ?><div class="small" style="margin-top:6px" data-i18n="pa.arrivedDone">📍 Passenger told you arrived</div>
            <?php endif; ?>
            <?php if ($b['status'] === 'paid'): ?>
              <form method="post" style="margin-top:8px" data-confirm="Mark this trip as completed?"><?= csrf_field() ?><input type="hidden" name="action" value="complete"><input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>">
                <button class="btn btn-gold btn-sm" data-i18n="pa.complete">Trip completed</button></form>
            <?php endif; ?>
            <?php if (!empty($b['pilot_cancel_at'])): ?><div class="badge" style="margin-top:8px" data-i18n="pa.cancelAsked">Cancellation asked — waiting for UniGo</div>
            <?php elseif (can_request_cancel($b)): ?>
              <details class="decline"><summary class="small danger-link" data-i18n="pa.cantDo">Can't do this trip? Ask UniGo</summary>
                <p class="small" data-i18n="pa.noCancel">You cannot cancel an accepted trip yourself. UniGo checks your reason and decides.</p>
                <form method="post" data-confirm="Send your cancellation request to UniGo?"><?= csrf_field() ?><input type="hidden" name="action" value="cancel_request"><input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>">
                  <?= reason_select(PILOT_CANCEL_REASONS, 'pr') ?>
                  <button class="btn btn-ghost btn-sm" data-i18n="pa.askCancel">Request cancellation</button></form></details>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

  <?php elseif ($tab === 'rides'): ?>
    <?php if ($segs): ?>
    <div class="panel" id="onway"><h3 data-i18n="pa.segT2">Passengers waiting for your OK</h3>
      <p class="small" data-i18n="pa.segD">The price is worked out per km in the same proportion as your full-ride price. Accept it, or type your price per seat.</p>
      <?php foreach ($segs as $b): ?>
        <div class="trip">
          <div><strong><?= e($b['from_place']) ?> → <?= e($b['to_place']) ?></strong> <?php if ($b['seg_km']): ?><span class="small">(~<?= (int) $b['seg_km'] ?> km)</span><?php endif; ?>
            <div class="small"><span data-i18n="pa.onRide">On your ride</span> <?= e($b['ride_from'] . ' → ' . $b['ride_to']) ?> · <?= e(date('D d M', strtotime($b['travel_date']))) ?> · <?= (int) $b['seats'] ?> seat(s)</div>
            <?php if ($b['fare_mode'] === 'offer'): ?><div class="small">💰 <span data-i18n="pa.paxOffers">Passenger's own price, in your hand:</span> <strong><?= money((int) $b['pilot_fare']) ?></strong>/seat<?php if ($rf = booking_ref_in_hand($b)): ?> · <span data-i18n="pa.normal">Normal</span> <?= money($rf) ?><?php endif; ?> · <span data-i18n="pa.youGet">You get</span> <?= money(pilot_total($b)) ?></div>
            <?php else: ?><div class="small"><span data-i18n="pa.suggested">Suggested for you:</span> <strong><?= money((int) $b['pilot_fare']) ?></strong>/seat (<span data-i18n="pa.fullRide">full ride</span> <?= money((int) $b['ride_pilot_fare']) ?>) · <span data-i18n="pa.youGet">You get</span> <?= money(pilot_total($b)) ?></div><?php endif; ?></div>
          <form method="post" style="display:flex;gap:6px;flex-wrap:wrap;align-items:center"><?= csrf_field() ?><input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>">
            <div class="money-input" style="width:130px"><span>₹</span><input name="fare" type="number" min="50" step="10" placeholder="<?= (int) $b['pilot_fare'] ?>"></div>
            <button class="btn btn-gold btn-sm" name="action" value="seg_ok" data-i18n="pa.segOk">Accept</button>
            <button class="btn btn-ghost btn-sm" name="action" value="seg_no" data-i18n="pa.segNo">Can't pick up</button></form>
        </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <form method="post" class="panel" id="offerForm" data-saved="<?= e(json_encode($saved)) ?>" data-guide="<?= pilot_guide_on() ? '1' : '0' ?>">
      <?= csrf_field() ?><input type="hidden" name="action" value="offer_ride">
      <h3 data-i18n="pa.offerT2">Request passengers — post your trip, seats &amp; price per seat</h3>
      <p class="small" style="margin-bottom:12px" data-i18n="<?= auto_mode_on() ? 'pa.offerD3' : 'pa.offerD' ?>"><?= auto_mode_on() ? 'Post your trip and your price per seat. It goes live on the website and app at once — passengers book your seats.' : 'Tell us your trip and the minimum you expect per person. UniGo checks it, adds it to the website and customers book your seats.' ?></p>
      <?= fair_price_box() ?>
      <div class="row">
        <div class="field"><label data-i18n="bk.from">From</label><input name="from" list="places" required placeholder="Town"></div>
        <div class="field"><label data-i18n="bk.to">To</label><input name="to" list="places" required placeholder="Chennai"></div>
      </div>
      <div class="row">
        <div class="field"><label data-i18n="bk.date">Date</label><input name="date" type="date" min="<?= date('Y-m-d') ?>" required></div>
        <div class="field"><label data-i18n="pa.timeOpt">Time (optional)</label><input name="time" type="time"></div>
      </div>
      <div class="row">
        <div class="field"><label data-i18n="pa.pricePerSeat2">Your price per seat — in your hand (₹)</label><div class="money-input"><span>₹</span><input name="fare" type="number" min="100" step="10" required placeholder="800"></div>
          <p class="small" id="priceHint" aria-live="polite"></p></div>
        <div class="field"><label><span data-i18n="pa.seatsAvail">Seats available</span> (max <?= $maxSeats ?>)</label><input name="seats" type="number" min="1" max="<?= $maxSeats ?>" value="<?= min(4, $maxSeats) ?>" required></div>
      </div>
      <?php if (pilot_guide_on()): ?><div class="guide-box"><button type="button" class="btn btn-navy btn-sm" id="guideBtn" data-i18n="pa.guide">🧭 Guide me</button><div id="guideOut" class="small" aria-live="polite"></div></div><?php endif; ?>
      <p class="small" data-i18n="pa.onwayNote">Passengers can also join on the way (a town between From and To). You confirm their price first.</p>
      <?php if (seat_select_on() && $layout): ?>
        <details class="field"><summary data-i18n="pa.seatPricesT">Different price for each seat? (optional)</summary>
          <p class="small" data-i18n="pa.seatPricesD">Leave empty to use the same price for every seat. Passengers then pick their seats.</p>
          <div class="row3"><?php foreach ($layout as $code => $lbl): ?>
            <div class="field"><label><?= e($lbl) ?></label><div class="money-input"><span>₹</span><input name="seat_price[<?= e($code) ?>]" type="number" min="100" step="10"></div></div>
          <?php endforeach; ?></div></details>
      <?php endif; ?>
      <div class="field"><label data-i18n="bf.notes">Note (optional)</label><input name="note" placeholder="AC, luggage space, stops on the way…"></div>
      <button class="btn btn-gold" data-i18n="<?= auto_mode_on() ? 'pa.publish' : 'pa.sendRide2' ?>"><?= auto_mode_on() ? 'Publish now' : 'Post request (UniGo approves it)' ?></button>
    </form>
    <div class="panel"><h3 data-i18n="pa.myRides">My ride offers</h3>
      <?php if (!$myRides): ?><p class="small" data-i18n="pa.none">Nothing right now.</p><?php endif; ?>
      <?php foreach ($myRides as $r): ?>
        <div class="trip">
          <div><strong><?= e($r['from_place']) ?> → <?= e($r['to_place']) ?></strong>
            <div class="small"><?= e(date('D d M', strtotime($r['ride_date']))) ?><?= $r['ride_time'] ? ' · ' . e(date('g:i A', strtotime($r['ride_time']))) : '' ?> · <?= (int) $r['seats_left'] ?>/<?= (int) $r['seats_total'] ?> seats left · <span data-i18n="pa.youGet">You get</span> <?= money($r['pilot_fare']) ?>/person</div>
            <?php if ($r['seat_prices'] && ($sp = json_decode($r['seat_prices'], true))): ?><div class="small">💺 <?= e(implode(' · ', array_map(fn($c, $v) => ($layout[$c] ?? $c) . ' ' . money((int) $v), array_keys($sp), $sp))) ?></div><?php endif; ?>
            <?php if ($r['admin_note']): ?><div class="small">💬 UniGo: <?= e($r['admin_note']) ?></div><?php endif; ?>
            <?php if ($sh = ride_share($r)): ?>
              <div class="share-row">
                <span class="small" data-i18n="pa.shareRide">📣 Share this ride — passengers book from the link:</span>
                <a class="btn btn-sm wa-btn" target="_blank" rel="noopener" href="https://wa.me/?text=<?= rawurlencode($sh['text']) ?>">WhatsApp</a>
                <a class="btn btn-sm btn-ghost" target="_blank" rel="noopener" href="https://www.facebook.com/sharer/sharer.php?u=<?= rawurlencode($sh['url']) ?>">Facebook</a>
                <button type="button" class="btn btn-sm btn-ghost" data-share-text="<?= e($sh['text']) ?>" data-share-url="<?= e($sh['url']) ?>" data-i18n="pa.shareMore">Instagram / Status / more</button>
                <button type="button" class="btn btn-sm btn-ghost" data-copy="<?= e($sh['text']) ?>" data-i18n="pa.copyLink">Copy text + link</button>
              </div>
            <?php endif; ?></div>
          <div style="text-align:right"><span class="badge <?= ['published' => 'green live-dot', 'rejected' => 'red'][$r['status']] ?? '' ?>"><?= e(RIDE_STATUSES[$r['status']]) ?></span>
            <?php if (in_array($r['status'], ['pending', 'published'], true)): ?>
              <form method="post" style="margin-top:6px" data-confirm="Close this ride? Customers can no longer book it."><?= csrf_field() ?><input type="hidden" name="action" value="close_ride"><input type="hidden" name="ride_id" value="<?= (int) $r['id'] ?>"><button class="btn-close-ride" data-i18n="pa.closeRide">■ Close booking</button></form>
            <?php endif; ?>
            <?php if (!empty($r['cancel_req_at'])): ?><div class="small" style="margin-top:6px">⏳ <span data-i18n="pa.rideCancelAsked">Cancellation asked — waiting for UniGo</span></div>
            <?php elseif (ride_can_request_cancel($r)): ?>
              <details class="decline" style="margin-top:6px;text-align:left"><summary class="small danger-link" data-i18n="pa.rideCantDo">Can't do this ride? Ask UniGo to cancel</summary>
                <p class="small" data-i18n="pa.rideNoCancel">Passengers have booked this ride, so UniGo checks your reason and decides. If approved, they get a full refund.</p>
                <form method="post" data-confirm="Send your cancellation request to UniGo?"><?= csrf_field() ?><input type="hidden" name="action" value="ride_cancel_request"><input type="hidden" name="ride_id" value="<?= (int) $r['id'] ?>">
                  <?= reason_select(PILOT_CANCEL_REASONS, 'pr') ?>
                  <button class="btn btn-ghost btn-sm" data-i18n="pa.askCancel">Request cancellation</button></form></details>
            <?php endif; ?></div>
        </div>
      <?php endforeach; ?>
    </div>

  <?php elseif ($tab === 'money'): ?>
    <div class="panel">
      <h3 data-i18n="pa.moneyT">My money</h3>
      <div class="money-grid">
        <div><span class="small" data-i18n="pa.thisMonth">This month</span><strong><?= money($month['earned']) ?></strong><small><span data-i18n="pa.spent">Spent</span> <?= money($month['expenses']) ?> · <span data-i18n="pa.profit">Profit</span> <b class="<?= $month['profit'] < 0 ? 'neg' : 'pos' ?>"><?= money($month['profit']) ?></b></small></div>
        <div><span class="small" data-i18n="pa.allTime">All time</span><strong><?= money($stats['earned']) ?></strong><small><span data-i18n="pa.spent">Spent</span> <?= money($stats['expenses']) ?> · <span data-i18n="pa.profit">Profit</span> <b class="<?= $stats['profit'] < 0 ? 'neg' : 'pos' ?>"><?= money($stats['profit']) ?></b></small></div>
      </div>
      <p class="small" data-i18n="pa.moneyD">Adding your costs is optional — it only helps you see your real profit. Only you can see it.</p>
    </div>
    <form method="post" class="panel"><?= csrf_field() ?><input type="hidden" name="action" value="expense_add">
      <h3 data-i18n="pa.addExp">➕ Add a cost</h3>
      <div class="chip-pick"><?php $i = 0; foreach (EXPENSE_KINDS as $k => $lbl): ?><label><input type="radio" name="kind" value="<?= e($k) ?>" <?= $i++ ? '' : 'checked' ?>><span data-i18n="pa.exp.<?= e($k) ?>"><?= e($lbl) ?></span></label><?php endforeach; ?></div>
      <div class="row">
        <div class="field"><label data-i18n="pa.amount">Amount (₹)</label><div class="money-input"><span>₹</span><input name="amount" type="number" min="1" required inputmode="numeric"></div></div>
        <div class="field"><label data-i18n="bk.date">Date</label><input name="date" type="date" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>"></div>
      </div>
      <div class="field"><label data-i18n="bf.notes">Note (optional)</label><input name="note" maxlength="150"></div>
      <button class="btn btn-gold" data-i18n="pa.save">Save</button>
    </form>
    <?php if ($done): ?><div class="panel"><h3 data-i18n="pa.done">Completed trips</h3>
      <p class="small" data-i18n="pa.rateD">Rate your passengers — only UniGo sees it.</p>
      <?php foreach ($done as $d): ?><div class="trip"><div><strong><?= e($d['from']) ?> → <?= e($d['to']) ?></strong><div class="small"><?= e(date('d M', strtotime($d['date']))) ?> · <?= (int) $d['seats'] ?> <span data-i18n="pa.seatsW">seat(s)</span> · <?= money($d['earned']) ?></div></div>
        <div style="text-align:right"><?php if ($d['rated']): ?><span class="small">⭐ <?= (int) $d['rated'] ?></span>
        <?php elseif ($d['can_rate']): ?><form method="post" class="rate-pax"><?= csrf_field() ?><input type="hidden" name="action" value="rate"><input type="hidden" name="booking_id" value="<?= (int) $d['id'] ?>">
          <span class="stars"><?php for ($i = 5; $i >= 1; $i--): ?><input type="radio" id="r<?= (int) $d['id'] . '_' . $i ?>" name="rating" value="<?= $i ?>" required><label for="r<?= (int) $d['id'] . '_' . $i ?>" title="<?= $i ?>">★</label><?php endfor; ?></span>
          <button class="btn btn-ghost btn-sm" data-i18n="pa.rate">Rate passenger</button></form><?php endif; ?></div></div><?php endforeach; ?>
    </div><?php endif; ?>
    <?php $exps = pilot_expenses_list($pid); if ($exps): ?><div class="panel"><h3 data-i18n="pa.costs">My costs</h3>
      <?php foreach ($exps as $x): ?><div class="trip"><div><strong><?= e($x['label']) ?></strong> <?= money($x['amount']) ?><div class="small"><?= e(date('d M Y', strtotime($x['date']))) ?><?= $x['note'] !== '' ? ' · ' . e($x['note']) : '' ?></div></div>
        <form method="post" data-confirm="Delete this cost?"><?= csrf_field() ?><input type="hidden" name="action" value="expense_del"><input type="hidden" name="id" value="<?= (int) $x['id'] ?>"><button class="link small" data-i18n="pa.del">Delete</button></form></div><?php endforeach; ?>
    </div><?php endif; ?>

  <?php else: ?>
    <div class="panel">
      <p class="small" style="margin-bottom:10px" data-i18n="pa.reqD3">Passengers looking for a ride. Accept at their price, or send your own price — they can accept it or offer more. First Pilot to accept gets the trip.</p>
      <?= fair_price_box() ?>
      <?php if (!$requests): ?><p data-i18n="pa.none">Nothing right now.</p><?php endif; ?>
      <?php foreach ($requests as $b): $j = board_json($b); ?>
        <div class="req-card">
          <div class="req-head"><strong><?= e($b['from_place']) ?> → <?= e($b['to_place']) ?></strong><span class="badge"><?= e($j['kind']) ?></span></div>
          <div class="req-grid small">
            <span>👤 <?= e($j['passenger_name']) ?></span>
            <span>📅 <?= e(date('D d M, g:i A', strtotime($b['travel_date'] . ' ' . $b['travel_time']))) ?></span>
            <span>💺 <?= (int) $b['seats'] ?> <?= $b['trip_type'] === 'full' ? 'passenger(s)' : 'seat(s)' ?></span>
            <span>📍 <?= e($b['pickup_address']) ?></span>
            <?php if ($b['drop_address']): ?><span>🏁 <?= e($b['drop_address']) ?></span><?php endif; ?>
            <?php if ($fl = flight_line($b)): ?><span>✈️ <?= e($fl) ?></span><?php endif; ?>
          </div>
          <?php if ($j['offer'] !== null): ?><div class="req-price"><?= $j['own_offer'] ? '<span data-i18n="pa.paxOffers">Passenger\'s own price, in your hand:</span>' : '<span data-i18n="pa.inHand">In your hand:</span>' ?> <strong><?= money($j['offer']) ?></strong> <?= e($j['unit']) ?>
            <?php if ($j['normal']): ?><span class="small"> · <span data-i18n="pa.normal">Normal</span> <?= money($j['normal']) ?></span><?php endif; ?>
            <?php if ($j['extra']): ?> <span class="badge green">+<?= money($j['extra']) ?> extra</span><?php endif; ?></div><?php endif; ?>
          <div class="req-actions">
            <?php if ($j['can_accept']): ?>
              <form method="post" data-confirm="Accept this trip? You cannot cancel it yourself later."><?= csrf_field() ?><input type="hidden" name="action" value="accept"><input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>">
                <button class="btn btn-gold btn-sm" data-i18n="pa.accept">✓ Accept</button></form>
            <?php endif; ?>
            <form method="post" class="inline-btn"><?= csrf_field() ?><input type="hidden" name="action" value="quote"><input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>">
              <input name="fare" type="number" min="100" step="10" placeholder="₹ <?= e(unit_label($b)) ?>" value="<?= $j['my_quote'] ?: '' ?>" required aria-label="Your price"><button class="btn btn-ghost btn-sm" data-i18n="<?= $j['my_quote'] ? 'pa.updPrice' : 'pa.quote' ?>"><?= $j['my_quote'] ? 'Update price' : 'Send price' ?></button></form>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
<?= places_datalist() ?>
<script>
(() => {   // ride offer: reuse saved prices, show the normal price and what passengers pay, "Guide me"
  const f = document.getElementById('offerForm'); if (!f) return;
  const saved = JSON.parse(f.dataset.saved || '[]'), key = s => (s || '').toLowerCase().replace(/[^a-z]/g, '');
  const base = (document.querySelector('meta[name=base]')?.content || '/') + 'api/pilot-price.php';
  const fare = f.elements.fare, hint = document.getElementById('priceHint'), T = (k, d) => (window.t ? t(k, d) : d);
  const rs = n => '₹' + Number(n).toLocaleString('en-IN');
  let timer = null;
  function fill() {
    const s = saved.find(x => key(x.from) === key(f.elements.from.value) && key(x.to) === key(f.elements.to.value));
    if (!s) return;
    if (!fare.value) fare.value = s.fare;
    if (s.seat_prices) for (const [c, v] of Object.entries(s.seat_prices)) { const i = f.elements['seat_price[' + c + ']']; if (i && !i.value) i.value = v; }
    hint.dataset.saved = '1';
  }
  async function info(guide) {
    const q = new URLSearchParams({ from: f.elements.from.value, to: f.elements.to.value, fare: fare.value || '', seats: f.elements.seats.value, guide: guide ? '1' : '' });
    const r = await fetch(base + '?' + q).then(r => r.json()).catch(() => null);
    if (!r || !r.ok) return null;
    const parts = [];
    if (hint.dataset.saved) parts.push('💾 ' + T('pa.savedUsed', 'Your last price for this route is filled in — change it if you like.'));
    if (r.in_hand) parts.push(T('pa.normalHand', 'Normal price in hand:') + ' ' + rs(r.in_hand) + ' · ' + T('pa.paxPays', 'passenger pays') + ' ' + rs(r.passenger_pays));
    if (r.pays_for) parts.push(T('pa.yourPays', 'For your price, passengers pay') + ' ' + rs(r.pays_for));
    hint.textContent = parts.join(' · ');
    return r;
  }
  const later = () => { clearTimeout(timer); timer = setTimeout(() => { fill(); info(false); }, 400); };
  ['from', 'to'].forEach(n => f.elements[n].addEventListener('change', later));
  fare.addEventListener('input', later);
  const gb = document.getElementById('guideBtn');
  gb?.addEventListener('click', async () => {
    const out = document.getElementById('guideOut');
    if (f.elements.from.value.length < 2 || f.elements.to.value.length < 2) { out.textContent = T('pa.fromToFirst', 'Enter From and To first.'); return; }
    out.textContent = '…';
    const r = await info(true), g = r && r.guide, ta = document.documentElement.lang === 'ta';
    if (!g) { out.textContent = T('pa.noData', 'Not enough data yet.'); return; }
    out.innerHTML = '';
    if (g.ok) {
      const b = document.createElement('div'); b.className = 'guide-pick';
      b.textContent = T('pa.suggest', 'Suggested:') + ' ' + rs(g.suggest) + ' (' + rs(g.low) + ' – ' + rs(g.high) + ')';
      const use = document.createElement('button'); use.type = 'button'; use.className = 'btn btn-gold btn-sm'; use.textContent = T('pa.usePrice', 'Use this price');
      use.onclick = () => { fare.value = g.suggest; later(); };
      b.append(' ', use); out.append(b);
    }
    for (const l of g.lines || []) { const p = document.createElement('p'); p.textContent = ta ? l.ta : l.en; out.append(p); }
  });
})();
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
<p class="small" style="text-align:center;margin:20px 0"><?= legal_links_html('pilot') ?></p>
<?php page_foot();
