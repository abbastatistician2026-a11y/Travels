<?php
require __DIR__ . '/inc/bootstrap.php';
if (user('customer')) redirect(url('my-bookings.php'));
$v = ['name' => '', 'phone' => '', 'email' => '', 'username' => '', 'password' => '', 'offers' => ''];
$errors = [];
if (is_post()) {
    csrf_check();
    foreach ($v as $k => $_) $v[$k] = post($k);
    if (post('website') !== '') exit;
    $v['username'] = username_clean($v['username']);
    $phone = norm_phone($v['phone']);
    if (mb_strlen($v['name']) < 2) $errors['name'] = 'Enter your name.';
    if (!$phone) $errors['phone'] = 'Enter a valid 10-digit mobile number.';
    $existing = $phone ? row('SELECT * FROM customers WHERE phone = ?', [$phone]) : null;
    $errors += account_errors('customer', (int) ($existing['id'] ?? 0), $v, true);
    if ($existing && $existing['password_hash']) $errors['phone'] = 'This mobile number already has an account. Please log in (or use “Forgot password”).';
    elseif ($existing) {
        // Earlier bookings exist for this number: only the person who receives the code on the
        // booking email may take over the account (protects their bookings).
        $errors['phone'] = $existing['email'] !== ''
            ? 'This mobile number already has bookings with us. Use “Log in with a code” on the login page — we will email the address used for those bookings — then set a password.'
            : 'This mobile number already has bookings with us. Please WhatsApp or call UniGo to activate your account.';
    }
    if (!$errors && rate_limited('register:' . client_ip(), 5, 3600)) $errors['name'] = 'Too many attempts. Please try later.';
    if (!$errors) {
        $data = ['name' => mb_substr($v['name'], 0, 100), 'email' => mb_substr($v['email'], 0, 150),
                 'username' => $v['username'] !== '' ? $v['username'] : null,
                 'password_hash' => password_hash($v['password'], PASSWORD_DEFAULT), 'offers_optin' => $v['offers'] ? 1 : 0];
        $id = insert('customers', $data + ['phone' => $phone, 'created_at' => now()]);
        login_user('customer', $id, $phone);
        flash('Welcome to UniGo! Your account is ready.');
        redirect(url('my-bookings.php'));
    }
}
function rerr(array $e, string $k): string { return isset($e[$k]) ? '<span class="field-err">' . e($e[$k]) . '</span>' : ''; }
page_head('Create account', ['noindex' => true]);
?>
<div class="auth">
  <aside class="auth-side"><div style="position:relative;z-index:1">
    <h1 data-i18n="rg.side">Create your<br><span class="gold">UniGo account</span></h1>
    <p data-i18n="rg.sideD">See all your bookings, coupons and live Pilot tracking in one place.</p>
  </div></aside>
  <main class="auth-main">
    <div class="auth-box wide">
      <h2 data-i18n="au.create">Create an account</h2>
      <p class="sub" data-i18n="rg.sub">Log in later with your mobile number, email or username.</p>
      <form method="post" novalidate>
        <?= csrf_field() ?><input type="text" name="website" class="hp" tabindex="-1" autocomplete="off">
        <div class="field"><label data-i18n="pr.name">Full name</label><input name="name" value="<?= e($v['name']) ?>" autocomplete="name" required><?= rerr($errors, 'name') ?></div>
        <div class="row">
          <div class="field"><label data-i18n="au.mobile">Mobile number</label><div class="phone-input"><span>+91</span><input name="phone" type="tel" inputmode="numeric" maxlength="11" value="<?= e($v['phone']) ?>" required></div><?= rerr($errors, 'phone') ?></div>
          <div class="field"><label data-i18n="rg.email">Email (for login codes &amp; receipts)</label><input name="email" type="email" value="<?= e($v['email']) ?>" autocomplete="email"><?= rerr($errors, 'email') ?></div>
        </div>
        <div class="row">
          <div class="field"><label data-i18n="rg.username">Username (optional, must be unique)</label><input name="username" value="<?= e($v['username']) ?>" autocomplete="username" placeholder="e.g. priya.lalpet" data-i18n-ph="rg.userPh"><?= rerr($errors, 'username') ?></div>
          <div class="field"><label data-i18n="au.password">Password</label><input name="password" type="password" minlength="8" autocomplete="new-password" required placeholder="8+ characters" data-i18n-ph="au.passPh"><?= rerr($errors, 'password') ?></div>
        </div>
        <label class="check"><input type="checkbox" name="offers" value="1" <?= $v['offers'] ? 'checked' : '' ?>><span data-i18n="bf.offersOpt">Send me UniGo offers &amp; discounts on WhatsApp (optional)</span></label>
        <button class="btn btn-gold btn-block" data-i18n="au.create">Create an account</button>
        <p class="small center" style="margin-top:12px"><span data-i18n="rg.have">Already have an account?</span> <a class="link" href="<?= e(url('login.php')) ?>" data-i18n="btn.login">Log in</a></p>
      </form>
    </div>
  </main>
</div>
<?php page_foot();
