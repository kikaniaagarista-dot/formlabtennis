/* ANIMASI MEMBER: angka di kartu statistik Dashboard menghitung naik. Hanya mengubah tampilan angka. */
(function () {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    document.querySelectorAll('.stat-value').forEach(function (el) {
        const text = el.textContent.trim();

        // Hanya angka bulat murni (contoh "12"), selain itu dibiarkan apa adanya.
        if (! /^\d{1,6}$/.test(text)) {
            return;
        }

        const target = parseInt(text, 10);
        if (target === 0) {
            return;
        }

        const start = performance.now();
        const dur = 900;

        const step = function (now) {
            const t = Math.min((now - start) / dur, 1);
            el.textContent = String(Math.round(target * (1 - Math.pow(1 - t, 3))));

            if (t < 1) {
                requestAnimationFrame(step);
            } else {
                el.textContent = text; // pastikan kembali ke angka asli
            }
        };

        el.textContent = '0';
        requestAnimationFrame(step);
    });
})();