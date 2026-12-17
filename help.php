<?php
require __DIR__ . '/inc/bootstrap.php';
page_head('Help for passengers', ['desc' => 'How to book a UniGo ride, track your Pilot, cancel, and use your account.']);
?>
<section class="page-top"><div class="container"><h1 data-i18n="hp.title">Help for passengers</h1>
  <p class="lead" data-i18n="hp.lead">Everything you need to book and travel with UniGo — in simple steps.</p></div></section>
<div class="container narrow help" style="padding-bottom:60px">

  <div class="panel">
    <h2 data-i18n="hp.book">🚕 How to book a ride</h2>
    <ol>
      <li data-i18n="hp.b1">Open <b>Book now</b> and choose <b>Share</b>, <b>Full cab</b> or <b>Package</b>. For airport trips choose Share → Drop to airport / Pickup from airport.</li>
      <li data-i18n="hp.b2">Type your town or area — a list with PIN codes appears as you type. Pick yours, then choose the date and time.</li>
      <li data-i18n="hp.b3">Enter your name and mobile number. Tap <b>Send code</b> next to your email and type the 6-digit code we email you (check Spam too).</li>
      <li data-i18n="hp.b4b">Tick the terms and tap <b>Send booking request</b>. Your request goes to all our Pilots at once — the first Pilot who accepts gets your trip, and you get a message straight away.</li>
      <li data-i18n="hp.b5">Want a better price? Name your own price. Pilots can accept it or send theirs; you can accept or offer more.</li>
    </ol>
    <p class="small" data-i18n="hp.bNote">You don't need an account to book. Your booking link is sent to your email and WhatsApp.</p>
    <?= fair_price_box() ?>
    <p><a class="btn btn-gold btn-sm" href="<?= e(url('book.php')) ?>" data-i18n="hp.bookBtn">Book a ride →</a></p>
  </div>

  <div class="panel">
    <h2 data-i18n="hp.payT">💵 How payment works</h2>
    <ul>
      <li data-i18n="hp.pay1"><b>Cash to Pilot:</b> the trip is confirmed the moment a Pilot accepts. You get the e-ticket and pay the Pilot in cash after the ride.</li>
      <li data-i18n="hp.pay2"><b>Pay online in advance (with discount):</b> when a Pilot accepts, pay online (UPI / card). The trip confirms itself as soon as the payment goes through.</li>
    </ul>
  </div>

  <div class="panel">
    <h2 data-i18n="hp.after">📍 After booking</h2>
    <ul>
      <li data-i18n="hp.a1b">Your booking page shows the status: Booked → Pilot accepted → Confirmed → Completed.</li>
      <li data-i18n="hp.a2">Once a Pilot is assigned you get the Pilot's name, phone number, car number and photo (if available), and your e-ticket (PDF) by email.</li>
      <li data-i18n="hp.a3">When the trip starts you get a live-tracking link. Tap <b>Share live tracking with family</b> so your family can follow the car.</li>
      <li data-i18n="hp.a4">In an emergency, use the 🆘 SOS button on the booking or tracking page, or call 112.</li>
    </ul>
  </div>

  <div class="panel">
    <h2 data-i18n="hp.cancel">↩️ Change or cancel</h2>
    <ul>
      <li data-i18n="hp.c1">To cancel, open your booking page and tap <b>Cancel this booking</b>.</li>
      <li data-i18n="hp.c2">To change the date, time or pickup point, call or WhatsApp us with your booking code (for example UG-AB12CD).</li>
    </ul>
    <p class="small"><a href="<?= e(url('policy.php')) ?>" data-i18n="hp.policy">Read the cancellation policy</a> · <a href="<?= e(url('terms.php')) ?>" data-i18n="hp.terms">Terms &amp; passenger rules</a></p>
  </div>

  <div class="panel">
    <h2 data-i18n="hp.acct">👤 Your account (optional)</h2>
    <ul>
      <li data-i18n="hp.ac1">Create an account to see all your trips in one place: open <b>Create account</b>, enter your name, mobile, email and a password.</li>
      <li data-i18n="hp.ac2">Log in with your mobile number, email or username and password.</li>
      <li data-i18n="hp.ac3">Forgot your password? Choose “log in with a one-time code” — we email you a 6-digit code.</li>
    </ul>
    <p class="small"><a href="<?= e(url('register.php')) ?>" data-i18n="hp.reg">Create account</a> · <a href="<?= e(url('login.php')) ?>" data-i18n="hp.login">Log in</a> · <a href="<?= e(url('my-bookings.php')) ?>" data-i18n="hp.my">My bookings</a></p>
  </div>

  <div class="panel">
    <h2 data-i18n="hp.faq">❓ Common questions</h2>
    <p><b data-i18n="hp.q1">I didn't get the email code.</b><br><span data-i18n="hp.a1q">Check the Spam folder and that the email is typed correctly. Wait a minute, then tap “Send again”. Any of your last codes works for 10 minutes.</span></p>
    <p><b data-i18n="hp.q2">How early should I book an airport drop?</b><br><span data-i18n="hp.a2q">Choose a pickup time that reaches the airport at least 2 hours before your flight (3 hours for international).</span></p>
    <p><b data-i18n="hp.q3">How much luggage can I bring?</b><br><span data-i18n="hp.a3q">On share trips: one suitcase and one small bag per seat. Tell us when booking if you have more.</span></p>
    <p><b data-i18n="hp.q4">Is it safe?</b><br><span data-i18n="hp.a4q">Every Pilot's licence and car papers are checked before they can drive. You get the Pilot's details before the trip, live tracking and an SOS button.</span></p>
  </div>

  <div class="panel">
    <h2 data-i18n="hp.more">📞 Still need help?</h2>
    <?= contact_cards('cards') ?>
    <?= hours_note() ?>
  </div>
</div>
<?php page_foot();
