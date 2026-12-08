<?php
require __DIR__ . '/inc/bootstrap.php';

$role = (post('role') ?: get('role')) === 'pilot' ? 'pilot' : 'customer';
$mode = get('mode') === 'code' ? 'code' : 'password';
$pending = $_SESSION['code_pending'] ?? null;          // [role, id, msg, dev]
if ($pending && $mode === 'code') $role = $pending['role'];
$err = '';
$ident = post('identifier');

function finish_login(string $role, array $a, bool $viaCode): never {
    unset($_SESSION['code_pending']);
    login_user($role, (int) $a['id'], (string) $a['phone']);
    $_SESSION['code_login'] = $viaCode;     // allows setting a new password without the old one
    if ($viaCode && !$a['password_hash']) { flash('You are logged in. Set a password so next time is quicker.', 'ok'); redirect(url('account.php')); }
    $next = $_SESSION['after_login'] ?? null; unset($_SESSION['after_login']);
    redirect($next ?: url($role === 'pilot' ? 'pilot/' : 'my-bookings.php'));
}

if (is_post()) {
    csrf_check();
    $a = post('action');
    if ($a === 'password') {
        if (rate_limited('login-ip:' . client_ip(), 10, 900) || rate_limited('login-id:' . strtolower($ident), 6, 900)) {
            $err = 'Too many attempts. Please wait 15 minutes or log in with a code.';
        } else {
            $acct = find_account($role, $ident);
            if (!$acct || !$acct['password_hash'] || !password_verify(post('password'), $acct['password_hash'])) {
                $err = $acct && !$acct['password_hash']
                    ? 'This account has no password yet. Use “Log in with a code” below, then set a password.'
                    : 'Wrong mobile/email/username or password.';
            } elseif ($why = account_block_reason($role, $acct)) {
                $err = $why;
            } else {
                finish_login($role, $acct, false);
            }
        }
    }
    if ($a === 'send') {
        $acct = find_account($role, $ident);
        if (!$acct) {
            $err = $role === 'pilot' ? 'No Pilot account found with that mobile number, email or username.'
                : 'No account found. Check the mobile number / email / username, or create an account.';
        } elseif ($why = account_block_reason($role, $acct)) {
            $err = $why;
        } else {
            [$ok, $msg, $dev] = login_code_send($role, $acct);
            if ($ok) { $_SESSION['code_pending'] = $pending = ['role' => $role, 'id' => (int) $acct['id'], 'msg' => $msg, 'dev' => $dev]; }
            else $err = $msg;
        }
        $mode = 'code';
    }
    // A second tap on "Verify" after the first one already logged in: just continue.
    if ($a === 'verify' && !$pending && user($role)) redirect(url($role === 'pilot' ? 'pilot/' : 'my-bookings.php'));
    if ($a === 'verify' && $pending) {
        $mode = 'code';
        if (login_code_verify($pending['role'], $pending['id'], preg_replace('/\D/', '', post('code')))) {
            $acct = row('SELECT * FROM ' . ROLE_TABLES[$pending['role']] . ' WHERE id = ?', [$pending['id']]);
            if ($acct) finish_login($pending['role'], $acct, true);
        }
        $err = 'Incorrect or expired code. Please try again.';
    }
    if ($a === 'restart') { unset($_SESSION['code_pending']); $pending = null; $mode = 'code'; }
}
$self = fn(array $q = []) => e(url('login.php?' . http_build_query(array_merge(['role' => $role, 'mode' => $mode], $q))));
page_head('Log in', ['noindex' => true]);
?>
<div class="auth">
  <aside class="auth-side">
    <div style="position:relative;z-index:1">
      <h1 data-i18n="au.welcome">Welcome to<br><span class="gold">UniGo</span></h1>
      <p data-i18n="au.welcomeSub">One account for booking rides today — and on our app tomorrow.</p>
      <ul class="checks hide-sm">
        <li data-i18n="au.p1">Verified pilots</li><li data-i18n="au.p2">Clear fares</li><li data-i18n="au.p3">Doorstep pickup</li>
      </ul>
    </div>
  </aside>
  <main class="auth-main">
    <div class="auth-box">
      <h2 data-i18n="au.title">Log in</h2>
      <p class="sub" data-i18n="au.sub2">Use your mobile number, email or username.</p>
      <div class="role-switch">
        <a href="?role=customer&mode=<?= e($mode) ?>" class="<?= $role === 'customer' ? 'active' : '' ?>"><span class="emoji">🧳</span><span data-i18n="au.customer">Customer</span></a>
        <a href="?role=pilot&mode=<?= e($mode) ?>" class="<?= $role === 'pilot' ? 'active' : '' ?>"><span class="emoji">🧑‍✈️</span><span data-i18n="au.pilot">Pilot</span></a>
      </div>
      <?= flashes() ?>
      <?php if ($err): ?><div class="alert alert-err"><?= e($err) ?></div><?php endif; ?>

      <?php if ($mode === 'password'): ?>
        <form method="post">
          <?= csrf_field() ?><input type="hidden" name="action" value="password"><input type="hidden" name="role" value="<?= e($role) ?>">
          <div class="field"><label for="identifier" data-i18n="au.ident">Mobile number, email or username</label>
            <input id="identifier" name="identifier" value="<?= e($ident) ?>" autocomplete="username" required autofocus placeholder="98765 43210 / name@gmail.com / username"></div>
          <div class="field"><label for="password" data-i18n="au.password">Password</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required></div>
          <button class="btn btn-gold btn-block" data-i18n="au.loginBtn">Log in</button>
        </form>
        <p class="small center" style="margin-top:14px"><a class="link" href="<?= $self(['mode' => 'code']) ?>" data-i18n="au.useCode">Forgot password? Log in with a one-time code</a></p>

      <?php elseif (!$pending): ?>
        <form method="post">
          <?= csrf_field() ?><input type="hidden" name="action" value="send"><input type="hidden" name="role" value="<?= e($role) ?>">
          <div class="field"><label for="identifier" data-i18n="au.ident">Mobile number, email or username</label>
            <input id="identifier" name="identifier" value="<?= e($ident) ?>" required autofocus></div>
          <p class="small" style="margin:-6px 0 12px" data-i18n="au.codeWhere">We send a 6-digit code to the email saved on your account<?= cfg('otp.provider') === 'whatsapp' && cfg('whatsapp.enabled') ? ' or your WhatsApp' : '' ?>. The next screen shows exactly where.</p>
          <button class="btn btn-gold btn-block" data-i18n="au.sendCode">Send login code</button>
        </form>
        <p class="small center" style="margin-top:14px"><a class="link" href="<?= $self(['mode' => 'password']) ?>" data-i18n="au.usePw">← Log in with password</a></p>

      <?php else: ?>
        <div class="alert alert-ok"><?= e($pending['msg']) ?><?php if ($pending['dev']): ?> <strong><?= e($pending['dev']) ?></strong><?php endif; ?></div>
        <form method="post" onsubmit="this.querySelector('button').disabled=true">
          <?= csrf_field() ?><input type="hidden" name="action" value="verify">
          <label class="small" for="code" data-i18n="au.enterCode">Enter the 6-digit code</label>
          <input class="otp-single" id="code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="12" pattern="[\d\s-]{6,12}" placeholder="••••••" required autofocus>
          <button class="btn btn-gold btn-block" data-i18n="au.verify">Verify & continue</button>
        </form>
        <form method="post" style="margin-top:12px"><?= csrf_field() ?><button class="link small" name="action" value="restart" data-i18n="au.restart">Use a different account / send again</button></form>
      <?php endif; ?>

      <div class="divider">•</div>
      <?php if ($role === 'customer'): ?>
        <p class="small center"><span data-i18n="au.noAcct">New here?</span> <a class="link" href="<?= e(url('register.php')) ?>" data-i18n="au.create">Create an account</a> · <span data-i18n="au.noNeed">You can also book without an account.</span></p>
      <?php else: ?>
        <p class="small center"><span data-i18n="au.notPilot">Not a pilot yet?</span> <a class="link" href="<?= e(url('pilot-register.php')) ?>" data-i18n="au.register">Register as Pilot</a></p>
      <?php endif; ?>
    </div>
  </main>
</div>
<?php page_foot();
