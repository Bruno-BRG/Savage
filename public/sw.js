/* Savage Solo — Service Worker (PWA)
   Static assets: stale-while-revalidate.
   Navigations & API: network-first (always fresh Laravel state + CSRF). */
const CACHE = 'savage-solo-v1';
const PRECACHE = [
  '/manifest.webmanifest',
  '/vendor/alpine.min.js',
  '/icons/icon-192.png',
  '/icons/icon-512.png',
  '/icons/apple-touch-icon.png',
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE).then((cache) => cache.addAll(PRECACHE)).then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keys) =>
      Promise.all(keys.filter((k) => k !== CACHE).map((k) => caches.delete(k)))
    ).then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', (event) => {
  const req = event.request;
  if (req.method !== 'GET') return;

  const url = new URL(req.url);
  if (url.origin !== self.location.origin) return;

  // Static assets: cache with background refresh
  if (url.pathname.startsWith('/css/') || url.pathname.startsWith('/js/') || url.pathname.startsWith('/vendor/') || url.pathname.startsWith('/icons/')) {
    event.respondWith(
      caches.open(CACHE).then((cache) =>
        cache.match(req).then((cached) => {
          const network = fetch(req).then((res) => {
            if (res.ok) cache.put(req, res.clone());
            return res;
          }).catch(() => cached);
          return cached || network;
        })
      )
    );
    return;
  }

  // Page navigations: network-first with friendly offline fallback
  if (req.mode === 'navigate') {
    event.respondWith(
      fetch(req).catch(() =>
        new Response(
          '<!DOCTYPE html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Savage Solo — Offline</title><style>body{margin:0;min-height:100vh;display:grid;place-items:center;background:#2d3340;color:#eef1f6;font-family:Inter,system-ui,sans-serif;padding:24px;text-align:center}button{margin-top:16px;padding:10px 18px;border:0;border-radius:4px;background:#8fb4d6;color:#10161f;font-weight:700;font-size:15px}</style></head><body><div><h2>Sem conexão com o servidor</h2><p style="color:#aab2c2">O Savage Solo salva suas campanhas no servidor. Reconecte o tablet à internet para continuar jogando.</p><button onclick="location.reload()">Tentar novamente</button></div></body></html>',
          { status: 503, headers: { 'Content-Type': 'text/html; charset=utf-8' } }
        )
      )
    );
  }
});
