const cacheName = 'el-oasis-shell-v1';
const offlineUrl = '/offline.html';

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(cacheName).then((cache) => cache.add(offlineUrl)),
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches
            .keys()
            .then((keys) =>
                Promise.all(
                    keys
                        .filter(
                            (key) =>
                                key.startsWith('el-oasis-shell-') &&
                                key !== cacheName,
                        )
                        .map((key) => caches.delete(key)),
                ),
            )
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (event) => {
    const { request } = event;
    if (
        request.method !== 'GET' ||
        request.mode !== 'navigate' ||
        new URL(request.url).origin !== self.location.origin
    ) {
        return;
    }

    event.respondWith(
        fetch(request).catch(
            async () =>
                (await caches.match(offlineUrl, { cacheName })) ??
                Response.error(),
        ),
    );
});

// A5 supplies the push payload and click behavior.
self.addEventListener('push', () => {});
self.addEventListener('notificationclick', () => {});
