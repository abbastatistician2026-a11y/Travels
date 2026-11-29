<?php
require __DIR__ . '/inc/bootstrap.php';
page_head('Privacy policy');
?>
<section class="page-top"><div class="container"><h1>Privacy policy</h1></div></section>
<div class="container narrow" style="padding-bottom:60px"><div class="panel">
  <p class="small">Last updated: <?= date('d M Y', filemtime(__FILE__)) ?>.</p>
  <ul class="policy-list">
    <li><b>What we collect:</b> your name, mobile number, optional email, pickup address, trip and flight details, payment reference and your feedback. For Pilots: licence and vehicle details.</li>
    <li><b>Why:</b> to confirm and run your trip, share the necessary details between you and your Pilot, send booking updates (WhatsApp/email), process payments and refunds, and improve our service.</li>
    <li><b>Sharing:</b> your name, number and pickup address are shared only with the Pilot assigned to your trip. Payments are processed by Razorpay/your UPI app — we never see or store card numbers or UPI PINs. We do not sell your data.</li>
    <li><b>Storage &amp; security:</b> data is stored on our secured server with HTTPS. Access is limited to UniGo staff.</li>
    <li><b>Your choices:</b> ask us to correct or delete your data at <?= e(cfg('mail.from_email')) ?>. Booking records needed for accounts/tax may be kept as required by law.</li>
  </ul>
</div></div>
<?php page_foot();
