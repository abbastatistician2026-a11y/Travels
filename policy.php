<?php
require __DIR__ . '/inc/bootstrap.php';
page_head('Cancellation & refund policy');
?>
<section class="page-top"><div class="container"><h1 data-i18n="po.title">Cancellation & refund policy</h1></div></section>
<div class="container narrow" style="padding-bottom:60px">
  <div class="panel">
    <table class="policy-table">
      <tr><th data-i18n="po.when">When you cancel</th><th data-i18n="po.refund">Refund</th></tr>
      <?php foreach (cfg('cancellation') as $i => [$h, $pct]):
          $next = cfg('cancellation')[$i - 1][0] ?? null;
          $label = $h === 0 ? "Less than {$next} hours before pickup, or no-show" : ($next ? "$h–$next hours before pickup" : "$h hours (" . ($h / 24) . " days) or more before pickup"); ?>
        <tr><td><?= e($label) ?></td><td><strong><?= (int) $pct ?>%</strong></td></tr>
      <?php endforeach; ?>
    </table>
    <ul class="policy-list">
      <li data-i18n="po.p1">You can cancel any time from your booking page (link sent on WhatsApp/email) or from “My bookings”.</li>
      <li data-i18n="po.p2">If you have not paid yet, cancelling is free.</li>
      <li data-i18n="po.p3">Refunds go back to the same payment method within 5–7 working days.</li>
      <li data-i18n="po.p4">If UniGo cancels your trip (for example, no Pilot available), you always get a 100% refund.</li>
      <li data-i18n="po.p5">Coupon codes used on a cancelled booking are returned to you.</li>
    </ul>
  </div>
</div>
<?php page_foot();
