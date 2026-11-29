<?php
require dirname(__DIR__) . '/inc/bootstrap.php';
admin_require();
$sec = array_key_exists(get('s', post('section')), ITEM_SECTIONS) ? get('s', post('section')) : 'package';

if (is_post()) {
    csrf_check();
    $a = post('action');
    try {
        if ($a === 'delete') {
            q('DELETE FROM utt_items WHERE id = ?', [(int) post('id')]);
            flash('Deleted.');
        } else {
            $price = preg_replace('/\D/', '', post('price'));
            $data = [
                'section' => $sec, 'category' => mb_substr(post('category'), 0, 60), 'badge' => mb_substr(post('badge'), 0, 80),
                'title' => mb_substr(post('title'), 0, 150), 'description' => mb_substr(post('description'), 0, 1000),
                'image' => mb_substr(post('image'), 0, 255), 'icon' => preg_replace('/[^a-z0-9 -]/', '', mb_substr(post('icon'), 0, 60)),
                'duration' => mb_substr(post('duration'), 0, 60), 'price' => $price === '' ? null : (int) $price,
                'price_note' => mb_substr(post('price_note'), 0, 40), 'features' => mb_substr(post('features'), 0, 1000),
                'sort' => (int) post('sort'), 'active' => post('active') ? 1 : 0,
            ];
            if (mb_strlen($data['title']) < 2) throw new UnexpectedValueException('Enter a title.');
            if ($up = save_upload('image_file', 'image')) $data['image'] = $up;
            if ($a === 'add') { insert('utt_items', $data); flash('Added.'); }
            else { update('utt_items', (int) post('id'), $data); flash('Saved.'); }
        }
    } catch (UnexpectedValueException $ex) { flash($ex->getMessage(), 'err'); }
    redirect(url('admin/items.php?s=' . $sec));
}

$list = rows('SELECT * FROM utt_items WHERE section = ? ORDER BY sort, id', [$sec]);
$cats = array_values(array_unique(array_filter(array_column(rows("SELECT category FROM utt_items WHERE section = 'package'"), 'category'))));
admin_head(ITEM_SECTIONS[$sec]);

function item_form(string $sec, ?array $i, array $cats): void {
    $v = fn($k, $d = '') => e($i[$k] ?? $d);
    ?>
    <form method="post" enctype="multipart/form-data">
      <?= csrf_field() ?><input type="hidden" name="section" value="<?= e($sec) ?>"><input type="hidden" name="id" value="<?= (int) ($i['id'] ?? 0) ?>">
      <div class="grid2">
        <label>Title<input name="title" value="<?= $v('title') ?>" required></label>
        <?php if ($sec === 'visa'): ?>
          <label>Icon (Font Awesome name, e.g. <code>fa-solid fa-passport</code>)<input name="icon" value="<?= $v('icon', 'fa-solid fa-passport') ?>"></label>
        <?php else: ?>
          <label>Badge on the card<input name="badge" value="<?= $v('badge') ?>" placeholder="e.g. Best seller"></label>
        <?php endif; ?>
      </div>
      <label>Description<textarea name="description" rows="2"><?= $v('description') ?></textarea></label>
      <?php if ($sec !== 'visa'): ?>
        <div class="grid3">
          <?php if ($sec === 'package'): ?><label>Category (filter button)<input name="category" list="cats" value="<?= $v('category') ?>" placeholder="e.g. Oman & UAE"></label><?php endif; ?>
          <label>Duration<input name="duration" value="<?= $v('duration') ?>" placeholder="6 Days / 5 Nights"></label>
          <label>Starting price ₹ (empty = “price on request”)<input name="price" inputmode="numeric" value="<?= $v('price') ?>"></label>
          <label>Price note<input name="price_note" value="<?= $v('price_note', '/ person') ?>"></label>
        </div>
        <label>Highlights (one per line)<textarea name="features" rows="3"><?= $v('features') ?></textarea></label>
        <?php if ($sec === 'package'): ?>
        <div class="grid2">
          <label>Photo — upload<input type="file" name="image_file" accept="image/*"></label>
          <label>…or photo address<input name="image" value="<?= $v('image') ?>" placeholder="https://…"></label>
        </div>
        <?php endif; ?>
      <?php endif; ?>
      <div class="row-actions" style="align-items:center">
        <label style="margin:0;width:110px">Order<input name="sort" type="number" value="<?= (int) ($i['sort'] ?? 100) ?>"></label>
        <label style="margin:0"><input type="checkbox" name="active" value="1" <?= ($i['active'] ?? 1) ? 'checked' : '' ?>>Show on website</label>
        <?php if ($i): ?>
          <button class="btn sm" name="action" value="save">Save</button>
          <button class="btn red sm" name="action" value="delete" onclick="return confirm('Delete this item?')">Delete</button>
        <?php else: ?>
          <button class="btn sm" name="action" value="add">+ Add</button>
        <?php endif; ?>
      </div>
    </form>
    <?php
}
?>
<h1>Packages, visa cards &amp; Umrah</h1>
<div class="filters"><?php foreach (ITEM_SECTIONS as $k => $l): ?><a class="<?= $sec === $k ? 'on' : '' ?>" href="?s=<?= $k ?>"><?= e($l) ?></a><?php endforeach; ?></div>
<datalist id="cats"><?php foreach ($cats as $c) echo '<option value="' . e($c) . '">'; ?></datalist>
<?php foreach ($list as $i): ?>
  <details class="card">
    <summary style="display:flex;align-items:center;gap:12px">
      <?php if ($i['image']): ?><img class="thumb" src="<?= e(media($i['image'])) ?>" alt=""><?php endif; ?>
      <span><?= e($i['title']) ?><?= $i['active'] ? '' : ' <span class="badge">hidden</span>' ?><br>
        <span class="small"><?= e(implode(' · ', array_filter([$i['category'], $i['duration'], $i['price'] !== null ? inr((int) $i['price']) : '']))) ?></span></span>
    </summary>
    <div style="margin-top:12px"><?php item_form($sec, $i, $cats); ?></div>
  </details>
<?php endforeach; ?>
<div class="card"><h3>Add new — <?= e(ITEM_SECTIONS[$sec]) ?></h3><?php item_form($sec, null, $cats); ?></div>
<?php admin_foot();
