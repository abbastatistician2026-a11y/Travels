<?php
/* Owner: add or edit a Pilot. Every field is optional — fill in what you have. */
require dirname(__DIR__) . '/inc/bootstrap.php';
require_role('admin');
$id = (int) get('id');
$p = $id ? row('SELECT * FROM pilots WHERE id = ?', [$id]) : null;
if ($id && !$p) { http_response_code(404); exit('Not found'); }
$vehicles = ['', 'Sedan (4 seats)', 'SUV (6–7 seats)', 'Innova / MUV', 'Tempo Traveller', 'Hatchback (4 seats)'];
$errors = [];

if (is_post()) {
    csrf_check();
    if (post('action') === 'delete' && $p) {
        if (val("SELECT COUNT(*) FROM bookings WHERE pilot_id = ? AND status NOT IN ('completed','cancelled')", [$id])) {
            flash('This Pilot has active trips. Reassign them first (or set status to Blocked).', 'err');
            redirect(url('admin/pilot.php?id=' . $id));
        }
        q('DELETE FROM pilots WHERE id = ?', [$id]);
        flash('Pilot deleted.');
        redirect(url('admin/pilots.php'));
    }
    $str = fn($k, $n) => mb_substr(post($k), 0, $n);
    $date = fn($k) => valid_date(post($k)) ? post($k) : null;
    $phoneRaw = post('phone');
    $phone = $phoneRaw === '' ? null : norm_phone($phoneRaw);
    if ($phoneRaw !== '' && !$phone) $errors['phone'] = 'Enter a valid 10-digit mobile number (or leave empty).';
    elseif ($phone && val('SELECT id FROM pilots WHERE phone = ? AND id <> ?', [$phone, $id])) $errors['phone'] = 'Another Pilot already uses this number.';
    $acct = ['username' => username_clean(post('username')), 'email' => post('email'), 'password' => post('password')];
    $errors += account_errors('pilot', $id, $acct, false);
    $data = [
        'name' => $str('name', 100), 'phone' => $phone, 'email' => $str('email', 150), 'username' => $acct['username'] !== '' ? $acct['username'] : null,
        'address' => $str('address', 255), 'town' => $str('town', 80),
        'vehicle_type' => in_array(post('vehicle_type'), $vehicles, true) ? post('vehicle_type') : '',
        'vehicle_model' => $str('vehicle_model', 60), 'vehicle_color' => $str('vehicle_color', 30),
        'vehicle_no' => strtoupper(preg_replace('/[^A-Za-z0-9]/', '', post('vehicle_no'))), 'seats' => post('seats') === '' ? null : max(1, min(20, (int) post('seats'))),
        'licence_no' => strtoupper($str('licence_no', 30)), 'licence_expiry' => $date('licence_expiry'),
        'rc_no' => strtoupper($str('rc_no', 30)), 'insurance_expiry' => $date('insurance_expiry'), 'permit_expiry' => $date('permit_expiry'),
        'experience' => max(0, (int) post('experience')), 'notes' => $str('notes', 500),
        'status' => in_array(post('status'), ['approved', 'pending', 'blocked'], true) ? post('status') : 'approved',
    ];
    // Optional payout details (UPI / bank) — stored encrypted.
    [$payData, $payErr] = pilot_pay_input($_POST, $p);
    $errors += $payErr;
    $data += $payData;
    if ($acct['password'] !== '') $data['password_hash'] = password_hash($acct['password'], PASSWORD_DEFAULT);
    // Optional photos: Pilot's face and their car (shown to the customer once this Pilot is assigned).
    foreach (['photo' => 'pilots', 'car_photo' => 'cars'] as $pf => $dir) {
        if (post("del_$pf") && $p) { delete_photo($p[$pf] ?? null); $data[$pf] = null; }
        [$path, $err] = save_photo($pf, $dir);
        if ($err) $errors[$pf] = $err;
        elseif ($path) { if ($p) delete_photo($p[$pf] ?? null); $data[$pf] = $path; }
    }
    if (!$errors) {
        if ($p) { update('pilots', $id, $data); flash('Pilot saved.'); }
        else { $id = insert('pilots', $data + ['created_at' => now(), 'online' => 0]); flash('Pilot added.' . ($data['status'] === 'approved' && ($data['phone'] || $data['username'] || $data['email']) && $acct['password'] !== '' ? ' They can log in now.' : '')); }
        redirect(url('admin/pilot.php?id=' . $id));
    }
    $p = array_merge($p ?? [], $data, ['phone' => $phoneRaw]);
}
$v = fn($k) => e($p[$k] ?? '');
admin_head($p ? 'Pilot ' . ($p['name'] ?: '#' . $id) : 'Add Pilot');
$fe = fn($k) => isset($errors[$k]) ? '<span class="field-err">' . e($errors[$k]) . '</span>' : '';
?>
<p class="small"><a href="<?= e(url('admin/pilots.php')) ?>">← All Pilots</a></p>
<h1><?= $p && $id ? e($p['name'] ?: 'Pilot #' . $id) : 'Add a Pilot' ?></h1>
<p class="small" style="margin-bottom:12px">Every field is optional — save now and fill in the rest later. To let the Pilot log in, give them a <b>mobile number, email or username</b>, a <b>password</b>, and set status to <b>Approved</b>.</p>
<?php if ($errors): ?><div class="alert alert-err">Please check the highlighted fields.</div><?php endif; ?>
<form method="post" enctype="multipart/form-data" class="admin-grid" style="grid-template-columns:1fr 1fr" autocomplete="off">
  <?= csrf_field() ?>
  <div class="panel">
    <h3>Pilot &amp; login</h3>
    <div class="field"><label>Full name</label><input name="name" value="<?= $v('name') ?>"></div>
    <div class="row">
      <div class="field"><label>Mobile number</label><input name="phone" value="<?= e(isset($p['phone']) && strlen((string) $p['phone']) === 12 ? substr($p['phone'], 2) : ($p['phone'] ?? '')) ?>" inputmode="numeric"><?= $fe('phone') ?></div>
      <div class="field"><label>Email</label><input name="email" type="email" value="<?= $v('email') ?>"><?= $fe('email') ?></div>
    </div>
    <div class="row">
      <div class="field"><label>Username (unique)</label><input name="username" value="<?= $v('username') ?>" autocomplete="off"><?= $fe('username') ?></div>
      <div class="field"><label><?= !empty($p['password_hash']) ? 'New password (leave empty to keep)' : 'Password (8+ characters)' ?></label><input name="password" type="password" autocomplete="new-password"><?= $fe('password') ?></div>
    </div>
    <div class="row">
      <div class="field"><label>Status</label><select name="status"><?php foreach (['approved' => 'Approved — can log in', 'pending' => 'Pending', 'blocked' => 'Blocked'] as $k => $l) echo '<option value="' . $k . '"' . (($p['status'] ?? 'approved') === $k ? ' selected' : '') . '>' . $l . '</option>'; ?></select></div>
      <div class="field"><label>Experience (years)</label><input name="experience" type="number" min="0" value="<?= $v('experience') ?>"></div>
    </div>
    <div class="row">
      <div class="field"><label>Home town</label><input name="town" list="places" value="<?= $v('town') ?>"></div>
      <div class="field"><label>Address</label><input name="address" value="<?= $v('address') ?>"></div>
    </div>
    <div class="field"><label>Pilot photo — optional (customers see it after this Pilot is assigned)</label>
      <?php if (!empty($p['photo'])): ?><img src="<?= e(photo_url($p['photo'])) ?>" alt="" class="thumb-prev round"><label class="check"><input type="checkbox" name="del_photo" value="1"><span>Remove photo</span></label><?php endif; ?>
      <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" capture="user"><?= $fe('photo') ?></div>
    <div class="field"><label>Notes (only you see these)</label><textarea name="notes" rows="3"><?= $v('notes') ?></textarea></div>
  </div>
  <div class="panel">
    <h3>Car &amp; documents</h3>
    <div class="row">
      <div class="field"><label>Vehicle type</label><select name="vehicle_type"><?php foreach ($vehicles as $vt) echo '<option value="' . e($vt) . '"' . (($p['vehicle_type'] ?? '') === $vt ? ' selected' : '') . '>' . e($vt ?: '—') . '</option>'; ?></select></div>
      <div class="field"><label>Seats for passengers</label><input name="seats" type="number" min="1" max="20" value="<?= $v('seats') ?>"></div>
    </div>
    <div class="row">
      <div class="field"><label>Make &amp; model</label><input name="vehicle_model" value="<?= $v('vehicle_model') ?>" placeholder="e.g. Maruti Dzire"></div>
      <div class="field"><label>Colour</label><input name="vehicle_color" value="<?= $v('vehicle_color') ?>" placeholder="White"></div>
    </div>
    <div class="row">
      <div class="field"><label>Vehicle number</label><input name="vehicle_no" value="<?= $v('vehicle_no') ?>" placeholder="TN31AB1234" style="text-transform:uppercase"></div>
      <div class="field"><label>RC number</label><input name="rc_no" value="<?= $v('rc_no') ?>" style="text-transform:uppercase"></div>
    </div>
    <div class="row">
      <div class="field"><label>Driving licence number</label><input name="licence_no" value="<?= $v('licence_no') ?>" style="text-transform:uppercase"></div>
      <div class="field"><label>Licence valid until</label><input name="licence_expiry" type="date" value="<?= $v('licence_expiry') ?>"></div>
    </div>
    <div class="row">
      <div class="field"><label>Insurance valid until</label><input name="insurance_expiry" type="date" value="<?= $v('insurance_expiry') ?>"></div>
      <div class="field"><label>Permit valid until</label><input name="permit_expiry" type="date" value="<?= $v('permit_expiry') ?>"></div>
    </div>
    <div class="field"><label>Car photo — optional (shown on the booking and while tracking the ride)</label>
      <?php if (!empty($p['car_photo'])): ?><img src="<?= e(photo_url($p['car_photo'])) ?>" alt="" class="thumb-prev"><label class="check"><input type="checkbox" name="del_car_photo" value="1"><span>Remove photo</span></label><?php endif; ?>
      <input type="file" name="car_photo" accept="image/jpeg,image/png,image/webp" capture="environment"><?= $fe('car_photo') ?></div>
    <?php foreach (['licence_expiry' => 'Licence', 'insurance_expiry' => 'Insurance', 'permit_expiry' => 'Permit'] as $k => $l): if (!empty($p[$k]) && $p[$k] < date('Y-m-d', strtotime('+30 days'))): ?>
      <div class="alert alert-err"><?= $l ?> <?= $p[$k] < date('Y-m-d') ? 'has EXPIRED' : 'expires soon' ?> (<?= e(date('d M Y', strtotime($p[$k]))) ?>).</div>
    <?php endif; endforeach; ?>
    <?php if (!empty($p['last_loc_at'])): ?><p class="small">Last live location: <?= e(date('d M, g:i A', strtotime($p['last_loc_at']))) ?> · <a href="<?= e(gmaps_link($p['last_lat'], $p['last_lng'])) ?>" target="_blank" rel="noopener">open map</a></p><?php endif; ?>
  </div>
  <?php $pay = $p ? pilot_pay_get($p) : ['upi' => '', 'holder' => '', 'account' => '', 'ifsc' => '', 'bank' => '']; ?>
  <div class="panel" style="grid-column:1/-1">
    <h3>💳 Payment details <span class="small">(optional — for paying this Pilot; stored encrypted, never shown to passengers)</span></h3>
    <div class="row">
      <div class="field"><label>UPI ID or UPI mobile number</label><input name="pay_upi" value="<?= e($pay['upi']) ?>" placeholder="name@okaxis or 9876543210" autocomplete="off"><?= $fe('pay_upi') ?></div>
      <div class="field"><label>Account holder name</label><input name="pay_holder" value="<?= e($pay['holder']) ?>" autocomplete="off"></div>
    </div>
    <div class="row">
      <div class="field"><label>Bank account number</label><input name="pay_account" value="<?= e($pay['account']) ?>" inputmode="numeric" autocomplete="off"><?= $fe('pay_account') ?></div>
      <div class="field"><label>IFSC code</label><input name="pay_ifsc" value="<?= e($pay['ifsc']) ?>" placeholder="SBIN0001234" style="text-transform:uppercase" autocomplete="off"><?= $fe('pay_ifsc') ?></div>
      <div class="field"><label>Bank &amp; branch</label><input name="pay_bankname" value="<?= e($pay['bank']) ?>" autocomplete="off"></div>
    </div>
    <p class="small">Leave a field empty to remove it. The Pilot can also fill these in the UniGo Pilot app (Account → Payment details).</p>
  </div>
  <div style="grid-column:1/-1;display:flex;gap:10px;flex-wrap:wrap">
    <button class="btn btn-gold"><?= $id ? 'Save Pilot' : 'Add Pilot' ?></button>
    <?php if ($id): ?><button class="btn btn-ghost" name="action" value="delete" onclick="return confirm('Delete this Pilot? (Their past trips stay.)')">Delete Pilot</button><?php endif; ?>
  </div>
</form>
<?= places_datalist() ?>
<?php admin_foot();
