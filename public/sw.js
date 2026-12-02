// Minimal service worker for the Sala PWA.
// Network-first so the app always reflects the latest workout data; falls back
// to a cached shell when offline. Static icons are cached for the home screen.

const CACHE = 'sala-v1';
const ASSETS = [
    '/icons/icon-192.png',
    '/icons/icon-512.png',
    '/manifest.webmanifest',
];

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(CACHE).then((cache) => cache.addAll(ASSETS)));
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) =>
            Promise.all(keys.filter((k) => k !== CACHE).map((k) => caches.delete(k)))
        )
    );
    self.clients.claim();
});

self.addEventListener('fetch', (event) => {
    const { request } = event;

    // Only handle GET; let POST/PUT (form saves) go straight to the network.
    if (request.method !== 'GET') return;

    // Never cache authenticated HTML navigations stale — use network first.
    event.respondWith(
        fetch(request)
            .then((response) => {
                if (request.url.match(/\/icons\//)) {
                    const copy = response.clone();
                    caches.open(CACHE).then((cache) => cache.put(request, copy));
                }
                return response;
            })
            .catch(() => caches.match(request))
    );
});
