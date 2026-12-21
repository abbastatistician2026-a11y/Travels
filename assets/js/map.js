/*
 * UniGo maps — free: Leaflet + OpenStreetMap tiles, OpenStreetMap Nominatim for address search.
 *  - UGMap.pick(target)   : modal to choose a pickup/drop point (tap map, drag pin, search, or "my location")
 *  - UGMap.show(el, pts)  : small read-only map with markers
 *  - UGMap.track(el, url) : map that refreshes a Pilot's live position every 20 s
 * Usage policy: OSM tiles/Nominatim are free for light use (max ~1 search per second, attribution shown).
 */
(() => {
  if (!window.L) return;
  const TILE = 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png';
  const ATTR = '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a>';
  const HOME = [11.3992, 79.6930];   // Chidambaram area
  const NOMI = 'https://nominatim.openstreetmap.org/';
  const $ = s => document.querySelector(s);
  const dot = color => L.divIcon({ className: 'ug-pin', html: `<span style="background:${color}"></span>`, iconSize: [22, 22], iconAnchor: [11, 11] });
  const PIN = { pickup: dot('#16A34A'), drop: dot('#DC2626'), pilot: L.divIcon({ className: 'ug-car', html: '🚖', iconSize: [30, 30], iconAnchor: [15, 15] }) };
  const base = el => { const m = L.map(el, { scrollWheelZoom: false }); L.tileLayer(TILE, { maxZoom: 19, attribution: ATTR }).addTo(m); return m; };

  /* ---------- Picker ---------- */
  let pm = null, marker = null, target = null;
  const ids = t => t === 'address' ? ['addr_lat', 'addr_lng'] : [t + '_lat', t + '_lng'];
  function setMarker(latlng) {
    if (!marker) { marker = L.marker(latlng, { draggable: true }).addTo(pm); marker.on('dragend', () => note()); }
    else marker.setLatLng(latlng);
    note();
  }
  function note() { $('#mapStatus').textContent = marker ? '📍 ' + marker.getLatLng().lat.toFixed(5) + ', ' + marker.getLatLng().lng.toFixed(5) : ''; }
  async function search() {
    const q = $('#mapSearch').value.trim();
    if (!q) return;
    $('#mapStatus').textContent = '…';
    try {
      const r = await fetch(`${NOMI}search?format=json&limit=1&countrycodes=in&q=${encodeURIComponent(q)}`, { headers: { 'Accept-Language': 'en' } });
      const d = await r.json();
      if (!d.length) { $('#mapStatus').textContent = $('#mapModal').dataset.notFound; return; }
      const ll = [+d[0].lat, +d[0].lon]; pm.setView(ll, 16); setMarker(ll);
    } catch { $('#mapStatus').textContent = $('#mapModal').dataset.notFound; }
  }
  function myLocation() {
    if (!navigator.geolocation) return;
    $('#mapStatus').textContent = '…';
    navigator.geolocation.getCurrentPosition(p => { const ll = [p.coords.latitude, p.coords.longitude]; pm.setView(ll, 17); setMarker(ll); },
      () => { $('#mapStatus').textContent = $('#mapModal').dataset.noGps; }, { enableHighAccuracy: true, timeout: 10000 });
  }
  async function confirm() {
    if (!marker) { $('#mapStatus').textContent = $('#mapModal').dataset.tapFirst; return; }
    const ll = marker.getLatLng(), [la, ln] = ids(target);
    document.getElementById(la).value = ll.lat.toFixed(7);
    document.getElementById(ln).value = ll.lng.toFixed(7);
    document.getElementById(target + '_pin')?.classList.remove('hidden');
    document.dispatchEvent(new CustomEvent('pinchange', { detail: target }));
    const input = document.getElementById(target);
    close();
    if (input) {   // the pin gives the street address automatically; the landmark is typed separately
      const before = input.value;
      input.placeholder = '…';
      try {
        const base = (document.querySelector('meta[name=base]')?.content || location.origin + '/').replace(/\/?$/, '/');
        const d = await (await fetch(`${base}api/app.php?a=geo.reverse&lat=${ll.lat}&lng=${ll.lng}`)).json();
        if (d.ok && d.address && input.value === before) { input.value = d.address; input.dispatchEvent(new Event('change')); }
      } catch { /* keep what is there: user can type */ }
      if (target === 'address') document.getElementById('landmark')?.focus();
    }
  }
  function close() { $('#mapModal').classList.add('hidden'); document.body.style.overflow = ''; }
  function pick(t) {
    target = t;
    const modal = $('#mapModal'); modal.classList.remove('hidden'); document.body.style.overflow = 'hidden';
    if (!pm) {
      pm = base('mapCanvas'); pm.scrollWheelZoom.enable();
      pm.on('click', e => setMarker(e.latlng));
      $('#mapSearchBtn').addEventListener('click', search);
      $('#mapSearch').addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); search(); } });
      $('#mapGps').addEventListener('click', myLocation);
      $('#mapOk').addEventListener('click', confirm);
      document.querySelectorAll('[data-map-close]').forEach(b => b.addEventListener('click', close));
    }
    const [la, ln] = ids(t), lat = +document.getElementById(la)?.value, lng = +document.getElementById(ln)?.value;
    if (marker) { pm.removeLayer(marker); marker = null; }
    if (lat && lng) { pm.setView([lat, lng], 16); setMarker([lat, lng]); } else pm.setView(HOME, 11);
    $('#mapSearch').value = document.getElementById(t)?.value || '';
    note();
    setTimeout(() => pm.invalidateSize(), 60);
  }

  /* ---------- Read-only maps ---------- */
  function show(el, pts) {
    const m = base(el), b = [];
    pts.filter(p => p.lat && p.lng).forEach(p => { L.marker([p.lat, p.lng], { icon: PIN[p.kind] || PIN.pickup }).addTo(m).bindPopup(p.label || ''); b.push([p.lat, p.lng]); });
    if (b.length > 1) m.fitBounds(b, { padding: [30, 30] }); else m.setView(b[0] || HOME, b.length ? 15 : 10);
    return m;
  }
  function track(el, url, pts) {
    const m = show(el, pts || []); let car = null;
    const info = el.parentElement.querySelector('.track-info');
    async function tick() {
      try {
        const d = await (await fetch(url, { cache: 'no-store' })).json();
        if (d.lat && d.lng) {
          if (!car) { car = L.marker([d.lat, d.lng], { icon: PIN.pilot }).addTo(m); m.setView([d.lat, d.lng], 14); } else car.setLatLng([d.lat, d.lng]);
          if (info) info.textContent = info.dataset.live.replace('{t}', d.ago);
        } else if (info) info.textContent = info.dataset.waiting;
      } catch { /* try again next time */ }
    }
    tick(); setInterval(tick, 20000);
  }

  window.UGMap = { pick, show, track };
  document.addEventListener('click', e => { const b = e.target.closest('.map-btn'); if (b) { e.preventDefault(); pick(b.dataset.map); } });
  document.querySelectorAll('[data-map-points]').forEach(el => {
    const pts = JSON.parse(el.dataset.mapPoints || '[]');
    if (el.dataset.trackUrl) track(el, el.dataset.trackUrl, pts); else show(el, pts);
  });
})();
