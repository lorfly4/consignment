const CACHE_NAME = 'titipin-shell-v2';
const APP_SHELL = [
    '/offline.html',
    '/css/app.css',
    '/js/app.js',
    '/images/titipin-mark.svg',
    '/manifest.webmanifest',
];

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(CACHE_NAME).then((cache) => cache.addAll(APP_SHELL)));
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys.filter((key) => key.startsWith('titipin-shell-') && key !== CACHE_NAME).map((key) => caches.delete(key))))
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('message', (event) => {
    if (event.data?.type === 'SKIP_WAITING') self.skipWaiting();
    if (event.data?.type === 'CLEAR_PRIVATE_DATA') {
        event.waitUntil(
            caches.keys().then((keys) => Promise.all(
                keys.filter((key) => key.startsWith('titipin-private-')).map((key) => caches.delete(key)),
            )),
        );
    }
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    if (request.method !== 'GET') return;

    const url = new URL(request.url);
    if (url.origin !== self.location.origin) return;

    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request).catch(async () => {
                const cache = await caches.open(CACHE_NAME);
                return (await cache.match('/offline.html')) || Response.error();
            }),
        );
        return;
    }

    if (APP_SHELL.includes(url.pathname)) {
        event.respondWith(
            caches.open(CACHE_NAME).then(async (cache) => {
                const cached = await cache.match(request);
                if (cached) return cached;
                const response = await fetch(request);
                if (response.ok && response.type === 'basic') await cache.put(request, response.clone());
                return response;
            }),
        );
    }
});
