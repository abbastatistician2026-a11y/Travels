<?php
/* Bus tickets: customer asks for any point-to-point bus; the team books it and sends fare + e-ticket. */
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/bus_layout.php';
if (!on('bus_show')) redirect(url('#booking-engine'));
bus_ensure_table();

$err = ''; $findErr = '';
$old = is_post() ? $_POST : $_GET;
$v = fn($k, $d = '') => is_string($old[$k] ?? null) ? $old[$k] : $d;

if (is_post() && post('action') === 'find') {
    csrf_check();
    $ref = strtoupper(preg_replace('/[^A-Za-z0-9-]/', '', post('ref')));
    $ph = substr(preg_replace('/\D/', '', post('phone')), -10);
    if (rate_limited('busfind:' . client_ip(), 10, 3600)) $findErr = 'Too many tries. Please WhatsApp us.';
    else {
        $enq = $ref !== '' && strlen($ph) === 10 ? row("SELECT * FROM utt_enquiries WHERE ref = ? AND service = 'bus'", [$ref]) : null;
        $bus = $enq && substr($enq['phone'], -10) === $ph ? bus_for_enquiry((int) $enq['id']) : null;
        if ($bus) redirect(bus_link($enq, $bus));
        $findErr = 'No bus booking found with that reference and mobile number.';
    }
} elseif (is_post()) {
    csrf_check();
    if (post('website') !== '') exit;
    [$bus, $details, $err] = bus_input($_POST);
    $name = mb_substr(post('name'), 0, 100);
    $phone = norm_phone(post('phone'));
    $email = mb_substr(post('email'), 0, 150);
    if (!$err && mb_strlen($name) < 2) $err = 'Please enter your name.';
    if (!$err && !$phone) $err = 'Please enter a valid 10-digit mobile number.';
    if (!$err && $email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $err = 'Please check the email address (or leave it empty).';
    if (!$err && (rate_limited('bus-ip:' . client_ip(), 6, 3600) || rate_limited('bus-ph:' . $phone, 4, 3600))) $err = 'Too many requests. Please WhatsApp us instead.';
    if (!$err) {
        [$enq, $row] = bus_create($bus, $details, ['name' => $name, 'phone' => $phone, 'email' => $email, 'message' => mb_substr(post('message'), 0, 500)]);
        redirect(bus_link($enq, $row) . '&new=1');
    }
}

$seats = max(1, min(6, (int) $v('seats', '1')));
$today = date('Y-m-d');
$chips = function (string $name, array $list, string $cur) {
    $h = '<div class="chips" role="radiogroup">';
    foreach ($list as $k => $l) {
        $id = $name . '_' . $k;
        $h .= '<input type="radio" name="' . $name . '" id="' . $id . '" value="' . e($k) . '"' . ($k === $cur ? ' checked' : '') . '><label for="' . $id . '">' . e($l) . '</label>';
    }
    return $h . '</div>';
};
bus_head('Bus tickets — any route');
?>
<section class="hero"><div class="wrap">
  <h1>Bus tickets to <span>anywhere</span><br>in South India &amp; beyond</h1>
  <p><?= e(st('bus_note')) ?><span class="ta">எந்த ஊருக்கும் பஸ் டிக்கெட் — விவரம் கொடுங்கள், சிறந்த கட்டணத்தை WhatsApp-ல் அனுப்புவோம்.</span></p>
  <div class="badges"><span>🚌 All private operators + SETC / KSRTC</span><span>🛏️ Sleeper · Seater · Volvo</span><span>📲 e-Ticket on email</span><span>🤝 Personal help, no app needed</span></div>
</div></section>

<main class="wrap">
<form method="post" class="search card fadein" id="busForm" novalidate>
  <?= csrf_field() ?><input class="hp" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
  <?php if ($err): ?><div class="alert bad"><i class="fa-solid fa-circle-exclamation"></i> <?= e($err) ?></div><?php endif; ?>
  <div class="route">
    <div class="f"><label for="from">From <span class="ta" style="display:inline">· புறப்படும் இடம்</span></label>
      <input id="from" name="from" list="cities" required maxlength="80" placeholder="Boarding city" value="<?= e($v('from')) ?>" autocomplete="off"></div>
    <button type="button" class="swap" id="swap" aria-label="Swap from and to"><i class="fa-solid fa-right-left"></i></button>
    <div class="f"><label for="to">To <span class="ta" style="display:inline">· சேரும் இடம்</span></label>
      <input id="to" name="to" list="cities" required maxlength="80" placeholder="Destination city" value="<?= e($v('to')) ?>" autocomplete="off"></div>
  </div>
  <div class="row3">
    <div class="box f"><label for="date">Travel date <span class="ta" style="display:inline">· பயண தேதி</span></label>
      <input type="date" id="date" name="date" required min="<?= $today ?>" max="<?= date('Y-m-d', strtotime('+120 days')) ?>" value="<?= e($v('date') ?: date('Y-m-d', strtotime('+1 day'))) ?>">
      <div class="quick"><button type="button" data-d="0">Today</button><button type="button" data-d="1">Tomorrow</button><button type="button" data-d="2">Day after</button>
        <button type="button" id="retBtn"><?= $v('return_date') ? '− Return' : '+ Return trip' ?></button></div>
      <div id="retBox" style="margin-top:8px;<?= $v('return_date') ? '' : 'display:none' ?>"><label for="return_date">Return date</label>
        <input type="date" id="return_date" name="return_date" min="<?= $today ?>" value="<?= e($v('return_date')) ?>"></div>
    </div>
    <div class="box f"><label>Seats <span class="ta" style="display:inline">· இருக்கைகள்</span></label>
      <div class="stepper"><button type="button" id="minus" aria-label="Fewer seats">−</button><output id="seatOut"><?= $seats ?></output>
        <button type="button" id="plus" aria-label="More seats">+</button><span class="hint">max 6 per booking</span></div>
      <input type="hidden" name="seats" id="seats" value="<?= $seats ?>"></div>
  </div>
  <div class="popular"><span>Popular:</span>
    <?php foreach ([['Chennai', 'Bengaluru'], ['Chidambaram', 'Chennai'], ['Trichy', 'Chennai'], ['Chennai', 'Madurai'], ['Chennai', 'Coimbatore'], ['Chennai', 'Hyderabad'], ['Bengaluru', 'Kochi']] as [$a, $b]): ?>
      <button type="button" data-from="<?= e($a) ?>" data-to="<?= e($b) ?>"><?= e($a) ?> → <?= e($b) ?></button><?php endforeach; ?>
  </div>

  <div class="step"><h2><b>2</b> Your choice <span class="ta" style="display:inline">· உங்கள் விருப்பம்</span></h2>
    <span class="lbl">Bus type</span><?= $chips('bus_type', BUS_TYPES, $v('bus_type', 'any')) ?>
    <span class="lbl">Departure time</span><?= $chips('time_slot', BUS_SLOTS, $v('time_slot', 'any')) ?>
    <span class="lbl">Seat preference</span><?= $chips('seat_pref', BUS_SEATS, $v('seat_pref', 'any')) ?>
    <div class="grid2">
      <div><span class="lbl">Boarding near (optional)</span><input class="in" name="boarding" maxlength="120" placeholder="e.g. Koyambedu / bus stand" value="<?= e($v('boarding')) ?>"></div>
      <div><span class="lbl">Drop near (optional)</span><input class="in" name="dropping" maxlength="120" placeholder="e.g. Silk Board / Majestic" value="<?= e($v('dropping')) ?>"></div>
    </div>
  </div>

  <div class="step"><h2><b>3</b> Passengers <span class="ta" style="display:inline">· பயணிகள் (ID கார்டில் உள்ளபடி)</span></h2>
    <div id="paxList">
    <?php for ($i = 0; $i < 6; $i++): $pn = $old['pax_name'][$i] ?? ''; $pa = $old['pax_age'][$i] ?? ''; $pg = $old['pax_gender'][$i] ?? ''; ?>
      <div class="pax" data-i="<?= $i ?>" <?= $i >= $seats ? 'hidden' : '' ?>>
        <span class="n"><?= $i + 1 ?></span>
        <input class="in nm" name="pax_name[]" maxlength="60" placeholder="Full name" value="<?= e(is_string($pn) ? $pn : '') ?>" <?= $i >= $seats ? 'disabled' : '' ?>>
        <input class="in" name="pax_age[]" type="number" min="1" max="110" inputmode="numeric" placeholder="Age" value="<?= e(is_string($pa) ? $pa : '') ?>" <?= $i >= $seats ? 'disabled' : '' ?>>
        <select class="in" name="pax_gender[]" <?= $i >= $seats ? 'disabled' : '' ?>><option value="">Gender</option>
          <?php foreach (BUS_GENDERS as $k => $l) echo '<option value="' . $k . '"' . ($pg === $k ? ' selected' : '') . '>' . $l . '</option>'; ?></select>
      </div>
    <?php endfor; ?>
    </div>
  </div>

  <div class="step"><h2><b>4</b> Contact <span class="ta" style="display:inline">· தொடர்பு</span></h2>
    <div class="grid2">
      <div><span class="lbl">Your name</span><input class="in" name="name" required maxlength="100" autocomplete="name" value="<?= e($v('name')) ?>"></div>
      <div><span class="lbl">Mobile / WhatsApp</span><input class="in" name="phone" required inputmode="tel" autocomplete="tel" placeholder="10-digit mobile" value="<?= e($v('phone')) ?>"></div>
      <div><span class="lbl">Email (for your e-ticket)</span><input class="in" name="email" type="email" autocomplete="email" placeholder="optional" value="<?= e($v('email')) ?>"></div>
      <div><span class="lbl">Anything else? (optional)</span><input class="in" name="message" maxlength="500" placeholder="e.g. travelling with a baby, budget ₹800" value="<?= e($v('message')) ?>"></div>
    </div>
    <button class="cta" id="go"><i class="fa-solid fa-magnifying-glass"></i> Find my bus &amp; get fare <span style="font-weight:700;opacity:.85">· கட்டணம் பெறுக</span></button>
    <p class="hint" style="text-align:center;margin:10px 0 0">No payment now. We'll send the best buses and fare; you pay only after you confirm. Your details are used only for this ticket.</p>
  </div>
  <datalist id="cities"><?php foreach (['Chennai', 'Bengaluru', 'Hyderabad', 'Coimbatore', 'Madurai', 'Trichy', 'Salem', 'Tirunelveli', 'Nagercoil', 'Kanyakumari', 'Thanjavur', 'Kumbakonam', 'Chidambaram', 'Cuddalore', 'Puducherry', 'Villupuram', 'Vellore', 'Tiruvannamalai', 'Hosur', 'Erode', 'Tirupur', 'Dindigul', 'Karaikudi', 'Rameswaram', 'Nagapattinam', 'Mayiladuthurai', 'Ooty', 'Kodaikanal', 'Kochi', 'Thiruvananthapuram', 'Kozhikode', 'Mysuru', 'Mangaluru', 'Tirupati', 'Vijayawada', 'Goa', 'Mumbai', 'Pune'] as $c) echo '<option value="' . e($c) . '">'; ?></datalist>
</form>

<div class="how">
  <div><i class="fa-solid fa-pen-to-square"></i><b>1. Tell us the journey</b><p>Any from → to, date, seats. Takes 1 minute.</p></div>
  <div><i class="fa-brands fa-whatsapp"></i><b>2. Get the best fare</b><p>We compare all operators and WhatsApp/email you the options.</p></div>
  <div><i class="fa-solid fa-indian-rupee-sign"></i><b>3. Confirm &amp; pay</b><p>Pay by UPI on your booking page, or on call.</p></div>
  <div><i class="fa-solid fa-ticket"></i><b>4. Get your e-ticket</b><p>PNR, seat and boarding point on your page and email.</p></div>
</div>

<form method="post" class="card" id="find">
  <?= csrf_field() ?><input type="hidden" name="action" value="find">
  <h2 style="font-size:18px;margin-bottom:10px"><i class="fa-solid fa-ticket" style="color:var(--sun)"></i> Already booked? Find your ticket <span class="ta" style="display:inline">· டிக்கெட் தேடு</span></h2>
  <?php if ($findErr): ?><div class="alert bad"><?= e($findErr) ?></div><?php endif; ?>
  <div class="find">
    <div><span class="lbl">Reference (UT-…)</span><input class="in" name="ref" required placeholder="UT-ABC123" value="<?= e(is_post() && post('action') === 'find' ? post('ref') : '') ?>"></div>
    <div><span class="lbl">Mobile number</span><input class="in" name="phone" required inputmode="tel" placeholder="10-digit mobile"></div>
    <button class="btn2"><i class="fa-solid fa-magnifying-glass"></i> Find</button>
  </div>
</form>
</main>
<?php bus_foot('<script src="' . e(url('assets/js/bus.js')) . '?v=' . filemtime(ROOT . '/assets/js/bus.js') . '"></script>');
