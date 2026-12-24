<?php
/* Page chrome shared by all pages. */

function asset(string $p): string {
    $f = ROOT . '/assets/' . $p;
    return url('assets/' . $p) . (is_file($f) ? '?v=' . filemtime($f) : '');
}

function page_head(string $title, array $o = []): void {
    $desc = $o['desc'] ?? 'UniGo by Unicorn Travel & Tourism — shared taxis, airport drops & pickups and tour packages all over Tamil Nadu, Pondy & neighbouring states.';
    $u = user();
    ?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?> — UniGo</title>
  <meta name="description" content="<?= e($desc) ?>">
  <meta name="theme-color" content="#14213D">
  <meta name="color-scheme" content="light dark">
  <script>try{var t=localStorage.getItem('unigo.theme');if(t==='light'||t==='dark')document.documentElement.dataset.theme=t}catch(e){}</script>
  <meta name="csrf" content="<?= e(csrf_token()) ?>">
  <?php if (!empty($o['noindex'])): ?><meta name="robots" content="noindex"><?php endif; ?>
  <link rel="icon" href="<?= e(asset('img/favicon.png')) ?>" type="image/png">
  <link rel="apple-touch-icon" href="<?= e(asset('img/apple-touch-icon.png')) ?>">
  <link rel="manifest" href="<?= e(url('manifest.webmanifest')) ?>">
  <meta name="base" content="<?= e(url('')) ?>">
  <meta property="og:image" content="<?= e(url('assets/img/unigo-poster.webp')) ?>">
  <meta property="og:title" content="<?= e($o['og_title'] ?? 'UniGo — ' . $title) ?>">
  <meta property="og:description" content="<?= e($desc) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
  <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Noto+Sans+Tamil:wght@400;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
  <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Tamil:wght@400;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
</head>
<body class="<?= e($o['body'] ?? '') ?>">
<?php if (setting('announcement_en') !== ''): ?>
  <div class="announce" <?= setting('announcement_ta') !== '' ? 'data-ta="' . e(text_html(setting('announcement_ta'))) . '"' : '' ?>><?= text_html(setting('announcement_en')) ?></div>
<?php endif; ?>
<header class="header">
  <div class="container">
    <a href="<?= e(url('')) ?>" class="brand"><img src="<?= e(asset('img/unigo-logo.png')) ?>" alt="UniGo — by Unicorn Travel & Tourism" width="184" height="44"></a>
    <nav class="nav">
      <a href="<?= e(url('#routes')) ?>" data-i18n="nav.routes">Routes</a>
      <a href="<?= e(url('#services')) ?>" data-i18n="nav.services">Services</a>
      <a href="<?= e(url('#packages')) ?>" data-i18n="nav.packages">Tours</a>
      <a href="<?= e(url('#pilots')) ?>" data-i18n="nav.pilots">Pilots</a>
      <a href="<?= e(url('#contact')) ?>" data-i18n="ft.contact">Contact</a>
      <?php if (setting('utt_nav', '1') === '1'): ?><a class="nav-tickets" href="<?= e(utt_url()) ?>" target="_blank" rel="noopener" data-i18n="nav.tickets">✈ Flight tickets</a><?php endif; ?>
      <?php if ($u && $u['role'] === 'customer'): ?>
        <a href="<?= e(url('my-bookings.php')) ?>" data-i18n="nav.my">My bookings</a>
      <?php elseif ($u && $u['role'] === 'pilot'): ?>
        <a href="<?= e(url('pilot/')) ?>" data-i18n="nav.pilotApp">Pilot app</a>
      <?php else: ?>
        <a href="<?= e(url('login.php')) ?>" data-i18n="btn.login">Log in</a>
      <?php endif; ?>
    </nav>
    <div class="header-actions">
      <button type="button" class="theme-btn" aria-label="Theme: same as device" title="Theme">🌓</button>
      <div class="lang-toggle" aria-label="Language"><button data-lang="en" class="active">EN</button><button data-lang="ta">தமிழ்</button></div>
      <a href="<?= e(url('book.php')) ?>" class="btn btn-gold btn-sm" data-i18n="btn.book">Book now</a>
      <button class="menu-btn" aria-label="Menu">☰</button>
    </div>
  </div>
</header>
<?php
}

function utt_url(): string { return setting('utt_url', (string) cfg('utt_url', 'https://unicorntravelandtourism.com/')); }

/** Flight-ticket advert for Unicorn Travel & Tourism (texts editable in Admin → Website). */
function utt_ad(string $variant = 'wide'): string {
    if (setting('utt_ad_show', '1') !== '1') return '';
    $title = setting('utt_ad_title', 'Flying soon? Book your flight tickets with Unicorn Travel & Tourism');
    $text = setting('utt_ad_text', 'Best fares on domestic & international flights — and get a UniGo coupon for your airport drop & pickup.');
    $btn = setting('utt_ad_button', 'Book flight tickets →');
    $edited = setting('utt_ad_title') !== '';
    return '<a class="utt-ad utt-' . e($variant) . '" href="' . e(utt_url()) . '" target="_blank" rel="noopener sponsored">'
        . '<span class="utt-ad-logo"><img src="' . e(asset('img/utt-logo-wide.webp')) . '" alt="Unicorn Travel & Tourism" loading="lazy"></span>'
        . '<span class="utt-ad-body"><span class="utt-ad-tag">✈ Unicorn Travel &amp; Tourism</span>'
        . '<strong' . ($edited ? '' : ' data-i18n="ad.title"') . '>' . e($title) . '</strong>'
        . '<span class="utt-ad-text"' . ($edited ? '' : ' data-i18n="ad.text"') . '>' . e($text) . '</span>'
        . '<span class="btn btn-gold btn-sm"' . ($edited ? '' : ' data-i18n="ad.btn"') . '>' . e($btn) . '</span></span></a>';
}

function page_foot(): void {
    $u = user();
    $land = val("SELECT value FROM contacts WHERE kind = 'phone' AND active = 1 ORDER BY sort, id LIMIT 1") ?: '04144454653';
    $tel = '+91' . substr(preg_replace('/\D/', '', (string) $land), -10);
    ?>
<footer class="footer">
  <div class="container">
    <div class="grid">
      <div>
        <div class="footer-logo"><img src="<?= e(asset('img/unigo-logo-tagline.png')) ?>" alt="UniGo — இது நம்ம ஊரு டாக்ஸி"></div>
        <p <?= eattr('footer_tag', 'ft.tag') ?>><?= etext('footer_tag', 'Share the ride. Arrive in comfort. The shared-taxi service of Unicorn Travel & Tourism.') ?></p>
      </div>
      <div>
        <h4 data-i18n="ft.services">Services</h4>
        <ul>
          <li><a href="<?= e(url('book.php?type=shared')) ?>" data-i18n="sv.1t">Shared Taxi</a></li>
          <li><a href="<?= e(url('book.php?type=airport')) ?>" data-i18n="sv.2t">Airport Drop & Pickup</a></li>
          <li><a href="<?= e(url('book.php?type=full')) ?>" data-i18n="sv.3t">Private Cab</a></li>
          <li><a href="<?= e(url('#packages')) ?>" data-i18n="sv.4t">Tour Packages</a></li>
        </ul>
      </div>
      <div>
        <h4 data-i18n="ft.company">Company</h4>
        <ul>
          <li><a href="<?= e(utt_url()) ?>" target="_blank" rel="noopener" data-i18n="nav.tickets">✈ Flight tickets (UTT)</a></li>
          <li><a href="<?= e(url('pilot-register.php')) ?>" data-i18n="pi.join">Join as Pilot</a></li>
          <li><a href="<?= e(url('help.php')) ?>" data-i18n="nav.help">Help</a></li>
          <li><a href="<?= e(url('policy.php')) ?>" data-i18n="nav.policy">Cancellation policy</a></li>
          <li><a href="<?= e(url('terms.php')) ?>" data-i18n="nav.terms">Terms</a> · <a href="<?= e(url('privacy.php')) ?>" data-i18n="nav.privacy">Privacy</a></li>
          <li><span data-i18n="nav.forPilots">For Pilots:</span> <a href="<?= e(url('pilot-terms.php')) ?>" data-i18n="nav.terms">Terms</a> · <a href="<?= e(url('pilot-privacy.php')) ?>" data-i18n="nav.privacy">Privacy</a> · <a href="<?= e(url('pilot-cancellation.php')) ?>" data-i18n="nav.cancel">Cancellation</a> · <a href="<?= e(url('pilot-help.php')) ?>" data-i18n="nav.help">Help</a></li>
          <li><a href="<?= e(url('admin/')) ?>" data-i18n="ft.admin">Admin login</a></li>
        </ul>
      </div>
      <div>
        <h4 data-i18n="ft.contact">Contact</h4>
        <?= contact_cards('list') ?>
        <?= hours_note() ?>
      </div>
    </div>
    <div class="footer-bottom">
      <span>© <?= date('Y') ?> UniGo by Unicorn Travel & Tourism. <span data-i18n="ft.rights">All rights reserved.</span></span>
      <span data-i18n="ft.made">Made with ♥ in Tamil Nadu</span>
    </div>
  </div>
</footer>
<?php $cur = basename($_SERVER['SCRIPT_NAME'] ?? ''); $mine = $u && $u['role'] === 'pilot' ? url('pilot/') : url('my-bookings.php'); ?>
<nav class="tabbar" aria-label="App menu">
  <a href="<?= e(url('')) ?>" class="<?= $cur === 'index.php' && !str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/pilot/') ? 'on' : '' ?>"><i>🏠</i><span data-i18n="tb.home">Home</span></a>
  <a href="<?= e(url('book.php')) ?>" class="<?= $cur === 'book.php' ? 'on' : '' ?>"><i>🎫</i><span data-i18n="tb.book">Book</span></a>
  <a href="<?= e($mine) ?>" class="<?= in_array($cur, ['my-bookings.php', 'booking.php'], true) ? 'on' : '' ?>"><i>🧾</i><span data-i18n="tb.trips">My trips</span></a>
  <a href="<?= e(url('help.php')) ?>" class="<?= $cur === 'help.php' ? 'on' : '' ?>"><i>💬</i><span data-i18n="tb.help">Help</span></a>
  <a href="tel:<?= e($tel) ?>"><i>📞</i><span data-i18n="tb.call">Call</span></a>
</nav>
<a class="wa" href="<?= e(wa_link(whatsapp_number(), 'Hi UniGo! I need help with a booking.')) ?>" target="_blank" rel="noopener" aria-label="WhatsApp">
  <svg viewBox="0 0 32 32"><path d="M16 3a13 13 0 0 0-11.2 19.6L3 29l6.6-1.7A13 13 0 1 0 16 3zm0 23.7c-2 0-4-.6-5.7-1.6l-.4-.2-3.9 1 1-3.8-.3-.4A10.7 10.7 0 1 1 16 26.7zm5.9-8c-.3-.2-1.9-1-2.2-1s-.5-.2-.7.2-.8 1-1 1.2-.4.2-.7 0a8.8 8.8 0 0 1-4.4-3.8c-.3-.6.3-.5 1-1.7.1-.2 0-.4 0-.5l-1-2.4c-.3-.6-.5-.5-.7-.5h-.6a1.2 1.2 0 0 0-.9.4 3.7 3.7 0 0 0-1.1 2.7 6.4 6.4 0 0 0 1.3 3.4 14.6 14.6 0 0 0 5.6 5c2.1.9 2.9 1 4 .8a3.4 3.4 0 0 0 2.2-1.6 2.8 2.8 0 0 0 .2-1.6c0-.1-.3-.2-.6-.4z"/></svg>
</a>
<?php if ($u && in_array($u['role'], ['customer', 'pilot'], true)): ?><div id="liveEvents" hidden data-url="<?= e(url('api/events.php')) ?>"></div><?php endif; ?>
<script src="<?= e(asset('js/i18n.js')) ?>"></script>
<script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
<?php
}

/* ---------------- Owner admin ---------------- */

function admin_head(string $title): void {
    $pending = (int) val("SELECT COUNT(*) FROM outbox WHERE channel = 'whatsapp' AND status IN ('pending','failed')");
    $newB = (int) val("SELECT COUNT(*) FROM bookings WHERE status IN ('requested','payment_review')");
    $newP = (int) val("SELECT COUNT(*) FROM pilots WHERE status = 'pending'");
    $newR = (int) val("SELECT COUNT(*) FROM rides WHERE status = 'pending'");
    $cur = basename($_SERVER['SCRIPT_NAME'] ?? '');
    $link = function (string $file, string $label, int $n = 0) use ($cur) {
        return '<a class="' . ($cur === $file ? 'on' : '') . '" href="' . e(url('admin/' . $file)) . '">' . e($label)
            . ($n ? ' <span class="count">' . $n . '</span>' : '') . '</a>';
    };
    ?><!DOCTYPE html>
<html lang="en" data-theme="light"><head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex"><meta name="csrf" content="<?= e(csrf_token()) ?>">
  <title><?= e($title) ?> — UniGo Admin</title>
  <link rel="icon" href="<?= e(asset('img/favicon.png')) ?>" type="image/png">
  <meta name="base" content="<?= e(url('')) ?>">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
</head><body class="admin">
<header class="admin-top">
  <div class="container">
    <a href="<?= e(url('admin/')) ?>" class="brand-light"><img src="<?= e(asset('img/unigo-mark.png')) ?>" alt=""><span>Uni<span class="gold">Go</span> <small>Admin</small></span></a>
    <nav class="admin-nav">
      <?= $link('index.php', 'Bookings', $newB) ?>
      <?= $link('outbox.php', 'Messages', $pending) ?>
      <?= $link('rides.php', 'Pilot rides', $newR) ?>
      <?= $link('pilots.php', 'Pilots', $newP) ?>
      <?= $link('customers.php', 'Customers') ?>
      <?= $link('routes.php', 'Routes & fares') ?>
      <?= $link('packages.php', 'Packages') ?>
      <?= $link('coupons.php', 'Coupons') ?>
      <?= $link('feedback.php', 'Feedback') ?>
      <?= $link('settings.php', 'Website') ?>
      <a class="xl" href="<?= e(url('admin/export.php?what=all')) ?>" title="Download all data as an Excel file">⬇ Excel</a>
      <a href="<?= e(url('logout.php')) ?>">Log out</a>
    </nav>
  </div>
</header>
<main class="container admin-main">
<?= flashes() ?>
<?php
}
function admin_foot(): void {
    echo '</main><script src="' . e(asset('js/app.js')) . '"></script></body></html>';
}

/* ---------------- Maps (Leaflet + OpenStreetMap, free) ---------------- */
function map_assets(): void {
    static $done = false;
    if ($done) return;
    $done = true;
    echo '<link rel="stylesheet" href="' . e(asset('vendor/leaflet/leaflet.css')) . '">'
        . '<script src="' . e(asset('vendor/leaflet/leaflet.js')) . '"></script>'
        . '<script src="' . e(asset('js/map.js')) . '" defer></script>';
}
/** Pop-up map used by the "📍 Map" buttons to choose a pickup / drop point. */
function map_modal(): void {
    ?>
<div id="mapModal" class="map-modal hidden" data-not-found="Place not found — tap the map instead." data-no-gps="Could not get your location. Allow location access or tap the map." data-tap-first="Tap the map to drop the pin first.">
  <div class="map-box">
    <div class="map-head"><strong data-i18n="mp.title">Choose the location</strong><button type="button" class="link" data-map-close aria-label="Close">✕</button></div>
    <div class="inline-btn map-tools">
      <input id="mapSearch" placeholder="Search a place, street or landmark" data-i18n-ph="mp.search">
      <button type="button" class="btn btn-ghost btn-sm" id="mapSearchBtn" data-i18n="mp.find">Find</button>
      <button type="button" class="btn btn-ghost btn-sm" id="mapGps" data-i18n="mp.gps">📡 My location</button>
    </div>
    <div id="mapCanvas" class="map-canvas"></div>
    <p class="small" id="mapStatus"></p>
    <p class="small" data-i18n="mp.help">Tap the map or drag the pin to the exact gate / landmark.</p>
    <div class="map-actions"><button type="button" class="btn btn-ghost" data-map-close data-i18n="mp.cancel">Cancel</button><button type="button" class="btn btn-gold" id="mapOk" data-i18n="mp.ok">Use this location</button></div>
  </div>
</div>
<?php
    map_assets();
}
/** "Open in Google Maps" link (free, no API key) for a point or directions. */
function gmaps_link($lat, $lng, bool $directions = false): string {
    if ($lat === null || $lng === null || $lat === '' || $lng === '') return '';
    return $directions ? 'https://www.google.com/maps/dir/?api=1&destination=' . $lat . ',' . $lng
                       : 'https://www.google.com/maps/search/?api=1&query=' . $lat . ',' . $lng;
}

/** The fair-price rule (Pilot sets a price per seat; fuller car = lower price per seat; passengers may offer more or bargain). */
function fair_price_box(): string {
    $li = '';
    foreach (FAIR_PRICE_EN as $i => $t) $li .= '<li data-i18n="fp.' . ($i + 1) . '">' . e($t) . '</li>';
    return '<details class="fair-box"><summary data-i18n="fp.t">🤝 Fair price rule</summary><ol>' . $li . '</ol></details>';
}

/** Safety buttons shown during a trip. */
function sos_bar(): string {
    $land = '';
    foreach (contacts() as $c) if ($c['kind'] === 'phone') { $land = $c['value']; break; }
    return '<div class="sos-bar"><a class="btn btn-danger" href="tel:112">🆘 <span data-i18n="bv.sos">Emergency 112</span></a>'
        . ($land ? '<a class="btn btn-ghost" href="tel:' . e(digits_intl($land) ? '+' . digits_intl($land) : $land) . '">📞 <span data-i18n="bv.callUs">Call UniGo</span></a>' : '')
        . '<a class="btn btn-ghost" href="https://wa.me/' . e(whatsapp_number()) . '" target="_blank" rel="noopener">💬 WhatsApp</a></div>';
}

/** Working-hours line (landline 9 AM – 7 PM, email after hours). Editable in Admin → Website. */
const HOURS_NOTE = 'Call us 9 AM – 7 PM on our landline +91 4144 454653. Outside working hours, please email us — we reply the next morning.';
function hours_note(bool $html = true): string {
    $en = setting('hours_en') !== '' ? setting('hours_en') : HOURS_NOTE;
    if (!$html) return $en;
    $ta = setting('hours_ta') !== '' ? setting('hours_ta') : 'காலை 9 – மாலை 7 மணி வரை எங்க லேண்ட்லைன் +91 4144 454653-ல் கூப்பிடுங்க. வேலை நேரத்திற்குப் பிறகு இமெயில் அனுப்புங்க — மறுநாள் காலை பதிலளிப்போம்.';
    return '<p class="hours-note" data-ta="' . e('🕘 ' . $ta) . '">🕘 ' . e($en) . '</p>';
}

/** Moving ad strip: best airport prices (struck → offer price) + UTT services + owner's own lines. */
function ads_ticker(): string {
    if (setting('ticker_show', '1') !== '1') return '';
    $items = [];
    $best = [];
    foreach (active_routes() as $r) {
        $isAir = str_contains(strtolower($r['from_place'] . $r['to_place']), 'airport');
        if (!$isAir || !($p = route_price($r, 'airport'))) continue;
        $town = str_contains(strtolower($r['from_place']), 'airport') ? $r['to_place'] : $r['from_place'];
        $best[] = [$p['saving'], $town, $p];
    }
    $home = ['lalpet' => 0, 'chidambaram' => 1, 'kattumannarkoil' => 2, 'sethiathope' => 3, 'bhuvanagiri' => 4];
    usort($best, fn($a, $b) => ($home[strtolower($a[1])] ?? 9) <=> ($home[strtolower($b[1])] ?? 9) ?: $b[0] <=> $a[0]);
    foreach (array_slice($best, 0, 8) as [, $town, $p]) {
        $items[] = '<a href="' . e(url('book.php?type=airport&town=' . rawurlencode($town))) . '">✈ Chennai Airport ⇄ ' . e($town) . ' '
            . ($p['saving'] >= 10 ? '<s>' . money($p['list']) . '</s> ' : '') . '<b>' . money($p['pay']) . '</b><small data-i18n="tk.seat">/seat</small></a>';
    }
    $items[] = '<a class="tk-utt" href="' . e(utt_url()) . '" target="_blank" rel="noopener sponsored" data-i18n="tk.utt">🌍 Unicorn Travel &amp; Tourism — flights, hotels, trains, buses, visa, passport, Hajj &amp; Umrah</a>';
    foreach (preg_split('/\R/', setting('ticker_en')) as $line) if (trim($line) !== '') $items[] = '<span>' . e(trim($line)) . '</span>';
    $row = implode('<i>•</i>', $items);
    return '<div class="ticker" aria-label="Offers"><div class="ticker-track">' . $row . '<i>•</i>' . $row . '<i>•</i></div></div>';
}

/** Reason drop-down for cancellations (+ a box for their own words). Labels switch to Tamil with the site language. */
function reason_select(array $list, string $prefix, bool $required = true): string {
    $h = '<div class="field"><label data-i18n="cr.label">Reason</label><select name="reason_key"' . ($required ? ' required' : '') . '><option value="" data-i18n="cr.choose">— Choose a reason —</option>';
    foreach ($list as $k => [$en]) $h .= '<option value="' . e($k) . '" data-i18n="' . $prefix . '.' . e($k) . '">' . e($en) . '</option>';
    return $h . '</select></div><div class="field"><label data-i18n="cr.more">More details (needed for “Other”)</label><input name="reason" maxlength="180"></div>';
}
