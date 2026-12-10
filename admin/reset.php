<?php
/* Forgot password: email a one-time reset link (valid 30 minutes) to the admin inbox(es). Only a hash of the link is stored. */
require dirname(__DIR__) . '/inc/bootstrap.php';
if (user('admin')) redirect(url('admin/'));

$id = (int) get('id');
$tok = get('t');
$err = $msg = '';

function reset_entry(int $id): ?array {
    $j = json_decode(setting('pwreset_' . $id), true);
    return is_array($j) && isset($j['h'], $j['exp']) ? $j : null;
}
function reset_valid(int $id, string $tok): bool {
    $r = reset_entry($id);
    return $r && $tok !== '' && $r['exp'] >= time() && hash_equals($r['h'], hash('sha256', $tok));
}

$mode = ($id && $tok) ? (reset_valid($id, $tok) ? 'set' : 'bad') : 'ask';

if (is_post()) {
    csrf_check();
    if ($mode === 'ask') {
        if (rate_limited('pwreset-ip:' . client_ip(), 5, 3600) || rate_limited('pwreset-all', 10, 3600)) {
            $err = 'Too many requests. Please try again in an hour.';
        } else {
            foreach (rows('SELECT id, email, name FROM admins ORDER BY id') as $a) {
                $t = rand_token(32);
                setting_set('pwreset_' . $a['id'], json_encode(['h' => hash('sha256', $t), 'exp' => time() + 1800]));
                $link = url('admin/reset.php?id=' . $a['id'] . '&t=' . $t);
                send_email($a['email'], 'Reset your owner password — UniGo', email_layout('Reset your admin password',
                    '<p>Hi ' . e($a['name'] ?: 'there') . ',</p><p>Someone asked to reset the admin password (UniGo owner + UTT admin) for <b>' . e($a['email']) . '</b>.</p>'
                    . '<p><a href="' . e($link) . '" style="display:inline-block;background:#14213D;color:#fff;padding:12px 20px;border-radius:999px;text-decoration:none;font-weight:bold">Set a new password</a></p>'
                    . '<p style="font-size:13px;color:#6B7280">This link works once and expires in 30 minutes. If you did not ask for this, ignore this email: your password stays the same.</p>'));
            }
            $msg = 'Done. A reset link has been sent to the admin email inbox. Open it within 30 minutes. (Check Spam too.)';
        }
    } elseif ($mode === 'set') {
        $p = (string) ($_POST['password'] ?? '');
        if (rate_limited('pwreset-set:' . client_ip(), 10, 900)) $err = 'Too many attempts. Try again in 15 minutes.';
        elseif (strlen($p) < 10) $err = 'Use at least 10 characters.';
        elseif ($p !== (string) ($_POST['password2'] ?? '')) $err = 'The two passwords do not match.';
        else {
            update('admins', $id, ['password_hash' => password_hash($p, PASSWORD_DEFAULT)]);
            setting_set('pwreset_' . $id, '');
            $email = (string) val('SELECT email FROM admins WHERE id = ?', [$id]);
            flash('Password changed. Log in with ' . $email . ' and your new password.');
            redirect(url('admin/login.php'));
        }
    }
}
?><!DOCTYPE html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<meta name="referrer" content="no-referrer">
<title>Reset password — UniGo</title><link rel="icon" href="<?= e(asset('img/favicon.png')) ?>"><link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>"></head>
<body class="auth-main" style="min-height:100vh"><div class="auth-box">
  <img src="<?= e(asset('img/unigo-logo.png')) ?>" alt="UniGo" style="height:56px;margin-bottom:18px">
  <h2>Reset owner password</h2>
  <?php if ($err): ?><div class="alert alert-err"><?= e($err) ?></div><?php endif; ?>
  <?php if ($msg): ?><div class="alert alert-ok"><?= e($msg) ?></div><?php endif; ?>
  <?php if ($mode === 'ask' && !$msg): ?>
    <p class="sub">We'll email a reset link to the owner email address. The new password works for both the UniGo owner login and the UTT website admin.</p>
    <form method="post"><?= csrf_field() ?><button class="btn btn-gold btn-block">Email me a reset link</button></form>
  <?php elseif ($mode === 'set'): ?>
    <form method="post"><?= csrf_field() ?>
      <div class="field"><label>New password (10+ characters)</label><input name="password" type="password" minlength="10" autocomplete="new-password" required autofocus></div>
      <div class="field"><label>Type it again</label><input name="password2" type="password" minlength="10" autocomplete="new-password" required></div>
      <button class="btn btn-gold btn-block">Save new password</button>
    </form>
  <?php elseif ($mode === 'bad'): ?>
    <div class="alert alert-err">This link has expired or was already used.</div>
    <a class="btn btn-gold btn-block" href="<?= e(url('admin/reset.php')) ?>">Send a new link</a>
  <?php endif; ?>
  <p style="margin-top:16px;text-align:center"><a href="<?= e(url('admin/login.php')) ?>">← Back to login</a></p>
</div></body></html>
