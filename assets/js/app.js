/* UniGo — browser behaviour. Pages work without JS; this adds convenience. */
const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => [...r.querySelectorAll(s)];
const BASE = (document.querySelector('meta[name=base]')?.content || location.origin + '/').replace(/\/?$/, '/');
const CSRF = document.querySelector('meta[name=csrf]')?.content || '';
const rupee = n => n == null || isNaN(n) ? '—' : '₹' + Math.round(n).toLocaleString('en-IN');

/* ---------- Language (English in HTML, Tamil in i18n.js) ---------- */
const LANG_KEY = 'unigo.lang';
const getLang = () => localStorage.getItem(LANG_KEY) || 'en';
const TAMIL = () => (window.TA || {});
function t(key, fallback) { return getLang() === 'ta' && TAMIL()[key] ? TAMIL()[key] : fallback; }
function applyLang(lang = getLang()) {
  if (!window.TA) return;
  localStorage.setItem(LANG_KEY, lang);
  document.documentElement.lang = lang;
  document.body.classList.toggle('ta', lang === 'ta');
  $$('[data-i18n]').forEach(el => {
    if (el.dataset.en === undefined) el.dataset.en = el.innerHTML;
    const k = el.dataset.i18n;
    el.innerHTML = lang === 'ta' && TA[k] ? TA[k] : el.dataset.en;
  });
  // Owner-edited texts carry their Tamil in data-ta (already escaped by the server).
  $$('[data-ta]').forEach(el => {
    if (el.dataset.en === undefined) el.dataset.en = el.innerHTML;
    el.innerHTML = lang === 'ta' ? el.dataset.ta : el.dataset.en;
  });
  $$('[data-i18n-ph]').forEach(el => {
    if (el.dataset.enPh === undefined) el.dataset.enPh = el.placeholder;
    const k = el.dataset.i18nPh;
    el.placeholder = lang === 'ta' && TA[k] ? TA[k] : el.dataset.enPh;
  });
  $$('.lang-toggle button').forEach(b => b.classList.toggle('active', b.dataset.lang === lang));
  document.dispatchEvent(new CustomEvent('langchange'));
}

function initHeader() {
  $$('.lang-toggle button').forEach(b => b.addEventListener('click', () => applyLang(b.dataset.lang)));
  const btn = $('.menu-btn'), nav = $('.nav');
  if (btn && nav) btn.addEventListener('click', () => nav.classList.toggle('open'));
}

/* Show the blocks for a mode; disable inputs in hidden blocks so they are not submitted. */
function showMode(root, mode) {
  $$('[data-show]', root).forEach(el => {
    const on = el.dataset.show.split(' ').includes(mode);
    el.classList.toggle('hidden', !on);
    $$('input,select,textarea', el).forEach(i => { if (!i.closest('[data-show]') || i.closest('[data-show]') === el) i.disabled = !on; });
  });
  $$('[data-hide]', root).forEach(el => el.classList.toggle('hidden', el.dataset.hide.split(' ').includes(mode)));
}

async function fetchFare(params) {
  try {
    const r = await fetch(`${BASE}api/fare.php?` + new URLSearchParams(Object.entries(params).filter(([, v]) => v !== '' && v != null)));
    return await r.json();
  } catch { return null; }
}
const debounce = (fn, ms = 300) => { let t; return (...a) => { clearTimeout(t); t = setTimeout(() => fn(...a), ms); }; };
/* Price element: crossed-out regular price + price now. */
function priceInto(el, unit, list, mult = 1, approx = false) {
  el.innerHTML = '';
  if (list && list > unit) { const sx = document.createElement('span'); sx.className = 'strike'; sx.textContent = rupee(list * mult); el.appendChild(sx); }
  el.appendChild(document.createTextNode((approx ? '~' : '') + rupee(unit * mult)));
}
/* Trip kind → internal type: Share (town-to-town / airport drop / airport pickup), Full cab, Package. */
const effType = (tab, kind) => tab === 'share' ? (kind === 'town' ? 'shared' : 'airport') : tab;

/* ---------- Home quick form ---------- */
function initQuick() {
  const f = $('#quickForm');
  if (!f) return;
  let tab = 'share';
  const kind = () => ($('input[name=kind]:checked', f) || {}).value || 'town';
  const update = debounce(async () => {
    const type = effType(tab, kind());
    $('#qType').value = type; $('#qDir').value = kind() === 'pickup' ? 'pickup' : 'drop';
    showMode(f, type);
    $$('[data-tab]', f).forEach(el => el.classList.toggle('hidden', !el.dataset.tab.split(' ').includes(tab)));
    let from = $('#qFrom').value, to = $('#qTo').value;
    if (type === 'airport') {
      const place = $('#qAirport').selectedOptions[0].dataset.place, town = $('#qTown').value;
      [from, to] = kind() === 'drop' ? [town, place] : [place, town];
    }
    const d = await fetchFare({ type, from, to, pkg: type === 'tour' ? $('#qPkg').value : '' });
    const seats = type === 'full' ? 1 : +$('#qSeats').value;
    const q = $('#qFare');
    if (d && d.fixed) priceInto(q, d.unit, d.list, seats);
    else q.textContent = type === 'tour' || type === 'full' ? t('bk.enquire', 'Enquire for price') : t('bk.pinMap', 'Pin on map for an estimate');
  });
  $$('.tabs button', f).forEach(b => b.addEventListener('click', () => {
    $$('.tabs button', f).forEach(x => x.classList.toggle('active', x === b));
    tab = b.dataset.tab; update();
  }));
  $('#swapBtn')?.addEventListener('click', () => { const a = $('#qFrom'), b = $('#qTo'); [a.value, b.value] = [b.value, a.value]; update(); });
  f.addEventListener('input', update); f.addEventListener('change', update);
  document.addEventListener('langchange', update);
  update();
}

/* ---------- Full booking form ---------- */
function initBook() {
  const f = $('#bookForm');
  if (!f) return;
  const t0 = $('#bType').value;
  let tab = t0 === 'shared' || t0 === 'airport' ? 'share' : t0, mode = t0, fare = null, coupon = null;
  const kind = () => ($('input[name=share_kind]:checked', f) || {}).value || 'town';
  const dir = () => kind() === 'pickup' ? 'pickup' : 'drop';

  function setMode() {
    mode = effType(tab, kind());
    $('#bType').value = mode; $('#dirInput').value = dir();
    $$('.type-pick button', f).forEach(b => b.classList.toggle('active', b.dataset.tab === tab));
    showMode(f, mode); setDir(); refresh();
  }
  function setDir() {
    $$('[data-show-dir]', f).forEach(el => el.classList.toggle('hidden', el.dataset.showDir !== dir()));
    const dropMode = mode === 'airport' && dir() === 'pickup';   // airport pickup: your address is the DROP point
    $$('[data-addr]', f).forEach(el => el.classList.toggle('hidden', (el.dataset.addr === 'drop') !== dropMode));
  }

  let routeKm = null;
  const travelMin = () => routeKm ? Math.round(routeKm / 45 * 60) : 300;
  const pad = n => String(n).padStart(2, '0');
  const flightAt = () => { const fd = $('#flight_date').value, ft = $('#flight_time').value; return fd && ft ? new Date(`${fd}T${ft}:00`) : null; };
  const pickupAt = () => { const d = $('#date').value, tm = $('#time').value; return d && tm ? new Date(`${d}T${tm}:00`) : null; };
  function suggestPickup() {
    if (mode !== 'airport') return;
    const fl = flightAt(); if (!fl) return;
    const d = new Date(fl);
    if (dir() === 'drop') d.setMinutes(d.getMinutes() - travelMin() - 150); else d.setMinutes(d.getMinutes() + 45);
    d.setMinutes(Math.round(d.getMinutes() / 15) * 15, 0, 0);
    $('#date').value = `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
    $('#time').value = `${pad(d.getHours())}:${pad(d.getMinutes())}`;
    checkTimes();
  }
  function checkTimes() {
    const w = $('#timeWarn'); if (!w) return;
    const fl = flightAt(), pk = pickupAt(); let msg = '';
    if (mode === 'airport' && fl && pk) {
      if (dir() === 'drop' && pk >= fl) msg = t('bf.errBefore', 'Pickup time must be before your flight departure time.');
      else if (dir() === 'drop' && (fl - pk) / 60000 < travelMin() + 120) msg = t('bf.warnTight', 'This pickup may be too late to reach the airport 2 hours before departure. Please choose an earlier time.');
      else if (dir() === 'pickup' && pk <= fl) msg = t('bf.errAfter', 'Pickup time must be after your flight arrival time.');
    }
    w.textContent = msg; w.classList.toggle('hidden', !msg);
  }
  function places() {
    if (mode === 'airport') {
      const place = $('#airport').selectedOptions[0].dataset.place, town = $('#town').value.trim();
      return dir() === 'drop' ? [town, place] : [place, town];
    }
    if (mode === 'tour') return [$('#tourFrom').value.trim(), $('#pkg').value];
    return [$('#from').value.trim(), $('#to').value.trim()];
  }

  const refresh = debounce(async () => {
    const [from, to] = places();
    $('#sumRoute').textContent = from && to ? `${from} → ${to}` : '—';
    fare = f.dataset.rideFare ? { fixed: true, unit: +f.dataset.rideFare, duration: '' } : await fetchFare({
      type: mode, from, to, pkg: mode === 'tour' ? $('#pkg').value : '', airport: mode === 'airport' ? $('#airport').value : '',
      plat: $('#addr_lat').value, plng: $('#addr_lng').value, dlat: $('#drop_address_lat')?.value || '', dlng: $('#drop_address_lng')?.value || '',
    });
    routeKm = fare && fare.km ? +fare.km : null;
    const priced = fare && (fare.fixed || fare.estimate);
    $('#fixedBox').classList.toggle('hidden', !priced);
    $('#openBox').classList.toggle('hidden', !!priced);
    $$('#fixedBox input').forEach(i => i.disabled = !priced);
    $$('#openBox input').forEach(i => i.disabled = !!priced);
    const per = mode === 'full' ? t('bf.perCab', 'for the cab') : mode === 'tour' ? t('bf.perPerson', 'per person') : t('bf.perSeat', 'per seat');
    if (priced) {
      priceInto($('#fixedFare'), fare.unit, fare.list, 1, !!fare.estimate);
      $('#fixedLabel').textContent = fare.estimate ? t('bf.estLabel', 'Estimated fare:') : t('bf.fixed', 'Fare:');
      $('#fixedPer').textContent = per + (fare.km ? ` · ~${fare.km} km` : '') + (fare.duration ? ' · ' + fare.duration : '');
      $('#estNote').classList.toggle('hidden', !fare.estimate);
    }
    $('#pinHint').classList.toggle('hidden', !(fare && fare.can_estimate && mode !== 'tour'));
    $('#offerPer').textContent = '(' + per + ')';
    $('#offerField').classList.toggle('hidden', ($('input[name=price_choice]:checked', f) || {}).value !== 'offer');
    calc();
  });

  function calc() {
    const units = mode === 'full' ? 1 : Math.max(1, +$('#seats').value || 1);
    const priced = fare && (fare.fixed || fare.estimate);
    const offer = ($('input[name=price_choice]:checked', f) || {}).value === 'offer' ? +$('#offer').value || 0 : 0;
    const unit = priced ? fare.unit : (offer || null);
    const extra = priced ? Math.max(0, +$('#extra').value || 0) : 0;
    if (unit == null) {
      $('#sumFare').textContent = t('bk.enquire', 'Enquire for price');
      $('#sumExtra').textContent = '₹0'; $('#sumDisc').textContent = '—'; $('#sumTotal').textContent = t('bv.priceSoon', 'We will call you with the price.');
      return;
    }
    const sub = (unit + extra) * units;
    let disc = 0;
    if (coupon && sub >= coupon.min) {
      disc = coupon.kind === 'percent' ? Math.floor(sub * coupon.value / 100) : coupon.value;
      if (coupon.max) disc = Math.min(disc, coupon.max);
      disc = Math.min(disc, sub);
    }
    const sf = $('#sumFare'); priceInto(sf, unit, priced ? fare.list : null, 1, priced && fare.estimate);
    sf.appendChild(document.createTextNode(` × ${units}`));
    $('#sumExtra').textContent = extra ? `${rupee(extra)} × ${units}` : '₹0';
    $('#sumDisc').textContent = disc ? '−' + rupee(disc) : '₹0';
    $('#sumTotal').textContent = (priced && fare.estimate ? '~' : '') + rupee(sub - disc);
  }

  async function applyCoupon() {
    const code = $('#coupon').value.trim(), msg = $('#couponMsg');
    coupon = null;
    if (!code) { msg.textContent = ''; calc(); return; }
    const body = new URLSearchParams({ code, phone: $('#phone').value, csrf: CSRF });
    try {
      const d = await (await fetch(`${BASE}api/coupon.php`, { method: 'POST', body })).json();
      msg.textContent = d.ok ? '✓ ' + d.msg : d.msg;
      msg.className = 'field-msg ' + (d.ok ? 'ok' : 'bad');
      if (d.ok) coupon = d;
    } catch { msg.textContent = ''; }
    calc();
  }

  $$('.type-pick button', f).forEach(b => b.addEventListener('click', () => { tab = b.dataset.tab; setMode(); }));
  $$('input[name=share_kind]', f).forEach(r => r.addEventListener('change', () => { setMode(); suggestPickup(); }));
  ['#flight_date', '#flight_time'].forEach(s => $(s).addEventListener('change', suggestPickup));
  ['#date', '#time'].forEach(s => $(s).addEventListener('change', checkTimes));
  f.addEventListener('submit', e => {
    checkTimes();
    const w = $('#timeWarn');
    if (mode === 'airport' && w && !w.classList.contains('hidden') && (pickupAt() >= flightAt()) === (dir() === 'drop')) {
      e.preventDefault(); w.scrollIntoView({ block: 'center' });
    }
  });
  ['#from', '#to', '#town', '#airport', '#pkg', '#tourFrom'].forEach(s => $(s).addEventListener('input', refresh));
  ['#airport', '#pkg'].forEach(s => $(s).addEventListener('change', refresh));
  document.addEventListener('pinchange', refresh);
  $$('input[name=price_choice]', f).forEach(r => r.addEventListener('change', refresh));
  ['#seats', '#extra', '#offer'].forEach(s => $(s).addEventListener('input', calc));
  $$('.chips button', f).forEach(b => b.addEventListener('click', () => { $('#extra').value = b.dataset.val; calc(); }));
  $('#applyCoupon').addEventListener('click', applyCoupon);
  document.addEventListener('langchange', refresh);
  document.addEventListener('stepper', calc);
  setMode();
  if ($('#coupon').value) applyCoupon();
}

/* ---------- Number steppers ---------- */
function initSteppers() {
  $$('.stepper').forEach(s => {
    const inp = $('input', s);
    $$('button[data-step]', s).forEach(b => b.addEventListener('click', () => {
      const v = Math.min(+inp.max || 99, Math.max(+inp.min || 1, (+inp.value || 1) + +b.dataset.step));
      inp.value = v; inp.dispatchEvent(new Event('input', { bubbles: true }));
      document.dispatchEvent(new CustomEvent('stepper'));
    }));
  });
}

/* ---------- Razorpay ---------- */
function initRazorpay() {
  const btn = $('#rzpBtn');
  if (!btn) return;
  btn.addEventListener('click', async () => {
    btn.disabled = true;
    try {
      const r = await fetch(location.href, { method: 'POST', body: new URLSearchParams({ action: 'rzp_order', csrf: CSRF }) });
      const d = await r.json();
      if (!d.ok) { alert(d.msg); btn.disabled = false; return; }
      const rzp = new Razorpay({
        key: d.key, order_id: d.order_id, amount: d.amount, currency: 'INR', name: d.name, description: d.description,
        prefill: d.prefill, theme: { color: '#14213D' },
        handler: res => {
          const form = $('#rzpForm');
          ['razorpay_order_id', 'razorpay_payment_id', 'razorpay_signature'].forEach(k => form.elements[k].value = res[k]);
          form.submit();
        },
        modal: { ondismiss: () => { btn.disabled = false; } },
      });
      rzp.open();
    } catch { alert('Could not start payment. Please try again.'); btn.disabled = false; }
  });
}

/* ---------- Small things ---------- */
function initMisc() {
  $$('[data-copy]').forEach(el => el.addEventListener('click', () => {
    navigator.clipboard?.writeText(el.dataset.copy);
    el.classList.add('copied'); setTimeout(() => el.classList.remove('copied'), 1200);
  }));
  $$('form[data-confirm]').forEach(f => f.addEventListener('submit', e => { if (!confirm(f.dataset.confirm)) e.preventDefault(); }));
  $$('[data-autosubmit]').forEach(el => el.addEventListener('change', () => el.form.submit()));
}

document.addEventListener('DOMContentLoaded', () => {
  initHeader(); initSteppers(); initQuick(); initBook(); initRazorpay(); initMisc();
  applyLang(); initApp();
});

/* Installable app (PWA): service worker + "Install app" button when the browser allows it. */
function initApp() {
  if ('serviceWorker' in navigator && (location.protocol === 'https:' || location.hostname === '127.0.0.1')) {
    navigator.serviceWorker.register(BASE + 'sw.js').catch(() => {});
  }
  let ev = null;
  const btn = document.getElementById('installBtn');
  window.addEventListener('beforeinstallprompt', e => { e.preventDefault(); ev = e; btn?.classList.remove('hidden'); });
  btn?.addEventListener('click', async () => { if (!ev) return; ev.prompt(); await ev.userChoice; ev = null; btn.classList.add('hidden'); });
}
