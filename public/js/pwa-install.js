/*
 * Kartu "Pasang aplikasi FORMLAB" di dashboard member.
 * Muncul hanya kalau browser menawarkan install (Chrome/Edge di Android & laptop)
 * dan aplikasinya belum terpasang.
 */
(function () {
    const card = document.getElementById('installCard');
    if (!card) return;

    const btn = document.getElementById('installBtn');
    const isStandalone = window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
    let deferredPrompt = null;

    if (isStandalone) return; // Sudah dibuka sebagai aplikasi.

    window.addEventListener('beforeinstallprompt', function (event) {
        event.preventDefault();
        deferredPrompt = event;
        card.hidden = false;
    });

    btn.addEventListener('click', function () {
        if (!deferredPrompt) return;

        deferredPrompt.prompt();
        deferredPrompt.userChoice.finally(function () {
            deferredPrompt = null;
            card.hidden = true;
        });
    });

    window.addEventListener('appinstalled', function () {
        card.hidden = true;
    });
})();