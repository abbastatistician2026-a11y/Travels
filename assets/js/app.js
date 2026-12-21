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

/* ---------- Theme: same as device (default) → light → dark ---------- */
const THEME_KEY = 'unigo.theme';
const THEMES = { system: ['🌓', 'Theme: same as device', 'தீம்: போன் மாதிரியே'], light: ['☀️', 'Theme: light', 'தீம்: லைட்'], dark: ['🌙', 'Theme: dark', 'தீம்: டார்க்'] };
function applyTheme(mode) {
  if (!THEMES[mode]) mode = 'system';
  try { mode === 'system' ? localStorage.removeItem(THEME_KEY) : localStorage.setItem(THEME_KEY, mode); } catch {}
  if (mode === 'system') delete document.documentElement.dataset.theme; else document.documentElement.dataset.theme = mode;
  $$('.theme-btn').forEach(b => { const [ic, en, ta] = THEMES[mode]; b.textContent = ic; b.title = getLang() === 'ta' ? ta : en; b.setAttribute('aria-label', b.title); b.dataset.mode = mode; });
}
function initTheme() {
  if (document.body.classList.contains('admin')) return;
  let cur = 'system';
  try { cur = localStorage.getItem(THEME_KEY) || 'system'; } catch {}
  applyTheme(cur);
  const order = ['system', 'light', 'dark'];
  $$('.theme-btn').forEach(b => b.addEventListener('click', () => applyTheme(order[(order.indexOf(b.dataset.mode || 'system') + 1) % 3])));
  document.addEventListener('langchange', () => applyTheme(document.querySelector('.theme-btn')?.dataset.mode || 'system'));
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

/* ---------- Place type-ahead: South India towns & areas with PIN code ---------- */
const acCache = new Map();
async function placeSearch(q) {
  const k = q.trim().toLowerCase();
  if (acCache.has(k)) return acCache.get(k);
  try {
    const d = await (await fetch(`${BASE}api/places.php?q=` + encodeURIComponent(q))).json();
    acCache.set(k, d); return d;
  } catch { return []; }
}
function initPlaces(root = document) {
  $$('input[list=places], input[data-ac]', root).forEach(inp => {
    if (inp.dataset.acOn) return;
    inp.dataset.acOn = '1'; inp.removeAttribute('list'); inp.setAttribute('autocomplete', 'off');
    const wrap = document.createElement('div'); wrap.className = 'ac-wrap';
    inp.parentNode.insertBefore(wrap, inp); wrap.appendChild(inp);
    const ul = document.createElement('ul'); ul.className = 'ac-list hidden'; ul.setAttribute('role', 'listbox'); wrap.appendChild(ul);
    let items = [], cur = -1, seq = 0;
    const close = () => { ul.classList.add('hidden'); cur = -1; };
    const pick = it => {
      inp.value = it.label; inp.dataset.pick = it.label; inp.dataset.lat = it.lat || ''; inp.dataset.lng = it.lng || '';
      close(); inp.dispatchEvent(new Event('input', { bubbles: true })); inp.dispatchEvent(new Event('change', { bubbles: true }));
      const la = inp.hasAttribute('data-ac-pin') && document.getElementById(inp.id + '_lat');   // admin forms: also set the map pin
      if (la && it.lat) {
        la.value = it.lat; document.getElementById(inp.id + '_lng').value = it.lng;
        document.getElementById(inp.id + '_pin')?.classList.remove('hidden');
        document.dispatchEvent(new CustomEvent('pinchange', { detail: { target: inp.id } }));
      }
    };
    const mark = () => $$('li', ul).forEach((li, i) => li.classList.toggle('on', i === cur));
    const show = debounce(async () => {
      const q = inp.value.trim(), my = ++seq;
      if (q.length < 2 || q === inp.dataset.pick) { close(); return; }
      const d = await placeSearch(q);
      if (my !== seq || document.activeElement !== inp) return;
      items = d || []; cur = -1; ul.innerHTML = '';
      if (!items.length) { close(); return; }
      items.forEach(it => {
        const li = document.createElement('li'); li.setAttribute('role', 'option');
        const b = document.createElement('b'); b.textContent = it.name;
        const pin = document.createElement('span'); pin.className = 'pin'; pin.textContent = it.pin;
        const sm = document.createElement('small'); sm.textContent = `${it.district}, ${it.state}`;
        li.append(b, pin, sm);
        li.addEventListener('mousedown', e => { e.preventDefault(); pick(it); });
        ul.appendChild(li);
      });
      ul.classList.remove('hidden');
    }, 150);
    inp.addEventListener('input', () => { if (inp.value !== inp.dataset.pick) { inp.dataset.lat = ''; inp.dataset.lng = ''; } show(); });
    inp.addEventListener('focus', show);
    inp.addEventListener('blur', () => setTimeout(close, 120));
    inp.addEventListener('keydown', e => {
      if (ul.classList.contains('hidden')) return;
      if (e.key === 'ArrowDown') { cur = Math.min(items.length - 1, cur + 1); mark(); e.preventDefault(); }
      else if (e.key === 'ArrowUp') { cur = Math.max(0, cur - 1); mark(); e.preventDefault(); }
      else if (e.key === 'Enter' && cur >= 0) { pick(items[cur]); e.preventDefault(); }
      else if (e.key === 'Escape') close();
    });
  });
}
/* Copy a picked place's location into hidden lat/lng fields (the server works it out from the name otherwise). */
function geoInto(input, latEl, lngEl) {
  if (!input || !latEl) return;
  const ok = !input.disabled && input.dataset.lat && input.value === input.dataset.pick;
  latEl.value = ok ? input.dataset.lat : ''; lngEl.value = ok ? input.dataset.lng : '';
}

/* ---------- Home quick form ---------- */
function initQuick() {
  const f = $('#quickForm');
  if (!f) return;
  let tab = 'share';
  const kind = () => ($('input[name=kind]:checked', f) || {}).value || 'town';
  const fareEl = $('#qFare'), hint = $('#qFareHint');
  const update = debounce(async () => {
    const type = effType(tab, kind());
    $('#qType').value = type; $('#qDir').value = kind() === 'pickup' ? 'pickup' : 'drop';
    showMode(f, type);
    $$('[data-for]', f).forEach(el => el.classList.toggle('hidden', el.dataset.for !== tab));
    let from = $('#qFrom').value.trim(), to = $('#qTo').value.trim(), a = $('#qFrom'), b = $('#qTo');
    if (type === 'airport') {
      const place = $('#qAirport').selectedOptions[0].dataset.place, town = $('#qTown').value.trim();
      [from, to] = kind() === 'drop' ? [town, place] : [place, town];
      a = $('#qTown'); b = null;
    }
    const ready = type === 'tour' || (from.length > 1 && to.length > 1);
    if (!ready) { fareEl.textContent = '—'; hint.textContent = t('bk.typeBoth', 'Enter From and To to see an estimate'); return; }
    geoInto(a, $('#qFlat'), $('#qFlng'));
    if (b) geoInto(b, $('#qTlat'), $('#qTlng')); else { $('#qTlat').value = ''; $('#qTlng').value = ''; }
    const veh = ($('input[name=vehicle]:checked', f) || {}).value || 'sedan';
    const d = await fetchFare({ type, from, to, pkg: type === 'tour' ? $('#qPkg').value : '', airport: type === 'airport' ? $('#qAirport').value : '',
      vehicle: veh, plat: $('#qFlat').value, plng: $('#qFlng').value, dlat: $('#qTlat').value, dlng: $('#qTlng').value });
    const seats = type === 'full' ? 1 : +$('#qSeats').value;
    if (d && (d.fixed || d.estimate)) {
      priceInto(fareEl, d.unit, d.list, seats, d.estimate);
      hint.textContent = d.estimate ? t('bk.estHint', 'Estimate · final price quoted by your Pilot') : (d.km ? `~${d.km} km` : '');
    } else {
      fareEl.textContent = t('bk.quote', 'Price on request');
      hint.textContent = t('bk.quoteHint', 'Send the request — we call you with the price');
    }
  }, 500);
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
  const radio = n => ($(`input[name=${n}]:checked`, f) || {}).value || '';
  const offering = () => !!$('#offerToggle')?.checked && !$('#offerToggle').disabled;
  const isRide = !!f.dataset.rideFare;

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
  const flightAt = () => { const fd = $('#flight_date')?.value, ft = $('#flight_time')?.value; return fd && ft ? new Date(`${fd}T${ft}:00`) : null; };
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
    if (isRide) return [$('#rideFrom').value.trim(), $('#rideTo').value.trim()];
    if (mode === 'airport') {
      const place = $('#airport').selectedOptions[0].dataset.place, town = $('#town').value.trim();
      return dir() === 'drop' ? [town, place] : [place, town];
    }
    if (mode === 'tour') return [$('#tourFrom').value.trim(), $('#pkg').value];
    return [$('#from').value.trim(), $('#to').value.trim()];
  }
  async function locate() {   // approximate town points for the distance
    if (mode === 'airport') { geoInto($('#town'), $('#from_lat'), $('#from_lng')); $('#to_lat').value = $('#to_lng').value = ''; }
    else if (mode !== 'tour' && !isRide) { geoInto($('#from'), $('#from_lat'), $('#from_lng')); geoInto($('#to'), $('#to_lat'), $('#to_lng')); }
  }
  const show = (id, on) => $(id)?.classList.toggle('hidden', !on);

  const refresh = debounce(async () => {
    const [from, to] = places();
    $('#sumRoute').textContent = from && to ? `${from} → ${to}` : '—';
    const ready = isRide || mode === 'tour' || (from.length > 1 && to.length > 1);
    if (!ready) {
      fare = null; show('#needPlaces', true); show('#fixedBox', false); show('#openBox', false); show('#offerBox', false); show('#extraBox', false);
      $$('#offerBox input').forEach(i => i.disabled = true);
      calc(); return;
    }
    if (isRide) {
      // Whole ride or a part of it on the way (price per km, the Pilot confirms), and picked seats.
      const q = await rideQuote(from, to);
      const msg = $('#rideMsg');
      if (q && q.ok) {
        fare = { fixed: true, unit: q.unit, list: q.list, km: q.part ? q.km : null, duration: '', total: q.seat_codes ? q.total : null, seats: q.seats };
        msg.textContent = q.part ? t('rd.partNote', 'You join this ride on the way (~{km} km). The Pilot confirms this price.').replace('{km}', q.km) : '';
        msg.className = 'field-msg ok' + (q.part ? '' : ' hidden');
      } else {
        fare = q && q.error ? null : { fixed: true, unit: +f.dataset.rideFare, duration: '' };
        msg.textContent = q && q.error ? q.error : ''; msg.className = 'field-msg bad' + (msg.textContent ? '' : ' hidden');
        if (!fare) { show('#fixedBox', false); show('#needPlaces', false); calc(); return; }
      }
    } else {
      await locate();
      fare = await fetchFare({
        type: mode, from, to, pkg: mode === 'tour' ? $('#pkg').value : '', airport: mode === 'airport' ? $('#airport').value : '',
        vehicle: radio('vehicle'), ret: mode === 'full' ? radio('ret') : '',
        plat: $('#addr_lat').value || $('#from_lat').value, plng: $('#addr_lng').value || $('#from_lng').value,
        dlat: $('#drop_address_lat')?.value || $('#to_lat').value, dlng: $('#drop_address_lng')?.value || $('#to_lng').value,
      });
    }
    routeKm = fare && fare.km ? +fare.km : null;
    const priced = !!(fare && (fare.fixed || fare.estimate));
    const offerable = true;   // passengers can name their own price for any trip; the normal price is shown as a reference
    show('#needPlaces', false); show('#fixedBox', priced); show('#openBox', !priced); show('#offerBox', offerable);
    $$('#offerBox input').forEach(i => i.disabled = !offerable);
    const per = mode === 'full' ? t('bf.perCab', 'for the cab') : mode === 'tour' ? t('bf.perPerson', 'per person') : t('bf.perSeat', 'per seat');
    if (priced) {
      priceInto($('#fixedFare'), fare.unit, fare.list, 1, !!fare.estimate);
      $('#fixedLabel').textContent = fare.estimate ? t('bf.estLabel', 'Estimated fare:') : t('bf.fixed', 'Fare:');
      $('#fixedPer').textContent = per + (fare.km ? ` · ~${fare.km} km` : '') + (fare.duration ? ' · ' + fare.duration : '');
      show('#estNote', !!fare.estimate);
    }
    const wn = $('#waitNote');
    if (wn) { wn.textContent = mode === 'full' && fare && fare.wait ? '⏳ ' + fare.wait : ''; show('#waitNote', !!wn.textContent); }
    $('#offerPer').textContent = '(' + per + ')';
    const ref = $('#offerRef');
    if (ref) { ref.innerHTML = priced ? t('bf.normalPrice', 'Normal price:') + ' <b>' + rupee(fare.unit) + '</b> ' + per + ' · ' + t('bf.totalPay', 'total payable') : ''; show('#offerRef', priced); }
    show('#offerField', offerable && offering());
    show('#extraBox', !isRide && !offering());
    calc();
  });

  async function rideQuote(from, to) {
    const p = { a: 'ride.quote', ride: f.dataset.rideId, from, to, seats: $('#seats').value || 1, seat_codes: $('#seat_codes')?.value || '' };
    try { return await (await fetch(`${BASE}api/app.php?` + new URLSearchParams(p))).json(); } catch { return null; }
  }
  function calc() {
    const units = mode === 'full' ? 1 : Math.max(1, +$('#seats').value || 1);
    const priced = fare && (fare.fixed || fare.estimate) && !offering();
    const offer = !priced && offering() ? +$('#offer').value || 0 : 0;
    const unit = priced ? fare.unit : (offer || null);
    const extra = offer ? 0 : Math.max(0, +$('#extra').value || 0);
    const bar = $('#barTotal');
    if (unit == null) {
      $('#sumFare').textContent = fare ? t('bk.quote', 'Price on request') : '—';
      $('#sumExtra').textContent = extra ? `${rupee(extra)} × ${units}` : '₹0'; $('#sumDisc').textContent = '₹0';
      $('#sumTotal').textContent = fare ? t('bv.priceSoon', 'We will call you with the price.') : '—';
      bar.textContent = fare ? t('bk.quote', 'Price on request') : '—';
      return;
    }
    const sub = (priced && fare.total != null ? fare.total : unit * units) + extra * units;   // picked seats can have different prices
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
    let adv = 0;
    if (f.dataset.advVal && radio('pay_choice') === 'advance') {
      const base = sub - disc, v = +f.dataset.advVal, mx = +f.dataset.advMax || 0;
      adv = f.dataset.advType === 'pct' ? Math.floor(base * Math.min(50, v) / 100) : v;
      if (mx) adv = Math.min(adv, mx);
      adv = Math.max(0, Math.min(adv, base));
    }
    $('#advRow')?.classList.toggle('hidden', !adv);
    if ($('#sumAdv')) $('#sumAdv').textContent = '−' + rupee(adv);
    const total = (priced && fare.estimate ? '~' : '') + rupee(sub - disc - adv);
    $('#sumTotal').textContent = total; bar.textContent = total;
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
  $$('input[name=vehicle], input[name=ret]', f).forEach(r => r.addEventListener('change', refresh));
  $$('input[name=pay_choice]', f).forEach(r => r.addEventListener('change', calc));
  ['#flight_date', '#flight_time'].forEach(s => $(s)?.addEventListener('change', suggestPickup));
  ['#date', '#time'].forEach(s => $(s).addEventListener('change', checkTimes));
  /* Email check: a 6-digit code is emailed; booking is allowed only after it is verified. */
  const ev = $('#emailCheck'), emIn = $('#email'), emMsg = $('#emailMsg');
  let emOkFor = ev?.classList.contains('is-ok') ? emIn.value.trim().toLowerCase() : '';
  const evSay = (t, ok) => { emMsg.textContent = t; emMsg.className = 'field-msg ' + (ok === true ? 'ok' : ok === false ? 'bad' : ''); };
  const evPost = async data => {
    const r = await fetch(`${BASE}api/email-code.php`, { method: 'POST', body: new URLSearchParams({ ...data, email: emIn.value.trim(), csrf: CSRF }) });
    return r.json();
  };
  emIn?.addEventListener('input', () => {
    const ok = emOkFor !== '' && emIn.value.trim().toLowerCase() === emOkFor;
    ev.classList.toggle('is-ok', ok);
    if (!ok) $('#emailCodeRow').classList.add('hidden');
  });
  $('#emailSend')?.addEventListener('click', async () => {
    if (!emIn.checkValidity() || !emIn.value.trim()) { evSay(t('ev.bad', 'Enter a valid email address first.'), false); emIn.focus(); return; }
    const b = $('#emailSend'); b.disabled = true;
    try {
      const d = await evPost({ action: 'send' });
      if (d.verified) { emOkFor = emIn.value.trim().toLowerCase(); ev.classList.add('is-ok'); evSay('', true); return; }
      evSay(d.msg + (d.dev ? ' ' + d.dev : ''), d.ok);
      if (d.ok) { $('#emailCodeRow').classList.remove('hidden'); $('#email_code').focus(); b.textContent = t('ev.again', 'Send again'); }
    } catch { evSay(t('ev.net', 'Network problem. Please try again.'), false); }
    setTimeout(() => { b.disabled = false; }, 20000);
  });
  let evBusy = '';
  const evVerify = async () => {
    const code = $('#email_code').value.replace(/\D/g, '');
    // Ignore a second check of the same code (auto-check on the 6th digit + Verify/Enter) and checks after success.
    if (ev.classList.contains('is-ok') || evBusy === code) return;
    if (code.length !== 6) { evSay(t('ev.six', 'Enter the 6-digit code from the email.'), false); return; }
    evBusy = code; evSay(t('ev.checking', 'Checking…'));
    try {
      const d = await evPost({ action: 'verify', code });
      if (ev.classList.contains('is-ok')) return;
      evSay(d.ok ? '' : d.msg, d.ok);
      if (d.ok) { emOkFor = emIn.value.trim().toLowerCase(); ev.classList.add('is-ok'); $('#emailCodeRow').classList.add('hidden'); }
    } catch { evSay(t('ev.net', 'Network problem. Please try again.'), false); }
    finally { evBusy = ''; }
  };
  $('#emailVerify')?.addEventListener('click', evVerify);
  $('#email_code')?.addEventListener('input', e => { if (e.target.value.replace(/\D/g, '').length === 6) evVerify(); });
  $('#email_code')?.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); evVerify(); } });

  f.addEventListener('submit', e => {
    if (ev && !ev.classList.contains('is-ok')) {
      e.preventDefault(); evSay(t('ev.need', 'Please verify your email first — tap “Send code”.'), false);
      ev.scrollIntoView({ block: 'center' }); return;
    }
    checkTimes();
    const w = $('#timeWarn');
    if (mode === 'airport' && w && !w.classList.contains('hidden') && (pickupAt() >= flightAt()) === (dir() === 'drop')) {
      e.preventDefault(); w.scrollIntoView({ block: 'center' });
    }
  });
  ['#from', '#to', '#town', '#tourFrom', '#rideFrom', '#rideTo'].forEach(s => $(s)?.addEventListener('input', refresh));
  $$('#seatMap input[type=checkbox]').forEach(c => c.addEventListener('change', () => {
    const codes = $$('#seatMap input:checked').map(x => x.value);
    $('#seat_codes').value = codes.join(','); $('#seats').value = Math.max(1, codes.length); refresh();
  }));
  if (isRide) document.addEventListener('stepper', refresh);
  ['#airport', '#pkg'].forEach(s => $(s)?.addEventListener('change', refresh));
  document.addEventListener('pinchange', refresh);
  $('#offerToggle')?.addEventListener('change', refresh);
  ['#seats', '#extra', '#offer'].forEach(s => $(s)?.addEventListener('input', calc));
  $$('.chips button', f).forEach(b => b.addEventListener('click', () => {
    $('#extra').value = b.dataset.val; $$('.chips button', f).forEach(x => x.classList.toggle('active', x === b)); calc();
  }));
  $('#applyCoupon').addEventListener('click', applyCoupon);
  document.addEventListener('langchange', refresh);
  document.addEventListener('stepper', calc);
  if (isRide) { show('#needPlaces', false); refresh(); } else setMode();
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
  // Pilot ride share: phone share sheet (Instagram, WhatsApp status, Facebook…) or copy as a fallback.
  $$('[data-share-text]').forEach(el => el.addEventListener('click', async () => {
    const text = el.dataset.shareText;
    if (navigator.share) { try { await navigator.share({ title: 'UniGo ride', text }); } catch {} return; }
    navigator.clipboard?.writeText(text);
    alert('Text and booking link copied. Paste it in your Instagram, WhatsApp status or Facebook post.');
  }));
  $$('form[data-confirm]').forEach(f => f.addEventListener('submit', e => { if (!confirm(f.dataset.confirm)) e.preventDefault(); }));
  $$('[data-autosubmit]').forEach(el => el.addEventListener('change', () => el.form.submit()));
}

document.addEventListener('DOMContentLoaded', () => {
  initHeader(); initTheme(); initPlaces(); initSteppers(); initQuick(); initBook(); initRazorpay(); initMisc();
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

/* Pop-up cards: messages after an action and live updates (new request, Pilot accepted, cancelled…) show for a few seconds. */
(() => {
  const wrap = () => document.querySelector('.toasts') || document.body.appendChild(Object.assign(document.createElement('div'), { className: 'toasts' }));
  const arm = el => {
    el.querySelector('.toast-x')?.addEventListener('click', () => el.remove());
    setTimeout(() => { el.classList.add('out'); setTimeout(() => el.remove(), 400); }, 6000);
  };
  const w0 = document.querySelector('.toasts'); if (w0) document.body.appendChild(w0);   // keep it on top of everything
  document.querySelectorAll('.toast').forEach(arm);
  window.unigoToast = (icon, title, text) => {
    const t = document.createElement('div'); t.className = 'toast toast-ok'; t.setAttribute('role', 'status');
    t.innerHTML = '<i></i><div><b></b><span></span></div><button type="button" class="toast-x" aria-label="Close">×</button>';
    t.querySelector('i').textContent = icon; t.querySelector('b').textContent = title; t.querySelector('span').textContent = text;
    wrap().appendChild(t); arm(t);
  };
  const live = document.getElementById('liveEvents'); if (!live) return;
  const icons = { cancel: '❌', price: '💬', accept: '🤝', booking: '🎫' };
  const T = (k, d) => (window.t ? t(k, d) : d);
  let last = 0;
  async function poll() {
    if (document.hidden) return;
    try {
      const r = await fetch(live.dataset.url + '?since=' + last, { credentials: 'same-origin' }).then(r => r.json());
      if (!r.ok) return;
      (r.events || []).slice(0, 3).reverse().forEach(e => window.unigoToast(icons[e.kind] || '🔔', T('ev.' + e.title, e.title), e.text));
      last = r.last;
    } catch {}
  }
  poll(); setInterval(poll, 25000);
  document.addEventListener('visibilitychange', () => { if (!document.hidden) poll(); });
})();
