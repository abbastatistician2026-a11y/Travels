<?php
/* Customer's private page for a bus, train or flight request: status, fare, confirm/pay, e-ticket. Opened only with ref + secret token. */
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/bus_layout.php';

$enq = row("SELECT * FROM utt_enquiries WHERE ref = ? AND service IN ('bus','train','flight')", [get('ref')]);
$bus = $enq ? bus_for_enquiry((int) $enq['id']) : null;
if (!$bus || !hash_equals($bus['token'], get('t'))) { http_response_code(404); exit('Booking not found. Please use the link from your email/WhatsApp, or find it on the Bus tickets page.'); }
$m = trip_mode($bus);
$self = bus_link($enq, $bus);
$stage = bus_stage($enq);

// Ticket file download (only once booked).
if (get('file') === '1') {
    $f = ROOT . '/storage/tickets/' . basename($bus['ticket_file']);
    if ($stage !== 'booked' || $bus['ticket_file'] === '' || !is_file($f)) { http_response_code(404); exit('No ticket file yet.'); }
    $ext = pathinfo($f, PATHINFO_EXTENSION);
    header('Content-Type: ' . (['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'][$ext] ?? 'application/octet-stream'));
    header('Content-Disposition: inline; filename="' . $m['word'] . '-ticket-' . $enq['ref'] . '.' . $ext . '"');
    header('Cache-Control: private, no-store');
    readfile($f);
    exit;
}

if (is_post()) {
    csrf_check();
    $a = post('action');
    if (in_array($a, ['confirm', 'utr', 'cancel'], true) && !bus_customer_can($enq, $bus, $a)) {
        flash('That can no longer be done for this request. Please WhatsApp us. / இதை இனி செய்ய முடியாது. WhatsApp செய்யுங்கள்.', 'bad');
    } elseif ($a === 'confirm') {
        update('utt_bus', (int) $bus['id'], ['confirmed_at' => now(), 'updated_at' => now()]);
        bus_mail_team($enq, $bus, 'Customer confirmed the fare');
        flash('Thank you! We are holding your seats — please pay to get the ticket. / நன்றி! கட்டணம் செலுத்தி டிக்கெட் பெறுங்கள்.');
    } elseif ($a === 'utr') {
        $utr = preg_replace('/\D/', '', post('utr'));
        if (strlen($utr) !== 12) flash('UTR / UPI reference must be the 12-digit number shown in your UPI app.', 'bad');
        elseif (rate_limited('busutr:' . $bus['id'], 5, 3600)) flash('Too many tries. Please WhatsApp us the payment screenshot.', 'bad');
        else {
            update('utt_bus', (int) $bus['id'], ['utr' => $utr, 'paid_at' => now(), 'confirmed_at' => $bus['confirmed_at'] ?: now(), 'updated_at' => now()]);
            $bus['utr'] = $utr;
            bus_mail_team($enq, $bus, 'Customer paid — please book the ticket');
            flash('Payment noted! We are booking your ticket now — you will get it here and by email. / பணம் பெறப்பட்டது, டிக்கெட் விரைவில்.');
        }
    } elseif ($a === 'cancel') {
        update('utt_enquiries', (int) $enq['id'], ['status' => 'closed', 'notes' => $enq['notes'] . '[' . date('d M Y g:i A') . "] Customer cancelled the request online.\n", 'updated_at' => now()]);
        bus_mail_team($enq, $bus, 'Customer cancelled the request');
        flash('Your request is cancelled. / உங்கள் கோரிக்கை ரத்து செய்யப்பட்டது.');
    }
    redirect($self);
}

$pax = json_decode($bus['passengers'], true) ?: [];
$upi = bus_upi_link($enq, $bus);
$wa = digits_intl(whatsapp_number());
$waText = fn($t) => 'https://wa.me/' . $wa . '?text=' . rawurlencode($t);
$steps = ['requested' => ['fa-paper-plane', 'Requested'], 'fare' => ['fa-indian-rupee-sign', 'Fare sent'], 'paid' => ['fa-wallet', 'Paid'], 'booked' => ['fa-ticket', 'Ticket']];
$pos = match (true) { $stage === 'booked' => 3, $stage === 'fare' && (bool) $bus['paid_at'] => 2, $stage === 'fare' => 1, default => 0 };

bus_head($m['Word'] . ' booking ' . $enq['ref'], true, $m['word']);
?>
<main class="wrap" style="padding-top:20px;max-width:760px">
  <?php foreach ($_SESSION['flash'] ?? [] as [$type, $msg]): ?><div class="alert <?= $type === 'bad' ? 'bad' : 'ok' ?> fadein"><?= e($msg) ?></div><?php endforeach; unset($_SESSION['flash']); ?>
  <?php if (get('new')): ?><div class="alert ok fadein"><i class="fa-solid fa-circle-check"></i> Request sent! Reference <b><?= e($enq['ref']) ?></b>. Save this page — your fare and ticket will appear here. <span class="ta">கோரிக்கை அனுப்பப்பட்டது! இந்தப் பக்கத்தை சேமித்து வையுங்கள்.</span></div><?php endif; ?>

  <div class="card fadein">
    <div style="display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap;align-items:center">
      <span class="lbl" style="margin:0">Booking <?= e($enq['ref']) ?></span>
      <span class="lbl" style="margin:0"><?= e(date('D, d M Y', strtotime($bus['travel_date']))) ?><?= $bus['return_date'] ? ' · return ' . e(date('d M', strtotime($bus['return_date']))) : '' ?></span>
    </div>
    <div class="journey"><span class="c"><?= e($bus['from_city']) ?></span><span class="line"><i class="fa-solid <?= $m['icon'] ?>"></i></span><span class="c"><?= e($bus['to_city']) ?></span></div>
    <p class="hint" style="margin:0"><?= (int) $bus['seats'] ?> passenger<?= $bus['seats'] > 1 ? 's' : '' ?> · <?= e(trip_choices($bus)) ?></p>
    <?php foreach (array_filter(['Pickup point' => $bus['boarding'], 'Dropping point' => $bus['dropping']]) as $k => $p): ?><p class="hint" style="margin:4px 0 0"><i class="fa-solid fa-location-dot"></i> <?= $k ?>: <b><?= e($p) ?></b></p><?php endforeach; ?>
    <?php if ($stage !== 'closed'): ?>
    <div class="track" style="margin-top:18px">
      <?php $i = 0; foreach ($steps as [$ic, $l]): ?><div class="<?= $i < $pos ? 'done' : ($i === $pos ? ($pos === 3 ? 'done' : 'now') : '') ?>"><i class="fa-solid <?= $ic ?>"></i><?= $l ?></div><?php $i++; endforeach; ?>
    </div>
    <?php endif; ?>
  </div>

  <?php if ($stage === 'closed'): ?>
    <div class="card step"><h2><i class="fa-solid fa-circle-xmark" style="color:var(--bad)"></i> This request is closed</h2>
      <p class="hint">Need a ticket again? <a href="<?= e(url($m['page'] . '?' . http_build_query(['from' => $bus['from_city'], 'to' => $bus['to_city']]))) ?>"><b>Book a new request</b></a> or WhatsApp us.</p></div>

  <?php elseif ($stage === 'requested'): ?>
    <div class="card step fadein"><h2><i class="fa-solid fa-magnifying-glass" style="color:var(--sun)"></i> We're finding the best <?= $m['word'] ?> for you</h2>
      <p class="hint">Our team is checking your route. You'll get the fare on WhatsApp<?= $enq['email'] ? ' and email' : '' ?> — usually within 30 minutes (9 am – 9 pm). This page updates by itself.<span class="ta">உங்கள் பயணத்துக்கு சிறந்த <?= $m['ta'] ?> கட்டணத்தைப் பார்த்து விரைவில் அனுப்புவோம்.</span></p>
      <div class="actions"><a class="btn2" href="<?= e($waText("Hello! About my {$m['word']} request {$enq['ref']} ({$bus['from_city']} → {$bus['to_city']}).")) ?>" target="_blank" rel="noopener"><i class="fa-brands fa-whatsapp" style="color:#25D366"></i> Chat with us</a>
        <form method="post" onsubmit="return confirm('Cancel this request?')"><?= csrf_field() ?><button class="btn2" name="action" value="cancel"><i class="fa-solid fa-xmark"></i> Cancel request</button></form></div>
    </div>

  <?php elseif ($stage === 'fare'): ?>
    <div class="card step fadein"><h2><i class="fa-solid fa-indian-rupee-sign" style="color:var(--sun)"></i> Your fare is ready <span class="ta" style="display:inline">· கட்டணம் தயார்</span></h2>
      <?php if ($bus['fare']): ?><div class="fare"><?= money($bus['fare']) ?> <span class="hint" style="font-size:14px">total for <?= (int) $bus['seats'] ?> passenger<?= $bus['seats'] > 1 ? 's' : '' ?></span></div><?php endif; ?>
      <?php if ($bus['offer_note']): ?><p style="white-space:pre-line;line-height:1.55;margin:8px 0"><?= e($bus['offer_note']) ?></p><?php endif; ?>
      <?php if (!$bus['paid_at'] && bus_past($bus)): ?>
        <div class="alert info">The travel date has passed. WhatsApp us or send a new request. <span class="ta">பயணத் தேதி முடிந்தது. புதிய கோரிக்கை அனுப்புங்கள்.</span></div>
      <?php elseif ($bus['paid_at']): ?>
        <div class="alert info"><i class="fa-solid fa-hourglass-half"></i> Payment noted (UTR <?= e($bus['utr']) ?>). We're booking your ticket — it will appear here shortly.</div>
      <?php else: ?>
        <?php if (!$bus['confirmed_at']): ?>
          <form method="post"><?= csrf_field() ?><button class="cta green" name="action" value="confirm"><i class="fa-solid fa-check"></i> Yes, book this for me · உறுதி செய்</button></form>
        <?php else: ?><div class="alert ok"><i class="fa-solid fa-check"></i> You confirmed this fare. Please pay to get your ticket.</div><?php endif; ?>
        <?php if ($upi): ?>
          <a class="cta navy" style="display:block;text-align:center;text-decoration:none" href="<?= e($upi) ?>"><i class="fa-solid fa-mobile-screen"></i> Pay <?= money($bus['fare']) ?> by UPI (GPay / PhonePe / Paytm)</a>
          <p class="hint" style="text-align:center">On a computer? Pay to UPI ID <b><?= e(st('upi_id')) ?></b> (<?= e(st('upi_name')) ?>), then enter the reference below.</p>
          <form method="post" class="grid2" style="align-items:end;margin-top:6px"><?= csrf_field() ?>
            <div><span class="lbl">Paid? Enter the 12-digit UTR / UPI reference</span><input class="in" name="utr" inputmode="numeric" maxlength="14" placeholder="e.g. 412345678901" required></div>
            <button class="btn2" name="action" value="utr"><i class="fa-solid fa-paper-plane"></i> Submit payment</button></form>
        <?php else: ?>
          <p class="hint">To pay, WhatsApp or call us — we'll share the payment details.</p>
        <?php endif; ?>
        <div class="actions"><a class="btn2" href="<?= e($waText("Hello! I want to book {$m['word']} {$enq['ref']} ({$bus['from_city']} → {$bus['to_city']}) for " . money($bus['fare']) . '.')) ?>" target="_blank" rel="noopener"><i class="fa-brands fa-whatsapp" style="color:#25D366"></i> WhatsApp us</a>
          <form method="post" onsubmit="return confirm('Cancel this request?')"><?= csrf_field() ?><button class="btn2" name="action" value="cancel"><i class="fa-solid fa-xmark"></i> Not needed, cancel</button></form></div>
      <?php endif; ?>
    </div>

  <?php else: /* booked */ ?>
    <div class="ticket step fadein">
      <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:10px;flex-wrap:wrap">
        <div><span class="lbl">e-Ticket · PNR</span><div class="pnr"><?= e($bus['pnr'] ?: $enq['ref']) ?></div></div>
        <span style="background:var(--ok);color:#fff;border-radius:999px;padding:6px 12px;font-weight:900;font-size:12px"><i class="fa-solid fa-circle-check"></i> CONFIRMED</span>
      </div>
      <dl class="kv">
        <?php foreach (array_filter([$m['Word'] => trim($bus['operator'] . ' · ' . $bus['coach'], ' ·'), 'Departure' => $bus['departs'], 'Arrival' => $bus['arrives'],
            $m['point'] => $bus['board_point'], ($m['word'] === 'bus' ? 'Dropping point' : 'Arrival place') => $bus['drop_point'], 'Seat(s)' => $bus['seat_nos'],
            'Fare paid' => $bus['fare'] ? money($bus['fare']) : '', 'Booking ref' => $enq['ref']]) as $k => $val): ?>
          <dt><?= e($k) ?></dt><dd><?= e($val) ?></dd><?php endforeach; ?>
      </dl>
      <table><tr><th>#</th><th>Passenger</th><th>Age</th><th>Gender</th></tr>
        <?php foreach ($pax as $i => $p): ?><tr><td><?= $i + 1 ?></td><td><?= e($p['name']) ?></td><td><?= (int) $p['age'] ?></td><td><?= e(BUS_GENDERS[$p['gender']] ?? '') ?></td></tr><?php endforeach; ?></table>
      <p class="hint" style="margin-top:12px"><?= e($m['early'][0]) ?> Cancellation and refund follow the <?= ['bus' => "bus operator's", 'train' => "railway's", 'flight' => "airline's"][$m['word']] ?> rules — WhatsApp us to cancel.<span class="ta"><?= e($m['early'][1]) ?> ரத்து செய்ய WhatsApp செய்யுங்கள்.</span></p>
      <div class="actions no-print">
        <?php if ($bus['ticket_file']): ?><a class="btn2" href="<?= e($self . '&file=1') ?>" target="_blank" rel="noopener"><i class="fa-solid fa-file-arrow-down"></i> Original ticket</a><?php endif; ?>
        <button class="btn2" onclick="print()"><i class="fa-solid fa-print"></i> Print / save PDF</button>
        <a class="btn2" href="<?= e($waText("Hello! About my {$m['word']} ticket {$enq['ref']} (PNR {$bus['pnr']}).")) ?>" target="_blank" rel="noopener"><i class="fa-brands fa-whatsapp" style="color:#25D366"></i> Help</a>
      </div>
    </div>
  <?php endif; ?>

  <?php if ($m['word'] === 'flight' && $stage !== 'closed' && on('unigo_show')): ?>
  <a class="card step no-print" style="display:flex;gap:12px;align-items:center;text-decoration:none" href="<?= e(unigo_link($enq)) ?>" target="_blank" rel="noopener"><span style="font-size:26px">🚖</span>
    <span><b>Need a taxi to the airport?</b><span class="hint" style="display:block">Book your UniGo airport taxi with this reference. · ஏர்போர்ட்டுக்கு UniGo டாக்ஸி புக் பண்ணுங்க.</span></span></a>
  <?php endif; ?>
  <?php if ($stage !== 'booked' && $pax): ?>
  <div class="card step"><span class="lbl">Passengers</span>
    <p style="margin:4px 0 0;font-weight:700"><?= e(implode(', ', array_map(fn($p) => $p['name'] . ' (' . (int) $p['age'] . ')', $pax))) ?></p></div>
  <?php endif; ?>
  <p class="hint no-print" style="text-align:center;margin-top:16px"><a href="<?= e(url($m['page'])) ?>">← Book another <?= $m['word'] ?></a></p>
</main>
<?php bus_foot($stage === 'requested' || ($stage === 'fare' && $bus['paid_at']) ? '<script>setTimeout(() => location.reload(), 45000)</script>' : '');
