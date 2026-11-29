<?php
/*
 * One-time installer for the Unicorn Travel & Tourism website:
 * creates the utt_ tables, fills them with the content of the old site and creates the admin login.
 * Refuses to run again once an admin exists (a logged-in admin can use "Update database").
 * DELETE THIS FILE after installing.
 */
require __DIR__ . '/inc/bootstrap.php';

function run_schema(): void {
    $sql = preg_replace('/^--.*$/m', '', file_get_contents(ROOT . '/sql/schema.sql'));
    if (cfg('db.driver') === 'sqlite') {
        $sql = str_replace(['INT AUTO_INCREMENT PRIMARY KEY', ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'], ['INTEGER PRIMARY KEY AUTOINCREMENT', ''], $sql);
        $sql = preg_replace('/CREATE INDEX (\w+)/', 'CREATE INDEX IF NOT EXISTS $1', $sql);
    }
    foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) {
        try { db()->exec($stmt); } catch (PDOException $ex) { if (!str_contains($ex->getMessage(), 'Duplicate key name')) throw $ex; }
    }
}

function seed(): void {
    if ((int) val('SELECT COUNT(*) FROM utt_items') === 0) {
        $u = fn($id) => "https://images.unsplash.com/$id?auto=format&fit=crop&w=800&q=80";
        $items = [
            ['package', 'Oman & UAE', 'With Israh Holidays Muscat', 'Oman: Muscat Heritage, Wadis & Wahiba Sands', 'Sultan Qaboos Grand Mosque, Mutrah Souq, Bimmah Sinkhole, Wadi Shab mountain trails, and luxury desert camp under starlight.', $u('photo-1544644181-1484b3fdfc62'), '', '6 Days / 5 Nights', 49000, "4★ Hotels\nOman Visa Support\nPrivate 4x4 Cab"],
            ['package', 'Oman & UAE', 'UAE Holiday', 'Dubai Glamour & Desert Safari Escape', 'Burj Khalifa Level 124, Dubai Mall fountain show, Red Dune desert safari with BBQ buffet, Marina cruise dinner, and UAE tourist visa assistance.', $u('photo-1512453979798-5ea266f8880c'), '', '5 Days / 4 Nights', 53000, "Return Airfare\n4★ City Hotel\nUAE Visa Included"],
            ['package', 'Singapore & Malaysia', 'Southeast Asia', 'Singapore & Malaysia Dual Country Gateway', 'Marina Bay Sands, Sentosa Island, Universal Studios, Kuala Lumpur Petronas Towers, Batu Caves, and Genting Highlands cable car ride.', $u('photo-1525625293386-3f8f99389edd'), '', '7 Days / 6 Nights', 68000, "Intercity Coach\nDual Visa Assistance\nDaily Breakfast"],
            ['package', 'Schengen Europe', 'Schengen Europe', 'France & Switzerland Alpine Highlights', 'Paris Eiffel Tower & Seine cruise, Swiss Alps Mt. Titlis cable car, Lucerne lake views, Zurich city walks, and comprehensive Schengen visa support.', $u('photo-1502602898657-3e91760cbb34'), '', '9 Days / 8 Nights', 148000, "Schengen Visa Filing\nSwiss Travel Pass\nGuided Sightseeing"],
            ['package', 'Domestic India', 'Incredible India', 'Kashmir Paradise: Srinagar, Gulmarg & Pahalgam', 'Dal Lake deluxe houseboat stay, morning Shikara ride, Gulmarg snow gondola ride, Betaab Valley, and dedicated private sanitized cab throughout.', $u('photo-1595815771614-ade9d652a65d'), '', '6 Days / 5 Nights', 25500, "Houseboat + Hotel\nBreakfast & Dinner\nPrivate Cab"],
            ['package', 'Domestic India', 'South India', 'Kerala: Munnar Tea Hills & Alleppey Lagoon Cruise', 'Munnar misty tea gardens, Mattupetty Dam, Thekkady spice plantations, and overnight private AC houseboat cruise along tranquil palm-lined backwaters.', $u('photo-1602216056096-3b40cc0c9944'), '', '5 Days / 4 Nights', 19800, "Private Houseboat\nAll Meals on Boat\nChauffeur Driven"],
            ['visa', '', '', 'Schengen Countries', 'Appointment scheduling, cover letters, flight itineraries, hotel vouchers & travel insurance.', '', 'fa-solid fa-passport', '', null, ''],
            ['visa', '', '', 'Sultanate of Oman', 'Direct tourist and visit e-visa processing coordinated with our Muscat partner Israh Holidays.', '', 'fa-solid fa-stamp', '', null, ''],
            ['visa', '', '', 'UAE & Dubai', '30 Days and 60 Days Express tourist visas with instant verification and OK-to-Board updates.', '', 'fa-solid fa-plane-departure', '', null, ''],
            ['visa', '', '', 'Singapore', 'Authorized E-Visa filing through ICA accredited channels with rapid turnaround times.', '', 'fa-solid fa-file-invoice', '', null, ''],
            ['visa', '', '', 'Malaysia', 'Malaysia eNTRI / Tourist E-Visa documentation assistance, passport validity check & flights.', '', 'fa-solid fa-earth-asia', '', null, ''],
            ['umrah', '', 'Affordable Family Group', 'Classic Near-Haram Group', 'Walking distance hotels with wholesome Indian buffet meals, roundtrip transfers, visa, and guide.', '', '', '15 Days', 89999, "15 Days Complete Tour\nReturn Air Tickets (Chennai/Trichy)\nComplete Ziyarah in Makkah & Madinah"],
            ['umrah', '', 'Deluxe Experience', '5★ Clock Tower VIP Package', 'Zero meters from the Kaaba. Stay at Fairmont Clock Tower Makkah & Oberoi Madinah with VIP transfers.', '', '', '', 128000, "5-Star Haram Facing Properties\nHaramain High-Speed Rail VIP\nPrivate Chauffeured GMC Transfers"],
        ];
        foreach ($items as $i => [$sec, $cat, $badge, $title, $desc, $img, $icon, $dur, $price, $feat]) {
            insert('utt_items', ['section' => $sec, 'category' => $cat, 'badge' => $badge, 'title' => $title, 'description' => $desc, 'image' => $img,
                'icon' => $icon, 'duration' => $dur, 'price' => $price, 'price_note' => '/ person', 'features' => $feat, 'sort' => ($i + 1) * 10, 'active' => 1]);
        }
    }
    if ((int) val('SELECT COUNT(*) FROM utt_contacts') === 0) {
        $c = [
            ['whatsapp', 'Calling & WhatsApp Desk', '919677740015'],
            ['phone', 'Call us', '919677740015'],
            ['email', 'Holidays, Packages & Tickets', 'Holidays@unicorntravelandtourism.com'],
            ['email', 'Visas & Documentation', 'Visas@unicorntravelandtourism.com'],
            ['instagram', 'Instagram', 'https://www.instagram.com/unicorn_travel_tourism'],
            ['location', 'Open in Google Maps', 'Main Road, Lalpet 608301, Tamil Nadu'],
        ];
        foreach ($c as $i => [$k, $l, $v]) insert('utt_contacts', ['kind' => $k, 'label' => $l, 'value' => $v, 'sort' => ($i + 1) * 10, 'active' => 1]);
        setting_set('contacts_managed', '1');
    }
}

$hasAdmin = false;
try { $hasAdmin = (int) val('SELECT COUNT(*) FROM utt_admins') > 0; } catch (Throwable $e) {}
$msg = '';
if ($hasAdmin && user('admin') && is_post() && post('action') === 'upgrade') { csrf_check(); run_schema(); $msg = 'upgraded'; }
if (!$hasAdmin && is_post()) {
    csrf_check();
    $email = strtolower(post('email')); $pass = post('password');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 10) $msg = 'Enter a valid email and a password of at least 10 characters.';
    else {
        run_schema(); seed();
        insert('utt_admins', ['email' => $email, 'name' => post('name') ?: 'Admin', 'password_hash' => password_hash($pass, PASSWORD_DEFAULT), 'created_at' => now()]);
        $msg = 'done'; $hasAdmin = true;
    }
}
?><!DOCTYPE html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title>Install — Unicorn Travel &amp; Tourism</title><link rel="stylesheet" href="admin/admin.css"></head>
<body class="login"><div class="box">
<img src="assets/img/utt-logo-wide.webp" alt="" style="width:100%;border-radius:12px;margin-bottom:16px">
<?php if ($msg === 'done'): ?>
  <h2>✅ Website installed</h2><p>Your content, contacts and admin login are ready.</p>
  <p class="err"><b>Now delete <code>install.php</code></b> from the server.</p><a class="btn" href="admin/">Go to admin</a>
<?php elseif ($msg === 'upgraded'): ?>
  <h2>✅ Database updated</h2><p>Delete <code>install.php</code> again.</p>
<?php elseif ($hasAdmin && user('admin')): ?>
  <h2>Update database</h2><p>Adds new tables from the latest version. Your data is kept.</p>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="upgrade"><button class="btn">Update database</button></form>
<?php elseif ($hasAdmin): ?>
  <h2>Already installed</h2><p>Delete <code>install.php</code> from the server.</p>
<?php else: ?>
  <h2>Install the website</h2><p>Creates the tables, copies in the current content and creates your admin login.</p>
  <?php if ($msg): ?><p class="err"><?= e($msg) ?></p><?php endif; ?>
  <form method="post"><?= csrf_field() ?>
    <label>Your name<input name="name" required></label>
    <label>Admin email (login)<input name="email" type="email" required></label>
    <label>Password (min 10 characters)<input name="password" type="password" minlength="10" required></label>
    <button class="btn">Install</button>
  </form>
<?php endif; ?>
</div></body></html>
