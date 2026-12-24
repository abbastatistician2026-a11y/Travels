<?php
require __DIR__ . '/inc/bootstrap.php';

$packages = items('package');
$visas = items('visa');
$umrahs = items('umrah');
$cats = [];
foreach ($packages as $p) if ($p['category'] !== '') $cats[slug($p['category'])] = $p['category'];
$wa = whatsapp_number();
$emails = contacts_of('email');
$insta = contacts_of('instagram')[0] ?? null;
$locations = contacts_of('location');
$logo = media(st('logo'));
$sent = get('sent');

// Tamil shown under the fixed English words on this page.
const HOME_TA = [
    'Flights' => 'விமானம்',
    'Hotels' => 'ஹோட்டல்',
    'Train' => 'ரயில்',
    'Bus' => 'பஸ்',
    'Visa &amp; Passport' => 'விசா, பாஸ்போர்ட்',
    'Hajj &amp; Umrah' => 'ஹஜ், உம்ரா',
    'Holidays' => 'சுற்றுலா',
    'Departure City' => 'புறப்படும் ஊர்',
    'Destination City' => 'போகும் ஊர்',
    'Journey Date' => 'பயண தேதி',
    'Class &amp; Passengers' => 'வகுப்பு, பயணிகள்',
    'City / Hotel' => 'ஊர் / ஹோட்டல்',
    'Check-in' => 'அறைக்கு வரும் தேதி',
    'Check-out' => 'அறை காலி செய்யும் தேதி',
    'Rooms &amp; Guests' => 'அறைகள், ஆட்கள்',
    'Destination' => 'போகும் இடம்',
    'Holiday Style' => 'எந்த மாதிரி சுற்றுலா',
    'Travel Date' => 'பயண தேதி',
    'Approx Budget' => 'தோராய பட்ஜெட்',
    'Country of Travel' => 'போகும் நாடு',
    'Assistance Type' => 'என்ன உதவி',
    'Applicants' => 'எத்தனை பேர்',
    'Planned Travel Date' => 'பயணம் போகும் தேதி',
    'Boarding Station' => 'ஏறும் ஸ்டேஷன்',
    'Destination Station' => 'இறங்கும் ஸ்டேஷன்',
    'Service &amp; Quota' => 'வகுப்பு, கோட்டா',
    'Boarding Location' => 'ஏறும் இடம்',
    'Departure Date' => 'புறப்படும் தேதி',
    'Coach Preference' => 'எந்த பஸ்',
    'Umrah Package' => 'உம்ரா பேக்கேஜ்',
    'Departure Airport' => 'புறப்படும் ஏர்போர்ட்',
    'Planned Month' => 'எந்த மாதம்',
    'Room Sharing' => 'அறை பகிர்வு',
];

function enquire_btn(string $service, string $title, string $label, string $cls): string {
    return '<button type="button" onclick="openCallbackModal(' . e(json_encode($title)) . ', ' . e(json_encode($service)) . ')" class="' . e($cls) . '">' . $label . '</button>';
}
?><!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e(st('seo_title')) ?></title>
  <meta name="description" content="<?= e(st('seo_description')) ?>">
  <meta name="csrf" content="<?= e(csrf_token()) ?>">
  <link rel="canonical" href="<?= e(url('')) ?>">
  <meta property="og:title" content="<?= e(st('seo_title')) ?>">
  <meta property="og:description" content="<?= e(st('seo_description')) ?>">
  <meta property="og:type" content="website">
  <meta property="og:url" content="<?= e(url('')) ?>">
  <meta property="og:image" content="<?= e(url('assets/img/utt-logo-wide.webp')) ?>">
  <link rel="icon" type="image/png" sizes="64x64" href="<?= e(url('assets/img/favicon.png')) ?>">
  <link rel="apple-touch-icon" href="<?= e(url('assets/img/apple-touch-icon.png')) ?>">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800;900&family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" referrerpolicy="no-referrer" />
  <!-- Pre-built Tailwind styles (see tools/tailwind.config.js) -->
  <link rel="stylesheet" href="<?= e(url('assets/css/tailwind.css')) ?>?v=<?= filemtime(ROOT . '/assets/css/tailwind.css') ?>">
  <script>
    if (localStorage.getItem('theme') === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
      document.documentElement.classList.add('dark');
    } else { document.documentElement.classList.remove('dark'); }
  </script>
  <link rel="stylesheet" href="<?= e(url('assets/css/utt.css')) ?>?v=<?= filemtime(ROOT . '/assets/css/utt.css') ?>">
  <script type="application/ld+json"><?= json_encode([
      '@context' => 'https://schema.org', '@type' => 'TravelAgency', 'name' => 'Unicorn Travel & Tourism',
      'url' => url(''), 'logo' => url('assets/img/utt-logo-wide.webp'), 'description' => st('seo_description'),
      'telephone' => '+' . digits_intl($wa), 'email' => $emails[0]['value'] ?? st('holidays_email'),
      'address' => ['@type' => 'PostalAddress', 'streetAddress' => 'Main Road', 'addressLocality' => 'Lalpet', 'addressRegion' => 'Tamil Nadu', 'postalCode' => '608301', 'addressCountry' => 'IN'],
      'sameAs' => array_map('contact_href', contacts_of('instagram', 'facebook', 'youtube', 'x', 'linkedin')),
  ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
</head>

<body class="bg-slate-50 dark:bg-brand-deepDark text-slate-800 dark:text-slate-100 font-sans antialiased selection:bg-brand-cyan selection:text-white custom-scroll">

<?php if (st('announcement') !== ''): ?>
  <div class="bg-gradient-sunset text-white text-center text-xs sm:text-sm font-bold py-2 px-4"><?= stx('announcement') ?></div>
<?php endif; ?>

<!-- TOP BAR -->
<div class="bg-brand-navy text-slate-300 text-xs py-2.5 px-4 border-b border-brand-royalLight/40">
  <div class="max-w-7xl mx-auto flex flex-col md:flex-row justify-between items-center gap-2.5">
    <div class="flex flex-wrap items-center justify-center md:justify-start gap-3 sm:gap-4 text-[11px] sm:text-xs">
      <span class="inline-flex items-center gap-1.5 font-bold text-brand-cyan"><i class="fa-solid fa-gem text-brand-sunset text-xs"></i><span><?= e(st('topbar_label')) ?></span></span>
      <?php if (st('partner_short') !== ''): ?>
        <span class="text-slate-600 hidden sm:inline">|</span>
        <span class="inline-flex items-center gap-1.5 text-slate-300"><i class="fa-solid fa-handshake text-brand-amber"></i><span><?= e(st('partner_short')) ?></span></span>
      <?php endif; ?>
      <?php foreach (array_slice($emails, 0, 1) as $c): ?>
        <span class="text-slate-600 hidden lg:inline">|</span>
        <a href="<?= e(contact_href($c)) ?>" class="hidden lg:inline-flex items-center gap-1.5 text-slate-300 hover:text-brand-cyan transition-colors"><i class="fa-solid fa-umbrella-beach text-brand-sunset"></i><span><?= e($c['value']) ?></span></a>
      <?php endforeach; ?>
    </div>
    <div class="flex items-center flex-wrap justify-center gap-3 text-[11px] sm:text-xs">
      <?php foreach (array_slice($emails, 1, 1) as $c): ?>
        <a href="<?= e(contact_href($c)) ?>" class="hidden xl:inline-flex items-center gap-1 text-slate-300 hover:text-brand-cyan transition-colors"><i class="fa-solid fa-passport text-emerald-400"></i><span><?= e($c['value']) ?></span></a>
      <?php endforeach; ?>
      <a href="<?= e(wa_link($wa, 'Hello Unicorn Travel & Tourism, I would like to plan a journey')) ?>" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 font-bold text-emerald-400 hover:text-emerald-300 transition-colors"><i class="fa-brands fa-whatsapp text-sm"></i><span><?= e(show_phone(digits_intl($wa))) ?></span></a>
      <?php foreach (contacts_of('instagram', 'facebook', 'youtube', 'x', 'linkedin') as $c): ?>
        <a href="<?= e(contact_href($c)) ?>" target="_blank" rel="noopener" class="text-slate-300 hover:text-pink-400 transition-colors" title="<?= e($c['label'] ?: CONTACT_KINDS[$c['kind']]) ?>"><i class="<?= e(fa_contact($c['kind'])) ?> text-sm"></i></a>
      <?php endforeach; ?>
      <?php if (on('show_currency')): ?>
      <div class="inline-flex items-center gap-1 bg-white/10 dark:bg-brand-surfaceDark px-2 py-0.5 rounded-lg border border-white/15">
        <i class="fa-solid fa-coins text-[10px] text-brand-amber"></i>
        <select id="currencySelector" onchange="switchCurrency(this.value)" class="bg-transparent text-white text-[11px] font-bold border-none focus:outline-none cursor-pointer" aria-label="Currency">
          <option value="INR" class="bg-brand-navy text-white">INR (₹)</option>
          <option value="OMR" class="bg-brand-navy text-white">OMR (ر.ع.)</option>
          <option value="AED" class="bg-brand-navy text-white">AED (د.إ)</option>
          <option value="SAR" class="bg-brand-navy text-white">SAR (﷼)</option>
          <option value="USD" class="bg-brand-navy text-white">USD ($)</option>
        </select>
      </div>
      <?php endif; ?>
      <button id="themeToggleBtn" onclick="toggleTheme()" aria-label="Toggle Theme" class="p-1 rounded-lg text-slate-300 hover:text-white hover:bg-white/10 transition-colors">
        <i id="themeSunIcon" class="fa-solid fa-sun text-brand-amber hidden"></i><i id="themeMoonIcon" class="fa-solid fa-moon text-brand-cyan"></i>
      </button>
    </div>
  </div>
</div>

<!-- HEADER -->
<header class="sticky top-0 z-40 bg-white/95 dark:bg-brand-navy/95 backdrop-blur-md border-b border-slate-200/80 dark:border-brand-royalLight/30 shadow-sm transition-all duration-300">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="flex items-center justify-between h-20">
      <a href="<?= e(url('')) ?>" class="flex items-center gap-3.5 group">
        <div class="w-14 h-14 sm:w-16 sm:h-16 flex-shrink-0 transition-transform duration-300 group-hover:scale-105 flex items-center justify-center">
          <img src="<?= e($logo) ?>" alt="Unicorn Travel & Tourism logo" class="w-full h-full object-contain rounded-xl drop-shadow-md">
        </div>
        <div class="flex flex-col">
          <span class="font-display font-black text-2xl sm:text-3xl tracking-tight text-brand-royal dark:text-white leading-none">UNICORN</span>
          <span class="text-[10px] sm:text-[11px] font-extrabold tracking-[0.28em] text-brand-cyan uppercase mt-1">TRAVEL &amp; TOURISM</span>
        </div>
      </a>
      <nav class="hidden lg:flex items-center space-x-6 text-sm font-bold text-slate-700 dark:text-slate-200">
        <a href="#booking-engine" class="hover:text-brand-royal dark:hover:text-brand-cyan transition-colors">Booking Desk</a>
        <?php if (on('bus_show')): ?><a href="<?= e(url('bus.php')) ?>" class="flex items-center gap-1.5 hover:text-brand-royal dark:hover:text-brand-cyan transition-colors"><i class="fa-solid fa-bus text-brand-sunset text-xs"></i><span>Bus tickets</span></a><?php endif; ?>
        <a href="#destinations" class="hover:text-brand-royal dark:hover:text-brand-cyan transition-colors">Holiday Packages</a>
        <?php if (on('reel_show')): ?><a href="#video-reels" class="flex items-center gap-1.5 hover:text-brand-royal dark:hover:text-brand-cyan transition-colors"><i class="fa-solid fa-play text-brand-sunset text-xs"></i><span>Reel</span></a><?php endif; ?>
        <a href="#visa-desk" class="hover:text-brand-royal dark:hover:text-brand-cyan transition-colors">Visa</a>
        <?php if (on('umrah_show')): ?><a href="#umrah-sanctuary" class="flex items-center gap-1.5 text-brand-sunset hover:text-brand-amber transition-colors"><i class="fa-solid fa-kaaba text-xs"></i><span>Umrah</span></a><?php endif; ?>
        <?php if (on('unigo_show')): ?><a href="<?= e(unigo_link()) ?>" target="_blank" rel="noopener" class="flex items-center gap-1.5 text-amber-600 dark:text-brand-amber hover:opacity-80"><i class="fa-solid fa-taxi text-xs"></i><span>UniGo Taxi</span></a><?php endif; ?>
        <a href="#contact" class="hover:text-brand-royal dark:hover:text-brand-cyan transition-colors">Contact</a>
      </nav>
      <div class="hidden sm:flex items-center gap-3">
        <button onclick="openCallbackModal('Fast General Inquiry', 'callback')" class="bg-gradient-sunset hover:brightness-105 text-white px-5 py-2.5 rounded-xl text-xs font-black uppercase tracking-wider shadow-glow-sunset transition-all active:scale-95 flex items-center gap-2">
          <i class="fa-solid fa-phone-volume"></i><span>Request Callback</span>
        </button>
      </div>
      <button id="mobileMenuToggle" aria-label="Toggle navigation" class="lg:hidden p-2 text-brand-royal dark:text-white rounded-lg hover:bg-slate-100 dark:hover:bg-brand-surfaceDark focus:outline-none"><i class="fa-solid fa-bars text-xl"></i></button>
    </div>
  </div>
  <div id="mobileDrawer" class="hidden lg:hidden bg-white dark:bg-brand-navy border-b border-slate-200 dark:border-brand-royalLight/30 px-6 py-5 space-y-3.5 shadow-xl">
    <a href="#booking-engine" onclick="toggleMobileDrawer()" class="block text-slate-800 dark:text-slate-100 font-bold py-1">Booking Desk (Flights, Trains, Buses)</a>
    <?php if (on('bus_show')): ?><a href="<?= e(url('bus.php')) ?>" class="block text-brand-sunset font-black py-1"><i class="fa-solid fa-bus text-xs"></i> Book Bus Tickets</a><?php endif; ?>
    <?php if (on('train_show')): ?><a href="<?= e(url('train.php')) ?>" class="block text-brand-sunset font-black py-1"><i class="fa-solid fa-train-subway text-xs"></i> Book Train Tickets</a><?php endif; ?>
    <?php if (on('flight_show')): ?><a href="<?= e(url('flight.php')) ?>" class="block text-brand-sunset font-black py-1"><i class="fa-solid fa-plane text-xs"></i> Book Flight Tickets</a><?php endif; ?>
    <a href="#destinations" onclick="toggleMobileDrawer()" class="block text-slate-800 dark:text-slate-100 font-bold py-1">Curated Holiday Packages</a>
    <?php if (on('reel_show')): ?><a href="#video-reels" onclick="toggleMobileDrawer()" class="block text-brand-sunset font-bold py-1"><i class="fa-solid fa-play text-xs"></i> Experience Reel</a><?php endif; ?>
    <a href="#visa-desk" onclick="toggleMobileDrawer()" class="block text-slate-800 dark:text-slate-100 font-bold py-1">Visa Application Support</a>
    <?php if (on('umrah_show')): ?><a href="#umrah-sanctuary" onclick="toggleMobileDrawer()" class="block text-brand-sunset font-black py-1"><i class="fa-solid fa-kaaba text-xs"></i> Umrah Desk</a><?php endif; ?>
    <?php if (on('unigo_show')): ?><a href="<?= e(unigo_link()) ?>" target="_blank" rel="noopener" class="block text-amber-600 dark:text-brand-amber font-black py-1"><i class="fa-solid fa-taxi text-xs"></i> UniGo Airport Taxi</a><?php endif; ?>
    <a href="#about-us" onclick="toggleMobileDrawer()" class="block text-slate-800 dark:text-slate-100 font-bold py-1">About Us</a>
    <a href="#contact" onclick="toggleMobileDrawer()" class="block text-slate-800 dark:text-slate-100 font-bold py-1">Contact</a>
    <div class="pt-3 border-t border-slate-100 dark:border-brand-royalLight/20">
      <a href="<?= e(wa_link($wa, 'Hello Unicorn Travel, I would like to plan a trip')) ?>" target="_blank" rel="noopener" class="w-full bg-emerald-600 hover:bg-emerald-500 text-white font-black py-3 rounded-xl text-xs uppercase tracking-wider flex items-center justify-center gap-2 shadow-md">
        <i class="fa-brands fa-whatsapp text-base"></i><span>WhatsApp: <?= e(show_phone(digits_intl($wa))) ?></span></a>
    </div>
  </div>
</header>

<?php if (on('ticker_show') && lines('ticker')): $tk = implode('<i>•</i>', array_map('e', lines('ticker'))); ?>
<div class="utt-ticker" aria-label="Offers"><div class="utt-ticker-track"><span><?= $tk ?></span><i>•</i><span><?= $tk ?></span><i>•</i></div></div>
<?php endif; ?>
<main>
<!-- HERO + BOOKING DESK -->
<section class="relative overflow-hidden pt-12 pb-20 lg:pt-16 lg:pb-28 hero-mesh bg-slate-50 dark:bg-brand-deepDark transition-colors">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <?php if ($sent !== ''): ?>
      <div class="max-w-3xl mx-auto mb-6 p-4 rounded-2xl bg-emerald-500/15 border border-emerald-500/30 text-emerald-800 dark:text-emerald-300 text-sm"><i class="fa-solid fa-circle-check"></i> Thank you! Your enquiry <strong><?= e($sent) ?></strong> was sent to our team. We'll contact you shortly.<span class="ta">நன்றி! உங்கள் கோரிக்கை கிடைத்தது. விரைவில் அழைக்கிறோம்.</span></div>
    <?php endif; ?>
    <div class="text-center max-w-3xl mx-auto space-y-4 mb-10">
      <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-white dark:bg-brand-surfaceDark border border-brand-cyan/30 shadow-sm text-brand-royal dark:text-brand-cyan text-xs font-black uppercase tracking-wider">
        <i class="fa-solid fa-globe text-brand-sunset"></i><span><?= e(st('hero_badge')) ?></span>
      </div>
      <h1 class="text-4xl sm:text-5xl lg:text-6xl font-display font-black text-brand-navy dark:text-white tracking-tight leading-tight">
        <?= e(st('hero_title')) ?> <br class="hidden sm:inline">
        <span class="bg-gradient-to-r from-brand-royal via-brand-cyan to-brand-sunset bg-clip-text text-transparent"><?= e(st('hero_highlight')) ?></span>
      </h1>
      <p class="text-slate-600 dark:text-slate-300 text-sm sm:text-base leading-relaxed max-w-2xl mx-auto"><?= stx('hero_text') ?></p>
    </div>

    <div id="booking-engine" class="max-w-5xl mx-auto bg-white dark:bg-brand-navy border border-slate-200 dark:border-brand-royalLight/40 rounded-3xl shadow-card-lux p-4 sm:p-6 lg:p-8 transition-all">
      <div class="flex flex-wrap items-center gap-2 pb-3 mb-6 border-b border-slate-200 dark:border-brand-royalLight/30">
        <?php foreach ([['flight', 'fa-plane-departure text-brand-cyan', 'Flights'], ['hotel', 'fa-hotel text-brand-sunset', 'Hotels'],
                        ['train', 'fa-train-subway text-brand-cyan', 'Train'], ['bus', 'fa-bus text-brand-sunset', 'Bus'], ['visa', 'fa-passport text-emerald-400', 'Visa &amp; Passport'],
                        ['umrah', 'fa-kaaba text-brand-amber', 'Hajj &amp; Umrah'], ['packages', 'fa-umbrella-beach text-brand-sunset', 'Holidays']] as $i => [$k, $ic, $l]): ?>
          <button type="button" onclick="switchSearchTab('<?= $k ?>')" id="tab-btn-<?= $k ?>" class="booking-tab px-4 py-2.5 rounded-xl font-bold text-xs sm:text-sm flex items-center gap-2 transition-all whitespace-nowrap <?= $i === 0 ? 'bg-brand-royal text-white shadow-md' : 'text-slate-600 dark:text-slate-300 hover:text-brand-royal dark:hover:text-white' ?>">
            <i class="fa-solid <?= $ic ?>"></i><span class="text-left"><?= $l ?><span class="ta"><?= HOME_TA[$l] ?? '' ?></span></span></button>
        <?php endforeach; ?>
      </div>

      <form id="bookingSearchForm" onsubmit="handleSearchSubmit(event)" class="space-y-4">
        <?php
        $field = function (string $label, string $icon, string $input) {
            return '<div class="bg-slate-50 dark:bg-brand-surfaceDark border border-slate-200 dark:border-brand-royalLight/30 rounded-2xl p-3">'
                . '<label class="block text-[11px] uppercase tracking-wider text-slate-500 dark:text-slate-400 font-bold">' . $label . (isset(HOME_TA[$label]) ? '<span class="ta">' . HOME_TA[$label] . '</span>' : '') . '</label>'
                . '<div class="flex items-center gap-2 mt-1"><i class="' . $icon . ' text-sm"></i>' . $input . '</div></div>';
        };
        $inp = 'w-full bg-transparent text-slate-800 dark:text-white font-bold text-sm focus:outline-none';
        $text = fn($id, $label, $ph, $value = '', $find = '') => '<input type="text" id="' . $id . '" data-label="' . e($label) . '" value="' . e($value) . '" placeholder="' . e($ph) . '" class="' . $inp . '"' . ($find ? ' data-place="' . $find . '" autocomplete="off" maxlength="80"' : '') . '>';
        $date = fn($id, $label) => '<input type="date" id="' . $id . '" min="' . date('Y-m-d') . '" data-label="' . e($label) . '" class="' . $inp . '">';
        $sel = function ($id, $label, array $opts) use ($inp) {
            $h = '<select id="' . $id . '" data-label="' . e($label) . '" class="' . $inp . ' cursor-pointer">';
            foreach ($opts as $o) $h .= '<option class="dark:bg-brand-navy">' . e($o) . '</option>';
            return $h . '</select>';
        };
        ?>
        <div id="tab-panel-flight" class="tab-panel grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
          <?= $field('Departure City', 'fa-solid fa-location-dot text-brand-cyan', $text('flightFrom', 'From', 'City, airport or code', 'Chennai (MAA)', 'air')) ?>
          <?= $field('Destination City', 'fa-solid fa-plane-arrival text-brand-sunset', $text('flightTo', 'To', 'City, airport or code', '', 'air')) ?>
          <?= $field('Journey Date', 'fa-regular fa-calendar-days text-brand-cyan', $date('flightDate', 'Date')) ?>
          <?= $field('Class &amp; Passengers', 'fa-solid fa-user-group text-brand-sunset', $sel('flightClass', 'Passengers', ['1 Adult, Economy', '2 Adults, Economy', 'Family (2 Adults + Children)', 'Business / VIP Class'])) ?>
          <div class="sm:col-span-2 lg:col-span-4 flex items-center gap-4 text-xs text-slate-600 dark:text-slate-300 font-bold">
            <label class="flex items-center gap-1.5"><input type="radio" name="trip" value="One way" checked class="accent-brand-royal"> One way · ஒரு வழி</label>
            <label class="flex items-center gap-1.5"><input type="radio" name="trip" value="Round trip" class="accent-brand-royal"> Round trip · போய் வர</label>
            <span id="returnWrap" class="hidden items-center gap-1.5">Return: <input type="date" id="flightReturn" min="<?= date('Y-m-d') ?>" data-label="Return date" class="bg-transparent border-b border-slate-300 dark:border-brand-royalLight/40 focus:outline-none"></span>
          </div>
        </div>
        <div id="tab-panel-hotel" class="tab-panel hidden grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
          <?= $field('City / Hotel', 'fa-solid fa-hotel text-brand-cyan', $text('hotelCity', 'City / hotel', 'Chennai / Makkah / Dubai')) ?>
          <?= $field('Check-in', 'fa-regular fa-calendar-days text-brand-sunset', $date('hotelIn', 'Check-in')) ?>
          <?= $field('Check-out', 'fa-regular fa-calendar-days text-brand-cyan', $date('hotelOut', 'Check-out')) ?>
          <?= $field('Rooms &amp; Guests', 'fa-solid fa-bed text-brand-sunset', $sel('hotelRooms', 'Rooms', ['1 Room, 2 Adults', '1 Room, 1 Adult', '2 Rooms, Family', 'Group (3+ rooms)'])) ?>
        </div>
        <div id="tab-panel-packages" class="tab-panel hidden grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
          <?= $field('Destination', 'fa-solid fa-map-location-dot text-brand-cyan', $sel('pkgDestination', 'Destination', array_merge(array_column($packages, 'title'), ['Other / Custom destination']))) ?>
          <?= $field('Holiday Style', 'fa-solid fa-compass text-brand-sunset', $sel('pkgStyle', 'Style', ['Family Leisure & Sightseeing', 'Honeymoon & Couple Getaway', 'Corporate & Group Tour', 'Custom Tailor-Made Plan'])) ?>
          <?= $field('Travel Date', 'fa-regular fa-calendar-days text-brand-cyan', $date('pkgDate', 'Travel date')) ?>
          <?= $field('Approx Budget', 'fa-solid fa-wallet text-brand-sunset', $sel('pkgBudget', 'Budget', ['Comfort Economy', 'Premium 4-Star Experience', 'Luxury 5-Star VIP'])) ?>
        </div>
        <div id="tab-panel-visa" class="tab-panel hidden grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
          <?= $field('Country of Travel', 'fa-solid fa-globe text-brand-cyan', $sel('visaCountry', 'Country', array_values(array_unique(array_merge(['Europe (Schengen)', 'New Zealand', 'UAE', 'Saudi Arabia', 'Oman', 'Qatar', 'Kuwait', 'Bahrain'], array_column($visas, 'title'), ['Passport (India)', 'Other country']))))) ?>
          <?= $field('Assistance Type', 'fa-solid fa-file-signature text-brand-sunset', $sel('visaServiceType', 'Assistance', ['Visa — full end-to-end filing', 'Visa — documents & appointment', 'Passport — new', 'Passport — renewal / Tatkal', 'Travel insurance & hotel vouchers'])) ?>
          <?= $field('Applicants', 'fa-solid fa-users text-brand-cyan', $sel('visaApplicants', 'Applicants', ['1 Applicant', '2 Applicants (Couple)', 'Family Application'])) ?>
          <?= $field('Planned Travel Date', 'fa-regular fa-calendar-days text-emerald-400', $date('visaDate', 'Travel date')) ?>
        </div>
        <div id="tab-panel-train" class="tab-panel hidden grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
          <?= $field('Boarding Station', 'fa-solid fa-train text-brand-cyan', $text('trainFrom', 'From', 'Station name or code', 'MGR Chennai Central (MAS)', 'rail')) ?>
          <?= $field('Destination Station', 'fa-solid fa-map-pin text-brand-sunset', $text('trainTo', 'To', 'Station name or code', '', 'rail')) ?>
          <?= $field('Journey Date', 'fa-regular fa-calendar-days text-brand-cyan', $date('trainDate', 'Date')) ?>
          <?= $field('Service &amp; Quota', 'fa-solid fa-ticket text-brand-sunset', $sel('trainClass', 'Class', ['Vande Bharat Express (Chair Car / Exec)', 'AC 3-Tier / 2-Tier Express', 'Sleeper Class', 'Tatkal / Premium Berth Assistance'])) ?>
        </div>
        <div id="tab-panel-bus" class="tab-panel hidden grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
          <?= $field('Boarding Location', 'fa-solid fa-bus text-brand-cyan', $text('busFrom', 'From', 'Town, area or PIN code', 'Chidambaram, Tamil Nadu', 'bus')) ?>
          <?= $field('Destination City', 'fa-solid fa-map-pin text-brand-sunset', $text('busTo', 'To', 'Town, area or PIN code', '', 'bus')) ?>
          <?= $field('Departure Date', 'fa-regular fa-calendar-days text-brand-cyan', $date('busDate', 'Date')) ?>
          <?= $field('Coach Preference', 'fa-solid fa-shield text-brand-sunset', $sel('busType', 'Coach', ['AC Multi-Axle Sleeper', 'AC Sleeper (2+1)', 'Non-AC Sleeper', 'Any available'])) ?>
        </div>
        <div id="tab-panel-umrah" class="tab-panel hidden grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
          <?= $field('Umrah Package', 'fa-solid fa-kaaba text-brand-amber', $sel('umrahType', 'Package', array_merge(['Hajj package'], array_column($umrahs, 'title'), ['Ramadan Special Umrah', 'Private Family Customized Umrah']))) ?>
          <?= $field('Departure Airport', 'fa-solid fa-plane-departure text-brand-cyan', $sel('umrahCity', 'Departure', ['Chennai (MAA) / Trichy (TRZ)', 'Bengaluru (BLR) / Hyderabad (HYD)', 'Muscat (MCT) - via Israh Holidays'])) ?>
          <?= $field('Planned Month', 'fa-regular fa-calendar-check text-brand-sunset', $sel('umrahMonth', 'Month', ['Upcoming 30 Days', "Rajab & Sha'ban Season", 'Holy Ramadan Departures', 'Post-Hajj Season'])) ?>
          <?= $field('Room Sharing', 'fa-solid fa-bed text-brand-amber', $sel('umrahRoom', 'Room', ['Quad Sharing (Economy)', 'Triple Sharing', 'Double Room (Couples / 2 Persons)'])) ?>
        </div>
        <div class="pt-3 flex flex-col sm:flex-row items-center justify-between gap-4 border-t border-slate-100 dark:border-brand-royalLight/20">
          <div class="flex items-center gap-4 text-xs text-slate-500 dark:text-slate-400">
            <span class="flex items-center gap-1.5"><i class="fa-solid fa-circle-check text-emerald-500"></i> <span>Best fares checked for you<span class="ta">நல்ல கட்டணம் பார்த்துத் தருவோம்</span></span></span>
            <span class="flex items-center gap-1.5"><i class="fa-solid fa-circle-check text-emerald-500"></i> <span>Personal Care<span class="ta">நேரடி கவனிப்பு</span></span></span>
          </div>
          <button type="submit" class="w-full sm:w-auto px-8 py-3.5 bg-gradient-sunset hover:brightness-105 text-white font-black rounded-xl text-xs uppercase tracking-wider shadow-glow-sunset transition-all active:scale-95 flex items-center justify-center gap-2">
            <i class="fa-solid fa-paper-plane"></i><span id="searchBtnLabel">Get Flight Fares · கட்டணம் கேள்</span></button>
        </div>
      </form>
    </div>
  </div>
</section>

<?php if (on('help_show')): ?>
<!-- ONE CALL BOOKS EVERYTHING -->
<section class="py-10 bg-white dark:bg-brand-navy border-y border-slate-200 dark:border-brand-royalLight/30">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid lg:grid-cols-3 gap-6 items-center">
    <div class="lg:col-span-1 space-y-3 text-center lg:text-left">
      <span class="text-[11px] font-black uppercase tracking-widest text-brand-sunset">Need help? We book for you</span><span class="ta">உதவி வேண்டுமா? நாங்களே புக் செய்து தருகிறோம்</span>
      <h2 class="text-2xl sm:text-3xl font-display font-black text-brand-navy dark:text-white"><?= e(st('help_title')) ?></h2>
      <p class="text-sm text-slate-600 dark:text-slate-300"><?= stx('help_text') ?></p>
      <div class="flex flex-wrap gap-3 justify-center lg:justify-start">
        <a href="tel:<?= e(preg_replace('/[^\d+]/', '', st('help_phone'))) ?>" class="px-5 py-3 rounded-xl bg-gradient-sunset text-white font-black text-xs uppercase tracking-wider shadow-glow-sunset flex items-center gap-2"><i class="fa-solid fa-phone"></i> Call <?= e(show_phone(st('help_phone'))) ?></a>
        <?= enquire_btn('callback', 'Callback request', '<i class="fa-solid fa-envelope"></i> <span>Email / callback</span>', 'px-5 py-3 rounded-xl bg-brand-navy dark:bg-white text-white dark:text-brand-navy font-bold text-xs uppercase tracking-wider flex items-center gap-2') ?>
      </div>
    </div>
    <ul class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-3">
      <?php // Cabs have their own UniGo card, so they are not listed here. Icon follows the words in each line.
      $ico = fn($l) => match (true) { (bool) preg_match('/flight|air/i', $l) => 'fa-plane', (bool) preg_match('/hotel/i', $l) => 'fa-hotel',
          (bool) preg_match('/train/i', $l) => 'fa-train-subway', (bool) preg_match('/bus/i', $l) => 'fa-bus', (bool) preg_match('/passport/i', $l) => 'fa-id-card',
          (bool) preg_match('/visa/i', $l) => 'fa-passport', (bool) preg_match('/hajj|umrah/i', $l) => 'fa-kaaba', default => 'fa-circle-check' };
      foreach (array_filter(lines('help_services'), fn($l) => !preg_match('/\bcabs?\b|taxi/i', $l)) as $line): ?>
        <li class="flex items-start gap-3 p-3 rounded-2xl bg-slate-50 dark:bg-brand-surfaceDark border border-slate-200 dark:border-brand-royalLight/30 text-sm font-bold text-slate-700 dark:text-slate-200">
          <i class="fa-solid <?= $ico($line) ?> text-brand-royal dark:text-brand-cyan mt-0.5"></i><span><?= e($line) ?></span></li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>
<?php endif; ?>

<?php if (on('partner_show')): ?>
<section class="py-10 bg-brand-royal/5 dark:bg-brand-surfaceDark/50 border-y border-brand-royal/10 dark:border-brand-royalLight/30">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col md:flex-row items-center justify-between gap-6">
    <div class="flex items-center gap-4">
      <div class="w-14 h-14 rounded-2xl bg-gradient-royal text-white flex items-center justify-center shrink-0 shadow-md"><i class="fa-solid fa-handshake-angle text-2xl text-brand-cyan"></i></div>
      <div>
        <span class="text-[11px] font-black uppercase tracking-widest text-brand-sunset"><?= e(st('partner_label')) ?></span>
        <h3 class="text-xl sm:text-2xl font-display font-black text-brand-navy dark:text-white"><?= e(st('partner_title')) ?></h3>
        <p class="text-xs text-slate-600 dark:text-slate-300 mt-1 max-w-xl"><?= stx('partner_text') ?></p>
      </div>
    </div>
    <?= enquire_btn('packages', st('partner_button'), '<span>' . e(st('partner_button')) . '</span> <i class="fa-solid fa-arrow-right text-xs"></i>', 'px-5 py-2.5 bg-brand-navy dark:bg-white text-white dark:text-brand-navy rounded-xl text-xs font-bold uppercase tracking-wider hover:opacity-90 transition-all flex items-center gap-2 shrink-0') ?>
  </div>
</section>
<?php endif; ?>

<?php if (on('unigo_show')): ?>
<!-- UNIGO AIRPORT TAXI AD -->
<section class="py-10">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <a href="<?= e(unigo_link()) ?>" target="_blank" rel="noopener" class="unigo-ad group flex flex-col md:flex-row items-center gap-6 rounded-3xl p-6 sm:p-8 shadow-card-lux">
      <img src="<?= e(url('assets/img/unigo-mark.png')) ?>" alt="UniGo" class="w-20 h-20 rounded-2xl shadow-lg shrink-0">
      <div class="flex-1 text-center md:text-left">
        <span class="text-[11px] font-black uppercase tracking-widest text-brand-amber">🚖 UniGo · by Unicorn Travel &amp; Tourism</span>
        <h3 class="text-2xl font-display font-black text-white mt-1"><?= e(st('unigo_title')) ?></h3>
        <p class="text-sm text-slate-300 mt-1 max-w-2xl"><?= stx('unigo_text') ?></p>
      </div>
      <span class="px-6 py-3 rounded-xl bg-gradient-to-b from-[#F6D47A] to-[#D4A23A] text-[#0A1128] font-black text-xs uppercase tracking-wider shadow-lg group-hover:brightness-105 shrink-0"><?= e(st('unigo_button')) ?> →</span>
    </a>
  </div>
</section>
<?php endif; ?>

<?php if (on('reel_show')): ?>
<section id="video-reels" class="py-20 bg-slate-100 dark:bg-brand-surfaceDark/60 border-y border-slate-200 dark:border-brand-royalLight/30 transition-colors">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="text-center max-w-3xl mx-auto mb-10"><h2 class="text-3xl sm:text-4xl font-display font-black text-brand-navy dark:text-white"><?= e(st('reel_title')) ?></h2></div>
    <div class="flex justify-center items-center">
      <div class="relative w-full max-w-[340px] sm:max-w-[360px] aspect-[9/16] rounded-[44px] overflow-hidden shadow-phone-bevel border-[7px] border-slate-900 bg-black group">
        <div class="absolute top-2.5 left-1/2 -translate-x-1/2 w-28 h-4 bg-slate-900 rounded-full z-30 flex items-center justify-center pointer-events-none"><div class="w-2.5 h-2.5 rounded-full bg-slate-950 mr-2 border border-slate-800"></div><div class="w-8 h-1.5 rounded-full bg-slate-800"></div></div>
        <video id="reelsPlayer" class="w-full h-full object-contain bg-black cursor-pointer" poster="<?= e(media(st('video_poster'))) ?>" playsinline loop preload="metadata">
          <source src="<?= e(media(st('video_url'))) ?>" type="video/mp4">
          Your browser does not support video playback.
        </video>
        <?php if ($insta): ?>
          <div class="absolute top-8 left-4 z-20 flex items-center gap-2 bg-black/60 backdrop-blur-md px-3 py-1 rounded-full text-white text-[11px] font-bold"><i class="fa-brands fa-instagram text-pink-400"></i><span><?= e(contact_display($insta)) ?></span></div>
        <?php endif; ?>
        <div id="reelsPlayOverlay" onclick="toggleReelPlay()" class="absolute inset-0 flex items-center justify-center bg-black/40 backdrop-blur-[1px] transition-all duration-300 group-hover:bg-black/20 cursor-pointer z-20">
          <div class="w-16 h-16 rounded-full bg-gradient-sunset text-white flex items-center justify-center shadow-glow-sunset hover:scale-110 transition-transform"><i id="centerPlayIcon" class="fa-solid fa-play text-xl ml-1"></i></div>
        </div>
        <div class="absolute bottom-0 inset-x-0 bg-gradient-to-t from-black/95 via-black/60 to-transparent p-4 opacity-90 group-hover:opacity-100 transition-opacity flex flex-col gap-2 z-20">
          <div class="w-full bg-white/30 h-1.5 rounded-full overflow-hidden cursor-pointer" onclick="seekReelVideo(event)"><div id="reelsProgressBar" class="bg-brand-cyan h-full w-0 transition-all"></div></div>
          <div class="flex items-center justify-between text-white text-xs pt-1">
            <div class="flex items-center gap-3">
              <button onclick="toggleReelPlay()" class="hover:text-brand-cyan flex items-center gap-1.5 font-bold"><i id="ctrlPlayIcon" class="fa-solid fa-play"></i><span id="ctrlPlayText">Play</span></button>
              <button onclick="toggleReelMute()" class="hover:text-brand-sunset flex items-center gap-1.5 font-bold"><i id="ctrlVolumeIcon" class="fa-solid fa-volume-high"></i><span id="ctrlVolumeText">Sound</span></button>
            </div>
            <div class="flex items-center gap-2"><span id="reelsTimeDisplay" class="text-slate-300 text-[10px] font-mono">00:00 / 00:00</span>
              <button onclick="toggleReelFullscreen()" title="Fullscreen" class="hover:text-brand-cyan"><i class="fa-solid fa-expand text-xs"></i></button></div>
          </div>
          <?php if ($insta): ?>
            <a href="<?= e(contact_href($insta)) ?>" target="_blank" rel="noopener" class="mt-1 w-full py-1.5 rounded-xl bg-white/10 hover:bg-white/20 text-white text-[11px] font-bold text-center flex items-center justify-center gap-1.5"><i class="fa-solid fa-arrow-up-right-from-square text-[10px] text-pink-400"></i><span>Open On Instagram Profile</span></a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- PACKAGES -->
<section id="destinations" class="py-20 bg-slate-50 dark:bg-brand-deepDark transition-colors">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="flex flex-col md:flex-row md:items-end justify-between mb-12">
      <div>
        <span class="text-brand-cyan text-xs font-black uppercase tracking-widest"><?= e(st('packages_eyebrow')) ?></span>
        <h2 class="text-3xl sm:text-4xl font-display font-black text-brand-navy dark:text-white mt-1"><?= e(st('packages_title')) ?><span class="ta">சுற்றுலா பேக்கேஜ்கள்</span></h2>
        <p class="text-slate-600 dark:text-slate-300 text-sm mt-1 max-w-xl"><?= stx('packages_text') ?></p>
      </div>
      <?php if (count($cats) > 1): ?>
      <div class="flex items-center gap-2 flex-wrap mt-6 md:mt-0">
        <button onclick="filterPackages('all', this)" class="pkg-pill px-4 py-2 rounded-xl text-xs font-bold bg-brand-royal text-white shadow-sm transition-all">All</button>
        <?php foreach ($cats as $slug => $label): ?>
          <button onclick="filterPackages('<?= e($slug) ?>', this)" class="pkg-pill px-4 py-2 rounded-xl text-xs font-bold bg-white dark:bg-brand-navy text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-brand-royalLight/30"><?= e($label) ?></button>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
      <?php foreach ($packages as $p): ?>
      <div class="tour-card cat-<?= e(slug($p['category'])) ?> bg-white dark:bg-brand-navy rounded-3xl overflow-hidden border border-slate-200 dark:border-brand-royalLight/40 shadow-sm hover:shadow-xl transition-all duration-300 flex flex-col justify-between group">
        <div>
          <div class="relative h-56 overflow-hidden bg-gradient-royal">
            <?php if ($p['image']): ?><img src="<?= e(media($p['image'])) ?>" alt="<?= e($p['title']) ?>" loading="lazy" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"><?php endif; ?>
            <?php if ($p['badge']): ?><span class="absolute top-3 left-3 bg-brand-navy text-brand-amber border border-brand-amber/40 text-[10px] font-black px-3 py-1 rounded-full uppercase tracking-wider shadow"><?= e($p['badge']) ?></span><?php endif; ?>
            <?php if ($p['duration']): ?><span class="absolute bottom-3 right-3 bg-brand-navy/90 backdrop-blur-md text-white text-xs font-bold px-2.5 py-1 rounded-lg"><?= e($p['duration']) ?></span><?php endif; ?>
          </div>
          <div class="p-6">
            <h3 class="text-xl font-display font-black text-brand-navy dark:text-white"><?= e($p['title']) ?></h3>
            <p class="text-xs text-slate-600 dark:text-slate-300 mt-2"><?= nl2br(e($p['description'])) ?></p>
            <div class="flex flex-wrap gap-2 mt-4 text-[11px] text-slate-600 dark:text-slate-300 font-semibold">
              <?php foreach (array_filter(array_map('trim', explode("\n", $p['features']))) as $f): ?><span class="bg-slate-100 dark:bg-brand-surfaceDark px-2.5 py-1 rounded-lg"><?= e($f) ?></span><?php endforeach; ?>
            </div>
          </div>
        </div>
        <div class="p-6 pt-4 border-t border-slate-100 dark:border-brand-royalLight/20 flex items-center justify-between mt-4">
          <div>
            <?php if ($p['price'] !== null): ?>
              <span class="text-[11px] text-slate-400 block font-medium">Starting from</span>
              <span class="text-2xl font-black font-display text-brand-royal dark:text-brand-cyan" data-base-price="<?= (int) $p['price'] ?>"><?= e(inr((int) $p['price'])) ?></span>
              <span class="text-[11px] text-slate-400"><?= e($p['price_note']) ?></span>
            <?php else: ?><span class="text-sm font-bold text-slate-500">Price on request</span><?php endif; ?>
          </div>
          <?= enquire_btn('packages', $p['title'], 'Book Now', 'px-5 py-2.5 bg-gradient-sunset hover:brightness-105 text-white font-black text-xs uppercase tracking-wider rounded-xl transition-all shadow-md') ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- VISA -->
<?php if ($visas): ?>
<section id="visa-desk" class="py-20 bg-white dark:bg-brand-navy border-y border-slate-200 dark:border-brand-royalLight/30 transition-colors">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="text-center max-w-2xl mx-auto mb-14">
      <span class="text-brand-sunset text-xs font-black uppercase tracking-widest"><?= e(st('visa_eyebrow')) ?></span>
      <h2 class="text-3xl sm:text-4xl font-display font-black text-brand-navy dark:text-white mt-1"><?= e(st('visa_title')) ?><span class="ta">விசா உதவி</span></h2>
      <p class="text-slate-600 dark:text-slate-300 text-sm mt-2"><?= stx('visa_text') ?> <?php if (st('visa_email')): ?>Directly reach our visa unit at <strong class="text-brand-royal dark:text-brand-cyan"><?= e(st('visa_email')) ?></strong>.<?php endif; ?></p>
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-6">
      <?php foreach ($visas as $v): ?>
      <div class="p-6 rounded-2xl bg-slate-50 dark:bg-brand-surfaceDark border border-slate-200 dark:border-brand-royalLight/30 text-center hover:border-brand-cyan transition-all flex flex-col justify-between">
        <div>
          <div class="w-12 h-12 rounded-xl bg-blue-600/10 text-blue-600 dark:text-brand-cyan flex items-center justify-center mx-auto mb-3"><i class="<?= e($v['icon'] ?: 'fa-solid fa-passport') ?> text-xl"></i></div>
          <h3 class="font-display font-black text-base text-brand-navy dark:text-white"><?= e($v['title']) ?></h3>
          <p class="text-xs text-slate-500 dark:text-slate-400 mt-2"><?= nl2br(e($v['description'])) ?></p>
        </div>
        <?= enquire_btn('visa', $v['title'] . ' visa', 'Apply Assistance &rarr;', 'mt-4 text-xs font-bold text-brand-cyan hover:underline') ?>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php if (on('umrah_show')): ?>
<section id="umrah-sanctuary" class="py-20 bg-brand-navy text-white relative overflow-hidden">
  <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
      <div class="lg:col-span-5 space-y-6">
        <div class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-brand-amber/15 border border-brand-amber/40 text-brand-amber text-xs font-black uppercase tracking-wider"><i class="fa-solid fa-kaaba"></i><span><?= e(st('umrah_badge')) ?></span></div>
        <h2 class="text-3xl sm:text-4xl font-display font-black leading-tight"><?= e(st('umrah_title')) ?><span class="ta">ஹஜ், உம்ரா பயணம்</span></h2>
        <p class="text-slate-300 text-sm leading-relaxed"><?= stx('umrah_text') ?></p>
        <div class="space-y-3 text-xs text-slate-200">
          <?php foreach (lines('umrah_points') as $pt): ?>
            <div class="flex items-center gap-3"><div class="w-5 h-5 rounded-full bg-brand-amber/20 flex items-center justify-center text-brand-amber font-bold shrink-0">✓</div><span><?= e($pt) ?></span></div>
          <?php endforeach; ?>
        </div>
        <?= enquire_btn('umrah', 'Umrah custom package', '<i class="fa-solid fa-phone-volume"></i><span>Consult Our Umrah Desk</span>', 'px-6 py-3.5 bg-gradient-sunset hover:brightness-105 text-white font-black text-xs uppercase tracking-wider rounded-xl shadow-glow-sunset transition-all flex items-center gap-2') ?>
      </div>
      <div class="lg:col-span-7 grid grid-cols-1 sm:grid-cols-2 gap-6">
        <?php foreach ($umrahs as $u): ?>
        <div class="bg-brand-surfaceDark border border-brand-royalLight/40 rounded-3xl p-6 flex flex-col justify-between shadow-xl">
          <div>
            <?php if ($u['badge']): ?><span class="text-[11px] font-black text-brand-amber uppercase tracking-wider block mb-1"><?= e($u['badge']) ?></span><?php endif; ?>
            <h3 class="text-xl font-bold font-display"><?= e($u['title']) ?></h3>
            <p class="text-xs text-slate-300 mt-2"><?= nl2br(e($u['description'])) ?></p>
            <ul class="mt-4 space-y-2 text-xs text-slate-300 border-t border-brand-royalLight/30 pt-4">
              <?php foreach (array_filter(array_map('trim', explode("\n", $u['features']))) as $f): ?><li>• <?= e($f) ?></li><?php endforeach; ?>
            </ul>
          </div>
          <div class="mt-6 pt-4 border-t border-brand-royalLight/30 flex items-center justify-between">
            <div><?php if ($u['price'] !== null): ?><span class="text-[11px] text-slate-400 block font-medium">Starting from</span>
              <span class="text-xl font-black text-emerald-400" data-base-price="<?= (int) $u['price'] ?>"><?= e(inr((int) $u['price'])) ?></span><?php else: ?><span class="text-sm text-slate-300">Price on request</span><?php endif; ?></div>
            <?= enquire_btn('umrah', $u['title'], 'Inquire', 'px-4 py-2 bg-brand-royal hover:bg-brand-royalLight text-white font-black text-xs rounded-xl uppercase') ?>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ABOUT -->
<section id="about-us" class="py-20 bg-white dark:bg-brand-navy border-b border-slate-200/80 dark:border-brand-royalLight/30 transition-colors">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
    <div class="lg:col-span-7 space-y-5">
      <span class="text-brand-sunset text-xs font-black uppercase tracking-widest"><?= e(st('about_eyebrow')) ?></span>
      <h2 class="text-3xl sm:text-4xl font-display font-black text-brand-navy dark:text-white leading-tight"><?= e(st('about_title')) ?><span class="ta">எங்களைப் பற்றி</span></h2>
      <div class="space-y-4 text-slate-600 dark:text-slate-300 text-sm leading-relaxed">
        <?php foreach (lines('about_text') as $i => $para): ?><p class="<?= $i === 0 ? 'font-medium text-slate-800 dark:text-slate-100' : '' ?>"><?= e($para) ?></p><?php endforeach; ?>
        <?php if (st('about_partner') !== ''): ?><p class="p-4 rounded-2xl bg-brand-cyan/10 dark:bg-brand-surfaceDark border border-brand-cyan/25 text-brand-navy dark:text-brand-cyan font-semibold"><i class="fa-solid fa-handshake mr-1.5 text-brand-sunset"></i><?= e(st('about_partner')) ?></p><?php endif; ?>
        <?php if (st('about_quote') !== ''): ?><p class="italic text-slate-500 dark:text-slate-400">"<?= e(st('about_quote')) ?>"</p><?php endif; ?>
      </div>
    </div>
    <div class="lg:col-span-5">
      <div class="relative">
        <div class="rounded-3xl overflow-hidden shadow-2xl border border-slate-200 dark:border-brand-royalLight/40"><img src="<?= e(media(st('about_image'))) ?>" alt="Travel consultation" loading="lazy" class="w-full h-[420px] object-cover"></div>
        <?php if ($insta): ?>
        <div class="absolute -bottom-6 -left-4 sm:bottom-6 sm:-left-6 bg-white dark:bg-brand-surfaceDark p-4 rounded-2xl shadow-xl border border-slate-200 dark:border-brand-royalLight/40 max-w-xs">
          <a href="<?= e(contact_href($insta)) ?>" target="_blank" rel="noopener" class="flex items-center gap-3">
            <span class="w-10 h-10 rounded-xl bg-gradient-to-tr from-amber-500 via-pink-500 to-purple-600 text-white flex items-center justify-center shrink-0"><i class="fa-brands fa-instagram text-lg"></i></span>
            <span><span class="block text-xs font-black text-brand-navy dark:text-white"><?= e(contact_display($insta)) ?></span><span class="text-[11px] text-slate-500 dark:text-slate-400">Follow travel reels &amp; stories</span></span>
          </a>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<!-- CONTACT -->
<section id="contact" class="py-20 bg-slate-50 dark:bg-brand-deepDark transition-colors">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="text-center max-w-2xl mx-auto mb-14">
      <span class="text-brand-sunset text-xs font-black uppercase tracking-widest">Prompt Assistance</span>
      <h2 class="text-3xl sm:text-4xl font-display font-black text-brand-navy dark:text-white mt-1"><?= e(st('contact_title')) ?><span class="ta">எங்களைத் தொடர்பு கொள்ளுங்கள்</span></h2>
      <p class="text-slate-600 dark:text-slate-300 text-sm mt-1"><?= stx('contact_text') ?></p>
    </div>
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
      <div class="lg:col-span-7 bg-white dark:bg-brand-navy rounded-3xl p-6 sm:p-8 border border-slate-200 dark:border-brand-royalLight/40 shadow-sm">
        <div class="flex items-center justify-between border-b border-slate-100 dark:border-brand-royalLight/30 pb-3 mb-6">
          <div><h3 class="text-xl font-black font-display text-brand-navy dark:text-white">Instant Callback Request<span class="ta">நாங்கள் உங்களை அழைக்கிறோம்</span></h3>
            <p class="text-xs text-slate-500 dark:text-slate-400">Your request is saved and emailed to our team straight away.<span class="ta">உங்கள் கோரிக்கை உடனே எங்களுக்கு வரும்.</span></p></div>
          <div class="w-10 h-10 rounded-xl bg-gradient-sunset text-white flex items-center justify-center shrink-0"><i class="fa-solid fa-phone-flip text-lg"></i></div>
        </div>
        <div id="formSuccessAlert" class="hidden mb-4 p-4 rounded-2xl bg-emerald-500/15 border border-emerald-500/30 text-emerald-800 dark:text-emerald-300 text-xs"></div>
        <div id="formErrorAlert" class="hidden mb-4 p-4 rounded-2xl bg-rose-500/15 border border-rose-500/30 text-rose-800 dark:text-rose-300 text-xs"></div>
        <form id="callbackEmailForm" action="<?= e(url('enquire.php')) ?>" method="post" onsubmit="handleCallbackSubmit(event)" class="space-y-4">
          <?= csrf_field() ?>
          <input type="hidden" name="service" value="callback"><input type="hidden" name="title" value="Callback request">
          <input type="text" name="website" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div><label class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1">Your Full Name <span class="text-rose-500">*</span><span class="ta">உங்கள் பெயர்</span></label>
              <input type="text" name="name" required maxlength="100" placeholder="e.g. Mohamed / Priya / Zaid" class="utt-input"></div>
            <div><label class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1">WhatsApp / Phone Number <span class="text-rose-500">*</span><span class="ta">வாட்ஸ்அப் / போன் நம்பர்</span></label>
              <input type="tel" name="phone" required maxlength="20" placeholder="+91 98765 43210" class="utt-input"></div>
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div><label class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1">Your Email (Optional)<span class="ta">இமெயில் (விருப்பம்)</span></label>
              <input type="email" name="email" maxlength="150" placeholder="yourname@gmail.com" class="utt-input"></div>
            <div><label class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1">Service Required<span class="ta">என்ன சேவை வேண்டும்</span></label>
              <select name="service_pick" class="utt-input cursor-pointer">
                <?php foreach (['Flight Ticket Issuance', 'Hotel Booking', 'Train / Bus Tickets', 'Visa Application Assistance', 'Passport Services', 'Hajj / Umrah Pilgrimage', 'International Holiday', 'Domestic Holiday'] as $o): ?><option><?= e($o) ?></option><?php endforeach; ?>
              </select></div>
          </div>
          <div><label class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1">Travel Plans &amp; Preferred Time for Callback<span class="ta">பயண விவரம், அழைக்க வேண்டிய நேரம்</span></label>
            <textarea name="message" rows="3" maxlength="1000" placeholder="Destination, number of travellers, tentative travel date, any special requests…" class="utt-input"></textarea></div>
          <div class="flex flex-col sm:flex-row items-center gap-3 pt-2">
            <button type="submit" id="cbSubmitBtn" class="w-full sm:w-auto px-8 py-3.5 bg-gradient-sunset hover:brightness-105 text-white font-black text-xs uppercase tracking-wider rounded-xl shadow-glow-sunset transition-all flex items-center justify-center gap-2"><i class="fa-solid fa-paper-plane"></i><span id="cbBtnText">Submit Callback Request · அழைக்கச் சொல்லுங்கள்</span></button>
            <span class="text-[11px] text-slate-400 flex items-center gap-1.5"><i class="fa-solid fa-lock text-emerald-500"></i><span>Your details are only used to contact you<span class="ta">உங்கள் விவரம் உங்களைத் தொடர்பு கொள்ள மட்டுமே</span></span></span>
          </div>
        </form>
      </div>

      <div class="lg:col-span-5 space-y-6">
        <div class="bg-white dark:bg-brand-navy rounded-3xl p-6 sm:p-7 border border-slate-200 dark:border-brand-royalLight/40 shadow-sm space-y-4">
          <h3 class="text-lg font-black font-display text-brand-navy dark:text-white border-b border-slate-100 dark:border-brand-royalLight/30 pb-3">Official Communications<span class="ta">அதிகாரப்பூர்வ தொடர்பு</span></h3>
          <div class="space-y-3.5 text-xs">
            <?php foreach (array_filter(contacts(), fn($c) => $c['kind'] !== 'location') as $c): $ext = in_array($c['kind'], ['phone', 'email'], true) ? '' : ' target="_blank" rel="noopener"'; ?>
              <div class="flex items-start gap-3">
                <div class="w-9 h-9 rounded-xl <?= e(fa_color($c['kind'])) ?> flex items-center justify-center shrink-0"><i class="<?= e(fa_contact($c['kind'])) ?> text-base"></i></div>
                <div class="min-w-0"><span class="text-slate-400 uppercase font-black block text-[10px]"><?= e($c['label'] ?: CONTACT_KINDS[$c['kind']]) ?></span>
                  <a href="<?= e(contact_href($c)) ?>"<?= $ext ?> class="text-sm font-black text-slate-800 dark:text-white hover:text-brand-sunset break-all"><?= e(contact_display($c)) ?></a></div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="bg-white dark:bg-brand-navy rounded-3xl p-6 sm:p-7 border border-slate-200 dark:border-brand-royalLight/40 shadow-sm space-y-4">
          <h3 class="text-lg font-black font-display text-brand-navy dark:text-white border-b border-slate-100 dark:border-brand-royalLight/30 pb-3">Office Locations<span class="ta">அலுவலக முகவரி</span></h3>
          <?php if (st('office_address') !== ''): ?>
          <div class="flex items-start gap-3 text-xs">
            <div class="w-9 h-9 rounded-xl bg-brand-royal/15 text-brand-cyan flex items-center justify-center shrink-0"><i class="fa-solid fa-location-dot text-base"></i></div>
            <div><span class="text-slate-400 uppercase font-black block text-[10px]">Registered Office</span><p class="font-bold text-slate-800 dark:text-slate-200 mt-0.5 leading-snug"><?= stx('office_address') ?></p>
              <?php foreach ($locations as $c): ?><a href="<?= e(contact_href($c)) ?>" target="_blank" rel="noopener" class="inline-block mt-1 text-brand-cyan font-bold hover:underline"><i class="fa-solid fa-map"></i> <?= e($c['label'] ?: 'Open in Maps') ?></a><?php endforeach; ?></div>
          </div>
          <?php endif; ?>
          <?php if (st('partner_office') !== ''): ?>
          <div class="flex items-start gap-3 text-xs pt-2 border-t border-slate-100 dark:border-brand-royalLight/30">
            <div class="w-9 h-9 rounded-xl bg-amber-500/15 text-brand-sunset flex items-center justify-center shrink-0"><i class="fa-solid fa-handshake-angle text-base"></i></div>
            <div><span class="text-slate-400 uppercase font-black block text-[10px]">International Partner</span><p class="font-bold text-slate-800 dark:text-slate-200 mt-0.5 leading-snug"><?= stx('partner_office') ?></p></div>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</section>
</main>

<footer class="bg-brand-navy text-slate-300 text-xs py-14 border-t border-brand-royalLight/40">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-8 mb-12">
      <div class="lg:col-span-2 space-y-4">
        <img src="<?= e(url('assets/img/utt-logo-wide.webp')) ?>" alt="Unicorn Travel & Tourism" class="h-20 w-auto rounded-xl">
        <p class="text-xs text-slate-300 max-w-sm leading-relaxed"><?= stx('footer_text') ?></p>
        <p class="text-[11px] text-slate-400"><?= stx('office_address') ?></p>
      </div>
      <div>
        <h4 class="text-sm font-black text-white mb-3 font-display">Holiday Packages<span class="ta">சுற்றுலா பேக்கேஜ்கள்</span></h4>
        <ul class="space-y-2"><?php foreach (array_slice($packages, 0, 6) as $p): ?><li><a href="#destinations" class="hover:text-brand-cyan"><?= e($p['title']) ?></a></li><?php endforeach; ?></ul>
      </div>
      <div>
        <h4 class="text-sm font-black text-white mb-3 font-display">Travel Services<span class="ta">பயண சேவைகள்</span></h4>
        <ul class="space-y-2">
          <li><a href="<?= e(on('flight_show') ? url('flight.php') : '#booking-engine') ?>" class="hover:text-brand-cyan">Domestic &amp; International Air Tickets</a></li>
          <li><a href="#visa-desk" class="hover:text-brand-cyan">Visa Assistance</a></li>
          <?php if (on('umrah_show')): ?><li><a href="#umrah-sanctuary" class="hover:text-brand-amber">Umrah Pilgrimage</a></li><?php endif; ?>
          <li><a href="<?= e(on('train_show') ? url('train.php') : '#booking-engine') ?>" class="hover:text-brand-cyan">Train Reservations</a></li>
          <li><a href="<?= e(on('bus_show') ? url('bus.php') : '#booking-engine') ?>" class="hover:text-brand-cyan">Bus Tickets (any route)</a></li>
          <?php if (on('unigo_show')): ?><li><a href="<?= e(unigo_link()) ?>" target="_blank" rel="noopener" class="hover:text-brand-amber">🚖 UniGo Airport Taxi</a></li><?php endif; ?>
        </ul>
      </div>
      <div>
        <h4 class="text-sm font-black text-white mb-3 font-display">Connect With Us<span class="ta">தொடர்புக்கு</span></h4>
        <ul class="space-y-2"><?php foreach (contacts() as $c): $ext = in_array($c['kind'], ['phone', 'email'], true) ? '' : ' target="_blank" rel="noopener"'; ?>
          <li><a href="<?= e(contact_href($c)) ?>"<?= $ext ?> class="hover:text-brand-cyan flex items-center gap-2"><i class="<?= e(fa_contact($c['kind'])) ?> w-4"></i> <?= e($c['label'] ?: CONTACT_KINDS[$c['kind']]) ?></a></li>
        <?php endforeach; ?></ul>
      </div>
    </div>
    <div class="pt-8 border-t border-brand-royalLight/40 flex flex-col sm:flex-row items-center justify-between gap-4 text-[11px] text-slate-400">
      <p>&copy; <?= date('Y') ?> Unicorn Travel &amp; Tourism. All rights reserved.</p>
      <p><a href="<?= e(url('admin/')) ?>" class="hover:text-white">Staff login</a></p>
    </div>
  </div>
</footer>

<a href="<?= e(wa_link($wa, 'Hello Unicorn Travel, I would like to plan a trip')) ?>" target="_blank" rel="noopener" aria-label="Chat on WhatsApp" class="fixed bottom-6 right-6 z-50 w-14 h-14 bg-emerald-500 hover:bg-emerald-600 text-white rounded-full flex items-center justify-center shadow-glow-whatsapp hover:scale-110 active:scale-95 transition-all"><i class="fa-brands fa-whatsapp text-2xl"></i></a>

<!-- ENQUIRY MODAL -->
<div id="callbackModal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4 bg-brand-navy/80 backdrop-blur-sm">
  <div class="bg-white dark:bg-brand-navy rounded-3xl max-w-lg w-full p-6 sm:p-8 shadow-2xl border border-slate-200 dark:border-brand-royalLight/40 relative max-h-[90vh] overflow-y-auto">
    <button onclick="closeCallbackModal()" class="absolute top-5 right-5 text-slate-400 hover:text-slate-700 dark:hover:text-white p-1" aria-label="Close"><i class="fa-solid fa-xmark text-lg"></i></button>
    <div id="modalFormWrap">
      <div class="text-center mb-6">
        <div class="w-12 h-12 rounded-2xl bg-gradient-sunset text-white flex items-center justify-center mx-auto mb-2 shadow-md"><i class="fa-solid fa-phone-volume text-xl"></i></div>
        <h3 class="text-2xl font-display font-black text-brand-navy dark:text-white">Plan Your Trip<span class="ta">உங்கள் பயணத்தைத் திட்டமிடுங்கள்</span></h3>
        <p class="text-xs text-slate-500 dark:text-slate-300 mt-1">Our travel team will prepare options and fare quotes for you.<span class="ta">எங்கள் குழு கட்டண விவரம் அனுப்பும்.</span></p>
      </div>
      <form id="modalForm" action="<?= e(url('enquire.php')) ?>" method="post" onsubmit="handleModalSubmit(event)" class="space-y-3.5">
        <?= csrf_field() ?>
        <input type="hidden" name="service" id="modalService" value="callback">
        <input type="hidden" name="details" id="modalDetails" value="{}">
        <input type="hidden" name="travel_date" id="modalDate" value="">
        <input type="text" name="website" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
        <div><label class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1">Selected Package / Service<span class="ta">தேர்ந்தெடுத்த பேக்கேஜ் / சேவை</span></label>
          <input type="text" name="title" id="modalSelectedService" readonly class="utt-input font-bold text-brand-royal dark:text-brand-cyan"></div>
        <div id="modalSummary" class="hidden text-[11px] text-slate-500 dark:text-slate-300 bg-slate-50 dark:bg-brand-surfaceDark rounded-xl p-3"></div>
        <div><label class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1">Your Full Name *<span class="ta">உங்கள் பெயர்</span></label>
          <input type="text" name="name" required maxlength="100" placeholder="e.g. Mohamed / Priya / Zaid" class="utt-input"></div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div><label class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1">WhatsApp / Phone *<span class="ta">வாட்ஸ்அப் / போன் நம்பர்</span></label>
            <input type="tel" name="phone" required maxlength="20" placeholder="+91 98765 43210" class="utt-input"></div>
          <div><label class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1">Email (optional)<span class="ta">இமெயில் (விருப்பம்)</span></label>
            <input type="email" name="email" maxlength="150" placeholder="for your confirmation" class="utt-input"></div>
        </div>
        <div><label class="block text-xs font-bold text-slate-700 dark:text-slate-200 mb-1">Passengers &amp; Notes<span class="ta">பயணிகள், குறிப்பு</span></label>
          <textarea name="message" rows="2" maxlength="1000" placeholder="e.g. 2 Adults, 1 Child. Need 4-star hotel." class="utt-input"></textarea></div>
        <div id="modalError" class="hidden text-xs text-rose-600"></div>
        <button type="submit" id="modalSubmit" class="w-full py-3.5 bg-gradient-sunset hover:brightness-105 text-white font-black text-xs uppercase tracking-wider rounded-xl shadow-md transition-all flex items-center justify-center gap-2 mt-4"><i class="fa-solid fa-paper-plane"></i><span>Send Enquiry</span></button>
        <p class="text-[11px] text-center text-slate-400">We'll email/WhatsApp you a reference number.<span class="ta">உங்களுக்கு ஒரு குறிப்பு எண் அனுப்புவோம்.</span></p>
      </form>
    </div>
    <div id="modalDone" class="hidden text-center space-y-3"></div>
  </div>
</div>

<script>
  window.UTT = {
    wa: <?= json_encode(digits_intl($wa)) ?>,
    enquireUrl: <?= json_encode(url('enquire.php')) ?>,
    tripUrl: <?= json_encode(array_map(fn($m) => on($m['show']) ? url($m['page']) : '', TRIP_MODES)) ?>
  };
</script>
<script>window.PLACES_URL = <?= json_encode(url('places.php')) ?>;</script>
<script src="<?= e(url('assets/js/places.js')) ?>?v=<?= filemtime(ROOT . '/assets/js/places.js') ?>"></script>
<script src="<?= e(url('assets/js/utt.js')) ?>?v=<?= filemtime(ROOT . '/assets/js/utt.js') ?>"></script>
</body>
</html>
