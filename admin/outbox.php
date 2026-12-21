<?php
require dirname(__DIR__) . '/inc/bootstrap.php';
require_role('admin');
if (is_post()) {
    csrf_check();
    if (post('action') === 'sent') q("UPDATE outbox SET status = 'sent', sent_at = ? WHERE id = ?", [now(), (int) post('id')]);
    if (post('action') === 'all_sent') q("UPDATE outbox SET status = 'sent', sent_at = ? WHERE channel = 'whatsapp' AND status IN ('pending','failed')", [now()]);
    if (post('action') === 'retry_email' && ($m = row("SELECT * FROM outbox WHERE id = ? AND channel = 'email'", [(int) post('id')]))) {
        [$ok, $err] = send_email($m['recipient'], $m['subject'], $m['body']);
        update('outbox', (int) $m['id'], $ok ? ['status' => 'sent', 'sent_at' => now(), 'error' => ''] : ['status' => 'failed', 'error' => mb_substr($err, 0, 250)]);
    }
    redirect(url('admin/outbox.php?tab=' . get('tab', 'pending')));
}
$tab = get('tab', 'pending');
$where = ['pending' => "o.channel = 'whatsapp' AND o.status IN ('pending','failed')", 'email' => "o.channel = 'email'", 'sent' => "o.channel = 'whatsapp' AND o.status = 'sent'"][$tab] ?? '1=1';
$list = rows("SELECT o.*, b.ref FROM outbox o LEFT JOIN bookings b ON b.id = o.booking_id WHERE $where ORDER BY o.id DESC LIMIT 200");
admin_head('Messages');
?>
<h1>Messages</h1>
<?php if (!cfg('whatsapp.enabled')): ?>
  <div class="alert alert-info">WhatsApp automatic sending is <b>off</b> (free mode). Tap <b>Send on WhatsApp</b> for each message — it opens WhatsApp with the text ready — then tap <b>Done</b>. Turn on the WhatsApp Cloud API in the config to send automatically (see the setup guide).</div>
<?php endif; ?>
<div class="filters">
  <a class="<?= $tab === 'pending' ? 'on' : '' ?>" href="?tab=pending">WhatsApp to send</a>
  <a class="<?= $tab === 'sent' ? 'on' : '' ?>" href="?tab=sent">WhatsApp sent</a>
  <a class="<?= $tab === 'email' ? 'on' : '' ?>" href="?tab=email">Emails</a>
</div>
<?php if ($tab === 'pending' && $list): ?>
  <form method="post" style="margin-bottom:10px" data-confirm="Mark all as sent?"><?= csrf_field() ?><input type="hidden" name="action" value="all_sent"><button class="btn btn-ghost btn-sm">Mark all as done</button></form>
<?php endif; ?>
<div class="tbl-wrap"><table class="tbl">
  <tr><th>When</th><th>To</th><th>Booking</th><th>Message</th><th>Status</th><th></th></tr>
  <?php foreach ($list as $m): ?>
  <tr>
    <td class="small"><?= e(date('d M, g:i A', strtotime($m['created_at']))) ?></td>
    <td><span class="badge"><?= e(who_label($m['recipient_label'])) ?></span><br><small class="small"><?= e($m['channel'] === 'email' ? $m['recipient'] : show_phone($m['recipient'])) ?></small></td>
    <td><?= $m['ref'] ? '<a href="booking.php?id=' . (int) $m['booking_id'] . '">' . e($m['ref']) . '</a>' : '—' ?></td>
    <td><div class="msg-body"><?= $m['channel'] === 'email' ? '<b>' . e($m['subject']) . '</b>' : e($m['body']) ?></div><?= $m['error'] ? '<small style="color:#B91C1C">' . e($m['error']) . '</small>' : '' ?></td>
    <td><span class="badge <?= ['sent' => 'green', 'failed' => 'red'][$m['status']] ?? '' ?>"><?= e($m['status']) ?></span></td>
    <td style="white-space:nowrap">
      <?php if ($m['channel'] === 'whatsapp' && $m['status'] !== 'sent'): ?>
        <a class="btn wa-btn btn-sm" target="_blank" rel="noopener" href="<?= e(wa_link($m['recipient'], $m['body'])) ?>">Send on WhatsApp</a>
        <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="action" value="sent"><input type="hidden" name="id" value="<?= (int) $m['id'] ?>"><button class="btn btn-ghost btn-sm">Done</button></form>
      <?php elseif ($m['channel'] === 'email' && $m['status'] === 'failed'): ?>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="retry_email"><input type="hidden" name="id" value="<?= (int) $m['id'] ?>"><button class="btn btn-ghost btn-sm">Retry</button></form>
      <?php endif; ?>
    </td>
  </tr>
  <?php endforeach; ?>
  <?php if (!$list): ?><tr><td colspan="6" class="center small">Nothing here. 🎉</td></tr><?php endif; ?>
</table></div>
<?php admin_foot();
