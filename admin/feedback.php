<?php
require dirname(__DIR__) . '/inc/bootstrap.php';
require_role('admin');
$only = get('only') === 'complaints';
$list = rows('SELECT f.*, b.ref, b.from_place, b.to_place, b.travel_date, c.name AS cname, c.phone AS cphone, p.name AS pname
  FROM feedback f JOIN bookings b ON b.id = f.booking_id JOIN customers c ON c.id = b.customer_id LEFT JOIN pilots p ON p.id = f.pilot_id'
  . ($only ? " WHERE f.complaint <> '' OR f.pilot_rating <= 2 OR f.car_rating <= 2 OR f.service_rating <= 2" : '') . ' ORDER BY f.id DESC LIMIT 300');
$avg = row('SELECT AVG(pilot_rating) p, AVG(car_rating) c, AVG(service_rating) s, COUNT(*) n FROM feedback');
admin_head('Feedback');
$st = fn($n) => str_repeat('★', (int) $n) . '<span style="color:#E2E8F0">' . str_repeat('★', 5 - (int) $n) . '</span>';
?>
<h1>Feedback & complaints</h1>
<div class="kpis">
  <div class="kpi"><span>Reviews</span><strong><?= (int) $avg['n'] ?></strong></div>
  <div class="kpi"><span>Pilots avg</span><strong>⭐ <?= number_format((float) $avg['p'], 1) ?></strong></div>
  <div class="kpi"><span>Cars avg</span><strong>⭐ <?= number_format((float) $avg['c'], 1) ?></strong></div>
  <div class="kpi"><span>UniGo service avg</span><strong>⭐ <?= number_format((float) $avg['s'], 1) ?></strong></div>
</div>
<div class="filters"><a class="<?= $only ? '' : 'on' ?>" href="?">All</a><a class="<?= $only ? 'on' : '' ?>" href="?only=complaints">Complaints & low ratings</a></div>
<div class="tbl-wrap"><table class="tbl">
  <tr><th>Booking</th><th>Customer</th><th>Pilot</th><th>Pilot</th><th>Car</th><th>UniGo</th><th>Complaint</th><th>Comment</th></tr>
  <?php foreach ($list as $f): ?>
  <tr>
    <td><a href="booking.php?id=<?= (int) $f['booking_id'] ?>"><?= e($f['ref']) ?></a><br><small class="small"><?= e($f['from_place'] . ' → ' . $f['to_place']) ?></small></td>
    <td><?= e($f['cname']) ?><br><a class="small" href="tel:+<?= e($f['cphone']) ?>"><?= e(show_phone($f['cphone'])) ?></a></td>
    <td><?= e($f['pname'] ?? '—') ?></td>
    <td style="color:var(--gold)"><?= $st($f['pilot_rating']) ?></td><td style="color:var(--gold)"><?= $st($f['car_rating']) ?></td><td style="color:var(--gold)"><?= $st($f['service_rating']) ?></td>
    <td><?= $f['complaint'] ? '<span class="badge red">' . e(COMPLAINTS[$f['complaint']] ?? $f['complaint']) . '</span>' : '—' ?></td>
    <td class="small" style="max-width:280px"><?= e($f['comment']) ?></td>
  </tr>
  <?php endforeach; ?>
</table></div>
<?php admin_foot();
