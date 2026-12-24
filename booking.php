<?php
require __DIR__ . '/inc/bootstrap.php';

/* Access: secret link (ref + token) or the logged-in customer who owns it. */
$b = booking_by_ref(get('ref'), get('t'));
if (!$b && ($me = current_customer()) && get('ref')) {
    $b = row('SELECT * FROM bookings WHERE ref = ? AND customer_id = ?', [strtoupper(get('ref')), $me['id']]);
}
if (!$b) { http_response_code(404); page_head('Booking not found', ['noindex' => true]); echo '<section><div class="container center"><h1>Booking not found</h1><p>Please open the link from your WhatsApp / email again.</p></div></section>'; page_foot(); exit; }

$self = booking_link($b);
$c = customer_of($b);

if (is_post()) {
    csrf_check();
    $action = post('action');

    if ($action === 'seats' && can_edit_seats($b)) {
        $n = (int) post('seats');
        $delta = $n - (int) $b['seats'];
        if ($n >= 1 && $n <= 7 && $delta !== 0 && $b['ride_id']
            && q('UPDATE rides SET seats_left = seats_left - ? WHERE id = ? AND seats_left >= ?', [$delta, $b['ride_id'], $delta])->rowCount() === 0) {
            flash('Not enough seats left on this ride.', 'err'); redirect($self);
        }
        if ($n >= 1 && $n <= 7 && $delta !== 0) {
            update('bookings', (int) $b['id'], ['seats' => $n]);
            $b = booking_recalc((int) $b['id']);
            booking_log((int) $b['id'], $b['status'], "Seats changed to $n", 'customer');
            notify_whatsapp((int) $b['id'], (string) cfg('owner.phone'), 'owner', "Customer changed seats for {$b['ref']} to $n. New total " . money($b['total_amount']) . '. ' . admin_link($b), $b['ref']);
            owner_email($b, "Seats changed to $n", 'The customer changed the number of seats.');
            flash('Seats updated.', 'ok', 'bv.seatsOk');
        }
        redirect($self);
    }

    if ($action === 'bump' && can_bump($b)) {
        $add = (int) post('add');
        if ($add < 10 || $add > 2000) { flash('Choose an amount to add (₹10 – ₹2,000).', 'err'); redirect($self . '#reask'); }
        booking_bump($b, $add);
        flash('Done! Your higher fare was sent to our Pilots — you will hear from us soon.', 'ok', 'bv.bumpOk');
        redirect($self);
    }

    if ($action === 'accept_offer') {
        [$nb, $err] = customer_accept_offer($b, (int) post('offer_id'));
        $nb ? flash($nb['status'] === 'paid' ? 'Done! Your trip is confirmed with this Pilot.' : 'Done! This Pilot has your trip — please pay to confirm.', 'ok', 'bv.offerOk')
            : flash($err, 'err');
        redirect($self);
    }

    if ($action === 'paychoice' && post('pay_choice') === 'cash' && !cash_allowed_for($c)) {
        flash('Cash is not available on your account after late cancellations. Please pay online.', 'err', 'pay.noCash'); redirect($self);
    }
    if ($action === 'paychoice' && pay_mode() === 'both' && in_array($b['status'], ['requested', 'confirmed', 'matched'], true)) {
        $pc = post('pay_choice') === 'cash' ? 'cash' : 'advance';
        if ($pc !== $b['pay_choice']) {
            update('bookings', (int) $b['id'], ['pay_choice' => $pc]);
            $b = booking_recalc((int) $b['id']);
            booking_log((int) $b['id'], $b['status'], 'Customer chose: ' . PAY_CHOICES[$pc], 'customer');
            if ($pc === 'cash' && $b['status'] === 'matched') $b = confirm_cash($b, 'customer');
        }
        flash($pc === 'cash' ? 'OK — you will pay cash to your Pilot.' : 'OK — you will pay online in advance.', 'ok', $pc === 'cash' ? 'pay.toCash' : 'pay.toAdv');
        redirect($self);
    }

    if ($action === 'cancel' && can_cancel($b)) {
        if (!post('confirm')) { flash('Tick the box to confirm cancellation.', 'err'); redirect($self . '#cancel'); }
        [$why, $err] = cancel_reason_from(CUSTOMER_CANCEL_REASONS, post('reason_key'), post('reason'), true);
        if ($err) { flash($err, 'err'); redirect($self . '#cancel'); }
        booking_cancel($b, 'customer', $why);
        flash('Your booking has been cancelled.', 'ok', 'bv.cancelOk');
        redirect($self);
    }

    if ($action === 'upi' && $b['status'] === 'matched' && $b['total_amount'] !== null && cfg('upi.enabled')) {
        $utr = preg_replace('/\D/', '', post('utr'));
        if (strlen($utr) !== 12) { flash('Enter the 12-digit UPI transaction ID (UTR).', 'err', 'bv.utrErr'); redirect($self . '#pay'); }
        if (val('SELECT 1 FROM bookings WHERE payment_ref = ? AND id <> ?', [$utr, $b['id']])) { flash('This transaction ID was already used.', 'err'); redirect($self . '#pay'); }
        $b = booking_set_status($b, 'payment_review', ['payment_method' => 'upi', 'payment_ref' => $utr], "UPI UTR $utr submitted", 'customer');
        notify_payment_review($b);
        flash('Thanks! We are verifying your payment.', 'ok', 'bv.utrOk');
        redirect($self);
    }

    if ($action === 'rzp_order' && $b['status'] === 'matched' && (int) $b['total_amount'] > 0 && rzp_enabled()) {
        $order = rzp_create_order($b);
        if (!$order) json_out(['ok' => false, 'msg' => 'Payment could not be started. Please try UPI or contact us.'], 502);
        json_out(['ok' => true, 'key' => cfg('razorpay.key_id'), 'order_id' => $order, 'amount' => (int) $b['total_amount'] * 100,
            'name' => 'UniGo', 'description' => 'Booking ' . $b['ref'],
            'prefill' => ['name' => $c['name'], 'contact' => '+' . $c['phone'], 'email' => $c['email']]]);
    }

    if ($action === 'rzp_verify' && rzp_enabled()) {
        $oid = post('razorpay_order_id'); $pid = post('razorpay_payment_id'); $sig = post('razorpay_signature');
        if ($oid !== '' && $oid === $b['rzp_order_id'] && rzp_verify_signature($oid, $pid, $sig)) {
            mark_paid($b, 'razorpay', $pid, 'customer');
            flash('Payment successful. Your travel is confirmed!', 'ok', 'bv.paidOk');
        } else {
            flash('We could not verify the payment. If money was debited, it will be confirmed automatically or refunded.', 'err');
        }
        redirect($self);
    }
    redirect($self);
}

$p = pilot_of($b);
$pol = refund_policy($b);
$steps = ['requested' => 'bv.st1', 'confirmed' => 'bv.st2', 'matched' => 'bv.st3', 'paid' => 'bv.st4', 'completed' => 'bv.st5'];
$order = array_keys($steps);
$curIdx = array_search($b['status'] === 'payment_review' ? 'matched' : $b['status'], $order, true);
$labels = ['Booked', 'Confirmed', 'Pilot matched', 'Paid', 'Completed'];
if (auto_mode_on()) {   // no "confirmed by UniGo" step: Booked → Pilot accepted → Confirmed → Completed
    $steps = ['requested' => 'bv.st1', 'matched' => 'bv.st3b', 'paid' => 'bv.st4b', 'completed' => 'bv.st5'];
    $order = array_keys($steps); $labels = ['Booked', 'Pilot accepted', 'Confirmed', 'Completed'];
    $curIdx = array_search(match ($b['status']) { 'payment_review' => 'matched', 'confirmed' => 'requested', default => $b['status'] }, $order, true);
}
page_head('Booking ' . $b['ref'], ['noindex' => true]);
?>
<section class="page-top">
  <div class="container">
    <p class="small light"><span data-i18n="bv.booking">Booking</span> · <?= e(date('d M Y, g:i A', strtotime($b['created_at']))) ?></p>
    <h1><?= e($b['ref']) ?> <?= status_badge($b['status']) ?></h1>
  </div>
</section>

<div class="container narrow" style="padding-bottom:60px">
  <?= flashes() ?>

  <?php if ($b['status'] !== 'cancelled'): ?>
  <ol class="progress">
    <?php foreach ($steps as $s => $key): $i = array_search($s, $order, true); ?>
      <li class="<?= $curIdx !== false && ($i < $curIdx || $b['status'] === 'completed') ? 'done' : ($i === $curIdx ? 'now' : '') ?>"><?php $cashStep = !auto_mode_on() && $i === 3 && is_cash($b); ?><span data-i18n="<?= $cashStep ? 'pay.step' : $key ?>"><?= e($cashStep ? 'Pay on trip' : $labels[$i]) ?></span></li>
    <?php endforeach; ?>
  </ol>
  <?php endif; ?>

  <div class="panel status-box">
  <?php switch ($b['status']):
    case 'requested': ?>
      <h3 data-i18n="bv.reqT">We have your booking 🎉</h3>
      <?php if (auto_mode_on() && !$b['ride_id']): ?>
      <p data-i18n="bv.liveD">Your request is live for all our Pilots. The first Pilot who accepts gets your trip — you will get a message right away.</p>
      <?php elseif (!auto_mode_on()): ?>
      <p><span data-i18n="bv.reqD">Our team will call you shortly on</span> <strong><?= e(show_phone($c['phone'])) ?></strong> <span data-i18n="bv.reqD2">to confirm the details.</span></p>
      <?php endif; ?>
      <?php if (($b['seg_status'] ?? '') === 'pending'): ?><p class="alert alert-info" data-i18n="bv.segWait2">The Pilot is checking your price — we tell you as soon as they say OK.</p><?php endif; ?>
      <?php if ($b['fare_mode'] === 'request'): ?><p class="small" data-i18n="bv.reqPrice2">You asked for a price — Pilots will send you their prices below. Accept the one you like.</p><?php endif; ?>
      <?php break;
    case 'confirmed': ?>
      <h3 data-i18n="bv.confT">Confirmed ✅</h3>
      <p data-i18n="bv.confD2">Your trip is open for our Pilots. You will get the Pilot's details on WhatsApp as soon as one accepts.</p>
      <?php break;
    case 'matched': ?>
      <h3 data-i18n="bv.matchT">Your Pilot is ready — please pay to confirm</h3>
      <?php break;
    case 'payment_review': ?>
      <h3 data-i18n="bv.revT">Verifying your payment</h3>
      <p><span data-i18n="bv.revD">We received your UPI transaction ID</span> <strong><?= e($b['payment_ref']) ?></strong>. <span data-i18n="bv.revD2">You'll get a confirmation message once it is verified.</span></p>
      <?php break;
    case 'paid': ?>
      <h3 data-i18n="bv.paidT">Travel confirmed 🚖</h3>
      <p data-i18n="bv.paidD">Your Pilot will call you before pickup. Happy journey!</p>
      <?php if (is_cash($b) && $b['total_amount'] !== null): ?><p class="cash-due">💵 <span data-i18n="pay.cashDue">Pay in cash to your Pilot:</span> <strong><?= money($b['total_amount']) ?></strong></p><?php endif; ?>
      <div class="btn-row">
        <a class="btn btn-gold" href="<?= e(ticket_link($b)) ?>" data-i18n="bv.ticket">⬇ Download e-ticket (PDF)</a>
        <a class="btn btn-ghost" href="https://wa.me/?text=<?= rawurlencode('Track my UniGo taxi live: ' . track_link($b)) ?>" target="_blank" rel="noopener" data-i18n="bv.shareFamily">📤 Share live tracking with family</a>
      </div>
      <?php break;
    case 'completed': ?>
      <h3 data-i18n="bv.doneT">Thanks for riding with UniGo!</h3>
      <p><a href="<?= e(ticket_link($b)) ?>" data-i18n="bv.ticket">⬇ Download e-ticket (PDF)</a></p>
      <?php if (!val('SELECT 1 FROM feedback WHERE booking_id = ?', [$b['id']])): ?>
        <a class="btn btn-gold" href="<?= e(feedback_link($b)) ?>" data-i18n="bv.rate">⭐ Rate your ride</a>
      <?php else: ?><p data-i18n="bv.rated">Thank you for your feedback.</p><?php endif; ?>
      <?php if ($b['reward_coupon'] && ($rc = row('SELECT * FROM coupons WHERE code = ?', [$b['reward_coupon']]))): ?>
        <div class="coupon-card"><span data-i18n="bv.gift">Your gift for the next ride</span><strong><?= e($rc['code']) ?></strong><small><?= e(coupon_describe($rc)) ?> · <span data-i18n="bv.validTill">valid till</span> <?= e(date('d M Y', strtotime($rc['expires_at']))) ?></small>
          <a class="btn btn-navy btn-sm" href="<?= e(url('book.php?coupon=' . $rc['code'])) ?>" data-i18n="bv.useNow">Book with this code</a></div>
      <?php endif; ?>
      <?php break;
    case 'cancelled': ?>
      <h3 data-i18n="bv.canT">This booking was cancelled</h3>
      <?php if ($b['refund_amount']): ?>
        <p><span data-i18n="bv.refund">Refund</span>: <strong><?= money($b['refund_amount']) ?></strong> (<?= (int) $b['refund_percent'] ?>%) — <?= e($b['refund_status'] === 'refunded' ? 'processed' : 'will be processed in 5–7 working days') ?></p>
      <?php elseif ($b['paid_at']): ?>
        <p data-i18n="bv.noRefund">As per our cancellation policy, this cancellation is not eligible for a refund.</p>
      <?php endif; ?>
      <?php break;
  endswitch; ?>
  <?php $offers = booking_offers($b); if ($offers): ?>
  <div class="offers" id="offers">
    <h3 data-i18n="bv.offersT">💬 Prices from Pilots</h3>
    <p class="small" data-i18n="bv.offersD">Accept a price and the trip is that Pilot's. Not happy? Offer a little more below — Pilots see it at once.</p>
    <?php foreach ($offers as $o): ?>
      <form method="post" class="offer-row"><?= csrf_field() ?><input type="hidden" name="action" value="accept_offer"><input type="hidden" name="offer_id" value="<?= (int) $o['id'] ?>">
        <div><strong><?= money($o['pays']) ?></strong> <span class="small"><?= e($o['unit']) ?></span>
          <div class="small">🧑‍✈️ <?= e($o['pilot']) ?><?= $o['vehicle'] !== '' ? ' · ' . e($o['vehicle']) : '' ?><?= $o['rating'] ? ' · ⭐ ' . e((string) $o['rating']) : '' ?><?= $o['note'] !== '' ? ' · “' . e($o['note']) . '”' : '' ?></div></div>
        <button class="btn btn-gold btn-sm" data-i18n="bv.accept">Accept</button></form>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
  <?php if (can_bump($b)): $declined = !empty($b['declined_at']); ?>
  <div class="reask" id="reask">
    <?php if ($declined): ?><h3 data-i18n="bv.declT">The Pilot couldn't take this trip 🙏</h3><?php endif; ?>
    <?php if ($declined): ?><p data-i18n="bv.extraQ">Add a little extra and ask again — a higher fare gets accepted faster.</p>
    <?php else: ?><p data-i18n="bv.extraQ3">Raise your price or bargain — Pilots pick higher fares first. Fair rule: the Pilot sets a price per seat, and you can offer more until you both agree.</p><?php endif; ?>
    <?php if ((int) $b['extra_per_seat'] > 0): ?><p class="small"><span data-i18n="bv.extraNow">You already added</span> <strong><?= money($b['extra_per_seat']) ?></strong> <?= e(unit_label($b)) ?>.</p><?php endif; ?>
    <form method="post" class="bump-form"><?= csrf_field() ?><input type="hidden" name="action" value="bump">
      <div class="chips"><?php foreach ([100, 200, 300, 500] as $amt): ?><button type="submit" name="add" value="<?= $amt ?>">+₹<?= $amt ?></button><?php endforeach; ?></div>
      <p class="small"><?= e(ucfirst(unit_label($b))) ?> · <span data-i18n="bv.extraNote">we tell our Pilots right away</span></p>
    </form>
  </div>
  <?php endif; ?>

  <?php if ($p && in_array($b['status'], ['matched', 'payment_review', 'paid'], true)): ?>
    <div class="pilot-card">
      <?php if (!empty($p['photo'])): ?><img class="avatar avatar-img" src="<?= e(photo_url($p['photo'])) ?>" alt="Your Pilot" loading="lazy"><?php else: ?><div class="avatar">🧑‍✈️</div><?php endif; ?>
      <div><strong><?= e($p['name']) ?></strong><div class="small"><?= e($p['vehicle_type']) ?> · <?= e($p['vehicle_no']) ?></div>
        <?php $avg = val('SELECT AVG(pilot_rating) FROM feedback WHERE pilot_id = ?', [$p['id']]); if ($avg): ?><div class="small">⭐ <?= number_format((float) $avg, 1) ?></div><?php endif; ?></div>
      <?php if (show_pilot_phone() && $p['phone']): ?><a class="btn btn-ghost btn-sm" href="tel:+<?= e($p['phone']) ?>" data-i18n="bv.call">📞 Call</a>
      <?php else: ?><a class="btn btn-ghost btn-sm" href="tel:+<?= e(support_phone()) ?>" title="UniGo connects you to your Pilot" data-i18n="bv.callUnigo">📞 Call UniGo</a><?php endif; ?>
    </div>
    <?php if ($carImg = $p['car_photo'] ?: setting('car_photo_' . (str_contains(strtolower($p['vehicle_type']), 'suv') ? 'suv' : 'sedan'))): ?>
      <figure class="car-photo"><img src="<?= e(photo_url($carImg)) ?>" alt="Your car" loading="lazy"><figcaption><?= e(trim($p['vehicle_model'] . ' ' . $p['vehicle_color'])) ?> <strong><?= e($p['vehicle_no']) ?></strong><?= $p['car_photo'] ? '' : ' <span class="small">(sample photo)</span>' ?></figcaption></figure>
    <?php endif; ?>
  <?php endif; ?>

  <?php if ($b['status'] === 'matched' && $b['total_amount'] === null): ?>
    <p class="alert alert-info" data-i18n="bv.fareSoon">Your Pilot is assigned. We will send your fare shortly — then you can pay here.</p>
  <?php endif; ?>
  <?php if ($b['status'] === 'matched' && $b['total_amount'] !== null): ?>
    <div id="pay" class="pay-box">
      <div class="pay-amount"><span data-i18n="bv.toPay">Amount to pay</span><strong><?= money($b['total_amount']) ?></strong></div>
      <?php if (rzp_enabled()): ?>
        <button class="btn btn-gold btn-block btn-lg" id="rzpBtn" data-i18n="bv.payOnline">Pay online (UPI / Card / Netbanking)</button>
        <form method="post" id="rzpForm" class="hidden"><?= csrf_field() ?><input type="hidden" name="action" value="rzp_verify">
          <input type="hidden" name="razorpay_order_id"><input type="hidden" name="razorpay_payment_id"><input type="hidden" name="razorpay_signature"></form>
        <script src="https://checkout.razorpay.com/v1/checkout.js" defer></script>
      <?php endif; ?>
      <?php if (cfg('upi.enabled')): ?>
        <details class="upi" <?= rzp_enabled() ? '' : 'open' ?>>
          <summary data-i18n="bv.upiT">Pay directly by UPI (GPay / PhonePe / Paytm)</summary>
          <a class="btn btn-navy btn-block upi-app" href="<?= e(upi_link($b)) ?>" data-i18n="bv.upiOpen">Open UPI app to pay</a>
          <p class="small"><span data-i18n="bv.upiOr">Or pay to UPI ID</span> <strong class="copy" data-copy="<?= e(cfg('upi.vpa')) ?>"><?= e(cfg('upi.vpa')) ?></strong> — <?= money($b['total_amount']) ?></p>
          <form method="post" class="inline-btn">
            <?= csrf_field() ?><input type="hidden" name="action" value="upi">
            <input name="utr" inputmode="numeric" maxlength="12" placeholder="12-digit UTR / Transaction ID" data-i18n-ph="bv.utrPh" required>
            <button class="btn btn-gold btn-sm" data-i18n="bv.utrBtn">I have paid</button>
          </form>
        </details>
      <?php endif; ?>
    </div>
  <?php endif; ?>
  </div>

  <div class="panel">
    <h3 data-i18n="bv.details">Trip details</h3>
    <dl class="kv">
      <dt data-i18n="bv.type">Type</dt><dd data-i18n="bk.<?= e($b['trip_type']) ?>"><?= e(TRIP_TYPES[$b['trip_type']]) ?></dd>
      <dt data-i18n="bk.from">From</dt><dd><?= e($b['from_place']) ?></dd>
      <dt data-i18n="bk.to">To</dt><dd><?= e($b['to_place']) ?></dd>
      <dt data-i18n="bv.pickup">Pickup</dt><dd><?= e(date('D, d M Y', strtotime($b['travel_date']))) ?> · ~<?= e(date('g:i A', strtotime($b['travel_time']))) ?> <span class="small" data-i18n="bv.approx">(approx. — may be earlier)</span><br><span class="small"><?= e($b['pickup_address']) ?></span></dd>
      <?php if ($b['drop_address']): ?><dt data-i18n="bv.drop">Drop</dt><dd class="small"><?= e($b['drop_address']) ?></dd><?php endif; ?>
      <?php if ($b['trip_type'] === 'airport'): ?><dt data-i18n="bv.flight">Flight</dt><dd><?= e(flight_line($b)) ?></dd><?php endif; ?>
      <dt><?= $b['trip_type'] === 'full' ? '<span data-i18n="bf.passengers">Passengers</span>' : '<span data-i18n="bk.seats">Seats</span>' ?></dt>
      <dd><?= (int) $b['seats'] ?>
        <?php if (can_edit_seats($b)): ?>
          <form method="post" class="seat-edit"><?= csrf_field() ?><input type="hidden" name="action" value="seats">
            <div class="stepper sm"><button type="button" data-step="-1">−</button><input name="seats" type="number" min="1" max="7" value="<?= (int) $b['seats'] ?>"><button type="button" data-step="1">+</button></div>
            <button class="btn btn-ghost btn-sm" data-i18n="bv.update">Update</button></form>
        <?php endif; ?></dd>
    </dl>
    <h3 style="margin-top:18px" data-i18n="bf.s2">Fare</h3>
    <dl class="kv">
      <?php if ($b['fare_per_seat'] !== null): ?>
        <dt data-i18n="bf.fareLine">Fare</dt><dd><?php if ($b['list_fare'] && $b['list_fare'] > $b['fare_per_seat']): ?><span class="strike"><?= money($b['list_fare']) ?></span><?php endif; ?><?= money($b['fare_per_seat']) ?> <?= e(unit_label($b)) ?><?= $b['fare_mode'] === 'offer' ? ' <span class="badge">your offer</span>' : '' ?>
          <?php if ($b['list_fare'] && $b['list_fare'] > $b['fare_per_seat']): ?><span class="save-tag"><span data-i18n="bv.youSave">You save</span> <?= money(($b['list_fare'] - $b['fare_per_seat']) * units($b)) ?></span><?php endif; ?></dd>
        <?php if ($b['extra_per_seat']): ?><dt data-i18n="bf.extraLine">Your extra</dt><dd>+<?= money($b['extra_per_seat']) ?> <?= e(unit_label($b)) ?></dd><?php endif; ?>
        <?php if ($b['discount']): ?><dt data-i18n="bf.discount">Coupon discount</dt><dd>−<?= money($b['discount']) ?> (<?= e($b['coupon_code']) ?>)</dd><?php endif; ?>
        <?php if ((int) $b['adv_discount']): ?><dt data-i18n="pay.advLine">Advance payment offer</dt><dd>−<?= money($b['adv_discount']) ?></dd><?php endif; ?>
        <?php if ($b['offer_discount']): ?><dt data-i18n="bv.offer">Special offer</dt><dd>−<?= money($b['offer_discount']) ?><?= $b['offer_note'] ? ' (' . e($b['offer_note']) . ')' : '' ?></dd><?php endif; ?>
        <dt data-i18n="pay.how">Payment</dt><dd><?= is_cash($b) ? '💵 <span data-i18n="pay.cash2">Cash to Pilot</span>' : '💳 <span data-i18n="pay.online2">Online (UPI / card)</span>' ?>
          <?php if (pay_mode() === 'both' && in_array($b['status'], ['requested', 'confirmed', 'matched'], true)): ?>
            <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="paychoice"><input type="hidden" name="pay_choice" value="<?= is_cash($b) ? 'advance' : 'cash' ?>">
              <button class="link small"><?= is_cash($b) ? '<span>Pay online instead' . (adv_offer() ? ' &amp; save ' . e(adv_offer_text()) : '') . '</span>' : '<span data-i18n="pay.switchCash">Pay cash to Pilot instead</span>' ?></button></form>
          <?php endif; ?></dd>
        <dt data-i18n="bf.total">Total</dt><dd><strong class="big-money"><?= $b['fare_mode'] === 'estimate' && in_array($b['status'], ['requested'], true) ? '~' : '' ?><?= money($b['total_amount']) ?></strong>
          <?php if ($b['fare_mode'] === 'estimate' && $b['status'] === 'requested'): ?><br><span class="small" data-i18n="bv.estimate">Estimated fare — may vary. We confirm the final fare when we call you.</span><?php endif; ?></dd>
      <?php else: ?>
        <dt data-i18n="bf.total">Total</dt><dd data-i18n="bv.priceSoon">We will call you with the price.</dd>
        <?php if ($b['coupon_code']): ?><dt data-i18n="bf.coupon">Coupon</dt><dd><?= e($b['coupon_code']) ?></dd><?php endif; ?>
      <?php endif; ?>
    </dl>
  </div>

  <?php if (trip_started($b) && !in_array($b['status'], ['completed', 'cancelled'], true)): ?>
  <p class="panel small" data-i18n="bv.started">Your trip has started, so it cannot be cancelled here. For help, please call UniGo.</p>
  <?php endif; ?>
  <?php if (can_cancel($b)): ?>
  <details class="panel" id="cancel">
    <summary class="danger-link" data-i18n="bv.cancelT">Cancel this booking</summary>
    <p class="small" style="margin:10px 0"><a href="<?= e(url('policy.php')) ?>" target="_blank" data-i18n="nav.policy">Cancellation policy</a>:
      <span data-i18n="po.short2">Free until a Pilot accepts or within 10 min of booking · 24+ hrs before pickup 100% · 6–24 hrs 75% · 2–6 hrs 50% · under 2 hrs / no-show 0%.</span></p>
    <?php if ($pol['free']): ?><p class="alert alert-ok small">✅ <span data-i18n="bv.freeNow">Cancelling now is free</span> — <?= e($pol['free']) ?>.</p><?php endif; ?>
    <?php if ($pol['paid'] > 0): ?>
      <div class="alert <?= $pol['percent'] ? 'alert-ok' : 'alert-err' ?>"><span data-i18n="bv.ifCancel">If you cancel now, your refund is</span> <strong><?= money($pol['amount']) ?></strong> (<?= $pol['percent'] ?>%).</div>
    <?php else: ?>
      <p class="small" data-i18n="bv.notPaid">You have not paid yet, so there is no charge for cancelling.</p>
    <?php endif; ?>
    <form method="post">
      <?= csrf_field() ?><input type="hidden" name="action" value="cancel">
      <?= reason_select(CUSTOMER_CANCEL_REASONS, 'cr') ?>
      <label class="check"><input type="checkbox" name="confirm" value="1"><span data-i18n="bv.confirmCancel">Yes, cancel my booking</span></label>
      <button class="btn btn-danger" data-i18n="bv.cancelBtn">Cancel booking</button>
    </form>
  </details>
  <?php endif; ?>

  <?php
  $pts = array_values(array_filter([
      $b['pickup_lat'] ? ['lat' => (float) $b['pickup_lat'], 'lng' => (float) $b['pickup_lng'], 'kind' => 'pickup', 'label' => 'Pickup'] : null,
      $b['drop_lat'] ? ['lat' => (float) $b['drop_lat'], 'lng' => (float) $b['drop_lng'], 'kind' => 'drop', 'label' => 'Drop'] : null,
  ]));
  $tracking = $b['status'] === 'paid' && $b['pilot_id'];
  if ($pts || $tracking): ?>
  <div class="panel">
    <h3><?= $tracking ? '<span data-i18n="bv.track">🚖 Track your Pilot</span>' : '<span data-i18n="bv.map">Map</span>' ?></h3>
    <div class="mini-map" data-map-points="<?= e(json_encode($pts)) ?>"<?= $tracking ? ' data-track-url="' . e(url('api/track.php?ref=' . $b['ref'] . '&t=' . $b['token'])) . '"' : '' ?>></div>
    <?php if ($tracking): ?><p class="small track-info" data-live="Pilot location updated {t} ago." data-waiting="Your Pilot's live location appears here when they start the trip and share it.">…</p>
    <p class="small" data-i18n="bv.trackNote">You don't need to keep this page open — we send you the live-tracking link on WhatsApp/email when your Pilot starts the trip.</p>
    <?= sos_bar() ?><?php endif; ?>
  </div>
  <?php endif; ?>

  <?= utt_ad('wide') ?>
</div>
<?php map_assets(); page_foot();
