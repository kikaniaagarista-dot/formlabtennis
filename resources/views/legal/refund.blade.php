@extends('layouts.app')

@section('title', 'Kebijakan Pembatalan & Refund')

@php
    $hours = config('formlab.cancel_hours');
    $wa = \App\Support\Contact::whatsappUrl('Halo Admin FORMLAB, saya mau mengajukan pembatalan / pindah jadwal. Nomor booking: #');
@endphp

@section('content')
<link rel="stylesheet" href="{{ asset('css/legal.css') }}?v={{ md5_file(public_path('css/legal.css')) }}">

<section class="legal-page">
    <div class="legal-card">
        <p class="legal-label">FORMLAB TENNIS</p>
        <h1>Kebijakan Pembatalan &amp; Refund</h1>
        <p class="legal-date">Terakhir diperbarui: 18 Desember 2026</p>

        <p>
            Kebijakan ini menjelaskan apa yang terjadi jika kamu membatalkan booking, ingin pindah jadwal,
            tidak hadir, atau jika FORMLAB yang membatalkan sesi latihan.
        </p>

        <h2>1. Ringkasan aturan</h2>
        <table class="legal-table">
            <tr>
                <th>Kondisi</th>
                <th>Hasilnya</th>
            </tr>
            <tr>
                <td>Booking <b>belum dibayar</b></td>
                <td>Bisa dibatalkan sendiri kapan saja. Otomatis batal jika tidak dibayar dalam 15 menit.</td>
            </tr>
            <tr>
                <td>Sudah bayar, dibatalkan <b>minimal {{ $hours }} jam (H-2)</b> sebelum latihan</td>
                <td>Refund penuh</td>
            </tr>
            <tr>
                <td>Sudah bayar, minta pindah jadwal <b>minimal {{ $hours }} jam (H-2)</b> sebelum latihan</td>
                <td>Pindah jadwal gratis (sesuai slot yang tersedia)</td>
            </tr>
            <tr>
                <td>Pembatalan / pindah jadwal <b>kurang dari {{ $hours }} jam</b> sebelum latihan</td>
                <td>Tidak bisa refund maupun pindah jadwal</td>
            </tr>
            <tr>
                <td>Tidak hadir tanpa kabar (<i>no-show</i>)</td>
                <td>Sesi hangus, tidak bisa diganti</td>
            </tr>
            <tr>
                <td>Sesi <b>dibatalkan oleh FORMLAB</b> (hujan, lapangan bermasalah, coach berhalangan, atau peserta kurang dari {{ config('formlab.min_participants') }} orang pada H-1)</td>
                <td>Pindah jadwal gratis</td>
            </tr>
        </table>

        <h2>2. Cara mengajukan pembatalan atau pindah jadwal</h2>
        <ol>
            <li>Hubungi admin lewat WhatsApp paling lambat <b>{{ $hours }} jam sebelum</b> jadwal latihan dimulai.</li>
            <li>Sebutkan <b>nomor booking</b> (lihat di menu My Bookings, contoh: Booking #50) dan pilih: refund atau pindah jadwal.</li>
            <li>Untuk pindah jadwal, admin akan memindahkan booking ke jadwal pilihanmu yang masih tersedia. Jadwal baru langsung terlihat di My Bookings dan kami kirim email pemberitahuan.</li>
        </ol>
        <p>Batas waktu dihitung dari waktu pesan WhatsApp kamu diterima.</p>

        <a href="{{ $wa }}" target="_blank" rel="noopener" class="legal-wa">💬 Chat Admin: {{ config('formlab.whatsapp_display') }}</a>

        <h2>3. Proses refund</h2>
        <ul>
            <li>Refund dikirim oleh admin ke rekening bank atau e-wallet atas nama pemesan dalam <b>maksimal 7 hari kerja</b> setelah pengajuan disetujui.</li>
            <li>Jumlah refund sama dengan jumlah yang kamu bayar (setelah potongan kode promo, jika ada).</li>
            <li>Untuk <b>paket 4 / 6 sesi</b>, refund dihitung per sesi yang dibatalkan: total pembayaran dibagi jumlah sesi dalam paket. Sesi yang sudah berjalan atau sudah lewat batas {{ $hours }} jam tidak bisa di-refund.</li>
        </ul>

        <h2>4. Sesi yang dibatalkan oleh FORMLAB</h2>
        <p>
        <p>
            Setiap sesi membutuhkan minimal <b>{{ config('formlab.min_participants') }} peserta</b> yang sudah membayar.
            Jika sampai <b>{{ config('formlab.min_check_hours') }} jam sebelum latihan</b> jumlahnya belum terpenuhi,
            kamu akan mendapat email pemberitahuan dan sesi dipindah ke jadwal lain tanpa biaya.
        </p>
        </p>

        <div class="legal-note">
            Daftar tunggu: jika kamu mendapat slot dari daftar tunggu dan sudah membayar, booking itu mengikuti aturan yang sama seperti booking biasa.
        </div>

        <h2>5. Kontak</h2>
        <p>
            WhatsApp: <a href="{{ \App\Support\Contact::whatsappUrl() }}" target="_blank" rel="noopener">{{ config('formlab.whatsapp_display') }}</a><br>
            Email: <a href="mailto:{{ config('formlab.email') }}">{{ config('formlab.email') }}</a><br>
            Instagram: <a href="https://www.instagram.com/{{ config('formlab.instagram') }}/" target="_blank" rel="noopener">{{ '@' . config('formlab.instagram') }}</a>
        </p>

        <div class="legal-links">
            <a href="{{ route('terms') }}">Syarat &amp; Ketentuan</a>
            <a href="{{ route('privacy') }}">Kebijakan Privasi</a>
        </div>
    </div>
</section>
@endsection