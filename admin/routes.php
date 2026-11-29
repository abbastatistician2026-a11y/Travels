<?php
require dirname(__DIR__) . '/inc/bootstrap.php';
require_role('admin');
$defPct = (float) cfg('default_commission', 10);

if (is_post()) {
    csrf_check();
    $a = post('action');
    $data = function () use ($defPct) {
        $pilot = post('pilot_fare') === '' ? null : max(0, (int) post('pilot_fare'));
        $pct = post('commission_pct') === '' ? $defPct : max(0, min(500, (float) post('commission_pct')));
        $fare = post('fare_per_seat') !== '' ? max(0, (int) post('fare_per_seat')) : ($pilot !== null ? price_with_commission($pilot, $pct) : 0);
        return [
            'from_place' => mb_substr(post('from_place'), 0, 80), 'to_place' => mb_substr(post('to_place'), 0, 80),
            'pilot_fare' => $pilot, 'commission_pct' => $pct, 'fare_per_seat' => $fare,
            'full_cab_fare' => post('full_cab_fare') === '' ? null : max(0, (int) post('full_cab_fare')),
            'duration' => mb_substr(post('duration'), 0, 30), 'featured' => post('featured') ? 1 : 0, 'active' => post('active') ? 1 : 0,
        ];
    };
    if ($a === 'save' && ($rid = (int) post('id'))) { update('routes', $rid, $data()); flash('Route saved.'); }
    if ($a === 'add') {
        $d = $data();
        if (mb_strlen($d['from_place']) < 2 || mb_strlen($d['to_place']) < 2 || $d['fare_per_seat'] <= 0) flash('Enter From, To and a fare.', 'err');
        else { insert('routes', $d); flash('Route added.'); }
    }
    if ($a === 'delete') { q('DELETE FROM routes WHERE id = ?', [(int) post('id')]); flash('Route deleted.'); }
    if ($a === 'bulk_pct') {
        $pct = max(0, min(500, (float) post('pct')));
        foreach (rows('SELECT * FROM routes WHERE pilot_fare IS NOT NULL') as $r) {
            update('routes', (int) $r['id'], ['commission_pct' => $pct, 'fare_per_seat' => price_with_commission((int) $r['pilot_fare'], $pct)]);
        }
        flash("All routes repriced at $pct% commission.");
    }
    redirect(url('admin/routes.php'));
}
$routes = rows('SELECT * FROM routes ORDER BY active DESC, to_place, from_place');
admin_head('Routes & fares');
?>
<h1>Routes & fares</h1>
<p class="small" style="margin-bottom:16px"><b>Pilot fare</b> = what the Pilot gets (e.g. ₹3,000 per person for an airport drop/pickup). <b>Customer fare</b> = Pilot fare + your commission, rounded up to ₹10. Customers see the customer fare. Routes work in both directions. Any trip without a route here becomes “request a price / offer my price”.</p>

<div class="admin-grid" style="grid-template-columns:1fr 360px">
  <div>
    <?php foreach ($routes as $r): ?>
      <form method="post" id="r<?= (int) $r['id'] ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"></form>
    <?php endforeach; ?>
    <form method="post" id="rnew"><?= csrf_field() ?><input type="hidden" name="action" value="add"></form>
    <div class="tbl-wrap"><table class="tbl" id="routesTbl">
      <tr><th>From</th><th>To</th><th>Pilot fare</th><th>Comm. %</th><th>Customer fare</th><th>Profit / seat</th><th>Full cab</th><th>Time</th><th>Home</th><th>On</th><th></th></tr>
      <?php foreach ($routes as $r): ?>
        <tr class="route-row">
          <td><input form="r<?= (int) $r['id'] ?>" name="from_place" value="<?= e($r['from_place']) ?>"></td>
          <td><input form="r<?= (int) $r['id'] ?>" name="to_place" value="<?= e($r['to_place']) ?>"></td>
          <td><input form="r<?= (int) $r['id'] ?>" name="pilot_fare" type="number" min="0" value="<?= e($r['pilot_fare'] ?? '') ?>" class="rf-pilot" style="width:90px"></td>
          <td><input form="r<?= (int) $r['id'] ?>" name="commission_pct" type="number" min="0" step="0.5" value="<?= e($r['commission_pct'] !== null ? (float) $r['commission_pct'] : $defPct) ?>" class="rf-pct" style="width:70px"></td>
          <td><input form="r<?= (int) $r['id'] ?>" name="fare_per_seat" type="number" min="0" value="<?= (int) $r['fare_per_seat'] ?>" class="rf-fare" style="width:90px"></td>
          <td class="rf-profit"><?= $r['pilot_fare'] !== null ? money($r['fare_per_seat'] - $r['pilot_fare']) : '—' ?></td>
          <td><input form="r<?= (int) $r['id'] ?>" name="full_cab_fare" type="number" min="0" value="<?= e($r['full_cab_fare'] ?? '') ?>" placeholder="auto" style="width:80px"></td>
          <td><input form="r<?= (int) $r['id'] ?>" name="duration" value="<?= e($r['duration']) ?>" style="width:90px"></td>
          <td><input form="r<?= (int) $r['id'] ?>" type="checkbox" name="featured" value="1" <?= $r['featured'] ? 'checked' : '' ?>></td>
          <td><input form="r<?= (int) $r['id'] ?>" type="checkbox" name="active" value="1" <?= $r['active'] ? 'checked' : '' ?>></td>
          <td style="white-space:nowrap">
            <button form="r<?= (int) $r['id'] ?>" name="action" value="save" class="btn btn-navy btn-sm">Save</button>
            <button form="r<?= (int) $r['id'] ?>" name="action" value="delete" class="btn btn-ghost btn-sm" onclick="return confirm('Delete this route?')">✕</button>
          </td>
        </tr>
      <?php endforeach; ?>
      <tr class="route-row">
        <td><input form="rnew" name="from_place" list="places" placeholder="From"></td>
        <td><input form="rnew" name="to_place" list="places" placeholder="To"></td>
        <td><input form="rnew" name="pilot_fare" type="number" min="0" class="rf-pilot" placeholder="3000" style="width:90px"></td>
        <td><input form="rnew" name="commission_pct" type="number" step="0.5" value="<?= e($defPct) ?>" class="rf-pct" style="width:70px"></td>
        <td><input form="rnew" name="fare_per_seat" type="number" min="0" class="rf-fare" placeholder="auto" style="width:90px"></td>
        <td class="rf-profit">—</td>
        <td><input form="rnew" name="full_cab_fare" type="number" min="0" placeholder="auto" style="width:80px"></td>
        <td><input form="rnew" name="duration" placeholder="~5 hrs" style="width:90px"></td>
        <td><input form="rnew" type="checkbox" name="featured" value="1"></td>
        <td><input form="rnew" type="checkbox" name="active" value="1" checked></td>
        <td><button form="rnew" class="btn btn-gold btn-sm">+ Add</button></td>
      </tr>
    </table></div>
    <p class="small" style="margin-top:8px">“Full cab” empty = customer fare × <?= (int) cfg('seats_per_cab', 4) ?> seats. “Home” = show on the home page. Airport names must match exactly, e.g. <code><?= e(airport_place('MAA')) ?></code>.</p>

    <form method="post" class="panel" style="margin-top:16px;display:flex;gap:10px;align-items:end;flex-wrap:wrap" data-confirm="Reprice ALL routes that have a Pilot fare?">
      <?= csrf_field() ?><input type="hidden" name="action" value="bulk_pct">
      <div class="field" style="margin:0"><label>Set the same commission % on all routes</label><input name="pct" type="number" step="0.5" min="0" value="<?= e($defPct) ?>" style="max-width:120px"></div>
      <button class="btn btn-ghost btn-sm">Apply to all</button>
    </form>
  </div>

  <aside class="panel calc" id="calc">
    <h3>🧮 Profit calculator</h3>
    <p class="small">Try different commissions before fixing a rate.</p>
    <div class="field"><label>Pilot fare per person (₹)</label><input id="cPilot" type="number" min="0" value="3000"></div>
    <div class="row">
      <div class="field"><label>Seats sold per trip</label><input id="cSeats" type="number" min="1" max="7" value="4"></div>
      <div class="field"><label>Trips per month</label><input id="cTrips" type="number" min="0" value="20"></div>
    </div>
    <div class="field"><label>Commission: <strong id="cPctLbl"><?= e($defPct) ?>%</strong></label>
      <input id="cPct" type="range" min="0" max="50" step="1" value="<?= e($defPct) ?>" style="width:100%;accent-color:#D4A23A"></div>
    <div class="calc-out">
      <div><span>Customer pays / person</span><strong id="cFare">—</strong></div>
      <div><span>Your profit / person</span><strong id="cProfit">—</strong></div>
      <div><span>Profit / trip</span><strong id="cTrip">—</strong></div>
      <div><span>Profit / month</span><strong id="cMonth">—</strong></div>
    </div>
    <table class="tbl" style="margin-top:12px" id="cTable">
      <tr><th>Comm.</th><th>Customer pays</th><th>Profit/person</th><th>Profit/trip</th></tr>
    </table>
    <p class="small" style="margin-top:8px">Want a target price instead? <label>Customer price ₹ <input id="cTarget" type="number" style="max-width:90px"></label> → <strong id="cTargetPct">—</strong> commission.</p>
  </aside>
</div>
<?= places_datalist() ?>
<script>
(() => {
  const ceil10 = n => Math.ceil(Math.round(n * 100) / 100 / 10) * 10;
  const r = n => '₹' + Math.round(n).toLocaleString('en-IN');
  const g = id => document.getElementById(id);
  function calc() {
    const pilot = +g('cPilot').value || 0, seats = +g('cSeats').value || 1, trips = +g('cTrips').value || 0, pct = +g('cPct').value;
    g('cPctLbl').textContent = pct + '%';
    const fare = ceil10(pilot * (1 + pct / 100)), profit = fare - pilot;
    g('cFare').textContent = r(fare); g('cProfit').textContent = r(profit);
    g('cTrip').textContent = r(profit * seats); g('cMonth').textContent = r(profit * seats * trips);
    const t = g('cTable');
    t.querySelectorAll('tr.gen').forEach(x => x.remove());
    [5, 10, 15, 20, 25, 30].forEach(p => {
      const f = ceil10(pilot * (1 + p / 100));
      const tr = document.createElement('tr'); tr.className = 'gen' + (p === pct ? ' hl' : '');
      tr.innerHTML = `<td>${p}%</td><td>${r(f)}</td><td>${r(f - pilot)}</td><td>${r((f - pilot) * seats)}</td>`;
      t.appendChild(tr);
    });
    const target = +g('cTarget').value;
    g('cTargetPct').textContent = target && pilot ? ((target - pilot) / pilot * 100).toFixed(1) + '%' + ' (profit ' + r(target - pilot) + '/person)' : '—';
  }
  ['cPilot', 'cSeats', 'cTrips', 'cPct', 'cTarget'].forEach(id => g(id).addEventListener('input', calc));
  calc();

  // Live re-pricing inside the routes table.
  document.querySelectorAll('.route-row').forEach(row => {
    const pilot = row.querySelector('.rf-pilot'), pct = row.querySelector('.rf-pct'), fare = row.querySelector('.rf-fare'), out = row.querySelector('.rf-profit');
    const fromPct = () => { if (pilot.value) { fare.value = ceil10(+pilot.value * (1 + (+pct.value || 0) / 100)); show(); } };
    const show = () => { out.textContent = pilot.value && fare.value ? r(+fare.value - +pilot.value) : '—'; };
    const fromFare = () => { if (pilot.value && +pilot.value > 0) pct.value = ((+fare.value - +pilot.value) / +pilot.value * 100).toFixed(1); show(); };
    pilot.addEventListener('input', fromPct); pct.addEventListener('input', fromPct); fare.addEventListener('input', fromFare);
  });
})();
</script>
<?php admin_foot();
