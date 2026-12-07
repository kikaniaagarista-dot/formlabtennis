{{-- Tombol mata untuk lihat / sembunyikan sandi.
     Mata dicoret = sandi tersembunyi (titik-titik). Mata biasa = sandi terlihat. --}}
<script>
document.querySelectorAll('.pw-field').forEach(field => {
    const input = field.querySelector('input');
    const button = field.querySelector('.pw-toggle');

    button.addEventListener('click', () => {
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        button.classList.toggle('is-visible', show);
        button.setAttribute('aria-label', show ? 'Sembunyikan sandi' : 'Lihat sandi');
        input.focus();
    });
});
</script>