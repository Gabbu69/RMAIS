const CACHE_VERSION = 'rmais-public-v2';
const PUBLIC_PAGES = new Set(['/', '/prices', '/advisor', '/onboarding']);

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_VERSION)
            .then((cache) => Promise.allSettled([
                cache.add('/manifest.webmanifest'),
                cache.add('/icon.svg'),
            ]))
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

    if (PUBLIC_PAGES.has(url.pathname)) {
        event.respondWith(
            fetch(request)
                .then((response) => {
                    if (response.ok) {
                        const copy = response.clone();
                        caches.open(CACHE_VERSION).then((cache) => cache.put(request, copy));
                    }

                    return response;
                })
                .catch(async () => (await caches.match(request)) || (await caches.match('/')) || new Response(
                    '<!doctype html><html><head><meta name="viewport" content="width=device-width,initial-scale=1"><title>RMAIS Offline</title></head><body><main><h1>RMAIS is offline</h1><p>Reconnect to load the latest verified price board.</p></main></body></html>',
                    { headers: { 'Content-Type': 'text/html; charset=UTF-8' } }
                ))
        );
        return;
    }

    if (url.pathname.startsWith('/build/') || ['/manifest.webmanifest', '/icon.svg'].includes(url.pathname)) {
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
