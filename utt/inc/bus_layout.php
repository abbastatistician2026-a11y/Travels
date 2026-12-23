<?php
/* Header / footer for the bus, train and flight pages (lighter than the home page, same look). */
function bus_head(string $title, bool $private = false, string $mode = 'bus'): void {
    $desc = ['bus' => 'Book bus tickets for any route in India. Search by town or PIN code — AC/Non-AC sleeper, seater, Volvo, SETC/KSRTC.', 'train' => 'Book train tickets between any stations in India — Sleeper, AC, Chair car, Tatkal help.', 'flight' => 'Book flight tickets to any airport in the world — domestic, Gulf, Umrah and international.'][$mode];
    $logo = media(st('logo'));
    $wa = digits_intl(whatsapp_number());
    ?><!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> — Unicorn Travel &amp; Tourism</title>
<?php if ($private): ?><meta name="robots" content="noindex, nofollow"><?php else: ?>
<meta name="description" content="<?= e($desc) ?> Best fare on WhatsApp, e-ticket by email. Unicorn Travel &amp; Tourism, Lalpet.">
<link rel="canonical" href="<?= e(url("$mode.php")) ?>"><?php endif; ?>
<meta name="csrf" content="<?= e(csrf_token()) ?>">
<link rel="icon" type="image/png" href="<?= e(url('assets/img/favicon.png')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@700;800;900&family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" referrerpolicy="no-referrer">
<script>if (localStorage.getItem('theme') === 'dark' || (!('theme' in localStorage) && matchMedia('(prefers-color-scheme: dark)').matches)) document.documentElement.classList.add('dark');</script>
<link rel="stylesheet" href="<?= e(url('assets/css/bus.css')) ?>?v=<?= filemtime(ROOT . '/assets/css/bus.css') ?>">
</head><body class="bus">
<header class="bar"><div class="wrap">
  <a class="logo" href="<?= e(url('')) ?>"><img src="<?= e($logo) ?>" alt="">UNICORN <small><?= ucfirst($mode) ?> tickets</small></a>
  <nav><a class="pill ghost" href="<?= e(url('')) ?>"><i class="fa-solid fa-house"></i><span>Home</span></a>
    <a class="pill wa" href="https://wa.me/<?= e($wa) ?>" target="_blank" rel="noopener"><i class="fa-brands fa-whatsapp"></i><span>WhatsApp</span></a></nav>
</div></header>
<?php
}
function bus_foot(string $script = ''): void {
    ?><footer class="foot">© <?= date('Y') ?> Unicorn Travel &amp; Tourism · Lalpet, Tamil Nadu · We book your ticket for you.<br>
  <a href="<?= e(url('')) ?>">Flights · Trains · Hotels · Visa · Umrah</a><br>
  <small>Place data: India Post via data.gov.in (GODL-India), DataMeet, GeoNames (CC BY 4.0), OurAirports.</small></footer>
<?= $script ?></body></html><?php
}
