/**
 * Vedit AI Video Editor — Security-Hardened Service Worker
 * Online-only policy: caches ONLY static application shell assets & /offline.html.
 * NEVER caches /api/*, /developer, /media-stream/*, /export-stream/*, or authenticated data.
 */
const CACHE_VERSION = 'vedit-shell-v2';
const SHELL_ASSETS = [
  '/offline.html',
  '/manifest.json',
  '/icons/icon-192.png',
  '/icons/icon-512.png',
  '/icons/maskable-192.png',
  '/icons/maskable-512.png',
  '/icons/apple-touch-icon.png',
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_VERSION).then((cache) => cache.addAll(SHELL_ASSETS))
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keys) =>
      Promise.all(
        keys
          .filter((key) => key !== CACHE_VERSION)
          .map((oldKey) => caches.delete(oldKey))
      )
    ).then(() => self.clients.claim())
  );
});

self.addEventListener('message', (event) => {
  if (event.data && event.data.type === 'SKIP_WAITING') {
    self.skipWaiting();
  }
});

self.addEventListener('fetch', (event) => {
  const req = event.request;
  const url = new URL(req.url);

  // 1. Only handle same-origin GET requests
  if (req.method !== 'GET' || url.origin !== self.location.origin) {
    return;
  }

  // 2. STRICT SECURITY EXCLUSION: Never cache API, admin, media streams, or exports
  if (
    url.pathname.startsWith('/api/') ||
    url.pathname.startsWith('/developer') ||
    url.pathname.startsWith('/media-stream/') ||
    url.pathname.startsWith('/export-stream/') ||
    url.pathname.startsWith('/storage/')
  ) {
    event.respondWith(fetch(req));
    return;
  }

  // 3. Page navigations (/, /studio): always network-first, fallback ONLY to branded /offline.html
  if (req.mode === 'navigate') {
    event.respondWith(
      fetch(req).catch(() => caches.match('/offline.html'))
    );
    return;
  }

  // 4. Static shell assets (icons, manifest, offline.html): cache-first
  if (SHELL_ASSETS.includes(url.pathname)) {
    event.respondWith(
      caches.match(req).then((cached) => cached || fetch(req))
    );
    return;
  }

  // 5. Everything else: network-only
  event.respondWith(fetch(req));
});
