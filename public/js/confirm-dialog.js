/*
 * FORMLAB — dialog konfirmasi bergaya FORMLAB, pengganti popup confirm() bawaan browser.
 *
 * Cara kerja (tidak perlu mengubah form yang sudah ada):
 * 1. Form dengan onsubmit="return confirm('...')" otomatis memakai dialog ini.
 * 2. Form dengan atribut data-confirm="Pesan..." juga memakai dialog ini.
 * Saat form dikirim, pengiriman ditahan dulu, dialog muncul, dan form baru
 * benar-benar dikirim kalau pengguna menekan tombol "Ya".
 */
(function () {
    if (window.formlabConfirm) {
        return; // sudah dimuat
    }

    // ---------- Gaya dialog ----------
    const style = document.createElement('style');
    style.textContent = `
        .fl-confirm-overlay {
            position: fixed;
            inset: 0;
            z-index: 9999;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            background: rgba(8, 10, 8, .65);
            backdrop-filter: blur(3px);
            opacity: 0;
            transition: opacity .15s ease;
        }

        .fl-confirm-overlay.show {
            opacity: 1;
        }

        .fl-confirm-box {
            width: 100%;
            max-width: 400px;
            padding: 26px 24px 22px;
            border: 1px solid #2c342c;
            border-radius: 16px;
            background: #171916;
            color: #ffffff;
            font-family: Arial, sans-serif;
            text-align: center;
            box-shadow: 0 20px 60px rgba(0, 0, 0, .45);
            transform: translateY(10px) scale(.97);
            transition: transform .15s ease;
        }

        .fl-confirm-overlay.show .fl-confirm-box {
            transform: none;
        }

        .fl-confirm-icon {
            width: 54px;
            height: 54px;
            margin: 0 auto 14px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #24300d;
            color: #d9ff43;
            font-size: 26px;
            font-weight: 800;
        }

        .fl-confirm-box.danger .fl-confirm-icon {
            background: #3b2020;
            color: #ff7777;
        }

        .fl-confirm-title {
            margin: 0 0 8px;
            font-size: 19px;
        }

        .fl-confirm-text {
            margin: 0 0 22px;
            color: #a4afa5;
            font-size: 14px;
            line-height: 1.55;
        }

        .fl-confirm-actions {
            display: flex;
            gap: 10px;
        }

        .fl-confirm-actions button {
            flex: 1;
            padding: 12px 14px;
            border: 1px solid #2c342c;
            border-radius: 10px;
            background: #1f241e;
            color: #ffffff;
            font-size: 14px;
            font-weight: 700;
            font-family: inherit;
            cursor: pointer;
            transition: .15s ease;
        }

        .fl-confirm-actions button:hover {
            border-color: #4a5240;
        }

        .fl-confirm-actions .fl-confirm-ok {
            border-color: #d9ff43;
            background: #d9ff43;
            color: #101510;
        }

        .fl-confirm-actions .fl-confirm-ok:hover {
            background: #e6ff7a;
        }

        .fl-confirm-box.danger .fl-confirm-ok {
            border-color: #b93a3a;
            background: #b93a3a;
            color: #ffffff;
        }

        .fl-confirm-box.danger .fl-confirm-ok:hover {
            background: #d14646;
        }
    `;
    document.head.appendChild(style);

    // ---------- Fungsi utama: tampilkan dialog, hasilnya true/false ----------
    window.formlabConfirm = function (message) {
        return new Promise(function (resolve) {
            const isDanger = /hapus|delete|batal|cancel/i.test(message);

            const overlay = document.createElement('div');
            overlay.className = 'fl-confirm-overlay';
            overlay.innerHTML = `
                <div class="fl-confirm-box ${isDanger ? 'danger' : ''}" role="dialog" aria-modal="true">
                    <div class="fl-confirm-icon">${isDanger ? '!' : '?'}</div>
                    <h3 class="fl-confirm-title">${isDanger ? 'Yakin ingin melanjutkan?' : 'Konfirmasi'}</h3>
                    <p class="fl-confirm-text"></p>
                    <div class="fl-confirm-actions">
                        <button type="button" class="fl-confirm-cancel">Batal</button>
                        <button type="button" class="fl-confirm-ok">${isDanger ? 'Ya, hapus' : 'Ya, lanjutkan'}</button>
                    </div>
                </div>
            `;
            // textContent → pesan aman ditampilkan apa adanya.
            overlay.querySelector('.fl-confirm-text').textContent = message;

            function close(result) {
                document.removeEventListener('keydown', onKey);
                overlay.classList.remove('show');
                setTimeout(function () {
                    overlay.remove();
                }, 150);
                resolve(result);
            }

            function onKey(event) {
                if (event.key === 'Escape') {
                    close(false);
                }
            }

            overlay.querySelector('.fl-confirm-cancel').addEventListener('click', function () {
                close(false);
            });
            overlay.querySelector('.fl-confirm-ok').addEventListener('click', function () {
                close(true);
            });
            overlay.addEventListener('click', function (event) {
                if (event.target === overlay) {
                    close(false); // klik di luar kotak = batal
                }
            });
            document.addEventListener('keydown', onKey);

            document.body.appendChild(overlay);
            requestAnimationFrame(function () {
                overlay.classList.add('show');
            });
            overlay.querySelector('.fl-confirm-ok').focus();
        });
    };

    // ---------- Tangkap pengiriman form yang butuh konfirmasi ----------
    document.addEventListener('submit', function (event) {
        const form = event.target;

        if (!(form instanceof HTMLFormElement) || form.dataset.flConfirmed === '1') {
            return;
        }

        let message = form.dataset.confirm || null;

        // Form lama dengan onsubmit="return confirm('...')":
        // jalankan onsubmit-nya dengan confirm "pinjaman" untuk membaca pesannya.
        if (!message && typeof form.onsubmit === 'function') {
            const originalConfirm = window.confirm;
            let captured = null;

            window.confirm = function (text) {
                captured = String(text);
                return false;
            };

            try {
                form.onsubmit.call(form, event);
            } finally {
                window.confirm = originalConfirm;
            }

            message = captured;
        }

        if (!message) {
            return; // form biasa, biarkan berjalan seperti biasa
        }

        event.preventDefault();
        event.stopImmediatePropagation();

        window.formlabConfirm(message).then(function (ok) {
            if (ok) {
                form.dataset.flConfirmed = '1';
                HTMLFormElement.prototype.submit.call(form);
            }
        });
    }, true);
})();