const CACHE_VERSION = 'rmais-public-v7';
const STATIC_PRECACHE = ['/offline.html', '/manifest.webmanifest', '/icon.svg'];
const PUBLIC_SNAPSHOT = '/offline-market';
const PUBLIC_PAGE_PATHS = new Set([
    '/',
    '/onboarding',
    '/prices',
    '/advisor',
    '/planting-planner',
    '/sell-calculator',
]);

const refreshPublicSnapshot = async () => {
    try {
        const response = await fetch(PUBLIC_SNAPSHOT, { cache: 'no-store' });

        if (response.ok) {
            const cache = await caches.open(CACHE_VERSION);
            await cache.put(PUBLIC_SNAPSHOT, response);
        }
    } catch {
        // Keep the last identity-free public snapshot when the network is unavailable.
    }
};

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_VERSION)
            .then((cache) => cache.addAll(STATIC_PRECACHE))
            .then(() => refreshPublicSnapshot())
            .then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(
                keys.filter((key) => key !== CACHE_VERSION).map((key) => caches.delete(key))
            ))
            .then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const request = event.request;

    if (request.method !== 'GET') {
        return;
    }

    const url = new URL(request.url);

    if (url.origin !== self.location.origin) {
        return;
    }

    if (request.mode === 'navigate') {
        const navigationRequest = fetch(request, { cache: 'no-store' });

        event.respondWith(navigationRequest.catch(async () => {
            if (PUBLIC_PAGE_PATHS.has(url.pathname) || url.pathname === PUBLIC_SNAPSHOT) {
                return await caches.match(PUBLIC_SNAPSHOT) ?? await caches.match('/offline.html');
            }

            return caches.match('/offline.html');
        }));

        if (PUBLIC_PAGE_PATHS.has(url.pathname)) {
            event.waitUntil(
                navigationRequest
                    .then((response) => response.ok ? refreshPublicSnapshot() : null)
                    .catch(() => null)
            );
        }

        return;
    }

    if (url.pathname.startsWith('/build/') || STATIC_PRECACHE.includes(url.pathname) || url.pathname === PUBLIC_SNAPSHOT) {
        event.respondWith(
            caches.match(request).then((cached) => cached || fetch(request).then((response) => {
                if (response.ok) {
                    const copy = response.clone();
                    caches.open(CACHE_VERSION).then((cache) => cache.put(request, copy));
                }

                return response;
            }))
        );
    }
});
