/* UniGo — browser behaviour. Pages work without JS; this adds convenience. */
const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => [...r.querySelectorAll(s)];
const BASE = (document.querySelector('link[rel=icon]')?.href || location.origin + '/favicon.svg').replace(/favicon\.svg.*$/, '');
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

async function fetchFare(from, to, type) {
  if (!from || !to) return null;
  try {
    const r = await fetch(`${BASE}api/fare.php?` + new URLSearchParams({ from, to, type }));
    return await r.json();
  } catch { return null; }
}
const debounce = (fn, ms = 300) => { let t; return (...a) => { clearTimeout(t); t = setTimeout(() => fn(...a), ms); }; };

/* ---------- Home quick form ---------- */
function initQuick() {
  const f = $('#quickForm');
  if (!f) return;
  let mode = 'shared';
  const update = debounce(async () => {
    let from = $('#qFrom').value, to = $('#qTo').value;
    if (mode === 'airport') {
      const place = $('#qAirport').selectedOptions[0].dataset.place, town = $('#qTown').value;
      [from, to] = $('input[name=dir]:checked', f).value === 'drop' ? [town, place] : [place, town];
    }
    const d = await fetchFare(from, to, mode === 'airport' ? 'airport' : mode);
    const seats = mode === 'full' ? 1 : +$('#qSeats').value;
    $('#qFare').textContent = d && d.fixed ? rupee(d.unit * seats) : t('bk.onRequest', 'On request / your offer');
  });
  $$('.tabs button', f).forEach(b => b.addEventListener('click', () => {
    $$('.tabs button', f).forEach(x => x.classList.toggle('active', x === b));
    mode = b.dataset.mode; $('#qType').value = mode; showMode(f, mode); update();
  }));
  $('#swapBtn').addEventListener('click', () => { const a = $('#qFrom'), b = $('#qTo'); [a.value, b.value] = [b.value, a.value]; update(); });
  f.addEventListener('input', update); f.addEventListener('change', update);
  document.addEventListener('langchange', update);
  showMode(f, mode); update();
}

/* ---------- Full booking form ---------- */
function initBook() {
  const f = $('#bookForm');
  if (!f) return;
  let mode = $('#bType').value, fare = null, coupon = null;
  const dir = () => ($('input[name=dir]:checked', f) || {}).value || 'drop';

  function setMode(m) {
    mode = m; $('#bType').value = m;
    $$('.type-pick button', f).forEach(b => b.classList.toggle('active', b.dataset.mode === m));
    showMode(f, m); setDir(); refresh();
  }
  function setDir() { $$('[data-show-dir]', f).forEach(el => el.classList.toggle('hidden', el.dataset.showDir !== dir())); }

  // Suggest the pickup time from the flight: drop = 5h before departure, pickup = arrival time.
  function suggestPickup() {
    if (mode !== 'airport') return;
    const fd = $('#flight_date').value, ft = $('#flight_time').value;
    if (!fd || !ft) return;
    const d = new Date(`${fd}T${ft}:00`);
    if (dir() === 'drop') d.setHours(d.getHours() - 5);
    const pad = n => String(n).padStart(2, '0');
    $('#date').value = `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
    $('#time').value = `${pad(d.getHours())}:${pad(d.getMinutes())}`;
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
    fare = f.dataset.rideFare ? { fixed: true, unit: +f.dataset.rideFare, duration: '' }
      : mode === 'tour' ? null : await fetchFare(from, to, mode);
    const fixed = fare && fare.fixed;
    $('#fixedBox').classList.toggle('hidden', !fixed);
    $('#openBox').classList.toggle('hidden', !!fixed);
    $$('#fixedBox input').forEach(i => i.disabled = !fixed);
    $$('#openBox input').forEach(i => i.disabled = !!fixed);
    const per = mode === 'full' ? t('bf.perCab', 'for the cab') : t('bf.perSeat', 'per seat');
    if (fixed) { $('#fixedFare').textContent = rupee(fare.unit); $('#fixedPer').textContent = per + (fare.duration ? ' · ' + fare.duration : ''); }
    $('#offerPer').textContent = '(' + per + ')';
    $('#offerField').classList.toggle('hidden', ($('input[name=price_choice]:checked', f) || {}).value !== 'offer');
    calc();
  });

  function calc() {
    const units = mode === 'full' ? 1 : Math.max(1, +$('#seats').value || 1);
    const fixed = fare && fare.fixed;
    const offer = ($('input[name=price_choice]:checked', f) || {}).value === 'offer' ? +$('#offer').value || 0 : 0;
    const unit = fixed ? fare.unit : (offer || null);
    const extra = fixed ? Math.max(0, +$('#extra').value || 0) : 0;
    if (unit == null) {
      $('#sumFare').textContent = t('bv.priceSoon', 'We will call you with the price.');
      $('#sumExtra').textContent = '₹0'; $('#sumDisc').textContent = '—'; $('#sumTotal').textContent = '—';
      return;
    }
    const sub = (unit + extra) * units;
    let disc = 0;
    if (coupon && sub >= coupon.min) {
      disc = coupon.kind === 'percent' ? Math.floor(sub * coupon.value / 100) : coupon.value;
      if (coupon.max) disc = Math.min(disc, coupon.max);
      disc = Math.min(disc, sub);
    }
    $('#sumFare').textContent = `${rupee(unit)} × ${units}`;
    $('#sumExtra').textContent = extra ? `${rupee(extra)} × ${units}` : '₹0';
    $('#sumDisc').textContent = disc ? '−' + rupee(disc) : '₹0';
    $('#sumTotal').textContent = rupee(sub - disc);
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

  $$('.type-pick button', f).forEach(b => b.addEventListener('click', () => setMode(b.dataset.mode)));
  $$('input[name=dir]', f).forEach(r => r.addEventListener('change', () => { setDir(); suggestPickup(); refresh(); }));
  ['#flight_date', '#flight_time'].forEach(s => $(s).addEventListener('change', suggestPickup));
  ['#from', '#to', '#town', '#airport', '#pkg', '#tourFrom'].forEach(s => $(s).addEventListener('input', refresh));
  ['#airport', '#pkg'].forEach(s => $(s).addEventListener('change', refresh));
  $$('input[name=price_choice]', f).forEach(r => r.addEventListener('change', refresh));
  ['#seats', '#extra', '#offer'].forEach(s => $(s).addEventListener('input', calc));
  $$('.chips button', f).forEach(b => b.addEventListener('click', () => { $('#extra').value = b.dataset.val; calc(); }));
  $('#applyCoupon').addEventListener('click', applyCoupon);
  document.addEventListener('langchange', refresh);
  document.addEventListener('stepper', calc);
  setMode(mode);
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
  applyLang();
});
