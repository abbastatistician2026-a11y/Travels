<?php
require dirname(__DIR__) . '/inc/bootstrap.php';
require_role('admin');

$status = get('status', 'active');
$qs = get('q');
$where = []; $p = [];
if ($status === 'active') $where[] = "b.status NOT IN ('completed','cancelled')";
elseif ($status === 'pcancel') $where[] = 'b.pilot_cancel_at IS NOT NULL';
elseif (array_key_exists($status, STATUSES)) { $where[] = 'b.status = ?'; $p[] = $status; }
if ($qs !== '') {
    $where[] = '(b.ref LIKE ? OR c.phone LIKE ? OR c.name LIKE ? OR b.from_place LIKE ? OR b.to_place LIKE ?)';
    array_push($p, "%$qs%", '%' . preg_replace('/\D/', '', $qs) . '%', "%$qs%", "%$qs%", "%$qs%");
}
$sql = 'SELECT b.*, c.name AS cname, c.phone AS cphone, pl.name AS pname FROM bookings b JOIN customers c ON c.id = b.customer_id LEFT JOIN pilots pl ON pl.id = b.pilot_id'
    . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY b.travel_date ASC, b.travel_time ASC LIMIT 300';
if ($status !== 'active') $sql = str_replace('ORDER BY b.travel_date ASC, b.travel_time ASC', 'ORDER BY b.id DESC', $sql);
$list = rows($sql, $p);

$k = [
    'call' => (int) val("SELECT COUNT(*) FROM bookings WHERE status = 'requested'"),
    'pcancel' => (int) val('SELECT COUNT(*) FROM bookings WHERE pilot_cancel_at IS NOT NULL'),
    'rcancel' => (int) val('SELECT COUNT(*) FROM rides WHERE cancel_req_at IS NOT NULL'),
    'verify' => (int) val("SELECT COUNT(*) FROM bookings WHERE status = 'payment_review'"),
    'assign' => (int) val("SELECT COUNT(*) FROM bookings WHERE status = 'confirmed' AND pilot_id IS NULL"),
    'rides' => (int) val("SELECT COUNT(*) FROM rides WHERE status = 'pending'"),
    'online' => (int) val("SELECT COUNT(*) FROM pilots WHERE online = 1 AND status = 'approved'"),
    'today' => (int) val("SELECT COUNT(*) FROM bookings WHERE status IN ('paid','matched') AND travel_date = ?", [date('Y-m-d')]),
    'profit' => (int) val("SELECT COALESCE(SUM(total_amount - pilot_fare * CASE WHEN trip_type = 'full' THEN 1 ELSE seats END), 0) FROM bookings WHERE status IN ('paid','completed') AND pilot_fare IS NOT NULL AND paid_at >= ?", [date('Y-m-01 00:00:00')]),
];
admin_head('Bookings');
?>
<h1>Bookings</h1>
<?php if (auto_mode_on()): ?><p class="small" style="margin:-6px 0 12px">⚡ Automatic mode is on — Pilots accept requests themselves. You only need to act on Pilot cancellation requests. <a href="settings.php#rides">Change</a></p><?php endif; ?>
<div class="kpis">
  <?php if ($k['rcancel']): ?><a class="kpi kpi-hot" href="rides.php?status=cancelreq"><span>⚠️ Ride cancel requests</span><strong><?= $k['rcancel'] ?></strong></a><?php endif; ?>
  <?php if ($k['pcancel'] || auto_mode_on()): ?><a class="kpi<?= $k['pcancel'] ? ' kpi-hot' : '' ?>" href="?status=pcancel"><span>⚠️ Pilot cancel requests</span><strong><?= $k['pcancel'] ?></strong></a><?php endif; ?>
  <a class="kpi<?= $k['call'] && !auto_mode_on() ? ' kpi-hot' : '' ?>" href="?status=requested"><span><?= auto_mode_on() ? '🎫 Open requests (on the board)' : '📞 To call & confirm' ?></span><strong><?= $k['call'] ?></strong></a>
  <a class="kpi<?= $k['assign'] ? ' kpi-hot' : '' ?>" href="?status=confirmed"><span>🧑‍✈️ Need a Pilot</span><strong><?= $k['assign'] ?></strong></a>
  <a class="kpi" href="<?= e(url('admin/rides.php?status=pending')) ?>"><span>🛣 Pilot rides to approve</span><strong><?= $k['rides'] ?></strong></a>
  <a class="kpi" href="?status=payment_review"><span>💳 UPI payments to verify</span><strong><?= $k['verify'] ?></strong></a>
  <a class="kpi" href="<?= e(url('admin/pilots.php?status=online')) ?>"><span>🟢 Pilots online now</span><strong><?= $k['online'] ?></strong></a>
  <div class="kpi"><span>🚖 Trips today</span><strong><?= $k['today'] ?></strong></div>
  <div class="kpi"><span>💰 Profit this month (paid)</span><strong><?= money($k['profit']) ?></strong></div>
</div>
<form class="inline-btn" style="max-width:480px;margin-bottom:12px"><input type="hidden" name="status" value="<?= e($status) ?>">
  <input name="q" value="<?= e($qs) ?>" placeholder="Search ref, name, phone or place"><button class="btn btn-navy btn-sm">Search</button></form>
<div class="filters">
  <?php foreach (['active' => 'Active'] + STATUSES + ['all' => 'All'] as $s => $l): ?>
    <a class="<?= $status === $s ? 'on' : '' ?>" href="?status=<?= e($s) ?>"><?= e($l) ?></a>
  <?php endforeach; ?>
</div>
<div class="tbl-wrap"><table class="tbl">
  <tr><th>Ref</th><th>Pickup</th><th>Trip</th><th>Customer</th><th>Seats</th><th>Total</th><th>Pilot</th><th>Status</th></tr>
  <?php foreach ($list as $b): ?>
    <tr class="click" onclick="location.href='booking.php?id=<?= (int) $b['id'] ?>'">
      <td><a href="booking.php?id=<?= (int) $b['id'] ?>"><strong><?= e($b['ref']) ?></strong></a><br><small class="small"><?= e(TRIP_TYPES[$b['trip_type']]) ?><?= $b['trip_type'] === 'full' && !empty($b['vehicle']) ? ' · ' . e(ucfirst($b['vehicle'])) . (!empty($b['round_trip']) ? ' · return' : '') : '' ?><?= $b['fare_mode'] === 'estimate' ? ' · estimate' : '' ?></small></td>
      <td><?= e(date('d M', strtotime($b['travel_date']))) ?><br><small class="small"><?= e(date('g:i A', strtotime($b['travel_time']))) ?></small></td>
      <td><?= e($b['from_place']) ?> → <?= e($b['to_place']) ?></td>
      <td><?= e($b['cname']) ?><br><small class="small"><?= e(show_phone($b['cphone'])) ?></small></td>
      <td><?= (int) $b['seats'] ?></td>
      <td><?= $b['total_amount'] === null ? '<span class="badge">' . e($b['fare_mode'] === 'request' ? 'price?' : '—') . '</span>' : money($b['total_amount']) ?></td>
      <td><?= e($b['pname'] ?? '—') ?></td>
      <td><?= status_badge($b['status']) ?><?= !empty($b['declined_count']) && !$b['pilot_id'] ? '<br><span class="badge red">Pilot declined</span>' : '' ?><?= !empty($b['pilot_cancel_at']) ? '<br><span class="badge red">Pilot asks to cancel</span>' : '' ?><?= (int) $b['extra_per_seat'] ? '<br><span class="badge green">+' . money($b['extra_per_seat']) . ' extra</span>' : '' ?></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$list): ?><tr><td colspan="8" class="center small">No bookings here.</td></tr><?php endif; ?>
</table></div>
<?php admin_foot();
