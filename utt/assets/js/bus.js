/* Bus / train / flight request page: swap, quick dates, seat stepper, passenger rows, popular routes. */
(() => {
  const $ = s => document.querySelector(s), $$ = s => [...document.querySelectorAll(s)];
  const form = $('#busForm'), max = +form.dataset.max, minAge = +form.dataset.minage;
  const from = $('#from'), to = $('#to'), date = $('#date');
  if (!from) return;
  const iso = d => { const x = new Date(); x.setDate(x.getDate() + d); return x.toLocaleDateString('en-CA'); };
  const buzz = () => navigator.vibrate && navigator.vibrate(8);

  const swap = (a, b) => { [a.value, b.value] = [b.value, a.value]; [a.dataset.at, b.dataset.at] = [b.dataset.at || '', a.dataset.at || '']; };
  $('#swap').onclick = () => { swap(from, to); if ($('#boarding')) swap($('#boarding'), $('#dropping')); buzz(); };

  const quick = $$('.quick [data-d]');
  const mark = () => quick.forEach(b => b.classList.toggle('on', iso(+b.dataset.d) === date.value));
  quick.forEach(b => b.onclick = () => { date.value = iso(+b.dataset.d); mark(); buzz(); });
  date.addEventListener('change', mark); mark();

  const retBox = $('#retBox'), ret = $('#return_date');
  $('#retBtn').onclick = e => {
    const show = retBox.style.display === 'none';
    retBox.style.display = show ? '' : 'none';
    e.target.textContent = show ? '− Return' : '+ Return trip';
    if (!show) ret.value = ''; else { ret.min = date.value; ret.focus(); }
  };

  const seats = $('#seats'), out = $('#seatOut');
  const setSeats = n => {
    n = Math.max(1, Math.min(max, n)); seats.value = n; out.textContent = n;
    $$('.pax').forEach(r => {
      const on = +r.dataset.i < n;
      r.hidden = !on; r.querySelectorAll('input,select').forEach(i => i.disabled = !on);
      if (on && r.hidden === false) r.classList.add('fadein');
    });
  };
  $('#minus').onclick = () => { setSeats(+seats.value - 1); buzz(); };
  $('#plus').onclick = () => { setSeats(+seats.value + 1); buzz(); };

  $$('.popular [data-from]').forEach(b => b.onclick = () => {
    from.value = b.dataset.from; to.value = b.dataset.to; from.dataset.at = to.dataset.at = ''; buzz();
    date.scrollIntoView({ behavior: 'smooth', block: 'center' });
  });

  // Simple checks before sending, so the customer doesn't lose a page load.
  $('#busForm').addEventListener('submit', e => {
    let msg = '';
    if (from.value.trim().length < 2 || to.value.trim().length < 2) msg = 'Please enter From and To.';
    else if (from.value.trim().toLowerCase() === to.value.trim().toLowerCase()) msg = 'From and To cannot be the same.';
    else if (!date.value) msg = 'Please choose the travel date.';
    else {
      $$('.pax:not([hidden])').forEach((r, i) => {
        const [n, a, g] = r.querySelectorAll('input,select');
        if (!msg && (n.value.trim().length < 2 || a.value === '' || +a.value < minAge || !g.value)) msg = `Please fill name, age and gender for passenger ${i + 1}.`;
      });
    }
    const quota = document.querySelector('#busForm [name=quota]:checked');
    if (!msg && quota && /tatkal/.test(quota.value) && +seats.value > 4) msg = 'Tatkal tickets allow only 4 passengers.';
    const raw = document.querySelector('#busForm [name=phone]').value.trim(), ph = raw.replace(/\D/g, '');
    const okPhone = /^\+(?!91)|^00(?!91)/.test(raw) ? ph.length >= 9 : /^[6-9]\d{9}$/.test(ph.slice(-10));
    if (!msg && document.querySelector('#busForm [name=name]').value.trim().length < 2) msg = 'Please enter your name.';
    if (!msg && !okPhone) msg = 'Please enter a valid mobile number (outside India: with + and country code).';
    if (msg) { e.preventDefault(); alert(msg); return; }
    const go = $('#go'); go.disabled = true; go.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Sending…';
  });
})();
