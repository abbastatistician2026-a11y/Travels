<?php
/* Header / footer for the bus pages (lighter than the home page, same look). */
function bus_head(string $title, bool $private = false): void {
    $logo = media(st('logo'));
    $wa = digits_intl(whatsapp_number());
    ?><!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> — Unicorn Travel &amp; Tourism</title>
<?php if ($private): ?><meta name="robots" content="noindex, nofollow"><?php else: ?>
<meta name="description" content="Book bus tickets for any route — AC/Non-AC sleeper, seater, Volvo, SETC/KSRTC. Best fare on WhatsApp, e-ticket by email. Unicorn Travel &amp; Tourism, Lalpet.">
<link rel="canonical" href="<?= e(url('bus.php')) ?>"><?php endif; ?>
<meta name="csrf" content="<?= e(csrf_token()) ?>">
<link rel="icon" type="image/png" href="<?= e(url('assets/img/favicon.png')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@700;800;900&family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" referrerpolicy="no-referrer">
<script>if (localStorage.getItem('theme') === 'dark' || (!('theme' in localStorage) && matchMedia('(prefers-color-scheme: dark)').matches)) document.documentElement.classList.add('dark');</script>
<link rel="stylesheet" href="<?= e(url('assets/css/bus.css')) ?>?v=<?= filemtime(ROOT . '/assets/css/bus.css') ?>">
</head><body class="bus">
<header class="bar"><div class="wrap">
  <a class="logo" href="<?= e(url('')) ?>"><img src="<?= e($logo) ?>" alt="">UNICORN <small>Bus tickets</small></a>
  <nav><a class="pill ghost" href="<?= e(url('')) ?>"><i class="fa-solid fa-house"></i><span>Home</span></a>
    <a class="pill wa" href="https://wa.me/<?= e($wa) ?>" target="_blank" rel="noopener"><i class="fa-brands fa-whatsapp"></i><span>WhatsApp</span></a></nav>
</div></header>
<?php
}
function bus_foot(string $script = ''): void {
    ?><footer class="foot">© <?= date('Y') ?> Unicorn Travel &amp; Tourism · Lalpet, Tamil Nadu · Tickets booked with licensed bus partners.<br>
  <a href="<?= e(url('')) ?>">Flights · Trains · Hotels · Visa · Umrah</a></footer>
<?= $script ?></body></html><?php
}
