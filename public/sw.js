/*
 * Service worker FORMLAB: hanya untuk notifikasi push.
 * Tidak ada handler "fetch", jadi halaman website tetap dimuat seperti biasa (tidak di-cache).
 */

self.addEventListener('install', function () {
    self.skipWaiting();
});

self.addEventListener('activate', function (event) {
    event.waitUntil(self.clients.claim());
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
        icon: data.icon || '/apple-touch-icon.png',
        badge: '/apple-touch-icon.png',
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