{{-- PWA: website bisa di-install seperti aplikasi (manifest, ikon, warna tema). --}}
<link rel="apple-touch-icon" href="{{ asset('icons/apple-touch-icon-180.png') }}">
<link rel="manifest" href="{{ asset('manifest.webmanifest') }}?v={{ md5_file(public_path('manifest.webmanifest')) }}">
<meta name="theme-color" content="#141713">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="FORMLAB">
<meta name="apple-mobile-web-app-status-bar-style" content="black">
<script>
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function () {
            navigator.serviceWorker.register('/sw.js', { scope: '/' }).catch(function () {});
        });
    }
</script>