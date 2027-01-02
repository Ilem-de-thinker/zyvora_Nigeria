/* Zyvora Nigeria Service Worker (offline shell + safe static asset caching).
 * Never caches authenticated HTML, CSRF tokens, API calls, or payment routes.
 */
'use strict';

const CACHE_VERSION = 'v2';
const CORE_CACHE = `zyvora-core-${CACHE_VERSION}`;
const STATIC_CACHE = `zyvora-static-${CACHE_VERSION}`;
const OFFLINE_URL = '/offline.html';

const CORE_ASSETS = [
  OFFLINE_URL,
  '/manifest.webmanifest',
  '/assets/img/zyvora-nigeria-logo-light.png',
  '/assets/img/pwa-192x192.png',
  '/assets/img/pwa-512x512.png',
  '/assets/img/favicon-32x32.png',
  '/assets/img/apple-touch-icon.png',
  '/assets/js/pwa.js',
];

const OPTIONAL_ASSETS = [
  '/assets/vendor/bootstrap.min.css',
  '/assets/vendor/bootstrap-icons.min.css',
  '/assets/css/platform.css',
  '/assets/css/auth.css',
  '/assets/js/platform.js',
  '/assets/img/zyvora-nigeria-logo-white.png',
  '/assets/img/zyvora-icon-mark-128.png',
];

const PRIVATE_PREFIXES = [
  '/api/',
  '/admin',
  '/dashboard',
  '/login',
  '/register',
  '/logout',
  '/forgot-password',
  '/reset-password',
  '/2fa',
  '/verify-email',
  '/onboarding',
  '/health',
  '/webhook',
  '/paystack',
  '/checkout',
  '/orders',
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CORE_CACHE).then(async (cache) => {
      await cache.addAll(CORE_ASSETS);
      await Promise.allSettled(
        OPTIONAL_ASSETS.map((url) =>
          cache.add(new Request(url, { cache: 'reload' })).catch(() => undefined)
        )
      );
    }).then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', (event) => {
  const keep = new Set([CORE_CACHE, STATIC_CACHE]);
  event.waitUntil(
    caches.keys()
      .then((keys) => Promise.all(keys.filter((k) => !keep.has(k)).map((k) => caches.delete(k))))
      .then(() => self.clients.claim())
  );
});

self.addEventListener('message', (event) => {
  if (event.data && event.data.type === 'SKIP_WAITING') {
    self.skipWaiting();
  }
});

function isPrivatePath(pathname) {
  return PRIVATE_PREFIXES.some((prefix) => pathname === prefix || pathname.startsWith(prefix));
}

function isStaticAsset(pathname) {
  return pathname.startsWith('/assets/') && !pathname.startsWith('/assets/private/');
}

self.addEventListener('fetch', (event) => {
  const req = event.request;
  if (req.method !== 'GET') {
    return;
  }

  let url;
  try {
    url = new URL(req.url);
  } catch {
    return;
  }

  if (url.origin !== self.location.origin) {
    return;
  }

  if (url.pathname === '/sw.js') {
    return;
  }

  // Network-first for HTML page navigations; never cache dynamic/authenticated HTML.
  if (req.mode === 'navigate') {
    event.respondWith(
      fetch(req).catch(async () => {
        // If the browser reports being online, the failure is likely transient;
        // retry once before falling back to the offline shell.
        if (self.navigator && self.navigator.onLine) {
          try {
            return await fetch(req);
          } catch {
            // fall through to offline handling
          }
        }
        const cachedOffline = await caches.match(OFFLINE_URL);
        if (cachedOffline) {
          return cachedOffline;
        }
        return new Response('You are offline. Please reconnect and try again.', {
          status: 503,
          headers: { 'Content-Type': 'text/plain; charset=utf-8' },
        });
      })
    );
    return;
  }

  // Never cache private/API/auth/payment requests.
  if (isPrivatePath(url.pathname)) {
    return;
  }

  // Manifest: network-first so manifest updates propagate promptly.
  if (url.pathname === '/manifest.webmanifest') {
    event.respondWith(
      fetch(req)
        .then((res) => {
          if (res.ok) {
            const copy = res.clone();
            caches.open(CORE_CACHE).then((cache) => cache.put(req, copy));
          }
          return res;
        })
        .catch(() => caches.match(req))
    );
    return;
  }

  // Public static assets under /assets/: stale-while-revalidate.
  if (isStaticAsset(url.pathname)) {
    event.respondWith(
      caches.match(req).then((cached) => {
        const networkPromise = fetch(req)
          .then((res) => {
            if (res && res.ok && res.type === 'basic') {
              const copy = res.clone();
              caches.open(STATIC_CACHE).then((cache) => cache.put(req, copy));
            }
            return res;
          })
          .catch(() => cached);

        return cached || networkPromise;
      })
    );
  }
});
