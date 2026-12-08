<?php
require dirname(__DIR__) . '/inc/bootstrap.php';
require_role('admin');
$defPct = (float) cfg('default_commission', 10);

if (is_post()) {
    csrf_check();
    $r = ride_get((int) post('id'));
    $a = post('action');
    if ($r) {
        $pilotFare = max(0, (int) post('pilot_fare'));
        $pct = post('pct') === '' ? $defPct : (float) post('pct');
        $fare = post('fare_per_seat') !== '' ? (int) post('fare_per_seat') : customer_price_for($pilotFare, $pct);
        $total = max(1, min(12, (int) post('seats_total')));
        $booked = (int) $r['seats_total'] - (int) $r['seats_left'];
        $upd = [
            'from_place' => mb_substr(post('from_place'), 0, 120) ?: $r['from_place'], 'to_place' => mb_substr(post('to_place'), 0, 120) ?: $r['to_place'],
            'ride_date' => valid_date(post('ride_date')) ? post('ride_date') : $r['ride_date'],
            'ride_time' => valid_time(post('ride_time')) ? post('ride_time') : null,
            'pilot_fare' => $pilotFare, 'fare_per_seat' => $fare, 'seats_total' => max($total, $booked), 'seats_left' => max($total, $booked) - $booked,
            'admin_note' => mb_substr(post('admin_note'), 0, 255), 'updated_at' => now(),
        ];
        if ($a === 'publish') $upd['status'] = 'published';
        if ($a === 'reject') $upd = ['status' => 'rejected', 'admin_note' => $upd['admin_note'], 'updated_at' => now()];
        if ($a === 'close') $upd = ['status' => 'closed', 'updated_at' => now()];
        update('rides', (int) $r['id'], $upd);

        $pl = row('SELECT * FROM pilots WHERE id = ?', [$r['pilot_id']]);
        $r2 = ride_get((int) $r['id']);
        $line = "{$r2['from_place']} → {$r2['to_place']}, " . date('d M', strtotime($r2['ride_date'])) . ($r2['ride_time'] ? ' ' . date('g:i A', strtotime($r2['ride_time'])) : '');
        if ($a === 'publish' && $r['status'] !== 'published') {
            notify_whatsapp(null, $pl['phone'], 'pilot', bi("Your UniGo ride $line is approved and live on the website. You get " . money($r2['pilot_fare']) . " per person for {$r2['seats_total']} seats." . ($r2['admin_note'] ? " Note: {$r2['admin_note']}" : ''),
                "உங்கள் UniGo பயணம் $line ஏற்கப்பட்டது, இப்போ வெப்சைட்டில் இருக்கு. ஒருவருக்கு " . money($r2['pilot_fare']) . ", {$r2['seats_total']} இருக்கைகள்.") . "\n" . url('pilot/?tab=rides'));
            flash('Ride published on the website.');
        } elseif ($a === 'reject') {
            notify_whatsapp(null, $pl['phone'], 'pilot', bi("Your UniGo ride offer $line was not approved." . (post('admin_note') ? ' Reason: ' . post('admin_note') : ''),
                "உங்கள் UniGo பயணம் $line ஏற்கப்படவில்லை." . (post('admin_note') ? ' காரணம்: ' . post('admin_note') : '')));
            flash('Ride rejected. Pilot informed.');
        } else flash('Ride saved.');
    }
    redirect(url('admin/rides.php?status=' . get('status', 'open')));
}

$st = get('status', 'open');
$where = $st === 'open' ? "r.status IN ('pending','published') AND r.ride_date >= ?" : 'r.status = ?';
$par = $st === 'open' ? [date('Y-m-d')] : [$st];
$list = rows("SELECT r.*, p.name AS pname, p.phone AS pphone, p.vehicle_type, p.vehicle_no,
    (SELECT COUNT(*) FROM bookings b WHERE b.ride_id = r.id AND b.status <> 'cancelled') AS nbook
    FROM rides r JOIN pilots p ON p.id = r.pilot_id WHERE $where ORDER BY r.status = 'pending' DESC, r.ride_date, r.ride_time", $par);
admin_head('Pilot rides');
?>
<h1>Pilot rides</h1>
<p class="small" style="margin-bottom:12px">Trips offered by Pilots. Check and edit the details, set the customer price (Pilot's fare + your commission), then <b>Publish</b> — it appears in “Available rides” on the home page. Customers book seats and can add extra for faster confirmation. Bookings still come to you to call and confirm.</p>
<div class="filters"><?php foreach (['open' => 'Pending & live', 'pending' => 'Pending', 'published' => 'Live', 'closed' => 'Closed', 'rejected' => 'Rejected'] as $k => $l): ?>
  <a class="<?= $st === $k ? 'on' : '' ?>" href="?status=<?= $k ?>"><?= e($l) ?></a><?php endforeach; ?></div>

<?php foreach ($list as $r): $fid = 'ride' . (int) $r['id']; ?>
  <form method="post" class="panel ride-admin" id="<?= $fid ?>">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
    <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:10px">
      <div><strong>🧑‍✈️ <?= e($r['pname']) ?></strong> · <a href="tel:+<?= e($r['pphone']) ?>"><?= e(show_phone($r['pphone'])) ?></a> · <?= e($r['vehicle_type'] . ' ' . $r['vehicle_no']) ?>
        <?php if ($r['note']): ?><div class="small">Pilot's note: <?= e($r['note']) ?></div><?php endif; ?></div>
      <div><span class="badge <?= ['published' => 'green', 'rejected' => 'red'][$r['status']] ?? 'blue' ?>"><?= e(RIDE_STATUSES[$r['status']]) ?></span>
        <span class="badge"><?= (int) $r['nbook'] ?> booking(s) · <?= (int) $r['seats_left'] ?>/<?= (int) $r['seats_total'] ?> seats left</span></div>
    </div>
    <div class="ride-grid">
      <div class="field"><label>From</label><input name="from_place" list="places" value="<?= e($r['from_place']) ?>"></div>
      <div class="field"><label>To</label><input name="to_place" list="places" value="<?= e($r['to_place']) ?>"></div>
      <div class="field"><label>Date</label><input type="date" name="ride_date" value="<?= e($r['ride_date']) ?>"></div>
      <div class="field"><label>Time (optional)</label><input type="time" name="ride_time" value="<?= e($r['ride_time'] ?? '') ?>"></div>
      <div class="field"><label>Seats</label><input type="number" name="seats_total" min="1" max="12" value="<?= (int) $r['seats_total'] ?>"></div>
      <div class="field"><label>Pilot fare / person</label><input type="number" name="pilot_fare" min="0" value="<?= (int) $r['pilot_fare'] ?>" class="rf-pilot"></div>
      <div class="field"><label>Commission %</label><input type="number" name="pct" step="0.5" value="<?= $r['fare_per_seat'] && $r['pilot_fare'] ? round(($r['fare_per_seat'] - $r['pilot_fare']) / $r['pilot_fare'] * 100, 1) : e($defPct) ?>" class="rf-pct"></div>
      <div class="field"><label>Customer price / person</label><input type="number" name="fare_per_seat" min="0" value="<?= e($r['fare_per_seat'] ?? customer_price_for((int) $r['pilot_fare'], $defPct)) ?>" class="rf-fare"></div>
      <div class="field"><label>Your profit / person</label><div class="rf-profit" style="padding:12px 0;font-weight:800;color:var(--green)"><?= money(($r['fare_per_seat'] ?? customer_price_for((int) $r['pilot_fare'], $defPct)) - $r['pilot_fare']) ?></div></div>
    </div>
    <div class="field"><label>Note to Pilot (optional)</label><input name="admin_note" value="<?= e($r['admin_note']) ?>"></div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
      <?php if ($r['status'] === 'pending'): ?>
        <button class="btn btn-gold" name="action" value="publish">✓ Approve & publish</button>
        <button class="btn btn-ghost" name="action" value="reject" onclick="return confirm('Reject this ride?')">Reject</button>
      <?php elseif ($r['status'] === 'published'): ?>
        <button class="btn btn-navy" name="action" value="save">Save changes</button>
        <button class="btn btn-ghost" name="action" value="close" onclick="return confirm('Close this ride? It disappears from the website.')">Close ride</button>
      <?php else: ?>
        <button class="btn btn-navy" name="action" value="publish">Publish again</button>
      <?php endif; ?>
    </div>
  </form>
<?php endforeach; ?>
<?php if (!$list): ?><div class="panel center small">No rides here. Pilots offer rides from their Pilot app.</div><?php endif; ?>
<?= places_datalist() ?>
<script>
document.querySelectorAll('.ride-admin').forEach(f => {
  const ceil10 = n => Math.ceil(Math.round(n * 100) / 100 / 10) * 10, r = n => '₹' + Math.round(n).toLocaleString('en-IN');
  const pilot = f.querySelector('.rf-pilot'), pct = f.querySelector('.rf-pct'), fare = f.querySelector('.rf-fare'), out = f.querySelector('.rf-profit');
  const show = () => out.textContent = r(+fare.value - +pilot.value);
  const fromPct = () => { fare.value = ceil10(+pilot.value * (1 + (+pct.value || 0) / 100)); show(); };
  pilot.addEventListener('input', fromPct); pct.addEventListener('input', fromPct);
  fare.addEventListener('input', () => { if (+pilot.value) pct.value = ((+fare.value - +pilot.value) / +pilot.value * 100).toFixed(1); show(); });
});
</script>
<?php admin_foot();
