<?php
/*
 * One-time installer: creates the database tables, sample routes and the owner login.
 * It refuses to run again once an owner account exists.
 * DELETE THIS FILE from the server after installing.
 */
require __DIR__ . '/inc/bootstrap.php';

function run_schema(): void {
    $sql = file_get_contents(ROOT . '/sql/schema.sql');
    $sql = preg_replace('/^--.*$/m', '', $sql);
    if (cfg('db.driver') === 'sqlite') {
        $sql = str_replace(['INT AUTO_INCREMENT PRIMARY KEY', ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'],
            ['INTEGER PRIMARY KEY AUTOINCREMENT', ''], $sql);
        $sql = preg_replace('/CREATE INDEX (\w+)/', 'CREATE INDEX IF NOT EXISTS $1', $sql);
    }
    foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) {
        try { db()->exec($stmt); }
        catch (PDOException $ex) {
            // "Duplicate key name" when indexes already exist on re-run is fine.
            if (!str_contains($ex->getMessage(), 'Duplicate key name')) throw $ex;
        }
    }
}

function seed_routes(): void {
    if ((int) val('SELECT COUNT(*) FROM routes') > 0) return;
    // [from, to, pilot fare (what the Pilot gets), duration]. Customer fare = pilot fare + commission.
    // Airport drop/pickup from the surrounding towns: ₹3,000 per person to the Pilot.
    // Other fares are SAMPLES — change everything in Admin → Routes & fares.
    $pct = (float) cfg('default_commission', 10);
    $r = [];
    foreach (['Lalpet', 'Chidambaram', 'Kattumannarkoil', 'Sethiathope', 'Bhuvanagiri', 'Srimushnam'] as $town) {
        $r[] = [$town, 'Chennai Airport (MAA)', 3000, '~4.5–5.5 hrs'];
    }
    $r[] = ['Lalpet', 'Chennai', 800, '~5 hrs'];
    $r[] = ['Chidambaram', 'Chennai', 760, '~5 hrs'];
    $r[] = ['Kattumannarkoil', 'Chennai', 850, '~5.5 hrs'];
    $r[] = ['Chidambaram', 'Puducherry', 300, '~1.5 hrs'];
    foreach ($r as $i => [$f, $t, $pilot, $d]) {
        insert('routes', ['from_place' => $f, 'to_place' => $t, 'pilot_fare' => $pilot, 'commission_pct' => $pct,
            'fare_per_seat' => price_with_commission($pilot, $pct), 'full_cab_fare' => null, 'duration' => $d,
            'featured' => in_array($i, [0, 1, 2, 6, 7, 8], true) ? 1 : 0, 'active' => 1]);
    }
}

$hasAdmin = false;
try { $hasAdmin = (int) val('SELECT COUNT(*) FROM admins') > 0; } catch (Throwable $e) {}

$msg = '';
// Already installed: a logged-in owner may re-run the schema to add new tables after an update.
if ($hasAdmin && user('admin') && is_post() && post('action') === 'upgrade') {
    csrf_check();
    run_schema();
    $msg = 'upgraded';
}
if (!$hasAdmin && is_post()) {
    csrf_check();
    $email = strtolower(post('email'));
    $pass = post('password');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 10) {
        $msg = 'Enter a valid email and a password of at least 10 characters.';
    } else {
        run_schema();
        seed_routes();
        insert('admins', ['email' => $email, 'name' => post('name') ?: 'Owner', 'password_hash' => password_hash($pass, PASSWORD_DEFAULT), 'created_at' => now()]);
        $hasAdmin = true;
        $msg = 'done';
    }
}
?><!DOCTYPE html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title>Install UniGo</title><link rel="stylesheet" href="assets/css/style.css"></head>
<body class="auth-main" style="min-height:100vh">
<div class="auth-box">
<?php if ($msg === 'done'): ?>
  <h2>✅ UniGo is installed</h2>
  <p class="sub">Tables, sample routes and your owner login are ready.</p>
  <div class="alert alert-err"><b>Now delete <code>install.php</code></b> from the server (Hostinger File Manager).</div>
  <a class="btn btn-gold btn-block" href="admin/login.php">Go to owner login</a>
<?php elseif ($msg === 'upgraded'): ?>
  <h2>✅ Database updated</h2><p class="sub">New tables were added. Now delete <code>install.php</code> again.</p>
<?php elseif ($hasAdmin && user('admin')): ?>
  <h2>Update database</h2><p class="sub">Adds any new tables from the latest version. Existing data is kept.</p>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="upgrade"><button class="btn btn-gold btn-block">Update database</button></form>
<?php elseif ($hasAdmin): ?>
  <h2>Already installed</h2><p class="sub">Delete <code>install.php</code> from the server. (To update the database after a new version, log in as owner first.)</p>
<?php else: ?>
  <h2>Install UniGo</h2>
  <p class="sub">Creates the database tables and your owner (main head) login.</p>
  <?php if ($msg): ?><div class="alert alert-err"><?= e($msg) ?></div><?php endif; ?>
  <form method="post">
    <?= csrf_field() ?>
    <div class="field"><label>Owner name</label><input name="name" required></div>
    <div class="field"><label>Owner email (login)</label><input name="email" type="email" required></div>
    <div class="field"><label>Password (min 10 characters)</label><input name="password" type="password" minlength="10" required></div>
    <button class="btn btn-gold btn-block">Install</button>
  </form>
<?php endif; ?>
</div></body></html>
