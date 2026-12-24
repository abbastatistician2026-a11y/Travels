<?php
require __DIR__ . '/inc/bootstrap.php';
$vehicles = PILOT_VEHICLES;
$v = ['name' => '', 'phone' => '', 'email' => '', 'town' => '', 'address' => '', 'vehicle' => '', 'vno' => '', 'vehicle_model' => '', 'vehicle_color' => '',
    'dl' => '', 'licence_expiry' => '', 'rc_no' => '', 'insurance_expiry' => '', 'exp' => '', 'notes' => '', 'username' => '', 'password' => ''];
$errors = []; $done = false;

if (is_post()) {
    csrf_check();
    foreach ($v as $k => $_) $v[$k] = post($k);
    if (post('website') !== '') exit;
    // Only name + mobile (and a password to log in) are required; the rest helps us verify you.
    [$row, $e] = pilot_application(['name' => $v['name'], 'phone' => $v['phone'], 'town' => $v['town'], 'address' => $v['address'], 'vehicle' => $v['vehicle'],
        'vehicle_no' => $v['vno'], 'vehicle_model' => $v['vehicle_model'], 'vehicle_color' => $v['vehicle_color'], 'licence' => $v['dl'],
        'licence_expiry' => $v['licence_expiry'], 'rc_no' => $v['rc_no'], 'insurance_expiry' => $v['insurance_expiry'], 'experience' => $v['exp'], 'notes' => $v['notes']]);
    $errors = ['vno' => $e['vehicle_no'] ?? null, 'dl' => $e['licence'] ?? null, 'exp' => $e['experience'] ?? null] + $e;
    $errors = array_filter($errors);
    unset($errors['vehicle_no'], $errors['licence'], $errors['experience']);
    $v['username'] = username_clean($v['username']);
    $errors += account_errors('pilot', 0, ['username' => $v['username'], 'email' => $v['email'], 'password' => $v['password']], true);
    if (!$errors && rate_limited('pilot-reg:' . client_ip(), 5, 3600)) $errors['name'] = 'Too many attempts. Try later.';
    if (!$errors) {
        $row += ['email' => mb_substr(strtolower(trim($v['email'])), 0, 150), 'username' => $v['username'] !== '' ? $v['username'] : null,
            'password_hash' => password_hash($v['password'], PASSWORD_DEFAULT)];
        insert('pilots', $row);
        notify_pilot_application($row, $row['email'], 'website');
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
          <p style="margin:12px 0 20px" data-i18n="pr.thanks2">Thank you! Our team checks your details by hand and will call you to verify your documents before approval.</p>
          <a href="<?= e(url('')) ?>" class="btn btn-navy" data-i18n="au.back">← Back to home</a></div>
      <?php else: ?>
      <h2 data-i18n="pr.title">Register as a Pilot</h2>
      <p class="sub" data-i18n="pr.sub">Apply in a few minutes. Our team handles the rest.</p>
      <form method="post" novalidate>
        <?= csrf_field() ?><input type="text" name="website" class="hp" tabindex="-1" autocomplete="off">
        <div class="alert alert-info" data-i18n="pr.optNote">Only your name, mobile number and a password are required. Most other details are optional, but please fill in what you can — we need them to verify you. Our team checks every Pilot by hand before approval.</div>
        <div class="field"><label data-i18n="pr.name">Full name</label><input name="name" value="<?= e($v['name']) ?>" required><?= ferr($errors, 'name') ?></div>
        <div class="row">
          <div class="field"><label data-i18n="au.mobile">Mobile number</label><div class="phone-input"><span>+91</span><input name="phone" type="tel" inputmode="numeric" maxlength="11" value="<?= e($v['phone']) ?>" required></div><?= ferr($errors, 'phone') ?></div>
          <div class="field"><label><span data-i18n="pr.town">Home town</span> <small data-i18n="pr.opt">(optional)</small></label><input name="town" list="places" value="<?= e($v['town']) ?>"></div>
        </div>
        <div class="field"><label><span data-i18n="pr.address">Address</span> <small data-i18n="pr.opt">(optional)</small></label><input name="address" value="<?= e($v['address']) ?>"></div>
        <div class="row">
          <div class="field"><label><span data-i18n="pr.vehicle">Vehicle type</span> <small data-i18n="pr.opt">(optional)</small></label>
            <select name="vehicle"><option value="">—</option><?php foreach ($vehicles as $vh) echo '<option' . ($v['vehicle'] === $vh ? ' selected' : '') . '>' . e($vh) . '</option>'; ?></select><?= ferr($errors, 'vehicle') ?></div>
          <div class="field"><label><span data-i18n="pr.vno">Vehicle number</span> <small data-i18n="pr.opt">(optional)</small></label><input name="vno" value="<?= e($v['vno']) ?>" placeholder="TN 31 AB 1234" style="text-transform:uppercase"><?= ferr($errors, 'vno') ?></div>
        </div>
        <div class="row">
          <div class="field"><label><span data-i18n="pr.model">Car model</span> <small data-i18n="pr.opt">(optional)</small></label><input name="vehicle_model" value="<?= e($v['vehicle_model']) ?>" placeholder="Dzire, Innova…"></div>
          <div class="field"><label><span data-i18n="pr.colour">Car colour</span> <small data-i18n="pr.opt">(optional)</small></label><input name="vehicle_color" value="<?= e($v['vehicle_color']) ?>"></div>
        </div>
        <div class="row">
          <div class="field"><label><span data-i18n="pr.dl">Driving licence no.</span> <small data-i18n="pr.opt">(optional)</small></label><input name="dl" value="<?= e($v['dl']) ?>" style="text-transform:uppercase"><?= ferr($errors, 'dl') ?></div>
          <div class="field"><label><span data-i18n="pr.dlExp">Licence valid till</span> <small data-i18n="pr.opt">(optional)</small></label><input name="licence_expiry" type="date" value="<?= e($v['licence_expiry']) ?>"><?= ferr($errors, 'licence_expiry') ?></div>
        </div>
        <div class="row">
          <div class="field"><label><span data-i18n="pr.rc">RC number</span> <small data-i18n="pr.opt">(optional)</small></label><input name="rc_no" value="<?= e($v['rc_no']) ?>" style="text-transform:uppercase"></div>
          <div class="field"><label><span data-i18n="pr.insExp">Insurance valid till</span> <small data-i18n="pr.opt">(optional)</small></label><input name="insurance_expiry" type="date" value="<?= e($v['insurance_expiry']) ?>"><?= ferr($errors, 'insurance_expiry') ?></div>
        </div>
        <div class="row">
          <div class="field"><label><span data-i18n="pr.exp">Years of experience</span> <small data-i18n="pr.opt">(optional)</small></label><input name="exp" type="number" min="0" max="50" value="<?= e($v['exp']) ?>"><?= ferr($errors, 'exp') ?></div>
          <div class="field"><label><span data-i18n="pr.notes">Anything else?</span> <small data-i18n="pr.opt">(optional)</small></label><input name="notes" value="<?= e($v['notes']) ?>"></div>
        </div>
        <div class="field"><label data-i18n="rg.email">Email (for login codes &amp; receipts)</label><input name="email" type="email" value="<?= e($v['email']) ?>"><?= ferr($errors, 'email') ?></div>
        <div class="row">
          <div class="field"><label data-i18n="rg.username">Username (optional, must be unique)</label><input name="username" value="<?= e($v['username']) ?>" autocomplete="username"><?= ferr($errors, 'username') ?></div>
          <div class="field"><label data-i18n="au.password">Password</label><input name="password" type="password" minlength="8" autocomplete="new-password" placeholder="8+ characters" data-i18n-ph="au.passPh"><?= ferr($errors, 'password') ?></div>
        </div>
        <p class="small" style="margin:-6px 0 12px" data-i18n="pr.loginNote">After approval, log in with your mobile number, email or username and this password.</p>
        <button class="btn btn-gold btn-block" data-i18n="pr.submit">Submit application</button>
        <div class="help-box" style="margin-top:16px;padding:14px;border:1px dashed var(--gold);border-radius:12px;text-align:center">
          <p class="small" data-i18n="pr.help">Can't fill this form? Call or WhatsApp our team — we will register you.</p>
          <div style="display:flex;gap:8px;justify-content:center;flex-wrap:wrap;margin-top:8px">
            <a class="btn btn-navy btn-sm" href="tel:+<?= e(support_phone()) ?>" data-i18n="pr.call">📞 Call UniGo</a>
            <a class="btn wa-btn btn-sm" target="_blank" rel="noopener" href="<?= e(wa_link(whatsapp_number(), 'Hi UniGo, I want to join as a Pilot. Please help me register.')) ?>" data-i18n="pr.wa">WhatsApp us</a>
          </div></div>
        <p class="small center" style="margin-top:14px"><span data-i18n="pr.have">Already a pilot?</span> <a class="link" href="<?= e(url('login.php?role=pilot')) ?>" data-i18n="pi.login">Pilot login</a></p>
      </form>
      <?php endif; ?>
    </div>
  </main>
  <?= places_datalist() ?>
</div>
<p class="small" style="text-align:center;margin:20px 0"><?= legal_links_html('pilot') ?></p>
<?php page_foot();
