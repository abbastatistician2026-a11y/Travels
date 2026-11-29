<?php
require __DIR__ . '/inc/bootstrap.php';
$b = booking_by_ref(get('ref'), get('t'));
if (!$b) { http_response_code(404); exit('Link not valid.'); }
$done = (bool) val('SELECT 1 FROM feedback WHERE booking_id = ?', [$b['id']]);
$p = pilot_of($b);
$err = '';

if (is_post() && !$done) {
    csrf_check();
    $r = fn($k) => max(0, min(5, (int) post($k)));
    $pr = $r('pilot_rating'); $cr = $r('car_rating'); $sr = $r('service_rating');
    $complaint = array_key_exists(post('complaint'), COMPLAINTS) ? post('complaint') : 'other';
    if (!$pr || !$cr || !$sr) {
        $err = 'Please give a star rating for all three.';
    } elseif ($b['status'] !== 'completed') {
        $err = 'You can rate the ride after it is completed.';
    } else {
        insert('feedback', [
            'booking_id' => $b['id'], 'pilot_id' => $b['pilot_id'], 'pilot_rating' => $pr, 'car_rating' => $cr,
            'service_rating' => $sr, 'complaint' => $complaint, 'comment' => mb_substr(post('comment'), 0, 1000), 'created_at' => now(),
        ]);
        $bad = $complaint !== '' || min($pr, $cr, $sr) <= 2;
        owner_email($b, $bad ? '⚠️ Complaint / low rating' : 'New feedback',
            "Pilot $pr★, Car $cr★, UniGo $sr★. Complaint: " . COMPLAINTS[$complaint] . '. Comment: ' . post('comment'));
        if ($bad) notify_whatsapp((int) $b['id'], (string) cfg('owner.phone'), 'owner', "Complaint/low rating on {$b['ref']}: Pilot $pr★ Car $cr★ UniGo $sr★. " . COMPLAINTS[$complaint] . '. ' . admin_link($b), $b['ref']);
        $done = true;
    }
}

function stars(string $name): string {
    $h = '<div class="stars-input" role="radiogroup">';
    for ($i = 5; $i >= 1; $i--) $h .= '<input type="radio" id="' . $name . $i . '" name="' . $name . '" value="' . $i . '"><label for="' . $name . $i . '" title="' . $i . '">★</label>';
    return $h . '</div>';
}
page_head('Rate your ride', ['noindex' => true]);
?>
<section class="page-top"><div class="container"><h1 data-i18n="fb.title">How was your ride?</h1><p><?= e($b['ref']) ?> · <?= e(trip_line($b)) ?></p></div></section>
<div class="container narrow" style="padding-bottom:60px">
<?php if ($done): ?>
  <div class="panel center">
    <div style="font-size:3rem">🙏</div>
    <h2 data-i18n="fb.thanks">Thank you for your feedback!</h2>
    <p data-i18n="fb.thanksD">It helps us keep UniGo safe and comfortable for everyone.</p>
    <?php if ($b['reward_coupon'] && ($rc = row('SELECT * FROM coupons WHERE code = ?', [$b['reward_coupon']]))): ?>
      <div class="coupon-card"><span data-i18n="bv.gift">Your gift for the next ride</span><strong><?= e($rc['code']) ?></strong><small><?= e(coupon_describe($rc)) ?></small>
        <a class="btn btn-navy btn-sm" href="<?= e(url('book.php?coupon=' . $rc['code'])) ?>" data-i18n="bv.useNow">Book with this code</a></div>
    <?php endif; ?>
  </div>
<?php else: ?>
  <form method="post" class="panel">
    <?= csrf_field() ?>
    <?php if ($err): ?><div class="alert alert-err"><?= e($err) ?></div><?php endif; ?>
    <div class="rate-row"><div><strong data-i18n="fb.pilot">Your Pilot</strong><?php if ($p): ?><div class="small"><?= e($p['name']) ?></div><?php endif; ?></div><?= stars('pilot_rating') ?></div>
    <div class="rate-row"><div><strong data-i18n="fb.car">The car</strong><?php if ($p): ?><div class="small"><?= e($p['vehicle_type'] . ' ' . $p['vehicle_no']) ?></div><?php endif; ?></div><?= stars('car_rating') ?></div>
    <div class="rate-row"><div><strong data-i18n="fb.service">UniGo service overall</strong><div class="small" data-i18n="fb.serviceD">Booking, calls, payment</div></div><?= stars('service_rating') ?></div>
    <div class="field" style="margin-top:18px"><label data-i18n="fb.complaint">Any complaint?</label>
      <select name="complaint"><?php foreach (COMPLAINTS as $k => $l) echo '<option value="' . e($k) . '" data-i18n="cp.' . e($k ?: 'none') . '">' . e($l) . '</option>'; ?></select></div>
    <div class="field"><label data-i18n="fb.comment">Tell us more (optional)</label><textarea name="comment" rows="4" maxlength="1000"></textarea></div>
    <button class="btn btn-gold btn-block btn-lg" data-i18n="fb.submit">Submit feedback</button>
  </form>
<?php endif; ?>
</div>
<?php page_foot();
