const cacheName = 'salashare-offline-v1';
const offlineAssets = ['/offline.html', '/icons/salashare-192.png', '/icons/salashare-512.png'];

self.addEventListener('install', event => {
    event.waitUntil(caches.open(cacheName).then(cache => cache.addAll(offlineAssets)));
});

self.addEventListener('activate', event => {
    event.waitUntil(caches.keys().then(keys => Promise.all(
        keys.filter(key => key.startsWith('salashare-offline-') && key !== cacheName)
            .map(key => caches.delete(key)),
    )).then(() => self.clients.claim()));
});

self.addEventListener('fetch', event => {
    const { request } = event;
    const url = new URL(request.url);
    if (request.method !== 'GET' || url.origin !== self.location.origin) return;

    if (offlineAssets.includes(url.pathname)) {
        event.respondWith(caches.open(cacheName).then(cache => cache.match(url.pathname)).then(response => response ?? fetch(request)));
        return;
    }

    if (request.mode === 'navigate' && (/^\/(?:subjects\/\d+|materials\/\d+)?$/.test(url.pathname) || ['/browse', '/uploads'].includes(url.pathname) || url.pathname.startsWith('/browse/'))) {
        event.respondWith(fetch(request).catch(async () => {
            const cache = await caches.open(cacheName);
            return (await cache.match('/offline.html')) ?? Response.error();
        }));
    }
});
