<?php
/* Owner: customers — search, edit login details (all optional), see who wants offers. */
require dirname(__DIR__) . '/inc/bootstrap.php';
require_role('admin');
$edit = (int) get('id');
$errors = [];
if (is_post()) {
    csrf_check();
    $c = row('SELECT * FROM customers WHERE id = ?', [(int) post('id')]);
    if ($c) {
        $acct = ['username' => username_clean(post('username')), 'email' => post('email'), 'password' => post('password')];
        $errors = account_errors('customer', (int) $c['id'], $acct, false);
        if (!$errors) {
            $upd = ['name' => mb_substr(post('name'), 0, 100), 'email' => mb_substr($acct['email'], 0, 150),
                    'username' => $acct['username'] !== '' ? $acct['username'] : null, 'offers_optin' => post('offers') ? 1 : 0];
            if ($acct['password'] !== '') $upd['password_hash'] = password_hash($acct['password'], PASSWORD_DEFAULT);
            update('customers', (int) $c['id'], $upd);
            flash('Customer saved.');
            redirect(url('admin/customers.php?q=' . rawurlencode(get('q'))));
        }
        $edit = (int) $c['id'];
    }
}
$qs = get('q'); $only = get('offers') === '1';
$w = []; $p = [];
if ($qs !== '') { $w[] = '(name LIKE ? OR phone LIKE ? OR email LIKE ? OR username LIKE ?)'; array_push($p, "%$qs%", '%' . preg_replace('/\D/', '', $qs) . '%', "%$qs%", "%$qs%"); }
if ($only) $w[] = 'offers_optin = 1';
$list = rows('SELECT c.*, (SELECT COUNT(*) FROM bookings b WHERE b.customer_id = c.id) AS trips FROM customers c' . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . ' ORDER BY c.id DESC LIMIT 300', $p);
admin_head('Customers');
?>
<h1>Customers</h1>
<form class="inline-btn" style="max-width:520px;margin-bottom:10px"><input name="q" value="<?= e($qs) ?>" placeholder="Search name, mobile, email or username"><button class="btn btn-navy btn-sm">Search</button></form>
<div class="filters"><a class="<?= $only ? '' : 'on' ?>" href="?">All</a><a class="<?= $only ? 'on' : '' ?>" href="?offers=1">Want offers (<?= (int) val('SELECT COUNT(*) FROM customers WHERE offers_optin = 1') ?>)</a></div>
<p class="small" style="margin-bottom:10px">All fields are optional. Give a customer a password here if they ask you to activate their account. To send an offer to everyone who opted in: <a href="coupons.php#broadcast">Coupons → Send an offer</a>.</p>
<?php if ($errors): ?><div class="alert alert-err"><?= e(implode(' ', $errors)) ?></div><?php endif; ?>
<div class="tbl-wrap"><table class="tbl">
  <tr><th>Customer</th><th>Login</th><th>Trips</th><th>Offers</th><th></th></tr>
  <?php foreach ($list as $c): ?>
    <?php if ($edit === (int) $c['id']): ?>
      <tr><td colspan="5">
        <form method="post" class="row" style="grid-template-columns:repeat(5,1fr) auto;align-items:end;gap:8px">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
          <div class="field" style="margin:0"><label>Name</label><input name="name" value="<?= e($c['name']) ?>"></div>
          <div class="field" style="margin:0"><label>Email</label><input name="email" value="<?= e($c['email']) ?>"></div>
          <div class="field" style="margin:0"><label>Username</label><input name="username" value="<?= e($c['username'] ?? '') ?>"></div>
          <div class="field" style="margin:0"><label>New password</label><input name="password" type="password" autocomplete="new-password" placeholder="leave empty to keep"></div>
          <label class="check" style="margin:0"><input type="checkbox" name="offers" value="1" <?= $c['offers_optin'] ? 'checked' : '' ?>><span>Wants offers</span></label>
          <button class="btn btn-gold btn-sm">Save</button>
        </form>
      </td></tr>
    <?php else: ?>
      <tr>
        <td><strong><?= e($c['name'] ?: '—') ?></strong><br><span class="small"><?= e(show_phone($c['phone'])) ?><?= $c['email'] ? ' · ' . e($c['email']) : '' ?></span></td>
        <td class="small"><?= $c['password_hash'] ? '🔑 password set' : 'no password' ?><?= $c['username'] ? '<br>@' . e($c['username']) : '' ?></td>
        <td><?= (int) $c['trips'] ?></td>
        <td><?= $c['offers_optin'] ? '<span class="badge green">yes</span>' : '—' ?></td>
        <td style="white-space:nowrap"><a class="btn btn-ghost btn-sm" href="?id=<?= (int) $c['id'] ?>&q=<?= e(rawurlencode($qs)) ?>">Edit</a>
          <a class="btn wa-btn btn-sm" target="_blank" rel="noopener" href="<?= e(wa_link($c['phone'])) ?>">WhatsApp</a></td>
      </tr>
    <?php endif; ?>
  <?php endforeach; ?>
  <?php if (!$list): ?><tr><td colspan="5" class="center small">No customers found.</td></tr><?php endif; ?>
</table></div>
<?php admin_foot();
