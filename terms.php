<?php
require __DIR__ . '/inc/bootstrap.php';
page_head('Terms & Conditions');
?>
<section class="page-top"><div class="container"><h1>Terms &amp; Conditions</h1></div></section>
<div class="container narrow" style="padding-bottom:60px"><div class="panel policy-list-wrap">
  <p class="small">Last updated: <?= date('d M Y', filemtime(__FILE__)) ?>. Please have these terms reviewed for your business before launch.</p>
  <ol class="policy-list">
    <li>UniGo is a taxi-booking service operated by Unicorn Travel &amp; Tourism (“UniGo”, “we”). Trips are driven by independent, verified drivers (“Pilots”).</li>
    <li>A booking request is not confirmed until UniGo calls you, a Pilot is assigned and the payment is received. Fares calculated from the map (minimum fare + per-km charge) are estimates and may vary; we confirm the final fare when we call you.</li>
    <li>Shared-seat trips may carry other passengers on the same route. Pickup times are approximate and can vary by about ±1 hour; please be ready at the pickup point.</li>
    <li>Prices offered by customers (“Offer my price”) or extra amounts added for faster confirmation are voluntary and become part of the fare once confirmed.</li>
    <li>Cancellations and refunds follow our <a href="<?= e(url('policy.php')) ?>">cancellation policy</a>.</li>
    <li id="rules"><strong>Passenger rules.</strong> No alcohol, drugs or smoking in the car; passengers who are drunk or carry/use drugs will not be allowed to travel. Violent, abusive or unsafe behaviour towards the Pilot or other passengers is not allowed. In these cases the Pilot has full rights to stop the trip and de-board the passenger, and no refund is given. Illegal or dangerous goods are not allowed.</li>
    <li>Luggage is carried at the passenger's risk within reasonable limits of the vehicle.</li>
    <li>Coupons are single-use unless stated, cannot be exchanged for cash and may be withdrawn if misused.</li>
    <li>Contact: <?= e(cfg('mail.from_email')) ?> · <?= e(show_phone((string) cfg('owner.phone'))) ?>. Disputes are subject to the courts of Cuddalore district, Tamil Nadu.</li>
  </ol>
</div></div>
<?php page_foot();
