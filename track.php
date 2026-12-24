<?php
/* Public, read-only live tracking (link sent to the passenger; safe to share with family). Shows no phone numbers or addresses. */
require __DIR__ . '/inc/bootstrap.php';
$b = booking_by_track(get('ref'), get('k'));
$live = $b && $b['status'] === 'paid' && $b['pilot_id'];
page_head('Live tracking', ['noindex' => true]);
?>
<section class="page-top"><div class="container"><h1 data-i18n="tr.title">🚖 Live tracking</h1></div></section>
<div class="container narrow" style="padding-bottom:60px">
<?php if (!$b): ?>
  <div class="panel center"><p data-i18n="tr.badLink">This tracking link is not valid. Please open the link from your WhatsApp / email again.</p></div>
<?php elseif (!$live): ?>
  <div class="panel center"><p data-i18n="tr.ended">Live tracking is available only during a confirmed trip.</p><p class="small">Booking <?= e($b['ref']) ?> · <?= e(ucfirst($b['status'])) ?></p></div>
<?php else: $p = pilot_of($b); ?>
  <div class="panel">
    <p><strong><?= e($b['ref']) ?></strong> · <?= e(trip_line($b)) ?></p>
    <div class="track-who">
      <?php if (!empty($p['photo'])): ?><img class="avatar avatar-img" src="<?= e(photo_url($p['photo'])) ?>" alt="Pilot"><?php endif; ?>
      <p class="small"><span data-i18n="tr.pilot">Pilot</span>: <?= e($p['name'] ?: 'UniGo Pilot') ?><?= $p['vehicle_no'] ? ' · ' . e(trim($p['vehicle_model'] . ' ' . $p['vehicle_color'])) . ' <strong>' . e($p['vehicle_no']) . '</strong>' : '' ?></p>
      <?php if (!empty($p['car_photo'])): ?><img class="track-car" src="<?= e(photo_url($p['car_photo'])) ?>" alt="Car"><?php endif; ?>
    </div>
    <div class="mini-map tall" data-map-points="[]" data-track-url="<?= e(url('api/track.php?ref=' . $b['ref'] . '&k=' . track_key($b))) ?>"></div>
    <p class="small track-info" data-live="Pilot location updated {t} ago." data-waiting="The Pilot's live location appears here when they start the trip and share it.">…</p>
    <?= sos_bar() ?>
  </div>
<?php endif; ?>
</div>
<?php map_assets(); page_foot();
