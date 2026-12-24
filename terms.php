<?php
require __DIR__ . '/inc/bootstrap.php';
page_head('Terms & Conditions');
$cancel = CANCEL_TIERS;   // the same refund table the bookings use (inc/market.php)
$adv = adv_offer_text();
?>
<section class="page-top"><div class="container"><h1>Terms &amp; Conditions</h1>
  <p class="light">Simple rules so every trip is safe and fair — for passengers and Pilots.</p></div></section>
<div class="container narrow" style="padding-bottom:60px"><div class="panel policy-list-wrap terms">
  <p class="small">Last updated: <?= date('d M Y', filemtime(__FILE__)) ?>. By booking on UniGo (website, app, phone or WhatsApp) you agree to these terms.</p>

  <nav class="toc small"><a href="#t1">1. About UniGo</a> · <a href="#t2">2. Booking</a> · <a href="#t3">3. Fares</a> · <a href="#t4">4. Payment</a> · <a href="#t5">5. Cancellation</a> · <a href="#t6">6. Pickup &amp; waiting</a> · <a href="#rules">7. Passenger rules</a> · <a href="#t8">8. Luggage</a> · <a href="#t9">9. Pilots</a> · <a href="#t10">10. Liability</a> · <a href="#t11">11. Offers</a> · <a href="#t12">12. Privacy</a> · <a href="#t13">13. Complaints</a></nav>

  <h3 id="t1">1. About UniGo</h3>
  <ol class="policy-list">
    <li>UniGo is a booking service run by Unicorn Travel &amp; Tourism (“UniGo”, “we”, “us”). We connect passengers with verified drivers (“Pilots”) who drive their own cars.</li>
    <li>We check each Pilot's driving licence, vehicle papers and identity before they can take trips. The Pilot is responsible for driving the car safely and lawfully.</li>
  </ol>

  <h3 id="t2">2. Booking &amp; confirmation</h3>
  <ol class="policy-list">
    <li>A booking is a <b>request</b> until we confirm it. We call you, assign a Pilot and send the Pilot's name and car number by WhatsApp / SMS / email.<?= show_pilot_phone() ? " The Pilot's phone number is shared too." : ' To reach your Pilot, call UniGo on ' . e(show_phone(support_phone())) . ' — we connect you.' ?></li>
    <li>Online-payment trips are confirmed once the payment is received. Cash trips are confirmed once a Pilot is assigned and the fare is agreed.</li>
    <li>Before booking you must confirm your email with the one-time code we email you. Your e-ticket and trip updates are sent there.</li>
    <li>Please give a correct name, mobile number and pickup point. We are not responsible for a missed trip caused by wrong details or an unreachable phone.</li>
    <li><b>Share</b> trips carry other passengers going the same way; the route may include their pickup and drop points. <b>Full cab</b> trips are only for your group, up to the seats of the car chosen (Sedan: up to 4 passengers, SUV: up to 7).</li>
    <li><b>Joining a Pilot's ride on the way:</b> you can book a part of a Pilot's ride (for example, a town between its start and end). The price is worked out per km in the same proportion as the full ride's price and is <b>confirmed only after the Pilot accepts it</b> (the Pilot may adjust it). If the Pilot cannot pick you up, the booking is cancelled at no charge.</li>
    <li>The e-ticket (PDF) sent on confirmation is your proof of booking. Please show it to the Pilot if asked.</li>
  </ol>

  <h3 id="t3">3. Fares</h3>
  <ol class="policy-list">
    <li>Fixed fares are shown for routes we have priced. For other routes the website shows an <b>estimate</b> from the distance; the final fare is told to you by phone / message before the trip is confirmed. You may accept or cancel without charge at that point.</li>
    <li>Fares include the car, fuel and the Pilot's charges. Unless the fare says otherwise, <b>toll, parking, state-entry / permit charges and hill-station charges</b> on full-cab and package trips are paid by the passenger, as actuals.</li>
    <li>Full-cab return trips include the free waiting time shown with the fare; extra waiting is charged per hour as shown. Changes to the route, extra stops or extra distance asked for during the trip are charged extra and agreed with the Pilot.</li>
    <li>An extra amount you add to get confirmed faster, or a price you offer, becomes part of the fare once confirmed.</li>
    <li>Launch-offer prices and discounts are for a limited period and can change for new bookings at any time; confirmed bookings keep their price.</li>
  </ol>

  <h3 id="t4">4. Payment</h3>
  <ol class="policy-list">
    <?php if (pay_mode() === 'both'): ?>
    <li>You can choose to <b>pay online in advance</b> (UPI / card / netbanking) or <b>pay cash to the Pilot</b>.<?= $adv ? ' Paying online in advance gets an offer of ' . e($adv) . '.' : '' ?> You can switch before your trip is confirmed.</li>
    <li>For cash trips, please pay the exact fare shown on your booking / e-ticket to the Pilot during the trip and ask for any change before you travel. Do not pay more than the fare shown — report any extra demand to us.</li>
    <?php else: ?>
    <li>Payment is <b>online only</b> (UPI / card / netbanking), after your Pilot is assigned. Do not pay the Pilot in cash unless UniGo tells you to.</li>
    <?php endif; ?>
    <li>Online payments go through a secure payment gateway / UPI. UniGo never asks for your card PIN, UPI PIN or OTP.</li>
    <li>If a payment fails but money is deducted, it is normally reversed by your bank in 5–7 working days. Send us the transaction ID if it is not.</li>
  </ol>

  <h3 id="t5">5. Cancellation &amp; refund</h3>
  <ol class="policy-list">
    <li>You can cancel from your booking page. Refund for paid bookings depends on the time left before pickup:
      <ul><?php foreach ($cancel as [$h, $p]): ?><li><?= $h ? (int) $h . '+ hours before pickup' : 'Later than that, or no-show' ?>: <b><?= (int) $p ?>% refund</b></li><?php endforeach; ?></ul></li>
    <li>If <b>UniGo or the Pilot cancels</b>, or we cannot find a Pilot, you get a <b>100% refund</b>, or we offer another car at no extra cost.</li>
    <li>If the Pilot arrives more than 60 minutes after the confirmed pickup time (outside road or weather problems), you may cancel with a full refund.</li>
    <li>Refunds go back to the same payment method in 5–7 working days. Cash trips cancelled before the trip have nothing to refund.</li>
    <li>No-show: the Pilot waits <b>at most 10 minutes</b> after reaching your pickup point. If you are not there by then, the Pilot may leave and the trip is treated as a no-show (no refund).</li>
    <li>Full details: <a href="<?= e(url('policy.php')) ?>">cancellation policy</a>.</li>
  </ol>

  <h3 id="t6">6. Pickup time &amp; waiting</h3>
  <ol class="policy-list">
    <li><b>UniGo is a share taxi.</b> Pickup and drop times may vary from the scheduled time because of other passengers, route and traffic — <b>mostly earlier</b> than planned. Always plan early and be ready ahead of the pickup time; this helps both passengers and Pilots. Your Pilot will call before pickup.</li>
    <li><b>The Pilot does not have to wait more than 10 minutes</b> once they reach the pickup point, so other passengers are not delayed.</li>
    <li>For airport drops, choose a pickup time that reaches the airport at least 2 hours before departure (3 hours for international). We are not responsible for a missed flight caused by a late pickup time chosen by the passenger, traffic, weather or road closures — but we will do our best to help.</li>
    <li>For airport pickups, give your flight details; the Pilot tracks the arrival time and waits at arrivals.</li>
  </ol>

  <h3 id="rules">7. Passenger rules</h3>
  <ol class="policy-list">
    <li><b>No alcohol, drugs or smoking</b> in the car. Passengers who are drunk or carry / use drugs will not be allowed to travel.</li>
    <li><b>No violence, abuse or unsafe behaviour</b> towards the Pilot or other passengers. No illegal, dangerous or bad-smelling goods.</li>
    <li>In these cases the Pilot can stop the trip and ask the passenger to get down. <b>No refund</b> is given.</li>
    <li>Wear seat belts. Children must travel with an adult. Pets only with the Pilot's agreement.</li>
    <li>Damage to the car caused by a passenger (for example vomiting, burns, torn seats) must be paid for by that passenger.</li>
    <li>Please treat the car, the Pilot and fellow passengers with respect.</li>
  </ol>

  <h3 id="t8">8. Luggage &amp; lost items</h3>
  <ol class="policy-list">
    <li>Share trips: one suitcase and one small bag per seat. Extra or large luggage must be told when booking and may cost extra.</li>
    <li>Luggage is carried at the passenger's own risk. Please keep money, jewellery, documents and electronics with you.</li>
    <li>Items left in the car: tell us within 24 hours. We will help you contact the Pilot, but cannot guarantee recovery.</li>
  </ol>

  <h3 id="t9">9. Pilots</h3>
  <ol class="policy-list">
    <li>Pilots must drive safely, follow traffic rules, keep the car clean, and not drink or use the phone while driving.</li>
    <li>Pilots must not ask for more than the fare shown on the booking. Report any extra demand to us — we will act on it.</li>
    <li>The car photo shown on the website may be a sample for that car type unless it says it is the Pilot's own car.</li>
  </ol>

  <h3 id="t10">10. Delays &amp; liability</h3>
  <ol class="policy-list">
    <li>We are not responsible for delays or changes caused by traffic, weather, road closures, strikes, breakdowns, accidents, government orders or other events outside our control. If a car breaks down we will try to arrange another car.</li>
    <li>Our total liability for any booking is limited to the fare paid for that booking. We are not liable for indirect losses (for example a missed flight, train, exam or appointment).</li>
    <li>Cars carry the insurance required by law. Claims for injury or damage during the trip are handled under that insurance and the law.</li>
  </ol>

  <h3 id="t11">11. Coupons &amp; offers</h3>
  <ol class="policy-list">
    <li>Coupons are single-use unless stated, have an expiry date, cannot be exchanged for cash and cannot be combined unless stated.</li>
    <li>We may cancel offers, coupons or bookings that are misused (fake numbers, repeated cancellations, abuse).</li>
  </ol>

  <h3 id="t12">12. Your data</h3>
  <ol class="policy-list">
    <li>We use your name, phone, email and pickup / drop points only to run your booking, keep you safe and (if you agree) send offers. The Pilot gets only what is needed for the trip. See our <a href="<?= e(url('privacy.php')) ?>">privacy policy</a>.</li>
    <li>Live location is shared only during a confirmed trip, and the tracking link works only for that trip.</li>
  </ol>

  <h3 id="t13">13. Complaints &amp; disputes</h3>
  <ol class="policy-list">
    <li>Tell us about any problem within 7 days: rate the trip on your booking page, call <?= e(show_phone((string) cfg('owner.phone'))) ?> or email <?= e((string) cfg('mail.from_email')) ?>. We reply within 2 working days.</li>
    <li>For an emergency during a trip use the 🆘 SOS button on the booking / tracking page or call 112.</li>
    <li>We may update these terms. The version on this page when you book applies to that booking. Disputes are subject to the courts of Tamil Nadu, India.</li>
  </ol>
</div></div>
<?php page_foot();
