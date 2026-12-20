<?php
require dirname(__DIR__) . '/inc/bootstrap.php';
require_role('admin');
if (is_post()) {
    csrf_check();
    $pl = row('SELECT * FROM pilots WHERE id = ?', [(int) post('id')]);
    $to = ['approve' => 'approved', 'block' => 'blocked', 'pending' => 'pending'][post('action')] ?? null;
    if ($pl && $to) {
        update('pilots', (int) $pl['id'], ['status' => $to, 'online' => $to === 'approved' ? $pl['online'] : 0]);
        if ($to === 'approved' && $pl['status'] !== 'approved') push_user('pilot', [$pl['id']], ['Your UniGo Pilot account is approved ✅', 'You can now accept ride requests and publish rides.'],
            ['உங்க UniGo பைலட் கணக்கு அனுமதிக்கப்பட்டது ✅', 'இப்போ ட்ரிப் கோரிக்கைகளை ஏற்கலாம், ரைடுகளை வெளியிடலாம்.'], ['kind' => 'account']);
        if ($to === 'approved' && $pl['status'] !== 'approved') {
            notify_whatsapp(null, $pl['phone'], 'pilot', bi("Welcome to UniGo, {$pl['name']}! You are now an approved Pilot. Log in with your mobile number, email or username and your password:",
                "UniGo-க்கு வரவேற்குறோம், {$pl['name']}! நீங்க இப்போது அங்கீகரிக்கப்பட்ட பைலட். உங்க மொபைல் எண் / இமெயில் / யூசர்நேம் மற்றும் பாஸ்வேர்டு கொண்டு உள்நுழையுங்க:") . "\n" . url('login.php?role=pilot'));
        }
        flash("{$pl['name']} is now $to.");
    }
    redirect(url('admin/pilots.php?status=' . get('status', 'all')));
}
$st = get('status', 'all');
$list = rows('SELECT p.*, (SELECT COUNT(*) FROM bookings b WHERE b.pilot_id = p.id AND b.status = ?) AS done,
    (SELECT AVG(pilot_rating) FROM feedback f WHERE f.pilot_id = p.id) AS rating,
    (SELECT COUNT(*) FROM feedback f WHERE f.pilot_id = p.id AND f.complaint <> ?) AS complaints
    FROM pilots p' . ($st === 'online' ? " WHERE p.online = 1 AND p.status = 'approved'" : ($st !== 'all' ? ' WHERE p.status = ?' : '')) . ' ORDER BY p.online DESC, p.status = ? DESC, p.created_at DESC',
    $st !== 'all' && $st !== 'online' ? ['completed', '', $st, 'pending'] : ['completed', '', 'pending']);
$nOnline = (int) val("SELECT COUNT(*) FROM pilots WHERE online = 1 AND status = 'approved'");
admin_head('Pilots');
?>
<div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap"><h1>Pilots</h1><a class="btn btn-gold btn-sm" href="pilot.php">+ Add Pilot</a></div>
<div class="filters"><?php foreach (['online' => "🟢 Online now ($nOnline)", 'all' => 'All', 'pending' => 'Waiting for approval', 'approved' => 'Approved', 'blocked' => 'Blocked'] as $k => $l): ?>
  <a class="<?= $st === $k ? 'on' : '' ?>" href="?status=<?= $k ?>"><?= e($l) ?></a><?php endforeach; ?></div>
<p class="small" style="margin-bottom:12px">Before approving: call the Pilot, check the driving licence, RC, insurance, permit and police verification. Approved Pilots can log in with OTP.</p>
<div class="tbl-wrap"><table class="tbl">
  <tr><th>Pilot</th><th>Live status</th><th>Vehicle</th><th>Licence</th><th>Town</th><th>Trips</th><th>Rating</th><th>Status</th><th></th></tr>
  <?php foreach ($list as $pl): ?>
  <tr>
    <td><a href="pilot.php?id=<?= (int) $pl['id'] ?>"><strong><?= e($pl['name'] ?: 'Pilot #' . $pl['id']) ?></strong></a>
      <?php if ($pl['phone']): ?><br><a class="small" href="tel:+<?= e($pl['phone']) ?>"><?= e(show_phone($pl['phone'])) ?></a> · <a class="small" target="_blank" href="<?= e(wa_link($pl['phone'])) ?>">WhatsApp</a><?php endif; ?>
      <br><span class="small"><?= $pl['password_hash'] ? '🔑 can log in' : 'no password yet' ?><?= $pl['username'] ? ' · @' . e($pl['username']) : '' ?></span></td>
    <td><?= pilot_live_badge($pl) ?></td>
    <td><?= e($pl['vehicle_type']) ?><br><small class="small"><?= e($pl['vehicle_no']) ?></small></td>
    <td><?= e($pl['licence_no'] ?: '—') ?><br><small class="small"><?= (int) $pl['experience'] ?> yrs</small></td>
    <td><?= e($pl['town']) ?></td>
    <td><?= (int) $pl['done'] ?></td>
    <td><?= $pl['rating'] ? '⭐ ' . number_format((float) $pl['rating'], 1) : '—' ?><?= $pl['complaints'] ? '<br><span class="badge red">' . (int) $pl['complaints'] . ' complaints</span>' : '' ?></td>
    <td><span class="badge <?= ['approved' => 'green', 'blocked' => 'red'][$pl['status']] ?? '' ?>"><?= e($pl['status']) ?></span></td>
    <td><form method="post" style="display:flex;gap:6px"><a class="btn btn-ghost btn-sm" href="pilot.php?id=<?= (int) $pl['id'] ?>">Edit</a><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $pl['id'] ?>">
      <?php if ($pl['status'] !== 'approved'): ?><button class="btn btn-gold btn-sm" name="action" value="approve">Approve</button><?php endif; ?>
      <?php if ($pl['status'] !== 'blocked'): ?><button class="btn btn-ghost btn-sm" name="action" value="block" onclick="return confirm('Block this Pilot?')">Block</button><?php endif; ?>
    </form></td>
  </tr>
  <?php endforeach; ?>
  <?php if (!$list): ?><tr><td colspan="9" class="center small">No Pilots yet. Share <?= e(url('pilot-register.php')) ?> with drivers.</td></tr><?php endif; ?>
</table></div>
<?php admin_foot();
