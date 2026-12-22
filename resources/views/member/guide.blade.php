@extends('layouts.member')

@section('title', 'Panduan')
@section('subtitle', 'Cara booking, bayar, dan mengatur jadwal latihanmu')

@push('styles')
<style>
    .gd-hero {
        position: relative;
        overflow: hidden;
        margin-bottom: 22px;
        padding: 28px;
        border-radius: 22px;
        border: 1px solid #2a2f28;
        background:
            radial-gradient(circle at 88% 15%, rgba(217, 255, 67, 0.16), transparent 45%),
            linear-gradient(135deg, #141713 0%, #1b2419 100%);
    }

    .gd-hero small {
        color: #d9ff43;
        font-size: 12px;
        font-weight: 700;
        letter-spacing: 2px;
    }

    .gd-hero h2 {
        margin: 8px 0 6px;
        color: #ffffff;
        font-size: 26px;
    }

    .gd-hero p {
        max-width: 560px;
        margin: 0 0 16px;
        color: #b9c2b5;
        line-height: 1.6;
    }

    .gd-tours {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }
    /* Tombol tur: hijau = belum dilihat */
    .gd-tours a {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 9px 14px;
        border-radius: 11px;
        border: 1px solid #d9ff43;
        background: #d9ff43;
        color: #10110f;
        font-size: 13px;
        font-weight: 700;
        text-decoration: none;
        transition:
            transform 0.12s ease,
            background 0.15s ease,
            border-color 0.15s ease;
    }

    .gd-tours a:hover {
        background: #e6ff7a;
    }

    /* Saat ditekan: mengecil sedikit + warna lebih gelap */
    .gd-tours a:active {
        transform: scale(0.95);
        background: #b8ed43;
        border-color: #b8ed43;
    }

    /* Tur yang sudah dilihat: gelap + tanda centang */
    .gd-tours a.is-done {
        border-color: #343b31;
        background: #20241e;
        color: #c3cbbf;
        font-weight: 600;
    }

    .gd-tours a.is-done:hover {
        border-color: #4a5240;
        background: #262b24;
    }

    .gd-tours a.is-done:active {
        background: #30362d;
    }

    .gd-tours a.is-done .gd-done {
        padding: 2px 8px;
        border-radius: 999px;
        background: rgba(217, 255, 67, 0.12);
        color: #d9ff43;
        font-size: 11px;
        font-weight: 700;
    }
    .gd-tours a {
        border-color: #d9ff43;
        background: #d9ff43;
        color: #10110f;
    }

    .gd-title {
        margin: 26px 0 12px;
        color: #ffffff;
        font-size: 18px;
    }

    .gd-steps {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 12px;
    }

    .gd-step {
        position: relative;
        padding: 18px;
        border-radius: 18px;
        border: 1px solid #2a2f28;
        background: #171a16;
    }

    .gd-step b {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 30px;
        height: 30px;
        margin-bottom: 10px;
        border-radius: 10px;
        background: #d9ff43;
        color: #10110f;
        font-size: 14px;
    }

    .gd-step h4 {
        margin: 0 0 6px;
        color: #ffffff;
        font-size: 15px;
    }

    .gd-step p {
        margin: 0;
        color: #a9b2a5;
        font-size: 13px;
        line-height: 1.6;
    }

    .gd-faq {
        display: grid;
        gap: 10px;
    }

    .gd-faq details {
        border-radius: 16px;
        border: 1px solid #2a2f28;
        background: #171a16;
    }

    .gd-faq summary {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 16px 18px;
        color: #f2f5ef;
        font-size: 15px;
        font-weight: 600;
        list-style: none;
        cursor: pointer;
    }

    .gd-faq summary::-webkit-details-marker {
        display: none;
    }

    .gd-faq summary::after {
        content: "+";
        flex-shrink: 0;
        color: #d9ff43;
        font-size: 20px;
        line-height: 1;
    }

    .gd-faq details[open] summary::after {
        content: "−";
    }

    .gd-faq .gd-answer {
        padding: 0 18px 16px;
        color: #b9c2b5;
        font-size: 14px;
        line-height: 1.7;
    }

    .gd-faq .gd-answer ul {
        margin: 6px 0 0;
        padding-left: 20px;
    }

    .gd-faq .gd-answer li {
        margin-bottom: 4px;
    }

    .gd-faq .gd-answer b {
        color: #ffffff;
    }

    .gd-contact {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        margin-top: 26px;
        padding: 20px;
        border-radius: 18px;
        border: 1px solid #1f6f43;
        background: #102318;
    }

    .gd-contact b {
        display: block;
        color: #ffffff;
        font-size: 16px;
    }

    .gd-contact small {
        color: #9fc7ad;
        font-size: 13px;
    }

    .gd-contact a.gd-wa {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 11px 16px;
        border-radius: 12px;
        background: #25d366;
        color: #0b1f12;
        font-weight: 800;
        text-decoration: none;
    }

    .gd-legal {
        display: flex;
        flex-wrap: wrap;
        gap: 8px 18px;
        margin-top: 16px;
        font-size: 13px;
    }

    .gd-legal a {
        color: #a9b2a5;
    }

    .gd-legal a:hover {
        color: #d9ff43;
    }

    @media (max-width: 1100px) {
        .gd-steps {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 600px) {
        .gd-hero {
            padding: 22px 18px;
        }

        .gd-hero h2 {
            font-size: 21px;
        }

        .gd-steps {
            grid-template-columns: 1fr;
        }

        .gd-tours a {
            flex: 1;
            justify-content: center;
        }
    }
</style>
@endpush

@section('content')
    <section class="gd-hero">
        <small>PANDUAN &amp; BANTUAN</small>
        <h2>Cara Pakai FORMLAB 🎾</h2>
        <p>Semua yang perlu kamu tahu untuk booking kelas, membayar, dan mengatur jadwal latihan. Mau dipandu langsung di halamannya? Pilih tur di bawah ini.</p>

        @php
            // Tur yang sudah pernah diselesaikan / dilewati member ini.
            $toursDone = auth()->user()->tours_done ?? [];
            $tourLinks = [
                'dashboard' => ['url' => route('member.dashboard') . '?tour=dashboard', 'icon' => 'fa-route', 'label' => 'Tur Dashboard'],
                'classes'   => ['url' => route('member.classes') . '?tour=classes', 'icon' => 'fa-calendar-days', 'label' => 'Tur Cara Memilih Jadwal'],
            ];
        @endphp

        <div class="gd-tours">
            @foreach ($tourLinks as $key => $tour)
                @php $done = in_array($key, $toursDone, true); @endphp
                <a href="{{ $tour['url'] }}" class="{{ $done ? 'is-done' : '' }}">
                    <i class="fa-solid {{ $done ? 'fa-circle-check' : $tour['icon'] }}"></i>
                    {{ $tour['label'] }}
                    @if ($done)
                        <span class="gd-done">Sudah dilihat</span>
                    @endif
                </a>
            @endforeach
        </div>
    </section>

    <h3 class="gd-title">Booking dalam 4 langkah</h3>
    <div class="gd-steps">
        <div class="gd-step">
            <b>1</b>
            <h4>Pilih kelas</h4>
            <p>Buka menu <strong>Classes</strong>, lihat kalender jadwal, lalu klik <strong>Book kelas ini</strong>.</p>
        </div>
        <div class="gd-step">
            <b>2</b>
            <h4>Atur paket &amp; jadwal</h4>
            <p>Pilih paket (per pertemuan, 4 sesi, atau 6 sesi), jumlah peserta, lalu klik tanggal dan jam latihan.</p>
        </div>
        <div class="gd-step">
            <b>3</b>
            <h4>Bayar dalam 15 menit</h4>
            <p>Klik <strong>Lanjut ke Pembayaran</strong>, lalu bayar lewat QRIS, GoPay, atau transfer bank (Virtual Account).</p>
        </div>
        <div class="gd-step">
            <b>4</b>
            <h4>Datang latihan</h4>
            <p>Booking otomatis terkonfirmasi. Kami kirim email pengingat sehari sebelum jadwal latihanmu.</p>
        </div>
    </div>

    <h3 class="gd-title">Pertanyaan yang sering ditanyakan</h3>
    <div class="gd-faq">
        <details open>
            <summary>Metode pembayaran apa saja yang bisa dipakai?</summary>
            <div class="gd-answer">
                Pembayaran diproses aman oleh <b>Midtrans</b>:
                <ul>
                    <li><b>QRIS</b>: scan dengan aplikasi e-wallet atau m-banking apa saja.</li>
                    <li><b>GoPay</b>.</li>
                    <li><b>Transfer bank (Virtual Account)</b>: pilih bank yang tersedia di halaman pembayaran.</li>
                </ul>
            </div>
        </details>

        <details>
            <summary>Kenapa ada batas waktu 15 menit?</summary>
            <div class="gd-answer">
                Slot jadwal kami tahan khusus untukmu selama 15 menit. Kalau belum dibayar sampai waktunya habis, booking otomatis dibatalkan supaya slotnya bisa dipakai member lain. Kamu bisa booking ulang kapan saja.
            </div>
        </details>

        <details>
            <summary>Di mana melihat status booking dan bukti bayar?</summary>
            <div class="gd-answer">
                Buka menu <b>My Bookings</b>. Di sana ada status setiap booking (menunggu bayar, aktif, selesai, dibatalkan). Booking yang sudah lunas punya tombol <b>Unduh Bukti Bayar</b> (PDF).
            </div>
        </details>

        <details>
            <summary>Bagaimana cara membatalkan atau pindah jadwal?</summary>
            <div class="gd-answer">
                Booking yang <b>belum dibayar</b> bisa kamu batalkan sendiri lewat tombol <b>Cancel Booking</b> di halaman pembayaran.
                Untuk booking yang <b>sudah lunas</b>:
                <ul>
                    <li>Batal / pindah jadwal <b>minimal {{ config('formlab.cancel_hours') }} jam (H-2)</b> sebelum latihan: refund penuh atau pindah jadwal gratis.</li>
                    <li>Kurang dari {{ config('formlab.cancel_hours') }} jam: tidak bisa refund maupun pindah jadwal.</li>
                    <li>Tidak hadir tanpa kabar: sesi hangus.</li>
                    <li>Sesi dibatalkan FORMLAB (hujan, lapangan, coach berhalangan): pindah jadwal gratis.</li>
                </ul>
                Ajukan lewat tombol <b>Pindah Jadwal / Refund</b> di My Bookings, atau chat admin.
                <a href="{{ route('refund') }}" target="_blank" style="color:#d9ff43">Baca aturan lengkapnya</a>.
            </div>
        </details>

        <details>
            <summary>Jadwal yang kuinginkan penuh. Apa yang bisa kulakukan?</summary>
            <div class="gd-answer">
                Klik jadwal yang penuh, lalu pilih <b>Gabung daftar tunggu</b>. Kalau ada slot kosong:
                <ul>
                    <li>Member urutan pertama mendapat email <b>"Giliranmu!"</b>.</li>
                    <li>Slot ditahan khusus untukmu selama <b>15 menit</b>. Segera booking dan bayar.</li>
                    <li>Kalau waktunya habis, giliran pindah ke urutan berikutnya.</li>
                </ul>
                Daftar tunggu ditutup sehari (H-1) sebelum jadwal dimulai.
            </div>
        </details>
        
        <details id="level">
            <summary>Apa itu level member dan bagaimana cara naik level?</summary>
            <div class="gd-answer">
                Setiap sesi latihan yang sudah kamu jalani menaikkan levelmu:
                <ul>
                    @foreach (\App\Support\MemberLevel::LEVELS as $item)
                        <li>
                            {{ $item['icon'] }} <b>{{ $item['label'] }}</b>:
                            {{ $item['sessions'] === 0 ? 'saat daftar akun' : $item['sessions'] . ' sesi' }}
                            @if ($item['discount'] > 0)
                                · hadiah <b>voucher diskon {{ $item['discount'] }}%</b>
                            @endif
                        </li>
                    @endforeach
                </ul>
                Beli <b>paket 6 sesi</b> langsung membuatmu naik ke level <b>Rally</b>.
                Voucher berlaku {{ \App\Support\MemberLevel::VOUCHER_DAYS }} hari, sekali pakai, maks. potongan
                Rp{{ number_format(\App\Support\MemberLevel::VOUCHER_MAX_DISCOUNT, 0, ',', '.') }}, dan hanya diberikan saat pertama kali mencapai level itu.
                <br><br>
                Jaga levelmu dengan latihan minimal sekali setiap <b>{{ \App\Support\MemberLevel::INACTIVE_DAYS }} hari</b>.
                Kalau lewat, level turun satu tingkat (ada email peringatan di hari ke-{{ \App\Support\MemberLevel::WARNING_DAYS }}).
                Levelmu tidak turun selama kamu masih punya jadwal yang sudah dibayar, termasuk jadwal yang dipindah oleh FORMLAB.
                Setelah turun, cukup latihan lagi 1x untuk kembali ke level sesuai jumlah sesimu.
            </div>
        </details>

        <details>
            <summary>Bagaimana cara memakai kode promo?</summary>
            <div class="gd-answer">
                Di halaman booking, ketik kode di kolom <b>Kode promo</b> lalu klik <b>Pakai</b>. Potongan harga langsung terlihat di total sebelum kamu membayar.
            </div>
        </details>

        <details>
            <summary>Apa bedanya paket per pertemuan, 4 sesi, dan 6 sesi?</summary>
            <div class="gd-answer">
                <b>Per pertemuan</b>: bayar untuk 1 jadwal. <b>Paket 4 / 6 sesi</b>: pilih 4 atau 6 jadwal sekaligus dengan harga yang lebih hemat. Semua jadwalnya dipilih saat booking.
            </div>
        </details>

        <details>
            <summary>Bagaimana mengganti nama, foto, atau password?</summary>
            <div class="gd-answer">
                Klik nama / foto profilmu di pojok kanan atas untuk membuka <b>Profil Saya</b>. Lupa password? Klik <b>Lupa password</b> di halaman login, lalu ikuti link yang dikirim ke emailmu.
            </div>
        </details>
    </div>

    <div class="gd-contact">
        <div>
            <b>💬 Masih bingung atau butuh bantuan?</b>
            <small>Chat admin FORMLAB lewat WhatsApp: {{ config('formlab.whatsapp_display') }}</small>
        </div>
        <a href="{{ \App\Support\Contact::whatsappUrl('Halo Admin FORMLAB, saya mau bertanya.') }}" class="gd-wa" target="_blank" rel="noopener">
            <i class="fa-brands fa-whatsapp"></i> Chat Admin
        </a>
    </div>

    <div class="gd-legal">
        <a href="{{ route('terms') }}" target="_blank">Syarat &amp; Ketentuan</a>
        <a href="{{ route('refund') }}" target="_blank">Kebijakan Pembatalan &amp; Refund</a>
        <a href="{{ route('privacy') }}" target="_blank">Kebijakan Privasi</a>
    </div>
@endsection