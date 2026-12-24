/* Unicorn Travel & Tourism — page behaviour (theme, reel, booking desk, enquiries). */
const $id = id => document.getElementById(id);
const CSRF = document.querySelector('meta[name=csrf]').content;

document.addEventListener('DOMContentLoaded', () => {
  const tomorrow = new Date(Date.now() + 864e5).toISOString().split('T')[0];
  ['flightDate', 'trainDate', 'busDate'].forEach(id => { const el = $id(id); if (el) { el.value = tomorrow; el.min = new Date().toISOString().split('T')[0]; } });
  syncThemeIcons();
  initReelControls();
  $id('mobileMenuToggle').addEventListener('click', toggleMobileDrawer);
  document.querySelectorAll('input[name=trip]').forEach(r => r.addEventListener('change', () => {
    const rt = document.querySelector('input[name=trip]:checked').value === 'Round trip';
    $id('returnWrap').classList.toggle('hidden', !rt); $id('returnWrap').classList.toggle('inline-flex', rt);
  }));
});

/* Theme */
function toggleTheme() {
  const dark = document.documentElement.classList.toggle('dark');
  localStorage.setItem('theme', dark ? 'dark' : 'light');
  syncThemeIcons();
}
function syncThemeIcons() {
  const dark = document.documentElement.classList.contains('dark');
  $id('themeSunIcon').classList.toggle('hidden', !dark);
  $id('themeMoonIcon').classList.toggle('hidden', dark);
}
function toggleMobileDrawer() { $id('mobileDrawer').classList.toggle('hidden'); }

/* Reel video */
const reel = $id('reelsPlayer');
function initReelControls() {
  if (!reel) return;
  reel.addEventListener('timeupdate', () => {
    if (!reel.duration) return;
    $id('reelsProgressBar').style.width = (reel.currentTime / reel.duration * 100) + '%';
    $id('reelsTimeDisplay').textContent = `${fmt(reel.currentTime)} / ${fmt(reel.duration)}`;
  });
}
const fmt = s => `${String(Math.floor(s / 60)).padStart(2, '0')}:${String(Math.floor(s % 60)).padStart(2, '0')}`;
function toggleReelPlay() {
  if (reel.paused || reel.ended) {
    reel.play(); $id('reelsPlayOverlay').classList.add('hidden');
    $id('ctrlPlayText').textContent = 'Pause'; $id('ctrlPlayIcon').className = 'fa-solid fa-pause';
  } else {
    reel.pause(); $id('reelsPlayOverlay').classList.remove('hidden');
    $id('ctrlPlayText').textContent = 'Play'; $id('ctrlPlayIcon').className = 'fa-solid fa-play';
  }
}
function toggleReelMute() {
  reel.muted = !reel.muted;
  $id('ctrlVolumeText').textContent = reel.muted ? 'Muted' : 'Sound';
  $id('ctrlVolumeIcon').className = reel.muted ? 'fa-solid fa-volume-xmark' : 'fa-solid fa-volume-high';
}
function seekReelVideo(e) {
  const r = e.currentTarget.getBoundingClientRect();
  if (reel.duration) reel.currentTime = (e.clientX - r.left) / r.width * reel.duration;
}
function toggleReelFullscreen() { (reel.requestFullscreen || reel.webkitRequestFullscreen || (() => {})).call(reel); }

/* Booking desk tabs */
let activeTab = 'flight';
const TAB_LABEL = { flight: 'Get Flight Fares · கட்டணம் கேள்', hotel: 'Request Hotel Rates · ரேட் கேள்', cab: 'Request a Cab · கார் கேள்', packages: 'Get Holiday Quote · விலை கேள்', visa: 'Consult Visa & Passport Desk · விசா உதவி', train: 'Request Train Tickets · ரயில் டிக்கெட்', bus: 'Find Buses · பஸ் தேடு', umrah: 'Get Hajj / Umrah Quote · விலை கேள்' };
function switchSearchTab(tab) {
  activeTab = tab;
  document.querySelectorAll('.tab-panel').forEach(p => p.classList.add('hidden'));
  document.querySelectorAll('.booking-tab').forEach(b => { b.classList.remove('bg-brand-royal', 'text-white', 'shadow-md'); b.classList.add('text-slate-600', 'dark:text-slate-300'); });
  $id('tab-panel-' + tab)?.classList.remove('hidden');
  const btn = $id('tab-btn-' + tab);
  if (btn) { btn.classList.remove('text-slate-600', 'dark:text-slate-300'); btn.classList.add('bg-brand-royal', 'text-white', 'shadow-md'); }
  $id('searchBtnLabel').textContent = TAB_LABEL[tab];
}

/* Package filter */
function filterPackages(cat, btn) {
  document.querySelectorAll('.pkg-pill').forEach(b => {
    b.classList.remove('bg-brand-royal', 'text-white', 'shadow-sm');
    b.classList.add('bg-white', 'dark:bg-brand-navy', 'text-slate-700', 'dark:text-slate-300');
  });
  btn.classList.remove('bg-white', 'dark:bg-brand-navy', 'text-slate-700', 'dark:text-slate-300');
  btn.classList.add('bg-brand-royal', 'text-white', 'shadow-sm');
  document.querySelectorAll('.tour-card').forEach(c => c.classList.toggle('hidden', cat !== 'all' && !c.classList.contains('cat-' + cat)));
}

/* Currency display (approximate conversion for guidance only) */
const rates = { INR: { s: '₹', r: 1 }, OMR: { s: 'OMR ', r: 0.0046 }, AED: { s: 'AED ', r: 0.044 }, SAR: { s: 'SAR ', r: 0.045 }, USD: { s: '$', r: 0.012 } };
function switchCurrency(code) {
  const c = rates[code] || rates.INR;
  document.querySelectorAll('[data-base-price]').forEach(el => {
    const v = Math.round(parseFloat(el.dataset.basePrice) * c.r);
    el.textContent = c.s + v.toLocaleString(code === 'INR' ? 'en-IN' : 'en-US') + (code === 'INR' ? '' : ' approx.');
  });
}

/* Enquiry modal */
function openCallbackModal(title, service, details, date) {
  $id('modalSelectedService').value = title || 'Travel consultation';
  $id('modalService').value = service || 'callback';
  $id('modalDetails').value = JSON.stringify(details || {});
  $id('modalDate').value = date || '';
  const sum = $id('modalSummary');
  const entries = Object.entries(details || {});
  sum.classList.toggle('hidden', !entries.length);
  sum.innerHTML = '';
  entries.forEach(([k, v]) => { const d = document.createElement('div'); d.textContent = `${k}: ${v}`; sum.appendChild(d); });
  $id('modalFormWrap').classList.remove('hidden'); $id('modalDone').classList.add('hidden'); $id('modalError').classList.add('hidden');
  $id('callbackModal').classList.remove('hidden');
}
function closeCallbackModal() { $id('callbackModal').classList.add('hidden'); }

/* Booking desk → collect the active tab's fields → enquiry modal */
function handleSearchSubmit(e) {
  e.preventDefault();
  const panel = $id('tab-panel-' + activeTab);
  const details = {}; let date = '';
  panel.querySelectorAll('[data-label]').forEach(el => {
    if (el.closest('.hidden') && el.closest('.hidden') !== panel) return;
    if (el.value) details[el.dataset.label] = el.value;
    if (el.type === 'date' && !date && el.value) date = el.value;
  });
  const today = new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 10);
  const past = [...panel.querySelectorAll('input[type=date]')].find(el => el.value && el.value < today && !(el.closest('.hidden') && el.closest('.hidden') !== panel));
  if (past) { alert('Please choose a date from today onwards — we cannot book for a past date.'); past.focus(); return; }
  const dep = details['Departure'] || details['Travel date'] || date;
  if (details['Return date'] && dep && details['Return date'] < dep) { alert('The return date must be on or after the travel date.'); return; }
  if (activeTab === 'flight') {
    details['Trip'] = document.querySelector('input[name=trip]:checked').value;
    if (details['Trip'] === 'One way') delete details['Return date'];
  }
  const f = details.From, t = details.To;
  const titles = {
    flight: `Flight: ${f || '?'} → ${t || '?'}`, packages: `Holiday: ${details.Destination}`, visa: `Visa: ${details.Country}`,
    train: `Train: ${f || '?'} → ${t || '?'}`, bus: `Bus: ${f || '?'} → ${t || '?'}`, umrah: `Hajj / Umrah: ${details.Package}`,
    hotel: `Hotel: ${details['City / hotel'] || '?'}`, cab: `Cab: ${f || '?'} → ${t || '?'} (${details.Cab})`,
  };
  if (details.Assistance && details.Assistance.startsWith('Passport')) titles.visa = `Passport: ${details.Assistance.replace('Passport — ', '')}`;
  if (activeTab === 'hotel' && !details['City / hotel']) { alert('Please enter the city or hotel.'); return; }
  if (['flight', 'train', 'bus', 'cab'].includes(activeTab) && (!f || !t)) { alert('Please enter where you are travelling from and to.'); return; }
  if (UTT.tripUrl[activeTab]) {   // full bus / train / flight page: journey carried over
    const has = (k, list) => (list.find(([re]) => re.test(details[k] || '')) || [])[1] || '';
    const q = { from: f, to: t, date: date || '', return_date: details['Return date'] || '' };
    if (activeTab === 'bus') q.bus_type = has('Coach', [[/Multi-Axle/, 'volvo'], [/^AC Sleeper/, 'ac_sleeper'], [/^Non-AC/, 'nonac_sleeper']]);
    if (activeTab === 'train') { q.bus_type = has('Class', [[/Chair/, 'CC'], [/3-Tier/, '3A'], [/Sleeper Class/, 'SL']]); q.quota = has('Class', [[/Tatkal/, 'tatkal']]); }
    if (activeTab === 'flight') { q.seats = has('Passengers', [[/^2 Adults/, '2'], [/^Family/, '3']]); q.bus_type = has('Passengers', [[/Business/, 'business']]); }
    Object.keys(q).forEach(k => q[k] || delete q[k]);
    location.href = UTT.tripUrl[activeTab] + '?' + new URLSearchParams(q);
    return;
  }
  const svc = activeTab === 'visa' && details.Assistance?.startsWith('Passport') ? 'passport' : activeTab;
  openCallbackModal(titles[activeTab], svc, details, date);
}

async function postEnquiry(form) {
  const res = await fetch(UTT.enquireUrl, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' } });
  return res.json();
}
function waLink(text) { return `https://wa.me/${UTT.wa}?text=${encodeURIComponent(text)}`; }
function doneHtml(d) {
  const wrap = document.createElement('div');
  wrap.innerHTML = `<div class="w-14 h-14 rounded-full bg-emerald-500 text-white flex items-center justify-center mx-auto"><i class="fa-solid fa-check text-2xl"></i></div>
    <h3 class="text-2xl font-display font-black text-brand-navy dark:text-white">Enquiry sent!</h3>
    <p class="text-sm text-slate-600 dark:text-slate-300">Your reference is <strong class="ref"></strong>. Our team will call or WhatsApp you shortly.</p>
    <a class="wa inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-600 text-white text-xs font-black uppercase" target="_blank" rel="noopener"><i class="fa-brands fa-whatsapp"></i> Chat with us now</a>`;
  wrap.querySelector('.ref').textContent = d.ref;
  wrap.querySelector('.wa').href = waLink(`Hello Unicorn Travel & Tourism! My enquiry reference is ${d.ref}.`);
  if (d.unigo) {
    const u = document.createElement('a');
    u.href = d.unigo; u.target = '_blank'; u.rel = 'noopener';
    u.className = 'unigo-ad block mt-3 rounded-2xl p-4 text-left text-white';
    u.innerHTML = '<span class="text-[11px] font-black uppercase tracking-wider text-brand-amber">🚖 UniGo</span><strong class="block">Need a taxi to the airport?</strong><span class="text-xs text-slate-300">Book your UniGo drop with this reference for your coupon →</span>';
    wrap.appendChild(u);
  }
  return wrap;
}

async function handleModalSubmit(e) {
  e.preventDefault();
  const btn = $id('modalSubmit'), err = $id('modalError');
  btn.disabled = true; err.classList.add('hidden');
  try {
    const d = await postEnquiry(e.target);
    if (!d.ok) throw new Error(d.msg);
    $id('modalFormWrap').classList.add('hidden');
    const done = $id('modalDone'); done.innerHTML = ''; done.appendChild(doneHtml(d)); done.classList.remove('hidden');
    e.target.reset();
  } catch (ex) {
    err.textContent = (ex.message && ex.message !== 'Failed to fetch') ? ex.message : 'Could not send right now — please WhatsApp us instead.';
    err.classList.remove('hidden');
  } finally { btn.disabled = false; }
}

async function handleCallbackSubmit(e) {
  e.preventDefault();
  const btn = $id('cbSubmitBtn'), ok = $id('formSuccessAlert'), bad = $id('formErrorAlert');
  btn.disabled = true; $id('cbBtnText').textContent = 'Sending…'; ok.classList.add('hidden'); bad.classList.add('hidden');
  try {
    const d = await postEnquiry(e.target);
    if (!d.ok) throw new Error(d.msg);
    ok.innerHTML = ''; ok.appendChild(doneHtml(d)); ok.classList.remove('hidden');
    e.target.reset();
  } catch (ex) {
    bad.textContent = (ex.message && ex.message !== 'Failed to fetch') ? ex.message : 'Could not send right now. Please WhatsApp us — we reply quickly.';
    bad.classList.remove('hidden');
  } finally { btn.disabled = false; $id('cbBtnText').textContent = 'Submit Callback Request'; }
}
