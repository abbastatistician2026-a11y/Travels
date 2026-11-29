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
        update('bookings', $id, $upd);
        $b = booking_recalc($id);
        if ($b['total_amount'] === null) { flash('Enter the customer fare before confirming.', 'err'); redirect($self); }
        $b = booking_set_status($b, 'confirmed', [], 'Confirmed by phone. ' . post('note'), 'owner');
        notify_confirmed($b);
        flash('Booking confirmed. Customer notified.');
    }

    if ($a === 'quote_accept' && in_array($b['status'], ['requested', 'confirmed'], true)) {
        $qt = row('SELECT * FROM quotes WHERE id = ? AND booking_id = ?', [(int) post('quote_id'), $id]);
        if ($qt) {
            $upd = ['pilot_fare' => (int) $qt['fare_per_seat']];
            if ($b['fare_mode'] !== 'offer' || $b['fare_per_seat'] === null) {
                $upd['fare_per_seat'] = price_with_commission((int) $qt['fare_per_seat'], (float) post('pct', (string) cfg('default_commission', 10)));
            }
            update('bookings', $id, $upd);
            $b = booking_recalc($id);
            booking_log($id, $b['status'], 'Accepted quote ₹' . $qt['fare_per_seat'] . ' from pilot #' . $qt['pilot_id'], 'owner');
            $_POST['pilot_id'] = $qt['pilot_id']; $a = 'assign';
        }
    }

    if ($a === 'assign' && in_array($b['status'], ['requested', 'confirmed'], true)) {
        $pl = row("SELECT * FROM pilots WHERE id = ? AND status = 'approved'", [(int) post('pilot_id')]);
        if (post('pilot_fare') !== '') update('bookings', $id, ['pilot_fare' => (int) post('pilot_fare')]);
        if (post('fare') !== '') { update('bookings', $id, ['fare_per_seat' => (int) post('fare')]); }
        $b = booking_recalc($id);
        if (!$pl) flash('Choose an approved Pilot.', 'err');
        elseif ($b['total_amount'] === null) flash('Set the customer fare first.', 'err');
        else {
            $b = booking_set_status($b, 'matched', ['pilot_id' => $pl['id']], 'Matched with Pilot ' . $pl['name'], 'owner');
            notify_matched($b);
            flash('Pilot assigned. Pilot, customer (with payment link) and you have been notified.');
        }
    }

    if ($a === 'paid' && in_array($b['status'], ['matched', 'payment_review'], true)) {
        $method = in_array(post('method'), ['upi', 'cash', 'bank', 'razorpay'], true) ? post('method') : 'upi';
        mark_paid($b, $method, post('ref') ?: ($b['payment_ref'] ?? 'manual'), 'owner');
        flash('Marked as paid. Travel confirmed — customer and Pilot notified.');
    }

    if ($a === 'reject_payment' && $b['status'] === 'payment_review') {
        $b = booking_set_status($b, 'matched', ['payment_ref' => null, 'payment_method' => null], 'UPI payment not found: ' . post('note'), 'owner');
        notify_customer($b, "We could not find your UPI payment for {$b['ref']}. Please check the transaction ID and try again, or call us. " . booking_link($b), 'Payment not received');
        flash('Customer asked to pay again.');
    }

    if ($a === 'complete' && $b['status'] === 'paid') {
        booking_complete($b, 'owner');
        flash('Ride completed. Feedback link' . (cfg('promo.ride_reward_until') >= date('Y-m-d') ? ' and reward coupon' : '') . ' sent to customer.');
    }

    if ($a === 'cancel' && can_cancel($b)) {
        $pct = post('refund') === 'policy' ? null : max(0, min(100, (int) post('refund')));
        booking_cancel($b, 'owner', post('reason') ?: 'Cancelled by UniGo', $pct);
        flash('Booking cancelled. Everyone notified.');
    }

    if ($a === 'refund_done' && $b['refund_status'] === 'pending') {
        update('bookings', $id, ['refund_status' => 'refunded']);
        booking_log($id, 'cancelled', 'Refund marked done ' . post('ref'), 'owner');
        notify_customer($b, "Your refund of " . money($b['refund_amount']) . " for {$b['ref']} has been processed. Ref: " . post('ref'), 'Refund processed');
        flash('Refund marked as done. Customer notified.');
    }

    if ($a === 'edit') {
        $upd = [];
        if (valid_date(post('travel_date'))) $upd['travel_date'] = post('travel_date');
        if (valid_time(post('travel_time'))) $upd['travel_time'] = post('travel_time');
        if (post('pickup_address') !== '') $upd['pickup_address'] = mb_substr(post('pickup_address'), 0, 255);
        $upd['seats'] = max(1, min(7, (int) post('seats')));
        $upd['fare_per_seat'] = $intOrNull('fare');
        $upd['pilot_fare'] = $intOrNull('pilot_fare');
        $upd['extra_per_seat'] = max(0, (int) post('extra'));
        if (in_array($b['status'], ['paid', 'payment_review', 'completed'], true)) unset($upd['fare_per_seat'], $upd['extra_per_seat'], $upd['seats']);
        update('bookings', $id, $upd);
        booking_recalc($id);
        booking_log($id, $b['status'], 'Details edited', 'owner');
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
$defPct = (float) cfg('default_commission', 10);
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
      <p><strong><?= e($c['name']) ?></strong> · <?= e(show_phone($c['phone'])) ?><?= $c['email'] ? ' · ' . e($c['email']) : '' ?></p>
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
        <?php if ($ride): ?><dt>Pilot ride</dt><dd>Booked on ride #<?= (int) $ride['id'] ?> (<a href="rides.php">Pilot rides</a>) — its Pilot is pre-selected below</dd><?php endif; ?>
        <dt>Fare mode</dt><dd><?= e(['fixed' => 'Fixed route fare', 'request' => 'Customer requested a price', 'offer' => 'Customer offered a price'][$b['fare_mode']]) ?></dd>
        <dt>Pilot gets</dt><dd><?= $b['pilot_fare'] !== null ? money((int) $b['pilot_fare'] * units($b)) . ' <span class="small">(' . money($b['pilot_fare']) . ' ' . e(unit_label($b)) . ')</span>' : '—' ?></dd>
        <dt>UniGo profit</dt><dd><strong style="color:<?= $profit !== null && $profit < 0 ? '#B91C1C' : 'var(--green)' ?>"><?= $profit === null ? '—' : money($profit) ?></strong></dd>
        <?php if ($b['payment_method']): ?><dt>Payment</dt><dd><?= e(strtoupper($b['payment_method'])) ?> · <?= e($b['payment_ref']) ?></dd><?php endif; ?>
        <?php if ($b['status'] === 'cancelled'): ?><dt>Refund</dt><dd><?= (int) $b['refund_percent'] ?>% = <?= money($b['refund_amount']) ?> · <?= e($b['refund_status'] ?? '—') ?></dd><?php endif; ?>
      </dl>
      <?php if ($b['utt_ref']): ?>
        <div class="alert alert-info" style="margin-top:12px">✈️ Customer says the flight was booked with UTT: <strong><?= e($b['utt_ref']) ?></strong>. Verify it, then issue a UTT coupon in <a href="coupons.php?phone=<?= e(substr($c['phone'], 2)) ?>&utt=<?= e(rawurlencode($b['utt_ref'])) ?>">Coupons</a>.</div>
      <?php endif; ?>
    </div>

    <?php if ($p): ?>
    <div class="panel">
      <h3>Pilot</h3>
      <p><strong><?= e($p['name']) ?></strong> · <?= e(show_phone($p['phone'])) ?> · <?= e($p['vehicle_type'] . ' ' . $p['vehicle_no']) ?></p>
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
                <?php if ($b['fare_mode'] !== 'offer' || $b['fare_per_seat'] === null): ?><input name="pct" type="number" step="0.5" value="<?= e($defPct) ?>" title="Commission %" style="max-width:70px">%<?php endif; ?>
                <button class="btn btn-gold btn-sm">Accept & assign</button></form>
            <?php endif; ?></td></tr>
        <?php endforeach; ?>
      </table></div>
      <?php if ($b['fare_mode'] === 'offer'): ?><p class="small" style="margin-top:8px">Customer offered <?= money($b['fare_per_seat']) ?> <?= e(unit_label($b)) ?> — accepting keeps the customer's price; your profit is the difference.</p><?php endif; ?>
    </div>
    <?php endif; ?>

    <div class="panel">
      <h3>History</h3>
      <ul class="timeline">
        <?php foreach ($events as $ev): ?>
          <li><strong><?= e(status_label($ev['status'])) ?></strong> — <?= e($ev['note']) ?><small><?= e(date('d M Y, g:i A', strtotime($ev['created_at']))) ?> · <?= e($ev['actor']) ?></small></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>

  <div class="actions">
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

    <?php if ($b['status'] !== 'completed' && $b['status'] !== 'cancelled'): ?>
      <details class="panel" style="margin:0">
        <summary class="link">Edit details</summary>
        <form method="post" style="border:0;padding:12px 0 0;background:none"><?= csrf_field() ?><input type="hidden" name="action" value="edit">
          <div class="row"><div class="field"><label>Date</label><input type="date" name="travel_date" value="<?= e($b['travel_date']) ?>"></div>
            <div class="field"><label>Time</label><input type="time" name="travel_time" value="<?= e($b['travel_time']) ?>"></div></div>
          <div class="field"><label>Pickup address</label><input name="pickup_address" value="<?= e($b['pickup_address']) ?>"></div>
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
<?php admin_foot();
