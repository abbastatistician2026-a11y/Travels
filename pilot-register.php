<?php
require __DIR__ . '/inc/bootstrap.php';
$vehicles = ['Sedan (4 seats)', 'SUV (6–7 seats)', 'Innova / MUV', 'Tempo Traveller'];
$v = ['name' => '', 'phone' => '', 'email' => '', 'town' => '', 'vehicle' => $vehicles[0], 'vno' => '', 'dl' => '', 'exp' => '', 'username' => '', 'password' => ''];
$errors = []; $done = false;

if (is_post()) {
    csrf_check();
    foreach ($v as $k => $_) $v[$k] = post($k);
    if (post('website') !== '') exit;
    $phone = norm_phone($v['phone']);
    $vno = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $v['vno']));
    if (mb_strlen($v['name']) < 2) $errors['name'] = 'Enter your name';
    if (!$phone) $errors['phone'] = 'Enter a valid mobile number';
    elseif (val('SELECT 1 FROM pilots WHERE phone = ?', [$phone])) $errors['phone'] = 'This number is already registered. Please log in.';
    $v['username'] = username_clean($v['username']);
    $errors += account_errors('pilot', 0, ['username' => $v['username'], 'email' => $v['email'], 'password' => $v['password']], true);
    if (!in_array($v['vehicle'], $vehicles, true)) $errors['vehicle'] = 'Choose a vehicle';
    if (!preg_match('/^[A-Z]{2}\d{1,2}[A-Z]{0,3}\d{1,4}$/', $vno)) $errors['vno'] = 'Enter vehicle number like TN31AB1234';
    if (strlen(preg_replace('/\W/', '', $v['dl'])) < 8) $errors['dl'] = 'Enter your driving licence number';
    if ((int) $v['exp'] < 1 || (int) $v['exp'] > 50) $errors['exp'] = 'Enter years of experience';
    if (!$errors && rate_limited('pilot-reg:' . client_ip(), 5, 3600)) $errors['name'] = 'Too many attempts. Try later.';
    if (!$errors) {
        $id = insert('pilots', [
            'phone' => $phone, 'name' => mb_substr($v['name'], 0, 100), 'email' => mb_substr($v['email'], 0, 150),
            'town' => mb_substr($v['town'], 0, 80), 'vehicle_type' => $v['vehicle'], 'vehicle_no' => $vno,
            'licence_no' => strtoupper(mb_substr($v['dl'], 0, 30)), 'experience' => (int) $v['exp'], 'status' => 'pending', 'created_at' => now(),
            'username' => $v['username'] !== '' ? $v['username'] : null, 'password_hash' => password_hash($v['password'], PASSWORD_DEFAULT),
        ]);
        $rowsHtml = email_table(['Name' => $v['name'], 'Mobile' => show_phone($phone), 'Town' => $v['town'], 'Vehicle' => "{$v['vehicle']} $vno", 'Licence' => $v['dl'], 'Experience' => $v['exp'] . ' years']);
        notify_email(null, (string) cfg('owner.email'), 'owner', '[UniGo] New Pilot application — ' . $v['name'],
            email_layout('New Pilot application', $rowsHtml . '<p><a href="' . e(url('admin/pilots.php')) . '">Review in admin</a></p>'));
        notify_whatsapp(null, (string) cfg('owner.phone'), 'owner', "New Pilot application: {$v['name']}, " . show_phone($phone) . ", $vno. " . url('admin/pilots.php'));
        $done = true;
    }
}
function ferr(array $e, string $k): string { return isset($e[$k]) ? '<span class="field-err">' . e($e[$k]) . '</span>' : ''; }
page_head('Become a Pilot');
?>
<div class="auth">
  <aside class="auth-side">
    <div style="position:relative;z-index:1">
      <h1 data-i18n="pr.side">Drive with UniGo.<br><span class="gold">Become a Pilot.</span></h1>
      <p data-i18n="pi.sub">Own a car or drive one? Join our pilot network and get steady trips to Chennai and the airports.</p>
      <ul class="checks hide-sm">
        <li data-i18n="pi.c1">Regular bookings in both directions</li>
        <li data-i18n="pi.c2">Quote your own price on open requests</li>
        <li data-i18n="pi.c3">Your own pilot dashboard</li>
      </ul>
    </div>
  </aside>
  <main class="auth-main">
    <div class="auth-box wide">
      <?php if ($done): ?>
        <div class="center"><div style="font-size:3rem">🎉</div>
          <p style="margin:12px 0 20px" data-i18n="pr.thanks">Thank you! Our team will call you to verify your documents.</p>
          <a href="<?= e(url('')) ?>" class="btn btn-navy" data-i18n="au.back">← Back to home</a></div>
      <?php else: ?>
      <h2 data-i18n="pr.title">Register as a Pilot</h2>
      <p class="sub" data-i18n="pr.sub">Apply in a few minutes. Our team handles the rest.</p>
      <form method="post" novalidate>
        <?= csrf_field() ?><input type="text" name="website" class="hp" tabindex="-1" autocomplete="off">
        <div class="field"><label data-i18n="pr.name">Full name</label><input name="name" value="<?= e($v['name']) ?>" required><?= ferr($errors, 'name') ?></div>
        <div class="row">
          <div class="field"><label data-i18n="au.mobile">Mobile number</label><div class="phone-input"><span>+91</span><input name="phone" type="tel" inputmode="numeric" maxlength="11" value="<?= e($v['phone']) ?>" required></div><?= ferr($errors, 'phone') ?></div>
          <div class="field"><label data-i18n="pr.town">Home town</label><input name="town" list="places" value="<?= e($v['town']) ?>"></div>
        </div>
        <div class="row">
          <div class="field"><label data-i18n="pr.vehicle">Vehicle type</label>
            <select name="vehicle"><?php foreach ($vehicles as $vh) echo '<option' . ($v['vehicle'] === $vh ? ' selected' : '') . '>' . e($vh) . '</option>'; ?></select></div>
          <div class="field"><label data-i18n="pr.vno">Vehicle number</label><input name="vno" value="<?= e($v['vno']) ?>" placeholder="TN 31 AB 1234" style="text-transform:uppercase"><?= ferr($errors, 'vno') ?></div>
        </div>
        <div class="row">
          <div class="field"><label data-i18n="pr.dl">Driving licence no.</label><input name="dl" value="<?= e($v['dl']) ?>" style="text-transform:uppercase"><?= ferr($errors, 'dl') ?></div>
          <div class="field"><label data-i18n="pr.exp">Years of experience</label><input name="exp" type="number" min="1" max="50" value="<?= e($v['exp']) ?>"><?= ferr($errors, 'exp') ?></div>
        </div>
        <div class="field"><label data-i18n="rg.email">Email (for login codes &amp; receipts)</label><input name="email" type="email" value="<?= e($v['email']) ?>"><?= ferr($errors, 'email') ?></div>
        <div class="row">
          <div class="field"><label data-i18n="rg.username">Username (optional, must be unique)</label><input name="username" value="<?= e($v['username']) ?>" autocomplete="username"><?= ferr($errors, 'username') ?></div>
          <div class="field"><label data-i18n="au.password">Password</label><input name="password" type="password" minlength="8" autocomplete="new-password" placeholder="8+ characters"><?= ferr($errors, 'password') ?></div>
        </div>
        <p class="small" style="margin:-6px 0 12px" data-i18n="pr.loginNote">After approval, log in with your mobile number, email or username and this password.</p>
        <button class="btn btn-gold btn-block" data-i18n="pr.submit">Submit application</button>
        <p class="small center" style="margin-top:14px"><span data-i18n="pr.have">Already a pilot?</span> <a class="link" href="<?= e(url('login.php?role=pilot')) ?>" data-i18n="pi.login">Pilot login</a></p>
      </form>
      <?php endif; ?>
    </div>
  </main>
  <?= places_datalist() ?>
</div>
<?php page_foot();
