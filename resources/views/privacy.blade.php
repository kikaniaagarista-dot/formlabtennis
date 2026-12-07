@extends('layouts.app')

@section('title', 'Kebijakan Privasi')

@section('content')
<section class="privacy-page">
    <div class="privacy-card">
        <p class="privacy-label">FORMLAB TENNIS</p>
        <h1>Kebijakan Privasi</h1>
        <p class="privacy-date">Terakhir diperbarui: 7 Desember 2026</p>

        <p>
            Halaman ini menjelaskan data apa saja yang dikumpulkan oleh website FORMLAB Tennis
            (formlabtennis.store), untuk apa data itu dipakai, dan bagaimana kami menjaganya.
        </p>

        <h2>1. Data yang kami kumpulkan</h2>
        <ul>
            <li><b>Data akun:</b> nama, alamat email, dan sandi (disimpan dalam bentuk terenkripsi).</li>
            <li><b>Data dari Google</b> (jika kamu login dengan Google): nama, alamat email, foto profil, dan ID akun Google. Kami <b>tidak</b> mengakses Gmail, kontak, atau file Google Drive kamu.</li>
            <li><b>Data booking:</b> kelas, jadwal, jumlah peserta, paket, dan status pembayaran.</li>
            <li><b>Data pembayaran:</b> diproses oleh Midtrans. Kami hanya menerima status pembayaran dan metode yang dipakai; kami <b>tidak</b> menyimpan nomor kartu, PIN, atau data rekening kamu.</li>
        </ul>

        <h2>2. Untuk apa data dipakai</h2>
        <ul>
            <li>Membuat dan mengelola akun member.</li>
            <li>Memproses booking kelas dan konfirmasi pembayaran.</li>
            <li>Mengirim bukti pembayaran dan informasi jadwal latihan.</li>
            <li>Menghubungi member terkait perubahan jadwal atau pengembalian dana.</li>
        </ul>

        <h2>3. Pihak yang ikut memproses data</h2>
        <ul>
            <li><b>Google</b> untuk fitur login dengan akun Google.</li>
            <li><b>Midtrans</b> untuk pemrosesan pembayaran.</li>
            <li><b>Laravel Cloud</b> sebagai penyedia server website.</li>
        </ul>
        <p>Kami tidak menjual atau menyewakan data pribadi kamu kepada pihak mana pun.</p>

        <h2>4. Penyimpanan &amp; keamanan</h2>
        <p>
            Data disimpan selama akun kamu aktif atau selama diperlukan untuk catatan transaksi.
            Akses ke data dibatasi hanya untuk admin FORMLAB.
        </p>

        <h2>5. Hak kamu</h2>
        <p>
            Kamu bisa meminta salinan, perbaikan, atau penghapusan data akunmu kapan saja
            dengan menghubungi kami. Kamu juga bisa mencabut akses FORMLAB dari akun Google
            melalui halaman <a href="https://myaccount.google.com/permissions" target="_blank" rel="noopener">pengaturan akun Google</a>.
        </p>

        <h2>6. Kontak</h2>
        <p>
            Email: <a href="mailto:formlabtennissmd@gmail.com">formlabtennissmd@gmail.com</a><br>
            Instagram: <a href="https://www.instagram.com/formlabtennis/" target="_blank" rel="noopener">@formlabtennis</a>
        </p>
    </div>
</section>

<style>
    .privacy-page { background: #f5f5f5; padding: 70px 20px; }
    .privacy-card { max-width: 780px; margin: auto; background: #fff; padding: 45px; line-height: 1.7; color: #333; }
    .privacy-label { font-size: 12px; font-weight: 800; letter-spacing: 3px; color: #8aa800; margin: 0 0 8px; }
    .privacy-card h1 { font-size: 34px; margin: 0 0 6px; color: #171717; }
    .privacy-date { color: #888; font-size: 14px; margin-bottom: 25px; }
    .privacy-card h2 { font-size: 19px; margin: 30px 0 10px; color: #171717; }
    .privacy-card ul { padding-left: 20px; }
    .privacy-card li { margin-bottom: 6px; }
    .privacy-card a { color: #171717; font-weight: 700; }
    @media (max-width: 600px) { .privacy-card { padding: 28px 22px; } .privacy-card h1 { font-size: 27px; } }
</style>
@endsection