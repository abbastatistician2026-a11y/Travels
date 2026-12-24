<?php
require dirname(__DIR__) . '/inc/bootstrap.php';
require_role('admin');

$b = booking_get((int) get('id'));
if (!$b) { http_response_code(404); exit('Not found'); }
$id = (int) $b['id'];
$self = url('admin/booking.php?id=' . $id);

if (is_post()) {
    csrf_check();
    $a = post('action');
    $intOrNull = fn($k) => post($k) === '' ? null : max(0, (int) post($k));

    if ($a === 'confirm' && $b['status'] === 'requested') {
        $fare = $intOrNull('fare');
        $upd = ['seats' => max(1, min(7, (int) post('seats'))), 'pilot_fare' => $intOrNull('pilot_fare')];
        if ($fare !== null) $upd['fare_per_seat'] = $fare;
        if ($fare !== null && $fare !== (int) $b['fare_per_seat']) $upd['seats_fare'] = null;
        if ($upd['pilot_fare'] !== (($b['pilot_fare'] ?? null) === null ? null : (int) $b['pilot_fare'])) $upd['seats_pilot'] = null;
        if ($upd['seats'] !== (int) $b['seats']) $upd += ['seats_fare' => null, 'seats_pilot' => null];
        update('bookings', $id, $upd);
        $b = booking_recalc($id);
        // Fare is optional here: you can confirm now and set the fare later (Edit details).
        $b = booking_set_status($b, 'confirmed', [], 'Confirmed by phone. ' . post('note'), 'owner');
        notify_confirmed($b);
        flash('Booking confirmed. Customer notified.');
    }

    if (in_array($a, ['seg_ok', 'seg_no'], true) && ($b['seg_status'] ?? '') === 'pending' && $b['ride_id']) {
        $rp = row('SELECT p.* FROM rides r JOIN pilots p ON p.id = r.pilot_id WHERE r.id = ?', [$b['ride_id']]);
        if ($rp && $a === 'seg_ok') { seg_price_set($b, $rp, $intOrNull('seg_pilot')); flash('On-the-way price accepted for the Pilot. Customer told.'); }
        if ($rp && $a === 'seg_no') { seg_decline($b, $rp); flash('On-the-way booking cancelled. Customer told.'); }
    }

    if ($a === 'quote_accept' && in_array($b['status'], ['requested', 'confirmed'], true)) {
        $qt = row('SELECT * FROM quotes WHERE id = ? AND booking_id = ?', [(int) post('quote_id'), $id]);
        if ($qt) {
            $upd = ['pilot_fare' => (int) $qt['fare_per_seat']];
            if ($b['fare_mode'] !== 'offer' || $b['fare_per_seat'] === null) {
                $upd['fare_per_seat'] = customer_price_for((int) $qt['fare_per_seat']);
            }
            update('bookings', $id, $upd);
            $b = booking_recalc($id);
            booking_log($id, $b['status'], 'Accepted quote ₹' . $qt['fare_per_seat'] . ' from pilot #' . $qt['pilot_id'], 'owner');
            $_POST['pilot_id'] = $qt['pilot_id']; $a = 'assign';
        }
    }

    if ($a === 'assign' && in_array($b['status'], ['requested', 'confirmed'], true)) {
        $pl = row("SELECT * FROM pilots WHERE id = ? AND status = 'approved'", [(int) post('pilot_id')]);
        if (post('pilot_fare') !== '' && (int) post('pilot_fare') !== (int) $b['pilot_fare']) update('bookings', $id, ['pilot_fare' => (int) post('pilot_fare'), 'seats_pilot' => null]);
        if (post('fare') !== '' && (int) post('fare') !== (int) $b['fare_per_seat']) update('bookings', $id, ['fare_per_seat' => (int) post('fare'), 'seats_fare' => null]);
        $b = booking_recalc($id);
        if (!$pl) flash('Choose an approved Pilot.', 'err');
        else {
            if (($b['seg_status'] ?? '') === 'pending') { update('bookings', $id, ['seg_status' => 'approved']); $b = booking_get($id); }
            $b = booking_set_status($b, 'matched', ['pilot_id' => $pl['id']], 'Matched with Pilot ' . $pl['name'], 'owner');
            if ($carried = carry_payment($b, 'owner')) { $b = $carried; flash('Pilot assigned. The passenger had already paid — no second payment is asked.'); }
            else { notify_matched($b);
            if (is_cash($b) && $b['total_amount'] !== null) { $b = confirm_cash($b); flash('Pilot assigned. Cash trip confirmed — customer and Pilot notified.'); }
            else flash('Pilot assigned. Pilot, customer and you have been notified.' . ($b['total_amount'] === null ? ' No fare yet — set it in “Edit details”' . (is_cash($b) ? ' and the cash trip is confirmed.' : ' and the customer can then pay.') : ''));
            }
        }
    }

    if ($a === 'paid' && in_array($b['status'], ['matched', 'payment_review'], true)) {
        $method = in_array(post('method'), ['upi', 'cash', 'bank', 'razorpay'], true) ? post('method') : 'upi';
        mark_paid($b, $method, post('ref') ?: ($b['payment_ref'] ?? ''), 'owner');
        flash('Marked as paid. Travel confirmed — customer and Pilot notified.');
    }

    if ($a === 'reject_payment' && $b['status'] === 'payment_review') {
        $b = booking_set_status($b, 'matched', ['payment_ref' => null, 'payment_method' => null], 'UPI payment not found: ' . post('note'), 'owner');
        notify_customer($b, bi("We could not find your UPI payment for {$b['ref']}. Please check the transaction ID and try again, or call us.",
            "{$b['ref']}-க்கான உங்க UPI பணம் எங்களுக்கு வரல. டிரான்ஸாக்ஷன் ID-ஐ சரிபார்த்து மீண்டும் அனுப்புங்க, அல்லது எங்களை கூப்பிடுங்க.") . "\n" . booking_link($b),
            'Payment not received / பணம் வரல');
        flash('Customer asked to pay again.');
    }

    if ($a === 'pcancel_ok' && !empty($b['pilot_cancel_at'])) {
        pilot_cancel_approve($b);
        flash('Approved. The Pilot is released and the trip is back on the board for other Pilots. Passenger told.');
    }
    if ($a === 'pcancel_no' && !empty($b['pilot_cancel_at'])) {
        pilot_cancel_reject($b, post('note'));
        flash('Not approved — the Pilot was told to do the trip.');
    }

    if ($a === 'complete' && $b['status'] === 'paid') {
        booking_complete($b, 'owner');
        flash('Ride completed. Feedback link' . (cfg('promo.ride_reward_until') >= date('Y-m-d') ? ' and reward coupon' : '') . ' sent to customer.');
    }

    if ($a === 'cancel' && !in_array($b['status'], ['completed', 'cancelled'], true)) {
        $pct = post('refund') === 'policy' ? null : max(0, min(100, (int) post('refund')));
        booking_cancel($b, 'owner', post('reason') ?: 'Cancelled by UniGo', $pct);
        flash('Booking cancelled. Everyone notified.');
    }

    if ($a === 'refund_done' && $b['refund_status'] === 'pending') {
        update('bookings', $id, ['refund_status' => 'refunded']);
        booking_log($id, 'cancelled', 'Refund marked done ' . post('ref'), 'owner');
        notify_customer($b, bi('Your refund of ' . money($b['refund_amount']) . " for {$b['ref']} has been sent. Ref: " . post('ref'),
            "{$b['ref']}-க்கான " . money($b['refund_amount']) . ' பணம் திரும்ப அனுப்பியாச்சு. Ref: ' . post('ref')), 'Refund sent / பணம் திரும்ப அனுப்பியாச்சு');
        flash('Refund marked as done. Customer notified.');
    }

    if ($a === 'offer' && !in_array($b['status'], ['paid', 'completed', 'cancelled'], true)) {
        $sub = (int) subtotal($b) - (int) $b['discount'];
        $val = max(0, (int) post('offer_value'));
        $amt = post('offer_kind') === 'percent' ? intdiv($sub * min(100, $val), 100) : $val;
        if ($b['total_amount'] === null && post('offer_kind') === 'percent') { flash('Set the fare first, or give a ₹ amount.', 'err'); redirect($self); }
        update('bookings', $id, ['offer_discount' => min($amt, max(0, $sub)), 'offer_note' => mb_substr(post('offer_note'), 0, 150)]);
        $b = booking_recalc($id);
        booking_log($id, $b['status'], $amt ? 'Offer applied: −₹' . $b['offer_discount'] . ' ' . post('offer_note') : 'Offer removed', 'owner');
        if ($amt) notify_customer($b, bi('Good news! We gave you a special offer of ' . money($b['offer_discount']) . " on your UniGo booking {$b['ref']}"
            . (post('offer_note') !== '' ? ' (' . post('offer_note') . ')' : '') . '.' . ($b['total_amount'] !== null ? ' New total: ' . money($b['total_amount']) . '.' : ''),
            "நல்ல செய்தி! உங்க UniGo புக்கிங் {$b['ref']}-க்கு " . money($b['offer_discount']) . ' சிறப்பு தள்ளுபடி கொடுத்துள்ளோம்.' . ($b['total_amount'] !== null ? ' புதிய தொகை: ' . money($b['total_amount']) . '.' : ''))
            . "\n" . booking_link($b), 'Offer applied / தள்ளுபடி');
        flash($amt ? 'Offer applied and the customer was told.' : 'Offer removed.');
    }

    if ($a === 'edit') {
        $upd = [];
        if (valid_date(post('travel_date'))) $upd['travel_date'] = post('travel_date');
        if (valid_time(post('travel_time'))) $upd['travel_time'] = post('travel_time');
        if (post('pickup_address') !== '') $upd['pickup_address'] = mb_substr(post('pickup_address'), 0, 255);
        $upd['drop_address'] = mb_substr(post('drop_address'), 0, 255);
        $upd['seats'] = max(1, min(7, (int) post('seats')));
        $upd['fare_per_seat'] = $intOrNull('fare');
        $upd['pilot_fare'] = $intOrNull('pilot_fare');
        $upd['extra_per_seat'] = max(0, (int) post('extra'));
        if (in_array($b['status'], ['paid', 'payment_review', 'completed'], true)) unset($upd['fare_per_seat'], $upd['extra_per_seat'], $upd['seats']);
        // A typed fare replaces the seat-map sums (seats picked with different prices).
        if (array_key_exists('fare_per_seat', $upd) && $upd['fare_per_seat'] !== (($b['fare_per_seat'] ?? null) === null ? null : (int) $b['fare_per_seat'])) $upd['seats_fare'] = null;
        if ($upd['pilot_fare'] !== (($b['pilot_fare'] ?? null) === null ? null : (int) $b['pilot_fare'])) $upd['seats_pilot'] = null;
        if (isset($upd['seats']) && $upd['seats'] !== (int) $b['seats']) $upd += ['seats_fare' => null, 'seats_pilot' => null];
        update('bookings', $id, $upd);
        $nb = booking_recalc($id);
        booking_log($id, $b['status'], 'Details edited', 'owner');
        if ($b['status'] === 'matched' && $b['total_amount'] === null && $nb['total_amount'] !== null) {
            if (is_cash($nb)) confirm_cash($nb);
            else notify_customer($nb, bi("Your fare for UniGo booking {$nb['ref']} is " . money($nb['total_amount']) . '. Please pay online to confirm your trip:',
                "உங்க UniGo புக்கிங் {$nb['ref']}-க்கு கட்டணம் " . money($nb['total_amount']) . '. பயணத்தை உறுதி செய்ய ஆன்லைனில் கட்டுங்க:') . "\n" . booking_link($nb),
                'Fare ready — please pay / கட்டணம் ரெடி');
        }
        flash('Booking updated.');
    }
    redirect($self);
}

$c = customer_of($b);
$p = pilot_of($b);
$events = rows('SELECT * FROM booking_events WHERE booking_id = ? ORDER BY id DESC', [$id]);
$quotes = rows('SELECT q.*, pl.name, pl.phone, pl.vehicle_type FROM quotes q JOIN pilots pl ON pl.id = q.pilot_id WHERE q.booking_id = ? ORDER BY q.fare_per_seat', [$id]);
$pilots = rows("SELECT * FROM pilots WHERE status = 'approved' ORDER BY online DESC, name");
$route = route_fare($b['from_place'], $b['to_place']);
$profit = booking_profit($b);
$sugPilot = $b['pilot_fare'] ?? route_pilot_fare($route, $b['trip_type']);
$ride = $b['ride_id'] ? ride_get((int) $b['ride_id']) : null;
$ridePilot = $ride ? (int) $ride['pilot_id'] : 0;
admin_head('Booking ' . $b['ref']);
?>
<p class="small"><a href="<?= e(url('admin/')) ?>">← All bookings</a></p>
<h1><?= e($b['ref']) ?> <?= status_badge($b['status']) ?></h1>

<div class="admin-grid">
  <div>
    <div class="panel">
      <h3>Customer</h3>
      <p><strong><?= e($c['name']) ?></strong> · <?= e(show_phone($c['phone'])) ?><?= $c['email'] ? ' · ' . e($c['email']) : '' ?>
        <?= $c['offers_optin'] ? ' <span class="badge green" title="Customer opted in to offers">🎁 wants offers</span>' : '' ?>
        <?php if (($cr = customer_rating((int) $c['id'])) !== null): ?><span class="badge" title="Average rating Pilots gave this passenger (only you see it)">⭐ <?= $cr ?> from Pilots</span><?php endif; ?></p>
      <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:10px">
        <a class="btn btn-navy btn-sm" href="tel:+<?= e($c['phone']) ?>">📞 Call customer</a>
        <a class="btn wa-btn btn-sm" target="_blank" rel="noopener" href="<?= e(wa_link($c['phone'], "Hi {$c['name']}, this is UniGo about your booking {$b['ref']}.")) ?>">WhatsApp</a>
        <a class="btn btn-ghost btn-sm" target="_blank" href="<?= e(booking_link($b)) ?>">Customer's page ↗</a>
      </div>
    </div>

    <div class="panel">
      <h3>Trip</h3>
      <dl class="kv">
        <?php foreach (booking_rows($b, $c, $p) as $k => $v): if (in_array($k, ['Customer', 'Booking'], true)) continue; ?>
          <dt><?= e($k) ?></dt><dd><?= nl2br(e($v)) ?></dd>
        <?php endforeach; ?>
        <?php if ($ride): ?><dt>Pilot ride</dt><dd>Booked on ride #<?= (int) $ride['id'] ?> (<?= e($ride['from_place'] . ' → ' . $ride['to_place']) ?>, <a href="rides.php">Pilot rides</a>) — its Pilot is pre-selected below</dd><?php endif; ?>
        <?php if (!empty($b['seat_codes'])): ?><dt>Seats picked</dt><dd><?= e(implode(', ', array_map(fn($x) => SEAT_LAYOUTS[vehicle_class((string) ($ride['vehicle_type'] ?? ''))][$x] ?? $x, explode(',', $b['seat_codes'])))) ?></dd><?php endif; ?>
        <?php if (!empty($b['seg_status'])): ?><dt><?= $b['seg_km'] ? 'Joins on the way' : 'Own price on a ride' ?></dt><dd><?= $b['seg_km'] ? '~' . (int) $b['seg_km'] . ' km of the ride · ' : 'Customer offered ' . money((int) $b['fare_per_seat']) . ' per seat · ' ?><?= $b['seg_status'] === 'pending' ? '<b>waiting for the Pilot to accept the price</b>' : 'price accepted by the Pilot' ?>
          <?php if ($b['seg_status'] === 'pending'): ?>
          <form method="post" style="display:flex;gap:6px;flex-wrap:wrap;margin-top:6px"><?= csrf_field() ?>
            <input type="number" name="seg_pilot" min="0" placeholder="Pilot ₹/seat (<?= (int) $b['pilot_fare'] ?>)" style="width:170px">
            <button class="btn btn-gold btn-sm" name="action" value="seg_ok">Accept for the Pilot</button>
            <button class="btn btn-ghost btn-sm" name="action" value="seg_no" onclick="return confirm('Cancel this on-the-way booking?')">Pilot can't</button></form>
          <?php endif; ?></dd><?php endif; ?>
        <?php if (!empty($b['ref_fare'])): ?><dt>Normal price</dt><dd><?= money((int) $b['ref_fare']) ?> <?= e(unit_label($b)) ?> (Pilot in hand <?= money((int) booking_ref_in_hand($b)) ?>)</dd><?php endif; ?>
        <?php if ($b['passenger_rating'] !== null): ?><dt>Pilot rated passenger</dt><dd><?= str_repeat('★', (int) $b['passenger_rating']) ?> <?= e($b['passenger_note']) ?></dd><?php endif; ?>
        <dt>Fare mode</dt><dd><?= e(['fixed' => 'Fixed route / package fare', 'estimate' => 'Estimate from map distance' . ($b['est_km'] ? ' (~' . $b['est_km'] . ' km)' : '') . ' — confirm the final fare', 'request' => 'Enquire for price — call the customer', 'offer' => 'Customer offered a price'][$b['fare_mode']] ?? $b['fare_mode']) ?></dd>
        <dt>Pilot gets</dt><dd><?= $b['pilot_fare'] !== null ? money(pilot_total($b)) . ' <span class="small">(' . money($b['pilot_fare']) . ' ' . e(unit_label($b)) . ')</span>' : '—' ?></dd>
        <dt>UniGo profit</dt><dd><strong style="color:<?= $profit !== null && $profit < 0 ? '#B91C1C' : 'var(--green)' ?>"><?= $profit === null ? '—' : money($profit) ?></strong></dd>
        <?php if ($b['payment_method']): ?><dt>Payment</dt><dd><?= e(pay_method_label($b)) ?><?= $b['payment_ref'] && $b['payment_ref'] !== 'manual' && $b['payment_method'] !== 'cash' ? ' · ' . e($b['payment_ref']) : '' ?></dd><?php endif; ?>
        <?php if ($b['status'] === 'cancelled'): ?><dt>Refund</dt><dd><?= (int) $b['refund_percent'] ?>% = <?= money($b['refund_amount']) ?> · <?= e($b['refund_status'] ?? '—') ?></dd><?php endif; ?>
      </dl>
      <?php if ($b['utt_ref']): ?>
        <div class="alert alert-info" style="margin-top:12px">✈️ Customer says the flight was booked with UTT: <strong><?= e($b['utt_ref']) ?></strong>. Verify it, then issue a UTT coupon in <a href="coupons.php?phone=<?= e(substr($c['phone'], 2)) ?>&utt=<?= e(rawurlencode($b['utt_ref'])) ?>">Coupons</a>.</div>
      <?php endif; ?>
    </div>

    <?php if ($p): ?>
    <div class="panel">
      <h3>Pilot</h3>
      <p><strong><?= e($p['name'] ?: 'Pilot #' . $p['id']) ?></strong><?= e(implode('', array_map(fn($x) => ' · ' . $x, array_filter([show_phone($p['phone']), trim($p['vehicle_type'] . ' ' . $p['vehicle_model'] . ' ' . $p['vehicle_no'])])))) ?></p>
      <div style="display:flex;gap:8px;margin-top:10px">
        <a class="btn btn-navy btn-sm" href="tel:+<?= e($p['phone']) ?>">📞 Call Pilot</a>
        <a class="btn wa-btn btn-sm" target="_blank" rel="noopener" href="<?= e(wa_link($p['phone'])) ?>">WhatsApp</a>
      </div>
    </div>
    <?php endif; ?>

    <?php if ($quotes): ?>
    <div class="panel">
      <h3>Pilot quotes</h3>
      <div class="tbl-wrap"><table class="tbl">
        <tr><th>Pilot</th><th>Pilot asks</th><th>Note</th><th></th></tr>
        <?php foreach ($quotes as $qt): ?>
          <tr><td><?= e($qt['name']) ?><br><small class="small"><?= e($qt['vehicle_type']) ?> · ⭐ <?= e(pilot_rating((int) $qt['pilot_id']) ?? 'new') ?></small></td>
            <td><strong><?= money($qt['fare_per_seat']) ?></strong> <small class="small"><?= e(unit_label($b)) ?></small></td>
            <td class="small"><?= e($qt['note']) ?></td>
            <td><?php if (in_array($b['status'], ['requested', 'confirmed'], true)): ?>
              <form method="post" class="inline-btn"><?= csrf_field() ?><input type="hidden" name="action" value="quote_accept"><input type="hidden" name="quote_id" value="<?= (int) $qt['id'] ?>">
                <?php if ($b['fare_mode'] !== 'offer' || $b['fare_per_seat'] === null): ?><small class="small">Customer pays <?= money(customer_price_for((int) $qt['fare_per_seat'])) ?></small><?php endif; ?>
                <button class="btn btn-gold btn-sm">Accept & assign</button></form>
            <?php endif; ?></td></tr>
        <?php endforeach; ?>
      </table></div>
      <?php if ($b['fare_mode'] === 'offer'): ?><p class="small" style="margin-top:8px">Customer offered <?= money($b['fare_per_seat']) ?> <?= e(unit_label($b)) ?> — accepting keeps the customer's price; your profit is the difference.</p><?php endif; ?>
    </div>
    <?php endif; ?>

    <?php
    $pts = array_values(array_filter([
        $b['pickup_lat'] ? ['lat' => (float) $b['pickup_lat'], 'lng' => (float) $b['pickup_lng'], 'kind' => 'pickup', 'label' => 'Pickup'] : null,
        $b['drop_lat'] ? ['lat' => (float) $b['drop_lat'], 'lng' => (float) $b['drop_lng'], 'kind' => 'drop', 'label' => 'Drop'] : null,
        $p && $p['last_lat'] && strtotime((string) $p['last_loc_at']) > time() - 3600 ? ['lat' => (float) $p['last_lat'], 'lng' => (float) $p['last_lng'], 'kind' => 'pilot', 'label' => 'Pilot (' . date('g:i A', strtotime($p['last_loc_at'])) . ')'] : null,
    ]));
    if ($pts): ?>
    <div class="panel"><h3>Map</h3>
      <div class="mini-map" data-map-points="<?= e(json_encode($pts)) ?>"></div>
      <p class="small" style="margin-top:6px">
        <?php if ($l = gmaps_link($b['pickup_lat'], $b['pickup_lng'])): ?><a href="<?= e($l) ?>" target="_blank" rel="noopener">Pickup in Google Maps</a><?php endif; ?>
        <?php if ($l = gmaps_link($b['drop_lat'], $b['drop_lng'])): ?> · <a href="<?= e($l) ?>" target="_blank" rel="noopener">Drop in Google Maps</a><?php endif; ?>
      </p></div>
    <?php endif; ?>

    <div class="panel">
      <h3>History</h3>
      <ul class="timeline">
        <?php foreach ($events as $ev): ?>
          <li><strong><?= e(status_label($ev['status'])) ?></strong> — <?= e($ev['note']) ?><small><?= e(date('d M Y, g:i A', strtotime($ev['created_at']))) ?> · <?= e(who_label($ev['actor'])) ?></small></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>

  <div class="actions">
    <?php if ($b['status'] === 'cancelled'): ?>
      <div class="alert alert-err" style="margin-bottom:10px"><b>❌ Cancelled by <?= e($b['cancelled_by'] === 'owner' ? 'UniGo' : ($b['cancelled_by'] ?: '—')) ?></b><?= $b['cancelled_at'] ? ' · ' . e(date('d M, g:i A', strtotime($b['cancelled_at']))) : '' ?><br>Reason: <?= e($b['cancel_reason'] ?: '—') ?></div>
    <?php endif; ?>
    <?php if (!empty($b['pilot_cancel_at'])): ?>
      <form method="post" class="hot"><?= csrf_field() ?>
        <h4>⚠️ Pilot asks to cancel</h4>
        <p><strong><?= e($p['name'] ?? 'Pilot') ?></strong> · <?= e(date('d M, g:i A', strtotime($b['pilot_cancel_at']))) ?><br>Reason: <?= e($b['pilot_cancel_reason']) ?></p>
        <p class="small">Approve = the Pilot is released and the trip goes back to every Pilot's board (the passenger keeps the booking<?= $b['paid_at'] ? ' and the payment' : '' ?>). Reject = the Pilot must do the trip.</p>
        <div class="field"><label>Note to the Pilot (optional, if you reject)</label><input name="note"></div>
        <div style="display:flex;gap:8px;flex-wrap:wrap"><button class="btn btn-gold" name="action" value="pcancel_ok">Approve cancellation</button>
          <button class="btn btn-ghost" name="action" value="pcancel_no">Reject</button></div>
      </form>
    <?php endif; ?>
    <?php if ($b['status'] === 'requested'): ?>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="confirm">
        <h4>1 · Call the customer, then confirm</h4>
        <div class="row">
          <div class="field"><label>Customer fare <?= e(unit_label($b)) ?></label><input name="fare" type="number" min="0" value="<?= e($b['fare_per_seat'] ?? '') ?>" placeholder="₹"></div>
          <div class="field"><label>Pilot fare <?= e(unit_label($b)) ?></label><input name="pilot_fare" type="number" min="0" value="<?= e($sugPilot ?? '') ?>" placeholder="₹"></div>
        </div>
        <div class="field"><label>Seats</label><input name="seats" type="number" min="1" max="7" value="<?= (int) $b['seats'] ?>"></div>
        <div class="field"><label>Note (optional)</label><input name="note"></div>
        <button class="btn btn-gold">Confirm booking</button>
      </form>
    <?php endif; ?>

    <?php if (in_array($b['status'], ['requested', 'confirmed'], true)): ?>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="assign">
        <h4>2 · Match a Pilot</h4>
        <div class="field"><label>Pilot</label>
          <select name="pilot_id" required><option value="">Choose…</option>
            <?php foreach ($pilots as $pl): $r = pilot_rating((int) $pl['id']); ?>
              <option value="<?= (int) $pl['id'] ?>"<?= $ridePilot === (int) $pl['id'] ? ' selected' : '' ?>><?= $pl['online'] ? '🟢' : '⚪' ?> <?= e($pl['name']) ?> — <?= e($pl['vehicle_type']) ?> <?= e($pl['vehicle_no']) ?> <?= $r ? '⭐' . $r : '' ?> (<?= e($pl['town']) ?>)</option>
            <?php endforeach; ?>
          </select></div>
        <div class="row">
          <div class="field"><label>Customer fare</label><input name="fare" type="number" min="0" value="<?= e($b['fare_per_seat'] ?? '') ?>"></div>
          <div class="field"><label>Pilot fare</label><input name="pilot_fare" type="number" min="0" value="<?= e($sugPilot ?? '') ?>"></div>
        </div>
        <p class="small">The Pilot gets the customer's details; the customer gets the Pilot's details and the payment link; you get an email with both.</p>
        <button class="btn btn-gold">Assign Pilot & send payment link</button>
      </form>
    <?php endif; ?>

    <?php if ($b['status'] === 'payment_review'): ?>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="paid"><input type="hidden" name="method" value="upi"><input type="hidden" name="ref" value="<?= e($b['payment_ref']) ?>">
        <h4>3 · Verify UPI payment</h4>
        <p>Check your bank / UPI app for <strong><?= money($b['total_amount']) ?></strong> with UTR <strong><?= e($b['payment_ref']) ?></strong>.</p>
        <button class="btn btn-gold">✓ Payment received — confirm travel</button>
      </form>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="reject_payment">
        <div class="field"><label>Payment not found? Note</label><input name="note"></div>
        <button class="btn btn-ghost">Ask customer to pay again</button>
      </form>
    <?php endif; ?>

    <?php if ($b['status'] === 'matched'): ?>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="paid">
        <h4>3 · Waiting for online payment</h4>
        <p class="small">Customer has the payment link. If they paid another way, record it here.</p>
        <div class="row">
          <div class="field"><label>Method</label><select name="method"><option value="upi">UPI</option><option value="bank">Bank transfer</option><option value="cash">Cash</option></select></div>
          <div class="field"><label>Reference</label><input name="ref"></div>
        </div>
        <button class="btn btn-ghost">Mark as paid</button>
      </form>
    <?php endif; ?>

    <?php if ($b['status'] === 'paid'): ?>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="complete">
        <h4>4 · After the ride</h4>
        <p class="small">Sends the feedback link<?= cfg('promo.ride_reward_until') >= date('Y-m-d') ? ' and a random reward coupon' : '' ?> to the customer. Pilots can also do this from their app.</p>
        <button class="btn btn-gold">Mark ride completed</button>
      </form>
    <?php endif; ?>

    <?php if ($b['status'] === 'cancelled' && $b['refund_status'] === 'pending'): ?>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="refund_done">
        <h4>Refund <?= money($b['refund_amount']) ?> pending</h4>
        <p class="small">Send the money back (UPI / bank) or in Razorpay, then mark it done.</p>
        <div class="field"><label>Refund reference</label><input name="ref"></div>
        <button class="btn btn-gold">Refund done — notify customer</button>
      </form>
    <?php endif; ?>

    <?php if (!in_array($b['status'], ['paid', 'completed', 'cancelled'], true)): ?>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="offer">
        <h4>🎁 Apply an offer<?= $c['offers_optin'] ? ' <span class="badge green">customer wants offers</span>' : '' ?></h4>
        <div class="row">
          <div class="field"><label>Discount</label><input name="offer_value" type="number" min="0" value="<?= (int) $b['offer_discount'] ?: '' ?>" placeholder="100"></div>
          <div class="field"><label>Type</label><select name="offer_kind"><option value="flat">₹ off</option><option value="percent">% off</option></select></div>
        </div>
        <div class="field"><label>Note shown to customer (optional)</label><input name="offer_note" value="<?= e($b['offer_note']) ?>" placeholder="e.g. Festival offer"></div>
        <button class="btn btn-ghost btn-sm">Apply offer (0 = remove)</button>
      </form>
    <?php endif; ?>

    <?php if ($b['status'] !== 'completed' && $b['status'] !== 'cancelled'): ?>
      <details class="panel" style="margin:0">
        <summary class="link">Edit details</summary>
        <form method="post" style="border:0;padding:12px 0 0;background:none"><?= csrf_field() ?><input type="hidden" name="action" value="edit">
          <div class="row"><div class="field"><label>Date</label><input type="date" name="travel_date" value="<?= e($b['travel_date']) ?>"></div>
            <div class="field"><label>Time</label><input type="time" name="travel_time" value="<?= e($b['travel_time']) ?>"></div></div>
          <div class="field"><label>Pickup address</label><input name="pickup_address" value="<?= e($b['pickup_address']) ?>"></div>
          <div class="field"><label>Drop address</label><input name="drop_address" value="<?= e($b['drop_address']) ?>"></div>
          <div class="row"><div class="field"><label>Seats</label><input type="number" name="seats" min="1" max="7" value="<?= (int) $b['seats'] ?>"></div>
            <div class="field"><label>Customer extra</label><input type="number" name="extra" min="0" value="<?= (int) $b['extra_per_seat'] ?>"></div></div>
          <div class="row"><div class="field"><label>Customer fare</label><input type="number" name="fare" min="0" value="<?= e($b['fare_per_seat'] ?? '') ?>"></div>
            <div class="field"><label>Pilot fare</label><input type="number" name="pilot_fare" min="0" value="<?= e($b['pilot_fare'] ?? '') ?>"></div></div>
          <button class="btn btn-navy btn-sm">Save</button>
        </form>
      </details>
      <form method="post" data-confirm="Cancel this booking and notify everyone?"><?= csrf_field() ?><input type="hidden" name="action" value="cancel">
        <h4>Cancel booking</h4>
        <div class="field"><label>Reason</label><input name="reason" placeholder="e.g. No Pilot available / customer asked"></div>
        <div class="field"><label>Refund</label><select name="refund">
          <option value="policy">As per policy (<?= refund_policy($b)['percent'] ?>% now)</option>
          <option value="100">100% — UniGo cancelled</option><option value="50">50%</option><option value="0">No refund</option></select></div>
        <button class="btn btn-danger btn-sm">Cancel booking</button>
      </form>
    <?php endif; ?>
  </div>
</div>
<?php map_assets(); admin_foot();
