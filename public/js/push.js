/*
 * Kartu "Notifikasi & aplikasi FORMLAB" di dashboard member.
 * Satu tombol "Aktifkan":
 *  - Android/laptop (Chrome/Edge): tampilkan jendela pasang aplikasi, lalu minta izin notifikasi.
 *  - iPhone di Safari: tampilkan tutorial pasang ke layar utama (notifikasi baru bisa setelah dipasang).
 *  - Sudah terpasang / browser lain: langsung minta izin notifikasi.
 */
(function () {
    const card = document.getElementById('pushCard');
    if (!card) return;

    const btn = document.getElementById('pushBtn');
    const installBtn = document.getElementById('pushInstall');
    const title = document.getElementById('pushTitle');
    const desc = document.getElementById('pushDesc');
    const steps = document.getElementById('pushSteps');

    const isIOS = /iphone|ipad|ipod/i.test(navigator.userAgent)
        || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
    const isStandalone = window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
    const supported = 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;

    let registration = null;
    let deferredPrompt = null; // jendela "Pasang aplikasi" dari Chrome
    let state = null;

    function setSteps(items) {
        steps.innerHTML = '';
        steps.hidden = !items.length;
        items.forEach(function (html) {
            const li = document.createElement('li');
            li.innerHTML = html;
            steps.appendChild(li);
        });
    }

    function show(next) {
        state = next;
        card.hidden = false;
        card.dataset.state = next;
        btn.hidden = false;
        btn.disabled = false;
        installBtn.hidden = true;
        setSteps([]);

        if (next === 'on') {
            title.textContent = 'Notifikasi aktif ✅';
            desc.textContent = 'Kamu akan dapat kabar di perangkat ini saat ada jadwal latihan baru.';
            btn.textContent = 'Matikan';
            // Notifikasi sudah aktif tapi aplikasi belum terpasang: tawarkan pasang.
            installBtn.hidden = !deferredPrompt;
        } else if (next === 'off') {
            if (deferredPrompt) {
                title.textContent = 'Pasang aplikasi & aktifkan notifikasi';
                desc.textContent = 'Satu tombol: FORMLAB terpasang di layar HP, lalu kamu dapat kabar setiap ada jadwal latihan baru.';
            } else {
                title.textContent = 'Notifikasi jadwal baru';
                desc.textContent = 'Dapat kabar langsung di HP saat admin membuka jadwal latihan baru.';
                if (!isStandalone && !isIOS) {
                    setSteps(['Mau ikon FORMLAB di layar HP? Buka menu <b>⋮</b> di Chrome, lalu pilih <b>Instal aplikasi</b> / <b>Tambahkan ke layar utama</b>.']);
                }
            }
            btn.textContent = '🔔 Aktifkan';
        } else if (next === 'permission') {
            title.textContent = 'Satu langkah lagi';
            desc.textContent = 'Tekan tombol di bawah, lalu pilih "Izinkan" supaya notifikasi jadwal baru bisa masuk.';
            btn.textContent = '🔔 Izinkan notifikasi';
        } else if (next === 'denied') {
            title.textContent = 'Notifikasi diblokir';
            desc.textContent = 'Izinkan notifikasi untuk FORMLAB lewat pengaturan situs di browser (ikon gembok di sebelah alamat), lalu muat ulang halaman ini.';
            btn.hidden = true;
        } else if (next === 'ios-install') {
            title.textContent = 'Pasang FORMLAB di iPhone';
            desc.textContent = 'Di iPhone, notifikasi baru bisa aktif setelah FORMLAB dipasang ke layar utama:';
            setSteps([
                'Tekan tombol <b>Bagikan</b> <span class="push-key">⬆️</span> di bawah layar Safari.',
                'Geser ke bawah, pilih <b>Tambahkan ke Layar Utama</b> <span class="push-key">➕</span>, lalu <b>Tambah</b>.',
                'Tutup Safari, buka <b>FORMLAB</b> dari ikon hijau di layar utama.',
                'Login, lalu tekan <b>🔔 Aktifkan</b> di kartu ini.',
            ]);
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

    // Tampilkan jendela "Pasang aplikasi" (kalau browser menawarkan). Selesai apa pun pilihannya.
    function promptInstall() {
        if (!deferredPrompt) return Promise.resolve();

        const prompt = deferredPrompt;
        deferredPrompt = null;
        prompt.prompt();

        return prompt.userChoice.catch(function () {});
    }

    function enableNotifications() {
        return Notification.requestPermission()
            .then(function (permission) {
                if (permission === 'denied') {
                    show('denied');
                    return null;
                }
                if (permission !== 'granted') {
                    show('permission'); // ditutup tanpa memilih: minta sekali lagi lewat tombol
                    return null;
                }
                return registration.pushManager.subscribe({
                    userVisibleOnly: true,
                    applicationServerKey: urlBase64ToUint8Array(card.dataset.key),
                }).then(function (sub) {
                    return send(card.dataset.subscribe, sub.toJSON());
                }).then(function () {
                    show('on');
                });
            })
            .catch(function () {
                desc.textContent = 'Gagal mengaktifkan notifikasi. Coba lagi sebentar lagi.';
                btn.disabled = false;
            });
    }

    function disableNotifications() {
        return registration.pushManager.getSubscription()
            .then(function (sub) {
                if (!sub) return;
                const endpoint = sub.endpoint;
                return sub.unsubscribe().then(function () {
                    return send(card.dataset.unsubscribe, { endpoint: endpoint });
                });
            })
            .then(function () { show('off'); })
            .catch(function () { show('on'); });
    }

    if (!supported) {
        if (isIOS && !isStandalone) show('ios-install');
        return; // Browser lain yang tidak mendukung: kartu tetap tersembunyi.
    }

    // Chrome/Edge menawarkan pasang aplikasi: simpan dulu, dipakai saat tombol Aktifkan ditekan.
    window.addEventListener('beforeinstallprompt', function (event) {
        event.preventDefault();
        deferredPrompt = event;
        if (state === 'off' || state === 'on') show(state);
    });

    window.addEventListener('appinstalled', function () {
        deferredPrompt = null;
        if (state === 'on' || state === 'off') show(state);
    });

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

        if (state === 'on') {
            disableNotifications();
            return;
        }

        if (state === 'permission') {
            enableNotifications();
            return;
        }

        // "Aktifkan": pasang aplikasi dulu (kalau ditawarkan), lalu izin notifikasi.
        promptInstall().then(enableNotifications);
    });

    installBtn.addEventListener('click', function () {
        installBtn.disabled = true;
        promptInstall().then(function () {
            installBtn.disabled = false;
            show(state);
        });
    });
})();