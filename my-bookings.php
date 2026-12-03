<?php
require __DIR__ . '/inc/bootstrap.php';
require_role('customer');
$me = current_customer();
$list = rows('SELECT * FROM bookings WHERE customer_id = ? ORDER BY travel_date DESC, id DESC LIMIT 100', [$me['id']]);
$coupons = rows("SELECT * FROM coupons WHERE phone = ? AND active = 1 AND (uses_left IS NULL OR uses_left > 0) AND (expires_at IS NULL OR expires_at > ?) ORDER BY id DESC", [$me['phone'], now()]);
page_head('My bookings', ['noindex' => true]);
?>
<section class="page-top"><div class="container">
  <p class="small light"><?= e(show_phone($me['phone'])) ?> · <a href="<?= e(url('account.php')) ?>" data-i18n="ac.title">My account</a> · <a href="<?= e(url('logout.php')) ?>" data-i18n="db.logout">Log out</a></p>
  <h1 data-i18n="mb.title">My bookings</h1>
</div></section>
<div class="container narrow" style="padding-bottom:60px">
  <?php if ($coupons): ?>
    <div class="panel"><h3 data-i18n="mb.coupons">Your coupons</h3>
      <div class="coupon-list"><?php foreach ($coupons as $cp): ?>
        <a class="coupon-card sm" href="<?= e(url('book.php?coupon=' . $cp['code'])) ?>"><strong><?= e($cp['code']) ?></strong><small><?= e(coupon_describe($cp)) ?><?= $cp['expires_at'] ? ' · till ' . e(date('d M', strtotime($cp['expires_at']))) : '' ?></small></a>
      <?php endforeach; ?></div></div>
  <?php endif; ?>
  <div class="panel">
    <?php if (!$list): ?>
      <p data-i18n="mb.none">No bookings yet.</p><a class="btn btn-gold" href="<?= e(url('book.php')) ?>" data-i18n="btn.book">Book now</a>
    <?php endif; ?>
    <?php foreach ($list as $b): ?>
      <a class="trip" href="<?= e(booking_link($b)) ?>">
        <div><strong><?= e($b['from_place']) ?> → <?= e($b['to_place']) ?></strong>
          <div class="small"><?= e($b['ref']) ?> · <?= e(date('d M Y', strtotime($b['travel_date']))) ?> <?= e(date('g:i A', strtotime($b['travel_time']))) ?> · <?= money($b['total_amount']) ?></div></div>
        <?= status_badge($b['status']) ?>
      </a>
    <?php endforeach; ?>
  </div>
</div>
<?php page_foot();
