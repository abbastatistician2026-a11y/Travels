<?php
require __DIR__ . '/inc/bootstrap.php';
page_head('Cancellation & refund policy');
?>
<section class="page-top"><div class="container"><h1 data-i18n="po.title">Cancellation & refund policy</h1></div></section>
<div class="container narrow" style="padding-bottom:60px">
  <div class="panel">
    <table class="policy-table">
      <tr><th data-i18n="po.when">When you cancel</th><th data-i18n="po.refund">Refund</th></tr>
      <tr><td data-i18n="po.r0">Before a Pilot accepts, or within <?= FREE_CANCEL_MINUTES ?> minutes of booking</td><td><strong data-i18n="po.free">Free</strong></td></tr>
      <tr><td data-i18n="po.r1">24 hours or more before pickup</td><td><strong>100%</strong></td></tr>
      <tr><td data-i18n="po.r2">6 – 24 hours before pickup</td><td><strong>75%</strong></td></tr>
      <tr><td data-i18n="po.r3">2 – 6 hours before pickup</td><td><strong>50%</strong></td></tr>
      <tr><td data-i18n="po.r4">Less than 2 hours before pickup, or no-show</td><td><strong>0%</strong></td></tr>
    </table>
    <ul class="policy-list">
      <?php foreach (cancel_policy_lines() as $i => [$en]): ?><li data-i18n="po.n<?= $i + 1 ?>"><?= e($en) ?></li><?php endforeach; ?>
      <li data-i18n="po.p1">You can cancel any time from your booking page (link sent on WhatsApp/email) or from “My bookings”.</li>
      <li data-i18n="po.p3">Refunds go back to the same payment method within 5–7 working days.</li>
      <li data-i18n="po.p5">Coupon codes used on a cancelled booking are returned to you.</li>
    </ul>
    <p class="small" data-i18n="po.why">Why a fee? When you cancel late, the Pilot has already kept seats or turned other passengers away. Like other travel apps, the fee goes up as pickup gets closer.</p>
  </div>
  <div class="panel"><h3 data-i18n="po.pilotT">If your Pilot cannot come</h3>
    <p data-i18n="po.pilotD">A Pilot cannot cancel an accepted trip on their own — they must ask UniGo. If we approve, your trip goes straight back to all our Pilots and you keep your booking and payment. If no Pilot can take it, you get a 100% refund.</p></div>
</div>
<?php page_foot();
