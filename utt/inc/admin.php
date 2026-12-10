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

/* ---- One login for both sites ----
   The UTT admin uses the UniGo owner account (UniGo table `admins`), so the same email + password work on both.
   Same database: read it directly. Different database: connect with UniGo's own settings file (unigo-config.php).
   Falls back to UTT's own `utt_admins` only if no UniGo account can be found. */
function admin_store(): array {
    static $s = null;
    if ($s) return $s;
    try { if ((int) val('SELECT COUNT(*) FROM admins') > 0) return $s = [db(), 'admins']; } catch (Throwable $e) {}
    foreach ([dirname(ROOT) . '/unigo-config.php', dirname(ROOT, 2) . '/unigo-config.php', ROOT . '/unigo/inc/config.php'] as $f) {
        if (!is_file($f)) continue;
        try {
            $c = (function ($f) { return require $f; })($f);
            $d = $c['db'] ?? [];
            if (($d['driver'] ?? 'mysql') === 'sqlite') $pdo = new PDO('sqlite:' . $d['sqlite_path']);
            else $pdo = new PDO(sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', $d['host'] ?? 'localhost', $d['name'] ?? ''), $d['user'] ?? '', $d['pass'] ?? '');
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            if ((int) $pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn() > 0) return $s = [$pdo, 'admins'];
        } catch (Throwable $e) {}
    }
    return $s = [db(), 'utt_admins'];
}
function admin_sql(string $sql, array $p = []): PDOStatement {
    [$pdo, $t] = admin_store();
    $st = $pdo->prepare(str_replace('{T}', $t, $sql));
    $st->execute($p);
    return $st;
}
function admin_by_email(string $email): ?array { return admin_sql('SELECT * FROM {T} WHERE email = ?', [strtolower(trim($email))])->fetch(PDO::FETCH_ASSOC) ?: null; }
function admin_by_id(int $id): ?array { return admin_sql('SELECT * FROM {T} WHERE id = ?', [$id])->fetch(PDO::FETCH_ASSOC) ?: null; }
function admin_list(): array { return admin_sql('SELECT id, email, name FROM {T} ORDER BY id')->fetchAll(PDO::FETCH_ASSOC); }
function admin_set_password(int $id, string $pass): void { admin_sql('UPDATE {T} SET password_hash = ? WHERE id = ?', [password_hash($pass, PASSWORD_DEFAULT), $id]); }
