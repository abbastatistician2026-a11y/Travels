<?php
/* Owner: tour packages. Price is optional — empty shows "Enquire for price" to customers. */
require dirname(__DIR__) . '/inc/bootstrap.php';
require_role('admin');
if (is_post()) {
    csrf_check();
    $a = post('action');
    $price = preg_replace('/\D/', '', post('price'));
    $data = ['name' => mb_substr(post('name'), 0, 120), 'description' => mb_substr(post('description'), 0, 500),
             'duration' => mb_substr(post('duration'), 0, 40), 'icon' => mb_substr(post('icon'), 0, 10),
             'price' => $price === '' ? null : (int) $price, 'price_note' => mb_substr(post('price_note') ?: 'per person', 0, 40),
             'sort' => (int) post('sort'), 'active' => post('active') ? 1 : 0];
    if ($a === 'delete') { q('DELETE FROM packages WHERE id = ?', [(int) post('id')]); flash('Package deleted.'); }
    elseif ($data['name'] === '') flash('Enter a package name.', 'err');
    elseif ($a === 'add') { insert('packages', $data); flash('Package added.'); }
    elseif ($a === 'save') { update('packages', (int) post('id'), $data); flash('Package saved.'); }
    redirect(url('admin/packages.php'));
}
$list = rows('SELECT * FROM packages ORDER BY sort, id');
admin_head('Packages');
$form = function (?array $p) { ?>
  <form method="post" class="panel" style="margin-bottom:12px">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) ($p['id'] ?? 0) ?>">
    <div class="row3">
      <div class="field"><label>Name</label><input name="name" value="<?= e($p['name'] ?? '') ?>"></div>
      <div class="field"><label>Duration</label><input name="duration" value="<?= e($p['duration'] ?? '') ?>" placeholder="1 day"></div>
      <div class="field"><label>Icon (emoji)</label><input name="icon" value="<?= e($p['icon'] ?? '') ?>" placeholder="🛕"></div>
    </div>
    <div class="field"><label>Description</label><input name="description" value="<?= e($p['description'] ?? '') ?>"></div>
    <div class="row3">
      <div class="field"><label>Price ₹ (optional — empty = “Enquire for price”)</label><input name="price" inputmode="numeric" value="<?= e($p['price'] ?? '') ?>"></div>
      <div class="field"><label>Price note</label><input name="price_note" value="<?= e($p['price_note'] ?? 'per person') ?>"></div>
      <div class="field"><label>Order</label><input name="sort" type="number" value="<?= (int) ($p['sort'] ?? 100) ?>"></div>
    </div>
    <label class="check"><input type="checkbox" name="active" value="1" <?= ($p['active'] ?? 1) ? 'checked' : '' ?>><span>Show on website</span></label>
    <?php if ($p): ?><button class="btn btn-navy btn-sm" name="action" value="save">Save</button>
      <button class="btn btn-ghost btn-sm" name="action" value="delete" onclick="return confirm('Delete this package?')">Delete</button>
    <?php else: ?><button class="btn btn-gold btn-sm" name="action" value="add">+ Add package</button><?php endif; ?>
    <?php if ($p && $p['price']): ?><span class="small"> Customers see: <span class="strike"><?= money(strike_price((int) $p['price'])) ?></span> <?= money(end9((int) $p['price'])) ?></span><?php endif; ?>
  </form>
<?php };
?>
<h1>Packages</h1>
<p class="small" style="margin-bottom:12px">Leave the price empty until you decide it — customers then see <b>Enquire for price</b>, and their enquiry (with contact details) comes to you to call them.</p>
<?php foreach ($list as $p) $form($p); ?>
<h3>Add a package</h3>
<?php $form(null); ?>
<?php admin_foot();
