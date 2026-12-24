<?php
require dirname(__DIR__) . '/inc/bootstrap.php';
admin_require();
$q = row('SELECT * FROM utt_enquiries WHERE id = ?', [(int) get('id')]);
if (!$q) { http_response_code(404); exit('Not found'); }
$bus = isset(TRIP_MODES[$q['service']]) ? bus_for_enquiry((int) $q['id']) : null;
$m = trip_mode($bus);
if ($bus && is_post() && post('action') === 'bus') {
    csrf_check();
    $f = fn($k, $n = 120) => mb_substr(post($k), 0, $n);
    $data = ['offer_note' => mb_substr(post('offer_note'), 0, 1500), 'fare' => post('fare') === '' ? null : max(0, (int) post('fare')),
        'operator' => $f('operator'), 'coach' => $f('coach', 80), 'departs' => $f('departs', 60), 'arrives' => $f('arrives', 60),
        'board_point' => $f('board_point', 160), 'drop_point' => $f('drop_point', 160), 'seat_nos' => $f('seat_nos', 80), 'pnr' => $f('pnr', 60), 'updated_at' => now()];
    $send = post('send');
    try {
        if ($why = bus_admin_block($q, $bus, $send, $data['fare'], $data['pnr'])) throw new UnexpectedValueException($why);
        // A changed fare needs a fresh yes from the customer.
        if (!$bus['paid_at'] && (int) $data['fare'] !== (int) $bus['fare']) $data['confirmed_at'] = null;
        if ($file = bus_save_ticket('ticket_file')) {
            if ($bus['ticket_file'] !== '') @unlink(ROOT . '/storage/tickets/' . basename($bus['ticket_file']));
            $data['ticket_file'] = $file;
        }
        update('utt_bus', (int) $bus['id'], $data);
        $bus = bus_for_enquiry((int) $q['id']);
        if ($send === 'fare' || $send === 'booked') {
            $status = $send === 'fare' ? 'quoted' : 'booked';
            update('utt_enquiries', (int) $q['id'], ['status' => $status, 'quote_amount' => $data['fare'], 'booking_ref' => $data['pnr'] ?: $q['booking_ref'],
                'notes' => $q['notes'] . '[' . date('d M Y g:i A') . '] ' . ($send === 'fare' ? 'Fare sent: ' . money($data['fare']) : 'Ticket sent, PNR ' . $data['pnr']) . "\n", 'updated_at' => now()]);
            $q = row('SELECT * FROM utt_enquiries WHERE id = ?', [$q['id']]);
            bus_mail_customer($q, $bus, $send === 'fare' ? 'fare' : 'booked');
            $first = explode(' ', $q['name'])[0];
            $msg = $send === 'fare'
                ? "Hello $first, your {$m['word']} fare for {$bus['from_city']} → {$bus['to_city']} is " . money($data['fare']) . ". Confirm & pay here: " . bus_link($q, $bus) . "\nவணக்கம் $first, உங்கள் {$m['ta']} கட்டணம் " . money($data['fare']) . ". இங்கே உறுதி செய்யுங்கள்."
                : "Hello $first, your {$m['word']} ticket is confirmed! PNR {$data['pnr']}. e-Ticket: " . bus_link($q, $bus) . "\nவணக்கம் $first, உங்கள் {$m['ta']} டிக்கெட் உறுதி! PNR {$data['pnr']}.";
            $_SESSION['bus_wa'] = wa_link($q['phone'], $msg);
            flash(($send === 'fare' ? 'Fare sent' : 'Ticket sent') . ($q['email'] ? ' by email' : '') . '. Now tap “Send on WhatsApp” below.');
        } else flash('Saved.');
    } catch (UnexpectedValueException $ex) { flash($ex->getMessage(), 'err'); }
    redirect(url('admin/enquiry.php?id=' . $q['id']));
}
if (is_post()) {
    csrf_check();
    // "Booked" shows the customer a confirmed e-ticket, so it needs a ticket number.
    if ($bus && post('status') === 'booked' && $q['status'] !== 'booked' && $bus['pnr'] === '') {
        flash('To mark this booked, enter the PNR in the ticket box and use “Booked → send ticket”.', 'err');
        redirect(url('admin/enquiry.php?id=' . $q['id']));
    }
    $note = trim(post('add_note'));
    $notes = $q['notes'] . ($note !== '' ? '[' . date('d M Y g:i A') . '] ' . mb_substr($note, 0, 500) . "\n" : '');
    update('utt_enquiries', (int) $q['id'], [
        'status' => array_key_exists(post('status'), ENQ_STATUSES) ? post('status') : $q['status'],
        'quote_amount' => post('quote_amount') === '' ? null : max(0, (int) post('quote_amount')),
        'booking_ref' => mb_substr(post('booking_ref'), 0, 60), 'notes' => $notes, 'updated_at' => now(),
    ]);
    flash('Saved.');
    redirect(url('admin/enquiry.php?id=' . $q['id']));
}
$details = json_decode($q['details'], true) ?: [];
$first = explode(' ', $q['name'])[0];
$msgs = [
    'Acknowledge' => "Hello $first, thank you for contacting Unicorn Travel & Tourism. We received your enquiry {$q['ref']} ({$q['title']}). We'll share the best options shortly.",
    'Send quote' => "Hello $first, for your enquiry {$q['ref']} ({$q['title']}) the price is ₹" . ($q['quote_amount'] ? number_format((int) $q['quote_amount']) : '____') . ". Shall we confirm the booking?",
    'Booked' => "Hello $first, your booking for {$q['title']} is confirmed." . ($q['booking_ref'] ? " Reference / PNR: {$q['booking_ref']}." : '') . " Thank you for choosing Unicorn Travel & Tourism!",
];
if (on('unigo_show') && in_array($q['service'], ['flight', 'umrah'], true)) {
    $msgs['UniGo taxi'] = "Hello $first, need a taxi to the airport? Book your UniGo airport drop/pickup here — your flight reference {$q['ref']} is already filled in for your coupon: " . unigo_link($q);
}
if ($bus) $msgs['Booking page link'] = 'Hello ' . $first . ', track your ' . $m['word'] . ' booking ' . $q['ref'] . ' here: ' . bus_link($q, $bus);
$busWa = $_SESSION['bus_wa'] ?? null; unset($_SESSION['bus_wa']);
admin_head('Enquiry ' . $q['ref']);
?>
<p class="small"><a href="<?= e(url('admin/')) ?>">← All enquiries</a></p>
<h1><?= e($q['ref']) ?> · <?= e($q['title']) ?> <span class="badge b-<?= e($q['status']) ?>"><?= e(ENQ_STATUSES[$q['status']]) ?></span></h1>
<div class="grid2">
  <div>
    <div class="card"><h3>Customer</h3>
      <p><b><?= e($q['name']) ?></b> · <?= e(show_phone($q['phone'])) ?><?= $q['email'] ? ' · ' . e($q['email']) : '' ?></p>
      <div class="row-actions">
        <a class="btn navy sm" href="tel:+<?= e($q['phone']) ?>">📞 Call</a>
        <a class="btn green sm" target="_blank" rel="noopener" href="<?= e(wa_link($q['phone'])) ?>">WhatsApp</a>
        <?php if ($q['email']): ?><a class="btn ghost sm" href="mailto:<?= e($q['email']) ?>?subject=<?= rawurlencode('Your enquiry ' . $q['ref'] . ' — Unicorn Travel & Tourism') ?>">✉️ Email</a><?php endif; ?>
      </div></div>
    <div class="card"><h3>Request</h3>
      <dl class="kv">
        <dt>Service</dt><dd><?= e(ENQ_SERVICES[$q['service']] ?? $q['service']) ?></dd>
        <?php foreach ($details as $k => $v): ?><dt><?= e($k) ?></dt><dd><?= e($v) ?></dd><?php endforeach; ?>
        <dt>Message</dt><dd><?= nl2br(e($q['message'] ?: '—')) ?></dd>
        <dt>Received</dt><dd><?= e(date('d M Y, g:i A', strtotime($q['created_at']))) ?></dd>
        <dt>Email to team</dt><dd><?= e($q['email_status'] ?: '—') ?></dd>
      </dl></div>
    <div class="card"><h3>Quick WhatsApp messages</h3>
      <p class="small">Opens WhatsApp with the message ready to send.</p>
      <div class="row-actions"><?php foreach ($msgs as $label => $text): ?><a class="btn ghost sm" target="_blank" rel="noopener" href="<?= e(wa_link($q["phone"], $text)) ?>"><?= e($label) ?></a><?php endforeach; ?></div>
      <?php if (isset($msgs['UniGo taxi'])): ?>
        <p class="small" style="margin-top:10px">🚖 Once the flight is booked, give the customer a UniGo airport-taxi coupon:
          <a href="<?= e(rtrim(st('unigo_url'), '/') . '/admin/coupons.php?' . http_build_query(['phone' => substr($q['phone'], -10), 'utt' => $q['ref']])) ?>" target="_blank" rel="noopener">open UniGo admin → Coupons (pre-filled)</a>.</p>
      <?php endif; ?>
    </div>
  </div>
  <div>
  <?php if ($bus): $pax = json_decode($bus['passengers'], true) ?: []; ?>
  <form method="post" enctype="multipart/form-data" class="card" style="border:2px solid #f97316"><?= csrf_field() ?><input type="hidden" name="action" value="bus">
    <h3><?= $m['emoji'] ?> <?= $m['Word'] ?> ticket</h3>
    <?php if ($busWa): ?><p><a class="btn green" target="_blank" rel="noopener" href="<?= e($busWa) ?>">Send on WhatsApp</a></p><?php endif; ?>
    <p class="small"><b><?= e($bus['from_city']) ?> → <?= e($bus['to_city']) ?></b>, <?= e(date('D d M Y', strtotime($bus['travel_date']))) ?><?= $bus['return_date'] ? ' · return ' . e(date('d M', strtotime($bus['return_date']))) : '' ?>
      · <?= (int) $bus['seats'] ?> passenger(s) · <?= e(trip_choices($bus)) ?>
      <?php foreach (array_filter(['Pickup point' => $bus['boarding'], 'Dropping point' => $bus['dropping']]) as $k => $p): ?><br>📍 <?= $k ?>: <b><?= e($p) ?></b> <a href="<?= e(place_map_link($p)) ?>" target="_blank" rel="noopener">map ↗</a><?php endforeach; ?></p>
    <table style="width:100%;font-size:13px;margin-bottom:8px"><?php foreach ($pax as $i => $p): ?><tr><td><?= $i + 1 ?>.</td><td><b><?= e($p['name']) ?></b></td><td><?= (int) $p['age'] ?></td><td><?= e(BUS_GENDERS[$p['gender']] ?? '') ?></td></tr><?php endforeach; ?></table>
    <?php if ($bus['paid_at']): ?><p class="alert alert-ok">💰 Customer says paid — UTR <b><?= e($bus['utr']) ?></b> (<?= e(date('d M g:i A', strtotime($bus['paid_at']))) ?>). Check your bank/UPI app, then book.</p>
    <?php elseif ($bus['confirmed_at']): ?><p class="alert alert-ok">✅ Customer confirmed the fare (<?= e(date('d M g:i A', strtotime($bus['confirmed_at']))) ?>), payment pending.</p><?php endif; ?>
    <p class="small">1) Find the <?= $m['word'] ?> on <?= $m['portal'][1] ? 'the <a href="' . e($m['portal'][1]) . '" target="_blank" rel="noopener"><b>' . e($m['portal'][0]) . ' ↗</b></a>' : 'your ' . e($m['portal'][0]) ?>. 2) Send the fare. 3) After payment, book it there and send the ticket.
      Customer page: <a href="<?= e(bus_link($q, $bus)) ?>" target="_blank" rel="noopener">open ↗</a></p>
    <label><?= $m['Word'] ?> options / message to customer<textarea name="offer_note" rows="3" placeholder="<?= e(['bus' => 'e.g. SRS Travels, AC Sleeper 2+1, 9:30 PM from Koyambedu, lower berths 2 × ₹950', 'train' => 'e.g. 12007 Shatabdi, CC, 5:50 AM, available, 2 × ₹1,090', 'flight' => 'e.g. Air India Express IX 549, 8:15 PM, direct, 30 kg baggage, 2 × ₹14,500'][$m['word']]) ?>"><?= e($bus['offer_note'] ?? '') ?></textarea></label>
    <div class="grid2">
      <label>Total fare (₹, incl. your service fee)<input name="fare" type="number" min="0" value="<?= e($bus['fare'] ?? '') ?>"></label>
      <label><?= ['bus' => 'Operator', 'train' => 'Train no. & name', 'flight' => 'Airline & flight no.'][$m['word']] ?><input name="operator" value="<?= e($bus['operator']) ?>" placeholder="<?= ['bus' => 'e.g. SRS Travels', 'train' => 'e.g. 16102 Boat Mail', 'flight' => 'e.g. IndiGo 6E 1201'][$m['word']] ?>"></label>
      <label><?= $m['word'] === 'bus' ? 'Coach' : 'Class' ?><input name="coach" value="<?= e($bus['coach']) ?>" placeholder="<?= ['bus' => 'e.g. AC Sleeper 2+1', 'train' => 'e.g. 3A', 'flight' => 'e.g. Economy'][$m['word']] ?>"></label>
      <label><?= $m['word'] === 'train' ? 'Coach & berth numbers' : 'Seat numbers' ?><input name="seat_nos" value="<?= e($bus['seat_nos']) ?>" placeholder="e.g. L3, L4"></label>
      <label>Departure<input name="departs" value="<?= e($bus['departs']) ?>" placeholder="e.g. 21 Dec, 9:30 PM"></label>
      <label>Arrival<input name="arrives" value="<?= e($bus['arrives']) ?>" placeholder="e.g. 22 Dec, 5:15 AM"></label>
      <label><?= e($m['point']) ?> &amp; time<input name="board_point" value="<?= e($bus['board_point']) ?>"></label>
      <label><?= $m['word'] === 'bus' ? 'Dropping point' : 'Arrival place' ?><input name="drop_point" value="<?= e($bus['drop_point']) ?>"></label>
      <label>PNR / ticket no.<input name="pnr" value="<?= e($bus['pnr']) ?>"></label>
      <label>Original ticket (PDF/image, optional)<input type="file" name="ticket_file" accept="application/pdf,image/*"><?= $bus['ticket_file'] ? '<span class="small">✔ file attached</span>' : '' ?></label>
    </div>
    <div class="row-actions">
      <button class="btn ghost" name="send" value="">Save</button>
      <button class="btn navy" name="send" value="fare" onclick="return confirm('Send this fare to the customer?')">Send fare</button>
      <button class="btn green" name="send" value="booked" onclick="return confirm('Mark booked and send the e-ticket?')">Booked → send ticket</button>
    </div>
  </form>
  <?php endif; ?>
  <form method="post" class="card"><?= csrf_field() ?>
    <h3>Follow-up</h3>
    <label>Status<select name="status"><?php foreach (ENQ_STATUSES as $k => $l) echo '<option value="' . $k . '"' . ($k === $q['status'] ? ' selected' : '') . '>' . e($l) . '</option>'; ?></select></label>
    <div class="grid2">
      <label>Quoted price (₹)<input name="quote_amount" type="number" min="0" value="<?= e($q['quote_amount'] ?? '') ?>"></label>
      <label>Booking ref / PNR<input name="booking_ref" value="<?= e($q['booking_ref']) ?>"></label>
    </div>
    <label>Add a note<textarea name="add_note" rows="3" placeholder="e.g. Called, wants morning flight, sent 3 options"></textarea></label>
    <button class="btn">Save</button>
    <?php if ($q['notes']): ?><h3 style="margin-top:16px">Notes</h3><pre class="small" style="white-space:pre-wrap;font-family:inherit"><?= e($q['notes']) ?></pre><?php endif; ?>
  </form>
  </div>
</div>
<?php admin_foot();
