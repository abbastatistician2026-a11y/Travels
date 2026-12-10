<?php
require dirname(__DIR__) . '/inc/bootstrap.php';
if (get('logout')) { logout_user(); redirect(url('admin/login.php')); }
if (user('admin')) redirect(url('admin/'));
$err = '';
if (is_post()) {
    csrf_check();
    if (rate_limited('admin-login:' . client_ip(), 5, 900)) $err = 'Too many attempts. Try again in 15 minutes.';
    else {
        $a = admin_by_email(post('email'));
        if ($a && password_verify(post('password'), $a['password_hash'])) { login_user('admin', (int) $a['id'], $a['email']); redirect(url('admin/')); }
        $err = 'Wrong email or password.';
    }
}
?><!DOCTYPE html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title>Admin login — Unicorn Travel &amp; Tourism</title><link rel="icon" href="<?= e(url('assets/img/favicon.png')) ?>"><link rel="stylesheet" href="<?= e(url('admin/admin.css')) ?>"></head>
<body class="login"><div class="box">
  <img src="<?= e(url('assets/img/utt-logo-wide.webp')) ?>" alt="Unicorn Travel & Tourism" style="width:100%;border-radius:12px;margin-bottom:14px">
  <h3>Admin login</h3>
  <p style="margin-top:-4px;color:#6B7280;font-size:14px">Use the same email and password as the UniGo owner login.</p>
  <?= flashes() ?>
  <?php if ($err): ?><div class="alert alert-err"><?= e($err) ?></div><?php endif; ?>
  <form method="post"><?= csrf_field() ?>
    <label>Email<input name="email" type="email" autocomplete="username" required autofocus></label>
    <label>Password<input name="password" type="password" autocomplete="current-password" required></label>
    <button class="btn">Log in</button>
  </form>
  <p style="margin-top:14px;text-align:center"><a href="<?= e(url('admin/reset.php')) ?>">Forgot password?</a></p>
</div></body></html>
