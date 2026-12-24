@extends('layouts.member')

@section('title', 'My Bookings')
@section('subtitle', 'Lihat, cari, dan pantau semua booking kelas tenis kamu')

@section('content')
    @if (session('success'))
        <div class="m-alert ok">{{ session('success') }}</div>
    @endif
@php
    $statusInfo = [
        'pending'   => ['Menunggu', 'fa-hourglass-half', 'amber'],
        'confirmed' => ['Aktif', 'fa-circle-check', 'lime'],
        'completed' => ['Selesai', 'fa-flag-checkered', 'blue'],
        'cancelled' => ['Dibatalkan', 'fa-circle-xmark', 'red'],
    ];
    $payInfo = [
        'paid'    => ['Lunas', 'lime'],
        'unpaid'  => ['Belum bayar', 'amber'],
        'pending' => ['Menunggu bayar', 'amber'],
        'expired' => ['Kedaluwarsa', 'red'],
        'cancelled' => ['Dibatalkan', 'red'],
        'failed'  => ['Gagal', 'red'],
    ];
    $today = now('Asia/Makassar')->format('Y-m-d');
@endphp

{{-- ================= RINGKASAN ================= --}}
<div class="mb-stats">
    <div class="m-card mb-stat"><span class="mb-ic"><i class="fa-solid fa-calendar"></i></span><div><small>Total booking</small><b>{{ $stats['total'] }}</b></div></div>
    <div class="m-card mb-stat"><span class="mb-ic lime"><i class="fa-solid fa-circle-check"></i></span><div><small>Aktif</small><b>{{ $stats['active'] }}</b></div></div>
    <div class="m-card mb-stat"><span class="mb-ic amber"><i class="fa-solid fa-hourglass-half"></i></span><div><small>Menunggu bayar</small><b>{{ $stats['unpaid'] }}</b></div></div>
    <div class="m-card mb-stat"><span class="mb-ic blue"><i class="fa-solid fa-wallet"></i></span><div><small>Lunas</small><b>{{ $stats['paid'] }}</b></div></div>
</div>

{{-- ================= FILTER ================= --}}
<form action="{{ route('member.bookings.index') }}" method="GET" class="mb-filter">
    <div class="mb-chips">
        @foreach (['' => 'Semua', 'pending' => 'Menunggu', 'confirmed' => 'Aktif', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan'] as $value => $label)
            <button type="submit" name="status" value="{{ $value }}" class="{{ (string) request('status') === (string) $value ? 'on' : '' }}">{{ $label }}</button>
        @endforeach
    </div>
    <div class="mb-search">
        <i class="fa-solid fa-magnifying-glass"></i>
        <input type="text" name="search" placeholder="Cari nama kelas…" value="{{ request('search') }}">
        @if (request('search') || request('status'))
            <a href="{{ route('member.bookings.index') }}" class="mb-reset" title="Reset"><i class="fa-solid fa-xmark"></i></a>
        @endif
    </div>
</form>

{{-- ================= DAFTAR BOOKING ================= --}}
@forelse ($bookings as $booking)
    @php
        $firstSchedule = $booking->schedules->sortBy('schedule_date')->first();
        $color   = $firstSchedule?->tennisClass?->color ?? '#b8ed43';
        $status  = $statusInfo[$booking->status] ?? [ucfirst($booking->status), 'fa-circle', 'grey'];
        $pay     = $payInfo[$booking->payment_status] ?? [ucfirst((string) $booking->payment_status), 'grey'];
        $package = \App\Models\TennisClass::PACKAGES[$booking->payment_method]['label'] ?? 'Per Meeting';
        $total   = $booking->schedules->count();
        $done    = $booking->schedules->filter(fn ($s) => $s->schedule_date->format('Y-m-d') < $today)->count();
    @endphp

    <article class="m-card mb-card" style="--c: {{ $color }}">
        <div class="mb-top">
            <div class="mb-title">
                <span class="mb-dot"></span>
                <div>
                    <h2>{{ $booking->class_name }}</h2>
                    <span class="mb-id">Booking #{{ $booking->id }} · dibuat {{ $booking->created_at->locale('id')->translatedFormat('d M Y') }}</span>
                </div>
            </div>
            <div class="mb-badges">
                <span class="mb-badge {{ $status[2] }}"><i class="fa-solid {{ $status[1] }}"></i> {{ $status[0] }}</span>
                <span class="mb-badge {{ $pay[1] }} soft"><i class="fa-solid fa-wallet"></i> {{ $pay[0] }}</span>
            </div>
        </div>

        <div class="mb-info">
            <div><small>Paket</small><b>{{ $package }}</b></div>
            <div>
                <small>Peserta</small>
                <b>{{ $booking->participants ?? 1 }} orang</b>
                @if ($booking->rackets > 0)
                    <small>🎾 pinjam {{ $booking->rackets }} raket</small>
                @endif
            </div>
            <div><small>Sesi</small><b>{{ $done }}/{{ $total ?: ($booking->total_sessions ?? 1) }} selesai</b></div>
            <div><small>Total</small><b class="mb-price">Rp{{ number_format($booking->total_price, 0, ',', '.') }}</b></div>
        </div>

        @if ($total)
            <div class="mb-progress"><span style="width: {{ $total ? round($done / $total * 100) : 0 }}%"></span></div>

            <div class="mb-sessions">
                @foreach ($booking->schedules->sortBy(fn ($s) => $s->schedule_date->format('Y-m-d') . $s->start_time) as $schedule)
                    @php $isPast = $schedule->schedule_date->format('Y-m-d') < $today; @endphp
                    <div class="mb-session {{ $isPast ? 'past' : '' }}">
                        <div class="mb-date">
                            <small>{{ $schedule->schedule_date->locale('id')->translatedFormat('D') }}</small>
                            <b>{{ $schedule->schedule_date->format('d') }}</b>
                            <small>{{ $schedule->schedule_date->locale('id')->translatedFormat('M') }}</small>
                        </div>
                        <div class="mb-sdetail">
                            <b>{{ substr($schedule->start_time, 0, 5) }}–{{ substr($schedule->end_time, 0, 5) }} WITA</b>
                            <span>
                                <i class="fa-solid fa-location-dot"></i> {{ $schedule->location->name ?? 'Lokasi belum tersedia' }}
                                @if ($schedule->location?->google_maps_link)
                                    · <a href="{{ $schedule->location->google_maps_link }}" target="_blank" rel="noopener">Maps ↗</a>
                                @endif
                            </span>
                        </div>
                        @if ($isPast)
                            <span class="mb-done"><i class="fa-solid fa-check"></i></span>
                        @endif
                    </div>
                @endforeach
            </div>
        @else
            <p class="mb-empty-sessions">Belum ada jadwal pertemuan.</p>
        @endif

        @if ($booking->isHeldForAdmin())
            {{-- Kelas privat: slot ditahan sambil chat admin --}}
            <div class="mb-actions mb-hold">
                <span>
                    <i class="fa-solid fa-lock"></i>
                    Slot ditahan sampai <b>{{ $booking->hold_until->timezone('Asia/Makassar')->format('H:i') }} WITA</b>.
                    Chat admin, lalu bayar sebelum waktu habis. Tidak jadi? Batalkan supaya slot kembali.
                </span>
                <div class="mb-btns">
                    <a href="{{ \App\Support\Contact::whatsappUrl(\App\Http\Controllers\Member\BookingController::privateWhatsappText($booking)) }}"
                       class="m-btn mb-wa" target="_blank" rel="noopener">
                        <i class="fa-brands fa-whatsapp"></i> Chat admin
                    </a>
                    <a href="{{ route('member.booking.payment', $booking->id) }}" class="m-btn lime">Bayar <i class="fa-solid fa-arrow-right"></i></a>
                    <form method="POST" action="{{ route('member.booking.cancel', $booking->id) }}" data-confirm="Batalkan booking ini? Slot akan dilepas.">
                        @csrf
                        <button type="submit" class="m-btn"><i class="fa-solid fa-xmark"></i> Batal</button>
                    </form>
                </div>
            </div>
        @elseif ($booking->payment_status !== 'paid' && $booking->status === 'pending')
            <div class="mb-actions">
                <span><i class="fa-solid fa-circle-info"></i> Selesaikan pembayaran supaya slot kamu tidak dilepas.</span>
                <a href="{{ route('member.booking.payment', $booking->id) }}" class="m-btn lime">Bayar sekarang <i class="fa-solid fa-arrow-right"></i></a>
            </div>
        @endif

        @if ($booking->payment_status === 'paid')
            <div class="mb-actions">
                <span><i class="fa-solid fa-circle-check"></i> Pembayaran lunas.</span>
                <div class="mb-btns">
                    @if ($booking->status !== 'cancelled' && $done < $total)
                        {{-- Ajukan pindah jadwal / refund lewat WhatsApp admin (pesan sudah terisi nomor booking) --}}
                        <a href="{{ \App\Support\Contact::whatsappUrl('Halo Admin FORMLAB, saya mau mengajukan pindah jadwal / refund untuk Booking #' . $booking->id . ' (' . $booking->class_name . ').') }}"
                           class="m-btn mb-wa" target="_blank" rel="noopener">
                            <i class="fa-brands fa-whatsapp"></i>
                            Pindah Jadwal / Refund
                        </a>
                    @endif
                    <a href="{{ route('member.booking.receipt', $booking->id) }}" class="m-btn">
                        <i class="fa-solid fa-file-arrow-down"></i>
                        Unduh Bukti Bayar
                    </a>
                </div>
            </div>
            @if ($booking->status !== 'cancelled' && $done < $total)
                <p class="mb-policy">
                    Pindah jadwal / refund paling lambat {{ config('formlab.cancel_hours') }} jam sebelum latihan.
                    <a href="{{ route('refund') }}" target="_blank">Lihat aturannya</a>
                </p>
            @endif
        @endif

    </article>
@empty
    <div class="m-card mb-empty">
        <span class="mb-empty-ic"><i class="fa-solid fa-calendar-plus"></i></span>
        <h2>Belum ada booking</h2>
        <p>{{ request('search') || request('status') ? 'Tidak ada booking yang cocok dengan pencarianmu.' : 'Yuk pilih jadwal latihan pertamamu!' }}</p>
        <a href="{{ route('member.classes') }}" class="m-btn lime">Lihat jadwal kelas <i class="fa-solid fa-arrow-right"></i></a>
    </div>
@endforelse

@if ($bookings->hasPages())
    <div class="mb-pages">
        @if ($bookings->onFirstPage())
            <span class="m-btn disabled"><i class="fa-solid fa-arrow-left"></i> Sebelumnya</span>
        @else
            <a href="{{ $bookings->previousPageUrl() }}" class="m-btn"><i class="fa-solid fa-arrow-left"></i> Sebelumnya</a>
        @endif
        <span class="mb-pageinfo">Halaman {{ $bookings->currentPage() }} dari {{ $bookings->lastPage() }}</span>
        @if ($bookings->hasMorePages())
            <a href="{{ $bookings->nextPageUrl() }}" class="m-btn">Berikutnya <i class="fa-solid fa-arrow-right"></i></a>
        @else
            <span class="m-btn disabled">Berikutnya <i class="fa-solid fa-arrow-right"></i></span>
        @endif
    </div>
@endif
@endsection

@push('styles')
<style>
    .mb-stats {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 14px;
        margin-bottom: 20px;
    }

    .mb-stat {
        display: flex;
        gap: 13px;
        align-items: center;
        padding: 16px;
    }

    .mb-stat small {
        display: block;
        font-size: 11.5px;
        color: var(--muted);
        margin-bottom: 3px;
    }

    .mb-stat b {
        font-size: 22px;
    }

    .mb-ic {
        width: 42px;
        height: 42px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: var(--soft);
        color: #cfd5c8;
        flex: 0 0 42px;
    }

    .mb-ic.lime {
        background: #24300d;
        color: var(--lime);
    }

    .mb-ic.amber {
        background: #33280e;
        color: #fbbf24;
    }

    .mb-ic.blue {
        background: #10263a;
        color: #7dd3fc;
    }

    .mb-filter {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
        margin-bottom: 18px;
    }

    .mb-chips {
        display: flex;
        gap: 6px;
        flex-wrap: wrap;
    }

    .mb-chips button {
        padding: 9px 15px;
        border-radius: 999px;
        border: 1px solid var(--line);
        background: var(--card);
        color: #cfd5c8;
        font-family: inherit;
        font-weight: 700;
        font-size: 12.5px;
        cursor: pointer;
    }

    .mb-chips button.on {
        background: var(--lime);
        border-color: var(--lime);
        color: #171916;
    }

    .mb-search {
        display: flex;
        align-items: center;
        background: var(--card);
        border: 1px solid var(--line);
        border-radius: 12px;
        min-width: 260px;
    }

    .mb-search:focus-within {
        border-color: var(--lime);
    }

    .mb-search > i {
        width: 40px;
        text-align: center;
        color: #6f776a;
    }

    .mb-search input {
        flex: 1;
        background: transparent;
        border: 0;
        outline: 0;
        color: #fff;
        font-family: inherit;
        font-size: 13.5px;
        padding: 11px 10px 11px 0;
    }

    .mb-reset {
        width: 36px;
        text-align: center;
        color: #8b9283;
    }

    .mb-card {
        padding: 20px 22px;
        margin-bottom: 16px;
        position: relative;
        overflow: hidden;
    }

    .mb-card::before {
        content: "";
        position: absolute;
        left: 0;
        top: 0;
        bottom: 0;
        width: 5px;
        background: var(--c);
    }

    .mb-top {
        display: flex;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
        margin-bottom: 16px;
    }

    .mb-title {
        display: flex;
        gap: 12px;
        align-items: center;
    }

    .mb-dot {
        width: 12px;
        height: 12px;
        border-radius: 50%;
        background: var(--c);
        box-shadow: 0 0 0 4px color-mix(in srgb, var(--c) 25%, transparent);
        flex: 0 0 12px;
    }

    .mb-title h2 {
        font-size: 18px;
    }

    .mb-id {
        font-size: 11.5px;
        color: var(--muted);
    }

    .mb-badges {
        display: flex;
        gap: 6px;
        flex-wrap: wrap;
        align-items: flex-start;
    }

    .mb-badge {
        font-size: 11.5px;
        font-weight: 800;
        padding: 6px 11px;
        border-radius: 999px;
        display: inline-flex;
        gap: 6px;
        align-items: center;
    }

    .mb-badge.lime {
        background: var(--lime);
        color: #171916;
    }

    .mb-badge.amber {
        background: #fbbf24;
        color: #1c1500;
    }

    .mb-badge.blue {
        background: #7dd3fc;
        color: #082233;
    }

    .mb-badge.red {
        background: #ff8f8f;
        color: #2b0707;
    }

    .mb-badge.grey {
        background: #3a3f37;
        color: #ddd;
    }

    .mb-badge.soft.lime {
        background: #24300d;
        color: var(--lime);
    }

    .mb-badge.soft.amber {
        background: #33280e;
        color: #fbbf24;
    }

    .mb-badge.soft.red {
        background: #2a1416;
        color: #ff9d9d;
    }

    .mb-info {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 10px;
        margin-bottom: 14px;
    }

    .mb-info div {
        background: var(--soft);
        border-radius: 12px;
        padding: 11px 13px;
    }

    .mb-info small {
        display: block;
        font-size: 10.5px;
        color: var(--muted);
        margin-bottom: 3px;
    }

    .mb-info b {
        font-size: 13.5px;
    }

    .mb-price {
        color: var(--lime);
    }

    .mb-progress {
        height: 6px;
        border-radius: 3px;
        background: #262a22;
        margin-bottom: 14px;
        overflow: hidden;
    }

    .mb-progress span {
        display: block;
        height: 100%;
        background: var(--c);
        border-radius: 3px;
    }

    .mb-sessions {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
        gap: 10px;
    }

    .mb-session {
        display: flex;
        gap: 12px;
        align-items: center;
        border: 1px solid var(--line);
        border-radius: 12px;
        padding: 10px;
        position: relative;
    }

    .mb-session.past {
        opacity: .5;
    }

    .mb-date {
        width: 52px;
        border-radius: 10px;
        background: color-mix(in srgb, var(--c) 20%, #121411);
        text-align: center;
        padding: 6px 0;
        flex: 0 0 52px;
    }

    .mb-date small {
        display: block;
        font-size: 9.5px;
        color: #cfd5c8;
        text-transform: uppercase;
        letter-spacing: .5px;
    }

    .mb-date b {
        font-size: 19px;
        line-height: 1.15;
        display: block;
    }

    .mb-sdetail b {
        font-size: 13px;
        display: block;
    }

    .mb-sdetail span {
        font-size: 11.5px;
        color: var(--muted);
    }

    .mb-sdetail a {
        color: var(--lime);
        font-weight: 700;
    }

    .mb-done {
        position: absolute;
        top: 8px;
        right: 10px;
        color: var(--lime);
        font-size: 12px;
    }

    .mb-empty-sessions {
        color: var(--muted);
        font-size: 13px;
    }

    .mb-actions {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
        margin-top: 16px;
        padding-top: 14px;
        border-top: 1px solid var(--line);
    }

    .mb-actions span {
        font-size: 12.5px;
        color: #fbbf24;
    }

    .mb-btns {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }

    .mb-wa {
        border-color: #1f6f43;
        background: #133322;
        color: #7ef0a8;
    }

    .mb-wa:hover {
        border-color: #25d366;
    }

    .mb-wa i {
        font-size: 15px;
    }

    .mb-hold {
        padding: 14px;
        border: 1px solid #3b3557;
        border-radius: 12px;
        background: #1a1824;
    }

    .mb-hold span {
        flex: 1 1 260px;
        color: #c4b5fd;
        line-height: 1.5;
    }

    .mb-hold span b {
        color: #ffffff;
    }

    .mb-hold form {
        margin: 0;
    }

    .mb-policy {
        margin: 10px 0 0;
        color: #888f81;
        font-size: 12px;
    }

    .mb-policy a {
        color: #b8ed43;
        font-weight: 700;
    }

    .mb-empty {
        text-align: center;
        padding: 50px 20px;
    }

    .mb-empty-ic {
        width: 70px;
        height: 70px;
        border-radius: 50%;
        background: #24300d;
        color: var(--lime);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 26px;
        margin-bottom: 14px;
    }

    .mb-empty h2 {
        font-size: 19px;
        margin-bottom: 6px;
    }

    .mb-empty p {
        color: var(--muted);
        margin-bottom: 18px;
        font-size: 13.5px;
    }

    .mb-pages {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        margin-top: 8px;
    }

    .mb-pageinfo {
        font-size: 12.5px;
        color: var(--muted);
    }

    .m-btn.disabled {
        opacity: .35;
        pointer-events: none;
    }

    @media (max-width: 1000px) {
        .mb-stats {
            grid-template-columns: repeat(2, 1fr);
        }

        .mb-info {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    @media (max-width: 600px) {
        .mb-search {
            min-width: 0;
            width: 100%;
        }

        .mb-stat b {
            font-size: 19px;
        }

        .mb-pageinfo {
            display: none;
        }
    }
</style>
@endpush