<?php
/* Bus, train and flight request form (bus.php, train.php, flight.php set $mode). The team books it and sends fare + e-ticket. */
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/bus_layout.php';
$m = TRIP_MODES[$mode];
if (!on($m['show'])) redirect(url('#booking-engine'));
$copy = [
    'bus' => ['Bus tickets — any route in India', 'Bus tickets to <span>anywhere</span><br>in India', 'எந்த ஊருக்கும் பஸ் டிக்கெட் — விவரம் கொடுங்கள், சிறந்த கட்டணத்தை WhatsApp-ல் அனுப்புவோம்.',
        ['🚌 All private operators + SETC / KSRTC', '📍 Every PIN code in India', '🛏️ Sleeper · Seater · Volvo', '📲 e-Ticket on email'],
        'Town, area or PIN code', 'Town, area or PIN code', [['Chennai', 'Bengaluru'], ['Chidambaram', 'Chennai'], ['Tiruchirappalli', 'Chennai'], ['Chennai', 'Madurai'], ['Chennai', 'Coimbatore'], ['Chennai', 'Hyderabad'], ['Bengaluru', 'Kochi']],
        'We compare all operators and WhatsApp/email you the options.', 'PNR, seat and boarding point on your page and email.'],
    'train' => ['Train tickets — all stations in India', 'Train tickets from <span>any station</span><br>in India', 'இந்தியாவின் எந்த ஸ்டேஷனுக்கும் ரயில் டிக்கெட் — விவரம் கொடுங்கள், மற்றதை நாங்கள் பார்த்துக்கொள்கிறோம்.',
        ['🚆 8,500+ railway stations', '⚡ Tatkal help', '🛏️ Sleeper · AC · Chair car', '📲 e-Ticket on email'],
        'Station name or code', 'Station name or code', [['MGR Chennai Central (MAS)', 'KSR Bengaluru City Jn (SBC)'], ['Chidambaram (CDM)', 'Chennai Egmore (MS)'], ['Chennai Egmore (MS)', 'Madurai Jn (MDU)'], ['MGR Chennai Central (MAS)', 'Coimbatore Jn (CBE)'], ['MGR Chennai Central (MAS)', 'New Delhi (NDLS)'], ['Mayiladuthurai Jn (MV)', 'Tiruchirappalli Jn (TPJ)']],
        'We check the trains and seats and WhatsApp/email you the options.', 'PNR, coach and berth on your page and email.'],
    'flight' => ['Flight tickets — any airport in the world', 'Fly to <span>any airport</span><br>in the world', 'உலகின் எந்த ஏர்போர்ட்டுக்கும் விமான டிக்கெட் — விவரம் கொடுங்கள், சிறந்த கட்டணத்தை அனுப்புவோம்.',
        ['✈️ 9,000+ airports worldwide', '🌍 Domestic + international', '🕋 Gulf & Umrah flights', '📲 e-Ticket on email'],
        'City, airport or code', 'City, airport or code', [['Chennai (MAA)', 'Muscat (MCT)'], ['Tiruchirappalli (TRZ)', 'Dubai (DXB)'], ['Chennai (MAA)', 'Jeddah (JED)'], ['Chennai (MAA)', 'Singapore (SIN)'], ['Tiruchirappalli (TRZ)', 'Kuala Lumpur (KUL)'], ['Chennai (MAA)', 'Delhi (DEL)']],
        'We compare the airlines and WhatsApp/email you the options.', 'PNR, flight time and terminal on your page and email.'],
][$mode];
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
        $enq = $ref !== '' && strlen($ph) >= 8 ? row("SELECT * FROM utt_enquiries WHERE ref = ? AND service IN ('bus','train','flight')", [$ref]) : null;
        $bus = $enq && substr($enq['phone'], -strlen($ph)) === $ph ? bus_for_enquiry((int) $enq['id']) : null;
        if ($bus) redirect(bus_link($enq, $bus));
        $findErr = 'No booking found with that reference and mobile number.';
    }
} elseif (is_post()) {
    csrf_check();
    if (post('website') !== '') exit;
    [$bus, $details, $err] = bus_input($_POST, $mode);
    $name = mb_substr(post('name'), 0, 100);
    $phone = trip_phone(post('phone'));
    $email = mb_substr(post('email'), 0, 150);
    if (!$err && mb_strlen($name) < 2) $err = 'Please enter your name.';
    if (!$err && !$phone) $err = 'Please enter a valid mobile number (outside India: with country code).';
    if (!$err && $email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $err = 'Please check the email address (or leave it empty).';
    if (!$err && (rate_limited('bus-ip:' . client_ip(), 6, 3600) || rate_limited('bus-ph:' . $phone, 4, 3600))) $err = 'Too many requests. Please WhatsApp us instead.';
    if (!$err) {
        [$enq, $row] = bus_create($bus, $details, ['name' => $name, 'phone' => $phone, 'email' => $email, 'message' => mb_substr(post('message'), 0, 500)]);
        redirect(bus_link($enq, $row) . '&new=1');
    }
}

$seats = max(1, min($m['max'], (int) $v('seats', '1')));
$today = date('Y-m-d');
$chips = function (string $name, array $list, string $cur) {
    $h = '<div class="chips" role="radiogroup">';
    foreach ($list as $k => $l) {
        $id = $name . '_' . $k;
        $h .= '<input type="radio" name="' . $name . '" id="' . $id . '" value="' . e($k) . '"' . ($k === $cur ? ' checked' : '') . '><label for="' . $id . '">' . e($l) . '</label>';
    }
    return $h . '</div>';
};
$place = fn(string $id, string $label, string $ta, string $ph) => '<div class="f"><label for="' . $id . '">' . $label . ' <span class="ta" style="display:inline">· ' . $ta . '</span></label>'
    . '<input id="' . $id . '" name="' . $id . '" data-place="' . $m['find'] . '" required maxlength="80" placeholder="' . e($ph) . '" value="' . e($v($id)) . '" autocomplete="off" autocapitalize="words" spellcheck="false"></div>';
bus_head($copy[0], false, $mode);
?>
<section class="hero"><div class="wrap">
  <h1><?= $copy[1] ?></h1>
  <p><?= e(st($mode . '_note')) ?><span class="ta"><?= $copy[2] ?></span></p>
  <div class="badges"><?php foreach ($copy[3] as $b) echo '<span>' . e($b) . '</span>'; ?></div>
</div></section>

<main class="wrap">
<form method="post" action="<?= e(url($m['page'])) ?>" class="search card fadein" id="busForm" novalidate data-mode="<?= $mode ?>" data-max="<?= $m['max'] ?>" data-minage="<?= $m['min_age'] ?>">
  <?= csrf_field() ?><input class="hp" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
  <nav class="modes" aria-label="Ticket type"><?php foreach (TRIP_MODES as $k => $x): if (!on($x['show'])) continue; ?><a href="<?= e(url($x['page'])) ?>"<?= $k === $mode ? ' class="on" aria-current="page"' : '' ?>><i class="fa-solid <?= $x['icon'] ?>"></i> <?= $x['Word'] ?></a><?php endforeach; ?></nav>
  <?php if ($err): ?><div class="alert bad"><i class="fa-solid fa-circle-exclamation"></i> <?= e($err) ?></div><?php endif; ?>
  <div class="route">
    <?= $place('from', 'From', 'புறப்படும் இடம்', $copy[4]) ?>
    <button type="button" class="swap" id="swap" aria-label="Swap from and to"><i class="fa-solid fa-right-left"></i></button>
    <?= $place('to', 'To', 'சேரும் இடம்', $copy[5]) ?>
  </div>
  <?php if ($mode === 'bus'): ?>
  <div class="route points">
    <div class="f"><label for="boarding"><i class="fa-solid fa-location-dot" style="color:var(--ok)"></i> Pickup point <span class="ta" style="display:inline">· ஏறும் இடம்</span></label>
      <input id="boarding" name="boarding" data-place="area" data-near="from" maxlength="120" placeholder="PIN code or area, e.g. 600107" value="<?= e($v('boarding')) ?>" autocomplete="off" spellcheck="false"></div>
    <span class="gap" aria-hidden="true"></span>
    <div class="f"><label for="dropping"><i class="fa-solid fa-location-dot" style="color:var(--bad)"></i> Dropping point <span class="ta" style="display:inline">· இறங்கும் இடம்</span></label>
      <input id="dropping" name="dropping" data-place="area" data-near="to" maxlength="120" placeholder="PIN code or area, e.g. 560068" value="<?= e($v('dropping')) ?>" autocomplete="off" spellcheck="false"></div>
  </div>
  <?php endif; ?>
  <p class="hint" style="margin:8px 2px 0"><?= ['bus' => 'Type a 6-digit PIN code to see every area in it. We look for the bus stop closest to your point.', 'train' => 'Not in the list? Just type the station name — we will find it.', 'flight' => 'Type the city, country or the 3-letter airport code.'][$mode] ?>
    <span class="ta"><?= ['bus' => '6 இலக்க பின்கோடு போட்டால் அந்த ஏரியா எல்லாம் வரும். உங்களுக்கு பக்கத்தில் உள்ள பஸ் ஸ்டாப்பை நாங்க பார்த்து சொல்றோம்.', 'train' => 'லிஸ்டில் இல்லையா? ஸ்டேஷன் பேரை டைப் பண்ணுங்க, நாங்க பார்த்துக்கிறோம்.', 'flight' => 'ஊர், நாடு அல்லது ஏர்போர்ட் கோடு டைப் பண்ணுங்க.'][$mode] ?></span></p>
  <div class="row3">
    <div class="box f"><label for="date">Travel date <span class="ta" style="display:inline">· பயண தேதி</span></label>
      <input type="date" id="date" name="date" required min="<?= $today ?>" max="<?= date('Y-m-d', strtotime("+{$m['days']} days")) ?>" value="<?= e($v('date') ?: date('Y-m-d', strtotime('+1 day'))) ?>">
      <div class="quick"><button type="button" data-d="0">Today</button><button type="button" data-d="1">Tomorrow</button><button type="button" data-d="2">Day after</button>
        <button type="button" id="retBtn"><?= $v('return_date') ? '− Return' : '+ Return trip' ?></button></div>
      <div id="retBox" style="margin-top:8px;<?= $v('return_date') ? '' : 'display:none' ?>"><label for="return_date">Return date</label>
        <input type="date" id="return_date" name="return_date" min="<?= $today ?>" value="<?= e($v('return_date')) ?>"></div>
    </div>
    <div class="box f"><label>Passengers <span class="ta" style="display:inline">· பயணிகள்</span></label>
      <div class="stepper"><button type="button" id="minus" aria-label="Fewer seats">−</button><output id="seatOut"><?= $seats ?></output>
        <button type="button" id="plus" aria-label="More seats">+</button><span class="hint">max <?= $m['max'] ?><?= $mode === 'train' ? ' (Tatkal 4)' : ' per booking' ?></span></div>
      <input type="hidden" name="seats" id="seats" value="<?= $seats ?>"></div>
  </div>
  <div class="popular"><span>Popular:</span>
    <?php $short = fn($x) => preg_replace('/^(MGR|KSR) | Jn| City| \([A-Z]+\)$/', '', $x); foreach ($copy[6] as [$a, $b]): ?>
      <button type="button" data-from="<?= e($a) ?>" data-to="<?= e($b) ?>"><?= e($short($a)) ?> → <?= e($short($b)) ?></button><?php endforeach; ?>
  </div>

  <div class="step"><h2><b>2</b> Your choice <span class="ta" style="display:inline">· உங்கள் விருப்பம்</span></h2>
    <span class="lbl"><?= $m['type_label'] ?></span><?= $chips('bus_type', $m['types'], $v('bus_type', 'any')) ?>
    <?php if ($m['extra']): ?><span class="lbl"><?= $m['extra_label'] ?></span><?= $chips('quota', $m['extra'], $v('quota', 'any')) ?><?php endif; ?>
    <span class="lbl">Departure time</span><?= $chips('time_slot', $m['slots'], $v('time_slot', 'any')) ?>
    <span class="lbl"><?= $mode === 'train' ? 'Berth' : 'Seat' ?> preference</span><?= $chips('seat_pref', $m['seats'], $v('seat_pref', 'any')) ?>
    <?php if ($mode === 'train'): ?><p class="hint">Railways open booking 60 days before the journey (Tatkal: one day before). For later dates we book as soon as it opens.<span class="ta">பயணத்துக்கு 60 நாள் முன்னாடி தான் புக்கிங் திறக்கும். திறந்ததும் நாங்க புக் பண்ணிடுவோம்.</span></p><?php endif; ?>
  </div>

  <div class="step"><h2><b>3</b> Passengers <span class="ta" style="display:inline">· பயணிகள் (<?= $mode === 'flight' ? 'பாஸ்போர்ட் / ID-யில்' : 'ID கார்டில்' ?> உள்ளபடி)</span></h2>
    <?php if ($mode === 'flight'): ?><p class="hint" style="margin-top:-6px">Name exactly as on the passport or ID. Baby below 1 year: enter age 0. Please don't write passport numbers here — we'll ask you when booking.<span class="ta">பாஸ்போர்ட் நம்பர் இங்கே எழுத வேண்டாம். புக் பண்ணும்போது கேட்போம்.</span></p><?php endif; ?>
    <div id="paxList">
    <?php for ($i = 0; $i < $m['max']; $i++): $pn = $old['pax_name'][$i] ?? ''; $pa = $old['pax_age'][$i] ?? ''; $pg = $old['pax_gender'][$i] ?? ''; ?>
      <div class="pax" data-i="<?= $i ?>" <?= $i >= $seats ? 'hidden' : '' ?>>
        <span class="n"><?= $i + 1 ?></span>
        <input class="in nm" name="pax_name[]" maxlength="60" placeholder="Full name" value="<?= e(is_string($pn) ? $pn : '') ?>" <?= $i >= $seats ? 'disabled' : '' ?>>
        <input class="in" name="pax_age[]" type="number" min="<?= $m['min_age'] ?>" max="110" inputmode="numeric" placeholder="Age" value="<?= e(is_string($pa) ? $pa : '') ?>" <?= $i >= $seats ? 'disabled' : '' ?>>
        <select class="in" name="pax_gender[]" <?= $i >= $seats ? 'disabled' : '' ?>><option value="">Gender</option>
          <?php foreach (BUS_GENDERS as $k => $l) echo '<option value="' . $k . '"' . ($pg === $k ? ' selected' : '') . '>' . $l . '</option>'; ?></select>
      </div>
    <?php endfor; ?>
    </div>
  </div>

  <div class="step"><h2><b>4</b> Contact <span class="ta" style="display:inline">· தொடர்பு</span></h2>
    <div class="grid2">
      <div><span class="lbl">Your name</span><input class="in" name="name" required maxlength="100" autocomplete="name" value="<?= e($v('name')) ?>"></div>
      <div><span class="lbl">Mobile / WhatsApp</span><input class="in" name="phone" required inputmode="tel" autocomplete="tel" placeholder="<?= $mode === 'flight' ? 'Mobile (abroad: +968 …)' : '10-digit mobile' ?>" value="<?= e($v('phone')) ?>"></div>
      <div><span class="lbl">Email (for your e-ticket)</span><input class="in" name="email" type="email" autocomplete="email" placeholder="optional" value="<?= e($v('email')) ?>"></div>
      <div><span class="lbl">Anything else? (optional)</span><input class="in" name="message" maxlength="500" placeholder="e.g. travelling with a baby, budget ₹800" value="<?= e($v('message')) ?>"></div>
    </div>
    <button class="cta" id="go"><i class="fa-solid fa-magnifying-glass"></i> Get my <?= $m['word'] ?> fare <span style="font-weight:700;opacity:.85">· கட்டணம் பெறுக</span></button>
    <p class="hint" style="text-align:center;margin:10px 0 0">No payment now. We'll send the best options and fare; you pay only after you confirm. Your details are used only for this ticket.</p>
  </div>
</form>

<div class="how">
  <div><i class="fa-solid fa-pen-to-square"></i><b>1. Tell us the journey</b><p>From → to, date, passengers. Takes 1 minute.</p></div>
  <div><i class="fa-brands fa-whatsapp"></i><b>2. Get the best fare</b><p><?= $copy[7] ?></p></div>
  <div><i class="fa-solid fa-indian-rupee-sign"></i><b>3. Confirm &amp; pay</b><p>Pay by UPI on your booking page, or on call.</p></div>
  <div><i class="fa-solid fa-ticket"></i><b>4. Get your e-ticket</b><p><?= $copy[8] ?></p></div>
</div>

<form method="post" action="<?= e(url($m['page'])) ?>#find" class="card" id="find">
  <?= csrf_field() ?><input type="hidden" name="action" value="find">
  <h2 style="font-size:18px;margin-bottom:10px"><i class="fa-solid fa-ticket" style="color:var(--sun)"></i> Already booked? Find your ticket <span class="ta" style="display:inline">· டிக்கெட் தேடு</span></h2>
  <?php if ($findErr): ?><div class="alert bad"><?= e($findErr) ?></div><?php endif; ?>
  <div class="find">
    <div><span class="lbl">Reference (UT-…)</span><input class="in" name="ref" required placeholder="UT-ABC123" value="<?= e(is_post() && post('action') === 'find' ? post('ref') : '') ?>"></div>
    <div><span class="lbl">Mobile number</span><input class="in" name="phone" required inputmode="tel" placeholder="Mobile used for booking"></div>
    <button class="btn2"><i class="fa-solid fa-magnifying-glass"></i> Find</button>
  </div>
</form>
</main>
<?php bus_foot('<script>window.PLACES_URL = ' . json_encode(url('places.php')) . '</script>'
    . '<script src="' . e(url('assets/js/places.js')) . '?v=' . filemtime(ROOT . '/assets/js/places.js') . '"></script>'
    . '<script src="' . e(url('assets/js/bus.js')) . '?v=' . filemtime(ROOT . '/assets/js/bus.js') . '"></script>');
