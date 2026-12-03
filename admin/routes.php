<?php
require dirname(__DIR__) . '/inc/bootstrap.php';
require_role('admin');

if (is_post()) {
    csrf_check();
    $a = post('action');
    $int = fn($k) => post($k) === '' ? null : max(0, (int) post($k));
    $data = function () use ($int) {
        $pilot = $int('pilot_fare'); $comm = $int('commission_amt');
        $full = $pilot !== null ? $pilot + (int) $comm : (int) $int('fare_per_seat');
        return [
            'from_place' => mb_substr(post('from_place'), 0, 80), 'to_place' => mb_substr(post('to_place'), 0, 80),
            'distance_km' => $int('distance_km'), 'pilot_fare' => $pilot, 'commission_amt' => $comm, 'commission_pct' => null,
            'fare_per_seat' => $full, 'full_cab_fare' => $int('full_cab_fare'),
            'duration' => mb_substr(post('duration'), 0, 30), 'featured' => post('featured') ? 1 : 0, 'active' => post('active') ? 1 : 0,
        ];
    };
    if ($a === 'promo') {
        setting_set('promo_no_commission', post('promo_no_commission') ? '1' : '0');
        setting_set('price_end9', post('price_end9') ? '1' : '0');
        flash('Pricing options saved.');
    }
    if ($a === 'rates') {
        foreach (['share_per_km', 'share_min_fare', 'full_per_km', 'full_min_fare'] as $k) {
            $x = trim(post($k));
            setting_set($k, $x === '' ? '' : (string) max(0, (float) $x));
        }
        flash('Estimate rates saved.');
    }
        if ($a === 'standard') { [$ad, $up] = load_standard_fares(); flash("Standard airport fares loaded: $ad added, $up updated."); }
    if ($a === 'save' && ($rid = (int) post('id'))) { update('routes', $rid, $data()); flash('Route saved.'); }
    if ($a === 'add') {
        $d = $data();
        if (mb_strlen($d['from_place']) < 2 || mb_strlen($d['to_place']) < 2 || $d['fare_per_seat'] <= 0) flash('Enter From, To and a Pilot fare.', 'err');
        else { insert('routes', $d); flash('Route added.'); }
    }
    if ($a === 'delete') { q('DELETE FROM routes WHERE id = ?', [(int) post('id')]); flash('Route deleted.'); }
    redirect(url('admin/routes.php'));
}
$routes = rows('SELECT * FROM routes ORDER BY active DESC, to_place, distance_km, from_place');
admin_head('Routes & fares');
?>
<h1>Routes & fares</h1>
<p class="small" style="margin-bottom:12px"><b>Pilot fare</b> = base fare the Pilot gets per seat. <b>Commission</b> = UniGo's ₹ per seat. <b>Regular fare</b> = both together.
  Customers never see this list — they see the fare only for the trip they choose, and the home page shows “from ~₹/km”. Routes work in both directions; spellings like <i>Pondy</i>/<i>Trichy</i> are understood.</p>

<form method="post" class="panel" style="display:flex;gap:18px;align-items:center;flex-wrap:wrap">
  <?= csrf_field() ?><input type="hidden" name="action" value="promo">
  <label class="check" style="margin:0"><input type="checkbox" name="promo_no_commission" value="1" <?= promo_on() ? 'checked' : '' ?>><span><b>Launch promotion:</b> waive commission — customer pays the Pilot fare (ending in 9); the regular fare rounded up to ₹100 is shown crossed out (e.g. <s>₹3,200</s> ₹2,999)</span></label>
  <label class="check" style="margin:0"><input type="checkbox" name="price_end9" value="1" <?= end9_on() ? 'checked' : '' ?>><span><b>Prices end in 9</b> (₹3,000 → ₹2,999)</span></label>
  <button class="btn btn-navy btn-sm">Save</button>
</form>

<form method="post" class="panel">
  <?= csrf_field() ?><input type="hidden" name="action" value="rates">
  <h3>📏 Estimated fares from the map (places without a fixed route)</h3>
  <p class="small" style="margin-bottom:10px">When a customer pins pickup &amp; drop on the map, the fare is estimated as <b>₹/km × distance</b> (at least the minimum fare) and shown as “may vary”. <b>Leave empty</b> to show “Enquire for price” instead.</p>
  <div class="row3" style="grid-template-columns:repeat(4,1fr)">
    <div class="field"><label>Share — ₹ per km per seat</label><input name="share_per_km" inputmode="decimal" value="<?= e(setting('share_per_km')) ?>" placeholder="empty = enquire"></div>
    <div class="field"><label>Share — minimum fare ₹</label><input name="share_min_fare" inputmode="numeric" value="<?= e(setting('share_min_fare')) ?>"></div>
    <div class="field"><label>Full cab — ₹ per km</label><input name="full_per_km" inputmode="decimal" value="<?= e(setting('full_per_km')) ?>" placeholder="empty = enquire"></div>
    <div class="field"><label>Full cab — minimum fare ₹</label><input name="full_min_fare" inputmode="numeric" value="<?= e(setting('full_min_fare')) ?>"></div>
  </div>
  <button class="btn btn-navy btn-sm">Save rates</button>
</form>

<div class="admin-grid" style="grid-template-columns:1fr 340px">
  <div>
    <?php foreach ($routes as $r): ?><form method="post" id="r<?= (int) $r['id'] ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"></form><?php endforeach; ?>
    <form method="post" id="rnew"><?= csrf_field() ?><input type="hidden" name="action" value="add"></form>
    <div class="tbl-wrap"><table class="tbl" id="routesTbl">
      <tr><th>From</th><th>To</th><th>Km</th><th>Pilot fare</th><th>Comm. ₹</th><th>Regular</th><th>Customer pays now</th><th>₹/km</th><th>Full cab</th><th>Time</th><th>Home</th><th>On</th><th></th></tr>
      <?php foreach ($routes as $r): $f = 'r' . (int) $r['id']; $p = route_price($r, 'shared'); ?>
        <tr class="route-row">
          <td><input form="<?= $f ?>" name="from_place" value="<?= e($r['from_place']) ?>"></td>
          <td><input form="<?= $f ?>" name="to_place" value="<?= e($r['to_place']) ?>"></td>
          <td><input form="<?= $f ?>" name="distance_km" type="number" min="0" value="<?= e($r['distance_km'] ?? '') ?>" class="rf-km" style="width:66px"></td>
          <td><input form="<?= $f ?>" name="pilot_fare" type="number" min="0" value="<?= e($r['pilot_fare'] ?? '') ?>" class="rf-pilot" style="width:84px"></td>
          <td><input form="<?= $f ?>" name="commission_amt" type="number" min="0" value="<?= e($r['commission_amt'] ?? ($r['pilot_fare'] !== null ? route_full_seat($r) - (int) $r['pilot_fare'] : '')) ?>" class="rf-comm" style="width:70px"></td>
          <td class="rf-regular"><?= money(route_full_seat($r)) ?></td>
          <td class="rf-pay"><strong><?= money($p['pay']) ?></strong></td>
          <td class="rf-rate small"><?= $r['distance_km'] ? '₹' . number_format($p['pay'] / $r['distance_km'], 2) : '—' ?></td>
          <td><input form="<?= $f ?>" name="full_cab_fare" type="number" min="0" value="<?= e($r['full_cab_fare'] ?? '') ?>" placeholder="auto" style="width:76px"></td>
          <td><input form="<?= $f ?>" name="duration" value="<?= e($r['duration']) ?>" style="width:84px"></td>
          <td><input form="<?= $f ?>" type="checkbox" name="featured" value="1" <?= $r['featured'] ? 'checked' : '' ?>></td>
          <td><input form="<?= $f ?>" type="checkbox" name="active" value="1" <?= $r['active'] ? 'checked' : '' ?>></td>
          <td style="white-space:nowrap">
            <button form="<?= $f ?>" name="action" value="save" class="btn btn-navy btn-sm">Save</button>
            <button form="<?= $f ?>" name="action" value="delete" class="btn btn-ghost btn-sm" onclick="return confirm('Delete this route?')">✕</button>
          </td>
        </tr>
      <?php endforeach; ?>
      <tr class="route-row">
        <td><input form="rnew" name="from_place" list="places" placeholder="Town"></td>
        <td><input form="rnew" name="to_place" list="places" value="<?= e(airport_place('MAA')) ?>"></td>
        <td><input form="rnew" name="distance_km" type="number" min="0" class="rf-km" placeholder="240" style="width:66px"></td>
        <td><input form="rnew" name="pilot_fare" type="number" min="0" class="rf-pilot" placeholder="3000" style="width:84px"></td>
        <td><input form="rnew" name="commission_amt" type="number" min="0" class="rf-comm" placeholder="150" style="width:70px"></td>
        <td class="rf-regular">—</td><td class="rf-pay">—</td><td class="rf-rate small">—</td>
        <td><input form="rnew" name="full_cab_fare" type="number" min="0" placeholder="auto" style="width:76px"></td>
        <td><input form="rnew" name="duration" placeholder="~5 hrs" style="width:84px"></td>
        <td><input form="rnew" type="checkbox" name="featured" value="1"></td>
        <td><input form="rnew" type="checkbox" name="active" value="1" checked></td>
        <td><button form="rnew" class="btn btn-gold btn-sm">+ Add</button></td>
      </tr>
    </table></div>
    <p class="small" style="margin-top:8px">“Full cab” empty = full-cab price not set → estimate (if you set a full-cab ₹/km above) or “Enquire for price”. “Home” is not used for prices any more (no public price list). Airport names: <code><?= e(airport_place('MAA')) ?></code>.</p>
    <form method="post" class="panel" style="margin-top:14px;display:flex;gap:12px;align-items:center;flex-wrap:wrap" data-confirm="Add/update the 30 standard Chennai Airport fares? Routes for the same towns will be overwritten.">
      <?= csrf_field() ?><input type="hidden" name="action" value="standard">
      <span class="small"><b>Standard airport fares</b> — Pondy ₹2,500+150 … Lalpet ₹3,000+150 … Trichy ₹5,500+300 (30 towns ⇄ Chennai Airport).</span>
      <button class="btn btn-ghost btn-sm">Load / reset standard fares</button>
    </form>
  </div>

  <aside class="panel calc" id="calc">
    <h3>🧮 Profit calculator</h3>
    <p class="small">Try a commission before fixing a rate.</p>
    <div class="row">
      <div class="field"><label>Pilot fare / seat ₹</label><input id="cPilot" type="number" min="0" value="3000"></div>
      <div class="field"><label>Distance km</label><input id="cKm" type="number" min="0" value="240"></div>
    </div>
    <div class="row">
      <div class="field"><label>Seats per trip</label><input id="cSeats" type="number" min="1" max="7" value="4"></div>
      <div class="field"><label>Trips per month</label><input id="cTrips" type="number" min="0" value="20"></div>
    </div>
    <div class="field"><label>Commission ₹ per seat</label><input id="cComm" type="number" min="0" value="150"></div>
    <div class="calc-out">
      <div><span>Regular fare</span><strong id="cFare">—</strong></div>
      <div><span>Customer pays now</span><strong id="cPay">—</strong></div>
      <div><span>Your profit / trip</span><strong id="cTrip">—</strong></div>
      <div><span>Profit / month</span><strong id="cMonth">—</strong></div>
    </div>
    <p class="small" style="margin-top:8px" id="cNote"></p>
    <table class="tbl" style="margin-top:8px" id="cTable"><tr><th>Comm. ₹</th><th>Regular</th><th>₹/km</th><th>Profit/trip</th></tr></table>
  </aside>
</div>
<?= places_datalist() ?>
<script>
(() => {
  const PROMO = <?= promo_on() ? 'true' : 'false' ?>, END9 = <?= end9_on() ? 'true' : 'false' ?>;
  const end9 = n => (!END9 || n < 10) ? n : (n % 10 === 9 ? n : n - (n % 10) - 1);
  const pay = (pilot, comm) => end9(Math.min(PROMO ? pilot : pilot + comm, pilot + comm));
  const r = n => '₹' + Math.round(n).toLocaleString('en-IN');
  const g = id => document.getElementById(id);
  function calc() {
    const pilot = +g('cPilot').value || 0, comm = +g('cComm').value || 0, km = +g('cKm').value || 0, seats = +g('cSeats').value || 1, trips = +g('cTrips').value || 0;
    const p = pay(pilot, comm), profit = p - pilot;
    g('cFare').textContent = r(pilot + comm); g('cPay').textContent = r(p);
    g('cTrip').textContent = r(profit * seats); g('cMonth').textContent = r(profit * seats * trips);
    g('cNote').textContent = PROMO ? 'Launch promotion is ON: commission is waived, so profit is about ₹0 (prices ending in 9 cost ₹1/seat). Untick the promotion to earn commission.' : '';
    const t = g('cTable'); t.querySelectorAll('tr.gen').forEach(x => x.remove());
    [100, 150, 200, 250, 300, 400].forEach(c => {
      const tr = document.createElement('tr'); tr.className = 'gen' + (c === comm ? ' hl' : '');
      tr.innerHTML = `<td>₹${c}</td><td>${r(pilot + c)}</td><td>${km ? '₹' + ((pilot + c) / km).toFixed(2) : '—'}</td><td>${r(c * seats)}</td>`;
      t.appendChild(tr);
    });
  }
  ['cPilot', 'cComm', 'cKm', 'cSeats', 'cTrips'].forEach(id => g(id).addEventListener('input', calc));
  calc();
  document.querySelectorAll('.route-row').forEach(row => {
    const pilot = row.querySelector('.rf-pilot'), comm = row.querySelector('.rf-comm'), km = row.querySelector('.rf-km');
    const upd = () => {
      if (!pilot.value) return;
      const p = pay(+pilot.value, +comm.value || 0);
      row.querySelector('.rf-regular').textContent = r(+pilot.value + (+comm.value || 0));
      row.querySelector('.rf-pay').innerHTML = '<strong>' + r(p) + '</strong>';
      row.querySelector('.rf-rate').textContent = +km.value ? '₹' + (p / +km.value).toFixed(2) : '—';
    };
    [pilot, comm, km].forEach(i => i.addEventListener('input', upd));
  });
})();
</script>
<?php admin_foot();
