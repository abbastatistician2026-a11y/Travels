/* Place suggestions. Any <input data-place="bus|area|rail|air"> gets them; data-near="id" prefers places close to that box.
   Free typing always stays allowed. */
(() => {
  const url = window.PLACES_URL;
  if (!url) return;
  const css = document.createElement('link');
  css.rel = 'stylesheet'; css.href = new URL('assets/css/places.css', url).href;
  document.head.append(css);
  const ICON = { c: 'fa-city', p: 'fa-location-dot', r: 'fa-train', a: 'fa-plane' };
  const cache = new Map();
  let box = null, input = null, items = [], cur = -1, timer = 0, turn = 0, stale = false;

  const close = () => { turn++; clearTimeout(timer); if (box) box.remove(); if (input) input.setAttribute('aria-expanded', 'false'); box = null; input = null; items = []; cur = -1; };
  const spot = () => {
    if (!box) return;
    const f = (input.closest('.f, .rounded-2xl') || input).getBoundingClientRect(), w = Math.min(Math.max(f.width, 300), innerWidth - 16);
    box.style.width = w + 'px';
    box.style.left = Math.max(8, Math.min(f.left, innerWidth - w - 8)) + scrollX + 'px';
    box.style.top = f.bottom + scrollY + 6 + 'px';
  };
  const mark = n => {
    if (!items.length) return;
    cur = (n + items.length) % items.length;
    [...box.children].forEach((li, i) => { li.classList.toggle('on', i === cur); li.setAttribute('aria-selected', i === cur); if (i === cur) li.scrollIntoView({ block: 'nearest' }); });
    input.setAttribute('aria-activedescendant', 'pl-' + cur);
  };
  const pick = i => {
    const p = items[i], el = input;
    if (!p) return;
    el.value = p.v; el.dataset.at = p.at; el.dataset.picked = p.v;
    if (navigator.vibrate) navigator.vibrate(8);
    close();
    el.dispatchEvent(new Event('change', { bubbles: true }));
  };
  const show = (el, d) => {
    if (box) box.remove();
    input = el; items = d.items || []; cur = -1; stale = false;
    box = document.createElement('ul');
    box.className = 'pl-list'; box.id = 'pl-list'; box.setAttribute('role', 'listbox');
    items.forEach((p, i) => {
      const li = document.createElement('li');
      li.id = 'pl-' + i; li.setAttribute('role', 'option');
      const ic = document.createElement('i'); ic.className = 'fa-solid ' + (ICON[p.k] || ICON.c);
      const tx = document.createElement('span'); tx.className = 'tx';
      const b = document.createElement('b'); b.textContent = p.n;
      const s = document.createElement('small'); s.textContent = p.s;
      tx.append(b, s); li.append(ic, tx);
      if (p.c) { const em = document.createElement('em'); em.textContent = p.c; li.append(em); }
      li.addEventListener('pointerdown', e => e.preventDefault());   // keep the keyboard focus in the box
      li.addEventListener('click', () => pick(i));
      box.append(li);
    });
    if (!items.length) {
      const li = document.createElement('li');
      li.className = 'note';
      li.textContent = /[^\x00-\x7F]/.test(el.value) ? 'Please type in English or enter the PIN code. / ஆங்கிலத்தில் டைப் செய்யுங்கள்.'
        : 'Not in the list? No problem — we will find it. / லிஸ்டில் இல்லையா? பரவாயில்லை, நாங்க பார்த்துக்கிறோம்.';
      box.append(li);
    }
    document.body.append(box);
    el.setAttribute('aria-expanded', 'true');
    spot();
  };
  const ask = async el => {
    const mine = ++turn, near = el.dataset.near ? document.getElementById(el.dataset.near)?.dataset.at || '' : '';
    const q = el.value.trim();
    if (q.length === 1) return;
    const u = url + '?' + new URLSearchParams({ for: el.dataset.place, q, near });
    try {
      let d = cache.get(u);
      if (!d) { d = await (await fetch(u)).json(); if (!d.loading && !d.busy) cache.set(u, d); }
      if (mine !== turn || document.activeElement !== el) return;
      if (d.busy || (d.loading && !d.items.length)) return;
      show(el, d);
    } catch { /* no suggestions: typing still works */ }
  };
  document.querySelectorAll('input[data-place]').forEach(el => {
    el.setAttribute('role', 'combobox'); el.setAttribute('aria-autocomplete', 'list'); el.setAttribute('aria-controls', 'pl-list'); el.setAttribute('aria-expanded', 'false');
    el.autocomplete = 'off';
    el.addEventListener('input', () => { el.dataset.at = ''; turn++; stale = true; clearTimeout(timer); timer = setTimeout(() => ask(el), 160); });
    el.addEventListener('focus', () => { if (el.value) el.select(); if (!el.value) ask(el); });
    el.addEventListener('blur', () => setTimeout(() => { if (input === el && document.activeElement !== el) close(); else if (document.activeElement !== el) turn++; }, 150));
    el.addEventListener('keydown', e => {
      if (!box || input !== el) return;
      if (stale && /^(Arrow(Up|Down)|Enter)$/.test(e.key)) { e.preventDefault(); return; }   // list still belongs to the older text
      if (e.key === 'ArrowDown') { e.preventDefault(); mark(cur + 1); }
      else if (e.key === 'ArrowUp') { e.preventDefault(); mark(cur < 0 ? -1 : cur - 1); }
      else if (e.key === 'Enter' && items.length) { e.preventDefault(); pick(cur < 0 ? 0 : cur); }
      else if (e.key === 'Escape') close();
    });
  });
  addEventListener('resize', spot);
})();
