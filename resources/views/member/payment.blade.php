@extends('layouts.app')

@section('title', 'Payment')

@section('content')

@php
    // Mode uji coba: kalau MIDTRANS_ADMIN_ONLY=true, hanya admin yang melihat tombol Pay Now.
    $midtransVisible = ! config('midtrans.admin_only') || auth()->user()?->role === 'admin';
@endphp

<style>
    .payment-page {
        min-height: 100vh;
        background: #101210;
        color: #fff;
        padding: 60px 20px;
    }

    .payment-container {
        max-width: 950px;
        margin: auto;
    }

    .payment-title {
        text-align: center;
        margin-bottom: 35px;
    }

    .payment-title h1 {
        font-size: 32px;
        font-weight: 800;
        color: #b6ff00;
        margin-bottom: 10px;
    }

    .payment-title p {
        color: #aaa;
        font-size: 14px;
    }

    .payment-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 25px;
        align-items: start;
    }

    .payment-card {
        background: #1b1e1b;
        border: 1px solid #303630;
        border-radius: 16px;
        padding: 28px;
    }

    .payment-card h3 {
        color: #b6ff00;
        font-size: 20px;
        margin-bottom: 22px;
    }

    .payment-detail {
        display: flex;
        justify-content: space-between;
        gap: 15px;
        padding: 13px 0;
        border-bottom: 1px solid #343834;
        font-size: 14px;
    }

    .payment-detail span:first-child {
        color: #aaa;
    }

    .payment-detail strong {
        text-align: right;
        overflow-wrap: anywhere;
    }

    .payment-total {
        margin-top: 20px;
        padding: 17px;
        background: #292e25;
        border-radius: 10px;
        display: flex;
        justify-content: space-between;
        gap: 10px;
        font-weight: 800;
    }

    .payment-total strong {
        color: #b6ff00;
        text-align: right;
    }

    .qris-area {
        text-align: center;
    }

    .qris-area img {
        display: block;
        width: 100%;
        max-width: 300px;
        height: auto;
        margin: 0 auto 20px;
        border-radius: 12px;
        background: #fff;
        padding: 10px;
    }

    .qris-placeholder {
        background: #292e25;
        border: 1px dashed #777;
        border-radius: 12px;
        padding: 35px 20px;
        color: #aaa;
        line-height: 1.7;
    }

    .payment-note {
        color: #aaa;
        font-size: 13px;
        line-height: 1.7;
        margin-top: 20px;
        text-align: left;
    }

    .payment-note strong {
        color: #fff;
    }

    .payment-timer {
        margin-bottom: 25px;
        padding: 22px;
        background: #1b1e1b;
        border: 1px solid #b6ff00;
        border-radius: 14px;
        text-align: center;
    }

    .payment-timer h3 {
        color: #b6ff00; ;
        font-size: 17px;
        margin-bottom: 8px;
    }

    .payment-timer p {
        color: #aaa;
        font-size: 13px;
        margin-bottom: 12px;
    }

    .timer-countdown {
        font-size: 38px;
        font-weight: 800;
        color: #ffffff;
        letter-spacing: 3px;
    }

    .timer-expired {
        color: #ff6464;
    }

    /* ===== BOOKING SUKSES ===== */
    .booking-success {
        position: relative;
        overflow: hidden;
        margin-bottom: 25px;
        padding: 38px 28px 30px;
        background:
            radial-gradient(circle at 50% -10%, rgba(182, 255, 0, 0.16), transparent 55%),
            #1b1e1b;
        border: 1px solid rgba(182, 255, 0, 0.55);
        border-radius: 20px;
        text-align: center;
        animation: successFadeUp 0.5s ease both;
    }

    .success-check {
        position: relative;
        width: 84px;
        height: 84px;
        margin: 0 auto 18px;
    }

    .success-check::before,
    .success-check::after {
        content: "";
        position: absolute;
        inset: 0;
        border-radius: 50%;
        border: 2px solid rgba(182, 255, 0, 0.5);
        animation: successRipple 2.4s ease-out infinite;
    }

    .success-check::after {
        animation-delay: 1.2s;
    }

    .success-check-circle {
        position: relative;
        z-index: 1;
        width: 84px;
        height: 84px;
        border-radius: 50%;
        background: #b6ff00;
        box-shadow: 0 0 40px rgba(182, 255, 0, 0.35);
        display: flex;
        align-items: center;
        justify-content: center;
        animation: successPop 0.6s cubic-bezier(.2, 1.4, .4, 1) both;
    }

    .success-check-circle svg {
        width: 42px;
        height: 42px;
    }

    .success-check-circle path {
        stroke-dasharray: 48;
        stroke-dashoffset: 48;
        animation: successDraw 0.5s 0.35s ease forwards;
    }

    .success-badge {
        display: inline-block;
        margin-bottom: 10px;
        padding: 4px 12px;
        border-radius: 999px;
        background: rgba(182, 255, 0, 0.12);
        color: #b6ff00;
        font-size: 11px;
        font-weight: 800;
        letter-spacing: 2px;
    }

    .booking-success h2 {
        color: #fff;
        font-size: 28px;
        font-weight: 800;
        margin-bottom: 6px;
    }

    .success-lead {
        color: #aaa;
        font-size: 14px;
        margin-bottom: 26px;
    }

    /* Tiket jadwal */
    .success-ticket {
        display: flex;
        align-items: stretch;
        max-width: 520px;
        margin: 0 auto 18px;
        background: #232723;
        border: 1px solid #343a34;
        border-radius: 16px;
        text-align: left;
        overflow: hidden;
    }

    .ticket-date {
        flex: 0 0 96px;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 16px 10px;
        background: #b6ff00;
        color: #111;
    }

    .ticket-date .day {
        font-size: 34px;
        font-weight: 900;
        line-height: 1;
    }

    .ticket-date .month {
        margin-top: 4px;
        font-size: 13px;
        font-weight: 800;
        letter-spacing: 2px;
        text-transform: uppercase;
    }

    .ticket-info {
        flex: 1;
        padding: 16px 20px;
        border-left: 2px dashed #3a403a;
    }

    .ticket-info h3 {
        color: #fff !important;
        font-size: 18px !important;
        margin-bottom: 8px !important;
    }

    .ticket-info p {
        display: flex;
        align-items: center;
        gap: 8px;
        color: #c9c9c9;
        font-size: 13px;
        line-height: 1.5;
        margin: 4px 0;
    }

    .ticket-info p span {
        width: 18px;
        text-align: center;
    }

    /* Ringkasan pembayaran */
    .success-receipt {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        max-width: 520px;
        margin: 0 auto 18px;
        border: 1px solid #343a34;
        border-radius: 14px;
        overflow: hidden;
    }

    .receipt-item {
        padding: 12px 10px;
        border-right: 1px solid #343a34;
    }

    .receipt-item:last-child {
        border-right: none;
    }

    .receipt-item small {
        display: block;
        color: #888;
        font-size: 11px;
        letter-spacing: 0.5px;
        margin-bottom: 4px;
    }

    .receipt-item strong {
        color: #fff;
        font-size: 14px;
    }

    .receipt-item strong.accent {
        color: #b6ff00;
    }

    .success-email {
        color: #9a9a9a;
        font-size: 13px;
        margin-bottom: 24px;
    }

    .success-email strong {
        color: #ddd;
    }

    .success-actions {
        display: flex;
        justify-content: center;
        gap: 12px;
        flex-wrap: wrap;
    }

    .success-actions a {
        padding: 13px 24px;
        border-radius: 12px;
        font-weight: 800;
        font-size: 14px;
        text-decoration: none;
        transition: 0.2s ease;
    }

    .success-primary {
        background: #b6ff00;
        color: #111 !important;
    }

    .success-primary:hover {
        background: #d0ff55;
        transform: translateY(-2px);
    }

    .success-secondary {
        border: 1px solid #3f463f;
        color: #fff !important;
    }

    .success-secondary:hover {
        border-color: #b6ff00;
        color: #b6ff00 !important;
    }

    @keyframes successFadeUp {
        from { opacity: 0; transform: translateY(14px); }
        to   { opacity: 1; transform: translateY(0); }
    }

    @keyframes successPop {
        from { transform: scale(0.4); opacity: 0; }
        to   { transform: scale(1); opacity: 1; }
    }

    @keyframes successDraw {
        to { stroke-dashoffset: 0; }
    }

    @keyframes successRipple {
        from { transform: scale(1); opacity: 0.8; }
        to   { transform: scale(1.7); opacity: 0; }
    }

    @media (max-width: 600px) {
        .booking-success { padding: 30px 16px 24px; }
        .booking-success h2 { font-size: 23px; }
        .ticket-date { flex-basis: 78px; }
        .ticket-date .day { font-size: 28px; }
        .success-receipt { grid-template-columns: repeat(2, 1fr); }
        .receipt-item:nth-child(2) { border-right: none; }
        .receipt-item:nth-child(-n+2) { border-bottom: 1px solid #343a34; }
        .success-actions a { flex: 1 1 100%; text-align: center; }
    }

    /* ===== MIDTRANS (GoPay / QRIS otomatis) ===== */
    .gateway-area {
        text-align: center;
    }

    .gateway-methods {
        display: flex;
        justify-content: center;
        gap: 10px;
        margin-bottom: 18px;
    }

    .gateway-methods span {
        padding: 6px 14px;
        border: 1px solid #3a403a;
        border-radius: 999px;
        font-size: 13px;
        color: #ddd;
    }

    .midtrans-pay-btn {
        width: 100%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        padding: 15px 25px;
        background: #b6ff00;
        color: #111;
        font-weight: 800;
        font-size: 16px;
        border: none;
        border-radius: 10px;
        cursor: pointer;
        transition: 0.2s ease;
    }

    .midtrans-pay-btn:hover:not(:disabled) {
        background: #d0ff55;
        transform: translateY(-2px);
    }

    .midtrans-pay-btn:disabled {
        opacity: 0.6;
        cursor: not-allowed;
    }

    .pay-message {
        display: none;
        margin-top: 14px;
        padding: 12px 14px;
        border-radius: 10px;
        font-size: 13px;
        line-height: 1.6;
        text-align: left;
    }

    .pay-message.info {
        display: block;
        background: #292e25;
        color: #ddd;
    }

    .pay-message.success {
        display: block;
        background: #24331a;
        color: #b6ff00;
    }

    .pay-paused {
        padding: 18px;
        border: 1px solid #5a4a1f;
        border-radius: 12px;
        background: #2b2616;
        color: #ffd77a;
        text-align: center;
        line-height: 1.6;
    }

    .pay-paused i {
        margin-bottom: 8px;
        font-size: 26px;
    }
    
    .pay-fallback-link {
        color: #b6ff00;
        font-weight: 700;
        text-decoration: underline;
    }

    .pay-message.error {
        display: block;
        background: #3a1f1f;
        color: #ff8a8a;
    }

    .pay-divider {
        display: flex;
        align-items: center;
        gap: 12px;
        margin: 28px 0 22px;
        color: #777;
        font-size: 12px;
        text-transform: uppercase;
        letter-spacing: 1px;
    }

    .pay-divider::before,
    .pay-divider::after {
        content: "";
        flex: 1;
        height: 1px;
        background: #343834;
    }

    .paid-badge {
        padding: 22px;
        background: #24331a;
        border: 1px solid #b6ff00;
        border-radius: 12px;
        color: #b6ff00;
        font-weight: 700;
        line-height: 1.7;
    }

    @media (max-width: 768px) {
        .timer-countdown {
            font-size: 32px;
        }
    }

    @media (max-width: 768px) {
        .payment-page {
            padding: 35px 15px;
        }

        .payment-grid {
            grid-template-columns: 1fr;
        }

        .payment-title h1 {
            font-size: 26px;
        }

        .payment-card {
            padding: 22px;
        }
    }

        .cancel-booking-btn {
        width: 100%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        margin-top: 12px;
        padding: 12px 20px;
        background: transparent;
        color: #ff8a8a;
        font-weight: 700;
        font-size: 14px;
        border: 1px solid #5a2a2a;
        border-radius: 10px;
        cursor: pointer;
        transition: 0.2s ease;
    }

    .cancel-booking-btn:hover {
        background: #3a1f1f;
        border-color: #ff8a8a;
    }

        .after-cancel-actions {
        display: flex;
        flex-direction: column;
        gap: 10px;
        margin-top: 16px;
    }

    .back-classes-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        padding: 14px 20px;
        background: #b6ff00;
        color: #111;
        font-weight: 800;
        font-size: 15px;
        border-radius: 10px;
        text-decoration: none;
        transition: 0.2s ease;
    }

    .back-classes-btn:hover {
        background: #d0ff55;
        transform: translateY(-2px);
    }

    .back-bookings-link {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        padding: 13px 20px;
        background: transparent;
        color: #b6ff00;
        font-weight: 700;
        font-size: 15px;
        border: 1px solid #b6ff00;
        border-radius: 10px;
        text-decoration: none;
        transition: 0.2s ease;
    }

    .back-bookings-link:hover {
        background: rgba(182, 255, 0, 0.1);
        transform: translateY(-2px);
    }

    .pay-flash {
        margin-bottom: 20px;
        padding: 14px 16px;
        border-radius: 10px;
        font-size: 14px;
        font-weight: 600;
    }

    .pay-flash.success {
        background: #24331a;
        color: #b6ff00;
    }

    .pay-flash.error {
        background: #3a1f1f;
        color: #ff8a8a;
    }

</style>

<section class="payment-page">
    <div class="payment-container">

        <div class="payment-title">
            @if($booking->payment_status === 'paid')
                <h1>You're All Set!</h1>
                <p>Thank you for booking with FORMLAB.</p>
            @else
                <h1>Complete Your Payment</h1>
                <p>Please review your booking details and complete your payment.</p>
            @endif
        </div>

        @if (session('success'))
            <div class="pay-flash success">{{ session('success') }}</div>
        @endif

        @if (session('error'))
            <div class="pay-flash error">{{ session('error') }}</div>
        @endif
                
        @if($booking->payment_status === 'paid')
            @php
                $paidTrx  = $booking->paymentTransactions()->whereNotNull('paid_at')->latest('paid_at')->first();
                $date     = \Carbon\Carbon::parse($booking->booking_date)->locale('en');
                $schedule = $booking->schedule;
                $start    = substr((string) $booking->booking_time, 0, 5);
                $end      = $schedule ? substr((string) $schedule->end_time, 0, 5) : null;
                $location = $schedule?->location?->name;
            @endphp

            <div class="booking-success">
                <div class="success-check">
                    <div class="success-check-circle">
                        <svg viewBox="0 0 24 24" fill="none">
                            <path d="M5 12.5l4.5 4.5L19 7.5" stroke="#111" stroke-width="3"
                                  stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </div>
                </div>

                <span class="success-badge">PAID</span>
                <h2>Booking Confirmed!</h2>
                <p class="success-lead">Your spot on court is secured. See you there! 🎾</p>

                {{-- Tiket jadwal --}}
                <div class="success-ticket">
                    <div class="ticket-date">
                        <span class="day">{{ $date->format('d') }}</span>
                        <span class="month">{{ $date->format('M') }}</span>
                    </div>
                    <div class="ticket-info">
                        <h3>{{ $booking->class_name }}</h3>
                        <p><span>📅</span> {{ $date->translatedFormat('l, d F Y') }}</p>
                        <p><span>⏰</span> {{ $start }}{{ $end ? ' – ' . $end : '' }} WITA</p>
                        @if($location)
                            <p><span>📍</span> {{ $location }}</p>
                        @endif
                        @if($booking->total_sessions > 1)
                            <p><span>🎾</span> {{ $booking->total_sessions }} sessions package</p>
                        @endif
                    </div>
                </div>

                {{-- Ringkasan pembayaran --}}
                <div class="success-receipt">
                    <div class="receipt-item">
                        <small>Amount</small>
                        <strong class="accent">Rp{{ number_format($booking->total_price, 0, ',', '.') }}</strong>
                    </div>
                    <div class="receipt-item">
                        <small>Method</small>
                        <strong>{{ $paidTrx?->payment_type ? strtoupper($paidTrx->payment_type) : 'QRIS' }}</strong>
                    </div>
                    <div class="receipt-item">
                        <small>Participants</small>
                        <strong>{{ $booking->participants }}</strong>
                    </div>
                    <div class="receipt-item">
                        <small>Booking</small>
                        <strong>#{{ $booking->id }}</strong>
                    </div>
                </div>

                <p class="success-email">
                    ✉️ Receipt sent to <strong>{{ $booking->user?->email }}</strong>
                    @if($paidTrx?->paid_at)
                        · paid {{ $paidTrx->paid_at->copy()->timezone('Asia/Makassar')->format('d M Y, H:i') }} WITA
                    @endif
                </p>

                <div class="success-actions">
                    <a href="/" class="success-primary">Back to Home</a>
                    <a href="{{ route('member.booking.receipt', $booking->id) }}" class="success-secondary">
                        <i class="fas fa-file-arrow-down"></i>
                        Download Receipt (PDF)
                    </a>
                    <a href="/classes" class="success-secondary">Book Another Class</a>
                </div>
            </div>
        @endif


        @if($booking->status === 'pending' && $booking->payment_status === 'unpaid')
            <div class="payment-timer" id="paymentTimer"
                data-expiry="{{ $booking->paymentDeadline()->toIso8601String() }}">

                <h3>Complete Your Payment Before Time Runs Out</h3>
                @if ($booking->hold_until)
                    <p>Slot kamu ditahan sampai {{ $booking->hold_until->timezone('Asia/Makassar')->format('H:i') }} WITA. Selesaikan pembayaran sebelum waktu habis.</p>
                @else
                    <p>Please complete your payment within 15 minutes.</p>
                @endif

                <div class="timer-countdown" id="countdown">--:--</div>
            </div>
        @endif

        {{-- Detail & pembayaran: disembunyikan setelah lunas (sudah ada di tiket di atas) --}}
        @if($booking->payment_status !== 'paid')
        <div class="payment-grid">

            {{-- BOOKING DETAILS --}}
            <div class="payment-card">
                <h3>Booking Details</h3>

                <div class="payment-detail">
                    <span>Booking ID</span>
                    <strong>#{{ $booking->id }}</strong>
                </div>

                <div class="payment-detail">
                    <span>Class</span>
                    <strong>{{ $booking->class_name }}</strong>
                </div>

                <div class="payment-detail">
                    <span>Booking Date</span>
                    <strong>{{ $booking->booking_date }}</strong>
                </div>

                <div class="payment-detail">
                    <span>Booking Time</span>
                    <strong>{{ $booking->booking_time }}</strong>
                </div>

                <div class="payment-detail">
                    <span>Participants</span>
                    <strong>{{ $booking->participants }}</strong>
                </div>

                <div class="payment-detail">
                    <span>Rackets Borrowed</span>
                    <strong>{{ $booking->rackets }}</strong>
                </div>

                <div class="payment-detail">
                    <span>Total Sessions</span>
                    <strong>{{ $booking->total_sessions }}</strong>
                </div>

                <div class="payment-detail">
                    <span>Payment Status</span>
                    <strong>{{ ucfirst($booking->payment_status) }}</strong>
                </div>

                @if ($booking->discount_amount > 0)
                    <div class="payment-detail">
                        <span>Promo ({{ $booking->promo_code }})</span>
                        <strong style="color: #b6ff00;">− Rp {{ number_format($booking->discount_amount, 0, ',', '.') }}</strong>
                    </div>
                @endif
                
                <div class="payment-total">
                    <span>Total Payment</span>
                    <strong>
                        Rp {{ number_format($booking->total_price, 0, ',', '.') }}
                    </strong>
                </div>
            </div>

                    {{-- PAYMENT --}}
            <div class="payment-card qris-area">

                @if($booking->payment_status === 'paid')

                    <div class="paid-badge">
                        <i class="fas fa-check-circle"></i>
                        Payment received. Your booking is confirmed.
                    </div>

                @elseif($booking->status === 'pending' && $booking->payment_status === 'unpaid')

                    @if(\App\Models\SiteSetting::paymentsPaused())
                        {{-- Pembayaran sedang dinonaktifkan admin --}}
                        <div class="pay-paused">
                            <i class="fas fa-screwdriver-wrench"></i>
                            <p>{{ \App\Models\SiteSetting::paymentsPausedMessage() }}</p>
                        </div>

                        <form
                            method="POST"
                            action="{{ route('member.booking.cancel', $booking->id) }}"
                            data-confirm="Batalkan booking ini? Slot akan dilepas."
                        >
                            @csrf
                            <button type="submit" class="cancel-booking-btn">
                                <i class="fas fa-xmark"></i>
                                Cancel Booking
                            </button>
                        </form>
                    @elseif($midtransVisible)
                        {{-- MIDTRANS: QRIS + Virtual Account --}}
                        <div class="gateway-area">
                            <h3>Pay with QRIS or Virtual Account</h3>

                            <div class="gateway-methods">
                                <span><i class="fas fa-qrcode"></i> QRIS</span>
                                <span><i class="fas fa-building-columns"></i> Virtual Account</span>
                            </div>

                            <p class="payment-note">
                                <strong>QRIS:</strong> scan with GoPay, OVO, DANA, ShopeePay, or any m-banking app.<br>
                                <strong>Virtual Account:</strong> BCA, BNI, BRI, Mandiri, Permata, CIMB.
                            </p>

                            <button
                                type="button"
                                id="payButton"
                                class="midtrans-pay-btn"
                                data-url="{{ route('member.booking.snap-token', $booking->id) }}"
                                data-status-url="{{ route('member.booking.payment-status', $booking->id) }}"
                                data-csrf="{{ csrf_token() }}"
                                data-redirect-base="{{ config('midtrans.is_production') ? 'https://app.midtrans.com' : 'https://app.sandbox.midtrans.com' }}"
                            >
                                <i class="fas fa-wallet"></i>
                                Pay Now
                            </button>

                            <div id="payMessage" class="pay-message"></div>

                            <form
                                method="POST"
                                action="{{ route('member.booking.cancel', $booking->id) }}"
                                data-confirm="Batalkan booking ini? Slot akan dilepas dan tagihan pembayaran ditutup."
                            >
                                @csrf
                                <button type="submit" class="cancel-booking-btn">
                                    <i class="fas fa-xmark"></i>
                                    Cancel Booking
                                </button>
                            </form>

                            <p class="payment-note">
                                Your payment is verified automatically.
                                The booking status will update once the payment succeeds.
                            </p>
                        </div>
                    @else
                        <div class="qris-placeholder">
                            Online payment is being prepared.
                            <br>
                            Please contact the administrator.
                        </div>
                    @endif

                @else

                    <div class="qris-placeholder">
                        @if ($booking->status === 'cancelled')
                            This booking has been cancelled.
                        @else
                            This booking is no longer waiting for payment.
                        @endif
                    </div>

                    <div class="after-cancel-actions">
                        <a href="{{ route('member.classes') }}" class="back-classes-btn">
                            <i class="fas fa-arrow-left"></i>
                            Back to Classes
                        </a>

                        <a href="{{ route('member.bookings.index') }}" class="back-bookings-link">
                            View My Bookings
                        </a>
                    </div>

                @endif
            </div>    
        </div>
        @endif
    </div>
</section>


<script>
document.addEventListener('DOMContentLoaded', function () {
    const timer = document.getElementById('paymentTimer');
    const countdown = document.getElementById('countdown');

    if (!timer || !countdown) return;

    const expiry = new Date(timer.dataset.expiry).getTime();

    function updateCountdown() {
        const remaining = Math.max(0, Math.floor((expiry - Date.now()) / 1000));

        const minutes = Math.floor(remaining / 60);
        const seconds = remaining % 60;

        countdown.textContent =
            String(minutes).padStart(2, '0') + ':' +
            String(seconds).padStart(2, '0');

        if (remaining <= 60) {
            countdown.classList.add('timer-expired');
        }

        if (remaining <= 0) {
            countdown.textContent = 'EXPIRED';
            clearInterval(interval);

            setTimeout(function () {
                window.location.reload();
            }, 1500);
        }
    }

    updateCountdown();

    const interval = setInterval(updateCountdown, 1000);
});
</script>


{{-- ===== MIDTRANS SNAP ===== --}}
@if($booking->status === 'pending' && $booking->payment_status === 'unpaid')
<script
    src="{{ config('midtrans.is_production')
        ? 'https://app.midtrans.com/snap/snap.js'
        : 'https://app.sandbox.midtrans.com/snap/snap.js' }}"
    data-client-key="{{ config('midtrans.client_key') }}">
</script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const payButton = document.getElementById('payButton');
    const payMessage = document.getElementById('payMessage');

    if (!payButton) return;

    const originalLabel = payButton.innerHTML;

    function showMessage(type, text) {
        payMessage.className = 'pay-message ' + type;
        payMessage.textContent = text;
    }

    function resetButton() {
        payButton.disabled = false;
        payButton.innerHTML = originalLabel;
    }

    
    // Tanya server: "booking ini sudah lunas?" (server mengecek langsung ke Midtrans).
    async function checkPaid() {
        try {
            const response = await fetch(payButton.dataset.statusUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': payButton.dataset.csrf,
                    'Accept': 'application/json',
                },
            });
            const data = await response.json();
            return data.payment_status === 'paid';
        } catch (e) {
            return false;
        }
    }

    // Cek berulang setiap 5 detik, maksimal `tries` kali.
    // quiet = true → tidak menampilkan pesan apa pun kalau belum lunas.
    let waiting = false;
    async function waitUntilPaid(tries, quiet = false) {
        if (waiting) return;
        waiting = true;

        for (let i = 0; i < tries; i++) {
            if (await checkPaid()) {
                window.location.reload();
                return;
            }
            await new Promise(resolve => setTimeout(resolve, 5000));
        }

        waiting = false;

        if (! quiet) {
            showMessage('info', 'Payment is still being confirmed. Please refresh this page in a moment.');
            resetButton();
        }
    }

    // Saat halaman dibuka: cek terus diam-diam selama 15 menit (180 × 5 detik).
    // Jadi kalau member bayar lewat m-banking lalu kembali ke tab ini,
    // halaman berubah sendiri tanpa perlu refresh.
    waitUntilPaid(180, true);

    payButton.addEventListener('click', async function () {
        payButton.disabled = true;
        payButton.innerHTML = 'Preparing payment...';
        showMessage('info', 'Connecting to the payment service...');

        try {
            // 1. Minta snap token ke Laravel
            const response = await fetch(payButton.dataset.url, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': payButton.dataset.csrf,
                    'Accept': 'application/json',
                },
            });

            const data = await response.json().catch(() => ({}));

            if (!response.ok || !data.snap_token) {
                showMessage('error', data.message || 'Payment could not be started. Please try again.');
                resetButton();
                return;
            }

            payMessage.className = 'pay-message';

            // Cadangan: kalau jendela Midtrans tidak muncul dalam 6 detik
            // (misalnya diblokir browser / antivirus), tawarkan halaman pembayaran Midtrans.
            const redirectUrl = payButton.dataset.redirectBase + '/snap/v4/redirection/' + data.snap_token;
            let snapAnswered = false;

            setTimeout(function () {
                if (snapAnswered) return;

                payMessage.className = 'pay-message info';
                payMessage.innerHTML = 'Payment window not showing? '
                    + '<a href="' + redirectUrl + '" class="pay-fallback-link">Open the Midtrans payment page</a>';
                resetButton();
            }, 6000);

            // 2. Buka jendela pembayaran Midtrans
            window.snap.pay(data.snap_token, {
                onSuccess: function () {
                    snapAnswered = true;
                    // Status "paid" TIDAK diatur di browser.
                    // Website menunggu kabar resmi dari Midtrans, lalu halaman di-refresh.
                    payButton.innerHTML = 'Confirming payment...';
                    showMessage('success', 'Payment received. Confirming your booking...');
                    waitUntilPaid(60);
                },
                onPending: function () {
                    snapAnswered = true;
                    showMessage('info', 'Waiting for your payment. Complete it in your m-banking or e-wallet app — this page will update automatically.');
                    resetButton();
                    waitUntilPaid(180);
                },
                onError: function () {
                    snapAnswered = true;
                    showMessage('error', 'Payment failed. Please try again.');
                    resetButton();
                },
                onClose: function () {
                    snapAnswered = true;
                    showMessage('info', 'Payment window closed. Click "Pay Now" to continue.');
                    resetButton();
                },
            });
        } catch (error) {
            showMessage('error', 'Connection problem. Please check your internet and try again.');
            resetButton();
        }
    });
});
</script>
@endif

@endsection