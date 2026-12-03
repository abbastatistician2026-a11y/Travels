<?php
/* UTT admin: login guard + page chrome. */
function admin_require(): array {
    $u = user('admin');
    if (!$u) redirect(url('admin/login.php'));
    return $u;
}
function admin_head(string $title): void {
    admin_require();
    $new = (int) val("SELECT COUNT(*) FROM utt_enquiries WHERE status = 'new'");
    $cur = basename($_SERVER['SCRIPT_NAME'] ?? '');
    $l = fn($f, $t, $n = 0) => '<a class="' . ($cur === $f ? 'on' : '') . '" href="' . e(url('admin/' . $f)) . '">' . $t . ($n ? ' <b class="count">' . $n . '</b>' : '') . '</a>';
    ?><!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex"><title><?= e($title) ?> — UTT Admin</title>
<link rel="icon" href="<?= e(url('assets/img/favicon.png')) ?>"><link rel="stylesheet" href="<?= e(url('admin/admin.css')) ?>"></head><body>
<header class="top"><div class="wrap">
  <a class="brand" href="<?= e(url('admin/')) ?>"><img src="<?= e(url('assets/img/utt-emblem.webp')) ?>" alt=""> UNICORN <small>Admin</small></a>
  <nav><?= $l('index.php', 'Enquiries', $new) ?><?= $l('website.php', 'Website texts') ?><?= $l('items.php', 'Packages &amp; visas') ?><?= $l('contacts.php', 'Contacts') ?>
    <a href="<?= e(url('admin/export.php')) ?>" style="background:#16A34A;color:#fff;border-radius:999px">⬇ Excel</a><a href="<?= e(url('')) ?>" target="_blank">View site ↗</a><a href="<?= e(url('admin/login.php?logout=1')) ?>">Log out</a></nav>
</div></header><main class="wrap"><?= flashes() ?>
<?php
}
function admin_foot(): void { echo '</main></body></html>'; }
