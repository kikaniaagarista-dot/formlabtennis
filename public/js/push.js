/*
 * Kartu "Notifikasi & aplikasi FORMLAB" di dashboard member.
 * Satu tombol "Aktifkan":
 *  - Android/laptop (Chrome/Edge): tampilkan jendela pasang aplikasi, lalu minta izin notifikasi.
 *  - iPhone di Safari: tampilkan tutorial pasang ke layar utama (notifikasi baru bisa setelah dipasang).
 *  - Sudah terpasang / browser lain: langsung minta izin notifikasi.
 *  - Dibuka dari Instagram/TikTok/Facebook: minta buka di Safari/Chrome dulu.
 */
(function () {
    const card = document.getElementById('pushCard');
    if (!card) return;

    const btn = document.getElementById('pushBtn');
    const installBtn = document.getElementById('pushInstall');
    const altBtn = document.getElementById('pushAlt');
    const title = document.getElementById('pushTitle');
    const desc = document.getElementById('pushDesc');
    const steps = document.getElementById('pushSteps');

    const isIOS = /iphone|ipad|ipod/i.test(navigator.userAgent)
        || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
    const isStandalone = window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
    const isAndroid = /android/i.test(navigator.userAgent);
    // Browser bawaan aplikasi lain tidak bisa memasang aplikasi atau menerima notifikasi.
    const isInApp = /Instagram|FBAN|FBAV|FB_IAB|TikTok|musical_ly|Bytedance|Line\/|Snapchat|Twitter/i.test(navigator.userAgent);
    const supported = 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;
    const IMG = card.dataset.tutorial; // folder gambar tutorial

    let registration = null;
    let deferredPrompt = null; // jendela "Pasang aplikasi" dari Chrome
    let state = null;

    // items: teks (boleh berisi <b>) atau [teks, nama gambar tutorial]
    function setSteps(items) {
        steps.innerHTML = '';
        steps.hidden = !items.length;
        items.forEach(function (item) {
            const li = document.createElement('li');
            const text = Array.isArray(item) ? item[0] : item;
            li.innerHTML = text;
            if (Array.isArray(item) && item[1]) {
                const img = document.createElement('img');
                img.src = IMG + '/' + item[1];
                img.alt = '';
                img.loading = 'lazy';
                li.appendChild(img);
            }
            steps.appendChild(li);
        });
    }

    // Tombol kedua (salin link / buka Chrome / muat ulang).
    function setAlt(label, action) {
        altBtn.hidden = !label;
        altBtn.textContent = label || '';
        altBtn.onclick = action || null;
    }

    function copyLink() {
        const link = window.location.origin + '/member';
        const done = function () { altBtn.textContent = '✅ Link tersalin'; };

        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(link).then(done, function () { window.prompt('Salin link ini:', link); });
        } else {
            window.prompt('Salin link ini:', link);
        }
    }

    function show(next) {
        state = next;
        card.hidden = false;
        card.dataset.state = next;
        btn.hidden = false;
        btn.disabled = false;
        installBtn.hidden = true;
        setAlt(null);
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
            desc.textContent = 'Notifikasi FORMLAB pernah ditolak di perangkat ini. Cara menyalakannya lagi:';
            if (isIOS) {
                setSteps([
                    'Buka aplikasi <b>Pengaturan</b> iPhone.',
                    'Pilih <b>Notifikasi</b>, lalu cari <b>FORMLAB</b>.',
                    'Nyalakan <b>Izinkan Notifikasi</b>, lalu kembali ke sini.',
                ]);
            } else if (isAndroid && isStandalone) {
                setSteps([
                    'Tekan lama ikon <b>FORMLAB</b> di layar HP, pilih <b>Info aplikasi</b> <span class="push-key">ⓘ</span>.',
                    'Pilih <b>Notifikasi</b>, lalu nyalakan.',
                    'Buka lagi FORMLAB.',
                ]);
            } else if (isAndroid) {
                setSteps([
                    'Tekan ikon <span class="push-key">⚙️</span> atau <span class="push-key">🔒</span> di sebelah kiri alamat website.',
                    'Pilih <b>Izin</b> / <b>Notifikasi</b>, lalu ubah jadi <b>Izinkan</b>.',
                    'Tekan tombol <b>Muat ulang</b> di bawah.',
                ]);
            } else {
                setSteps([
                    'Klik ikon <span class="push-key">🔒</span> di sebelah kiri alamat website.',
                    'Ubah <b>Notifikasi</b> jadi <b>Izinkan</b>.',
                    'Klik tombol <b>Muat ulang</b> di bawah.',
                ]);
            }
            btn.hidden = true;
            setAlt('🔄 Muat ulang', function () { window.location.reload(); });
        } else if (next === 'ios-install') {
            title.textContent = 'Pasang FORMLAB di iPhone';
            desc.textContent = 'Di iPhone, notifikasi baru bisa aktif setelah FORMLAB dipasang ke layar utama. Ikuti 4 langkah ini di Safari:';
            setSteps([
                ['Tekan tombol <b>⋯</b> di bawah layar, lalu pilih <b>Bagikan</b>. (iPhone versi lama: langsung tekan <span class="push-key">⬆️</span>)', 'ios-1.jpg'],
                ['Geser ke bawah, pilih <b>Tambah ke Layar Utama</b> <i>(Add to Home Screen)</i>.', 'ios-2.jpg'],
                ['Tekan <b>Tambah</b> <i>(Add)</i> di pojok kanan atas.', 'ios-3.jpg'],
                ['Buka <b>FORMLAB</b> dari ikon hijau di layar utama, login, lalu tekan <b>🔔 Aktifkan</b> di kartu ini.', 'ios-4.jpg'],
            ]);
            btn.hidden = true;
        } else if (next === 'in-app') {
            title.textContent = 'Buka di ' + (isIOS ? 'Safari' : 'Chrome') + ' dulu';
            desc.textContent = 'Kamu membuka FORMLAB dari aplikasi lain (mis. Instagram/TikTok). Dari sini aplikasi FORMLAB tidak bisa dipasang dan notifikasi tidak bisa aktif.';
            setSteps(isIOS ? [
                'Tekan <b>⋯</b> di pojok kanan atas, lalu pilih <b>Buka di Safari</b> <i>(Open in browser)</i>.',
                'Atau tekan <b>Salin link</b> di bawah, buka <b>Safari</b>, lalu tempel di kolom alamat.',
            ] : [
                'Tekan <b>Buka di Chrome</b> di bawah.',
                'Kalau tidak bisa: tekan <b>⋮</b> di pojok kanan atas, lalu pilih <b>Buka di Chrome</b> / <b>Open in browser</b>.',
            ]);
            btn.hidden = true;
            if (isAndroid) {
                setAlt('🌐 Buka di Chrome', function () {
                    window.location.href = 'intent://' + window.location.host + '/member#Intent;scheme=https;package=com.android.chrome;end';
                });
                installBtn.hidden = false;
                installBtn.textContent = '📋 Salin link';
                installBtn.onclick = copyLink;
            } else {
                setAlt('📋 Salin link', copyLink);
            }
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

    if (isInApp) {
        show('in-app');
        return;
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
        if (state === 'in-app') return; // di mode ini tombolnya dipakai untuk "Salin link"
        installBtn.disabled = true;
        promptInstall().then(function () {
            installBtn.disabled = false;
            show(state);
        });
    });
})();