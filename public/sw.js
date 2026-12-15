self.addEventListener('install', () => {
  self.skipWaiting();
});

self.addEventListener('activate', (event) => {
  event.waitUntil(self.clients.claim());
});

// Network-only navigation handler to satisfy PWA installability without caching dynamic forms/CSRF tokens.
self.addEventListener('fetch', (event) => {
  if (event.request.mode !== 'navigate') {
    return;
  }

  event.respondWith(
    fetch(event.request).catch(
      () =>
        new Response(
          '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Offline</title><style>body{font-family:system-ui,sans-serif;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;background:#f8fafc;color:#1e293b;text-align:center;padding:24px}.box{max-width:360px;background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:24px;box-shadow:0 4px 16px rgba(0,0,0,.06)}h1{font-size:1.15rem;margin:0 0 8px}p{font-size:.9rem;color:#64748b;margin:0 0 16px}button{background:#0d6efd;color:#fff;border:0;border-radius:8px;padding:8px 18px;font-weight:600;cursor:pointer}</style></head><body><div class="box"><h1>Koneksi Terputus</h1><p>Pastikan perangkat terhubung ke jaringan intranet pabrik lalu muat ulang.</p><button onclick="location.reload()">Muat Ulang</button></div></body></html>',
          {
            status: 503,
            statusText: 'Service Unavailable',
            headers: { 'Content-Type': 'text/html; charset=utf-8' },
          }
        )
    )
  );
});
