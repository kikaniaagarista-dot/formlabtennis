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

    if (reduce || ! card || ! window.matchMedia('(hover: hover)').matches) {
        return;
    }

    stage.addEventListener('mousemove', function (e) {
        const r = stage.getBoundingClientRect();
        const x = (e.clientX - r.left) / r.width - 0.5;
        const y = (e.clientY - r.top) / r.height - 0.5;

        card.style.setProperty('--ry', (x * 12).toFixed(2) + 'deg');
        card.style.setProperty('--rx', (y * -10).toFixed(2) + 'deg');
        card.style.setProperty('--px', (x * -14).toFixed(1) + 'px');
        card.style.setProperty('--py', (y * -14).toFixed(1) + 'px');
        card.style.setProperty('--gx', ((x + 0.5) * 100).toFixed(0) + '%');
        card.style.setProperty('--gy', ((y + 0.5) * 100).toFixed(0) + '%');
    });

    stage.addEventListener('mouseleave', function () {
        ['--rx', '--ry', '--px', '--py'].forEach(function (v) {
            card.style.setProperty(v, v.startsWith('--r') ? '0deg' : '0px');
        });
        card.style.setProperty('--gx', '50%');
        card.style.setProperty('--gy', '30%');
    });
})();