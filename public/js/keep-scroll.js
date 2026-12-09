/*
 * FORMLAB · Jaga posisi scroll
 * Kalau halaman yang sama dibuka lagi (simpan form, pindah bulan, hapus, dll),
 * posisi layar dikembalikan ke tempat semula. Pindah ke halaman lain → mulai dari atas.
 */
(function () {
    var KEY = 'formlabScroll';
    var target = null;

    function save() {
        try {
            sessionStorage.setItem(KEY, JSON.stringify({
                path: location.pathname,
                y: window.scrollY
            }));
        } catch (e) {}
    }

    function readSaved() {
        try {
            var data = JSON.parse(sessionStorage.getItem(KEY) || 'null');
            sessionStorage.removeItem(KEY);
            if (!data || data.path !== location.pathname) return null;
            // Ada pesan error → biarkan di atas supaya pesannya terlihat.
            if (document.querySelector('.fl-alert-err, .alert-error, .alert-danger, .error')) return null;
            return data.y;
        } catch (e) {
            return null;
        }
    }

    function jump() {
        if (target !== null) window.scrollTo({ top: target, behavior: 'instant' });
    }

    window.addEventListener('beforeunload', save);
    window.addEventListener('pagehide', save); // untuk HP (Safari)

    // 1) Secepat mungkin: begitu isi halaman siap (sebelum gambar selesai dimuat).
    function early() {
        target = readSaved();
        jump();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', early);
    } else {
        early();
    }

    // 2) Sekali lagi setelah semua gambar selesai, kalau tinggi halaman sempat berubah.
    window.addEventListener('load', function () {
        if (target !== null && Math.abs(window.scrollY - target) > 2) jump();
    });

})();