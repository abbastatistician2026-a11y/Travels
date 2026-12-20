<?php
require dirname(__DIR__) . '/inc/bootstrap.php';
require_role('admin');
if (is_post()) {
    csrf_check();
    $a = post('action');
    if ($a === 'utt') {
        $phone = norm_phone(post('phone'));
        if (!$phone || post('utt_ref') === '') { flash('Enter the customer mobile and UTT booking ref.', 'err'); }
        else {
            $c = issue_utt_coupon($phone, mb_substr(post('utt_ref'), 0, 30));
            notify_whatsapp(null, $phone, 'customer', bi("Thank you for booking your flight with Unicorn Travel & Tourism! Here is your UniGo airport taxi coupon: {$c['code']} — " . coupon_describe($c) . '.',
                "Unicorn Travel & Tourism-ல் விமான டிக்கெட் புக் செய்ததற்கு நன்றி! உங்க UniGo ஏர்போர்ட் டாக்ஸி கூப்பன்: {$c['code']} — " . coupon_describe($c) . '.') . "\nBook / புக் செய்ய: " . url('book.php?type=airport&coupon=' . $c['code']));
            flash("UTT coupon {$c['code']} created and sent to the customer.");
        }
    }
    if ($a === 'create') {
        $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', post('code')));
        $data = [
            'kind' => post('kind') === 'flat' ? 'flat' : 'percent', 'value' => max(1, (int) post('value')),
            'max_discount' => post('max') === '' ? null : (int) post('max'), 'min_amount' => (int) post('min'),
            'uses_left' => post('uses') === '' ? null : max(1, (int) post('uses')),
            'phone' => norm_phone(post('phone')), 'source' => 'promo', 'note' => mb_substr(post('note'), 0, 150),
            'expires_at' => valid_date(post('expires')) ? post('expires') . ' 23:59:59' : null,
        ];
        if ($code !== '') {
            if (val('SELECT 1 FROM coupons WHERE code = ?', [$code])) flash('That code already exists.', 'err');
            else { insert('coupons', $data + ['code' => $code, 'active' => 1, 'created_at' => now()]); flash("Coupon $code created."); }
        } else { $c = coupon_create($data); flash("Coupon {$c['code']} created."); }
    }
    if ($a === 'broadcast') {
        // Queue a WhatsApp message (and email) to every customer who opted in to offers.
        $msg = trim(post('message'));
        if (mb_strlen($msg) < 5) flash('Write the offer message.', 'err');
        else {
            $n = 0;
            foreach (rows('SELECT * FROM customers WHERE offers_optin = 1') as $cu) {
                $text = str_replace('{name}', $cu['name'] ?: 'there', $msg) . "\nBook: " . url('book.php') . "\n(Reply STOP to stop offers.)";
                notify_whatsapp(null, $cu['phone'], 'customer', $text);
                if ($cu['email']) notify_email(null, $cu['email'], 'customer', 'A UniGo offer for you', email_layout('A UniGo offer for you', '<p>' . nl2br(e($text)) . '</p>'));
                $n++;
            }
            $plain = str_replace('{name}', '', $msg);
            push_user('customer', array_column(rows("SELECT DISTINCT d.user_id FROM device_tokens d JOIN customers c ON c.id = d.user_id AND c.offers_optin = 1 WHERE d.role = 'customer'"), 'user_id'),
                ['🎁 A UniGo offer for you', mb_substr($plain, 0, 180)], ['🎁 உங்களுக்கு ஒரு UniGo சலுகை', mb_substr($plain, 0, 180)], ['kind' => 'offer']);
            flash("Offer queued for $n customer(s). " . (cfg('whatsapp.enabled') ? 'WhatsApp messages are being sent.' : 'Open Messages to send each WhatsApp with one tap.'));
        }
    }
    if ($a === 'toggle') { q('UPDATE coupons SET active = 1 - active WHERE id = ?', [(int) post('id')]); }
    redirect(url('admin/coupons.php'));
}
$list = rows('SELECT * FROM coupons ORDER BY id DESC LIMIT 300');
admin_head('Coupons');
?>
<h1>Coupons</h1>
<form method="post" class="panel" id="broadcast"><?= csrf_field() ?><input type="hidden" name="action" value="broadcast">
  <h3>📣 Send an offer to customers who opted in (<?= (int) val('SELECT COUNT(*) FROM customers WHERE offers_optin = 1') ?>)</h3>
  <p class="small">Only customers who ticked “Send me offers” get this. Use <code>{name}</code> for their name. Tip: create a coupon below first and put its code in the message.</p>
  <div class="field"><textarea name="message" rows="3" placeholder="Hi {name}! Diwali offer: ₹100 off your next airport drop with code DIWALI100. / வணக்கம் {name}! தீபாவளி சலுகை: DIWALI100 கோடு மூலம் ₹100 தள்ளுபடி."></textarea></div>
  <button class="btn btn-gold btn-sm" onclick="return confirm('Send this offer to all opted-in customers?')">Send offer</button>
</form>

<div class="admin-grid" style="grid-template-columns:1fr 1fr">
  <form method="post" class="panel"><?= csrf_field() ?><input type="hidden" name="action" value="utt">
    <h3>✈️ UTT flight customer coupon</h3>
    <p class="small">For customers who booked their flight with Unicorn Travel &amp; Tourism. Creates a one-time code locked to their mobile (<?= e(coupon_describe(['kind' => cfg('utt_coupon.kind'), 'value' => cfg('utt_coupon.value'), 'max_discount' => cfg('utt_coupon.max_discount')])) ?>, valid <?= (int) cfg('utt_coupon.valid_days') ?> days) and sends it on WhatsApp.</p>
    <div class="row">
      <div class="field"><label>Customer mobile</label><input name="phone" value="<?= e(get('phone')) ?>" required></div>
      <div class="field"><label>UTT flight booking ref</label><input name="utt_ref" value="<?= e(get('utt')) ?>" required></div>
    </div>
    <button class="btn btn-gold">Create & send coupon</button>
  </form>
  <form method="post" class="panel"><?= csrf_field() ?><input type="hidden" name="action" value="create">
    <h3>Create a coupon</h3>
    <div class="row">
      <div class="field"><label>Code (empty = random)</label><input name="code" placeholder="DIWALI100" style="text-transform:uppercase"></div>
      <div class="field"><label>Type</label><select name="kind"><option value="percent">% off</option><option value="flat">₹ off</option></select></div>
    </div>
    <div class="row">
      <div class="field"><label>Value</label><input name="value" type="number" min="1" required></div>
      <div class="field"><label>Max discount ₹ (for %)</label><input name="max" type="number" min="0"></div>
    </div>
    <div class="row">
      <div class="field"><label>Min booking ₹</label><input name="min" type="number" min="0" value="0"></div>
      <div class="field"><label>Total uses (empty = unlimited)</label><input name="uses" type="number" min="1"></div>
    </div>
    <div class="row">
      <div class="field"><label>Only for mobile (optional)</label><input name="phone"></div>
      <div class="field"><label>Expires on</label><input name="expires" type="date"></div>
    </div>
    <div class="field"><label>Note</label><input name="note"></div>
    <button class="btn btn-navy">Create coupon</button>
  </form>
</div>
<p class="small" style="margin:12px 0">Reward coupons are created automatically after each completed ride until <strong><?= e(cfg('promo.ride_reward_until')) ?></strong> (change <code>promo.ride_reward_until</code> in the config).</p>
<div class="tbl-wrap"><table class="tbl">
  <tr><th>Code</th><th>Offer</th><th>Source</th><th>For</th><th>Uses left</th><th>Expires</th><th>Note</th><th></th></tr>
  <?php foreach ($list as $c): ?>
  <tr style="<?= $c['active'] ? '' : 'opacity:.5' ?>">
    <td><strong><?= e($c['code']) ?></strong></td><td><?= e(coupon_describe($c)) ?><?= $c['min_amount'] ? '<br><small class="small">min ' . money($c['min_amount']) . '</small>' : '' ?></td>
    <td><span class="badge"><?= e($c['source']) ?></span></td><td><?= e($c['phone'] ? show_phone($c['phone']) : 'Anyone') ?></td>
    <td><?= $c['uses_left'] === null ? '∞' : (int) $c['uses_left'] ?></td><td><?= $c['expires_at'] ? e(date('d M Y', strtotime($c['expires_at']))) : '—' ?></td>
    <td class="small"><?= e($c['note']) ?></td>
    <td><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int) $c['id'] ?>"><button class="btn btn-ghost btn-sm"><?= $c['active'] ? 'Disable' : 'Enable' ?></button></form></td>
  </tr>
  <?php endforeach; ?>
</table></div>
<?php admin_foot();
