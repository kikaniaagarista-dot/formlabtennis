/*
 * FORMLAB Tour — panduan langkah demi langkah (sorot satu bagian halaman + kartu penjelasan).
 *
 * Cara pakai: halaman menyertakan <script type="application/json" id="flTourConfig">…</script>
 * (dibuat otomatis oleh komponen <x-member-tour>). Tombol dengan atribut data-tour-start
 * akan memulai ulang tur di halaman itu.
 */
(function () {
    'use strict';

    let cfg = null;
    let steps = [];
    let index = 0;
    let root = null;
    let spot = null;
    let card = null;
    let target = null;
    let saved = false;

    function el(tag, className, html) {
        const node = document.createElement(tag);

        if (className) {
            node.className = className;
        }

        if (html !== undefined) {
            node.innerHTML = html;
        }

        return node;
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text == null ? '' : String(text);

        return div.innerHTML;
    }

    /** Langkah yang elemennya tidak ada / tersembunyi di halaman ini dilewati otomatis. */
    function visibleSteps(all) {
        return all.filter(function (step) {
            if (!step.el) {
                return true;
            }

            const node = document.querySelector(step.el);

            return node && node.getClientRects().length > 0;
        });
    }

    function build() {
        root = el('div', 'fl-tour');
        root.setAttribute('role', 'dialog');
        root.setAttribute('aria-modal', 'true');

        spot = el('div', 'fl-tour-spot');
        card = el('div', 'fl-tour-card');

        root.appendChild(spot);
        root.appendChild(card);
        document.body.appendChild(root);

        card.addEventListener('click', function (event) {
            const action = event.target.closest('[data-act]');

            if (!action) {
                return;
            }

            const act = action.getAttribute('data-act');

            if (act === 'next') {
                go(index + 1);
            } else if (act === 'prev') {
                go(index - 1);
            } else if (act === 'skip' || act === 'done') {
                finish();
            }
        });

        window.addEventListener('resize', place);
        window.addEventListener('scroll', place, true);
        document.addEventListener('keydown', onKey);
    }

    function onKey(event) {
        if (!root) {
            return;
        }

        if (event.key === 'Escape') {
            finish();
        } else if (event.key === 'ArrowRight' || event.key === 'Enter') {
            event.preventDefault();
            go(index + 1);
        } else if (event.key === 'ArrowLeft') {
            go(index - 1);
        }
    }

    function render() {
        const step = steps[index];
        const last = index === steps.length - 1;
        const dots = steps.map(function (_, i) {
            return '<i class="' + (i === index ? 'on' : '') + '"></i>';
        }).join('');

        card.innerHTML =
            '<div class="fl-tour-top">' +
                '<span class="fl-tour-count">' + (index + 1) + ' / ' + steps.length + '</span>' +
                (last ? '' : '<button type="button" class="fl-tour-skip" data-act="skip">Lewati</button>') +
            '</div>' +
            (step.icon ? '<div class="fl-tour-icon">' + escapeHtml(step.icon) + '</div>' : '') +
            '<h4>' + escapeHtml(step.title) + '</h4>' +
            '<p>' + escapeHtml(step.text) + '</p>' +
            '<div class="fl-tour-foot">' +
                '<div class="fl-tour-dots">' + dots + '</div>' +
                '<div class="fl-tour-btns">' +
                    (index > 0 ? '<button type="button" class="fl-tour-btn ghost" data-act="prev">Kembali</button>' : '') +
                    '<button type="button" class="fl-tour-btn" data-act="' + (last ? 'done' : 'next') + '">' +
                        (last ? (cfg.doneLabel || 'Mengerti!') : 'Lanjut') +
                    '</button>' +
                '</div>' +
            '</div>';

        const mainButton = card.querySelector('[data-act="next"], [data-act="done"]');

        if (mainButton) {
            mainButton.focus({ preventScroll: true });
        }
    }

    function go(next) {
        if (next < 0) {
            return;
        }

        if (next >= steps.length) {
            finish();
            return;
        }

        index = next;
        const step = steps[index];
        target = step.el ? document.querySelector(step.el) : null;

        render();
        root.classList.toggle('is-center', !target);
        card.classList.remove('show');

        if (target) {
            target.scrollIntoView({ behavior: 'smooth', block: 'center', inline: 'center' });
        }

        setTimeout(function () {
            place();
            card.classList.add('show');
        }, target ? 380 : 60);
    }

    function place() {
        if (!root) {
            return;
        }

        const viewW = window.innerWidth;
        const viewH = window.innerHeight;
        const gap = 14;
        const pad = 8;

        if (!target) {
            spot.style.cssText = '';
            card.style.left = Math.max(12, (viewW - card.offsetWidth) / 2) + 'px';
            card.style.top = Math.max(12, (viewH - card.offsetHeight) / 2) + 'px';
            return;
        }

        const box = target.getBoundingClientRect();

        spot.style.left = (box.left - pad) + 'px';
        spot.style.top = (box.top - pad) + 'px';
        spot.style.width = (box.width + pad * 2) + 'px';
        spot.style.height = (box.height + pad * 2) + 'px';

        const cardW = card.offsetWidth;
        const cardH = card.offsetHeight;
        let top;

        if (box.bottom + gap + cardH <= viewH - 12) {
            top = box.bottom + pad + gap;
        } else if (box.top - gap - cardH >= 12) {
            top = box.top - pad - gap - cardH;
        } else {
            top = viewH - cardH - 12;
        }

        let left = box.left + box.width / 2 - cardW / 2;
        left = Math.min(Math.max(12, left), viewW - cardW - 12);

        card.style.left = left + 'px';
        card.style.top = Math.max(12, top) + 'px';
    }

    function save() {
        if (saved || !cfg.saveUrl) {
            return;
        }

        saved = true;

        fetch(cfg.saveUrl, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': cfg.csrf,
                'Accept': 'application/json',
            },
            credentials: 'same-origin',
        }).catch(function () {});
    }

    function finish() {
        save();

        if (!root) {
            return;
        }

        window.removeEventListener('resize', place);
        window.removeEventListener('scroll', place, true);
        document.removeEventListener('keydown', onKey);
        root.remove();
        root = null;
        document.documentElement.classList.remove('fl-tour-open');
    }

    function start(config) {
        if (root) {
            return;
        }

        cfg = config;
        saved = false;
        steps = visibleSteps(config.steps || []);

        if (!steps.length) {
            return;
        }

        build();
        document.documentElement.classList.add('fl-tour-open');
        go(0);
    }

    window.FormlabTour = { start: start };

    document.addEventListener('DOMContentLoaded', function () {
        const node = document.getElementById('flTourConfig');

        if (!node) {
            return;
        }

        const config = JSON.parse(node.textContent);

        document.querySelectorAll('[data-tour-start]').forEach(function (button) {
            button.addEventListener('click', function (event) {
                event.preventDefault();
                start(config);
            });
        });

        if (config.autostart) {
            setTimeout(function () {
                start(config);
            }, 700);
        }
    });
})();