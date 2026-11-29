/* Estaciona Fácil PWA — app shell cache. API requests always go to the network. */
const CACHE = 'estaciona-facil-v4';
const SHELL = [
  '/app/',
  '/app/index.html',
  '/app/manifest.json',
  '/app/app.js',
  '/app/js/actions.js',
  '/app/js/core/api.js',
  '/app/js/core/dom.js',
  '/app/js/core/format.js',
  '/app/js/core/icons.js',
  '/app/js/core/runtime.js',
  '/app/js/core/state.js',
  '/app/js/core/toast.js',
  '/app/js/services/data.js',
  '/app/js/ui/areas.js',
  '/app/js/ui/auth.js',
  '/app/js/ui/chrome.js',
  '/app/js/ui/components/session-hero.js',
  '/app/js/ui/forms.js',
  '/app/js/ui/home.js',
  '/app/js/ui/modal.js',
  '/app/js/ui/notifications.js',
  '/app/js/ui/profile.js',
  '/app/js/ui/screens.js',
  '/app/js/ui/session.js',
  '/app/js/ui/wallet.js',
  '/app/css/tokens.css',
  '/app/css/layout.css',
  '/app/css/components.css',
  '/app/css/home.css',
  '/app/css/auth.css',
  '/app/css/areas.css',
  '/app/css/session.css',
  '/app/css/account.css',
  '/app/css/utilities.css',
  '/app/icon-192.png',
  '/app/icon-512.png',
  '/app/maskable-512.png'
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE)
      .then((cache) => cache.addAll(SHELL))
      .then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys()
      .then((keys) => Promise.all(
        keys.filter((key) => key !== CACHE).map((key) => caches.delete(key))
      ))
      .then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', (event) => {
  const { request } = event;

  if (request.method !== 'GET') {
    return;
  }

  const url = new URL(request.url);

  if (url.origin !== self.location.origin) {
    return;
  }

  // Auth, sessões, carteira e notificações nunca podem ser servidos de cache.
  if (url.pathname.startsWith('/api/')) {
    return;
  }

  if (request.mode === 'navigate') {
    event.respondWith(
      fetch(request).catch(() =>
        caches.match('/app/index.html').then((cached) => cached || caches.match('/app/'))
      )
    );
    return;
  }

  event.respondWith(
    caches.match(request).then((cached) => {
      if (cached) {
        return cached;
      }

      return fetch(request).then((response) => {
        if (response.ok && url.pathname.startsWith('/app/')) {
          const copy = response.clone();
          caches.open(CACHE).then((cache) => cache.put(request, copy));
        }

        return response;
      });
    })
  );
});
