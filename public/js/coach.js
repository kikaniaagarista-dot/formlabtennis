/* HEAD COACH: kartu 3D ikut gerak mouse, angka menghitung, elemen muncul saat di-scroll. */
(function () {
    const section = document.querySelector('.hc');
    if (! section) {
        return;
    }

    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // 1. Muncul saat di-scroll + angka menghitung naik.
    const countUp = function (el) {
        const target = parseInt(el.dataset.count, 10);
        const suffix = el.dataset.suffix || '';
        const start = performance.now();
        const dur = 1400;

        const step = function (now) {
            const t = Math.min((now - start) / dur, 1);
            const eased = 1 - Math.pow(1 - t, 3);
            el.textContent = Math.round(target * eased) + suffix;
            if (t < 1) {
                requestAnimationFrame(step);
            }
        };

        requestAnimationFrame(step);
    };

    const items = section.querySelectorAll('[data-reveal], .hc-timeline, [data-count]');

    if (reduce || ! ('IntersectionObserver' in window)) {
        items.forEach(function (el) {
            el.classList.add('is-in');
        });
    } else {
        const io = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (! entry.isIntersecting) {
                    return;
                }

                const el = entry.target;
                el.classList.add('is-in');

                if (el.dataset.count) {
                    countUp(el);
                }

                io.unobserve(el);
            });
        }, { threshold: 0.25 });

        items.forEach(function (el, i) {
            if (el.hasAttribute('data-reveal')) {
                el.style.transitionDelay = (i % 4) * 0.12 + 's';
            }
            io.observe(el);
        });
    }

    // 2. Kartu foto miring 3D mengikuti mouse (hanya di perangkat dengan mouse).
    const card = section.querySelector('.hc-card');
    const stage = section.querySelector('.hc-stage');

    if (reduce || ! card) {
        return;
    }

    const tilt = function (clientX, clientY) {
        const r = stage.getBoundingClientRect();
        const x = Math.min(Math.max((clientX - r.left) / r.width - 0.5, -0.5), 0.5);
        const y = Math.min(Math.max((clientY - r.top) / r.height - 0.5, -0.5), 0.5);

        card.style.setProperty('--ry', (x * 12).toFixed(2) + 'deg');
        card.style.setProperty('--rx', (y * -10).toFixed(2) + 'deg');
        card.style.setProperty('--px', (x * -14).toFixed(1) + 'px');
        card.style.setProperty('--py', (y * -14).toFixed(1) + 'px');
        card.style.setProperty('--gx', ((x + 0.5) * 100).toFixed(0) + '%');
        card.style.setProperty('--gy', ((y + 0.5) * 100).toFixed(0) + '%');
    };

    const reset = function () {
        ['--rx', '--ry', '--px', '--py'].forEach(function (v) {
            card.style.setProperty(v, v.startsWith('--r') ? '0deg' : '0px');
        });
        card.style.setProperty('--gx', '50%');
        card.style.setProperty('--gy', '30%');
    };

    // Laptop: ikut gerak mouse.
    stage.addEventListener('mousemove', function (e) {
        tilt(e.clientX, e.clientY);
    });

    stage.addEventListener('mouseleave', reset);

    // HP: ikut gerak jari saat foto disentuh (scroll halaman tetap normal).
    let release = null;

    stage.addEventListener('touchstart', function (e) {
        clearTimeout(release);
        card.classList.add('is-touch');
        tilt(e.touches[0].clientX, e.touches[0].clientY);
    }, { passive: true });

    stage.addEventListener('touchmove', function (e) {
        tilt(e.touches[0].clientX, e.touches[0].clientY);
    }, { passive: true });

    const end = function () {
        reset();
        release = setTimeout(function () {
            card.classList.remove('is-touch');
        }, 600);
    };

    stage.addEventListener('touchend', end, { passive: true });
    stage.addEventListener('touchcancel', end, { passive: true });

    // HP: kartu ikut miring saat HP dimiringkan (sensor gerak).
    if (window.matchMedia('(hover: hover)').matches || ! ('DeviceOrientationEvent' in window)) {
        return;
    }

    let base = null;
    let ticking = false;
    let last = null;

    const onTilt = function (e) {
        if (e.gamma === null || e.beta === null || card.classList.contains('is-touch')) {
            return;
        }

        last = e;

        if (ticking) {
            return;
        }

        ticking = true;

        requestAnimationFrame(function () {
            ticking = false;

            // Posisi awal HP saat pertama terbaca dianggap "lurus".
            if (base === null) {
                base = last.beta;
            }

            const x = Math.min(Math.max(last.gamma / 40, -0.5), 0.5);
            const y = Math.min(Math.max((last.beta - base) / 40, -0.5), 0.5);

            card.classList.add('is-gyro');
            card.style.setProperty('--ry', (x * 16).toFixed(2) + 'deg');
            card.style.setProperty('--rx', (y * -12).toFixed(2) + 'deg');
            card.style.setProperty('--px', (x * -16).toFixed(1) + 'px');
            card.style.setProperty('--py', (y * -16).toFixed(1) + 'px');
            card.style.setProperty('--gx', ((x + 0.5) * 100).toFixed(0) + '%');
            card.style.setProperty('--gy', ((y + 0.5) * 100).toFixed(0) + '%');
        });
    };

    const listen = function () {
        window.addEventListener('deviceorientation', onTilt, { passive: true });
    };

    // Android langsung jalan.
    listen();

    // iPhone wajib minta izin sensor lewat sentuhan pertama pada foto.
    if (typeof DeviceOrientationEvent.requestPermission === 'function') {
        stage.addEventListener('touchend', function ask() {
            DeviceOrientationEvent.requestPermission()
                .then(function (state) {
                    if (state === 'granted') {
                        listen();
                    }
                })
                .catch(function () {});
            stage.removeEventListener('touchend', ask);
        });
    }
})();