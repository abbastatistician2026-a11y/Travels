<?php
require dirname(__DIR__) . '/inc/bootstrap.php';
admin_require();
$q = row('SELECT * FROM utt_enquiries WHERE id = ?', [(int) get('id')]);
if (!$q) { http_response_code(404); exit('Not found'); }
if (is_post()) {
    csrf_check();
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
      <div class="row-actions"><?php foreach ($msgs as $label => $m): ?><a class="btn ghost sm" target="_blank" rel="noopener" href="<?= e(wa_link($q['phone'], $m)) ?>"><?= e($label) ?></a><?php endforeach; ?></div>
      <?php if (isset($msgs['UniGo taxi'])): ?>
        <p class="small" style="margin-top:10px">🚖 Once the flight is booked, give the customer a UniGo airport-taxi coupon:
          <a href="<?= e(rtrim(st('unigo_url'), '/') . '/admin/coupons.php?' . http_build_query(['phone' => substr($q['phone'], -10), 'utt' => $q['ref']])) ?>" target="_blank" rel="noopener">open UniGo admin → Coupons (pre-filled)</a>.</p>
      <?php endif; ?>
    </div>
  </div>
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
<?php admin_foot();
