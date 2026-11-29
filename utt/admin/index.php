<?php
require dirname(__DIR__) . '/inc/bootstrap.php';
admin_require();
$st = get('status', 'open'); $sv = get('service'); $qs = get('q');
$w = []; $p = [];
if ($st === 'open') $w[] = "status IN ('new','contacted','quoted')";
elseif (array_key_exists($st, ENQ_STATUSES)) { $w[] = 'status = ?'; $p[] = $st; }
if (array_key_exists($sv, ENQ_SERVICES)) { $w[] = 'service = ?'; $p[] = $sv; }
if ($qs !== '') { $w[] = '(ref LIKE ? OR name LIKE ? OR phone LIKE ? OR title LIKE ?)'; array_push($p, "%$qs%", "%$qs%", '%' . preg_replace('/\D/', '', $qs) . '%', "%$qs%"); }
$list = rows('SELECT * FROM utt_enquiries' . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . ' ORDER BY id DESC LIMIT 300', $p);
$counts = array_column(rows('SELECT status, COUNT(*) n FROM utt_enquiries GROUP BY status'), 'n', 'status');
admin_head('Enquiries');
$qsf = fn(array $o) => '?' . http_build_query(array_merge(['status' => $st, 'service' => $sv, 'q' => $qs], $o));
?>
<h1>Enquiries</h1>
<form class="row-actions" style="margin-bottom:12px"><input type="hidden" name="status" value="<?= e($st) ?>">
  <input name="q" value="<?= e($qs) ?>" placeholder="Search name, phone, reference…" style="max-width:320px;margin:0"><button class="btn navy sm">Search</button></form>
<div class="filters">
  <a class="<?= $st === 'open' ? 'on' : '' ?>" href="<?= e($qsf(['status' => 'open'])) ?>">Open</a>
  <?php foreach (ENQ_STATUSES as $k => $l): ?><a class="<?= $st === $k ? 'on' : '' ?>" href="<?= e($qsf(['status' => $k])) ?>"><?= e($l) ?> (<?= (int) ($counts[$k] ?? 0) ?>)</a><?php endforeach; ?>
  <a class="<?= $st === 'all' ? 'on' : '' ?>" href="<?= e($qsf(['status' => 'all'])) ?>">All</a>
</div>
<div class="filters"><a class="<?= $sv === '' ? 'on' : '' ?>" href="<?= e($qsf(['service' => ''])) ?>">All services</a>
  <?php foreach (ENQ_SERVICES as $k => $l): ?><a class="<?= $sv === $k ? 'on' : '' ?>" href="<?= e($qsf(['service' => $k])) ?>"><?= e($l) ?></a><?php endforeach; ?></div>
<div class="tbl"><table>
  <tr><th>Ref</th><th>Received</th><th>Request</th><th>Customer</th><th>Travel date</th><th>Status</th></tr>
  <?php foreach ($list as $q): ?>
  <tr class="click" onclick="location.href='enquiry.php?id=<?= (int) $q['id'] ?>'">
    <td><a href="enquiry.php?id=<?= (int) $q['id'] ?>"><b><?= e($q['ref']) ?></b></a><br><span class="small"><?= e(ENQ_SERVICES[$q['service']] ?? $q['service']) ?></span></td>
    <td class="small"><?= e(date('d M, g:i A', strtotime($q['created_at']))) ?></td>
    <td><?= e($q['title']) ?><?= $q['email_status'] === 'failed' ? ' <span class="badge b-new" title="Email to the team failed">email failed</span>' : '' ?></td>
    <td><?= e($q['name']) ?><br><span class="small"><?= e(show_phone($q['phone'])) ?></span></td>
    <td><?= $q['travel_date'] ? e(date('d M Y', strtotime($q['travel_date']))) : '—' ?></td>
    <td><span class="badge b-<?= e($q['status']) ?>"><?= e(ENQ_STATUSES[$q['status']]) ?></span></td>
  </tr>
  <?php endforeach; ?>
  <?php if (!$list): ?><tr><td colspan="6" class="small" style="text-align:center">No enquiries here yet.</td></tr><?php endif; ?>
</table></div>
<?php admin_foot();
