@php
    $rupiah = fn ($n) => 'Rp' . number_format($n, 0, ',', '.');

    // Angka ringkas di atas batang grafik: 712rb, 1,1jt.
    $short = fn ($n) => $n >= 1000000
        ? number_format($n / 1000000, 1, ',', '.') . 'jt'
        : number_format($n / 1000, 0, ',', '.') . 'rb';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan | FORMLAB Admin</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}?v=2" sizes="any">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ md5_file(public_path('css/admin.css')) }}">

    <style>
        .rp-toolbar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin: 16px 0 20px;
        }

        .rp-toolbar form {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .rp-toolbar select {
            padding: 9px 12px;
            border: 1px solid #ccc;
            border-radius: 8px;
            font-size: 14px;
        }

        .rp-export {
            padding: 10px 16px;
            border-radius: 8px;
            background: #2e7d32;
            color: #fff;
            font-size: 14px;
            font-weight: 700;
            text-decoration: none;
        }

        .rp-card {
            margin-top: 20px;
            padding: 20px 22px;
            border: 1px solid #e3e7e3;
            border-radius: 14px;
            background: #fff;
        }

        .rp-card h3 {
            margin: 0 0 16px;
            font-size: 16px;
        }

        .rp-chart {
            display: flex;
            align-items: flex-end;
            gap: 10px;
            height: 220px;
            padding-top: 24px;
            border-bottom: 2px solid #101510;
        }

        .rp-bar-wrap {
            display: flex;
            flex: 1;
            flex-direction: column;
            align-items: center;
            justify-content: flex-end;
            height: 100%;
        }

        .rp-bar-value {
            margin-bottom: 4px;
            color: #555;
            font-size: 10px;
            white-space: nowrap;
        }

        .rp-bar {
            width: 100%;
            max-width: 46px;
            min-height: 2px;
            border-radius: 6px 6px 0 0;
            background: linear-gradient(180deg, #b8ed43, #2e7d32);
        }

        .rp-bar-labels {
            display: flex;
            gap: 10px;
            margin-top: 6px;
        }

        .rp-bar-labels span {
            flex: 1;
            color: #777;
            font-size: 12px;
            text-align: center;
        }

        .rp-grid {
            display: grid;
            grid-template-columns: 1.4fr 1fr;
            gap: 20px;
        }

        .rp-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }

        .rp-table th,
        .rp-table td {
            padding: 9px 6px;
            border-bottom: 1px solid #eee;
            text-align: left;
        }

        .rp-table th {
            color: #777;
            font-size: 12px;
            text-transform: uppercase;
        }

        .rp-table td.num,
        .rp-table th.num {
            text-align: right;
        }

        .rp-table tr.total td {
            border-top: 2px solid #101510;
            font-weight: 800;
        }

        .rp-empty {
            color: #999;
            font-size: 14px;
        }

        @media (max-width: 900px) {
            .rp-grid {
                grid-template-columns: 1fr;
            }

            .rp-bar-value {
                display: none;
            }

            .rp-chart,
            .rp-bar-labels {
                gap: 4px;
            }
        }
    </style>
</head>
<body>
<div class="admin-container">

    @include('admin.partials.sidebar')

    <main class="main-content">
        <div class="topbar">
            <h1>Laporan</h1>
            @include('admin.partials.profile-chip')
        </div>

        <x-admin-hero
            kicker="LAPORAN"
            :title="'Laporan Pendapatan ' . $year"
            text="Dihitung dari pembayaran yang sudah lunas (waktu WITA)."
            icon="📈"
        />

        <div class="rp-toolbar">
            <form method="GET" action="{{ route('admin.reports.index') }}">
                <label for="year">Tahun</label>
                <select id="year" name="year" onchange="this.form.submit()">
                    @foreach ($years as $y)
                        <option value="{{ $y }}" {{ $y === $year ? 'selected' : '' }}>{{ $y }}</option>
                    @endforeach
                </select>
            </form>

            <a href="{{ route('admin.reports.export', ['year' => $year]) }}" class="rp-export">
                ⬇ Export ke Excel (CSV)
            </a>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <p>Total Pendapatan</p>
                <h2>{{ $rupiah($summary['revenue']) }}</h2>
            </div>
            <div class="stat-card">
                <p>Pembayaran Lunas</p>
                <h2>{{ $summary['paid'] }}</h2>
            </div>
            <div class="stat-card">
                <p>Booking Dibuat</p>
                <h2>{{ $summary['bookings'] }}</h2>
            </div>
            <div class="stat-card">
                <p>Member Baru</p>
                <h2>{{ $summary['new_members'] }}</h2>
            </div>
        </div>

        <div class="rp-card">
            <h3>Pendapatan per Bulan</h3>

            <div class="rp-chart">
                @foreach ($months as $m)
                    <div class="rp-bar-wrap" title="{{ $m['name'] }}: {{ $rupiah($m['revenue']) }}">
                        @if ($m['revenue'] > 0)
                            <div class="rp-bar-value">{{ $short($m['revenue']) }}</div>
                        @endif
                        <div class="rp-bar" style="height: {{ round($m['revenue'] / $maxRevenue * 100, 1) }}%;"></div>
                    </div>
                @endforeach
            </div>

            <div class="rp-bar-labels">
                @foreach ($months as $m)
                    <span>{{ $m['label'] }}</span>
                @endforeach
            </div>
        </div>

        <div class="rp-grid">
            <div class="rp-card">
                <h3>Rincian per Bulan</h3>

                <table class="rp-table">
                    <tr>
                        <th>Bulan</th>
                        <th class="num">Transaksi</th>
                        <th class="num">Pendapatan</th>
                    </tr>
                    @foreach ($months as $m)
                        <tr>
                            <td>{{ $m['name'] }}</td>
                            <td class="num">{{ $m['count'] }}</td>
                            <td class="num">{{ $rupiah($m['revenue']) }}</td>
                        </tr>
                    @endforeach
                    <tr class="total">
                        <td>Total</td>
                        <td class="num">{{ $summary['paid'] }}</td>
                        <td class="num">{{ $rupiah($summary['revenue']) }}</td>
                    </tr>
                </table>
            </div>

            <div class="rp-card">
                <h3>Kelas Terlaris</h3>

                @if ($topClasses->isEmpty())
                    <p class="rp-empty">Belum ada pembayaran di tahun ini.</p>
                @else
                    <table class="rp-table">
                        <tr>
                            <th>Kelas</th>
                            <th class="num">Transaksi</th>
                            <th class="num">Pendapatan</th>
                        </tr>
                        @foreach ($topClasses as $c)
                            <tr>
                                <td>{{ $c['name'] }}</td>
                                <td class="num">{{ $c['count'] }}</td>
                                <td class="num">{{ $rupiah($c['revenue']) }}</td>
                            </tr>
                        @endforeach
                    </table>
                @endif
            </div>
        </div>
    </main>

</div>
</body>
</html>