/*
 * Service worker FORMLAB: notifikasi push + halaman offline.
 * Halaman website TIDAK di-cache: setiap halaman tetap diambil langsung dari server.
 * Hanya kalau internet mati, halaman "Kamu sedang offline" yang ditampilkan.
 */

const OFFLINE_CACHE = 'formlab-offline-v1';
const OFFLINE_URL = '/offline.html';

self.addEventListener('install', function (event) {
    event.waitUntil(
        caches.open(OFFLINE_CACHE)
            .then(function (cache) {
                return cache.add(OFFLINE_URL);
            })
            .then(function () {
                return self.skipWaiting();
            })
    );
});

self.addEventListener('activate', function (event) {
    event.waitUntil(
        caches.keys()
            .then(function (keys) {
                return Promise.all(keys
                    .filter(function (key) { return key.startsWith('formlab-offline-') && key !== OFFLINE_CACHE; })
                    .map(function (key) { return caches.delete(key); }));
            })
            .then(function () {
                return self.clients.claim();
            })
    );
});

// Hanya membuka halaman (GET) yang diawasi. Form, pembayaran, gambar, dan lainnya lewat seperti biasa.
self.addEventListener('fetch', function (event) {
    const request = event.request;

    if (request.mode !== 'navigate' || request.method !== 'GET') {
        return;
    }

    event.respondWith(
        fetch(request).catch(function () {
            return caches.match(OFFLINE_URL);
        })
    );
});

self.addEventListener('push', function (event) {
    let data = {};

    try {
        data = event.data ? event.data.json() : {};
    } catch (e) {
        data = { body: event.data ? event.data.text() : '' };
    }

    const title = data.title || 'FORMLAB Tennis';

    event.waitUntil(self.registration.showNotification(title, {
        body: data.body || '',
        icon: data.icon || '/icons/icon-192.png',
        badge: '/icons/icon-192.png',
        tag: data.tag || 'formlab',
        data: { url: data.url || '/' },
    }));
});

self.addEventListener('notificationclick', function (event) {
    event.notification.close();

    // Hanya buka halaman di website FORMLAB sendiri.
    let url = new URL(event.notification.data && event.notification.data.url ? event.notification.data.url : '/', self.location.origin);
    if (url.origin !== self.location.origin) {
        url = new URL('/', self.location.origin);
    }

    event.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function (windows) {
            for (const win of windows) {
                if (win.url.startsWith(self.location.origin) && 'focus' in win) {
                    win.navigate(url.href);
                    return win.focus();
                }
            }
            return self.clients.openWindow(url.href);
        })
    );
});