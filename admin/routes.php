<?php
/*
 * Routes & prices. Each route you enter (From → To, distance from the map) teaches the website a ₹/km rate for
 * Share (per person), Sedan and SUV (one way & return). Trips you have NOT entered get an estimate from those rates.
 */
require dirname(__DIR__) . '/inc/bootstrap.php';
require_role('admin');

$int = fn($k) => post($k) === '' ? null : max(0, (int) post($k));
$coord = function (string $k): ?float { $v = post($k); return is_numeric($v) && (float) $v > 5 && (float) $v < 99 ? round((float) $v, 7) : null; };

if (is_post()) {
    csrf_check();
    $a = post('action');
    if ($a === 'promo') {
        setting_set('promo_no_commission', post('promo_no_commission') ? '1' : '0');
        setting_set('price_end9', post('price_end9') ? '1' : '0');
        flash('Offer settings saved.');
    }
    if ($a === 'mins') {
        foreach (['share_min_fare', 'sedan_min_fare', 'suv_min_fare'] as $k) setting_set($k, post($k) === '' ? '' : (string) max(0, (int) post($k)));
        flash('Minimum fares saved.');
    }
    if ($a === 'standard') { [$ad, $up] = load_standard_fares(); flash("Standard airport fares loaded: $ad added, $up updated."); }
    if ($a === 'delete') { q('DELETE FROM routes WHERE id = ?', [(int) post('id')]); flash('Route deleted.'); }
    if ($a === 'toggle') { q('UPDATE routes SET active = 1 - active WHERE id = ?', [(int) post('id')]); }
    if ($a === 'save') {
        $pilot = $int('pilot_fare'); $comm = $int('commission_amt');
        $d = [
            'from_place' => mb_substr(post('from_place'), 0, 80), 'to_place' => mb_substr(post('to_place'), 0, 80),
            'from_lat' => $coord('from_place_lat'), 'from_lng' => $coord('from_place_lng'),
            'to_lat' => $coord('to_place_lat'), 'to_lng' => $coord('to_place_lng'),
            'distance_km' => $int('distance_km'),
            'pilot_fare' => $pilot, 'commission_amt' => $pilot !== null ? (int) $comm : null, 'commission_pct' => null,
            'fare_per_seat' => $pilot !== null ? $pilot + (int) $comm : 0,
            'sedan_fare' => $int('sedan_fare'), 'sedan_return' => $int('sedan_return'),
            'suv_fare' => $int('suv_fare'), 'suv_return' => $int('suv_return'),
            'full_cab_fare' => $int('sedan_fare'),
            'wait_per_hour' => $int('wait_per_hour'), 'free_wait_hours' => post('free_wait_hours') === '' ? null : max(0, min(24, round((float) post('free_wait_hours'), 1))),
            'duration' => mb_substr(post('duration'), 0, 30), 'featured' => 0, 'active' => 1,
        ];
        if ($d['distance_km'] === null && $d['from_lat'] && $d['to_lat']) $d['distance_km'] = road_km($d['from_lat'], $d['from_lng'], $d['to_lat'], $d['to_lng']);
        $err = [];
        if (mb_strlen($d['from_place']) < 2 || mb_strlen($d['to_place']) < 2) $err[] = 'Enter From and To';
        if (!$d['distance_km']) $err[] = 'Pin both places on the map or type the distance in km';
        if ($pilot === null && !$d['sedan_fare'] && !$d['sedan_return'] && !$d['suv_fare'] && !$d['suv_return']) $err[] = 'Enter at least one price';
        if ($err) { flash(implode('. ', $err) . '.', 'err'); redirect(url('admin/routes.php' . (post('id') ? '?edit=' . (int) post('id') : '') . '#form')); }
        if ($rid = (int) post('id')) { unset($d['active']); update('routes', $rid, $d); flash('Route saved. Estimates are updated.'); }
        else { insert('routes', $d); flash('Route added. Estimates are updated.'); }
    }
    redirect(url('admin/routes.php'));
}

$routes = rows('SELECT * FROM routes ORDER BY active DESC, from_place, to_place');
$edit = get('edit') ? row('SELECT * FROM routes WHERE id = ?', [(int) get('edit')]) : null;
$e = $edit ?? [];
$v = fn($k) => e((string) ($e[$k] ?? ''));
$rates = derived_rates(true);
$rate = fn($k) => $rates[$k] ? '₹' . number_format($rates[$k]['rate'], 2) . '<small> /km · from ' . $rates[$k]['routes'] . ' route' . ($rates[$k]['routes'] > 1 ? 's' : '') . '</small>' : '<span class="small">No data yet → “Pilot will quote”</span>';
admin_head('Routes & prices');
?>
<h1>Routes &amp; prices</h1>
<p class="small" style="margin-bottom:14px">Add the trips you know the price of. The website learns a <b>₹ per km</b> rate from them and uses it to <b>estimate</b> any other trip
  once the customer chooses their places. Customers always see “estimate — final price quoted by your Pilot”. With no data for a car type, customers see “Pilot will quote”.</p>

<div class="admin-grid" style="grid-template-columns:1fr 1fr">
  <div class="panel">
    <h3>📏 Your automatic rates</h3>
    <table class="tbl rates-tbl">
      <tr><td>🚖 Share — per person</td><td><?= $rate('share') ?></td></tr>
      <tr><td>🚘 Sedan — one way</td><td><?= $rate('sedan') ?></td></tr>
      <tr><td>🚘 Sedan — return trip</td><td><?= $rate('sedan_return') ?></td></tr>
      <tr><td>🚙 SUV — one way</td><td><?= $rate('suv') ?></td></tr>
      <tr><td>🚙 SUV — return trip</td><td><?= $rate('suv_return') ?></td></tr>
    </table>
    <form method="post" style="margin-top:12px">
      <?= csrf_field() ?><input type="hidden" name="action" value="mins">
      <p class="small"><b>Minimum fare</b> for estimates (short trips never go below this):</p>
      <div class="row3">
        <div class="field"><label>Share / person ₹</label><input name="share_min_fare" type="number" min="0" value="<?= e(setting('share_min_fare')) ?>" placeholder="e.g. 300"></div>
        <div class="field"><label>Sedan ₹</label><input name="sedan_min_fare" type="number" min="0" value="<?= e(setting('sedan_min_fare')) ?>" placeholder="e.g. 1500"></div>
        <div class="field"><label>SUV ₹</label><input name="suv_min_fare" type="number" min="0" value="<?= e(setting('suv_min_fare')) ?>" placeholder="e.g. 2000"></div>
      </div>
      <button class="btn btn-navy btn-sm">Save minimum fares</button>
    </form>
  </div>

  <form method="post" class="panel">
    <?= csrf_field() ?><input type="hidden" name="action" value="promo">
    <h3>🎉 Launch offer</h3>
    <label class="check"><input type="checkbox" name="promo_no_commission" value="1" <?= promo_on() ? 'checked' : '' ?>><span><b>Launch offer prices on share seats:</b> customers pay the Pilot fare; the regular price (rounded up to ₹100) is shown crossed out, e.g. <s>₹3,200</s> <b>₹2,999</b>. (Customers only see “Launch offer”.)</span></label>
    <label class="check"><input type="checkbox" name="price_end9" value="1" <?= end9_on() ? 'checked' : '' ?>><span><b>Prices end in 9</b> (₹3,000 → ₹2,999)</span></label>
    <button class="btn btn-navy btn-sm">Save</button>
    <hr style="margin:16px 0;border:0;border-top:1px solid var(--line)">
    <p class="small"><b>Standard airport fares</b>: 30 towns ⇄ Chennai Airport (Pondy ₹2,500+150 … Trichy ₹5,500+300).</p>
  </form>
</div>
<form method="post" data-confirm="Add/update the 30 standard Chennai Airport fares? Routes for the same towns will be overwritten." style="margin:-6px 0 18px">
  <?= csrf_field() ?><input type="hidden" name="action" value="standard"><button class="btn btn-ghost btn-sm">Load / reset standard airport fares</button>
</form>

<form method="post" class="panel" id="form">
  <?= csrf_field() ?><input type="hidden" name="action" value="save">
  <?php if ($edit): ?><input type="hidden" name="id" value="<?= (int) $edit['id'] ?>"><?php endif; ?>
  <h3><?= $edit ? '✏️ Edit route' : '➕ Add a route' ?></h3>
  <p class="small" style="margin-bottom:10px">Pin both places on the map — the distance is filled in for you (you can correct it). Fill only the prices you know; leave the rest empty. Routes work in both directions.</p>
  <div class="row">
    <div class="field"><label for="from_place">From</label>
      <div class="inline-btn"><input id="from_place" name="from_place" list="places" data-ac-pin value="<?= $v('from_place') ?>" placeholder="Town / city" required><button type="button" class="btn btn-ghost btn-sm map-btn" data-map="from_place">📍 Map</button></div>
      <input type="hidden" id="from_place_lat" name="from_place_lat" value="<?= $v('from_lat') ?>"><input type="hidden" id="from_place_lng" name="from_place_lng" value="<?= $v('from_lng') ?>">
      <span class="field-msg ok<?= ($e['from_lat'] ?? null) ? '' : ' hidden' ?>" id="from_place_pin">✓ pinned</span></div>
    <div class="field"><label for="to_place">To</label>
      <div class="inline-btn"><input id="to_place" name="to_place" list="places" data-ac-pin value="<?= $v('to_place') ?>" placeholder="Town / city / airport" required><button type="button" class="btn btn-ghost btn-sm map-btn" data-map="to_place">📍 Map</button></div>
      <input type="hidden" id="to_place_lat" name="to_place_lat" value="<?= $v('to_lat') ?>"><input type="hidden" id="to_place_lng" name="to_place_lng" value="<?= $v('to_lng') ?>">
      <span class="field-msg ok<?= ($e['to_lat'] ?? null) ? '' : ' hidden' ?>" id="to_place_pin">✓ pinned</span></div>
  </div>
  <div class="row3">
    <div class="field"><label for="distance_km">Distance (km)</label><input id="distance_km" name="distance_km" type="number" min="1" value="<?= $v('distance_km') ?>" placeholder="auto from map"></div>
    <div class="field"><label>Travel time</label><input name="duration" value="<?= $v('duration') ?>" placeholder="~4 hrs"></div>
    <div class="field"></div>
  </div>
  <fieldset class="price-set"><legend>🚖 Share taxi — per person</legend>
    <div class="row3">
      <div class="field"><label>Pilot gets ₹</label><input name="pilot_fare" type="number" min="0" value="<?= $v('pilot_fare') ?>" placeholder="e.g. 3000"></div>
      <div class="field"><label>UniGo commission ₹</label><input name="commission_amt" type="number" min="0" value="<?= $v('commission_amt') ?>" placeholder="e.g. 150"></div>
      <div class="field"><label>Customer sees</label><p class="small" style="padding-top:12px"><?php if ($edit && ($p = route_price($edit, 'shared'))): ?><s><?= money($p['list']) ?></s> <b><?= money($p['pay']) ?></b><?php else: ?>after saving<?php endif; ?></p></div>
    </div></fieldset>
  <fieldset class="price-set"><legend>🚘 Full cab — whole car (return = there and back)</legend>
    <div class="row4">
      <div class="field"><label>Sedan one way ₹</label><input name="sedan_fare" type="number" min="0" value="<?= $v('sedan_fare') ?>"></div>
      <div class="field"><label>Sedan return ₹</label><input name="sedan_return" type="number" min="0" value="<?= $v('sedan_return') ?>"></div>
      <div class="field"><label>SUV one way ₹</label><input name="suv_fare" type="number" min="0" value="<?= $v('suv_fare') ?>"></div>
      <div class="field"><label>SUV return ₹</label><input name="suv_return" type="number" min="0" value="<?= $v('suv_return') ?>"></div>
    </div>
    <div class="row4">
      <div class="field"><label>Waiting charge ₹ / hour</label><input name="wait_per_hour" type="number" min="0" value="<?= $v('wait_per_hour') ?>" placeholder="e.g. 150"></div>
      <div class="field"><label>Free waiting (hours)</label><input name="free_wait_hours" type="number" min="0" max="24" step="0.5" value="<?= $v('free_wait_hours') ?>" placeholder="e.g. 1"></div>
    </div></fieldset>
  <button class="btn btn-gold"><?= $edit ? 'Save route' : '+ Add route' ?></button>
  <?php if ($edit): ?><a class="btn btn-ghost" href="<?= e(url('admin/routes.php')) ?>">Cancel</a><?php endif; ?>
</form>

<div class="panel">
  <h3>Your routes (<?= count($routes) ?>)</h3>
  <div class="tbl-wrap"><table class="tbl">
    <tr><th>Route</th><th>Km</th><th>Share / person</th><th>Sedan</th><th>Sedan ⇄</th><th>SUV</th><th>SUV ⇄</th><th>Waiting</th><th></th></tr>
    <?php foreach ($routes as $r): $p = route_price($r, 'shared'); ?>
      <tr class="route-row<?= $r['active'] ? '' : ' off' ?>">
        <td><b><?= e($r['from_place']) ?></b> → <?= e($r['to_place']) ?><?= $r['from_lat'] && $r['to_lat'] ? ' <span title="Pinned on map">📍</span>' : '' ?></td>
        <td><?= e((string) ($r['distance_km'] ?? '—')) ?></td>
        <td class="rf-pay"><?= $p ? ($p['saving'] >= 10 ? '<s class="small">' . money($p['list']) . '</s> ' : '') . '<b>' . money($p['pay']) . '</b>' : '—' ?></td>
        <?php foreach (['sedan_fare', 'sedan_return', 'suv_fare', 'suv_return'] as $k): ?><td><?= $r[$k] ? money($r[$k]) : '—' ?></td><?php endforeach; ?>
        <td class="small"><?= $r['wait_per_hour'] ? e(wait_text(['per_hour' => (int) $r['wait_per_hour'], 'free' => (float) $r['free_wait_hours']])) : '—' ?></td>
        <td style="white-space:nowrap">
          <a class="btn btn-ghost btn-sm" href="?edit=<?= (int) $r['id'] ?>#form">Edit</a>
          <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><button name="action" value="toggle" class="btn btn-ghost btn-sm" title="Show / hide"><?= $r['active'] ? 'On' : 'Off' ?></button></form>
          <form method="post" style="display:inline" data-confirm="Delete this route?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><button name="action" value="delete" class="btn btn-ghost btn-sm">✕</button></form>
        </td>
      </tr>
    <?php endforeach; ?>
  </table></div>
</div>
<?= places_datalist() ?>
<?php map_modal(); ?>
<script>
document.addEventListener('pinchange', () => {
  const g = id => parseFloat(document.getElementById(id).value);
  const a = [g('from_place_lat'), g('from_place_lng')], b = [g('to_place_lat'), g('to_place_lng')];
  if (![...a, ...b].every(x => x)) return;
  const R = 6371, rad = x => x * Math.PI / 180, dLat = rad(b[0] - a[0]), dLng = rad(b[1] - a[1]);
  const h = Math.sin(dLat / 2) ** 2 + Math.cos(rad(a[0])) * Math.cos(rad(b[0])) * Math.sin(dLng / 2) ** 2;
  document.getElementById('distance_km').value = Math.round(2 * R * Math.asin(Math.min(1, Math.sqrt(h))) * 1.25);
});
</script>
<?php map_assets(); admin_foot();
