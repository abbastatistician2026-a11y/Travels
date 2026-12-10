<?php
require dirname(__DIR__) . '/inc/bootstrap.php';
if (user('admin')) redirect(url('admin/'));
$err = '';
if (is_post()) {
    csrf_check();
    if (rate_limited('admin-login:' . client_ip(), 5, 900)) {
        $err = 'Too many attempts. Try again in 15 minutes.';
    } else {
        $a = row('SELECT * FROM admins WHERE email = ?', [strtolower(post('email'))]);
        if ($a && password_verify(post('password'), $a['password_hash'])) {
            login_user('admin', (int) $a['id'], $a['email']);
            redirect(url('admin/'));
        }
        $err = 'Wrong email or password.';
    }
}
?><!DOCTYPE html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title>Owner login — UniGo</title><link rel="icon" href="<?= e(asset('img/favicon.png')) ?>"><link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>"></head>
<body class="auth-main" style="min-height:100vh"><div class="auth-box">
  <img src="<?= e(asset('img/unigo-logo.png')) ?>" alt="UniGo" style="height:56px;margin-bottom:18px">
  <h2>Owner login</h2><p class="sub">UniGo main head / admin · the same login works for the UTT website admin</p>
  <?= flashes() ?>
  <?php if ($err): ?><div class="alert alert-err"><?= e($err) ?></div><?php endif; ?>
  <form method="post"><?= csrf_field() ?>
    <div class="field"><label>Email</label><input name="email" type="email" autocomplete="username" required autofocus></div>
    <div class="field"><label>Password</label><input name="password" type="password" autocomplete="current-password" required></div>
    <button class="btn btn-gold btn-block">Log in</button>
  </form>
  <p style="margin-top:14px;text-align:center"><a href="<?= e(url('admin/reset.php')) ?>">Forgot password?</a></p>
</div></body></html>
