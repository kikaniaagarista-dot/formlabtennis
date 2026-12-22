@extends('layouts.app')

@section('title', 'Syarat & Ketentuan')

@php
    $hours = config('formlab.cancel_hours');
@endphp

@section('content')
<link rel="stylesheet" href="{{ asset('css/legal.css') }}?v={{ md5_file(public_path('css/legal.css')) }}">

<section class="legal-page">
    <div class="legal-card">
        <p class="legal-label">FORMLAB TENNIS</p>
        <h1>Syarat &amp; Ketentuan</h1>
        <p class="legal-date">Terakhir diperbarui: 18 Desember 2026</p>

        <p>
            Dengan membuat akun dan melakukan booking di website FORMLAB Tennis, kamu dianggap telah membaca
            dan menyetujui syarat &amp; ketentuan berikut.
        </p>

        <h2>1. Layanan</h2>
        <p>
            FORMLAB Tennis menyediakan kelas latihan tenis di Samarinda. Harga kelas sudah termasuk sewa lapangan,
            raket, bola, dan coach, kecuali disebutkan lain pada deskripsi kelas.
        </p>

        <h2>2. Akun member</h2>
        <ul>
            <li>Gunakan nama asli dan email aktif saat mendaftar.</li>
            <li>Kamu bertanggung jawab menjaga kerahasiaan password akunmu.</li>
            <li>FORMLAB berhak menonaktifkan atau menghapus akun yang dipakai untuk spam, penipuan, atau penyalahgunaan sistem.</li>
        </ul>

        <h2>3. Booking</h2>
        <ul>
            <li>Booking dibuat lewat menu <b>Classes</b> dengan memilih paket, jumlah peserta, dan jadwal.</li>
            <li>Slot jadwal ditahan selama <b>15 menit</b>. Jika belum dibayar dalam waktu itu, booking otomatis dibatalkan.</li>
            <li>Booking dianggap <b>terkonfirmasi</b> setelah pembayaran berhasil.</li>
            <li>Jumlah peserta per jadwal terbatas sesuai kapasitas kelas. Jika jadwal penuh, kamu bisa bergabung ke daftar tunggu.</li>
            <li>Setiap sesi membutuhkan minimal <b>{{ config('formlab.min_participants') }} peserta</b> yang sudah membayar. Jika sampai <b>H-1 ({{ config('formlab.min_check_hours') }} jam sebelum latihan)</b> belum terpenuhi, sesi dipindah ke jadwal lain tanpa biaya.</li>
        </ul>

        <h2>4. Pembayaran</h2>
        <ul>
            <li>Pembayaran diproses oleh <b>Midtrans</b> melalui QRIS, GoPay, atau transfer bank (Virtual Account).</li>
            <li>Harga yang dibayar adalah harga yang tertera saat booking, termasuk potongan kode promo jika ada.</li>
            <li>Bukti pembayaran bisa diunduh di menu <b>My Bookings</b>.</li>
        </ul>

        <h2>5. Pembatalan, pindah jadwal &amp; refund</h2>
        <p>
            Pembatalan dan pindah jadwal untuk booking yang sudah dibayar bisa diajukan paling lambat
            <b>{{ $hours }} jam (H-2)</b> sebelum latihan. Tidak hadir tanpa kabar membuat sesi hangus.
            Aturan lengkap ada di halaman <a href="{{ route('refund') }}">Kebijakan Pembatalan &amp; Refund</a>.
        </p>

        <h2>6. Daftar tunggu</h2>
        <p>
            Jika ada slot kosong, member urutan pertama mendapat giliran yang ditahan selama
            {{ \App\Models\Waitlist::HOLD_MINUTES }} menit. Jika tidak dipakai, giliran berpindah ke urutan berikutnya.
            Daftar tunggu ditutup H-1 sebelum jadwal. Masuk daftar tunggu <b>tidak menjamin</b> mendapat slot.
        </p>

        <h2>7. Perubahan jadwal oleh FORMLAB</h2>
        <p>
            FORMLAB dapat membatalkan atau memindahkan sesi karena cuaca, kondisi lapangan, coach berhalangan,
            atau peserta belum memenuhi minimal {{ config('formlab.min_participants') }} orang pada H-1.
        </p>

        <h2>8. Kehadiran &amp; keselamatan</h2>
        <ul>
            <li>Datang tepat waktu. Keterlambatan tidak menambah durasi sesi.</li>
            <li>Pastikan kondisi badan sehat dan beri tahu coach jika punya cedera atau kondisi tertentu sebelum latihan.</li>
            <li>Tenis adalah olahraga fisik yang memiliki risiko cedera. Ikuti arahan coach selama latihan.</li>
            <li>Gunakan pakaian dan sepatu olahraga yang sesuai.</li>
        </ul>

        <h2>9. Perubahan ketentuan</h2>
        <p>
            Syarat &amp; ketentuan ini dapat diperbarui sewaktu-waktu. Tanggal pembaruan terakhir tercantum di bagian atas halaman ini.
        </p>

        <h2>10. Kontak</h2>
        <p>
            WhatsApp: <a href="{{ \App\Support\Contact::whatsappUrl() }}" target="_blank" rel="noopener">{{ config('formlab.whatsapp_display') }}</a><br>
            Email: <a href="mailto:{{ config('formlab.email') }}">{{ config('formlab.email') }}</a><br>
            Instagram: <a href="https://www.instagram.com/{{ config('formlab.instagram') }}/" target="_blank" rel="noopener">{{ '@' . config('formlab.instagram') }}</a>
        </p>

        <div class="legal-links">
            <a href="{{ route('refund') }}">Kebijakan Pembatalan &amp; Refund</a>
            <a href="{{ route('privacy') }}">Kebijakan Privasi</a>
        </div>
    </div>
</section>
@endsection