@php
    // Nama paket & metode bayar dalam bahasa yang mudah dibaca.
    $packages = [
        'per_meeting' => 'Per pertemuan',
        'monthly_4'   => 'Paket 4 sesi',
        'monthly_6'   => 'Paket 6 sesi',
    ];

    $methods = [
        'bank_transfer' => 'Virtual Account',
        'echannel'      => 'Mandiri Virtual Account',
        'permata'       => 'Permata Virtual Account',
        'qris'          => 'QRIS',
        'gopay'         => 'GoPay / QRIS',
        'shopeepay'     => 'ShopeePay',
    ];

    $paidAt       = $transaction?->paid_at?->copy()->timezone('Asia/Makassar');
    $method       = $methods[$transaction?->payment_type] ?? strtoupper((string) ($transaction?->payment_type ?: '-'));
    $package      = $packages[$booking->payment_method] ?? ucfirst(str_replace('_', ' ', (string) $booking->payment_method));
    $participants = max(1, (int) $booking->participants);
    $discount     = (int) ($booking->discount_amount ?? 0);
    $perPerson    = ($booking->total_price + $discount) / $participants;
    $rupiah       = fn ($n) => 'Rp' . number_format($n, 0, ',', '.');

    $sessions = $booking->schedules->sortBy(fn ($s) => $s->schedule_date->format('Y-m-d') . ' ' . $s->start_time);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Bukti Pembayaran FORMLAB #{{ $booking->id }}</title>

    <style>
        @page {
            margin: 0;
        }

        body {
            margin: 0;
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 11px;
            color: #1d211d;
        }

        .header {
            padding: 28px 40px;
            background: #101510;
            color: #ffffff;
        }

        .header table {
            width: 100%;
            border-collapse: collapse;
        }

        .brand-logo {
            width: 52px;
            height: 52px;
        }

        .brand-name {
            font-size: 22px;
            font-weight: bold;
            letter-spacing: 1px;
        }

        .brand-dot {
            color: #d9ff43;
        }

        .brand-sub {
            margin-top: 2px;
            font-size: 9px;
            letter-spacing: 3px;
            color: #b9c2b9;
        }

        .doc-title {
            font-size: 15px;
            font-weight: bold;
            text-align: right;
        }

        .doc-no {
            margin-top: 4px;
            font-size: 10px;
            text-align: right;
            color: #b9c2b9;
        }

        .accent-bar {
            height: 6px;
            background: #d9ff43;
        }

        .content {
            padding: 26px 40px 0;
        }

        .stamp {
            display: inline-block;
            padding: 6px 16px;
            border: 2px solid #2f7d32;
            border-radius: 6px;
            color: #2f7d32;
            font-size: 14px;
            font-weight: bold;
            letter-spacing: 3px;
        }

        .grid {
            width: 100%;
            margin-top: 18px;
            border-collapse: collapse;
        }

        .grid td {
            width: 50%;
            padding: 0 10px 0 0;
            vertical-align: top;
        }

        .box {
            padding: 14px 16px;
            border: 1px solid #e3e7e3;
            border-radius: 8px;
            background: #f7f9f7;
        }

        .box-title {
            margin-bottom: 8px;
            font-size: 9px;
            font-weight: bold;
            letter-spacing: 2px;
            color: #6b746b;
        }

        .kv {
            width: 100%;
            border-collapse: collapse;
        }

        .kv td {
            padding: 3px 0;
            vertical-align: top;
        }

        .kv td.k {
            width: 42%;
            color: #6b746b;
        }

        .kv td.v {
            font-weight: bold;
        }

        h3 {
            margin: 24px 0 8px;
            font-size: 9px;
            letter-spacing: 2px;
            color: #6b746b;
        }

        .sessions {
            width: 100%;
            border-collapse: collapse;
        }

        .sessions th {
            padding: 8px 10px;
            background: #101510;
            color: #ffffff;
            font-size: 9px;
            letter-spacing: 1px;
            text-align: left;
        }

        .sessions td {
            padding: 8px 10px;
            border-bottom: 1px solid #e3e7e3;
        }

        .totals {
            width: 46%;
            margin: 18px 0 0 54%;
            border-collapse: collapse;
        }

        .totals td {
            padding: 5px 0;
        }

        .totals td.v {
            text-align: right;
            font-weight: bold;
        }

        .totals tr.grand td {
            padding-top: 10px;
            border-top: 2px solid #101510;
            font-size: 14px;
        }

        .totals tr.grand td.v {
            color: #2f7d32;
        }

        .footer {
            margin: 34px 40px 0;
            padding-top: 14px;
            border-top: 1px solid #e3e7e3;
            color: #6b746b;
            font-size: 9px;
            line-height: 1.6;
        }
    </style>
</head>
<body>

    <div class="header">
        <table>
            <tr>
                <td style="width: 64px;">
                    @if ($logo)
                        <img src="{{ $logo }}" class="brand-logo" alt="">
                    @endif
                </td>
                <td>
                    <div class="brand-name">FORMLAB<span class="brand-dot">.</span></div>
                    <div class="brand-sub">TENNIS CLUB</div>
                </td>
                <td>
                    <div class="doc-title">BUKTI PEMBAYARAN</div>
                    <div class="doc-no">No. {{ $transaction->order_id ?? ('FLB-' . $booking->id) }}</div>
                </td>
            </tr>
        </table>
    </div>
    <div class="accent-bar"></div>

    <div class="content">
        <span class="stamp">LUNAS</span>

        <table class="grid">
            <tr>
                <td>
                    <div class="box">
                        <div class="box-title">DITERIMA DARI</div>
                        <table class="kv">
                            <tr>
                                <td class="k">Nama</td>
                                <td class="v">{{ $booking->user?->name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td class="k">Email</td>
                                <td class="v">{{ $booking->user?->email ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td class="k">ID Booking</td>
                                <td class="v">#{{ $booking->id }}</td>
                            </tr>
                        </table>
                    </div>
                </td>
                <td style="padding-right: 0;">
                    <div class="box">
                        <div class="box-title">PEMBAYARAN</div>
                        <table class="kv">
                            <tr>
                                <td class="k">Tanggal</td>
                                <td class="v">{{ $paidAt ? $paidAt->locale('id')->translatedFormat('d M Y, H:i') . ' WITA' : '-' }}</td>
                            </tr>
                            <tr>
                                <td class="k">Metode</td>
                                <td class="v">{{ $method }}</td>
                            </tr>
                            <tr>
                                <td class="k">Status</td>
                                <td class="v" style="color: #2f7d32;">Lunas</td>
                            </tr>
                        </table>
                    </div>
                </td>
            </tr>
        </table>

        <h3>DETAIL KELAS</h3>
        <table class="kv">
            <tr>
                <td class="k" style="width: 22%;">Kelas</td>
                <td class="v">{{ $booking->class_name }}</td>
            </tr>
            <tr>
                <td class="k" style="width: 22%;">Paket</td>
                <td class="v">{{ $package }}</td>
            </tr>
            <tr>
                <td class="k" style="width: 22%;">Peserta</td>
                <td class="v">{{ $participants }} orang</td>
            </tr>
        </table>

        <h3>JADWAL LATIHAN</h3>
        <table class="sessions">
            <tr>
                <th style="width: 6%;">NO</th>
                <th style="width: 34%;">TANGGAL</th>
                <th style="width: 22%;">JAM (WITA)</th>
                <th>LOKASI</th>
            </tr>
            @forelse ($sessions as $session)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $session->schedule_date->locale('id')->translatedFormat('l, d F Y') }}</td>
                    <td>{{ substr((string) $session->start_time, 0, 5) }} – {{ substr((string) $session->end_time, 0, 5) }}</td>
                    <td>{{ $session->location->name ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td>1</td>
                    <td>{{ \Carbon\Carbon::parse($booking->booking_date)->locale('id')->translatedFormat('l, d F Y') }}</td>
                    <td>{{ substr((string) $booking->booking_time, 0, 5) }}</td>
                    <td>-</td>
                </tr>
            @endforelse
        </table>

        <table class="totals">
            <tr>
                <td>Harga per orang</td>
                <td class="v">{{ $rupiah($perPerson) }}</td>
            </tr>
            <tr>
                <td>Jumlah peserta</td>
                <td class="v">× {{ $participants }}</td>
            </tr>
            
            @if ($discount > 0)
                <tr>
                    <td>Promo ({{ $booking->promo_code }})</td>
                    <td class="v" style="color: #2f7d32;">− {{ $rupiah($discount) }}</td>
                </tr>
            @endif

            <tr class="grand">
                <td>Total dibayar</td>
                <td class="v">{{ $rupiah($booking->total_price) }}</td>
            </tr>
        </table>
    </div>

    <div class="footer">
        Dokumen ini dibuat otomatis oleh sistem FORMLAB Tennis dan sah tanpa tanda tangan.<br>
        Pembayaran diproses melalui Midtrans. Simpan bukti ini sebagai tanda pembayaran yang sah.<br>
        {{ config('app.url') }}
    </div>

</body>
</html>