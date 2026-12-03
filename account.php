<?php
/* My account — customers and Pilots: username, email, password (and offers for customers). */
require __DIR__ . '/inc/bootstrap.php';
$u = user();
if (!$u || !isset(ROLE_TABLES[$u['role']])) redirect(url('login.php'));
$role = $u['role']; $table = ROLE_TABLES[$role];
$a = row("SELECT * FROM $table WHERE id = ?", [$u['id']]);
if (!$a) { logout_user(); redirect(url('login.php')); }
$errors = [];
if (is_post()) {
    csrf_check();
    $d = ['username' => username_clean(post('username')), 'email' => post('email'), 'password' => post('new_password')];
    $errors = account_errors($role, (int) $a['id'], $d, false);
    // Changing the password needs the current one, unless they just logged in with a code.
    if ($d['password'] !== '' && $a['password_hash'] && empty($_SESSION['code_login']) && !password_verify(post('current_password'), $a['password_hash'])) {
        $errors['current_password'] = 'Your current password is not correct.';
    }
    if (!$errors) {
        $upd = ['username' => $d['username'] !== '' ? $d['username'] : null, 'email' => mb_substr($d['email'], 0, 150)];
        if ($role === 'customer') { $upd['offers_optin'] = post('offers') ? 1 : 0; if (post('name') !== '') $upd['name'] = mb_substr(post('name'), 0, 100); }
        if ($d['password'] !== '') { $upd['password_hash'] = password_hash($d['password'], PASSWORD_DEFAULT); $_SESSION['code_login'] = false; }
        update($table, (int) $a['id'], $upd);
        flash('Your account was updated.');
        redirect(url('account.php'));
    }
    $a = array_merge($a, ['username' => $d['username'], 'email' => $d['email']]);
}
function aerr(array $e, string $k): string { return isset($e[$k]) ? '<span class="field-err">' . e($e[$k]) . '</span>' : ''; }
page_head('My account', ['noindex' => true]);
?>
<section class="page-top"><div class="container"><h1 data-i18n="ac.title">My account</h1><p><?= e($a['name']) ?> · <?= e(show_phone($a['phone'])) ?></p></div></section>
<div class="container narrow" style="padding-bottom:60px">
  <?= flashes() ?>
  <form method="post" class="panel" novalidate>
    <?= csrf_field() ?>
    <?php if ($role === 'customer'): ?><div class="field"><label data-i18n="pr.name">Full name</label><input name="name" value="<?= e($a['name']) ?>"></div><?php endif; ?>
    <div class="row">
      <div class="field"><label data-i18n="rg.username">Username (optional, must be unique)</label><input name="username" value="<?= e($a['username'] ?? '') ?>" autocomplete="username"><?= aerr($errors, 'username') ?></div>
      <div class="field"><label data-i18n="rg.email">Email (for login codes &amp; receipts)</label><input name="email" type="email" value="<?= e($a['email']) ?>"><?= aerr($errors, 'email') ?></div>
    </div>
    <h3 style="margin-top:8px"><?= $a['password_hash'] ? '<span data-i18n="ac.change">Change password</span>' : '<span data-i18n="ac.set">Set a password</span>' ?></h3>
    <div class="row">
      <?php if ($a['password_hash'] && empty($_SESSION['code_login'])): ?>
        <div class="field"><label data-i18n="ac.current">Current password</label><input name="current_password" type="password" autocomplete="current-password"><?= aerr($errors, 'current_password') ?></div>
      <?php endif; ?>
      <div class="field"><label data-i18n="ac.new">New password (leave empty to keep)</label><input name="new_password" type="password" minlength="8" autocomplete="new-password"><?= aerr($errors, 'password') ?></div>
    </div>
    <?php if ($role === 'customer'): ?>
      <label class="check"><input type="checkbox" name="offers" value="1" <?= $a['offers_optin'] ? 'checked' : '' ?>><span data-i18n="bf.offersOpt">Send me UniGo offers &amp; discounts on WhatsApp (optional)</span></label>
    <?php endif; ?>
    <button class="btn btn-gold" data-i18n="ac.save">Save</button>
    <a class="btn btn-ghost" href="<?= e(url($role === 'pilot' ? 'pilot/' : 'my-bookings.php')) ?>" data-i18n="ac.back">Back</a>
  </form>
</div>
<?php page_foot();
