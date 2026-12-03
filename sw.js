/* UniGo service worker: makes the site installable and fast. Caches only static files (CSS/JS/images).
   Pages, bookings, admin and API calls always come fresh from the server (never cached). */
const CACHE = 'unigo-static-v1';
const OFFLINE = `<!doctype html><meta name=viewport content="width=device-width,initial-scale=1"><body style="font-family:sans-serif;background:#14213D;color:#fff;text-align:center;padding:60px 20px"><h2 style="color:#F6D47A">UniGo</h2><p>You are offline. Please check your internet and try again.</p><button onclick="location.reload()" style="padding:12px 22px;border-radius:99px;border:0;background:#D4A23A;font-weight:bold">Try again</button>`;
self.addEventListener('install', e => self.skipWaiting());
self.addEventListener('activate', e => e.waitUntil(caches.keys().then(ks => Promise.all(ks.filter(k => k !== CACHE).map(k => caches.delete(k)))).then(() => self.clients.claim())));
self.addEventListener('fetch', e => {
  const r = e.request, u = new URL(r.url);
  if (r.method !== 'GET' || u.origin !== location.origin) return;
  if (/\/(admin|api|pilot)\//.test(u.pathname)) return;
  if (/\.(css|js|png|webp|jpg|svg|woff2?)$/.test(u.pathname)) {
    e.respondWith(caches.open(CACHE).then(async c => {
      const hit = await c.match(r);
      const net = fetch(r).then(res => { if (res.ok) c.put(r, res.clone()); return res; }).catch(() => hit);
      return hit || net;
    }));
    return;
  }
  if (r.mode === 'navigate') e.respondWith(fetch(r).catch(() => new Response(OFFLINE, { headers: { 'Content-Type': 'text/html; charset=utf-8' } })));
});
