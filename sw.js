// Load OneSignal v16 Push handler inside the root PWA Service Worker so PWA & Push never conflict
try {
  importScripts('https://cdn.onesignal.com/sdks/web/v16/OneSignalSDK.sw.js');
} catch (_) {}

const CACHE_NAME = 'crims-static-v9';
const STATIC_ASSETS = [
  './assets/images/dgpi_logo.png',
  './assets/images/pwa-192.png?v=2',
  './assets/images/pwa-512.png?v=2',
  './assets/css/admin.css?v=7',
  './assets/css/teacher_portal.css?v=9'
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME)
      .then((cache) => cache.addAll(STATIC_ASSETS).catch(() => {}))
      .then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keys) =>
      Promise.all(keys.filter((k) => k !== CACHE_NAME).map((k) => caches.delete(k)))
    ).then(() => self.clients.claim())
  );
});

// Network-first: NEVER cache dynamic PHP pages or POST requests so auth/CSRF stay 100% fresh
self.addEventListener('fetch', (event) => {
  const req = event.request;
  if (req.method !== 'GET') return;

  const url = new URL(req.url);
  if (url.origin !== self.location.origin) return;

  const isStatic = /\.(png|jpg|jpeg|webp|svg|ico|css|js|woff2?)$/i.test(url.pathname);
  if (!isStatic) {
    event.respondWith(fetch(req));
    return;
  }

  event.respondWith(
    fetch(req)
      .then((res) => {
        if (res && res.status === 200) {
          const copy = res.clone();
          caches.open(CACHE_NAME).then((cache) => cache.put(req, copy)).catch(() => {});
        }
        return res;
      })
      .catch(() => caches.match(req))
  );
});
