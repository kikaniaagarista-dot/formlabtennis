/*
 * Tombol "Aktifkan notifikasi" di dashboard member.
 * Mendaftarkan service worker, meminta izin, lalu menyimpan langganan ke server.
 */
(function () {
    const card = document.getElementById('pushCard');
    if (!card) return;

    const btn = document.getElementById('pushBtn');
    const title = document.getElementById('pushTitle');
    const desc = document.getElementById('pushDesc');

    const isIOS = /iphone|ipad|ipod/i.test(navigator.userAgent)
        || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
    const isStandalone = window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
    const supported = 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;

    function show(state) {
        card.hidden = false;
        card.dataset.state = state;
        btn.hidden = false;
        btn.disabled = false;

        if (state === 'on') {
            title.textContent = 'Notifikasi aktif ✅';
            desc.textContent = 'Kamu akan dapat kabar di perangkat ini saat ada jadwal latihan baru.';
            btn.textContent = 'Matikan';
        } else if (state === 'off') {
            title.textContent = 'Notifikasi jadwal baru';
            desc.textContent = 'Dapat kabar langsung di HP saat admin membuka jadwal latihan baru.';
            btn.textContent = '🔔 Aktifkan';
        } else if (state === 'denied') {
            title.textContent = 'Notifikasi diblokir';
            desc.textContent = 'Izinkan notifikasi untuk FORMLAB lewat pengaturan situs di browser (ikon gembok di sebelah alamat), lalu muat ulang halaman ini.';
            btn.hidden = true;
        } else if (state === 'ios-install') {
            title.textContent = 'Notifikasi di iPhone';
            desc.textContent = 'Tekan tombol Bagikan lalu "Add to Home Screen". Buka FORMLAB dari layar utama, lalu aktifkan notifikasi di sini.';
            btn.hidden = true;
        }
    }

    function urlBase64ToUint8Array(base64) {
        const padding = '='.repeat((4 - base64.length % 4) % 4);
        const raw = atob((base64 + padding).replace(/-/g, '+').replace(/_/g, '/'));
        return Uint8Array.from([...raw].map(function (c) { return c.charCodeAt(0); }));
    }

    function send(url, body) {
        return fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': card.dataset.csrf,
            },
            credentials: 'same-origin',
            body: JSON.stringify(body),
        }).then(function (res) {
            if (!res.ok) throw new Error('Server menolak (' + res.status + ')');
            return res;
        });
    }

    if (!supported) {
        if (isIOS && !isStandalone) show('ios-install');
        return; // Browser lain yang tidak mendukung: kartu tetap tersembunyi.
    }

    let registration;

    navigator.serviceWorker.register('/sw.js', { scope: '/' })
        .then(function (reg) {
            registration = reg;
            return reg.pushManager.getSubscription();
        })
        .then(function (sub) {
            if (Notification.permission === 'denied') return show('denied');
            show(sub ? 'on' : 'off');

            // Pastikan langganan yang sudah ada tetap tercatat di server.
            if (sub) send(card.dataset.subscribe, sub.toJSON()).catch(function () {});
        })
        .catch(function () {
            card.hidden = true;
        });

    btn.addEventListener('click', function () {
        if (!registration) return;
        btn.disabled = true;

        if (card.dataset.state === 'on') {
            registration.pushManager.getSubscription()
                .then(function (sub) {
                    if (!sub) return;
                    const endpoint = sub.endpoint;
                    return sub.unsubscribe().then(function () {
                        return send(card.dataset.unsubscribe, { endpoint: endpoint });
                    });
                })
                .then(function () { show('off'); })
                .catch(function () { show('on'); });
            return;
        }

        Notification.requestPermission()
            .then(function (permission) {
                if (permission !== 'granted') {
                    show(permission === 'denied' ? 'denied' : 'off');
                    throw null;
                }
                return registration.pushManager.subscribe({
                    userVisibleOnly: true,
                    applicationServerKey: urlBase64ToUint8Array(card.dataset.key),
                });
            })
            .then(function (sub) {
                return send(card.dataset.subscribe, sub.toJSON());
            })
            .then(function () { show('on'); })
            .catch(function (err) {
                if (err === null) return;
                desc.textContent = 'Gagal mengaktifkan notifikasi. Coba lagi sebentar lagi.';
                btn.disabled = false;
            });
    });
})();
