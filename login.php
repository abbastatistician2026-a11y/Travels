<?php
require __DIR__ . '/inc/bootstrap.php';

$role = (post('role') ?: get('role')) === 'pilot' ? 'pilot' : 'customer';
$pending = $_SESSION['otp_pending'] ?? null;
$err = ''; $devCode = null;

if (is_post()) {
    csrf_check();
    if (post('action') === 'send') {
        $phone = norm_phone(post('phone'));
        if (!$phone) {
            $err = 'Enter a valid 10-digit mobile number';
        } elseif ($role === 'pilot' && !($pl = row('SELECT * FROM pilots WHERE phone = ?', [$phone]))) {
            $err = 'This number is not registered as a Pilot. Please register first.';
        } elseif ($role === 'pilot' && $pl['status'] !== 'approved') {
            $err = 'Your Pilot application is still under review. We will call you soon.';
        } else {
            [$ok, $msg, $devCode] = otp_send($phone, $role);
            if ($ok) { $_SESSION['otp_pending'] = $pending = ['phone' => $phone, 'role' => $role]; $_SESSION['otp_dev'] = $devCode; $_SESSION['otp_msg'] = $msg; }
            else $err = $msg;
        }
    } elseif (post('action') === 'verify' && $pending) {
        $code = preg_replace('/\D/', '', post('otp'));
        if (otp_verify($pending['phone'], $pending['role'], $code)) {
            unset($_SESSION['otp_pending'], $_SESSION['otp_dev']);
            if ($pending['role'] === 'pilot') {
                $pl = row('SELECT * FROM pilots WHERE phone = ?', [$pending['phone']]);
                login_user('pilot', (int) $pl['id'], $pl['phone']);
                redirect(url('pilot/'));
            }
            $c = upsert_customer($pending['phone']);
            login_user('customer', (int) $c['id'], $c['phone']);
            redirect(url('my-bookings.php'));
        }
        $err = 'Incorrect or expired OTP. Please try again.';
    } elseif (post('action') === 'change') {
        unset($_SESSION['otp_pending']); $pending = null;
    }
}
if ($pending) $role = $pending['role'];
$devCode = $_SESSION['otp_dev'] ?? null;
page_head('Log in', ['noindex' => true]);
?>
<div class="auth">
  <aside class="auth-side">
    <div style="position:relative;z-index:1">
      <h1 data-i18n="au.welcome">Welcome to<br><span class="gold">UniGo</span></h1>
      <p data-i18n="au.welcomeSub">One account for booking rides today — and on our app tomorrow.</p>
      <ul class="checks hide-sm">
        <li data-i18n="au.p1">Verified pilots</li>
        <li data-i18n="au.p2">Clear fares</li>
        <li data-i18n="au.p3">Doorstep pickup</li>
      </ul>
    </div>
  </aside>
  <main class="auth-main">
    <div class="auth-box">
      <h2 data-i18n="au.title">Log in</h2>
      <p class="sub" data-i18n="au.sub">Choose how you ride with us</p>
      <?php if (!$pending): ?>
      <div class="role-switch">
        <a href="?role=customer" class="<?= $role === 'customer' ? 'active' : '' ?>"><span class="emoji">🧳</span><span data-i18n="au.customer">Customer</span></a>
        <a href="?role=pilot" class="<?= $role === 'pilot' ? 'active' : '' ?>"><span class="emoji">🧑‍✈️</span><span data-i18n="au.pilot">Pilot</span></a>
      </div>
      <?php endif; ?>
      <?php if ($err): ?><div class="alert alert-err"><?= e($err) ?></div><?php endif; ?>

      <?php if (!$pending): ?>
        <form method="post">
          <?= csrf_field() ?><input type="hidden" name="action" value="send"><input type="hidden" name="role" value="<?= e($role) ?>">
          <div class="field"><label for="phone" data-i18n="au.mobile">Mobile number</label>
            <div class="phone-input"><span>+91</span><input id="phone" name="phone" type="tel" inputmode="numeric" maxlength="11" placeholder="98765 43210" autocomplete="tel-national" required autofocus></div></div>
          <button class="btn btn-gold btn-block" data-i18n="au.send">Send OTP</button>
        </form>
      <?php else: ?>
        <?php if ($devCode): ?><div class="alert alert-ok">TEST MODE — your OTP is <strong><?= e($devCode) ?></strong></div><?php endif; ?>
        <p class="small" style="margin-bottom:12px"><span data-i18n="au.otpSent">Enter the 6-digit OTP sent to</span> <strong><?= e(str_contains($_SESSION['otp_msg'] ?? '', '@') ? substr($_SESSION['otp_msg'], strlen('OTP sent to your email ')) : show_phone($pending['phone'])) ?></strong></p>
        <form method="post">
          <?= csrf_field() ?><input type="hidden" name="action" value="verify">
          <input class="otp-single" name="otp" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="\d{6}" placeholder="••••••" required autofocus>
          <button class="btn btn-gold btn-block" data-i18n="au.verify">Verify & continue</button>
        </form>
        <form method="post" style="margin-top:12px;display:flex;justify-content:space-between">
          <?= csrf_field() ?>
          <button class="link small" name="action" value="change" data-i18n="au.change">Change number</button>
        </form>
      <?php endif; ?>

      <div class="divider">•</div>
      <?php if ($role === 'customer'): ?>
        <p class="small" data-i18n="au.newCust">New here? Your account is created automatically. You don't need to log in to book.</p>
      <?php else: ?>
        <p class="small"><span data-i18n="au.notPilot">Not a pilot yet?</span> <a class="link" href="<?= e(url('pilot-register.php')) ?>" data-i18n="au.register">Register as Pilot</a></p>
      <?php endif; ?>
    </div>
  </main>
</div>
<?php page_foot();
