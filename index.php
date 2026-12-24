<?php
require __DIR__ . '/inc/bootstrap.php';
$rate = airport_rate_per_km();
$rides = rides_published(9);
page_head('Shared Taxi, Airport Cabs & Tours — All over Tamil Nadu & Pondy');
?>
<section class="hero">
  <div class="container">
    <div>
      <span class="eyebrow" data-i18n="hero.eyebrow2">All over Tamil Nadu, Pondy &amp; neighbouring states</span>
      <h1 <?= eattr('hero_title', 'hero.title') ?>><?= etext('hero_title', 'Share the ride.<br><span class="gold">Arrive in comfort.</span>') ?></h1>
      <p class="lead" <?= eattr('hero_lead', 'hero.lead') ?>><?= etext('hero_lead', 'Premium shared taxis from your hometown to Chennai, any airport and anywhere in Tamil Nadu — verified pilots, clear fares and doorstep pickup.') ?></p>
      <div class="hero-stats">
        <div><strong data-i18n="hero.s1v">Daily</strong><span data-i18n="hero.s1">Departures to Chennai</span></div>
        <div><strong>100%</strong><span data-i18n="hero.s2">Verified pilots</span></div>
        <div><strong>6</strong><span data-i18n="hero.s3">Airports served</span></div>
      </div>
    </div>

    <form class="book-card" id="quickForm" action="<?= e(url('book.php')) ?>" method="get">
      <input type="hidden" name="type" value="shared" id="qType"><input type="hidden" name="dir" value="drop" id="qDir">
      <input type="hidden" name="flat" id="qFlat"><input type="hidden" name="flng" id="qFlng"><input type="hidden" name="tlat" id="qTlat"><input type="hidden" name="tlng" id="qTlng">
      <h2 class="book-card-title" data-i18n="bk.where">Where are you going?</h2>
      <div class="tabs" role="tablist">
        <button type="button" class="active" data-tab="share" data-i18n="bk.share">Share</button>
        <button type="button" data-tab="full" data-i18n="bk.full">Full cab</button>
        <button type="button" data-tab="tour" data-i18n="bk.package">Package</button>
      </div>
      <div data-for="share" class="seg seg3">
        <label><input type="radio" name="kind" value="town" checked><span data-i18n="bk.townTown">Town to town</span></label>
        <label><input type="radio" name="kind" value="drop"><span data-i18n="bk.drop">Drop to airport</span></label>
        <label><input type="radio" name="kind" value="pickup"><span data-i18n="bk.pickup">Pickup from airport</span></label>
      </div>
      <div data-show="shared full">
        <div class="field"><label for="qFrom" data-i18n="bk.from">From</label>
          <input id="qFrom" name="from" list="places" placeholder="Your town / area" data-i18n-ph="bk.townPh" autocomplete="off"></div>
        <div class="swap"><button type="button" id="swapBtn" aria-label="Swap">⇅</button></div>
        <div class="field"><label for="qTo" data-i18n="bk.to">To</label>
          <input id="qTo" name="to" list="places" placeholder="Where to?" data-i18n-ph="bk.toPh" autocomplete="off"></div>
      </div>
      <div data-show="airport" class="hidden">
        <div class="row">
          <div class="field"><label for="qAirport" data-i18n="bk.airportSel">Airport</label>
            <select id="qAirport" name="airport"><?= airport_options('MAA') ?></select></div>
          <div class="field"><label for="qTown" data-i18n="bk.town">Your town</label>
            <input id="qTown" name="town" list="places" placeholder="Your town / area" data-i18n-ph="bk.townPh" autocomplete="off"></div>
        </div>
      </div>
      <div data-for="full" class="seg hidden">
        <label><input type="radio" name="vehicle" value="sedan" checked><span>🚘 <span data-i18n="bk.sedan">Sedan · 4 seats</span></span></label>
        <label><input type="radio" name="vehicle" value="suv"><span>🚙 <span data-i18n="bk.suv">SUV · 6–7 seats</span></span></label>
      </div>
      <div data-show="tour" class="hidden">
        <div class="field"><label for="qPkg" data-i18n="bf.pkg">Tour package</label>
          <select id="qPkg" name="pkg"><?php foreach (packages_list() as $pk) echo '<option value="' . e($pk['name']) . '">' . e($pk['name']) . '</option>'; ?></select></div>
      </div>
      <div class="row">
        <div class="field"><label for="qDate" data-i18n="bk.date">Date</label>
          <input type="date" id="qDate" name="date" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d', strtotime('+1 day')) ?>" required></div>
        <div class="field" data-show="shared airport tour"><label for="qSeats"><span data-i18n="bk.seats">Seats</span></label>
          <select id="qSeats" name="seats"><?php for ($i = 1; $i <= 7; $i++) echo "<option>$i</option>"; ?></select></div>
      </div>
      <div class="fare-hint">
        <span><span data-i18n="bk.fare">Estimated fare</span><small id="qFareHint" class="small"></small></span>
        <strong id="qFare">—</strong>
      </div>
      <button class="btn btn-gold btn-block" type="submit" data-i18n="bk.continue">Continue booking →</button>
      <p class="small center" style="margin-top:10px" data-i18n="bk.note">No payment now — we call you to confirm first</p>
    </form>
    <?= places_datalist() ?>
  </div>
</section>

<section class="trust" aria-label="Why UniGo">
  <div class="container trust-row">
    <div><i>🛡️</i><b data-i18n="tr1.t">Verified Pilots</b><small data-i18n="tr1.d">Licence &amp; papers checked</small></div>
    <div><i>🔒</i><b data-i18n="tr2.t"><?= pay_mode() === 'both' ? 'Pay online or cash' : 'Secure payment' ?></b><small data-i18n="tr2.d">UPI · card · no hidden charges</small></div>
    <div><i>🎫</i><b data-i18n="tr3.t">Instant e-ticket</b><small data-i18n="tr3.d">On WhatsApp &amp; email</small></div>
    <div><i>📍</i><b data-i18n="tr4.t">Live tracking</b><small data-i18n="tr4.d">Share with family</small></div>
    <div><i>↩️</i><b data-i18n="tr5.t">Easy cancellation</b><small data-i18n="tr5.d">Full refund 48 hrs before</small></div>
  </div>
</section>
<?php if ($ao = adv_offer()): ?>
<div class="container"><div class="offer-card"><span class="offer-tag" data-i18n="of.tag">OFFER</span>
  <div><b><span data-i18n="of.adv">Pay online in advance and save</span> <?= e(adv_offer_text()) ?></b><small data-i18n="of.advD">Compared with paying cash to the Pilot. Choose “Pay online in advance” while booking.</small></div>
  <a class="btn btn-gold btn-sm" href="<?= e(url('book.php')) ?>" data-i18n="btn.book">Book now</a></div></div>
<?php endif; ?>
<?= ads_ticker() ?>
<?php if ($ad = utt_ad('strip')): ?><div class="container ad-strip-wrap"><?= $ad ?></div><?php endif; ?>

<section id="services">
  <div class="container">
    <div class="section-head">
      <span class="eyebrow" data-i18n="sv.eyebrow">What we do</span>
      <h2 data-i18n="sv.title">One ride partner for every journey</h2>
      <p data-i18n="sv.sub">A single seat, an airport drop or a family tour — all in one place.</p>
    </div>
    <div class="grid grid-4">
      <a class="card" href="<?= e(url('book.php?type=shared')) ?>"><div class="icon">🚖</div><h3 data-i18n="sv.1t">Shared Taxi</h3><p data-i18n="sv.1d">Book only the seats you need. Pay only for your seats.</p></a>
      <a class="card" href="<?= e(url('book.php?type=airport')) ?>"><div class="icon">✈️</div><h3 data-i18n="sv.2t">Airport Drop & Pickup</h3><p data-i18n="sv.2d">Chennai, Trichy, Puducherry, Madurai, Coimbatore and Bengaluru airports — timed to your flight.</p></a>
      <a class="card" href="<?= e(url('book.php?type=full')) ?>"><div class="icon">🚘</div><h3 data-i18n="sv.3t">Private Cab</h3><p data-i18n="sv.3d">Book the full car for family trips, functions or hospital visits — anywhere.</p></a>
      <a class="card" href="#packages"><div class="icon">🛕</div><h3 data-i18n="sv.4t">Tour Packages</h3><p data-i18n="sv.4d">Temple circuits, beach getaways and hill-station tours, planned end to end.</p></a>
    </div>
  </div>
</section>

<?php if ($rides): ?>
<section id="rides">
  <div class="container">
    <div class="section-head">
      <span class="eyebrow" data-i18n="rd.eyebrow">Available rides</span>
      <h2 data-i18n="rd.title2">Pilots looking for passengers</h2>
      <p data-i18n="rd.sub">Pick a ride and book your seat. Add a little extra to get confirmed faster.</p>
    </div>
    <div class="grid grid-3">
      <?php foreach ($rides as $r): ?>
        <a class="card route ride-card" href="<?= e(url('book.php?ride=' . (int) $r['id'])) ?>">
          <div><?php if ($r['car_photo']): ?><img class="ride-car" src="<?= e(photo_url($r['car_photo'])) ?>" alt="" loading="lazy"><?php endif; ?><div class="path"><span><?= e($r['from_place']) ?></span><span class="dash"></span><span><?= e($r['to_place']) ?></span></div>
            <div class="when">📅 <?= e(date('D, d M', strtotime($r['ride_date']))) ?><?= $r['ride_time'] ? ' · ' . e(date('g:i A', strtotime($r['ride_time']))) : '' ?></div>
            <small>🧑‍✈️ <?= e($r['pilot_name']) ?> · <?= e($r['vehicle_type']) ?></small>
            <div class="seats"><?= (int) $r['seats_left'] ?> <span data-i18n="rd.left">seats left</span></div></div>
          <div class="price"><strong><?= money($r['fare_per_seat']) ?></strong><span data-i18n="rt.perseat">per seat</span><span class="btn btn-gold btn-sm" style="margin-top:8px" data-i18n="rd.book">Book seat</span></div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section id="routes" class="bg-cream">
  <div class="container">
    <div class="rate-card">
      <div class="rate-left">
        <span class="eyebrow" data-i18n="rc.eyebrow">✈ Airport drop &amp; pickup · Chennai (MAA)</span>
        <h2><span data-i18n="rc.from">From just</span> <span class="rate-big">~₹<?= $rate !== null ? e(rtrim(rtrim(number_format($rate, 1), '0'), '.')) : '13' ?></span><span class="rate-unit" data-i18n="rc.perkm">/km per seat</span></h2>
        <p data-i18n="rc.sub">Clear, fixed fares from your town to Chennai Airport — you see the exact price before you book.</p>
        <?php if (promo_on()): ?><div class="promo-pill" data-i18n="rc.promo2">🎉 Launch offer prices — limited period!</div><?php endif; ?>
        <p class="small rate-note" data-i18n="rc.min">* Approximate rate. Minimum charge may apply. Final fare is shown when you choose your town.</p>
        <a href="<?= e(url('book.php?type=airport')) ?>" class="btn btn-gold" data-i18n="rc.cta">Check my fare →</a>
      </div>
      <div class="rate-right">
        <strong data-i18n="rc.where">Where we go</strong>
        <div class="town-chips">
          <?php foreach (cfg('airports', []) as $code => $ap): ?><a href="<?= e(url('book.php?type=airport&airport=' . rawurlencode((string) $code))) ?>">✈ <?= e(is_array($ap) ? ($ap['name'] ?? $code) : $ap) ?></a><?php endforeach; ?>
        </div>
        <p class="small" data-i18n="rc.where2">Town to town all over Tamil Nadu, Pondy &amp; neighbouring states — type any place to get an estimate.</p>
      </div>
    </div>
  </div>
</section>

<section>
  <div class="container">
    <div class="section-head">
      <span class="eyebrow" data-i18n="hw.eyebrow">How it works</span>
      <h2 data-i18n="hw.title">Simple, safe and transparent</h2>
    </div>
    <div class="grid grid-4 steps">
      <div class="step"><h3 data-i18n="hw.1t">Book or request a price</h3><p class="small" data-i18n="hw.1d">Choose your trip and seats. Fixed fare, request a price, or offer your own.</p></div>
      <div class="step"><h3 data-i18n="hw.2t">We call to confirm</h3><p class="small" data-i18n="hw.2d">Our team calls you, confirms the fare and finds the right Pilot.</p></div>
      <div class="step"><h3 data-i18n="hw.3t">Pay online</h3><p class="small" data-i18n="hw.3d">Once your Pilot is matched, pay securely by UPI or card. Travel confirmed!</p></div>
      <div class="step"><h3 data-i18n="hw.4t">Ride & rate</h3><p class="small" data-i18n="hw.4d">Doorstep pickup. After the ride, rate your Pilot and get offers for next time.</p></div>
    </div>
  </div>
</section>



<section id="packages" class="bg-cream">
  <div class="container">
    <div class="section-head">
      <span class="eyebrow" data-i18n="pk.eyebrow">Tour packages</span>
      <h2 data-i18n="pk.title">Handpicked trips, planned for you</h2>
      <p data-i18n="pk.sub">Car, pilot and itinerary — we handle it. You enjoy the journey.</p>
    </div>
    <div class="grid grid-3">
      <?php foreach (packages_list() as $i => $pk): $pp = package_price($pk); ?>
        <div class="card pkg"><div class="thumb t<?= ($i % 6) + 1 ?>"><?php if ($pk['duration']): ?><span class="tag"<?= ta_attr($pk['duration']) ?>><?= e($pk['duration']) ?></span><?php endif; ?><?= e($pk['icon'] ?: '🧳') ?></div>
          <div class="body"><h3<?= ta_attr($pk['name']) ?>><?= e($pk['name']) ?></h3><p<?= ta_attr($pk['description']) ?>><?= e($pk['description']) ?></p>
            <div class="meta">
              <?php if ($pp): ?><span><?php if ($pp['saving'] >= 10): ?><span class="strike"><?= money($pp['list']) ?></span><?php endif; ?><strong><?= money($pp['pay']) ?></strong> <span class="small"><?= e($pk['price_note']) ?></span></span>
              <?php else: ?><span class="small" data-i18n="bk.enquire">Enquire for price</span><?php endif; ?>
              <a href="<?= e(url('book.php?type=tour&pkg=' . rawurlencode($pk['name']))) ?>" class="btn btn-ghost btn-sm" data-i18n="<?= $pp ? 'pk.book' : 'pk.enquire2' ?>"><?= $pp ? 'Book' : 'Enquire' ?></a></div></div></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section id="pilots">
  <div class="container">
    <div class="pilot-band">
      <div>
        <span class="eyebrow" data-i18n="pi.eyebrow">For Pilots</span>
        <h2 data-i18n="pi.title">Drive with UniGo.<br><span class="gold">Become a Pilot.</span></h2>
        <p data-i18n="pi.sub">Own a car or drive one? Join our pilot network and get steady trips to Chennai and the airports.</p>
        <ul class="checks">
          <li data-i18n="pi.c1">Regular bookings in both directions</li>
          <li data-i18n="pi.c2">Quote your own price on open requests</li>
          <li data-i18n="pi.c3">Your own pilot dashboard</li>
          <li data-i18n="pi.c4">Be first on the UniGo app</li>
        </ul>
        <div style="display:flex;gap:12px;flex-wrap:wrap">
          <a href="<?= e(url('pilot-register.php')) ?>" class="btn btn-gold" data-i18n="pi.join">Join as Pilot</a>
          <a href="<?= e(url('login.php?role=pilot')) ?>" class="btn btn-ghost on-dark" data-i18n="pi.login">Pilot login</a>
        </div>
      </div>
      <div>
        <div class="pilot-stat"><div class="big" style="font-size:1.5rem" data-i18n="pi.st1v">Sedan · SUV · Innova</div><span data-i18n="pi.st1">Vehicles we onboard</span></div>
        <div class="pilot-stat"><div class="big">⭐ 5</div><span data-i18n="pi.st2">Rated by every rider</span></div>
      </div>
    </div>
  </div>
</section>

<section id="contact">
  <div class="container">
    <div class="section-head">
      <span class="eyebrow" data-i18n="ct.eyebrow">Contact us</span>
      <h2 data-i18n="ct.title">We're one tap away</h2>
      <p data-i18n="ct.sub">Call, WhatsApp or follow us — we reply quickly.</p>
    </div>
    <?= contact_cards('cards') ?>
    <?= hours_note() ?>
  </div>
</section>

<section id="faq" class="bg-cream">
  <div class="container">
    <div class="section-head">
      <span class="eyebrow" data-i18n="fq.eyebrow">FAQ</span>
      <h2 data-i18n="fq.title">Frequently asked questions</h2>
    </div>
    <div class="faq">
      <details open><summary data-i18n="fq.1q">How does booking work?</summary><p data-i18n="fq.1a">Send your booking — no payment needed yet. Our team calls you to confirm, then matches a Pilot. When the Pilot is assigned you get a payment link; your travel is confirmed after payment.</p></details>
      <details><summary data-i18n="fq.5q">What if there is no fixed fare for my route?</summary><p data-i18n="fq.5a">Choose “Request a price” and we will call you with the best price from our Pilots, or choose “Offer my price” and enter how much you want to pay to book immediately.</p></details>
      <details><summary data-i18n="fq.6q">What is the cancellation policy?</summary><p data-i18n="fq.6a">Cancel 2 days (48 hours) or more before pickup for a full refund. 24–48 hours before: 50% refund. Within 24 hours of pickup or no-show: no refund.</p></details>
      <details><summary data-i18n="fq.7q">I booked my flight with Unicorn Travel & Tourism. Do I get an offer?</summary><p data-i18n="fq.7a">Yes! Enter your UTT flight booking reference when you book an airport trip, or ask UTT for your UniGo coupon code.</p></details>
      <details><summary data-i18n="fq.3q">Who are the Pilots?</summary><p data-i18n="fq.3a">Pilots are our verified, experienced drivers. Every pilot's licence and vehicle documents are checked before they join.</p></details>
      <details><summary data-i18n="fq.4q">When is the app coming?</summary><p data-i18n="fq.4a">The UniGo app is coming soon to the Play Store. Until then, book here — your account will work on the app too.</p></details>
    </div>
  </div>
</section>
<?php page_foot();
