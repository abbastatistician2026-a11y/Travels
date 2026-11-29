<?php
require dirname(__DIR__) . '/inc/bootstrap.php';
admin_require();
if (is_post()) {
    csrf_check();
    $a = post('action');
    $kind = array_key_exists(post('kind'), CONTACT_KINDS) ? post('kind') : 'phone';
    $data = ['kind' => $kind, 'label' => mb_substr(post('label'), 0, 80), 'value' => mb_substr(post('value'), 0, 255), 'sort' => (int) post('sort'), 'active' => post('active') ? 1 : 0];
    if ($a !== 'delete' && $data['value'] === '') flash('Enter the number / link / address.', 'err');
    elseif ($a === 'add') { insert('utt_contacts', $data); flash('Contact added.'); }
    elseif ($a === 'save') { update('utt_contacts', (int) post('id'), $data); flash('Contact saved.'); }
    elseif ($a === 'delete') { q('DELETE FROM utt_contacts WHERE id = ?', [(int) post('id')]); flash('Contact removed.'); }
    setting_set('contacts_managed', '1');
    redirect(url('admin/contacts.php'));
}
$list = rows('SELECT * FROM utt_contacts ORDER BY sort, id');
admin_head('Contacts');
$opts = function (string $sel) { $h = ''; foreach (CONTACT_KINDS as $k => $l) $h .= '<option value="' . $k . '"' . ($k === $sel ? ' selected' : '') . '>' . e($l) . '</option>'; return $h; };
?>
<h1>Contact details &amp; social media</h1>
<p class="small">These appear in the top bar, the contact section, the footer and the WhatsApp button (the first WhatsApp entry). Untick “Show” to hide one without deleting it. The first two <b>Email</b> entries also appear in the top bar.</p>
<?php foreach ($list as $c): ?>
  <form method="post" class="card" style="padding:12px 14px">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
    <div class="grid3" style="grid-template-columns:160px 1fr 1.4fr">
      <label>Type<select name="kind"><?= $opts($c['kind']) ?></select></label>
      <label>Title<input name="label" value="<?= e($c['label']) ?>"></label>
      <label>Number / link / address<input name="value" value="<?= e($c['value']) ?>"></label>
    </div>
    <div class="row-actions" style="align-items:center">
      <label style="margin:0;width:100px">Order<input name="sort" type="number" value="<?= (int) $c['sort'] ?>"></label>
      <label style="margin:0"><input type="checkbox" name="active" value="1" <?= $c['active'] ? 'checked' : '' ?>>Show</label>
      <a class="small" href="<?= e(contact_href($c)) ?>" target="_blank" rel="noopener">test link ↗</a>
      <button class="btn sm" name="action" value="save">Save</button>
      <button class="btn red sm" name="action" value="delete" onclick="return confirm('Remove this contact?')">Remove</button>
    </div>
  </form>
<?php endforeach; ?>
<form method="post" class="card">
  <?= csrf_field() ?><h3>Add a contact</h3>
  <div class="grid3" style="grid-template-columns:160px 1fr 1.4fr">
    <label>Type<select name="kind"><?= $opts('facebook') ?></select></label>
    <label>Title<input name="label" placeholder="e.g. Facebook"></label>
    <label>Number / link / address<input name="value" placeholder="number, @handle, page link or address"></label>
  </div>
  <div class="row-actions" style="align-items:center">
    <label style="margin:0;width:100px">Order<input name="sort" type="number" value="<?= (count($list) + 1) * 10 ?>"></label>
    <label style="margin:0"><input type="checkbox" name="active" value="1" checked>Show</label>
    <button class="btn sm" name="action" value="add">+ Add</button>
  </div>
  <p class="small">Examples — WhatsApp / Phone: <code>9677740015</code> · Email: <code>Holidays@…</code> · Instagram: <code>@unicorn_travel_tourism</code> · Facebook: page link · Address: text (opens Google Maps).</p>
</form>
<?php admin_foot();
