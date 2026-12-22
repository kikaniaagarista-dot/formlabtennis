/* HOME FORMLAB: muncul saat di-scroll, latar hero bergeser pelan, kalimat besar terisi saat dibaca. */
(function () {
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // 1. Elemen muncul saat terlihat (sekali saja).
    const items = document.querySelectorAll('[data-fh]');

    if (reduce || ! ('IntersectionObserver' in window)) {
        items.forEach(function (el) {
            el.classList.add('is-in');
        });
    } else {
        const io = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-in');
                    io.unobserve(entry.target);
                }
            });
        }, { threshold: 0.2 });

        items.forEach(function (el) {
            const delay = el.dataset.fh;
            if (delay) {
                el.style.transitionDelay = delay + 's';
            }
            io.observe(el);
        });
    }

    // 2. Kalimat besar: kata demi kata berubah gelap mengikuti scroll.
    const statement = document.querySelector('.fh-statement p');
    let words = [];

    if (statement) {
        const highlight = (statement.dataset.highlight || '').split(',');

        statement.innerHTML = statement.textContent.trim().split(/\s+/).map(function (w) {
            const clean = w.replace(/[^\w]/g, '').toLowerCase();
            const cls = highlight.indexOf(clean) !== -1 ? ' class="hl"' : '';
            return '<span' + cls + '>' + w + '</span>';
        }).join(' ');

        words = statement.querySelectorAll('span');

        if (reduce) {
            words.forEach(function (w) {
                w.classList.add('on');
            });
        }
    }

    // 3. Latar hero bergeser pelan (parallax) — hanya di layar lebar.
    const heroBg = document.querySelector('.fh-hero-bg');
    const wide = window.matchMedia('(min-width: 901px)').matches;
    let ticking = false;

    const update = function () {
        ticking = false;
        const vh = window.innerHeight;

        if (heroBg && wide) {
            const y = Math.min(window.scrollY, vh);
            heroBg.style.setProperty('--fh-shift', (y * 0.25).toFixed(1) + 'px');
        }

        if (words.length) {
            const r = statement.getBoundingClientRect();
            const progress = Math.min(Math.max((vh * 0.85 - r.top) / (r.height + vh * 0.35), 0), 1);
            const lit = Math.round(progress * words.length);

            words.forEach(function (w, i) {
                w.classList.toggle('on', i < lit);
            });
        }
    };

    if (! reduce) {
        window.addEventListener('scroll', function () {
            if (! ticking) {
                ticking = true;
                requestAnimationFrame(update);
            }
        }, { passive: true });

        update();
    }
})();